<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\ProjectPage;
use App\Livewire\WorkPrerequisites;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Restore from the Archive: dates that passed are set again first; a new prerequisite tells its owner (user 2026-11-25). */
class RestoreDatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_restore_asks_for_a_new_date_for_everything_that_passed(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->tasks()->delete();
        $p->milestones()->delete();
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $gary = User::where('username', 'gary')->firstOrFail();
        $p->update(['start_date' => today()->subDays(40), 'end_date' => today()->addDays(30), 'is_archived' => true, 'status' => 'cancelled', 'prev_status' => 'active', 'archived_on' => today()->subDays(5)]);
        $m = Milestone::create(['project_id' => $p->id, 'name' => 'Build', 'due_date' => today()->subDays(3), 'owner_id' => $pic->id, 'stage_index' => 2]);
        $t = Task::create(['project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $gary->id, 'reviewer_id' => $pic->id, 'name' => 'Make it', 'status' => TaskStatus::InProgress,
            'priority' => 'normal', 'progress' => 20, 'due_date' => today()->subDays(5), 'created_on' => today()->subDays(20)]);
        $this->actingAs(User::whereHas('role', fn ($r) => $r->where('key', 'sysadmin'))->firstOrFail());

        $c = Livewire::test(ProjectPage::class, ['project' => $p->fresh()])->call('act', 'restore')->assertSet('modal', 'restore')->assertSee('2 dates have passed');
        $c->call('restore')->assertSet('err', 'Set a new date for every item in the list.');
        $this->assertTrue($p->fresh()->is_archived);
        // the task cannot be due after its milestone
        $c->set('f.dates.ms-'.$m->id, today()->addDays(2)->toDateString())->set('f.dates.task-'.$t->id, today()->addDays(5)->toDateString())->call('restore');
        $this->assertStringContainsString('is due after its milestone', $c->get('err'));
        $c->set('f.dates.task-'.$t->id, today()->addDays(1)->toDateString())->call('restore')->assertSet('modal', null);

        $p = $p->fresh();
        $this->assertFalse($p->is_archived);
        $this->assertSame(today()->addDays(2)->toDateString(), $m->fresh()->due_date->toDateString());
        $this->assertSame(today()->addDays(1)->toDateString(), $t->fresh()->due_date->toDateString());
        $this->assertTrue(UserNotification::where('user_id', $gary->id)->where('title', 'Due date changed: Make it')->exists());
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Dates set again']);
    }

    public function test_a_new_prerequisite_tells_its_owner_at_once(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $owner = User::where('username', 'gary')->firstOrFail();
        $this->actingAs($pic);
        Livewire::test(WorkPrerequisites::class, ['type' => 'project', 'wid' => $p->id])->call('openEdit')
            ->set('f.item', 'Server access')->set('f.owner', (string) $owner->id)->set('f.due', today()->addDays(4)->toDateString())->call('save');
        $this->assertDatabaseHas('user_notifications', ['user_id' => $owner->id, 'title' => 'Prerequisite to finish: Server access', 'link_type' => 'project', 'link_id' => $p->id]);
    }
}
