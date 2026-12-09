<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Support\DeployLog;
use App\Support\TimeShift;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * System › Global Settings (mock js/system.js PAGES.settings). System Admin only (permission "settings").
 * Tabs, each with its own path (2026-12-01):
 *  - /global-settings/general (also /global-settings): company, timezone (default Singapore), help contact, employee numbers
 *  - /global-settings/security: 2FA, must-use-2FA roles, session timeout, password length, wrong passwords before switch-off
 *  - /global-settings/system: what the server runs (versions, drivers, folders) with plain-language health checks. Read only.
 *  - /global-settings/data: export / import the organisation data and the Christmas sample (App\Livewire\DataTransfer)
 *  - /global-settings/deployments: live git version + auto-deploy history (App\Livewire\Deployments)
 * Every change is written to the Audit log as "Settings changed" with the old → new value.
 * The mock's "Demo data / Reset demo data" card is demo-only and is not built.
 */
class GlobalSettings extends Component
{
    public const TIMEOUTS = [15 => '15 min', 30 => '30 min', 60 => '1 hour', 120 => '2 hours', 240 => '4 hours', 480 => '8 hours'];

    /** [path, icon, label] */
    public const TABS = [
        ['general', 'sliders-horizontal', 'General'],
        ['security', 'shield-check', 'Security'],
        ['system', 'server', 'System'],
        ['data', 'database', 'Data'],
        ['deployments', 'rocket', 'Deployment'],
    ];

    /** Shown first in the Timezone list. */
    public const COMMON_ZONES = ['Asia/Singapore', 'Asia/Kuala_Lumpur', 'Asia/Jakarta', 'Asia/Bangkok', 'Asia/Ho_Chi_Minh', 'Asia/Manila', 'Asia/Hong_Kong', 'Asia/Shanghai', 'Asia/Tokyo', 'Australia/Sydney', 'Europe/London', 'UTC'];

    public string $tab = 'general';

    // General
    public array $co = ['name' => '', 'sub' => '', 'logo' => ''];

    public string $help = '';

    public string $tz = 'Asia/Singapore';

    // Security
    public int $session = 30;

    public int $pwMin = 8;

    public int $maxFails = 3;

    // Employee numbers form (mock EN)
    public string $pattern = 'LN-{seq}';

    public int $digits = 4;

    public $next = 52;

    public function mount(?string $tab = null): void
    {
        $this->tab = $tab ?? 'general';   // the route only lets known tabs through; anything else is 404
        $c = SystemSetting::company();
        $this->co = ['name' => (string) $c['name'], 'sub' => (string) $c['sub'], 'logo' => (string) $c['logo']];
        $this->help = SystemSetting::helpContact();
        $this->tz = SystemSetting::timezone();
        $this->session = (int) SystemSetting::get('session_timeout', 30);
        $this->pwMin = SystemSetting::passwordMin();
        $this->maxFails = SystemSetting::maxFailedLogins();
        $en = SystemSetting::get('employee_number', ['pattern' => 'LN-{seq}', 'digits' => 4, 'next' => 52]);
        [$this->pattern, $this->digits, $this->next] = [$en['pattern'], (int) $en['digits'], (int) $en['next']];
    }

    private function saved(string $item, string $detail, string $toast = 'Settings saved'): void
    {
        AuditLog::record('Settings changed', $item, $detail);
        $this->dispatch('toast', message: $toast);
    }

    /* ===================== General ===================== */

    #[Computed]
    public function coErrors(): array
    {
        $e = [];
        $name = trim($this->co['name']);
        if ($name === '') {
            $e['name'] = 'Enter the company name.';
        } elseif (mb_strlen($name) > 60) {
            $e['name'] = 'Keep it to 60 characters or less.';
        }
        if (mb_strlen(trim($this->co['sub'])) > 60) {
            $e['sub'] = 'Keep it to 60 characters or less.';
        }
        $logo = trim($this->co['logo']);
        if ($logo === '' || mb_strlen($logo) > 3) {
            $e['logo'] = '1 to 3 letters, e.g. LN.';
        }
        if (mb_strlen(trim($this->help)) > 120) {
            $e['help'] = 'Keep it to 120 characters or less.';
        }

        return $e;
    }

    public function saveCompany(): void
    {
        if ($this->coErrors) {
            return;
        }
        $old = SystemSetting::company() + ['help' => SystemSetting::helpContact()];
        $new = ['name' => trim($this->co['name']), 'sub' => trim($this->co['sub']), 'logo' => mb_strtoupper(trim($this->co['logo']))];
        $help = trim($this->help);
        SystemSetting::put('company', $new, Auth::user());
        SystemSetting::put('help_contact', $help, Auth::user());
        $this->co = $new;
        $labels = ['name' => 'Company name', 'sub' => 'Short line', 'logo' => 'Logo letters'];
        $ch = [];
        foreach ($labels as $k => $label) {
            if ((string) ($old[$k] ?? '') !== $new[$k]) {
                $ch[] = "{$label}: ".(($old[$k] ?? '') ?: '(empty)').' → '.($new[$k] ?: '(empty)');
            }
        }
        if ($old['help'] !== $help) {
            $ch[] = 'Help contact: '.($old['help'] ?: '(empty)').' → '.($help ?: '(empty)');
        }
        if (! $ch) {
            $this->dispatch('toast', message: 'Nothing changed', icon: 'info');

            return;
        }
        $this->saved('Company details', implode('; ', $ch), 'Company details saved. Reload to see the new name in the menu.');
    }

