<?php

namespace Tests\Feature;

use App\Livewire\Departments;
use App\Livewire\Designations;
use App\Livewire\Employees;
use App\Models\Department;
use App\Models\Project;
use App\Models\User;
use App\Support\Org;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Organization › Departments and Designations (Meridian mockup, user 2026-11-24). */
class OrganizationTest extends TestCase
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

    private function gm(): User
    {
        return User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail();
    }

    public function test_who_can_open_and_who_can_change(): void
    {
        $this->actingAs($this->user('tang'))->get('/departments')->assertOk()
            ->assertSee('Head of department')->assertSee('Groups (team leads)')->assertSee('Headcount')->assertSee('Back End')
            ->assertSee("Livewire.dispatch('dept-new')", false);
        $this->get('/designations')->assertOk()->assertSee('Level')->assertSee('Senior 2')->assertSee('L7');

        // the GM looks but does not change; staff do not open it
        $this->actingAs($this->gm())->get('/departments')->assertOk()->assertDontSee("Livewire.dispatch('dept-new')", false)->assertDontSee('Edit department');
        $this->actingAs($this->user('gary'))->get('/departments')->assertForbidden();
        $this->actingAs($this->user('gary'))->get('/designations')->assertForbidden();
        $this->actingAs($this->gm());
        Livewire::test(Departments::class)->call('openEdit', Department::first()->id)->assertSet('modal', null);
    }

    public function test_only_real_departments_with_type_head_groups_and_headcount(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Departments::class);
        $names = $c->get('departments')->pluck('name')->all();
        foreach (config('pms.not_org_departments') as $n) {
            $this->assertNotContains($n, $names);
        }
        $back = $c->get('departments')->firstWhere('name', 'Back End');
        $this->assertSame(Org::staff()->where('employee.department_id', $back->id)->count(), $c->get('headcount')[$back->id]);
        $c->assertSee('Back End · ');   // a group with its team leads
    }

    public function test_add_edit_rename_and_delete(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Departments::class)->dispatch('dept-new')->assertSet('modal', 'edit')
            ->set('f.name', 'Back End')->call('save')->assertSet('err', 'There is already a department with this name.')
            ->set('f.name', 'C-Level')->call('save')->assertSet('err', 'That name is kept for the system. Choose another.')
            ->set('f.name', 'QA Team')->set('f.kind', 'Support')->set('f.color', '#123abc')->call('save')->assertSet('modal', null);
        $qa = Department::where('name', 'QA Team')->firstOrFail();
        $this->assertSame(['Support', '#123abc'], [$qa->kind, $qa->color]);
        $this->assertSame('#123abc', Org::color('QA Team'));

        // rename: projects that list the department follow
        $back = Department::where('name', 'Back End')->firstOrFail();
        $p = Project::whereJsonContains('departments', 'Back End')->first();
        $head = Org::staff()->where('employee.department_id', $back->id)->first();
        $c->call('openEdit', $back->id)->set('f.name', 'Backend')->set('f.head', (string) $head->id)->call('save')->assertSet('modal', null);
        $this->assertSame($head->id, $back->fresh()->head_id);
        if ($p) {
            $this->assertContains('Backend', $p->fresh()->departments);
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'Department updated', 'item' => 'Backend']);

        // the head must work in the department
        $c->call('openEdit', $back->id)->set('f.head', (string) $this->user('tang')->id)->call('save')->assertSet('err', 'Pick the head from the people in this department.');

        // delete: not while people or groups are in it; an empty one goes
        $c->call('closeModal')->call('askDelete', $back->id)->assertSee('Cannot delete yet')->call('delete');
        $this->assertNotNull($back->fresh());
        $c->call('askDelete', $qa->id)->call('delete');
        $this->assertNull($qa->fresh());
    }

    public function test_view_members_opens_employees_filtered(): void
    {
        $this->actingAs($this->user('tang'));
        $back = Department::where('name', 'Back End')->firstOrFail();
        $this->get(route('employees.dept', $back))->assertOk();   // /employees/department/{uuid}, no ?query (2026-11-25)
        $this->get(route('employees.lv', 'S2'))->assertOk();
        $this->get('/employees/designation/NOPE')->assertNotFound();
        $this->assertSame((string) $back->id, Livewire::test(Employees::class, ['department' => $back])->get('fDept'));
        $this->assertSame('S2', Livewire::test(Employees::class, ['lv' => 'S2'])->get('fLv'));
    }

    public function test_designations_rename_only_and_the_name_shows_everywhere(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Designations::class);
        $this->assertSame(['CEO', 7], array_slice($c->get('rows')->first(), 0, 2));
        $this->assertSame(['IN', 0], array_slice($c->get('rows')->last(), 0, 2));

        $c->call('openRename', 'S2')->set('name', 'Senior 1')->call('save')->assertSet('err', 'Another designation already has this name.')
            ->set('name', 'Lead Engineer')->call('save')->assertSet('modal', null);
        \Illuminate\Support\Once::flush();
        $this->assertSame('Lead Engineer', User::levelName('S2'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Designation renamed', 'detail' => 'Senior 2 → Lead Engineer']);
        $this->get('/employees')->assertSee('Lead Engineer');           // shown on other pages too

        // the GM can look, not rename
        $this->actingAs($this->gm());
        Livewire::test(Designations::class)->call('openRename', 'S1')->assertSet('modal', null)->assertDontSee('Rename designation');
    }
}
