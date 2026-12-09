{{-- Forgot password: by the email address on the account (sign-in stays username only). Mock login style. --}}
<x-pms.auth title="Forgot password">
    <form class="loginbox" method="POST" action="{{ route('password.email') }}" novalidate data-busy-text="Sending…" onsubmit="busy(this)">
        @csrf
        <x-pms.brand />
        <div><h2 style="font-size:26px">Forgot your password?</h2><div class="muted small">Type the email address on your account. We email you a link to set a new password.</div></div>

        @if (session('status'))
            <div class="note" role="status"><x-ic name="mail-check" /><span>{{ session('status') }}</span></div>
        @endif

        <div><label for="f-email">Email</label><input class="input" id="f-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" placeholder="Enter your email address" maxlength="255" required autofocus></div>
        @if ($errors->any())
            <div class="err" role="alert">{{ $errors->first() }}</div>
        @endif
        <button class="btn block" type="submit"><x-ic name="send" /><span>Send reset link</span></button>
        <a class="btn sec" href="{{ route('login') }}"><x-ic name="arrow-left" />Back to sign in</a>
    </form>
</x-pms.auth>
