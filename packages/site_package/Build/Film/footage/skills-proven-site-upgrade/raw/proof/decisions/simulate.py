"""Simulate the harness's DOM rules (declared-changes.mjs applyDomRules) on every page pair.
python3 simulate.py rules.json  -> per page: explained or the first remaining difference."""
import json, re, sys, glob, os, difflib
R = os.path.expanduser('~/projects/film-upgrade-proof/.typo3-update')
rules = json.load(open(sys.argv[1]))['changes']
PH = '(?:<CODE>|<D>|<EPOCH>|<H>|<HMAC>|<ID>|<N>|<S>|<T>|<TRUSTED>|<TS>|<V>)'
def tol(p): return re.sub(r'(?<!\\)\[\^(<?)>\]', lambda m: f'(?:{PH}|[^{m.group(1)}>])', p)
def js2py(p): return p
ok = bad = 0
for f in sorted(glob.glob(f'{R}/baseline/A-original/http/*.json')):
    rid = os.path.basename(f)[:-5]
    url = json.load(open(f)).get('url')
    b = f'{R}/baseline/A-original/dom/{rid}.html'; a = f'{R}/captures/after/dom/{rid}.html'
    if not (os.path.exists(b) and os.path.exists(a)): continue
    B, A = open(b).read(), open(a).read()
    text = B
    for r in rules:
        if r['stage'] != 'dom' or r.get('whole_document'): continue
        if r.get('url') and not re.search(r['url'], url or ''): continue
        pat = re.compile(tol(r['before']))
        if pat.search(A): continue
        repl = re.sub(r'\$(\d)', r'\\\1', r['after'])
        text = pat.sub(repl, text)
    if text == A: ok += 1
    else:
        bad += 1
        print('NOT', url)
        if bad <= int(sys.argv[2] if len(sys.argv) > 2 else 3):
            i = next((k for k in range(min(len(text), len(A))) if text[k] != A[k]), min(len(text), len(A)))
            # common tail
            j = 0
            while j < min(len(text), len(A)) - i and text[-1 - j] == A[-1 - j]: j += 1
            print(url, '\n  B:', text[max(0, i - 60):len(text) - j + 40][:600].replace('\n', '\\n'), '\n  A:', A[max(0, i - 60):len(A) - j + 40][:600].replace('\n', '\\n'))
print(f'explained {ok}, not explained {bad}')
