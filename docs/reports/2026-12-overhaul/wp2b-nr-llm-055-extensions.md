# WP2b — skillflow, skillspector, image-workbench against nr-llm 0.55

Follow-up to WP2 (`wp2-updates-and-patches.md`, section "Held back"), decided 2026-12-05 in section 14, point 7
of `docs/plans/2026-12-04-installation-overhaul-concept.md`. Done 2026-12-05 in the local DDEV lab (PHP 8.5.13,
TYPO3 14.3.12). Nothing committed, tagged or pushed; the lab itself (root `composer.json`/`composer.lock`,
database, `vendor/`) was not changed.

## Result

| Extension | Works with nr-llm 0.55.2 | Code changes | Next version | Files changed (uncommitted) |
|---|---|---|---|---|
| `webconsulting/skillflow` (`packages/skillflow`) | yes | none | **1.10.2** | 7 |
| `webconsulting/skillspector` (`packages/skillspector`, new clone) | yes | none | **1.2.5** | 6 |
| `webconsulting/image-workbench` (`packages/image_workbench`, new clone) | yes | none | **0.3.5** | 4 |

New constraint in all three: `^0.34 || ^0.35 || ^0.41.3 || ^0.51.1 || ^0.52 || ^0.53 || ^0.54 || ^0.55`.

Both missing repositories are public and were cloned over HTTPS into `packages/skillspector` and
`packages/image_workbench` (branch `main`, at `77f7e5b` = v1.2.4 and `a4a7fcc` = v0.3.4). `packages/skillflow`
was clean on `main` at `ad36f01` (v1.10.1) and is linked into the lab's `vendor/`.

## 1. What changed in nr-llm 0.51.1 → 0.55.2

Source: nr-llm's `CHANGELOG.md` at v0.55.2 and `git diff v0.51.1 v0.55.2` of
`https://github.com/netresearch/t3x-nr-llm` (281 files, 47 of them in `Classes/`).

| Release | Change consumers have to act on | Affects our three? |
|---|---|---|
| 0.52.0 | `AfterAiRecordWrittenEvent` / `AiLabelWriteEvent` listeners run before the commit and under the assignment scope; new `WriteOutsideTheAssignmentScope::run()` | No: none of the three listens to an nr-llm event |
| 0.52.1 | `ObservedChangeSet` gets optional constructor parameters; PHP 8.6 listed | No: not used |
| 0.53.0 | New dependency `open-telemetry/api ^1.7` (emits nothing without an SDK) | Only the dependency set: installs `open-telemetry/api` 1.13.0 + `open-telemetry/context` 1.7.0 |
| 0.54.0 / 0.55.0 / 0.55.1 | Content element drafts with child records, `ContentElementComposer` (`@api`, additive), `list_content_element_choices` tool | No |
| 0.55.2 | Versioning policy: from now on the middle number rises only for marked breaking changes, so `^0.55` admits later features and fixes. Fix: Claude 4.7+ models no longer get `temperature`/`top_p`. Security fix in the tool approval resume | No action; the Claude fix helps skillflow's nr-llm runner on newer Claude models |

No release in the range marks a deprecation or removal. `ext_tables.sql`, `Configuration/` (TCA, backend
modules, routes, icons, Services.yaml) and `Classes/Specialized/` are unchanged from 0.51.1 to 0.55.2.

### Where the extensions touch nr-llm, and the diff of each

Every nr-llm class the three reference (in `Classes/`, `Configuration/`, `Tests/`) is **byte-identical at every
tag from v0.51.1 to v0.55.2** (checked per tag: 0.52.0, 0.52.1, 0.53.0, 0.54.0, 0.55.0, 0.55.1, 0.55.2):

- **skillflow**: `LlmServiceManagerInterface`, `Service\Option\ChatOptions` (its parent `AbstractOptions` changed a
  doc comment only), `CompletionResponse`, `UsageStatistics`, `LlmConfiguration`, `OutputBudgetExhaustedException`,
  the skill domain (`Skill`, `SkillSource`, `SkillRepository`, `SkillSourceRepository`, `SkillSyncService`,
  `SkillAuditService`, `GitHubClientInterface`, `GitHubApiException`, `SyncResult`, `SyncStatus`,
  `SkillAuditEvent`); TCA on `tx_nrllm_skill`, relations from `be_users`/`sys_workspace_stage`/`tx_skillflow_run`
  to `tx_nrllm_skill`, the Solr set indexing `tx_nrllm_skill`, route `nrllm_skills`, icon `module-nrllm-skill`.
- **skillspector**: `LlmConfigurationRepository`; columns added to `tx_nrllm_skill` (TCA + `ext_tables.sql`),
  module position `after: nrllm`, route `nrllm_skills`, icon `module-nrllm-skill`.
- **image-workbench**: `Specialized\Image\DallEImageService`, `Specialized\Option\ImageGenerationOptions`,
  `Specialized\Exception\ServiceUnavailableException`, `BudgetExceededException`, the three `Guardrail*Exception`s;
  `ext_emconf.php` already allows `nr_llm` `0.34.0-0.99.99`.

