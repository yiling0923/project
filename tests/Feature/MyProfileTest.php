<?php

namespace Tests\Feature;

use App\Livewire\MyProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** My profile built from the mock (PAGES.profile) + 2FA, remembered devices, recent sign-ins (2026-11-22). */
class MyProfileTest extends TestCase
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

    public function test_page_shows_the_mock_cards_and_nothing_can_be_edited_by_hand(): void
    {
        $u = $this->user('gan.siong.yi');
        $this->actingAs($u)->get(route('profile.edit'))->assertOk()
            ->assertSee('My Profile')->assertSee($u->name)
            ->assertSee('Employee No')->assertSee('Display Name (Nickname)')->assertSee('Account and Security')->assertSee($u->employee->staff_no)->assertSee($u->employee->position)
            ->assertSee('Only HR can change these.')
            ->assertSee('Sign-in')->assertSee($u->username)->assertSee($u->role->name)
            ->assertDontSee("Livewire.dispatch('open-change-password')", false)   // no Change password in the page head (user 2026-11-24)
            ->assertSee('wire:click="openPassword"', false)                       // the Change Password button in the top card
            ->assertSee('Signed-in Devices')->assertDontSee('Recent sign-ins')   // not shown on My profile (owner, 2026-11-22)
            ->assertDontSee('wire:model="name"', false)->assertDontSee('wire:model="email"', false)   // only HR changes these (mock)
            ->assertDontSee('Delete account');
    }

    public function test_job_card_shows_status_team_reports_to_type_and_start(): void
    {
        $gary = $this->user('gary');
        $e = $gary->employee;
        $this->actingAs($gary)->get(route('profile.edit'))->assertOk()
            ->assertSeeHtml('<span class="chip sm c-green">Permanent</span>')
            ->assertSee($gary->teamMember->team->name)
            ->assertSee($e->reportsTo->name)
            ->assertSee($e->employment_type)
            ->assertSee($e->joined_on->format('d/m/y'));
    }

    public function test_client_sees_company_details(): void
    {
        $u = $this->user('orchid.minhanh');
        $this->actingAs($u)->get(route('profile.edit'))->assertOk()
            ->assertSee('Company')->assertSee($u->clientContact->client->name)
            ->assertSee('Only your account manager can change these details.');
    }

    /** Are New / Confirm new password locked (disabled) in the popup right now? */
    private function newFieldsLocked($c): bool
    {
        $html = $c->html();

        return (bool) preg_match('/id="p-n1"[^>]*\sdisabled/', $html) && (bool) preg_match('/id="p-n2"[^>]*\sdisabled/', $html);
    }

    public function test_new_password_fields_stay_locked_until_the_current_password_is_verified(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(MyProfile::class)->dispatch('open-change-password')->assertSet('modal', 'password')
            ->assertSee('Current password')->assertSee('New password')->assertSee('Confirm new password')->assertDontSee('Type the new password again')
            ->assertSee('Generate strong password')
            ->assertSeeHtml('wire:model.live.debounce.400ms="f.cur"');
        $this->assertTrue($this->newFieldsLocked($c), 'locked while empty');
        $this->assertSame(3, substr_count($c->html(), 'oncopy="return false" oncut="return false"'));   // all three fields

        $c->set('f.cur', 'Wrong_Pass1')->assertSet('curOk', false)->assertSee('Current password is incorrect')->assertDontSee('Verified');
        $this->assertTrue($this->newFieldsLocked($c), 'locked while wrong');

        $c->set('f.cur', 'demo1234')->assertSet('curOk', true)->assertSee('Verified')->assertDontSee('Current password is incorrect');
        $this->assertFalse($this->newFieldsLocked($c), 'open once verified');

        // changing the current password again locks and empties the new ones
        $c->set('f.n1', 'New_Pass2026')->set('f.cur', 'demo123')->assertSet('curOk', false)->assertSet('f.n1', '');
        $this->assertTrue($this->newFieldsLocked($c));
        $c->set('f.cur', '')->assertSet('curOk', null)->assertDontSee('Current password is incorrect');
    }

    public function test_live_checks_are_limited_to_15_wrong_a_minute(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(MyProfile::class)->call('openPassword');
        for ($i = 1; $i <= 15; $i++) {
            $c->set('f.cur', 'Wrong_'.$i)->assertSet('curOk', false);
        }
        $c->set('f.cur', 'demo1234')->assertSet('curOk', null);   // even the right one is not checked now
        $this->assertStringStartsWith('Too many tries.', $c->get('err'));
    }

    public function test_change_password_checks_and_saves(): void
    {
        $u = $this->user('gary');
        $u->forceFill(['password' => 'Old_Pass2026'])->save();
        $this->actingAs($u);
        $c = Livewire::test(MyProfile::class)->dispatch('open-change-password')->assertSet('modal', 'password');

        $c->call('changePassword')->assertSet('err', 'Fill in all three fields.');
        $c->set('f.cur', 'Old_Pass2026')->assertSet('curOk', true);
        $try = fn ($n1, $n2) => $c->set('f.n1', $n1)->set('f.n2', $n2)->call('changePassword');
        $try('newpass', 'newpass')->assertSet('f.n1', '')->assertSet('f.n2', '')->assertSet('f.cur', 'Old_Pass2026');   // new ones never come back
        $this->assertStringContainsString('new password', $c->get('err'));
        $try('Old_Pass2026', 'Old_Pass2026')->assertSet('err', 'The new password must be different from the current one.');
        $try('New_Pass2026', 'New_Pass2027')->assertSet('err', 'The two new passwords do not match.');

        // checked again on save: the password changed somewhere else after it was verified
        $u->forceFill(['password' => 'Other_Pass2026'])->save();
        $try('New_Pass2026', 'New_Pass2026')->assertSet('err', 'Current password is incorrect')->assertSet('curOk', false)->assertSet('f.cur', '');
        $this->assertDatabaseHas('audit_logs', ['action' => 'Password change', 'result' => 'Failed']);
        $u->forceFill(['password' => 'Old_Pass2026'])->save();

        $c->set('f.cur', 'Old_Pass2026')->assertSet('curOk', true);
        $try('New_Pass2026', 'New_Pass2026')->assertSet('modal', null)->assertDispatched('toast');
        $u->refresh();
        $this->assertTrue(Hash::check('New_Pass2026', $u->password));
        $this->assertNotNull($u->password_changed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Password changed', 'result' => 'Success']);
        $this->assertDatabaseHas('security_logs', ['user_id' => $u->id, 'event' => 'password_changed']);
    }

    public function test_wrong_current_password_is_limited_to_5_a_minute(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(MyProfile::class)->call('openPassword');
        for ($i = 1; $i <= 5; $i++) {
            $c->set('f.cur', 'Wrong_'.$i)->set('f.n1', 'New_Pass2026')->set('f.n2', 'New_Pass2026')->call('changePassword')->assertSet('err', 'Current password is incorrect');
        }
        $c->set('f.cur', 'demo1234')->set('f.n1', 'New_Pass2026')->set('f.n2', 'New_Pass2026')->call('changePassword');
        $this->assertStringStartsWith('Too many tries.', $c->get('err'));
        $this->assertTrue(Hash::check('demo1234', $this->user('gary')->password));
    }

    public function test_changing_password_signs_out_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $u = $this->user('gary');
        DB::table('sessions')->insert(['id' => 'old-device', 'user_id' => $u->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($u);
        Livewire::test(MyProfile::class)->call('openPassword')
            ->set('f.cur', 'demo1234')->set('f.n1', 'New_Pass2026')->set('f.n2', 'New_Pass2026')->call('changePassword')->assertSet('err', null);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-device']);
    }

    public function test_turning_on_2fa_asks_for_the_password_then_the_code_then_shows_recovery_codes(): void
    {
        SystemSetting::put('two_factor_enabled', true);
        $u = $this->user('gary');
        $this->actingAs($u);
        $c = Livewire::test(MyProfile::class)->assertSee('Turn on two-factor authentication');

        $c->call('startSetup')->assertSet('modal', 'confirm');   // password again first
        $c->set('f.pw', 'Wrong_1')->call('confirmPassword')->assertSet('err', 'The password is wrong.')->assertSet('f.pw', '');
        $c->set('f.pw', 'demo1234')->call('confirmPassword')->assertSet('modal', 'setup')->assertSeeHtml('<svg')->assertDontSeeHtml('invert(');
        $key = $c->get('key');
        $this->assertNotSame('', $key);

        $c->set('f.code', '000000')->call('confirmSetup');
        $this->assertStringContainsString('code is wrong', $c->get('err'));
        $this->assertFalse($u->refresh()->hasEnabledTwoFactorAuthentication());

        $c->set('f.code', (new Google2FA)->getCurrentOtp($key))->call('confirmSetup')
            ->assertSet('modal', 'codes')->assertSet('codesAreNew', true)->assertSet('key', '');
        $this->assertCount(8, $c->get('codes'));
        $this->assertTrue($u->refresh()->hasEnabledTwoFactorAuthentication());
        $this->assertDatabaseHas('security_logs', ['user_id' => $u->id, 'event' => 'two_factor_enabled']);

        $c->call('finishCodes')->assertSet('modal', null)->assertNoRedirect();   // gary did not have to
        $c->call('askTurnOff')->assertSet('modal', 'off')->call('turnOff')->assertSet('modal', null)->assertDispatched('toast');
        $this->assertFalse($u->refresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_reopening_setup_keeps_the_same_key(): void
    {
        SystemSetting::put('two_factor_enabled', true);
        $this->actingAs($this->user('gary'))->withSession(['auth.password_confirmed_at' => time()]);
        $first = Livewire::test(MyProfile::class)->call('startSetup')->get('key');
        $again = Livewire::test(MyProfile::class)->call('startSetup')->get('key');   // e.g. after a page refresh
        $this->assertSame($first, $again);   // an app that already scanned it still works
    }

    public function test_role_that_must_use_2fa_goes_home_after_setup_and_cannot_turn_it_off(): void
    {
        SystemSetting::put('two_factor_enabled', true);   // System Admin must use it (seeded rule)
        $tang = $this->user('tang');
        $this->actingAs($tang)->withSession(['auth.password_confirmed_at' => time()]);
        $c = Livewire::test(MyProfile::class)->assertSet('wasRequired', true)->assertSee('Your role must use two-factor authentication.');

        $c->call('startSetup');
        $c->set('f.code', (new Google2FA)->getCurrentOtp($c->get('key')))->call('confirmSetup')->assertSet('modal', 'codes');
        $c->call('finishCodes')->assertRedirect(route('overview'));

        $c->call('askTurnOff')->assertSet('modal', null)->assertDispatched('toast');
        $this->assertTrue($tang->refresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_recovery_codes_can_be_seen_and_made_new(): void
    {
        SystemSetting::put('two_factor_enabled', true);
        $u = $this->user('gary');
        $u->forceFill([
            'two_factor_secret' => encrypt((new Google2FA)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(['old-code-0001', 'old-code-0002'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);

        $c = Livewire::test(MyProfile::class)->call('showCodes')->assertSet('modal', 'codes')->assertSet('codes', ['old-code-0001', 'old-code-0002'])->assertSee('Make new codes');
        $c->call('regenerateCodes')->assertSet('codesAreNew', true);
        $this->assertCount(8, $c->get('codes'));
        $this->assertNotContains('old-code-0001', $c->get('codes'));
    }

    public function test_remembered_devices_can_be_signed_out(): void
    {
        $u = $this->user('gary');
        $row = fn ($hash) => ['user_id' => $u->id, 'token_hash' => str_pad($hash, 64, '0'), 'ip_address' => '203.0.113.9', 'user_agent' => 'Test browser '.$hash,
            'last_used_at' => now(), 'expires_at' => now()->addDays(10), 'created_at' => now(), 'updated_at' => now()];
        DB::table('remember_tokens')->insert([$row('a'), $row('b'), $row('c')]);
        $first = DB::table('remember_tokens')->where('user_id', $u->id)->value('id');
        $this->actingAs($u);

        $c = Livewire::test(MyProfile::class)->assertSee('Test browser a')->call('revokeDevice', $first)->assertDispatched('toast');
        $this->assertSame(2, DB::table('remember_tokens')->where('user_id', $u->id)->count());
        $c->call('signOutOtherDevices');
        $this->assertSame(0, DB::table('remember_tokens')->where('user_id', $u->id)->count());
        $this->assertDatabaseHas('security_logs', ['user_id' => $u->id, 'event' => 'other_devices_signed_out']);
    }
}
