{{--
    The app shell from the mock (renderShell): sidebar + page head. Used by every signed-in page.
    $flux = true loads Tailwind + Flux as well (settings pages from the starter kit).
--}}
@props(['title' => '', 'crumb' => null, 'current' => null, 'flux' => false, 'actions' => null, 'back' => null])
@php
    $u = auth()->user();
    $company = config('pms.company');
    $built = config('pms.built');
    $u->loadMissing('role', 'employee.department', 'clientContact.client');
    $client = $u->isClient();
    $nav = $client ? config('pms.client_nav') : config('pms.nav');   // clients only see the client menu (mock GUEST_NAV)
    $myTasksBadge = $client ? 0 : \App\Models\Task::with('project', 'latestUpdate')->where('assignee_id', $u->id)->get()
        ->filter(fn ($t) => $t->isLive() && ! $t->project->isShelved() && ($t->isOverdue() || $t->noUpdateToday()))->count();
    // P2 count badges: Overview = waiting for you · Projects & Campaigns = projects to confirm · My tasks = late or today's update not written
    $badges = $client ? [] : [
        'overview' => [count(\App\Support\Waiting::for($u)), 'waiting for you'],
        'work' => [\App\Support\Waiting::toConfirm($u), 'waiting to start'],
        'mytasks' => [$myTasksBadge, 'late or need today’s update'],
    ];
    $bellN = \App\Support\Waiting::bellCount($u);   // a client's bell counts only the unread messages
    $bellLabel = $bellN ? "Notifications, {$bellN} need attention" : 'Notifications';
    // live sync + bell ding + pop-out cards (user 2026-11-25; App\Support\LiveSync, resources/js/pms.js)
    // v = empty: the first ask (right after the page loads) brings the cards
    $sync = ['url' => route('sync'), 'v' => '', 'n' => \App\Support\LiveSync::lastNote($u),
        'every' => max(1, (int) config('pms.sync_seconds', 1)), 'open' => \App\Support\LiveSync::firstToday($u)];
@endphp
<!doctype html>
<html lang="en" data-sb="open">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ $company['name'] }}</title>
    <script>try { document.documentElement.dataset.sb = localStorage.getItem('pm_mock_sidebar') === 'rail' ? 'rail' : 'open'; } catch (e) { }</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @if ($flux)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/pms.js'])
    @else
        @vite(['resources/css/pms.css', 'resources/js/pms.js'])
    @endif
    <script>window.PMS_ICONS = @json(\App\Support\Icon::forJs());</script>
    @if ($sync)<script>window.PMS_SYNC = @json($sync);</script>@endif
