import Swiper from 'swiper/bundle';

function updateControl(button, playing, subject) {
    const label = (playing ? 'Pause ' : 'Play ') + subject;
    button.setAttribute('aria-label', label);
    button.title = label;
    button.firstElementChild.className = playing ? 'bi bi-pause-fill' : 'bi bi-play-fill';
}

function initHero(hero, motion) {
    const video = hero.querySelector('video[data-src]');
    const control = hero.querySelector('[data-hero-video-toggle]');
    if (!video || !control) return;

    const sources = [
        [video.dataset.webmSrc, 'video/webm; codecs="vp9"'],
        [video.dataset.src, 'video/mp4; codecs="avc1.640028"'],
    ].filter(([url, type]) => url && video.canPlayType(type)).map(([url]) => url);
    if (!sources.length) return;

    const poster = hero.querySelector('.hero-background-image');
    let wantsPlayback = !navigator.connection?.saveData;
    let inView = false;
    let posterReady = false;
    const updateButton = () => updateControl(control, !video.paused, 'background video');

    function syncPlayback() {
        if (!sources.length || motion.matches || !wantsPlayback || !inView || document.hidden || !posterReady) {
            if (!video.paused) video.pause();
            return;
        }
        if (video.getAttribute('src') !== sources[0]) video.src = sources[0];

        video.play().catch((error) => {
            if (error.name !== 'AbortError' && error.name !== 'NotSupportedError') {
                wantsPlayback = false;
                updateButton();
            }
        });
    }

    const finishPoster = () => requestAnimationFrame(() => requestAnimationFrame(() => {
        posterReady = true;
        syncPlayback();
    }));
    if (poster.complete) {
        finishPoster();
    } else {
        poster.addEventListener('load', finishPoster, { once: true });
        poster.addEventListener('error', finishPoster, { once: true });
    }

    video.addEventListener('playing', () => {
        hero.classList.add('hero-video-ready');
        updateButton();
    });
    video.addEventListener('pause', updateButton);
    video.addEventListener('error', () => {
        hero.classList.remove('hero-video-ready');
        sources.shift();
        if (!sources.length) {
            control.hidden = true;
        } else {
            syncPlayback();
        }
    });
    control.addEventListener('click', () => {
        wantsPlayback = video.paused;
        syncPlayback();
    });
    document.addEventListener('visibilitychange', syncPlayback);
    motion.addEventListener('change', () => {
        control.hidden = motion.matches || !sources.length;
        syncPlayback();
    });
    control.hidden = motion.matches;

    new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        syncPlayback();
    }).observe(hero);
}

function initCarousel(group, selector, slidesPerView, spacing, delay, motion) {
    const element = group.querySelector(selector);
    if (!element) return;

    const count = element.querySelectorAll('.swiper-slide').length;
    const canMove = count > slidesPerView;
    const controls = group.querySelector('[data-carousel-controls]');
    const toggle = group.querySelector('[data-carousel-toggle]');
    const next = controls?.querySelector('.ts-swiper-next');
    const prev = controls?.querySelector('.ts-swiper-prev');
    const subject = toggle?.getAttribute('aria-label').replace(/^Pause /, '');
    let wantsAutoplay = true;
    let inView = false;
    let pointerInside = false;

    const swiper = new Swiper(element, {
        slidesPerView,
        slidesPerGroup: 1,
        spaceBetween: spacing[0],
        breakpoints: {
            768: { spaceBetween: spacing[1] },
            1200: { spaceBetween: spacing[2] },
        },
        speed: motion.matches ? 0 : 800,
        loop: canMove,
        allowTouchMove: canMove,
        watchOverflow: true,
        watchSlidesProgress: true,
        grabCursor: canMove,
        a11y: {
            scrollOnFocus: false,
            ...(controls && { nextSlideMessage: next.ariaLabel, prevSlideMessage: prev.ariaLabel }),
        },
        autoplay: canMove ? { enabled: false, delay, disableOnInteraction: false } : false,
        navigation: controls ? { nextEl: next, prevEl: prev } : false,
    });

    if (!canMove || !toggle) return;
    if (controls) controls.hidden = false;

    function syncAutoplay() {
        const shouldPlay = wantsAutoplay && !motion.matches && inView && !document.hidden
            && !pointerInside && !group.contains(document.activeElement);
        if (shouldPlay && !swiper.autoplay.running) swiper.autoplay.start();
        if (!shouldPlay && swiper.autoplay.running) swiper.autoplay.stop();
        // Indicate the user's playback setting while temporary focus/hover pauses are active.
        updateControl(toggle, wantsAutoplay, subject);
    }

    toggle.hidden = motion.matches;
    toggle.addEventListener('click', () => {
        wantsAutoplay = !wantsAutoplay;
        syncAutoplay();
    });
    group.addEventListener('focusin', syncAutoplay);
    group.addEventListener('focusout', () => queueMicrotask(syncAutoplay));
    group.addEventListener('pointerenter', (event) => {
        pointerInside = event.pointerType === 'mouse';
        syncAutoplay();
    });
    group.addEventListener('pointerleave', () => {
        pointerInside = false;
        syncAutoplay();
    });
    document.addEventListener('visibilitychange', syncAutoplay);
    motion.addEventListener('change', () => {
        swiper.params.speed = motion.matches ? 0 : 800;
        toggle.hidden = motion.matches;
        syncAutoplay();
    });
    new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        syncAutoplay();
    }).observe(element);
}

const homepage = document.querySelector('[data-homepage-hero]');
if (homepage) {
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    initHero(homepage, motion);
    for (const group of document.querySelectorAll('.ts-partner-group')) {
        initCarousel(group, '.ts-partner-swiper', 3, [10, 15, 25], 3000, motion);
    }
    for (const group of homepage.querySelectorAll('.hero-partners')) {
        initCarousel(group, '.trusted-swiper', 2, [15, 25, 25], 2500, motion);
    }
    for (const group of homepage.querySelectorAll('.hero-recognition')) {
        initCarousel(group, '.award-swiper', 1, [0, 0, 0], 3000, motion);
    }
}
