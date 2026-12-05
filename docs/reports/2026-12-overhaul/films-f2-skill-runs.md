# Films F2: the real runs behind six skill films

Written 2026-12-05 by the film worker F2 (Claude Code, Opus 5.5), step 2 of the film remake
(`docs/plans/2026-12-05-film-remake.md`, section 3): runs and footage for `skills-code-migration`,
`skills-proven-site-upgrade`, `skills-upgrade-planning`, `skills-release-open-source`,
`skills-testing-quality` and `skills-v14-development`. No film specification was written and nothing
was rendered, voiced or paid for. Nothing was committed, pushed, tagged or sent anywhere; commits
exist only inside scratch clones under `~/projects/film-runs/`.

Skills: `github.com/dirnbauer/typo3-skills` at `c158583` (2026-11-05), cloned over HTTPS into
`~/projects/film-runs/_skills-f2/typo3-skills`.

## How to read this

- **Evidence** per film: `packages/site_package/Build/Film/footage/<film>/` with `raw/` (transcripts,
  diffs, code, exactly as the run printed them; home path, user name, real name and mail masked by
  `~/projects/film-runs/_skills-f2/scrub.py`), `build.py` (turns raw output into answer pages; it only
  chooses lines, my annotations start with `#`), `pages/*.html`, `png/*.png` (1920 × 1080, light) and
  `manifest.json` (per beat: ask, skill, where, commands, numbers, pictures with `focus`).
  The layout and the two shared tools are F1's (`footage/_tools/evidence.py`, `capture.mjs`), used
  unchanged, so both halves look the same. Screenshots of running scratch sites were taken with
  `~/projects/film-runs/_skills-f2/capture/site-shots.mjs` and carry their measured focus in the
  manifest. Rebuild: `python3 -I footage/<film>/build.py && node footage/_tools/capture.mjs --film=<film>`.
- **Lines**: for every beat the old line from section 4 of the plan, the run's value and, where needed,
  a new line (same length or shorter). A changed ask is listed too: the ask is typed on screen.
- One quirk of the shared `terminal()` helper: a focus that ends before the last line pulls the next
  line onto the same row. My builders insert an empty line after such a focus; F0/F1 may want to fix
  the helper instead.

## 1. `skills-code-migration`

Where: a clone of `in2code-de/powermail_cond` at the public commit `197bead` ("Made v12 compatible",
2023-04-13), `~/projects/film-runs/skills-code-migration/`; tools in separate Composer projects
(TYPO3 12.4.45 for Rector and Fractor, 14.3.12 for the Extension Scanner and PHPStan); a scratch
monorepo of seven public extensions at v12-era releases for the batch (news 11.4.3, powermail 12.6.1,
femanager 7.4.1, solr 12.0.6, container 2.3.6, staticfilecache 15.0.1, powermail_cond 197bead).
The lab's in2code token was neither used nor read. No DDEV project.

| # | Ask | Real result | Evidence |
|---|---|---|---|
| 1 | — | title over beat 2's picture | `png/b2-rector.png` |
| 2 | Fix the deprecated PHP calls in Classes. | Rector 2.9.3 / typo3-rector 3.18.0, `UP_TO_TYPO3_14`: dry run 11 files (12 rules), apply, dry run 1 file (the upgrade wizard the first pass generated, its v14 namespace), apply, **"[OK] Rector is done!"**; 13 files changed | `raw/02-07` |
| 3 | Rector left every YAML and TypoScript file alone. | powermail_cond itself: 2 XLIFF files only, its TypoScript needed nothing. femanager: 7 files (TypoScript `external = 1` → `URI:`, FlexForm `TCEforms` removed, XLIFF), a second pass 1 more FlexForm file, then "Fractor is done!" | `raw/08-16` |
| 4 | Make this extension work with TYPO3 14. | Extension Scanner (14.3.12): 6 strong + 2 weak → 5 strong after Rector → 1 strong after the hand fixes (no TSFE, FormEngine constructor, PHP 8.4 nullables); the 1 left is a Core false positive (beat 4 of the release film). PHPStan level 5: 12 errors → 0. The repository's own checks (lint, php-cs-fixer, TypoScript lint) green. **TYPO3 14 cannot be installed**: `in2code/powermail` has no public release for 14 | `raw/30-39` |
| 5 | Apply this change to all our extensions. | typo3-batch: 7 extensions inventoried, 5 register plugins, news already as content elements, **4 commits** of 2 files each (plugin registration + list_type upgrade wizard), `php -l` clean | `raw/20-23` |

| # | Old line | New line | Why |
|---|---|---|---|
| 1 | Forty extensions and one deprecated API: your coding agent migrates them to TYPO3 version 14 in steps you can review. | Seven extensions and one removed API: your coding agent moves them to TYPO3 version 14 in steps you can review. | the run had 7 |
| 2 | Rector fixes deprecated PHP: dry run, read the diff, apply, and run again until it reports nothing left. | unchanged | two passes, then "Rector is done" |
| 3 | Fractor does the same for what Rector does not read: TypoScript, FlexForms, Fluid and YAML. | Fractor does the same for what Rector does not read: TypoScript, FlexForms, language files. | no Fluid or YAML change happened; the picture shows TypoScript and a FlexForm |
| 4 | For one extension the agent runs the Extension Scanner, Rector, Fractor and PHPStan, and treats a failing commit hook as a check to fix. | For one extension it runs the Extension Scanner, Rector, Fractor and PHPStan, and says plainly what still blocks version 14. | powermail_cond has no commit hook (only CI); v14 is blocked by powermail |
| 5 | For many extensions it applies one change in small batches, so no commit is too large to review. | unchanged | 4 commits, 2 files each |

