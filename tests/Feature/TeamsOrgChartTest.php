<?php

namespace Tests\Feature;

use App\Livewire\OrgChart;
use App\Livewire\Teams;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** People › Teams and Organization Chart (mock js/org.js), 2026-11-22. */
class TeamsOrgChartTest extends TestCase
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

    private function named(string $name): User
    {
        return User::where('name', $name)->firstOrFail();
    }

    private function team(string $name): Team
    {
        return Team::where('name', $name)->firstOrFail();
    }

    public function test_everyone_with_the_page_sees_the_groups_but_only_managers_change_them(): void
    {
        $this->actingAs($this->user('tang'))->get('/teams')->assertOk()->assertSee('Back End')->assertSee('Fixed group')->assertSee('New group')->assertSee('Edit group');
        $this->actingAs($this->user('gary'))->get('/teams')->assertOk()->assertSee('Back End')->assertDontSee('New group')->assertDontSee('Edit group');
        // Head of Dept (Back End): only groups in their own department
        $html = $this->actingAs($this->user('gan.siong.yi'))->get('/teams')->assertOk()->assertSee('New group')->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Edit group"'));
        // the sidebar now opens the real pages
        $this->actingAs($this->user('tang'))->get('/overview')->assertSee(route('teams'), false)->assertSee(route('org-chart'), false);
    }

    public function test_team_lead_toggle_follows_the_rules(): void
    {
        $this->actingAs($this->user('tang'));
        $t = $this->team('Back End');
        $chris = $this->named('Chris');   // Senior 2
        $gary = $this->user('gary');      // Junior 2

        Livewire::test(Teams::class)->call('toggleLead', $t->id, $chris->id);
        $this->assertTrue(TeamMember::where('user_id', $chris->id)->value('is_lead'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Team lead added', 'item' => 'Back End', 'detail' => 'Chris']);

        Livewire::test(Teams::class)->call('toggleLead', $t->id, $gary->id)->assertDispatched('toast');
        $this->assertFalse(TeamMember::where('user_id', $gary->id)->value('is_lead'));   // juniors cannot be team leads

        // Product Team is fixed
        $p = $this->team('Product Team');
        $joe = $this->named('Joe Ho');
        $before = TeamMember::where('user_id', $joe->id)->value('is_lead');
        Livewire::test(Teams::class)->call('toggleLead', $p->id, $joe->id)->call('askDelete', $p->id)->assertSet('modal', null)->call('openEdit', $p->id)->assertSet('modal', null);
        $this->assertSame($before, TeamMember::where('user_id', $joe->id)->value('is_lead'));
    }

    public function test_remove_member_and_delete_group_ask_first(): void
    {
        $this->actingAs($this->user('tang'));
        $t = $this->team('Back End');
        $gary = $this->user('gary');
        Livewire::test(Teams::class)->call('askRemove', $t->id, $gary->id)->assertSet('modal', 'rm')->assertSee('Remove Gary from Back End?')->call('removeMember');
        $this->assertNull(TeamMember::where('user_id', $gary->id)->first());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Removed from group', 'detail' => 'Gary']);

        $n = TeamMember::where('team_id', $t->id)->count();
        Livewire::test(Teams::class)->call('askDelete', $t->id)->assertSee('Delete Back End?')->call('deleteTeam');
        $this->assertNull(Team::find($t->id));
        $this->assertSame(0, TeamMember::where('team_id', $t->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'Group deleted', 'item' => 'Back End', 'detail' => "{$n} members"]);
        $this->assertNotNull($gary->fresh());   // people stay employed
    }

    public function test_new_group_moves_people_sets_leads_and_reporting(): void
    {
        $this->actingAs($this->user('tang'));
        $back = (string) $this->user('gary')->employee->department_id;
        $chris = $this->named('Chris');
        $gary = $this->user('gary');
        $rex = $this->named('Rex');

        $c = Livewire::test(Teams::class)->call('newGroup')->assertSet('modal', 'edit')
            ->set('dept', $back)->set('name', '  Payments   squad ')
            ->set('leads', [(string) $chris->id])                     // ticking Team lead also ticks In group
            ->assertSet('members', [(string) $chris->id])
            ->set('members', [(string) $chris->id, (string) $gary->id])
            ->set("reps.u{$gary->id}", (string) $chris->id)
            ->call('save')->assertSet('modal', null);

        $t = $this->team('Payments squad');
        $this->assertSame((string) $back, (string) $t->department_id);
        $this->assertTrue(TeamMember::where('user_id', $chris->id)->where('team_id', $t->id)->value('is_lead'));
        $this->assertSame($t->id, TeamMember::where('user_id', $gary->id)->value('team_id'));   // moved out of Back End
        $this->assertSame($chris->id, $gary->employee->fresh()->reports_to_id);
        $log = DB::table('audit_logs')->where('action', 'Group added')->value('detail');
        $this->assertStringContainsString('2 members · leads: Chris · reporting changed for Gary · moved in:', $log);

        // Reports to rule (2026-11-24): a team lead (Rex) reports only to the GM / CEO — a junior is not offered
        $c->call('openEdit', $t->id)->set("reps.u{$rex->id}", (string) $gary->id)->call('save');
        $this->assertSame('Pick who Rex reports to from the list.', $c->get('err'));
        $this->assertNotSame($gary->id, $rex->employee->fresh()->reports_to_id);

        // a loop is still refused: two seniors reporting to each other
        $yu = $this->named('Yu Hang');
        $adam = $this->named('Adam Lai');
        $c->call('openEdit', $t->id)->set("reps.u{$yu->id}", (string) $adam->id)->set("reps.u{$adam->id}", (string) $yu->id)->call('save');
        $this->assertStringContainsString('that would make a loop', $c->get('err'));
    }

    /* Reports to (user 2026-11-24): crowned people + seniors of the department; GM / CEO only for a team lead or when no crown */
    public function test_reports_to_follows_department_crowns_and_seniors(): void
    {
        $staff = \App\Support\Org::staff();
        $gary = $this->user('gary');
        $dept = $gary->employee->department_id;   // Back End: has crowned team leads
        $names = fn ($c) => $c->pluck('name')->all();

        $opts = \App\Support\People::reportOptions($staff, $gary->id, $dept, false);
        $this->assertNotEmpty($opts);
        foreach ($opts as $o) {
            $this->assertTrue($o->employee->department_id === $dept && ($o->teamMember?->is_lead || in_array($o->employee->level, ['HEAD', 'S2', 'S1'], true)), $o->name.' should not be offered');
        }
        $this->assertNotContains('Ah Fa', $names($opts));   // the CEO is not offered while the department has a crown

        // a team lead: only the GM and the CEO
        $lead = $this->named('Rex');
        $this->assertEqualsCanonicalizing(['GM', 'CEO'], \App\Support\People::reportOptions($staff, $lead->id, $dept, true)->map(fn ($u) => $u->employee->level)->all());

        // a department with no crown: its seniors + GM + CEO
        TeamMember::whereIn('user_id', $staff->where('employee.department_id', $dept)->pluck('id'))->update(['is_lead' => false]);
        $levels = \App\Support\People::reportOptions(\App\Support\Org::staff(), $gary->id, $dept, false)->map(fn ($u) => $u->employee->level)->unique()->all();
        $this->assertContains('GM', $levels);
        $this->assertContains('CEO', $levels);
        $this->assertNotContains('J1', $levels);
        $this->assertNotContains('IN', $levels);
    }

    public function test_group_form_checks(): void
    {
        $this->actingAs($this->user('tang'));
        $back = (string) $this->user('gary')->employee->department_id;
        $c = Livewire::test(Teams::class)->call('newGroup')->set('dept', $back);
        $c->set('name', '')->call('save')->assertSet('err', 'Fill in "Group name".');
        $c->set('name', 'product team')->call('save')->assertSet('err', 'Product Team is fixed and cannot be made again.');
        $c->set('name', 'back end')->call('save')->assertSet('err', 'There is already a group called back end.');
        $c->set('name', 'Juniors')->set('members', [(string) $this->user('gary')->id])->set('leads', [(string) $this->user('gary')->id])->call('save');
        $this->assertStringContainsString('cannot be a team lead', $c->get('err'));
        $this->assertNull(Team::where('name', 'Juniors')->first());

        // a Head of Dept only works in their own department
        $this->actingAs($this->user('gan.siong.yi'));
        $front = (string) $this->user('ivan')->employee->department_id;
        Livewire::test(Teams::class)->call('newGroup')->set('dept', $front)->set('name', 'FE side')->call('save')
            ->assertSet('err', 'You can only change groups in your own department.');
        Livewire::test(Teams::class)->call('openEdit', $this->team('FE Developer')->id)->assertSet('modal', null);
        // staff cannot open the form at all
        $this->actingAs($this->user('gary'));
        Livewire::test(Teams::class)->call('newGroup')->assertSet('modal', null);
    }

    public function test_org_chart_both_views_and_export_is_audited(): void
    {
        TeamMember::where('user_id', $this->user('gary')->id)->delete();
        $this->actingAs($this->user('gary'))->get('/org-chart')->assertOk()
            ->assertSee('Chief Executive Officer')->assertSee('Not in a group')->assertSee('departments')
            // 2026-11-24: no "Head of department" box and no "Team lead" pill; team leads get a crown from their group
            ->assertDontSee('Head of department')->assertDontSee('<span class="pic">Team lead</span>', false)
            ->assertSee('<span class="crown" data-tip="Team lead"', false);

        $this->actingAs($this->user('tang'));
        $c = Livewire::test(OrgChart::class)->call('show', 'tree')->assertSet('view', 'tree')
            ->assertSeeHtml('class="org-node"')->assertSeeHtml('class="org-stack"')->assertSee('Fit to width')->assertSee('PDF (A4 landscape)');
        $html = $c->html();
        $this->assertSame(1, substr_count($html, '>Ah Fa<'));             // everyone once
        $this->assertSame(1, substr_count($html, '>Gary<'));
        $c->call('logExport', 'png')->call('logExport', 'exe');
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'Export org chart')->count());
        $c->call('show', 'nonsense')->assertSet('view', 'dept');
    }
}
