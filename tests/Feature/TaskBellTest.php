<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Notify;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every task action reaches the task's people; the GM only when he is one of them (user 2026-11-25). */
class TaskBellTest extends TestCase
{
    use RefreshDatabase;

    private function task(): array
    {
        $this->seed(PmsDemoSeeder::class);
        $p = Project::whereHas('members', fn ($m) => $m->where('role', 'pic'))->whereHas('members', fn ($m) => $m->where('role', 'pm'))->firstOrFail();
        $pic = User::findOrFail($p->roleIds('pic')[0]);
        $pm = User::findOrFail($p->roleIds('pm')[0]);
        $team = [$pic->id, $pm->id, ...$p->roleIds('designer')];
        $gm = User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->whereNotIn('id', $team)->firstOrFail();
        [$a, $b] = User::whereNotIn('id', [...$team, $gm->id])->where('is_active', true)->take(2)->get()->all();
        $m = Milestone::create(['project_id' => $p->id, 'name' => 'M', 'due_date' => today()->addDays(9), 'owner_id' => $pic->id, 'stage_index' => 0]);
        $t = Task::create(['project_id' => $p->id, 'milestone_id' => $m->id, 'assignee_id' => $a->id, 'reviewer_id' => $pic->id, 'name' => 'Build login',
            'status' => TaskStatus::NotStarted, 'priority' => 'normal', 'progress' => 0, 'due_date' => today()->addDays(5), 'created_on' => today()]);

        return [$p, $t, $pic, $pm, $gm, $a, $b];
    }

    private function got(User $u, string $title): bool
    {
        return UserNotification::where('user_id', $u->id)->where('title', 'like', $title.'%')->exists();
    }

    public function test_start_and_progress_reach_the_pic_and_pm_but_not_the_gm(): void
    {
        [$p, $t, $pic, $pm, $gm, $a] = $this->task();
        $gmBefore = UserNotification::where('user_id', $gm->id)->count();
        Notify::fanout($p, 'Started', 'Build login · Not started → In progress', null, $t, $a);
        Notify::fanout($p, 'Progress update', 'Build login · 0% → 40%', null, $t, $a);
        $this->assertTrue($this->got($pic, $a->name.' started: Build login'));
        $this->assertTrue($this->got($pic, $a->name.' updated progress: Build login'));
        $this->assertTrue(UserNotification::where('user_id', $pm->id)->where('title', 'like', '%Build login')->count() >= 2);
        $this->assertSame($gmBefore, UserNotification::where('user_id', $gm->id)->count());
        $this->assertFalse($this->got($pic, $a->name.' started '.$p->name));   // not the project's "started" message
    }

    public function test_a_new_assignee_is_given_the_task_and_the_old_one_is_told(): void
    {
        [$p, $t, $pic, , , $a, $b] = $this->task();
        $t->update(['assignee_id' => $b->id]);
        Notify::fanout($p, 'Task edited', "Build login · assignee: {$a->name} → {$b->name}", 'busy', $t->fresh(), $pic);
        Notify::movedAway([$a->id, $pic->id], $t->fresh(), 'Now with '.$b->name, $pic);
        $this->assertTrue($this->got($b, 'You were given a task'));
        $this->assertFalse($this->got($b, 'Task edited'));
        $this->assertTrue($this->got($a, 'Task moved: Build login'));
    }
}
