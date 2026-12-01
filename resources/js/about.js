import Swiper from 'swiper/bundle';

function enhanceFilm(link) {
    const media = link.parentElement;
    const dialog = media.querySelector('dialog');
    if (typeof dialog?.showModal !== 'function') return;

    const template = dialog.querySelector('[data-about-film-sources]');
    const film = dialog.querySelector('video');
    const status = dialog.querySelector('[data-about-film-status]');
    const close = dialog.querySelector('.about-film-close');
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = link.className;
    const label = link.getAttribute('aria-label');
    if (label) trigger.setAttribute('aria-label', label);
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', dialog.id);
    trigger.append(...link.childNodes);
    link.replaceWith(trigger);
    let loaded = false;

    trigger.addEventListener('click', () => {
        status.hidden = true;
        dialog.showModal();
        if (!loaded) {
            film.poster = film.dataset.poster;
            film.append(document.importNode(template.content, true));
            film.load();
            loaded = true;
        }
        film.play()?.catch((error) => {
            if (dialog.open && error.name !== 'AbortError') status.hidden = false;
        });
    });
    film.addEventListener('playing', () => { status.hidden = true; });
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        film.pause();
        trigger.focus({ preventScroll: true });
    });
}

function enhancePartners(group, motion) {
    const track = group.querySelector('[data-about-carousel]');
    const count = track?.querySelectorAll('.swiper-slide').length ?? 0;
    if (count < 2) return;

    const controls = group.querySelector('[data-about-controls]');
    const prev = controls.querySelector('[data-about-previous]');
    const next = controls.querySelector('[data-about-next]');
    const toggle = controls.querySelector('[data-about-pause]');
    const icon = toggle.querySelector('i');
    const subject = group.querySelector('h3').textContent;
    const loop = count > 3;
    const swiper = new Swiper(track, {
        init: false,
        slidesPerView: 1,
        spaceBetween: 16,
        breakpoints: { 360: { slidesPerView: 2 }, 768: { slidesPerView: 3 } },
        loop,
        loopAddBlankSlides: false,
        rewind: !loop,
        watchOverflow: true,
        watchSlidesProgress: true,
        speed: motion.matches ? 0 : 550,
        autoplay: { enabled: false, delay: 5600, disableOnInteraction: false },
        navigation: { prevEl: prev, nextEl: next },
        a11y: {
            prevSlideMessage: prev.ariaLabel,
            nextSlideMessage: next.ariaLabel,
            slideRole: 'listitem',
            slideLabelMessage: '',
            scrollOnFocus: false,
        },
    });

    try {
        swiper.init();
    } catch {
        swiper.destroy(true, true);
        return;
    }
    track.removeAttribute('tabindex');

    let inView = false;
    let hovered = false;
    let touching = false;
    let autoplay = true;

    function sync() {
        controls.hidden = swiper.isLocked;
        toggle.hidden = motion.matches;
        toggle.ariaLabel = `${autoplay ? 'Pause' : 'Resume'} ${subject} autoplay`;
        icon.className = autoplay ? 'bi bi-pause-fill' : 'bi bi-play-fill';
        const shouldPlay = autoplay && inView && !swiper.isLocked && !motion.matches
            && !document.hidden && !hovered && !touching && !group.contains(document.activeElement);
        if (shouldPlay && !swiper.autoplay.running) swiper.autoplay.start();
        if (!shouldPlay && swiper.autoplay.running) swiper.autoplay.stop();
    }

    toggle.addEventListener('click', () => { autoplay = !autoplay; sync(); });
    group.addEventListener('focusin', sync);
    group.addEventListener('focusout', () => queueMicrotask(sync));
    group.addEventListener('pointerenter', (event) => { hovered = event.pointerType === 'mouse'; sync(); });
    group.addEventListener('pointerleave', () => { hovered = false; sync(); });
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', () => { swiper.params.speed = motion.matches ? 0 : 550; sync(); });
    swiper.on('lock unlock breakpoint', sync);
    swiper.on('touchStart', () => { touching = true; sync(); });
    swiper.on('touchEnd', () => { touching = false; sync(); });

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            inView = entry.isIntersecting;
            sync();
        }).observe(track);
    }
    sync();
}

const about = document.querySelector('.about-editorial');
const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
if (about) {
    const film = about.querySelector('[data-about-film-link]');
    if (film) enhanceFilm(film);
    about.querySelectorAll('[data-about-partners]').forEach((group) => enhancePartners(group, motion));
}
