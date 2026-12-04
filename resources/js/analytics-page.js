const event = document.querySelector('meta[name="gc-analytics-event"]')?.content;

if (event && window.top === window.self) {
    const submit = () => fetch('/analytics/page-view', {
        method: 'POST',
        credentials: 'same-origin',
        referrerPolicy: 'no-referrer',
        keepalive: true,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ event }),
    });

    const send = async () => {
        if (document.visibilityState !== 'visible' || document.prerendering) return;
        document.removeEventListener('visibilitychange', send);
        document.removeEventListener('prerenderingchange', send);

        try {
            if ((await submit()).status !== 503) return;
        } catch {
            // Retry with the same single-use grant if the delivery outcome is unknown.
        }
        window.setTimeout(() => submit().catch(() => {}), 700);
    };

    if (document.visibilityState === 'visible' && !document.prerendering) {
        void send();
    } else {
        document.addEventListener('visibilitychange', send);
        document.addEventListener('prerenderingchange', send);
    }
}

const preferences = document.getElementById('analytics-preferences');
const form = preferences?.querySelector('form');

if (form && 'BroadcastChannel' in window) {
    syncPreferences();
}

function syncPreferences() {
    let channel;
    try {
        channel = new BroadcastChannel('gc-analytics-preferences');
    } catch {
        return; // Keep the native form when cross-tab messaging is unavailable.
    }

    const allow = form.querySelector('[value="allow"]');
    const decline = form.querySelector('[value="decline"]');
    const status = preferences.querySelector('[role="status"]');
    channel.addEventListener('message', ({ data: accepted }) => {
        if (typeof accepted !== 'boolean') return;

        if (allow) {
            if (accepted && document.activeElement === allow) decline.focus();
            allow.hidden = allow.disabled = accepted;
        }
        decline.textContent = accepted ? 'Withdraw analytics consent' : 'Decline analytics';
        status.textContent = 'Analytics preference updated in another tab.';
    });

    let submitting = false;
    form.addEventListener('submit', async (event) => {
        if (!event.submitter) return;
        event.preventDefault();
        if (submitting) return;

        submitting = true;
        const submitter = event.submitter;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
                body: new FormData(form, submitter),
            });
            if (response.status === 204) {
                channel.postMessage(submitter.value === 'allow');
                history.replaceState(history.state, '', '#analytics-preferences');
                window.location.reload();
                return;
            }
        } catch {
            // A native submission remains available if the enhancement fails.
        }

        if (submitter.disabled) {
            submitting = false;
            return;
        }
        // Invoke the native form with its current choice and CSRF token.
        const choice = document.createElement('input');
        Object.assign(choice, { type: 'hidden', name: 'choice', value: submitter.value });
        form.append(choice);
        form.submit();
    });
}
