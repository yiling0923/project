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
            @php $n = $all->where('stage', $s)->count(); $st = $all->isEmpty() ? 'next' : ($i < $first ? 'done' : ($n ? ($first === $i && $s === 'Live' ? 'done' : 'now') : 'next')); @endphp
            <div class="st {{ $st }} {{ $n && ! $this->overviewOnly ? 'clk' : '' }}" @if ($n && ! $this->overviewOnly) wire:click="showStage('{{ $s }}')" role="button" tabindex="0" x-on:keydown.enter="$el.click()" data-tip="Show the {{ $n }} brand {{ $n === 1 ? 'task' : 'tasks' }} in {{ $s }}" @endif><span class="sd">@if ($st === 'done')<x-ic name="check" />@else{{ $i + 1 }}@endif</span>
                <div class="stt"><small>{{ ['done' => 'Done', 'now' => 'Has work', 'next' => 'Next'][$st] }}</small><b>{{ $s }}@if ($n)<i class="stc">{{ $n }}</i>@endif</b><span>{{ $n }} brand {{ $n === 1 ? 'task' : 'tasks' }}</span></div></div>
        @endforeach
    </div>
    @php $preLeft = \App\Support\RolloutRules::prerequisitesLeft($c ?? $this->campaign); @endphp
    @if ($preLeft)<div class="xs muted st-how"><x-ic name="list-checks" />Work can start any time. A brand task can go <b>Live</b> once every Prerequisite is Done ({{ $preLeft }} left). Each owner is reminded.</div>@endif
</section>

{{-- 2. Prerequisites and Requirements side by side (same as a project) --}}
<div class="pv-two">
    <livewire:work-prerequisites type="campaign" :wid="$c->id" :key="'cp-'.$c->id" />
    <livewire:work-requirements type="campaign" :wid="$c->id" :key="'cr-'.$c->id" />
</div>

{{-- 3. Team (campaigns have no links card: each brand task keeps its own test and live links) --}}
@php
    $roleIds = $c->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id');
    $workerIds = $c->members->pluck('user_id')->merge($c->rollouts->flatMap(fn ($r) => $r->people->pluck('id')))->unique()->values();
    $workers = \App\Models\User::with('employee.department')->whereIn('id', $workerIds)->get()->reject(fn ($u) => $roleIds->contains($u->id))->sortBy(fn ($u) => $workerIds->search($u->id))->values();
    $groups = [['Project Managers', $c->members->where('role', 'pm')->pluck('user')->filter()], ['PIC', $c->members->where('role', 'pic')->pluck('user')->filter()],
        ['Designers', $c->members->where('role', 'designer')->pluck('user')->filter()], ['Members', $workers]];
@endphp
<div class="pv-two">
    <section class="card pad">
        <div class="sh"><div><h3>Project team</h3><div class="small muted">Who runs and works on this campaign.</div></div>
            <div class="sh-r">@if ($canEdit)<button type="button" class="btn sm sec" wire:click="openRoles"><x-ic name="user-cog" />Manage</button>@endif</div></div>
        @foreach ($groups as [$label, $users])
            @if ($users->isNotEmpty())
                <div class="tg"><span class="tg-l">{{ $label }}</span><div class="tg-p">
                    @foreach ($users as $u)<span class="tpill" data-tip="{{ WorkPeople::line($u) }}"><span class="av sm" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>{{ $u->name }}</span>@endforeach
                </div></div>
            @endif
        @endforeach
    </section>

    @php
        $soon = $all->filter(fn ($r) => ! in_array($r->stage, ['Live', 'On hold'], true) && $r->publish_at)->sortBy('publish_at')->take(5);
        $soonMore = $all->filter(fn ($r) => ! in_array($r->stage, ['Live', 'On hold'], true) && $r->publish_at)->count() - $soon->count();
    @endphp
    <section class="card pad">
        <div class="sh"><div><h3>Going live soon</h3><div class="small muted">The next brand tasks to publish.</div></div></div>
        @forelse ($soon as $r)
            @php $d = (int) today()->diffInDays($r->publish_at->copy()->startOfDay(), false); @endphp
            <div class="gl-r"><span class="gl-d"><b>{{ $r->publish_at->format('d M') }}</b><small>{{ $r->publish_at->format('H:i') }}</small></span>
                <span class="gl-t"><b>{{ $r->brand?->label() }}</b><small>{{ $r->feature?->name }} · {{ $r->stage }}</small></span>
                <span class="chip sm {{ $d < 0 ? 'c-red' : ($d <= 2 ? 'c-amber' : 'c-gray') }}">{{ $d < 0 ? abs($d).' '.($d === -1 ? 'day' : 'days').' late' : ($d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : "In {$d} days")) }}</span></div>
        @empty
            <div class="pv-empty">Nothing waiting to go live.</div>
        @endforelse
        @if ($soonMore > 0)<div class="xs muted gl-more">+ {{ $soonMore }} more in Brand tasks</div>@endif
    </section>
</div>
