{{--
    Work › one campaign — same markup and classes as the mock (js/campaign.js PAGES.campaign / campStagesCard / campTeamCard / campScheduleCard /
    cgToolbar / cgGrid / cgList / cgBulkBar / viewRoll).
--}}
@php
    use App\Livewire\CampaignPage as CP;
    use App\Models\Rollout;
    use App\Support\RolloutRules as RR;
    use App\Support\WorkPeople;
    $c = $this->campaign;
    $a = $this->access;
    $me = $this->me;
    $all = $this->rolls;
    $cols = $this->cols;
    [$cs, $cc] = $c->stage();
    $mg = $this->canManage() && $c->isLive();
    $cls = $cols->map(fn ($b) => $b->client?->name)->filter()->unique()->implode(', ');
    $late = $all->filter(fn ($r) => ! in_array($r->stage, ['Live', 'On hold'], true) && $r->publish_at && $r->publish_at->lt(now()))->values();
    $fmtDT = fn ($d) => $d ? $d->format('d/m/y H:i') : '—';
    $stageChip = fn ($s) => '<span class="chip st-chip" style="--c:'.RR::COLOR[$s].'">'.\App\Support\Icon::svg(RR::ICON[$s]).e($s).'</span>';
    $priChip = $c->priority === 'urgent' ? '<span class="chip c-red">Urgent</span>' : ($c->priority === 'low' ? '<span class="chip c-gray">Low</span>' : '');
    $days = fn ($n) => $n.' '.(abs($n) === 1 ? 'day' : 'days');
