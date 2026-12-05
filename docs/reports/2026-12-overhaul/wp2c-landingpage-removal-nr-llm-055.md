# WP2c — nr-landingpage removed, nr-llm 0.55 in the lab

Decided by the owner on 2026-12-05 (section 14, point 7 of `docs/plans/2026-12-04-installation-overhaul-concept.md`):
`netresearch/nr-landingpage` leaves the lab with its content, and the lab moves to `netresearch/nr-llm` 0.55 in
the same Composer change. Done 2026-12-05 in the local DDEV lab (PHP 8.5.13, TYPO3 14.3.12, branch
`overhaul/2026-12`). Nothing committed, pushed or tagged; nothing run against production; no provider called.

Snapshots: `pre-landingpage-removal` (before anything), `db-cleanup-20261205-083914` (taken by
`ddev lab-db-cleanup --execute` before it purged the soft-deleted rows).

## Result

| | Before | After |
|---|---|---|
| `netresearch/nr-llm` | 0.51.1 | **0.55.2** (newest release; no `why-not` needed) |
| `netresearch/nr-landingpage` | 0.8.4 | **removed** |
| `webconsulting/skillflow` | 1.10.1 | **1.10.2** (linked to `packages/skillflow` again) |
| `webconsulting/skillspector` | 1.2.4 | **1.2.5** |
| `webconsulting/image-workbench` | 0.3.4 | **0.3.5** |
| `open-telemetry/api`, `open-telemetry/context` | — | **1.13.0**, **1.7.0** (new, required by nr-llm 0.53+) |
| `netresearch/nr-mcp-agent`, `netresearch/t3-cowriter` | 0.40.0, 3.28.11 | unchanged (both allow 0.55) |
| Locked packages | 221 | 222 |
| Backend module "Landing Pages" / "Content Workspace" | in the Web menu | gone; the old URL falls back to the dashboard |
| Schema left by nr-landingpage | — | 6 tables, 6 columns + 2 indexes on `pages` (all empty), **not dropped** |

## 1. Inventory (before)

What nr-landingpage 0.8.4 brings (`ext_tables.sql`, `Configuration/`, `ext_localconf.php`): six tables, six
passthrough columns on `pages`, an item `landingpage_image` in the `placements` select of `tx_nrllm_task`, two
backend modules (`nr_landingpage` "Landing Pages", `nr_landingpage_workspace` "Content Workspace", both under
Web), a context-menu provider, four FormEngine nodes, two DataHandler hooks, two frontend middlewares (AI label,
review page below `/nr-landingpage/review`), a site set `netresearch/nr-landingpage` and an extension
configuration (`workspace.*`). It has **no content types**: nothing in `tt_content` is of its making.

