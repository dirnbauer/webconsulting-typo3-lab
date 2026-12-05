# WP16: skill fixes from the film runs

Written 2026-12-05 by the implementation worker (Claude Code, Opus 5.5). Sources: the findings in
`films-f1-skill-runs.md` and `films-f2-skill-runs.md` (incl. section 9), the footage `raw/` folders and
the seven patches in `~/projects/film-runs/skill-patches/`. Nothing was pushed, tagged, released,
filed or sent. In the lab only this file was added; the lab's DDEV project was not touched.

## Where the work is

| What | Where | Branch | Commits |
|---|---|---|---|
| Skills (`github.com/dirnbauer/typo3-skills`, from `c158583`) | `~/projects/skill-fixes/typo3-skills` | `fixes-2026-12` | 21, `0a703bb`..`6095a84` |
| Records List Types (`github.com/dirnbauer/typo3-records-list-types`, from `a4d45ae` = 2.0.3) | `packages/records_list_types` (lab-ignored, not linked) | `fixes-2026-12` | 5, `ae79eb0`..`882f1c1` |
| Note for the film workers | `~/projects/skill-fixes/READY.md` | | |
| Transcripts and probes of this work | `~/projects/skill-fixes/evidence/` | | |

Scratch projects (all removed, `ddev list` shows none, their volumes deleted): `skillfix-ddev`
(typo3-ddev), `skillfix-upgrade` (13.4.40 → 14.3.12), `skillfix-rlt` (Records List Types, Editor group,
Content Blocks, site conformance). Never more than two ran at once. Other work ran in Composer
projects, a local fixture server and `php:8.4-cli`/`php:8.5-cli` containers.

**Rule of the skills repository that shapes every vendored fix.** 20 skills are vendored
(Netresearch and others); `vendor-lock.json` pins their bytes and `check_attribution_guardrails.py`
fails on any change. Their fixes therefore live in the webconsulting overlay
(`references/webconsulting-additions.md`) plus new `webconsulting-*` scripts next to the untouched
upstream files. The second worker's patches edit the vendored files directly; applied as they are,
they would fail the repository's gate. Each was read, tested and carried over in overlay form.

## Per skill

"Proof" means: the failure reproduced from the shipped state, then the fixed step run again from a
clean start.

