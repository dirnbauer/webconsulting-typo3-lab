#!/usr/bin/env python3
"""Single-host TYPO3 Lab release controller. Only the image revision comes from CI."""
import argparse
import fcntl
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess as sp
import time

ROOT = Path('/var/lib/typo3-lab-rollout')
ROUTE = Path('/data/coolify/proxy/dynamic/typo3-lab-rollout.yaml')
HOST = 'typo3-lab.webconsulting.at'
# The public Lab name now terminates at the edge. Verify the origin's own
# certificate on loopback and keep the Lab Host for the candidate route.
ORIGIN_TLS = 'coolify.webconsulting.at'
IMAGE = 'gitlab.webconsulting.at:5050/extensions/webconsulting-typo3-lab/web:'
LAB = 'at.webconsulting.stack=typo3-lab'
TAG = 'at.webconsulting.rollout'
TIGHT = 15 * 1024**3  # 5 GB reserve plus a pulled, unpacked image and its caches
HERE = Path(__file__).resolve().parent
CACHE = '/var/www/html/var/cache'
VOLUMES = {'/var/www/html/public/fileadmin', '/var/www/html/var',
           '/run/typo3-secrets', '/run/typo3-vault-secrets'}
PATHS = ['/', '/de/', '/hu/', '/zh/', '/extensions/', '/desiderio/content-elements/navigation-wayfinding/']


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def docker(*args, data=None, env=None, timeout=120):
    result = sp.run(['docker', *args], input=data, stdout=sp.PIPE, env=env, timeout=timeout)
    require(result.returncode == 0, 'Docker command failed: ' + args[0])
    return result.stdout.decode().strip()


def inspect(name):
    return json.loads(docker('inspect', name))[0]


def atomic(file, data):
    tmp = file.with_name('.' + file.name + '.tmp')
    tmp.write_text(data)
    tmp.chmod(0o644 if file.parent == ROUTE.parent else 0o600)
    os.replace(tmp, file)


def single(service):
    ids = docker('ps', '-q', '--filter', 'label=' + LAB, '--filter',
                 'label=com.docker.compose.service=' + service, '--filter', 'health=healthy').split()
    require(len(ids) == 1, 'Expected one healthy ' + service)
    return inspect(ids[0])


def revision(value):
    require(re.fullmatch('[a-f0-9]{40}', value), 'Expected full git revision')
    return value


def container_options(source, sha, name, role):
    net = source['Config']['Labels']['traefik.docker.network']
    require(re.fullmatch('[a-z0-9]{20,32}', net), 'Unexpected network')
    mounts = {m['Destination']: m for m in source['Mounts'] if m['Destination'] != CACHE}
    require(set(mounts) == VOLUMES, 'Review changed persistent volumes')
    opt = ['--name', name, '--label', 'at.webconsulting.image=' + revision(sha), '--network', net, '--label', 'traefik.enable=false',
           '--label', TAG + '=' + role, '--label', LAB,
           '--label', 'com.docker.compose.service=' + role,
           '--label', 'traefik.docker.network=' + net,
           '--memory', '5632m' if role == 'web' else '2304m',
           '--volume', CACHE, '--restart', 'no', '--stop-timeout', '90']
    if role == 'web':
        opt += ['--health-interval', '10s', '--health-start-period', '240s']
    else:
        opt += ['--no-healthcheck', '--stop-signal', 'SIGTERM']
    for dst, mount in mounts.items():
        require(mount['Type'] == 'volume' and mount['Name'].startswith(net + '_'), 'Unexpected data volume')
        opt += ['--volume', mount['Name'] + ':' + dst + (':ro' if dst.startswith('/run/') else '')]
    # Forward runtime app settings without exposing values in argv or a generated env file.
    env = dict(item.split('=', 1) for item in source['Config']['Env'])
    env = {k: v for k, v in env.items() if k.startswith(
        ('TYPO3_', 'FRIENDLYCAPTCHA_', 'TYPESAFE_', 'APACHE_MAX_', 'COOLIFY_', 'SERVICE_FQDN_', 'SERVICE_URL_'))}
    env.update(LAB_WEB_REVISION=sha, LAB_ROLE=role, LAB_IMAGE_TAG=sha, SOURCE_COMMIT=sha,
               COOLIFY_CONTAINER_NAME=name)
    for k in env:
        opt += ['--env', k]
    return opt, {**os.environ, **env}


def launch(source, sha, name, role, image):
    opt, env = container_options(source, sha, name, role)
    cid = docker('create', *opt, image, env=env)
    created = inspect(cid)
    require(any(m['Destination'] == CACHE and m.get('Name') for m in created['Mounts']), 'Cache not isolated')
    require(created['Image'] == image, 'Container image differs from validated image')
    docker('start', cid)
    return cid


