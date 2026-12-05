# WP1b — A reseed without history, and the translation diff source emptied

Follow-up to `wp1-database-cleanup.md`. It carries out decisions 2a and 2b of 2026-12-05
(`docs/plans/2026-12-04-installation-overhaul-concept.md`, section 14). The work was done on 2026-12-05
between 06:10 and 08:45 on the local DDEV database only. Nothing ran against production, nothing was
committed, and no snapshot was restored.

## Result in one table

| | Database | `sys_history` | `tt_content` |
|---|---:|---:|---:|
| Start (06:10) | 478.3 MB, 471 tables | 28,804 rows, 145.6 MB | 183.7 MB |
| After the baseline reseed, which still wrote history (07:09) | 657.1 MB | 57,105 rows, 289.6 MB | 183.7 MB |
| After the second reseed, with the switch (08:28) | 657.1 MB | 57,105 rows (**+0**) | 183.7 MB |
| After the one-off removal of the reseed history and `OPTIMIZE` (08:29) | 369.2 MB | 845 rows, 1.6 MB | 183.7 MB |
| After step g `diffsource` and step f `rebuild` (`OPTIMIZE`) (08:30) | **199.8 MB** | 849 rows, 1.6 MB | **29.7 MB** |

Measured from 06:10 to 08:30, the database went from 478.3 MB to 199.8 MB.

## 2a — What writes history during a reseed

I measured each step: the `sys_history` rows and bytes before and after every command of `lab-update`, run
by hand in its own order (`lab-update` itself was not run, because it starts with a Composer update). The
first run had no switch (baseline). The second run had the switch.

| Command (in `lab-update` order) | Baseline: rows | Baseline: MB | Written as | With the switch |
|---|---:|---:|---|---:|
| `extension:setup` | 0 | 0 | — | 0 |
| `desiderio:styleguide:seed` | 0 | 0 | (plain SQL) | 0 |
| `sitepackage:seed-utility-translations` | **172** | 0.59 | **admin (be_users 1)**, not `_cli_` | 0 |
| `webcon-jev:examples:seed` | 0 | 0 | (plain SQL) | 0 |
| `sitepackage:films:seed` | 780 | 0.33 | `_cli_` (2) | 0 |
| `sitepackage:classic-text:convert` | 5 | 0.04 | `_cli_` | 0 |
| `sitepackage:content:translate --site=desiderio` | **27,249** | **126.51** | `_cli_` | 0 |
| `sitepackage:home:stage-wall` | 11 | 0.00 | `_cli_` | 0 |
| `sitepackage:db:cleanup --execute --step=deleted,orphans,rebuild --quick-refindex` | 0 | 0 | — | 0 |
| `cache:flush`, `sitepackage:solr:reindex --index` | 0 | 0 | — | 0 |
| **Reseed total** | **28,217** | **127.47** | | **0** |

Nearly all of it is the translation step. It localises every element of the Desiderio site into German,
Chinese and Hungarian through DataHandler. Each translation is a new record whose history row holds the
whole record, including its diff source.

The translation step takes 32–34 minutes (1,911 s and 2,032 s). The history rows on 2026-12-04 all share
one timestamp because DataHandler stamps them with the process start time (`EXEC_TIME`).

### The mechanism and why

- `DataHandler::getRecordHistoryStore()` (core 14.3, `DataHandler.php` line 7969) and the workspaces
  `DataHandlerHook` create the store with `GeneralUtility::makeInstance(RecordHistoryStore::class, …)`.
  They pass constructor arguments, so `makeInstance` bypasses the DI container and builds the class that
  `$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects']` names. An XCLASS registration therefore replaces the store
  for the whole process, and no seeder needs to change.
- `ReseedHistorySwitch` (site_package) registers `NullRecordHistoryStore`, which the cleanup has had since
  WP1, as that replacement. It does so only if **both** conditions hold:
  - the environment variable `SITEPACKAGE_RESEED_WITHOUT_HISTORY` is exactly `1`;
  - the process is a CLI process (`Environment::isCli()`).

  `ext_localconf.php` calls it on every boot. Without the variable it does nothing.
