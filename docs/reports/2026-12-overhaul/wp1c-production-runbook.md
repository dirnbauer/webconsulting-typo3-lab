# WP1c — Runbook: the database cleanup on production

For decision 8 of 2026-12-05: on production, first only a dry run; anything is removed only after a fresh
dump and the owner's explicit go. This runbook is for the command as it is after the fixes of WP1c
(`wp1c-cleanup-functional-tests.md`). **Nothing here has been run on production.** The commands are written
the way they would be typed on the production host (`docs/coolify-deployment.md`); they were not executed.

**Rehearsed on a copy of production's database (dump of 2026-12-05 20:21, 529 tables, 1.63 million rows,
5.0 GB; MariaDB 11.8.9 on production) on 2026-12-05/06: `wp23-production-rehearsal.md`.** The corrections it
made to this runbook are marked "(rehearsal)". The short version: the commands work and remove what the dry run
says, but step a takes **hours, not minutes**, exits 1 on an expected case, and step f run on its own does not
give the space back.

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
| 4a | (rehearsal) **Deleted blog posts with a category stay.** The blog's `sys_category.posts` lists pages through `sys_category_record_mm` without declaring itself a mirror (`MM_opposite_field`), so the cleanup treats it as an owning relation: every deleted blog post page that still has a live category is kept, forever. On production: 20 deleted post pages (the content on them goes). | They stay; a fix in `RelationMap::references()` (treat a `group`/`select` MM field with `MM_match_fields.fieldname` naming the other side's field as a mirror) is needed before they can go. |
| 4b | (rehearsal) **Visitor-written rows that go:** deleted blog comments (12 on production), deleted backend users and groups (2 and 1), deleted redirects (5). | Expected; say so in the go. |
| 4c | (WP23 round 3) **Nothing else runs on the command line during the cleanup** — no deploy, seeder, data script or scheduler run — until the code of 2026-12-06 (round 3) is deployed. Every command-line process logs in as the shared `_cli_` user and starts in the workspace stored on it (`be_users.workspace_id`); code that switches with `setWorkspace()` stores its workspace there. In the lab on 2026-12-06 a process left `_cli_` in workspace 4 from 05:41 to 06:00: a film seeder wrote 64 drafts there instead of live, and the cleanup that started at 05:41 removed nothing (all 12,517 rows "left in place"). Since round 3 the cleanup works in live in its own process whatever is stored, never writes the user, and warns when `_cli_` is stored in a workspace; the lab's commands switch with `setTemporaryWorkspace()`. | Check before and after (section 0 baseline, `check`): `_cli_` stored in workspace 0, no "User changed workspace" log row during the run. |
| 7 | **The first `--execute` logs in as `_cli_`** and TYPO3 writes that user's `uc` and `user_settings` on its first login. If `_cli_` does not exist yet, TYPO3 creates it (one `be_users` row). A full reference-index rebuild writes one `sys_registry` row (`core:sys_refindex_lastUpdate`). Nothing else outside the cleanup's own removals changes. | Expected. |

## 0. Before you start

On the production host (`ssh "$TYPO3_LAB_REMOTE_HOST"`), in one shell:

