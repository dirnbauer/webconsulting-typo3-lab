#!/usr/bin/env python3
"""Build a read-only mirror of the Lab's public sitemap on the secondary only."""

import datetime
import fcntl
import json
import os
import re
import shutil
import time
from concurrent.futures import ThreadPoolExecutor
from functools import cache
from html import unescape
from ipaddress import IPv4Address
from pathlib import Path
from urllib.parse import quote, unquote, urljoin, urlsplit
from xml.etree import ElementTree

import urllib3

HOST = "typo3-lab.webconsulting.at"
BASE = "https://" + HOST
# Authenticate the origin directly even when the public Lab certificate moves.
ORIGIN_TLS = "coolify.webconsulting.at"
ROOT = Path("/srv/typo3-lab-standby")


@cache
def pool():
    primary = IPv4Address(Path("/etc/typo3-lab/origin.ip").read_text().strip())
    return urllib3.HTTPSConnectionPool(
        str(primary),
        443,
        assert_hostname=ORIGIN_TLS,
        server_hostname=ORIGIN_TLS,
        cert_reqs="CERT_REQUIRED",
        maxsize=4,
        block=True,
    )


LANG = {
    "": "Maintenance in progress. You can read the site. Search, forms and sign-in will return shortly.",
    "de/": "Wartungsarbeiten. Die Seiten bleiben lesbar. Suche, Formulare und Anmeldung sind bald wieder verfügbar.",
    "hu/": "Karbantartás. Az oldalak olvashatók. A keresés, az űrlapok és a bejelentkezés hamarosan ismét elérhető.",
    "zh/": "网站维护中。您仍可浏览页面，搜索、表单和登录功能将很快恢复。",
}
ASSET = re.compile(
    r"\.(?:css|m?js|jpe?g|gif|png|avif|ico|webp|svg|woff2?|ttf|vtt|mp4|webm|mp3|webmanifest)$",
    re.IGNORECASE,
)
LINK = re.compile(
    r"""\b(?:src|href|poster|data-src|data-poster)=["']([^"'<> ]+)["']""", re.IGNORECASE
)
CSS = re.compile(r"""url\(\s*["']?([^)"'\s]+)""", re.IGNORECASE)
IMPORT = re.compile(r"""(?:from\s*|import\s*\(?\s*)["'`]([^"'`]+)["'`]""")


def clean(url, parent="/"):
    u = urlsplit(urljoin(BASE + parent, unescape(url)))
    path = unquote(u.path)
    if (
        u.scheme != "https"
        or u.netloc != HOST
        or not path.startswith("/")
        or path.startswith("//")
    ):
        return None
    if (
        any(c in path for c in ("\\", "%", chr(0), "?", "#", "/.", "//"))
        or not path.isprintable()
    ):
        return None
    if path.lower().startswith(("/typo3/", "/fileadmin/ai-chat/", "/@", "/api/")):
        return None
    return path


def links(body, parent):
    refs = CSS.findall(body)
    if parent.endswith(("/", ".html")):
        for path in re.findall(
            r"(/_assets/[a-f0-9]{32}/Diagrams/[a-zA-Z0-9_-]+[.]html)", body
        ):
            yield path
        refs += LINK.findall(body)
        for group in re.findall(r'\bsrcset="([^"]+)"', body):
            refs += [s.strip().split()[0] for s in group.split(",") if s.strip()]
    elif parent.endswith((".mjs", ".js")):
        refs += IMPORT.findall(body)
        # Vite emits a path -> revision lookup. The browser constructs these URLs.
        if "/_assets/vite/diagrams/" in body:
            for source, revision in re.findall(
                r'"(/(?:fileadmin|_assets)/[a-zA-Z0-9_./-]+[.]svg)"\s*:\s*[`"]([a-f0-9]{12})[`"]',
                body,
            ):
                for mode in ("light", "dark"):
                    refs.append(f"/_assets/vite/diagrams/{revision}/{mode}{source}")
    for url in refs:
        if len(url) > 1024 or not ASSET.search(url.split("?")[0].split("#")[0]):
            continue
        path = clean(url, parent)
        if (
            path
            and ASSET.search(path)
            and path.startswith(
                ("/_assets/", "/fileadmin/", "/typo3temp/", "/assets/", "/favicon")
            )
        ):
            yield path


