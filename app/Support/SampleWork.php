<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Rollout;
use App\Models\RolloutLog;
use App\Models\Task;
use App\Models\TaskExtension;
use App\Models\TaskTimeLog;
use App\Models\TaskUpdate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Imports a sample of projects and campaigns with their full history (user 2026-12-01), e.g. database/samples/christmas-2026.json.
 * Global Settings › Data › Sample data, or `php artisan pms:sample`.
 *
 * The file names people by username and brands by name + region, so it works on any database that has those people,
 * clients and brands (import them first with DataPackage). check() does the whole import in a transaction and rolls it back.
 * A project or campaign whose name already exists is refused (nothing is overwritten).
 * Each task gets its "Task added / Started / Submitted / Accepted / Flagged / Returned / Extension" history and a work
 * time log from its dates, like a task that was really worked on.
 */
class SampleWork
{
    public const FORMAT = 'pms-sample';

    /** @var array<string,int> */
    private array $uid = [];

    /** @var list<string> */
    private array $errors = [];

    private array $counts = ['projects' => 0, 'milestones' => 0, 'tasks' => 0, 'campaigns' => 0, 'brand_tasks' => 0];

    public static function read(string $json): array
    {
        $s = json_decode($json, true);
        if (! is_array($s) || ($s['format'] ?? null) !== self::FORMAT) {
            return [null, 'This is not a PMS sample file.'];
        }

        return [$s, null];
    }

    public static function bundled(): string
    {
        return database_path('samples/christmas-2026.json');
    }

    public function check(array $s): array
    {
        DB::beginTransaction();
        try {
            return $this->run($s);
        } finally {
            DB::rollBack();
        }
    }

