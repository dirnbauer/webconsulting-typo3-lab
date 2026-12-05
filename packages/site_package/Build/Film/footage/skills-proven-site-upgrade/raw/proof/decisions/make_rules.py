"""Builds decisions/declared-changes.json for loop 140 of the proof run: one rule per difference
class, the breadcrumb icon class as one URL-scoped rule per page (its SVG differs per page)."""
import json, os, re, glob, sys
R = os.path.expanduser('~/projects/film-upgrade-proof/.typo3-update')
d = json.load(open(os.path.join(os.path.dirname(__file__), 'rules-draft.json')))
rules = d['changes']
for r in rules:
    if r['id'] == 'DC-007':
        r['before'] = r'<ul class="sociallinks-list"><li class="sociallinks-item sociallinks-item-facebook"[\s\S]*?</ul>'
n = 28
for f in sorted(glob.glob(f'{R}/baseline/A-original/http/*.json')):
    rid = os.path.basename(f)[:-5]; url = json.load(open(f))['url']
    a = f'{R}/captures/after/dom/{rid}.html'
    if not os.path.exists(a): continue
    A = open(a).read()
    for m in re.finditer(r'<span class="breadcrumb-link-title">(<span class="breadcrumb-icon">.*?</svg></span>)<span class="breadcrumb-text">([^<]*)</span>(</span></li></ol>|</span></a>)', A):
        rules.append({"id": f"DC-{n:03d}", "stage": "dom", "url": '^' + re.escape(url) + '$',
                      "before": re.escape('<span class="breadcrumb-link-title"><span class="breadcrumb-text">' + m.group(2) + '</span>' + m.group(3)),
                      "after": '<span class="breadcrumb-link-title">' + m.group(1) + '<span class="breadcrumb-text">' + m.group(2) + '</span>' + m.group(3),
                      "reason": "Bootstrap Package 16 shows the page's icon in the breadcrumb"})
        n += 1
for r in rules: r['approval_ref'] = sys.argv[1] if len(sys.argv) > 1 else 'APR-001'
json.dump({"schema": "typo3-upgrade-run/declared-changes@1", "changes": rules}, open(os.path.join(os.path.dirname(__file__), 'declared-changes.json'), 'w'), indent=2)
print(len(rules), 'rules')
