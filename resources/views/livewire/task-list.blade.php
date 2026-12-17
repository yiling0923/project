{{--
    Task table, same markup and classes as the mock (js/tasks.js taskListHtml / drawTasks / tlRow).
    Popups: resources/views/livewire/partials/task-modals.blade.php
--}}
@php
    use App\Enums\TaskStatus;
    $rules = $this->rules;
    $hideWho = $scope === 'mine';
    $pageIds = $this->rows->pluck('id')->map(fn ($i) => (string) $i)->all();
    $allOn = count($pageIds) && ! array_diff($pageIds, $sel);
    $someOn = ! $allOn && array_intersect($pageIds, $sel);
    $stats = collect(TaskStatus::cases())->filter(fn ($s) => $this->allTasks->contains(fn ($t) => $t->status === $s));
    $people = $this->allTasks->pluck('assignee')->unique('id')->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
    $th = function (string $k, string $label) {
        $on = $this->sort === $k; $d = $this->dir;
        $icon = $on ? ($d === -1 ? 'arrow-up' : 'arrow-down') : 'arrow-up-down';
        return '<th aria-sort="'.($on ? ($d === -1 ? 'descending' : 'ascending') : 'none').'"><button type="button" class="th-sort '.($on ? 'on' : '').'" wire:click="sortBy(\''.$k.'\')">'.e($label).\App\Support\Icon::svg($icon).'</button></th>';
    };
    $total = $this->list->count() + $this->featureList->count();
    $page = min($this->page, $this->pages);
    $a = $total ? ($page - 1) * $size + 1 : 0;
    $b = min($total, $page * $size);
    $nums = [];
    for ($p = 1; $p <= $this->pages; $p++) {
        if ($p === 1 || $p === $this->pages || abs($p - $page) <= 1) { $nums[] = $p; } elseif (end($nums) !== '…') { $nums[] = '…'; }
    }
    $dueNote = function ($t) {
        if ($t->status === TaskStatus::Done) return '';
        if ($t->status === TaskStatus::InReview) return '<span class="when">Submitted</span>';
        $d = $t->daysLeft(); $lv = $t->dueLevel();
        $txt = $d < 0 ? (-$d).' '.($d === -1 ? 'day' : 'days').' late' : ($d === 0 ? 'Due today' : ($d === 1 ? 'Due tomorrow' : "In {$d} days"));
        return '<span class="when '.(['red' => 'late', 'amber' => 'soon'][$lv] ?? '').'">'.ucfirst($txt).'</span>';
    };
