import json
import os
import runpy
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from test_edge import ADDRESSES, FILES


class PublicEdgeTests(unittest.TestCase):
    def script(self):
        with patch.object(Path, "read_text", lambda p: ADDRESSES[p.name]):
            return runpy.run_path(str(FILES / "public_edge.py"))

    def config(self):
        return self.script()["public_config"]()

    def test_managed_install_drops_file_pair_and_is_idempotent(self):
        script = self.script()
        install = script["install"]
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            target = root / "lab-edge.yaml"
            certs = root / "lab-edge"
            certs.mkdir()
            for name in ("origin.pem", "client.key", "client.pem", "reader.pem"):
                (certs / name).touch()
            bootstrap = script["public_config"](False)
            self.assertIn("certificates", bootstrap["tls"])
            target.write_text(json.dumps(bootstrap))
            with (
                patch.dict(install.__globals__, ROOT=root, TARGET=target),
                patch("os.umask"),
            ):
                install()
                self.assertEqual(json.loads(target.read_text()), self.config())
                with patch.object(Path, "replace", side_effect=AssertionError):
                    install(True)
                for name in ("live.pem", "live.key"):
                    (certs / name).touch()
                with self.assertRaisesRegex(SystemExit, "Cannot replace managed TLS"):
                    install(False)

    def test_only_anonymous_read_requests_can_fail_over(self):
        http = self.config()["http"]
        direct = http["routers"]["lab-direct"]
        read = http["routers"]["lab-read"]
        self.assertEqual(direct["service"], "lab-direct")
        self.assertNotIn("failover", http["services"]["lab-direct"])
        self.assertEqual(read["service"], "lab-failover")
        self.assertGreater(read["priority"], direct["priority"])
        for guard in [
            "(Method(`GET`) || Method(`HEAD`))",
            "!HeaderRegexp(`Cookie`",
            "!HeaderRegexp(`Authorization`",
            "!HeaderRegexp(`Upgrade`",
            "!PathRegexp(",
        ]:
            self.assertIn(guard, read["rule"])
        self.assertNotIn("lab-maintenance", read["middlewares"])
        self.assertEqual(
            http["middlewares"]["lab-maintenance"]["errors"]["query"], "/typo3/"
        )

    def test_private_upstream_and_managed_resolver(self):
        data = self.config()
        self.assertNotIn("tls", data)
        http = data["http"]
        for name in ("lab-origin", "lab-quick"):
            transport = http["serversTransports"][name]
            self.assertEqual(transport["serverName"], "lab-ingress.internal")
            self.assertIn("certificates", transport)
            self.assertIn("rootCAs", transport)
        for key in ("lab-read", "lab-direct"):
            self.assertEqual(http["routers"][key]["tls"]["certResolver"], "letsencrypt")

    def test_missing_and_stale_snapshots_are_withdrawn(self):
        fresh = runpy.run_path(str(FILES / "standby-route.py"))["fresh"]
        with tempfile.TemporaryDirectory() as tmp:
            current = Path(tmp) / "current"
            self.assertFalse(fresh(current, 1))
            (Path(tmp) / "index.html").touch()
            current.symlink_to(tmp)
            os.utime(current, (500, 500), follow_symlinks=False)
            self.assertTrue(fresh(current, 500 + 35 * 3600))
            self.assertFalse(fresh(current, 500 + 36 * 3600))
            self.assertFalse(fresh(current, 499))

    def test_ingress_only_tracks_the_live_release(self):
        config = runpy.run_path(str(FILES / "ingress" / "mirror.py"))["config"]

        def release(url):
            return {
                "http": {
                    "services": {
                        "lab-release": {"loadBalancer": {"servers": [{"url": url}]}}
                    },
                    "routers": {
                        "lab-release-http": {},
                        "lab-release": {
                            "service": "lab-release",
                            "tls": {"certResolver": "letsencrypt"},
                        },
                    },
                    "middlewares": {},
                }
            }

        crawler = {
            "http": {
                "routers": {"budget": {"service": "lab-release"}},
                "middlewares": {},
            }
        }
        with self.assertRaises(ValueError):
            config(release("http://unexpected:80"), crawler)
        active = config(release("http://lab-roll-aabb11223344:80"), crawler)
        self.assertEqual(set(active["http"]["routers"]), {"lab-release", "budget"})
        self.assertEqual(active["http"]["routers"]["lab-release"]["tls"], {})
        auth = active["tls"]["options"]["default"]["clientAuth"]
        self.assertEqual(auth["clientAuthType"], "RequireAndVerifyClientCert")
