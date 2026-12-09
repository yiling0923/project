<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Models\Prerequisite;
use App\Models\User;
use App\Models\WorkLink;
use App\Models\WorkRequirement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What projects and campaigns share (mock js/work-list.js): status, hold, archive (= mock "cancelled"),
 * "features finished", staging / live links, requirements, prerequisites and the history.
 */
trait IsWork
{
    /** active | paused | completed | cancelled (mock pst) */
    public function isLive(): bool
    {
        return $this->status === 'active';
    }

    /** Completed or archived (mock closed). */
    public function isClosed(): bool
    {
        return in_array($this->status, ['completed', 'cancelled'], true);
    }

    /** In the Archive (mock shelvedX). */
    public function isShelved(): bool
    {
        return $this->is_archived || $this->status === 'cancelled';
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function featuresDoneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'features_done_by');
    }

    public function links(): HasMany
    {
        return $this->hasMany(WorkLink::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(WorkRequirement::class)->orderBy('id');
    }

    public function prerequisites(): HasMany
    {
        return $this->hasMany(Prerequisite::class)->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
    }

    public function link(string $kind): ?WorkLink
    {
        return $this->links->firstWhere('kind', $kind);
    }

    /** "Project" or "Campaign" */
    public function kind(): string
    {
        return class_basename($this);
    }

    /** Ids of the people in a role (pm | pic | designer | member). */
    public function roleIds(string $role): array
    {
        return $this->members->where('role', $role)->pluck('user_id')->all();
    }

    public function hasRole(User $u, string ...$roles): bool
    {
        return $this->members->contains(fn ($m) => $m->user_id === $u->id && in_array($m->role, $roles, true));
    }

    /** Project Managers, PICs, Designers in that order: [[User, 'Project Manager'], …] (mock teamOf). */
    public function team(): array
    {
        $label = ['pm' => 'Project Manager', 'pic' => 'PIC', 'designer' => 'Designer'];
        $out = [];
        foreach ($label as $role => $l) {
            foreach ($this->members->where('role', $role) as $m) {
                if ($m->user) {
                    $out[] = [$m->user, $l];
                }
            }
        }

        return $out;
    }
}
