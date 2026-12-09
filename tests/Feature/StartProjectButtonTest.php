<?php

namespace Tests\Feature;

use App\Livewire\ProjectPage;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Header Start project (user 2026-11-25): any one of the PM / PIC / Designer presses it and the project starts. */
class StartProjectButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_press_from_the_pic_starts_the_project(): void
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->firstOrFail();
        $p->update(['stage' => 1, 'status' => 'active', 'is_archived' => false]);
        $p->members()->whereIn('role', ['pm', 'pic'])->update(['confirmation' => 'pending']);
        $p->update(['template_id' => \App\Models\ProjectTemplate::firstOrFail()->id]);
        $pic = User::findOrFail($p->roleIds('pic')[0]);

        $this->actingAs($pic);
        Livewire::test(ProjectPage::class, ['project' => $p->fresh()])->call('act', 'start')->assertSet('modal', 'confirm')->call('confirm')
            // the page head is sent again without Start project
            ->assertDispatched('head-actions', fn ($e, $params) => ! str_contains($params['html'], "act: 'start'"));
        $this->assertSame(3, $p->fresh()->stage);
    }
}
