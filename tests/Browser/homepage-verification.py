"""Playwright checks for the existing homepage design using loopback fixtures."""

import json
import os
import statistics
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright


PORT = int(os.environ.get("HOMEPAGE_BASE_PORT", "8811"))
ARTIFACTS = Path(os.environ.get("HOMEPAGE_UI_ARTIFACTS", "/tmp/gc-homepage-evidence"))
BASELINE = os.environ.get("HOMEPAGE_BASELINE_URL")
THIRD_PARTY_FIXTURES = os.environ.get("HOMEPAGE_THIRD_PARTY_FIXTURES")
VIEWPORTS = (320, 375, 390, 480, 768, 1024, 1280, 1440, 1920)
PUBLIC_ROUTES = (
    "/about-us", "/services", "/services/enterprise-software", "/software-solutions", "/careers",
    "/careers/test-engineer", "/careers/test-engineer/apply", "/insights", "/insights/a-practical-guide-to-change",
    "/knowledge-center", "/knowledge-center/search", "/knowledge-center/category/getting-started",
    "/knowledge-center/synthetic-guide", "/faqs", "/contact-us", "/pages/synthetic-custom-page",
)
assert os.environ.get("APP_ENV") == "testing" and os.environ.get("DB_CONNECTION") == "sqlite"
assert os.environ.get("MAIL_MAILER") == "array" and os.environ.get("QUEUE_CONNECTION") == "database"
assert os.environ.get("DB_DATABASE", "").startswith("/tmp/gc-phase2b-browser-homepage-")
assert not BASELINE or urlparse(BASELINE).hostname == "127.0.0.1"
ARTIFACTS.mkdir(parents=True, exist_ok=True)


def origin(offset=0):
    return f"http://127.0.0.1:{PORT + offset}"


def context(browser, site, width=1440, motion="reduce", baseline=False):
    ctx = browser.new_context(viewport={"width": width, "height": 900}, reduced_motion=motion)
    ctx.add_init_script("""
        window.homepageMetrics = {lcp: 0, cls: 0, lcpElement: ''};
        new PerformanceObserver(list => {
            for (const entry of list.getEntries()) {
                homepageMetrics.lcp = entry.startTime;
                homepageMetrics.lcpElement = entry.element?.className || entry.element?.tagName || '';
            }
        }).observe({type: 'largest-contentful-paint', buffered: true});
        let shiftWindow = [];
        new PerformanceObserver(list => {
            for (const entry of list.getEntries()) {
                if (entry.hadRecentInput) continue;
                if (shiftWindow.length && (entry.startTime - shiftWindow[0].startTime >= 5000
                    || entry.startTime - shiftWindow.at(-1).startTime >= 1000)) shiftWindow = [];
                shiftWindow.push(entry);
                homepageMetrics.cls = Math.max(homepageMetrics.cls, shiftWindow.reduce((sum, shift) => sum + shift.value, 0));
            }
        }).observe({type: 'layout-shift', buffered: true});
    """)

    def intercept(route):
        url = urlparse(route.request.url)
        if route.request.url.startswith(site + "/"):
            route.continue_()
        elif baseline and THIRD_PARTY_FIXTURES and url.netloc == "cdn.jsdelivr.net" and "/npm/swiper@11/" in url.path:
            suffix = Path(url.path).suffix
            route.fulfill(path=Path(THIRD_PARTY_FIXTURES) / ("swiper" + suffix),
                          content_type="text/css" if suffix == ".css" else "text/javascript")
        else:
            route.abort()

    ctx.route("**/*", intercept)
    return ctx


def assert_page_fits(page):
    overflow = page.evaluate("document.documentElement.scrollWidth - innerWidth")
    assert overflow <= 1, (page.url, page.viewport_size, overflow)


def has_visible_focus_outline(control):
    return control.evaluate("""element => {
        const style = getComputedStyle(element);
        return element.matches(':focus-visible') && style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2;
    }""")


def show_home(page, site):
    response = page.goto(site + "/", wait_until="load")
    assert response and response.status == 200 and page.url == site + "/"
    expect(page.get_by_role("heading", level=1)).to_have_text("Your Ideas Deserve a Better Reality.")
    assert page.title()
    assert_page_fits(page)


