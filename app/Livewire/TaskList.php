<?php

namespace App\Livewire;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\FeatureTask;
use App\Models\Task;
use App\Models\TaskDelay;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Support\FeatureTaskFlow;
use App\Support\Notify;
use App\Support\TaskRules;
use App\Support\WorkPeople;
use App\Support\WorkTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * The task table from the mock (js/tasks.js taskListHtml / drawTasks):
 * quick-filter tabs with counts · live search · filters · select all + bulk bar · sortable headers ·
 * row actions with popups · pager.
 *
 * scope "mine"   = My tasks (tasks given to me, no Employee column)
 * scope "review" = tasks other people do that I review or manage (Employee column shown)
 * scope "project" = the Tasks tab of one project (all its tasks, or only mine when I may not see everything; mock tasksTab)
 */
class TaskList extends Component
{
    #[Locked]
    public string $scope = 'mine';

    /** scope "project": the project. */
    #[Locked]
    public ?int $projectId = null;

    // nullable: pages that only use the popups (project Milestones / Activity) never pass these, and when that page
    // redraws Livewire sets them to null — as plain strings that crashed the click (500) (fixed 2026-11-24)
    #[Reactive]
    public ?string $heading = '';

    #[Reactive]
    public ?string $sub = '';

    // list state (mock listState); the tab stays in the address so a refresh stays on it (alias tt: the Project page has its own ?tab=)
    #[\Livewire\Attributes\Url(as: 'tt', history: false)]
    public string $tab = 'all';
    public string $q = '';
    public string $fStatus = '';
    public string $fWho = '';
    public string $sort = 'def';
    public int $dir = 1;
    public int $page = 1;
    public int $size = 10;
    public array $sel = [];

    // popup state
    public ?string $modal = null;
    #[Locked]
    public ?int $tid = null;
    public array $f = [];
    public string $err = '';

    public const TABS = [
        'all' => 'All', 'overdue' => 'Overdue', 'soon' => 'Due soon',
        'nst' => 'Not started', 'urgent' => 'Urgent', 'blocked' => 'Flagged', 'review' => 'In review', 'done' => 'Completed',
    ];

    public const SIZES = [10, 25, 50, 100];

    /* ===================== data ===================== */

    #[Computed]
    public function me(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function rules(): TaskRules
    {
        return new TaskRules($this->me);
    }

    protected function scoped(): Builder
    {
        $me = $this->me;
        $query = Task::query()
            ->with(['project.members', 'milestone', 'assignee.employee.department', 'reviewer', 'latestUpdate', 'pendingExtension', 'timeLogs']);

        if ($this->scope === 'project') {
            $p = \App\Models\Project::with('members', 'tasks')->find($this->projectId);
            $access = new \App\Support\WorkAccess($me);
            if (! $p || ! $access->projectVisible($p) || $p->isShelved()) {   // archived: no tasks until it is restored
                return $query->whereRaw('0 = 1');
            }
            $query->where('project_id', $p->id);

            return $access->seesAll($p) ? $query : $query->where('assignee_id', $me->id);
        }
        $query->whereHas('project', fn ($p) => $p->where('status', '!=', 'cancelled')->where('is_archived', false));   // archived: back when restored

        if ($this->scope === 'mine') {
            return $query->where('assignee_id', $me->id);
        }

        $managed = DB::table('project_members')->where('user_id', $me->id)->whereIn('role', ['pm', 'pic'])
            ->where('confirmation', 'accepted')->pluck('project_id');

        return $query->where('assignee_id', '!=', $me->id)
            ->where(fn ($w) => $w->where('reviewer_id', $me->id)->orWhereIn('project_id', $managed));
    }

    /** Every task in this list (before search / filters). */
    #[Computed]
    public function allTasks(): Collection
    {
        return $this->scoped()->get();
    }

    /** After search + Employee + Status filters (SQL), before the quick-filter tab. */
    #[Computed]
    public function base(): Collection
    {
        $q = trim($this->q);
        $query = $this->scoped();
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $query->where(function ($w) use ($like, $q) {
                $w->where('tasks.name', 'like', $like)
                    ->orWhereHas('project', fn ($p) => $p->where('name', 'like', $like))
                    ->orWhereHas('milestone', fn ($m) => $m->where('name', 'like', $like))
                    ->orWhereHas('assignee', fn ($u) => $u->where('name', 'like', $like));
                if (preg_match('/^(tsk-?)?0*(\d+)$/i', $q, $x)) {
                    $w->orWhere('tasks.id', (int) $x[2]);
                }
            });
        }
        if ($this->fWho !== '') {
            $query->where('assignee_id', (int) $this->fWho);
        }
        if ($this->fStatus !== '' && TaskStatus::tryFrom($this->fStatus)) {
            $query->where('status', $this->fStatus);
        }

        return $query->get();
    }

    protected function tabTest(string $tab): \Closure
    {
        return match ($tab) {
            'overdue' => fn (Task $t) => $t->isOverdue(),
            'soon' => fn (Task $t) => $t->status !== TaskStatus::Done && ! $t->isOverdue() && $t->daysLeft() <= 1,
            'nst' => fn (Task $t) => $t->status === TaskStatus::NotStarted,
            'urgent' => fn (Task $t) => $t->priority === Priority::Urgent && $t->status !== TaskStatus::Done,
            'blocked' => fn (Task $t) => $t->isFlagged(),
            'review' => fn (Task $t) => $t->status === TaskStatus::InReview,
            'done' => fn (Task $t) => $t->status === TaskStatus::Done,
            // All = what is still open; finished tasks are collected under Completed
            default => fn (Task $t) => $t->status !== TaskStatus::Done,
        };
    }

    #[Computed]
    public function counts(): array
    {
        return collect(self::TABS)->map(fn ($l, $k) => $this->base->filter($this->tabTest($k))->count() + $this->featureTasks->filter($this->featureTest($k))->count())->all();
    }

