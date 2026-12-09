{{--
    Global Settings › Data tab (2026-12-01): export / import the organisation data, and the Christmas 2026 sample.
--}}
@php
    use App\Support\DataPackage;
    $labels = ['employees' => 'employees', 'departments' => 'departments', 'teams' => 'teams', 'access_roles' => 'access roles', 'clients' => 'clients',
        'client_people' => 'client people', 'brands' => 'brands', 'templates' => 'templates', 'features' => 'campaign features'];
@endphp
<div>

    <div class="gs-grid">
        <section class="card pad">
            <div class="sh"><div><h3>Export</h3><div class="small muted">One .json file with everything above</div></div></div>
            <div class="alert warn"><x-ic name="triangle-alert" /><div>The file has everyone's <b>password hashes</b>, so people keep their passwords after an import. Keep it private: never send it by chat or put it in git. Two-factor setups are not exported; people set them up again.</div></div>
            <div class="gs-foot"><button type="button" class="btn" wire:click="exportAll"><x-ic name="hard-drive-download" />Export all data</button></div>
        </section>

        <section class="card pad">
            <div class="sh"><div><h3>Sample data</h3><div class="small muted">Christmas 2026: one project and one campaign</div></div></div>
            <p class="small muted" style="margin:0"><b>Christmas Microsite 2026</b> (tasks in every status, flags, rework, extensions, prerequisites) and <b>12 Days of Christmas 2026</b> (4 brands, 4 features, brand tasks in every stage, client approvals). It uses your people, clients and brands, so import those first.</p>
            <div class="gs-foot"><button type="button" class="btn sec" wire:click="useBundledSample"><x-ic name="gift" />Use the Christmas sample</button></div>
        </section>
    </div>

    <section class="card pad" style="margin-top:16px">
        <div class="sh"><div><h3>Import</h3><div class="small muted">A data export or a sample file (.json)</div></div>
            @if ($kind)<div class="sh-r"><button type="button" class="btn sec" wire:click="clear"><x-ic name="x" />Start again</button></div>@endif</div>

        <label class="btn sec" style="width:max-content"><x-ic name="upload" />Choose a .json file<input type="file" accept=".json,application/json" class="sr-only" wire:model="file"></label>
        <span class="small muted" wire:loading wire:target="file">Reading the file…</span>
        @error('file')<div class="ferr">{{ $message }}</div>@enderror
        @if ($error)<div class="alert bad" style="margin-top:12px"><x-ic name="circle-x" /><div>{{ $error }}</div></div>@endif

        @if ($kind === 'data' && $summary)
            <div class="alert info" style="margin-top:12px"><x-ic name="file-json" /><div><b>Data export</b>@if ($summary['exported_at']) from {{ \Illuminate\Support\Carbon::parse($summary['exported_at'])->timezone(config('app.timezone'))->format('d/m/y H:i') }}@endif @if ($summary['url'])({{ $summary['url'] }})@endif:
                {{ collect($summary['counts'])->filter()->map(fn ($n, $k) => $n.' '.($labels[$k] ?? $k))->implode(', ') }}.</div></div>
            <div class="sec-h"><x-ic name="list-checks" />Parts to import</div>
            <div class="gs-chips" style="justify-content:flex-start;max-width:none">
                @foreach (DataPackage::SECTIONS as $k => $l)
                    @if (in_array($k, $summary['sections'], true))
                        <label class="chk" style="margin-right:14px"><input type="checkbox" value="{{ $k }}" wire:model.live="only"> {{ $l }}</label>
                    @endif
                @endforeach
            </div>
        @elseif ($kind === 'sample' && $summary)
            <div class="alert info" style="margin-top:12px"><x-ic name="gift" /><div><b>{{ $summary['title'] }}</b><br>Projects: {{ implode(', ', $summary['projects']) ?: '—' }} · Campaigns: {{ implode(', ', $summary['campaigns']) ?: '—' }}</div></div>
        @endif

        @if ($kind)
            <div class="gs-foot" style="gap:8px">
                <button type="button" class="btn sec" wire:click="check"><x-ic name="list-checks" />Check</button>
                <button type="button" class="btn" wire:click="import" @disabled(! $checked) wire:confirm="Import now? Rows with the same username / name are updated; nothing is deleted."><x-ic name="upload" />Import</button>
            </div>
        @endif

        @if ($report)
            @php $saved = $report['saved'] ?? null; @endphp
            <div class="sec-h"><x-ic name="{{ $report['errors'] ? 'circle-x' : 'circle-check' }}" />{{ $saved === true ? 'Imported' : ($saved === false ? 'Not imported' : ($report['errors'] ? 'Check found problems: nothing can be imported yet' : 'Check passed: this is what Import will do')) }}</div>
            @if ($report['errors'])
                <ul class="au-ch">@foreach ($report['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
            @endif
            @if ($report['counts'])
                <div class="scroll"><table class="tbl"><thead><tr><th>Part</th><th>New</th><th>Changed</th><th>Same</th></tr></thead><tbody>
                    @foreach ($report['counts'] as $k => $c)
                        @if (is_array($c))
                            <tr><td>{{ DataPackage::SECTIONS[$k] ?? $k }}</td><td>{{ $c['add'] }}</td><td>{{ $c['update'] }}</td><td>{{ $c['same'] }}</td></tr>
                        @else
                            <tr><td>{{ ucfirst(str_replace('_', ' ', $k)) }}</td><td>{{ $c }}</td><td>—</td><td>—</td></tr>
                        @endif
                    @endforeach
                </tbody></table></div>
            @endif
        @endif
    </section>
</div>
