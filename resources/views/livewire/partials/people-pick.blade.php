{{--
    People picker (mock openForm type "multi"): the chosen people as chips (× removes one), "Add a person…" below adds one
    (a list with a Search box, <x-pick>).
    Needs on the component: pickAdd(field, id) and pickRemove(field, id). $options: [['id', 'label', 'group'], …], $value: ids (strings).
--}}
@php
    $chosen = collect($value)->map(fn ($id) => $options->firstWhere('id', (int) $id) ?? ['id' => (int) $id, 'label' => \App\Models\User::find($id)?->name ?? '—'])->all();
    $left = $options->reject(fn ($o) => in_array((string) $o['id'], $value, true));
@endphp
<div class="full"><label for="pk-{{ $field }}">{{ $label }}@if ($req ?? false) <b class="req">*</b>@elseif ($optional ?? false) <span class="muted xs">(Optional)</span>@endif</label>
    <div class="msel" id="pk-{{ $field }}-box">
        <div class="mchips">
            @forelse ($chosen as $o)
                <span class="mchip">{{ explode(' · ', $o['label'])[0] }}<button type="button" aria-label="Remove {{ explode(' · ', $o['label'])[0] }}" data-tip="Remove" wire:click="pickRemove('{{ $field }}', '{{ $o['id'] }}')">×</button></span>
            @empty
                <span class="xs muted">{{ $empty }}</span>
            @endforelse
        </div>
        {{-- searchable list (mock "Nicer drop-downs", user 2026-11-24); a new key after each add so the list drops the chosen person --}}
        <x-pick id="pk-{{ $field }}" :options="$left" :field="$field" :placeholder="$add" wire:key="pk-{{ $field }}-{{ implode('-', $value) }}" />

    </div>
    @if (! empty($help))<div class="xs muted" style="margin-top:4px">{{ $help }}</div>@endif
</div>
