{{--
    People › Employees — same markup and classes as the mock (js/people.js PAGES.employees / drawEmp / empRow / accSwitch / empAccBulk / viewEmp / resetPwPopup).
    Import CSV is the EmployeeImport child component (opened from the page-head button).
--}}
@php
    use App\Livewire\MyProfile;
    use App\Models\Employee;
    use App\Models\User;
    use App\Support\Org;
    $me = $this->me;
    $acc = $this->canAccounts;
    $total = $this->list->count();
    $page = min($this->page, $this->pages);
    $a = $total ? ($page - 1) * $size + 1 : 0;
    $b = min($total, $page * $size);
    $nums = [];
    for ($p = 1; $p <= $this->pages; $p++) {
        if ($p === 1 || $p === $this->pages || abs($p - $page) <= 1) { $nums[] = $p; } elseif (end($nums) !== '…') { $nums[] = '…'; }
    }
    $th = function (string $k, string $label) {
        $on = $this->sort === $k; $d = $this->dir;
        $icon = $on ? ($d === -1 ? 'arrow-up' : 'arrow-down') : 'arrow-up-down';
        return '<th aria-sort="'.($on ? ($d === -1 ? 'descending' : 'ascending') : 'none').'"><button type="button" class="th-sort '.($on ? 'on' : '').'" wire:click="sortBy(\''.$k.'\')">'.e($label).\App\Support\Icon::svg($icon).'</button></th>';
    };
    $levels = collect(User::levels())->filter(fn ($l, $k) => $this->people->contains(fn ($u) => $u->employee?->level === $k));
    $statuses = array_filter(Employee::STATUSES, fn ($s) => $this->people->contains(fn ($u) => $u->employee?->status === $s));
    $lastIn = fn (User $u) => $u->last_login_at ? 'Last in '.$u->last_login_at->format('d/m/y') : 'Not signed in yet';
    $chips = array_filter(['fDept' => $fDept !== '' ? ($this->departments[$fDept] ?? null) : null, 'fLv' => $fLv !== '' ? (User::levels()[$fLv] ?? null) : null,
        'fTeam' => $fTeam !== '' ? ($fTeam === 'none' ? 'Not in a Team' : ($this->teams->firstWhere('id', (int) $fTeam)?->name)) : null,
        'fStatus' => $fStatus !== '' ? $fStatus : null,
        'fAcc' => $fAcc !== '' ? ['on' => 'Account on', 'off' => 'Account off', 'never' => 'Not signed in yet'][$fAcc] ?? null : null]);
    $switch = fn (User $u) => '<button type="button" class="switch '.($u->is_active ? 'on' : '').'" role="switch" aria-checked="'.($u->is_active ? 'true' : 'false').'" aria-label="Account for '.e($u->name).'"'
        .($u->id === $me->id ? ' disabled' : '').' data-tip="'.($u->id === $me->id ? 'You cannot switch off your own account' : ($u->is_active ? 'Account on · click to switch off' : 'Account off · click to switch on')).'"'
        .' wire:click="toggleAccount('.$u->id.', '.($u->is_active ? 'false' : 'true').')"><i></i></button>';
    $crown = fn (User $u) => ($u->teamMember?->is_lead && $u->id !== $u->employee?->department?->head_id) ? '<span class="crown" data-tip="Team lead">'.\App\Support\Icon::svg('crown').'</span>' : '';
    $status = fn (User $u) => $u->employee?->status ? '<span class="chip sm '.(Employee::STATUS_TONE[$u->employee->status] ?? 'c-gray').'">'.e($u->employee->status).'</span>' : '—';
    $pwBlock = 'oncopy="return false" oncut="return false" ondragstart="return false"';
    // phones: the column headers are hidden, so sorting is a select (value "key:direction")
    $sorts = ['name:1' => 'Sort: Name A–Z', 'name:-1' => 'Sort: Name Z–A', 'title:1' => 'Sort: Position', 'desig:1' => 'Sort: Designation (high to low)',
        'desig:-1' => 'Sort: Designation (low to high)', 'dept:1' => 'Sort: Department', 'status:1' => 'Sort: Status'] + ($acc ? ['last:1' => 'Sort: Last sign-in (newest)'] : []);
    // select-all box for the rows on this page
    $pageIds = $this->rows->pluck('id')->map(fn ($i) => (string) $i);
    $onPage = $pageIds->intersect($sel)->count();
    $allOn = $pageIds->isNotEmpty() && $onPage === $pageIds->count();
    $someOn = $onPage > 0 && ! $allOn;
    $cols = ($acc ? 9 : 7);
    $view = $this->mode;
    $teamOpts = $this->teams->when($this->fDept !== '', fn ($c) => $c->where('department_id', (int) $this->fDept))->groupBy(fn ($t) => \App\Support\Org::departments()[$t->department_id] ?? 'No Department')
        ->sortBy(fn ($ts, $d) => array_search($d, array_values(\App\Support\Org::departments()->all()), true));
