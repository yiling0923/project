<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brand task PIC (user 2026-11-25): like a project task, a brand task has one PIC (one of the campaign's PICs), and
 * "Who works on it" only lists that PIC's department. Existing brand tasks get the campaign's first PIC.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_rollouts', function (Blueprint $table) {
            $table->foreignId('pic_id')->nullable()->after('brand_id')->constrained('users')->nullOnDelete();
        });
        foreach (DB::table('campaign_members')->where('role', 'pic')->orderBy('id')->get()->groupBy('campaign_id') as $campaignId => $pics) {
            DB::table('campaign_rollouts')->where('campaign_id', $campaignId)->whereNull('pic_id')->update(['pic_id' => $pics->first()->user_id]);
        }
    }

    public function down(): void
    {
        Schema::table('campaign_rollouts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pic_id');
        });
    }
};
