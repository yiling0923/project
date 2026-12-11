<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Models\FeatureTask;
use App\Models\Task;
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

    public function render()
    {
        $me = Auth::user();
        $open = Task::where('assignee_id', $me->id)->where('status', '!=', TaskStatus::Done->value)
            ->whereHas('project', fn ($p) => $p->where('status', '!=', 'cancelled'))->count()
            + FeatureTask::where('assignee_id', $me->id)->whereNull('done_at')->whereHas('feature.campaign', fn ($c) => $c->where('status', 'active'))->count();

        return view('livewire.my-tasks', ['open' => $open])
            ->layout('layouts.pms', ['crumb' => 'Work', 'current' => 'mytasks'])
            ->title('My tasks');
    }
}