@endphp
<div>
    @unless ($this->seesAll)
        <div class="alert info"><x-ic name="eye" /><div>You see the people in your department (<b>{{ $me->employee?->department?->name ?? '—' }}</b>).</div></div>
    @endunless

    <section class="card">
        <div class="toolbar emp-tb">
            <div class="seg et-sw" role="group" aria-label="View">
                <button type="button" aria-pressed="{{ $view === 'team' ? 'true' : 'false' }}" wire:click="setView('team')"><x-ic name="users-round" />By Team</button>
                <button type="button" aria-pressed="{{ $view === 'list' ? 'true' : 'false' }}" wire:click="setView('list')"><x-ic name="list" />List</button>
            </div>
            <div class="search"><x-ic name="search" />
                <input wire:model.live.debounce.150ms="q" placeholder="Search Staff No, Name, Email ..." aria-label="Search employees" autocomplete="off">
                <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
            </div>
            <select class="input sel f-dept {{ $fDept !== '' ? 'on' : '' }}" aria-label="All departments" wire:model.live="fDept">
                <option value="">All Departments</option>
                @foreach ($this->departments as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            <select class="input sel f-team {{ $fTeam !== '' ? 'on' : '' }}" aria-label="All teams" wire:model.live="fTeam">
                <option value="">All Teams</option>
                @foreach ($teamOpts as $deptName => $ts)
                    @if ($fDept !== '')@foreach ($ts as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                    @else<optgroup label="{{ $deptName }}">@foreach ($ts as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</optgroup>@endif
                @endforeach
                <option value="none">Not in a Team</option>
            </select>
            <select class="input sel f-lv {{ $fLv !== '' ? 'on' : '' }}" aria-label="All designations" wire:model.live="fLv">
                <option value="">All Designations</option>
                @foreach ($levels as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
            <select class="input sel f-st {{ $fStatus !== '' ? 'on' : '' }}" aria-label="All statuses" wire:model.live="fStatus">
                <option value="">All Statuses</option>
                @foreach ($statuses as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
            </select>
            @if ($view === 'list')
                <select class="input sel m-only" aria-label="Sort" wire:change="sortPick($event.target.value)">
                    @foreach ($sorts as $v => $l)<option value="{{ $v }}" @selected($v === $sort.':'.$dir)>{{ $l }}</option>@endforeach
                </select>
            @endif
            <button type="button" class="btn sec" wire:click="exportCsv(false)"><x-ic name="download" />Export CSV</button>
        </div>
        @if ($chips)
            <div class="fchips">
                @foreach ($chips as $prop => $label)<button type="button" class="fchip" wire:click="$set('{{ $prop }}', '')">{{ $label }}<x-ic name="x" /></button>@endforeach
                <button type="button" class="link small" wire:click="clearFilters">Clear all</button>
            </div>
        @endif

        {{-- bulk bar (account managers only, when something is selected) --}}
        @if ($acc && ($n = $this->selected->count()))
            <div class="bulk" role="region" aria-label="Bulk actions"><b>{{ $n }} selected</b>
                <button type="button" class="btn sm sec" wire:click="exportCsv(true)"><x-ic name="download" />Export CSV</button>
                <button type="button" class="btn sm sec" wire:click="bulkAccount(true)"><x-ic name="circle-check" />Account On</button>
                <button type="button" class="btn sm danger-o" wire:click="bulkAccount(false)"><x-ic name="circle-slash" />Account Off</button>
                <button type="button" class="btn sm sec end" wire:click="clearSelection"><x-ic name="x" />Clear Selection</button>
            </div>
        @endif

        @if ($view === 'list')
        <div class="scroll mcards"><table class="tbl emp mcards">
            <thead><tr>
                @if ($acc)<th class="cbcol"><input type="checkbox" class="cb" @checked($allOn) data-mixed="{{ $someOn ? '1' : '0' }}" aria-label="Select all on this page" wire:click="selectPage($event.target.checked)"></th>@endif
                {!! $th('name', 'Employee') !!}{!! $th('title', 'Position') !!}{!! $th('desig', 'Designation') !!}{!! $th('team', 'Team') !!}{!! $th('dept', 'Department') !!}{!! $th('status', 'Status') !!}@if ($acc){!! $th('last', 'Account') !!}@endif<th>Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($this->rows as $u)
                    @php $e = $u->employee; $isSel = in_array((string) $u->id, $sel, true); @endphp
                    <tr class="mrow {{ $isSel ? 'sel' : '' }}" wire:key="emp-{{ $u->id }}">
                        @if ($acc)<td class="cbcol"><input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="sel" aria-label="Select {{ $u->name }}"></td>@endif
                        <td><button type="button" class="who-c emp-n" wire:click="view({{ $u->id }})" aria-label="Quick view {{ $u->name }}"><span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span><b>{{ $u->name }}{!! $crown($u) !!}</b><small>{{ $e?->staff_no ?? '—' }} · {{ $u->email ?? '—' }}</small></span></button></td>
                        <td>{{ $e?->position ?? '—' }}</td>
                        <td class="nowrap">{{ User::levels()[$e?->level] ?? '—' }}</td>
                        <td>{{ $u->teamMember?->team?->name ?? '—' }}</td>
                        <td class="nowrap">{{ $e?->department?->name ?? '—' }}</td>
                        <td>{!! $status($u) !!}</td>
                        @if ($acc)
                            <td><div class="accc">{!! $switch($u) !!}<span class="xs muted"><b class="uname">{{ $u->username }}</b><br>{{ $u->role?->name }} · {{ $lastIn($u) }}@if ($u->locked_at)<br><span class="due-amber">Switched off after 3 wrong passwords</span>@elseif ($u->must_change_password)<br><span class="due-amber">Must choose a new password</span>@endif</span></div></td>
                        @endif
                        <td><div class="tact">
                            <x-ib icon="eye" tip="Quick view" wire:click="view({{ $u->id }})" />
                            @if ($acc && $u->id !== $me->id)<x-ib icon="key-round" tip="Reset password" wire:click="openReset({{ $u->id }})" />@endif
                            @if ($this->canEdit($u))<button type="button" class="icon-btn" wire:click="edit({{ $u->id }})" data-tip="Edit employee" aria-label="Edit employee"><x-ic name="square-pen" /></button>@endif
                        </div></td>
                        {{-- phones only: the same row as a card (top: select + name + status · middle: job + avatar · bottom: switch + actions) --}}
                        <td class="mc" colspan="{{ $cols }}">
                            <div class="mc-top">
                                @if ($acc)<input type="checkbox" class="cb" value="{{ $u->id }}" wire:model.live="sel" aria-label="Select {{ $u->name }}">@endif
                                <button type="button" class="mc-t" wire:click="view({{ $u->id }})" aria-label="Quick view {{ $u->name }}"><b>{{ $u->name }}{!! $crown($u) !!}</b><small>{{ $e?->staff_no ?? '—' }} · {{ $e?->position ?? '—' }}</small></button>
                                {!! $status($u) !!}
                            </div>
                            <div class="mc-mid">
                                <div class="mc-meta"><span>{{ collect([User::levels()[$e?->level] ?? null, $e?->department?->name])->filter()->implode(' · ') ?: '—' }}<br>{{ $u->email ?? '—' }}</span></div>
                                <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>
                            </div>
                            <div class="mc-act">
                                @if ($acc){!! $switch($u) !!}<span class="xs muted mc-grow">{{ $u->username }}@if ($u->locked_at) · switched off after 3 wrong passwords @endif</span>@else<span class="mc-grow"></span>@endif
                                <x-ib icon="eye" tip="Quick view" wire:click="view({{ $u->id }})" />
                                @if ($acc && $u->id !== $me->id)<x-ib icon="key-round" tip="Reset password" wire:click="openReset({{ $u->id }})" />@endif
                                @if ($this->canEdit($u))<button type="button" class="icon-btn" wire:click="edit({{ $u->id }})" data-tip="Edit employee" aria-label="Edit employee"><x-ic name="square-pen" /></button>@endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $cols }}"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>No one matches</h3><p class="muted small">Try clearing the search or a filter.</p></div></td></tr>
                @endforelse
            </tbody>
        </table></div>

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
        @else
            @php $g = $this->groups; @endphp
            <div class="et-wrap">
                @if ($g['top']->isNotEmpty())
                    <div class="et-box et-top">@include('livewire.partials.emp-team-table', ['rows' => $g['top'], 'gkey' => 'top', 'team' => null, 'own' => false, 'canCrown' => false])</div>
                @endif
                @foreach ($g['depts'] as [$did, $dname, $teams, $own, $headId])
                    @php
                        $np = $teams->sum(fn ($p) => $p[1]->count()) + $own->count();
                        $nt = $teams->count();
                        $dOpen = ! in_array($did, $this->closedDepts, true);
                    @endphp
                    <div class="et-dh {{ $dOpen ? 'open' : '' }}" wire:key="dh-{{ $did }}">
                        <button type="button" class="et-dt" wire:click="toggleDept({{ $did }})" aria-expanded="{{ $dOpen ? 'true' : 'false' }}" aria-label="{{ $dOpen ? 'Close' : 'Open' }} {{ $dname }}"><x-ic name="{{ $dOpen ? 'chevron-down' : 'chevron-right' }}" /><i class="dp-dot" style="background:{{ Org::color($dname) }}"></i><b>{{ $dname }}</b><span class="et-dc">· {{ $nt }} {{ $nt === 1 ? 'team' : 'teams' }} · {{ $np }} {{ $np === 1 ? 'person' : 'people' }}</span></button>
                        <span class="et-ln"></span>
                        @if ($this->canTeam($did))<button type="button" class="btn sm sec" wire:click="$dispatch('team-new', { dept: {{ $did }} })"><x-ic name="plus" />New Team</button>@endif
                    </div>
                    @if ($dOpen)
                        @if ($own->isNotEmpty())
                            <div class="et-box et-own">@include('livewire.partials.emp-team-table', ['rows' => $own, 'gkey' => 'd'.$did, 'team' => null, 'own' => true, 'canCrown' => false])</div>
                        @endif
                        @if ($teams->isEmpty() && $own->isEmpty())<p class="xs muted et-none">No teams yet.</p>@endif
                        @foreach ($teams as [$t, $trows])
                            @php
                                $isOpen = ! in_array($t->id, $this->closed, true);
                                $leads = $trows->filter(fn ($u) => $u->teamMember?->is_lead && $u->id !== $headId)->pluck('name');
                                $mg = $this->canTeam($did) && ! $t->is_locked;
                                $cnt = $trows->count();
                                $badge = mb_strtoupper(collect(preg_split('/\s+/', trim($t->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) ?: '?';
                                $tones = ['#534AB7', '#0F6E56', '#993C1D', '#185FA5', '#854F0B', '#993556', '#3B6D11', '#5F5E5A'];
                            @endphp
                            <div class="et-box {{ $isOpen ? 'open' : '' }}" wire:key="tb-{{ $t->id }}">
                                <div class="et-h">
                                    <button type="button" class="et-tg" wire:click="toggleTeam({{ $t->id }})" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-label="{{ $isOpen ? 'Close' : 'Open' }} {{ $t->name }}"><x-ic name="{{ $isOpen ? 'chevron-down' : 'chevron-right' }}" /><span class="et-bdg" style="background:{{ $tones[$t->id % count($tones)] }}">{{ $badge }}</span><b>{{ $t->name }}</b><span class="et-m">@if ($leads->isNotEmpty())· <span class="crown" aria-hidden="true"><x-ic name="crown" /></span>{{ $leads->implode(', ') }} @endif· {{ $cnt }} {{ $cnt === 1 ? 'person' : 'people' }}</span></button>
                                    <span class="et-r">
                                        @if ($t->is_locked)<span class="chip sm c-gray" data-tip="Fixed team: it cannot be edited or deleted"><x-ic name="lock" />Fixed Team</span>
                                        @elseif ($mg)
                                            <button type="button" class="btn sm sec" wire:click="$dispatch('team-edit', { id: {{ $t->id }} })"><x-ic name="user-plus" />Add People</button>
                                            <x-ib icon="square-pen" tip="Edit Team" wire:click="$dispatch('team-edit', { id: {{ $t->id }} })" />
                                            <x-ib icon="trash-2" tip="Delete Team" tone="bd dng" wire:click="$dispatch('team-delete', { tid: {{ $t->id }} })" />
                                        @endif
                                    </span>
                                </div>
                                @if ($isOpen)@include('livewire.partials.emp-team-table', ['rows' => $trows, 'gkey' => (string) $t->id, 'team' => $t, 'own' => false, 'canCrown' => $mg])@endif
                            </div>
                        @endforeach
                    @endif
                @endforeach
                @if ($g['top']->isEmpty() && $g['depts'] === [])
                    <div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>No one matches</h3><p class="muted small">Try clearing the search or a filter.</p></div>
                @endif
            </div>
        @endif
    </section>

    {{-- ================= quick view (mock viewEmp slide-over) ================= --}}
    @if ($modal === 'view' && ($t = $this->target))
        @php
            $e = $t->employee;
            $reps = $this->reportsTo($t);
            $years = $e?->joined_on ? number_format(max(0, $e->joined_on->diffInDays(today())) / 365.25, 1) : null;
        @endphp
        <div class="overlay" id="overlay" wire:key="dr-{{ $t->id }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="dr-title">
                <div class="modal-h"><span class="av" style="{{ $t->avatarStyle() }}">{{ $t->initials() }}</span><div style="flex:1;min-width:0"><h3 id="dr-title" style="padding-top:0">{{ $t->name }}</h3><div class="small muted">{{ $e?->staff_no ?? '—' }} · {{ $e?->position ?? '—' }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="np-body">
                    <div class="wc" style="margin-top:0">@if ($e?->status)<span class="chip {{ Employee::STATUS_TONE[$e->status] ?? 'c-gray' }}">{{ $e->status }}</span>@endif @if ($e?->level)<span class="chip c-sky">{{ User::levels()[$e->level] ?? $e->level }}</span>@endif @if ($e?->department)<span class="chip c-gray">{{ $e->department->name }}</span>@endif @if ($acc && ! $t->is_active)<span class="chip c-gray"><x-ic name="circle-slash" />Account off</span>@endif</div>
                    <div class="vw-grid">
                        <div class="full"><small>Work Email</small><span>{{ $t->email ?? '—' }}</span></div>
                        <div><small>Position Title</small><span>{{ $e?->position ?? '—' }}</span></div>
                        <div><small>Designation</small><span>{{ User::levels()[$e?->level] ?? '—' }}</span></div>
                        <div><small>Department</small><span>{{ $e?->department?->name ?? '—' }}</span></div>
                        <div><small>Team</small><span>{{ $t->teamMember?->team?->name ?? '—' }}</span></div>
                        <div><small>Reports To</small><span>{{ $e?->reportsTo?->name ?? '—' }}</span></div>
                        <div><small>Employment Start Date</small><span>{{ $e?->joined_on ? $e->joined_on->format('d/m/y').' · '.$years.' years' : '—' }}</span></div>
                        @if ($e?->display_name)<div><small>Display Name</small><span>{{ $e->display_name }}</span></div>@endif
                        @if ($e?->job_description)<div class="full"><small>Job Description</small><span style="white-space:pre-line">{{ $e->job_description }}</span></div>@endif
                        <div class="full"><small>Reports To Them ({{ $reps->count() }})</small>
                            @if ($reps->isNotEmpty())
                                <span class="wc" style="margin:2px 0 0">@foreach ($reps as $r)@if ($this->people->contains('id', $r->id))<button type="button" class="chip sm c-gray" wire:click="view({{ $r->id }})">{{ $r->name }}</button>@else<span class="chip sm c-gray">{{ $r->name }}</span>@endif @endforeach</span>
                            @else<span class="muted">Nobody</span>@endif</div>
                        @if ($acc)
                            <div class="full"><small>Account</small><span class="accc">{!! $switch($t) !!}<span class="small">Username <b>{{ $t->username }}</b> · {{ $t->role?->name }} · {{ $lastIn($t) }}@if ($t->locked_at) · <span class="due-amber">switched off after 3 wrong passwords</span>@elseif ($t->must_change_password) · <span class="due-amber">must choose a new password</span>@endif</span></span></div>
                        @endif
                    </div>
                </div>
                <div class="modal-f">
                    @if ($acc && $t->id !== $me->id)<button type="button" class="btn sm sec" wire:click="openReset({{ $t->id }})"><x-ic name="key-round" />Reset Password</button>@endif
                    @if ($this->canEdit($t))<button type="button" class="btn sm sec" wire:click="edit({{ $t->id }})"><x-ic name="square-pen" />Edit Employee</button>@endif
                    <button type="button" class="btn sm sec" wire:click="closeModal"><x-ic name="x" />Close</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= popups (mock confirmBox / openForm), centred ================= --}}
    @if (in_array($modal, ['off', 'reset'], true) && ($t = $this->target))
        <div class="overlay" id="overlay" wire:key="ov-{{ $modal }}-{{ $t->id }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal {{ $modal === 'reset' ? 'wide' : '' }}" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $modal === 'off' ? 'switchOff' : 'resetPassword' }}" novalidate>
                @if ($modal === 'off')
                    <div class="modal-h"><span class="modal-ico bad"><x-ic name="circle-slash" /></span><h3 id="m-title">Switch off {{ $t->name }}'s account?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b" id="m-body">They cannot sign in until it is switched back on, and every device they are signed in on is signed out now. Their tasks and history stay as they are.</div>
                @else
                    <div class="modal-h"><span class="modal-ico"><x-ic name="key-round" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Reset password for {{ $t->name }}</h3><div class="small muted">{{ $t->username }} · {{ $t->employee?->position }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="fgrid">
                        <div class="full"><label for="rp-pw">New password <b class="req">*</b></label>
                            <div class="rp-row"><div class="pw-wrap"><input class="input" id="rp-pw" type="password" autocomplete="new-password" placeholder="Type a password or press Generate" wire:model="pw" autofocus {!! $pwBlock !!}><x-pw-eye for="rp-pw" /></div>
                                <button type="button" class="btn sec" x-on:click="const p = pmsStrongPassword(); $wire.set('pw', p, false); document.getElementById('rp-pw').value = p; togglePw('rp-pw', true)"><x-ic name="wand-sparkles" />Generate</button>
                                <button type="button" class="btn sec" x-on:click="const v = document.getElementById('rp-pw').value; if (v) navigator.clipboard.writeText(v).then(() => toast('Password copied', 'check'))"><x-ic name="copy" />Copy</button></div>
                            <div class="xs muted" style="margin-top:4px">{{ \App\Models\SystemSetting::passwordRule() }}</div></div>
                        <div class="note full"><x-ic name="info" /><span>{{ $t->name }}'s current password stops working now, and every device they are signed in on is signed out. They must choose their own password at the next sign-in. Share this one privately.</span></div>
                    </div>
                @endif

                @if ($err)
                    <div class="err" role="alert">{{ $err }}</div>
                @endif

                <div class="modal-f">
                    <button type="button" class="btn sec" wire:click="closeModal">Close</button>
                    @if ($modal === 'off')
                        <button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="circle-slash" />Switch off</button>
                    @else
                        <button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="key-round" />Reset password</button>
                    @endif
                </div>
            </form>
        </div>
    @endif

    {{-- bulk Account off (mock empAccBulk confirm) --}}
    @if ($modal === 'bulk-off')
        @php $n = $this->selected->filter(fn ($u) => $u->id !== $me->id && $u->is_active)->count(); @endphp
        <div class="overlay" id="overlay" wire:key="ov-bulk-off" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="bulkOff" novalidate>
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="circle-slash" /></span><h3 id="m-title">Switch off {{ $n }} {{ $n === 1 ? 'account' : 'accounts' }}?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b" id="m-body">They cannot sign in until switched back on, and every device they are signed in on is signed out now. Nothing else changes. Your own account is skipped.</div>
                <div class="modal-f">
                    <button type="button" class="btn sec" wire:click="closeModal">Close</button>
                    <button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="circle-slash" />Switch off</button>
                </div>
            </form>
        </div>
    @endif

    @if ($this->canImport)
        <livewire:employee-import />
    @endif
    <livewire:teams />
    <livewire:employee-edit :embedded="true" :auto="$autoOpen" />
</div>
