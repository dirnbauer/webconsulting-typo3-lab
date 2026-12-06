# WP23 — The database cleanup rehearsed on a copy of production, and what production holds that the lab does not

Done 2026-12-05 21:27 to 2026-12-06 01:55 (CET) by the test sub-agent, in the lab (`overhaul/2026-12`, TYPO3
14.3.12, PHP 8.5.13, DDEV MariaDB 10.11.19). Source: `~/lab-backups/2026-12-05/production/db-production-20261205-2021.sql.gz`
(755 MB; `mariadb-dump` 11.8.9 of database `typo3`, production runs MariaDB 11.8.9). Nothing connected to production,
nothing was committed or sent anywhere. Every number below is a count, a date, a table or column name or a
record id; no content of any row was read into this report.

**The dump file should be deleted after the owner's decision.** It is the only copy left on this machine that was
made for this task, but see "Production data in the lab's snapshots" below: it is not the only copy of this data
on the machine any more.

## Result in short

| | |
|---|---|
| Can the cleanup run on production as the runbook says? | **Yes, with the corrections made to the runbook** (marked "(rehearsal)" there). It removed exactly what the dry run announced (122,853 rows; the dry run said 122,860, the 7 more were workspace versions it then kept), created **no** dangling reference, did not touch mails, answers, history, log or the vault, and a second dry run says "Nothing left to do." |
| But | step a takes **3 h 40 min** on production's data (runbook: 110 s), must run detached, and **exits 1** on an expected case; step f run on its own gives no space back; the 20 deleted blog posts stay for good (command finding) |
| Size | 4,987 MB / 1,630,756 rows (after the deploy steps) → 2,851 MB / 1,141,705 rows after `--execute` → **2,768 MB** after the OPTIMIZE step f skipped. On disk 5,229 → 5,003 → **2,927 MB** |
| Time | import 171 s; deploy steps 55 s; dry run 102 s; execute a 13,170 s, b 11 s, c 7 s, e 4 s, f 1,339 s; OPTIMIZE by hand 4 s |
| **Data-handling incident** | the rehearsal database on the lab's DDEV database server was copied into **12 `ddev snapshot` files other threads took** during the run (details below). The owner has to decide what happens to them |

## Production data in the lab's snapshots (read first)

The task put the copy into a database of its own on the lab's DDEV database server. `ddev snapshot` (mariabackup)
copies the **whole server**, not one database. Other threads took twelve snapshots while the copy existed, in
`.ddev/db_snapshots/`:

| Snapshot (created) | Size |
|---|---:|
| `f5-films-before-translate-20261205-2135` (21:35) | 258 MB |
| `f5-hubs-before-seed-20261205-2201` (22:02) | 261 MB |
| `f7-before-nrllm-form-20261205` (23:17) | 259 MB |
| `f5-devtools-before-seed-20261205-2327` (23:27) | 260 MB |
| `f5-film-place-before-20261205-2344` (23:44) | 260 MB |
| `qa3-before-backend-2026-12-05` (23:50) | 262 MB |
| `qa1-final-crawl-2026-12-05` (23:58) | 287 MB |
| `qa2-texts-before-20261206` (23:59) | 287 MB |
| `qa2-round2-before-20261206` (00:25) | 267 MB |
| `qa3-round2-before-2026-12-06` (01:07) | 269 MB |
| `qa2-round3-before-20261206` (00:50) | 270 MB |
| `f5-desiderio-film-before-20261206-0130` (01:31) | 491 MB (also holds the second, untouched copy) |

Snapshots before 21:27 are 38–51 MB. I checked one (`qa2-round2…`) by file path only: it contains 463
`production_rehearsal/*.ibd` table files. Consequences:

- These files hold production's personal data (form mails and answers, comments, backend users with password
  hashes, tokens, stored secrets) in the lab's project folder (`.ddev/` is git-ignored; nothing was committed).
- Restoring any of them with `ddev snapshot restore` also restores `production_rehearsal` (and possibly
  `production_before_rehearsal`) into the lab's database server.
- I did **not** delete them: they are other threads' restore points. Recommended: once those threads no longer
  need them, delete the twelve files (`ddev snapshot --cleanup --name <name>` or `rm` in `.ddev/db_snapshots/`),
  or restore each one, drop the two databases, and snapshot again.

The runbook now says: never on the lab's database server; a separate DDEV project. The lock sampler noticed
those snapshots too ("Waiting for backup lock" during step a).

## How it was run

