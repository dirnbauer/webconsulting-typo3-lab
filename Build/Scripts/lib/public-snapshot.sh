#!/usr/bin/env bash
# Shared definition of what a publishable snapshot is.
#
# Sourced by Build/Scripts/make-public-snapshot.sh (local DDEV) and by the
# publish-snapshot action of Build/Scripts/sync-coolify.sh (Coolify). The two
# run against different databases through different transports, and the one
# thing that must never differ between them is which tables get emptied - so
# that list lives here and nowhere else.

# Any table whose NAME matches this is published with structure but no rows.
# Matching on the name rather than a fixed list means a credential table added
# by a future extension is stripped by default instead of silently shipping.
#
# The second half covers what people wrote rather than what authenticates
# them: form submissions, blog comments, chat and agent conversations, run and
# audit logs, notes, and the demo shop's orders and leads. Caches and the
# orphaned indexed_search tables go too: they hold rendered copies of pages,
# including pages deleted since, and they rebuild themselves.
#
# The third half is what visitors and the system left behind: Solr's search
# statistics (visitor IP addresses and what they searched for), the search
# event queue, browser CSP reports, workspace preview links (each a token),
# webhook and reaction secrets, queued messages, rate-limit counters keyed by
# IP address, LLM and agent run logs with their usage and telemetry, MCP server
# credentials, editor sessions, the template sites' stored form submissions
# (webcon_templates_submission: names, e-mail addresses and messages visitors
# sent), and the zzz_deleted_ tables TYPO3 leaves behind for removed
# extensions (old order and run logs among them).
# sys_refindex goes as well: the reference index repeats the e-mail addresses
# and links it parsed out of every table, the emptied ones included (commenter
# addresses, accounts, the scraped shop contacts). install.txt rebuilds it.
# Keep the Nook catalogue and its reusable options. No visitor cart, order
# snapshot, personal download entitlement or Commerce integration data ships.
SNAPSHOT_SENSITIVE_PATTERN='vault|secret|token|credential|oauth|identity|payment_log|_provider$|^fe_users$|^be_users$|^be_sessions$|^fe_sessions$|^sys_log$|^sys_history$|^sys_note$|^tx_jobapplications_domain_model_application$|^tx_powermail_domain_model_(mail|answer)$|^tx_blog_domain_model_comment$|^tx_[a-z0-9_]+_(conversation|message|run|audit|audit_log)$|^tx_webconmcpchatbridge_|^tx_wscommerce_(address|api_request|apikey|cart|coupon_usage|creditmemo|downloadable_purchase|order|payment|product_alert|quote|reminder_optout|return|sequence|shipment|value_history|webhook|wishlist|withdrawal)(_|$)|^tx_agentnexus_(ucp_order|ucp_order_log|a2ui_inquiry|a2a_request|agui_lead|object|traffic)$|^cache_|^sys_file_processedfile$|^tx_docx_editor_revision$|^webcon_templates_submission$|^index_(config|debug|fulltext|grlist|phash|rel|section|stat_word|words)$|^sys_(http_report|preview|reaction|webhook|messenger_messages|lockedrecords)$|^tx_solr_(statistics|last_searches|eventqueue_item)$|_(usage|telemetry|trace|rate_limit)$|_session(_message)?$|^tx_nrllm_(agentrun|agentrun_event|governance_event|call_outcome|eval_result)$|mcp_server$|^zzz_deleted_|^sys_refindex$'

# Fileadmin paths the published files archive never contains: uploads made
# through the AI chat, personal documents (invoices, tax reports, a CV) that
# were uploaded while testing, the press and stock photos left over from the
# replaced ORF posts, and _processed_, which TYPO3 rebuilds on demand (its
# thumbnails would carry all of the above). A plain name is a top-level folder; the
# rest are make-zip.php patterns over the relative path. Space-separated, and
# expanded with globbing switched off by both callers.
# Invoices stay out in every format except .svg and .webp (*.[!sw]*): those are
# the product pages' demo graphics, and a page whose file is missing answers 500.
# The sys_file filters below make the same exception.
SNAPSHOT_PRIVATE_PATHS='ai-chat _processed_ fileadmin/_processed_ *[Tt][Oo][Rr][Ll][Aa][Nn][Dd][Ee][Rr]* *[Bb][Oo][Cc][Kk][Ii]* *Lebenslauf* *gas_20*.pdf *rechnung* *Steuerbericht* *invoice*.[!sw]* *getty* mcp/workspaces/ws-1/orf-news mcp/workspaces/ws-1/images/orf-* mcp/workspaces/ws-1/*_ticker_* mcp/workspaces/ws-1/*_opener_* mcp/workspaces/ws-1/*_body_*'


