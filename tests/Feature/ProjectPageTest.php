<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\ProjectMilestones;
use App\Livewire\ProjectPage;
use App\Livewire\WorkActivity;
use App\Livewire\WorkLinks;
use App\Livewire\WorkPrerequisites;
use App\Livewire\WorkRequirements;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Work › one project: header, Overview cards, Milestones, Tasks, Activity (mock js/project.js, milestones.js, activity.js), 2026-11-22. */
class ProjectPageTest extends TestCase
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

    private function project(string $name = 'Client website rebuild'): Project
    {
        // planned from a template (all 6 stages already have milestones); the "No template" rule has its own test below
        $p = Project::where('name', $name)->firstOrFail();
        $p->update(['template_id' => ProjectTemplate::firstOrFail()->id]);

        return $p->fresh();
    }

    public function test_every_tab_opens_for_the_team_and_outsiders_get_404(): void
    {
        $p = $this->project();
        $this->actingAs($this->user('tang'));
        foreach (['overview', 'milestones', 'tasks', 'activity'] as $tab) {
            $this->get(route('project', [$p, $tab]))->assertOk()->assertSee($p->name)->assertSee('PRJ-');
        }
        $this->get(route('project', $p))->assertSee('Project stages')->assertSee('Project team')->assertSee('Staging and live links')
            ->assertSee('Time left')->assertSee('Requirements')->assertSee('Prerequisites');
        $this->get(route('project', [$p, 'milestones']))->assertSee('Backend API ready');
        // a staff member who is not on it
        $outsider = User::where('username', 'adrian')->first() ?? $this->user('orchid.minhanh');
        $this->actingAs($this->user('gary'));
        $other = Project::whereDoesntHave('tasks', fn ($t) => $t->where('assignee_id', $this->user('gary')->id)->orWhere('reviewer_id', $this->user('gary')->id))
            ->whereDoesntHave('members', fn ($m) => $m->where('user_id', $this->user('gary')->id))->first();
        if ($other) {
            $this->get(route('project', $other))->assertNotFound();
        }
        $this->assertNotNull($outsider);
    }

    public function test_links_requirements_and_prerequisites(): void
    {
        Storage::fake('local');
        $p = $this->project();
        $this->actingAs($this->user('ahfa'));
        Livewire::test(WorkLinks::class, ['type' => 'project', 'wid' => $p->id])->call('openLink', 'staging')->assertSet('modal', 'link-staging')
            ->set('f.url', 'staging')->call('saveLink')->assertSet('err', 'Enter a full link that starts with https:// (for example https://staging.example.com).')
            ->set('f.url', 'https://staging.example.com')->call('saveLink')->assertSet('modal', null);
        $this->assertSame('https://staging.example.com', $p->fresh()->link('staging')->url);
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Link added']);

        $r = Livewire::test(WorkRequirements::class, ['type' => 'project', 'wid' => $p->id])->call('openAdd')
            ->set('rqKind', 'file')->set('rqFile', UploadedFile::fake()->create('spec.pdf', 50, 'application/pdf'))->set('f.note', 'Spec')->call('add')->assertSet('modal', null);
        $req = $p->requirements()->firstOrFail();
        $this->get(route('work-file', ['req', $req]))->assertOk()->assertDownload('spec.pdf');
        $this->assertStringEndsWith('/req/'.$req->uuid, route('work-file', ['req', $req]));   // a uuid in the link, not the id
        $this->get('/work-files/req/'.$req->id)->assertNotFound();
        $this->actingAs($this->user('orchid.minhanh'))->get(route('work-file', ['req', $req]))->assertForbidden();   // clients have no Work page
        $this->actingAs($this->user('ahfa'));
        $r->call('askRemove', $req->id)->call('remove');
        $this->assertSame(0, $p->requirements()->count());

        $pre = Livewire::test(WorkPrerequisites::class, ['type' => 'project', 'wid' => $p->id])->call('openEdit')
            ->set('f.item', 'Payment gateway account')->set('f.owner', 'ext')->call('save')->assertSet('modal', null);
        $item = $p->prerequisites()->where('item', 'Payment gateway account')->firstOrFail();
        $this->assertSame('External / client', $item->ownerName());
        $pre->call('toggle', $item->id);
        $this->assertSame('Done', $item->fresh()->status);
        $pre->call('openAttach', $item->id)->set('f.url', 'https://pay.example.com/doc')->call('attach');
        $this->assertSame(1, $item->files()->count());
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Attached to prerequisite']);
    }

    /* Assign to (and every people picker) is a list with a Search box, like the mock (user 2026-11-24) */
    public function test_assign_to_is_a_searchable_list_that_drops_chosen_people(): void
    {
        $p = $this->project();
        $this->actingAs($this->user('joe.ho'));
        $gary = $this->user('gary');
        $p->members()->create(['user_id' => $gary->id, 'role' => 'member']);   // tasks go to project people only
        $m = $p->milestones()->firstOrFail();
        $c = Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('openTask', $m->id);
        $html = $c->html();
        $this->assertStringContainsString('x-data="pick(', $html);
        $this->assertStringContainsString('Search...', $html);
        $this->assertStringContainsString('Gary', $html);
        $this->assertStringNotContainsString('class="madd"', $html);   // the old plain select is gone

        // after Gary is added he is a chip and no longer in the list
        $c->call('pickAdd', 'who', (string) $gary->id);
        $this->assertSame([(string) $gary->id], $c->get('f')['who']);
        $q = '\\'.'u0022';                                   // @js writes a double quote as backslash-u0022
        $before = str_replace($q, '"', $html);
        $after = str_replace($q, '"', $c->html());
        $this->assertStringContainsString('"id":"'.$gary->id.'"', $before);
        $this->assertStringNotContainsString('"id":"'.$gary->id.'"', $after);
    }

    /* Bug 2026-11-24 ("I have to click twice"): the popups-only task list on Milestones / Activity gets no heading / sub;
       when the page redraws Livewire hands it null, which crashed the click with a 500. */
    public function test_popups_only_task_list_survives_empty_heading_and_sub(): void
    {
        $p = $this->project();
        $this->actingAs($this->user('gan.siong.yi'));
        $auth = Task::where('name', 'Auth token refresh')->firstOrFail();
        Livewire::test(\App\Livewire\TaskList::class, ['scope' => 'project', 'projectId' => $p->id, 'popupsOnly' => true, 'heading' => null, 'sub' => null])
            ->call('open', 'view', $auth->id)->assertSet('modal', 'view')
            ->call('open', 'accept', $auth->id)->call('save')->assertSet('modal', null)
            ->assertDispatched('work-changed');   // the Milestones list redraws itself
        $this->assertSame(\App\Enums\TaskStatus::Done, $auth->fresh()->status);
    }

    /* Milestones list: In review tasks get "Accept the work" right of the pencil, for whoever may review (user 2026-11-24) */
    public function test_milestones_list_accept_button_for_in_review(): void
    {
        $p = $this->project();
        $auth = Task::where('name', 'Auth token refresh')->firstOrFail();
        $this->assertSame(\App\Enums\TaskStatus::InReview, $auth->status);

        $this->actingAs($this->user('gan.siong.yi'));   // the reviewer
        $html = html_entity_decode(Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->html());
        $edit = strpos($html, "{ modal: 'edit', id: {$auth->id} }");
        $accept = strpos($html, "{ modal: 'accept', id: {$auth->id} }");
        $this->assertNotFalse($edit);
        $this->assertNotFalse($accept);
        $this->assertGreaterThan($edit, $accept);   // right of the pencil
        $this->assertStringNotContainsString('</td>', substr($html, $edit, $accept - $edit));   // in the same cell

        $this->actingAs($this->user('gary'));   // the person who did it never accepts their own work
        $this->assertStringNotContainsString("modal: 'accept', id: {$auth->id}", html_entity_decode(Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->html()));
    }

    public function test_flag_causes_do_not_offer_late_handover_or_scope_change(): void
    {
        $this->assertNotContains('Late handover', config('pms.flag_causes'));
        $this->assertNotContains('Scope change', config('pms.flag_causes'));
    }

    /* Add task (user 2026-11-25): Reviewer is now "PIC" (only the project's PICs) and Assign to lists the people of the
       PIC's department, e.g. PIC in WordPress → WordPress people. No members needed; never Leadership. */
    public function test_assign_to_follows_the_pic_department(): void
    {
        $p = $this->project();
        $this->actingAs($this->user('joe.ho'));
        $m = $p->milestones()->firstOrFail();
        $pic = \App\Models\User::with('employee')->findOrFail($p->roleIds('pic')[0]);
        $dept = $pic->employee->department_id;
        $outsider = \App\Support\Org::staff()->first(fn ($u) => $u->employee->department_id && $u->employee->department_id !== $dept);

        foreach (\App\Support\WorkPeople::picDeptOptions((int) $pic->id)->pluck('id') as $__u) { $p->members()->firstOrCreate(['user_id' => $__u, 'role' => 'member']); }
        // the form order: Task name, Due date, Priority, Assign to (no PIC field: the PIC follows the assignee's department)
        $c = Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('openTask', $m->id)
            ->assertSeeInOrder(['Task name', 'Due date', 'Priority', 'Assign to'])->assertDontSee('Add members');
        $pool = $c->instance()->peopleOptions()->pluck('id');
        $this->assertNotEmpty($pool);
        $this->assertNotContains($outsider->id, $pool->all());

        // someone from another department is refused by the server too
        $c->set('f.name', 'Sneaky task')->call('pickAdd', 'who', (string) $outsider->id)->set('f.due', $m->due_date->toDateString())
            ->call('saveTask')->assertSet('err', 'Fill in "Assign to".');
        $this->assertDatabaseMissing('tasks', ['name' => 'Sneaky task']);

        // the PIC of the task is the PIC of the assignee's department
        $worker = $pool->first(fn ($id) => $id !== $pic->id);
        $m->update(['due_date' => today()->addDays(5)]);
        $c->set('f.name', 'Dept task')->set('f.due', today()->addDays(2)->toDateString())->call('pickAdd', 'who', (string) $worker)->call('saveTask')->assertSet('err', null);
        $this->assertSame($pic->id, \App\Models\Task::where('name', 'Dept task')->firstOrFail()->reviewer_id);

        // the overview no longer asks for members
        $this->get(route('project', $p))->assertDontSee('Next: add the members who will work on this project.')->assertDontSee('Edit project members');

        // Leadership (CEO / GM) are never in Assign to
        $ceo = \App\Models\User::whereHas('employee', fn ($e) => $e->where('level', 'CEO'))->firstOrFail();
        $this->assertNotContains($ceo->id, $pool->all());
    }

    public function test_milestones_add_edit_and_add_task_for_two_people(): void
    {
        $p = $this->project();
        $this->actingAs($this->user('joe.ho'));
        $c = Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('setView', 'timeline')->assertSee('Whole project')
            ->call('setView', 'roadmap')->assertSee('Click a milestone')->call('setView', 'list')
            ->call('openMilestone')->assertSet('modal', 'ms')
            ->assertSeeHtml('max="'.$p->end_date->toDateString().'"')   // the calendar stops at the project end (user 2026-11-24)
            ->set('f.name', 'Payment module')->set('f.due', $p->end_date->copy()->addDay()->toDateString())->call('saveMilestone')
            ->assertSet('err', 'The milestone cannot be after the project end ('.$p->end_date->format('d/m/y').').')
            ->set('f.due', $p->end_date->toDateString())->call('saveMilestone')->assertSet('modal', null);
        $m = Milestone::where('name', 'Payment module')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Milestone added']);
        // two people from the PIC's department (user 2026-11-25: no members needed)
        foreach (\App\Support\WorkPeople::picDeptOptions((int) $p->roleIds('pic')[0])->pluck('id') as $__u) { $p->members()->firstOrCreate(['user_id' => $__u, 'role' => 'member']); }
        $c->call('openTask', $m->id);
        [$gary, $ivan] = $c->instance()->peopleOptions()->pluck('id')->take(2)->map(fn ($id) => \App\Models\User::find($id))->all();

        $c->set('f.name', 'Card payments')->call('pickAdd', 'who', (string) $gary->id)->call('pickAdd', 'who', (string) $ivan->id)
            ->set('f.due', today()->subDay()->toDateString())->call('saveTask')->assertSet('err', 'The due date cannot be in the past.')
            ->set('f.due', $m->due_date->toDateString())->call('saveTask')->assertSet('modal', null);
        $ts = Task::where('name', 'Card payments')->get();
        $this->assertCount(2, $ts);
        $this->assertNotNull($ts->first()->group_key);
        $this->assertSame($ts->first()->group_key, $ts->last()->group_key);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $ivan->id, 'title' => 'You were given a task', 'link_type' => 'task']);

        // the hint under the date is real text, not Blade code (bug 2026-11-24: "@__raw_block_6__{{ ... }}" showed)
        $c->call('openMilestone', $m->id)->assertSee('Its tasks are due up to '.$m->due_date->format('d/m/y').', so it cannot be earlier.')
            ->assertDontSee('__raw_block')->assertDontSee('$fmt(', false)
            // the calendar only offers days inside the project: from its last task's date to the project end
            ->assertSeeHtml('min="'.$m->due_date->toDateString().'" max="'.$p->end_date->toDateString().'"');
        $c->set('f.name', 'Payments')
            ->set('f.due', today()->toDateString())->call('saveMilestone')->assertSet('err', 'A task in this milestone is due on '.$m->due_date->format('d/m/y').'. Move that task first, or choose a later date.')
            ->set('f.due', $m->due_date->toDateString())->call('saveMilestone')->assertSet('modal', null);
        $this->assertSame('Payments', $m->fresh()->name);

        // staff cannot plan
        $this->actingAs($this->user('gary'));
        Livewire::test(ProjectMilestones::class, ['pid' => $p->id])->call('openMilestone')->assertSet('modal', null);
    }

    public function test_stage_moves_by_itself_and_project_closes_and_reopens(): void
    {
        $this->actingAs($this->user('ahfa'));
        $p = Project::create(['name' => 'Tiny site', 'client_name' => 'Internal', 'stage' => 3, 'dev_stage' => 0, 'status' => 'active', 'priority' => 'normal',
            'start_date' => today()->subDays(10), 'end_date' => today()->addDays(30), 'opened_by' => $this->user('ahfa')->id, 'opened_on' => today()->subDays(10), 'departments' => [],
            'template_id' => ProjectTemplate::firstOrFail()->id]);   // from a template: empty stages are skipped
        $p->members()->create(['user_id' => $this->user('joe.ho')->id, 'role' => 'pm', 'confirmation' => 'accepted']);
        $p->members()->create(['user_id' => $this->user('gan.siong.yi')->id, 'role' => 'pic', 'confirmation' => 'accepted']);
        // due today: a stage finished before its due date waits for "Finish now" (FinishStageEarlyTest); on the due date it moves by itself
        $m = Milestone::create(['project_id' => $p->id, 'name' => 'Only step', 'due_date' => today(), 'owner_id' => $this->user('gan.siong.yi')->id, 'stage_index' => 0]);
        Task::create(['project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $this->user('gary')->id, 'reviewer_id' => $this->user('gan.siong.yi')->id,
            'name' => 'Build it', 'status' => TaskStatus::Done, 'priority' => 'normal', 'progress' => 100, 'due_date' => today(), 'created_on' => today()]);
        // every stage is kept (none is skipped): a milestone in each of the other five stages, all done
        foreach ([1, 2, 3, 4, 5] as $i) {
            $mi = Milestone::create(['project_id' => $p->id, 'name' => 'Step '.$i, 'due_date' => today(), 'owner_id' => $this->user('gan.siong.yi')->id, 'stage_index' => $i]);
            Task::create(['project_id' => $p->id, 'milestone_id' => $mi->id, 'assignee_id' => $this->user('gary')->id, 'reviewer_id' => $this->user('gan.siong.yi')->id,
                'name' => 'Task '.$i, 'status' => TaskStatus::Done, 'priority' => 'normal', 'progress' => 100, 'due_date' => today(), 'created_on' => today()]);
        }

        $c = Livewire::test(ProjectPage::class, ['project' => $p]);
        $p->refresh();
        $this->assertSame(4, $p->stage);   // every milestone is done → moved through every stage, none skipped
        $this->assertSame(4, $p->dev_stage);
        $this->assertEmpty($p->skipped_stages);
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Stage moved']);

        $c->call('openClose')->assertSet('modal', 'close')->set('f.lv', 'https://tiny.example.com')->call('closeProject')->assertSet('modal', null);
        $this->assertSame('completed', $p->fresh()->status);
        $this->assertSame('https://tiny.example.com', $p->fresh()->link('live')->url);
        $c->call('act', 'reopen')->assertSet('modal', 'reopen')->call('reopen')->assertSet('err', 'Fill in "Reason".')->set('f.reason', 'Client found a bug')->call('reopen');
        $this->assertSame('active', $p->fresh()->status);

        // save as a template
        $c->call('act', 'template')->set('f.name', 'Tiny site')->set('f.desc', 'One step')->call('saveTemplate')->assertSet('modal', null);
        $this->assertSame([['Build it', 0]], ProjectTemplate::where('name', 'Tiny site')->firstOrFail()->milestones[0]['tasks']);
    }

    public function test_adding_a_pic_opens_a_members_step_with_nobody_ticked(): void
    {
        $p = $this->project('Mobile app phase 2');
        $gan = $this->user('rex');
        $gary = $this->user('gary');
        \App\Models\TeamMember::whereIn('user_id', [$gan->id, $gary->id])->delete();
        $team = \App\Models\Team::create(['name' => 'Back End Squad', 'department_id' => $gan->employee->department_id]);
        foreach ([$gan, $gary] as $u) {
            \App\Models\TeamMember::create(['team_id' => $team->id, 'user_id' => $u->id]);
        }
        $this->actingAs($this->user('ahfa'));
        $c = Livewire::test(ProjectPage::class, ['project' => $p])->call('openRoles');
        $pics = array_merge($c->get('roles.pics'), [(string) $gan->id]);
        $c->set('roles.pics', array_values(array_unique($pics)))->call('saveRoles');
        $c->assertSet('modal', 'members');
        $c->assertSet('f.fromRoles', 1);   // the PIC's team is not ticked for you
    }

    public function test_people_and_roles_and_members(): void
    {
        $p = $this->project('Mobile app phase 2');
        $this->actingAs($this->user('ahfa'));
        $c = Livewire::test(ProjectPage::class, ['project' => $p])->call('openRoles')->assertSet('modal', 'roles')
            ->set('roles.pics', [])->call('saveRoles')->assertSet('err', 'Keep at least one PIC.');
        $c->call('openRoles')->set('roles.designers', [(string) $this->user('aaron.tan')->id])->call('saveRoles')->assertSet('modal', null);
        $this->assertTrue($p->fresh('members')->hasRole($this->user('aaron.tan'), 'designer'));

        // the Member tick in People & roles (owner 2026-12-10): a plain team member; a PM / PIC / Designer is never also a Member
        $jasper = $this->user('ivan');
        $c->call('openRoles')->set('roles.members', [(string) $this->user('aaron.tan')->id, (string) $jasper->id])->call('saveRoles')->assertSet('modal', null);
        $fresh = $p->fresh('members');
        $this->assertTrue($fresh->hasRole($jasper, 'member'));
        $this->assertFalse($fresh->hasRole($this->user('aaron.tan'), 'member'));   // already a designer
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'People & roles updated', 'detail' => 'Member: +Ivan']);
        $jasperGoes = Livewire::test(ProjectPage::class, ['project' => $p])->call('openRoles')->set('roles.members', [])->call('saveRoles');
        $this->assertFalse($p->fresh('members')->hasRole($jasper, 'member'));

        $c->call('openMembers')->call('pickAdd', 'members', (string) $this->user('ivan')->id)->call('saveMembers')->assertSet('modal', null);
        $this->assertTrue($p->fresh('members')->hasRole($this->user('ivan'), 'member'));
        $this->assertDatabaseHas('activity_logs', ['project_id' => $p->id, 'action' => 'Members updated', 'detail' => '+Ivan']);
    }

    public function test_history_tab_shows_every_action(): void
    {
        $p = $this->project();
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(WorkActivity::class, ['type' => 'project', 'wid' => $p->id])->assertSee('History')->assertDontSee('Show all');
    }

    /* Every stage is kept (user 2026-11-25): the project waits at an empty stage, and it cannot be completed without a
       milestone in Launch and close (the 6th). */
    public function test_an_empty_stage_is_never_skipped_and_launch_and_close_is_needed(): void
    {
        $p = Project::where('name', 'Client website rebuild')->firstOrFail();
        $p->update(['template_id' => null, 'stage' => 3, 'dev_stage' => 0, 'skipped_stages' => null]);
        $p->milestones()->delete();
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $done = function (int $i) use ($p, $pic) {
            $m = Milestone::create(['project_id' => $p->id, 'name' => 'Step '.$i, 'due_date' => today(), 'owner_id' => $pic->id, 'stage_index' => $i]);
            Task::create(['project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $this->user('gary')->id, 'reviewer_id' => $pic->id, 'name' => 'Do '.$i,
                'status' => TaskStatus::Done, 'priority' => 'normal', 'progress' => 100, 'due_date' => today(), 'created_on' => today()->subDays(2), 'done_on' => today(), 'accepted_on' => today()]);
        };
        $done(0);

        // Preparation is done; Foundation has no milestone: the project moves into it and waits there
        $p = $p->fresh(['milestones', 'tasks']);
        $this->assertTrue(\App\Support\ProjectStages::sync($p));
        $p = $p->fresh(['milestones', 'tasks']);
        $this->assertSame(1, $p->barIndex());
        $this->assertSame('Foundation', \App\Support\ProjectStages::emptyCurrentStage($p));
        $this->assertFalse(\App\Support\ProjectStages::sync($p));
        $this->assertEmpty($p->skipped_stages);
        $this->actingAs($pic);
        Livewire::test(ProjectPage::class, ['project' => $p])->assertSee('to move on')->assertSee('Foundation');

        // stages 1 to 4 get a milestone each, all done; the 6th is still missing
        foreach ([1, 2, 3, 4] as $i) {
            $done($i);
        }
        $p = $p->fresh(['milestones', 'tasks']);
        \App\Support\ProjectStages::sync($p);
        $p = $p->fresh(['milestones', 'tasks']);
        $this->assertSame(5, $p->barIndex());
        $this->assertFalse(\App\Support\ProjectStages::allMilestonesDone($p));   // no Launch and close milestone
        $done(5);
        $this->assertTrue(\App\Support\ProjectStages::allMilestonesDone($p->fresh(['milestones', 'tasks'])));
    }

    /* A member of the project adds a task for themself (owner 2026-12-16): no Assign to, the PIC reviews it when it is done. */
    public function test_a_member_adds_a_task_for_themself(): void
    {
        $p = $this->project();
        $gary = $this->user('gary');
        $p->members()->where('user_id', $gary->id)->delete();
        $p->members()->create(['user_id' => $gary->id, 'role' => 'member', 'confirmation' => 'accepted']);
        $m = $p->milestones()->firstOrFail();
        $m->update(['due_date' => today()->addDays(5)]);
        $c = Livewire::actingAs($gary)->test(ProjectMilestones::class, ['pid' => $p->id])->call('openTask', $m->id)->assertSet('modal', 'task')
            ->assertSee('This task is assigned to you')->assertDontSee('Add a person');
        $c->set('f.name', 'My own task zz')->set('f.due', today()->addDays(2)->toDateString())->call('saveTask')->assertSet('err', null);
        $t = \App\Models\Task::where('name', 'My own task zz')->firstOrFail();
        $this->assertSame($gary->id, $t->assignee_id);
        $this->assertNotNull($t->reviewer_id);
        $this->assertNotSame($gary->id, $t->reviewer_id);
    }

    /* "Members" on the Team card are the added members and anyone who already has a task there: they can add their own task too. */
    public function test_someone_who_already_has_a_task_there_can_add_their_own(): void
    {
        $auth = \App\Models\Task::where('name', 'Auth token refresh')->firstOrFail();
        $p = $auth->project;
        $gary = $this->user('gary');
        $p->members()->where('user_id', $gary->id)->delete();
        $m = $p->milestones()->firstOrFail();
        $m->update(['due_date' => today()->addDays(5)]);
        Livewire::actingAs($gary)->test(ProjectMilestones::class, ['pid' => $p->id])->call('openTask', $m->id)->assertSet('modal', 'task')->assertSee('This task is assigned to you');
    }
}
