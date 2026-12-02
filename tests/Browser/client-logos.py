"""Verify the logo catalogue and upload UI against isolated synthetic CMS fixtures."""

import os
import re
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.environ["APP_URL"]
assert BASE.startswith("http://127.0.0.1:")
OUT = Path(os.environ.get("CLIENT_EVIDENCE", "/tmp/gc-client-logos-evidence"))
OUT.mkdir(parents=True, exist_ok=True)
AXE = os.environ["CLIENT_AXE_PATH"]
WIDTHS = (320, 375, 390, 480, 768, 1024, 1280, 1440, 1920)


def local_only(route):
    route.continue_() if route.request.url.startswith(BASE + "/") else route.abort()


def audit(page, name, selector):
    page.add_script_tag(path=AXE)
    result = page.evaluate("""async selector => {
        const result = await axe.run(selector, { runOnly: { type: 'tag',
            values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] } });
        return {passed: result.passes.length, violations: result.violations.map(v => [v.id, v.nodes.map(n => n.target)])};
    }""", selector)
    assert result["passed"] > 0 and not result["violations"], (name, result)
    print(f"{name} axe passed {result['passed']} rules")


def capture(page, name, full_page=True):
    page.screenshot(path=OUT / f"{name}.jpg", full_page=full_page, quality=75, animations="disabled")