    /** Timezone list: common ones first, then every zone by region. */
    #[Computed]
    public function zones(): array
    {
        $all = timezone_identifiers_list();
        $label = function (string $z) {
            $off = (new \DateTimeImmutable('now', new \DateTimeZone($z)))->format('P');

            return "(UTC{$off}) ".str_replace(['_', '/'], [' ', ' / '], $z);
        };
        $out = ['Common' => []];
        foreach (self::COMMON_ZONES as $z) {
            $out['Common'][$z] = $label($z);
        }
        foreach ($all as $z) {
            $region = str_contains($z, '/') ? strstr($z, '/', true) : 'Other';
            $out[$region][$z] = $label($z);
        }

        return $out;
    }

    public function saveTimezone(): void
    {
        $old = SystemSetting::timezone();
        $new = $this->tz;
        if (! in_array($new, timezone_identifiers_list(), true)) {
            $this->tz = $old;

            return;
        }
        if ($new === $old) {
            $this->dispatch('toast', message: 'Nothing changed', icon: 'info');

            return;
        }
        $minutes = TimeShift::minutes($old, $new);
        DB::transaction(function () use ($minutes, $new) {
            TimeShift::shift($minutes);   // saved times keep showing the same moment
            config(['app.timezone' => $new]);
            date_default_timezone_set($new);
            SystemSetting::put('timezone', $new, Auth::user());
        });
        unset($this->zones);
        $this->saved('Timezone', "Timezone: {$old} → {$new}", 'Timezone saved. Every time now shows in '.$new.'.');
    }

    /* ===================== Security ===================== */

    #[Computed]
    public function twoFA(): bool
    {
        return SystemSetting::twoFactorOn();
    }

    /** Staff roles (mock STAFF_ROLES: every role except Client). */
    #[Computed]
    public function roles()
    {
        return Role::where('account_type', 'employee')->orderBy('id')->get();
    }

    public function toggleTwoFactor(): void
    {
        $old = $this->twoFA;
        SystemSetting::put('two_factor_enabled', ! $old, Auth::user());
        unset($this->twoFA);
        $this->saved('Two-factor authentication', '2FA: '.($old ? 'on' : 'off').' → '.($old ? 'off' : 'on'));
    }

    public function toggleRole(int $roleId): void
    {
        if (! $this->twoFA) {
            return;   // chips are disabled while 2FA is off (mock)
        }
        $role = Role::where('account_type', 'employee')->findOrFail($roleId);
        $role->update(['requires_two_factor' => ! $role->requires_two_factor]);
        unset($this->roles);
        $this->saved('Must use 2FA', "{$role->name}: ".($role->requires_two_factor ? 'off → on' : 'on → off'));
    }

    public function updatedSession($value): void
    {
        $value = (int) $value;
        $old = (int) SystemSetting::get('session_timeout', 30);
        if (! array_key_exists($value, self::TIMEOUTS)) {
            $this->session = $old;

            return;
        }
        SystemSetting::put('session_timeout', $value, Auth::user());
        $this->saved('Session timeout', "Session timeout: {$old} min → {$value} min");
    }

    public function updatedPwMin($value): void
    {
        $value = (int) $value;
        $old = SystemSetting::passwordMin();
        if (! in_array($value, SystemSetting::PASSWORD_MIN_CHOICES, true)) {
            $this->pwMin = $old;

            return;
        }
        SystemSetting::put('password_min', $value, Auth::user());
        $this->saved('Password length', "Shortest password: {$old} → {$value} characters");
    }

    public function updatedMaxFails($value): void
    {
        $value = (int) $value;
        $old = SystemSetting::maxFailedLogins();
        if (! in_array($value, SystemSetting::FAILED_LOGIN_CHOICES, true)) {
            $this->maxFails = $old;

            return;
        }
        SystemSetting::put('max_failed_logins', $value, Auth::user());
        $this->saved('Wrong passwords allowed', "Switch off after: {$old} → {$value} wrong passwords");
    }

    /* ===================== Employee numbers ===================== */

    /** Mock enCheck() */
    #[Computed]
    public function enError(): string
    {
        $p = trim($this->pattern);
        if (substr_count($p, '{seq}') !== 1) {
            return 'The format must contain {seq} exactly once.';
        }
        if (mb_strlen($p) > 30) {
            return 'Keep the format short (30 characters or less).';
        }
        if (! is_numeric($this->next) || (int) $this->next < 1 || (float) $this->next != (int) $this->next) {
            return 'Next number must be a whole number, 1 or more.';
        }
        if (strlen((string) (int) $this->next) > $this->digits) {
            return "Next number has more than {$this->digits} digits.";
        }

        return '';
    }

