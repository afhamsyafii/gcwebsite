from playwright.sync_api import sync_playwright
from pathlib import Path
import os,json,sys,io,zipfile
base=os.environ.get('STAFF_UI_BASE_URL','http://127.0.0.1:8778')
out=Path(os.environ.get('STAFF_UI_ARTIFACTS','/tmp/gc-phase2b-ui-evidence'));out.mkdir(parents=True,exist_ok=True)
assert os.environ.get('APP_ENV')=='testing' and os.environ.get('MAIL_MAILER')=='array'
assert os.environ.get('DB_DATABASE','').startswith('/tmp/gc-phase2b-browser-')
assert __import__('urllib.parse',fromlist=['urlparse']).urlparse(base).hostname=='127.0.0.1'
results=[];stage='startup'
try:
 with sync_playwright() as p:
  b=p.chromium.launch(executable_path='/usr/bin/chromium' if Path('/usr/bin/chromium').exists() else None,args=['--no-sandbox'])
  context=b.new_context(viewport={'width':1440,'height':1000});context.route('**/*',lambda r:r.continue_() if r.request.url.startswith(base+'/') else r.abort())
  page=context.new_page()
  def login(email):
   page.goto(base+'/login');page.locator('[name=email]').fill(email);page.locator('[name=password]').fill('synthetic-phase2b-browser-password');page.get_by_role('button',name='Log in',exact=True).click();page.wait_for_url('**/dashboard')
  login('root@phase2b.test')
  stage='group create and edit'
  page.goto(base+'/admin/page-groups');page.get_by_role('button',name='Create page group',exact=True).click();modal=page.locator('.modal.show');modal.locator('[name=group_name]').fill('Browser pages');modal.locator('[name=slug]').fill('browser-pages');modal.get_by_role('button',name='Create group',exact=True).click();page.wait_for_load_state()
  row=page.get_by_role('row').filter(has_text='Browser pages');row.get_by_role('button',name='Edit',exact=True).click();modal=page.locator('.modal.show');modal.locator('[name=group_name]').fill('Browser pages renamed');modal.get_by_role('button',name='Save changes',exact=True).click();page.wait_for_load_state();assert 'browser-pages' in page.get_by_role('row').filter(has_text='Browser pages renamed').inner_text()
  page.get_by_role('row').filter(has_text='Browser pages renamed').get_by_role('link',name='View pages',exact=True).click();listing=page.url
  page.screenshot(path=str(out/'custom-page-groups-desktop.png'))
  results.append('PASS: group create/edit modal uses existing page permissions and keeps its URL on a display-name edit.')
  stage='WYSIWYG create render edit deactivate delete'
  page.get_by_role('link',name='Create New Pages',exact=True).click();page.locator('[name=page_name]').fill('Browser article');page.wait_for_function("window.tinymce && tinymce.get('content') && tinymce.get('content').initialized");page.evaluate("tinymce.get('content').setContent('<p><strong>Browser rich text</strong></p>')");page.get_by_label('Active / Published',exact=True).check();page.get_by_role('button',name='Create page',exact=True).click();page.wait_for_url(listing)
  public=context.new_page();assert public.goto(base+'/pages/browser-pages/browser-article').status==200;assert public.locator('strong').filter(has_text='Browser rich text').count()==1
  row=page.get_by_role('row').filter(has_text='Browser article');row.locator('a[href$="/edit"]').click();edit=page.url;page.locator('[name=page_name]').fill('Browser article renamed');page.get_by_role('button',name='Save changes',exact=True).click();page.wait_for_url(listing);assert public.goto(base+'/page/browser-article').status==200
  page.goto(edit);page.get_by_label('Active / Published',exact=True).uncheck();page.get_by_role('button',name='Save changes',exact=True).click();page.wait_for_url(listing);assert public.goto(base+'/page/browser-article').status==404
  page.once('dialog',lambda d:d.accept());page.get_by_role('row').filter(has_text='Browser article renamed').locator('button[type=submit]').click();page.wait_for_url(listing);assert public.goto(base+'/page/browser-article').status==404
  results.append('PASS: bundled WYSIWYG saves formatting; unrelated edits retain the slug; deactivation and soft deletion remove public access.')
  stage='HTML upload and failed ZIP replacement'
  page.get_by_role('link',name='Create New Pages',exact=True).click();page.locator('[name=page_name]').fill('Browser upload');page.locator('[name=page_type]').select_option('html');page.locator('[name=html_file]').set_input_files({'name':'page.html','mimeType':'text/html','buffer':b'<html><body><h1>HTML upload retained</h1></body></html>'});page.get_by_label('Active / Published',exact=True).check();page.get_by_role('button',name='Create page',exact=True).click();page.wait_for_url(listing)
  page.get_by_role('row').filter(has_text='Browser upload').locator('a[href$="/edit"]').click();edit=page.url;page.locator('[name=page_type]').select_option('static');page.locator('[name=static_zip]').set_input_files({'name':'invalid.zip','mimeType':'application/zip','buffer':b'inert non-archive'});page.get_by_role('button',name='Save changes',exact=True).click();page.wait_for_url(edit);assert page.locator('.alert-danger').is_visible()
  assert public.goto(base+'/pages/browser-pages/browser-upload').status==200;assert public.frame_locator('iframe[sandbox]').locator('h1').inner_text()=='HTML upload retained'
  results.append('PASS: HTML upload renders in an isolated frame; invalid ZIP replacement returns validation feedback and retains the original published bytes.')
  stage='ZIP replacement and local asset loading'
  data=io.BytesIO()
  with zipfile.ZipFile(data,'w',zipfile.ZIP_DEFLATED) as z:
   z.writestr('wrapper/index.html','<html><head><link rel="stylesheet" href="style.css"></head><body><h1 id="zip">ZIP replacement</h1><script src="script.js"></script></body></html>');z.writestr('wrapper/style.css','#zip{color:rgb(22,44,66)}');z.writestr('wrapper/script.js',"document.documentElement.dataset.loaded='yes';")
  page.locator('[name=page_type]').select_option('static');page.locator('[name=static_zip]').set_input_files({'name':'site.zip','mimeType':'application/zip','buffer':data.getvalue()});page.get_by_role('button',name='Save changes',exact=True).click();page.wait_for_url(listing);public.goto(base+'/pages/browser-pages/browser-upload');frame=public.frame_locator('iframe[sandbox]');frame.locator('html[data-loaded=yes]').wait_for();assert frame.locator('#zip').evaluate('(e)=>getComputedStyle(e).color')=='rgb(22, 44, 66)'
  results.append('PASS: valid wrapper-folder ZIP replaces HTML atomically and its relative CSS/JavaScript load through approved asset routes.')
  stage='opaque-origin sandbox and public visual smoke'
  assert public.goto(base+'/pages/isolation-fixture/isolated-site').status==200;frame=public.frame_locator('iframe[sandbox]');frame.locator('html[data-script-loaded=yes][data-parent-access=blocked][data-cookie-access=blocked][data-network-access=blocked]').wait_for();assert frame.locator('#fixture').evaluate('(e)=>getComputedStyle(e).color')=='rgb(12, 34, 56)';assert public.locator('body').get_attribute('data-custom-page-escape') is None
  src=public.locator('iframe[sandbox]').get_attribute('src');response=context.request.get(src);assert response.status==200 and 'sandbox allow-scripts;' in response.headers['content-security-policy'] and 'allow-same-origin' not in response.headers['content-security-policy']
  public.screenshot(path=str(out/'custom-page-static-desktop.png'));public.set_viewport_size({'width':390,'height':844});public.screenshot(path=str(out/'custom-page-static-mobile.png'));assert public.goto(base+'/').status==200;assert public.locator('.hero-title h1').inner_text()=='Your Ideas Deserve a Better Reality.'
  results.append('PASS: local uploaded CSS/JS work while parent DOM, cookies and fetch are blocked; direct document has CSP sandbox; desktop/mobile and homepage hero captured.')
  stage='group empty deletion and Viewer denial'
  page.goto(base+'/admin/page-groups');page.get_by_role('button',name='Create page group',exact=True).click();modal=page.locator('.modal.show');modal.locator('[name=group_name]').fill('Empty browser group');modal.get_by_role('button',name='Create group',exact=True).click();page.wait_for_load_state();page.once('dialog',lambda d:d.accept());page.get_by_role('row').filter(has_text='Empty browser group').get_by_role('button',name='Delete',exact=True).click();page.wait_for_load_state();assert page.get_by_role('row').filter(has_text='Empty browser group').count()==0
  context.clear_cookies();login('viewer@phase2b.test');page.goto(base+'/admin/page-groups');assert page.get_by_role('button',name='Create page group',exact=True).count()==0;assert context.request.get(base+'/admin/pages/create').status==403
  results.append('PASS: empty group deletion works; Viewer can inspect groups but has no creation controls or direct create access.')
  b.close()
except Exception as error:
 print('FAIL:',stage,type(error).__name__,'line',[f for f in __import__('traceback').extract_tb(error.__traceback__) if f.filename==__file__][-1].lineno);sys.exit(1)
(out/'custom-page-browser-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
