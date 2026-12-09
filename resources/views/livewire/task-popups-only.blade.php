{{-- The task popups without the table (TaskList popupsOnly), e.g. on a project's Milestones tab. --}}
<div>
    @php $rules = $this->rules; @endphp
    @include('livewire.partials.task-modals')
</div>
