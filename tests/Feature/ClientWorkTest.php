<?php

namespace Tests\Feature;

use App\Livewire\ClientWork;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Rollout;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Client › Projects & Campaigns on /portal/work (2026-11-23; docs/ui-standards.md #20). */
class ClientWorkTest extends TestCase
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

    /** Orchid Lane Holdings' brand tasks in the Christmas Event (Neko89, B789, H5) */
    private function orchidRolls()
    {
        $ids = Brand::whereHas('client', fn ($c) => $c->where('name', 'Orchid Lane Holdings'))->pluck('id');

        return Rollout::whereIn('brand_id', $ids);
    }

    public function test_the_row_counts_only_the_clients_own_brand_tasks(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $row = Livewire::test(ClientWork::class)->instance()->rows->firstOrFail();

        $this->assertSame('Christmas Event', $row['name']);
        $this->assertSame(['Orchid Lane Holdings'], $row['clients']);
        $this->assertSame([1, 8], [$row['live'], $row['act']]);   // 9 brand tasks, 1 On hold not counted (Meridian "1/8 live")
        $this->assertSame('B789 (VN) · Attendance Map', $row['next']->brand->label().' · '.$row['next']->feature->name);
        $this->assertSame([['1 waiting for client testing', 'c-amber'], ['5 need requirements', 'c-violet']], $row['att']);
        $this->assertSame('Minh Anh', $row['upd'][1]->name);   // last requirements version

        $this->get('/portal/work')->assertOk()->assertSee('Campaigns')->assertDontSee('Projects &amp; Campaigns', false)
            ->assertSee('1/8 live')->assertSee('1 Dec, 10:00')->assertSee('B789 (VN) · Attendance Map')
            ->assertSee('data-tip="Tee Chien Yap · Project Manager"', false)->assertDontSee('Tee Chien Yap +2')->assertSee('5 need requirements')
            ->assertDontSee('Festive Fortune Race')->assertDontSee('New</button>', false)->assertDontSee('type="checkbox"', false);
    }

    public function test_managed_by_popup_lists_the_team_only_for_own_campaigns(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $xmas = Campaign::where('name', 'Christmas Event')->firstOrFail();
        Livewire::test(ClientWork::class)->call('openTeam', $xmas->id)->assertSet('teamId', $xmas->id)
            ->assertSee('Managed by')->assertSee('Angie')->assertSee('Designer')
            ->call('closeTeam')->assertSet('teamId', null)
            ->call('openTeam', 999999)->assertSet('teamId', null);   // not in this client's list: nothing opens
    }

    public function test_tabs_follow_meridian(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $c = Livewire::test(ClientWork::class);
        $this->assertCount(1, $c->instance()->list);                                  // Active
        $this->assertCount(0, $c->call('setTab', 'soon')->instance()->list);          // nothing goes live in the next 7 days
        $this->assertCount(1, $c->call('setTab', 'attention')->instance()->list);
        $this->assertCount(0, $c->call('setTab', 'done')->instance()->list);

        // a go-live in 2 days → "Going live this week"
        $this->orchidRolls()->where('title', 'Attendance Map Island')->update(['publish_at' => now()->addDays(2)]);
        $this->assertCount(1, Livewire::test(ClientWork::class)->call('setTab', 'soon')->instance()->list);

        // every brand task live (On hold does not count) → Done, "Complete", no attention chips
        $this->orchidRolls()->where('stage', '!=', 'On hold')->update(['stage' => 'Live']);
        $done = Livewire::test(ClientWork::class)->call('setTab', 'done');
        $this->assertCount(1, $done->instance()->list);
        $done->assertSee('Complete')->assertDontSee('On track');
    }

    public function test_search_and_managed_by_filter(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $angie = User::where('name', 'Angie')->firstOrFail();
        $c = Livewire::test(ClientWork::class);
        $this->assertCount(0, $c->set('q', 'easter')->instance()->list);
        $this->assertCount(1, $c->set('q', 'orchid')->instance()->list);     // by client name
        $this->assertCount(1, $c->set('q', '')->set('fLead', (string) $angie->id)->instance()->list);
        $this->assertCount(0, $c->set('fLead', (string) $this->user('tang')->id)->instance()->list);
    }

    public function test_another_client_sees_its_own_numbers_and_archived_campaigns_are_hidden(): void
    {
        $this->actingAs($this->user('merlion.jasmine'));   // Merlion Reach: EU9 (SG), 77W (SG)
        $row = Livewire::test(ClientWork::class)->instance()->rows->firstOrFail();
        $this->assertSame([0, 2], [$row['live'], $row['act']]);
        $this->assertSame([['2 need requirements', 'c-violet']], $row['att']);

        Campaign::where('name', 'Christmas Event')->update(['is_archived' => true]);
        $this->assertCount(0, Livewire::test(ClientWork::class)->instance()->rows);
        $this->get('/portal/work')->assertOk()->assertSee('No campaigns in this list yet.');
    }

    public function test_only_client_accounts_open_it(): void
    {
        $this->actingAs($this->user('tang'))->get('/portal/work')->assertForbidden();
        $this->actingAs($this->user('orchid.minhanh'))->get('/work')->assertForbidden();   // the staff list stays staff only
        $this->actingAs($this->user('orchid.minhanh'))->get('/portal/work')->assertOk();
    }
}
