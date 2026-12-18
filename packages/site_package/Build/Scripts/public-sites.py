"""Refresh the Austrian directory from the published v2 API. Python 3, no dependencies."""
import gzip
import json
from pathlib import Path
import tempfile
import time
import urllib.error
import urllib.request
from urllib.parse import urlsplit

API = 'https://www.webconsulting.at/api/austria-websites/v2'
TARGET = Path(__file__).resolve().parents[2] / 'Resources/Private/Data/public-sites.json.gz'


def download(query):
    for attempt in range(5):
        time.sleep(1.05)  # 60 requests per minute
        try:
            with urllib.request.urlopen(f'{API}?{query}', timeout=40) as response:
                return json.load(response)
        except urllib.error.HTTPError as error:
            if error.code == 429:
                time.sleep(int(error.headers.get('Retry-After', '60')))
            elif error.code >= 500:
                time.sleep(2 ** attempt)
            else:
                raise
        except (urllib.error.URLError, TimeoutError):
            time.sleep(2 ** attempt)
    raise RuntimeError(f'Could not read {query}')


def main():
    stats = download('stats=true')
    totals = stats['stats']['totals']
    sources = {s['code']: s for s in stats['provenance']['sources']}
    rows = {}
    for page in range(1, (totals['relationships'] + 99) // 100 + 1):
        batch = download(f'limit=100&page={page}')
        if batch['meta']['page'] != page or batch['provenance']['sources'] != stats['provenance']['sources']:
            raise ValueError('Unexpected page or changed source snapshot')
        for row in batch['data']:
            for field in ('canonicalUrl', 'evidenceUrl'):
                url = urlsplit(row[field])
                if url.scheme not in ('http', 'https') or not url.hostname or url.username is not None:
                    raise ValueError(f'Invalid {field} in relationship {row["relationshipId"]}')
            if row['source'] not in sources:
                raise ValueError('Unknown source')
            rows[row['relationshipId']] = {key: row[key] for key in (
                'entityId', 'name', 'category', 'bundesland', 'canonicalUrl', 'domain',
                'evidenceUrl', 'source', 'relationship', 'technicalStatus', 'sourceObservedAt')}
        if page % 20 == 0:
            print(page, len(rows), flush=True)
    if (len(rows) != totals['relationships']
            or len({r['canonicalUrl'] for r in rows.values()}) != totals['websites']
            or len({r['entityId'] for r in rows.values()}) != totals['entities']):
        raise ValueError('Incomplete directory. Keeping the last verified snapshot.')
    snapshot = dict(totals=totals, sources=sources, records=rows)
    data = json.dumps(snapshot, ensure_ascii=False, separators=(',', ':')).encode()
    with tempfile.NamedTemporaryFile(dir=TARGET.parent, delete=False) as fh:
        fh.write(gzip.compress(data, mtime=0))
    Path(fh.name).chmod(0o644)
    Path(fh.name).replace(TARGET)
    print(totals)


if __name__ == '__main__':
    main()