| Skill | Finding (source) | What was wrong | Fix | Proof |
|---|---|---|---|---|
| `typo3-ddev` (vendored) | F2: `install-v14` failed 7 times | Templates: `no_project_mount` under Mutagen; `install-*` outside `commands/web`; no v14 folder (root-owned volume); `t3/cms ^14` and Introduction Package have no 14.x; `setup`/`configuration:set`/Camino import need install, lowlevel, impexp; no `set -e` ("complete", exit 0) | `scripts/webconsulting-fix-ddev-v14.sh` (idempotent, `--check`), `assets/webconsulting/install-v14`. Improved over the patch: 14.3's `setup` ignores `--create-site` once Camino is installed ("no effect, when distributions are already active"), so the dead site-set branch is gone; ends with HTTP checks | Shipped: failures 1–4 reproduced on DDEV 1.25.4. Clean start: `--check` lists 13 repairs, fix, `ddev start`, `ddev install-v14` exit 0 in 39 s, 14.3.12, `/typo3/login` 200, `/camino/` 200; a forced Composer failure exits 2 |
| `typo3-upgrade-run` | F2: scanner adapter crashes on 14.3.12 | `UpgradeController::$matchers` moved to `MatcherRegistry`, visitors to `Php\Visitor\` | Resolve whichever exists. The first patch (in the report's raw diff) would have broken 13.4; the later patch file was fine. Added: the `configurePlugin()` Core false positive is marked `FALSE+` (counted apart, only while the installed Extbase signature proves it) | Shipped: `ReflectionException` on 14.3.12. Fixed: 14.3.12 and 13.4.40 fixtures, 23 matchers, 1 strong (TSFE), 1 weak, 1 `FALSE+` |
| `typo3-upgrade-run`, `typo3-upgrade-migration` | F2: `extension:setup` on a 13.4 DB; rollback under Mutagen; no rung-14 command | Core 14.3.12 logs in the CLI user before migrating (`user_settings`); rollback lacked syncs and `vendor/` rebuild | Constraints and known-problems name the workaround and the version; rollback and the `rung-14` node give the sequence | Reproduced on a fresh 13.4.40 base distribution → 14.3.12: exit 255. Workaround: typo3-console 9.0.2 `database:updateschema '*.add,*.change'` (2 tables, 260 fields), `extension:setup`, wizards to "No wizards available", `/` and `/typo3/login` 200. Mutagen part: from F2's transcripts (`11`, `11b`, `11c`), **not** reproduced here |
| `typo3-upgrade-run` | F2: 7 unstable captures on an audio page | Harness paused and hid `<video>` only | Pause `<audio>`, hide its paint with `visibility` (box and height stay; `controls=false` would collapse it); report counts; unit test. `visual-regression.md` now says a harness repair after the environment seal needs an owner reseal | Local fixture, 6 captures with varying load timing: shipped 2 distinct screenshots, fixed 1; audio box 54 px, page height unchanged |
| `typo3-rector` | F2: deprecated set; single rules; 12.4 tool project | `LevelSetList::UP_TO_PHP_84` deprecated in Rector 2.9; single typo3-rector rules need `config/config.php`; Composer 2.9+ blocks all 12.4 releases | `withPhpSets(php84: true)`; import note; `composer config policy.advisories.block false` for the tool project only | Rector 2.9.3 / typo3-rector 3.18.0: shipped config warns on every run, fixed config same two rules, no warning. Single rule without import: "No service found for FilesystemInterface"; with it: applied. Composer 2.11.3: 12.4 refused by 33 advisories, resolves with the setting |
| `typo3-typoscript-ref` (vendored) | F2: `--update` needs a logged-in `gh` | `fetch-docs.sh` uses `gh api` only and reports "Update complete." after every source failed | `scripts/webconsulting-update-docs.sh`: unchanged with a logged-in `gh`; otherwise a `gh` stand-in answers the two API calls from anonymous sparse clones (no upstream logic duplicated); checks the cache per source | Shipped without login: 0 pages, exit 0. Fixed without login: 168/87/183/5 pages in 29 s, exit 0, `lookup.sh "page title"` finds `pageTitle`, `pageTitleFirst`, `noPageTitle`. 2 ViewHelper pages map to one cache file (upstream, with or without `gh`) |
| `typo3-conformance` (vendored) | F2: GNU-only tools, false counts | `grep -P`, GNU `sed -i … a`; "old array()" counted `is_array(`/`in_array(`; "ext_emconf.php required for TER"; "passes PHPStan level 10" without running it. **Found here**: the written report sums other parts than the console | `scripts/webconsulting-check-conformance.sh` runs upstream from a temp copy with `webconsulting-portable.patch` (the worker's patch plus the report total) | Powermail Studio copy: shipped macOS 31 tool errors, exit 1; Linux console 68, report 58. Fixed: 74/100 on macOS and in `php:8.4-cli`, console and report equal, 0 tool errors; all 37 "array()" hits were `in_array(`/`is_array(` |
| `typo3-docs` (vendored) | F2: interlink shortcode | Template fills the extension key | Overlay: use the Composer name | `render-guides` (current image): key → the renderer's warning; Composer name → 0 warnings |
| `typo3-v14-reference` | F2: module labels | Example used an `LLL:` file without saying 14.3 then reads `mlang_*` keys | Domain form (`my_ext.modules.<name>`, keys `title`/`description`/`short_description`) and a table of both forms | Checked against `BaseModule::createFromConfiguration()` and `TranslationDomainMapper` in 14.3.12 source; the live check is F2's screenshot, not repeated here |
| `typo3-records-list-types` | F1: Timeline missing; `descriptionField` no effect | See next section: instruction gap (package order) and extension defect | Sitepackage `require`s the extension; `allowed := addToList(...)`; cache flush and resolved-TSconfig check; `descriptionField` status per release | Scratch 14.3.12 with the film's own site package: menu List/Grid/Compact/Teaser, `displayMode=timeline` falls back (= F1). Per the new instruction: Timeline listed and rendered (7 timeline elements) |
| `typo3-visual-editor`, `typo3-backend-rights` | F1: Core "Editor" group | `setup:begroups:default` groups: no `web_edit`, `workspace_perms = 0` | Visual Editor step 1 points to `typo3-backend-rights`; rights skill names the Core groups incomplete | 14.3.12 + Workspaces + Visual Editor 1.12.0, non-admin in "Editor": empty module menu, "No module access" for Edit. Live bit: Layout, Records, Media. Plus `web_edit`: Edit opens |
| `typo3-content-blocks` | F1: public resource error; label precedence | New extension's `Resources/Public` not in Composer's package artifact; kickstart `labels.xlf` description wins | `composer dump-autoload` in the kickstart section and troubleshooting; label rule | Content Blocks 2.4.10: Page module 500 "… is not a public resource". `asset:publish` alone: still 500 (so F1's note was half right). `composer dump-autoload` alone, second clean extension: fixed. Wizard description: `labels.xlf` placeholder until the trans-unit is removed, then `config.yaml`'s text |
| `typo3-ckeditor5` (vendored) | F1: same error for the RTE plugin | Same mechanism | Overlay line | By mechanism (reproduced for Content Blocks); F1's transcript shows the RTE case |
| `typo3-shadcn-content-elements` | F1: no colour check; entity matches | Audit had no colour check; reference regex matched `&#8211;` | `scripts/colour-literals.php` (standalone and in the audit, per element and summary); entity-safe ripgrep line; regression test | Desiderio `e0537cd9`: shipped regex 12 hits (all entities); audit now 244 elements, 0 literals, 227/27 as before. Test: entities, link targets, ID selectors, tokens → 0; raw colours found with file and line |
| `typo3-wcag22-aa-agentic` | F1: four defects | `0 \|\| 10`; no time budget; status sentence; example methods claim a manual check | `0` opens nothing; dynamic states stop at a budget and record it; `testTimeoutMs`/`A11Y_TEST_TIMEOUT_MS`; sentence; example lists performed methods only | Local fixture: shipped `0` → 5 states scanned; fixed 0. 4 s timeout: shipped test failed, custom checks lost; fixed passed with 3 states and `stoppedEarly`. Statement: shipped "**teilweise vereinbar** mit … vereinbar" + manual method; fixed once, no manual claim |
| `typo3-site-conformance` (vendored) | F1: gate vs score | The checker scores any directory | `scripts/webconsulting-check-site.sh`: exit 3 = N/A; `--score-anyway` labels the score | DDEV scratch without Compose: checker 42 %; wrapper N/A exit 3; with `compose.yaml` it scores |
| `typo3-fractor` | F2: `CodeFormatRule` noise | Every parsed file is re-printed; the rule is virtual, no class to skip | Scope paths; skip globs ending in `/*` | Fractor 1.1.0 fixture: Solr `schema.xml` changed by `CodeFormatRule` only; `*/Resources/Private/Solr/*` removes it, a pattern ending in `/` below `*` does not |
| `typo3-project-upgrade` (vendored), `typo3-batch` | F2: `DELETE FROM sys_template`; Rector import | Overlay already rejected blanket deletion; batch had no import note | The proven `UPDATE … include_static_file = ''` step; import line | From F2's transcript `16` (constant kept, all probes 200); no new run |

Every owned skill fixed here got proposed behaviour evals from the films' real asks (SKILL-SPEC S11):
16 cases in 11 skills (`typo3-batch`, changed by one pointer line, got none), all `proposed`; they need the owner's review signature.

## Records List Types

**Timeline not in the View menu: the skill's instructions, plus a latent extension defect.** The
extension's own global `Configuration/page.tsconfig` sets `viewMode.allowed = list,grid,compact,teaser`,
`default = list` and `gridView.cols = 4`. Global Page TSconfig of packages is merged in package order;
the film's site package did not require the extension, so on a fresh install it loaded first and the
extension's values won: resolved `allowed` without `timeline`, `default` list, `cols` 4, exactly the
film's menu. With the dependency the Timeline appears and renders with 2.0.3 unchanged. The film run
also reported that the CLI resolved `timeline` into `allowed`; that was **not** reproduced. TSconfig is
cached in the Production context (a file change showed in neither CLI nor backend until
`cache:flush`), so a stale state at that moment is possible; I cannot prove which.

I first removed `allowed`/`default`/`cols` from the extension's TSconfig, then reverted it: Records
List Examples appends its six types with `allowed := addToList(...)` to that default list, so removing
it would have dropped List/Grid/Compact/Teaser for its users. The fix stays in the instructions (skill
and extension docs). While reading the code I found a real extension defect: `ViewModeResolver`
cached the first page's view modes for the whole request, so a page-scoped custom type (the skill's
own "Page-Scoped Views" example) could vanish; now cached per page.

**`descriptionField` had no visible effect: an extension defect.** `RecordGridDataProvider` filled
`record.description`, but `Card.html` never rendered it; the Teaser view and custom `teaser` columns
used a fixed field list. Now the card shows it (three lines, above the field rows, not repeated as a
field row) and the `teaser` column resolves to the configured field first.

**Also fixed for the release**: two PHPStan errors present on unchanged 2.0.3 with today's 14.3.12
(`$moduleData` is now `?ModuleData`), so CI would have failed.

**Tests and proof.** New: 1 unit (template contract), 6 functional (4 column resolver, per-page cache,
`addToList` with a new fixture page). PHP 8.4: composer validate ok, lint ok, cgl 0 of 57 files,
PHPStan no errors, unit 146/146 (3,842 assertions), functional 105/105; PHP 8.5: unit 146, functional
105. Baseline before: unit 145, functional 99. Documentation renders with 0 warnings. Live, scratch
14.3.12 with the film's TSconfig and news: shipped cards show title and ID only; fixed cards show the
teaser; Timeline listed and rendered with the dependency and `addToList`; Teaser view fine.

**Release 2.0.4 prepared** in the places 2.0.3 changed (`composer.json` `extra.typo3/cms.version`,
`Documentation/guides.xml` release, `CHANGELOG.md` "unreleased"); constraints unchanged. Not tagged.

## Checks of the skills repository

| Check | Result |
|---|---|
| `./scripts/check.sh` (full, incl. harness) | 8 of 8 passed, exit 0 (baseline before the work: 8 of 8) |
| collection tooling tests | 45 passed (incl. the new colour-literal tests) |
| harness unit + e2e (`npm test`) | 642 of 642 passed, 0 skipped (incl. the new audio test) |
| trigger evals (lexical, fail-under 1.0) | 274 cases: reviewed 37/37, proposed 236/236 |
| eval structure | 41 owned skills, ≥ 6 cases each; 524 cases in total, 16 of them new |
| attribution guardrails | pinned upstream bytes unchanged |
| `./install.sh --generate-only` | 61 skills, catalogs regenerated (`582edba`) |
| `node scripts/skill_doctor.mjs` | 1 `inspect-owned` finding, the same as before (`thermo-nuclear-code-quality-review`) |
| new shell scripts | `bash -n` clean; no GNU-only options; run on macOS (bash 3.2 paths) and, for conformance, in Linux |

**Release prepared: 1.1.0.** The repository had no tags and no changelog; versions lived only in
`gemini-extension.json` (and its generator) and `.codex-plugin/plugin.json`, all 1.0.0. They are 1.1.0
now, and a root `CHANGELOG.md` lists the fixes (`785f276`, eval line updated in `6095a84`). Not tagged, not pushed.

## Findings that were wrong or need a correction

- F1 "`asset:publish`" for the public-resource error: `asset:publish` alone does not repair it;
  `composer dump-autoload` does (and alone).
- F1 Records List Types "TSconfig resolves on the CLI": not reproducible; with the film's site
  package the resolved `allowed` lacks `timeline`. The cause is package order (see above).
- F1 #7 `typo3-design-system-page` (cannot run unattended): by design; the description says the user
  creates the page. Not a defect.
- F1 #8 `typo3-scheduler-jobs` ("repair" only after a v13 upgrade): the skill already says so
  (description and the rule on empty `tasktype`). Not a defect.
- F2 `typo3-core-contributions` (no Change-Id/Resolves flow without a Forge number): the hook and
  validator refusing `Resolves:` without a number is correct. Not a defect.
- F2 `typo3-initial-release` vs `typo3-conformance` on `ext_emconf.php`: `typo3-initial-release` is
  right; the conformance message is corrected in the overlay patch.
- F2's first scanner diff (in `raw/32`) would break 13.4; the later patch file was correct.
- F2 `typo3-upgrade-run` "a repair after the seal needs an owner re-seal, not said": the command table
  already listed `env-fingerprint --reseal`; the run-order section now says it where it matters.
- F2's patches edit vendored files and would fail the repository's own gate (see above).

## Core defects (workaround only, nothing filed)

- Extension Scanner, 13.4 and 14.3 (checked 13.4.40, 14.3.12): `configurePlugin()` with 3–4 arguments
  reported strong although `$pluginType` is optional since #105538 (`typo3-upgrade-run`
  known-problems; adapter `FALSE+`). Also seen: the `'list_type'` value check is configured for an
  instance call (`->configurePlugin`) and does not match the static call; not acted on.
- `extension:setup` of 14.3.12 on a 13.4 database: `user_settings` (constraints and known-problems,
  with the schema-first order).

## Arrived too late

Nothing. All seven patches were in `~/projects/film-runs/skill-patches/` at 15:11; checked again at
16:01, no new file. All seven were processed.

## What the owner has to decide

1. **Records List Types 2.0.4 and Records List Examples.** Examples 2.0.3 requires
   `webconsulting/records-list-types` `2.0.3` exactly, so 2.0.4 cannot be installed next to it until
   Examples gets a paired 2.0.4 (another repository; not touched).
2. **The skills release 1.1.0 and the new root `CHANGELOG.md`** (a new convention for this repository).
3. **Sign the 16 proposed evals** (only a person may mark them reviewed).
4. **Upstream.** The overlay fixes for Netresearch skills (ddev, conformance, typoscript-ref, docs,
   site-conformance) stay local; the repository rules forbid posting upstream without a decision.
5. **Core**: whether to file the two Core issues (the scanner patch and Forge text exist in F2's footage).
6. **Out of scope, left as is**: `typo3-ddev`'s `install-v11`..`v13` still lack `set -e`; the vendored
   `php-modernization`, `typo3-extension-upgrade` and `typo3-conformance` references still show
   `LevelSetList::UP_TO_PHP_*` in their examples.
7. **Not re-run here**: the v14 module-label fix live (source-checked only), the Mutagen rollback
   (F2's evidence), the CKEditor case (same mechanism as Content Blocks), the `sys_template` step (F2's
   evidence).

## Round 2 (2026-12-05, evening): defects found by the film re-runs, and two owner decisions

Same rules as before: commits only on `fixes-2026-12` in the three clones, nothing pushed, tagged
or filed, scratch projects only (`skillfix-ddev` again, removed with its volumes; `ddev list` shows
no `skillfix-*`). The lab's DDEV project was not touched; in the lab only this section was added and
the Records List Examples clone was created in the ignored `packages/records_list_examples`.

| Item | Cause | Fix | Proof |
|---|---|---|---|
| `typo3-conformance` wrapper fails with `powermail_studio` from the parent folder (F4 round 3, `footage/skills-testing-quality/raw/f4/76-conformance-released.txt`) | Upstream `check-conformance.sh` builds the report path from its argument and then `cd`s into that folder; the 1.1.0 wrapper passed the relative path on. The upstream script has the same defect | Wrapper resolves the folder to an absolute path, exits 2 on a missing folder, no longer `exec`s (its temp copy is now removed) — `d67efd4` | Shipped: "No such file or directory", exit 1, for both wrapper and upstream script. Fixed: bare name, `./x`, `../x` from a sibling, absolute from `/`, `.`, no argument, a path with spaces: exit 0 and one report each. New test (3 cases) fails 3/3 on the 1.1.0 wrapper, passes 3/3 now |
| `typo3-rector`: `withPhpSets()` without arguments applied `array_any` to a `^8.2` package (F4, `footage/skills-code-migration/`) | Rector reads `composer.json` of the **working directory** for `withPhpSets()` and its feature version (Rector 2.9.3, `ComposerJsonPhpVersionResolver`/`PhpVersionProvider` use `getcwd()`; the documentation names `composer.json` `require.php` as the recommended source). My 1.1.0 note claimed the extension's `require.php` was used — wrong | Run Rector from the extension's folder with a config that sets no PHP version (`withPaths([getcwd()])`, `withPhpSets()`), never `withPhpVersion()`/`phpXX` for a reusable extension — `c1c8e71`; `typo3-batch`: one run per extension when PHP floors differ — `8ff3449` | Tool project `^8.4`, extension `^8.2`: from the tool project both the 1.1.0 config and `withPhpSets()` apply `ForeachToArrayAnyRector`; from the extension's folder it is not applied while the 7.4 and TYPO3 rules are; with the extension at `^8.4` it applies again. Works with and without `--autoload-file` |
| Records List Examples pins Types `2.0.3` (owner decision: prepare the paired release) | Since 2.0.2 every Examples release requires the exactly matching Types version; a unit test enforces `extra.typo3/cms.version` = the Types constraint | Clone `github.com/dirnbauer/typo3-records-list-examples` (URL from the lab's `composer.lock`, as before instead of running Composer in the busy lab) into `packages/records_list_examples`, branch `fixes-2026-12`, commit `28e7d5f`: requires Types `2.0.4`, version 2.0.4 in `composer.json`, `guides.xml`, manual, README and the stylesheet cache keys, CHANGELOG "unreleased" — the same files as its 2.0.3 release | Against Types 2.0.4 from my clone (path repository): composer validate (only the intended exact-pin warning), lint, cgl 0 of 9, PHPStan clean, unit 46/46, functional 14/14 (every example view renders through the Records module) on PHP 8.4; unit 46 and functional 14 on 8.5; manual renders with 0 warnings. Its `allowed := addToList(...)` TSconfig needed no change |
| `typo3-ddev`: `install-v11`..`v13` report success after a failed step (owner decision) | Same cause as `install-v14` (no `set -e`); v11/v12 additionally fail at Composer for another reason: Packagist advisories block every free 11.5 and 12.4 release | The repair script adds `set -euo pipefail` to `install-v11`..`v13` and `install-all` — `f62c789`; the overlay documents the explicit local opt-in (`composer config policy.advisories.block false` in that throwaway install only) | As shipped: v13 13.4.40, exit 0, `/typo3/` 200; v12 and v11 "complete", exit 0, `/typo3/` 404. Repaired: v13 unchanged (exit 0, 200); v12 and v11 exit 1 at Composer. With the opt-in, v12 installs 12.4.45, exit 0, `/typo3/` 200; v11 with the opt-in not tried (it also calls `typo3cms`). `install-v14` re-run after the change: exit 0, both URLs 200 |

**Checks.** Skills repository, full gate: 8 of 8, exit 0; collection tests 48 (3 new); harness 642 of
642; trigger evals 274 (reviewed 37/37, proposed 236/236); 525 eval cases (1 new, `typo3-rector`);
skill-doctor unchanged (1 pre-existing `inspect-owned`). Records List Types (unchanged this round,
re-run): composer, lint, cgl 0 of 57, PHPStan clean, unit 146, functional 105 on PHP 8.4. Records
List Examples: as in the table.

**Commits this round.** Skills: `d67efd4`, `c1c8e71`, `8ff3449`, `f62c789`, `a78913a` (changelog,
the Types/Examples pairing note in the custom-views guide, catalogs). Records List Examples:
`28e7d5f`. Records List Types: none.

**Left open.** Releasing Types 2.0.4 and Examples 2.0.4 together (tags, Packagist/TER are the
owner's); `install-v11` with the advisory opt-in untested; the vendored references that still show
`LevelSetList::UP_TO_PHP_*` (item 6 above) are unchanged.
