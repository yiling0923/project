{{-- Row buttons of a campaign feature task in My Tasks: the same icons and order as a project task (View, Start, Update, Submit, Extension, Flag). --}}
@php
    $F = \App\Support\FeatureTaskFlow::class;
    $meX = auth()->user();
@endphp
<x-ib icon="eye" tip="View task" wire:click="openFeatureModal({{ $ft->id }}, 'view')" />
@if ($F::canStart($ft, $meX))<x-ib icon="play" :tip="$ft->st() === \App\Enums\TaskStatus::Rework ? 'Start the rework' : 'Start'" tone="pri" wire:click="startFeatureTask({{ $ft->id }})" />@endif
@if ($F::canUpdate($ft, $meX))<x-ib icon="message-square-plus" tip="Write update" wire:click="openFeatureModal({{ $ft->id }}, 'update')" />@endif
@if ($F::canSubmit($ft, $meX))<x-ib icon="send" tip="Submit the work for review" tone="ok" wire:click="openFeatureModal({{ $ft->id }}, 'submit')" />@endif
@if ($F::canAskExtension($ft, $meX))<x-ib icon="calendar-plus" tip="Request extension" wire:click="openFeatureModal({{ $ft->id }}, 'ext')" />@endif
@if ($F::canFlag($ft, $meX))<x-ib icon="flag" tip="Flag" wire:click="openFeatureModal({{ $ft->id }}, 'flag')" />@endif
@if ($F::canClearFlag($ft, $meX))<x-ib icon="flag-off" tip="Problem solved" tone="ok" wire:click="openFeatureModal({{ $ft->id }}, 'unflag')" />@endif
