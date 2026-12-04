"""Browser acceptance for the redesigned admin shell with synthetic fixtures."""
import base64
import os
import re
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright


BASE = os.environ.get("STAFF_UI_BASE_URL", "http://127.0.0.1:8778")
ARTIFACTS = Path(os.environ.get("STAFF_UI_ARTIFACTS", "/tmp/gc-phase2b-ui-evidence")) / "admin-redesign"
assert urlparse(BASE).hostname == "127.0.0.1"
assert os.environ.get("APP_ENV") == "testing"
assert os.environ.get("DB_CONNECTION") == "sqlite"
assert os.environ.get("DB_DATABASE", "").startswith("/tmp/gc-phase2b-browser-admin-")
assert os.environ.get("MAIL_MAILER") == "array"
assert os.environ.get("QUEUE_CONNECTION") == "database"
ARTIFACTS.mkdir(parents=True, exist_ok=True)

SCREENS = {
    "staff-users": "/admin/users",
    "staff-create": "/admin/users/create",
    "staff-edit": "/admin/users/2/edit",
    "insight-editor": "/admin/insights/1/edit",
    "knowledge-list": "/admin/knowledge/articles",
    "knowledge-editor": "/admin/knowledge/articles/1/edit",
    "forms": "/admin/forms",
    "form-builder": "/admin/forms/create",
    "applications": "/admin/applications",
    "application-detail": "/admin/applications/1",
    "company": "/admin/company-setting",
    "seo": "/admin/seo",
}

ADDITIONAL_ROUTES = [
    "/admin/pages", "/admin/pages/create", "/admin/page-groups", "/admin/insights", "/admin/insights/create",
    "/admin/categories", "/admin/tags", "/admin/knowledge/categories", "/admin/knowledge/categories/1/edit",
    "/admin/knowledge/feedback", "/admin/faqs", "/admin/faqs/1/edit", "/admin/insights/1/read",
    "/admin/services", "/admin/services/create", "/admin/services/1/edit", "/admin/products",
    "/admin/products/create", "/admin/products/1/edit", "/admin/products/1/pricing",
    "/admin/partners", "/admin/partners/create", "/admin/partners/1/edit",
    "/admin/clients", "/admin/clients/create", "/admin/clients/1/edit",
    "/admin/employees", "/admin/employees/create", "/admin/employees/1/edit",
    "/admin/institutions", "/admin/institutions/create", "/admin/institutions/1/edit",
    "/admin/contacts", "/admin/contacts/1", "/admin/form-submissions", "/admin/recaptcha",
    "/admin/careers", "/admin/careers/create", "/admin/careers/1", "/admin/careers/1/edit",
    "/admin/applications/1/edit", "/admin/menus", "/admin/menus/create", "/admin/menus/1/edit",
    "/admin/menus/1/items", "/admin/menus/1/items/create", "/admin/menu-items/1/edit",
    "/admin/seo/settings", "/admin/users/overview", "/admin/users/invitations", "/admin/users/2",
    "/admin/users/2/activity", "/admin/access/users", "/admin/access/roles", "/admin/access/roles/create",
    "/admin/access/roles/2/edit", "/admin/access/users/2/roles", "/admin/access/audit",
    "/admin/profile", "/account/security", "/notifications",
]


def new_context(browser):
    context = browser.new_context(viewport={"width": 1440, "height": 1000}, reduced_motion="reduce")
    context.route("**/*", lambda route: route.continue_() if route.request.url.startswith(BASE + "/") else route.abort())
    return context


def sign_in(context, email="root@phase2b.test"):
    page = context.new_page()
    page.goto(BASE + "/login")
    page.get_by_label("Email address", exact=True).fill(email)
    page.get_by_label("Password", exact=True).fill("synthetic-phase2b-browser-password")
    page.get_by_role("button", name="Sign in", exact=True).click()
    page.wait_for_url("**/dashboard")
    return page


def show(page, path):
    response = page.goto(BASE + path)
    assert response.status == 200, (path, response.status)
    expect(page.locator("main > .admin-page-heading h1")).to_have_count(1)
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), (path, page.viewport_size)
    return page


def capture(page, name):
    page.screenshot(path=ARTIFACTS / (name + ".png"), animations="disabled")


