{{--
    People › Employees › Add employee / Edit employee — same markup and classes as the mock (js/people.js PAGES.employee, tempPwPopup).
--}}
@php
    use App\Models\Employee;
    use App\Models\User;
    use App\Support\People;
    $u = $this->person;
    $e = $u?->employee;
    $new = $this->isNew;
    $err = fn ($k) => $errors->first("f.$k");
    $inv = fn ($k) => $errors->has("f.$k") ? 'aria-invalid=true' : '';
    $deptId = (int) $f['dept'];
    $team = $u?->teamMember?->team;
@endphp
<div class="ee-wrap">
    <form class="card pad ee-form" wire:submit="save" novalidate>
        <div class="sec-h" style="border-top:0;padding-top:0"><x-ic name="id-card" />Who</div>
        <div class="fgrid">
            {{-- the name can be changed when editing too (user 2026-11-23, ui-standards #24) --}}
            <div><label for="ee-name">Full name <b class="req">*</b></label><input class="input" id="ee-name" autocomplete="off" maxlength="80" wire:model="f.name" {{ $inv('name') }}
                x-data x-on:blur="const v = $el.value.replace(/\s+/g, ' ').trim().replace(/(^|[\s\-'(])(\p{Ll})/gu, (m, a, b) => a + b.toUpperCase()); if (v !== $el.value) { $el.value = v; $el.dispatchEvent(new Event('input')) }">@if ($err('name'))<div class="ferr">{{ $err('name') }}</div>@elseif (! $new)<div class="xs muted" style="margin-top:4px">Shown everywhere straight away. Old Audit log entries keep the old name.</div>@endif</div>
            {{-- fixed, cannot be typed or changed (user 2026-11-24): the system gives the next number and keeps it --}}
            <div><label for="ee-no">Employee no.</label><input class="input" id="ee-no" value="{{ $f['no'] }}" readonly tabindex="-1" style="background:#f4f7fc;color:#5b6b86">
                <div class="xs muted" style="margin-top:4px">{{ $new ? 'Given by the system when you add the person (format set in Global Settings). It never changes.' : 'Fixed. It never changes.' }}</div>@if ($err('no'))<div class="ferr">{{ $err('no') }}</div>@endif</div>
            <div><label for="ee-email">Work email <b class="req">*</b></label><input class="input" id="ee-email" type="email" autocomplete="off" placeholder="name@company.com" wire:model="f.email" {{ $inv('email') }}>
                <x-email-check for="ee-email" />
                <div class="xs muted" style="margin-top:4px">Password reset links are sent here</div>@if ($err('email'))<div class="ferr">{{ $err('email') }}</div>@endif</div>
            <div><label for="ee-username">Username <b class="req">*</b></label><input class="input" id="ee-username" autocomplete="off" autocapitalize="none" spellcheck="false" wire:model="f.username" @disabled(! $new && ! $this->canAccounts) {{ $inv('username') }}
                    @if ($new) placeholder="e.g. jeff.yeoh" @endif>
                <div class="xs muted" style="margin-top:4px">Used to sign in, with the password. Lowercase letters and numbers, dots between words.</div>@if ($err('username'))<div class="ferr">{{ $err('username') }}</div>@endif</div>
            @if ($new)
                {{-- same as Add PIC on Clients (user 2026-11-24): the system makes the temporary password --}}
                <div class="note full"><x-ic name="key-round" /><span><b>Password:</b> they get a temporary password, shown once after you press Add employee (copy it and give it to them).
                    At first sign-in they must choose their own: {{ \App\Models\SystemSetting::passwordRule() }}</span></div>
            @endif
        </div>

        <div class="sec-h"><x-ic name="briefcase" />Job</div>
        <div class="fgrid">
            <div><label for="ee-title">Position title <b class="req">*</b></label><input class="input" id="ee-title" maxlength="60" wire:model="f.title" {{ $inv('title') }}>@if ($err('title'))<div class="ferr">{{ $err('title') }}</div>@endif</div>
            <div><label for="ee-lv">Designation <b class="req">*</b></label><select class="input" id="ee-lv" wire:model="f.lv" {{ $inv('lv') }}>
                    @unless (array_key_exists($f['lv'], $this->levels))<option value="{{ $f['lv'] }}">{{ User::levels()[$f['lv']] ?? '—' }}</option>@endunless
                    @foreach ($this->levels as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
                @unless ($this->seesAll)<div class="xs muted" style="margin-top:4px">Head of Dept, General Manager and CEO are set by the General Manager.</div>@endunless
                @if ($err('lv'))<div class="ferr">{{ $err('lv') }}</div>@endif</div>
            <div><label for="ee-dept">Department <b class="req">*</b></label><select class="input" id="ee-dept" wire:model.live="f.dept" {{ $inv('dept') }}>
                    @foreach ($this->departments as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>@if ($err('dept'))<div class="ferr">{{ $err('dept') }}</div>@endif</div>
            <div><label for="ee-reports">Reports to</label><select class="input" id="ee-reports" wire:model="f.reports" {{ $inv('reports') }}>
                    <option value="">— None —</option>
                    @foreach ($this->superiors as $s)<option value="{{ $s->id }}">{{ $s->name }} · {{ $s->employee->department_id === $deptId ? (User::levels()[$s->employee->level] ?? '—') : ($s->employee->department?->name ?? '—') }}</option>@endforeach
                </select>
                <div class="xs muted" style="margin-top:4px">Their direct superior</div>@if ($err('reports'))<div class="ferr">{{ $err('reports') }}</div>@endif</div>
        </div>

        <div class="sec-h"><x-ic name="calendar-check" />Employment</div>
        <div class="fgrid">
            <div><label for="ee-type">Employment type <b class="req">*</b></label><select class="input" id="ee-type" wire:model="f.type" {{ $inv('type') }}>
                    @if ($f['type'] === '')<option value="">—</option>@endif
                    @foreach (Employee::TYPES as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
                </select>@if ($err('type'))<div class="ferr">{{ $err('type') }}</div>@endif</div>
            <div><label for="ee-status">Status <b class="req">*</b></label><select class="input" id="ee-status" wire:model="f.status" {{ $inv('status') }}>
                    @if ($f['status'] === '')<option value="">—</option>@endif
                    @foreach (Employee::STATUSES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                </select>@if ($err('status'))<div class="ferr">{{ $err('status') }}</div>@endif</div>
            <div><label for="ee-joined">Employment start date <b class="req">*</b></label><input class="input" id="ee-joined" type="date" wire:model="f.joined" {{ $inv('joined') }}>@if ($err('joined'))<div class="ferr">{{ $err('joined') }}</div>@endif</div>
        </div>

        @if ($this->canSys)
            {{-- System access (user 2026-11-24): only a System Admin sees this. The person still works in their department. --}}
            <div class="sec-h"><x-ic name="shield-check" />System access</div>
            <div class="fgrid">
                <div class="full"><label for="ee-sys">System access</label>
                    <select class="input" id="ee-sys" wire:model="f.sys" {{ $inv('sys') }} @disabled(! $new && $this->person?->id === $this->me->id)>
                        @foreach (\App\Livewire\EmployeeEdit::SYS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                    <div class="xs muted" style="margin-top:4px">None: a normal employee. System Admin: every page and action; they still work in their department and get tasks.</div>
                    @if ($err('sys'))<div class="ferr">{{ $err('sys') }}</div>@endif</div>
            </div>
        @endif

        <div class="sec-h"><x-ic name="notebook-pen" />Notes</div>
        <div class="fgrid"><div class="full"><label for="ee-desc">Job description</label><textarea class="input" id="ee-desc" rows="3" placeholder="Main duties" maxlength="2000" wire:model="f.desc"></textarea>@if ($err('desc'))<div class="ferr">{{ $err('desc') }}</div>@endif</div></div>

        <div class="ee-foot"><a class="btn sec" href="{{ route('employees') }}"><x-ic name="arrow-left" />Back to employees</a><span class="cg-sp"></span>
            <button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $new ? 'Add employee' : 'Save changes' }}</button></div>
    </form>

    <aside class="card pad ee-side">
        @if ($new)
            <h3><x-ic name="info" /> New employee</h3>
            <p class="small muted">Fill in the job details. When you save, the person gets an account (on) with a temporary password, and shows up in every people picker, in Teams and in the Organization Chart.</p>
        @else
            <div class="who-c"><span class="av" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span><b>{{ $u->name }}</b><small>{{ $e->staff_no ?? '—' }} · {{ $e->position ?? '—' }}</small></span></div>
            <div class="wc">@if ($e->status)<span class="chip sm {{ Employee::STATUS_TONE[$e->status] ?? 'c-gray' }}">{{ $e->status }}</span>@endif @if ($e->level)<span class="chip sm c-sky">{{ User::levels()[$e->level] ?? $e->level }}</span>@endif @if ($team)<span class="chip sm c-gray"><x-ic name="users-round" />{{ $team->name }}</span>@endif</div>
            <a class="btn sec block" href="{{ route('employees.view', $u) }}"><x-ic name="panel-right-open" />Quick view</a>
        @endif
    </aside>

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
