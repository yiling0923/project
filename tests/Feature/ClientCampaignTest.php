<?php

namespace Tests\Feature;

use App\Livewire\ClientCampaign;
use App\Models\Campaign;
use App\Models\Rollout;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Client › one campaign on /portal/campaigns/{id} (2026-11-23; docs/ui-standards.md #22). */
class ClientCampaignTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $xmas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        $this->xmas = Campaign::where('name', 'Christmas Event')->firstOrFail();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_overview_and_grid_show_only_own_brands_and_nothing_internal(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $this->get(route('client.campaign', $this->xmas))->assertOk()
            ->assertSee('Campaign stages')->assertSee('Project team')->assertSee('Tee Chien Yap')->assertSee('1 of 8')
            ->assertDontSee('Activity')->assertDontSee('Prerequisites')->assertDontSee('People &amp; roles', false);

        $this->get(route('client.campaign', [$this->xmas, 'grid']))->assertOk()
            ->assertSee('Neko89 (VN)')->assertSee('B789 (VN)')->assertSee('H5 (VN)')
            ->assertDontSee('EU9 (VN)')->assertDontSee('77W (SG)')->assertDontSee('Add feature')->assertDontSee('Select</button>', false);
    }

    public function test_the_header_has_the_staff_layout_but_no_internal_figures(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $this->get(route('client.campaign', $this->xmas))->assertOk()
            ->assertSee('phero-row', false)->assertSee('Brand tasks live')->assertSee('Time left')->assertSee('Going live soon')
            ->assertDontSee('Opened by')->assertDontSee('Overdue')->assertDontSee($this->xmas->code())->assertDontSee('Manage</button>', false);
    }

    public function test_drawer_opens_only_own_brand_tasks_and_has_no_change_buttons(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $spin = Rollout::where('title', 'Lucky Spin')->where('stage', 'Client testing')->firstOrFail();   // Neko89
        $other = Rollout::where('title', 'Festive Fortune Race')->firstOrFail();                          // Merlion's 77W

        $c = Livewire::test(ClientCampaign::class, ['campaign' => $this->xmas])->call('viewRoll', $spin->id)->assertSet('rid', $spin->id)
            ->assertSee('Ready for you to test.')->assertSee('Test and approve')->assertSee('Update requirements')->assertSee('Version 2')
            ->assertDontSee('Jeff Yeoh')->assertDontSee('Put on hold')->assertDontSee('Move back')->assertDontSee('Edit details');
        $c->call('viewRoll', $other->id)->assertSet('rid', null);

        // /portal/campaigns/{uuid}/grid/{brand task uuid} from the Dashboard
        $this->get(route('client.campaign.roll', [$this->xmas, $spin]))->assertOk()->assertSee('Test and approve');
    }

    public function test_filters_and_list_view(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $c = Livewire::test(ClientCampaign::class, ['campaign' => $this->xmas])->call('setTab', 'grid')->call('setMode', 'list')->call('setFilter', 'stage', 'Live');
        $this->assertSame(['Attendance Map (Old)'], $c->instance()->matches()->pluck('title')->all());
        $this->assertCount(4, $c->call('clearFilters')->set('q', 'lucky')->instance()->matches());   // 2× Lucky Spin, Lucky Christmas Stocking, "… to Lucky Open your Fortune"
        $this->assertCount(2, $c->set('q', '')->call('setFilter', 'feature', (string) $this->xmas->features()->where('name', 'Lucky Spin')->value('id'))->instance()->matches());
    }

    /** Phones (ui-standards #23): one card per feature, one tile per brand — on the client page and on the staff page. */
    public function test_phone_tiles_on_both_campaign_pages(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $html = $this->get(route('client.campaign', [$this->xmas, 'grid']))->assertOk()->getContent();
        $this->assertSame(5, substr_count($html, 'class="card cg-mf"'));   // Orchid's 5 features
        $this->assertSame(15, substr_count($html, 'class="cell-b"'));      // × 3 brands
        $this->assertStringNotContainsString('cell add', $html);

        $this->actingAs($this->user('leon.ong'));                             // staff page (GM; System Admin does no project work): every feature × every brand, + to add
        $html = $this->get(route('campaign', [$this->xmas, 'grid']))->assertOk()->getContent();
        $this->assertSame(7, substr_count($html, 'class="card cg-mf"'));
        $this->assertSame(7 * 9, substr_count($html, 'class="cell-b"'));
        $this->assertSame(7 * 9 - 20, substr_count(strstr($html, 'class="cg-m"'), 'class="cell add"'));   // phone block: 20 brand tasks, the rest can be added
    }

    public function test_who_can_open_it(): void
    {
        $this->actingAs($this->user('tang'))->get(route('client.campaign', $this->xmas))->assertForbidden();   // staff: client area
        $this->actingAs($this->user('orchid.minhanh'))->get(route('client.campaign', 999999))->assertNotFound();

        $this->xmas->update(['is_archived' => true]);
        $this->get(route('client.campaign', $this->xmas))->assertNotFound();
    }

    public function test_client_without_brands_in_it_gets_not_found(): void
    {
        $other = Campaign::create(['name' => 'Staff only campaign', 'start_date' => today(), 'end_date' => today()->addMonth(), 'status' => 'active', 'priority' => 'normal', 'opened_on' => today()]);
        $this->actingAs($this->user('orchid.minhanh'))->get(route('client.campaign', $other))->assertNotFound();
    }

    public function test_list_rows_and_dashboard_link_to_it(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $this->get('/portal/work')->assertSee(route('client.campaign', $this->xmas), false);
        $this->get('/portal')->assertSee('/portal/campaigns/', false)->assertSee('/grid/', false)->assertSee(route('client.work', ['tab' => 'attention']), false);   // the cards open the Campaigns list
    }

    public function test_the_client_is_told_when_a_brand_task_is_ready_to_test_and_has_a_bell(): void
    {
        $minh = $this->user('orchid.minhanh');
        $r = Rollout::with('campaign', 'brand', 'people')->where('stage', 'In progress')
            ->get()->first(fn ($x) => $x->brand?->client_id === $minh->clientContact->client_id && $x->people->isNotEmpty());
        $this->assertNotNull($r);
        $joe = $this->user('joe.ho');
        $this->assertTrue((new \App\Support\RolloutRules($joe))->setStage($r->campaign, $r, 'Client testing'));
        $this->assertDatabaseHas('user_notifications', ['user_id' => $minh->id, 'kind' => 'act', 'link_type' => 'roll', 'link_id' => $r->id, 'title' => 'Ready for you to test: '.$r->title]);
        // the message opens that brand task in the portal, not the staff page
        $this->assertSame(route('client.campaign.roll', [$r->campaign, $r]), \App\Support\Waiting::url('roll', $r->id, $minh));
        // the client portal has the bell now, with only the messages (no "Waiting for you" list)
        $this->actingAs($minh)->get(route('portal'))->assertOk()->assertSee('id="np"', false)->assertSee('Notifications');
        \Livewire\Livewire::test(\App\Livewire\Bell::class)->call('refreshList')->assertSee('Ready for you to test: '.$r->title)->assertDontSee('Waiting for you');
        $this->actingAs($minh)->postJson(route('sync'), ['v' => '', 'n' => 0])->assertOk()->assertJsonStructure(['bell', 'pops', 'fresh']);
    }
}
