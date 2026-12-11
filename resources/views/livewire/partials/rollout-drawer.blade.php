{{-- Brand-task drawer (mock viewRoll): track, next step, details, requirements, activity --}}
@php
    use App\Models\Rollout;
    use App\Models\RolloutRequirement;
    use App\Support\RolloutRules as RR;
    $r = $this->roll;
    $mv = $this->rules->canMove($c, $r);
    $mgr = $this->canManage();
    $req = $r->requirements->last();
    $ix = array_search($r->stage, Rollout::STAGES, true);
    $isLive = $r->stage === 'Live';
    [$to, $label, $icn] = RR::NEXT[$r->stage] ?? [null, null, null];
    $noTeam = $to && RR::needsTeam($r, $to);
@endphp
<div class="overlay dr" id="overlay" wire:key="dr-roll-{{ $r->id }}" x-data x-on:mousedown.self="$wire.closeDrawer()" x-on:keydown.escape.window="if (! $wire.modal) $wire.closeDrawer()">
    <aside class="drawer dr-pop" role="dialog" aria-modal="true" aria-labelledby="dr-title">
        <div class="modal-h">{!! $stageChip($r->stage) !!}<div style="flex:1;min-width:0"><h3 id="dr-title" style="padding-top:0">{{ $r->title }}</h3><div class="xs muted"><span class="idtag">{{ $r->code() }}</span> {{ $r->brand?->label() }} · {{ $r->feature?->name }} · {{ $c->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeDrawer" /></div>
        <div class="dr-body">
            @if ($r->stage !== 'On hold')
                <ol class="track">@foreach (array_slice(Rollout::STAGES, 0, 5) as $i => $s)<li class="{{ $i < $ix ? 'done' : ($i === $ix ? 'now' : '') }}" style="--c:{{ RR::COLOR[$s] }}"><span>@if ($i < $ix)<x-ic name="check" />@else{{ $i + 1 }}@endif</span>{{ $s }}</li>@endforeach</ol>
            @else
                <div class="alert warn"><x-ic name="pause" /><div><b>On hold since {{ $r->hold_since?->format('d/m/y') }}.</b> {{ $r->note }}</div></div>
            @endif
            @if ($mv && ! $isLive)
                <div class="wc">
                    @if ($to)<button type="button" class="btn next" style="--c:{{ RR::COLOR[$to] }}" wire:click="goNext">@if ($noTeam)<x-ic name="user-plus" />Add member @else<x-ic :name="$icn" />{{ $label }}@endif</button>@endif
                    {{-- Put on hold only while it is In progress, in the same row (user 2026-11-25) --}}@if ($r->stage === 'In progress')<button type="button" class="btn sec" wire:click="openHold"><x-ic name="pause" />Put on hold</button>@endif
                    @if ($ix > 0 && $r->stage !== 'On hold')<button type="button" class="btn sec" wire:click="stepBack"><x-ic name="undo-2" />Move back</button>@endif
                </div>
            @endif
            @if ($r->client_ok_at)<div class="small" style="color:#128a79"><x-ic name="badge-check" /> Approved by {{ $r->clientOkBy?->name }} on {{ $fmtDT($r->client_ok_at) }}</div>@endif
            <div class="dr-grid">
<div class="dr-card">
            <div class="sec-h"><x-ic name="info" />Details</div>
            <dl class="dl"><dt>Client</dt><dd>{{ $r->brand?->client?->name ?? '—' }}</dd>
                <dt>Go-live</dt><dd>@if ($isLive)<span style="color:#128a79">Went live {{ $fmtDT($r->lived_at ?? $r->publish_at) }}</span>@elseif ($r->publish_at){{ $fmtDT($r->publish_at) }}@else<span class="muted">Not set</span>@endif</dd>
                <dt>Team</dt><dd>@if ($r->people->isNotEmpty())@foreach ($r->people as $i => $u){{ $i ? ', ' : '' }}{{ $u->name }}@if ($u->employee?->is_partner) <span class="muted">· {{ $u->employee->company }}</span>@endif @endforeach @else<span class="muted">Not assigned yet</span>@endif</dd>
                <dt>Test site</dt><dd>@if ($r->staging_url)<a class="link" href="{{ $r->staging_url }}" target="_blank" rel="noopener noreferrer">{{ $r->staging_url }}</a>@else—@endif</dd>
                <dt>Live site</dt><dd>@if ($r->live_url)<a class="link" href="{{ $r->live_url }}" target="_blank" rel="noopener noreferrer">{{ $r->live_url }}</a>@else—@endif</dd>
                @if ($r->copiedFrom)<dt>Copied from</dt><dd>{{ $r->copiedFrom->brand?->label() }}</dd>@endif
                <dt>Description</dt><dd>{{ $r->description ?: '—' }}</dd></dl>
            @if (($mgr || ($a->isDesigner($c) && $a->canAssign($c))) && $c->isLive())<button type="button" class="btn sm sec" wire:click="openEditRoll(false)"><x-ic name="square-pen" />Edit details</button>@endif
</div>
<div class="dr-card">
            <div class="sec-h"><x-ic name="file-pen-line" />Requirements @if ($r->needsRequirements())<span class="chip sm c-violet"><x-ic name="file-question" />Still needed</span>@endif</div>
            @if ($req)
                <dl class="dl">@foreach (RolloutRequirement::FIELDS as $k => $l)@if (! empty($req->fields[$k]))<dt>{{ $l }}</dt><dd style="white-space:pre-line">{{ $req->fields[$k] }}</dd>@endif @endforeach</dl>
                <p class="xs muted">Version {{ $r->requirements->count() }} · {{ $req->user?->name ?? '—' }} · {{ $fmtDT($req->created_at) }}</p>
            @else
                <p class="small muted">No requirements yet. Share the form link with the client.</p>
            @endif
            <div class="wc">@if ($mv || $mgr)<button type="button" class="btn sm sec" wire:click="openReq"><x-ic name="file-pen-line" />{{ $req ? 'Update requirements' : 'Fill in requirements' }}</button>@endif
                @if ($r->requirements->isNotEmpty())<button type="button" class="btn sm sec" wire:click="openHistory"><x-ic name="history" />Change history ({{ $r->requirements->count() }})</button>@endif
                @if ($mgr)<button type="button" class="btn sm sec" wire:click="openShare"><x-ic name="link" />Share the requirements form</button>@endif</div>
</div>
<div class="dr-card">
            @php $rts = $r->feature?->tasks->filter(fn ($x) => $x->rollout_id === null || $x->rollout_id === $r->id)->values() ?? collect(); @endphp
            <div class="sec-h"><x-ic name="list-checks" />Tasks <span class="xs muted">{{ $rts->whereNotNull('done_at')->count() }}/{{ $rts->count() }} done</span></div>
            @forelse ($rts as $tk)<div class="dr-tk"><span class="ftk-st {{ $tk->isDone() ? 'on' : '' }}" aria-hidden="true">@if ($tk->isDone())<x-ic name="check" />@endif</span><span class="dr-tk-n">{{ $tk->name }}@unless ($tk->rollout_id)<span class="xs muted"> · all brands</span>@endunless</span><span class="xs muted">{{ $tk->assignee?->name ?? 'Not assigned' }}</span><span class="chip sm {{ $tk->st()->chip() }}">{{ $tk->st()->value }}</span></div>@empty<p class="small muted">No tasks yet. Add the small jobs for this brand here: who does what, by when.</p>@endforelse
            @unless ($me->isClient())<div class="wc"><button type="button" class="btn sm sec" wire:click="openFeatureTasks({{ $r->campaign_feature_id }}, {{ $r->id }})"><x-ic name="{{ $mgr && $c->isLive() ? 'plus' : 'list-checks' }}" />{{ $mgr && $c->isLive() ? 'Add or manage tasks' : 'Open tasks' }}</button></div>@endunless
</div>
            </div>
            <details class="dr-act"><summary><x-ic name="activity" /> Activity ({{ $r->logs->count() }})</summary>
                @if ($r->logs->isNotEmpty())<div class="dr-log">@foreach ($r->logs as $lg)<div><span class="xs muted">{{ $fmtDT($lg->created_at) }}</span> · {{ $lg->text }}</div>@endforeach</div>@else<p class="xs muted">Nothing yet.</p>@endif</details>
        </div>
    </aside>
</div>
