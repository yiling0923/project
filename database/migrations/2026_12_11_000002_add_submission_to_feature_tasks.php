<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the person says they delivered (and the links) when they submit a feature task for review, like a project task. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->text('submit_note')->nullable()->after('return_note');
            $table->json('submit_links')->nullable()->after('submit_note');
        });
    }

    public function down(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->dropColumn(['submit_note', 'submit_links']);
        });
    }
};
