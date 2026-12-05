# WP1c — Runbook: the database cleanup on production

For decision 8 of 2026-12-05: on production, first only a dry run; anything is removed only after a fresh
dump and the owner's explicit go. This runbook is for the command as it is after the fixes of WP1c
(`wp1c-cleanup-functional-tests.md`). **Nothing here has been run on production.** The commands are written
the way they would be typed on the production host (`docs/coolify-deployment.md`); they were not executed.

What stays switched off on production until the owner says otherwise:

- **Step g `diffsource`** (translation diff sources). The command refuses to change it outside a Development
  context anyway: it reports and empties nothing. It is left out with `--skip=diffsource` / by naming the steps.
- **Step d `schema`** (drops tables and columns no installed extension declares). It runs only when named
  (`--step=schema`); this runbook names it only in the dry run, for information. Indexes the analyser does not
  know are listed and never dropped.

## What the owner has to know or decide first

| # | Point | Default in this runbook |
|---|---|---|
| 1 | **The cleanup works on the whole database: all sites, all page trees** (review S3). It has no site scope. Deleted records of every site go. | Read the dry run per site (page uids in the report). Stop if another site's data shows up that must stay. |
| 2 | **`tx_abilities_trace` rows older than 30 days are deleted** (step e, review S3). If they are needed for an audit, step e must be skipped. | Step e runs. Skip it with `--skip=transient` (or leave `transient` out of `--step`) if the traces must stay. |
| 3 | **Vault secrets of purged records stay** (review finding 8): a record that carried a vault secret in its FlexForm is hard-deleted, its secret stays in `tx_nrvault_*` with nothing pointing to it. Protected tables are never touched; `vault:doctor` may report the orphans later. | Accepted; check `vendor/bin/typo3 vault:doctor` after the run. |
| 4 | **Rows that a kept row refers to stay** (finding 1): Powermail forms, pages and fields that mails and answers name, deleted news tags of live news, deleted news that a live news names as related, deleted blog tags and authors of live posts, and their parents. Relations are followed from their owning side only: a deleted category goes even if live records still carry it (they lose that assignment). They are listed in the dry run ("Kept because a row that stays refers to them"). | They stay. Removing them is a decision per table, by hand, after the run. |
| 5 | **Live records on deleted pages go with the page** (as in the core recycler). A *live page* below a deleted page stays with its content, and the deleted page above it stays too (review S1). Live records on pages that exist but do not reach a root stay and are listed (finding 10). | As built. The dry run lists both; decide about them separately. |
| 6 | **A rehearsal on a copy of the production dump** before the go (review finding 4, recommended): the go is then given on the numbers of a real `--execute`. It copies production data (Powermail mails: personal data) to the machine that runs it. | Recommended; needs the owner's approval (section 3). |
| 7 | **The first `--execute` logs in as `_cli_`** and TYPO3 writes that user's `uc` and `user_settings` on its first login. If `_cli_` does not exist yet, TYPO3 creates it (one `be_users` row). A full reference-index rebuild writes one `sys_registry` row (`core:sys_refindex_lastUpdate`). Nothing else outside the cleanup's own removals changes. | Expected. |

## 0. Before you start

On the production host (`ssh root@PRODUCTION_HOST`), in one shell:

```bash
WEB=$(docker ps --filter label=at.webconsulting.stack=typo3-lab --filter label=com.docker.compose.service=web --format '{{.Names}}')
DB=$(docker ps --filter label=at.webconsulting.stack=typo3-lab --filter label=com.docker.compose.service=database --format '{{.Names}}')
echo "web=$WEB database=$DB"            # exactly one name each, otherwise stop
STAMP=$(date +%Y%m%d-%H%M%S)
BK=/var/backups/typo3-lab/db-cleanup-$STAMP
install -d -m 0700 "$BK"
t3() { docker exec -u www-data "$WEB" vendor/bin/typo3 "$@"; }
sql() { docker exec "$DB" sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" exec mariadb -u"$MARIADB_USER" "$MARIADB_DATABASE" -N -e "$1"' _ "$1"; }
```

