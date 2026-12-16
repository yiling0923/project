<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Support\WorkTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Task extends Model
{
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    protected $fillable = [
        'project_id', 'milestone_id', 'assignee_id', 'reviewer_id', 'name', 'description', 'status', 'priority', 'progress',
        'due_date', 'created_on', 'started_on', 'started_at', 'submitted_at', 'done_on', 'accepted_by', 'accepted_on',
        'rework_count', 'recorded_minutes', 'previous_status', 'blocked_category', 'blocked_note', 'blocked_since',
        'blocked_by', 'unblock_requested_at', 'group_key', 'from_template', 'ref_link',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => Priority::class,
            'due_date' => 'date',
            'created_on' => 'date',
            'started_on' => 'date',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'done_on' => 'date',
            'accepted_on' => 'date',
            'blocked_since' => 'date',
            'unblock_requested_at' => 'datetime',
            'from_template' => 'boolean',
        ];
    }

    /* ---------- relations ---------- */

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /** Comments, oldest first. */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->oldest()->oldest('id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TaskUpdate::class)->latest()->latest('id');
    }

    public function latestUpdate(): HasOne
    {
        return $this->hasOne(TaskUpdate::class)->latestOfMany();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(TaskExtension::class)->latest();
    }

    public function pendingExtension(): HasOne
    {
        return $this->hasOne(TaskExtension::class)->where('status', 'Pending')->latestOfMany();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest()->latest('id');
    }

    /** Work / blocked stretches, oldest first (Time used). */
    public function timeLogs(): HasMany
    {
        return $this->hasMany(TaskTimeLog::class)->orderBy('started_at')->orderBy('id');
    }

    /* ---------- the clock (mock segs / cuts) ---------- */

    /** The clock is running: In progress / Paused, or Rework after the person pressed Start again. */
    public function isRunning(): bool
    {
        return match ($this->status) {
            TaskStatus::InProgress, TaskStatus::Paused => true,
            TaskStatus::Rework => (bool) $this->openLog(TaskTimeLog::WORK),
            default => false,
        };
    }

    public function openLog(string $kind): ?TaskTimeLog
    {
        return $this->timeLogs->first(fn (TaskTimeLog $l) => $l->kind === $kind && ! $l->ended_at);
    }

    /**
     * Start a work stretch now. A task started before task_time_logs existed first gets its old stretch
     * (started_at → submitted_at) written down, so that time is not lost.
     */
    public function startClock(int $userId): void
    {
        if ($this->timeLogs->isEmpty() && ($this->started_at || $this->started_on)) {
            // Old task: write its time down as one stretch, so Time used stays the same as before.
            // Not running (old Rework): it ends after the minutes it showed before, so it never stays open.
            $before = $this->usedMinutes();
            $from = $this->started_at ?? $this->started_on->copy()->setTime(10, 0);
            $this->timeLogs()->create(['user_id' => $this->assignee_id, 'kind' => TaskTimeLog::WORK, 'started_at' => $from,
                'ended_at' => $this->isRunning() ? null : WorkTime::after($from, $before)]);
            $this->unsetRelation('timeLogs');
        }
        if (! $this->openLog(TaskTimeLog::WORK)) {
            $this->timeLogs()->create(['user_id' => $userId, 'kind' => TaskTimeLog::WORK, 'started_at' => now()]);
        }
        $this->unsetRelation('timeLogs');
    }

    /** Blocked from now on: this time is taken out of Time used until Unblock (mock cuts). */
    public function startBlocked(int $userId): void
    {
        if (! $this->openLog(TaskTimeLog::BLOCKED)) {
            $this->timeLogs()->create(['user_id' => $userId, 'kind' => TaskTimeLog::BLOCKED, 'started_at' => now()]);
        }
        $this->unsetRelation('timeLogs');
    }

    /** Stop every running stretch of this kind (Submit stops work, Unblock stops blocked). */
    public function stopClock(string $kind = TaskTimeLog::WORK): void
    {
        $this->timeLogs()->where('kind', $kind)->whereNull('ended_at')->update(['ended_at' => now()]);
        $this->unsetRelation('timeLogs');
    }

    /**
     * Working minutes used (mock usedMin): every work stretch, minus the blocked time inside it.
     * Tasks with no stretches yet (started before task_time_logs) keep the old rule: started_at → submit.
     */
    public function usedMinutes(): int
    {
        $logs = $this->timeLogs;
        if ($logs->isEmpty()) {
            if (! $this->started_on && ! $this->started_at) {
                return 0;
            }
            $act = (int) $this->recorded_minutes;
            if ($act && (in_array($this->status, [TaskStatus::Done, TaskStatus::InReview], true) || ! $this->started_at)) {
                return $act;
            }
            $start = $this->started_at ?? $this->started_on->copy()->setTime(10, 0);

            return WorkTime::minutes($start, $this->submitted_at ?? Carbon::now());
        }
        $now = Carbon::now();
        $cuts = $logs->where('kind', TaskTimeLog::BLOCKED);
        $total = 0;
        foreach ($logs->where('kind', TaskTimeLog::WORK) as $w) {
            $a = $w->started_at;
            $b = $w->ended_at ?? $now;
            $used = WorkTime::minutes($a, $b);
            foreach ($cuts as $c) {
                $x = $c->started_at->max($a);
                $y = ($c->ended_at ?? $now)->min($b);
                if ($y->gt($x)) {
                    $used -= WorkTime::minutes($x, $y);
                }
            }
            $total += max(0, $used);
        }

        return $total;
    }

    /* ---------- display helpers (same rules as the mock) ---------- */

    /** TSK-001 */
    public function code(): string
    {
        return 'TSK-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function prog(): int
    {
        return $this->status === TaskStatus::Done ? 100 : (int) $this->progress;
    }

    /** + future, - past, 0 today */
    public function daysLeft(): int
    {
        return (int) Carbon::today()->diffInDays($this->due_date, false);
    }

    /**
     * 🚩 Flagged (user 2026-11-25): someone said what problem they hit. Not a lock: the status stays, the clock goes on,
     * the row turns red until "Problem solved". Stored in blocked_category / blocked_note / blocked_since / blocked_by.
     */
    public function isFlagged(): bool
    {
        return $this->blocked_since !== null && $this->status !== TaskStatus::Done;
    }

    public function isOverdue(): bool
    {
        return ! in_array($this->status, [TaskStatus::Done, TaskStatus::InReview], true) && $this->daysLeft() < 0;
    }

    /** Not finished and the due date is today or already past: show the date in red (user 2026-11-24). */
    /** Default order everywhere (user 2026-11-25): 0 = 🚩 flagged, 1 = due today or late (red date), 2 = the rest, 3 = Done. */
    public function rank(): int
    {
        return match (true) {
            $this->status === TaskStatus::Done => 3,
            $this->isFlagged() => 0,
            $this->isDueOrLate() => 1,
            default => 2,
        };
    }

    public function isDueOrLate(): bool
    {
        return ! in_array($this->status, [TaskStatus::Done, TaskStatus::InReview], true) && $this->daysLeft() <= 0;
    }

    /** red = late / today / tomorrow · amber = in 2 days · '' = fine */
    public function dueLevel(): string
    {
        if (in_array($this->status, [TaskStatus::Done, TaskStatus::InReview], true)) {
            return '';
        }

        return $this->daysLeft() <= 1 ? 'red' : ($this->daysLeft() <= 2 ? 'amber' : '');
    }

    public function progressLevel(): string
    {
        return $this->status === TaskStatus::Done || $this->prog() >= 100 ? 'done' : $this->dueLevel();
    }

    /** The project is active (tasks of paused / closed projects cannot be worked on). */
    public function isLive(): bool
    {
        return $this->project->isActive();
    }

    /** In progress / Rework with no update written today (working days only). */
    public function noUpdateToday(): bool
    {
        // Rework waiting for Start has no clock running yet, so no update is due (they press Start first)
        if (! in_array($this->status, [TaskStatus::InProgress, TaskStatus::Rework], true) || ! $this->isRunning() || ! $this->isLive() || Carbon::today()->isWeekend()) {
            return false;
        }

        // started (or its rework started) today → the first update is due tomorrow
        $began = $this->status === TaskStatus::Rework ? $this->openLog(TaskTimeLog::WORK)?->started_at : ($this->started_at ?? $this->started_on);
        if ($began && $began->isToday()) {
            return false;
        }

        return ! $this->latestUpdate || ! $this->latestUpdate->created_at->isToday();
    }

    /** "3h 20m", "2d 5h", or "–" when not started. */
    public function timeUsed(): string
    {
        if (! $this->started_on && ! $this->started_at) {
            return '–';
        }
        $m = $this->usedMinutes();

        return $m === 0 && $this->isRunning() ? 'In progress' : WorkTime::format($m);   // mock says "Just started"; user 2026-11-24: "In progress"
    }

    /** Exact time for the Time used tooltip ("14h 1m of working time"), empty when not started. */
    public function timeTip(): string
    {
        return $this->started_on || $this->started_at ? WorkTime::tip($this->usedMinutes()) : '';
    }
}
