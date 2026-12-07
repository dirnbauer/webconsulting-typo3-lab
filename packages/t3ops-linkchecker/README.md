# T3 Ops Link Checker connector

This Composer extension connects an individual TYPO3 installation to **Broken
links** in T3 Ops. It reuses `typo3/cms-linkvalidator` and TYPO3's frontend link
builder; repairs use native DataHandler. Supported API families are TYPO3 12.4,
13.4 and 14.3 on PHP 8.3+. Qualify it on the installation's staging environment
before enabling editorial repair on production.

## Installation

1. Copy this package into the site's managed source tree, for example
   `packages/t3ops-linkchecker`, and register it as a Composer path repository.
   Use the site's normal reviewed Composer/deployment workflow to install
   `webconsulting/t3ops-linkchecker`. Keep its native Linkvalidator dependency
   enabled. Apply the additive `ext_tables.sql` schema through TYPO3's database
   analyzer. Clear the DI/system caches after installation.
2. Create a dedicated **non-admin backend service user** with live-workspace
   access, web mounts for the selected site roots, read permissions for scanned
   tables/fields, and file mounts for searchable files. Grant modify and excluded
   field permissions only where repairs should be allowed, including the allowed
   content types (for example Text or Text & Media) and record languages. The connector never
   impersonates an administrator or bypasses DataHandler permissions.
3. Set the installation's configuration in `config/system/additional.php` (or
   the equivalent TYPO3 12 configuration). Source the secret from the environment;
   do not commit a real key:

   ```php
   $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops_linkchecker'] = [
       'secret' => getenv('T3OPS_LINKS_SECRET'), // independent random key, >= 32 characters
       'backendUser' => 123,                   // actual dedicated service-user uid
       'sites' => 'main,shop',                 // actual TYPO3 site identifiers
       'backendUrl' => 'https://example.org/typo3/',
   ];
   ```

   `backendUrl` is the actual backend entry point, including any installation
   subdirectory or customized entry path. It is not a language/site base URL.
   T3 Ops only renders edit links on the registered installation's HTTPS origin.
4. Configure native Page TSconfig `mod.linkvalidator.searchFields` and
   `mod.linkvalidator.linktypes` on each selected site root. Include the fields
   the editors use; a complete report describes this scope, not every plugin's
   dynamically rendered output. Normal `typolink` and RTE href fields can be
   repaired; unmapped native findings remain visible for manual editing.
5. Run `vendor/bin/typo3 t3ops:links:work` every minute through the site's existing
   scheduler/cron. The command uses an exclusive lock, drains up to ten requests,
   records receipts and returns failure when an operation fails. Configure its
   scheduler timeout and PHP memory limit for the site's measured scope. The
   dashboard reports a missing/stalled worker after two hours.
6. In T3 Ops → Broken links → installation → Set up, paste the same dedicated
   key and choose whether to include the installation in daily checks. Run
   **Check now** and verify scope, freshness and a known broken test link.

The endpoint is `index.php?eID=t3ops_links`. Requests are JSON POSTs signed over
`timestamp + newline + nonce + newline + body` using HMAC-SHA256; the timestamp
window is five minutes and each nonce is accepted once. HTTPS is required from
T3 Ops. Keep server clocks synchronized. Do not put a secret in a URL.

## Record detail routes

The scanner sends a signed request to page type `1977060326` on the **source
page and language**. Its USER_INT content object calls TYPO3's own link builder
with the real source record. The handler identifier and resolved detail page
remain attached to the finding. Two news usages are not collapsed because they
share a table or uid. The destination request follows no redirects; a redirect,
blocked self-request, custom unresolved handler or unavailable context needs
review. A custom site that overrides this page type must choose a nonconflicting
integration before enabling contextual record checks.

Content shared across all languages remains **Needs review** until its detail
links have been checked in every rendered language. It is never reported as
verified merely because the default language responds.

A response from a record page is a reachability check. The migration skill's
record-route parity assertions remain necessary to prove correct content and
behavior. Email and telephone checks validate syntax only. Folder/unknown link
types are explicitly shown as needing review when no native check confirms them.

## Repair behavior

Preview groups at most 200 matching link destinations in one site/language/handler
and detail-page context. Source fingerprints are checked again during execution.
Only destination spans are replaced; text, HTML formatting, `data-href`, comments
and typolink parameters are preserved. Malformed/ambiguous markup is not repaired.
The connector uses the source record's effective TCA configuration, including
content-type overrides. Values are already in database format, so DataHandler's
RTE import transformation is disabled; its permissions, history and reference
updates still run, followed by exact readback inside the transaction.

Saving requires MySQL/MariaDB or PostgreSQL row locks and the same database
connection for the source, history, reference index and log tables. DataHandler
must return no errors and the stored field must exactly match the reviewed
replacement. Workspaces, inherited language fields, linked translations and
unsupported storage layouts require native editing instead. History and normal
TYPO3 undo remain available under the service user.

