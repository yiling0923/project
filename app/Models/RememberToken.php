<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One "Remember me" device. Only the SHA-256 hash of the cookie token is stored. */
class RememberToken extends Model
{
    public const DAYS = 30;

    protected $fillable = ['user_id', 'token_hash', 'ip_address', 'user_agent', 'last_used_at', 'expires_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
