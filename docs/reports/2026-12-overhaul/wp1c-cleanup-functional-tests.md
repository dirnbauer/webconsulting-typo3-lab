# WP1c — The database cleanup, proven against real databases

Follow-up to `wp1-database-cleanup.md` and `wp1b-history-and-diffsource.md`, extended by the planning thread
with the fixes for the review `review-overhaul-branches.md` (findings 1–5, 7, 9, 10, 6 and the suspected S1).
Done on 2026-12-05 in the lab (`overhaul/2026-12`, TYPO3 14.3.12, PHP 8.5.13, MariaDB 10.11). Nothing ran against
production, nothing ran with `--execute` against the lab's database `db`, nothing was committed. Every test
database was a schema of its own on the DDEV database server and was dropped afterwards.

The production runbook is `wp1c-production-runbook.md`.

## Result in short

| | |
|---|---|
| New functional suite | **29 tests, 283 assertions, green** (`Build/Scripts/runTests.sh -s functional`, about 30–75 s) |
| Rehearsal (separate group) | **green**: 1,279,115 rows / 660 MB → 1,203,137 rows / 537 MB in 2 min 13 s of `--execute`; dry-run totals equal the removal in every table; all independent SQL checks hold (`-s functionalRehearsal`, 3 min) |
| Unit suite | **475 tests, green** (444 at the start; 6 of the new ones are mine, the rest come from other workers; 3 changed on purpose) |
| PHPStan | no errors in the changed and new files; the whole lab reports 2 errors in `Classes/DeveloperTools/DeveloperToolsPayload.php`, another worker's new file, not touched here |
| Review findings fixed | 1, 2, 3, 4, 5, 6 (as a test), 7, 9, 10, S1 — each with a test that failed on the old code (evidence below) |
| Defects found beyond the review | 3 in the command (state carried between runs, reference index not updated by step a, step c deleted a workspace row with versions left), 1 in my own first fix (MM mirror fields kept deleted blog posts forever; found by the rehearsal, fixed) |
| Lab dry run now (11:53, final code) | a 475 (154 deleted elements, Powermail test forms with pages, fields and conditions, 3 file references; nothing going along, nothing kept by reference), b 0, c 0, e 4, g 1,889 rows, f 298 stale index rows; 7 s, peak 59 MB. The lab changes under the other workers; at 11:33 it was a 164 |

## How the suite is run

```bash
ddev exec Build/Scripts/runTests.sh -s functional            # 29 tests
ddev exec Build/Scripts/runTests.sh -s functionalRehearsal   # the rehearsal, several minutes
```