def check_taxonomy(page):
    console_errors = []
    def log_console(message):
        source = message.location.get("url", "")
        if message.type == "error" and source.startswith(BASE):
            console_errors.append((source, message.text))
    page.on("console", log_console)
    for width in (1440, 390):
        page.set_viewport_size({"width": width, "height": 900})
        for module, singular, duplicate in (("categories", "Category", "Blog"), ("tags", "Tag", "Synthetic Tag")):
            heading = "Insight Categories" if module == "categories" else "Insight Tags"
            path = "/admin/" + module
            show(page, path)
            expect(page.get_by_role("heading", name=heading)).to_be_visible()
            page.get_by_role("button", name="Add " + singular).click()
            add = page.get_by_role("dialog", name="Add " + singular)
            name = f"Synthetic {singular} {width}"
            add.get_by_label(singular + " name").fill(name)
            add.get_by_role("button", name="Save").click()
            row = page.get_by_role("row").filter(has=page.get_by_role("rowheader", name=name, exact=True))
            expect(row).to_be_visible()
            row.get_by_role("button", name="Edit").click()
            edit = page.get_by_role("dialog", name="Edit " + singular)
            field = edit.get_by_label(singular + " name")
            expect(field).to_have_value(name)
            field.fill(duplicate)
            edit.get_by_role("button", name="Save").click()
            expect(edit).to_be_visible()
            expect(field).to_have_value(duplicate)
            expect(field).to_have_attribute("aria-invalid", "true")
            expect(edit.get_by_text("This name is already in use.")).to_be_visible()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), (path, width)
            if module == "tags" and width == 390:
                capture(page, "taxonomy-tags-390-validation")
            field.fill(name + " updated")
            edit.get_by_role("button", name="Save").click()
            updated = page.get_by_role("row").filter(has=page.get_by_role("rowheader", name=name + " updated", exact=True))
            expect(updated).to_be_visible()
            if module == "categories" and width == 1440:
                capture(page, "taxonomy-categories-1440")
            item_id = updated.get_attribute("id").removeprefix("taxonomy-record-")
            show(page, f"{path}/{item_id}/edit")
            expect(page.get_by_label(singular + " name")).to_have_value(name + " updated")
            show(page, path)
            page.once("dialog", lambda dialog: dialog.accept())
            updated.get_by_role("button", name="Delete").click()
            expect(updated).to_have_count(0)
    assert not console_errors, console_errors
    page.remove_listener("console", log_console)
    page.set_viewport_size({"width": 1440, "height": 1000})
    print("PASS: Category and Tag list, modal creation, duplicate feedback, edit, direct edit route and deletion at 1440px and 390px.")


