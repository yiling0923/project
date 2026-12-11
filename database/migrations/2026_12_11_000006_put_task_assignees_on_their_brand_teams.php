<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Data fix: whoever already holds a campaign task joins the team of the brand box(es) it is for (owner 2026-12-11). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('feature_tasks')->whereNotNull('assignee_id')->get(['campaign_feature_id', 'rollout_id', 'assignee_id']) as $t) {
            $boxes = $t->rollout_id ? [$t->rollout_id] : DB::table('campaign_rollouts')->where('campaign_feature_id', $t->campaign_feature_id)->pluck('id')->all();
            foreach ($boxes as $rid) {
                if (! DB::table('rollout_user')->where('rollout_id', $rid)->where('user_id', $t->assignee_id)->exists()) {
                    DB::table('rollout_user')->insert(['rollout_id' => $rid, 'user_id' => $t->assignee_id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void {}
};
