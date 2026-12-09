{{--
    Shows "This doesn't look like an email" as soon as you leave an email box (user 2026-11-24), before Save.
    Put it right after the <input> inside the same field <div>; the server checks again (People::isEmail).
--}}
@props(['for'])
<div class="ferr" x-data="{ bad: false }" x-show="bad" style="display:none"
    x-init="const el = document.getElementById(@js($for)); const re = new RegExp(@js(\App\Support\People::EMAIL_JS));
            el?.addEventListener('blur', () => { const v = el.value.trim(); bad = v !== '' && ! re.test(v) });
            el?.addEventListener('input', () => { bad = false })">This doesn't look like an email. Use a format like name@company.com.</div>
