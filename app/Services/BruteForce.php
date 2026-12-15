<?php

namespace App\Services;

use App\Mail\SecurityAlertMail;
use App\Models\ActivityLog;
use App\Models\IpBlock;
use App\Models\Setting;
use App\Support\Security\Sec;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Brute-force protection for the admin sign-in.
 *  - local: too many failed sign-ins from one IP address inside the window = that IP is blocked for a while
 *  - shared threat network: AbuseIPDB (community list of attacking IPs; the key is entered in Admin > Security) is asked
 *    about each visitor to the sign-in screens; an IP with a high abuse score is refused. If the network cannot be
 *    reached the visitor is let through (fail open), the local protection still applies.
 *  - an email goes to the assigned address (with the IP) when an IP gets blocked.
 */
class BruteForce
{
    public function allowlisted(string $ip): bool
    {
        return in_array($ip, Sec::allowedIps(), true);
    }

    /** The active block for this request's IP, if any (after asking the threat network when it is switched on). */
    public function blockFor(Request $request): ?IpBlock
    {
        $ip = (string) $request->ip();
        if ($this->allowlisted($ip)) {
            return null;
        }
        if ($b = IpBlock::active()->where('ip', $ip)->first()) {
            return $b;
        }

        return $this->checkNetwork($ip);
    }

    public function recordFailure(Request $request, ?string $email, string $stage = 'password'): ?IpBlock
    {
        $ip = (string) $request->ip();
        DB::table('login_failures')->insert([
            'ip' => $ip, 'email' => $email ? mb_substr($email, 0, 150) : null, 'stage' => $stage,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'created_at' => now(),
        ]);
        if (random_int(1, 50) === 1) {
            DB::table('login_failures')->where('created_at', '<', now()->subDays(30))->delete();
        }

        if (! Sec::on('sec_lockout_enabled') || $this->allowlisted($ip)) {
            return null;
        }
        $count = DB::table('login_failures')->where('ip', $ip)->where('created_at', '>=', now()->subMinutes(max(1, Sec::int('sec_window_minutes'))))->count();
        if ($count < max(1, Sec::int('sec_max_attempts'))) {
            return null;
        }

        $emails = DB::table('login_failures')->where('ip', $ip)->where('created_at', '>=', now()->subMinutes(max(1, Sec::int('sec_window_minutes'))))
            ->whereNotNull('email')->distinct()->pluck('email')->take(5)->all();
        $block = IpBlock::updateOrCreate(['ip' => $ip], [
            'source' => 'local', 'failed_count' => $count, 'blocked_until' => now()->addMinutes(max(1, Sec::int('sec_block_minutes'))),
            'reason' => $count.' failed sign-ins in '.Sec::int('sec_window_minutes').' minutes'.($emails ? ' (tried: '.implode(', ', $emails).')' : ''),
        ]);
        ActivityLog::record('other', null, null, "Blocked IP {$ip}: {$block->reason}");
        $this->alert($block, $emails);
        $this->report($ip);

        return $block;
    }

    /** Email the assigned address with the IP. Never throws. */
    public function alert(IpBlock $block, array $emails = []): void
    {
        if (! Sec::on('sec_alert_enabled') || $block->alerted_at?->gt(now()->subHour())) {
            return;
        }
        $to = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', Sec::get('sec_alert_email') ?: (string) Setting::get('notification_emails', '')))));
        if (! $to) {
            Log::warning('Security alert not emailed: no alert address (Admin > Security or Site settings).', ['ip' => $block->ip]);

            return;
        }
        try {
            Mail::to($to)->send(new SecurityAlertMail($block, $emails));
            $block->forceFill(['alerted_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::error('Security alert email failed: '.$e->getMessage(), ['ip' => $block->ip]);
        }
    }

    public function unblock(IpBlock $block): void
    {
        DB::table('login_failures')->where('ip', $block->ip)->delete();
        Cache::forget('sec.net.'.$block->ip);
        $block->delete();
    }

    /** Is this a public address the network can say something about? */
    private function publicIp(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    /** @return int|null abuse confidence score 0-100, null if unknown */
    public function networkScore(string $ip, string $key): ?int
    {
        return Cache::remember('sec.net.'.$ip, 6 * 3600, function () use ($ip, $key) {
            try {
                $r = Http::withHeaders(['Key' => $key, 'Accept' => 'application/json'])->timeout(3)
                    ->get('https://api.abuseipdb.com/api/v2/check', ['ipAddress' => $ip, 'maxAgeInDays' => 90]);

                return $r->successful() ? (int) $r->json('data.abuseConfidenceScore') : null;
            } catch (\Throwable) {
                return null;
            }
        });
    }

    private function checkNetwork(string $ip): ?IpBlock
    {
        if (! Sec::on('sec_network_enabled') || ! $this->publicIp($ip) || ($key = Sec::networkKey()) === '') {
            return null;
        }
        $score = $this->networkScore($ip, $key);
        if ($score === null || $score < Sec::int('sec_network_threshold')) {
            return null;
        }

        return IpBlock::updateOrCreate(['ip' => $ip], [
            'source' => 'network', 'blocked_until' => now()->addHours(24),
            'reason' => "Reported as abusive by the shared threat network (score {$score}/100)",
        ]);
    }

    /** Optional: tell the shared network about an IP we blocked (Admin > Security > "Share blocked IPs"). Only the IP is sent. */
    private function report(string $ip): void
    {
        if (! Sec::on('sec_network_enabled') || ! Sec::on('sec_network_report') || ! $this->publicIp($ip) || ($key = Sec::networkKey()) === '') {
            return;
        }
        try {
            Http::withHeaders(['Key' => $key, 'Accept' => 'application/json'])->timeout(3)->asForm()
                ->post('https://api.abuseipdb.com/api/v2/report', ['ip' => $ip, 'categories' => '18,21', 'comment' => 'Repeated failed admin logins (brute force).']);
        } catch (\Throwable $e) {
            Log::warning('Threat network report failed: '.$e->getMessage());
        }
    }
}
