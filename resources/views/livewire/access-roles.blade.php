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
        // On / Off actions are switches, the same as the Pages tab; actions with levels (All / Dept / Own) keep the small menu (user 2026-12-15)
        if ($kind === 'onoff') {
            $sys = $r->key === 'sysadmin'; $on = $sys || $this->level($r->key, $key) === 1; $fixed = $sys || ! $edit;
            $tip = $sys ? 'System Admin always has this' : ($edit ? ($on ? 'On · click to switch off' : 'Off · click to switch on') : ($on ? 'On' : 'Off'));
            return '<button type="button" class="switch '.($on ? 'on' : '').'" role="switch" aria-checked="'.($on ? 'true' : 'false').'" aria-label="'.e($label).' for '.e($r->name).'" data-tip="'.e($tip).'"'
                .($fixed ? ' disabled' : '').' wire:click="setLevel(\''.$r->key.'\', \''.$key.'\', \''.($on ? '0' : '1').'\')"><i></i></button>';
        }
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
@php
    $tab = $this->tab === 'actions' ? 'actions' : 'pages';
    $q = mb_strtolower(trim($this->q));
    $match = fn ($label, $group) => $q === '' || str_contains(mb_strtolower($label.' '.$group), $q);
    $pageRows = collect($this->pages)->filter(fn ($x) => $match($x[2], $x[0]))
        ->filter(fn ($x) => ! $this->changed || $roles->contains(fn ($r) => $this->pageChanged($r->key, $x[1])))->values();
    $actRows = collect(config('pms.perms'))->filter(fn ($x) => $match($x[2], $x[1]))
        ->filter(fn ($x) => ! $this->changed || $roles->contains(fn ($r) => $this->actionChanged($r->key, $x[0])))->values();
    $nPages = count($this->pages); $nActs = count(config('pms.perms'));
    $count = fn ($r) => $tab === 'pages'
        ? collect($this->pages)->filter(fn ($x) => $this->hasPage($r->key, $x[1]))->count().'/'.$nPages
        : collect(config('pms.perms'))->filter(fn ($x) => Access::level($r->key, $x[0]) !== 0)->count().'/'.$nActs;
    $hl = fn ($k) => $this->focus === $k ? ' hl' : '';
