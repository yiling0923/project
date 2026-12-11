<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * People choices for projects and campaigns (mock pmOptions / picOptions / designerOptions / byOrg / personLine).
 * Each option: ['id' => user id, 'label' => "Name · Senior 1", 'group' => department, "Leadership" or "Partners · usually the designers"].
 */
class WorkPeople
{
    public const PARTNERS = 'Partners · usually the designers';

    /** Ids of the people in the PICs' teams: same group on People › Teams, or reporting to the PIC (the PICs themselves left out). */
    public static function teamIdsOf(array $picIds): array
    {
        $picIds = array_map('intval', $picIds);
        $teams = \App\Models\TeamMember::whereIn('user_id', $picIds)->pluck('team_id')->unique();

        return \App\Models\TeamMember::whereIn('team_id', $teams)->pluck('user_id')
            ->merge(\App\Models\Employee::whereIn('reports_to_id', $picIds)->pluck('user_id'))
            ->unique()->reject(fn ($i) => in_array((int) $i, $picIds, true))->values()->all();
    }

    /** Staff in the mock's order (department, designation, name) plus external partners. */
    public static function everyone(): Collection
    {
        $depts = Org::departments();
        $order = $depts->values()->flip();
        $staff = Org::staff()->sortBy(fn ($u) => [
            $depts->has($u->employee->department_id) ? $order[$depts[$u->employee->department_id]] : -1,
            \App\Models\Designation::order($u->employee->level), $u->name,
        ])->values();
        $partners = User::with('employee')->where('account_type', 'employee')->where('is_active', true)
            ->whereHas('employee', fn ($e) => $e->where('is_partner', true))->orderBy('name')->get();

        return $staff->concat($partners);
    }

    public static function option(User $u): array
    {
        $e = $u->employee;
        $depts = Org::departments();

        return [
            'id' => $u->id,
            'label' => $u->name.' · '.($e?->is_partner ? $e->company : (User::levels()[$e?->level] ?? '')),
            'group' => $e?->is_partner ? self::PARTNERS : ($depts[$e?->department_id] ?? 'Leadership'),
        ];
    }

    /** Leadership (CEO, GM: no department) only follow the work, they are never given tasks (user 2026-11-24). */
    public static function isLeadership(User $u): bool
    {
        return self::option($u)['group'] === 'Leadership';
    }

    /** Who a task can be given to (user 2026-12-09): the project's members: added through Manage, or already working on a task here (+ $keepIds, e.g. the person who has the task now). */
    public static function projectMemberOptions(\App\Models\Project $p, array $keepIds = []): Collection
    {
        // the same people the Project Team card lists under Members: added members, and anyone who already has a task here (one person can have many tasks)
        $ids = $p->members()->where('role', 'member')->pluck('user_id')->merge($p->tasks()->pluck('assignee_id'))->merge($keepIds)->map(fn ($i) => (int) $i)->unique()->all();

        return self::workers()->filter(fn ($u) => in_array($u->id, $ids, true))->map(fn ($u) => self::option($u))->values();
    }

    /** The PIC's team: people in the same group as a PIC, plus people who report to a PIC; not those in $skip, only workers. Int ids. */
    public static function picTeam(array $pics, array $skip = []): array
    {
        if (! $pics) {
            return [];
        }
        $groups = TeamMember::whereIn('user_id', $pics)->pluck('team_id');
        $ids = TeamMember::whereIn('team_id', $groups)->pluck('user_id')->merge(Employee::whereIn('reports_to_id', $pics)->pluck('user_id'));

        return $ids->unique()->diff($skip)->intersect(self::workers()->pluck('id')->all())->map(fn ($i) => (int) $i)->values()->all();
    }

    /** Everyone who can do work: staff and partners, without Leadership (Members picker). */
    public static function workers(): Collection
    {
        return self::everyone()->reject(fn ($u) => self::isLeadership($u))->values();
    }

    /**
     * Who can be given a task on this project (Meridian addTask pool, user 2026-11-24): its Members and its
     * PM / PIC / Designer (not declined), never Leadership. $keepIds: e.g. the person who has the task now.
     * @return Collection<int, array{id:int,label:string,group:string}>
     */
    public static function projectOptions(\App\Models\Project $p, array $keepIds = []): Collection
    {
        $ids = $p->members()->whereIn('role', ['member', 'pm', 'pic', 'designer'])->where('confirmation', '!=', 'declined')
            ->pluck('user_id')->merge($keepIds)->map(fn ($i) => (int) $i)->unique()->all();

        return self::workers()->whereIn('id', $ids)->map(fn ($u) => self::option($u))->values();
    }

