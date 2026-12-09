<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One person in one group (a person is in at most one group); is_lead = team lead. */
class TeamMember extends Model
{
    protected $fillable = ['team_id', 'user_id', 'is_lead'];

    protected function casts(): array
    {
        return ['is_lead' => 'boolean'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
