<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\SecurityLog;
use App\Models\User;
use App\Support\Org;
use App\Support\People;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use App\Models\RememberToken;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * People › Employees › Add employee / Edit employee (mock js/people.js PAGES.employee + saveEmp + tempPwPopup).
 * Fields: name (also when editing, since 2026-11-23; unique, written to the Audit log), employee no. (Global Settings format), work email, username, position title, designation,
 * department, reports to, employment type, status, start date, job description.
 *  - "Add and edit employees" (Access Roles): All, or Own department (own department only, not themselves,
 *    not CEO / GM / Head of Dept). Only "Switch accounts on / off" may change usernames.
 *  - A new person gets an account (on), a role from the designation (mock empRole) and a temporary password that is
 *    shown ONCE; they must choose their own at the first sign-in.
 *  - Reporting lines must not make a loop. Every change is written to the Audit log.
 */
class EmployeeEdit extends Component
{
    #[Locked]
    public ?int $uid = null;

    public array $f = ['name' => '', 'nick' => '', 'no' => '', 'email' => '', 'username' => '', 'title' => '', 'lv' => '', 'dept' => '',
        'reports' => '', 'status' => 'Probation', 'joined' => '', 'sys' => ''];

    /** Pop-up (People mockup, 2026-12-15): closed until employee-new / employee-edit. In tests a user passed to mount opens it at once. */
    public bool $open = false;

    /** Reset Password row: blank keeps the current password. */
    public string $pw = '';

    /** After Add employee: [name, username, temporary password], shown once, never saved anywhere. */
    #[Locked]
    public ?array $temp = null;

    /** $auto: the old addresses /employees/new and /employees/{id}/edit open the pop-up over the list ('new' or a user id). */
    public function mount(?User $user = null, bool $embedded = false, ?string $auto = null): void
    {
        if ($embedded) {
            if ($auto === 'new') {
                $this->openNew();
            } elseif ($auto !== null && ctype_digit($auto)) {
                $this->openEdit((int) $auto);
            }

            return;
        }
        $this->open = true;
        $this->load($user);
    }

    #[On('employee-new')]
    public function openNew(): void
    {
        $this->resetState();
        $this->open = true;
        $this->load(null);
    }

    #[On('employee-edit')]
    public function openEdit(int $id): void
    {
        $this->resetState();
        $this->open = true;
        $this->load(User::findOrFail($id));
    }

    public function close(): void
    {
        $this->resetState();
    }

    private function resetState(): void
    {
        $this->reset('open', 'uid', 'temp', 'pw');
        $this->resetErrorBag();
        unset($this->person, $this->superiors);
    }

    private function load(?User $user): void
    {
        if (! $user?->exists) {
            abort_unless($this->me->actionLevel('emp') !== 0, 403, 'You cannot add employees.');
            $this->f['no'] = People::nextNumber();
            $this->f['dept'] = (string) ($this->seesAll ? (Department::where('name', 'Front End')->value('id') ?? $this->departments->keys()->first()) : $this->me->employee?->department_id);
            $this->f['joined'] = today()->toDateString();
            // start at the lowest designation that is not on the Entry track (Junior 1 by default), from Organization › Designations
            $ladder = \App\Models\Designation::ladder();
            $this->f['lv'] = (string) ($ladder->reverse()->first(fn ($d) => $d->track !== 'Entry')?->code ?? $ladder->keys()->last() ?? '');

            return;
        }
        abort_unless($this->editable($user), 403, 'You cannot edit this employee.');
        $user->loadMissing('employee');
        $e = $user->employee;
        $this->uid = $user->id;
        $this->f = [
            'name' => $user->name, 'nick' => (string) $e->display_name, 'no' => (string) $e->staff_no, 'email' => (string) $user->email, 'username' => (string) $user->username,
            'title' => (string) $e->position, 'lv' => (string) $e->level, 'dept' => (string) $e->department_id,
            'reports' => (string) $e->reports_to_id, 'status' => (string) $e->status,
            'joined' => $e->joined_on?->toDateString() ?? '',
            'sys' => self::sysOf($user),
        ];
    }

