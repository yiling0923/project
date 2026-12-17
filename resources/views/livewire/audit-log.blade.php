{{--
    System › Audit log — same markup and classes as the mock (js/system.js PAGES.audit / drawAudit / viewAudit).
    Phones: rows become cards and the headers become a Sort select (ui-standards #3).
--}}
@php
    use App\Livewire\AuditLogPage;
    $all = $this->entries;
    $fails = $all->where('result', 'Failed')->count();
    $types = $all->pluck('type')->unique()->sort()->values();
    $people = $all->pluck('who')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
    $total = $this->list->count();
    $page = min($this->page, $this->pages);
    $a = $total ? ($page - 1) * $size + 1 : 0;
    $b = min($total, $page * $size);
    $nums = [];
    for ($p = 1; $p <= $this->pages; $p++) {
        if ($p === 1 || $p === $this->pages || abs($p - $page) <= 1) { $nums[] = $p; } elseif (end($nums) !== '…') { $nums[] = '…'; }
    }
    $th = function (string $k, string $label) {
        $on = $this->sort === $k; $d = $this->dir;
        $icon = $on ? ($d === -1 ? 'arrow-up' : 'arrow-down') : 'arrow-up-down';
        return '<th aria-sort="'.($on ? ($d === -1 ? 'descending' : 'ascending') : 'none').'"><button type="button" class="th-sort '.($on ? 'on' : '').'" wire:click="sortBy(\''.$k.'\')">'.e($label).\App\Support\Icon::svg($icon).'</button></th>';
    };
    $chip = fn ($e) => $e['result'] === 'Failed'
        ? '<span class="chip sm c-red">'.\App\Support\Icon::svg('circle-x').'Failed</span>'
        : '<span class="chip sm c-green">'.\App\Support\Icon::svg('circle-check').'Success</span>';
    $initials = fn ($who) => $who === 'Visitor' ? '?' : mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim(preg_replace('/\(.*?\)/', '', $who))) ?: [], 0, 2))));
    $avStyle = function ($who) { $h = 5381; foreach (mb_str_split($who) as $ch) { $h = (($h * 33) ^ mb_ord($ch)) & 0xFFFFFFFF; } [$bg, $fg] = \App\Models\User::AV_COL[$h % count(\App\Models\User::AV_COL)]; return "background:{$bg};color:{$fg}"; };
    $chips = array_filter(['fRes' => $fRes !== '' ? $fRes : null, 'fType' => $fType !== '' ? $fType : null, 'fWho' => $fWho !== '' ? $fWho : null]);
    $sorts = ['def:1' => 'Sort: Newest first', 'when:1' => 'Sort: Oldest first', 'action:1' => 'Sort: Action A–Z', 'who:1' => 'Sort: Who A–Z'];
