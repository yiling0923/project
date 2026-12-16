<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Material" on a task is free text (links, notes; one per line), so the column holds more than 500 characters (owner 2026-12-16). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['tasks', 'feature_tasks'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->text('ref_link')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['tasks', 'feature_tasks'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('ref_link', 500)->nullable()->change();
            });
        }
    }
};
