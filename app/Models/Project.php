<?php

namespace App\Models;

use App\Models\Concerns\IsWork;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A project (mock js/work-list.js + project.js).
 * stage: 1 Waiting for confirmation · (2 not used) · 3 Planning · 4 Development (dev_stage 0–4) · 5 Closed.
 * status: active | paused (on hold) | completed | cancelled (= archived, is_archived).
 */
class Project extends Model
{
    use IsWork;
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    /** Mock STAGES (index = stage) and DEV (index = dev_stage). */
    public const STAGES = ['Open project', 'Waiting to start', 'Planning', 'Planning', 'Development', 'Closed'];

    public const DEV = ['Foundation', 'Features', 'Integration', 'Testing', 'Launch and close'];

    /** Mock BAR: the six steps a milestone belongs to (milestones.stage_index). */
    public const BAR = ['Preparation', 'Foundation', 'Features', 'Integration', 'Testing', 'Launch and close'];

    protected $fillable = [
        'name', 'client_name', 'client_id', 'template_id', 'description', 'departments', 'stage', 'dev_stage', 'status', 'priority',
        'start_date', 'end_date', 'opened_by', 'opened_on', 'closed_on',
        'hold_since', 'hold_category', 'hold_note', 'hold_until',
        'is_archived', 'prev_status', 'archived_on', 'archive_category', 'archive_note',
        'features_done_by', 'features_done_on', 'features_done_note', 'close_note', 'live_on', 'skipped_stages',
    ];

    protected function casts(): array
    {
        return [
            'departments' => 'array',
            'skipped_stages' => 'array',
            'is_archived' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'opened_on' => 'date',
            'closed_on' => 'date',
            'hold_since' => 'date',
            'hold_until' => 'date',
            'archived_on' => 'date',
            'features_done_on' => 'date',
            'live_on' => 'date',
        ];
    }

    /** PRJ-001 */
    public function code(): string
    {
        return 'PRJ-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ProjectTemplate::class, 'template_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')->withPivot('role', 'confirmation')->withTimestamps();
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('due_date');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function delays(): HasMany
    {
        return $this->hasMany(TaskDelay::class);
    }

    /** "Internal" or the client's name. */
    public function clientLabel(): string
    {
        return $this->client?->name ?? ($this->client_name ?: 'Internal');
    }

    /** Project Manager or PIC who has accepted. They can plan, review and edit tasks. */
    public function isManagedBy(User $user): bool
    {
        return $this->members->contains(fn (ProjectMember $m) => $m->user_id === $user->id
            && in_array($m->role, ['pm', 'pic'], true) && $m->confirmation === 'accepted');
    }

    public function isDesigner(User $user): bool
    {
        return $this->members->contains(fn (ProjectMember $m) => $m->user_id === $user->id && $m->role === 'designer');
    }

    /** Every PM and PIC has accepted (milestones and tasks open only then). */
    public function allConfirmed(): bool
    {
        return $this->members->whereIn('role', ['pm', 'pic'])->every(fn (ProjectMember $m) => $m->confirmation === 'accepted');
    }

    public function anyDeclined(): bool
    {
        return $this->members->whereIn('role', ['pm', 'pic'])->contains(fn (ProjectMember $m) => $m->confirmation === 'declined');
    }

    /**
     * 'pm' / 'pic' / 'designer' when this person may press "Start project" (user 2026-11-25: one of them starts it,
     * nobody has to wait for everyone to confirm). Only while it is still waiting to start.
     */
    public function pendingFor(User $u): ?string
    {
        if ($this->stage !== 1 || $this->status !== 'active') {
            return null;
        }
        foreach (['pm', 'pic', 'designer'] as $role) {
            if ($this->members->contains(fn ($m) => $m->user_id === $u->id && $m->role === $role)) {
                return $role;
            }
        }

        return null;
    }

    /** Mock stageLabel / stageCls. */
    public function stageLabel(): string
    {
        return match (true) {
            $this->status === 'paused' => 'On hold',
            $this->status === 'cancelled' => 'Archived',
            $this->status === 'completed' => 'Completed',
            $this->anyDeclined() => 'Declined',
            $this->stage === 4 => self::DEV[$this->dev_stage ?? 0] ?? 'Development',
            default => self::STAGES[$this->stage] ?? '—',
        };
    }

    public function stageClass(): string
    {
        return match (true) {
            $this->status === 'paused' => 'c-orange',
            $this->status === 'cancelled' => 'c-gray',
            $this->status === 'completed' => 'c-green',
            $this->anyDeclined() => 'c-red',
            default => ['c-gray', 'c-amber', 'c-violet', 'c-violet', 'c-sky', 'c-gray'][$this->stage] ?? 'c-gray',
        };
    }

    /** Stage-bar index: 0 before development, then dev_stage + 1 (mock curIdx). */
    public function barIndex(): int
    {
        return $this->stage < 4 ? 0 : ($this->dev_stage ?? 0) + 1;
    }
}
