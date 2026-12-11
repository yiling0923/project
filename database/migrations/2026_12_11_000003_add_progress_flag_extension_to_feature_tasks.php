<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Feature tasks get what project tasks have: progress updates, a 🚩 flag, extension requests, and a history of each task. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress')->default(0)->after('status');
            $table->string('blocked_category', 80)->nullable()->after('return_note');   // 🚩 cause
            $table->text('blocked_note')->nullable()->after('blocked_category');
            $table->date('blocked_since')->nullable()->after('blocked_note');
            $table->unsignedBigInteger('blocked_by')->nullable()->after('blocked_since');
            $table->unsignedTinyInteger('ext_days')->nullable()->after('submit_links');   // extra time asked for (pending when set)
            $table->date('ext_due')->nullable()->after('ext_days');
            $table->string('ext_reason', 60)->nullable()->after('ext_due');
            $table->text('ext_details')->nullable()->after('ext_reason');
            $table->unsignedBigInteger('ext_by')->nullable()->after('ext_details');
        });
        Schema::create('feature_task_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_task_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('kind', 20);                      // update | start | submit | accept | return | reopen | flag | unflag | ext | ext-yes | ext-no
            $table->unsignedTinyInteger('progress')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['feature_task_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_task_updates');
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->dropColumn(['progress', 'blocked_category', 'blocked_note', 'blocked_since', 'blocked_by', 'ext_days', 'ext_due', 'ext_reason', 'ext_details', 'ext_by']);
        });
    }
};
