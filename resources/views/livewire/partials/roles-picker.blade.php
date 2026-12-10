{{--
    People & roles picker (mock rolesPicker / rpPaint): one list, tick PM / PIC / Design next to each person; search and All / Staff / Partners / Picked.
    Needs $people (users) and $roles (['pms' => ids, 'pics' => ids, 'designers' => ids]); binds wire:model.live="roles.*".
--}}
@php
    use App\Support\WorkPeople;
    $pinIds = array_map('strval', $pin ?? []);
    $withMembers = $withMembers ?? false;   // the project / campaign pop-ups also offer a plain Member (owner 2026-12-10)
    $chosen = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers'], $withMembers ? ($roles['members'] ?? []) : []))->unique();
    $label3 = [['pms', 'Project manager', 'PM'], ['pics', 'PIC', 'PIC'], ['designers', 'Designer', 'Design']];
    if ($withMembers) { $label3[] = ['members', 'Member', 'Member']; }
    // grouped by department (partners last); a group opens by itself when someone in it is ticked or pre-ticked
    $deptOf = fn ($u) => $u->employee?->is_partner ? 'Partners' : ($u->employee?->department?->name ?: 'No Department');
    $pinOrder = fn ($u) => ($k = array_search((string) $u->id, $pinIds, true)) === false ? PHP_INT_MAX : $k;
    $groups = $people->sortBy($pinOrder)->groupBy($deptOf)->sortBy(fn ($list, $name) => $name === 'Partners' ? 100000 : ($name === 'No Department' ? 99999 : ($list->first()->employee?->department?->position ?? 9000)));
    $openGroups = $groups->filter(fn ($list) => $list->contains(fn ($u) => $chosen->contains((string) $u->id) || in_array((string) $u->id, $pinIds, true)))->keys()->map(fn ($n) => \Illuminate\Support\Str::slug($n))->values()->all();
@endphp
<div class="rp" x-data="{ q: '', d: 'all', show(el) { return (! this.q || el.dataset.k.includes(this.q.toLowerCase().trim())) && (this.d === 'all' || (this.d === 'on' && el.classList.contains('on')) || this.d === el.dataset.d) } }">
    <div class="rp-sum {{ $withMembers ? 'rp4' : '' }}">
        @foreach ($label3 as [$k, $l])
            <div><span class="xs muted">{{ $l }}s</span><div class="rp-chips">
                @forelse (($roles[$k] ?? []) as $id)<span class="chip {{ $k === 'pms' ? 'c-blue' : ($k === 'pics' ? 'c-sky' : ($k === 'members' ? 'c-gray' : 'c-violet')) }}">{{ $people->firstWhere('id', (int) $id)?->name }}</span>@empty<span class="xs muted">Nobody yet</span>@endforelse
            </div></div>
        @endforeach
    </div>
    {{-- two panes (user 2026-12-10, option A): departments on the left, people on the right --}}
    <div class="rp-pane">
    <div class="rp-tabs" role="group" aria-label="Show">
        <button type="button" class="rp-tab" x-bind:aria-pressed="d === 'all'" x-on:click="d = 'all'">All<span>{{ $people->count() }}</span></button>
        <button type="button" class="rp-tab" x-bind:aria-pressed="d === 'on'" x-on:click="d = 'on'">Picked<span>{{ $chosen->count() }}</span></button>
        @foreach ($groups as $name => $list)
            @php $gk = \Illuminate\Support\Str::slug($name); $nOn = $list->filter(fn ($u) => $chosen->contains((string) $u->id))->count(); @endphp
            <button type="button" class="rp-tab" x-bind:aria-pressed="d === '{{ $gk }}'" x-on:click="d = '{{ $gk }}'" wire:key="rpt-{{ $gk }}">{{ $name }}<span>{{ $list->count() }}</span>@if ($nOn)<i class="rp-dot" title="{{ $nOn }} picked"></i>@endif</button>
        @endforeach
    </div>
    <div class="rp-main">
        <div class="rp-bar">
        <div class="search sm"><x-ic name="search" /><input placeholder="Search people, position or partner company" aria-label="Search people" x-model="q" autocomplete="off"></div>
    </div>
    <div class="rp-list">
        @foreach ($groups as $name => $list)
            @php $gk = \Illuminate\Support\Str::slug($name); @endphp
            @foreach ($list as $u)
                <div class="rp-row {{ $chosen->contains((string) $u->id) ? 'on' : '' }}" data-d="{{ $gk }}" data-k="{{ mb_strtolower($u->name.' '.WorkPeople::line($u)) }}" x-show="show($el)" wire:key="rp-{{ $u->id }}">
                    <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><div class="rp-who"><b>{{ $u->name }}</b><span>{{ WorkPeople::line($u) }}</span></div>
                    @foreach ($label3 as [$k, $l, $sh])
                        <label class="rp-t" data-tip="{{ $l }}"><input type="checkbox" value="{{ $u->id }}" wire:model.live="roles.{{ $k }}"><span>{{ $sh }}</span></label>
                    @endforeach
                </div>
            @endforeach
        @endforeach
    </div>
    <div class="rp-none" x-cloak x-show="! [...$root.querySelectorAll('.rp-row')].some(r => show(r))">Nobody found.</div>
    </div>
    </div>
    <p class="xs muted">Tick <b>PM</b>, <b>PIC</b>{{ $withMembers ? ',' : ' or' }} <b>Design</b>{!! $withMembers ? ' or <b>Member</b>' : '' !!} next to each person. At least one Project Manager and one PIC are needed.{{ $withMembers ? ' A Member is on the team and can be given tasks, with no approval role.' : '' }}</p>
</div>
