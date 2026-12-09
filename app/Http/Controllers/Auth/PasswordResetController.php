<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

use function Illuminate\Support\defer;

/**
 * Forgot password, by EMAIL ADDRESS (sign-in itself stays username only).
 * 1. The person types the email address on their account. If an active account uses it, a reset link is emailed
 *    there (owning that mailbox is how we check it is really them).
 *    Nothing shows whether an address is registered: the answer is the same text, and the email is sent AFTER
 *    the answer (defer), so a registered address does not answer slower either.
 *    If the mail server fails, the error goes to the log, never to the person.
 * 2. The link holds a random token and the username (not the email, so the address is not left in browser history
 *    or server logs). Laravel stores only a hash of the token, it expires after 60 minutes
 *    (config/auth.php passwords.users.expire) and it is deleted once used, so it cannot be used twice.
 *    The token is checked FIRST: a wrong link shows nothing about the account (no name, no 2FA field).
 * 3. If the account has 2FA on, the reset also needs a code from the authenticator app (or a recovery code).
 */
class PasswordResetController extends Controller
{
    public const SENT = 'Check your email for the reset link. It works for 60 minutes and only once.';

    public const BAD_LINK = 'This reset link is wrong, already used or expired. Ask for a new one.';

    public function create(): View
    {
        return view('pages.auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email', 'max:255']], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
        ]);
        $email = mb_strtolower(trim($request->string('email')));

        $key = 'forgot:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many requests. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        RateLimiter::hit($key, 60);

        $user = User::where('email', $email)->first();   // users.email is unique; clients have none
        if ($user && $user->is_active) {
            defer(fn () => $this->sendLink($user));   // after the answer: same speed for every address
        }

        // Same answer every time, so nobody can find out which email addresses are registered
        return back()->with('status', self::SENT);
    }

    public function edit(Request $request, string $token, string $username): View|RedirectResponse
    {
        // A wrong or old link shows nothing about the account
        $user = $this->userWithValidToken($username, $token);
        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => self::BAD_LINK]);
        }

        return view('pages.auth.reset-password', [
            'token' => $token,
            'username' => $user->username,
            'needsCode' => $user->hasEnabledTwoFactorAuthentication(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
        ], [
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        // The link first: with a wrong token, nothing else is checked (so the answer never shows whether 2FA is on)
        $user = $this->userWithValidToken((string) $request->input('username'), (string) $request->input('token'));
        if (! $user) {
            throw ValidationException::withMessages(['password' => self::BAD_LINK]);
        }

        // Accounts with 2FA: prove it with the authenticator app too
        if ($user->hasEnabledTwoFactorAuthentication() && ! $this->validCode($user, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'Enter a valid code from your authenticator app, or a recovery code.']);
        }

        $status = Password::broker()->reset(
            ['username' => $user->username, 'token' => $request->input('token'), 'password' => $request->input('password'), 'password_confirmation' => $request->input('password_confirmation')],
            function (User $u, string $password) {
                $u->forceFill(['password' => $password])->save();   // hashed by the model cast
                event(new PasswordReset($u));                         // revokes Remember me, unlocks, logs it
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => $status === Password::INVALID_TOKEN ? self::BAD_LINK : __($status)]);
        }

        return redirect()->route('login')->with('status', 'Your password was changed. Sign in with the new password.');
    }

    private function sendLink(User $user): void
    {
        try {
            $status = Password::broker()->sendResetLink(['username' => $user->username]);
            if ($status === Password::RESET_LINK_SENT) {
                SecurityLog::record($user, 'password_reset_requested', 'Reset link emailed', $user);
            }
        } catch (TransportExceptionInterface $e) {
            // Mail server down or wrong MAIL_* settings in .env: tell us in the log, not the person
            Log::error('Password reset email could not be sent', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }
    }

    /** The account a reset link is for, but only when the link's token is real, unused and not expired. */
    private function userWithValidToken(string $username, string $token): ?User
    {
        $user = User::where('username', mb_strtolower(trim($username)))->first();
        if (! $user || ! $user->is_active || ! $user->email || $token === '' || ! Password::broker()->tokenExists($user, $token)) {
            return null;
        }

        return $user;
    }

    private function validCode(User $user, string $code): bool
    {
        $code = trim($code);
        if ($code === '') {
            return false;
        }
        if (preg_match('/^\d{6}$/', $code)) {
            return app(TwoFactorAuthenticationProvider::class)->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $code);
        }
        $codes = $user->recoveryCodes();
        if (in_array($code, $codes, true)) {
            $user->replaceRecoveryCode($code);   // a recovery code works once

            return true;
        }

        return false;
    }
}
