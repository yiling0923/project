<?php

namespace Tests\Feature;

use App\Livewire\ProjectPage;
use App\Livewire\WorkList;
use App\Livewire\WorkPrerequisites;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The owner of a prerequisite sees the project / campaign Overview only (user 2026-11-25); a Designer on the project sees it. */
class PrerequisiteOwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    /** An employee who is not on the team and has no task / brand task in it. */
    private function outsider(Project|Campaign $x, array $not = []): User
    {
        $busy = $x instanceof Project
            ? $x->tasks()->pluck('assignee_id')->merge($x->tasks()->pluck('reviewer_id'))
            : $x->rollouts()->with('people')->get()->flatMap(fn ($r) => $r->people->pluck('id'));
        $skip = $x->members->pluck('user_id')->merge($busy)->merge($not)->filter()->unique()->all();

        return User::where('account_type', 'employee')->where('is_active', true)->whereNotIn('id', $skip)
            ->whereHas('role', fn ($r) => $r->whereNotIn('key', ['ceo', 'gm', 'prod', 'partner', 'sysadmin']))
            ->whereHas('employee', fn ($e) => $e->where('level', '!=', 'HEAD'))->firstOrFail();
    }
    public function test_the_owner_sees_the_project_overview_only_and_can_mark_theirs_ready(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::with('members')->whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->prerequisites()->delete();
        $u = $this->outsider($p);
        $mine = $p->prerequisites()->create(['item' => 'API keys', 'owner_id' => $u->id, 'due_date' => today()->addDays(3), 'status' => 'Pending']);
        $other = $p->prerequisites()->create(['item' => 'Domain', 'owner_id' => null, 'owner_label' => 'External / client', 'due_date' => today()->addDays(3), 'status' => 'Pending']);
        $this->actingAs($u);

        $this->get(route('project', [$p, 'overview']))->assertOk()->assertSee('API keys');
        $this->get(route('project', $p))->assertOk()->assertDontSee('Milestones</button>', false);
        $this->get(route('project', [$p, 'milestones']))->assertNotFound();
        $this->get(route('project', [$p, 'tasks']))->assertNotFound();
        $this->get(route('project', [$p, 'activity']))->assertNotFound();
        Livewire::test(ProjectPage::class, ['project' => $p])->call('setTab', 'tasks')->assertSet('tab', 'overview');
        Livewire::test(WorkList::class)->assertSee($p->name);

        // their own item: ready; somebody else's: no
        Livewire::test(WorkPrerequisites::class, ['type' => 'project', 'wid' => $p->id])->call('toggle', $other->id)->call('toggle', $mine->id);
        $this->assertSame('Pending', $other->fresh()->status);
        $this->assertSame('Done', $mine->fresh()->status);
        // not an owner → no access at all
        $this->actingAs($this->outsider($p, [$u->id]));
        $this->get(route('project', $p))->assertNotFound();
    }

    public function test_the_same_for_a_campaign(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $c = Campaign::with('members')->firstOrFail();
        $c->prerequisites()->delete();
        $u = $this->outsider($c);
        $c->prerequisites()->create(['item' => 'Brand assets', 'owner_id' => $u->id, 'due_date' => today()->addDays(3), 'status' => 'Pending']);
        $this->actingAs($u);

        $this->get(route('campaign', [$c, 'overview']))->assertOk()->assertSee('Brand assets');
        $this->get(route('campaign', [$c, 'grid']))->assertNotFound();
        $this->get(route('campaign', [$c, 'activity']))->assertNotFound();
    }

    public function test_a_designer_on_the_project_sees_it(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::with('members')->firstOrFail();
        $u = $this->outsider($p);
        $this->actingAs($u);
        $this->get(route('project', $p))->assertNotFound();
        $p->members()->create(['user_id' => $u->id, 'role' => 'designer']);
        $this->get(route('project', $p->fresh()))->assertOk();
    }
}