def assert_logo_count(swiper, expected):
    geometry = swiper.evaluate("""element => {
        const bounds = element.getBoundingClientRect();
        return [...element.querySelectorAll('.swiper-slide')].filter(slide => {
            const rect = slide.getBoundingClientRect();
            return rect.width > 0 && rect.left >= bounds.left - 2 && rect.right <= bounds.right + 2;
        }).map(slide => slide.querySelector('img').alt);
    }""")
    assert len(geometry) == len(set(geometry)) == expected, (geometry, expected)


def screenshot(page, filename):
    page.evaluate("""async () => {
        for (const y of [0, 800, 1600, 2400, 3200, 4000, 4800, 5600, 6400, 7200]) {
            window.scrollTo({top: y, behavior:'instant'});
            await new Promise(requestAnimationFrame);
        }
        window.scrollTo({top: 0, behavior:'instant'});
    }""")
    page.screenshot(path=ARTIFACTS / filename, full_page=True, animations="disabled")


def sample_performance(browser, site, width, baseline=False):
    samples = []
    for _ in range(3):
        ctx = context(browser, site, width, "no-preference", baseline)
        page = ctx.new_page()
        page.goto(site + "/", wait_until="load")
        page.wait_for_function("window.homepageMetrics.lcp > 0")
        page.wait_for_timeout(900)
        samples.append(page.evaluate("window.homepageMetrics"))
        ctx.close()
    return {
        "median_lcp_ms": round(statistics.median(sample["lcp"] for sample in samples), 1),
        "median_cls": round(statistics.median(sample["cls"] for sample in samples), 4),
        "samples": samples,
    }