def fetch(path, file, limit, prior=None):
    if shutil.disk_usage(ROOT).free < 22 * 1024**3:
        raise RuntimeError("Disk reserve reached")
    headers = {
        "Host": HOST,
        "DNT": "1",
        "User-Agent": "Webconsulting-Lab-Standby/1.0",
        "Accept-Encoding": "identity",
    }
    if prior and prior.is_file():
        from email.utils import formatdate

        headers["If-Modified-Since"] = formatdate(prior.stat().st_mtime, usegmt=True)
    for n in range(3):
        started = time.monotonic()
        try:
            r = pool().urlopen(
                "GET",
                quote(path, safe="/@-_.~"),
                headers=headers,
                preload_content=False,
                redirect=False,
                retries=False,
                timeout=urllib3.Timeout(connect=5, read=30),
            )
            try:
                if r.status == 304 and prior and prior.is_file():
                    os.link(prior, file)
                    return None
                if r.status != 200:
                    raise RuntimeError("HTTP " + str(r.status))
                if not path.endswith(("/", ".html")) and "text/html" in r.headers.get(
                    "Content-Type", ""
                ):
                    raise ValueError("HTML for asset")
                with file.open("wb") as f:
                    for part in r.stream(128 * 1024):
                        if f.tell() + len(part) > limit:
                            raise ValueError("Too large")
                        f.write(part)
                if not file.stat().st_size:
                    raise ValueError("Empty")
                if prior and r.headers.get("Last-Modified"):
                    from email.utils import parsedate_to_datetime

                    stamp = parsedate_to_datetime(
                        r.headers["Last-Modified"]
                    ).timestamp()
                    os.utime(file, (stamp, stamp))
                return r.headers.get("X-Lab-Release")
            finally:
                r.close()
                r.release_conn()
        except (urllib3.exceptions.HTTPError, RuntimeError):
            if n == 2:
                raise
            time.sleep(2**n)
        finally:
            # A slow PHP response gets its own recovery interval before the next page.
            elapsed = time.monotonic() - started
            time.sleep(min(15, max(0.25, elapsed)) if path.endswith("/") else 0.025)


