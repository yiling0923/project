<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('client_name')->nullable();
            $table->text('description')->nullable();
            $table->json('departments')->nullable();                 // ["Back End", "Front End"]
            $table->unsignedTinyInteger('stage')->default(1);        // 1 Open · 2 Waiting for confirmation · 3 Planning · 4 Development · 5 Closed
            $table->unsignedTinyInteger('dev_stage')->default(0);    // 0 Foundation … 4 Launch and close
            $table->string('status', 20)->default('active');         // active | paused | completed | cancelled
            $table->string('priority', 10)->default('normal');       // urgent | normal | low
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('opened_on')->nullable();
            $table->date('closed_on')->nullable();
            // On hold details (status = paused)
            $table->date('hold_since')->nullable();
            $table->string('hold_category')->nullable();
            $table->text('hold_note')->nullable();
            $table->date('hold_until')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);                              // pm | pic | designer
            $table->string('confirmation', 20)->default('accepted'); // pending | accepted | declined
            $table->timestamps();

            $table->unique(['project_id', 'user_id', 'role']);
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('due_date');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('stage_index')->default(0);  // 0 Preparation · 1 Foundation · 2 Features · 3 Integration · 4 Testing · 5 Launch
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
    }
};
