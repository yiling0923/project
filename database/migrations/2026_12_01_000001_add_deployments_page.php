<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * System › Deployments (2026-12-01): new menu page "deploys". Only the System Admin gets it;
 * Access Roles can switch it on for other roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        if (! DB::table('permissions')->where('key', 'deploys')->exists()) {
            DB::table('permissions')->insert(['key' => 'deploys', 'name' => 'Deployments', 'group' => 'Pages', 'created_at' => $now, 'updated_at' => $now]);
        }
        $pid = DB::table('permissions')->where('key', 'deploys')->value('id');
        foreach (DB::table('roles')->where('key', 'sysadmin')->pluck('id') as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $pid]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->where('key', 'deploys')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
