<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One "Submit for review": what was delivered and the links. round 2+ = after rework. */
class TaskSubmission extends Model
{
    protected $fillable = ['task_id', 'user_id', 'round', 'note', 'links'];

    protected function casts(): array
    {
        return ['links' => 'array'];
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
