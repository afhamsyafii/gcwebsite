"""Exercise the editor, saved previews and all public renderers with synthetic data."""

import importlib.util
import io
import json
import os
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get('STAFF_UI_BASE_URL', 'http://127.0.0.1:8778')
OUT = Path(os.environ.get('STAFF_UI_ARTIFACTS', '/tmp/gc-phase2b-ui-evidence'))
FIXTURES = Path(__file__).parent / 'fixtures/custom-pages'
WIDTHS = [320, 375, 390, 480, 768, 1024, 1280, 1440, 1920]
RICH = '''<h2 style="font-family:Georgia,serif;font-size:34px;font-weight:700;line-height:1.2; color:#214b38; text-align:center">A guide to the coast</h2>
<p style="font-size:20px;line-height:1.6">Explore the <strong>mangroves</strong>, <em>tidal pools</em> and
<span style="background-color:#fff2b3">protected shore</span> with a local guide.</p>
<figure class="image align-center"><img src="/img/default-logo.png" alt="Gold-Cheers logo" width="180"><figcaption>Illustration from the public image library</figcaption></figure>
<ul><li>Bring drinking water</li><li>Wear suitable shoes</li></ul>
<blockquote>Leave the shore as you found it.</blockquote>
<table style="width:100%"><caption>Suggested times</caption><tbody>
<tr><th scope="col">Route</th><th scope="col">Duration</th></tr><tr><td>Wetlands</td><td>90 minutes</td></tr>
<tr><td colspan="2">Times vary with the weather.</td></tr></tbody></table>'''
spec = importlib.util.spec_from_file_location('custom_page_package', FIXTURES / 'package.py')
package = importlib.util.module_from_spec(spec)
spec.loader.exec_module(package)

assert os.environ.get('APP_ENV') == 'testing' and os.environ.get('MAIL_MAILER') == 'array'
assert os.environ.get('DB_DATABASE', '').startswith('/tmp/gc-phase2b-browser-')
assert urlparse(BASE).hostname == '127.0.0.1'
OUT.mkdir(parents=True, exist_ok=True)
engine = os.environ.get('CUSTOM_PAGE_BROWSER', 'chromium')
results = []


def click_submit(page, label):
    page.get_by_role('button', name=label, exact=True).click()


def frame_ready(page):
    frame = page.locator('[data-custom-page-frame]')
    expect(frame).to_be_visible()
    expect(frame).to_have_attribute('sandbox', 'allow-scripts')
    return frame


def frame_height(frame):
    return frame.evaluate('(frame) => frame.clientHeight')


def compare_styles(locator):
    return locator.evaluate('''element => {
        const style = getComputedStyle(element);
        return [style.fontFamily, style.fontSize, style.fontWeight, style.lineHeight, style.color, style.textAlign, style.letterSpacing];
    }''')


