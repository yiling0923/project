<?php

namespace App\Livewire\Concerns;

use App\Enums\TaskStatus;
use App\Livewire\WorkList;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\WorkRequirement;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use App\Support\WorkPeople;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * The project / campaign popups shared by the Work list and the project / campaign pages (mock confirmPopup, editWorkPopup,
 * holdPopup, restartWork, featPopup, undoFeat, cancelPopup, restoreWork, deletePopup, teamPopup).
 * The component provides: find(string $key): ?Model, selectedKeys(): array, clearSelection(), afterChange(), $this->me, $this->access.
 * Keys: "p12" = project 12, "c3" = campaign 3.
 */
trait WorkPopups
{
    /** Open popup: new | team | confirm | edit | hold | restart | feat | undo | archive | restore | delete */
    public ?string $modal = null;

    #[Locked]
    public array $keys = [];

    public array $f = [];

    public ?string $err = null;

    abstract protected function find(string $key): ?Model;

    protected function selectedKeys(): array
    {
        return [];
    }

    public function clearSelection(): void {}

    protected function afterChange(): void {}

    public static function keyOf(Model $x): string
    {
        return ($x instanceof Campaign ? 'c' : 'p').$x->id;
    }

    /** @return array{0: Collection, 1: int} */
    private function pick(array $keys, callable $ok): array
    {
        $xs = collect($keys)->map(fn ($k) => $this->find($k))->filter();
        $good = $xs->filter(fn ($x) => $this->access->canStatus($x) && $ok($x))->values();

        return [$good, $xs->count() - $good->count()];
    }

    private function nameList(Collection $xs): string
    {
        return $xs->count() === 1 ? $xs->first()->name : $xs->count().' items';
    }

    private function skipped(int $n): string
    {
        return $n ? " · {$n} skipped (no permission or not possible)" : '';
    }

    public function word(Model $x): string
    {
        return $x instanceof Campaign ? 'campaign' : 'project';
    }

    /* ===================== open ===================== */

    public function openTeam(string $key): void
    {
        if ($this->find($key)) {
            $this->openPopup('team', [$key]);
        }
    }

    public function openConfirm(string $key): void
    {
        $x = $this->find($key);
        if ($x instanceof Project && $x->pendingFor($this->me)) {
            if ($this->prerequisitesBlock($x)) {
                return;
            }
            $this->openPopup('confirm', [$key]);
        }
    }

    /**
     * Start project waits for the Prerequisites (user 2026-11-25): while one is not Done, say which, and remind its owner to
     * finish it and mark it ready. True when it is blocked.
     */
    private function prerequisitesBlock(Project $p): bool
    {
        $open = $p->prerequisites()->where('status', '!=', 'Done')->get();
        if ($open->isEmpty()) {
            return false;
        }
        \App\Support\Notify::prerequisiteReminder($p, $this->me);
        $last = $open->max('due_date');
        $this->dispatch('toast', message: $open->count().' '.($open->count() === 1 ? 'prerequisite is' : 'prerequisites are').' not Done'.($last ? ' (the last is due '.$last->format('d/m/y').')' : '').'. The project can start once they are all Done; the owners were reminded.', icon: 'list-checks');

        return true;
    }

    public function openEdit(string $key): void
    {
        $x = $this->find($key);
        if (! $x || ! $this->access->canEdit($x) || $x->isClosed()) {
            return;
        }
        $ids = fn ($role) => array_map('strval', $x->roleIds($role));
        $this->openPopup('edit', [$key], ['pms' => $ids('pm'), 'pics' => $ids('pic'), 'designers' => $ids('designer'),
            'start' => $x->start_date->toDateString(), 'end' => $x->end_date->toDateString(), 'pri' => $x->priority ?: 'normal', 'desc' => (string) $x->description, 'reason' => '']);
    }

