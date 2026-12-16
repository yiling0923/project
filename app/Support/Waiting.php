<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Livewire\TimeReport;
use App\Models\Campaign;
use App\Livewire\TaskList;
use App\Models\Project;
use App\Models\Rollout;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The bell's "Waiting for you" (mock js/notify.js waitingFor), worked out live from the data:
 * projects to confirm, reviews, extension requests, blocked tasks, late tasks, today's update,
 * brand tasks to schedule or staff. Things nobody acts on go up the ladder (P2):
 * after N working days the people whose designation has "Escalate after N days" are told (Organization › Designations;
 * by default Head of Dept 2, GM 3, CEO 5). A designation that is not company-wide only hears about its own department.
 * Each item: kind (act | good | warn | bad | info), title, sub, link [type, id], n (working days waiting).
 */
class Waiting
{
    /** @var array<int, array> worked out once per request (the shell, the bell and Overview all ask) */
    private static array $memo = [];

    public static function forget(): void
    {
        self::$memo = [];
    }

    /** @return array<int, array{kind:string,title:string,sub:string,link:array{0:string,1:int},n:int}> */
    public static function for(User $me): array
    {
        if ($me->isClient()) {   // a client has no work list, only messages
            return [];
        }

        return self::$memo[$me->id] ??= self::work($me);
    }

    /** Unread updates for the bell count. */
    public static function unread(User $me): int
    {
        return UserNotification::where('user_id', $me->id)->whereNull('read_at')->count();
    }

    /** Red number on the bell = things waiting + unread updates. */
    public static function bellCount(User $me): int
    {
        return count(self::for($me)) + self::unread($me);
    }

    /** Menu badge on Projects & Campaigns: projects you still have to confirm. */
    public static function toConfirm(User $me): int
    {
        return Project::with('members')->where('status', 'active')->where('is_archived', false)
            ->whereHas('members', fn ($q) => $q->where('user_id', $me->id)->where('confirmation', 'pending'))->get()
            ->filter(fn (Project $p) => $p->pendingFor($me))->count();
    }

    /** Where a notification goes (mock openNote). */
    public static function url(string $type, int $id, User $me, string $act = ''): ?string
    {
        if ($me->isClient()) {   // a client opens only their own brand task (Ready for you to test)
            $r = $type === 'roll' ? Rollout::with('campaign', 'brand')->find($id) : null;

            return $r && (new \App\Support\RolloutRules($me))->clientSees($r->campaign, $r) ? route('client.campaign.roll', [$r->campaign, $r]) : null;
        }
        $see = new \App\Support\WorkAccess($me);   // only what this person may see (2026-11-25)

        return match ($type) {
            'confirm', 'project' => ($p = Project::find($id)) && $see->canOpenOverview($p) ? route('project', $p) : null,
            'campaign' => ($c = Campaign::find($id)) && $see->canOpenOverview($c) ? route('campaign', $c) : null,
            'roll' => ($r = Rollout::with('campaign')->find($id)) && $see->campaignVisible($r->campaign) ? route('campaign.roll', [$r->campaign, $r]) : null,
            'ftask' => ($f = \App\Models\FeatureTask::with('feature.campaign')->find($id)) ? self::featureTaskLink($f, $me, $see) : null,
            'task' => ($t = Task::with('project')->find($id)) && ($t->assignee_id === $me->id || $t->reviewer_id === $me->id || $see->projectVisible($t->project)) ? self::taskLink($t, $me, $act) : null,
            default => null,
        };
    }

    /** A campaign task: the person doing it opens it in My Tasks; everyone else on the campaign sees it in its brand task. */
    public static function featureTaskLink(\App\Models\FeatureTask $f, User $me, \App\Support\WorkAccess $see): ?string
    {
        $c = $f->feature?->campaign;
        if (! $c) {
            return null;
        }
        if ($f->assignee_id === $me->id && $me->hasPermission('mytasks')) {
            return route('my-tasks', ['ft' => $f->id]);
        }
        if (! $see->campaignVisible($c)) {
            return null;
        }
        $r = $f->rollout_id ? $f->rollout : $c->rollouts()->where('campaign_feature_id', $f->campaign_feature_id)->first();

        return ($r ? route('campaign.roll', [$c, $r]) : route('campaign', $c)).'?ft='.$f->id;
    }

