<?php

namespace Tests\Feature;

use App\Models\AdminPasskey;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Plays the part of the browser/authenticator with a real EC key pair, so the whole passkey registration and sign-in runs against the real verifier. */
class AdminPasskeyCeremonyTest extends TestCase
{
    use RefreshDatabase;

    private function b64u(string $b): string
    {
        return rtrim(strtr(base64_encode($b), '+/', '-_'), '=');
    }

    private function b64uDecode(string $s): string
    {
        return base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4));
    }

    private function cborBytes(string $b): string
    {
        $n = strlen($b);

        return ($n < 24 ? chr(0x40 | $n) : ($n < 256 ? "\x58".chr($n) : "\x59".pack('n', $n))).$b;
    }

    private function cborText(string $t): string
    {
        return chr(0x60 | strlen($t)).$t;
    }

    public function test_register_then_sign_in_with_a_passkey(): void
    {
        $user = AdminUser::create(['name' => 'Ann Admin', 'email' => 'ann@example.com', 'password' => 'Correct-Horse-9-Battery', 'role' => 'admin']);
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $rpIdHash = hash('sha256', $host, true);
        $origin = 'https://'.$host; // browsers only allow passkeys on https (or http://localhost)

        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (! $key) { // Windows XAMPP: PHP cannot find openssl.cnf on its own
            foreach (['C:/xampp/php/extras/ssl/openssl.cnf', 'C:/xampp/apache/conf/openssl.cnf'] as $cnf) {
                if (is_file($cnf) && ($key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC, 'config' => $cnf]))) {
                    break;
                }
            }
        }
        $key || $this->markTestSkipped('OpenSSL cannot create an EC key here.');
        $d = openssl_pkey_get_details($key);
        $credId = random_bytes(16);

        // --- register (signed-in user) ---
        $opts = $this->actingAs($user, 'admin')->postJson('/admin/account/passkeys/options')->assertOk()->json('publicKey');
        $cose = "\xA5\x01\x02\x03\x26\x20\x01\x21".$this->cborBytes($d['ec']['x'])."\x22".$this->cborBytes($d['ec']['y']);
        $authData = $rpIdHash."\x45".pack('N', 0)."\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0".pack('n', strlen($credId)).$credId.$cose;
        $att = "\xA3".$this->cborText('fmt').$this->cborText('none').$this->cborText('attStmt')."\xA0".$this->cborText('authData').$this->cborBytes($authData);
        $client = json_encode(['type' => 'webauthn.create', 'challenge' => $opts['challenge'], 'origin' => $origin]);

        $this->actingAs($user, 'admin')->postJson('/admin/account/passkeys', ['name' => 'Test key', 'clientDataJSON' => $this->b64u($client), 'attestationObject' => $this->b64u($att)])
            ->assertOk()->assertJson(['ok' => true]);
        $pk = AdminPasskey::firstOrFail();
        $this->assertSame($this->b64u($credId), $pk->credential_id);
        $this->assertSame('Test key', $pk->name);

        // --- sign in without a password ---
        auth('admin')->logout();
        $get = $this->postJson('/admin/passkey/options')->assertOk()->json('publicKey');
        $assertAuth = $rpIdHash."\x05".pack('N', 5);
        $clientGet = json_encode(['type' => 'webauthn.get', 'challenge' => $get['challenge'], 'origin' => $origin]);
        openssl_sign($assertAuth.hash('sha256', $clientGet, true), $sig, $key, OPENSSL_ALGO_SHA256);

        $payload = ['id' => $pk->credential_id, 'clientDataJSON' => $this->b64u($clientGet), 'authenticatorData' => $this->b64u($assertAuth), 'signature' => $this->b64u($sig)];
        $this->postJson('/admin/passkey/login', ['signature' => $this->b64u('bad')] + $payload)->assertStatus(422);
        $this->assertGuest('admin');

        // the failed try used up the challenge: ask for a fresh one, as the browser would
        $get = $this->postJson('/admin/passkey/options')->json('publicKey');
        $clientGet = json_encode(['type' => 'webauthn.get', 'challenge' => $get['challenge'], 'origin' => $origin]);
        openssl_sign($assertAuth.hash('sha256', $clientGet, true), $sig, $key, OPENSSL_ALGO_SHA256);
        $payload = ['clientDataJSON' => $this->b64u($clientGet), 'signature' => $this->b64u($sig)] + $payload;

        $this->postJson('/admin/passkey/login', $payload)->assertOk()->assertJsonStructure(['redirect']);
        $this->assertAuthenticated('admin');
        $this->assertSame(5, $pk->fresh()->sign_count);
        $this->assertNotNull($pk->fresh()->last_used_at);
    }
}