- **Database:** `production_rehearsal` on the lab's DDEV server, user `db` granted on it for the run only
  (revoked at the end). Import started after an hour of waiting (load 11–36 the whole hour, films rendering),
  took **171 s**: 529 tables, 4,998 MB. For the before/after checks a second, untouched copy
  (`production_before_rehearsal`, 248 s import) existed from 01:19 to 01:50.
- **TYPO3 process:** a throwaway container of the lab's web image per command (`docker run`), with the lab's code
  volume mounted **read-only**, `public/fileadmin` read-only, its own `var/` volume, `typo3-solr` resolving to
  127.0.0.1 (so no Solr hook could reach the lab's Solr core), mail transport `null`, and
  `config/system/additional.php` replaced inside that container only by an include that takes the database name
  from `REHEARSAL_DBNAME` and refuses `db`. A wrapper printed `SELECT DATABASE()` through TYPO3's Default
  connection before every command and stopped otherwise. Every logged run (26, plus the schema checks)
  printed `production_rehearsal | context Production`, none anything else. The lab's own files and configuration were not changed; after the
  run the lab's CLI printed `SELECT DATABASE() = db | context Development/DDEV`.
- **Context:** `Production`, as on the live site (the command's production gate applied: `--step` and
  `--backup-confirmed` were required).

## Schema: copy against today's code

The copy runs `main`'s versions. TYPO3's schema migrator against today's code (`overhaul/2026-12`) found:

| | |
|---|---|
| To add or change (what `extension:setup` does) | **17**: 15 Powermail columns from `TEXT NOT NULL DEFAULT ''` to `TEXT NULL` (field: settings, text, prefill_value, placeholder, placeholder_repeat, create_from_typoscript; mail: body, sender_ip, user_agent, 5 marketing columns; answer: value), 2 new mail columns `optin_needed`, `optin_completed` |
| To remove (only the opt-in schema step would) | 64 tables (38,822 rows, 32 MB; nr-landingpage, skillflow, webcon AI assistant, chat bridge, indexed_search, `desiderio_grande_*` and others), 244 columns in 9 tables, 14 `zzz_deleted_*` tables; 5 indexes listed, never dropped |
| Upgrade wizards | none open after the deploy's list (`upgrade:list`: "No wizards available") |

None of the 17 changes touches a table or column the cleanup decides on, but the cleanup is meant to follow a
deploy, so the rehearsal followed the deploy order: **deploy steps, then dry run, then execute.** Deploy steps
run (as `docker/coolify/entrypoint.sh` runs them, both on `main` and today): `extension:setup` (17 s), the six
wizards (all "already marked as done"), the skill-digest mark, `cache:flush --group pages`,
`ai-chat:cleanup --delete-after-days=90` (**deleted 104 archived AI-chat conversations**, archived 101),
`sitepackage:ai-chat:release-interrupted` (0), `agentnexus:cleanup` (**deleted 13 traffic rows**). Left out: the
language-pack download and `seed-ai-stack --settings-only` (they write files, not the database). Afterwards the
migrator reported nothing to add or change.

## Part 1 — the runbook on the copy

### Baseline (runbook section 0, after the deploy steps)

| | Before | After every step |
|---|---:|---:|
| answers without field | 115 | 115 |
| mails without form | 19 | 19 |
| `sys_history` | 446,834 | 446,834 |
| `sys_log` | 512,832 ¹ | 512,832 |
| live pages | 1,130 | 1,115 (b: 15 live page translations whose original was already missing, announced) |
| live `tt_content` | 10,038 | 10,030 (a: 8 workspace versions of removed originals, announced) |
| mails / answers (live) | 34 / 258 | 34 / 258 |
| workspaces | 1, 4 (none deleted) | same |

¹ Includes one PHP-error row my own first, failed bootstrap wrote at 20:30 UTC, before any cleanup; the dump has 512,831.

Already in production's data before any cleanup: 27 of 34 mails have no form row (19 with a form uid > 0) and
188 of 258 answers no field row (115 with a field uid > 0). The cleanup did not change these numbers.

### Dry run (section 2): per step and per site

`--step=deleted --step=orphans --step=workspaces --step=transient --step=rebuild`, exit 0, **101.9 s**, peak
1,003 MB; the information run (`--step=schema --step=diffsource`) 17.6 s. Totals: **502,033 items**.

Step a, records flagged deleted, by site (root page; tables with most rows):

| Site (root) | tt_content | pages | news | Powermail fields / forms / pages | blog comments |
|---|---:|---:|---:|---:|---:|
| desiderio (505) | 81,301 | 135 | 1,988 | 6,195 / 630 / 1,155 | 0 |
| astryx-typo3 (1290) | 21,266 | 0 | 0 | 0 | 0 |
| desiderio-corporate-starter (740) | 486 | 0 | 0 | 0 | 0 |
| mtug-camp-munich-2026 (933) | 252 | 0 | 0 | 0 | 0 |
| typo3-blog (390) | 23 | 5 | 0 | 0 | 9 |
| blog (15) | 61 | 1 | 22 | 0 | 1 |
| 14lts (69) | 5 | 2 | 0 | 0 | 2 |
| camino (99) | 1 | 0 | 0 | 0 | 0 |
| agent-nexus (1400) | 0 | 2 | 0 | 0 | 0 |
| no root (page outside every site tree or pid 0) | 174 | 5 | 0 | 0 | 0 |
| **Total** | **103,569** | **150** | **2,010** | **6,195 / 630 / 1,155** | **12** |

The template sites (7000–7090) and desiderio's other sites have no deleted rows. Nothing turned up that
belongs to a site that must keep it.

### Execute (section 5), step by step

| Step | Dry run said | Removed | Kept on purpose | Seconds | Exit |
|---|---:|---:|---|---:|---:|
| a deleted | 116,666 + 448 orphaned children | **117,077** (tt_content 103,577; Powermail fields 6,125, pages 1,140, forms 623; news 2,010; file references 1,615; nr-llm skills 133, tasks 11; pages 100; 52 inline/item tables 1,724; MM 100; blog comments 12, tags 5; sys_redirect 5; be_users 2, be_groups 1; sys_file_metadata 2) and 118,451 index rows | 20 deleted pages (blog posts, see finding 1); 70 Powermail fields, 7 forms, 15 Powermail pages named by kept answers and mails; 10 blog tags and 2 authors of live posts; 4 nr-llm skills and 1 skill source referred to by live rows; 7 versions in live workspaces 1 and 4 that the dry run counted as "going along"; **30 deleted page translations DataHandler left (exit 1, finding 2)** | 7,200 (killed) + 5,966 = **13,166** | 1 |
| b orphans | 15 pages, 1,318 MM rows | 45 pages (the 15 + the 30 from a), 1,318 MM rows (news tags 988, categories 255, blog tags 68, blog authors 7) | nothing found on pages that do not reach a root | 11 | 0 |
| c workspaces | 0 | 0 | workspaces 1 "Staging" and 4 "AI Review Test" with their versions; no deleted or missing workspace exists | 7 | 0 |
| e transient | 4,413 | 4,413 (processed-file records 4,204 ², workspace preview links 139, abilities traces 68 (all of them, all > 30 days), 1 lock, 1 backend session) | `sys_log`, `sys_history`, vault audit log, mails | 4 | 0 |
| f rebuild | at least 379,173 stale index rows | full rebuild: 384,534 index rows removed, 18,297 added (net −247,786 in f, −366,237 over the run); OPTIMIZE of `sys_refindex` only (finding 3) | — | **1,339** | 0 |
| OPTIMIZE by hand | — | 58 tables, 2.0 GB back on disk | — | 4 | — |

² A rehearsal artefact: production's processed files are not on this machine, so every record counts as "file
missing". On production the number will be what is really missing there.

Not reached by this data: versions of deleted workspaces (none exist), live pages below deleted pages (none
listed), live records on pages that do not reach a root (none). Vault secrets of purged records: the vault
tables (2 secrets, 4,569 audit rows) are byte-identical before and after (`CHECKSUM TABLE`); whether a purged
record had carried a vault reference was not checked (it would mean reading FlexForm content).

**Locks:** the process list was sampled every 0.5 s during every execute step (14,000 samples). DataHandler
deletes one row per statement; the longest statements seen were 0.46–0.98 s (`DELETE FROM tt_content` while
another process held a backup lock) and 1.2 s (`DELETE FROM sys_refindex` in f). OPTIMIZE by hand: `tt_content`
1.6 s, every other table under 0.2 s. No table was locked for longer than about 1.6 s; the site would stay
online.

**Memory:** step a 937–948 MB, f 1,030 MB (production's CLI `memory_limit` is 2 GB, its web container 5.6 GB
shared with the chat workers).

### Does the result hold? (section 4)

| Check | Result |
|---|---|
| Second dry run (all five steps) | **"Nothing left to do."** (14.7 s) |
| Dry run against execute, per table | equal in every table except: pages (100 in a + 45 in b instead of 130 + 15: same total), and 7 rows the dry run announced as going along but the command kept (workspace versions in live workspaces: 4 file references, 1 each icon-card link, alternating item, checklist item). `sys_file_reference` "at least 1,619" became 1,615, so "at least" is not a strict lower bound there. Nothing was **under**-reported |
| Dangling references the cleanup created (every row of the freshly rebuilt `sys_refindex` whose target is missing now but existed in the untouched copy; 224 target tables) | **0**. The 137 dangling references that exist (115 answers→field, 19 mails→form, 3 file references) were dangling in production's data before |
| Every live row that went has a reason | 8 tt_content (workspace-4 versions whose live original was deleted), 770 file references (324 of deleted content, 446 of the ownerless `desiderio_grande_*` tables), 15 pages (translations whose original was already missing) — no live row went without one |
| `sys_history`, `sys_template`, `fe_users`, vault tables | `CHECKSUM TABLE` identical before and after |
| Mails and answers | same rows; every column that existed before identical (checksums differ only through `extension:setup`'s column change) |
| `extension:setup` after the run | exit 0, nothing left to add or change |
| `vault:doctor` | exit 2: CRITICAL `inventory.missing_secrets` (1 audited secret without row) — **already in production's data**, not caused by the cleanup; 3 warnings depend on the lab's settings |
| `referenceindex:update --check` | stopped after 8 minutes to shorten the time the copy existed (see above); the second dry run counted 0 stale rows and the dangling check above is independent |

### Findings

Against the command:

1. **Deleted blog posts with a live category are kept forever.** `t3g/blog` declares `sys_category.posts` as a
   `group` MM field on `sys_category_record_mm` with `MM_match_fields.fieldname = categories`, without
   `MM_opposite_field`, so `RelationMap::references()` takes it for an owning relation. On production: 20
   deleted post pages (doktype 137, 12 categories, 50 MM rows) stay. The WP1c fix of "mirror" fields only
   recognises `MM_opposite_field`.
2. **Step a exits 1 on production's data**: "DataHandler left 30 of 130 pages row(s) in place". They are deleted
   page translations (language 2, pid 712) whose default-language pages were removed earlier in the same
   DataHandler loop. Step b removes them, so the end state is right, but the runbook's "exit non-zero: stop"
   would stop the run here. Ordering translations before their originals (or removing them with the original)
   would avoid it.
3. **Step f optimises only the tables that shrank in its own run.** With one step per call (as the runbook
   prescribes) the 2.0 GB freed by steps a–e stays allocated. Either f should optimise every table with
   `data_free` above a threshold, or the runbook must say to OPTIMIZE by hand (it now does).
4. **Step a is two orders of magnitude slower on real TCA than in the functional rehearsal**: per record
   DataHandler queries every inline table `tt_content` declares (hundreds of Content Blocks types). 3 h 40 min
   for 103,577 elements.
5. **A killed step a leaves the reference index stale** for what it removed (the first run removed 65,031 rows
   and wrote no index change; `updateReferenceIndex()` runs once at the end of the step, not "after every
   batch" as the WP1c report says). The re-run completed the removal; step f repaired the index.
6. The dry run's "going along" counts 7 workspace versions the execute then keeps (over-reported, harmless).

Against the runbook (all corrected in `wp1c-production-runbook.md`, marked "(rehearsal)"):

1. Production is **5.0 GB / 1.63 million rows / 529 tables**, not 320 MB; every duration was too short (dry run
   100 s not 10 s; step a 3 h 40 min not 110 s; f 22 min).
2. Step a must run **detached** (`docker exec -d` or `tmux`); a closed SSH session would kill it.
3. Step a's exit 1 for page translations is expected; how to check it and continue with b.
4. After step f, OPTIMIZE the shrunk tables by hand (query and figures given).
5. Deploy order: the cleanup follows a deploy; the deploy itself deletes data (104 AI-chat conversations, 13
   Agent Nexus traffic rows), so the dump belongs **before** the deploy if that matters.
6. `vault:doctor` belongs in the baseline: production already fails it (exit 2) before the cleanup.
7. The processed-file count of a dry run off production is meaningless.
8. Owner's points added: deleted blog posts kept (finding 1); visitor-written rows that go (12 deleted comments,
   2 backend users, 1 group, 5 redirects).
9. A rehearsal must not use the lab's database server (snapshots copy it); a separate DDEV project.
10. Do not run a dump while step a runs (backup locks).

## Part 2 — what production holds that the lab does not

Compared read-only: the untouched copy (before any deploy step) against the lab's `db` (465 tables, 360,135
rows) at about 21:30. "Only in copy" counts rows whose uid is not in the lab (or whose uid is there with a
different creation time, i.e. a different record). Dates are creation dates unless noted.

### Visitor- and editor-written data

| Table | Copy | Lab | Only in copy | Newest in copy | Last 7 / 30 / 90 days | If the lab's database replaces production's |
|---|---:|---:|---:|---|---|---|
| Powermail mails | 34 | 44 | 20 | 2026-10-27 (first 2026-05-30) | 0 / 0 / 24 | **lost for good** (the notification mails may still be in the receivers' mailboxes) |
| Powermail answers | 258 | 276 | 142 | 2026-10-27 | 0 / 0 / 162 | **lost for good** |
| Template sites' stored submissions (`webcon_templates_submission`) | 0 | 0 | 0 | — | — | nothing to lose (production's deletion task ran today) |
| Blog comments | 41 (29 live, 12 deleted) | 29 | 16 | 2026-10-04 (first 2026-04-02) | 0 / 0 / 4 | **lost for good** |
| Solr search statistics (search terms visitors typed) | 1,759 | 889 | 870 | 2026-11-09 | 0 / 4 / 1,425 (tstamp) | lost; analytics only |
| JEV runs / decisions (`tx_webconjev_run`, `_decision`) | 702 / 10 | 1,020 / 10 | 633 / 10 | 2026-11-05 | 0 / 0 / 702 | **lost for good** |
| Agent Nexus objects / LLM usage | 102 / 43 | 101 / 48 | 12 / 6 | 2026-10-12 | 0 / 0 / 102 | lost; demo traffic |
| AI chat conversations / messages | 114 / 1,049 | 114 / 1,051 | 0 / 1,049 ³ | 2026-11-21 | — | irrelevant: the next deploy deletes 104 of the conversations anyway |
| Abilities traces | 68 | 35,193 | 68 | 2026-09-23 | 0 / 0 / 17 | irrelevant: step e deletes them all |
| x402 payment log | 5 | 5 | 0 | 2026-04-05 | 0 / 0 / 0 | nothing to lose |
| tt_address | 4,813 | 4,813 | 0 | 2026-05-19 | 0 | nothing to lose |
| Frontend users / groups | 1 / 1 | 1 / 1 | 0 | 2026-07-12 | 0 | kept: same records, same password hash |
| Backend users | 7 (2 deleted) | 8 | 2 (the deleted ones) | 2026-10-12 | 0 / 0 / 2 | live users kept; **1 admin's password hash differs** on production (the live password would be replaced by the lab's) |
| Backend groups | 4 (1 deleted) | 3 | 1 | 2026-09-19 | 0 / 0 / 1 | kept (the extra one is deleted) |
| `sys_log` | 512,831 | 167,427 | 345,405 | 2026-12-05 (from 2026-09-19) | 3,713 / 16,922 / all | lost; production's trail of who did what |
| `sys_history` | 446,834 | 13,396 | 433,438 | 2026-12-05 (from 2026-09-19) | 3,677 / 15,534 / all | lost; undo/history of production's records |
| Vault audit log | 4,569 | 5,904 | 1,091 | 2026-11-09 | 0 / 65 / 1,747 | lost; the lab's chain replaces it (consistent with the lab's secrets) |

