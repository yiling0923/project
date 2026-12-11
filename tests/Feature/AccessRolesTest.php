<?php

namespace Tests\Feature;

use App\Livewire\AccessRoles;
use App\Livewire\Employees;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** System › Access Roles (mock js/system.js), 2026-11-22. */
class AccessRolesTest extends TestCase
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

    public function test_only_system_admin_opens_it_by_default(): void
    {
        $this->actingAs($this->user('tang'))->get('/access-roles')->assertOk()
            ->assertSee('Pages')->assertSee('Actions')->assertSee('Team lead');
        $this->get('/access-roles?tab=actions')->assertSee('Switch accounts on / off and reset passwords');   // role renamed (2026-11-24)
        $this->actingAs($this->user('leon.ong'))->get('/access-roles')->assertForbidden();
        $this->actingAs($this->user('gary'))->get('/access-roles')->assertForbidden();
    }

    public function test_actions_table_shows_the_locked_client_right(): void
    {
        $this->actingAs($this->user('tang'))->get('/access-roles?tab=actions')->assertOk()
            ->assertSee('See own brands, test and update requirements')
            ->assertSee('Built in for client accounts. To stop one client, set it Inactive on the Clients page')
            ->assertSee('Not for client accounts');

        // locked: the Client role cannot be changed from this page, and nothing is written to the Audit log
        $logs = \App\Models\AuditLog::count();
        Livewire::test(AccessRoles::class)->call('setLevel', 'client', 'portal', '0')->call('togglePage', 'client', 'portal', false)->assertNotDispatched('toast');
        $this->assertTrue(\App\Models\Role::where('key', 'client')->firstOrFail()->permissions()->where('key', 'portal')->exists());
        $this->assertSame($logs, \App\Models\AuditLog::count());
    }

    public function test_default_levels_follow_the_mock(): void
    {
        $this->assertSame(1, Access::level('sysadmin', 'delclients'));
        $this->assertSame(1, Access::level('ceo', 'accounts'));
        $this->assertSame('dept', Access::level('head', 'emp'));
        $this->assertSame(0, Access::level('head', 'accounts'));
        $this->assertSame('own', Access::level('staff', 'time'));   // time / see default to "own"
        $this->assertSame(1, Access::level('partner', 'open'));
        $this->assertSame(0, Access::level('staff', 'open'));
    }

    public function test_page_switch_applies_straight_away_and_is_audited(): void
    {
        $this->actingAs($this->user('gary'))->get('/later/time')->assertOk();

        $this->actingAs($this->user('tang'));
        $c = Livewire::test(AccessRoles::class)->call('togglePage', 'staff', 'time', false)->assertDispatched('toast');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Page access changed', 'item' => 'Staff', 'detail' => 'Time report: on → off']);
        $c->call('togglePage', 'sysadmin', 'time', false)->call('togglePage', 'staff', 'overview', false);   // fixed: ignored

        $this->actingAs($this->user('gary'))->get('/later/time')->assertForbidden();
        $this->get('/overview')->assertOk();   // home page always on

        $this->actingAs($this->user('tang'));
        Livewire::test(AccessRoles::class)->call('askReset', 'pages')->assertSet('modal', 'reset-pages')->call('resetPages');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Page access reset']);
        $this->actingAs($this->user('gary'))->get('/later/time')->assertOk();
    }

    public function test_action_levels_change_what_employees_allows(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('gan.siong.yi'));
        $this->assertTrue(Livewire::test(Employees::class)->instance()->canEdit($gary));   // Head of Dept: own department

        $this->actingAs($this->user('tang'));
        $c = Livewire::test(AccessRoles::class)->call('setLevel', 'head', 'emp', '0')->assertDispatched('toast');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Action permission changed', 'item' => 'Team lead', 'detail' => 'Add and edit employees: Own department → Off']);
        $c->call('setLevel', 'head', 'accounts', '1');
        $c->call('setLevel', 'head', 'accounts', 'dept');   // not a level of an on/off action: ignored
        $this->assertSame(1, Access::level('head', 'accounts'));

        $this->actingAs($this->user('gan.siong.yi'));
        $e = Livewire::test(Employees::class)->instance();
        $this->assertFalse($e->canEdit($gary));
        $this->assertTrue($e->canAccounts);
        $this->get(route('employees.edit', $gary))->assertForbidden();

        $this->actingAs($this->user('tang'));
        Livewire::test(AccessRoles::class)->call('askReset', 'actions')->call('resetActions');
        $this->assertSame('dept', Access::level('head', 'emp'));
        $this->assertSame(0, Access::level('head', 'accounts'));
    }

    public function test_people_who_cannot_open_the_page_cannot_change_anything(): void
    {
        $this->actingAs($this->user('leon.ong'));
        Livewire::test(AccessRoles::class)->call('setLevel', 'staff', 'open', '1')->call('togglePage', 'staff', 'audit', true);
        $this->assertSame(0, Access::level('staff', 'open'));
        $this->assertFalse($this->user('gary')->canOpen('audit'));
    }

    public function test_phone_cards(): void
    {
        $this->actingAs($this->user('tang'));
        $pages = substr_count(Livewire::test(AccessRoles::class)->html(), '<td class="mc"');
        $acts = substr_count(Livewire::test(AccessRoles::class)->set('tab', 'actions')->html(), '<td class="mc"');
        $this->assertSame(count(collect(config('pms.nav'))->flatMap(fn ($g) => $g[1])), $pages);
        $this->assertSame(count(config('pms.perms')) + count(config('pms.client_perms')), $acts);
    }

    public function test_changed_cells_search_and_only_changes(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(AccessRoles::class)->set('tab', 'actions');
        $this->assertFalse($c->instance()->actionChanged('head', 'emp'));
        $c->call('setLevel', 'head', 'emp', '0');
        $this->assertTrue($c->instance()->actionChanged('head', 'emp'));
        $c->set('changed', true)->assertSee('Add and edit employees')->assertDontSee('Import employees (CSV)');
        $c->set('changed', false)->set('q', 'import')->assertSee('Import employees (CSV)')->assertDontSee('Add and edit employees');
        $c->call('focusRole', 'staff')->assertSet('focus', 'staff')->call('focusRole', 'staff')->assertSet('focus', null);
        $c->set('tab', 'pages')->call('togglePage', 'staff', 'clients', true);
        $this->assertTrue($c->instance()->pageChanged('staff', 'clients'));
    }
}
