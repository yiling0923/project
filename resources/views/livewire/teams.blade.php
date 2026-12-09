{{--
    People › Teams — same markup and classes as the mock (js/org.js PAGES.teams / groupCard / editTeam / geRows / confirmBox).
--}}
@php
    use App\Models\User;
    use App\Support\Org;
    $desig = fn (?User $u) => User::levels()[$u?->employee?->level] ?? '';
@endphp
<div>
    @if ($this->teams->isEmpty())
        <div class="card"><div class="empty"><span class="big"><x-ic name="users-round" /></span><h3>No groups yet</h3><p class="muted small">Add a group to put people together under a team lead.</p></div></div>
    @else
        <div class="tm-grid">
            @foreach ($this->teams as $t)
                @php
                    $mg = $this->canTeam($t->department_id) && ! $t->is_locked;
                    $list = $t->members->map(fn ($m) => [$m, $this->staff->get($m->user_id)])->filter(fn ($x) => $x[1]);
                    $nM = $list->count();
                    $nL = $list->filter(fn ($x) => $x[0]->is_lead)->count();
                @endphp
                <section class="card tm-card" wire:key="tm-{{ $t->id }}">
                    <header class="tm-h"><span class="tm-ic" style="background:{{ Org::color($t->department?->name) }}"><x-ic name="users-round" /></span>
                        <div class="tm-t"><b>{{ $t->name }}</b><span class="xs muted">{{ $t->department?->name }} · {{ $nM }} {{ $nM === 1 ? 'member' : 'members' }} · {{ $nL ? $nL.' team '.($nL === 1 ? 'lead' : 'leads') : 'no team lead' }}</span></div>
                        @if ($t->is_locked)
                            <span class="chip sm c-gray tm-lock" data-tip="Fixed: Joe Ho and Ee Xin"><x-ic name="lock" />Fixed group</span>
                        @elseif ($mg)
                            <div class="tm-hb"><button type="button" class="tm-b" data-tip="Edit group" aria-label="Edit group" wire:click="openEdit({{ $t->id }})"><x-ic name="square-pen" /></button><button type="button" class="tm-b del" data-tip="Delete group" aria-label="Delete group" wire:click="askDelete({{ $t->id }})"><x-ic name="trash-2" /></button></div>
                        @endif
                    </header>
                    <ul class="tm-list">
                        @forelse ($list as [$m, $u])
                            <li class="{{ $m->is_lead ? 'lead' : '' }}" wire:key="tm-{{ $t->id }}-{{ $u->id }}">
                                <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>
                                <div class="tm-who"><b>{{ $u->name }}@if ($m->is_lead)<span class="crown" aria-hidden="true"><x-ic name="crown" /></span>@endif</b><span>{{ $desig($u) }} · Reports to {{ $u->employee->reportsTo?->name ?? '—' }}</span></div>
                                @if ($mg)
                                    <span class="tm-act">
                                        @if ($m->is_lead)
                                            <button type="button" class="tm-b lead on" data-tip="Team lead · click to remove" aria-label="Team lead, click to remove" wire:click="toggleLead({{ $t->id }}, {{ $u->id }})"><x-ic name="crown" /></button>
                                        @elseif (Org::canLead($u))
                                            <button type="button" class="tm-b lead" data-tip="Make {{ $u->name }} a team lead" aria-label="Make {{ $u->name }} a team lead" wire:click="toggleLead({{ $t->id }}, {{ $u->id }})"><x-ic name="crown" /></button>
                                        @else
                                            <button type="button" class="tm-b lead" disabled data-tip="This designation cannot lead a team" aria-label="Cannot be a team lead"><x-ic name="crown" /></button>
                                        @endif
                                        <button type="button" class="tm-b rm" data-tip="Remove from this group" aria-label="Remove from this group" wire:click="askRemove({{ $t->id }}, {{ $u->id }})"><x-ic name="user-minus" /></button>
                                    </span>
                                @elseif ($m->is_lead)
                                    <span class="chip sm c-amber">Team lead</span>
                                @endif
                            </li>
                        @empty
                            <li class="small muted">No members yet.</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
        <p class="xs muted" style="margin-top:12px">Team leads are optional: a group can have none, one or several. Only designations allowed to lead a team can be team leads (Organization › Designations). Who reports to whom is set per person, so members can sit under any colleague, a team lead, the Head of Dept or the General Manager.</p>
    @endif

    {{-- ================= New / Edit group (mock editTeam + geRows) ================= --}}
    @if ($modal === 'edit')
        <div class="overlay" id="overlay" wire:key="ov-team-edit" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal xl" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="save" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="users-round" /></span><h3 id="m-title">{{ $tid ? 'Edit '.($this->target?->name) : 'New group' }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="np-body">
                    <div class="fgrid">
                        <div><label for="ge-name">Group name <b class="req">*</b></label><input class="input" id="ge-name" maxlength="60" placeholder="e.g. FE Developer" autocomplete="off" wire:model="name"></div>
                        <div><label for="ge-dept">Department <b class="req">*</b></label><select class="input" id="ge-dept" wire:model.live="dept">
                            @foreach ($this->editDepts as $id => $d)<option value="{{ $id }}">{{ $d }}</option>@endforeach
                        </select></div>
                    </div>
                    <div class="sec-h"><x-ic name="users" />Members, team leads and reporting <span class="xs muted" style="font-weight:400">· team leads are optional (Senior 1 and above)</span></div>
                    <div id="ge-rows">
                        @if ($this->deptPeople->isNotEmpty())
                            <div class="scroll"><table class="tbl ge"><thead><tr><th>Employee</th><th class="c">In group</th><th class="c">Team lead</th><th>Reports to</th></tr></thead><tbody>
                                @foreach ($this->deptPeople as $u)
                                    @php $other = $u->teamMember?->team; $moved = $other && $other->id !== $tid; @endphp
                                    <tr wire:key="ge-{{ $u->id }}">
                                        <td><span class="who-c"><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span><b>{{ $u->name }}</b><small>{{ $desig($u) }}@if ($moved) · now in {{ $other->name }}@endif</small></span></span></td>
                                        <td class="c"><label class="ge-l"><input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="members" aria-label="{{ $u->name }} in group"><span class="m-only">In group</span></label></td>
                                        <td class="c"><label class="ge-l" @unless (Org::canLead($u)) data-tip="This designation cannot lead a team" @endunless><input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="leads" @disabled(! Org::canLead($u)) aria-label="{{ $u->name }} team lead"><span class="m-only">Team lead</span></label></td>
                                        <td style="min-width:220px"><select class="input" aria-label="{{ $u->name }} reports to" wire:model="reps.u{{ $u->id }}">
                                            <option value="">— None —</option>
                                            @foreach ($this->supOptions($u) as $s)<option value="{{ $s->id }}">{{ $s->name }} · {{ $s->employee->department_id === (int) $dept ? $desig($s) : $s->employee->department?->name }}</option>@endforeach
                                        </select></td>
                                    </tr>
                                @endforeach
                            </tbody></table></div>
                            <p class="xs muted">Someone already in another group moves to this one when you tick them.</p>
                        @else
                            <p class="small muted">Nobody works in this department yet.</p>
                        @endif
                    </div>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save group</button></div>
            </form>
        </div>
    @endif

    {{-- ================= confirm popups (mock confirmBox) ================= --}}
    @if (in_array($modal, ['rm', 'del'], true) && ($t = $this->target))
        @php $who = $modal === 'rm' ? $this->staff->get($rmUid) : null; @endphp
        <div class="overlay" id="overlay" wire:key="ov-team-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $modal === 'rm' ? 'removeMember' : 'deleteTeam' }}" novalidate>
                @if ($modal === 'rm')
                    <div class="modal-h"><span class="modal-ico bad"><x-ic name="user-minus" /></span><h3 id="m-title">Remove {{ $who?->name }} from {{ $t->name }}?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b" id="m-body">They stay employed and keep their tasks. Only the group changes.</div>
                @else
                    <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><h3 id="m-title">Delete {{ $t->name }}?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b" id="m-body">Members stay employed; only the grouping is removed. This cannot be undone.</div>
                @endif
                <div class="modal-f">
                    <button type="button" class="btn sec" wire:click="closeModal">Close</button>
                    @if ($modal === 'rm')
                        <button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="user-minus" />Remove</button>
                    @else
                        <button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="trash-2" />Delete</button>
                    @endif
                </div>
            </form>
        </div>
    @endif
</div>
