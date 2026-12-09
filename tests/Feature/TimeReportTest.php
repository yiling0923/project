<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TimeReport;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Work › Time report (mock js/time.js), 2026-11-22. "Today" is the mock's 19/11/26 (Thursday), 15:00. */
class TimeReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-19 15:00:00'));
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function task(string $name, string $who): Task
    {
        return Task::where('name', $name)->where('assignee_id', $this->user($who)->id)->firstOrFail();
    }

    private function names($c): array
    {
        return $c->instance()->people->pluck('n')->all();
    }

    private function person($c, string $name): array
    {
        return $c->instance()->people->firstWhere('n', $name);
    }

    public function test_everyone_scope_for_ceo_gm_and_system_admin(): void
    {
        foreach (['ahfa', 'leon.ong', 'tang'] as $boss) {
            $this->actingAs($this->user($boss));
            $c = Livewire::test(TimeReport::class);
            $this->assertSame(1, $c->instance()->level);
            // every person with a started task, A→Z; not-started tasks (Szen Yew, Ah Fa, Gan Siong Yi) are not in the report
            $this->assertSame(['Ee Xin', 'Gary', 'Ivan', 'Jeff Yeoh', 'Joe Ho', 'Kai Seng (KS)', 'KY', 'Leon Ong', 'Sin Yee', 'Syndy'], $this->names($c));
            $c->assertSee('Tasks finished');
        }
    }

    public function test_head_of_department_sees_themself_and_their_department(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $c = Livewire::test(TimeReport::class);
        $this->assertSame('dept', $c->instance()->level);
        $this->assertSame(['Gary', 'Kai Seng (KS)'], $this->names($c));   // Back End only, no Ivan (Front End)
        $c->assertSee('Tasks finished');

        // their own started task shows too
        $this->task('Review API design notes', 'gan.siong.yi')->update(['status' => TaskStatus::InProgress, 'started_on' => '2026-11-18']);
        $this->assertSame(['Gan Siong Yi', 'Gary', 'Kai Seng (KS)'], $this->names(Livewire::test(TimeReport::class)));
    }

    public function test_staff_see_only_their_own_tasks_and_access_roles_can_change_it(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(TimeReport::class);
        $this->assertSame('own', $c->instance()->level);
        $this->assertSame(['Gary'], $this->names($c));
        $this->assertSame(5, $c->instance()->recs->count());   // 5 started tasks (Search API is not started)
        $c->assertSee('Tasks finished')->assertDontSee('Kai Seng');

        // System › Access Roles: staff → Own department
        SystemSetting::put('action_permissions', ['time' => ['staff' => 'dept']], $this->user('tang'));
        $this->assertSame(['Gary', 'Kai Seng (KS)'], $this->names(Livewire::test(TimeReport::class)));
        SystemSetting::put('action_permissions', ['time' => ['staff' => 1]], $this->user('tang'));
        $this->assertCount(10, $this->names(Livewire::test(TimeReport::class)));
    }

    public function test_on_time_rework_and_blocked_days(): void
    {
        // Gary: Auth token refresh submitted late (due 09/11, submitted 10/11); API endpoints submitted on time
        $this->task('Auth token refresh', 'gary')->update(['done_on' => '2026-11-10']);
        $this->task('API endpoints', 'gary')->update(['status' => TaskStatus::Done, 'done_on' => '2026-11-18']);
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(TimeReport::class);
        $s = $this->person($c, 'Gary')['s'];
        $this->assertSame(2, $s['n']);
        $this->assertSame(1, $s['on']);
        $this->assertSame(0.5, $s['ont']);
        $this->assertSame(3, $s['open']);
        $this->assertSame(1, $s['rew']);          // Payment webhook was returned once
        $this->assertSame(7, $s['blk']);          // Email templates blocked since Tue 10/11 → 7 working days to Thu 19/11
        $this->assertSame(340 + 665, $s['usedFin']);
        $this->assertSame(503, $s['avg']);        // 1005 / 2, rounded
        $c->assertSee('1 of 2 on time')->assertSee('50%')->assertSee('2.4 days')->assertSee('Sent back (rework)');

        // tiles: everything in the list
        $t = $c->instance()->totals;
        $this->assertSame([2, 1, 1], [$t['n'], $t['on'], $t['rew']]);
    }

    public function test_time_used_is_working_time_from_start_to_submit(): void
    {
        // submitted: Fri 13/11 17:00 → Mon 16/11 11:00 = 1h + 1h (weekend and nights not counted)
        $this->task('Report export', 'gary')->update(['status' => TaskStatus::InReview, 'recorded_minutes' => 0, 'done_on' => '2026-11-16',
            'started_at' => '2026-11-13 17:00:00', 'submitted_at' => '2026-11-16 11:00:00']);
        // still open: Tue 17/11 10:00 → now (Thu 19/11 15:00) = 7h + 7h + 2h + 2h (lunch not counted) = 18h
        $this->task('API endpoints', 'gary')->update(['recorded_minutes' => 0, 'started_at' => '2026-11-17 10:00:00']);

        $this->actingAs($this->user('gary'));
        $recs = Livewire::test(TimeReport::class)->instance()->recs->keyBy('name');
        $this->assertSame(120, $recs['Report export']['used']);
        $this->assertSame(1080, $recs['API endpoints']['used']);
        $this->assertSame(340, $recs['Auth token refresh']['used']);   // minutes recorded when it was submitted
        $this->assertSame('', $recs['API endpoints']['done']);
        $this->assertSame('2026-11-16', $recs['Report export']['done']);
    }

    public function test_search_filters_and_period(): void
    {
        $this->actingAs($this->user('ahfa'));
        $c = Livewire::test(TimeReport::class);
        $this->assertContains('Staff portal upgrade', $c->instance()->projects);
        $this->assertContains('Front End', $c->instance()->depts);

        $c->set('q', 'gary');
        $this->assertSame(['Gary'], $this->names($c));
        $c->set('q', 'icon set');                       // task names are searched too
        $this->assertSame(['Syndy'], $this->names($c));

        $c->set('q', '')->set('fProj', 'Staff portal upgrade');
        $this->assertSame(['KY', 'Sin Yee'], $this->names($c));
        $c->set('fProj', '')->set('fDept', 'Back End');
        $this->assertSame(['Gary', 'Kai Seng (KS)'], $this->names($c));
        $c->set('fDept', 'Not a department')->assertSet('fDept', '');   // unknown values are dropped

        // period: by Submitted, or Started while still open
        $this->task('Login page redesign', 'sin.yee')->update(['started_on' => '2026-08-20', 'done_on' => '2026-09-01']);
        $c = Livewire::test(TimeReport::class);
        $this->assertContains('Sin Yee', $this->names($c));
        $c->set('per', '90');
        $this->assertContains('Sin Yee', $this->names($c));     // 79 days ago
        $c->set('per', '30');
        $this->assertNotContains('Sin Yee', $this->names($c));
        $c->set('per', 'month');
        $this->assertNotContains('Sin Yee', $this->names($c));
        $this->assertContains('Gary', $this->names($c));
        $c->set('per', 'week')->assertSet('per', 'all');
    }

    public function test_sort_options(): void
    {
        $this->task('Auth token refresh', 'gary')->update(['done_on' => '2026-11-10']);   // Gary: 0 of 1 on time
        $this->actingAs($this->user('ahfa'));
        $c = Livewire::test(TimeReport::class);

        $c->set('sort', 'ont');
        $names = $this->names($c);
        $this->assertSame('Gary', $names[0]);                               // lowest on-time first
        // nothing finished → last, in the order they first appear (same as the mock)
        $this->assertSame(['Leon Ong', 'Joe Ho', 'Ee Xin', 'KY'], array_slice($names, -4));

        $c->set('sort', 'rew');
        $this->assertSame('Gary', $this->names($c)[0]);

        foreach (['used' => 'usedFin', 'avg' => 'avg', 'fin' => 'n'] as $sort => $key) {
            $c->set('sort', $sort);
            $values = $c->instance()->people->pluck("s.$key")->all();
            $desc = $values;
            rsort($desc);
            $this->assertSame($desc, $values, "sort $sort");
        }

        $c->set('sort', 'nope')->assertSet('sort', 'name');
        $this->assertSame('Ee Xin', $this->names($c)[0]);
    }

    public function test_click_a_person_to_see_each_task_and_phone_cards(): void
    {
        $this->actingAs($this->user('ahfa'));
        $gary = $this->user('gary')->id;
        $c = Livewire::test(TimeReport::class);
        $html = $c->html();
        $this->assertStringContainsString('class="tbl trt mcards"', $html);
        $this->assertSame($c->instance()->rows->count(), substr_count($html, '<td class="mc"'));
        $c->assertDontSee('Payment webhook');

        $c->call('toggle', $gary)->assertSet('open', [$gary])
            ->assertSee('Payment webhook')->assertSee('TSK-013')->assertSee('Returned 1×')->assertSee('Flagged 7 d')
            ->assertSee('06/11/26')->assertSee('On time')->assertSee('In progress');
        $c->call('toggle', $gary)->assertSet('open', [])->assertDontSee('Payment webhook');

        $c->set('q', 'nobody at all')->assertSee('No finished or started tasks to show for this selection.');
    }

    public function test_csv_export_is_written_to_the_audit_log(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $c = Livewire::test(TimeReport::class)->call('exportCsv')->assertFileDownloaded('time-report-2026-11-19.csv');
        $csv = base64_decode($c->effects['download']['content']);
        $lines = explode("\r\n", ltrim($csv, "\u{FEFF}"));
        $this->assertSame('"Person","Position","Department","Task","Project","Started","Submitted","Due","On time","Time used (days)","Time used (hours)","Returned for rework","Flagged days"', $lines[0]);
        $this->assertCount(1 + 6, $lines);   // Gary 5 + Kai Seng 1, by person then Started
        $this->assertSame('"Gary","Junior 2","Back End","Auth token refresh","Client website rebuild","04/11/26","06/11/26","09/11/26","Yes","0.8","5.7","0","0"', $lines[1]);
        $this->assertStringStartsWith('"Kai Seng (KS)","Senior 1","Back End","Database schema"', $lines[6]);

        $log = AuditLog::latest('id')->first();
        $this->assertSame(['Export time report', 'Time report', '6 rows'], [$log->action, $log->item, $log->detail]);
        $this->assertSame($this->user('gan.siong.yi')->id, $log->user_id);

        // nothing to export → no file and no audit entry
        $empty = Livewire::test(TimeReport::class)->set('q', 'nobody at all')->assertSeeHtml('id="tr-csv" wire:click="exportCsv" disabled')->call('exportCsv');
        $this->assertNull(data_get($empty->effects, 'download'));
        $this->assertSame(1, AuditLog::where('action', 'Export time report')->count());
    }
}