    /** One item (key) or the selection (bulk). */
    public function openStatus(string $action, ?string $key = null): void
    {
        $keys = $key ? [$key] : $this->selectedKeys();
        [$xs, $skip] = match ($action) {
            'hold' => $this->pick($keys, fn ($x) => $x->status === 'active' && ! $x->is_archived),
            'restart' => $this->pick($keys, fn ($x) => $x->status === 'paused' && ! $x->isShelved()),
            'feat' => $this->pick($keys, fn ($x) => ! $x instanceof \App\Models\Campaign && ! $x->isClosed() && ! $x->features_done_on && ! $x->is_archived),
            'undo' => $this->pick($keys, fn ($x) => (bool) $x->features_done_on && ! $x->isClosed()),
            'archive' => $this->pick($keys, fn ($x) => ! $x->isShelved()),
            'restore' => $this->pick($keys, fn ($x) => $x->isShelved()),
            default => [collect(), 0],
        };
        if ($xs->isEmpty()) {
            $this->dispatch('toast', message: match ($action) {
                'hold' => 'Nothing to put on hold', 'feat' => 'Nothing to mark', 'archive' => 'Nothing to archive', 'restore' => 'Nothing to restore', default => 'Nothing to change',
            }.$this->skipped($skip), icon: 'info');

            return;
        }
        $keys = $xs->map(fn ($x) => self::keyOf($x))->all();
        if ($action === 'restore' && ! $key) {   // bulk Restore happens at once (mock restoreMany)
            $this->keys = $keys;
            $this->restore($skip);

            return;
        }
        $this->openPopup($action, $keys, ['cat' => '', 'note' => '', 'until' => '', 'skip' => $skip, 'dates' => []]);
    }

    public function openDelete(?string $key = null): void
    {
        $keys = $key ? [$key] : $this->selectedKeys();
        $xs = collect($keys)->map(fn ($k) => $this->find($k))->filter(fn ($x) => $x && $x->isShelved() && $this->access->canDelete($x));
        if ($xs->isEmpty()) {
            $this->dispatch('toast', message: 'Nothing to delete. Only archived items can be deleted, by the CEO, the GM or the department Head.', icon: 'info');

            return;
        }
        $this->openPopup('delete', $xs->map(fn ($x) => self::keyOf($x))->values()->all(), ['reason' => '', 'confirm' => '', 'skip' => count($keys) - $xs->count()]);
    }

    /* ===================== save ===================== */

    /**
     * Start project (user 2026-11-25): one of its PM / PIC / Designer presses it and the project goes to Planning at once.
     * Everyone still waiting counts as confirmed; the rest of the team is told who started it.
     */
    public function confirm(bool $accept = true): void
    {
        $p = $this->find($this->keys[0] ?? '');
        $role = $p instanceof Project ? $p->pendingFor($this->me) : null;
        if ($role && $this->prerequisitesBlock($p)) {
            $this->closeModal();

            return;
        }
        if (! $role) {
            $this->closeModal();

            return;
        }
        $label = ['pm' => 'Project Manager', 'pic' => 'PIC', 'designer' => 'Designer'][$role];
        DB::transaction(function () use ($p, $label) {
            ProjectMember::where('project_id', $p->id)->whereIn('role', ['pm', 'pic'])->where('confirmation', '!=', 'accepted')->update(['confirmation' => 'accepted']);
            $p->update(['stage' => 3]);
            $p->load('members');
            WorkLog::record($p, $this->me, 'Started', 'by '.$this->me->name.' ('.$label.') · Waiting to start → Planning');
        });
        $this->popupDone('Project started');
    }

