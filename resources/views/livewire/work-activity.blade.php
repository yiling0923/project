{{-- History tab (user 2026-12-09): every action on this project / campaign, newest first. Filters added 2026-12-10. --}}
@php
    $histAllRows = $this->seesAll() || $campaign ? $this->history() : collect();
    $people = $histAllRows->map(fn ($h) => $h->user?->name ?? 'System')->unique()->sort()->values();
    $acts = $histAllRows->pluck('action')->unique()->sort()->values();
    $qq = mb_strtolower(trim($q));
    $hist = $histAllRows->filter(fn ($h) => ($who === '' || ($h->user?->name ?? 'System') === $who) && ($act === '' || $h->action === $act)
        && ($qq === '' || str_contains(mb_strtolower($h->action.' '.$h->detail.' '.$h->reason.' '.($h->user?->name ?? '')), $qq)))->values();
    $nOn = ($who !== '' ? 1 : 0) + ($act !== '' ? 1 : 0);
@endphp
<div>
    <section class="card tl" style="margin-bottom:12px">
        <div class="toolbar" style="border:0">
            <div class="search"><x-ic name="search" />
                <input wire:model.live.debounce.150ms="q" placeholder="Search the history" aria-label="Search the history" autocomplete="off">
                <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
            </div>
            <x-filter-pop :count="$nOn" clear="clearFilters">
                <div class="flp-r"><label>Person</label><select class="input sel {{ $who !== '' ? 'on' : '' }}" aria-label="Filter by person" wire:model.live="who">
                    <option value="">Everyone</option>@foreach ($people as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></div>
                <div class="flp-r"><label>Action</label><select class="input sel {{ $act !== '' ? 'on' : '' }}" aria-label="Filter by action" wire:model.live="act">
                    <option value="">All actions</option>@foreach ($acts as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></div>
            </x-filter-pop>
        </div>
        @if ($nOn)
            <div class="fchips">
                @if ($who !== '')<button type="button" class="fchip" wire:click="$set('who', '')">Person: {{ $who }}<x-ic name="x" /></button>@endif
                @if ($act !== '')<button type="button" class="fchip" wire:click="$set('act', '')">Action: {{ $act }}<x-ic name="x" /></button>@endif
                <button type="button" class="link small" wire:click="clearFilters">Clear all</button>
            </div>
        @endif
    </section>
    {!! view('livewire.partials.history-card', ['hist' => $hist, 'histAll' => true, 'campaign' => $campaign, 'all' => true])->render() !!}
</div>
