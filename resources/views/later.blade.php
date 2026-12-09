{{-- Mock placeholder(): menu pages that are not built yet. --}}
@php [$id, $icon, $label, $group] = $page; @endphp
<x-pms.shell :title="$id === 'work' ? 'Work' : $label" :crumb="$group" :current="$id">
    <div class="card empty"><span class="big"><x-ic :name="$icon" /></span><h3>{{ $label }}</h3><p class="muted small">This page is built in a later phase. The menu, sign-in, sign-out and My tasks already work.</p></div>
</x-pms.shell>
