{{--
    Show / hide button for a password field (user 2026-12-01: every password field must have it).
    Put the input and this button inside <div class="pw-wrap">. Works without Alpine (sign-in pages) and keeps the
    shown state when Livewire redraws the form (resources/js/pms.js: togglePw + the "morphed" hook).
    Usage: <div class="pw-wrap"><input class="input" id="x" type="password" …><x-pw-eye for="x" /></div>
--}}
@props(['for'])
<button type="button" {{ $attributes->merge(['class' => 'icon-btn pw-eye']) }} wire:ignore data-tip="Show password" aria-label="Show password" aria-pressed="false" aria-controls="{{ $for }}" onclick="togglePw('{{ $for }}')"><x-ic name="eye" /><x-ic name="eye-off" /></button>
