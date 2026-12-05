# Final reseed of the lab, 2026-12-05

The local lab (DDEV `webconsulting-typo3-lab`, TYPO3 14.3.12, PHP 8.5, branch `overhaul/2026-12`, nine development
clones linked into `vendor/` and left linked) was reseeded from its sources: every step of
`.ddev/commands/host/lab-update` after the Composer step, by hand and in its order, plus the steps today's worker
reports name and the seeders whose output the reseed had removed. Nothing was committed, pushed, tagged or stashed;
no Composer run in the lab root, no `ddev restart`, no snapshot restore, nothing against production, no paid API.
`Build/Scripts/make-public-snapshot.sh` was not run (the planning thread exports at the end), so the four links to
`fileadmin-public.zip` stay dead, as expected.

Snapshot before the first write: **`pre-final-reseed-2026-12-05`** (14:25). Done-file
`~/lab-backups/2026-12-05/reseed-done.txt` written at 2026-12-05T18:04:29+01:00.
Logs of every step: `~/lab-backups/2026-12-05/final-reseed/` (`steps.tsv`, `steps/*.log`, `stats-*.txt`, `tests/`,
`pagecheck/`). Crawl: `~/lab-backups/2026-12-05/qa-crawl/recrawl-final/`.

**The run was interrupted and resumed.** At about 14:50 a stop in the planning thread also stopped this worker while
`sitepackage:content:translate --site=desiderio` (step 9) was running. The command itself kept running inside the web
container (PID 70191; only the host shell and its output were lost). It was not started a second time: the resumed run
waited for that process to end (15:25:53, about 43 minutes) and verified it by its result: a dry run of the whole site
reported 0 new pages, 0 new records and 0 updates in de, zh and hu (`steps/09b-verify-dryrun.log`). Its exit status is
unknown; its result is complete. The run continued with step 10.

## Result in short

- The lab is complete: every `lab-update` step and every extra step ran to success; the closing translation-gap check
  reports **0 missing texts** in de, zh and hu (42 per language before the reseed).
- A reseed wrote **no `sys_history`**: 3,347 rows (1,251 of `_cli_`) before and after the reseed, highest uid 60105
  unchanged.
