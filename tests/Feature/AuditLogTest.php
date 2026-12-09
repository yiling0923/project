<?php

namespace Tests\Feature;

use App\Livewire\AuditLogPage;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** System › Audit log (mock js/system.js), 2026-11-22. */
class AuditLogTest extends TestCase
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

    public function test_only_system_admin_c_level_and_gm_open_it(): void
    {
        foreach (['tang', 'ahfa', 'leon.ong'] as $u) {
            $this->actingAs($this->user($u))->get('/audit-log')->assertOk()->assertSee('Audit log');
        }
        $this->actingAs($this->user('gan.siong.yi'))->get('/audit-log')->assertForbidden();
        $this->actingAs($this->user('gary'))->get('/audit-log')->assertForbidden();
        $this->actingAs($this->user('tang'))->get('/overview')->assertSee(route('audit-log'), false);   // sidebar opens the real page
    }

    public function test_item_types_follow_the_mock_rules(): void
    {
        $this->assertSame('Sign-in', AuditLogPage::type('Sign-in'));
        $this->assertSame('Employee', AuditLogPage::type('Account switched off'));
        $this->assertSame('Employee', AuditLogPage::type('Employee updated'));
        $this->assertSame('System', AuditLogPage::type('Settings changed'));
        $this->assertSame('Export', AuditLogPage::type('Export audit log'));
        $this->assertSame('Other', AuditLogPage::type('Password changed'));
    }

    public function test_changes_and_sign_ins_are_listed_and_can_be_filtered(): void
    {
        $tang = $this->user('tang');
        $this->actingAs($tang);
        AuditLog::record('Employee updated', 'Gary · LN-0042', 'Work email: gary@ln.test → gary.new@ln.test');
        AuditLog::record('Password change', 'Gary · gary', 'Current password was wrong', 'Failed');
        auth()->logout();
        $this->post(route('login.store'), ['username' => 'nobody.here', 'password' => 'Wrong_1']);   // failed sign-in, no account
        $this->actingAs($tang);

        $c = Livewire::test(AuditLogPage::class)->assertSee('Employee updated')->assertSee('Sign-in')->assertSee('Visitor');
        $c->set('fRes', 'Failed');
        $this->assertTrue($c->instance()->list->every(fn ($e) => $e['result'] === 'Failed'));
        $this->assertTrue($c->instance()->list->contains(fn ($e) => $e['action'] === 'Sign-in' && $e['item'] === 'nobody.here'));
        $c->call('clearFilters')->set('fType', 'Employee');
        $this->assertSame(['Employee updated'], $c->instance()->list->pluck('action')->unique()->values()->all());
        $c->call('clearFilters')->set('q', 'gary.new');
        $this->assertCount(1, $c->instance()->list);
    }

    public function test_detail_shows_old_and_new_values_and_links_to_the_employee(): void
    {
        $this->actingAs($this->user('tang'));
        AuditLog::record('Employee updated', 'Gary · LN-0042', 'Work email: gary@ln.test → gary.new@ln.test; Position: Junior → Backend');
        $key = 'a'.AuditLog::latest('id')->value('id');

        Livewire::test(AuditLogPage::class)->call('view', $key)
            ->assertSee('What changed')->assertSeeHtml('<s>gary@ln.test</s>')->assertSeeHtml('<b>gary.new@ln.test</b>')
            ->assertSee('Open employee')->assertSeeHtml(e(route('employees.view', $this->user('gary'))))
            ->call('closeModal')->assertSet('open', null);

        // the link opens the quick view on the Employees page
        $this->get(route('employees.view', $this->user('gary')))->assertOk()->assertSee('dr-title', false);
    }

    public function test_export_csv_downloads_the_list_and_is_logged(): void
    {
        $this->actingAs($this->user('tang'));
        AuditLog::record('Settings changed', 'Session timeout', 'Session timeout: 30 min → 60 min');
        Livewire::test(AuditLogPage::class)->call('exportCsv')->assertFileDownloaded('audit-log-'.today()->format('Y-m-d').'.csv');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Export audit log']);
    }

    public function test_phone_cards_and_sort_select(): void
    {
        $this->actingAs($this->user('tang'));
        AuditLog::record('Settings changed', 'Session timeout');
        $c = Livewire::test(AuditLogPage::class);
        $this->assertSame($c->instance()->rows->count(), substr_count($c->html(), '<td class="mc"'));
        $c->call('sortPick', 'when:1')->assertSet('sort', 'when')->call('sortPick', 'bad:1')->assertSet('sort', 'when');
    }
}
