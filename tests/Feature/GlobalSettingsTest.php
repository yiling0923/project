<?php

namespace Tests\Feature;

use App\Livewire\GlobalSettings;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** System › Global Settings (mock): 2FA on/off, Must use 2FA, Session timeout, Employee numbers. */
class GlobalSettingsTest extends TestCase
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

    public function test_only_system_admin_opens_global_settings(): void
    {
        $this->actingAs($this->user('tang'))->get('/global-settings')->assertOk()
            ->assertSee('Company name')->assertSee('Timezone')->assertSee('Employee numbers')
            ->assertDontSee('Reset demo data');
        $this->get('/global-settings/security')->assertOk()
            ->assertSee('Two-factor authentication')->assertSee('Must use 2FA')->assertSee('Session timeout')->assertSee('Wrong passwords allowed');
        $this->get('/global-settings/system')->assertOk()->assertSee('Health checks')->assertSee(PHP_VERSION);
        $this->actingAs($this->user('leon.ong'))->get('/global-settings')->assertForbidden();
        $this->actingAs($this->user('gary'))->get('/global-settings')->assertForbidden();
        $this->actingAs($this->user('orchid.minhanh'))->get('/global-settings')->assertForbidden();
    }

    public function test_mock_starting_values(): void
    {
        $this->assertFalse(SystemSetting::twoFactorOn());
        $this->assertTrue(Role::where('key', 'sysadmin')->value('requires_two_factor'));
        $this->assertSame(30, SystemSetting::get('session_timeout'));
    }

    public function test_switching_2fa_and_roles_is_saved_and_audited(): void
    {
        $this->actingAs($this->user('tang'));
        $staff = Role::where('key', 'staff')->first();

        $c = Livewire::test(GlobalSettings::class)->call('toggleRole', $staff->id);   // chips are off while 2FA is off
        $this->assertFalse($staff->refresh()->requires_two_factor);

        $c->call('toggleTwoFactor')->assertDispatched('toast')->call('toggleRole', $staff->id);
        $this->assertTrue(SystemSetting::twoFactorOn());
        $this->assertTrue($staff->refresh()->requires_two_factor);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Settings changed', 'item' => 'Two-factor authentication', 'detail' => '2FA: off → on']);
        $this->assertDatabaseHas('audit_logs', ['item' => 'Must use 2FA', 'detail' => 'Staff: off → on']);

        $c->set('session', 60);
        $this->assertSame(60, SystemSetting::get('session_timeout'));
        $c->set('session', 999);   // not one of the choices → ignored
        $this->assertSame(60, SystemSetting::get('session_timeout'));
    }

    public function test_employee_number_format_is_checked(): void
    {
        $this->actingAs($this->user('tang'));
        Livewire::test(GlobalSettings::class)
            ->assertSet('pattern', 'LN-{seq}')->assertSee('LN-0052')
            ->set('pattern', 'EMP')->assertSee('The format must contain {seq} exactly once.')
            ->call('saveNumbering')
            ->set('pattern', 'EMP-{seq}')->set('digits', 5)->set('next', 7)->assertSee('EMP-00007')
            ->call('saveNumbering')->assertDispatched('toast');
        $this->assertSame(['pattern' => 'EMP-{seq}', 'digits' => 5, 'next' => 7], SystemSetting::get('employee_number'));
    }

    public function test_role_that_must_use_2fa_is_sent_to_set_it_up_and_cannot_turn_it_off(): void
    {
        SystemSetting::put('two_factor_enabled', true);   // System Admin turned 2FA on (sysadmin must use it)
        $tang = $this->user('tang');

        $this->post(route('login.store'), ['username' => 'tang', 'password' => 'demo1234']);
        $this->get('/overview')->assertRedirect(route('security.edit'));
        $this->get('/global-settings')->assertRedirect(route('security.edit'));
        $this->getJson('/api/me')->assertForbidden();

        // the old Security address now opens the 2FA part of My profile
        $this->get(route('security.edit'))->assertRedirect('/settings/profile#security');

        // set it up with the authenticator app
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Your role must use two-factor authentication');
        $this->post('/user/two-factor-authentication')->assertRedirect();
        $code = (new Google2FA)->getCurrentOtp(decrypt($tang->refresh()->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();

        $this->get('/overview')->assertOk();
        $this->get(route('profile.edit'))->assertSee('it cannot be turned off')->assertDontSee('Turn off</button>', false);
        $this->delete('/user/two-factor-authentication')->assertForbidden();
        $this->assertTrue($tang->refresh()->hasEnabledTwoFactorAuthentication());

        // staff are not in the list → free to use the system without 2FA
        $this->post(route('logout'));
        $this->post(route('login.store'), ['username' => 'gary', 'password' => 'demo1234'])->assertRedirect('/overview');
        $this->get('/overview')->assertOk();
    }

    public function test_when_2fa_is_off_nobody_is_forced_and_it_cannot_be_newly_enabled(): void
    {
        $this->actingAs($this->user('tang'))->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/overview')->assertOk();
        $this->get(route('profile.edit'))->assertOk()->assertDontSee('Turn on two-factor authentication')->assertSee('switched off for everyone');
    }
}
