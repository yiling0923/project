{{-- Stage bars (user 2026-11-25), on Overview and on the Milestones tab:
     1. every task of the current stage is done before its due date → "Finish <stage> now" (PM / PIC / Designer)
     2. the stage before finished early → bring the later dates forward or keep them --}}
@php
    $ready = \App\Support\ProjectStages::ready($p);
    $early = \App\Support\ProjectStages::early($p);
    $dd = fn ($n) => $n.' '.(abs($n) === 1 ? 'day' : 'days');
@endphp
@php $waitPre = \App\Support\ProjectStages::waitingForPrerequisites($p); @endphp
@if ($ready || $early || $waitPre)
<div class="stbars">
    @if ($waitPre)
        <div class="fwdbar" style="background:#fff6e0;border-color:#f0d9a0"><span class="rdyi" style="background:#d98a00"><x-ic name="list-checks" /></span>
            <div><b>The project cannot go to Testing yet</b><span style="color:#7a5200">Everything in {{ $waitPre['stage'] }} is done, but {{ $waitPre['left'] }} {{ $waitPre['left'] === 1 ? 'prerequisite is' : 'prerequisites are' }} not Done. Finish the Prerequisites first; the project then moves on by itself.</span></div>
            <div class="fwd-a"><button type="button" class="btn sm sec" wire:click="setTab('overview')">Go to Prerequisites</button></div></div>
    @endif
    @if ($ready)
        @php $sn = \App\Models\Project::BAR[$ready['i']]; $nx = \App\Models\Project::BAR[min(5, $ready['i'] + 1)]; @endphp
        <div class="rdybar"><span class="rdyi"><x-ic name="list-checks" /></span>
            <div><b>All tasks in {{ $sn }} are done, {{ $dd($ready['days']) }} before the due date ({{ $ready['due']->format('d/m/y') }})</b>
                <span>{{ $sn }} counts as finished on {{ $ready['due']->format('d/m/y') }}. If the team agrees it is finished now, press Finish {{ $sn }} now: the project moves on to {{ $nx }}.@unless ($this->canFinishEarly()) The Project Manager, PIC or Designer can do this.@endunless</span></div>
            @if ($this->canFinishEarly())<div class="fwd-a"><button type="button" class="btn sm ok" wire:click="openFinish"><x-ic name="circle-check" />Finish {{ $sn }} now</button></div>@endif
        </div>
    @endif
    @if ($early)
        <div class="fwdbar"><span class="rdyi"><x-ic name="fast-forward" /></span>
            <div><b>{{ \App\Models\Project::BAR[$early['i']] }} finished {{ $dd($early['days']) }} early ({{ $early['done']->format('d/m/y') }})</b>
                <span>Bring the {{ $early['later']->count() }} later {{ $early['later']->count() === 1 ? 'milestone' : 'milestones' }} and their tasks forward by {{ $dd($early['days']) }}?
                    The team planned their work around the current dates; moving them earlier may not leave enough time.</span></div>
            @if ($this->canBringForward())<div class="fwd-a"><button type="button" class="btn sm sec" wire:click="keepDates">Keep the dates</button><button type="button" class="btn sm" wire:click="openForward"><x-ic name="fast-forward" />Bring forward</button></div>@endif
        </div>
    @endif
</div>
@endif
