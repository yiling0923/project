{{--
    Every task popup (mock openForm / confirmBox / taskViewPopup), centred on the screen.
    Footer rule (owner, Phase 0): plain white "Close" on the left (no icon), solid blue primary button on the right.
--}}
@php
    use App\Enums\TaskStatus;
    $t = $this->task;
    $M = $modal;
    $people = fn ($list) => collect($list)->map(fn ($u) => ['v' => (string) $u->id, 'l' => $u->name]);
    // [title, sub, icon, tone, ok label, ok icon, wide]
    $cfg = match (true) {
        $M === 'view' => [$t?->name, null, 'eye', '', 'Edit task', 'pencil', true],
        $M === 'edit' => ['Edit task', $t ? $t->project->name.' · '.$t->status->value : '', 'pencil', '', 'Save changes', 'check', true],
        $M === 'update' => [$t && $t->assignee_id === $this->me->id ? "Today's update" : 'Write '.$t?->assignee->name."'s update", $t ? $t->name.' · '.$t->project->name : '', 'message-square-plus', '', 'Save update', 'message-square-plus', true],
        $M === 'submit' => ['Submit for review', $t ? $t->name.' · due '.$t->due_date->format('d/m/y') : '', 'send', '', 'Submit for review', 'send', true],
        $M === 'accept' => ['Accept the work?', null, 'circle-check', '', 'Accept', 'circle-check', false],
        $M === 'return' => ['Return the work', $t ? $t->name.' · '.$t->assignee->name : '', 'undo-2', 'bad', 'Return for rework', 'undo-2', true],
        $M === 'reopen' => ['Reopen the task', $t ? $t->name.' · '.$t->assignee->name : '', 'rotate-ccw', 'bad', 'Reopen', 'rotate-ccw', true],
        $M === 'ext' => ['Request extension', $t ? $t->name.' · now due '.$t->due_date->format('d/m/y') : '', 'calendar-plus', '', 'Send request', 'send', true],
        $M === 'extDecide' => ['Extension request', $t?->pendingExtension ? $t->name.' · asked by '.$t->pendingExtension->requester->name.' on '.$t->pendingExtension->created_at->format('d/m/y') : '', 'calendar-check', '', 'Approve', 'check', true],
        $M === 'block' => ['Flag', $t ? $t->name.' · '.$t->project->name : '', 'flag', 'bad', 'Flag it', 'flag', true],
        $M === 'unblock' => ['Problem solved?', null, 'flag-off', '', 'Problem solved', 'flag-off', false],
        $M === 'bulk-submit' => ['Submit '.count($this->selected->filter(fn ($x) => true)).' tasks for review', null, 'send', '', 'Submit for review', 'send', true],
        $M === 'bulk-due' => ['Change due date · '.($this->bulkCounts['due'] ?? 0).' '.(($this->bulkCounts['due'] ?? 0) === 1 ? 'task' : 'tasks'), null, 'calendar-clock', '', 'Change due date', 'calendar-clock', true],
        $M === 'bulk-who' => ['Reassign · '.($this->bulkCounts['who'] ?? 0).' '.(($this->bulkCounts['who'] ?? 0) === 1 ? 'task' : 'tasks'), null, 'user-round-pen', '', 'Reassign', 'user-round-pen', true],
        $M === 'bulk-accept' => ['Accept '.($this->bulkCounts['accept'] ?? 0).' tasks?', null, 'circle-check', '', 'Accept', 'circle-check', false],
        default => null,
    };
    if ($M === 'bulk-submit') { $cfg[0] = 'Submit '.$this->bulkCounts['submit'].' '.($this->bulkCounts['submit'] === 1 ? 'task' : 'tasks').' for review'; }
    $isBulk = $M && str_starts_with($M, 'bulk-');
    $submit = $isBulk ? "bulkRun('".substr($M, 5)."')" : ($M === 'view' ? "open('edit', ".($t?->id ?? 0).')' : "save('".($M === 'extDecide' ? 'approve' : 'ok')."')");
    $showOk = $M !== 'view' || ($t && $this->rules->canEdit($t));
