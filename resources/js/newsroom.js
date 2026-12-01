for (const share of document.querySelectorAll('[data-insight-copy]')) {
    const button = share.querySelector('[data-copy-button]');
    const url = share.querySelector('input');
    const status = share.querySelector('[data-copy-status]');
    if (!navigator.clipboard?.writeText) continue;

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(url.value);
            status.textContent = 'Article link copied.';
        } catch {
            url.select();
            status.textContent = 'Copy the selected URL using your browser.';
        }
    });
}
