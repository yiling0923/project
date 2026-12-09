<?php

namespace Tests\Feature;

use App\Livewire\Clients;
use App\Models\Brand;
use App\Models\BrandDomain;
use App\Models\CampaignBrand;
use App\Models\Client;
use App\Models\Rollout;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Work › Clients (mock js/clients.js), 2026-11-22. PICs sign in with a password, not the mock's PIN. */
class ClientsTest extends TestCase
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

    private function client(string $code): Client
    {
        return Client::where('code', $code)->firstOrFail();
    }

    public function test_who_sees_the_page_and_who_manages(): void
    {
        $this->actingAs($this->user('tang'))->get('/clients')->assertOk()
            ->assertSee('Orchid Lane Holdings')->assertSee('EU9 (VN)')->assertSee('orchid.minhanh')->assertSee('Add client')->assertSee('Add PIC')
            ->assertSee('Locked · 3 wrong passwords')->assertSee('Waiting for first sign-in');
        // Product Team manages but cannot delete; staff do not have the page
        $this->actingAs($this->user('joe.ho'))->get('/clients')->assertOk()->assertSee('Add PIC');
        $this->actingAs($this->user('gary'))->get('/clients')->assertForbidden();
        $this->actingAs($this->user('orchid.minhanh'))->get('/clients')->assertForbidden();
        $this->actingAs($this->user('tang'))->get('/overview')->assertSee(route('clients'), false);
    }

    public function test_search(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Clients::class)->set('q', 'jasmine');
        $this->assertSame(['C3'], $c->instance()->list->pluck('code')->all());
        $c->set('q', 'dj8');
        $this->assertSame(['C4'], $c->instance()->list->pluck('code')->all());
    }

    public function test_add_and_edit_client(): void
    {
        $this->actingAs($this->user('tang'));
        $angie = User::where('name', 'Angie')->firstOrFail();
        Livewire::test(Clients::class)->call('newClient')->assertSet('modal', 'client')
            ->set('f.name', ' Orchid lane holdings ')->call('saveClient')->assertSet('err', 'A client with this name already exists.')
            ->set('f.name', 'Lotus  Play')->set('f.am', (string) $angie->id)->call('saveClient')->assertSet('modal', null);
        $c = Client::where('name', 'Lotus Play')->firstOrFail();
        $this->assertSame('C5', $c->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Client added', 'item' => 'Lotus Play', 'detail' => 'Account manager: Angie']);

        $e = Livewire::test(Clients::class)->call('openClient', $c->id)->call('saveClient')->assertSet('err', 'Nothing was changed.');
        $e->set('f.note', 'New note')->call('saveClient')->assertSet('modal', null);
        $this->assertSame('New note', $c->fresh()->note);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Client edited', 'detail' => 'note: – → New note']);
    }

    public function test_inactive_client_people_cannot_sign_in(): void
    {
        $this->actingAs($this->user('tang'));
        Livewire::test(Clients::class)->call('openClient', $this->client('C1')->id)->set('f.status', 'Inactive')->call('saveClient');
        $this->assertSame('Inactive', $this->client('C1')->status);
        auth()->logout();

        $this->post(route('login.store'), ['username' => 'orchid.minhanh', 'password' => 'demo1234', 'portal' => 'client'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseHas('login_histories', ['username' => 'orchid.minhanh', 'note' => 'Client company is inactive']);
        // already signed in: thrown out on the next page
        $this->actingAs($this->user('orchid.minhanh'))->get('/portal')->assertRedirect(route('login'));
    }

    public function test_delete_client_only_when_inactive_with_name_and_reason(): void
    {
        $this->actingAs($this->user('tang'));
        $c = $this->client('C4');
        $pics = $c->contacts()->pluck('user_id');
        Livewire::test(Clients::class)->call('openDeleteClient', $c->id)->assertSet('modal', null);   // still Active
        $c->update(['status' => 'Inactive']);
        $t = Livewire::test(Clients::class)->call('openDeleteClient', $c->id)->assertSet('modal', 'del-client')
            ->set('f.confirm', 'Straits Play Sdn Bhd')->set('f.reason', 'Contract ended')->call('deleteClient')
            ->assertSet('err', 'EU9 (MY), DJ8 (MY) are still used in a campaign. Remove them from the campaign first.');
        // take its brands out of the demo campaign, then it can go
        $ids = Brand::where('client_id', $c->id)->pluck('id');
        Rollout::whereIn('brand_id', $ids)->delete();
        CampaignBrand::whereIn('brand_id', $ids)->delete();
        $t->set('f.confirm', 'straits play')->set('f.reason', 'Contract ended')->call('deleteClient')->assertSet('err', 'The name does not match. Type it exactly as shown.')
            ->set('f.confirm', 'Straits Play Sdn Bhd')->set('f.reason', '')->call('deleteClient')->assertSet('err', 'Fill in "Reason".')
            ->set('f.reason', 'Contract ended')->call('deleteClient')->assertSet('modal', null);
        $this->assertNull(Client::find($c->id));
        $this->assertSame(0, Brand::where('client_id', $c->id)->count());
        $this->assertSame(0, User::whereIn('id', $pics)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Client deleted', 'item' => 'Straits Play Sdn Bhd', 'detail' => '2 brands, 1 PICs · Contract ended']);

        // Product Team cannot delete
        $this->client('C3')->update(['status' => 'Inactive']);
        $this->actingAs($this->user('joe.ho'));
        Livewire::test(Clients::class)->call('openDeleteClient', $this->client('C3')->id)->assertSet('modal', null);
    }

    public function test_brands_and_domains(): void
    {
        $this->actingAs($this->user('tang'));
        $c1 = $this->client('C1');
        $t = Livewire::test(Clients::class)->call('openBrand', $c1->id)
            ->set('f.brand', 'eu9')->set('f.region', 'VN')->call('saveBrand')->assertSet('err', 'eu9 (VN) already belongs to Silver Junk Entertainment.')
            ->set('f.brand', 'Lucky8')->set('f.site', 'https://Lucky8.vn/home')->call('saveBrand')->assertSet('modal', null);
        $b = Brand::where('name', 'Lucky8')->firstOrFail();
        $this->assertSame('lucky8.vn', $b->site);
        $this->assertTrue($b->domains()->first()->is_primary);

        // manage domains: invalid, taken by another brand, twice, then a good save
        $t->call('openDomains', $b->id)->assertSet('modal', 'domains')->call('addDomain')
            ->set('rows.1.d', 'not a domain')->call('saveDomains')->assertSet('err', '"not a domain" isn\'t a valid domain.')
            ->set('rows.1.d', 'LUCKY8.vn')->call('saveDomains')->assertSet('err', 'The same domain is listed twice.')
            ->set('rows.1.d', 'staging.lucky8.vn')->set('rows.1.type', 'Staging')->set('rows.1.ssl', today()->addDays(10)->toDateString())
            ->set('primary', 1)->call('saveDomains')->assertSet('modal', null);
        $b->refresh()->load('domains');
        $this->assertSame(['lucky8.vn', 'staging.lucky8.vn'], $b->domains->pluck('domain')->all());
        $this->assertSame([true, false], $b->domains->pluck('is_primary')->all());   // a Staging domain cannot be primary
        $this->assertTrue($b->expiresSoon());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Domains updated', 'item' => 'Lucky8 (VN)', 'detail' => 'lucky8.vn → lucky8.vn, staging.lucky8.vn']);

        $other = Brand::where('name', 'H5')->firstOrFail();
        $t->call('openDomains', $other->id)->call('addDomain')->set('rows.0.d', 'lucky8.vn')->call('saveDomains')->assertSet('err', 'lucky8.vn already belongs to Lucky8 (VN).');

        // edit brand, then remove it (delete right)
        $t->call('openDomains', $b->id)->call('editBrandFromDomains')->assertSet('modal', 'brand')->set('f.region', 'SG')->call('saveBrand')->assertSet('modal', null);
        $this->assertSame('SG', $b->fresh()->region);
        $t->call('openDomains', $b->id)->call('openRemoveBrand')->assertSet('modal', 'rm-brand')->call('removeBrand');
        $this->assertNull(Brand::find($b->id));
        $this->assertSame(0, BrandDomain::where('brand_id', $b->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Brand removed', 'item' => 'Lucky8 (SG)']);
    }

    public function test_add_pic_gets_a_temporary_password(): void
    {
        $this->actingAs($this->user('tang'));
        $c1 = $this->client('C1');
        $t = Livewire::test(Clients::class)->call('openPic', $c1->id)
            ->set('f.name', 'Thu Ha')->set('f.username', 'Orchid MinhAnh')->call('savePic')->assertSet('err', 'Use 3 to 31 lowercase letters, numbers, dots or dashes for the username.')
            ->set('f.username', 'orchid.minhanh')->call('savePic')->assertSet('err', 'That username is already taken.')
            ->set('f.username', 'orchid.thuha')->set('f.title', 'Designer')->call('savePic')->assertSet('modal', 'temps');
        $u = $this->user('orchid.thuha');
        [$name, $username, $pw] = $t->get('temps')[0];
        $this->assertSame(['Thu Ha', 'orchid.thuha'], [$name, $username]);
        $this->assertTrue(Hash::check($pw, $u->password));
        $this->assertTrue($u->must_change_password);
        $this->assertSame('client', $u->role->key);
        $this->assertSame($c1->id, $u->clientContact->client_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'PIC added', 'item' => 'Thu Ha · Orchid Lane Holdings', 'detail' => 'username orchid.thuha']);
        $t->call('closeModal')->assertSet('temps', []);

        // edit: email checks
        $t->call('openPic', $c1->id, $u->id)->set('f.email', 'nope')->call('savePic')->assertSet('err', 'Enter a valid email, or leave it empty.')
            ->set('f.email', 'gary@ln.test')->call('savePic')->assertSet('err', 'This email is already used by someone else.')
            ->set('f.email', 'thuha@orchid.test')->call('savePic')->assertSet('modal', null);
        $this->assertSame('thuha@orchid.test', $u->fresh()->email);
    }

    public function test_reset_unlock_and_remove_pic(): void
    {
        $this->actingAs($this->user('tang'));
        $darren = $this->user('merlion.darren');   // locked in the demo data
        $t = Livewire::test(Clients::class)->call('unlock', $darren->id);
        $this->assertNull($darren->fresh()->locked_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Unlocked', 'item' => 'Darren Teo · Merlion Reach Pte Ltd']);

        $t->call('openReset', $darren->id)->assertSet('modal', 'reset')->call('resetPassword')->assertSet('modal', 'temps');
        $this->assertTrue(Hash::check($t->get('temps')[0][2], $darren->fresh()->password));
        $this->assertTrue($darren->fresh()->must_change_password);

        // remove: only when switched off
        $t->call('closeModal')->call('openRemovePic', $darren->id)->assertSet('modal', null);
        DB::table('users')->where('id', $darren->id)->update(['is_active' => false]);
        $t->call('openRemovePic', $darren->id)->assertSet('modal', 'rm-pic')->call('removePic');
        $this->assertNull(User::find($darren->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'PIC removed', 'detail' => 'username merlion.darren']);
    }

    public function test_bulk_switch_off_on_and_reset(): void
    {
        $this->actingAs($this->user('tang'));
        $a = $this->user('orchid.minhanh');
        $b = $this->user('sje.linh');
        $t = Livewire::test(Clients::class)->set('sel', [(string) $a->id, (string) $b->id])->assertSee('2 selected')
            ->call('bulk', 'off')->assertSet('modal', 'bulk-off')->assertSee('Switch off 2 PICs?')->call('runBulk', 'off')->assertSet('sel', []);
        $this->assertFalse($a->fresh()->is_active);
        $this->assertFalse($b->fresh()->is_active);
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'Sign-in switched off')->where('detail', '(bulk)')->count());

        $t->set('sel', [(string) $a->id, (string) $b->id])->call('bulk', 'on');
        $this->assertTrue($a->fresh()->is_active);

        $t->set('sel', [(string) $a->id, (string) $b->id])->call('bulk', 'reset')->assertSet('modal', 'bulk-reset')->call('runBulk', 'reset')->assertSet('modal', 'temps');
        $this->assertCount(2, $t->get('temps'));
        $this->assertTrue($a->fresh()->must_change_password);

        // select all PICs of one client
        $t->call('closeModal')->call('selectMany', true, $this->client('C3')->id);
        $this->assertCount(2, $t->get('sel'));

        // Head of Dept manages too; staff cannot do bulk actions (no page) — and nobody without the right can
        $this->actingAs($this->user('gary'));
        Livewire::test(Clients::class)->set('sel', [(string) $a->id])->call('bulk', 'off')->assertSet('modal', null);
        $this->assertTrue($a->fresh()->is_active);
    }
}
