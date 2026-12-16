<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TaskList;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MyTasksTest extends TestCase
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

    private function task(string $name, string $who): Task
    {
        return Task::where('name', $name)->where('assignee_id', $this->user($who)->id)->firstOrFail();
    }

    public function test_sign_in_with_username_and_see_my_tasks(): void
    {
        $this->post(route('login.store'), ['username' => 'gary', 'password' => 'demo1234'])->assertRedirect('/overview');
        $this->get('/my-tasks')->assertOk()->assertSee('My tasks')->assertSee('API endpoints')->assertSee('TSK-003');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/my-tasks')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Every project has a manager and a person in charge.');
    }

    public function test_tabs_search_and_sort(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(TaskList::class, ['scope' => 'mine']);
        $this->assertSame(6, $c->get('allTasks')->count());           // Gary has 6 tasks in the mock
        $this->assertSame(1, $c->instance()->counts['blocked']);   // Email templates
        $this->assertSame(1, $c->instance()->counts['review']);    // Auth token refresh
        $c->set('q', 'webhook')->assertSee('Payment webhook')->assertDontSee('Search API');
        $c->call('clearSearch')->assertSee('Search API');
        $c->call('setTab', 'review')->assertSee('Auth token refresh')->assertDontSee('Search API');
        $c->call('setTab', 'all')->call('sortBy', 'name')->assertSet('dir', 1)->call('sortBy', 'name')->assertSet('dir', -1);
    }

    /* Phones (2026-11-22): every row also has a card cell, the headers are replaced by a Sort select, no sideways scroll */
    public function test_phone_cards_and_sort_select(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(TaskList::class, ['scope' => 'mine']);
        $html = $c->html();
        $this->assertStringContainsString('class="scroll mcards"', $html);
        $this->assertSame($c->get('rows')->count(), substr_count($html, '<td class="mc"'));   // one card per row
        $this->assertStringNotContainsString('aria-label="Sort"', $html);   // no Sort drop-down any more
        $this->assertStringNotContainsString('fb-reset', $html);            // Reset only shows once something is set

        $c->call('sortPick', 'due:-1')->assertSet('sort', 'due')->assertSet('dir', -1)->assertSet('page', 1);
        $c->call('sortPick', 'password:1')->assertSet('sort', 'due');   // unknown keys are ignored
        $c->assertSee('fb-reset', false)->call('resetAll')->assertSet('sort', 'def')->assertSet('fStatus', '')->assertDontSee('fb-reset', false);
    }

    public function test_an_update_at_100_percent_can_send_the_task_for_review(): void
    {
        $this->actingAs($this->user('gary'));
        $t = $this->task('Search API', 'gary');
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id);
        // ticked (the default): goes to review
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'update', $t->id)->assertSet('f.send', true)
            ->set('f.pct', 100)->set('f.note', 'Everything is finished and tested')->call('save')->assertSet('modal', null);
        $t->refresh();
        $this->assertSame(TaskStatus::InReview, $t->status);
        $this->assertSame(100, $t->progress);
        $this->assertSame(1, $t->submissions()->count());
    }

    public function test_an_update_at_100_percent_stays_in_progress_when_not_ticked(): void
    {
        $this->actingAs($this->user('gary'));
        $t = $this->task('Search API', 'gary');
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'start', $t->id);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'update', $t->id)
            ->set('f.pct', 100)->set('f.send', false)->set('f.note', 'Almost there, checking one thing')->call('save');
        $this->assertSame(TaskStatus::InProgress, $t->refresh()->status);
        $this->assertSame(0, $t->submissions()->count());
    }

    public function test_write_update_and_submit(): void
    {
        $this->actingAs($this->user('gary'));
        $t = $this->task('Search API', 'gary');
        // Not started: Start first (2026-11-24), the update popup does not open before that
        Livewire::test(TaskList::class, ['scope' => 'mine'])
            ->call('open', 'update', $t->id)->assertSet('modal', null)
            ->call('open', 'start', $t->id)->assertSet('modal', null)->assertDispatched('toast');
        Livewire::test(TaskList::class, ['scope' => 'mine'])
            ->call('open', 'update', $t->id)->set('f.pct', 40)->set('f.note', 'Hi')->call('save')->assertSet('err', 'Please say a little more about what was done.')
            ->set('f.note', 'Index and query endpoint done')->call('save')->assertSet('modal', null)->assertDispatched('toast');
        $t->refresh();
        $this->assertSame(TaskStatus::InProgress, $t->status);
        $this->assertSame(40, $t->progress);

        Livewire::test(TaskList::class, ['scope' => 'mine'])
            ->call('open', 'submit', $t->id)->set('f.note', 'All done and tested')->set('f.links', 'not-a-link')->call('save')
            ->assertSet('err', 'This link must start with http:// or https:// : not-a-link')
            ->set('f.links', 'https://example.test/pr/1')->call('save')->assertSet('modal', null);
        $this->assertSame(TaskStatus::InReview, $t->refresh()->status);
    }

    /* Reopen was taken away on 2026-11-25 and brought back on 2026-12-10 (owner): the reviewer opens accepted work again, with a reason */
    public function test_reviewer_accepts_and_can_reopen_with_a_reason(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $auth = $this->task('Auth token refresh', 'gary');
        $c = Livewire::test(TaskList::class, ['scope' => 'review']);
        $c->call('open', 'accept', $auth->id)->assertSet('modal', 'accept')->call('save');
        $this->assertSame(TaskStatus::Done, $auth->refresh()->status);

        $c->call('open', 'reopen', $auth->id)->assertSet('modal', 'reopen')
            ->call('save')->assertSet('err', 'Fill in "Why is it reopened?".')
            ->set('f.reason', 'The refresh still fails after a day')->call('save')->assertSet('modal', null);
        $auth->refresh();
        $this->assertSame(TaskStatus::Rework, $auth->status);
        $this->assertNull($auth->accepted_on);
        $this->assertSame(1, $auth->rework_count);
        $this->assertDatabaseHas('task_updates', ['task_id' => $auth->id, 'kind' => 'reopen']);
        $this->assertDatabaseHas('activity_logs', ['task_id' => $auth->id, 'action' => 'Reopened', 'reason' => 'The refresh still fails after a day']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->user('gary')->id, 'kind' => 'warn', 'title' => 'Reopened: Auth token refresh']);

        // the person who did the work cannot reopen their own task; open work cannot be reopened
        $this->actingAs($this->user('gary'));
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'reopen', $auth->id)->assertSet('modal', null);
        $this->assertNotContains('reopen', array_column((new \App\Support\TaskRules($this->user('gan.siong.yi')))->actions($auth), 2));
    }

    public function test_return_the_work(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $auth = $this->task('Auth token refresh', 'gary');
        Livewire::test(TaskList::class, ['scope' => 'review'])
            ->call('open', 'return', $auth->id)->set('f.cat', 'Defects found')->set('f.reason', 'Token expires too early')->call('save')
            ->assertSet('modal', null);
        $this->assertSame(TaskStatus::Rework, $auth->refresh()->status);
        $this->assertSame(90, $auth->progress);
    }

    public function test_extension_request_and_approval(): void
    {
        $t = $this->task('Search API', 'gary');
        $this->actingAs($this->user('gary'));
        Livewire::test(TaskList::class, ['scope' => 'mine'])
            ->call('open', 'ext', $t->id)->set('f.days', '40')->set('f.details', 'Need more time')->call('save')->assertSet('err', 'Extra days must be between 1 and 30.')
            ->set('f.days', '3')->call('save')->assertSet('modal', null);
        $this->assertNotNull($t->refresh()->pendingExtension);

        $this->actingAs($this->user('gan.siong.yi'));
        $due = $t->due_date->copy()->addDays(3)->toDateString();
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'extDecide', $t->id)->call('save', 'approve')->assertSet('modal', null);
        $this->assertSame($due, $t->refresh()->due_date->toDateString());
    }

    /* 🚩 Flag (user 2026-11-25): Record delay / blocker is gone — the PM flags with the same two fields as staff */
    public function test_the_pm_flags_and_clears_it_and_record_delay_is_gone(): void
    {
        $t = $this->task('API endpoints', 'gary');
        $this->actingAs($this->user('gan.siong.yi'));
        $c = Livewire::test(TaskList::class, ['scope' => 'review']);
        $a = array_column($c->instance()->rules->actions($t), 2);
        $this->assertContains('block', $a);
        $this->assertNotContains('delay', $a);
        $c->call('open', 'delay', $t->id)->assertSet('modal', null);   // the old popup is refused

        $was = $t->status;
        $c->call('open', 'block', $t->id)->assertSee('Cause')->assertSee('What happened')
            ->assertDontSee('Responsible (caused the delay)')->assertDontSee('Date it happened')->assertDontSee('Flag this task?')
            ->set('f.cat', 'Incomplete or wrong work')->set('f.note', 'Waiting for the payment gateway keys')->call('save')->assertSet('modal', null);
        $this->assertSame($was, $t->refresh()->status);
        $this->assertTrue($t->isFlagged());
        $this->assertDatabaseMissing('task_delays', ['task_id' => $t->id]);

        // Gary did not raise it and is not a lead: he cannot clear it, but he keeps working (Request extension stays)
        $this->actingAs($this->user('gary'));
        $this->assertNotContains('unblock', array_column(Livewire::test(TaskList::class, ['scope' => 'mine'])->instance()->rules->actions($t->refresh()), 2));
        $this->assertContains('ext', array_column(Livewire::test(TaskList::class, ['scope' => 'mine'])->instance()->rules->actions($t), 2));
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'unblock', $t->id)->call('save')->assertSet('modal', null);
        $this->assertFalse($t->refresh()->isFlagged());
    }

    /* 2026-11-24: History in View task is closed by default; a Back button on every page but home */
    public function test_history_switch_and_back_button(): void
    {
        $t = $this->task('API endpoints', 'gary');
        $this->actingAs($this->user('gan.siong.yi'));
        \App\Models\ActivityLog::create(['project_id' => $t->project_id, 'task_id' => $t->id, 'action' => 'Started', 'detail' => $t->name]);   // so History shows

        // View task: Comments and History are two tabs (2026-12-16); History is the second tab and starts hidden
        $html = Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'view', $t->id)->html();
        $this->assertStringContainsString('History (1)', $html);
        $this->assertStringContainsString('Comments (0)', $html);
        $this->assertMatchesRegularExpression('/x-show="tab === .h."\s+style="display:none"/', $html);

        // Back = one level up (2026-11-24): a project page goes to Projects & Campaigns; menu pages have no Back
        $this->get(route('project', $t->project))->assertSee('class="icon-btn bd back-btn" href="'.route('work').'"', false);
        $this->get('/work')->assertDontSee('aria-label="Back to the previous page"', false);
        $this->get('/my-tasks')->assertDontSee('aria-label="Back to the previous page"', false);
        $this->get('/overview')->assertDontSee('aria-label="Back to the previous page"', false);
    }

    public function test_edit_task(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $t = $this->task('Search API', 'gary');
        Livewire::test(TaskList::class, ['scope' => 'review'])
            ->call('open', 'edit', $t->id)->set('f.name', 'Search API v2')->call('save')->assertSet('modal', null);
        $this->assertSame('Search API v2', $t->refresh()->name);
    }

    public function test_task_description_can_be_saved_and_is_shown(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $t = $this->task('Search API', 'gary');
        Livewire::test(TaskList::class, ['scope' => 'review'])
            ->call('open', 'edit', $t->id)->set('f.desc', 'Build the search endpoint')->call('save')->assertSet('modal', null);
        $this->assertSame('Build the search endpoint', $t->refresh()->description);
        Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'view', $t->id)->assertSee('Build the search endpoint');
    }

    /* Edit task (user 2026-11-25): "Reviewer" is now "PIC" (only the project's PICs) and Assigned to follows the PIC's department. */
    public function test_edit_task_pic_and_assigned_to_follow_the_rule(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));
        $t = $this->task('Search API', 'gary');
        $p = $t->project;
        $dept = \App\Models\User::with('employee')->find($t->reviewer_id)->employee?->department_id;
        $outsider = \App\Support\Org::staff()->first(fn ($u) => $u->employee->department_id && $u->employee->department_id !== $dept);

        foreach (\App\Support\WorkPeople::picDeptOptions((int) $t->reviewer_id)->pluck('id') as $__u) { $p->members()->firstOrCreate(['user_id' => $__u, 'role' => 'member']); }
        $c = Livewire::test(TaskList::class, ['scope' => 'review'])->call('open', 'edit', $t->id)
            ->assertSeeInOrder(['Task name', 'Milestone', 'Due date', 'Priority', 'Assigned to', 'PIC:']);
        $i = $c->instance();
        // no PIC field: the PIC follows the assignee's department
        $this->assertSame($t->reviewer_id, $i->picFor($t->assignee_id)?->id);
        $this->assertNotContains($outsider->id, $i->assigneeOptions->pluck('id')->all());

        // someone outside every PIC's department is refused
        $c->set('f.who', (string) $outsider->id)->call('save')->assertSet('err', 'Assigned to must be a member of this project.');
        $this->assertSame($p->tasks()->find($t->id)->assignee_id, $t->assignee_id);
    }

    public function test_staff_cannot_open_popups_on_other_peoples_tasks(): void
    {
        $this->actingAs($this->user('ivan'));
        $t = $this->task('Search API', 'gary');
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'edit', $t->id)->assertSet('modal', null);
    }

    public function test_select_all_and_bulk_start(): void
    {
        $this->actingAs($this->user('gary'));
        $c = Livewire::test(TaskList::class, ['scope' => 'mine'])->call('selectPage', true);
        $this->assertCount(6, $c->get('sel'));
        $c->call('bulkOpen', 'start');
        $this->assertSame(TaskStatus::InProgress, $this->task('Search API', 'gary')->status);
        $c->assertSet('sel', []);
    }

    public function test_feature_tasks_assigned_to_me_show_in_my_tasks_and_can_be_ticked(): void
    {
        $c = \App\Models\Campaign::firstOrFail();
        $fe = $c->features()->firstOrFail();
        $me = $this->user('gary');
        $giver = $this->user('tang');
        $mine = $fe->tasks()->create(['name' => 'Design the wheel artwork', 'assignee_id' => $me->id, 'due_date' => '2027-01-05', 'created_by' => $giver->id]);
        $other = $fe->tasks()->create(['name' => 'Someone elses job', 'assignee_id' => $this->user('tang')->id]);

        $pic = $this->user('joe.ho');
        $c->members()->firstOrCreate(['user_id' => $pic->id, 'role' => 'pic']);
        $this->actingAs($me);
        $list = fn () => Livewire::test(\App\Livewire\TaskList::class, ['scope' => 'mine', 'heading' => 'My tasks', 'sub' => '']);
        $list()->assertSee('Design the wheel artwork')->assertSee('Campaign')->assertSee('Not started')->assertDontSee('Someone elses job')
            ->call('startFeatureTask', $other->id)->call('startFeatureTask', $mine->id);
        $this->assertSame('In progress', $mine->fresh()->status);
        $this->assertNull($other->fresh()->done_at);   // only the assignee works on it here
        // submit: the giver and the campaign's PIC are asked to review
        $list()->call('openFeatureSubmit', $mine->id)->assertSet('fsid', $mine->id)->assertSet('fmode', 'submit')->assertSee('What was delivered?')
            ->set('fs.note', 'ok')->call('saveFeatureModal')->assertSet('fserr', 'Please say a little more about what was delivered.')
            ->set('fs.note', 'Artwork finished, files in the shared folder')->set('fs.links', 'figma.com/x')->call('saveFeatureModal')->assertSee('must start with http')
            ->set('fs.links', "https://www.figma.com/file/abc\nhttps://drive.example.com/f/1")->call('saveFeatureModal')->assertSet('fsid', null)
            ->call('setTab', 'review')->assertSee('Design the wheel artwork');
        $this->assertSame('Artwork finished, files in the shared folder', $mine->fresh()->submit_note);
        $this->assertSame(['https://www.figma.com/file/abc', 'https://drive.example.com/f/1'], $mine->fresh()->submit_links);
        $this->assertSame('In review', $mine->fresh()->status);
        foreach ([$giver->id, $pic->id] as $uid) {
            $this->assertDatabaseHas('user_notifications', ['user_id' => $uid, 'kind' => 'act', 'link_type' => 'ftask', 'title' => 'Gary submitted a task for review: Design the wheel artwork']);
        }
        $list()->call('openFeatureSubmit', $mine->id)->assertSet('fsid', null);   // already in review: no pop-up
        $this->assertNull($mine->fresh()->done_at);
        // the doer cannot accept their own work; the giver can
        $this->assertFalse(\App\Support\FeatureTaskFlow::accept($mine->fresh(), $me));
        $this->assertTrue(\App\Support\FeatureTaskFlow::accept($mine->fresh(), $giver));
        $this->assertNotNull($mine->fresh()->done_at);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $me->id, 'kind' => 'good', 'title' => 'Tang accepted your task: Design the wheel artwork']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $pic->id, 'kind' => 'info', 'title' => 'Tang accepted a task: Design the wheel artwork']);
        $list()->call('setTab', 'done')->assertSee('Design the wheel artwork')->assertSee('Done');
    }

    public function test_a_feature_task_has_the_project_task_buttons(): void
    {
        $c = \App\Models\Campaign::firstOrFail();
        $me = $this->user('gary');
        $giver = $this->user('tang');
        $pic = $this->user('joe.ho');
        $c->members()->firstOrCreate(['user_id' => $pic->id, 'role' => 'pic']);
        $t = $c->features()->firstOrFail()->tasks()->create(['name' => 'Design the wheel artwork', 'description' => 'Two sizes', 'assignee_id' => $me->id, 'due_date' => today()->addDays(3), 'created_by' => $giver->id]);
        $this->actingAs($me);
        $list = fn () => Livewire::test(\App\Livewire\TaskList::class, ['scope' => 'mine', 'heading' => 'My tasks', 'sub' => '']);

        // view: details and the history of the task
        $list()->call('openFeatureModal', $t->id, 'view')->assertSet('fmode', 'view')->assertSee('Two sizes')->assertSee('Progress updates')->assertSee('Time used')->assertSee('Reviewer');

        // write update: a note is needed; it starts the task and tells the reviewers
        $list()->call('openFeatureModal', $t->id, 'update')->set('fs.pct', 40)->call('saveFeatureModal')->assertSet('fserr', 'Please say a little more about what was done today.')
            ->set('fs.note', 'First draft is ready')->call('saveFeatureModal')->assertSet('fsid', null);
        $this->assertSame(40, $t->fresh()->progress);
        $this->assertNotNull($t->fresh()->started_at);   // the first update starts the clock
        \Illuminate\Support\Carbon::setTestNow(now()->next('Monday')->setTime(16, 0));   // a working day later
        \App\Models\FeatureTask::whereKey($t->id)->update(['started_at' => now()->subHours(2)]);
        $this->assertSame('In progress', $t->fresh()->status);
        $this->assertDatabaseHas('feature_task_updates', ['feature_task_id' => $t->id, 'kind' => 'update', 'progress' => 40]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $pic->id, 'kind' => 'info', 'title' => 'Gary updated a task (40%): Design the wheel artwork']);

        $list()->call('openFeatureModal', $t->id, 'submit')->set('fs.note', 'All done and checked')->call('saveFeatureModal');
        $this->assertNull($t->fresh()->started_at);   // submit stops the clock
        $this->assertGreaterThan(0, $t->fresh()->recorded_minutes);   // working minutes only
        \Illuminate\Support\Carbon::setTestNow();
        \App\Models\FeatureTask::whereKey($t->id)->update(['status' => 'In progress', 'progress' => 40]);   // (back to work for the steps below)
        // flag and problem solved
        $list()->call('openFeatureModal', $t->id, 'flag')->call('saveFeatureModal')->assertSet('fserr', 'Choose a cause.')
            ->set('fs.cat', config('pms.flag_causes')[0])->set('fs.note', 'Waiting for the logo')->call('saveFeatureModal')->assertSet('fsid', null)->call('setTab', 'blocked')->assertSee('Design the wheel artwork');
        $this->assertTrue($t->fresh()->isFlagged());
        $this->assertDatabaseHas('user_notifications', ['user_id' => $giver->id, 'kind' => 'warn', 'title' => 'Gary flagged a task: Design the wheel artwork']);
        $list()->call('openFeatureModal', $t->id, 'unflag')->call('saveFeatureModal');
        $this->assertFalse($t->fresh()->isFlagged());

        // extension: asked by the doer, approved by the reviewer, the due date moves
        $old = $t->fresh()->due_date->toDateString();
        $list()->call('openFeatureModal', $t->id, 'ext')->set('fs.days', 99)->call('saveFeatureModal')->assertSet('fserr', 'Extra days must be between 1 and 30.')
            ->set('fs.days', 4)->set('fs.details', 'The client is slow')->call('saveFeatureModal')->assertSet('fsid', null);
        $this->assertSame(4, $t->fresh()->ext_days);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $giver->id, 'kind' => 'act', 'title' => 'Gary asked for more time: Design the wheel artwork']);
        $this->assertFalse(\App\Support\FeatureTaskFlow::decideExtension($t->fresh(), $me, true));   // not the doer
        $this->assertTrue(\App\Support\FeatureTaskFlow::decideExtension($t->fresh(), $giver, true));
        $this->assertSame(date('Y-m-d', strtotime($old.' +4 days')), $t->fresh()->due_date->toDateString());
        $this->assertNull($t->fresh()->ext_days);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $me->id, 'kind' => 'good', 'title' => 'Tang approved your extra time: Design the wheel artwork']);
    }

    public function test_everyone_on_a_project_task_can_comment_and_the_others_are_told(): void
    {
        $auth = $this->task('Auth token refresh', 'gary');
        $gary = $this->user('gary');
        $rev = $auth->reviewer;
        $c = Livewire::actingAs($gary)->test(TaskList::class)->call('open', 'view', $auth->id)->assertSet('modal', 'view')->assertSee('Comments (0)')
            ->call('postComment')->assertSet('err', 'Write your comment first.')
            ->set('cmt', 'The token still expires early')->call('postComment')->assertSet('cmt', '')->assertSee('The token still expires early')->assertSee('Comments (1)');
        $this->assertDatabaseHas('task_comments', ['task_id' => $auth->id, 'user_id' => $gary->id, 'body' => 'The token still expires early']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $rev->id, 'title' => 'Gary commented on a task: Auth token refresh']);
        // the reviewer reads it and answers
        Livewire::actingAs($rev)->test(TaskList::class, ['scope' => 'review'])->call('open', 'view', $auth->id)->assertSee('The token still expires early')
            ->set('cmt', 'Please check the server clock')->call('postComment')->assertSee('Please check the server clock');
        $this->assertSame(2, $auth->comments()->count());
    }
}
