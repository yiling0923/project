{{--
    Work › Projects & Campaigns — same markup and classes as the mock (js/work-list.js PAGES.work / drawWL / wlRowHtml / wlActions + popups).
--}}
@php
    use App\Livewire\WorkList;
    use App\Models\Campaign;
    use App\Support\Icon;
    use App\Support\WorkPeople;
    $ic = fn ($n) => Icon::svg($n);
    $a = $this->access;
    $me = $this->me;
    $all = $this->rows;
    $base = $this->base;
    $list = $this->list;
    $rows = $this->pageRows;
    $canBulk = $a->canBulk();
    $total = $list->count();
    $page = min($this->page, $this->pages);
    $from = $total ? ($page - 1) * $size + 1 : 0;
    $to = min($total, $page * $size);
    $nums = [];
    for ($p = 1; $p <= $this->pages; $p++) {
        if ($p === 1 || $p === $this->pages || abs($p - $page) <= 1) { $nums[] = $p; } elseif (end($nums) !== '…') { $nums[] = '…'; }
    }
    $th = function (string $k, string $label) {
        $on = $this->sort === $k; $d = $this->dir;
        return '<th aria-sort="'.($on ? ($d === -1 ? 'descending' : 'ascending') : 'none').'"><button type="button" class="th-sort '.($on ? 'on' : '').'" wire:click="sortBy(\''.$k.'\')">'.e($label).Icon::svg($on ? ($d === -1 ? 'arrow-up' : 'arrow-down') : 'arrow-up-down').'</button></th>';
    };
    $people = $all->flatMap(fn ($r) => collect($r['team'])->map(fn ($t) => $t[0]))->unique('id')->sortBy('name');
    $clients = $all->flatMap(fn ($r) => $r['clients'])->unique()->sort(fn ($x, $y) => (($x === 'Internal') <=> ($y === 'Internal')) ?: strnatcasecmp($x, $y));
    $priChip = fn ($pri) => $pri === 'urgent' ? '<span class="chip c-red sm">Urgent</span>' : ($pri === 'low' ? '<span class="chip c-gray sm">Low</span>' : '');
    $avStack = function (array $team, int $max = 4) {
        $h = '<span class="avs">';
        foreach (array_slice($team, 0, $max) as [$u, $role]) {
            $h .= '<span class="av sm" data-tip="'.e($u->name.' · '.$role.' · '.WorkPeople::line($u)).'" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span>';
        }
        if (count($team) > $max) {
            $h .= '<span class="av sm more" data-tip="'.e(collect(array_slice($team, $max))->map(fn ($t) => $t[0]->name)->implode(', ')).'">+'.(count($team) - $max).'</span>';
        }

        return $h.'</span>';
    };
    $bar = fn (int $pct, string $lv = '') => '<div class="bar '.($pct >= 100 ? 'done' : $lv).'"><i style="width:'.max(0, min(100, $pct)).'%"></i></div>';
    $href = fn ($x) => $x instanceof Campaign ? route('campaign', $x) : route('project', $x);
    $stText = fn ($s) => $s === 'accepted' ? 'confirmed' : ($s === 'declined' ? 'declined' : 'waiting');
    $confirmChips = function ($p) use ($stText) {
        $h = '<span class="chips-col">';
        foreach (['pm' => 'PM', 'pic' => 'PIC'] as $role => $label) {
            $who = $p->members->where('role', $role);
            $done = $who->where('confirmation', 'accepted')->count();
            $dec = $who->contains('confirmation', 'declined');
            $cls = $dec ? 'c-red' : ($done === $who->count() ? 'c-green' : 'c-amber');
            $txt = $who->count() === 1 && $label === 'PIC' ? 'PIC '.$stText($who->first()->confirmation) : "{$label} {$done}/{$who->count()} ".($dec ? 'confirmed · 1 declined' : 'confirmed');
            $h .= '<span class="chip sm '.$cls.'" data-tip="'.e($who->map(fn ($m) => $m->user?->name.': '.$stText($m->confirmation))->implode(' · ')).'">'.e($txt).'</span>';
        }

        return $h.'</span>';
    };
    $links = function ($x) use ($ic) {
        $out = '';
        foreach (['staging' => ['flask-conical', 'Staging'], 'live' => ['globe', 'Live']] as $k => [$icon, $label]) {
            if ($l = $x->link($k)) {
                $out .= '<a class="lpill sm '.$k.'" href="'.e($l->url).'" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" data-tip="'.e($l->url).'">'.$ic($icon).$label.$ic('arrow-up-right').'</a>';
            }
        }

        return $out !== '' ? '<div class="lkc">'.$out.'</div>' : '<span class="muted">–</span>';
    };
    $when = function ($x) {
        if ($x->isClosed()) return ['', ''];
        $left = (int) today()->diffInDays($x->end_date, false);
        $start = (int) today()->diffInDays($x->start_date, false);
        $t = $start > 0 ? "starts in {$start} ".($start === 1 ? 'day' : 'days') : ($left < 0 ? 'ended '.-$left.' '.($left === -1 ? 'day' : 'days').' ago' : "{$left} ".($left === 1 ? 'day' : 'days').' left');

        return [$t, $start > 0 ? 'c-sky' : ($left < 0 ? 'c-red' : ($left <= 7 ? 'c-amber' : 'c-gray'))];
    };
    // row actions (mock wlActions): one visible button + the ⋯ menu
    $actions = function ($x) use ($a, $ic) {
        $w = $this->word($x); $key = ($x instanceof Campaign ? 'c' : 'p').$x->id; $main = ''; $more = [];
        if ($x->isShelved()) {
            if ($a->canStatus($x)) $main = '<button type="button" class="icon-btn bd" data-tip="Restore '.$w.' from the Archive" aria-label="Restore '.$w.' from the Archive" wire:click="openStatus(\'restore\', \''.$key.'\')">'.$ic('archive-restore').'</button>';
            if ($a->canDelete($x)) $more[] = ['trash-2', 'Delete permanently', 'Cannot be undone', "openDelete('{$key}')", true];
        } else {
            if ($a->canEdit($x) && ! $x->isClosed()) $main = '<button type="button" class="icon-btn bd" data-tip="Edit '.$w.'" aria-label="Edit '.$w.'" wire:click="openEdit(\''.$key.'\')">'.$ic('pencil').'</button>';
            if ($a->canStatus($x)) {
                if ($x->status === 'active') $more[] = ['pause', 'Put on hold', 'Pause it for a while', "openStatus('hold', '{$key}')", false];
                if ($x->status === 'paused') $more[] = ['play', "Restart {$w}", 'Back to active', "openStatus('restart', '{$key}')", false];
                if (! $x->isClosed() && ! $x instanceof \App\Models\Campaign) $more[] = $x->features_done_on ? ['flag-off', 'Undo features finished', 'Back to building features', "openStatus('undo', '{$key}')", false]
                    : ['flag', 'Finish features', 'Mark that building is done. The stage stays', "openStatus('feat', '{$key}')", false];
                $more[] = ['archive', 'Archive', 'Stop it and move it to the Archive', "openStatus('archive', '{$key}')", true];
            }
        }
        $menu = $more ? '<details class="mm wl-dd" ontoggle="wlMenuPos(this)"><summary class="icon-btn bd" data-tip="More actions" aria-label="More actions for '.e($x->name).'">'.$ic('ellipsis').'</summary><div class="mmenu wl-menu">'
            .collect($more)->map(fn ($it) => '<button type="button" class="'.($it[4] ? 'dng' : '').'" onclick="this.closest(\'details\').open=false" wire:click="'.$it[3].'"><span class="mi">'.$ic($it[0]).'</span><span class="mt"><b>'.e($it[1]).'</b><small>'.e($it[2]).'</small></span></button>')->implode('').'</div></details>' : '';

        return $main.$menu;
    };
    $sorts = ['def:1' => 'Sort: Open first, urgent first', 'name:1' => 'Sort: Name A–Z', 'stage:1' => 'Sort: Stage', 'end:1' => 'Sort: End date (soonest)', 'end:-1' => 'Sort: End date (latest)', 'prog:1' => 'Sort: Progress (lowest)', 'id:1' => 'Sort: ID'];
    $isStatusTab = ! in_array($tab, ['all', 'project', 'campaign'], true);
    $chips = array_filter([
        'tab' => $isStatusTab ? 'Status: '.collect(WorkList::TABS)->firstWhere(0, $tab)[1] : null,
        'card' => $card !== '' ? 'Card: '.collect(WorkList::CARDS)->firstWhere(0, $card)[1] : null,
        'fClient' => $fClient !== '' ? "Client: {$fClient}" : null,
        'fLead' => $fLead !== '' ? 'Managed by: '.($people->firstWhere('id', (int) $fLead)?->name ?? '—') : null,
    ]);
    $pageKeys = $rows->pluck('key');
    $onPage = $pageKeys->intersect($sel)->count();
    $allOn = $pageKeys->isNotEmpty() && $onPage === $pageKeys->count();
    $cols = $canBulk ? 10 : 9;