Ask changed: none (beat 3's ask stays; the answer is femanager, one of the extensions of beat 5).

Findings on the skills:
- `typo3-rector` SKILL.md's config uses `LevelSetList::UP_TO_PHP_84`; Rector 2.9 prints a deprecation
  warning for it and asks for `withPhpSets()`. The first attempt with the skill's config is kept in
  `~/projects/film-runs/skills-code-migration/evidence/first-attempt-with-deprecated-set/` (same result, plus the warning).
- `typo3-upgrade-run/scripts/extension-scanner.php` crashes on TYPO3 14.3.12: `UpgradeController::$matchers`
  moved to `ExtensionScanner\Php\MatcherRegistry`, the visitors to `Php\Visitor\`. Fix: `raw/32-extension-scanner-fix.diff`.
- `typo3-fractor`: its default `CodeFormatRule` reformats every XML file it sees, 369 of 372 changes in
  the monorepo (Solr's schema files included). The skill should say to scope the paths.
- `typo3-rector`'s batch use needs `config/config.php` of typo3-rector imported when single rules are
  configured (`No service found for FilesystemInterface` otherwise).
- TYPO3 12.4 is completely blocked by Packagist security advisories (ELTS); the tool project needed
  `policy.advisories.block: false`. Worth one line in `typo3-rector`.

## 2. `skills-v14-development`

Where: a scratch extension `film_v14_demo` with `.ddev` from the `typo3-ddev` skill's templates,
scratch DDEV project `film-skills-v14-development` (TYPO3 14.3.12 in `/var/www/html/v14`).

| # | Ask | Real result | Evidence |
|---|---|---|---|
| 1 | — | title over beat 2's picture | `png/b2-controller.png` |
| 2 | Write a backend controller. | `RecentPagesController` (`#[AsController]`, ModuleTemplateFactory, QueryBuilder with a named parameter, PageRenderer); every API grepped in the installed 14.3.12 source first; module label fixed to v14's domain syntax after the first screenshot showed the raw `LLL:` key | `raw/51`, `raw/code/` |
| 3 | Which TypoScript key sets the page title? | The skill's lookup found **nothing**: its cache can only be filled with an authenticated GitHub CLI (`gh api`), not logged in here. Its recipe shows `pageTitleFirst`/`pageTitleSeparator`; the installed source shows the five `config` keys (`pageTitleProviders`, `noPageTitle`, `pageTitleSeparator`, `pageTitleFirst`) | `raw/52`, `raw/53` |
| 4 | Build this module's list as a Web Component. | `<film-page-filter>`, a Lit element in light DOM (backend styles apply), loaded through `JavaScriptModules.php`; screenshot of the running backend, 10 rows, 6 after "elements" | `png/b4-module*.png` |
| 5 | Start a TYPO3 14 for this. | clean run: `ddev start` 17 s, `ddev install-v14` 94 s, `/typo3/login` 200, Camino 200, TYPO3 14.3.12. **As shipped the skill failed 7 times**; 6 fixes to its templates | `raw/49*`, `raw/55`, `raw/code/ddev-template-fixes.diff` |

| # | Old line | New line | Why |
|---|---|---|---|
| 2 | They check an API against the installed version 14 source before they use it: controllers, events, TCA, QueryBuilder. | They check every API against the installed version 14 source before they use it: a controller, its template, a query. | no event or TCA was written |
| 3 | TypoScript, TSconfig and Fluid are looked up locally, for the version you run. | (owner decides, see the end) Either keep it after `gh auth login` and a re-run, or: "TypoScript keys are checked in the code of the version you run, not remembered." | the lookup returned no result |
| 4 | Backend modules are built as Web Components with Lit, instead of jQuery-era scripts. | unchanged | the module's list is a Lit element |
| 5 | And the agent starts TYPO3 in DDEV, so every other skill can check its work on a running site. | unchanged, **if** the six template fixes go into the skill first | as shipped, `install-v14` does not install TYPO3 14 |

Asks changed: beat 4 "Rebuild this module without jQuery." → "Build this module's list as a Web Component." (there was no jQuery module to rebuild).

Findings on `typo3-ddev` (all reproduced, transcripts `raw/49` to `49g`):
1. `no_project_mount: true` fails under Mutagen, DDEV's default on macOS ("Mutagen Docker volume is not mounted"); needs `performance_mode: none`.
2. `install-*` commands sit in `.ddev/commands/`; DDEV only reads `commands/web|host|db` ("unknown command install-v14").
3. The Dockerfile creates the v11–v13 folders but not v14: the v14 volume is root-owned, every write fails.
4. `install-v14` requires `t3/cms:^14` (no such release) and `typo3/cms-introduction` (no v14 release); it has no `set -e` and prints "installation complete" with exit 0 after every step failed.
5. With `typo3/minimal` instead, `typo3/cms-install` (for `setup`), `typo3/cms-lowlevel` (`configuration:set`) and `typo3/cms-impexp` (Camino's site import) are missing; `styleguide:generate` needs `--create`.
6. The site set it appends is `bootstrap-package/full`, which is not installed; Camino is (`typo3/theme-camino`).
Fixed version: `raw/code/install-v14.fixed`, diff `raw/code/ddev-template-fixes.diff`.

Also: reference 06 of `typo3-v14-reference` shows module labels as an `LLL:` file path without saying
that 14.3 then expects `mlang_tabs_tab`/`mlang_labels_*` keys; with the domain syntax
(`<ext>.modules.<name>`) the keys are `title`, `description`, `short_description`.

## 3. `skills-testing-quality`

Where: beats 2 and 3 on `film_v14_demo` (branch `film/testing-quality`) in the same scratch project,
Playwright 1.64.1; beats 4 and 5 on a clone of Powermail Studio at `7ca31e0` in
`~/projects/film-runs/skills-testing-quality/powermail_studio`, dependencies installed without
`in2code/powermail` (not public for 14; Powermail Studio's PHP does not reference powermail classes),
unit suite only.

| # | Ask | Real result | Evidence |
|---|---|---|---|
| 1 | — | title over beat 2's picture | `png/b2-red-green.png` |
| 2 | The filter forgets its value when I come back. | the test first: red (`Expected: "elements"`, `Received: ""`); fix: keep the query in the user's settings through TYPO3's `Persistent` storage; the same test green (1 passed, 3.7 s). The first wording ("when the module reloads") did **not** reproduce: that test passed before any fix | `raw/59-62`, `raw/code/` |
| 3 | Test the editor's journey. | 4 Playwright tests (menu entry, filter by pointer, filter by keyboard, the kept filter): 4 passed, 8.8 s. First run: 1 failed on my locator (the entry is a `menuitem`); kept | `raw/63a`, `raw/63` |
| 4 | Is this extension ready for TER? | `check-conformance.sh`: **68/100** (file structure 18/18, docs 10/10, coding 12/18, architecture 10/18, testing 8/16, baseline 10/10, practices 10/10); real findings: 16 `$GLOBALS` uses, 3 `makeInstance`, no `guides.xml`, no LICENSE. False: "37 old array()" (the script counts `is_array(`/`in_array(`), "ext_emconf.php required for TER" (contradicts `typo3-initial-release`), "all code passes PHPStan level 10" (only because there is no baseline file) | `raw/69`, `raw/70*` |
| 5 | Simplify this class. | `MetaProvider`: one TCA column lookup instead of four nested `Cast::map` chains (+24/−4); unit suite **131 tests, 459 assertions** before and after; PHPStan level 8: the same 1 error before and after (Desiderio not installed) | `raw/72-75` |

| # | Old line | New line | Why |
|---|---|---|---|
| 2 | A reported bug becomes a failing test first. Then comes the fix, and the test turns green. | unchanged | red, fix, green |
| 3 | Playwright journeys cover what a unit test cannot: clicking a filter, saving a link dialog, as visitor and as editor. | Playwright journeys cover what a unit test cannot: the menu, the filter by mouse and by keyboard. | no link dialog, no visitor journey, admin only |
| 4 | The extension is scored against TYPO3's standards, down to a version bump that left half the files behind. | The extension is scored against TYPO3's standards: sixty-eight of a hundred, every finding listed. | no version mismatch exists in Powermail Studio |
| 5 | And the code is simplified to what TYPO3 already provides, with proof that it behaves the same. | And the code is simplified, with proof: the same hundred and thirty-one tests pass. | the change is a helper, not a Core API |

Asks changed: beat 2 "Users report that the filter loses its value." → "The filter forgets its value when I come back." (no user reported it; the defect is real in the scratch module).

Findings: `typo3-conformance`'s scripts need GNU `grep -P` and `sed -i` and break on macOS (ran in a
Linux container); the three false claims above. Powermail Studio's `Build/phpunit/*.xml` and
`Build/phpstan.neon` point into the lab's `vendor/`, so its tests cannot run from a standalone clone.

## 4. `skills-release-open-source`

Where: a clone of `packages/webcon_forms` at `7ca31e0` (Powermail Studio 0.1.0, unreleased) in
`~/projects/film-runs/skills-release-open-source/webcon_forms`, origin removed; a shallow clone of
TYPO3 Core `main` at `1e000b27` for the Core patch. Nothing pushed, tagged, published, filed or sent.

| # | Ask | Real result | Evidence |
|---|---|---|---|
| 1 | — | title over beat 2's picture | `png/b2-release.png` |
| 2 | Prepare the first public release. | `composer validate --strict` valid; `composer normalize` not normalized → fixed, and the description now starts with the title (`Powermail Studio - …`; before, TYPO3 would have taken the whole sentence as title); version 0.1.0 in `composer.json`, CHANGELOG "unreleased"; **12 German labels missing** → added; unit suite 131 tests green; **blocker: `composer install` from Packagist fails, `in2code/powermail ^14.3` is not public**; final review (step 8) not run; no tag | `raw/01-05`, `raw/72` |
| 3 | Write the documentation. | `guides.xml` written with the skill's own command (namespace check: 1), four RST pages (start, installation, 12 site settings as `confval`, the former `Index.md` for integrators), validator clean, render with `render-guides`: 4 pages, 0 warnings; screenshots in the docs.typo3.org theme | `raw/10-12b`, `png/b3-docs-*.png` |
| 4 | I found a bug in the Core. | A real one, found in this run: the 14.3 Extension Scanner reports `configurePlugin()` without the fifth argument as a strong match, though #105538 made it optional. Patch (one config entry removed) + unit test; **test fails without the fix (2 failures), passes with it (11 tests)**; `cglGit` clean; Core's hook added the Change-Id; the hook and the skill's validator both refuse "Resolves:" without a Forge number; Forge text drafted | `raw/40-45`, `raw/0001-*.patch` |
| 5 | Is our build safe? | checklist of the skill (14 controls): **0 before, 11 after**: LICENSE, SECURITY.md, Dependabot, CI/release/dependency-review/Scorecard workflows, 13 of 13 actions pinned to SHAs read with `git ls-remote`, Harden-Runner, SBOM and provenance on release, actionlint exit 0. Open: signed tag (none made), SPDX headers (11 files, copyright holder is the owner's call), public resolvability (powermail) | `raw/20-24`, `raw/files/` |

| # | Old line | New line | Why |
|---|---|---|---|
| 1 | Shipping an extension takes more than code. Four skills let your coding agent prepare the release, the documentation and the supply chain. | unchanged | |
| 2 | It prepares the first 1.0.0 for TER and Packagist: every version string, the changelog, the checks before the tag. | It prepares the first release: version strings, labels, the checks before the tag, and what still blocks it. | the release is 0.1.0; the run found a blocker |
| 3 | It writes documentation that renders on docs.typo3.org, and generates guides.xml instead of typing it. | unchanged | true as run |
| 4 | It knows the way into the TYPO3 Core: Forge issue, Gerrit patch, Change-Id, CI logs. | It knows the way into the TYPO3 Core: failing test, patch, Change-Id. | no CI logs exist without a push; the issue is drafted, not filed |
| 5 | And it checks the supply chain: pinned actions, signed artefacts, quality gates. | And it checks the supply chain: pinned actions, build provenance, quality gates. | nothing was signed |

Findings: `typo3-docs`' `guides.xml.dist` says `interlink-shortcode="{EXTENSION_KEY}"`, the renderer
asks for the Composer name. `typo3-core-contributions`' Change-Id/Resolves flow cannot be shown without
a Forge number. `typo3-initial-release` and `typo3-conformance` contradict each other on `ext_emconf.php`.

## 5. `skills-upgrade-planning`

Where: scratch DDEV project `film-upgrade-demo` (`~/projects/film-upgrade-demo`): TYPO3 13.4.40,
Introduction Package 4.7.0 (5.x is unreleased) with Bootstrap Package 15.0.4, PHP 8.3, MariaDB 10.11;
the setup's own empty site removed; four content changes (a header, a paragraph, a page title, a new
text element). Under Git from the start.

| # | Ask | Real result | Evidence |
|---|---|---|---|
| 1 | — | title over beat 2's picture | `png/b2-estimate.png` |
| 2 | How long will the upgrade to 14 take? | The skill's seven phases on the lock file: 27 system extensions (0 h), Bootstrap Package 15.0.4 → 16.0.1 declares `^14.3` (active, 0–4 h, low), Introduction Package 4.7.0 has no stable v14 release, only 5.0.x-dev (stale, 2–4 h, medium), project 0.5–1 h. No custom code, so no risk multiplier applies; no calibration data. **Total 2.5–9 h** | `raw/01-04`, `raw/scripts/estimate.py` |
| 3 | Move the project to the new LTS. | site configuration: site set `bootstrap-package/full`; TypoScript: the root template's static include removed (constants kept, one is conditional); stored content: the contact form's definition moved out of `EXT:introduction`; Composer: 8 installs, 29 updates, 7 removals; database: 17 fields and 2 tables added, 329 fields changed, 4 wizards, then "No wizards available". Templates and Docker unchanged (none of the project's own; DDEV PHP 8.3 kept) | `raw/12`, `raw/16`, `raw/17` |
| 4 | Run the next migration step. | rung-14, six attempts, each behind a Git anchor and a DDEV snapshot: 1 `composer require -W` refused (Composer blamed advisories that end below 14.3.12; the real cause was the command), rolled back in 32 s; 2 `composer update` crashed half-way and **my rollback was incomplete** (14.3 vendor over the 13.4 database, then Mutagen synced the old lock back), finished by hand in two more steps; 3 Core 14.3.12's `extension:setup` logs in the CLI user before it migrates the schema (unknown column `user_settings`), rolled back in 34 s; 4 and 5 frontend 500, "No page configured for type=0", rolled back in 41 and 42 s; the cause was found before attempt 6: Bootstrap Package 16 no longer registers the old static include; **6 passed in 29 s** | `raw/10-17`, `raw/13b` (stack trace) |
| 5 | Where did this run stop? | the run's own state: graph node `intake` passed (1 of 72), 7 P00 nodes ready and never opened; done outside the graph: Baseline A sealed, rung-14 on 14.3.12; open: P00 branches, database health, runtime seal, closure; wrong: harness patched after the environment seal, snapshots taken outside `snapshot-create` | `raw/20-retrospective.txt` |

| # | Old line | New line | Why |
|---|---|---|---|
| 1 | How long will the upgrade take, and what if a step goes wrong? Four skills give your coding agent a plan before it touches the code. | unchanged | |
| 2 | It estimates the upgrade per extension, with a risk factor for each version 14 breaking change: a number per extension, not a gut feeling. | It estimates the upgrade per extension, from the lock file and each package's constraints: here two and a half to nine hours. | no breaking-change factor applied: the site has no code of its own |
| 3 | It moves the project itself to the new LTS: site configuration, TypoScript, templates, Docker and database. | It moves the project itself to the new LTS: site configuration, TypoScript, stored content and database. | templates and Docker did not change |
| 4 | Every step runs behind a rollback point, so a failed attempt costs minutes. | unchanged | true: five failed attempts, each rolled back in 31–42 s (attempt 2's rollback needed two more manual steps, see beat 4) |
| 5 | And it reviews a run that stopped halfway: what was done, what is open, what went wrong. | unchanged | true of this very run |

Ask changed: beat 5 "Where did last week's run stop?" → "Where did this run stop?" (there is no run from last week).

Findings: `typo3-upgrade-migration` gives no exact Composer command for rung-14; the two-pass
install is only in `typo3-extension-upgrade`. Its rollback (`references/rollback.md`) does not say that
under Mutagen the container must be synced before and after `composer install`, nor to remove `vendor/`
first. `typo3-upgrade-run/references/typo3-14-constraints.md` says `extension:setup` performs the
schema migrations; on 14.3.12 it cannot for a 13.4 database (it writes `be_users.user_settings` before
migrating). That looks like a Core bug worth a Forge issue of its own (not drafted). `typo3-project-upgrade`
says "DELETE FROM sys_template"; that would have lost a conditional constant here.

## 6. `skills-proven-site-upgrade`

Where: the same scratch project and run, before and after the upgrade; harness `t3u` 2.1.0.

| # | Ask | Real result | Evidence |
|---|---|---|---|
| 1 | — | title over beat 5's picture | `png/b5-compare.png` |
| 2 | Start the discovery for our site update. | `t3u init`, `doctor` (Chromium for the harness installed), `graph-init`: 72 nodes, 206 edges; node `intake` opened and closed `pass` with its preflight (repository, runtime, dataset 85 pages / 227 elements / 89 files, sentinel, sites, 404 sitemap, `/da/` 404, v14 blockers, audit, credentials, backup); the graph then offers 7 nodes. One error in my evidence file: it says EXT:seo is not installed; it is, the site has no sitemap configured | `raw/00-02b` |
| 3 | Capture the site before we touch it. | discovery from the page tree (no sitemap): 80 URLs, 40 in pixels, **360 screenshots** per capture; first self-test: **7 unstable**, all on `/content-examples/media/audio` (native `<audio>` controls; the harness handles only `<video>`), harness fixed like its video rule; second self-test: "Determinism proven over 360 captures"; sealed `A-original`: 961 files, verified | `raw/03-07c`, `raw/05-harness-audio-fix.diff` |
| 4 | Update this project to 14.3 in DDEV. | attempt 6 of the planning film's rung-14: Composer, schema, extension setup, wizards to a fixed point, each `exit=0`; TYPO3 14.3.12; home, German, form page and backend 200 | `raw/upgrade/` |
| 5 | Is it done? | **No verdict.** `t3u capture --label after`: 80/80/360. `compare-all` and every single comparison refuse with exit 3: the content changed (form, template, wizards, reference index) and the harness source hash changed (my audio fix came after the environment seal). The documented way out, a content-transition ledger and target epoch, was refused too: its snapshot must be one the graph recorded. Measured outside the harness, the same 360 ids: 0 identical, 356 with another page height (+40 px on the home page), 4 with other pixels; Bootstrap Package 16 also renders the social icons in reverse order | `raw/08-13`, `raw/pair/` |
| 6 | close | — | |

| # | Old line | New line | Why |
|---|---|---|---|
| 1 | An upgrade is done when visitors see no difference. These four skills let your coding agent prove it. | unchanged | the promise of the skills; the film shows the check refusing |
| 2 | First a read-only preflight: repository, runtime, database, files, extensions and risks. | unchanged | |
| 3 | Then the untouched site is captured, responses, HTML and screenshots, and sealed as the baseline. | Then the untouched site is shot twice until both match, then sealed as the baseline. | the self-test is the real story here (7 unstable first) |
| 4 | The agent upgrades the site from version 12 or 13 to 14.3 in DDEV, step by step. | unchanged | 13.4 → 14.3, step by step |
| 5 | At the end it compares every page with the baseline: [360] screenshots, and no difference that nobody declared. | At the end it compares every page with the baseline, and gives no verdict while a change is undeclared. | the run produced no proof; 360 screenshots differ |
| 6 | It never refreshes the baseline to make a difference disappear. Open source: clone the skills. | unchanged | it did exactly that |

Ask: beat 5 "Is it done?" stays.

Findings on `typo3-upgrade-run`: the harness pauses and hides `<video>` controls but not `<audio>`
(fix in `raw/05`); the run order in `references/visual-regression.md` seals the environment before any
harness repair can happen, without saying that a repair after it needs an owner re-seal. And: the 360
in the old line is a property of the visual budget (40 URLs × 3 viewports × 3 states), not of fakeshop.

The honest choices for this film are in section 8 (decision 1).

## 7. Scratch projects and what is left on disk

| What | Where | State |
|---|---|---|
| DDEV `film-upgrade-demo` (TYPO3 13.4.40 → 14.3.12) | `~/projects/film-upgrade-demo` | **removed** with `ddev delete -Oy` (containers, database); folder kept, 1.5 GB: Git history of the upgrade, `.typo3-update/` (state, journal, Baseline A 359 MB, captures), DDEV snapshots |
| DDEV `film-skills-v14-development` (TYPO3 14.3.12, v11–v14 volumes) | `~/projects/film-runs/skills-v14-development/film_v14_demo` | **removed**, its four extra volumes too; folder kept (extension, `.ddev` with the six fixes, branch `film/testing-quality`) |
| Clones and tool projects | `~/projects/film-runs/skills-code-migration` (483 MB), `skills-release-open-source` (534 MB, incl. the Core clone and `patches/` with the three release-prep commits), `skills-testing-quality` (202 MB), `skills-upgrade-planning`, `skills-proven-site-upgrade`, `_skills-f2` (skills clone with my harness patch, Composer home, capture script, 301 MB) | kept; nothing leaves the machine |
| Docker images | `ddev/ddev-webserver:*-film-upgrade-demo-built`, `*-film-skills-v14-development-built`, `rhysd/actionlint`, `render-guides`, TYPO3 Core test images | kept (`docker image rm` when no longer wanted) |

Never touched: the lab's working tree (apart from the new `footage/<film>/` folders of my six films and
this report), its database and containers, `packages/webcon_forms` (worked on a clone), F1's films,
projects and `footage/_tools/`. No `git commit` in any of the owner's repositories.

## 8. What the owner decides

1. **The ending of `skills-proven-site-upgrade`.** (a) Keep the honest run: the harness refuses a verdict,
   with the corrected line; (b) a proper run through the graph (an owner-approved harness re-seal or the
   audio fix in the skill first, snapshots through `snapshot-create`, then a review of the 360 differences:
   accept Bootstrap Package 16's changes as declared, or restore the old look). (b) is hours of machine time.
2. **`skills-v14-development`, beat 3.** Log in the GitHub CLI so `typo3-typoscript-ref --update` can fill
   its cache and re-run the lookup, or take the corrected line, or cut the beat.
3. **Fixes to the skills** before the films claim them: the six `typo3-ddev` template fixes (beat 5 of
   v14-development depends on them), the Extension Scanner adapter, the harness audio rule, the
   conformance scripts' false counts and GNU-only tools, the docs template's interlink shortcode,
   Rector's deprecated set. All diffs are in the footage `raw/` folders; the skills repository was not changed.
4. **Powermail Studio.** It cannot be released publicly while `in2code/powermail ^14.3` is not on
   Packagist. Whether to take the release preparation (manual, 12 German labels, workflows, LICENSE,
   SECURITY.md, `composer.json`) from `~/projects/film-runs/skills-release-open-source/patches/`; who holds
   the copyright for SPDX headers.
5. **The Core patch** for the scanner false positive: file the Forge issue and push to Gerrit under the
   owner's account, or leave it as film material. Also the `extension:setup` order problem (section 5).
6. **The changed asks** on screen: code-migration none; v14-development beat 4; testing-quality beat 2;
   upgrade-planning beat 5.
7. **Deleting the leftovers** of section 7.

Lengths: every film keeps its six beats; no new line is longer than the one it replaces, so no beat
needs to be cut for the 75 s cap.
## 9. Round 2 (2026-12-05, afternoon)

Decisions of the planning thread on section 8: every corrected line and changed ask accepted; the
proven upgrade gets a proper run; beat 3 and beat 5 of `skills-v14-development` run with fixed skills;
every skill fix as one patch per skill; Powermail Studio's patches and the Core patch stay as they are.

### 9.1 Skill patches

`~/projects/film-runs/skill-patches/<skill>.patch`, made with `git diff` against `c158583` in my clone;
each starts with two lines (what it fixes, how it was verified) before the diff, and each applies with
`git apply --check` on a fresh checkout of `c158583`. The skills repository itself was not changed.

| Patch | Fixes | Verified |
|---|---|---|
| `typo3-ddev.patch` | `install-*` in `commands/web/`, the v14 folder in the image, `performance_mode: none`, `install-v14` with `typo3/minimal` + install, lowlevel, tstemplate, impexp, Camino, `set -euo pipefail`, `styleguide:generate --create` | clean scratch project, first try: start 14 s, install 37 s, exit 0, login and Camino 200 |
| `typo3-typoscript-ref.patch` | `fetch-docs.sh` falls back to an anonymous shallow sparse `git clone` over HTTPS when `gh` is missing or not logged in | `--update` without a login: 168 + 87 + 183 + 5 pages, 0 errors; the lookup answers |
| `typo3-upgrade-run.patch` | Extension Scanner adapter for 14.3.12 (and still 13.4); `<audio>` paused and its controls' paint hidden like `<video>` | scanner on 14.3.12 and 13.4.40; determinism proven over 360 captures on the first try |
| `typo3-conformance.patch` | BSD-safe (no `grep -P`, `sed -i` → perl), `array(` count without `is_array(`/`in_array(`, `ext_emconf.php` not "required", no "PHPStan level 10" claim | same commit: 74/100 on macOS and in Linux, no tool errors (was 68 and broken on macOS) |
| `typo3-docs.patch` | `guides.xml.dist`: interlink shortcode = Composer name | render-guides: 0 warnings |
| `typo3-rector.patch` | `withPhpSets()` instead of the deprecated `LevelSetList`; the 12.4 advisory note | Rector 2.9.3 without warning, same two passes |
| `typo3-v14-reference.patch` | module labels in v14's domain syntax | the module menu shows "Recent pages" instead of the raw key |

Not patched (findings only): Fractor's `CodeFormatRule` noise (`typo3-fractor`), the `config.php`
import for single typo3-rector rules (`typo3-batch`), Mutagen and `vendor/` in the rollback reference,
the schema order of `extension:setup` (a Core issue, see 9.4), the run order of fingerprints (see 9.4).


### 9.2 `skills-v14-development`, beats 3 and 5

**Beat 3, the TypoScript lookup, now has a real answer.** `gh` stays logged out. With the patched
`fetch-docs.sh`, `lookup.sh --update` cloned the public 14.3 documentation anonymously over HTTPS and
cached 168 TypoScript, 87 Fluid, 183 ViewHelper and 5 Core API pages (0 errors). Then
`lookup.sh "page title"`, the question as typed, matched 9 reference pages, among them
`toplevelobjects/config.md` with `config.pageTitle` ("stdWrap for the page title"),
`pageTitleProviders`, `pageTitleFirst`, `pageTitleSeparator` and `noPageTitle`
(`raw/56-58`, `png/b3-typoscript.png`). The first run without the fallback stays as `raw/52-53`.

**Beat 5 runs with the skill as it will be released.** A clean scratch project, `.ddev` generated from
the patched templates, first try: `ddev start` 14 s, `ddev install-v14` 37 s, exit 0, `/typo3/login`
200, `/camino/` 200, TYPO3 14.3.12, `film_v14_demo` active (`raw/60`, `png/b5-ddev.png`,
`png/b5-camino-fixed-skill.png`, `png/b5-login-fixed-skill.png`). The project was removed afterwards.

| # | Line (final) | Note |
|---|---|---|
| 3 | TypoScript, TSconfig and Fluid are looked up locally, for the version you run. | the plan's original line holds again; my alternative from round 1 is withdrawn |
| 5 | And the agent starts TYPO3 in DDEV, so every other skill can check its work on a running site. | holds with `typo3-ddev.patch` applied |

### 9.3 `skills-testing-quality`, beat 4 with the patched conformance skill

With `typo3-conformance.patch` the same commit scores **74/100** (coding standards 18/18 instead of
12/18: the 37 "old array()" hits were false), on macOS and in Linux alike (`raw/76-77`). The film shows
the patched run. Line: "The extension is scored against TYPO3's standards: seventy-four of a hundred,
every finding listed." (replaces the round-1 "sixty-eight").


### 9.4 `skills-proven-site-upgrade`: the proof run

Where: a new scratch DDEV project `film-upgrade-proof` (`~/projects/film-upgrade-proof`), a clone of the
demo site at its 13.4.40 commit with the source database snapshot, harness `t3u` 2.1.0 with
`typo3-upgrade-run.patch` applied **before** anything was sealed. Evidence:
`footage/skills-proven-site-upgrade/raw/proof/`. Pages `b2` to `b5`; the first run's pages stay as `run1-*`.

**What happened, in order**

1. `init`, `doctor`, `graph-init` (72 nodes); node `intake` opened and closed `pass` with its preflight.
2. Baseline, first try: fingerprints, discovery (80 URLs, 40 in pixels, 360 screenshots), self-test
   proven, sealed, and then **the content no longer matched**: the first full render had written 86
   `sys_file_metadata` rows. No migration had happened, so the run was restarted on the rendered
   database: fingerprints, self-test (determinism proven over 360 captures, first try), sealed
   (961 files), and the content still matched after the captures.
3. Loop 140 (`loop-start`, `snapshot-create --loop 140`, `loop-open --stateful`):
   - iteration 1 failed (my step: the empty `form_definitions` folder is not in Git; the chained
     Composer step ran anyway) and was rolled back to the harness's snapshot in 25 s;
   - iteration 2: form definition moved first, Composer in two passes to 14.3.12; Core's
     `extension:setup` failed on the missing `be_users.user_settings` (as in run 1, unstaged);
     recovered with typo3-console's schema update; wizards to a fixed point; the frontend then
     answered **500, "No page configured for type=0"** (unstaged);
   - iteration 3: site set `bootstrap-package/full` instead of the root template's static include;
     every check 200;
   - iteration 4 (after the first comparison): `config.cache_period = 86400`.
4. Target content epoch: ledger (`content-transition.json`, snapshot recorded by the harness), sealed;
   the first after-capture then drifted on `pages` (the frontend rewrote `SYS_LASTCHANGED` on its first
   14.3 render), so the epoch was sealed again after the site had rendered and the capture repeated.
5. First valid comparison: **HTTP 1/80 identical, 79 different; DOM 0/80; pixels 0/360; loop blocked
   by 519 reasons.**
6. Review, one cause per class (`raw/proof/evidence/review.md`):
   - HTTP: `Cache-Control: max-age` one day → one year on 79 pages. Core 14.3's
     `CacheLifetimeCalculator::defaultCacheTimeout` is one year; restored (iteration 4), not declared.
   - DOM: Core 14 output (favicon mtime, no concatenation #108055, `rel="noopener"`, iframe
     `referrerpolicy`) and Bootstrap Package 16 markup (new CSS files, cookie-consent values, social
     order, empty footer navigation, no rel prev/next, lightbox attributes, background CSS moved to the
     body end, pagination routes, page icons in the breadcrumb): 25 class rules plus one breadcrumb rule
     per page; the harness's `compare-dom` with only these rules: **"DOM: 0/80 identical, 80 declared"**.
     Whole-document declarations only where a rule cannot reproduce the value: form and login (HMAC-SHA256
     signatures, #106307; random honeypot names) and the search page (its error existed before the upgrade).
   - Pixels: on all 40 visual URLs the footer band is 40 px (some 42 px) taller and the social icons are
     reversed; nothing else moved (`raw/proof/evidence/home-footer-*.png`). Declared per URL, which is the
     only way the harness accepts pixel changes.
   - Five acceptances (APR-001 to 005), recorded with `t3u approval --stage acceptance`, each with its
     evidence. The harness records every approval as `granted_by: user`; here the decision came from the
     planning thread on the owner's behalf, and each record says so in its answer.
7. Final capture with the cache fix, content still matching, final `compare-all`: an HTTP difference was left: the restored one-day `max-age`, counting down by capture time
   (85850 against 86257 s); declared as a timing class within one day (APR-006). Then the harness, in its
   own words (`raw/proof/30-compare-all-final.txt`):

   ```
   ✓ HTTP/metadata: 1/80 identical, 0 different, 79 declared, 0 missing
   ✓ DOM: 0/80 identical, 80 declared
   ✓ Visual: 0/360 identical, 0 different, 360 declared, 0 error(s)
   ✓ Loop gate: green
   ✓ HTTP, DOM and visual proof identical; loop gate green
   ```

   (exit 0). The content fingerprint still matched after the capture (`raw/proof/29b`).

**Not done (by design of the skill, not by choice):** the graph's other 71 nodes. Several of them need
the owner's answers that only he can give (editor group model and login branding, structured-data and
WebMCP scope for Contract B, the Contract A gate's human acceptance of the closure manifest). The proof
above is the harness's own comparison of loop 140 against Baseline A; it is not a Contract A closure.


### 9.5 Opening pictures (R1)

| Film | Picture | Why |
|---|---|---|
| skills-code-migration | `png/b2-rector.png` | "[OK] Rector is done!" next to the diff: the result at a glance |
| skills-v14-development | `png/b4-module-filtered.png` | the running TYPO3 14 backend with the new module: the only full product screenshot |
| skills-testing-quality | `png/b2-red-green.png` | red, fix, green in one frame: the film's promise |
| skills-release-open-source | `png/b3-docs-configuration.png` | the manual in the docs.typo3.org theme: a public result, not a terminal |
| skills-upgrade-planning | `png/b4-rollback.png` | six attempts, five rolled back in under a minute |
| skills-proven-site-upgrade | `png/b5-verdict.png` | the harness's green verdict after the upgrade: the proof the film is named after (alternative: `png/b5-review.png`, the footer before and after) |

Each manifest carries it as `"opening": {"png", "why"}`.

### 9.6 The Core patch and Powermail Studio

The Core patch (`raw/0001-BUGFIX-Allow-configurePlugin-without-pluginType.patch`, its unit test inside),
the red and green test runs (`raw/40-41`) and the drafted Forge text (`raw/45-forge-issue-draft.md`) are in
`footage/skills-release-open-source/` for the owner to file. Nothing was filed or sent.
`~/projects/film-runs/skills-release-open-source/patches/` is untouched.

### 9.7 Final texts, in the plan's table form (ready to paste)

The asks and lines as accepted, with this round's changes. Picture file names are in each film's
`footage/<film>/manifest.json`.

#### `skills-code-migration`, at most 75 s

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | Rector's "[OK] Rector is done!" next to its diff, the title over it | Seven extensions and one removed API: your coding agent moves them to TYPO3 version 14 in steps you can review. |
| 2 | Fix the deprecated PHP calls in Classes. | Dry run 11 files, apply, dry run 1 file, apply, "Rector is done" | Rector fixes deprecated PHP: dry run, read the diff, apply, and run again until it reports nothing left. |
| 3 | Rector left every YAML and TypoScript file alone. | Fractor's diff of femanager's TypoScript and FlexForm; "Fractor is done" | Fractor does the same for what Rector does not read: TypoScript, FlexForms, language files. |
| 4 | Make this extension work with TYPO3 14. | Scanner 8 → 1, PHPStan 12 → 0, the repository's checks green, Composer: powermail has no v14 release | For one extension it runs the Extension Scanner, Rector, Fractor and PHPStan, and says plainly what still blocks version 14. |
| 5 | Apply this change to all our extensions. | Seven extensions inventoried; four commits of two files | For many extensions it applies one change in small batches, so no commit is too large to review. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

#### `skills-v14-development`, at most 75 s

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The new module in the TYPO3 14 backend, the title over it | Coding agents still write TYPO3 code from old memory. These four skills make them write version 14. |
| 2 | Write a backend controller. | The controller next to the grep of the installed 14.3.12 source | They check every API against the installed version 14 source before they use it: a controller, its template, a query. |
| 3 | Which TypoScript key sets the page title? | The local lookup: config.pageTitle and its neighbours from the 14.3 reference | TypoScript, TSconfig and Fluid are looked up locally, for the version you run. |
| 4 | Build this module's list as a Web Component. | The Lit filter in the running backend, 10 rows → 6 | Backend modules are built as Web Components with Lit, instead of jQuery-era scripts. |
| 5 | Start a TYPO3 14 for this. | ddev start 14 s, install-v14 37 s, login and Camino 200 | And the agent starts TYPO3 in DDEV, so every other skill can check its work on a running site. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

#### `skills-testing-quality`, at most 75 s

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | Red, fix, green on one picture, the title over it | A bug that comes back should have been a test the first time. Four skills make your coding agent work that way. |
| 2 | The filter forgets its value when I come back. | The test red (Expected "elements", Received ""), the fix, the same test green | A reported bug becomes a failing test first. Then comes the fix, and the test turns green. |
| 3 | Test the editor's journey. | Four Playwright tests passing, with the coverage registry | Playwright journeys cover what a unit test cannot: the menu, the filter by mouse and by keyboard. |
| 4 | Is this extension ready for TER? | 74/100 with the findings | The extension is scored against TYPO3's standards: seventy-four of a hundred, every finding listed. |
| 5 | Simplify this class. | The diff; 131 tests and 459 assertions before and after | And the code is simplified, with proof: the same hundred and thirty-one tests pass. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

#### `skills-release-open-source`, at most 75 s

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The rendered manual, the title over it | Shipping an extension takes more than code. Four skills let your coding agent prepare the release, the documentation and the supply chain. |
| 2 | Prepare the first public release. | The checks before the tag, ending on the Composer blocker | It prepares the first release: version strings, labels, the checks before the tag, and what still blocks it. |
| 3 | Write the documentation. | guides.xml, the render with 0 warnings; the manual in the docs.typo3.org theme | It writes documentation that renders on docs.typo3.org, and generates guides.xml instead of typing it. |
| 4 | I found a bug in the Core. | The patch with its Change-Id; the test failing without the fix, passing with it | It knows the way into the TYPO3 Core: failing test, patch, Change-Id. |
| 5 | Is our build safe? | 14 controls, 0 before, 11 after | And it checks the supply chain: pinned actions, build provenance, quality gates. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

#### `skills-upgrade-planning`, at most 75 s

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The six attempts, the title over them | How long will the upgrade take, and what if a step goes wrong? Four skills give your coding agent a plan before it touches the code. |
| 2 | How long will the upgrade to 14 take? | One row per extension: 2.5 to 9 hours | It estimates the upgrade per extension, from the lock file and each package's constraints: here two and a half to nine hours. |
| 3 | Move the project to the new LTS. | Site set, template, stored content, Composer, schema and wizards | It moves the project itself to the new LTS: site configuration, TypoScript, stored content and database. |
| 4 | Run the next migration step. | Six attempts; five rolled back in 31 to 42 s; the sixth passing | Every step runs behind a rollback point, so a failed attempt costs minutes. |
| 5 | Where did this run stop? | The run's own state: done, open, wrong | And it reviews a run that stopped halfway: what was done, what is open, what went wrong. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

#### `skills-proven-site-upgrade`, at most 75 s

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The harness's verdict, the title over it | An upgrade is done when nothing changed that nobody accepted. Four skills let your coding agent prove it. |
| 2 | Start the discovery for our site update. | The preflight report; the graph offering its next seven nodes | First a read-only preflight: repository, runtime, database, files, extensions and risks. |
| 3 | Capture the site before we touch it. | Determinism proven over 360 captures; Baseline A sealed, 961 files | Then the untouched site is shot twice until both match, then sealed as the baseline. |
| 4 | Update this project to 14.3 in DDEV. | Loop 140: four iterations, the rollback, extension:setup failing, the 500, every check 200 | The agent upgrades the site from version 12 or 13 to 14.3 in DDEV, step by step. |
| 5 | Is it done? | The review (cache header restored, classes declared, the footer pair), then the verdict | At the end it compares every page with the baseline: three hundred and sixty screenshots, nothing unexplained. |
| 6 | | The clone line typing | It never refreshes the baseline to make a difference disappear. Open source: clone the skills. |

Lines changed against round 1: beat 1 (the first line promised "no difference"; the run shows accepted
differences), beat 5 (the run now has a verdict). Both are shorter than the plan's lines.

### 9.8 Scratch projects and disk (round 2)

| What | State |
|---|---|
| DDEV `film-upgrade-proof` (`~/projects/film-upgrade-proof`) | **removed** with `ddev delete -Oy` (containers, database) after the final comparison; folder kept, 1.7 GB (Git history of loop 140, `.typo3-update/` with Baseline A, captures, decisions, approvals and the loop reports, DDEV snapshots) |
| DDEV `film-skills-v14-development`, clean run with the fixed skill (`~/projects/film-runs/skills-v14-development/clean/`) | removed after the screenshots, with its extra volumes; folder kept |
| `~/projects/film-runs/skill-patches/` | seven patch files, kept for the worker who applies them |
| `~/projects/film-runs/_skills-f2/typo3-skills` | my clone with all fixes applied (uncommitted) and the TypoScript docs cache |
| `~/projects/film-runs/skills-proven-site-upgrade/proof/` | the proof run's transcripts and the first try's run folder (about 440 MB of captures) |

Everything from round 1 stays as listed in section 7; the planning thread deletes it at the end.

### 9.9 What could not be done, and why

- **Contract A closure of the proven upgrade.** The harness's verdict above is the loop-140 comparison
  against Baseline A. The graph's Contract A gate needs the owner's answers for nodes I cannot decide
  (editor group model and login branding, Contract B scope) and a human acceptance of the closure manifest.
- **An owner's own acceptance of the declared changes.** Recorded from the planning thread's
  instruction and labelled as such in every approval record; the harness itself cannot tell the difference.
- **Patching the skills repository.** Not my task: seven patch files are ready.
