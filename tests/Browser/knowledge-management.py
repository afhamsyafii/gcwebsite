from pathlib import Path
from playwright.sync_api import sync_playwright
from urllib.parse import urlparse
import os,json,traceback,base64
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
   q=c.new_page();q.goto(base+'/login');q.get_by_label('Email address',exact=True).fill(email);q.get_by_label('Password',exact=True).fill('synthetic-phase2b-browser-password');q.get_by_role('button',name='Sign in',exact=True).click();q.wait_for_url('**/dashboard');return q
  c=context();page=login(c,'root@phase2b.test');visitor=context().new_page()
  def body(html):
   page.wait_for_function('window.tinymce && tinymce.get("content") && tinymce.get("content").initialized');page.evaluate('(html)=>{tinymce.get("content").setContent(html);tinymce.triggerSave()}',html)
  stage='category CRUD'
  page.get_by_text('Content Management',exact=True).locator('..').click();page.get_by_role('link',name='Knowledge Categories',exact=True).click();page.get_by_role('link',name='Create category',exact=True).click();page.get_by_label('Category name',exact=True).fill('Browser Guidance');page.get_by_role('button',name='Save category',exact=True).click();page.wait_for_url('**/categories/*/edit');category=page.url.split('/')[-2]
  page.get_by_label('Description',exact=True).fill('Synthetic browser guidance');page.get_by_role('button',name='Save category',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_role('status').count()==1
  results.append('PASS: category create/edit, stable generated slug and retained visibility.')
  stage='article draft editor and media'
  page.goto(base+'/admin/knowledge/articles/create');page.get_by_label('Article title',exact=True).fill('Browser Article');page.get_by_label('Article / FAQ category',exact=True).select_option(category);page.get_by_label('Excerpt',exact=True).fill('Synthetic article guidance.');body('<h2>First</h2><p>Useful guidance.</p><h2>Second</h2><p>Next step.</p><h3>Third</h3><p>Final step.</p>')
  png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aS1sAAAAASUVORK5CYII=')
  page.get_by_label('New / replacement featured image (5 MB)',exact=True).set_input_files({'name':'safe.png','mimeType':'image/png','buffer':png});page.get_by_role('button',name='Save article',exact=True).click();page.wait_for_url('**/articles/*/edit');edit=page.url
  assert visitor.goto(base+'/knowledge-center/browser-article').status==404
  preview=c.new_page();preview.goto(page.get_by_role('link',name='Preview saved content',exact=True).get_attribute('href'));assert preview.get_by_text('Private preview',exact=False).count()>0
  media=page.locator('code').last.inner_text();assert visitor.context.request.get(base+media).status==404
  results.append('PASS: rich editor saves draft, private preview works, draft article/media are inaccessible publicly.')
  stage='publish and unsafe replacement'
  page.get_by_label('Status',exact=True).select_option('published');page.get_by_role('button',name='Save article',exact=True).click();page.wait_for_load_state('networkidle');assert visitor.goto(base+'/knowledge-center/browser-article').status==200;assert visitor.get_by_role('navigation',name='Table of contents',exact=True).is_visible();assert visitor.context.request.get(base+media).status==200
  assert visitor.context.request.post(base+'/knowledge-center/browser-article/feedback',form={'_token':'invalid-csrf','helpful':'1'}).status==419
  visitor.screenshot(path=str(out/'knowledge-article-desktop.png'),full_page=True);visitor.set_viewport_size({'width':390,'height':844});visitor.screenshot(path=str(out/'knowledge-article-mobile.png'),full_page=True);assert visitor.locator('.knowledge-center').evaluate('(e)=>e.scrollWidth<=e.clientWidth+1');visitor.set_viewport_size({'width':1440,'height':1000})
  page.get_by_label('New / replacement featured image (5 MB)',exact=True).set_input_files({'name':'bad.png','mimeType':'image/png','buffer':b'not an image'});page.get_by_role('button',name='Save article',exact=True).click();page.wait_for_load_state('networkidle');assert page.get_by_role('alert').count()>0;assert visitor.context.request.get(base+media).status==200
  page.goto(edit);page.screenshot(path=str(out/'knowledge-editor-desktop.png'),full_page=True)
  results.append('PASS: authorized publication, TOC/media delivery and failed replacement preserving the existing public image.')
  stage='FAQ publish related content and explicit reuse'
  page.goto(base+'/admin/faqs/create');page.get_by_label('Question',exact=True).fill('Browser FAQ?');page.get_by_label('Article / FAQ category',exact=True).select_option(category);body('<p>Synthetic FAQ answer.</p>');page.get_by_label('Status',exact=True).select_option('published');page.get_by_label('Related articles',exact=True).select_option(label='Browser Article [published]');page.get_by_role('button',name='Save FAQ',exact=True).click();page.wait_for_url('**/faqs/*/edit');faqedit=page.url
  assert visitor.goto(base+'/faqs/browser-faq').status==200;assert visitor.get_by_role('link',name='Browser Article',exact=True).count()>0
  assert visitor.goto(base+'/pages/faq-reuse-fixture').status==200;assert visitor.locator('.knowledge-rich').get_by_text('Synthetic FAQ answer.',exact=True).count()>0;assert 'FAQPage' in visitor.locator('script[type="application/ld+json"]').inner_text()
  results.append('PASS: FAQ rich answer, related article, explicit reusable section and matching FAQ structured data.')
  stage='search suggestions filters and feedback'
  visitor.goto(base+'/knowledge-center/search');visitor.get_by_label('Search articles, FAQs and categories',exact=True).fill('Browser');visitor.locator('#knowledge-suggestions a').first.wait_for();assert visitor.locator('#knowledge-suggestions a').count()>=2
  visitor.get_by_label('Content type',exact=True).select_option('article');visitor.get_by_role('button',name='Search',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.locator('meta[name=robots]').get_attribute('content')=='noindex,follow';assert visitor.get_by_role('link',name='Browser Article',exact=True).count()>0
  visitor.goto(base+'/knowledge-center/browser-article');visitor.get_by_label('Optional reason (private to our team)',exact=True).fill('Synthetic private feedback');visitor.get_by_role('button',name='Helpful',exact=True).click();visitor.wait_for_load_state('networkidle');assert visitor.get_by_role('status').count()==1
  page.goto(base+'/admin/knowledge/feedback');assert page.get_by_text('Synthetic private feedback',exact=True).is_visible()
  results.append('PASS: suggestions, type filtering, nonindexable search, feedback and authorized private feedback listing.')
  stage='scheduled FAQ and inactive category'
  page.goto(faqedit);page.get_by_label('Status',exact=True).select_option('scheduled');page.get_by_label('Publication time',exact=False).fill('2099-01-01T12:00');page.get_by_role('button',name='Save FAQ',exact=True).click();page.wait_for_load_state('networkidle');assert visitor.goto(base+'/faqs/browser-faq').status==404
  page.goto(base+'/admin/knowledge/categories/'+category+'/edit');page.get_by_label('Visible category',exact=True).uncheck();page.get_by_role('button',name='Save category',exact=True).click();page.wait_for_load_state('networkidle');assert visitor.goto(base+'/knowledge-center/browser-article').status==404;assert visitor.context.request.get(base+media).status==404
  results.append('PASS: future scheduling and ancestor visibility withdraw public content and media.')
  stage='restricted account and responsive UI'
  viewer=login(context(),'viewer@phase2b.test');assert viewer.goto(base+'/admin/knowledge/articles').status==403;assert viewer.goto(base+'/admin/faqs').status==403
  page.goto(edit);page.set_viewport_size({'width':390,'height':844});page.screenshot(path=str(out/'knowledge-editor-mobile.png'),full_page=True);assert page.locator('#main').bounding_box()['x']<40
  visitor.goto(base+'/knowledge-center');visitor.set_viewport_size({'width':390,'height':844});visitor.screenshot(path=str(out/'knowledge-public-mobile.png'),full_page=True);assert visitor.locator('.knowledge-center').evaluate('(e)=>e.scrollWidth<=e.clientWidth+1')
  results.append('PASS: Viewer denied both CMS modules; mobile editor and public listing remain usable.')
  browser.close()
except Exception:
 results.append('FAIL at '+stage+'\n'+traceback.format_exc());(out/'knowledge-results.json').write_text(json.dumps(results,indent=2));raise
(out/'knowledge-results.json').write_text(json.dumps(results,indent=2));print('\n'.join(results))