    public function saveEdit(): void
    {
        $x = $this->find($this->keys[0] ?? '');
        if (! $x || ! $this->access->canEdit($x) || $x->isClosed()) {
            $this->closeModal();

            return;
        }
        $camp = $x instanceof Campaign;
        $ints = fn ($k) => array_values(array_unique(array_map('intval', (array) ($this->f[$k] ?? []))));
        [$pms, $pics, $des] = [$ints('pms'), $ints('pics'), $ints('designers')];
        $start = (string) ($this->f['start'] ?? '');
        $end = (string) ($this->f['end'] ?? '');
        $pri = (string) ($this->f['pri'] ?? '');
        $reason = trim((string) ($this->f['reason'] ?? ''));
        $valid = WorkPeople::everyone()->pluck('id')->all();
        $this->err = match (true) {
            ! $pms => 'Fill in "Project Managers".',
            ! $pics => 'Fill in "PIC (person in charge)".',
            (bool) array_diff([...$pms, ...$pics, ...$des], $valid) => 'Pick people from the lists.',
            ! $this->isDate($start) || ! $this->isDate($end) => 'Fill in "Start" and "End".',
            ! array_key_exists($pri, WorkList::PRIORITIES) => 'Pick a priority.',
            $end < $start => 'The end date cannot be before the start date.',
            ! $camp && $x->tasks()->where('status', '!=', TaskStatus::Done->value)->whereDate('due_date', '>', $end)->exists() => 'A task is due after the new end date. Move that task first.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $names = fn (array $ids) => User::whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ');
        $same = fn (array $a, array $b) => ! array_diff($a, $b) && ! array_diff($b, $a);
        $old = ['pm' => $x->roleIds('pm'), 'pic' => $x->roleIds('pic'), 'designer' => $x->roleIds('designer')];
        $ch = [];
        if (! $same($old['pm'], $pms)) {
            $ch[] = 'PM: '.$names($old['pm']).' → '.$names($pms);
        }
        if (! $same($old['pic'], $pics)) {
            $ch[] = 'PIC: '.$names($old['pic']).' → '.$names($pics);
        }
        if (! $same($old['designer'], $des)) {
            $ch[] = 'Designers: '.($names($old['designer']) ?: 'none').' → '.($names($des) ?: 'none');
        }
        if ($start !== $x->start_date->toDateString() || $end !== $x->end_date->toDateString()) {
            $ch[] = 'dates: '.$x->start_date->format('d/m/y').' → '.$x->end_date->format('d/m/y').' became '.date('d/m/y', strtotime($start)).' → '.date('d/m/y', strtotime($end));
        }
        if ($pri !== ($x->priority ?: 'normal')) {
            $ch[] = 'priority: '.($x->priority ?: 'normal').' → '.$pri;
        }
        $desc = trim((string) ($this->f['desc'] ?? ''));
        if ($desc !== trim((string) $x->description)) {
            $ch[] = 'description changed';
        }
        if (! $ch) {
            $this->err = 'Nothing was changed.';

            return;
        }
        DB::transaction(function () use ($x, $pms, $pics, $des, $old, $start, $end, $pri, $desc) {
            $this->applyRoles($x, ['pm' => $pms, 'pic' => $pics, 'designer' => $des], $old);
            $x->update(['start_date' => $start, 'end_date' => $end, 'priority' => $pri, 'description' => $desc ?: null]);
        });
        WorkLog::record($x->fresh('members'), $this->me, 'Edited', implode(' · ', $ch), $reason);
        $this->popupDone(($camp ? 'Campaign' : 'Project').' saved');
    }

    /**
     * Save roles (mock syncConfirm + the stage rules): projects ask new PMs / PICs to confirm (yourself = confirmed),
     * add the PICs' departments, and go back to "Waiting for confirmation" before development when new people must confirm.
     *
     * @param  array<string, int[]>  $roles
     * @param  array<string, int[]>  $old
     */
    public function applyRoles(Model $x, array $roles, array $old): void
    {
        $project = $x instanceof Project;
        $x->loadMissing('members');
        foreach ($roles as $role => $ids) {
            $have = $x->members->where('role', $role);
            $have->whereNotIn('user_id', $ids)->each->delete();
            foreach (array_diff($ids, $have->pluck('user_id')->all()) as $id) {
                $x->members()->create(['user_id' => $id, 'role' => $role] + ($project && in_array($role, ['pm', 'pic'], true)
                    ? ['confirmation' => $id === $this->me->id || $x->stage !== 1 ? 'accepted' : 'pending'] : []));
            }
        }
        if (! $project) {
            return;
        }
        $x->load('members');
        $newPeople = array_diff([...array_diff($roles['pm'], $old['pm']), ...array_diff($roles['pic'], $old['pic'])], [$this->me->id]);
        $depts = collect($x->departments ?? [])->merge(User::with('employee.department')->whereIn('id', $roles['pic'])->get()->map(fn ($u) => $u->employee?->department?->name))
            ->filter()->unique()->values()->all();
        $upd = ['departments' => $depts];
        if ($x->stage === 1 && $x->allConfirmed()) {
            $upd['stage'] = 3;
        }
        $x->update($upd);
    }

