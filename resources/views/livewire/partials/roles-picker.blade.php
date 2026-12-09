{{--
    People & roles picker (mock rolesPicker / rpPaint): one list, tick PM / PIC / Design next to each person; search and All / Staff / Partners / Picked.
    Needs $people (users) and $roles (['pms' => ids, 'pics' => ids, 'designers' => ids]); binds wire:model.live="roles.*".
--}}
@php
    use App\Support\WorkPeople;
    $pinIds = array_map('strval', $pin ?? []);
    $chosen = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers']))->unique();
    $label3 = [['pms', 'Project manager', 'PM'], ['pics', 'PIC', 'PIC'], ['designers', 'Designer', 'Design']];
    // grouped by department (partners last); a group opens by itself when someone in it is ticked or pre-ticked
    $deptOf = fn ($u) => $u->employee?->is_partner ? 'Partners' : ($u->employee?->department?->name ?: 'No Department');
    $pinOrder = fn ($u) => ($k = array_search((string) $u->id, $pinIds, true)) === false ? PHP_INT_MAX : $k;
    $groups = $people->sortBy($pinOrder)->groupBy($deptOf)->sortBy(fn ($list, $name) => $name === 'Partners' ? 100000 : ($name === 'No Department' ? 99999 : ($list->first()->employee?->department?->position ?? 9000)));
    $openGroups = $groups->filter(fn ($list) => $list->contains(fn ($u) => $chosen->contains((string) $u->id) || in_array((string) $u->id, $pinIds, true)))->keys()->map(fn ($n) => \Illuminate\Support\Str::slug($n))->values()->all();
@endphp
<div class="rp" x-data="{ q: '', f: 'a', open: @js($openGroups), isOpen(d) { return this.open.includes(d) }, tog(d) { this.open = this.isOpen(d) ? this.open.filter(x => x !== d) : [...this.open, d] }, show(el) { const k = el.dataset.k, g = el.dataset.g; return (! this.q || k.includes(this.q.toLowerCase().trim())) && (this.f === 'a' || (this.f === 's' && g === 's') || (this.f === 'p' && g === 'p') || (this.f === 'on' && el.classList.contains('on'))) && (this.q || this.f === 'on' || this.isOpen(el.dataset.d)) } }">
    <div class="rp-sum">
        @foreach ($label3 as [$k, $l])
            <div><span class="xs muted">{{ $l }}s</span><div class="rp-chips">
                @forelse ($roles[$k] as $id)<span class="chip {{ $k === 'pms' ? 'c-blue' : ($k === 'pics' ? 'c-sky' : 'c-violet') }}">{{ $people->firstWhere('id', (int) $id)?->name }}</span>@empty<span class="xs muted">Nobody yet</span>@endforelse
            </div></div>
        @endforeach
    </div>
    <div class="rp-bar">
        <div class="search sm"><x-ic name="search" /><input placeholder="Search people, position or partner company" aria-label="Search people" x-model="q" autocomplete="off"></div>
        <div class="seg" role="group" aria-label="Show">
            @foreach ([['a', 'All'], ['s', 'Staff'], ['p', 'Partners'], ['on', 'Picked']] as [$v, $l])
                <button type="button" x-bind:aria-pressed="f === '{{ $v }}'" x-on:click="f = '{{ $v }}'">{{ $l }}</button>
            @endforeach
        </div>
    </div>
    <div class="rp-list">
        @foreach ($groups as $name => $list)
            @php $gk = \Illuminate\Support\Str::slug($name); $isP = $name === 'Partners'; $g = $isP ? 'p' : 's'; $nOn = $list->filter(fn ($u) => $chosen->contains((string) $u->id))->count(); @endphp
            <button type="button" class="rp-h rp-hb" x-show="f !== '{{ $isP ? 's' : 'p' }}'" x-on:click="tog('{{ $gk }}')" x-bind:aria-expanded="isOpen('{{ $gk }}')" wire:key="rph-{{ $gk }}">
                <x-ic name="chevron-right" />{{ $isP ? 'Partners · usually the designers' : $name }}<span class="rp-n">{{ $list->count() }}</span>@if ($nOn)<span class="rp-on">{{ $nOn }} picked</span>@endif
            </button>
            @foreach ($list as $u)
                <div class="rp-row {{ $chosen->contains((string) $u->id) ? 'on' : '' }}" data-g="{{ $g }}" data-d="{{ $gk }}" data-k="{{ mb_strtolower($u->name.' '.WorkPeople::line($u)) }}" x-show="show($el)" wire:key="rp-{{ $u->id }}">
                    <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><div class="rp-who"><b>{{ $u->name }}</b><span>{{ WorkPeople::line($u) }}</span></div>
                    @foreach ($label3 as [$k, $l, $sh])
                        <label class="rp-t" data-tip="{{ $l }}"><input type="checkbox" value="{{ $u->id }}" wire:model.live="roles.{{ $k }}"><span>{{ $sh }}</span></label>
                    @endforeach
                </div>
            @endforeach
        @endforeach
    </div>
    <p class="xs muted">Tick <b>PM</b>, <b>PIC</b> or <b>Design</b> next to each person. At least one Project Manager and one PIC are needed.</p>
</div>
