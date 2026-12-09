{{-- One campaign feature row (mock featureLibSection row). --}}
<div class="fl-row {{ $x->archived_on ? 'arch' : '' }}" wire:key="fl-{{ $x->id }}"><span class="fl-ic"><x-ic name="puzzle" /></span>
    <div class="fl-t"><b>{{ $x->name }}</b><span class="xs muted">Used in {{ $uses }} {{ $uses === 1 ? 'campaign' : 'campaigns' }} · added by {{ $x->creator?->name ?? '—' }} · {{ $x->created_on->format('d/m/y') }}</span></div>
    @if ($mg)
        <span class="tact">
            @if ($x->archived_on)
                <x-ib icon="archive-restore" tip="Restore" tone="bd" wire:click="restoreFeature({{ $x->id }})" />
            @else
                <x-ib icon="pencil" tip="Rename" tone="bd" wire:click="openFeature({{ $x->id }})" /><x-ib icon="archive" tip="Archive" tone="bd dng" wire:click="openFeatureArchive({{ $x->id }})" />
            @endif
        </span>
    @endif
</div>
