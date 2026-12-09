{{-- Activity tab — same markup as the mock (js/activity.js activityTab / delaysCard / historyCard). Campaigns show the History only. --}}
@php
    use App\Livewire\WorkActivity as A;
    $see = $this->seesAll();
    $x = $this->work;
    $hist = $see || $campaign ? $this->history() : collect();
    $shownList = $list->take($shown);
    $openTask = fn ($id) => "Livewire.dispatch('task-open', { modal: 'view', id: {$id} })";
    $histCard = function () use ($hist, $histAll, $campaign) {
        return view('livewire.partials.history-card', ['hist' => $hist, 'histAll' => $histAll, 'campaign' => $campaign])->render();
    };
@endphp
<div>
@if ($campaign)
    {!! $histCard() !!}
@else
    @php $delays = $this->delays(); @endphp
    <div class="act-split {{ $see ? '' : 'one' }}">
        <div class="act-a">
            @if ($delays->isNotEmpty())
                @php $open = $delays->where('is_open', true)->count(); $lost = (int) $delays->sum('days_lost'); @endphp
                <section class="card pad">
                    <div class="sh"><div><h3>Delays &amp; blockers</h3><div class="small muted">{{ $delays->count() }} recorded · {{ $open }} still open</div></div></div>
                    <div class="dl-list">
                        @foreach ($delays as $d)
                            <div class="dl-i {{ $d->is_open ? 'open' : '' }}" wire:key="dl-{{ $d->id }}">
                                <span class="chip sm {{ $d->is_open ? 'c-orange' : 'c-gray' }}">{{ $d->is_open ? 'Open' : 'Closed' }}</span>
                                <div class="dl-t"><b>{{ $d->task?->name ?? $d->task_name }}</b> · {{ $d->cause }}@if ($d->days_lost) · {{ $d->days_lost }} {{ $d->days_lost === 1 ? 'day' : 'days' }} lost @endif
                                    <span class="xs muted">Responsible: {{ $d->responsibleName() }} · affected: {{ \App\Models\User::whereIn('id', $d->affected_user_ids ?? [])->pluck('name')->implode(', ') ?: '–' }} · {{ $d->happened_on?->format('d/m/y') }} · recorded by {{ $d->recorder?->name }}@if ($d->closed_on) · closed {{ $d->closed_on->format('d/m/y') }}@endif</span>
                                    <span class="xs">{{ $d->note }}</span></div></div>
                        @endforeach
                    </div>
                </section>
            @endif
            <section class="card pad">
                <div class="sh"><div><h3>Activity</h3><div class="small muted">What the team did on this project, newest first</div></div></div>
                <div class="act-bar">
                    <div class="search sm"><x-ic name="search" /><input wire:model.live.debounce.200ms="q" placeholder="Search task, person or note" aria-label="Search activity" autocomplete="off">
                        <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button></div>
                    <select class="input sel" aria-label="Filter by person" wire:model.live="who"><option value="">Everyone</option>@foreach ($people as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select>
                </div>
                <div class="tabs act-tabs">@foreach (A::TYPES as [$k, $l])<button type="button" class="tab {{ $kind === $k ? 'on' : '' }}" wire:click="setKind('{{ $k }}')">{{ $l }} <span class="n">{{ $k === 'all' ? $all->count() : $all->where('kind', $k)->count() }}</span></button>@endforeach</div>
                @php $lastDay = ''; @endphp
                @forelse ($shownList as $i => $a)
                    @php
                        $day = $a['at']?->format('d/m/y') ?? '';
                        $hdr = $day !== $lastDay ? ($day === today()->format('d/m/y') ? 'Today' : ($day === today()->subDay()->format('d/m/y') ? 'Yesterday' : $day)) : null;
                        $lastDay = $day; [$icon, $tone] = A::ICON[$a['kind']];
                        $note = $a['kind'] === 'ret' ? preg_replace('/^(Returned for rework|Reopened): ?/', '', $a['note']) : $a['note'];
                    @endphp
                    @if ($hdr)<div class="act-day">{{ $hdr }}</div>@endif
                    <div class="act-i" wire:key="act-{{ $i }}"><span class="act-ic {{ $tone }}"><x-ic :name="$icon" /></span><div class="act-t"><div>
                        @if ($a['kind'] === 'upd')<b>{{ $a['who'] }}</b> updated progress <b>{{ $a['from'] }}% → {{ $a['to'] }}%</b> on <a class="link" href="#" onclick="event.preventDefault();{{ $openTask($a['task']->id) }}">{{ $a['task']->name }}</a>@if ($a['task']->assignee?->name !== $a['who']) <span class="muted">({{ $a['task']->assignee?->name }}'s task)</span>@endif
                        @elseif ($a['kind'] === 'sub')<b>{{ $a['who'] }}</b> submitted <a class="link" href="#" onclick="event.preventDefault();{{ $openTask($a['task']->id) }}">{{ $a['task']->name }}</a> for review
                        @elseif ($a['kind'] === 'ret')<b>{{ $a['who'] }}</b> {{ $a['reopen'] ? 'reopened' : 'returned' }} <a class="link" href="#" onclick="event.preventDefault();{{ $openTask($a['task']->id) }}">{{ $a['task']->name }}</a> to {{ $a['task']->assignee?->name }} for rework
                        @else @php $d = $a['delay']; @endphp<b>{{ $a['who'] }}</b> recorded a delay on @if ($d->task_id)<a class="link" href="#" onclick="event.preventDefault();{{ $openTask($d->task_id) }}">{{ $d->task?->name ?? $d->task_name }}</a>@else{{ $d->task_name }}@endif: {{ $d->cause }} · <b>{{ $d->days_lost }} {{ $d->days_lost === 1 ? 'day' : 'days' }} lost</b> · responsible: {{ $d->responsibleName() }}@endif
                        </div>@if ($note)<q>{{ $note }}</q>@endif<span class="xs muted">{{ $a['at']?->format('H:i') }}</span></div></div>
                @empty
                    <p class="small muted" style="padding:8px 0">{{ $all->isNotEmpty() ? 'Nothing matches. Try clearing the search or a filter.' : 'No activity yet. Updates appear here when the team writes them.' }}</p>
                @endforelse
                @if ($list->count() > $shownList->count())<button type="button" class="btn sm sec act-more" wire:click="$set('shown', {{ $shown + 20 }})"><x-ic name="chevrons-down" />Show more ({{ $list->count() - $shownList->count() }})</button>@endif
            </section>
        </div>
        @if ($see)<aside class="act-b">{!! $histCard() !!}</aside>@endif
    </div>
    <livewire:task-list scope="project" :project-id="$x->id" :popups-only="true" :key="'tla-'.$x->id" />
@endif
</div>
