<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finish a stage early (user 2026-11-25): a milestone whose tasks are all done only counts as Completed on its due date,
 * or earlier when the project's PM / PIC / Designer press "Finish <stage> now". finished_on = the day they pressed it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('milestones', function (Blueprint $table) {
            $table->date('finished_on')->nullable()->after('stage_index');
        });
    }

    public function down(): void
    {
        Schema::table('milestones', function (Blueprint $table) {
            $table->dropColumn('finished_on');
        });
    }
};