    /** Your own task opens in My tasks; anyone else's in the project's Tasks tab. Both open the task's view, or the popup named by $act. */
    public static function taskLink(Task $t, User $me, string $act = ''): string
    {
        // clean paths, no ?query (2026-11-25): /my-tasks/{task}/accept or /projects/{p}/tasks/{task}/approve
        $a = in_array($act, TaskList::LINK_ACTS, true) ? ['accept' => 'accept', 'extDecide' => 'approve', 'update' => 'update'][$act] : null;

        return $t->assignee_id === $me->id
            ? route('my-tasks.task', array_filter(['task' => $t, 'act' => $a]))
            : route('project.task', array_filter(['project' => $t->project, 'task' => $t, 'act' => $a]));
    }

    private static function work(User $me): array
    {
        $me->loadMissing('role', 'employee');
        $out = [];
        // $act: the task popup to open straight away (accept, extDecide, update); '' = View task (user 2026-11-25)
        $add = function (string $kind, string $title, string $sub, string $lt, int $lid, int $n = 0, string $act = '') use (&$out) {
            $out[] = ['kind' => $kind, 'title' => $title, 'sub' => $sub, 'link' => [$lt, $lid, $act], 'n' => $n];
        };
        $days = fn ($d) => TimeReport::workDaysSince($d);
        $rules = new TaskRules($me);

        $projects = Project::with('members', 'opener')->where('status', 'active')->where('is_archived', false)->get();
        foreach ($projects as $p) {
            if ($w = $p->pendingFor($me)) {
                $add('act', 'Start project: '.$p->name, 'You are '.['pm' => 'a Project Manager', 'pic' => 'the PIC', 'designer' => 'a Designer'][$w].' · opened by '.($p->opener?->name ?? '–')
                    .' · '.self::d($p->start_date).' → '.self::d($p->end_date), 'confirm', $p->id, $days($p->opened_on));
            }
        }

        // a prerequisite I own that is not Done yet (user 2026-11-25): the work cannot start without it
        foreach (\App\Models\Prerequisite::where('owner_id', $me->id)->where('status', '!=', 'Done')->with('project', 'campaign')->get() as $pr) {
            $w = $pr->project ?? $pr->campaign;
            if (! $w || $w->status !== 'active' || $w->is_archived) {
                continue;
            }
            $add('act', 'Prerequisite to finish: '.$pr->item, $w->name.($pr->due_date ? ' · due '.self::d($pr->due_date) : '').' · mark it ready when it is done', $pr->project ? 'project' : 'campaign', $w->id);
        }

        $tasks = Task::with(['project.members', 'assignee.employee', 'reviewer', 'latestUpdate', 'pendingExtension.requester'])
            ->whereIn('project_id', $projects->pluck('id'))->where('status', '!=', TaskStatus::Done->value)->get();
        foreach ($tasks as $t) {
            $p = $t->project;
            if ($rules->canReview($t)) {
                $add('act', 'Review: '.$t->name, ($t->assignee?->name ?? '–').' sent it for review · '.$p->name, 'task', $t->id, $days($t->done_on), 'accept');
            }
            if ($rules->canDecideExtension($t)) {
                $x = $t->pendingExtension;
                $add('act', 'Extension asked: '.$t->name, ($x->requester?->name ?? '–').': +'.$x->days.' '.($x->days === 1 ? 'day' : 'days').' · '.trim($x->reason_type.': '.$x->details, ': '), 'task', $t->id, 0, 'extDecide');
            }
            if ($t->isFlagged() && $rules->canManage($t) && ! $rules->isMine($t)) {   // 🚩 (user 2026-11-25)
                $add('warn', 'Flagged: '.$t->name, trim(($t->blocked_category ?? '').' · '.($t->blocked_note ?? ''), ' ·'), 'task', $t->id, $days($t->blocked_since));
            }
            if ($rules->isMine($t) && $t->isOverdue()) {
                $late = -$t->daysLeft();
                $add('bad', 'Your task is overdue: '.$t->name, $late.' '.($late === 1 ? 'day' : 'days').' late · '.$p->name, 'task', $t->id);
            } elseif ($rules->isMine($t) && $t->status === TaskStatus::NotStarted && $t->daysLeft() <= 1) {
                $add('warn', 'Not started yet, due '.($t->daysLeft() === 0 ? 'today' : 'tomorrow').': '.$t->name, 'Write your first update when you begin · '.$p->name, 'task', $t->id);
            }
            if ($rules->isMine($t) && $t->noUpdateToday()) {
                $add('warn', "Write today's update: ".$t->name, 'No update yet today. Say what you did and drag the progress bar.', 'task', $t->id, 0, 'update');
            }
        }

        $rr = new RolloutRules($me);
        $soon = CarbonImmutable::today()->addDays(30)->endOfDay();
        Campaign::with(['members', 'rollouts.people', 'rollouts.brand'])->where('status', 'active')->where('is_archived', false)->get()
            ->filter(fn (Campaign $c) => $rr->canManage($c))
            ->each(function (Campaign $c) use ($add, $soon) {
                foreach ($c->rollouts as $r) {
                    if ($r->stage === 'Client testing' && $r->client_ok_at) {
                        $add('act', "Schedule go-live: {$r->title} · {$r->brand->label()}", 'The client approved it · '.$c->name, 'roll', $r->id);
                    }
                    if ($r->stage === 'To do' && $r->people->isEmpty() && $r->publish_at && $r->publish_at->lte($soon)) {
                        $add('warn', "Assign people: {$r->title} · {$r->brand->label()}", 'Go-live '.$r->publish_at->format('d/m/y H:i').' · '.$c->name, 'roll', $r->id);
                    }
                }
            });

        // P2 ladder: reviews and flags nobody has acted on go up the designations that take escalations
        $desig = \App\Models\Designation::of($me->employee?->level);
        if ($desig?->escalate_days) {
            foreach ($tasks as $t) {
                $items = [];
                if ($t->status === TaskStatus::InReview) {
                    $items[] = [$days($t->done_on), 'Review of '.$t->name, $t->reviewer];
                }
                if ($t->isFlagged()) {
                    $items[] = [$days($t->blocked_since), $t->name.' is flagged', $t->assignee];
                }
                foreach ($items as [$n, $what, $owner]) {
                    if (! $owner || $owner->id === $me->id || $n < $desig->escalate_days) {
                        continue;
                    }
                    if (! $desig->company_wide && ($t->assignee?->employee?->department_id === null || $t->assignee->employee->department_id !== $me->employee->department_id)) {
                        continue;
                    }
                    $add('bad', "Stuck {$n} working days: {$what}", "Waiting for {$owner->name} · {$t->project->name} · escalated to you", 'task', $t->id, $n);
                }
            }
        }

        return array_map(fn ($w) => $w['n'] >= \App\Models\Designation::firstEscalation() && ! str_starts_with($w['title'], 'Stuck')
            ? ['kind' => 'bad', 'sub' => $w['sub'].' · waiting '.$w['n'].' working days'] + $w : $w, $out);
    }

    private static function d($date): string
    {
        return $date ? $date->format('d/m/y') : '–';
    }

    /** The latest updates for the bell (mock myNotes, 40 shown). */
    public static function updates(User $me, int $take = 40): Collection
    {
        // read updates leave the list (user 2026-11-25): open one, or do what it asks, and it is gone
        return UserNotification::where('user_id', $me->id)->whereNull('read_at')->latest()->latest('id')->take($take)->get();
    }
}
