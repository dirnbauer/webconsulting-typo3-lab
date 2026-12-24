"""Production Lab edge. Install first with local DNS overrides, then publish DNS."""

import json
import os

from configure import HOST, ROOT, TARGET, build

BASE = "/traefik/lab-edge/"


def public_config(managed=False):
    data = build()
    data["tls"]["certificates"] = [
        {"certFile": BASE + "live.pem", "keyFile": BASE + "live.key"}
    ]
    http = data["http"]
    origin = http["serversTransports"]["lab-origin"]
    origin.update(
        serverName="lab-ingress.internal",
        rootCAs=[BASE + "origin.pem"],
        certificates=[
            {"certFile": BASE + "client.pem", "keyFile": BASE + "client.key"}
        ],
        forwardingTimeouts={"dialTimeout": "4s", "responseHeaderTimeout": "35m"},
    )
    services = http["services"]
    # Preserve the existing upload, streaming and login path. Never retry writes.
    primary = services["lab-origin"]["loadBalancer"]
    services["lab-direct"] = {
        "loadBalancer": {
            key: val for key, val in primary.items() if key != "healthCheck"
        }
    }
    http["serversTransports"]["lab-quick"] = {
        **origin,
        "forwardingTimeouts": {"dialTimeout": "3s", "responseHeaderTimeout": "35s"},
    }
    primary["serversTransport"] = "lab-quick"
    host = f"Host(`{HOST}`)"
    anonymous = (
        " && (Method(`GET`) || Method(`HEAD`))"
        " && !HeaderRegexp(`Cookie`, `.+`) && !HeaderRegexp(`Authorization`, `.+`)"
        " && !HeaderRegexp(`Upgrade`, `.+`)"
        " && !PathRegexp(`(?i)^/(?:[a-z]{2}/)?(?:typo3|api|search|suche|kereses|fileadmin/ai-chat|@[^/]*)(?:/|$)`)"
    )
    tls = {"certResolver": "letsencrypt"} if managed else {}
    https = {"entryPoints": ["https"], "tls": tls, "middlewares": ["lab-public"]}
    http["routers"] = {
        "lab-read": dict(
            **https, rule=host + anonymous, priority=102, service="lab-failover"
        ),
        "lab-direct": dict(**https, rule=host, priority=101, service="lab-direct"),
        "lab-http": {
            "entryPoints": ["http"],
            "rule": host,
            "priority": 101,
            "service": "lab-direct",
            "middlewares": ["lab-https"],
        },
    }
    http["routers"]["lab-direct"]["middlewares"] = ["lab-public", "lab-maintenance"]
    http["middlewares"] = {
        "lab-maintenance": {
            "errors": {
                "status": ["502", "504"],
                "service": "lab-reader",
                "query": "/typo3/",
                "statusRewrites": {"502": "503", "504": "503"},
            }
        },
        "lab-public": {
            "headers": {
                "customRequestHeaders": {"X-Lab-Rehearsal": "", "X-Lab-Preview": ""},
                "customResponseHeaders": {"X-Lab-Edge": "active", "Alt-Svc": ""},
            }
        },
        "lab-https": {"redirectScheme": {"scheme": "https", "permanent": True}},
    }
    return data


def install(managed=False):
    os.umask(0o077)
    for name in [
        "origin.pem",
        "client.key",
        "client.pem",
        "reader.pem",
        "live.key",
        "live.pem",
    ]:
        if not (ROOT / "lab-edge" / name).is_file():
            raise SystemExit("Missing " + name)
    prior = json.loads(TARGET.read_text())
    if set(prior["http"]["routers"]) not in (
        {"lab-rehearsal"},
        {"lab-read", "lab-direct", "lab-http"},
    ):
        raise SystemExit("Unexpected current routes")
    pending = ROOT / "lab-edge/public.pending"
    pending.write_text(json.dumps(public_config(managed), indent=2))
    pending.replace(TARGET)


if __name__ == "__main__":
    import argparse

    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--managed",
        action="store_true",
        help="Enable automatic issuance after DNS is live.",
    )
    install(parser.parse_args().managed)