    #[Computed]
    public function preview(): string
    {
        return $this->enError ? '—' : str_replace('{seq}', str_pad((string) (int) $this->next, $this->digits, '0', STR_PAD_LEFT), trim($this->pattern));
    }

    public function addSeq(): void
    {
        $this->pattern .= '{seq}';
    }

    public function saveNumbering(): void
    {
        if (! in_array($this->digits, [3, 4, 5, 6], true) || $this->enError) {
            return;
        }
        $old = SystemSetting::get('employee_number');
        $new = ['pattern' => trim($this->pattern), 'digits' => $this->digits, 'next' => (int) $this->next];
        SystemSetting::put('employee_number', $new, Auth::user());
        $this->saved('Employee numbers', "Format: {$old['pattern']} / {$old['digits']} digits / next {$old['next']} → {$new['pattern']} / {$new['digits']} digits / next {$new['next']}", 'Numbering saved');
    }

    /* ===================== System (read only) ===================== */

    /** [label, value, note] rows about the server. */
    #[Computed]
    public function server(): array
    {
        $db = DB::connection();
        try {
            $dbVersion = $db->getDriverName() === 'sqlite' ? 'SQLite '.$db->scalar('select sqlite_version()') : (string) $db->scalar('select version()');
        } catch (\Throwable) {
            $dbVersion = 'Could not ask the database';
        }
        $git = app(DeployLog::class)->current();

        return [
            'App' => [
                ['Version', $git['short'] ? $git['short'].' on '.$git['branch'] : 'Unknown', $git['subject'] ?? ''],
                ['Address', (string) config('app.url'), ''],
                ['Mode', app()->environment(), app()->isProduction() ? 'Live' : 'Not live (staging or a developer computer)'],
                ['Error details', config('app.debug') ? 'Shown' : 'Hidden', config('app.debug') ? 'Visitors can see technical error pages' : 'Visitors only see a friendly error page'],
                ['Timezone', SystemSetting::timezone(), 'Time now: '.now()->format('d/m/y H:i').' (UTC'.now()->format('P').')'],
            ],
            'Server' => [
                ['PHP', PHP_VERSION, 'Needs 8.3 or newer'],
                ['Laravel', app()->version(), ''],
                ['Database', $dbVersion, $db->getDriverName().' · '.$db->getDatabaseName()],
                ['Cache', (string) config('cache.default'), ''],
                ['Sessions', (string) config('session.driver'), ''],
                ['Background jobs', (string) config('queue.default'), ''],
                ['Email', (string) config('mail.default'), config('mail.default') === 'log' ? 'Emails are written to the log, not sent' : 'Sent from '.config('mail.from.address')],
            ],
        ];
    }

    /** Plain-language checks: [ok (true/false/null = info), title, what it means]. */
    #[Computed]
    public function health(): array
    {
        $https = str_starts_with((string) config('app.url'), 'https://');
        $live = ! app()->environment('local', 'testing');
        $writable = is_writable(storage_path('logs')) && is_writable(storage_path('framework/cache'));
        $built = is_file(public_path('build/manifest.json'));
        $cron = app(DeployLog::class)->cronHealthy();
        $mailLog = config('mail.default') === 'log';

        return [
            [$https || ! $live, 'Secure address (https)', $https ? 'Every page opens on https, and http is sent to https.' : ($live ? 'APP_URL in .env does not start with https://, so pages can open without a padlock.' : 'Not needed on a developer computer.')],
            [! (config('app.debug') && $live), 'Error details hidden', config('app.debug') ? ($live ? 'APP_DEBUG is on: visitors can see technical details when something breaks. Set APP_DEBUG=false in .env.' : 'Shown on purpose on a developer computer.') : 'Visitors only see a friendly error page.'],
            [$writable, 'Folders the system writes to', $writable ? 'The log and cache folders can be written to.' : 'storage/logs or storage/framework/cache cannot be written to. Fix the folder permissions (775).'],
            [$built, 'Screens and styles built', $built ? 'The front-end build is in place.' : 'public/build is missing, so pages look broken. Run npm run build.'],
            [$cron === null ? null : $cron, 'Auto-deploy check', match ($cron) { true => 'The server checks GitHub for new versions on time.', false => 'The server has not checked GitHub for a while. See the Deployment tab.', null => 'Not set up on this server (see the Deployment tab).' }],
            [$mailLog ? null : true, 'Email', $mailLog ? 'Emails (like password reset links) are only written to the log, not sent. Set MAIL_MAILER in .env to send them.' : 'Emails are sent.'],
        ];
    }

    public function refreshSystem(): void
    {
        unset($this->server, $this->health);
        $this->dispatch('toast', message: 'Checked again just now');
    }

    public function render()
    {
        return view('livewire.global-settings')
            ->layout('layouts.pms', ['crumb' => 'System', 'current' => 'settings'])
            ->title('Global Settings');
    }
}
