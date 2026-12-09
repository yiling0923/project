<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->nullable()->unique()->after('name');
            $table->string('position', 60)->nullable()->after('email');        // shown on screen, e.g. "Senior 2"
            $table->string('level', 10)->nullable()->after('position');        // CEO | GM | HEAD | S2 | S1 | J2 | J1 | IN
            $table->string('department', 60)->nullable()->after('level');      // e.g. "Back End"
            $table->string('role', 20)->default('staff')->after('department'); // access group: sysadmin, ceo, gm, prod, head, partner, staff
            $table->string('company', 100)->nullable()->after('role');         // external partners only
            $table->boolean('is_partner')->default(false)->after('company');
            $table->boolean('is_active')->default(true)->after('is_partner');
            $table->unsignedSmallInteger('avatar_index')->nullable()->after('is_active'); // avatar colour slot (same order as the mock)
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'position', 'level', 'department', 'role', 'company', 'is_partner', 'is_active', 'avatar_index']);
        });
    }
};
