{{-- The bell panel (mock js/notify.js renderBell). Opened by the 🔔 buttons in the shell ("bell-toggle"); closes on Esc or a click outside. --}}
<div x-data="{ open: false }"
     x-on:bell-toggle.window="open = ! open; pmsBellExpanded(open); if (open) $wire.refreshList()"
     x-on:click.window="if (open && ! $event.target.closest('#np') && ! $event.target.closest('.bell')) { open = false; pmsBellExpanded(false) }"
     x-on:keydown.escape.window="if (open) { open = false; pmsBellExpanded(false); [...document.querySelectorAll('.bell')].find(b => b.offsetParent)?.focus() }">
    <div class="np" id="np" role="dialog" aria-label="Notifications" hidden x-cloak x-bind:hidden="! open">
        <div class="np-h"><b>Notifications</b>
            <div class="np-a">
                <button type="button" class="btn sm sec" wire:click="markAllRead" @disabled(! $unread)><x-ic name="check-check" />Mark all as read</button>
                <x-ib icon="x" tip="Close" x-on:click="open = false; pmsBellExpanded(false)" />
            </div>
        </div>
        <div class="np-b">
            @if (! $loaded)
                <div class="np-e">Loading…</div>
            @else
            @unless ($this->me->isClient())
            <div class="np-s"><span>Waiting for you</span><span>{{ count($wait) }}</span></div>
            @forelse ($wait as $n)
                <button type="button" class="ni" wire:click="go('{{ $n['link'][0] }}', {{ (int) $n['link'][1] }}, null, [], '{{ $n['link'][2] ?? '' }}')">
                    <span class="ic {{ $n['kind'] }}"><x-ic :name="\App\Livewire\Bell::IC[$n['kind']] ?? 'bell'" /></span><span class="tx"><b>{{ $n['title'] }}</b><span>{{ $n['sub'] }}</span></span>
                </button>
            @empty
                <div class="np-e">Nothing is waiting for you.</div>
            @endforelse
            @endunless
            <div class="np-s"><span>Updates</span><span>{{ $unread ? $unread.' unread' : 'all read' }}</span></div>
            @forelse ($ups as $n)
                <button type="button" class="ni {{ $n->read_at ? 'read' : '' }}" wire:click="go('{{ in_array($n->link_type, \App\Livewire\Bell::LINKS, true) ? $n->link_type : '' }}', {{ (int) $n->link_id }}, {{ $n->id }}, [], '{{ \App\Support\LiveSync::actFor((string) $n->title) }}')">
                    <span class="ic {{ $n->kind }}"><x-ic :name="\App\Livewire\Bell::IC[$n->kind] ?? 'bell'" /></span><span class="tx"><b>{{ $n->title }}</b><span>{{ $n->sub }}</span><small>{{ $n->created_at->format('d/m/y H:i') }}</small></span>
                    @if (! $n->read_at)<span class="nd" aria-label="Unread"></span>@endif
                </button>
            @empty
                <div class="np-e">Nothing new. You will see what other people do that concerns you.</div>
            @endforelse
            @endif
        </div>
    </div>
</div>
