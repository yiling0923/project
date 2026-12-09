<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** People › Teams (mock js/org.js): a group inside a department, with optional team leads. */
class Team extends Model
{
    /** Fixed by the owner: Joe Ho and Ee Xin; can never be edited or deleted. */
    public const LOCKED = 'Product Team';

    protected $fillable = ['name', 'department_id', 'is_locked'];

    protected function casts(): array
    {
        return ['is_locked' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }
}