Checks, each must pass:

```bash
t3 help sitepackage:db:cleanup | grep -q -- '--backup-confirmed' && echo "cleanup with the WP1c fixes deployed"
df -h / /var/backups                     # room for the dump (about 2x the database) and OPTIMIZE (the largest table again)
free -m                                  # the database container has 1 GB; do not run this during a deploy
```

Baselines (keep the output, it is compared at the end):

```bash
{
  sql "SELECT 'answers without field', COUNT(*) FROM tx_powermail_domain_model_answer a LEFT JOIN tx_powermail_domain_model_field f ON f.uid = a.field WHERE a.field > 0 AND f.uid IS NULL"
  sql "SELECT 'mails without form', COUNT(*) FROM tx_powermail_domain_model_mail m LEFT JOIN tx_powermail_domain_model_form f ON f.uid = m.form WHERE m.form > 0 AND f.uid IS NULL"
  sql "SELECT 'sys_history', COUNT(*) FROM sys_history; SELECT 'sys_log', COUNT(*) FROM sys_log"
  sql "SELECT 'live pages', COUNT(*) FROM pages WHERE deleted = 0; SELECT 'live tt_content', COUNT(*) FROM tt_content WHERE deleted = 0"
  sql "SELECT 'mails', COUNT(*) FROM tx_powermail_domain_model_mail WHERE deleted = 0; SELECT 'answers', COUNT(*) FROM tx_powermail_domain_model_answer WHERE deleted = 0"
  sql "SELECT 'workspaces', uid, title, deleted FROM sys_workspace"
} | tee "$BK/baseline.txt"
```

## 1. Fresh dump

```bash
docker exec "$DB" sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" exec mariadb-dump --single-transaction --quick --skip-lock-tables --routines --triggers -u"$MARIADB_USER" "$MARIADB_DATABASE"' \
  | gzip -1 > "$BK/database.sql.gz"
gzip -t "$BK/database.sql.gz" && zcat "$BK/database.sql.gz" | tail -1     # must end with "-- Dump completed on …"
ls -lh "$BK/database.sql.gz"
```

Keep this dump until the site has been checked for at least two weeks. The schema step is not part of this run,
so no table or column is dropped; still, only this dump brings removed rows back.

## 2. Dry run, and what to read in it

```bash
t3 sitepackage:db:cleanup --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild \
  --report=var/db-cleanup/$STAMP-prod-dry-run.md
t3 sitepackage:db:cleanup --step=schema --step=diffsource --report=var/db-cleanup/$STAMP-prod-dry-run-info.md   # information only
docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-dry-run.md "$BK/"
docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-dry-run-info.md "$BK/"
```

A dry run changes nothing (proven in the functional tests: every table's `CHECKSUM TABLE` is the same before and
after). The second command lists what the schema step would drop and how much the diff sources hold; neither is
executed in this runbook.

Read the report from top to bottom. Every number in this table is either zero or explained in writing before the go:

| Section | Line | Must be |
|---|---|---|
| Header | "Started … in context Production" | Production |
| a | "Kept (protected)" and "Kept because a row that stays refers to them" | read; each table and the referring field make sense (Powermail forms and fields named by mails and answers are expected) |
| a | Per table: "Flagged deleted", "Going along", "Would remove" | "Going along" explained: pages removed with their content, inline children, file references, translations, versions, MM rows |
| a | "Of these, live (not flagged) rows that go because their page, parent or original goes" | **explained**: these are live rows on deleted pages, children of deleted parents, translations of deleted originals. Look at a few uids; stop if one of them is something editors use |
| a | "deleted page … stays: … live page" | listed for a decision (live content below a deleted page) |
| b | "Records whose page does not exist" | small, explained |
| b | "… (on a page that does not reach a root)" | **not removed**; listed for a decision |
| b | "MM rows without one of their records" | explained per MM table |
| c | "Kept" workspaces | the workspaces editors use; their versions are untouched |
| c | "Removed" | only workspaces that are deleted; their versions are discarded |
| e | each line | sessions and locks are expected; `tx_abilities_trace` only if point 2 above is accepted |
| f | "Reference index: N row(s) belong to a record that is missing or deleted" | any number; the rebuild removes them |
| Result | "Per table: rows --execute removes" | the total the go is given on; "at least" marks a lower bound (the reference index) |
| Result | "Dry run: N item(s) to handle" | same as the sum of the steps |

