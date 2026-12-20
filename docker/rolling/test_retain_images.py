from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import call, patch

import retain_images as k
import rollout as r


def ref(c):
    return r.IMAGE + c * 40


def release(n, c):
    return str(n) + '-' + c * 40


class RetentionTest(unittest.TestCase):
    def setUp(self):
        tmp = TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        env = patch.multiple(r, ROOT=Path(tmp.name))
        env.start()
        self.addCleanup(env.stop)
        self.local = {ref(c): '2026-12-1' + str(i) for i, c in enumerate('abcde')}

    def test_history_survives_journal_rotation(self):
        k.remember(release(1, 'a'))
        k.remember(release(2, 'b'))
        k.remember(release(2, 'b'))
        self.assertEqual([release(3, 'a'), release(2, 'b'), release(1, 'a')], k.remember(release(3, 'a')))
        self.assertEqual([], k.candidates(k.remember(release(3, 'a')), [ref('a')], {ref('a'): '1', ref('b'): '2'}))

    def test_keeps_active_requested_and_two_fallbacks(self):
        plan = k.candidates([release(9, 'e')], [ref('e'), ref('d')], self.local)
        self.assertEqual([ref('a')], plan)

    def test_rollback_keeps_previously_served_builds(self):
        served = [release(9, 'a'), release(8, 'b'), release(7, 'c')]
        plan = k.candidates(served, [ref('a')], self.local)
        self.assertEqual([ref('e'), ref('d')], plan)

    def test_short_history_fills_with_newest(self):
        plan = k.candidates([release(9, 'b')], [ref('b')], self.local)
        self.assertEqual([ref('c'), ref('a')], plan)

    def test_tight_disk_keeps_only_pinned(self):
        plan = k.candidates([release(9, 'e')], [ref('e'), ref('d')], self.local, 0)
        self.assertEqual([ref('c'), ref('b'), ref('a')], plan)

    def test_rollout_drops_fallbacks_only_when_tight(self):
        for free, calls in ((r.TIGHT, [call(True)]), (r.TIGHT - 1, [call(True), call(True, fallbacks=0)])):
            with patch.object(k, 'cleanup') as cleanup, patch.object(r.shutil, 'disk_usage') as disk:
                disk.return_value.free = free
                r.make_room()
                self.assertEqual(calls, cleanup.call_args_list)

    def test_failed_cleanup_does_not_block_a_rollout(self):
        with patch.object(k, 'cleanup', side_effect=RuntimeError('registry down')), patch('builtins.print'):
            r.make_room()

    def test_window_not_full(self):
        self.assertEqual([], k.candidates([release(9, 'a')], [ref('a')], {ref('a'): '1', ref('b'): '2'}))


if __name__ == '__main__':
    unittest.main()