with sync_playwright() as playwright:
    system_chromium = Path("/usr/bin/chromium")
    browser = playwright.chromium.launch(executable_path=str(system_chromium) if system_chromium.is_file() else None)
    page = sign_in(new_context(browser))
    errors = []
    page.on("pageerror", lambda error: errors.append((urlparse(page.url).path, str(error))))
    show(page, "/admin/dashboard")
    expect(page.get_by_role("heading", name="Dashboard", exact=True)).to_be_visible()
    expect(page.locator("#admin-sidebar [aria-current=page]")).to_have_text("Dashboard")
    expect(page.locator(".admin-stat-card").filter(has_text="Page views today")).to_be_visible()
    expect(page.locator(".apexcharts-canvas")).to_be_visible()
    expect(page.get_by_role("link", name="Create Insight", exact=True)).to_be_visible()
    capture(page, "dashboard-desktop")

    page.get_by_role("button", name="Collapse navigation").click()
    expect(page.get_by_role("button", name="Expand navigation")).to_have_attribute("aria-expanded", "false")
    capture(page, "sidebar-collapsed")
    page.reload()
    expect(page.get_by_role("button", name="Expand navigation")).to_be_visible()
    page.locator("#admin-sidebar summary").filter(has_text="Content Management").press("Enter")
    expect(page.locator("#admin-sidebar details[open]").filter(has_text="Content Management")).to_have_count(1)
    capture(page, "sidebar-expanded")
    page.get_by_role("link", name="Custom Pages", exact=True).click()
    expect(page.locator("#admin-sidebar [aria-current=page]")).to_have_text("Custom Pages")
    expect(page.locator("#admin-sidebar details[open]")).to_contain_text("Content Management")

    show(page, "/admin/dashboard")
    page.get_by_label("Page-view date range").select_option("30d")
    page.locator("form").filter(has=page.get_by_label("Page-view date range")).get_by_role("button", name="Apply").click()
    page.wait_for_url("**/admin/dashboard?period=30d")
    expect(page.get_by_label("Page-view date range")).to_have_value("30d")
    page.get_by_role("button", name="Notifications, 3 unread").click()
    expect(page.get_by_role("link", name="View all notifications")).to_be_visible()
    page.keyboard.press("Escape")
    page.get_by_role("button", name="Account menu").click()
    expect(page.get_by_role("link", name="My Profile")).to_be_visible()
    page.keyboard.press("Escape")
    apex_assets = "**/vendor/apexcharts/apexcharts.min.js"
    page.route(apex_assets, lambda route: route.abort())
    show(page, "/admin/dashboard")
    expect(page.locator(".admin-chart-data")).to_have_attribute("open", "")
    expect(page.get_by_role("table").filter(has_text="Page views")).to_be_visible()
    page.unroute(apex_assets)
    print("PASS: active navigation, keyboard rail, persisted state, dashboard periods, chart fallback and header menus.")

    for width in (1440, 1024, 768, 390, 360):
        page.set_viewport_size({"width": width, "height": 900})
        show(page, "/admin/dashboard")
        if width in (390, 360):
            capture(page, f"dashboard-{width}")
        if width < 992:
            trigger = page.get_by_role("button", name="Open navigation")
            trigger.press("Enter")
            expect(page.get_by_role("button", name="Close navigation")).to_be_visible()
            page.keyboard.press("Escape")
            expect(trigger).to_be_focused()

    page.set_viewport_size({"width": 1440, "height": 1000})
    for name, path in SCREENS.items():
        show(page, path)
        if name == "insight-editor":
            editor = page.locator(".note-editable[contenteditable=true]")
            expect(editor).to_be_visible()
            expect(editor).to_contain_text("Synthetic editorial example")
            editor.press("End")
            editor.press_sequentially(" Local editor evidence.")
            expect(page.locator("#content")).to_have_value(re.compile(r"Local editor evidence"))
        elif name == "knowledge-editor":
            expect(page.locator("#content_ifr")).to_be_visible()
        capture(page, name)
    for path in ADDITIONAL_ROUTES:
        show(page, path)

    page.set_viewport_size({"width": 360, "height": 850})
    for name in ("staff-users", "form-builder", "application-detail", "company", "seo"):
        show(page, SCREENS[name])
        capture(page, f"{name}-360")
    print(f"PASS: {len(SCREENS) + len(ADDITIONAL_ROUTES)} module destinations render, editors initialize, and representative screens fit five viewport sizes.")

    page.set_viewport_size({"width": 1440, "height": 1000})
    show(page, "/admin/categories")
    page.get_by_role("button", name="Add Category").click()
    dialog = page.get_by_role("dialog", name="Add Category")
    expect(dialog).to_be_visible()
    expect(dialog).to_be_focused()
    page.keyboard.press("Escape")
    expect(page.get_by_role("button", name="Add Category")).to_be_focused()
    show(page, "/admin/partners")
    page.get_by_role("button", name="Row actions").click()
    expect(page.get_by_role("link", name="Edit partner")).to_be_visible()
    page.get_by_role("link", name="Edit partner").click()
    expect(page.get_by_role("heading", name="Edit Partner")).to_be_visible()
    show(page, "/admin/tags")
    page.get_by_role("button", name="Add Tag").click()
    page.get_by_label("Tag name").fill("Synthetic Tag")
    page.get_by_role("button", name="Save", exact=True).click()
    expect(page.get_by_role("status")).to_have_text("Tag created successfully.")
    expect(page.get_by_role("rowheader", name="Synthetic Tag")).to_be_visible()
    check_taxonomy(page)
    show(page, "/admin/users")
    assert page.locator("nav[aria-label=Pagination]").count() or page.locator(".pagination").count()
    show(page, "/admin/company-setting")
    logo = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aS1sAAAAASUVORK5CYII=")
    page.get_by_label("Logo", exact=True).set_input_files({"name": "test.png", "mimeType": "image/png", "buffer": logo})
    expect(page.get_by_alt_text("Selected image preview")).to_be_visible()
    page.locator("#company-company_name").fill("")
    page.locator("form[data-company-profile]").evaluate("(form) => form.noValidate = true")
    page.get_by_role("button", name="Save", exact=True).click()
    expect(page.locator("#company-company_name")).to_have_attribute("aria-invalid", "true")
    expect(page.locator("#company-company_name-error")).to_be_visible()
    assert not errors, errors
    print("PASS: keyboard modal, pagination, local image preview and associated validation errors.")

    limited = sign_in(new_context(browser), "dashboard-reviewer@phase2b.test")
    expect(limited.get_by_role("heading", name="Page-view trends")).to_have_count(0)
    expect(limited.get_by_role("link", name="Create Insight")).to_have_count(0)
    expect(limited.get_by_role("button", name="Notifications")).to_have_count(0)
    assert limited.goto(BASE + "/admin/applications").status == 403
    show(limited, "/admin/dashboard")
    limited.get_by_role("button", name="Account menu").click()
    limited.get_by_role("button", name="Sign Out").click()
    limited.wait_for_url(BASE + "/")
    assert limited.goto(BASE + "/admin/dashboard").url.endswith("/login")
    print("PASS: dashboard-only account omits protected data and links, direct access is denied, and logout ends the session.")
    browser.close()
