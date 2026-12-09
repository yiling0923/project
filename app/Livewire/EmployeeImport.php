<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\SecurityLog;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Csv;
use App\Support\People;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * People › Employees › Import CSV (mock js/import.js: importEmployees, validateEmpCsv, commitEmpCsv, impTempList), 2026-11-22.
 * Paste or upload a CSV → Validate (what will be created, updated or skipped, and why) → Import.
 * Rows are matched to existing staff by employee_no: matches are updated, others are created.
 * Job details only (no ID numbers, salary, address). New people get a username and a temporary password, shown once.
 * Who: "Import employees (CSV)" in System › Access Roles (default System Admin, C-Level, GM).
 *
 * Differences from the mock (security, see docs/ui-standards.md):
 *  - the box starts with the header row only, not with sample people (a sample could create fake staff on live);
 *  - Import checks the CSV again on the server (never trusts the preview) and only after Validate on the same text;
 *  - at most 1,000 rows / 500,000 characters per import; a new person needs a position (like Add employee);
 *  - the locked Product Team cannot be joined or left by import (Teams page rule).
 */
class EmployeeImport extends Component
{
    public const COLS = ['employee_no', 'full_name', 'work_email', 'username', 'position', 'designation', 'department', 'team',
        'reports_to_no', 'employment_type', 'status', 'join_date', 'job_description'];

    public const MAX_ROWS = 1000;

    public const MAX_CHARS = 500000;

    public bool $open = false;

    public string $csv = '';

    /** md5 of the text that passed Validate; Import works only on that same text. */
    #[Locked]
    public ?string $checked = null;

    /** What Validate found, for the preview table (display only). */
    #[Locked]
    public array $preview = [];

    /** A problem with the whole file (missing columns, too big …). */
    #[Locked]
    public ?string $fileErr = null;

