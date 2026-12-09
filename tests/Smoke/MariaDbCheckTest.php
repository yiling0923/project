<?php

namespace Tests\Smoke;

use App\Livewire\Bell;
use App\Livewire\CampaignPage;
use App\Livewire\Clients;
use App\Livewire\NewCampaign;
use App\Livewire\NewProject;
use App\Livewire\ProjectMilestones;
use App\Livewire\RequirementsForm;
use App\Livewire\TaskList;
use App\Livewire\Templates;
use App\Livewire\WorkLinks;
use App\Livewire\WorkList;
use App\Livewire\WorkPrerequisites;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\LibraryFeature;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use App\Support\Waiting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Go-live check on a COPY of the local MariaDB (database "pms_check"), 2026-11-22.
 * Every test runs inside a transaction that is rolled back, so even the copy is left as it was.
 * It refuses to run on any other database. Run:
 *   DB_CONNECTION=mariadb DB_DATABASE=pms_check php artisan test tests/Smoke
 */
class MariaDbCheckTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mariadb' || DB::getDatabaseName() !== 'pms_check') {
            $this->markTestSkipped('Only runs on the MariaDB copy "pms_check".');
        }
        Storage::fake('local');
        Waiting::forget();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    /** Every page, for every kind of account: nothing may crash (500). */
    public function test_every_page_opens_for_every_role(): void
    {
        $urls = collect(config('pms.built'))->values()->unique()->map(fn ($r) => route($r))->all();
        $urls[] = route('profile.edit');
        foreach (Project::pluck('id') as $id) {
            foreach (['overview', 'milestones', 'tasks', 'activity'] as $tab) {
                $urls[] = route('project', [\App\Models\Project::findOrFail($id), $tab]);
            }
        }
        foreach (Task::pluck('id') as $id) {
            $urls[] = route('my-tasks.task', \App\Models\Task::findOrFail($id));
        }
        $bad = [];
        foreach (['tang', 'ahfa', 'leon.ong', 'gan.siong.yi', 'joe.ho', 'gary', 'ivan', 'aaron.tan', 'orchid.minhanh'] as $who) {
            $u = $this->user($who);
            foreach ($urls as $url) {
                Waiting::forget();
                $s = $this->actingAs($u)->get($url)->getStatusCode();
                if ($s >= 500) {
                    $bad[] = "{$who} {$url} → {$s}";
                }
            }
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_project_open_confirm_plan_and_work(): void
    {
        $joe = $this->user('joe.ho');
        $gan = $this->user('gan.siong.yi');
        $gary = $this->user('gary');
        $tpl = ProjectTemplate::firstOrFail();
        $client = Client::firstOrFail();
        $this->actingAs($joe);
        Livewire::test(NewProject::class)->call('start')->assertSet('open', true)
            ->set('f.name', 'Go-live check project')->set('f.client', $client->name)
            ->set('roles.pics', [(string) $gan->id])->set('f.tpl', (string) $tpl->id)
            ->set('rqKind', 'link')->set('rqUrl', 'https://www.figma.com/design/check')->call('addReq')
            ->call('create')->assertHasNoErrors();
        $p = Project::where('name', 'Go-live check project')->firstOrFail();
        $this->assertSame(3, $p->stage);   // started by itself
        $this->assertGreaterThan(0, $p->milestones()->count());
        foreach (['overview', 'milestones', 'tasks', 'activity'] as $tab) {
            $this->get(route('project', [$p, $tab]))->assertOk();
        }

        // Gan is told he was chosen as the PIC (nothing to confirm: the project already started)
        $this->actingAs($gan);
        $this->assertNotContains('Confirm project: Go-live check project', collect(Waiting::for($gan))->pluck('title')->all());

        // links, prerequisites, a milestone and a task
        $this->actingAs($joe);
        Livewire::test(WorkLinks::class, ['type' => 'project', 'wid' => $p->id])->call('openLink', 'staging')
            ->set('f.url', 'https://staging.example.com')->call('saveLink')->assertSet('modal', null);
        Livewire::test(WorkPrerequisites::class, ['type' => 'project', 'wid' => $p->id])->call('openEdit')
            ->set('f.item', 'Server access')->set('f.owner', 'ext')->call('save')->assertSet('modal', null);
        $c = Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('openMilestone')
            ->set('f.name', 'Go-live check milestone')->set('f.due', $p->end_date->toDateString())->call('saveMilestone')->assertSet('modal', null);
        $m = Milestone::where('name', 'Go-live check milestone')->firstOrFail();
        $c->call('openTask', $m->id)->set('f.name', 'Go-live check task')->call('pickAdd', 'who', (string) $gary->id)
            ->set('f.due', $m->due_date->toDateString())->call('saveTask')->assertSet('modal', null);
        $t = Task::where('name', 'Go-live check task')->firstOrFail();

        // Gary works on it: the first update starts it, then submit; Joe accepts
        $this->actingAs($gary);
        $this->get(route('my-tasks.task', $t))->assertOk()->assertSee('wire:key="ov-view-'.$t->id.'"', false);
        $g = Livewire::test(TaskList::class, ['scope' => 'mine']);
        $g->call('open', 'update', $t->id)->set('f.pct', 60)->set('f.note', 'Most of the work is done')->call('save');
        $g->call('open', 'submit', $t->id)->set('f.note', 'Finished and tested')->set('f.links', 'https://example.test/pr/1')->call('save');
        $this->assertSame('In review', $t->fresh()->status->value);
        $this->actingAs($joe);
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'accept', $t->id)->call('save');
        $this->assertSame('Done', $t->fresh()->status->value);

        // the Work list, its export and the Overview still work with the new project
        Livewire::test(WorkList::class)->set('q', 'Go-live check')->assertSee('Go-live check project')->call('sortBy', 'name')->call('export');
        $this->get('/overview')->assertOk()->assertSee('Go-live check project');
    }

    public function test_campaign_wizard_brand_task_steps_and_client_form(): void
    {
        $joe = $this->user('joe.ho');
        $ivan = $this->user('ivan');
        $brands = Brand::with('client')->orderBy('id')->take(2)->get();
        $this->assertCount(2, $brands, 'Needs at least 2 brands.');
        $this->actingAs($joe);
        $w = Livewire::test(NewCampaign::class)->call('start')->set('f.name', 'Go-live check campaign')->call('go', 1);
        foreach ($brands as $b) {
            $w->call('toggleBrand', (string) $b->id, true)
                ->set("mdates.{$b->id}.ld", today()->addDays(20)->toDateString())->set("mdates.{$b->id}.dd", today()->addDays(15)->toDateString());
        }
        $feature = LibraryFeature::whereNull('archived_on')->value('name');
        $w->call('go', 1)->assertSet('step', 2)->call('toggleFeat', $feature, true)->call('go', 1)->assertSet('step', 3)
            ->call('go', 1)->assertSet('step', 4)->call('create');
        $c = Campaign::where('name', 'Go-live check campaign')->firstOrFail();
        $this->assertSame(2, $c->rollouts()->count());
        foreach (['overview', 'grid', 'activity'] as $tab) {
            $this->get(route('campaign', [$c, $tab]))->assertOk();
        }
        $this->get(route('templates'))->assertOk();

        // brand task: people → In progress → Client testing → client approves → Scheduled → Live
        $r = $c->rollouts()->where('brand_id', $brands[0]->id)->firstOrFail();
        $p = Livewire::test(CampaignPage::class, ['campaign' => $c])->call('viewRoll', $r->id)
            ->call('goNext')->call('pickAdd', 'who', (string) $ivan->id)->call('saveEditRoll');
        $this->assertSame('In progress', $r->fresh()->stage);
        Livewire::test(RequirementsForm::class, ['rollout' => $r])->set('f.objective', 'Check that the form saves on MariaDB')->call('save');
        $this->assertSame(1, $r->requirements()->count());
        $p->call('goNext')->set('f.url', 'https://staging.example.com/check')->call('saveTesting');
        $this->assertSame('Client testing', $r->fresh()->stage);

        $pic = User::whereHas('clientContact', fn ($q) => $q->where('client_id', $brands[0]->client_id))->where('is_active', true)->first();
        if ($pic) {
            $this->actingAs($pic)->get('/portal')->assertOk()->assertSee($r->title);   // client Dashboard: "Ready for you to test"
            $this->get(route('requirements', $r))->assertOk();
            Livewire::test(RequirementsForm::class, ['rollout' => $r])->call('approve');
            $this->assertNotNull($r->fresh()->client_ok_at);
            Waiting::forget();
            $this->assertContains("Schedule go-live: {$r->title} · {$brands[0]->label()}", collect(Waiting::for($joe))->pluck('title')->all());
        }
        $this->actingAs($joe);
        $p->call('goNext')->set('f.d', today()->addDays(20)->toDateString())->set('f.t', '10:00')->call('saveSchedule');
        $this->assertSame('Scheduled', $r->fresh()->stage);
        $p->call('goNext');
        $this->assertSame('Live', $r->fresh()->stage);

        // grid actions, bulk, the bell, Overview and Clients
        $p->call('setTab', 'grid')->call('openAddFeature')->set('f.name', 'Go-live check feature')->set('f.ms', [(string) $brands[1]->id])->call('saveFeature')->assertSet('modal', null);
        $other = $c->rollouts()->where('stage', 'To do')->pluck('id')->all();
        $p->call('toggleSelecting')->set('sel', $other)->call('openBulk', 'hold')->set('f.note', 'Waiting for the client')->call('saveBulk');
        $this->actingAs($ivan);
        Livewire::test(Bell::class)->call('refreshList')->assertSee('Notifications')->call('markAllRead');
        $this->get('/overview')->assertOk();
        $this->actingAs($this->user('tang'));
        $this->get(route('clients'))->assertOk()->assertSee('Go-live check campaign');
        Livewire::test(Clients::class)->call('openDomains', $brands[0]->id)->call('openRemoveBrand')->assertSet('modal', 'brand-used');
    }

    public function test_templates_and_clients_admin(): void
    {
        $this->actingAs($this->user('tang'));
        Livewire::test(Templates::class)->call('newPre')->set('f.name', 'Go-live check list')->set('f.desc', 'Check')
            ->set('f.items', "DNS access\nBackup plan")->call('savePre')->assertSet('modal', null)
            ->call('openFeature')->set('f.name', 'Go-live check feature')->call('saveFeature')->assertSet('modal', null);
        $c = Livewire::test(Clients::class)->call('newClient')->set('f.name', 'Go-live Check Sdn Bhd')->call('saveClient')->assertSet('modal', null);
        $client = Client::where('name', 'Go-live Check Sdn Bhd')->firstOrFail();
        $c->call('openBrand', $client->id)->set('f.brand', 'GoCheck')->set('f.region', 'MY')->call('saveBrand')->assertSet('modal', null);
        $this->assertTrue(Brand::where('name', 'GoCheck')->exists());
    }
}
