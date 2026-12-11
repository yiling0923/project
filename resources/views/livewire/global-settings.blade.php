{{-- System › Global Settings — same markup and classes as the mock (PAGES.settings).
     Tabs are paths (2026-12-01): /global-settings/general · /security · /system · /data · /deployments --}}
@php $err = fn ($k) => $this->coErrors[$k] ?? null; @endphp
<div>
    <nav class="ptabs" role="tablist" aria-label="Global Settings" style="margin-bottom:16px">
        @foreach (\App\Livewire\GlobalSettings::TABS as [$k, $icon, $l])
            <a href="{{ route('global-settings', ['tab' => $k]) }}" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="ptab {{ $tab === $k ? 'on' : '' }}" style="text-decoration:none"><x-ic :name="$icon" />{{ $l }}</a>
        @endforeach
    </nav>

@if ($tab === 'deployments')
    <livewire:deployments />

@elseif ($tab === 'data')
    <livewire:data-transfer />

@elseif ($tab === 'system')
    <section class="card pad gs-card">
        <div class="sh"><div><h3>Health checks</h3><div class="small muted">Green is fine. Red needs a developer.</div></div>
            <div class="sh-r"><button type="button" class="btn sec" wire:click="refreshSystem"><x-ic name="refresh-cw" />Check again</button></div></div>
        <div class="gs-health">
            @foreach ($this->health as [$ok, $title, $text])
                <div class="gs-hc {{ $ok === true ? 'ok' : ($ok === false ? 'bad' : 'info') }}"><x-ic :name="$ok === true ? 'circle-check' : ($ok === false ? 'circle-x' : 'info')" /><div><b>{{ $title }}</b><div class="small muted">{{ $text }}</div></div></div>
            @endforeach
        </div>
    </section>
    <div class="gs-grid">
        @foreach ($this->server as $group => $rows)
            <section class="card pad gs-card">
                <div class="sh"><div><h3>{{ $group }}</h3></div></div>
                <dl class="dl">
                    @foreach ($rows as [$label, $value, $note])
                        <dt>{{ $label }}</dt><dd><b class="{{ in_array($label, ['Version', 'PHP', 'Laravel', 'Database'], true) ? 'mono' : '' }}">{{ $value }}</b>@if ($note !== '')<div class="xs muted">{{ $note }}</div>@endif</dd>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>