- Four defects stopped a step or showed in the proof; each is fixed at the source, uncommitted (see "Source files
  changed"): `seed-poppy` crashed on the command line, page 1253's new seed table had no translation memory entry, the
  RTE parity spec was keyed to a uid the reseed replaces, and the styleguide seed still broke the "View profile" links
  WP14 had fixed only in the starter seeder (found by the crawl; page reseeded).
- One mistake of my own, corrected: an extra step (`restore-feature-headings --apply`) undid what the styleguide seed
  writes on two pages; both pages were reseeded by the styleguide seeder again.
- Tests: unit 478 OK, functional 29 OK, PHPStan 0 errors, node 39/39, Desiderio's unit suite 1,534 OK, Playwright
  186/186 + RTE parity 6/6 + Powermail Studio journey 1/1 (details below).
- Crawl, all 1,089 pages at 390 and 1440 px: pages without any finding 568 → **611**, ignoring the CSP notes
  1,021 → **1,078**; the only new finding is a report-only CSP note on the new Atlas post.

## Commands that write content, sorted

Listed with `vendor/bin/typo3 list` (lab and the linked clones). "Changed" means: its data, templates or code changed
in `git log origin/main..HEAD` of the lab or of the clone's branch.

### Run by `lab-update` (all run here, in its order)

| Command | Step |
|---|---|
| `extension:setup` | 1 |
| `language:update de` | 2 |
| `desiderio:styleguide:seed` | 3 |
| `sitepackage:seed-utility-translations` | 4 |
| `webcon-jev:examples:seed` | 5 |
| `sitepackage:films:seed` | 6 (as `lab-update` runs it; it read the film fixtures as the film workers had left them) |
| `sitepackage:classic-text:convert` | 7 |
| `sitepackage:seed-developer-tools` | 8 |
| `sitepackage:content:translate --site=desiderio` | 9 |
| `sitepackage:home:stage-wall` | 10 |
| legacy redirect block (SQL in the script) | 11, copied verbatim into `final-reseed/redirects.sh` |
| `sitepackage:db:cleanup --execute --step=deleted --step=orphans --step=diffsource --step=rebuild --quick-refindex` | 12 |
| `cache:flush` | 13 |
| `sitepackage:solr:reindex --index` | 14 |
| `composer show --direct` (versions, read only) | 15 |
| `sitepackage:content:translate --site=desiderio --dry-run --fail-on-missing` | 16, the gap check |

### Named by a worker report (run here)

| Command | Report | Result |
|---|---|---|
| `desiderio:library:seed` for 505 (`--hosts=desiderio,innesto,core`), 740, 1290 (`--hosts=astryx_typo3,core`), 933 (`--locale=de`) | WP14 | ran |
| `sitepackage:seed-poppy`, then translate page 2086 | WP14 | failed first, fixed, ran |
| `sitepackage:content:apply` for `blog-classico/header-levels`, `page-106`, `translations-en`, `translations-zh`, the three `authors`, `v14-blog/extension-posts` | WP14, WP13 | dry run: all already in the database except two stale values (below), so nothing applied |
| `sitepackage:apply-downloads-page Build/Scripts/lib/downloads-page.json 505`, then translate page 1423 | WP14 | ran |
| `astryx-typo3:site:seed --content`, then `sitepackage:content:translate --site=astryx --languages=de` | WP15 | ran |
| `sitepackage:seed-developer-tools` | WP10 | part of `lab-update` now (step 8) |
| page 1253 regression content with the table | WP9 | comes with step 3; needed a memory entry (below) |

### Neither, decided per command

| Command | Changed? | Decision |
|---|---|---|
| `sitepackage:seed-netresearch-talk` | yes (`00-hub.payload.json`, `lufox-digital` links) and its cards on `/ai` and `/resources` are removed by every styleguide seed (dry run: 10 updates, 2 creates) | **ran** after step 11, translated its pages, ran again (0 changes), as `docs/netresearch-talk.md` says |
| `sitepackage:seed-typewright-connector` | yes (new in this branch); its link on `/ai` is removed by the styleguide seed (1 create) | **ran** |
| `sitepackage:seed-redaktion` | its copy overrides Desiderio's `/software` hub, which the styleguide seed writes back (5 updates, 1 create) | **ran** |
| `desiderio:starter:seed --preset=corporate --root-map=corporate:740` | yes (`SeedStarterSitesCommand`, `StarterSiteDefinitions`: the Solr results plugin on `/search`) | **ran** (17 pages updated, 77 elements) |
| `sitepackage:restore-feature-headings --apply` | no (2026-10-23) | ran, **wrongly**; undone, see "What failed" |
| `desiderio:blog:seed-pages --root=69 / --root=390` | `BlogPageTreeSeeder` sets `avatar_provider` only for an author it creates; all authors exist and the authors payloads already set it | not run |
| `agentnexus:seed-site` | no seed changes on `fixes-2026-12` | not run (it also rewrites `config/sites/agent-nexus/`) |
| `webcon-templates:site:seed --all`, `webcon-templates:overview:seed` | no (clone on `main`) | dry runs: 0 changes on all 11 definitions and on the overview; not run |
| `sitepackage:seed-ai-stack` | no | dry run: 0 changes |
| `sitepackage:seed-workos-frontend`, `sitepackage:apply-camp-translations`, `webcon-easy-workspace:seed-diagnostics`, `innesto:seed` | no | not run (`innesto:seed` is a documented trap without `--element`) |
| `desiderio:news:seed-taxonomy` | no; a one-off utility (would add default categories and tags to 23 news) | not run |
| `skillflow:skills:sync`, `skillflow:solr:index` | no / the Solr step covers the index | not run separately |
| `sitepackage:content:apply` for every other payload (114 in all) | dry run of each | 106 report 0 changes. `netresearch-talk/*`, `redaktion`, `typewright/connector` report creates because their seeders resolve the keys (they ran). `powermail/explanations` (24 create, 24 skipped, stale uids from October; no command uses it) and `astryx-themes/translations-de` (1 update, below) were not applied. |

## The steps

Times are wall clock; `X` are the extra steps, `Y` the correction of my mistake.

| Step | Duration | Exit | Notes |
|---|---:|---|---|
| snapshot `pre-final-reseed-2026-12-05` | 5 s | 0 | |
| translation gap check before | 127 s | 1 | 42 missing texts per language (as announced) |
| 01 `extension:setup` | 16 s | 0 | |
| 02 `language:update de` | 38 s | 0 | 404 for the lab's own extensions on localize.typo3.org (expected; they have no packs) |
| 03 `desiderio:styleguide:seed` | 68 s | 0 | 101 pages, 877 elements, 22 news, 6 Powermail forms. Warning: link target "terms" does not exist below 505, links point to the Desiderio repository |
| 04 `seed-utility-translations` | 40 s | 0 | |
| 05 `webcon-jev:examples:seed` | 3 s | 0 | 5 examples, 11 conditions |
| 06 `films:seed` | 154 s | 0 | 122 created, 183 file fields |
| 07 `classic-text:convert` | 3 s | 0 | 5 elements (page 1253 among them) |
| 08 `seed-developer-tools` | 2 s | 0 | 0 changes, 1 move; pages 10675–10681 |
| 09 `content:translate --site=desiderio` | ≈ 43 min (14:42–15:25) | unknown | interrupted host shell, see above; verified complete |
| 10 `home:stage-wall` | 3 s | 0 | 11 changes |
| 11 legacy redirects | 7 s | 0 | |
| X01 `restore-feature-headings --apply` | 5 s | 0 | mistake, undone by Y01–Y04 |
| X02 `seed-netresearch-talk` | 2 s | 0 | 10 updated, 2 created, 2 moves |
| X03 `seed-typewright-connector` | 1 s | 0 | 1 created |
| X04 `seed-redaktion` | 5 s | 0 | 5 updated, 1 created |
| X05 `starter:seed` (corporate → 740) | 3 s | 0 | |
| X06–X09 `library:seed` 505 / 740 / 1290 / 933 | 56 / 179 / 79 / 89 s | 0 | folder 1065: 284 updated; previews warmed |
| X10 `seed-poppy` | 7 s | **1** | content applied (4 created, 2 updated), then crash; see "What failed" |
| X10b `seed-poppy` after the fix | 2 s | 0 | 0 changes, ordering and redirects done |
| X11 `apply-downloads-page … 505` | 2 s | 0 | page 1423 and element 73285 updated |
| X12 `astryx-typo3:site:seed --content` | 27 s | 0 | |
| X13 `content:translate --site=astryx --languages=de` | 694 s | 0 | 786 new records, 0 missing texts |
| X15 `content:translate --site=desiderio --pages=1068,1149,1065,2086,2229,2232,2421,2422,2423,8228,8447,9195,10577,1423,1253 --fail-on-missing` | 21 s | 0 | 8 new records, 20 rows per language, 0 missing |
| X16 `seed-netresearch-talk` again | 0 s | 0 | 0 changes, 0 moves |
| 12 cleanup (as `lab-update`) | 708 s | 0 | 7,472 deleted rows removed (6,758 `tt_content`), refindex 109,684 → 89,893 rows |
| 12b cleanup dry run, all steps | 8 s | 0 | 0 in every step but `transient` (6: 4 stale record locks, 2 processed-file rows; not a `lab-update` step) |
| 13 `cache:flush` | 7 s | 0 | |
| 14 `solr:reindex --index` | 1,859 s | 0 | 69: 29 · 1290: 42 · 15: 51, **1 failed** (the item WP14 already reported) · 99: 6 · 505: 221 · 740: 77 · 933: 7 · 390: 13 |
| 15 versions | 1 s | 0 | Desiderio 4.39.0, Astryx 2.7.0, site-package 14.3.6, … (`steps/15-versions.log`) |
| 16 gap check | 72 s | 0 | **0 / 0 / 0** |
| Y01 `styleguide:seed --pages=/features/blog,/features/records-list` | 3 s | 0 | reseeded pages 1069, 1072 |
| Y02 `films:seed` | 5 s | 0 | the two pages' films back (4 created, 1 moved) |
| Y03 `classic-text:convert` | 1 s | 0 | 0 |
| Y04 `content:translate --site=desiderio --pages=1069,1072 --fail-on-missing` | 34 s | 0 | 19 new records per language, 0 missing |
| Y05 cleanup (as `lab-update`) | 19 s | 0 | 76 `tt_content` removed; diff source emptied on 185 rows |
| Y06 cleanup dry run, all steps | 9 s | 0 | as 12b |
| Y07 `cache:flush` | 7 s | 0 | |
| Y08 `solr:reindex --site=505 --index` | 1,252 s | 0 | 221 indexed, 0 failed (Y01–Y04 ran while step 14 was still indexing site 505) |
| Y09 gap check | 56 s | 0 | **0 / 0 / 0** |
| Z01 `styleguide:seed --pages=/content-types/people-team` (after the fix in Desiderio, fix 5) | 3 s | 0 | page 673 |
| Z02 `films:seed` | 22 s | 0 | 2 created on 673; also **10 updates** on five `/ai/agentic-skills/…` pages: the film workers had changed those films' fixtures since 16:27 (30 files imported) |
| Z03 `classic-text:convert` | 1 s | 0 | 0 |
| Z04 `content:translate --site=desiderio --pages=673 --fail-on-missing` | 59 s | 0 | 28 new records per language, 0 missing |
| Z05 / Z06 cleanup and dry run | 25 s / 8 s | 0 | 260 rows removed / 0 left |
| Z07 `cache:flush` | 8 s | 0 | |
| Z08 `solr:reindex --site=505 --index` | ≈ 19 min | 0 | 221 indexed, 0 failed |
| Z09 gap check | 46 s | 0 | 0 missing; 10 rows and 15 file synchronisations pending (the five film pages) |
| W04 `content:translate --site=desiderio --pages=8528,8529,8530,8532,8534 --fail-on-missing` | 10 s | 0 | 20 rows, 15 synchronised per language, 0 missing |
| W05 / W06 cleanup and dry run | 8 s / 7 s | 0 | |
| W07 `cache:flush` | 7 s | 0 | |
| W08 `solr:reindex --site=505 --index` | 1,072 s | 0 | 221 indexed, 0 failed |
| W09 gap check, **final** | 50 s | 0 | **0 missing, 0 pending, in de, zh and hu** |

Total: 14:25 (snapshot) to 18:03 (final gap check), the tests and the crawl in between; the main reseed ended at
16:59, the rest is the two corrections found by the tests and the crawl.

## What failed and how it was fixed

1. **`sitepackage:seed-poppy` crashed** (X10): `Call to a member function set() on null` in
   `AbstractUserAuthentication::setAndSaveSessionData()`. The payload and the content ordering were already written; the
   crash came in the last part, `redirects()`, which rewrote all eight Poppy redirects through DataHandler on every run.
   TYPO3 14.3's `DataHandlerShadowedRedirectHook` then finds that `/poppy/` is shadowed by `/poppy` (likewise the other
   three slash variants) and enqueues a flash message stored in the session; a command-line user has no session. Before
   the reseed the dry run never reaches that code, so nothing showed it. **Fix** (`SeedPoppyCommand::redirects()`):
   a redirect row that already holds the wanted values is left alone, and with nothing to write no DataHandler runs. The
   second run then completed with 0 changes. Limit: on a database that has none of these redirects yet, creating both
   variants in one run would still meet the hook; not exercised here.
