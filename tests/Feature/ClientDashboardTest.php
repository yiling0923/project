<?php

namespace Tests\Feature;

use App\Livewire\ClientDashboard;
use App\Models\Campaign;
use App\Models\Rollout;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Client Dashboard on /portal (Meridian mockup dashClient, 2026-11-23; docs/ui-standards.md #20). */
class ClientDashboardTest extends TestCase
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

    /** [box key => brand task titles] */
    private function boxes(): array
    {
        return collect(Livewire::test(ClientDashboard::class)->instance()->boxes)->mapWithKeys(fn ($b) => [$b[0] => $b[4]->pluck('title')->all()])->all();
    }

    public function test_the_four_boxes_hold_only_this_clients_brand_tasks(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));   // Orchid Lane Holdings: Neko89, B789, H5 (VN)
        $b = $this->boxes();

        $this->assertCount(5, $b['input']);   // no requirements yet (On hold and Live never ask)
        $this->assertContains('Attendance Map Island', $b['input']);
        $this->assertSame(['Lucky Spin'], $b['test']);
        $this->assertSame(['Unbox Christmas Mystery Gift'], $b['soon']);
        $this->assertSame(['Attendance Map (Old)'], $b['live']);
        $this->assertNotContains('H5 Chest Open (CS:GO)', array_merge(...array_values($b)));   // On hold: in no box

        $this->get('/portal')->assertOk()->assertSee('Hello <b>Minh Anh</b>', false)->assertSee('Needs your input')
            ->assertSee('https://neko89.example/events/attendance')                       // Live → Open the live site
            ->assertDontSee('Festive Fortune Race')->assertDontSee("SANTA'S GIFT GIVEAWAY", false)   // other clients' brands
            ->assertDontSee('Christmas Event');                                            // one campaign only: no campaign name on the rows
    }

    public function test_approved_test_shows_approved_and_only_safe_links_open(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $spin = Rollout::where('title', 'Lucky Spin')->where('stage', 'Client testing')->firstOrFail();
        $spin->update(['client_ok_at' => now(), 'client_ok_by' => auth()->id()]);
        Rollout::where('title', 'Attendance Map (Old)')->where('stage', 'Live')->update(['live_url' => 'javascript:alert(1)']);

        $this->get('/portal')->assertOk()->assertSee('Approved')->assertDontSee('javascript:alert(1)');
    }

    public function test_archived_campaigns_are_hidden_and_two_campaigns_name_each_row(): void
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $xmas = Campaign::where('name', 'Christmas Event')->firstOrFail();

        $copy = $xmas->replicate();
        $copy->name = 'New Year Event';
        $copy->save();
        $r = Rollout::where('campaign_id', $xmas->id)->where('title', 'Lucky Spin')->where('stage', 'Client testing')->firstOrFail()->replicate();
        $r->campaign_id = $copy->id;
        $r->campaign_feature_id = $copy->features()->create(['name' => 'Lucky Spin'])->id;
        $r->title = 'New Year Spin';
        $r->save();
        $this->get('/portal')->assertOk()->assertSeeText('Christmas Event · B789 (VN)')->assertSeeText('New Year Event · Neko89 (VN)');

        $xmas->update(['is_archived' => true]);
        $this->assertSame(['New Year Spin'], array_values(array_unique(array_merge(...array_values($this->boxes())))));   // in "input" and "test": no requirements yet
    }

    public function test_staff_cannot_open_it_and_clients_only_see_the_client_menu(): void
    {
        $this->actingAs($this->user('tang'))->get('/portal')->assertForbidden();
        $this->actingAs($this->user('orchid.minhanh'))->get('/portal')->assertOk()->assertSee('Dashboard')
            ->assertSee('href="'.route('client.work').'"', false)->assertSee('Campaigns')->assertDontSee('Projects &amp; Campaigns', false)
            ->assertDontSee('Requirements forms')->assertDontSee('My tasks')->assertDontSee('Time report');
    }
}
