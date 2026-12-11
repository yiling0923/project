<div style="display:flex;flex-direction:column;gap:18px">
    <livewire:task-list scope="mine" heading="My tasks"
        :sub="$open.' open '.($open === 1 ? 'task' : 'tasks').'. Write a short update each working day, then submit the work when it is done.'"
        wire:key="tl-mine" />
    {{-- "Tasks you review" taken away (user 2026-11-25): reviews come through the bell / pop-out cards and the project's Tasks tab --}}
</div>
