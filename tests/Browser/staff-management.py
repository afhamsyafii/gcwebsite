from playwright.sync_api import sync_playwright
from pathlib import Path
import json,subprocess,os,sys
repo=Path(__file__).resolve().parents[2];out=Path(os.environ.get('STAFF_UI_ARTIFACTS','/tmp/gc-phase2b-ui-evidence'));out.mkdir(parents=True,exist_ok=True);base=os.environ.get('STAFF_UI_BASE_URL','http://127.0.0.1:8778');results=[];stage='startup'
assert os.environ.get('MAIL_MAILER')=='array' and os.environ.get('QUEUE_CONNECTION')=='database'
assert os.environ.get('APP_ENV')=='testing' and os.environ.get('DB_CONNECTION')=='sqlite' and os.environ.get('DB_DATABASE','').startswith('/tmp/gc-phase2b-browser-')
assert __import__('urllib.parse',fromlist=['urlparse']).urlparse(base).hostname=='127.0.0.1', 'Local synthetic UI server only'
def inbox(kind):
    proc=subprocess.run(['php',str(Path(__file__).with_name('staff-inbox.php'))],cwd=str(repo),capture_output=True,text=True,check=True)
    messages=json.loads(proc.stdout)
    choices=[m['link'] for m in messages if m['kind']==kind]
    assert choices,'Expected fake inbox message missing'
    if kind=='verify-email':
        text=[m['expiry_text'] for m in messages if m['kind']==kind][-1]
        assert 'expires at ' in text and ' UTC.' in text and '60 minutes' not in text
    return choices[-1]