Also check in the information report: section d (what a later schema step would drop: must match the extensions
production no longer has; nr-landingpage's tables are expected there) and section g (MB in diff sources).

## 3. Recommended before the go: `--execute` on a restored copy (owner approval needed)

The dry run counts exactly what goes along for the fixtures and the rehearsal (see the WP1c report), but only a
real run on production's own data proves it on production's data. The cleanest place is a separate DDEV project
on a developer machine, never the shared lab and never the production database:

```bash
# on the developer machine, with the owner's approval to copy production data there
scp root@PRODUCTION_HOST:/var/backups/typo3-lab/db-cleanup-<STAMP>/database.sql.gz ~/prod-cleanup-rehearsal.sql.gz
git clone <lab repository> ~/typo3-lab-rehearsal && cd ~/typo3-lab-rehearsal
git checkout <the commit production runs>
ddev config --project-name=typo3-lab-rehearsal && ddev start && ddev composer install   # needs the in2code token
ddev import-db --file=~/prod-cleanup-rehearsal.sql.gz
ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup \
  --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild --report=var/db-cleanup/rehearsal-dry-run.md
ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup --execute --backup-confirmed \
  --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild --report=var/db-cleanup/rehearsal-execute.md
ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup --report=var/db-cleanup/rehearsal-after.md   # must say "Nothing left to do."
```

Compare the dry run's "Per table" with the execute report's "Result" table, run the baseline queries of section 0
against the rehearsal database (`ddev mysql`), and open a few pages and a Powermail mail list in its backend.
Then delete the project: `ddev delete -O -y typo3-lab-rehearsal && rm -rf ~/typo3-lab-rehearsal ~/prod-cleanup-rehearsal.sql.gz`.

Do **not** run the rehearsal inside the production web container against a second database: the cleanup deletes
through DataHandler, and Solr's garbage collector there would remove documents from the live Solr core for
records that only the copy lost.

## 4. The go

The owner gives the go in writing, naming the dry-run report (`$BK/$STAMP-prod-dry-run.md`) and the steps.
Without it, stop here. The dump of section 1 must be from the same day; if the site changed a lot since, repeat
sections 1 and 2.

## 5. Execute, step by step, with a check after each

One step per call. After each: read the step's section in its report, compare with the dry run, run the checks.
If a step exits non-zero, stop (section 6).

```bash
run() {   # run <step>: execute one step with its own report
  t3 sitepackage:db:cleanup --execute --backup-confirmed --step="$1" --report=var/db-cleanup/$STAMP-prod-execute-$1.md
  echo "exit $? for step $1"
  docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-execute-$1.md "$BK/"
}
check() {
  sql "SELECT 'answers without field', COUNT(*) FROM tx_powermail_domain_model_answer a LEFT JOIN tx_powermail_domain_model_field f ON f.uid = a.field WHERE a.field > 0 AND f.uid IS NULL"
  sql "SELECT 'mails without form', COUNT(*) FROM tx_powermail_domain_model_mail m LEFT JOIN tx_powermail_domain_model_form f ON f.uid = m.form WHERE m.form > 0 AND f.uid IS NULL"
  sql "SELECT 'sys_history', COUNT(*) FROM sys_history; SELECT 'sys_log', COUNT(*) FROM sys_log"
  sql "SELECT 'mails', COUNT(*) FROM tx_powermail_domain_model_mail WHERE deleted = 0; SELECT 'answers', COUNT(*) FROM tx_powermail_domain_model_answer WHERE deleted = 0"
}

run deleted;    check     # a: the big one; DataHandler, a few hundred rows per second
run orphans;    check     # b
run workspaces; check     # c
run transient;  check     # e (leave out if point 2 says so)
run rebuild;    check     # f: full reference index and OPTIMIZE TABLE; tables are locked for seconds each
t3 cache:flush
```

After every step, `check` must print the same values as the baseline for: answers without field, mails without
form (both must not grow), `sys_history`, `sys_log`, live mails, live answers. The deleted counts may only fall.

Expected durations, from the rehearsal (1.28 million rows, 660 MB, about twice production's 320 MB): dry run 10 s;
step a 110 s for some 15,000 removed records (DataHandler, row by row); b 2 s; c 4 s; e 1 s; f 11 s with
`--quick-refindex`. Step f as written above rebuilds the whole reference index; WP1 measured 18 minutes for that on
the lab. To keep it short, run `run rebuild` with `--quick-refindex` added to the command in `run()` (it deletes the
index rows of removed records by SQL; DataHandler keeps the rest current) and schedule a full
`t3 referenceindex:update` for a quiet hour. Peak memory per step stayed below 270 MB; the first command after a
cache flush compiles the TCA and can reach about 900 MB, within the 2 GB `memory_limit`. The site stays online;
`OPTIMIZE TABLE` locks one table at a time.

At the end:

```bash
t3 sitepackage:db:cleanup --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild \
  --report=var/db-cleanup/$STAMP-prod-after.md      # must report "Nothing left to do."
docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-after.md "$BK/"
t3 vault:doctor
curl -s -o /dev/null -w '%{http_code}\n' -u "lab:<basic auth password>" https://typo3-lab.webconsulting.at/   # 200
```

Then by hand: `/typo3/` login, the page tree of every site, a Powermail mail list (Web > Powermail) with the
answers' field labels, a news list, the Solr search page.

## 6. When a step fails

- **Exit 2 (refused)**: nothing was changed. The message says what is missing (`--step`, `--backup-confirmed`,
  an unknown step name).
- **Exit 1**: the report (written after every step, also when a step throws) says which rows were left
  ("DataHandler left N of …", "Workspace N keeps its row", "suggests removing protected tables"). Nothing that
  was not removed is half-removed: each record goes in one DataHandler call. Read the report, then decide:
  run the same step again (it plans anew from the database), or stop and restore (below).
- **An exception or a killed process**: the report ends with "Step … stopped with an exception". Run the same
  step again: every step plans from the current database, so a new run completes an interrupted one (tested with
  an interruption in the middle of step a and between steps).
- **Anything looks wrong on the site**: stop and restore.

## 7. Restore

Restoring replaces the whole database with the dump of section 1; everything editors did since is lost, so
decide this quickly.

```bash
docker exec "$DB" sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot -e "DROP DATABASE IF EXISTS \`$MARIADB_DATABASE\`; CREATE DATABASE \`$MARIADB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON \`$MARIADB_DATABASE\`.* TO \"$MARIADB_USER\"@\"%\";"'
gzip -dc "$BK/database.sql.gz" | docker exec -i "$DB" sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" exec mariadb -u"$MARIADB_USER" "$MARIADB_DATABASE"'
t3 extension:setup
t3 cache:flush
```

These are the same commands `Build/Scripts/sync-coolify.sh push` uses to replace the database. Afterwards run
the baseline queries of section 0; they must print the baseline again.

## What this runbook does not cover

- The schema step (d) and the diff sources (g) on production: separate decisions.
- Removing rows that are kept because something refers to them (point 4) or deleted pages kept for a live page
  below them (point 5).
- Solr: DataHandler deletes in step a let Solr's own hooks remove the index entries of removed records; records
  removed by SQL in step b keep theirs until the next reindex (`sitepackage:solr:reindex --index`). Plan a reindex
  after the run.
