<?php

namespace App\Support;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Shared helpers for People › Teams and the Organization Chart (mock js/org.js), 2026-11-22.
 */
class Org
{
    /** Real departments (no System Admin, C-Level / GM or partners), in the saved order (Organization › Departments): id => name. */
    public static function departments(): Collection
    {
        // once per request (speed, 2026-11-24): WorkPeople::option() asks for this for every person in a list
        // in the saved order (drag and drop on Organization › Departments, 2026-12-01)
        return once(fn () => Department::whereNotIn('name', config('pms.not_org_departments'))->orderBy('position')->orderBy('id')->get()
            ->mapWithKeys(fn ($d) => [$d->id => $d->name]));
    }

    /** Department colour: set on Organization › Departments (2026-11-24), else the old config list, else grey. */
    public static function color(?string $dept): string
    {
        // before migration 000005 runs there is no colour column yet: fall back to the config list instead of failing
        $db = once(fn () => rescue(fn () => Department::whereNotNull('color')->pluck('color', 'name')->all(), [], false));

        return $db[$dept] ?? config('pms.dept_colors')[$dept] ?? '#5b6b86';
    }

    /**
     * Leave out pure admin accounts: a System Admin with no designation (a login only, not a person who works here).
     * A System Admin who has a designation (e.g. tang, Senior 2 in WordPress) is staff like everyone
     * else (user 2026-11-24).
     */
    public static function notPureAdmin($q): void
    {
        $q->where(fn ($w) => $w->whereHas('role', fn ($r) => $r->where('key', '!=', 'sysadmin'))
            ->orWhereHas('employee', fn ($e) => $e->whereNotNull('level')));
    }

    /** Everyone on the Employees list (no pure admin accounts, no external partners). */
    public static function staff(): Collection
    {
        return User::with('employee.department', 'employee.reportsTo', 'teamMember.team')
            ->where('account_type', 'employee')
            ->whereHas('employee', fn ($e) => $e->where('is_partner', false))
            ->tap(fn ($q) => self::notPureAdmin($q))
            ->get();
    }

    public static function canLead(?User $u): bool
    {
        // Organization › Designations › "Can lead a team" (was: not Intern / Junior 1–2)
        return $u?->employee !== null && (bool) \App\Models\Designation::of($u->employee->level)?->can_lead;
    }

    /** Order by designation (CEO first), then name. */
    public static function byLevel(Collection $people): Collection
    {
        return $people->sortBy(fn ($u) => [\App\Models\Designation::order($u->employee?->level), $u->name])->values();
    }
}
