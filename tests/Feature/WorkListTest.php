<?php

namespace Tests\Feature;

use App\Livewire\NewProject;
use App\Livewire\WorkList;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Work › Projects & Campaigns list + New project (mock js/work-list.js, project-new.js), 2026-11-22. */
class WorkListTest extends TestCase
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

    private function project(string $name): Project
    {
        return Project::where('name', $name)->firstOrFail();
    }

    public function test_list_shows_what_each_person_may_see(): void
    {
        $this->actingAs($this->user('leon.ong'))->get('/work')->assertOk()
            ->assertSee('Client website rebuild')->assertSee('Mobile app phase 2')->assertSee('PRJ-001')->assertSee('Open projects')->assertSee("Livewire.dispatch('work-new')", false);
        // System Admin sees all the work and opens projects too, like before (user 2026-11-24)
        $this->actingAs($this->user('tang'))->get('/work')->assertOk()->assertSee('Client website rebuild')->assertSee("Livewire.dispatch('work-new')", false);
        // Staff: only work they are on (Only their own)
        $gary = $this->user('gary');
        $rows = Livewire::actingAs($gary)->test(WorkList::class)->instance()->rows;
        $this->assertTrue($rows->every(fn ($r) => $r['x']->tasks->contains(fn ($t) => $t->assignee_id === $gary->id || $t->reviewer_id === $gary->id)));
        $this->actingAs($gary)->get('/work')->assertOk()->assertDontSee('Select all on this page');   // no bulk bar for Staff
        $this->actingAs($this->user('orchid.minhanh'))->get('/work')->assertForbidden();
        $this->actingAs($this->user('tang'))->get('/overview')->assertSee(route('work'), false);
    }

    public function test_tabs_cards_search_and_sort(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(WorkList::class)->call('setTab', 'hold');
        $this->assertTrue($c->instance()->list->every(fn ($r) => $r['x']->status === 'paused'));
        $c->call('setTab', 'all')->set('q', 'booking');
        $this->assertSame(['Booking integration'], $c->instance()->list->pluck('name')->all());
        $c->set('q', '')->call('setCard', 'confirm');
        $this->assertTrue($c->instance()->list->every(fn ($r) => $r['x']->stage === 1));
        $c->call('setCard', 'confirm')->assertSet('card', '')->call('sortBy', 'name')->assertSet('sort', 'name')->call('sortBy', 'name')->assertSet('dir', -1);
        $c->call('export', false)->assertFileDownloaded();
        $this->assertDatabaseHas('audit_logs', ['action' => 'Export projects and campaigns']);
    }

    /* Start project (user 2026-11-25): any one of its PM / PIC / Designer starts it; nobody waits for the others, no decline */
    public function test_one_person_starts_the_project_and_the_team_is_told(): void
    {
        $joe = $this->user('joe.ho');
        $p = Project::whereHas('members', fn ($m) => $m->where('user_id', $joe->id)->where('confirmation', 'pending'))->firstOrFail();
        $this->assertTrue($p->members()->where('user_id', '!=', $joe->id)->whereIn('role', ['pm', 'pic'])->where('confirmation', 'pending')->exists()
            || $p->members()->where('user_id', '!=', $joe->id)->exists());
        $p->update(['template_id' => \App\Models\ProjectTemplate::firstOrFail()->id]);   // planned: every stage has a milestone
        $this->actingAs($joe);
        Livewire::test(WorkList::class)->assertSee('waiting to start')->assertSee('Start project')->assertDontSee('Decline')
            ->call('openConfirm', 'p'.$p->id)->assertSet('modal', 'confirm')->assertSee('Start '.$p->name.'?')->call('confirm')->assertSet('modal', null);
        $p->refresh()->load('members');
        $this->assertSame(3, $p->stage);   // Planning
        $this->assertFalse($p->members->whereIn('role', ['pm', 'pic'])->contains(fn ($m) => $m->confirmation !== 'accepted'));
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Started']);
        $other = $p->members->whereIn('role', ['pm', 'pic', 'designer'])->first(fn ($m) => $m->user_id !== $joe->id);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $other->user_id, 'title' => 'Joe Ho started '.$p->name]);
        $this->assertNull($p->pendingFor($joe));   // only once
    }

    public function test_hold_restart_features_archive_restore_and_delete(): void
    {
        $this->actingAs($this->user('ahfa'));
        $p = $this->project('Client website rebuild');
        $k = 'p'.$p->id;
        $c = Livewire::test(WorkList::class)->call('openStatus', 'hold', $k)->assertSet('modal', 'hold')
            ->call('hold')->assertSet('err', 'Fill in "Why is it being paused?".')
            ->set('f.cat', 'Team capacity')->set('f.note', 'Two people on leave')->call('hold')->assertSet('modal', null);
        $this->assertSame('paused', $p->fresh()->status);
        $this->assertGreaterThan(0, UserNotification::where('title', 'On hold: Client website rebuild')->count());

        $c->call('openStatus', 'restart', $k)->call('restart');
        $this->assertSame('active', $p->fresh()->status);
        $c->call('openStatus', 'feat', $k)->call('finishFeatures');
        $this->assertNotNull($p->fresh()->features_done_on);
        $c->call('openStatus', 'undo', $k)->call('undoFeatures');
        $this->assertNull($p->fresh()->features_done_on);

        $c->call('openStatus', 'archive', $k)->set('f.cat', 'Client cancelled')->set('f.note', 'Budget cut')->call('archive');
        $this->assertTrue($p->fresh()->is_archived);
        $this->assertSame('cancelled', $p->fresh()->status);
        $c->call('setTab', 'arch');
        $this->assertSame([$k], $c->instance()->list->pluck('key')->all());

        $c->call('openStatus', 'restore', $k);
        $stale = $c->instance()->staleDates($p->fresh());   // dates that passed while it was archived are set again first (user 2026-11-25)
        if ($stale) {
            $c->call('restore')->assertSet('err', 'Set a new date for every item in the list.');
            $this->assertTrue($p->fresh()->is_archived);
            foreach ($stale as $r) {
                $c->set('f.dates.'.$r['key'], today()->toDateString());
            }
        }
        $c->call('restore');
        $this->assertSame('active', $p->fresh()->status);

        // delete only from the Archive, with the name typed
        $c->call('openStatus', 'archive', $k)->set('f.cat', 'Client cancelled')->set('f.note', 'Gone')->call('archive');
        $c->call('openDelete', $k)->assertSet('modal', 'delete')->set('f.reason', 'Mistake')->set('f.confirm', 'client website rebuild')->call('delete')
            ->assertSet('err', 'Type "Client website rebuild" exactly to confirm.')->set('f.confirm', 'Client website rebuild')->call('delete');
        $this->assertNull(Project::find($p->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Deleted permanently', 'item' => 'Project: Client website rebuild', 'detail' => 'Mistake']);
    }

    public function test_bulk_hold_skips_what_cannot_change_and_staff_cannot(): void
    {
        $this->actingAs($this->user('ahfa'));
        $keys = Project::pluck('id')->map(fn ($id) => 'p'.$id)->all();
        Livewire::test(WorkList::class)->set('sel', $keys)->call('openStatus', 'hold')->assertSet('modal', 'hold')
            ->set('f.cat', 'Team capacity')->set('f.note', 'Year end')->call('hold');
        $this->assertSame(0, Project::where('status', 'active')->count());

        $this->actingAs($this->user('gary'));
        Livewire::test(WorkList::class)->call('openStatus', 'archive', $keys[0])->assertSet('modal', null);
    }

    public function test_edit_needs_a_reason(): void
    {
        $this->actingAs($this->user('ahfa'));
        $p = $this->project('Mobile app phase 2');
        $ee = $this->user('ee.xin');
        $c = Livewire::test(WorkList::class)->call('openEdit', 'p'.$p->id)->assertSet('modal', 'edit')
            ->call('saveEdit')->assertSet('err', 'Fill in "Reason for the change".')
            ->set('f.reason', 'More hands')->call('saveEdit')->assertSet('err', 'Nothing was changed.')
            ->call('pickAdd', 'pms', (string) $ee->id)->set('f.pri', 'urgent')->call('saveEdit')->assertSet('modal', null);
        $p->refresh()->load('members');
        $this->assertSame('urgent', $p->priority);
        // started projects never go back to waiting: someone added later is simply on it (user 2026-11-25)
        $this->assertSame($p->stage === 1 ? 'pending' : 'accepted', $p->members->where('user_id', $ee->id)->firstWhere('role', 'pm')->confirmation);
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Edited', 'reason' => 'More hands']);
    }

    public function test_new_project_with_template_prerequisites_and_requirements(): void
    {
        Storage::fake('local');
        $joe = $this->user('joe.ho');
        $gan = $this->user('gan.siong.yi');
        $this->actingAs($joe);
        $tpl = ProjectTemplate::where('name', 'Website build')->firstOrFail();
        $c = Livewire::test(NewProject::class)->call('start')->assertSet('open', true)->assertSet('roles.pms', [(string) $joe->id])
            ->set('f.name', 'Client website rebuild')->call('create')->assertSet('err', 'A project with this name already exists.')
            ->set('f.name', 'Clinic Booking Platform')->set('f.client', 'orchid lane holdings')
            ->assertSet('roles.pics', [(string) $joe->id])->set('roles.pics', [])->call('create')->assertSet('err', 'Pick at least one PIC in People & Roles.')
            ->set('roles.pics', [(string) $gan->id])->set('f.tpl', (string) $tpl->id)
            ->set('rqKind', 'link')->set('rqUrl', 'http://figma.com/x')->call('addReq')->assertSet('rqErr', 'Enter a full link that starts with https://')
            ->set('rqUrl', 'https://www.figma.com/design/abc')->set('rqNote', 'Homepage')->call('addReq')
            ->set('rqKind', 'file')->set('rqFile', UploadedFile::fake()->create('api.pdf', 120, 'application/pdf'))->call('addReq')
            ->call('removePre', 4)->call('addPre', 'Third-party API keys')
            ->call('create');
        $p = $this->project('Clinic Booking Platform');
        $c->assertRedirect(route('project', $p));
        $this->assertSame('Orchid Lane Holdings', $p->client->name);
        $this->assertSame(3, $p->stage);   // it starts by itself (user 2026-12-09): Planning at once, nobody confirms
        $this->assertSame(0, $p->members()->where('confirmation', 'pending')->count());
        $this->assertSame(['Back End'], $p->departments);
        $this->assertSame(5, $p->prerequisites()->count());
        $this->assertSame($joe->id, $p->prerequisites()->first()->owner_id);
        $this->assertSame(2, $p->requirements()->count());
        Storage::disk('local')->assertExists($p->requirements()->where('kind', 'file')->value('file_path'));
        $this->assertSame(6, $p->milestones()->count());
        $this->assertSame($tpl->id, $p->template_id);
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Template applied']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $gan->id, 'title' => 'You were chosen as a PIC', 'link_type' => 'project']);
        $this->actingAs($joe)->get(route('project', $p))->assertOk()->assertSee('Clinic Booking Platform');

        // Staff cannot open projects
        $this->actingAs($this->user('gary'));
        Livewire::test(NewProject::class)->call('start')->assertSet('open', false);
        $this->assertSame(0, DB::table('projects')->where('name', 'like', 'x%')->count());
    }
}
