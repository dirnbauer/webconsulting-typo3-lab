"""One request-pinned Solr generation for the entire lab, under the rollout lock."""
import json
import os
from pathlib import Path
import subprocess
import tempfile
import time

import rollout as r

GREEN = 'typo3-lab-solr-green'
VOLUME = GREEN + '-data'
SEARCH = {'en': '/search/', 'de': '/de/suche/', 'zh': '/zh/search/', 'hu': '/hu/kereses/'}


def check_window():
    # The host reboot guard checks backups and CI, but cannot see the lab lock.
    # Do not change the host's security-update policy. Budget 90 min for ~55 min
    # of work and avoid racing a reboot check that is already in progress.
    unit = 'webconsulting-guarded-reboot'
    timers = json.loads(subprocess.check_output([
        'systemctl', 'list-timers', '--all', '--no-pager', '--output=json', unit + '.timer',
    ], timeout=10))
    for timer in timers:
        next_check = int(timer['next']) / 1_000_000
        r.require(next_check > time.time() + 90 * 60, 'Too close to the host reboot check. Retry after maintenance.')
        state = subprocess.check_output(['systemctl', 'show', '-p', 'ActiveState', '--value', unit + '.service'],
                                        text=True, timeout=10).strip()
        r.require(state == 'inactive', 'Wait for host maintenance to finish.')


def provision(source, blue):
    """One-time, explicit operation. Never recreate a missing serving index."""
    path = pointer(source)
    r.require(current(path) == 'blue', 'Cannot provision the serving index')
    r.require(not r.docker('volume', 'ls', '-q', '--filter', 'name=^' + VOLUME + '$'),
              'Green volume exists. Inspect it before recovery.')
    net = source['Config']['Labels']['traefik.docker.network']
    r.require(net in blue['NetworkSettings']['Networks'], 'Unexpected Solr network')
    r.docker('run', '-d', '--name', GREEN, '--network', net, '--restart', 'unless-stopped',
             '--label', 'traefik.enable=false', '--label', r.LAB,
             '--memory', '1536m', '--memory-swap', '1536m', '-e', 'SOLR_HEAP=1g',
             '-e', 'TYPO3_SOLR_ENABLED_CORES=english german hungarian chinese',
             '--volume', VOLUME + ':/var/solr/data', blue['Image'])
    print('Started green. Wait for healthy status before indexing.', flush=True)


def pointer(source):
    mount, = (m for m in source['Mounts'] if m['Destination'] == '/run/typo3-secrets')
    r.require(mount['Type'] == 'volume' and not mount['RW'], 'Need a read-only application mount')
    return Path(mount['Source']) / 'solr-slot'


def current(path):
    value = path.read_text().strip() if path.exists() else 'blue'
    r.require(value in ('blue', 'green'), 'Invalid serving generation')
    return value


def replace(path, value):
    r.require(value in ('blue', 'green'), 'Invalid target generation')
    # The controller's usual root-only 0600 files cannot be read by www-data.
    with tempfile.NamedTemporaryFile(dir=path.parent, delete=False) as tmp:
        tmp.write((value + '\n').encode())
        tmp.flush()
        os.fchmod(tmp.fileno(), 0o644)
        os.fsync(tmp.fileno())
    os.replace(tmp.name, path)
    fd = os.open(path.parent, os.O_DIRECTORY)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def instances(source, blue):
    green = r.inspect(GREEN)
    net = source['Config']['Labels']['traefik.docker.network']
    r.require(blue['Image'] == green['Image'], 'Solr images differ')
    for obj, host in ((blue, 'typo3-solr'), (green, GREEN)):
        r.require(obj['State']['Health']['Status'] == 'healthy', 'Unhealthy ' + host)
        ip = obj['NetworkSettings']['Networks'][net]['IPAddress']
        addresses = r.docker('exec', source['Id'], 'getent', 'hosts', host).splitlines()
        r.require([a.split()[0] for a in addresses] == [ip], 'Unexpected Solr DNS for ' + host)
    def data(obj):
        volume, = (m['Name'] for m in obj['Mounts'] if m['Destination'] == '/var/solr/data')
        return volume
    r.require(blue['Id'] != green['Id'] and data(green) == VOLUME != data(blue),
              'Two distinct Solr data volumes required')
    return {'blue': blue['Id'], 'green': green['Id']}


