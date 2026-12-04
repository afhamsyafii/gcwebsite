for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    const icon = toggle.querySelector('i');

    toggle.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        icon.classList.toggle('bi-eye', !visible);
        icon.classList.toggle('bi-eye-slash', visible);
    });
    toggle.hidden = false;
}

const invitation = document.querySelector('[data-invitation-form]');

if (invitation) {
    const token = invitation.elements.namedItem('invitation_token');
    const feedback = invitation.querySelector('[data-invitation-feedback]');
    const submit = invitation.querySelector('[data-invitation-submit]');
    const label = invitation.querySelector('[data-invitation-label]');
    const progress = invitation.querySelector('[data-invitation-busy]');
    const unavailable = 'Unable to accept this invitation. Reopen your email or ask your administrator.';

    const readToken = () => {
        const incoming = new URLSearchParams(location.hash.slice(1)).get('token');
        if (incoming) {
            token.value = incoming;
            feedback.textContent = '';
        }
        if (location.hash) history.replaceState(null, '', location.pathname);
    };

    readToken();
    window.addEventListener('hashchange', readToken);

    invitation.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled) return;

        submit.disabled = true;
        label.hidden = true;
        progress.hidden = false;
        feedback.textContent = '';

        try {
            const response = await fetch(invitation.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(invitation),
                redirect: 'error',
            });
            const data = await response.json();

            if (response.ok && typeof data.redirect === 'string') {
                const destination = new URL(data.redirect, location.origin);
                if (destination.origin === location.origin) {
                    location.assign(destination);
                    return;
                }
            }

            const messages = Object.values(data.errors ?? {}).flat().filter(message => typeof message === 'string');
            feedback.textContent = messages.length ? messages.join(' ') : unavailable;
        } catch {
            feedback.textContent = 'Unable to connect. Please try again.';
        } finally {
            submit.disabled = false;
            label.hidden = false;
            progress.hidden = true;
            invitation.dispatchEvent(new Event('captcha:reset'));
        }
    });

    submit.disabled = false;
}
