<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Login system, step 3: Remember Me tokens, sign-in history and security log.
 * (Password reset tokens use Laravel's password_reset_tokens table; 2FA columns are on users, from Fortify.)
 */
return new class extends Migration
{
    public function up(): void
    {
        // One row per "Remember me" device. Only a SHA-256 hash of the token is stored.
        Schema::create('remember_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->index(['user_id', 'expires_at']);
        });

        // Every sign-in attempt and sign-out
        Schema::create('login_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // null when the username does not exist
            $table->string('username', 60);                                             // what was typed
            $table->enum('event', ['login', 'login_failed', 'two_factor_failed', 'locked', 'logout']);
            $table->boolean('via_remember')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['event', 'created_at']);
        });

        // Account security changes (password, 2FA, recovery codes, devices, unlock)
        Schema::create('security_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();             // whose account
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); // who did it
            $table->string('event', 60);                                                 // password_reset, two_factor_enabled …
            $table->string('ip_address', 45)->nullable();
            $table->string('detail', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_logs');
        Schema::dropIfExists('login_histories');
        Schema::dropIfExists('remember_tokens');
    }
};
