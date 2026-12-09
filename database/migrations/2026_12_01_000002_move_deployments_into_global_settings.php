<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deployments moved into Global Settings as a tab (2026-12-01, same day as 000001), so it uses the "settings" permission.
 * The separate "deploys" page permission is no longer used.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('permissions')->where('key', 'deploys')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // nothing to bring back: 000001's down() is a no-op once the row is gone
    }
};
