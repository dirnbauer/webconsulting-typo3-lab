import runpy
import unittest
from pathlib import Path
from unittest.mock import patch

FILES = Path(__file__).parent
ADDRESSES = {
    "origin.ip": "192.0.2.1",
    "reader.ip": "192.0.2.2",
    "probe.ip": "192.0.2.3",
    "edge.ip": "192.0.2.4",
}


class EdgeTests(unittest.TestCase):
    def config(self, *, relay=False):
        with patch.object(Path, "read_text", lambda p: ADDRESSES[p.name]):
            script = runpy.run_path(str(FILES / "configure.py"))
            return script["build"](relay)["http"]

    def test_rehearsal_is_not_a_public_route(self):
        config = self.config()
        rule = config["routers"]["lab-rehearsal"]["rule"]
        self.assertIn("Header(`X-Lab-Rehearsal`, `reader`)", rule)
        self.assertIn("ClientIP(`192.0.2.2/32`)", rule)
        self.assertIn("(Method(`GET`) || Method(`HEAD`))", rule)
        headers = config["middlewares"]["lab-rehearsal"]["headers"][
            "customRequestHeaders"
        ]
        for key in ("Cookie", "Authorization", "X-Lab-Rehearsal"):
            self.assertEqual(headers[key], "")

    def test_https_is_checked_and_retry_is_bounded(self):
        config = self.config()
        for key in ("lab-reader", "lab-origin"):
            check = config["services"][key]["loadBalancer"]["healthCheck"]
            transport = config["serversTransports"][key]
            self.assertEqual(check["hostname"], transport["serverName"])
            self.assertEqual(check["status"], 200)
            self.assertFalse(check["followRedirects"])
            self.assertFalse(transport.get("insecureSkipVerify"))
        self.assertTrue(config["serversTransports"]["lab-reader"]["rootCAs"])
        failover = config["services"]["lab-failover"]["failover"]
        self.assertEqual(failover["fallback"], "lab-reader")
        self.assertEqual(failover["errors"]["status"], ["502-504"])
        self.assertGreater(failover["errors"]["maxRequestBodyBytes"], 0)

    def test_relay_only_changes_the_live_upstream(self):
        direct = self.config()
        test = self.config(relay=True)
        urls = test["services"]["lab-origin"]["loadBalancer"]["servers"]
        self.assertEqual(urls[0]["url"], "https://lab-fault-relay:19443")
        urls[0]["url"] = "https://192.0.2.1"
        self.assertEqual(direct, test)

    def test_reader_requires_edge_ip_and_sni(self):
        module = runpy.run_path(str(FILES / "standby-route.py"))
        network = module["NETWORK"]
        data = {
            "typo3-lab-standby": {"State": {"Running": True}},
            network: {"Internal": True},
            "coolify-proxy": {"NetworkSettings": {"Networks": {network: {}}}},
        }
        with (
            patch.dict(module["route"].__globals__, inspect=data.__getitem__),
            patch.object(Path, "read_text", lambda p: ADDRESSES[p.name]),
        ):
            route = module["route"]()["tcp"]["routers"]["lab-reader"]
            self.assertIn("&& ClientIP(`192.0.2.4/32`)", route["rule"])
            self.assertTrue(route["tls"]["passthrough"])
            data[network]["Internal"] = False
            with self.assertRaises(RuntimeError):
                module["route"]()


if __name__ == "__main__":
    unittest.main()
