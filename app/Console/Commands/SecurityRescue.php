<?php

namespace App\Console\Commands;

use App\Models\AdminPasskey;
use App\Models\AdminUser;
use App\Models\IpBlock;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Way back in if an administrator is locked out of the admin (blocked IP, forgotten custom address, lost phone). Needs server access. */
class SecurityRescue extends Command
{
    protected $signature = 'security:rescue {action : unblock | reset-login-path | disable-2fa} {target? : an IP address (unblock; empty = all) or an admin email (disable-2fa)}';

    protected $description = 'Unblock IPs, restore the normal /admin/login address, or turn off 2FA and passkeys for one admin';

    public function handle(): int
    {
        switch ($this->argument('action')) {
            case 'unblock':
                $ip = $this->argument('target');
                $n = IpBlock::when($ip, fn ($q) => $q->where('ip', $ip))->count();
                IpBlock::when($ip, fn ($q) => $q->where('ip', $ip))->delete();
                DB::table('login_failures')->when($ip, fn ($q) => $q->where('ip', $ip))->delete();
                $this->info("Unblocked {$n} address(es).");

                return self::SUCCESS;
            case 'reset-login-path':
                Setting::put('admin_login_path', null);
                $this->info('The sign-in address is /admin/login again.');

                return self::SUCCESS;
            case 'disable-2fa':
                $user = AdminUser::where('email', $this->argument('target'))->first();
                if (! $user) {
                    $this->error('No admin user with that email.');

                    return self::FAILURE;
                }
                $user->forceFill(['two_factor_secret_enc' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_enc' => null])->save();
                AdminPasskey::where('admin_user_id', $user->id)->delete();
                $this->info("Two-factor and passkeys turned off for {$user->email}.");

                return self::SUCCESS;
        }
        $this->error('Unknown action.');

        return self::FAILURE;
    }
}
