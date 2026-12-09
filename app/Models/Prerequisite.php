<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Something to get ready before work starts, with an owner and a due date (mock prereq). */
class Prerequisite extends Model
{
    /** Mock PRE_STATUS */
    public const STATUSES = ['Pending', 'In progress', 'Blocked', 'Done'];

    public const EXTERNAL = 'External / client';

    protected $fillable = ['project_id', 'campaign_id', 'item', 'owner_id', 'owner_label', 'due_date', 'status', 'note'];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(PrerequisiteFile::class)->orderBy('id');
    }

    public function ownerName(): string
    {
        return $this->owner?->name ?? ($this->owner_label ?: '—');
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'Done' && $this->due_date->lt(today());
    }
}
