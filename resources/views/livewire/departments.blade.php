{{--
    Organization › Departments (Meridian mockup pgDepartments, user 2026-11-24). Desktop: the mockup's table.
    Phones: each row is a card, no sideways scrolling (ui-standards #3).
--}}
@php
    use App\Models\Department;
    use App\Support\Org;
    $edit = $this->canEdit;
    $kindChip = fn ($k) => '<span class="chip sm '.($k === 'Support' ? 'c-amber' : 'c-sky').'">'.e($k).'</span>';
    $groups = fn (Department $d) => $d->teams->sortBy('name')->map(function ($t) {
        $leads = $t->members->where('is_lead', true)->map(fn ($m) => $m->user?->name)->filter()->implode(', ');

        return '<span class="chip sm c-gray dp-g">'.e($t->name).' · '.e($leads ?: '—').'</span>';
    })->implode('') ?: '<span class="muted">—</span>';
    $head = fn (Department $d) => $d->head ? '<span class="who-c"><span class="av sm0" style="'.e($d->head->avatarStyle()).'">'.e($d->head->initials()).'</span><span>'.e($d->head->name).'</span></span>' : '<span class="muted">—</span>';
@endphp
<div>
    <section class="card">
        <div class="scroll mcards"><table class="tbl dp mcards">
            <thead><tr><th>Department</th><th>Type</th><th>Head of department</th><th>Groups (team leads)</th><th class="c">Headcount</th><th>Actions</th></tr></thead>
            <tbody @if ($edit) wire:sort="sortTo" @endif>
                @forelse ($this->departments as $d)
                    @php $n = (int) ($this->headcount[$d->id] ?? 0); @endphp
                    <tr class="mrow" wire:key="dp-{{ $d->id }}" wire:sort:item="{{ $d->id }}">
                        <td><span class="dp-n">@if ($edit)<span class="dg-grip" wire:sort:handle data-tip="Drag to move" aria-hidden="true"><x-ic name="grip-vertical" /></span>@endif<i class="dp-dot" style="background:{{ Org::color($d->name) }}"></i><b>{{ $d->name }}</b></span></td>
                        <td>{!! $kindChip($d->kind) !!}</td>
                        <td>{!! $head($d) !!}</td>
                        <td><div class="dp-gs">{!! $groups($d) !!}</div></td>
                        <td class="c"><b>{{ $n }}</b></td>
                        <td><div class="tact">
                            <a class="icon-btn" href="{{ route('employees.dept', $d) }}" data-tip="View members" aria-label="View members of {{ $d->name }}"><x-ic name="users" /></a>
                            @if ($edit)
                                <x-ib icon="square-pen" tip="Edit department" wire:click="openEdit({{ $d->id }})" />
                                <x-ib icon="arrow-up" tip="Move up" wire:click="move({{ $d->id }}, -1)" :disabled="$loop->first" />
                                <x-ib icon="arrow-down" tip="Move down" wire:click="move({{ $d->id }}, 1)" :disabled="$loop->last" />
                                <x-ib icon="trash-2" tip="Delete department" tone="bd dng" wire:click="askDelete({{ $d->id }})" />
                            @endif
                        </div></td>
                        {{-- phones only: the same row as a card --}}
                        <td class="mc" colspan="6">
                            <div class="mc-top">@if ($edit)<span class="dg-grip" wire:sort:handle aria-hidden="true"><x-ic name="grip-vertical" /></span>@endif<span class="mc-t"><b><i class="dp-dot" style="background:{{ Org::color($d->name) }}"></i>{{ $d->name }}</b><small>{{ $n }} {{ $n === 1 ? 'person' : 'people' }}</small></span>{!! $kindChip($d->kind) !!}</div>
                            <div class="mc-mid"><div class="mc-meta"><span>Head: {!! $head($d) !!}</span></div></div>
                            <div class="dp-gs">{!! $groups($d) !!}</div>
                            <div class="mc-act"><span class="mc-grow"></span>
                                <a class="icon-btn" href="{{ route('employees.dept', $d) }}" data-tip="View members" aria-label="View members of {{ $d->name }}"><x-ic name="users" /></a>
                                @if ($edit)
                                    <x-ib icon="square-pen" tip="Edit department" wire:click="openEdit({{ $d->id }})" />
                                    <x-ib icon="arrow-up" tip="Move up" wire:click="move({{ $d->id }}, -1)" :disabled="$loop->first" />
                                    <x-ib icon="arrow-down" tip="Move down" wire:click="move({{ $d->id }}, 1)" :disabled="$loop->last" />
                                    <x-ib icon="trash-2" tip="Delete department" tone="bd dng" wire:click="askDelete({{ $d->id }})" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><span class="big"><x-ic name="building" /></span><h3>No departments yet</h3><p class="muted small">Add the departments people work in.</p></div></td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
    <p class="xs muted" style="margin-top:12px">Each department has at most one head and any number of groups; each group can have no, one or several team leads (People › Teams). Employees, Teams and the Organization Chart use these departments straight away, in this order.@if ($edit) <b>Drag a row</b> by its ⠿ to change the order.@endif @unless ($edit) Only System Admin can change them.@endunless</p>

    @if ($modal === 'edit')
        @php $d = $this->target; $req = '<b class="req">*</b>'; @endphp
        <div class="overlay" id="overlay" wire:key="ov-dp-edit" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="dp-title" wire:submit="save" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="building" /></span><h3 id="dp-title">{{ $d ? 'Edit department' : 'Add department' }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="fgrid">
                    <div class="full"><label for="dp-n">Name {!! $req !!}</label><input class="input" id="dp-n" maxlength="80" autocomplete="off" placeholder="e.g. QA Team" wire:model="f.name" autofocus>
                        @if ($d)<div class="xs muted" style="margin-top:4px">Projects that list this department follow the new name.</div>@endif</div>
                    <div><label for="dp-k">Type {!! $req !!}</label><select class="input" id="dp-k" wire:model="f.kind">@foreach (Department::KINDS as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select></div>
                    <div><label for="dp-c">Colour {!! $req !!}</label><input class="input" id="dp-c" type="color" style="padding:4px;height:44px" wire:model="f.color"></div>
                    <div class="full"><label for="dp-h">Head of department</label>
                        <select class="input" id="dp-h" wire:model="f.head"><option value="">— None —</option>@foreach ($this->headOptions($d?->id) as $u)<option value="{{ $u->id }}">{{ $u->name }} · {{ \App\Models\User::levelName($u->employee?->level) }}</option>@endforeach</select>
                        <div class="xs muted" style="margin-top:4px">{{ $d ? 'Someone who works in this department.' : 'Add people to the department first, then choose its head.' }}</div></div>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $d ? 'Save' : 'Add department' }}</button></div>
            </form>
        </div>
    @elseif ($modal === 'del' && $this->target)
        @php $d = $this->target; $why = $this->blocker($d); @endphp
        <div class="overlay" id="overlay" wire:key="ov-dp-del" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="dp-dtitle" wire:submit="delete" novalidate>
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><h3 id="dp-dtitle">{{ $why ? 'Cannot delete yet' : 'Delete '.$d->name.'?' }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b">{{ $why ?? 'It is removed from the list. Projects that listed it keep the name in their history.' }}</div>
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button>@unless ($why)<button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="trash-2" />Delete</button>@endunless</div>
            </form>
        </div>
    @endif
</div>
