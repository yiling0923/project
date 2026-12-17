{{--
    New project popup — same markup and classes as the mock (js/project-new.js newProject / rolesPicker / preRowHtml / reqFormHtml).
--}}
@php
    use App\Support\WorkPeople;
    $req = '<b class="req">*</b>';
@endphp
<div>
@if ($open)
    @php
        [$dur, $durBad] = $this->duration();
        $chosen = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers']))->unique();
        $pmName = $this->people->firstWhere('id', (int) ($roles['pms'][0] ?? 0))?->name;   // the owner "Project manager" is the first PM chosen: show who
        $ownerOpts = collect([['id' => 'pm', 'label' => $pmName ? $pmName.' · Project manager' : 'Project manager (choose one in People & roles)', 'group' => 'Role'], ['id' => 'ext', 'label' => 'External / client', 'group' => 'Role']])
            ->concat($this->people->filter(fn ($u) => $chosen->contains((string) $u->id))->map(fn ($u) => ['id' => (string) $u->id, 'label' => $u->name.' · '.\App\Support\WorkPeople::line($u), 'group' => 'Project team']))
            ->concat($this->people->reject(fn ($u) => $u->employee?->is_partner || $chosen->contains((string) $u->id))->map(fn ($u) => ['id' => (string) $u->id, 'label' => $u->name.' · '.\App\Support\WorkPeople::line($u), 'group' => $u->employee?->department?->name ?: 'Staff']))->values()->all();
    @endphp
    <div class="overlay" id="overlay" wire:key="ov-np" x-data="{ dirty: false, ask: false, tryClose() { if (this.dirty) { this.ask = true; this.$nextTick(() => this.$refs.discard?.scrollIntoView({ block: 'nearest' })) } else { $wire.close() } } }"
        x-on:mousedown.self="tryClose()" x-on:keydown.escape.window="tryClose()">
        <form class="modal xl" role="dialog" aria-modal="true" aria-labelledby="np-title" wire:submit="submit" x-on:input="dirty = true" x-on:change="dirty = true" novalidate>
            <div class="modal-h"><span class="modal-ico"><x-ic name="folder-plus" /></span><div style="flex:1;min-width:0"><h3 id="np-title" style="padding-top:0">New project</h3>
                <div class="small muted">The project starts by itself as soon as it is created.</div></div><x-ib icon="x" tip="Close" x-on:click="tryClose()" /></div>
            <ol class="np-steps" aria-label="Steps">
                @foreach (\App\Livewire\NewProject::STEPS as $n => $label)
                    <li class="go {{ $step === $n + 1 ? 'now' : ($step > $n + 1 ? 'done' : '') }}" role="button" tabindex="0" wire:click="goTo({{ $n + 1 }})" x-on:keydown.enter="$wire.goTo({{ $n + 1 }})"@if ($step === $n + 1) aria-current="step"@endif><span class="n">{!! $step > $n + 1 ? '&#10003;' : $n + 1 !!}</span><span class="t">{{ $label }}</span></li>
                    @if (! $loop->last)<li class="cn {{ $step > $n + 1 ? 'd' : '' }}" aria-hidden="true"></li>@endif
                @endforeach
            </ol>
            <div class="np-body">
                @if ($step === 1)
                <div class="fgrid g3">
                    <div style="grid-column:span 2"><label for="np-n">Project Name {!! $req !!}</label><input class="input" id="np-n" maxlength="150" placeholder="e.g. Clinic Booking Platform" autocomplete="off" wire:model="f.name" autofocus></div>
                    <div><label for="np-c">Company</label>
                        <div class="cs cs-combo" x-data="combo(@js(array_values(array_merge(['Internal'], $this->clients->all()))), $wire.entangle('f.client'))">
                            <div class="cs-b" x-ref="btn" :aria-expanded="open">
                                <input class="cs-in" id="np-c" x-ref="inp" x-model="val" maxlength="150" placeholder="Company name or Internal" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="open" x-on:focus="show()" x-on:input="show()" x-on:keydown="key($event)">
                                <svg class="cs-c" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" x-on:mousedown.prevent="toggle()"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                            <template x-teleport="body">
                                <div class="cs-p" role="listbox" tabindex="-1" x-show="open" x-init="panelEl = $el" :style="pos" style="display:none">
                                    <div class="cs-list" @mousedown.prevent>
                                        <template x-for="(o, i) in vis" :key="o">
                                            <div class="cs-o" role="option" :class="{ act: i === act, on: o === val }" :aria-selected="o === val" @click="pick(o)" @mousemove="act = i">
                                                <span class="cs-tx"><b x-text="o"></b></span>
                                                <svg x-show="o === val" class="cs-k" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                            </div>
                                        </template>
                                        <div class="cs-e" x-show="!vis.length">Not in the list. It will be used as you typed it.</div>
                                    </div>
                                </div>
                            </template>
                        </div></div>
                </div>
                <div class="fgrid g3">
                    <div><label for="np-s">Start {!! $req !!}</label><input class="input" id="np-s" type="date" wire:model.live="f.start"></div>
                    <div><label for="np-e">Deadline {!! $req !!}</label><input class="input" id="np-e" type="date" min="{{ today()->toDateString() }}" wire:model.live="f.end"></div>
                    <div><label>Duration</label><div class="np-dur {{ $durBad ? 'bad' : '' }}" aria-live="polite">{{ $dur }}</div></div>
                </div>
                <div><label for="np-d">Description</label><textarea class="input desc" id="np-d" maxlength="5000" placeholder="Scope, goals, what done looks like" wire:model="f.desc"></textarea></div>

                <div class="fgrid">
                    <div><label for="np-p">Priority {!! $req !!}</label><select class="input" id="np-p" wire:model="f.pri">@foreach (\App\Livewire\WorkList::PRIORITIES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                        <div class="xs muted" style="margin-top:4px">Urgent projects are shown first.</div></div>
                    <div><label for="np-t">Project template (optional)</label><select class="input" id="np-t" wire:model="f.tpl">
                        <option value="">No template, I will plan it myself</option>@foreach ($this->templates as $t)<option value="{{ $t->id }}">{{ $t->name }} · {{ count($t->milestones) }} milestones</option>@endforeach</select>
                        <div class="xs muted" style="margin-top:4px">Its milestones are added when you create the project. You can edit them, and add the tasks yourself.</div></div>
                </div>

                @endif

                @if ($step === 2)
                {{-- People & roles (mock rolesPicker): one list, tick PM / PIC / Design --}}
                <div class="sec-h"><x-ic name="users" />People &amp; Roles {!! $req !!}</div>
                @include('livewire.partials.roles-picker', ['people' => $this->people, 'roles' => $roles, 'pin' => $pin])

                <p class="xs muted">You can pick more than one Project Manager, PIC and Designer. Next, you choose from the PIC's team who works on the project.</p>
                @endif

                @if ($step === 3)
                @php
                    $skip = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers']));
                    $team = \App\Support\WorkPeople::workers()->filter(fn ($u) => in_array((string) $u->id, $this->autoTeam, true) && ! $skip->contains((string) $u->id))->values();
                    $picNames = $this->people->filter(fn ($u) => in_array((string) $u->id, array_map('strval', $roles['pics']), true))->pluck('name')->implode(', ');
                @endphp
                <div class="sec-h"><x-ic name="users-round" />Team Members</div>
                @if ($team->isEmpty())
                    <div class="ov-empty">The PIC you chose has no team yet. Press Next to continue, or Back to choose another PIC.</div>
                @else
                <div class="tmg" x-data="{ sel: $wire.entangle('members'), q: '', ids: @js($team->pluck('id')->map(fn ($i) => (string) $i)->all()),
                        has(id) { return this.sel.includes(id) }, toggle(id) { this.sel = this.has(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
                        all() { this.sel = [...this.ids] }, none() { this.sel = [] }, n() { return this.ids.filter(i => this.sel.includes(i)).length } }">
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
                @endif

                @if ($step === 4)
                {{-- Prerequisites to prepare (mock preRowHtml) --}}
                <div class="sec-h"><x-ic name="clipboard-list" />Prerequisites to Prepare</div>
                <p class="xs muted" style="margin-top:-6px">The project can start any time, it does not wait for these. They must all be Done before the project moves to Testing.</p>
                @php $t0 = strtotime((string) ($f['start'] ?? '').' +3 days'); $due0 = $t0 ? date('Y-m-d', $t0) : today()->addDays(3)->toDateString(); @endphp
                <div class="pre" x-data="{ pre: $wire.entangle('pre'), due0: @js($due0), add(item) { this.pre = [...this.pre, { item: item, owner: 'pm', due: this.due0 }] }, remove(i) { this.pre = this.pre.filter((_, k) => k !== i) } }">
                    <div class="pre-box">
                        <div class="pre-head"><span>Item {!! $req !!}</span><span>Owner {!! $req !!}</span><span>Due {!! $req !!}</span><span></span></div>
                        <div class="pre-rows">
                            <template x-for="(r, i) in pre" :key="i">
                                <div class="pre-row">
                                    <input class="input" maxlength="150" placeholder="What needs to be ready?" aria-label="Item" x-model="r.item">
                                    <select class="input" aria-label="Owner" x-model="r.owner">
                                        <option value="" disabled>Choose the owner</option>
                                        @foreach (collect($ownerOpts)->groupBy('group') as $grp => $list)
                                            <optgroup label="{{ $grp }}">@foreach ($list as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</optgroup>
                                        @endforeach
                                    </select>
                                    <input class="input" type="date" aria-label="Due" x-model="r.due">
                                    <button type="button" class="icon-btn" aria-label="Remove" data-tip="Remove" x-on:click="remove(i)"><x-ic name="x" /></button>
                                </div>
                            </template>
                            <div class="pre-empty" x-show="! pre.length">Nothing listed yet. Pick a suggestion below or add a custom item.</div>
                        </div>
                    </div>
                    <div class="pre-add">
                        <span class="pre-lbl">Quick add</span>
                        @foreach ($this->preChips as $item)<button type="button" class="chip c-gray tpl-chip" x-show="! pre.some(r => r.item === @js($item))" x-on:click="add(@js($item))"><x-ic name="plus" />{{ $item }}</button>@endforeach
                        <button type="button" class="chip c-blue tpl-chip custom" x-on:click="add('')"><x-ic name="plus" />Custom Item</button></div>
                    <p class="xs muted">On the project page you tick them off, add a note and attach a file or link.</p>
                </div>

                {{-- Requirements (mock reqFormHtml) --}}
                <div class="sec-h"><x-ic name="file-text" />Requirements</div>
                @if ($reqs)
                    <div class="req-list">
                        @foreach ($reqs as $i => $r)
                            <div class="req-row" wire:key="rq-{{ $i }}-{{ count($reqs) }}"><span class="req-ic" data-tip="{{ $r['kind'] === 'link' ? 'Link' : 'File' }}"><x-ic :name="$r['kind'] === 'link' ? 'link' : 'file'" /></span>
                                <div class="req-txt">@if ($r['note'])<b>{{ $r['note'] }}</b>@endif
                                    @if ($r['kind'] === 'link')<a class="link small" href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer">{{ $r['url'] }}</a>
                                    @else<span class="small muted">{{ $r['name'] }} · {{ $r['size'] >= 1e6 ? number_format($r['size'] / 1e6, 1).' MB' : max(1, (int) round($r['size'] / 1e3)).' KB' }}</span>@endif</div>
                                <x-ib icon="x" tip="Remove" wire:click="removeReq({{ $i }})" /></div>
                        @endforeach
                    </div>
                @endif
                @if (! $rqOpen)
                    <div><button type="button" class="btn sm sec" wire:click="$set('rqOpen', true)"><x-ic name="plus" />Add Requirement</button></div>
                @else
                <div class="req-add">
                    <div class="req-grid">
                        <div><label for="rq-n">Note</label><input class="input" id="rq-n" maxlength="300" placeholder="{{ $rqKind === 'link' ? 'e.g. Figma · homepage design' : 'e.g. API Paypoll file' }}" wire:model="rqNote"></div>
                        <div><label for="rq-k">Type</label><select class="input" id="rq-k" wire:model.live="rqKind"><option value="link">Link</option><option value="file">File</option></select></div>
                        @if ($rqKind === 'link')
                            <div><label for="rq-u">Link</label><input class="input" id="rq-u" maxlength="1000" placeholder="https://www.figma.com/design/..." wire:model="rqUrl"></div>
                        @else
                            <div><label for="rq-f">File</label><input class="input file" id="rq-f" type="file" wire:model="rqFile"></div>
                        @endif
                    </div>
                    @if ($rqErr)<div class="err" role="alert">{{ $rqErr }}</div>@endif
                    <p class="xs muted">Files up to 10 MB (documents, images, design files, zip). Only people on the project can download them.</p>
                    <div class="np-addrow"><button type="button" class="btn sm" wire:click="addReq" wire:loading.attr="disabled" wire:target="rqFile,addReq"><x-ic name="plus" />Add to Requirements</button>
                        <button type="button" class="btn sm sec" wire:click="$set('rqOpen', false)">Cancel</button></div>
                </div>
                @endif
                @endif
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            <div class="discard" x-show="ask" x-ref="discard" x-cloak><x-ic name="triangle-alert" /><span>You have unsaved changes. Close and lose them?</span>
                <button type="button" class="btn sm sec" x-on:click="ask = false">Keep editing</button><button type="button" class="btn sm danger" wire:click="close">Discard</button></div>
            <div class="modal-f">
                <button type="button" class="btn sec" x-on:click="tryClose()"><x-ic name="x" />Cancel</button>
                @if ($step > 1)<button type="button" class="btn sec" wire:click="back"><x-ic name="arrow-left" />Back</button>@endif
                @if ($step < count(\App\Livewire\NewProject::STEPS))
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="next,submit">Next<x-ic name="arrow-right" /></button>
                @else
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="create,submit"><x-ic name="check" />Create Project</button>
                @endif
            </div>
        </form>
    </div>
@endif
</div>
