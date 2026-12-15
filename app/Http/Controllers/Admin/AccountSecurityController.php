<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminPasskey;
use App\Models\Setting;
use App\Support\Security\Sec;
use App\Support\Security\Totp;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use lbuchs\WebAuthn\ByteBuffer;
use lbuchs\WebAuthn\WebAuthn;

/** "My security" (every admin user, Editors too): own password, authenticator app (2FA) with backup codes, passkeys. */
class AccountSecurityController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user('admin');
        $pending = $request->session()->get('totp_pending');
        $qr = null;
        if ($pending) {
            $uri = Totp::uri($pending, $user->email, (string) Setting::get('brand_name', config('app.name')));
            $qr = (new QRCode(new QROptions(['outputType' => 'svg', 'outputBase64' => false, 'addQuietzone' => true, 'svgViewBoxSize' => 220])))->render($uri);
        }

        return view('admin.account.security', [
            'user' => $user, 'twoFactor' => Sec::hasTwoFactor($user), 'pending' => $pending, 'qr' => $qr,
            'passkeys' => AdminPasskey::where('admin_user_id', $user->id)->orderBy('created_at')->get(),
            'codesLeft' => $this->codesLeft($user), 'required' => Sec::on('sec_require_2fa'),
        ]);
    }

    private function codesLeft($user): int
    {
        try {
            return count(json_decode(Crypt::decryptString((string) $user->two_factor_recovery_enc), true) ?: []);
        } catch (\Throwable) {
            return 0;
        }
    }

    public function password(Request $request)
    {
        $user = $request->user('admin');
        $d = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Sec::passwordRule(), Sec::passwordNotPersonal($user->email, $user->name)],
        ]);
        if (! Hash::check($d['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not right.']);
        }
        $user->password = $d['password'];
        $user->password_changed_at = now();
        $user->save();
        ActivityLog::record('other', null, null, 'Changed own password');

        return back()->with('status', 'Your password was changed.');
    }

    // ---- authenticator app ----

    public function start(Request $request)
    {
        $request->session()->put('totp_pending', Totp::generateSecret());

        return redirect()->route('admin.account.security');
    }

    public function confirm(Request $request)
    {
        $user = $request->user('admin');
        $secret = $request->session()->get('totp_pending');
        $request->validate(['code' => ['required', 'string', 'max:12']]);
        if (! $secret || ! ($step = Totp::verify($secret, $request->input('code')))) {
            return back()->withErrors(['code' => 'That code is not right. Check the time on your phone is automatic and try the newest code.']);
        }
        $codes = $this->newCodes();
        $user->forceFill([
            'two_factor_secret_enc' => Crypt::encryptString($secret), 'two_factor_confirmed_at' => now(),
            'two_factor_recovery_enc' => $this->storeCodes($codes),
        ])->save();
        DB::table('admin_users')->where('id', $user->id)->update(['two_factor_last_step' => $step]);
        $request->session()->forget('totp_pending');
        ActivityLog::record('other', null, null, 'Turned on two-factor authentication');

        return redirect()->route('admin.account.security')->with('status', 'Two-factor authentication is on.')->with('recovery_codes', $codes);
    }

    public function cancel(Request $request)
    {
        $request->session()->forget('totp_pending');

        return redirect()->route('admin.account.security');
    }

    public function disable(Request $request)
    {
        $user = $request->user('admin');
        $request->validate(['current_password' => ['required', 'string']]);
        if (! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not right.']);
        }
        $user->forceFill(['two_factor_secret_enc' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_enc' => null])->save();
        ActivityLog::record('other', null, null, 'Turned off two-factor authentication');

        return back()->with('status', 'Two-factor authentication is off.');
    }

    public function newCodesAction(Request $request)
    {
        $user = $request->user('admin');
        $request->validate(['current_password' => ['required', 'string']]);
        if (! Sec::hasTwoFactor($user) || ! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not right.']);
        }
        $codes = $this->newCodes();
        $user->forceFill(['two_factor_recovery_enc' => $this->storeCodes($codes)])->save();

        return back()->with('status', 'New backup codes created. The old ones no longer work.')->with('recovery_codes', $codes);
    }

    /** @return string[] eight one-time backup codes like "k3x9-p2mw" */
    private function newCodes(): array
    {
        $out = [];
        for ($i = 0; $i < 8; $i++) {
            $out[] = strtolower(substr(bin2hex(random_bytes(3)), 0, 4).'-'.substr(bin2hex(random_bytes(3)), 0, 4));
        }

        return $out;
    }

    private function storeCodes(array $codes): string
    {
        return Crypt::encryptString(json_encode(array_map([AuthController::class, 'hashCode'], $codes)));
    }

    // ---- passkeys ----

    private function webauthn(Request $request): WebAuthn
    {
        return new WebAuthn((string) Setting::get('brand_name', config('app.name')), $request->getHost(), null, true);
    }

    public function passkeyOptions(Request $request)
    {
        $user = $request->user('admin');
        $w = $this->webauthn($request);
        $exclude = AdminPasskey::where('admin_user_id', $user->id)->pluck('credential_id')->map(fn ($id) => ByteBuffer::fromBase64Url($id))->all();
        $args = $w->getCreateArgs('u'.$user->id, $user->email, $user->name, 60, 'required', true, null, $exclude);
        $request->session()->put('passkey_register_challenge', $w->getChallenge()->getBinaryString());

        return response()->json($args);
    }

    public function passkeyStore(Request $request)
    {
        $user = $request->user('admin');
        $d = $request->validate(['name' => ['nullable', 'string', 'max:80'], 'clientDataJSON' => ['required', 'string'], 'attestationObject' => ['required', 'string']]);
        $challenge = $request->session()->pull('passkey_register_challenge');
        try {
            abort_unless($challenge, 422);
            $data = $this->webauthn($request)->processCreate(AuthController::b64d($d['clientDataJSON']), AuthController::b64d($d['attestationObject']), $challenge, true, true, false);
            $id = rtrim(strtr(base64_encode($data->credentialId), '+/', '-_'), '=');
            AdminPasskey::updateOrCreate(['credential_id' => $id], [
                'admin_user_id' => $user->id, 'name' => $d['name'] ?: 'Passkey '.(AdminPasskey::where('admin_user_id', $user->id)->count() + 1),
                'public_key' => $data->credentialPublicKey, 'sign_count' => (int) ($data->signatureCounter ?? 0),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'The passkey could not be saved: '.$e->getMessage()], 422);
        }
        ActivityLog::record('other', null, null, 'Added a passkey');
        $request->session()->flash('status', 'Passkey added. You can now sign in with it.');

        return response()->json(['ok' => true]);
    }

    public function passkeyDestroy(Request $request, AdminPasskey $passkey)
    {
        abort_unless($passkey->admin_user_id === $request->user('admin')->id, 404);
        $passkey->delete();
        ActivityLog::record('other', null, null, 'Removed a passkey');

        return back()->with('status', 'Passkey removed.');
    }
}