@endphp
<div>

    <section class="card">
        <div class="toolbar">
            <div class="search"><x-ic name="search" />
                <input wire:model.live.debounce.150ms="q" placeholder="Search action, item, person or what happened" aria-label="Search the audit log" autocomplete="off">
                <button type="button" class="qx" @if ($q === '') hidden @endif data-tip="Clear search" aria-label="Clear search" wire:click="$set('q', '')"><x-ic name="x" /></button>
            </div>
            <x-filter-pop :count="count($chips)" clear="clearFilters">
            <div class="flp-r"><label>Result</label><select class="input sel {{ $fRes !== '' ? 'on' : '' }}" aria-label="Success and failed" wire:model.live="fRes">
                <option value="">Success and failed</option><option value="Success">Success</option><option value="Failed">Failed ({{ $fails }})</option>
            </select></div>
            <div class="flp-r"><label>Item</label><select class="input sel {{ $fType !== '' ? 'on' : '' }}" aria-label="All items" wire:model.live="fType">
                <option value="">All items</option>@foreach ($types as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
            </select></div>
            <div class="flp-r"><label>Person</label><select class="input sel {{ $fWho !== '' ? 'on' : '' }}" aria-label="Everyone" wire:model.live="fWho">
                <option value="">Everyone</option>@foreach ($people as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach
            </select></div>
            </x-filter-pop>
            <select class="input sel m-only" aria-label="Sort" wire:change="sortPick($event.target.value)">
                @foreach ($sorts as $v => $l)<option value="{{ $v }}" @selected($v === $sort.':'.$dir)>{{ $l }}</option>@endforeach
            </select>
            <button type="button" class="btn sec" wire:click="exportCsv"><x-ic name="download" />Export CSV</button>
        </div>
        @if ($chips)
            <div class="fchips">
                @foreach ($chips as $prop => $label)<button type="button" class="fchip" wire:click="$set('{{ $prop }}', '')">{{ $label }}<x-ic name="x" /></button>@endforeach
                <button type="button" class="link small" wire:click="clearFilters">Clear all</button>
            </div>
        @endif

        <div class="scroll mcards"><table class="tbl au mcards">
            <thead><tr>{!! $th('action', 'Action') !!}<th>Result</th><th>Item</th>{!! $th('who', 'Who') !!}{!! $th('when', 'When') !!}</tr></thead>
            <tbody>
                @forelse ($this->rows as $e)
                    <tr class="rlink mrow {{ $loop->odd ? 'zb' : '' }} {{ $e['result'] === 'Failed' ? 'fail' : '' }}" tabindex="0" wire:key="au-{{ $e['key'] }}" wire:click="view('{{ $e['key'] }}')" x-on:keydown.enter="$wire.view('{{ $e['key'] }}')">
                        <td><b>{{ $e['action'] }}</b><div class="xs muted au-story">@if (mb_strlen($e['story']) > 160)<span data-tip="{{ $e['story'] }}">{{ mb_substr($e['story'], 0, 160) }}…</span>@else{{ $e['story'] }}@endif</div></td>
                        <td>{!! $chip($e) !!}</td>
                        <td><div class="au-it"><span class="chip sm ty-{{ \Illuminate\Support\Str::slug($e['type']) }}">{{ $e['type'] }}</span><span class="small" @if (mb_strlen($e['item']) > 40) data-tip="{{ $e['item'] }}" @endif>{{ $e['item'] !== '' ? $e['item'] : '—' }}</span></div></td>
                        <td><span class="who-c"><span class="av sm0" style="{{ $avStyle($e['who']) }}">{{ $initials($e['who']) }}</span><span><b>{{ $e['who'] }}</b><small>{{ $e['pos'] }}</small></span></span></td>
                        <td class="nowrap small">{{ $e['at']?->format('d/m/y H:i') }}</td>
                        {{-- phones only: the same row as a card --}}
                        <td class="mc" colspan="5">
                            <div class="mc-top"><span class="mc-t"><b>{{ $e['action'] }}</b><small>{{ $e['at']?->format('d/m/y H:i') }}</small></span>{!! $chip($e) !!}</div>
                            <div class="xs muted" style="margin:4px 0">{{ mb_strimwidth($e['story'], 0, 140, '…') }}</div>
                            <div class="mc-mid"><div class="mc-meta"><span class="chip sm ty-{{ \Illuminate\Support\Str::slug($e['type']) }}">{{ $e['type'] }}</span><span>{{ $e['item'] !== '' ? $e['item'] : '—' }}</span></div>
                                <span class="av sm0" style="{{ $avStyle($e['who']) }}" data-tip="{{ $e['who'] }}">{{ $initials($e['who']) }}</span></div>
                            <div class="mc-act"><span class="mc-grow xs muted">{{ $e['who'] }}</span><x-ib icon="eye" tip="Details" wire:click.stop="view('{{ $e['key'] }}')" /></div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty"><span class="big"><x-ic name="search-x" /></span><h3>{{ $all->count() ? 'Nothing matches' : 'No entries yet' }}</h3><p class="muted small">{{ $all->count() ? 'Try clearing the search or a filter.' : 'Actions show up here as people use the system.' }}</p></div></td></tr>
                @endforelse
            </tbody>
        </table></div>

        <div class="pager">
            <span class="small muted">{{ $a }}–{{ $b }} of {{ $total }}</span>
            <div class="pager-r">
                <label class="small muted pgs">Rows per page
                    <select wire:model.live="size">@foreach (AuditLogPage::SIZES as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
                </label>
                <span class="pg">
                    <button type="button" class="icon-btn" @disabled($page <= 1) wire:click="goPage({{ $page - 1 }})" data-tip="Previous page" aria-label="Previous page"><x-ic name="chevron-left" /></button>
                    @foreach ($nums as $p)
                        @if ($p === '…')<span class="muted">…</span>@else<button type="button" class="pgn {{ $p === $page ? 'on' : '' }}" wire:click="goPage({{ $p }})">{{ $p }}</button>@endif
                    @endforeach
                    <button type="button" class="icon-btn" @disabled($page >= $this->pages) wire:click="goPage({{ $page + 1 }})" data-tip="Next page" aria-label="Next page"><x-ic name="chevron-right" /></button>
                </span>
            </div>
        </div>
    </section>

    {{-- ================= detail (mock viewAudit slide-over) ================= --}}
    @if ($e = $this->entry)
        @php
            $parts = array_values(array_filter(explode('; ', $e['detail']), fn ($p) => $p !== ''));
            $link = $this->openLink($e);
        @endphp
        <div class="overlay dr" id="overlay" wire:key="au-dr-{{ $e['key'] }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <aside class="drawer dr-pop au-pop" role="dialog" aria-modal="true" aria-labelledby="au-title">
                <div class="modal-h"><div style="flex:1;min-width:0"><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><h3 id="au-title" style="padding-top:0;flex:0 1 auto">{{ $e['action'] }}</h3>{!! $chip($e) !!}</div><div class="xs muted">{{ $e['at']?->format('d/m/y H:i') }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="dr-body">
                    <div class="howto {{ $e['result'] === 'Failed' ? 'bad' : '' }}" style="margin-bottom:12px"><x-ic name="message-circle-question" /><span><b>What happened:</b> {{ $e['story'] }}</span></div>
                    <dl class="dl"><dt>Item</dt><dd><span class="chip sm ty-{{ \Illuminate\Support\Str::slug($e['type']) }}">{{ $e['type'] }}</span> {{ $e['item'] !== '' ? $e['item'] : '—' }}</dd>
                        <dt>Who</dt><dd><b>{{ $e['who'] }}</b>@if ($e['pos'])<div class="xs muted">{{ $e['pos'] }}</div>@endif</dd>
                        <dt>When</dt><dd>{{ $e['at']?->format('d/m/y H:i') }}</dd><dt>Result</dt><dd>{{ $e['result'] }}</dd></dl>
                    <div class="sec-h"><x-ic name="git-compare" />{{ $e['result'] === 'Failed' ? 'Why it failed' : 'What changed' }} <span class="xs muted" style="font-weight:400">(as recorded)</span></div>
                    @if ($parts)
                        <ul class="au-ch">
                            @foreach ($parts as $part)
                                @if (preg_match('/^(.*?): (.*) → (.*)$/u', $part, $m))
                                    <li><span class="xs muted">{{ $m[1] }}</span><div><s>{{ $m[2] }}</s> → <b>{{ $m[3] }}</b></div></li>
                                @else
                                    <li>{{ $part }}</li>
                                @endif
                            @endforeach
                        </ul>
                    @else
                        <p class="small muted">No more details.</p>
                    @endif
                    @if ($link)
                        <div class="wc"><a class="btn sec" href="{{ $link[1] }}"><x-ic name="external-link" />{{ $link[0] }}</a></div>
                    @endif
                    <p class="xs muted"><x-ic name="lock" /> Audit entries cannot be edited or deleted.</p>
                </div>
            </aside>
        </div>
    @endif
</div>