@endphp
<div>
<nav class="ptabs" role="tablist" aria-label="Access Roles" style="margin-bottom:2px">
        <button type="button" role="tab" aria-selected="{{ $tab === 'pages' ? 'true' : 'false' }}" class="ptab {{ $tab === 'pages' ? 'on' : '' }}" wire:click="$set('tab', 'pages')"><x-ic name="layout-grid" />Pages <span class="n">{{ $nPages }}</span></button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'actions' ? 'true' : 'false' }}" class="ptab {{ $tab === 'actions' ? 'on' : '' }}" wire:click="$set('tab', 'actions')"><x-ic name="mouse-pointer-click" />Actions <span class="n">{{ $nActs }}</span></button>
    </nav>
    <section class="card ar-main">
        <div class="ar-tools">
            <div class="search"><x-ic name="search" /><input type="search" placeholder="Search page or action" wire:model.live.debounce.250ms="q" aria-label="Search page or action"></div>
            <label class="btn sm sec ar-chg {{ $this->changed ? 'on' : '' }}" data-tip="A blue frame marks a cell that differs from the default"><input type="checkbox" class="cb" wire:model.live="changed">Show only changes</label>
            @if ($edit)<button type="button" class="btn sm sec" wire:click="askReset('{{ $tab }}')"><x-ic name="rotate-ccw" />Reset to default</button>@endif
        </div>
        <div class="scroll mcards"><table class="tbl ar mcards"><thead><tr><th>@if ($tab === 'pages'){{ 'Page' }}@else<span data-tip="Dept = their own department · Own = their own tasks only">Action <x-ic name="info" /></span>@endif</th>
            @foreach ($roles as $r)<th class="c{{ $hl($r->key) }}"><button type="button" class="ar-rh" wire:click="focusRole('{{ $r->key }}')" data-tip="{{ $r->users_count }} {{ $r->users_count === 1 ? 'account' : 'accounts' }}{{ ($info[$r->key] ?? '') ? ' · '.$info[$r->key] : '' }} · click to highlight"><b>{{ $r->name }}</b><small>{{ $r->key === 'sysadmin' ? 'fixed' : $count($r) }}</small></button></th>@endforeach
            @if ($tab === 'actions' && $client)<th class="c"><span class="ar-rh"><b>{{ $client->name }}</b><small>portal</small></span></th>@endif</tr></thead><tbody>
        @if ($tab === 'pages')
            @forelse ($pageRows as [$g, $page, $label])
                @if ($g !== $grp)@php $grp = $g; @endphp<tr class="ar-g"><td colspan="{{ $cols }}">{{ $g }}</td></tr>@endif
                <tr class="mrow" wire:key="pa-{{ $page }}"><td>{{ $label }}</td>
                    @foreach ($roles as $r)<td class="c{{ $hl($r->key) }} {{ $this->pageChanged($r->key, $page) ? 'chg' : '' }}">{!! $pageSwitch($r, $page, $label) !!}</td>@endforeach
                    <td class="mc" colspan="{{ $cols }}"><div class="mc-top"><span class="mc-t"><b>{{ $label }}</b><small>{{ $g }}</small></span></div>
                        <div class="ar-mgrid">@foreach ($roles as $r)<div class="ar-mi"><span>{{ $r->name }}</span>{!! $pageSwitch($r, $page, $label) !!}</div>@endforeach</div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $cols }}" class="ar-none">{{ $this->changed ? 'Nothing differs from the default.' : 'No page matches your search.' }}</td></tr>
            @endforelse
        @else
            @forelse ($actRows as $p)
                @if ($p[1] !== $grp2)@php $grp2 = $p[1]; @endphp<tr class="ar-g"><td colspan="{{ $acols }}">{{ $p[1] }}</td></tr>@endif
                <tr class="mrow" wire:key="ap-{{ $p[0] }}"><td>{{ $p[2] }}</td>
                    @foreach ($roles as $r)<td class="c{{ $hl($r->key) }} {{ $this->actionChanged($r->key, $p[0]) ? 'chg' : '' }}">{!! $levelChip($r, $p) !!}</td>@endforeach
                    @if ($client)<td class="c">{!! $na('Not for client accounts') !!}</td>@endif
                    <td class="mc" colspan="{{ $acols }}"><div class="mc-top"><span class="mc-t"><b>{{ $p[2] }}</b><small>{{ $p[1] }}</small></span></div>
                        <div class="ar-mgrid">@foreach ($roles as $r)<div class="ar-mi"><span>{{ $r->name }}</span>{!! $levelChip($r, $p) !!}</div>@endforeach</div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $acols }}" class="ar-none">{{ $this->changed ? 'Nothing differs from the default.' : 'No action matches your search.' }}</td></tr>
            @endforelse
            {{-- Client rights: built in, always on for client accounts, never for staff --}}
            @if ($client && ! $this->changed)
                @foreach (collect(config('pms.client_perms'))->filter(fn ($x) => $match($x[2], $x[1])) as [$key, $g, $label])
                    @if ($g !== $grp2)@php $grp2 = $g; @endphp<tr class="ar-g"><td colspan="{{ $acols }}">{{ $g }}</td></tr>@endif
                    <tr class="mrow" wire:key="ac-{{ $key }}"><td>{{ $label }}</td>
                        @foreach ($roles as $r)<td class="c">{!! $na('Only for client accounts') !!}</td>@endforeach
                        <td class="c"><span class="pc all" data-tip="Built in for client accounts. To stop one client, set it Inactive on the Clients page">On</span></td>
                        <td class="mc" colspan="{{ $acols }}"><div class="mc-top"><span class="mc-t"><b>{{ $label }}</b><small>{{ $g }}</small></span></div>
                            <div class="ar-mgrid"><div class="ar-mi"><span>{{ $client->name }}</span><span class="pc all">On</span></div></div></td>
                    </tr>
                @endforeach
            @endif
        @endif
        </tbody></table></div>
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
