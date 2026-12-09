<?php

namespace Tests\Feature;

use App\Livewire\Deployments;
use App\Models\User;
use App\Support\DeployLog;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

/** System › Deployments + the staging fixes behind Cloudflare (2026-12-01). */
class DeploymentsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        $this->dir = storage_path('framework/testing/deploy-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        config(['pms.deploy.log_dir' => $this->dir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        TrustProxies::flushState();
        parent::tearDown();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    /** What scripts/deploy-record.php writes, through the real script. */
    private function record(string $kind, array $data): void
    {
        $args = array_map(fn ($k, $v) => escapeshellarg("$k=$v"), array_keys($data), $data);
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(base_path('scripts/deploy-record.php')).' '.escapeshellarg($this->dir).' '.$kind.' '.implode(' ', $args), $out, $rc);
        $this->assertSame(0, $rc, implode("\n", $out));
    }

    private function sampleRun(string $status = 'success', string $failed = ''): void
    {
        file_put_contents($this->dir.'/20261201-031500.commits', implode("\n", [
            implode("\x1f", [str_repeat('b', 40), 'bbbbbbb', 'Fix the bell', 'Tang', '2026-12-01T03:10:00+08:00']),
            implode("\x1f", [str_repeat('c', 40), 'ccccccc', 'Add Deployments page', 'Tang', '2026-12-01T03:12:00+08:00']),
        ]));
        file_put_contents($this->dir.'/20261201-031500.log', "[2026-12-01 03:15:00] Deploy dev-staging aaaaaaa → bbbbbbb\n\e[32mDONE\e[0m migrate\n");
        $this->record('run', [
            'id' => '20261201-031500', 'started_at' => '2026-12-01T03:15:00Z', 'finished_at' => '2026-12-01T03:16:05Z', 'duration' => '65',
            'branch' => 'dev-staging', 'from' => str_repeat('a', 40), 'to' => str_repeat('b', 40), 'live' => str_repeat('b', 40),
            'status' => $status, 'failed_step' => $failed, 'rolled_back' => $failed ? '1' : '0', 'steps' => 'git:ok,composer:skipped,build:ok,migrate:'.($failed === 'migrate' ? 'failed' : 'ok').',',
            'warning' => '', 'forced' => '0', 'files_changed' => '7', 'log' => '20261201-031500.log', 'commits_file' => $this->dir.'/20261201-031500.commits',
        ]);
    }

    public function test_it_is_a_global_settings_tab_with_its_own_path(): void
    {
        $this->actingAs($this->user('tang'));
        $this->get('/global-settings/deployments')->assertOk()->assertSee('Live now')->assertSee('No deploys yet')->assertDontSee('Employee numbers');
        $this->get('/global-settings/general')->assertOk()->assertSee('Employee numbers')->assertDontSee('Live now')
            ->assertSee(route('global-settings', ['tab' => 'deployments']), false);   // tab link
        $this->get('/global-settings')->assertOk()->assertSee('Employee numbers');      // default = General
        $this->get('/global-settings/nope')->assertNotFound();
        $this->get('/deployments')->assertRedirect('/global-settings/deployments');     // old address
        $this->get('/overview')->assertDontSee('>Deployments<', false);                 // no separate menu item

        foreach (['ahfa', 'leon.ong', 'gan.siong.yi', 'gary'] as $u) {
            $this->actingAs($this->user($u))->get('/global-settings/deployments')->assertForbidden();
        }
    }

    public function test_it_shows_runs_written_by_the_deploy_script(): void
    {
        $this->sampleRun();
        $this->record('check', ['checked_at' => now()->toIso8601ZuluString(), 'branch' => 'dev-staging', 'status' => 'up_to_date']);

        $runs = app(DeployLog::class)->history();
        $this->assertCount(1, $runs);
        $this->assertSame(['git' => 'ok', 'composer' => 'skipped', 'build' => 'ok', 'migrate' => 'ok'], $runs[0]['steps']);
        $this->assertSame('Add Deployments page', $runs[0]['commits'][1]['subject']);
        $this->assertTrue(app(DeployLog::class)->cronHealthy());

        $this->actingAs($this->user('tang'));
        $this->get('/global-settings/deployments')->assertOk()->assertSee('aaaaaaa → bbbbbbb')->assertSee('Deployed')->assertSee('2 commits')->assertSee('Up to date');
        Livewire::test(Deployments::class)->call('view', '20261201-031500')
            ->assertSee('Fix the bell')->assertSee('Add Deployments page')->assertSee('DONE migrate')->assertDontSee("\e[32m");
    }

    public function test_failed_run_and_stale_cron_are_flagged(): void
    {
        $this->sampleRun('failed', 'migrate');
        $this->record('check', ['checked_at' => now()->subHours(2)->toIso8601ZuluString(), 'branch' => 'dev-staging', 'status' => 'failed']);

        $this->assertFalse(app(DeployLog::class)->cronHealthy());
        $this->actingAs($this->user('tang'))->get('/global-settings/deployments')
            ->assertSee('Failed')->assertSee('Database failed')->assertSee('Rolled back')->assertSee('No check for more than');
    }

    public function test_output_only_reads_files_the_script_writes(): void
    {
        $this->sampleRun();
        File::put(base_path('.env.deploytest'), 'SECRET=1');
        try {
            $log = app(DeployLog::class);
            $this->assertNull($log->output('../../.env.deploytest'));
            $this->assertNull($log->output('history.jsonl'));
            $this->assertStringContainsString('migrate', $log->output('20261201-031500.log'));
        } finally {
            File::delete(base_path('.env.deploytest'));
        }
    }

    public function test_links_are_https_when_app_url_is_https(): void
    {
        config(['app.url' => 'https://pms.example.test']);
        (new \App\Providers\AppServiceProvider($this->app))->boot();

        $html = $this->actingAs($this->user('tang'))->get('/settings/profile')->assertOk()->getContent();
        $this->assertStringContainsString('"url":"https:\/\/', $html);                  // window.PMS_SYNC (/sync poll)
        $this->assertMatchesRegularExpression('/data-update-uri="https:\/\//', $html);     // Livewire buttons
        $this->assertDoesNotMatchRegularExpression('/(src|href|data-update-uri)="http:\/\//', $html);
    }

    public function test_every_route_is_sent_to_https_when_app_url_is_https(): void
    {
        $this->get('/login')->assertOk();                                   // local (APP_URL http): untouched
        $host = parse_url(url('/'), PHP_URL_HOST).(($p = parse_url(url('/'), PHP_URL_PORT)) ? ":$p" : '');

        config(['app.url' => 'https://pms.example.test']);
        $this->get('/login?x=1')->assertStatus(301)->assertRedirect("https://{$host}/login?x=1");
        $this->get('/up')->assertStatus(301);
        $this->get('/global-settings/deployments')->assertStatus(301);
        $this->post('/login', ['username' => 'tang'])->assertStatus(308);   // forms keep their method

        // already https: served normally, with HSTS
        $this->get('https://localhost/login')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        // a proxy says the visitor is on https (Cloudflare without TRUSTED_PROXIES / "Flexible"): no redirect loop
        $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('/login')->assertOk();
        $this->withHeaders(['CF-Visitor' => '{"scheme":"https"}'])->get('/up')->assertOk();
    }

    public function test_cloudflare_is_trusted_for_the_visitor_address_and_https(): void
    {
        Route::get('_proxy-test', fn () => request()->ip().'|'.request()->getScheme());
        config(['pms.trusted_proxies' => 'cloudflare']);
        (new \App\Providers\AppServiceProvider($this->app))->boot();

        $headers = ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'];
        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])->withHeaders($headers)
            ->get('/_proxy-test')->assertSee('203.0.113.9|https');
        // the same headers from an address that is not Cloudflare are ignored
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->withHeaders($headers)
            ->get('/_proxy-test')->assertSee('198.51.100.7|http');
    }
}
