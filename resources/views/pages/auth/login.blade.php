{{--
    Staff sign-in (mock staffForm). Username + password. Clients have their own page: /client/login (username + PIN).
    No demo accounts are shown.
--}}
<x-pms.auth title="Sign in">
    <form class="loginbox" method="POST" action="{{ route('login.store') }}" id="login-form" novalidate data-busy-text="Signing in…" oncontextmenu="return false">
        @csrf
        <x-pms.brand />
        <div><h2 style="font-size:26px">Welcome back</h2><div class="muted small">Sign in with your username and password.</div></div>

        @if (session('status'))
            <div class="note" role="status"><x-ic name="circle-check" /><span>{{ session('status') }}</span></div>
        @endif

        <div>
            <label for="l-user">Username</label>
            <input class="input" id="l-user" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false"
                placeholder="Enter your username" maxlength="60" required @if (! old('username')) autofocus @endif @error('username') aria-invalid="true" @enderror>
        </div>
        <div>
            <label for="l-pw">Password</label>
            {{-- sign-in lockdown (user 2026-11-26): no copy, cut, paste or drag in the password field; the show-password eye stays (user 2026-11-26) --}}
            <div class="pw-wrap"><input class="input" id="l-pw" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required @if (old('username')) autofocus @endif
                oncopy="return false" oncut="return false" ondragstart="return false"><x-pw-eye for="l-pw" /></div>
        </div>

        <div class="err" id="l-err" role="alert" @unless ($errors->any()) hidden @endunless>{{ $errors->first() }}</div>

        <div class="login-row"><label class="chk"><input type="checkbox" id="l-rem" name="remember" value="1" @checked(old('remember'))> Remember me</label><a class="link" href="{{ route('password.request') }}">Forgot password?</a></div>
        <button class="btn block" type="submit" id="l-go"><x-ic name="log-in" /><span>Sign in</span></button>
        <a class="btn sec block" href="{{ route('client.login') }}"><x-ic name="building" /><span>Client? Sign in with username and PIN</span></a>
        <div class="note"><x-ic name="info" /><span>Staff sign in here. Every sign-in is recorded in the audit log.@if ($help = \App\Models\SystemSetting::helpContact()) Need help? {{ $help }}@endif</span></div>
    </form>
    @include('pages::auth.signin-script', ['need' => 'Enter your username and your password.'])
</x-pms.auth>
