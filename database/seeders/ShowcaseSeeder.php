<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Rollout;
use App\Models\RolloutLog;
use App\Models\Task;
use App\Models\TaskExtension;
use App\Models\TaskTimeLog;
use App\Models\TaskUpdate;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Showcase data for Projects & Campaigns (user 2026-11-25): clears every project and campaign, then builds a clean,
 * professional set that shows every feature — one project per stage (Waiting to start → Preparation → Foundation →
 * Features → Integration → Testing → Launch and close, plus On hold), milestones with flags, rework, in review, overdue,
 * done, extension requests, Bring forward, and two campaigns with brand tasks in every stage.
 * People, Organization, System, Company (templates), Clients and My profile are not touched.
 * Dates are counted from the day it runs, so the examples always look current.
 *
 *   php artisan db:seed --class=ShowcaseSeeder --force
 */
class ShowcaseSeeder extends Seeder
{
    private Carbon $today;

    /** @var array<string, User> */
    private array $u = [];

    public function run(): void
    {
        $this->today = Carbon::today();
        foreach (User::with('employee')->get() as $x) {
            $this->u[$x->name] = $x;
        }
        DB::transaction(function () {
            $this->clear();
            $this->projects();
            $this->campaigns();
        });
    }

    /* ======================================================================= helpers */

    private function d(int $days): Carbon
    {
        return $this->today->copy()->addDays($days);
    }

    private function at(int $days, string $time = '10:00'): Carbon
    {
        return Carbon::parse($this->d($days)->toDateString().' '.$time);
    }

    private function id(string $name): ?int
    {
        return $this->u[$name]->id ?? null;
    }

    private function client(string $name): ?Client
    {
        return Client::where('name', $name)->first();
    }

    private function log(?Project $p, ?Campaign $c, ?Task $t, string $by, string $action, string $detail, int $day, string $time = '10:00', ?string $reason = null): void
    {
        $at = $this->at($day, $time);
        ActivityLog::forceCreate(['project_id' => $p?->id, 'campaign_id' => $c?->id, 'task_id' => $t?->id, 'user_id' => $this->id($by),
            'action' => $action, 'detail' => $detail, 'reason' => $reason, 'created_at' => $at, 'updated_at' => $at]);
    }

    private function note(string $to, string $kind, string $title, string $sub, string $type, int $id, int $day, string $time = '10:00', bool $read = false): void
    {
        if (! $this->id($to)) {
            return;
        }
        $at = $this->at($day, $time);
        UserNotification::forceCreate(['user_id' => $this->id($to), 'kind' => $kind, 'title' => $title, 'sub' => $sub, 'link_type' => $type, 'link_id' => $id,
            'read_at' => $read ? $at : null, 'created_at' => $at, 'updated_at' => $at]);
    }

    /* ======================================================================= clear */

    /** Every project and campaign with everything under it (child tables go with them: foreign keys cascade). */
    private function clear(): void
    {
        $pids = Project::pluck('id')->all();
        $cids = Campaign::pluck('id')->all();
        DB::table('activity_logs')->where(fn ($q) => $q->whereIn('project_id', $pids)->orWhereIn('campaign_id', $cids))->delete();
        DB::table('user_notifications')->whereIn('link_type', ['task', 'project', 'campaign', 'roll', 'confirm'])->delete();
        Project::whereIn('id', $pids)->get()->each->delete();
        Campaign::whereIn('id', $cids)->get()->each->delete();
    }

    /* ======================================================================= projects */

    private function project(array $x): Project
    {
        $p = Project::create([
            'name' => $x['name'], 'client_id' => $this->client($x['client'])?->id, 'client_name' => $x['client'], 'description' => $x['desc'],
            'departments' => $x['depts'], 'stage' => $x['stage'], 'dev_stage' => $x['dev'] ?? 0, 'status' => $x['status'] ?? 'active',
            'priority' => $x['pri'] ?? 'normal', 'start_date' => $this->d($x['start']), 'end_date' => $this->d($x['end']),
            'opened_by' => $this->id($x['opener']), 'opened_on' => $this->d($x['opened']),
            'template_id' => isset($x['tpl']) ? ProjectTemplate::where('name', $x['tpl'])->value('id') : null,
        ] + ($x['extra'] ?? []));
        foreach ($x['pm'] as $n => $c) {
            $p->members()->create(['user_id' => $this->id($n), 'role' => 'pm', 'confirmation' => $c]);
        }
        foreach ($x['pic'] as $n => $c) {
            $p->members()->create(['user_id' => $this->id($n), 'role' => 'pic', 'confirmation' => $c]);
        }
        foreach ($x['designer'] ?? [] as $n) {
            $p->members()->create(['user_id' => $this->id($n), 'role' => 'designer', 'confirmation' => 'accepted']);
        }
        foreach ($x['pre'] ?? [] as [$item, $owner, $due, $status]) {
            $p->prerequisites()->create(['item' => $item, 'owner_id' => $owner === 'ext' ? null : $this->id($owner), 'owner_label' => $owner === 'ext' ? 'External / client' : null,
                'due_date' => $this->d($due), 'status' => $status]);
        }
        foreach ($x['links'] ?? [] as $kind => $url) {
            $p->links()->create(['kind' => $kind, 'url' => $url, 'added_by' => $this->id($x['opener']), 'added_on' => $this->d(-3)]);
        }
        foreach ($x['reqs'] ?? [] as [$note, $url]) {
            $p->requirements()->create(['kind' => 'link', 'note' => $note, 'url' => $url, 'added_by' => $this->id($x['opener']), 'added_on' => $this->d($x['opened'])]);
        }
        $this->log($p, null, null, $x['opener'], 'Created', $x['name'].' · '.$x['client'], $x['opened'], '09:30');
        if ($x['stage'] >= 3) {
            $starter = array_key_first($x['pm']);
            $this->log($p, null, null, $starter, 'Started', "by {$starter} (Project Manager) · Waiting to start → Planning", $x['opened'], '14:00');
        }

        return $p;
    }

