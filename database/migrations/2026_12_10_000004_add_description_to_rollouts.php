<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Brand task description (owner 2026-12-10). The old "note" stays for the on-hold reason. */
    public function up(): void
    {
        Schema::table('campaign_rollouts', function (Blueprint $t) {
            $t->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_rollouts', function (Blueprint $t) {
            $t->dropColumn('description');
        });
    }
};
