<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Take the "System maintainer" access role away again (user 2026-11-24: not wanted). Added by 000004 and given the
 * Organization pages by 000005. System access on Add / Edit employee is now None or System Admin only.
 * The role is only removed while nobody has it; down() puts it back with the same pages.
 */
return new class extends Migration
{
    private const PAGES = ['overview', 'work', 'mytasks', 'time', 'teams', 'orgchart', 'employees', 'settings', 'audit', 'departments', 'designations'];

    public function up(): void
    {
        $id = DB::table('roles')->where('key', 'maint')->value('id');
        if (! $id) {
            return;
        }
        if (DB::table('users')->where('role_id', $id)->exists()) {   // never take a role from someone who still has it
            throw new RuntimeException('Someone still has the System maintainer role: change their System access first.');
        }
        DB::table('permission_role')->where('role_id', $id)->delete();
        DB::table('roles')->where('id', $id)->delete();
    }

    public function down(): void
    {
        if (DB::table('roles')->where('key', 'maint')->exists()) {
            return;
        }
        $now = now();
        $roleId = DB::table('roles')->insertGetId(['key' => 'maint', 'name' => 'System maintainer', 'account_type' => 'employee', 'created_at' => $now, 'updated_at' => $now]);
        $perm = DB::table('permissions')->whereIn('key', self::PAGES)->pluck('id');
        DB::table('permission_role')->insert($perm->map(fn ($pid) => ['role_id' => $roleId, 'permission_id' => $pid])->all());
    }
};
