<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TaskList;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\LiveSync;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * User 2026-11-25:
 *  - order: 🚩 flagged first, then due today / late, Done last
 *  - every task action tells the task's people (assignee, PIC, PMs, Designers); whoever must act gets their own message
 *  - live sync: /sync answers "anything new?"; pop-out cards for new notifications; the once-a-day "Today" card
 */
class LiveSyncTest extends TestCase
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

    public function test_flagged_first_then_due_today_or_late_then_the_rest_done_last(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($gary);
        $mine = Task::where('assignee_id', $gary->id)->where('status', '!=', TaskStatus::Done->value)->get();
        $this->assertGreaterThanOrEqual(3, $mine->count());
        Task::where('assignee_id', $gary->id)->update(['blocked_since' => null, 'blocked_category' => null]);
        [$a, $b] = [$mine[0], $mine[1]];
        $a->update(['due_date' => today()->addDays(20), 'blocked_since' => today(), 'blocked_category' => 'Waiting for the client', 'blocked_by' => $gary->id]);
        $b->update(['due_date' => today(), 'status' => TaskStatus::InProgress]);

        $list = Livewire::test(TaskList::class, ['scope' => 'mine'])->instance()->list;
        $this->assertSame($a->id, $list[0]->id);   // 🚩 first, even though it is due in 20 days
        $this->assertSame(1, $list->firstWhere('id', $b->id)->rank());   // due today: with the late ones, right after the flags
        $this->assertSame(1, $list[1]->rank());
        $ranks = $list->map(fn ($t) => $t->rank())->all();
        $sorted = $ranks;
        sort($sorted);
        $this->assertSame($sorted, $ranks);       // Done last
    }

    public function test_submit_tells_the_pic_to_review_and_the_pm_and_designer_too(): void
    {
        $gary = $this->user('gary');
        $t = Task::where('assignee_id', $gary->id)->where('status', TaskStatus::InProgress->value)->firstOrFail();
        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'submit', $t->id)->set('f.note', 'All done and tested')->call('save')->assertSet('modal', null);

        $this->assertTrue(UserNotification::where('user_id', $t->reviewer_id)->where('kind', 'act')->where('title', 'Ready for your review: '.$t->name)->exists());
        $others = \App\Support\Notify::taskPeople($t->project, $t->fresh());
        foreach (array_diff($others, [$t->reviewer_id, $gary->id]) as $id) {
            $this->assertTrue(UserNotification::where('user_id', $id)->where('kind', 'info')->where('title', 'Gary · Submitted for review: '.$t->name)->exists(), "user {$id}");
        }
        $this->assertFalse(UserNotification::where('user_id', $gary->id)->where('title', 'like', '%'.$t->name.'%')->where('created_at', '>=', now()->subMinute())->exists());
    }

    public function test_sync_says_nothing_new_until_something_changes_then_the_tray_has_it(): void
    {
        $pic = $this->user('gan.siong.yi');
        $this->actingAs($pic);
        $v = LiveSync::stamp($pic);
        $n = LiveSync::lastNote($pic);
        $this->postJson(route('sync'), ['v' => $v, 'n' => $n, 'idle' => 0])->assertOk()->assertExactJson(['s' => 1]);

        // Gary submits: the PIC's next ask sees it
        $gary = $this->user('gary');
        $t = Task::where('assignee_id', $gary->id)->where('reviewer_id', $pic->id)->where('status', TaskStatus::InProgress->value)->firstOrFail();
        $this->actingAs($gary);
        Livewire::test(TaskList::class, ['scope' => 'mine'])->call('open', 'submit', $t->id)->set('f.note', 'Ready to check')->call('save');

        $this->actingAs($pic);
        $j = $this->postJson(route('sync'), ['v' => $v, 'n' => $n, 'idle' => 0])->assertOk()->json();
        $this->assertNotSame($v, $j['v']);
        $this->assertGreaterThan($n, $j['n']);
        $this->assertIsInt($j['bell']);
        $this->assertNotEmpty($j['fresh']);   // the bell dings and shakes

        // the card: "Ready for your review" opens the Accept popup straight away
        $card = collect($j['pops'])->firstWhere('title', 'Ready for your review: '.$t->name);
        $this->assertNotNull($card);
        $this->assertSame(['task', $t->id, 'accept'], [$card['lt'], $card['lid'], $card['act']]);

        // opening the card reads it (in the bell too), so the card is gone
        Livewire::test(\App\Livewire\Bell::class)->dispatch('bell-go', t: 'task', id: $t->id, nid: $card['id'], act: 'accept')
            ->assertRedirectContains('/tasks/'.$t->uuid.'/accept');
        $this->assertNotNull(UserNotification::find($card['id'])->read_at);
        $this->assertNotContains($card['id'], array_column(LiveSync::pops($pic), 'id'));
    }

    public function test_an_idle_page_still_signs_out(): void
    {
        $this->actingAs($this->user('gary'));
        $limit = (int) config('session.lifetime') * 60;
        $this->postJson(route('sync'), ['v' => 'x', 'n' => 0, 'idle' => $limit + 1])->assertOk()->assertJson(['out' => route('login')]);
        $this->assertGuest();
    }

    public function test_the_bell_opens_by_itself_once_a_day_and_the_page_has_the_sync_settings(): void
    {
        Cache::flush();
        $pic = $this->user('gan.siong.yi');
        $this->actingAs($pic);
        $first = $this->get('/my-tasks')->assertOk()->assertSee('window.PMS_SYNC', false)->assertSee('id="pops"', false)->assertDontSee('tray-chip', false);
        $this->assertStringContainsString('"open":true', $first->getContent());
        $this->assertStringContainsString('"v":""', $first->getContent());   // the first ask brings the cards
        $this->assertIsArray($this->postJson(route('sync'), ['v' => '', 'n' => 0, 'idle' => 0])->json('pops'));

        // To do lines open the popup straight away: Review → Accept, Extension → Approve
        $t = Task::where('reviewer_id', $pic->id)->where('assignee_id', '!=', $pic->id)->firstOrFail();
        $this->assertStringEndsWith('/tasks/'.$t->uuid.'/accept', \App\Support\Waiting::taskLink($t, $pic, 'accept'));
        $t->update(['status' => TaskStatus::InReview]);
        $this->get(\App\Support\Waiting::taskLink($t, $pic, 'accept'))->assertOk()->assertSee('Return it instead');
        $this->assertStringContainsString('"every":'.config('pms.sync_seconds'), $first->getContent());
        // second page of the day: it does not open by itself
        $this->assertStringContainsString('"open":false', $this->get('/my-tasks')->getContent());
    }

    public function test_clients_sync_their_messages_only(): void   // clients got a bell on 2026-12-16 (Ready for you to test)
    {
        $this->actingAs($this->user('orchid.minhanh'));
        $this->postJson(route('sync'))->assertOk()->assertJsonPath('bell', 0);
    }
}