2. **Page 1253 had no translation** (closing check, 1 text per language): WP9 appended a table to the seed text, the
   memories held the text without it. **Fix:** a new entry in `Translations/desiderio/{de,zh,hu}.json`, placed after
   the old one: the old translation plus the table translated ("Tag / Zeiten / Kanal … Erreichbarkeit des Supports";
   "日期 / 时间 / 渠道 … 支持服务时间"; "Nap / Időpont / Csatorna … Ügyfélszolgálati nyitvatartás"). The old entry stays, as the
   memories keep such entries. Page 1253 translated with X15.
3. **`rte-editing-parity` failed twice**, for reasons of the reseed, not of the editor:
   - The Visual Editor shows a 1px frame on the table caption (CKEditor's nested editable). WP9 measured exactly this
     ("4 values: the caption's 1px nested-editable frame") on a scratch page, but page 1253 got the table only now, so
     the spec had no allowance for it. **Fix:** `EDITOR_AFFORDANCE` in the spec names the caption's border properties.
   - The spec and two helpers used `tt_content 216114`, the uid page 1253's element had before the reseed (now 222275).
     **Fix:** `rteCombinationsElement()` in `Tests/E2E/support/rte-scratch.mjs` looks the element up by page and type;
     the spec, `createScratch()` and `roundTripTexts()` use it. The manual measuring script
     `rte-parity-measure.mjs` still has `216114` as the default of its positional argument (it is run by hand with
     arguments); not changed.
4. **My mistake, X01:** `sitepackage:restore-feature-headings --apply` showed changes in its preview, so I ran it as a
   "neither" command. It is older (2026-10-23) than the decision it contradicts: since 2026-11-04 the styleguide seed sets
   the page title of `/features/blog` and `/features/records-list` to screen-reader-only on purpose (their hero carries
   the visible heading) and `Tests/E2E/frontend.spec.js` checks that. Four `frontend` tests failed. Undone the way the
   sources write it, not by SQL: Y01–Y09 (styleguide seed of the two pages, films, classic-text, translation of the two
   pages, cleanup, cache flush, Solr for site 505, gap check). `frontend` passes since.

5. **"View profile" links broken again** (found by the crawl on `/content-types/people-team` in all four languages:
   `href="#lea-fischer%0AView"`). WP14 had fixed the cause in `StarterContentBuilder` and corrected the 16 records by
   payload; the styleguide seed builds collection items through `StyleguideFixtureResolver`, which still joined a Link
   object `{url, title}` with a line break, so this reseed rebuilt the broken values. **Fix** (Desiderio clone,
   `Classes/Seeding/StyleguideFixtureResolver.php`, `normalizeArrayForCollectionField()`): a Link field given as an
   object goes through `FixtureFieldNormalizer::normalizeStarterArrayForField()`, the starter path's typolink encoding.
   Desiderio's unit suite (1,534 tests) and PHPStan pass; no test covers this path yet. Page 673 reseeded (Z01–Z09):
   `team_with_bio_members.profile_link` holds `#lea-fischer - - "View Lea Fischer's profile"`, no row has a line break,
   all four languages render `href="#lea-fischer"`; the four URLs re-crawled clean.

Not a defect, recorded: the Powermail Studio journey failed once (mail defaults saved, read back empty) and passed on
the next run; WP4c recorded the same intermittency (5 of 8 runs). One `page-heading` test got an Apache 503 while the
Solr reindex and 186 browser tests ran at the same time; it passed on rerun and the page answers 200.

## Numbers before and after

| | Before (14:25) | After the reseed (16:59) | Final (18:03) |
|---|---:|---:|---:|
| Database size (data + index) | 250.3 MB | 240.5 MB | 343.1 MB¹ |
| `pages` (live) | 1,150 (1,148) | 1,150 (1,148) | 1,150 (1,148) |
| `tt_content` (live) | 10,661 (10,507) | 10,528 (10,528) | 10,528 (10,528) |
| `sys_file_reference` | 7,209 | 7,205 | 7,205 |
| `sys_history` | 3,347 | **3,347** | 3,428² |
| `sys_history` of `_cli_` | 1,251 | **1,251** | 1,258² |
| highest `sys_history` uid | 60105 | **60105** | 60188² |

¹ InnoDB statistics. The growth is caches the crawl and the page checks filled (`cache_staticfilecache_tags` 48 MB,
`cache_pages` and its tags 52 MB); without `cache_*` and Solr tables the database is 223.8 MB.
² All 81 added rows come from the tests (below); the reseed steps, including Y, Z and W, wrote none.

`deleted=1` rows per table, before: `pages` 2, `sys_file_reference` 4, `sys_template` 2, `tt_content` 154,
`tx_mcpserver_access_tokens` 1, `tx_powermail_domain_model_field` 206, `…_form` 23, `…_page` 23,
`tx_powermailcond_domain_model_condition` 22, `…_conditioncontainer` 22, `…_rule` 22.
After: `pages` 2 and `sys_template` 2 (the TypoScript records of two deleted pages, kept by the cleanup on purpose) and
`tx_mcpserver_access_tokens` 1 (the same row as before; the cleanup left it, not investigated).

**History:** the reseed wrote none (every seeder ran with `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1`, as `lab-update` has
them). The 81 rows after the tests come from the tests: 7 `_cli_` rows for `be_users` (the one-run users of the two
wrappers, created with `backend:user:create`), 74 rows of the Powermail Studio journey's own backend users (forms,
pages, fields, conditions; the users are removed again, so the rows have no user any more).

