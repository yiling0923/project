{{--
    Work › Time report — same markup and classes as the mock (js/time.js PAGES.time / drawTime).
    Phones: each person row becomes a card (td.mc); an open person's tasks show under the card with labels (pms.css "Time report").
    The mock's toolbar Sort select already works on phones, so there is no extra .m-only Sort select here.
--}}
@php
    use App\Livewire\TimeReport;
    use App\Support\Icon;
    use App\Support\WorkTime;
    $fmt = fn (int $m) => WorkTime::format($m);
    $fmtD = fn (string $iso) => $iso === '' ? '—' : substr($iso, 8, 2).'/'.substr($iso, 5, 2).'/'.substr($iso, 2, 2);   // 23/11/26 (user 2026-11-25)
    $bar = fn (int $pct, string $lv) => '<div class="bar '.($pct >= 100 ? 'done' : $lv).'"><i style="width:'.max(0, min(100, $pct)).'%"></i></div>';
    $chev = str_replace('<svg class="lucide ', '<svg class="chev lucide ', Icon::svg('chevron-right'));
    $lv = $this->level;
    $who = $lv === 1 ? 'How much time each person used to finish tasks, how often on time, and how often work comes back.'
        : ($lv === 'dept' && $this->myDept !== '' ? "The time you and your team ({$this->myDept}) used to finish tasks." : 'The time you used to finish your tasks.');
    $projs = $this->projects;
    $depts = $this->depts;
    $all = $this->totals;
    $tiles = [
        [$all['n'], 'Tasks finished', '', 'list-checks', 'green'],
        [$all['n'] ? round($all['ont'] * 100).'%' : '–', 'On time', '', 'clock', 'blue'],
        [$all['n'] ? $fmt($all['avg']) : '–', 'Avg time per task', '', 'timer', 'amber'],
        [$fmt($all['usedFin']), 'Total time used', '', 'hourglass', 'vio'],
        [$all['rew'], 'Sent back (rework)', $all['rew'] ? 'var(--red)' : '', 'undo-2', 'red'],
    ];
    $total = $this->people->count();
    $page = min($this->page, $this->pages);
    $a = $total ? ($page - 1) * $size + 1 : 0;
    $b = min($total, $page * $size);
    $nums = [];
    for ($p = 1; $p <= $this->pages; $p++) {
        if ($p === 1 || $p === $this->pages || abs($p - $page) <= 1) { $nums[] = $p; } elseif (end($nums) !== '…') { $nums[] = '…'; }
    }
