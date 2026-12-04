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
  visitor=context().new_page();stage='public vacancy discovery and responsive pages'
  assert visitor.goto(base+'/careers').status==200;assert visitor.locator('.career-card').count()==9;assert visitor.get_by_text('Closed vacancy sentinel',exact=True).count()==0
  visitor.get_by_label('Search vacancies',exact=True).fill('Software');visitor.get_by_role('button',name='Find opportunities',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.locator('.career-card').count()==1;assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow'
  visitor.get_by_role('link',name='View position: Software Engineer',exact=True).click();visitor.wait_for_url('**/careers/software-engineer');assert visitor.locator('.career-description h3').inner_text()=='Build useful systems';assert 'JobPosting' not in visitor.locator('script[type="application/ld+json"]').inner_text()
  visitor.screenshot(path=str(out/'careers-detail-desktop.png'),full_page=True)
  for width,label in [(768,'tablet'),(390,'mobile')]:
   visitor.set_viewport_size({'width':width,'height':900});visitor.goto(base+'/careers');assert visitor.locator('.careers-public').evaluate('(e)=>e.scrollWidth<=e.clientWidth+1');visitor.screenshot(path=str(out/('careers-list-'+label+'.png')),full_page=True)
  results.append('PASS: public open vacancies, search/pagination, job details, accurate metadata and responsive desktop/tablet/mobile cards.')
  stage='application validation and consent'
  apply=base+'/careers/software-engineer/apply';assert visitor.goto(apply).status==200;assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow'
  csrf=visitor.context.request.post(apply,form={'_token':'invalid'});assert csrf.status==419;assert 'no-store' in csrf.headers['cache-control'];assert 'noindex' in csrf.headers['x-robots-tag']
  visitor.get_by_label('Full name *',exact=True).fill('Synthetic Browser Applicant');visitor.get_by_label('Email address *',exact=True).fill('invalid-email');visitor.get_by_label('Phone number *',exact=True).fill('0000000000');visitor.get_by_label('Address *',exact=True).fill('Synthetic applicant address');visitor.get_by_label('Expected start date',exact=True).fill('2027-01-01');visitor.get_by_label('Resume *',exact=True).set_input_files({'name':'resume.pdf','mimeType':'application/pdf','buffer':b'%PDF-1.4 synthetic applicant resume'});visitor.locator('[name=consent]').check();visitor.locator('form[data-career-application]').evaluate('(f)=>f.noValidate=true');visitor.get_by_role('button',name='Submit application',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.get_by_role('alert').is_visible();assert visitor.get_by_label('Full name *',exact=True).input_value()=='Synthetic Browser Applicant'
  assert visitor.get_by_label('Email address *',exact=True).get_attribute('aria-describedby')=='email-error';assert visitor.get_by_role('alert').get_by_role('link').first.get_attribute('href')=='#email';assert visitor.get_by_label('Resume *',exact=True).evaluate('(input)=>input.files.length')==0
  visitor.screenshot(path=str(out/'careers-form-mobile.png'),full_page=True)
  results.append('PASS: application form is noindex, CSRF protected, labelled and consent-based; validation preserves safe text and requests fresh file selection.')
  stage='private successful submission and replay'
  visitor.get_by_label('Email address *',exact=True).fill('synthetic-applicant@example.test');visitor.get_by_label('Resume *',exact=True).set_input_files({'name':'resume.pdf','mimeType':'application/pdf','buffer':b'%PDF-1.4 synthetic applicant resume'});visitor.get_by_label('Additional document',exact=True).set_input_files({'name':'extra.pdf','mimeType':'application/pdf','buffer':b'%PDF-1.4 synthetic supporting document'})
  assert visitor.locator('[data-career-filename]').first.inner_text()=='resume.pdf'
  payload=visitor.locator('form[data-career-application]').evaluate('(f)=>Object.fromEntries([...new FormData(f)].filter(([k,v])=>typeof v==="string"))');visitor.get_by_role('button',name='Submit application',exact=True).click();visitor.wait_for_url('**/careers');assert visitor.get_by_role('status').is_visible();assert 'Synthetic Browser Applicant' not in visitor.get_by_role('status').inner_text();assert 'synthetic-applicant@example.test' not in visitor.get_by_role('status').inner_text()
  assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow';assert visitor.locator('.career-reference strong').inner_text().strip()
  visitor.get_by_role('link',name='Explore other opportunities',exact=True).click();visitor.wait_for_url('**/careers?page=1#open-positions');expect(visitor.locator('.career-card')).to_have_count(9);expect(visitor.locator('.career-reference')).to_have_count(0)
  replay=visitor.context.request.post(apply,multipart={**payload,'resume_path':{'name':'resume.pdf','mimeType':'application/pdf','buffer':b'%PDF-1.4 synthetic applicant resume'}},max_redirects=0);assert replay.status==302
  subprocess.check_call(['php','tests/Browser/careers-fixture.php','--assert-submitted']);results.append('PASS: accepted private uploads produce one opaque confirmation and durable receipt; exact replay produces no duplicate application/notification.')
  stage='admin application review status notes and download authorization'
  c=context();admin=login(c,'root@phase2b.test');admin.goto(base+'/admin/applications');admin.get_by_label('Search applicant name, email or phone',exact=True).fill('Synthetic Browser');admin.get_by_role('button',name='Filter applications',exact=True).click();admin.wait_for_load_state('networkidle');admin.get_by_role('link',name='Application details',exact=True).click();detail=admin.url;assert admin.get_by_text('Software Engineer',exact=True).count()>0
  url=admin.get_by_role('link',name='View Resume',exact=True).get_attribute('href');assert visitor.context.request.get(url,max_redirects=0).status==302;download=c.request.get(url);assert download.status==200 and download.headers['content-type']=='application/octet-stream' and 'sandbox' in download.headers['content-security-policy']
  admin.get_by_role('link',name='Edit application',exact=True).click();admin.get_by_label('Internal recruitment notes',exact=True).fill('Synthetic private review notes');admin.get_by_label('Application status',exact=True).select_option('on-hold');admin.get_by_role('button',name='Update Application',exact=True).click();admin.wait_for_url(detail);assert admin.get_by_text('Synthetic private review notes',exact=True).is_visible();assert admin.get_by_text('on-hold',exact=True).is_visible()
  admin.get_by_role('link',name='Edit application',exact=True).click();admin.get_by_label('Replace resume',exact=True).set_input_files({'name':'fake.pdf','mimeType':'application/pdf','buffer':b'not a PDF'});admin.get_by_role('button',name='Update Application',exact=True).click();admin.wait_for_load_state('networkidle');assert admin.get_by_role('alert').count()>0;assert c.request.get(url).status==200
  results.append('PASS: authorized HR review shows correct job title, supports on-hold and private notes; downloads are permission protected and failed replacement preserves the original.')
  stage='vacancy management closure and history preservation'
  admin.goto(base+'/admin/careers?q=Software');admin.get_by_role('link',name='Edit vacancy',exact=True).click();editjob=admin.url;admin.get_by_label('Status',exact=True).select_option('closed');admin.get_by_role('button',name='Update',exact=True).click();admin.wait_for_url('**/admin/careers');assert visitor.goto(base+'/careers/software-engineer').status==404;assert visitor.goto(apply).status==404
  admin.goto(base+'/admin/careers?q=Software');admin.once('dialog',lambda d:d.accept());admin.get_by_role('button',name='Delete vacancy',exact=True).click();admin.wait_for_load_state('networkidle');assert admin.get_by_role('alert').is_visible();assert 'historical applications' in admin.get_by_role('alert').inner_text();assert c.request.get(detail).status==200
  viewer=login(context(),'viewer@phase2b.test');assert viewer.goto(base+'/admin/applications').status==403;assert viewer.context.request.get(url,max_redirects=0).status==403;viewer.goto(base+'/notifications');assert viewer.get_by_text('New Job Application',exact=True).count()==0
  results.append('PASS: closing withdraws all job/apply URLs, deletion retains historical applications, and Viewer cannot read recruitment records/documents/notifications.')
  stage='authorized deletion and file revocation'
  admin.goto(base+'/admin/applications?q=Synthetic');admin.once('dialog',lambda d:d.accept());admin.get_by_role('button',name='Delete application',exact=True).click();admin.wait_for_load_state('networkidle');assert c.request.get(url).status==404;xml=c.request.get(base+'/sitemap.xml').text();assert '/careers/software-engineer' not in xml and '/apply' not in xml
  results.append('PASS: authorized deletion removes applicant access and private downloads after commit; closed jobs and application URLs remain outside sitemap discovery.')
  browser.close()
except Exception:
 results.append('FAIL at '+stage+'\n'+traceback.format_exc());(out/'careers-results.json').write_text(json.dumps(results,indent=2));raise
(out/'careers-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
