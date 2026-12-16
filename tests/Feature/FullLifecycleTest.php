<?php

namespace Tests\Feature;

use App\Livewire\CampaignPage;
use App\Livewire\NewCampaign;
use App\Livewire\NewProject;
use App\Livewire\ProjectMilestones;
use App\Livewire\ProjectPage;
use App\Livewire\RequirementsForm;
use App\Livewire\TaskList;
use App\Livewire\WorkPrerequisites;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A project and a campaign walked from the very first button to the last (user 2026-11-25), including the client's part.
 */
class FullLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_a_project_from_the_first_button_to_close(): void
    {
        $joe = $this->user('joe.ho');           // Product Team: opens it and is its Project Manager
        $gan = $this->user('gan.siong.yi');     // the PIC (Head of Back End)
        $this->actingAs($joe);

        // 1. open the project (no template: milestones are planned by hand)
        Livewire::test(NewProject::class)->call('start')->set('f.name', 'Walkthrough website')->set('f.client', 'orchid lane holdings')
            ->set('roles.pics', [(string) $gan->id])->call('create');
        $p = Project::where('name', 'Walkthrough website')->firstOrFail();
        $this->assertSame(3, $p->stage);   // it started by itself: Planning, no Start button (user 2026-12-09)

        // 2. the prerequisites do not hold the start, but they must all be Done before Testing: mark them Done now
        $this->assertGreaterThan(0, $p->prerequisites()->count());
        foreach ($p->prerequisites as $pre) {
            Livewire::test(WorkPrerequisites::class, ['type' => 'project', 'wid' => $p->id])->call('toggle', $pre->id);
        }
        $this->assertSame(0, $p->prerequisites()->where('status', '!=', 'Done')->count());

        // 3. one milestone in every stage
        $due = fn (int $i) => today()->addDays(8 + 4 * $i);
        foreach (range(0, 5) as $i) {
            Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('openMilestone')->set('f.name', 'Goal '.($i + 1))
                ->set('f.due', $due($i)->toDateString())->set('f.owner', (string) $gan->id)->set('f.stg', (string) $i)->call('saveMilestone')->assertSet('modal', null);
        }
        $p = $p->fresh(['milestones']);
        $this->assertSame(6, $p->milestones->count());

foreach (\App\Support\WorkPeople::picDeptOptions((int) $gan->id)->pluck('id') as $__u) { $p->members()->firstOrCreate(['user_id' => $__u, 'role' => 'member']); }
        // 4. in each stage: add a task, do it, hand it in, accept it, finish the stage
        foreach ($p->milestones->sortBy('stage_index') as $m) {
            $this->actingAs($joe);
            $t = Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('openTask', $m->id);
            // somebody other than the PIC: nobody accepts their own work
            $worker = User::findOrFail($t->instance()->peopleOptions()->first(fn ($o) => (int) $o['id'] !== $gan->id)['id']);
            $t->set('f.name', 'Work '.$m->name)->call('pickAdd', 'who', (string) $worker->id)->set('f.due', $m->due_date->toDateString())->call('saveTask')->assertSet('modal', null);
            $task = Task::where('project_id', $p->id)->where('name', 'Work '.$m->name)->firstOrFail();

            $this->actingAs($worker);
            Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $task->id)
                ->call('open', 'update', $task->id)->set('f.pct', 50)->set('f.note', 'Built the first half and tested it')->call('save')->assertSet('modal', null)
                ->call('open', 'submit', $task->id)->set('f.note', 'Everything is finished and tested')->set('f.links', '')->call('save')->assertSet('modal', null);
            $this->assertSame('In review', $task->fresh()->status->value);

            $this->actingAs($gan);
            Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'accept', $task->id)->call('save')->assertSet('modal', null);
            $this->assertSame('Done', $task->fresh()->status->value);

            // the milestone is not due yet: the Project Manager finishes the stage
            $this->actingAs($joe);
            Livewire::test(ProjectPage::class, ['project' => $p->fresh()])->call('openFinish')->assertSet('modal', 'finish')->call('finishEarly')->assertSet('modal', null);
        }
        $p = $p->fresh(['milestones', 'tasks']);
        $this->assertSame(5, $p->barIndex());                                       // Launch and close
        $this->assertTrue(\App\Support\ProjectStages::allMilestonesDone($p));

        // 5. close it
        Livewire::test(ProjectPage::class, ['project' => $p])->call('openClose')->assertSet('modal', 'close')->set('f.lv', 'https://walkthrough.example.com')->call('closeProject')->assertSet('modal', null);
        $this->assertSame('completed', $p->fresh()->status);
    }

    public function test_a_campaign_from_the_first_button_to_live_with_the_client(): void
    {
        $joe = $this->user('joe.ho');
        $neko = Brand::where('name', 'Neko89')->firstOrFail();
        $this->actingAs($joe);

        // 1. open the campaign: one brand, one feature
        Livewire::test(NewCampaign::class)->call('start')->set('f.name', 'Walkthrough event')->call('go', 1)->assertSet('step', 1)->call('go', 1)->assertSet('step', 2)
            ->call('toggleBrand', (string) $neko->id, true)->set("mdates.{$neko->id}.ld", '2027-02-01')->set("mdates.{$neko->id}.dd", '2027-01-28')->call('go', 1)->assertSet('step', 3)
            ->call('toggleFeat', 'Lucky Spin', true)->call('go', 1)->assertSet('step', 4)
            ->set('dates.'.NewCampaign::fkey('Lucky Spin').'.d', '2027-02-01')->call('go', 1)->assertSet('step', 5)->call('create');
        $c = Campaign::where('name', 'Walkthrough event')->firstOrFail();
        $r = $c->rollouts()->firstOrFail();
        $this->assertSame('To do', $r->stage);

        // 2. add people (PIC first): the work starts at once, the prerequisites no longer hold it back (owner 2026-12-11)
        $pic = $this->user('gan.siong.yi');
        $c->members()->firstOrCreate(['user_id' => $pic->id, 'role' => 'pic']);
        $page = Livewire::test(CampaignPage::class, ['campaign' => $c->fresh()])->call('viewRoll', $r->id)->call('goNext')->assertSet('modal', 'edit-roll')->set('f.pic', (string) $pic->id);
        $worker = User::findOrFail($page->instance()->rollWhoOptions()->first()['id']);
        $page->set('f.desc', 'Event page build')->call('pickAdd', 'who', (string) $worker->id)->call('saveEditRoll');
        $this->assertSame('In progress', $r->fresh()->stage);
        $this->assertTrue($r->fresh('people')->people->isNotEmpty());

        foreach ($c->prerequisites as $pre) {
            Livewire::test(WorkPrerequisites::class, ['type' => 'campaign', 'wid' => $c->id])->call('toggle', $pre->id);
        }

        // 3. the client writes the requirements
        $minh = $this->user('orchid.minhanh');
        $this->actingAs($minh);
        Livewire::test(RequirementsForm::class, ['rollout' => $r, 'popup' => true])->set('f.objective', 'More daily logins over Lunar New Year')->call('save');
        $this->assertSame(1, $r->requirements()->count());

        // 4. staff: build it, send it to the client for testing
        $this->actingAs($joe);
        $page = Livewire::test(CampaignPage::class, ['campaign' => $c->fresh()])->call('viewRoll', $r->id)->call('goNext');
        $this->assertSame('In progress', $r->fresh()->stage);
        $page->call('goNext')->assertSet('modal', 'testing')->set('f.url', 'https://staging.neko89.example/spin')->call('saveTesting');
        $this->assertSame('Client testing', $r->fresh()->stage);

        // 5. the client tests it and approves
        $this->actingAs($minh);
        Livewire::test(RequirementsForm::class, ['rollout' => $r->fresh(), 'popup' => true])->call('approve');
        $this->assertNotNull($r->fresh()->client_ok_at);

        // 6. staff: schedule the go-live, then it goes live
        $this->actingAs($joe);
        $page = Livewire::test(CampaignPage::class, ['campaign' => $c->fresh()])->call('viewRoll', $r->id)->call('goNext')->assertSet('modal', 'schedule')
            ->set('f.d', '2027-02-01')->set('f.t', '10:00')->call('saveSchedule');
        $this->assertSame('Scheduled', $r->fresh()->stage);
        $page->call('goNext');
        $this->assertSame('Live', $r->fresh()->stage);
        $this->assertSame('Done', $c->fresh(['rollouts'])->stage()[0]);
    }
}
