#!/usr/bin/env python3
"""Expire TYPO3 Lab pre-change backups outside the local rollback window."""
import argparse
import os
import shutil
import stat
import time
from pathlib import Path

BACKUPS = Path('/var/backups/typo3-lab')
DAYS = 7
NEWEST = 5
KEEP = 'KEEP'  # an empty file of this name pins a backup indefinitely


def newest_change(path):
    """Newest modification below path, so a backup still being written stays young."""
    latest = path.lstat().st_mtime
    for root, dirs, files in os.walk(path):
        for name in dirs + files:
            try:
                latest = max(latest, os.lstat(os.path.join(root, name)).st_mtime)
            except FileNotFoundError:
                pass
    return latest


def candidates(ages, now, days=DAYS, newest=NEWEST):
    """ages maps each backup name to its newest change; returns names to expire."""
    order = sorted(ages, key=ages.get, reverse=True)
    return sorted(name for name in order[newest:] if now - ages[name] > days * 86400)


def backups(base=BACKUPS):
    """Real top-level backup directories; symlinks, files and pinned backups never qualify."""
    if not base.is_dir() or base.is_symlink():
        return {}
    found = {}
    for entry in base.iterdir():
        if stat.S_ISDIR(entry.lstat().st_mode) and not (entry / KEEP).exists():
            found[entry.name] = newest_change(entry)
    return found


def cleanup(apply, base=BACKUPS, now=None):
    now = time.time() if now is None else now
    ages = backups(base)
    for name in candidates(ages, now):
        path = base / name
        # Recheck right before removal: a write since the scan makes it young again.
        if path.is_symlink() or now - newest_change(path) <= DAYS * 86400:
            continue
        if apply:
            shutil.rmtree(path)
        print('Removed' if apply else 'Would remove', path, flush=True)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--apply', action='store_true')
    # No controller lock: only directories untouched for a week are removed.
    cleanup(parser.parse_args().apply)
