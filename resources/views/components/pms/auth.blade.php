{{-- Sign-in pages in the mock's design (renderLogin): form on the left, the blue panel on the right. --}}
@props(['title' => 'Sign in'])
@php $company = config('pms.company'); @endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · {{ $company['name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/pms.css', 'resources/js/pms.js'])
    <script>window.PMS_ICONS = @json(\App\Support\Icon::forJs());</script>
</head>
<body>
<div id="root">
<section class="login">
    <div class="l">{{ $slot }}</div>
    <div class="r">
        <div style="max-width:480px">
            <div class="xs" style="font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--blue-d);margin-bottom:12px">Project &amp; campaign tracking</div>
            <h1 style="font-size:38px;line-height:1.18;color:#0f2a52">Every project has a manager and a person in charge.</h1>
        </div>
        <div class="feat"><b class="n">1</b><div><b>Open and assign</b><div class="small muted">Open a project or a campaign, pick the managers and the PIC, and list what must be prepared first.</div></div></div>
        <div class="feat"><b class="n">2</b><div><b>Confirm, plan, track</b><div class="small muted">Managers and PIC confirm, then plan milestones and tasks. Staff write a short update and submit their work.</div></div></div>
        <div class="feat"><b class="n">3</b><div><b>Full history</b><div class="small muted">Every action is recorded in the audit log.</div></div></div>
        <div class="xs muted" style="margin-top:18px">Version {{ config('app.version') }}</div>
    </div>
</section>
</div>
<div id="tip" hidden></div>
<div id="toasts" aria-live="polite"></div>
<div id="modal-root"></div>
</body>
</html>
