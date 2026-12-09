<?php

namespace Tests\Feature;

use App\Livewire\Teams;
use App\Models\Role;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\People;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Access roles: CEO, GM, Product Team, Team lead, Partner, Staff (user 2026-11-24). Head of Dept is only a position;
 * the Team lead role follows the crown in People › Teams.
 */
class TeamLeadRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function gm(): User
    {
        return User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail();
    }

    private function role(User $u): string
    {
        return $u->fresh('role')->role->key;
    }

    public function test_the_role_is_called_team_lead(): void
    {
        $this->assertSame('Team lead', Role::where('key', 'head')->value('name'));
        $this->assertFalse(Role::where('name', 'Head of Dept')->exists());
    }

    public function test_crown_on_gives_team_lead_crown_off_gives_staff(): void
    {
        $m = TeamMember::with('user.employee', 'team')->where('is_lead', false)
            ->whereHas('user.role', fn ($r) => $r->where('key', 'staff'))
            ->whereHas('user.employee', fn ($e) => $e->whereNotIn('level', ['IN', 'J1', 'J2']))->firstOrFail();
        $u = $m->user;
        $this->actingAs($this->gm());

        Livewire::test(Teams::class)->call('toggleLead', $m->team_id, $u->id);
        $this->assertSame('head', $this->role($u));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Access role changed', 'item' => $u->name, 'detail' => 'Staff → Team lead (team lead crown)']);

        Livewire::test(Teams::class)->call('toggleLead', $m->team_id, $u->id);
        $this->assertSame('staff', $this->role($u));
    }

    public function test_a_head_of_dept_can_wear_the_crown_and_other_roles_never_change(): void
    {
        $hod = User::where('username', 'gan.siong.yi')->firstOrFail();   // position Head of Back End
        $team = Team::whereHas('department', fn ($d) => $d->where('name', 'Back End'))->firstOrFail();
        TeamMember::updateOrCreate(['user_id' => $hod->id], ['team_id' => $team->id, 'is_lead' => true]);
        People::syncLeadRoles([$hod->id]);
        $this->assertSame('head', $this->role($hod));

        $gm = $this->gm();   // GM in a group with a crown stays GM
        TeamMember::updateOrCreate(['user_id' => $gm->id], ['team_id' => $team->id, 'is_lead' => true]);
        People::syncLeadRoles([$gm->id]);
        $this->assertSame('gm', $this->role($gm));
    }

    public function test_deleting_a_group_takes_the_crown_and_the_role(): void
    {
        $lead = TeamMember::with('user', 'team')->where('is_lead', true)->whereHas('team', fn ($t) => $t->where('is_locked', false))
            ->whereHas('user.role', fn ($r) => $r->whereIn('key', ['staff', 'head']))->firstOrFail();
        People::syncLeadRoles([$lead->user_id]);
        $this->assertSame('head', $this->role($lead->user));

        $this->actingAs($this->gm());
        Livewire::test(Teams::class)->call('askDelete', $lead->team_id)->call('deleteTeam');
        $this->assertSame('staff', $this->role($lead->user));
    }

    public function test_new_head_of_dept_starts_as_staff_until_crowned(): void
    {
        $this->assertSame('staff', People::roleKeyFor('HEAD', 'Back End'));
        $this->assertSame('prod', People::roleKeyFor('HEAD', 'Product Team'));
        $this->assertSame('gm', People::roleKeyFor('GM', null));
    }
}
