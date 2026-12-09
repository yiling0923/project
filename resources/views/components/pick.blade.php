{{--
    People drop-down with a Search box (mock "Nicer drop-downs"): button + a list that opens over the popup.
    More than 7 people → a "Search..." box (name, position, department). Keys: ↑ ↓ Enter, Esc closes only the list.

    One person:      <x-pick id="f-who" :options="$opts" model="f.who" />            (like wire:model, deferred)
    Sent at once:    <x-pick id="f-rev" :options="$opts" model="f.rev" :live="true" />   (like wire:model.live)
    Add to a list:   <x-pick id="pk-who" :options="$left" field="who" placeholder="Add a person…" />   ($wire.pickAdd)
    $options: [['id' => .., 'label' => 'Name · rest', 'group' => 'Department'], ...] — same group next to each other.
--}}
@props(['options', 'model' => null, 'field' => null, 'placeholder' => 'Choose a person', 'id' => null, 'live' => false])
@php
    $opts = collect($options)->map(fn ($o) => ['id' => (string) $o['id'], 'label' => (string) $o['label'], 'group' => (string) ($o['group'] ?? '')])
        ->groupBy('group', true)->flatten(1)->values();
    $bind = $model ? "\$wire.entangle('{$model}')".($live ? '.live' : '') : 'null';
    $fieldJs = $field ? "'{$field}'" : 'null';
@endphp
<div {{ $attributes->merge(['class' => 'cs']) }} x-data="pick(@js($opts), {{ $bind }}, {{ $fieldJs }})">
    <button type="button" class="cs-b" x-ref="btn" @if ($id) id="{{ $id }}" @endif aria-haspopup="listbox" :aria-expanded="open"
        @click="toggle()" @keydown.down.prevent="show()">
        <span class="cs-t">
            <span class="cs-ph" x-show="field || !chosen">{{ $field && ! $opts->count() ? 'Everyone is chosen' : $placeholder }}</span>
            <template x-if="!field && chosen"><span class="cs-t"><span class="cs-m" x-text="name(chosen)"></span><span class="cs-s" x-text="rest(chosen)"></span></span></template>
        </span>
        <svg class="cs-c" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <template x-teleport="body">
        <div class="cs-p" role="listbox" tabindex="-1" x-show="open" x-init="panelEl = $el" :style="pos" @keydown="key($event)" style="display:none">
            <template x-if="opts.length > 7">
                <div class="cs-q"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>
                    <input type="text" placeholder="Search..." aria-label="Search people" x-model="q" @input="act = 0"></div>
            </template>
            <div class="cs-list" @mousedown.prevent>
                <template x-for="g in groups" :key="g.name">
                    <div>
                        <div class="cs-g" x-show="g.name" x-text="g.name"></div>
                        <template x-for="o in g.items" :key="o.id">
                            <div class="cs-o" role="option" :class="{ act: o.i === act, on: !field && o.id === String(sel ?? '') }" :aria-selected="!field && o.id === String(sel ?? '')"
                                @click="pick(o)" @mousemove="act = o.i">
                                <span class="cs-tx"><b x-text="name(o)"></b><small x-show="rest(o)" x-text="rest(o)"></small></span>
                                <svg x-show="!field && o.id === String(sel ?? '')" class="cs-k" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                            </div>
                        </template>
                    </div>
                </template>
                <div class="cs-e" x-show="!vis.length">Nothing matches.</div>
            </div>
        </div>
    </template>
</div>
