<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Models\AuditLog;
use App\Models\Task;
use App\Models\User;
use App\Support\Csv;
use App\Support\WorkTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Work › Time report (mock js/time.js PAGES.time / drawTime / trRecs / trStats / trCsv), 2026-11-22.
 *  - Time used = working time from Start to Submit (Mon–Fri 10:00–12:00 + 13:00–18:00, one day = 7h = 420 min),
 *    the same rule as the "Time used" column of the task tables (Task::timeUsed()). Open tasks show their time so far.
 *  - On time = submitted (done_on) on or before the due date.
 *  - Who sees what comes from System › Access Roles "See the time report": Everyone (1) · Own department ('dept',
 *    me + my department) · Own time ('own', only me). Partners and clients have no page access (route permission).
 *  - Everything is computed from the tasks table; nothing is stored. The mock's sample past projects (TR_PAST) are not copied.
 */
class TimeReport extends Component
{
    public const SIZES = [10, 25, 50, 100];

    /** Mock TR_PERIODS */
    public const PERIODS = ['all' => 'All time', 'month' => 'This month', '30' => 'Last 30 days', '90' => 'Last 90 days'];

    /** Mock TR_SORTS */
    public const SORTS = [
        'name' => 'Sort: name', 'ont' => 'Sort: lowest on-time', 'used' => 'Sort: most time used',
        'avg' => 'Sort: longest per task', 'rew' => 'Sort: most rework', 'fin' => 'Sort: most finished',
    ];

    public string $q = '';

    public string $fProj = '';

    public string $fDept = '';

    public string $per = 'all';

    public string $sort = 'name';

    public int $page = 1;

    public int $size = 10;

    /** People whose task list is open (user ids), mock TR_OPEN. */
    public array $open = [];

