<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One to-do inside a campaign feature (e.g. "Design the wheel artwork" under Lucky Spin). */
class FeatureTask extends Model
{
    protected $fillable = ['campaign_feature_id', 'name', 'description', 'assignee_id', 'due_date', 'status', 'submitted_at', 'rework_count', 'return_note', 'submit_note', 'submit_links', 'done_at', 'done_by', 'created_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'done_at' => 'datetime', 'submitted_at' => 'datetime', 'submit_links' => 'array'];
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
}
