{{--
    People & roles picker (mock rolesPicker / rpPaint): one list, tick PM / PIC / Design next to each person; search and All / Staff / Partners / Picked.
    Needs $people (users) and $roles (['pms' => ids, 'pics' => ids, 'designers' => ids]); binds wire:model.live="roles.*".
--}}
@php
    use App\Support\WorkPeople;
    $pinIds = array_map('strval', $pin ?? []);
    $chosen = collect(array_merge($roles['pms'], $roles['pics'], $roles['designers']))->unique();
    $label3 = [['pms', 'Project manager', 'PM'], ['pics', 'PIC', 'PIC'], ['designers', 'Designer', 'Design']];
@endphp
<div class="rp" x-data="{ q: '', f: 'a', show(el) { const k = el.dataset.k, g = el.dataset.g; return (! this.q || k.includes(this.q.toLowerCase().trim())) && (this.f === 'a' || (this.f === 's' && g === 's') || (this.f === 'p' && g === 'p') || (this.f === 'on' && el.classList.contains('on'))) } }">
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
        @foreach ([['s', 'Staff', $people->reject(fn ($u) => $u->employee?->is_partner)], ['p', 'Partners · usually the designers', $people->filter(fn ($u) => $u->employee?->is_partner)]] as [$g, $title, $list])
            <div class="rp-h" x-show="f !== '{{ $g === 's' ? 'p' : 's' }}'">{{ $title }}</div>
            {{-- the people ticked by default (the opener + System Admin) stay on top; people you tick later keep their place (user 2026-11-25) --}}
            @foreach ($list->sortBy(fn ($u) => ($k = array_search((string) $u->id, $pinIds, true)) === false ? PHP_INT_MAX : $k) as $u)
                <div class="rp-row {{ $chosen->contains((string) $u->id) ? 'on' : '' }}" data-g="{{ $g }}" data-k="{{ mb_strtolower($u->name.' '.WorkPeople::line($u)) }}" x-show="show($el)" wire:key="rp-{{ $u->id }}">
                    <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><div class="rp-who"><b>{{ $u->name }}</b><span>{{ WorkPeople::line($u) }}</span></div>
                    @foreach ($label3 as [$k, $l, $s])
                        <label class="rp-t" data-tip="{{ $l }}"><input type="checkbox" value="{{ $u->id }}" wire:model.live="roles.{{ $k }}"><span>{{ $s }}</span></label>
                    @endforeach
                </div>
            @endforeach
        @endforeach
    </div>
    <p class="xs muted">Tick <b>PM</b>, <b>PIC</b> or <b>Design</b> next to each person. At least one Project Manager and one PIC are needed.</p>
</div>
