<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TaskList;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Due dates and the milestone (user 2026-11-24): an extension never goes past or moves the milestone; due today or late
 * is red. The optional new due date on Unblock / Return / Reopen and Reopen itself were taken away (user 2026-11-25).
 */
class NewDueDateTest extends TestCase
{
    use RefreshDatabase;

    private Task $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        Carbon::setTestNow('2026-11-24 10:00:00');   // Tuesday
        $this->t = Task::where('name', 'Search API')->where('assignee_id', $this->user('gary')->id)->firstOrFail();
        $this->t->milestone->update(['due_date' => '2026-12-01']);
        $this->t->update(['due_date' => '2026-11-25']);   // due tomorrow → fewer than 2 days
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

    private function block(): void
    {
        // 🚩 flagged (user 2026-11-25: a flag, not a Blocked status)
        $this->t->update(['status' => TaskStatus::InProgress, 'started_on' => '2026-11-20',
            'blocked_category' => 'Waiting for the client', 'blocked_since' => '2026-11-23', 'blocked_by' => $this->user('gary')->id]);
    }

    /* "New due date (optional)" was taken away (user 2026-11-25): Unblock and Return keep the date as it is */
    public function test_unblock_and_return_keep_the_date(): void
    {
        $this->block();
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'unblock', $this->t->id)
            ->assertDontSee('Give more time?')->assertDontSee('id="f-due"', false)->set('f.due', '2026-11-28')->call('save')->assertSet('modal', null);
        $this->t->refresh();
        $this->assertSame(TaskStatus::InProgress, $this->t->status);
        $this->assertSame('2026-11-25', $this->t->due_date->toDateString());

        $this->t->update(['status' => TaskStatus::InReview, 'done_on' => '2026-11-24']);
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'return', $this->t->id)->assertDontSee('Give more time?')
            ->set('f.cat', 'Defects found')->set('f.reason', 'Paging is wrong')->set('f.due', '2026-11-27')->call('save')->assertSet('modal', null);
        $this->t->refresh();
        $this->assertSame(TaskStatus::Rework, $this->t->status);
        $this->assertSame('2026-11-25', $this->t->due_date->toDateString());
    }

    /* Due today or late → red, wherever the date shows (user 2026-11-24); not red once it is handed in */
    public function test_due_today_or_late_is_red(): void
    {
        $this->t->update(['status' => TaskStatus::InProgress, 'started_on' => '2026-11-20', 'due_date' => '2026-11-24']);   // due today
        $this->assertTrue($this->t->fresh()->isDueOrLate());
        \App\Models\ActivityLog::create(['project_id' => $this->t->project_id, 'task_id' => $this->t->id, 'action' => 'Started', 'detail' => 'Search API']);   // so History shows
        $this->actingAs($this->user('gan.siong.yi'));
        $html = Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'view', $this->t->id)->html();
        $this->assertMatchesRegularExpression('/<span class="due-red">24\/11\/26<\/span>/', $html);
        // History is a drop-down, closed at first
        $this->assertStringContainsString('class="hist-dd"', $html);

        $this->t->update(['due_date' => '2026-11-25']);   // tomorrow: the View popup is not red yet
        $this->assertFalse($this->t->fresh()->isDueOrLate());
        $this->t->update(['due_date' => '2026-11-20', 'status' => TaskStatus::InReview]);   // late but handed in: not red
        $this->assertFalse($this->t->fresh()->isDueOrLate());
    }

    public function test_extension_never_goes_past_or_moves_the_milestone(): void
    {
        $this->t->update(['status' => TaskStatus::InProgress, 'started_on' => '2026-11-20']);

        // asking: at most up to the milestone (25/11 → 01/12 = 6 days)
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'ext', $this->t->id)
            ->set('f.days', '10')->set('f.details', 'Client is late with the data')->call('save')
            ->assertSet('err', 'That goes past the milestone "'.$this->t->milestone->name.'" (01/12/26). Ask for at most 6 days, or ask the PM to move the milestone.');
        $c->set('f.days', '6')->call('save')->assertSet('modal', null);

        // an old request past the milestone cannot be approved, and the milestone stays
        $this->t->pendingExtension()->first()->update(['days' => 9, 'new_due_date' => '2026-12-04']);
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'extDecide', $this->t->id)->call('save', 'approve')
            ->assertSet('err', 'The new date 04/12/26 is after the milestone "'.$this->t->milestone->name.'" (01/12/26). Change the milestone date first, or reject.');
        $this->assertSame('2026-11-25', $this->t->refresh()->due_date->toDateString());
        $this->assertSame('2026-12-01', $this->t->milestone->fresh()->due_date->toDateString());
    }
}
