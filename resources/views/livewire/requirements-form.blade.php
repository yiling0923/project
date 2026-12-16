{{-- Requirements form — same markup as the mock (js/campaign-req.js PAGES.req, clientTestBox, reqHistory) --}}
@php
    use App\Models\Rollout;
    use App\Models\RolloutRequirement;
    use App\Support\RolloutRules as RR;
    $r = $this->roll;
    $c = $r->campaign;
    $isClient = $this->me->isClient();
    $fmtDT = fn ($d) => $d ? $d->format('d/m/y H:i') : '—';
@endphp
<div>
@if (! $this->allowed())
    <div class="card"><div class="empty"><span class="big"><x-ic name="lock" /></span><h3>This form isn't shared with you</h3><p class="muted small">{{ $isClient ? 'Ask your account manager to check which brands your account covers.' : 'It may have been removed, or you do not have access to it.' }}</p>
        <a class="btn sec" href="{{ $isClient ? route('portal') : route('work') }}"><x-ic name="arrow-left" />Back</a></div></div>
@else
    @php $edit = $this->canEdit(); $n = $r->requirements->count(); @endphp
    @if ($popup)
    <div class="overlay" id="overlay" wire:key="ov-rq" x-data x-on:mousedown.self="$wire.dispatch('req-close')" x-on:keydown.escape.window="$wire.dispatch('req-close')">
        <form class="modal wide" wire:submit="save" novalidate role="dialog" aria-modal="true" aria-labelledby="rq-title">
            <div class="modal-h"><span class="modal-ico"><x-ic name="file-pen-line" /></span><div style="flex:1;min-width:0"><h3 id="rq-title" style="padding-top:0">Requirements</h3><div class="small muted">{{ $r->title }} · {{ $r->brand?->label() }}</div></div>@if ($n)<button type="button" class="btn sm sec" wire:click="$set('history', true)"><x-ic name="history" />History ({{ $n }})</button>@endif<x-ib icon="x" tip="Close" x-on:click="$wire.dispatch('req-close')" /></div>
    @else
    <div style="display:flex;flex-direction:column;gap:18px">
        <section class="card pad req-head">
            <div><div class="xs muted">{{ $c->name }} · {{ $r->feature?->name }}</div><h2>{{ $r->title }}</h2>
                <div class="wc"><span class="chip c-gray">{{ $r->brand?->label() }}</span><span class="chip st-chip" style="--c:{{ RR::COLOR[$r->stage] }}"><x-ic :name="RR::ICON[$r->stage]" />{{ $r->stage }}</span><span class="xs muted">Go-live {{ $fmtDT($r->publish_at) }}</span></div></div>
            @if ($n)<button type="button" class="btn sec" wire:click="$set('history', true)"><x-ic name="history" />Change history ({{ $n }})</button>@endif
        </section>
    @endif

        @if ($isClient && $r->stage === 'Client testing')
            <div class="alert info"><x-ic name="flask-conical" /><div style="flex:1"><b>Ready for you to test.</b>@if ($r->staging_url) Open the <a class="link" href="{{ $r->staging_url }}" target="_blank" rel="noopener noreferrer">test site</a>, then tell us if it's good to go.@endif
                @if ($r->client_ok_at)<div style="margin-top:6px;color:#128a79"><x-ic name="badge-check" /> You approved this on {{ $fmtDT($r->client_ok_at) }}.</div>
                @else<div class="wc" style="margin-top:10px"><button type="button" class="btn sm ok" wire:click="approve"><x-ic name="badge-check" />Looks good, approve</button><button type="button" class="btn sm sec" onclick="document.getElementById('rq-mechanics')?.focus()"><x-ic name="file-pen-line" />Ask for changes</button></div>@endif</div></div>
        @endif

        @if ($popup)
            <div class="note"><x-ic name="info" /><span>{{ $edit ? "Change anything that is different and save. Each save is kept as a new version with your name and the time, and the team is told what changed. Old versions can't be edited or deleted." : 'Read only.' }}</span></div>
        @else
        <form class="card pad" wire:submit="save" novalidate>
            <div class="sh"><div><h3><x-ic name="file-pen-line" />Requirements</h3><div class="small muted">{{ $edit ? "Change anything that is different and save. Each save is kept as a new version with your name and the time, and the team is told what changed. Old versions can't be edited or deleted." : 'Read only.' }}</div></div></div>
        @endif
            <div class="fgrid">
                {{-- Draft A (user 2026-11-24): long fields full width; short ones in pairs, and both boxes of a pair are as tall
                     as the taller one. Every box shows all its text (no scrolling inside). --}}
                @foreach (RolloutRequirement::FIELDS as $k => $l)
                    <div class="req-f {{ in_array($k, ['objective', 'mechanics', 'assets', 'notes'], true) ? 'full' : '' }}"><label for="rq-{{ $k }}">{{ $l }}</label>
                        <textarea class="input req-ta" id="rq-{{ $k }}" rows="2" maxlength="5000" wire:model="f.{{ $k }}" @readonly(! $edit) @if ($edit) placeholder="{{ RolloutRequirement::EXAMPLES[$k] ?? '' }}" @endif
                            x-data="{ fit() { const s = $el.style; s.flex = 'none'; s.minHeight = '0'; s.height = 'auto'; const h = $el.scrollHeight + 2; s.height = ''; s.flex = ''; s.minHeight = Math.max(h, 48) + 'px' } }"
                            x-init="$nextTick(() => fit())" x-on:input="fit()" x-on:resize.window.debounce.150ms="fit()"></textarea></div>
                @endforeach
            </div>
            @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
            @if ($popup)
                <div class="modal-f"><button type="button" class="btn sec" x-on:click="$wire.dispatch('req-close')"><x-ic name="x" />{{ $edit ? 'Cancel' : 'Close' }}</button>@if ($edit)<button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="save" />Save{{ $n ? ' as version '.($n + 1) : '' }}</button>@endif</div>
        </form>
    </div>
            @else
            @if ($edit)<div class="modal-f" style="margin-top:14px"><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="save" />Save{{ $n ? ' as version '.($n + 1) : '' }}</button></div>@endif
        </form>
    </div>
            @endif

    @if ($history)
        @php $V = $r->requirements->values(); @endphp
        <div class="overlay" id="overlay" wire:key="ov-rh" x-data x-on:mousedown.self="$wire.set('history', false)" x-on:keydown.escape.window="$wire.set('history', false)">
            <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="rh-title">
                <div class="modal-h"><span class="modal-ico"><x-ic name="history" /></span><div style="flex:1;min-width:0"><h3 id="rh-title" style="padding-top:0">Change history</h3><div class="small muted">{{ $r->title }} · {{ $r->brand?->label() }}</div></div><x-ib icon="x" tip="Close" wire:click="$set('history', false)" /></div>
                <p class="small muted">Every saved version, newest first, with who changed it and when. Old text is struck through; new text is highlighted. Versions can't be edited or deleted.</p>
                <div class="vers">@foreach ($V->reverse() as $i => $v)
                    @php $prev = $i ? $V[$i - 1]->fields : []; $ch = collect(RolloutRequirement::FIELDS)->filter(fn ($l, $k) => $i ? ($prev[$k] ?? '') !== ($v->fields[$k] ?? '') : ! empty($v->fields[$k])); @endphp
                    <div class="ver"><div class="ver-h"><span class="chip c-blue">v{{ $i + 1 }}</span><b class="small">{{ $v->user?->name ?? '—' }}</b><span class="xs muted">{{ $fmtDT($v->created_at) }}@if (! $i){{ $v->copied_from_rollout_id ? ' · copied from '.(Rollout::find($v->copied_from_rollout_id)?->brand?->label() ?? '') : ' · first version' }}@endif</span></div>
                        @forelse ($ch as $k => $l)<div class="diff"><div class="diff-f">{{ $l }}</div>@if (($prev[$k] ?? '') !== '')<del>{{ $prev[$k] }}</del>@endif<ins>@if (($v->fields[$k] ?? '') !== ''){{ $v->fields[$k] }}@else<i>(cleared)</i>@endif</ins></div>@empty<p class="xs muted">No changes.</p>@endforelse</div>
                @endforeach</div>
                <div class="modal-f"><button type="button" class="btn" wire:click="$set('history', false)"><x-ic name="check" />Close</button></div>
            </div>
        </div>
    @endif
@endif
</div>
