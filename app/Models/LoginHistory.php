<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'username', 'event', 'via_remember', 'ip_address', 'user_agent', 'note'];

    protected function casts(): array
    {
        return ['via_remember' => 'boolean'];
    }

    public static function record(string $event, ?User $user, string $username, ?string $note = null, bool $viaRemember = false): void
    {
        $r = request();
        static::create([
            'user_id' => $user?->id, 'username' => mb_substr($username, 0, 60), 'event' => $event, 'via_remember' => $viaRemember,
            'ip_address' => $r?->ip(), 'user_agent' => mb_substr((string) $r?->userAgent(), 0, 255), 'note' => $note,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