def build(stage):
    paths = {}
    old = ROOT / "current"
    for prefix in LANG:
        for section in ("pages", "news"):
            p = "/" + prefix + "sitemap-type/" + section + "/sitemap.xml"
            target = stage / p[1:]
            target.parent.mkdir(parents=True, exist_ok=True)
            fetch(p, target, 8_000_000)
            for loc in ElementTree.parse(target).findall("{*}url/{*}loc"):
                path = clean(loc.text)
                if path and path.endswith("/") and path.startswith("/" + prefix):
                    paths[path] = prefix
    if not all(
        "/" + lang in paths and list(paths.values()).count(lang) > 100 for lang in LANG
    ):
        raise RuntimeError("Incomplete sitemap")
    print("Sitemap", len(paths), flush=True)

    def grab(p):
        f = stage / p[1:]
        page = p.endswith("/")
        if page:
            f = f / "index.html"
        f.parent.mkdir(parents=True, exist_ok=True)
        try:
            rev = fetch(
                p, f, 12_000_000 if page else 320_000_000, None if page else old / p[1:]
            )
            if page:
                html = f.read_text()
                if (
                    not rev
                    or "<main" not in html
                    or "</html>" not in html
                    or "typo3-backend" in html[:500]
                ):
                    raise ValueError("Invalid page")
                notice = (
                    '<aside role="status" style="text-align:center;padding:12px;background:#103540;color:white;font:16px/1.4 system-ui">'
                    + LANG[paths[p]]
                    + "</aside>"
                )
                html = re.sub(
                    r"(<body\b[^>]*>)", lambda m: m[0] + notice, html, count=1
                )
                html = re.sub(
                    r"<form\b[^>]*>", "<div inert hidden>", html, flags=re.IGNORECASE
                )
                html = re.sub(r"</form\s*>", "</div>", html, flags=re.IGNORECASE)
                f.write_text(html)
                return rev, set(links(html, p))
            if p.endswith((".js", ".mjs", ".css", ".html")):
                return None, set(links(f.read_text(errors="replace"), p))
            return None, set()
        except (urllib3.exceptions.HTTPError, OSError, RuntimeError, ValueError) as e:
            print("Failed", p[:155], type(e).__name__, str(e)[:85], flush=True)
            f.unlink(missing_ok=True)
            return False, set()

    seen = set()
    todo = set(paths)
    failures = []
    versions = set()
    # Rendering hits PHP and the live database. Keep one page request in flight.
    with (
        ThreadPoolExecutor(max_workers=1) as pages,
        ThreadPoolExecutor(max_workers=3) as assets,
    ):
        while todo:
            todo = sorted(set(todo) - seen)
            if not todo:
                break
            seen.update(todo)
            refs = set()
            pool = pages if todo[0].endswith("/") else assets
            for i, (p, (rev, new)) in enumerate(zip(todo, pool.map(grab, todo)), 1):
                if rev is False:
                    failures.append(p)
                elif rev:
                    versions.add(rev)
                refs.update(new)
                if i % 100 == 0:
                    print("Fetched", i, "of", len(todo), flush=True)
            todo = refs
            print(
                "Batch",
                len(seen),
                "references",
                len(refs),
                "failed",
                len(failures),
                flush=True,
            )
    if failures or len(versions) != 1:
        raise RuntimeError("Incomplete or mixed snapshot")
    meta = {
        "pages": len(paths),
        "assets": len(seen) - len(paths),
        "release": versions.pop(),
    }
    print(json.dumps(meta), flush=True)
    if len(seen) - len(paths) < 100 or not list(
        (stage / "fileadmin/films/home").glob("*.mp4")
    ):
        raise RuntimeError("Missing assets")
    if not all(
        'role="status" style=' in (stage / p[1:] / "index.html").read_text()
        for p in paths
    ):
        raise RuntimeError("Page missing the maintenance notice")
    stage.chmod(0o755)
    temp = ROOT / "next"
    temp.unlink(missing_ok=True)
    temp.symlink_to(stage.name)
    temp.replace(old)
    # Keep one known-good predecessor even if several intervening runs failed.
    valid = [
        p
        for p in sorted(ROOT.glob("snapshot-*"), reverse=True)
        if p != stage
        and re.fullmatch(r"snapshot-[0-9]{8}T[0-9]{6}Z", p.name)
        and p.is_dir()
        and not p.is_symlink()
        and p.stat().st_mode & 0o004
    ]
    for prev in valid[1:]:
        shutil.rmtree(prev)


if __name__ == "__main__":
    os.umask(0o022)
    with (ROOT / "lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        for incomplete in ROOT.glob("snapshot-*"):
            if (
                incomplete.is_dir()
                and not incomplete.is_symlink()
                and re.fullmatch(r"snapshot-[0-9]{8}T[0-9]{6}Z", incomplete.name)
                and not incomplete.stat().st_mode & 0o004
                and incomplete != (ROOT / "current").resolve()
            ):
                shutil.rmtree(incomplete)
        folder = ROOT / (
            "snapshot-" + datetime.datetime.now(datetime.UTC).strftime("%Y%m%dT%H%M%SZ")
        )
        folder.mkdir(mode=0o700)
        try:
            build(folder)
        finally:
            if folder != (ROOT / "current").resolve() and folder.exists():
                shutil.rmtree(folder)
