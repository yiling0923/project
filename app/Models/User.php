<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * A login account. account_type tells the two kinds apart:
 *  - employee → job data in employees (position, department …), home = Overview
 *  - client   → company in client_contacts → clients, home = client portal
 *
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string|null $email
 * @property string $account_type
 * @property int $role_id
 * @property bool $is_active
 * @property bool $must_change_password
 * @property int $failed_login_count
 * @property Carbon|null $locked_at
 * @property Carbon|null $last_login_at
 * @property int|null $avatar_index
 * @property string|null $two_factor_secret
 * @property Carbon|null $two_factor_confirmed_at
 */
#[Fillable(['name', 'username', 'email', 'password', 'account_type', 'role_id', 'is_active', 'avatar_index', 'must_change_password', 'password_changed_at', 'email_verified_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    /** Wrong passwords in a row before the account is switched off (decided 2026-11-21; System Admin is never switched off). */
    public const MAX_FAILED_LOGINS = 3;

    /** A client's first PIN works this many days (password_changed_at = the day it was given, until they choose their own). */
    public const PIN_DAYS = 7;

    /** Avatar colours from the mock (AV_COL): [background, text] */
    public const AV_COL = [
        ['#d6e6fb', '#1f4e9c'], ['#d3eefa', '#0b6377'], ['#fdeec8', '#7a5200'], ['#d4f1ea', '#0f6f60'],
        ['#e8e0fb', '#5b34b0'], ['#cfe1fa', '#164a9a'], ['#fde0ec', '#a3194f'], ['#ffe6d4', '#8a3b00'],
        ['#e3f4d3', '#3f6d12'], ['#dfe3ff', '#3b3fa8'], ['#f4f0c8', '#6b6a0f'], ['#ffdede', '#a02a2a'],
        ['#f3e0ff', '#7a1fa0'], ['#d9f5dd', '#1f7a3a'], ['#e7e9ef', '#3f4a63'], ['#efe6d8', '#6b4b1f'],
    ];

    /**
     * Designations: code → name, highest first. Kept in the database (table designations, Organization › Designations,
     * user 2026-12-01), not in code: they can be added, renamed, reordered and given their own rules there.
     */
    public static function levels(): array
    {
        return Designation::names();
    }

    public static function levelName(?string $code): string
    {
        return $code ? (self::levels()[$code] ?? '') : '';
    }

    protected $attributes = [
        'account_type' => 'employee',
        'is_active' => true,
        'must_change_password' => false,
        'failed_login_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'locked_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /* ---------- relations ---------- */

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function clientContact(): HasOne
    {
        return $this->hasOne(ClientContact::class);
    }

    /** The one group this person is in (People › Teams), with is_lead. */
    public function teamMember(): HasOne
    {
        return $this->hasOne(TeamMember::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function rememberTokens(): HasMany
    {
        return $this->hasMany(RememberToken::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    /* ---------- account type and permissions (RBAC) ---------- */

    public function isEmployee(): bool
    {
        return $this->account_type === 'employee';
    }

    public function isClient(): bool
    {
        return $this->account_type === 'client';
    }

    public function isSystemAdmin(): bool
    {
        return $this->role?->key === 'sysadmin';
    }

    /** Switched off by wrong passwords. A System Admin is never locked. */
    public function isLocked(): bool
    {
        return $this->locked_at !== null && ! $this->isSystemAdmin();
    }

    /** A client person whose company is set to Inactive cannot sign in (mock Clients: "Inactive (their PICs cannot sign in)"). */
    public function clientInactive(): bool
    {
        return $this->isClient() && $this->clientContact?->client?->status === 'Inactive';
    }

    /** Permission keys of this account's role (loaded once per request). */
    public function permissionKeys(): array
    {
        return once(fn () => $this->role?->permissions()->pluck('key')->all() ?? []);
    }

    public function hasPermission(string $key): bool
    {
        // a role can only give rights that fit the account type (a client can never get employee pages)
        if ($this->role && $this->role->account_type !== $this->account_type) {
            return false;
        }

        return in_array($key, $this->permissionKeys(), true);
    }

    /** Menu page access (mock can(page)). */
    /** Action level from System › Access Roles: 0, 1, 'dept' or 'own' (see App\Support\Access). */
    public function actionLevel(string $key): int|string
    {
        return \App\Support\Access::level($this->role?->key, $key);
    }

    public function canOpen(string $page): bool
    {
        return $this->hasPermission($page);
    }

    /**
     * Global Settings: 2FA is on and this role is in "Must use 2FA", but the person has not set it up yet.
     * (Clients are not in the "Must use 2FA" list, same as the mock.)
     */
    public function mustSetUpTwoFactor(): bool
    {
        return $this->isEmployee() && SystemSetting::twoFactorOn() && (bool) $this->role?->requires_two_factor
            && ! $this->hasEnabledTwoFactorAuthentication();
    }

    /** May this person turn 2FA off? Not when their role must use it. */
    public function mayDisableTwoFactor(): bool
    {
        return ! ($this->isEmployee() && SystemSetting::twoFactorOn() && (bool) $this->role?->requires_two_factor);
    }

    /** Where this account lands after signing in. */
    public function homeRoute(): string
    {
        return $this->isClient() ? 'portal' : 'overview';
    }

    /* ---------- Remember me: the token is kept in memory only, never saved on users ---------- */

    private ?string $plainRememberToken = null;

    public function getRememberToken()
    {
        return $this->plainRememberToken;
    }

    public function setRememberToken($value)
    {
        $this->plainRememberToken = $value;
    }

    /* ---------- display helpers (same rules as the mock) ---------- */

    /** Initials like the mock: "Kai Seng (KS)" → "KS", "Gan Siong Yi" → "GS" */
    public function initials(): string
    {
        $clean = trim(preg_replace('/\(.*?\)/', '', $this->name));
        $words = preg_split('/\s+/', $clean) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2))));
    }

    /** Inline style for the avatar circle: every person always gets the same colour. */
    public function avatarStyle(): string
    {
        $i = $this->avatar_index;
        if ($i === null) {
            $h = 5381;
            foreach (mb_str_split($this->name) as $ch) {
                $h = (($h * 33) ^ mb_ord($ch)) & 0xFFFFFFFF;
            }
            $i = $h;
        }
        [$b, $f] = self::AV_COL[$i % count(self::AV_COL)];

        return "background:{$b};color:{$f}";
    }

    /** "Senior 2 · Back End", "Partner · Pixelfold Studio", "Client · Orchid Lane Holdings" (mock personLine) */
    public function personLine(): string
    {
        if ($this->isClient()) {
            return 'Client · '.$this->clientContact?->client?->name;
        }
        $e = $this->employee;
        if (! $e) {
            return '';
        }
        if ($e->is_partner) {
            return 'Partner · '.$e->company;
        }

        return collect([self::levels()[$e->level] ?? null, $e->department?->name])->filter()->implode(' · ');
    }

    /** "Senior 2 · Product Team" — the sidebar line under the name (mock posLine) */
    public function posLine(): string
    {
        if ($this->isClient()) {
            return collect(['Client', $this->clientContact?->client?->name])->filter()->implode(' · ');
        }

        return collect([$this->employee?->position, $this->employee?->department?->name])->filter()->unique()->implode(' · ');
    }
}
