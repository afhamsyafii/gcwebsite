// This bridge runs inside the uploaded document's opaque sandbox.
(() => {
    if (parent === window || !window.ResizeObserver) return;

    let id;
    let scheduled = false;
    let lastHeight;
    let viewportHeight;
    let viewportWidth;
    let contentChanged = true;
    const origin = location.origin;

    function measure() {
        scheduled = false;
        if (!id || !document.body) return;

        const body = document.body;
        const range = document.createRange();
        range.selectNodeContents(body);
        const content = range.getBoundingClientRect();
        const margin = parseFloat(getComputedStyle(body).marginBottom) || 0;
        const root = document.scrollingElement ?? document.documentElement;
        // scrollHeight is usually at least the viewport height, even for a short page.
        const overflow = root.scrollHeight > innerHeight ? root.scrollHeight : 0;
        const height = Math.ceil(Math.max(
            1, overflow, body.getBoundingClientRect().bottom + scrollY + margin,
            content.height ? content.bottom + scrollY : 0,
        ));

        if (height !== lastHeight) {
            const viewportOnly = viewportHeight !== innerHeight && viewportWidth === innerWidth && !contentChanged;
            lastHeight = height;
            contentChanged = false;
            parent.postMessage({ type: 'gc-document-height', id, height, viewportOnly }, origin);
        }
        viewportHeight = innerHeight;
        viewportWidth = innerWidth;
    }

    function schedule() {
        if (scheduled || !id) return;
        scheduled = true;
        requestAnimationFrame(measure);
    }

    function changed() {
        contentChanged = true;
        schedule();
    }

    addEventListener('message', (event) => {
        if (event.source !== parent || event.origin !== origin) return;
        const message = event.data;
        if (message?.type !== 'gc-document-init' || !/^[a-f0-9]{32}$/.test(message.id)) return;
        id = message.id;
        lastHeight = undefined;
        changed();
    });

    function observe() {
        const observer = new ResizeObserver(schedule);
        observer.observe(document.body);
        observer.observe(document.documentElement);
        new MutationObserver(changed).observe(document.body, {
            attributes: true, characterData: true, childList: true, subtree: true,
        });
        document.fonts?.ready.then(changed);
        document.fonts?.addEventListener('loadingdone', changed);
        schedule();
    }

    addEventListener('DOMContentLoaded', observe, { once: true });
    addEventListener('resize', schedule);
    addEventListener('load', changed, true);
    addEventListener('transitionend', schedule, true);
})();
