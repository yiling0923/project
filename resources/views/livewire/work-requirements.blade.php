{{-- "Requirements" card (mock reqCard / reqModal) --}}
@php $mg = $this->canFiles(); $x = $this->work; @endphp
<section class="card pad">
    <div class="sh"><div><h3>Requirements @if ($list->isNotEmpty())<span class="cnt">{{ $list->count() }}</span>@endif</h3><div class="small muted">Designs, specs and files the team needs.</div></div>
        @if ($mg)<div class="sh-r"><button type="button" class="btn sm sec" wire:click="openAdd"><x-ic name="plus" />Add Requirement</button></div>@endif</div>
    @if ($list->isNotEmpty())
        <div class="req-list">
            @foreach ($list as $r)
                <div wire:key="rq-{{ $r->id }}">@include('livewire.partials.req-row', ['r' => $r, 'kind' => 'req', 'remove' => $mg ? "askRemove({$r->id})" : null, 'meta' => 'Added by '.($r->adder?->name ?? '—').' · '.$r->added_on->format('d/m/y')])</div>
            @endforeach
        </div>
    @else
        <div class="pv-empty">No requirements yet.</div>
    @endif

    @if ($modal)
        <div class="overlay" id="overlay" wire:key="ov-rq-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            @if ($modal === 'add')
                <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="rq-title" wire:submit="add" novalidate>
                    <div class="modal-h"><span class="modal-ico"><x-ic name="file-plus" /></span><div style="flex:1;min-width:0"><h3 id="rq-title" style="padding-top:0">Add to requirements</h3><div class="small muted">{{ $x->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    @include('livewire.partials.req-form')
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled" wire:target="add,rqFile"><x-ic name="plus" />Add</button></div>
                </form>
            @elseif ($toRemove)
                <form class="modal" role="dialog" aria-modal="true" aria-labelledby="rq-title" wire:submit="remove" novalidate>
                    <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><h3 id="rq-title">Remove this requirement?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b">{{ $toRemove->note ?: ($toRemove->url ?: $toRemove->file_name) }} will be removed from the {{ $type }}. The history keeps a record.</div>
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="trash-2" />Remove</button></div>
                </form>
            @endif
        </div>
    @endif
</section>
