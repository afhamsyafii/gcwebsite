// This bridge runs inside the uploaded document's opaque sandbox.
(() => {
    if (parent === window || !window.ResizeObserver) return;

    let id;
    let scheduled = false;
    let lastHeight;
    let lastOverflow = 0;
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
        // scrollHeight has a viewport floor. Keep an observed overflow height
        // after the frame reaches it, since body and range omit collapsed margins.
        if (contentChanged || viewportWidth !== innerWidth) lastOverflow = 0;
        const scrollHeight = root.scrollHeight;
        if (scrollHeight > innerHeight) lastOverflow = scrollHeight;
        const height = Math.ceil(Math.max(
            1, scrollHeight > innerHeight || lastOverflow === innerHeight ? scrollHeight : 0,
            body.getBoundingClientRect().bottom + scrollY + margin,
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
    addEventListener('transitionend', changed, true);
})();