- `lab-update` sets the variable on its seven seeder commands only
  (`ddev exec env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 …`). It does not set it on
  `extension:setup`, the cleanup, the cache flush or the Solr reindex.
- The released extensions Desiderio and webcon_jev are unchanged, with no lab-only code in them. A web
  request never sees the switch, even if the variable were in php-fpm's environment, because it is not a CLI
  process.
- Not covered, on purpose: Extbase's `ExtbaseHistoryTracker` builds its store with `new`. No seeder of the
  lab persists through Extbase. The baseline shows that all history came through DataHandler.

### Proof in both directions

| Direction | Unit test | Numbers on the lab |
|---|---|---|
| Reseed with the switch: no history | `ReseedHistorySwitchTest::testAReseedOnTheCommandLineGetsAStoreThatWritesNothing`: with the variable on CLI, `makeInstance(RecordHistoryStore::class, …)` returns `NullRecordHistoryStore` and every write returns `''` without touching a database | Second reseed: **0 rows** in all 11 steps (table above) |
| Everything else: history as before | `testHistoryIsWrittenAsBeforeUnlessTheReseedAsksOnTheCommandLine` (6 cases: no variable, empty, `0`, `true`, web request with the variable, web request without it): the core class, nothing registered | Baseline reseed without the variable: 28,217 rows. The parallel worker's Form Studio journeys in the backend (be_users 79 and 80): 42 rows each, same morning. My own edits through the TYPO3 MCP server (a CLI process without the variable: update, translate, delete of tt_content): 11 rows. `backend:user:create` (CLI, no variable): 1 row |
| Other registrations untouched | `testOtherObjectRegistrationsStay` | — |

I did not test the Visual Editor itself, but it saves through the same backend DataHandler as Form Studio
and FormEngine, so the same path covers it.

### 2a.3 — History removed once

I took the snapshot `wp1b-before-history-removal-2026-12-05` first. Then I deleted these rows by SQL and
rebuilt the table with `OPTIMIZE TABLE sys_history`:

| What | Selection | Rows | MB of data |
|---|---|---:|---:|
| The reseed of 2026-12-04 | `usertype='BE' AND userid=2` and `tstamp` 2026-12-04 15:36:00–15:38:00 | 28,043 | 126.91 |
| My baseline reseed of today (needed for the measurement) | `userid=2`, 2026-12-05 06:24:00–07:00:40 | 28,045 | 126.88 |
| The same baseline's utility translations, written as admin | `userid=1`, `tstamp` = 2026-12-05 06:24:31 exactly | 172 | 0.59 |
| **Total** | | **56,260** | **254.38** |

`sys_history`: 289.6 MB → 1.6 MB.

**Left in place and reported** (they are not reseed rows, or the brief keeps them):

- `_cli_` 2026-12-04, 71 rows between 15:46 and 19:47. These are the creation of backend users 77 and 78, page
  10608, and 64 changes to `sys_file_reference` (film posters and videos updated by hand later that day).
  None of them comes from a reseed.
- `_cli_` 2026-12-05 06:08:53, 15 rows. This is the hand-run `sitepackage:home:stage-wall` from before my
  work (section 14, "The start page").
- User 1, 2026-12-04, 174 rows at 15:36:10. **These come from the reseed of 2026-12-04**:
  `seed-utility-translations` logs in as the first admin (see the table above; today it wrote 172 rows the
  same way). The brief says to keep the 174 rows of user 1, so they stay. Removing them is the owner's call
  (0.59 MB).
