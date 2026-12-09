<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\Rollout;
use App\Models\Task;
use App\Models\TaskExtension;
use App\Models\User;
use App\Support\ProjectStages;
use Database\Seeders\PmsDemoSeeder;
use Database\Seeders\ShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The showcase data (user 2026-11-25): replaces projects and campaigns only, and shows every feature. */
class ShowcaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_work_only_and_covers_every_feature(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $users = User::count();
        $this->seed(ShowcaseSeeder::class);
        $this->assertSame($users, User::count());   // people untouched
        $this->assertFalse(Project::where('name', 'Client website rebuild')->exists());   // old work gone

        $this->assertSame(8, Project::count());
        $this->assertSame(2, Campaign::count());
        $bar = Project::all()->map(fn ($p) => $p->status === 'paused' ? 'hold' : ($p->stage === 1 ? 'wait' : Project::BAR[$p->barIndex()]))->sort()->values()->all();
        $this->assertEqualsCanonicalizing(['wait', 'Preparation', 'Foundation', 'Features', 'Integration', 'Testing', 'Launch and close', 'hold'], $bar);

        $this->assertTrue(Task::whereNotNull('blocked_since')->exists());                       // 🚩
        $this->assertTrue(Task::where('status', TaskStatus::Rework)->where('rework_count', 2)->exists());
        $this->assertTrue(Task::where('status', TaskStatus::InReview)->exists());
        $this->assertTrue(Task::get()->contains(fn ($t) => $t->isOverdue()));
        $this->assertTrue(Task::get()->contains(fn ($t) => $t->daysLeft() === 0 && $t->status === TaskStatus::NotStarted));
        $this->assertTrue(TaskExtension::where('status', 'Pending')->exists());
        $this->assertTrue(TaskExtension::where('status', 'Approved')->exists());
        $this->assertTrue(Task::whereNotNull('group_key')->exists());
        $this->assertNotNull(ProjectStages::early(Project::where('name', 'EU9 VN Affiliate Dashboard')->first()));   // Bring forward shows
        $this->assertTrue(ProjectStages::allMilestonesDone(Project::where('name', 'DJ8 Website Relaunch')->first()));   // Close project shows
        $this->assertEqualsCanonicalizing(Rollout::STAGES, Rollout::distinct()->pluck('stage')->all());   // every brand task stage

        // every page opens
        $this->actingAs(User::where('name', 'Joe Ho')->first());
        $this->get('/work')->assertOk();
        foreach (Project::all() as $p) {
            foreach (['overview', 'milestones', 'tasks', 'activity'] as $tab) {
                $this->get(route('project', [$p, $tab]))->assertOk();
            }
        }
        foreach (Campaign::all() as $c) {
            foreach (['overview', 'grid', 'activity'] as $tab) {
                $this->get(route('campaign', [$c, $tab]))->assertOk();
            }
        }
        $this->get('/overview')->assertOk();
        $this->get('/my-tasks')->assertOk();
    }
}
