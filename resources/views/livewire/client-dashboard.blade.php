{{--
    Client Dashboard — same boxes and texts as the Meridian mockup (dashClient), with PMS-live classes and colours (docs/ui-standards.md #20).
    A row or "View" opens the brand task on the client campaign page (drawer); "Fill in" / "Test" open the requirements form; "Open" the live site.
    Phones / tablets (below 1024px): the 4 boxes go under each other.
--}}
@php
    $me = $this->me;
    $client = $me->clientContact?->client;
    $many = $this->rolls->pluck('campaign_id')->unique()->count() > 1;   // more than one campaign: each row also says which one
    $when = function ($r) {
        $d = $r->stage === 'Live' ? ($r->lived_at ?? $r->publish_at) : $r->publish_at;

        return $d ? $d->format('j M, H:i') : 'date to be agreed';
    };
@endphp
<div>
    <div class="cd-greet">Hello <b>{{ $me->name }}</b>. Start with the first box: those items are waiting for you.</div>
    <div class="cd-grid">
        @foreach ($this->boxes as [$key, $title, $icon, $tone, $rows, $empty])
            <section class="card cd-box" wire:key="cd-{{ $key }}" aria-labelledby="cd-h-{{ $key }}">
                <div class="cd-h"><span class="chip {{ $tone }} cd-ico"><x-ic :name="$icon" /></span><h3 id="cd-h-{{ $key }}">{{ $title }}</h3><b>{{ $rows->count() }}</b></div>
                @forelse ($rows as $r)
                    @php $go = route('requirements', $r); $open = route('client.campaign.roll', [$r->campaign, $r]); @endphp
                    <div class="cd-item" wire:key="cd-{{ $key }}-{{ $r->id }}">
                        <a class="cd-t" href="{{ $open }}"><b>{{ $r->title }}</b><span>@if ($many){{ $r->campaign->name }} · @endif{{ $r->brand?->label() }} · {{ $when($r) }}</span></a>
                        @if ($key === 'input')
                            <a class="btn sm" href="{{ $go }}">Fill in</a>
                        @elseif ($key === 'test')
                            @if ($r->client_ok_at)<span class="chip c-green"><x-ic name="check" />Approved</span>@else<a class="btn sm" href="{{ $go }}">Test</a>@endif
                        @elseif ($key === 'soon')
                            <a class="btn sm sec" href="{{ $open }}">View</a>
                        @elseif ($r->live_url && preg_match('#^https?://#i', $r->live_url))
                            <a class="btn sm sec" href="{{ $r->live_url }}" target="_blank" rel="noopener noreferrer">Open</a>
                        @endif
                    </div>
                @empty
                    <p class="small muted">{{ $empty }}</p>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
