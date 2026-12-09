<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Support\Collection;

/**
 * The project stage bar (mock js/project.js stgInfo / msStatus / syncStage / carried).
 * Six steps (Project::BAR); a milestone belongs to one step (stage_index). Stages move by themselves: when every milestone of the
 * current step is done, the project moves to the next step that still has unfinished milestones; empty steps on the way are skipped.
 */
class ProjectStages
{
    /**
     * done = every task Done (and it has tasks) and it is finished · ready = every task Done but not finished yet ·
     * now = something started · next = nothing started (mock msStatus).
     * Finished (user 2026-11-25): its due date has come, or the PM / PIC / Designer pressed "Finish <stage> now"
     * (finished_on), or the project has already moved past its stage. Before that it stays where it is.
     */
    public static function milestoneStatus(Milestone $m, Collection $tasks, ?Project $p = null): string
    {
        $L = $tasks->where('milestone_id', $m->id);
        if ($L->isNotEmpty() && $L->every(fn ($t) => $t->status === TaskStatus::Done)) {
            $past = $p && ($m->stage_index ?? $p->barIndex()) < $p->barIndex();

            return ! $m->due_date->gt(today()) || $m->finished_on || $past ? 'done' : 'ready';
        }

        return $L->contains(fn ($t) => $t->status !== TaskStatus::NotStarted) ? 'now' : 'next';
    }

    /** One step: its milestones, tasks, open / overdue tasks, progress, done and late milestones (mock stgInfo). */
    public static function info(Project $p, int $i): array
    {
        $ms = $p->milestones->filter(fn ($m) => ($m->stage_index ?? $p->barIndex()) === $i)->values();
        $ids = $ms->pluck('id')->all();
        $L = $p->tasks->whereIn('milestone_id', $ids);
        $open = $L->filter(fn ($t) => $t->status !== TaskStatus::Done);

        return [
            'ms' => $ms, 'tasks' => $L, 'open' => $open, 'over' => $open->filter->isOverdue(),
            'pct' => $L->count() ? (int) round($L->avg(fn ($t) => $t->prog())) : 0,
            'done' => $ms->filter(fn ($m) => self::milestoneStatus($m, $p->tasks, $p) === 'done')->count(),
            'late' => $ms->filter(fn ($m) => self::milestoneStatus($m, $p->tasks, $p) !== 'done' && $m->due_date->lt(today()))->count(),
        ];
    }

    /** "60% · 1 of 2 milestones · 1 task overdue" (mock stgLine), or null for a step without milestones. */
    public static function line(Project $p, int $i): ?array
    {
        $x = self::info($p, $i);
        if ($x['ms']->isEmpty()) {
            return null;
        }
        $n = $x['ms']->count();
        $past = $i < $p->barIndex() && $x['open']->isNotEmpty();
        $txt = "{$x['pct']}% · {$x['done']} of {$n} ".($n === 1 ? 'milestone' : 'milestones')
            .($x['late'] ? " · {$x['late']} ".($x['late'] === 1 ? 'milestone' : 'milestones').' overdue' : '')
            .($x['over']->count() ? ' · '.$x['over']->count().' '.($x['over']->count() === 1 ? 'task' : 'tasks').' overdue' : '')
            .($past ? ' · '.$x['open']->count().' carried over' : '');

        return ['txt' => $txt, 'late' => $x['late'] > 0 || $x['over']->isNotEmpty()];
    }

    /**
     * A stage is done when its milestones are. A stage with no milestone is never skipped (user 2026-11-25): the project
     * waits there until a milestone is added and done.
     */
    public static function stepDone(Project $p, int $i): bool
    {
        $ms = self::info($p, $i)['ms'];

        return $ms->isNotEmpty() && $ms->every(fn ($m) => self::milestoneStatus($m, $p->tasks, $p) === 'done');
    }

    /** The current stage has no milestone yet, so the project waits in it. [stage name] or null. */
    public static function emptyCurrentStage(Project $p): ?string
    {
        $p->loadMissing('milestones');
        $i = $p->barIndex();
        if (! $p->isLive() || $p->isShelved() || $p->stage < 4 || $i === 0 || self::info($p, $i)['ms']->isNotEmpty()) {
            return null;
        }

        return Project::BAR[$i];
    }

    /** Every prerequisite is Done (a project with none is fine). */
    public static function prerequisitesDone(Project $p): bool
    {
        $p->loadMissing('prerequisites');

        return $p->prerequisites->every(fn ($r) => $r->status === 'Done');
    }

    /**
     * Prerequisites come before Testing (user 2026-11-25): while Integration is the current stage and everything in it is
     * done, but a prerequisite is still open, the project waits. [stage name, prerequisites left] or null.
     */
    public static function waitingForPrerequisites(Project $p): ?array
    {
        $p->loadMissing('milestones', 'tasks', 'prerequisites');
        if (! $p->isLive() || $p->isShelved() || $p->stage < 3 || $p->barIndex() !== 3 || self::prerequisitesDone($p)) {
            return null;
        }
        $ms = self::info($p, 3)['ms'];
        if ($ms->isEmpty() || $ms->contains(fn ($m) => ! in_array(self::milestoneStatus($m, $p->tasks, $p), ['done', 'ready'], true))) {
            return null;
        }

        return ['stage' => Project::BAR[3], 'left' => $p->prerequisites->where('status', '!=', 'Done')->count()];
    }

