<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A daily progress update, or a note when the task is submitted, returned or reopened. */
class TaskUpdate extends Model
{
    protected $fillable = ['task_id', 'user_id', 'progress', 'note', 'kind', 'created_at'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
