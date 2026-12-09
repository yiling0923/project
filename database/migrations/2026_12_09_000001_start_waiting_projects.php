<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2026-12-09 (user): a project starts by itself when it is created, nobody presses Start project any more.
 * Projects that were still waiting to start (stage 1) go to Planning now, and the Project Managers and PICs who had not
 * confirmed yet count as confirmed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('projects')->where('stage', 1)->where('status', 'active')->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }
        DB::table('project_members')->whereIn('project_id', $ids)->whereIn('role', ['pm', 'pic'])->where('confirmation', '!=', 'accepted')->update(['confirmation' => 'accepted']);
        DB::table('projects')->whereIn('id', $ids)->update(['stage' => 3]);
    }

    public function down(): void
    {
        // not reversible: we do not know which projects were waiting
    }
};
