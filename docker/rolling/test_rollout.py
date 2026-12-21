import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

import rollout as r


class ReleaseTest(unittest.TestCase):
    def setUp(self):
        tmp = TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        root = Path(tmp.name)
        env = patch.multiple(r, ROOT=root, ROUTE=root / 'routing.yaml')
        env.start()
        self.addCleanup(env.stop)
        self.old = dict(name='blue', workers=[], exclude='video/mp4,audio/mpeg', release='2-' + 'b'*40)
        self.new = {**self.old, 'name': 'green', 'release': '3-' + 'c'*40}

    def test_cold_worker_restart(self):
        with patch.object(r.time, 'sleep'), patch.object(r, 'docker', side_effect=[
                '23 php ai-chat:worker', 'PID COMMAND', '49 php ai-chat:worker', '49 php ai-chat:worker']) as top:
            r.verify_worker('worker')
            self.assertEqual(4, top.call_count)
            top.assert_called_with('top', 'worker', '-eo', 'pid,args')

    def test_warm_localised_result_pages_on_candidate_only(self):
        with patch.object(r, 'docker', return_value='<main>Desiderio</main></html>\n200') as docker, \
                patch('builtins.print'):
            r.warm_search('candidate')
        self.assertEqual(4, docker.call_count)
        for call, path in zip(docker.call_args_list, ['/search/', '/de/suche/', '/zh/search/', '/hu/kereses/']):
            self.assertEqual(('exec', 'candidate', 'curl'), call.args[:3])
            self.assertEqual('http://127.0.0.1' + path + '?tx_solr%5Bq%5D=Desiderio', call.args[-1])
            self.assertIn('DNT: 1', call.args)

    def test_strict_release(self):
        self.assertEqual('b'*40, r.target(self.old['release']))
        for value in ('latest', '0-' + 'b'*40, '1-main', '1-' + 'b'*40 + '\n', '2-../a', '2-' + 'f'*41):
            with self.assertRaises(RuntimeError):
                r.target(value)

    def test_preview_has_an_extra_match(self):
        http = json.loads(r.config(self.new, 'xyz'))['http']
        self.assertEqual(['lab-preview'], list(http['routers']))
        self.assertIn('Header(`X-Lab-Preview`, `xyz`)', http['routers']['lab-preview']['rule'])
        self.assertEqual(['https'], http['routers']['lab-preview']['entryPoints'])

    def test_tls_and_redirect(self):
        http = json.loads(r.config(self.new))['http']
        self.assertEqual('letsencrypt', http['routers']['lab-release']['tls']['certResolver'])
        self.assertEqual(['lab-release-redirect'], http['routers']['lab-release-http']['middlewares'])
        self.assertEqual('http://green:80', http['services']['lab-release']['loadBalancer']['servers'][0]['url'])
        self.assertNotIn('blue', str(http))

    def test_protect_non_lab_containers(self):
        with self.assertRaises(RuntimeError):
            r.retire('database')

    def switch(self, result):
        with patch.object(r, 'docker'), patch.object(r.time, 'sleep'), patch.object(r, 'edge', return_value=True), \
                patch.object(r, 'wait_edge') as check, patch.object(r, 'validate_slot', side_effect=result):
            if RuntimeError in result:
                with self.assertRaises(RuntimeError):
                    r.activate(self.old, self.new)
                self.assertFalse((r.ROOT / 'active.json').exists())
            else:
                r.activate(self.old, self.new)
                self.assertEqual(self.new, r.active())
            self.assertFalse((r.ROOT / 'typo3-lab-preview.yaml').exists())
            return check

    def test_legacy_fallback(self):
        self.old['release'] = ''
        self.switch([None, RuntimeError]).assert_called_once_with('')
        self.assertFalse(r.ROUTE.exists())

    def test_preview_failure(self):
        r.atomic(r.ROUTE, r.config(self.old))
        self.switch([RuntimeError]).assert_not_called()
        self.assertEqual(r.config(self.old), r.ROUTE.read_text())

    def test_late_rollback(self):
        r.atomic(r.ROUTE, r.config(self.old))
        self.switch([None, None, RuntimeError]).assert_called_once_with(self.old['release'])
        self.assertEqual(r.config(self.old), r.ROUTE.read_text())

    def test_commit(self):
        r.atomic(r.ROUTE, r.config(self.old))
        self.switch([None, None, None])
        self.assertEqual(r.config(self.new), r.ROUTE.read_text())


if __name__ == '__main__':
    unittest.main()