    public static function hasLaunchMilestone(Project $p): bool
    {
        return $p->milestones->contains(fn ($m) => (int) ($m->stage_index ?? 0) === count(Project::BAR) - 1);
    }

    public static function allMilestonesDone(Project $p): bool
    {
        // stages 1 to 5 may be empty (skipped by themselves), but the 6th, Launch and close, must have a milestone (user 2026-11-25)
        return self::hasLaunchMilestone($p) && self::prerequisitesDone($p) && $p->milestones->every(fn ($m) => self::milestoneStatus($m, $p->tasks, $p) === 'done');
    }

    /** Unfinished tasks of earlier steps (mock carried). @return array<int, array{0: \App\Models\Task, 1: string}> */
    public static function carried(Project $p): array
    {
        $out = [];
        for ($i = 0; $i < $p->barIndex(); $i++) {
            if (in_array($i, $p->skipped_stages ?? [], true)) {
                continue;
            }
            foreach (self::info($p, $i)['open'] as $t) {
                $out[] = [$t, Project::BAR[$i]];
            }
        }

        return $out;
    }

    /**
     * Finished early (user 2026-11-25): the stage before the current one was done before its milestones were due, and
     * there are later milestones still open. [stage index, days early, the day it finished, later milestones] or null.
     * Shown once per stage; after "Bring forward" (or if the dates were already moved) it is gone.
     */
    public static function early(Project $p): ?array
    {
        $p->loadMissing('milestones', 'tasks');
        $cur = $p->barIndex();
        if (! $p->isLive() || $p->isShelved() || $p->stage < 4 || $cur === 0) {
            return null;
        }
        for ($i = $cur - 1; $i >= 0 && self::info($p, $i)['ms']->isEmpty(); $i--);
        if ($i < 0 || ! self::stepDone($p, $i)) {
            return null;
        }
        $x = self::info($p, $i);
        $due = $x['ms']->max('due_date');
        $done = $x['tasks']->max(fn ($t) => $t->accepted_on ?? $t->done_on);
        if (! $due || ! $done) {
            return null;
        }
        $days = (int) $done->startOfDay()->diffInDays($due->startOfDay(), false);
        $later = $p->milestones->filter(fn ($m) => ($m->stage_index ?? 0) > $i && self::milestoneStatus($m, $p->tasks, $p) !== 'done' && $m->due_date->gt(today()))->values();
        if ($days < 1 || $later->isEmpty()
            || ActivityLog::where('project_id', $p->id)->whereIn('action', ['Brought forward', 'Kept the dates'])->where('detail', 'like', Project::BAR[$i].' %')->exists()) {
            return null;
        }

        return ['i' => $i, 'days' => $days, 'done' => $done, 'later' => $later];
    }

    /**
     * "Bring forward" (PM / PIC / Designer decide): every later milestone that is still open, and its unfinished tasks,
     * move $days earlier — never before today, and a task never after its milestone. Everyone whose date moved is told.
     * Returns [milestones moved, tasks moved].
     */
    public static function bringForward(Project $p, \App\Models\User $by): array
    {
        $e = self::early($p);
        if (! $e) {
            return [0, 0];
        }
        $days = $e['days'];
        $today = today();
        $movedM = 0;
        $movedT = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($p, $e, $days, $today, &$movedM, &$movedT) {
            foreach ($e['later'] as $m) {
                $newM = $m->due_date->subDays($days);
                $newM = $newM->lt($today) ? $today : $newM;
                if (! $newM->equalTo($m->due_date)) {
                    $m->update(['due_date' => $newM]);
                    $movedM++;
                }
                foreach ($p->tasks->where('milestone_id', $m->id)->filter(fn ($t) => $t->status !== TaskStatus::Done) as $t) {
                    $newT = $t->due_date->subDays($days);
                    $newT = $newT->lt($today) ? $today : ($newT->gt($newM) ? $newM : $newT);
                    if (! $newT->equalTo($t->due_date)) {
                        $movedT[] = [$t, $t->due_date];
                        $t->update(['due_date' => $newT]);
                    }
                }
            }
        });
        $name = Project::BAR[$e['i']];
        ActivityLog::create(['project_id' => $p->id, 'user_id' => $by->id, 'action' => 'Brought forward',
            'detail' => "{$name} finished {$days} ".($days === 1 ? 'day' : 'days').' early · '.$movedM.' '.($movedM === 1 ? 'milestone' : 'milestones').' and '.count($movedT).' '.(count($movedT) === 1 ? 'task' : 'tasks').' moved '.$days.' '.($days === 1 ? 'day' : 'days').' earlier']);
        AuditLog::record('Dates brought forward', 'Project: '.$p->name, "{$name} finished {$days} days early");
        // everyone whose date moved hears about it, with the new date (user 2026-11-25: always remind them)
        foreach ($movedT as [$t, $was]) {
            Notify::send([$t->assignee_id], 'warn', 'Earlier due date: '.$t->name, 'Now due '.$t->due_date->format('d/m/y').' (was '.$was->format('d/m/y').') · '.$p->name, 'task', $t->id, $by);
        }
        Notify::send($p->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id')->all(), 'info', 'Dates brought forward: '.$p->name,
            "{$name} finished {$days} days early · later milestones and tasks are {$days} days earlier", 'project', $p->id, $by);

