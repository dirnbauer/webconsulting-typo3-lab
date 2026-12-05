"""Offline JSON-LD check against the schema.org vocabulary file (schemaorg-current-https.jsonld).

Checks, per node: the @type exists; every property exists and applies to the type or one of its
supertypes (domainIncludes); nested values have a type from the property's rangeIncludes (or a
subtype); URLs are absolute; dates parse as ISO 8601; dateModified is not before datePublished;
for Article types the properties Google documents for article structured data (headline <= 110
characters, author, datePublished, image) are present. Usage: check_jsonld.py vocab.jsonld page.html
"""
import json, re, sys
from datetime import datetime

vocab = json.load(open(sys.argv[1]))['@graph']
html = open(sys.argv[2]).read()
ids = {n['@id'].replace('schema:', ''): n for n in vocab}
def lst(v): return v if isinstance(v, list) else ([] if v is None else [v])
def name(r): return r['@id'].replace('schema:', '') if isinstance(r, dict) else r
types = {k for k, n in ids.items() if 'rdfs:Class' in lst(n.get('@type'))}
parents = {k: [name(p) for p in lst(ids[k].get('rdfs:subClassOf'))] for k in types}
def ancestors(t):
    seen, todo = set(), [t]
    while todo:
        x = todo.pop()
        if x in seen: continue
        seen.add(x); todo += parents.get(x, [])
    return seen
props = {k: n for k, n in ids.items() if 'rdf:Property' in lst(n.get('@type'))}
problems, notes = [], []
def check(node, path):
    t = node.get('@type'); 
    if t not in types: problems.append(f'{path}: unknown type {t}'); return
    anc = ancestors(t)
    for p, v in node.items():
        if p.startswith('@'): continue
        if p not in props: problems.append(f'{path}.{p}: not a schema.org property'); continue
        dom = {name(d) for d in lst(props[p].get('schema:domainIncludes'))}
        if not dom & anc: problems.append(f'{path}.{p}: not defined for {t}')
        rng = {name(r) for r in lst(props[p].get('schema:rangeIncludes'))}
        for item in lst(v):
            if isinstance(item, dict) and '@type' in item:
                if not ancestors(item['@type']) & rng and item['@type'] in types: problems.append(f'{path}.{p}: {item["@type"]} is not in the range {sorted(rng)}')
                check(item, f'{path}.{p}')
            elif isinstance(item, str):
                if p in ('url', 'image', 'sameAs') and not re.match(r'^https?://', item): problems.append(f'{path}.{p}: not an absolute URL')
                if p.startswith('date'):
                    try: datetime.fromisoformat(item)
                    except ValueError: problems.append(f'{path}.{p}: not ISO 8601')
    if 'Article' in anc:
        h = node.get('headline', '')
        if not h: problems.append(f'{path}: Article without headline')
        elif len(h) > 110: problems.append(f'{path}.headline: longer than 110 characters')
        for p in ('author', 'datePublished'):
            if p not in node: problems.append(f'{path}: Article without {p}')
        if 'image' not in node: notes.append(f'{path}: no image (recommended by Google for articles)')
        if 'dateModified' in node and 'datePublished' in node and node['dateModified'] < node['datePublished']:
            problems.append(f'{path}.dateModified {node["dateModified"]} is before datePublished {node["datePublished"]}')
blocks = re.findall(r'<script type="application/ld\+json"[^>]*>(.*?)</script>', html, re.S)
print(f'{len(blocks)} JSON-LD block(s); vocabulary: {len(types)} types, {len(props)} properties')
for i, b in enumerate(blocks):
    data = json.loads(b)
    for j, node in enumerate(lst(data.get('@graph', data))):
        check(node, f'block{i}[{j}]:{node.get("@type")}')
for p in problems: print('ERROR  ', p)
for n in notes: print('NOTE   ', n)
print(f'{len(problems)} error(s), {len(notes)} note(s)')
sys.exit(1 if problems else 0)