    /**
     * A task's PIC (was "Reviewer", user 2026-11-25): only this project's PICs (not declined). $keepId: the PIC a task
     * has now, so an older task stays editable.
     * @return Collection<int, array{id:int,label:string,group:string}>
     */
    public static function taskPicOptions(\App\Models\Project $p, ?int $keepId = null): Collection
    {
        $ids = $p->members->where('role', 'pic')->where('confirmation', '!=', 'declined')->pluck('user_id')
            ->push($keepId)->filter()->map(fn ($i) => (int) $i)->unique()->values();

        return User::with('employee.department')->whereIn('id', $ids)->get()->sortBy(fn ($u) => $ids->search($u->id))
            ->map(fn ($u) => ['id' => $u->id, 'label' => $u->name.' · '.self::line($u), 'group' => 'PIC'])->values();
    }

    /**
     * Who a task can be given to (user 2026-11-25): the people of the task PIC's department, e.g. PIC in WordPress →
     * WordPress people only. No project members needed. A PIC with no department (CEO / GM) → every worker.
     * $keepIds: e.g. the person who has the task now.
     * @return Collection<int, array{id:int,label:string,group:string}>
     */
    public static function picDeptOptions(?int $picId, array $keepIds = []): Collection
    {
        if (! $picId) {
            return collect();
        }
        $pic = User::with('employee')->find($picId);
        // company-wide designations (GM / CEO) sit in their own "department": for them it is the Reports to tree instead
        $dept = \App\Models\Designation::of($pic?->employee?->level)?->company_wide ? null : $pic?->employee?->department_id;
        $keep = array_map('intval', $keepIds);
        // a PIC with no department (GM / CEO): the people under them in Reports to — the CEO sees the same people as
        // the GM, since the GM reports to the CEO (user 2026-11-25)
        $under = $dept ? [] : self::under($picId);

        return self::workers()->filter(fn ($u) => in_array($u->id, $keep, true)
            || ($dept ? ! $u->employee?->is_partner && $u->employee?->department_id === $dept : isset($under[$u->id])))
            ->map(fn ($u) => self::option($u))->values();
    }

    /** Everyone who reports to this person, directly or further down (Reports to), as [user id => true]. */
    public static function under(int $userId): array
    {
        $by = \App\Models\Employee::whereNotNull('reports_to_id')->pluck('reports_to_id', 'user_id')->groupBy(fn ($boss) => $boss, true)
            ->map(fn ($g) => $g->keys()->all());
        $out = [];
        $todo = [$userId];
        while ($todo) {
            foreach ($by[array_pop($todo)] ?? [] as $id) {
                if (! isset($out[$id])) {
                    $out[$id] = true;
                    $todo[] = $id;
                }
            }
        }

        return $out;
    }

    /** "Senior 1 · Back End" or "Partner · Pixelfold Studio" (mock personLine). */
    public static function line(User $u): string
    {
        $e = $u->employee;

        return $e?->is_partner ? 'Partner · '.$e->company : collect([User::levels()[$e?->level] ?? null, $e?->department?->name])->filter()->implode(' · ');
    }

    /** Project Managers: the Product Team first, then anyone already chosen. */
    public static function pmOptions(array $currentIds = []): Collection
    {
        $all = self::everyone();
        $prod = $all->filter(fn ($u) => $u->employee?->department?->name === 'Product Team');

        return $prod->concat($all->whereIn('id', $currentIds)->reject(fn ($u) => $prod->contains('id', $u->id)))->map(fn ($u) => self::option($u))->values();
    }

    /**
     * Ticked as PIC by default on New project / campaign (can be unticked): whoever opens it (user 2026-11-25) and the
     * System Admins — each only when they can be a PIC (they have a designation, e.g. tang).
     */
    public static function defaultPics(?int $openerId = null): array
    {
        $ids = User::whereHas('role', fn ($r) => $r->where('key', 'sysadmin'))->where('is_active', true)->pluck('id')
            ->when($openerId, fn ($c) => $c->prepend($openerId))->unique();

        $can = self::picOptions()->pluck('id')->all();

        return $ids->filter(fn ($i) => in_array($i, $can, true))->map(fn ($i) => (string) $i)->values()->all();
    }

    /** PIC: designations with "Can be PIC" (Head of Dept, Seniors, GM, CEO by default), or anyone in the Product Team. */
    public static function picOptions(): Collection
    {
        return self::everyone()->filter(fn ($u) => ! $u->employee?->is_partner
            && ((bool) \App\Models\Designation::of($u->employee?->level)?->can_be_pic || $u->employee?->department?->name === 'Product Team'))
            ->map(fn ($u) => self::option($u))->values();
    }

    /** Designers: partners first (they are usually the designers), then staff. */
    public static function designerOptions(): Collection
    {
        $all = self::everyone();

        return $all->filter(fn ($u) => $u->employee?->is_partner)->concat($all->reject(fn ($u) => $u->employee?->is_partner))
            ->map(fn ($u) => self::option($u))->values();
    }
}
