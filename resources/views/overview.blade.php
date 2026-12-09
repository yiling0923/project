{{-- Employee Dashboard = mock Overview (js/overview.js). A task row opens that task's view; reminders open what they are about (like the bell). --}}
@php
    $dueChip = function ($t) {
        if ($t->status->value === 'Done') return '';
        if ($t->isOverdue()) { $d = -$t->daysLeft(); return '<span class="chip sm c-red">'.$d.' '.($d === 1 ? 'day' : 'days').' late</span>'; }
        $cls = ['red' => 'c-red', 'amber' => 'c-amber'][$t->dueLevel()] ?? 'c-gray';
        $d = $t->daysLeft();
        return '<span class="chip sm '.$cls.'">'.($d === 0 ? 'Due today' : ($d === 1 ? 'Due tomorrow' : 'Due '.$t->due_date->format('d/m/y'))).'</span>';
    };
    $tRow = function ($t, string $act = '') use ($me, $dueChip) {
        $pri = $t->priority->value === 'urgent' ? '<span class="chip c-red sm">Urgent</span>' : ($t->priority->value === 'low' ? '<span class="chip c-gray sm">Low</span>' : '');
        $rw = $t->status->value === 'Rework' ? '<span class="chip sm c-red">'.\App\Support\Icon::svg('rotate-ccw').'Rework</span>' : '';
        return '<a class="ov-row" href="'.e(\App\Support\Waiting::taskLink($t, $me, $act)).'"><div class="ov-m"><b><span class="idtag">'.$t->code().'</span> '.e($t->name).' '.$pri.$rw.'</b><span class="xs muted">'.e($t->project->name).($t->assignee_id !== $me->id ? ' · '.e($t->assignee->name) : '').'</span></div>'
            .$dueChip($t).'<span class="chip sm '.$t->status->chip().'">'.$t->status->value.'</span><div class="ov-p"><span class="xs muted">'.$t->prog().'%</span><div class="bar '.($t->prog() >= 100 ? 'done' : '').'"><i style="width:'.$t->prog().'%"></i></div></div><div class="tact">'.\App\Support\Icon::svg('chevron-right').'</div></a>';
    };
    $first = strtok($me->name, ' ');
    $hour = (int) now()->format('G');
    $hello = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
    $canOpen = (new \App\Support\WorkAccess($me))->canOpen();
    $tileIc = ['My open tasks' => ['list-checks', 'blue'], 'Due within 2 days' => ['clock', 'amber'], 'My overdue tasks' => ['triangle-alert', 'red'], 'Stuck over' => ['circle-alert', 'red'],
        'Waiting for my review' => ['check', 'vio'], 'Waiting for my action' => ['bell', 'blue'], 'Late or flagged' => ['users', 'green'], 'Tasks in progress' => ['loader', 'blue'], 'Tasks done' => ['circle-check', 'green']];
    $tileIcon = function ($k) use ($tileIc) { foreach ($tileIc as $m => $v) { if (str_starts_with($k, $m)) return $v; } return ['circle', 'blue']; };
    $weekStart = today()->startOfWeek();
    $dueDays = $soon->map(fn ($x) => $x['d']->format('Y-m-d'))->merge($up->map(fn ($x) => $x['d']->format('Y-m-d')))->flip();
    $mon = fn ($d) => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][$d->month - 1];
    $stageChip = fn ($r) => '<span class="chip st-chip" style="--c:'.\App\Support\RolloutRules::COLOR[$r->stage].'">'.\App\Support\Icon::svg(\App\Support\RolloutRules::ICON[$r->stage]).e($r->stage).'</span>';
@endphp
<x-pms.shell title="Overview" crumb="Overview" current="overview">
    <div class="ov-hi"><div><div class="ov-date">{{ today()->format('l, j F Y') }}</div>
        <h2>{{ $hello }}, {{ $first }}</h2><div class="small muted">{{ $me->posLine() }} · {{ $rem->where('c', 'act')->count() + $reviews->count() }} {{ ($rem->where('c', 'act')->count() + $reviews->count()) === 1 ? 'item needs' : 'items need' }} your decision today</div></div>
        @if ($canOpen)<div class="ov-hb"><button type="button" class="btn sec" onclick="Livewire.dispatch('project-new')"><x-ic name="plus" />New Project</button><button type="button" class="btn" onclick="Livewire.dispatch('campaign-new')"><x-ic name="plus" />New Campaign</button></div>@endif</div>

    <div class="ov-tiles">
        @foreach ($tiles as [$n, $k, $color, $go])
            @php [$ico, $tone] = $tileIcon($k); @endphp
            <a class="card ov-tile" href="{{ $go }}"><span class="ov-ic t-{{ $tone }}"><x-ic :name="$ico" /></span><div><b style="color:{{ $n ? ($color ?: 'inherit') : 'inherit' }}">{{ $n }}</b><span class="small muted">{{ $k }}</span></div></a>
        @endforeach
    </div>

    <div class="ov-grid">
        <div class="ov-main">
            <section class="card pad ov-card"><div class="sh"><div><h3>To do now @if ($mine->count())<span class="cnt">{{ $mine->count() }}</span>@endif</h3><div class="small muted">Your open tasks, most urgent first</div></div>@if ($mine->count())<div class="sh-r"><a class="link small" href="{{ route('my-tasks') }}">See all {{ $mine->count() }}</a></div>@endif</div>
                @forelse ($todo as $t){!! $tRow($t) !!}@empty<div class="ov-empty">You are all caught up. No open tasks are assigned to you.</div>@endforelse
            </section>

            @if ($stuck->count())
                <section id="ov-stk" class="card pad ov-card stk"><div class="sh"><div><h3>Stuck items <span class="cnt bad">{{ $stuck->count() }}</span></h3><div class="small muted">Waiting more than {{ \App\Http\Controllers\OverviewController::STUCK_DAYS }} working days and nobody has acted</div></div></div>
                    @foreach ($stuck as $w)
                        <a class="ov-row" href="{{ $w['url'] }}"><div class="ov-m"><b>@if ($w['code'])<span class="idtag">{{ $w['code'] }}</span> @endif{{ $w['what'] }}</b><span class="xs muted">Waiting for {{ $w['who'] ?: '–' }} · {{ $w['sub'] }}</span></div><span class="chip sm {{ $w['n'] > 5 ? 'c-red' : 'c-amber' }}">{{ $w['n'] }} working days</span></a>
                    @endforeach
                </section>
            @endif

            @if ($reviews->count())
                <section id="ov-rv" class="card pad ov-card rv"><div class="sh"><div><h3>Waiting for your review <span class="cnt vio">{{ $reviews->count() }}</span></h3><div class="small muted">{{ $reviews->count() }} {{ $reviews->count() === 1 ? 'task was' : 'tasks were' }} sent for review</div></div></div>
                    @foreach ($reviews as $t){!! $tRow($t, 'accept') !!}@endforeach
                </section>
            @endif

            @if ($exts->count())
                <section class="card pad ov-card ex"><div class="sh"><div><h3>Extension requests awaiting you</h3><div class="small muted">Approve or reject. An approved extension moves the due date.</div></div></div>
                    @foreach ($exts as $t)
                        @php $x = $t->pendingExtension; @endphp
                        <a class="ov-row" href="{{ \App\Support\Waiting::taskLink($t, $me, 'extDecide') }}"><div class="ov-m"><b><span class="idtag">{{ $t->code() }}</span> {{ $t->name }}</b><span class="xs muted">{{ $x->requester->name }} · {{ $t->project->name }} · asked {{ $x->created_at->format('d/m/y') }}</span></div>
                            <span class="chip sm c-violet">+{{ $x->days }} {{ $x->days === 1 ? 'day' : 'days' }} → {{ $x->new_due_date->format('d/m/y') }}</span><span class="xs muted ov-why">{{ $x->reason_type }}: {{ $x->details }}</span><div class="tact"><span class="btn sm"><x-ic name="calendar-check" />Review</span></div></a>
                    @endforeach
                </section>
            @endif

            @if ($soon->count())
                <section class="card pad ov-card"><div class="sh"><div><h3>Due soon</h3><div class="small muted">Your tasks and brand tasks due in the next 7 days</div></div></div>
                    @foreach ($soon as $x)
                        @if ($x['kind'] === 'task')
                            <a class="ov-row2" href="{{ \App\Support\Waiting::taskLink($x['t'], $me) }}"><div class="dd"><b>{{ $x['d']->day }}</b><span>{{ $mon($x['d']) }}</span></div><div class="ov-m"><b><span class="idtag">{{ $x['t']->code() }}</span> {{ $x['t']->name }}</b><span class="xs muted">{{ $x['t']->project->name }}</span></div><span class="chip sm c-sky">Task</span></a>
                        @else
                            <a class="ov-row2" href="{{ route('campaign.roll', [$x['c'], $x['r']]) }}"><div class="dd"><b>{{ $x['d']->day }}</b><span>{{ $mon($x['d']) }}</span></div><div class="ov-m"><b><span class="idtag">{{ $x['r']->code() }}</span> {{ $x['r']->title }} · {{ $x['r']->brand->label() }}</b><span class="xs muted">{{ $x['c']->name }} · go-live {{ $x['r']->publish_at->format('d/m/y H:i') }}</span></div>{!! $stageChip($x['r']) !!}</a>
                        @endif
                    @endforeach
                </section>
            @endif

            <section class="card pad ov-card"><div class="sh"><div><h3>Coming up</h3><div class="small muted">Next 14 days</div></div></div>
                @forelse ($up as $x)
                    <a class="ov-row2" href="{{ $x['url'] }}"><div class="dd"><b>{{ $x['d']->day }}</b><span>{{ $mon($x['d']) }}</span></div><div class="ov-m"><b>@if ($x['code'])<span class="idtag">{{ $x['code'] }}</span> @endif{{ $x['n'] }}</b><span class="xs muted">{{ $x['s'] }}</span></div><span class="chip sm {{ ['Milestone' => 'c-violet', 'Go-live' => 'c-green'][$x['k']] ?? 'c-sky' }}">{{ $x['k'] }}</span></a>
                @empty
                    <div class="ov-empty">Nothing is due in the next 14 days.</div>
                @endforelse
            </section>

            @if ($watch->count())
                <section id="ov-watch" class="card pad ov-card"><div class="sh"><div><h3>Team watch</h3><div class="small muted">Late or flagged in the work you oversee</div></div></div>
                    @foreach ($watch as $t){!! $tRow($t) !!}@endforeach
                </section>
            @endif
        </div>

        <aside class="ov-side">
            {{-- Reminders (user 2026-11-25): 5 here; "+N more" opens the full list in a popup --}}
            @php
                $remRow = fn ($w) => '<button type="button" class="ov-rem" style="--c:'.e(\App\Http\Controllers\OverviewController::REM_C[$w['c']] ?? '#7a8aa8').'" onclick="Livewire.dispatch(\'bell-go\', '.e(json_encode(['t' => $w['lt'], 'id' => $w['lid'], 'nid' => $w['nid'], 'act' => $w['act'] ?? ''])).')"><b>'.e($w['t']).'</b><span class="xs muted">'.e($w['s']).'</span></button>';
            @endphp
            <section class="card pad ov-card ov-week"><div class="sh"><div><h3>This Week</h3></div><div class="sh-r"><span class="xs muted">{{ $weekStart->format('j M') }} – {{ $weekStart->addDays(6)->format('j M') }}</span></div></div>
                <div class="ov-cal">@foreach (range(0, 6) as $i)@php $d = $weekStart->addDays($i); @endphp<div class="{{ $d->isToday() ? 't' : '' }} {{ $dueDays->has($d->format('Y-m-d')) ? 'h' : '' }}"><span>{{ $d->format('D') }}</span><b>{{ $d->day }}</b><i></i></div>@endforeach</div>
            </section>
            <section id="ov-rem" class="card pad ov-card" x-data="{ all: false }" x-on:keydown.escape.window="all = false"><div class="sh"><div><h3>Reminders @if ($rem->count())<span class="cnt">{{ $rem->count() }}</span>@endif</h3>@if ($rem->count())<div class="small muted">{{ $rem->count() }} {{ $rem->count() === 1 ? 'thing needs' : 'things need' }} you</div>@endif</div></div>
                @forelse ($rem->take(5) as $w)
                    {!! $remRow($w) !!}
                @empty
                    <div class="ov-empty">No reminders right now.</div>
                @endforelse
                @if ($rem->count() > 5)<button type="button" class="ov-more" x-on:click="all = true">+{{ $rem->count() - 5 }} more</button>
                    <template x-teleport="body">
                        <div class="overlay" x-show="all" x-on:mousedown.self="all = false" style="display:none">
                            <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="rem-title">
                                <div class="modal-h"><span class="modal-ico"><x-ic name="bell" /></span><div style="flex:1;min-width:0"><h3 id="rem-title" style="padding-top:0">All reminders</h3><div class="small muted">{{ $rem->count() }} {{ $rem->count() === 1 ? 'thing needs' : 'things need' }} you</div></div>
                                    <button type="button" class="icon-btn" aria-label="Close" data-tip="Close" x-on:click="all = false"><x-ic name="x" /></button></div>
                                <div class="rem-all">@foreach ($rem as $w){!! $remRow($w) !!}@endforeach</div>
                                <div class="modal-f"><button type="button" class="btn sec" x-on:click="all = false"><x-ic name="x" />Close</button></div>
                            </div>
                        </div>
                    </template>
                @endif
            </section>
            <section class="card pad ov-card"><div class="sh"><div><h3>My projects</h3></div></div>
                @forelse ($myProjects as $r)
                    <a class="ov-proj" href="{{ $r['url'] }}"><div class="ov-pj"><b>{{ $r['p']->name }}</b><span class="kind {{ $r['kind'] === 'Campaign' ? 'camp' : '' }}">{{ $r['kind'] }}</span></div>
                        <div class="ov-pb"><div class="bar {{ $r['overdue'] ? 'red' : '' }}"><i style="width:{{ $r['pct'] }}%"></i></div><span class="xs muted">{{ $r['pct'] }}%</span></div>
                        <span class="xs {{ $r['overdue'] ? 'red' : 'muted' }}">{{ $r['done'] }} of {{ $r['total'] }} {{ $r['unit'] }}{{ $r['overdue'] ? ' · '.$r['overdue'].' overdue' : '' }}</span></a>
                @empty
                    <div class="ov-empty">You are not on any open project yet.</div>
                @endforelse
            </section>
            <section class="card pad ov-card"><div class="sh"><div><h3>Recent activity</h3></div></div>
                @forelse ($recent as $l)
                    <div class="ov-log"><b>{{ $l->action }}: {{ $l->project?->name ?? $l->campaign?->name }}</b>@if ($l->detail)<span>{{ \Illuminate\Support\Str::limit($l->detail, 70) }}</span>@endif<span>{{ $l->user?->name ?? 'System' }} · {{ $l->created_at->format('d/m/y H:i') }}</span></div>
                @empty
                    <div class="ov-empty">Nothing yet.</div>
                @endforelse
            </section>
        </aside>
    </div>
    @if ($canOpen)<livewire:new-project /><livewire:new-campaign />@endif
</x-pms.shell>
