{{-- New campaign wizard — same markup and classes as the mock (js/campaign-new.js renderWiz / wizDetails / wizBrands / wizFeatures / wizGrid / wizReview). --}}
@php
    use App\Livewire\NewCampaign as NC;
    $req = '<b class="req">*</b>';
@endphp
<div>
@if ($open)
    <div class="overlay" id="overlay" wire:key="ov-wz" x-data="{ dirty: false, ask: false, tryClose() { if (this.dirty) { this.ask = true } else { $wire.close() } } }" x-on:mousedown.self="tryClose()" x-on:keydown.escape.window="tryClose()">
        <div class="modal xl" role="dialog" aria-modal="true" aria-labelledby="wz-title" x-on:input="dirty = true" x-on:change="dirty = true">
            <div class="modal-h"><span class="modal-ico"><x-ic name="sparkles" /></span><h3 id="wz-title">New campaign · step {{ $step + 1 }} of {{ count(NC::STEPS) }}</h3><x-ib icon="x" tip="Close" x-on:click="tryClose()" /></div>
            <ol class="wz-steps">@foreach (NC::STEPS as $i => $s)<li class="{{ $i < $step ? 'done' : ($i === $step ? 'now' : '') }}"><span>@if ($i < $step)<x-ic name="check" />@else{{ $i + 1 }}@endif</span>{{ $s }}</li>@endforeach</ol>
            <div class="np-body">
            @if ($step === 0)
                <div class="fgrid">
                    <div class="full"><label for="wz-n">Campaign name {!! $req !!}</label><input class="input" id="wz-n" maxlength="150" placeholder="e.g. Lunar New Year 2027" wire:model="f.name" autofocus></div>
                    <div class="full"><label for="wz-d">Short description</label><textarea class="input desc" id="wz-d" maxlength="2000" placeholder="What is it for?" wire:model="f.desc"></textarea></div>
                    <div><label for="wz-s">Starts</label><input class="input" id="wz-s" type="date" wire:model="f.start"></div>
                    <div><label for="wz-e">Ends</label><input class="input" id="wz-e" type="date" wire:model="f.end"></div>
                </div>
                <div class="sec-h"><x-ic name="users" />People &amp; roles {!! $req !!}</div>
                @include('livewire.partials.roles-picker', ['people' => $this->people, 'roles' => $roles, 'pin' => $pin])
                <div class="sec-h"><x-ic name="file-text" />Requirements</div>
                <p class="xs muted" style="margin-top:-6px">What the team needs to start: designs, briefs, banners, terms. Add a link (e.g. Figma) or upload a file. Same as New project.</p>
                @if ($reqs)
                    <div class="req-list">@foreach ($reqs as $i => $r)<div class="req-row" wire:key="wq-{{ $i }}-{{ count($reqs) }}"><span class="req-ic"><x-ic :name="$r['kind'] === 'link' ? 'link' : 'file'" /></span><div class="req-txt">@if ($r['note'])<b>{{ $r['note'] }}</b>@endif @if ($r['kind'] === 'link')<a class="link small" href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer">{{ $r['url'] }}</a>@else<span class="small muted">{{ $r['name'] }}</span>@endif</div><x-ib icon="x" tip="Remove" wire:click="removeReq({{ $i }})" /></div>@endforeach</div>
                @endif
                <div class="req-add">@include('livewire.partials.req-form')
                    @if ($rqErr)<div class="err" role="alert">{{ $rqErr }}</div>@endif
                    <button type="button" class="btn sm sec" wire:click="addReq" wire:loading.attr="disabled" wire:target="rqFile,addReq"><x-ic name="plus" />Add to requirements</button></div>

            @elseif ($step === 1)
                <div class="sec-h"><x-ic name="users-round" />Team Members</div>
                <p class="xs muted" style="margin-top:-6px">Optional. Pick the people from your PICs' teams who work on this campaign.</p>
                @if ($this->picTeams->isEmpty())
                    <div class="ov-empty">The PICs you chose have no team members to add. Press Next to continue, or Back to choose other PICs.</div>
                @endif
                @if ($this->picTeams->isNotEmpty())
                    @php $team = $this->picTeams->flatMap(fn ($g) => $g['people'])->unique('id')->values(); $picNames = $this->picTeams->flatMap(fn ($g) => $g['pics'])->unique('id')->pluck('name')->implode(', '); @endphp
                    <div class="tmg" x-data="{ sel: $wire.entangle('roles.members'), q: '', ids: @js($team->pluck('id')->map(fn ($i) => (string) $i)->all()),
                            has(id) { return this.sel.includes(id) }, toggle(id) { this.sel = this.has(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
                            all() { this.sel = [...new Set([...this.sel, ...this.ids])] }, none() { this.sel = this.sel.filter(x => ! this.ids.includes(x)) }, n() { return this.ids.filter(i => this.sel.includes(i)).length } }">
                        <div class="tmg-bar">
                            <div><b x-text="n() + ' of {{ $team->count() }} selected'"></b><div class="xs muted">Team of {{ $picNames }}. Click a person to add or remove.</div></div>
                            <div class="tmg-act"><button type="button" class="btn sm sec" x-on:click="all()"><x-ic name="check" />Select All</button><button type="button" class="btn sm sec" x-on:click="none()"><x-ic name="x" />Clear</button></div>
                        </div>
                        @if ($team->count() > 8)<div class="search sm"><x-ic name="search" /><input placeholder="Search people" aria-label="Search people" x-model="q" autocomplete="off"></div>@endif
                        <div class="tmg-grid">
                            @foreach ($team as $u)
                                <button type="button" class="tmg-card" :class="{ on: has('{{ $u->id }}') }" :aria-pressed="has('{{ $u->id }}')" data-k="{{ mb_strtolower($u->name.' '.\App\Support\WorkPeople::line($u)) }}"
                                    x-show="! q || $el.dataset.k.includes(q.toLowerCase().trim())" x-on:click="toggle('{{ $u->id }}')" wire:key="tm-{{ $u->id }}">
                                    <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>
                                    <span class="tmg-who"><b>{{ $u->name }}</b><small>{{ \App\Support\WorkPeople::line($u) }}</small></span>
                                    <span class="tmg-k"><x-ic name="check" /></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            @elseif ($step === 2)
                <p class="small muted">Tick every brand taking part. Brands can belong to different clients; each client only ever sees their own.</p>
                @foreach ($this->clientsWithBrands() as [$cl, $bs])
                    <div class="wz-client" wire:key="wzc-{{ $cl->id }}"><div class="wz-ch">{{ $cl->name }}</div><div class="wz-chips">
                        @foreach ($bs as $b)@php $on = in_array((string) $b->id, $markets, true); @endphp<label class="check-row {{ $on ? 'on' : '' }}"><input type="checkbox" @checked($on) wire:click="toggleBrand('{{ $b->id }}', $event.target.checked)">{{ $b->label() }}</label>@endforeach
                    </div></div>
                @endforeach
                <div class="wz-bd">
                    <div class="wz-bd-h"><b>Deadline for each brand</b>@if (count($markets) > 1)<button type="button" class="btn sm sec" wire:click="sameDates"><x-ic name="copy" />Use the first brand's deadline for all</button>@endif</div>
                    @if ($markets)
                        <div class="scroll"><table class="tbl mini"><thead><tr><th>Brand</th><th>Deadline</th></tr></thead><tbody>
                            @foreach ($markets as $bid)@php $b = $this->brands->firstWhere('id', (int) $bid); @endphp
                                <tr wire:key="wzd-{{ $bid }}"><td><b>{{ $b?->label() }}</b><div class="xs muted">{{ $b?->client?->name }}</div></td>
                                    <td><div class="dt"><input class="input" type="date" aria-label="{{ $b?->label() }} deadline date" wire:model="mdates.{{ $bid }}.dd"><input class="input" type="time" aria-label="deadline time" wire:model="mdates.{{ $bid }}.dt"></div></td></tr>
                            @endforeach
                        </tbody></table></div>
                    @else<p class="xs muted">Tick a brand above to set its deadline.</p>@endif
                    <p class="xs muted">The deadline is when everything for that brand must be ready. Each feature gets its own go-live date in step 4.</p>
                </div>

            @elseif ($step === 3)
                <p class="small muted">Pick the features. You'll choose which brand gets which in the next step.</p>
                <div class="wz-chips">@foreach ($this->library as $n)@php $on = in_array($n, $feats, true); @endphp<label class="check-row {{ $on ? 'on' : '' }}" wire:key="wzf-{{ NC::fkey($n) }}"><input type="checkbox" @checked($on) wire:click="toggleFeat(@js($n), $event.target.checked)">{{ $n }}@if (in_array($n, $extra, true))<span class="chip sm {{ in_array($n, $keep, true) ? 'c-green' : 'c-amber' }}">{{ in_array($n, $keep, true) ? 'Kept' : 'This campaign only' }}</span>@endif</label>@endforeach</div>
                <div class="wz-add"><input class="input" id="wz-new" maxlength="100" placeholder="Something new? Type its name" wire:model="newFeat" wire:keydown.enter.prevent="addFeat"><button type="button" class="btn sec" wire:click="addFeat"><x-ic name="plus" />Add</button></div>
                @if ($ask !== '')<div class="wz-ask"><x-ic name="circle-help" /><span><b>“{{ $ask }}”</b> is new. Keep it in the feature list for future campaigns?</span>
                    <button type="button" class="btn sm" wire:click="keepFeat(true)"><x-ic name="bookmark-plus" />Keep it</button><button type="button" class="btn sm sec" wire:click="keepFeat(false)">Only this campaign</button></div>@endif

            @elseif ($step === 4)
                <p class="small muted">Tick the brands that get each feature and give each feature its go-live. You can change any of it later.</p>
                <div class="scroll"><table class="tbl mini wz-grid"><thead><tr><th>Feature</th>@foreach ($markets as $bid)<th class="c">{{ $this->brands->firstWhere('id', (int) $bid)?->label() }}</th>@endforeach<th>Go-live {!! $req !!}</th></tr></thead><tbody>
                    @foreach ($feats as $ft)@php $k = NC::fkey($ft); @endphp
                        <tr wire:key="wzg-{{ $k }}"><td><b>{{ $ft }}</b><div><button type="button" class="link xs" wire:click="rowAll(@js($ft))">Tick all / none</button></div></td>
                            @foreach ($markets as $bid)<td class="c"><input type="checkbox" class="cb" aria-label="{{ $ft }} for {{ $this->brands->firstWhere('id', (int) $bid)?->label() }}" @checked($this->isPicked($ft, $bid)) wire:click="setPick(@js($ft), '{{ $bid }}', $event.target.checked)"></td>@endforeach
                            <td><div class="dt"><input class="input" type="date" aria-label="{{ $ft }} go-live date" wire:model="dates.{{ $k }}.d"><input class="input" type="time" aria-label="go-live time" value="10:00" wire:model="dates.{{ $k }}.t"></div></td></tr>
                    @endforeach
                </tbody></table></div>

            @else
                @php
                    $T = $this->tasks(); $n = collect($T)->sum(fn ($x) => count($x[1]));
                    $bl = fn ($bid) => $this->brands->firstWhere('id', (int) $bid);
                    $cls = collect($markets)->map(fn ($b) => $bl($b)?->client?->name)->filter()->unique()->implode(', ');
                    $chosen = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers']))->unique();
                    $pmName = $this->people->firstWhere('id', (int) ($roles['pms'][0] ?? 0))?->name;   // the owner "Project manager" is the first PM chosen: show who
                    $owners = collect([['id' => 'pm', 'label' => $pmName ? $pmName.' · Project manager' : 'Project manager (choose one in People & roles)', 'group' => 'Role'], ['id' => 'ext', 'label' => 'External / client', 'group' => 'Role']])
            ->concat($this->people->filter(fn ($u) => $chosen->contains((string) $u->id))->map(fn ($u) => ['id' => (string) $u->id, 'label' => $u->name.' · '.\App\Support\WorkPeople::line($u), 'group' => 'Project team']))
            ->concat($this->people->reject(fn ($u) => $u->employee?->is_partner || $chosen->contains((string) $u->id))->map(fn ($u) => ['id' => (string) $u->id, 'label' => $u->name.' · '.\App\Support\WorkPeople::line($u), 'group' => $u->employee?->department?->name ?: 'Staff']))->values()->all();
                    $fmtDT = fn ($s) => $s ? date('d/m/y H:i', strtotime($s)) : '—';
                    $md = collect($markets)->filter(fn ($b) => ($mdates[$b]['ld'] ?? '') !== '' || ($mdates[$b]['dd'] ?? '') !== '');
                @endphp
                <div class="review">
                    <div><span class="k">Campaign</span><b>{{ $f['name'] }}</b></div>
                    <div><span class="k">Dates</span><b>{{ $f['start'] ? date('d/m/y', strtotime($f['start'])) : '—' }} → {{ $f['end'] ? date('d/m/y', strtotime($f['end'])) : '—' }}</b></div>
                    @foreach ([['pms', 'Project managers'], ['pics', 'PICs'], ['designers', 'Designers'], ['members', 'Members']] as [$k, $l])@if ($roles[$k])<div><span class="k">{{ $l }}</span><b>{{ $this->people->whereIn('id', array_map('intval', $roles[$k]))->pluck('name')->implode(', ') }}</b></div>@endif @endforeach
                    <div><span class="k">Clients</span><b>{{ $cls }}</b></div>
                    @if ($md->isNotEmpty())<div class="full"><span class="k">Brand dates</span>@foreach ($md as $b)<div class="small">{{ $bl($b)?->label() }} · go-live <b>{{ ($mdates[$b]['ld'] ?? '') !== '' ? $fmtDT($mdates[$b]['ld'].' '.$mdates[$b]['lt']) : '—' }}</b> · deadline <b>{{ ($mdates[$b]['dd'] ?? '') !== '' ? $fmtDT($mdates[$b]['dd'].' '.$mdates[$b]['dt']) : '—' }}</b></div>@endforeach</div>@endif
                </div>
                <p class="small" style="margin-top:6px"><b>{{ count($T) }}</b> {{ count($T) === 1 ? 'feature' : 'features' }} and <b>{{ $n }}</b> brand {{ $n === 1 ? 'task' : 'tasks' }} will be created:</p>
                <ul class="wz-list">@foreach ($T as [$ft, $ms])<li><b>{{ $ft }}</b> · {{ collect($ms)->map(fn ($b) => $bl($b)?->label())->implode(', ') }}@if ($g = $this->featureGoLive($ft)) · go-live {{ $fmtDT($g) }}@endif @if (in_array($ft, $extra, true) && ! in_array($ft, $keep, true)) <span class="chip sm c-amber">this campaign only</span>@endif</li>@endforeach</ul>
                <div class="note"><x-ic name="lightbulb" /><span><b>What happens next:</b> the project manager is told. Open each box on the campaign grid to assign people and share the requirements form with the client.</span></div>
                <div class="sec-h"><x-ic name="clipboard-list" />Prerequisites to prepare <span class="xs muted" style="font-weight:500">optional</span></div>
                <div class="pre">
                    <div class="pre-head"><span>Item</span><span>Owner</span><span>Due</span><span></span></div>
                    <div class="pre-rows">@foreach ($pre as $i => $r)
                        <div class="pre-row" wire:key="wzp-{{ $i }}-{{ count($pre) }}">
                            <input class="input" maxlength="150" placeholder="What needs to be ready?" aria-label="Item" wire:model="pre.{{ $i }}.item">
                            <x-pick id="wzp-own-{{ $i }}" :options="$owners" model="pre.{{ $i }}.owner" placeholder="Choose the owner" wire:key="wzp-own-{{ $i }}-{{ count($pre) }}-{{ md5(json_encode($roles)) }}" />
                            <input class="input" type="date" aria-label="Due" wire:model="pre.{{ $i }}.due">
                            <x-ib icon="x" tip="Remove" wire:click="removePre({{ $i }})" /></div>@endforeach</div>
                    <div class="pre-add"><span class="pre-lbl">Quick add</span>@foreach ($this->preChips as $item)<button type="button" class="chip c-gray tpl-chip" wire:click="addPre(@js($item))">{{ $item }}</button>@endforeach
                        <button type="button" class="chip c-blue tpl-chip custom" wire:click="addPre('')"><x-ic name="plus" />Custom Item</button></div>
                    <p class="xs muted">Leave the due date empty to use 3 days after the start. Owners can be changed later on the campaign page.</p>
                </div>
            @endif
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="discard" x-show="ask" x-cloak><x-ic name="triangle-alert" /><span>You have unsaved changes. Close and lose them?</span>
                <button type="button" class="btn sm sec" x-on:click="ask = false">Keep editing</button><button type="button" class="btn sm danger" wire:click="close">Discard</button></div>
            <div class="modal-f">
                @if ($step)<button type="button" class="btn sec" style="margin-right:auto" wire:click="go(-1)"><x-ic name="arrow-left" />Back</button>@endif
                <button type="button" class="btn sec" x-on:click="tryClose()"><x-ic name="x" />Cancel</button>
                @if ($step < 5)<button type="button" class="btn" wire:click="go(1)">Next<x-ic name="arrow-right" /></button>
                @else<button type="button" class="btn" wire:click="create" wire:loading.attr="disabled"><x-ic name="check" />Create campaign</button>@endif
            </div>
        </div>
    </div>
@endif
</div>
