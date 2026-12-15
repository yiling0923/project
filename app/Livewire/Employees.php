<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\RememberToken;
use App\Models\SecurityLog;
use App\Models\User;
use App\Support\Csv;
use App\Support\Icon;
use App\Support\Org;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * People › Employees (mock js/people.js PAGES.employees, drawEmp, empRow, viewEmp, empAcc, empAccBulk, empCsv, resetPwPopup), 2026-11-22.
 *  - Table: Employee (team lead crown) · Position · Designation · Department · Status · Account · Actions;
 *    search, filters (department, designation, status, account), sortable headers, pager
 *  - Header: Import CSV (EmployeeImport) and Add employee (EmployeeEdit)
 *  - Select rows → Export CSV, Account on, Account off (accounts permission; your own account is skipped)
 *  - Account switch on / off (on = also unlocks after 3 wrong passwords) and Reset password
 *  - Quick view slide-over: job details, who reports to them, account
 *  - Rights from System › Access Roles; Head of Dept sees and edits only their own department (mock empScope / canEditEmp)
 * Like the mock, the System Admin and external partners are not in this list.
 */
class Employees extends Component
{
    public const SIZES = [10, 25, 50, 100];

    public string $q = '';

    public string $fDept = '';

    public string $fLv = '';

    public string $fAcc = '';

    public string $fStatus = '';

    /** Team filter: '' = all, 'none' = people in no team, else a team id. */
    public string $fTeam = '';

    /** 'team' = By Team (the top table, then each department and its teams), 'list' = one flat table. Kept in the session. */
    public string $mode = 'team';

    /** Teams and departments the person has closed in By Team (ids). Departments are kept in the session. */
    public array $closed = [];

    public array $closedDepts = [];

    /** Selected rows (user ids as strings), for the bulk bar. */
    public array $sel = [];

    public string $sort = 'name';

    public int $dir = 1;

    public int $page = 1;

    public int $size = 25;

    /** Open popup: view | off | reset | bulk-off */
    public ?string $modal = null;

    #[Locked]
    public ?int $uid = null;

    /** Reset password field: emptied after every try, so it never comes back in a page answer. */
    public string $pw = '';

    public ?string $err = null;

    /** Set by the old /employees/new and /employees/{id}/edit addresses: the Edit Employee pop-up opens at once. */
    #[Locked]
    public ?string $autoOpen = null;

    /**
     * Clean paths, no ?query (2026-11-25): /employees/{uuid} opens that person's quick view (e.g. "Open employee" in the
     * Audit log); /employees/department/{uuid} and /employees/designation/{code} come from Organization "View members".
     */
    public function mount(?User $user = null, ?\App\Models\Department $department = null, ?string $lv = null): void
    {
        $this->mode = session('emp.view') === 'list' ? 'list' : 'team';
        $this->closedDepts = array_map('intval', (array) session('emp.closedDepts', []));
        abort_if(request()->routeIs('employees.create') && ! $this->canAdd, 403, 'You cannot add employees.');
        abort_if(request()->routeIs('employees.edit') && $user?->exists && ! $this->popupEditable($user), 403, 'You cannot edit this employee.');
        if (request()->routeIs('employees.create')) {   // old links keep working: the pop-up opens over the list
            $this->autoOpen = 'new';
        } elseif ($user?->exists && request()->routeIs('employees.edit')) {
            $this->autoOpen = (string) $user->id;
        } elseif ($user?->exists) {
            $this->view($user->id);
        }
        if ($department?->exists) {
            $this->fDept = (string) $department->id;
        }
        if ($lv !== null) {
            abort_unless(array_key_exists($lv, User::levels()), 404);   // /employees/designation/{code}: a designation that exists
            $this->fLv = $lv;
        }
    }