    private function milestone(Project $p, string $name, int $stage, int $due, string $owner): Milestone
    {
        return Milestone::create(['project_id' => $p->id, 'name' => $name, 'due_date' => $this->d($due), 'owner_id' => $this->id($owner), 'stage_index' => $stage]);
    }

    /**
     * One task with a believable history. $s: status; $o: options
     *   due, created, started, done (submitted), accepted, pct, rework, flag [cause, note, day, by], ups [[day, by, pct, note]], group, mins
     */
    private function task(Project $p, Milestone $m, string $name, string $who, string $pic, TaskStatus $s, array $o = []): Task
    {
        $started = $o['started'] ?? ($s === TaskStatus::NotStarted ? null : -6);
        $done = $o['done'] ?? (in_array($s, [TaskStatus::InReview, TaskStatus::Done], true) ? -1 : null);
        $t = Task::create([
            'project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $this->id($who), 'reviewer_id' => $this->id($pic), 'name' => $name,
            'status' => $s, 'priority' => $o['pri'] ?? 'normal',
            'progress' => $o['pct'] ?? match ($s) { TaskStatus::Done, TaskStatus::InReview => 100, TaskStatus::NotStarted => 0, TaskStatus::Rework => 90, default => 50 },
            'due_date' => $this->d($o['due']), 'created_on' => $this->d($o['created'] ?? -10),
            'started_on' => $started !== null ? $this->d($started) : null, 'started_at' => $started !== null ? $this->at($started, '10:15') : null,
            'submitted_at' => $done !== null ? $this->at($done, '16:30') : null, 'done_on' => $done !== null ? $this->d($done) : null,
            'accepted_by' => $s === TaskStatus::Done ? $this->id($pic) : null, 'accepted_on' => $s === TaskStatus::Done ? $this->d($o['accepted'] ?? $done ?? 0) : null,
            'rework_count' => $o['rework'] ?? 0, 'group_key' => $o['group'] ?? null,
        ] + (isset($o['flag']) ? ['blocked_category' => $o['flag'][0], 'blocked_note' => $o['flag'][1], 'blocked_since' => $this->d($o['flag'][2]), 'blocked_by' => $this->id($o['flag'][3])] : []));

        // time on the clock: a work stretch from the start to the submit (or still running)
        if ($started !== null) {
            TaskTimeLog::create(['task_id' => $t->id, 'user_id' => $this->id($who), 'kind' => TaskTimeLog::WORK,
                'started_at' => $this->at($started, '10:15'), 'ended_at' => $done !== null ? $this->at($done, '16:30') : null]);
        }
        foreach ($o['ups'] ?? [] as [$day, $by, $pct, $note, $kind]) {
            $at = $this->at($day, '17:20');
            TaskUpdate::forceCreate(['task_id' => $t->id, 'user_id' => $this->id($by), 'progress' => $pct, 'note' => $note, 'kind' => $kind ?? 'update', 'created_at' => $at, 'updated_at' => $at]);
        }
        $this->log($p, null, $t, $pic, 'Task added', "{$name} · {$who} · due ".$this->d($o['due'])->format('d/m/y'), $o['created'] ?? -10, '11:00');
        if ($started !== null) {
            $this->log($p, null, $t, $who, 'Started', $name, $started, '10:15');
        }
        if ($done !== null) {
            $this->log($p, null, $t, $who, 'Submitted for review', $name, $done, '16:30');
        }
        if ($s === TaskStatus::Done) {
            $this->log($p, null, $t, $pic, 'Work accepted', $name, $o['accepted'] ?? $done ?? 0, '17:40');
        }
        if (isset($o['flag'])) {
            $this->log($p, null, $t, $o['flag'][3], 'Flagged', "{$name} · {$o['flag'][0]}", $o['flag'][2], '11:20', $o['flag'][1]);
        }

        return $t;
    }

