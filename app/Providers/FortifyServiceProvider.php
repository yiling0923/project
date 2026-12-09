<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\EnsureAccountType;
use App\Http\Middleware\EnsureAccountUsable;
use App\Http\Middleware\EnsurePermission;
use App\Http\Responses\PmsLoginResponse;
use App\Models\LoginHistory;
use App\Models\SecurityLog;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordConfirmation();
        $this->configureAuthentication();
    }

    /**
     * Sign in with USERNAME + password only. One login page for employees and clients:
     * the account type comes from the users row, not from anything the person picks.
     *  - 3 wrong passwords in a row SWITCH THE ACCOUNT OFF (is_active = 0, locked_at = when). Only switching the Account
     *    back on unlocks it (Employees page later; for now `php artisan pms:account-on <username>`). Forgot password
     *    does not work for a switched-off account.
     *  - a System Admin is never switched off: after 3 wrong passwords it shows the same message, but the right
     *    password still works (2FA protects it; the rate limit allows 5 tries a minute)
     *  - a username that does not exist ALSO shows the same message after 3 tries, so the message cannot be
     *    used to find out which usernames are real (or which are System Admins)
     *  - a switched-off account cannot sign in
     *  - every attempt is written to login_histories
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request) {
            $request->validate([
                Fortify::username() => ['required', 'string', 'max:60'],
                'password' => ['required', 'string', 'max:255'],
            ], [
                Fortify::username().'.required' => 'Enter your username.',
                'password.required' => 'Enter your password.',
            ]);
            $username = Str::lower(trim((string) $request->input(Fortify::username())));
            $wrong = 'Username or password is wrong. Try again.';
            $fail = fn (string $msg) => throw ValidationException::withMessages([Fortify::username() => $msg]);

            // Eloquent binds the value as a parameter (no SQL injection)
            $user = User::where('username', $username)->first();
            if (! $user) {
                Hash::check((string) $request->input('password'), '$2y$12$'.str_repeat('a', 53));   // same timing as a real check
                // Count tries for unknown usernames too, and "lock" them the same way as a real account
                $key = 'login-unknown:'.hash('sha256', $username);
                Cache::add($key, 0, now()->addDays(30));
                $tries = (int) Cache::increment($key);
                LoginHistory::record('login_failed', null, $username, 'Unknown username');
                $fail($tries >= SystemSetting::maxFailedLogins() ? $this->lockedMessage() : $wrong);
            }

            if ($user->isLocked()) {
                LoginHistory::record('login_failed', $user, $username, 'Account is locked');
                $fail($this->lockedMessage());
            }

            if (! Hash::check((string) $request->input('password'), $user->password)) {
                $count = $user->failed_login_count + 1;
                $tooMany = $count >= SystemSetting::maxFailedLogins();
                $switchOff = $tooMany && ! $user->isSystemAdmin();
                DB::table('users')->where('id', $user->id)->update(
                    $switchOff ? ['failed_login_count' => $count, 'is_active' => false, 'locked_at' => now()] : ['failed_login_count' => $count],
                );
                LoginHistory::record($switchOff ? 'locked' : 'login_failed', $user, $username, match (true) {
                    $switchOff => "Account switched off after {$count} wrong passwords",
                    $tooMany => "Wrong password ({$count} in a row) · System Admin is never switched off",
                    default => "Wrong password ({$count} of ".SystemSetting::maxFailedLogins().')',
                });
                if ($switchOff) {
                    SecurityLog::record($user, 'account_locked', "Account switched off after {$count} wrong passwords in a row", $user);
                }
                $fail($tooMany ? $this->lockedMessage() : $wrong);
            }

            // two doors (user 2026-11-25): clients sign in on /client/login (username + PIN), staff on /login. Only someone who
            // knows the right password is told which door to use, so nothing shows which usernames exist.
            $portalClient = $request->input('portal') === 'client';
            if ($user->isClient() !== $portalClient) {
                LoginHistory::record('login_failed', $user, $username, 'Signed in on the wrong page');
                $fail($user->isClient() ? 'This is a client account. Use Client sign-in.' : 'This is a staff account. Use Staff sign-in.');
            }
            if ($portalClient && $user->must_change_password && $user->password_changed_at?->lt(now()->subDays(User::PIN_DAYS))) {
                LoginHistory::record('login_failed', $user, $username, 'PIN expired');
                $fail('This PIN has expired (it is valid for '.User::PIN_DAYS.' days). Ask your account manager to send you a new one.');
            }

            if (! $user->is_active) {
                LoginHistory::record('login_failed', $user, $username, 'Account is switched off');
                $fail($user->isClient() ? 'This account is switched off. Ask your account manager.' : 'This account is switched off. Ask your System Admin or General Manager.');
            }

            if ($user->clientInactive()) {
                LoginHistory::record('login_failed', $user, $username, 'Client company is inactive');
                $fail('This company account is not active. Ask your account manager.');
            }

            if (! $user->role || $user->role->account_type !== $user->account_type) {
                LoginHistory::record('login_failed', $user, $username, 'No valid role for this account type');
                $fail('This account has no access yet. Ask your System Admin.');
            }

            return $user;
        });

        // After sign-in (and after the 2FA code): employees → Overview, clients → their portal
        $this->app->singleton(LoginResponseContract::class, PmsLoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, PmsLoginResponse::class);
    }

    /** One message for every account (and for unknown usernames), so it shows neither whether the username is real nor the account type. */
    public static function lockedMessage(): string
    {
        return 'This account is switched off after '.SystemSetting::maxFailedLogins().' wrong passwords. '
            .'Ask your System Admin to switch it back on. Clients: ask your account manager.'
            .(($help = SystemSetting::helpContact()) !== '' ? " Help: {$help}" : '');
    }

    /**
     * Require a recent password confirmation for Livewire requests from pages that require one.
     */
    private function configurePasswordConfirmation(): void
    {
        Livewire::addPersistentMiddleware([
            RequirePassword::class,
            // Livewire updates (popups, filters …) are checked with the same access rules as the page
            EnsureAccountUsable::class,
            EnsureAccountType::class,
            EnsurePermission::class,
        ]);
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
