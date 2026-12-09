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

/** Completed chip + first update due the day after a task starts (user 2026-11-25). */
class TaskChipsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_done_tasks_are_under_completed_and_not_under_all(): void
    {
        $this->seed(PmsDemoSeeder::class);
        Carbon::setTestNow('2026-11-24 11:00:00');   // a Tuesday
        $t = Task::where('status', TaskStatus::InProgress)->firstOrFail();
        $me = User::findOrFail($t->assignee_id);
        $this->actingAs($me);
        $before = Livewire::test(TaskList::class, ['scope' => 'mine'])->instance()->counts();
        $t->update(['status' => TaskStatus::Done, 'progress' => 100, 'done_on' => today(), 'accepted_on' => today()]);
        $c = Livewire::test(TaskList::class, ['scope' => 'mine']);
        $after = $c->instance()->counts();
        $this->assertSame($before['all'] - 1, $after['all']);
        $this->assertSame($before['done'] + 1, $after['done']);
        $c->assertSee('Completed');
    }

    public function test_a_task_started_today_owes_its_update_tomorrow(): void
    {
        $this->seed(PmsDemoSeeder::class);
        Carbon::setTestNow('2026-11-24 11:00:00');
        $t = Task::where('status', TaskStatus::InProgress)->firstOrFail();
        $t->updates()->delete();
        $t->timeLogs()->delete();
        $t->update(['started_on' => today(), 'started_at' => now()->subHour()]);
        $t = $t->fresh(['project', 'latestUpdate', 'timeLogs']);
        $t->timeLogs()->create(['task_id' => $t->id, 'user_id' => $t->assignee_id, 'kind' => 'work', 'started_at' => now()->subHour()]);
        $this->assertFalse($t->fresh(['project', 'latestUpdate', 'timeLogs'])->noUpdateToday());

        $t->update(['started_on' => today()->subDay(), 'started_at' => now()->subDay()]);
        $this->assertTrue($t->fresh(['project', 'latestUpdate', 'timeLogs'])->noUpdateToday());
    }
}
