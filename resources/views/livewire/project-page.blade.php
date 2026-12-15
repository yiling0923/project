{{--
    Work › one project — same markup and classes as the mock (js/project.js PAGES.project / overviewTab / stagesCard / teamCard / scheduleCard).
--}}
@php
    use App\Livewire\ProjectPage;
    use App\Models\Project;
    use App\Support\ProjectStages;
    use App\Support\WorkPeople;
    $p = $this->project;
    $a = $this->access;
    $me = $this->me;
    $ts = $this->visibleTasks;
    $od = $p->isLive() ? $ts->filter->isOverdue()->values() : collect();
    $late = $p->isLive() && $p->stage < 5 && $p->end_date->lt(today());
    $priChip = $p->priority === 'urgent' ? '<span class="chip c-red">Urgent</span>' : ($p->priority === 'low' ? '<span class="chip c-gray">Low</span>' : '');
    $days = fn ($n) => $n.' '.(abs($n) === 1 ? 'day' : 'days');
@endphp
<div>
    @php
        $prog = $ts->count() ? (int) round($ts->avg(fn ($t) => $t->prog())) : 0;
        $leftD = (int) today()->diffInDays($p->end_date, false);
        $startIn = (int) today()->diffInDays($p->start_date, false);
        $timeLeft = $p->isClosed() ? 'Closed' : ($startIn > 0 ? 'Starts in '.$days($startIn) : ($leftD < 0 ? $days(-$leftD).' late' : $days($leftD)));
        $canEditTeam = $a->canEdit($p) && ! $p->isClosed();
        $dn = $p->members->whereIn('role', ['pm', 'pic'])->firstWhere('confirmation', 'declined');
        $roleIds = $p->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id');
        $workerIds = $p->members->pluck('user_id')->merge($p->tasks->pluck('assignee_id'))->unique()->values();
        $workers = \App\Models\User::with('employee.department')->whereIn('id', $workerIds)->get()->reject(fn ($u) => $roleIds->contains($u->id))->sortBy(fn ($u) => $workerIds->search($u->id))->values();
        $groups = [['Project managers', $p->members->where('role', 'pm')->pluck('user')->filter()], ['PIC', $p->members->where('role', 'pic')->pluck('user')->filter()],
            ['Designers', $p->members->where('role', 'designer')->pluck('user')->filter()], ['Members', $workers]];
    @endphp
    <div class="phero-row">
    <section class="card pad phead phero">
        <div class="ptop">
            <div class="ring" style="--p:{{ $prog }}" data-tip="Average progress of the tasks"><span>{{ $prog }}%</span></div>
            <div class="pmid">
                <div class="wc"><span class="idtag">{{ $p->code() }}</span>{!! $priChip !!}@if ($late)<span class="chip c-red">Past end date</span>@endif</div>
                @if ($p->description)<p class="small pdesc">{{ $p->description }}</p>@endif
            </div>
        </div>
        <div class="pstats">
            @php $tot = max(1, $p->start_date->diffInDays($p->end_date)); $pass = (int) min(100, max(0, round($p->start_date->diffInDays(today(), false) / $tot * 100))); @endphp
            <div class="sch-m"><small>Schedule</small><b>{{ $p->start_date->format('d M') }} → {{ $p->end_date->format('d M Y') }}</b>
                <div class="tl {{ $late ? 'late' : '' }}" data-tip="Today is {{ $pass }}% of the way through the planned time"><i style="width:{{ $pass }}%"></i><u style="left:{{ $pass }}%"></u></div><span class="xs muted">{{ $pass }}% of the time has passed</span></div>
            <div><small>Time left</small><b class="{{ $late ? 'red' : '' }}">{{ $timeLeft }}</b></div>
            <div><small>Tasks done</small><b>{{ $ts->where('status', \App\Enums\TaskStatus::Done)->count() }} of {{ $ts->count() }}</b></div>
            <div><small>Overdue</small><b class="{{ $od->count() ? 'red' : '' }}">@if ($od->count())<button type="button" class="od-btn" wire:click="setTab('tasks')" data-tip="Show the overdue tasks">{{ $od->count() }} · View<x-ic name="chevron-right" /></button>@else{{ $od->count() }}@endif</b></div>
            <div><small>Company</small><b>{{ $p->clientLabel() }}</b></div>
            <div><small>Opened by</small><b>{{ $p->opener?->name ?? '—' }} · {{ $p->opened_on?->format('d/m/y') }}</b></div>
        </div>
    </section>
    <section class="card pad pt-card">
        <div class="sh"><div><h3>Project team</h3></div>
            <div class="sh-r">@if ($canEditTeam)<button type="button" class="btn sm sec" wire:click="openRoles"><x-ic name="user-cog" />Manage</button>@endif</div></div>
        @php [$pmLabel, $pmUsers] = $groups[0]; @endphp
        @if ($pmUsers->isNotEmpty())
            <div class="pt-lead"><small>{{ $pmUsers->count() > 1 ? 'Project managers' : 'Project manager' }}</small><b>@foreach ($pmUsers as $u)<span data-tip="{{ WorkPeople::line($u) }}">{{ $u->name }}</span>@if (! $loop->last), @endif @endforeach</b></div>
        @endif
        <div class="pt-rows">
        @foreach (array_slice($groups, 1) as [$label, $users])
            @if ($users->isNotEmpty())
                <div class="pt-r"><span class="pt-l">{{ $label }}</span><div class="pt-n">@foreach ($users as $u)<span data-tip="{{ WorkPeople::line($u) }}">{{ $u->name }}</span>@if (! $loop->last), @endif @endforeach</div></div>
            @endif
        @endforeach
        </div>
        @if ($dn)<div class="alert" style="margin-top:8px"><x-ic name="circle-x" /><div><b>Declined by {{ $dn->user?->name }}.</b> Use Manage to choose someone else.</div></div>@endif
    </section>
    </div>

    {{-- status banner (mock statusBanner) --}}
    @if ($p->isShelved())
        <div class="alert gray"><x-ic name="archive" /><div><b>Archived on {{ $p->archived_on?->format('d/m/y') }}.</b> {{ $p->archive_category }}@if ($p->archive_note): {{ $p->archive_note }}@endif. Work is stopped. Use Restore to bring it back.</div></div>
    @elseif ($p->status === 'paused' && $p->hold_since)
        @php $d = $p->hold_since->diffInDays(today()); @endphp
        <div class="alert warn"><x-ic name="pause" /><div><b>On hold since {{ $p->hold_since->format('d/m/y') }} ({{ $days((int) $d) }}).</b> {{ $p->hold_category }}@if ($p->hold_note): {{ $p->hold_note }}@endif.@if ($p->hold_until) Expected back: {{ $p->hold_until->format('d/m/y') }}.@endif Work is stopped and tasks are not counted as late.</div></div>
    @elseif ($p->status === 'completed')
        <div class="alert ok"><x-ic name="circle-check" /><div><b>Completed on {{ $p->closed_on?->format('d/m/y') }}.</b> {{ $p->tasks->where('status', \App\Enums\TaskStatus::Done)->count() }} of {{ $p->tasks->count() }} tasks done.@if ($p->close_note) {{ $p->close_note }}@endif</div></div>
    @endif

    {{-- overdue: no banner (user 2026-12-10) — the Overdue figure above is a red button, and the Tasks tab shows a red count --}}

    <div class="ptabs" role="tablist">
        @foreach (ProjectPage::TABS as [$k, $icon, $l])
            @continue($this->overviewOnly && $k !== 'overview')
            <button type="button" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="ptab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')"><x-ic :name="$icon" />{{ $l }}@if ($k === 'tasks' && $od->count())<span class="n od">{{ $od->count() }} overdue</span>@endif</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        @include('livewire.partials.project-overview')
    @elseif ($tab === 'milestones')
        @include('livewire.partials.project-stage-bars')
        <livewire:project-milestones :pid="$p->id" :key="'pm-'.$p->id" />
    @elseif ($tab === 'tasks')
        @if ($p->isShelved())
            <section class="card pad"><div class="sh"><div><h3>Tasks</h3></div></div>
                <div class="alert gray"><x-ic name="archive" /><div><b>This project is archived.</b> Its tasks are hidden and come back when the project is restored from the Archive.</div></div></section>
        @else
            <livewire:task-list scope="project" :project-id="$p->id" heading="Tasks" :key="'pt-'.$p->id" />
        @endif
    @else
        <livewire:work-activity type="project" :wid="$p->id" :key="'pa-'.$p->id" />
    @endif

    @include('livewire.partials.work-list-popups')
    @include('livewire.partials.project-popups')
</div>
