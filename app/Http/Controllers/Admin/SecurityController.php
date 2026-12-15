<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminPasskey;
use App\Models\AdminUser;
use App\Models\IpBlock;
use App\Models\Page;
use App\Models\Setting;
use App\Services\BruteForce;
use App\Support\Security\Sec;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin > Security (Administrators only): brute-force protection, threat network, 2FA policy, password rules, custom login address. */
class SecurityController extends Controller
{
    public function edit(Request $request)
    {
        $users = AdminUser::orderBy('name')->get();
        $passkeys = AdminPasskey::selectRaw('admin_user_id, count(*) c')->groupBy('admin_user_id')->pluck('c', 'admin_user_id');

        return view('admin.security', [
            'v' => collect(Sec::DEFAULTS)->mapWithKeys(fn ($d, $k) => [$k => Sec::get($k)])->all(),
            'networkKeySet' => Sec::networkKey() !== '', 'networkKeyHint' => Sec::networkKey() !== '' ? '••••••••'.substr(Sec::networkKey(), -4) : null,
            'blocks' => IpBlock::active()->orderByDesc('updated_at')->get(),
            'failures' => DB::table('login_failures')->orderByDesc('id')->limit(40)->get(),
            'failures24' => DB::table('login_failures')->where('created_at', '>=', now()->subDay())->count(),
            'users' => $users, 'passkeys' => $passkeys, 'myIp' => $request->ip(),
            'mailLog' => config('mail.default') === 'log',
        ]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'sec_lockout_enabled' => ['boolean'], 'sec_max_attempts' => ['required', 'integer', 'between:3,20'],
            'sec_window_minutes' => ['required', 'integer', 'between:1,1440'], 'sec_block_minutes' => ['required', 'integer', 'between:1,43200'],
            'sec_alert_enabled' => ['boolean'], 'sec_alert_email' => ['nullable', 'string', 'max:300'], 'sec_allow_ips' => ['nullable', 'string', 'max:1000'],
            'sec_network_enabled' => ['boolean'], 'sec_network_report' => ['boolean'], 'sec_network_threshold' => ['required', 'integer', 'between:25,100'],
            'sec_network_key' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{20,200}$/'],
            'sec_require_2fa' => ['boolean'], 'sec_password_min' => ['required', 'integer', 'between:12,64'],
            'admin_login_path' => ['nullable', 'string', 'regex:/^[a-z0-9][a-z0-9-]{3,38}$/', Rule::notIn(Sec::RESERVED_PATHS)],
        ], [
            'admin_login_path.regex' => 'Use 4 to 39 lowercase letters, numbers or hyphens, with no slashes (for example "team-door-7k").',
            'admin_login_path.not_in' => 'That word is already used by the website. Choose another.',
            'sec_network_key.regex' => 'The key is letters and numbers only, with no spaces.',
        ]);

        foreach ($d['sec_alert_email'] ? preg_split('/[,;\s]+/', trim($d['sec_alert_email'])) : [] as $addr) {
            if ($addr !== '' && ! filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['sec_alert_email' => "\"{$addr}\" is not a valid email address."])->withInput();
            }
        }
        $path = trim((string) ($d['admin_login_path'] ?? ''), '/');
        if ($path !== '' && Page::where('slug', $path)->exists()) {
            return back()->withErrors(['admin_login_path' => 'That address is already a page of the website. Choose another.'])->withInput();
        }

        foreach (['sec_lockout_enabled', 'sec_alert_enabled', 'sec_network_enabled', 'sec_network_report', 'sec_require_2fa'] as $k) {
            Setting::put($k, $request->boolean($k) ? '1' : '0');
        }
        foreach (['sec_max_attempts', 'sec_window_minutes', 'sec_block_minutes', 'sec_network_threshold', 'sec_password_min'] as $k) {
            Setting::put($k, (string) $d[$k]);
        }
        Setting::put('sec_alert_email', trim((string) ($d['sec_alert_email'] ?? '')) ?: null);
        Setting::put('sec_allow_ips', trim((string) ($d['sec_allow_ips'] ?? '')) ?: null);
        Setting::put('admin_login_path', $path ?: null);
        if (filled($d['sec_network_key'] ?? null)) {
            Setting::put('sec_network_key_enc', Crypt::encryptString(trim($d['sec_network_key'])));
        }
        if ($request->boolean('remove_network_key')) {
            Setting::put('sec_network_key_enc', null);
        }

        $msg = 'Security settings saved.';
        if ($path !== '') {
            $msg .= ' Your sign-in address is now '.url('/'.$path).' (the old /admin/login no longer works). Bookmark it.';
        }

        return redirect()->route('admin.security.edit')->with('status', $msg);
    }

    public function block(Request $request)
    {
        $d = $request->validate(['ip' => ['required', 'ip'], 'hours' => ['nullable', 'integer', 'between:1,8760']]);
        if ($d['ip'] === $request->ip()) {
            return back()->withErrors(['ip' => 'That is your own address: you would lock yourself out.']);
        }
        IpBlock::updateOrCreate(['ip' => $d['ip']], ['source' => 'manual', 'reason' => 'Blocked by '.$request->user('admin')->name, 'blocked_until' => ($d['hours'] ?? null) ? now()->addHours((int) $d['hours']) : null]);
        ActivityLog::record('other', null, null, "Blocked IP {$d['ip']} by hand");

        return back()->with('status', "{$d['ip']} is blocked.");
    }

    public function unblock(IpBlock $block)
    {
        $ip = $block->ip;
        app(BruteForce::class)->unblock($block);
        ActivityLog::record('other', null, null, "Unblocked IP {$ip}");

        return back()->with('status', "{$ip} can sign in again.");
    }

    /** Asks the threat network about the visitor's own address, to prove the key works. */
    public function networkTest(Request $request, BruteForce $guard)
    {
        $key = Sec::networkKey();
        if ($key === '') {
            return back()->withErrors(['sec_network_key' => 'Save an API key first.']);
        }
        \Illuminate\Support\Facades\Cache::forget('sec.net.8.8.8.8');
        $score = $guard->networkScore('8.8.8.8', $key);

        return back()->with($score === null ? 'sec_error' : 'status', $score === null
            ? 'The threat network did not answer: the key is wrong or the service is unreachable.'
            : 'The threat network answered (test lookup of a known address scored '.$score.'/100). The key works.');
    }

    /** For a colleague who lost their phone: turn off their 2FA and passkeys so they can sign in with their password and set it up again. */
    public function resetUser(Request $request, AdminUser $user)
    {
        $user->forceFill(['two_factor_secret_enc' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_enc' => null])->save();
        AdminPasskey::where('admin_user_id', $user->id)->delete();
        ActivityLog::record('other', null, null, "Reset two-factor and passkeys of {$user->email}");

        return back()->with('status', "Two-factor and passkeys of {$user->name} were reset. They sign in with their password and set them up again.");
    }
}