# The seeded copies of the real-brand logos desiderio 4.3.0 retired: nothing
# references them any more, and they are not ours to hand out.
for name in accel.svg alphabet.svg amazon.svg anthropic.svg apple.svg berkshire-hathaway.svg capterra.svg cencora.svg cohere.svg costco.svg cursor.svg cvs-health.svg databricks.svg elevenlabs.svg exxon-mobil.svg forbes.svg g2.svg google-deepmind.svg google.svg harvey.svg hubspot.svg hugging-face.svg jpmorgan-chase.svg langchain.svg mckesson.svg meta-ai.svg microsoft-ai.svg midjourney.svg mistral-ai.svg northwind-logistics.svg northwind.svg nvidia.svg openai.svg partner-anthropic.svg partner-nvidia.svg partner-openai.svg partner-spacex.svg perplexity.svg point-nine.svg runway.svg salesforce.svg scale-ai.svg sequoia.svg slack.svg stability-ai.svg techcrunch.svg the-verge.svg trustradius.svg unitedhealth-group.svg walmart.svg xai.svg y-combinator.svg zendesk.svg; do
    SNAPSHOT_PRIVATE_PATHS="$SNAPSHOT_PRIVATE_PATHS desiderio-styleguide/$name desiderio-element-library/$name"
done

# Hidden pages are not public on the live site, so their content stays out of
# the public dump as well: campaigns, drafts such as the Skillflow
# review page, unpublished guide pages. Every soft-delete table is dumped with
# SNAPSHOT_SOFT_CONDITION, which drops the records stored on those pages
# (content, collection items, file references); the pages filter below drops
# the pages themselves, their translations and their subpages.
SNAPSHOT_HIDDEN_PAGES='SELECT uid FROM pages WHERE hidden=1 AND doktype=1 AND deleted=0'
SNAPSHOT_SOFT_CONDITION="deleted=0 AND pid NOT IN (${SNAPSHOT_HIDDEN_PAGES})"
# Tables that also have a hidden column ship their visible rows only: a hidden
# record (a switched-off card, a content element kept for later) is not public
# on the live site either.
SNAPSHOT_VISIBLE_CONDITION="${SNAPSHOT_SOFT_CONDITION} AND hidden=0"

# Tables whose rows are filtered, as table|condition pairs separated by ';'.
# - pages: live pages that are not hidden, without the translations and
#   subpages of hidden ones (see SNAPSHOT_HIDDEN_PAGES).
# - tt_address: page 15 held the candidates another project collected
#   (scraped shop imprints with names and e-mail addresses). The filter alone
#   is not enough: the other pages held real records too, so no snapshot is
#   built before snapshot_require_anonymised_addresses (below) passes.
# - sys_file, sys_file_metadata: the index rows of the private documents and
#   of the unreferenced press photos left from the replaced ORF posts, whose
#   files the archive leaves out too (their names alone say too much).
# - tx_nrllm_skill_source: a skill source with a GitHub access token stays
#   behind as a whole (the column would ship the token).
# No quotes in a condition (it passes through ssh, sh -c and ddev exec), so
# every string is a hex literal: 0x25676574747925 = '%getty%'.
SNAPSHOT_ROW_FILTERS='pages|deleted=0 AND NOT (hidden=1 AND doktype=1) AND pid NOT IN (SELECT uid FROM pages WHERE hidden=1 AND doktype=1 AND deleted=0) AND l10n_parent NOT IN (SELECT uid FROM pages WHERE hidden=1 AND doktype=1 AND deleted=0);tt_address|deleted=0 AND pid<>15;sys_file|NOT (LOWER(identifier) LIKE 0x256c6562656e736c61756625 OR LOWER(identifier) LIKE 0x2f61692d636861742f25 OR LOWER(identifier) LIKE 0x257374657565726265726963687425 OR LOWER(identifier) LIKE 0x25726563686e756e6725 OR (LOWER(identifier) LIKE 0x25696e766f69636525 AND LOWER(identifier) NOT LIKE 0x252e737667 AND LOWER(identifier) NOT LIKE 0x252e77656270) OR LOWER(identifier) LIKE 0x256761735c5f323025 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f6f72662d6e6577732f25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f696d616765732f6f72662d25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f255c5f7469636b65725c5f25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f255c5f6f70656e65725c5f25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f255c5f626f64795c5f25 OR LOWER(identifier) LIKE 0x25676574747925 OR LOWER(identifier) LIKE 0x25746f726c616e64657225 OR LOWER(identifier) LIKE 0x25626f636b6925);sys_file_metadata|file NOT IN (SELECT uid FROM sys_file WHERE LOWER(identifier) LIKE 0x256c6562656e736c61756625 OR LOWER(identifier) LIKE 0x2f61692d636861742f25 OR LOWER(identifier) LIKE 0x257374657565726265726963687425 OR LOWER(identifier) LIKE 0x25726563686e756e6725 OR (LOWER(identifier) LIKE 0x25696e766f69636525 AND LOWER(identifier) NOT LIKE 0x252e737667 AND LOWER(identifier) NOT LIKE 0x252e77656270) OR LOWER(identifier) LIKE 0x256761735c5f323025 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f6f72662d6e6577732f25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f696d616765732f6f72662d25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f255c5f7469636b65725c5f25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f255c5f6f70656e65725c5f25 OR LOWER(identifier) LIKE 0x2f6d63702f776f726b7370616365732f77732d312f255c5f626f64795c5f25 OR LOWER(identifier) LIKE 0x25676574747925 OR LOWER(identifier) LIKE 0x25746f726c616e64657225 OR LOWER(identifier) LIKE 0x25626f636b6925);sys_registry|NOT (entry_namespace = 0x6167656e745f6e65787573 OR entry_namespace = 0x74785f6e727661756c745f61756469745f616e63686f72 OR (entry_namespace = 0x636f7265 AND entry_key LIKE 0x666f726d50726f74656374696f6e53657373696f6e546f6b656e3a25));tx_nrllm_skill_source|deleted=0 AND (github_token IS NULL OR CHAR_LENGTH(github_token) = 0)'

