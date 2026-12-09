<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Global Settings (mock js/system.js, System Admin only):
 *  - system_settings: 2FA on/off, session timeout, employee number format
 *  - roles.requires_two_factor: "Must use 2FA" per role
 *  - audit_logs: "Settings changed" and other system actions (for the Audit log page)
 * Starting values are the mock's: 2FA off, System Admin must use 2FA, 30 minutes, LN-{seq} / 4 digits / next 52.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('requires_two_factor')->default(false)->after('account_type');
        });
        DB::table('roles')->where('key', 'sysadmin')->update(['requires_two_factor' => true]);
        // role names as the mock shows them
        DB::table('roles')->where('key', 'ceo')->update(['name' => 'C-Level']);
        DB::table('roles')->where('key', 'head')->update(['name' => 'Head of Dept']);

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        $now = now();
        foreach ([
            'two_factor_enabled' => false,
            'session_timeout' => 30,
            'employee_number' => ['pattern' => 'LN-{seq}', 'digits' => 4, 'next' => 52],
        ] as $key => $value) {
            DB::table('system_settings')->insert(['key' => $key, 'value' => json_encode($value), 'created_at' => $now, 'updated_at' => $now]);
        }

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // who did it
            $table->string('action', 80);                                              // "Settings changed"
            $table->string('item', 150)->nullable();                                   // "Two-factor authentication"
            $table->text('detail')->nullable();                                        // "2FA: off → on"
            $table->enum('result', ['Success', 'Failed'])->default('Success');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('system_settings');
        DB::table('roles')->where('key', 'ceo')->update(['name' => 'CEO']);
        DB::table('roles')->where('key', 'head')->update(['name' => 'Head of Department']);
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('requires_two_factor');
        });
    }
};
