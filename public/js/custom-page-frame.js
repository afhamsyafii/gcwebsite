(() => {
    const frame = document.querySelector('[data-custom-page-frame]');
    const header = document.getElementById('header01');
    const layout = frame?.closest('main');
    if (!frame || !header || !layout || !window.ResizeObserver) return;

    new ResizeObserver(() => {
        layout.style.setProperty('--custom-page-header-height', `${header.offsetHeight}px`);
    }).observe(header);

    // Make the fallback usable even if the document does not run the bridge.
    if (!window.crypto?.getRandomValues) return;
    const maxHeight = 64000;
    const resizeDelay = 80;
    let id;
    let pending;
    let viewportOnly;
    let timer;
    let stableTimer;
    let consecutive;
    let writes;

    function reset() {
        clearTimeout(timer);
        clearTimeout(stableTimer);
        pending = undefined;
        timer = undefined;
        consecutive = 0;
        writes = 0;
        frame.removeAttribute('data-viewport-fallback');
        frame.style.removeProperty('height');
        id = Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
        frame.contentWindow?.postMessage({ type: 'gc-document-init', id }, '*');
    }

    function useFallback() {
        frame.setAttribute('data-viewport-fallback', '');
        frame.style.removeProperty('height');
    }

    function applyHeight() {
        timer = undefined;
        const current = frame.clientHeight;
        if (Math.abs(pending - current) <= 1) return;

        // A document sized by its iframe viewport can keep changing in response
        // to our own writes. Restore its scrollable viewport once that is detected.
        consecutive = viewportOnly ? consecutive + 1 : 0;
        if (consecutive > 3 || ++writes > 12) {
            useFallback();
            return;
        }
        frame.style.height = `${pending}px`;
        clearTimeout(stableTimer);
        stableTimer = setTimeout(() => {
            consecutive = 0;
            writes = 0;
        }, 400);
    }

    addEventListener('message', (event) => {
        if (event.source !== frame.contentWindow || event.origin !== 'null' || frame.hasAttribute('data-viewport-fallback')) return;
        const message = event.data;
        if (!message || typeof message !== 'object' || Array.isArray(message)
            || Object.keys(message).length !== 4 || message.type !== 'gc-document-height' || message.id !== id
            || typeof message.viewportOnly !== 'boolean'
            || !Number.isSafeInteger(message.height) || message.height < 1 || message.height > maxHeight) return;

        pending = message.height;
        viewportOnly = message.viewportOnly;
        clearTimeout(timer);
        timer = setTimeout(applyHeight, resizeDelay);
    });

    frame.addEventListener('load', reset);
    let viewportWidth = window.innerWidth;
    let viewportHeight = window.innerHeight;
    addEventListener('resize', () => {
        if (viewportWidth === window.innerWidth && viewportHeight === window.innerHeight) return;
        viewportWidth = window.innerWidth;
        viewportHeight = window.innerHeight;
        if (frame.hasAttribute('data-viewport-fallback')) reset();
    });
    reset();
})();
