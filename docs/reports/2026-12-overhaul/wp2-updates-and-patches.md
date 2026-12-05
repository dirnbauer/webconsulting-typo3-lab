# WP2 — Versions and patches, WP3 — in2code packages

Work packages 2 and 3 of `docs/plans/2026-12-04-installation-overhaul-concept.md` (sections 5 and 6). Done
2026-12-04 on the local DDEV installation, branch `overhaul/2026-12`. Nothing committed, pushed or tagged;
nothing run against production.

Requests: "update alle versionen, typo3 core und verwendete extensions. beachte, dass wir einige patches
verwenden. wenn patches nicht mehr benötigt, weg damit" and "powermail und condition von in2code bzgl.
private packagist nehmen."

## Result in one table

| | Before | After |
|---|---|---|
| TYPO3 core | 14.3.12 | 14.3.12 — still the newest 14.3 release (2026-11-17, type **security**, `get.typo3.org`); nothing newer exists |
| Composer packages | 218 locked | 219 locked: **48 moved**, 1 added (`sebastian/version-requirement`, via PHPUnit 13.5), 0 removed |
| Direct dependencies moved | | 11 (table below); constraint raised for `netresearch/nr-mcp-agent` (`^0.39.3` → `^0.40`) |
| Composer platform PHP | 8.5.12 | **8.5.13** = `PHP_BASE_IMAGE` of `Dockerfile.coolify` |
| npm (root) | Vite 8.3.8, Playwright 1.65.1, axe 4.14.0 | Vite 8.4.1, Playwright 1.65.2, axe 4.14.1 |
| Patches | 8 declared + 1 reference file | **7** declared: Solr backend styles dropped, reference file removed |
| Forks | 2 | 2 (both kept, reasons below) |
| `composer audit` / `npm audit` | clean / 0 | clean / 0 |

Snapshot taken before the first Composer change: `ddev snapshot --name pre-update-2026-12-04`. The starting
`composer.json`, `composer.lock`, `patches.lock.json`, `package*.json`, the redaktion-dev files and `patches/`
are copied to `~/lab-backups/2026-12-04/wp2-start/`, together with the uncommitted state of
`packages/desiderio`, `packages/webcon_templates` and `packages/skillflow` (diff and archive).

## 1. Inventory (before)

### Composer, direct (`composer outdated --direct`)

| Package | Installed | Latest | Status |
|---|---|---|---|
| `friendsoftypo3/visual-editor` | 1.11.1 | 1.12.0 | semver-safe |
| `georgringer/news` | 14.1.2 | 14.1.3 | semver-safe |
| `lochmueller/staticfilecache` | 16.2.0 | 16.3.0 | semver-safe |
| `netresearch/nr-landingpage` | 0.8.2 | 0.10.0 | update possible (constraint) |
| `netresearch/nr-llm` | 0.51.1 | 0.55.2 | update possible (constraint) |
| `netresearch/nr-mcp-agent` | 0.39.3 | 0.40.0 | update possible (constraint) |
| `netresearch/nr-vault` | 1.10.0 | 1.13.0 | semver-safe |
| `netresearch/t3-cowriter` | 3.28.8 | 3.28.11 | semver-safe |
| `paragonie/sodium_compat` | 2.5.2 | 2.6.0 | semver-safe |
| `phpstan/phpstan` | 2.3.7 | 2.4.0 | semver-safe |
| `phpunit/phpunit` | 13.4.8 | 13.5.1 | semver-safe |
| `sgalinski/sg-apicore` | 3.1.10 | 3.2.0 | semver-safe |

All other direct dependencies were at their newest release, among them every `typo3/cms-*` package (14.3.12),
`apache-solr-for-typo3/solr` 14.0.2 (2026-09-16), `t3g/blog` 14.0.1 (2026-08-20) and
`webconsulting/desiderio` 4.39.0.

### Composer, all (`composer outdated`, indirect only)

