{{-- Client pages: "Managed by" name list (same popup as the staff Work list teamPopup, without the staff job line). Needs $teamOf (Campaign). --}}
<div class="overlay" id="overlay" wire:key="ov-team-{{ $teamOf->id }}" x-data x-on:mousedown.self="$wire.closeTeam()" x-on:keydown.escape.window="$wire.closeTeam()">
    <div class="modal team-pop" role="dialog" aria-modal="true" aria-labelledby="m-title">
        <div class="modal-h"><span class="modal-ico"><x-ic name="users" /></span><div class="team-h"><h3 id="m-title">Managed by</h3><p class="xs muted">{{ $teamOf->name }}</p></div><x-ib icon="x" tip="Close" wire:click="closeTeam" /></div>
        <ul class="team-list">
            @forelse ($teamOf->team() as [$u, $role])
                <li><span class="av" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><div><b>{{ $u->name }}</b><span class="xs muted">{{ $role }}</span></div></li>
            @empty
                <li class="muted small">Nobody yet.</li>
            @endforelse
        </ul>
    </div>
</div>
