{{--
    System › Access Roles — same markup and classes as the mock (js/system.js PAGES.access / permCell).
    Phones: each table row becomes a card listing the roles with their switch / level (ui-standards #3).
--}}
@php
    use App\Support\Access;
    $roles = $this->roles;
    $edit = $this->canEdit;
    $always = config('pms.always_pages');
    $info = config('pms.role_info');
    $tone = fn ($v) => $v === 1 ? 'all' : ($v === 0 ? 'off' : 'part');
    $short = fn ($kind, $v) => $kind === 'onoff' ? ($v === 1 ? 'On' : 'Off') : ([0 => 'Off', 'own' => 'Own', 'dept' => 'Dept', 1 => 'All'][$v] ?? (string) $v);
    $pageSwitch = function ($r, $page, $label) use ($always, $edit) {
        $on = $this->hasPage($r->key, $page); $sys = $r->key === 'sysadmin'; $fixed = $sys || in_array($page, $always, true) || ! $edit;
        $tip = $sys ? 'System Admin always has every page' : (in_array($page, $always, true) ? 'Home page: always on' : ($on ? 'On · click to switch off' : 'Off · click to switch on'));
        return '<button type="button" class="switch '.($on ? 'on' : '').'" role="switch" aria-checked="'.($on ? 'true' : 'false').'" aria-label="'.e($label).' for '.e($r->name).'" data-tip="'.e($tip).'"'
            .($fixed ? ' disabled' : '').' wire:click="togglePage(\''.$r->key.'\', \''.$page.'\', '.($on ? 'false' : 'true').')"><i></i></button>';
    };
    $levelChip = function ($r, $p) use ($tone, $short, $edit) {
        [$key, , $label, $kind] = $p;
        if ($r->key === 'sysadmin') return '<span class="pc all" data-tip="System Admin always has this">Always</span>';
        $v = $this->level($r->key, $key); $vl = Access::label($key, $v);
        if (! $edit) return '<span class="pc '.$tone($v).'" data-tip="'.e($vl).'">'.e($short($kind, $v)).'</span>';
        $items = collect(Access::levels($kind))->map(fn ($o) => '<button type="button" role="menuitemradio" aria-checked="'.($o[0] === $v ? 'true' : 'false').'" class="'.($o[0] === $v ? 'on' : '').'"'
            .' x-on:click="$el.closest(\'details\').open = false" wire:click="setLevel(\''.$r->key.'\', \''.$key.'\', \''.$o[0].'\')"><i class="dot '.$tone($o[0]).'"></i><span>'.e($o[1]).'</span>'.($o[0] === $v ? \App\Support\Icon::svg('check') : '').'</button>')->implode('');
        return '<details class="mm ar-dd" ontoggle="arMenuPos(this)"><summary class="pc '.$tone($v).'" aria-label="'.e($label).' for '.e($r->name).': '.e($vl).'" data-tip="'.e($vl).' · click to change">'.e($short($kind, $v)).'</summary>'
            .'<div class="mmenu ar-menu" role="menu">'.$items.'</div></details>';
    };
    $grp = $grp2 = '';
    $cols = $roles->count() + 1;
    // Actions table: an extra Client column at the end (user 2026-11-23, see docs/ui-standards.md #19)
    $client = $this->clientRole;
    $acols = $cols + ($client ? 1 : 0);
    $na = fn ($tip) => '<span class="xs muted" data-tip="'.e($tip).'">–</span>';
@endphp
<div>

    <div class="ar-cards">
        @foreach ($roles->concat(array_filter([$this->clientRole])) as $r)
            <div class="card ar-card"><div class="ar-h"><b>{{ $r->name }}</b>@if ($r->key === 'sysadmin')<span class="muted" data-tip="Built in, cannot be changed"><x-ic name="lock" /></span>@endif</div>
                <div class="xs muted">{{ $info[$r->key] ?? '' }}</div><div class="xs"><b>{{ $r->users_count }}</b> {{ $r->users_count === 1 ? 'account' : 'accounts' }}</div></div>
        @endforeach
    </div>

    <section class="card">
        <div class="ar-sec"><div class="sh"><div><h3>Page access</h3><div class="small muted">Which menu pages each role can open</div></div>
            @if ($edit)<div class="sh-r"><button type="button" class="btn sm sec" wire:click="askReset('pages')"><x-ic name="rotate-ccw" />Reset to default</button></div>@endif</div></div>
        <div class="scroll mcards"><table class="tbl ar mcards"><thead><tr><th>Page</th>@foreach ($roles as $r)<th class="c">{{ $r->name }}</th>@endforeach</tr></thead><tbody>
            @foreach ($this->pages as [$g, $page, $label])
                @if ($g !== $grp)@php $grp = $g; @endphp<tr class="ar-g"><td colspan="{{ $cols }}">{{ $g }}</td></tr>@endif
                <tr class="mrow" wire:key="pa-{{ $page }}"><td>{{ $label }}</td>
                    @foreach ($roles as $r)<td class="c">{!! $pageSwitch($r, $page, $label) !!}</td>@endforeach
                    <td class="mc" colspan="{{ $cols }}"><div class="mc-top"><span class="mc-t"><b>{{ $label }}</b><small>{{ $g }}</small></span></div>
                        <div class="ar-mgrid">@foreach ($roles as $r)<div class="ar-mi"><span>{{ $r->name }}</span>{!! $pageSwitch($r, $page, $label) !!}</div>@endforeach</div></td>
                </tr>
            @endforeach
        </tbody></table></div>
        <p class="xs muted ar-foot">Clients do not use the staff menu: they only see the requirements forms shared with them.</p>
    </section>

    <section class="card">
        <div class="ar-sec"><div class="sh"><div><h3>Actions</h3><div class="small muted">What each role can do · switch any of them</div></div>
            @if ($edit)<div class="sh-r"><button type="button" class="btn sm sec" wire:click="askReset('actions')"><x-ic name="rotate-ccw" />Reset to default</button></div>@endif</div></div>
        <div class="scroll mcards"><table class="tbl ar mcards"><thead><tr><th>Action</th>@foreach ($roles as $r)<th class="c">{{ $r->name }}</th>@endforeach @if ($client)<th class="c">{{ $client->name }}</th>@endif</tr></thead><tbody>
            @foreach (config('pms.perms') as $p)
                @if ($p[1] !== $grp2)@php $grp2 = $p[1]; @endphp<tr class="ar-g"><td colspan="{{ $acols }}">{{ $p[1] }}</td></tr>@endif
                <tr class="mrow" wire:key="ap-{{ $p[0] }}"><td>{{ $p[2] }}</td>
                    @foreach ($roles as $r)<td class="c">{!! $levelChip($r, $p) !!}</td>@endforeach
                    @if ($client)<td class="c">{!! $na('Not for client accounts') !!}</td>@endif
                    <td class="mc" colspan="{{ $acols }}"><div class="mc-top"><span class="mc-t"><b>{{ $p[2] }}</b><small>{{ $p[1] }}</small></span></div>
                        <div class="ar-mgrid">@foreach ($roles as $r)<div class="ar-mi"><span>{{ $r->name }}</span>{!! $levelChip($r, $p) !!}</div>@endforeach</div></td>
                </tr>
            @endforeach
            {{-- Client rights: built in, always on for client accounts, never for staff (staff cannot open the client portal) --}}
            @if ($client)
                @foreach (config('pms.client_perms') as [$key, $g, $label])
                    @if ($g !== $grp2)@php $grp2 = $g; @endphp<tr class="ar-g"><td colspan="{{ $acols }}">{{ $g }}</td></tr>@endif
                    <tr class="mrow" wire:key="ac-{{ $key }}"><td>{{ $label }}</td>
                        @foreach ($roles as $r)<td class="c">{!! $na('Only for client accounts') !!}</td>@endforeach
                        <td class="c"><span class="pc all" data-tip="Built in for client accounts. To stop one client, set it Inactive on the Clients page">On</span></td>
                        <td class="mc" colspan="{{ $acols }}"><div class="mc-top"><span class="mc-t"><b>{{ $label }}</b><small>{{ $g }}</small></span></div>
                            <div class="ar-mgrid"><div class="ar-mi"><span>{{ $client->name }}</span><span class="pc all">On</span></div></div></td>
                    </tr>
                @endforeach
            @endif
        </tbody></table></div>
        <p class="xs muted ar-foot"><b>Own department</b> = only people or work in their own department. <b>Own time</b> = only their own tasks. Page access still applies: a role without the page cannot use its actions. These rules are also checked on the server.</p>
    </section>

    @if ($modal)
        <div class="overlay" id="overlay" wire:key="ov-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            <form class="modal" role="alertdialog" aria-modal="true" aria-labelledby="m-title" aria-describedby="m-body" wire:submit="{{ $modal === 'reset-pages' ? 'resetPages' : 'resetActions' }}">
                <div class="modal-h"><span class="modal-ico bad"><x-ic name="rotate-ccw" /></span><h3 id="m-title">{{ $modal === 'reset-pages' ? 'Reset page access?' : 'Reset actions?' }}</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                <div class="modal-b" id="m-body">{{ $modal === 'reset-pages' ? 'Every role goes back to the default pages. Changes made here are lost.' : 'Every action goes back to its default for every role. Changes made here are lost.' }}</div>
                <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="rotate-ccw" />Reset</button></div>
            </form>
        </div>
    @endif
</div>
