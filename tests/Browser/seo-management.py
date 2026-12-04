from pathlib import Path
from playwright.sync_api import sync_playwright
from urllib.parse import urlparse
from xml.etree import ElementTree
import json
import os
import sys

base = os.environ.get('STAFF_UI_BASE_URL', 'http://127.0.0.1:8778')
out = Path(os.environ.get('STAFF_UI_ARTIFACTS', '/tmp/gc-phase2b-ui-evidence'))
out.mkdir(parents=True, exist_ok=True)
assert os.environ.get('APP_ENV') == 'testing' and os.environ.get('MAIL_MAILER') == 'array'
assert os.environ.get('DB_DATABASE', '').startswith('/tmp/gc-phase2b-browser-')
assert urlparse(base).hostname == '127.0.0.1'
results = []
stage = 'startup'

try:
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None, args=['--no-sandbox'])

        def context():
            c = browser.new_context(viewport={'width': 1440, 'height': 1000})
            c.route('**/*', lambda r: r.continue_() if r.request.url.startswith(base + '/') else r.abort())
            return c

        def login(c, email):
            page = c.new_page()
            page.goto(base + '/login')
            page.locator('[name=email]').fill(email)
            page.locator('[name=password]').fill('synthetic-phase2b-browser-password')
            page.get_by_role('button', name='Sign in', exact=True).click()
            page.wait_for_url('**/dashboard')
            return page

        c = context()
        page = login(c, 'root@phase2b.test')
        public = context().new_page()
        stage = 'global settings and public defaults'
        page.locator('summary').filter(has_text='Website Configuration').click()
        page.get_by_role('link', name='SEO Management', exact=True).click()
        page.get_by_role('link', name='Global SEO Settings', exact=True).click()
        page.locator('[name=default_title]').fill('Gold-Cheers Browser SEO')
        page.locator('[name=default_description]').fill('Corporate software and digital solutions.')
        page.locator('[name=google_verification]').fill('synthetic-browser-verification')
        page.get_by_role('button', name='Save global SEO', exact=True).click()
        page.wait_for_load_state('networkidle')
        assert page.get_by_role('status').is_visible()
        assert public.goto(base + '/').status == 200
        assert public.title() == 'Gold-Cheers Browser SEO'
        assert public.locator('meta[name=description]').get_attribute('content') == 'Corporate software and digital solutions.'
        assert public.locator('meta[name=google-site-verification]').get_attribute('content') == 'synthetic-browser-verification'
        assert public.locator('link[rel=canonical]').get_attribute('href') == 'https://goldcheers.com.my/'
        assert public.locator('.hero-title h1').inner_text() == 'Your Ideas Deserve a Better Reality.'
        public.screenshot(path=str(out / 'seo-home-desktop.png'))
        results.append('PASS: global settings persist and public metadata changes while the existing homepage hero remains intact.')

        stage = 'catalog and page overrides'
        page.goto(base + '/admin/seo')
        assert page.get_by_role('link', name='/services/seo-consulting', exact=True).count() == 1
        assert page.get_by_role('link', name='/careers', exact=True).count() == 1
        page.screenshot(path=str(out / 'seo-catalog-desktop.png'))
        row = page.get_by_role('row').filter(has_text='/about-us')
        row.get_by_role('link', name='Edit SEO', exact=True).click()
        page.locator('[name=title]').fill('About Gold-Cheers Browser')
        page.get_by_label('Meta description', exact=True).fill('Our corporate story.')
        page.locator('[name=og_title]').fill('Gold-Cheers sharing title')
        page.locator('[name=schema_type]').select_option('AboutPage')
        page.get_by_role('button', name='Save page SEO', exact=True).click()
        page.wait_for_load_state('networkidle')
        assert public.goto(base + '/about-us').status == 200
        assert public.title() == 'About Gold-Cheers Browser'
        assert public.locator('meta[property="og:title"]').get_attribute('content') == 'Gold-Cheers sharing title'
        graph = json.loads(public.locator('script[type="application/ld+json"]').inner_text())
        assert any(n['@type'] == 'AboutPage' for n in graph['@graph'])
        assert public.locator('title').count() == public.locator('link[rel=canonical]').count() == 1
        results.append('PASS: eligible catalog, page overrides, Open Graph and valid JSON-LD work without duplicate metadata.')

        stage = 'canonical validation'
        page.locator('[name=canonical]').fill('https://unapproved.test/about')
        page.get_by_role('button', name='Save page SEO', exact=True).click()
        page.wait_for_load_state('networkidle')
        assert page.get_by_role('alert').is_visible()
        public.reload()
        assert public.locator('link[rel=canonical]').get_attribute('href') == 'https://goldcheers.com.my/about-us'
        results.append('PASS: unapproved canonical is rejected and the previously persisted public metadata remains effective.')

        stage = 'discovery exclusions'
        xml = c.request.get(base + '/sitemap.xml')
        assert xml.status == 200
        locs = [x.text for x in ElementTree.fromstring(xml.text()).findall('.//{*}loc')]
        assert 'https://goldcheers.com.my/pages/seo-fixture-article' in locs
        assert 'https://goldcheers.com.my/services/seo-consulting' in locs
        assert all(u.startswith('https://goldcheers.com.my/') for u in locs)
        assert 'https://goldcheers.com.my/knowledge-center' in locs
        assert 'https://goldcheers.com.my/faqs' in locs
        assert 'https://goldcheers.com.my/insights' in locs
        assert 'https://goldcheers.com.my/careers' in locs
        assert not any('/careers/' in u for u in locs)
        assert not any('/insights/' in u for u in locs)
        # This isolated SEO fixture has no published Knowledge or FAQ records.
        assert not any('/knowledge-center/' in u or '/faqs/' in u for u in locs)
        assert not any(p in u for u in locs for p in ['/admin', '/page-assets', '/forms'])
        robots = c.request.get(base + '/robots.txt')
        assert robots.status == 200 and 'Sitemap: https://goldcheers.com.my/sitemap.xml' in robots.text()
        assert 'Disallow: /insights' not in robots.text() and 'Disallow: /careers' not in robots.text()
        results.append('PASS: sitemap XML and dynamic robots use the corporate origin and exclude private, unfinished and inaccessible paths.')

        stage = 'uploaded page metadata and isolation'
        page.goto(base + '/admin/seo?search=Isolated')
        page.get_by_role('link', name='Edit SEO', exact=True).click()
        page.locator('[name=title]').fill('Trusted isolated page metadata')
        page.get_by_role('button', name='Save page SEO', exact=True).click()
        page.wait_for_load_state('networkidle')
        assert public.goto(base + '/pages/isolation-fixture/isolated-site').status == 200
        assert public.title() == 'Trusted isolated page metadata'
        iframe = public.locator('iframe[sandbox]')
        assert iframe.get_attribute('sandbox') == 'allow-scripts'
        public.frame_locator('iframe').locator('html[data-script-loaded=yes][data-parent-access=blocked][data-cookie-access=blocked][data-network-access=blocked]').wait_for()
        raw = c.request.get(iframe.get_attribute('src'))
        assert raw.status == 200 and 'sandbox allow-scripts;' in raw.headers['content-security-policy']
        assert raw.headers['x-robots-tag'] == 'noindex, nofollow'
        results.append('PASS: metadata stays in the trusted wrapper while uploaded CSS/JS and opaque-origin sandbox protections remain functional.')

        stage = 'indexing controls responsive admin and access denial'
        page.goto(base + '/admin/seo/settings')
        page.locator('[name=indexable][type=checkbox]').uncheck()
        page.get_by_role('button', name='Save global SEO', exact=True).click()
        page.wait_for_load_state('networkidle')
        public.goto(base + '/')
        assert public.locator('meta[name=robots]').get_attribute('content') == 'noindex,follow'
        assert 'Disallow: /' in c.request.get(base + '/robots.txt').text()
        assert '<loc>' not in c.request.get(base + '/sitemap.xml').text()
        page.locator('[name=indexable][type=checkbox]').check()
        page.locator('[name=sitemap_enabled][type=checkbox]').uncheck()
        page.get_by_role('button', name='Save global SEO', exact=True).click()
        page.wait_for_load_state('networkidle')
        assert c.request.get(base + '/sitemap.xml').status == 404
        assert 'Sitemap:' not in c.request.get(base + '/robots.txt').text()
        page.set_viewport_size({'width': 390, 'height': 844})
        page.wait_for_function("document.querySelector('#main').getBoundingClientRect().x < 30")
        page.screenshot(path=str(out / 'seo-settings-mobile.png'), animations='disabled')
        assert not page.evaluate('document.documentElement.scrollWidth > innerWidth')
        viewer_context = context()
        viewer = login(viewer_context, 'viewer@phase2b.test')
        assert viewer.get_by_role('link', name='SEO Management', exact=True).count() == 0
        assert viewer_context.request.get(base + '/admin/seo').status == 403
        results.append('PASS: indexing/sitemap switches affect public responses, mobile settings fit, and Viewer cannot access SEO administration.')
        browser.close()
except Exception as error:
    import traceback
    frames = [f for f in traceback.extract_tb(error.__traceback__) if f.filename == __file__]
    print('FAIL:', stage, type(error).__name__, 'line', frames[-1].lineno if frames else '?', str(error).splitlines()[0])
    sys.exit(1)

(out / 'seo-browser-results.json').write_text(json.dumps(results, indent=2))
print('\n'.join(results))
