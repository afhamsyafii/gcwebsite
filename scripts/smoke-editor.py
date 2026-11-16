#!/usr/bin/env python3
"""Optional local Chromium smoke test; requires Python Playwright and Chromium."""
import functools
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
import json
from pathlib import Path
import re
import threading
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
class QuietHandler(SimpleHTTPRequestHandler):
    def log_message(self, *args):
        pass

server = ThreadingHTTPServer(('127.0.0.1', 0), functools.partial(QuietHandler, directory=str(root / 'public')))
threading.Thread(target=server.serve_forever, daemon=True).start()
origin = f'http://127.0.0.1:{server.server_port}'
plugins = re.search(r"plugins:\s*'([^']+)'", (root / 'resources/js/admin.js').read_text()).group(1)
try:
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
        page = browser.new_page()
        errors = []
        page.on('pageerror', lambda error: errors.append(str(error)))
        page.route('**/*', lambda route: route.continue_() if route.request.url.startswith(origin + '/') else route.abort())
        page.goto(origin)
        page.set_content('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><textarea id="content"></textarea></body></html>')
        page.add_script_tag(url=origin + '/vendor/tinymce/tinymce.min.js')
        result = page.evaluate('''async plugins => {
            const editors = await tinymce.init({selector:'#content', license_key:'gpl', plugins,
                toolbar:'undo redo | bold italic | link image | table media | code'});
            const editor = editors[0];
            editor.setContent('<h2>Heading</h2><p><strong>Formatted content</strong> <a href="https://example.test">Link</a></p><table><tr><td>Cell</td></tr></table>');
            return {version:tinymce.majorVersion+'.'+tinymce.minorVersion, ready:editor.initialized,
                html:editor.getContent(), toolbar:!!document.querySelector('[role="toolbar"]')};
        }''', plugins)
        assert result['ready'] and result['toolbar'], result
        assert '<strong>Formatted content</strong>' in result['html'] and '<table' in result['html'] and 'https://example.test' in result['html'], result
        assert not errors, errors
        page.wait_for_load_state('networkidle')
        print(json.dumps({'version':result['version'], 'editor_smoke':'passed', 'page_errors':errors}))
        browser.close()
finally:
    server.shutdown()