with sync_playwright() as playwright:
    for engine in os.environ.get("CLIENT_ENGINES", "chromium,firefox,webkit").split(","):
        browser = getattr(playwright, engine).launch()
        context = browser.new_context(reduced_motion="reduce")
        context.route("**/*", local_only)
        page = context.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        for width in WIDTHS if engine == "chromium" else (390, 1440):
            page.set_viewport_size({"width": width, "height": 850})
            assert page.goto(BASE + "/services").status == 200
            section = page.locator("[data-client-logos]")
            expect(section.get_by_role("heading", name="Who we have served.")).to_be_visible()
            expect(section.locator(".swiper-initialized")).to_have_count(1)
            slides = section.locator(".swiper-slide-visible")
            expected = 1 if width < 360 else 2 if width < 768 else 3 if width < 1024 else 4 if width < 1280 else 5
            expect(slides).to_have_count(expected)
            assert page.evaluate("document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1")
            expect(section.get_by_role("button", name="Pause client logo autoplay")).to_be_hidden()
            expect(section.locator("li")).to_have_count(24)
            expect(section.get_by_text("Synthetic client 28")).to_have_count(0)
            expect(section.locator(".swiper-slide-active")).to_contain_text("Synthetic client 01")
            section.scroll_into_view_if_needed()
            expect(slides.first.locator("img")).not_to_have_js_property("naturalWidth", 0)
            if width in (390, 1440):
                audit(page, f"{engine} {width} catalogue", "#client-logos")
                section.screenshot(path=OUT / f"{engine}-client-logos-{width}.jpg", quality=75)
            section.get_by_role("button", name="Next client logos").click()
            expect(section.locator(".swiper-slide-active")).to_contain_text("Synthetic client 02")
            section.get_by_role("button", name="Previous client logos").click()
            expect(section.locator(".swiper-slide-active")).to_contain_text("Synthetic client 01")
            print(f"{engine} {width}px displayed {expected} logos")
        page.get_by_role("link", name="More client logos").click()
        expect(page.locator("[data-client-logos] li")).to_have_count(3)
        expect(page.get_by_role("button", name="Next client logos")).to_be_hidden()
        assert not errors, errors
        context.close()

        if engine == "chromium":
            fallback = browser.new_context(java_script_enabled=False, viewport={"width": 390, "height": 844})
            fallback.route("**/*", local_only)
            page = fallback.new_page()
            assert page.goto(BASE + "/services").status == 200
            expect(page.locator("[data-client-track] li")).to_have_count(24)
            expect(page.locator("[data-client-track] li").last).to_be_visible()
            expect(page.locator("[data-client-controls]")).to_be_hidden()
            expect(page.get_by_role("link", name="More client logos")).to_be_visible()
            fallback.close()

            normal = browser.new_context(viewport={"width": 1440, "height": 960})
            normal.route("**/*", local_only)
            page = normal.new_page()
            assert page.goto(BASE + "/services").status == 200
            section = page.locator("[data-client-logos]")
            section.scroll_into_view_if_needed()
            toggle = section.get_by_role("button", name="Pause client logo autoplay")
            expect(toggle).to_be_visible()
            page.wait_for_function("document.querySelector('[data-client-track]').swiper.autoplay.running")
            toggle.click()
            expect(section.get_by_role("button", name="Resume client logo autoplay")).to_be_visible()
            page.wait_for_function("!document.querySelector('[data-client-track]').swiper.autoplay.running")
            section.get_by_role("button", name="Resume client logo autoplay").click()
            page.wait_for_function("!document.querySelector('[data-client-track]').swiper.autoplay.running")
            page.locator("body").press("Tab")
            print("Chromium verified static fallback, autoplay, manual pause and focus pause")

            assert page.goto(BASE + "/login").status == 200
            page.locator('input[name=email]').fill("root@phase2b.test")
            page.locator('input[name=password]').fill("synthetic-phase2b-browser-password")
            page.locator('button[type=submit]').click()
            page.wait_for_url(lambda url: "/dashboard" in url)
            for name, path in [
                ("list", "/admin/clients"),
                ("create", "/admin/clients/create"),
                ("edit", "/admin/clients/1/edit"),
            ]:
                assert page.goto(BASE + path).status == 200
                if name == "list":
                    expect(page.get_by_text("Synthetic client 01")).to_be_visible()
                else:
                    upload = page.locator('input[name="file_path"]')
                    expect(upload).to_have_attribute("aria-describedby", "file_path-help")
                    expect(page.locator("#file_path-help")).to_contain_text("600 × 300 px")
                    audit(page, f"Client {name}", ".admin-editor-form")
                capture(page, f"admin-clients-{name}", full_page=False)

            # Institution and Partner admin directory -> edit or create -> accurate logo upload controls.
            for width in (1440, 390):
                page.set_viewport_size({"width": width, "height": 960})
                for module, label in [("institutions", "Institution"), ("partners", "Partner")]:
                    for action, path in [("list", ""), ("create", "/create"), ("edit", "/1/edit")]:
                        assert page.goto(BASE + f"/admin/{module}{path}").status == 200
                        heading = module.capitalize() if action == "list" else f"{action.capitalize()} {label}"
                        expect(page.get_by_role("heading", level=1, name=heading)).to_be_visible()
                        assert page.evaluate("document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1")
                        if action != "list":
                            upload = page.get_by_label("Upload image")
                            expect(upload).to_have_attribute("accept", ".jpg,.jpeg,.png,.gif")
                            expect(upload).to_have_attribute("aria-describedby", "file_path-help")
                            expect(page.locator("#file_path-help")).to_contain_text("Maximum 2 MB")
                            expect(page.locator("#file_path-help")).to_contain_text("6,000 px per side and 20 megapixels")
                            expect(page.locator("#file_path-help")).to_contain_text("600 × 300 px")
                            if action == "edit":
                                expect(page.locator('input[name="_version"]')).to_have_attribute("value", re.compile("[a-f0-9]{64}"))
                            if action == "create" and width == 1440:
                                with open(Path(os.environ["DB_DATABASE"]).parent / "fixture.png", "rb") as logo:
                                    upload.set_input_files({"name": "preview.png", "mimeType": "image/png", "buffer": logo.read()})
                                expect(page.get_by_alt_text("Selected image preview")).to_be_visible()
                        capture(page, f"admin-{module}-{action}-{width}", full_page=False)
            page.set_viewport_size({"width": 1440, "height": 960})

            assert page.goto(BASE + "/admin/corporate-profile").status == 200
            add = page.locator("[data-profile-rows]").filter(has=page.get_by_role("button", name="Add milestone")).get_by_role("button", name="Add milestone")
            add.click()
            add.click()
            hints = page.locator('[id^="profile-milestones-"][id$="-image-help"]')
            ids = hints.evaluate_all("nodes => nodes.map(n => n.id)")
            assert len(ids) >= 2 and len(ids) == len(set(ids)), ids
            for hint in ids:
                expect(page.locator(f'input[aria-describedby~="{hint}"]')).to_have_count(1)
            upload = page.locator(f'input[aria-describedby~="{ids[-1]}"]')
            with open(Path(os.environ["DB_DATABASE"]).parent / "fixture.png", "rb") as logo:
                upload.set_input_files({"name": "preview.png", "mimeType": "image/png", "buffer": logo.read()})
            expect(page.locator(f'#{ids[-1].removesuffix("-help")}-preview')).to_be_visible()
            upload.scroll_into_view_if_needed()
            capture(page, "admin-corporate-upload-guidance", full_page=False)
            normal.close()

        browser.close()