Each record returns changed/conflict/failed. A worker crash preserves confirmed
receipts and marks remaining records uncertain; it never replays a possible
committed write. The controller retrieves the same receipt and starts a new scan.
Old reports remain visible until a complete fresh report is accepted.

## Qualification checklist

Use a disposable staging fixture with a deleted page, broken anchor, missing
file, external 404, invalid email/phone, and two news handlers/detail pages.
Verify all languages, a nested site, backend record links, least-privilege denial,
stale-preview conflict, native history, an interrupted worker and fresh recheck.
No customer content is changed by the package's portable tests:

```sh
php packages/t3ops-linkchecker/Tests/link-field.test.php
```

The October 2026 implementation was also checked in a disposable VPS DDEV
fixture on TYPO3 **14.3.10**, PHP **8.4**, and MariaDB **10.11**: signed HTTP
queue/status, nonce replay rejection, missing page/file, external 404, email and
telephone syntax, two native record handlers resolving to different detail pages,
destination search, preview, DataHandler repair with history, exact markup
preservation, a fresh scan, language denial, and stale-preview conflict all passed.
The same native scan, two detail routes, duplicate-destination grouping,
DataHandler/history, recheck and stale-conflict flow also passed on TYPO3
**13.4.37**, PHP **8.2**, and MariaDB **10.11**. TYPO3 12 runtime qualification
remains pending: Composer refused the available public packages due to security
advisories. Its security policy was left enabled. These fixtures do not replace
qualification of a site's custom handlers, translations and extensions before
enabling production repair.

Reference APIs: [Linkvalidator](https://docs.typo3.org/c/typo3/cms-linkvalidator/main/en-us/Index.html),
[link handlers](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/LinkHandling/Linkhandler/Index.html),
[DataHandler](https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/DataHandler/Index.html).

## Repeatable fleet enrollment

The optional `t3ops:links:configure` CLI command creates or updates the dedicated
non-admin service account through DataHandler. Supply a private key file with
mode 0600 outside the document root and the actual backend URL:

```sh
php -d memory_limit=512M vendor/bin/typo3 t3ops:links:configure \
  --secret-file=/private/installation-link-key \
  --backend-url=https://example.org/typo3/ --sites=main
```

Use the installation's configured Composer bin directory (some projects use
`bin/typo3`). `--page-access` joins the existing editor groups used by the selected
sites' pages and assigns pages with no group and no public read permission to
the dedicated service group. It preserves page ownership and permission masks;
DataHandler records these assignments in native history. Review those group
memberships when establishing the service account's editorial scope. Its random
password is never returned. The HTTP connector always enforces its selected
sites, fields, languages, workspace and native record permissions.

For a protected staging installation, `--http-auth-file` accepts a private JSON
file with `username` and `password`. The resolver sends these credentials only
to the backend URL's registered HTTPS origin and never follows redirects. The
configuration is written to TYPO3's private instance settings. The package's
`ext_conf_template.txt` keeps it intact when TYPO3 synchronizes extension settings.

`scripts/t3ops/links/installation.py` prepares an inactive sibling release,
installs only this connector and the matching native Linkvalidator, verifies
existing locked versions and source package hashes, and regenerates TYPO3's
native Composer registration without running project scripts. Existing path
package version labels are pinned. A changed path reference is accepted only
when every source file is unchanged. The published source commit, previous
release and worker installation are recorded before verification. Activation
and rollback check ownership of the exact current release. Keep the former
release until the signed check and ordinary frontend checks pass.

The enrollment command, repeated enrollment, a complete native scan/repair flow,
configuration survival through native synchronization and HTTP credential
isolation were qualified in the disposable TYPO3 14.3 fixture. This does not
replace each site's first signed scan and permission check.

Coverage lists unavailable optional tables/fields and records whose language is
not configured for the site. Actual read-permission failures still stop the scan.
Plain text in a non-link field is not treated as a broken destination; native
unmapped findings remain available for manual editing. The signed `health`
operation reports the application context, a database fingerprint and source
revision without returning database credentials. T3 Ops tests this operation
before accepting a new connection key.
# Managed releases

The authenticated T3 Ops project setting `update.installLinkChecker` includes the
connector source and native Linkvalidator in the normal tested minor-update
candidate. Source stays in the customer repository for future deployments.
Enrollment with the dedicated private key and non-administrator account follows
successful deployment. Do not enable the T3 Ops connection until signed health
checks prove the expected source and separate staging and production databases.

Enrollment persists the service group before assigning its numeric ID to the
user, then checks effective table and field permissions. TYPO3 can silently drop
a new-group placeholder when existing editor groups are assigned in the same
write. The native regression covers first and repeated enrollment with an
existing page editor group. Run it only against a fresh disposable SQLite
installation containing this package:

```sh
T3OPS_NATIVE_ENROLLMENT_FIXTURE=1 php packages/t3ops-linkchecker/Tests/configure.php /absolute/fixture/project
```

Queued operations carry an installation identity derived from the private key
and backend URL. A live database copied to staging cannot replay its queued
repairs. Requests from older connectors require a fresh check. Managed service
accounts also retain their username identity, so a copied user ID cannot silently
select a different backend user.