    public function import(array $s): array
    {
        DB::beginTransaction();
        try {
            $r = $this->run($s);
            $r['errors'] ? DB::rollBack() : DB::commit();

            return $r + ['saved' => ! $r['errors']];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function run(array $s): array
    {
        $this->errors = [];
        $this->counts = array_map(fn () => 0, $this->counts);
        $this->uid = DB::table('users')->pluck('id', 'username')->all();

        // everything the file needs must be there first
        $missing = collect($s['needs']['people'] ?? [])->reject(fn ($u) => isset($this->uid[$u]))->values();
        if ($missing->isNotEmpty()) {
            $this->errors[] = 'People not found (import Employees and Clients first): '.$missing->implode(', ').'.';
        }
        foreach ($s['needs']['clients'] ?? [] as $c) {
            Client::where('name', $c)->exists() || $this->errors[] = "Client not found: {$c}.";
        }
        foreach ($s['needs']['brands'] ?? [] as [$b, $r]) {
            Brand::where('name', $b)->where('region', $r)->exists() || $this->errors[] = "Brand not found: {$b} ({$r}).";
        }
        foreach ($s['projects'] ?? [] as $p) {
            Project::where('name', $p['name'])->exists() && $this->errors[] = "A project named \"{$p['name']}\" already exists. Delete or rename it first.";
        }
        foreach ($s['campaigns'] ?? [] as $c) {
            Campaign::where('name', $c['name'])->exists() && $this->errors[] = "A campaign named \"{$c['name']}\" already exists. Delete or rename it first.";
        }
        if ($this->errors) {
            return ['counts' => $this->counts, 'errors' => $this->errors];
        }

        foreach ($s['projects'] ?? [] as $p) {
            $this->project($p);
        }
        foreach ($s['campaigns'] ?? [] as $c) {
            $this->campaign($c);
        }

        return ['counts' => $this->counts, 'errors' => $this->errors];
    }

    /* ------------------------------------------------------------------ helpers */

    private function id(?string $username): ?int
    {
        if ($username === null || $username === '' || $username === 'ext') {
            return null;
        }
        if (! isset($this->uid[$username])) {
            $this->errors[] = "Unknown person: {$username}.";

            return null;
        }

        return $this->uid[$username];
    }

    private static function at(?string $v): ?Carbon
    {
        return $v ? Carbon::parse($v) : null;
    }

    private function log(?Project $p, ?Campaign $c, ?Task $t, ?string $by, string $action, string $detail, ?string $at, ?string $reason = null): void
    {
        $when = self::at($at) ?? now();
        ActivityLog::forceCreate(['project_id' => $p?->id, 'campaign_id' => $c?->id, 'task_id' => $t?->id, 'user_id' => $this->id($by),
            'action' => $action, 'detail' => $detail, 'reason' => $reason, 'created_at' => $when, 'updated_at' => $when]);
    }

    /** prerequisites, links, requirement links: shared by projects and campaigns */
    private function workItems(Project|Campaign $w, array $x): void
    {
        foreach ($x['prerequisites'] ?? [] as $q) {
            $ext = ($q['owner'] ?? 'ext') === 'ext';
            $w->prerequisites()->create(['item' => $q['item'], 'owner_id' => $ext ? null : $this->id($q['owner']), 'owner_label' => $ext ? 'External / client' : null,
                'due_date' => $q['due'] ?? null, 'status' => $q['status'] ?? 'Pending', 'note' => $q['note'] ?? null]);
        }
        foreach ($x['links'] ?? [] as $l) {
            $w->links()->create(['kind' => $l['kind'], 'url' => $l['url'], 'added_by' => $this->id($l['by'] ?? null), 'added_on' => $l['on'] ?? null]);
        }
        foreach ($x['requirements'] ?? [] as $r) {
            $w->requirements()->create(['kind' => 'link', 'note' => $r['note'], 'url' => $r['url'], 'added_by' => $this->id($r['by'] ?? null), 'added_on' => $r['on'] ?? null]);
        }
    }

    /* ------------------------------------------------------------------ projects */

    private function project(array $x): void
    {
        $client = Client::where('name', $x['client'] ?? '')->first();
        $p = Project::create([
            'name' => $x['name'], 'client_id' => $client?->id, 'client_name' => $x['client'] ?? null, 'description' => $x['description'] ?? null,
            'departments' => $x['departments'] ?? [], 'stage' => $x['stage'] ?? 1, 'dev_stage' => $x['dev_stage'] ?? 0, 'status' => $x['status'] ?? 'active',
            'priority' => $x['priority'] ?? 'normal', 'start_date' => $x['start_date'] ?? null, 'end_date' => $x['end_date'] ?? null,
            'opened_by' => $this->id($x['opened_by'] ?? null), 'opened_on' => $x['opened_on'] ?? null,
            'template_id' => isset($x['template']) ? ProjectTemplate::where('name', $x['template'])->value('id') : null,
        ]);
        $this->counts['projects']++;
        foreach (['pm', 'pic'] as $role) {
            foreach ($x['members'][$role] ?? [] as [$u, $conf]) {
                $p->members()->create(['user_id' => $this->id($u), 'role' => $role, 'confirmation' => $conf]);
            }
        }
        foreach ($x['members']['designer'] ?? [] as $u) {
            $p->members()->create(['user_id' => $this->id($u), 'role' => 'designer', 'confirmation' => 'accepted']);
        }
        $this->workItems($p, $x);

        $groups = [];
        foreach ($x['milestones'] ?? [] as $m) {
            $ms = Milestone::create(['project_id' => $p->id, 'name' => $m['name'], 'due_date' => $m['due'], 'owner_id' => $this->id($m['owner'] ?? null),
                'stage_index' => $m['stage'] ?? 0, 'finished_on' => $m['finished_on'] ?? null]);
            $this->counts['milestones']++;
            foreach ($m['tasks'] ?? [] as $t) {
                if (isset($t['group'])) {
                    $groups[$t['group']] ??= 'g'.substr(md5($p->id.$t['group']), 0, 12);
                }
                $this->task($p, $ms, $t, isset($t['group']) ? $groups[$t['group']] : null);
            }
        }
        foreach ($x['activity'] ?? [] as $a) {
            $this->log($p, null, null, $a['by'] ?? null, $a['action'], $a['detail'] ?? '', $a['at'] ?? null, $a['reason'] ?? null);
        }
    }

    private function task(Project $p, Milestone $m, array $t, ?string $group): void
    {
        $status = TaskStatus::from($t['status']);
        $started = self::at($t['started_at'] ?? null);
        $submitted = self::at($t['submitted_at'] ?? null);
        $done = $status === TaskStatus::Done;
        $flag = $t['flag'] ?? null;
        $task = Task::create([
            'project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $this->id($t['assignee']), 'reviewer_id' => $this->id($t['pic']),
            'name' => $t['name'], 'status' => $status, 'priority' => $t['priority'] ?? 'normal',
            'progress' => $t['progress'] ?? match ($status) { TaskStatus::Done, TaskStatus::InReview => 100, TaskStatus::NotStarted => 0, TaskStatus::Rework => 90, default => 50 },
            'due_date' => $t['due'], 'created_on' => $t['created'] ?? $p->opened_on,
            'started_on' => $started?->toDateString(), 'started_at' => $started,
            'submitted_at' => $submitted, 'done_on' => $submitted?->toDateString(),
            'accepted_by' => $done ? $this->id($t['pic']) : null, 'accepted_on' => $done ? ($t['accepted_on'] ?? $submitted?->toDateString()) : null,
            'rework_count' => $t['rework'] ?? 0, 'group_key' => $group,
        ] + ($flag ? ['blocked_category' => $flag['category'], 'blocked_note' => $flag['note'], 'blocked_since' => $flag['since'], 'blocked_by' => $this->id($flag['by'])] : []));
        $this->counts['tasks']++;

        if ($started) {
            // the clock: one work stretch from the start to the (last) submit, or still running
            TaskTimeLog::create(['task_id' => $task->id, 'user_id' => $this->id($t['assignee']), 'kind' => TaskTimeLog::WORK,
                'started_at' => $started, 'ended_at' => in_array($status, [TaskStatus::Done, TaskStatus::InReview], true) ? $submitted : null]);
        }
        foreach ($t['updates'] ?? [] as [$at, $by, $pct, $note, $kind]) {
            $when = self::at($at);
            TaskUpdate::forceCreate(['task_id' => $task->id, 'user_id' => $this->id($by), 'progress' => $pct, 'note' => $note, 'kind' => $kind ?? 'update', 'created_at' => $when, 'updated_at' => $when]);
            if ($kind === 'return') {
                [$cause, $why] = array_pad(explode(': ', preg_replace('/^Returned for rework: /', '', $note), 2), 2, '');
                $this->log($p, null, $task, $by, 'Returned for rework', "{$t['name']} · ".rtrim($cause, '.'), $at, $why ?: null);
            }
        }
        foreach ($t['extensions'] ?? [] as $e) {
            TaskExtension::forceCreate(['task_id' => $task->id, 'requested_by' => $this->id($e['by']), 'days' => $e['days'], 'reason_type' => $e['reason_type'],
                'details' => $e['details'], 'old_due_date' => $e['old_due'], 'new_due_date' => $e['new_due'], 'status' => $e['status'],
                'decided_by' => $this->id($e['decided_by'] ?? null), 'decided_at' => self::at($e['decided_at'] ?? null),
                'created_at' => self::at($e['at'] ?? null) ?? now(), 'updated_at' => self::at($e['decided_at'] ?? $e['at'] ?? null) ?? now()]);
            $nice = Carbon::parse($e['new_due'])->format('d/m/y');
            $this->log($p, null, $task, $e['by'], 'Extension requested', "{$t['name']} · +{$e['days']} days → {$nice}", $e['at'] ?? null, $e['details']);
            if ($e['status'] === 'Approved') {
                $this->log($p, null, $task, $e['decided_by'] ?? null, 'Extension approved', "{$t['name']} · +{$e['days']} days → {$nice}", $e['decided_at'] ?? null);
            }
        }

        $created = ($t['created'] ?? $p->opened_on?->toDateString()).' 11:00';
        $this->log($p, null, $task, $t['pic'], 'Task added', "{$t['name']} · ".($task->assignee?->name ?? '').' · due '.Carbon::parse($t['due'])->format('d/m/y'), $created);
        if ($started) {
            $this->log($p, null, $task, $t['assignee'], 'Started', $t['name'], $started->toDateTimeString());
        }
        if ($submitted && in_array($status, [TaskStatus::Done, TaskStatus::InReview], true)) {
            $this->log($p, null, $task, $t['assignee'], 'Submitted for review', $t['name'], $submitted->toDateTimeString());
        }
        if ($done) {
            $this->log($p, null, $task, $t['pic'], 'Work accepted', $t['name'], ($t['accepted_on'] ?? $submitted?->toDateString()).' 17:40');
        }
        if ($flag) {
            $this->log($p, null, $task, $flag['by'], 'Flagged', "{$t['name']} · {$flag['category']}", $flag['since'].' 11:20', $flag['note']);
        }
    }

    /* ------------------------------------------------------------------ campaigns */

    private function campaign(array $x): void
    {
        $c = Campaign::create(['name' => $x['name'], 'description' => $x['description'] ?? null, 'start_date' => $x['start_date'] ?? null, 'end_date' => $x['end_date'] ?? null,
            'status' => $x['status'] ?? 'active', 'priority' => $x['priority'] ?? 'normal', 'opened_by' => $this->id($x['opened_by'] ?? null), 'opened_on' => $x['opened_on'] ?? null]);
        $this->counts['campaigns']++;
        foreach ($x['members'] ?? [] as [$u, $role]) {
            $c->members()->create(['user_id' => $this->id($u), 'role' => $role]);
        }
        $brand = fn ($n, $r) => Brand::where('name', $n)->where('region', $r)->first();
        foreach ($x['brands'] ?? [] as $b) {
            $c->campaignBrands()->create(['brand_id' => $brand($b['brand'], $b['region'])->id, 'go_live_at' => $b['go_live_at'] ?? null, 'deadline_at' => $b['deadline_at'] ?? null]);
        }
        $features = [];
        foreach ($x['features'] ?? [] as $n) {
            $features[$n] = $c->features()->create(['name' => $n]);
        }
        $this->workItems($c, $x);

        foreach ($x['brand_tasks'] ?? [] as $r) {
            $b = $brand($r['brand'], $r['region']);
            $roll = Rollout::create([
                'campaign_id' => $c->id, 'campaign_feature_id' => $features[$r['feature']]->id, 'brand_id' => $b->id, 'pic_id' => $this->id($r['pic'] ?? null),
                'title' => $r['title'] ?? $r['feature'], 'stage' => $r['stage'], 'publish_at' => $r['publish_at'] ?? null,
                'staging_url' => $r['staging_url'] ?? null, 'live_url' => $r['live_url'] ?? null, 'lived_at' => $r['lived_at'] ?? null,
                'hold_since' => $r['hold_since'] ?? null, 'note' => $r['note'] ?? null,
                'client_ok_by' => $this->id($r['client_ok']['by'] ?? null), 'client_ok_at' => $r['client_ok']['at'] ?? null,
            ]);
            $this->counts['brand_tasks']++;
            $roll->people()->sync(collect($r['people'] ?? [])->map(fn ($u) => $this->id($u))->filter()->all());
            $fields = null;
            foreach ($r['requirements'] ?? [] as $v => $req) {
                $fields = array_merge($fields ?? ($x['requirement_sets'][$req['set']] ?? []), $req['change'] ?? []);
                $when = self::at($req['at']);
                $roll->requirements()->forceCreate(['version' => $v + 1, 'user_id' => $this->id($req['by']), 'fields' => $fields, 'created_at' => $when, 'updated_at' => $when]);
            }
            foreach ($r['logs'] ?? [] as [$at, $by, $text]) {
                $when = self::at($at);
                RolloutLog::forceCreate(['rollout_id' => $roll->id, 'user_id' => $this->id($by), 'text' => $text, 'created_at' => $when, 'updated_at' => $when]);
            }
        }
        foreach ($x['activity'] ?? [] as $a) {
            $this->log(null, $c, null, $a['by'] ?? null, $a['action'], $a['detail'] ?? '', $a['at'] ?? null, $a['reason'] ?? null);
        }
    }
}
