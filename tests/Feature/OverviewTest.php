<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Overview page. */
class OverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    /* Bug 2026-11-24 ("Call to a member function getKey() on array"): someone on a campaign but on no project crashed
       Overview, because the empty project list stayed an Eloquent collection and the campaign cards were merged into it. */
    public function test_overview_opens_for_someone_with_campaigns_but_no_projects(): void
    {
        $angie = User::where('username', 'angie')->firstOrFail();
        $c = Campaign::firstOrFail();
        ProjectMember::where('user_id', $angie->id)->delete();
        Task::where('assignee_id', $angie->id)->delete();
        $c->members()->updateOrCreate(['user_id' => $angie->id], ['role' => 'pm', 'confirmation' => 'accepted']);

        $this->actingAs($angie)->get('/overview')->assertOk()->assertSee($c->name);
    }

    public function test_overview_opens_for_someone_with_nothing_at_all(): void
    {
        $gary = User::where('username', 'gary')->firstOrFail();
        ProjectMember::where('user_id', $gary->id)->delete();
        Task::where('assignee_id', $gary->id)->delete();

        $this->actingAs($gary)->get('/overview')->assertOk();
    }
}