@endphp
<section class="card tl">
    @if ($heading || $sub)
    <div class="pad" style="padding-bottom:0"><div class="sh"><div>@if ($heading)<h3>{{ $heading }}</h3>@endif @if ($sub)<div class="small muted">{{ $sub }}</div>@endif</div></div></div>
    @endif

    {{-- quick-filter tabs with live counts --}}
    <div class="tabs">
        @foreach ($this::TABS as $k => $label)
            <button type="button" class="tab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')">{{ $label }} <span class="n">{{ $this->counts[$k] }}</span></button>
        @endforeach
    </div>

    {{-- search + filters --}}
    <div class="toolbar">
        <div class="search"><x-ic name="search" />
            <input wire:model.live.debounce.150ms="q" placeholder="{{ $hideWho ? 'Search by task, project or person' : 'Search by task or person' }}" aria-label="Search tasks" autocomplete="off">
            <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="clearSearch"><x-ic name="x" /></button>
        </div>
        {{-- two filter buttons (each opens a short list) and Reset (owner 2026-12-15; the Sort drop-down is gone: sort by the column headers) --}}
        @unless ($hideWho)
            @php $whoName = $fWho !== '' ? $people->firstWhere('id', (int) $fWho)?->name : null; @endphp
            <div class="fb" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
                <button type="button" class="btn sec fb-b {{ $fWho !== '' ? 'on' : '' }}" x-on:click="open = ! open" :aria-expanded="open.toString()"><x-ic name="user" />{{ $whoName ?? 'Employee' }}<x-ic name="chevron-down" /></button>
                <div class="fb-p" x-show="open" x-cloak style="display:none">
                    <button type="button" class="fb-o {{ $fWho === '' ? 'on' : '' }}" wire:click="$set('fWho', '')" x-on:click="open = false">All employees @if ($fWho === '')<x-ic name="check" />@endif</button>
                    @foreach ($people as $p)<button type="button" class="fb-o {{ (string) $fWho === (string) $p->id ? 'on' : '' }}" wire:click="$set('fWho', '{{ $p->id }}')" x-on:click="open = false">{{ $p->name }} @if ((string) $fWho === (string) $p->id)<x-ic name="check" />@endif</button>@endforeach
                </div>
            </div>
        @endunless
        <div class="fb" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
            <button type="button" class="btn sec fb-b {{ $fStatus !== '' ? 'on' : '' }}" x-on:click="open = ! open" :aria-expanded="open.toString()"><x-ic name="list-filter" />{{ $fStatus !== '' ? $fStatus : 'Status' }}<x-ic name="chevron-down" /></button>
            <div class="fb-p" x-show="open" x-cloak style="display:none">
                <button type="button" class="fb-o {{ $fStatus === '' ? 'on' : '' }}" wire:click="$set('fStatus', '')" x-on:click="open = false">All statuses @if ($fStatus === '')<x-ic name="check" />@endif</button>
                @foreach ($stats as $st)<button type="button" class="fb-o {{ $fStatus === $st->value ? 'on' : '' }}" wire:click="$set('fStatus', '{{ $st->value }}')" x-on:click="open = false">{{ $st->value }} @if ($fStatus === $st->value)<x-ic name="check" />@endif</button>@endforeach
            </div>
        </div>
        @if ($fWho !== '' || $fStatus !== '' || $q !== '' || $sort !== 'def')
            <button type="button" class="btn sec fb-reset" wire:click="resetAll" data-tip="Back to the default view"><x-ic name="rotate-ccw" />Reset</button>
        @endif
    </div>

    {{-- bulk bar (shows when something is selected) --}}
    @if (count($this->selected))
        @php $n = $this->bulkCounts; $T = count($this->selected); @endphp
        <div class="bulk" role="region" aria-label="Bulk actions"><b>{{ $T }} {{ $T === 1 ? 'task' : 'tasks' }} selected</b>
            @foreach ([['start', 'play', 'Start', 'sec'], ['submit', 'send', 'Submit for review', 'sec'], ['due', 'calendar-clock', 'Change due date', 'sec'], ['who', 'user-round-pen', 'Reassign', 'sec'], ['accept', 'circle-check', 'Accept', '']] as [$k, $icon, $label, $cls])
                @if ($n[$k])
                    <button type="button" class="btn sm {{ $cls }}" wire:click="bulkOpen('{{ $k }}')"><x-ic :name="$icon" />{{ $label }}{{ $n[$k] < $T ? ' ('.$n[$k].')' : '' }}</button>
                @endif
            @endforeach
            <button type="button" class="btn sm sec" wire:click="exportCsv"><x-ic name="download" />Export CSV</button>
            <button type="button" class="btn sm sec end" wire:click="clearSelection"><x-ic name="x" />Clear selection</button>
        </div>
    @endif

    <div class="scroll mcards"><table class="tbl tlt mcards">
        <thead><tr>
            <th class="cbcol"><input type="checkbox" class="cb" @checked($allOn) data-mixed="{{ $someOn ? '1' : '0' }}" aria-label="Select all on this page" wire:click="selectPage($event.target.checked)"></th>
            {!! $th('id', 'ID') !!}{!! $th('name', 'Task') !!}@unless ($hideWho){!! $th('who', 'Employee') !!}@endunless{!! $th('created', 'Created') !!}{!! $th('due', 'Due') !!}<th>Time used</th>{!! $th('prog', 'Progress') !!}{!! $th('status', 'Status') !!}<th>Actions</th>
        </tr></thead>
        <tbody>
        @foreach ($this->featureRows as $ft)
            @include('livewire.partials.feature-task-row', ['ft' => $ft, 'hideWho' => $hideWho])
        @endforeach
        @forelse ($this->rows as $t)
            @php
                $ext = $t->pendingExtension; $last = $t->latestUpdate;
                $sub = $t->status === TaskStatus::InReview ? 'Reviewer: '.$t->reviewer->name : ($t->status === TaskStatus::InProgress && $t->started_on ? 'Started '.$t->started_on->format('d/m/y') : '');
                $plv = $t->progressLevel(); $dlv = $t->dueLevel();
            @endphp
            <tr wire:key="t-{{ $t->id }}" class="mrow {{ in_array((string) $t->id, $sel, true) ? 'sel' : '' }} {{ $t->isFlagged() ? 'flagged' : '' }}">
                <td class="cbcol"><input type="checkbox" class="cb" value="{{ $t->id }}" wire:model.live="sel" aria-label="Select {{ $t->name }}"></td>
                <td class="idcol"><span class="idtag">{{ $t->code() }}</span></td>
                <td class="tn">
                    <div class="tn-l"><b>{{ $t->name }}</b>@if ($hideWho)<span class="chip sm c-sky">Project</span>@endif
                        @if ($t->priority->value === 'urgent')<span class="chip c-red sm">Urgent</span>@elseif ($t->priority->value === 'low')<span class="chip c-gray sm">Low</span>@endif
                        @if ($t->status === TaskStatus::Rework)<span class="chip sm c-red rw" data-tip="Returned to you for rework{{ $t->rework_count > 1 ? ' ('.$t->rework_count.' times)' : '' }}"><x-ic name="rotate-ccw" />Rework{{ $t->rework_count > 1 ? ' ×'.$t->rework_count : '' }}</span>@endif
                    </div>
                    <div class="xs muted">{{ $t->project->name }} · {{ $t->milestone?->name ?? 'No milestone' }}</div>
                    @if ($t->isFlagged() || $ext || $t->noUpdateToday())
                        <div class="wc">
                            @if ($t->isFlagged())<span class="chip sm c-red flag-c" data-tip="{{ $t->blocker?->name }} · {{ $t->blocked_since?->format('d/m/y') }}: {{ $t->blocked_note }}">🚩 {{ $t->blocked_category }}</span>@endif
                            @if ($ext)<span class="chip sm c-violet" data-tip="{{ $ext->reason_type }}: {{ $ext->details }}">Extension asked: +{{ $ext->days }} {{ $ext->days === 1 ? 'day' : 'days' }}</span>@endif
                            @if ($t->noUpdateToday())<span class="chip sm c-amber">No update today</span>@endif
                        </div>
                    @endif
                </td>
                @unless ($hideWho)
                    <td><span class="who-c"><span class="av sm0" style="{{ $t->assignee->avatarStyle() }}" data-tip="{{ $t->assignee->name }} · {{ $t->assignee->personLine() }}">{{ $t->assignee->initials() }}</span><span><b>{{ $t->assignee->name }}</b><small>{{ $t->assignee->personLine() }}</small></span></span></td>
                @endunless
                <td class="nowrap">{{ $t->created_on->format('d/m/y') }}</td>
                <td class="nowrap datec"><div class="due {{ $dlv === 'red' ? 'late' : '' }}">{{ $t->due_date->format('d M Y') }}</div>{!! $dueNote($t) !!}</td>
                <td class="nowrap"><span @if ($tt = $t->timeTip()) data-tip="{{ $tt }}" @endif>{{ $t->timeUsed() }}</span></td>
                <td class="pcol"><b class="{{ $plv ? 'pct-'.$plv : '' }}">{{ $t->prog() }}%</b><div class="bar {{ $t->prog() >= 100 ? 'done' : $plv }}"><i style="width:{{ max(0, min(100, $t->prog())) }}%"></i></div><span class="xs muted">{{ $last ? $last->created_at->format('d/m/y H:i') : 'no update yet' }}</span></td>
                <td><span class="chip {{ $t->status->chip() }}">{{ $t->status->value }}</span>@if ($sub)<div class="xs muted" style="margin-top:4px">{{ $sub }}</div>@endif</td>
                <td><div class="tact">
                    @foreach ($rules->actions($t) as [$icon, $tip, $mk, $tone])
                        <x-ib :icon="$icon" :tip="$tip" :tone="$tone" wire:click="open('{{ $mk }}', {{ $t->id }})" />
                    @endforeach
                </div></td>
                {{-- phones only: the same row as a card (top: checkbox + task + status · middle: priority, due, progress + avatar · bottom: actions on the right) --}}
                <td class="mc" colspan="{{ $hideWho ? 9 : 10 }}">
                    <div class="mc-top">
                        <input type="checkbox" class="cb" value="{{ $t->id }}" wire:model.live="sel" aria-label="Select {{ $t->name }}">
                        <button type="button" class="mc-t" wire:click="open('view', {{ $t->id }})" aria-label="View {{ $t->name }}"><b>{{ $t->name }}</b><small>{{ $hideWho ? 'Project · ' : '' }}{{ $t->code() }} · {{ $t->project->name }}</small></button>
                        <span class="chip sm {{ $t->status->chip() }}">{{ $t->status->value }}</span>
                    </div>
                    <div class="mc-mid">
                        <div class="mc-meta">
                            <span class="chip sm {{ $t->priority->value === 'urgent' ? 'c-red' : 'c-gray' }}">{{ $t->priority->label() }}</span>
                            <span>Due <b class="{{ $dlv ? 'due-'.$dlv : '' }}">{{ $t->due_date->format('d/m/y') }}</b></span>{!! $dueNote($t) !!}
                            @if ($t->status === TaskStatus::Rework)<span class="chip sm c-red">Rework</span>@endif
                            @if ($t->isFlagged())<span class="chip sm c-red flag-c" data-tip="{{ $t->blocker?->name }} · {{ $t->blocked_since?->format('d/m/y') }}: {{ $t->blocked_note }}">🚩 {{ $t->blocked_category }}</span>@endif
                            @if ($ext)<span class="chip sm c-violet">Extension asked</span>@endif
                            @if ($t->noUpdateToday())<span class="chip sm c-amber">No update today</span>@endif
                            <span><b class="{{ $plv ? 'pct-'.$plv : '' }}">{{ $t->prog() }}%</b> done</span>
                        </div>
                        <span class="av sm0" style="{{ $t->assignee->avatarStyle() }}" data-tip="{{ $t->assignee->name }}">{{ $t->assignee->initials() }}</span>
                    </div>
                    <div class="mc-act">
                        <span class="mc-grow"></span>
                        @foreach ($rules->actions($t) as [$icon, $tip, $mk, $tone])
                            <x-ib :icon="$icon" :tip="$tip" :tone="$tone" wire:click="open('{{ $mk }}', {{ $t->id }})" />
                        @endforeach
                    </div>
                </td>
            </tr>
        @empty
            @if ($this->featureRows->isEmpty() && $this->featureDoneRows->isEmpty())<tr><td colspan="{{ $hideWho ? 9 : 10 }}">
                <div class="empty"><span class="big"><x-ic name="list-checks" /></span>
                    <h3>{{ ($this->allTasks->count() + $this->featureTasks->count()) ? 'No tasks match' : 'No tasks yet' }}</h3>
                    <p class="muted small">{{ ($this->allTasks->count() + $this->featureTasks->count()) ? 'Try clearing the search or a filter.' : ($scope === 'project' ? ($this->projectId && \App\Models\Milestone::where('project_id', $this->projectId)->exists() ? 'Add tasks from the Milestones tab, inside a milestone.' : 'Add a milestone first (Milestones tab). Tasks are added inside a milestone.') : ($hideWho ? 'No tasks are assigned to you.' : 'Nothing to review yet.')) }}</p></div>
            </td></tr>@endif
        @endforelse
        @foreach ($this->featureDoneRows as $ft)
            @include('livewire.partials.feature-task-row', ['ft' => $ft, 'hideWho' => $hideWho])
        @endforeach
        </tbody>
    </table></div>

    {{-- pager: "1–10 of 21" · Rows per page · < 1 2 > --}}
    <div class="pager">
        <span class="small muted">{{ $a }}–{{ $b }} of {{ $total }}</span>
        <div class="pager-r">
            <label class="small muted pgs">Rows per page
                <select wire:model.live="size">@foreach ($this::SIZES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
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

    @if ($fsid && $fmode && ($sft = \App\Models\FeatureTask::with(['feature.campaign.members', 'updates.user', 'creator', 'assignee'])->find($fsid)))
        @php
            $fcfg = ['view' => [$sft->name, null, 'eye', ''], 'update' => ["Today's update", $sft->name, 'message-square-plus', ''], 'submit' => ['Submit for review', $sft->name.($sft->due_date ? ' · due '.$sft->due_date->format('d/m/y') : ''), 'send', ''],
                'ext' => ['Request extension', $sft->name.' · now due '.$sft->due_date?->format('d/m/y'), 'calendar-plus', ''], 'flag' => ['Flag', $sft->name, 'flag', 'bad'], 'unflag' => ['Problem solved?', null, 'flag-off', '']][$fmode];
            $revNames = \App\Models\User::whereIn('id', \App\Support\FeatureTaskFlow::reviewers($sft))->pluck('name')->implode(', ') ?: 'The campaign team';
            $revIs = count(\App\Support\FeatureTaskFlow::reviewers($sft)) === 1 ? 'is' : 'are';
            $kinds = ['comment' => 'Commented', 'update' => 'Update', 'start' => 'Started', 'submit' => 'Submitted for review', 'accept' => 'Accepted', 'return' => 'Returned for rework', 'reopen' => 'Reopened', 'flag' => 'Flagged', 'unflag' => 'Problem solved', 'ext' => 'Extension asked', 'ext-yes' => 'Extension approved', 'ext-no' => 'Extension rejected'];
        @endphp
        <div class="overlay" id="overlay" wire:key="ov-fmodal-{{ $fmode }}" x-data x-on:mousedown.self="$wire.closeFeatureModal()" x-on:keydown.escape.window="$wire.closeFeatureModal()">
            <form class="modal {{ in_array($fmode, ['unflag'], true) ? '' : 'wide' }}" role="dialog" aria-modal="true" aria-labelledby="fs-title" wire:submit="saveFeatureModal" novalidate>
                <div class="modal-h"><span class="modal-ico {{ $fcfg[3] }}"><x-ic :name="$fcfg[2]" /></span>
                    <div style="flex:1;min-width:0"><h3 id="fs-title" style="padding-top:0">{{ $fcfg[0] }}</h3>@if ($fmode === 'view')<div class="small muted"><span class="idtag">FTK-{{ str_pad((string) $sft->id, 3, '0', STR_PAD_LEFT) }}</span> {{ $sft->feature->campaign->name }}</div>@elseif ($fcfg[1])<div class="small muted">{{ $fcfg[1] }}</div>@endif</div>
                    <x-ib icon="x" tip="Close" wire:click="closeFeatureModal" /></div>
                @switch($fmode)
                    @case('view')
                        @php
                            $vst = $sft->st(); $vlate = $sft->isLate();
                            $vd = $sft->due_date ? (int) today()->diffInDays($sft->due_date, false) : null;
                            $vdueTxt = $vst === \App\Enums\TaskStatus::Done || $vd === null ? '' : ($vd < 0 ? (-$vd).' '.($vd === -1 ? 'day' : 'days').' late' : ($vd === 0 ? 'today' : "in {$vd} ".($vd === 1 ? 'day' : 'days')));
                            $vstart = $sft->updates->whereIn('kind', ['start', 'update'])->last()?->created_at;
                            $vprog = $sft->updates->whereIn('kind', ['update', 'submit'])->whereNotNull('progress');
                            $vmin = $sft->usedMinutes(); $vpr = (int) $sft->progress;
                        @endphp
                        <div class="tv">
                            <div class="wc" style="margin:0"><span class="chip {{ $vst->chip() }}">{{ $vst->value }}</span><span class="chip c-violet">Campaign</span>@if ($vlate)<span class="chip c-red">Overdue</span>@endif @if ($sft->isFlagged())<span class="chip c-red">🚩 {{ $sft->blocked_category }}</span>@endif @if ($sft->hasExtension())<span class="chip c-violet">Extension asked: +{{ $sft->ext_days }} {{ $sft->ext_days === 1 ? 'day' : 'days' }}</span>@endif</div>
                            <div class="tv-d"><span class="k">Description</span>@if (trim((string) $sft->description) !== '')<p>{!! nl2br(e($sft->description)) !!}</p>@else<p class="muted">No description added.</p>@endif</div>
                            @if ($sft->submit_note && in_array($vst, [\App\Enums\TaskStatus::InReview, \App\Enums\TaskStatus::Done], true))
                                <div class="tv-d"><span class="k">Delivered</span><p>{!! nl2br(e($sft->submit_note)) !!}</p>@foreach ((array) $sft->submit_links as $lk)<div class="xs"><a class="link" href="{{ $lk }}" target="_blank" rel="noopener noreferrer">{{ $lk }}</a></div>@endforeach</div>
                            @endif
                            <div class="tv-g">
                                <div><span class="k">Feature</span><b>{{ $sft->feature->name }}</b><small>{{ $sft->feature->campaign->name }}</small></div>
                                <div><span class="k">Due</span><b><span class="{{ $vlate || ($vd === 0 && $vst !== \App\Enums\TaskStatus::Done) ? 'due-red' : '' }}">{{ $sft->due_date?->format('d/m/y') ?? '–' }}</span></b><small>{{ $sft->submitted_at && in_array($vst, [\App\Enums\TaskStatus::InReview, \App\Enums\TaskStatus::Done], true) ? 'submitted '.$sft->submitted_at->format('d/m/y') : $vdueTxt }}</small></div>
                                <div><span class="k">Assigned to</span><b>{{ $sft->assignee?->name ?? '—' }}</b>@if ($sft->assignee)<small>{{ $sft->assignee->personLine() }}</small>@endif</div>
                                <div><span class="k">Reviewer</span><b>{{ $revNames }}</b></div>
                                <div><span class="k">Created</span><b>{{ $sft->created_at?->format('d/m/y') }}</b>@if ($sft->creator)<small>by {{ $sft->creator->name }}</small>@endif</div>
                                <div><span class="k">Started</span><b>{{ $vstart ? $vstart->format('d/m/y') : 'Not started yet' }}</b></div>
                                <div><span class="k">Time used</span><b>{{ $sft->timeUsed() }}</b>@if ($vmin > 0)<small>{{ \App\Support\WorkTime::hours($vmin) }} of working time</small>@endif</div>
                            </div>
                            <div class="tv-p"><div class="tv-pr"><span class="k">Progress</span><span class="big">{{ $vpr }}%</span></div><div class="bar {{ $vpr >= 100 ? 'done' : '' }}"><i style="width:{{ $vpr }}%"></i></div></div>
                            @if ($sft->isFlagged())
                                <div class="note bad"><x-ic name="flag" /><span>Flagged on {{ $sft->blocked_since?->format('d/m/y') }} by {{ $sft->blocker?->name }}: {{ $sft->blocked_category }}. {{ $sft->blocked_note }}</span></div>
                            @endif
                            @if ($vst === \App\Enums\TaskStatus::Rework && $sft->return_note)<div class="note bad"><x-ic name="rotate-ccw" /><span>Returned for rework: {{ $sft->return_note }}</span></div>@endif
                            <div class="tv-l"><span class="k">Progress updates</span>
                                @if ($vprog->count())
                                    <ol>@foreach ($vprog as $u)<li><span>{{ $u->created_at->format('d/m/y H:i') }}</span><div><b>{{ $u->user?->name }}</b> · {{ $u->progress }}% · {{ $u->note }}</div></li>@endforeach</ol>
                                @else<div class="small muted">No updates yet.</div>@endif
                            </div>
                            @php $vcm = $sft->updates->where('kind', 'comment')->sortBy('id'); $vhist = $sft->updates->where('kind', '!=', 'comment'); @endphp
                            <div class="tv-l tv-tabs" x-data="{ tab: 'c' }">
                                <div class="tv-tb" role="tablist"><button type="button" role="tab" :class="{ on: tab === 'c' }" x-on:click="tab = 'c'">Comments ({{ $vcm->count() }})</button>@if ($vhist->count())<button type="button" role="tab" :class="{ on: tab === 'h' }" x-on:click="tab = 'h'">History ({{ min(10, $vhist->count()) }})</button>@endif</div>
                                <div x-show="tab === 'c'" class="tv-cp">
                                    @forelse ($vcm as $cm)<div class="tv-cmi" wire:key="vcm-{{ $cm->id }}"><span class="av sm" style="{{ $cm->user?->avatarStyle() }}">{{ $cm->user?->initials() }}</span><div><div class="xs"><b>{{ $cm->user?->name ?? '—' }}</b> <span class="muted">· {{ $cm->created_at->format('j M, H:i') }}</span></div><div class="small">{!! nl2br(e($cm->note)) !!}</div></div></div>
                                    @empty<div class="small muted tv-none">No comments yet.</div>@endforelse
                                    <div class="tv-cmp"><textarea rows="1" maxlength="1000" aria-label="Add a comment" placeholder="Write a comment…" wire:model="fs.comment" x-data x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'" x-init="$watch('$wire.fs.comment', v => { if (!v) $el.style.height = '' })"></textarea><button type="button" class="btn sm" wire:click="postFeatureComment"><x-ic name="send" />Post</button></div>
                                    @if ($fserr)<div class="err" role="alert">{{ $fserr }}</div>@endif
                                </div>
                                @if ($vhist->count())<div x-show="tab === 'h'" style="display:none"><ol>@foreach ($sft->updates->where('kind', '!=', 'comment')->take(10) as $h)<li><span>{{ $h->created_at->format('d/m/y H:i') }}</span><div><b>{{ $h->user?->name }}</b> · {{ $kinds[$h->kind] ?? $h->kind }}@if ($h->note) · {{ $h->note }}@endif</div></li>@endforeach</ol></div>@endif
                            </div>
                        </div>
                        @break
                    @case('update')
                        <div class="fgrid">
                            <div class="note full"><x-ic name="info" /><span>Last update: {{ $sft->updates->firstWhere('kind', 'update')?->created_at->format('d/m/y H:i') ?? 'none yet' }}. {{ $revNames }} {{ $revIs }} told of each update.{{ $sft->st() === \App\Enums\TaskStatus::NotStarted ? ' Your first update starts the task.' : '' }}</span></div>
                            <div class="full"><label for="fs-pct">Progress now: drag the line left or right</label><div class="range"><input type="range" id="fs-pct" min="0" max="100" step="5" wire:model="fs.pct" oninput="this.nextElementSibling.textContent=this.value+'%'"><b>{{ (int) ($fs['pct'] ?? 0) }}%</b></div></div>
                            <div class="full"><label for="fs-note">What was done today? <b class="req">*</b></label><textarea class="input" id="fs-note" rows="3" maxlength="1000" wire:model="fs.note" placeholder="e.g. Finished the first draft, waiting for the logo" autofocus></textarea></div>
                        </div>
                        @break
                    @case('submit')
                        <div class="fgrid">
                            <div class="note full"><x-ic name="info" /><span>Progress is set to 100% and the task goes to review. {{ $revNames }} {{ $revIs }} told to review it.</span></div>
                            <div class="full"><label for="fs-note">What was delivered? <b class="req">*</b></label><textarea class="input" id="fs-note" rows="3" maxlength="1000" wire:model="fs.note" placeholder="e.g. Artwork finished, files in the shared folder" autofocus></textarea></div>
                            <div class="full"><label for="fs-links">Links (optional)</label><textarea class="input" id="fs-links" rows="3" wire:model="fs.links" placeholder="One link per line, e.g. https://www.figma.com/file/..."></textarea><div class="xs muted" style="margin-top:4px">A Figma file, shared folder or test page.</div></div>
                        </div>
                        @break
                    @case('ext')
                        <div class="fgrid">
                            <div><label for="fs-days">Extra days <b class="req">*</b></label><input class="input" id="fs-days" type="number" min="1" max="30" wire:model="fs.days"><div class="xs muted" style="margin-top:4px">Calendar days, 1 to 30.</div></div>
                            <div><label for="fs-reason">Reason <b class="req">*</b></label><select class="input" id="fs-reason" wire:model="fs.reason">@foreach (config('pms.ext_reasons') as $r)<option>{{ $r }}</option>@endforeach</select></div>
                            <div class="full"><label for="fs-details">Details <b class="req">*</b></label><textarea class="input" id="fs-details" rows="3" wire:model="fs.details" placeholder="Please explain the reason for the delay and what you need."></textarea></div>
                            <div class="note full"><x-ic name="info" /><span>{{ $revNames }} {{ $revIs }} asked to approve it. An approved extension moves the due date.</span></div>
                        </div>
                        @break
                    @case('flag')
                        <div class="fgrid">
                            <div class="full"><label for="fs-cat">Cause <b class="req">*</b></label><select class="input" id="fs-cat" wire:model="fs.cat"><option value="">Choose a cause</option>@foreach (config('pms.flag_causes') as $r)<option>{{ $r }}</option>@endforeach</select></div>
                            <div class="full"><label for="fs-note">What happened <b class="req">*</b></label><textarea class="input" id="fs-note" rows="3" maxlength="1000" wire:model="fs.note" placeholder="e.g. The client has not sent the logo files yet"></textarea></div>
                            <div class="note full"><x-ic name="info" /><span>Nothing is locked. The row turns red and the people on the task are told. When it is sorted out, press Problem solved.</span></div>
                        </div>
                        @break
                    @case('unflag')
                        <p class="small" style="margin:0 0 6px">The red flag goes away and the people on the task are told.</p>
                        @break
                @endswitch
                @if ($fserr)<div class="err" role="alert">{{ $fserr }}</div>@endif
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeFeatureModal">Close</button>
                    @if ($fmode === 'view')                    @else<button type="submit" class="btn" wire:loading.attr="disabled"><x-ic :name="$fcfg[2]" />{{ ['update' => 'Save update', 'submit' => 'Submit for review', 'ext' => 'Send request', 'flag' => 'Flag it', 'unflag' => 'Problem solved'][$fmode] }}</button>@endif</div>
            </form>
        </div>
    @endif

    @include('livewire.partials.task-modals')
</section>
