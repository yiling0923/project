<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\ProjectPage;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\ProjectStages;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Finish a stage early (user 2026-11-25): a milestone whose tasks are all done before its due date stays where it is and the
 * project does not move on by itself — until the due date, or until the PM / PIC / Designer press "Finish <stage> now".
 */
class FinishStageEarlyTest extends TestCase
{
    use RefreshDatabase;

    /** A project in Planning: Preparation (due in 8 days) has its only task accepted today; Foundation is not started. */
    private function project(int $prepDueIn = 8): array
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->tasks()->delete();
        $p->milestones()->delete();
        $p->update(['stage' => 3, 'dev_stage' => 0, 'status' => 'active', 'is_archived' => false]);
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $gary = User::where('username', 'gary')->firstOrFail();
        $prep = Milestone::create(['project_id' => $p->id, 'name' => 'Design sign-off', 'due_date' => today()->addDays($prepDueIn), 'owner_id' => $pic->id, 'stage_index' => 0]);
        $found = Milestone::create(['project_id' => $p->id, 'name' => 'Project setup', 'due_date' => today()->addDays(20), 'owner_id' => $pic->id, 'stage_index' => 1]);
        Task::create(['project_id' => $p->id, 'milestone_id' => $prep->id, 'assignee_id' => $gary->id, 'reviewer_id' => $pic->id, 'name' => 'Design',
            'status' => TaskStatus::Done, 'priority' => 'normal', 'progress' => 100, 'due_date' => $prep->due_date, 'created_on' => today()->subDays(3), 'done_on' => today(), 'accepted_on' => today()]);
        Task::create(['project_id' => $p->id, 'milestone_id' => $found->id, 'assignee_id' => $gary->id, 'reviewer_id' => $pic->id, 'name' => 'Set up the server',
            'status' => TaskStatus::NotStarted, 'priority' => 'normal', 'progress' => 0, 'due_date' => today()->addDays(18), 'created_on' => today()]);

        return [$p->fresh(), $pic, $gary, $prep, $found];
    }

    public function test_done_early_waits_for_the_team_to_finish_the_stage(): void
    {
        [$p, $pic, $gary, $prep] = $this->project();

        // all tasks done, due date not here yet: not Completed, the stage stays
        $this->assertSame('ready', ProjectStages::milestoneStatus($prep, $p->tasks, $p));
        $this->assertFalse(ProjectStages::sync($p));
        $this->assertSame(0, $p->fresh()->barIndex());
        $this->assertSame(8, ProjectStages::ready($p)['days']);

        // staff see the bar but cannot finish it
        $this->actingAs($gary);
        Livewire::test(ProjectPage::class, ['project' => $p])->assertSee('All tasks in Preparation are done')->call('openFinish')->assertSet('modal', null);

        // the PIC finishes Preparation now → Foundation, and the Bring forward question follows (on the Milestones tab too)
        $this->actingAs($pic);
        Livewire::test(ProjectPage::class, ['project' => $p->fresh(), 'tab' => 'milestones'])->assertSee('All tasks in Preparation are done')
            ->call('openFinish')->assertSet('modal', 'finish')->assertSee('Finish Preparation now?')->assertSee('They count as completed today')->call('finishEarly')->assertSet('modal', null);
        $p = $p->fresh();
        $this->assertSame(1, $p->barIndex());
        $this->assertSame(today()->toDateString(), $prep->fresh()->finished_on->toDateString());
        $this->assertSame('done', ProjectStages::milestoneStatus($prep->fresh(), $p->tasks, $p));
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Stage finished early']);
        $this->assertTrue(UserNotification::where('user_id', $gary->id)->where('title', 'Next stage: '.$p->name)->exists());
        $this->assertSame(8, ProjectStages::early($p)['days']);
        Livewire::test(ProjectPage::class, ['project' => $p, 'tab' => 'milestones'])->assertSee('Preparation finished 8 days early')->assertSee('Keep the dates');
    }

    public function test_on_the_due_date_it_moves_on_by_itself(): void
    {
        [$p, , , $prep] = $this->project(0);
        $this->assertSame('done', ProjectStages::milestoneStatus($prep, $p->tasks, $p));
        $this->assertNull(ProjectStages::ready($p));
        $this->assertTrue(ProjectStages::sync($p));
        $this->assertSame(1, $p->fresh()->barIndex());
    }
}