def snapshot(cid):
    cores = {}
    for lang in SEARCH:
        url = 'http://localhost:8983/solr/core_' + lang + '/'
        def get(query):
            response = json.loads(r.docker('exec', cid, 'curl', '-fsS', '--max-time', '10', url + query))
            r.require(response['responseHeader']['status'] == 0, 'Failed query on ' + lang)
            return response
        version = get('replication?command=indexversion&wt=json')['indexversion']
        result = get('select?q=*:*&rows=0&facet=true&facet.pivot=siteHash,type&facet.limit=100&facet.mincount=1&wt=json')
        sites = {}
        for site in result['facet_counts']['facet_pivot']['siteHash,type']:
            counts = {p['value']: p['count'] for p in site['pivot']}
            r.require(sum(counts.values()) == site['count'], 'Incomplete types on ' + lang)
            sites[site['value']] = counts
        total = result['response']['numFound']
        r.require(sum(sum(c.values()) for c in sites.values()) == total, 'Incomplete site facets on ' + lang)
        cores[lang] = {'version': version, 'sites': sites, 'total': total}
    return cores


def compare(before, candidate):
    for lang in SEARCH:
        old, new = before[lang]['sites'], candidate[lang]['sites']
        r.require(old and new.keys() == old.keys(), 'Changed site coverage on ' + lang)
        for site, types in old.items():
            for kind, count in types.items():
                r.require(new[site].get(kind, 0) * 10 >= count * 9, f'Document loss on {lang}/{site}/{kind}')
        print(f"{lang}: {len(new)} sites, {before[lang]['total']} -> {candidate[lang]['total']} documents", flush=True)


def probe(web):
    for path in SEARCH.values():
        body = r.docker('exec', web, 'curl', '-fsS', '--max-time', '12', '-H', 'DNT: 1',
                        '-H', 'Host: ' + r.HOST, '-H', 'X-Forwarded-Proto: https',
                        'http://127.0.0.1' + path + '?tx_solr%5Bq%5D=Desiderio')
        r.require('class="result-content"' in body and '</html>' in body, 'No search results on ' + path)


def switch(source, slot, build=None):
    """With a build callback, reindex the inactive slot. Otherwise roll back."""
    web = source['Id']
    r.docker('exec', web, 'test', '-f', 'packages/site_package/Classes/Search/LabConnectionManager.php')
    path = pointer(source)
    previous = r.ROOT / 'solr-rollback.json'
    old = current(path)
    target = 'green' if old == 'blue' else 'blue'
    if build:
        check_window()
        ids = instances(source, r.single('typo3-solr'))
        probe(web)
        before = snapshot(ids[old])
        previous.unlink(missing_ok=True)
        print(f'Serving {old}, building {target}', flush=True)
        build(target)
        candidate = snapshot(ids[target])
        compare(before, candidate)
        r.require(before == snapshot(ids[old]), 'Serving index changed during rebuild. Repeat full rebuild.')
        r.require(ids == instances(source, r.single('typo3-solr')), 'Solr instances changed')
        probe(web)
        r.require(r.edge(slot['release']), 'Origin changed before cutover')
        r.atomic(previous, json.dumps(dict(slot=old, index=before)))
    else:
        # A failed serving container must not prevent recovery.
        saved = json.loads(previous.read_text())
        backup = r.single('typo3-solr') if target == 'blue' else r.inspect(GREEN)
        r.require(backup['State']['Health']['Status'] == 'healthy', 'Rollback target is unhealthy')
        r.require(saved['slot'] == target and saved['index'] == snapshot(backup['Id']),
                  'No verified previous generation')
    r.require(current(path) == old and r.active()['release'] == slot['release'], 'Serving release changed')
    try:
        replace(path, target)
        r.require(r.docker('exec', '-u', 'www-data', web, 'cat', '/run/typo3-secrets/solr-slot') == target,
                  'Application did not see switch')
        probe(web)
        r.require(r.edge(slot['release']), 'Origin failed after switch')
    except BaseException:
        replace(path, old)
        print('Restored ' + old, flush=True)
        raise
    print('Serving ' + target, flush=True)
