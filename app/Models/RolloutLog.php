<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A brand task's own history line (mock rollout.log). */
class RolloutLog extends Model
{
    protected $fillable = ['rollout_id', 'user_id', 'text'];

    public function rollout(): BelongsTo
    {
        return $this->belongsTo(Rollout::class, 'rollout_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
