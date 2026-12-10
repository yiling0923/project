{{--
    Client › Projects & Campaigns — PMS-live Work list markup and classes (tabs, toolbar, th-sort, pager, phone cards: work-list.blade.php),
    columns and texts from the Meridian mockup (pgProjects for a client). docs/ui-standards.md #20.
--}}
@php
    use App\Livewire\ClientWork;
    use App\Models\Rollout;
    use App\Support\Icon;
    use App\Support\RolloutRules as RR;
    $ic = fn ($n) => Icon::svg($n);
    $all = $this->rows;
    $base = $this->base;
    $list = $this->list;
    $rows = $this->pageRows;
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
    $avStack = function (array $team, int $max = 4) {
        $h = '<span class="avs">';
        foreach (array_slice($team, 0, $max) as [$u, $role]) {
            $h .= '<span class="av sm" data-tip="'.e($u->name.' · '.$role).'" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span>';
        }
        if (count($team) > $max) {
            $h .= '<span class="av sm more" data-tip="'.e(collect(array_slice($team, $max))->map(fn ($t) => $t[0]->name)->implode(', ')).'">+'.(count($team) - $max).'</span>';
        }

        return $h.'</span>';
    };
    $segbar = function ($rs) {
        $h = '<div class="segbar" role="img" aria-label="'.e(collect(Rollout::STAGES)->map(fn ($s) => [$s, $rs->where('stage', $s)->count()])->filter(fn ($x) => $x[1])->map(fn ($x) => "{$x[1]} {$x[0]}")->implode(', ')).'">';
        foreach (Rollout::STAGES as $s) {
            if ($n = $rs->where('stage', $s)->count()) $h .= '<i style="flex:'.$n.';background:'.RR::COLOR[$s].'" data-tip="'.e($s).': '.$n.'"></i>';
        }

        return $h.'</div>';
    };
    $when = fn ($d) => $d->format('j M, H:i');   // Meridian date: 21 Dec, 10:00
    $attChips = fn ($r) => $r['done'] ? '' : ($r['att'] ? collect($r['att'])->map(fn ($a) => '<span class="chip sm '.$a[1].'">'.e($a[0]).'</span>')->implode('')
        : '<span class="chip sm c-green">'.$ic('check').'On track</span>');
    $sorts = ['next:1' => 'Sort: Next date', 'upd:-1' => 'Sort: Last updated (newest)', 'name:1' => 'Sort: Name A–Z', 'prog:1' => 'Sort: Progress (lowest)', 'prog:-1' => 'Sort: Progress (highest)'];
    $cols = 6;
