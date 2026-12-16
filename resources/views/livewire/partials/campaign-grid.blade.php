{{-- Campaign › Brand tasks (mock cgToolbar / cgBulkBar / cgGrid / cgList) --}}
@php
    use App\Livewire\CampaignPage as CP;
    use App\Models\Rollout;
    use App\Support\Icon;
    use App\Support\RolloutRules as RR;
    $match = $this->filtered() ? $this->matches()->pluck('id')->flip() : null;
    $people = $all->flatMap(fn ($r) => $r->people)->unique('id')->sortBy('name');
    $FILTERS = [
        ['stage', 'Status', collect(Rollout::STAGES)->filter(fn ($s) => $all->contains('stage', $s))->map(fn ($s) => [$s, $s])->values()],
        ['market', 'Brand', $cols->map(fn ($b) => [(string) $b->id, $b->label()])],
        ['feature', 'Feature', $c->features->filter(fn ($fe) => $all->contains('campaign_feature_id', $fe->id))->map(fn ($fe) => [(string) $fe->id, $fe->name])->values()],
        ['who', 'Assigned to', $people->map(fn ($u) => [(string) $u->id, $u->name])->values()],
        ['golive', 'Go-live', collect(CP::GOLIVE)],
        ['client', 'Client', $cols->map(fn ($b) => $b->client)->filter()->unique('id')->map(fn ($cl) => [(string) $cl->id, $cl->name])->values()],
    ];
    $active = collect($FILTERS)->filter(fn ($x) => ! empty($flt[$x[0]]));
    $canSelect = $this->canManage() || $all->contains(fn ($r) => $r->people->contains('id', $me->id));
@endphp

<section class="card cg-bar">
    <div class="cg-row">
        <div class="search"><x-ic name="search" /><input wire:model.live.debounce.150ms="q" placeholder="Search brand tasks" aria-label="Search brand tasks" autocomplete="off">
            <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button></div>
        <button type="button" class="btn sec {{ $showF ? 'on' : '' }}" aria-expanded="{{ $showF ? 'true' : 'false' }}" wire:click="$toggle('showF')"><x-ic name="sliders-horizontal" />Filters @if ($active->count())<span class="badge-n">{{ $active->count() }}</span>@endif</button>
        <span class="cg-sp"></span>
        <div class="kseg" role="group" aria-label="View">@foreach ([['grid', 'layout-grid', 'Grid'], ['list', 'list', 'List']] as [$k, $i, $l])<button type="button" class="{{ $mode === $k ? 'on' : '' }}" aria-pressed="{{ $mode === $k ? 'true' : 'false' }}" wire:click="$set('mode', '{{ $k }}')"><x-ic :name="$i" />{{ $l }}</button>@endforeach</div>
        @if ($canSelect)<button type="button" class="btn sec {{ $selecting ? 'on' : '' }}" wire:click="toggleSelecting"><x-ic :name="$selecting ? 'x' : 'square-check'" />{{ $selecting ? 'Done selecting' : 'Select' }}</button>@endif
        @if ($mg)<button type="button" class="btn sec" wire:click="openAddFeature"><x-ic name="plus" />Feature</button><button type="button" class="btn" wire:click="openAddBrands"><x-ic name="plus" />Brand</button>@endif
    </div>
    @if ($showF)
        <div class="cg-filters">@foreach ($FILTERS as [$k, $label, $opts])<label class="flt"><span>{{ $label }}</span><select class="input" wire:change="setFilter('{{ $k }}', $event.target.value)"><option value="">Any</option>@foreach ($opts as [$v, $l])<option value="{{ $v }}" @selected(($flt[$k] ?? '') === $v)>{{ $l }}</option>@endforeach</select></label>@endforeach</div>
    @endif
    @if ($this->filtered())
        <div class="fchips">@foreach ($active as [$k, $label, $opts])<button type="button" class="fchip" wire:click="setFilter('{{ $k }}', '')">{{ $label }}: {{ collect($opts)->firstWhere(0, $flt[$k])[1] ?? $flt[$k] }}<x-ic name="x" /></button>@endforeach
            <span class="small muted">{{ $this->matches()->count() }} of {{ $all->count() }} brand tasks match</span><button type="button" class="link small" wire:click="clearFilters">Clear all</button></div>
    @endif