@endphp
<div>

    <div class="grid6" id="tr-sum">
        @foreach ($tiles as [$n, $k, $c, $ico, $tone])
            <div class="card stat ov-tile"><span class="ov-ic t-{{ $tone }}"><x-ic :name="$ico" /></span><div><b style="color:{{ $c ?: 'inherit' }}">{{ $n }}</b><span class="small muted">{{ $k }}</span></div></div>
        @endforeach
    </div>

    <section class="card">
        <div class="toolbar">
            <div class="search"><x-ic name="search" />
                <input wire:model.live.debounce.150ms="q" placeholder="Search a person or task" aria-label="Search a person or task" autocomplete="off">
                <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
            </div>
            <x-filter-pop :count="(($fProj !== '' ? 1 : 0) + ($fDept !== '' ? 1 : 0))" clear="clearFilters">
            @if (count($projs) > 1)
                <div class="flp-r"><label>Project</label><select class="input sel {{ $fProj !== '' ? 'on' : '' }}" aria-label="All projects" wire:model.live="fProj">
                    <option value="">All projects</option>
                    @foreach ($projs as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach
                </select></div>
            @endif
            @if (count($depts) > 1)
                <div class="flp-r"><label>Department</label><select class="input sel {{ $fDept !== '' ? 'on' : '' }}" aria-label="All departments" wire:model.live="fDept">
                    <option value="">All departments</option>
                    @foreach ($depts as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
                </select></div>
            @endif
            <div class="flp-r"><label>Period</label><select class="input sel" aria-label="Period" wire:model.live="per">
                @foreach (TimeReport::PERIODS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select></div>
            </x-filter-pop>
            <select class="input sel" aria-label="Sort by" wire:model.live="sort">
                @foreach (TimeReport::SORTS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
            <button type="button" class="btn sec" id="tr-csv" wire:click="exportCsv" @disabled(! $this->list->count())><x-ic name="download" />Export CSV</button>
        </div>

        <div class="scroll mcards"><table class="tbl trt mcards">
            <thead><tr><th>Person</th><th>Finished</th><th>Time used</th><th>Avg per task</th><th>On time</th><th>Rework</th><th>Flagged days</th></tr></thead>
            <tbody>
                @forelse ($this->rows as $r)
                    @php
                        $s = $r['s']; $u = $r['u']; $isOpen = in_array($r['uid'], $open, true);
                        $pct = (int) round($s['ont'] * 100);
                        $onLv = $s['ont'] >= .9 ? 'done' : ($s['ont'] >= .7 ? 'amber' : 'red');
                        $chips = '<span class="chip sm '.($s['n'] ? 'c-green' : 'c-gray').'">'.$s['n'].' finished</span>'.($s['open'] ? '<span class="chip sm c-sky">'.$s['open'].' open</span>' : '');
                        $meta = collect([
                            $s['n'] ? 'Time used '.$fmt($s['usedFin']).($s['open'] && $s['usedOpen'] > 0 ? ' (+ '.$fmt($s['usedOpen']).' so far)' : '')
                                : ($s['open'] && $s['usedOpen'] > 0 ? $fmt($s['usedOpen']).' so far' : 'Time used –'),
                            $s['n'] ? $fmt($s['avg']).' per task' : null,
                            $s['rew'] ? 'Rework '.$s['rew'] : null,
                            $s['blk'] ? 'Flagged '.$s['blk'].' d' : null,
                        ])->filter()->implode(' · ');
                    @endphp
                    <tr class="rlink trp mrow {{ $loop->odd ? 'zb' : '' }} {{ $isOpen ? 'open' : '' }}" tabindex="0" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" wire:key="tr-{{ $r['uid'] }}" wire:click="toggle({{ $r['uid'] }})" x-on:keydown.enter="$wire.toggle({{ $r['uid'] }})">
                        <td><span class="who-c">{!! $chev !!}<span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span class="trn"><b>{{ $r['n'] }}</b><small>{{ $u->personLine() }}</small></span></span></td>
                        <td><div class="trch">{!! $chips !!}</div></td>
                        <td>@if ($s['n'])<b data-tip="{{ WorkTime::tip($s['usedFin']) }}">{{ $fmt($s['usedFin']) }}</b>@else–@endif @if ($s['open'] && $s['usedOpen'] > 0)<div class="xs muted">+ {{ $fmt($s['usedOpen']) }} so far</div>@endif</td>
                        <td>@if ($s['n']){{ $fmt($s['avg']) }}<div class="xs muted">per task</div>@else–@endif</td>
                        <td class="trot">@if ($s['n'])<span class="small">{{ $s['on'] }} of {{ $s['n'] }} on time</span>{!! $bar($pct, $onLv) !!}<span class="xs muted">{{ $pct }}%</span>@else–@endif</td>
                        <td>{{ $s['rew'] ?: '–' }}</td>
                        <td>{{ $s['blk'] ? $s['blk'].' d' : '–' }}</td>
                        {{-- phones only: the same row as a card (top: name + finished / open · middle: time + avatar · on-time bar · bottom: show tasks) --}}
                        <td class="mc" colspan="7">
                            <div class="mc-top"><span class="mc-t"><b>{{ $r['n'] }}</b><small>{{ $u->personLine() }}</small></span><div class="trch">{!! $chips !!}</div></div>
                            <div class="mc-mid"><div class="mc-meta"><span>{{ $meta }}</span></div><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span></div>
                            @if ($s['n'])<div class="trot"><span class="small">{{ $s['on'] }} of {{ $s['n'] }} on time · {{ $pct }}%</span>{!! $bar($pct, $onLv) !!}</div>@endif
                            <div class="mc-act"><span class="mc-grow xs muted">{{ $isOpen ? 'Hide the tasks' : 'Show each task' }}</span>
                                <button type="button" class="icon-btn" data-tip="{{ $isOpen ? 'Hide the tasks' : 'Show each task' }}" aria-label="{{ $isOpen ? 'Hide the tasks' : 'Show each task' }}" wire:click.stop="toggle({{ $r['uid'] }})">{!! $chev !!}</button></div>
                        </td>
                    </tr>
                    @if ($isOpen)
                        <tr class="trd" wire:key="trd-{{ $r['uid'] }}"><td colspan="7"><div class="trl h"><span>ID</span><span>Task</span><span>Started</span><span>Submitted</span><span>Time used</span><span>Due</span><span>Result</span><span>Notes</span></div>
                            @foreach (TimeReport::tasksOf($r['list']) as $x)
                                @php $notes = collect([$x['rework'] ? 'Returned '.$x['rework'].'×' : null, $x['blocked'] ? 'Flagged '.$x['blocked'].' d' : null])->filter()->implode(' · '); @endphp
                                <div class="trl"><span><span class="idtag">{{ $x['code'] }}</span></span><span style="min-width:0"><b style="display:block;font-weight:600">{{ $x['name'] }}</b><span class="xs muted">{{ $x['project'] }}</span></span>
                                    <span data-l="Started">{{ $fmtD($x['start']) }}</span><span data-l="Submitted">{{ $x['done'] !== '' ? $fmtD($x['done']) : '–' }}</span><span data-l="Time used" data-tip="{{ WorkTime::tip($x['used']) }}">{{ $fmt($x['used']) }}</span><span data-l="Due" class="{{ $x['done'] === '' && $x['due'] !== '' && $x['due'] <= now()->toDateString() ? 'due-red' : '' }}">{{ $fmtD($x['due']) }}</span>
                                    <span data-l="Result">@if ($x['done'] !== '')<span class="chip sm {{ $x['done'] <= $x['due'] ? 'c-green' : 'c-red' }}">{{ $x['done'] <= $x['due'] ? 'On time' : 'Late' }}</span>@else<span class="chip sm c-sky">In progress</span>@endif</span><span class="small muted" data-l="Notes">{{ $notes !== '' ? $notes : '–' }}</span></div>
                            @endforeach
                        </td></tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="muted" style="text-align:center;padding:28px">No finished or started tasks to show for this selection.</td></tr>
                @endforelse
            </tbody>
        </table></div>

        <div class="pager">
            <span class="small muted">{{ $a }}–{{ $b }} of {{ $total }}</span>
            <div class="pager-r">
                <label class="small muted pgs">Rows per page
                    <select wire:model.live="size">@foreach (TimeReport::SIZES as $sz)<option value="{{ $sz }}">{{ $sz }}</option>@endforeach</select>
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
</div>
