# TYPO3 Lab maintenance reader on coolify-02

This isolated, read-only second web server serves anonymous pages through the Hostinger edge when the primary fails. The primary web, Solr and MariaDB are still authoritative. Only the edge has access to the reader through the restricted TLS passthrough route.

## Data flow

The unprivileged snapshot service on coolify-02 connects to the primary IPv4 address in `/etc/typo3-lab/origin.ip`, verifying the primary server certificate with its own SNI name and sending the public Lab HTTP Host. No cookies, DB dump, private fileadmin sync, vault keys or user sessions are needed. It reads the public pages and news sitemaps in four languages. Assets include referenced fonts, styles, scripts, images, captions and videos. URLs created only at runtime, third-party embeds, downloads, satellite domains and content outside those sitemaps are outside the coverage guarantee.

The service builds a fresh directory, checks the release, responses, inventory and maintenance notices, then switches the current symlink atomically. It keeps the preceding successful snapshot. Unchanged assets can be hard-linked on HTTP 304. If a refresh fails, inspect the journal and the age of current. Previously public pages stay on that copy until refresh. Refresh or remove the snapshot promptly after sensitive content is unpublished. Do not serve a stale snapshot to visitors.

The daily job starts between 04:15 and 04:25 Vienna time. It fetches one HTML page at a time with an adaptive pause, then up to three assets at once. It stops accepting downloads with less than 22 GiB available. Keep the primary IP and sitemap paths under review when changing the topology.

The Nginx container runs as UID 101 with read-only mounts, no Docker socket, no public port, no default route and a separate preview certificate. Search routes, backend and writes return 503. HTML forms are disabled. The edge pins this reader certificate. Rotate both sides together before 23 December 2027. Its private key stays in the server's tls directory. Regenerate the preview certificate before expiration and recreate only this container if the mounted directory changes.

## Install on coolify-02

Requires Python 3.12 with urllib3 2, Docker Compose, systemd and OpenSSL. Install the reviewed files in /opt/typo3-lab-standby, owned by root, outside the writable snapshot directory. Verify the pinned Nginx digest is present. Configure that address in a root-owned file readable by labstandby. For first installation only, create the unprivileged account, storage and TLS material.

```sh
cd /opt/typo3-lab-standby
useradd --system --no-create-home --home-dir /srv/typo3-lab-standby --shell /usr/sbin/nologin labstandby
install -d -m755 -o labstandby -g labstandby /srv/typo3-lab-standby
sh preview-cert.sh
runuser -u labstandby -- python3 -B -m unittest test_snapshot.py
docker compose config -q
docker compose run --rm --no-deps --entrypoint nginx public-pages -t
install -m 644 typo3-lab-standby.service typo3-lab-standby.timer /etc/systemd/system/
systemctl daemon-reload
systemctl start typo3-lab-standby.service
docker compose up -d
python3 -B verify.py
systemctl enable --now typo3-lab-standby.timer
```

## Verify and roll back

```sh
cd /opt/typo3-lab-standby
systemctl list-timers typo3-lab-standby.timer
journalctl -u typo3-lab-standby.service -n 25
readlink /srv/typo3-lab-standby/current
docker compose ps
python3 -B verify.py
```

For browser checks, forward local 127.0.0.1:18443 through the existing administrative SSH path to port 8443 of the reader container on coolify-02. Obtain its current address via Docker inspect. Derive the public SPKI pin on coolify-02 with the command below. Supply the pin in LAB_PREVIEW_SPKI and run `node docker/standby/smoke.cjs` locally. The script maps the canonical hostname only inside this Chromium process. Other origins are blocked.

```sh
openssl x509 -in tls/preview.pem -pubkey -noout | openssl pkey -pubin -outform DER | openssl dgst -sha256 -binary | openssl base64 -A
```

To stop the rehearsal, disable the timer with `systemctl disable --now typo3-lab-standby.timer`, stop any refresh with `systemctl stop typo3-lab-standby.service`, then use `docker compose down` in this directory. Snapshots remain on disk. To revert content with refresh stopped, select the last validated snapshot directory and atomically replace current using a temporary relative symlink and mv -T. Run verify.py again before use.

## Public traffic

See the [production edge](../edge/README.md) for active routing and rollback.

## Planning a new installation

Use an independent TLS endpoint with health checks and a tested way back to 01. A second A record alone does not provide health-aware routing. Check TTL, write handling, live proxies, DNS rights, public TLS, expired snapshots and client caches before changing DNS. First rehearse origin loss with a separate hostname and test that recovery restores live traffic. For fully dynamic service during a reboot, plan separate database, sessions, file storage and search availability with a single writer, failback and worker coordination. Do not reboot the primary as a test of this reader alone.
