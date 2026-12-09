<?php

namespace Tests\Feature;

use App\Livewire\Designations;
use App\Models\AuditLog;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use App\Support\DataPackage;
use App\Support\Notify;
use App\Support\Org;
use App\Support\People;
use App\Support\WorkPeople;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Designations live in the database with their own rules (user 2026-12-01: "not hard-coded, could be added into db"). */
class DesignationLadderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs(User::where('username', 'tang')->firstOrFail());
    }

    private function user(string $u): User
    {
        return User::where('username', $u)->with('employee', 'teamMember')->firstOrFail();
    }

    public function test_the_migration_keeps_todays_ladder_and_rules(): void
    {
        $this->assertSame(['CEO', 'GM', 'HEAD', 'S2', 'S1', 'J2', 'J1', 'IN'], array_keys(User::levels()));
        $this->assertSame(['CEO', 'GM', 'HEAD', 'S2', 'S1'], Designation::codes('can_lead'));
        $this->assertSame(['HEAD', 'S2', 'S1'], Designation::codes('reported_to'));
        $this->assertSame(['CEO', 'GM'], Designation::codes('company_wide'));
        $this->assertSame(['CEO', 'GM', 'HEAD'], Designation::codes('top_only'));
        $this->assertSame(['CEO' => 5, 'GM' => 3, 'HEAD' => 2], Designation::ladder()->map->escalate_days->filter()->all());
        $this->assertSame('ceo', People::roleKeyFor('CEO', 'C-Level'));
        $this->assertSame('staff', People::roleKeyFor('HEAD', 'Back End'));
        $this->assertSame('prod', People::roleKeyFor('S1', 'Product Team'));
    }

    public function test_add_move_and_use_a_new_designation(): void
    {
        $c = Livewire::test(Designations::class)->call('openAdd')
            ->set('name', 'Principal Engineer')->set('f.track', 'Individual Contributor')
            ->set('f.can_lead', true)->set('f.reported_to', true)->set('f.can_be_pic', true)->set('f.escalate_days', '4')
            ->call('save')->assertSet('modal', null);
        $d = Designation::where('name', 'Principal Engineer')->firstOrFail();
        $this->assertSame('PRIENG', $d->code);
        $this->assertSame('PRIENG', array_key_last(User::levels()));   // added at the bottom
        $this->assertSame('Designation added', AuditLog::latest('id')->value('action'));

        // move it up until it is right under Head of Dept
        foreach (range(1, 5) as $_) {
            $c->call('move', 'PRIENG', -1);
        }
        Designation::flush();
        $this->assertSame(['CEO', 'GM', 'HEAD', 'PRIENG', 'S2', 'S1', 'J2', 'J1', 'IN'], array_keys(User::levels()));
        $this->assertSame(range(1, 9), Designation::orderBy('rank')->pluck('rank')->all());

        // give it to someone: the rules follow the row
        Employee::where('user_id', $this->user('gary')->id)->update(['level' => 'PRIENG']);
        $gary = $this->user('gary');
        $this->assertTrue(Org::canLead($gary));
        $this->assertTrue(WorkPeople::picOptions()->pluck('id')->contains($gary->id));
        $chris = $this->user('chris');   // same department, can report to Gary now
        $this->assertTrue(People::reportOptions(Org::staff(), $chris->id, $chris->employee->department_id, false)->pluck('id')->contains($gary->id));
        $this->get(route('employees.lv', 'PRIENG'))->assertOk()->assertSee('Gary');
        $this->get('/designations')->assertOk()->assertSee('Principal Engineer')->assertSee('Escalate after 4 d');
    }

    public function test_changing_a_rule_changes_what_people_may_do(): void
    {
        $rex = $this->user('rex');   // Senior 2
        $this->assertTrue(Org::canLead($rex));
        Livewire::test(Designations::class)->call('openEdit', 'S2')->set('f.can_lead', false)->set('f.can_be_pic', false)->call('save');
        $this->assertFalse(Org::canLead($this->user('rex')));
        $this->assertFalse(WorkPeople::picOptions()->pluck('id')->contains($rex->id));
        $a = AuditLog::latest('id')->first();
        $this->assertSame(['Designation updated', 'Senior 2', 'Can lead a team: on → off; Can be PIC: on → off'], [$a->action, $a->item, $a->detail]);

        // project news: the GM gets everything, the CEO only "completed"; give "all" to Head of Dept too
        $heads = User::whereHas('employee', fn ($e) => $e->where('level', 'HEAD'))->pluck('id')->all();
        $this->assertSame([], array_intersect($heads, Notify::news(['all'])));
        Livewire::test(Designations::class)->call('openEdit', 'HEAD')->set('f.project_news', 'all')->call('save');
        $this->assertNotEmpty($heads);
        $this->assertSame([], array_diff($heads, Notify::news(['all'])));   // every Head of Dept now gets all project news
    }

    public function test_drag_and_drop_reorders(): void
    {
        $this->get('/designations')->assertSee('wire:sort="sortTo"', false)->assertSee('wire:sort="sortFromLadder"', false)->assertSee('wire:sort:handle', false);

        // table: drag Senior 1 to the top (position 0)
        Livewire::test(Designations::class)->call('sortTo', 'S1', 0);
        Designation::flush();
        $this->assertSame(['S1', 'CEO', 'GM', 'HEAD', 'S2', 'J2', 'J1', 'IN'], array_keys(User::levels()));
        $this->assertSame('To the top, above CEO', AuditLog::latest('id')->value('detail'));

        // ladder card lists the rungs lowest first: position 0 there = the bottom of the ladder
        Livewire::test(Designations::class)->call('sortFromLadder', 'S1', 0);
        Designation::flush();
        $this->assertSame('S1', array_key_last(User::levels()));
        Livewire::test(Designations::class)->call('sortTo', 'S1', 4);
        Designation::flush();
        $this->assertSame(['CEO', 'GM', 'HEAD', 'S2', 'S1', 'J2', 'J1', 'IN'], array_keys(User::levels()));   // back where it was
        $this->assertSame('Between Senior 2 and Junior 2', AuditLog::latest('id')->value('detail'));
        $this->assertSame(range(1, 8), Designation::orderBy('rank')->pluck('rank')->all());

        // people who only look cannot drag
        $this->actingAs(User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail());
        $this->get('/designations')->assertDontSee('wire:sort="sortTo"', false);
        Livewire::test(Designations::class)->call('sortTo', 'IN', 0);
        Designation::flush();
        $this->assertSame('IN', array_key_last(User::levels()));
    }

    public function test_checks_and_delete(): void
    {
        $c = Livewire::test(Designations::class);
        $c->call('openAdd')->set('name', 'senior 1')->call('save')->assertSet('err', 'Another designation already has this name.');
        $c->call('openEdit', 'GM')->set('f.company_wide', false)->call('save')->assertSet('err', null);   // the CEO is still company-wide
        $c->call('openEdit', 'CEO')->set('f.company_wide', false)->call('save')->assertSet('err', 'At least one designation must stay company-wide: team leads report to it.');
        $c->call('openEdit', 'S1')->set('f.escalate_days', '99')->call('save')->assertSet('err', '"Escalate after" must be 1 to 30 working days, or empty.');

        $c->call('openDelete', 'S2')->call('delete')->assertSee('employees have this designation');
        $this->assertNotNull(Designation::of('S2'));

        $c->call('closeModal')->call('openAdd')->set('name', 'Trainee')->set('f.track', 'Entry')->call('save');
        $c->call('openDelete', 'TRA')->call('delete')->assertSet('modal', null);
        Designation::flush();
        $this->assertNull(Designation::of('TRA'));
        $this->assertSame('Designation deleted', AuditLog::latest('id')->value('action'));

        // others can look, not change
        $this->actingAs(User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail());
        Livewire::test(Designations::class)->call('openAdd')->assertSet('modal', null)->assertDontSee('Add designation');
    }

    public function test_designations_travel_with_the_data_export(): void
    {
        Livewire::test(Designations::class)->call('openAdd')->set('name', 'Principal Engineer')->set('f.can_lead', true)->call('save');
        Employee::where('user_id', $this->user('gary')->id)->update(['level' => 'PRIENG']);
        $pkg = json_decode(json_encode(app(DataPackage::class)->export()), true);
        $this->assertSame('PRIENG', collect($pkg['sections']['designations'])->last()['code']);

        // a new system without it: the import brings the designation back, then the employee who has it
        Employee::where('level', 'PRIENG')->update(['level' => 'J2']);
        Designation::where('code', 'PRIENG')->delete();
        $r = app(DataPackage::class)->import($pkg);
        $this->assertSame([], $r['errors']);
        Designation::flush();
        $this->assertTrue((bool) Designation::of('PRIENG')?->can_lead);
        $this->assertSame('PRIENG', $this->user('gary')->employee->level);

        // a version 1 file (only renamed names) still imports
        $old = $pkg;
        $old['version'] = 1;
        $old['sections'] = ['designations' => ['S2' => 'Lead Engineer']];
        [$read] = DataPackage::read(json_encode($old));
        $this->assertSame([], app(DataPackage::class)->import($read)['errors']);
        Designation::flush();
        $this->assertSame('Lead Engineer', User::levelName('S2'));
        $this->assertTrue(Designation::of('S2')->can_lead);   // rules untouched
    }
}