- Configuration `Build/FunctionalTests.xml` (bootstrap `packages/site_package/Tests/Functional/Bootstrap.php`: the
  lab's autoloader plus the test namespace). `typo3/testing-framework` 9.7.0, PHPUnit 13.5.1.
- Database: MariaDB, not SQLite — `OPTIMIZE TABLE`, `information_schema`, the schema analyser and `CHECKSUM TABLE`
  are part of what is proven. `runTests.sh` exports `typo3DatabaseHost=db`, user/password `root`, name
  `sitepackage_ft` **for that run only** (overridable through the environment, and it refuses the name `db`).
  The framework creates `sitepackage_ft_ft<hash>` per test class; `runTests.sh` drops them at the end.
- The test instance loads core, workspaces, redirects, lowlevel, Powermail and a fixture extension
  (`Tests/Functional/Fixtures/Extensions/cleanup_fixture`). The fixture registers only the cleanup's classes
  (the site package itself autowires classes of nr-llm, Solr and Desiderio, which a test instance does not have)
  and adds the relation shapes the lab has and the core lacks: a Content-Blocks-like inline child with
  `foreign_table_parent_uid` only, a plain `group` field, a `group` MM field to two tables without `tablenames`,
  and an MM table that no TCA column owns.
- Every test writes its own small database (`insert()` with explicit uids) and runs the real command through the
  Symfony console (`cleanup()`), as `CommandApplication` does it (CLI user object, language service), in a
  Development context unless a test names another. `inContext()` switches `Environment::getContext()`.
- `databaseFingerprint()`: per table `SHOW CREATE TABLE`, row count and `CHECKSUM TABLE … EXTENDED`. The `_cli_`
  user's `uc`, `user_settings`, `lastlogin` are excluded: TYPO3 writes them when `--execute` logs in.
- `assertDryRunTotalsMatchExecute()`: dry run with a report, parse its "Per table: rows --execute removes",
  run `--execute`, count rows per table before and after, compare. Lower bounds ("at least") must hold; the only
  rows a run may add are index rows and `sys_registry`'s `core:sys_refindex_lastUpdate`.

## Scenarios and what each proves

Files under `packages/site_package/Tests/Functional/DatabaseCleanup/`.

### a — `DeletedRecordsTest` (5)

Fixture: two sites; a deleted element with inline items, file reference, category MM and group-MM link; a deleted
translation of a live element; a live translation of a deleted element; a deleted page with live and deleted
content; a deleted page whose former subpage was moved away; a deleted page with a live subpage (S1); deleted
pages with a deleted TypoScript record and with a live Powermail mail; deleted mails with live and deleted answers;
a deleted and a live backend user; another site's deleted page; editors' old `sys_history`/`sys_log` rows.

| Test | Proves |
|---|---|
| `…PlansTheDeletedRecordsAndChangesNothing` | the plan per table; protected rows kept (TypoScript, the mail with a live answer, pages with protected rows); dry run of step a leaves every table identical |
| `…RemovesDeletedRecordsWithTheirChildrenAndKeepsEverythingLive` | children, file references, MM rows of removed records go; the file, the category, live elements, the moved page stay; deleted answers go, the live answer and its mail stay; **no `sys_history` and no `sys_log` row**; **the reference index is consistent after step a alone** (`ReferenceIndex::updateIndex(true)` reports nothing) |
| `…LiveTranslationOfADeletedOriginalGoesInStepB` | DataHandler marks it deleted in step a, step b removes it |
| `…ALiveSubpageBelowADeletedPageIsNotRemoved` | S1: the live page and its content stay, the deleted parent is kept and reported |
| `…DryRunTotalsEqualWhatExecuteRemoves` | finding 4 for this fixture |

### a, finding 1 — `KeptReferencesTest` (3)

Powermail forms, pages and fields named by kept mails and answers (also a live field below a deleted page, a
form on a deleted folder, a field whose page does not exist), a live element relating to a deleted one (group
field), a live element with a deleted category (MM), a deleted element with a live category.

Proves: what a staying row refers to stays, with its inline ancestors and its page; rows only deleted rows refer
to go; a category's item list (`allowed = '*'`) keeps nothing; step b does not remove a kept field as an orphan;
the report lists them with the referring field and count; a second run finds nothing; dry-run totals match.

### b — `OrphansTest` (3)

Orphans that go: inline child and file reference of a missing element, a file reference to a missing file, MM rows
with a missing side, an element on a page that does not exist, a page translation of a missing page.
Look-alikes that stay: pid 0 records, an element on a page in the recycler, a new page and element in a
workspace, a delete placeholder, a version of a missing live record, a group-MM foreign side that may be one of two
tables, an MM table no TCA column owns, **a live page whose parent does not exist and its element** (finding 10:
listed, not removed).

### c — `WorkspacesTest` (4)

Live workspace 1 with a changed version, a new record, a delete placeholder, a move pointer and a version flagged
deleted; deleted workspace 2 with the same kinds; versions of the missing workspace 3.
Proves: the deleted version of workspace 1 is discarded in its workspace and its live record stays; versions of
workspaces 2 and 3 are discarded (finding 2), live elements keep their content and place (also the moved one);
workspace 2's row goes after its versions; nothing in workspace 1 changes; dry-run totals match.

### d — `SchemaTest` (4)

An ownerless table with data, an ownerless column, an index added by hand; protected hits (`sys_history` column,
`tx_nrvault_*` table). Proves: a plain `--execute` never runs the schema step; the dry run lists all three and
changes nothing; `--execute --step=schema` drops table and column, keeps the index (finding 7), never lists a table
an installed extension declares (fixture tables, Powermail); a protected hit stops the whole step, drops nothing,
exit 1.

### e — `TransientTest` (1)

Each kind, one minute inside and one outside its limit: traces (30 days), locks (2 h), backend sessions
(`BE.sessionTimeout`), frontend sessions (≥ 1 day), preview links, deleted redirects, processed files without
original and without file on disk (a real local storage with one file present, one missing). `sys_log` and
`sys_history` of ten years ago stay; no file is deleted. The exact second of each limit is not testable without a
clock seam (the command calls `time()`); a minute is far from any run time.

### g — `DiffSourceTest` (2)

Production, Production/Staging and Testing with `--execute --backup-confirmed`: nothing changes (fingerprint).
Development: only the field becomes NULL, every other column (`tstamp` included) is identical; the workspace
version and the protected Powermail answer keep theirs; no history; a second run finds nothing.

### f and the whole run — `WholeRunTest` (7)

One fixture with something for every step.

| Test | Proves |
|---|---|
| `TheDryRunChangesNothingAtAll` | all seven steps (schema included) as dry run: every table identical (structure, rows, checksum) |
| `TheDryRunTotalsEqualWhatExecuteRemoves` | finding 4 across all steps, and the cleaned state |
| `ASecondExecuteFindsNothingAndChangesNothing` | "Nothing left to do."; a second `--execute` leaves every table identical |
| `StepAndSkipSelectTheSteps` | `--step=a,f` runs only those; `--skip=diffsource --skip=e` keep the diff source and the lock |
| `ExitCodesAndTheGateOutsideDevelopment` | unknown step → 2; Production `--execute` without steps, without backup confirmation, or without steps but with it → 2, nothing changed; dry run in Production → 0; Production with steps and `--backup-confirmed` → 0 and works |
| `AnInterruptedRunIsCompletedByTheNextOne` | a DataHandler hook throws after two deletes in step a; the report is written and says "Step deleted stopped with an exception"; the next run completes to the same state as an uninterrupted one |
| `ARunStoppedBetweenStepsIsCompletedByTheNextOne` | `--step=deleted` alone, then a full run: same state |

Exit code 1 for "something left" is proven in `SchemaTest` (protected hit); the "DataHandler left …" path has no
fixture that reaches it any more after the fix of finding 2.

## The review's findings: test first, then the fix

Evidence of the failures on the old code: the tests below were run once against the committed classes
(`git show HEAD:…` copied over the working files for two minutes, then the new files put back; `ext_localconf.php`
and `ReseedHistorySwitch.php` were not swapped, because the live lab boots them).

| Finding | Test (old code) | How it failed |
|---|---|---|
| 1 | `KeptReferencesTest::testExecuteKeepsTheReferredRowsAndStepBLeavesThemAlone` | "forms named by kept mails stay": forms 1000, 1030, 1052 were purged |
| 2 | `WorkspacesTest::testExecuteDiscardsTheVersionsOfDeletedAndMissingWorkspacesOnly` | versions 52, 53, 63, 64, 65 of workspaces 2 and 3 still there (and workspace 2's row gone) |
| 3 | `SchemaTest::testTheSchemaStepRunsOnlyWhenNamed` | a plain `--execute` ran "d schema" and dropped `tx_gone_table` |
| 3 | `WholeRunTest::testExitCodesAndTheGateOutsideDevelopment` | "production: no steps named, no backup confirmed": exit 1 (ran) instead of 2 (refused) |
| 4 | `WholeRunTest::testTheDryRunTotalsEqualWhatExecuteRemoves` | no per-table totals in the dry run; the run itself exited 1 |
| 4 | `WholeRunTest::testASecondExecuteFindsNothingAndChangesNothing` | deleted page 6 (live subpage 7) and its subtree were removed |
| 5 | `WholeRunTest::testAnInterruptedRunIsCompletedByTheNextOne` | no report file after the exception ("" does not contain "Step deleted stopped …") |
| 7 | `SchemaTest::testExecuteDropsWhatNobodyDeclaresButNotTheUnknownIndex` | the index `tx_by_hand` was dropped |
| 10 | `OrphansTest::testExecuteRemovesOrphansAndKeepsTheLookAlikes` | page 45 (exists, parent missing) and its element 34 were removed |
| S1 | `DeletedRecordsTest::testALiveSubpageBelowADeletedPageIsNotRemoved` | live page 6 and its element 18 were removed with deleted page 5 |

Finding 9 has no "before" run (the old class has no `applyFromEnvironment()`; the old code printed nothing, which
the review states). Finding 6 is a new check, not a behaviour change. The two-minute swap affected only the CLI
command; the live lab boots none of the swapped classes in web requests.

### 1 (high) — what a kept record points to stays — **fixed, confirmed**

`RelationMap::references()` reads from TCA every `select`, `category`, `group`, `inline` (without `foreign_field`)
and MM relation with a foreign table or `allowed`, except the structural fields (language, translation pointer and
source, original uid, `t3ver_*`) and fields that may point to any table (`allowed = '*'`: a category's item list
would otherwise keep every deleted element that had a category). `CleanupPlanner::deletedRecords()` computes what
goes (`cascade()`), finds rows in it that a row outside it refers to (`referencedRows()`), keeps them with their
inline ancestors, their original and their live record (`ancestors()`), blocks their pages, and repeats until
nothing new is kept. Step b runs every removal through `withoutReferenced()`. The report lists the kept rows per
table with the referring `table.field` and the number of referring rows. Nothing is specific to Powermail.

Refined by the rehearsal: an MM relation counts from its **owning** side only, not from its mirror
(`MM_opposite_field`). The first version followed both; the rehearsal then kept 12 deleted blog posts because
live authors list them in `tx_blog_domain_model_author.posts`, the read-only mirror of `pages.authors` — every
deleted post of a live author would have stayed forever. Consequence: a live element no longer keeps a deleted
category through `tt_content.categories` (the mirror of `sys_category.items`, which itself may point anywhere and
is skipped), so a deleted category goes with its assignments. Live news keep a deleted related news (`related`
is owning), a live post keeps its deleted tags and authors (`pages.tags`, `pages.authors`).

Interpretation to confirm: "a record of a protected table, deleted or not" is applied as "every row that stays".
Deleted Powermail mails and answers still go (deleted-only policy, as in WP1); a deleted mail therefore does not
keep its form. If deleted mails must stay too, `ProtectedTables` needs mails/answers as "never".

**Lab:** the 44 mails and 276 answers point at 13 forms and 85 fields that no longer exist (unchanged, not repaired).
In the newest snapshot (`wp10-before-developer-tools-20261205`) none of them exist; in the oldest
(`pre-db-cleanup-2026-12-04`, 14:44, before the first cleanup) **1 of the 13 forms and 17 of the 85 fields** exist,
all flagged deleted. So nearly all of them were gone before the cleanup existed; the first cleanup removed 1 form
and 17 fields. Read in a throwaway container of DDEV's database image with `--network none`, nothing restored.

### 2 — versions of deleted or missing workspaces — **fixed, confirmed**

`QuietDataHandler::discardVersion()` sets the workspace id on the user object directly when
`setTemporaryWorkspace()` cannot enter it (deleted or missing), with the deleted row or a stand-in as workspace
record, and calls the core's `discard()` (relations, translations, reference-index rows). It returns whether the
row is gone; the command warns per row and counts what is left. The `sys_workspace` row is removed only when none
of its versions is left, otherwise it stays and the step exits 1.

### 3 and 7 — schema step opt-in, production gate, unknown indexes — **fixed, confirmed**

- `selectSteps()`: without `--step`, every step except `schema` (`OPT_IN`).
- `executeRefusal()`: outside a Development context `--execute` needs `--step` and `--backup-confirmed`; otherwise
  exit 2 with: "--execute refused in context … 1) dump the database, 2) run the dry run and read its report,
  3) run again with --execute --step=<name> (repeatable) --backup-confirmed. Nothing was changed."
- `SchemaRemovalPlan::$unknownIndexes`: listed, never dropped.
- `--help` names all three. `lab-db-cleanup` (Development, takes its snapshot) and `lab-update` (names its steps)
  work unchanged; their help texts and comments say so.

### 4 — the dry run tells the truth — **fixed, confirmed**

Step a's table now has "Flagged deleted", "Going along", "Would remove" per table, MM rows per MM table, and a line
with the live rows that go along. Later steps of a dry run are planned on the state after the earlier ones (rows
already counted are left out). The result ends with "Per table: rows --execute removes"; lower bounds are marked
"at least" with the reason in the same line: the reference index (the rebuild also adds rows) and children of
orphaned children found by the orphan pass. Equality is asserted for every functional fixture and the rehearsal.

### 5 — `lab-update` and the report — **fixed, confirmed**

The command writes the report after every step and in a `finally`; an exception adds "Step … stopped with an
exception … run the command again to finish" before it is rethrown. `lab-update` keeps going after a failed
cleanup and ends with `lab-update FAILED: the database cleanup exited N; read var/db-cleanup/…-lab-update.md …`
and that exit status. Only the cleanup call and the end of the script were changed; the other worker's new seeder
line is intact. `lab-update` itself was not run (Composer).

### 6 — upper bounds — **test added**

`Tests/Unit/ComposerUpperBoundsTest.php` fails when any root requirement other than `netresearch/nr-llm` has no
upper bound, and when nr-llm gets one again (so the exemption does not outlive the decision). Passes today.

### 9 — the history switch says so — **fixed, confirmed**

`ReseedHistorySwitch::applyFromEnvironment()` (called by `ext_localconf.php`) prints
`sys_history is not written in this run: SITEPACKAGE_RESEED_WITHOUT_HISTORY=1` on stderr when it is active.
`ReseedHistorySwitchWiringTest` checks the line, the silence without the variable or in a web request, that
`ext_localconf.php` calls it as a top-level statement, and the real wiring: the lab's own `vendor/bin/typo3` with
and without the variable (the line appears only with it, never on stdout). It needed a
`cache:flush --group=system` once, because TYPO3 caches `ext_localconf.php`.

### 10 and S1 — live records are not removed for where they hang — **fixed; S1 confirmed by test, 10 by code and test**

- Step b removes records only when their page does not exist; records on an existing page that does not reach a
  root, and such pages, stay and are listed ("on a page that does not reach a root … a person decides").
- Step a keeps a deleted page when a live page is anywhere below it (and the reason names the page).
- Not changed, on purpose: live *records* directly on a deleted page still go with it (that is the recycler's
  meaning of deleting a page; the lab's seeders soft-delete pages by SQL and leave some content live). The dry run
  now lists them ("live (not flagged) rows that go …"). If the owner wants them kept too, `deletedRecords()` would
  block pages with live rows the same way.

## Defects found beyond the review

1. **The command kept its counters between runs** (`problems`, `planned`, `todo`, `orphanPassShown`, `altered`,
   `rewritten`). It is a shared service; a second run in the same process (scheduler, tests) inherited them. Found by
   `WholeRunTest` (a dry run followed by `--execute` in one process skipped rows). Fixed: everything is reset at
   the start of `execute()`.
2. **Step a left the reference index stale.** The cleanup calls `deleteAction()` and `discard()` outside
   `process_cmdmap()`, so DataHandler's collected index changes were never applied (old test result: "Index table
   hosted 1 ignored or outdated indexed", "Table tt_content hosted 1 indexes from soft-deleted records"). Harmless
   when step f follows, wrong for `--step=deleted` alone. Fixed: `QuietDataHandler::updateReferenceIndex()` after
   every `deleteWithDataHandler()` call, i.e. once at the end of the step's removals. *Corrected 2026-12-06
   (rehearsal on production's data, finding 5): this said "after every batch", which the code did not do; a killed
   step a left the index rows of all 65,031 rows it had removed. Since then the index changes are applied every
   500 records (`DatabaseCleanupCommand::REFERENCE_INDEX_BATCH`) and at the end: the same work split, and a killed
   run leaves at most 500 records' index rows (`InterruptedIndexTest`).*
3. **Step c deleted a workspace row whose versions it could not discard** (part of finding 2, now: row stays, exit 1).
4. **My first version of finding 1 followed MM mirror fields** and kept every deleted blog post of a live author
   (rehearsal). Fixed: relations count from their owning side only (`RelationMap::references()`).

Not defects, recorded: DataHandler *marks deleted* (does not remove) the translations of a removed original;
step b removes them in the same run. TYPO3 core logging writes to `sys_log` when a file storage fails to initialise
during step e (seen with a broken fixture storage; the cleanup's own queries write nothing).

## Rehearsal without production data

Class `RehearsalTest` (group `rehearsal`), run with `Build/Scripts/runTests.sh -s functionalRehearsal` in a
schema of its own (`sitepackage_ft_ft<hash>`, dropped afterwards). Extensions loaded as on production: Powermail,
news, tt_address, blog, Solr, redirects, workspaces (plus the core extensions they need). No production data: every
row is generated (`REHEARSAL_SCALE=2` doubles the counts).

### What was generated

| Shape | Rows |
|---|---|
| Three sites, 10 sections × 10 × 10 pages each, page translations, a storage folder and 60 blog posts per site; section 9 of every site deleted with its subtree, but one page in site 1 restored (live below deleted parents); 4 % of other pages deleted | 3,549 pages |
| 12 elements per page (70 % deleted on deleted pages, 15 % elsewhere), German translations of 30 % of the live ones with a 1.5 KB diff source, live translations of 5 % of the deleted ones, file references, categories, inline items | 52,691 tt_content, 16,320 file references, 3,996 inline items, 25,581 category MM rows |
| Workspaces: 1, 4, 5 live, 2 and 3 deleted, 6 missing; 2,600 versions incl. new records, delete placeholders and 50 versions flagged deleted | in tt_content |
| news (25 % deleted) with tags, categories, related news, media; tt_address (20 % deleted) | 6,000 news, 4,500 addresses |
| Powermail: 300 forms (25 % deleted with their pages and fields), 2,400 fields (10 % of live forms' fields deleted), 20,000 mails to all forms (1 % deleted), 8 answers each | 160,000 answers |
| Blog comments (20 % deleted), tags, authors, redirects (10 % deleted), Solr index queue, sessions (half expired), locks (400 stale), processed files (500 without original) | |
| Editors' `sys_history` over five years, `sys_log` | 150,000 / 300,000 |
| `sys_refindex` (written by SQL from the same relations, see below) | 453,109 |
| **Total** | **1,279,115 rows, 660 MB, 72 tables** |

### Time and memory per step

PHP CLI in the DDEV web container (8 cores, shared with the other workers); peak memory measured per step
(`memory_reset_peak_usage()`), the process starts at about 200 MB with TCA loaded.

| Run | Time | Peak memory |
|---|---:|---:|
| Dry run, all seven steps (schema included) | 10.1 s | 267 MB |
| `--execute --step=deleted` | **110.2 s** | 206 MB |
| `--execute --step=orphans` | 1.6 s | 204 MB |
| `--execute --step=workspaces` | 3.5 s | 200 MB |
| `--execute --step=transient` | 0.5 s | 200 MB |
| `--execute --step=diffsource` | 0.9 s | 200 MB |
| `--execute --step=rebuild --quick-refindex` (with `OPTIMIZE TABLE`) | 10.9 s | 257 MB |
| Second dry run | 7.4 s | 257 MB |

The full reference-index rebuild was **not** measured: building the index for this database with the core's
`updateIndex()` had not finished after 8 minutes (it reached `tt_content` uid ≈ 6,000 of 52,691), so the index was
written by SQL and step f ran with `--quick-refindex`. A sample of 500 elements through
`ReferenceIndex::updateRefIndexTable()` took 1.3 s. WP1 measured 18 minutes for the lab's full rebuild; plan for
that order of magnitude on production, or use `--quick-refindex` there too (the runbook says so).

### Rows removed (dry run said / execute removed)

Identical in every table except the reference index, which the dry run gives as a lower bound:

| Table | Removed | | Table | Removed |
|---|---:|---|---|---:|
| tt_content | 12,370 | | sys_category_record_mm | 6,960 |
| fe_sessions | 10,000 | | sys_file_reference | 4,032 |
| tx_news_domain_model_news_tag_mm | 2,577 | | tx_powermail_domain_model_answer | 1,600 |
| tx_news_domain_model_news | 1,319 | | tx_cleanupfixture_item | 1,066 |
| be_sessions | 1,000 | | tt_address | 896 |
| sys_file_processedfile | 500 | | sys_redirect | 500 |
| pages | 456 | | sys_lockedrecords | 400 |
| tx_blog_domain_model_comment | 243 | | tx_powermail_domain_model_mail | 200 |
| tx_news_domain_model_news_related_mm | 147 | | sys_category | 30 |
| tx_blog_tag_pages_mm | 24 | | tx_blog_post_author_mm | 12 |
| be_users | 3 | | sys_workspace, tx_blog_domain_model_tag | 2, 2 |
| sys_refindex | 31,639 (dry run: at least 18,331) | | | |

Kept on purpose (still flagged deleted): 846 Powermail fields, 168 pages and 84 forms (named by mails and answers),
108 news (related from live news), 30 news tags, 8 blog tags, 1 blog author, 9 TypoScript records, 2 deleted pages
above the restored page.

Live rows that went, all with a documented reason (the check found none without one): tt_content 2,450 (their page
went), 250 (their original went), 766 (versions of workspaces 2, 3, 6); file references 2,264 (parent went) and
1,768 (page went); inline items 538 / 528; blog comments 49 (page went).

### Independent checks (plain SQL against the rows before and after, not the planner)

| Check | Result |
|---|---|
| The dry run changed nothing (all 72 tables: structure, rows, `CHECKSUM TABLE`) | ✔ |
| `sys_history`, `sys_log`, `sys_template`: rows and `CHECKSUM TABLE` unchanged | ✔ |
| Every live row that is gone had a reason: its page, inline parent, original, workspace or live record went | ✔ (0 unexplained of 8,613) |
| Every answer still has its field, every mail its form | ✔ 0 / 0 |
| Every row still flagged deleted is kept by a documented rule (Powermail, news relations, blog, TypoScript, deleted pages above a live page) | ✔ |
| No MM row points to a missing record (categories of content and news, news tags, related news, blog tags) | ✔ |
| No version of a deleted or missing workspace, no deleted workspace row | ✔ |
| No reference-index row of a missing or deleted record | ✔ |
| No expired backend session, no stale lock | ✔ |
| Dry-run per-table total = rows removed, every table; no table lost rows the dry run did not announce | ✔ |
| Second dry run: "Nothing left to do." | ✔ |
| Solr index queue | 30,000 before and after: no Solr server is configured in the test instance, so Solr's hooks did nothing; **unproven** what they do on production |

The rehearsal found one problem in my own first fix (MM mirror fields, see finding 1) and none in the command
otherwise. Its runs before that failed on generator mistakes (duplicate MM pairs, mixed explicit and automatic
uids, a numeric-string key), never on the cleanup.

## Lab dry run now (read-only, `ddev exec vendor/bin/typo3 sitepackage:db:cleanup`)

Two runs, exit 0, nothing changed; the database moved in between because other workers edit it.

| | 11:33 (first fixes) | 11:53 (final code) |
|---|---:|---:|
| a deleted | 164: 107 Powermail fields, 12 forms, 12 pages, 33 powermail_cond rows of deleted test forms | 475: 154 elements, 206 fields, 23 forms, 23 pages, 66 powermail_cond rows, 3 file references |
| going along / kept by reference | 0 / 0 (no mail names them) | 0 / 0 |
| kept | TypoScript records 2 and their deleted pages 2434, 2435 | same |
| b orphans, c workspaces | 0, 0 (workspaces 1, 4, 20, 21 kept) | 0, 0 |
| e transient | 2 stale locks, 2 processed files without file | 4 |
| g diffsource (Development: would be emptied) | 1,746 rows, 7.76 MB | 1,889 rows |
| f stale index rows | 0 (275 point to missing records: 203 to Powermail fields, 40 to forms, finding 1's old damage) | 298 (186 from tt_content, 25 from sitemap_grid_groups, …) |
| duration, peak memory | 22 s; step a 918 MB | 7 s; 59 MB |
| schema step (dry run) | nothing to drop | — |

The 918 MB at 11:33 was TYPO3 compiling the TCA schema after my `cache:flush --group=system`, not the cleanup:
the same step took 130 MB on a warm cache. Production's CLI must allow that once after a deploy (2 GB there).

## Files

| File | Change |
|---|---|
| `packages/site_package/Classes/Command/DatabaseCleanupCommand.php` | opt-in schema step, `--backup-confirmed` gate, cascade/kept report, dry run planned on the state after earlier steps, per-table totals, report after every step and on exceptions, state reset, per-step peak memory, workspace rows only when empty |
| `…/DatabaseCleanup/CleanupPlanner.php` | `cascade()`, `referencedRows()`, `ancestors()`, `withoutReferenced()`, live-page blocking, `recordsOnMissingPages()` split (`disconnected`), helpers |
| `…/DatabaseCleanup/RelationMap.php` | `references()`; `category` without `foreign_table` means `sys_category` |
| `…/DatabaseCleanup/QuietDataHandler.php` | discard in deleted/missing workspaces, `updateReferenceIndex()` |
| `…/DatabaseCleanup/SchemaRemovalPlan.php` | `unknownIndexes`, never dropped |
| `…/DatabaseCleanup/ReseedHistorySwitch.php`, `ext_localconf.php` | `applyFromEnvironment()` with the stderr line |
| `packages/site_package/Tests/Unit/DatabaseCleanup/CleanupPlannerTest.php`, `DiffSourceStepTest.php`, `SchemaRemovalPlanTest.php` | changed on purpose: default steps without schema; the page whose parent is missing stays; indexes listed not dropped |
| `…/Tests/Unit/DatabaseCleanup/ReseedHistorySwitchWiringTest.php`, `Tests/Unit/ComposerUpperBoundsTest.php` | new |
| `packages/site_package/Tests/Functional/**` | new: bootstrap, base class, 9 test classes, fixture extension, interrupting hook |
| `Build/FunctionalTests.xml`, `Build/Scripts/runTests.sh` | new configuration; suites `functional`, `functionalRehearsal` |
| `.ddev/commands/host/lab-update`, `lab-db-cleanup` | exit status and closing line; help texts |
| `docs/reports/2026-12-overhaul/wp1c-*.md` | this report and the runbook |

## Still unproven

- The command on production's own data (the runbook recommends the rehearsal on a restored copy, section 3).
- Relations inside FlexForms and typolinks (`t3://record?…`) are not followed by finding 1's rule.
- Live records directly on a deleted page still go (see 10/S1); kept only if a staying row refers to them.
- Solr: what its hooks do to the live index during step a on production (the rehearsal had no Solr server).
- `cleanup:missingrelations` information line: not covered by a fixture with references.
- Exact second of the transient limits (no clock seam).
- The "DataHandler left N rows" error path: no fixture reaches it after the fixes.
- `lab-update` end to end (not run: Composer).

## Proposed changelog text

> **Database cleanup: proven against real databases, safer on production.** `sitepackage:db:cleanup` has a
> functional test suite on MariaDB (`Build/Scripts/runTests.sh -s functional`, 29 tests) and a rehearsal on a large
> synthetic database (`-s functionalRehearsal`). Following the review of 2026-12-05: a deleted record that a
> remaining record refers to stays (Powermail forms, pages and fields of kept mails and answers, and the same for
> every TCA relation), with its parents; versions of deleted or missing workspaces are really discarded; the schema
> step runs only when named (`--step=schema`) and never drops unknown indexes; outside Development `--execute`
> needs `--step` and `--backup-confirmed`; the dry run lists per table what `--execute` removes, including what
> goes along; live pages below a deleted page and live records on pages that do not reach a root stay and are
> listed; the report is written after every step and when a step fails; `lab-update` exits non-zero when the
> cleanup failed; a reseed with the history switch says so on stderr. A unit test keeps every Composer requirement
> except nr-llm bounded.
