<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Request extension: extra days + reason. The reviewer or a Project Manager approves or rejects. */
class TaskExtension extends Model
{
    protected $fillable = [
        'task_id', 'requested_by', 'days', 'reason_type', 'details', 'old_due_date', 'new_due_date',
        'status', 'decided_by', 'decision_note', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['old_due_date' => 'date', 'new_due_date' => 'date', 'decided_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
