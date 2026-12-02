"""Print the server's .git/config with any embedded credential masked."""
import json
import re
import sys

content = (json.load(sys.stdin).get('data') or {}).get('content', '')
# https://user:token@github.com/... -> https://***@github.com/...
content = re.sub(r'://[^/@\s]+@', '://***CREDENTIAL***@', content)
print(content or '<empty or unreadable>')
