<?php

namespace Tests\Feature;

use App\Livewire\EmployeeImport;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** People › Employees › Import CSV (mock js/import.js), 2026-11-22. */
class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = 'employee_no,full_name,work_email,username,position,designation,department,team,reports_to_no,employment_type,status,join_date,job_description';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_reader_handles_quotes_commas_line_breaks_and_the_excel_mark(): void
    {
        $rows = EmployeeImport::parse("\u{FEFF}a,b,c\r\n\"x, y\",\"say \"\"hi\"\"\",\"two\nlines\"\n\n,,\n");
        $this->assertSame([['a', 'b', 'c'], ['x, y', 'say "hi"', "two\nlines"]], $rows);
    }

    public function test_validate_shows_what_happens_then_import_creates_and_updates(): void
    {
        $this->actingAs($this->user('tang'));
        $ivan = $this->user('ivan');
        $no = fn ($u) => $this->user($u)->employee->staff_no;
        $csv = implode("\n", [
            self::HEAD,
            // update Ivan: new position
            "{$no('ivan')},Ivan,{$ivan->email},,Frontend Developer II,Junior 2,Front End,,{$no('gary')},Permanent,Permanent,2023-05-09,Builds pages",
            // two new people; Wei Ming reports to the second one, who is new in this same file
            'LN-0901,tan wei ming,weiming@ln.test,tan.wei.ming,Backend Developer,Junior 2,Back End,Back End,LN-0902,Permanent,Probation,2026-11-01,"APIs, payments"',
            'LN-0902,Nor Syafiqah,syafiqah@ln.test,syafiqah,WordPress Developer,Junior 1,Back End,,,Contract,Contract,2026-11-10,',
            // errors
            'LN-0903,Gary,gary@ln.test,,QA,Junior 9,Nowhere,,LN-9999,Forever,Retired,22/11/2026,',
        ]);
        $c = Livewire::test(EmployeeImport::class)->call('start')->assertSet('open', true)
            ->set('csv', $csv)->call('validateCsv');
        $p = $c->get('preview');
        $this->assertSame([2, 1, 1], [$p['new'], $p['up'], $p['bad']]);
        $bad = $p['rows'][3]['err'];
        foreach (['someone is already called Gary', 'work_email gary@ln.test is not valid or already used', 'designation "Junior 9" not found',
            'department "Nowhere" not found', 'superior LN-9999 not found', 'employment_type invalid', 'status invalid', 'join_date must be YYYY-MM-DD'] as $msg) {
            $this->assertContains($msg, $bad);
        }
        $this->assertSame(['position', 'designation', 'job_description', 'reports_to_no'], $p['rows'][0]['diff']);
        $c->assertSee('Import 3 rows');

        $c->call('import');
        $temps = $c->get('temps');
        $this->assertCount(2, $temps);

        $wm = User::where('name', 'Tan Wei Ming')->firstOrFail();
        $ns = $this->user('syafiqah');
        $this->assertSame('tan.wei.ming', $wm->username);
        $this->assertTrue($wm->must_change_password);
        $this->assertTrue(Hash::check($temps[0][2], $wm->password));
        $this->assertSame($ns->id, $wm->employee->reports_to_id);
        $this->assertSame('APIs, payments', $wm->employee->job_description);
        $this->assertSame(Team::where('name', 'Back End')->value('id'), $wm->teamMember->team_id);
        $this->assertSame('Frontend Developer II', $ivan->refresh()->employee->position);
        $this->assertSame('J2', $ivan->employee->level);
        $this->assertSame($this->user('gary')->id, $ivan->employee->reports_to_id);
        $this->assertNull(User::where('name', 'Gary')->where('email', 'gary@ln.test')->whereKeyNot($this->user('gary')->id)->first());

        $this->assertSame(2, DB::table('audit_logs')->where('action', 'Employee added')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'Employee updated')->count());
        $this->assertSame('2 created, 1 updated, 1 skipped', DB::table('audit_logs')->where('action', 'Employees imported')->value('detail'));
        $c->assertSee('2 new people can sign in')->call('close')->assertSet('temps', [])->assertSet('open', false);
    }

    public function test_import_needs_validate_on_the_same_text(): void
    {
        $this->actingAs($this->user('tang'));
        $row = 'LN-0901,Tan Wei Ming,weiming@ln.test,tan.wei.ming,Backend Developer,Junior 2,Back End,,,Permanent,Probation,2026-11-01,';
        $c = Livewire::test(EmployeeImport::class)->call('start')->set('csv', self::HEAD."\n".$row)->call('import');
        $this->assertNull(User::where('name', 'Tan Wei Ming')->first());

        $c->call('validateCsv')->set('csv', self::HEAD."\n".str_replace('Tan Wei Ming', 'Someone Else', $row))->assertSet('checked', null)->call('import');
        $this->assertNull(User::where('name', 'Someone Else')->first());
    }

    public function test_file_problems_and_rules_for_existing_people(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(EmployeeImport::class)->call('start');
        $c->set('csv', "employee_no,full_name\nLN-1,A")->call('validateCsv')->assertSee('Missing columns: work_email');
        $c->set('csv', self::HEAD)->call('validateCsv')->assertSet('preview', []);   // header only: "Paste at least one data row"

        $gary = $this->user('gary');
        $c->set('csv', self::HEAD."\n{$gary->employee->staff_no},Gary Changed,,gary.x,,Junior 2,Back End,,{$gary->employee->staff_no},Permanent,Permanent,2021-09-05,")->call('validateCsv');
        $err = $c->get('preview')['rows'][0]['err'];
        $this->assertContains('full_name cannot change for an existing person', $err);
        $this->assertContains('username of an existing person is changed on Employees, not by import', $err);
        $this->assertContains('cannot report to themselves', $err);
        // a number that belongs to someone who is not on the list (System Admin, partner) cannot be "updated" by import
        DB::table('employees')->where('user_id', $this->user('tang')->id)->update(['staff_no' => 'LN-0999']);
        $c->set('csv', self::HEAD."\nLN-0999,X Y,xy@ln.test,,Dev,Junior 1,Back End,,,Permanent,Permanent,2026-01-01,")->call('validateCsv');
        $this->assertContains('employee_no LN-0999 is already used', $c->get('preview')['rows'][0]['err']);
    }

    /** Blank template downloads a .csv with only the header row (user 2026-11-23, ui-standards #25), and it reads back in. */
    public function test_blank_template_downloads_the_header_row(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(EmployeeImport::class)->call('start')->set('csv', 'something else')->call('blank');
        $c->assertFileDownloaded('employees-import-template-'.today()->format('Y-m-d').'.csv')->assertSet('csv', self::HEAD);

        $file = Livewire::test(EmployeeImport::class)->call('start')->call('blank')->effects['download']['content'] ?? '';
        $this->assertSame([explode(',', self::HEAD)], EmployeeImport::parse(base64_decode($file)));   // BOM + quotes: the import reads it back

        $this->actingAs($this->user('gan.siong.yi'));                                                // no import permission: no file
        Livewire::test(EmployeeImport::class)->call('blank')->assertNoFileDownloaded();
    }

    public function test_only_import_permission_opens_it(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(EmployeeImport::class)->call('start')->assertSet('open', false)
            ->set('csv', self::HEAD."\nLN-0901,Tan Wei Ming,weiming@ln.test,,Dev,Junior 2,Back End,,,Permanent,Probation,2026-11-01,")
            ->call('validateCsv')->call('import');
        $this->assertNull(User::where('name', 'Tan Wei Ming')->first());
    }
}
