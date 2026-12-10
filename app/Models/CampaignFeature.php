<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A feature of one campaign, e.g. Lucky Spin (mock c.features). Brand tasks keep their own titles. */
class CampaignFeature extends Model
{
    protected $fillable = ['campaign_id', 'name', 'description'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(FeatureTask::class)->orderByRaw('done_at is not null')->orderBy('id');
    }

    public function rollouts(): HasMany
    {
        return $this->hasMany(Rollout::class);
    }
}
