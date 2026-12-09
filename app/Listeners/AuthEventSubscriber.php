<?php

namespace App\Listeners;

use App\Models\LoginHistory;
use App\Models\RememberToken;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Fortify;

/**
 * Writes the sign-in history (login_histories) and the security log (security_logs),
 * and revokes the Remember me token on sign-out.
 */
class AuthEventSubscriber
{
    public function onLogin(Login $e): void
    {
        /** @var User $user */
        $user = $e->user;
        $viaRemember = Auth::guard($e->guard)->viaRemember();
        // Query update (not save) so nothing else on the model is written by accident
        DB::table('users')->where('id', $user->id)->update([
            'last_login_at' => now(), 'last_login_ip' => request()?->ip(), 'failed_login_count' => 0,
        ]);
        LoginHistory::record('login', $user, $user->username, $viaRemember ? 'Signed in again with Remember me' : null, $viaRemember);
    }

    public function onLogout(Logout $e): void
    {
        /** @var User|null $user */
        $user = $e->user;
        if (! $user) {
            return;
        }
        // Revoke this device's Remember me token (from the cookie) and the one Laravel just rotated in memory
        $hashes = [];
        $guard = Auth::guard($e->guard);
        if (method_exists($guard, 'getRecallerName')) {
            $cookie = (string) request()?->cookies->get($guard->getRecallerName());
            $parts = explode('|', $cookie, 3);
            if (count($parts) === 3 && $parts[1] !== '') {
                $hashes[] = RememberToken::hash($parts[1]);
            }
        }
        if ($user->getRememberToken()) {
            $hashes[] = RememberToken::hash($user->getRememberToken());
        }
        if ($hashes) {
            RememberToken::where('user_id', $user->id)->whereIn('token_hash', $hashes)->delete();
        }
        LoginHistory::record('logout', $user, $user->username);
    }

    public function onLockout(Lockout $e): void
    {
        $username = (string) $e->request->input(Fortify::username());
        LoginHistory::record('locked', User::where('username', $username)->first(), $username, 'Too many attempts in one minute (rate limit)');
    }

    public function onTwoFactorFailed(TwoFactorAuthenticationFailed $e): void
    {
        LoginHistory::record('two_factor_failed', $e->user, $e->user->username, 'Wrong authentication or recovery code');
    }

    public function onPasswordReset(PasswordReset $e): void
    {
        // A new password ends every Remember me device AND every signed-in session (someone else may be signed in), and unlocks the account
        RememberToken::where('user_id', $e->user->id)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $e->user->id)->delete();
        }
        DB::table('users')->where('id', $e->user->id)->update(['failed_login_count' => 0, 'locked_at' => null, 'must_change_password' => false, 'password_changed_at' => now()]);
        SecurityLog::record($e->user, 'password_reset', 'Password reset with an emailed link', $e->user);
    }

    public function onTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $e): void
    {
        SecurityLog::record($e->user, 'two_factor_enabled', 'Authenticator app confirmed');
    }

    public function onTwoFactorDisabled(TwoFactorAuthenticationDisabled $e): void
    {
        SecurityLog::record($e->user, 'two_factor_disabled');
    }

    public function onRecoveryCodes(RecoveryCodesGenerated $e): void
    {
        SecurityLog::record($e->user, 'recovery_codes_generated');
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Lockout::class => 'onLockout',
            TwoFactorAuthenticationFailed::class => 'onTwoFactorFailed',
            PasswordReset::class => 'onPasswordReset',
            TwoFactorAuthenticationConfirmed::class => 'onTwoFactorConfirmed',
            TwoFactorAuthenticationDisabled::class => 'onTwoFactorDisabled',
            RecoveryCodesGenerated::class => 'onRecoveryCodes',
        ];
    }
}
