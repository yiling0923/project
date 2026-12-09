<?php

namespace Tests\Feature;

use App\Livewire\TaskList;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** An archived project: staff see it is archived and its tasks are hidden until it is restored (user 2026-11-25). */
class ArchivedHidesTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_of_an_archived_project_are_hidden_until_it_is_restored(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $t = Task::whereHas('project', fn ($p) => $p->where('is_archived', false)->where('status', 'active'))->firstOrFail();
        $p = $t->project;
        $u = User::findOrFail($t->assignee_id);
        $this->actingAs($u);

        $mine = fn () => Livewire::test(TaskList::class, ['scope' => 'mine'])->instance()->allTasks->where('project_id', $p->id)->count();
        $this->assertGreaterThan(0, $mine());

        $p->update(['is_archived' => true, 'archived_on' => today()]);
        $this->assertSame(0, $mine());                                              // My tasks: gone
        $this->get(route('project', [$p, 'tasks']))->assertOk()->assertSee('This project is archived')->assertSee('Its tasks are hidden');

        $p->update(['is_archived' => false, 'archived_on' => null]);                 // restored
        $this->assertGreaterThan(0, $mine());
    }
}
