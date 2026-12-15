{{--
    Team editor popups for Employees › By Team (People mockup, owner 2026-12-15): New / Edit team, remove a person, delete a team.
    Opened by the events team-new / team-edit / team-remove / team-delete (see App\Livewire\Teams).
--}}
@php
    use App\Models\User;
    use App\Support\Org;
    $desig = fn (?User $u) => User::levels()[$u?->employee?->level] ?? '';
@endphp
<div>
    {{-- ================= New / Edit group (mock editTeam + geRows) ================= --}}
    @if ($modal === 'edit')
        <div class="overlay" id="overlay" wire:key="ov-team-edit" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal xl" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="save" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="users-round" /></span><h3 id="m-title">{{ $tid ? 'Edit '.($this->target?->name) : 'New Team' }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="np-body">
                    <div class="fgrid">
                        <div><label for="ge-name">Team Name <b class="req">*</b></label><input class="input" id="ge-name" maxlength="60" placeholder="e.g. FE Developer" autocomplete="off" wire:model="name"></div>
                        <div><label for="ge-dept">Department <b class="req">*</b></label><select class="input" id="ge-dept" wire:model.live="dept">
                            @foreach ($this->editDepts as $id => $d)<option value="{{ $id }}">{{ $d }}</option>@endforeach
                        </select></div>
                    </div>
                    <div class="sec-h"><x-ic name="users" />Members, Team Leads and Reporting <span class="xs muted" style="font-weight:400">· team leads are optional (Senior 1 and above)</span></div>
                    <div id="ge-rows">
                        @if ($this->deptPeople->isNotEmpty())
                            <div class="scroll"><table class="tbl ge"><thead><tr><th>Employee</th><th class="c">In Team</th><th class="c">Team Lead</th><th>Reports to</th></tr></thead><tbody>
                                @foreach ($this->deptPeople as $u)
                                    @php $other = $u->teamMember?->team; $moved = $other && $other->id !== $tid; @endphp
                                    <tr wire:key="ge-{{ $u->id }}">
                                        <td><span class="who-c"><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span><b>{{ $u->name }}</b><small>{{ $desig($u) }}@if ($moved) · now in {{ $other->name }}@endif</small></span></span></td>
                                        <td class="c"><label class="ge-l"><input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="members" aria-label="{{ $u->name }} in group"><span class="m-only">In Team</span></label></td>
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
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save Team</button></div>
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
