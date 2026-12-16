<?php

namespace Tests\Feature;

use App\Livewire\CampaignPage;
use App\Models\Campaign;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GridTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_grid_cell_lists_its_tasks_and_a_shared_task_shows_in_every_brand(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs(\App\Models\User::where('username', 'joe.ho')->firstOrFail());
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $r = $c->rollouts()->get()->first();
        $r->feature->tasks()->create(['rollout_id' => null, 'name' => 'Shared artwork zz', 'description' => 'x', 'due_date' => '2027-01-05', 'created_by' => 1]);
        $r->feature->tasks()->create(['rollout_id' => $r->id, 'name' => 'Own task zz', 'description' => 'x', 'due_date' => '2027-01-05', 'created_by' => 1]);
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid'])->assertSee('Shared artwork zz')->assertSee('Own task zz');
    }
}
