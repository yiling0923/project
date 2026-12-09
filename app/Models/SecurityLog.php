<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'actor_id', 'event', 'ip_address', 'detail'];

    public static function record(User $user, string $event, ?string $detail = null, ?User $actor = null): void
    {
        static::create([
            'user_id' => $user->id, 'actor_id' => ($actor ?? auth()->user() ?? $user)->id, 'event' => $event,
            'ip_address' => request()?->ip(), 'detail' => $detail,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
