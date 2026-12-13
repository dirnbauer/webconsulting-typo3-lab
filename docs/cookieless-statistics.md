# TYPO3 Lab page counts

The production Apache vhost sends public document paths to self-hosted Matomo
site **11** at statistics.webconsulting.at. The company site uses **10**.
The lab serves no Matomo browser script, beacon, analytics cookie, identifier,
local storage or consent dialog. Apache counts responses served from
StaticFileCache too. A server request carries the server address and a
constant user agent. Matomo receives no visitor address or client headers.

The site set `webconsulting/lab-statistics` is an opt-in marker. At container
start, `docker/coolify/statistics-pages.php` builds an allowlist from public
TYPO3 page slugs and language bases. New pages enter the list at the next
container start. Record detail URLs and unknown paths are omitted. If export
fails, no counts are sent.

Apache passes only the original path of successful top-level GET requests
without query strings to an unprivileged process. DNT, Sec-GPC, prefetches,
frames and TYPO3 session cookies exclude a request. Browsers without Fetch
Metadata are undercounted. No per-person or session statistics are possible.
The sender has a bounded number of outstanding requests and drops counts
on overload. It never uses the general access log. Hosting access logs are
separate and require their own retention and access controls.

The Matomo installation enforces cookieless tracking. For sites 10 and 11,
verify two-byte IP masking before enrichment, random config IDs, DNT,
referrer path removal and the 90-day raw log deletion setting. Summaries can
outlive the raw records. Confirm retention, recipients, lawful basis and
objections with the controller when changing the processing.

Verify the count for a real navigation to an approved slug. A client with
Sec-GPC or DNT must not contribute. A browser network trace must contain no
Matomo requests. Run the LabStatisticsTest suite and check Apache syntax
before deploying changes. The implementation uses the
[Matomo HTTP Tracking API](https://developer.matomo.org/api-reference/tracking-api).
