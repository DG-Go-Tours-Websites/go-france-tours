<?php

namespace App\Support\Security;

use App\Models\AdminUser;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rules\Password;

/** Admin > Security settings (stored in the settings table, defaults here) and the shared password rule. */
class Sec
{
    public const DEFAULTS = [
        'sec_lockout_enabled' => '1', 'sec_max_attempts' => '5', 'sec_window_minutes' => '15', 'sec_block_minutes' => '60',
        'sec_alert_enabled' => '1', 'sec_alert_email' => '', 'sec_allow_ips' => '',
        'sec_network_enabled' => '0', 'sec_network_threshold' => '75',
        'sec_network_report' => '0', 'sec_require_2fa' => '0', 'sec_password_min' => '12', 'admin_login_path' => '',
    ];

    public static function get(string $key): string
    {
        return (string) Setting::get($key, self::DEFAULTS[$key] ?? '');
    }

    public static function on(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    /** Words that are never allowed as a custom login path (they are real addresses of the site). */
    public const RESERVED_PATHS = ['admin', 'login', 'logout', 'enquiry', 'thank-you', 'sitemap', 'robots', 'storage', 'build', 'images', 'up', 'packages', 'tours', 'blogs', 'faqs', 'about', 'contact', 'terms-and-conditions', 'privacy-policy', 'meet-our-team', 'testimonials', 'why-us', 'destinations', 'travel-styles'];

    /** The custom sign-in path ("team-door") or '' for the normal /admin/login. */
    public static function loginPath(): string
    {
        return trim(self::get('admin_login_path'), '/');
    }

    public static function loginUrl(): string
    {
        $p = self::loginPath();

        return $p !== '' ? url('/'.$p) : url('/admin/login');
    }

    public static function networkKey(): string
    {
        $enc = Setting::get('sec_network_key_enc');
        try {
            return filled($enc) ? Crypt::decryptString($enc) : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** IPs that are never blocked (the owner's office), one per line or comma separated. */
    public static function allowedIps(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', self::get('sec_allow_ips')))));
    }

    /** One rule for every place a password is set: length (Admin > Security, 12 or more), mixed case, number, symbol. */
    public static function passwordRule(): Password
    {
        return Password::min(max(12, self::int('sec_password_min')))->mixedCase()->numbers()->symbols();
    }

    /** Extra check: not the user's own name or email. */
    public static function passwordNotPersonal(?string $email, ?string $name): \Closure
    {
        return function (string $attr, $value, \Closure $fail) use ($email, $name) {
            $v = strtolower((string) $value);
            $bits = array_filter([strstr((string) $email, '@', true), $name ? strtolower($name) : null], fn ($b) => $b && strlen($b) >= 4);
            foreach ($bits as $b) {
                if (str_contains($v, strtolower($b))) {
                    $fail('The password must not contain your name or email address.');

                    return;
                }
            }
        };
    }

    public static function passwordHelp(): string
    {
        return 'At least '.max(12, self::int('sec_password_min')).' characters with upper and lower case letters, a number and a symbol.';
    }

    public static function hasTwoFactor(AdminUser $u): bool
    {
        return $u->two_factor_confirmed_at !== null && filled($u->two_factor_secret_enc);
    }

    /** Signed-in method set up (authenticator app or at least one passkey). */
    public static function hasStrongSignIn(AdminUser $u): bool
    {
        return self::hasTwoFactor($u) || \App\Models\AdminPasskey::where('admin_user_id', $u->id)->exists();
    }
}
