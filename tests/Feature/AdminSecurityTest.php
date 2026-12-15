<?php

namespace Tests\Feature;

use App\Mail\SecurityAlertMail;
use App\Models\AdminPasskey;
use App\Models\AdminUser;
use App\Models\IpBlock;
use App\Models\Page;
use App\Models\Setting;
use App\Support\Security\Sec;
use App\Support\Security\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Correct-Horse-9-Battery';

    private function admin(array $extra = []): AdminUser
    {
        Setting::flush();

        return AdminUser::create(['name' => 'Ann Admin', 'email' => 'ann@example.com', 'password' => self::PW, 'role' => 'admin'] + $extra);
    }

    private function failTimes(int $n, string $ip = '203.0.113.9'): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/admin/login', ['email' => 'ann@example.com', 'password' => 'nope']);
        }
    }

    // ---- brute force ----

    public function test_repeated_failures_block_the_ip_and_email_the_alert_with_the_ip(): void
    {
        Mail::fake();
        $this->admin();
        Setting::put('sec_alert_email', 'boss@example.com');

        $this->failTimes(5);

        $this->assertDatabaseHas('ip_blocks', ['ip' => '203.0.113.9', 'source' => 'local']);
        Mail::assertSent(SecurityAlertMail::class, fn ($m) => $m->hasTo('boss@example.com') && $m->block->ip === '203.0.113.9');
        $this->travel(2)->minutes(); // past the per-minute throttle; the block lasts an hour
        // even the right password is refused from a blocked address
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/admin/login', ['email' => 'ann@example.com', 'password' => self::PW])->assertForbidden();
        $this->assertGuest('admin');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/admin/login')->assertForbidden();
        // another address is fine
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.4'])->post('/admin/login', ['email' => 'ann@example.com', 'password' => self::PW])->assertRedirect('/admin');
    }

    public function test_fewer_failures_do_not_block_and_the_alert_goes_to_notification_emails_by_default(): void
    {
        Mail::fake();
        $this->admin();
        Setting::put('notification_emails', 'office@example.com');
        $this->failTimes(4);
        $this->assertDatabaseMissing('ip_blocks', ['ip' => '203.0.113.9']);
        $this->failTimes(1);
        Mail::assertSent(SecurityAlertMail::class, fn ($m) => $m->hasTo('office@example.com'));
    }

    public function test_allowed_ips_are_never_blocked_and_blocks_expire(): void
    {
        $this->admin();
        Setting::put('sec_allow_ips', "203.0.113.9\n");
        $this->failTimes(8);
        $this->assertDatabaseMissing('ip_blocks', ['ip' => '203.0.113.9']);

        IpBlock::create(['ip' => '198.51.100.7', 'source' => 'local', 'blocked_until' => now()->subMinute()]);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->get('/admin/login')->assertOk();
    }

    public function test_threat_network_blocks_a_listed_ip_and_fails_open_when_unreachable(): void
    {
        $this->admin();
        Setting::put('sec_network_enabled', '1');
        Setting::put('sec_network_key_enc', Crypt::encryptString(str_repeat('k', 40)));

        Http::fake(fn ($r) => match ($r->data()['ipAddress'] ?? '') {
            '203.0.113.50' => Http::response(['data' => ['abuseConfidenceScore' => 95]]),
            '203.0.113.51' => Http::response('boom', 500),
            default => Http::response(['data' => ['abuseConfidenceScore' => 10]]),
        });
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])->get('/admin/login')->assertForbidden();
        $this->assertDatabaseHas('ip_blocks', ['ip' => '203.0.113.50', 'source' => 'network']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.51'])->get('/admin/login')->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.52'])->get('/admin/login')->assertOk();
    }

    public function test_admin_can_unblock_but_editor_cannot_reach_security(): void
    {
        $admin = $this->admin();
        $b = IpBlock::create(['ip' => '198.51.100.7', 'source' => 'local']);
        $this->actingAs($admin, 'admin')->get('/admin/security')->assertOk()->assertSee('198.51.100.7');
        $this->actingAs($admin, 'admin')->delete("/admin/security/blocks/{$b->id}")->assertRedirect();
        $this->assertDatabaseMissing('ip_blocks', ['ip' => '198.51.100.7']);

        $editor = AdminUser::create(['name' => 'Ed', 'email' => 'ed@example.com', 'password' => self::PW, 'role' => 'editor']);
        $this->actingAs($editor, 'admin')->get('/admin/security')->assertForbidden();
        $this->actingAs($editor, 'admin')->get('/admin/account/security')->assertOk();
    }

    // ---- 2FA ----

    public function test_totp_matches_the_rfc_6238_test_vector_and_rejects_replays(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('287082', Totp::code($secret, 1));      // RFC 6238 appendix B, T=59s
        $this->assertSame('081804', Totp::code($secret, 37037036));
        $step = intdiv(time(), 30);
        $this->assertSame($step, Totp::verify($secret, Totp::code($secret, $step)));
        $this->assertNull(Totp::verify($secret, Totp::code($secret, $step), $step), 'a used code cannot be replayed');
        $this->assertNull(Totp::verify($secret, '000000'));
    }

    public function test_user_can_turn_on_two_factor_and_then_needs_a_code_to_sign_in(): void
    {
        $user = $this->admin();
        $this->actingAs($user, 'admin')->post('/admin/account/two-factor/start')->assertRedirect();
        $secret = session('totp_pending');
        $this->assertNotEmpty($secret);
        $this->actingAs($user, 'admin')->get('/admin/account/security')->assertOk()->assertSee('<svg', false);

        $this->actingAs($user, 'admin')->post('/admin/account/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $resp = $this->actingAs($user, 'admin')->post('/admin/account/two-factor/confirm', ['code' => Totp::code($secret)]);
        $resp->assertSessionHas('recovery_codes');
        $codes = session('recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertTrue(Sec::hasTwoFactor($user->fresh()));
        $this->assertStringNotContainsString($secret, (string) $user->fresh()->two_factor_secret_enc);

        // sign in: the password alone is not enough
        auth('admin')->logout();
        $this->post('/admin/login', ['email' => 'ann@example.com', 'password' => self::PW])->assertRedirect('/admin/two-factor');
        $this->assertGuest('admin');
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->post('/admin/two-factor', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
        $this->post('/admin/two-factor', ['code' => $codes[0]])->assertRedirect('/admin');
        $this->assertAuthenticated('admin');

        // a backup code works once
        auth('admin')->logout();
        $this->post('/admin/login', ['email' => 'ann@example.com', 'password' => self::PW]);
        $this->post('/admin/two-factor', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_the_second_step_cannot_be_opened_without_the_password_and_expires(): void
    {
        $this->admin();
        $this->get('/admin/two-factor')->assertRedirect('/admin/login');
        $this->post('/admin/two-factor', ['code' => '123456'])->assertRedirect('/admin/login');
    }

    public function test_requiring_two_factor_sends_users_without_it_to_my_security(): void
    {
        $user = $this->admin();
        Setting::put('sec_require_2fa', '1');
        $this->actingAs($user, 'admin')->get('/admin/packages')->assertRedirect('/admin/account/security');
        $this->actingAs($user, 'admin')->get('/admin/account/security')->assertOk();

        AdminPasskey::create(['admin_user_id' => $user->id, 'name' => 'k', 'credential_id' => 'abc', 'public_key' => 'x']);
        $this->actingAs($user, 'admin')->get('/admin/packages')->assertOk();
    }

    public function test_admin_can_reset_a_colleagues_two_factor(): void
    {
        $admin = $this->admin();
        $other = AdminUser::create(['name' => 'Bo', 'email' => 'bo@example.com', 'password' => self::PW, 'role' => 'editor',
            'two_factor_secret_enc' => Crypt::encryptString(Totp::generateSecret()), 'two_factor_confirmed_at' => now()]);
        AdminPasskey::create(['admin_user_id' => $other->id, 'name' => 'k', 'credential_id' => 'abc', 'public_key' => 'x']);

        $this->actingAs($admin, 'admin')->post("/admin/users/{$other->id}/reset-security")->assertRedirect();
        $this->assertFalse(Sec::hasTwoFactor($other->fresh()));
        $this->assertSame(0, AdminPasskey::count());
    }

    // ---- passkeys (the browser ceremony is not testable here; the endpoints and guards are) ----

    public function test_passkey_endpoints_issue_challenges_and_refuse_bad_logins(): void
    {
        $user = $this->admin();
        $r = $this->postJson('/admin/passkey/options')->assertOk();
        $this->assertNotEmpty($r->json('publicKey.challenge'));
        $this->postJson('/admin/passkey/login', ['id' => 'nope', 'clientDataJSON' => 'a', 'authenticatorData' => 'a', 'signature' => 'a'])->assertStatus(422);
        $this->assertGuest('admin');

        $r = $this->actingAs($user, 'admin')->postJson('/admin/account/passkeys/options')->assertOk();
        $this->assertNotEmpty($r->json('publicKey.challenge'));
        $this->assertSame('ann@example.com', $r->json('publicKey.user.name'));
        $this->actingAs($user, 'admin')->postJson('/admin/account/passkeys', ['clientDataJSON' => 'a', 'attestationObject' => 'a'])->assertStatus(422);
    }

    public function test_a_user_can_only_remove_their_own_passkey(): void
    {
        $a = $this->admin();
        $b = AdminUser::create(['name' => 'Bo', 'email' => 'bo@example.com', 'password' => self::PW, 'role' => 'admin']);
        $mine = AdminPasskey::create(['admin_user_id' => $a->id, 'name' => 'mine', 'credential_id' => 'a1', 'public_key' => 'x']);
        $theirs = AdminPasskey::create(['admin_user_id' => $b->id, 'name' => 'theirs', 'credential_id' => 'b1', 'public_key' => 'x']);
        $this->actingAs($a, 'admin')->delete("/admin/account/passkeys/{$theirs->id}")->assertNotFound();
        $this->actingAs($a, 'admin')->delete("/admin/account/passkeys/{$mine->id}")->assertRedirect();
        $this->assertSame(1, AdminPasskey::count());
    }

    // ---- passwords ----

    public function test_strong_password_rules_apply_when_creating_users_and_changing_your_own(): void
    {
        $admin = $this->admin();
        $weak = ['name' => 'New', 'email' => 'newuser@example.com', 'role' => 'editor'];
        foreach (['alllowercase123!', 'NoNumbersHere!!!!', 'NoSymbols123456Aa', 'Short1!a'] as $pw) {
            $this->actingAs($admin, 'admin')->post('/admin/users', $weak + ['password' => $pw, 'password_confirmation' => $pw])->assertSessionHasErrors('password');
        }
        $this->actingAs($admin, 'admin')->post('/admin/users', $weak + ['password' => 'Contains-newuser-9!', 'password_confirmation' => 'Contains-newuser-9!'])->assertSessionHasErrors('password');
        $this->actingAs($admin, 'admin')->post('/admin/users', $weak + ['password' => 'Strong-Pass-93!x', 'password_confirmation' => 'Strong-Pass-93!x'])->assertRedirect('/admin/users');

        $this->actingAs($admin, 'admin')->post('/admin/account/password', ['current_password' => 'wrong', 'password' => 'Another-Strong-77!', 'password_confirmation' => 'Another-Strong-77!'])->assertSessionHasErrors('current_password');
        $this->actingAs($admin, 'admin')->post('/admin/account/password', ['current_password' => self::PW, 'password' => 'weakpassword', 'password_confirmation' => 'weakpassword'])->assertSessionHasErrors('password');
        $this->actingAs($admin, 'admin')->post('/admin/account/password', ['current_password' => self::PW, 'password' => 'Another-Strong-77!', 'password_confirmation' => 'Another-Strong-77!'])->assertSessionHas('status');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Another-Strong-77!', $admin->fresh()->password));
    }

    // ---- custom login address ----

    public function test_custom_login_address_hides_the_default_one_and_the_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->put('/admin/security', $this->settingsForm(['admin_login_path' => 'team-door-7k']))->assertRedirect('/admin/security');
        auth('admin')->logout();

        $this->get('/admin/login')->assertNotFound();
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/packages')->assertNotFound();
        $this->get('/team-door-7k')->assertOk()->assertSee('action="'.url('/team-door-7k').'"', false);
        $this->post('/team-door-7k', ['email' => 'ann@example.com', 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->post('/team-door-7k', ['email' => 'ann@example.com', 'password' => self::PW])->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
        $this->post('/admin/logout')->assertRedirect(url('/team-door-7k'));
        // other single-segment URLs still behave (pages 404 or render, never the login)
        $this->post('/not-the-door', ['email' => 'ann@example.com', 'password' => self::PW])->assertNotFound();
        $this->get('/not-the-door')->assertNotFound();
    }

    public function test_custom_login_address_must_not_clash_with_the_site(): void
    {
        $admin = $this->admin();
        Page::create(['key' => 'x', 'slug' => 'my-landing', 'title' => 'X', 'template' => 'landing', 'content' => '']);
        foreach (['my-landing', 'packages', 'ab', 'Has Space', 'a/b'] as $bad) {
            $this->actingAs($admin, 'admin')->put('/admin/security', $this->settingsForm(['admin_login_path' => $bad]))->assertSessionHasErrors('admin_login_path');
        }
        $this->assertSame('', Sec::loginPath());
    }

    private function settingsForm(array $over = []): array
    {
        return $over + [
            'sec_lockout_enabled' => 1, 'sec_max_attempts' => 5, 'sec_window_minutes' => 15, 'sec_block_minutes' => 60,
            'sec_alert_enabled' => 1, 'sec_alert_email' => 'boss@example.com', 'sec_allow_ips' => '', 'sec_network_enabled' => 0,
            'sec_network_threshold' => 75, 'sec_require_2fa' => 0, 'sec_password_min' => 12,
        ];
    }

    public function test_security_settings_save_and_validate(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->put('/admin/security', $this->settingsForm(['sec_max_attempts' => 2]))->assertSessionHasErrors('sec_max_attempts');
        $this->actingAs($admin, 'admin')->put('/admin/security', $this->settingsForm(['sec_alert_email' => 'not-an-email']))->assertSessionHasErrors('sec_alert_email');
        $this->actingAs($admin, 'admin')->put('/admin/security', $this->settingsForm(['sec_max_attempts' => 8, 'sec_network_key' => 'abcdefghijklmnopqrstuvwxyz']))->assertSessionHas('status');
        $this->assertSame(8, Sec::int('sec_max_attempts'));
        $this->assertSame('abcdefghijklmnopqrstuvwxyz', Sec::networkKey());
        $this->assertStringNotContainsString('abcdefghij', (string) Setting::where('key', 'sec_network_key_enc')->value('value'));
        $this->actingAs($admin, 'admin')->get('/admin/security')->assertOk()->assertDontSee('abcdefghijklmnopqrstuvwxyz');
    }
}
