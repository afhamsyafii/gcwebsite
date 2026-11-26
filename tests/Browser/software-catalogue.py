"""Verify the rendered Software Solutions catalogue on isolated synthetic CMS data."""
import json
import os
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

ORIGIN = os.environ["APP_URL"]
ARTIFACTS = Path(os.environ.get("SOFTWARE_ARTIFACTS", "/tmp/gc-software-evidence"))
FONT_FIXTURES = os.environ.get("SOFTWARE_FONT_FIXTURES")
AXE = os.environ.get("SOFTWARE_AXE_PATH")
WIDTHS = (320, 375, 390, 480, 768, 1024, 1280, 1440, 1920)
assert urlparse(ORIGIN).hostname == "127.0.0.1"
assert os.environ["APP_ENV"] == "testing" and os.environ["DB_CONNECTION"] == "sqlite"
assert os.environ["DB_DATABASE"].startswith("/tmp/gc-software-catalogue-")
assert os.environ["MAIL_MAILER"] == "array" and os.environ["QUEUE_CONNECTION"] == "database"
ARTIFACTS.mkdir(parents=True, exist_ok=True)

results = {"responsive": [], "accessibility": []}
page_errors = []
local_failures = []


def open_context(browser, width, javascript=True):
    ctx = browser.new_context(viewport={"width": width, "height": 1000},
                              reduced_motion="reduce", java_script_enabled=javascript)
    def handle(route):
        url = urlparse(route.request.url)
        if route.request.url.startswith(ORIGIN + "/"):
            route.continue_()
        elif FONT_FIXTURES and url.hostname == "fonts.googleapis.com":
            route.fulfill(path=Path(FONT_FIXTURES) / "fonts.css", content_type="text/css")
        elif FONT_FIXTURES and url.hostname == "fonts.gstatic.com":
            font = Path(FONT_FIXTURES) / Path(url.path).name
            if font.is_file():
                route.fulfill(path=font, content_type="font/woff2", headers={"Access-Control-Allow-Origin": "*"})
            else:
                route.abort()
        else:
            route.abort()
    ctx.route("**/*", handle)
    if javascript:
        ctx.add_init_script("""
            window.softwareVitals = {lcp: 0, cls: 0};
            new PerformanceObserver(list => {
                for (const entry of list.getEntries()) softwareVitals.lcp = entry.startTime;
            }).observe({type: 'largest-contentful-paint', buffered: true});
            let shifts = [];
            new PerformanceObserver(list => {
                for (const entry of list.getEntries()) {
                    if (entry.hadRecentInput) continue;
                    if (shifts.length && (entry.startTime - shifts[0].startTime >= 5000
                        || entry.startTime - shifts.at(-1).startTime >= 1000)) shifts = [];
                    shifts.push(entry);
                    softwareVitals.cls = Math.max(softwareVitals.cls, shifts.reduce((sum, value) => sum + value.value, 0));
                }
            }).observe({type: 'layout-shift', buffered: true});
        """)
    return ctx


def load_catalogue(page):
    page.on("pageerror", lambda error: page_errors.append(str(error)))
    page.on("response", lambda response: local_failures.append(response.url) if
            response.url.startswith(ORIGIN + "/") and response.status >= 400 else None)
    response = page.goto(ORIGIN + "/software-solutions", wait_until="load")
    assert response and response.status == 200
    assert page.title() == "Software Solutions | Gold-Cheers"
    expect(page.get_by_role("heading", level=1)).to_have_text("Smarter software. Better business.")
    expect(page.get_by_role("navigation", name="Breadcrumb")).to_be_visible()
    expect(page.get_by_role("link", name="Contact Our Team")).to_have_count(1)
    expect(page.locator("details[open]")).to_have_count(0)
    expect(page.get_by_text("Internal archive", exact=True)).to_have_count(0)


def assert_fits(page):
    assert page.evaluate("document.documentElement.scrollWidth - window.innerWidth") <= 1


def snapshot(page, name):
    page.evaluate("""async () => {
        if (document.fonts) await document.fonts.ready;
        for (const image of document.querySelectorAll('.software-card img')) image.loading = 'eager';
        await Promise.allSettled([...document.querySelectorAll('.software-card img')].map(image => image.decode()));
    }""")
    page.screenshot(path=ARTIFACTS / name, full_page=True, animations="disabled")


def audit(page, label):
    if not AXE:
        return
    page.add_script_tag(path=AXE)
    data = page.evaluate("""async () => {
        const result = await axe.run(document, {
            runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']},
        });
        return {
            version: axe.version, passed: result.passes.length,
            violations: result.violations.map(r => ({id: r.id, targets: r.nodes.map(n => n.target)})),
            incomplete: result.incomplete.map(r => ({id: r.id, count: r.nodes.length})),
        };
    }""")
    results["accessibility"].append({"state": label, **data})
    assert not data["violations"], data["violations"]


