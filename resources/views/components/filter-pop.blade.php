{{-- One "Filters" button that opens a small panel holding the list's filter drop-downs (owner 2026-12-10, option I).
     $count = how many filters are on; $clear = Livewire method that clears them. --}}
@props(['count' => 0, 'clear' => 'clearFilters'])
<div class="flp" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="if (! $event.target.closest('.cs-p')) open = false">
    <button type="button" class="btn sec flp-b {{ $count ? 'on' : '' }}" x-on:click="open = ! open" :aria-expanded="open.toString()"><x-ic name="sliders-horizontal" />Filters @if ($count)<span class="flp-n">{{ $count }}</span>@endif</button>
    <div class="flp-p" x-show="open" x-cloak style="display:none">
        {{ $slot }}
        @if ($count)<div class="flp-x"><button type="button" class="link small" wire:click="{{ $clear }}">Clear all</button></div>@endif
    </div>
</div>
