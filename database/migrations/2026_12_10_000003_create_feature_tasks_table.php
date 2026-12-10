<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A small to-do list inside each campaign feature (owner 2026-12-10). */
    public function up(): void
    {
        Schema::create('feature_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_feature_id')->constrained('campaign_features')->cascadeOnDelete();
            $t->string('name', 200);
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('due_date')->nullable();
            $t->timestamp('done_at')->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_tasks');
    }
};
