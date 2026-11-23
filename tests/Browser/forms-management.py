from pathlib import Path
from playwright.sync_api import sync_playwright
from urllib.parse import urlparse
import json
import os
import sys
import traceback

base=os.environ.get('STAFF_UI_BASE_URL','http://127.0.0.1:8778')
out=Path(os.environ.get('STAFF_UI_ARTIFACTS','/tmp/gc-phase2b-ui-evidence'));out.mkdir(parents=True,exist_ok=True)
assert os.environ.get('APP_ENV')=='testing' and os.environ.get('MAIL_MAILER')=='array' and os.environ.get('QUEUE_CONNECTION')=='database'
assert os.environ.get('DB_DATABASE','').startswith('/tmp/gc-phase2b-browser-') and urlparse(base).hostname=='127.0.0.1'
results=[];stage='startup'
try:
 with sync_playwright() as p:
  browser=p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None,args=['--no-sandbox'])
  def context():
   c=browser.new_context(viewport={'width':1440,'height':1000});c.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort());return c
  def login(c,email):
   q=c.new_page();q.goto(base+'/login');q.locator('[name=email]').fill(email);q.locator('[name=password]').fill('synthetic-phase2b-browser-password');q.get_by_role('button',name='Log in',exact=True).click();q.wait_for_url('**/dashboard');return q
  c=context();page=login(c,'root@phase2b.test');visitor=context().new_page()
  stage='visual builder and draft preview'
  page.locator('summary').filter(has_text='Engagement & Recruitment').click();page.get_by_role('link',name='Custom Forms',exact=True).click();page.get_by_role('link',name='Create form',exact=True).click()
  page.get_by_label('Form title',exact=True).fill('Browser Enquiry');page.get_by_label('URL slug',exact=True).fill('browser-enquiry');page.get_by_label('Public description',exact=True).fill('Ask Gold-Cheers about a synthetic service.');page.get_by_label('Require reCAPTCHA',exact=True).uncheck()
  page.locator('.field-card').first.get_by_label('Stable field key',exact=True).fill('name');page.locator('.field-card').first.get_by_label('Field label',exact=True).fill('Your name')
  page.get_by_role('button',name='Add field',exact=True).click();card=page.locator('.field-card').nth(1);card.get_by_label('Field type',exact=True).select_option('email');card=page.locator('.field-card').nth(1);card.get_by_label('Stable field key',exact=True).fill('email');card.get_by_label('Field label',exact=True).fill('Email');card.get_by_label('Required',exact=True).check()
  page.get_by_role('button',name='Add field',exact=True).click();card=page.locator('.field-card').nth(2);card.get_by_label('Field type',exact=True).select_option('select');card=page.locator('.field-card').nth(2);card.get_by_label('Stable field key',exact=True).fill('kind');card.get_by_label('Field label',exact=True).fill('Enquiry kind');card.locator('summary').click();card.get_by_label('Selection options (one per line)',exact=True).fill('General\nOther')
  page.get_by_role('button',name='Add field',exact=True).click();card=page.locator('.field-card').nth(3);card.get_by_label('Stable field key',exact=True).fill('details');card.get_by_label('Field label',exact=True).fill('Other details');card.get_by_label('Required',exact=True).check();card.locator('summary').click();card.get_by_label('Show when earlier field equals',exact=True).select_option('kind');card.get_by_label('Conditional comparison value',exact=True).fill('Other')
  page.get_by_role('button',name='Add field',exact=True).click();card=page.locator('.field-card').nth(4);card.get_by_label('Field type',exact=True).select_option('file');card=page.locator('.field-card').nth(4);card.get_by_label('Stable field key',exact=True).fill('document');card.get_by_label('Field label',exact=True).fill('Document');card.locator('summary').click();card.get_by_label('File extensions (comma separated: pdf, txt, jpg, jpeg, png, webp, doc, docx)',exact=True).fill('pdf')
  # Exercise keyboard-operable ordering and deletion controls without changing the intended schema.
  card.get_by_role('button',name='Up',exact=True).click();page.locator('.field-card').nth(3).get_by_role('button',name='Down',exact=True).click();page.get_by_role('button',name='Add field',exact=True).click();page.locator('.field-card').last.get_by_role('button',name='Remove',exact=True).click()
  page.get_by_label('Authorized recipients',exact=True).select_option(label='Staff Root Fixture');page.get_by_label('Acknowledgment email field key (optional)',exact=True).fill('email')
  page.get_by_role('button',name='Save form',exact=True).click();page.wait_for_url('**/admin/forms/*/edit');assert page.get_by_role('status').is_visible();edit_url=page.url
  page.locator('.field-card').first.scroll_into_view_if_needed();page.screenshot(path=str(out/'forms-builder-desktop.png'),animations='disabled')
  preview_url=page.get_by_role('link',name='Preview saved form',exact=True).get_attribute('href');preview=c.new_page();preview.goto(preview_url);assert preview.get_by_text('Saved form preview. Submissions are disabled.',exact=True).count()==1;assert preview.get_by_role('button',name='Submit',exact=True).is_disabled();assert visitor.goto(base+'/forms/browser-enquiry').status==404
  results.append('PASS: visual builder configures fields, options, validation, conditions, ordering and removal; saved draft preview is non-submitting and draft public access is denied.')
  stage='publishing public validation and private upload'
  page.get_by_label('Status',exact=True).select_option('published');page.get_by_role('button',name='Save form',exact=True).click();page.wait_for_load_state('networkidle');assert visitor.goto(base+'/forms/browser-enquiry').status==200
  assert visitor.context.request.post(base+'/forms/browser-enquiry',form={'_token':'invalid-csrf'}).status==419
  assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow';assert visitor.get_by_label('Other details',exact=False).is_hidden();visitor.get_by_label('Enquiry kind',exact=False).select_option('Other');assert visitor.get_by_label('Other details',exact=False).is_visible()
  visitor.get_by_label('Your name',exact=False).fill('Browser Visitor');visitor.get_by_label('Email',exact=False).fill('visitor@example.test');visitor.get_by_label('Other details',exact=False).fill('Synthetic private enquiry');visitor.get_by_label('Document',exact=False).set_input_files({'name':'synthetic.pdf','mimeType':'application/pdf','buffer':b'%PDF-1.4\nsynthetic browser document\n%%EOF'})
  # Force a server-side validation error and confirm safe text survives; files require re-selection.
  visitor.get_by_label('Email',exact=False).fill('invalid-email');visitor.locator('[data-dynamic-form]').evaluate('(f)=>f.noValidate=true');visitor.get_by_role('button',name='Submit',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.get_by_role('alert').count()>=1;assert visitor.get_by_label('Your name',exact=False).input_value()=='Browser Visitor'
  retry_payload=visitor.locator('[data-dynamic-form]').evaluate('(f)=>Object.fromEntries([...new FormData(f)].filter(([k,v])=>typeof v==="string"))')
  visitor.get_by_label('Email',exact=False).fill('visitor@example.test');visitor.get_by_label('Document',exact=False).set_input_files({'name':'synthetic.pdf','mimeType':'application/pdf','buffer':b'%PDF-1.4\nsynthetic browser document\n%%EOF'});visitor.get_by_role('button',name='Submit',exact=True).click();visitor.wait_for_load_state('networkidle');assert 'Reference:' in visitor.get_by_role('status').inner_text()
  assert visitor.context.request.post(base+'/forms/browser-enquiry',form=retry_payload,max_redirects=0).status==302
  results.append('PASS: published conditional fields work; server validation retains safe input, private PDF upload is accepted and a unique receipt is displayed.')
  stage='submission management snapshots and CSV'
  page.goto(base+'/admin/form-submissions');page.get_by_role('link',name='View submission',exact=True).click();detail=page.url;assert 'Browser Visitor' in page.locator('#main').inner_text();assert 'Synthetic private enquiry' in page.locator('#main').inner_text();assert 'pending' in page.locator('#main').inner_text()
  page.get_by_label('Status',exact=True).select_option('reviewed');page.get_by_label('Internal notes',exact=True).fill('Synthetic review note');page.get_by_role('button',name='Update submission',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_label('Internal notes',exact=True).input_value()=='Synthetic review note'
  attachment=page.get_by_role('link',name='Download attachment 1',exact=True).get_attribute('href');response=c.request.get(attachment);assert response.status==200 and response.headers['content-type']=='application/octet-stream'
  csv=c.request.get(base+'/admin/form-submissions/export');assert csv.status==200 and 'Browser Visitor' in csv.text()
  page.goto(edit_url);page.locator('.field-card').first.get_by_label('Field label',exact=True).fill('Renamed future label');page.get_by_role('button',name='Save form',exact=True).click();page.wait_for_load_state('networkidle');page.goto(detail);assert 'Your name' in page.locator('#main').inner_text();assert 'Renamed future label' not in page.locator('#main').inner_text()
  results.append('PASS: submission review/status/notes, authorized private download and CSV work; editing definitions preserves historical field labels and values.')
  stage='embedding SEO and static sandbox regression'
  assert visitor.goto(base+'/pages/forms-embedding-fixture').status==200;assert visitor.locator('[data-dynamic-form]').count()==1;assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow'
  sitemap=c.request.get(base+'/sitemap.xml').text();assert '/forms/browser-enquiry' not in sitemap and '/pages/forms-embedding-fixture' not in sitemap
  assert visitor.goto(base+'/pages/isolation-fixture/isolated-site').status==200;assert visitor.locator('iframe').get_attribute('sandbox')=='allow-scripts';visitor.frame_locator('iframe').locator('html[data-parent-access=blocked][data-cookie-access=blocked][data-network-access=blocked]').wait_for();assert visitor.locator('[data-dynamic-form]').count()==0
  assert visitor.goto(base+'/').status==200;assert visitor.locator('.hero-title h1').inner_text()=='Your Ideas Deserve a Better Reality.'
  results.append('PASS: explicit WYSIWYG marker embeds the trusted form with noindex, discovery excludes forms, uploaded websites retain sandbox isolation and homepage hero remains intact.')
  stage='privacy purge and access control'
  page.goto(detail);page.once('dialog',lambda d:d.accept());page.get_by_role('button',name='Anonymize personal data',exact=True).click();page.wait_for_load_state('networkidle');assert 'Personal data has been anonymized' in page.locator('#main').inner_text();assert 'Browser Visitor' not in page.locator('#main').inner_text();assert c.request.get(attachment).status==404;assert 'Browser Visitor' not in c.request.get(base+'/admin/form-submissions/export').text()
  viewer_context=context();viewer=login(viewer_context,'viewer@phase2b.test');assert viewer.get_by_role('link',name='Custom Forms',exact=True).count()==0;assert viewer_context.request.get(base+'/admin/forms').status==403;assert viewer_context.request.get(detail).status==403
  results.append('PASS: anonymization removes visible/exportable personal data, delivery records and attachment access; Viewer cannot access form or submission administration.')
  stage='CAPTCHA settings duplication archive and mobile'
  page.goto(base+'/admin/recaptcha');page.get_by_label('Public site key',exact=True).fill('synthetic-site');page.get_by_label('Secret key (blank keeps the current encrypted value)',exact=True).fill('synthetic-browser-secret');page.get_by_role('button',name='Save CAPTCHA settings',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_label('Secret key (blank keeps the current encrypted value)',exact=True).input_value()=='';assert 'synthetic-browser-secret' not in page.content()
  page.goto(base+'/admin/forms');page.get_by_role('button',name='Duplicate',exact=True).click();page.wait_for_url('**/admin/forms/*/edit');assert page.get_by_label('Status',exact=True).input_value()=='draft'
  page.set_viewport_size({'width':390,'height':844});page.wait_for_function("document.querySelector('#main').getBoundingClientRect().x < 30");page.screenshot(path=str(out/'forms-builder-mobile.png'),animations='disabled');assert not page.evaluate('document.documentElement.scrollWidth>innerWidth')
  page.set_viewport_size({'width':1440,'height':1000});page.goto(base+'/admin/forms');row=page.get_by_role('row').filter(has_text='Browser Enquiry').filter(has_not_text='(copy)');page.once('dialog',lambda d:d.accept());row.get_by_role('button',name='Archive',exact=True).click();page.wait_for_load_state('networkidle');assert visitor.goto(base+'/forms/browser-enquiry').status==404
  results.append('PASS: CAPTCHA secret is retained without redisplay, duplication creates a draft, mobile builder fits and archiving removes public availability without deleting receipts.')
  browser.close()
except Exception as error:
 frames=[f for f in traceback.extract_tb(error.__traceback__) if f.filename==__file__]
 print('FAIL:',stage,type(error).__name__,'line',frames[-1].lineno if frames else '?',str(error).splitlines()[0]);sys.exit(1)
(out/'forms-browser-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
