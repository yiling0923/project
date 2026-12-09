{{-- Campaign › Overview (mock campStagesCard + segBar, campTeamCard, linksCard, campScheduleCard, reqCard, preCard) --}}
@php
    use App\Models\Rollout;
    use App\Support\RolloutRules as RR;
    use App\Support\WorkPeople;
    $flow = array_slice(Rollout::STAGES, 0, 5);
    $first = $all->reject(fn ($r) => $r->stage === 'On hold')->reduce(fn ($m, $r) => min($m, array_search($r->stage, $flow, true)), 99);
    $hold = $all->where('stage', 'On hold')->count();
    $canEdit = $a->canEdit($c) && ! $c->isClosed();
@endphp
<section class="card pad">
    <div class="sh"><div><h3>Campaign stages</h3><div class="small muted">Where the brand tasks are now</div></div>
        @if ($canEdit)<div class="sh-r"><button type="button" class="btn sm sec" wire:click="openRoles"><x-ic name="user-cog" />People &amp; roles</button></div>@endif</div>
    <div class="stp">
        @foreach ($flow as $i => $s)
            @php $n = $all->where('stage', $s)->count(); $st = $all->isEmpty() ? 'next' : ($i < $first ? 'done' : ($i === $first ? ($s === 'Live' ? 'done' : 'now') : 'next')); @endphp
            <div class="st {{ $st }}"><span class="sd">@if ($st === 'done')<x-ic name="check" />@else{{ $i + 1 }}@endif</span>
                <div class="stt"><small>{{ ['done' => 'Done', 'now' => 'In progress', 'next' => 'Next'][$st] }}</small><b>{{ $s }}</b><span>{{ $n }} brand {{ $n === 1 ? 'task' : 'tasks' }}</span></div></div>
        @endforeach
    </div>
    <div class="segbar">@foreach (Rollout::STAGES as $s)@php $n = $all->where('stage', $s)->count(); @endphp @if ($n)<i style="flex:{{ $n }};background:{{ RR::COLOR[$s] }}" data-tip="{{ $s }}: {{ $n }}"></i>@endif @endforeach</div>
    <div class="xs muted st-how"><x-ic name="info" />The campaign is complete when every brand task is Live.@if ($hold) {{ $hold }} on hold.@endif</div>
    @php $preLeft = \App\Support\RolloutRules::prerequisitesLeft($c ?? $this->campaign); @endphp
    @if ($preLeft)<div class="xs muted st-how"><x-ic name="list-checks" />The campaign can start (and go <b>Live</b>) once every Prerequisite is Done ({{ $preLeft }} left). Each owner is reminded.</div>@endif
</section>

@php
    $roleOf = fn ($id) => collect([['pm', 'Project Manager'], ['pic', 'PIC'], ['designer', 'Designer']])->filter(fn ($r) => $c->members->contains(fn ($m) => $m->user_id === $id && $m->role === $r[0]))->pluck(1)->implode(', ');
    $workerIds = $c->members->pluck('user_id')->merge($c->rollouts->flatMap(fn ($r) => $r->people->pluck('id')))->unique()->values();
    $workers = \App\Models\User::with('employee.department')->whereIn('id', $workerIds)->get()->sortBy(fn ($u) => $workerIds->search($u->id))->values();
    $tile = fn ($u, $role, $sub) => '<div class="tile pt"><span class="av" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span><div class="pi"><b>'.e($u->name).'</b><span>'.e($role).($sub ? ' · '.e($sub) : '').'</span></div></div>';