with sync_playwright() as playwright:
    system_browser = Path("/usr/bin/chromium")
    browser = playwright.chromium.launch(executable_path=str(system_browser) if system_browser.is_file() else None)
    site = origin()
    ctx = context(browser, site)
    page = ctx.new_page()
    errors, failed_assets, video_requests, browser_errors = [], [], [], []
    page.on("pageerror", lambda error: errors.append((page.url, str(error))))
    page.on("console", lambda message: browser_errors.append(message.text) if message.type in ("error", "warning") else None)
    page.on("response", lambda response: failed_assets.append((response.status, response.url))
            if response.status >= 400 and response.url.startswith(site + "/") else None)
    page.on("request", lambda request: video_requests.append(request.url) if "/videos/" in request.url else None)
    for width in VIEWPORTS:
        page.set_viewport_size({"width": width, "height": 900})
        show_home(page, site)
        for selector in (".services-bento-grid", ".product-bento-grid", ".ts-showcase", ".ts-partners-grid", ".in-editorial-grid"):
            expect(page.locator(selector)).to_be_visible()
        expect(page.locator(".bento-featured, .bento-secondary, .bento-compact")).to_have_count(3)
        expect(page.locator(".product-bento-featured h3")).to_have_text("Operations Suite")
        expect(page.locator(".in-featured h3")).to_have_text("A practical guide to change")
        expect(page.locator(".in-featured .in-category")).to_have_text("Company News")
        expect(page.get_by_text("Scheduled sentinel", exact=True)).to_have_count(0)
        expect(page.get_by_text("Draft sentinel", exact=True)).to_have_count(0)
        expect(page.locator(".product-bento-featured .pb-logo i")).to_be_visible()
        expect(page.locator(".in-secondary .in-image-placeholder").first).to_be_visible()
        expect(page.locator(".hero-background-image")).to_have_js_property("naturalWidth", 1920)
        expect(page.locator("[data-hero-video-toggle]")).to_be_hidden()
        assert page.locator(".cta-circle").first.evaluate("(el) => getComputedStyle(el).animationName") == "none"
        assert page.locator(".ts-orbit").first.evaluate("(el) => getComputedStyle(el).animationName") == "none"
        reels = page.locator(".ts-partner-swiper")
        expect(reels).to_have_count(2)
        for reel in reels.all():
            assert_logo_count(reel, 3)
        if width >= 1024:
            assert reels.nth(0).bounding_box()["x"] < reels.nth(1).bounding_box()["x"]
            assert reels.nth(0).bounding_box()["y"] == reels.nth(1).bounding_box()["y"]
        if width in (390, 1440):
            screenshot(page, f"homepage-{width}.png")
            cta = page.get_by_role("link", name="Launch Your Project >", exact=True)
            cta.focus()
            page.keyboard.press("Shift+Tab")
            page.keyboard.press("Tab")
            expect(cta).to_be_focused()
            assert has_visible_focus_outline(cta)
            cta.press("Enter")
            expect(page).to_have_url(site + "/contact-us")
    assert not video_requests, video_requests
    expect(page.locator("html.lenis")).to_have_count(0)
    assert not page.evaluate("performance.getEntriesByType('resource').some(entry => entry.name.includes('/lenis-'))")
    assert not errors and not failed_assets, (errors, failed_assets)
    print("PASS: nine widths, four homepage compositions, two three-logo groups, safe fallbacks and reduced-motion asset suppression.")

    page.set_viewport_size({"width": 390, "height": 900})
    show_home(page, site)
    mobile_menu = page.get_by_role("button", name="Open navigation menu")
    mobile_menu.press("Enter")
    expect(page.locator("#sideMenu")).to_have_attribute("aria-hidden", "false")
    page.keyboard.press("Escape")
    expect(mobile_menu).to_be_focused()
    page.get_by_role("link", name="Discover our approach").press("Enter")
    expect(page).to_have_url(site + "/#our-approach")
    groups = page.locator(".ts-partner-group")
    first, second = groups.nth(0), groups.nth(1)
    second_before = second.locator(".swiper").evaluate("el => el.swiper.realIndex")
    first_before = first.locator(".swiper").evaluate("el => el.swiper.realIndex")
    first.get_by_role("button", name="Next Education Partners").press("Enter")
    assert first.locator(".swiper").evaluate("el => el.swiper.realIndex") != first_before
    assert second.locator(".swiper").evaluate("el => el.swiper.realIndex") == second_before
    assert_logo_count(first.locator(".swiper"), 3)

    for offset, counts in ((2, (1, 2)), (3, (3, 4)), (4, ())):
        other_site = origin(offset)
        other_ctx = context(browser, other_site, 390)
        other = other_ctx.new_page()
        show_home(other, other_site)
        els = other.locator(".ts-partner-group")
        expect(els).to_have_count(len(counts))
        for group, count in zip(els.all(), counts):
            assert_logo_count(group.locator(".swiper"), min(count, 3))
            expect(group.locator("[data-carousel-controls]")).to_have_count(int(count > 3))
        other_ctx.close()
    print("PASS: keyboard navigation and independent carousels with empty, one, two, three, four and larger logo collections.")

    media_ctx = context(browser, site, motion="no-preference")
    media = media_ctx.new_page()
    show_home(media, site)
    expect(media.locator("html.lenis")).to_have_count(1)
    assert media.evaluate("performance.getEntriesByType('resource').some(entry => entry.name.startsWith(location.origin + '/build/assets/lenis-'))")
    media.keyboard.press("PageDown")
    media.wait_for_function("window.scrollY > 100")
    media.get_by_role("link", name="Discover our approach").press("Enter")
    expect(media).to_have_url(site + "/#our-approach")
    expect(media.locator("#our-approach")).to_be_in_viewport()
    media.emulate_media(reduced_motion="reduce")
    expect(media.locator("html.lenis")).to_have_count(0)
    media.emulate_media(reduced_motion="no-preference")
    expect(media.locator("html.lenis")).to_have_count(1)

    video = media.locator("#homepage-hero-video")
    pause = media.get_by_role("button", name="Pause background video")
    try:
        expect(pause).to_be_visible(timeout=15000)
        media.wait_for_function("document.querySelector('#homepage-hero-video').currentTime > 0")
    except Exception:
        print(video.evaluate("""video => ({
            source: video.currentSrc, time: video.currentTime, readyState: video.readyState,
            networkState: video.networkState, error: video.error?.message,
        })"""))
        raise
    media.screenshot(path=ARTIFACTS / "homepage-video-1440.png", animations="disabled")
    pause.focus()
    media.keyboard.press("Shift+Tab")
    media.keyboard.press("Tab")
    expect(pause).to_be_focused()
    assert has_visible_focus_outline(pause)
    pause.press("Enter")
    expect(video).to_have_js_property("paused", True)
    media.get_by_role("button", name="Play background video").press("Enter")
    expect(video).to_have_js_property("paused", False)

    education = media.locator(".ts-partner-group").first
    education.scroll_into_view_if_needed()
    media.mouse.move(1, 1)
    media.locator("body").evaluate("element => document.activeElement.blur()")
    media.wait_for_function("document.querySelector('.ts-partner-swiper').swiper.autoplay.running")
    before = education.locator(".swiper").evaluate("el => el.swiper.realIndex")
    media.wait_for_function("index => document.querySelector('.ts-partner-swiper').swiper.realIndex !== index", arg=before)
    education.get_by_role("button", name="Pause Education Partners autoplay").press("Enter")
    expect(education.get_by_role("button", name="Play Education Partners autoplay")).to_be_visible()
    assert education.locator(".swiper").evaluate("el => !el.swiper.autoplay.running")
    media_ctx.close()

    image_site = origin(1)
    image_ctx = context(browser, image_site, motion="no-preference")
    image_page = image_ctx.new_page()
    show_home(image_page, image_site)
    expect(image_page.locator("video")).to_have_count(0)
    expect(image_page.locator(".hero-background-image")).to_have_js_property("naturalWidth", 1920)
    image_ctx.close()

    failure_ctx = context(browser, site, motion="no-preference")
    failure = failure_ctx.new_page()
    fallback_sources = []
    def fail_media(route):
        fallback_sources.append(route.request.url.rsplit(".", 1)[-1])
        route.fulfill(status=404, body="missing synthetic media")

    failure.route("**/videos/hero-background1.*", fail_media)
    show_home(failure, site)
    failure.wait_for_function("document.querySelector('#homepage-hero-video').error")
    expect(failure.locator("[data-hero-video-toggle]")).to_be_hidden()
    expect(failure.locator(".hero-background-image")).to_have_js_property("naturalWidth", 1920)
    expected_formats = failure.locator("video").evaluate("""video => [
        ['webm', 'video/webm; codecs="vp9"'],
        ['mp4', 'video/mp4; codecs="avc1.640028"'],
    ].filter(([, type]) => video.canPlayType(type)).map(([extension]) => extension)""")
    assert fallback_sources == expected_formats, fallback_sources
    failure_ctx.close()
    print("PASS: autoplay, keyboard pause/resume, explicit image mode, video failure fallback and carousel autoplay controls.")

    native_ctx = context(browser, site, width=390, motion="no-preference")
    native = native_ctx.new_page()
    native.route("**/build/assets/lenis-*.js", lambda route: route.abort())
    show_home(native, site)
    expect(native.locator("html.lenis")).to_have_count(0)
    native.get_by_role("link", name="Discover our approach").press("Enter")
    expect(native).to_have_url(site + "/#our-approach")
    expect(native.locator("#our-approach")).to_be_in_viewport()
    native.goto(site + "/pages/synthetic-custom-page")
    legacy_link = native.get_by_role("link", name="Open service catalogue")
    assert legacy_link.get_attribute("class") is None
    expect(native.locator("script[src*='glightbox'], link[href*='glightbox']")).to_have_count(0)
    legacy_link.press("Enter")
    expect(native).to_have_url(site + "/services")
    native_ctx.close()
    print("PASS: local Lenis, native keyboard scrolling, live reduced-motion changes, anchor fallback and ordinary CMS links.")

    route_checks = []
    for width in (320, 1440):
        page.set_viewport_size({"width": width, "height": 900})
        for path in PUBLIC_ROUTES:
            response = page.goto(site + path, wait_until="load")
            assert response and response.status == 200, (path, response and response.status)
            assert_page_fits(page)
            expect(page.locator("main")).to_be_visible()
            route_checks.append({"path": path, "width": width})
            if path == "/services" and width == 320:
                screenshot(page, "services-320.png")
    assert not errors, errors
    assert not failed_assets, failed_assets
    print(f"PASS: {len(route_checks)} public route/viewport checks with no local 4xx or uncaught JavaScript errors.")
    ctx.close()

    metrics = {"candidate": {str(width): sample_performance(browser, site, width) for width in (390, 1440)},
               "public_route_checks": route_checks, "console": browser_errors}
    if BASELINE:
        metrics["baseline"] = {str(width): sample_performance(browser, BASELINE, width, True) for width in (390, 1440)}
        baseline_context = context(browser, BASELINE, baseline=True)
        old = baseline_context.new_page()
        for width in (390, 1440):
            old.set_viewport_size({"width": width, "height": 900})
            old.goto(BASELINE + "/", wait_until="load")
            screenshot(old, f"baseline-{width}.png")
        baseline_context.close()
    (ARTIFACTS / "metrics.json").write_text(json.dumps(metrics, indent=2) + "\n")
    browser.close()
