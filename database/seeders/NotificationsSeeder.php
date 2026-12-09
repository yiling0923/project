<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Notify;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Sample "Updates" so the bell starts with real content (mock js/notify.js seedNotes, owner 19/11/2026).
 * Demo data only. Updates older than 17/11/2026 are already read.
 */
class NotificationsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [];
        $add = function (array $to, string $kind, string $title, ?string $sub, string $lt, int $lid, string $when, ?int $by) use (&$rows) {
            $at = CarbonImmutable::parse($when);
            foreach (array_unique(array_filter($to)) as $uid) {
                if ($uid !== $by) {
                    $rows[] = ['user_id' => $uid, 'kind' => $kind, 'title' => mb_substr($title, 0, 200), 'sub' => $sub !== null ? mb_substr($sub, 0, 300) : null,
                        'link_type' => $lt, 'link_id' => $lid, 'read_at' => $at->lt('2026-11-17') ? $at : null, 'created_at' => $at, 'updated_at' => $at];
                }
            }
        };

        foreach (Task::with('project', 'assignee', 'reviewer')->get() as $t) {
            $p = $t->project;
            if ($t->status === TaskStatus::Rework) {
                $add([$t->assignee_id], 'bad', 'Returned for rework: '.$t->name, "{$p->name} · {$t->reviewer?->name} asked for changes", 'task', $t->id, '2026-11-18 16:40', $t->reviewer_id);
            }
            if ($t->status === TaskStatus::InReview) {
                $add([$t->reviewer_id], 'act', 'Ready for your review: '.$t->name, "{$t->assignee?->name} finished it · {$p->name}", 'task', $t->id, ($t->done_on?->toDateString() ?? '2026-11-17').' 17:05', $t->assignee_id);
            }
            if ($t->status === TaskStatus::Done && $t->accepted_by) {
                $add([$t->assignee_id], 'good', 'Your work was accepted: '.$t->name, $p->name, 'task', $t->id, ($t->accepted_on?->toDateString() ?? '2026-11-15').' 11:20', $t->accepted_by);
            }
            if ($t->created_on && $t->created_on->gte(today()->subDays(5)) && $t->status === TaskStatus::NotStarted) {
                $add([$t->assignee_id], 'act', 'You were given a task', "{$t->name} · {$p->name} · due {$t->due_date->format('d/m/Y')}", 'task', $t->id, $t->created_on->toDateString().' 10:15', $t->reviewer_id);
            }
        }

        $gm = Notify::level('GM');
        foreach (Project::with('members.user', 'opener')->where('opened_on', '>=', today()->subDays(14))->get() as $p) {
            $names = fn ($role) => $p->members->where('role', $role)->map(fn ($m) => $m->user?->name)->filter()->implode(', ');
            $add($gm, 'info', 'New project: '.$p->name, 'Opened by '.($p->opener?->name ?? '–')." · PM: {$names('pm')} · PIC: {$names('pic')}", 'project', $p->id, $p->opened_on->toDateString().' 09:30', $p->opened_by);
        }

        $minh = User::where('username', 'orchid.minhanh')->value('id');
        foreach (Campaign::with('members')->get() as $c) {
            $add($c->members->whereIn('role', ['pm', 'pic'])->pluck('user_id')->all(), 'info', 'Requirements updated: '.$c->name,
                'Minh Anh updated the requirements (version 2) · Lucky Spin · Neko89 (VN)', 'campaign', $c->id, '2026-11-02 14:20', $minh);
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            UserNotification::insert($chunk);
        }
    }
}