def probe(name, paths=PATHS, timeout=20):
    for path in paths:
        body = docker('exec', name, 'curl', '-fsS', '--max-time', str(timeout), '-H', 'DNT: 1',
                      '-H', 'Host: ' + HOST, '-H', 'X-Forwarded-Proto: https',
                      '-w', '\n%{http_code}', 'http://127.0.0.1' + path)
        require(body.endswith('\n200') and '<main' in body and '</html>' in body and 'Desiderio' in body,
                'Invalid TYPO3 response on ' + path)


def warm_search(name):
    # Rendering the first result list per locale can take longer than the
    # edge timeout. Do this serially, before the candidate serves visitors.
    for path in ('/search/', '/de/suche/', '/zh/search/', '/hu/kereses/'):
        start = time.monotonic()
        probe(name, [path + '?tx_solr%5Bq%5D=Desiderio'], timeout=45)
        print(f'Warmed {path} in {time.monotonic() - start:.2f}s', flush=True)


def ready(name, role):
    for _ in range(90):
        st = inspect(name)['State']
        require(st['Running'], name + ' exited during startup')
        if role == 'web':
            if st['Health']['Status'] == 'healthy':
                probe(name)
                changes = docker('exec', '-i', '-u', 'www-data', name, 'php', '-d', 'memory_limit=1536M',
                                 '/dev/stdin', data=(HERE / 'schema.php').read_bytes())
                require(changes == '[]', 'Schema changes require a separate backwards-compatible migration')
                warm_search(name)
                return
        elif docker('exec', name, 'sh', '-c', 'if test -f /run/lab-worker-ready; then echo ready; fi') == 'ready':
            return
        time.sleep(3)
    raise RuntimeError(name + ' readiness timed out')


def retire(name):
    require(re.fullmatch('lab-roll-[0-9a-f]{12}(-w[12])?', name), 'Unexpected container name')
    obj = inspect(name)
    require(obj['Config']['Labels'].get(TAG) in ('web', 'worker'), 'Foreign container')
    if obj['State']['Running']:
        docker('stop', '--time', '630' if '-w' in name else '90', name, timeout=660)
    docker('rm', '-v', name)


def target(value):
    require(re.fullmatch(r'[1-9][0-9]{0,18}-[a-f0-9]{40}', value), 'Invalid release identifier')
    return revision(value.split('-')[1])


def active():
    state = ROOT / 'active.json'
    if state.exists():
        return json.loads(state.read_text())
    if (ROOT / 'transition.json').exists():
        return json.loads((ROOT / 'transition.json').read_text())['old']
    source = single('web')
    labels = source['Config']['Labels']
    require(labels.get('traefik.enable') == 'true' and not ROUTE.exists(), 'Unknown initial routing')
    exclude = labels['traefik.http.middlewares.gzip-no-media.compress.excludedcontenttypes']
    return dict(name=source['Name'].lstrip('/'), release='', workers=[], exclude=exclude)


def config(slot, canary=''):
    # Separate names let us exercise the candidate through the real TLS proxy
    # without sending normal visitors to it, even on the first cutover.
    key = 'lab-preview' if canary else 'lab-release'
    rule = 'Host(`' + HOST + '`)'
    if canary:
        rule += ' && Header(`X-Lab-Preview`, `' + canary + '`)'
    # Public HTTP-01 challenges reach the independent edge. The origin only
    # needs TLS for direct deployment probes using ORIGIN_TLS as their SNI.
    router = dict(rule=rule, entryPoints=['https'], service=key, priority=1200 if canary else 1100,
                  tls={}, middlewares=[key, key + '-marker'])
    routers = {key: router}
    middlewares = {
        key: dict(compress=dict(excludedContentTypes=slot['exclude'].split(','))),
        key + '-marker': dict(headers=dict(customResponseHeaders={'X-Lab-Release': slot['release']}))
    }
    if not canary:
        middlewares[key + '-redirect'] = dict(redirectScheme=dict(scheme='https'))
        routers[key + '-http'] = dict(rule=rule, entryPoints=['http'], priority=1100,
                                      service=key, middlewares=[key + '-redirect'])
    url = 'http://' + slot['name'] + ':80'
    services = {key: dict(loadBalancer=dict(servers=[dict(url=url)]))}
    return json.dumps(dict(http=dict(routers=routers, middlewares=middlewares, services=services)), indent=2)


