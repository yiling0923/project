{{--
    Organization › Designations (Meridian mockup pgDesignations, user 2026-11-24). Since 2026-12-01 the ladder is in the database:
    add, edit (name, track, rules), move up / down, delete when nobody has it. Phones: each row is a card (ui-standards #3).
--}}
@php
    use App\Livewire\Designations;
    use App\Models\Designation;
    $ladder = $this->rows->reverse()->values();   // lowest first; CSS stacks it upside down, so the highest rung is on top
    $last = $this->rows->count() - 1;
    $rules = function (Designation $d) {
        $chips = collect(Designations::RULES)->filter(fn ($r) => $d->{$r[0]})->map(fn ($r) => '<span class="chip sm c-gray" data-tip="'.e($r[2]).'">'.e($r[1]).'</span>');
        if ($d->escalate_days) {
            $chips->push('<span class="chip sm c-amber" data-tip="Reviews and flags nobody acts on reach them after this many working days">Escalate after '.$d->escalate_days.' d</span>');
        }
        if ($d->access_role) {
            $chips->push('<span class="chip sm c-blue" data-tip="New employees with this designation get this access role">Role: '.e($this->roles[$d->access_role] ?? $d->access_role).'</span>');
        }

        if ($d->project_news) {
            $chips->push('<span class="chip sm c-gray" data-tip="Bell news about every project and campaign">News: '.($d->project_news === 'all' ? 'all projects' : 'completed projects').'</span>');
        }

        return $chips->implode(' ') ?: '<span class="xs muted">No extra rules</span>';
    };
@endphp
<div>
  <div class="dg-wrap">
    {{-- Career ladder (Meridian mockup "card p-5", user 2026-11-24): one rung per designation, wider as it goes up --}}
    <section class="card pad dg-ladder-card">
        <h3 class="dg-h"><x-ic name="trending-up" />Career ladder</h3>
        <p class="xs muted" style="margin:2px 0 14px">Each designation is one rung, highest on top.@if ($this->canEdit) <b>Drag a rung</b> (or a row on the right) to move it.@endif</p>
        <div class="dg-ladder" @if ($this->canEdit) wire:sort="sortFromLadder" @endif>
            @foreach ($ladder as $i => [$code, $lv, $name, $n, $d])
                <div class="dg-rung" wire:key="rung-{{ $code }}" wire:sort:item="{{ $code }}"><span class="lv mono">L{{ $lv }}</span>
                    <span class="blk" style="background:{{ Designation::TRACKS[$d->track] ?? '#9aa3b5' }};width:{{ min(100, 46 + $i * (54 / max(1, $last))) }}%" data-tip="{{ $name }} · {{ $n }} {{ $n === 1 ? 'employee' : 'employees' }} · {{ $d->track }}">{{ $name }}</span></div>
            @endforeach
        </div>
        <div class="dg-legend">@foreach (Designation::TRACKS as $t => $c)<span><i style="background:{{ $c }}"></i>{{ $t }}</span>@endforeach</div>
    </section>

    <section class="card">
        @if ($this->canEdit)
            <div class="toolbar"><span class="small muted" style="flex:1">{{ $this->rows->count() }} designations</span><button type="button" class="btn" wire:click="openAdd"><x-ic name="plus" />Add designation</button></div>
        @endif
        <div class="scroll mcards"><table class="tbl dg mcards">
            <thead><tr><th style="width:70px">Level</th><th>Designation</th><th>Rules</th><th class="c" style="width:100px">Employees</th><th style="width:{{ $this->canEdit ? 190 : 70 }}px">Actions</th></tr></thead>
            <tbody @if ($this->canEdit) wire:sort="sortTo" @endif>
                @foreach ($this->rows as $i => [$code, $lv, $name, $n, $d])
                    <tr class="mrow" wire:key="dg-{{ $code }}" wire:sort:item="{{ $code }}">
                        <td class="mono nowrap">@if ($this->canEdit)<span class="dg-grip" wire:sort:handle data-tip="Drag to move" aria-hidden="true"><x-ic name="grip-vertical" /></span>@endif L{{ $lv }}</td>
                        <td><b>{{ $name }}</b><div class="xs muted">{{ $d->track }}</div></td>
                        <td class="small">{!! $rules($d) !!}</td>
                        <td class="c"><b>{{ $n }}</b></td>
                        <td><div class="tact">
                            <a class="icon-btn" href="{{ route('employees.lv', $code) }}" data-tip="View employees" aria-label="View employees who are {{ $name }}"><x-ic name="users" /></a>
                            @if ($this->canEdit)
                                <x-ib icon="square-pen" tip="Edit designation" wire:click="openEdit('{{ $code }}')" />
                                <x-ib icon="arrow-up" tip="Move up" wire:click="move('{{ $code }}', -1)" :disabled="$i === 0" />
                                <x-ib icon="arrow-down" tip="Move down" wire:click="move('{{ $code }}', 1)" :disabled="$i === $last" />
                                <x-ib icon="trash-2" tip="{{ $n ? 'People have it: cannot delete' : 'Delete designation' }}" wire:click="openDelete('{{ $code }}')" />
                            @endif
                        </div></td>
                        <td class="mc" colspan="5">
                            <div class="mc-top">@if ($this->canEdit)<span class="dg-grip" wire:sort:handle aria-hidden="true"><x-ic name="grip-vertical" /></span>@endif<span class="mc-t"><b>{{ $name }}</b><small>L{{ $lv }} · {{ $d->track }} · {{ $n }} {{ $n === 1 ? 'employee' : 'employees' }}</small></span></div>
                            <div class="mc-mid"><div class="mc-meta"><span>{!! $rules($d) !!}</span></div></div>
                            <div class="mc-act"><span class="mc-grow"></span>
                                <a class="icon-btn" href="{{ route('employees.lv', $code) }}" data-tip="View employees" aria-label="View employees who are {{ $name }}"><x-ic name="users" /></a>
                                @if ($this->canEdit)
                                    <x-ib icon="square-pen" tip="Edit designation" wire:click="openEdit('{{ $code }}')" />
                                    <x-ib icon="arrow-up" tip="Move up" wire:click="move('{{ $code }}', -1)" :disabled="$i === 0" />
                                    <x-ib icon="arrow-down" tip="Move down" wire:click="move('{{ $code }}', 1)" :disabled="$i === $last" />
                                    <x-ib icon="trash-2" tip="Delete designation" wire:click="openDelete('{{ $code }}')" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
  </div>
    <p class="xs muted" style="margin-top:12px">Designations are kept in the database. A change shows everywhere straight away; people keep their designation when it is renamed or moved. A designation can only be deleted when nobody has it.</p>

    @if ($modal === 'edit')
        <div class="overlay" id="overlay" wire:key="ov-dg" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="dg-title" wire:submit="save" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="layers" /></span><div style="flex:1;min-width:0"><h3 id="dg-title" style="padding-top:0">{{ $code ? 'Edit designation' : 'Add designation' }}</h3>
                    <div class="small muted">{{ $code ? 'Code '.$code.' · people keep it when it is renamed' : 'Added at the bottom of the ladder; move it with the arrows' }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="fgrid">
                    <div><label for="dg-n">Designation name <b class="req">*</b></label><input class="input" id="dg-n" maxlength="40" autocomplete="off" wire:model="name" autofocus></div>
                    <div><label for="dg-t">Track (ladder colour)</label><select class="input" id="dg-t" wire:model="f.track">@foreach (Designation::TRACKS as $t => $c)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
                    <div class="full"><label>What people with this designation may do</label>
                        @foreach (Designations::RULES as [$col, $label, $help])
                            <label class="chk" style="display:flex;align-items:flex-start;margin:8px 0"><input type="checkbox" wire:model="f.{{ $col }}"><span><b>{{ $label }}</b><br><span class="xs muted">{{ $help }}</span></span></label>
                        @endforeach
                    </div>
                    <div><label for="dg-e">Escalate after (working days)</label><input class="input" id="dg-e" type="number" min="1" max="30" placeholder="Never" wire:model="f.escalate_days">
                        <div class="xs muted" style="margin-top:4px">Reviews and flags nobody acts on reach them after this many days. Empty = never.</div></div>
                    <div><label for="dg-r">Access role for new employees</label><select class="input" id="dg-r" wire:model="f.access_role"><option value="">Decided by department (default)</option>@foreach ($this->roles as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        <div class="xs muted" style="margin-top:4px">Only for new employees; existing accounts keep theirs.</div></div>
                    <div class="full"><label for="dg-p">Project news in the bell</label><select class="input" id="dg-p" wire:model="f.project_news">@foreach (Designation::NEWS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        <div class="xs muted" style="margin-top:4px">About every project and campaign, not only their own (GM: all, CEO: completed, by default).</div></div>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn"><x-ic name="check" />{{ $code ? 'Save' : 'Add designation' }}</button></div>
            </form>
        </div>
    @elseif ($modal === 'delete' && ($d = Designation::of($code)))
        <div class="overlay" id="overlay" wire:key="ov-dg-del" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="dg-dtitle" wire:submit="delete" novalidate>
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><h3 id="dg-dtitle">Delete {{ $d->name }}?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b">It is removed from the ladder. This is only possible when no employee has it.</div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button>@unless ($err)<button type="submit" class="btn danger"><x-ic name="trash-2" />Delete</button>@endunless</div>
            </form>
        </div>
    @endif
</div>
