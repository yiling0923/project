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
    @php
        $first = strtok($me->name, ' ');
        $hour = (int) now()->format('G');
        $hello = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
        $boxes = collect($this->boxes)->keyBy(0);
        $waiting = $boxes['input'][4]->count();
        $tone = ['input' => 'red', 'test' => 'amber', 'soon' => 'blue', 'live' => 'green'];
        $desc = ['input' => 'Requirements we are waiting for from you', 'test' => 'Ready for your testing and approval', 'soon' => 'Go-live coming up', 'live' => 'Live now'];
        $row = function ($key, $r) use ($many, $when) {
            $go = route('requirements', $r); $open = route('client.campaign.roll', [$r->campaign, $r]);
            $btn = match (true) {
                $key === 'input' => '<a class="btn sm" href="'.e($go).'">Fill in</a>',
                $key === 'test' => $r->client_ok_at ? '<span class="chip c-green">Approved</span>' : '<a class="btn sm" href="'.e($go).'">Test</a>',
                $key === 'soon' => '<a class="btn sm sec" href="'.e($open).'">View</a>',
                $r->live_url && preg_match('#^https?://#i', $r->live_url) => '<a class="btn sm sec" href="'.e($r->live_url).'" target="_blank" rel="noopener noreferrer">Open</a>',
                default => '',
            };

            return '<div class="ov-row cd-row"><div class="ov-m"><a href="'.e($open).'"><b>'.e($r->title).'</b></a><span class="xs muted">'.($many ? e($r->campaign->name).' · ' : '').e($r->brand?->label()).' · '.e($when($r)).'</span></div>'.$btn.'</div>';
        };
    @endphp
    <div class="ov-hi"><div><div class="ov-date">{{ today()->format('l, j F Y') }}</div>
        <h2>{{ $hello }}, {{ $first }}</h2><div class="small muted">{{ $client?->name }} · {{ $waiting }} {{ $waiting === 1 ? 'item needs' : 'items need' }} your input</div></div></div>

    <div class="ov-tiles">
        @foreach ($this->boxes as [$key, $title, $icon, $chip, $rows, $empty])
            <a class="card ov-tile" href="{{ route('client.work', ['tab' => ['input' => 'attention', 'test' => 'attention', 'soon' => 'soon', 'live' => 'active'][$key] ?? 'active']) }}"><span class="ov-ic t-{{ $tone[$key] }}"><x-ic :name="$icon" /></span><div><b>{{ $rows->count() }}</b><span class="small muted">{{ \Illuminate\Support\Str::after($title, '· ') }}</span></div></a>
        @endforeach
    </div>

    <div class="ov-grid cd-grid">
        @foreach ([['main', ['input']], ['side', ['test', 'soon', 'live']]] as [$col, $keys])
            <div class="ov-{{ $col }}">
                @foreach ($keys as $key)
                    @php [$k, $title, $icon, $chip, $rows, $empty] = $boxes[$key]; @endphp
                    <section class="card pad ov-card" id="cd-{{ $key }}" wire:key="cd-{{ $key }}" aria-labelledby="cd-h-{{ $key }}">
                        <div class="sh"><div><h3 id="cd-h-{{ $key }}">{{ $title }} @if ($rows->count())<span class="cnt {{ $key === 'input' ? 'bad' : '' }}">{{ $rows->count() }}</span>@endif</h3><div class="small muted">{{ $desc[$key] }}</div></div></div>
                        @forelse (($key === 'input' && $many) ? $rows->groupBy(fn ($r) => $r->campaign->name) : collect(['' => $rows]) as $camp => $group)
                            @if ($camp !== '')<div class="cd-g">{{ $camp }}</div>@endif
                            @foreach ($group as $r)<div wire:key="cd-{{ $key }}-{{ $r->id }}">{!! $row($key, $r) !!}</div>@endforeach
                        @empty
                        @endforelse
                        @if ($rows->isEmpty())<div class="ov-empty">{{ $empty }}</div>@endif
                    </section>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
