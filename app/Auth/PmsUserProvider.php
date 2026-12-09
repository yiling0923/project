<?php

namespace App\Auth;

use App\Models\RememberToken;
use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Same as Laravel's Eloquent provider, but "Remember me" tokens live in remember_tokens:
 *  - one row per device, so signing out on one device does not sign out the others
 *  - only a SHA-256 hash is stored (the cookie holds the real token, encrypted by Laravel)
 *  - every token expires after RememberToken::DAYS days and is deleted on sign-out
 *  - switched-off or locked accounts cannot come back in with an old cookie
 */
class PmsUserProvider extends EloquentUserProvider
{
    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        /** @var User|null $user */
        $user = $this->retrieveById($identifier);
        if (! $user || ! $token || ! $user->is_active || $user->isLocked()) {
            return null;
        }

        $row = RememberToken::where('user_id', $user->id)
            ->where('token_hash', RememberToken::hash($token))
            ->where('expires_at', '>', now())
            ->first();
        if (! $row) {
            return null;
        }

        $row->forceFill(['last_used_at' => now()])->save();
        $user->setRememberToken($token);

        return $user;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token)
    {
        $request = request();
        RememberToken::where('user_id', $user->getAuthIdentifier())->where('expires_at', '<=', now())->delete();
        RememberToken::create([
            'user_id' => $user->getAuthIdentifier(),
            'token_hash' => RememberToken::hash($token),
            'ip_address' => $request?->ip(),
            'user_agent' => mb_substr((string) $request?->userAgent(), 0, 255),
            'expires_at' => now()->addDays(RememberToken::DAYS),
        ]);
    }
}
