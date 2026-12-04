"""Verify the Business Services catalogue, enquiry and CMS in a synthetic environment."""

import json
import os
import sqlite3
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get('STAFF_UI_BASE_URL', 'http://127.0.0.1:8778')
DATABASE = os.environ.get('DB_DATABASE', '')
assert os.environ.get('APP_ENV') == 'testing' and os.environ.get('MAIL_MAILER') == 'array'
assert os.environ.get('DB_CONNECTION') == 'sqlite' and DATABASE.startswith('/tmp/gc-phase2b-browser-')
assert urlparse(BASE).hostname == '127.0.0.1'
OUT = Path(os.environ.get('STAFF_UI_ARTIFACTS', '/tmp/gc-phase2b-ui-evidence')) / 'business-services'
OUT.mkdir(parents=True, exist_ok=True)
ENGINE = os.environ.get('BUSINESS_SERVICES_ENGINE', 'chromium')
WIDTHS = (320, 375, 390, 480, 768, 1024, 1280, 1440, 1920)
DETAIL = '/services/software-development'
results = []


def local_only(route):
    route.continue_() if route.request.url.startswith(BASE + '/') else route.abort()


def capture(page, name, full_page=True):
    for image in page.locator('.bs-card img[loading=lazy]').all():
        image.scroll_into_view_if_needed()
        expect(image).not_to_have_js_property('naturalWidth', 0)
    page.evaluate('window.scrollTo(0, 0)')
    page.screenshot(path=OUT / f'{ENGINE}-{name}.png', full_page=full_page)


def viewport(page, width):
    page.set_viewport_size({'width': width, 'height': 900 if width > 700 else 844})


def inspect(page, path, width):
    viewport(page, width)
    assert page.goto(BASE + path).status == 200
    assert page.title()
    expect(page.locator('#header')).to_be_visible()
    expect(page.locator('#footer')).to_be_visible()
    expect(page.get_by_role('heading', level=1)).to_have_count(1)
    expect(page.get_by_role('navigation', name='Breadcrumb')).to_be_visible()
    assert page.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1')
    assert page.locator('.bs-hero-image img').evaluate('(img) => img.complete && img.naturalWidth > 0')


