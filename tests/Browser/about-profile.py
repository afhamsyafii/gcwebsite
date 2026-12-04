"""About Us public and editor checks using loopback-only synthetic records."""
import json
import os
import re
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

PORT = int(os.environ["ABOUT_PORT"])
ARTIFACTS = Path(os.environ.get("ABOUT_ARTIFACTS", "/tmp/gc-about-evidence"))
FONTS = os.environ.get("ABOUT_FONTS")
AXE = os.environ.get("ABOUT_AXE_PATH")
WIDTHS = (320, 375, 390, 480, 768, 1024, 1280, 1440, 1920)
assert os.environ["APP_ENV"] == "testing" and os.environ["DB_CONNECTION"] == "sqlite"
assert os.environ["MAIL_MAILER"] == "array" and os.environ["QUEUE_CONNECTION"] == "database"
assert os.environ["DB_DATABASE"].startswith("/tmp/gc-phase2b-browser-about-")
ARTIFACTS.mkdir(parents=True, exist_ok=True)
results = {"widths": [], "accessibility": [], "engines": [], "film": []}


def origin(offset=0):
    return f"http://127.0.0.1:{PORT + offset}"


def context(browser, width, javascript=True, motion="reduce", touch=False):
    ctx = browser.new_context(viewport={"width": width, "height": 950 if width > 700 else 844},
                              reduced_motion=motion, java_script_enabled=javascript, has_touch=touch)

    # Keep native media requests on WebKit's same-origin network stack.
    def external(url):
        address = urlparse(url)
        return address.hostname != "127.0.0.1" or address.port not in range(PORT, PORT + 5)

    def route_request(route):
        url = urlparse(route.request.url)
        if FONTS and url.hostname == "fonts.googleapis.com":
            route.fulfill(path=Path(FONTS) / "fonts.css", content_type="text/css")
        elif FONTS and url.hostname == "fonts.gstatic.com" and (file := Path(FONTS) / Path(url.path).name).is_file():
            route.fulfill(path=file, content_type="font/woff2", headers={"Access-Control-Allow-Origin": "*"})
        else:
            route.abort()
    ctx.route(external, route_request)
    return ctx


def about(page, offset=0):
    response = page.goto(origin(offset) + "/about-us", wait_until="load")
    assert response and response.status == 200
    assert page.title() == "About Us | Gold-Cheers"
    expect(page.locator("h1")).to_have_count(1)
    expect(page.get_by_role("navigation", name="Breadcrumb")).to_be_visible()
    expect(page.locator(".consult-hero")).to_have_count(0)
    assert page.evaluate("document.documentElement.scrollWidth - innerWidth") <= 1


def capture(page, name, selector=None):
    page.evaluate("""async () => {
        await document.fonts.ready;
        for (const img of document.querySelectorAll('.about-editorial img')) img.loading = 'eager';
        await Promise.allSettled([...document.querySelectorAll('.about-editorial img')].map(img => img.decode()));
    }""")
    if selector:
        page.locator(selector).screenshot(path=ARTIFACTS / name, animations="disabled",
                                         style="#header01 { visibility: hidden; }")
    else:
        page.screenshot(path=ARTIFACTS / name, full_page=True, animations="disabled")


def audit(page, width, scope=".about-editorial"):
    if not AXE:
        return
    page.add_script_tag(path=AXE)
    data = page.evaluate("""async (scope) => {
        const result = await axe.run(scope, { runOnly: {
            type: 'tag', values: ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']
        } });
        return { version: axe.version, passed: result.passes.length,
            violations: result.violations.map(x => ({id:x.id, nodes:x.nodes.map(n=>n.target)})),
            incomplete: result.incomplete.map(x => ({id:x.id, nodes:x.nodes.map(n=>n.target)})) };
    }""", scope)
    results["accessibility"].append({"width": width, "scope": scope, **data})
    assert not data["violations"], data["violations"]


