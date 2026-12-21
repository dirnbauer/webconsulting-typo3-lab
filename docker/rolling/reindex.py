#!/usr/bin/env python3
"""Run the lab's Solr CLI in its own cgroup and private TYPO3 system cache."""
import argparse
import fcntl
import re
import subprocess

import rollout as r


def run(action, site=None, only=None):
    r.require(action in ('check', 'pending', 'index'), 'Unknown action')
    if only is not None:
        r.require(action == 'index' and re.fullmatch(r'[a-zA-Z0-9_.,-]+', only) and all(only.split(',')),
                  'Expected indexing configuration names with --index')
    if site is not None:
        r.require(re.fullmatch(r'[1-9][0-9]*(,[1-9][0-9]*)*', site), 'Expected numeric site roots')
    with (r.ROOT / 'lock').open('a') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        r.require((r.ROOT / 'active.json').exists() and not (r.ROOT / 'transition.json').exists(),
                  'Need a stable rolling release')
        slot = r.active()
        sha = r.target(slot['release'])
        source = r.inspect(slot['name'])
        r.require(source['Config']['Labels']['org.opencontainers.image.revision'] == sha,
                  'Active image does not match the release')
        r.require(source['State']['Health']['Status'] == 'healthy' and r.edge(slot['release']),
                  'Origin is not healthy')
        r.single('database')
        r.single('typo3-solr')
        r.capacity()
        # The worker memory budget (2304 MiB) includes PHP, OPcache and filesystem
        # pages. Use a fixed name as a second guard if the SSH client disappears.
        opt, env = r.container_options(source, sha, 'typo3-lab-solr-indexer', 'indexer')
        cmd = ['docker', 'run', '--rm', '--init', '--cpus', '1.5', '--cpu-shares', '256',
               *opt, '--entrypoint', '/bin/sh', source['Image'], '-ec',
               # First boot writes settings.php. Only touch this container's local
               # config and anonymous cache, never change shared volume ownership.
               'chown www-data:www-data config/system/settings.php var/cache; '
               # Compile the large TCA schema in a process which exits before
               # the queue manager and its first worker share the memory budget.
               'as_www() { setpriv --reuid=www-data --regid=www-data --init-groups "$@"; }; '
               'as_www php -d memory_limit=1536M vendor/bin/typo3 cache:warmup --group system --no-interaction; '
               'exec setpriv --reuid=www-data --regid=www-data --init-groups php "$@"', 'php',
               '-d', 'memory_limit=1536M', 'vendor/bin/typo3', 'sitepackage:solr:reindex',
               '--no-interaction']
        if site:
            cmd.append('--site=' + site)
        if only:
            cmd.append('--only=' + only)
        cmd.extend(['--index', '--verify'] if action == 'index' else ['--' + action])
        subprocess.run(cmd, check=True, env=env)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    action = parser.add_mutually_exclusive_group(required=True)
    action.add_argument('--check', action='store_true', help='Read queue and core counts only')
    action.add_argument('--pending', action='store_true', help='Process changes and verify without clearing documents')
    action.add_argument('--index', action='store_true', help='Rebuild and verify the selected sites')
    parser.add_argument('--site', help='Comma-separated site root IDs (default: all)')
    parser.add_argument('--only', help='Comma-separated queue configurations to rebuild (only with --index)')
    args = parser.parse_args()
    try:
        run('check' if args.check else 'pending' if args.pending else 'index', args.site, args.only)
    except subprocess.CalledProcessError as error:
        raise SystemExit(error.returncode)
    except BlockingIOError:
        parser.error('Another lab operation holds the lock. Retry after it finishes.')
