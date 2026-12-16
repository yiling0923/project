<?php

namespace Tests\Feature;

use App\Livewire\NewProject;
use App\Models\Project;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** New project (user 2026-12-09): four steps, several PMs / PICs / Designers, the PIC's team, it starts by itself. */
class NewProjectStepsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_the_form_says_company_and_walks_through_four_steps(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $joe = $this->user('joe.ho');
        $gan = $this->user('gan.siong.yi');
        $this->actingAs($joe);

        $c = Livewire::test(NewProject::class)->call('start')->assertSet('step', 1)->assertSee('Company')->assertDontSee('Start project')
            ->call('next')->assertSet('step', 1)->assertSet('err', 'Fill in "Project Name".')
            ->set('f.name', 'Steps project')->call('next')->assertSet('step', 2)->assertSet('err', null)
            ->set('roles.pics', [])->call('next')->assertSet('step', 2)->assertSet('err', 'Pick at least one PIC in People & Roles.')
            ->set('roles.pics', [(string) $gan->id])->call('next')->assertSet('step', 3)
            ->call('next')->assertSet('step', 4)->assertSee('Prerequisites to Prepare')->assertSee('must all be Done before the project moves to Testing', false)
            ->call('back')->assertSet('step', 3);
        $c->call('back')->call('back')->assertSet('step', 1);
    }

    public function test_a_deadline_in_the_past_is_refused(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs($this->user('joe.ho'));
        Livewire::test(NewProject::class)->call('start')->set('f.name', 'Late project')
            ->set('f.start', today()->subDays(10)->toDateString())->set('f.end', today()->subDays(2)->toDateString())
            ->call('next')->assertSet('step', 1)->assertSet('err', 'The deadline cannot be in the past.')
            ->set('f.end', today()->addDays(20)->toDateString())->call('next')->assertSet('step', 2)->assertSet('err', null);   // a start in the past is fine
    }

    public function test_more_than_one_pm_pic_and_designer_can_be_chosen_and_the_pics_team_is_ticked(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $joe = $this->user('joe.ho');
        $ee = $this->user('ee.xin');
        $gan = $this->user('gan.siong.yi');
        $rex = $this->user('rex');
        $gary = $this->user('gary');
        $ivan = $this->user('ivan');
        $designer = $this->user('designer.a');
        // Gan's group: Gan, Gary and Rex. Ivan is somebody else.
        TeamMember::whereIn('user_id', [$gan->id, $gary->id, $rex->id])->delete();
        $team = Team::create(['name' => 'Back End Squad', 'department_id' => $gan->employee->department_id]);
        foreach ([$gan, $gary, $rex] as $u) {
            TeamMember::create(['team_id' => $team->id, 'user_id' => $u->id]);
        }
        $this->actingAs($joe);

        $c = Livewire::test(NewProject::class)->call('start')->set('f.name', 'Team project')->call('next')
            ->set('roles.pms', [(string) $joe->id, (string) $ee->id])->set('roles.pics', [(string) $gan->id, (string) $rex->id])->set('roles.designers', [(string) $designer->id])
            ->call('next')->assertSet('step', 3);
        $this->assertSame([], $c->get('members'));                                // nothing is ticked for you
        $this->assertNotContains((string) $gan->id, $c->get('members'));          // the PICs themselves already have a role
        $this->assertNotContains((string) $rex->id, $c->get('members'));
        $this->assertNotContains((string) $ivan->id, $c->get('members'));
        $c->set('members', [(string) $gary->id, (string) $ivan->id])->call('next')->call('create');   // Ivan is ticked on purpose to prove he is ignored

        $p = Project::where('name', 'Team project')->firstOrFail();
        $this->assertEqualsCanonicalizing([$joe->id, $ee->id], $p->roleIds('pm'));
        $this->assertEqualsCanonicalizing([$gan->id, $rex->id], $p->roleIds('pic'));
        $this->assertSame([$designer->id], $p->roleIds('designer'));
        $this->assertSame([$gary->id], $p->roleIds('member'));   // only the PIC's team can be members: Ivan is not in it, so he is left out
        // somebody chosen as a PIC is never also a member
        $this->assertSame(1, $p->members()->where('user_id', $gan->id)->count());
    }

    public function test_the_project_starts_by_itself_and_prerequisites_do_not_hold_it(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $joe = $this->user('joe.ho');
        $gan = $this->user('gan.siong.yi');
        $this->actingAs($joe);

        Livewire::test(NewProject::class)->call('start')->set('f.name', 'Auto start')->call('next')->set('roles.pics', [(string) $gan->id])
            ->call('next')->call('next')->call('addPre', 'Buy the domain')->call('create');
        $p = Project::where('name', 'Auto start')->firstOrFail();
        $this->assertSame(3, $p->stage);                                    // Planning at once
        $this->assertGreaterThan(0, $p->prerequisites()->where('status', '!=', 'Done')->count());   // still open, the project is running
        $this->assertSame(0, $p->members()->where('confirmation', 'pending')->count());
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Started']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $gan->id, 'title' => 'You were chosen as a PIC', 'link_type' => 'project']);
        // no Start project button for anybody on it
        $this->actingAs($gan);
        $this->assertNull($p->fresh('members')->pendingFor($gan));
        $this->get(route('project', $p))->assertOk()->assertDontSee('Start project');
    }

    public function test_requirements_show_only_an_add_button_until_it_is_pressed(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs($this->user('joe.ho'));
        Livewire::test(NewProject::class)->call('start')->set('step', 4)
            ->assertSee('Add Requirement')->assertDontSee('Add to Requirements')->assertSet('rqOpen', false)
            ->set('rqOpen', true)->assertSee('Add to Requirements')->assertSee('Note')
            ->set('rqUrl', 'https://www.figma.com/design/abc')->call('addReq')->assertSet('rqOpen', false)->assertSee('figma.com');
    }

    public function test_projects_still_waiting_to_start_are_started_by_the_migration(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->update(['stage' => 1, 'status' => 'active', 'is_archived' => false]);
        $p->members()->whereIn('role', ['pm', 'pic'])->update(['confirmation' => 'pending']);

        (include base_path('database/migrations/2026_12_09_000001_start_waiting_projects.php'))->up();

        $this->assertSame(3, $p->fresh()->stage);
        $this->assertSame(0, $p->members()->whereIn('role', ['pm', 'pic'])->where('confirmation', '!=', 'accepted')->count());
    }

    public function test_the_steps_at_the_top_can_be_clicked(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs($this->user('joe.ho'));
        $c = Livewire::test(NewProject::class)->call('start')->call('goTo', 3)->assertSet('step', 1);   // Details are not filled in: stays and shows why
        $this->assertNotEmpty($c->get('err'));
        $c->call('goTo', 1)->assertSet('step', 1);
    }
}
