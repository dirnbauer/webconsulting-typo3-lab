import fcntl
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

import reindex
import rollout as r


class ReindexTest(unittest.TestCase):
    def setUp(self):
        tmp = TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        root = Path(tmp.name)
        sha = 'a' * 40
        net = 'a' * 24
        (root / 'active.json').write_text(json.dumps(dict(name='blue', release='1-' + sha)))
        self.source = {
            'Config': {'Env': ['TYPO3_TEST=private-value', 'PATH=ignore'],
                       'Labels': {'org.opencontainers.image.revision': sha, 'traefik.docker.network': net}},
            'State': {'Health': {'Status': 'healthy'}},
            'Image': 'sha256:active',
            'Mounts': [{'Destination': d, 'Name': net + '_' + d.split('/')[-1], 'Type': 'volume'}
                       for d in r.VOLUMES | {r.CACHE}],
        }
        services = patch.multiple(r, ROOT=root, inspect=lambda n: self.source, edge=lambda rev: True,
                                  single=lambda service: True, capacity=lambda: None)
        services.start()
        self.addCleanup(services.stop)
        run = patch('reindex.subprocess.run')
        self.run_cmd = run.start()
        self.addCleanup(run.stop)

    def test_isolation_and_secret_handling(self):
        reindex.run('pending')
        args = self.run_cmd.call_args.args[0]
        self.assertIn('--pending', args)
        self.assertNotIn('--index', args)
        self.assertIn('--rm', args)
        self.assertIn('sha256:active', args)
        self.assertEqual('2304m', args[args.index('--memory') + 1])
        self.assertIn('traefik.enable=false', args)
        self.assertIn(r.CACHE, args)
        self.assertFalse(any(':' + r.CACHE in a for a in args))
        self.assertIn('private-value', self.run_cmd.call_args.kwargs['env'].values())
        self.assertNotIn('private-value', ' '.join(args))
        self.assertTrue(self.run_cmd.call_args.kwargs['check'])

    def test_explicit_rebuild_verifies_and_scopes(self):
        reindex.run('index', '505,69', 'pages')
        self.assertEqual(['--site=505,69', '--only=pages', '--index', '--verify'],
                         self.run_cmd.call_args.args[0][-4:])

    def test_full_rebuild_targets_standby_and_rechecks_all_sites(self):
        with patch('solr_slots.switch', side_effect=lambda src, slot, build: build('green')):
            reindex.run('index')
        first, second = [call.args[0] for call in self.run_cmd.call_args_list]
        for cmd in (first, second):
            self.assertIn('LAB_SOLR_TARGET=green', cmd)
            self.assertIn('--generation=green', cmd)
        self.assertEqual(['--index', '--verify'], first[-2:])
        self.assertEqual('--check', second[-1])
        script = second[second.index('-ec') + 1]
        self.assertIn('as_www php "$@"; exec setpriv', script)
        self.assertIn('sitepackage:research --no-interaction', script)
        self.assertNotIn('--seed', script)
        self.assertNotIn('sitepackage:research', ' '.join(first))

    def test_atlas_requires_standby_and_full_scope(self):
        for site, target in [(None, None), ('505', 'green')]:
            with self.assertRaises(RuntimeError):
                reindex.worker(self.source, 'a' * 40, 'finish', site=site, target=target)
        self.run_cmd.assert_not_called()

    def test_check_does_not_index(self):
        reindex.run('check')
        args = self.run_cmd.call_args.args[0]
        self.assertEqual('--check', args[-1])
        self.assertNotIn('sitepackage:research', ' '.join(args))
        self.assertNotIn('--index', args)

    def test_refuse_overlap_or_mismatched_release(self):
        with (r.ROOT / 'lock').open('a') as lock:
            fcntl.flock(lock, fcntl.LOCK_EX)
            with self.assertRaises(BlockingIOError):
                reindex.run('index')
        (r.ROOT / 'transition.json').touch()
        with self.assertRaises(RuntimeError):
            reindex.run('index')
        (r.ROOT / 'transition.json').unlink()
        self.source['Config']['Labels']['org.opencontainers.image.revision'] = 'b' * 40
        with self.assertRaises(RuntimeError):
            reindex.run('index')
        self.run_cmd.assert_not_called()

    def test_bad_filter_cannot_become_full_rebuild(self):
        for args in [('index', ''), ('index', '0'), ('index', '505', ''), ('pending', '505', 'pages')]:
            with self.assertRaises(RuntimeError):
                reindex.run(*args)
        self.run_cmd.assert_not_called()
