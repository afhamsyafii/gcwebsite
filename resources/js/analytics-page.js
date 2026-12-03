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
