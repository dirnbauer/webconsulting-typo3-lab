"""Mirror the active Lab release and crawler limits into the isolated edge ingress."""

import json
import os
import re
from pathlib import Path

import yaml


def config(release, crawler):
    http = release["http"]
    url = http["services"]["lab-release"]["loadBalancer"]["servers"][0]["url"]
    if not re.fullmatch(r"http://lab-roll-[0-9a-f]{12}:80", url):
        raise ValueError("Unexpected upstream")
    del http["routers"]["lab-release-http"]
    for key in ("routers", "middlewares"):
        http[key].update(crawler["http"][key])
    for router in http["routers"].values():
        if router["service"] != "lab-release":
            raise ValueError("Unrecognised service")
        router["tls"] = {}
    release["tls"] = {
        "certificates": [{"certFile": "/tls/server.pem", "keyFile": "/tls/server.key"}],
        "options": {
            "default": {
                "sniStrict": True,
                "clientAuth": {
                    "caFiles": ["/tls/client.pem"],
                    "clientAuthType": "RequireAndVerifyClientCert",
                },
            }
        },
    }
    return release


if __name__ == "__main__":
    os.umask(0o077)
    proxy = Path("/data/coolify/proxy/dynamic")
    body = config(
        json.loads((proxy / "typo3-lab-rollout.yaml").read_text()),
        yaml.safe_load((proxy / "typo3-lab-search-crawler.yaml").read_text()),
    )
    target = Path("/opt/lab-ingress/routes/current.yaml")
    data = json.dumps(body, indent=2)
    if not target.exists() or target.read_text() != data:
        tmp = target.parent.parent / "pending"
        tmp.write_text(data)
        tmp.replace(target)
