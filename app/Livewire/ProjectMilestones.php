<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\Notify;
use App\Support\ProjectStages;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use App\Support\WorkPeople;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Project › Milestones tab (mock js/milestones.js), 2026-11-22: List, Timeline (zoom, filters, expand) and Roadmap,
 * Add / Edit milestone, Add task (one copy per person; several people = a shared task). View / Edit task use the task list's popups.
 * Planning opens only when every PM and PIC has confirmed (mock planOk).
 */
class ProjectMilestones extends Component
{
    public const NOT_CONFIRMED = 'Tasks open once one of the Project Managers, PIC or Designers presses Start project.';

    public const NO_ASSIGN = 'Only members of this project can add tasks. Ask the Project Manager or PIC to add you to the team.';

    /** Mock TC: task status → chip class */
    public const TC = ['Done' => 'c-green', 'In progress' => 'c-sky', 'In review' => 'c-violet', 'Not started' => 'c-gray', 'Paused' => 'c-amber', 'Rework' => 'c-red', 'Blocked' => 'c-orange'];

    #[Locked]
    public int $pid;

    #[\Livewire\Attributes\Url(as: 'mv', history: false)]
    public string $view = 'list';

    public string $zoom = 'month';

    public string $filter = 'all';

    public bool $full = false;

    /** Milestones folded (not done) / opened (done) in the list, expanded in the timeline, shared tasks opened. */
    public array $shut = [];

    public array $opened = [];

    public array $tlOpen = [];

    public array $grpOpen = [];

    public ?string $modal = null;

    #[Locked]
    public ?int $mid = null;

    public array $f = [];

    public ?string $err = null;

