"""Exercise the actual GitLab deploy script with fake time and HTTP responses."""
import os
from pathlib import Path
import subprocess
from tempfile import TemporaryDirectory
import unittest


SCRIPT = Path(__file__).resolve().parents[2] / 'Build/Scripts/gitlab-deploy.sh'


class DeployTest(unittest.TestCase):
    def run_deploy(self, delay):
        with TemporaryDirectory() as tmp:
            root = Path(tmp)
            # Advance directly through a long host lock, then use 10s ticks.
            commands = {
                'date': 'cat now',
                'sleep': 'now=$(cat now); echo $((now + (now == 0 ? DELAY : $1))) > now',
                'curl': r'''
case "$*" in
    *"-X GET"*) echo '{"build_pack":"dockercompose","git_repository":"extensions/webconsulting-typo3-lab"}'; exit ;;
    *"-X PATCH"*) echo request >> requests; exit ;;
esac
now=$(cat now)
id="$CI_JOB_ID-$CI_COMMIT_SHA"
echo "HTTP/2 200"
case $((now - DELAY)) in
    -*) id="1-$CI_COMMIT_SHA" ;;
    20) echo "X-Lab-Release: $id"; exit 28 ;;
    50) id="$id invalid" ;;
esac
printf 'X-Lab-Release: %s\r\n' "$id"
''',
            }
            for name, body in commands.items():
                path = root / name
                path.write_text('#!/bin/sh\n' + body)
                path.chmod(0o700)
            (root / 'now').write_text('0')
            env = dict(PATH=tmp + ':' + os.environ['PATH'], DELAY=str(delay),
                       COOLIFY_URL='https://invalid.example', COOLIFY_APP_UUID='lab',
                       COOLIFY_DEPLOY_TOKEN_B64='dGVzdA==', CI_JOB_ID='2', CI_COMMIT_SHA='a'*40)
            result = subprocess.run(['sh', str(SCRIPT)], cwd=tmp, env=env, text=True,
                                    capture_output=True, timeout=10)
            self.assertEqual('request\n', (root / 'requests').read_text())
            return result, int((root / 'now').read_text())

    def test_long_lock_then_five_uninterrupted_confirmations(self):
        result, now = self.run_deploy(3120)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertIn('Verified 2-', result.stdout)
        self.assertEqual(3220, now)

    def test_full_solr_build_then_rollout_can_exceed_65_minutes(self):
        result, now = self.run_deploy(3900)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertIn('Verified 2-', result.stdout)
        self.assertEqual(4000, now)

    def test_still_locked_at_deadline(self):
        result, now = self.run_deploy(4800)
        self.assertEqual(1, result.returncode)
        self.assertIn('unconfirmed after 80 min', result.stderr)
        self.assertEqual(4800, now)
