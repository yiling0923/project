{{-- Sign-in without reloading (staff and client pages). $need = the message when a field is empty. --}}
    <script>
        /*
         * Sign in WITHOUT reloading the page: the form is sent in the background (fetch, AJAX) to Fortify's /login,
         * so all the sign-in rules stay in one place (2FA, 3 wrong passwords, 5 tries a minute, Remember me).
         * While waiting, the button is disabled with a spinner ("Signing in…"), so it cannot be clicked twice.
         * Without JavaScript the form still posts the normal way.
         *
         * Lockdown (user 2026-11-26): F5 / Ctrl+R / Cmd+R do nothing, there is no right-click menu, leaving or reloading the page
         * while something is typed or while signing in asks first (beforeunload), and every field and button is switched off
         * while the sign-in is being sent (the same job wire:loading.attr="disabled" does on a Livewire page; this page is a
         * plain form sent with fetch, so it is done here).
         */
        (() => {
            const form = document.getElementById('login-form'), err = document.getElementById('l-err');
            const user = document.getElementById('l-user'), pw = document.getElementById('l-pw');
            const btn = form.querySelector('button[type=submit]');
            const show = (msg, field) => { err.textContent = msg; err.hidden = false; field.focus(); };
            const lockAll = on => form.querySelectorAll('input, button').forEach(el => { el.disabled = on; });
            let dirty = false, sending = false;
            const leaveFree = () => { dirty = false; sending = false; };   // we leave on purpose: no question

            addEventListener('keydown', e => {   // no refresh with the keyboard
                if (e.key === 'F5' || ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'r')) e.preventDefault();
            }, true);
            addEventListener('contextmenu', e => e.preventDefault());   // no right-click menu anywhere on the page
            addEventListener('beforeunload', e => { if (dirty || sending) { e.preventDefault(); e.returnValue = ''; } });
            form.addEventListener('input', () => { dirty = [user, pw].some(f => f.value !== ''); });
            document.querySelectorAll('a[href]').forEach(a => a.addEventListener('click', () => { dirty = false; }));   // the "Client / Staff sign-in" link

            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (btn.disabled) return;   // already sending
                const u = user.value.trim();
                if (!u || !pw.value) return show(@json($need), u ? pw : user);   // mock text

                err.hidden = true;
                const body = new FormData(form);   // read the fields first: a disabled field is not sent
                sending = true;
                busy(form);
                lockAll(true);
                let res;
                try {
                    res = await fetch(form.action, {
                        method: 'POST', body, credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                } catch {
                    sending = false;
                    unbusy(form);
                    lockAll(false);
                    return show('Could not reach the server. Check your connection and try again.', pw);
                }

                if (res.ok) {   // signed in: go on (keep the spinner while the next page loads)
                    const data = await res.json().catch(() => ({}));
                    leaveFree();
                    location.assign(data.two_factor ? @json(route('two-factor.login')) : (data.redirect || @json(route('dashboard'))));
                    return;
                }

                if (res.status === 419) { leaveFree(); return location.reload(); }   // page open too long: security token expired
                // read the answer first, so the button comes back together with the message (no gap to click in)
                const data = await res.json().catch(() => ({}));
                sending = false;
                unbusy(form);
                lockAll(false);
                pw.value = '';
                dirty = user.value !== '';
                if (res.status === 429) {
                    const s = parseInt(res.headers.get('Retry-After') || '60', 10);
                    return show(`Too many sign-in attempts. Try again in ${s} seconds.`, pw);
                }
                const first = Object.values(data.errors || {})[0];
                show((first && first[0]) || data.message || 'Something went wrong. Try again.', u ? pw : user);
            });
        })();
    </script>
