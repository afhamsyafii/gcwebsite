const servicePage = document.querySelector('.business-services');
const header = document.getElementById('header01');

if (servicePage && header && window.ResizeObserver) {
    const setAnchorOffset = () => servicePage.style.setProperty('--bs-anchor-offset', (header.offsetHeight + 16) + 'px');
    setAnchorOffset();
    new ResizeObserver(setAnchorOffset).observe(header);
}

document.querySelector('[data-quote-feedback]')?.focus();