| Where | Found |
|---|---|
| `tx_nrlandingpage_domain_model_template` | 4 rows (the shipped templates Product Launch, Event, Creative One-Pager, SaaS Feature; pid 0, imported by the extension itself) |
| `tx_nrlandingpage_workspace_draft`, `_link`, `_session`, `_comment`, `_audit` | 0 rows each |
| `pages.tx_nrlandingpage_*` (6 columns) | all at their defaults in all 1,121 rows: no generated page |
| `tx_nrllm_task.placements` = `landingpage_image` | 0 |
| `tt_content` of its types | 0 (it has none) |
| Pages that exist only for it | none |
| `be_groups` | uid 1 `main`: `groupMods` held `nr_landingpage,nr_landingpage_workspace` (granted by `AiStackSeeder::EDITOR_MODULES`) |
| `be_users` (`userMods`, `uc`) | none |
| `sys_registry` | 2 rows: `nr_landingpage/shippedTemplatesImported`, `extensionDataImport/nr_landingpage:ext_tables_static+adt.sql` |
| `tx_scheduler_task`, `sys_template`, `sys_history`, `sys_log`, nr-llm/nr-mcp-agent/cowriter tables | nothing that names it |
| `sys_refindex` | nothing pointing at its tables |
| Site sets | `config/sites/desiderio/config.yaml` depended on `netresearch/nr-landingpage` |
| `config/system/settings.php` (git-ignored) | `EXTENSIONS/nr_landingpage/workspace` (5 values) |
| fileadmin | `user_upload/netresearch-talk/landingpage-backend.png` (sys_file 3063, 4 references: the talk section "From briefing to page draft" in en/de/zh/hu) and `landingpage-preview.png` (sys_file 3064, unreferenced), with metadata and 15 processed files |
| Talk page `/ai/netresearch-talk` (9195) | section `nrtalk:possibilities:s08_backend` (tt_content 205719 + 3 translations) with the screenshot above, presented as "Our screenshot from this lab's installation of the same extension" |
| `packages/site_package` | `AiStackSeeder::EDITOR_MODULES`, `Translation/FormalGermanLabels.php` + `Resources/Private/Language/Overrides/de.nr_landingpage_db.xlf`, the comment in `ext_localconf.php`, `Tests/Unit/Translation/FormalGermanLabelsTest.php`, the talk data (`00-hub.payload.json`, `image-slots.json`, `lab-status.json`, the de/zh/hu fragments) and the two PNGs in `Resources/Public/Images/NetresearchTalk/` |
| `Build/Film` (`data/features.json`, film modules, narration), film fixtures, transcripts | nothing names it (details in section 7) |
| `Tests/E2E`, `Tests/JavaScript`, `.ddev/`, `Build/` | nothing |
| `README.md`, `docs/` | README stack table ("landing pages"), `docs/ai-chat.md` (group modules, German labels), `docs/netresearch-talk.md` (screenshots), reports and the concept (history, left) |
| Other clones in `packages/` | nothing |

## 2. What was removed (database and files)

Removed while the extension's TCA was still loaded, with DataHandler as the CLI admin (`/tmp/remove-landingpage.php`
in the container, one-off, deleted afterwards): the 4 templates, tt_content 205719 (its 3 translations followed),
the two modules from `be_groups` 1; then the two files through the FAL API (`ResourceStorage::deleteFile`), the two
registry rows through `Registry::remove()`. Then `ddev lab-db-cleanup --execute --step=deleted` purged the
soft-deleted rows, the two probe elements of the earlier check included.

| Table / place | Rows removed |
|---|---|
| `tx_nrlandingpage_domain_model_template` | 4 |
| `tt_content` | 6 (4 talk section en/de/zh/hu + the 2 soft-deleted probe elements) |
| `sys_file_reference` | 4 |
| `sys_file` / `sys_file_metadata` / `sys_file_processedfile` | 2 / 2 / 15 |
| fileadmin | 2 PNGs and their processed copies |
| `sys_registry` | 2 |
| `be_groups` | 1 row updated: `groupMods` now `netresearch_ai,nr_mcp_agent_chat,cowriter_status` |
| `sys_history` | the 12 rows this removal wrote for records that no longer exist (the be_groups change is kept, uid 57118) |
| `sys_refindex` | 2 stale rows of the deleted file metadata |
| `config/system/settings.php` | `EXTENSIONS/nr_landingpage` (`typo3 configuration:remove`) |

Left: 4 `sys_log` rows "Record tx_nrlandingpage_domain_model_template:n was deleted" and the CLI exception rows of my
first two script attempts (a wrong bootstrap call); log, not content. `lab-db-cleanup --step=deleted` afterwards:
nothing to do (only the workspace versions it always keeps).

## 3. The Composer change

Run like `lab-update` runs Composer: the in2code token read from `~/.config/in2code/eap-packagist-token` into
`COMPOSER_AUTH`, handed to `docker exec -e COMPOSER_AUTH` by name (never printed, never on a command line, never in
a file), `COMPOSER_DISCARD_CHANGES=true`. `webconsulting/skillflow` was restored from its link first
(`lab-link.sh --restore`) and linked again afterwards; desiderio and webcon-templates stayed linked (not part of
the update; their links were not touched). The GitLab warnings for typo3-poppy and webcon-templates appeared as
expected; neither was updated.

