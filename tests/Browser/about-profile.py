"""About Us public and editor checks using loopback-only synthetic records."""
import json
import os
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
results = {"widths": [], "accessibility": [], "engines": []}


def origin(offset=0):
    return f"http://127.0.0.1:{PORT + offset}"


def context(browser, width, javascript=True):
    ctx = browser.new_context(viewport={"width": width, "height": 950}, reduced_motion="reduce",
                              java_script_enabled=javascript)
    def route_request(route):
        url = urlparse(route.request.url)
        if url.hostname == "127.0.0.1" and url.port in range(PORT, PORT + 4):
            route.continue_()
        elif FONTS and url.hostname == "fonts.googleapis.com":
            route.fulfill(path=Path(FONTS) / "fonts.css", content_type="text/css")
        elif FONTS and url.hostname == "fonts.gstatic.com" and (file := Path(FONTS) / Path(url.path).name).is_file():
            route.fulfill(path=file, content_type="font/woff2", headers={"Access-Control-Allow-Origin": "*"})
        else:
            route.abort()
    ctx.route("**/*", route_request)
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
        page.locator(selector).screenshot(path=ARTIFACTS / name, animations="disabled")
    else:
        page.screenshot(path=ARTIFACTS / name, full_page=True, animations="disabled")


def audit(page, width):
    if not AXE:
        return
    page.add_script_tag(path=AXE)
    data = page.evaluate("""async () => {
        const result = await axe.run('.about-editorial', { runOnly: {
            type: 'tag', values: ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']
        } });
        return { version: axe.version, passed: result.passes.length,
            violations: result.violations.map(x => ({id:x.id, nodes:x.nodes.map(n=>n.target)})),
            incomplete: result.incomplete.map(x => ({id:x.id, nodes:x.nodes.map(n=>n.target)})) };
    }""")
    results["accessibility"].append({"width": width, **data})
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
        expect(page.locator(".about-partners > li")).to_have_count(8)
        expect(page.locator(".about-people > li")).to_have_count(4)
        expect(page.get_by_text("Hidden fixture milestone", exact=True)).to_have_count(0)
        expect(page.get_by_text("Hidden employee fixture", exact=True)).to_have_count(0)
        expect(page.locator(".about-person-link")).to_have_count(1)
        assert page.locator(".about-person-link").get_attribute("rel") == "noopener noreferrer"
        for precision in ("2012", "2017-06", "2024-08-28"):
            expect(page.locator(f".about-timeline time[datetime='{precision}']")).to_have_count(1)
        if width in (390, 1440):
            capture(page, f"about-{width}.png")
            audit(page, width)
        if width == 1440:
            for name, selector in {
                "hero": ".about-hero", "purpose": ".about-purpose-grid", "timeline": ".about-timeline",
                "recognition": "section[aria-labelledby='about-recognition']",
                "partners": "section[aria-labelledby='about-partnerships']",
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
    capture(page, "optional-vision-only.png")
    about(page, 2)
    expect(page.locator(".about-awards, .about-partners, .about-people, .about-timeline")).to_have_count(0)
    capture(page, "optional-empty.png")
    ctx.close()

    ctx = context(browser, 1440)
    page = ctx.new_page()
    requests = []
    page.on("request", lambda request: requests.append(request.url) if request.url.endswith((".mp4", ".webm")) else None)
    about(page, 3)
    film = page.locator("video")
    expect(film).to_have_js_property("controls", True)
    expect(film).to_have_js_property("paused", True)
    expect(film).to_have_attribute("preload", "none")
    expect(film.locator("track")).to_have_attribute("kind", "captions")
    assert not requests, requests
    page.get_by_text("Read the transcript", exact=True).press("Enter")
    expect(page.get_by_text("Synthetic transcript for browser verification.")).to_be_visible()
    assert page.request.get(origin(3) + "/about-us/captions.vtt").ok
    film.evaluate("(element) => element.play()")
    page.wait_for_function("document.querySelector('video').currentTime > 0.1")
    assert requests
    film.evaluate("(element) => element.pause()")
    ctx.close()
    print("PASS: nine viewport widths, optional states without JS, keyboard focus, static partner grids and deferred captioned playback.")

    ctx = context(browser, 1440)
    page = ctx.new_page()
    assert page.goto(origin() + "/admin/corporate-profile/preview").url.endswith("/login")
    page.get_by_label("Email").fill("root@phase2b.test")
    page.get_by_label("Password").fill("synthetic-phase2b-browser-password")
    page.get_by_role("button", name="Log in").click()
    page.wait_for_url("**/admin/corporate-profile/preview")
    page.goto(origin() + "/admin/corporate-profile")
    expect(page.get_by_role("heading", name="Corporate Profile", exact=True)).to_be_visible()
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
    expect(page.get_by_role("heading", name="New browser fixture value")).to_be_visible()
    expect(page.get_by_role("heading", name="New browser fixture milestone")).to_be_visible()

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
            ctx.close()
        results["engines"].append({"engine": engine, "version": extra.version})
        extra.close()
        print(f"PASS: {engine} at 390 and 1440 px.")

(ARTIFACTS / "about-results.json").write_text(json.dumps(results, indent=2) + "\n")