        return [$movedM, count($movedT)];
    }

    /** "Keep the dates": the banner goes away for this stage, nothing moves. */
    public static function keepDates(Project $p, \App\Models\User $by): void
    {
        if ($e = self::early($p)) {
            ActivityLog::create(['project_id' => $p->id, 'user_id' => $by->id, 'action' => 'Kept the dates',
                'detail' => Project::BAR[$e['i']].' finished '.$e['days'].' days early · the later dates stay as they are']);
        }
    }

    /**
     * Every task of the current stage is done but its milestones are not due yet (user 2026-11-25): the stage waits for
     * its due date, or for the PM / PIC / Designer to press "Finish <stage> now". [i, due, days before it, milestones] or null.
     */
    public static function ready(Project $p): ?array
    {
        $p->loadMissing('milestones', 'tasks');
        if (! $p->isLive() || $p->isShelved() || $p->stage < 3 || $p->milestones->isEmpty() || ! self::hasFinishColumn()) {
            return null;
        }
        $i = $p->barIndex();
        if ($i === 3 && ! self::prerequisitesDone($p)) {
            return null;
        }
        $ms = self::info($p, $i)['ms'];
        $st = $ms->map(fn ($m) => self::milestoneStatus($m, $p->tasks, $p));
        if ($ms->isEmpty() || ! $st->contains('ready') || $st->contains(fn ($s) => ! in_array($s, ['done', 'ready'], true))) {
            return null;
        }
        $due = $ms->max('due_date');

        return ['i' => $i, 'due' => $due, 'days' => (int) today()->diffInDays($due, false), 'ms' => $ms];
    }

    /** "Finish <stage> now": its milestones count as finished today and the project moves on. Returns the new stage name. */
    public static function finishEarly(Project $p, \App\Models\User $by): ?string
    {
        $r = self::ready($p);
        if (! $r) {
            return null;
        }
        Milestone::whereIn('id', $r['ms']->pluck('id'))->whereNull('finished_on')->update(['finished_on' => today()]);
        $p->load('milestones', 'tasks');
        self::sync($p);
        $from = Project::BAR[$r['i']];
        $to = Project::BAR[$p->barIndex()];
        $d = $r['days'];
        WorkLog::record($p, $by, 'Stage finished early', "{$from} → {$to} · {$d} ".($d === 1 ? 'day' : 'days').' before the due date ('.$r['due']->format('d/m/y').')');

        return $to;
    }

    /** Is the milestones.finished_on column there yet? (until its migration has run there is no "Finish now") */
    private static function hasFinishColumn(): bool
    {
        static $has = null;

        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('milestones', 'finished_on');
    }

    /** Move the project on when the current step is finished (mock syncStage). Returns true when it moved. */
    public static function sync(Project $p): bool
    {
        $p->loadMissing('milestones', 'tasks');
        if (! $p->isLive() || $p->isShelved() || $p->stage < 3 || $p->milestones->isEmpty()) {
            return false;
        }
        $cur = $p->barIndex();
        $next = $cur;
        $cap = self::prerequisitesDone($p) ? 5 : 3;   // no Testing before every prerequisite is Done (user 2026-11-25)
        while ($next < $cap && self::stepDone($p, $next)) {
            $next++;
        }
        if ($next === $cur) {
            return false;
        }
        $empty = [];
        for ($i = $cur + 1; $i < $next; $i++) {
            if (self::info($p, $i)['ms']->isEmpty()) {
                $empty[] = $i;
            }
        }
        $p->update(['stage' => 4, 'dev_stage' => $next - 1, 'skipped_stages' => array_values(array_unique([...($p->skipped_stages ?? []), ...$empty])),
            'live_on' => $next === 5 && ! $p->live_on ? today() : $p->live_on]);
        $detail = Project::BAR[$cur].' → '.Project::BAR[$next].' · every milestone in '.Project::BAR[$cur].' is done'
            .($empty ? ' · no milestones in '.implode(', ', array_map(fn ($i) => Project::BAR[$i], $empty)) : '');
        ActivityLog::create(['project_id' => $p->id, 'user_id' => null, 'action' => 'Stage moved', 'detail' => $detail]);
        AuditLog::record('Stage moved', 'Project: '.$p->name, Project::BAR[$cur].' → '.Project::BAR[$next].' (automatic)');

        return true;
    }
}
