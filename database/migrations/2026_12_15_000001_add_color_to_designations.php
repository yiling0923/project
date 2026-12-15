<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Career Ladder (People mockup, owner 2026-12-15): every designation has its own bar colour.
 * Existing rows get the colour of their track, so nothing looks different until someone changes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('designations', 'color')) {
            Schema::table('designations', fn (Blueprint $t) => $t->string('color', 7)->nullable()->after('track'));
        }
        $tracks = ['Entry' => '#9AA3B5', 'Individual Contributor' => '#0B5D5E', 'Management' => '#D9583B', 'Executive' => '#7C5CFF'];
        foreach (DB::table('designations')->whereNull('color')->get(['id', 'track']) as $d) {
            DB::table('designations')->where('id', $d->id)->update(['color' => $tracks[$d->track] ?? '#9AA3B5']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('designations', 'color')) {
            Schema::table('designations', fn (Blueprint $t) => $t->dropColumn('color'));
        }
    }
};