def edge(release, path='/', canary=''):
    result = sp.run(['curl', '-fsS', '--max-time', '12', '--resolve', ORIGIN_TLS + ':443:127.0.0.1',
                     '-H', 'Host: ' + HOST,
                     '-H', 'DNT: 1', '-H', 'X-Lab-Preview: ' + canary,
                     '-D', '-', '-o', '/dev/null', 'https://' + ORIGIN_TLS + path],
                    stdout=sp.PIPE, text=True)
    fields = result.stdout.splitlines()
    marker = next((s.split(':', 1)[1].strip() for s in fields if s.lower().startswith('x-lab-release:')), '')
    return not result.returncode and fields and ' 200' in fields[0] and marker == release


def wait_edge(release, canary=''):
    for _ in range(16):
        if edge(release, canary=canary):
            return
        time.sleep(1)
    raise RuntimeError('HTTPS did not confirm the requested release')


def validate_slot(slot, canary=''):
    wait_edge(slot['release'], canary)
    for path in PATHS:
        require(edge(slot['release'], path, canary), 'HTTPS failed on ' + path)
    require(inspect(slot['name'])['State']['Health']['Status'] == 'healthy', 'Health check failed')


def verify_worker(worker):
    # The first cold poll may cross PHP's soft memory limit. The supervisor
    # then starts a warm worker; require two observations of the same PID.
    last = None
    for _ in range(15):
        rows = docker('top', worker, '-eo', 'pid,args').splitlines()
        pid = next((row.split()[0] for row in rows if 'ai-chat:worker' in row), None)
        if pid and pid == last:
            return
        last = pid
        time.sleep(2)
    raise RuntimeError('Worker startup failed')


def activate(old, new):
    preview = ROUTE.with_name('typo3-lab-preview.yaml')
    before = ROUTE.read_text() if ROUTE.exists() else None
    require(before == (config(old) if old['release'] else None), 'Routing changed outside the controller')
    require(not preview.exists(), 'Another preview exists')
    token = secrets.token_hex(24)
    try:
        atomic(preview, config(new, token))
        validate_slot(new, token)
        require(edge(old['release']), 'Previous route failed during preview')
    finally:
        preview.unlink(missing_ok=True)
    for worker in new['workers']:
        docker('exec', worker, 'touch', '/run/lab-worker-active')
    time.sleep(6)
    for worker in new['workers']:
        verify_worker(worker)
    for name in [new['name'], *new['workers']]:
        docker('update', '--restart=unless-stopped', name)
    try:
        atomic(ROUTE, config(new))
        validate_slot(new)
        for _ in range(15):
            time.sleep(1)
            require(edge(new['release']), 'Unstable release')
        validate_slot(new)
        for worker in new['workers']:
            verify_worker(worker)
        atomic(ROOT / 'active.json', json.dumps(new))
    except BaseException:
        if before is None:
            ROUTE.unlink(missing_ok=True)
        else:
            atomic(ROUTE, before)
        wait_edge(old['release'])
        raise


def capacity():
    available = int(re.search(r'MemAvailable:\s+(\d+)', Path('/proc/meminfo').read_text())[1])
    require(available > 3 * 1024**2, 'Insufficient free RAM for overlap')
    require(shutil.disk_usage(ROOT).free > 5 * 1024**3, 'Insufficient disk space for overlap')


def make_room():
    # Back-to-back rollouts hold the lock, so the retention timer may not get a
    # turn. Below the tight mark drop the local fallbacks as well: cleanup only
    # removes images the registry still holds, a rollback pulls them again.
    import retain_images
    try:
        retain_images.cleanup(True)
        if shutil.disk_usage(ROOT).free < TIGHT:
            retain_images.cleanup(True, fallbacks=0)
    except Exception as error:
        print('Image cleanup skipped:', error, flush=True)  # capacity() decides


def pull_image(ref):
    # Host image cleanup can race containerd while it unpacks a layer. Retry
    # only the pull, before starting a candidate, within the original budget.
    deadline = time.monotonic() + 600
    for delay in (15, 45, 0):
        try:
            docker('pull', ref, timeout=max(1, deadline - time.monotonic()))
            return
        except RuntimeError:
            if not delay or time.monotonic() + delay >= deadline:
                raise
            print(f'Pull failed for {ref}, retrying in {delay}s', flush=True)
            time.sleep(delay)
            capacity()


