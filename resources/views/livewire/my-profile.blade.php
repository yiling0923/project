{{--
    My profile — same markup and classes as the mock (PAGES.profile, changePwPopup).
    Below the mock's two cards: Two-factor authentication and Remembered devices
    in the same card style (not in the mock, ui-standards exception #8). Sign-in history is not shown here (2026-11-22).
    Empty details show "—" (the mock's own rule for empty values).
--}}
@php
    use App\Livewire\MyProfile;
    use App\Models\User;
    use Illuminate\Support\Str;

    $me = $this->me;
    $e = $me->employee;
    $client = $me->isClient();
    $dash = fn ($v) => filled($v) ? $v : '—';
    $pwBlock = 'oncopy="return false" oncut="return false" ondragstart="return false"';
@endphp
<div>
    @if ($me->mustSetUpTwoFactor())
        <div class="alert warn" style="margin-bottom:16px" role="alert"><x-ic name="shield-alert" /><div><b>Your role must use two-factor authentication.</b> Press <b>Turn on two-factor authentication</b> below, scan the code with an authenticator app on your phone (for example Google Authenticator) and type the 6-digit code. Then you can use the system.</div></div>
    @endif

    <div class="pf-split">
        <div class="pf-main"><div class="pf-col">
            @if ($client)
                <section class="card pf-head"><div class="pf-top"><span class="av pf-av" style="{{ $me->avatarStyle() }}">{{ $me->initials() }}</span>
                    <div class="pf-who"><h2>{{ $me->name }}</h2><div class="small muted">{{ $me->posLine() }}</div></div>
                    <button type="button" class="btn sec pf-pw" wire:click="openPassword"><x-ic name="key-round" />Change Password</button></div></section>
                <div class="pf-colh"><x-ic name="briefcase" />Company</div>
                <section class="card pf-card"><dl class="pf-f">
                    <div><dt>Company</dt><dd>{{ $dash($me->clientContact?->client?->name) }}</dd></div>
                    <div><dt>Position</dt><dd>{{ $dash($me->clientContact?->title) }}</dd></div></dl>
                    <p class="xs muted pf-lock"><x-ic name="lock" />Only your account manager can change these details. Ask them if something is wrong.</p></section>
            @else
                @php $years = $e?->joined_on ? number_format(max(0, $e->joined_on->diffInDays(today())) / 365.25, 1).' yrs' : null; @endphp
                <section class="card pf-card"><div class="pf-top pf-merged"><span class="av pf-av" style="{{ $me->avatarStyle() }}">{{ $me->initials() }}</span>
                    <div class="pf-who"><h2>{{ $me->name }}</h2>
                        @if ($e?->status || $e?->level || $me->teamMember?->is_lead)
                            <div class="wc pf-chips">@if ($e?->status)<span class="chip sm {{ \App\Models\Employee::STATUS_TONE[$e->status] ?? 'c-gray' }}">{{ $e->status }}</span>@endif @if ($e?->level)<span class="chip sm c-sky">{{ User::levels()[$e->level] ?? $e->level }}</span>@endif @if ($me->teamMember?->is_lead)<span class="chip sm c-amber"><x-ic name="crown" />Team Lead</span>@endif</div>
                        @endif</div>
                    <button type="button" class="btn sec pf-pw" wire:click="openPassword"><x-ic name="key-round" />Change Password</button></div>
                    <dl class="pf-f">
                        <div><dt>Employee No</dt><dd>{{ $dash($e?->staff_no) }}</dd></div>
                        <div><dt>Full Name</dt><dd>{{ $me->name }}</dd></div>
                        <div><dt>Display Name (Nickname)</dt><dd>{{ $dash($e?->display_name) }}</dd></div>
                        <div><dt>Username (Login)</dt><dd>{{ $me->username }}</dd></div>
                        <div class="w"><dt>Work Email</dt><dd>{{ $dash($me->email) }}</dd></div>
                        <div><dt>Position Title</dt><dd>{{ $dash($e?->position) }}</dd></div>
                        <div><dt>Designation</dt><dd>{{ $dash($e?->is_partner ? 'Partner' : (User::levels()[$e?->level] ?? null)) }}</dd></div>
                        <div><dt>Department</dt><dd>{{ $dash($e?->is_partner ? $e?->company : $e?->department?->name) }}</dd></div>
                        <div><dt>Team</dt><dd>{{ $dash($me->teamMember?->team?->name) }}</dd></div>
                        <div><dt>Reports To</dt><dd>{{ $dash($e?->reportsTo?->name) }}</dd></div>
                        <div><dt>Status</dt><dd>{{ $dash($e?->status) }}</dd></div>
                        <div><dt>Employment Start Date</dt><dd>{{ $dash($e?->joined_on?->format('d/m/y')) }}@if ($years) <span class="muted">· {{ $years }}</span>@endif</dd></div>
                    </dl>
                    <p class="xs muted pf-lock"><x-ic name="lock" />Only HR can change these.</p></section>
            @endif
        </div></div>

        <aside class="pf-col pf-acc">
            <div class="pf-colh"><x-ic name="shield-check" />Account and Security</div>
            <section class="card pf-card"><div class="pf-ch"><x-ic name="key-round" />Sign-in</div><dl class="pf-f">
                @if ($client)
                    <div><dt>Username</dt><dd><b>{{ $me->username }}</b></dd></div>
                @endif
                <div><dt>Access Role</dt><dd>{{ $dash($me->role?->name) }}</dd></div>
                @if ($client)
                    <div class="w"><dt>Company Email</dt><dd>{{ $dash($me->email) }}</dd></div>
                @endif
                <div><dt>Last Sign-in</dt><dd>{{ $me->last_login_at ? $me->last_login_at->format('d/m/y H:i') : '—' }}</dd></div>
            </dl></section>
            <section class="card pf-card" id="security"><div class="pf-ch"><x-ic name="shield-check" />Two-factor authentication</div>
@if (! $this->canManageTwoFactor)
                <p class="small muted">Two-factor authentication is switched off for everyone (System › Global Settings).</p>
            @elseif ($me->hasEnabledTwoFactorAuthentication())
                <div class="wc" style="margin:0"><span class="chip c-green"><x-ic name="check" />On</span>@if ($me->two_factor_confirmed_at)<span class="small muted" style="align-self:center">since {{ \Illuminate\Support\Carbon::parse($me->two_factor_confirmed_at)->format('d/m/y') }}</span>@endif</div>
                <p class="small muted">After your password, sign-in asks for the 6-digit code from your authenticator app. If you lose your phone, use one of your recovery codes.</p>
                <div class="wc" style="margin:0;gap:8px">
                    <button type="button" class="btn sec" wire:click="showCodes"><x-ic name="list-checks" />Recovery codes</button>
                    @if ($me->mayDisableTwoFactor())
                        <button type="button" class="btn danger-o" wire:click="askTurnOff"><x-ic name="shield-off" />Turn off</button>
                    @endif
                </div>
                @unless ($me->mayDisableTwoFactor())
                    <p class="xs muted"><x-ic name="lock" /> Your role must use two-factor authentication, so it cannot be turned off.</p>
                @endunless
            @else
                <div class="wc" style="margin:0"><span class="chip c-gray">Off</span></div>
                <p class="small muted">Sign-in also asks for a 6-digit code from an authenticator app on your phone (for example Google Authenticator), so a stolen password alone is not enough.</p>
                <div><button type="button" class="btn" wire:click="startSetup"><x-ic name="shield-check" />Turn on two-factor authentication</button></div>
            @endif
            </section>
            <section class="card pf-card"><div class="pf-ch"><x-ic name="monitor-smartphone" />Signed-in Devices</div>
<p class="small muted">Browsers that stay signed in (Remember me), up to 30 days.</p>
            <div class="dl-list">
                @forelse ($this->devices as $d)
                    <div class="dl-i" wire:key="dev-{{ $d->id }}">
                        <div class="dl-t"><b>{{ Str::limit($d->user_agent ?: 'Unknown browser', 70) }}</b><span class="xs muted">{{ $d->ip_address }} · last used {{ ($d->last_used_at ?? $d->created_at)->format('d/m/y H:i') }} · expires {{ $d->expires_at->format('d/m/y') }}</span></div>
                        <button type="button" class="btn sec sm" wire:click="revokeDevice({{ $d->id }})"><x-ic name="log-out" />Sign out</button>
                    </div>
                @empty
                    <p class="small muted">No remembered devices.</p>
                @endforelse
            </div>
            <div><button type="button" class="btn sec" wire:click="signOutOtherDevices"><x-ic name="log-out" />Sign Out Of All Other Devices</button></div>
            </section>
        </aside>
    </div>

    {{-- ================= popups (mock openForm / confirmBox), centred ================= --}}
    @php
        // [title, sub, icon, tone, ok label, ok icon, submit method]
        $cfg = match ($modal) {
            'password' => ['Change password', $me->name.' · '.$me->username, 'key-round', '', 'Change password', 'key-round', 'changePassword'],
            'confirm' => ['Confirm your password', 'Needed before changing two-factor authentication', 'lock', '', 'Confirm', 'check', 'confirmPassword'],
            'setup' => ['Turn on two-factor authentication', $me->name.' · '.$me->username, 'shield-check', '', 'Turn on', 'shield-check', 'confirmSetup'],
            'codes' => ['Recovery codes', $codesAreNew ? 'Save these now: backup codes if you lose your phone' : 'Backup codes if you lose your phone', 'list-checks', '', 'Done', 'check', 'finishCodes'],
            'off' => ['Turn off two-factor authentication?', null, 'shield-off', 'bad', 'Turn off', 'shield-off', 'turnOff'],
            default => null,
        };
    @endphp
    @if ($cfg)
        <div class="overlay" id="overlay" wire:key="ov-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $cfg[6] }}" novalidate>
                <div class="modal-h">
                    <span class="modal-ico {{ $cfg[3] }}"><x-ic :name="$cfg[2]" /></span>
                    @if ($cfg[1] !== null)
                        <div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $cfg[0] }}</h3><div class="small muted">{{ $cfg[1] }}</div></div>
                    @else
                        <h3 id="m-title">{{ $cfg[0] }}</h3>
                    @endif
                    <x-ib icon="x" tip="Close" wire:click="closeModal" />
                </div>

                @switch($modal)
                    @case('password')
                        {{--
                            ui-standards exception #10: the current password is checked while typing; New / Confirm new password stay
                            locked (disabled, grey) until it is "Verified". "Generate strong password" fills both with a random one
                            made in the browser and shows it once with a Copy button, so it can be saved before pressing Change password.
                        --}}
                        <div class="fgrid" x-data="{ gen: '' }">
                            <div class="full"><label for="p-cur">Current password <b class="req">*</b></label>
                                <div class="pw-wrap"><input class="input" id="p-cur" type="password" autocomplete="current-password" wire:model.live.debounce.400ms="f.cur" x-on:input="gen = ''" autofocus aria-describedby="p-cur-st" {!! $pwBlock !!}><x-pw-eye for="p-cur" /></div>
                                <div id="p-cur-st" aria-live="polite">
                                    @if ($curOk === true)
                                        <span class="pw-ok"><x-ic name="circle-check" />Verified</span>
                                    @elseif ($curOk === false)
                                        <div class="pw-bad">Current password is incorrect</div>
                                    @endif
                                </div></div>
                            <div class="full"><div class="pw-lbl"><label for="p-n1">New password <b class="req">*</b></label>
                                    <button type="button" class="btn sec sm" @disabled(! $curOk) x-on:click="gen = pmsStrongPassword(); $wire.set('f.n1', gen, false); $wire.set('f.n2', gen, false)"><x-ic name="wand-sparkles" />Generate strong password</button></div>
                                <div class="pw-wrap"><input class="input pw-lock" id="p-n1" type="password" autocomplete="new-password" wire:model="f.n1" @disabled(! $curOk) {!! $pwBlock !!}><x-pw-eye for="p-n1" /></div>
                                <div class="xs muted" style="margin-top:4px">{{ \App\Models\SystemSetting::passwordRule() }}</div>
                                <div class="pw-gen" x-show="gen" style="display:none">
                                    <div class="row"><code x-text="gen"></code><button type="button" class="btn sec sm" x-on:click="navigator.clipboard.writeText(gen).then(() => toast('Password copied', 'check'))"><x-ic name="copy" />Copy</button></div>
                                    <span>Save it in your password manager <b>before</b> you press Change password. It is filled in both fields.</span>
                                </div></div>
                            <div class="full"><label for="p-n2">Confirm new password <b class="req">*</b></label>
                                <div class="pw-wrap"><input class="input pw-lock" id="p-n2" type="password" autocomplete="new-password" wire:model="f.n2" @disabled(! $curOk) {!! $pwBlock !!}><x-pw-eye for="p-n2" /></div></div>
                            <div class="note full"><x-ic name="info" /><span>After the change, your other devices are signed out.</span></div>
                        </div>
                        @break

                    @case('confirm')
                        <div class="fgrid">
                            <div class="full"><label for="c-pw">Your password <b class="req">*</b></label><div class="pw-wrap"><input class="input" id="c-pw" type="password" autocomplete="current-password" wire:model="f.pw" autofocus {!! $pwBlock !!}><x-pw-eye for="c-pw" /></div></div>
                        </div>
                        @break

                    @case('setup')
                        <div class="fgrid">
                            <div class="note full"><x-ic name="info" /><span><b>1.</b> Open Google Authenticator (or another authenticator app) on your phone, press <b>+</b> and scan this code. <b>2.</b> Type the 6-digit code the app shows.</span></div>
                            <div class="full" style="display:flex;justify-content:center"><div data-test="two-factor-qr-code" style="background:#fff;padding:12px;border:1px solid var(--line);border-radius:12px;line-height:0">{!! $qr !!}</div></div>
                            <div class="full"><label for="t-key">Cannot scan? Type this key in the app (time based)</label>
                                <div style="display:flex;gap:8px"><input class="input mono" id="t-key" readonly value="{{ $key }}"><button type="button" class="btn sec" onclick="navigator.clipboard.writeText(document.getElementById('t-key').value).then(() => toast('Key copied', 'check'))"><x-ic name="copy" />Copy</button></div></div>
                            <div class="full"><label for="t-code">6-digit code <b class="req">*</b></label><input class="input mono" id="t-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="xxxxxx" wire:model="f.code" autofocus></div>
                        </div>
                        @break

                    @case('codes')
                        <div class="fgrid">
                            <div class="note full"><x-ic name="info" /><span>@if ($codesAreNew)Two-factor authentication is on. @endif Keep these codes somewhere safe, for example a password manager. If you lose your phone, sign in with one of them. Each code works once.@if ($codesAreNew && count($codes)) The old codes no longer work.@endif</span></div>
                            <div class="full"><div class="mono" style="display:grid;grid-template-columns:1fr 1fr;gap:6px 16px;background:#f7faff;border:1px solid var(--line);border-radius:10px;padding:12px 16px">
                                @foreach ($codes as $c)<span>{{ $c }}</span>@endforeach
                            </div></div>
                            <div class="full wc" style="margin:0;gap:8px">
                                <button type="button" class="btn sec" onclick="navigator.clipboard.writeText(@js(implode("\n", $codes))).then(() => toast('Recovery codes copied', 'check'))"><x-ic name="copy" />Copy all</button>
                                @unless ($codesAreNew)
                                    <button type="button" class="btn sec" wire:click="regenerateCodes"><x-ic name="refresh-cw" />Make new codes</button>
                                @endunless
                            </div>
                        </div>
                        @break

                    @case('off')
                        <div class="modal-b" id="m-body">At sign-in only your password will be asked. Your recovery codes stop working. You can turn it on again at any time.</div>
                        @break
                @endswitch

                @if ($err)
                    <div class="err" role="alert">{{ $err }}</div>
                @endif

                <div class="modal-f">
                    <button type="button" class="btn sec" wire:click="closeModal">Close</button>
                    <button type="submit" class="btn" wire:loading.attr="disabled"><x-ic :name="$cfg[5]" />{{ $cfg[4] }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
