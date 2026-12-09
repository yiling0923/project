{{-- "Prerequisites" card (mock preCard / preModal / preAttach) --}}
@php
    use App\Livewire\WorkPrerequisites as W;
    use App\Models\Prerequisite;
    $mg = $this->canFiles();
    $x = $this->work;
    $camp = $x instanceof \App\Models\Campaign;
    $done = $list->where('status', 'Done')->count();
    $req = '<b class="req">*</b>';
@endphp
<section class="card pad">
    <div class="sh"><div><h3>Prerequisites <span class="cnt">{{ $done }} of {{ $list->count() }}</span></h3><div class="small muted">{{ $camp ? 'Get these ready before brand tasks go live.' : 'Tick each one when it is ready, before Testing.' }}</div></div>
        @if ($mg)<div class="sh-r"><button type="button" class="btn sm sec" wire:click="openEdit"><x-ic name="plus" />Add</button></div>@endif</div>
    @if ($list->isNotEmpty())
        <div class="pre-card">
            @foreach ($list as $r)
                @php $mine = $r->owner_id === $this->me->id && ! $x->isClosed(); $isDone = $r->status === 'Done'; $red = ! $isDone && $r->due_date->lt(today()); @endphp
                <div class="pre-item {{ $isDone ? 'done' : '' }}" wire:key="pre-{{ $r->id }}">
                    @if ($mg || $mine)<button type="button" class="tick {{ $isDone ? 'on' : '' }}" data-tip="{{ $isDone ? 'Mark not ready' : 'Mark ready' }}" aria-label="{{ $isDone ? 'Mark not ready' : 'Mark ready' }}" aria-pressed="{{ $isDone ? 'true' : 'false' }}" wire:click="toggle({{ $r->id }})"><x-ic name="check" /></button>
                    @else<span class="tick {{ $isDone ? 'on' : '' }}"><x-ic name="check" /></span>@endif
                    <div class="pre-t"><b>{{ $r->item }}</b>
                        @if ($r->files->isNotEmpty())
                            <span class="pre-files">@foreach ($r->files as $fl)@if ($fl->kind === 'link')<a class="link xs" href="{{ $fl->url }}" target="_blank" rel="noopener noreferrer"><x-ic name="link" />{{ $fl->note ?: $fl->url }}</a>@else<a class="link xs" href="{{ route('work-file', ['pre', $fl]) }}"><x-ic name="paperclip" />{{ $fl->note ?: $fl->file_name }}</a>@endif @endforeach</span>
                        @endif</div>
                    <span class="pre-own">{{ $r->ownerName() }}</span>
                    <span class="pre-due {{ $red ? 'due-red' : '' }}">{{ $r->due_date->format('d M Y') }}</span>
                    @if ($mg || $mine)<span class="tact"><x-ib icon="paperclip" tip="Attach file or link" wire:click="openAttach({{ $r->id }})" />@if ($mg)<x-ib icon="pencil" tip="Edit" wire:click="openEdit({{ $r->id }})" />@endif</span>@endif
                </div>
            @endforeach
        </div>
    @else
        <div class="pv-empty">Nothing listed yet.</div>
    @endif

    @if ($modal)
        <div class="overlay" id="overlay" wire:key="ov-pre-{{ $modal }}-{{ $f['id'] ?? 'new' }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            @if ($modal === 'edit')
                <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pre-title" wire:submit="save" novalidate>
                    <div class="modal-h"><span class="modal-ico"><x-ic name="clipboard-list" /></span><div style="flex:1;min-width:0"><h3 id="pre-title" style="padding-top:0">{{ $current ? 'Edit prerequisite' : 'Add prerequisite' }}</h3><div class="small muted">{{ $x->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="fgrid">
                        <div class="full"><label for="pre-item">Item {!! $req !!}</label><input class="input" id="pre-item" maxlength="150" placeholder="e.g. {{ $examples->first() ?? 'Domain name' }}" wire:model="f.item" autofocus></div>
                        <div><label for="pre-owner">Owner {!! $req !!}</label><x-pick id="pre-owner" :options="$this->ownerPick()" model="f.owner" placeholder="Choose the owner" /></div>
                        <div><label for="pre-due">Due {!! $req !!}</label><input class="input" id="pre-due" type="date" wire:model="f.due"></div>
                        <div><label for="pre-status">Status {!! $req !!}</label><select class="input" id="pre-status" wire:model="f.status">@foreach (Prerequisite::STATUSES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
                        <div class="full"><label for="pre-note">Note</label><textarea class="input" id="pre-note" rows="3" maxlength="1000" placeholder="Where it is, what is missing" wire:model="f.note"></textarea></div>
                    </div>
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f">
                        @if ($current)<button type="button" class="btn danger-o" style="margin-right:auto" wire:click="delete"><x-ic name="trash-2" />Remove</button>@endif
                        <button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $current ? 'Save' : 'Add' }}</button></div>
                </form>
            @elseif ($modal === 'attach' && $current)
                <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pre-title" wire:submit="attach" novalidate>
                    <div class="modal-h"><span class="modal-ico"><x-ic name="paperclip" /></span><div style="flex:1;min-width:0"><h3 id="pre-title" style="padding-top:0">Attach to “{{ $current->item }}”</h3><div class="small muted">{{ $x->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    @if ($current->files->isNotEmpty())
                        <div class="req-list">@foreach ($current->files as $fl)<div wire:key="pf-{{ $fl->id }}">@include('livewire.partials.req-row', ['r' => $fl, 'kind' => 'pre', 'remove' => "detach({$fl->id})"])</div>@endforeach</div>
                    @endif
                    @include('livewire.partials.req-form')
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Close</button><button type="submit" class="btn" wire:loading.attr="disabled" wire:target="attach,rqFile"><x-ic name="paperclip" />Attach</button></div>
                </form>
            @endif
        </div>
    @endif
</section>