def prepare(source, sha, local):
    ref = ('typo3-lab-prepared:' if local else IMAGE) + revision(sha)
    if not local:
        pull_image(ref)
    obj = json.loads(docker('image', 'inspect', ref))[0]
    require(obj['Config']['Labels']['org.opencontainers.image.revision'] == sha, 'Unexpected image revision')
    image = obj['Id']
    # Never start a legacy entrypoint with shared volumes or run an implicit migration.
    docker('run', '--rm', '--network', 'none', '--entrypoint', 'grep', image,
           '-q', 'LAB_WEB_REVISION', '/usr/local/bin/typo3-entrypoint')
    files = ['Dockerfile.solr.coolify', 'docker-compose.coolify.yml',
             'docker/security/solr-library-patches.tsv', 'docker/security/patch-solr-libraries.sh']
    current = docker('exec', source['Id'], 'sha256sum', *files)
    candidate = docker('run', '--rm', '--network', 'none', '--entrypoint', 'sha256sum', image, *files)
    require(current == candidate, 'Infrastructure changes require separate review')
    return image


def drain(old):
    for worker in old['workers']:
        retire(worker)
    if old['release']:
        retire(old['name'])
        return
    # The original Compose web also runs two workers in-process. Leave it
    # available to drain if any conversation is still claimed.
    for _ in range(65):
        result = docker('exec', '-u', 'www-data', old['name'], 'php', 'vendor/bin/typo3',
                        'sitepackage:ai-chat:release-interrupted', '--before=' + str(int(time.time()) + 60),
                        '--dry-run')
        if re.search(r'\b0 interrupted chat turn', result):
            docker('update', '--restart=no', old['name'])
            docker('stop', '--time', '120', old['name'], timeout=140)
            return
        time.sleep(10)
    raise RuntimeError('New release live. Legacy workers still busy, retained previous web')


def healthy_origin(old):
    # A single failed health probe used to consume the request permanently.
    for delay in (0, 10, 10, 10):
        if delay:
            time.sleep(delay)
        source = inspect(old['name'])
        if source['State']['Health']['Status'] == 'healthy' and edge(old['release']):
            return source
    raise RuntimeError('Origin is not healthy')


def rollout(release, local=False):
    sha = target(release)
    old = active()
    if old['release'] == release:
        validate_slot(old)
        return
    source = healthy_origin(old)
    single('database')
    single('typo3-solr')
    make_room()
    capacity()
    image = prepare(source, sha, local)
    name = 'lab-roll-' + secrets.token_hex(6)
    env = dict(item.split('=', 1) for item in source['Config']['Env'])
    count = int(env.get('TYPO3_CHAT_WORKERS', '2'))
    require(0 <= count <= 2, 'Worker capacity needs review')
    new = dict(name=name, release=release, workers=[name + '-w' + str(i+1) for i in range(count)],
               exclude=old['exclude'])
    atomic(ROOT / 'transition.json', json.dumps(dict(old=old, new=new)))
    try:
        for unit in [name, *new['workers']]:
            capacity()
            role = 'web' if unit == name else 'worker'
            print('Preparing', unit, flush=True)
            launch(source, sha, unit, role, image)
            ready(unit, role)
        activate(old, new)
    except BaseException:
        # Never destroy the only reachable slot, including on an uncertain switch.
        if edge(old['release']) and (not ROUTE.exists() or ROUTE.read_text() == config(old)):
            for unit in [*new['workers'], name]:
                if docker('ps', '-aq', '--filter', 'name=^/' + unit + '$', '--filter', 'label=' + TAG):
                    retire(unit)
            (ROOT / 'transition.json').unlink()
        raise
    print('Serving', release, flush=True)
    drain(old)
    (ROOT / 'transition.json').unlink()


def desired():
    uuid = single('database')['Config']['Labels']['coolify.applicationUuid']
    require(re.fullmatch('[a-z0-9]{20,32}', uuid), 'Unexpected application')
    query = ('echo App\\Models\\Application::where("uuid","' + uuid + '")->firstOrFail()'
             '->environment_variables()->where("key","LAB_ROLLING_RELEASE")->first()?->value ?? "";')
    return docker('exec', 'coolify', 'php', 'artisan', 'tinker', '--execute=' + query)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('action', choices=['reconcile', 'active', 'bootstrap'])
    parser.add_argument('release', nargs='?')
    args = parser.parse_args()
    if args.action == 'active':
        print(active()['name'])
        return
    with (ROOT / 'lock').open('w') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        require(not (ROOT / 'transition.json').exists(), 'Inspect incomplete transition first')
        if args.action == 'bootstrap':
            rollout(args.release, local=True)
            return
        release = desired()
        last = ROOT / 'requested'
        if not release or (last.exists() and last.read_text() == release):
            return
        target(release)
        if last.exists():
            require(int(release.split('-')[0]) > int(last.read_text().split('-')[0]), 'Stale deploy job')
        atomic(last, release)
        print('Starting web release', release, flush=True)
        rollout(release)


if __name__ == '__main__':
    main()