@elseif ($tab === 'security')
<div class="gs-grid">
    <section class="card pad gs-card">
        <div class="sh"><div><h3>Two-factor sign-in</h3><div class="small muted">Sign-in rules</div></div></div>
        <div class="alert info"><x-ic name="info" /><div>When 2FA is on, people in the roles below must set up an authenticator app (for example Google Authenticator) at their next sign-in before they can use the system.</div></div>

        <div class="gs-row"><div><b>Two-factor authentication</b><div class="small muted">Ask for an authenticator code at sign-in.</div></div>
            <div class="gs-c"><button type="button" class="switch {{ $this->twoFA ? 'on' : '' }}" role="switch" aria-checked="{{ $this->twoFA ? 'true' : 'false' }}" aria-label="Two-factor authentication" wire:click="toggleTwoFactor"><i></i></button></div></div>

        <div class="gs-row"><div><b>Must use 2FA</b><div class="small muted">Roles that must use it when 2FA is on.</div></div>
            <div class="gs-c"><div class="gs-chips">
                @foreach ($this->roles as $r)
                    <button type="button" class="chip {{ $r->requires_two_factor ? 'c-blue' : 'c-gray' }}" aria-pressed="{{ $r->requires_two_factor ? 'true' : 'false' }}" @disabled(! $this->twoFA) wire:click="toggleRole({{ $r->id }})" wire:key="r-{{ $r->id }}">@if ($r->requires_two_factor)<x-ic name="check" />@endif{{ $r->name }}</button>
                @endforeach
            </div></div></div>
    </section>

    <section class="card pad gs-card">
        <div class="sh"><div><h3>Passwords and sessions</h3><div class="small muted">Saved as soon as you pick</div></div></div>
        <div class="gs-row"><div><b>Session timeout</b><div class="small muted">Sign out after this long without activity.</div></div>
            <div class="gs-c"><select class="input" aria-label="Session timeout" wire:model.live="session">
                @foreach (\App\Livewire\GlobalSettings::TIMEOUTS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select></div></div>
        <div class="gs-row"><div><b>Shortest password</b><div class="small muted">For new passwords. Existing passwords keep working.</div></div>
            <div class="gs-c"><select class="input" aria-label="Shortest password" wire:model.live="pwMin">
                @foreach (\App\Models\SystemSetting::PASSWORD_MIN_CHOICES as $n)<option value="{{ $n }}">{{ $n }} characters</option>@endforeach
            </select></div></div>
        <div class="gs-row"><div><b>Wrong passwords allowed</b><div class="small muted">In a row, before the account is switched off. System Admin is never switched off.</div></div>
            <div class="gs-c"><select class="input" aria-label="Wrong passwords allowed" wire:model.live="maxFails">
                @foreach (\App\Models\SystemSetting::FAILED_LOGIN_CHOICES as $n)<option value="{{ $n }}">{{ $n }} tries</option>@endforeach
            </select></div></div>
        <p class="xs muted" style="margin:10px 0 0">Password rule now: {{ \App\Models\SystemSetting::passwordRule() }}</p>
    </section>
</div>

@else
<div class="gs-grid">
    <section class="card pad gs-card">
        <div class="sh"><div><h3>Company</h3><div class="small muted">Shown in the menu, page titles and the sign-in page</div></div></div>
        <div class="fgrid">
            <div class="full"><label for="co-name">Company name <b class="req">*</b></label><input class="input" id="co-name" maxlength="60" wire:model.live.debounce.300ms="co.name">@if ($e = $err('name'))<div class="ferr">{{ $e }}</div>@endif</div>
            <div><label for="co-sub">Short line</label><input class="input" id="co-sub" maxlength="60" placeholder="Project management" wire:model.live.debounce.300ms="co.sub">@if ($e = $err('sub'))<div class="ferr">{{ $e }}</div>@endif</div>
            <div><label for="co-logo">Logo letters <b class="req">*</b></label><input class="input" id="co-logo" maxlength="3" style="text-transform:uppercase" wire:model.live.debounce.300ms="co.logo">@if ($e = $err('logo'))<div class="ferr">{{ $e }}</div>@endif</div>
            <div class="full"><label for="co-help">Help contact</label><input class="input" id="co-help" maxlength="120" placeholder="e.g. IT team · it@company.com · +65 6123 4567" wire:model.live.debounce.300ms="help">
                <div class="xs muted" style="margin-top:4px">Shown on the sign-in page and when an account is switched off. Leave empty to hide.</div>@if ($e = $err('help'))<div class="ferr">{{ $e }}</div>@endif</div>
            <div class="full"><label>Preview</label><div class="gs-prev"><div class="logo" style="width:36px;height:36px;font-size:14px">{{ mb_strtoupper(trim($co['logo'])) ?: '?' }}</div><div><b>{{ trim($co['name']) ?: 'Company name' }}</b><div class="xs muted">{{ trim($co['sub']) }}</div></div></div></div>
        </div>
        <div class="gs-foot"><button type="button" class="btn" wire:click="saveCompany" @disabled($this->coErrors)><x-ic name="check" />Save company details</button></div>
    </section>

    <section class="card pad gs-card">
        <div class="sh"><div><h3>Timezone</h3><div class="small muted">Every date and time in the system uses it</div></div></div>
        <div class="fgrid">
            <div class="full"><label for="gs-tz">Timezone</label>
                <select class="input" id="gs-tz" wire:model="tz">
                    @foreach ($this->zones as $region => $list)
                        <optgroup label="{{ $region }}">@foreach ($list as $z => $l)<option value="{{ $z }}">{{ $l }}</option>@endforeach</optgroup>
                    @endforeach
                </select></div>
            <div class="full"><label>Time now</label><div class="input ro">{{ now()->format('l, d/m/Y H:i') }} <span class="muted">(UTC{{ now()->format('P') }})</span></div></div>
        </div>
        <p class="xs muted" style="margin:10px 0 0">Changing it moves every saved time (sign-ins, history, task times) so they still show the right moment. Times people typed in, like a go-live at 10:00, stay as typed.</p>
        <div class="gs-foot"><button type="button" class="btn" wire:click="saveTimezone" wire:confirm="Change the timezone for everyone? Saved times will be moved to the new timezone."><x-ic name="globe" />Save timezone</button></div>
    </section>

    <section class="card pad gs-card">
        <div class="sh"><div><h3>Employee numbers</h3><div class="small muted">How new staff numbers are made</div></div></div>
        <p class="small muted">Used by <b>Add employee</b>. Changing the format only affects new employees; existing numbers stay as they are.</p>
        <div class="fgrid">
            <div class="full"><label for="en-pat">Format <b class="req">*</b></label><input class="input" id="en-pat" wire:model.live.debounce.200ms="pattern">
                <div class="xs muted" style="margin-top:4px">Must contain <button type="button" class="chip sm c-gray" wire:click="addSeq" data-tip="Add the running number">{seq}</button> once, e.g. LN-{seq}</div></div>
            <div><label for="en-dig">Digits</label><select class="input" id="en-dig" wire:model.live="digits">@foreach ([3, 4, 5, 6] as $n)<option value="{{ $n }}">{{ $n }} digits</option>@endforeach</select></div>
            <div><label for="en-next">Next number</label><input class="input" id="en-next" type="number" min="1" wire:model.live.debounce.200ms="next"></div>
            <div class="full"><label>Preview</label><div class="input ro" id="en-prev">{{ $this->preview }}</div>@if ($this->enError)<div class="ferr" id="en-err">{{ $this->enError }}</div>@endif</div>
        </div>
        <div class="gs-foot"><button type="button" class="btn" wire:click="saveNumbering" @disabled($this->enError)><x-ic name="check" />Save numbering</button></div>
    </section>
</div>
@endif
</div>
