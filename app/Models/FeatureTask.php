<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One to-do inside a campaign feature (e.g. "Design the wheel artwork" under Lucky Spin). */
class FeatureTask extends Model
{
    protected $fillable = ['campaign_feature_id', 'rollout_id', 'name', 'description', 'assignee_id', 'due_date', 'status', 'submitted_at', 'rework_count', 'return_note', 'submit_note', 'submit_links', 'started_at', 'recorded_minutes', 'progress', 'blocked_category', 'blocked_note', 'blocked_since', 'blocked_by', 'ext_days', 'ext_due', 'ext_reason', 'ext_details', 'ext_by', 'done_at', 'done_by', 'created_by', 'ref_link'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'done_at' => 'datetime', 'submitted_at' => 'datetime', 'started_at' => 'datetime', 'submit_links' => 'array', 'blocked_since' => 'date', 'ext_due' => 'date'];
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(CampaignFeature::class, 'campaign_feature_id');
    }

    public function rollout(): BelongsTo
    {
        return $this->belongsTo(Rollout::class, 'rollout_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    /** Where the task is now (Done wins: done_at is the accepted date). */
    public function st(): TaskStatus
    {
        return $this->done_at ? TaskStatus::Done : (TaskStatus::tryFrom((string) $this->status) ?? TaskStatus::NotStarted);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(FeatureTaskUpdate::class)->latest('id');
    }

    public function isFlagged(): bool
    {
        return $this->blocked_category !== null && ! $this->isDone();
    }

    public function hasExtension(): bool
    {
        return $this->ext_days !== null && ! $this->isDone();
    }

    public function isLate(): bool
    {
        return ! $this->isDone() && $this->due_date && $this->due_date->isPast() && ! $this->due_date->isToday();
    }

    /** The clock is running (started, not yet submitted). */
    public function isRunning(): bool
    {
        return $this->started_at !== null;
    }

    /** Working minutes used: the finished stretches plus the one running now. */
    public function usedMinutes(): int
    {
        return (int) $this->recorded_minutes + ($this->started_at ? \App\Support\WorkTime::minutes($this->started_at, now()) : 0);
    }

    public function timeUsed(): string
    {
        if (! $this->started_at && ! $this->recorded_minutes) {
            return '–';
        }
        $m = $this->usedMinutes();

        return $m === 0 && $this->isRunning() ? 'In progress' : \App\Support\WorkTime::format($m);
    }

    public function timeTip(): string
    {
        return $this->started_at || $this->recorded_minutes ? \App\Support\WorkTime::tip($this->usedMinutes()) : '';
    }
}