    /** System access (user 2026-11-24): '' = none, 'sysadmin' = System Admin (System maintainer taken away again, 2026-11-24). */
    public const SYS = ['' => 'None', 'sysadmin' => 'System Admin'];

    private static function sysOf(User $u): string
    {
        $k = $u->loadMissing('role')->role?->key;

        return $k === 'sysadmin' ? $k : '';
    }

    /** Only a System Admin sees and changes System access. */
    #[Computed]
    public function canSys(): bool
    {
        return $this->me->isSystemAdmin();
    }

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee');
    }

    #[Computed]
    public function isNew(): bool
    {
        return $this->uid === null;
    }

    #[Computed]
    public function person(): ?User
    {
        return $this->uid ? User::with('employee.department', 'role', 'teamMember.team')->findOrFail($this->uid) : null;
    }

    /** Reset Password row: only account managers, never on their own account, edit only. */
    #[Computed]
    public function canReset(): bool
    {
        $u = $this->person;

        return $u && $this->canAccounts && $u->id !== $this->me->id && (! $u->loadMissing('role')->isSystemAdmin() || $this->me->isSystemAdmin());
    }

    /** Access Roles › "Add and edit employees" = All (otherwise Own department: own department, no top designations). */
    #[Computed]
    public function seesAll(): bool
    {
        return $this->me->actionLevel('emp') === 1;
    }

    /** Access Roles › "Switch accounts on / off and reset passwords" also allows changing usernames (mock). */
    #[Computed]
    public function canAccounts(): bool
    {
        return $this->me->actionLevel('accounts') === 1;
    }

    /** Same rule as the Employees list (mock canEditEmp); System Admin and partners are not listed there. */
    private function editable(User $u): bool
    {
        $u->loadMissing('employee', 'role');
        if (! $u->isEmployee() || ! $u->employee || $u->employee->is_partner) {
            return false;
        }
        if ($u->role?->key === 'sysadmin') {   // people with System access: only a System Admin edits them
            return $this->me->isSystemAdmin() && $u->employee->level !== null;   // never a pure admin login
        }
        if ($this->seesAll) {
            return true;
        }

        return $this->me->actionLevel('emp') === 'dept' && $u->id !== $this->me->id
            && ! \App\Models\Designation::of($u->employee->level)?->top_only   // never a CEO / GM / Head (2026-11-25): designations marked "Only top editors give it"
            && $u->employee->department_id !== null && $u->employee->department_id === $this->me->employee?->department_id;
    }

    /** Designations this editor may give (a Head of Dept cannot give the ones marked "Only top editors give it": CEO, GM, Head by default). */
    #[Computed]
    public function levels(): array
    {
        return $this->seesAll ? User::levels() : array_diff_key(User::levels(), array_flip(\App\Models\Designation::codes('top_only')));
    }

    #[Computed]
    public function departments(): Collection
    {
        $q = Department::query()->where('name', '!=', 'External partner')->orderBy('id');
        if (! $this->seesAll) {
            $q->whereKey($this->me->employee?->department_id ?? 0);
        }

        return $q->pluck('name', 'id');
    }

    /**
     * "Reports to" choices (user 2026-11-24, People::reportOptions): team lead → GM / CEO; others → crowned people and
     * seniors of the department (+ GM / CEO when the department has no crown). Their superior today stays listed.
     */
    #[Computed]
    public function superiors(): Collection
    {
        $p = $this->person;

        return People::reportOptions(Org::staff(), $p?->id, (int) $this->f['dept'] ?: null, (bool) $p?->teamMember?->is_lead, $p?->employee?->reports_to_id);
    }

    public function save()
    {
        $this->resetErrorBag();   // old red messages go away once the field is fixed
        $u = $this->person;
        abort_if($u && ! $this->editable($u), 403);   // checked again on every save, not only when the page opened (2026-11-25)
        $e = $u?->employee;
        $new = $this->isNew;
        $v = [
            'name' => People::titleName($this->f['name']),   // editable when editing too (#24); every word capitalised (2026-11-24)
            // fixed (user 2026-11-24): never taken from the form; a new person gets the next free number at save time
            'no' => $new ? People::nextNumber() : (string) $e->staff_no,
            'email' => mb_strtolower(trim($this->f['email'])),
            'username' => mb_strtolower(trim($this->f['username'])),
            'title' => trim($this->f['title']),
            'lv' => $this->f['lv'],
            'dept' => (string) $this->f['dept'],
            'reports' => (string) $this->f['reports'],
            'nick' => trim(preg_replace('/\s+/', ' ', $this->f['nick'])),
            'status' => $this->f['status'],
            'joined' => trim($this->f['joined']),
            // System access: only a System Admin may set it; anyone else keeps what the person has
            'sys' => $this->canSys ? (string) ($this->f['sys'] ?? '') : ($u ? self::sysOf($u) : ''),
        ];
        if (! $new && ! $this->canAccounts) {
            $v['username'] = $u->username;   // only account managers change usernames
        }
        $noExample = People::formatNumber(1);

        $errors = [];
        if ($v['name'] === '') {
            $errors['name'] = 'Enter the full name.';
        } elseif (mb_strlen($v['name']) > 80) {
            $errors['name'] = 'Use at most 80 characters.';
        } elseif (User::whereRaw('LOWER(name) = ?', [mb_strtolower($v['name'])])->when($u, fn ($q) => $q->whereKeyNot($u->id))->exists()) {
            $errors['name'] = 'Someone already has this name. Add something to tell them apart, e.g. "Adam (Mobile)".';
        }
        if ($v['no'] === '') {
            $errors['no'] = 'Enter the employee number.';
        } elseif (($new || $v['no'] !== (string) $e->staff_no) && ! preg_match(People::numberRegex(), $v['no'])) {
            $errors['no'] = "Use the format {$noExample}.";   // an existing number that is not changed stays valid
        } elseif (($other = User::whereHas('employee', fn ($q) => $q->where('staff_no', $v['no']))->when($u, fn ($q) => $q->whereKeyNot($u->id))->first())) {
            $errors['no'] = "{$v['no']} is already used by {$other->name}.";
        }
        if (! People::isEmail($v['email'])) {
            $errors['email'] = 'Enter a work email like name@company.com.';
        } elseif (User::where('email', $v['email'])->when($u, fn ($q) => $q->whereKeyNot($u->id))->exists()) {
            $errors['email'] = 'This email is already used by someone else.';
        }
        if ($v['username'] === '') {
            $errors['username'] = 'Enter a username.';   // required, not made from the name any more (user 2026-11-24)
        } elseif (! preg_match(People::USERNAME_RE, $v['username']) || mb_strlen($v['username']) > 60) {
            $errors['username'] = 'Use lowercase letters and numbers, with dots between words (e.g. jeff.yeoh).';
        } elseif (User::where('username', $v['username'])->when($u, fn ($q) => $q->whereKeyNot($u->id))->exists()) {
            $errors['username'] = 'This username is already used by someone else.';
        }
        if ($v['title'] === '') {
            $errors['title'] = 'Enter the position title.';
        } elseif (mb_strlen($v['title']) > 60) {
            $errors['title'] = 'Use at most 60 characters.';
        }
        if (! array_key_exists($v['lv'], $this->levels)) {
            $errors['lv'] = 'Pick a designation from the list.';
        }
        if (! $this->departments->has($v['dept'])) {
            $errors['dept'] = $this->seesAll ? 'Pick a department from the list.' : 'You can only add or change people in your own department.';
        }
        if ($v['reports'] !== '') {
            $sup = $this->superiors->firstWhere('id', (int) $v['reports']);
            if (! $sup) {
                $errors['reports'] = 'Pick someone from the list.';
            } elseif (! $new && People::wouldLoop($u->id, $sup->id)) {
                $errors['reports'] = "{$sup->name} already reports to {$v['name']} (directly or through others), so this would make a loop.";
            }
        }
        if (mb_strlen($v['nick']) > 60) {
            $errors['nick'] = 'Use at most 60 characters.';
        }
        $pw = ($new || $this->canReset) ? $this->pw : '';
        if ($pw !== '' && ($rule = Validator::make(['password' => $pw], ['password' => [Password::defaults()]]))->fails()) {
            $errors['pw'] = $rule->errors()->first('password');
        }
        if (! in_array($v['status'], Employee::STATUSES, true)) {
            $errors['status'] = 'Pick a status.';
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['joined']) || ! strtotime($v['joined'])) {
            $errors['joined'] = 'Pick the start date.';
        }
        $oldSys = $u ? self::sysOf($u) : '';
        if (! array_key_exists($v['sys'], self::SYS)) {
            $errors['sys'] = 'Pick the system access from the list.';
        } elseif ($v['sys'] !== $oldSys && $u && $u->id === $this->me->id) {
            $errors['sys'] = 'You cannot change your own system access.';
        } elseif ($oldSys === 'sysadmin' && $v['sys'] !== 'sysadmin' && User::whereHas('role', fn ($r) => $r->where('key', 'sysadmin'))->where('is_active', true)->count() <= 1) {
            $errors['sys'] = 'This is the last System Admin. Make someone else System Admin first.';
        }
        if ($errors) {
            $this->dispatch('toast', message: 'Check the fields marked in red', icon: 'circle-alert');
            throw ValidationException::withMessages(collect($errors)->mapWithKeys(fn ($m, $k) => ["f.$k" => $m])->all());
        }

        $job = ['staff_no' => $v['no'], 'position' => $v['title'], 'level' => $v['lv'], 'department_id' => (int) $v['dept'],
            'reports_to_id' => $v['reports'] !== '' ? (int) $v['reports'] : null, 'status' => $v['status'],
            'joined_on' => $v['joined'], 'display_name' => $v['nick'] !== '' ? $v['nick'] : null];
        if ($new) {
            $job['employment_type'] = 'Permanent';   // no longer on the form (People mockup); kept for the lists and exports
        }

        return $new ? $this->create($v, $job) : $this->update($u, $e, $v, $job);
    }

    private function create(array $v, array $job)
    {
        $deptName = $this->departments[$v['dept']];
        $role = Role::where('key', $v['sys'] !== '' ? $v['sys'] : People::roleKeyFor($v['lv'], $deptName))->where('account_type', 'employee')->firstOrFail();
        $typed = $this->pw !== '';   // Password filled in: use it (they still choose their own at first sign-in); blank: the system makes one
        $pw = $typed ? $this->pw : People::tempPassword();
        DB::transaction(function () use ($v, $job, $role, $pw) {
            $user = (new User(['name' => $v['name'], 'username' => $v['username'], 'email' => $v['email'], 'password' => $pw]))
                ->forceFill(['account_type' => 'employee', 'role_id' => $role->id, 'is_active' => true, 'must_change_password' => true]);
            $user->save();
            $user->employee()->create($job);
            $this->uid = $user->id;
        });
        People::advanceNumber($v['no'], $this->me);
        AuditLog::record('Employee added', $v['name'].' · '.$v['no'], $v['title'].' · '.User::levels()[$v['lv']].' · '.$deptName
            .($v['sys'] !== '' ? ' · System access: '.self::SYS[$v['sys']] : ''));
        if ($v['sys'] !== '') {
            SecurityLog::record(User::find($this->uid), 'access_role_changed', 'System access: '.self::SYS[$v['sys']].' (new employee) by '.$this->me->name, $this->me);
        }
        if ($typed) {
            $this->finish("{$v['name']} added", 'check');

            return null;
        }
        $this->temp = [$v['name'], $v['username'], $pw];   // shown once in the popup, then gone
        $this->open = false;
        $this->dispatch('employees-changed');
        $this->dispatch('toast', message: "{$v['name']} added", icon: 'check');

        return null;
    }

    private function update(User $u, Employee $e, array $v, array $job)
    {
        $label = ['name' => 'Name', 'nick' => 'Display name', 'no' => 'Employee no.', 'email' => 'Work email', 'title' => 'Position', 'lv' => 'Designation', 'dept' => 'Department',
            'reports' => 'Reports to', 'status' => 'Status', 'joined' => 'Start date'];
        $old = ['name' => $u->name, 'nick' => (string) $e->display_name, 'no' => (string) $e->staff_no, 'email' => (string) $u->email, 'title' => (string) $e->position, 'lv' => (string) $e->level,
            'dept' => (string) $e->department_id, 'reports' => (string) $e->reports_to_id,
            'status' => (string) $e->status, 'joined' => $e->joined_on?->toDateString() ?? ''];
        $show = fn ($k, $x) => match ($k) {
            'lv' => User::levels()[$x] ?? '—',
            'dept' => Department::find($x)?->name ?? '—',
            'reports' => $x !== '' ? (User::find($x)?->name ?? '—') : '—',
            'joined' => $x !== '' ? date('d/m/y', strtotime($x)) : '—',
            default => $x !== '' ? $x : '—',
        };
        $changed = array_keys(array_filter($label, fn ($l, $k) => $old[$k] !== $v[$k], ARRAY_FILTER_USE_BOTH));
        $newUsername = $v['username'] !== $u->username;
        $oldSys = self::sysOf($u);
        $newSys = $v['sys'] !== $oldSys;

        $resetPw = $this->canReset && $this->pw !== '';
        if (! $changed && ! $newUsername && ! $newSys && ! $resetPw) {
            $this->finish('No changes', 'info');

            return null;
        }

        $oldUsername = $u->username;
        // tasks, projects and campaigns link to the person by id, so a new name shows everywhere; old logs keep the old name
        $u->forceFill(['name' => $v['name'], 'email' => $v['email'], 'username' => $v['username']])->save();
        $e->forceFill($job)->save();

        $item = $v['name'].' · '.$v['no'];
        if ($newUsername) {
            AuditLog::record('Username changed', $item, "Username: {$oldUsername} → {$v['username']}");
        }
        if ($changed) {
            AuditLog::record('Employee updated', $item, collect($changed)->map(fn ($k) => "{$label[$k]}: ".$show($k, $old[$k]).' → '.$show($k, $v[$k]))->implode('; '));
        }
        if ($newSys) {   // System access changed: the role follows (none → their normal role: designation + crown)
            $key = $v['sys'] !== '' ? $v['sys'] : People::roleKeyFor($v['lv'], (string) Department::find($v['dept'])?->name);
            $u->forceFill(['role_id' => Role::where('key', $key)->value('id')])->save();
            People::syncLeadRoles([$u->id]);   // a crown gives Team lead again
            $what = 'System access: '.self::SYS[$oldSys].' → '.self::SYS[$v['sys']];
            AuditLog::record('Access role changed', $item, $what);
            SecurityLog::record($u, 'access_role_changed', $what.' by '.$this->me->name, $this->me);
        }
        if (in_array('email', $changed, true)) {
            SecurityLog::record($u, 'email_changed', 'Work email changed in Employees by '.$this->me->name, $this->me);
        }
        if ($resetPw) {   // same as Employees › Reset password: the old one stops working, they choose a new one at the next sign-in
            $u->forceFill(['password' => $this->pw, 'must_change_password' => true, 'password_changed_at' => null])->save();
            RememberToken::where('user_id', $u->id)->delete();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->delete();
            }
            AuditLog::record('Password reset', $item, 'Reset by '.$this->me->name.'; must choose a new one at the next sign-in');
            SecurityLog::record($u, 'password_reset_by_admin', 'Reset in Employees by '.$this->me->name, $this->me);
        }
        $this->finish('Employee saved');

        return null;
    }

    /** Close the pop-up, refresh the list behind it and say what happened. */
    private function finish(string $message, string $icon = 'check'): void
    {
        $this->resetState();
        $this->dispatch('employees-changed');
        $this->dispatch('toast', message: $message, icon: $icon);
    }

    /** "Done" in the temporary password popup. */
    public function done(): void
    {
        $this->resetState();
        $this->dispatch('employees-changed');
    }

    public function render()
    {
        return view('livewire.employee-edit');
    }
}
