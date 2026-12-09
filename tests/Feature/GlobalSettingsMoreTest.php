<?php

namespace Tests\Feature;

use App\Livewire\AuditLogPage;
use App\Livewire\Deployments;
use App\Livewire\GlobalSettings;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Providers\FortifyServiceProvider;
use App\Support\AuditStory;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Tests\TestCase;

/** Global Settings: company, timezone (Singapore), password and sign-in limits, System tab; plain-language audit + deploy messages (2026-12-01). */
class GlobalSettingsMoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs(User::where('username', 'tang')->firstOrFail());
    }

    public function test_timezone_is_singapore_by_default(): void
    {
        $this->assertSame('Asia/Singapore', SystemSetting::timezone());
        $this->assertSame('Asia/Singapore', config('app.timezone'));
        $this->assertSame('Asia/Singapore', date_default_timezone_get());
        $this->get('/global-settings/general')->assertSee('(UTC+08:00) Asia / Singapore', false)->assertSee('Time now');
    }

    public function test_changing_timezone_moves_stamped_times_but_not_typed_ones(): void
    {
        $user = User::where('username', 'gary')->first();
        DB::table('users')->where('id', $user->id)->update(['last_login_at' => '2026-12-01 10:00:00']);
        $roll = DB::table('campaign_rollouts')->whereNotNull('publish_at')->first();

        Livewire::test(GlobalSettings::class)->set('tz', 'Asia/Tokyo')->call('saveTimezone');   // +1 hour

        $this->assertSame('Asia/Tokyo', SystemSetting::timezone());
        $this->assertStringStartsWith('2026-12-01 11:00:00', (string) DB::table('users')->where('id', $user->id)->value('last_login_at'));
        if ($roll) {   // a go-live typed as 10:00 stays 10:00
            $this->assertSame((string) $roll->publish_at, (string) DB::table('campaign_rollouts')->where('id', $roll->id)->value('publish_at'));
        }
        $a = AuditLog::latest('id')->first();
        $this->assertSame(['Settings changed', 'Timezone', 'Timezone: Asia/Singapore → Asia/Tokyo'], [$a->action, $a->item, $a->detail]);

        Livewire::test(GlobalSettings::class)->set('tz', 'Not/AZone')->call('saveTimezone');
        $this->assertSame('Asia/Tokyo', SystemSetting::timezone());
    }

    public function test_company_details_are_checked_saved_and_shown(): void
    {
        Livewire::test(GlobalSettings::class)->set('co.name', '')->set('co.logo', 'ABCD')
            ->assertSee('Enter the company name.')->assertSee('1 to 3 letters')->call('saveCompany');
        $this->assertSame('LN Worldwide', SystemSetting::company()['name']);

        Livewire::test(GlobalSettings::class)->set('co.name', 'Acme Pte Ltd')->set('co.sub', 'Delivery')->set('co.logo', 'ac')
            ->set('help', 'IT team · it@acme.test')->call('saveCompany');
        $this->assertSame(['name' => 'Acme Pte Ltd', 'sub' => 'Delivery', 'logo' => 'AC'], SystemSetting::company());
        $this->assertStringContainsString('Company name: LN Worldwide → Acme Pte Ltd', AuditLog::latest('id')->value('detail'));

        (new \App\Providers\AppServiceProvider($this->app))->boot();   // what the next request does: apply the saved values
        $this->actingAs(User::where('username', 'tang')->first())->get('/overview')->assertSee('Acme Pte Ltd')->assertSee('<title>Overview · Acme Pte Ltd</title>', false);
        auth()->logout();
        $this->get('/login')->assertSee('Need help? IT team · it@acme.test');
        $this->assertStringContainsString('Help: IT team', FortifyServiceProvider::lockedMessage());
    }

    public function test_password_length_and_wrong_password_limit_follow_the_settings(): void
    {
        Livewire::test(GlobalSettings::class, ['tab' => 'security'])->set('pwMin', 12)->set('maxFails', 5);
        $this->assertSame(12, SystemSetting::passwordMin());
        $this->assertSame(5, SystemSetting::maxFailedLogins());
        $this->assertStringStartsWith('At least 12 characters', SystemSetting::passwordRule());
        $this->assertTrue(Validator::make(['p' => 'Abcdef1!xyz'], ['p' => [Password::defaults()]])->fails());      // 11
        $this->assertFalse(Validator::make(['p' => 'Abcdef1!xyz9'], ['p' => [Password::defaults()]])->fails());    // 12
        $this->assertStringContainsString('after 5 wrong passwords', FortifyServiceProvider::lockedMessage());

        Livewire::test(GlobalSettings::class, ['tab' => 'security'])->set('maxFails', 7);   // not a choice: unchanged
        $this->assertSame(5, SystemSetting::maxFailedLogins());
    }

    public function test_system_tab_shows_plain_health_checks(): void
    {
        $this->get('/global-settings/system')->assertOk()
            ->assertSee('Secure address (https)')->assertSee('Folders the system writes to')->assertSee('Asia/Singapore')->assertSee('Check again');
        Livewire::test(GlobalSettings::class, ['tab' => 'system'])->call('refreshSystem')->assertDispatched('toast');
    }

    public function test_audit_entries_say_what_happened_in_everyday_words(): void
    {
        $t = fn (array $e) => AuditStory::tell($e + ['who' => 'Tang', 'item' => '', 'detail' => '', 'result' => 'Success']);
        $this->assertSame('Tang changed how long people stay signed in without activity: Session timeout from 30 min to 60 min.',
            $t(['action' => 'Settings changed', 'item' => 'Session timeout', 'detail' => 'Session timeout: 30 min → 60 min']));
        $this->assertSame('Tang switched off the account of Syndy · LN-0035. They can no longer sign in.', $t(['action' => 'Account switched off', 'item' => 'Syndy · LN-0035']));
        $this->assertSame('Tang permanently deleted the project "yes". This cannot be undone.', $t(['action' => 'Deleted permanently', 'item' => 'Project: yes']));
        $this->assertStringContainsString('Someone tried to sign in as "gary" but it did not work: wrong password (2 of 3).',
            $t(['action' => 'Sign-in', 'item' => 'gary', 'detail' => 'Wrong password (2 of 3)', 'result' => 'Failed', 'who' => 'Visitor']));
        $this->assertSame('Tang downloaded the employees as a file (12 rows). Downloads are always logged.', $t(['action' => 'Export employees', 'detail' => '12 rows']));
        $this->assertSame('Tang: something new on X: a from 1 to 2.', $t(['action' => 'Something new', 'item' => 'X', 'detail' => 'a: 1 → 2']));

        AuditLog::record('Account switched off', 'Syndy · LN-0035');
        $this->get('/audit-log')->assertSee('They can no longer sign in.');
        Livewire::test(AuditLogPage::class)->set('q', 'no longer sign in')->assertSee('Syndy');
    }

    public function test_deploy_runs_say_what_happened_in_everyday_words(): void
    {
        $run = ['status' => 'success', 'from' => str_repeat('a', 40), 'to' => str_repeat('b', 40), 'duration' => 65, 'forced' => false, 'rolled_back' => false, 'warning' => '', 'failed_step' => '',
            'steps' => ['git' => 'ok', 'composer' => 'skipped', 'build' => 'ok', 'migrate' => 'ok', 'optimize' => 'ok'],
            'commits' => [['subject' => 'Fix the bell'], ['subject' => 'Add Deployments page']]];
        $this->assertSame('Updated with 2 changes · database updated · screens rebuilt', Deployments::headline($run));
        $this->assertStringContainsString('updated from aaaaaaa to bbbbbbb with these changes: "Fix the bell", "Add Deployments page". It rebuilt the screens and styles and updated the database. It took 1 min 5 s.', Deployments::story($run));

        $failed = ['status' => 'failed', 'failed_step' => 'migrate', 'rolled_back' => true] + $run;
        $this->assertSame('Stopped at "Database" · went back to the previous version', Deployments::headline($failed));
        $this->assertStringContainsString('went back to the previous version (aaaaaaa) by itself, so nothing changed for users', Deployments::story($failed));
    }

    public function test_deployment_refresh_shows_when_it_read(): void
    {
        config(['pms.deploy.log_dir' => storage_path('framework/testing/deploy-none-'.uniqid())]);
        Livewire::test(Deployments::class)->assertSee('Read at')->call('refresh')
            ->assertDispatched('toast', message: 'Checked again. The server has not run the auto-deploy yet.');
    }
}
