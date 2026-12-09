#!/usr/bin/env python3
"""Validate and package only the standalone editable card section and public assets."""
import hashlib
import io
import json
from pathlib import Path
import re
import zipfile

ROOT = Path(__file__).resolve().parents[1]
SRC = ROOT / 'elementor/homepage-cards'
CONFIG = json.loads((SRC / 'release.json').read_text())
VERSION = CONFIG['version']
NAME = 'silosuites-homepage-property-cards-' + VERSION
raw = (SRC / (NAME + '.json')).read_bytes()
data = json.loads(raw)
assert data['type'] == 'section' and data['version'] == '0.4'
counts = {}; ids = set(); quick = set()


def walk(nodes):
    for n in nodes:
        assert re.fullmatch('[a-f0-9]{8}', n['id']) and n['id'] not in ids
        ids.add(n['id'])
        kind = n.get('widgetType', 'container')
        assert kind in ('container', 'image', 'heading', 'text-editor', 'button', 'html')
        counts[kind] = counts.get(kind, 0) + 1
        settings = n['settings']
        assert '__globals__' not in settings
        if kind == 'button':
            assert '↗' not in settings['text']
            quick.update(re.findall(r'\bss-quick-(silo-[1-4]|dairy)\b', settings.get('_css_classes', '')))
        if kind == 'image':
            assert settings['image']['url'].startswith('https://') and settings['image']['url'].endswith('.jpg')
        walk(n['elements'])


walk(data['content'])
assert counts['image'] == counts['heading'] == 5 and counts['button'] == 10 and counts['text-editor'] == 15
assert len(quick) == 5 and not {'shortcode', 'silosuites-booking'}.intersection(counts)
assert b'SIL OPEN FONT LICENSE' in raw and b'All Four Silos' not in raw
assert not re.search(rb'(?:sk|rk)_(?:test|live)_[A-Za-z0-9]{16,}|whsec_[A-Za-z0-9]{16,}|127\.0\.0\.1|client_secret|access_token', raw)

out = ROOT / 'releases'; out.mkdir(exist_ok=True)


def release(name, content):
    p = out / name
    if p.exists() and p.read_bytes() != content:
        raise SystemExit('Existing release differs; increment the standalone template version.')
    p.write_bytes(content)
    p.with_suffix(p.suffix + '.sha256').write_text(hashlib.sha256(content).hexdigest() + '  ' + name + '\n')
    print('PASS:', p.relative_to(ROOT), len(content), 'bytes')


release(NAME + '.json', raw)
entries = [(NAME + '.json', raw), ('READ-ME.md', (SRC / 'IMPORT.md').read_bytes()), ('arrow-up-right.svg', (ROOT / 'snippets/arrow-up-right.svg').read_bytes())]
for slug in ['silo-1', 'silo-2', 'silo-3']:
    entries.append(('photos/' + slug + '.jpg', (ROOT / ('prototype/assets/properties/' + slug + '/photo-1.jpg')).read_bytes()))
for slug, filename in [('silo-4', 'The-Silo-Suites-50-1-scaled.jpg'), ('dairy', 'studio-apartmentsdwww.jpg')]:
    entries.append(('photos/' + slug + '.jpg', (ROOT / 'prototype/assets/elementor' / filename).read_bytes()))
for filename in ['figtree-OFL.txt', 'playfair-display-OFL.txt']:
    entries.append(('licenses/' + filename, (ROOT / 'prototype/assets/fonts' / filename).read_bytes()))
buffer = io.BytesIO()
with zipfile.ZipFile(buffer, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for name, content in sorted(entries):
        info = zipfile.ZipInfo(name, (2026, 12, 8, 0, 0, 0)); info.compress_type = zipfile.ZIP_DEFLATED; info.external_attr = 0o100644 << 16
        z.writestr(info, content)
release(NAME + '.zip', buffer.getvalue())
