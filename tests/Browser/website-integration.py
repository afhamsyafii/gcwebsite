from pathlib import Path
from playwright.sync_api import expect, sync_playwright
from urllib.parse import urlparse
import json,os,subprocess,traceback
base=os.environ.get('STAFF_UI_BASE_URL','http://127.0.0.1:8778');out=Path(os.environ.get('STAFF_UI_ARTIFACTS','/tmp/gc-phase2b-ui-evidence'));out.mkdir(parents=True,exist_ok=True)
assert os.environ.get('APP_ENV')=='testing' and os.environ.get('MAIL_MAILER')=='array' and os.environ.get('QUEUE_CONNECTION')=='database'
assert os.environ.get('DB_DATABASE','').startswith('/tmp/gc-phase2b-browser-') and urlparse(base).hostname=='127.0.0.1'
results=[];stage='startup'
try:
 with sync_playwright() as p:
  browser=p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None,args=['--no-sandbox'])
  def context():
   c=browser.new_context(viewport={'width':1440,'height':1000});c.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort());return c
  def login(c,email):
   page=c.new_page();page.goto(base+'/login');page.get_by_label('Email address',exact=True).fill(email);page.get_by_label('Password',exact=True).fill('synthetic-phase2b-browser-password');page.get_by_role('button',name='Sign in',exact=True).click();page.wait_for_url('**/dashboard');return page
  visitor=context().new_page();errors=[];visitor.on('pageerror',lambda e:errors.append(str(e)));stage='navigation and responsive pages'
  for url in ['/','/about-us','/services','/software-solutions','/insights','/careers','/contact-us','/knowledge-center','/faqs']:
   assert visitor.goto(base+url).status==200,url
   assert visitor.locator('#footer .footer-about a.logo').get_attribute('href')=='/'
  assert visitor.locator('#header .logo img').evaluate('(e)=>e.complete&&e.naturalWidth>0')
  for width in [1440,768,390]:
   visitor.set_viewport_size({'width':width,'height':1000});visitor.goto(base+'/contact-us');assert visitor.locator('#contact').evaluate('(e)=>e.scrollWidth<=e.clientWidth+1');visitor.screenshot(path=str(out/('website-contact-'+str(width)+'.png')),full_page=True)
  visitor.get_by_role('button',name='Open navigation menu',exact=True).click();assert visitor.locator('#sideMenu').get_attribute('aria-hidden')=='false';toggle=visitor.locator('#sideMenu .dropdown-toggle').filter(has_text='Explore');toggle.click();assert toggle.get_attribute('aria-expanded')=='true';assert visitor.locator('#sideMenu').get_by_role('link',name='Business Services',exact=True).is_visible();visitor.keyboard.press('Escape');assert visitor.get_by_role('button',name='Open navigation menu',exact=True).get_attribute('aria-expanded')=='false'
  assert not [e for e in errors if 'classList' in e],errors
  results.append('PASS: public routes, corrected footer/breadcrumbs, responsive Contact layout, real image fallback and keyboard/mobile dropdown navigation.')
  stage='contact validation CSRF and acceptance'
  map_url='https://www.google.com/maps/embed?pb=synthetic';map_requests=[]
  visitor.context.route(map_url,lambda route:(map_requests.append(route.request.url),route.fulfill(content_type='text/html',body='<h1>Synthetic map fixture</h1>')))
  visitor.goto(base+'/contact-us');assert visitor.get_by_role('heading',level=1).all_text_contents()==["Let's start a conversation."];assert visitor.get_by_role('navigation',name='Breadcrumb').inner_text().endswith('Contact Us');assert visitor.locator('a[href="mailto:office%40example.test"]').count()==1
  assert not map_requests and visitor.locator('iframe').count()==0
  visitor.get_by_role('button',name='Load office map',exact=True).press('Enter');expect(visitor.frame_locator('iframe[title="Gold-Cheers office map"]').get_by_role('heading',name='Synthetic map fixture')).to_be_visible()
  assert map_requests==[map_url];assert visitor.locator('iframe').get_attribute('sandbox')=='allow-scripts allow-same-origin allow-popups';assert visitor.locator('iframe').get_attribute('referrerpolicy')=='no-referrer'
  csrf=visitor.context.request.post(base+'/contact-us',form={'_token':'invalid'});assert csrf.status==419;assert 'no-store' in csrf.headers['cache-control'];assert 'noindex' in csrf.headers['x-robots-tag']
  visitor.get_by_label('Full name *',exact=True).fill('Synthetic Website Visitor');visitor.get_by_label('Email address *',exact=True).fill('bad-email');visitor.get_by_label('Phone number *',exact=True).fill('0000000000');visitor.get_by_label('Subject *',exact=True).fill('Synthetic Request');visitor.get_by_label('Your message *',exact=True).fill('Synthetic private contact body');visitor.locator('form[data-contact-form]').evaluate('(f)=>f.noValidate=true');visitor.get_by_role('button',name='Send message',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.get_by_role('alert').count()>0;assert visitor.get_by_label('Full name *',exact=True).input_value()=='Synthetic Website Visitor'
  assert visitor.get_by_role('alert').get_by_role('link').first.get_attribute('href')=='#contact-email';assert visitor.get_by_label('Email address *',exact=True).get_attribute('aria-describedby')=='contact-email-error'
  visitor.get_by_label('Email address *',exact=True).fill('inert@example.test');payload=visitor.locator('form[data-contact-form]').evaluate('(f)=>Object.fromEntries(new FormData(f))');visitor.get_by_role('button',name='Send message',exact=True).click();visitor.wait_for_url('**/contact-us');assert visitor.get_by_role('status').is_visible();assert 'received' in visitor.get_by_role('status').inner_text();assert 'Synthetic private contact body' not in visitor.get_by_role('status').inner_text();assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow';assert visitor.context.request.post(base+'/contact-us',form=payload,max_redirects=0).status==302
  results.append('PASS: Contact CSRF/validation, safe input recovery, acceptance independent of email, and same-token retry protection.')
  stage='service quotation validation and association'
  visitor.goto(base+'/services');visitor.get_by_role('link',name='Explore Service: Synthetic Business Service',exact=True).click();visitor.wait_for_url('**/services/synthetic-business-service');assert visitor.get_by_role('heading',level=1).all_text_contents()==['Synthetic Business Service'];assert visitor.get_by_role('navigation',name='Breadcrumb').inner_text().endswith('Synthetic Business Service')
  visitor.get_by_label('Full name',exact=True).fill('Synthetic Quote Visitor');visitor.get_by_label('Email address',exact=True).fill('quote@example.test');visitor.get_by_label('Phone number',exact=True).fill('0000000000');visitor.get_by_label('Project requirements',exact=True).fill('Synthetic quotation request');quote=visitor.locator('form[data-website-message]').evaluate('(f)=>Object.fromEntries(new FormData(f))');visitor.get_by_role('button',name='Submit Request',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.get_by_role('status').is_visible();assert visitor.context.request.post(base+'/services/synthetic-business-service',form=quote,max_redirects=0).status==302;assert visitor.goto(base+'/services/does-not-exist').status==404
  subprocess.check_call(['php','tests/Browser/website-fixture.php','--assert-accepted']);results.append('PASS: quotation validates an existing service, preserves accepted Contact association/history and deduplicates retries; missing services return 404.')
  stage='software rendering safe links and fallbacks'
  visitor.goto(base+'/software-solutions')
  card=visitor.get_by_role('article',name='Synthetic Software')
  expect(card.get_by_text('Existing capability',exact=True).first).to_be_visible()
  expect(card.get_by_text('Existing Plan',exact=True)).to_be_hidden()
  card.locator('summary').press('Enter')
  expect(card.get_by_text('Existing Plan',exact=True)).to_be_visible()
  expect(card.get_by_text('RM 12.50',exact=True)).to_be_visible()
  assert card.locator('.software-card__content a').get_attribute('rel')=='noopener noreferrer'
  assert card.locator('.software-plan a').get_attribute('rel')=='noopener noreferrer'
  expect(card.locator('.software-card__logo img')).not_to_have_js_property('naturalWidth',0)
  visitor.screenshot(path=str(out/'website-software-mobile.png'),full_page=True)
  results.append('PASS: Software Solutions preserves product facts, features and pricing with safe external links and working image fallback.')
  stage='restricted contact reviewer and notification reads'
  reviewer=login(context(),'contact-reader@phase2b.test');reviewer.goto(base+'/admin/contacts');assert reviewer.get_by_role('button',name='Delete',exact=True).count()==0;reviewer.get_by_role('link',name='View',exact=True).first.click();assert reviewer.locator('main').get_by_text('Email notification:',exact=False).is_visible()
  reviewer.goto(base+'/notifications');assert reviewer.get_by_role('button',name='New Mail Received',exact=True).is_visible();reviewer.get_by_role('button',name='New Mail Received',exact=True).click();reviewer.wait_for_url('**/admin/contacts/*');assert reviewer.locator('main').get_by_text('Synthetic private contact body',exact=True).is_visible();reviewer.goto(base+'/notifications');reviewer.locator('main').get_by_role('button',name='Mark visible notifications as read',exact=True).click();reviewer.wait_for_load_state('networkidle');assert reviewer.get_by_role('status').is_visible()
  viewer=login(context(),'viewer@phase2b.test');assert viewer.goto(base+'/admin/contacts').status==403;assert viewer.goto(base+'/notifications').status==403
  results.append('PASS: authorized review/read/read-all, permission-aware delete controls, safe destinations and restricted-role denial.')
  stage='service editing stable URLs and contact deletion'
  admin=login(context(),'root@phase2b.test')
  admin.goto(base+'/admin/services')
  admin.get_by_role('link',name='Edit service',exact=True).first.click()
  title=admin.get_by_label("Service's Title",exact=True)
  icon=admin.get_by_label('Service Icon',exact=True)
  expect(icon).to_have_value('bi bi-briefcase')
  title.fill('Renamed Synthetic Service')
  icon.fill('bi bi-unavailable')
  admin.get_by_role('button',name='Save changes',exact=True).click()
  expect(admin.get_by_text('Enter a supported Bootstrap icon class, such as bi bi-briefcase.',exact=True).first).to_be_visible()
  expect(title).to_have_value('Renamed Synthetic Service')
  expect(icon).to_have_value('bi bi-unavailable')
  admin.screenshot(path=str(out/'website-service-icon-validation.png'),full_page=True)
  icon.fill('BI-CLOCK')
  admin.get_by_role('button',name='Save changes',exact=True).click()
  admin.wait_for_url('**/admin/services')
  assert visitor.goto(base+'/services/synthetic-business-service').status==200
  expect(visitor.locator('#overview')).to_contain_text('Existing service format')
  visitor.goto(base+'/services')
  expect(visitor.locator('i.bi.bi-clock')).to_have_count(1)
  admin.goto(base+'/admin/contacts');admin.once('dialog',lambda d:d.accept());admin.get_by_role('button',name='Delete',exact=True).first.click();admin.wait_for_url('**/admin/contacts');assert admin.get_by_role('status').is_visible();admin.goto(base+'/notifications');assert admin.locator('main form[action*="/notifications/read/"]').count()==1
  results.append('PASS: service edits preserve shared URLs and formatting; authorized Contact deletion removes its notification without affecting other accepted history.')
  browser.close()
except Exception:
 results.append('FAIL at '+stage+'\n'+traceback.format_exc());(out/'website-results.json').write_text(json.dumps(results,indent=2));raise
(out/'website-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
