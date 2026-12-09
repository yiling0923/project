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
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Finished early (user 2026-11-25): when a stage is done before its milestones were due, the project's PM / PIC /
 * Designer decide whether to bring the later dates forward. Nothing moves by itself; whoever's date moves is told.
 */
class BringForwardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A project in Foundation whose Preparation milestone (due 1/12) was finished on 26/11: 5 days early. */
    private function project(): array
    {
        $this->seed(PmsDemoSeeder::class);
        Carbon::setTestNow('2026-11-26 15:00:00');
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->tasks()->delete();
        $p->milestones()->delete();
        $p->update(['stage' => 4, 'dev_stage' => 0, 'status' => 'active', 'is_archived' => false]);
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $gary = User::where('username', 'gary')->firstOrFail();
        $prep = Milestone::create(['project_id' => $p->id, 'name' => 'Requirements signed', 'due_date' => '2026-12-01', 'owner_id' => $pic->id, 'stage_index' => 0]);
        $found = Milestone::create(['project_id' => $p->id, 'name' => 'Database ready', 'due_date' => '2026-12-15', 'owner_id' => $pic->id, 'stage_index' => 1]);
        Task::create(['project_id' => $p->id, 'milestone_id' => $prep->id, 'assignee_id' => $gary->id, 'reviewer_id' => $pic->id, 'name' => 'Collect requirements',
            'status' => TaskStatus::Done, 'priority' => 'normal', 'progress' => 100, 'due_date' => '2026-12-01', 'created_on' => '2026-11-20', 'done_on' => '2026-11-26', 'accepted_on' => '2026-11-26']);
        $t = Task::create(['project_id' => $p->id, 'milestone_id' => $found->id, 'assignee_id' => $gary->id, 'reviewer_id' => $pic->id, 'name' => 'Create tables',
            'status' => TaskStatus::NotStarted, 'priority' => 'normal', 'progress' => 0, 'due_date' => '2026-12-12', 'created_on' => '2026-11-20']);

        return [$p->fresh(), $pic, $gary, $found, $t];
    }

    public function test_the_team_decides_and_everyone_whose_date_moves_is_told(): void
    {
        [$p, $pic, $gary, $found, $t] = $this->project();
        $e = ProjectStages::early($p);
        $this->assertSame(5, $e['days']);
        $this->assertSame([$found->id], $e['later']->pluck('id')->all());

        // staff on the task see it but cannot press it
        $this->actingAs($gary);
        Livewire::test(ProjectPage::class, ['project' => $p])->assertSee('Preparation finished 5 days early')->assertDontSee('Keep the dates')
            ->call('openForward')->assertSet('modal', null);

        // the PIC brings it forward: milestone 15/12 → 10/12, task 12/12 → 7/12
        $this->actingAs($pic);
        Livewire::test(ProjectPage::class, ['project' => $p])->assertSee('Keep the dates')->call('openForward')->assertSet('modal', 'forward')
            ->assertSee('may not have enough time')->call('bringForward')->assertSet('modal', null);
        $this->assertSame('2026-12-10', $found->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-07', $t->fresh()->due_date->toDateString());
        $this->assertTrue(UserNotification::where('user_id', $gary->id)->where('title', 'Earlier due date: Create tables')->where('sub', 'like', 'Now due 07/12/26 (was 12/12/26)%')->exists());
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Brought forward']);
        $this->assertNull(ProjectStages::early($p->fresh()));   // once per stage
    }

    public function test_keep_the_dates_moves_nothing(): void
    {
        [$p, $pic, , $found, $t] = $this->project();
        $this->actingAs($pic);
        Livewire::test(ProjectPage::class, ['project' => $p])->call('keepDates');
        $this->assertSame('2026-12-15', $found->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-12', $t->fresh()->due_date->toDateString());
        $this->assertNull(ProjectStages::early($p->fresh()));
    }

    /* PIC is the GM or the CEO (user 2026-11-25): Assign to lists the people under the GM in Reports to; the CEO sees the same people */
    public function test_gm_and_ceo_as_pic_list_the_people_under_the_gm(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $gm = User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail();
        $ceo = User::whereHas('employee', fn ($e) => $e->where('level', 'CEO'))->firstOrFail();
        $a = \App\Support\WorkPeople::picDeptOptions($gm->id)->pluck('id')->sort()->values()->all();
        $b = \App\Support\WorkPeople::picDeptOptions($ceo->id)->pluck('id')->sort()->values()->all();
        $this->assertNotEmpty($a);
        $this->assertSame($a, $b);
        $under = \App\Support\WorkPeople::under($gm->id);
        $this->assertTrue(collect($a)->every(fn ($id) => isset($under[$id])));
        $this->assertNotContains($gm->id, $a);
        $this->assertNotContains($ceo->id, $b);
    }
}
