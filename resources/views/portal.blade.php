{{-- Client Dashboard = mock client portal "Requirements forms" (js/portal). Campaign forms arrive with campaigns in a later phase. --}}
@php $me = auth()->user(); $client = $me->clientContact?->client; @endphp
<x-pms.shell title="Requirements forms" crumb="Client" current="portal">
    <div style="display:flex;flex-direction:column;gap:18px">
        <section class="card pad portal-head"><x-ic name="building-2" /><div><b>{{ $client?->name }}</b><div class="small muted">Signed in as {{ $me->name }}. You only see your own brands. Fill in each form so the team knows what to build. When a task is ready for testing, open it to approve or ask for changes.</div></div></section>
        <div class="card"><div class="empty"><span class="big"><x-ic name="file-text" /></span><h3>Nothing to fill in yet</h3><p class="muted small">Your account manager will share a form with you when a campaign starts.@if ($client?->accountManager) Your account manager is {{ $client->accountManager->name }}.@endif</p></div></div>
    </div>
</x-pms.shell>