`composer.json`: `netresearch/nr-landingpage` removed; `netresearch/nr-llm` `^0.51.1` → `>=0.51.1 <2.0`;
`webconsulting/image-workbench` `^0.3.5`, `skillflow` `^1.10.2`, `skillspector` `^1.2.5`.
`packages/site_package/composer.json`: `netresearch/nr-llm` `^0.51.1` → `>=0.51.1 <2.0`.

```
composer update netresearch/nr-llm netresearch/nr-landingpage webconsulting/skillflow \
  webconsulting/skillspector webconsulting/image-workbench webconsulting/site-package --no-interaction
Lock file operations: 2 installs, 5 updates, 1 removal
  - Removing netresearch/nr-landingpage (v0.8.4)
  - Upgrading netresearch/nr-llm (v0.51.1 => v0.55.2)
  - Locking open-telemetry/api (1.13.0)
  - Locking open-telemetry/context (1.7.0)
  - Upgrading webconsulting/image-workbench (v0.3.4 => v0.3.5)
  - Upgrading webconsulting/site-package (14.3.6 eedfaab => 14.3.6 ae65f5e)
  - Upgrading webconsulting/skillflow (v1.10.1 => v1.10.2)
  - Upgrading webconsulting/skillspector (v1.2.4 => v1.2.5)
```

The `site-package` line is the path repository's reference, not a version. A comparison of the old and the new
`composer.lock` shows exactly these eight entries changed, nothing else. `patches.lock.json` is unchanged.
After the run: `rm -rf /tmp/opcache/*`, `composer dump-autoload`; `autoload_static.php` and `autoload_files.php`
both contain TYPO3's `autoload-include.php`.

Why `>=0.51.1 <2.0`: the owner's rule "always use the newest version"; `composer validate --strict` refuses an
unbounded constraint, and `^0.55` would stop at 0.56. (nr-llm 0.55.2 also changed its policy: the middle number
now rises only for marked breaking changes.)

## 4. nr-llm 0.51.1 → 0.55.2 in the lab