³ Same uids, different creation times: the message table was rebuilt by the migration wizard on both sides.

### Uploaded files' records, redirects, content

| What | Copy | Lab | Only in copy | Newest | Last 30 / 90 days | Judgement |
|---|---:|---:|---:|---|---|---|
| `sys_file` (by storage + path) | 2,356 | 2,307 | 520 | 2026-11-22 | — / 176 | records lost; **the files themselves are not in the database** — production's `fileadmin` must be compared separately before it is replaced. The 520 are mostly `/mcp/workspaces/` (85) and `/films/…` folders |
| `sys_file_metadata` | 2,353 | 2,302 | (follows the files) | 2026-11-22 | 342 / 1,904 | follows the files |
| Redirects (live) | 972 | 1,034 | **385 sources not in the lab** (341 made by hand 2026-09-26 to 11-08, 44 automatic slug-change redirects up to 2026-11-30); 67 same source, other target | 2026-11-30 | — / 932 | **lost for good**; matters for search engines and old links. Hit counting is off on both (0 hits) |
| Live pages | 1,130 | 1,155 | 244 uids not in the lab; 401 same uid changed later on production | 2026-11-22 | 155 / 1,113 (tstamp) | kept elsewhere: production's content comes from seeders and pushes (editing on production in bursts on 11-06 to 11-09, 11-21/22, 11-30 by one or two backend users; daily single updates from a scheduler task). Edits made directly on production in those bursts are lost unless the lab has them |
| Live content elements | 10,038 | (10,608 incl. deleted) | 7,886 uids not in the lab; 538 same uid changed later | 2026-11-30 | 1,264 / 9,960; 120 in the last 7 days | as above |
| Live news | 148 | 149 | 88 | 2026-11-09 | 4 / 148 | as above |
| Deleted rows | tt_content 103,569, news 2,010, Powermail 7,980 | — | — | — | — | irrelevant (what the cleanup removes) |
| 64 tables of removed extensions | 38,822 rows | — | all | up to 2026-11-21 | — | irrelevant (no code reads them); includes 3 conversations / 27 messages of the former AI assistant (2026-09-27) and 4 Slack/mention chat-bridge rows (2026-06/07): lost with them |