</section>

@if ($selecting && $sel)
    <div class="bulk"><b>{{ count($sel) }} selected</b>
        <button type="button" class="btn sm sec" wire:click="bulkNext"><x-ic name="step-forward" />Next step</button>
        <button type="button" class="btn sm sec" wire:click="openBulk('status')"><x-ic name="list-checks" />Set status</button>
        <button type="button" class="btn sm sec" wire:click="openBulk('shift')"><x-ic name="calendar-range" />Move go-live</button>
        @if ($a->canAssign($c))<button type="button" class="btn sm sec" wire:click="openBulk('assign')"><x-ic name="user-plus" />Assign</button>@endif
        <button type="button" class="btn sm sec" wire:click="openBulk('hold')"><x-ic name="pause" />Put on hold</button>
        <button type="button" class="btn sm sec end" wire:click="$set('sel', [])"><x-ic name="x" />Clear selection</button></div>
@endif

@if ($mode === 'list')
    @php
        $rows = $this->matches()->sort(fn ($x, $y) => match ($sort) {
            'feature' => strnatcasecmp((string) $x->feature?->name, (string) $y->feature?->name),
            'brand' => strnatcasecmp($x->brand?->label(), $y->brand?->label()),
            'status' => array_search($x->stage, Rollout::STAGES, true) <=> array_search($y->stage, Rollout::STAGES, true),
            default => strcmp($x->stage === 'On hold' ? '~' : ($x->publish_at?->format('Y-m-d H:i') ?? '}'), $y->stage === 'On hold' ? '~' : ($y->publish_at?->format('Y-m-d H:i') ?? '}')),
        })->values();
        $th = fn ($k, $l) => '<th><button type="button" class="th-sort '.($sort === $k ? 'on' : '').'" wire:click="$set(\'sort\', \''.$k.'\')">'.e($l).Icon::svg($sort === $k ? 'arrow-down' : 'arrow-up-down').'</button></th>';
    @endphp
    @if ($rows->isEmpty())
        <div class="card"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>No brand tasks match</h3><p class="muted small">Try clearing the search or a filter.</p></div></div>
    @else
        <section class="card"><div class="scroll mcards"><table class="tbl cgl mcards"><thead><tr>
            @if ($selecting)<th class="cbcol"><input type="checkbox" class="cb" aria-label="Select all" @checked($rows->every(fn ($r) => in_array($r->id, $sel, true))) wire:click="selMany(@js($rows->pluck('id')->all()), $event.target.checked)"></th>@endif
            <th>ID</th><th>Brand task</th>{!! $th('brand', 'Brand') !!}{!! $th('status', 'Status') !!}{!! $th('golive', 'Go-live') !!}<th>Assigned to</th>{!! $th('feature', 'Feature') !!}<th class="lkcol">Test</th><th class="lkcol">Live</th></tr></thead><tbody>
            @foreach ($rows as $r)
                <tr class="rlink mrow {{ in_array($r->id, $sel, true) ? 'sel' : '' }}" wire:key="cgl-{{ $r->id }}" wire:click="{{ $selecting ? "toggleSel({$r->id})" : "viewRoll({$r->id})" }}">
                    @if ($selecting)<td class="cbcol"><input type="checkbox" class="cb" @checked(in_array($r->id, $sel, true)) aria-label="Select {{ $r->title }}" onclick="event.stopPropagation()" wire:click="toggleSel({{ $r->id }})"></td>@endif
                    <td class="idcol"><span class="idtag">{{ $r->code() }}</span></td><td><b>{{ $r->title }}</b>@if ($r->needsRequirements())<div class="xs" style="color:var(--violet)"><x-ic name="file-question" /> needs requirements</div>@endif</td>
                    <td class="nowrap">{{ $r->brand?->label() }}<div class="xs muted">{{ $r->brand?->client?->name }}</div></td>
                    <td>{!! $stageChip($r->stage) !!}</td>
                    <td class="nowrap">@if ($r->stage === 'On hold')<span class="muted">On hold</span>@elseif ($r->stage === 'Live'){{ $fmtDT($r->lived_at ?? $r->publish_at) }}@elseif ($r->publish_at)<span class="{{ $r->publish_at->lt(now()) ? 'red' : '' }}">{{ $fmtDT($r->publish_at) }}</span>@else<span class="muted">Not set</span>@endif</td>
                    <td>@if ($r->people->isNotEmpty())<span class="avs">@foreach ($r->people->take(3) as $u)<span class="av sm" style="{{ $u->avatarStyle() }}" data-tip="{{ $u->name }} · Works on it">{{ $u->initials() }}</span>@endforeach @if ($r->people->count() > 3)<span class="av sm more">+{{ $r->people->count() - 3 }}</span>@endif</span>@else<span class="xs muted">Not assigned</span>@endif</td>
                    <td class="small">{{ $r->feature?->name }}</td>
                    @foreach ([['staging_url', 'Test site', 'flask-conical'], ['live_url', 'Live site', 'globe']] as [$col, $lab, $ico])
                        <td class="lkcol">@if ($r->{$col})<a class="lkb" href="{{ $r->{$col} }}" target="_blank" rel="noopener noreferrer" data-tip="{{ $lab }} · {{ parse_url($r->{$col}, PHP_URL_HOST) }}" aria-label="Open the {{ $lab }}" onclick="event.stopPropagation()"><x-ic :name="$ico" /></a>@else<span class="lkb no" data-tip="No {{ strtolower($lab) }} link yet">–</span>@endif</td>
                    @endforeach
                    <td class="mc" colspan="{{ $selecting ? 10 : 9 }}">
                        <div class="mc-top">@if ($selecting)<input type="checkbox" class="cb" @checked(in_array($r->id, $sel, true)) onclick="event.stopPropagation()" wire:click="toggleSel({{ $r->id }})">@endif<span class="mc-t"><b>{{ $r->title }}</b><small>{{ $r->code() }} · {{ $r->brand?->label() }}</small></span>{!! $stageChip($r->stage) !!}</div>
                        <div class="mc-mid"><div class="mc-meta"><span>Go-live {{ $r->stage === 'On hold' ? 'on hold' : $fmtDT($r->publish_at) }}<br>{{ $r->feature?->name }}</span>@if ($r->staging_url || $r->live_url)<span class="mc-lk">@if ($r->staging_url)<a href="{{ $r->staging_url }}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()"><x-ic name="flask-conical" />Test</a>@endif @if ($r->live_url)<a href="{{ $r->live_url }}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()"><x-ic name="globe" />Live</a>@endif</span>@endif</div></div>
                    </td>
                </tr>
            @endforeach
        </tbody></table></div></section>
    @endif
