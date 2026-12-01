const servicePage = document.querySelector('.business-services');
const header = document.getElementById('header01');

if (servicePage && header && window.ResizeObserver) {
    const setAnchorOffset = () => servicePage.style.setProperty('--bs-anchor-offset', (header.offsetHeight + 16) + 'px');
    setAnchorOffset();
    new ResizeObserver(setAnchorOffset).observe(header);
}

document.querySelector('[data-quote-feedback]')?.focus();

async function enhanceClientLogos(section) {
    const track = section.querySelector('[data-client-track]');
    const controls = section.querySelector('[data-client-controls]');
    if (!controls) return;

    const { default: Swiper } = await import('swiper/bundle');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const toggle = section.querySelector('[data-client-pause]');
    const swiper = new Swiper(track, {
        init: false,
        slidesPerView: 1,
        spaceBetween: 14,
        breakpoints: {
            360: { slidesPerView: 2 },
            768: { slidesPerView: 3 },
            1024: { slidesPerView: 4 },
            1280: { slidesPerView: 5 },
        },
        rewind: true,
        watchOverflow: true,
        watchSlidesProgress: true,
        speed: motion.matches ? 0 : 450,
        navigation: {
            prevEl: section.querySelector('[data-client-previous]'),
            nextEl: section.querySelector('[data-client-next]'),
        },
        pagination: { el: section.querySelector('[data-client-pagination]'), dynamicBullets: true, dynamicMainBullets: 3 },
        autoplay: { enabled: false, delay: 5400, disableOnInteraction: false },
        a11y: {
            slideRole: 'listitem',
            slideLabelMessage: '',
            scrollOnFocus: false,
            wrapperLiveRegion: false,
            prevSlideMessage: 'Previous client logos',
            nextSlideMessage: 'Next client logos',
        },
    });

    let inView = false;
    let hovered = false;
    let touching = false;
    let play = true;

    function sync() {
        if (!swiper.initialized) return;
        controls.hidden = swiper.isLocked;
        toggle.hidden = motion.matches;
        toggle.setAttribute('aria-label', play ? 'Pause client logo autoplay' : 'Resume client logo autoplay');
        toggle.querySelector('i').className = play ? 'bi bi-pause-fill' : 'bi bi-play-fill';
        const allowed = play && inView && !swiper.isLocked && !motion.matches && !document.hidden
            && !hovered && !touching && !section.contains(document.activeElement);
        if (allowed && !swiper.autoplay.running) swiper.autoplay.start();
        if (!allowed && swiper.autoplay.running) swiper.autoplay.stop();
        for (const slide of swiper.slides) {
            const link = slide.querySelector('a');
            if (link) link.tabIndex = swiper.isLocked || swiper.visibleSlides?.includes(slide) ? 0 : -1;
        }
    }

    try {
        swiper.init();
    } catch {
        swiper.destroy(true, true);
        return;
    }

    toggle.addEventListener('click', () => { play = !play; sync(); });
    section.addEventListener('focusin', sync);
    section.addEventListener('focusout', () => queueMicrotask(sync));
    section.addEventListener('pointerenter', (event) => { hovered = event.pointerType === 'mouse'; sync(); });
    section.addEventListener('pointerleave', () => { hovered = false; sync(); });
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', () => { swiper.params.speed = motion.matches ? 0 : 450; sync(); });
    swiper.on('lock unlock resize slideChange transitionEnd', () => requestAnimationFrame(sync));
    swiper.on('touchStart', () => { touching = true; sync(); });
    swiper.on('touchEnd', () => { touching = false; sync(); });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            inView = entry.isIntersecting;
            sync();
        }, { threshold: .25 }).observe(track);
    }
    sync();
}

const clientLogos = document.querySelector('[data-client-logos]');
if (clientLogos) enhanceClientLogos(clientLogos).catch(() => {});