`doctrine/dbal` 4.4.5 → 4.6.0, `egulias/email-validator` 4.0.4 → 4.0.5, `guzzlehttp/guzzle` 8.5.2 → 8.6.2,
`guzzlehttp/promises` 3.1.0 → 3.2.0, `guzzlehttp/psr7` 3.5.0 → 3.6.0, `halaxa/json-machine` 1.2.6 → 1.2.7,
`league/commonmark` 2.10.7 → 2.10.11, `nikic/fast-route` 1.3.1 → 1.4.0, `nikic/php-parser` 5.9.0 → 5.10.0,
`opis/json-schema` 2.6.2 → 2.6.3, `opis/string` 2.1.0 → 2.2.0, `opis/uri` 1.1.0 → 1.2.0, `paragonie/halite`
5.1.5 → 5.2.0, `phpoffice/phpspreadsheet` 5.11.0 → 5.12.0, `phpstan/phpdoc-parser` 2.4.1 → 2.6.1,
`phpunit/php-code-coverage` 14.5.2 → 14.6.0, `smalot/pdfparser` 2.13.1 → 2.14.0, and 26 Symfony components
(7.4.2x → 8.2.0 latest; the 8.1.x ones → 8.2.0).

`composer audit` before: "No security vulnerability advisories found."

### npm

| Project | Package | Current | Wanted | Latest |
|---|---|---|---|---|
| root | `@axe-core/playwright` | 4.14.0 | 4.14.1 | 4.14.1 |
| root | `@playwright/test` | 1.65.1 | 1.65.2 | 1.65.2 |
| root | `vite` | 8.3.8 | 8.4.1 | 8.4.1 |
| `packages/desiderio` (read only, not changed) | `@axe-core/playwright` | 4.14.0 | 4.14.1 | 4.14.1 |
| | `@hugeicons/core-free-icons` | 4.3.5 | 4.3.5 | 4.4.0 |
| | `@playwright/test` | 1.64.1 | 1.65.2 | 1.65.2 |
| | `@tabler/icons-webfont` | 3.49.0 | 3.55.0 | 3.55.0 |
| | `@tailwindcss/cli` | 4.3.3 | 4.3.5 | 4.3.5 |
| | `axe-core` | 4.14.0 | 4.14.1 | 4.14.1 |
| | `lucide-static` | 1.61.0 | 1.87.0 | 1.87.0 |
| | `shadcn` | 4.22.1 | 4.24.1 | 4.24.1 |
| | `tailwindcss` | 4.3.3 | 4.3.5 | 4.3.5 |
| `packages/webcon_templates` | — | nothing outdated | | |
| `packages/skillflow` | — | no `package.json` | | |

`composer outdated` was not run in the three clones: none has a `vendor/`, and it would need an install.
The Desiderio list is for its own next release; nothing was changed there.

## 2. Update

### How it ran

`ddev lab-update --all` refuses while development clones are linked (desiderio, skillflow, webcon-templates
were). As `lab-link.sh` documents: `lab-link.sh --restore` for the three, `ddev lab-update --all`
(15:34–16:42: Composer, extension setup, styleguide seed, utility translations, Jev examples, films, classic
text conversion, translation de/zh/hu, legacy redirects, WP1 cleanup, cache flush, Solr reindex), then
`lab-link.sh <name>` for the three. `lab-link.sh --status` inside the container afterwards and after every
later Composer run: all three linked to `packages/…`. The 18 uncommitted Desiderio files were never touched
(checked before and after). The desiderio clone is v4.39.0 plus runtime files only (CSS, templates, labels),
so seeding against the released 4.39.0 produced the same records.

The in2code repository answered 401 (no token) and Composer used its cached metadata, as expected; a dry run
first showed that neither `in2code/powermail` (14.2.0) nor `in2code/powermail_cond` (14.0.1) would move, and
neither did. The GitLab packages (`webconsulting/typo3-poppy` v0.2.3, `webconsulting/webcon-templates`
v1.0.4) resolved from Composer's VCS cache. **The VCS cache could not be refreshed**: from this shell the
host has no usable key for `gitlab.webconsulting.at` either (all agent sockets empty or unreachable, the key
files are refused), so whether GitLab has newer tags of these two is unknown. The local
`packages/webcon_templates` clone is also at v1.0.4. The cache's `._*` AppleDouble files (from the macOS tar
copy, they made `git` complain) were removed.

### Before and after, direct dependencies