| Check | Result |
|---|---|
| `extension:setup` | ran, all extensions set up |
| `upgrade:list` | "No wizards available." `upgrade:list --all`: nr-llm 0.55.2 registers the same five wizards as 0.51.1 (compared against the 0.51.1 dist in Composer's cache). `nrLlm_dataClassEnforcementObserveForExisting` shows AVAILABLE but is not needed: the lab already stores `tools.dataClassEnforcement = enforce` |
| Database analyzer (`Build/Scripts/check-database-schema.php`) | `{"pending": []}` |
| `sitepackage:db:cleanup --step=schema` (dry run) | only nr-landingpage's leftovers (section 5); nothing from nr-llm |
| `ext_tables.sql`, `Configuration/` (TCA, modules, routes, icons, services) | byte-identical between 0.51.1 and 0.55.2 |
| New in `Classes/` | `Observability/` (OpenTelemetry, emits nothing without an SDK), `Provider/Claude/`, `GenAiTracingMiddleware`, the read-only tool `list_content_element_choices`, `Tool/ContentType/`, `WriteOutsideTheAssignmentScope`, `ToolTelemetry` |

The lab's own code against the changes in the wp2b report:

| Where | Uses | Effect of 0.52–0.55 |
|---|---|---|
| `site_package/Classes/AiStack/NrLlmToolStates.php`, `ToolPolicy.php`, `AiStackSeeder.php` | `ToolRegistry`, `ToolStateRepository`, `ToolGroupStateRepository`, `ToolApprovalRule`, `RemoteToolInterface`; writes `tx_nrllm_task`/`_configuration` | all five classes byte-identical to 0.51.1. The new reader `list_content_element_choices` keeps nr-llm's shipped state, as `ToolPolicy` intends for new tools. `sitepackage:seed-ai-stack --dry-run`: no tool or group change planned (it does plan 2 prompt updates, see section 9) |
| `Classes/Command/GenerateLlmImageExampleCommand.php` | `DallEImageService`, `ImageGenerationOptions` | identical |
| `Classes/Command/ConfigureAiExamplesCommand.php` (seeds providers, models, configurations) | nr-llm tables by name | schema and TCA identical |
| `Configuration/Services.yaml`, the Solr skill index (`tx_nrllm_skill`) | table name, alias | identical |
| `config/sites/desiderio/config.yaml` | no nr-llm setting | — |
| Event listeners on `AfterAiRecordWrittenEvent` / `AiLabelWriteEvent` (0.52 behaviour change) | none in the lab | — |
| Claude temperature fix (0.55.2) | the lab has one provider, OpenAI (7 models) | — |
| OpenTelemetry (0.53) | no SDK registered | nothing emitted |

Backend modules (a real login in Chromium as the one-run admin of `webcon-forms:e2e-user`, removed afterwards;
no conversation started, no provider request sent):

| Module | Answer | Records |
|---|---|---|
| nr-llm Providers | 200 | 1 row (OpenAI) |
| nr-llm Models | 200 | 7 rows (gpt-5-mini, gpt-image-2, …) |
| nr-llm Configurations | 200 | 13 table rows (12 configurations: Content Assistant, Backend AI Chat, …) |
| nr-llm Tasks | 200 | 11 rows ("Tasks (11)") |
| nr-llm Tools | 200 | lists `create_content_element_draft` and the new `list_content_element_choices` |
| nr-llm Overview / Analytics | 200 | dashboard (6 requests, 21,478 tokens in 30 days) / 38 rows |
| AI Chat (nr-mcp-agent) | 200 | `nr-chat-app` renders (checked by `nr-chat-shadcn-skin.spec.js`) |
| Cowriter status (t3-cowriter) | 200 | 41 rows |
| Module menu | 75 entries | no `nr_landingpage*`, no "Landing Pages"; `/typo3/module/web/nr_landingpage` lands on the dashboard |

## 5. What stays in the schema for the cleanup (not dropped)

`ddev exec vendor/bin/typo3 sitepackage:db:cleanup --step=schema` (dry run) after the removal; before it the same
step found nothing (0 items):

| Tables to drop (6) | Rows | MB |
|---|---|---|
| `tx_nrlandingpage_domain_model_template` | 0 | 0.03 |
| `tx_nrlandingpage_workspace_audit` | 0 | 0.03 |
| `tx_nrlandingpage_workspace_comment` | 0 | 0.05 |
| `tx_nrlandingpage_workspace_draft` | 0 | 0.03 |
| `tx_nrlandingpage_workspace_link` | 0 | 0.06 |
| `tx_nrlandingpage_workspace_session` | 0 | 0.06 |

Columns on `pages` (1,121 rows, all at their defaults): `tx_nrlandingpage_briefing_data`,
`tx_nrlandingpage_config_hash`, `tx_nrlandingpage_generated_at`, `tx_nrlandingpage_source_page_uid`,
`tx_nrlandingpage_template_uid`, `tx_nrlandingpage_workspace_ref`; indexes `idx_template_uid`, `idx_workspace_ref`.
In total 14 items. Nothing else is suggested.

## 6. Every place that named the extension

| File | Change |
|---|---|
| `composer.json`, `composer.lock` | requirement removed, constraints as in section 3 |
| `packages/site_package/composer.json` | nr-llm `>=0.51.1 <2.0` |
| `config/sites/desiderio/config.yaml` | set dependency `netresearch/nr-landingpage` and its half of the comment removed (browser-ai stays); the diff holds only this change |
| `config/system/settings.php` (git-ignored) | `EXTENSIONS/nr_landingpage` removed |
| `packages/site_package/Classes/AiStack/AiStackSeeder.php` | `nr_landingpage`, `nr_landingpage_workspace` out of `EDITOR_MODULES` |
| `packages/site_package/Classes/Translation/FormalGermanLabels.php` | override entry and doc comment |
| `packages/site_package/Resources/Private/Language/Overrides/de.nr_landingpage_db.xlf` | deleted |
| `packages/site_package/ext_localconf.php` | comment ("Landingpage") |
| `packages/site_package/Tests/Unit/Translation/FormalGermanLabelsTest.php` | package out of `PACKAGES`; the domain assertion now uses nr-mcp-agent's `locallang_dashboard.xlf` (`nr_mcp_agent.dashboard`) |
| `packages/site_package/Resources/Private/Data/Content/netresearch-talk/00-hub.payload.json` | record `NEW_nrtalk_possibilities_s08_backend` removed |
| `…/netresearch-talk/image-slots.json` | slot `landingpage-backend.png` removed (6 slots) |
| `…/netresearch-talk/lab-status.json` | new label `removed` ("Not installed: removed from this lab in December 2026"), `nr-landingpage: removed`. No page uses `{{labstatus:…}}` cells today (the stack subpage does not exist), so no label has de/zh/hu entries and none was added |
| `…/Translations/desiderio/{de,zh,hu}.d/netresearch-talk.json` | the 3 strings of the removed section |
| `packages/site_package/Resources/Public/Images/NetresearchTalk/landingpage-backend.png`, `landingpage-preview.png` | deleted (the preview was unused) |
| `README.md` | stack table: nr-llm `0.55`, "landing pages" removed |
| `docs/ai-chat.md` | group modules; "nr-mcp-agent and nr-llm ship German labels with du" |
| `docs/netresearch-talk.md` | six screenshots; one sentence on the removed section |
| `Tests/Unit/NetresearchTalk/TalkPayloadTest.php` | unchanged: its regex `landingpage-preview-detail-2026` guards against Netresearch's own captures, still valid |
| `CHANGELOG.md`, the concept, `docs/reports/…` (wp2, wp2b, wp7-film-batch) | not changed (history; changelog text proposed below) |

None of the files with other workers' uncommitted changes (Typewright, films, redaktion-dev) named the extension;
none of them was touched.

## 7. Page and film texts that advertise or show it

Removed from the page (data and database, all four languages):

- `/ai/netresearch-talk`, section "From briefing to page draft" (de "Vom Briefing zum Seitenentwurf"): "In the
  backend — The generated page fields remain editable in the backend.", screenshot alt "Page fields of a draft
  that Landingpage generated in this lab", caption "Our screenshot from this lab's installation of the same
  extension."

Still on the talk page (they render what the talk says about Netresearch's modules, not a claim about this lab;
left as they are, the owner may decide otherwise):

- `nrtalk:article:use_cases`: "**Landingpage** uses a brief to draft a page whose fields editors can revise."
- `nrtalk:article:modules`: "Add an editor tool, a page drafting tool or the backend agent as your use case
  requires."
- `nrtalk:sources:s36`, "Applications and descriptions": link "Landingpage" → `https://github.com/netresearch/nr-landingpage`.
- `nrtalk:possibilities:s07` (AI chat): "For example, have it create a page draft" — the chat's own draft tool, not
  nr-landingpage.

Films (not re-rendered, narration untouched):

- No transcript, narration (`Build/Film/audio/*/narration.json`), film module (`Build/Film/films/*.mjs`),
  `Build/Film/data/features.json` or film fixture names nr-landingpage, "Landing Pages" or "Content Workspace".
- `skills-security-operations`, re-captured still at 49–57 s (Users module, "Backend user groups"): its module
  menu shows "Landing Pages" and "Content Workspace" (`docs/reports/2026-12-overhaul/wp7-film-batch.md:101`). A
  picture, not a text; it will differ in the remake.
- Other films with the backend module menu in view were not checked frame by frame.

Not the extension: the many "landing page(s)" in Desiderio's copy (Hero & Landing Intros, pricing, testimonials,
Astryx menus, the blog tag "Landingpages") describe Desiderio's elements and were left alone.

