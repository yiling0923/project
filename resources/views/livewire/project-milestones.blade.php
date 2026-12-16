{{--
    Project › Milestones tab — same markup and classes as the mock (js/milestones.js milestonesTab / msList / msCard / msTimeline / msRoadmap + popups).
--}}
@php
    use App\Enums\TaskStatus;
    use App\Livewire\ProjectMilestones as PM;
    use App\Models\Project;
    use App\Support\WorkPeople;
    $p = $this->project;
    $ms = $p->milestones->sortBy('due_date')->values();
    $ok = $this->planOk();
    $addT = $this->canAddTask();
    $me = $this->me;
    $fmt = fn ($d) => $d ? $d->format('d/m/y') : '–';
    $days = fn ($n) => $n.' '.(abs($n) === 1 ? 'day' : 'days');
    $prChip = fn ($pri) => $pri === 'urgent' ? '<span class="chip c-red sm">Urgent</span>' : ($pri === 'low' ? '<span class="chip c-gray sm">Low</span>' : '');
    $bar = fn (int $pct, string $lv = '') => '<div class="bar '.($pct >= 100 ? 'done' : $lv).'"><i style="width:'.max(0, min(100, $pct)).'%"></i></div>';
    $dueLv = fn ($t) => in_array($t->status, [TaskStatus::Done, TaskStatus::InReview], true) ? '' : $t->dueLevel();
    $openTask = fn ($modal, $id) => "Livewire.dispatch('task-open', { modal: '{$modal}', id: {$id} })";
