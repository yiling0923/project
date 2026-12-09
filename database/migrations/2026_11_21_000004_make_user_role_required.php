<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Every account must have a role (RBAC). Runs after the data was copied in 2026_11_21_000002. */
return new class extends Migration
{
    public function up(): void
    {
        $staff = DB::table('roles')->where('key', 'staff')->value('id');
        $client = DB::table('roles')->where('key', 'client')->value('id');
        DB::table('users')->whereNull('role_id')->where('account_type', 'employee')->update(['role_id' => $staff]);
        DB::table('users')->whereNull('role_id')->where('account_type', 'client')->update(['role_id' => $client]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->change();
        });
    }
};
