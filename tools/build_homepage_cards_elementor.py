#!/usr/bin/env python3
"""Build a separate native saved section; never regenerate the marketing-page kit."""
import base64
import hashlib
import html
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'elementor/homepage-cards'
CONFIG = json.loads((OUT / 'release.json').read_text())
VERSION = CONFIG['version']
SNAPSHOT = {p['slug']: p for p in json.loads((OUT / 'property-snapshot.json').read_text())['properties']}
RATES = json.loads((ROOT / 'shared/client-starting-rates.json').read_text())['rates_minor']
SLUGS = ['silo-1', 'silo-2', 'silo-3', 'silo-4', 'dairy']

seen = set()


def uid(label):
    value = hashlib.sha256(('native-home-cards:' + label).encode()).hexdigest()[:8]
    assert value not in seen, label
    seen.add(value)
    return value


def size(value, unit='px'):
    return {'unit': unit, 'size': value, 'sizes': []}


def edge(top=0, right=None, bottom=None, left=None):
    return {'unit': 'px', 'top': str(top), 'right': str(top if right is None else right), 'bottom': str(top if bottom is None else bottom), 'left': str(top if left is None else left), 'isLinked': right is None and bottom is None and left is None}


def widget(label, kind, settings):
    return {'id': uid(label), 'elType': 'widget', 'widgetType': kind, 'isInner': False, 'settings': {'_title': label, '_margin': edge(), **settings}, 'elements': []}


def container(label, children, classes='', settings=None):
    return {'id': uid(label), 'elType': 'container', 'isInner': False, 'settings': {'_title': label, 'content_width': 'full', 'width': size(100, '%'), 'flex_direction': 'column', 'flex_gap': {'unit': 'px', 'size': 0, 'column': '0', 'row': '0', 'isLinked': True}, 'padding': edge(), 'css_classes': classes, **(settings or {})}, 'elements': children}


def text(label, value, font=16, weight='400', settings=None):
    return widget(label, 'text-editor', {'editor': '<p>' + html.escape(value) + '</p>', 'text_color': '#181a16', 'typography_typography': 'custom', 'typography_font_family': 'Silo Figtree', 'typography_font_size': size(font), 'typography_font_weight': weight, 'typography_line_height': size(1.6, 'em'), **(settings or {})})


def button(label, value, url, classes, primary):
    return widget(label, 'button', {'text': value, 'link': {'url': url}, 'align': 'justify', 'typography_typography': 'custom', 'typography_font_family': 'Silo Figtree', 'typography_font_size': size(16), 'typography_font_weight': '600', 'typography_font_style': 'normal', 'typography_line_height': size(1.5, 'em'), 'button_text_color': '#ffffff' if primary else '#181a16', 'background_color': '#81ad7b' if primary else '#ffffff', 'hover_color': '#ffffff' if primary else '#181a16', 'button_background_hover_color': '#355330' if primary else '#ffffff', 'border_border': 'solid', 'border_width': edge(1), 'border_color': '#81ad7b', 'border_radius': edge(5), 'text_padding': edge(15, 18, 15, 18), '_css_classes': classes})


def photo_sources():
    # Existing client Media Library photos. Elementor copies/remaps these on import.
    return {slug: SNAPSHOT[slug]['template_image'] for slug in SLUGS}