@endphp
<div>

    <section class="card">
        <div class="tabs">
            @foreach (ClientWork::TABS as [$k, $l])
                <button type="button" class="tab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')">{{ $l }} <span class="n">{{ $base->filter(fn ($r) => $this->inTab($r, $k))->count() }}</span></button>
            @endforeach
        </div>
        <div class="toolbar">
            <div class="search"><x-ic name="search" />
                <input wire:model.live.debounce.150ms="q" placeholder="Search by name or client" aria-label="Search campaigns" autocomplete="off">
                <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
            </div>
            <x-filter-pop :count="($fLead !== '' ? 1 : 0)" clear="clearFilters">
            <div class="flp-r"><label>Managed By</label><select class="input sel {{ $fLead !== '' ? 'on' : '' }}" aria-label="Filter by manager" wire:model.live="fLead">
                <option value="">Managed by anyone</option>@foreach ($people as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select></div>
            </x-filter-pop>
            <select class="input sel m-only" aria-label="Sort" wire:change="sortPick($event.target.value)">
                @foreach ($sorts as $v => $l)<option value="{{ $v }}" @selected($v === $sort.':'.$dir)>{{ $l }}</option>@endforeach
            </select>
        </div>
        @if ($fLead !== '')
            <div class="fchips"><button type="button" class="fchip" wire:click="$set('fLead', '')">Managed by: {{ $people->firstWhere('id', (int) $fLead)?->name ?? '—' }}<x-ic name="x" /></button></div>
        @endif

        <div class="scroll mcards"><table class="tbl wl cwl mcards">
            <thead><tr>
                {!! $th('name', 'Name') !!}{!! $th('prog', 'Progress') !!}{!! $th('next', 'Next') !!}<th>Managed by</th><th>Needs attention</th>{!! $th('upd', 'Last updated') !!}
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                @php
                    $x = $r['x']; $n = $r['next']; [$at, $by] = $r['upd'];
                    $cl = $r['clients'];
                    $nextHtml = $r['done'] ? '<span class="cw-done">'.$ic('circle-check').'Complete</span>'
                        : ($n ? '<div class="small"><b>'.e($when($n->publish_at)).'</b></div><div class="xs muted">'.e($n->brand?->label().' · '.$n->feature?->name).'</div>' : '<span class="muted">—</span>');
                @endphp
                @php $go = route('client.campaign', $x); @endphp
                <tr class="rlink mrow" tabindex="0" wire:key="cw-{{ $r['key'] }}" onclick="location.href='{{ $go }}'" onkeydown="if(event.key==='Enter'&&event.target===this)location.href='{{ $go }}'">
                    <td class="namecol"><div class="nm-k"><span class="kind camp">Campaign</span></div><div class="nm"><b>{{ $r['name'] }}</b></div>@if ($cl)<span class="who-line" title="{{ implode(', ', $cl) }}"><x-ic name="building-2" />{{ $cl[0] }}</span>@endif</td>
                    <td class="taskcol">{!! $segbar($r['rolls']) !!}<span class="xs muted">{{ $r['live'] }}/{{ $r['act'] }} live</span></td>
                    <td class="cw-next">{!! $nextHtml !!}</td>
                    <td onclick="event.stopPropagation()"><button type="button" class="mgd-btn" wire:click="openTeam({{ $x->id }})" aria-label="Managed by {{ collect($r['team'])->map(fn ($t) => $t[0]->name)->implode(', ') }} · show the list">{!! $avStack($r['team']) !!}</button></td>
                    <td><div class="wc" style="margin-top:0">{!! $attChips($r) !!}</div></td>
                    <td class="nowrap"><div class="xs" data-tip="{{ $at->format('d/m/y H:i') }}">{{ $at->diffForHumans() }}</div>@if ($by)<div class="xs muted">{{ strtok($by->name, ' ') }}</div>@endif</td>
                    {{-- phones only: the same row as a card --}}
                    <td class="mc" colspan="{{ $cols }}">
                        <div class="mc-top">
                            <span class="mc-t"><b>{{ $r['name'] }}</b><small>Campaign · {{ $cl[0] ?? '' }}</small></span>
                            <span class="chip sm c-gray">{{ $r['live'] }}/{{ $r['act'] }} live</span>
                        </div>
                        <div class="mc-mid">
                            <div class="mc-meta"><span>@if ($r['done'])Complete @elseif ($n)Next {{ $when($n->publish_at) }} · {{ $n->brand?->label() }} · {{ $n->feature?->name }}@else No go-live date yet @endif<br>Updated {{ $at->diffForHumans() }}@if ($by) · {{ strtok($by->name, ' ') }}@endif</span>{!! $attChips($r) !!}</div>
                            <span onclick="event.stopPropagation()" wire:click="openTeam({{ $x->id }})">{!! $avStack($r['team'], 3) !!}</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $cols }}"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>Nothing here</h3><p class="muted small">{{ $q !== '' || $fLead !== '' ? 'Try clearing the search or a filter.' : ($tab === 'attention' ? 'Everything is on track.' : 'No campaigns in this list yet.') }}</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>

        <div class="pager">
            <span class="small muted">{{ $from }}–{{ $to }} of {{ $total }}</span>
            <div class="pager-r">
                <label class="small muted pgs">Rows per page
                    <select wire:model.live="size">@foreach (ClientWork::SIZES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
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

    @if ($teamId && ($teamOf = $this->rows->firstWhere('x.id', $teamId)['x'] ?? null))
        @include('livewire.partials.client-team-popup')
    @endif
</div>