    public function mount(int $pid): void
    {
        if (! in_array($this->view, ['list', 'timeline', 'roadmap'], true)) {
            $this->view = 'list';
        }
        $this->pid = $pid;
        abort_unless($this->access->projectVisible($this->project), 404);
    }

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department');
    }

    #[Computed]
    public function access(): WorkAccess
    {
        return new WorkAccess($this->me);
    }

    #[Computed]
    public function project(): Project
    {
        // speed (2026-11-24): load every task's time logs at once, and give each task this project
        // instead of loading it again per row (it was 1 query per task → slow with many tasks)
        $p = Project::with(['members.user.employee.department', 'milestones.owner', 'tasks.assignee.employee.department', 'tasks.timeLogs', 'tasks.latestUpdate'])
            ->findOrFail($this->pid);
        $p->tasks->each(fn ($t) => $t->setRelation('project', $p));

        return $p;
    }

    /** Live sync (user 2026-11-25): someone changed something — redraw, but never under an open popup (it redraws when it closes). */
    #[On('live-sync')]
    public function liveSync(): void
    {
        if ($this->modal !== null) {
            $this->skipRender();

            return;
        }
        $this->refresh();
    }

    #[On('work-changed')]
    public function refresh(): void
    {
        unset($this->project);
    }

    /* ===================== who may plan (mock canPlan / planOk / taskTeamOk) ===================== */

    public function canPlan(): bool
    {
        $p = $this->project;
        $lv = $this->me->actionLevel('plan');

        return $lv === 1 || $this->access->isPM($p) || $this->access->isPIC($p) || ($lv === 'dept' && in_array($this->access->myDept(), $p->departments ?? [], true));
    }

    public function planOk(): bool
    {
        $p = $this->project;

        // also while it waits to start: the stages are planned before Start project (user 2026-11-25)
        return $this->canPlan() && $p->isLive() && ! $p->isShelved() && ($p->allConfirmed() || $p->stage === 1);
    }

    public function teamOk(): bool
    {
        $p = $this->project;

        return $this->planOk() || ($this->access->isDesigner($p) && $p->isLive() && ! $p->isShelved() && $p->allConfirmed());
    }

    public function canAddTask(): bool
    {
        return $this->canAssignTask() || $this->canAddOwnTask();
    }

    /** PM / PIC / Designer / managers: tasks come after Start project, inside a milestone, and can go to anyone on the team. */
    public function canAssignTask(): bool
    {
        return $this->teamOk() && $this->project->stage !== 1 && $this->access->canAssign($this->project);
    }

    /** Any other member of the project may add a task for themself (owner 2026-12-16); the PIC reviews it when it is done. */
    public function canAddOwnTask(): bool
    {
        $p = $this->project;

        return ! $this->me->isClient() && $p->isLive() && ! $p->isShelved() && $p->allConfirmed() && $p->stage !== 1
            && ($p->members->contains(fn ($m) => $m->user_id === $this->me->id && $m->confirmation !== 'declined')
                || $p->tasks->contains('assignee_id', $this->me->id));   // the same people the Team card lists under Members (added, or already working here)
    }

    /** True when this person can only add tasks for themself. */
    public function ownTasksOnly(): bool
    {
        return ! $this->canAssignTask() && $this->canAddOwnTask();
    }

    /** "Joe Ho (Project Manager), Gan (PIC, declined)" (mock waitingNames). */
    public function waitingNames(): string
    {
        return $this->project->members->whereIn('role', ['pm', 'pic'])->where('confirmation', '!=', 'accepted')
            ->map(fn ($m) => $m->user?->name.' ('.($m->role === 'pm' ? 'Project Manager' : 'PIC').($m->confirmation === 'declined' ? ', declined' : '').')')->implode(', ');
    }

    /* ===================== data ===================== */

    /** Tasks of a milestone this person may see (mock visMs). */
    public function msTasks(Milestone $m): Collection
    {
        if ($this->project->isShelved()) {   // archived: the tasks are hidden until it is restored (user 2026-11-25)
            return collect();
        }
        $L = $this->project->tasks->where('milestone_id', $m->id);

        return ($this->access->seesAll($this->project) ? $L : $L->where('assignee_id', $this->me->id))->values();
    }

    /** [L, st, late, done, pct] (mock msInfo). */
    public function msInfo(Milestone $m): array
    {
        $L = $this->msTasks($m);
        $st = ProjectStages::milestoneStatus($m, $this->project->tasks, $this->project);

        return ['L' => $L, 'st' => $st, 'late' => $st !== 'done' && $m->due_date->lt(today()),
            'done' => $L->where('status', TaskStatus::Done)->count(), 'pct' => $L->count() ? (int) round($L->avg(fn ($t) => $t->prog())) : 0];
    }

    /** Shared tasks are one row with their people (mock gGroups). @return Collection<int, Collection> */
    public function groups(Collection $L): Collection
    {
        $seen = [];
        $out = collect();
        foreach ($L as $t) {
            if (! $t->group_key) {
                $out->push(collect([$t]));
            } elseif (! isset($seen[$t->group_key])) {
                $seen[$t->group_key] = true;
                $out->push($L->where('group_key', $t->group_key)->values());
            }
        }

        // 🚩 flagged first, then due today / late, Done last, then by due date (user 2026-11-25)
        return $out->sortBy(fn (Collection $g) => [$g->min(fn ($t) => $t->rank()), $g->min(fn ($t) => $t->due_date->toDateString())])->values();
    }

    /** Mock gAgg */
    public function agg(Collection $g): array
    {
        $n = $g->count();
        $sub = $g->filter(fn ($t) => in_array($t->status, [TaskStatus::InReview, TaskStatus::Done], true))->count();
        $done = $g->where('status', TaskStatus::Done)->count();
        $st = match (true) {
            $done === $n => 'Done',
            $g->contains('status', TaskStatus::Blocked) => 'Blocked',
            $g->every(fn ($t) => $t->status === TaskStatus::NotStarted) => 'Not started',
            $sub === $n => 'In review',
            default => 'In progress',
        };

        return ['n' => $n, 'sub' => $sub, 'done' => $done, 'pr' => (int) round($g->avg(fn ($t) => $t->prog())), 'st' => $st];
    }

    /* ===================== list state ===================== */

    public function setView(string $v): void
    {
        if (in_array($v, ['list', 'timeline', 'roadmap'], true)) {
            $this->view = $v;
        }
    }

    public function setZoom(string $z): void
    {
        if (in_array($z, ['week', 'month', 'fit'], true)) {
            $this->zoom = $z;
        }
    }

    public function setFilter(string $v): void
    {
        if (in_array($v, ['all', 'late', 'mine'], true)) {
            $this->filter = $v;
        }
    }

    public function toggle(string $list, int $id): void
    {
        if (in_array($list, ['shut', 'opened', 'tlOpen', 'grpOpen'], true)) {
            $this->{$list} = in_array($id, $this->{$list}, true) ? array_values(array_diff($this->{$list}, [$id])) : [...$this->{$list}, $id];
        }
    }

    public function toggleGroup(string $key): void
    {
        $this->grpOpen = in_array($key, $this->grpOpen, true) ? array_values(array_diff($this->grpOpen, [$key])) : [...$this->grpOpen, $key];
    }

    public function expandAll(bool $on, array $ids = []): void
    {
        $this->tlOpen = $on ? array_values(array_unique([...$this->tlOpen, ...array_map('intval', $ids)])) : [];
    }

    /** Roadmap → open that milestone in the Timeline. */
    public function openInTimeline(int $id): void
    {
        $this->tlOpen = array_values(array_unique([...$this->tlOpen, $id]));
        $this->view = 'timeline';
    }

    /* ===================== Add / Edit milestone ===================== */

    /** The first day a new milestone may be due: the project start, or today when it already started. */
    public function lo(): CarbonInterface
    {
        $p = $this->project;

        return $p->start_date->gt(today()) ? $p->start_date->copy() : today();
    }

    /** Owners: the PMs and PICs (+ the current owner). */
    public function ownerOptions(?int $extra = null): Collection
    {
        $p = $this->project;
        $ids = collect($p->roleIds('pm'))->merge($p->roleIds('pic'))->push($extra)->filter()->unique();

        return User::with('employee.department')->whereIn('id', $ids)->get()->sortBy(fn ($u) => $ids->search($u->id))->values()
            ->map(fn ($u) => [(string) $u->id, $u->name.' · '.(in_array($u->id, $p->roleIds('pic'), true) ? 'PIC' : (in_array($u->id, $p->roleIds('pm'), true) ? 'Project Manager' : WorkPeople::line($u)))]);
    }

    /** Stage choices: the current step or later (+ the milestone's own). */
    public function stageOptions(?int $keep = null): array
    {
        $cur = $this->project->barIndex();

        return collect(Project::BAR)->filter(fn ($b, $i) => $i >= $cur || $i === $keep)->all();
    }

    public function openMilestone(?int $id = null): void
    {
        $p = $this->project;
        if (! $this->planOk()) {
            return;
        }
        $m = $id ? $p->milestones->firstWhere('id', $id) : null;
        if ($id && ! $m) {
            return;
        }
        $this->mid = $m?->id;
        $this->err = null;
        $this->modal = 'ms';
        if ($m) {
            $this->f = ['name' => $m->name, 'due' => $m->due_date->toDateString(), 'owner' => (string) $m->owner_id, 'stg' => (string) ($m->stage_index ?? 0), 'reason' => ''];
        } else {
            $this->f = ['name' => '', 'due' => $this->quickDates()[1][1] ?? $this->lo()->toDateString(), 'owner' => (string) ($p->roleIds('pic')[0] ?? ''), 'stg' => (string) $p->barIndex()];
        }
    }

    /** Quick dates in Add a milestone (mock milestonePopup): [[label, Y-m-d], …] */
    public function quickDates(): array
    {
        $p = $this->project;
        $lo = $this->lo();
        $last = $p->milestones->max('due_date');
        $base = $last && $last->gt($lo) && $last->lt($p->end_date) ? $last->copy() : $lo->copy();
        $cap = fn (CarbonInterface $d) => $d->gt($p->end_date) ? $p->end_date->copy() : $d;
        $from = $base->equalTo($lo) ? ($lo->isToday() ? 'from today' : 'from the start') : 'after the last one';
        $seen = [];
        $out = [];
        foreach ([["In 1 week {$from}", 7], ["In 2 weeks {$from}", 14], ["In 1 month {$from}", 30], ["In 2 months {$from}", 61], ['At the project end', null]] as [$l, $n]) {
            $d = $n === null ? $p->end_date->toDateString() : $cap($base->copy()->addDays($n))->toDateString();
            if (! isset($seen[$d])) {
                $seen[$d] = true;
                $out[] = [$l, $d];
            }
        }

        return $out;
    }

    public function saveMilestone(): void
    {
        $p = $this->project;
        if (! $this->planOk()) {
            $this->closeModal();

            return;
        }
        $m = $this->mid ? $p->milestones->firstWhere('id', $this->mid) : null;
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $due = (string) ($this->f['due'] ?? '');
        $owner = (string) ($this->f['owner'] ?? '');
        $stg = (string) ($this->f['stg'] ?? '');
        $reason = trim((string) ($this->f['reason'] ?? ''));
        $last = $m ? $p->tasks->where('milestone_id', $m->id)->max('due_date') : null;
        $lo = $m ? $p->start_date : $this->lo();
        $this->err = match (true) {
            $name === '' => 'Fill in "Milestone name".',
            mb_strlen($name) > 150 => 'Use at most 150 characters for the milestone name.',
            ! $this->isDate($due) => 'Fill in "Due date".',
            ! $this->ownerOptions($m?->owner_id)->contains(fn ($o) => $o[0] === $owner) => 'Pick the owner from the list.',
            ! array_key_exists((int) $stg, $this->stageOptions($m?->stage_index)) || ! ctype_digit($stg) => ($m && (int) $stg < $p->barIndex()) ? 'That stage is already finished. Choose the current stage or a later one.' : 'Pick a stage.',
            $due > $p->end_date->toDateString() => 'The milestone cannot be after the project end ('.$p->end_date->format('d/m/y').').',
            $due < $lo->toDateString() => $m ? 'The milestone cannot be before the project start ('.$p->start_date->format('d/m/y').').' : 'The milestone cannot be before '.$lo->format('d/m/y').'.',
            $last && $due < $last->toDateString() => 'A task in this milestone is due on '.$last->format('d/m/y').'. Move that task first, or choose a later date.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        if (! $m) {
            Milestone::create(['project_id' => $p->id, 'name' => $name, 'due_date' => $due, 'owner_id' => (int) $owner, 'stage_index' => (int) $stg]);
            WorkLog::record($p, $this->me, 'Milestone added', "{$name} (".date('d/m/y', strtotime($due)).') · stage '.Project::BAR[(int) $stg]);
            $this->done('Milestone added');

            return;
        }
        $ch = array_filter([
            $name !== $m->name ? "name: {$m->name} → {$name}" : null,
            $due !== $m->due_date->toDateString() ? 'due: '.$m->due_date->format('d/m/y').' → '.date('d/m/y', strtotime($due)) : null,
            (int) $owner !== $m->owner_id ? 'owner: '.($m->owner?->name ?? '—').' → '.User::find((int) $owner)?->name : null,
            (int) $stg !== (int) $m->stage_index ? 'stage: '.Project::BAR[$m->stage_index ?? 0].' → '.Project::BAR[(int) $stg] : null,
        ]);
        if (! $ch) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $m->update(['name' => $name, 'due_date' => $due, 'owner_id' => (int) $owner, 'stage_index' => (int) $stg]);
        WorkLog::record($p, $this->me, 'Milestone edited', implode(' · ', $ch), $reason);
        $this->done('Milestone saved');
    }

    /* ===================== Add task (mock taskPopup) ===================== */

    /** PIC of the task (was "Reviewer", user 2026-11-25): only this project's PICs. */
    public function picOptions(): Collection
    {
        return WorkPeople::taskPicOptions($this->project);
    }

    /** PIC → the ids of the people in that PIC's department, for each of this project's PICs. */
    private function picPools(): array
    {
        return $this->picOptions()->mapWithKeys(fn ($o) => [$o['id'] => WorkPeople::picDeptOptions((int) $o['id'])])->all();
    }

    /** Assign to (user 2026-12-09): only the members added to this project, "Name · Senior 1 · 3 open". The PIC of a task follows the assignee's department. */
    public function peopleOptions(): Collection
    {
        $pool = WorkPeople::projectMemberOptions($this->project);
        $open = Task::where('status', '!=', TaskStatus::Done->value)->whereIn('assignee_id', $pool->pluck('id'))
            ->selectRaw('assignee_id, count(*) n')->groupBy('assignee_id')->pluck('n', 'assignee_id');

        return $pool->map(function ($o) use ($open) {
            $o['label'] .= ' · '.($open[$o['id']] ?? 0).' open';

            return $o;
        });
    }

    public function openTask(int $milestoneId): void
    {
        $p = $this->project;
        if ($p->stage === 1 || ! $p->allConfirmed()) {
            $this->dispatch('toast', message: self::NOT_CONFIRMED, icon: 'hourglass');

            return;
        }
        if (! $this->canAddTask()) {
            $this->dispatch('toast', message: self::NO_ASSIGN, icon: 'lock');

            return;
        }
        $m = $p->milestones->firstWhere('id', $milestoneId);
        if (! $m) {
            return;
        }
        $this->mid = $m->id;
        $this->modal = 'task';
        $this->err = null;
        $this->f = ['name' => '', 'desc' => '', 'who' => [], 'due' => $m->due_date->toDateString(), 'pri' => $p->priority ?: 'normal', 'link' => ''];
    }

    public function saveTask(): void
    {
        $p = $this->project;
        $m = $this->mid ? $p->milestones->firstWhere('id', $this->mid) : null;
        if (! $m || ! $this->canAddTask()) {
            $this->closeModal();

            return;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $pools = $this->picPools();
        $valid = $this->peopleOptions()->pluck('id')->all();   // project members only (checked again here)
        $revOf = fn (int $id) => (int) (collect($pools)->search(fn ($l) => $l->contains('id', $id)) ?: ($this->picOptions()->first()['id'] ?? 0));
        $who = $this->ownTasksOnly() ? [$this->me->id] : array_values(array_intersect(array_map('intval', array_unique($this->f['who'] ?? [])), $valid));
        $due = (string) ($this->f['due'] ?? '');
        $pri = (string) ($this->f['pri'] ?? '');
        $desc = trim((string) ($this->f['desc'] ?? ''));
        $link = trim((string) ($this->f['link'] ?? ''));
        $this->err = match (true) {
            mb_strlen($link) > 1000 => 'Use at most 1000 characters for the material.',
            $name === '' => 'Fill in "Task name".',
            mb_strlen($name) > 200 => 'Use at most 200 characters for the task name.',
            mb_strlen($desc) > 2000 => 'Use at most 2000 characters for the description.',
            $this->picOptions()->isEmpty() => 'This project has no PIC yet. Add one in People & roles first.',
            ! $this->isDate($due) => 'Fill in "Due date".',
            ! array_key_exists($pri, WorkList::PRIORITIES) => 'Pick a priority.',
            ! $who => 'Fill in "Assign to".',
            $due > $m->due_date->toDateString() => 'The task cannot be due after its milestone ('.$m->due_date->format('d/m/y').').',
            $due < today()->toDateString() => 'The due date cannot be in the past.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $group = count($who) > 1 ? 'g'.Str::lower(Str::random(12)) : null;
        $tasks = DB::transaction(fn () => collect($who)->map(fn ($id) => Task::create([
            'project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $id, 'reviewer_id' => $revOf($id), 'name' => $name, 'description' => $desc !== '' ? $desc : null, 'ref_link' => $link !== '' ? $link : null,
            'status' => TaskStatus::NotStarted, 'priority' => $pri, 'progress' => 0, 'due_date' => $due, 'created_on' => today(), 'group_key' => $group,
        ])));
        $names = User::whereIn('id', $who)->pluck('name')->implode(', ');
        WorkLog::record($p, $this->me, 'Task added', "{$name} · {$names} · due ".date('d/m/y', strtotime($due)), null, $tasks->count() === 1 ? $tasks->first() : null);
        if ($tasks->count() > 1) {   // each person hears about their own copy
            foreach ($tasks as $t) {
                Notify::send([$t->assignee_id], 'act', $pri === 'urgent' ? 'You were given an URGENT task' : 'You were given a task', "{$name} · {$p->name} · due ".date('d/m/y', strtotime($due)), 'task', $t->id, $this->me);
            }
            foreach ($tasks->groupBy('reviewer_id') as $rid => $ts) {
                Notify::send([(int) $rid], 'info', 'You will review a task', "{$name} ({$names}) · {$p->name}", 'task', $ts->first()->id, $this->me);
            }
            Notify::taskInfo($p, $tasks->first(), 'Task added', [...$who, ...$tasks->pluck('reviewer_id')->unique()->all()], $this->me, $names);   // PMs + Designers (user 2026-11-25)
        }
        $this->done(count($who) > 1 ? 'Task added for '.count($who).' people' : 'Task added');
    }

    public function pickAdd(string $field, string $id): void
    {
        if ($field === 'who' && $id !== '' && ! in_array($id, $this->f['who'] ?? [], true)) {
            $this->f['who'][] = $id;
        }
    }

    public function pickRemove(string $field, string $id): void
    {
        if ($field === 'who') {
            $this->f['who'] = array_values(array_diff($this->f['who'] ?? [], [$id]));
        }
    }

    /* ===================== helpers ===================== */

    public function closeModal(): void
    {
        $this->reset('modal', 'mid', 'f', 'err');
    }

    private function done(string $message): void
    {
        $this->closeModal();
        unset($this->project);
        ProjectStages::sync($this->project);
        unset($this->project);
        $this->dispatch('toast', message: $message, icon: 'check');
        $this->dispatch('work-changed');
    }

    private function isDate(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $x) && checkdate((int) $x[2], (int) $x[3], (int) $x[1]);
    }

    public function render()
    {
        return view('livewire.project-milestones');
    }
}
