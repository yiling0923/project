<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line in the bell's "Updates" (mock notify.js). kind: act | good | warn | bad | info;
 * link_type: confirm | project | campaign | roll | task.
 */
class UserNotification extends Model
{
    protected $fillable = ['user_id', 'kind', 'title', 'sub', 'link_type', 'link_id', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