| Package | Before | After | Constraint |
|---|---|---|---|
| `friendsoftypo3/visual-editor` | 1.11.1 | 1.12.0 | `^1.12.0` |
| `georgringer/news` | 14.1.2 | 14.1.3 | `^14.1.3` |
| `lochmueller/staticfilecache` | 16.2.0 | 16.3.0 | `^16.3.0` |
| `netresearch/nr-landingpage` | 0.8.2 | 0.8.4 | `^0.8.4` |
| `netresearch/nr-mcp-agent` | 0.39.3 | 0.40.0 | **`^0.40`** (raised) |
| `netresearch/nr-vault` | 1.10.0 | 1.13.0 | `^1.13` |
| `netresearch/t3-cowriter` | 3.28.8 | 3.28.11 | `^3.28.11` |
| `paragonie/sodium_compat` | 2.5.2 | 2.6.0 | `^2.6.0` |
| `phpstan/phpstan` (dev) | 2.3.7 | 2.4.0 | `^2.4.0` |
| `phpunit/phpunit` (dev) | 13.4.8 | 13.5.1 | `^13.5.1` |
| `sgalinski/sg-apicore` | 3.1.10 | 3.2.0 | `^3.2.0` |
| TYPO3 core and system extensions | 14.3.12 | 14.3.12 | `^14.3.12` |
| `in2code/powermail` / `powermail_cond` | 14.2.0 / 14.0.1 | unchanged (no token) | unchanged |

Lower bounds were raised to the installed versions with `composer bump` (the file's own style: the minimum is
the tested version). Indirect packages moved: the 37 listed in section 1 minus `doctrine/dbal` and the Symfony
8.2 lines (next table), each to the newest version their dependants allow.

### Held back

