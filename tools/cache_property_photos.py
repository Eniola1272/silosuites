#!/usr/bin/env python3
"""Cache the complete public listing galleries from verified metadata; no API credentials in photo requests."""
import json
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.parse import urlsplit
from urllib.request import Request, build_opener
from urllib.error import HTTPError
from hostaway_discover import NoRedirect, read_private
ROOT = Path(__file__).resolve().parents[1]
IDS = {'silo-1':'143824', 'silo-2':'143823', 'silo-3':'143826', 'silo-4':'143825', 'dairy':'603415'}


def download(task):
    slug, index, image = task
    url = image['url']; parts = urlsplit(url)
    if parts.scheme != 'https' or parts.hostname != 'hostaway-platform.s3.us-west-2.amazonaws.com' or parts.username or parts.password or parts.query or parts.fragment:
        raise ValueError('Unapproved public photo URL')
    with build_opener(NoRedirect()).open(Request(url, headers={'Accept':'image/jpeg,image/png,image/webp'}), timeout=30) as response:
        raw = response.read(12 * 1024 * 1024 + 1)
    if len(raw) > 12 * 1024 * 1024: raise ValueError('Photo too large')
    if raw.startswith(b'\xff\xd8\xff'): suffix = '.jpg'
    elif raw.startswith(b'\x89PNG\r\n\x1a\n'): suffix = '.png'
    elif raw[:4] == b'RIFF' and raw[8:12] == b'WEBP': suffix = '.webp'
    else: raise ValueError('Unexpected photo format')
    target = ROOT / 'prototype/assets/properties' / slug / ('photo-'+str(index+1)+suffix)
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(raw)
    return slug, index, {'file':target.relative_to(ROOT/'prototype/assets').as_posix(), 'source_url':url, 'listing_id':IDS[slug]}


def main():
    listings = {str(r['id']):r for r in read_private('hostaway-booking-proof.json')['listings']}
    tasks = []
    for slug, listing_id in IDS.items():
        images = sorted(listings[listing_id]['images'], key=lambda image: image.get('sortOrder') if isinstance(image.get('sortOrder'), (int,float)) else 9999)
        images = list({i['url']:i for i in images}.values())
        if not 5 <= len(images) <= 100: raise ValueError('Expected five to 100 verified photos per listing')
        tasks.extend((slug, n, image) for n, image in enumerate(images))
    result = {slug:[] for slug in IDS}
    unavailable = []
    def available_photo(task):
        try: return download(task)
        except HTTPError as error:
            if error.code not in (403,404): raise
            return task[0],task[1],None
    with ThreadPoolExecutor(max_workers=4) as pool:
        for slug, index, row in pool.map(available_photo, tasks):
            if row: result[slug].append((index, row))
            else: unavailable.append({'property':slug,'photo':index+1})
    manifest = {slug:[row for _, row in sorted(rows)] for slug, rows in result.items()}
    if any(len(rows)<5 for rows in manifest.values()): raise ValueError('At least five accessible photos required per listing')
    (ROOT/'prototype/assets/properties/sources.json').write_text(json.dumps(manifest, indent=2)+'\n')
    (ROOT/'prototype/client-property-photos.mjs').write_text('// Public listing photos from the property-specific Hostaway metadata.\nexport const propertyPhotoFiles = '+json.dumps({slug:[r['file'] for r in rows] for slug, rows in manifest.items()},indent=2)+';\n')
    print('Cached accessible public property galleries:', {slug:len(rows) for slug,rows in manifest.items()}, 'Unavailable:', unavailable)


if __name__ == '__main__':
    try: main()
    except Exception:
        raise SystemExit('Photo download stopped. No private configuration or provider payload displayed.')
