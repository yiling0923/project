<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "System maintainer" access role (user 2026-11-24): people who help keep the system running but get less than a
 * System Admin. They still work in their department and get tasks. Starts as Staff + Employees + Global Settings +
 * Audit log; a System Admin changes the rest on System › Access Roles.
 */
return new class extends Migration
{
    private const PAGES = ['overview', 'work', 'mytasks', 'time', 'teams', 'orgchart', 'employees', 'settings', 'audit'];

    public function up(): void
    {
        if (DB::table('roles')->where('key', 'maint')->exists()) {
            return;
        }
        $now = now();
        $roleId = DB::table('roles')->insertGetId(['key' => 'maint', 'name' => 'System maintainer', 'account_type' => 'employee', 'created_at' => $now, 'updated_at' => $now]);
        $perm = DB::table('permissions')->whereIn('key', self::PAGES)->pluck('id');
        DB::table('permission_role')->insert($perm->map(fn ($id) => ['role_id' => $roleId, 'permission_id' => $id])->all());
    }

    public function down(): void
    {
        $id = DB::table('roles')->where('key', 'maint')->value('id');
        if ($id && ! DB::table('users')->where('role_id', $id)->exists()) {   // never drop a role someone still has
            DB::table('permission_role')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
        }
    }
};