with sync_playwright() as playwright:
    chromium = Path("/usr/bin/chromium")
    browser = playwright.chromium.launch(executable_path=str(chromium) if chromium.is_file() else None)
    results["chromium"] = browser.version

    for width in WIDTHS:
        ctx = open_context(browser, width)
        page = ctx.new_page()
        load_catalogue(page)
        expect(page.get_by_role("status")).to_have_text("4 solutions")
        search = page.get_by_role("searchbox", name="Search software solutions")
        expect(search).to_be_visible()
        first = page.get_by_role("article", name="LedgerWorks")
        assert_fits(page)
        visual = first.locator(".software-card__logo").bounding_box()
        content = first.locator(".software-card__content").bounding_box()
        if width < 768:
            assert visual["y"] + visual["height"] <= content["y"] + 1
        else:
            assert visual["x"] + visual["width"] <= content["x"] + 1
            assert .30 <= visual["width"] / (visual["width"] + content["width"]) <= .35
        expect(first.locator(".software-card__logo img")).to_have_js_property("naturalWidth", 160)
        if width in (390, 1440):
            page.wait_for_function("softwareVitals.lcp > 0")
            page.wait_for_timeout(600)
            results.setdefault("lab_navigation", {})[width] = page.evaluate("softwareVitals")
            snapshot(page, f"software-{width}.png")
            audit(page, f"{width} px, collapsed")

        ledger = first.locator("summary")
        ledger.press("Enter")
        expect(first.get_by_role("heading", name="Growth")).to_be_visible()
        expect(first.get_by_text("RM 149.00", exact=True)).to_be_visible()
        assert_fits(page)
        plans = first.locator(".software-plan").all()
        boxes = [plan.bounding_box() for plan in plans]
        assert len(boxes) == 3
        if width <= 480:
            assert len({round(box["x"]) for box in boxes}) == 1
            assert len({round(box["y"]) for box in boxes}) == 3
        elif width >= 1024:
            assert len({round(box["y"]) for box in boxes}) == 1
            assert len({round(box["height"]) for box in boxes}) == 1
        if width == 1440:
            audit(page, "1440 px, expanded pricing")
            first.screenshot(path=ARTIFACTS / "software-pricing-1440.png", animations="disabled")
        results["responsive"].append(width)

        ledger.press("Space")
        expect(first.get_by_role("heading", name="Growth")).to_be_hidden()
        ctx.close()

    print("PASS: nine viewport widths, stacked mobile cards, horizontal desktop layout, and aligned pricing.")

    ctx = open_context(browser, 1440)
    page = ctx.new_page()
    load_catalogue(page)
    explore = page.get_by_role("link", name="Explore Solutions")
    explore.press("Enter")
    expect(page).to_have_url(ORIGIN + "/software-solutions#software-products")
    search = page.get_by_role("searchbox", name="Search software solutions")
    search.focus()
    assert search.evaluate("el => el.matches(':focus-visible') && getComputedStyle(el).outlineWidth === '2px'")
    search.fill("LedgerWorks")
    expect(page.get_by_role("status")).to_have_text("1 solution")
    search.fill("  AUDIT   EXPORTS  ")
    expect(page.get_by_role("article", name="LedgerWorks")).to_be_visible()
    expect(page.locator(".software-card:visible")).to_have_count(1)
    search.fill("month-end reconciliation")
    expect(page.get_by_role("status")).to_have_text("1 solution")
    search.fill("education")
    expect(page.get_by_role("article", name="Campus Desk")).to_be_visible()
    expect(page.get_by_role("status")).to_have_text("1 solution")
    education = page.get_by_role("button", name="Education", exact=True)
    education.press("Enter")
    expect(education).to_have_attribute("aria-pressed", "true")
    search.fill("Audit exports")
    expect(page.get_by_role("status")).to_have_text("0 solutions")
    expect(page.get_by_role("heading", name="No solutions match your search.")).to_be_visible()
    snapshot(page, "software-search-empty.png")
    page.get_by_role("button", name="Clear filters").press("Enter")
    expect(search).to_be_focused()
    expect(search).to_have_value("")
    expect(page.get_by_role("button", name="All Products")).to_have_attribute("aria-pressed", "true")
    expect(page.get_by_role("status")).to_have_text("4 solutions")
    ai = page.get_by_role("button", name="Artificial Intelligence", exact=True)
    ai.press("Space")
    expect(page.get_by_role("article", name="Signal Assist")).to_be_visible()
    expect(page.get_by_role("status")).to_have_text("1 solution")
    snapshot(page, "software-filter-1440.png")
    assert page.locator(".software-button").first.evaluate("el => getComputedStyle(el).transitionDuration === '0s'")
    assert page.get_by_role("article", name="Signal Assist").locator(".software-card__content a").get_attribute("rel") == "noopener noreferrer"
    page.get_by_role("button", name="Education", exact=True).click()
    campus = page.get_by_role("article", name="Campus Desk")
    expect(campus.get_by_role("link", name="Enquire Now", exact=False)).to_have_attribute("href", ORIGIN + "/contact-us#contact")
    expect(campus.locator("img")).not_to_have_js_property("naturalWidth", 0)
    campus.locator("summary").press("Enter")
    expect(campus.get_by_role("link", name="Enquire About Pricing", exact=False)).to_be_visible()
    expect(page.get_by_text("Hidden category", exact=True)).to_have_count(0)
    expect(page.get_by_text("Retired plan", exact=True)).to_have_count(0)
    ctx.close()
    print("PASS: name, category, description and feature search, combined filtering, count, reset and secure links.")

    ctx = open_context(browser, 390, javascript=False)
    page = ctx.new_page()
    load_catalogue(page)
    expect(page.locator(".software-card:visible")).to_have_count(4)
    expect(page.locator("[data-software-controls]")).to_be_hidden()
    first = page.get_by_role("article", name="LedgerWorks")
    first.locator("summary").press("Enter")
    expect(first.get_by_text("RM 1,790.00")).to_be_visible()
    expect(first.get_by_text("Most Popular")).to_be_visible()
    assert_fits(page)
    assert not page_errors and not local_failures, (page_errors, local_failures)
    ctx.close()
    print("PASS: native details and pricing with JavaScript disabled, reduced motion, and clean local network/JS.")

    results["page_errors"] = page_errors
    results["local_http_errors"] = local_failures
    (ARTIFACTS / "software-results.json").write_text(json.dumps(results, indent=2) + "\n")
    browser.close()
