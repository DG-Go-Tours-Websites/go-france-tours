<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $t) {
            $t->text('two_factor_secret_enc')->nullable();
            $t->text('two_factor_recovery_enc')->nullable(); // JSON list of sha256 hashes of the unused backup codes, encrypted
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->unsignedBigInteger('two_factor_last_step')->nullable(); // last accepted 30-second step (a code works once)
            $t->timestamp('password_changed_at')->nullable();
        });

        Schema::create('admin_passkeys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('credential_id', 400)->unique(); // base64url
            $t->text('public_key'); // PEM
            $t->unsignedBigInteger('sign_count')->default(0);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('login_failures', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45)->index();
            $t->string('email', 150)->nullable();
            $t->string('stage', 20)->default('password'); // password | code | passkey
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('ip_blocks', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45)->unique();
            $t->string('source', 12)->default('local'); // local | network | manual
            $t->string('reason', 255)->nullable();
            $t->unsignedInteger('failed_count')->default(0);
            $t->timestamp('blocked_until')->nullable(); // null = until an administrator lifts it
            $t->timestamp('alerted_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_blocks');
        Schema::dropIfExists('login_failures');
        Schema::dropIfExists('admin_passkeys');
        Schema::table('admin_users', fn (Blueprint $t) => $t->dropColumn(['two_factor_secret_enc', 'two_factor_recovery_enc', 'two_factor_confirmed_at', 'two_factor_last_step', 'password_changed_at']));
    }
};
