{{--
    Career Ladder card, shown on Organization › Departments (People mockup, owner 2026-12-15, ui-standards #41).
    One bar per designation, highest on top, wider as it goes up; click a bar to edit it, drag it to reorder.
--}}
@php
    use App\Models\Designation;
    $rows = $this->rows;
    $last = max(1, $rows->count() - 1);
@endphp
<section class="card pad dg-ladder-card">
    <div class="dg-head"><h3 class="dg-h"><x-ic name="trending-up" />Career Ladder</h3>
        @if ($this->canEdit)<button type="button" class="btn sec sm" wire:click="openAdd"><x-ic name="plus" />Add</button>@endif</div>
    <div class="dg-ladder" @if ($this->canEdit) wire:sort="sortTo" @endif>
        @foreach ($rows as $i => [$rc, $rlv, $rname, $rn, $rd])
            @php $bg = $rd->barColor(); @endphp
            <div class="dg-rung" wire:key="rung-{{ $rc }}" wire:sort:item="{{ $rc }}">
                @if ($this->canEdit)<span class="dg-grip" wire:sort:handle data-tip="Drag to Reorder" aria-hidden="true"><x-ic name="grip-vertical" /></span>@endif
                <span class="lv mono">L{{ $rlv }}</span>
                @if ($this->canEdit)
                    <button type="button" class="blk dg-bar" style="background:{{ $bg }};color:{{ Designation::textOn($bg) }};width:{{ round(min(100, 46 + ($rows->count() - 1 - $i) * (54 / $last))) }}%" wire:click="openEdit('{{ $rc }}')" data-tip="{{ $rname }} · {{ $rn }} {{ $rn === 1 ? 'Employee' : 'Employees' }}">{{ $rname }}<small>{{ $rn }}</small></button>
                @else
                    <a class="blk dg-bar" style="background:{{ $bg }};color:{{ Designation::textOn($bg) }};width:{{ round(min(100, 46 + ($rows->count() - 1 - $i) * (54 / $last))) }}%" href="{{ route('employees.lv', $rc) }}" data-tip="{{ $rname }} · {{ $rn }} {{ $rn === 1 ? 'Employee' : 'Employees' }}">{{ $rname }}<small>{{ $rn }}</small></a>
                @endif
            </div>
        @endforeach
    </div>
    <div class="dg-hint small muted">{{ $this->canEdit ? 'Click a bar to open it. Drag to reorder.' : 'Click a bar to see its employees.' }}</div>

    @if ($modal === 'edit')
        @php $d = $code ? \App\Models\Designation::of($code) : null; $k = $d ? $this->rows->firstWhere(0, $code)[3] ?? 0 : 0; $lvl = $d ? ($this->rows->firstWhere(0, $code)[1] ?? 0) : 0; @endphp
        <div class="overlay" id="overlay" wire:key="ov-dg" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal dg-modal" role="dialog" aria-modal="true" aria-labelledby="dg-title" wire:submit="save" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="layers" /></span><div style="flex:1;min-width:0"><h3 id="dg-title" style="padding-top:0">{{ $d ? $d->name : 'Add Designation' }}</h3>
                    <div class="small muted">{{ $d ? 'Employees keep this designation when it is renamed.' : 'Added at the bottom of the ladder. Drag it to reorder.' }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                @if ($d)<div class="dg-view"><span class="muted">Level L{{ $lvl }} · {{ $k }} {{ $k === 1 ? 'Employee' : 'Employees' }}</span><a class="btn sec sm" href="{{ route('employees.lv', $d->code) }}"><x-ic name="users" />View</a></div>@endif
                <div class="fgrid">
                    <div class="full"><label for="dg-n">Designation Name <b class="req">*</b></label><input class="input" id="dg-n" maxlength="40" autocomplete="off" wire:model="name" autofocus>
                        <div class="xs muted" style="margin-top:4px">Saved in Title Case, e.g. Senior Manager.</div></div>
                    <div class="full"><label for="dg-c">Colour <b class="req">*</b></label><input class="input" id="dg-c" type="color" style="padding:4px;height:44px" wire:model="color">
                        <div class="xs muted" style="margin-top:4px">Shown on the Career Ladder.</div></div>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f dg-f">@if ($d)<button type="button" class="btn sec" data-tip="Delete" aria-label="Delete designation" wire:click="openDelete('{{ $d->code }}')"><x-ic name="trash-2" /></button>@endif<span style="flex:1"></span>
                    <button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn"><x-ic name="check" />{{ $d ? 'Save' : 'Add Designation' }}</button></div>
            </form>
        </div>
    @elseif ($modal === 'delete' && ($d = \App\Models\Designation::of($code)))
        @php $held = \App\Models\Employee::where('level', $d->code)->count(); @endphp
        <div class="overlay" id="overlay" wire:key="ov-dg-del" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal dg-modal" role="dialog" aria-modal="true" aria-labelledby="dg-dtitle" wire:submit="delete" novalidate>
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><h3 id="dg-dtitle">Delete {{ $d->name }}?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b">This designation will be removed from the ladder. It can only be deleted when no employee holds it.</div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>
                @elseif ($held > 0)<div class="err" role="alert">{{ $held }} {{ $held === 1 ? 'employee holds' : 'employees hold' }} this designation. Assign them another designation first (Employees › Edit).</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button>@unless ($err || $held > 0)<button type="submit" class="btn danger"><x-ic name="trash-2" />Delete</button>@endunless</div>
            </form>
        </div>
    @endif
</section>
