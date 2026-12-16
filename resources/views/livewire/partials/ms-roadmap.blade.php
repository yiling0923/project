{{-- Milestones › Roadmap (mock msRoadmap): the milestones on one line from start to end; click one to open it in the Timeline. --}}
@php
    use App\Enums\TaskStatus;
    use Illuminate\Support\Carbon;
    $today = today();
    $lastDue = $ms->last()->due_date;
    $a0 = $p->start_date->lt($today) ? $p->start_date->copy() : $today->copy();
    $a1 = $p->end_date->gt($lastDue) ? $p->end_date->copy() : $lastDue->copy();
    $total = max(1, $a0->diffInDays($a1));
    $pos = fn ($d) => min(100, max(0, $a0->diffInDays(Carbon::parse($d), false) / $total * 100));
    $rinfo = $ms->values()->map(function ($m, $i) use ($p, $today) {
        $L = $this->msTasks($m); $st = \App\Support\ProjectStages::milestoneStatus($m, $p->tasks, $p); $rdy = $st === 'ready'; $st = $rdy ? 'now' : $st;
        return ['m' => $m, 'i' => $i, 'L' => $L, 'st' => $st, 'rdy' => $rdy, 'late' => $st !== 'done' && $m->due_date->lt($today), 'pct' => $L->count() ? (int) round($L->avg(fn ($t) => $t->prog())) : 0, 'lateT' => $L->filter->isOverdue()];
    });
    $cc = fn ($r) => $r['late'] ? 'lt' : ($r['st'] === 'done' ? 'dn' : ($r['st'] === 'now' ? 'bl' : 'nx'));
    $tip = fn ($r) => implode("\n", array_filter([$r['m']->name, 'Due '.$fmt($r['m']->due_date).' · '.($r['m']->owner?->name ?? '—'),
        $r['late'] ? $r['m']->due_date->diffInDays($today).' days late' : ($r['st'] === 'done' ? 'Done' : ($r['st'] === 'now' ? ($r['rdy'] ? 'All tasks done' : 'In progress') : 'Not started')),
        $r['L']->where('status', TaskStatus::Done)->count().' of '.$r['L']->count().' tasks done · '.$r['pct'].'%', $r['lateT']->count() ? $r['lateT']->count().' overdue tasks' : '']));
@endphp
<div class="rm-w"><div class="rm-rail"><span class="rm-e" style="left:0">{{ $fmt($a0) }}</span><span class="rm-e" style="left:100%">{{ $fmt($a1) }}</span><i class="rm-f" style="width:{{ $pos($today) }}%"></i>
    <div class="rm-td {{ $pos($today) > 80 ? 'end' : '' }}" style="left:{{ $pos($today) }}%"><em>Today · {{ $fmt($today) }}</em><u></u></div>
    @foreach ($rinfo as $r)<button type="button" class="rm-pt {{ $cc($r) }}" style="left:{{ $pos($r['m']->due_date) }}%" data-tip="{{ $tip($r) }}" aria-label="{{ $r['m']->name }}" wire:click="openInTimeline({{ $r['m']->id }})">{{ $r['i'] + 1 }}</button>@endforeach</div>
    <div class="rm-cards">
        @foreach ($rinfo as $r)
            @php $ago = (int) $r['m']->due_date->diffInDays($today, false); $stx = $r['late'] && $ago > 0 ? $days($ago).' late · '.$r['pct'].'%' : ($r['st'] === 'done' ? 'Done' : ($r['st'] === 'now' ? ($r['rdy'] ? 'All tasks done' : 'In progress · '.$r['pct'].'%') : 'Not started')); @endphp
            <button type="button" class="rm-c {{ $cc($r) }}" data-tip="{{ $tip($r) }}" wire:click="openInTimeline({{ $r['m']->id }})"><span class="n">{{ $r['i'] + 1 }}</span><b>{{ $r['m']->name }}</b><span class="d">{{ $fmt($r['m']->due_date) }} · {{ $r['m']->owner?->name }}</span><span class="pb"><i style="width:{{ $r['pct'] }}%"></i></span><span class="s">{{ $stx }}</span></button>
        @endforeach
    </div>
    <div class="gt-lg"><span><i class="lg done"></i>Done</span><span><i class="lg now"></i>In progress</span><span><i class="lg next"></i>Not started</span><span><i class="lg late"></i>Overdue</span><span><i class="lg td"></i>Today</span><span class="muted">Click a milestone to open it in the Timeline.</span></div></div>