@endphp

@if ($M && $cfg && ($t || $isBulk))
<div class="overlay" id="overlay" wire:key="ov-{{ $M }}-{{ $tid }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
    <form class="modal {{ $cfg[6] ? 'wide' : '' }}" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $M === 'view' ? 'closeModal' : $submit }}" novalidate>
        <div class="modal-h">
            <span class="modal-ico {{ $cfg[3] }}"><x-ic :name="$cfg[2]" /></span>
            @if ($cfg[1] !== null || $M === 'view')
                <div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $cfg[0] }}</h3>
                    @if ($M === 'view')<div class="small muted"><span class="idtag">{{ $t->code() }}</span> {{ $t->project->name }}</div>@else<div class="small muted">{{ $cfg[1] }}</div>@endif
                </div>
            @else
                <h3 id="m-title">{{ $cfg[0] }}</h3>
            @endif
            <x-ib icon="x" tip="Close" wire:click="closeModal" />
        </div>

        {{-- ================= bodies ================= --}}
        @switch($M)
            @case('view')
                @php
                    $d = $t->daysLeft();
                    $dueTxt = $t->status === TaskStatus::Done ? '' : ($t->isOverdue() ? (-$d).' '.($d === -1 ? 'day' : 'days').' late' : ($d === 0 ? 'today' : "in {$d} ".($d === 1 ? 'day' : 'days')));
                    $plv = $t->progressLevel();
                @endphp
                <div class="tv">
                    <div class="wc" style="margin:0"><span class="chip {{ $t->status->chip() }}">{{ $t->status->value }}</span><span class="chip {{ $t->priority->value === 'urgent' ? 'c-red' : 'c-gray' }}">{{ $t->priority->label() }} priority</span>@if ($t->isOverdue())<span class="chip c-red">Overdue</span>@endif</div>
                    <div class="tv-d"><span class="k">Description</span>@if (trim((string) $t->description) !== '')<p>{!! nl2br(e($t->description)) !!}</p>@else<p class="muted">No description added.</p>@endif</div>
                    @if ($t->ref_link)<div class="tv-d"><span class="k">Material</span><p>{!! \App\Support\Material::html($t->ref_link) !!}</p></div>@endif
                    <div class="tv-g">
                        <div><span class="k">Milestone</span><b>{{ $t->milestone?->name ?? '–' }}</b>@if ($t->milestone)<small>due {{ $t->milestone->due_date->format('d/m/y') }}</small>@endif</div>
                        <div><span class="k">Due</span><b><span class="{{ $t->isDueOrLate() ? 'due-red' : '' }}">{{ $t->due_date->format('d/m/y') }}</span></b><small>{{ $t->done_on ? 'submitted '.$t->done_on->format('d/m/y') : $dueTxt }}</small></div>
                        <div><span class="k">Assigned to</span><b>{{ $t->assignee->name }}</b><small>{{ $t->assignee->personLine() }}</small></div>
                        <div><span class="k">Reviewer</span><b>{{ $t->reviewer->name }}</b></div>
                        <div><span class="k">Created</span><b>{{ $t->created_on->format('d/m/y') }}</b></div>
                        <div><span class="k">Started</span><b>{{ $t->started_on ? $t->started_on->format('d/m/y') : 'Not started yet' }}</b></div>
                        <div><span class="k">Time used</span><b>{{ $t->timeUsed() }}</b>@if ($t->usedMinutes() > 0)<small>{{ \App\Support\WorkTime::hours($t->usedMinutes()) }} of working time</small>@endif</div>
                    </div>
                    <div class="tv-p"><div class="tv-pr"><span class="k">Progress</span><span class="big {{ $plv ? 'pct-'.$plv : '' }}">{{ $t->prog() }}%</span></div><div class="bar {{ $t->prog() >= 100 ? 'done' : $plv }}"><i style="width:{{ $t->prog() }}%"></i></div></div>
                    @if ($t->isFlagged())
                        <div class="note bad"><x-ic name="flag" /><span>Flagged on {{ $t->blocked_since?->format('d/m/y') }} by {{ $t->blocker?->name }}: {{ $t->blocked_category }}. {{ $t->blocked_note }}</span></div>
                    @endif
                    <div class="tv-l"><span class="k">Progress updates</span>
                        @if ($t->updates->count())
                            <ol>@foreach ($t->updates as $u)<li class="{{ str_starts_with((string) $u->note, 'Returned') ? 'r' : ($u->progress >= 100 ? 'g' : '') }}"><div class="t"><b>{{ $u->progress }}% done</b><span>· {{ $u->user->name }} · {{ $u->created_at->format('d/m/y H:i') }}</span></div>@if (trim((string) $u->note) !== '')<div class="d">{{ $u->note }}</div>@endif</li>@endforeach</ol>
                        @else<div class="small muted">No updates yet.</div>@endif
                    </div>
                    @php $canCm = $this->rules->canComment($t); $nCm = $t->comments->count(); $nHist = min(10, $t->logs->count()); @endphp
                    @if ($canCm || $nCm || $nHist)
                        {{-- Comments and History share one block with two tabs (owner 2026-12-16, option B) --}}
                        <div class="tv-l tv-tabs" x-data="{ tab: '{{ $canCm || $nCm ? 'c' : 'h' }}' }">
                            <div class="tv-tb" role="tablist">@if ($canCm || $nCm)<button type="button" role="tab" :class="{ on: tab === 'c' }" x-on:click="tab = 'c'">Comments ({{ $nCm }})</button>@endif @if ($nHist)<button type="button" role="tab" :class="{ on: tab === 'h' }" x-on:click="tab = 'h'">History ({{ $nHist }})</button>@endif</div>
                            @if ($canCm || $nCm)
                            <div x-show="tab === 'c'" class="tv-cp">
                                @forelse ($t->comments as $cm)<div class="tv-cmi" wire:key="tcm-{{ $cm->id }}"><span class="av sm" style="{{ $cm->user?->avatarStyle() }}">{{ $cm->user?->initials() }}</span><div><div class="xs"><b>{{ $cm->user?->name ?? '—' }}</b> <span class="muted">· {{ $cm->created_at->format('j M, H:i') }}</span></div><div class="small">{!! nl2br(e($cm->body)) !!}</div></div></div>
                                @empty<div class="small muted tv-none">No comments yet.</div>@endforelse
                                @if ($canCm)
                                    <div class="tv-cmp"><textarea rows="1" maxlength="1000" aria-label="Add a comment" placeholder="Write a comment…" wire:model="cmt" x-data x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'" x-init="$watch('$wire.cmt', v => { if (!v) $el.style.height = '' })"></textarea><button type="button" class="btn sm" wire:click="postComment"><x-ic name="send" />Post</button></div>
                                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                                @endif
                            </div>
                            @endif
                            @if ($nHist)<div x-show="tab === 'h'" @if ($canCm || $nCm) style="display:none" @endif><ol>@foreach ($t->logs->take(10) as $h)@php $ha = strtolower((string) $h->action); $hc = \Illuminate\Support\Str::contains($ha, ['rework', 'flagged', 'return']) ? 'r' : (\Illuminate\Support\Str::contains($ha, ['cleared', 'accept', 'done', 'submitted']) ? 'g' : ''); @endphp<li class="{{ $hc }}"><div class="t"><b>{{ $h->action }}</b><span>· {{ $h->user?->name }} · {{ $h->created_at->format('d/m/y H:i') }}</span></div>@if (trim((string) $h->detail) !== '')<div class="d">{{ $h->detail }}</div>@endif @if ($h->reason)<q>{{ $h->reason }}</q>@endif</li>@endforeach</ol></div>@endif
                        </div>
                    @endif
                </div>
                @break

            @case('accept')
                <div class="modal-b" id="m-body">{{ $t->name }} by {{ $t->assignee->name }} is marked Done.
                    @if ($this->rules->canReview($t))<div style="margin-top:10px"><button type="button" class="btn sec sm" wire:click="open('return', {{ $t->id }})"><x-ic name="undo-2" />Something to fix? Return it instead</button></div>@endif</div>
                @break

            @case('unblock')
                <div class="modal-b" id="m-body">The red flag on {{ $t->name }} goes away. @if ($t->blocked_since)It was flagged on {{ $t->blocked_since->format('d/m/y') }} by {{ $t->blocker?->name }}: {{ $t->blocked_category }}.@endif</div>
                @break
            @case('bulk-accept')
                <div class="modal-b" id="m-body">{{ $this->selected->filter(fn ($x) => $this->rules->canReview($x))->map(fn ($x) => $x->name.' ('.$x->assignee->name.')')->implode(', ') }} will be marked Done. You can reopen one later if something is wrong.</div>
                @break

            @case('update')
                @php $last = $t->updates->first(); @endphp
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>Last update: {{ $last ? $last->created_at->format('d/m/y H:i').' · '.$last->progress.'% · '.$last->note : 'none yet' }}. Write one update each working day.{{ $t->status === TaskStatus::NotStarted ? ' Your first update starts the task.' : '' }}</span></div>
                    <div class="full" x-data="{ p: {{ (int) ($f['pct'] ?? 0) }} }" x-on:input="if ($event.target.id === 'f-pct') p = +$event.target.value">
                        <div class="full"><label for="f-pct">Progress now: drag the line left or right</label><div class="range"><input type="range" id="f-pct" min="0" max="100" step="5" wire:model="f.pct" oninput="this.nextElementSibling.textContent=this.value+'%'"><b>{{ $f['pct'] ?? 0 }}%</b></div></div>
                        @if ($this->canSendOnUpdate($t))<label class="chk" x-show="p >= 100" x-cloak style="display:flex;gap:8px;align-items:center;font-weight:500;margin-top:8px"><input type="checkbox" wire:model="f.send"> It is finished: send it for review{{ $t->reviewer ? ' to '.$t->reviewer->name : '' }}</label>@endif
                    </div>
                    <div class="full"><label for="f-note">What was done today? <b class="req">*</b></label><textarea class="input" id="f-note" rows="3" wire:model="f.note" placeholder="e.g. Finished the booking endpoints, tests are next" autofocus></textarea></div>
                </div>
                @break

            @case('submit')
            @case('bulk-submit')
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>{{ $M === 'submit' ? "Progress is set to 100% and the task goes to review. {$t->reviewer->name} is told to review it." : 'The same note and links go on every task. Each reviewer is told.' }}</span></div>
                    <div class="full"><label for="f-note">What was delivered? <b class="req">*</b></label><textarea class="input" id="f-note" rows="3" wire:model="f.note" placeholder="e.g. All endpoints done and tested, notes in the shared folder" autofocus></textarea></div>
                    <div class="full"><label for="f-links">Links (optional)</label><textarea class="input" id="f-links" rows="3" wire:model="f.links" placeholder="One link per line, e.g. https://github.com/company/repo/pull/42"></textarea><div class="xs muted" style="margin-top:4px">A pull request, Figma file, shared folder or test page.</div></div>
                </div>
                @break

            @case('return')
                <div class="fgrid">
                    <div class="full"><label for="f-cat">Reason type <b class="req">*</b></label><select class="input" id="f-cat" wire:model="f.cat"><option value="">Select a reason</option>@foreach (config('pms.rework_reasons') as $r)<option>{{ $r }}</option>@endforeach</select></div>
                    <div class="full"><label for="f-reason">Details for the assignee <b class="req">*</b></label><textarea class="input" id="f-reason" rows="3" wire:model="f.reason" placeholder="Tell them what needs to change"></textarea></div>
                </div>
                @break

            @case('reopen')
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>The task goes back to Rework. {{ $t->assignee->name }} is told and can start again. The reason is kept in the task history.</span></div>
                    <div class="full"><label for="f-reason">Why is it reopened? <b class="req">*</b></label><textarea class="input" id="f-reason" rows="3" wire:model="f.reason" placeholder="Tell them what is still missing or wrong"></textarea></div>
                </div>
                @break

            @case('block')
                {{-- 🚩 Flag (user 2026-11-25): only Cause + What happened, the same for everyone --}}
                <div class="fgrid">
                    <div class="full"><label for="f-cat">Cause <b class="req">*</b></label><select class="input" id="f-cat" wire:model="f.cat"><option value="">Choose a cause</option>@foreach (config('pms.flag_causes') as $r)<option>{{ $r }}</option>@endforeach</select></div>
                    <div class="full"><label for="f-note">What happened <b class="req">*</b></label><textarea class="input" id="f-note" rows="3" wire:model="f.note" placeholder="e.g. The client has not sent the logo files yet"></textarea></div>
                    <div class="note full"><x-ic name="info" /><span>Nothing is locked: work and time go on. The row turns red and the task's people are told. When it is sorted out, press Problem solved.</span></div>
                </div>
                @break

            @case('ext')
                <div class="fgrid">
                    <div><label for="f-days">Extra days <b class="req">*</b></label><input class="input" id="f-days" type="number" min="1" max="30" wire:model="f.days"><div class="xs muted" style="margin-top:4px">Calendar days, 1 to 30.</div></div>
                    <div><label for="f-reason">Reason <b class="req">*</b></label><select class="input" id="f-reason" wire:model="f.reason">@foreach (config('pms.ext_reasons') as $r)<option>{{ $r }}</option>@endforeach</select></div>
                    <div class="full"><label for="f-details">Details <b class="req">*</b></label><textarea class="input" id="f-details" rows="3" wire:model="f.details" placeholder="Please explain the reason for the delay and what you need. If you are blocked, state what or who is blocking you."></textarea>
                        <div class="xs muted" style="margin-top:4px">If something is blocking your progress, describe it here, or use 🚩 Flag to alert the people on this task.</div></div>
                    <div class="note full"><x-ic name="info" /><span>Requires approval from {{ $t->reviewer->name }} (reviewer) or a Project Manager. If approved, the due date moves and the task is not counted as late.{{ $t->milestone ? ' The milestone is due '.$t->milestone->due_date->format('d/m/y').'; the new due date cannot be later than this.' : '' }}</span></div>
                </div>
                @break

            @case('extDecide')
                @php $x = $t->pendingExtension; $m = $t->milestone; @endphp
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>+{{ $x->days }} {{ $x->days === 1 ? 'day' : 'days' }}: due {{ $t->due_date->format('d/m/y') }} → {{ $x->new_due_date->format('d/m/y') }}. {{ $x->reason_type }}: {{ $x->details }}{{ $m && $x->new_due_date->gt($m->due_date) ? ' ⚠ This is after the milestone "'.$m->name.'" ('.$m->due_date->format('d/m/y').'), so it cannot be approved. Change the milestone date first, or reject.' : '' }}</span></div>
                    <div class="full"><label for="f-note">Note (needed if you reject)</label><textarea class="input" id="f-note" rows="3" wire:model="f.note"></textarea></div>
                </div>
                @break

            @case('edit')
                @php $canAssign = $this->rules->canManage($t) || $t->project->isDesigner($this->me); @endphp
                <div class="fgrid">
                    <div class="full"><label for="f-name">Task name <b class="req">*</b></label><input class="input" id="f-name" wire:model="f.name"></div>
                    <div class="full"><label for="f-d">Description</label><textarea class="input grow" id="f-d" rows="5" maxlength="2000" wire:model="f.desc" placeholder="What needs to be done?"></textarea></div>
                    <div class="full"><label for="f-lk">Material (Optional)</label><textarea class="input grow" id="f-lk" rows="3" maxlength="1000" placeholder="API or staging link, Figma, files, notes (one per line)" wire:model="f.link"></textarea></div>
                    <div class="full"><label for="f-mid">Milestone <b class="req">*</b></label><select class="input" id="f-mid" wire:model.live="f.mid">@foreach ($t->project->milestones as $m)<option value="{{ $m->id }}">{{ $m->name }} · due {{ $m->due_date->format('d/m/y') }}</option>@endforeach</select></div>
                    @php $em = $t->project->milestones->firstWhere('id', (int) ($f['mid'] ?? 0)) ?? $t->milestone; @endphp
                    <div><label for="f-due">Due date <b class="req">*</b></label><input class="input" id="f-due" type="date" @if ($em) max="{{ $em->due_date->toDateString() }}" @endif wire:model="f.due">
                        @if ($em)<div class="xs muted" style="margin-top:4px">No later than the milestone ({{ $em->due_date->format('d/m/y') }}).</div>@endif</div>
                    <div><label for="f-pri">Priority <b class="req">*</b></label><select class="input" id="f-pri" wire:model="f.pri">@foreach (\App\Enums\Priority::cases() as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach</select></div>
                    @if ($canAssign)
                        <div class="full"><label for="f-who">Assigned to <b class="req">*</b></label><x-pick id="f-who" :options="$this->assigneeOptions" model="f.who" :live="true" />
                            <div class="xs muted" style="margin-top:4px">PIC: <b>{{ $this->picFor((int) ($f['who'] ?? 0))?->name ?? '—' }}</b> (follows the person's department)</div></div>
                    @else
                        <div class="note full"><x-ic name="info" /><span>Assigned to {{ $t->assignee->name }} · PIC {{ $t->reviewer->name }}. Only the Project Manager, PIC or designer can assign people.</span></div>
                    @endif
                    <div class="full"><label for="f-reason">Reason for the change <span class="muted xs">(optional)</span></label><textarea class="input" id="f-reason" rows="3" wire:model="f.reason"></textarea></div>
                </div>
                @break

            @case('bulk-due')
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>A task cannot be due after its milestone. Those tasks are skipped.</span></div>
                    <div class="full"><label for="f-due">New due date <b class="req">*</b></label><input class="input" id="f-due" type="date" min="{{ today()->toDateString() }}" wire:model="f.due"></div>
                    <div class="full"><label for="f-reason">Reason for the change <span class="muted xs">(optional)</span></label><textarea class="input" id="f-reason" rows="3" wire:model="f.reason"></textarea></div>
                </div>
                @break

            @case('bulk-who')
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>Only tasks that have not started yet can move to someone else.</span></div>
                    <div class="full"><label for="f-who">Give them to <b class="req">*</b></label><x-pick id="f-who" :options="$this->bulkWhoOptions" model="f.who" placeholder="Choose a person…" />
                        <div class="xs muted" style="margin-top:4px">Only people in the PIC's department of every selected task.</div></div>
                    <div class="full"><label for="f-reason">Reason <b class="req">*</b></label><textarea class="input" id="f-reason" rows="3" wire:model="f.reason"></textarea></div>
                </div>
                @break
        @endswitch

        @if ($err)
            <div class="err" role="alert">{{ $err }}</div>
        @endif

        <div class="modal-f">
            @if ($M !== 'extDecide')<button type="button" class="btn sec" wire:click="closeModal">Close</button>@endif
            @if ($M === 'extDecide')
                <button type="button" class="btn danger-o" wire:click="save('reject')" wire:loading.attr="disabled"><x-ic name="x" />Reject</button>
            @endif
            @if ($showOk)
                <button type="submit" class="btn" wire:loading.attr="disabled" @if ($M === 'view') wire:click.prevent="open('edit', {{ $t->id }})" @endif><x-ic :name="$cfg[5]" />{{ $cfg[4] }}</button>
            @endif
        </div>
    </form>
</div>
@endif
