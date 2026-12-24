# Lab failover rehearsal

The Hostinger Coolify proxy runs an isolated [Traefik failover service](https://doc.traefik.io/traefik/v3.8/reference/routing-configuration/http/load-balancing/service/#failover). Public DNS still goes directly to coolify-01. Never point DNS at this test router. It accepts only GET and HEAD with the expected host, source address and rehearsal header. It removes cookies and credentials and suppresses response cookies. Use anonymous public URLs only.

Both upstreams receive HTTPS probes for the home page every 15 seconds. Only a direct 200 passes. On a primary 502 through 504, the service can also try the reader during the health check interval. The request body limit is 16 KiB. The [reader](../standby/README.md) serves a snapshot. Search, login and submissions are unavailable there. A successful health check alone cannot establish snapshot freshness.

## Installation

Use root-owned files in /etc/typo3-lab with one IPv4 address per file. Keep these files and keys outside Git. Both proxies need the watched dynamic directory and the https entry point. Run `python3 -B -m unittest test_edge.py` from this directory before installation.

1. On coolify-02 verify the reader, set origin.ip and edge.ip, and copy standby-route.py into /opt/typo3-lab-standby. Install both lab-standby-route units under /etc/systemd/system. Run `systemctl daemon-reload`, `systemctl start lab-standby-route.service` and `systemctl enable --now lab-standby-route.timer`. The timer reconnects a recreated proxy to the internal network. Only the edge address with the Lab SNI can use the TLS passthrough route.
2. On Hostinger configure origin.ip, reader.ip and probe.ip for the primary, reader and third test host. Copy configure.py to /opt/lab-edge. Create /data/coolify/proxy/lab-edge with mode 0700. Copy only the reader's public tls/preview.pem there as reader.pem. Verify its fingerprint over the administrative connection.
3. For initial setup only, run the following on Hostinger. Check certificate expiry before each rehearsal and refresh both trust files after rotation.

```sh
cd /data/coolify/proxy/lab-edge
umask 077
host=typo3-lab.webconsulting.at
openssl req -x509 -newkey rsa:3072 -nodes -days 90 -subj "/CN=$host" \
  -addext "subjectAltName=DNS:$host" -keyout edge.key -out edge.pem
python3 -B /opt/lab-edge/configure.py
```

Check the proxy logs for router or TLS errors. The installer refuses unmanaged changes. Transfer only the public edge.pem to an approved probe host and verify its fingerprint independently.

## Controlled test

From coolify-02 with edge.pem in the current directory, sample the following request throughout the test. Also monitor the normal public URL independently, without a DNS override or rehearsal header.

```sh
host=typo3-lab.webconsulting.at
curl --resolve "$host:443:$(cat /etc/typo3-lab/edge.ip)" --cacert edge.pem \
  --max-time 40 -sS -D - -H 'X-Lab-Rehearsal: reader' -o /dev/null "https://$host/"
```

Expect HTTP 200 and X-Lab-Edge rehearsal. The primary sends X-Lab-Release. During failover expect X-Lab-Standby read-only. Verify the four languages and a media range request. Check that the reader returns 503 for search and backend. Confirm requests without the header and POST requests cannot use the test router.

To simulate a fault, place a temporary TCP relay named lab-fault-relay on the edge proxy's Docker network. Forward port 19443 to the fixed primary address on port 443 without publishing a host port. Run `python3 -B /opt/lab-edge/configure.py --via-relay`. Confirm live responses. Schedule an automatic restart of the relay before stopping just the relay. Keep the route unchanged during loss and recovery. Confirm live responses resume. Run configure.py again without flags, verify direct primary service and then remove the relay. Keep the primary running throughout.

## Removal and production prerequisites

Move lab-edge.yaml out of /data/coolify/proxy/dynamic on Hostinger and verify the test router is gone. On coolify-02 disable the timer with `systemctl disable --now lab-standby-route.timer`, stop lab-standby-route.service, move lab-standby-tcp.yaml outside the dynamic directory and disconnect coolify-proxy from typo3-lab-standby_standby if connected. Verify normal public responses.

Before any public change, provision trusted TLS with renewal, test real application routes, isolate session, upload, backend and write traffic from replay and trust forwarded client addresses only from the edge. Enforce freshness and content withdrawal on the reader. Plan for edge failure too. Verify authoritative DNS access, prepare the original records for rollback, lower TTL in advance and allow for existing caches. Keep origin access and certificate renewal working throughout.
