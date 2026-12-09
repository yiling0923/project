{{-- Milestones › Timeline (mock msTimeline): one bar per milestone, its tasks under it when opened; zoom Week / Month / Whole project. --}}
@php
    use App\Enums\TaskStatus;
    use Illuminate\Support\Carbon;
    $today = today();
    $info = [];
    $prev = $p->start_date->copy();
    foreach ($ms as $i => $m) {
        $L = $this->msTasks($m);
        $st = \App\Support\ProjectStages::milestoneStatus($m, $p->tasks, $p);
        $rdy = $st === 'ready';
        $st = $rdy ? 'now' : $st;
        $late = $st !== 'done' && $m->due_date->lt($today);
        $start = $prev->lt($m->due_date) ? $prev->copy() : ($p->start_date->lt($m->due_date) ? $p->start_date->copy() : $m->due_date->copy());
        $lateT = $L->filter->isOverdue()->values();
        $mineT = $L->where('assignee_id', $me->id)->values();
        $info[] = ['m' => $m, 'i' => $i, 'L' => $L, 'st' => $st, 'rdy' => $rdy, 'late' => $late, 'start' => $start, 'pct' => $L->count() ? (int) round($L->avg(fn ($t) => $t->prog())) : 0,
            'lateT' => $lateT, 'mineT' => $mineT, 'flag' => $late || $lateT->isNotEmpty(), 'own' => $m->owner_id === $me->id || $mineT->isNotEmpty()];
        $prev = $m->due_date->copy();
    }
    $F = $filter;
    $nLate = collect($info)->where('flag', true)->count();
    $nMine = collect($info)->where('own', true)->count();
    $shown = collect($info)->filter(fn ($x) => $F === 'late' ? $x['flag'] : ($F === 'mine' ? $x['own'] : true))->values();
    $rows = [];
    foreach ($shown as $x) {
        $rows[] = ['k' => 'm'] + $x + ['end' => $x['m']->due_date, 'open' => in_array($x['m']->id, $tlOpen, true)];
        if (in_array($x['m']->id, $tlOpen, true)) {
            foreach ($this->groups($F === 'late' ? $x['lateT'] : ($F === 'mine' ? $x['mineT'] : $x['L'])) as $g) {
                $rep = $g->first(fn ($t) => ! in_array($t->status, [TaskStatus::InReview, TaskStatus::Done], true)) ?? $g->first();
                $w6 = $rep->due_date->copy()->subDays(6);
                $ss = $g->map(fn ($t) => $t->started_on ?? ($x['start']->gt($w6) ? $x['start'] : $w6))->sort()->first();
                $rows[] = ['k' => 't', 't' => $rep, 'g' => $g->count() > 1 ? $g : null, 'agg' => $g->count() > 1 ? $this->agg($g) : null,
                    'start' => $ss->lte($rep->due_date) ? $ss : $rep->due_date, 'end' => $rep->due_date, 'late' => $g->contains(fn ($t) => $t->isOverdue())];
            }
        }
    }
    $dates = collect([$p->start_date, $p->end_date, $today])->concat(collect($info)->pluck('start'))->concat($ms->pluck('due_date'))->sort()->values();
    $a0 = $dates->first()->copy()->subDay();
    $a1 = $dates->last()->copy()->addDays(2);
    $total = max(7, $a0->diffInDays($a1) + 1);
    $PXD = ['month' => 12, 'week' => 32][$zoom] ?? null;
    $W = $PXD ? max($total * $PXD, 320) : null;
    $X = fn ($d) => $a0->diffInDays(Carbon::parse($d), false) / $total * 100;
    $WD = fn ($a, $b) => max(1.2, (Carbon::parse($a)->diffInDays(Carbon::parse($b), false) + 1) / $total * 100);
    $MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $ticks = []; $minor = [];
    for ($d = $a0->copy(), $g = 0; $g < 800 && $d->lte($a1); $d = $d->addDay(), $g++) {
        if ($zoom === 'week') { if ($d->dayOfWeekIso === 1) $ticks[] = [$d->copy(), $d->day.' '.$MON[$d->month - 1]]; }
        else { if ($d->day === 1) $ticks[] = [$d->copy(), $MON[$d->month - 1].($d->month === 1 ? ' '.$d->year : '')]; if ($zoom === 'month' && $d->dayOfWeekIso === 1) $minor[] = $d->copy(); }
    }
    if ($zoom !== 'week' && (! $ticks || $X($ticks[0][0]) > 7)) array_unshift($ticks, [$a0->copy(), $MON[$a0->month - 1]]);
    $wide = fn ($a, $b, $px, $pc) => $W ? $WD($a, $b) / 100 * $W >= $px : $WD($a, $b) >= $pc;
    $cls = fn ($r) => $r['late'] ? 'late' : ($r['k'] === 'm' ? $r['st'] : match ($r['t']->status) { TaskStatus::Done => 'done', TaskStatus::InReview => 'rev', TaskStatus::Blocked => 'blk', TaskStatus::NotStarted => 'next', default => 'now' });
    $msTip = fn ($r) => implode("\n", array_filter([$r['m']->name, 'Due '.$fmt($r['m']->due_date).' · '.($r['m']->owner?->name ?? '—'),
        $r['late'] ? $r['m']->due_date->diffInDays($today).' days late' : ($r['st'] === 'done' ? 'Done' : ($r['st'] === 'now' ? ($r['rdy'] ? 'All tasks done' : 'In progress') : 'Not started')),
        $r['L']->where('status', TaskStatus::Done)->count().' of '.$r['L']->count().' tasks done · '.$r['pct'].'%', $r['lateT']->count() ? $r['lateT']->count().' overdue tasks' : '']));
    $taskTip = fn ($t) => implode("\n", [$t->name, $t->assignee?->name.' · '.$t->status->value.' · '.$t->prog().'%', 'Due '.$fmt($t->due_date).($t->isOverdue() ? ' · '.$t->due_date->diffInDays($today).' days late' : ''), $t->started_on ? 'Started '.$fmt($t->started_on) : 'Not started yet']);
    $allOpen = $shown->isNotEmpty() && $shown->every(fn ($z) => in_array($z['m']->id, $tlOpen, true));