    /* ===================== who may do what ===================== */

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee');
    }

    /**
     * Rights come from System › Access Roles (mock empScope / canAccounts / canEditEmp):
     * "Add and edit employees" All (C-Level, GM) or Own department (Head of Dept), "Switch accounts on / off" On (C-Level, GM).
     * Seeing everyone: any of emp / import / accounts at All; otherwise only the own department.
     */
    #[Computed]
    public function seesAll(): bool
    {
        return $this->me->actionLevel('emp') === 1 || $this->me->actionLevel('import') === 1 || $this->me->actionLevel('accounts') === 1;
    }

    #[Computed]
    public function canAccounts(): bool
    {
        return $this->me->actionLevel('accounts') === 1;
    }

    public function canEdit(User $u): bool
    {
        $lv = $this->me->actionLevel('emp');
        if ($lv === 1) {
            return true;
        }

        return $lv === 'dept' && $u->id !== $this->me->id && $u->employee?->department_id === $this->me->employee?->department_id;
    }

    /** The Edit Employee pop-up also refuses partners, pure admin logins and System Admins (unless you are one); see EmployeeEdit::editable. */
    private function popupEditable(User $u): bool
    {
        $u->loadMissing('employee', 'role');
        if (! $u->isEmployee() || ! $u->employee || $u->employee->is_partner) {
            return false;
        }
        if ($u->role?->key === 'sysadmin' && (! $this->me->isSystemAdmin() || $u->employee->level === null)) {
            return false;
        }

        return $this->canEdit($u);
    }

    /** Add employee: "Add and edit employees" is not Off. */
    #[Computed]
    public function canAdd(): bool
    {
        return $this->me->actionLevel('emp') !== 0;
    }

    /** Import CSV: "Import employees (CSV)" is On. */
    #[Computed]
    public function canImport(): bool
    {
        return $this->me->actionLevel('import') === 1;
    }

    /* ===================== data ===================== */

    /** Everyone this person may see (mock empScope). */
    #[Computed]
    public function people(): Collection
    {
        $q = User::query()->where('account_type', 'employee')
            ->whereHas('employee', fn ($e) => $e->where('is_partner', false))
            ->tap(fn ($q) => Org::notPureAdmin($q))   // System Admin with a designation is listed (2026-11-24)
            ->with('employee.department', 'employee.reportsTo', 'role', 'teamMember.team');
        if (! $this->seesAll) {
            $dept = $this->me->employee?->department_id;
            $q->whereHas('employee', fn ($e) => $e->where('department_id', $dept ?? 0));
        }

        return $q->get();
    }

    #[Computed]
    public function list(): Collection
    {
        $q = mb_strtolower(trim($this->q));
        $deptOrder = $this->departments->keys()->flip();

        $list = $this->people->filter(fn (User $u) => ($q === '' || str_contains(mb_strtolower(implode(' ', [$u->name, $u->employee?->staff_no, $u->email, $u->teamMember?->team?->name])), $q))
            && ($this->fDept === '' || (string) $u->employee?->department_id === $this->fDept)
            && ($this->fLv === '' || $u->employee?->level === $this->fLv)
            && ($this->fStatus === '' || $u->employee?->status === $this->fStatus)
            && ($this->fTeam === '' || ($this->fTeam === 'none' ? ! $u->teamMember : (string) $u->teamMember?->team_id === $this->fTeam))
            && ($this->fAcc === '' || ! $this->canAccounts || match ($this->fAcc) {
                'on' => $u->is_active, 'off' => ! $u->is_active, 'never' => $u->last_login_at === null, default => true,
            }));

        $lv = fn (User $u) => \App\Models\Designation::order($u->employee?->level);
        $cmp = match ($this->sort) {
            'title' => fn ($a, $b) => strnatcasecmp((string) $a->employee?->position, (string) $b->employee?->position) ?: strnatcasecmp($a->name, $b->name),
            'desig' => fn ($a, $b) => ($lv($a) <=> $lv($b)) ?: strnatcasecmp($a->name, $b->name),
            'team' => fn ($a, $b) => (($a->teamMember ? 0 : 1) <=> ($b->teamMember ? 0 : 1)) ?: strnatcasecmp((string) $a->teamMember?->team?->name, (string) $b->teamMember?->team?->name) ?: ($lv($a) <=> $lv($b)),
            'dept' => fn ($a, $b) => (($deptOrder[$a->employee?->department_id] ?? 99) <=> ($deptOrder[$b->employee?->department_id] ?? 99)) ?: ($lv($a) <=> $lv($b)),
            'status' => fn ($a, $b) => ((array_search($a->employee?->status, Employee::STATUSES, true) === false ? 99 : array_search($a->employee?->status, Employee::STATUSES, true)) <=> (array_search($b->employee?->status, Employee::STATUSES, true) === false ? 99 : array_search($b->employee?->status, Employee::STATUSES, true))) ?: strnatcasecmp($a->name, $b->name),
            'last' => fn ($a, $b) => ($b->last_login_at?->timestamp ?? 0) <=> ($a->last_login_at?->timestamp ?? 0),
            default => fn ($a, $b) => strnatcasecmp($a->name, $b->name),
        };

        return $list->sort(fn ($a, $b) => $cmp($a, $b) * $this->dir)->values();
    }

    #[Computed]
    public function pages(): int
    {
        return max(1, (int) ceil($this->list->count() / $this->size));
    }

    #[Computed]
    public function rows(): Collection
    {
        return $this->list->forPage(min($this->page, $this->pages), $this->size)->values();
    }

    /** Departments people here belong to, in the database order: id => name. */
    #[Computed]
    public function departments(): Collection
    {
        return $this->people->map(fn ($u) => $u->employee?->department)->filter()->unique('id')->sortBy('id')->mapWithKeys(fn ($d) => [$d->id => $d->name]);
    }

    #[Computed]
    public function target(): ?User
    {
        return $this->uid ? $this->people->firstWhere('id', $this->uid) : null;
    }

    /** Quick view "Reports to them": everyone whose direct superior is this person (mock viewEmp reps). */
    public function reportsTo(User $u): Collection
    {
        return User::whereHas('employee', fn ($e) => $e->where('reports_to_id', $u->id))->orderBy('name')->get(['id', 'name']);
    }

    /* ===================== list state ===================== */

    public function updated($name): void
    {
        if (in_array($name, ['q', 'fDept', 'fLv', 'fAcc', 'fStatus', 'fTeam', 'size'], true)) {
            $this->page = 1;
        }
        if ($name === 'size' && ! in_array($this->size, self::SIZES, true)) {
            $this->size = 25;
        }
    }

    public function sortBy(string $key): void
    {
        if (! in_array($key, ['name', 'title', 'desig', 'team', 'dept', 'status', 'last'], true)) {
            return;
        }
        $this->dir = $this->sort === $key ? -$this->dir : 1;
        $this->sort = $key;
    }

    /** Phones: the Sort select (value "key:direction"), because the column headers are hidden there. */
    public function sortPick(string $value): void
    {
        [$key, $dir] = array_pad(explode(':', $value, 2), 2, '1');
        if (! in_array($key, ['name', 'title', 'desig', 'team', 'dept', 'status', 'last'], true)) {
            return;
        }
        $this->sort = $key;
        $this->dir = $dir === '-1' ? -1 : 1;
        $this->page = 1;
    }

    public function goPage(int $p): void
    {
        $this->page = max(1, min($p, $this->pages));
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'fDept', 'fLv', 'fAcc', 'fStatus', 'fTeam', 'page');
    }

    public function setView(string $v): void
    {
        $this->mode = $v === 'list' ? 'list' : 'team';
        session(['emp.view' => $this->mode]);
        $this->page = 1;
    }

    public function toggleTeam(int $id): void
    {
        $this->closed = in_array($id, $this->closed, true) ? array_values(array_diff($this->closed, [$id])) : [...$this->closed, $id];
    }

    public function toggleDept(int $id): void
    {
        $this->closedDepts = in_array($id, $this->closedDepts, true) ? array_values(array_diff($this->closedDepts, [$id])) : [...$this->closedDepts, $id];
        session(['emp.closedDepts' => $this->closedDepts]);
    }

    /** The box in a team table's header: tick or untick everyone in that table. */
    public function selectGroup(array $ids, bool $on): void
    {
        $ids = array_map('strval', $ids);
        $this->sel = array_values($on ? array_unique([...$this->sel, ...$ids]) : array_diff($this->sel, $ids));
    }

    /** "Manage groups and team leads" (Access Roles): 1 = every team, 'dept' = own department, 0 = view only. */
    public function canTeam(?int $deptId): bool
    {
        $l = $this->me->actionLevel('teams');

        return $l === 1 || ($l === 'dept' && $deptId !== null && $deptId === $this->me->employee?->department_id);
    }

    /** Is any search or filter on? Then By Team hides the teams nobody matches. */
    #[Computed]
    public function filtering(): bool
    {
        return trim($this->q) !== '' || $this->fDept !== '' || $this->fLv !== '' || $this->fTeam !== '' || $this->fStatus !== '' || $this->fAcc !== '';
    }

    /** Every team, newest first inside its department (the Team filter and By Team). */
    #[Computed]
    public function teams(): Collection
    {
        return \App\Models\Team::orderByDesc('id')->get();
    }

    /**
     * By Team (People mockup, owner 2026-12-15): `top` = company-wide people (CEO, GM) and people in no listed department;
     * `depts` = [id, name, [[Team, rows]…], own rows] in the saved department order. Own rows = people of that department in
     * no team: the Head of Department first, then by designation.
     */
    #[Computed]
    public function groups(): array
    {
        $wide = array_flip(\App\Models\Designation::codes('company_wide'));
        $orgDepts = Org::departments();   // id => name, in the saved order
        $lv = fn (User $u) => \App\Models\Designation::order($u->employee?->level);
        $cmp = fn (array $a, array $b) => $a <=> $b;
        $top = $this->list->filter(fn (User $u) => isset($wide[$u->employee?->level]) || (! $u->teamMember && ! $orgDepts->has($u->employee?->department_id)))
            ->sort(fn ($a, $b) => $cmp([isset($wide[$a->employee?->level]) ? 0 : 1, $lv($a), $a->name], [isset($wide[$b->employee?->level]) ? 0 : 1, $lv($b), $b->name]))->values();
        $inTeam = [];
        $direct = [];
        foreach ($this->list as $u) {
            if (isset($wide[$u->employee?->level])) {
                continue;
            }
            if ($u->teamMember) {
                $inTeam[$u->teamMember->team_id][] = $u;
            } elseif ($orgDepts->has($u->employee?->department_id)) {
                $direct[$u->employee->department_id][] = $u;
            }
        }
        $heads = \App\Models\Department::pluck('head_id', 'id');
        $depts = [];
        foreach ($orgDepts as $id => $name) {
            if ($this->fDept !== '' && (string) $id !== $this->fDept) {
                continue;
            }
            $teams = $this->teams->where('department_id', $id)->map(fn ($t) => [$t, collect($inTeam[$t->id] ?? [])
                ->sort(fn ($a, $b) => $cmp([$a->teamMember->is_lead ? 0 : 1, $lv($a), $a->name], [$b->teamMember->is_lead ? 0 : 1, $lv($b), $b->name]))->values()])
                ->filter(fn ($p) => ! $this->filtering || $p[1]->isNotEmpty())->values();
            $own = collect($direct[$id] ?? [])->sort(fn ($a, $b) => $cmp([$heads[$id] === $a->id ? 0 : 1, $lv($a), $a->name], [$heads[$id] === $b->id ? 0 : 1, $lv($b), $b->name]))->values();
            if ($teams->isEmpty() && $own->isEmpty() && $this->filtering) {
                continue;
            }
            $depts[] = [$id, $name, $teams, $own, $heads[$id] ?? null];
        }

        return ['top' => $top, 'depts' => $depts];
    }

    /* ===================== popups ===================== */

    public function view(int $id): void
    {
        $this->openFor('view', $id);
    }

    /** The edit icon: close any pop-up and open the Edit Employee pop-up. */
    public function edit(int $id): void
    {
        if (! ($u = User::find($id)) || ! $this->popupEditable($u)) {
            return;
        }
        $this->closeModal();
        $this->dispatch('employee-edit', id: $id);
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'uid', 'pw', 'err');
    }

    private function openFor(string $modal, int $id): bool
    {
        $this->uid = $id;
        unset($this->target);
        if (! $this->target) {
            $this->closeModal();

            return false;
        }
        $this->modal = $modal;
        $this->pw = '';
        $this->err = null;

        return true;
    }

    /* ===================== Account on / off (mock empAcc) ===================== */

    /** May I switch this account on / off or reset its password? Never my own; a System Admin only by a System Admin (2026-11-25). */
    private function mayManageAccount(?User $u): bool
    {
        return $u && $this->canAccounts && $u->id !== $this->me->id && (! $u->loadMissing('role')->isSystemAdmin() || $this->me->isSystemAdmin());
    }

    public function toggleAccount(int $id, bool $on): void
    {
        if (! $this->mayManageAccount(User::find($id)) || ! $this->openFor($on ? 'view' : 'off', $id)) {
            $this->closeModal();

            return;
        }
        if ($on) {
            $this->switchOn();
        }
    }

    /** "Switch off" in the confirm popup: they cannot sign in, and every device of theirs is signed out now. */
    public function switchOff(): void
    {
        $u = $this->target;
        if (! $this->mayManageAccount($u)) {
            $this->closeModal();

            return;
        }
        DB::table('users')->where('id', $u->id)->update(['is_active' => false]);
        $this->signOutEverywhere($u);
        AuditLog::record('Account switched off', $u->name.' · '.$u->employee?->staff_no);
        SecurityLog::record($u, 'account_switched_off', 'Switched off in Employees by '.$this->me->name, $this->me);
        $this->done("{$u->name} can no longer sign in", 'info');
    }

    /** On = can sign in again; also clears the lock after 3 wrong passwords. */
    private function switchOn(): void
    {
        $u = $this->target;
        DB::table('users')->where('id', $u->id)->update(['is_active' => true, 'locked_at' => null, 'failed_login_count' => 0]);
        AuditLog::record('Account switched on', $u->name.' · '.$u->employee?->staff_no);
        SecurityLog::record($u, 'account_switched_on', 'Switched on in Employees by '.$this->me->name, $this->me);
        $this->done("{$u->name} can sign in again");
    }

    /* ===================== Reset password (mock resetPwPopup) ===================== */

    public function openReset(int $id): void
    {
        if (! $this->mayManageAccount(User::find($id))) {
            return;
        }
        $this->openFor('reset', $id);
    }

    public function resetPassword(): void
    {
        $u = $this->target;
        $pw = $this->pw;
        $this->pw = '';
        $this->err = null;
        if (! $this->mayManageAccount($u)) {
            $this->closeModal();

            return;
        }
        if ($pw === '') {
            $this->err = 'Type a password or press Generate.';

            return;
        }
        $rule = Validator::make(['password' => $pw], ['password' => [Password::defaults()]]);
        if ($rule->fails()) {
            $this->err = $rule->errors()->first('password');

            return;
        }
        // their current password stops working now; they must choose their own at the next sign-in
        $u->forceFill(['password' => $pw, 'must_change_password' => true, 'password_changed_at' => null])->save();
        $this->signOutEverywhere($u);
        AuditLog::record('Password reset', $u->name.' · '.$u->employee?->staff_no, 'Reset by '.$this->me->name.'; must choose a new one at the next sign-in');
        SecurityLog::record($u, 'password_reset_by_admin', 'Reset in Employees by '.$this->me->name, $this->me);
        $this->done("Password reset · {$u->name} chooses a new one at the next sign-in", 'key-round');
    }

    /* ===================== select rows + bulk bar (mock empAccBulk / empCsv) ===================== */

    /** Selected people that are still visible to me. */
    #[Computed]
    public function selected(): Collection
    {
        return $this->people->whereIn('id', array_map('intval', $this->sel))->values();
    }

    public function selectPage(bool $on): void
    {
        $ids = $this->rows->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->sel = $on ? array_values(array_unique([...$this->sel, ...$ids])) : array_values(array_diff($this->sel, $ids));
    }

    public function clearSelection(): void
    {
        $this->sel = [];
    }

    /** Account on for every selected person; off asks first. Your own account is skipped (mock). */
    public function bulkAccount(bool $on): void
    {
        if (! $this->canAccounts) {
            return;
        }
        $list = $this->selected->filter(fn ($u) => $u->id !== $this->me->id && $u->is_active !== $on);
        if ($list->isEmpty()) {
            $this->dispatch('toast', message: $on ? 'Those accounts are already on' : 'Nothing to switch off (your own account is skipped)', icon: 'info');

            return;
        }
        if (! $on) {
            $this->modal = 'bulk-off';

            return;
        }
        $this->setAccounts($list, true);
    }

    public function bulkOff(): void
    {
        if (! $this->canAccounts) {
            return;
        }
        $this->setAccounts($this->selected->filter(fn ($u) => $u->id !== $this->me->id && $u->is_active), false);
    }

    private function setAccounts(Collection $list, bool $on): void
    {
        foreach ($list->filter(fn ($u) => $this->mayManageAccount($u)) as $u) {
            DB::table('users')->where('id', $u->id)->update($on ? ['is_active' => true, 'locked_at' => null, 'failed_login_count' => 0] : ['is_active' => false]);
            if (! $on) {
                $this->signOutEverywhere($u);
            }
            AuditLog::record($on ? 'Account switched on' : 'Account switched off', $u->name.' · '.$u->employee?->staff_no);
            SecurityLog::record($u, $on ? 'account_switched_on' : 'account_switched_off', ($on ? 'Switched on' : 'Switched off').' in Employees by '.$this->me->name, $this->me);
        }
        $n = $list->count();
        $this->sel = [];
        $this->done("{$n} ".($n === 1 ? 'account' : 'accounts').' switched '.($on ? 'on' : 'off'), $on ? 'check' : 'info');
    }

    /** Mock empCsv: the filtered list (or only the selected rows). Account columns only for account managers. */
    public function exportCsv(bool $selectedOnly = false)
    {
        $list = $selectedOnly ? $this->list->whereIn('id', array_map('intval', $this->sel)) : $this->list;
        $acc = $this->canAccounts;
        AuditLog::record('Export employees', 'Employees', $list->count().' people');
        $this->dispatch('toast', message: 'CSV downloaded', icon: 'check');

        return Csv::download('employees', ['Staff no.', 'Name', 'Email', 'Position', 'Designation', 'Department', 'Reports to', 'Employment type', 'Status', 'Start date', ...($acc ? ['Account', 'Last sign-in'] : [])],
            $list->map(fn (User $u) => [$u->employee?->staff_no, $u->name, $u->email, $u->employee?->position, User::levels()[$u->employee?->level] ?? '', $u->employee?->department?->name,
                $u->employee?->reportsTo?->name, $u->employee?->employment_type, $u->employee?->status, $u->employee?->joined_on?->format('d/m/y'),
                ...($acc ? [$u->is_active ? 'On' : 'Off', $u->last_login_at?->format('d/m/y H:i') ?? ''] : [])]));
    }

    /** The import added or changed people. */
    #[On('employees-changed')]
    public function refreshList(): void
    {
        unset($this->people, $this->list, $this->rows, $this->target, $this->selected, $this->teams, $this->groups);
    }

    /* ===================== helpers ===================== */

    private function signOutEverywhere(User $u): void
    {
        RememberToken::where('user_id', $u->id)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->delete();
        }
    }

    private function done(string $message, string $icon = 'check'): void
    {
        $this->closeModal();
        unset($this->people, $this->list, $this->rows, $this->target, $this->selected, $this->teams, $this->groups);
        $this->dispatch('toast', message: $message, icon: $icon);
    }

    public function render()
    {
        // mock: Import CSV sits left of Add employee (owner 20/11/2026), in the page head
        $actions = ($this->canImport ? '<button type="button" class="btn sec" onclick="Livewire.dispatch(\'open-import\')">'.Icon::svg('file-spreadsheet').'Import CSV</button>' : '')
            .($this->canAdd ? '<button type="button" class="btn" onclick="Livewire.dispatch(\'employee-new\')">'.Icon::svg('plus').'Add Employee</button>' : '');

        return view('livewire.employees')
            ->layout('layouts.pms', ['crumb' => 'People', 'current' => 'employees', 'actions' => new HtmlString($actions)])
            ->title('Employees');
    }
}