### Settings stored in the database (only whether they differ)

| What | Difference | Judgement |
|---|---|---|
| Scheduler tasks | same 8 tasks, same types. Task 11 (webcon_templates "delete old form submissions") has a **different configuration** and last ran on production **today**; the 7 Solr tasks (index queue workers, re-index) last ran on production on **2026-09-13/20**, i.e. not since (no cron in the container) | replacing takes the lab's task 11 configuration; the Solr tasks' state is the same old one |
| `sys_registry` | 8 namespaces differ: `core` (4 values), `extensionDataImport` (1 entry only in production), `nr_landingpage` (1, removed extension), `tx_nrvault_audit_anchor`, `tx_scheduler`, `webcon_easy_workspace` (3), `webcon_templates.seed` (11), `webcon_templates.seed.forms` (9) | the vault anchor must match the vault audit chain that comes with it, so it should come from the same database as the audit log; the rest follows the lab |
| Vault secrets | 2 in each, same identifiers; **one secret's value differs** (checksum) | **matters**: the live site would use the lab's value of that secret after the switch |
| nr-llm provider | 1, no difference in endpoint, key, options, trust zone | kept |
| nr-llm configurations / tasks | 1 of 12 configurations differs; tasks: 22 vs 11 (the 11 extra are deleted ones) | follows the lab |
| WorkOS identities | 2, identical | kept |
| OAuth / MCP tokens | access tokens 1 (deleted), OAuth codes 1, API tokens 2: same records in both | kept |

