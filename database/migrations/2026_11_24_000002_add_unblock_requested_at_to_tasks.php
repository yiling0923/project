<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Request unblock (user 2026-11-24): while a task is Blocked, the person doing it asks the PM / PIC / Designer to
 * unblock it. When they asked; cleared on Unblock or a new block. What changed is in activity_logs ("Unblock requested").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dateTime('unblock_requested_at')->nullable()->after('blocked_by');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('unblock_requested_at');
        });
    }
};
