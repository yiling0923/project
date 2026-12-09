<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One stretch of time on a task: 'work' (Start → Submit) or 'blocked' (Blocked → Unblock). ended_at null = running. */
class TaskTimeLog extends Model
{
    public const WORK = 'work';

    public const BLOCKED = 'blocked';

    protected $fillable = ['task_id', 'user_id', 'kind', 'started_at', 'ended_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