@endphp
<div>
    {{-- 1. waiting for your confirmation --}}
    @if ($this->pending->isNotEmpty())
        @php $pend = $this->pending; @endphp
        <div class="pw"><div class="pw-h"><span class="pw-i"><x-ic name="circle-check" /></span><div><b>{{ $pend->count() }} {{ $pend->count() === 1 ? 'project is' : 'projects are' }} waiting to start</b><span class="s">Any one of its Project Managers, PIC or Designers can start it.</span></div></div>
            @foreach ($pend as $r)
                <div class="pw-r" wire:key="pw-{{ $r['key'] }}"><div class="pw-m"><b>{{ $r['name'] }} {!! $priChip($r['pri']) !!}</b><div class="meta"><span class="role">{{ ['pm' => 'Project Manager', 'pic' => 'PIC', 'designer' => 'Designer'][$r['x']->pendingFor($me)] }}</span><span>{{ $r['clients'][0] }}</span><span>Opened by {{ $r['x']->opener?->name ?? '—' }} on {{ $r['x']->opened_on?->format('d/m/y') }}</span><span>{{ $r['x']->start_date->format('d/m/y') }} → {{ $r['x']->end_date->format('d/m/y') }}</span></div></div>
                    <button type="button" class="btn sm" wire:click="openConfirm('{{ $r['key'] }}')"><x-ic name="play" />Start project</button></div>
            @endforeach
        </div>
    @endif

    {{-- 2. count cards --}}
    <div class="grid6">
        @foreach (WorkList::CARDS as [$k, $label, $color])
            @php $n = $all->filter(fn ($r) => $this->inCard($r, $k))->count(); @endphp
            <button type="button" class="card stat {{ $card === $k ? 'on' : '' }}" aria-pressed="{{ $card === $k ? 'true' : 'false' }}" wire:click="setCard('{{ $k }}')"><b style="color:{{ $n || $k === 'open' ? ($color ?: 'inherit') : 'inherit' }}">{{ $n }}</b><span class="small muted">{{ $label }}</span></button>
        @endforeach
    </div>

    <section class="card">
        <div class="tabs">
            @foreach (array_slice(WorkList::TABS, 0, 3) as [$k, $l])
                <button type="button" class="tab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')">{{ $l }} <span class="n">{{ $base->filter(fn ($r) => $this->inTab($r, $k))->count() }}</span></button>
            @endforeach
        </div>
        <div class="toolbar">
            <div class="search"><x-ic name="search" />
                <input wire:model.live.debounce.150ms="q" placeholder="Search by name, client or person" aria-label="Search projects and campaigns" autocomplete="off">
                <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
            </div>
            <x-filter-pop :count="count($chips)" clear="clearFilters">
            <div class="flp-r"><label>Status</label><select class="input sel {{ $isStatusTab ? 'on' : '' }}" aria-label="Filter by status" wire:change="setTab($event.target.value || 'all')">
                <option value="">Any status</option>
                @foreach (array_slice(WorkList::TABS, 3) as [$k, $l])<option value="{{ $k }}" @selected($tab === $k)>{{ $l }} ({{ $base->filter(fn ($r) => $this->inTab($r, $k))->count() }})</option>@endforeach
            </select></div>
            <div class="flp-r"><label>Client</label><select class="input sel {{ $fClient !== '' ? 'on' : '' }}" aria-label="Filter by client" wire:model.live="fClient">
                <option value="">All clients</option>@foreach ($clients as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select></div>
            <div class="flp-r"><label>Managed By</label><select class="input sel {{ $fLead !== '' ? 'on' : '' }}" aria-label="Filter by manager" wire:model.live="fLead">
                <option value="">Managed by anyone</option>@foreach ($people as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select></div>
            </x-filter-pop>
            <select class="input sel m-only" aria-label="Sort" wire:change="sortPick($event.target.value)">
                @foreach ($sorts as $v => $l)<option value="{{ $v }}" @selected($v === $sort.':'.($sort === 'def' ? 1 : $dir))>{{ $l }}</option>@endforeach
            </select>
            <button type="button" class="btn sec" wire:click="export(false)"><x-ic name="download" />Export CSV</button>
        </div>
        @if ($chips)
            <div class="fchips">
                @foreach ($chips as $prop => $label)<button type="button" class="fchip" wire:click="{{ $prop === 'tab' ? "setTab('all')" : "\$set('{$prop}', '')" }}">{{ $label }}<x-ic name="x" /></button>@endforeach
                <button type="button" class="link small" wire:click="clearFilters">Clear all</button>
            </div>
        @endif

        @if ($canBulk && ($nSel = $all->whereIn('key', $sel)->count()))
            <div class="bulk" role="region" aria-label="Bulk actions"><b>{{ $nSel }} selected</b>
                <button type="button" class="btn sm sec" wire:click="export(true)"><x-ic name="download" />Export CSV</button>
                @if ($tab === 'arch')
                    <button type="button" class="btn sm sec" wire:click="openStatus('restore')"><x-ic name="archive-restore" />Restore</button>
                    <button type="button" class="btn sm danger-o" wire:click="openDelete"><x-ic name="trash-2" />Delete</button>
                @else
                    <button type="button" class="btn sm sec" wire:click="openStatus('hold')"><x-ic name="pause" />Put on hold</button>
                    <button type="button" class="btn sm sec" wire:click="openStatus('feat')"><x-ic name="flag" />Finish features</button>
                    <button type="button" class="btn sm danger-o" wire:click="openStatus('archive')"><x-ic name="archive" />Archive</button>
                @endif
                <button type="button" class="btn sm sec end" wire:click="clearSelection"><x-ic name="x" />Clear selection</button>
            </div>
        @endif

        <div class="scroll mcards"><table class="tbl wl mcards">
            <thead><tr>
                @if ($canBulk)<th class="cbcol"><input type="checkbox" class="cb" @checked($allOn) data-mixed="{{ $onPage && ! $allOn ? '1' : '0' }}" aria-label="Select all on this page" wire:click="selectPage($event.target.checked)"></th>@endif
                {!! $th('id', 'ID') !!}{!! $th('name', 'Name') !!}<th>Company</th>{!! $th('stage', 'Stage') !!}<th>Managed by</th>{!! $th('end', 'Start to end') !!}{!! $th('prog', 'Tasks') !!}<th>Links</th><th>Actions</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                @php
                    $x = $r['x']; $camp = $r['kind'] === 'Campaign'; $key = $r['key'];
                    [$cs, $cc] = $camp ? $x->stage() : [$x->stageLabel(), $x->stageClass()];
                    [$whenTxt, $whenCls] = $when($x);
                    $warn = ($r['overdue'] ? '<span class="chip sm c-red">'.$r['overdue'].' overdue '.($camp ? ($r['overdue'] === 1 ? 'brand task' : 'brand tasks') : ($r['overdue'] === 1 ? 'task' : 'tasks')).'</span>' : '')
                        .($r['pastEnd'] ? '<span class="chip sm c-red">Past end date</span>' : '').($x->is_archived ? '<span class="chip sm c-gray">Archived</span>' : '');
                    $cl = $r['clients'];
                    $clientLine = ($cl[0] ?? 'Internal') === 'Internal' ? '<span class="who-line">'.$ic('house').'Internal</span>'
                        : ($cl ? '<span class="who-line" title="'.e(implode(', ', $cl)).'">'.$ic('building-2').e($cl[0]).(count($cl) > 1 ? '<span class="who-more" data-tip="'.e(implode(', ', array_slice($cl, 1))).'">+'.(count($cl) - 1).' more</span>' : '').'</span>' : '');
                    $go = $href($x);
                    $isSel = in_array($key, $sel, true);
                    $left = (int) today()->diffInDays($x->end_date, false);
                @endphp
                <tr class="rlink mrow {{ $isSel ? 'sel' : '' }}" tabindex="0" wire:key="wl-{{ $key }}" onclick="location.href='{{ $go }}'" onkeydown="if(event.key==='Enter'&&event.target===this)location.href='{{ $go }}'">
                    @if ($canBulk)<td class="cbcol" onclick="event.stopPropagation()"><input type="checkbox" class="cb" value="{{ $key }}" wire:model.live="sel" aria-label="Select {{ $r['name'] }}"></td>@endif
                    <td class="idcol"><span class="idtag">{{ $r['code'] }}</span><div class="nm-k"><span class="kind {{ $camp ? 'camp' : '' }}">{{ $r['kind'] }}</span></div></td>
                    <td class="namecol"><div class="nm"><b>{{ $r['name'] }}</b>{!! $priChip($r['pri']) !!}</div>@if ($warn)<div class="wc">{!! $warn !!}</div>@endif</td>
                    <td class="cocol">{!! $clientLine !!}</td>
                    <td><span class="chip {{ $cc }}">{{ $cs }}</span>
                        @if ($camp)<div style="margin-top:6px"><span class="chip sm c-gray">{{ $r['done'] }} of {{ $r['total'] }} live</span></div>
                        @elseif (($x->stage === 1 && $x->isLive()) || $x->anyDeclined())<div style="margin-top:6px">{!! $confirmChips($x) !!}</div>@endif
                        @if ($x->status === 'paused' && $x->hold_category)<div style="margin-top:6px"><span class="chip sm c-orange">{{ $x->hold_category }}</span></div>@endif
                        @if ($x instanceof \App\Models\Campaign ? $x->allFeaturesLive() : $x->features_done_on)<div style="margin-top:6px"><span class="chip sm c-green" data-tip="{{ $x instanceof \App\Models\Campaign ? 'Every brand task is Live' : 'Recorded by '.$x->featuresDoneBy?->name.' on '.$x->features_done_on->format('d/m/y') }}"><x-ic name="{{ $x instanceof \App\Models\Campaign ? 'rocket' : 'flag' }}" />{{ $x instanceof \App\Models\Campaign ? 'All features live' : 'Features finished' }}</span></div>@endif</td>
                    <td onclick="event.stopPropagation()"><button type="button" class="mgd-btn" wire:click="openTeam('{{ $key }}')" aria-label="Managed by {{ collect($r['team'])->map(fn ($t) => $t[0]->name)->implode(', ') }} · show the list">{!! $avStack($r['team']) !!}</button></td>
                    <td class="nowrap datec" data-tip="{{ $x->start_date->format('d/m/y') }} → {{ $x->end_date->format('d/m/y') }}"><div class="due {{ ! $x->isClosed() && $left < 0 ? 'late' : '' }}">{{ $x->end_date->format('d M Y') }}</div>@if ($whenTxt)<div class="when {{ $whenCls === 'c-red' ? 'late' : ($whenCls === 'c-amber' ? 'soon' : '') }}">{{ ucfirst($whenTxt) }}</div>@endif</td>
                    <td class="taskcol"><span class="small">{{ $r['done'] }} of {{ $r['total'] }} {{ $camp ? 'live' : 'done' }}</span>{!! $bar($r['pct']) !!}<span class="xs muted">{{ $r['pct'] }}%</span></td>
                    <td class="lkcol">{!! $links($x) !!}</td>
                    <td onclick="event.stopPropagation()"><div class="tact">{!! $actions($x) !!}</div></td>
                    {{-- phones only: the same row as a card --}}
                    <td class="mc" colspan="{{ $cols }}">
                        <div class="mc-top">
                            @if ($canBulk)<input type="checkbox" class="cb" value="{{ $key }}" wire:model.live="sel" aria-label="Select {{ $r['name'] }}" onclick="event.stopPropagation()">@endif
                            {{-- Project / Campaign tag + stage on their own line above the name (user 2026-11-25) --}}
                            <span class="mc-t"><span class="mc-tags"><span class="kind {{ $camp ? 'camp' : '' }}">{{ $r['kind'] }}</span><span class="chip sm {{ $cc }}">{{ $cs }}</span></span><b>{{ $r['name'] }}</b><small>{{ $r['code'] }} · {{ $cl[0] ?? 'Internal' }}</small></span>
                        </div>
                        <div class="mc-mid">
                            <div class="mc-meta"><span>Due {{ $x->end_date->format('d/m/y') }}@if ($whenTxt) · {{ $whenTxt }}@endif<br>{{ $r['done'] }} of {{ $r['total'] }} {{ $camp ? 'live' : 'done' }} · {{ $r['pct'] }}%</span>{!! $warn !!}</div>
                            <span onclick="event.stopPropagation()" wire:click="openTeam('{{ $key }}')">{!! $avStack($r['team'], 3) !!}</span>
                        </div>
                        <div class="mc-act" onclick="event.stopPropagation()"><span class="mc-grow">{!! $links($x) !!}</span>{!! $actions($x) !!}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $cols }}"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>Nothing here</h3><p class="muted small">{{ $q !== '' || $card !== '' || $fClient !== '' || $fLead !== '' ? 'Try clearing the search or a filter.' : 'No projects or campaigns in this list yet.' }}</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>

        <div class="pager">
            <span class="small muted">{{ $from }}–{{ $to }} of {{ $total }}</span>
            <div class="pager-r">
                <label class="small muted pgs">Rows per page
                    <select wire:model.live="size">@foreach (WorkList::SIZES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
                </label>
                <span class="pg">
                    <button type="button" class="icon-btn" @disabled($page <= 1) wire:click="goPage({{ $page - 1 }})" data-tip="Previous page" aria-label="Previous page"><x-ic name="chevron-left" /></button>
                    @foreach ($nums as $p)
                        @if ($p === '…')<span class="muted">…</span>@else<button type="button" class="pgn {{ $p === $page ? 'on' : '' }}" wire:click="goPage({{ $p }})">{{ $p }}</button>@endif
                    @endforeach
                    <button type="button" class="icon-btn" @disabled($page >= $this->pages) wire:click="goPage({{ $page + 1 }})" data-tip="Next page" aria-label="Next page"><x-ic name="chevron-right" /></button>
                </span>
            </div>
        </div>
    </section>

    @include('livewire.partials.work-list-popups')

    <livewire:new-project />
    <livewire:new-campaign />
</div>