# The one account the published database keeps. The password is in the
# documentation already; it is a demo login, not a secret.
SNAPSHOT_DEMO_USER="admin"
SNAPSHOT_DEMO_PASSWORD="Demo123*"

# Published filenames, picked to survive two separate Apache rules.
#
# TYPO3's shipped public/.htaccess denies .sh and .sql* from the document root,
# so the dump cannot ship as .sql.gz and the installer cannot be .sh. Renaming
# around that keeps the rule intact for every deployment of this repository.
#
# Zip rather than tar.gz because Apache serves any .gz with
# "Content-Encoding: gzip", which HTTP clients transparently decode: a browser
# saved a file named db-public.tar.gz that was really a plain tar, and
# `ddev import-db` rejects that. .zip carries no Content-Encoding, arrives
# byte-for-byte, and both import-db and import-files read it.
SNAPSHOT_DB_ARCHIVE="db-public.zip"
SNAPSHOT_DB_MEMBER="db-public.sql"
SNAPSHOT_FILES_ARCHIVE="fileadmin-public.zip"
SNAPSHOT_INSTALLER="install.txt"
SNAPSHOT_README="snapshot-readme.txt"
SNAPSHOT_DIR_NAME="_downloads"

# Refuses (return 1, one sentence on stderr) unless the address records are
# fictional: `sitepackage:addresses:anonymise --dry-run` must run and report
# "0 selected". Until 2026-12-06 the row filter above exported the address
# records of every page except one, real people's included.
# "$@": how to run a command where TYPO3 runs, e.g. `ddev exec` or
# `ssh <host> docker exec -u www-data <web container>`. The command prints
# counts only; nothing of its output is shown here except the count.
snapshot_require_anonymised_addresses() {
    local output line selected
    output="$("$@" vendor/bin/typo3 sitepackage:addresses:anonymise --dry-run 2>&1)" || true
    line="$(printf '%s\n' "${output}" | grep -m1 '^\[dry run\] tt_address: ' || true)"
    selected="$(printf '%s' "${line}" | sed -n 's/.*, \([0-9][0-9]*\) selected,.*/\1/p')"
    if [ -z "${selected}" ]; then
        echo "Refusing to build the snapshot: 'vendor/bin/typo3 sitepackage:addresses:anonymise --dry-run' is missing or did not report its count there, so nobody can tell whether the address records are still real." >&2
        return 1
    fi
    if [ "${selected}" -ne 0 ]; then
        echo "Refusing to build the snapshot: ${selected} address records are real (sitepackage:addresses:anonymise --dry-run); run 'vendor/bin/typo3 sitepackage:addresses:anonymise' there first." >&2
        return 1
    fi
    echo "Address records: all fictional (sitepackage:addresses:anonymise --dry-run reports 0 selected)."
}

snapshot_readme() {
    # $1 origin label, $2 revision, $3 timestamp
    cat <<EOF
Public snapshot of the Webconsulting TYPO3 Lab
Exported $3 from $1, git revision $2

  ${SNAPSHOT_DB_ARCHIVE}             database, sanitised (ddev import-db reads it directly)
  ${SNAPSHOT_FILES_ARCHIVE}      matching Fileadmin contents
  ${SNAPSHOT_INSTALLER}              scripted setup: bash ${SNAPSHOT_INSTALLER}
  SHA256SUMS.txt           checksums of both archives (the installer checks them)

Sign in with ${SNAPSHOT_DEMO_USER} / ${SNAPSHOT_DEMO_PASSWORD} and change it.

Sanitised means: Vault secrets, API and MCP access tokens, OAuth rows, WorkOS
identities, the LLM provider credential, all backend and frontend accounts, the
log/history tables, form submissions, comments, chat and agent conversations
and run logs keep their structure but ship with no rows. So do the visitor
data: search statistics with IP addresses, browser reports, preview links,
rate-limit counters, sessions, LLM and agent usage and telemetry, and the
reference index, which repeated addresses from all of the above (rebuild it
with: typo3 referenceindex:update). Fileadmin ships without AI chat uploads
and personal documents. Import both archives together - the database
references Fileadmin files by uid.
EOF
}
