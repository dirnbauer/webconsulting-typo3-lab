"""Reconcile the source-restricted standby path after a proxy recreation."""

import json
import os
import subprocess
import time
from ipaddress import IPv4Address
from pathlib import Path

NETWORK = "typo3-lab-standby_standby"
ROUTE = Path("/data/coolify/proxy/dynamic/lab-standby-tcp.yaml")


def docker(*args):
    return subprocess.check_output(["docker", *args], text=True, timeout=15)


def inspect(name):
    return json.loads(docker("inspect", name))[0]


def route():
    edge = IPv4Address(Path("/etc/typo3-lab/edge.ip").read_text().strip())
    reader = inspect("typo3-lab-standby")
    if not reader["State"]["Running"] or not inspect(NETWORK)["Internal"]:
        raise RuntimeError("Expected the reader in an isolated Docker network")
    if NETWORK not in inspect("coolify-proxy")["NetworkSettings"]["Networks"]:
        docker("network", "connect", NETWORK, "coolify-proxy")
    # Resolve by container name on the shared, internal-only Docker network.
    return {
        "tcp": {
            "routers": {
                "lab-reader": {
                    "entryPoints": ["https"],
                    "rule": f"HostSNI(`typo3-lab.webconsulting.at`) && ClientIP(`{edge}/32`)",
                    "service": "lab-reader",
                    "tls": {"passthrough": True},
                }
            },
            "services": {
                "lab-reader": {
                    "loadBalancer": {"servers": [{"address": "typo3-lab-standby:8443"}]}
                }
            },
        }
    }


def fresh(snapshot, now):
    try:
        return (
            snapshot / "index.html"
        ).is_file() and 0 <= now - snapshot.lstat().st_mtime < 36 * 3600
    except OSError:
        return False


if __name__ == "__main__":
    os.umask(0o077)
    if not fresh(Path("/srv/typo3-lab-standby/current"), time.time()):
        ROUTE.unlink(missing_ok=True)
        raise SystemExit("Reader unpublished because the snapshot is missing or stale")
    payload = json.dumps(route(), indent=2)
    if not ROUTE.exists() or ROUTE.read_text() != payload:
        pending = ROUTE.parent.parent / "lab-standby-tcp.pending"
        pending.write_text(payload)
        pending.replace(ROUTE)
