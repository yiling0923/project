<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One to-do inside a campaign feature (e.g. "Design the wheel artwork" under Lucky Spin). */
class FeatureTask extends Model
{
    protected $fillable = ['campaign_feature_id', 'name', 'description', 'assignee_id', 'due_date', 'done_at', 'done_by', 'created_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'done_at' => 'datetime'];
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
}
