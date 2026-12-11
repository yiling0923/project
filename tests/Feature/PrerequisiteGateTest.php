<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\CampaignPage;
use App\Livewire\NewProject;
use App\Models\Campaign;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\ProjectStages;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Prerequisites must be Done before Testing (project) and before a brand task goes Live (campaign) — user 2026-11-25. */
class PrerequisiteGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_project_waits_before_testing_until_every_prerequisite_is_done(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->tasks()->delete();
        $p->milestones()->delete();
        $p->prerequisites()->delete();
        $p->update(['stage' => 4, 'dev_stage' => 2, 'status' => 'active', 'is_archived' => false, 'template_id' => \App\Models\ProjectTemplate::firstOrFail()->id]);   // Integration is the current stage
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $m = Milestone::create(['project_id' => $p->id, 'name' => 'Connected', 'due_date' => today(), 'owner_id' => $pic->id, 'stage_index' => 3]);
        Task::create(['project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $pic->id, 'reviewer_id' => $pic->id, 'name' => 'Connect it',
            'status' => TaskStatus::Done, 'priority' => 'normal', 'progress' => 100, 'due_date' => today(), 'created_on' => today(), 'done_on' => today(), 'accepted_on' => today()]);
        $pre = $p->prerequisites()->create(['item' => 'API keys', 'owner_id' => $pic->id, 'due_date' => today(), 'status' => 'Pending']);

        $p = $p->fresh(['milestones', 'tasks', 'prerequisites']);
        $this->assertSame(3, $p->barIndex());
        $this->assertFalse(ProjectStages::sync($p));                      // Integration is done, but no Testing yet
        $this->assertSame(3, $p->fresh()->barIndex());
        $this->assertSame(1, ProjectStages::waitingForPrerequisites($p)['left']);
        $this->assertNull(ProjectStages::ready($p));

        $pre->update(['status' => 'Done']);
        $p = $p->fresh(['milestones', 'tasks', 'prerequisites']);
        $this->assertTrue(ProjectStages::sync($p));                       // now it moves on
        $this->assertGreaterThan(3, $p->fresh()->barIndex());
    }

    public function test_a_brand_task_cannot_go_live_before_the_prerequisites_are_done(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::whereHas('rollouts', fn ($r) => $r->where('stage', 'Scheduled'))->first() ?? Campaign::firstOrFail();
        $r = $c->rollouts()->where('stage', '!=', 'Live')->firstOrFail();
        $r->update(['stage' => 'Scheduled', 'publish_at' => now()->addDay()]);
        $c->prerequisites()->delete();
        $c->prerequisites()->create(['item' => 'Brand assets', 'owner_id' => null, 'owner_label' => 'External / client', 'due_date' => today(), 'status' => 'Pending']);
        $rules = new \App\Support\RolloutRules(User::findOrFail($c->roleIds('pm')[0]));

        $this->assertFalse($rules->setStage($c->fresh('rollouts'), $r->fresh(), 'Live'));
        $this->assertSame('Scheduled', $r->fresh()->stage);
        $c->prerequisites()->update(['status' => 'Done']);
        $r->load('people');
        if ($r->people->isEmpty()) {
            $r->people()->attach($c->roleIds('pic')[0]);
        }
        $this->assertTrue($rules->setStage($c->fresh('rollouts'), $r->fresh('people'), 'Live'));
    }

    public function test_the_owner_option_shows_who_the_project_manager_is(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $joe = User::where('username', 'joe.ho')->firstOrFail();
        $this->actingAs($joe);
        Livewire::test(NewProject::class)->call('start')->assertSet('roles.pms', [(string) $joe->id])->set('step', 4)->assertSee($joe->name.' · Project manager');
    }

    /* Start project waits for every prerequisite; the owners are reminded (user 2026-11-25) */
    public function test_start_project_waits_for_the_prerequisites_and_reminds_the_owner(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->update(['stage' => 1, 'status' => 'active', 'is_archived' => false]);
        $p->prerequisites()->delete();
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $owner = User::where('username', 'gary')->firstOrFail();
        $pre = $p->prerequisites()->create(['item' => 'API keys', 'owner_id' => $owner->id, 'due_date' => today()->addDays(3), 'status' => 'Pending']);
        $this->actingAs($pic);

        Livewire::test(\App\Livewire\ProjectPage::class, ['project' => $p->fresh()])->call('act', 'start')->assertSet('modal', null);
        $this->assertSame(1, $p->fresh()->stage);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $owner->id, 'title' => 'Prerequisite to finish: API keys', 'link_type' => 'project']);
        // asked twice on the same day: still one reminder
        Livewire::test(\App\Livewire\ProjectPage::class, ['project' => $p->fresh()])->call('act', 'start');
        $this->assertSame(1, \App\Models\UserNotification::where('user_id', $owner->id)->where('title', 'Prerequisite to finish: API keys')->count());
        // the owner also sees it in the bell list until it is marked ready
        \App\Support\Waiting::forget();
        $this->assertTrue(collect(\App\Support\Waiting::for($owner))->contains(fn ($w) => $w['title'] === 'Prerequisite to finish: API keys'));

        $pre->update(['status' => 'Done']);
        $this->actingAs($pic);
        Livewire::test(\App\Livewire\ProjectPage::class, ['project' => $p->fresh()])->call('act', 'start')->assertSet('modal', 'confirm')->call('confirm');
        $this->assertSame(3, $p->fresh()->stage);
    }

    public function test_a_campaign_starts_any_time_but_only_goes_live_after_the_prerequisites_are_done(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::firstOrFail();
        $r = $c->rollouts()->firstOrFail();
        $r->update(['stage' => 'To do']);
        $r->people()->syncWithoutDetaching([$c->roleIds('pic')[0]]);
        $c->prerequisites()->delete();
        $c->prerequisites()->create(['item' => 'Brand assets', 'owner_id' => null, 'owner_label' => 'External / client', 'due_date' => today(), 'status' => 'Pending']);
        $rules = new \App\Support\RolloutRules(User::findOrFail($c->roleIds('pm')[0]));

        $this->assertSame(0, \App\Support\RolloutRules::prerequisiteBlock($c, $r->fresh(), 'In progress'));   // starting never waits (owner 2026-12-11)
        $this->assertTrue($rules->setStage($c->fresh('rollouts'), $r->fresh('people'), 'In progress'));
        $this->assertSame(1, \App\Support\RolloutRules::prerequisiteBlock($c, $r->fresh(), 'Live'));        // going Live still waits
        $c->prerequisites()->update(['status' => 'Done']);
        $this->assertSame(0, \App\Support\RolloutRules::prerequisiteBlock($c, $r->fresh(), 'Live'));
    }
}