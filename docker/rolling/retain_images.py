#!/usr/bin/env python3
"""Expire registry-backed TYPO3 Lab web images outside the rollback window."""
import argparse
import fcntl
import json
import re

import rollout as r

FALLBACKS = 2
HISTORY = 'served.json'
TAG = re.compile(re.escape(r.IMAGE) + '[a-f0-9]{40}')


def remember(release):
    # journald keeps only hours of controller output, so record activations here.
    file = r.ROOT / HISTORY
    served = json.loads(file.read_text()) if file.exists() else []
    if served[:1] != [release]:
        served = [release, *(item for item in served if item != release)][:20]
        r.atomic(file, json.dumps(served))
    return served


def candidates(served, pinned, local, fallbacks=FALLBACKS):
    """local maps each local web tag to its creation time."""
    newest = sorted(local, key=local.get, reverse=True)
    # A rollback can make an old build current. Prefer real activation order and
    # fall back to build age only while the history is shorter than the window.
    order = dict.fromkeys([*(r.IMAGE + r.target(item) for item in served), *newest])
    keep = set(pinned) | set([ref for ref in order if ref in local and ref not in pinned][:fallbacks])
    return [ref for ref in newest if ref not in keep]


def removable(ref):
    obj = json.loads(r.docker('image', 'inspect', ref))[0]
    sha = ref.removeprefix(r.IMAGE)
    if (obj.get('RepoTags') != [ref]
            or (obj['Config'].get('Labels') or {}).get('org.opencontainers.image.revision') != sha
            or r.docker('ps', '-aq', '--filter', 'ancestor=' + obj['Id'])):
        return False
    try:
        remote = json.loads(r.docker('manifest', 'inspect', '--verbose', ref, timeout=20))
    except RuntimeError:
        return False  # not in the registry any more: this is the only copy
    digest = remote.get('Descriptor', {}).get('digest', '') if isinstance(remote, dict) else ''
    return (re.fullmatch(r'sha256:[a-f0-9]{64}', digest) is not None
            and r.IMAGE[:-1] + '@' + digest in (obj.get('RepoDigests') or []))


def cleanup(apply, fallbacks=FALLBACKS):
    if (r.ROOT / 'transition.json').exists() or not (r.ROOT / 'active.json').exists():
        return
    slot = r.active()
    served = remember(slot['release'])
    pinned = [r.IMAGE + r.target(slot['release'])]
    requested = r.ROOT / 'requested'
    if requested.exists():
        pinned.append(r.IMAGE + r.target(requested.read_text().strip()))
    rows = r.docker('image', 'ls', '--format', '{{.Repository}}:{{.Tag}}\t{{.CreatedAt}}', r.IMAGE[:-1])
    local = dict(row.split('\t', 1) for row in rows.splitlines() if TAG.fullmatch(row.split('\t')[0]))
    plan = candidates(served, pinned, local, fallbacks)
    if not plan:
        return
    r.require(r.edge(slot['release']) and r.inspect(slot['name'])['State']['Health']['Status'] == 'healthy',
              'Active release is not healthy')
    for ref in plan:
        if not removable(ref):
            print('Keeping', ref, '(in use, retagged or not in the registry)', flush=True)
            continue
        if apply:
            # Remove by tag without force. Never touch containers or volumes.
            r.docker('image', 'rm', '--no-prune', ref)
        print('Removed' if apply else 'Would remove', ref, flush=True)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--apply', action='store_true')
    args = parser.parse_args()
    with (r.ROOT / 'lock').open('a') as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise SystemExit(0)  # rollout or backup in progress, retry at the next tick
        cleanup(args.apply)