## 2. What ran

Development install in each clone inside the container (`composer install`, `COMPOSER_HOME` with
`use-github-api: false`, no credentials), TYPO3 14.3.12, nr-vault 1.13.0, PHP 8.5.13. Functional tests on
**SQLite** (`typo3DatabaseDriver=pdo_sqlite`) so the DDEV database server was not touched; the extensions' CI uses
MariaDB. Nothing changed in nr-llm's schema in this range, so the driver does not bear on the question.

| | nr-llm 0.51.1 (baseline) | 0.52.1 | 0.53.0 | 0.54.0 | **0.55.2** |
|---|---|---|---|---|---|
| skillflow unit | 124 OK | 124 OK | 124 OK | 124 OK | **124 OK** |
| skillflow functional | 66 OK, 2 deprecations | same | same | same | **66 OK, 2 deprecations** |
| skillspector unit | 95 OK | 95 OK | 95 OK | 95 OK | **95 OK** |
| skillspector functional | 10 OK | 10 OK | 10 OK | 10 OK | **10 OK** |
| image-workbench unit | 27 OK | 27 OK | 27 OK | 27 OK | **27 OK** |
| image-workbench functional | 19 OK | 19 OK | 19 OK | 19 OK | **19 OK** |

Additionally at 0.55.2, all three: `composer validate --strict`, `composer audit` (no advisories), `php -l` over
`Classes Configuration Tests`, php-cs-fixer dry run (0 files), PHPStan (`phpstan.neon`, no errors); skillflow also
Rector and Fractor dry runs (nothing to change).

- The 2 skillflow deprecations are TYPO3 core calling its own `BackendUtility::isTableWorkspaceEnabled()`; same at
  0.51.1, not nr-llm.
