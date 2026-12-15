<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TaskList;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Support\TaskRules;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Start button + Time used, the mock's way (2026-11-24): Start → Submit is one work stretch, Rework shows Start again,
 * blocked time inside a stretch is not counted.
 */
class TaskClockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function task(string $name, string $who): Task
    {
        return Task::where('name', $name)->where('assignee_id', $this->user($who)->id)->firstOrFail();
    }

    private function actions(User $u, Task $t): array
    {
        return array_column((new TaskRules($u))->actions($t->fresh(['timeLogs', 'project'])), 2);
    }

    public function test_not_started_shows_start_only_and_start_runs_the_clock(): void
    {
        Carbon::setTestNow('2026-11-23 10:00:00');   // a Monday
        $gary = $this->user('gary');
        $t = $this->task('Search API', 'gary');

        $a = $this->actions($gary, $t);
        $this->assertContains('start', $a);
        $this->assertNotContains('update', $a);
        $this->assertNotContains('submit', $a);

        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id)->assertSet('modal', null)->assertDispatched('toast');
        $t->refresh();
        $this->assertSame(TaskStatus::InProgress, $t->status);
        $this->assertSame(1, $t->timeLogs()->where('kind', 'work')->whereNull('ended_at')->count());
        $this->assertTrue($t->logs()->where('action', 'Started')->exists());
        $this->assertSame('In progress', $t->fresh('timeLogs')->timeUsed());

        $a = $this->actions($gary, $t);
        $this->assertNotContains('start', $a);         // In progress: no Start button
        $this->assertContains('update', $a);
        $this->assertContains('submit', $a);

        // 2 working hours later: Time used is 2h; Submit stops the clock and keeps the minutes
        Carbon::setTestNow('2026-11-23 12:00:00');
        $this->assertSame(120, $t->fresh('timeLogs')->usedMinutes());
        Carbon::setTestNow('2026-11-23 14:00:00');     // lunch 12–13 is not counted
        Livewire::test(TaskList::class, ['scope' => 'mine'])
            ->call('open', 'submit', $t->id)->set('f.note', 'Search endpoint done')->call('save')->assertSet('modal', null);
        $t->refresh();
        $this->assertSame(TaskStatus::InReview, $t->status);
        $this->assertSame(180, $t->recorded_minutes);
        $this->assertSame(0, $t->timeLogs()->whereNull('ended_at')->count());

        Carbon::setTestNow('2026-11-24 15:00:00');     // waiting for review is not counted
        $this->assertSame(180, $t->fresh('timeLogs')->usedMinutes());
    }

    public function test_rework_shows_start_again_and_adds_a_new_stretch(): void
    {
        Carbon::setTestNow('2026-11-23 10:00:00');
        $gary = $this->user('gary');
        $t = $this->task('Search API', 'gary');
        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id);
        Carbon::setTestNow('2026-11-23 11:00:00');
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'submit', $t->id)->set('f.note', 'First version done')->call('save');

        // the reviewer returns it the next day
        Carbon::setTestNow('2026-11-24 10:00:00');
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(TaskList::class, ['scope' => 'review'])
            ->call('open', 'return', $t->id)->set('f.cat', 'Defects found')->set('f.reason', 'Paging is wrong')->call('save')->assertSet('modal', null);
        $this->assertSame(TaskStatus::Rework, $t->refresh()->status);

        // Rework before Start: Start is back, no update / submit, no "No update today" nag
        $a = $this->actions($gary, $t);
        $this->assertContains('start', $a);
        $this->assertNotContains('update', $a);
        $this->assertNotContains('submit', $a);
        $this->assertFalse($t->fresh(['timeLogs', 'project', 'latestUpdate'])->noUpdateToday());

        Carbon::setTestNow('2026-11-24 14:00:00');
        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id)->assertDispatched('toast');
        $t->refresh();
        $this->assertSame(TaskStatus::Rework, $t->status);   // keeps the red Rework tag
        $this->assertContains('submit', $this->actions($gary, $t));

        Carbon::setTestNow('2026-11-24 15:30:00');
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'submit', $t->id)->set('f.note', 'Paging fixed')->call('save');
        $this->assertSame(60 + 90, $t->refresh()->recorded_minutes);   // 1h first time + 1h30 rework
        $this->assertSame(2, $t->timeLogs()->where('kind', 'work')->count());
    }

    public function test_blocked_time_inside_a_stretch_is_not_counted(): void
    {
        Carbon::setTestNow('2026-11-23 17:00:00');
        $t = $this->task('Search API', 'gary');
        $t->timeLogs()->create(['kind' => TaskTimeLog::WORK, 'started_at' => '2026-11-23 10:00:00']);
        $t->timeLogs()->create(['kind' => TaskTimeLog::BLOCKED, 'started_at' => '2026-11-23 14:00:00', 'ended_at' => '2026-11-23 16:00:00']);

        // 10–12 + 13–17 = 6h working, minus 2h blocked = 4h
        $this->assertSame(240, $t->fresh('timeLogs')->usedMinutes());
    }

    public function test_task_started_before_the_logs_keeps_its_old_time(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');
        $gary = $this->user('gary');
        $t = $this->task('Search API', 'gary');
        // an old task: started Monday 10:00, submitted 12:00, then returned (no time logs yet)
        $t->update(['status' => TaskStatus::Rework, 'started_on' => '2026-11-23', 'started_at' => '2026-11-23 10:00:00',
            'submitted_at' => '2026-11-23 12:00:00', 'recorded_minutes' => 120]);

        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id);
        Carbon::setTestNow('2026-11-24 11:00:00');
        // the old 2h are written down first, then 1h of rework
        $this->assertSame(180, $t->fresh('timeLogs')->usedMinutes());
    }

    public function test_old_rework_with_no_submit_time_does_not_keep_running(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');
        $t = $this->task('Search API', 'gary');
        // demo-style old task: only started_on + recorded_minutes (5h), no started_at / submitted_at
        $t->update(['status' => TaskStatus::Rework, 'started_on' => '2026-11-20', 'started_at' => null, 'submitted_at' => null, 'recorded_minutes' => 300]);
        $this->assertSame('0.7 days', $t->fresh('timeLogs')->timeUsed());

        $this->actingAs($this->user('gary'));
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id);
        $this->assertSame(1, $t->timeLogs()->whereNull('ended_at')->count());   // only the new rework stretch is open
        Carbon::setTestNow('2026-11-24 10:30:00');
        $this->assertSame(300 + 30, $t->fresh('timeLogs')->usedMinutes());       // the old 5h are kept, + 30m rework
    }

    /* Time used is shown in working days like the mock (1 day = 7h), the exact time is in the tooltip (user 2026-11-24) */
    public function test_time_used_is_shown_in_days_with_exact_hours_in_the_tooltip(): void
    {
        $cases = [            // minutes => [shown, tooltip]
            0 => ['0 days', '< 1m'],
            1 => ['< 0.1 day', '1m'],             // under half a minute rounds to 0, a few minutes show < 0.1 day
            30 => ['0.1 days', '30m'],            // half an hour
            60 => ['0.1 days', '1h'],             // one hour
            210 => ['0.5 days', '3h 30m'],        // half a day
            420 => ['1 day', '7h'],
            841 => ['2 days', '14h 1m'],          // 2 days 1 minute: the minute is in the tooltip
            1260 => ['3 days', '21h'],
            1290 => ['3.1 days', '21h 30m'],      // 3 days and half an hour
        ];
        foreach ($cases as $m => [$shown, $tip]) {
            $this->assertSame($shown, \App\Support\WorkTime::format($m), "{$m} minutes");
            $this->assertSame($tip, \App\Support\WorkTime::hours($m), "{$m} minutes tooltip");
        }
        $this->assertSame('14h 1m of working time', \App\Support\WorkTime::tip(841));
    }

    public function test_only_the_assignee_can_start(): void
    {
        $t = $this->task('Search API', 'gary');
        $this->assertNotContains('start', $this->actions($this->user('gan.siong.yi'), $t));
    }
}
