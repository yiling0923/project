{{-- Layout for PMS pages built from the mock (mock CSS only, no Tailwind). $actions = buttons in the page head (mock #head-actions).
     $back = the page one level up (only sub-pages set it, e.g. a project → Projects & Campaigns); it draws the ← Back button. --}}
<x-pms.shell :title="$title ?? ''" :crumb="$crumb ?? null" :current="$current ?? null" :actions="$actions ?? null" :back="$back ?? null">
    {{ $slot }}
</x-pms.shell>