```bash
WEB=$(docker ps --filter label=at.webconsulting.stack=typo3-lab --filter label=com.docker.compose.service=web --format '{{.Names}}')
DB=$(docker ps --filter label=at.webconsulting.stack=typo3-lab --filter label=com.docker.compose.service=database --format '{{.Names}}')
echo "web=$WEB database=$DB"            # exactly one name each, otherwise stop
STAMP=$(date +%Y%m%d-%H%M%S)
START=$(date +%s)                        # (round 3) for the workspace check in check()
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

(rehearsal) **Order: deploy first, dump, then dry run.** The copy of production runs `main`'s code; today's code
needs `extension:setup` first (15 Powermail column changes, 2 new mail columns `optin_needed`, `optin_completed`).
The deploy's entrypoint runs that, and it also deletes data on its own: `ai-chat:cleanup --delete-after-days=90`
removed 104 archived AI-chat conversations and `agentnexus:cleanup` 13 traffic rows on the copy. So: take a dump
**before the deploy** as well if those must be recoverable, deploy, then sections 1 and 2. Also record
`t3 vault:doctor` in the baseline: on production's data it already reports a CRITICAL
`inventory.missing_secrets` (one audited secret without row) **before** any cleanup.

Baselines (keep the output, it is compared at the end):

```bash
{
  sql "SELECT 'answers without field', COUNT(*) FROM tx_powermail_domain_model_answer a LEFT JOIN tx_powermail_domain_model_field f ON f.uid = a.field WHERE a.field > 0 AND f.uid IS NULL"
  sql "SELECT 'mails without form', COUNT(*) FROM tx_powermail_domain_model_mail m LEFT JOIN tx_powermail_domain_model_form f ON f.uid = m.form WHERE m.form > 0 AND f.uid IS NULL"
  sql "SELECT 'sys_history', COUNT(*) FROM sys_history; SELECT 'sys_log', COUNT(*) FROM sys_log"
  sql "SELECT 'live pages', COUNT(*) FROM pages WHERE deleted = 0; SELECT 'live tt_content', COUNT(*) FROM tt_content WHERE deleted = 0"
  sql "SELECT 'mails', COUNT(*) FROM tx_powermail_domain_model_mail WHERE deleted = 0; SELECT 'answers', COUNT(*) FROM tx_powermail_domain_model_answer WHERE deleted = 0"
  sql "SELECT 'workspaces', uid, title, deleted FROM sys_workspace"
  # (round 3) the shared command-line user must sit in live: 0; and no backend user stored in a workspace unexpectedly
  sql "SELECT 'stored workspace of _cli_', workspace_id FROM be_users WHERE username = '_cli_'"
  sql "SELECT 'backend users stored in a workspace', COUNT(*) FROM be_users WHERE workspace_id <> 0 AND deleted = 0"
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
t3 sitepackage:db:cleanup --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild --step=reclaim \
  --report=var/db-cleanup/$STAMP-prod-dry-run.md
t3 sitepackage:db:cleanup --step=schema --step=diffsource --report=var/db-cleanup/$STAMP-prod-dry-run-info.md   # information only
docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-dry-run.md "$BK/"
docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-dry-run-info.md "$BK/"
```

A dry run changes nothing (proven in the functional tests: every table's `CHECKSUM TABLE` is the same before and
after). (rehearsal) On production's data the first dry run takes about **100 s** (step a plans 60 s, step f 37 s)
and peaks at about **1 GB** of PHP memory; the information run 18 s. Expected totals on the copy with the
corrected command (round 2): 502,248 items: a 117,240 (rows, incl. orphaned children and what goes along with
them), b 1,363 (incl. 30 page translations step a leaves to it), c 0, e 4,413, f at least 379,173 index rows,
h 59 tables to rebuild. Every table's number equalled what the execute removed (the index aside, see f).
Ignore the line "Processed file records whose file is missing on disk" when the dry run does **not** run on
production itself: off production the files are missing, so every record counts (4,204 on the copy). The second command lists what the schema step would drop and how much the diff sources hold; neither is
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
scp "$TYPO3_LAB_REMOTE_HOST":/var/backups/typo3-lab/db-cleanup-<STAMP>/database.sql.gz ~/prod-cleanup-rehearsal.sql.gz
git clone <lab repository> ~/typo3-lab-rehearsal && cd ~/typo3-lab-rehearsal
git checkout <the commit production runs>
ddev config --project-name=typo3-lab-rehearsal && ddev start && ddev composer install   # needs the in2code token
ddev import-db --file=~/prod-cleanup-rehearsal.sql.gz
ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup \
  --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild --step=reclaim --report=var/db-cleanup/rehearsal-dry-run.md
ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup --execute --backup-confirmed \
  --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild --step=reclaim --report=var/db-cleanup/rehearsal-execute.md
ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup --report=var/db-cleanup/rehearsal-after.md   # must say "Nothing left to do."
```

Compare the dry run's "Per table" with the execute report's "Result" table, run the baseline queries of section 0
against the rehearsal database (`ddev mysql`), and open a few pages and a Powermail mail list in its backend.
Then delete the project: `ddev delete -O -y typo3-lab-rehearsal && rm -rf ~/typo3-lab-rehearsal ~/prod-cleanup-rehearsal.sql.gz`.

Do **not** run the rehearsal inside the production web container against a second database: the cleanup deletes
through DataHandler, and Solr's garbage collector there would remove documents from the live Solr core for
records that only the copy lost.

(rehearsal) Do **not** put the copy on the shared lab's database server either, not even in a database of its
own: every `ddev snapshot` another thread takes copies the whole server, so production's data ends up in the lab's
snapshot files (it did on 2026-12-05: 12 snapshots, see `wp23-production-rehearsal.md`). A separate DDEV project
(as above) has its own database server; stop it and `ddev delete -O` it afterwards. The copy needs about 5.3 GB
on disk while it exists; the import took 3 minutes.

## 4. The go

The owner gives the go in writing, naming the dry-run report (`$BK/$STAMP-prod-dry-run.md`) and the steps.
Without it, stop here. The dump of section 1 must be from the same day; if the site changed a lot since, repeat
sections 1 and 2.

## 5. Execute, step by step, with a check after each

One step per call. After each: read the step's section in its report, compare with the dry run, run the checks.
If a step exits non-zero, stop (section 6). Since the corrections of 2026-12-06 (WP23 round 2) an exit 1 means a
real problem: the page translations without original that made step a exit 1 on production's data are left to
step b and named in step a's report ("Left to step b").

Every step runs **detached** from the SSH session (`docker exec -d`): a dropped connection does not stop it.
`run` waits for the step's exit file; if the SSH session drops while it waits, reconnect, define the functions
again with the same `STAMP` and `START` and call `wait_for <step>`.

```bash
run() {   # run <step> [option]: one step, detached, its own report, log and exit file
  docker exec -d -u www-data "$WEB" sh -c "vendor/bin/typo3 sitepackage:db:cleanup --execute --backup-confirmed --step=$1 ${2:-} --report=var/db-cleanup/$STAMP-prod-execute-$1.md > var/log/db-cleanup-$STAMP-$1.log 2>&1; echo \$? > var/log/db-cleanup-$STAMP-$1.exit"
  wait_for "$1"
}
wait_for() {
  until docker exec "$WEB" test -f "var/log/db-cleanup-$STAMP-$1.exit"; do sleep 30; done
  echo "exit $(docker exec "$WEB" cat "var/log/db-cleanup-$STAMP-$1.exit") for step $1"
  docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-execute-$1.md "$BK/"
}
check() {
  sql "SELECT 'answers without field', COUNT(*) FROM tx_powermail_domain_model_answer a LEFT JOIN tx_powermail_domain_model_field f ON f.uid = a.field WHERE a.field > 0 AND f.uid IS NULL"
  sql "SELECT 'mails without form', COUNT(*) FROM tx_powermail_domain_model_mail m LEFT JOIN tx_powermail_domain_model_form f ON f.uid = m.form WHERE m.form > 0 AND f.uid IS NULL"
  sql "SELECT 'sys_history', COUNT(*) FROM sys_history; SELECT 'sys_log', COUNT(*) FROM sys_log"
  sql "SELECT 'mails', COUNT(*) FROM tx_powermail_domain_model_mail WHERE deleted = 0; SELECT 'answers', COUNT(*) FROM tx_powermail_domain_model_answer WHERE deleted = 0"
  # (round 3) must print 0, and no row after it: nobody moved the shared command-line user into a workspace
  sql "SELECT 'stored workspace of _cli_', workspace_id FROM be_users WHERE username = '_cli_'"
  sql "SELECT 'workspace switches since the start', FROM_UNIXTIME(tstamp), userid, log_data FROM sys_log WHERE details LIKE 'User changed workspace%' AND tstamp >= $START"
}

run deleted;    check     # a: DataHandler, row by row; the long one (see the durations below)
run orphans;    check     # b: also the translations step a left to it
run workspaces; check     # c
run transient;  check     # e (leave out if point 2 says so)
run rebuild;    check     # f: the whole reference index (or: run rebuild --quick-refindex)
run reclaim;    check     # h: rebuilds the shrunk tables, one at a time; the report lists each with its lock
t3 cache:flush
```

After every step, `check` must print the same values as the baseline for: answers without field, mails without
form (both must not grow), `sys_history`, `sys_log`, live mails, live answers. The deleted counts may only fall.

**Step h (reclaim)** gives the space back that the removals left inside the tables' files. It rebuilds every
table that its own call shrank, and every table with at least 10 MB and a quarter of its size free, which is
what steps a–e freed when they ran in calls of their own. Per table the dry run and the report say why, how
large it is, the lock and the expected time: `ALTER TABLE … FORCE, ALGORITHM=INPLACE, LOCK=NONE`, so reads and
writes go on, with a short exclusive metadata lock at the start and the end that waits for running
transactions on that table. A table with a FULLTEXT or SPATIAL index gets `LOCK=SHARED` (writes wait for the
whole rebuild); production has none among the tables the cleanup shrinks. `--skip=reclaim` leaves it out.

**Durations on production's data** (rehearsal of 2026-12-05/06 on a copy, MariaDB 11.8.9 with production's
384 MB buffer pool and 1 GB memory limit; see `wp23-production-rehearsal.md`):

