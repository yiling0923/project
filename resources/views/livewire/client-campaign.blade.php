{{--
    Client › one campaign — PMS-live campaign page markup and classes (campaign-page, campaign-overview, campaign-grid, rollout-drawer),
    showing what the Meridian mockup shows a client: only their brands, read only, nothing internal. docs/ui-standards.md #22.
--}}
@php
    use App\Models\Rollout;
    use App\Models\RolloutRequirement;
    use App\Support\Icon;
    use App\Support\RolloutRules as RR;
    $c = $this->campaign;
    $me = $this->me;
    $all = $this->rolls;
    $cols = $this->cols;
    $act = $all->where('stage', '!=', 'On hold');
    $liveN = $act->where('stage', 'Live')->count();
    $fmtDT = fn ($d) => $d ? $d->format('d/m/y H:i') : '—';
    $stageChip = fn ($s) => '<span class="chip st-chip" style="--c:'.RR::COLOR[$s].'">'.Icon::svg(RR::ICON[$s]).e($s).'</span>';
    [$cs, $cc] = $c->status === 'paused' ? ['On hold', 'c-orange'] : ($act->isNotEmpty() && $liveN === $act->count() ? ['Complete', 'c-green'] : ['In progress', 'c-blue']);
    $team = $c->team();
@endphp
<div>
    @php
        $days = fn ($n) => $n.' '.(abs($n) === 1 ? 'day' : 'days');
        $prog = $all->count() ? (int) round($liveN / $all->count() * 100) : 0;
        $leftD = (int) today()->diffInDays($c->end_date, false);
        $startIn = (int) today()->diffInDays($c->start_date, false);
        $timeLeft = $startIn > 0 ? 'Starts in '.$days($startIn) : ($leftD < 0 ? $days(-$leftD).' late' : $days($leftD));
        $tot = max(1, $c->start_date->diffInDays($c->end_date));
        $pass = (int) min(100, max(0, round($c->start_date->diffInDays(today(), false) / $tot * 100)));
        $nextGo = $act->filter(fn ($r) => $r->stage !== 'Live' && $r->publish_at)->sortBy(fn ($r) => $r->publish_at->timestamp)->first();
        $byRole = collect($team)->groupBy(fn ($t) => $t[1]);
    @endphp
    <div class="phero-row">
    <section class="card pad phead phero">
        <div class="ptop">
            <div class="ring" style="--p:{{ $prog }}" data-tip="Share of your brand tasks that are live"><span>{{ $prog }}%</span></div>
            <div class="pmid">
                <div class="wc"><span class="kind camp">Campaign</span><span class="chip {{ $cc }}">{{ $cs }}</span>@if ($act->isNotEmpty() && $liveN === $act->count())<span class="chip c-green"><x-ic name="rocket" />All live</span>@endif</div>
                @if ($c->description)<p class="small pdesc">{{ $c->description }}</p>@endif
            </div>
        </div>
        <div class="pstats pstats7">
            <div class="sch-m"><small>Schedule</small><b>{{ $c->start_date->format('d M') }} → {{ $c->end_date->format('d M Y') }}</b>
                <div class="tl" data-tip="Today is {{ $pass }}% of the way through the planned time"><i style="width:{{ $pass }}%"></i><u style="left:{{ $pass }}%"></u></div><span class="xs muted">{{ $pass }}% of the time has passed</span></div>
            <div><small>Time left</small><b>{{ $timeLeft }}</b></div>
            <div><small>Brand tasks live</small><b>{{ $liveN }} of {{ $act->count() }}</b></div>
            <div><small>Company</small><b>{{ $me->clientContact?->client?->name ?? '—' }}</b></div>
            <div><small>Next go-live</small><b @if ($nextGo) data-tip="{{ $nextGo->brand?->label() }} · {{ $nextGo->feature?->name }}" @endif>{{ $nextGo ? $nextGo->publish_at->format('d M, H:i') : '—' }}</b></div>
        </div>
        @if ($act->isNotEmpty() && $liveN === $act->count())<div class="alert ok" style="margin-top:10px"><x-ic name="party-popper" /><div><b>Everything is live.</b> Every brand task for your brands has gone live.</div></div>@endif
    </section>
    <section class="card pad pt-card">
        <div class="sh"><div><h3>Project team</h3></div></div>
        @php $pms = $byRole->get('Project Manager', collect()); @endphp
        @if ($pms->isNotEmpty())
            <div class="pt-lead"><small>{{ $pms->count() > 1 ? 'Project managers' : 'Project manager' }}</small><b>{{ $pms->map(fn ($t) => $t[0]->name)->implode(', ') }}</b></div>
        @endif
        <div class="pt-rows">
            @foreach (['PIC' => 'PIC', 'Designer' => 'Designers'] as $role => $label)
                @if (($users = $byRole->get($role, collect()))->isNotEmpty())
                    <div class="pt-r"><span class="pt-l">{{ $label }}</span><div class="pt-n">{{ $users->map(fn ($t) => $t[0]->name)->implode(', ') }}</div></div>
                @endif
            @endforeach
        </div>
        @if ($team === [])<p class="small muted">Nobody yet.</p>@endif
    </section>
    </div>
    @if ($c->status === 'paused')<div class="alert warn"><x-ic name="pause" /><div><b>This campaign is on hold.</b> Your account manager will tell you when it starts again.</div></div>@endif

    <div class="ptabs" role="tablist">
        @foreach (\App\Livewire\ClientCampaign::TABS as [$k, $icon, $l])
            <button type="button" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="ptab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')"><x-ic :name="$icon" />{{ $l }}@if ($k === 'grid')<span class="n">{{ $all->count() }}</span>@endif</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        {{-- Campaign stages (campStagesCard) for this client's brand tasks --}}
        @php
            $flow = array_slice(Rollout::STAGES, 0, 5);
            $first = $act->reduce(fn ($m, $r) => min($m, array_search($r->stage, $flow, true)), 99);
            $hold = $all->where('stage', 'On hold')->count();
        @endphp
        <section class="card pad">
            <div class="sh"><div><h3>Campaign stages</h3><div class="small muted">Where your brand tasks are now</div></div></div>
            <div class="stp">
                @foreach ($flow as $i => $s)
                    @php $n = $all->where('stage', $s)->count(); $st = $act->isEmpty() ? 'next' : ($i < $first ? 'done' : ($i === $first ? ($s === 'Live' ? 'done' : 'now') : 'next')); @endphp
                    <div class="st {{ $st }}"><span class="sd">@if ($st === 'done')<x-ic name="check" />@else{{ $i + 1 }}@endif</span>
                        <div class="stt"><small>{{ ['done' => 'Done', 'now' => 'In progress', 'next' => 'Next'][$st] }}</small><b>{{ $s }}</b><span>{{ $n }} brand {{ $n === 1 ? 'task' : 'tasks' }}</span></div></div>
                @endforeach
            </div>
            <div class="xs muted st-how"><x-ic name="info" />Your part is complete when every brand task is Live.@if ($hold) {{ $hold }} on hold.@endif</div>
        </section>

        @php
            $soonAll = $act->filter(fn ($r) => $r->stage !== 'Live' && $r->publish_at)->sortBy(fn ($r) => $r->publish_at->timestamp)->values();
            $soon = $soonAll->take(5); $soonMore = $soonAll->count() - $soon->count();
        @endphp
        <section class="card pad cd-soon">
            <div class="sh"><div><h3>Going live soon</h3><div class="small muted">The next brand tasks to publish.</div></div></div>
            @forelse ($soon as $r)
                @php $d = (int) today()->diffInDays($r->publish_at->copy()->startOfDay(), false); @endphp
                <div class="gl-r"><span class="gl-d"><b>{{ $r->publish_at->format('d M') }}</b><small>{{ $r->publish_at->format('H:i') }}</small></span>
                    <span class="gl-t"><b>{{ $r->brand?->label() }}</b><small>{{ $r->feature?->name }} · {{ $r->stage }}</small></span>
                    <span class="chip sm {{ $d < 0 ? 'c-red' : ($d <= 2 ? 'c-amber' : 'c-gray') }}">{{ $d < 0 ? abs($d).' '.($d === -1 ? 'day' : 'days').' late' : ($d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : "In {$d} days")) }}</span></div>
            @empty
                <div class="pv-empty">Nothing waiting to go live.</div>
            @endforelse
            @if ($soonMore > 0)<div class="xs muted gl-more">+ {{ $soonMore }} more in Brand tasks</div>@endif
        </section>
    @else
        {{-- Brand tasks (cgToolbar / cgGrid / cgList), only this client's brands --}}
        @php
            $match = $this->filtered() ? $this->matches()->pluck('id')->flip() : null;
            $FILTERS = [
                ['stage', 'Status', collect(Rollout::STAGES)->filter(fn ($s) => $all->contains('stage', $s))->map(fn ($s) => [$s, $s])->values()],
                ['brand', 'Brand', $cols->map(fn ($b) => [(string) $b->id, $b->label()])],
                ['feature', 'Feature', $c->features->filter(fn ($fe) => $all->contains('campaign_feature_id', $fe->id))->map(fn ($fe) => [(string) $fe->id, $fe->name])->values()],
            ];
            $active = collect($FILTERS)->filter(fn ($x) => ! empty($flt[$x[0]]));
        @endphp
        <section class="card cg-bar">
            <div class="cg-row">
                <div class="search"><x-ic name="search" /><input wire:model.live.debounce.150ms="q" placeholder="Search brand tasks" aria-label="Search brand tasks" autocomplete="off">
                    <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button></div>
                {{-- the 3 filters sit in the toolbar, always visible (no "Filters" button; user 2026-11-23, ui-standards #22) --}}
                @foreach ($FILTERS as [$k, $label, $opts])
                    <select class="input sel {{ ! empty($flt[$k]) ? 'on' : '' }}" aria-label="{{ $label }}" wire:change="setFilter('{{ $k }}', $event.target.value)">
                        <option value="">{{ ['stage' => 'All statuses', 'brand' => 'All brands', 'feature' => 'All features'][$k] }}</option>@foreach ($opts as [$v, $l])<option value="{{ $v }}" @selected(($flt[$k] ?? '') === $v)>{{ $l }}</option>@endforeach
                    </select>
                @endforeach
                <span class="cg-sp"></span>
                <div class="kseg" role="group" aria-label="View">@foreach ([['grid', 'layout-grid', 'Grid'], ['list', 'list', 'List']] as [$k, $i, $l])<button type="button" class="{{ $mode === $k ? 'on' : '' }}" aria-pressed="{{ $mode === $k ? 'true' : 'false' }}" wire:click="setMode('{{ $k }}')"><x-ic :name="$i" />{{ $l }}</button>@endforeach</div>
            </div>
            @if ($this->filtered())
                <div class="fchips">@foreach ($active as [$k, $label, $opts])<button type="button" class="fchip" wire:click="setFilter('{{ $k }}', '')">{{ $label }}: {{ collect($opts)->firstWhere(0, $flt[$k])[1] ?? $flt[$k] }}<x-ic name="x" /></button>@endforeach
                    <span class="small muted">{{ $this->matches()->count() }} of {{ $all->count() }} brand tasks match</span><button type="button" class="link small" wire:click="clearFilters">Clear all</button></div>
            @endif
        </section>

        @if ($mode === 'list')
            @php $rows = $this->matches()->sortBy(fn ($r) => $r->stage === 'On hold' ? '~' : ($r->publish_at?->format('Y-m-d H:i') ?? '}'))->values(); @endphp
            @if ($rows->isEmpty())
                <div class="card"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>No brand tasks match</h3><p class="muted small">Try clearing the search or a filter.</p></div></div>
            @else
                <section class="card"><div class="scroll mcards"><table class="tbl cgl mcards"><thead><tr><th>Brand task</th><th>Brand</th><th>Status</th><th>Go-live</th><th>Feature</th></tr></thead><tbody>
                    @foreach ($rows as $r)
                        <tr class="rlink mrow" wire:key="ccl-{{ $r->id }}" wire:click="viewRoll({{ $r->id }})">
                            <td><b>{{ $r->title }}</b>@if ($r->needsRequirements())<div class="xs" style="color:var(--violet)"><x-ic name="file-question" /> needs requirements</div>@endif</td>
                            <td class="nowrap">{{ $r->brand?->label() }}</td>
                            <td>{!! $stageChip($r->stage) !!}</td>
                            <td class="nowrap">@if ($r->stage === 'On hold')<span class="muted">On hold</span>@elseif ($r->stage === 'Live'){{ $fmtDT($r->lived_at ?? $r->publish_at) }}@elseif ($r->publish_at){{ $fmtDT($r->publish_at) }}@else<span class="muted">Not set</span>@endif</td>
                            <td class="small">{{ $r->feature?->name }}</td>
                            <td class="mc" colspan="5">
                                <div class="mc-top"><span class="mc-t"><b>{{ $r->title }}</b><small>{{ $r->brand?->label() }} · {{ $r->feature?->name }}</small></span>{!! $stageChip($r->stage) !!}</div>
                                <div class="mc-mid"><div class="mc-meta"><span>Go-live {{ $r->stage === 'On hold' ? 'on hold' : $fmtDT($r->stage === 'Live' ? ($r->lived_at ?? $r->publish_at) : $r->publish_at) }}@if ($r->needsRequirements())<br>Requirements needed @endif</span></div></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody></table></div></section>
            @endif
        @else
            @php $feats = $c->features->filter(fn ($fe) => $all->contains(fn ($r) => $r->campaign_feature_id === $fe->id && (! $match || $match->has($r->id))))->values(); @endphp
            @if ($feats->isEmpty())
                <div class="card"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>No brand tasks match</h3><p class="muted small">Try clearing the search or a filter.</p></div></div>
            @else
                <section class="card cg-desk"><div class="scroll drag"><table class="cgrid">
                    <thead><tr><th class="corner">Feature</th>
                        @foreach ($cols as $b)
                            @php $d = $this->brandDates($b->id); @endphp
                            <th wire:key="cch-{{ $b->id }}"><div class="bh"><span class="brand" data-tip="{{ $b->label() }}&#10;Go-live: {{ $fmtDT($d?->go_live_at) }}&#10;Deadline: {{ $fmtDT($d?->deadline_at) }}">{{ $b->label() }}</span></div></th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($feats as $fe)
                            @php $rs = $all->where('campaign_feature_id', $fe->id); @endphp
                            <tr wire:key="ccf-{{ $fe->id }}"><th class="feat"><div class="fn"><div class="fn-t"><b>{{ $fe->name }}@if ($rs->isNotEmpty() && $rs->every(fn ($r) => $r->stage === 'Live')) <span class="ok-i" data-tip="Feature complete"><x-ic name="circle-check" /></span>@endif</b><span class="xs muted">{{ $rs->where('stage', 'Live')->count() }} live</span></div></div></th>
                                @foreach ($cols as $b)
                                    @php $r = $rs->firstWhere('brand_id', $b->id); @endphp
                                    <td>
                                        @if ($r)
                                            @php $date = $r->stage === 'On hold' ? '' : ($r->stage === 'Live' ? $fmtDT($r->lived_at ?? $r->publish_at) : ($r->publish_at ? $fmtDT($r->publish_at) : '')); @endphp
                                            <button type="button" class="cell {{ $match && ! $match->has($r->id) ? 'dim' : '' }}" style="--c:{{ RR::COLOR[$r->stage] }}" aria-label="{{ $r->title }} · {{ $b->label() }} · {{ $r->stage }}" wire:click="viewRoll({{ $r->id }})">
                                                <span class="cell-s"><x-ic :name="RR::ICON[$r->stage]" />{{ $r->stage }}</span><span class="cell-d">{!! $date !== '' ? e($date) : '&nbsp;' !!}</span>
                                                @if ($r->needsRequirements())<span class="cell-flag" data-tip="Requirements still needed"><x-ic name="file-question" /></span>@endif</button>
                                        @else
                                            <span class="cell none"></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody></table></div></section>
                {{-- phones: one card per feature, brands as small tiles (3 a row) — no sideways scroll, nothing covered (ui-standards #23) --}}
                <div class="cg-m">
                    @foreach ($feats as $fe)
                        @php $rs = $all->where('campaign_feature_id', $fe->id); @endphp
                        <section class="card cg-mf" wire:key="ccm-{{ $fe->id }}">
                            <div class="cg-mh fn"><div class="fn-t"><b>{{ $fe->name }}@if ($rs->isNotEmpty() && $rs->every(fn ($r) => $r->stage === 'Live')) <span class="ok-i" data-tip="Feature complete"><x-ic name="circle-check" /></span>@endif</b><span class="xs muted">{{ $rs->where('stage', 'Live')->count() }} live</span></div></div>
                            <div class="cg-tiles">
                                @foreach ($cols as $b)
                                    @php $r = $rs->firstWhere('brand_id', $b->id); @endphp
                                    @if ($r)
                                        @php $dt = $r->stage === 'On hold' ? null : ($r->stage === 'Live' ? ($r->lived_at ?? $r->publish_at) : $r->publish_at); @endphp
                                        <button type="button" class="cell {{ $match && ! $match->has($r->id) ? 'dim' : '' }}" style="--c:{{ RR::COLOR[$r->stage] }}" aria-label="{{ $r->title }} · {{ $b->label() }} · {{ $r->stage }}" wire:click="viewRoll({{ $r->id }})">
                                            <span class="cell-b">{{ $b->name }} <small>{{ $b->region }}</small></span><span class="cell-s"><x-ic :name="RR::ICON[$r->stage]" />{{ $r->stage }}</span><span class="cell-d">{{ $dt?->format('d/m') ?? ' ' }}</span>
                                            @if ($r->needsRequirements())<span class="cell-flag" data-tip="Requirements still needed"><x-ic name="file-question" /></span>@endif</button>
                                    @else
                                        <span class="cell none" aria-label="{{ $fe->name }} is not planned for {{ $b->label() }}"><span class="cell-b">{{ $b->name }} <small>{{ $b->region }}</small></span></span>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        @endif
    @endif

    {{-- Brand-task drawer, client version (Meridian viewRoll for a client): no client, team, copied-from, activity or change buttons --}}
    @if ($r = $this->roll)
        @php
            $req = $r->requirements->last();
            $ix = array_search($r->stage, Rollout::STAGES, true);
            $edit = $r->stage !== 'Live';
            $safe = fn ($u) => $u && preg_match('#^https?://#i', $u);
        @endphp
        <div class="overlay dr" id="overlay" wire:key="cdr-{{ $r->id }}" x-data x-on:mousedown.self="$wire.closeDrawer()" x-on:keydown.escape.window="$wire.closeDrawer()">
            <aside class="drawer dr-pop" role="dialog" aria-modal="true" aria-labelledby="dr-title">
                <div class="modal-h">{!! $stageChip($r->stage) !!}<div style="flex:1;min-width:0"><h3 id="dr-title" style="padding-top:0">{{ $r->title }}</h3><div class="xs muted">{{ $r->brand?->label() }} · {{ $r->feature?->name }} · {{ $c->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeDrawer" /></div>
                <div class="dr-body">
                    <div class="dr-top">
                    @if ($r->stage !== 'On hold')
                        <ol class="track">@foreach (array_slice(Rollout::STAGES, 0, 5) as $i => $s)@if ($i)<li class="cn {{ $i <= $ix ? 'd' : '' }}" aria-hidden="true"></li>@endif<li class="{{ $i < $ix ? 'done' : ($i === $ix ? 'now' : '') }}" style="--c:{{ RR::COLOR[$s] }}"><span>@if ($i < $ix)<x-ic name="check" />@else{{ $i + 1 }}@endif</span>{{ $s }}</li>@endforeach</ol>
                    @else
                        <div class="alert warn"><x-ic name="pause" /><div><b>On hold since {{ $r->hold_since?->format('d/m/y') }}.</b></div></div>
                    @endif
                    </div>
                    @if ($r->stage === 'Client testing')
                        <div class="alert info"><x-ic name="flask-conical" /><div style="flex:1"><b>{{ $r->client_ok_at ? 'You approved it.' : 'Ready for you to test.' }}</b>@if (! $r->client_ok_at && $safe($r->staging_url)) Open the <a class="link" href="{{ $r->staging_url }}" target="_blank" rel="noopener noreferrer">test site</a>, then tell us if it's good to go.@endif
                            @unless ($r->client_ok_at)<div class="wc"><button type="button" class="btn sm" wire:click="$set('reqOpen', true)"><x-ic name="badge-check" />Test and approve</button></div>@endunless</div></div>
                    @endif
                    <div class="dr-grid cl-grid">
<div class="dr-card">
                    <div class="sec-h"><x-ic name="info" />Details</div>
                    <div class="cl-det">
                        <div><small>Go-live</small><b>@if ($r->stage === 'Live')<span style="color:#128a79">Went live {{ $fmtDT($r->lived_at ?? $r->publish_at) }}</span>@elseif ($r->publish_at){{ $fmtDT($r->publish_at) }}@else<span class="muted">Not set</span>@endif</b></div>
                        <div><small>Test site</small><b>@if ($safe($r->staging_url))<a class="link" href="{{ $r->staging_url }}" target="_blank" rel="noopener noreferrer">{{ $r->staging_url }}</a>@else—@endif</b></div>
                        <div><small>Live site</small><b>@if ($safe($r->live_url))<a class="link" href="{{ $r->live_url }}" target="_blank" rel="noopener noreferrer">{{ $r->live_url }}</a>@else—@endif</b></div>
                        @if ($r->note && $r->stage !== 'On hold')<div><small>Note</small><b>{{ $r->note }}</b></div>@endif
                    </div>
</div>
<div class="dr-col">
<div class="dr-card">
                    <div class="sec-h"><x-ic name="file-pen-line" />Requirements @if ($r->needsRequirements())<span class="chip sm c-violet"><x-ic name="file-question" />Still needed</span>@endif</div>
                    @if ($req)
                        <dl class="dl">@foreach (RolloutRequirement::FIELDS as $k => $l)@if (! empty($req->fields[$k]))<dt>{{ $l }}</dt><dd style="white-space:pre-line">{{ $req->fields[$k] }}</dd>@endif @endforeach</dl>
                        <p class="xs muted">Version {{ $r->requirements->count() }} · {{ $req->user?->name ?? '—' }} · {{ $fmtDT($req->created_at) }}</p>
                    @else
                        <p class="small muted">No requirements yet.</p>
                    @endif
                    <div class="wc"><button type="button" class="btn sm {{ $req ? 'sec' : '' }}" wire:click="$set('reqOpen', true)"><x-ic :name="$edit ? 'file-pen-line' : 'eye'" />{{ ! $edit ? 'View requirements' : ($req ? 'Update requirements' : 'Fill in requirements') }}</button></div>
</div>
</div>
                    </div>
                </div>
            </aside>
        </div>
    @endif
    @if ($this->reqOpen && ($r = $this->roll))
        <livewire:requirements-form :rollout="$r" :popup="true" :key="'rq-'.$r->id" />
    @endif
</div>
