from pathlib import Path
from playwright.sync_api import sync_playwright
from urllib.parse import urlparse
import json,os,subprocess,traceback
base=os.environ.get('STAFF_UI_BASE_URL','http://127.0.0.1:8778');out=Path(os.environ.get('STAFF_UI_ARTIFACTS','/tmp/gc-phase2b-ui-evidence'));out.mkdir(parents=True,exist_ok=True)
assert os.environ.get('APP_ENV')=='testing' and os.environ.get('MAIL_MAILER')=='array' and os.environ.get('QUEUE_CONNECTION')=='database'
assert os.environ.get('DB_DATABASE','').startswith('/tmp/gc-phase2b-browser-') and urlparse(base).hostname=='127.0.0.1'
results=[];stage='startup';files=Path('/tmp/gc-branding-browser-files')
try:
 with sync_playwright() as p:
  browser=p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None,args=['--no-sandbox'])
  def context():
   c=browser.new_context(viewport={'width':1440,'height':1100});c.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort());return c
  def login(c,email):
   page=c.new_page();page.goto(base+'/login');page.get_by_label('Email address',exact=True).fill(email);page.get_by_label('Password',exact=True).fill('synthetic-branding-password');page.get_by_role('button',name='Sign in',exact=True).click();page.wait_for_url('**/dashboard' if email=='root@branding.test' else '**/profile');return page
  c=context();admin=login(c,'root@branding.test');settings=base+'/admin/company-setting';stage='first setup and complete form'
  assert admin.goto(settings).status==200;assert admin.locator('[name=_version]').input_value()=='new'
  names=admin.locator('form[data-company-profile]').evaluate('(f)=>[...f.elements].map(e=>e.name).filter(Boolean)')
  for field in ['company_name','brand_name','logo_path','favicon_path','email','phone','address','operating_hour','meta_description','meta_keywords','map_embed','facebook','instagram','youtube','tiktok']:assert field in names,field
  admin.get_by_label('Company Name',exact=True).fill('Synthetic Branding Company');admin.get_by_label('Brand Name',exact=True).fill('Synthetic Brand');admin.get_by_label('Email',exact=True).fill('office@example.test');admin.get_by_label('Phone',exact=True).fill('+60 123456789');admin.get_by_label('Address',exact=True).fill('Existing synthetic address');admin.get_by_label('Operating Hours',exact=True).fill('Existing hours');admin.get_by_label('Meta Description',exact=True).fill('Existing description');admin.get_by_label('Meta Keywords',exact=True).fill('Existing keywords');admin.get_by_label('Map Embed',exact=True).fill('https://www.google.com/maps/embed?pb=synthetic');admin.get_by_label('Facebook',exact=True).fill('https://example.test/facebook');admin.get_by_label('Logo',exact=True).set_input_files(files/'logo.png');admin.get_by_label('Favicon',exact=True).set_input_files(files/'favicon.ico');admin.get_by_role('button',name='Save',exact=True).click();admin.wait_for_load_state('networkidle');assert admin.get_by_role('status').is_visible()
  def previews(page):return [page.locator('form[data-company-profile] img[alt="'+name+'"]').get_attribute('src') for name in ['Logo','Favicon']]
  original=previews(admin)
  for url in original:assert c.request.get(url).status==200
  results.append('PASS: first-time company creation, one valid cross-column form, all existing fields and genuine ICO/logo previews.')
  stage='text only and responsive settings'
  admin.get_by_label('Company Name',exact=True).fill('Updated Synthetic Company');admin.get_by_role('button',name='Save',exact=True).click();admin.wait_for_load_state('networkidle');assert previews(admin)==original;assert admin.get_by_label('Map Embed',exact=True).input_value()=='https://www.google.com/maps/embed?pb=synthetic';assert admin.get_by_label('Facebook',exact=True).input_value()=='https://example.test/facebook';assert admin.get_by_label('Operating Hours',exact=True).input_value()=='Existing hours'
  for width in [1440,768,390]:
   admin.set_viewport_size({'width':width,'height':1100});admin.reload();assert admin.evaluate('document.documentElement.scrollWidth<=innerWidth+1');admin.screenshot(path=str(out/('branding-settings-'+str(width)+'.png')),full_page=True)
  results.append('PASS: text-only edits retain both branding references and unrelated validated values; desktop/tablet/mobile settings cards and labels preserved.')
  stage='independent replacements and historical retention'
  admin.get_by_label('Logo',exact=True).set_input_files(files/'logo.png');admin.get_by_role('button',name='Save',exact=True).click();admin.wait_for_load_state('networkidle');logo_only=previews(admin);assert logo_only[0]!=original[0] and logo_only[1]==original[1]
  admin.get_by_label('Favicon',exact=True).set_input_files(files/'favicon.ico');admin.get_by_role('button',name='Save',exact=True).click();admin.wait_for_load_state('networkidle');current=previews(admin);assert current[0]==logo_only[0] and current[1]!=logo_only[1]
  for url in original+logo_only+current:assert c.request.get(url).status==200
  results.append('PASS: separate logo/favicon replacement, verified live references and conservative retention of historical/shared public assets.')
  stage='invalid replacement and stale editing'
  admin.get_by_label('Favicon',exact=True).set_input_files(files/'bad.ico');admin.get_by_role('button',name='Save',exact=True).click();admin.wait_for_load_state('networkidle');assert admin.get_by_role('alert').is_visible();assert previews(admin)==current
  stale=c.new_page();stale.goto(settings);old_version=stale.locator('[name=_version]').input_value();admin.goto(settings);admin.get_by_label('Brand Name',exact=True).fill('Latest Synthetic Brand');admin.get_by_role('button',name='Save',exact=True).click();admin.wait_for_load_state('networkidle')
  stale.get_by_label('Brand Name',exact=True).fill('Stale Brand');stale.get_by_label('Favicon',exact=True).set_input_files(files/'bad.ico');stale.get_by_role('button',name='Save',exact=True).click();stale.wait_for_load_state('networkidle');assert stale.get_by_role('alert').is_visible();assert stale.locator('[name=_version]').input_value()==old_version;stale.get_by_label('Favicon',exact=True).set_input_files(files/'favicon.ico');
  with stale.expect_response(lambda r:r.request.method=='POST' and '/admin/company-setting' in r.url) as response:stale.get_by_role('button',name='Save',exact=True).click()
  assert response.value.status==409;admin.goto(settings);assert admin.get_by_label('Brand Name',exact=True).input_value()=='Latest Synthetic Brand';assert previews(admin)==current
  results.append('PASS: invalid ICO leaves original references/bytes intact and validation redirects retain the original stale version: corrected retries return 409 without overwriting newer settings.')
  stage='permissions revocation and frontend branding'
  reader=login(context(),'reader@branding.test');reader.goto(settings);assert reader.get_by_role('button',name='Save',exact=True).count()==0;assert reader.context.request.post(settings,form={'company_name':'denied'}).status==419;assert reader.context.request.post(settings,form={'_token':reader.locator('form[data-company-profile] [name=_token]').input_value(),'_version':reader.locator('form[data-company-profile] [name=_version]').input_value(),'company_name':'denied'}).status==403
  operator=login(context(),'operator@branding.test');operator.goto(settings);subprocess.check_call(['php','tests/Browser/branding-fixture.php','--revoke']);operator.get_by_label('Company Name',exact=True).fill('Revoked edit');operator.get_by_role('button',name='Save',exact=True).click();operator.wait_for_url('**/login');admin.goto(settings);assert admin.get_by_label('Company Name',exact=True).input_value()=='Updated Synthetic Company'
  visitor=context().new_page();assert visitor.goto(base+'/').status==200;assert visitor.locator('#header .logo img').get_attribute('src')==current[0];assert visitor.locator('#footer .footer-about img').get_attribute('src')==current[0];assert visitor.locator('link[rel=icon]').get_attribute('href')==current[1];assert admin.locator('.admin-brand-link img').get_attribute('src')==current[0];assert admin.locator('link[rel=icon]').get_attribute('href')==current[1]
  results.append('PASS: permission-aware Save, CSRF, revoked-session denial and unchanged public/admin branding delivery through the existing storage mapping.')
  browser.close()
except Exception:
 results.append('FAIL at '+stage+'\n'+traceback.format_exc());(out/'branding-results.json').write_text(json.dumps(results,indent=2));raise
(out/'branding-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
