<?php

namespace App\Support;

use App\Models\SystemSetting;

/**
 * Action permissions from System › Access Roles (mock permLv / PERMS / PERM_LEVELS).
 * A level is 0 (Off), 1 (On / All), 'dept' (Own department) or 'own' (Only their own).
 * System Admin always has 1. Saved changes (system_settings "action_permissions") win over config('pms.perms') defaults.
 */
class Access
{
    /** @return array{0:string,1:string,2:string,3:string,4:array}|null */
    public static function def(string $key): ?array
    {
        return collect(config('pms.perms'))->firstWhere(0, $key);
    }

    /** Levels a kind of action can have: [[value, label], ...] */
    public static function levels(string $kind): array
    {
        return config("pms.perm_levels.$kind", []);
    }

    /** The built-in level of an action for a role (what "Reset to default" goes back to). */
    public static function defaultLevel(?string $roleKey, string $key): int|string
    {
        $def = self::def($key);
        if ($roleKey === 'sysadmin') {
            return 1;
        }
        if (! $def || ! $roleKey) {
            return 0;
        }

        return self::normalize($def[4][$roleKey] ?? (in_array($def[3], ['time', 'see'], true) ? 'own' : 0));
    }

    public static function level(?string $roleKey, string $key): int|string
    {
        if ($roleKey === 'sysadmin') {
            return 1;
        }
        $def = self::def($key);
        if (! $def || ! $roleKey) {
            return 0;
        }
        $saved = SystemSetting::get('action_permissions', [])[$key][$roleKey] ?? null;
        $value = $saved ?? ($def[4][$roleKey] ?? (in_array($def[3], ['time', 'see'], true) ? 'own' : 0));

        return self::normalize($value);
    }

    /** "1" / 1 → 1, "0" / 0 → 0, 'dept' / 'own' stay. */
    public static function normalize(mixed $value): int|string
    {
        return match (true) {
            $value === 1, $value === '1' => 1,
            $value === 0, $value === '0', $value === null => 0,
            default => (string) $value,
        };
    }

    public static function label(string $key, int|string $value): string
    {
        $def = self::def($key);

        return collect(self::levels($def[3] ?? 'onoff'))->first(fn ($o) => $o[0] === $value)[1] ?? (string) $value;
    }
}