@endphp
<section class="card pad">
    <div class="sh"><div><h3>Project team</h3><div class="small muted">Who runs this campaign</div></div>@if ($canEdit)<div class="sh-r"><button type="button" class="btn sm sec" wire:click="openRoles"><x-ic name="user-plus" />Add</button></div>@endif</div>
    <div class="team">
        @foreach ($c->members->where('role', 'pm') as $m)@if ($m->user){!! $tile($m->user, 'Project Manager', $m->user->employee?->department?->name) !!}@endif @endforeach
        @foreach ($c->members->where('role', 'pic') as $m)@if ($m->user){!! $tile($m->user, 'PIC', WorkPeople::line($m->user)) !!}@endif @endforeach
        @foreach ($c->members->where('role', 'designer') as $m)@if ($m->user){!! $tile($m->user, 'Designer', $m->user->employee?->company ?: $m->user->employee?->department?->name) !!}@endif @endforeach
    </div>
    <div class="workers"><span class="small muted">Working on this campaign</span><span class="avs">
        @foreach ($workers as $u)@php $r = $roleOf($u->id); $n = $c->rollouts->filter(fn ($x) => $x->people->contains('id', $u->id))->count(); @endphp<span class="av sm {{ $r ? 'lead' : '' }}" data-tip="{{ $u->name }}{{ $r ? ' · '.$r : '' }} · {{ WorkPeople::line($u) }} · {{ $n }} brand {{ $n === 1 ? 'task' : 'tasks' }}" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>@endforeach</span></div>
</section>

@php $preOpenTop = $c->prerequisites->where('status', '!=', 'Done')->isNotEmpty(); @endphp
@if ($preOpenTop)<livewire:work-prerequisites type="campaign" :wid="$c->id" :key="'cp-'.$c->id" />@endif

<livewire:work-links type="campaign" :wid="$c->id" :key="'cl-'.$c->id" />

<div class="two-col">
    @php
        $total = max(1, $c->start_date->diffInDays($c->end_date));
        $pct = (int) min(100, max(0, round($c->start_date->diffInDays(today(), false) / $total * 100)));
        $liveN = $all->where('stage', 'Live')->count();
        $left = (int) today()->diffInDays($c->end_date, false);
        $next = $all->filter(fn ($r) => ! in_array($r->stage, ['Live', 'On hold'], true) && $r->publish_at)->sortBy('publish_at')->first();
        $campLate = $c->isLive() && ($all->contains(fn ($r) => $r->isLate()) || ($left < 0 && ! $all->every(fn ($r) => $r->stage === 'Live')));
    @endphp
    {{-- same size and layout as the project's card (user 2026-11-25) --}}
    @php $start = (int) today()->diffInDays($c->start_date, false); @endphp
    <section class="card pad">
        <div class="sh"><div><h3>Schedule and progress</h3><div class="small muted">Planned dates and how far the brand tasks are</div></div><div class="sh-r"><span class="chip {{ $campLate ? 'c-red' : 'c-sky' }}">{{ $c->isClosed() ? 'Closed' : ($start > 0 ? 'starts in '.$days($start) : ($left < 0 ? 'ended '.-$left.' days ago' : $days($left).' left')) }}</span></div></div>
        <div class="tile"><div class="sch-h"><div><span class="k">Start</span><b>{{ $c->start_date->format('d/m/y') }}</b></div><div style="text-align:right"><span class="k">End</span><b>{{ $c->end_date->format('d/m/y') }}</b></div></div>
            <div class="sch-b"><i class="sch-f" style="width:{{ $pct }}%;{{ $campLate ? 'background:#d94a4a' : '' }}"></i><span class="sch-t" style="left:{{ $pct }}%"><em>Today</em></span></div>
            <div class="xs muted" style="margin-top:12px">{{ $pct }}% of the planned time has passed</div></div>
        <div class="kpis">
            <div class="tile kpi"><span class="ki"><x-ic name="rocket" /></span><div><span class="k">Live</span><b>{{ $liveN }} of {{ $all->count() }}</b></div></div>
            <div class="tile kpi"><span class="ki"><x-ic name="play" /></span><div><span class="k">In progress</span><b>{{ $all->whereIn('stage', ['In progress', 'Client testing', 'Scheduled'])->count() }}</b></div></div>
            <div class="tile kpi"><span class="ki"><x-ic name="calendar-clock" /></span><div><span class="k">Next go-live</span><b @if ($next) data-tip="{{ $next->brand?->label() }} · {{ $next->feature?->name }}" @endif>{{ $next ? $fmtDT($next->publish_at) : '—' }}</b>@if ($next)<small class="muted">{{ $next->brand?->label() }}</small>@endif</div></div>
        </div>
    </section>
    <livewire:work-requirements type="campaign" :wid="$c->id" :key="'cr-'.$c->id" />
</div>

@unless ($preOpenTop)<livewire:work-prerequisites type="campaign" :wid="$c->id" :key="'cp-'.$c->id" />@endunless
