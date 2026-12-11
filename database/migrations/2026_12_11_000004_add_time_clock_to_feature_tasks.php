<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Time used" for a feature task: the clock runs from Start (or the first update) until Submit, working hours only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('submitted_at');                  // the clock is running while this is set
            $table->unsignedInteger('recorded_minutes')->default(0)->after('started_at');       // working minutes of the finished stretches
        });
    }

    public function down(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'recorded_minutes']);
        });
    }
};
