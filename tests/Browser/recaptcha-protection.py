import json
import os
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

site = os.environ["CAPTCHA_BROWSER_URL"]
out = Path(os.environ["CAPTCHA_BROWSER_EVIDENCE"])
assert urlparse(site).hostname == "127.0.0.1"
assert os.environ["APP_ENV"] == "testing" and os.environ["MAIL_MAILER"] == "array"
assert os.environ["DB_DATABASE"].startswith("/tmp/gc-phase2b-browser-captcha-")
out.mkdir(parents=True, exist_ok=True)

# Each recording tests the app's loader with a fixture independent of Google and
# contains no live challenge responses or credentials.
provider = """
let count = 0;
window.grecaptcha = {
    ready(callback) { callback(); },
    render(slot, options) {
        const id = count++;
        const frame = document.createElement('iframe');
        frame.title = 'Synthetic security checkbox ' + (id + 1);
        frame.width = options.size === 'compact' ? '164' : '304';
        frame.height = options.size === 'compact' ? '144' : '78';
        frame.style.border = '0';
        frame.src = 'https://www.google.com/recaptcha/api2/anchor?fixture=' + id;
        const response = document.createElement('textarea');
        response.hidden = true;
        response.name = 'g-recaptcha-response';
        slot.append(frame, response);
        return id;
    },
};
"""
frame = """<!doctype html><html lang="en"><title>Synthetic checkbox</title>
<body><label><input type="checkbox">Synthetic verification fixture</label></body></html>"""


def context(browser, width, blocked=False):
    browser_context = browser.new_context(viewport={"width": width, "height": 900})
    requests = []

    def intercept(route):
        url = urlparse(route.request.url)
        if route.request.url.startswith(site + "/"):
            route.continue_()
        elif url.hostname == "www.google.com" and url.path == "/recaptcha/api.js":
            requests.append("provider script")
            if blocked:
                route.abort()
            else:
                route.fulfill(content_type="application/javascript", body=provider)
        elif url.hostname == "www.google.com" and url.path == "/recaptcha/api2/anchor":
            route.fulfill(content_type="text/html", body=frame)
        else:
            route.abort()

    browser_context.route("**/*", intercept)
    return browser_context, requests


def check(page, path):
    response = page.goto(site + path)
    assert response.status == 200
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1")


evidence = {}
with sync_playwright() as playwright:
    for engine in os.getenv("CAPTCHA_BROWSER_ENGINES", "chromium,firefox,webkit").split(","):
        options = {"executable_path": "/usr/bin/chromium"} if engine == "chromium" and Path("/usr/bin/chromium").exists() else {}
        browser = getattr(playwright, engine).launch(**options)
        widths = [390, 1440]
        for width in widths:
            session, requests = context(browser, width)
            page = session.new_page()
            check(page, "/contact-us")
            expect(page.locator("iframe[title^='Synthetic security checkbox']")).to_have_count(1)
            assert requests == ["provider script"]
            expect(page.locator("iframe[title^='Synthetic security checkbox']")).to_have_attribute("width", "164" if width == 390 else "304")

            check(page, "/pages/verification-fixture")
            expect(page.locator("iframe[title^='Synthetic security checkbox']")).to_have_count(2)
            assert requests == ["provider script", "provider script"]
            for form in page.locator("form[data-dynamic-form]").all():
                expect(form.locator("textarea[name='g-recaptcha-response']")).to_have_count(1)

            for path in ("/knowledge-center/verification-article", "/faqs/verification-faq"):
                before = len(requests)
                check(page, path)
                expect(page.locator("iframe[title^='Synthetic security checkbox']")).to_have_count(0)
                assert len(requests) == before
                page.get_by_text("Leave feedback", exact=True).press("Enter")
                expect(page.locator("iframe[title^='Synthetic security checkbox']")).to_have_count(1)
                assert len(requests) == before + 1

            before = len(requests)
            check(page, "/login")
            expect(page.locator(".captcha-field")).to_have_count(0)
            assert len(requests) == before
            check(page, "/forgot-password")
            expect(page.locator("iframe[title^='Synthetic security checkbox']")).to_have_count(1)
            assert len(requests) == before + 1
            session.close()

            blocked_session, _ = context(browser, width, blocked=True)
            page = blocked_session.new_page()
            check(page, "/contact-us")
            expect(page.locator("[data-captcha-status]")).to_contain_text("Security verification could not load.")
            expect(page.locator("[data-captcha-status] a")).to_have_attribute("href", "mailto:browser%40example.test")
            blocked_session.close()
            print(f"PASS: {engine} at {width}px, scoped widgets, deferred feedback and provider failure", flush=True)
        evidence[engine] = {"version": browser.version, "widths": widths}
        browser.close()
(out / "recaptcha-cross-browser.json").write_text(json.dumps(evidence, indent=2) + "\n")
