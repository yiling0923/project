<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TaskList;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\TaskRules;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * 🚩 Flag a problem (user 2026-11-25, was "Report blocked work"): one 🚩 right of Request extension. The person doing
 * the task says what went wrong. Nothing is locked: the status stays, the clock goes on, the row turns red, PM + PIC
 * are told. "Problem solved" (the person who flagged it, or PM / PIC / Designer) takes the red flag away.
 */
class ReportBlockedTest extends TestCase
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

    public function test_one_flag_right_of_request_extension(): void
    {
        $t = $this->task('API endpoints', 'gary');

        // staff: 🚩 Flag, straight after Request extension
        $a = $this->actions($this->user('gary'), $t);
        $this->assertContains('block', $a);
        $this->assertNotContains('delay', $a);
        $this->assertSame(array_search('ext', $a) + 1, array_search('block', $a));

        // the PM: the same one 🚩 Flag (Record delay is gone, user 2026-11-25)
        $a = $this->actions($this->user('gan.siong.yi'), $t);
        $this->assertContains('block', $a);
        $this->assertNotContains('delay', $a);
    }

    public function test_flag_is_not_a_lock_the_clock_goes_on_and_the_row_is_red(): void
    {
        Carbon::setTestNow('2026-11-23 10:00:00');   // Monday
        $gary = $this->user('gary');
        $t = $this->task('Search API', 'gary');
        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id);

        Carbon::setTestNow('2026-11-23 11:00:00');
        $c = Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'block', $t->id)->assertSet('modal', 'block')->assertSee('What happened');
        $c->call('save')->assertSet('err', 'Fill in "Cause".');
        $c->set('f.cat', 'Not a reason')->set('f.note', 'Waiting for the client logo files')->call('save')->assertSet('err', 'Choose a cause.');
        $c->set('f.cat', 'Waiting for the client')->call('save')->assertSet('modal', null)->assertDispatched('toast');

        $t->refresh();
        $this->assertSame(TaskStatus::InProgress, $t->status);   // not locked
        $this->assertTrue($t->isFlagged());
        $this->assertSame('Waiting for the client', $t->blocked_category);
        $this->assertSame('Waiting for the client logo files', $t->blocked_note);
        $this->assertSame($gary->id, $t->blocked_by);
        $this->assertTrue($t->logs()->where('action', 'Flagged')->exists());
        $this->assertSame(0, $t->timeLogs()->where('kind', TaskTimeLog::BLOCKED)->count());

        // PM + PIC get a bell update; the person who flagged it does not
        $team = $t->project->members->whereIn('role', ['pm', 'pic'])->pluck('user_id')->reject(fn ($id) => $id === $gary->id);
        $this->assertNotEmpty($team);
        foreach ($team as $id) {
            $this->assertTrue(UserNotification::where('user_id', $id)->where('title', 'Flagged: Search API')->exists());
        }
        $this->assertFalse(UserNotification::where('user_id', $gary->id)->where('title', 'Flagged: Search API')->exists());

        // still working: update, submit and Request extension stay; no second 🚩; Gary can say it is solved
        $a = $this->actions($gary, $t);
        $this->assertContains('update', $a);
        $this->assertContains('submit', $a);
        $this->assertContains('ext', $a);
        $this->assertNotContains('block', $a);
        $this->assertContains('unblock', $a);   // Problem solved
        $this->assertNotContains('unblockReq', $a);

        // the row is red with the 🚩 chip
        $html = Livewire::test(TaskList::class, ['scope' => 'mine'])->html();
        $this->assertMatchesRegularExpression('/<tr wire:key="t-'.$t->id.'" class="mrow[^"]*flagged/', $html);
        $this->assertStringContainsString('🚩 Waiting for the client', $html);

        // the time keeps counting
        Carbon::setTestNow('2026-11-23 15:00:00');
        $this->assertSame(240, $t->fresh('timeLogs')->usedMinutes());

        // Gary says it is solved: the red flag goes away, PM + PIC are told
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'unblock', $t->id)->assertSee('Problem solved')->call('save')->assertSet('modal', null);
        $t->refresh();
        $this->assertFalse($t->isFlagged());
        $this->assertSame(TaskStatus::InProgress, $t->status);
        $this->assertTrue($t->logs()->where('action', 'Flag cleared')->exists());
        $this->assertTrue(UserNotification::where('user_id', $team->first())->where('title', 'Problem solved: Search API')->exists());
    }

    public function test_the_pm_can_clear_it_and_someone_else_cannot_flag_my_task(): void
    {
        $t = $this->task('Search API', 'gary');
        $this->actingAs($this->user('jeff.yeoh'));
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'block', $t->id)->assertSet('modal', null);

        $this->actingAs($this->user('gary'));
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'block', $t->id)
            ->set('f.cat', 'Access or environment problem')->set('f.note', 'No access to the search server yet')->call('save')->assertSet('modal', null);
        $this->assertSame(TaskStatus::NotStarted, $t->refresh()->status);
        $this->assertTrue($t->isFlagged());

        // someone who neither flagged it nor leads it cannot clear it
        $this->actingAs($this->user('jeff.yeoh'));
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'unblock', $t->id)->assertSet('modal', null);

        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'unblock', $t->id)->call('save');
        $this->assertFalse($t->refresh()->isFlagged());
        $this->assertSame(TaskStatus::NotStarted, $t->status);
    }

    public function test_the_pm_flags_with_the_same_two_fields_and_the_assignee_is_told(): void
    {
        $t = $this->task('API endpoints', 'gary');
        $was = $t->status;
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'block', $t->id)
            ->set('f.cat', 'Incomplete or wrong work')->set('f.note', 'Waiting for the payment gateway keys')->call('save')->assertSet('modal', null);
        $t->refresh();
        $this->assertTrue($t->isFlagged());
        $this->assertSame($was, $t->status);
        $this->assertSame(0, $t->timeLogs()->where('kind', TaskTimeLog::BLOCKED)->count());
        $this->assertTrue(UserNotification::where('user_id', $t->assignee_id)->where('title', 'Flagged: API endpoints')->exists());
    }
}