@endphp
<div class="gt-wrap{{ $full ? ' full' : '' }}" x-data x-on:keydown.escape.window="if (! document.getElementById('overlay')) $wire.set('full', false)">
    @if ($full)<div class="gt-fh"><h3>{{ $p->name }}: milestone timeline</h3><span class="xs muted">Press Esc to close</span></div>@endif
    <div class="gt-ctl"><div class="gt-chips">
            <button type="button" class="gt-chip {{ $F === 'all' ? 'on' : '' }}" wire:click="setFilter('all')">All</button>
            <button type="button" class="gt-chip red {{ $F === 'late' ? 'on' : '' }}" wire:click="setFilter('late')">Overdue · {{ $nLate }}</button>
            <button type="button" class="gt-chip {{ $F === 'mine' ? 'on' : '' }}" wire:click="setFilter('mine')">Mine · {{ $nMine }}</button></div>
        <div class="kseg" role="group" aria-label="Zoom">@foreach ([['week', 'Week'], ['month', 'Month'], ['fit', 'Whole project']] as [$k, $l])<button type="button" class="{{ $zoom === $k ? 'on' : '' }}" aria-pressed="{{ $zoom === $k ? 'true' : 'false' }}" wire:click="setZoom('{{ $k }}')">{{ $l }}</button>@endforeach</div>
        <button type="button" class="btn sm sec" x-on:click="@if ($zoom === 'fit') $wire.setZoom('month').then(() => tlJump()) @else tlJump() @endif"><x-ic name="locate" />Jump to today</button><span class="sp"></span>
        <button type="button" class="btn sm sec" wire:click="expandAll({{ $allOpen ? 'false' : 'true' }}, @js($shown->map(fn ($z) => $z['m']->id)->all()))"><x-ic :name="$allOpen ? 'chevrons-down-up' : 'chevrons-up-down'" />{{ $allOpen ? 'Collapse all' : 'Expand all' }}</button>
        <x-ib :icon="$full ? 'minimize-2' : 'maximize-2'" :tip="$full ? 'Close full screen' : 'Full screen'" tone="bd" wire:click="$toggle('full')" /></div>
    <div class="gt-w"><div class="scroll drag" id="gt-scroll" x-init="$nextTick(() => tlJump())"><div class="gt{{ $W ? '' : ' fit' }}" style="{{ $W ? '--w:'.$W.'px' : '' }}">
        <div class="gt-hd"><div class="gt-l"><span class="xs muted" style="font-weight:700;letter-spacing:.06em">MILESTONE</span></div><div class="gt-t">@foreach ($ticks as [$d, $l])<span class="gt-tk" style="left:{{ $X($d) }}%">{{ $l }}</span>@endforeach<span class="gt-tdl" style="left:{{ $X($today) }}%">Today</span></div></div>
        <div class="gt-body"><div class="gt-gl">@foreach ($minor as $d)<i class="mn" style="left:{{ $X($d) }}%"></i>@endforeach @foreach ($ticks as [$d])<i style="left:{{ $X($d) }}%"></i>@endforeach<b class="gt-today" style="left:{{ $X($today) }}%"></b></div>
        @forelse ($rows as $r)
            @if ($r['k'] === 'm')
                @php
                    $ago = (int) $r['end']->diffInDays($today, false); $c = $cls($r); $over = $r['late'] && $r['end']->lt($today); $endX = $over ? $today : $r['end'];
                    $txt = $r['st'] === 'done' ? 'Done' : ($r['st'] === 'next' ? $r['m']->name.' · not started' : $r['m']->name.' · '.$r['pct'].'%'); $need = mb_strlen($txt) * 7.4 + 26;
                    $inside = ! $r['late'] && ($r['st'] === 'done' ? $wide($r['start'], $r['end'], 70, 6) : $wide($r['start'], $r['end'], $need, $need / 6.4)); $near = $X($r['end']) > 70;
                @endphp
                <div class="gt-r m" wire:key="gtm-{{ $r['m']->id }}"><div class="gt-l"><button type="button" class="gt-tg{{ $r['open'] ? ' open' : '' }}" aria-expanded="{{ $r['open'] ? 'true' : 'false' }}" aria-label="{{ $r['open'] ? 'Hide' : 'Show' }} tasks of {{ $r['m']->name }}" wire:click="toggle('tlOpen', {{ $r['m']->id }})"><x-ic name="chevron-right" /></button>
                    <span class="dot {{ $r['late'] ? 'late' : $r['st'] }}">@if ($r['st'] === 'done')<x-ic name="check" />@else{{ $r['i'] + 1 }}@endif</span>
                    <div class="gt-n"><b>{{ $r['m']->name }}</b><span class="{{ $r['late'] ? 'red' : '' }}">@if ($r['late'])Overdue {{ $days($ago) }} · @endif Due {{ $fmt($r['m']->due_date) }} · {{ $r['m']->owner?->name }}@if ($r['L']->count()) · {{ $r['L']->where('status', TaskStatus::Done)->count() }}/{{ $r['L']->count() }} tasks @endif</span></div>
                    @if ($ok)<x-ib icon="pencil" tip="Edit milestone" wire:click="openMilestone({{ $r['m']->id }})" />@endif</div>
                    <div class="gt-t"><div class="gt-bar m {{ $c }}" style="left:{{ $X($r['start']) }}%;width:{{ $WD($r['start'], $r['end']) }}%" data-tip="{{ $msTip($r) }}"><i style="width:{{ $r['pct'] }}%"></i>@if ($inside)<span>{{ $txt }}</span>@endif</div>
                        @if ($over)<div class="gt-ext" style="left:{{ $X($r['end']->copy()->addDay()) }}%;width:{{ $WD($r['end']->copy()->addDay(), $today) }}%" data-tip="{{ $msTip($r) }}"></div>@endif
                        @unless ($inside)<span class="gt-ol{{ $r['late'] ? ' red' : '' }}" style="{{ $near && ! $r['late'] ? 'right:'.(100 - $X($r['start']) + 0.6).'%' : 'left:'.($X($endX->copy()->addDay()) + 0.6).'%' }}">@if ($r['late']){{ $r['m']->name }} · <b>{{ $days($ago) }} late</b> · {{ $r['pct'] }}%@else{{ $txt }}@endif</span>@endunless</div></div>
            @else
                @php $t = $r['t']; $c = $cls($r); $n = (int) $t->due_date->diffInDays($today, false); $pg = $r['agg']['pr'] ?? $t->prog(); $stv = $r['agg']['st'] ?? $t->status->value; @endphp
                <div class="gt-r t" wire:key="gtt-{{ $t->id }}"><div class="gt-l">@if ($r['g'])<span class="avs">@foreach ($r['g']->take(3) as $gt)<span class="av sm" style="{{ $gt->assignee?->avatarStyle() }}">{{ $gt->assignee?->initials() }}</span>@endforeach</span>@else<span class="av sm0" style="{{ $t->assignee?->avatarStyle() }}">{{ $t->assignee?->initials() }}</span>@endif
                    <div class="gt-n"><b>{{ $t->name }}</b><span class="{{ $r['late'] ? 'red' : '' }}">@if ($r['g']){{ $r['g']->map(fn ($x) => explode(' ', (string) $x->assignee?->name)[0])->implode(', ') }} · {{ $r['agg']['sub'] }}/{{ $r['g']->count() }} submitted @else{{ $t->assignee?->name }} · {{ $t->status->value }}@endif</span></div><x-ib icon="eye" tip="View task" onclick="{{ $openTask('view', $t->id) }}" /></div>
                    <div class="gt-t"><div class="gt-bar {{ $c }}" style="left:{{ $X($r['start']) }}%;width:{{ $WD($r['start'], $r['end']) }}%" data-tip="{{ $taskTip($t) }}"><i style="width:{{ $pg }}%"></i></div>
                        <span class="gt-ol{{ $r['late'] ? ' red' : '' }}" style="{{ $X($r['end']) > 80 ? 'right:'.(100 - $X($r['start']) + 0.4).'%' : 'left:'.($X($r['end']) + $WD($r['end'], $r['end']) + 0.4).'%' }}">@if ($r['late'])<b>{{ $days($n) }} late</b>@elseif ($stv === 'Done') Done @elseif ($stv === 'Blocked') Blocked @elseif ($stv === 'In review') In review @else {{ $pg }}%@endif</span></div></div>
            @endif
        @empty
            <div class="ms-none" style="text-align:center">{{ $F === 'late' ? 'Nothing is overdue.' : 'Nothing assigned to you in this project.' }}</div>
        @endforelse
        </div></div></div>
        <div class="gt-lg"><span><i class="lg done"></i>Done</span><span><i class="lg now"></i>In progress</span><span><i class="lg rev"></i>In review</span><span><i class="lg blk"></i>Blocked</span><span><i class="lg next"></i>Not started</span><span><i class="lg late"></i>Overdue (the red hatched part is the days late)</span><span><i class="lg td"></i>Today</span></div></div>
</div>