    /** After Import: [[name, username, temporary password], …] shown once, never saved anywhere. */
    #[Locked]
    public array $temps = [];

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee');
    }

    private function allowed(): bool
    {
        return $this->me->actionLevel('import') === 1;
    }

    /** Column reference (mock EMP_CSV_RULES). */
    public static function rules(): array
    {
        return [
            ['employee_no', 'Required. Matches an existing person (update) or is new (create). New numbers follow Global Settings, e.g. '.People::formatNumber(1)],
            ['full_name', 'Required for a new person. Cannot change for an existing one (it links their tasks).'],
            ['work_email', 'Required for a new person. Must not be used by someone else.'],
            ['username', 'Required for a new person. Lowercase letters and numbers, dots between words.'],
            ['position', 'Required for a new person. At most 60 characters.'],
            ['designation', 'One of: '.implode(', ', User::levels())],
            ['department', 'Must match a department, e.g. Front End'],
            ['team', 'Optional. Must match a group on the Teams page.'],
            ['reports_to_no', 'Optional. The employee_no of their superior (someone already here, or in this file).'],
            ['employment_type', 'One of: '.implode(', ', Employee::TYPES)],
            ['status', 'One of: '.implode(', ', Employee::STATUSES)],
            ['join_date', 'YYYY-MM-DD'],
        ];
    }

    /* ===================== open / close ===================== */

    #[On('open-import')]
    public function start(): void
    {
        if (! $this->allowed()) {
            $this->dispatch('toast', message: 'You do not have the "Import employees (CSV)" permission.', icon: 'lock');

            return;
        }
        $this->reset('checked', 'preview', 'fileErr', 'temps');
        $this->csv = implode(',', self::COLS);
        $this->open = true;
    }

    public function close(): void
    {
        $this->reset();
    }

    /**
     * "Blank template": downloads a .csv with just the header row (fill it in Excel, then Upload .csv), and puts the same
     * header row in the box. The mock only filled the box (user 2026-11-23, docs/ui-standards.md #25). No people in it.
     */
    public function blank()
    {
        if (! $this->allowed()) {
            return null;
        }
        $this->csv = implode(',', self::COLS);
        $this->clearPreview();
        $this->dispatch('toast', message: 'Template downloaded · header row loaded', icon: 'download');

        return Csv::download('employees-import-template', self::COLS, []);
    }

    /** Any change to the text: the old preview no longer counts (mock impReset). */
    public function updatedCsv(): void
    {
        $this->clearPreview();
    }

    private function clearPreview(): void
    {
        $this->reset('checked', 'preview', 'fileErr');
    }

    /* ===================== Validate ===================== */

    public function validateCsv(): void
    {
        if (! $this->allowed()) {
            $this->close();

            return;
        }
        $this->clearPreview();
        $res = $this->check();
        if (isset($res['empty'])) {
            $this->dispatch('toast', message: 'Paste at least one data row', icon: 'circle-alert');

            return;
        }
        if (isset($res['file'])) {
            $this->fileErr = $res['file'];

            return;
        }
        $rows = $res['rows'];
        $ok = array_filter($rows, fn ($r) => ! $r['err']);
        $this->preview = [
            'new' => count(array_filter($ok, fn ($r) => ! $r['ex'])),
            'up' => count(array_filter($ok, fn ($r) => $r['ex'])),
            'bad' => count($rows) - count($ok),
            'deptErr' => (bool) array_filter($rows, fn ($r) => (bool) preg_grep('/^department/', $r['err'])),
            'rows' => array_map(fn ($r) => [
                'act' => $r['err'] ? 'Skip' : ($r['ex'] ? 'Update' : 'Create'),
                'no' => $r['o']['employee_no'], 'name' => $r['ex']?->name ?? $r['o']['full_name'],
                'lv' => $r['o']['designation'], 'dept' => $r['o']['department'],
                'err' => $r['err'], 'diff' => $r['diff'], 'username' => $r['o']['username'],
            ], $rows),
        ];
        $this->checked = count($ok) ? md5($this->csv) : null;
    }

    /**
     * Read the CSV and check every row (mock validateEmpCsv).
     * Returns ['empty' => true] | ['file' => message] | ['rows' => [[o, ex, err, diff, lv, dept, team], …]].
     */
    private function check(): array
    {
        if (mb_strlen($this->csv) > self::MAX_CHARS) {
            return ['file' => 'This CSV is too big. Import at most '.number_format(self::MAX_ROWS).' rows at a time.'];
        }
        $rows = self::parse($this->csv);
        if (count($rows) < 2) {
            return ['empty' => true];
        }
        if (count($rows) - 1 > self::MAX_ROWS) {
            return ['file' => 'This CSV has '.number_format(count($rows) - 1).' rows. Import at most '.number_format(self::MAX_ROWS).' rows at a time.'];
        }
        $head = array_map(fn ($h) => mb_strtolower(trim($h)), $rows[0]);
        if ($miss = array_values(array_diff(self::COLS, $head))) {
            return ['file' => 'Missing columns: '.implode(', ', $miss)];
        }

        // people on the Employees list (no System Admin, no external partners), by employee no.
        $staff = User::with('employee', 'teamMember.team')->where('account_type', 'employee')
            ->whereHas('employee', fn ($e) => $e->where('is_partner', false)->whereNotNull('staff_no'))
            ->tap(fn ($q) => \App\Support\Org::notPureAdmin($q))
            ->when(! Auth::user()?->isSystemAdmin(), fn ($q) => $q->whereDoesntHave('role', fn ($r) => $r->where('key', 'sysadmin')))   // 2026-11-25
            ->get()
            ->keyBy(fn ($u) => mb_strtoupper($u->employee->staff_no));
        $allNos = Employee::whereNotNull('staff_no')->pluck('staff_no')->map(fn ($n) => mb_strtoupper($n))->flip();
        $names = User::where('account_type', 'employee')->pluck('name')->map(fn ($n) => mb_strtolower($n))->flip();
        $emails = User::whereNotNull('email')->pluck('id', 'email')->mapWithKeys(fn ($id, $m) => [mb_strtolower($m) => $id]);
        $usernames = User::pluck('username')->map(fn ($n) => mb_strtolower($n))->flip();
        $levels = array_flip(array_map('mb_strtolower', User::levels()));
        $depts = Department::where('name', '!=', 'External partner')->pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id]);
        $teams = Team::all()->keyBy(fn ($t) => mb_strtolower($t->name));
        $noRe = People::numberRegex();
        $noExample = People::formatNumber(1);

        $data = array_slice($rows, 1);
        $col = fn (array $r, string $c) => trim((string) ($r[array_search($c, $head, true)] ?? ''));
        $fileNos = array_map(fn ($r) => mb_strtoupper($col($r, 'employee_no')), $data);
        $seenE = $seenU = $seenN = [];
        $out = [];

        foreach ($data as $i => $r) {
            $o = [];
            foreach (self::COLS as $c) {
                $o[$c] = $col($r, $c);
            }
            $o['employee_no'] = mb_strtoupper($o['employee_no']);
            $o['reports_to_no'] = mb_strtoupper($o['reports_to_no']);
            $o['full_name'] = People::titleName($o['full_name']);   // every word capitalised, like Add employee (2026-11-24)
            $no = $o['employee_no'];
            $ex = $no !== '' ? ($staff[$no] ?? null) : null;
            $err = [];

            if ($no === '') {
                $err[] = 'employee_no empty';
            } elseif (array_search($no, $fileNos, true) !== $i) {
                $err[] = 'employee_no is twice in the file';
            } elseif (! $ex && $allNos->has($no)) {
                $err[] = "employee_no {$no} is already used";
            } elseif (! $ex && ! preg_match($noRe, $no)) {
                $err[] = "employee_no must look like {$noExample}";
            }

            $name = $o['full_name'];
            if (! $ex) {
                if ($name === '') {
                    $err[] = 'full_name empty';
                } elseif (mb_strlen($name) > 80) {
                    $err[] = 'full_name: at most 80 characters';
                } elseif ($names->has(mb_strtolower($name)) || isset($seenN[mb_strtolower($name)])) {
                    $err[] = "someone is already called {$name}";
                }
                $seenN[mb_strtolower($name)] = true;
            } elseif ($name !== '' && mb_strtolower($name) !== mb_strtolower($ex->name)) {   // capitals alone are not a change
                $err[] = 'full_name cannot change for an existing person';
            }

            $email = mb_strtolower($o['work_email']);
            if (! $ex && $email === '') {
                $err[] = 'work_email empty';
            }
            if ($email !== '' && (! People::isEmail($email)   // the same email check as Add employee (2026-11-24)
                || ($emails->has($email) && $emails[$email] !== $ex?->id) || isset($seenE[$email]))) {
                $err[] = "work_email {$email} is not valid or already used";
            }
            if ($email !== '') {
                $seenE[$email] = true;
            }
            $o['work_email'] = $email;

            if (! $ex && $o['position'] === '') {
                $err[] = 'position empty';
            } elseif (mb_strlen($o['position']) > 60) {
                $err[] = 'position: at most 60 characters';
            }

            $lv = $levels[mb_strtolower($o['designation'])] ?? null;
            if (! $lv) {
                $err[] = "designation \"{$o['designation']}\" not found";
            }
            $dept = $depts[mb_strtolower($o['department'])] ?? null;
            if (! $dept) {
                $err[] = "department \"{$o['department']}\" not found";
            }

            $team = $o['team'] !== '' ? ($teams[mb_strtolower($o['team'])] ?? null) : null;
            $nowTeam = $ex?->teamMember?->team;
            if ($o['team'] !== '' && ! $team) {
                $err[] = "team \"{$o['team']}\" not found";
            } elseif ($team && $team->id !== $nowTeam?->id && $team->is_locked) {
                $err[] = "{$team->name} is locked; nobody can be added by import";
            } elseif ($team && $nowTeam && $team->id !== $nowTeam->id && $nowTeam->is_locked) {
                $err[] = "{$ex->name} is in the locked {$nowTeam->name}; their team cannot change";
            }

            $sup = $o['reports_to_no'];
            if ($sup !== '' && ! $staff->has($sup) && ! in_array($sup, $fileNos, true)) {
                $err[] = "superior {$sup} not found";
            }
            if ($sup !== '' && $sup === $no) {
                $err[] = 'cannot report to themselves';
            }
            if (! in_array($o['employment_type'], Employee::TYPES, true)) {
                $err[] = 'employment_type invalid';
            }
            if (! in_array($o['status'], Employee::STATUSES, true)) {
                $err[] = 'status invalid';
            }
            if (! preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $o['join_date'], $d) || ! checkdate((int) $d[2], (int) $d[3], (int) $d[1])) {
                $err[] = 'join_date must be YYYY-MM-DD';
            }
            if (mb_strlen($o['job_description']) > 2000) {
                $err[] = 'job_description: at most 2000 characters';
            }

            if (! $ex) {
                $u = mb_strtolower($o['username']);   // required for a new person, not made from the name (2026-11-24)
                if ($u === '') {
                    $err[] = 'username empty';
                } elseif (! preg_match(People::USERNAME_RE, $u) || mb_strlen($u) > 60) {
                    $err[] = 'username: lowercase letters and numbers, dots between words';
                } elseif (($o['username'] !== '' && $usernames->has($u)) || isset($seenU[$u])) {
                    $err[] = "username {$u} is already used";
                }
                $seenU[$u] = true;
                $o['username'] = $u;
            } elseif ($o['username'] !== '' && mb_strtolower($o['username']) !== mb_strtolower((string) $ex->username)) {
                $err[] = 'username of an existing person is changed on Employees, not by import';
            }

            // what an update would change (mock diff), plus superior and team
            $diff = [];
            if ($ex) {
                $e = $ex->employee;
                $now = ['position' => $e->position, 'work_email' => $ex->email, 'designation' => User::levels()[$e->level] ?? '',
                    'department' => $depts->search($e->department_id) ?: '', 'employment_type' => $e->employment_type, 'status' => $e->status,
                    'join_date' => $e->joined_on?->toDateString(), 'job_description' => $e->job_description,
                    'team' => $nowTeam?->name, 'reports_to_no' => $e->reports_to_id ? $staff->search(fn ($s) => $s->id === $e->reports_to_id) : ''];
                foreach ($now as $c => $v) {
                    if ($o[$c] !== '' && mb_strtolower((string) $v) !== mb_strtolower($o[$c])) {
                        $diff[] = $c;
                    }
                }
            }

            $out[] = ['o' => $o, 'ex' => $ex, 'err' => $err, 'diff' => $diff, 'lv' => $lv, 'dept' => $dept, 'team' => $team];
        }

        return ['rows' => $out];
    }

    /* ===================== Import ===================== */

    public function import(): void
    {
        if (! $this->allowed()) {
            $this->close();

            return;
        }
        if ($this->checked === null || $this->checked !== md5($this->csv)) {
            $this->dispatch('toast', message: 'Press Validate first', icon: 'circle-alert');

            return;
        }
        $res = $this->check();   // never trust the preview: check the same text again
        $rows = $res['rows'] ?? [];
        $ok = array_values(array_filter($rows, fn ($r) => ! $r['err']));
        if (! $ok) {
            $this->clearPreview();

            return;
        }

        $me = $this->me;
        $roles = Role::where('account_type', 'employee')->get()->keyBy('key');
        $deptNames = Department::pluck('name', 'id');
        $temps = [];
        $created = $updated = $loops = 0;

        $crownLost = [];
        DB::transaction(function () use ($ok, $me, $roles, $deptNames, &$temps, &$created, &$updated, &$loops, &$crownLost) {
            foreach ($ok as $r) {
                $o = $r['o'];
                $job = ['staff_no' => $o['employee_no'], 'level' => $r['lv'], 'department_id' => $r['dept'],
                    'employment_type' => $o['employment_type'], 'status' => $o['status'], 'joined_on' => $o['join_date']];
                if ($o['position'] !== '') {
                    $job['position'] = $o['position'];
                }
                if ($o['job_description'] !== '') {
                    $job['job_description'] = $o['job_description'];
                }
                $item = ($r['ex']?->name ?? $o['full_name']).' · '.$o['employee_no'];

                if ($ex = $r['ex']) {
                    $ex->employee->forceFill($job)->save();
                    if ($o['work_email'] !== '' && $o['work_email'] !== mb_strtolower((string) $ex->email)) {
                        $ex->forceFill(['email' => $o['work_email']])->save();
                        SecurityLog::record($ex, 'email_changed', 'Work email changed by CSV import by '.$me->name, $me);
                    }
                    AuditLog::record('Employee updated', $item, 'By CSV import'.($r['diff'] ? ' · Changes: '.implode(', ', $r['diff']) : ''));
                    $updated++;

                    continue;
                }

                $deptName = $deptNames[$r['dept']] ?? '';
                $role = $roles[People::roleKeyFor($r['lv'], $deptName)] ?? $roles['staff'];
                $pw = People::tempPassword();
                $user = (new User(['name' => $o['full_name'], 'username' => $o['username'], 'email' => $o['work_email'], 'password' => $pw]))
                    ->forceFill(['account_type' => 'employee', 'role_id' => $role->id, 'is_active' => true, 'must_change_password' => true]);
                $user->save();
                $user->employee()->create($job + ['position' => $o['position']]);
                People::advanceNumber($o['employee_no'], $me);
                AuditLog::record('Employee added', $item, 'By CSV import · '.$o['position'].' · '.User::levels()[$r['lv']].' · '.$deptName);
                $temps[] = [$o['full_name'], $o['username'], $pw];
                $created++;
            }

            // second pass: superiors and groups (a superior may be a new person in the same file)
            $ids = Employee::whereNotNull('staff_no')->pluck('user_id', 'staff_no')->mapWithKeys(fn ($id, $no) => [mb_strtoupper($no) => $id]);
            $pending = [];
            foreach ($ok as $r) {
                $o = $r['o'];
                $uid = $ids[$o['employee_no']] ?? null;
                if (! $uid) {
                    continue;
                }
                if ($o['reports_to_no'] !== '' && ($sid = $ids[$o['reports_to_no']] ?? null)) {
                    if (People::wouldLoop($uid, $sid, $pending)) {
                        $loops++;
                    } else {
                        Employee::where('user_id', $uid)->update(['reports_to_id' => $sid]);
                        $pending[$uid] = $sid;
                    }
                }
                if ($r['team']) {
                    $tm = TeamMember::firstWhere('user_id', $uid);
                    if (! $tm || $tm->team_id !== $r['team']->id) {
                        TeamMember::updateOrCreate(['user_id' => $uid], ['team_id' => $r['team']->id, 'is_lead' => false]);
                        $crownLost[] = $uid;   // moved group = no crown → role back to Staff (synced after)
                    }
                }
            }
        });
        People::syncLeadRoles($crownLost);   // Team lead role follows the crown (user 2026-11-24)

        $skipped = count($rows) - count($ok);
        AuditLog::record('Employees imported', 'CSV import', "{$created} created, {$updated} updated, {$skipped} skipped".($loops ? ", {$loops} superior(s) not set (would make a loop)" : ''));
        $this->dispatch('toast', message: "Imported: {$created} created, {$updated} updated".($loops ? " · {$loops} superior(s) not set (loop)" : ''), icon: 'file-spreadsheet');
        $this->dispatch('employees-changed');

        if ($temps) {
            $this->clearPreview();
            $this->temps = $temps;   // shown once in the popup, then gone

            return;
        }
        $this->close();
    }

    /* ===================== CSV reader (mock parseCSV: quotes, commas and line breaks inside quotes) ===================== */

    public static function parse(string $t): array
    {
        $t = preg_replace('/^\xEF\xBB\xBF/', '', $t);   // Excel's UTF-8 mark
        $rows = [];
        $r = [];
        $f = '';
        $q = false;
        $n = strlen($t);
        for ($i = 0; $i < $n; $i++) {
            $c = $t[$i];
            if ($q) {
                if ($c === '"' && ($t[$i + 1] ?? '') === '"') {
                    $f .= '"';
                    $i++;
                } elseif ($c === '"') {
                    $q = false;
                } else {
                    $f .= $c;
                }
            } elseif ($c === '"') {
                $q = true;
            } elseif ($c === ',') {
                $r[] = $f;
                $f = '';
            } elseif ($c === "\n" || $c === "\r") {
                if ($c === "\r" && ($t[$i + 1] ?? '') === "\n") {
                    $i++;
                }
                $r[] = $f;
                $rows[] = $r;
                $r = [];
                $f = '';
            } else {
                $f .= $c;
            }
        }
        if ($f !== '' || $r) {
            $r[] = $f;
            $rows[] = $r;
        }

        return array_values(array_filter($rows, fn ($x) => (bool) array_filter($x, fn ($v) => trim($v) !== '')));
    }

    public function render()
    {
        return view('livewire.employee-import');
    }
}