with sync_playwright() as p:
    options = {'executable_path': '/usr/bin/chromium'} if ENGINE == 'chromium' and Path('/usr/bin/chromium').exists() else {}
    browser = getattr(p, ENGINE).launch(**options)
    context = browser.new_context(reduced_motion='reduce')
    context.route('**/*', local_only)
    failures = []
    context.on('page', lambda tab: tab.on('pageerror', lambda error: failures.append(str(error))))
    context.on('response', lambda response: failures.append(urlparse(response.url).path) if (
        response.status >= 400 and response.url.startswith(BASE + '/') and response.request.resource_type != 'document'
    ) else None)
    visitor = context.new_page()

    for width in WIDTHS:
        inspect(visitor, '/services', width)
        expect(visitor.locator('.bs-card')).to_have_count(4)
        columns = visitor.locator('.bs-catalogue').evaluate("(grid) => getComputedStyle(grid).gridTemplateColumns.split(' ').length")
        assert columns == (1 if width < 700 else 2 if width <= 1080 else 3), (width, columns)
        if width in (390, 1440):
            capture(visitor, f'catalogue-{width}')
        inspect(visitor, DETAIL, width)
        expect(visitor.locator('#overview table')).to_be_visible()
        expect(visitor.locator('#capabilities li')).to_have_count(4)
        expect(visitor.locator('#benefits li')).to_have_count(3)
        expect(visitor.locator('#approach li')).to_have_count(4)
        expect(visitor.get_by_text('Synthetic draft FAQ')).to_have_count(0)
        if width in (390, 1440):
            capture(visitor, f'detail-{width}')
    results.append(f'Catalogue and detail passed semantic and layout checks at {list(WIDTHS)}.')

    inspect(visitor, '/services/digital-enablement', 390)
    expect(visitor.get_by_role('heading', level=1)).to_contain_text('Cross-Functional Teams')
    expect(visitor.locator('#capabilities, #benefits, #approach, #service-faqs')).to_have_count(0)
    assert '/img/services/cover-fallback-800.webp' in visitor.locator('.bs-hero-image img').get_attribute('src')
    capture(visitor, 'no-optional-sections-390')

    public = browser.new_context(java_script_enabled=False, reduced_motion='reduce', viewport={'width': 390, 'height': 844})
    public.route('**/*', local_only)
    no_js = public.new_page()
    assert no_js.goto(BASE + '/services').status == 200
    no_js.get_by_role('link', name='Explore Service: Software Development').press('Enter')
    no_js.wait_for_url('**/services/software-development')
    disclosure = no_js.locator('#service-faqs summary')
    disclosure.press('Enter')
    expect(no_js.get_by_text('A short description of the workflow', exact=False)).to_be_visible()
    no_js.locator('.bs-detail-hero').get_by_role('link', name='Request a Quote').press('Enter')
    assert no_js.url.endswith('#service-form')
    expect(no_js.locator('#service-form')).to_be_in_viewport()
    expect(no_js.get_by_role('button', name='Submit Request')).to_be_visible()
    public.close()
    results.append('Keyboard discovery, native FAQ disclosure and quote navigation worked with JavaScript disabled.')

    inspect(visitor, DETAIL, 1440)
    hero_quote = visitor.locator('.bs-detail-hero').get_by_role('link', name='Request a Quote')
    visitor.keyboard.press('Tab')
    hero_quote.focus()
    assert hero_quote.evaluate('(link) => getComputedStyle(link).outlineStyle') == 'solid'
    hero_quote.press('Enter')
    expect(visitor.locator('#service-form')).to_be_in_viewport()
    visitor.locator('#service-form').screenshot(path=OUT / f'{ENGINE}-quotation.png')
    full_name = visitor.get_by_label('Full name', exact=True)
    email = visitor.get_by_label('Email address', exact=True)
    full_name.fill('Synthetic request')
    email.fill('invalid-email')
    visitor.get_by_label('Phone number', exact=True).fill('0000000000')
    visitor.get_by_label('Project requirements', exact=True).fill('Synthetic project requirements.')
    form = visitor.locator('form[data-website-message]')
    form.evaluate('(form) => form.noValidate = true')
    visitor.get_by_role('button', name='Submit Request').click()
    expect(email).to_have_attribute('aria-invalid', 'true')
    expect(email).to_have_attribute('aria-describedby', 'quote-email-error')
    expect(full_name).to_have_value('Synthetic request')
    expect(visitor.locator('[data-quote-feedback]')).to_be_focused()
    visitor.locator('#service-form').screenshot(path=OUT / f'{ENGINE}-quotation-validation.png')
    email.fill('synthetic@example.test')
    payload = form.evaluate('(form) => Object.fromEntries(new FormData(form))')

    with sqlite3.connect(DATABASE) as connection:
        connection.execute("CREATE TRIGGER synthetic_quote_failure BEFORE INSERT ON contact_receipts BEGIN SELECT RAISE(ABORT, 'synthetic quote failure'); END")
    try:
        with visitor.expect_navigation() as rejected:
            visitor.get_by_role('button', name='Submit Request').click()
        assert rejected.value.status == 503
        expect(visitor.get_by_role('alert')).to_contain_text('was not accepted')
        expect(full_name).to_have_value('Synthetic request')
        expect(visitor.locator('#capabilities')).to_be_visible()
        assert form.evaluate("(f) => f.elements.submission_token.value") == payload['submission_token']
    finally:
        with sqlite3.connect(DATABASE) as connection:
            connection.execute('DROP TRIGGER synthetic_quote_failure')

    visitor.get_by_role('button', name='Submit Request').click()
    expect(visitor.get_by_role('status')).to_contain_text('quotation request has been received')
    assert context.request.post(BASE + DETAIL, form=payload, max_redirects=0).status == 302
    with sqlite3.connect(DATABASE) as connection:
        assert connection.execute('SELECT count(*) FROM contact_receipts').fetchone()[0] == 1
    results.append('Quotation validation, retained values, recoverable 503, retry and same-token deduplication passed.')

    admin = context.new_page()
    viewport(admin, 1440)
    admin.goto(BASE + '/login')
    admin.get_by_label('Email address', exact=True).fill('root@phase2b.test')
    admin.get_by_label('Password', exact=True).fill('synthetic-phase2b-browser-password')
    admin.get_by_role('button', name='Sign in', exact=True).click()
    admin.wait_for_url('**/dashboard')
    assert admin.goto(BASE + '/admin/services/create').status == 200
    admin.wait_for_function("window.tinymce?.get('content')?.initialized")
    capture(admin, 'admin-create')
    admin.get_by_label("Service's Title").fill('Synthetic Browser Service')
    admin.get_by_label('Short description').fill('A synthetic administration workflow.')
    admin.evaluate("tinymce.get('content').setContent('<p>Service overview entered in TinyMCE.</p>'); tinymce.get('content').save()")
    for kind, rows in {
        'capability': [('Plan the work', 'Understand requirements.'), ('Deliver the work', 'Create a practical deliverable.')],
        'benefit': [('Useful handover', 'Record the next steps.')],
        'process': [('Review', 'Check the scope.')],
    }.items():
        section = admin.locator(f'[data-service-section={kind}]')
        for title, description in rows:
            section.locator('[data-section-add]').press('Enter')
            row = section.locator('[data-section-row]').last
            expect(row.get_by_label('Title', exact=True)).to_be_focused()
            row.get_by_label('Title', exact=True).fill(title)
            row.get_by_label('Description', exact=True).fill(description)
    capability = admin.locator('[data-service-section=capability]')
    capability.get_by_role('button', name='Move capability 2 up').press('Enter')
    expect(capability.locator('[data-row-field=title]').first).to_have_value('Deliver the work')
    admin.get_by_label('What should we bring to the first consultation?').check()
    admin.get_by_role('button', name='Create service').click()
    admin.wait_for_url('**/admin/services')
    admin.get_by_role('row').filter(has_text='Synthetic Browser Service').get_by_role('link', name='Edit service').click()
    admin.wait_for_function("window.tinymce?.get('content')?.initialized")
    capture(admin, 'admin-edit')
    for kind in ('capability', 'benefit', 'process'):
        admin.locator(f'[data-service-section={kind}]').screenshot(path=OUT / f'{ENGINE}-admin-{kind}.png')
    public_link = admin.get_by_role('link', name='View public service').get_attribute('href')
    assert visitor.goto(public_link).status == 200
    assert visitor.locator('#capabilities h3').all_text_contents() == ['Deliver the work', 'Plan the work']
    expect(visitor.locator('#benefits')).to_contain_text('Useful handover')
    expect(visitor.locator('#approach')).to_contain_text('Review')
    expect(visitor.locator('#service-faqs')).to_contain_text('first consultation')
    admin.get_by_role('button', name='Remove capability 1').press('Enter')
    admin.get_by_role('button', name='Save changes').click()
    admin.wait_for_url('**/admin/services')
    assert visitor.goto(public_link).status == 200
    assert visitor.locator('#capabilities h3').all_text_contents() == ['Plan the work']
    results.append('Admin created, ordered, linked, reopened and removed structured content using keyboard controls.')

    with sqlite3.connect(DATABASE) as connection:
        connection.execute('DELETE FROM services WHERE service_slug <> ?', ('software-development',))
    inspect(visitor, '/services', 390)
    expect(visitor.locator('.bs-card')).to_have_count(1)
    inspect(visitor, DETAIL, 390)
    expect(visitor.get_by_text('Other services', exact=True)).to_have_count(0)
    with sqlite3.connect(DATABASE) as connection:
        connection.execute('PRAGMA foreign_keys=ON')
        connection.execute('DELETE FROM services')
        assert connection.execute('SELECT service_id FROM contact_receipts').fetchone() == (None,)
    inspect(visitor, '/services', 390)
    expect(visitor.get_by_text('There are no services listed', exact=False)).to_be_visible()
    results.append('One-service and empty catalogues rendered safely. No page JavaScript or local asset failures.')
    assert not failures, failures
    browser.close()

(OUT / f'{ENGINE}-results.json').write_text(json.dumps(results, indent=2) + '\n')
print('\n'.join(results))