@endphp
<div>
<section class="card pad">
    <div class="sh"><div><h3>Milestones</h3><div class="small muted">Each milestone groups its tasks. Switch between the list, the timeline and the roadmap.</div></div>
        <div class="sh-r"><div class="kseg" role="group" aria-label="Milestone view">
            @foreach ([['list', 'list', 'List'], ['timeline', 'gantt-chart', 'Timeline'], ['roadmap', 'route', 'Roadmap']] as [$k, $icon, $l])
                <button type="button" class="{{ $view === $k ? 'on' : '' }}" aria-pressed="{{ $view === $k ? 'true' : 'false' }}" wire:click="setView('{{ $k }}')"><x-ic :name="$icon" />{{ $l }}</button>
            @endforeach
        </div>@if ($ok)<button type="button" class="btn sm" wire:click="openMilestone"><x-ic name="plus" />Milestone</button>@endif</div></div>

    @unless ($ok)
        @if (! $p->isLive() || $p->isShelved())<div class="lock">The project is not active, so planning is closed.</div>
        @elseif ($this->ownTasksOnly())<div class="lock">You can add your own tasks with the + on a milestone. Only the CEO, the GM, a Project Manager, a PIC or the department Head can add milestones or give tasks to others.</div>
        @else<div class="lock">Only the CEO, the GM, a Project Manager, a PIC or the department Head can add milestones and tasks.</div>@endif
    @endunless

    @if ($ms->isEmpty())
        <div class="ms-empty"><x-ic name="flag" /><b>No milestones yet.</b><span>{{ $ok ? 'Add the first milestone. Tasks are added inside a milestone, so there are no tasks until there is one.' : 'Tasks can only be added once the project has a milestone.' }}</span></div>

    @elseif ($view === 'list')
        {{-- ===== List (mock msList / msCard) ===== --}}
        @php
            $infos = $ms->mapWithKeys(fn ($m) => [$m->id => $this->msInfo($m)]);
            $allDone = $infos->every(fn ($x) => $x['st'] === 'done');
            $order = $allDone ? $ms : $ms->filter(fn ($m) => $infos[$m->id]['st'] !== 'done')->concat($ms->filter(fn ($m) => $infos[$m->id]['st'] === 'done'))->values();
        @endphp
        <div class="ms-list">
            @foreach ($order as $m)
                @php
                    $x = $infos[$m->id]; $n = $ms->search(fn ($y) => $y->id === $m->id) + 1; $done = $x['st'] === 'done';
                    $open = true;   // always show every task (user 2026-12-09)
                    $toggle = $done && ! $allDone ? "toggle('opened', {$m->id})" : "toggle('shut', {$m->id})";
                    $msLv = $x['late'] ? 'red' : ($done ? '' : ((int) today()->diffInDays($m->due_date, false) <= 1 ? 'red' : ((int) today()->diffInDays($m->due_date, false) <= 2 ? 'amber' : '')));
                @endphp
                <div class="ms {{ $done ? 'is-done' : '' }}" wire:key="ms-{{ $m->id }}">
                    <div class="ms-h">
                        <span class="dot {{ $x['late'] ? 'late' : ($x['st'] === 'ready' ? 'now' : $x['st']) }}">@if ($done)<x-ic name="check" />@else{{ $n }}@endif</span>
                        <div class="t"><b>{{ $m->name }}</b><span class="xs muted">Due <span class="{{ $x['late'] || ($x['st'] !== 'done' && $m->due_date->isToday()) ? 'due-red' : '' }}">{{ $fmt($m->due_date) }}</span> · Owner {{ $m->owner?->name ?? '—' }} · Stage {{ Project::BAR[$m->stage_index ?? 0] }}</span></div>
                        <div class="ms-prog"><div class="xs muted">{{ $x['L']->count() ? "{$x['done']} of {$x['L']->count()} tasks done · {$x['pct']}%" : 'No tasks yet' }}</div>{!! $bar($x['pct'], $msLv) !!}</div>
                        @if ($x['late'])<span class="chip c-red">Overdue</span>@elseif ($done)<span class="chip c-green">Completed</span>@elseif ($x['st'] === 'ready')<span class="chip c-green" data-tip="Counts as completed on {{ $fmt($m->due_date) }}, or when the stage is finished early">All tasks done</span>@elseif ($x['st'] === 'now')<span class="chip c-sky">In progress</span>@else<span class="chip c-gray">Not started</span>@endif
                        @if ($ok || $addT)<span class="tact">@if ($ok)<x-ib icon="pencil" tip="Edit milestone" tone="bd" wire:click="openMilestone({{ $m->id }})" />@endif @if ($addT)<x-ib icon="plus" tip="Add task" tone="bd" wire:click="openTask({{ $m->id }})" />@endif</span>@endif
                    </div>
                    @if ($open)
                        @if ($x['L']->isNotEmpty())
                            <div class="scroll"><table class="tbl mst"><colgroup><col style="width:24%"><col style="width:17%"><col style="width:9%"><col style="width:11%"><col style="width:8%"><col style="width:11%"><col style="width:9%"><col style="width:11%"></colgroup>
                                <thead><tr><th>Task</th><th>Assigned to</th><th>Created</th><th>Due</th><th>Time used</th><th>Progress</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                                @foreach ($this->groups($x['L']) as $g)
                                    @if ($g->count() > 1)
                                        @php $ag = $this->agg($g); $rep = $g->first(fn ($t) => ! in_array($t->status, [TaskStatus::InReview, TaskStatus::Done], true)) ?? $g->first(); $gOpen = in_array($rep->group_key, $grpOpen, true); @endphp
                                        <tr class="grp" wire:key="g-{{ $rep->group_key }}"><td class="tn"><b style="display:inline-flex;align-items:center;gap:6px"><button type="button" class="gt-tg {{ $gOpen ? 'open' : '' }}" aria-expanded="{{ $gOpen ? 'true' : 'false' }}" aria-label="{{ $gOpen ? 'Hide' : 'Show' }} the {{ $ag['n'] }} people" wire:click="toggleGroup('{{ $rep->group_key }}')"><x-ic name="chevron-right" /></button>{{ $rep->name }}</b> {!! $prChip($rep->priority->value ?? $rep->priority) !!}<div class="wc"><span class="chip sm c-sky">{{ $ag['n'] }} people share this task</span></div></td>
                                            <td><span class="who-c"><span class="avs">@foreach ($g->take(4) as $gt)<span class="av sm" style="{{ $gt->assignee?->avatarStyle() }}" data-tip="{{ $gt->assignee?->name }}">{{ $gt->assignee?->initials() }}</span>@endforeach</span><span><b>{{ $g->map(fn ($t) => explode(' ', (string) $t->assignee?->name)[0])->implode(', ') }}</b><small>{{ $ag['n'] }} people</small></span></span></td>
                                            <td class="nowrap">{{ $fmt($rep->created_on) }}</td><td class="nowrap"><b class="{{ $g->contains(fn ($gt) => $gt->isDueOrLate()) ? 'due-red' : '' }}">{{ $fmt($rep->due_date) }}</b></td><td class="nowrap">–</td>
                                            <td class="pcol"><b>{{ $ag['pr'] }}%</b>{!! $bar($ag['pr']) !!}<span class="xs muted">average of {{ $ag['n'] }} people</span></td>
                                            <td><span class="chip {{ PM::TC[$ag['st']] ?? 'c-gray' }}">{{ $ag['st'] }}</span>@if (! in_array($ag['st'], ['Done', 'Not started'], true))<div class="xs muted" style="margin-top:4px">{{ $ag['sub'] }} of {{ $ag['n'] }} submitted</div>@endif</td>
                                            <td><div class="tact"><x-ib icon="eye" tip="View task" onclick="{{ $openTask('view', $rep->id) }}" />@if ($addT && ! $this->ownTasksOnly() && $rep->status !== TaskStatus::Done)<x-ib icon="pencil" tip="Edit task" onclick="{{ $openTask('edit', $rep->id) }}" />@endif</div></td></tr>
                                        @if ($gOpen)@foreach ($g as $t)@include('livewire.partials.ms-task-row', ['t' => $t, 'sub' => true])@endforeach @endif
                                    @else
                                        @include('livewire.partials.ms-task-row', ['t' => $g->first(), 'sub' => false])
                                    @endif
                                @endforeach
                            </tbody></table></div>
                        @else
                            <div class="ms-none">{{ $p->tasks->where('milestone_id', $m->id)->isNotEmpty() ? 'No tasks assigned to you in this milestone.' : 'No tasks yet.'.($addT ? ' Click + to add the first task.' : '') }}</div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

    @elseif ($view === 'timeline')
        @include('livewire.partials.ms-timeline')

    @else
        @include('livewire.partials.ms-roadmap')
    @endif
