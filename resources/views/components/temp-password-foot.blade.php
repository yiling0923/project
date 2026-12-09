{{--
    Footer of a popup that shows temporary passwords once (Add employee, CSV import, Clients PICs), user 2026-11-24:
    Copy + Done; Done before Copy asks first ("you haven't copied…"); a line says how to get a new one if it is lost.
    copy  = id of the element holding the text to copy · close = Livewire method that closes the popup
    many  = more than one password · reset = where "Reset password" is ("Employees" or "Clients")
--}}
@props(['copy', 'close', 'many' => false, 'reset' => 'Employees'])
@php $what = $many ? 'passwords' : 'password'; @endphp
<div x-data="{ copied: false, ask: false }">
    <div class="xs muted" style="margin:2px 0 10px">Lost it? Use <b>Reset password</b> on {{ $reset }} to make a new one. The old one stops working.</div>
    <div class="note warn" x-show="ask" style="display:none;margin-bottom:10px" role="alert"><x-ic name="triangle-alert" />
        <span>You haven't copied the {{ $what }} yet. Once you close this, {{ $many ? 'they' : 'it' }} can't be shown again.</span></div>
    <div class="modal-f">
        <button type="button" class="btn sec" x-on:click="navigator.clipboard.writeText(document.getElementById(@js($copy)).value).then(() => { copied = true; ask = false; toast(@js(ucfirst($what).' copied'), 'check') })">
            <x-ic name="copy" />{{ $many ? 'Copy all' : 'Copy password' }}</button>
        <button type="button" class="btn sec" x-show="ask" style="display:none" x-on:click="$wire.call(@js($close))"><x-ic name="x" />Close anyway</button>
        <button type="button" class="btn" x-show="! ask" x-on:click="copied ? $wire.call(@js($close)) : ask = true"><x-ic name="check" />Done</button>
    </div>
</div>
