@if (config('session_security.enabled') && auth('web')->check() && request()->hasSession())
    @php
        $securityUser = auth('web')->user();
        $securityService = app(\App\Services\SessionSecurity::class);
        $securityStatus = $securityService->status(request(), $securityUser);
    @endphp
    <div id="uzima-session-security" wire:ignore
        data-state="{{ json_encode($securityStatus, JSON_THROW_ON_ERROR) }}"
        data-status-url="{{ route('session-security.status') }}"
        data-activity-url="{{ route('session-security.activity') }}"
        data-logout-url="{{ route('session-security.logout') }}"
        data-login-url="{{ $securityService->loginUrl(request(), $securityUser) }}"
        data-csrf="{{ csrf_token() }}">
        <dialog id="uzima-session-warning" aria-labelledby="uzima-session-title" style="position:fixed;inset:auto 16px 16px auto;margin:0;width:min(420px,calc(100% - 32px));max-height:calc(100% - 32px);overflow:auto;border:1px solid #d1d5db;border-radius:16px;padding:24px;background:#fff;color:#111827;box-shadow:0 16px 48px #0003;z-index:99999">
            <h2 id="uzima-session-title" style="font-size:20px;font-weight:700">Your session is about to expire</h2>
            <p id="uzima-session-message" style="margin-top:12px;font-size:14px;line-height:1.5">Save your work before your session expires.</p>
            <p id="uzima-session-countdown" role="timer" style="margin:16px 0;font-size:32px;font-weight:700;font-variant-numeric:tabular-nums"></p>
            <p id="uzima-session-error" role="status" style="font-size:13px;color:#991b1b"></p>
            <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end">
                <button type="button" id="uzima-session-logout" style="min-height:44px;padding:10px 16px;border:1px solid #9ca3af;border-radius:8px">Log out</button>
                <button type="button" id="uzima-session-continue" style="min-height:44px;padding:10px 16px;background:#0075b3;color:white;border-radius:8px">Stay signed in</button>
            </div>
        </dialog>

    </div>
    <script>
    (() => {
        const root = document.getElementById('uzima-session-security');
        if (!root || root.dataset.initialized) return;
        root.dataset.initialized = '1';
        if (typeof HTMLDialogElement === 'undefined' || typeof root.querySelector('dialog').show !== 'function') return;
        const dialog = root.querySelector('dialog');
        const countdown = root.querySelector('#uzima-session-countdown');
        const message = root.querySelector('#uzima-session-message');
        const error = root.querySelector('#uzima-session-error');
        const stay = root.querySelector('#uzima-session-continue');
        const logout = root.querySelector('#uzima-session-logout');
        const initial = JSON.parse(root.dataset.state);
        const generation = initial.generation;
        const channel = 'uzima-session-security-v1';
        let state = initial;
        let deadline = Date.now() + state.remaining_seconds * 1000;
        let lastTouch = 0;
        let busy = false;
        let stopped = false;
        let lastCheck = 0;

        function stopAndRedirect(broadcast = true) {
            if (stopped) return;
            stopped = true;
            if (broadcast) {
                try { localStorage.setItem(channel, JSON.stringify({generation, expired: true, at: Date.now()})); } catch (_) {}
            }
            window.location.replace(root.dataset.loginUrl);
        }

        function apply(next) {
            if (next.generation !== generation) {
                // This page belongs to a previous login; never renew or log out the new session.
                stopped = true;
                window.location.reload();
                return;
            }
            state = next;
            deadline = Date.now() + next.remaining_seconds * 1000;
            if (next.remaining_seconds <= 0) stopAndRedirect();
            else if (next.remaining_seconds > next.warning_seconds && dialog.open) dialog.close();
        }

        async function call(kind) {
            if (busy || stopped) return;
            busy = true;
            lastCheck = Date.now();
            stay.disabled = true;
            logout.disabled = true;
            try {
                const res = await fetch(root.dataset[kind + 'Url'], {
                    method: kind === 'status' ? 'GET' : 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'error',
                    headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Session-Generation': generation},
                    keepalive: kind === 'activity',
                });
                if (res.status === 409) {
                    stopped = true;
                    window.location.reload();
                    return;
                }
                if (res.status === 401) { stopAndRedirect(); return; }
                if (res.status === 419) {
                    const check = await fetch(root.dataset.statusUrl, {credentials:'same-origin', cache:'no-store', headers:{'Accept':'application/json'}});
                    if (check.status === 401) stopAndRedirect();
                    else { stopped = true; window.location.reload(); }
                    return;
                }
                if (!res.ok) throw new Error('Session check failed');
                if (kind === 'logout') { stopAndRedirect(); return; }
                apply(await res.json());
                error.textContent = '';
            } catch (_) {
                error.textContent = 'Unable to verify the session. Reconnect to continue or save your work if possible.';
            } finally {
                busy = false;
                stay.disabled = state.absolute_limit || deadline <= Date.now();
                logout.disabled = false;
            }
        }

        function tick() {
            if (stopped || !root.isConnected) return;
            const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            if (remaining <= state.warning_seconds) {
                countdown.textContent = String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
                message.textContent = state.absolute_limit
                    ? 'Maximum session duration reached soon. Save your work and sign in again.'
                    : 'You are about to be signed out due to inactivity. Save your work or stay signed in.';
                stay.hidden = state.absolute_limit;
                stay.disabled = busy || remaining === 0;
                if (!dialog.open) dialog.show();
                // Ask the server before acting on a possibly stale timer from another tab.
                if (remaining === 0 && Date.now() - lastCheck >= 3000) call('status');
            }
            if (Date.now() - lastCheck >= 30000) call('status');
        }

        function activity(event) {
            if (!event.isTrusted || document.hidden || dialog.open || stopped || busy) return;
            if (Date.now() - lastTouch < 30000) return;
            lastTouch = Date.now();
            call('activity');
        }

        ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach(name => {
            document.addEventListener(name, activity, {passive:true, capture:true});
        });
        dialog.addEventListener('cancel', event => event.preventDefault());
        stay.addEventListener('click', () => call('activity'));
        logout.addEventListener('click', () => call('logout'));
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) call('status');
        });
        window.addEventListener('storage', event => {
            if (event.key !== channel || !event.newValue) return;
            try {
                const notice = JSON.parse(event.newValue);
                if (notice.generation === generation && notice.expired) stopAndRedirect(false);
            } catch (_) {}
        });
        const timer = setInterval(() => {
            if (stopped || !root.isConnected) { clearInterval(timer); return; }
            tick();
        }, 1000);
        tick();
    })();
    </script>
@endif
