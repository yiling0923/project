{{-- Project › Overview tab (mock overviewTab): stages, team, links, schedule + requirements, prerequisites --}}
@php
    use App\Enums\TaskStatus;
    use App\Livewire\ProjectPage;
    use App\Models\Project;
    use App\Support\ProjectStages;
    use App\Support\WorkPeople;
    $cur = $p->barIndex();
    $skip = $p->skipped_stages ?? [];
    $dec = $p->anyDeclined();
    $allDone = ProjectStages::allMilestonesDone($p);
    $canEdit = $a->canEdit($p) && ! $p->isClosed();
@endphp

{{-- 1. Project stages (mock stagesCard) --}}
<section class="card pad">
    <div class="sh"><div><h3>Project stages</h3><div class="small muted">Where this project is now.</div></div></div>
    <div class="stp">
        @foreach (Project::BAR as $i => $n)
            @php
                $c = $i < $cur ? 'done' : ($i === $cur ? 'now' : 'next');
                if ($i === 0 && $dec && $p->stage < 4) $c = 'bad';
                if (in_array($i, $skip, true)) $c = 'skip';
                if ($p->status === 'completed') $c = in_array($i, $skip, true) ? 'skip' : 'done';
                elseif ($i === $cur && $p->status === 'paused') $c = 'hold';
                elseif ($i === $cur && $p->isShelved()) $c = 'bad2';
                elseif ($i === $cur && $i === 5 && $allDone) $c = 'done';
                $extra = in_array($c, ['now', 'hold'], true) && $i === 0 ? ($p->stage === 1 ? 'Waiting to start' : 'Planning') : ($i === 5 && $p->live_on && in_array($c, ['now', 'done'], true) ? 'Live since '.$p->live_on->format('d/m/y') : '');
                $sl = $c === 'skip' ? null : ProjectStages::line($p, $i);
                $lbl = ['done' => 'Done', 'now' => 'In progress', 'bad' => 'Declined', 'hold' => 'On hold', 'bad2' => 'Archived', 'skip' => 'No milestones', 'next' => 'Next'][$c];
            @endphp
            <div class="st {{ $c }}{{ $sl && $sl['late'] && in_array($c, ['now', 'next', 'hold'], true) ? ' late' : '' }}" data-tip="{{ $n }}: {{ ProjectPage::BAR_DESC[$i] }}">
                <span class="sd">@if ($c === 'done')<x-ic name="check" />@elseif (in_array($c, ['bad', 'bad2'], true))<x-ic name="x" />@elseif ($c === 'hold')<x-ic name="pause" />@else{{ $i + 1 }}@endif</span>
                <div class="stt"><small>{{ $lbl }}</small><b>{{ $n }}</b>@if (ProjectPage::BAR_WHO[$i])<span>{{ ProjectPage::BAR_WHO[$i] }}</span>@endif @if ($extra)<span class="stx">{{ $extra }}</span>@endif @if ($sl)<span class="stx2{{ $sl['late'] ? ' late' : '' }}">{{ $sl['txt'] }}</span>@endif</div>
            </div>
        @endforeach
    </div>
    @if ($emptyNow = ProjectStages::emptyCurrentStage($p))
        <div class="xs muted st-how"><x-ic name="flag" />Add a milestone in <b>{{ $emptyNow }}</b> to move on. <button type="button" class="link" wire:click="setTab('milestones')">Go to Milestones</button></div>
    @endif
    @if ($p->stage >= 3 && $p->isLive() && $p->milestones->isNotEmpty() && ! ProjectStages::hasLaunchMilestone($p))
        <div class="xs muted st-how"><x-ic name="flag" />Add a <b>Launch and close</b> milestone to be able to finish the project. <button type="button" class="link" wire:click="setTab('milestones')">Go to Milestones</button></div>
    @endif
    @include('livewire.partials.project-stage-bars')
    @if ($p->isLive() && $allDone)
        <div class="rdybar"><span class="rdyi"><x-ic name="check" /></span><div><b>Every milestone is done</b><span>Close the project after the final review with the client.</span></div>
            @if ($a->canStatus($p))<button type="button" class="btn sm ok" wire:click="openClose"><x-ic name="circle-check" />Close project</button>@endif</div>
    @endif
    @if ($p->isLive() && ($carried = ProjectStages::carried($p)))
        @php $odC = collect($carried)->filter(fn ($x) => $x[0]->isOverdue())->count(); @endphp
        <div class="carrybar"><span class="rdyi">!</span><div><b>{{ count($carried) }} {{ count($carried) === 1 ? 'task was' : 'tasks were' }} carried over from earlier stages{{ $odC ? " · {$odC} overdue" : '' }}</b>
            <span>{{ collect($carried)->take(4)->map(fn ($x) => $x[0]->name.' ('.$x[1].')')->implode(' · ') }}{{ count($carried) > 4 ? ' and '.(count($carried) - 4).' more' : '' }}</span></div></div>
    @endif
</section>

{{-- 2. Prerequisites and Requirements side by side --}}
<div class="pv-two">
    <livewire:work-prerequisites type="project" :wid="$p->id" :key="'wp-'.$p->id" />
    <livewire:work-requirements type="project" :wid="$p->id" :key="'wr-'.$p->id" />
</div>

{{-- 3. Team and links --}}
@php
    $dn = $p->members->whereIn('role', ['pm', 'pic'])->firstWhere('confirmation', 'declined');
    $roleIds = $p->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id');
    $workerIds = $p->members->pluck('user_id')->merge($p->tasks->pluck('assignee_id'))->unique()->values();
    $workers = \App\Models\User::with('employee.department')->whereIn('id', $workerIds)->get()->reject(fn ($u) => $roleIds->contains($u->id))->sortBy(fn ($u) => $workerIds->search($u->id))->values();
    $groups = [['Project Managers', $p->members->where('role', 'pm')->pluck('user')->filter()], ['PIC', $p->members->where('role', 'pic')->pluck('user')->filter()],
        ['Designers', $p->members->where('role', 'designer')->pluck('user')->filter()], ['Members', $workers]];
@endphp
<div class="pv-two">
    <section class="card pad">
        <div class="sh"><div><h3>Project team</h3><div class="small muted">Who runs and works on this project.</div></div>
            <div class="sh-r">@if ($canEdit)<button type="button" class="btn sm sec" wire:click="openRoles"><x-ic name="user-cog" />Manage</button>@endif</div></div>
        @foreach ($groups as [$label, $users])
            @if ($users->isNotEmpty())
                <div class="tg"><span class="tg-l">{{ $label }}</span><div class="tg-p">
                    @foreach ($users as $u)<span class="tpill" data-tip="{{ WorkPeople::line($u) }}"><span class="av sm" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>{{ $u->name }}</span>@endforeach
                </div></div>
            @endif
        @endforeach
        @if ($dn)<div class="alert" style="margin-top:12px"><x-ic name="circle-x" /><div><b>Declined by {{ $dn->user?->name }}.</b> Use Manage to choose someone else.</div></div>@endif
    </section>
    <livewire:work-links type="project" :wid="$p->id" :key="'wl-'.$p->id" />
</div>