@else
    @php
        $feats = $c->features->filter(fn ($fe) => $match ? $all->contains(fn ($r) => $r->campaign_feature_id === $fe->id && $match->has($r->id)) : ($a->seesAll($c) || $all->contains('campaign_feature_id', $fe->id) || $fe->tasks->contains('assignee_id', auth()->id())))->values();
        $pickAll = fn ($ids, $label) => $selecting ? '<input type="checkbox" class="cb" aria-label="'.e($label).'" '.(count($ids) && collect($ids)->every(fn ($i) => in_array($i, $sel, true)) ? 'checked' : '').' onclick="event.stopPropagation()" wire:click="selMany('.e(json_encode($ids)).', $event.target.checked)">' : '';
    @endphp
    @if ($feats->isEmpty())
        <div class="card"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>{{ $match ? 'No brand tasks match' : 'No features yet' }}</h3><p class="muted small">{{ $match ? 'Try clearing the search or a filter.' : 'Add a feature to start.' }}</p></div></div>
    @else
        <section class="card cg-desk"><div class="scroll drag"><table class="cgrid">
            <thead><tr><th class="corner">Feature</th>
                @foreach ($cols as $b)
                    @php $d = $this->brandDates($b->id); $tip = $b->label()."\nClient: ".($b->client?->name ?? '—')."\nGo-live: ".$fmtDT($d?->go_live_at)."\nDeadline: ".$fmtDT($d?->deadline_at).($mg ? "\nClick to change the dates" : ''); @endphp
                    <th wire:key="cgh-{{ $b->id }}"><div class="bh">{!! $pickAll($all->where('brand_id', $b->id)->pluck('id')->values()->all(), 'Select all for '.$b->label()) !!}
                        <button type="button" class="brand" data-tip="{{ $tip }}" @if ($mg) wire:click="openBrandDates({{ $b->id }})" @endif>{{ $b->label() }}@if (! $d?->go_live_at && ! $d?->deadline_at)<span class="nodate" aria-label="No dates yet"><x-ic name="calendar-x" /></span>@endif</button></div></th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ($feats as $fe)
                    @php $rs = $all->where('campaign_feature_id', $fe->id); @endphp
                    <tr wire:key="cgf-{{ $fe->id }}"><th class="feat"><div class="fn">{!! $pickAll($rs->pluck('id')->values()->all(), 'Select all in '.$fe->name) !!}
                        <div class="fn-t"><b @if ($fe->description) data-tip="{{ $fe->description }}" @endif>{{ $fe->name }}@if ($rs->isNotEmpty() && $rs->every(fn ($r) => $r->stage === 'Live')) <span class="ok-i" data-tip="Feature complete"><x-ic name="circle-check" /></span>@endif</b><span class="xs muted">{{ $rs->where('stage', 'Live')->count() }} live</span>@if (! $me->isClient() && $fe->tasks->isNotEmpty())<button type="button" class="ftl has" wire:click="openFeatureTasks({{ $fe->id }})" data-tip="All tasks of this feature, every brand"><x-ic name="list-checks" />Tasks {{ $fe->tasks->whereNotNull('done_at')->count() }}/{{ $fe->tasks->count() }}</button>@endif</div>
                        @if ($mg && ! $selecting)<x-ib icon="pencil" tip="Rename feature" wire:click="openRenameFeature({{ $fe->id }})" />@endif</div></th>
                        @foreach ($cols as $b)
                            @php $r = $rs->firstWhere('brand_id', $b->id); @endphp
                            <td>
                                @if ($r)
                                    @php $on = in_array($r->id, $sel, true); $date = $r->stage === 'On hold' ? '' : ($r->stage === 'Live' ? $fmtDT($r->lived_at ?? $r->publish_at) : ($r->publish_at ? $fmtDT($r->publish_at) : '')); @endphp
                                    <button type="button" class="cell {{ $on ? 'sel' : '' }} {{ $match && ! $match->has($r->id) ? 'dim' : '' }}" style="--c:{{ RR::COLOR[$r->stage] }}" aria-pressed="{{ $selecting && $on ? 'true' : 'false' }}"
                                        aria-label="{{ $r->title }} · {{ $b->label() }} · {{ $r->stage }}" wire:click="{{ $selecting ? "toggleSel({$r->id})" : "viewRoll({$r->id})" }}">
                                        @if ($selecting)<span class="cell-tick">@if ($on)<x-ic name="check" />@endif</span>@endif<span class="cell-s"><x-ic :name="RR::ICON[$r->stage]" />{{ $r->stage }}</span><span class="cell-d">{!! $date !== '' ? e($date) : '&nbsp;' !!}</span>
                                        @if (! $selecting && ! $me->isClient() && ($rt = $fe->tasks->filter(fn ($x) => $x->rollout_id === null || $x->rollout_id === $r->id)->values())->isNotEmpty())<span class="cell-tl" data-tip="Tasks for this brand">@foreach ($rt->take(2) as $tk)<span class="cell-tk tn-{{ $tk->st()->chip() }}"><span class="cell-tn">{{ $tk->name }}@if ($tk->assignee)<em> · {{ \Illuminate\Support\Str::before($tk->assignee->name, ' ') }}</em>@endif</span><span class="cell-ts">{{ $tk->st()->value }}</span></span>@endforeach @if ($rt->count() > 2)<span class="cell-tm">+ {{ $rt->count() - 2 }} more</span>@endif</span>@endif
                                        @if ($r->needsRequirements() && ! $selecting)<span class="cell-flag" data-tip="Requirements still needed"><x-ic name="file-question" /></span>@endif</button>
                                @elseif ($mg && ! $selecting)
                                    <button type="button" class="cell add" aria-label="Add {{ $fe->name }} for {{ $b->label() }}" data-tip="Add for {{ $b->label() }}" wire:click="openQuickAdd({{ $fe->id }}, {{ $b->id }})"><x-ic name="plus" /></button>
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
                <section class="card cg-mf" wire:key="cgm-{{ $fe->id }}">
                    <div class="cg-mh fn">{!! $pickAll($rs->pluck('id')->values()->all(), 'Select all in '.$fe->name) !!}
                        <div class="fn-t"><b @if ($fe->description) data-tip="{{ $fe->description }}" @endif>{{ $fe->name }}@if ($rs->isNotEmpty() && $rs->every(fn ($r) => $r->stage === 'Live')) <span class="ok-i" data-tip="Feature complete"><x-ic name="circle-check" /></span>@endif</b><span class="xs muted">{{ $rs->where('stage', 'Live')->count() }} live</span>@if (! $me->isClient() && $fe->tasks->isNotEmpty())<button type="button" class="ftl has" wire:click="openFeatureTasks({{ $fe->id }})" data-tip="All tasks of this feature, every brand"><x-ic name="list-checks" />Tasks {{ $fe->tasks->whereNotNull('done_at')->count() }}/{{ $fe->tasks->count() }}</button>@endif</div>
                        @if ($mg && ! $selecting)<x-ib icon="pencil" tip="Rename feature" wire:click="openRenameFeature({{ $fe->id }})" />@endif</div>
                    <div class="cg-tiles">
                        @foreach ($cols as $b)
                            @php $r = $rs->firstWhere('brand_id', $b->id); @endphp
                            @if ($r)
                                @php $on = in_array($r->id, $sel, true); $dt = $r->stage === 'On hold' ? null : ($r->stage === 'Live' ? ($r->lived_at ?? $r->publish_at) : $r->publish_at); @endphp
                                <button type="button" class="cell {{ $on ? 'sel' : '' }} {{ $match && ! $match->has($r->id) ? 'dim' : '' }}" style="--c:{{ RR::COLOR[$r->stage] }}" aria-pressed="{{ $selecting && $on ? 'true' : 'false' }}"
                                    aria-label="{{ $r->title }} · {{ $b->label() }} · {{ $r->stage }}" wire:click="{{ $selecting ? "toggleSel({$r->id})" : "viewRoll({$r->id})" }}">
                                    @if ($selecting)<span class="cell-tick">@if ($on)<x-ic name="check" />@endif</span>@endif
                                    <span class="cell-b">{{ $b->name }} <small>{{ $b->region }}</small></span><span class="cell-s"><x-ic :name="RR::ICON[$r->stage]" />{{ $r->stage }}</span><span class="cell-d">{{ $dt?->format('d/m') ?? ' ' }}</span>
                                    @if ($r->needsRequirements() && ! $selecting)<span class="cell-flag" data-tip="Requirements still needed"><x-ic name="file-question" /></span>@endif</button>
                            @elseif ($mg && ! $selecting)
                                <button type="button" class="cell add" aria-label="Add {{ $fe->name }} for {{ $b->label() }}" wire:click="openQuickAdd({{ $fe->id }}, {{ $b->id }})"><span class="cell-b">{{ $b->name }} <small>{{ $b->region }}</small></span><x-ic name="plus" /></button>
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

