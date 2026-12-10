<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Models\FeatureTask;
use App\Models\Task;
use App\Support\Notify;
use App\Support\WorkLog;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Work › My tasks (mock js/mytasks.js, Step 8).
 * Top: your tasks from every project. Below: tasks you review or manage (Accept / Return / Reopen happen there).
 */
class MyTasks extends Component
{
    #[On('tasks-changed')]
    #[On('live-sync')]   // the counts on the tabs (user 2026-11-25)
    public function refresh(): void {}

    /** Tick off one of your feature tasks (the small to-do lists inside a campaign feature). */
    public function doneFeatureTask(int $id): void
    {
        $t = FeatureTask::with('feature.campaign')->where('assignee_id', Auth::id())->whereNull('done_at')->find($id);
        $c = $t?->feature?->campaign;
        if (! $t || ! $c || ! $c->isLive()) {
            return;
        }
        $t->update(['done_at' => now(), 'done_by' => Auth::id()]);
        WorkLog::record($c, Auth::user(), 'Feature task done', "{$t->feature->name} · {$t->name}");
        Notify::send($t->created_by, 'info', Auth::user()->name.' finished a task: '.$t->name, "{$c->name} · {$t->feature->name}", 'campaign', $c->id, Auth::user());
        $this->dispatch('toast', message: 'Task done', icon: 'check');
    }

    public function render()
    {
        $me = Auth::user();
        $featureTasks = FeatureTask::with('feature.campaign')->where('assignee_id', $me->id)->whereNull('done_at')
            ->whereHas('feature.campaign', fn ($c) => $c->where('status', 'active'))
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('id')->get();
        $open = Task::where('assignee_id', $me->id)->where('status', '!=', TaskStatus::Done->value)
            ->whereHas('project', fn ($p) => $p->where('status', '!=', 'cancelled'))->count();

        return view('livewire.my-tasks', ['open' => $open, 'featureTasks' => $featureTasks])
            ->layout('layouts.pms', ['crumb' => 'Work', 'current' => 'mytasks'])
            ->title('My tasks');
    }
}
