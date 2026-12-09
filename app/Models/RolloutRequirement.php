<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One saved version of a brand task's requirements form (mock rollout.reqs). Never edited or deleted. */
class RolloutRequirement extends Model
{
    /** Mock REQ_FIELDS: key => label */
    public const FIELDS = ['objective' => 'Objective', 'mechanics' => 'Mechanics & rules', 'period' => 'Event period', 'rewards' => 'Rewards & budget',
        'audience' => 'Target players', 'languages' => 'Languages & copy', 'assets' => 'Assets from client', 'notes' => 'Other notes'];

    /** Example text in each empty box (the same for every brand task, user 2026-11-25). */
    public const EXAMPLES = [
        'objective' => 'e.g. Get players to log in every day during the event and bring back players who stopped playing.',
        'mechanics' => 'e.g. Players finish daily missions to earn stars. 10 stars = 1 reward box. One reward per player per day.',
        'period' => 'e.g. 1/12 10:00 – 31/12 23:59 (GMT+7)',
        'rewards' => 'e.g. Top 100 players: 500 coins each. Budget USD 2,000.',
        'audience' => 'e.g. All players level 10 and above, Vietnam server only',
        'languages' => 'e.g. Vietnamese and English. Banner title: "Christmas Missions"',
        'assets' => 'e.g. Logo (PNG), banner 1920×600, reward icons. Link to the shared folder.',
        'notes' => 'e.g. Anything else the team should know: limits, things to avoid, contact person.',
    ];

    protected $fillable = ['rollout_id', 'version', 'user_id', 'fields', 'copied_from_rollout_id'];

    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    public function rollout(): BelongsTo
    {
        return $this->belongsTo(Rollout::class, 'rollout_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
