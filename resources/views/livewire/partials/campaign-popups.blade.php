{{-- Campaign page popups (mock goNext testing, scheduleGoLive, rollHold, editRoll, reqHistory, shareReqLink, quickAdd, addFeature, addBrands,
     editBrandDates, renameCampFeature, cg*Popup, rolesModal) --}}
@php
    use App\Models\Rollout;
    use App\Models\RolloutRequirement;
    use App\Support\WorkPeople;
    $req = '<b class="req">*</b>';
    $r = $this->roll;
    $kinds = ['testing', 'schedule', 'hold-roll', 'edit-roll', 'req', 'history', 'share', 'quick', 'feature', 'brands', 'dates', 'rename', 'ftasks', 'bulk-status', 'bulk-shift', 'bulk-assign', 'bulk-hold', 'roles', 'copyto', 'close-camp'];
@endphp
@if (in_array($modal, $kinds, true))
    <div class="overlay" id="overlay" wire:key="ov-cp-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()" style="z-index:90">
    @if ($modal === 'roles')
        <div class="modal xl" role="dialog" aria-modal="true" aria-labelledby="cp-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="user-cog" /></span><div style="flex:1;min-width:0"><h3 id="cp-title" style="padding-top:0">People &amp; roles · {{ $c->name }}</h3></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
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
    @elseif ($modal === 'ftasks' && ($fe = $c->features->firstWhere('id', (int) ($f['fid'] ?? 0))))
        @php $rid = (int) ($f['bid'] ?? 0); $rr = $rid ? $c->rollouts->firstWhere('id', $rid) : null; $ts = $rr ? $fe->tasks->filter(fn ($x) => $x->rollout_id === null || $x->rollout_id === $rid)->values() : $fe->tasks; $mgT = $this->canManage() && $c->isLive(); $ownT = ! $mgT && $c->isLive() && $this->ownFeatureTasksOnly(); $addT = $mgT || $ownT; $one = $f['mode'] ?? ''; if ($one === 'edit') { $ts = $ts->where('id', (int) ($f['eid'] ?? 0))->values(); } $opts = $mgT ? $this->featureTaskOptions() : collect(); @endphp
        <{{ $addT ? 'form' : 'div' }} class="modal wide ftk {{ $one ? 'one' : '' }}" role="dialog" aria-modal="true" aria-labelledby="cp-title" @if ($addT) wire:submit="addFeatureTask" novalidate @endif>
            <div class="modal-h"><span class="modal-ico"><x-ic name="list-checks" /></span><div style="flex:1;min-width:0"><h3 id="cp-title" style="padding-top:0">{{ $one === 'add' ? 'Add Task' : ($one === 'edit' ? 'Edit Task' : 'Tasks') }} · {{ $fe->name }}@if ($rr) · {{ $rr->brand?->label() }}@endif</h3><div class="small muted">@if ($one){{ $c->name }}@else{{ $ts->whereNotNull('done_at')->count() }} of {{ $ts->count() }} done · {{ $c->name }}@endif</div></div>@unless ($one)<x-ib icon="x" tip="Close" wire:click="closeModal" />@endunless</div>
            @if ($one !== 'add')<div class="ftk-list">@if ($ts->isNotEmpty())<div class="ftk-hd"><span>Task</span><span>Assigned to</span><span>Status</span><span>Due</span><span></span></div>@endif @forelse ($ts as $t)
                @php
                    $st = $t->st(); $late = ! $t->isDone() && $t->due_date && $t->due_date->isPast() && ! $t->due_date->isToday();
                    $go = \App\Support\FeatureTaskFlow::canStart($t, $me); $sub = \App\Support\FeatureTaskFlow::canSubmit($t, $me); $rev = \App\Support\FeatureTaskFlow::canReview($t, $me, $mgT); $reo = \App\Support\FeatureTaskFlow::canReopen($t, $me, $mgT);
                    $ask = \App\Support\FeatureTaskFlow::canAskExtension($t, $me); $dex = \App\Support\FeatureTaskFlow::canDecideExtension($t, $me, $mgT); $flg = \App\Support\FeatureTaskFlow::canFlag($t, $me, $mgT); $clr = \App\Support\FeatureTaskFlow::canClearFlag($t, $me, $mgT);
                @endphp
                <div class="ftk-r tn-{{ $st->chip() }} {{ $t->isDone() ? 'done' : '' }}" wire:key="ft-{{ $t->id }}">
                    
                    <div class="ftk-n"><div class="ftk-l"><b>{{ $t->name }}</b><span class="ftk-tag">{{ $t->rollout_id ? ($t->rollout?->brand?->label() ?? 'One brand') : 'All brands' }}</span></div>@if ($t->progress > 0 && ! $t->isDone())<span class="ftk-d">{{ (int) $t->progress }}% done</span>@endif @if ($t->isFlagged())<span class="ftk-d" style="color:var(--red)" data-tip="{{ $t->blocked_note }}">🚩 {{ $t->blocked_category }}</span>@endif @if ($t->hasExtension())<span class="ftk-d" style="color:var(--violet)" data-tip="{{ $t->ext_reason }}: {{ $t->ext_details }}">Asks for +{{ $t->ext_days }} {{ $t->ext_days === 1 ? 'day' : 'days' }} → {{ $t->ext_due->format('j M') }}</span>@endif@if ($t->description)<span class="ftk-d">{{ $t->description }}</span>@endif @if ($st === \App\Enums\TaskStatus::Rework && $t->return_note)<span class="ftk-d" data-tip="{{ $t->return_note }}">Returned: {{ $t->return_note }}</span>@endif
                        @if ($t->ref_link)<span class="xs ftk-mat"><b>Material:</b> {!! \App\Support\Material::html($t->ref_link) !!}</span>@endif
                        @if ($st === \App\Enums\TaskStatus::InReview && $t->submit_note)<span class="ftk-d" data-tip="{{ $t->submit_note }}">Delivered: {{ $t->submit_note }}</span>@foreach ((array) $t->submit_links as $lk)<a class="link xs" href="{{ $lk }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://#i', '', $lk), 48) }}</a>@endforeach @endif</div>
                    @if ($mgT && ! $t->isDone())<x-pick class="ftk-who" :id="'ftw-'.$t->id" :options="$opts" :model="'ftw.'.$t->id" :live="true" placeholder="Not assigned" />@else<span class="ftk-wn">@if ($t->assignee)<span class="av sm" style="{{ $t->assignee->avatarStyle() }}">{{ $t->assignee->initials() }}</span><span class="ftk-wt">{{ $t->assignee->name }}</span>@else<span class="muted xs">Not assigned</span>@endif</span>@endif
                    <span class="chip sm {{ $st->chip() }}">{{ $st->value }}</span>
                    <span class="chip ftk-due {{ $late ? 'c-red' : 'c-gray' }}">{{ $t->due_date ? $t->due_date->format('j M Y') : 'No due date' }}</span>
                    <span class="ftk-ac">
                    @if ($go)<x-ib icon="play" :tip="$st === \App\Enums\TaskStatus::Rework ? 'Start the rework' : 'Start'" tone="pri" wire:click="startFeatureTask({{ $t->id }})" />@endif
                    @if ($sub)<x-ib icon="send" tip="Submit the work for review" tone="ok" wire:click="askFeatureReason({{ $t->id }}, 'submit')" />@endif
                    @if ($rev)<x-ib icon="circle-check" tip="Accept the work" tone="ok" wire:click="acceptFeatureTask({{ $t->id }})" /><x-ib icon="undo-2" tip="Return the work" wire:click="askFeatureReason({{ $t->id }}, 'return')" />@endif
                    @if ($ask)<x-ib icon="calendar-plus" tip="Request extension" wire:click="askFeatureReason({{ $t->id }}, 'ext')" />@endif
                    @if ($dex)<x-ib icon="calendar-check" tip="Approve the extra time" tone="ok" wire:click="decideFeatureExtension({{ $t->id }}, true)" /><x-ib icon="calendar-x" tip="Reject the extra time" wire:click="decideFeatureExtension({{ $t->id }}, false)" />@endif
                    @if ($flg)<x-ib icon="flag" tip="Flag" wire:click="askFeatureReason({{ $t->id }}, 'flag')" />@endif @if ($clr)<x-ib icon="flag-off" tip="Problem solved" tone="ok" wire:click="clearFeatureFlag({{ $t->id }})" />@endif
                    @if ($reo)<x-ib icon="rotate-ccw" tip="Reopen the task" wire:click="askFeatureReason({{ $t->id }}, 'reopen')" />@endif
                    @if (\App\Support\FeatureTaskFlow::canComment($t, $me, $this->canManage()))@php $ncm = $t->updates->where('kind', 'comment')->count(); @endphp<span class="ftk-cb"><x-ib icon="message-square" :tip="$ncm ? 'Comments ('.$ncm.')' : 'Comments'" wire:click="askFeatureReason({{ $t->id }}, 'comments')" />@if ($ncm)<i>{{ $ncm }}</i>@endif</span>@endif
                    @if ($mgT && ! $t->isDone() && $one !== 'edit')<x-ib icon="pencil" tip="Edit task" wire:click="editFeatureTask({{ $t->id }})" />@endif
                    @if ($mgT && $one !== 'edit')<x-ib icon="trash-2" tip="Remove" wire:click="deleteFeatureTask({{ $t->id }})" />@endif
                    </span>
                </div>
                @if (($f['rid'] ?? 0) === $t->id)
                    @php $rm = $f['rmode'] ?? ''; @endphp
                    <div class="ftk-rs" wire:key="ftr-{{ $t->id }}">
                        @if ($rm === 'comments')
                            @php $cms = $t->updates->where('kind', 'comment')->sortBy('id'); @endphp
                            <div class="tv-cp ftk-cp">
                                @forelse ($cms as $cm)<div class="tv-cmi" wire:key="cm-{{ $cm->id }}"><span class="av sm" style="{{ $cm->user?->avatarStyle() }}">{{ $cm->user?->initials() }}</span><div><div class="xs"><b>{{ $cm->user?->name ?? '—' }}</b> <span class="muted">· {{ $cm->created_at->format('j M, H:i') }}</span></div><div class="small">{!! nl2br(e($cm->note)) !!}</div></div></div>
                                @empty<div class="small muted tv-none">No comments yet.</div>@endforelse
                                <div class="tv-cmp"><textarea rows="1" maxlength="1000" id="ft-cm" aria-label="Add a comment" placeholder="Write a comment…" wire:model="f.reason" x-data x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'" x-init="$watch('$wire.f.reason', v => { if (!v) $el.style.height = '' })"></textarea><button type="button" class="btn sm" wire:click="postFeatureComment"><x-ic name="send" />Post</button></div>
                                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                                <div class="ftk-rb"><button type="button" class="btn sm sec" wire:click="cancelFeatureReason">Close</button></div>
                            </div>
                        @elseif ($rm === 'ext')
                            <div class="ftk-x"><div><label for="ft-xd">Extra days {!! $req !!}</label><input class="input" id="ft-xd" type="number" min="1" max="30" placeholder="1 to 30" wire:model="f.days"></div>
                                <div><label for="ft-xr">Reason {!! $req !!}</label><select class="input" id="ft-xr" wire:model="f.extreason">@foreach (config('pms.ext_reasons') as $r)<option>{{ $r }}</option>@endforeach</select></div></div>
                            <label for="ft-xt" style="margin-top:8px">Details {!! $req !!}</label><textarea class="input" id="ft-xt" rows="2" maxlength="1000" placeholder="Please explain the reason for the delay and what you need." wire:model="f.details"></textarea>
                        @else
                        @if ($rm === 'flag')<label for="ft-c">Cause {!! $req !!}</label><select class="input" id="ft-c" wire:model="f.cat" style="margin-bottom:8px"><option value="">Choose a cause</option>@foreach (config('pms.flag_causes') as $r)<option>{{ $r }}</option>@endforeach</select>@endif<label for="ft-r">{{ ['reopen' => 'Why reopen it?', 'submit' => 'What was delivered?', 'flag' => 'What happened?'][$rm] ?? 'What needs fixing?' }} {!! $req !!}</label>
                        <textarea class="input" id="ft-r" rows="2" maxlength="1000" placeholder="{{ $rm === 'submit' ? 'e.g. Artwork finished, files in the shared folder' : 'Tell '.($t->assignee?->name ?? 'them').' why (5 to 1000 characters)' }}" wire:model="f.reason"></textarea>
                        @if ($rm === 'submit')<label for="ft-l" style="margin-top:8px">Links (optional)</label><textarea class="input" id="ft-l" rows="2" placeholder="One link per line, e.g. https://www.figma.com/file/..." wire:model="f.links"></textarea>@endif
                        @endif
                        @if ($rm !== 'comments')<div class="ftk-rb"><button type="button" class="btn sm sec" wire:click="cancelFeatureReason">Cancel</button><button type="button" class="btn sm" wire:click="confirmFeatureReason">{{ ['reopen' => 'Reopen', 'submit' => 'Submit for review', 'flag' => 'Flag it', 'ext' => 'Send request'][$rm] ?? 'Return' }}</button></div>@endif</div>
                @endif
            @empty<p class="small muted">No tasks yet for this feature.</p>@endforelse</div>@endif
            @if ($addT)
                <div class="fgrid ftk-add">
                    @if (! empty($f['eid']) && ! $one)<div class="note full"><x-ic name="pencil" /><span>Editing this task. Change what you need and press Save. <button type="button" class="link" wire:click="cancelFeatureTaskEdit">Cancel edit</button></span></div>@endif
                    <div class="full"><label for="ft-n">Task name {!! $req !!}</label><input class="input" id="ft-n" maxlength="200" placeholder="e.g. Design the wheel artwork" wire:model="f.name"></div>
                    <div class="full"><label for="ft-d">Description {!! $req !!}</label><textarea class="input grow" id="ft-d" rows="4" maxlength="1000" placeholder="What has to be done" wire:model="f.desc"></textarea></div>
                    @if ($mgT)<div><label for="ft-w">Assign to {!! $req !!}</label><x-pick id="ft-w" :options="$opts" model="f.who" placeholder="Choose a person" /></div>@else<div class="full"><div class="note self"><x-ic name="info" /><span>This task is assigned to you. The PM or PIC reviews it when you finish.</span></div></div>@endif
                    <div><label for="ft-due">Due date {!! $req !!}</label><input class="input" id="ft-due" type="date" wire:model="f.d"></div>
                    <div class="full"><label for="ft-lk">Material (Optional)</label><textarea class="input grow" id="ft-lk" rows="3" maxlength="1000" placeholder="API or staging link, Figma, files, notes (one per line)" wire:model="f.link"></textarea></div>
                    @if ($mgT && $rr && empty($f['eid']))<div class="full"><label for="ft-sc">For</label><select class="input" id="ft-sc" wire:model="f.scope"><option value="brand">{{ $rr->brand?->label() }} only</option><option value="all">All brands of this feature (one shared task)</option></select></div>@endif
                </div>
            @endif
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f">@if ($one === 'edit' && $mgT && ! empty($f['eid']))<button type="button" class="btn danger-o" style="margin-right:auto" wire:click="deleteFeatureTask({{ (int) $f['eid'] }})" wire:confirm="Remove this task?"><x-ic name="trash-2" />Delete</button>@endif<button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Close</button>@if ($addT)<button type="submit" class="btn" wire:loading.attr="disabled">@if (! empty($f['eid']))<x-ic name="check" />Save @else<x-ic name="plus" />Add @endif</button>@endif</div>
        </{{ $addT ? 'form' : 'div' }}>
    @elseif ($modal === 'history' && $r)
        @php $V = $r->requirements->values(); @endphp
        <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="cp-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="history" /></span><div style="flex:1;min-width:0"><h3 id="cp-title" style="padding-top:0">Change history</h3><div class="small muted">{{ $r->title }} · {{ $r->brand?->label() }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <p class="small muted">Every saved version, newest first, with who changed it and when. Old text is struck through; new text is highlighted. Versions can't be edited or deleted.</p>
            <div class="vers">@forelse ($V->reverse() as $i => $v)
                @php
                    $prev = $i ? $V[$i - 1]->fields : [];
                    $ch = collect(RolloutRequirement::FIELDS)->filter(fn ($l, $k) => $i ? ($prev[$k] ?? '') !== ($v->fields[$k] ?? '') : ! empty($v->fields[$k]))->map(fn ($l, $k) => [$l, $prev[$k] ?? '', $v->fields[$k] ?? '']);
                @endphp
                <div class="ver"><div class="ver-h"><span class="chip c-blue">v{{ $i + 1 }}</span><b class="small">{{ $v->user?->name ?? '—' }}</b><span class="xs muted">{{ $fmtDT($v->created_at) }}@if (! $i){{ $v->copied_from_rollout_id ? ' · copied from '.(Rollout::find($v->copied_from_rollout_id)?->brand?->label() ?? '') : ' · first version' }}@endif</span></div>
                    @forelse ($ch as [$l, $was, $now])<div class="diff"><div class="diff-f">{{ $l }}</div>@if ($was !== '')<del>{{ $was }}</del>@endif<ins>@if ($now !== ''){{ $now }}@else<i>(cleared)</i>@endif</ins></div>@empty<p class="xs muted">No changes.</p>@endforelse</div>
            @empty<p class="small muted">No versions yet.</p>@endforelse</div>
            <div class="modal-f"><button type="button" class="btn" wire:click="closeModal"><x-ic name="check" />Close</button></div>
        </div>
    @elseif ($modal === 'share' && $r)
        @php $cl = $r->brand?->client; $pics = $cl ? $cl->contacts()->with('user')->get()->filter(fn ($p) => $p->user && $p->user->is_active) : collect(); @endphp
        <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="cp-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="link" /></span><h3 id="cp-title">Share the requirements form</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <p class="small">Send this link to <b>{{ $cl?->name }}</b>. Their people sign in with their username and password, then see the form for <b>{{ $r->title }} · {{ $r->brand?->label() }}</b> only.</p>
            <div class="copyrow"><input class="input mono" id="rl-url" readonly value="{{ route('requirements', $r) }}" onclick="this.select()"><button type="button" class="btn" x-on:click="navigator.clipboard.writeText(document.getElementById('rl-url').value).then(() => toast('Link copied', 'copy'))"><x-ic name="copy" />Copy</button></div>
            <div class="xs muted">Who can open it: {{ $pics->isNotEmpty() ? $pics->map(fn ($p) => $p->user->name.($p->user->locked_at ? ' (locked)' : ''))->implode(', ') : 'nobody yet. Add a PIC on the Clients page.' }}</div>
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Close</button></div>
        </div>
    @else
        @php
            [$title, $sub, $icon, $submit, $ok, $okIcon] = match ($modal) {
                'testing' => ['Send to client for testing', $r?->title.' · '.$r?->brand?->label(), 'flask-conical', 'saveTesting', 'Send', 'flask-conical'],
                'schedule' => ['Schedule go-live', $r?->title.' · '.$r?->brand?->label(), 'calendar-clock', 'saveSchedule', 'Schedule', 'calendar-clock'],
                'hold-roll' => ['Put on hold', $r?->title.' · '.$r?->brand?->label(), 'pause', 'saveHold', 'Put on hold', 'pause'],
                'edit-roll' => [($f['start'] ?? false) ? 'Add member · '.$r?->title : 'Edit · '.$r?->title.' · '.$r?->brand?->label(), ($f['start'] ?? false) ? $r?->brand?->label() : '', ($f['start'] ?? false) ? 'user-plus' : 'square-pen', 'saveEditRoll', ($f['start'] ?? false) ? 'Save and start work' : 'Save', ($f['start'] ?? false) ? 'play' : 'check'],
                'req' => ['Requirements', $r?->title.' · '.$r?->brand?->label(), 'file-pen-line', 'saveReq', 'Save', 'save'],
                'quick' => ['Add '.($c->features->firstWhere('id', (int) ($f['fid'] ?? 0))?->name).' for '.(\App\Models\Brand::find((int) ($f['bid'] ?? 0))?->label()), '', 'copy-plus', 'saveQuickAdd', 'Add', 'plus'],
                'copyto' => ['Copy to other brands', $r?->title.' · '.$r?->brand?->label(), 'copy-plus', 'saveCopyTo', 'Copy', 'copy-plus'],
                'close-camp' => ['Close campaign', $c->name, 'circle-check', 'saveCloseCampaign', 'Close campaign', 'check'],
                'feature' => ['Add feature', $c->name, 'layers', 'saveFeature', 'Add feature', 'check'],
                'brands' => ['Add brand to campaign', $c->name, 'store', 'saveBrands', 'Add', 'check'],
                'dates' => ['Deadline · '.(\App\Models\Brand::find((int) ($f['bid'] ?? 0))?->label()), $c->name, 'calendar', 'saveBrandDates', 'Save', 'check'],
                'rename' => ['Rename feature', $c->name, 'pencil', 'saveRenameFeature', 'Save', 'check'],
                'bulk-status' => ['Set status · '.count($sel).' brand tasks', '', 'list-checks', 'saveBulk', 'Set status', 'check'],
                'bulk-shift' => ['Move go-live', count($sel).' brand tasks', 'calendar-range', 'saveBulk', 'Move', 'check'],
                'bulk-assign' => ['Assign '.count($sel).' brand tasks', '', 'user-plus', 'saveBulk', 'Assign', 'check'],
                'bulk-hold' => ['Put on hold', count($sel).' brand tasks', 'pause', 'saveBulk', 'Put on hold', 'pause'],
            };
        @endphp
        <form class="modal wide cpf" role="dialog" aria-modal="true" aria-labelledby="cp-title" wire:submit="{{ $submit }}" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic :name="$icon" /></span><div style="flex:1;min-width:0"><h3 id="cp-title" style="padding-top:0">{{ $title }}</h3>@if ($sub)<div class="small muted">{{ $sub }}</div>@endif</div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
            <div class="fgrid">
            @switch($modal)
                @case('testing')
                    <div class="note full"><x-ic name="info" /><span>Add the test site link so the client can try it.</span></div>
                    <div class="full"><label for="cp-url">Test site link {!! $req !!}</label><input class="input" id="cp-url" maxlength="500" placeholder="https://staging…" wire:model="f.url" autofocus></div>
                    @break
                @case('schedule')
                    <div class="note full"><x-ic name="info" /><span>It goes live at this time. Everyone on the task and the client are told.@unless ($r?->client_ok_at) The client hasn't approved it in the app yet. Go ahead only if they agreed another way.@endunless</span></div>
                    <div><label for="cp-d">Date {!! $req !!}</label><input class="input" id="cp-d" type="date" wire:model="f.d"></div>
                    <div><label for="cp-t">Time {!! $req !!}</label><input class="input" id="cp-t" type="time" wire:model="f.t"></div>
                    @break
                @case('close-camp')
                    <div class="note full"><x-ic name="info" /><span>@if (($f['left'] ?? 0) > 0){{ $f['left'] }} brand {{ $f['left'] == 1 ? 'task is' : 'tasks are' }} not Live yet. They stay as they are; you can reopen the campaign later.@else Every brand task is Live.@endif</span></div>
                    <div class="full"><label for="cc-note">Note</label><textarea class="input" id="cc-note" rows="2" maxlength="2000" placeholder="Optional" wire:model="f.note"></textarea></div>
                    @break
                @case('copyto')
                    @php $cts = $r ? $this->copyTargets($r) : collect(); @endphp
                    <div class="note full"><x-ic name="info" /><span>Copies the description and the requirements. Each brand keeps its own name, date and links. Only brands that have not started are listed. Save this brand task first.</span></div>
                    <div class="full"><label>Copy to</label>
                        @foreach ($cts as $t)<label class="chk" style="display:flex;gap:8px;align-items:center;font-weight:400;padding:3px 0"><input type="checkbox" value="{{ $t->id }}" wire:model="f.to"> {{ $t->brand?->label() }}@if ($t->requirements->isNotEmpty())<span class="xs muted"> · has requirements, kept</span>@endif</label>@endforeach</div>
                    @if ($this->access->canAssign($c))<div class="full"><label class="chk" style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" x-on:change="$wire.set('f.people', $event.target.checked ? '1' : '0')" @checked(($f['people'] ?? '1') === '1')> Also copy the person in charge and team</label></div>@endif
                    @break
                @case('req')
                    <div class="note full"><x-ic name="info" /><span>Change anything that is different and save. Each save is kept as a new version with your name and the time, and the team is told.</span></div>
                    @foreach (\App\Models\RolloutRequirement::FIELDS as $k => $l)
                        <div class="{{ in_array($k, ['objective', 'mechanics', 'assets', 'notes'], true) ? 'full' : '' }}"><label for="rq-{{ $k }}">{{ $l }}</label>
                            <textarea class="input" id="rq-{{ $k }}" rows="2" maxlength="5000" wire:model="f.{{ $k }}" placeholder="{{ \App\Models\RolloutRequirement::EXAMPLES[$k] ?? '' }}"></textarea></div>
                    @endforeach
                    @break
                @case('hold-roll')
                    <div class="full"><label for="cp-n">Why is it on hold? {!! $req !!}</label><textarea class="input" id="cp-n" rows="3" maxlength="2000" placeholder="e.g. Waiting for the client to confirm the game provider" wire:model="f.note" autofocus></textarea></div>
                    @break
                @case('edit-roll')
                    @if ($f['start'] ?? false)<div class="note full"><x-ic name="info" /><span>Pick who works on it. Saving starts the work.</span></div>@endif
                    {{-- PIC first; "Who works on it" lists that PIC's department (user 2026-11-25) --}}
                    @if ($a->canAssign($c))
                        @php $pics = $this->rollPicOptions(); @endphp
                        <div class="full"><label for="cp-pic">PIC {!! $req !!}</label>
                            <x-pick id="cp-pic" :options="$pics" model="f.pic" :live="true" />
                            <div class="xs muted" style="margin-top:4px">One of this campaign's PICs.</div></div>
                    @elseif ($r?->pic)
                        <div class="note full"><x-ic name="info" /><span>PIC: {{ $r->pic->name }}</span></div>
                    @endif
                    <div class="full"><label for="cp-title-in">Name the brand uses {!! $req !!}</label><input class="input" id="cp-title-in" maxlength="150" wire:model="f.title"></div>
                    <div><label for="cp-d">Go-live date</label><input class="input" id="cp-d" type="date" wire:model="f.d"></div>
                    <div><label for="cp-t">Go-live time</label><input class="input" id="cp-t" type="time" wire:model="f.t"></div>
                    <div><label for="cp-stg">Test site link</label><input class="input" id="cp-stg" maxlength="500" placeholder="https://staging…" wire:model="f.staging"></div>
                    <div><label for="cp-prod">Live site link</label><input class="input" id="cp-prod" maxlength="500" placeholder="https://…" wire:model="f.prod"></div>
                    @if ($a->canAssign($c))
                        @if (($f['pic'] ?? '') === '')
                            <div class="full"><label>Assign to @if ($f['start'] ?? false){!! $req !!}@endif</label><div class="note"><x-ic name="info" /><span>Pick the PIC first. This lists the people of the PIC's department.</span></div></div>
                        @else
                            <div class="full" wire:key="cp-who-{{ $f['pic'] }}">
                                @include('livewire.partials.people-pick', ['field' => 'who', 'label' => 'Assign to', 'req' => (bool) ($f['start'] ?? false),
                                    'options' => $this->rollWhoOptions(), 'value' => $f['who'] ?? [], 'add' => 'Add a person…', 'empty' => 'Not assigned yet', 'help' => "People of the PIC's department."])
                            </div>
                        @endif
                    @else
                        <div class="note full"><x-ic name="info" /><span>Assigned to: {{ $r?->people->pluck('name')->implode(', ') ?: 'nobody yet' }}. Only the Project Manager, PIC or designer can assign people.</span></div>
                    @endif
                    <div class="full"><label for="cp-desc">Description {!! $req !!}</label><textarea class="input" id="cp-desc" rows="3" maxlength="2000" placeholder="What this brand task is and what the team must do" wire:model="f.desc"></textarea></div>
                    @break
                @case('quick')
                    @php $src = ($f['src'] ?? null) ? $c->rollouts->firstWhere('id', (int) $f['src']) : null; @endphp
                    <div class="note full"><x-ic name="info" /><span>{{ $src ? 'Copied from '.$src->brand?->label().'. Usually only the frontend masking changes.' : 'A new brand task.' }}</span></div>
                    <div class="full"><label for="cp-qt">Name the brand uses {!! $req !!}</label><input class="input" id="cp-qt" maxlength="150" wire:model="f.title" autofocus></div>
                    <div><label for="cp-d">Go-live date</label><input class="input" id="cp-d" type="date" wire:model="f.d"></div>
                    <div><label for="cp-t">Time</label><input class="input" id="cp-t" type="time" wire:model="f.t"></div>
                    @if ($src && $src->requirements->isNotEmpty())<div class="full"><label for="cp-copy">Requirements</label><select class="input" id="cp-copy" wire:model="f.copy"><option value="yes">Start from the same requirements</option><option value="no">Start empty</option></select></div>@endif
                    @break
                @case('feature')
                    @php $sameF = $this->sameFeature((string) ($f['name'] ?? '')); $taken = $this->featureBrands((string) ($f['name'] ?? '')); @endphp
                    <div class="full"><label for="af-n">Feature {!! $req !!}</label><input class="input" id="af-n" list="af-lib" maxlength="100" placeholder="e.g. Chest Open" autocomplete="off" wire:model.live.debounce.300ms="f.name" autofocus>
                        <datalist id="af-lib">@foreach ($this->libraryNames() as $n)<option value="{{ $n }}">@endforeach</datalist></div>
                    <div class="full"><label>Which brands get it?</label><div class="wz-chips">@foreach ($this->markets as $b)@php $on = in_array((string) $b->id, $f['ms'] ?? [], true); $has = in_array($b->id, $taken, true); @endphp<label class="check-row {{ $on && ! $has ? 'on' : '' }} {{ $has ? 'off' : '' }}" @if ($has) data-tip="Already has {{ $sameF?->name }}" @endif><input type="checkbox" value="{{ $b->id }}" wire:model.live="f.ms" @disabled($has)>{{ $b->label() }}@if ($has) <small class="muted">· already has it</small>@endif</label>@endforeach</div>
                        @if ($sameF)<div class="note" style="margin-top:8px"><x-ic name="info" /><span><b>{{ $sameF->name }}</b> is already on the grid. It goes into the same row, in the empty boxes of the brands you tick.</span></div>@endif</div>
                    @php $inLib = $this->libraryNames()->contains(fn ($n) => mb_strtolower($n) === mb_strtolower(trim((string) ($f['name'] ?? '')))); @endphp
                    @unless ($sameF)
                        <div class="full"><label for="af-desc">Details <span class="muted xs">(Optional)</span></label><textarea class="input" id="af-desc" rows="3" maxlength="1000" placeholder="What is this feature? What should the team know or prepare?" wire:model="f.desc"></textarea>
                            @if ($inLib)<div class="xs muted" style="margin-top:4px">Filled in from the Templates list. You can change it for this campaign.</div>@endif</div>
                        @if (trim((string) ($f['name'] ?? '')) !== '' && ! $inLib)
                            <div class="full"><label class="check-row {{ ! empty($f['keep']) ? 'on' : '' }}" style="display:inline-flex"><input type="checkbox" wire:model="f.keep"><span>Save it to Templates for the next campaigns</span></label></div>
                        @endif
                    @endunless
                    <div><label for="af-dd">Go-live date</label><input class="input" id="af-dd" type="date" wire:model="f.d"></div>
                    <div><label for="af-h">Time</label><input class="input" id="af-h" type="time" wire:model="f.t"></div>
                    @break
                @case('brands')
                    @include('livewire.partials.people-pick', ['field' => 'brands', 'label' => 'Brands', 'req' => true, 'options' => $this->brandOptions(), 'value' => $f['brands'] ?? [], 'add' => 'Add a brand…', 'empty' => 'No brand chosen yet'])
                    <div class="note full"><x-ic name="info" /><span>A new column appears on the grid. Click + in it to add features for that brand.</span></div>
                    @break
                @case('dates')
                    <div><label for="bd-dd">Deadline date</label><input class="input" id="bd-dd" type="date" wire:model="f.dd"></div>
                    <div><label for="bd-dt">Deadline time</label><input class="input" id="bd-dt" type="time" wire:model="f.dt"></div>
                    <div class="note full"><x-ic name="info" /><span>The deadline is when everything for this brand must be ready. Each brand task has its own go-live date.</span></div>
                    @break
                @case('rename')
                    <div class="full"><label for="rf-n">Feature name {!! $req !!}</label><input class="input" id="rf-n" maxlength="100" wire:model="f.name" autofocus><div class="xs muted" style="margin-top:4px">Brand tasks keep the name each brand uses.</div></div>
                    @break
                @case('bulk-status')
                    <div class="full"><label for="bs-s">Status {!! $req !!}</label><select class="input" id="bs-s" wire:model="f.s">@foreach (array_diff(Rollout::STAGES, ['On hold']) as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
                    <div class="note full"><x-ic name="info" /><span>Brand tasks with no go-live date are skipped when you choose Scheduled.</span></div>
                    @break
                @case('bulk-shift')
                    <div class="full"><label for="bs-n">Days (use a minus for earlier, e.g. -2) {!! $req !!}</label><input class="input" id="bs-n" type="number" wire:model="f.n"></div>
                    <div class="note full"><x-ic name="info" /><span>Moves the go-live of the selected brand tasks that are not live yet.</span></div>
                    @break
                @case('bulk-assign')
                    @include('livewire.partials.people-pick', ['field' => 'who', 'label' => 'Add these people', 'req' => true, 'options' => WorkPeople::everyone()->map(fn ($u) => WorkPeople::option($u)), 'value' => $f['who'] ?? [], 'add' => 'Add a person…', 'empty' => 'No one chosen yet', 'help' => 'They are added to each selected brand task.'])
                    @break
                @case('bulk-hold')
                    <div class="full"><label for="bh-n">Why are they on hold? {!! $req !!}</label><textarea class="input" id="bh-n" rows="3" maxlength="2000" placeholder="e.g. Waiting for the client to confirm" wire:model="f.note" autofocus></textarea></div>
                    @break
            @endswitch
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic :name="$okIcon" />{{ $ok }}</button></div>
        </form>
    @endif
    </div>
@endif