</head>
<body>
<div id="root">
<div class="shell">
    <div class="sb-backdrop" id="sbb" onclick="openSb(false)"></div>
    <aside class="sidebar" id="sidebar" aria-label="Main menu">
        <div class="sb-head">
            <div class="logo" style="width:36px;height:36px;font-size:14px">{{ $company['logo'] }}</div>
            <div class="sb-name"><b>{{ $company['name'] }}</b><span>{{ $company['sub'] }}</span></div>
            <button type="button" class="bell sb-bell" id="bell" aria-label="{{ $bellLabel }}" aria-expanded="false" aria-controls="np" data-tip="Notifications" data-rail-tip onclick="window.dispatchEvent(new CustomEvent('bell-toggle'))"><x-ic name="bell" /><span class="bn" @if (! $bellN) hidden @endif>{{ $bellN > 9 ? '9+' : $bellN }}</span></button>
            <x-ib icon="x" tip="Close menu" tone="sb-close-mobile" onclick="openSb(false)" />
        </div>
        <a class="me me-link {{ $current === 'profile' ? 'on' : '' }}" href="{{ route('profile.edit') }}" data-tip="My profile · {{ $u->name }}" data-rail-tip aria-label="My profile" @if ($current === 'profile') aria-current="page" @endif>
            <span class="av" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span>
            <div class="me-text"><b>{{ $u->name }}</b><span>{{ $u->posLine() }}</span></div><x-ic name="chevron-right" />
        </a>
        <nav class="nav" id="nav" aria-label="Main">
            @foreach ($nav as [$group, $items])
                @php $vis = array_filter($items, fn ($i) => $u->canOpen($i[3] ?? $i[0])); @endphp {{-- [page, icon, label, optional permission key] --}}
                @if ($vis)
                    <div class="ng">{{ $group }}</div>
                    @foreach ($vis as [$id, $icon, $label])
                        <a href="{{ isset($built[$id]) ? route($built[$id]) : route('later', $id) }}" class="{{ $current === $id ? 'on' : '' }}" data-tip="{{ $label }}" data-rail-tip onclick="openSb(false)">
                            <x-ic :name="$icon" /><span class="nav-label">{{ $label }}</span>
                            @php [$bn, $btip] = $badges[$id] ?? [0, '']; @endphp
                            <span class="nbadge" @if (! $bn) hidden @endif data-tip="{{ $bn }} {{ $btip }}" aria-label="{{ $bn }} {{ $btip }}">{{ $bn > 99 ? '99+' : $bn }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="sb-grow"></div>
        <button type="button" class="out" onclick="askLogout()" data-tip="Sign out" data-rail-tip><x-ic name="log-out" /><span class="nav-label">Sign out</span></button>
        <div class="sb-ver" title="System version">Version {{ config('app.version') }}</div>
    </aside>
    <main class="main">
        {{-- Top bar (layout of the HR system, owner 2026-12-09): menu button, search, bell, who is signed in --}}
        <div class="topbar">
            <button type="button" class="icon-btn sb-toggle" id="sb-toggle" onclick="sbButton()" data-tip="Collapse Menu" aria-label="Collapse menu" aria-keyshortcuts="["><x-ic name="panel-left-close" /></button>
            @unless ($client)
                <form class="tb-search" role="search" method="GET" action="{{ route($built['work']) }}" onsubmit="if (!this.q.value.trim()) { event.preventDefault(); }">
                    <x-ic name="search" /><input type="search" name="q" id="tb-q" placeholder="Search projects, campaigns…" aria-label="Search projects and campaigns" autocomplete="off"><kbd>Ctrl K</kbd>
                </form>
            @endunless
            <div class="tb-right">
                <button type="button" class="bell hd-bell" id="bell2" aria-label="{{ $bellLabel }}" aria-expanded="false" aria-controls="np" onclick="window.dispatchEvent(new CustomEvent('bell-toggle'))"><x-ic name="bell" /><span class="bn" @if (! $bellN) hidden @endif>{{ $bellN > 9 ? '9+' : $bellN }}</span></button>
                <a class="tb-me" href="{{ route('profile.edit') }}" data-tip="My profile" aria-label="My profile"><span class="av" style="{{ $u->avatarStyle() }}">{{ $u->initials() }}</span><span class="tb-t"><b>{{ $u->name }}</b><span>{{ $u->role?->name ?? '' }}</span></span></a>
            </div>
        </div>
        <div class="head">
            {{-- Back = one level up, not the browser history (user 2026-11-24): e.g. a project → Projects & Campaigns.
                 Only sub-pages pass $back; pages in the menu have none, so Back never jumps to another section. --}}
            @if ($back)
                <a class="icon-btn bd back-btn" href="{{ $back }}" data-tip="Back" aria-label="Back to the previous page"><x-ic name="arrow-left" /></a>
            @endif
            <div><div class="crumb" id="crumb">{{ $crumb }}</div><h1 class="page-title" id="ptitle">{{ $title }}</h1></div>
            <div class="head-actions">
                <span id="head-actions" class="head-actions">{{ $actions ?? '' }}</span>
            </div>
        </div>
        <div id="view">{{ $slot }}</div>
    </main>
</div>
</div>
<livewire:bell />
<div id="tip" hidden></div>
<div id="toasts" aria-live="polite"></div>
<div id="pops" class="pops" aria-live="polite"></div>
<div id="modal-root"></div>
<form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
@if ($flux)
    @fluxScripts
@endif
@if (session('toast'))
    <script>document.addEventListener('DOMContentLoaded', () => toast(@json(session('toast'))));</script>
@endif
</body>
</html>
