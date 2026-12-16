<?php

namespace Tests\Feature;

use App\Livewire\CampaignPage;
use App\Models\Campaign;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GridTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_grid_cell_lists_its_tasks_and_a_shared_task_shows_in_every_brand(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs(\App\Models\User::where('username', 'joe.ho')->firstOrFail());
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $r->feature->tasks()->create(['rollout_id' => null, 'name' => 'Shared artwork zz', 'description' => 'x', 'due_date' => '2027-01-05', 'created_by' => 1]);
        $r->feature->tasks()->create(['rollout_id' => $r->id, 'name' => 'Own task zz', 'description' => 'x', 'due_date' => '2027-01-05', 'created_by' => 1]);
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->assertSee('Shared artwork zz')->assertSee('Own task zz');
    }

    public function test_starting_a_feature_task_tells_the_people_who_follow_it(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $lead = $c->members->whereIn('role', ['pm', 'pic'])->first()->user_id;
        $doer = $c->members->first(fn ($m) => $m->user_id !== $lead)->user_id;
        $t = $r->feature->tasks()->create(['rollout_id' => $r->id, 'name' => 'Start me zz', 'description' => 'x', 'due_date' => '2027-01-05', 'assignee_id' => $doer, 'created_by' => $lead]);
        $this->assertTrue(\App\Support\FeatureTaskFlow::start($t->fresh(), \App\Models\User::findOrFail($doer)));
        $this->assertDatabaseHas('user_notifications', ['user_id' => $lead, 'link_type' => 'ftask', 'link_id' => $t->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $doer, 'title' => \App\Models\User::findOrFail($doer)->name.' started a task: Start me zz']);
    }

    public function test_everyone_on_a_task_can_comment_and_the_others_are_told(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $lead = $c->members->whereIn('role', ['pm', 'pic'])->first()->user_id;
        $doer = $c->members->first(fn ($m) => $m->user_id !== $lead)->user_id;
        $t = $r->feature->tasks()->create(['rollout_id' => $r->id, 'name' => 'Talk about me zz', 'description' => 'x', 'due_date' => '2027-01-05', 'assignee_id' => $doer, 'created_by' => $lead]);
        $me = \App\Models\User::findOrFail($doer);
        $this->assertTrue(\App\Support\FeatureTaskFlow::comment($t->fresh(), $me, 'Logo file is in the shared folder'));
        $this->assertDatabaseHas('feature_task_updates', ['feature_task_id' => $t->id, 'kind' => 'comment', 'user_id' => $doer, 'note' => 'Logo file is in the shared folder']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $lead, 'title' => $me->name.' commented on a task: Talk about me zz']);
        $this->assertSame('Write your comment first.', \App\Support\FeatureTaskFlow::comment($t->fresh(), $me, ' '));
        $client = \App\Models\User::whereHas('clientContact')->firstOrFail();
        $this->assertFalse(\App\Support\FeatureTaskFlow::canComment($t->fresh(), $client));
        // the box in the task pop-up on the Tasks page
        Livewire::actingAs($me)->test(\App\Livewire\TaskList::class)->call('openFeatureModal', $t->id, 'view')->set('fs.comment', 'Second note')->call('postFeatureComment')
            ->assertSee('Logo file is in the shared folder')->assertSee('Second note');
        // the box under the task in the brand task pop-up
        Livewire::actingAs(\App\Models\User::findOrFail($lead))->test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])
            ->call('openFeatureTasks', $r->campaign_feature_id, $r->id)->call('askFeatureReason', $t->id, 'comments')->assertSee('Add a comment')->assertSee('Second note')
            ->set('f.reason', 'Thanks, checked')->call('postFeatureComment')->assertSee('Thanks, checked');
    }

    public function test_a_campaign_member_adds_a_task_for_themself_and_the_lead_reviews_it(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $lead = $c->members->whereIn('role', ['pm', 'pic'])->first()->user_id;
        $doer = \App\Models\User::findOrFail($c->members->first(fn ($m) => ! in_array($m->role, ['pm', 'pic'], true))->user_id);
        $page = Livewire::actingAs($doer)->test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid']);
        $page->call('viewRoll', $r->id);
        $page->assertSee('Add task');
        $page->call('openFeatureTasks', $r->campaign_feature_id, $r->id, 'add')->assertSee('This task is assigned to you')
            ->set('f.name', 'Mine zz')->set('f.desc', 'Do it')->set('f.d', '2027-01-05')->call('addFeatureTask')->assertSet('err', null);
        $t = \App\Models\FeatureTask::where('name', 'Mine zz')->firstOrFail();
        $this->assertSame($doer->id, $t->assignee_id);
        $this->assertSame($doer->id, $t->created_by);
        $this->assertNotContains($doer->id, \App\Support\FeatureTaskFlow::reviewers($t));   // the PM / PIC reviews it
        $this->assertContains($lead, \App\Support\FeatureTaskFlow::reviewers($t));
    }

    public function test_a_campaign_task_notification_opens_that_task(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $lead = \App\Models\User::findOrFail($c->members->whereIn('role', ['pm', 'pic'])->first()->user_id);
        $doer = \App\Models\User::findOrFail($c->members->first(fn ($m) => $m->user_id !== $lead->id)->user_id);
        $t = $r->feature->tasks()->create(['rollout_id' => $r->id, 'name' => 'Open me zz', 'description' => 'x', 'due_date' => '2027-01-05', 'assignee_id' => $doer->id, 'created_by' => $lead->id]);
        // the reviewer lands on the brand task with the Tasks list open
        $url = \App\Support\Waiting::url('ftask', $t->id, $lead);
        $this->assertStringContainsString('?ft='.$t->id, (string) $url);
        $this->actingAs($lead)->get($url)->assertOk()->assertSee('Open me zz');
        // the person doing it lands on My Tasks with the View Task pop-up
        $mine = \App\Support\Waiting::url('ftask', $t->id, $doer);
        $this->assertStringContainsString('/my-tasks?ft='.$t->id, (string) $mine);
        $this->actingAs($doer)->get($mine)->assertOk()->assertSee('FTK-');
    }
}
