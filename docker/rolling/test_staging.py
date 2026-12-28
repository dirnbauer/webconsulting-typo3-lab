import os
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

import staging


class StagingTest(unittest.TestCase):
    def test_merge_preserves_both_sides_and_rejects_conflict(self):
        with tempfile.TemporaryDirectory() as tmp:
            previous = os.getcwd()
            os.chdir(tmp)
            try:
                git = staging.git
                git('init', '-q', '-b', 'main')
                git('config', 'user.email', 'test@example.org')
                git('config', 'user.name', 'Test')
                git('config', 'commit.gpgsign', 'false')
                Path('shared').write_text('base')
                git('add', '.')
                git('commit', '-qm', 'base')
                git('checkout', '-qb', 'develop')
                Path('local').write_text('staging')
                Path('shared').write_text('develop')
                git('add', '.')
                git('commit', '-qm', 'develop')
                git('checkout', '-q', 'main')
                Path('feature').write_text('live')
                git('add', '.')
                git('commit', '-qm', 'production')
                with patch.object(staging, 'check_staging') as check:
                    commit = staging.merge('develop', git('rev-parse', 'main'))
                    check.assert_called_once()
                    self.assertEqual('staging', git('show', commit + ':local'))
                    self.assertEqual('live', git('show', commit + ':feature'))
                    self.assertEqual(git('rev-parse', 'main'), git('rev-parse', commit + '^2'))
                    self.assertIsNone(staging.merge(commit, git('rev-parse', 'main')))
                    Path('shared').write_text('production')
                    git('commit', '-qam', 'conflicting change')
                    with self.assertRaisesRegex(RuntimeError, 'Merge failed'):
                        staging.merge('develop', 'main')
            finally:
                os.chdir(previous)

    @patch.dict(os.environ, LAB_STAGING_UUID='test')
    def test_other_application_is_never_deployed(self):
        with patch.object(staging, 'git', side_effect=['a'*40, staging.TITLE + 'a'*40]), \
                patch.object(staging, 'check_staging'), \
                patch.object(staging, 'api', return_value={'name': 'production'}) as api:
            with self.assertRaisesRegex(RuntimeError, 'Unexpected Coolify target'):
                staging.deploy('b'*40)
            api.assert_called_once_with('applications/test')

    def test_reject_stale_image(self):
        with patch.dict(os.environ, CI_JOB_TOKEN='test'), patch.object(staging, 'request', side_effect=[
            (200, {}, b'{"token":"test"}'),
            (200, {'Docker-Content-Digest': 'sha256:' + 'a'*64}, b''),
            (200, {'Docker-Content-Digest': 'sha256:' + 'b'*64}, b''),
        ]):
            with self.assertRaisesRegex(RuntimeError, 'image has changed'):
                staging.verify_image('a'*40)

    def test_stale_live_release_and_missing_protection(self):
        with patch.object(staging, 'request', return_value=(200, {'X-Lab-Release': '123-'+'a'*40}, b'')):
            self.assertFalse(staging.still_live('b'*40))
            self.assertFalse(staging.protected())
