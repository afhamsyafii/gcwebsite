from pathlib import Path
from playwright.sync_api import expect, sync_playwright
from urllib.parse import urlparse
import os,json,traceback,subprocess,base64
base=os.environ.get('STAFF_UI_BASE_URL','http://127.0.0.1:8778');out=Path(os.environ.get('STAFF_UI_ARTIFACTS','/tmp/gc-phase2b-ui-evidence'));out.mkdir(parents=True,exist_ok=True)
assert os.environ.get('APP_ENV')=='testing' and os.environ.get('MAIL_MAILER')=='array' and os.environ.get('QUEUE_CONNECTION')=='database'
assert os.environ.get('ANALYTICS_ENABLED')=='true'
assert os.environ.get('DB_DATABASE','').startswith('/tmp/gc-phase2b-browser-') and urlparse(base).hostname=='127.0.0.1'
results=[];stage='startup'
try:
 with sync_playwright() as p:
  browser=p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None,args=['--no-sandbox'])
  def context():
   c=browser.new_context(
    viewport={'width':1440,'height':1000},
    user_agent='Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
   )
   c.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort())
   return c
  def login(c,email):
   page=c.new_page();page.goto(base+'/login');page.get_by_label('Email address',exact=True).fill(email);page.get_by_label('Password',exact=True).fill('synthetic-phase2b-browser-password');page.get_by_role('button',name='Sign in',exact=True).click();page.wait_for_url('**/dashboard');return page
  def counters():return json.loads(subprocess.check_output(['php','tests/Browser/insights-fixture.php','--counters'],text=True))
  visitor=context().new_page();stage='published listing and navigation'
  assert visitor.goto(base+'/insights').status==200;assert visitor.locator('h1').count()==1;assert visitor.locator('h1').inner_text()=='Perspectives that move businesses forward.'
  assert visitor.get_by_role('region',name='Latest stories',exact=True).is_visible();assert visitor.get_by_text('Private draft sentinel',exact=True).count()==0;assert visitor.get_by_text('Archived story sentinel',exact=True).count()==0;assert visitor.get_by_text('Future story sentinel',exact=True).count()==0
  assert visitor.locator('.insight-stories .insight-card').count()==4
  assert visitor.locator('.insight-grid .insight-card').count()==8
  first_page=visitor.locator('.insight-card h3 a, .insight-card h4 a').evaluate_all('(links)=>links.map(link=>link.href)')
  assert len(set(first_page))==12;visitor.screenshot(path=str(out/'insights-listing-desktop.png'),full_page=True)
  results.append('PASS: published listing, distinct lead, latest updates, categories and twelve-record pagination exclude nonpublic records.')
  stage='search category and pagination'
  visitor.get_by_label('Search insights',exact=True).fill('Technology perspective');visitor.get_by_role('button',name='Search',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.locator('.insight-grid .insight-card').count()==1;assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow';assert visitor.locator('link[rel=canonical]').get_attribute('href')=='https://goldcheers.com.my/insights'
  visitor.get_by_role('link',name='Clear filters',exact=True).click();visitor.get_by_label('Category',exact=True).select_option(label='Company News');visitor.get_by_role('button',name='Apply category',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.get_by_text('Technology perspective',exact=True).count()==0
  assert visitor.goto(base+'/insights?page=2').status==200;assert visitor.locator('.insight-grid .insight-card').count()==2
  second_page=visitor.locator('.insight-card h3 a').evaluate_all('(links)=>links.map(link=>link.href)')
  assert len(set(first_page+second_page))==14
  visitor.goto(base+'/insights?q=no-synthetic-match');assert visitor.get_by_text('No matching insights',exact=True).is_visible()
  results.append('PASS: safe keyword/category filtering, pagination, clear filters and empty search states; filtered URLs are noindex with a clean canonical.')
  stage='detail metadata image related content and privacy counter'
  article=base+'/insights/gold-cheers-grows-together';before=counters()['gold-cheers-grows-together'];assert visitor.goto(article).status==200
  assert visitor.locator('.insight-rich h2').first.inner_text()=='Moving business forward';assert visitor.get_by_role('region',name='Continue reading.',exact=True).is_visible();assert visitor.locator('.insight-featured').evaluate('(e)=>e.complete && e.naturalWidth>0')
  assert visitor.title()=='Existing Company News SEO';assert visitor.locator('meta[property="og:type"]').get_attribute('content')=='article';assert 'BlogPosting' in visitor.locator('script[type="application/ld+json"]').inner_text()
  visitor.reload()
  assert counters()['gold-cheers-grows-together']==before
  expect(visitor.locator('meta[name="gc-analytics-event"]')).to_have_count(0)
  assert not any(cookie['name']=='__Host-gc-analytics' for cookie in visitor.context.cookies())

  declined=context().new_page()
  assert declined.goto(article).status==200
  declined.get_by_role('button',name='Decline analytics').click()
  expect(declined).to_have_url(article+'#analytics-preferences')
  assert declined.goto(article).status==200
  expect(declined.locator('meta[name="gc-analytics-event"]')).to_have_count(0)
  assert counters()['gold-cheers-grows-together']==before

  with visitor.expect_response(base+'/analytics/page-view') as accepted_view:
   visitor.get_by_role('button',name='Allow analytics').click()
  assert accepted_view.value.status==204
  assert counters()['gold-cheers-grows-together']==before+1
  with visitor.expect_response(base+'/analytics/page-view') as repeat_view:
   visitor.reload()
  assert repeat_view.value.status==204
  assert counters()['gold-cheers-grows-together']==before+1
  visitor.screenshot(path=str(out/'insights-detail-desktop.png'),full_page=True)
  assert visitor.goto(base+'/insights/private-draft-sentinel').status==404;assert visitor.goto(base+'/insights/future-story-sentinel').status==404
  results.append('PASS: sanitized article detail, verified image, related records and SEO. Refusal preserves access, opt-in counts once, and reloads deduplicate.')
  stage='responsive and keyboard workflows'
  for width,label in [(768,'tablet'),(390,'mobile')]:
   visitor.set_viewport_size({'width':width,'height':900});visitor.goto(article);assert visitor.locator('.insights-public').evaluate('(e)=>e.scrollWidth<=e.clientWidth+1');visitor.screenshot(path=str(out/('insights-detail-'+label+'.png')),full_page=True)
   visitor.goto(base+'/insights');assert visitor.locator('.insights-public').evaluate('(e)=>e.scrollWidth<=e.clientWidth+1');visitor.screenshot(path=str(out/('insights-listing-'+label+'.png')),full_page=True)
  visitor.get_by_label('Search insights',exact=True).focus();visitor.keyboard.type('Company');visitor.keyboard.press('Tab');assert visitor.get_by_role('button',name='Search',exact=True).evaluate('(e)=>e===document.activeElement')
  assert visitor.goto(base+'/insights/planning-connected-business-systems').status==200
  for label in ('Scrollable table','Scrollable code block'):
   region=visitor.get_by_role('region',name=label,exact=True)
   assert region.evaluate('(e)=>e.scrollWidth>e.clientWidth')
   region.focus();region.press('ArrowRight')
   visitor.wait_for_function('(label)=>document.querySelector(`[aria-label="${label}"]`).scrollLeft>0',arg=label)
  assert visitor.evaluate('document.documentElement.scrollWidth<=innerWidth+1')
  results.append('PASS: desktop/tablet/mobile cards, rich content and filter controls fit; labelled controls remain keyboard accessible.')
  stage='existing CMS create draft publish and protected edit'
  c=context();admin=login(c,'root@phase2b.test');admin.goto(base+'/admin/insights/create');admin.get_by_label('Title',exact=True).fill('Browser CMS News');admin.get_by_label('Author',exact=True).fill('CMS Editorial Team');admin.get_by_label('Category',exact=True).select_option(label='Company News');editor=admin.locator('.note-editable[contenteditable=true]');expect(editor).to_be_visible();editor.fill('Content from the existing CMS.');admin.wait_for_function("document.querySelector('#content').value.includes('Content from the existing CMS.')");admin.get_by_label('Tags',exact=True).select_option(label='Digital Business');admin.locator('[name=meta_title]').fill('CMS News metadata');admin.get_by_role('button',name='Create',exact=True).click();admin.wait_for_url('**/admin/insights');row=admin.locator('tbody tr').filter(has_text='Browser CMS News');edit=base+urlparse(row.locator('a[href$="/edit"]').get_attribute('href')).path
  assert visitor.goto(base+'/insights/browser-cms-news').status==404;admin.goto(edit);admin.get_by_label('Status',exact=True).select_option('published');admin.get_by_role('button',name='Update Insight',exact=True).click();admin.wait_for_url('**/admin/insights')
  admin.goto(edit);stale=admin.locator('form').filter(has=admin.locator('[name=_content_version]')).evaluate('(f)=>Object.fromEntries([...new FormData(f)].filter(([k,v])=>typeof v==="string"))')
  before_edit=counters()['browser-cms-news']
  with visitor.expect_response(base+'/analytics/page-view') as published_view:
   assert visitor.goto(base+'/insights/browser-cms-news').status==200
  assert published_view.value.status==204 and counters()['browser-cms-news']==before_edit+1
  admin.get_by_label('Title',exact=True).fill('Browser CMS News Updated');admin.get_by_role('button',name='Update Insight',exact=True).click();admin.wait_for_url('**/admin/insights');assert c.request.post(base+urlparse(edit).path.removesuffix('/edit'),form=stale,max_redirects=0).status==409
  assert visitor.goto(base+'/insights/browser-cms-news').status==200;assert visitor.title()=='CMS News metadata';assert visitor.get_by_text('Digital Business',exact=True).count()>=1;expect(visitor.locator('.insight-rich')).to_contain_text('Content from the existing CMS.')
  results.append('PASS: existing CMS creates drafts, publishes, edits without slug changes, retains metadata/tags and rejects stale updates; public counters do not invalidate editor tokens.')
  stage='SEO administration permissions and archiving'
  admin.goto(base+'/admin/seo?search=Browser');row=admin.locator('tbody tr').filter(has_text='Browser CMS News Updated');assert row.count()==1;row.get_by_role('link',name='Edit SEO',exact=True).click();admin.locator('[name=title]').fill('SEO Manager News Override');admin.get_by_role('button',name='Save page SEO',exact=True).click();admin.wait_for_load_state('networkidle');visitor.goto(base+'/insights/browser-cms-news');assert visitor.title()=='SEO Manager News Override'
  viewer=login(context(),'viewer@phase2b.test');assert viewer.goto(base+'/admin/insights/create').status==403
  admin.goto(edit);admin.get_by_label('Status',exact=True).select_option('archived');admin.get_by_role('button',name='Update Insight',exact=True).click();admin.wait_for_url('**/admin/insights');assert visitor.goto(base+'/insights/browser-cms-news').status==404
  xml=c.request.get(base+'/sitemap.xml').text();assert '/insights/gold-cheers-grows-together' in xml and '/insights/browser-cms-news' not in xml and '/insights/private-draft-sentinel' not in xml
  results.append('PASS: existing SEO Management overrides legacy fields; Viewer cannot create; archiving removes public detail and sitemap eligibility.')

  stage='consent withdrawal'
  assert visitor.goto(article).status==200
  before_withdrawal=counters()['gold-cheers-grows-together']
  visitor.locator('#analytics-preferences summary').click()
  visitor.get_by_role('button',name='Withdraw analytics consent').click()
  expect(visitor).to_have_url(article+'#analytics-preferences')
  assert visitor.goto(article).status==200
  expect(visitor.locator('meta[name="gc-analytics-event"]')).to_have_count(0)
  assert counters()['gold-cheers-grows-together']==before_withdrawal
  results.append('PASS: withdrawal stops article popularity updates on subsequent navigation.')
  browser.close()
except Exception:
 results.append('FAIL at '+stage+'\n'+traceback.format_exc());(out/'insights-results.json').write_text(json.dumps(results,indent=2));raise
(out/'insights-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
