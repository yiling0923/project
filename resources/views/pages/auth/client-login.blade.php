{{--
    Client sign-in (mock clientLoginForm), user 2026-11-25: username + the 6-digit PIN the account manager sent.
    After the first sign-in they choose their own password (the same "Choose your password" page); from then on this
    field takes that password. Staff have their own page: /login.
--}}
<x-pms.auth title="Client sign-in">
    <form class="loginbox" method="POST" action="{{ route('login.store') }}" id="login-form" novalidate data-busy-text="Signing in…" oncontextmenu="return false">
        @csrf
        <input type="hidden" name="portal" value="client">
        <x-pms.brand />
        <div><h2 style="font-size:26px">Client sign-in</h2><div class="muted small">Use the username your account manager gave you and your 6-digit PIN.</div></div>

        @if (session('status'))
            <div class="note" role="status"><x-ic name="circle-check" /><span>{{ session('status') }}</span></div>
        @endif

        <div>
            <label for="l-user">Username</label>
            <input class="input" id="l-user" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false"
                placeholder="Enter your username" maxlength="60" required @if (! old('username')) autofocus @endif @error('username') aria-invalid="true" @enderror>
        </div>
        <div>
            <label for="l-pw">PIN or password</label>
            <div class="pw-wrap"><input class="input" id="l-pw" name="password" type="password" autocomplete="current-password" placeholder="PIN or password" required @if (old('username')) autofocus @endif
                oncopy="return false" oncut="return false" ondragstart="return false"><x-pw-eye for="l-pw" /></div>
            <div class="xs muted" style="margin-top:4px">First time? Enter your PIN; you then choose your own password.</div>
        </div>

        <div class="err" id="l-err" role="alert" @unless ($errors->any()) hidden @endunless>{{ $errors->first() }}</div>

        <button class="btn block" type="submit" id="l-go"><x-ic name="log-in" /><span>Sign in</span></button>
        <a class="btn sec block" href="{{ route('login') }}"><x-ic name="arrow-left" /><span>Staff sign-in</span></a>
        <div class="note"><x-ic name="info" /><span>Lost your PIN, or it has expired? Ask your account manager for a new one. Every sign-in is recorded.</span></div>
    </form>
    @include('pages::auth.signin-script', ['need' => 'Enter your username and your PIN or password.'])
</x-pms.auth>
