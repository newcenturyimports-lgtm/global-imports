"""Summarise a .env without leaking it.

This repo is public, so Actions logs are public too. Values are printed only
for keys that are not secret; everything else becomes set/empty plus a
length. Also flags CRLF and stray whitespace, the kinds of hand-edit that
make Laravel reject APP_URL with "Invalid URI: Scheme is malformed".
"""
import json
import re
import sys

SAFE = {
    'APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'DB_CONNECTION', 'DB_HOST',
    'DB_PORT', 'DB_DATABASE', 'SESSION_DRIVER', 'CACHE_STORE',
    'QUEUE_CONNECTION', 'FILESYSTEM_DISK', 'MAIL_MAILER', 'ADMIN_EMAIL',
    'PRODUCT_IMAGES_PATH', 'INQUIRY_NOTIFY_EMAIL',
}

content = (json.load(sys.stdin).get('data') or {}).get('content', '')

for n, raw in enumerate(content.split('\n'), 1):
    line = raw.rstrip('\r')
    if not line.strip() or line.lstrip().startswith('#'):
        continue
    if '=' not in line:
        print(f'{n:>3}  !! no equals sign: {line!r}')
        continue
    key, value = line.split('=', 1)
    flags = []
    if key != key.strip():
        flags.append('whitespace in key')
    if raw.endswith('\r'):
        flags.append('CRLF')
    if value != value.strip():
        flags.append('whitespace around value')
    if value[:1] in ('"', "'") and value[-1:] != value[:1]:
        flags.append('unbalanced quote')
    shown = value if key.strip() in SAFE else (f'<set:{len(value)}>' if value else '<EMPTY>')
    note = '   <<< ' + ', '.join(flags) if flags else ''
    print(f'{n:>3}  {key.strip():<24} = {shown}{note}')

print()
print('APP_KEY line present :', bool(re.search(r'^\s*APP_KEY=', content, re.M)))
print('APP_KEY is base64:   :', bool(re.search(r'^APP_KEY=base64:', content, re.M)))