## 8. Checks

| Check | Result |
|---|---|
| `composer validate --strict` (lab, site_package) | valid, valid |
| `composer audit` | no advisories |
| `ddev check-powermail --no-e2e` | PASS (patch declarations, validate, in2code lock match, reinstall with all patches, patched code, Powermail unit tests, Jev unit tests 137, audit, no token left) |
| `patches.lock.json` | unchanged |
| `cache:flush` | done |
| Frontend | `/` 200, `/de/` 200, `/ai` 200, `/ai/netresearch-talk` 200 (no "From briefing" any more), `/ai/nr-llm-manual` 200, `/typo3/` 200, `/nr-landingpage/review` 404 |
| Backend | section 4: all nine module pages 200 with their records, no landing page module |
| Unit suite `vendor/bin/phpunit -c Build/UnitTests.xml` | **444 tests OK** (47,612 assertions); the filtered run of FormalGermanLabels, TalkPayload, AiStackSeeder: 34 OK |
| PHPStan `vendor/bin/phpstan analyse --no-progress` | no errors |
| `node --test 'Tests/JavaScript/*.test.mjs'` | 11 pass, 0 fail |
| Playwright `stage-wall.spec.js`, `netresearch-talk.spec.js`, `nr-chat-shadcn-skin.spec.js` (desktop + mobile, chat spec with the one-run admin) | **47 passed, 1 skipped** (the chat skin on mobile: desktop only by design) |
| `lab-link.sh --status` | skillflow, desiderio, webcon-templates linked, as before |
| Seeders | none run (only `sitepackage:seed-ai-stack --dry-run`), so no `stage-wall` rerun needed |