### Judgement per group

| Group | If the lab's database replaces production's |
|---|---|
| Form mails and answers (Powermail) | **lost for good**: 20 mails / 142 answers exist only on production (24 mails in the last 90 days, none in the last 30). Export them first if they are needed |
| Blog comments | **lost for good**: 16 (4 in the last 90 days) |
| JEV runs and decisions | **lost for good**: 633 runs, 10 decisions |
| Redirects | **lost for good**: 385 sources (341 hand-made) |
| `sys_log` / `sys_history` | lost: production's audit trail and undo history since 2026-09-19 |
| Search statistics, Agent Nexus traffic, abilities traces, AI chat | irrelevant or deleted anyway |
| Users | kept, except one admin's production password (hash differs) |
| File records | follow `fileadmin`; compare the files themselves before replacing them |
| Content | kept elsewhere (seeders, lab), except edits made only on production |
| Settings | one vault secret value and task 11's configuration change; the vault anchor must travel with its audit log |

## Cleanup after the run

- `production_rehearsal` and `production_before_rehearsal` dropped (`SHOW DATABASES`: db, information_schema,
  mysql, performance_schema, sys, test); the grant for `db` on `production_rehearsal` revoked; the container
  volume `rehearsal-var` removed; no container left.
- The include, wrapper, logs, reports and count files lived in the session's scratch folder outside the
  repository and were removed.
- The lab's database `db` was only read. The lab's CLI: `SELECT DATABASE() = db`, context `Development/DDEV`.
- Still on this machine with production data: the dump (`~/lab-backups/2026-12-05/production/`, delete after the
  decision) and the 12 DDEV snapshots listed above.