    public function hold(): void
    {
        $xs = $this->modalItems(fn ($x) => $x->status === 'active' && ! $x->is_archived);
        $cat = (string) ($this->f['cat'] ?? '');
        $note = trim((string) ($this->f['note'] ?? ''));
        $until = (string) ($this->f['until'] ?? '');
        $this->err = match (true) {
            ! in_array($cat, WorkList::HOLD_REASONS, true) => 'Fill in "Why is it being paused?".',
            $note === '' => 'Fill in "Details".',
            $until !== '' && (! $this->isDate($until) || $until < today()->toDateString()) => 'The restart date cannot be in the past.',
            default => null,
        };
        if ($this->err || $xs->isEmpty()) {
            return;
        }
        foreach ($xs as $x) {
            $x->update(['status' => 'paused', 'hold_since' => today(), 'hold_category' => $cat, 'hold_note' => $note, 'hold_until' => $until ?: null]);
            WorkLog::record($x, $this->me, 'Put on hold', $cat.($until ? ' · expected back '.date('d/m/y', strtotime($until)) : ''), $note);
        }
        $this->clearSelection();
        $this->popupDone($this->nameList($xs).' put on hold'.$this->skipped((int) ($this->f['skip'] ?? 0)));
    }

    public function restart(): void
    {
        $x = $this->modalItems(fn ($x) => $x->status === 'paused' && ! $x->isShelved())->first();
        if (! $x) {
            $this->closeModal();

            return;
        }
        $since = $x->hold_since?->format('d/m/y');
        $x->update(['status' => 'active', 'hold_since' => null, 'hold_category' => null, 'hold_note' => null, 'hold_until' => null]);
        WorkLog::record($x, $this->me, 'Restarted', "was on hold since {$since}");
        $this->popupDone("{$x->name} restarted");
    }

    public function finishFeatures(): void
    {
        $xs = $this->modalItems(fn ($x) => ! $x instanceof \App\Models\Campaign && ! $x->isClosed() && ! $x->features_done_on && ! $x->is_archived);
        $note = trim((string) ($this->f['note'] ?? ''));
        foreach ($xs as $x) {
            $x->update(['features_done_by' => $this->me->id, 'features_done_on' => today(), 'features_done_note' => $note ?: null]);
            WorkLog::record($x, $this->me, 'Features finished', 'stage unchanged', $note);
        }
        $this->clearSelection();
        $xs->isEmpty() ? $this->closeModal() : $this->popupDone('Features finished: '.$this->nameList($xs).$this->skipped((int) ($this->f['skip'] ?? 0)));
    }

    public function undoFeatures(): void
    {
        $x = $this->modalItems(fn ($x) => (bool) $x->features_done_on && ! $x->isClosed())->first();
        if (! $x) {
            $this->closeModal();

            return;
        }
        $x->update(['features_done_by' => null, 'features_done_on' => null, 'features_done_note' => null]);
        WorkLog::record($x, $this->me, 'Features finished removed');
        $this->popupDone('Mark removed');
    }

