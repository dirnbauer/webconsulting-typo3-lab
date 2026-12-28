"""Install the private, read-only failover rehearsal on the independent edge."""

import argparse
import json
import os
from ipaddress import IPv4Address
from pathlib import Path

HOST = "typo3-lab.webconsulting.at"
ROOT = Path("/data/coolify/proxy")
TARGET = ROOT / "dynamic/lab-edge.yaml"


def ip(role):
    return str(IPv4Address(Path("/etc/typo3-lab", role + ".ip").read_text().strip()))


PRIMARY = ip("origin")
READER = ip("reader")
PROBES = [PRIMARY, READER, ip("probe")]
PROBE = "X-Lab-Rehearsal"


def build(relay=False):
    origin = "https://lab-fault-relay:19443" if relay else "https://" + PRIMARY
    sources = " || ".join("ClientIP(`" + ip + "/32`)" for ip in PROBES)
    rule = (
        f"Host(`{HOST}`) && ({sources}) && Header(`{PROBE}`, `reader`)"
        " && (Method(`GET`) || Method(`HEAD`))"
    )
    transports = {}
    services = {}
    for name, url in [("lab-origin", origin), ("lab-reader", "https://" + READER)]:
        transport = {
            "serverName": HOST,
            "forwardingTimeouts": {"dialTimeout": "3s", "responseHeaderTimeout": "30s"},
        }
        if name == "lab-reader":
            transport["rootCAs"] = ["/traefik/lab-edge/reader.pem"]
        transports[name] = transport
        services[name] = {
            "loadBalancer": {
                "passHostHeader": True,
                "serversTransport": name,
                "servers": [{"url": url}],
                "healthCheck": {
                    "path": "/",
                    "hostname": HOST,
                    "interval": "15s",
                    "timeout": "6s",
                    "followRedirects": False,
                    "status": 200,
                    "headers": {"DNT": "1", "User-Agent": "Lab-Edge-Health/1.0"},
                },
            }
        }
    services["lab-failover"] = {
        "failover": {
            "service": "lab-origin",
            "fallback": "lab-reader",
            "errors": {"status": ["502-504"], "maxRequestBodyBytes": 16384},
        }
    }
    return {
        "tls": {
            "certificates": [
                {
                    "certFile": "/traefik/lab-edge/edge.pem",
                    "keyFile": "/traefik/lab-edge/edge.key",
                }
            ]
        },
        "http": {
            "routers": {
                "lab-rehearsal": {
                    "rule": rule,
                    "entryPoints": ["https"],
                    "tls": {},
                    "service": "lab-failover",
                    "middlewares": ["lab-rehearsal"],
                }
            },
            "middlewares": {
                "lab-rehearsal": {
                    "headers": {
                        "customRequestHeaders": {
                            PROBE: "",
                            "Authorization": "",
                            "Cookie": "",
                            "DNT": "1",
                        },
                        "customResponseHeaders": {
                            "X-Lab-Edge": "rehearsal",
                            "Alt-Svc": "",
                            "Set-Cookie": "",
                            "X-Robots-Tag": "noindex, nofollow",
                        },
                    }
                }
            },
            "serversTransports": transports,
            "services": services,
        },
    }


def install(relay):
    os.umask(0o077)
    if TARGET.exists() and json.loads(TARGET.read_text()) not in [
        build(True),
        build(False),
    ]:
        raise SystemExit("Existing file differs from the managed rehearsal")
    for cert in ("reader.pem", "edge.key", "edge.pem"):
        if not (ROOT / "lab-edge" / cert).is_file():
            raise SystemExit("Missing TLS file")
    pending = ROOT / "lab-edge/config.pending"
    pending.write_text(json.dumps(build(relay), indent=2))
    pending.replace(TARGET)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--via-relay",
        action="store_true",
        help="Connect through the test relay in the private rehearsal",
    )
    install(parser.parse_args().via_relay)
