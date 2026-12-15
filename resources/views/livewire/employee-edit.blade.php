{{--
    Employees › Add / Edit Employee pop-up (People mockup, owner 2026-12-15). Opened by the events employee-new / employee-edit.
    Employee No and Team are read-only; Reset Password (edit only) is applied on Save.
--}}
@php
    use App\Models\User;
    $u = $this->person;
    $new = $this->isNew;
    $err = fn ($k) => $errors->first("f.$k");
    $inv = fn ($k) => $errors->has("f.$k") ? 'aria-invalid=true' : '';
    $deptId = (int) $f['dept'];
    $team = $u?->teamMember?->team;
    $pwBlock = 'oncopy="return false" oncut="return false" ondragstart="return false"';
@endphp
<div>
    @if ($open)
        <div class="overlay" id="overlay" wire:key="ov-emp-edit" x-data x-on:mousedown.self="$wire.close()" x-on:keydown.escape.window="$wire.close()">
            <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="save" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="{{ $new ? 'user-plus' : 'pencil' }}" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $new ? 'Add Employee' : 'Edit '.($u->employee?->display_name ?: $u->name) }}</h3><div class="small muted">Employment</div></div><x-ib icon="x" tip="Close" wire:click="close" /></div>
                <div class="np-body">
                    <div class="fgrid">
                        <div><label for="ee-no">Employee No</label><input class="input" id="ee-no" value="{{ $f['no'] }}" readonly tabindex="-1" style="background:#f4f7fc;color:#5b6b86"><div class="xs muted" style="margin-top:4px">Fixed</div></div>
                        <div><label for="ee-name">Full Name <b class="req">*</b></label><input class="input" id="ee-name" autocomplete="off" maxlength="80" wire:model="f.name" {{ $inv('name') }}
                            x-data x-on:blur="const v = $el.value.replace(/\s+/g, ' ').trim().replace(/(^|[\s\-'(])(\p{Ll})/gu, (m, a, b) => a + b.toUpperCase()); if (v !== $el.value) { $el.value = v; $el.dispatchEvent(new Event('input')) }">@if ($err('name'))<div class="ferr">{{ $err('name') }}</div>@endif</div>
                        <div><label for="ee-nick">Display Name (Nickname)</label><input class="input" id="ee-nick" autocomplete="off" maxlength="60" wire:model="f.nick" {{ $inv('nick') }}>@if ($err('nick'))<div class="ferr">{{ $err('nick') }}</div>@endif</div>
                        <div><label for="ee-username">Username (Login) <b class="req">*</b></label><input class="input" id="ee-username" autocomplete="off" autocapitalize="none" spellcheck="false" wire:model="f.username" @disabled(! $new && ! $this->canAccounts) {{ $inv('username') }}@if ($new) placeholder="e.g. jeff.yeoh"@endif>@if ($err('username'))<div class="ferr">{{ $err('username') }}</div>@endif</div>
                        <div class="full"><label for="ee-email">Work Email <b class="req">*</b></label><input class="input" id="ee-email" type="email" autocomplete="off" placeholder="name@company.com" wire:model="f.email" {{ $inv('email') }}>
                            <x-email-check for="ee-email" />@if ($err('email'))<div class="ferr">{{ $err('email') }}</div>@endif</div>
                        <div><label for="ee-title">Position Title <b class="req">*</b></label><input class="input" id="ee-title" maxlength="60" wire:model="f.title" {{ $inv('title') }}>@if ($err('title'))<div class="ferr">{{ $err('title') }}</div>@endif</div>
                        <div><label for="ee-lv">Designation <b class="req">*</b></label><select class="input" id="ee-lv" wire:model="f.lv" {{ $inv('lv') }}>
                                @unless (array_key_exists($f['lv'], $this->levels))<option value="{{ $f['lv'] }}">{{ User::levels()[$f['lv']] ?? '—' }}</option>@endunless
                                @foreach ($this->levels as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                            </select>@if ($err('lv'))<div class="ferr">{{ $err('lv') }}</div>@endif</div>
                        <div><label for="ee-dept">Department <b class="req">*</b></label><select class="input" id="ee-dept" wire:model.live="f.dept" {{ $inv('dept') }}>
                                @foreach ($this->departments as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                            </select>@if ($err('dept'))<div class="ferr">{{ $err('dept') }}</div>@endif</div>
                        <div><label for="ee-team">Team</label><input class="input" id="ee-team" value="{{ $team?->name ?? '—' }}" disabled></div>
                        <div><label for="ee-reports">Reports To</label><select class="input" id="ee-reports" wire:model="f.reports" {{ $inv('reports') }}>
                                <option value="">— None —</option>
                                @foreach ($this->superiors as $s)<option value="{{ $s->id }}">{{ $s->name }} · {{ $s->employee->department_id === $deptId ? (User::levels()[$s->employee->level] ?? '—') : ($s->employee->department?->name ?? '—') }}</option>@endforeach
                            </select>@if ($err('reports'))<div class="ferr">{{ $err('reports') }}</div>@endif</div>
                        <div><label for="ee-status">Status <b class="req">*</b></label><select class="input" id="ee-status" wire:model="f.status" {{ $inv('status') }}>
                                @if ($f['status'] === '')<option value="">—</option>@endif
                                @foreach (\App\Models\Employee::STATUSES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                            </select>@if ($err('status'))<div class="ferr">{{ $err('status') }}</div>@endif</div>
                        <div><label for="ee-joined">Employment Start Date <b class="req">*</b></label><input class="input" id="ee-joined" type="date" wire:model="f.joined" {{ $inv('joined') }}>@if ($err('joined'))<div class="ferr">{{ $err('joined') }}</div>@endif</div>
                        @if ($this->canSys)
                            <div><label for="ee-sys">System Access</label><select class="input" id="ee-sys" wire:model="f.sys" {{ $inv('sys') }} @disabled(! $new && $u?->id === $this->me->id)>
                                    @foreach (\App\Livewire\EmployeeEdit::SYS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                                </select>@if ($err('sys'))<div class="ferr">{{ $err('sys') }}</div>@endif</div>
                        @endif
                        @if ($new)
                            <div class="note full"><x-ic name="key-round" /><span>They get a temporary password, shown once after you save. At first sign-in they choose their own: {{ \App\Models\SystemSetting::passwordRule() }}</span></div>
                        @elseif ($this->canReset)
                            <div class="full"><label for="ee-pw">Reset Password</label>
                                <div class="rp-row"><div class="pw-wrap"><input class="input" id="ee-pw" type="password" autocomplete="new-password" placeholder="Blank to keep current password" wire:model="pw" {!! $pwBlock !!}><x-pw-eye for="ee-pw" /></div>
                                    <button type="button" class="btn sec" x-on:click="const p = pmsStrongPassword(); $wire.set('pw', p, false); document.getElementById('ee-pw').value = p; togglePw('ee-pw', true)"><x-ic name="wand-sparkles" />Generate</button>
                                    <button type="button" class="btn sec" x-on:click="const v = document.getElementById('ee-pw').value; if (v) navigator.clipboard.writeText(v).then(() => toast('Password copied', 'check'))"><x-ic name="copy" />Copy</button></div>
                                @if ($err('pw'))<div class="ferr">{{ $err('pw') }}</div>@endif</div>
                        @endif
                    </div>
                </div>
                <div class="modal-f"><button type="button" class="btn sec" wire:click="close"><x-ic name="x" />Close</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save</button></div>
            </form>
        </div>
    @endif

    {{-- mock tempPwPopup: the temporary password is shown once; the overlay does not close by clicking outside --}}
    @if ($temp)
        <div class="overlay" id="overlay" wire:key="ov-temp">
            <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" x-data>
                <div class="modal-h"><span class="modal-ico"><x-ic name="key-round" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $temp[0] }} can sign in now</h3><div class="small muted">Share these privately. The password is shown only once.</div></div></div>
                <dl class="dl"><dt>Username</dt><dd><b>{{ $temp[1] }}</b></dd><dt>Temporary password</dt><dd><input class="input tpw mono" id="tp-pw" value="{{ $temp[2] }}" readonly aria-label="Temporary password"></dd></dl>
                <div class="note"><x-ic name="info" /><span>They must choose their own password at the first sign-in.</span></div>
                <x-temp-password-foot copy="tp-pw" close="done" reset="Employees" />
            </div>
        </div>
    @endif
</div>