    private function projects(): void
    {
        $pre = fn (array $extra = []) => array_merge([
            ['Signed quotation and scope', 'ext', -8, 'Done'],
            ['Brand guide and logo files', 'ext', -5, 'Done'],
        ], $extra);

        /* ---- 1. Waiting to start ------------------------------------------------------------- */
        $p = $this->project(['name' => 'Neko89 Member Portal Revamp', 'client' => 'Orchid Lane Holdings', 'stage' => 1,
            'desc' => 'A new member portal for Neko89: sign-in, profile, deposit history and VIP levels, on the new design system.',
            'depts' => ['Front End', 'Back End'], 'start' => 5, 'end' => 75, 'opened' => -1, 'opener' => 'Joe Ho', 'tpl' => 'Website build',
            'pm' => ['Joe Ho' => 'accepted'], 'pic' => ['Tee Chien Yap' => 'pending'], 'designer' => ['Aaron Tan'],
            'pre' => [['Signed quotation and scope', 'ext', 3, 'Pending'], ['Access to the current portal', 'ext', 4, 'Pending'], ['Design system files', 'Aaron Tan', 6, 'In progress']],
            'reqs' => [['Current member portal', 'https://www.neko89.example/member'], ['Scope document (shared drive)', 'https://drive.example.com/neko89-portal-scope']]]);
        $this->note('Tee Chien Yap', 'act', 'You were chosen as a PIC', 'Neko89 Member Portal Revamp · opened by Joe Ho', 'confirm', $p->id, -1, '09:35');
        $this->note('Aaron Tan', 'info', 'You were added as a Designer', 'Neko89 Member Portal Revamp', 'project', $p->id, -1, '09:35');

        /* ---- 2. Preparation ------------------------------------------------------------------ */
        $p = $this->project(['name' => 'B789 Payment Gateway Upgrade', 'client' => 'Orchid Lane Holdings', 'stage' => 3, 'pri' => 'urgent',
            'desc' => 'Move B789 deposits and withdrawals to the new payment provider, with automatic reconciliation.',
            'depts' => ['Back End'], 'start' => -4, 'end' => 45, 'opened' => -6, 'opener' => 'Ee Xin',
            'pm' => ['Ee Xin' => 'accepted'], 'pic' => ['Gan Siong Yi' => 'accepted'],
            'pre' => $pre([['Payment provider sandbox account', 'ext', 2, 'In progress'], ['Firewall whitelist for the provider', 'Gan Siong Yi', 3, 'Pending']]),
            'reqs' => [['Provider API documentation', 'https://docs.payprovider.example/api/v3']]]);
        $m1 = $this->milestone($p, 'Requirements and API access signed off', 0, 4, 'Gan Siong Yi');
        $m2 = $this->milestone($p, 'Sandbox connection working', 1, 16, 'Gan Siong Yi');
        $this->milestone($p, 'Deposits and withdrawals live on staging', 2, 32, 'Gan Siong Yi');
        $this->milestone($p, 'Integration with the wallet and reports', 3, 38, 'Gan Siong Yi');
        $this->milestone($p, 'Client testing signed off', 4, 42, 'Gan Siong Yi');
        $this->milestone($p, 'Live on production', 5, 45, 'Gan Siong Yi');
        $this->task($p, $m1, 'Collect payment provider API documents', 'Gary', 'Gan Siong Yi', TaskStatus::InProgress, ['due' => 3, 'started' => -3, 'pct' => 60,
            'ups' => [[-3, 'Gary', 20, 'Read the deposit and withdrawal APIs', null], [-1, 'Gary', 60, 'Listed every field we need to map; waiting for the refund API page', null]]]);
        $t = $this->task($p, $m1, 'Confirm sandbox credentials with the client', 'Kai Seng (KS)', 'Gan Siong Yi', TaskStatus::InProgress, ['due' => 4, 'started' => -2, 'pct' => 30,
            'flag' => ['Waiting for the client', 'Orchid Lane has not sent the sandbox merchant ID yet. Asked twice by email.', -1, 'Kai Seng (KS)'],
            'ups' => [[-2, 'Kai Seng (KS)', 30, 'Requested the sandbox merchant ID from Orchid Lane', null]]]);
        $this->note('Gan Siong Yi', 'warn', 'Flagged: '.$t->name, 'Kai Seng (KS) · Waiting for the client', 'task', $t->id, -1, '11:20');
        $this->note('Ee Xin', 'warn', 'Flagged: '.$t->name, 'Kai Seng (KS) · Waiting for the client', 'task', $t->id, -1, '11:20');
        $t = $this->task($p, $m1, 'Write the integration plan', 'Yu Hang', 'Gan Siong Yi', TaskStatus::InReview, ['due' => 2, 'started' => -4, 'done' => 0,
            'ups' => [[-3, 'Yu Hang', 50, 'Drafted the flow for deposits', null], [0, 'Yu Hang', 100, 'Submitted for review: plan covers deposits, withdrawals, refunds and daily reconciliation', 'submit']]]);
        $this->note('Gan Siong Yi', 'act', 'Ready for your review: '.$t->name, 'Yu Hang finished it · B789 Payment Gateway Upgrade', 'task', $t->id, 0, '16:30');
        $this->task($p, $m2, 'Connect to the sandbox and run test deposits', 'Gary', 'Gan Siong Yi', TaskStatus::NotStarted, ['due' => 14]);
        $this->task($p, $m2, 'Map provider error codes to our messages', 'Adam Koh', 'Gan Siong Yi', TaskStatus::NotStarted, ['due' => 15]);

        /* ---- 3. Foundation — Preparation finished 5 days early: "Bring forward" shows ------- */
        $p = $this->project(['name' => 'EU9 VN Affiliate Dashboard', 'client' => 'Silver Junk Entertainment', 'stage' => 4, 'dev' => 0,
            'desc' => 'A dashboard for EU9 Vietnam affiliates: sign-ups, deposits and commission per day, with CSV export.',
            'depts' => ['Back End', 'Front End'], 'start' => -14, 'end' => 40, 'opened' => -16, 'opener' => 'Joe Ho',
            'pm' => ['Joe Ho' => 'accepted'], 'pic' => ['Rex' => 'accepted'],
            'pre' => $pre([['Affiliate list export from the client', 'ext', -2, 'Done']])]);
        $m1 = $this->milestone($p, 'Data sources agreed', 0, 2, 'Rex');
        $m2 = $this->milestone($p, 'Database and API skeleton', 1, 12, 'Rex');
        $this->milestone($p, 'Dashboard screens', 2, 26, 'Rex');
        $this->milestone($p, 'Connected to live affiliate data', 3, 30, 'Rex');
        $this->milestone($p, 'Testing with the VN team', 4, 34, 'Rex');
        $this->milestone($p, 'Dashboard live', 5, 38, 'Rex');
        $this->task($p, $m1, 'List the data the dashboard needs', 'Chris', 'Rex', TaskStatus::Done, ['due' => 1, 'started' => -9, 'done' => -4, 'accepted' => -3,
            'ups' => [[-6, 'Chris', 60, 'Listed sign-ups, deposits and commission sources', null], [-4, 'Chris', 100, 'Submitted for review: data list agreed with the client', 'submit']]]);
        $this->task($p, $m1, 'Agree the commission formula with the client', 'Yu Hang', 'Rex', TaskStatus::Done, ['due' => 2, 'started' => -8, 'done' => -4, 'accepted' => -3]);
        $this->log($p, null, null, 'Rex', 'Stage moved', 'Preparation → Foundation · every milestone in Preparation is done', -3, '17:45');
        $this->task($p, $m2, 'Design the database tables', 'Chris', 'Rex', TaskStatus::InProgress, ['due' => 6, 'started' => -2, 'pct' => 40,
            'ups' => [[-1, 'Chris', 40, 'Affiliates, clicks and daily totals tables drafted', null]]]);
        $this->task($p, $m2, 'Set up the API project', 'Adam Koh', 'Rex', TaskStatus::NotStarted, ['due' => 0, 'created' => -3]);   // due today, not started
        $this->task($p, $m2, 'Import the affiliate list', 'Zhong Lin', 'Rex', TaskStatus::NotStarted, ['due' => 9]);

        /* ---- 4. Features — flag, rework, overdue, extension request ------------------------- */
        $p = $this->project(['name' => 'E9 Mobile App 2.0', 'client' => 'Silver Junk Entertainment', 'stage' => 4, 'dev' => 1,
            'desc' => 'Version 2 of the E9 app for Android and iOS: OTP login, wallet, promotions and push notifications.',
            'depts' => ['Mobile', 'Back End'], 'start' => -35, 'end' => 30, 'opened' => -38, 'opener' => 'Ee Xin',
            'pm' => ['Ee Xin' => 'accepted'], 'pic' => ['Nicholas' => 'accepted'], 'designer' => ['Designer partner A'],
            'pre' => $pre([['App store developer accounts', 'ext', -20, 'Done']])]);
        $m0 = $this->milestone($p, 'Scope and screens agreed', 0, -25, 'Nicholas');
        $m1 = $this->milestone($p, 'App skeleton and API connection', 1, -12, 'Nicholas');
        $m2 = $this->milestone($p, 'Login, wallet and promotions screens', 2, 6, 'Nicholas');
        $m3 = $this->milestone($p, 'Design hand-off for promotions', 2, -2, 'Nicholas');
        $this->milestone($p, 'Payments connected', 3, 18, 'Nicholas');
        $this->milestone($p, 'Testing on iOS and Android', 4, 23, 'Nicholas');
        $this->milestone($p, 'App store release', 5, 28, 'Nicholas');
        $this->task($p, $m0, 'Agree the screen list', 'Szen Yew', 'Nicholas', TaskStatus::Done, ['due' => -26, 'started' => -33, 'done' => -27]);
        $this->task($p, $m1, 'Create the app skeleton', 'Mei Yi', 'Nicholas', TaskStatus::Done, ['due' => -14, 'started' => -24, 'done' => -15]);
        $this->task($p, $m1, 'Connect the app to the API', 'Jonathan', 'Nicholas', TaskStatus::Done, ['due' => -12, 'started' => -22, 'done' => -13]);
        $this->log($p, null, null, 'Nicholas', 'Stage moved', 'Foundation → Features · every milestone in Foundation is done', -12, '17:50');
        $t = $this->task($p, $m2, 'Wallet screen', 'Szen Yew', 'Nicholas', TaskStatus::InProgress, ['due' => -3, 'started' => -9, 'pct' => 70, 'pri' => 'urgent',
            'flag' => ['Waiting for another team', 'The balance API from Back End returns old values. Cannot finish the wallet until it is fixed.', -2, 'Szen Yew'],
            'ups' => [[-7, 'Szen Yew', 40, 'Wallet layout done', null], [-4, 'Szen Yew', 70, 'Deposit and withdraw buttons connected', null]]]);
        $this->note('Nicholas', 'warn', 'Flagged: '.$t->name, 'Szen Yew · Waiting for another team', 'task', $t->id, -2, '11:20');
        $this->note('Ee Xin', 'warn', 'Flagged: '.$t->name, 'Szen Yew · Waiting for another team', 'task', $t->id, -2, '11:20');
        $t = $this->task($p, $m2, 'Promotions list', 'Mei Yi', 'Nicholas', TaskStatus::Rework, ['due' => 2, 'started' => -8, 'rework' => 2, 'pct' => 90,
            'ups' => [[-6, 'Mei Yi', 100, 'Submitted for review: promotions list with filters', 'submit'], [-5, 'Nicholas', 90, 'Returned for rework: Does not match the requirement. Filters must stay after going back.', 'return'],
                [-3, 'Mei Yi', 100, 'Submitted for review: filters now stay', 'submit'], [-2, 'Nicholas', 90, 'Returned for rework: Bugs found. Pull to refresh shows duplicates.', 'return']]]);
        $this->log($p, null, $t, 'Nicholas', 'Returned for rework', 'Promotions list · Bugs found', -2, '15:10', 'Pull to refresh shows duplicates.');
        $this->note('Mei Yi', 'bad', 'Returned for rework: Promotions list', 'Bugs found · Pull to refresh shows duplicates.', 'task', $t->id, -2, '15:10');
        $t = $this->task($p, $m2, 'Login with OTP', 'Jonathan', 'Nicholas', TaskStatus::InProgress, ['due' => 1, 'started' => -6, 'pct' => 55,
            'ups' => [[-4, 'Jonathan', 35, 'OTP screen done', null], [-1, 'Jonathan', 55, 'SMS provider sends codes; still need resend and timeout', null]]]);
        TaskExtension::create(['task_id' => $t->id, 'requested_by' => $this->id('Jonathan'), 'days' => 3, 'reason_type' => 'Dependency late / incomplete',
            'details' => 'The SMS provider account was only ready yesterday, so resend and timeout could not be tested earlier.', 'old_due_date' => $this->d(1), 'new_due_date' => $this->d(4), 'status' => 'Pending']);
        $this->log($p, null, $t, 'Jonathan', 'Extension requested', 'Login with OTP · +3 days → '.$this->d(4)->format('d/m/y'), -1, '17:30', 'The SMS provider account was only ready yesterday.');
        $this->note('Nicholas', 'act', 'Extension asked: Login with OTP', 'Jonathan · +3 days → '.$this->d(4)->format('d/m/y'), 'task', $t->id, -1, '17:30');
        $this->task($p, $m2, 'Push notifications', 'Szen Yew', 'Nicholas', TaskStatus::NotStarted, ['due' => 5]);
        $this->task($p, $m3, 'Promotion banner sizes from the designer', 'Mei Yi', 'Nicholas', TaskStatus::InProgress, ['due' => -2, 'started' => -5, 'pct' => 50]);   // overdue milestone

        /* ---- 5. Integration — in review, approved extension, shared task, carried over ---- */
        $p = $this->project(['name' => 'EU9 SG Booking System', 'client' => 'Merlion Reach Pte Ltd', 'stage' => 4, 'dev' => 2,
            'desc' => 'Online booking for EU9 Singapore VIP events: calendar, payment and email confirmations.',
            'depts' => ['Front End', 'Back End'], 'start' => -50, 'end' => 20, 'opened' => -52, 'opener' => 'Joe Ho',
            'pm' => ['Joe Ho' => 'accepted'], 'pic' => ['Jeff Yeoh' => 'accepted'], 'designer' => ['Aaron Tan'],
            'pre' => $pre(), 'links' => ['staging' => 'https://staging.eu9sg-booking.example']]);
        $m0 = $this->milestone($p, 'Booking rules agreed', 0, -40, 'Jeff Yeoh');
        $m1 = $this->milestone($p, 'Calendar and rooms data', 1, -26, 'Jeff Yeoh');
        $m2 = $this->milestone($p, 'Booking pages', 2, -6, 'Jeff Yeoh');
        $m3 = $this->milestone($p, 'Booking engine and payments connected', 3, 7, 'Jeff Yeoh');
        $this->milestone($p, 'Testing with the SG team', 4, 12, 'Jeff Yeoh');
        $this->milestone($p, 'Booking system live', 5, 17, 'Jeff Yeoh');
        $this->task($p, $m0, 'Write the booking rules', 'KY', 'Jeff Yeoh', TaskStatus::Done, ['due' => -41, 'started' => -48, 'done' => -42]);
        $this->task($p, $m1, 'Calendar data feed', 'AK', 'Jeff Yeoh', TaskStatus::Done, ['due' => -27, 'started' => -38, 'done' => -28]);
        $this->task($p, $m2, 'Room picker page', 'KY', 'Jeff Yeoh', TaskStatus::Done, ['due' => -8, 'started' => -20, 'done' => -9]);
        $this->task($p, $m2, 'Booking summary page', 'Sin Yee', 'Jeff Yeoh', TaskStatus::InProgress, ['due' => -6, 'started' => -12, 'pct' => 80]);   // carried over, late
        $this->log($p, null, null, 'Jeff Yeoh', 'Stage moved', 'Features → Integration · every milestone in Features is done', -7, '17:30');
        $t = $this->task($p, $m3, 'Booking calendar connected to the engine', 'KY', 'Jeff Yeoh', TaskStatus::InReview, ['due' => 3, 'started' => -6, 'done' => 0,
            'ups' => [[-3, 'KY', 60, 'Availability loads from the engine', null], [0, 'KY', 100, 'Submitted for review: availability and holds work on staging', 'submit']]]);
        $this->note('Jeff Yeoh', 'act', 'Ready for your review: '.$t->name, 'KY finished it · EU9 SG Booking System', 'task', $t->id, 0, '16:30');
        $t = $this->task($p, $m3, 'Payment page', 'AK', 'Jeff Yeoh', TaskStatus::InReview, ['due' => 4, 'started' => -7, 'done' => -1]);
        TaskExtension::create(['task_id' => $t->id, 'requested_by' => $this->id('AK'), 'days' => 2, 'reason_type' => 'Technical issue', 'details' => 'The payment widget needed a new library version.',
            'old_due_date' => $this->d(2), 'new_due_date' => $this->d(4), 'status' => 'Approved', 'decided_by' => $this->id('Jeff Yeoh'), 'decided_at' => $this->at(-4, '11:00')]);
        $this->log($p, null, $t, 'Jeff Yeoh', 'Extension approved', 'Payment page · +2 days → '.$this->d(4)->format('d/m/y'), -4, '11:00');
        $this->note('Jeff Yeoh', 'act', 'Ready for your review: '.$t->name, 'AK finished it · EU9 SG Booking System', 'task', $t->id, -1, '16:30');
        $g = 'g'.Str::lower(Str::random(12));
        $this->task($p, $m3, 'Email confirmations', 'Ivan', 'Jeff Yeoh', TaskStatus::InProgress, ['due' => 5, 'started' => -3, 'pct' => 40, 'group' => $g]);
        $this->task($p, $m3, 'Email confirmations', 'Sin Yee', 'Jeff Yeoh', TaskStatus::InReview, ['due' => 5, 'started' => -3, 'done' => 0, 'group' => $g]);

        /* ---- 6. Testing ---------------------------------------------------------------------- */
        $p = $this->project(['name' => '77W Promotion Engine', 'client' => 'Merlion Reach Pte Ltd', 'stage' => 4, 'dev' => 3,
            'desc' => 'Rules engine for 77W promotions: eligibility, rewards and limits, managed from the back office.',
            'depts' => ['Back End'], 'start' => -60, 'end' => 12, 'opened' => -62, 'opener' => 'Ee Xin',
            'pm' => ['Ee Xin' => 'accepted'], 'pic' => ['Gan Siong Yi' => 'accepted'],
            'pre' => $pre(), 'links' => ['staging' => 'https://staging.77w-promo.example']]);
        $ms = [];
        foreach ([['Rules agreed', 0, -50], ['Engine core', 1, -35], ['Back office screens', 2, -20], ['Connected to the game wallet', 3, -9], ['User acceptance testing with the client', 4, 6]] as [$n, $i, $due]) {
            $ms[$i] = $this->milestone($p, $n, $i, $due, 'Gan Siong Yi');
        }
        $this->milestone($p, 'Live and handed over', 5, 11, 'Gan Siong Yi');
        $this->task($p, $ms[0], 'Write the promotion rules', 'Chris', 'Gan Siong Yi', TaskStatus::Done, ['due' => -51, 'started' => -58, 'done' => -52]);
        $this->task($p, $ms[1], 'Eligibility checks', 'Gary', 'Gan Siong Yi', TaskStatus::Done, ['due' => -36, 'started' => -48, 'done' => -37]);
        $this->task($p, $ms[1], 'Reward limits', 'Yu Hang', 'Gan Siong Yi', TaskStatus::Done, ['due' => -35, 'started' => -46, 'done' => -36]);
        $this->task($p, $ms[2], 'Promotion setup screen', 'Adam Koh', 'Gan Siong Yi', TaskStatus::Done, ['due' => -21, 'started' => -33, 'done' => -22]);
        $this->task($p, $ms[3], 'Wallet top-up on reward', 'Kai Seng (KS)', 'Gan Siong Yi', TaskStatus::Done, ['due' => -10, 'started' => -19, 'done' => -11]);
        $this->log($p, null, null, 'Gan Siong Yi', 'Stage moved', 'Integration → Testing · every milestone in Integration is done', -10, '17:30');
        $this->task($p, $ms[4], 'Test case list for the client', 'Chris', 'Gan Siong Yi', TaskStatus::Done, ['due' => 0, 'started' => -6, 'done' => -3]);
        $this->task($p, $ms[4], 'Fix issues from round 1', 'Gary', 'Gan Siong Yi', TaskStatus::InReview, ['due' => 3, 'started' => -3, 'done' => 0]);
        $this->task($p, $ms[4], 'Load test 1,000 players', 'Zhong Lin', 'Gan Siong Yi', TaskStatus::InProgress, ['due' => 4, 'started' => -2, 'pct' => 60]);

        /* ---- 7. Launch and close — every milestone done: "Close project" shows ---------------- */
        $p = $this->project(['name' => 'DJ8 Website Relaunch', 'client' => 'Straits Play Sdn Bhd', 'stage' => 4, 'dev' => 4,
            'desc' => 'New DJ8 Malaysia website on WordPress: new theme, faster pages and the promotion calendar.',
            'depts' => ['WordPress'], 'start' => -70, 'end' => 2, 'opened' => -72, 'opener' => 'Joe Ho',
            'pm' => ['Joe Ho' => 'accepted'], 'pic' => ['Wong Wei Yee' => 'accepted'], 'designer' => ['Designer partner A'],
            'pre' => $pre(), 'links' => ['staging' => 'https://staging.dj8.example', 'live' => 'https://www.dj8.example'],
            'extra' => ['live_on' => $this->d(-2)]]);
        foreach ([['Sitemap and content agreed', 0, -60, 'James'], ['Theme installed', 1, -45, 'Yi Ling'], ['All pages built', 2, -25, 'Tang Sheng'], ['Promotion calendar connected', 3, -14, 'James'],
            ['Client sign-off on staging', 4, -6, 'Yi Ling'], ['Go live and hand over', 5, -1, 'Tang Sheng']] as [$n, $i, $due, $who]) {
            $m = $this->milestone($p, $n, $i, $due, 'Wong Wei Yee');
            $this->task($p, $m, $n, $who, 'Wong Wei Yee', TaskStatus::Done, ['due' => $due, 'started' => $due - 9, 'done' => $due - 1]);
        }
        $this->log($p, null, null, 'Wong Wei Yee', 'Stage moved', 'Testing → Launch and close · every milestone in Testing is done', -6, '17:30');

        /* ---- 8. On hold ---------------------------------------------------------------------- */
        $p = $this->project(['name' => 'EU9 MY Loyalty App', 'client' => 'Straits Play Sdn Bhd', 'stage' => 4, 'dev' => 0, 'status' => 'paused', 'pri' => 'low',
            'desc' => 'Loyalty points app for EU9 Malaysia members.', 'depts' => ['Mobile'], 'start' => -20, 'end' => 60, 'opened' => -22, 'opener' => 'Ee Xin',
            'pm' => ['Ee Xin' => 'accepted'], 'pic' => ['Nicholas' => 'accepted'], 'pre' => $pre(),
            'extra' => ['hold_since' => $this->d(-5), 'hold_category' => 'Client asked to pause', 'hold_note' => 'Straits Play is changing its loyalty rules. Restart when the new rules are signed.', 'hold_until' => $this->d(14)]]);
        $m0 = $this->milestone($p, 'Loyalty rules agreed', 0, -12, 'Nicholas');
        $m1 = $this->milestone($p, 'Points API', 1, 10, 'Nicholas');
        $this->milestone($p, 'Member screens', 2, 25, 'Nicholas');
        $this->milestone($p, 'Connected to the loyalty wallet', 3, 38, 'Nicholas');
        $this->milestone($p, 'Testing with the MY team', 4, 48, 'Nicholas');
        $this->milestone($p, 'Loyalty app live', 5, 58, 'Nicholas');
        $this->task($p, $m0, 'Write the points rules', 'Szen Yew', 'Nicholas', TaskStatus::Done, ['due' => -13, 'started' => -18, 'done' => -14]);
        $this->task($p, $m1, 'Points balance API', 'Jonathan', 'Nicholas', TaskStatus::InProgress, ['due' => 8, 'started' => -7, 'pct' => 30]);
        $this->log($p, null, null, 'Ee Xin', 'Put on hold', 'Client asked to pause · until '.$this->d(14)->format('d/m/y'), -5, '15:00', 'Straits Play is changing its loyalty rules.');
    }