| What | Why |
|---|---|
| `netresearch/nr-llm` 0.55 | Our own released packages pin it: `webconsulting/skillflow` 1.10.1, `skillspector` 1.2.4 and `image-workbench` 0.3.4 require `^0.34 \|\| ^0.35 \|\| ^0.41.3 \|\| ^0.51.1`, `site_package` requires `^0.51.1`. Needs releases of those three extensions first (owner's decision, not in scope). |
| `netresearch/nr-landingpage` 0.10 | Requires nr-llm `^0.54 \|\| ^0.55` (see above). 0.8.4 is the newest in its line. |
| `doctrine/dbal` 4.6 | `typo3/cms-core` 14.3.12 requires `~4.4.4`. |
| Symfony 8.2 (console, DI, …) | `friendsoftypo3/content-blocks` 2.4.10 and TYPO3 14.3 require `^7.4`. |
| `webconsulting/typo3-poppy`, `webcon-templates` | GitLab not reachable from here (above). |
| in2code packages | No token (WP3, section 5). |

### After the update

| Step | Result |
|---|---|
| `vendor/bin/typo3 extension:setup` | ran (in `lab-update` and again afterwards) |
| `upgrade:list` | "No wizards available." |
| `Build/Scripts/check-database-schema.php` | `{"pending": []}` |
| `npx vite build` (container) | built in 590 ms |
| `cache:flush`, reference index | as `lab-update` leaves it (`--quick-refindex` in the cleanup step) |
| redaktion-dev Composer files | `php Build/Scripts/redaktion-dev-composer.php` regenerated `.composer-redaktion-dev.json` (the uncommitted change in that script was kept). Its documented `composer update webconsulting/typo3-desktop-connector` needs GitLab, which is not reachable from here, so `.composer-redaktion-dev.lock` was rebuilt as the new `composer.lock` plus the unchanged locked `webconsulting/typo3-desktop-connector` v3.0.0, with Composer's content-hash; `COMPOSER=.composer-redaktion-dev.json composer validate` accepts it. `.composer-redaktion-dev-patches.lock.json` = `patches.lock.json`. All three files are git-ignored. |

**Two traps met on the way, both fixed at once:**

- After `lab-link.sh --restore`, `vendor/composer/autoload_static.php` lacked TYPO3's `autoload-include.php`
  while `autoload_files.php` had it: the CLI OPcache file cache trap that `lab-link.sh` documents. TYPO3 then
  booted in non-Composer (failsafe) mode ("`packages/sysext/*/` does not exist"). `rm -rf /tmp/opcache/*` and
  `composer dump-autoload` fixed it; it was checked again after every later Composer run.
- `git apply -R` inside `vendor/<package>` reports success but changes nothing: `vendor/` lies inside the
  lab's Git work tree, and `git apply` silently skips paths outside the current directory. My first
  "without patch" screenshots were therefore still patched. Redone with GNU `patch -p1 -R`; the hint is now in
  `patches/README.md`. The "patch applies to clean upstream" checks ran in `/tmp` copies outside any
  repository and are valid.

## 3. Patches and forks, decided by test (D6)

| Patch | Upstream before → after | Applies? | Upstream has the behaviour? | Check run | Verdict |
|---|---|---|---|---|---|
| `apache-solr-for-typo3/solr` backend styles (CSS) | 14.0.2 → 14.0.2 (newest) | yes | Not needed any more: of the four patched files only `Css/Backend/indexingconfigurationselectorfield.css` is loaded (`ReIndexTaskAdditionalFieldProvider.php:141`); `ModAdmin/index.css`, `Report/index.css` and `StyleSheets/Backend/IndexingConfigurationSelectorField.css` are loaded by nothing in 14.0.2, and the loaded one styles `table.tx_solr-TCEforms`, markup TYPO3 14's FormEngine no longer renders | Screenshots with and without the patch (GNU `patch -R`, cache flush), light and dark, of Solr → Info (site 505), Solr → Index Queue, and the edit form of the Solr Re-Index task (scheduler uid 9). Pixel diff: Solr content area identical in all four; every difference lies at x ≤ 530 px (sidebar and page tree — the blog icons, which were also unpatched in that run); Re-Index form dark byte-identical, light differs in a 2×4 px box (text caret) | **drop** (done) |
| `t3g/blog` icons | 14.0.1 → 14.0.1 (newest) | yes | No: upstream `Resources/Public/Icons/*.svg` are Illustrator exports with fixed fills (`#5BA34F` ×44, `#333333` ×19, `#3F7437` ×17, `#FFFFFF` ×16 …); **0 of 28** use `currentColor` (patched: 28 of 28) | Same screenshots: without the patch the Blog module, Posts and Comments in the sidebar are green filled tiles, the blog pages in the page tree and the post records in the Posts list carry the green legacy icons; with it they are theme line icons in light and dark | **keep** |
| `netresearch/nr-vault` inventory-lifecycle | 1.10.0 → **1.13.0** | yes, unchanged (`git apply --check` on a 1.13.0 checkout) | No: `git log v1.10.0..v1.13.0 -- Classes/Service/Doctor/Check/InventoryConsistencyCheck.php` is empty | `vendor/bin/typo3 vault:doctor --format=json` on 1.13.0. Without the patch: `inventory.missing_secrets` critical, "6 secret(s) the audit log records as created have no row in the secret table", `{"missingCount":6}`. With it: critical, "1 secret(s) have no row and no successful delete after their latest successful create", `{"missingCount":6,"unexplainedMissingCount":1,"absentAfterDeleteCount":5}` | **keep** (rebased onto 1.13.0 = unchanged) |
| `in2code/powermail` translated-plugin-form | 14.2.0 → 14.2.0 (no token) | yes (clean 14.2.0 zip from Composer's cache, outside any repo) | not re-examinable without a newer release; 14.2.0 still has `if (!($formUid === null \|\| in_array($formUid, $formsToContent, false)))` | Submitted the contact form (page 720, plugins name forms 2053/2054/2075/2086) in en, de, zh, hu: mail records 47 (en), 48 (de), 49 and 52 (zh), 50 and 51 (hu), all form 2053, 7 answers each. Test mails deleted afterwards | **kept, to be re-decided when the token is back** |
| `in2code/powermail` adwords-constant | 14.2.0 → 14.2.0 | yes | 14.2.0 still has `<f:if condition="{settings.marketing.googleAdwords._enable}">` | Page source of the contact page in en/de/zh/hu and of the four Jev condition pages (en, zh): 0 occurrences of `{$plugin` | **kept, to be re-decided** |
| `in2code/powermail_cond` evaluate-rule-event | 14.0.1 → 14.0.1 | yes | No: the 14.0.1 zip has no `Classes/Event/`, `Rule.php` defines operators 0–9 only | Jev matrix (below): 8 of 8 cases pass on forms 08–11; webcon_jev's `OptionalIntegrationsTest` (listener registered) passes against patched 14.0.1 | **kept, to be re-decided** |
| `in2code/powermail_cond` site-set-prerender | 14.0.1 → 14.0.1 | yes | No: the 14.0.1 zip has no `Configuration/Sets/`; `site:sets:list` shows `in2code/powermail-cond` only because of the patch | Prerender JSON `<script type="application/json" id="form-<uid>-actions">` rendered on all four Jev condition pages (`form-2067`, `-2069`, `-2071`, `-2073`) and on `/zh/…/support-triage` | **kept, to be re-decided** |
| `in2code/powermail_cond` frontend-wait-and-processed-event | 14.0.1 → 14.0.1 | yes | No: 14.0.1's `PowermailCondition.js` dispatches no `powermailcond:processed` | `Tests/E2E/powermail.spec.js` + `frontend.spec.js --grep Powermail`: 6 passed; the Jev matrix waits on `powermailcond:processed` and saw it once per case | **kept, to be re-decided** |
| `patches/tests/netresearch-nr-vault-diagnostics-tests.patch` (never applied) | — | **no**: fails on `Tests/Functional/Service/Doctor/InventoryConsistencyCheckTest.php:181` of 1.13.0 | — | it documented the 1.1.0 state (`docs/coolify-deployment.md`); nothing references it; `check-patch-declarations.php` only globs `patches/*.patch` | **removed** |

After dropping: `composer patches-relock`, `composer reinstall apache-solr-for-typo3/solr` (clean, 0
`var(--typo3` in its CSS), `composer patches-repatch` (nr-vault, blog, the five in2code patches applied),
`composer patches-doctor` (all patchers usable, no configuration issues), `check-patch-declarations.php`
"PASS", `composer update --lock` for the content-hash; GNU `patch -R --dry-run` confirms all seven patches are
in `vendor/`.

### Jev demo forms (concept: "the five Jev demo forms pass their matrix")

There is no matrix script in the repository; the cases of `docs/jev-forms-check-2026-10-12.md` were
replayed with Playwright against the live Jev API (`webcon-jev:ping`: answered in 299 ms). A field
powermail_cond hides is `disabled`; the script waits for `powermailcond:processed`.

| Form | Case | Expected | Result |
|---|---|---|---|
| 07 Contact routing | invoice enquiry, submitted | routed to accounting | mail 53: `department=accounting (1.00) → accounting@webconsulting.at` (October: accounting, 100 %) |
| 08 Support triage | small bug / ordinary question | reproduction shown / hidden | PASS / PASS |
| 09 Quality gate | noise / genuine enquiry | send disabled / enabled | PASS / PASS |
| 10 Project enquiry | small bakery / large confidential tender | tender hidden / shown | PASS / PASS |
| 11 Job application | senior remote developer / student | portfolio + leadership / school | PASS / PASS |

Every `condition.json` answered 200. The Jev run log keeps the rows of these calls.

### Forks

| Fork | Upstream now | Verdict |
|---|---|---|
| `studiomitte/friendlycaptcha` `~2.3.0.4` | Newest upstream is still 2.3.0, last commit 2026-06-22 ("[DOC] Add TYPO3 14 badge"); its `PowermailValidator` has no `LazyLoadingProxy` handling (the fork's `resolveLazyLoadingProxy()`), 33 files differ | **keep** — upstream still lacks the proxy resolution and the FlexForm null guard |
| `studiomitte/solr-numbered-pagination` (fork tag 1.0.5) | Upstream tagged 1.0.5 on 2026-08-28 for TYPO3 14 and EXT:solr 14 | **keep** — upstream 1.0.5 still calls `$event->getPagination()->getMaxPageNumbers()` on the `PaginationInterface` EXT:solr 14 declares (the fork guards with `instanceof ResultsPagination`), and it has no `Resources/Private/`, while the lab's Search set sets `partialRootPath: 'EXT:solr_numbered_pagination/Resources/Private/Partials/'`. Not switched, so no form/search proof was needed. Note: the fork's tag has the same name as upstream's (1.0.5); Composer takes the fork because its VCS repository is listed before Packagist |

## 4. Gates

| Gate | Result |
|---|---|
| `composer validate --strict` | `./composer.json is valid` |
| `composer audit` | "No security vulnerability advisories found." (in2code packages from cached metadata) |
| `composer install --dry-run` | "Nothing to install, update or remove" |
| `runTests.sh -s composerValidate` / `composerAudit` | pass / pass |
| `runTests.sh -s phpLint` | pass, 125 files |
| `runTests.sh -s yaml` | "Validated 42 YAML files." |
| `runTests.sh -s phpstan` | "[OK] No errors" |
| `runTests.sh -s unit` | **431 tests, 47,601 assertions, 1 failure**: `AddressIconTest::testOverridePreservesPluginMetadataAndUnrelatedContentTypes` — the known failure caused by the uncommitted Typewright CType (same as WP1) |
| `runTests.sh -s frontend` | build ok, `npm audit`: found 0 vulnerabilities |
| `runTests.sh -s deployPins` | "Deployment pins agree with composer.lock (EXT:solr 14.0.2, Records List pair 2.0.3)." |
| `runTests.sh -s databaseSchema` | `"pending": []` |
| `runTests.sh -s siteLanguages` | "All 28 site base URLs answer 200." |
| `node --test 'Tests/JavaScript/*.test.mjs'` | 11 tests, 11 pass |
| Playwright, full suite from the host (1.65.2) | **121 passed, 5 skipped, 26 failed** — identical to the WP1 baseline. Failures: `home-proposal-switch` 8 and `stage-wall` 16 (the start page never got `sitepackage:home:stage-wall` locally), `usability-slogans` 2 (see below) |
| Playwright Powermail journeys (`check-powermail`'s E2E step) | 6 passed |
| `ddev check-powermail --no-reinstall` | **could not run**: it stops at once with "no in2code token file" even in the offline mode. Its parts were run one by one instead: patch declarations, validate, patches in the code (`patch -R --dry-run`), unit tests, the E2E journeys, audit; webcon_jev's unit tests ran in its own install (section 5) |
| Frontend `/`, `/de/`, `/features`, `/themes`, `/search`, `/blog`, `/desiderio-powermail-lab`, backend `/typo3/` | all 200 |

**Why the film failure is still there.** The brief expected `lab-update`'s film reseed to replace the
placeholder MP4s. It did not: 186 of the 188 MP4s under `public/fileadmin/films` are still the 1,809-byte
clips of 2 Dec, while `sys_file` still records the real films' size and sha1 (for example
`/films/usability-slogans-long/usability-slogans-long-fc4752ab.mp4`: 14,072,343 bytes, `08418b64…`; the tracked
source in `Resources/Private/Fixtures/Films/` has exactly that hash). `sitepackage:films:seed` compares the
sha1 in `sys_file` and therefore sees nothing to do. This predates WP2 and is not caused by it; it belongs to
WP0 step 6 / WP7. Fix: copy the tracked films over the placeholders (or delete the placeholders and their
`sys_file` rows) and reseed.

**WP1's cleanup inside `lab-update`** reported one problem: "DataHandler left 1 of 89
`tx_news_domain_model_news` row(s) in place: 4183" (report `var/db-cleanup/20261204-160950-lab-update.md`).
Otherwise it removed the replaced generation (274,207 → 234,339 rows, 669.6 → 505.3 MB). Listed for WP1.

**nr-vault, not caused by the update:** the one unexplained absent secret is `flue_anthropic_api_key`
(created 2026-08-06, never deleted, no row). `vault:doctor` keeps it critical; the remediation it names
(verify the audit chain with an `audit.view` identity, compare backups) is the owner's.

## 5. WP3 — in2code packages

### This repository

| File | Change |
|---|---|
| `Build/Scripts/mirror-to-gitlab.sh` | The Powermail and Powermail Conditions fork clones are no longer mirrored. They were kept "so older commits build": lab commits before 2026-11-20 fetch `git@gitlab.webconsulting.at:extensions/powermail.git` and `…/powermail_cond.git` (checked in `git show 83992403^:composer.json`). Those mirrors keep their content without the script pushing to them, and the forks get no new commits, so nothing needs the script entries; the comment now says the mirrors must not be deleted. `ai_assistant` stays as it was (not Powermail). |
| `patches/README.md` | Rewritten to what is true now: seven patches with their versions and evidence, a "Removed patches" table, the four-part tag section kept for friendlycaptcha only, a Powermail section without fork wording, "operators 100-104" → six operators 100–105 (the only place in the repository with that count), and the `git apply` trap |
| `packages/site_package/Build/Film/data/features.json` | Powermail feature: "Get the code" links to `github.com/in2code-de/powermail` instead of our fork; the install block configures the `in2code` Early Access repository (`https://in2code.repo.packagist.com/<organisation>/`, `only` the two packages), the token with `composer config --global --auth`, and requires `in2code/powermail:^14.2` and `studiomitte/friendlycaptcha:~2.3.0.4`. **The film is not re-rendered.** This file is an export of Desiderio's `ShowcaseFeatureDefinitions` (`Build/Film/export-features.php`): the next export overwrites it, and the feature page itself plus three FAQ answers in the same data ("Yes, through a maintained fork…", "Powermail, the forks and the Desiderio templates…", Jev: "…need the TYPO3 v14 forks of powermail and powermail_cond") still say "fork". They live in `packages/desiderio` (not touched by order) and in the translation memories, keyed by the English text; changing them is a Desiderio release |
| `docs/jev-forms-check-2026-10-12.md` | One dated note under the target line; the record itself is unchanged |

### webcon_jev 0.3.3 (`packages/webcon_jev`, uncommitted)

Cloned from `github.com/dirnbauer/typo3-webcon-jev` (main `37eb776`, one commit after v0.3.2). The path is
ignored by the lab (`.gitignore: /packages/*/`) and **not** linked into vendor.

| File | Change |
|---|---|
| `composer.json` | The two fork VCS repositories → one `in2code` composer repository (`only` the two packages); `require-dev`: `in2code/powermail ^14.2`, `in2code/powermail_cond ^14.0.1` (was `dev-typo3-v14`), `cweagans/composer-patches ^2.0`, `typo3/cms-scheduler ^14.3` (the functional tests load it; in2code's Powermail 14 no longer brings it); `extra.patches` applies `Build/patches/in2code-powermail-cond-evaluate-rule-event.patch` (copy of the lab's patch: 14.0.1 has no `EvaluateRuleEvent`, the six operators need it); `suggest` texts name the Early Access Packagist; `minimum-stability` `dev` → `stable` (it was `dev` only for the fork branch) |
| `composer.lock`, `patches.lock.json` | Resolved without a token from Composer's cached in2code metadata; dev packages updated (12 advisories before, none after) |
| `Build/Scripts/ci-drop-private-packages.sh` (new) | The lab's CI step for this repository: refuses outside GitHub Actions unless `--force`; removes the `in2code` repository, `extra.patches`, `patches.lock.json` and the two packages plus `cweagans/composer-patches` (`composer remove --dev --no-install`) |
| `Build/phpstan/without-powermail.neon` (new) | `phpstan.neon` plus one ignore: `class.notFound` errors naming `In2code\Powermail(Cond)?\`, nothing else |
| `.github/workflows/ci.yml` | `webfactory/ssh-agent` with `POWERMAIL_FORKS_DEPLOY_KEYS` and the source-install step removed from all four jobs; each runs the drop script before `composer install`; PHPStan uses the CI config; unit and functional tests `--exclude-group powermail` |
| `Tests/…/FormStateCollectorTest`, `DebugPanelTest`, `OptionalIntegrationsTest`, `ExampleSeederTest` | `#[Group('powermail')]` — the four classes that need Powermail installed |
| `README.md`, `Documentation/{Installation,Powermail,Configuration,Developers}/Index.rst`, `Documentation/guides.xml` | Fork links and wording replaced; "six operators (values 100–105)" (the README already said six); release 0.3.3 |
| `CHANGELOG.md` | 0.3.3 entry, "unreleased" |

Tests (container, PHP 8.5.13):

| Setup | validate | PHPStan | CGL | unit | functional (SQLite) | audit |
|---|---|---|---|---|---|---|
| With the in2code packages (patched 14.0.1) | valid | No errors | 0 of 125 files | 137 tests, 438 assertions OK | 91 tests, 814 assertions OK, 5 deprecations | clean |
| As CI runs it (drop script in a throw-away copy) | valid | No errors (`without-powermail.neon`) | — | 136 tests, 436 assertions OK | 79 tests, 623 assertions OK | clean |

Not done, as ordered: no commit, tag or push. Before the release: delete the `POWERMAIL_FORKS_DEPLOY_KEYS`
secret of that repository once the new CI is on `main`, and decide whether the `Documentation/Changelog`
(which ends at 0.3.0) gets the 0.3.x entries.

## 6. The day the token is back

```bash
# 1. Token, outside every repository, readable only by you
mkdir -p ~/.config/in2code
umask 077; pbpaste > ~/.config/in2code/eap-packagist-token   # token copied to the clipboard; never type it on a command line
chmod 600 ~/.config/in2code/eap-packagist-token

# 2. Development clones: lab-update refuses while they are linked
Build/Scripts/lab-link.sh --status
ddev exec Build/Scripts/lab-link.sh --restore webconsulting/desiderio     # and every other linked one

# 3. Update the two packages (reads the token file itself, never on a command line)
ddev lab-update in2code/powermail in2code/powermail_cond -W
ddev exec Build/Scripts/lab-link.sh webconsulting/desiderio               # relink each one restored in step 2

# 4. The full Powermail check (reinstall from in2code, patches in code, unit, E2E, audit, token scan)
ddev check-powermail
```

Then the five patch checks of section 3 on the new versions, each on a clean install without the patch
(GNU `patch -p1 -R` in the container, cache flush, check, `patch -p1` back):

| Patch | Check | Drop when |
|---|---|---|
| translated-plugin-form | submit `/de/desiderio-powermail/contact-de`, `/zh/desiderio-powermail/contact`, `/hu/desiderio-powermail/contact`; a `tx_powermail_domain_model_mail` row per language | a row exists without the patch |
| adwords-constant | `curl` the four contact pages: no `{$plugin` | the source is clean without the patch |
| evaluate-rule-event | the Jev matrix of section 3 (8 cases) and webcon_jev's `OptionalIntegrationsTest` | upstream ships `In2code\PowermailCond\Event\EvaluateRuleEvent` with the same contract (then also drop `Build/patches/` in webcon_jev) |
| site-set-prerender | `vendor/bin/typo3 site:sets:list` shows `in2code/powermail-cond`; `id="form-<uid>-actions"` on the Jev pages | both without the patch |
| frontend-wait-and-processed-event | `Tests/E2E/powermail.spec.js`; the Jev matrix sees `powermailcond:processed` | both without the patch |

A patch that no longer applies is rebased, not dropped (concept, risks). Afterwards `composer
patches-relock`, `patches-repatch`, `patches-doctor`, update `patches/README.md`, regenerate the
redaktion-dev files.

## 7. Files changed

This repository (uncommitted): `composer.json`, `composer.lock`, `patches.lock.json`, `package.json`,
`package-lock.json`, `patches/README.md`, `patches/apache-solr-for-typo3-solr-typo3-v14-backend-styles.patch`
(deleted), `patches/tests/netresearch-nr-vault-diagnostics-tests.patch` (deleted),
`Build/Scripts/mirror-to-gitlab.sh`, `packages/site_package/Build/Film/data/features.json`, `CHANGELOG.md`,
`README.md` (nr-vault 1.13, nr-mcp-agent 0.40, Node 26.12.1 — the README said 24 — platform PHP 8.5.13),
`docs/coolify-deployment.md` (platform 8.5.13; the nr-vault test-patch paragraph),
`docs/jev-forms-check-2026-10-12.md`, this report. Git-ignored: the three `.composer-redaktion-dev*` files.
`packages/webcon_jev` (separate repository, uncommitted): see section 5.

Not touched: the Typewright files, WP1's and WP7's files, `packages/desiderio` (18 uncommitted files, as
before), `packages/webcon_forms`, `packages/skillflow`, `packages/webcon_templates`.

Local database: reseeded by `lab-update` (content, translations, Jev examples, films, Solr). A temporary admin
`wp2-screenshots` (uid 77) for the backend screenshots and the seven test mails were deleted again.

## 8. For the owner

1. **nr-llm 0.55 / nr-landingpage 0.10** need new releases of skillflow, skillspector, image-workbench (and
   site_package's constraint). Worth a separate package?
2. **GitLab packages** `typo3-poppy` and `webcon-templates` could not be checked for newer tags: from this
   session the host has no usable key for `gitlab.webconsulting.at`. Run `ddev auth ssh` (or unlock the
   keychain key) and `ddev composer update webconsulting/typo3-poppy webconsulting/webcon-templates`.
3. **CI PHP** stays at 8.5.12 in `.github/workflows/quality.yml`; the platform is now 8.5.13. Raise the CI pin
   once setup-php offers 8.5.13 (not verifiable from here).
4. **Placeholder films** in `fileadmin` (186 of 188) and the stale `sys_file` hashes: a WP0/WP7 fix, see
   section 4.
5. **webcon_jev 0.3.3**: review, commit, tag; then remove the `POWERMAIL_FORKS_DEPLOY_KEYS` secret.
6. **Powermail film and feature page** still say "fork" in Desiderio's `ShowcaseFeatureDefinitions` and three
   FAQ answers: a Desiderio change, then re-export `features.json` and re-render the film.
7. **`flue_anthropic_api_key`**: the one secret nr-vault cannot account for (critical in `vault:doctor`).
