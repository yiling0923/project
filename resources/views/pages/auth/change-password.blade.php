{{-- Mock pwChangeForm / pinChangeForm: the password was set by someone else, so choose your own. --}}
@php $u = auth()->user(); @endphp
<x-pms.auth title="Choose your password">
    <form class="loginbox" method="POST" action="{{ route('password.change.store') }}" novalidate data-busy-text="Saving…" onsubmit="busy(this)">
        @csrf
        <x-pms.brand />
        <div><h2 style="font-size:26px">Choose your password</h2><div class="muted small">Welcome, <b>{{ $u->name }}</b>. Your password was set by someone else, so please choose your own before you continue.</div></div>
        <div><label for="pw-1">New password</label><div class="pw-wrap"><input class="input" id="pw-1" name="password" type="password" autocomplete="new-password" required autofocus><x-pw-eye for="pw-1" /></div></div>
        <div><label for="pw-2">Confirm password</label><div class="pw-wrap"><input class="input" id="pw-2" name="password_confirmation" type="password" autocomplete="new-password" required><x-pw-eye for="pw-2" /></div></div>
        <p class="xs muted">{{ \App\Models\SystemSetting::passwordRule() }}</p>
        @if ($errors->any())
            <div class="err" role="alert">{{ $errors->first() }}</div>
        @endif
        <button class="btn block" type="submit"><x-ic name="check" /><span>Save password and continue</span></button>
        <button class="btn sec" type="button" onclick="askLogout()"><x-ic name="arrow-left" />Back</button>
    </form>
    <form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
</x-pms.auth>
