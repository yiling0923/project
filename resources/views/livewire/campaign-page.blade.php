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
    <section class="card pad phead">
        <div class="wc" style="margin-top:0"><span class="kind camp">Campaign</span><span class="idtag">{{ $c->code() }}</span><span class="chip {{ $cc }}">{{ $cs }}</span>{!! $priChip !!}@if ($c->features_done_on)<span class="chip c-green"><x-ic name="flag" />Features finished</span>@endif</div>
        <div class="small muted">{{ $cls ?: 'No client yet' }} · opened by {{ $c->opener?->name ?? '—' }} on {{ $c->opened_on?->format('d/m/y') }} · {{ $c->start_date->format('d/m/y') }} → {{ $c->end_date->format('d/m/y') }} · {{ $c->features->count() }} features · {{ $cols->count() }} brands</div>
        @if ($c->links->isNotEmpty())
            <div class="lpills">@foreach (['staging' => ['flask-conical', 'Staging site'], 'live' => ['globe', 'Live site']] as $k => [$icon, $label])@if ($l = $c->link($k))<a class="lpill {{ $k }}" href="{{ $l->url }}" target="_blank" rel="noopener noreferrer" data-tip="{{ $l->url }}"><x-ic :name="$icon" />{{ $label }}<x-ic name="arrow-up-right" /></a>@endif @endforeach</div>
        @endif
        @if ($c->description)<p class="small">{{ $c->description }}</p>@endif
        @if ($all->isNotEmpty() && $all->every(fn ($r) => $r->stage === 'Live'))<div class="alert ok" style="margin-top:10px"><x-ic name="party-popper" /><div><b>Campaign complete.</b> Every brand task is live.</div></div>@endif
    </section>

    @if ($c->isShelved())
        <div class="alert gray"><x-ic name="archive" /><div><b>Archived on {{ $c->archived_on?->format('d/m/y') }}.</b> {{ $c->archive_category }}@if ($c->archive_note): {{ $c->archive_note }}@endif. Work is stopped. Use Restore to bring it back.</div></div>
    @elseif ($c->status === 'paused' && $c->hold_since)
        <div class="alert warn"><x-ic name="pause" /><div><b>On hold since {{ $c->hold_since->format('d/m/y') }} ({{ $days((int) $c->hold_since->diffInDays(today())) }}).</b> {{ $c->hold_category }}@if ($c->hold_note): {{ $c->hold_note }}@endif.@if ($c->hold_until) Expected back: {{ $c->hold_until->format('d/m/y') }}.@endif Work is stopped and tasks are not counted as late.</div></div>
    @endif
    @unless ($a->seesAll($c))<div class="alert info"><x-ic name="eye" /><div>You see only the brand tasks assigned to you.</div></div>@endunless
    @if ($late->isNotEmpty())
        <div class="odbar"><span class="odi"><x-ic name="clock" /></span><div class="odt"><b>{{ $late->count() }} brand {{ $late->count() === 1 ? 'task is' : 'tasks are' }} past their go-live time</b><span>{{ $late->take(3)->map(fn ($r) => $r->title.' · '.$r->brand?->label())->implode(', ') }}</span></div>
            <button type="button" class="btn sm sec" wire:click="showLate">View late brand tasks<x-ic name="arrow-right" /></button></div>
    @endif

    <div class="ptabs" role="tablist">
        @foreach (CP::TABS as [$k, $icon, $l])
            @continue($this->overviewOnly && $k !== 'overview')
            <button type="button" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="ptab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')"><x-ic :name="$icon" />{{ $l }}@if ($k === 'grid')<span class="n">{{ $all->count() }}</span>@endif</button>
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

    @if ($this->roll)
        @include('livewire.partials.rollout-drawer')
    @endif

    @include('livewire.partials.work-list-popups')
    @include('livewire.partials.campaign-popups')
</div>
