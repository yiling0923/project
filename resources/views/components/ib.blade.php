{{-- Icon-only button with an instant tooltip (mock ib()). Extra attributes such as wire:click pass through. --}}
@props(['icon', 'tip', 'tone' => ''])
<button type="button" {{ $attributes->merge(['class' => trim('icon-btn '.$tone)]) }} data-tip="{{ $tip }}" aria-label="{{ $tip }}"><x-ic :name="$icon" /></button>
