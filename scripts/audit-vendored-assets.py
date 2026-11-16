#!/usr/bin/env python3
"""Check shipped editor/chart versions separately from the root npm lockfile."""
import json
from pathlib import Path
import re
import urllib.request

root = Path(__file__).resolve().parents[1]
versions = {
    'tinymce': [json.loads((root / 'public/vendor/tinymce/package.json').read_text())['version']],
}
if (root / 'public/vendor/echarts').exists():
    raise SystemExit('Unexpected ECharts distribution: inventory and audit before shipping.')
request = urllib.request.Request(
    'https://registry.npmjs.org/-/npm/v1/security/advisories/bulk',
    data=json.dumps(versions).encode(), headers={'Content-Type': 'application/json'},
)
with urllib.request.urlopen(request, timeout=30) as response:
    advisories = json.load(response)
print(json.dumps({'versions': versions, 'advisories': advisories}, indent=2))
raise SystemExit(1 if advisories else 0)
