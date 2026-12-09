<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Record delay / blocker: who caused it, the cause, working days lost, who was affected. */
class TaskDelay extends Model
{
    protected $fillable = [
        'project_id', 'task_id', 'task_name', 'responsible_id', 'responsible_label', 'cause', 'happened_on', 'days_lost',
        'note', 'affected_user_ids', 'recorded_by', 'is_open', 'closed_on',
    ];

    protected function casts(): array
    {
        return ['happened_on' => 'date', 'closed_on' => 'date', 'affected_user_ids' => 'array', 'is_open' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function responsibleName(): string
    {
        return $this->responsible?->name ?? (string) $this->responsible_label;
    }
}
