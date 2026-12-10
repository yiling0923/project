<div style="display:flex;flex-direction:column;gap:18px">
    <livewire:task-list scope="mine" heading="My tasks"
        :sub="$open.' open '.($open === 1 ? 'task' : 'tasks').'. Write a short update each working day, then submit the work when it is done.'"
        wire:key="tl-mine" />
    @if ($featureTasks->isNotEmpty())
        <section class="card pad">
            <div class="sh"><div><h3>Campaign feature tasks</h3><div class="small muted">{{ $featureTasks->count() }} open {{ $featureTasks->count() === 1 ? 'task' : 'tasks' }} the campaign teams gave you. Tick one when it is done.</div></div></div>
            <div class="ftk-list">@foreach ($featureTasks as $t)
                @php $late = $t->due_date && $t->due_date->isPast() && ! $t->due_date->isToday(); $cp = $t->feature->campaign; @endphp
                <div class="ftk-r" wire:key="mft-{{ $t->id }}">
                    <button type="button" class="ftk-ck" wire:click="doneFeatureTask({{ $t->id }})" aria-label="Mark as done"></button>
                    <div class="ftk-n"><b>{{ $t->name }}</b><span class="xs muted"><a class="link" href="{{ route('campaign', [$cp, 'grid']) }}" wire:navigate>{{ $cp->name }}</a> · {{ $t->feature->name }}</span></div>
                    <span class="chip {{ $late ? 'c-red' : 'c-gray' }}">{{ $t->due_date ? $t->due_date->format('j M Y') : 'No due date' }}</span>
                </div>
            @endforeach</div>
        </section>
    @endif
    {{-- "Tasks you review" taken away (user 2026-11-25): reviews come through the bell / pop-out cards and the project's Tasks tab --}}
</div>
