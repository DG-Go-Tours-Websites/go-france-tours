<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminPasskey;
use App\Models\AdminUser;
use App\Models\Setting;
use App\Services\BruteForce;
use App\Support\Security\Sec;
use App\Support\Security\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use lbuchs\WebAuthn\WebAuthn;

class AuthController extends Controller
{
    /** The sign-in screen only exists at the configured address: /admin/login, or the custom path in Admin > Security. */
    private function ensurePath(Request $request): void
    {
        $expected = Sec::loginPath() ?: 'admin/login';
        abort_unless(trim($request->path(), '/') === $expected, 404);
    }

    public function showLogin(Request $request)
    {
        $this->ensurePath($request);
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login', ['action' => Sec::loginUrl(), 'passkeys' => true]);
    }

    public function login(Request $request)
    {
        $this->ensurePath($request);
        $d = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $user = AdminUser::where('email', $d['email'])->first();
        if ($user && Hash::check($d['password'], $user->password)) {
            if (Sec::hasTwoFactor($user)) {
                $request->session()->put('admin_2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time(), 'tries' => 0]);

                return redirect()->route('admin.two-factor');
            }

            return $this->finish($request, $user, $request->boolean('remember'));
        }

        ActivityLog::record('login_failed', null, null, 'Failed login attempt for '.$d['email']);
        $blocked = app(BruteForce::class)->recordFailure($request, $d['email'], 'password');
        if ($blocked) {
            return response()->view('admin.blocked', ['until' => $blocked->blocked_until], 403);
        }

        // Same message whether the email or the password is wrong.
        return back()->withInput($request->only('email'))->withErrors(['email' => 'These details do not match our records.']);
    }

    /** Everything that makes a sign-in complete: session, last login, the log, clearing earlier failures from this IP. */
    private function finish(Request $request, AdminUser $user, bool $remember, string $how = 'Logged in')
    {
        Auth::guard('admin')->login($user, $remember);
        $request->session()->forget(['admin_2fa', 'passkey_challenge']);
        $request->session()->regenerate();
        DB::table('admin_users')->where('id', $user->id)->update(['last_login_at' => now()]);
        DB::table('login_failures')->where('ip', $request->ip())->delete();
        ActivityLog::record('login', null, null, $how);

        return redirect()->intended(route('admin.dashboard'));
    }

    // ---- second step: authenticator code or backup code ----

    private function pending(Request $request): ?AdminUser
    {
        $p = $request->session()->get('admin_2fa');
        if (! $p || time() - $p['at'] > 600) {
            $request->session()->forget('admin_2fa');

            return null;
        }

        return AdminUser::find($p['id']);
    }

    public function showTwoFactor(Request $request)
    {
        if (! $this->pending($request)) {
            return redirect(Sec::loginUrl());
        }

        return view('admin.two-factor');
    }

    public function twoFactor(Request $request)
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect(Sec::loginUrl())->withErrors(['email' => 'Your sign-in expired. Please start again.']);
        }
        $d = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $code = trim($d['code']);
        $remember = (bool) $request->session()->get('admin_2fa.remember');

        // 1) the 6-digit code from the authenticator app (each code works once)
        $secret = $this->secretOf($user);
        if ($secret && ($step = Totp::verify($secret, $code, $user->two_factor_last_step))) {
            DB::table('admin_users')->where('id', $user->id)->update(['two_factor_last_step' => $step]);

            return $this->finish($request, $user, $remember, 'Logged in (authenticator code)');
        }

        // 2) a backup code (each works once)
        if ($this->useRecoveryCode($user, $code)) {
            return $this->finish($request, $user, $remember, 'Logged in (backup code)');
        }

        ActivityLog::record('login_failed', null, null, 'Wrong two-factor code for '.$user->email);
        $blocked = app(BruteForce::class)->recordFailure($request, $user->email, 'code');
        $request->session()->put('admin_2fa.tries', (int) $request->session()->get('admin_2fa.tries', 0) + 1);
        if ($blocked) {
            $request->session()->forget('admin_2fa');

            return response()->view('admin.blocked', ['until' => $blocked->blocked_until], 403);
        }
        if ($request->session()->get('admin_2fa.tries') >= 5) {
            $request->session()->forget('admin_2fa');

            return redirect(Sec::loginUrl())->withErrors(['email' => 'Too many wrong codes. Please sign in again.']);
        }

        return back()->withErrors(['code' => 'That code is not right. Check the code in your authenticator app, or use a backup code.']);
    }

    public static function secretOf(AdminUser $user): ?string
    {
        try {
            return filled($user->two_factor_secret_enc) ? \Illuminate\Support\Facades\Crypt::decryptString($user->two_factor_secret_enc) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function hashCode(string $code): string
    {
        return hash('sha256', strtolower(preg_replace('/[^a-z0-9]/i', '', $code)));
    }

    private function useRecoveryCode(AdminUser $user, string $code): bool
    {
        try {
            $list = json_decode(\Illuminate\Support\Facades\Crypt::decryptString((string) $user->two_factor_recovery_enc), true) ?: [];
        } catch (\Throwable) {
            return false;
        }
        $h = self::hashCode($code);
        if (strlen(preg_replace('/[^a-z0-9]/i', '', $code)) < 8) {
            return false;
        }
        foreach ($list as $i => $stored) {
            if (hash_equals($stored, $h)) {
                unset($list[$i]);
                DB::table('admin_users')->where('id', $user->id)->update(['two_factor_recovery_enc' => \Illuminate\Support\Facades\Crypt::encryptString(json_encode(array_values($list)))]);

                return true;
            }
        }

        return false;
    }

    // ---- sign in with a passkey (no password) ----

    private function webauthn(Request $request): WebAuthn
    {
        return new WebAuthn((string) Setting::get('brand_name', config('app.name')), $request->getHost(), null, true);
    }

    public function passkeyOptions(Request $request)
    {
        $w = $this->webauthn($request);
        $args = $w->getGetArgs([], 60, true, true, true, true, true, true);
        $request->session()->put('passkey_challenge', $w->getChallenge()->getBinaryString());

        return response()->json($args);
    }

    public function passkeyLogin(Request $request)
    {
        $d = $request->validate(['id' => ['required', 'string', 'max:400'], 'clientDataJSON' => ['required', 'string'], 'authenticatorData' => ['required', 'string'], 'signature' => ['required', 'string']]);
        $challenge = $request->session()->pull('passkey_challenge');
        $passkey = AdminPasskey::where('credential_id', $d['id'])->first();

        try {
            abort_unless($challenge && $passkey, 422);
            $w = $this->webauthn($request);
            $w->processGet(self::b64d($d['clientDataJSON']), self::b64d($d['authenticatorData']), self::b64d($d['signature']), $passkey->makeVisible('public_key')->public_key, $challenge, $passkey->sign_count ?: null, true, true);
            $passkey->update(['sign_count' => (int) $w->getSignatureCounter(), 'last_used_at' => now()]);
        } catch (\Throwable $e) {
            ActivityLog::record('login_failed', null, null, 'Failed passkey sign-in');
            $blocked = app(BruteForce::class)->recordFailure($request, $passkey?->user?->email, 'passkey');

            return response()->json(['message' => $blocked ? 'Too many failed attempts. Try again later.' : 'That passkey could not be verified.'], $blocked ? 403 : 422);
        }
        $done = $this->finish($request, $passkey->user, true, 'Logged in (passkey)');

        return response()->json(['redirect' => $done->getTargetUrl()]);
    }

    public static function b64d(string $s): string
    {
        return base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4), true) ?: '';
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', null, null, 'Logged out');
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(Sec::loginUrl());
    }
}
