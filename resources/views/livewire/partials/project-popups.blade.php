{{-- Project page popups (mock rolesModal, membersModal, closeProject, reopenProject, saveTplPopup) --}}
@php
    use App\Enums\TaskStatus;
    use App\Support\WorkPeople;
    $req = '<b class="req">*</b>';
@endphp
@if (in_array($modal, ['roles', 'members', 'close', 'reopen', 'template', 'forward', 'finish'], true))
    <div class="overlay" id="overlay" wire:key="ov-pp-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
    @if ($modal === 'roles')
        <div class="modal xl" role="dialog" aria-modal="true" aria-labelledby="pp-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="user-cog" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">People &amp; roles · {{ $p->name }}</h3>
                <div class="small muted">People you add as Project Manager or PIC are asked to confirm.</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="np-body">@include('livewire.partials.roles-picker', ['people' => WorkPeople::everyone(), 'roles' => $roles])
                <div class="sec-h"><x-ic name="users-round" />Team Members</div>
                @php
                    $tIds = collect(\App\Support\WorkPeople::teamIdsOf($roles['pics']))->merge($roles['members'] ?? [])->map(fn ($i) => (string) $i)->unique();
                    $skip = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers']))->map(fn ($i) => (string) $i);
                    $tTeam = \App\Support\WorkPeople::everyone()->filter(fn ($u) => $tIds->contains((string) $u->id) && ! $skip->contains((string) $u->id))->values();
                    $tPics = \App\Support\WorkPeople::everyone()->filter(fn ($u) => in_array((string) $u->id, array_map('strval', $roles['pics']), true))->pluck('name')->implode(', ');
                @endphp
                @if ($tTeam->isEmpty())<div class="ov-empty">The PICs have no team members to pick. Choose a PIC above to see their team.</div>
                @else @include('livewire.partials.team-picker', ['team' => $tTeam, 'picNames' => $tPics, 'model' => 'roles.members']) @endif</div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="button" class="btn" wire:click="saveRoles" wire:loading.attr="disabled"><x-ic name="check" />Save</button></div>
        </div>
    @elseif ($modal === 'members')
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pp-title" wire:submit="saveMembers" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="users" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">Project members</h3><div class="small muted">{{ $p->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="note full"><x-ic name="info" /><span>@if (! empty($f['fromRoles']))Step 2 of 2 · Choose who from the new PIC's team works on this project (optional), then Save.@else Add people who will work on this project. People who already have a task here stay in the list.@endif</span></div>
                @include('livewire.partials.people-pick', ['field' => 'members', 'label' => 'Members', 'options' => $this->memberOptions(), 'value' => $f['members'] ?? [], 'add' => 'Add a person…', 'empty' => 'Nobody yet'])
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save</button></div>
        </form>
    @elseif ($modal === 'close')
        @php $all = $p->tasks; $open = $all->filter(fn ($t) => $t->status !== TaskStatus::Done); @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pp-title" wire:submit="closeProject" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="circle-check" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">Close the project</h3><div class="small muted">{{ $p->name }}@if ($p->live_on) · live since {{ $p->live_on->format('d/m/y') }}@endif</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="note full"><x-ic name="info" /><span>Final review: {{ $all->count() - $open->count() }} of {{ $all->count() }} tasks done.</span></div>
                <div class="note full"><x-ic name="info" /><span>{{ $open->isNotEmpty() ? $open->count().' '.($open->count() === 1 ? 'task is' : 'tasks are').' not finished yet: '.$open->pluck('name')->implode(', ').'. Finish or reassign them first.' : 'All tasks are finished.' }}</span></div>
                <div><label for="pp-stg">Staging link</label><input class="input" id="pp-stg" maxlength="1000" placeholder="https://staging…" wire:model="f.stg"></div>
                <div><label for="pp-lv">Live link (recommended)</label><input class="input" id="pp-lv" maxlength="1000" placeholder="https://…" wire:model="f.lv"></div>
                <div class="full"><label for="pp-note">Closing note (optional)</label><textarea class="input" id="pp-note" rows="3" maxlength="1000" placeholder="e.g. Client signed off on 20 Jan" wire:model="f.note"></textarea></div>
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn ok" wire:loading.attr="disabled"><x-ic name="check" />Close project</button></div>
        </form>
    @elseif ($modal === 'finish')
        @php $ready = \App\Support\ProjectStages::ready($p); @endphp
        @if ($ready)
        @php $sn = \App\Models\Project::BAR[$ready['i']]; $nx = \App\Models\Project::BAR[min(5, $ready['i'] + 1)]; @endphp
        <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pp-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="circle-check" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">Finish {{ $sn }} now?</h3><div class="small muted">{{ $p->name }} · {{ $ready['days'] }} {{ $ready['days'] === 1 ? 'day' : 'days' }} before the due date ({{ $ready['due']->format('d/m/y') }})</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="full"><span class="k">Every task in these milestones is done. They count as completed today:</span>
                    <ul class="small" style="margin:6px 0 0;padding-left:18px">@foreach ($ready['ms'] as $m)<li>{{ $m->name }} · due {{ $m->due_date->format('d/m/y') }}</li>@endforeach</ul></div>
                <div class="note full"><x-ic name="info" /><span>The project moves on to {{ $nx }} and the team is told. The later dates stay as they are; you can then choose to bring them forward.</span></div>
            </div>
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="button" class="btn ok" wire:click="finishEarly" wire:loading.attr="disabled"><x-ic name="circle-check" />Finish {{ $sn }} now</button></div>
        </div>
        @endif
    @elseif ($modal === 'forward')
        @php $early = \App\Support\ProjectStages::early($p); @endphp
        @if ($early)
        <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pp-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="fast-forward" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">Bring forward by {{ $early['days'] }} {{ $early['days'] === 1 ? 'day' : 'days' }}?</h3><div class="small muted">{{ $p->name }} · {{ \App\Models\Project::BAR[$early['i']] }} finished early</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="note warn full"><x-ic name="triangle-alert" /><span>The team planned their work around the current dates. If the dates suddenly move earlier, they may not have enough time. Everyone whose task moves is told the new date.</span></div>
                <div class="full"><span class="k">These milestones move {{ $early['days'] }} {{ $early['days'] === 1 ? 'day' : 'days' }} earlier (never before today), with their unfinished tasks:</span>
                    <ul class="small" style="margin:6px 0 0;padding-left:18px">@foreach ($early['later'] as $m)<li>{{ $m->name }} · due {{ $m->due_date->format('d/m/y') }} → <b>{{ max($m->due_date->subDays($early['days']), today())->format('d/m/y') }}</b></li>@endforeach</ul></div>
            </div>
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="button" class="btn" wire:click="bringForward" wire:loading.attr="disabled"><x-ic name="fast-forward" />Bring forward</button></div>
        </div>
        @endif
    @elseif ($modal === 'reopen')
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pp-title" wire:submit="reopen" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="rotate-ccw" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">Reopen the project</h3><div class="small muted">{{ $p->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid"><div class="full"><label for="pp-reason">Reason {!! $req !!}</label><textarea class="input" id="pp-reason" rows="3" maxlength="1000" wire:model="f.reason" autofocus></textarea></div></div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Reopen project</button></div>
        </form>
    @elseif ($modal === 'template')
        @php $data = $this->templateData(); $nt = collect($data)->sum(fn ($m) => count($m['tasks'])); @endphp
        <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="pp-title" wire:submit="saveTemplate" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="copy-plus" /></span><div style="flex:1;min-width:0"><h3 id="pp-title" style="padding-top:0">Save as a template</h3><div class="small muted">{{ $p->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
                <div class="note full"><x-ic name="info" /><span>This saves {{ count($data) }} {{ count($data) === 1 ? 'milestone' : 'milestones' }} and {{ $nt }} {{ $nt === 1 ? 'task' : 'tasks' }}. People are not saved, and dates become positions inside the project dates.</span></div>
                <div class="full"><label for="pp-tn">Template name {!! $req !!}</label><input class="input" id="pp-tn" maxlength="100" placeholder="e.g. Online shop build" wire:model="f.name" autofocus></div>
                <div class="full"><label for="pp-td">What is it for? {!! $req !!}</label><textarea class="input" id="pp-td" rows="3" maxlength="1000" wire:model="f.desc"></textarea></div>
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save template</button></div>
        </form>
    @endif
    </div>
@endif