| Step | Before the corrections (round 1) | With them (round 2) |
|---|---:|---:|
| dry run, all steps | 102 s | 87 s |
| a deleted | 13,166 s (3 h 40 min), exit 1 | **3,074 s (51 min)**, exit 0 (while a Solr reindex loaded the same machine for 23 of them) |
| b orphans | 11 s | 10 s |
| c workspaces | 7 s | 8 s |
| e transient | 4 s | 3 s |
| f rebuild (full index) | 1,339 s | 1,011 s |
| h reclaim | — (by hand: 58 tables in 4 s) | 5 s: `tt_content` (1,920 MB free) rebuilt in 1.6 s, 5,235 → 3,219 MB on disk |

Peak PHP memory: 950 MB in a, 1,030 MB in f (2 GB `memory_limit`). The longest single statement seen in round 2
was the rebuild of `tt_content` in step h (1.2 s in the process list, 1.6 s in all; reads and writes go on);
DataHandler's statements stayed below 0.21 s. The site stays online.
**Do not run a dump or backup during step a**: the copy's run waited on another process's backup lock several
times.

The reference index: DataHandler's index changes are applied every 500 records and at the end of the step
(`DatabaseCleanupCommand::REFERENCE_INDEX_BATCH`), so a killed step leaves at most the index rows of the last
500 records it removed; running the step again completes the removal, step f the index.

At the end:

```bash
t3 sitepackage:db:cleanup --step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild --step=reclaim \
  --report=var/db-cleanup/$STAMP-prod-after.md      # must report "Nothing left to do."
docker cp "$WEB":/var/www/html/var/db-cleanup/$STAMP-prod-after.md "$BK/"
t3 vault:doctor          # (rehearsal) compare with the baseline run: exit 2 with inventory.missing_secrets is production's state before the cleanup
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
