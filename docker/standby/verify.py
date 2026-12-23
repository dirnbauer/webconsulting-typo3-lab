"""Validate the static server locally on 02, with its own certificate and no DNS."""

import http.client
import socket
import ssl
import subprocess
from pathlib import Path
from urllib.parse import quote

HOST = "typo3-lab.webconsulting.at"
ROOT = Path("/srv/typo3-lab-standby/current")
CERT = Path("/opt/typo3-lab-standby/tls/preview.pem")
IP = subprocess.check_output(
    [
        "docker",
        "inspect",
        "typo3-lab-standby",
        "--format",
        "{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}",
    ],
    text=True,
).strip()
context = ssl.create_default_context(cafile=str(CERT))


def check(path, status=200, method="GET", headers=None):
    con = http.client.HTTPSConnection(HOST, context=context, timeout=8)
    with socket.create_connection((IP, 8443), timeout=8) as tcp:
        con.sock = context.wrap_socket(tcp, server_hostname=HOST)
        try:
            con.request(method, quote(path), headers=headers or {})
            res = con.getresponse()
            body = res.read()
            if res.status != status or res.getheader("X-Lab-Standby") != "read-only":
                raise RuntimeError(f"{path} HTTP {res.status}, expected {status}")
            return body
        finally:
            con.close()


count = 0
for file in ROOT.rglob("index.html"):
    path = "/" + str(file.relative_to(ROOT))[:-10]
    if path in ("/search/", "/de/suche/", "/hu/kereses/", "/zh/search/"):
        check(path, 503)
        continue
    body = check(path)
    if (
        body != file.read_bytes()
        or b"<main" not in body
        or b"<form " in body.lower()
        or b'role="status" style=' not in body
    ):
        raise RuntimeError(f"Invalid static document {path}")
    count += 1
if count < 400:
    raise RuntimeError("Incomplete mirror")
check("/", 503, "POST")
check("/typo3/", 503)
check("/fileadmin/ai-chat/", 503)
check("/not-a-lab-page/", 404)
check("/.env", 404)
movie = next((ROOT / "fileadmin/films/home").glob("*.mp4"))
if (
    len(
        check(
            "/" + str(movie.relative_to(ROOT)), 206, headers={"Range": "bytes=0-2047"}
        )
    )
    != 2048
):
    raise RuntimeError("Video streaming unavailable")
print(
    count,
    "HTML pages identical over HTTPS, write and private routes blocked, 404 and video range OK",
)
