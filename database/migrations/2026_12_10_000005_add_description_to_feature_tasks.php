<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_tasks', function (Blueprint $t) {
            $t->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('feature_tasks', function (Blueprint $t) {
            $t->dropColumn('description');
        });
    }
};