</section>

{{-- the task list's popups (View task, Edit task, updates …) --}}
<livewire:task-list scope="project" :project-id="$p->id" :popups-only="true" :key="'tlp-'.$p->id" />

@if ($modal)
    <div class="overlay" id="overlay" wire:key="ov-ms-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
    @if ($modal === 'ms')
        @php $m = $mid ? $ms->firstWhere('id', $mid) : null; $req = '<b class="req">*</b>'; @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="ms-title" wire:submit="saveMilestone" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic :name="$m ? 'pencil' : 'flag'" /></span><div style="flex:1;min-width:0"><h3 id="ms-title" style="padding-top:0">{{ $m ? 'Edit milestone' : 'Add a milestone' }}</h3><div class="small muted">{{ $p->name }} · {{ $fmt($p->start_date) }} → {{ $fmt($p->end_date) }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="full"><label for="ms-n">Milestone name {!! $req !!}</label><input class="input" id="ms-n" maxlength="150" @unless ($m) placeholder="e.g. Payment module" @endunless wire:model="f.name" autofocus></div>
                @if (! $m)
                    @php
                        $lo = $this->lo(); $span = max(1, $lo->diffInDays($p->end_date)); $pos = fn ($d) => max(0, min(100, $lo->diffInDays(\Illuminate\Support\Carbon::parse($d), false) / $span * 100));
                    @endphp
                    <div class="full" x-data="{ due: $wire.entangle('f.due') }"><div class="mdp"><div class="mdp-h"><span>{{ $fmt($lo) }}</span><span>Project end {{ $fmt($p->end_date) }}</span></div>
                        <div class="mdp-bar">@foreach ($ms as $em)<i class="ms-d" style="left:{{ $pos($em->due_date) }}%" data-tip="{{ $em->name }} · {{ $fmt($em->due_date) }}"></i>@endforeach<i class="ms-n" x-bind:style="'left:' + Math.max(0, Math.min(100, (new Date(due) - new Date('{{ $lo->toDateString() }}')) / 864e5 / {{ $span }} * 100)) + '%'"></i></div>
                        <div class="mdp-k"><span><i class="ms-d"></i> existing milestone</span><span><i class="ms-n"></i> this milestone</span></div>
                        <div class="mdp-q">@foreach ($this->quickDates() as [$l, $d])<button type="button" class="qd" x-on:click="due = '{{ $d }}'"><b>{{ $l }}</b><small>{{ date('d/m/y', strtotime($d)) }}</small></button>@endforeach</div></div></div>
                @endif
                {{-- php block on its own line: "endphp" straight before curly braces shows the code as text --}}
                @php
                    $last = $m ? $p->tasks->where('milestone_id', $m->id)->max('due_date') : null;
                    // the calendar only offers days inside the project (user 2026-11-24); saveMilestone checks the same
                    $minDue = $m ? ($last && $last->gt($p->start_date) ? $last : $p->start_date) : $this->lo();
                @endphp
                <div class="{{ $m ? '' : 'full' }}"><label for="f-due">Due date {!! $req !!}</label><input class="input" id="f-due" type="date" min="{{ $minDue->toDateString() }}" max="{{ $p->end_date->toDateString() }}" wire:model.live="f.due">
                    <div class="xs muted" style="margin-top:4px">@if ($m){{ $last ? 'Its tasks are due up to '.$fmt($last).', so it cannot be earlier.' : 'Between '.$fmt($p->start_date).' and '.$fmt($p->end_date).'.' }}@else Pick a quick date above or type your own. It must fall between {{ $fmt($this->lo()) }} and {{ $fmt($p->end_date) }}.@endif</div></div>
                <div class="{{ $m ? '' : 'full' }}"><label for="ms-o">Milestone owner {!! $req !!}</label><x-pick id="ms-o" :options="$this->ownerOptions($m?->owner_id)->map(fn ($o) => ['id' => $o[0], 'label' => $o[1], 'group' => ''])" model="f.owner" placeholder="Choose the owner" />
                    @unless ($m)<div class="xs muted" style="margin-top:4px">A Project Manager or a PIC of this project.</div>@endunless</div>
                <div class="full"><label for="ms-s">Project stage {!! $req !!}</label><select class="input" id="ms-s" wire:model="f.stg">@foreach ($this->stageOptions($m?->stage_index) as $i => $b)<option value="{{ $i }}">{{ $b }}</option>@endforeach</select>
                    @unless ($m)<div class="xs muted" style="margin-top:4px">The stage this milestone belongs to. Stage progress is worked out from its milestones.</div>@endunless</div>
                @if ($m)<div class="full"><label for="ms-r">Reason for the change <span class="muted xs">(optional)</span></label><textarea class="input" id="ms-r" rows="3" maxlength="1000" wire:model="f.reason"></textarea></div>@endif
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $m ? 'Save changes' : 'Add milestone' }}</button></div>
        </form>
    @elseif ($modal === 'task')
        @php $m = $ms->firstWhere('id', $mid); $req = '<b class="req">*</b>'; @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="ms-title" wire:submit="saveTask" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="list-plus" /></span><div style="flex:1;min-width:0"><h3 id="ms-title" style="padding-top:0">Add a task</h3><div class="small muted">{{ $p->name }} · {{ $m?->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="full"><label for="t-n">Task name {!! $req !!}</label><input class="input" id="t-n" maxlength="200" wire:model="f.name" autofocus></div>
                <div class="full"><label for="t-d">Description</label><textarea class="input grow" id="t-d" rows="5" maxlength="2000" wire:model="f.desc" placeholder="What needs to be done? Add any details the person should know."></textarea></div>
                <div class="full"><label for="t-lk">Material (Optional)</label><textarea class="input grow" id="t-lk" rows="3" maxlength="1000" placeholder="API or staging link, Figma, files, notes (one per line)" wire:model="f.link"></textarea></div>
                <div><label for="t-due">Due date {!! $req !!}</label><input class="input" id="t-due" type="date" min="{{ today()->toDateString() }}" @if ($m) max="{{ $m->due_date->toDateString() }}" @endif wire:model="f.due"><div class="xs muted" style="margin-top:4px">No later than the milestone ({{ $fmt($m?->due_date) }}).</div></div>
                <div><label for="t-pri">Priority {!! $req !!}</label><select class="input" id="t-pri" wire:model="f.pri">@foreach (\App\Livewire\WorkList::PRIORITIES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                @php $pics = $this->picOptions(); @endphp
                @if ($pics->isEmpty())
                    <div class="full"><label>Assign to {!! $req !!}</label><div class="note"><x-ic name="info" /><span>This project has no PIC yet. Add one in People &amp; roles first.</span></div></div>
                @elseif ($this->ownTasksOnly())
                    <div class="full"><div class="note self"><x-ic name="info" /><span>This task is assigned to you. Your PIC reviews it when you finish.</span></div></div>
                @elseif ($this->peopleOptions()->isEmpty())
                    <div class="full"><label>Assign to {!! $req !!}</label><div class="note"><x-ic name="info" /><span>No members yet. Add people in Project Team › Manage first.</span></div></div>
                @else
                    <div class="full">
                        @include('livewire.partials.people-pick', ['field' => 'who', 'label' => 'Assign to', 'req' => true, 'options' => $this->peopleOptions(), 'value' => $f['who'] ?? [], 'add' => 'Add a person…', 'empty' => 'No one chosen yet', 'help' => 'Members of this project. The PIC of their department reviews the work. Each person gets their own copy of the task.'])
                    </div>
                @endif
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Add task</button></div>
        </form>
    @endif
    </div>
@endif
</div>
