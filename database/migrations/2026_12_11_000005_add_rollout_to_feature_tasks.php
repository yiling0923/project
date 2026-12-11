<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A campaign task can belong to one brand box (rollout); empty = shared by every brand of the feature (owner 2026-12-11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_tasks', function (Blueprint $t) {
            $t->foreignId('rollout_id')->nullable()->after('campaign_feature_id')->constrained('campaign_rollouts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('feature_tasks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('rollout_id');
        });
    }
};