@endphp
<div>
    @php
        $liveN = $all->where('stage', 'Live')->count();
        $prog = $all->count() ? (int) round($liveN / $all->count() * 100) : 0;
        $leftD = (int) today()->diffInDays($c->end_date, false);
        $startIn = (int) today()->diffInDays($c->start_date, false);
        $pastEnd = $c->isLive() && $leftD < 0 && $liveN < $all->count();
        $timeLeft = $c->isClosed() ? 'Closed' : ($startIn > 0 ? 'Starts in '.$days($startIn) : ($leftD < 0 ? $days(-$leftD).' late' : $days($leftD)));
        $clNames = $cols->map(fn ($b) => $b->client?->name)->filter()->unique()->values();
        $canEditTeam = $a->canEdit($c) && ! $c->isClosed();
        $roleIds = $c->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id');
        $workerIds = $c->members->pluck('user_id')->merge($c->rollouts->flatMap(fn ($r) => $r->people->pluck('id')))->unique()->values();
        $workers = \App\Models\User::with('employee.department')->whereIn('id', $workerIds)->get()->reject(fn ($u) => $roleIds->contains($u->id))->sortBy(fn ($u) => $workerIds->search($u->id))->values();
        $groups = [['Project managers', $c->members->where('role', 'pm')->pluck('user')->filter()], ['PIC', $c->members->where('role', 'pic')->pluck('user')->filter()],
            ['Designers', $c->members->where('role', 'designer')->pluck('user')->filter()], ['Members', $workers]];
    @endphp
    <div class="phero-row">
    <section class="card pad phead phero">
        <div class="ptop">
            <div class="ring" style="--p:{{ $prog }}" data-tip="Share of brand tasks that are live"><span>{{ $prog }}%</span></div>
            <div class="pmid">
                <div class="wc"><span class="idtag">{{ $c->code() }}</span>{!! $priChip !!}@if ($pastEnd)<span class="chip c-red">Past end date</span>@endif @if ($c->allFeaturesLive())<span class="chip c-green" data-tip="Every brand task is Live"><x-ic name="rocket" />All features live</span>@endif</div>
                @if ($c->description)<p class="small pdesc">{{ $c->description }}</p>@endif
            </div>
        </div>
        <div class="pstats pstats7">
            @php $tot = max(1, $c->start_date->diffInDays($c->end_date)); $pass = (int) min(100, max(0, round($c->start_date->diffInDays(today(), false) / $tot * 100))); @endphp
            <div class="sch-m"><small>Schedule</small><b>{{ $c->start_date->format('d M') }} → {{ $c->end_date->format('d M Y') }}</b>
                <div class="tl {{ $pastEnd ? 'late' : '' }}" data-tip="Today is {{ $pass }}% of the way through the planned time"><i style="width:{{ $pass }}%"></i><u style="left:{{ $pass }}%"></u></div><span class="xs muted">{{ $pass }}% of the time has passed</span></div>
            <div><small>Time left</small><b class="{{ $pastEnd ? 'red' : '' }}">{{ $timeLeft }}</b></div>
            <div><small>Brand tasks live</small><b>{{ $liveN }} of {{ $all->count() }}</b></div>
            <div><small>Overdue</small><b class="{{ $late->count() ? 'red' : '' }}">@if ($late->count())<button type="button" class="od-btn" wire:click="showLate" data-tip="Show the late brand tasks">{{ $late->count() }} · View<x-ic name="chevron-right" /></button>@else{{ $late->count() }}@endif</b></div>
            <div><small>Company</small><b>{{ $clNames->first() ?? 'No client yet' }}@if ($clNames->count() > 1) <span class="muted">+{{ $clNames->count() - 1 }} more</span>@endif</b></div>
            @php $nextGo = $all->filter(fn ($r) => ! in_array($r->stage, ['Live', 'On hold'], true) && $r->publish_at)->sortBy('publish_at')->first(); @endphp
            <div><small>Next go-live</small><b @if ($nextGo) data-tip="{{ $nextGo->brand?->label() }} · {{ $nextGo->feature?->name }}" @endif>{{ $nextGo ? $nextGo->publish_at->format('d M, H:i') : '—' }}</b></div>
            <div><small>Opened by</small><b>{{ $c->opener?->name ?? '—' }} · {{ $c->opened_on?->format('d/m/y') }}</b></div>
        </div>
        @if ($all->isNotEmpty() && $all->every(fn ($r) => $r->stage === 'Live'))<div class="alert ok" style="margin-top:10px"><x-ic name="party-popper" /><div><b>Campaign complete.</b> Every brand task is live.</div></div>@endif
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
    </section>
    </div>

    @if ($c->isShelved())
        <div class="alert gray"><x-ic name="archive" /><div><b>Archived on {{ $c->archived_on?->format('d/m/y') }}.</b> {{ $c->archive_category }}@if ($c->archive_note): {{ $c->archive_note }}@endif. Work is stopped. Use Restore to bring it back.</div></div>
    @elseif ($c->status === 'paused' && $c->hold_since)
        <div class="alert warn"><x-ic name="pause" /><div><b>On hold since {{ $c->hold_since->format('d/m/y') }} ({{ $days((int) $c->hold_since->diffInDays(today())) }}).</b> {{ $c->hold_category }}@if ($c->hold_note): {{ $c->hold_note }}@endif.@if ($c->hold_until) Expected back: {{ $c->hold_until->format('d/m/y') }}.@endif Work is stopped and tasks are not counted as late.</div></div>
    @endif
    @unless ($a->seesAll($c))<div class="alert info"><x-ic name="eye" /><div>You see only the brand tasks assigned to you.</div></div>@endunless
    {{-- overdue: no banner — the Overdue figure above is a red button, and the Brand tasks tab shows a red count (same as a project) --}}

    <div class="ptabs" role="tablist">
        @foreach (CP::TABS as [$k, $icon, $l])
            @continue($this->overviewOnly && $k !== 'overview')
            <button type="button" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="ptab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')"><x-ic :name="$icon" />{{ $l }}@if ($k === 'grid' && $late->count())<span class="n od">{{ $late->count() }} overdue</span>@endif</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        @include('livewire.partials.campaign-overview')
    @elseif ($tab === 'grid')
        @if ($c->isShelved())
            {{-- archived: the brand tasks are hidden until it is restored (user 2026-11-25) --}}
            <section class="card pad"><div class="sh"><div><h3>Brand tasks</h3></div></div>
                <div class="alert gray"><x-ic name="archive" /><div><b>This campaign is archived.</b> Its brand tasks are hidden and come back when the campaign is restored from the Archive.</div></div></section>
        @else
            @include('livewire.partials.campaign-grid')
        @endif
    @else
        <livewire:work-activity type="campaign" :wid="$c->id" :key="'ca-'.$c->id" />
    @endif

    @if ($this->roll)   {{-- stays behind a pop-up so opening one does not blank the screen (owner 2026-12-11) --}}
        @include('livewire.partials.rollout-drawer')
    @endif

    @include('livewire.partials.work-list-popups')
    @include('livewire.partials.campaign-popups')
</div>
