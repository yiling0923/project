{{--
    Work › Clients — same markup and classes as the mock (js/clients.js PAGES.clients / clientCard / openForm popups / renderBrand / picBulk).
    PICs sign in with a password, not the mock's PIN (see App\Livewire\Clients).
--}}
@php
    use App\Livewire\Clients;
    use App\Models\Brand;
    use App\Models\BrandDomain;
    $mg = $this->canManage;
    $del = $this->canDelete;
    $list = $this->list;
    $total = $this->clients->count();
    $ids = $list->flatMap(fn ($c) => $c->contacts->pluck('user_id'))->map(fn ($i) => (string) $i);
    $nSel = $ids->intersect($sel)->count();
    $allSel = $ids->isNotEmpty() && $nSel === $ids->count();
    $req = '<b class="req">*</b>';
@endphp
<div>

    <section class="card cl-bar"><div class="cg-row">
        <div class="search"><x-ic name="search" />
            <input wire:model.live.debounce.150ms="q" placeholder="Search client, brand or PIC" aria-label="Search clients" autocomplete="off">
            <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
        </div>
        <span class="small muted">{{ $list->count() }} of {{ $total }} clients</span>
        @if ($mg && $ids->isNotEmpty())
            <span class="cg-sp"></span>
            <label class="selall {{ $nSel ? 'on' : '' }}" data-tip="{{ $allSel ? 'Clear the selection' : 'Select every PIC in the list' }}"><input type="checkbox" class="cb" @checked($allSel) data-mixed="{{ $nSel && ! $allSel ? '1' : '0' }}" wire:click="selectMany($event.target.checked)"><span>{{ $nSel ? "{$nSel} of {$ids->count()} PICs selected" : 'Select all PICs' }}</span>@unless ($nSel)<i>{{ $ids->count() }}</i>@endunless</label>
        @endif
    </div>
    @if ($mg && ($n = $this->selected->count()))
        <div class="bulk" role="region" aria-label="Bulk actions"><b>{{ $n }} selected</b>
            <button type="button" class="btn sm sec" wire:click="bulk('reset')"><x-ic name="key-round" />Reset password</button>
            <button type="button" class="btn sm sec" wire:click="bulk('unlock')"><x-ic name="lock-open" />Unlock</button>
            <button type="button" class="btn sm sec" wire:click="bulk('off')"><x-ic name="circle-slash" />Switch off</button>
            <button type="button" class="btn sm sec" wire:click="bulk('on')"><x-ic name="circle-check" />Switch on</button>
            <button type="button" class="btn sm sec end" wire:click="clearSelection"><x-ic name="x" />Clear selection</button>
        </div>
    @endif
    </section>

    @forelse ($list as $c)
        @php $camps = $this->campaignsOf($c); $brands = $c->brands; $pics = $c->contacts->filter->user; $picIds = $pics->pluck('user_id')->map(fn ($i) => (string) $i); @endphp
        <section class="card cl-card" wire:key="cl-{{ $c->id }}">
            <div class="cl-top2">
                <div class="cl-logo">{{ \Illuminate\Support\Str::of($c->name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</div>
                <div class="cl-id"><div class="cl-name"><h3>{{ $c->name }}</h3><span class="chip sm {{ $c->isActive() ? 'c-green' : 'c-gray' }}">{{ $c->status ?: 'Active' }}</span></div>
                    @if ($c->note)<div class="small muted">{{ $c->note }}</div>@endif</div>
                <div class="cl-stats"><div class="cl-stat"><b>{{ $brands->count() }}</b><span>{{ $brands->count() === 1 ? 'Brand' : 'Brands' }}</span></div><div class="cl-stat"><b>{{ $pics->count() }}</b><span>{{ $pics->count() === 1 ? 'PIC' : 'PICs' }}</span></div><div class="cl-stat"><b>{{ $camps->count() }}</b><span>{{ $camps->count() === 1 ? 'Campaign' : 'Campaigns' }}</span></div></div>
                @if ($mg)
                    <div class="cl-acts"><x-ib icon="pencil" tip="Edit client" tone="bd" wire:click="openClient({{ $c->id }})" />@if (! $c->isActive() && $del)<x-ib icon="trash-2" tip="Delete client for good" tone="bd dng" wire:click="openDeleteClient({{ $c->id }})" />@endif<button type="button" class="btn sm sec" wire:click="openPic({{ $c->id }})"><x-ic name="user-plus" />Add PIC</button></div>
                @endif
            </div>
            <div class="cl-info">
                <div><span class="cl-lbl">Account manager</span><div class="cl-person">@if ($am = $c->accountManager)<span class="av sm0" style="{{ $am->avatarStyle() }}">{{ $am->initials() }}</span>@else<span class="av sm0">?</span>@endif<span><b>{{ $am?->name ?? 'Not set' }}</b><span class="xs muted">Account manager</span></span></div></div>
                <div><span class="cl-lbl">Campaigns</span>@if ($camps->isNotEmpty())<div class="cl-brands">@foreach ($camps as $x)<a class="chip c-violet" href="{{ route('campaign', $x) }}">{{ $x->name }}</a>@endforeach</div>@else<span class="xs muted">None yet</span>@endif</div>
                <div><span class="cl-lbl">Brands</span><div class="cl-brands">
                    @foreach ($brands as $b)
                        @php $warn = $b->expiresSoon(); @endphp
                        <button type="button" class="chip c-blue brandchip" @if ($mg) wire:click="openDomains({{ $b->id }})" data-tip="Manage domains{{ $warn ? ' · a domain or SSL expires soon' : '' }}" @else disabled @endif>{{ $b->label() }}@if ($warn)<span class="warn-i"><x-ic name="triangle-alert" /></span>@endif<x-ic name="globe" /></button>
                    @endforeach
                    @if ($mg)<button type="button" class="btn sm sec" wire:click="openBrand({{ $c->id }})"><x-ic name="plus" />Add brand</button>@endif
                    @if ($brands->isEmpty() && ! $mg)<span class="xs muted">No brands yet</span>@endif
                </div></div>
            </div>
            <div class="scroll mcards"><table class="tbl pics mcards"><thead><tr>
                @if ($mg)<th class="cbcol">@if ($pics->isNotEmpty())<input type="checkbox" class="cb" aria-label="Select all PICs of {{ $c->name }}" @checked($picIds->diff($sel)->isEmpty()) wire:click="selectMany($event.target.checked, {{ $c->id }})">@endif</th>@endif
                <th>PIC</th><th>Username</th><th>Sign-in</th><th>Last sign-in</th>@if ($mg)<th>Actions</th>@endif
            </tr></thead><tbody>
                @forelse ($pics as $p)
                    @php $u = $p->user; [$tone, $sIcon, $sText] = Clients::state($u); $isSel = in_array((string) $u->id, $sel, true); $sub = collect([$p->title, $u->email])->filter()->implode(' · '); @endphp
                    <tr class="mrow {{ $isSel ? 'sel' : '' }}" wire:key="pic-{{ $u->id }}">
                        @if ($mg)<td class="cbcol"><input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="sel" aria-label="Select {{ $u->name }}"></td>@endif
                        <td><span class="who-c"><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span><b>{{ $u->name }}</b><small>{{ $sub }}</small></span></span></td>
                        <td class="mono small">{{ $u->username }}</td>
                        <td><span class="chip sm {{ $tone }}"><x-ic :name="$sIcon" />{{ $sText }}</span></td>
                        <td class="nowrap">@if ($u->last_login_at){{ $u->last_login_at->format('d/m/y') }}@else<span class="muted">Never</span>@endif</td>
                        @if ($mg)
                            <td><div class="tact">
                                @if ($u->locked_at)<button type="button" class="btn sm sec" wire:click="unlock({{ $u->id }})"><x-ic name="lock-open" />Unlock</button>@endif
                                <x-ib icon="pencil" tip="Edit PIC" wire:click="openPic({{ $c->id }}, {{ $u->id }})" />
                                <x-ib icon="key-round" tip="Reset password" wire:click="openReset({{ $u->id }})" />
                                @if (! $u->is_active && $del)<x-ib icon="trash-2" tip="Remove PIC for good" tone="dng" wire:click="openRemovePic({{ $u->id }})" />@endif
                            </div></td>
                        @endif
                        {{-- phones only: the same row as a card --}}
                        <td class="mc" colspan="{{ $mg ? 6 : 4 }}">
                            <div class="mc-top">
                                @if ($mg)<input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="sel" aria-label="Select {{ $u->name }}">@endif
                                <span class="mc-t"><b>{{ $u->name }}</b><small>{{ $u->username }}</small></span>
                                <span class="chip sm {{ $tone }}"><x-ic :name="$sIcon" />{{ $sText }}</span>
                            </div>
                            <div class="mc-mid">
                                <div class="mc-meta"><span>{{ $sub ?: '—' }}<br>Last sign-in: {{ $u->last_login_at?->format('d/m/y') ?? 'Never' }}</span></div>
                                <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>
                            </div>
                            @if ($mg)
                                <div class="mc-act"><span class="mc-grow"></span>
                                    @if ($u->locked_at)<button type="button" class="btn sm sec" wire:click="unlock({{ $u->id }})"><x-ic name="lock-open" />Unlock</button>@endif
                                    <x-ib icon="pencil" tip="Edit PIC" wire:click="openPic({{ $c->id }}, {{ $u->id }})" />
                                    <x-ib icon="key-round" tip="Reset password" wire:click="openReset({{ $u->id }})" />
                                    @if (! $u->is_active && $del)<x-ib icon="trash-2" tip="Remove PIC for good" tone="dng" wire:click="openRemovePic({{ $u->id }})" />@endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted small">No PICs yet.@if ($mg) Click Add PIC.@endif</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    @empty
        <div class="card"><div class="empty"><span class="big"><x-ic name="building-2" /></span><h3>{{ $total ? 'No client matches' : 'No clients yet' }}</h3><p class="muted small">{{ $total ? 'Try another search.' : 'Add your first client.' }}</p>
            @if ($mg && ! $total)<button type="button" class="btn" wire:click="openClient"><x-ic name="plus" />Add client</button>@endif</div></div>
    @endforelse

    {{-- ================= popups (mock openForm / confirmBox / renderBrand), centred ================= --}}
    @if ($modal)
        @php
            $client = $cid ? $this->clients->firstWhere('id', $cid) : null;
            $brand = $bid ? Brand::with('client')->find($bid) : null;
            $pic = $pid ? $this->pics->get($pid) : null;
            $noOutside = $modal === 'temps';
        @endphp
        <div class="overlay" id="overlay" wire:key="ov-cl-{{ $modal }}" x-data @unless ($noOutside) x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()" @endunless>

        @if ($modal === 'client')
            <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="saveClient" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic :name="$cid ? 'pencil' : 'building-2'" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $cid ? 'Edit client' : 'Add client' }}</h3>@if ($client)<div class="small muted">{{ $client->name }}</div>@endif</div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="fgrid">
                    <div class="full"><label for="f-name">Company name {!! $req !!}</label><input class="input" id="f-name" maxlength="150" autocomplete="off" wire:model="f.name" autofocus></div>
                    <div class="full"><label for="f-am">Account manager</label><select class="input" id="f-am" wire:model="f.am">
                        <option value="">Not set</option>
                        @foreach ($this->amOptions as $g => $people)
                            <optgroup label="{{ $g }}">@foreach ($people as $u)<option value="{{ $u->id }}">{{ $u->name }} · {{ \App\Models\User::levels()[$u->employee->level] ?? '' }}@if ($g !== 'Leadership') · {{ $g }}@endif</option>@endforeach</optgroup>
                        @endforeach
                    </select></div>
                    @if ($cid)
                        <div class="full"><label for="f-status">Status {!! $req !!}</label><select class="input" id="f-status" wire:model="f.status"><option value="Active">Active</option><option value="Inactive">Inactive (their PICs cannot sign in)</option></select>
                            <div class="xs muted" style="margin-top:4px">Switch a client to Inactive first. Only an inactive client can be deleted.</div></div>
                    @endif
                    <div class="full"><label for="f-note">Note</label><textarea class="input" id="f-note" rows="3" maxlength="2000" wire:model="f.note"></textarea></div>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $cid ? 'Save' : 'Add client' }}</button></div>
            </form>

        @elseif ($modal === 'del-client' && $client)
            <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="deleteClient" novalidate>
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="trash-2" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Delete the client for good</h3><div class="small muted">{{ $client->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="fgrid">
                    <div class="note full"><x-ic name="info" /><span>This cannot be undone. {{ $client->name }} is removed with its {{ $client->brands->count() }} {{ $client->brands->count() === 1 ? 'brand' : 'brands' }} and {{ $client->contacts->count() }} {{ $client->contacts->count() === 1 ? 'PIC' : 'PICs' }} (they can no longer sign in). The Audit log keeps the record.</span></div>
                    <div class="full"><label for="f-confirm">Type the company name to confirm {!! $req !!}</label><input class="input" id="f-confirm" autocomplete="off" placeholder="{{ $client->name }}" wire:model="f.confirm"></div>
                    <div class="full"><label for="f-reason">Reason {!! $req !!}</label><textarea class="input" id="f-reason" rows="3" maxlength="500" wire:model="f.reason"></textarea></div>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="trash-2" />Delete client</button></div>
            </form>

        @elseif ($modal === 'brand')
            <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="saveBrand" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic name="store" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $brand ? 'Edit brand' : 'Add brand · '.$client?->name }}</h3>@if ($brand)<div class="small muted">{{ $brand->label() }}</div>@endif</div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="fgrid">
                    <div><label for="f-brand">Brand {!! $req !!}</label><input class="input" id="f-brand" maxlength="60" autocomplete="off" placeholder="e.g. EU9" wire:model="f.brand" autofocus></div>
                    <div><label for="f-region">Region {!! $req !!}</label><select class="input" id="f-region" wire:model="f.region">@foreach (Brand::REGIONS as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select></div>
                    @if ($brand)
                        <div class="full"><label for="f-client">Client {!! $req !!}</label><select class="input" id="f-client" wire:model="f.client">@foreach ($this->clients as $x)<option value="{{ $x->id }}">{{ $x->name }}</option>@endforeach</select></div>
                    @else
                        <div class="full"><label for="f-site">Website</label><input class="input" id="f-site" autocomplete="off" placeholder="brand.example" wire:model="f.site"></div>
                        <div class="note full"><x-ic name="info" /><span>The same brand can run in several regions, each for a different client.</span></div>
                    @endif
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $brand ? 'Save' : 'Add brand' }}</button></div>
            </form>

        @elseif ($modal === 'domains' && $brand)
            <div class="modal xl dom-m" role="dialog" aria-modal="true" aria-labelledby="m-title">
                <div class="modal-h"><span class="modal-ico"><x-ic name="globe" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $brand->label() }} · domains</h3><div class="small muted">{{ $brand->client->name }}. Live site links for this brand must be on one of these domains.</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="np-body"><div class="dom-w"><table class="tbl mini dom"><colgroup><col style="width:25%"><col style="width:14%"><col style="width:8%"><col style="width:17%"><col style="width:17%"><col style="width:14%"><col style="width:5%"></colgroup>
                    <thead><tr><th>Domain</th><th>Use</th><th>Primary</th><th>Domain expires</th><th>SSL expires</th><th>Registrar</th><th></th></tr></thead><tbody>
                    @forelse ($rows as $i => $r)
                        @php $soon = fn ($d) => $d !== '' && strtotime($d) && today()->diffInDays(\Illuminate\Support\Carbon::parse($d), false) <= 30; @endphp
                        <tr wire:key="dom-{{ $i }}-{{ count($rows) }}">
                            <td><input class="input" placeholder="brand.com" aria-label="Domain" autocomplete="off" wire:model="rows.{{ $i }}.d"></td>
                            <td><select class="input" aria-label="Use" wire:model="rows.{{ $i }}.type">@foreach (BrandDomain::TYPES as $t)<option>{{ $t }}</option>@endforeach</select></td>
                            <td class="c"><input type="radio" name="bd-p" aria-label="Primary live domain" value="{{ $i }}" wire:model="primary"></td>
                            <td><input class="input" type="date" aria-label="Domain expires" wire:model="rows.{{ $i }}.expires">@if ($soon($r['expires']))<div class="xs" style="color:var(--amber)">Expires soon</div>@endif</td>
                            <td><input class="input" type="date" aria-label="SSL expires" wire:model="rows.{{ $i }}.ssl">@if ($soon($r['ssl']))<div class="xs" style="color:var(--amber)">Renew SSL soon</div>@endif</td>
                            <td><input class="input" aria-label="Registrar" maxlength="100" wire:model="rows.{{ $i }}.registrar"></td>
                            <td><x-ib icon="trash-2" tip="Remove" wire:click="removeDomain({{ $i }})" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted small">No domains yet.</td></tr>
                    @endforelse
                    </tbody></table></div>
                    <button type="button" class="btn sm sec" style="align-self:flex-start" wire:click="addDomain"><x-ic name="plus" />Add domain</button>
                    <p class="xs muted">Enter the domain only (no https://). Subdomains such as events.brand.com are covered by brand.com.</p>
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f">
                    <button type="button" class="btn sec" @unless ($del) style="margin-right:auto" @endunless wire:click="editBrandFromDomains"><x-ic name="pencil" />Edit brand</button>
                    @if ($del)<button type="button" class="btn sec" style="margin-right:auto;color:var(--red)" wire:click="openRemoveBrand"><x-ic name="trash-2" />Remove brand</button>@endif
                    <button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button>
                    <button type="button" class="btn" wire:click="saveDomains" wire:loading.attr="disabled"><x-ic name="check" />Save domains</button>
                </div>
            </div>

        @elseif ($modal === 'pic')
            <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="savePic" novalidate>
                <div class="modal-h"><span class="modal-ico"><x-ic :name="$pic ? 'pencil' : 'user-plus'" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $pic ? 'Edit PIC' : 'Add PIC · '.$client?->name }}</h3>@if ($pic)<div class="small muted">{{ $pic['u']->name }} · {{ $pic['c']->name }}</div>@endif</div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="fgrid">
                    <div><label for="f-pname">Name {!! $req !!}</label><input class="input" id="f-pname" maxlength="80" autocomplete="off" wire:model="f.name" autofocus></div>
                    <div><label for="f-title">Job title</label><input class="input" id="f-title" maxlength="80" autocomplete="off" wire:model="f.title"></div>
                    @if ($pic)
                        <div class="full"><label for="f-email">Email (optional)</label><input class="input" id="f-email" type="email" autocomplete="off" placeholder="name@company.com" wire:model="f.email"><x-email-check for="f-email" /></div>
                        <div class="note full"><x-ic name="info" /><span>Username {{ $pic['u']->username }} cannot be changed. Use "Reset password" if they forget their password.</span></div>
                    @else
                        <div class="full"><label for="f-username">Username {!! $req !!}</label><input class="input" id="f-username" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="e.g. company.firstname" wire:model="f.username">
                            <div class="xs muted" style="margin-top:4px">Can't be changed later: lowercase letters, numbers, dots and dashes.</div></div>
                        <div class="note full"><x-ic name="info" /><span>They get a 6-digit PIN, shown once after you press Add PIC. It is valid for 7 days; they choose their own password at the first sign-in.</span></div>
                    @endif
                </div>
                @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />{{ $pic ? 'Save' : 'Add PIC' }}</button></div>
            </form>

        @elseif ($modal === 'brand-used' && $brand)
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title">
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="circle-alert" /></span><h3 id="m-title">{{ $brand->label() }} is used in a campaign</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b">Remove it from the campaign first, then it can be removed here.</div>
                <div class="modal-f"><button type="button" class="btn" wire:click="closeModal"><x-ic name="check" />OK</button></div>
            </div>
        @elseif (in_array($modal, ['rm-brand', 'rm-pic', 'reset', 'bulk-reset', 'bulk-off'], true))
            @php
                $n = $this->selected->count();
                [$ico, $tone, $title, $body, $ok, $okIco, $okCls, $submit] = match ($modal) {
                    'rm-brand' => ['trash-2', 'bad', 'Remove '.$brand?->label().'?', 'The brand and its '.($brand?->domains()->count() ?? 0).' '.(($brand?->domains()->count() ?? 0) === 1 ? 'domain' : 'domains').' are removed from '.$brand?->client?->name.'. This cannot be undone.', 'Remove brand', 'trash-2', 'danger', 'removeBrand'],
                    'rm-pic' => ['user-x', 'bad', 'Remove '.$pic['u']->name.'?', $pic['u']->name."'s account is deleted for good. It can no longer sign in for ".$pic['c']->name.'.', 'Remove PIC', 'trash-2', 'danger', 'removePic'],
                    'reset' => ['key-round', '', 'Reset '.$pic['u']->name."'s password?", 'Their current password stops working now and every device they are signed in on is signed out. You get a new 6-digit PIN to send to them (valid 7 days); they must choose their own password at the next sign-in.', 'Reset password', 'key-round', '', 'resetPassword'],
                    'bulk-reset' => ['key-round', '', "Reset {$n} ".($n > 1 ? 'passwords' : 'password').'?', 'Their current passwords stop working now. You get a new 6-digit PIN for each (valid 7 days); they must choose their own password at the next sign-in.', 'Reset', 'key-round', '', "runBulk('reset')"],
                    'bulk-off' => ['circle-slash', 'bad', "Switch off {$n} ".($n > 1 ? 'PICs' : 'PIC').'?', "They can't sign in until switched back on, and every device they are signed in on is signed out now. Nothing is deleted.", 'Switch off', 'circle-slash', 'danger', "runBulk('off')"],
                };
            @endphp
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $submit }}" novalidate>
                <div class="modal-h"><span class="modal-ico {{ $tone }}"><x-ic :name="$ico" /></span><h3 id="m-title">{{ $title }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b" id="m-body">{{ $body }}</div>
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn {{ $okCls }}" wire:loading.attr="disabled"><x-ic :name="$okIco" />{{ $ok }}</button></div>
            </form>

        @elseif ($modal === 'temps' && $temps)
            {{-- temporary passwords: shown once; the overlay does not close by clicking outside --}}
            @php $nT = count($temps); @endphp
            <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title">
                <div class="modal-h"><span class="modal-ico"><x-ic name="key-round" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $nT === 1 ? $temps[0][0].' can sign in now' : $nT.' PICs can sign in now' }}</h3><div class="small muted">Send each PIN to them privately (WhatsApp or email). It is shown only once and is valid for 7 days; at the first sign-in they choose their own password at Client sign-in.</div></div></div>
                <div class="scroll"><table class="tbl mini"><thead><tr><th>PIC</th><th>Username</th><th>PIN (7 days)</th></tr></thead><tbody>
                    @foreach ($temps as [$name, $username, $pw, $cn])<tr><td>{{ $name }}<div class="xs muted">{{ $cn }}</div></td><td><b>{{ $username }}</b></td><td class="mono tpw">{{ $pw }}</td></tr>@endforeach
                </tbody></table></div>
                <textarea id="cl-pw" class="sr-only" aria-hidden="true" tabindex="-1" readonly>{{ collect($temps)->map(fn ($t) => implode("\t", array_slice($t, 0, 3)))->implode("\n") }}</textarea>
                <x-temp-password-foot copy="cl-pw" close="closeModal" :many="$nT > 1" reset="Clients (the PIC's key button)" />
            </div>
        @endif
        </div>
    @endif
</div>
