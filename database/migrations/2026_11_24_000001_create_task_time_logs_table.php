<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Time used, the mock's way (segs + cuts): every Start → Submit is one 'work' row, every Blocked → Unblock is one
 * 'blocked' row. Time used = working minutes of all 'work' rows minus the 'blocked' time inside them.
 * ended_at NULL = still running.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // who started it
            $table->string('kind', 10);                                                 // work | blocked
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_time_logs');
    }
};
