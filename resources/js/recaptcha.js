let provider;

function loadProvider() {
    provider ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?render=explicit';
        script.async = true;
        script.referrerPolicy = 'no-referrer';

        const rejectLoad = () => {
            window.clearTimeout(timer);
            reject(new Error('Security verification unavailable'));
        };
        const timer = window.setTimeout(rejectLoad, 10000);
        script.addEventListener('error', rejectLoad, { once: true });
        script.addEventListener('load', () => {
            if (!window.grecaptcha?.ready) {
                rejectLoad();
                return;
            }
            window.grecaptcha.ready(() => {
                window.clearTimeout(timer);
                resolve(window.grecaptcha);
            });
        }, { once: true });
        document.head.append(script);
    });
    return provider;
}

function unavailable(widget, status) {
    status.textContent = 'Security verification could not load. Reload to try again.';
    if (!widget.dataset.captchaHelp) return;

    const link = document.createElement('a');
    link.href = widget.dataset.captchaHelp;
    link.textContent = 'contact Gold-Cheers';
    status.append(' For assistance, ', link, '.');
}

function setup(widget) {
    const slot = widget.querySelector('[data-captcha-slot]');
    const status = widget.querySelector('[data-captcha-status]');
    const compact = widget.clientWidth < 310;
    widget.dataset.captchaSize = compact ? 'compact' : 'normal';
    status.textContent = 'Loading security verification…';

    loadProvider().then((api) => {
        const id = api.render(slot, {
            sitekey: widget.dataset.captchaSitekey,
            size: compact ? 'compact' : 'normal',
            callback: () => { status.textContent = 'Security verification completed.'; },
            'expired-callback': () => {
                status.textContent = 'Security verification expired. Complete a new challenge.';
                api.reset(id);
            },
            'error-callback': () => unavailable(widget, status),
        });
        status.textContent = '';
        widget.closest('form')?.addEventListener('captcha:reset', () => {
            api.reset(id);
            status.textContent = 'Complete a new security check before retrying.';
        });
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) api.reset(id);
        });
    }).catch(() => unavailable(widget, status));
}

for (const widget of document.querySelectorAll('[data-captcha-sitekey]')) {
    const disclosure = widget.hasAttribute('data-captcha-deferred') ? widget.closest('details') : null;
    if (disclosure && !disclosure.open) {
        const activate = () => {
            if (disclosure.open) {
                disclosure.removeEventListener('toggle', activate);
                setup(widget);
            }
        };
        disclosure.addEventListener('toggle', activate);
    } else {
        setup(widget);
    }
}