- Left out: nothing. No test calls an LLM provider (skillflow's Anthropic runner test mocks HTTP; skillspector's
  credentials test maps strings), nothing was skipped (image-workbench's WebP tests ran, GD has WebP). Not re-run:
  the retained lines 0.34, 0.35, 0.41 (their part of the constraint is unchanged; CI still covers them).

Why 0.52, 0.53 and 0.54 are allowed too: the used surface is identical at each of those tags and the unit and
functional suites pass against their latest patch release. Allowing them keeps the constraint a contiguous range
from 0.51.1, like nr-mcp-agent and t3-cowriter do.

After the work, the lab's unit suite (`vendor/bin/phpunit -c Build/UnitTests.xml`, with skillflow still linked):
**444 tests OK** (the brief's 432 has since grown with other workers' tests); the frontend answers 200; the lab
still runs nr-llm 0.51.1.

## 3. Files changed (uncommitted)

### skillflow → 1.10.2

`composer.json` (constraint, `extra.typo3/cms.version`), `Documentation/guides.xml` (release),
`README.md` and `Documentation/Introduction/Index.rst` (supported lines), `Documentation/Upgrade/Index.rst`
(new 1.10.2 section), `.github/workflows/ci.yml` (functional matrix: nr_llm 0.55 on PHP 8.4 and 8.5),
`CHANGELOG.md`:

```markdown
## 1.10.2 — 2026-12-05

### Changed

- Allow nr-llm 0.52, 0.53, 0.54 and 0.55 alongside 0.34, 0.35, 0.41 and
  0.51. No code changes were needed: every nr-llm class Skillflow uses, the
  skill table and nr-llm's backend routes and icons are unchanged from 0.51.1
  to 0.55.2. PHPStan, Rector, Fractor, the unit tests and the functional tests
  pass against nr-llm 0.55.2 on TYPO3 14.3.12, and the unit and functional
  tests also against 0.52.1, 0.53.0 and 0.54.0. The functional tests run
  against 0.55 as well.
```

### skillspector → 1.2.5

`composer.json` (constraint, version), `Documentation/guides.xml`, `README.md` and
`Documentation/Installation/Index.rst` (constraint), `.github/workflows/ci.yml` (nr_llm 0.55 on PHP 8.4 and 8.5),
`CHANGELOG.md`:

```markdown
## 1.2.5 — 2026-12-05

### Changed

- Allow nr-llm 0.52, 0.53, 0.54 and 0.55 alongside the previously supported releases; no code changes were needed. The nr-llm classes this extension uses, the `tx_nrllm_skill` table and nr-llm's backend module, route and icon are unchanged from 0.51.1 to 0.55.2. PHPStan, the unit tests and the functional tests pass against nr-llm 0.55.2 on TYPO3 14.3.12; the unit and functional tests also against 0.52.1, 0.53.0 and 0.54.0.
- Test the nr_llm 0.55 line on PHP 8.4 and 8.5 in the functional CI matrix.
```

### image-workbench → 0.3.5

`composer.json` (constraint, version), `ext_emconf.php` (version), `Documentation/guides.xml`, `CHANGELOG.md`
(its CI has no nr-llm matrix; README says "0.34+", still true):

```markdown
## [0.3.5] - 2026-12-05

### Changed

- Allow nr-llm 0.52, 0.53, 0.54 and 0.55 alongside the previously supported releases. The image generation calls are unchanged: nr-llm's image service, its options and the exceptions the panel handles are identical from 0.51.1 to 0.55.2. PHPStan level 8, the unit tests and the functional tests pass against nr-llm 0.55.2 with nr-vault 1.13 and TYPO3 14.3.12; the unit and functional tests also against 0.52.1, 0.53.0 and 0.54.0.
```

Changelog dates say 2026-12-05; adjust them to the release day.

Left in the clones besides the changes, all git-ignored: a dev install (`vendor/`, `public/`, `var/`, only inside
the container, Mutagen does not sync them) and `composer.lock`, now at nr-llm 0.55.2. In `packages/skillflow`
the dev `vendor/` sits inside the linked package; the lab does not load it (its autoloader maps only `Classes/`).
`rm -rf packages/<clone>/{vendor,public,var,composer.lock}` inside the container removes them.

## 4. Rehearsal: the lab's dependency set with nr-llm 0.55.2

Done in the container in `/tmp/rehearsal-nrllm` (outside the repository) from copies of the lab's
`composer.json` and `composer.lock`:

- root: `netresearch/nr-landingpage` removed, `netresearch/nr-llm` `^0.55`, `skillflow ^1.10.2`,
  `skillspector ^1.2.5`, `image-workbench ^0.3.5`, scripts dropped;
- repositories: path repositories to the three clones (versions 1.10.2 / 1.2.5 / 0.3.5), a copy of
  `packages/site_package/composer.json` with nr-llm `^0.51.1 || ^0.52 || ^0.53 || ^0.54 || ^0.55`, and
  `packages/webcon_forms`. All other repositories (in2code, GitLab, the GitHub VCS ones) were left out: they serve
  only packages that stay at their locked version, which Composer takes from the lock file. So no token was needed;
- `COMPOSER_HOME` without credentials,
  `composer update netresearch/nr-llm netresearch/nr-landingpage webconsulting/skillflow webconsulting/skillspector webconsulting/image-workbench webconsulting/site-package --dry-run --no-plugins --no-scripts`.

Result: **resolves**.

```
Lock file operations: 2 installs, 6 updates, 1 removal
  - Removing netresearch/nr-landingpage (v0.8.4)
  - Upgrading netresearch/nr-llm (v0.51.1 => v0.55.2)
  - Locking open-telemetry/api (1.13.0)
  - Locking open-telemetry/context (1.7.0)
  - Upgrading webconsulting/image-workbench (v0.3.4 => 0.3.5)
  - Upgrading webconsulting/site-package (14.3.6 eedfaab => 14.3.6 ae87e3d)
  - Upgrading webconsulting/skillflow (v1.10.1 => 1.10.2)
  - Upgrading webconsulting/skillspector (v1.2.4 => 1.2.5)
  - Upgrading webconsulting/webcon-forms (0.1.0 25fbde0 => 0.1.0 465f7a8)
```

The `site-package` and `webcon-forms` lines are only path-repository references (the scratch copy, the other
worker's uncommitted edits), not version changes. nr-mcp-agent 0.40.0 and t3-cowriter 3.28.11 stay; both allow
0.55. With `--with-all-dependencies` the run fails only because site-package then pulls desiderio into the update
and the rehearsal had left desiderio's repository out; that is the rehearsal's setup, not a conflict.

## 5. Steps left for the owner

Per extension (in its clone, `main`):

1. **skillflow**: review `git -C packages/skillflow diff`, set the changelog date, commit (e.g. "release: 1.10.2"),
   tag `v1.10.2`, push `main` and the tag. Packagist picks it up from GitHub.
2. **skillspector**: same in `packages/skillspector`, tag `v1.2.5`.
3. **image-workbench**: same in `packages/image_workbench`, tag `v0.3.5` (plus a TER upload if it is published
   there; it has an `ext_emconf.php`).
4. Watch CI on each: the new nr_llm 0.55 matrix lines (skillflow, skillspector) run on MariaDB, which this check did
   not.

Then the lab (the later worker for nr-landingpage / site_package):

5. Decide on `netresearch/nr-landingpage` (remove, or 0.10 which needs nr-llm `^0.54 || ^0.55`).
6. Widen `packages/site_package/composer.json` (`netresearch/nr-llm` `^0.51.1` → at least `^0.55`) and the lab root
   (`netresearch/nr-llm` `^0.55`, `skillflow ^1.10.2`, `skillspector ^1.2.5`, `image-workbench ^0.3.5`).
7. `Build/Scripts/lab-link.sh --restore webconsulting/skillflow` (and the other linked ones) before Composer, as
   `lab-update` requires; `ddev composer update netresearch/nr-llm netresearch/nr-landingpage webconsulting/skillflow
   webconsulting/skillspector webconsulting/image-workbench webconsulting/site-package` (needs the in2code token in
   the lab's normal Composer home); `ddev typo3 extension:setup`; cache flush; relink.
   nr-llm 0.52–0.55 bring no schema change, so the database analyzer should find nothing from nr-llm.
8. Lab `CHANGELOG.md` / WP2 report: nr-llm 0.55.2 no longer held back.
