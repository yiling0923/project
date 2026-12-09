{{-- History tab (user 2026-12-09): every action on this project / campaign, newest first, nothing else. --}}
@php
    $hist = $this->seesAll() || $campaign ? $this->history() : collect();
@endphp
<div>
    {!! view('livewire.partials.history-card', ['hist' => $hist, 'histAll' => true, 'campaign' => $campaign, 'all' => true])->render() !!}
</div>
