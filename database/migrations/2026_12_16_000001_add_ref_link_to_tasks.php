<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional API / staging link on every task (owner 2026-12-16). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['tasks', 'feature_tasks'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('ref_link', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['tasks', 'feature_tasks'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn('ref_link');
            });
        }
    }
};
