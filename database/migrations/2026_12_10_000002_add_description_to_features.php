<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['feature_library', 'campaign_features'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->text('description')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['feature_library', 'campaign_features'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('description');
            });
        }
    }
};
