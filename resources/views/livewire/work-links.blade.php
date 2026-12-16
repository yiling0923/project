{{-- "Staging and live links" card (mock linksCard) --}}
@php
    use App\Livewire\WorkLinks;
    $x = $this->work;
    $can = $this->canChange();
    $camp = $x instanceof \App\Models\Campaign;
@endphp
<section class="card pad">
    <div class="sh"><div><h3>Staging and live links</h3><div class="small muted">Where to try the work and where it runs.</div></div></div>
    <div class="lk-grid">
        @foreach (WorkLinks::KINDS as $k => [$label, $icon, $short])
            @php $v = $x->link($k); @endphp
            @if ($v)
                <div class="lk-row"><span class="lk-ic {{ $k }}"><x-ic :name="$icon" /></span><div style="min-width:0"><div class="small"><b>{{ $label }}</b></div><a class="link lk-url" title="{{ $v->url }}" href="{{ $v->url }}" target="_blank" rel="noopener noreferrer">{{ $v->url }}</a><div class="xs muted">Added by {{ $v->adder?->name ?? '—' }} · {{ $v->added_on->format('d/m/y') }}</div></div>
                    <div class="tact"><x-ib icon="copy" tip="Copy link" tone="bd" x-on:click="navigator.clipboard.writeText(@js($v->url)).then(() => toast('Link copied', 'check'))" />
                        @if ($can)<x-ib icon="pencil" tip="Change the {{ $short }} link" tone="bd" wire:click="openLink('{{ $k }}')" /><x-ib icon="trash-2" tip="Remove the {{ $short }} link" tone="bd dng" wire:click="askRemove('{{ $k }}')" />@endif</div></div>
            @else
                <div class="lk-row"><span class="lk-ic no"><x-ic :name="$icon" /></span><div><div class="small"><b>{{ $label }}</b></div><div class="xs muted">Not added yet</div></div>
                    @if ($can && $this->isOpen($k))<button type="button" class="btn sm sec" wire:click="openLink('{{ $k }}')"><x-ic name="plus" />Add link</button>@endif</div>
            @endif
        @endforeach
    </div>
    @foreach (array_keys(WorkLinks::KINDS) as $k)
        @if ($can && ! $x->link($k) && ! $this->isOpen($k))<div class="lk-lock"><x-ic name="lock" />{{ $this->hint($k) }}</div>@endif
    @endforeach
    @if ($camp)
        @php $R = $x->rollouts; @endphp
        <div class="lk-brands"><x-ic name="store" /><span class="small"><b>Brand tasks:</b> {{ $R->whereNotNull('live_url')->count() }} of {{ $R->count() }} have a live link · {{ $R->whereNotNull('staging_url')->count() }} have a test link. Each brand task keeps its own links.</span>
            <button type="button" class="btn sm sec" onclick="Livewire.dispatch('campaign-tab', { tab: 'grid' })">View brand tasks<x-ic name="arrow-right" /></button></div>
    @endif

    @if ($modal)
        @php $k = substr($modal, strpos($modal, '-') + 1); [$label, $icon, $short] = WorkLinks::KINDS[$k]; $was = $x->link($k); @endphp
        <div class="overlay" id="overlay" wire:key="ov-lk-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            @if (str_starts_with($modal, 'link-'))
                <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="lk-title" wire:submit="saveLink" novalidate>
                    <div class="modal-h"><span class="modal-ico"><x-ic :name="$icon" /></span><div style="flex:1;min-width:0"><h3 id="lk-title" style="padding-top:0">{{ $was ? 'Change' : 'Add' }} the {{ $short }} link</h3><div class="small muted">{{ $x->code() }} · {{ $x->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="fgrid"><div class="full"><label for="lk-url">{{ $label }} link <b class="req">*</b></label><input class="input" id="lk-url" maxlength="1000" placeholder="https://" autocomplete="off" wire:model="f.url" autofocus>
                        <div class="xs muted" style="margin-top:4px">Starts with https://. Everyone who can open this page can click it.</div></div></div>
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $was ? 'Save link' : 'Add link' }}</button></div>
                </form>
            @else
                <form class="modal" role="dialog" aria-modal="true" aria-labelledby="lk-title" wire:submit="removeLink" novalidate>
                    <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><h3 id="lk-title">Remove the {{ $short }} link?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b">{{ $was?->url }} is removed from {{ $x->name }}. You can add a new one later.</div>
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="trash-2" />Remove link</button></div>
                </form>
            @endif
        </div>
    @endif
</section>
