<?php

namespace App\Livewire;

use App\Models\Campaign;
use App\Models\Project;
use App\Models\TaskDelay;
use App\Models\TaskUpdate;
use Illuminate\Support\Collection;

/**
 * Activity tab (mock js/activity.js), 2026-11-22.
 * Project: the team feed (progress updates, submitted, returned, delays & blockers; search, person, type, "Show more"),
 * the Delays & blockers card, and the History (latest actions, read only) for people who see everything.
 * Campaign: the History only.
 */
class WorkActivity extends WorkCard
{
    public const TYPES = [['all', 'All'], ['upd', 'Progress updates'], ['sub', 'Submitted'], ['ret', 'Returned'], ['delay', 'Delays & blockers']];

    public const ICON = ['upd' => ['trending-up', 'c-sky'], 'sub' => ['send', 'c-violet'], 'ret' => ['rotate-ccw', 'c-red'], 'delay' => ['flag', 'c-orange']];

    public string $kind = 'all';

    public string $who = '';

    public string $q = '';

    public string $act = '';

    public int $shown = 20;

    public bool $histAll = false;

    public function updated($name): void
    {
        if (in_array($name, ['kind', 'who', 'q', 'act'], true)) {
            $this->shown = 20;
        }
    }

    public function setKind(string $k): void
    {
        if (in_array($k, array_column(self::TYPES, 0), true)) {
            $this->kind = $k;
            $this->shown = 20;
        }
    }

    public function clearFilters(): void
    {
        $this->reset('who', 'act', 'q');
    }

    public function seesAll(): bool
    {
        return $this->access->seesAll($this->work);
    }

    /** Delays this person may see (mock: everything, or ones they recorded / are affected by / their task). */
    public function delays(): Collection
    {
        $x = $this->work;
        if (! $x instanceof Project) {
            return collect();
        }
        $me = $this->me->id;

        return TaskDelay::with('task', 'responsible', 'recorder')->where('project_id', $x->id)->latest('happened_on')->get()
            ->filter(fn ($d) => $this->seesAll() || $d->recorded_by === $me || in_array($me, $d->affected_user_ids ?? [], true) || $d->task?->assignee_id === $me)->values();
    }

    /** The team feed (mock activityItems): updates of the tasks this person sees, and delays. */
    public function items(): Collection
    {
        $x = $this->work;
        if (! $x instanceof Project) {
            return collect();
        }
        $taskIds = ($this->seesAll() ? $x->tasks() : $x->tasks()->where('assignee_id', $this->me->id))->pluck('id');
        $out = collect();
        TaskUpdate::with('task.assignee', 'user')->whereIn('task_id', $taskIds)->orderBy('id')->get()->groupBy('task_id')->each(function ($ups) use ($out) {
            $before = 0;
            foreach ($ups as $u) {
                $kind = str_starts_with($u->note, 'Submitted for review') || $u->kind === 'submit' ? 'sub'
                    : (preg_match('/^(Returned for rework|Reopened)/', $u->note) || in_array($u->kind, ['return', 'reopen'], true) ? 'ret' : 'upd');
                $out->push(['kind' => $kind, 'at' => $u->created_at, 'who' => $u->user?->name ?? '—', 'task' => $u->task, 'from' => $before, 'to' => (int) $u->progress,
                    'note' => preg_replace('/^Submitted for review: /', '', (string) $u->note), 'reopen' => str_starts_with((string) $u->note, 'Reopened') || $u->kind === 'reopen']);
                $before = (int) $u->progress;
            }
        });
        foreach ($this->delays() as $d) {
            $out->push(['kind' => 'delay', 'at' => $d->created_at, 'who' => $d->recorder?->name ?? '—', 'delay' => $d, 'note' => (string) $d->note]);
        }

        return $out->sortByDesc(fn ($a) => $a['at']?->timestamp ?? 0)->values();
    }

    public function history(): Collection
    {
        return $this->work->logs()->with('user')->get();
    }

    public function render()
    {
        $all = $this->items();
        $q = mb_strtolower(trim($this->q));
        $list = $all->filter(fn ($a) => ($this->kind === 'all' || $a['kind'] === $this->kind) && ($this->who === '' || $a['who'] === $this->who)
            && ($q === '' || str_contains(mb_strtolower(implode(' ', [$a['who'], $a['task']?->name ?? '', $a['delay']?->task_name ?? '', $a['note']])), $q)))->values();

        return view('livewire.work-activity', ['all' => $all, 'list' => $list, 'people' => $all->pluck('who')->unique()->sort()->values(),
            'campaign' => $this->work instanceof Campaign]);
    }
}
