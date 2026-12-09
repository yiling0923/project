<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 🚩 is a flag now, not a lock (user 2026-11-25). Tasks that are still "Blocked" go back to the status they had
 * (previous_status, or In progress / Not started) and keep their problem as a red flag (blocked_category / note /
 * since / by stay). A blocked stretch that is still running is closed: from now on the time counts again.
 * Nothing is deleted. down() puts the tasks back to Blocked.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (DB::table('tasks')->where('status', 'Blocked')->get() as $t) {
            $back = $t->previous_status && $t->previous_status !== 'Blocked' ? $t->previous_status
                : ($t->started_on ? 'In progress' : 'Not started');
            DB::table('tasks')->where('id', $t->id)->update([
                'status' => $back, 'previous_status' => 'Blocked', 'unblock_requested_at' => null,   // previous_status = Blocked marks it for down()
                'blocked_since' => $t->blocked_since ?? $now->toDateString(), 'updated_at' => $now,
            ]);
            DB::table('task_time_logs')->where('task_id', $t->id)->where('kind', 'blocked')->whereNull('ended_at')->update(['ended_at' => $now]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('tasks')->where('previous_status', 'Blocked')->get() as $t) {
            DB::table('tasks')->where('id', $t->id)->update(['status' => 'Blocked', 'previous_status' => $t->status]);
        }
    }
};