with sync_playwright() as playwright:
    launcher = getattr(playwright, engine)
    options = {'executable_path': '/usr/bin/chromium'} if engine == 'chromium' and Path('/usr/bin/chromium').exists() else {}
    browser = launcher.launch(**options)
    context = browser.new_context(viewport={'width': 1440, 'height': 1000}, reduced_motion='reduce')
    context.route('**/*', lambda route: route.continue_() if route.request.url.startswith(BASE + '/') else route.abort())
    page = context.new_page()
    errors = []
    local_asset_errors = []
    context.on('page', lambda tab: tab.on('pageerror', lambda error: errors.append(str(error))))
    page.on('pageerror', lambda error: errors.append(str(error)))
    context.on('response', lambda response: local_asset_errors.append(urlparse(response.url).path) if (
        response.status >= 400 and response.url.startswith(BASE + '/') and response.request.resource_type != 'document'
    ) else None)
    page.goto(BASE + '/login')
    page.locator('[name=email]').fill('root@phase2b.test')
    page.locator('[name=password]').fill('synthetic-phase2b-browser-password')
    page.get_by_role('button', name='Sign in', exact=True).click()
    page.wait_for_url('**/dashboard')

    page.goto(BASE + '/admin/pages/create')
    expect(page.get_by_role('heading', name='Create Custom Page')).to_be_visible()
    page.locator('[name=page_name]').fill('Coastal Editor Guide')
    expect(page.locator('#page-url')).to_have_text('/pages/coastal-editor-guide')
    page.wait_for_function("window.tinymce?.get('content')?.initialized")
    page.evaluate('(markup) => tinymce.get("content").setContent(markup)', RICH)
    editor = page.frame_locator('iframe.tox-edit-area__iframe')
    expect(editor.get_by_role('heading', name='A guide to the coast')).to_be_visible()
    page.screenshot(path=OUT / f'{engine}-admin-create-desktop.png', full_page=True)
    page.set_viewport_size({'width': 390, 'height': 844})
    page.screenshot(path=OUT / f'{engine}-admin-create-mobile.png', full_page=True)
    page.set_viewport_size({'width': 1440, 'height': 1000})
    click_submit(page, 'Save draft and preview')
    page.wait_for_url('**/preview')
    expect(page.get_by_text('Preview of saved content')).to_be_visible()
    expect(page.locator('meta[name=robots]')).to_have_attribute('content', 'noindex, nofollow')
    assert context.request.get(BASE + '/pages/coastal-editor-guide').status == 404
    page.screenshot(path=OUT / f'{engine}-preview-rich-desktop.png', full_page=True)
    page.get_by_role('link', name='Return to editor').click()
    page.wait_for_function("window.tinymce?.get('content')?.initialized")
    heading = editor.get_by_role('heading', name='A guide to the coast')
    expected_styles = compare_styles(heading)
    matched_width = heading.evaluate('(element) => element.getBoundingClientRect().width')
    page.screenshot(path=OUT / f'{engine}-admin-edit-desktop.png', full_page=True)
    page.set_viewport_size({'width': 390, 'height': 844})
    page.screenshot(path=OUT / f'{engine}-admin-edit-mobile.png', full_page=True)
    page.set_viewport_size({'width': 1440, 'height': 1000})
    click_submit(page, 'Publish page')
    page.wait_for_url('**/admin/pages')

    public = context.new_page()
    assert public.goto(BASE + '/pages/coastal-editor-guide').status == 200
    rich = public.locator('.custom-page-rich-text')
    expect(rich.get_by_role('table', name='Suggested times')).to_be_visible()
    expect(rich.get_by_text('Illustration from the public image library')).to_be_visible()
    public_heading = rich.get_by_role('heading', name='A guide to the coast')
    assert compare_styles(public_heading) == expected_styles, (compare_styles(public_heading), expected_styles)
    public_heading.evaluate('(element, width) => element.style.width = width + "px"', matched_width)
    public.screenshot(path=OUT / f'{engine}-rich-matched-width.png', full_page=True)
    results.append('Draft save, render, reopen and publish passed. Seven computed heading styles matched TinyMCE and the frontend.')

    def upload(name, kind, upload_field, filename, data, preview=False):
        page.goto(BASE + '/admin/pages/create')
        page.locator('[name=page_name]').fill(name)
        page.locator('[name=page_type]').select_option(kind)
        expect(page.locator('#content')).to_be_disabled()
        opposite = '#static_zip' if kind == 'html' else '#html_file'
        expect(page.locator(opposite)).to_be_disabled()
        page.locator(upload_field).set_input_files({'name': filename, 'mimeType': 'text/html' if kind == 'html' else 'application/zip', 'buffer': data})
        click_submit(page, 'Save draft and preview' if preview else 'Publish page')
        page.wait_for_url('**/preview' if preview else '**/admin/pages')

    upload('Field Notes Demo', 'html', '#html_file', 'field-notes.html', (FIXTURES / 'standalone.html').read_bytes(), True)
    frame_ready(page).content_frame.get_by_role('heading', name='Field Notes').wait_for()
    page.wait_for_function("document.querySelector('[data-custom-page-frame]').style.height !== ''")
    page.set_viewport_size({'width': 390, 'height': 844})
    page.screenshot(path=OUT / f'{engine}-preview-html-mobile.png', full_page=True)
    page.set_viewport_size({'width': 1440, 'height': 1000})
    page.get_by_role('link', name='Return to editor').click()
    expect(page.get_by_text('field-notes.html', exact=False)).to_be_visible()
    click_submit(page, 'Publish page')
    page.wait_for_url('**/admin/pages')

    archive = io.BytesIO()
    package.write_package(archive)
    (OUT / 'sample-website-package.zip').write_bytes(archive.getvalue())
    upload('Studio Atlas Demo', 'static', '#static_zip', 'atlas.zip', archive.getvalue(), True)
    frame_ready(page).content_frame.locator('html[data-module-ready=true]').wait_for()
    page.wait_for_function("document.querySelector('[data-custom-page-frame]').style.height !== ''")
    page.screenshot(path=OUT / f'{engine}-preview-zip-desktop.png', full_page=True)
    page.get_by_role('link', name='Return to editor').click()
    expect(page.get_by_text('atlas/index.html')).to_be_visible()
    click_submit(page, 'Publish page')
    page.wait_for_url('**/admin/pages')

    stages = {
        'rich': ('coastal-editor-guide', 'A guide to the coast'),
        'html': ('field-notes-demo', 'Field Notes'),
        'zip': ('studio-atlas-demo', 'Studio Atlas'),
    }
    for mode, (slug, heading_text) in stages.items():
        for width in WIDTHS:
            public.set_viewport_size({'width': width, 'height': 900})
            assert public.goto(f'{BASE}/pages/{slug}').status == 200
            expect(public.locator('#header')).to_be_visible()
            expect(public.locator('#footer')).to_be_visible()
            assert public.evaluate('document.documentElement.scrollWidth <= innerWidth + 1')
            if mode == 'rich':
                expect(public.get_by_role('navigation', name='Breadcrumb')).to_be_visible()
                expect(public.locator('.consult-hero')).to_be_visible()
                expect(public.locator('.custom-page-rich-text').get_by_role('heading', name=heading_text)).to_be_visible()
            else:
                expect(public.get_by_role('navigation', name='Breadcrumb')).to_have_count(0)
                expect(public.locator('.consult-hero')).to_have_count(0)
                frame = frame_ready(public)
                expect(frame.content_frame.get_by_role('heading', name=heading_text)).to_be_visible()
                public.wait_for_function("document.querySelector('[data-custom-page-frame]').style.height !== ''")
                geometry = public.evaluate('''() => {
                    const box = (selector) => document.querySelector(selector).getBoundingClientRect();
                    return [box('iframe').x, box('iframe').width, box('iframe').top, box('#header01').bottom,
                            box('iframe').bottom, box('#footer').top, document.documentElement.clientWidth];
                }''')
                assert geometry[0] == 0 and abs(geometry[1] - geometry[6]) <= 1, geometry
                assert abs(geometry[2] - geometry[3]) <= 2 and abs(geometry[4] - geometry[5]) <= 1, geometry
                assert frame.content_frame.locator('html').evaluate('(html) => html.scrollWidth <= html.clientWidth + 1')
            if width == 390:
                menu = public.get_by_role('button', name='Open navigation menu')
                menu.press('Enter')
                expect(menu).to_have_attribute('aria-expanded', 'true')
                public.keyboard.press('Escape')
                expect(menu).to_be_focused()
            if width in (390, 1440):
                device = 'mobile' if width == 390 else 'desktop'
                public.screenshot(path=OUT / f'{engine}-{mode}-{device}.png', full_page=True)
    results.append(f'All modes passed corporate layout and overflow checks across widths {WIDTHS}.')

    public.goto(BASE + '/pages/field-notes-demo')
    frame = frame_ready(public)
    expect(frame.content_frame.get_by_role('heading', name='Field Notes')).to_be_visible()
    public.wait_for_function("document.querySelector('iframe').style.height !== ''")
    short = frame_height(frame)
    summary = frame.content_frame.get_by_text('Read the observations')
    summary.press('Enter')
    expect(frame.content_frame.get_by_text('The observation notes expand', exact=False)).to_be_visible()
    public.wait_for_function('(height) => document.querySelector("iframe").clientHeight > height + 250', arg=short)
    summary.press('Enter')
    public.wait_for_function('(height) => Math.abs(document.querySelector("iframe").clientHeight - height) <= 2', arg=short)
    frame.content_frame.get_by_role('button', name='Show the field illustration').press('Enter')
    expect(frame.content_frame.get_by_alt_text('An abstract evening landscape')).to_be_visible()
    public.wait_for_function('(height) => document.querySelector("iframe").clientHeight > height + 150', arg=short)

    public.goto(BASE + '/pages/studio-atlas-demo')
    frame = frame_ready(public)
    expect(frame.content_frame.locator('html')).to_have_attribute('data-module-ready', 'true')
    assert frame.content_frame.locator('html').evaluate('''async () => {
        await document.fonts.ready;
        return !![...document.fonts].find(font => font.family === 'AtlasIcons' && font.status === 'loaded');
    }''')
    image = frame.content_frame.get_by_alt_text('Illustrated coastline')
    expect(image).to_be_visible()
    assert image.evaluate('(image) => image.complete && image.naturalWidth === 480')
    button = frame.content_frame.get_by_role('button', name='Explore the archive')
    button.press('Enter')
    expect(button).to_have_attribute('aria-expanded', 'true')
    frame.content_frame.get_by_role('link', name='View field notes').press('Enter')
    expect(frame.content_frame.get_by_role('heading', name='Field notes')).to_be_visible()
    frame.content_frame.get_by_role('link', name='Back to the archive').click()
    expect(frame.content_frame.get_by_role('heading', name='Studio Atlas')).to_be_visible()
    results.append('Keyboard expansion and collapse resized the frame. Deferred images, CSS, fonts, nested modules and internal navigation loaded.')

    upload('Long and Adaptive Document', 'html', '#html_file', 'long.html',
           b'<!doctype html><meta name="viewport" content="width=device-width"><style>body{margin:0}section{height:8200px}@media(max-width:500px){section{height:10500px}}</style><h1>Long page</h1><section>Long content</section><p>Document end</p>')
    public.goto(BASE + '/pages/long-and-adaptive-document')
    frame = frame_ready(public)
    public.wait_for_function("document.querySelector('iframe').clientHeight > 8200")
    public.set_viewport_size({'width': 375, 'height': 844})
    root = frame.content_frame.locator('html')
    for _ in range(60):
        scroll_height, viewport_height = root.evaluate('(element) => [element.scrollHeight, innerHeight]')
        if viewport_height > 10500 and scroll_height <= viewport_height + 1:
            break
        # Poll via the locator, since Firefox and WebKit enforce CSP for wait_for_function.
        public.wait_for_timeout(80)
    else:
        raise AssertionError((scroll_height, viewport_height))
    public.locator('#footer').scroll_into_view_if_needed()
    expect(public.locator('#footer')).to_be_in_viewport()
    expect(frame).not_to_have_attribute('data-viewport-fallback', '')

    for unit in ['vh', 'dvh', 'percent']:
        size = '100%' if unit == 'percent' else '100' + unit
        markup = f'<!doctype html><meta name="viewport" content="width=device-width"><style>html,body{{height:100%;margin:0}}.hero{{min-height:{size};background:#eef5ee}}</style><section class="hero"><h1 style="margin:0">Viewport hero</h1></section><button style="height:240px">Following section</button>'
        upload(f'Viewport Hero {unit}', 'html', '#html_file', f'viewport-{unit}.html', markup.encode())
        public.goto(BASE + f'/pages/viewport-hero-{unit}')
        frame = frame_ready(public)
        expect(frame.content_frame.get_by_role('heading', name='Viewport hero')).to_be_visible()
        expect(frame).to_have_attribute('data-viewport-fallback', '')
        assert frame_height(frame) <= 844
        frame.content_frame.get_by_role('button', name='Following section').focus()
        expect(frame.content_frame.get_by_role('button', name='Following section')).to_be_in_viewport()
    results.append('10,500px responsive document used outer scrolling. vh, dvh and percentage-dependent content remained accessible in the bounded fallback.')

    public.add_init_script('''if (window !== parent) addEventListener('message', event => {
        if (event.source === parent && event.data?.type === 'gc-document-init') window.fixtureFrameId = event.data.id;
    });''')
    public.goto(BASE + '/pages/field-notes-demo')
    frame = frame_ready(public)
    public.wait_for_function("document.querySelector('iframe').style.height !== ''")
    start = frame_height(frame)
    frame.content_frame.locator('body').evaluate('''() => {
        const id = window.fixtureFrameId;
        if (!id) throw new Error('Fixture did not receive frame ID');
        for (const message of [
            {type:'gc-document-height', id:'invalid', height:4000, viewportOnly:false},
            {type:'gc-document-height', id, height:Infinity, viewportOnly:false},
            {type:'gc-document-height', id, height:64001, viewportOnly:false},
            {type:'gc-document-height', id, height:-1, viewportOnly:false},
            {type:'gc-document-height', id, height:12.5, viewportOnly:false},
            {type:'gc-document-height', id, height:4000, viewportOnly:false, url:'/irrelevant'}
        ]) parent.postMessage(message, location.origin);
    }''')
    frame_id = frame.content_frame.locator('body').evaluate('() => window.fixtureFrameId')
    public.evaluate('''id => {
        const data = {type: 'gc-document-height', id, height: 4000, viewportOnly: false};
        const frame = document.querySelector('[data-custom-page-frame]');
        // Test the handler independently of browser-specific WindowProxy conversion.
        for (const [source, origin] of [[window, 'null'], [frame.contentWindow, location.origin]]) {
            window.dispatchEvent(Object.assign(new Event('message'), {data, source, origin}));
        }
    }''', frame_id)
    public.wait_for_timeout(200)  # Drain the resize debounce.
    assert frame_height(frame) == start
    assert not errors and not local_asset_errors, (errors, local_asset_errors)
    results.append('Rejected malformed and out-of-range layout messages. No page JavaScript errors.')
    browser.close()

(OUT / f'{engine}-custom-page-rendering.json').write_text(json.dumps(results, indent=2) + '\n')
print('\n'.join(results))
