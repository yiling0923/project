<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\Bell;
use App\Livewire\CampaignPage;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\Rollout;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Waiting;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The bell, the menu badges and Overview's Reminders (mock js/notify.js + js/overview.js), 2026-11-22. */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        Waiting::forget();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_a_project_to_confirm_shows_on_the_bell_the_menu_and_overview(): void
    {
        $p = Project::whereHas('members', fn ($q) => $q->where('confirmation', 'pending'))->firstOrFail();
        $who = User::findOrFail($p->members()->where('confirmation', 'pending')->value('user_id'));
        Waiting::forget();
        $items = collect(Waiting::for($who));
        $this->assertTrue($items->contains(fn ($w) => $w['title'] === 'Start project: '.$p->name && array_slice($w['link'], 0, 2) === ['confirm', $p->id]));
        $n = Project::where('status', 'active')->whereHas('members', fn ($q) => $q->where('user_id', $who->id)->where('confirmation', 'pending'))->count();
        $this->assertGreaterThan(0, $n);
        $this->assertSame($n, Waiting::toConfirm($who));

        $this->actingAs($who)->get('/overview')->assertOk()
            ->assertSee('Reminders')->assertSee('Start project: '.$p->name)
            ->assertSee('aria-label="'.$n.' waiting to start"', false)
            ->assertSee('id="np"', false)->assertDontSee('Notifications come in a later phase');
    }

    public function test_updates_mark_read_and_open_what_they_are_about(): void
    {
        $t = Task::whereHas('project', fn ($q) => $q->where('status', 'active'))->where('status', '!=', TaskStatus::Done->value)->firstOrFail();
        $tang = $t->assignee;   // the person the task is given to
        $n = UserNotification::create(['user_id' => $tang->id, 'kind' => 'bad', 'title' => 'Returned for rework: '.$t->name, 'sub' => 'Test', 'link_type' => 'task', 'link_id' => $t->id]);
        $other = UserNotification::create(['user_id' => $tang->id, 'kind' => 'info', 'title' => 'Something else', 'link_type' => null]);

        $this->actingAs($tang);
        Livewire::test(Bell::class)->assertDontSee('Returned for rework')->call('refreshList')   // the list loads when the bell is opened
            ->assertSee('Returned for rework: '.$t->name)->assertSee('Mark all as read')
            ->call('go', 'task', $t->id, $n->id)->assertRedirect(route('my-tasks.task', $t));
        $this->assertNotNull($n->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);

        // someone else's update cannot be marked
        $someoneElse = User::whereKeyNot($tang->id)->firstOrFail();
        $mine = UserNotification::create(['user_id' => $someoneElse->id, 'kind' => 'info', 'title' => 'Not yours']);
        Livewire::test(Bell::class)->call('go', '', 0, $mine->id);
        $this->assertNull($mine->fresh()->read_at);

        Livewire::test(Bell::class)->call('markAllRead');
        $this->assertSame(0, UserNotification::where('user_id', $tang->id)->whereNull('read_at')->count());
        $this->assertNull($mine->fresh()->read_at);

        // the link opens the task's view in My tasks, and in the project's Tasks tab for a manager
        // (regression: the row buttons' loop used to overwrite $modal, so another popup showed)
        $this->get(route('my-tasks.task', $t))->assertOk()->assertSee('wire:key="ov-view-'.$t->id.'"', false);
        $this->actingAs($this->user('tang'))->get(route('project.task', [$t->project, $t]))->assertOk()
            ->assertSee('wire:key="ov-view-'.$t->id.'"', false)->assertDontSee('wire:key="ov-delay-', false);
    }

    public function test_brand_tasks_to_schedule_or_staff_are_waiting_for_the_campaign_managers(): void
    {
        $c = Campaign::where('name', 'Christmas Event')->firstOrFail();
        $neko = Brand::where('name', 'Neko89')->where('region', 'VN')->firstOrFail();
        $r = Rollout::where('title', 'Lucky Spin')->where('brand_id', $neko->id)->firstOrFail();
        $r->update(['client_ok_at' => now(), 'client_ok_by' => $this->user('orchid.minhanh')->id]);
        $empty = $c->rollouts()->where('stage', 'To do')->whereDoesntHave('people')->firstOrFail();
        $empty->update(['publish_at' => now()->addDays(10)]);

        $pm = User::findOrFail($c->members()->where('role', 'pm')->value('user_id'));
        $items = collect(Waiting::for($pm))->pluck('title');
        $this->assertContains('Schedule go-live: Lucky Spin · Neko89 (VN)', $items);
        $this->assertContains("Assign people: {$empty->title} · {$empty->brand->label()}", $items);

        // Gary is not on the campaign
        $this->assertFalse(collect(Waiting::for($this->user('gary')))->contains(fn ($w) => $w['link'][0] === 'roll'));

        // the link opens the brand task drawer
        $this->assertSame(route('campaign.roll', [$c, $r]), Waiting::url('roll', $r->id, $pm));
        $this->actingAs($pm);
        Livewire::test(CampaignPage::class, ['campaign' => $c, 'tab' => 'grid', 'roll' => $r])->assertSet('rid', $r->id)->assertSet('tab', 'grid');
    }

    public function test_a_review_nobody_acts_on_goes_up_to_the_gm(): void
    {
        $t = Task::where('status', '!=', TaskStatus::Done->value)->whereHas('project', fn ($q) => $q->where('status', 'active'))->firstOrFail();
        $gm = User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail();
        $this->assertNotSame($gm->id, $t->reviewer_id);
        $t->update(['status' => TaskStatus::InReview->value, 'done_on' => today()->subWeekdays(4)]);

        $stuck = collect(Waiting::for($gm))->first(fn ($w) => str_starts_with($w['title'], 'Stuck '));
        $this->assertNotNull($stuck);
        $this->assertSame('Stuck 4 working days: Review of '.$t->name, $stuck['title']);
        $this->assertStringContainsString('escalated to you', $stuck['sub']);
    }

    public function test_clients_have_a_bell_with_messages_only(): void   // since 2026-12-16: "Ready for you to test"
    {
        $this->actingAs($this->user('orchid.minhanh'))->get('/portal')->assertOk()->assertSee('id="np"', false)->assertSee('class="bell', false);
    }
}