    public function archive(): void
    {
        $xs = $this->modalItems(fn ($x) => ! $x->isShelved());
        $cat = (string) ($this->f['cat'] ?? '');
        $note = trim((string) ($this->f['note'] ?? ''));
        $this->err = ! in_array($cat, WorkList::ARCHIVE_REASONS, true) ? 'Fill in "Why is it being archived?".' : ($note === '' ? 'Fill in "Details".' : null);
        if ($this->err || $xs->isEmpty()) {
            return;
        }
        foreach ($xs as $x) {
            $x->update(['prev_status' => $x->status, 'status' => 'cancelled', 'is_archived' => true, 'archived_on' => today(), 'archive_category' => $cat, 'archive_note' => $note]);
            WorkLog::record($x, $this->me, 'Archived', $cat, $note);
        }
        $this->clearSelection();
        $this->popupDone($this->nameList($xs).' archived'.$this->skipped((int) ($this->f['skip'] ?? 0)));
    }

    /**
     * Restore from the Archive (user 2026-11-25). Dates that passed while it sat in the Archive must be set again first:
     * the popup lists each one (the project / campaign end date, milestones, tasks, brand-task go-lives that are still open).
     * Restoring several at once skips the ones that need new dates; open each of those to set them.
     */
    public function restore(int $skip = 0): void
    {
        $xs = $this->modalItems(fn ($x) => $x->isShelved());
        $restored = collect();
        foreach ($xs as $x) {
            $stale = $this->staleDates($x);
            if ($stale) {
                $err = $xs->count() === 1 ? $this->newDatesError($x, $stale) : 'many';
                if ($err) {
                    if ($xs->count() === 1) {
                        $this->err = $err;

                        return;
                    }
                    $skip++;

                    continue;
                }
                $this->saveNewDates($x, $stale);
            }
            $x->update(['status' => $x->prev_status === 'paused' ? 'paused' : 'active', 'is_archived' => false, 'prev_status' => null,
                'archived_on' => null, 'archive_category' => null, 'archive_note' => null]);
            WorkLog::record($x, $this->me, 'Restored from the Archive');
            $restored->push($x);
        }
        $this->clearSelection();
        if ($restored->isEmpty()) {
            if ($skip) {
                $this->dispatch('toast', message: 'Open each one to set new dates before it is restored.', icon: 'info');
            }
            $this->closeModal();

            return;
        }
        $this->popupDone($this->nameList($restored).' restored'.$this->skipped(max(0, $skip)));
    }

    /**
     * The dates that passed while it was archived and still matter: [[key, label, sub, old (Y-m-d)], …].
     * Project: end date, open milestones, open tasks. Campaign: end date, brand tasks not Live yet (go-live).
     */
    public function staleDates(Model $x): array
    {
        $today = today();
        $out = [];
        if ($x->end_date && $x->end_date->lt($today)) {
            $out[] = ['key' => 'end', 'label' => ($x instanceof Campaign ? 'Campaign' : 'Project').' end date', 'sub' => $x->name, 'old' => $x->end_date->toDateString()];
        }
        if ($x instanceof Project) {
            $x->loadMissing('milestones', 'tasks');
            foreach ($x->milestones->sortBy('due_date') as $m) {
                if ($m->due_date->lt($today) && \App\Support\ProjectStages::milestoneStatus($m, $x->tasks, $x) !== 'done') {
                    $out[] = ['key' => 'ms-'.$m->id, 'label' => 'Milestone: '.$m->name, 'sub' => 'Due date', 'old' => $m->due_date->toDateString()];
                }
            }
            foreach ($x->tasks->sortBy('due_date') as $t) {
                if ($t->status !== TaskStatus::Done && $t->due_date->lt($today)) {
                    $out[] = ['key' => 'task-'.$t->id, 'label' => 'Task: '.$t->name, 'sub' => ($t->assignee?->name ?? '–').' · due date', 'old' => $t->due_date->toDateString()];
                }
            }
        } elseif ($x instanceof Campaign) {
            foreach ($x->rollouts()->with('brand')->get() as $r) {
                if ($r->stage !== 'Live' && $r->publish_at && $r->publish_at->lt(now())) {
                    $out[] = ['key' => 'roll-'.$r->id, 'label' => 'Brand task: '.$r->title.' · '.$r->brand->label(), 'sub' => 'Go-live date', 'old' => $r->publish_at->toDateString()];
                }
            }
        }

        return $out;
    }

