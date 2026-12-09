<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assignee_id')->constrained('users');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->string('name');
            $table->string('status', 20)->default('Not started');   // see App\Enums\TaskStatus
            $table->string('priority', 10)->default('normal');      // urgent | normal | low
            $table->unsignedTinyInteger('progress')->default(0);    // 0–100
            $table->date('due_date');
            $table->date('created_on');                              // the "Created" column
            $table->date('started_on')->nullable();
            $table->dateTime('started_at')->nullable();             // exact start, used for "Time used"
            $table->dateTime('submitted_at')->nullable();
            $table->date('done_on')->nullable();                     // date the work was submitted
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('accepted_on')->nullable();
            $table->unsignedSmallInteger('rework_count')->default(0);
            $table->unsignedInteger('recorded_minutes')->default(0); // working minutes recorded on submit
            $table->string('previous_status', 20)->nullable();      // status before it was blocked
            $table->string('blocked_category')->nullable();
            $table->text('blocked_note')->nullable();
            $table->date('blocked_since')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('group_key', 40)->nullable();            // one task shared by several people
            $table->boolean('from_template')->default(false);
            $table->timestamps();

            $table->index(['assignee_id', 'status']);
            $table->index('due_date');
        });

        Schema::create('task_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->unsignedTinyInteger('progress');
            $table->text('note');
            $table->string('kind', 20)->default('update');          // update | submit | return | reopen
            $table->timestamps();
        });

        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->unsignedSmallInteger('round')->default(1);
            $table->text('note');
            $table->json('links')->nullable();
            $table->timestamps();
        });

        Schema::create('task_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->unsignedTinyInteger('days');
            $table->string('reason_type');
            $table->text('details');
            $table->date('old_due_date');
            $table->date('new_due_date');
            $table->string('status', 20)->default('Pending');       // Pending | Approved | Rejected
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('task_delays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('responsible_label')->nullable();        // e.g. Client / external party (no user)
            $table->string('cause');
            $table->date('happened_on');
            $table->unsignedTinyInteger('days_lost')->default(0);
            $table->text('note');
            $table->json('affected_user_ids')->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->boolean('is_open')->default(true);
            $table->date('closed_on')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');                                // Work accepted, Returned for rework …
            $table->text('detail')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('task_delays');
        Schema::dropIfExists('task_extensions');
        Schema::dropIfExists('task_submissions');
        Schema::dropIfExists('task_updates');
        Schema::dropIfExists('tasks');
    }
};
