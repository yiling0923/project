<?php

namespace Tests\Feature;

use App\Livewire\OrgChart;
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

    public function test_org_chart_board_and_export_is_audited(): void
    {
        TeamMember::where('user_id', $this->user('gary')->id)->delete();
        $gan = $this->user('gan.siong.yi');
        \App\Models\Department::whereKey($gan->employee->department_id)->update(['head_id' => $gan->id]);
        $this->actingAs($this->user('gary'))->get('/org-chart')->assertOk()
            ->assertSee('Ah Fa')->assertSee('Every reporting line in one view')->assertSee('Reset View')->assertSee('Download')
            ->assertSee('Head of Department')->assertDontSee('Not in a group')->assertDontSee('Reporting lines')
            // team leads get a crown from their team; no "Team lead" pill
            ->assertDontSee('<span class="pic">Team lead</span>', false)
            ->assertSee('<span class="crown" data-tip="Team Lead"', false);

        $this->actingAs($this->user('tang'));
        $c = Livewire::test(OrgChart::class)->assertSeeHtml('id="oc-fit"')->assertSeeHtml('class="oc-hod"')->assertSee('PDF (A4 Landscape)');
        $html = $c->html();
        $this->assertSame(1, substr_count($html, '>Ah Fa<'));             // everyone once (the CEO is in the top box only)
        $this->assertSame(1, substr_count($html, '>Gary<'));
        // the head of a department sits in the highlighted row, not twice
        $this->assertSame(1, substr_count($html, '>'.$gan->name.'<'));
        $c->call('logExport', 'png')->call('logExport', 'exe');
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'Export org chart')->count());
    }
}
