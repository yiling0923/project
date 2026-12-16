<?php

namespace Tests\Feature;

use App\Livewire\ClientWork;
use App\Livewire\ProjectPage;
use App\Livewire\TaskList;
use App\Livewire\WorkList;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A refresh stays on the tab the person was on: the tab is kept in the address (?tab=), owner 2026-12-16. */
class TabRefreshTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    public function test_project_page_opens_the_tab_from_the_address(): void
    {
        $this->actingAs(User::where('username', 'tang')->firstOrFail());
        $p = Project::firstOrFail();
        Livewire::withQueryParams(['tab' => 'milestones'])->test(ProjectPage::class, ['project' => $p])->assertSet('tab', 'milestones');
        Livewire::withQueryParams(['tab' => 'nonsense'])->test(ProjectPage::class, ['project' => $p])->assertSet('tab', 'overview');
        Livewire::test(ProjectPage::class, ['project' => $p, 'tab' => 'tasks'])->assertSet('tab', 'tasks');
    }

    public function test_lists_keep_their_tab_and_ignore_a_wrong_one(): void
    {
        $this->actingAs(User::where('username', 'tang')->firstOrFail());
        Livewire::withQueryParams(['tab' => 'campaign'])->test(WorkList::class)->assertSet('tab', 'campaign');
        Livewire::withQueryParams(['tab' => 'nonsense'])->test(WorkList::class)->assertSet('tab', 'all');
        Livewire::withQueryParams(['tt' => 'overdue'])->test(TaskList::class)->assertSet('tab', 'overdue');
        Livewire::withQueryParams(['tt' => 'nonsense'])->test(TaskList::class)->assertSet('tab', 'all');
    }
}
