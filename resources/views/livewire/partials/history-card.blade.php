{{-- History card (mock historyCard): latest actions, 12 then "Show all"; cannot be edited. Needs $hist (activity_logs), $histAll, $campaign. --}}
@php $shownH = $histAll ? $hist : $hist->take(12); @endphp
<section class="card pad hist">
    <div class="sh"><div><h3>History</h3><div class="small muted">Every action on this {{ $campaign ? 'campaign' : 'project' }}</div></div>
        @if (auth()->user()->hasPermission('audit'))<div class="sh-r"><a class="link small" href="{{ route('audit-log') }}">Full log</a></div>@endif</div>
    @forelse ($shownH as $h)
        <div class="log"><b>{{ $h->action }}@if ($h->detail): {{ \Illuminate\Support\Str::limit($h->detail, 70) }}@endif</b>
            <span>{{ $h->user?->name ?? 'System' }}</span><span>{{ $h->created_at?->format('d/m/y H:i') }}</span>@if ($h->reason)<q>{{ $h->reason }}</q>@endif</div>
    @empty
        <p class="small muted">No history yet.</p>
    @endforelse
    @if (empty($all) && $hist->count() > 12)<button type="button" class="link small" wire:click="$toggle('histAll')">{{ $histAll ? 'Show fewer' : 'Show all '.$hist->count() }}</button>@endif
    <div class="xs muted hist-f">Entries cannot be edited or deleted.</div>
</section>
