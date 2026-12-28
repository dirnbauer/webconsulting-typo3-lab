import os
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

import retain_backups as k

DAY = 86400
NOW = 1_800_000_000


class BackupRetentionTest(unittest.TestCase):
    def setUp(self):
        tmp = TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.base = Path(tmp.name)

    def backup(self, name, age_days, touched_days=None):
        path = self.base / name
        path.mkdir()
        dump = path / 'database.sql.gz'
        dump.write_text('x')
        stamp = NOW - age_days * DAY
        os.utime(dump, (stamp, stamp))
        os.utime(path, (stamp, stamp))
        if touched_days is not None:
            late = path / 'fileadmin.tar.gz'
            late.write_text('y')
            fresh = NOW - touched_days * DAY
            os.utime(late, (fresh, fresh))
            os.utime(path, (stamp, stamp))
        return path

    def run_cleanup(self, apply=True):
        with patch('builtins.print'):
            k.cleanup(apply, self.base, NOW)
        return sorted(p.name for p in self.base.iterdir())

    def test_keeps_window_and_newest_five(self):
        ages = {'d' + str(n): NOW - n * DAY for n in (1, 3, 8, 9, 10, 11, 12, 20)}
        # Five newest stay even when older than the window; then only the window.
        self.assertEqual(['d11', 'd12', 'd20'], k.candidates(ages, NOW))

    def test_quiet_period_keeps_the_last_five(self):
        ages = {'d' + str(n): NOW - n * DAY for n in (30, 31, 32, 33, 34)}
        self.assertEqual([], k.candidates(ages, NOW))

    def test_removes_only_expired_directories(self):
        for n in range(1, 9):
            self.backup('b%02d' % n, n * 2)
        (self.base / 'note.txt').write_text('not a backup')
        self.assertEqual(['b01', 'b02', 'b03', 'b04', 'b05', 'note.txt'], self.run_cleanup())

    def test_preview_changes_nothing(self):
        for n in range(1, 9):
            self.backup('b%02d' % n, n * 2)
        self.assertEqual(8, len(self.run_cleanup(apply=False)))

    def test_backup_still_being_written_is_young(self):
        for n in range(1, 6):
            self.backup('new%d' % n, n)
        self.backup('started-long-ago', 30, touched_days=0)
        self.assertIn('started-long-ago', self.run_cleanup())

    def test_pinned_backup_is_kept(self):
        for n in range(1, 6):
            self.backup('new%d' % n, n)
        (self.backup('pinned', 60) / k.KEEP).write_text('')
        self.backup('expired', 60)
        self.assertEqual(['new1', 'new2', 'new3', 'new4', 'new5', 'pinned'], self.run_cleanup())

    def test_symlinks_are_never_followed(self):
        outside = TemporaryDirectory()
        self.addCleanup(outside.cleanup)
        target = Path(outside.name) / 'keep.txt'
        target.write_text('outside')
        for n in range(1, 6):
            self.backup('new%d' % n, n)
        (self.base / 'link').symlink_to(outside.name)
        self.run_cleanup()
        self.assertTrue(target.exists())
        self.assertTrue((self.base / 'link').is_symlink())

    def test_missing_directory_is_a_no_op(self):
        with patch('builtins.print'):
            k.cleanup(True, self.base / 'missing', NOW)


if __name__ == '__main__':
    unittest.main()
