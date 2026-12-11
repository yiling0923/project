<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One to-do inside a campaign feature (e.g. "Design the wheel artwork" under Lucky Spin). */
class FeatureTask extends Model
{
    protected $fillable = ['campaign_feature_id', 'name', 'description', 'assignee_id', 'due_date', 'status', 'submitted_at', 'rework_count', 'return_note', 'submit_note', 'submit_links', 'progress', 'blocked_category', 'blocked_note', 'blocked_since', 'blocked_by', 'ext_days', 'ext_due', 'ext_reason', 'ext_details', 'ext_by', 'done_at', 'done_by', 'created_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'done_at' => 'datetime', 'submitted_at' => 'datetime', 'submit_links' => 'array', 'blocked_since' => 'date', 'ext_due' => 'date'];
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(CampaignFeature::class, 'campaign_feature_id');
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
}
