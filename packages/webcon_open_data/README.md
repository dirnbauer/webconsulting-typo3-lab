# Open Data from Solr

TYPO3 14.3 extension for publishing selected fields from the same Solr index that drives the website. One catalogue defines both the frontend request builder and the authenticated export API. The profile component issues short-lived, read-only credentials. No additional copy of the indexed records is kept.

## Try it in the Desiderio lab

1. In the [member profile](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/members/profile/#open-data-tokens), choose **Open Data access tokens**. A confirmed personal account can create up to five tokens with a name and a lifetime of 1, 7, 30 or 90 days. In the local lab, the shared demo account can create one 15-minute token per session. The public lab uses confirmed personal accounts.
2. Select **Download data**. In the [catalogue](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/open-data/catalogue/#open-data-downloads), choose **Full dataset** or **All datasets** and a format. Select an active token by name and download the file. The ZIP contains one complete file for each enabled dataset, including empty datasets. Every file uses the selected site language.
3. For an external application, copy the secret immediately after creation and keep it in a secret manager. A lost secret requires replacing the token. Deleting a token revokes it immediately. Account expiry can end access before the chosen token expiry.

**For developers** offers a ten-record API example and an optional pagination script. Set `OPEN_DATA_TOKEN` in your environment. To download the complete events file in a terminal, run

```sh
printf 'Authorization: Bearer %s\n' "$OPEN_DATA_TOKEN" |
  curl -q -fsS -H @- -o events.json 'https://webconsulting-typo3-lab.ddev.site/open-data/v1/download/events.json'
```

For separate numbered files use **Download script (.sh)**. The generated script has no credentials. It uses curl, awk and mktemp to save pages of up to 500 records in a new directory. Each page is valid on its own. Run `sh open-data-all-xml.sh` to use the script generated for all datasets in XML.

## Installation

The Composer package is `webconsulting/webcon-open-data` and the extension key is `webcon_open_data`. Use PHP 8.4 or newer with mbstring and XMLWriter, TYPO3 14.3, and EXT:solr 14 with working site and language connections. Apply the database schema for `tx_webconopendata_token` (including `session_scope` on upgrade), clear the system cache and include the **Open Data from Solr** site set (`webconsulting/webcon-open-data`). The API is disabled by default.

Add **Open Data catalogue** (`webconopendata_catalog`) on a public page and **Open Data access tokens** (`webconopendata_tokens`) to a logged-in member profile. Restrict that page or element to logged-in users. The extension uses the existing registration and login flow. It supports English, German, Hungarian and Chinese. When Desiderio is installed, both elements use its container and button components.

In this lab the site package can create the page and profile elements with `ddev exec vendor/bin/typo3 sitepackage:seed-open-data`. Add `--dry-run` to inspect missing records.

### Site settings

Leave `openData.demoMemberUid` at zero on ordinary sites. The local lab configures the shared demo user (UID 5) as an exception to registration confirmation. Only an established login to that account in the configured folder can request a test token. The server enforces a 15-minute lifetime and separates listing, deletion and browser downloads by session. A copied bearer secret works in external clients until expiry or revocation. Removing the exception invalidates existing demo tokens. All demo sessions share the account’s rate limit.

Use your own page IDs. The lab finds the member folder by slug because the local and live databases assign different UIDs. The slug must identify exactly one visible default-language system folder directly below the site root. You can instead set `openData.memberStoragePid` to a fixed folder UID. If both are set, they must agree. Leaving both unset removes the folder restriction. Enable the confirmation check only when the site uses Femanager's confirmation field. If enabled and the field is absent, access is denied.

```yaml
# config/sites/desiderio/settings.yaml
openData.enabled: true
openData.memberStorageSlug: '/website-users'
openData.requireConfirmedRegistration: true
openData.profilePid: 10917
openData.catalogPid: 12280
openData.demoMemberUid: 0
openData.registerPid: 10916
openData.loginPid: 10903
openData.endpoints: [addresses, events, jobs, glossary, pages, tt_content, news, blog, products, reviews, skills, websites]
openData.formats: [json, csv, xml]
openData.requestsPerMinute: 60
```

### Datasets

| Endpoint | Solr record type | Selected fields |
| --- | --- | --- |
| `addresses` | `tt_address` | Organisation, city, country, industry, services, languages, URL |
| `events` | `tx_sfeventmgt_domain_model_event` | Title, dates, venue, locality, topics, format, URL |
| `jobs` | `tx_jobapplications_domain_model_posting` | Title, employer, department, career level, employment, locality, URL |
| `glossary` | `tx_dpnglossary_domain_model_term` | Term, definition, kind, URL |
| `pages` | `pages` | Page type, parent, headings, metadata, public text, last change, URL |
| `tt_content` | Page collection from `tt_content` | Page, content type, visible heading and text, link to the element |
| `news` | `tx_news_domain_model_news` | Title, publication time, summary, text, URL |
| `blog` | `pages` of type 137 | Title, summary, description, post text, dates, URL |
| `products` | Nook products on the shop page | SKU, name, category, problem, description, specifications, EUR price, rating, image URLs and alternatives |
| `reviews` | Nook demo reviews on the shop page | Product ID, SKU, stars, review title, text, shop reply, URL |
| `skills` | `tx_nrllm_skill` | Name, description, group, audience, licence, update time, URL |
| `websites` | `tx_sitepackage_publicsite` | Public website name, domain, description, categories, regions, URL |

The extension defaults to the first four datasets. Desiderio enables all twelve. Each dataset includes the record UID as `id`. The [bundled catalogue](Configuration/Datasets.yaml) contains the exact column order and translations. The address mapping omits direct contact details. Review every field, including record URLs and free text, for personal information and publication rights before enabling an export.

To change the catalogue, copy the YAML into a site package and set **Extension Configuration → webcon_open_data → catalogFile** to its EXT path, for example `EXT:site_package/Configuration/OpenData.yaml`. Each field key is a public column and each value names a stored Solr field. This smaller catalogue publishes two columns from the event index.

```yaml
calendar:
  type: tx_sfeventmgt_domain_model_event
  labels:
    en: Calendar
    de: Kalender
  fields:
    title: title
    start: eventStart_dateS
```

Select `openData.endpoints: [calendar]` for this example. Every listed endpoint needs a matching catalogue entry. Add new fields to the Solr indexing configuration and reindex first. A missing stored field gives a null or empty value. Use the same access metadata as EXT:solr and keep the index current when visibility changes. Each query uses the current site hash, language connection, record type, public visitor access and start/end times. Records require exactly `['r:0']`. Pages require exactly `['c:0']` and an explicit `openDataPageType_intS` marker. The optional integer `pageType` selects a subset such as blog posts.

### Public page collections

The lab's [page listener](../site_package/Classes/Features/OpenData/PublishedPage.php) adds the marker during normal anonymous page indexing. It excludes access-restricted, password-protected and non-searchable pages. Content element rows cover active public main-column elements in the current language. Their plain text is limited to complete phrases present in the rendered search document. Configuration, forms, private profile fields and raw HTML are excluded.

The optional `items` setting refers to a stored multi-value field named `openData…_stringM` on a public page. Each value is one JSON object. The column mapping selects keys within each object. Rows expire with their parent or at their own end time. The [shop projection](../site_package/Classes/Features/OpenData/ShopCatalogue.php) uses Commerce's visible products, shared images, localised specifications and approved fictional feedback. It omits customer accounts, orders, stock internals and payment data. Embedded rows follow their parent through indexing and deletion and do not create extra results in the website search.

After initial setup, rebuild the page documents in all site languages with `ddev exec vendor/bin/typo3 sitepackage:solr:reindex --site=505 --only=pages --index --verify`. The full lab update also does this. A changed Nook import queues the shop page. Process the queue with `ddev exec vendor/bin/typo3 sitepackage:solr:reindex --site=505 --pending`. After direct editorial changes to products or reviews, reindex the shop page to update the export.

## Export API

Send an HTTPS GET with the bearer header to a complete download route. The endpoint rejects pagination parameters.

| Path under the language base | Response |
| --- | --- |
| `/open-data/v1/download/reviews.json` | All visible reviews in one JSON array |
| `/open-data/v1/download/all.csv.zip` | ZIP with one CSV per enabled dataset |
| `/open-data/v1/download/all.xml.zip` | ZIP with a complete XML document per enabled dataset |

All routes support the configured JSON, CSV and XML formats. A complete download counts as one request. The server reads bounded batches from Solr, assembles each file in temporary storage and returns the attachment after successful completion. The catalogue uses a same-origin POST to the same route with a valid TYPO3 request token and the ID of an active token belonging to the signed-in member. It never needs a saved bearer secret.

### Paginated API

Send an HTTPS GET to `{language-base}/open-data/v1/{dataset}.{format}`. For example, `/de/open-data/v1/events.csv` reads the German connection. Send one bearer secret in the Authorization header. Behind an HTTP Basic proxy, use the separate `X-Open-Data-Token` header for the secret. Never put credentials in the URL.

Only `limit` (1–500, default 500) and `offset` (0–999999, default 0) are accepted. Results are ordered by Solr document ID and then by position within each collection. Advance the offset by the page size until it reaches `X-Total-Count`, the number of Solr matches before the final access check. The index may change during a sequence of downloads.

* **JSON** returns an array of objects with native multivalue arrays.
* **CSV** uses UTF-8, a header, commas and CRLF. Multivalue fields use ` | `. Potential spreadsheet formulas receive a leading apostrophe.
* **XML** contains `records/record` with one element per column and repeated `item` children for multivalue fields.

Responses include `Cache-Control: private, no-store`. Successful exports report `X-RateLimit-Limit` and `X-RateLimit-Remaining`. All tokens, formats and datasets of a member share one site-specific minute budget. HTTP 429 includes `Retry-After` in seconds. Management requests are limited to 20 per member per minute and failed export authentication to 30 per IP per minute.

Errors are JSON. HTTP 400 indicates invalid parameters, 401 missing or expired credentials, 403 a transport or membership failure, 404 an unavailable endpoint, 405 an unsupported method, 409 the active-token limit, and 503 an unavailable backend or invalid catalogue.

## Credential handling and operations

The profile calls `GET /open-data/v1/tokens` for metadata and an owner- and site-scoped TYPO3 request token. Creating and deleting use same-origin POSTs with `X-TYPO3-RequestToken`. An established frontend session is required. Only the creation response carries the secret. The browser keeps it in memory until copy, dismissal or navigation. It never writes the secret to the document, URL or browser storage. The database holds only a SHA-256 digest of the random 256-bit secret.

Each export checks the site, expiry, member status, folder and configured confirmation requirement. Deletion revokes the token immediately. With EXT:scheduler installed, configure **Table garbage collection** for `tx_webconopendata_token` to discard expired rows using `expires_at`. Remove associated rows when deleting member accounts or preparing public snapshots.

The extension uses a dedicated token table and never registers a TYPO3 login service. This keeps the credentials separate from the [sg_apicore](https://www.sgalinski.de/open-source/sg-apicore-typo3/) frontend authentication service installed in the lab. The secret grants access only to these configured exports.

Terminate TLS on a trusted proxy or on the web server. Pass the original protocol and client address to TYPO3 through trusted proxy settings. Exclude both credential headers and response bodies from logs, tracing and caches. Multiple web nodes need shared TYPO3 rate-limiter storage and compatible shared locking. See the [OWASP REST Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/REST_Security_Cheat_Sheet.html) for deployment guidance.

## Icon and licensing

The original open-padlock and database icon is included under the extension's GPL-2.0-or-later licence. The extension does not determine the licence of exported data. Publish the appropriate terms for each dataset before advertising reuse rights. [Open Definition buttons](https://opendefinition.org/buttons/) identify material that meets the [Open Definition](https://opendefinition.org/od/). The lab uses its own icon because that status has not been established for the demo data.

## Verification in the lab

```sh
ddev exec vendor/bin/phpunit -c Build/UnitTests.xml packages/webcon_open_data/Tests/Unit
ddev exec env typo3DatabaseDriver=pdo_sqlite typo3DatabaseName=webcon_open_data_test \
  vendor/bin/phpunit -c Build/FunctionalTests.xml packages/webcon_open_data/Tests/Functional
ddev exec vendor/bin/phpstan analyse --no-progress --memory-limit=1G packages/webcon_open_data/Classes
```

The functional tests use an isolated TYPO3 test instance and need no running Solr index. To check a deployed index, try each enabled dataset and format with a fresh member token, compare the export columns with the catalogue and verify that revocation makes the same request return HTTP 401.
