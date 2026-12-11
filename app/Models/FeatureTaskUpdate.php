<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line in the life of a feature task (an update, a submit, a return, a flag, an extension …). */
class FeatureTaskUpdate extends Model
{
    protected $fillable = ['feature_task_id', 'user_id', 'kind', 'progress', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
