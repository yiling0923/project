{{-- 2FA challenge after the password (Fortify). Mock login style. --}}
<x-pms.auth title="Two-factor authentication">
    <form class="loginbox" method="POST" action="{{ route('two-factor.login.store') }}" id="tf-form" data-busy-text="Checking…" onsubmit="busy(this)">
        @csrf
        <x-pms.brand />

        <div id="tf-code-head" @if ($errors->has('recovery_code')) hidden @endif>
            <h2 style="font-size:26px">Authentication code</h2>
            <div class="muted small">Open your authenticator app and enter the 6-digit code for {{ config('pms.company.name') }}.</div>
        </div>
        <div id="tf-rec-head" @unless ($errors->has('recovery_code')) hidden @endunless>
            <h2 style="font-size:26px">Recovery code</h2>
            <div class="muted small">Lost your phone? Enter one of your emergency recovery codes. Each code works once.</div>
        </div>

        <div id="tf-code" @if ($errors->has('recovery_code')) hidden @endif>
            <label for="tf-code-in">6-digit code</label>
            <input class="input mono" id="tf-code-in" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="xxxxxx" style="font-size:20px;letter-spacing:.3em;text-align:center" @unless ($errors->has('recovery_code')) autofocus @endunless>
        </div>
        <div id="tf-rec" @unless ($errors->has('recovery_code')) hidden @endunless>
            <label for="tf-rec-in">Recovery code</label>
            <input class="input mono" id="tf-rec-in" name="recovery_code" autocomplete="one-time-code" placeholder="xxxxxxxxxx-xxxxxxxxxx" @if ($errors->has('recovery_code')) autofocus @endif>
        </div>

        @if ($errors->any())
            <div class="err" role="alert">{{ $errors->first() }}</div>
        @endif

        <button class="btn block" type="submit"><x-ic name="shield-check" />Continue</button>
        <button class="btn sec" type="button" id="tf-switch" onclick="tfSwitch()">
            <x-ic name="key-round" /><span id="tf-switch-l">{{ $errors->has('recovery_code') ? 'Use an authentication code' : 'Use a recovery code' }}</span>
        </button>
        <a class="link small" href="{{ route('login') }}" style="text-align:center">Back to sign in</a>
    </form>
    <script>
        function tfSwitch() {
            const rec = document.getElementById('tf-rec').hidden;   // true = recovery box is hidden now → show it
            ['tf-code', 'tf-code-head'].forEach(id => document.getElementById(id).hidden = rec);
            ['tf-rec', 'tf-rec-head'].forEach(id => document.getElementById(id).hidden = !rec);
            document.getElementById('tf-code-in').value = ''; document.getElementById('tf-rec-in').value = '';
            document.getElementById('tf-switch-l').textContent = rec ? 'Use an authentication code' : 'Use a recovery code';
            document.getElementById(rec ? 'tf-rec-in' : 'tf-code-in').focus();
        }
    </script>
</x-pms.auth>
