from contextlib import redirect_stdout
from copy import deepcopy
from io import StringIO
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import Mock, patch

import rollout as r
import solr_slots as s


def index(version):
    return {lang: dict(version=version, total=8020, sites={'one': {'pages': 20, 'profiles': 8000}})
            for lang in s.SEARCH}


class SwitchTest(unittest.TestCase):
    def setUp(self):
        tmp = TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.slot = {'release': '1'}
        self.web = {'Id': 'web', 'Mounts': [dict(Destination='/run/typo3-secrets', Source=tmp.name,
                                               Type='volume', RW=False)]}
        self.path = s.pointer(self.web)
        self.old = index(1)
        self.new = index(2)
        def docker(*args):
            if 'cat' in args:
                return self.path.read_text().strip()
        ctrl = patch.multiple(r, ROOT=Path(tmp.name), active=lambda: self.slot, docker=docker,
                              edge=lambda rev: True, single=lambda svc: {
                                  'Id': 'first', 'State': {'Health': {'Status': 'healthy'}}})
        host = patch.multiple(s, check_window=Mock(), instances=lambda *args: {'blue': 'first', 'green': 'second'},
                              snapshot=lambda cid: self.old if cid == 'first' else self.new, probe=Mock())
        for context in (ctrl, host, redirect_stdout(StringIO())):
            context.__enter__()
            self.addCleanup(context.__exit__, None, None, None)

    def test_build_publish_and_verified_rollback(self):
        def build(target):
            self.assertEqual('green', target)
            self.assertEqual('blue', s.current(self.path))
        s.switch(self.web, self.slot, build)
        self.assertEqual('green', s.current(self.path))
        self.assertEqual(0o644, self.path.stat().st_mode & 0o777)
        with self.path.open() as pinned:
            s.switch(self.web, self.slot)
            self.assertEqual('green', pinned.read().strip())
        self.assertEqual('blue', s.current(self.path))

    def test_missing_pages_under_large_profile_count_and_missing_language(self):
        for key in ('types', 'sites'):
            self.new = index(2)
            if key == 'types':
                self.new['hu']['sites']['one']['pages'] = 1
            else:
                self.new['de']['sites'] = {}
            with self.assertRaises(RuntimeError):
                s.switch(self.web, self.slot, Mock())
            self.assertFalse(self.path.exists())

    def test_rebuild_failure_invalidates_rollback(self):
        s.switch(self.web, self.slot, Mock())
        with self.assertRaises(RuntimeError):
            s.switch(self.web, self.slot, Mock(side_effect=RuntimeError()))
        self.assertFalse((r.ROOT / 'solr-rollback.json').exists())
        self.assertEqual('green', s.current(self.path))

    def test_changed_serving_generation_or_rollback_refused(self):
        with patch.object(s, 'snapshot', side_effect=[deepcopy(self.old), self.new, index(3)]):
            with self.assertRaises(RuntimeError):
                s.switch(self.web, self.slot, Mock())
        self.assertFalse(self.path.exists())
        s.switch(self.web, self.slot, Mock())
        self.old = index(3)
        with self.assertRaises(RuntimeError):
            s.switch(self.web, self.slot)
        self.assertEqual('green', s.current(self.path))

    def test_post_switch_error_restores_old_index(self):
        s.probe.side_effect = [None, None, RuntimeError('No search results')]
        with self.assertRaises(RuntimeError):
            s.switch(self.web, self.slot, Mock())
        self.assertEqual('blue', s.current(self.path))

    def test_invalid_pointer_fails_closed(self):
        self.path.write_text('broken')
        worker = Mock()
        with self.assertRaises(RuntimeError):
            s.switch(self.web, self.slot, worker)
        worker.assert_not_called()


class MaintenanceTest(unittest.TestCase):
    @patch('solr_slots.time.time', return_value=1000)
    @patch('solr_slots.subprocess.check_output')
    def test_upcoming_or_active_reboot_check_defers_build(self, command, clock):
        command.side_effect = ['[{"next":3100000000}]']
        with self.assertRaisesRegex(RuntimeError, 'reboot'):
            s.check_window()
        command.side_effect = ['[{"next":9100000000}]', 'activating']
        with self.assertRaisesRegex(RuntimeError, 'maintenance'):
            s.check_window()
        command.side_effect = ['[{"next":9100000000}]', 'inactive']
        s.check_window()
