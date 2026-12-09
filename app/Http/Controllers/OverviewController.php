<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Livewire\TimeReport;
use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Rollout;
use App\Models\Task;
use App\Models\UserNotification;
use App\Support\TaskRules;
use App\Support\Waiting;
use App\Support\WorkAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Employee Dashboard = mock "Overview" (js/overview.js): tiles, To do now, Stuck items, Waiting for your review,
 * Extension requests, Due soon, Coming up, Team watch, Reminders, My projects, Recent activity.
 * A card only shows when it has something in it, and only what concerns the person signed in.
 */
class OverviewController extends Controller
{
    public const STUCK_DAYS = 3;

    /** Reminder colours by kind (mock REM_C). */
    public const REM_C = ['act' => '#1f6fe0', 'warn' => '#e0a21b', 'bad' => '#d94a4a', 'good' => '#128a79', 'info' => '#7a8aa8'];

    public function __invoke(Request $request): View
    {
        $me = $request->user();
        $rules = new TaskRules($me);
        $access = new WorkAccess($me);
        $isManager = ! in_array($me->role?->key, ['staff', 'partner'], true);
        $today = CarbonImmutable::today();
        $days = fn ($d) => TimeReport::workDaysSince($d);

        // Live projects this person can see: member, has tasks there, or can see every project (mock projVisible + liveP)
        $projects = Project::with('members.user')->where('status', 'active')->where('is_archived', false)->get()
            ->filter(fn (Project $p) => $me->hasPermission('manage_all_projects') || $p->members->contains('user_id', $me->id) || $access->projectVisible($p)
                || $p->tasks()->where(fn ($q) => $q->where('assignee_id', $me->id)->orWhere('reviewer_id', $me->id))->exists());
        $tasks = Task::with(['project.members', 'assignee', 'reviewer', 'latestUpdate', 'pendingExtension.requester'])
            ->whereIn('project_id', $projects->pluck('id'))->get();
        $campaigns = Campaign::with(['members', 'rollouts.people', 'rollouts.brand'])->where('status', 'active')->where('is_archived', false)->get()
            ->filter(fn (Campaign $c) => $access->campaignVisible($c));
        $openRoll = fn (Rollout $r) => ! in_array($r->stage, ['Live', 'On hold'], true) && $r->publish_at;
        $within = fn ($d, int $n) => $d && CarbonImmutable::parse($d)->startOfDay()->between($today, $today->addDays($n));

        $mine = $tasks->filter(fn (Task $t) => $t->assignee_id === $me->id && $t->status !== TaskStatus::Done);
        $urgency = fn (Task $t) => ($t->isOverdue() ? -100 + $t->daysLeft() : $t->daysLeft())
            - ($t->priority->value === 'urgent' ? 3 : 0) + ($t->priority->value === 'low' ? 3 : 0);
        $todo = $mine->sortBy($urgency)->take(6);
        $reviews = $tasks->filter(fn (Task $t) => $rules->canReview($t));
        $exts = $tasks->filter(fn (Task $t) => $rules->canDecideExtension($t));

        // Due soon (P1): my tasks and my brand tasks due in the next 7 days
        $soon = $mine->toBase()->filter(fn ($t) => ! $t->isOverdue() && $t->daysLeft() <= 7)
            ->map(fn ($t) => ['d' => $t->due_date, 'kind' => 'task', 't' => $t])
            ->merge($campaigns->flatMap(fn ($c) => $c->rollouts->filter(fn ($r) => $r->people->contains('id', $me->id) && $openRoll($r) && $within($r->publish_at, 7))
                ->map(fn ($r) => ['d' => $r->publish_at, 'kind' => 'roll', 'c' => $c, 'r' => $r])))
            ->sortBy(fn ($x) => $x['d']->format('Y-m-d H:i'))->values();

        $stuck = ! $isManager ? collect() : collect()
            ->merge($tasks->filter(fn ($t) => $t->status === TaskStatus::InReview && $days($t->done_on) > self::STUCK_DAYS)
                ->map(fn ($t) => ['n' => $days($t->done_on), 'code' => $t->code(), 'what' => "Review of {$t->name}", 'who' => $t->reviewer?->name, 'sub' => $t->project->name, 'url' => Waiting::taskLink($t, $me, 'accept')]))
            ->merge($tasks->filter(fn ($t) => $t->isFlagged() && $days($t->blocked_since) > self::STUCK_DAYS)
                ->map(fn ($t) => ['n' => $days($t->blocked_since), 'code' => $t->code(), 'what' => "{$t->name} is flagged", 'who' => $t->assignee?->name, 'sub' => (string) $t->blocked_category, 'url' => Waiting::taskLink($t, $me)]))
            ->merge($tasks->filter(fn ($t) => $t->pendingExtension && $days($t->pendingExtension->created_at) > self::STUCK_DAYS)
                ->map(fn ($t) => ['n' => $days($t->pendingExtension->created_at), 'code' => $t->code(), 'what' => "Extension asked on {$t->name}", 'who' => $t->reviewer?->name, 'sub' => $t->project->name, 'url' => Waiting::taskLink($t, $me, 'extDecide')]))
            ->merge($projects->filter(fn ($p) => $p->members->contains(fn ($m) => in_array($m->role, ['pm', 'pic'], true) && $m->confirmation === 'pending') && $days($p->opened_on) > self::STUCK_DAYS)
                ->map(fn ($p) => ['n' => $days($p->opened_on), 'code' => $p->code(), 'what' => "{$p->name} is waiting for confirmation", 'sub' => 'Project', 'url' => route('project', $p),
                    'who' => $p->members->filter(fn ($m) => in_array($m->role, ['pm', 'pic'], true) && $m->confirmation === 'pending')->map(fn ($m) => $m->user?->name)->filter()->implode(', ')]))
            ->sortByDesc('n')->values();
        $watch = ! $isManager ? collect() : $tasks->filter(fn ($t) => $t->assignee_id !== $me->id && $rules->canManage($t) && $t->status !== TaskStatus::Done
            && ($t->isOverdue() || $t->isFlagged()))->sortBy($urgency)->take(5);

        // Coming up (P2): next 14 days — my tasks, milestones (managers), go-lives
        $up = $mine->toBase()->filter(fn ($t) => $t->daysLeft() >= 0 && $t->daysLeft() <= 14)
            ->map(fn ($t) => ['d' => $t->due_date, 'k' => 'Task', 'code' => $t->code(), 'n' => $t->name, 's' => $t->project->name, 'url' => Waiting::taskLink($t, $me)]);
        if ($isManager) {
            $up = $up->merge(Milestone::with('project')->whereIn('project_id', $projects->pluck('id'))
                ->whereBetween('due_date', [$today, $today->addDays(14)])->get()
                ->map(fn ($m) => ['d' => $m->due_date, 'k' => 'Milestone', 'code' => null, 'n' => $m->name, 's' => $m->project->name, 'url' => route('project', [$m->project, 'milestones'])]));
        }
        $up = $up->merge($campaigns->flatMap(fn ($c) => $c->rollouts->filter(fn ($r) => ($isManager || $r->people->contains('id', $me->id)) && $openRoll($r) && $within($r->publish_at, 14))
            ->map(fn ($r) => ['d' => $r->publish_at, 'k' => 'Go-live', 'code' => $r->code(), 'n' => "{$r->title} · {$r->brand->label()}", 's' => $c->name, 'url' => route('campaign.roll', [$c, $r])])))
            ->sortBy(fn ($x) => $x['d']->format('Y-m-d'))->take(7)->values();

        // Reminders (P2): the same list as the bell — Waiting for you, then unread updates (not the "act" ones)
        $rem = collect(Waiting::for($me))->map(fn ($w) => ['c' => $w['kind'], 't' => $w['title'], 's' => $w['sub'], 'lt' => $w['link'][0], 'lid' => $w['link'][1], 'nid' => null, 'act' => $w['link'][2] ?? ''])
            ->merge(UserNotification::where('user_id', $me->id)->whereNull('read_at')->where('kind', '!=', 'act')->latest()->latest('id')->take(4)->get()
                ->map(fn ($n) => ['c' => $n->kind, 't' => $n->title, 's' => (string) $n->sub, 'lt' => (string) $n->link_type, 'lid' => (int) $n->link_id, 'nid' => $n->id, 'act' => \App\Support\LiveSync::actFor((string) $n->title)]));

        // My projects (P2): projects and campaigns I am on
        $mineAll = $tasks->where('assignee_id', $me->id);
        // toBase(): with no projects the list stays an Eloquent collection, and merging the campaign arrays into it
        // called getKey() on an array (Overview crashed for people with campaigns but no projects, fixed 2026-11-24)
        $myProjects = $projects->filter(fn ($p) => $p->members->contains('user_id', $me->id) || $mineAll->contains('project_id', $p->id))
            ->toBase()
            ->map(function (Project $p) use ($tasks) {
                $L = $tasks->where('project_id', $p->id);
                $pct = $L->count() ? (int) round($L->avg(fn ($t) => $t->prog())) : 0;

                return ['p' => $p, 'kind' => 'Project', 'url' => route('project', $p), 'pct' => $pct, 'done' => $L->filter(fn ($t) => $t->status === TaskStatus::Done)->count(),
                    'total' => $L->count(), 'overdue' => $L->filter(fn ($t) => $t->isOverdue())->count(), 'unit' => 'tasks done'];
            })
            ->merge($campaigns->filter(fn ($c) => $c->members->contains('user_id', $me->id) || $c->rollouts->contains(fn ($r) => $r->people->contains('id', $me->id)))
                ->map(function (Campaign $c) {
                    $n = $c->rollouts->count();
                    $live = $c->rollouts->filter(fn ($r) => $r->isLive())->count();

                    return ['p' => $c, 'kind' => 'Campaign', 'url' => route('campaign', $c), 'pct' => $n ? (int) round($live / $n * 100) : 0, 'done' => $live,
                        'total' => $n, 'overdue' => $c->rollouts->filter(fn ($r) => $r->isLate())->count(), 'unit' => 'live'];
                }))
            ->take(6)->values();

        $recent = ActivityLog::with('project', 'campaign', 'user')
            ->where(fn ($q) => $q->whereIn('project_id', $projects->pluck('id'))->orWhereIn('campaign_id', $campaigns->pluck('id')))
            ->latest()->latest('id')->take(6)->get();

        $teamLate = $isManager ? $tasks->filter(fn ($t) => $t->assignee_id !== $me->id && $rules->canManage($t) && $t->status !== TaskStatus::Done && ($t->isOverdue() || $t->isFlagged()))->count() : 0;
        $myTasks = route('my-tasks');
        $tiles = [
            [$mine->count(), 'My open tasks', '', $myTasks],
            [$mine->filter(fn ($t) => ! $t->isOverdue() && $t->daysLeft() <= 2)->count(), 'Due within 2 days', '#b7791f', $myTasks],
            [$mine->filter(fn ($t) => $t->isOverdue())->count(), 'My overdue tasks', 'var(--red)', $myTasks],
        ];
        $tiles = array_merge($tiles, $isManager
            ? [[$stuck->count(), 'Stuck over '.self::STUCK_DAYS.' days', 'var(--red)', '#ov-stk'], [$reviews->count(), 'Waiting for my review', '#6d3fc9', '#ov-rv'],
                [$rem->where('c', 'act')->count(), 'Waiting for my action', 'var(--blue-d)', '#ov-rem'], [$teamLate, 'Late or flagged in my team', 'var(--red)', '#ov-watch']]
            : [[$mineAll->filter(fn ($t) => in_array($t->status, [TaskStatus::InProgress, TaskStatus::Rework], true))->count(), 'Tasks in progress', 'var(--blue)', $myTasks],
                [$mineAll->filter(fn ($t) => $t->status === TaskStatus::Done)->count(), 'Tasks done', '#0f8f86', $myTasks]]);

        return view('overview', compact('me', 'todo', 'mine', 'reviews', 'exts', 'soon', 'stuck', 'watch', 'up', 'rem', 'myProjects', 'recent', 'tiles'));
    }
}