    /** null = fine; else the message. Every listed date: a real date, not in the past, and in order (task ≤ milestone ≤ end). */
    private function newDatesError(Model $x, array $stale): ?string
    {
        $in = (array) ($this->f['dates'] ?? []);
        $today = today()->toDateString();
        foreach ($stale as $r) {
            $v = (string) ($in[$r['key']] ?? '');
            if (! $this->isDate($v)) {
                return 'Set a new date for every item in the list.';
            }
            if ($v < $today) {
                return 'A new date cannot be in the past.';
            }
        }
        $changed = array_column($stale, 'key');
        $final = fn (string $key, string $old) => in_array($key, $changed, true) ? (string) $in[$key] : $old;
        $fmt = fn (string $d) => date('d/m/y', strtotime($d));
        $end = $final('end', $x->end_date->toDateString());
        if ($x instanceof Project) {
            $msDue = [];
            foreach ($x->milestones as $m) {
                $msDue[$m->id] = $final('ms-'.$m->id, $m->due_date->toDateString());
                if ((in_array('ms-'.$m->id, $changed, true) || in_array('end', $changed, true)) && $msDue[$m->id] > $end) {
                    return "Milestone \"{$m->name}\" is due after the project end date ({$fmt($end)}). Choose an earlier date, or a later project end date.";
                }
            }
            foreach ($x->tasks->where('status', '!=', TaskStatus::Done) as $t) {
                $d = $final('task-'.$t->id, $t->due_date->toDateString());
                if ((in_array('task-'.$t->id, $changed, true) || in_array('ms-'.$t->milestone_id, $changed, true)) && $d > ($msDue[$t->milestone_id] ?? $d)) {
                    return "Task \"{$t->name}\" is due after its milestone ({$fmt($msDue[$t->milestone_id])}). Choose an earlier date, or a later milestone date.";
                }
            }
        } elseif ($x instanceof Campaign) {
            foreach ($stale as $r) {
                if (str_starts_with($r['key'], 'roll-') && (string) $in[$r['key']] > $end) {
                    return "A go-live is after the campaign end date ({$fmt($end)}). Choose an earlier date, or a later campaign end date.";
                }
            }
        }

        return null;
    }

    private function saveNewDates(Model $x, array $stale): void
    {
        $in = (array) ($this->f['dates'] ?? []);
        foreach ($stale as $r) {
            $new = (string) $in[$r['key']];
            if ($r['key'] === 'end') {
                $x->update(['end_date' => $new]);
            } elseif (str_starts_with($r['key'], 'ms-')) {
                \App\Models\Milestone::whereKey((int) substr($r['key'], 3))->update(['due_date' => $new]);
            } elseif (str_starts_with($r['key'], 'task-')) {
                $t = \App\Models\Task::find((int) substr($r['key'], 5));
                if ($t) {
                    $t->update(['due_date' => $new]);
                    \App\Support\Notify::send($t->assignee_id, 'warn', 'Due date changed: '.$t->name,
                        'Now due '.date('d/m/y', strtotime($new)).' (was '.date('d/m/y', strtotime($r['old'])).') · '.$x->name.' was restored from the Archive', 'task', $t->id, $this->me);
                }
            } elseif (str_starts_with($r['key'], 'roll-')) {
                $ro = \App\Models\Rollout::find((int) substr($r['key'], 5));
                if ($ro) {
                    $ro->update(['publish_at' => $new.' '.$ro->publish_at->format('H:i:s')]);
                    \App\Support\RolloutRules::log($ro, $this->me, 'Go-live set again after the Archive: '.date('d/m/y', strtotime($new)));
                }
            }
        }
        WorkLog::record($x, $this->me, 'Dates set again', count($stale).' '.(count($stale) === 1 ? 'date' : 'dates').' that had passed in the Archive');
    }
    /** Delete permanently (only from the Archive). Removes it with its milestones, tasks and files; the Audit log keeps a record. */
    public function delete()
    {
        $xs = collect($this->keys)->map(fn ($k) => $this->find($k))->filter(fn ($x) => $x && $x->isShelved() && $this->access->canDelete($x))->values();
        if ($xs->isEmpty()) {
            $this->closeModal();

            return null;
        }
        $word = $xs->count() === 1 ? $xs->first()->name : 'DELETE';
        $reason = trim((string) ($this->f['reason'] ?? ''));
        $this->err = $reason === '' ? 'Fill in "Reason".' : ((string) ($this->f['confirm'] ?? '') !== $word ? "Type \"{$word}\" exactly to confirm." : null);
        if ($this->err) {
            return null;
        }
        foreach ($xs as $x) {
            $col = $x instanceof Campaign ? 'campaign_id' : 'project_id';
            $files = WorkRequirement::where($col, $x->id)->whereNotNull('file_path')->pluck('file_path')
                ->merge(DB::table('prerequisite_files')->join('prerequisites', 'prerequisites.id', '=', 'prerequisite_files.prerequisite_id')
                    ->where('prerequisites.'.$col, $x->id)->whereNotNull('prerequisite_files.file_path')->pluck('prerequisite_files.file_path'));
            DB::transaction(fn () => $x->delete());
            $files->each(fn ($p) => Storage::disk('local')->delete($p));
            AuditLog::record('Deleted permanently', ($x instanceof Campaign ? 'Campaign' : 'Project').': '.$x->name, $reason);
        }
        $this->clearSelection();

        return $this->afterDelete($this->nameList($xs).' deleted');
    }