    /* ======================================================================= campaigns */

    private function campaigns(): void
    {
        $brand = fn (string $n, string $r) => Brand::where('name', $n)->where('region', $r)->first();
        $contact = fn (string $client) => ClientContact::whereHas('client', fn ($q) => $q->where('name', $client))->value('user_id');

        /* ---- Christmas Event 2026: brand tasks in every stage -------------------------------- */
        $c = Campaign::create(['name' => 'Christmas Event 2026', 'description' => 'Christmas and New Year events for the Vietnam brands of Orchid Lane and Silver Junk. Each brand goes live on the date agreed with its client.',
            'start_date' => $this->d(-20), 'end_date' => $this->d(40), 'status' => 'active', 'priority' => 'normal', 'opened_by' => $this->id('Joe Ho'), 'opened_on' => $this->d(-22)]);
        foreach ([['Joe Ho', 'pm'], ['Wong Wei Yee', 'pic'], ['Aaron Tan', 'designer']] as [$n, $role]) {
            $c->members()->create(['user_id' => $this->id($n), 'role' => $role]);
        }
        $B = ['N' => $brand('Neko89', 'VN'), 'B' => $brand('B789', 'VN'), 'H' => $brand('H5', 'VN'), 'E' => $brand('EU9', 'VN'), 'E9' => $brand('E9', 'VN')];
        foreach ($B as $k => $b) {
            $c->campaignBrands()->create(['brand_id' => $b->id, 'go_live_at' => $this->at(in_array($k, ['N', 'B', 'H'], true) ? 20 : 24), 'deadline_at' => $this->at(in_array($k, ['N', 'B', 'H'], true) ? 17 : 21, '18:00')]);
        }
        $F = [];
        foreach (['Attendance Map', 'Lucky Spin', 'Christmas Gift Box', 'Turnover Leaderboard'] as $n) {
            $F[$n] = $c->features()->create(['name' => $n]);
        }
        $req = ['objective' => 'Bring players back every day of December and raise deposits in the last two weeks.',
            'mechanics' => 'Players log in each day to open one box on the map. Seven boxes in a row unlock the gift box.',
            'period' => '1/12 10:00 – 31/12 23:59 (GMT+7)', 'rewards' => 'Daily: 5,000 VND free credit. Gift box: 200,000 VND. Budget 80,000,000 VND.',
            'audience' => 'All members level 2 and above', 'languages' => 'Vietnamese and English', 'assets' => 'Banners 1920×600 and 750×400, icons in the shared folder.', 'notes' => 'One reward per player per day.'];
        // [feature, brand, stage, go-live day, people, requirements by client?, client approved?]
        $rows = [
            ['Attendance Map', 'N', 'Live', -3, ['James', 'Aaron Tan'], true, true],
            ['Attendance Map', 'B', 'Scheduled', 3, ['Yi Ling'], true, true],
            ['Attendance Map', 'H', 'Client testing', 6, ['Tang Sheng'], true, false],
            ['Attendance Map', 'E', 'In progress', 9, ['James'], true, false],
            ['Lucky Spin', 'N', 'In progress', 10, ['Yi Ling', 'Aaron Tan'], true, false],
            ['Lucky Spin', 'B', 'To do', 12, [], false, false],
            ['Lucky Spin', 'E9', 'On hold', 14, ['Tang Sheng'], true, false],
            ['Christmas Gift Box', 'N', 'Client testing', 7, ['James'], true, false],
            ['Christmas Gift Box', 'H', 'To do', 15, [], false, false],
            ['Christmas Gift Box', 'E9', 'In progress', 16, ['Low Chon Wai'], true, false],
            ['Turnover Leaderboard', 'B', 'To do', 18, [], false, false],
            ['Turnover Leaderboard', 'E', 'To do', 20, [], true, false],
        ];
        foreach ($rows as [$f, $k, $stage, $day, $who, $hasReq, $ok]) {
            $client = in_array($k, ['N', 'B', 'H'], true) ? 'Orchid Lane Holdings' : 'Silver Junk Entertainment';
            $r = Rollout::create(['campaign_id' => $c->id, 'campaign_feature_id' => $F[$f]->id, 'brand_id' => $B[$k]->id, 'pic_id' => $this->id('Wong Wei Yee'),
                'title' => $f, 'stage' => $stage, 'publish_at' => $this->at($day),
                'staging_url' => in_array($stage, ['Client testing', 'Scheduled', 'Live'], true) ? 'https://staging.'.Str::slug($B[$k]->name).'.example/xmas' : null,
                'live_url' => $stage === 'Live' ? 'https://www.'.Str::slug($B[$k]->name).'.example/xmas' : null,
                'lived_at' => $stage === 'Live' ? $this->at($day) : null,
                'hold_since' => $stage === 'On hold' ? $this->d(-2) : null, 'note' => $stage === 'On hold' ? 'Waiting for the client to confirm the reward budget.' : null,
                'client_ok_by' => $ok ? $contact($client) : null, 'client_ok_at' => $ok ? $this->at(-2, '15:00') : null]);
            $r->people()->sync(collect($who)->map(fn ($n) => $this->id($n))->filter()->all());
            if ($hasReq && ($by = $contact($client))) {
                $r->requirements()->forceCreate(['version' => 1, 'user_id' => $by, 'fields' => $req, 'created_at' => $this->at(-10, '11:00'), 'updated_at' => $this->at(-10, '11:00')]);
            }
            RolloutLog::forceCreate(['rollout_id' => $r->id, 'user_id' => $this->id('Joe Ho'), 'text' => 'Created', 'created_at' => $this->at(-22), 'updated_at' => $this->at(-22)]);
            if ($stage !== 'To do') {
                RolloutLog::forceCreate(['rollout_id' => $r->id, 'user_id' => $this->id('Wong Wei Yee'), 'text' => 'To do → '.$stage, 'created_at' => $this->at(-2), 'updated_at' => $this->at(-2)]);
            }
            if ($stage === 'To do') {
                $this->note('Wong Wei Yee', 'act', "Assign people: {$f} · ".$B[$k]->label(), 'Go-live '.$this->at($day)->format('d/m/y H:i').' · Christmas Event 2026', 'roll', $r->id, -1);
            }
        }
        $this->log(null, $c, null, 'Joe Ho', 'Created', 'Christmas Event 2026 · 4 features · 12 brand tasks', -22);

        /* ---- Lunar New Year 2027: just started ---------------------------------------------- */
        $c = Campaign::create(['name' => 'Lunar New Year 2027', 'description' => 'Lunar New Year events for the Singapore and Malaysia brands of Merlion Reach and Straits Play.',
            'start_date' => $this->d(30), 'end_date' => $this->d(95), 'status' => 'active', 'priority' => 'normal', 'opened_by' => $this->id('Ee Xin'), 'opened_on' => $this->d(-1)]);
        foreach ([['Ee Xin', 'pm'], ['Tee Chien Yap', 'pic'], ['Designer partner A', 'designer']] as [$n, $role]) {
            $c->members()->create(['user_id' => $this->id($n), 'role' => $role]);
        }
        $B = ['S' => $brand('EU9', 'SG'), 'W' => $brand('77W', 'SG'), 'M' => $brand('EU9', 'MY'), 'D' => $brand('DJ8', 'MY')];
        foreach ($B as $b) {
            $c->campaignBrands()->create(['brand_id' => $b->id, 'go_live_at' => $this->at(60), 'deadline_at' => $this->at(56, '18:00')]);
        }
        foreach (['Red Envelope Rain', 'Lucky Draw', 'Daily Check-in'] as $n) {
            $fe = $c->features()->create(['name' => $n]);
            foreach ($B as $k => $b) {
                $started = $n === 'Red Envelope Rain' && in_array($k, ['S', 'W'], true);
                $r = Rollout::create(['campaign_id' => $c->id, 'campaign_feature_id' => $fe->id, 'brand_id' => $b->id, 'pic_id' => $this->id('Tee Chien Yap'),
                    'title' => $n, 'stage' => $started ? 'In progress' : 'To do', 'publish_at' => $this->at(60)]);
                if ($started) {
                    $r->people()->sync(array_filter([$this->id('Ivan'), $this->id('KY')]));
                }
                RolloutLog::forceCreate(['rollout_id' => $r->id, 'user_id' => $this->id('Ee Xin'), 'text' => 'Created', 'created_at' => $this->at(-1), 'updated_at' => $this->at(-1)]);
            }
        }
        $this->log(null, $c, null, 'Ee Xin', 'Created', 'Lunar New Year 2027 · 3 features · 12 brand tasks', -1);
        $this->note('Tee Chien Yap', 'act', 'Ee Xin added Red Envelope Rain for EU9 (SG), 77W (SG), EU9 (MY), DJ8 (MY)', 'Add members to start · Lunar New Year 2027', 'campaign', $c->id, -1);
    }
}
