{{-- Set a new password from the emailed link. Accounts with 2FA also need a code. Mock login style. --}}
<x-pms.auth title="Set a new password">
    <form class="loginbox" method="POST" action="{{ route('password.update') }}" novalidate data-busy-text="Saving…" onsubmit="busy(this)">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-pms.brand />
        <div><h2 style="font-size:26px">Set a new password</h2><div class="muted small">For <b>{{ $username }}</b>. After saving, sign in with the new password. Every device signed in to this account is signed out.</div></div>
        <input type="hidden" name="username" value="{{ $username }}">

        <div><label for="r-pw1">New password</label><div class="pw-wrap"><input class="input" id="r-pw1" name="password" type="password" autocomplete="new-password" required autofocus><x-pw-eye for="r-pw1" /></div></div>
        <div><label for="r-pw2">Confirm password</label><div class="pw-wrap"><input class="input" id="r-pw2" name="password_confirmation" type="password" autocomplete="new-password" required><x-pw-eye for="r-pw2" /></div></div>
        <p class="xs muted">{{ \App\Models\SystemSetting::passwordRule() }}</p>

        @if ($needsCode)
            <div><label for="r-code">Code from your authenticator app</label><input class="input mono" id="r-code" name="code" autocomplete="one-time-code" placeholder="123456 or a recovery code"><div class="xs muted" style="margin-top:4px">Your account has two-factor authentication, so we need a code too.</div></div>
        @endif

        @if ($errors->any())
            <div class="err" role="alert">{{ $errors->first() }}</div>
        @endif
        <button class="btn block" type="submit"><x-ic name="check" /><span>Save password</span></button>
        <a class="btn sec" href="{{ route('password.request') }}"><x-ic name="arrow-left" />Ask for a new link</a>
    </form>
</x-pms.auth>
