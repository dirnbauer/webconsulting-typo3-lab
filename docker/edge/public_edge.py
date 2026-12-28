"""Install the Lab edge with Traefik-managed public TLS."""

import json
import os

from configure import HOST, ROOT, TARGET, build

BASE = "/traefik/lab-edge/"


def public_config(managed=True):
    data = build()
    # A matching file certificate can suppress ACME discovery. Never mix them.
    if managed:
        del data["tls"]
    else:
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


def install(managed=True):
    os.umask(0o077)
    files = ["origin.pem", "client.key", "client.pem", "reader.pem"]
    if not managed:
        files.extend(["live.key", "live.pem"])
    for name in files:
        if not (ROOT / "lab-edge" / name).is_file():
            raise SystemExit("Missing " + name)
    prior = json.loads(TARGET.read_text())
    if set(prior["http"]["routers"]) not in (
        {"lab-rehearsal"},
        {"lab-read", "lab-direct", "lab-http"},
    ):
        raise SystemExit("Unexpected current routes")
    if not managed and any(
        router.get("tls", {}).get("certResolver")
        for router in prior["http"]["routers"].values()
    ):
        raise SystemExit("Cannot replace managed TLS with a bootstrap certificate")
    desired = public_config(managed)
    if desired == prior:
        return
    pending = ROOT / "lab-edge/public.pending"
    pending.write_text(json.dumps(desired, indent=2))
    pending.replace(TARGET)


if __name__ == "__main__":
    import argparse

    parser = argparse.ArgumentParser(description=__doc__)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument(
        "--managed",
        action="store_true",
        help="Use the Let's Encrypt resolver (default).",
    )
    mode.add_argument(
        "--bootstrap",
        dest="managed",
        action="store_false",
        help="Install the temporary file certificate before first DNS cutover only.",
    )
    parser.set_defaults(managed=True)
    install(parser.parse_args().managed)
