# TYPO3 Lab production edge

On 24 December 2026 the single Lab A record moved to Hostinger. Abaton DNS Basic has a minimum record TTL of one hour. Public traffic goes through Hostinger's Coolify proxy to the active release on coolify-01. The [reader](../standby/README.md) on coolify-02 is a static fallback for anonymous GET and HEAD requests. This does not cover loss of the edge host. Never install the rehearsal configuration on a public DNS target.

## Request handling

- `public_edge.py` keeps the standard HTTP to HTTPS redirect. The HTTPS router excludes cookies, Authorization, upgrades and sensitive paths from retries. It preserves the upload path and never submits a write to the reader. A separate GET for a maintenance page can replace a gateway error. The anonymous path has bounded retry and a 35-second response header timeout.
- The edge connects to `lab-ingress.internal` by fixed address using mutually authenticated TLS. The origin proxy passes through only the matching SNI and edge address. A separate Traefik container without host ports accepts the edge certificate and trusts forwarded headers on the internal Lab network. Confirm the application sees the correct address after changing proxies.
- `ingress/mirror.py` follows atomic changes to the primary release and the two crawler rules. The systemd path unit watches both files and the timer reconciles them after boot. Preview requests and deployment checks still go to the primary. Internal probes and snapshot fetches use the origin's own TLS name and the Lab HTTP Host.
- The standby route is withdrawn when the current snapshot is missing or 36 hours old. Also withdraw it immediately if unpublished content cannot wait until the next refresh. During an outage, search, login, forms and sessions need the primary. Some dynamic paths may return a maintenance page or a missing-page response.

## Operators

The edge uses /opt/lab-edge and /data/coolify/proxy/lab-edge. Keep all keys private. Keep origin.pem and reader.pem for upstream verification, and client.pem with its private client.key for mutual TLS.

### Public TLS on Hostinger

Both HTTPS routers use the existing `letsencrypt` resolver and HTTP-01 on port 80. The resolver persists its account, certificate chain and key in /data/coolify/proxy/acme.json (mode 0600). Keep the proxy volume persistent and keep the challenge path reachable. [Traefik's ACME documentation](https://doc.traefik.io/traefik/v3.8/reference/install-configuration/tls/certificate-resolvers/acme/) describes the default renewal window for 90-day certificates.

Run `python3 -B /opt/lab-edge/public_edge.py` to reconcile the production configuration. The optional `--managed` flag has the same effect. A normal run leaves unchanged routes alone and never references a static public key pair. The `--bootstrap` mode is reserved for a first deployment before DNS points at the edge. A matching file certificate can suppress automated issuance. Do not remove the only working certificate in front of live requests. Maintain a separate tested TLS path for visitors until the resolver has its own certificate.

Check the stored and served public certificates on Hostinger without displaying any private material. Compare their SHA-256 fingerprints after a deployment or renewal.

```sh
cd /data/coolify/proxy
host=typo3-lab.webconsulting.at
python3 - "$host" <<'PYTHON'
import base64, json, subprocess, sys
with open('acme.json') as storage:
    entries = json.load(storage)['letsencrypt']['Certificates']
entry, = [e for e in entries if e['domain']['main'] == sys.argv[1]]
subprocess.run(['openssl', 'x509', '-noout', '-dates', '-fingerprint', '-sha256'],
               input=base64.b64decode(entry['certificate']), check=True)
PYTHON
openssl s_client -connect "$host:443" -servername "$host" -verify_hostname "$host" -verify_return_error </dev/null 2>/dev/null | openssl x509 -noout -dates -fingerprint -sha256
```

On 24 December 2026 two downloads returned HTTP 404 immediately after issuance. Both were later retrievable. Check the resolver logs and store before retrying. Repeated orders can exhaust issuance limits. The third managed order succeeded. An isolated cold start with external networking disabled served the same verified certificate as the public proxy.

### Origin and standby

The public Lab hostname belongs to Hostinger. The staging hostname belongs to coolify-01 and requires basic authentication. Keep the older Hostinger staging copy on its private Compose network with Traefik disabled. The release, preview and crawler routers on coolify-01 use `tls: {}` without a public certificate resolver. Direct deployment checks authenticate the origin's own TLS name and send the Lab hostname in the HTTP Host header.

When changing certificate ownership, check the old proxy's certificate store as well as router labels. Traefik can continue renewing an unused certificate. Back up the store privately, verify the exact hostname and serial, and preserve every other entry including any shared or wildcard certificate. Verify the store again after the proxy's next routine restart. Never restart a shared proxy just to test the Lab.

On coolify-01 the ingress files live in /opt/lab-ingress. The TLS directory holds server.pem, server.key and the public client.pem. Renew the internal pair before 23 December 2028. The image digest, network name, subnet and allowed address live in image, network, subnet and edge.ip outside Git. Install the three systemd units under /etc/systemd/system. Run mirror.py before start.sh, then tcp.sh. Enable lab-ingress.path and lab-ingress.timer. Check for healthy upstreams and matching release headers after every deployment. Keep the existing primary and reader network reconciliation timers.

Test with `uv run --no-project --with pyyaml python3 -B -m unittest discover` in this directory. From outside, check all language roots, a media range and the backend using the public URL. Expect X-Lab-Edge active on the edge, X-Lab-Release on primary responses and X-Lab-Standby read-only during fallback. Test direct origin access using the same SNI and Host combination as the deployment probes.

## Rollback

Before reverting the A record, provision a valid Lab certificate on the original address and verify the release there using curl --resolve. After DNS propagation, enable renewal only on the host receiving HTTP-01 challenges. Keep both paths operational beyond the old record TTL and verify real traffic before removing any edge service. The rehearsal steps below are isolated test procedures only.

# Historical private rehearsal

The Hostinger Coolify proxy runs an isolated [Traefik failover service](https://doc.traefik.io/traefik/v3.8/reference/routing-configuration/http/load-balancing/service/#failover). At rehearsal time public DNS went directly to coolify-01. Never point DNS at this test router. It accepts only GET and HEAD with the expected host, source address and rehearsal header. It removes cookies and credentials and suppresses response cookies. Use anonymous public URLs only.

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
