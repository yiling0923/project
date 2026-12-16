{{--
    Popups of Work › Projects & Campaigns (mock newWork, teamPopup, confirmPopup, editWorkPopup, holdPopup, restartWork,
    featPopup, undoFeat, cancelPopup, restoreWork, deletePopup). Centred; the overlay closes on a click outside or Esc.
--}}
@php
    use App\Livewire\WorkList;
    use App\Models\Campaign;
    use App\Support\WorkPeople;
    $xs = $this->modalXs;
    $x = $xs->first();
    $req = '<b class="req">*</b>';
    $nameList = $xs->count() === 1 ? $x?->name : $xs->count().' items';
    $stText = fn ($s) => $s === 'accepted' ? 'confirmed' : ($s === 'declined' ? 'declined' : 'waiting');
@endphp
@if ($modal && ($modal === 'new' || $x))
    <div class="overlay" id="overlay" wire:key="ov-wl-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">

    @if ($modal === 'new')
        <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="plus" /></span><h3 id="m-title">What do you want to create?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="choices">
                <button type="button" class="choice" wire:click="choose('campaign')"><x-ic name="sparkles" /><b>Campaign</b><span>An event across several brands, e.g. Christmas Event. Uses the 6-step wizard.</span></button>
                <button type="button" class="choice" wire:click="choose('project')"><x-ic name="folder-kanban" /><b>Project</b><span>A build for one client, with phases and tasks, e.g. a booking platform.</span></button>
            </div>
        </div>

    @elseif ($modal === 'team')
        <div class="modal team-pop" role="dialog" aria-modal="true" aria-labelledby="m-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="users" /></span><div class="team-h"><h3 id="m-title">Managed by</h3><p class="xs muted">{{ $x->name }}</p></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <ul class="team-list">
                @foreach ($x->team() as [$u, $role])
                    <li><span class="av" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><div><b>{{ $u->name }}</b><span class="xs muted">{{ $role }} · {{ WorkPeople::line($u) }}</span></div></li>
                @endforeach
            </ul>
        </div>

    @elseif ($modal === 'confirm')
        @php $role = $x->pendingFor($this->me); $team = $x->members->whereIn('role', ['pm', 'pic', 'designer'])->reject(fn ($m) => $m->user_id === $this->me->id); @endphp
        <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="confirm" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="play" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Start {{ $x->name }}?</h3><div class="small muted">You are {{ ['pm' => 'a Project Manager', 'pic' => 'the PIC', 'designer' => 'a Designer'][$role] ?? 'on this project' }}.</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="note full"><x-ic name="info" /><span>The project goes to Planning now: add milestones first, then the tasks inside them. {{ $team->isNotEmpty() ? $team->map(fn ($m) => $m->user?->name)->filter()->unique()->implode(', ').' will be told you started it.' : '' }}</span></div>
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button>
                <button type="submit" class="btn ok" wire:loading.attr="disabled"><x-ic name="play" />Start project</button></div>
        </form>

    @elseif ($modal === 'edit')
        @php $camp = $x instanceof Campaign; @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="saveEdit" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="pencil" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Edit {{ $this->word($x) }}: {{ $x->name }}</h3>@unless ($camp)<div class="small muted">People you add as Project Manager or PIC are asked to confirm.</div>@endunless</div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                @include('livewire.partials.people-pick', ['field' => 'pms', 'label' => 'Project Managers', 'req' => true, 'options' => $this->pickerOptions('pms'), 'value' => $f['pms'] ?? [], 'add' => 'Add a Project Manager…', 'empty' => 'No Project Manager chosen yet', 'help' => 'Product Team members. Pick one or more.'])
                @include('livewire.partials.people-pick', ['field' => 'pics', 'label' => 'PIC (person in charge)', 'req' => true, 'options' => $this->pickerOptions('pics'), 'value' => $f['pics'] ?? [], 'add' => 'Add a PIC…', 'empty' => 'No PIC chosen yet', 'help' => 'A Head of Department, a Senior, a Product Team member, the GM or the CEO.'])
                @include('livewire.partials.people-pick', ['field' => 'designers', 'label' => 'Designers', 'req' => false, 'optional' => true, 'options' => $this->pickerOptions('designers'), 'value' => $f['designers'] ?? [], 'add' => 'Add a designer…', 'empty' => 'No designer yet', 'help' => 'Partners are usually the designers.'])
                <div class="full"><label for="f-desc">Description <span class="muted xs">(Optional)</span></label><textarea class="input" id="f-desc" rows="2" maxlength="1000" wire:model="f.desc"></textarea></div>
                <div><label for="f-start">Start {!! $req !!}</label><input class="input" id="f-start" type="date" wire:model="f.start"></div>
                <div><label for="f-end">End {!! $req !!}</label><input class="input" id="f-end" type="date" wire:model="f.end"></div>
                <div class="full"><label for="f-pri">Priority {!! $req !!}</label><select class="input" id="f-pri" wire:model="f.pri">@foreach (WorkList::PRIORITIES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div class="full"><label for="f-reason">Reason for the change <span class="muted xs">(Optional)</span></label><textarea class="input" id="f-reason" rows="2" maxlength="1000" wire:model="f.reason"></textarea></div>
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save changes</button></div>
        </form>

    @elseif (in_array($modal, ['hold', 'archive', 'feat'], true))
        @php
            [$title, $icon, $tone, $submit, $ok, $okIcon, $okCls] = match ($modal) {
                'hold' => ['Put on hold', 'pause', '', 'hold', 'Put on hold', 'pause', ''],
                'feat' => ['Finish features', 'flag', '', 'finishFeatures', 'Finish features', 'flag', 'ok'],
                'archive' => [$xs->count() === 1 ? 'Archive '.$this->word($x) : 'Archive '.$xs->count().' items', 'archive', 'bad', 'archive', 'Archive', 'archive', 'danger'],
            };
        @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $submit }}" novalidate>
            <div class="modal-h"><span class="modal-ico {{ $tone }}"><x-ic :name="$icon" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $title }}</h3><div class="small muted">{{ $nameList }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                @if ($modal === 'feat')
                    <div class="note full"><x-ic name="info" /><span>Marks the features as finished. The stage does not change. You can undo it later.</span></div>
                    <div class="full"><label for="f-note">Note (optional)</label><textarea class="input" id="f-note" rows="3" maxlength="1000" placeholder="e.g. all features demoed to the client" wire:model="f.note"></textarea></div>
                @else
                    <div class="full"><label for="f-cat">{{ $modal === 'hold' ? 'Why is it being paused?' : 'Why is it being archived?' }} {!! $req !!}</label><select class="input" id="f-cat" wire:model="f.cat">
                        <option value="">Select a reason</option>@foreach ($modal === 'hold' ? WorkList::HOLD_REASONS : WorkList::ARCHIVE_REASONS as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select></div>
                    <div class="full"><label for="f-note">Details {!! $req !!}</label><textarea class="input" id="f-note" rows="3" maxlength="1000" @if ($modal === 'hold') placeholder="What are you waiting for?" @endif wire:model="f.note"></textarea></div>
                    @if ($modal === 'hold')
                        <div class="full"><label for="f-until">Expected to restart (optional)</label><input class="input" id="f-until" type="date" min="{{ today()->toDateString() }}" wire:model="f.until"></div>
                        <div class="note full"><x-ic name="info" /><span>Nobody can start work. Tasks are not counted as late while it is on hold.</span></div>
                    @else
                        <div class="note full"><x-ic name="info" /><span>All work stops and it moves to the Archive. You can restore it from the Archive any time.</span></div>
                    @endif
                @endif
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn {{ $okCls }}" wire:loading.attr="disabled"><x-ic :name="$okIcon" />{{ $ok }}</button></div>
        </form>

    @elseif ($modal === 'restore' && $x && count($stale = $this->staleDates($x)))
        {{-- dates that passed while it was archived: each one is set again before it is restored (user 2026-11-25) --}}
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="restore" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="archive-restore" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Restore {{ $this->word($x) }}?</h3><div class="small muted">{{ $x->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="note warn" style="margin:0 0 10px"><x-ic name="triangle-alert" /><span>{{ count($stale) }} {{ count($stale) === 1 ? 'date has' : 'dates have' }} passed while it was archived. Set a new date for each one; only then is it restored. People whose task date changes are told.</span></div>
            <div class="scroll" style="max-height:48vh;overflow-y:auto"><table class="tbl mini"><thead><tr><th>What</th><th>Was</th><th>New date <b class="req">*</b></th></tr></thead><tbody>
                @foreach ($stale as $r)
                    <tr wire:key="rd-{{ $r['key'] }}"><td>{{ $r['label'] }}<div class="xs muted">{{ $r['sub'] }}</div></td><td class="nowrap"><span class="due-red">{{ date('d/m/y', strtotime($r['old'])) }}</span></td>
                        <td><input class="input" type="date" min="{{ today()->toDateString() }}" wire:model="f.dates.{{ $r['key'] }}" aria-label="New date for {{ $r['label'] }}"></td></tr>
                @endforeach
            </tbody></table></div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="archive-restore" />Set the dates and restore</button></div>
        </form>

    @elseif (in_array($modal, ['restart', 'undo', 'restore'], true))
        @php
            [$title, $icon, $body, $submit, $ok] = match ($modal) {
                'restart' => ['Restart '.$this->word($x).'?', 'play', "{$x->name} was on hold since ".$x->hold_since?->format('d/m/y').'. Work can continue.', 'restart', 'Restart'],
                'undo' => ['Undo "Features finished"?', 'undo-2', "Removes the mark from {$x->name}. The stage does not change.", 'undoFeatures', 'Undo'],
                'restore' => ['Restore '.$this->word($x).'?', 'archive-restore', "{$x->name} leaves the Archive and becomes active again.", 'restore', 'Restore'],
            };
        @endphp
        <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $submit }}" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic :name="$icon" /></span><h3 id="m-title">{{ $title }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="modal-b" id="m-body">{{ $body }}</div>
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic :name="$icon" />{{ $ok }}</button></div>
        </form>

    @elseif ($modal === 'delete')
        @php $word = $xs->count() === 1 ? $x->name : 'DELETE'; $skip = (int) ($f['skip'] ?? 0); @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="delete" novalidate>
            <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $xs->count() === 1 ? 'Delete '.$this->word($x).' permanently?' : 'Delete '.$xs->count().' items permanently?' }}</h3><div class="small muted">{{ $nameList }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="note full"><x-ic name="info" /><span>This cannot be undone. {{ $xs->count() === 1 ? 'The project, its milestones and its tasks are' : 'These items, their milestones and their tasks are' }} removed for good. The audit log keeps a record.@if ($skip) {{ $skip }} selected {{ $skip === 1 ? 'item is' : 'items are' }} skipped.@endif</span></div>
                <div class="full"><label for="f-reason">Reason {!! $req !!}</label><textarea class="input" id="f-reason" rows="3" maxlength="1000" wire:model="f.reason"></textarea></div>
                <div class="full"><label for="f-confirm">Type "{{ $word }}" to confirm {!! $req !!}</label><input class="input" id="f-confirm" autocomplete="off" wire:model="f.confirm"></div>
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="trash-2" />Delete permanently</button></div>
        </form>
    @endif
    </div>
@endif
