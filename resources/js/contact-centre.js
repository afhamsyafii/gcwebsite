const form = document.querySelector('[data-contact-form]');

if (form) {
    const button = form.querySelector('button[type="submit"]');
    const label = button.querySelector('span');
    const status = document.querySelector('[data-contact-status]');

    form.addEventListener('submit', (event) => {
        if (button.disabled) {
            event.preventDefault();
            return;
        }
        button.disabled = true;
        label.textContent = 'Sending…';
        status.textContent = 'Sending your enquiry.';
        form.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', (event) => {
        button.disabled = false;
        label.textContent = 'Send message';
        status.textContent = '';
        form.removeAttribute('aria-busy');
        if (!event.persisted) document.querySelector('[data-contact-errors]')?.focus();
    });
}

const map = document.querySelector('[data-office-map]');

if (map) {
    const surface = map.querySelector('.contact-map__surface');
    const placeholder = map.querySelector('.contact-map__placeholder');
    const button = map.querySelector('.contact-map__load');
    const status = map.querySelector('.contact-map__status');
    const fallback = document.querySelector('.contact-location__details a');
    const unavailable = fallback
        ? 'If the map is blank or blocked, use Get directions.'
        : 'If the map is blank or blocked, try again later.';

    button.hidden = false;
    button.addEventListener('click', () => {
        if (surface.querySelector('iframe')) return;

        const frame = document.createElement('iframe');
        frame.title = 'Gold-Cheers office map';
        frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups');
        frame.referrerPolicy = 'no-referrer';
        frame.allowFullscreen = true;
        status.textContent = 'Opening Google Maps. ' + unavailable;

        const timeout = window.setTimeout(() => {
            status.textContent = 'The map is taking longer than expected. ' + (fallback ? 'You can use Get directions.' : 'Try again later.');
        }, 8000);
        frame.addEventListener('load', () => {
            window.clearTimeout(timeout);
            // Cross-origin iframe load also fires for some failed navigations.
            status.textContent = unavailable;
        }, { once: true });

        frame.src = map.dataset.officeMap;
        surface.append(frame);
        placeholder.hidden = true;
        surface.focus({ preventScroll: true });
    });
}