- User 78, 501 rows (2026-12-04); users 79 and 80, 42 rows each today (the other worker's backend journeys).
- Mine, today, 12 rows: the probe edits for the editor check (see 2b.5) and the disposable check user.

The total now is 849 rows, 1.6 MB.

The brief speaks of 28,114 `_cli_` rows from the reseed of 2026-12-04. That number contains the 71 later rows
above. The reseed itself wrote 28,043.

## 2b — The translation diff source

### Measured per table (TCA `transOrigDiffSourceField`, after the second reseed)

189 tables have a value in a live row: 25,201 rows outside protected tables and workspace versions, 108.9 MB of
field content. The full list (all tables, rows, MB) is in the report `var/db-cleanup/20261205-083015-execute.md`
in the web container.

| Table | Field | Rows in the table | Rows with a value | MB in the field | Table MB before → after OPTIMIZE |
|---|---|---:|---:|---:|---:|
| tt_content | l18n_diffsource | 10,020 | 6,310 | 99.37 | 183.67 → 29.67 |
| tt_address | l10n_diffsource | 4,813 | 2,186 | 3.89 | 7.00 → 1.94 |
| sys_file_reference | l10n_diffsource | 7,193 | 3,555 | 1.26 | 5.17 → 3.72 |
| pages | l10n_diffsource | 1,121 | 864 | 0.87 | 4.05 → 2.02 |
| desiderio_icon_card_link | l10n_diffsource | 1,171 | 851 | 0.32 | 1.39 → 0.67 |
| accordion_items | l10n_diffsource | 652 | 489 | 0.29 | 1.13 → 0.53 |
| desiderio_qa_item | l10n_diffsource | 835 | 600 | 0.23 | 1.22 → 0.48 |
| astryx_typo3_nav_item | l10n_diffsource | 1,462 | 542 | 0.18 | 1.91 → 0.69 |
| tx_powermail_domain_model_field | l10n_diffsource | 432 | 200 | 0.13 | |
| gallery_items | l10n_diffsource | 585 | 440 | 0.13 | |
| 179 more tables | | | 9,164 | 2.21 | |
| **Total** | | | **25,201** | **108.88** | |

These rows were not touched:

- 81 rows in the protected Powermail tables: `tx_powermail_domain_model_answer` 73, `…_mail` 8.
- 19 workspace versions in workspaces 1 and 4: `content_grid_items` 6, `feature_stats_items` 4,
  `sys_file_reference` 3, `accordion_items` 3, and one each in `tt_content`, `desiderio_icon_card_link` and
  `feature_checklist_items`.

### The step

`sitepackage:db:cleanup` has a new step **g `diffsource`**:

- It finds every table whose TCA names a `transOrigDiffSourceField` and whose column exists. That is 288
  columns, 6 of them called `l18n_diffsource` and 282 called `l10n_diffsource`.
- It empties the field to what TYPO3 itself leaves in a record without a diff source: **NULL**. The column
  TYPO3 generates is `mediumblob DEFAULT NULL`, and `DatabaseLanguageRows` uses the field only when it is
  not empty. A column that may not be NULL would get `''`, but there is none in the lab.
- It writes plain SQL, in `UPDATE … WHERE uid IN (…)` chunks of 500 uids, and repeats the selection
  condition in each chunk. That means no DataHandler, no `sys_history`, no `sys_log` and no `tstamp`
  change. The new class `DiffSourceEraser` does this.
- It follows the command's existing rules: workspace versions (`t3ver_wsid <> 0`) keep their value, and
  protected tables (both `never` and `deleted-only`) are listed and left alone.
- Its report lists rows and MB per table, and the dry run includes it. Step f now also runs `OPTIMIZE` on
  every table step g rewrote, because the rows stay and only `OPTIMIZE` gives the space back. In the dry run,
  step f lists those tables.

**In the default set, and it can be switched off.** The step runs with a plain `ddev lab-db-cleanup --execute`, because
the owner wants the field emptied in the local lab. It is left out with the new option `--skip=diffsource`
(repeatable, also `--skip=g`; `--step=` works as before). `lab-update` runs it after every reseed
(`--step=diffsource` in its cleanup call), since the translation step writes the 100 MB anew each time. To
keep the field after a reseed, remove that one option from `lab-update`. The letter is g because a to f were
taken. The step runs before f so that f optimises its tables. `--help` lists the steps in run order.

**Production cannot run it by accident.** Before this work, the command looked at the TYPO3 context nowhere.
Now step g changes the database only if `DatabaseCleanupCommand::diffSourceMayChange()` is true, which
means a Development context (the lab is `Development/DDEV`). In Production, Production/Staging or Testing,
the step reports what it would empty, prints a warning that nothing was emptied, and goes on with the other
steps. There is no override option. To allow it on production after the owner's go (decision 8), someone
has to change that one method, which is a reviewed commit rather than a flag that can be typed by
accident. The dry run works everywhere.

Checked for real:
`ddev exec env TYPO3_CONTEXT=Production vendor/bin/typo3 sitepackage:db:cleanup --execute --step=diffsource`
printed the warning, and `tt_content` had 6,311 rows with a diff source before and after.

### Run on the lab

The steps, in order:

1. Snapshot `wp1b-before-diffsource-2026-12-05`.
2. Dry run (`ddev lab-db-cleanup --step=diffsource --step=rebuild`).
3. The Production check above.
4. `ddev lab-db-cleanup --execute --step=diffsource --step=rebuild --quick-refindex`, which took its own
   snapshot `db-cleanup-20261205-083015`. Exit 0. Step g took 2.6 s: 25,201 rows in 189 tables. Step f took 8.9 s and ran `OPTIMIZE` on 189 tables.
5. A second dry run of step g: "Nothing left to do".

**Database: 369.2 MB → 199.8 MB** (−169.4 MB). That is more than the 108.9 MB of field content, because
`OPTIMIZE` also gave back the free space the reseed's deletes had left in the same tables. `tt_content`
alone went from 183.7 MB to 29.7 MB. The schema step d was not run.

### What an editor loses

I used translation `tt_content` 1723 ("Our spring topics", English, Blog classico). Its original is 42,
whose German header was changed after the translation was made: "Unsere Themen im Frühling" became
"Unsere Themen im Frühling und Sommer". I opened it in FormEngine (`/typo3/record/edit`) as a disposable
admin, before and after emptying.

- **Before:** below the header field is the original's current value ("Unsere Themen im Frühling und
  Sommer"). Below that is a box **"Changed in original translation"**: "Frühling" is struck out in red and
  "Frühling und Sommer" is added in green.
- **After:** below the header field is the original's current value only. The box is gone. Nothing else in
  the form changes: the field values, the default-language values beside each field and the
  translation's own state are the same. The editor can still see *what* the original says now, but no
  longer *what changed* since the translation was made.

The field fills again:

- **New translation:** probe element 220791 (de) translated to `en` through DataHandler gave 220792 with a
  21,031-byte diff source (every column of the original).
- **Save of a translation's original:** setting the header of 42 back to its old value wrote a small diff
  source (84 bytes) into its translations 1723 and 1657.

I deleted the probe elements again. They are soft-deleted; the next cleanup removes them. Element 42 has its
old header again. The check user (be_users 82) and its session were deleted by SQL. The history row of its
creation stays.

The two screenshots are in the session scratchpad (`editor-before.png`, `editor-after.png`), not in the
repository.

## State of the lab afterwards

The site is as complete as a `lab-update` leaves it. The second reseed ran every non-Composer step of
`lab-update`:

- extension setup;
- the seven seeders, including `sitepackage:films:seed` and `sitepackage:home:stage-wall`;
- legacy redirects;
- cleanup (`deleted`, `orphans`, `rebuild`; "nothing left" except the probe);
- cache flush;
- Solr reindex ("Re-indexed").

`/`, `/features`, `/de/`, `/blog` and `/typo3/` answer 200.

The baseline reseed's Solr step was cut off at the one-hour limit of my background job while it indexed
site 505. The second reseed's Solr step ran to the end, so the index is complete.

Snapshots taken (none restored): `wp1b-before-2026-12-05`, `wp1b-before-history-removal-2026-12-05`,
`wp1b-before-diffsource-2026-12-05`, `db-cleanup-20261205-083015`.

## Checks

| Check | Result |
|---|---|
| Unit tests `vendor/bin/phpunit -c Build/UnitTests.xml` (OPcache cleared) | **444 tests, OK** (432 before + 12 new) |
| PHPStan level 8 on the changed classes, tests and `ext_localconf.php` | no errors |
| New tests | `ReseedHistorySwitchTest` (8), `DiffSourceStepTest` (4): plan per table, protected and version rows kept, NULL vs `''`, only the field changes (`tstamp` and the other columns are compared before and after), chunking, nothing left on a second run, the contexts, step selection and `--skip` |
| Reseed with the switch | 0 history rows (table in 2a) |
| Step g under `TYPO3_CONTEXT=Production` with `--execute` | warning, nothing emptied |
| Dry run after step g | nothing left to do |

## Files changed

| File | Change |
|---|---|
| `packages/site_package/Classes/DatabaseCleanup/ReseedHistorySwitch.php` | new: the switch |
| `packages/site_package/ext_localconf.php` | calls the switch (12 lines at the end) |
| `packages/site_package/Classes/DatabaseCleanup/CleanupPlanner.php` | `diffSources()`, `isNullable()`; the column cache remembers whether a column may be NULL |
| `packages/site_package/Classes/DatabaseCleanup/DiffSourceEraser.php` | new: the chunked SQL |
| `packages/site_package/Classes/Command/DatabaseCleanupCommand.php` | step g `diffsource`, `--skip`, `diffSourceMayChange()`, step f optimises rewritten tables |
| `packages/site_package/Tests/Unit/DatabaseCleanup/ReseedHistorySwitchTest.php` | new |
| `packages/site_package/Tests/Unit/DatabaseCleanup/DiffSourceStepTest.php` | new |
| `.ddev/commands/host/lab-update` | seeders with `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1`; cleanup with `--step=diffsource` |
| `.ddev/commands/host/lab-db-cleanup` | description and usage name step g and `--skip` |
| `docs/reports/2026-12-overhaul/wp1b-history-and-diffsource.md` | this report |

I did not touch the Typewright files, the films, `AddressIconTest`, `SeedTypewrightConnectorCommand`,
Composer files, `CHANGELOG.md`, `README.md` or the concept.

## Proposed changelog text

> **Lab database: a reseed writes no history, translation diff sources emptied locally.**
> `ddev lab-update` runs its seeders with `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1`. On the command line,
> site_package then gives DataHandler a history store that writes nothing, so a reseed adds no rows to
> `sys_history` (it used to add about 28,000 rows and 127 MB). Backend editing, Form Studio, the Visual
> Editor and every other command keep writing history. `sitepackage:db:cleanup` has a new step
> `g diffsource`. It empties the translation diff source (`l10n_diffsource`/`l18n_diffsource`) by SQL,
> leaves workspace versions and protected tables alone, and changes the database only in a Development
> context; elsewhere it only reports. It is part of the default set and of the cleanup after
> `lab-update`, and `--skip=diffsource` leaves it out. Step f optimises the rewritten tables. The 56,260
> history rows of the reseeds of 2026-12-04 and 2026-12-05 were removed once. Local database: 478 MB →
> 200 MB.

## For the owner to decide

1. **174 history rows of user 1 from the reseed of 2026-12-04** (0.59 MB). `seed-utility-translations`
   logs in as the first admin, so its rows look like an editor's. The brief keeps them. Say the word and
   they go (`userid=1 AND tstamp=UNIX_TIMESTAMP('2026-12-04 15:36:10')`). The command itself would be cleaner
   if it used `_cli_` like the other seeders; with the switch it writes nothing either way.
2. **Step g after every reseed.** As built, `lab-update` empties the diff source after the translation step.
   If translators in the lab should see "changed since" after a reseed, remove `--step=diffsource` there.
   The diff would only become meaningful after the original changes later anyway.
3. **Production** (decision 8): the dry run of step g on production shows what it would empty. Allowing
   `--execute` there means changing `diffSourceMayChange()`, on purpose.
4. **The translation step takes over 30 minutes** (1,911–2,032 s for de/zh/hu), most of the reseed. That is
   outside this work package, but worth knowing.
