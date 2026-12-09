<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Departments get a saved order (user 2026-12-01: drag and drop on Organization › Departments). Before, the order came from
 * the fixed list in config/pms.php (dept_colors); the migration writes that same order into the new column, so nothing
 * moves until someone drags. Departments not in that list keep coming after it, oldest first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->unsignedSmallInteger('position')->default(0)->after('color');
        });
        $order = array_keys((array) config('pms.dept_colors'));
        DB::table('departments')->orderBy('id')->get(['id', 'name'])
            ->sortBy(fn ($d) => [($i = array_search($d->name, $order, true)) === false ? 99 : $i, $d->id])
            ->values()->each(fn ($d, $i) => DB::table('departments')->where('id', $d->id)->update(['position' => $i + 1]));
    }

    public function down(): void
    {
        Schema::table('departments', fn (Blueprint $table) => $table->dropColumn('position'));
    }
};
