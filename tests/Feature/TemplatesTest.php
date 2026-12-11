<?php

namespace Tests\Feature;

use App\Livewire\Templates;
use App\Models\LibraryFeature;
use App\Models\PrerequisiteTemplate;
use App\Models\ProjectTemplate;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Company › Templates (mock js/templates.js), 2026-11-22. */
class TemplatesTest extends TestCase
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

    public function test_page_shows_the_three_lists_and_only_managers_get_buttons(): void
    {
        $this->actingAs($this->user('joe.ho'))->get('/templates')->assertOk()
            ->assertSee('Website build')->assertSee('6 milestones')->assertSee('about 138h')->assertSee('Archive')   // the tabs: one section at a time
            ->assertSee("Livewire.dispatch('template-new')", false);
        $this->get('/templates?tab=pre')->assertSee('Website / app launch');
        $this->get('/templates?tab=features')->assertSee('Lucky Spin');   // one "New" in the page head (2026-11-24)
        // Head of Dept sees the page but cannot change templates (Manage templates is CEO, GM, Product Team)
        $this->actingAs($this->user('gan.siong.yi'))->get('/templates')->assertOk()->assertSee('Website build')
            ->assertDontSee("Livewire.dispatch('template-new')", false)->assertDontSee('Rename');
        $this->actingAs($this->user('gary'))->get('/templates')->assertForbidden();
        $this->actingAs($this->user('tang'))->get('/overview')->assertSee(route('templates'), false);
    }

    /* New → Project template (pick a project → its Save as template) or Prerequisite template, like Projects & Campaigns (2026-11-24) */
    public function test_new_asks_project_or_prerequisite_template(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Livewire::test(Templates::class)->dispatch('template-new')->assertSet('modal', 'new')
            ->assertSee('What do you want to create?')->assertSee('Project template')->assertSee('Prerequisite template');

        $c->call('chooseNew', 'pre')->assertSet('modal', 'pre');                       // the existing prerequisite popup
        $c->call('openNew')->call('chooseNew', 'project')->assertSet('modal', 'pick')->assertSee('Pick a project to copy');
        $p = \App\Models\Project::where('name', 'Client website rebuild')->firstOrFail();

        // picking a project asks for the name right here — no jump to the project page (2026-11-24)
        $c->call('pickSource', $p->id)->assertSet('modal', 'fromProject')->assertSee('Save as a template')->assertSee($p->name);
        $c->call('saveFromProject')->assertSet('err', 'Fill in "Template name".');
        $c->set('f.name', 'Website build')->set('f.desc', 'Copy')->call('saveFromProject')->assertSet('err', 'A template with this name already exists.');
        $c->set('f.name', 'Client site v2')->set('f.desc', 'A client website like the rebuild')->call('saveFromProject')->assertSet('modal', null);
        $t = ProjectTemplate::where('name', 'Client site v2')->firstOrFail();
        $this->assertCount($p->milestones()->count(), $t->milestones);
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Saved as a template']);

        // people who cannot manage templates get nothing
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(Templates::class)->dispatch('template-new')->assertSet('modal', null);
    }

    public function test_rename_project_template(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $t = ProjectTemplate::where('name', 'Mobile app')->firstOrFail();
        Livewire::test(Templates::class)->call('openRename', $t->id)->call('saveRename')->assertSet('err', 'Nothing was changed.')
            ->set('f.name', 'website BUILD')->call('saveRename')->assertSet('err', 'A template with this name already exists.')
            ->set('f.name', 'Mobile app (iOS + Android)')->call('saveRename')->assertSet('modal', null);
        $this->assertSame('Mobile app (iOS + Android)', $t->fresh()->name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Template renamed', 'item' => 'Template: Mobile app (iOS + Android)', 'detail' => 'Mobile app → Mobile app (iOS + Android)']);
    }

    public function test_new_and_edit_prerequisite_template(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Livewire::test(Templates::class)->call('newPre')->assertSet('modal', 'pre')
            ->set('f.name', 'Server move')->set('f.desc', 'Before moving a site')->set('f.items', " \n ")->call('savePre')->assertSet('err', 'Add at least one item.')
            ->set('f.items', "DNS access\n  DNS access \nBackup plan\n")->call('savePre')->assertSet('modal', null);
        $t = PrerequisiteTemplate::where('name', 'Server move')->firstOrFail();
        $this->assertSame(['DNS access', 'Backup plan'], $t->items);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Template created', 'item' => 'Template: Server move', 'detail' => '2 items']);

        $c->call('openPre', $t->id)->set('f.items', "DNS access\nBackup plan\nRollback plan")->call('savePre');
        $this->assertCount(3, $t->fresh()->items);
    }

    public function test_archive_needs_a_reason_and_restore(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $t = PrerequisiteTemplate::where('name', 'Campaign launch')->firstOrFail();
        $c = Livewire::test(Templates::class)->call('openArchive', 'q', $t->id)->call('archive')->assertSet('err', 'Fill in "Reason".')
            ->set('f.reason', 'Replaced by the new checklist')->call('archive')->assertSet('modal', null);
        $this->assertNotNull($t->fresh()->archived_on);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Template archived', 'detail' => 'prerequisite template · Replaced by the new checklist']);
        $c->assertSee('Archived')->set('tab', 'archived')->assertSee('Replaced by the new checklist');

        $c->call('openRestore', 'q', $t->id)->assertSet('modal', 'restore')->call('restore');
        $this->assertNull($t->fresh()->archived_on);
    }

    public function test_campaign_features(): void
    {
        $this->actingAs($this->user('joe.ho'));
        $c = Livewire::test(Templates::class)->set('tab', 'features')->call('openFeature')->set('f.name', 'lucky spin')->call('saveFeature')->assertSet('err', 'This feature is already in the list.')
            ->set('f.name', 'Lucky Draw')->call('saveFeature')->assertSet('modal', null);
        $x = LibraryFeature::where('name', 'Lucky Draw')->firstOrFail();
        $c->call('openFeature', $x->id)->set('f.name', 'Lucky Draw 2')->call('saveFeature');
        $this->assertSame('Lucky Draw 2', $x->fresh()->name);
        $c->call('openFeatureArchive', $x->id)->call('archiveFeature');
        $this->assertNotNull($x->fresh()->archived_on);
        $c->assertSee('Archived (1)')->call('restoreFeature', $x->id);
        $this->assertNull($x->fresh()->archived_on);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Feature restored', 'item' => 'Template: Lucky Draw 2']);

        // no right: nothing happens
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(Templates::class)->call('openFeatureArchive', $x->id)->assertSet('modal', null)->call('newPre')->assertSet('modal', null);
    }
}
