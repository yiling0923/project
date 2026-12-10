<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Model;

/**
 * The bell's "Updates" (mock js/notify.js notify + fanout): who hears about what.
 * Nobody is told about their own action.
 */
class Notify
{
    /** @param  int|array<int|null>  $to  user ids */
    public static function send(int|array $to, string $kind, string $title, ?string $sub, ?string $linkType, ?int $linkId, ?User $by): void
    {
        $ids = array_values(array_unique(array_filter((array) $to)));
        $now = now();
        $rows = [];
        foreach ($ids as $id) {
            if ($id !== $by?->id) {
                $rows[] = ['user_id' => $id, 'kind' => $kind, 'title' => mb_substr($title, 0, 200), 'sub' => $sub !== null ? mb_substr($sub, 0, 300) : null,
                    'link_type' => $linkType, 'link_id' => $linkId, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        if ($rows) {
            UserNotification::insert($rows);
        }
    }

    /**
     * Task actions everyone on the task hears about (user 2026-11-25): the person doing it, its PIC, the project's PMs and
     * Designers. Whoever has to act gets the action's own message (e.g. "Ready for your review"); the others get an info copy.
     */
    public const TASK_EVENTS = ['Task added', 'Submitted for review', 'Work accepted', 'Returned for rework', 'Reassigned', 'Due date changed',
        'Task edited', 'Extension requested', 'Extension approved', 'Extension rejected', 'Delay recorded', 'Flagged', 'Flag cleared',
        'Started', 'Rework started', 'Progress update', 'Reopened'];

    /** @return int[] assignee, PIC (reviewer), the project's PMs and Designers */
    public static function taskPeople(Model $x, Task $t): array
    {
        $x->loadMissing('members');

        return array_values(array_unique(array_filter([$t->assignee_id, $t->reviewer_id,
            ...$x->members->whereIn('role', ['pm', 'designer'])->where('confirmation', '!=', 'declined')->pluck('user_id')->all()])));
    }

    /** The info copy for the task's people who did not get a message of their own. */
    public static function taskInfo(Model $x, Task $t, string $action, array $already, ?User $by, string $sub = ''): void
    {
        $rest = array_diff(self::taskPeople($x, $t), array_filter($already));
        if ($rest) {
            self::send($rest, 'info', ($by?->name ?? 'System').' · '.$action.': '.$t->name, trim($x->name.($sub !== '' ? ' · '.$sub : '')), 'task', $t->id, $by);
        }
    }

    /**
     * Prerequisites still open (user 2026-11-25): the project / campaign cannot start until they are Done, so each owner is
     * asked to finish theirs and mark it ready. One reminder per owner and item a day. Returns how many were sent.
     */
    public static function prerequisiteReminder(Model $x, ?User $by): int
    {
        $x->loadMissing('prerequisites');
        $n = 0;
        foreach ($x->prerequisites->where('status', '!=', 'Done') as $r) {
            $n += self::prerequisiteTo($x, $r, $by) ? 1 : 0;
        }

        return $n;
    }

    /** Tell the owner of one prerequisite (a new one, a new owner, or a reminder): it shows in the bell and pops out next to it. */
    public static function prerequisiteTo(Model $x, \App\Models\Prerequisite $r, ?User $by): bool
    {
        $kind = $x instanceof Campaign ? 'campaign' : 'project';
        if ($r->status === 'Done' || ! $r->owner_id || $r->owner_id === $by?->id) {
            return false;
        }
        $title = 'Prerequisite to finish: '.$r->item;
        $sent = UserNotification::where('user_id', $r->owner_id)->where('title', $title)->where('link_type', $kind)->where('link_id', $x->id)
            ->whereNull('read_at')->where('created_at', '>=', today())->exists();
        if ($sent) {
            return false;
        }
        self::send($r->owner_id, 'act', $title, $x->name.($r->due_date ? ' · due '.$r->due_date->format('d/m/y') : '').' · it cannot start until this is Done. Finish it, then mark it ready.', $kind, $x->id, $by);

        return true;
    }
    /** The old assignee / PIC after a task moved to someone else (user 2026-11-25). */
    public static function movedAway(array $ids, Task $t, string $what, ?User $by): void
    {
        $t->loadMissing('project');
        $rest = array_diff(array_filter($ids), [$t->assignee_id, $t->reviewer_id]);
        if ($rest) {
            self::send($rest, 'info', 'Task moved: '.$t->name, $what.' · '.$t->project?->name, 'task', $t->id, $by);
        }
    }

    /** @return int[] users with that designation (GM, CEO) */
    public static function level(string $lv): array
    {
        return User::where('is_active', true)->whereHas('employee', fn ($e) => $e->where('level', $lv))->pluck('id')->all();
    }

    /** Active people whose designation gets this kind of project news. */
    public static function news(array $kinds): array
    {
        $codes = \App\Models\Designation::ladder()->filter(fn ($d) => in_array($d->project_news, $kinds, true))->keys()->all();

        return $codes ? User::where('is_active', true)->whereHas('employee', fn ($e) => $e->whereIn('level', $codes))->pluck('id')->all() : [];
    }

    /** Mock fanout(x, action, detail, reason, t, by). */
    public static function fanout(Model $x, string $action, string $detail, ?string $reason, ?Task $t, ?User $by): void
    {
        $camp = $x instanceof Campaign;
        $kind = $camp ? 'campaign' : 'project';
        $name = $x->name;
        $x->loadMissing('members');
        $team = $x->members->whereIn('role', ['pm', 'pic'])->pluck('user_id')->all();
        $involved = array_merge($team, [$x->opened_by], $x->members->where('role', 'designer')->pluck('user_id')->all());
        $workers = $camp
            ? $x->rollouts()->with('people')->get()->flatMap(fn ($r) => $r->people->pluck('id'))->all()
            : $x->tasks()->where('status', '!=', 'Done')->pluck('assignee_id')->all();
        $why = $reason ? ' · '.$reason : '';
        $byName = $by?->name ?? 'System';
        $after = fn () => preg_replace('/^[^·]*· /', '', $detail);
        $send = fn ($to, $k, $title, $sub, $lt = null, $lid = null) => self::send($to, $k, $title, $sub, $lt ?? $kind, $lid ?? $x->id, $by);
        $sent = [];   // who already got this action's own message (the rest of the task's people get an info copy)
        $sendT = function ($to, $k, $title, $sub) use ($t, $by, &$sent) {
            if ($t) {
                $sent = array_merge($sent, (array) $to);
                self::send($to, $k, $title, $sub, 'task', $t->id, $by);
            }
        };
        // project news by designation (Organization › Designations › "Project news"): all = the GM, completed = the CEO by default
        $gm = fn () => self::news(['all']);

        switch ($action) {
            case 'Created':
                if (! $camp) {
                    /** @var Project $x */
                    // the project starts by itself now (user 2026-12-09): the people chosen are told it is theirs and has started.
                    // Somebody still "pending" (a project from before) is asked to confirm as before.
                    foreach (['pm' => 'You were chosen as a Project Manager', 'pic' => 'You were chosen as a PIC', 'designer' => 'You were chosen as a Designer', 'member' => 'You were added to the team'] as $role => $title) {
                        $of = $x->members->where('role', $role);
                        $send($of->where('confirmation', 'pending')->pluck('user_id')->all(), 'act', $title,
                            "{$name} · opened by {$byName}. Please confirm or decline.", 'confirm');
                        $send($of->where('confirmation', '!=', 'pending')->pluck('user_id')->all(), 'info', $title,
                            "{$name} · opened by {$byName}. It has started: add the milestones first, then the tasks.");
                    }
                } else {
                    $send($team, 'info', 'New campaign: '.$name, "Opened by {$byName}");
                }
                $send($gm(), 'info', "New {$kind}: {$name}", "Opened by {$byName}".($detail !== '' ? ' · '.$detail : ''));
                break;
            // a task was started / its rework started / progress moved (user 2026-11-25: every task action shows in the bell)
            case 'Started': case 'Rework started':
                if ($t) {
                    $sendT([$t->reviewer_id], 'info', "{$byName} ".($action === 'Started' ? 'started' : 'started the rework on').': '.$t->name, $name);
                    break;
                }
                $send($x->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id')->all(), 'good', "{$byName} started {$name}", 'Planning can begin · '.$detail);
                break;
            case 'Confirmed': $send([$x->opened_by], 'good', "{$byName} confirmed {$name}", $detail);
                break;
            case 'Declined': $send([$x->opened_by, ...$gm()], 'bad', "{$byName} declined {$name}", $reason ?: $detail);
                break;
            case 'Put on hold': $send([...$involved, ...$workers, ...$gm()], 'warn', "On hold: {$name}", $detail.$why);
                break;
            case 'Restarted': $send([...$involved, ...$workers], 'good', "Restarted: {$name}", $detail);
                break;
            case 'Archived': $send([...$involved, ...$workers, ...$gm()], 'bad', "Archived: {$name}", $detail.$why);
                break;
            case 'Restored from the Archive': $send([...$involved, ...$gm()], 'good', "Restored: {$name}", $reason ?: $detail);
                break;
            case 'Completed': $send([...$involved, ...$workers, ...self::news(['all', 'completed'])], 'good', "Completed: {$name}", $detail);
                break;
            case 'Edited': case 'People & roles updated': case 'Members updated':
                $send($involved, 'info', ($camp ? 'Campaign' : 'Project')." updated: {$name}", $detail.$why);
                break;
            case 'Stage changed': case 'Stage finished early': $send([...$involved, ...$workers], 'info', 'Next stage: '.$name, $detail);
                break;
            case 'Milestone added': case 'Milestone edited': case 'Milestone moved':
                $send($team, 'info', "{$action}: {$name}", $detail.$why);
                break;
            case 'Task added':
                if ($t) {
                    $sendT([$t->assignee_id], 'act', $t->priority === 'urgent' ? 'You were given an URGENT task' : 'You were given a task', "{$t->name} · {$name} · due {$t->due_date->format('d/m/y')}");
                    $sendT([$t->reviewer_id], 'info', 'You will review a task', "{$t->name} ({$t->assignee?->name}) · {$name}");
                }
                break;
            case 'Submitted for review': $sendT([$t?->reviewer_id], 'act', 'Ready for your review: '.$t?->name, "{$byName} finished it · {$name}");
                break;
            case 'Work accepted': $sendT([$t?->assignee_id], 'good', 'Your work was accepted: '.$t?->name, $name);
                break;
            case 'Returned for rework': $sendT([$t?->assignee_id], 'bad', 'Returned for rework: '.$t?->name, $after().$why);
                break;
            case 'Reassigned': $t && $sendT([$t->assignee_id], 'act', 'You were given a task', "{$t->name} · {$name} · due {$t->due_date->format('d/m/y')}");
                break;
            case 'Progress update': $sendT([$t?->reviewer_id], 'info', "{$byName} updated progress: {$t?->name}", $after().$why);
                break;
            case 'Task edited':
                // a new assignee hears "you were given a task"; a new PIC hears they will review it
                if ($t && str_contains($detail, 'assignee:')) {
                    $sendT([$t->assignee_id], 'act', 'You were given a task', "{$t->name} · {$name} · due {$t->due_date->format('d/m/y')}");
                }
                if ($t && str_contains($detail, 'PIC:')) {
                    $sendT([$t->reviewer_id], 'info', 'You will review a task', "{$t->name} ({$t->assignee?->name}) · {$name}");
                }
                $sendT(array_diff([$t?->assignee_id], $sent), 'warn', "{$action}: {$t?->name}", $after().$why);
                break;
            case 'Due date changed': $sendT([$t?->assignee_id], 'warn', "{$action}: {$t?->name}", $after().$why);
                break;
            case 'Extension requested': $sendT([$t?->reviewer_id, ...$team], 'act', 'Extension asked: '.$t?->name, "{$byName} · ".$after().$why);
                break;
            case 'Extension approved': $sendT([$t?->assignee_id], 'good', 'Extension approved: '.$t?->name, $after());
                break;
            case 'Extension rejected': $sendT([$t?->assignee_id], 'bad', 'Extension rejected: '.$t?->name, $reason ?: $detail);
                break;
            case 'Delay recorded':
                $t ? $sendT($team, 'warn', 'Delay recorded: '.$t->name, $detail.$why) : $send($team, 'warn', 'Delay recorded: '.$name, $detail.$why);
                break;
            // 🚩 a problem was raised (user 2026-11-25): PM + PIC, and the assignee when a lead flags their task
            case 'Flagged': $sendT([...$team, $t?->assignee_id], 'warn', 'Flagged: '.$t?->name, "{$byName} · ".$after().$why);
                break;
            case 'Flag cleared': $sendT([...$team, $t?->assignee_id], 'good', 'Problem solved: '.$t?->name, "{$byName} · ".$after());
                break;
            case 'Reopened':
                $t ? $sendT([$t->assignee_id], 'warn', 'Reopened: '.$t->name, $reason ?: $name) : $send($involved, 'info', 'Reopened: '.$name, $reason ?: $detail);
                break;
            case 'Brand task moved': $send([...$team, ...$workers], 'info', "{$name}: {$detail}", "by {$byName}");
                break;
            case 'Client approved': $send($team, 'good', 'Client approved: '.explode(' · ', $detail)[0], "{$name} · ready to schedule");
                break;
            case 'Requirements updated': $send([...$team, ...$workers], 'info', 'Requirements updated: '.$name, $detail);
                break;
        }
        if ($t && in_array($action, self::TASK_EVENTS, true)) {
            self::taskInfo($x, $t, $action, $sent, $by, $after());
        }
    }
}