    /**
     * My tasks also lists the to-dos campaign teams gave me inside a campaign feature (owner 2026-12-11).
     * Same search as the project tasks; a Status filter hides them (they have no task status).
     */
    #[Computed]
    public function featureTasks(): Collection
    {
        if ($this->scope !== 'mine' || $this->fStatus !== '') {
            return collect();
        }
        $q = trim($this->q);
        $query = FeatureTask::with(['feature.campaign.members', 'updates'])->where('assignee_id', $this->me->id)
            ->whereHas('feature.campaign', fn ($c) => $c->where('status', 'active'));
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('description', 'like', $like)
                ->orWhereHas('feature', fn ($f) => $f->where('name', 'like', $like)->orWhereHas('campaign', fn ($c) => $c->where('name', 'like', $like))));
        }

        return $query->get();
    }

    protected function featureTest(string $tab): \Closure
    {
        $late = fn (FeatureTask $t) => ! $t->isDone() && $t->due_date && $t->due_date->isPast() && ! $t->due_date->isToday();

        return match ($tab) {
            'overdue' => $late,
            'soon' => fn (FeatureTask $t) => ! $t->isDone() && ! $late($t) && $t->due_date && (int) today()->diffInDays($t->due_date, false) <= 1,
            'nst' => fn (FeatureTask $t) => $t->st() === TaskStatus::NotStarted,
            'review' => fn (FeatureTask $t) => $t->st() === TaskStatus::InReview,
            'blocked' => fn (FeatureTask $t) => $t->isFlagged(),
            'done' => fn (FeatureTask $t) => $t->isDone(),
            'all' => fn (FeatureTask $t) => ! $t->isDone(),
            default => fn () => false,
        };
    }

    /** The feature tasks of the chosen tab, soonest due first. Open ones fill the top of the list, finished ones go to the very end (user 2026-12-11). */
    #[Computed]
    public function featureList(): Collection
    {
        return $this->featureTasks->filter($this->featureTest($this->tab))
            ->sortBy(fn ($t) => [$t->due_date ? 0 : 1, $t->due_date?->timestamp ?? 0, $t->id])->values();
    }

    #[Computed]
    public function featureOpen(): Collection
    {
        return $this->featureList->reject->isDone()->values();
    }

    #[Computed]
    public function featureDone(): Collection
    {
        return $this->featureList->filter->isDone()->values();
    }

    /** Open feature tasks on this page (they come first). */
    #[Computed]
    public function featureRows(): Collection
    {
        $page = min($this->page, $this->pages);

        return $this->featureOpen->slice(($page - 1) * $this->size, $this->size)->values();
    }

    /** Finished feature tasks on this page (they come after every project task). */
    #[Computed]
    public function featureDoneRows(): Collection
    {
        $page = min($this->page, $this->pages);
        $start = ($page - 1) * $this->size;
        $before = $this->featureOpen->count() + $this->list->count();

        return $this->featureDone->slice(max(0, $start - $before), max(0, $start + $this->size - max($start, $before)))->values();
    }

    /** My feature tasks: start it, or submit it for review (the reviewer accepts or returns it in the campaign). */
    public function startFeatureTask(int $id): void
    {
        $t = FeatureTask::with('feature.campaign.members')->where('assignee_id', $this->me->id)->find($id);
        if ($t && FeatureTaskFlow::start($t, $this->me)) {
            $this->refreshFromOther();
            $this->dispatch('toast', message: 'Started', icon: 'play');
        }
    }

    /** The pop-ups of my feature tasks (view, update, submit, extension, flag, problem solved): the same forms as a project task. */
    public ?int $fsid = null;
    public string $fmode = '';
    public array $fs = [];
    public string $fserr = '';

    public function openFeatureModal(int $id, string $mode): void
    {
        $t = FeatureTask::with('feature.campaign.members')->where('assignee_id', $this->me->id)->find($id);
        if (! $t) {
            return;
        }
        $u = $this->me;
        $ok = match ($mode) {
            'view' => true,
            'update' => FeatureTaskFlow::canUpdate($t, $u),
            'submit' => FeatureTaskFlow::canSubmit($t, $u),
            'ext' => FeatureTaskFlow::canAskExtension($t, $u),
            'flag' => FeatureTaskFlow::canFlag($t, $u),
            'unflag' => FeatureTaskFlow::canClearFlag($t, $u),
            default => false,
        };
        if ($ok && ($mode === 'view' || $t->feature->campaign->isLive())) {
            $this->fsid = $id;
            $this->fmode = $mode;
            $this->fs = ['note' => '', 'links' => '', 'pct' => (string) $t->progress, 'cat' => '', 'days' => '', 'reason' => config('pms.ext_reasons')[0], 'details' => '', 'comment' => ''];
            $this->fserr = '';
        }
    }

    /** The comment typed in the View Task pop-up of a project task. */
    public string $cmt = '';

    public function postComment(): void
    {
        $t = $this->task;
        if (! $t || $this->modal !== 'view' || ! $this->rules->canComment($t)) {
            return;
        }
        $text = trim($this->cmt);
        if (mb_strlen($text) < 2) {
            $this->err = 'Write your comment first.';

            return;
        }
        if (mb_strlen($text) > 1000) {
            $this->err = 'Use at most 1000 characters for a comment.';

            return;
        }
        $this->err = '';
        $t->comments()->create(['user_id' => $this->me->id, 'body' => $text]);
        ActivityLog::create(['project_id' => $t->project_id, 'task_id' => $t->id, 'user_id' => $this->me->id, 'action' => 'Task comment', 'detail' => $t->name.' · '.mb_strimwidth($text, 0, 120, '…')]);
        $t->loadMissing('project.members');
        $to = array_values(array_unique(array_filter([$t->assignee_id, $t->reviewer_id, ...$t->project->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id')->all()])));
        Notify::send($to, 'info', $this->me->name.' commented on a task: '.$t->name, mb_strimwidth($text, 0, 140, '…').' · '.$t->project->name, 'task', $t->id, $this->me);
        $this->cmt = '';
        unset($this->task);
        $this->dispatch('toast', message: 'Comment posted · the team is told', icon: 'message-square');
    }

    /** A comment on the feature task that is open in the View pop-up. */
    public function postFeatureComment(): void
    {
        $t = FeatureTask::with('feature.campaign.members')->find((int) $this->fsid);
        if (! $t || $this->fmode !== 'view') {
            return;
        }
        $r = FeatureTaskFlow::comment($t, $this->me, (string) ($this->fs['comment'] ?? ''));
        if ($r !== true) {
            $this->fserr = $r;

            return;
        }
        $this->fserr = '';
        $this->fs['comment'] = '';
        $this->dispatch('toast', message: 'Comment posted · the team is told', icon: 'message-square');
    }

    public function openFeatureSubmit(int $id): void
    {
        $this->openFeatureModal($id, 'submit');
    }

    public function closeFeatureModal(): void
    {
        $this->fsid = null;
        $this->fmode = '';
        $this->fserr = '';
    }

    public function saveFeatureModal(): void
    {
        $t = FeatureTask::with('feature.campaign.members')->where('assignee_id', $this->me->id)->find((int) $this->fsid);
        if (! $t || $this->fmode === 'view') {
            $this->closeFeatureModal();

            return;
        }
        $u = $this->me;
        $fs = $this->fs;
        $note = trim($fs['note'] ?? '');
        $err = null;
        $toast = null;
        switch ($this->fmode) {
            case 'update':
                $pct = (int) round((float) ($fs['pct'] ?? 0));
                $err = mb_strlen($note) < 5 ? 'Please say a little more about what was done today.' : (mb_strlen($note) > 1000 ? 'Use at most 1000 characters.' : null);
                if (! $err && FeatureTaskFlow::update($t, $u, $pct, $note)) {
                    $toast = ['Update saved', 'check'];
                }
                break;
            case 'submit':
                $links = FeatureTaskFlow::readLinks((string) ($fs['links'] ?? ''));
                $err = mb_strlen($note) < 5 ? 'Please say a little more about what was delivered.' : (mb_strlen($note) > 1000 ? 'Use at most 1000 characters for what was delivered.' : (is_string($links) ? $links : null));
                if (! $err && FeatureTaskFlow::submit($t, $u, $note, $links)) {
                    $toast = ['Submitted for review', 'send'];
                }
                break;
            case 'ext':
                $r = FeatureTaskFlow::askExtension($t, $u, (int) round((float) ($fs['days'] ?? 0)), (string) ($fs['reason'] ?? ''), (string) ($fs['details'] ?? ''));
                $err = is_string($r) ? $r : null;
                $toast = $r === true ? ['Extension request sent', 'calendar-plus'] : null;
                break;
            case 'flag':
                $err = ! in_array($fs['cat'] ?? '', config('pms.flag_causes'), true) ? 'Choose a cause.' : (mb_strlen($note) < 5 ? 'Please say a little more about what happened.' : null);
                if (! $err && FeatureTaskFlow::flag($t, $u, $fs['cat'], $note)) {
                    $toast = ['Task flagged', 'flag'];
                }
                break;
            case 'unflag':
                if (FeatureTaskFlow::clearFlag($t, $u)) {
                    $toast = ['Problem solved', 'flag-off'];
                }
                break;
        }
        if ($err) {
            $this->fserr = $err;

            return;
        }
        if ($toast) {
            $this->dispatch('toast', message: $toast[0], icon: $toast[1]);
        }
        $this->closeFeatureModal();
        $this->refreshFromOther();
    }

    #[Computed]
    public function list(): Collection
    {
        $r = $this->rules;
        $cmpDue = fn (Task $a, Task $b) => $a->due_date <=> $b->due_date;
        $sorts = [
            'id' => fn ($a, $b) => $a->id <=> $b->id,
            'name' => fn ($a, $b) => strcasecmp($a->name, $b->name),
            'who' => fn ($a, $b) => strcasecmp($a->assignee->name, $b->assignee->name) ?: $cmpDue($a, $b),
            'created' => fn ($a, $b) => ($a->created_on <=> $b->created_on) ?: $a->id <=> $b->id,
            'due' => $cmpDue,
            'prog' => fn ($a, $b) => $a->prog() <=> $b->prog(),
            'status' => fn ($a, $b) => ($a->status->sortOrder() <=> $b->status->sortOrder()) ?: $cmpDue($a, $b),
        ];
        // 🚩 flagged first, then due today / late, then what needs attention, Done last (user 2026-11-25)
        $def = fn ($a, $b) => ($a->rank() <=> $b->rank())
            ?: ($r->needsAttention($b) <=> $r->needsAttention($a)) ?: $cmpDue($a, $b);
        $cmp = isset($sorts[$this->sort]) ? fn ($a, $b) => $sorts[$this->sort]($a, $b) * $this->dir : $def;

        return $this->base->filter($this->tabTest($this->tab))->sort($cmp)->values();
    }

    #[Computed]
    public function pages(): int
    {
        return max(1, (int) ceil(($this->list->count() + $this->featureList->count()) / $this->size));
    }

    #[Computed]
    public function rows(): Collection
    {
        $page = min($this->page, $this->pages);
        $start = ($page - 1) * $this->size;
        $f = $this->featureOpen->count();   // open feature tasks come first, the project tasks fill the rest of the page
        $fHere = max(0, min($this->size, $f - $start));

        return $this->list->slice(max(0, $start - $f), $this->size - $fHere)->values();
    }

    /* ===================== list controls ===================== */

    /** Another task list on the page changed something → redraw this one too. */
    /** Live sync (user 2026-11-25): someone changed something — redraw, but never under an open popup (it redraws when it closes). */
    #[On('live-sync')]
    public function liveSync(): void
    {
        if ($this->modal !== null || $this->fsid !== null) {
            $this->skipRender();

            return;
        }
        $this->refreshFromOther();
    }

    #[On('tasks-changed')]
    public function refreshFromOther(): void
    {
        unset($this->allTasks, $this->base, $this->list, $this->rows, $this->pages, $this->counts, $this->selected, $this->bulkCounts, $this->featureTasks, $this->featureList, $this->featureOpen, $this->featureDone, $this->featureRows, $this->featureDoneRows);
    }

    public function updated(string $prop): void
    {
        if (in_array($prop, ['q', 'fStatus', 'fWho', 'size'], true)) {
            $this->page = 1;
        }
        if (! in_array($this->size, self::SIZES, true)) {
            $this->size = 10;
        }
        $this->dropHiddenSelection();
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'all';
        $this->page = 1;
        $this->dropHiddenSelection();
    }

    public function clearSearch(): void
    {
        $this->q = '';
        $this->page = 1;
    }

    /** Click a header to sort; click again to flip ↑ / ↓ (mock sortBy). */
    public function sortBy(string $key): void
    {
        $this->dir = $this->sort === $key ? -$this->dir : 1;
        $this->sort = $key;
        $this->page = 1;
    }

    /** Phones: the Sort select (value "key:direction"), because the column headers are hidden there. */
    public function sortPick(string $value): void
    {
        [$key, $dir] = array_pad(explode(':', $value, 2), 2, '1');
        if (! in_array($key, ['def', 'id', 'name', 'who', 'created', 'due', 'prog', 'status'], true)) {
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

    /** Select all on this page (or clear them all). */
    public function selectPage(bool $on): void
    {
        $ids = $this->rows->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->sel = $on ? array_values(array_unique([...$this->sel, ...$ids])) : array_values(array_diff($this->sel, $ids));
    }

    public function clearSelection(): void
    {
        $this->sel = [];
    }

    /** Drop selections that are filtered out (mock drawTasks). */
    protected function dropHiddenSelection(): void
    {
        unset($this->base, $this->list, $this->rows, $this->pages, $this->counts, $this->featureTasks, $this->featureList, $this->featureOpen, $this->featureDone, $this->featureRows, $this->featureDoneRows);
        $ids = $this->list->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->sel = array_values(array_intersect($this->sel, $ids));
    }

    /* ===================== popups ===================== */

    #[Computed]
    public function task(): ?Task
    {
        return $this->tid ? Task::with(['project.members.user', 'project.milestones', 'milestone', 'assignee', 'reviewer', 'updates.user', 'pendingExtension.requester', 'logs.user', 'blocker', 'latestUpdate', 'timeLogs', 'comments.user'])->find($this->tid) : null;
    }

    public function open(string $modal, int $id): void
    {
        $this->tid = $id;
        unset($this->task);
        $t = $this->task;
        if (! $t || ! $this->canSee($t) || ! $this->rules->allows($modal, $t)) {
            $this->closeModal();

            return;
        }
        $this->modal = $modal;
        $this->err = '';
        $this->cmt = '';
        if ($modal === 'start') {   // mock: Start has no popup, the clock starts at once
            $this->save();

            return;
        }
        $this->f = match ($modal) {
            'edit' => ['name' => $t->name, 'desc' => (string) $t->description, 'mid' => (string) $t->milestone_id, 'who' => (string) $t->assignee_id, 'due' => $t->due_date->toDateString(),
                'pri' => $t->priority->value, 'link' => (string) $t->ref_link, 'reason' => ''],
            'update' => ['pct' => $t->prog(), 'note' => '', 'send' => true],
            'submit' => ['note' => '', 'links' => ''],
            'return' => ['cat' => '', 'reason' => ''],
            'reopen' => ['reason' => ''],
            'unblock' => [],
            'ext' => ['days' => '2', 'reason' => config('pms.ext_reasons')[0], 'details' => ''],
            'extDecide' => ['note' => ''],
            'block' => ['cat' => '', 'note' => ''],
            default => [],
        };
    }

    public function closeModal(): void
    {
        $this->modal = null;
        $this->tid = null;
        $this->f = [];
        $this->err = '';
        unset($this->task);
    }

    protected function canSee(Task $t): bool
    {
        return $this->scoped()->whereKey($t->id)->exists();
    }

    /** Edit task › PIC (was "Reviewer", user 2026-11-25): this project's PICs, plus the task's PIC now. */
    #[Computed]
    public function picOptions(): Collection
    {
        $t = $this->task;

        return $t ? WorkPeople::taskPicOptions($t->project, $t->reviewer_id) : collect();
    }

    /**
     * Edit task › Assigned to (user 2026-12-09): only the members added to this project, plus the person who has it now.
     * The task's PIC follows the person (see picFor), so there is no PIC field.
     */
    #[Computed]
    public function assigneeOptions(): Collection
    {
        $t = $this->task;
        if (! $t) {
            return collect();
        }
        return WorkPeople::projectMemberOptions($t->project, [$t->assignee_id]);
    }

    /** The PIC of a task follows the assignee's department: the project PIC whose department has this person; else the PIC it has now. */
    public function picFor(int $whoId): ?User
    {
        $t = $this->task;
        if (! $t) {
            return null;
        }
        foreach (WorkPeople::taskPicOptions($t->project) as $o) {
            if (WorkPeople::picDeptOptions((int) $o['id'])->contains('id', $whoId)) {
                return User::find($o['id']);
            }
        }

        return $t->reviewer;
    }

    /** Bulk Reassign: only people in the PIC's department of every selected task. */
    #[Computed]
    public function bulkWhoOptions(): Collection
    {
        $pools = $this->selected->filter($this->bulkTest('who'))->pluck('reviewer_id')->unique()
            ->map(fn ($id) => WorkPeople::picDeptOptions((int) $id)->keyBy('id'));
        if ($pools->isEmpty()) {
            return collect();
        }

        return $pools->reduce(fn ($carry, $pool) => $carry === null ? $pool : $carry->intersectByKeys($pool))->values();
    }

    /** OK / primary button of every popup. $act is used by Review extension (approve | reject). */
    public function save(string $act = 'ok'): void
    {
        $t = $this->task;
        if (! $t || ! $this->modal || ! $this->rules->allows($this->modal, $t)) {
            $this->closeModal();

            return;
        }
        $err = match ($this->modal) {
            'start' => $this->doStart($t),
            'accept' => $this->doAccept($t),
            'return' => $this->doReturn($t),
            'reopen' => $this->doReopen($t),
            'update' => $this->doUpdate($t),
            'submit' => $this->doSubmit($t),
            'ext' => $this->doExtension($t),
            'extDecide' => $this->doDecide($t, $act),
            'block' => $this->doBlock($t),
            'unblock' => $this->doUnblock($t),
            'edit' => $this->doEdit($t),
            default => null,
        };
        if (is_string($err)) {
            $this->err = $err;

            return;
        }
        $this->closeModal();
        $this->refreshList();
        $this->dispatch('toast', message: $err['toast']);
    }

    protected function refreshList(): void
    {
        unset($this->allTasks, $this->base, $this->list, $this->rows, $this->pages, $this->counts);
        $this->dropHiddenSelection();
        unset($this->selected, $this->bulkCounts);
        $this->dispatch('tasks-changed')->to(self::class);
        if ($this->popupsOnly) {   // opened from the project's Milestones list: let it redraw (Accept / Edit)
            $this->dispatch('work-changed');
        }
    }

    /** Needed field missing → message like the mock: Fill in "Reason". */
    protected function need(array $fields): ?string
    {
        foreach ($fields as $key => $label) {
            $v = $this->f[$key] ?? '';
            if (is_array($v) ? ! count($v) : trim((string) $v) === '') {
                return "Fill in \"{$label}\".";
            }
        }

        return null;
    }

    protected function log(Task $t, string $action, string $detail = '', ?string $reason = null): void
    {
        $who = $t->assignee_id !== $this->me->id ? " ({$t->assignee->name})" : '';
        ActivityLog::create([
            'project_id' => $t->project_id, 'task_id' => $t->id, 'user_id' => $this->me->id, 'action' => $action,
            'detail' => $t->name.$who.($detail !== '' ? ' · '.$detail : ''), 'reason' => $reason ?: null,
        ]);
        // the bell (user 2026-11-25): Submit, Accept, Return, Extension, Flag … tell the task's people (Notify decides who)
        Notify::fanout($t->project, $action, $t->name.$who.($detail !== '' ? ' · '.$detail : ''), $reason, $t, $this->me);
    }

    /* ---------- the actions (same rules and wording as the mock) ---------- */

    /** Start (Not started → In progress) or start the rework (Rework stays Rework, the clock runs again). */
    protected function doStart(Task $t): array
    {
        $rework = $t->status === TaskStatus::Rework;
        DB::transaction(function () use ($t, $rework) {
            if (! $rework) {
                $t->update(['status' => TaskStatus::InProgress] + ($t->started_on ? [] : ['started_on' => today(), 'started_at' => now()]));
            }
            $t->startClock($this->me->id);
            $this->log($t, $rework ? 'Rework started' : 'Started', $rework ? 'the clock runs again' : 'Not started → In progress');
        });

        return ['toast' => $rework ? 'Rework started. The clock is running.' : 'Task started. The clock is running.'];
    }

    protected function doAccept(Task $t): array
    {
        $t->update(['status' => TaskStatus::Done, 'progress' => 100, 'accepted_by' => $this->me->id, 'accepted_on' => today()]);
        $this->log($t, 'Work accepted');

        return ['toast' => 'Work accepted'];
    }

    protected function doReturn(Task $t): array|string
    {
        if ($e = $this->need(['cat' => 'Reason type', 'reason' => 'Details for the assignee'])) {
            return $e;
        }
        $cat = $this->f['cat'];
        if (! in_array($cat, config('pms.rework_reasons'), true)) {
            return 'Select a reason.';
        }
        DB::transaction(function () use ($t, $cat) {
            $t->update(['status' => TaskStatus::Rework, 'done_on' => null, 'rework_count' => $t->rework_count + 1, 'progress' => min($t->prog(), 90)]);
            $t->updates()->create(['user_id' => $this->me->id, 'progress' => $t->progress, 'note' => "Returned for rework: {$cat}", 'kind' => 'return']);
            $this->log($t, 'Returned for rework', $cat, $this->f['reason']);
        });

        return ['toast' => 'Returned for rework'];
    }

    /** Reopen accepted work (Done → Rework): the assignee is told and can start the rework again (owner 2026-12-10). */
    protected function doReopen(Task $t): array|string
    {
        if ($e = $this->need(['reason' => 'Why is it reopened?'])) {
            return $e;
        }
        $reason = trim($this->f['reason']);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            return 'Please say a little more about why (5 to 1000 characters).';
        }
        DB::transaction(function () use ($t, $reason) {
            $t->update(['status' => TaskStatus::Rework, 'done_on' => null, 'accepted_by' => null, 'accepted_on' => null,
                'rework_count' => $t->rework_count + 1, 'progress' => min($t->prog(), 90)]);
            $t->updates()->create(['user_id' => $this->me->id, 'progress' => $t->progress, 'note' => "Reopened: {$reason}", 'kind' => 'reopen']);
            $this->log($t, 'Reopened', 'Done → Rework', $reason);
        });

        return ['toast' => 'Task reopened'];
    }

    /** Set by doUpdate: the update also sent the task for review. */
    protected bool $sent = false;

    /** Can this update also submit the task? (own task, clock running, has a reviewer) */
    public function canSendOnUpdate(Task $t): bool
    {
        $r = new TaskRules($this->me);

        return $t->reviewer_id !== null && $r->isMine($t) && $r->canSubmit($t);
    }

    protected function doUpdate(Task $t): array|string
    {
        $n = (int) round((float) ($this->f['pct'] ?? -1));
        if ($n < 0 || $n > 100) {
            return 'Progress must be between 0 and 100.';
        }
        if ($e = $this->need(['note' => 'What was done today?'])) {
            return $e;
        }
        if (mb_strlen(trim($this->f['note'])) < 5) {
            return 'Please say a little more about what was done.';
        }
        DB::transaction(function () use ($t, $n) {
            $was = $t->prog();
            $data = ['progress' => $n];
            if ($t->status === TaskStatus::Paused) {   // Not started can no longer write an update: press Start first
                $data['status'] = TaskStatus::InProgress;
            }
            $t->update($data);
            $t->updates()->create(['user_id' => $this->me->id, 'progress' => $n, 'note' => trim($this->f['note']), 'kind' => 'update']);
            $this->log($t, 'Progress update', "{$was}% → {$n}%", trim($this->f['note']));
            // 100% and "send it for review" ticked: the task goes to review in the same step (owner 2026-12-11)
            if ($send = $n === 100 && ! empty($this->f['send']) && $this->canSendOnUpdate($t->refresh())) {
                $this->submitOne($t, trim($this->f['note']), []);
            }
            $this->sent = $send;
        });

        return ['toast' => $this->sent ? 'Update saved · sent for review' : 'Update saved'];
    }

    /** Check the note and links (mock readSubmit). @return array<string>|string */
    protected function readSubmit(): array|string
    {
        if (mb_strlen(trim($this->f['note'] ?? '')) < 5) {
            return 'Please say a little more about what was delivered.';
        }
        $links = collect(preg_split('/\n+/', (string) ($this->f['links'] ?? '')))->map(fn ($x) => trim($x))->filter()->values();
        $bad = $links->first(fn ($u) => ! preg_match('/^https?:\/\/\S+$/i', $u));

        return $bad ? "This link must start with http:// or https:// : {$bad}" : $links->all();
    }

    protected function submitOne(Task $t, string $note, array $links): void
    {
        $data = ['status' => TaskStatus::InReview, 'progress' => 100, 'done_on' => today(), 'submitted_at' => now()];
        if ($t->timeLogs->isNotEmpty()) {
            $t->stopClock();                                  // Submit stops the clock (mock)
            $data['recorded_minutes'] = $t->usedMinutes();
        } elseif ($t->started_at) {                           // started before task_time_logs existed
            $data['recorded_minutes'] = WorkTime::minutes($t->started_at, now());
        }
        $t->update($data);
        $t->submissions()->create(['user_id' => $this->me->id, 'round' => $t->rework_count + 1, 'note' => $note, 'links' => $links]);
        $t->updates()->create(['user_id' => $this->me->id, 'progress' => 100, 'note' => 'Submitted for review: '.$note, 'kind' => 'submit']);
        $n = count($links);
        $this->log($t, 'Submitted for review', "reviewer {$t->reviewer->name}".($n ? " · {$n} ".($n === 1 ? 'link' : 'links') : ''), $note);
    }

    protected function doSubmit(Task $t): array|string
    {
        if ($e = $this->need(['note' => 'What was delivered?'])) {
            return $e;
        }
        $links = $this->readSubmit();
        if (is_string($links)) {
            return $links;
        }
        DB::transaction(fn () => $this->submitOne($t, trim($this->f['note']), $links));

        return ['toast' => 'Submitted for review'];
    }

    protected function doExtension(Task $t): array|string
    {
        if ($e = $this->need(['days' => 'Extra days', 'reason' => 'Reason', 'details' => 'Details'])) {
            return $e;
        }
        $d = (int) round((float) $this->f['days']);
        if ($d < 1 || $d > 30) {
            return 'Extra days must be between 1 and 30.';
        }
        if (! in_array($this->f['reason'], config('pms.ext_reasons'), true)) {
            return 'Select a reason.';
        }
        $new = $t->due_date->copy()->addDays($d);
        if ($t->milestone && $new->gt($t->milestone->due_date)) {   // could never be approved (user 2026-11-24)
            $room = (int) $t->due_date->diffInDays($t->milestone->due_date, false);

            return 'That goes past the milestone "'.$t->milestone->name.'" ('.$t->milestone->due_date->format('d/m/y').'). '
                .($room > 0 ? 'Ask for at most '.$room.' '.($room === 1 ? 'day' : 'days').', or ask the PM to move the milestone.' : 'Ask the PM to move the milestone first.');
        }
        $t->extensions()->create([
            'requested_by' => $this->me->id, 'days' => $d, 'reason_type' => $this->f['reason'], 'details' => trim($this->f['details']),
            'old_due_date' => $t->due_date, 'new_due_date' => $new, 'status' => 'Pending',
        ]);
        $this->log($t, 'Extension requested', "+{$d} ".($d === 1 ? 'day' : 'days').' → '.$new->format('d/m/y'), "{$this->f['reason']}: ".trim($this->f['details']));

        return ['toast' => 'Extension request sent'];
    }

    protected function doDecide(Task $t, string $act): array|string
    {
        $x = $t->pendingExtension;
        if ($act === 'reject') {
            if ($e = $this->need(['note' => 'Note (needed if you reject)'])) {
                return $e;
            }
            $x->update(['status' => 'Rejected', 'decided_by' => $this->me->id, 'decision_note' => trim($this->f['note']), 'decided_at' => now()]);
            $this->log($t, 'Extension rejected', "+{$x->days} days", trim($this->f['note']));

            return ['toast' => 'Extension rejected'];
        }
        $p = $t->project;
        if ($x->new_due_date->gt($p->end_date)) {
            return 'The new date is after the project end ('.$p->end_date->format('d/m/y').'). Change the project end first.';
        }
        // the milestone date is set by hand, an extension never moves it (user 2026-11-24)
        $m = $t->milestone;
        if ($m && $x->new_due_date->gt($m->due_date)) {
            return 'The new date '.$x->new_due_date->format('d/m/y').' is after the milestone "'.$m->name.'" ('.$m->due_date->format('d/m/y').'). Change the milestone date first, or reject.';
        }
        DB::transaction(function () use ($t, $x) {
            $was = $t->due_date->format('d/m/y');
            $t->update(['due_date' => $x->new_due_date]);
            $x->update(['status' => 'Approved', 'decided_by' => $this->me->id, 'decision_note' => trim($this->f['note'] ?? '') ?: null, 'decided_at' => now()]);
            $this->log($t, 'Extension approved', "due {$was} → {$t->due_date->format('d/m/y')}", trim($this->f['note'] ?? '') ?: null);
        });

        return ['toast' => 'Extension approved'];
    }

    /** 🚩 Flag (user 2026-11-25): Cause + What happened. Nothing is locked — the status and the clock go on, the row turns red, the task's people are told. */
    protected function doBlock(Task $t): array|string
    {
        if ($e = $this->need(['cat' => 'Cause', 'note' => 'What happened'])) {
            return $e;
        }
        $cat = $this->f['cat'];
        if (! in_array($cat, config('pms.flag_causes'), true)) {
            return 'Choose a cause.';
        }
        $note = trim($this->f['note']);
        if (mb_strlen($note) < 5) {
            return 'Please say a little more about what happened.';
        }
        DB::transaction(function () use ($t, $cat, $note) {
            $t->update(['blocked_category' => $cat, 'blocked_note' => $note, 'blocked_since' => today(), 'blocked_by' => $this->me->id]);
            $this->log($t, 'Flagged', $cat, $note);
        });

        return ['toast' => 'Task flagged'];
    }

    /** Problem solved: the red flag goes away (the person who raised it, or the PM / PIC / Designer). */
    protected function doUnblock(Task $t): array|string
    {
        $was = $t->blocked_since?->format('d/m/y');
        $cat = (string) $t->blocked_category;
        DB::transaction(function () use ($t, $was, $cat) {
            $t->update(['blocked_category' => null, 'blocked_note' => null, 'blocked_since' => null, 'blocked_by' => null, 'unblock_requested_at' => null]);
            TaskDelay::where('task_id', $t->id)->where('is_open', true)->update(['is_open' => false, 'closed_on' => today()]);
            $this->log($t, 'Flag cleared', trim($cat.($was ? " · flagged since {$was}" : ''), ' ·'));
        });

        return ['toast' => 'Problem marked as solved'];
    }

    protected function doEdit(Task $t): array|string
    {
        if ($e = $this->need(['name' => 'Task name', 'mid' => 'Milestone', 'due' => 'Due date', 'pri' => 'Priority'])) {
            return $e;
        }
        $p = $t->project;
        $m2 = $p->milestones->firstWhere('id', (int) $this->f['mid']);
        if (! $m2) {
            return 'Choose a milestone of this project.';
        }
        $due = rescue(fn () => Carbon::parse($this->f['due'])->startOfDay(), null, false);
        if (! $due) {
            return 'Pick a due date.';
        }
        if (! $due->equalTo($t->due_date) && $due->lt(today())) {
            return 'The new due date cannot be in the past.';
        }
        if ($due->gt($m2->due_date)) {
            return 'The task cannot be due after its milestone ('.$m2->due_date->format('d/m/y').').';
        }
        $pri = Priority::tryFrom($this->f['pri']);
        if (! $pri) {
            return 'Choose a priority.';
        }
        $canAssign = $this->rules->canManage($t) || $p->isDesigner($this->me);
        $who = $canAssign ? User::find((int) $this->f['who']) : $t->assignee;
        if (! $who) {
            return 'Choose who the task is assigned to.';
        }
        if ($canAssign && ! $this->assigneeOptions->contains('id', $who->id)) {
            return 'Assigned to must be a member of this project.';
        }
        $rev = $canAssign && $who->id !== $t->assignee_id ? ($this->picFor($who->id) ?? $t->reviewer) : $t->reviewer;
        $name = trim($this->f['name']);
        $desc = trim((string) ($this->f['desc'] ?? ''));
        if (mb_strlen($desc) > 2000) {
            return 'Use at most 2000 characters for the description.';
        }
        $link = trim((string) ($this->f['link'] ?? ''));
        if (mb_strlen($link) > 1000) {
            return 'Use at most 1000 characters for the material.';
        }

        $ch = [];
        if ($link !== (string) $t->ref_link) {
            $ch[] = 'material changed';
        }
        if ($desc !== (string) $t->description) {
            $ch[] = 'description updated';
        }
        if ($name !== $t->name) {
            $ch[] = "name: {$t->name} → {$name}";
        }
        if ($m2->id !== $t->milestone_id) {
            $ch[] = "milestone → {$m2->name}";
        }
        if (! $due->equalTo($t->due_date)) {
            $ch[] = 'due: '.$t->due_date->format('d/m/y').' → '.$due->format('d/m/y');
        }
        if ($rev->id !== $t->reviewer_id) {
            $ch[] = "PIC: {$t->reviewer->name} → {$rev->name}";
        }
        if ($pri !== $t->priority) {
            $ch[] = "priority: {$t->priority->value} → {$pri->value}";
        }
        if ($who->id !== $t->assignee_id) {
            $ch[] = "assignee: {$t->assignee->name} → {$who->name}";
        }
        if (! $ch) {
            return 'Nothing was changed.';
        }
        $old = [$t->assignee_id, $t->reviewer_id];
        DB::transaction(function () use ($t, $name, $desc, $link, $m2, $due, $pri, $rev, $who, $ch, $p) {
            $t->update(['name' => $name, 'description' => $desc !== '' ? $desc : null, 'ref_link' => $link !== '' ? $link : null, 'milestone_id' => $m2->id, 'due_date' => $due, 'priority' => $pri, 'reviewer_id' => $rev->id,
                'assignee_id' => $who->id, 'from_template' => false]);
            ActivityLog::create(['project_id' => $p->id, 'task_id' => $t->id, 'user_id' => $this->me->id, 'action' => 'Task edited',
                'detail' => "{$name} · ".implode(' · ', $ch), 'reason' => trim($this->f['reason']) ?: null]);
        });
        Notify::fanout($p, 'Task edited', "{$name} · ".implode(' · ', $ch), trim($this->f['reason']), $t->fresh(), $this->me);   // the bell (user 2026-11-25)
        Notify::movedAway($old, $t->fresh(), 'Now with '.$who->name.' (PIC '.$rev->name.')', $this->me);

        return ['toast' => 'Task saved'];
    }

    /* ===================== bulk (mock BULK) ===================== */

    protected function bulkTest(string $k): \Closure
    {
        $r = $this->rules;

        return match ($k) {
            'start' => fn (Task $t) => $r->canStart($t),
            'submit' => fn (Task $t) => $r->isMine($t) && $r->canSubmit($t),
            'due' => fn (Task $t) => $t->isLive() && $t->status !== TaskStatus::Done && $r->canManage($t),
            'who' => fn (Task $t) => $r->canReassign($t),
            'accept' => fn (Task $t) => $r->canReview($t),
            default => fn () => false,
        };
    }

    #[Computed]
    public function selected(): Collection
    {
        return $this->allTasks->whereIn('id', array_map('intval', $this->sel))->values();
    }

    #[Computed]
    public function bulkCounts(): array
    {
        return collect(['start', 'submit', 'due', 'who', 'accept'])->mapWithKeys(fn ($k) => [$k => $this->selected->filter($this->bulkTest($k))->count()])->all();
    }

    public function bulkOpen(string $k): void
    {
        if (! ($this->bulkCounts[$k] ?? 0)) {
            return;
        }
        if ($k === 'start') {
            $this->bulkRun('start');

            return;
        }
        $this->tid = null;
        $this->modal = 'bulk-'.$k;
        $this->err = '';
        $this->f = match ($k) {
            'submit' => ['note' => '', 'links' => ''],
            'due' => ['due' => '', 'reason' => ''],
            'who' => ['who' => '', 'reason' => ''],
            default => [],
        };
    }

    public function bulkRun(string $k): void
    {
        $L = $this->selected->filter($this->bulkTest($k))->values();
        $skip = $this->selected->count() - $L->count();
        if (! $L->count()) {
            $this->closeModal();

            return;
        }
        $label = null;
        if ($k === 'start') {
            DB::transaction(fn () => $L->each(function (Task $t) {
                $rework = $t->status === TaskStatus::Rework;
                if (! $rework) {
                    $t->update(['status' => TaskStatus::InProgress] + ($t->started_on ? [] : ['started_on' => today(), 'started_at' => now()]));
                }
                $t->startClock($this->me->id);
                $this->log($t, $rework ? 'Rework started' : 'Started', '(bulk)');
            }));
            $label = 'Started';
        } elseif ($k === 'submit') {
            if ($e = $this->need(['note' => 'What was delivered?'])) {
                $this->err = $e;

                return;
            }
            $links = $this->readSubmit();
            if (is_string($links)) {
                $this->err = $links;

                return;
            }
            DB::transaction(fn () => $L->each(fn (Task $t) => $this->submitOne($t, trim($this->f['note']), $links)));
            $label = 'Submitted for review';
        } elseif ($k === 'due') {
            if ($e = $this->need(['due' => 'New due date'])) {
                $this->err = $e;

                return;
            }
            $due = rescue(fn () => Carbon::parse($this->f['due'])->startOfDay(), null, false);
            if (! $due || $due->lt(today())) {
                $this->err = 'Pick a due date from today on.';

                return;
            }
            $ok = $L->filter(fn (Task $t) => ! $t->milestone || $due->lte($t->milestone->due_date));
            if (! $ok->count()) {
                $this->err = 'Every selected task would end up after its milestone. Pick an earlier date.';

                return;
            }
            DB::transaction(fn () => $ok->each(function (Task $t) use ($due) {
                $from = $t->due_date->format('d/m/y');
                $t->update(['due_date' => $due]);
                $this->log($t, 'Due date changed', "{$from} → {$due->format('d/m/y')} (bulk)", trim($this->f['reason']));
            }));
            $skip += $L->count() - $ok->count();
            $L = $ok;
            $label = 'Due date changed';
        } elseif ($k === 'who') {
            if ($e = $this->need(['who' => 'Give them to', 'reason' => 'Reason'])) {
                $this->err = $e;

                return;
            }
            $to = User::find((int) $this->f['who']);
            if (! $to || ! $this->bulkWhoOptions->contains('id', $to->id)) {
                $this->err = 'Choose a person in the PIC\'s department of every selected task.';

                return;
            }
            DB::transaction(fn () => $L->each(function (Task $t) use ($to) {
                $from = $t->assignee->name;
                $oldId = $t->assignee_id;
                $t->update(['assignee_id' => $to->id]);
                $this->log($t, 'Reassigned', "{$from} → {$to->name} (bulk)", trim($this->f['reason']));
                Notify::movedAway([$oldId], $t, 'Now with '.$to->name, $this->me);
            }));
            $label = 'Reassigned';
        } elseif ($k === 'accept') {
            DB::transaction(fn () => $L->each(function (Task $t) {
                $t->update(['status' => TaskStatus::Done, 'progress' => 100, 'accepted_by' => $this->me->id, 'accepted_on' => today()]);
                $this->log($t, 'Work accepted', '(bulk)');
            }));
            $label = 'Accepted';
        }
        $n = $L->count();
        $this->sel = [];
        $this->closeModal();
        $this->refreshList();
        $this->dispatch('toast', message: "{$label}: {$n} ".($n === 1 ? 'task' : 'tasks').($skip ? " · {$skip} skipped (not allowed or not possible)" : ''));
    }

    /** Export CSV of the selected tasks (mock csvOut). */
    public function exportCsv()
    {
        $rows = $this->selected;
        if (! $rows->count()) {
            return null;
        }
        $q = function ($v) {
            $t = (string) ($v ?? '');
            if (! preg_match('/^-?\d+(\.\d+)?$/', $t) && preg_match('/^[=+\-@\t\r]/', $t)) {
                $t = "'".$t;
            }

            return '"'.str_replace('"', '""', $t).'"';
        };
        $lines = [implode(',', array_map($q, ['Task', 'Project', 'Milestone', 'Assigned to', 'Reviewer', 'Created', 'Due', 'Time used', 'Progress', 'Status']))];
        foreach ($rows as $t) {
            $lines[] = implode(',', array_map($q, [$t->name, $t->project->name, $t->milestone?->name ?? '', $t->assignee->name, $t->reviewer->name,
                $t->created_on->format('d/m/y'), $t->due_date->format('d/m/y'), $t->timeUsed(), $t->prog().'%', $t->status->value]));
        }
        $this->dispatch('toast', message: 'CSV downloaded', icon: 'download');

        return response()->streamDownload(fn () => print("\u{FEFF}".implode("\r\n", $lines)), 'tasks-'.today()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * "Popups only" (2026-11-22): the Milestones tab of a project uses this list's task popups (View, Edit, update …)
     * without showing the table; it opens them with the "task-open" event.
     */
    #[Locked]
    public bool $popupsOnly = false;

    /** Popups a link may open straight away (user 2026-11-25): the bell's To do → Accept / Approve extension / Write update. */
    public const LINK_ACTS = ['accept', 'extDecide', 'update'];

    /** A link from the bell or Overview (/my-tasks/{task}/accept …) opens that popup if it is allowed now, else the task's view (mock openNote → taskViewPopup). */
    public function mount(): void
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'all';
        }
        $ft = (int) request()->query('ft');   // a campaign task from the bell: its View Task pop-up (My Tasks)
        if ($ft > 0 && ! $this->popupsOnly && $this->scope === 'mine') {
            $this->openFeatureModal($ft, 'view');
            $this->js("history.replaceState(history.state, '', location.pathname)");
        }
        $task = request()->route('task');
        $id = $task instanceof \App\Models\Task ? $task->id : 0;
        if ($id > 0 && ! $this->popupsOnly && in_array($this->scope, ['mine', 'project'], true)) {
            $act = ['accept' => 'accept', 'approve' => 'extDecide', 'update' => 'update'][(string) request()->route('act')] ?? '';
            if (in_array($act, self::LINK_ACTS, true)) {
                $this->open($act, $id);
            }
            if ($this->modal === null) {
                $this->open('view', $id);
            }
            // the popup is open; the address goes back to the list, so a refresh does not open the popup again (user 2026-11-25)
            $this->js(<<<'JS'
                history.replaceState(history.state, '', location.pathname.replace(/^(\/(?:my-tasks|projects\/[^\/]+\/tasks))\/[^\/]+(?:\/(?:view|accept|approve|update))?$/, '$1'));
            JS);
        }
    }

    #[\Livewire\Attributes\On('task-open')]
    public function openFromEvent(string $modal, int $id): void
    {
        if ($this->popupsOnly) {
            $this->open($modal, $id);
        }
    }

    public function render()
    {
        return $this->popupsOnly
            ? view('livewire.task-popups-only')
            : view('livewire.task-list');
    }

    /** Reset: no employee / status filter, empty search, default order. */
    public function resetAll(): void
    {
        $this->reset('fWho', 'fStatus', 'q');
        $this->sort = 'def';
        $this->dir = 1;
        $this->page = 1;
    }

    public function clearFilters(): void
    {
        $this->reset('fWho', 'fStatus');
        $this->page = 1;
    }
}
