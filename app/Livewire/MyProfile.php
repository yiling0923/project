<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\RememberToken;
use App\Models\SecurityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Icon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * My profile (mock js/system.js PAGES.profile + changePwPopup), for employees and clients.
 *  - Card 1: name, position, Job details (read only: "Only HR … can change these details")
 *  - Card 2: Sign-in (username, work email, access role, last sign-in, password) + Change password popup
 *  - Not in the mock, same card style (ui-standards exception #8): Two-factor authentication and
 *    Remembered devices. 2FA uses Fortify's own actions; only the look is ours.
 *    Sign-in history is not shown here (owner, 2026-11-22); it is still saved in login_histories.
 * Changing 2FA needs the password again (at most every 3 hours, like Laravel's password.confirm).
 */
class MyProfile extends Component
{
    public const PW_RULE = 'At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol (e.g. _ - ! @).';

    /** Open popup: password | confirm | setup | codes | off */
    public ?string $modal = null;

    /** What to open after the password is confirmed: setup | codes | regen | off */
    #[Locked]
    public ?string $after = null;

    /** Popup fields. Emptied after every try, so passwords never come back in a page answer. */
    public array $f = ['cur' => '', 'n1' => '', 'n2' => '', 'pw' => '', 'code' => ''];

    public ?string $err = null;

    /**
     * Change password: is the typed current password right? null = empty / not checked yet.
     * New and Confirm new password stay locked until this is true (ui-standards exception #10).
     */
    #[Locked]
    public ?bool $curOk = null;

    #[Locked]
    public string $qr = '';

    #[Locked]
    public string $key = '';

    #[Locked]
    public array $codes = [];

    #[Locked]
    public bool $codesAreNew = false;

    /** Global Settings › Must use 2FA was sending this person here when the page opened. */
    #[Locked]
    public bool $wasRequired = false;

    public function mount(): void
    {
        $this->wasRequired = $this->me->mustSetUpTwoFactor();
    }

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department', 'employee.reportsTo', 'teamMember.team', 'clientContact.client');
    }

    /** 2FA can be managed when the System Admin has it on, or by people who already use it. */
    #[Computed]
    public function canManageTwoFactor(): bool
    {
        return Features::canManageTwoFactorAuthentication()
            && (SystemSetting::twoFactorOn() || $this->me->hasEnabledTwoFactorAuthentication());
    }

    #[Computed]
    public function devices()
    {
        return RememberToken::where('user_id', Auth::id())->where('expires_at', '>', now())->latest('last_used_at')->latest()->get();
    }

    /* ---------- popups ---------- */

    #[On('open-change-password')]
    public function openPassword(): void
    {
        $this->open('password');
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'after', 'err', 'curOk', 'qr', 'key', 'codes', 'codesAreNew');
        $this->resetFields();
    }

    private function open(string $modal): void
    {
        $this->modal = $modal;
        $this->err = null;
        $this->curOk = null;
        $this->resetFields();
    }

    private function resetFields(): void
    {
        $this->f = ['cur' => '', 'n1' => '', 'n2' => '', 'pw' => '', 'code' => ''];
    }

    /** At most 5 wrong tries a minute per person (current password, confirm password, 2FA code). */
    private function tooManyTries(string $what): bool
    {
        $key = "profile-{$what}:".Auth::id();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->err = 'Too many tries. Wait '.RateLimiter::availableIn($key).' seconds and try again.';

            return true;
        }

        return false;
    }

    private function wrongTry(string $what): void
    {
        RateLimiter::hit("profile-{$what}:".Auth::id(), 60);
    }

    /* ---------- change password (mock changePwPopup + ui-standards exception #10) ---------- */

    /**
     * Live check of the current password while typing (wire:model.live.debounce.400ms).
     * Right → "Verified" and the two new password fields unlock. Changing it again locks and empties them.
     * Limited to 15 wrong checks a minute (a pause while typing also checks), so it cannot be used to guess.
     */
    public function updatedF($value, $key): void
    {
        if ($key !== 'cur') {
            return;
        }
        $this->f['n1'] = $this->f['n2'] = '';
        $this->curOk = null;
        $this->err = null;
        if ((string) $value === '') {
            return;
        }
        $limit = 'profile-live:'.Auth::id();
        if (RateLimiter::tooManyAttempts($limit, 15)) {
            $this->err = 'Too many tries. Wait '.RateLimiter::availableIn($limit).' seconds and try again.';

            return;
        }
        $this->curOk = Hash::check((string) $value, $this->me->password);
        if (! $this->curOk) {
            RateLimiter::hit($limit, 60);
        }
    }

    public function changePassword(): void
    {
        $u = $this->me;
        $f = $this->f;
        $this->f['n1'] = $this->f['n2'] = '';   // the new passwords never come back to the page
        $this->err = null;
        if ($this->tooManyTries('password')) {
            return;
        }
        if ($f['cur'] === '' || $f['n1'] === '' || $f['n2'] === '') {
            $this->err = 'Fill in all three fields.';

            return;
        }
        if (! Hash::check($f['cur'], $u->password)) {   // checked again on save, not only while typing
            $this->wrongTry('password');
            AuditLog::record('Password change', $u->name.' · '.$u->username, 'Current password was wrong', 'Failed');
            $this->f['cur'] = '';
            $this->curOk = false;
            $this->err = 'Current password is incorrect';

            return;
        }
        $rule = Validator::make(['password' => $f['n1']], ['password' => [Password::defaults()]], [], ['password' => 'new password']);
        if ($rule->fails()) {
            $this->err = $rule->errors()->first('password');

            return;
        }
        if ($f['n1'] === $f['cur']) {
            $this->err = 'The new password must be different from the current one.';

            return;
        }
        if ($f['n1'] !== $f['n2']) {
            $this->err = 'The two new passwords do not match.';

            return;
        }

        RateLimiter::clear('profile-password:'.$u->id);
        $u->forceFill(['password' => $f['n1'], 'password_changed_at' => now(), 'must_change_password' => false])->save();   // hashed by the model cast
        $this->forgetOtherDevices();
        SecurityLog::record($u, 'password_changed', 'Changed in My profile');
        AuditLog::record('Password changed', $u->name.' · '.$u->username, 'Changed by the user');
        $this->closeModal();
        $this->dispatch('toast', message: 'Password changed. Other devices are signed out.', icon: 'key-round');
    }

    /* ---------- password again before changing 2FA ---------- */

    private function passwordRecentlyConfirmed(): bool
    {
        return time() - (int) session('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800);
    }

    /** True (and the confirm popup opens) when the password must be typed again first. */
    private function needsPassword(string $after): bool
    {
        if ($this->passwordRecentlyConfirmed()) {
            return false;
        }
        $this->open('confirm');
        $this->after = $after;

        return true;
    }

    public function confirmPassword(): void
    {
        $pw = $this->f['pw'];
        $this->resetFields();
        $this->err = null;
        if ($this->tooManyTries('confirm')) {
            return;
        }
        if ($pw === '') {
            $this->err = 'Enter your password.';

            return;
        }
        if (! Hash::check($pw, $this->me->password)) {
            $this->wrongTry('confirm');
            $this->err = 'The password is wrong.';

            return;
        }
        RateLimiter::clear('profile-confirm:'.Auth::id());
        session()->put('auth.password_confirmed_at', time());

        $after = $this->after;
        $this->after = null;
        match ($after) {
            'setup' => $this->startSetup(),
            'codes' => $this->showCodes(),
            'regen' => $this->regenerateCodes(),
            'off' => $this->askTurnOff(),
            default => $this->closeModal(),
        };
    }

    /* ---------- two-factor authentication (Fortify actions) ---------- */

    public function startSetup(): void
    {
        $u = $this->me;
        if (! $this->canManageTwoFactor || $u->hasEnabledTwoFactorAuthentication()) {
            $this->closeModal();

            return;
        }
        if ($this->needsPassword('setup')) {
            return;
        }
        // Keeps a key made earlier but not confirmed yet, so an app that already scanned it still works
        app(EnableTwoFactorAuthentication::class)($u);
        $u->refresh();
        $this->open('setup');
        $this->qr = $u->twoFactorQrCodeSvg();   // always dark on white: Google Authenticator cannot read an inverted code
        $this->key = Fortify::currentEncrypter()->decrypt($u->two_factor_secret);
    }

    public function confirmSetup(): void
    {
        $u = $this->me;
        $code = preg_replace('/\D/', '', (string) $this->f['code']);
        $this->resetFields();
        $this->err = null;
        if ($u->hasEnabledTwoFactorAuthentication() || ! $u->two_factor_secret) {
            $this->closeModal();

            return;
        }
        if ($this->tooManyTries('code')) {
            return;
        }
        if (strlen($code) !== 6) {
            $this->err = 'Type the 6-digit code from your authenticator app.';

            return;
        }
        try {
            app(ConfirmTwoFactorAuthentication::class)($u, $code);   // also writes the security log (event)
        } catch (ValidationException) {
            $this->wrongTry('code');
            $this->err = 'That code is wrong. Type the code showing now in your app (it changes every 30 seconds).';

            return;
        }
        RateLimiter::clear('profile-code:'.$u->id);
        $this->reset('qr', 'key');   // the setup key is not needed any more: do not keep it in the page
        $this->open('codes');
        $this->codes = $u->refresh()->recoveryCodes();
        $this->codesAreNew = true;
    }

    public function showCodes(): void
    {
        if (! $this->me->hasEnabledTwoFactorAuthentication() || $this->needsPassword('codes')) {
            return;
        }
        $this->open('codes');
        $this->codes = $this->me->recoveryCodes();
        $this->codesAreNew = false;
    }

    public function regenerateCodes(): void
    {
        $u = $this->me;
        if (! $u->hasEnabledTwoFactorAuthentication() || $this->needsPassword('regen')) {
            return;
        }
        app(GenerateNewRecoveryCodes::class)($u);   // the old codes stop working; writes the security log (event)
        $this->open('codes');
        $this->codes = $u->refresh()->recoveryCodes();
        $this->codesAreNew = true;
    }

    /** "Done" in the recovery codes popup. Someone who had to set up 2FA can now use the system. */
    public function finishCodes(): void
    {
        $this->closeModal();
        if ($this->wasRequired && $this->me->hasEnabledTwoFactorAuthentication()) {
            session()->flash('toast', 'Two-factor authentication is on. You can use the system now.');
            $this->redirectRoute($this->me->homeRoute());
        }
    }

    public function askTurnOff(): void
    {
        $u = $this->me;
        if (! $u->hasEnabledTwoFactorAuthentication()) {
            return;
        }
        if (! $u->mayDisableTwoFactor()) {
            $this->dispatch('toast', message: 'Your role must use two-factor authentication, so it cannot be turned off.', icon: 'info');

            return;
        }
        if ($this->needsPassword('off')) {
            return;
        }
        $this->open('off');
    }

    public function turnOff(): void
    {
        $u = $this->me;
        if (! $u->hasEnabledTwoFactorAuthentication() || ! $u->mayDisableTwoFactor() || $this->needsPassword('off')) {
            return;
        }
        app(DisableTwoFactorAuthentication::class)($u);   // writes the security log (event)
        $this->closeModal();
        $this->dispatch('toast', message: 'Two-factor authentication is off.', icon: 'check');
    }

    /* ---------- devices ---------- */

    public function revokeDevice(int $id): void
    {
        RememberToken::where('user_id', Auth::id())->whereKey($id)->delete();
        SecurityLog::record($this->me, 'device_signed_out', 'One remembered device signed out');
        unset($this->devices);
        $this->dispatch('toast', message: 'That device is signed out.', icon: 'log-out');
    }

    /** Signs out every other browser: their sessions and their Remember me tokens. */
    public function signOutOtherDevices(): void
    {
        $this->forgetOtherDevices();
        SecurityLog::record($this->me, 'other_devices_signed_out');
        unset($this->devices);
        $this->dispatch('toast', message: 'All other devices are signed out.', icon: 'log-out');
    }

    private function forgetOtherDevices(): void
    {
        $guard = Auth::guard('web');
        $cookie = explode('|', (string) request()->cookies->get($guard->getRecallerName()), 3);
        $keep = count($cookie) === 3 ? RememberToken::hash($cookie[1]) : null;
        RememberToken::where('user_id', Auth::id())->when($keep, fn ($q) => $q->where('token_hash', '!=', $keep))->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', Auth::id())->where('id', '!=', session()->getId())->delete();
        }
    }

    public function render()
    {
        $home = $this->me->isClient() ? ['portal', 'Dashboard'] : ['overview', 'Overview'];

        return view('livewire.my-profile')
            ->layout('layouts.pms', [
                'crumb' => new HtmlString('<a class="link" href="'.e(route($home[0])).'">'.e($home[1]).'</a> / My Profile'),   // mock crumb
                'current' => 'profile',
                'back' => route($home[0]),   // opened from the user menu, not the sidebar: Back goes home
                // no "Change password" in the page head: the Sign-in card has it (user 2026-11-24)
            ])
            ->title('My profile');
    }
}