with sync_playwright() as playwright:
    system_chromium = Path("/usr/bin/chromium")
    browser = playwright.chromium.launch(executable_path=str(system_chromium) if system_chromium.is_file() else None)
    results["engines"].append({"engine": "chromium", "version": browser.version})
    errors, failed = [], []
    for width in WIDTHS:
        ctx = context(browser, width)
        page = ctx.new_page()
        page.on("pageerror", lambda error: errors.append(str(error)))
        page.on("response", lambda response: failed.append(response.url) if
                response.url.startswith(origin() + "/") and response.status >= 400 else None)
        about(page)
        expect(page.get_by_role("heading", level=1)).to_have_text("Driven by purpose. Empowered by technology.")
        expect(page.locator(".about-hero__figure img")).not_to_have_js_property("naturalWidth", 0)
        expect(page.locator(".about-awards > li")).to_have_count(6)
        expect(page.get_by_text("Inactive recognition sentinel")).to_have_count(0)
        expect(page.locator(".about-awards > li").first.locator("img, i")).to_have_count(0)
        assert page.locator(".about-awards img").first.evaluate("img => getComputedStyle(img).objectFit") == "contain"
        expect(page.locator(".about-partners > li")).to_have_count(10)
        trigger = page.get_by_role("button", name="Watch our corporate film", exact=True)
        expect(trigger).to_be_visible()
        expect(trigger).to_have_attribute("aria-label", "Watch our corporate film")
        expect(trigger).to_have_text("")
        expect(page.locator(".about-kicker i.bi-diamond-fill:not([aria-hidden='true'])")).to_have_count(0)
        visible = 1 if width < 360 else 2 if width < 768 else 3
        for group in page.locator("[data-about-partners]").all():
            expect(group.locator(".swiper-initialized")).to_have_count(1)
            expect(group.locator(".swiper-slide-visible")).to_have_count(visible)
            expect(group.locator("[data-about-pause]")).to_be_hidden()
            assert not group.locator(".swiper").evaluate("el => el.swiper.autoplay.running")
        groups = page.locator("[data-about-partners]").evaluate_all("(els) => els.map(el => el.getBoundingClientRect().top)")
        assert (abs(groups[0] - groups[1]) < 2) == (width >= 1024), (width, groups)
        expect(page.locator(".about-people > li")).to_have_count(4)
        expect(page.get_by_text("Hidden fixture milestone", exact=True)).to_have_count(0)
        expect(page.get_by_text("Hidden employee fixture", exact=True)).to_have_count(0)
        expect(page.locator(".about-person-link")).to_have_count(1)
        assert page.locator(".about-person-link").get_attribute("rel") == "noopener noreferrer"
        for precision in ("2012", "2017-06", "2024-08-28"):
            expect(page.locator(f".about-timeline time[datetime='{precision}']")).to_have_count(1)
        if width in (390, 1440):
            capture(page, f"about-{width}.png")
            for name, selector in {
                "company-photograph": ".about-company-media",
                "recognition": "section[aria-labelledby='about-recognition']",
            }.items():
                capture(page, f"{name}-{width}.png", selector)
            audit(page, width)
            page.emulate_media(reduced_motion="no-preference")
            page.locator("#about-business-partners").hover()
            capture(page, f"partners-{width}.png", "section[aria-labelledby='about-partnerships']")
            page.emulate_media(reduced_motion="reduce")
        if width == 1440:
            for name, selector in {
                "hero": ".about-hero", "purpose": ".about-purpose-grid", "timeline": ".about-timeline",
                "people": "section[aria-labelledby='about-people']", "careers": ".about-careers",
            }.items():
                capture(page, f"{name}.png", selector)
            story = page.get_by_role("link", name="Discover our story")
            story.focus()
            assert story.evaluate("el => el.matches(':focus-visible') && getComputedStyle(el).outlineWidth === '2px'")
            story.press("Enter")
            expect(page).to_have_url(origin() + "/about-us#company-story")
        results["widths"].append(width)
        ctx.close()
    assert not errors and not failed, (errors, failed)

    ctx = context(browser, 390, javascript=False)
    page = ctx.new_page()
    about(page, 1)
    expect(page.get_by_role("heading", name="Our vision.")).to_be_visible()
    expect(page.get_by_role("heading", name="Our mission.")).to_have_count(0)
    expect(page.locator(".about-purpose-grid.about-single")).to_be_visible()
    expect(page.get_by_alt_text("Digital@GC company signage fixture")).to_be_visible()
    expect(page.get_by_text("Watch our corporate film")).to_have_count(0)
    expect(page.locator(".about-film-trigger")).to_have_count(0)
    capture(page, "optional-vision-only.png")
    about(page, 2)
    expect(page.locator(".about-awards, .about-partners, .about-people, .about-timeline")).to_have_count(0)
    capture(page, "optional-empty.png")
    ctx.close()

    ctx = context(browser, 390, javascript=False)
    page = ctx.new_page()
    media = []
    page.on("request", lambda request: media.append(request.url) if request.url.endswith((".mp4", ".webm")) else None)
    about(page, 3)
    expect(page.locator(".about-award")).to_have_count(1)
    expect(page.get_by_alt_text("Digital@GC company signage", exact=True).last).to_be_visible()
    fallback = page.get_by_role("link", name="Watch our corporate film", exact=True)
    expect(fallback).to_be_visible()
    expect(fallback).to_have_attribute("aria-label", "Watch our corporate film")
    expect(fallback).to_have_text("")
    expect(page.locator("video source, video track")).to_have_count(0)
    assert not media
    fallback.press("Enter")
    expect(page).to_have_url(origin(3) + "/about-us?corporate_film=1#about-film-player")
    expect(page.locator("video[controls]")).to_be_visible()
    expect(page.locator("video track")).to_have_attribute("kind", "captions")
    page.get_by_text("Read the transcript", exact=True).press("Enter")
    expect(page.get_by_text("Synthetic transcript for browser verification.")).to_be_visible()
    page.get_by_role("link", name="Close the film").press("Enter")
    expect(page.locator("video source, video track")).to_have_count(0)
    about(page, 4)
    business = page.locator("#about-business-partners")
    education = page.locator("#about-education-partners")
    expect(business.locator(".swiper-slide")).to_have_count(24)
    assert business.locator(".swiper").evaluate("el => el.scrollWidth > el.clientWidth")
    expect(business.locator("[data-about-controls]")).to_be_hidden()
    business.get_by_role("link", name="Next page of logos").press("Enter")
    expect(business.get_by_text("Business directory fixture 25.", exact=True)).to_be_attached()
    expect(education.get_by_text("Education directory fixture 1.", exact=True)).to_be_attached()
    education.get_by_role("link", name="Next page of logos").press("Enter")
    expect(education.get_by_text("Education directory fixture 25.", exact=True)).to_be_attached()
    business.get_by_role("link", name="Next page of logos").press("Enter")
    expect(business.get_by_text("Business directory fixture 67.", exact=True)).to_be_attached()
    expect(education.get_by_text("Education directory fixture 25.", exact=True)).to_be_attached()
    assert page.evaluate("document.documentElement.scrollWidth - innerWidth") <= 1
    ctx.close()

    for width, method in [(1440, "keyboard"), (390, "touch"), (1280, "mouse")]:
        ctx = context(browser, width, touch=method == "touch")
        page = ctx.new_page()
        media = []
        page.on("request", lambda request: media.append(request.url) if request.url.endswith((".mp4", ".webm")) else None)
        about(page)
        trigger = page.get_by_role("button", name="Watch our corporate film")
        dialog = page.get_by_role("dialog", name="Corporate film")
        film = page.locator("video")
        expect(film.locator("source, track")).to_have_count(0)
        assert not media, media
        if method == "keyboard":
            trigger.press("Enter")
        elif method == "touch":
            trigger.tap()
        else:
            trigger.click()
        expect(dialog).to_be_visible()
        expect(film).to_have_js_property("controls", True)
        expect(film).to_have_attribute("preload", "none")
        expect(film.locator("track")).to_have_attribute("srclang", "ms")
        assert film.evaluate("el => document.fullscreenEnabled && !el.controlsList.contains('nofullscreen')")
        expect(dialog.get_by_role("button", name="Close corporate film")).to_be_focused()
        assert page.evaluate("getComputedStyle(document.documentElement).overflow") == "hidden"
        page.wait_for_function("document.querySelector('video').currentTime > 0.1")
        assert media
        assert page.request.get(origin() + "/about-us/captions.vtt").ok
        if width in (390, 1440):
            page.screenshot(path=ARTIFACTS / f"corporate-film-modal-{width}.png", animations="disabled")
            audit(page, width, ".about-film-dialog")
        dialog.get_by_text("Read the transcript", exact=True).press("Enter")
        expect(dialog.get_by_text("Synthetic transcript for browser verification.")).to_be_visible()
        for _ in range(5):
            page.keyboard.press("Tab")
            assert dialog.evaluate("el => el.contains(document.activeElement) || document.activeElement === document.body")
        if method == "keyboard":
            page.keyboard.press("Escape")
        else:
            dialog.get_by_role("button", name="Close corporate film").click()
        expect(dialog).to_be_hidden()
        expect(film).to_have_js_property("paused", True)
        expect(trigger).to_be_focused()
        assert page.evaluate("getComputedStyle(document.documentElement).overflow") != "hidden"
        results["film"].append({"width": width, "activation": method, "initialMediaRequests": 0,
                                "playbackRequests": sorted(set(urlparse(url).path for url in media))})
        ctx.close()

    ctx = context(browser, 390)
    page = ctx.new_page()
    page.add_init_script("""(() => {
        const play = HTMLMediaElement.prototype.play;
        HTMLMediaElement.prototype.play = function () {
            if (this.closest('.about-film-dialog')) return Promise.reject(new DOMException('Fixture', 'NotAllowedError'));
            return play.call(this);
        };
    })()""")
    about(page)
    page.get_by_role("button", name="Watch our corporate film").press("Enter")
    dialog = page.get_by_role("dialog", name="Corporate film")
    expect(dialog.get_by_role("status")).to_have_text("Press play in the video player to start the film.")
    expect(dialog.locator("video[controls]")).to_be_visible()
    page.keyboard.press("Escape")
    expect(dialog).to_be_hidden()
    ctx.close()

    ctx = context(browser, 390)
    page = ctx.new_page()
    page.route("**/build/assets/about-*.js", lambda route: route.abort())
    about(page)
    fallback_track = page.locator("#about-business-logos")
    expect(fallback_track).to_be_visible()
    expect(fallback_track.locator(".swiper-slide")).to_have_count(5)
    assert fallback_track.evaluate("el => !el.swiper && el.scrollWidth > el.clientWidth")
    expect(page.get_by_role("link", name="Watch our corporate film")).to_be_visible()
    ctx.close()

    ctx = context(browser, 1280)
    page = ctx.new_page()
    page.route("**/corporate-film.webm", lambda route: route.abort())
    about(page)
    mp4_supported = page.evaluate("document.createElement('video').canPlayType('video/mp4; codecs=avc1.42E01E')")
    if mp4_supported:
        page.get_by_role("button", name="Watch our corporate film").click()
        page.wait_for_function("document.querySelector('video').currentTime > 0.1")
        assert page.locator("video").evaluate("el => el.currentSrc.endsWith('.mp4')")
        results["mp4Fallback"] = "played"
        page.keyboard.press("Escape")
    else:
        results["mp4Fallback"] = "H.264 unavailable in browser"
    ctx.close()

    ctx = context(browser, 1440, motion="no-preference")
    page = ctx.new_page()
    about(page)
    business = page.locator("#about-business-partners")
    education = page.locator("#about-education-partners")
    business.scroll_into_view_if_needed()
    page.mouse.move(1, 1)
    page.wait_for_function("document.querySelector('#about-business-logos').swiper.autoplay.running")
    business.get_by_role("button", name="Next logos for Business Partners").focus()
    assert not business.locator(".swiper").evaluate("el => el.swiper.autoplay.running")
    page.evaluate("document.activeElement.blur()")
    page.wait_for_function("document.querySelector('#about-business-logos').swiper.autoplay.running")
    pause = business.get_by_role("button", name="Pause Business Partners autoplay")
    pause.press("Enter")
    expect(business.get_by_role("button", name="Resume Business Partners autoplay")).to_be_focused()
    page.mouse.move(1, 1)
    assert not business.locator(".swiper").evaluate("el => el.swiper.autoplay.running")
    business.get_by_role("button", name="Resume Business Partners autoplay").press("Enter")
    page.evaluate("document.activeElement.blur()")
    page.wait_for_function("document.querySelector('#about-business-logos').swiper.autoplay.running")
    business.locator(".swiper").hover()
    assert not business.locator(".swiper").evaluate("el => el.swiper.autoplay.running")
    for group in (business, education):
        group.locator("[data-about-pause]").press("Enter")
    b_before = business.locator(".swiper").evaluate("el => el.swiper.realIndex")
    e_before = education.locator(".swiper").evaluate("el => el.swiper.realIndex")
    business.get_by_role("button", name="Next logos for Business Partners").press("Enter")
    page.wait_for_function("(before) => document.querySelector('#about-business-logos').swiper.realIndex !== before", arg=b_before)
    assert education.locator(".swiper").evaluate("el => el.swiper.realIndex") == e_before
    b_after = business.locator(".swiper").evaluate("el => el.swiper.realIndex")
    education.get_by_role("button", name="Previous logos for Education and Institutional Partners").press("Enter")
    page.wait_for_function("(before) => document.querySelector('#about-education-logos').swiper.realIndex !== before", arg=e_before)
    assert business.locator(".swiper").evaluate("el => el.swiper.realIndex") == b_after
    about(page, 3)
    for group in (business, education):
        expect(group.locator("[data-about-controls]")).to_be_hidden()
    ctx.close()

    ctx = context(browser, 390, touch=True)
    page = ctx.new_page()
    about(page)
    business = page.locator("#about-business-logos")
    business.scroll_into_view_if_needed()
    box = business.bounding_box()
    touch = ctx.new_cdp_session(page)
    first = business.evaluate("el => el.swiper.realIndex")
    x, y = round(box["x"] + box["width"] * .8), round(box["y"] + box["height"] / 2)
    touch.send("Input.dispatchTouchEvent", {"type": "touchStart", "touchPoints": [{"x": x, "y": y}]})
    for distance in range(35, 210, 35):
        touch.send("Input.dispatchTouchEvent", {"type": "touchMove", "touchPoints": [{"x": x - distance, "y": y}]})
    touch.send("Input.dispatchTouchEvent", {"type": "touchEnd", "touchPoints": []})
    page.wait_for_function("(before) => document.querySelector('#about-business-logos').swiper.realIndex !== before", arg=first)
    assert page.locator("#about-education-logos").evaluate("el => el.swiper.realIndex") == 0
    ctx.close()
    print("PASS: nine widths, editorial recognition, deferred captioned film, modal controls and independent, touch-enabled partner carousels with paged no-JS access.")

    ctx = context(browser, 1440)
    page = ctx.new_page()
    assert page.goto(origin() + "/admin/corporate-profile/preview").url.endswith("/login")
    page.get_by_label("Email").fill("root@phase2b.test")
    page.get_by_label("Password").fill("synthetic-phase2b-browser-password")
    page.get_by_role("button", name="Log in").click()
    page.wait_for_url("**/admin/corporate-profile/preview")
    page.goto(origin() + "/admin/corporate-profile")
    expect(page.get_by_role("heading", name="Corporate Profile", exact=True)).to_be_visible()
    page.wait_for_function("window.tinymce?.get('introduction_content')?.initialized")
    introduction = page.frame_locator("#introduction_content_ifr").locator("body")
    introduction.fill("Browser-tested corporate introduction.")
    expect(page.locator("#introduction_content")).to_have_value(re.compile("Browser-tested corporate introduction[.]"))
    capture(page, "admin-profile.png")
    capture(page, "admin-values.png", "section:has(> .card-body > h2:text-is('Core values'))")
    capture(page, "admin-milestones.png", "section:has(> .card-body > h2:text-is('Corporate milestones'))")
    page.get_by_role("button", name="Add value", exact=True).press("Enter")
    row = page.get_by_role("group", name="Value", exact=True).last
    expect(row.get_by_label("Value title")).to_be_focused()
    row.get_by_label("Value title").fill("New browser fixture value")
    row.get_by_label("Description").fill("Browser-tested value management")
    row.get_by_label("Display order").fill("1")
    row.get_by_label("Show on About Us").check()
    page.get_by_role("button", name="Add milestone", exact=True).press("Enter")
    row = page.get_by_role("group", name="Milestone", exact=True).last
    row.get_by_label("Milestone title").fill("New browser fixture milestone")
    row.get_by_label("Description").fill("Browser-tested milestone management")
    row.get_by_label("Verified date").fill("2025-04")
    row.get_by_label("Show on About Us").check()
    page.get_by_role("button", name="Save and publish profile").click()
    expect(page.get_by_role("status").filter(has_text="Corporate profile saved.")).to_be_visible()
    preview = page.goto(origin() + "/admin/corporate-profile/preview")
    assert "noindex" in preview.headers["x-robots-tag"]
    expect(page.get_by_text("Saved profile preview.", exact=True)).to_be_visible()
    expect(page.get_by_text("Browser-tested corporate introduction.", exact=True)).to_be_visible()
    expect(page.get_by_role("heading", name="New browser fixture value")).to_be_visible()
    expect(page.get_by_role("heading", name="New browser fixture milestone")).to_be_visible()
    preview_trigger = page.get_by_role("button", name="Watch our corporate film")
    preview_trigger.press("Enter")
    expect(page.get_by_role("dialog", name="Corporate film")).to_be_visible()
    page.keyboard.press("Escape")
    expect(preview_trigger).to_be_focused()

    page.goto(origin() + "/admin/employees/create")
    expect(page.get_by_role("heading", name="Create Employee")).to_be_visible()
    capture(page, "employee-create.png")
    page.get_by_label("Name", exact=True).fill("Browser Employee")
    page.get_by_label("Designation", exact=True).fill("Synthetic professional profile")
    expect(page.get_by_label("Show this profile on About Us")).not_to_be_checked()
    page.get_by_role("button", name="Create employee").click()
    page.wait_for_url("**/admin/employees")
    row = page.get_by_role("row").filter(has_text="Browser Employee")
    expect(row).to_contain_text("Hidden")
    row.get_by_role("button", name="Row actions").click()
    row.get_by_role("link", name="Edit employee").click()
    expect(page.get_by_role("heading", name="Edit Employee")).to_be_visible()
    capture(page, "employee-edit.png")
    page.get_by_label("Show this profile on About Us").check()
    page.get_by_role("button", name="Save changes").click()
    page.wait_for_url("**/admin/employees")
    about(page)
    expect(page.get_by_role("heading", name="Browser Employee")).to_be_visible()
    ctx.close()
    browser.close()
    print("PASS: Corporate Profile keyboard entry management, authenticated preview and employee create, edit and visibility.")

    (ARTIFACTS / "about-results.json").write_text(json.dumps(results, indent=2) + "\n")
    for engine in filter(None, os.environ.get("ABOUT_EXTRA_ENGINES", "").split(",")):
        extra = getattr(playwright, engine).launch()
        for width in (390, 1440):
            ctx = context(extra, width)
            page = ctx.new_page()
            about(page)
            expect(page.get_by_role("heading", name="Every milestone. A step forward.")).to_be_visible()
            expect(page.locator(".about-partner-track.swiper-initialized")).to_have_count(2)
            expect(page.locator("video source, video track")).to_have_count(0)
            trigger = page.get_by_role("button", name="Watch our corporate film")
            trigger.press("Enter")
            expect(page.get_by_role("dialog", name="Corporate film")).to_be_visible()
            page.wait_for_function("document.querySelector('video').currentTime > 0.1")
            page.keyboard.press("Escape")
            expect(trigger).to_be_focused()
            expect(page.locator("video")).to_have_js_property("paused", True)
            ctx.close()
        results["engines"].append({"engine": engine, "version": extra.version})
        extra.close()
        print(f"PASS: {engine} at 390 and 1440 px.")

(ARTIFACTS / "about-results.json").write_text(json.dumps(results, indent=2) + "\n")