## 9. Open points for the owner

1. **Schema cleanup**: drop the 6 tables and 6 columns/2 indexes of section 5 (`ddev lab-db-cleanup --execute
   --step=schema`), when you have read this.
2. **Production** was not touched. Its database still has the 4 templates, the talk section s08 in 4 languages,
   the group's two module entries, the registry rows, the two PNGs in fileadmin and the schema. The deploy itself
   is safe (the site set no longer depends on nr-landingpage; `settings.php.example` never named it), but the
   content removal of section 2 has to be done there too, or by the next reseed/talk seed plus cleanup.
3. **The talk page**: I removed the whole section "From briefing to page draft" because its only lab claim (our
   screenshot of our installation) is no longer true. Alternatives: keep the slide as text without the screenshot,
   or link Netresearch's demo. The three mentions in section 7 that stay are the talk's description of the module.
4. **`sitepackage:seed-ai-stack --dry-run`** plans two prompt updates (`backend-ai-chat` uid 16, `translate-de`
   uid 22). They come from the seeder's prompts vs. the database, not from nr-llm 0.55; not applied.
5. **Solr**: the removed talk section may still be in the search index until the next
   `sitepackage:solr:reindex --index` (lab-update runs it).
6. **Redaktion-dev profile** (`.composer-redaktion-dev.json`/`.lock`, git-ignored, local): still list
   nr-landingpage 0.8.4 and nr-llm 0.51.1. Regenerating the lock needs GitLab; whoever uses the profile rebuilds it
   as in WP2.
7. **skillflow clone** is linked on its local branch `ci-rector-2.9.3` (one commit ahead of v1.10.2), as before.
8. `docs/ai-content-examples.md` still names nr-llm `0.35.0` in its table (older than this work; not changed).

## 10. Proposed changelog text

```markdown
### nr-llm 0.55, nr-landingpage removed — 2026-12-05

- `netresearch/nr-llm` 0.55.2 (was 0.51.1), with `open-telemetry/api` 1.13.0
  and `open-telemetry/context` 1.7.0, which it now requires (nothing is emitted
  without an OpenTelemetry SDK). The lab and site_package require
  `>=0.51.1 <2.0`, so later nr-llm releases come with a plain update.
  Skillflow 1.10.2, Skillspector 1.2.5 and Image Workbench 0.3.5, released for
  it, are installed. No schema change, no new upgrade wizard; every nr-llm
  class the lab uses is unchanged.
- `netresearch/nr-landingpage` is removed with its content: the backend
  modules "Landing Pages" and "Content Workspace", the four shipped templates,
  the group `main`'s access to both modules, its site set and settings, the
  German label override, and the talk section "From briefing to page draft"
  with its screenshot on /ai/netresearch-talk (en, de, zh, hu). Its six empty
  tables and six columns on `pages` stay until the schema cleanup
  (`docs/reports/2026-12-overhaul/wp2c-landingpage-removal-nr-llm-055.md`).
```
