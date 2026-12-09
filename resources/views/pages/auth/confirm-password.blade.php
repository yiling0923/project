{{-- Asked before opening Security settings (2FA). Mock login style. --}}
<x-pms.auth title="Confirm password">
    <form class="loginbox" method="POST" action="{{ route('password.confirm.store') }}" data-busy-text="Checking…" onsubmit="busy(this)">
        @csrf
        <x-pms.brand />
        <div><h2 style="font-size:26px">Confirm your password</h2><div class="muted small">This is a secure area. Please enter your password again before you continue.</div></div>
        <div><label for="c-pw">Password</label><div class="pw-wrap"><input class="input" id="c-pw" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required autofocus><x-pw-eye for="c-pw" /></div></div>
        @if ($errors->any())
            <div class="err" role="alert">{{ $errors->first() }}</div>
        @endif
        <button class="btn block" type="submit"><x-ic name="lock-keyhole" />Confirm</button>
        <a class="link small" href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}" style="text-align:center">Cancel</a>
    </form>
</x-pms.auth>
