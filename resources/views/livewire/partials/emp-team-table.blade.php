{{--
    One table of Employees › By Team (People mockup, owner 2026-12-15): the same columns everywhere.
    $rows people · $gkey key of the table · $team Team or null · $own true for a department's people in no team · $canCrown may change leads here
    Phones: every row is a card (ui-standards #3).
--}}
@php
    use App\Models\User;
    use App\Support\Org;
    $ids = $rows->pluck('id')->map(fn ($i) => (string) $i)->all();
    $onN = count(array_intersect($ids, $sel));
    $allOn = $ids !== [] && $onN === count($ids);
    $cols = 9;
    $wideCodes = \App\Models\Designation::codes('company_wide');
@endphp
<div class="scroll mcards"><table class="tbl emp et mcards">
    <colgroup><col class="et-c0"><col class="et-c1"><col class="et-c2"><col class="et-ce"><col class="et-c3"><col class="et-cp"><col class="et-c4"><col class="et-c5"><col class="et-c6"></colgroup>
    <thead><tr>
        <th class="cbcol">@if ($acc)<input type="checkbox" class="cb" @checked($allOn) data-mixed="{{ $onN > 0 && ! $allOn ? '1' : '0' }}" aria-label="Select everyone in {{ $team?->name ?? 'this table' }}" wire:click="selectGroup({{ json_encode($ids) }}, $event.target.checked)">@endif</th>
        <th>Employee</th><th>Designation</th><th>Work Email</th><th>Reports To</th><th>Position Title</th><th>Status</th><th>Account</th><th>Actions</th>
    </tr></thead>
    <tbody>
        @forelse ($rows as $u)
            @php
                $e = $u->employee;
                $isSel = in_array((string) $u->id, $sel, true);
                $lead = $team && $u->teamMember?->is_lead && $u->id !== $e?->department?->head_id;
                $canLead = Org::canLead($u);
                $sub = collect([$e?->staff_no])->filter()->implode(' · ');
                $notInTeam = ! $team && ! $own && ! $u->teamMember && ! in_array($e?->level, $wideCodes, true);
            @endphp
            <tr class="mrow {{ $isSel ? 'sel' : '' }} {{ $lead ? 'et-lead' : '' }}" wire:key="et-{{ $gkey }}-{{ $u->id }}">
                <td class="cbcol">@if ($acc)<input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="sel" aria-label="Select {{ $u->name }}">@endif</td>
                <td><button type="button" class="who-c emp-n" wire:click="view({{ $u->id }})" aria-label="Quick view {{ $u->name }}"><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span><b>{{ $u->name }}{!! $crown($u) !!}</b><small>{{ $sub ?: '—' }}@if ($notInTeam) · <i class="et-nt">not in a team</i>@endif</small></span></button></td>
                <td class="nowrap">{{ User::levels()[$e?->level] ?? '—' }}</td>
                <td>{{ $u->email ?? '—' }}</td>
                <td>{{ $e?->reportsTo?->name ?? '—' }}</td>
                <td>{{ $e?->position ?? '—' }}</td>
                <td>{!! $status($u) !!}</td>
                <td>@if ($acc){!! $switch($u) !!}@else<span class="muted">—</span>@endif</td>
                <td><div class="tact et-act">
                    <x-ib icon="eye" tip="Quick view" wire:click="view({{ $u->id }})" />
                    @if ($this->canEdit($u))<button type="button" class="icon-btn" wire:click="edit({{ $u->id }})" data-tip="Edit employee" aria-label="Edit employee"><x-ic name="square-pen" /></button>@endif
                    @if ($acc && $u->id !== $me->id)<x-ib icon="key-round" tip="Reset password" wire:click="openReset({{ $u->id }})" />@endif
                    @if ($team && $canCrown)
                        @if ($u->id !== $e?->department?->head_id)
                            <button type="button" class="icon-btn et-cr {{ $u->teamMember?->is_lead ? 'on' : '' }}" @disabled(! $u->teamMember?->is_lead && ! $canLead) data-tip="{{ $u->teamMember?->is_lead ? 'Team Lead · click to remove' : ($canLead ? 'Make Team Lead' : 'This designation cannot lead a team') }}" aria-label="Team Lead: {{ $u->name }}" wire:click="$dispatch('team-crown', { tid: {{ $team->id }}, uid: {{ $u->id }} })"><x-ic name="crown" /></button>
                        @endif
                        <x-ib icon="user-minus" tip="Remove from team" wire:click="$dispatch('team-remove', { tid: {{ $team->id }}, uid: {{ $u->id }} })" />
                    @endif
                </div></td>
                <td class="mc" colspan="{{ $cols }}">
                    <div class="mc-top">@if ($acc)<input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="sel" aria-label="Select {{ $u->name }}">@endif
                        <button type="button" class="mc-t" wire:click="view({{ $u->id }})" aria-label="Quick view {{ $u->name }}"><b>{{ $u->name }}{!! $crown($u) !!}</b><small>{{ collect([$e?->staff_no, $e?->position])->filter()->implode(' · ') ?: '—' }}</small></button>{!! $status($u) !!}</div>
                    <div class="mc-mid"><div class="mc-meta"><span>{{ User::levels()[$e?->level] ?? '—' }}<br>Reports to {{ $e?->reportsTo?->name ?? '—' }}</span></div><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span></div>
                    <div class="mc-act">@if ($acc){!! $switch($u) !!}@endif<span class="mc-grow"></span>
                        <x-ib icon="eye" tip="Quick view" wire:click="view({{ $u->id }})" />
                        @if ($this->canEdit($u))<button type="button" class="icon-btn" wire:click="edit({{ $u->id }})" data-tip="Edit employee" aria-label="Edit employee"><x-ic name="square-pen" /></button>@endif
                        @if ($acc && $u->id !== $me->id)<x-ib icon="key-round" tip="Reset password" wire:click="openReset({{ $u->id }})" />@endif
                        @if ($team && $canCrown)<x-ib icon="user-minus" tip="Remove from team" wire:click="$dispatch('team-remove', { tid: {{ $team->id }}, uid: {{ $u->id }} })" />@endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $cols }}"><p class="small muted et-empty">Nobody in this team yet.@if ($team && $canCrown) Use <b>Add people</b>.@endif</p></td></tr>
        @endforelse
    </tbody>
</table></div>