    /* ===================== who sees what ===================== */

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department');
    }

    /** 1 = everyone · 'dept' = me and my department · 'own' = only me (mock permLv('time')). */
    #[Computed]
    public function level(): int|string
    {
        $lv = $this->me->actionLevel('time');

        return in_array($lv, [1, 'dept'], true) ? $lv : 'own';
    }

    /** Department name like the mock's person(n).dept: partners have none. */
    public static function deptOf(?User $u): string
    {
        $e = $u?->employee;

        return $e && ! $e->is_partner ? (string) $e->department?->name : '';
    }

    #[Computed]
    public function myDept(): string
    {
        return self::deptOf($this->me);
    }

    /* ===================== data ===================== */

    /** Working minutes of a task, the same rule as the "Time used" column (mock trTaskMin / Task::timeUsed). */
    public static function taskMinutes(Task $t): int
    {
        return $t->usedMinutes();
    }

    /** Monday–Friday days from that date up to yesterday (mock workDaysSince). */
    public static function workDaysSince(?CarbonInterface $from): int
    {
        if (! $from) {
            return 0;
        }
        $n = 0;
        $today = CarbonImmutable::today();
        for ($d = CarbonImmutable::parse($from->toDateString()), $i = 0; $d->lt($today) && $i < 3660; $d = $d->addDay(), $i++) {
            $n += $d->isWeekend() ? 0 : 1;
        }

        return $n;
    }

    /**
     * Every started task this person may see, oldest task first (mock trRecs).
     * One record: tid, code, name, project, uid, who, u (User), dept, start, done ('' = still open), due, rework, blocked, used.
     */
    #[Computed]
    public function recs(): Collection
    {
        $me = $this->me;
        $query = Task::query()->with(['project:id,name', 'assignee.employee.department', 'timeLogs'])
            ->where(fn ($w) => $w->whereNotNull('started_on')->orWhereNotNull('started_at'))
            ->orderBy('id');
        if ($this->level !== 1) {
            $deptId = $this->level === 'dept' && $this->myDept !== '' ? $me->employee?->department_id : null;
            $query->where(fn ($w) => $w->where('assignee_id', $me->id)
                ->when($deptId, fn ($w) => $w->orWhereHas('assignee.employee', fn ($e) => $e->where('department_id', $deptId)->where('is_partner', false))));
        }
        $today = Carbon::today()->toDateString();

        return $query->get()->filter(fn (Task $t) => $t->assignee)->map(function (Task $t) use ($today) {
            $finished = in_array($t->status, [TaskStatus::Done, TaskStatus::InReview], true);

            return [
                'tid' => $t->id, 'code' => $t->code(), 'name' => $t->name, 'project' => (string) $t->project?->name,
                'uid' => $t->assignee_id, 'who' => $t->assignee->name, 'u' => $t->assignee, 'dept' => self::deptOf($t->assignee),
                'start' => $t->started_on?->toDateString() ?? $t->started_at?->toDateString() ?? $today,
                'done' => $finished ? ($t->done_on?->toDateString() ?? $today) : '',
                'due' => (string) $t->due_date?->toDateString(),
                'rework' => (int) $t->rework_count,
                'blocked' => $t->isFlagged() ? self::workDaysSince($t->blocked_since) : 0,   // 🚩 flagged days (user 2026-11-25)
                'used' => self::taskMinutes($t),
            ];
        })->values();
    }

    /** Projects and departments in this person's report, for the filters (mock drawTime projs / depts). */
    #[Computed]
    public function projects(): array
    {
        return $this->recs->pluck('project')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    #[Computed]
    public function depts(): array
    {
        return $this->recs->pluck('dept')->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /** Is a record inside the chosen period? The date is Submitted, or Started while still open (mock trInPeriod). */
    protected function inPeriod(array $x): bool
    {
        $ref = $x['done'] ?: $x['start'];

        return match ($this->per) {
            'month' => substr($ref, 0, 7) === Carbon::today()->format('Y-m'),
            '30', '90' => (int) round(Carbon::parse($ref)->diffInDays(Carbon::today(), false)) <= (int) $this->per,
            default => true,
        };
    }

    /** After search, project, department and period (mock trFiltered). */
    #[Computed]
    public function list(): Collection
    {
        $q = mb_strtolower(trim($this->q));
        $proj = in_array($this->fProj, $this->projects, true) ? $this->fProj : '';
        $dept = in_array($this->fDept, $this->depts, true) ? $this->fDept : '';

        return $this->recs->filter(fn ($x) => $this->inPeriod($x)
            && ($proj === '' || $x['project'] === $proj) && ($dept === '' || $x['dept'] === $dept)
            && ($q === '' || str_contains(mb_strtolower($x['who']), $q) || str_contains(mb_strtolower($x['name']), $q)))->values();
    }

    /** Totals of a list of records (mock trStats). */
    public static function stats(Collection $list): array
    {
        $fin = $list->filter(fn ($x) => $x['done'] !== '');
        $open = $list->filter(fn ($x) => $x['done'] === '');
        $n = $fin->count();
        $on = $fin->filter(fn ($x) => $x['done'] <= $x['due'])->count();
        $used = (int) $fin->sum('used');

        return [
            'n' => $n, 'open' => $open->count(), 'usedFin' => $used, 'usedOpen' => (int) $open->sum('used'),
            'avg' => $n ? (int) round($used / $n) : 0, 'on' => $on, 'ont' => $n ? $on / $n : 0,
            'rew' => (int) $list->sum('rework'), 'blk' => (int) $list->sum('blocked'),
        ];
    }

    #[Computed]
    public function totals(): array
    {
        return self::stats($this->list);
    }

    /** One line per person: uid, n (name), u (User), list (their records), s (stats), sorted by the Sort select. */
    #[Computed]
    public function people(): Collection
    {
        $cmp = match ($this->sort) {
            'ont' => fn ($a, $b) => ($a['s']['n'] ? $a['s']['ont'] : 2) <=> ($b['s']['n'] ? $b['s']['ont'] : 2),
            'used' => fn ($a, $b) => $b['s']['usedFin'] <=> $a['s']['usedFin'],
            'avg' => fn ($a, $b) => $b['s']['avg'] <=> $a['s']['avg'],
            'rew' => fn ($a, $b) => $b['s']['rew'] <=> $a['s']['rew'],
            'fin' => fn ($a, $b) => $b['s']['n'] <=> $a['s']['n'],
            default => fn ($a, $b) => strnatcasecmp($a['n'], $b['n']),
        };

        return $this->list->groupBy('uid')->map(fn (Collection $list, $uid) => [
            'uid' => (int) $uid, 'n' => $list->first()['who'], 'u' => $list->first()['u'], 'list' => $list->values(), 's' => self::stats($list),
        ])->values()->sort($cmp)->values();
    }

    #[Computed]
    public function pages(): int
    {
        return max(1, (int) ceil($this->people->count() / $this->size));
    }

    #[Computed]
    public function rows(): Collection
    {
        return $this->people->forPage(min($this->page, $this->pages), $this->size)->values();
    }

    /** A person's tasks in the open row: newest Submitted / Started first. */
    public static function tasksOf(Collection $list): Collection
    {
        return $list->sort(fn ($a, $b) => strcmp($b['done'] ?: $b['start'], $a['done'] ?: $a['start']))->values();
    }

    /* ===================== list state ===================== */

    public function updated(string $name): void
    {
        if (in_array($name, ['q', 'fProj', 'fDept', 'per', 'sort', 'size'], true)) {
            $this->page = 1;
        }
        if (! array_key_exists($this->per, self::PERIODS)) {
            $this->per = 'all';
        }
        if (! array_key_exists($this->sort, self::SORTS)) {
            $this->sort = 'name';
        }
        if (! in_array($this->size, self::SIZES, true)) {
            $this->size = 10;
        }
        if ($this->fProj !== '' && ! in_array($this->fProj, $this->projects, true)) {
            $this->fProj = '';
        }
        if ($this->fDept !== '' && ! in_array($this->fDept, $this->depts, true)) {
            $this->fDept = '';
        }
    }

    public function goPage(int $p): void
    {
        $this->page = max(1, min($p, $this->pages));
    }

    /** Click a person to show / hide each task (mock trToggle). */
    public function toggle(int $uid): void
    {
        $this->open = in_array($uid, $this->open, true)
            ? array_values(array_diff($this->open, [$uid]))
            : [...$this->open, $uid];
    }

    /** Mock trCsv: one line per task of the filtered list, by person then Started. The export is written to the audit log. */
    public function exportCsv()
    {
        $rows = $this->list->sort(fn ($a, $b) => strnatcasecmp($a['who'], $b['who']) ?: strcmp($a['start'], $b['start']))->values();
        $n = $rows->count();
        if (! $n) {
            return null;
        }
        AuditLog::record('Export time report', 'Time report', $n.' '.($n === 1 ? 'row' : 'rows'));
        $this->dispatch('toast', message: "Exported {$n} ".($n === 1 ? 'row' : 'rows').' to CSV', icon: 'download');
        $d = fn (string $iso) => $iso === '' ? '' : Carbon::parse($iso)->format('d/m/y');

        return Csv::download('time-report', ['Person', 'Position', 'Department', 'Task', 'Project', 'Started', 'Submitted', 'Due', 'On time',
            'Time used (days)', 'Time used (hours)', 'Returned for rework', 'Flagged days'],
            $rows->map(fn ($x) => [$x['who'], explode(' · ', $x['u']->personLine())[0], $x['dept'], $x['name'], $x['project'],
                $d($x['start']), $d($x['done']), $d($x['due']), $x['done'] !== '' ? ($x['done'] <= $x['due'] ? 'Yes' : 'No') : '',
                round($x['used'] / 420, 1), round($x['used'] / 60, 1), $x['rework'], $x['blocked']]));
    }

    public function render()
    {
        return view('livewire.time-report')
            ->layout('layouts.pms', ['crumb' => 'Work', 'current' => 'time'])
            ->title('Time report');
    }

    public function clearFilters(): void
    {
        $this->reset('fProj', 'fDept');
        $this->page = 1;
    }
}
