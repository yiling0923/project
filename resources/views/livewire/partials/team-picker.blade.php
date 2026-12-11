{{-- Team Members picker, the same block as New project step 3. Needs $team (users), $picNames (text), $model (wire property, e.g. roles.members). --}}
<div class="tmg" x-data="{ sel: $wire.entangle('{{ $model }}'), q: '', ids: @js($team->pluck('id')->map(fn ($i) => (string) $i)->all()),
        has(id) { return this.sel.includes(id) }, toggle(id) { this.sel = this.has(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
        all() { this.sel = [...new Set([...this.sel, ...this.ids])] }, none() { this.sel = this.sel.filter(x => ! this.ids.includes(x)) }, n() { return this.ids.filter(i => this.sel.includes(i)).length } }">
    <div class="tmg-bar">
        <div><b x-text="n() + ' of {{ $team->count() }} selected'"></b><div class="xs muted">Team of {{ $picNames ?: 'the PICs' }}. Click a person to add or remove.</div></div>
        <div class="tmg-act"><button type="button" class="btn sm sec" x-on:click="all()"><x-ic name="check" />Select All</button><button type="button" class="btn sm sec" x-on:click="none()"><x-ic name="x" />Clear</button></div>
    </div>
    @if ($team->count() > 8)<div class="search sm"><x-ic name="search" /><input placeholder="Search people" aria-label="Search people" x-model="q" autocomplete="off"></div>@endif
    <div class="tmg-grid">
        @foreach ($team as $u)
            <button type="button" class="tmg-card" :class="{ on: has('{{ $u->id }}') }" :aria-pressed="has('{{ $u->id }}')" data-k="{{ mb_strtolower($u->name.' '.\App\Support\WorkPeople::line($u)) }}"
                x-show="! q || $el.dataset.k.includes(q.toLowerCase().trim())" x-on:click="toggle('{{ $u->id }}')" wire:key="tm-{{ $u->id }}">
                <span class="av sm0" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>
                <span class="tmg-who"><b>{{ $u->name }}</b><small>{{ \App\Support\WorkPeople::line($u) }}</small></span>
                <span class="tmg-k"><x-ic name="check" /></span>
            </button>
        @endforeach
    </div>
</div>
