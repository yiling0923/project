<?php

namespace Tests\Feature;

use App\Livewire\EmployeeEdit;
use App\Livewire\ProjectMilestones;
use App\Models\Department;
use App\Models\Project;
use App\Models\Role;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Org;
use App\Support\People;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * System access (user 2026-11-24): an employee can also be System Admin and still work in their department. Only a
 * System Admin sets it. Pure admin logins (System Admin with no designation) stay off the staff lists.
 * The "System maintainer" role was taken away again the same day (migration 000006): System access is None or System Admin.
 */
class SystemAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function admin(): User
    {
        return User::where('username', 'tang')->firstOrFail();
    }

    private function addDax(string $sys = 'sysadmin')
    {
        $wp = Department::where('name', 'WordPress')->value('id');

        return Livewire::test(EmployeeEdit::class)
            ->set('f.name', 'Low Chon Wai')->set('f.username', 'dax')->set('f.email', 'dax@ln.test')->set('f.title', 'WordPress Developer')
            ->set('f.lv', 'S1')->set('f.dept', (string) $wp)->set('f.sys', $sys)->call('save');
    }

    public function test_the_maintainer_role_is_gone(): void
    {
        $this->assertFalse(Role::where('key', 'maint')->exists());
        $this->assertSame(['' => 'None', 'sysadmin' => 'System Admin'], EmployeeEdit::SYS);

        // an old "maint" value from the form is refused
        $this->actingAs($this->admin());
        $this->addDax('maint')->assertHasErrors(['f.sys' => 'Pick the system access from the list.']);
        $this->assertFalse(User::where('username', 'dax')->exists());
        $this->get(route('employees.create'))->assertOk();
        Livewire::test(EmployeeEdit::class)->assertSee('System Access')->assertDontSee('System maintainer');
        $this->get(route('access-roles'))->assertOk()->assertDontSee('System maintainer');
    }

    public function test_system_admin_who_works_in_wordpress_can_go_back_to_none(): void
    {
        $this->actingAs($this->admin());
        $this->addDax()->assertHasNoErrors();
        $dax = User::where('username', 'dax')->firstOrFail();

        $this->assertSame('sysadmin', $dax->role->key);
        $this->assertSame('WordPress', $dax->employee->department->name);
        $this->assertTrue(Org::staff()->contains('id', $dax->id));          // has a designation → in Teams, Org chart, Assign to
        $this->assertFalse(Org::staff()->contains('id', $this->admin()->id));   // the pure admin login (no designation) is not
        $this->assertDatabaseHas('security_logs', ['user_id' => $dax->id, 'event' => 'access_role_changed']);

        // a crown does not take the system role away
        $team = Team::where('department_id', $dax->employee->department_id)->firstOrFail();
        TeamMember::updateOrCreate(['user_id' => $dax->id], ['team_id' => $team->id, 'is_lead' => true]);
        People::syncLeadRoles([$dax->id]);
        $this->assertSame('sysadmin', $dax->fresh('role')->role->key);

        // back to None: their normal role again (crowned → Team lead)
        Livewire::test(EmployeeEdit::class, ['user' => $dax])->set('f.sys', '')->call('save')->assertHasNoErrors();
        $this->assertSame('head', $dax->fresh('role')->role->key);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Access role changed', 'detail' => 'System access: System Admin → None']);
    }

    /* System Admin does project work like before: tang is also a PIC (user 2026-11-24). */
    public function test_system_admin_does_project_work(): void
    {
        $admin = $this->admin();
        foreach (['open', 'editwork', 'links', 'assign', 'plan', 'delwork', 'tpl', 'org'] as $k) {
            $this->assertSame(1, $admin->actionLevel($k), "System Admin: {$k}");
        }
        $this->assertTrue($admin->hasPermission('manage_all_projects'));

        $this->actingAs($admin);
        $this->get('/work')->assertSee("Livewire.dispatch('work-new')", false);
        $p = Project::where('name', 'Client website rebuild')->firstOrFail();
        $this->assertTrue(Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->instance()->canPlan());
    }

    public function test_only_a_system_admin_sets_system_access(): void
    {
        $gm = User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail();
        $this->actingAs($gm);
        $this->addDax('sysadmin')->assertHasNoErrors();   // the field is ignored for them
        $this->assertSame('staff', User::where('username', 'dax')->firstOrFail()->role->key);
        $this->get(route('employees.create'))->assertDontSee('System access');
    }

    public function test_no_change_to_your_own_access_and_never_lose_the_last_system_admin(): void
    {
        $this->actingAs($this->admin());
        $this->addDax('sysadmin');
        $dax = User::where('username', 'dax')->firstOrFail();

        // tang makes himself a real employee first so he can be edited (as he will be: Senior 2 in WordPress)
        $this->admin()->employee->forceFill(['level' => 'S2', 'department_id' => Department::where('name', 'WordPress')->value('id')])->save();
        Livewire::test(EmployeeEdit::class, ['user' => $this->admin()])->set('f.sys', '')->call('save')
            ->assertHasErrors(['f.sys' => 'You cannot change your own system access.']);

        // with two System Admins one can be taken off; the last one cannot
        Livewire::test(EmployeeEdit::class, ['user' => $dax])->set('f.sys', '')->call('save')->assertHasNoErrors();
        $this->assertFalse($dax->fresh()->isSystemAdmin());
        $this->actingAs($dax->fresh());
        $this->actingAs($this->admin());
        $this->assertSame(1, User::whereHas('role', fn ($r) => $r->where('key', 'sysadmin'))->count());
    }
}