    /** The list stays; a project / campaign page goes back to the list. */
    protected function afterDelete(string $message)
    {
        $this->popupDone($message, 'trash-2');

        return null;
    }

    /* ===================== helpers ===================== */

    private function modalItems(callable $ok): Collection
    {
        return collect($this->keys)->map(fn ($k) => $this->find($k))->filter(fn ($x) => $x && $this->access->canStatus($x) && $ok($x))->values();
    }

    #[Computed]
    public function modalXs(): Collection
    {
        return collect($this->keys)->map(fn ($k) => $this->find($k))->filter()->values();
    }

    protected function openPopup(string $modal, array $keys, array $f = []): void
    {
        $this->modal = $modal;
        $this->keys = $keys;
        $this->f = $f;
        $this->err = null;
        unset($this->modalXs);
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'keys', 'f', 'err');
    }

    protected function popupDone(string $message, string $icon = 'check'): void
    {
        $this->closeModal();
        $this->afterChange();
        $this->dispatch('toast', message: $message, icon: $icon);
        $this->dispatch('work-changed');
    }

    protected function isDate(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public function pickerOptions(string $field): Collection
    {
        return match ($field) {
            'pms' => WorkPeople::pmOptions(array_map('intval', (array) ($this->f['pms'] ?? []))),
            'pics' => WorkPeople::picOptions(),
            default => WorkPeople::designerOptions(),
        };
    }

    public function pickAdd(string $field, string $id): void
    {
        if ($field === 'rf.who' && property_exists($this, 'rf')) {   // the form inside the brand task drawer
            if ($id !== '' && ! in_array($id, $this->rf['who'] ?? [], true)) {
                $this->rf['who'][] = $id;
            }

            return;
        }
        if (in_array($field, ['pms', 'pics', 'designers', 'members', 'who', 'brands'], true) && $id !== '' && ! in_array($id, $this->f[$field] ?? [], true)) {
            $this->f[$field][] = $id;
        }
    }

    public function pickRemove(string $field, string $id): void
    {
        if ($field === 'rf.who' && property_exists($this, 'rf')) {
            $this->rf['who'] = array_values(array_diff($this->rf['who'] ?? [], [$id]));

            return;
        }
        if (in_array($field, ['pms', 'pics', 'designers', 'members', 'who', 'brands'], true)) {
            $this->f[$field] = array_values(array_diff($this->f[$field] ?? [], [$id]));
        }
    }

    /** For the access property type hint in components. */
    protected function workAccess(): WorkAccess
    {
        return $this->access;
    }
}
