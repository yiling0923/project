<?php

namespace Tests\Feature;

use App\Livewire\DataTransfer;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use App\Support\DataPackage;
use App\Support\SampleWork;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Global Settings › Data: export / import of the organisation data and the Christmas sample (2026-12-01). */
class DataTransferTest extends TestCase
{
    use RefreshDatabase;

    /** The org tables an export covers (projects etc. are emptied too, like a reset). */
    private const WIPE = ['team_members', 'teams', 'client_contacts', 'brand_domains', 'brands', 'clients', 'employees', 'remember_tokens', 'passkeys',
        'login_histories', 'security_logs', 'user_notifications', 'activity_logs', 'tasks', 'milestones', 'project_members', 'projects',
        'campaign_rollouts', 'campaign_brands', 'campaign_features', 'campaign_members', 'campaigns', 'prerequisites', 'work_links', 'work_requirements',
        'audit_logs', 'users', 'departments', 'project_templates', 'prerequisite_templates', 'feature_library'];

    private function wipe(): void
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');   // checked at commit; the test transaction is rolled back
        foreach (self::WIPE as $t) {
            DB::table($t)->delete();
        }
    }

    /** export() without the parts that change on every run */
    private function snapshot(): array
    {
        $p = app(DataPackage::class)->export();

        return [$p['counts'], $p['sections']];
    }

    public function test_export_wipe_import_gives_back_the_same_data(): void
    {
        $this->seed(PmsDemoSeeder::class);
        DB::table('users')->where('username', 'gary')->update(['password' => Hash::make('Gary-Own-Pass-1!')]);
        DB::table('departments')->where('name', 'Back End')->update(['head_id' => User::where('username', 'gan.siong.yi')->value('id')]);
        $before = $this->snapshot();
        $pkg = json_decode(json_encode(app(DataPackage::class)->export()), true);   // as read back from the file

        $this->wipe();
        $this->assertSame(0, User::count());

        $r = app(DataPackage::class)->import($pkg);
        $this->assertSame([], $r['errors']);
        $this->assertTrue($r['saved']);
        $this->assertSame(count($pkg['sections']['employees']), $r['counts']['employees']['add']);
        $this->assertEquals($before, $this->snapshot());   // departments, heads, roles + page access, people, reports-to, teams, clients, brands, templates

        // people keep their own password, and the org chart links are back
        $this->assertTrue(Hash::check('Gary-Own-Pass-1!', User::where('username', 'gary')->value('password')));
        $this->assertSame($before[1]['employees'][array_search('gary', array_column($before[1]['employees'], 'username'))]['reports_to'], User::where('username', 'gary')->first()->employee->reportsTo?->username);
        $this->assertNotNull(User::where('username', 'gary')->first()->employee->reports_to_id);
        $this->assertSame('gan.siong.yi', User::find(DB::table('departments')->where('name', 'Back End')->value('head_id'))?->username);

        // importing the same file again changes nothing
        $again = app(DataPackage::class)->import($pkg);
        $this->assertSame(0, collect($again['counts'])->sum('add') + collect($again['counts'])->sum('update'));
    }

    public function test_check_saves_nothing_and_errors_stop_the_whole_import(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $pkg = app(DataPackage::class)->export();
        $this->wipe();

        $r = app(DataPackage::class)->check($pkg);
        $this->assertSame([], $r['errors']);
        $this->assertSame(count($pkg['sections']['employees']), $r['counts']['employees']['add']);
        $this->assertSame(0, User::count());   // nothing saved

        $pkg['sections']['employees'][3]['department'] = 'No such team';
        $pkg['sections']['employees'][4]['password_hash'] = 'plain-text';
        $r = app(DataPackage::class)->import($pkg);
        $this->assertFalse($r['saved']);
        $all = implode("\n", $r['errors']);   // plus follow-on errors: teams / reports-to that name those two people
        $this->assertStringContainsString('department "No such team" does not exist', $all);
        $this->assertStringContainsString('not a bcrypt / argon2 hash', $all);
        $this->assertSame(0, User::count());   // all or nothing

        $this->assertSame([null, 'This is not a PMS data export (made by Global Settings › Data › Export).'], DataPackage::read('{"a":1}'));
    }

    public function test_christmas_sample_imports_with_full_data(): void
    {
        $this->seed(PmsDemoSeeder::class);
        [$s] = SampleWork::read(file_get_contents(SampleWork::bundled()));

        $check = app(SampleWork::class)->check($s);
        $this->assertSame([], $check['errors']);
        $this->assertNull(Project::where('name', 'Christmas Microsite 2026')->first());

        $r = app(SampleWork::class)->import($s);
        $this->assertTrue($r['saved']);
        $this->assertSame(['projects' => 1, 'milestones' => 7, 'tasks' => 17, 'campaigns' => 1, 'brand_tasks' => 12], $r['counts']);

        $p = Project::where('name', 'Christmas Microsite 2026')->firstOrFail();
        $statuses = $p->tasks()->pluck('status')->map(fn ($s) => $s->value)->unique()->sort()->values()->all();
        $this->assertSame(['Done', 'In progress', 'In review', 'Not started', 'Rework'], $statuses);
        $this->assertSame(1, $p->tasks()->whereNotNull('blocked_category')->count());
        $this->assertSame(2, DB::table('task_extensions')->whereIn('task_id', $p->tasks()->pluck('id'))->count());
        $this->assertSame(5, $p->prerequisites()->count());
        $c = Campaign::where('name', '12 Days of Christmas 2026')->firstOrFail();
        $this->assertSame(['Client testing', 'In progress', 'Live', 'On hold', 'Scheduled', 'To do'], $c->rollouts()->pluck('stage')->unique()->sort()->values()->all());
        $this->assertSame(2, DB::table('rollout_requirements')->where('rollout_id', $c->rollouts()->where('title', 'Lucky Spin')->whereHas('brand', fn ($q) => $q->where('region', 'SG')->where('name', 'EU9'))->value('id'))->count());

        $this->actingAs(User::where('username', 'ee.xin')->first());
        $this->get(route('project', $p))->assertOk()->assertSee('Christmas Microsite 2026');
        $this->get(route('project', [$p, 'milestones']))->assertOk()->assertSee('Christmas pages and games');
        $this->get(route('project', [$p, 'tasks']))->assertOk()->assertSee('Advent calendar page (24 doors)')->assertSee('Santa');
        $this->get(route('campaign', $c))->assertOk()->assertSee('12 Days of Christmas 2026');

        // a second import is refused (nothing is overwritten)
        $again = app(SampleWork::class)->check($s);
        $this->assertStringContainsString('already exists', $again['errors'][0]);
    }

    public function test_sample_needs_the_people_first(): void
    {
        $this->seed(PmsDemoSeeder::class);
        DB::table('users')->where('username', 'tee.chien.yap')->update(['username' => 'someone.else']);
        [$s] = SampleWork::read(file_get_contents(SampleWork::bundled()));
        $r = app(SampleWork::class)->check($s);
        $this->assertStringContainsString('People not found (import Employees and Clients first): tee.chien.yap', $r['errors'][0]);
    }

    public function test_data_tab_exports_checks_and_imports(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $tang = User::where('username', 'tang')->first();
        $this->actingAs($tang)->get('/global-settings/data')->assertOk()->assertSee('Export all data')->assertSee('Use the Christmas sample');
        foreach (['ahfa', 'leon.ong', 'gary'] as $u) {
            $this->actingAs(User::where('username', $u)->first())->get('/global-settings/data')->assertForbidden();
        }
        $this->actingAs($tang);

        Livewire::test(DataTransfer::class)->call('exportAll')->assertFileDownloaded();
        $this->assertSame('Export all data', AuditLog::latest('id')->value('action'));

        $json = json_encode(app(DataPackage::class)->export());
        DB::table('departments')->where('name', 'Mobile')->update(['color' => '#000000']);   // one change for the import to put back
        $lw = Livewire::test(DataTransfer::class)
            ->set('file', UploadedFile::fake()->createWithContent('pms-export.json', $json))
            ->assertSet('kind', 'data')->assertSee('Data export')
            ->call('import')->assertSee('Press Check first')
            ->call('check')->assertSee('Check passed')
            ->call('import')->assertSee('Imported')->assertDispatched('toast');
        $this->assertNotSame('#000000', DB::table('departments')->where('name', 'Mobile')->value('color'));
        $this->assertStringContainsString('Departments: 0 added, 1 updated', AuditLog::latest('id')->value('detail'));

        Livewire::test(DataTransfer::class)->call('useBundledSample')->assertSee('Christmas Microsite 2026')
            ->call('check')->assertSee('Check passed')->call('import')->assertSee('Imported');
        $this->assertTrue(Project::where('name', 'Christmas Microsite 2026')->exists());
        $this->assertSame('Sample imported', AuditLog::latest('id')->value('action'));

        Livewire::test(DataTransfer::class)->set('file', UploadedFile::fake()->createWithContent('x.json', '{"nope":1}'))
            ->assertSee('This is not a PMS data export');
    }

    public function test_new_system_starts_with_one_system_admin_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(1, User::count());
        $admin = User::first();
        $this->assertSame(['admin', 'sysadmin', true], [$admin->username, $admin->role->key, (bool) $admin->must_change_password]);
        $this->assertSame(0, Project::count() + Campaign::count() + DB::table('departments')->count());

        $this->seed(DatabaseSeeder::class);   // running it again adds nothing
        $this->assertSame(1, User::count());
    }

    public function test_artisan_commands(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $file = storage_path('framework/testing/pms-export-test.json');
        $this->artisan('pms:export', ['path' => $file])->assertSuccessful();
        $this->assertFileExists($file);
        $this->artisan('pms:import', ['file' => $file, '--check' => true])->expectsOutputToContain('Check passed')->assertSuccessful();
        $this->artisan('pms:import', ['file' => $file])->expectsOutputToContain('Imported.')->assertSuccessful();
        $this->artisan('pms:sample', ['--check' => true])->assertSuccessful();
        $this->artisan('pms:sample')->expectsOutputToContain('Sample imported.')->assertSuccessful();
        @unlink($file);
    }
}
