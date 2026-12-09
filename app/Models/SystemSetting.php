<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Global Settings (one row per key, value stored as JSON). Read through a cache;
 * the cache is cleared whenever a setting is saved.
 */
class SystemSetting extends Model
{
    public const CACHE_KEY = 'pms.system_settings';

    public const FAILED_LOGIN_CHOICES = [3, 5, 10];

    public const PASSWORD_MIN_CHOICES = [8, 10, 12, 14, 16];

    protected $fillable = ['key', 'value', 'updated_by'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::values()[$key] ?? $default;
    }

    public static function put(string $key, mixed $value, ?User $by = null): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $by?->id]);
        Cache::forget(self::CACHE_KEY);
    }

    public static function twoFactorOn(): bool
    {
        return (bool) static::get('two_factor_enabled', false);
    }

    /** Global Settings › Security: wrong passwords in a row before an account is switched off (default 3). */
    public static function maxFailedLogins(): int
    {
        $n = (int) static::get('max_failed_logins', User::MAX_FAILED_LOGINS);

        return in_array($n, self::FAILED_LOGIN_CHOICES, true) ? $n : User::MAX_FAILED_LOGINS;
    }

    /** Global Settings › Security: shortest password allowed (default 8). */
    public static function passwordMin(): int
    {
        $n = (int) static::get('password_min', 8);

        return in_array($n, self::PASSWORD_MIN_CHOICES, true) ? $n : 8;
    }

    /** The password rule in words, shown wherever a password is chosen. */
    public static function passwordRule(): string
    {
        return 'At least '.static::passwordMin().' characters, with an uppercase letter, a lowercase letter, a number and a symbol (e.g. _ - ! @).';
    }

    /** Global Settings › General: the time zone the whole system shows and saves times in (default Singapore). */
    public static function timezone(): string
    {
        $tz = (string) static::get('timezone', config('pms.default_timezone', 'Asia/Singapore'));

        return in_array($tz, timezone_identifiers_list(), true) ? $tz : 'Asia/Singapore';
    }

    /** Global Settings › General: company name, short line and logo letters (sidebar, page titles, sign-in page). */
    public static function company(): array
    {
        $saved = array_filter((array) static::get('company', []), fn ($v) => is_string($v) && trim($v) !== '');

        return array_merge((array) config('pms.company'), $saved);
    }

    /** Global Settings › General: who people should contact for help (sign-in page, locked-account message). */
    public static function helpContact(): string
    {
        try {
            return trim((string) static::get('help_contact', ''));
        } catch (\Throwable) {
            return '';   // the sign-in page must still open when the database is not ready
        }
    }
}