def build():
    fonts = '/* ' + '\n'.join((ROOT / 'prototype/assets/fonts' / f).read_text() for f in ['figtree-OFL.txt', 'playfair-display-OFL.txt']).replace('*/', '* /') + ' */\n'
    for family, filename, weight in [('Silo Figtree', 'figtree-400.ttf', 400), ('Silo Figtree', 'figtree-600.ttf', 600), ('Silo Playfair', 'playfair-display-600.ttf', 600)]:
        data = base64.b64encode((ROOT / 'prototype/assets/fonts' / filename).read_bytes()).decode()
        fonts += "@font-face{font-family:'" + family + "';font-style:normal;font-weight:" + str(weight) + ";font-display:swap;src:url(data:font/ttf;base64," + data + ") format('truetype')}\n"
    style = widget('00 Card layout and local fonts — keep', 'html', {'html': '<style>' + fonts + (OUT / 'styles.css').read_text() + '</style>'})
    sources = photo_sources()
    cards = []
    for slug in SLUGS:
        name = SNAPSHOT[slug]['name']
        url = '/the-dairy-suite/' if slug == 'dairy' else '/silo-suite-' + slug[-1] + '/'
        image = widget(name + ' — replace photo here', 'image', {'image': {**sources[slug], 'alt': name, 'source': 'library'}, 'image_size': 'full', 'link_to': 'custom', 'link': {'url': url}, '_css_classes': 'shc-photo'})
        badge = container(name + ' — photo badge', [text(name + ' — badge text', 'Book Direct', 13, '600')], 'shc-badge', {'background_background': 'classic', 'background_color': '#ffffff', 'border_radius': edge(4), 'padding': edge(7, 11, 7, 11)})
        title = widget(name + ' — editable title', 'heading', {'title': name, 'header_size': 'h3', 'title_color': '#181a16', 'typography_typography': 'custom', 'typography_font_family': 'Silo Playfair', 'typography_font_size': size(32), 'typography_font_size_mobile': size(28), 'typography_font_weight': '600', 'typography_font_style': 'normal', 'typography_line_height': size(1.25, 'em'), '_margin': edge(0, 0, 18, 0)})
        p = SNAPSHOT[slug]
        facts = f"Up to {p['capacity']} guests · {p['bedrooms']} {'bedroom' if p['bedrooms'] == 1 else 'bedrooms'} · {p['beds']} {'bed' if p['beds'] == 1 else 'beds'}"
        info = text(name + ' — editable guest and bed details', facts, settings={'_margin': edge(0, 0, 18, 0)})
        price = RATES[slug] / 100
        rate = text(name + ' — editable published starting rate', f'Rates from ${price:g}', settings={'_margin': edge(0, 0, 34, 0)})
        actions = container(name + ' — booking actions', [button(name + ' — live availability (keep property class)', 'Check availability', url, 'shc-diagonal-icon ss-quick-' + slug, True), button(name + ' — editable view-suite link', 'View suite →', url, 'shc-view', False)], 'shc-actions', {'flex_gap': {'unit': 'px', 'size': 12, 'column': '12', 'row': '12', 'isLinked': True}})
        body = container(name + ' — editable card content', [title, info, rate, actions], 'shc-body', {'padding': edge(24)})
        cards.append(container(name + ' — move or edit this card', [container(name + ' — photo and label', [image, badge], 'shc-visual'), body], 'shc-card shc-card-' + slug, {'background_background': 'classic', 'background_color': '#ffffff', 'border_border': 'solid', 'border_width': edge(1), 'border_color': '#d8d8cc', 'border_radius': edge(12)}))
    links = widget('99 Booking destinations — keep', 'html', {'html': '<script>' + (OUT / 'links.js').read_text() + '</script>'})
    data = {'version': CONFIG['elementor_schema'], 'title': 'Silo Suites — Editable homepage property cards v' + VERSION, 'type': 'section', 'page_settings': {}, 'content': [container('Homepage property cards — native editable section', [style, container('All five property cards — reorder here', cards, 'shc-grid'), links], 'shc-home-cards')]}
    raw = (json.dumps(data, ensure_ascii=False, indent=2) + '\n').encode()
    dest = OUT / ('silosuites-homepage-property-cards-' + VERSION + '.json')
    if dest.exists() and dest.read_bytes() != raw:
        raise SystemExit('Existing template differs. Increment the standalone template version.')
    dest.write_bytes(raw)
    print('Built', dest.relative_to(ROOT), 'with five native cards; no shortcode or plugin changes.')


if __name__ == '__main__':
    build()
