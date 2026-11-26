"""Create the safe ZIP sample with a wrapper, nested resources and an ES module."""

from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo


def write_package(target):
    repo = Path(__file__).resolve().parents[4]
    with ZipFile(target, 'w', ZIP_DEFLATED) as archive:
        files = {
            'index.html': '''<!doctype html><html lang="en"><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Studio Atlas</title>
<link rel="stylesheet" href="css/nested/site.css">
<header><span class="icon" aria-hidden="true">&#xf2d1;</span><h1>Studio Atlas</h1>
<button type="button" id="menu" aria-controls="routes" aria-expanded="false">Explore the archive</button>
<nav id="routes" aria-label="Archive navigation" hidden><a href="notes.html">View field notes</a></nav></header>
<main><h2>Documenting the coast</h2><img src="images/cove.svg" alt="Illustrated coastline"><p>Published from a website package.</p></main>
<script type="module" src="js/site.js"></script></html>''',
            'notes.html': '<!doctype html><html lang="en"><title>Field notes</title><h1>Field notes</h1><a href="index.html">Back to the archive</a></html>',
            'css/nested/site.css': '''@font-face { font-family: AtlasIcons; src: url("../../fonts/bootstrap-icons.woff2") format("woff2"); }
* { box-sizing: border-box; }
body { background: #eef5fc; color: #143853; margin: 0; font: 16px/1.6 system-ui, sans-serif; }
header, main { padding: clamp(1.25rem, 6vw, 5rem); }
header { background: #163e5a; color: #f6fbff; }
.icon { font: 2rem AtlasIcons; }
header h1 { margin: .15em 0; font: 700 clamp(2.5rem, 9vw, 6rem)/1 Georgia, serif; }
header a { color: inherit; }
img { display: block; max-width: 100%; height: auto; }
main { background: url("../../images/cove.svg") right bottom / 12rem auto no-repeat; }
''',
            'js/site.js': '''import { toggle } from './lib/navigation.js';
const button = document.getElementById('menu');
button.addEventListener('click', () => toggle(button, document.getElementById('routes')));
document.documentElement.dataset.moduleReady = 'true';
''',
            'js/lib/navigation.js': '''export function toggle(button, navigation) {
    navigation.hidden = !navigation.hidden;
    button.setAttribute('aria-expanded', String(!navigation.hidden));
}
''',
            'images/cove.svg': '''<svg xmlns="http://www.w3.org/2000/svg" width="480" height="240" viewBox="0 0 480 240"><path fill="#87c2d8" d="M0 0h480v240H0z"/><path fill="#2a6a83" d="M0 90 95 137l126-37 127 43 132-29v126H0z"/><path fill="#efc68d" d="M0 238 118 158l94 25 120-39 148 52v44H0z"/></svg>''',
            'data/observations.json': '{"site":"Studio Atlas","observations":3}',
            'fonts/LICENSE.txt': '''MIT License

Copyright (c) 2019-2024 The Bootstrap Authors

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
''',
        }
        files['fonts/bootstrap-icons.woff2'] = (repo / 'public/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2').read_bytes()
        for name, content in files.items():
            entry = ZipInfo(f'atlas/{name}', date_time=(2026, 1, 1, 0, 0, 0))
            archive.writestr(entry, content, compress_type=ZIP_DEFLATED)


if __name__ == '__main__':
    import sys
    write_package(sys.argv[1])
