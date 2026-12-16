<?php

namespace Tests\Feature;

use App\Livewire\CampaignPage;
use App\Livewire\Clients;
use App\Livewire\NewCampaign;
use App\Livewire\RequirementsForm;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\LibraryFeature;
use App\Models\Rollout;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Work › campaigns: wizard, campaign page, brand tasks, requirements forms, client portal (mock js/campaign*.js), 2026-11-22. */
class CampaignTest extends TestCase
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

    private function xmas(): Campaign
    {
        return Campaign::where('name', 'Christmas Event')->firstOrFail();
    }

    private function roll(string $title, string $brand, string $region = 'VN'): Rollout
    {
        $b = Brand::where('name', $brand)->where('region', $region)->firstOrFail();

        return Rollout::where('title', $title)->where('brand_id', $b->id)->firstOrFail();
    }

    public function test_demo_campaign_and_every_tab(): void
    {
        $c = $this->xmas();
        $this->assertSame(20, $c->rollouts()->count());
        $this->actingAs($this->user('tang'));
        foreach (['overview', 'grid', 'activity'] as $tab) {
            $this->get(route('campaign', [$c, $tab]))->assertOk()->assertSee('Christmas Event')->assertSee('CMP-');
        }
        $this->get(route('campaign', $c))->assertSee('Campaign stages')->assertSee('Next go-live');
        $this->get(route('campaign', [$c, 'grid']))->assertSee('Lucky Spin')->assertSee('Neko89 (VN)');
        $this->get('/work')->assertSee('Christmas Event')->assertSee('Campaign');
        // Gary is not on it
        $this->actingAs($this->user('gary'))->get(route('campaign', $c))->assertNotFound();
        // Jeff Yeoh only sees his own brand tasks
        $jeff = User::where('name', 'Jeff Yeoh')->firstOrFail();
        $this->actingAs($jeff)->get(route('campaign', $c))->assertOk()->assertSee('You see only the brand tasks assigned to you');
    }

    public function test_wizard_creates_features_brand_tasks_dates_and_prerequisites(): void
    {
        $joe = $this->user('joe.ho');
        $this->actingAs($joe);
        $neko = Brand::where('name', 'Neko89')->first();
        $eu9 = Brand::where('name', 'EU9')->where('region', 'SG')->first();
        $c = Livewire::test(NewCampaign::class)->call('start')->assertSet('open', true)
            ->call('go', 1)->assertSet('err', 'Give the campaign a name.')
            ->set('f.name', 'Lunar New Year 2027')->call('go', 1)->assertSet('step', 1)->call('go', 1)->assertSet('step', 2)
            ->call('go', 1)->assertSet('err', 'Tick at least one brand.')
            ->call('toggleBrand', (string) $neko->id, true)->call('toggleBrand', (string) $eu9->id, true)
            ->set("mdates.{$neko->id}.ld", '2027-02-01')->set("mdates.{$neko->id}.dd", '2027-02-05')->call('go', 1)
            ->assertSet('err', 'Neko89 (VN): the deadline is after its go-live. The deadline is when everything must be ready, so it comes first.')
            ->set("mdates.{$neko->id}.dd", '2027-01-28')->call('go', 1)->assertSet('step', 3)
            ->call('toggleFeat', 'Lucky Spin', true)->set('newFeat', 'Red Envelope Rain')->set('newDesc', 'Daily red envelopes for every brand.')->call('addFeat')->assertSet('newDesc', '')->assertSet('ask', 'Red Envelope Rain')->call('keepFeat', true)
            ->call('go', 1)->assertSet('step', 4)
            ->call('setPick', 'Red Envelope Rain', (string) $eu9->id, false)->call('go', 1)->assertSet('err', 'Fill in "Go-live" for Lucky Spin.')   // required (2026-11-25)
            ->set('dates.'.NewCampaign::fkey('Lucky Spin').'.d', '2027-02-01')->set('dates.'.NewCampaign::fkey('Red Envelope Rain').'.d', '2027-02-01')
            ->call('go', 1)->assertSet('step', 5)
            ->call('create');
        $camp = Campaign::where('name', 'Lunar New Year 2027')->firstOrFail();
        $c->assertRedirect(route('campaign', $camp));
        $this->assertSame(2, $camp->features()->count());
        $this->assertSame(3, $camp->rollouts()->count());   // Lucky Spin × 2 brands + Red Envelope Rain × Neko89
        $this->assertSame('2027-02-01 10:00', $camp->rollouts()->where('brand_id', $neko->id)->first()->publish_at->format('Y-m-d H:i'));
        $this->assertSame('2027-02-01', $camp->end_date->toDateString());   // no end date: the latest brand go-live
        $this->assertSame(3, $camp->prerequisites()->count());
        $this->assertTrue(LibraryFeature::where('name', 'Red Envelope Rain')->exists());
        $this->assertSame('Daily red envelopes for every brand.', LibraryFeature::where('name', 'Red Envelope Rain')->value('description'));   // kept: the details go to Templates too
        $this->assertSame('Daily red envelopes for every brand.', $camp->features()->where('name', 'Red Envelope Rain')->value('description'));
        $this->assertSame('Daily red envelopes for every brand.', $camp->rollouts()->where('title', 'Red Envelope Rain')->first()->description);
        $this->assertTrue($camp->members()->where('user_id', $joe->id)->where('role', 'pm')->exists());
        $this->assertDatabaseHas('activity_logs', ['campaign_id' => $camp->id, 'action' => 'Created']);
    }

    public function test_the_steps_at_the_top_can_be_clicked(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Livewire::test(NewCampaign::class)->call('start')->call('goTo', 3)->assertSet('step', 0)->assertSet('err', 'Give the campaign a name.')   // stops at the first mistake
            ->set('f.name', 'Click steps')->call('goTo', 2)->assertSet('step', 2)->assertSet('err', null)->call('goTo', 0)->assertSet('step', 0);   // back is free
    }

    public function test_the_wizard_refuses_dates_in_the_past(): void
    {
        $this->actingAs($this->user('joe.ho'));   // Product Team: is the Project Manager by default
        $neko = Brand::where('name', 'Neko89')->first();
        $past = today()->subDays(3)->toDateString();
        $c = Livewire::test(NewCampaign::class)->call('start')->set('f.name', 'Past dates')
            ->call('go', 1)->call('go', 1)->assertSet('step', 2)
            ->call('toggleBrand', (string) $neko->id, true)
            ->set("mdates.{$neko->id}.dd", $past)->call('go', 1)->assertSet('step', 2)
            ->assertSet('err', 'Neko89 (VN): the deadline cannot be in the past.');
        $c->set("mdates.{$neko->id}.dd", today()->addDays(5)->toDateString())->set("mdates.{$neko->id}.ld", today()->addDays(9)->toDateString())
            ->call('go', 1)->assertSet('step', 3)->call('toggleFeat', 'Lucky Spin', true)->call('go', 1)->assertSet('step', 4)
            ->set('dates.'.NewCampaign::fkey('Lucky Spin').'.d', $past)->call('go', 1)
            ->assertSet('err', 'The go-live for Lucky Spin cannot be in the past.')->assertSet('step', 4);
    }

    public function test_the_project_manager_is_asked_for_on_the_team_step_not_on_details(): void
    {
        $this->actingAs($this->user('tang'));
        Livewire::test(NewCampaign::class)->call('start')->set('f.name', 'Team step check')
            ->set('roles.pms', [])->call('go', 1)->assertSet('err', null)->assertSet('step', 1)
            ->call('go', 1)->assertSet('err', 'Pick at least one Project Manager in People & roles.')->assertSet('step', 1)
            ->assertSee('People &amp; roles', false)->assertSee('Team Members');
    }

    public function test_wizard_offers_each_pics_team_as_members(): void
    {
        $joe = $this->user('joe.ho');
        $this->actingAs($joe);
        $tm = \App\Models\TeamMember::all()->first(fn ($m) => \App\Models\TeamMember::where('team_id', $m->team_id)->where('user_id', '!=', $m->user_id)->exists());
        $pic = $tm->user_id;
        $mate = \App\Models\TeamMember::where('team_id', $tm->team_id)->where('user_id', '!=', $pic)->value('user_id');
        $neko = Brand::where('name', 'Neko89')->first();
        $c = Livewire::test(NewCampaign::class)->call('start')->set('f.name', 'Team Picks')
            ->set('roles.pms', [(string) $joe->id])->set('roles.pics', [(string) $pic]);
        $team = $c->instance()->picTeams->first();
        $this->assertTrue($team['pics']->contains('id', $pic));
        $this->assertTrue($team['people']->contains('id', $mate));
        $c->set('roles.members', [(string) $mate, '999999'])->call('go', 1)->assertSet('step', 1)->call('go', 1)
            ->call('toggleBrand', (string) $neko->id, true)->call('go', 1)
            ->call('toggleFeat', 'Lucky Spin', true)->call('go', 1)
            ->set('dates.'.NewCampaign::fkey('Lucky Spin').'.d', '2027-02-01')->call('go', 1)->call('create');
        $camp = Campaign::where('name', 'Team Picks')->firstOrFail();
        $this->assertTrue($camp->members()->where('user_id', $mate)->where('role', 'member')->exists());
        $this->assertSame(1, $camp->members()->where('role', 'member')->count());   // an id that is not in any chosen PIC's team is dropped
    }

    public function test_a_brand_task_can_be_copied_to_the_other_brands_that_have_not_started(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first(fn ($x) => $c->rollouts()->where('campaign_feature_id', $x->campaign_feature_id)->where('id', '!=', $x->id)->exists());
        $this->assertNotNull($r);
        $c->rollouts()->where('campaign_feature_id', $r->campaign_feature_id)->update(['stage' => 'To do']);
        $c->load('rollouts');
        $other = $c->rollouts()->where('campaign_feature_id', $r->campaign_feature_id)->where('stage', 'To do')->where('id', '!=', $r->id)->first();
        $r->update(['description' => 'Same brief for all']);
        $r->requirements()->create(['version' => 1, 'user_id' => auth()->id(), 'fields' => ['objective' => 'Win'], 'copied_from_rollout_id' => null]);
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('viewRoll', $r->id)->call('openCopyTo')->assertSet('modal', 'copyto')
            ->set('f.to', [(string) $other->id])->call('saveCopyTo')->assertSet('modal', null);
        $other->refresh();
        $this->assertSame('Same brief for all', $other->description);
        $this->assertSame('Win', $other->requirements()->latest('id')->first()->fields['objective']);
    }

    public function test_a_campaign_can_be_closed_and_reopened_before_every_brand_task_is_live(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $c->update(['status' => 'active']);
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('act', 'close')->assertSet('modal', 'close-camp')
            ->set('f.note', 'Client is happy')->call('saveCloseCampaign')->assertSet('modal', null);
        $this->assertSame('completed', $c->fresh()->status);
        $p->call('act', 'reopen');
        $this->assertSame('active', $c->fresh()->status);
    }

    public function test_a_feature_task_can_carry_an_optional_api_or_staging_link(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->with('brand')->get()->first();
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('openFeatureTasks', $r->campaign_feature_id, $r->id);
        $who = (string) $p->instance()->featureTaskPeople()->first()->id;
        $p->set('f.name', 'Wire the API')->set('f.desc', 'Hook up')->set('f.who', $who)->set('f.d', '2027-01-05')
            ->set('f.link', str_repeat('x', 1001))->call('addFeatureTask')->assertSet('err', 'Use at most 1000 characters for the material.')
            ->set('f.link', 'https://staging.example.com/api')->call('addFeatureTask')->assertSet('err', null);
        $this->assertSame('https://staging.example.com/api', \App\Models\FeatureTask::where('name', 'Wire the API')->value('ref_link'));
        $p->set('f.name', 'No link task')->set('f.desc', 'x')->set('f.who', $who)->set('f.d', '2027-01-05')->set('f.link', '')->call('addFeatureTask')->assertSet('err', null);
        $this->assertNull(\App\Models\FeatureTask::where('name', 'No link task')->value('ref_link'));
    }

    public function test_tasks_belong_to_a_brand_box_or_to_every_brand(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->with('brand')->get()->first();
        $other = $c->rollouts()->where('campaign_feature_id', $r->campaign_feature_id)->where('id', '!=', $r->id)->first();
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('openFeatureTasks', $r->campaign_feature_id, $r->id);
        $who = (string) $p->instance()->featureTaskPeople()->first()->id;
        $p
            ->assertSet('f.scope', 'brand')->assertSet('f.bid', $r->id)
            ->set('f.name', 'Brand legal check')->set('f.desc', 'Check the terms')->set('f.who', $who)->set('f.d', '2027-01-05')->call('addFeatureTask')->assertSet('err', null)
            ->set('f.name', 'Shared artwork')->set('f.desc', 'One banner for all')->set('f.scope', 'all')->set('f.who', $who)->set('f.d', '2027-01-05')->call('addFeatureTask')->assertSet('err', null);
        $mine = \App\Models\FeatureTask::where('name', 'Brand legal check')->firstOrFail();
        $this->assertSame($r->id, $mine->rollout_id);
        $this->assertTrue($r->fresh()->people->contains('id', (int) $who));   // the doer joined the brand's team by being given its task
        $this->assertNull(\App\Models\FeatureTask::where('name', 'Shared artwork')->value('rollout_id'));
        // a shared task puts its doer on every box of the feature
        $this->assertTrue(($other ?? $r)->fresh()->people->contains('id', (int) $who));
        // the drawer of the box lists its own and the shared task, the other brand's box also lists the shared one (the grid now shows every brand's tasks, so only the drawer text is checked)
        $p->call('closeModal')->call('viewRoll', $r->id)->assertSee('Brand legal check')->assertSee('Shared artwork');
        if ($other) {
            Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('viewRoll', $other->id)->assertSee('Shared artwork');
        }
    }

    public function test_the_brand_task_drawer_is_filled_in_and_started_on_one_screen(): void
    {
        $this->actingAs($this->user('leon.ong'));
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->where('stage', 'To do')->firstOrFail();
        $r->people()->detach();
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('viewRoll', $r->id);
        $p->assertSee('rf-desc', false)->assertSee('Save And Start Work');
        $who = (string) $p->instance()->rollTeamOptions()->first()['id'];
        $p->set('rf.desc', '')->call('saveRollInline', false)->assertSet('rferr', 'Fill in "Description".')
            ->set('rf.desc', 'Build it and test it')->set('rf.charge', '')->call('saveRollInline', true)->assertSet('rferr', 'Choose the person in charge.')
            ->set('rf.charge', $who)->call('saveRollInline', true)->assertSet('rferr', null);
        $this->assertSame((int) $who, (int) $r->fresh()->pic_id);
        $this->assertSame('In progress', $r->fresh()->stage);
        $this->assertTrue($r->fresh()->people->contains('id', (int) $who));
    }

    public function test_brand_task_steps_need_people_a_test_link_and_a_go_live(): void
    {
        $this->actingAs($this->user('leon.ong'));   // the GM: System Admin does no project work (2026-11-24)
        $c = $this->xmas();
        $r = $this->roll("SANTA'S GIFT GIVEAWAY", 'EU9', 'MY');   // To do, nobody on it
        // PIC first; "Who works on it" lists only that PIC's department (user 2026-11-25)
        $pic = \App\Models\User::with('employee')->findOrFail($c->members->where('role', 'pic')->first()->user_id);
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c])->call('viewRoll', $r->id)->assertSet('rid', $r->id)
            ->call('goNext')->assertSet('modal', 'edit-roll')->assertSet('f.start', true)
            ->set('f.pic', '')->call('saveEditRoll')->assertSet('err', 'Pick the PIC.')
            ->set('f.pic', (string) $pic->id)->call('saveEditRoll')->assertSet('err', 'Fill in "Description".')
            ->set('f.desc', 'Daily missions with rewards')->call('saveEditRoll')->assertSet('err', 'Fill in "Assign to".');
        $pool = $p->instance()->rollWhoOptions();
        $this->assertTrue($pool->every(fn ($o) => \App\Models\User::with('employee')->find($o['id'])->employee?->department_id === $pic->employee?->department_id || ! $pic->employee?->department_id));
        $worker = \App\Models\User::find($pool->first()['id']);
        $p->call('pickAdd', 'who', (string) $worker->id)->call('saveEditRoll');
        $this->assertSame('In progress', $r->fresh()->stage);
        $this->assertSame($pic->id, $r->fresh()->pic_id);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $worker->id, 'title' => 'You were given a brand task', 'link_type' => 'roll']);

        $p->call('goNext')->assertSet('modal', 'testing')->set('f.url', 'staging')->call('saveTesting')->assertSet('err', 'Enter a full link that starts with https://')
            ->set('f.url', 'https://staging.eu9my.example/gifts')->call('saveTesting');
        $this->assertSame('Client testing', $r->fresh()->stage);
        $p->call('goNext')->assertSet('modal', 'schedule')->set('f.d', '2026-12-20')->set('f.t', '10:00')->call('saveSchedule');
        $this->assertSame('Scheduled', $r->fresh()->stage);
        $p->call('goNext');
        $this->assertSame('Live', $r->fresh()->stage);
        $this->assertNotNull($r->fresh()->lived_at);
        $this->assertGreaterThanOrEqual(4, $r->logs()->count());
        $this->assertDatabaseHas('activity_logs', ['campaign_id' => $c->id, 'action' => 'Brand task moved']);
    }

    public function test_grid_actions_quick_add_feature_brand_dates_rename_and_bulk(): void
    {
        $this->actingAs($this->user('leon.ong'));   // the GM: System Admin does no project work (2026-11-24)
        $c = $this->xmas();
        $spin = $c->features()->where('name', 'Lucky Spin')->firstOrFail();
        $h5 = Brand::where('name', 'H5')->firstOrFail();
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c])->call('setTab', 'grid')
            ->call('openQuickAdd', $spin->id, $h5->id)->assertSet('modal', 'quick')->assertSet('f.copy', 'yes')->call('saveQuickAdd');
        $copy = Rollout::where('campaign_feature_id', $spin->id)->where('brand_id', $h5->id)->firstOrFail();
        $this->assertNotNull($copy->copied_from_id);
        $this->assertSame(1, $copy->requirements()->count());   // copied from Neko89's latest version

        $p->call('openAddFeature')->set('f.name', 'Mission Board')->call('saveFeature')->assertSet('err', 'Name the feature and tick at least one brand.')
            ->set('f.desc', 'Daily missions with rewards')->set('f.ms', [(string) $h5->id])->call('saveFeature')->assertSet('modal', null);
        $this->assertTrue($c->features()->where('name', 'Mission Board')->exists());
        // the details are kept on the feature and, ticked by default, saved to Templates for the next campaigns
        $this->assertSame('Daily missions with rewards', $c->features()->where('name', 'Mission Board')->value('description'));
        $this->assertTrue(\App\Models\LibraryFeature::where('name', 'Mission Board')->exists());

        // the same name again (any case) goes into the same row: only empty boxes are filled, one brand task per box (user 2026-11-25)
        $rows = $c->features()->count();
        $mb = $c->features()->where('name', 'Mission Board')->firstOrFail();
        $other = $c->rollouts()->pluck('brand_id')->unique()->reject(fn ($id) => $id === $h5->id || \App\Models\Rollout::where('campaign_feature_id', $mb->id)->where('brand_id', $id)->exists())->first();
        $p->call('openAddFeature')->set('f.name', 'mission board')->assertSee('is already on the grid')
            ->set('f.ms', [(string) $h5->id])->call('saveFeature')->assertSet('err', 'Mission Board already has a brand task for every brand you ticked.')
            ->set('f.ms', [(string) $h5->id, (string) $other])->call('saveFeature')->assertSet('modal', null);
        $this->assertSame($rows, $c->features()->count());   // no new row
        $this->assertSame(1, \App\Models\Rollout::where('campaign_feature_id', $mb->id)->where('brand_id', $h5->id)->count());
        $this->assertTrue(\App\Models\Rollout::where('campaign_feature_id', $mb->id)->where('brand_id', $other)->exists());
        // the bell tells the campaign's PM / PIC / Designer to add members
        $pic = $c->members()->where('role', 'pic')->value('user_id');
        $this->assertDatabaseHas('user_notifications', ['user_id' => $pic, 'kind' => 'act', 'link_type' => 'roll', 'sub' => 'Add members to start · '.$c->name]);

        $p->call('openBrandDates', $h5->id)->set('f.dd', 'not a date')->call('saveBrandDates')->assertSet('err', 'Check the deadline date.')
            ->set('f.dd', '2026-11-28')->call('saveBrandDates')->assertSet('modal', null);
        $p->call('openRenameFeature', $spin->id)->set('f.name', 'Lucky Spin Wheel')->call('saveRenameFeature');
        $this->assertSame('Lucky Spin Wheel', $spin->fresh()->name);

        // a stage on the Campaign stages card opens Brand tasks filtered to it
        $p->call('setTab', 'overview')->call('showStage', 'To do')->assertSet('tab', 'grid')->assertSet('flt', ['stage' => 'To do'])->call('showStage', 'Nope')->assertSet('flt', ['stage' => 'To do']);

        // the Member tick in People & roles: a plain team member of the campaign, who can then be given feature tasks
        $newbie = $this->user('ivan');
        $p->call('openRoles')->assertSet('modal', 'roles')->set('roles.members', [(string) $newbie->id])->call('saveRoles')->assertSet('modal', null);
        $this->assertTrue($c->fresh('members')->hasRole($newbie, 'member'));
        $this->assertTrue($p->instance()->featureTaskPeople()->contains('id', $newbie->id));

        // tasks inside a feature (owner 2026-12-10): add, tick, remove; the name is required
        $mateFirst = $c->members->first(fn ($m) => $m->user_id !== $this->user('leon.ong')->id)->user_id;
        $p->call('openFeatureTasks', $spin->id)->assertSet('modal', 'ftasks')->assertSee('No tasks yet for this feature.')
            ->call('addFeatureTask')->assertSet('err', 'Fill in "Task name".')
            ->set('f.name', 'Design the wheel artwork')->call('addFeatureTask')->assertSet('err', 'Fill in "Description".')
            ->set('f.desc', 'Banner and the wheel in 3 sizes')->call('addFeatureTask')->assertSet('err', 'Choose who it is for in "Assign to".')
            ->set('f.who', (string) $mateFirst)->call('addFeatureTask')->assertSet('err', 'Fill in "Due date".')
            ->set('f.d', '2027-01-05')->call('addFeatureTask')->assertSet('err', null)->assertSee('Design the wheel artwork')->assertSee('Banner and the wheel in 3 sizes')->assertSet('modal', 'ftasks');
        $ft = \App\Models\FeatureTask::where('campaign_feature_id', $spin->id)->firstOrFail();
        // a task given to someone else tells them (the bell); one given to yourself does not
        $mate = $c->members->first(fn ($m) => $m->user_id !== $this->user('leon.ong')->id)->user_id;
        $p->set('f.name', 'Get legal approval')->set('f.desc', 'Prize wording')->set('f.who', (string) $mate)->set('f.d', '2027-01-06')->call('addFeatureTask')->set('f.name', 'My own reminder')->set('f.desc', 'Self')->set('f.who', (string) $this->user('leon.ong')->id)->set('f.d', '2027-01-07')->call('addFeatureTask');
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'kind' => 'act', 'link_type' => 'ftask']);
        // the list is the whole team: also people who are only assigned to a brand task, not PM / PIC / Designer
        $workerOnly = $c->rollouts()->with('people')->get()->flatMap(fn ($r) => $r->people->pluck('id'))->unique()->first(fn ($id) => ! $c->members->contains('user_id', $id));
        if ($workerOnly) {
            $this->assertTrue($p->instance()->featureTaskPeople()->contains('id', $workerOnly));
            $p->set('f.name', 'Check the build')->set('f.desc', 'Smoke test')->set('f.who', (string) $workerOnly)->set('f.d', '2027-01-08')->call('addFeatureTask')->assertSet('err', null);
        }
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $this->user('leon.ong')->id, 'title' => 'Leon Ong gave you a task: My own reminder']);
        // reassign: the new person is asked, the old person and the giver hear it moved
        $ft->update(['assignee_id' => $mate, 'created_by' => $this->user('tang')->id]);
        $other = $p->instance()->featureTaskPeople()->first(fn ($u) => ! in_array($u->id, [$mate, $this->user('leon.ong')->id, $this->user('tang')->id], true))->id;
        $p->call('reassignFeatureTask', $ft->id, (string) $other);
        $this->assertSame($other, $ft->fresh()->assignee_id);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $other, 'kind' => 'act', 'title' => 'Leon Ong gave you a task: Design the wheel artwork']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'kind' => 'info', 'title' => 'Task moved: Design the wheel artwork']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->user('tang')->id, 'kind' => 'info', 'title' => 'Task moved: Design the wheel artwork']);
        \App\Models\FeatureTask::whereKey($ft->id)->update(['assignee_id' => $mate, 'created_by' => $this->user('tang')->id]);   // (the model in hand is stale)
        // edit (pencil): nothing changed is refused; a change is written to History and the assignee + giver are told
        $p->call('editFeatureTask', $ft->id)->assertSet('f.name', 'Design the wheel artwork')->call('addFeatureTask')->assertSet('err', 'Nothing was changed.')
            ->set('f.name', 'Design the wheel banners')->set('f.d', '2027-02-01')->call('addFeatureTask')->assertSet('err', null)->assertSet('f.eid', null);
        $this->assertSame('Design the wheel banners', $ft->fresh()->name);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'kind' => 'warn', 'title' => 'Leon Ong edited a task: Design the wheel banners']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->user('tang')->id, 'kind' => 'warn', 'title' => 'Leon Ong edited a task: Design the wheel banners']);
        $this->assertDatabaseHas('activity_logs', ['campaign_id' => $c->id, 'action' => 'Feature task edited']);
        \App\Models\FeatureTask::whereKey($ft->id)->update(['name' => 'Design the wheel artwork', 'assignee_id' => $mate, 'created_by' => $mate]);
        \App\Models\FeatureTask::where('id', '!=', $ft->id)->delete();   // keep only the first task for the steps below
        // the review: the reviewer (here the acting manager) accepts a submitted task, or returns it / reopens it with a reason
        $ft->update(['created_by' => $mate]);
        \App\Models\FeatureTask::whereKey($ft->id)->update(['status' => 'In review']);
        $p->call('askFeatureReason', $ft->id, 'return')->assertSet('f.rid', $ft->id)->call('confirmFeatureReason')->assertSet('err', 'Write the reason in 5 to 1000 characters.')
            ->set('f.reason', 'The wheel is too small')->call('confirmFeatureReason')->assertSet('f.rid', null);
        $this->assertSame('Rework', $ft->fresh()->status);
        $this->assertSame(1, $ft->fresh()->rework_count);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'kind' => 'warn', 'title' => 'Leon Ong returned a task for rework: Design the wheel artwork']);
        \App\Models\FeatureTask::whereKey($ft->id)->update(['status' => 'In review']);
        $p->call('acceptFeatureTask', $ft->id);
        $this->assertNotNull($ft->fresh()->done_at);
        $this->assertSame('Done', $ft->fresh()->status);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'kind' => 'good', 'title' => 'Leon Ong accepted your task: Design the wheel artwork']);
        $p->call('askFeatureReason', $ft->id, 'reopen')->set('f.reason', 'The client changed the brief')->call('confirmFeatureReason');
        $this->assertNull($ft->fresh()->done_at);
        $this->assertSame('Rework', $ft->fresh()->status);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'kind' => 'warn', 'title' => 'Leon Ong reopened a task: Design the wheel artwork']);
        $p->call('deleteFeatureTask', $ft->id)->call('closeModal');
        $this->assertDatabaseHas('user_notifications', ['user_id' => $mate, 'title' => 'Leon Ong removed a task: Design the wheel artwork']);
        $this->assertSame(0, \App\Models\FeatureTask::count());

        // requirements: filled in from a pop-up on the same page (owner 2026-12-10), each save is a new version
        $r0 = $c->rollouts()->where('stage', '!=', 'Live')->orderBy('id')->first();
        $p->call('viewRoll', $r0->id)->call('openReq')->assertSet('modal', 'req')->set('f.objective', 'Bring players back every day')->call('saveReq')->assertSet('modal', null);
        $this->assertSame('Bring players back every day', $r0->requirements()->get()->last()->fields['objective']);

        // bulk: put two brand tasks on hold
        $ids = $c->rollouts()->where('stage', 'In progress')->take(2)->pluck('id')->all();
        $p->call('toggleSelecting')->set('sel', $ids)->call('openBulk', 'hold')->set('f.note', 'Waiting for the client')->call('saveBulk');
        $this->assertSame(2, Rollout::whereIn('id', $ids)->where('stage', 'On hold')->count());
        $p->call('openBulk', 'shift');
        $this->assertNull($p->get('modal'));   // nothing selected any more
    }

    public function test_requirements_form_for_staff_and_the_client(): void
    {
        $r = $this->roll('Lucky Spin', 'Neko89');   // Client testing, 2 versions by Minh Anh
        $minh = $this->user('orchid.minhanh');
        // the client opens it as a pop-up over the brand task, not as its own page (2026-12-16)
        $this->actingAs($minh)->get(route('requirements', $r))->assertRedirect(route('client.campaign.roll', [$r->campaign, $r]).'?req=1');
        $this->actingAs($minh)->get(route('client.campaign.roll', [$r->campaign, $r]).'?req=1')->assertOk()->assertSee('Ready for you to test')->assertSee('History (2)')
            ->assertSee('x-on:input="fit()"', false);   // every box grows to show all its text (2026-11-24)
        $f = Livewire::actingAs($minh)->test(RequirementsForm::class, ['rollout' => $r, 'popup' => true])->call('save')->assertSet('err', 'Nothing was changed.')
            ->call('approve');
        $this->assertNotNull($r->fresh()->client_ok_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Client approved']);
        $f->set('f.notes', 'Add the Christmas music')->call('save');
        $this->assertSame(3, $r->requirements()->count());
        $this->assertNull($r->fresh()->client_ok_at);   // a change asks for approval again

        // a PIC of another client cannot open it; the client Dashboard lists only their own brands
        $this->actingAs($this->user('merlion.jasmine'))->get(route('requirements', $r))->assertNotFound();   // not even the form's contents reach the page (2026-11-25)
        $this->actingAs($minh)->get('/portal')->assertOk()->assertSee('Lucky Spin')->assertDontSee('Festive Fortune Race');

        // staff on the campaign can update it too
        $jeff = User::where('name', 'Jeff Yeoh')->firstOrFail();
        Livewire::actingAs($jeff)->test(RequirementsForm::class, ['rollout' => $r])->set('f.languages', 'Vietnamese, English and Chinese')->call('save');
        $this->assertSame(4, $r->requirements()->count());
    }

    public function test_clients_page_shows_campaigns_and_blocks_removing_a_used_brand(): void
    {
        $this->actingAs($this->user('tang'));
        $this->get('/clients')->assertSee('Christmas Event');
        $neko = Brand::where('name', 'Neko89')->firstOrFail();
        Livewire::test(Clients::class)->call('openDomains', $neko->id)->call('openRemoveBrand')->assertSet('modal', 'brand-used')->call('removeBrand');
        $this->assertNotNull(Brand::find($neko->id));
    }

    public function test_a_member_or_someone_given_a_feature_task_can_open_the_campaign(): void
    {
        $c = $this->xmas();
        $gary = $this->user('gary');
        $this->actingAs($gary)->get(route('campaign', $c))->assertNotFound();   // not on it yet

        $c->features()->firstOrFail()->tasks()->create(['name' => 'Check the wheel', 'assignee_id' => $gary->id, 'due_date' => '2027-01-05', 'created_by' => $this->user('tang')->id]);
        $this->actingAs($gary)->get(route('campaign', [$c, 'grid']))->assertOk();   // the link in My Tasks works
        $this->actingAs($gary);
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->assertSee($c->features()->firstOrFail()->name)->assertDontSee('No features yet');   // and the feature they hold a task in is on the grid

        $syndy = $this->user('syndy');
        // the person holding the task submits it from the Tasks pop-up of the campaign: what was delivered + links
        $task = \App\Models\FeatureTask::where('assignee_id', $gary->id)->firstOrFail();
        $this->actingAs($gary);
        // ... and asks for more time from the same pop-up (the reviewer decides)
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('openFeatureTasks', $task->campaign_feature_id)
            ->call('askFeatureReason', $task->id, 'ext')->assertSet('f.rmode', 'ext')->assertSee('Extra days')->call('confirmFeatureReason')->assertSet('err', 'Extra days must be between 1 and 30.')
            ->set('f.days', 5)->set('f.details', 'The client is slow')->call('confirmFeatureReason')->assertSet('f.rid', null);
        $this->assertSame(5, $task->fresh()->ext_days);
        \App\Models\FeatureTask::whereKey($task->id)->update(['ext_days' => null, 'ext_due' => null, 'ext_reason' => null, 'ext_details' => null, 'ext_by' => null]);
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->call('openFeatureTasks', $task->campaign_feature_id)
            ->call('askFeatureReason', $task->id, 'submit')->assertSet('f.rmode', 'submit')->assertSee('What was delivered?')->assertSee('Links (optional)')
            ->call('confirmFeatureReason')->assertSet('err', 'Say what was delivered, in 5 to 1000 characters.')
            ->set('f.reason', 'Wheel checked, notes in the folder')->set('f.links', 'not a link')->call('confirmFeatureReason')->assertSee('must start with http')
            ->set('f.links', 'https://example.com/wheel')->call('confirmFeatureReason')->assertSet('f.rid', null);
        $this->assertSame('In review', $task->fresh()->status);
        $this->assertSame(['https://example.com/wheel'], $task->fresh()->submit_links);

        $this->actingAs($syndy)->get(route('campaign', $c))->assertNotFound();
        $c->members()->create(['user_id' => $syndy->id, 'role' => 'member']);
        $this->actingAs($syndy)->get(route('campaign', $c))->assertOk();   // a Member sees the campaign
    }

    /* 2026-12-15: in a brand box, "Add task" opens only the add form; the pencil on a task opens only that task */
    public function test_the_brand_box_adds_one_task_and_edits_one_task_in_its_own_popup(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid']);
        $who = (string) $p->instance()->featureTaskPeople()->first()->id;
        $p->call('openFeatureTasks', $r->campaign_feature_id, $r->id, 'add')->assertSet('modal', 'ftasks')->assertSee('Add Task')->assertDontSee('Assigned to')
            ->set('f.name', 'Only this one')->set('f.desc', 'Do it')->set('f.who', $who)->set('f.d', '2027-01-05')->call('addFeatureTask')->assertSet('err', null)->assertSet('modal', null);
        $t = \App\Models\FeatureTask::where('name', 'Only this one')->firstOrFail();

        $p->call('openFeatureTasks', $r->campaign_feature_id, $r->id, 'edit', $t->id)->assertSet('modal', 'ftasks')->assertSet('f.eid', $t->id)->assertSee('Edit Task')
            ->assertSet('f.name', 'Only this one')
            ->set('f.name', 'Only this one, renamed')->call('addFeatureTask')->assertSet('err', null)->assertSet('modal', null);
        $this->assertSame('Only this one, renamed', $t->fresh()->name);
    }
}