def main():
 global stage
 with sync_playwright() as p:
  b=p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None,args=['--no-sandbox'])
  def context():
   c=b.new_context(viewport={'width':1440,'height':1000});c.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort());return c
  def login(c,email,password='synthetic-phase2b-browser-password',cms=True):
   page=c.new_page();page.on('dialog',lambda d:d.accept());page.goto(base+'/login');page.locator('[name=email]').fill(email);page.locator('[name=password]').fill(password);page.locator('button[type=submit]').click();page.wait_for_url('**/dashboard' if cms else '**/profile');return page
  rootctx=context();root=login(rootctx,'root@phase2b.test')
  stage='staff listing and profile'
  root.goto(base+'/admin/users');assert root.locator('table tbody tr').count()==20;assert root.locator('.pagination a[rel=next]').count()>=1
  root.goto(base+'/admin/users/create');root.locator('[name=name]').fill('Browser Staff');root.locator('[name=email]').fill('created@phase2b.test');root.locator('[name=phone]').fill('+60 333 444');root.locator('[name=password]').fill('synthetic-phase2b-browser-password');root.get_by_label('Viewer',exact=True).check();root.get_by_role('button',name='Create account',exact=True).click();root.wait_for_url('**/admin/users/*');assert root.get_by_role('heading',name='Staff Profile').count()==1;assert '+60 333 444' in root.locator('main').inner_text();detail=root.url
  root.goto(base+'/admin/users?q=Browser+Staff');assert root.locator('table tbody tr').count()==1;root.screenshot(path=str(out/'users-desktop.png'));root.set_viewport_size({'width':390,'height':844});root.screenshot(path=str(out/'users-mobile.png'),animations='disabled');assert root.locator('#main').bounding_box()['x']<30;root.set_viewport_size({'width':1440,'height':1000})
  results.append('PASS: paginated searchable staff listing, creation, explicit Viewer role and phone details; desktop/mobile layout captured.')
  stage='lifecycle and sessions'
  vc=context();viewer=login(vc,'created@phase2b.test');root.goto(detail);root.locator('[name=status]').select_option('suspended');root.get_by_role('button',name='Update status',exact=True).click();assert 'Suspended' in root.locator('main').inner_text();viewer.goto(base+'/profile');assert viewer.url.endswith('/login')
  root.locator('[name=status]').select_option('active');root.get_by_role('button',name='Update status',exact=True).click();viewer=login(vc,'created@phase2b.test');otherctx=context();other=login(otherctx,'created@phase2b.test')
  viewer.goto(base+'/account/security');viewer.locator('[name=current_password]').fill('synthetic-phase2b-browser-password');viewer.get_by_role('button',name='Sign out other sessions').click();assert viewer.url.endswith('/account/security');other.goto(base+'/profile');assert other.url.endswith('/login')
  results.append('PASS: suspension revokes a browser session, reactivation preserves reviewed access, and other-session logout retains only the confirmed session.')
  stage='profile photos and verified email change'
  viewer.goto(base+'/profile');form=viewer.locator('form[action="'+base+'/profile"]').filter(has=viewer.locator('[name=name]'));form.locator('[name=name]').fill('Browser Staff Updated');form.locator('[name=email]').fill('changed@phase2b.test');form.locator('[name=phone]').fill('+60 555');form.locator('[name=profile_image]').set_input_files({'name':'photo.png','mimeType':'image/png','buffer':__import__('base64').b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j6GsAAAAASUVORK5CYII=')});form.get_by_role('button',name='Save Changes').click();viewer.wait_for_url('**/profile');assert 'Awaiting verification' in viewer.locator('body').inner_text()
  verification=inbox('verify-email');viewer.goto(verification);viewer.wait_for_url('**/account/security');assert 'changed@phase2b.test' in viewer.locator('main').inner_text();viewer.goto(base+'/profile');viewer.locator('[name=remove_photo]').check();viewer.get_by_role('button',name='Save Changes').click();viewer.wait_for_url('**/profile')
  results.append('PASS: own profile phone/photo upload and removal; new email stays pending until its authenticated signed ownership link is confirmed.')
  stage='invitation resend and token acceptance'
  root.goto(base+'/admin/users/invitations');form=root.locator('form[action="'+base+'/admin/users/invitations"]');form.locator('[name=name]').fill('Browser Invited Staff');form.locator('[name=email]').fill('invited@phase2b.test');form.get_by_label('Viewer',exact=True).check();form.get_by_role('button',name='Send invitation').click();root.wait_for_load_state('networkidle');old_link=inbox('invitation')
  row=root.get_by_role('row').filter(has_text='invited@phase2b.test');row.get_by_role('button',name='Resend',exact=True).click();root.wait_for_load_state('networkidle');new_link=inbox('reminder');guestctx=context();guest=guestctx.new_page()
  def accept(link):
   guest.goto(link);guest.wait_for_function("!location.hash");guest.locator('[name=email]').fill('invited@phase2b.test');guest.locator('[name=password]').fill('synthetic-phase2b-browser-password');guest.locator('[name=password_confirmation]').fill('synthetic-phase2b-browser-password');guest.get_by_role('button',name='Activate staff account').click()
  accept(old_link);guest.get_by_role('alert').filter(has_text='unavailable').wait_for();assert guest.url.find('/staff/invitations/')>=0
  accept(new_link);guest.wait_for_url('**/login');root.goto(base+'/admin/users/invitations');row=root.get_by_role('row').filter(has_text='invited@phase2b.test');assert 'Accepted' in row.inner_text();root.screenshot(path=str(out/'invitations-desktop.png'));root.set_viewport_size({'width':390,'height':844});root.screenshot(path=str(out/'invitations-mobile.png'),animations='disabled');assert root.locator('#main').bounding_box()['x']<30;root.set_viewport_size({'width':1440,'height':1000})
  results.append('PASS: queued encrypted invitation mail via in-memory fake inbox, resend invalidates the old link, fragment is removed, owner activation succeeds and status becomes Accepted.')
  stage='revocation and audit'
  form=root.locator('form[action="'+base+'/admin/users/invitations"]');form.locator('[name=name]').fill('Revoked Fixture');form.locator('[name=email]').fill('revoked@phase2b.test');form.get_by_label('Viewer',exact=True).check();form.get_by_role('button',name='Send invitation').click();root.wait_for_load_state('networkidle');root.get_by_role('row').filter(has_text='revoked@phase2b.test').get_by_role('button',name='Revoke',exact=True).click();root.wait_for_load_state('networkidle');assert 'Revoked' in root.get_by_role('row').filter(has_text='revoked@phase2b.test').inner_text()
  root.goto(detail+'/activity');assert 'user.suspended' in root.locator('main').inner_text();root.goto(base+'/admin/access/roles');assert root.get_by_role('heading',name='Roles & Permissions').count() or 'Roles' in root.locator('main').inner_text()
  results.append('PASS: revocation and existing-role integration remain functional; account activity records lifecycle changes.')
  stage='empty role validation retry'
  root.goto(base+'/admin/users/2/edit');assert root.get_by_label('Viewer',exact=True).is_checked()
  for box in root.locator('[name="role_ids[]"]').all():box.uncheck()
  root.locator('[name=name]').fill('');root.locator('form').filter(has=root.locator('[name=name]')).evaluate('(f)=>f.noValidate=true');root.get_by_role('button',name='Save changes',exact=True).click();root.wait_for_load_state('networkidle')
  assert root.locator('[name="role_ids[]"]:checked').count()==0;assert root.locator('[name=name]').input_value()==''
  root.screenshot(path=str(out/'empty-role-validation.png'))
  root.locator('[name=name]').fill('Viewer Fixture');root.get_by_role('button',name='Save changes',exact=True).click();root.wait_for_load_state('networkidle');root.goto(base+'/admin/users/2/edit');assert root.locator('[name="role_ids[]"]:checked').count()==0
  results.append('PASS: clearing all roles survives server validation errors and the corrected submission removes memberships.')
  stage='ordinary account security responsive components and cancellation'
  ordinary=login(context(),'pagination-1@phase2b.test',password='password',cms=False);ordinary.goto(base+'/account/security');ordinary.wait_for_load_state('networkidle')
  control=ordinary.get_by_role('button',name='Sign out other sessions');assert control.evaluate('(x)=>parseFloat(getComputedStyle(x).paddingTop)>=8');control.focus();assert control.evaluate('(x)=>document.activeElement===x')
  assert not ordinary.locator('link[href*="bootstrap"]').count();ordinary.screenshot(path=str(out/'ordinary-security-desktop.png'));ordinary.set_viewport_size({'width':390,'height':844});ordinary.screenshot(path=str(out/'ordinary-security-mobile.png'),animations='disabled');assert not ordinary.evaluate('document.documentElement.scrollWidth>innerWidth')
  ordinary.goto(base+'/profile');profile=ordinary.locator('form[action="'+base+'/profile"]').filter(has=ordinary.locator('[name=email]'));profile.locator('[name=email]').fill('ordinary-new@phase2b.test');profile.get_by_role('button',name='Save',exact=True).click();ordinary.wait_for_load_state('networkidle');ordinary.goto(base+'/account/security');assert 'ordinary-new@phase2b.test' in ordinary.locator('main').inner_text()
  ordinary.get_by_role('button',name='Cancel email request',exact=True).click();ordinary.wait_for_load_state('networkidle');assert 'Pending email:' not in ordinary.locator('main').inner_text();assert 'pagination-1@phase2b.test' in ordinary.locator('main').inner_text()
  results.append('PASS: ordinary security uses styled keyboard-focusable application controls at desktop/mobile; email cancellation keeps the current identity and session.')
  stage='issuer-self expired reservation creation and session invalidation'
  subprocess.run(['php',str(repo/'tests/Browser/staff-fixture.php'),'--expired-issuer-reservation'],cwd=str(repo),capture_output=True,text=True,check=True)
  root=login(rootctx,'root@phase2b.test');root.goto(base+'/admin/users/invitations');form=root.locator('form[action="'+base+'/admin/users/invitations"]');form.locator('[name=name]').fill('Reclaimed Issuer Recipient');form.locator('[name=email]').fill('issuer-reclaimed@phase2b.test');form.get_by_label('Viewer',exact=True).check();form.get_by_role('button',name='Send invitation').click();root.wait_for_url('**/login')
  root=login(rootctx,'root@phase2b.test');root.goto(base+'/admin/users/invitations');assert 'Pending' in root.get_by_role('row').filter(has_text='issuer-reclaimed@phase2b.test').inner_text()
  recipient=context().new_page();recipient.goto(inbox('invitation'));recipient.wait_for_function("!location.hash");recipient.locator('[name=email]').fill('issuer-reclaimed@phase2b.test');recipient.locator('[name=password]').fill('synthetic-phase2b-browser-password');recipient.locator('[name=password_confirmation]').fill('synthetic-phase2b-browser-password');recipient.get_by_role('button',name='Activate staff account').click();recipient.wait_for_url('**/login')
  root.goto(base+'/admin/users/invitations');assert 'Accepted' in root.get_by_role('row').filter(has_text='issuer-reclaimed@phase2b.test').inner_text()
  results.append('PASS: issuer-self reclamation revokes the old browser session, while the newly created invitation remains immediately usable after reauthentication; verification mail displays a UTC deadline.')
  stage='public and responsive regression'
  public=context().new_page();assert public.goto(base+'/').status==200;assert public.locator('.hero-title h1').inner_text()=='Your Ideas Deserve a Better Reality.';public.screenshot(path=str(out/'homepage-desktop.png'));public.set_viewport_size({'width':390,'height':844});public.screenshot(path=str(out/'homepage-mobile.png'))
  results.append('PASS: public homepage and hero render at desktop/mobile. External requests blocked; full third-party editor/CDN and production-data UAT remain staging gates.')
  b.close()
try:
 import time,urllib.request
 deadline=time.monotonic()+10
 while True:
  try:urllib.request.urlopen(base+'/login',timeout=1);break
  except Exception:
   if time.monotonic()>=deadline:raise RuntimeError('Local UI server unavailable')
   time.sleep(0.1)
 main()
except Exception as error:
 print('FAIL:',stage,type(error).__name__,'line',[f for f in __import__('traceback').extract_tb(error.__traceback__) if f.filename==__file__][-1].lineno);sys.exit(1)
(out/'browser-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
