{{--
    Global Settings › Deployment tab (2026-12-01): live version, cron check, auto-deploy history (scripts/deploy.sh).
    Phones: rows become cards (ui-standards #3).
--}}
@php
    use App\Livewire\Deployments;
    use Illuminate\Support\Carbon;
    $tz = config('app.timezone');
    $dt = fn ($iso) => $iso ? Carbon::parse($iso)->timezone($tz)->format('d/m/y H:i') : '—';
    $ago = fn ($iso) => $iso ? Carbon::parse($iso)->diffForHumans() : '';
    $dur = fn (int $s) => $s >= 60 ? intdiv($s, 60).'m '.($s % 60).'s' : $s.'s';
    $chip = function (array $r) {
        [$label, $cls, $icon] = Deployments::STATUS[$r['status']] ?? [ucfirst($r['status']), 'c-gray', 'info'];
        return '<span class="chip sm '.$cls.'">'.\App\Support\Icon::svg($icon).e($label).'</span>';
    };
    $cur = $this->current;
    $check = $this->check;
    $cronOk = $this->cronOk;
    $runs = $this->runs;
    $every = (int) config('pms.deploy.every_minutes', 15);
    $checkLabel = [
        'up_to_date' => ['Up to date', 'c-green'], 'deploying' => ['Deploying now', 'c-blue'], 'fetch_failed' => ['Could not reach GitHub', 'c-red'],
        'waiting_fix' => ['Waiting for a fix', 'c-amber'],
        'success' => ['Deployed', 'c-green'], 'warning' => ['Deployed with a warning', 'c-amber'], 'failed' => ['Last deploy failed', 'c-red'],
    ][$check['status'] ?? ''] ?? null;
@endphp
<div>

    <section class="card pad">
        <div class="sh"><div><h3>Live now</h3><div class="small muted">The code this server is running</div></div>
            <div class="sh-r"><span class="xs muted">Read at {{ $readAt }}</span><button type="button" class="btn sec" wire:click="refresh"><x-ic name="refresh-cw" />Refresh</button></div></div>
        <div class="kpis" style="margin-top:0">
            <div class="tile kpi"><span class="ki"><x-ic name="git-commit-horizontal" /></span><div><span class="k">Version</span>
                <b class="mono" @if ($cur['hash']) data-tip="{{ $cur['hash'] }}" @endif>{{ $cur['short'] ?? '—' }}</b>
                @if ($cur['subject'])<small class="muted">{{ \Illuminate\Support\Str::limit($cur['subject'], 60) }}</small>@endif</div></div>
            <div class="tile kpi"><span class="ki"><x-ic name="git-branch" /></span><div><span class="k">Branch</span><b>{{ $cur['branch'] ?? '—' }}</b></div></div>
            <div class="tile kpi"><span class="ki"><x-ic name="clock" /></span><div><span class="k">Last check</span>
                <b>{{ $check ? $dt($check['checked_at'] ?? null) : 'Never' }}</b>
                @if ($checkLabel)<small><span class="chip sm {{ $checkLabel[1] }}">{{ $checkLabel[0] }}</span></small>@endif</div></div>
            <div class="tile kpi"><span class="ki"><x-ic name="history" /></span><div><span class="k">Deploys</span><b>{{ $runs->count() }}</b>
                @if ($last = $runs->first())<small class="muted">last {{ $ago($last['finished_at'] ?? null) }}</small>@endif</div></div>
        </div>
        @if ($cronOk === null)
            <div class="howto" style="margin:12px 0 0"><x-ic name="info" /><span><b>The auto-deploy has not run on this server yet.</b> Add the cron job from <span class="mono">docs/DEPLOY-STAGING.md</span> (step 11), or run <span class="mono">bash scripts/deploy.sh</span> once in the Terminal.</span></div>
        @elseif ($cronOk === false)
            <div class="howto" style="margin:12px 0 0;background:#fdecec;border-color:#f3c2c2"><x-ic name="triangle-alert" /><span><b>No check for more than {{ $every * 2 }} minutes.</b> The cron job may be off or failing: see cPanel › Cron Jobs and <span class="mono">storage/logs/deploy/cron-errors.log</span>.</span></div>
        @endif
        @if (($check['status'] ?? '') === 'waiting_fix')
            <div class="howto" style="margin:12px 0 0"><x-ic name="triangle-alert" /><span>The newest commit <b class="mono">{{ substr($check['remote'] ?? '', 0, 7) }}</b> failed to deploy, so the server keeps the previous version and <b>will not try it again</b>. Push a fix, or run <span class="mono">bash scripts/deploy.sh --force</span> in the Terminal to try once more.</span></div>
        @endif
        @if (($check['status'] ?? '') === 'fetch_failed')
            <div class="howto" style="margin:12px 0 0"><x-ic name="triangle-alert" /><span><b>The server could not reach GitHub</b> at the last check, so it could not look for a new version. The site keeps running the current version. This is usually the server's deploy key or its internet connection; a developer can read the message below.</span></div>
        @endif
        @if (($check['status'] ?? '') === 'fetch_failed' && ! empty($check['message']))
            <pre class="mono xs" style="margin:12px 0 0;white-space:pre-wrap;background:#fdecec;padding:10px;border-radius:8px">{{ $check['message'] }}</pre>
        @endif
    </section>

    <section class="card">
        <div class="scroll mcards"><table class="tbl mcards">
            <thead><tr><th>Version</th><th>Result</th><th>Commits</th><th>Steps</th><th>When</th></tr></thead>
            <tbody>
                @forelse ($runs as $r)
                    @php $n = count($r['commits']); $first = $r['commits'][0] ?? null; @endphp
                    <tr class="rlink mrow {{ $r['status'] === 'failed' ? 'fail' : '' }}" tabindex="0" wire:key="dp-{{ $r['id'] }}" wire:click="view('{{ $r['id'] }}')" x-on:keydown.enter="$wire.view('{{ $r['id'] }}')">
                        <td><b class="mono">{{ substr($r['from'], 0, 7) }} → {{ substr($r['to'], 0, 7) }}</b>
                            <div class="xs muted">{{ Deployments::headline($r) }}</div>@if ($first)<div class="xs muted">{{ \Illuminate\Support\Str::limit($first['subject'], 60) }}</div>@endif</td>
                        <td>{!! $chip($r) !!}@if ($r['rolled_back'])<div class="xs muted">Rolled back</div>@endif</td>
                        <td class="small">{{ $n }} {{ $n === 1 ? 'commit' : 'commits' }}<div class="xs muted">{{ $r['files_changed'] ?? 0 }} files</div></td>
                        <td class="small">@foreach (Deployments::STEPS as $k => $label)@if (($r['steps'][$k] ?? '') === 'ok')<span class="chip sm c-gray" style="margin:0 4px 4px 0">{{ $label }}</span>@endif @endforeach
                            @if ($r['failed_step'])<span class="chip sm c-red">{{ Deployments::STEPS[$r['failed_step']] ?? $r['failed_step'] }} failed</span>@endif</td>
                        <td class="nowrap small">{{ $dt($r['finished_at'] ?? null) }}<div class="xs muted">{{ $dur((int) $r['duration']) }}</div></td>
                        <td class="mc" colspan="5">
                            <div class="mc-top"><span class="mc-t"><b class="mono">{{ substr($r['from'], 0, 7) }} → {{ substr($r['to'], 0, 7) }}</b><small>{{ $dt($r['finished_at'] ?? null) }}</small></span>{!! $chip($r) !!}</div>
                            <div class="mc-mid"><div class="mc-meta"><span>{{ Deployments::headline($r) }}</span>@if ($first)<span>{{ \Illuminate\Support\Str::limit($first['subject'], 50) }}</span>@endif</div></div>
                            <div class="mc-act"><span class="mc-grow xs muted">{{ $dur((int) $r['duration']) }}</span><x-ib icon="eye" tip="Details" wire:click.stop="view('{{ $r['id'] }}')" /></div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty"><span class="big"><x-ic name="rocket" /></span><h3>No deploys yet</h3><p class="muted small">Runs show up here after the server finds a new commit on {{ config('pms.deploy.branch') }}.</p></div></td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>

    @if ($r = $this->run)
        <div class="overlay dr" id="overlay" wire:key="dp-dr-{{ $r['id'] }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <aside class="drawer" role="dialog" aria-modal="true" aria-labelledby="dp-title" style="max-width:760px;width:100%">
                <div class="modal-h">{!! $chip($r) !!}<div style="flex:1;min-width:0"><h3 id="dp-title" class="mono" style="padding-top:0">{{ substr($r['from'], 0, 7) }} → {{ substr($r['to'], 0, 7) }}</h3><div class="xs muted">{{ $dt($r['started_at'] ?? null) }} · {{ $dur((int) $r['duration']) }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="dr-body">
                    <div class="howto" style="margin-bottom:12px"><x-ic name="message-circle-question" /><span><b>What happened:</b> {{ Deployments::story($r) }}</span></div>
                    <dl class="dl"><dt>Branch</dt><dd>{{ $r['branch'] }}</dd>
                        <dt>From</dt><dd class="mono xs">{{ $r['from'] }}</dd>
                        <dt>To</dt><dd class="mono xs">{{ $r['to'] }}</dd>
                        <dt>Live after</dt><dd class="mono xs">{{ $r['live'] ?? '—' }}@if ($r['rolled_back']) <span class="chip sm c-amber">rolled back</span>@endif</dd></dl>
                    @if ($r['warning'])
                        <div class="howto" style="margin-top:12px"><x-ic name="triangle-alert" /><span>{{ $r['warning'] }}</span></div>
                    @endif

                    <div class="sec-h"><x-ic name="list-checks" />Steps</div>
                    <dl class="dl">
                        @foreach (Deployments::STEPS as $k => $label)
                            @php [$res, $cls] = Deployments::STEP_RESULT[$r['steps'][$k] ?? ''] ?? ['Not reached', 'c-gray']; @endphp
                            <dt>{{ $label }}</dt><dd><span class="chip sm {{ $cls }}">{{ $res }}</span></dd>
                        @endforeach
                    </dl>

                    <div class="sec-h"><x-ic name="git-commit-horizontal" />Commits ({{ count($r['commits']) }})</div>
                    @forelse ($r['commits'] as $c)
                        <div style="padding:8px 0;border-bottom:1px solid var(--line, #e5e7eb)"><b class="mono xs">{{ $c['short'] }}</b> {{ $c['subject'] }}<div class="xs muted">{{ $c['author'] }} · {{ $dt($c['date']) }}</div></div>
                    @empty
                        <p class="small muted">No new commits (the same version was run again).</p>
                    @endforelse

                    <div class="sec-h"><x-ic name="terminal" />Output</div>
                    @if ($out = $this->output)
                        <pre class="mono xs" style="white-space:pre-wrap;word-break:break-word;background:#0f172a;color:#e2e8f0;padding:12px;border-radius:8px;max-height:420px;overflow:auto">{{ $out }}</pre>
                    @else
                        <p class="small muted">The output file is gone (only the newest runs are kept).</p>
                    @endif
                </div>
            </aside>
        </div>
    @endif
</div>