## Translation gaps

| Check | de | zh | hu |
|---|---:|---:|---:|
| Before the reseed | 42 | 42 | 42 |
| After step 9 | 5 | 5 | 5 |
| After the extra steps (X15) | 0 | 0 | 0 |
| Step 16 (`lab-update`'s last line) | **0** | **0** | **0** |
| Y09 | **0** | **0** | **0** |
| W09, final (also 0 pending updates) | **0** | **0** | **0** |

After step 9 the five were: four texts of the talk page 9195 (the old English with `netresearch` links, which
`seed-netresearch-talk` replaces with the wording the memories already have) and page 1253 (fix 2). The dry run also
no longer reports the phantom "new records" WP14 noted (0 per language). Between the checks the memories grew from
10,232 to 10,303 German entries: the film workers added transcript entries to the same three files (uncommitted,
theirs).

## Page checks

`final-reseed/pagecheck/` (`check.mjs`, `urls.json`, `facts.json`, `results.json`). Chromium at 1440 px, GET only,
nothing outside the lab host.

- **Every site and language:** the start page and ten further pages (random, seed 20261205) for each of the 28 site and
  language pairs, 291 pages: **291 answer 200, 291 have exactly one h1, 0 console errors.**
- **Report facts,** 23 pages, 46 facts, all 23 pages 200 with one h1 and no console error; 45 facts held at once, the
  46th was my wrong string (checked by hand, holds):

| Page | Facts checked |
|---|---|
| the seven Developer tools pages (`/developer-tools/…`), plus `/de/developer-tools/` | the section's entry in the main menu; a "Sources" section; on the subpages Inkling Small, Qwen 4, DGX Spark named; German: "Quellen" and the `/de/developer-tools/` menu entry |
| `/downloads`, `/de/downloads` | in2code's "Early Access Packagist" named; "Access is on request" for the private GitLab; the `install.txt` link; German with "Sie" |
| `/agent-nexus/poppy`, `/poppy/pi-durable`, `/poppy/help` | "private GitLab; access is on request" and Pi Durable named; on the help page the text reads "(private GitLab, access on request)", exactly as `poppy.payload.json` has it |
| `/ai/agent-nexus` (page 2086) | `seed-poppy`'s new header "Explore six agent protocols on your TYPO3"; the Poppy card |
| `/astryx-typo3/components/hero` (en, de) | `webconsulting/astryx-typo3:^2.7` in the install block; "One install line" gone; no `github.com/facebook/astryx` |
| `/astryx-typo3/components/navigation` (en, de) | no `href="#one"`; the demo links point at `#c<uid>` |
| `/astryx-typo3/` | credit to `github.com/meta/astryx`, no `facebook/astryx` |
| `/14/european-civilization-atlas-europes-public-data-on-a-hex-map` | the h1 is the post title; at least seven images |
| `/14/ai-assistant-a-backend-chat-that-asks-first` (the update WP13 left pending) | "Update, November 2026" note; the new screenshot `feature-ai-assistant-answer` |
| `/content-types/rte-combinations` (page 1253), en and de | the seed table (`figure.table`, three `th`, caption "Support desk hours"); German caption "Erreichbarkeit des Supports"; the Muted phrase (`text-muted`) present |

## Tests

| Suite | Result |
|---|---|
| `vendor/bin/phpunit -c Build/UnitTests.xml` | **478 tests OK** (54,806 assertions), before and after the fixes |
| `Build/Scripts/runTests.sh -s functional` | **29 tests OK** (283 assertions, 5 deprecation notices) |
| `vendor/bin/phpstan analyse --no-progress` | **no errors** (also after the `SeedPoppyCommand` fix) |
| Desiderio clone: `phpunit -c Build/phpunit/UnitTests.xml`, `phpstan` (after fix 5) | **1,534 tests OK**, no errors |
| `node --test 'Tests/JavaScript/*.test.mjs'` | **39/39** at the end (32/32 at the start; the film workers added files in between, two still untracked) |
| Playwright `stage-wall`, `developer-tools`, `blog-atlas-post`, `frontend`, `page-heading`, `powermail` (both projects) | after fix 4: 185 passed, 1 failed (503 under load; rerun 14/14); final run after fix 5 and the film pages: **186/186** |
| `rte-editing-parity` through `with-rte-parity-admin.sh` | 1st run 1 failed / 5 not run (caption frame), 2nd run 1 failed (old uid), after the fixes **6/6** |
| Powermail Studio journey through `packages/webcon_forms/Build/e2e.sh` | 1st run failed (mail defaults read back empty), 2nd run **1/1**; users removed both times, `config/sites/desiderio/settings.yaml` unchanged |

The earlier failing `frontend` run (4 failures, the sr-only page titles) is fix 4.

## Crawl

Same crawler as the QA crawl and WP14 (`crawl.mjs`, unchanged: GET only, lab host only, axe at 1440 px), over a URL list
built again from the page tree after the reseed (`build_urls.py` with a fresh `pages.tsv`; uids changed, URLs did
not): **1,089 URLs** (the 1,060 of WP14, all still there, plus the seven Developer tools pages in four languages and the
Atlas post), 2,178 visits, 16:59–17:20. The four people-team URLs were crawled again at 17:50 after fix 5.
Comparison script `recrawl-final/compare-final.py` (WP14's `compare.py`, same checks), result `compare.json`,
`new-findings.json`.

| Check (a page counts once, whichever width) | WP14 | Final | Final, on the 1,060 earlier URLs |
|---|---:|---:|---:|
| 2b skill finder English | 2 | 0 | 0 |
| 5 links to `fileadmin-public.zip` (until the export) | 4 | 4 | 4 |
| 6 broken "View profile" links | 0 | 0 (4 before fix 5) | 0 |
| 8 axe color-contrast | 9 | 0 | 0 |
| 8 axe definition-list / dlitem | 4 / 4 | 0 / 0 | 0 / 0 |
| 8 axe nested-interactive | 9 | 0 | 0 |
| 8 axe target-size | 4 | 0 | 0 |
| 8 heading h1 → h3 | 3 | 3 | 3 |
| 8 heading h2 → h5 | 4 | 4 | 4 |
| 10 CSP inline style (report-only) | 471 | 470 | 469 |
| 10 CSP inline script (report-only) | 89 | 88 | 88 |
| **Pages without any finding** | **568 of 1,060** | **611 of 1,089** | **583 of 1,060** |
| **… ignoring the CSP notes** | **1,021** | **1,078** | **1,049** |

**New since the last crawl:** one finding on one page. `/14/european-civilization-atlas-…` has a report-only CSP note
for an inline `<style>` element: the post is new, and 25 of the 29 v14 blog pages carry the same note (open point 10
of WP14, inline styles under an enforced CSP). The four "View profile" findings the first pass showed are fixed (fix 5).

**Links** (`links.py`, `link-issues.json`): the same 16 entries as WP14 (the four WorkOS sign-in redirects to
`api.workos.com`, which differ only by their random `code_challenge`, and the known ones); missing fragments 131 → 117,
none new. **Language** (`lang.py`, `lang-issues.json`): 238 new entries, all on the new Developer tools pages: titles
of the sources they cite, kept in their original language (and four where such a title is followed by the localised
access date, e.g. "Unsloth: Inkling, how to run locally, gelesen am 5. Dezember 2026"); none on an earlier URL, 58
earlier entries gone.

## Source files changed (uncommitted)

| File | Change |
|---|---|
| `packages/site_package/Classes/Command/SeedPoppyCommand.php` | `redirects()` skips rows that already hold the wanted values and returns when nothing is left (fix 1) |
| `packages/site_package/Resources/Private/Data/Translations/desiderio/de.json`, `zh.json`, `hu.json` | one entry each: page 1253's text with the seed table (fix 2). The other added lines in these files are the film workers' |
| `Tests/E2E/rte-editing-parity.spec.js` | `EDITOR_AFFORDANCE` (caption frame) and the element looked up instead of `216114` (fix 3) |
| `Tests/E2E/support/rte-scratch.mjs` | new `rteCombinationsElement()`; `createScratch()` uses it |
| `Tests/E2E/support/rte-roundtrip.mjs` | `roundTripTexts()` uses it |
| `packages/desiderio/Classes/Seeding/StyleguideFixtureResolver.php` (Desiderio clone, branch `overhaul/2026-12`) | Link objects in collection items encoded as typolinks (fix 5) |

## What is still not as the sources describe

- **Stale payload values, not applied:** `blog-classico/translations-en.payload.json` and `translations-zh.payload.json`
  would set `backend_layout` of pages 1514–1517 to `pagets__DesiderioBlog`, the identifier from before Desiderio split
  the blog template into Classic and Modern; it no longer exists (168 pages use `…Classic`). Today's changes to these
  payloads are in the database. The payloads need `pagets__DesiderioBlogClassic`.
- **Astryx theme overview, German description (page 1349):** the translation memory (what the documented Astryx
  translation step writes) gives "Alle 25 Themes nebeneinander, jede Karte in ihrem eigenen Theme."; the October repair
  payload `astryx-themes/translations-de.payload.json` has a different sentence. The database has the memory's text;
  one of the two sources should give way.
- **Translated feature pages show a visible page title:** `/de|zh|hu/features/blog` and `/features/records-list` render
  their page title as a visible h1, the English pages as sr-only. The translations carry `tx_desiderio_h1_sronly = 0`;
  the reseed's translation step does not copy it (`desiderio:theme:sync-translations` would, but no reseed step runs
  it), and `restore-feature-headings` only touches the default language. Whether it was so before the reseed was not
  checked; one h1 per page either way.
- **Solr:** one item of the blog site (root 15) fails to index, as in WP14.
- **Styleguide seed warning:** the link target "terms" does not exist below 505, so those links point to the
  Desiderio repository.
- **`fileadmin-public.zip`:** four dead links until the planning thread runs the snapshot export (expected).
- **`seed-poppy` on an empty database:** see the limit under fix 1.
- **Film fixtures:** `films:seed` (steps 6, Y02, Z02) read `Fixtures/Films/` as the film workers had it at 14:40,
  16:27 and 17:22 (their work in progress, uncommitted). The films on the pages are the 17:22 state; the five changed
  skills films are translated (W04). A later change of theirs needs `films:seed` and a page-limited translation again.
- **No test for fix 5:** Desiderio has no unit test for Link objects in styleguide collection items yet.
- **`rte-parity-measure.mjs`** keeps `216114` as the default of its manual positional argument.
