<?php

namespace Tests\Feature;

use App\Livewire\Employees;
use App\Livewire\ProjectMilestones;
use App\Livewire\TaskList;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Speed guard (2026-11-24): every click was slow because TaskList / Employees had a method called all(), which
 * overrides Livewire's own Component::all() — Livewire then reloaded the whole list ~6 times per click. Milestones
 * also loaded time logs and the project once per task. These limits fail the build if that comes back.
 */
class SpeedGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function queries(\Closure $f): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $f();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    public function test_no_component_overrides_livewire_all(): void
    {
        foreach ([TaskList::class, Employees::class] as $class) {
            $this->assertSame(\Livewire\Component::class, (new \ReflectionMethod($class, 'all'))->getDeclaringClass()->getName(), "{$class} must not define all()");
        }
    }

    public function test_task_list_clicks_stay_cheap(): void
    {
        $gary = User::where('username', 'gary')->firstOrFail();
        $this->actingAs($gary);
        $c = Livewire::test(TaskList::class, ['scope' => 'mine']);
        $t = Task::where('assignee_id', $gary->id)->firstOrFail();

        $this->assertLessThan(60, $this->queries(fn () => $c->call('open', 'view', $t->id)));
        $this->assertLessThan(40, $this->queries(fn () => $c->call('closeModal')));
        $this->assertLessThan(40, $this->queries(fn () => $c->call('setTab', 'overdue')));
    }

    public function test_milestones_do_not_grow_with_the_number_of_tasks(): void
    {
        $p = Project::where('name', 'Client website rebuild')->firstOrFail();
        $this->actingAs(User::where('username', 'gan.siong.yi')->firstOrFail());
        $before = $this->queries(fn () => Livewire::test(ProjectMilestones::class, ['pid' => $p->id]));

        foreach (Task::where('project_id', $p->id)->get() as $t) {   // twice the tasks
            $n = $t->replicate();
            $n->name = $t->name.' copy';
            $n->save();
        }
        $after = $this->queries(fn () => Livewire::test(ProjectMilestones::class, ['pid' => $p->id]));
        $this->assertLessThanOrEqual($before + 2, $after, "Milestones went from {$before} to {$after} queries with twice the tasks");
    }
}
