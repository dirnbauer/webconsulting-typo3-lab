# Installation overhaul: database, versions, in2code packages, Form Studio, Desiderio × UI SDK, menu options, films

Concept, written 2026-12-04 by the planning thread (Fable 5.2). Execution split as requested: **design work by
Fable 5.2**, **everything else by Opus 5.5 workers**. This file is the single source of truth for the work;
every worker reads sections 1, 2 and 10 in full and the section of its work package.

Nothing in this concept has been implemented. No record was deleted, no package updated, nothing committed.

## 0. What was asked, in one table

| # | Request | Lands in |
|---|---|---|
| 1 | Clean up the database: delete data that is not needed, above all `deleted=1` | WP1 (section 4) |
| 2 | Update every version, TYPO3 core and extensions; mind the patches, drop the ones no longer needed | WP2 (section 5) |
| 3 | Powermail and Powermail Conditions from in2code's private Packagist | WP3 (section 6) |
| 4 | Own interface to create Powermail forms: settings (default sender, storage folder, …), management (name, delete, …), pages and fields, very easy conditions, Jev conditions, an interface for Jev too | WP4 (section 7) |
| 5 | Update the Desiderio content elements with Vercel's UI SDK where possible; templates stay static, extra JS allowed; follow the style guide | WP5 (section 8) |
| 6 | The style guide built on shadcn/create still lacks the two menu controls (Menu, Menu Accent) | WP6 (section 9) |
| 7 | Optimise the product films, see Wissensbasis 6547 and newer articles | WP7 (section 10) |
| 8 | Concept first with Fable, design with Fable, the rest with Opus | section 11 |

## 1. Ground truth (verified 2026-12-04)

### 1.1 The checkout is not in a workable state — this comes before everything else

| Finding | Evidence | Consequence |
|---|---|---|
| Local `main` is **21 commits behind** `origin/main` (HEAD `06735891`, 21 Nov; origin `d1fc0483`, 30 Nov) | `git status -sb` after fetch | All work must start from `origin/main` |
| The 95 "uncommitted changes" are three different things | compared against `origin/main` | see next three rows |
| – the Netresearch talk consolidation | files equal `origin/main` (released from a temporary worktree on 30 Nov) | already upstream; disappears after the fast-forward |
| – **Typewright connector, work in progress** (30 Nov 04:39–04:45): `SeedTypewrightConnectorCommand.php`, `TypewrightDiagram.fluid.html`, `Data/Content/typewright/`, three translation files, `typewright-diagram.css`, `Resources/Public/Diagrams/`, small additions in `setup.typoscript` and `TCA/Overrides/tt_content.php` | not in `origin/main` | **must be preserved**; it is not part of this overhaul |
| – **every MP4 in the repository is a placeholder** | 260 files, all the same 1,810-byte clip (160×90, 1 s, no sound), written 2 Dec 18:06–18:10; 64 of them tracked here, 1 in `packages/desiderio`, 1 in `packages/webcon_templates`, 76 under `public/fileadmin` | the real films are intact in Git; nothing in the repository produces these stubs, so who made them and why is unknown |
| `vendor/` does not exist (host and container) | Mutagen volume was created anew at 13:41 today | TYPO3 cannot run; no CLI, no backend |
| The in2code token is not on this machine | `~/.config/in2code/eap-packagist-token` missing, no `auth.json`, no `COMPOSER_AUTH` | `composer install` works from the Composer cache (both locked zips are cached), `composer update` of the two packages does not |
| DDEV's SSH agent has no key for `gitlab.webconsulting.at` | `composer install` stops at `webconsulting/typo3-poppy` | the host can reach GitLab (keychain); the container cannot until `ddev auth ssh` |
| `gh` is not logged in | `gh repo clone` refused | public GitHub repositories still clone over HTTPS |
| No other thread works in this checkout | T3 thread list; four stale worktrees are marked prunable | safe to reorganise |

### 1.2 Database (local DDEV, MariaDB 10.11)

396.8 MB in 532 tables.

| What | Numbers |
|---|---|
| Soft-deleted rows | about 24,000 in 70 tables. Largest: `tx_powermail_domain_model_field` 8,476 of 8,908 (95 %), `tx_news_domain_model_news` 3,028 of 3,178, `sys_file_reference` 2,157 of 10,096, `tx_powermail_domain_model_page` 1,582 of 1,666, `tx_skillflow_file` 1,232 of 1,233, `tx_powermail_domain_model_form` 862 of 910, `pages` 201 of 1,344 |
| Cause | every reseed (`ddev lab-update`) soft-deletes and recreates its records; nothing ever removes the old generation |
| `tt_content` | 193.7 MB for 10,054 rows, **945 columns**, no deleted rows, no orphans |
| `sys_refindex` | 92,907 rows, 49.8 MB |
| Logs | `tx_abilities_trace` 32,585 rows (8.9 MB), `tx_nrvault_audit_log` 5,033 rows (hash-chained, must stay), `sys_log` and `sys_history` already empty |
| Processed files | `sys_file_processedfile` 6,468 rows |
| Tables without an owner | `index_*` (indexed_search is not installed; 21,280 + 9,241 + … rows), `cache_opentagbridge*`, `cache_webcon_ai_assistant_tools*`; the full list needs the schema analyser, which needs `vendor/` |
| Workspaces | 15 records, 12 deleted ("VEE integration …"); 15 `tt_content` rows live in workspace 4 |
| Other | 978 redirects (8 deleted), 23 locked-record rows, 11 of 17 backend users deleted |

Production (Coolify) was not inspected. Nothing here touches it.

### 1.3 Versions and patches

- TYPO3 `^14.3.12`, PHP platform 8.5.12, 189 locked packages plus 29 dev. Which are outdated could not be listed
  without `vendor/` and the token; WP2 starts with that list.
- Eight patches in `composer.json`: Powermail 2, powermail_cond 3, solr 1 (CSS only), nr-vault 1, t3g/blog 1
  (icons). `patches/tests/netresearch-nr-vault-diagnostics-tests.patch` is not applied by Composer.
- Two forks remain: `studiomitte/friendlycaptcha` (`~2.3.0.4`) and `studiomitte/solr-numbered-pagination`.

### 1.4 Powermail and powermail_cond

- **Already installed from in2code's Early Access Packagist since 20 Nov**: `in2code/powermail` 14.2.0 and
  `in2code/powermail_cond` 14.0.1, dist URLs on `in2code.repo.packagist.com/webconsulting`, repository limited to
  the two packages. Public Packagist still ends at 13.4.0 and 13.1.3.
- What is left of the fork era: `Build/Scripts/mirror-to-gitlab.sh:42-48` (fork clones), the four-part fork tag
  section in `patches/README.md`, fork install commands in `Build/Film/data/features.json:1829,1955` (shown in the
  Powermail film), webcon_jev's `require-dev` (`in2code/powermail_cond: dev-typo3-v14`) and `suggest` texts, the
  webcon_jev CI that installs the forks over deploy keys, `docs/jev-forms-check-2026-10-12.md:33`.
- `patches/README.md` says "operators 100-104"; `JevOperator` has six, 100–105.

### 1.5 Forms today

- Data model: form → pages (inline) → fields (inline). 18 field types (`input`, `textarea`, `select`, `check`,
  `radio`, `submit`, `captcha`, `reset`, `text`, `content`, `html`, `password`, `file`, `hidden`, `date`,
  `country`, `location`, `typoscript`) plus `friendlycaptcha`.
- Conditions: one condition container per form → conditions (target field or page, action, AND/OR) → rules
  (start field, operator, value or other field). Ten operators, 0–9. Action `un_hide` means "show when the rules
  match, hide otherwise"; `hide` is the reverse. Evaluated on the server through `condition.json` (page type 3132),
  with a loop limit for conflicting conditions.
- webcon_jev adds six rule operators (choice is / is not, score at least / below, likelihood above / below) with
  the rule fields `tx_webconjev_decision`, `_question`, `_expect`, `_threshold`, and two form fields for routing
  (`tx_webconjev_routing_decision`, `_routing_question`). Its own module is **Admin → Jev decisions** (decisions
  with editor and playground, run log, connection), admin only, live workspace only, with a JSON API
  (`/webcon-jev/decision/save`, `/delete`, `/playground`, `/ping`).
- Editors build forms and conditions in the list module, in nested inline records. There is no dedicated storage
  folder: the six demo forms live on the "Powermail Lab" page itself, the Jev forms below page 712.
- Sender and receiver are set twice: in each plugin's FlexForm and in the TypoScript of the
  `webconsulting/desiderio-powermail` set (`office@webconsulting.at`). There are no Powermail site settings.

### 1.6 Desiderio (4.39.0)

- 244 content elements (Content Blocks), 63 Fluid 5 components, Tailwind 4.3.3, shadcn tokens.
- All behaviour is one hand-written script, `Resources/Public/Js/desiderio.js` (2,477 lines), bound to `data-d-*`
  attributes: accordion, tabs, gallery, theme switch, menus with three levels and a safe pointer path, Priority+
  navigation, header search, consent, pricing slider, about 500 lines of Powermail validation, scroll controls,
  dialog, copy link, autoplay video.
- Rules that bind every change (`CONTRIBUTING.md`, 93 unit test files): tokens only, no inline scripts, idempotent
  shared JS, typed Fluid arguments, atomic layering, audit categories at zero, generated assets committed.
- **Menu and Menu Accent already exist** as site settings since 4.26.0 (`desiderio.shadcn.menuColor`: preset,
  default, inverted, default-translucent, inverted-translucent; `menuAccent`: preset, subtle, bold), decoded from
  create codes and written to `<body data-menu-color data-menu-accent>`. What is missing:
  1. the Themes page of the style guide (`build-preset-overview.php` → `PresetOverview.fluid.html`) shows fonts,
     corners, density, focus ring, elevation and icons per preset, but **not the two menu values**;
  2. there is no control to try them, as create has;
  3. only the site header menus use the menu surface. `navbar-dropdown`, `mega-menu`, `navbar`, `navbar-mobile`,
     `navbar-sidebar`, `navbar-icon`, `navbar-tabbed`, the Solr sort and suggest popups and the generic control
     hovers still read `--d-popover` and `--d-accent` directly, so the two options change nothing there.

### 1.7 Vercel UI SDK (announced November 2026, beta)

- `@ui-sdk/core` 0.1.0-beta.24: behaviours without any framework (roving focus, typeahead, focus recovery,
  selection, popups and layers, reorder and drag, gestures, virtualiser) and about 60 unstyled primitives
  (accordion, tabs, dialog, drawer, menu, navigation-menu, popover, tooltip, select, combobox, carousel, slider,
  toast, date-picker, file-input, …). No React dependency.
- `@ui-sdk/web` 0.1.0-beta.23 (`latest`): the same primitives as **custom elements for server-rendered HTML** —
  "Send HTML from the server and upgrade custom elements in the browser." Needs a bundler; Desiderio has Vite and
  esbuild. Apache-2.0. The docs warn that APIs may change before general availability.
- shadcn/ui has not adopted it. Nothing in this repository uses a Vercel package yet.

### 1.8 Films

- 62 films, 256.5 MB in Git, H.264 1080p30 at CRF 30 plus AAC 112 kbit/s, 357–735 kbit/s overall; poster (WebP),
  WebVTT captions (14 films in four languages), faststart, lazy autoplay that respects reduced motion. The pipeline
  is `packages/site_package/Build/Film/` (Playwright frames, ffmpeg, fal.ai/ElevenLabs narration).
- Technical defects found: every 1080p film is flagged full-range (`yuvj420p`), hashed files are cached for one
  month only, about 245 MB of MP4 are baked into every Docker image, audio is 20–30 % of each file.
- The narration cache `~/.cache/lab-films` does not exist on this machine. New narration means new fal.ai takes;
  picture-only re-renders keep the existing sound.
- **Wissensbasis 6547** ("Playbook für Produkt-Launch-Videos: Klarheit statt KI-Ästhetik") is about clarity, not
  encoding: a film needs one stated purpose, and a viewer who has never seen the product must be able to explain
  it in one sentence afterwards. Newer: **6721** (an agent loop in which a second model watches the film and
  returns time-coded criticism: dead motion beats, hard dark-to-white cuts, colliding elements, flat sound,
  awkward pauses) and **6724** (v2: version every iteration with its prompt, keep media out of Git).
  The Wissensbasis itself is not part of this repository.

## 2. Decisions

| # | Decision | Why |
|---|---|---|
| D1 | Work on a branch `overhaul/2026-12` from `origin/main`. No commit, push or deploy without a go. | repository rule; production is live |
| D2 | Before the fast-forward, the whole local state is saved outside the repository (patch plus untracked files). The Typewright work is carried over unchanged. | it is somebody's unfinished work |
| D3 | The placeholder MP4s are replaced by the versions in Git. | the stubs carry no information; every later step needs real films |
| D4 | Database cleanup is a **repeatable command with a dry run**, run locally after `ddev snapshot`. Production gets the same command, only on an explicit go and after a dump. | deleting is not reversible |
| D5 | The reseed stops producing waste: `lab-update` ends with the cleanup. | 95 % dead Powermail fields come from reseeding |
| D6 | A patch is dropped only when a clean install of the new upstream version passes the check the patch was written for. | "no longer needed" has to be shown, not assumed |
| D7 | The form interface is a **new extension, `webconsulting/webcon-forms` (working title "Form Studio")**, in `packages/webcon_forms`. It requires Powermail, suggests powermail_cond and webcon_jev, and shows their parts only when they are installed. | reusable on customer sites; site_package is lab-only; webcon_jev is about decisions, not forms |
| D8 | Form Studio writes **only through DataHandler** into the existing Powermail tables. No table of its own for forms; nothing changes for the frontend. | forms stay ordinary Powermail forms, editable in the list module as before |
| D9 | Form Studio uses TYPO3's own backend components and tokens (Lit, backend CSS variables, light and dark). No shadcn in the backend. | it has to look like TYPO3 14 |
| D10 | UI SDK enters Desiderio behind a **pilot gate**: five behaviours first, measured; the rest only if the pilot passes. Versions pinned exactly, bundle vendored, no CDN. | beta software in 244 elements |
| D11 | Fluid templates keep working without JavaScript and keep their `data-d-*` hooks. The SDK is bound to the existing markup; where a custom element is needed, it wraps markup that is complete on its own. | "templates stay static" |
| D12 | Films are judged first, changed second: every film gets a purpose sentence and a blind one-sentence test; only films that fail are re-cut. | 6547: clarity before production |

## 3. WP0 — Make the checkout workable (Opus)

1. Save the local state to `~/lab-backups/2026-12-04/`: `git diff HEAD --binary` without MP4s, plus an archive of
   the untracked files. Record the file list.
2. Restore the tracked MP4s from Git here and in the two nested repositories.
3. Stash the remaining changes including untracked files, fast-forward `main` to `origin/main`, create
   `overhaul/2026-12`, apply the stash. The talk files must merge without conflict (identical content); anything
   else stops the step.
4. Fill Composer's VCS cache for the two GitLab packages from the host, then `ddev composer install`.
   The in2code zips come from the cache.
5. `Build/Scripts/lab-link.sh --status`, `extension:setup`, cache flush, backend and frontend answer 200.
6. Re-seed the films into `fileadmin` (`sitepackage:films:seed`), which replaces the stubs there.
7. Remove the four prunable worktrees (`git worktree prune`).

Needs from Kurt: the in2code token (private card), once. `ddev auth ssh` only if step 4 fails.

## 4. WP1 — Database cleanup (Opus)

New command `sitepackage:db:cleanup` (dry run by default, `--execute` to act, `--report=<file>`), wrapped as
`ddev lab-db-cleanup`. Each step prints rows and megabytes before and after.

| Step | What | How |
|---|---|---|
| 1 | Soft-deleted records in every TCA table | `cleanup:deletedrecords` semantics through DataHandler so that file references, inline children and the reference index follow; then a direct pass for inline children whose parent is gone |
| 2 | Orphans | records on pages that no longer exist, `sys_file_reference` without parent or file, MM rows without either side |
| 3 | Workspaces | discard the 12 deleted workspaces and their versions; workspaces 1, 4 and 20 are kept and listed |
| 4 | Tables and columns without an owner | the schema analyser's "remove" suggestions, shown as a list first; `index_*` and caches of removed extensions are the known cases. Columns of `tt_content` are only dropped when no installed Content Block declares them |
| 5 | Logs and transient data | `tx_abilities_trace` older than 30 days, `sys_lockedrecords`, expired sessions, processed files whose source is gone (`cleanup:localprocessedfiles`), deleted redirects |
| 6 | Rebuild | `referenceindex:update`, `OPTIMIZE TABLE` for the tables that shrank |

Never touched: `tx_nrvault_*` (hash chain and secrets), `sys_history`, mails received by Powermail
(`tx_powermail_domain_model_mail` and answers; 280 answers, only the 4 deleted ones go), live backend users.

Checks: dry run twice gives the same numbers; after `--execute` a second run reports nothing to do; the E2E smoke
suite and the Powermail and Jev checks pass; `lab-update` followed by the cleanup returns to the same row counts.

Expected result locally: about 24,000 rows fewer, the Powermail tables at roughly 5 % of their size. How much
`tt_content` shrinks depends on step 4 and is reported, not promised.

## 5. WP2 — Versions and patches (Opus)

1. `composer outdated --direct` and `npm outdated` (root and Desiderio) as a table in the report.
2. `ddev lab-update --all` on the branch: core to the newest 14.3, every extension, `platform.php` to the PHP
   patch release of the image. Node packages the same way.
3. One row per patch, decided by test (D6):

| Patch | Check that decides |
|---|---|
| `powermail` translated-plugin-form | submit the German, Chinese and Hungarian contact form; a mail record must exist |
| `powermail` adwords-constant | page source of a form page has no raw `{$plugin…}` |
| `powermail_cond` evaluate-rule-event | the five Jev demo forms pass their matrix |
| `powermail_cond` site-set-prerender | the set `in2code/powermail-cond` exists upstream and the prerender script is rendered |
| `powermail_cond` frontend-wait | `Tests/E2E/powermail.spec.js` |
| `solr` backend styles | screenshot of the Solr module against the previous one |
| `nr-vault` inventory-lifecycle | `Build/Scripts` vault diagnostics |
| `t3g/blog` icons | module and record icons render in light and dark |

4. The two forks get the same treatment: if upstream has a release that works, the fork goes.
5. Remove `patches/tests/` if nr-vault no longer needs the reference, relock, regenerate
   `.composer-redaktion-dev.json`, update `patches/README.md` and the changelog.

Checks: `Build/Scripts/runTests.sh`, PHPStan, E2E, `Build/Scripts/check-database-schema.php`, upgrade wizards,
`composer validate --strict`, `composer patches-doctor`.

## 6. WP3 — in2code packages (Opus)

The switch itself is done (1.4). What remains:

1. Token back on this machine at `~/.config/in2code/eap-packagist-token` (mode 600), as the README describes.
2. Update both packages to the newest Early Access release and repeat the five patch checks of WP2.
3. Remove what is left of the forks: the fork clones in `mirror-to-gitlab.sh`, the tag section of
   `patches/README.md`, the install commands in `features.json` (the Powermail film shows them),
   `docs/jev-forms-check` gets a dated note instead of an edit.
4. webcon_jev 0.3.3: `require-dev` and `suggest` name the in2code packages, CI installs them the same way the lab
   CI handles them, README operator count corrected to six.

## 7. WP4 — Form Studio (design: Fable; domain, API, tests: Opus)

**Status 2026-12-04: built, uncommitted in `packages/webcon_forms` (a new repository without a commit yet).**
Specified in `docs/plans/2026-12-04-form-studio-spec.md`; the server is reported in
`docs/reports/2026-12-overhaul/wp4-form-studio-server.md`, with an addendum on what was checked in the lab's real
backend. The module is called **Form Studio** (Content → Form Studio), because TYPO3 has a "Forms" module
already. It lists the lab's 11 forms, creates forms from templates, edits pages, fields and rules, shows the
preview with the site's templates, and saves through DataHandler. Rules ask Jev in the same sentence as fields,
Delivery lets a decision choose the receiver, and each decision links to its editor in webcon_jev's module.
Tests: 98 unit and 22 functional (PHP), 40 unit and 6 browser flows with axe (interface), 1 end-to-end journey
in the real backend. Not built, as specified: the decisions panel inside Form Studio (a link instead), "Try it"
with unsaved rules, translations of the interface texts (English originals; the module name is translated),
workspaces, import and export. Open for the owner: section 8 of the server report (how the package reaches CI
and the image; who may save settings; the temporary test user).

### 7.1 What an editor gets

A module **Content → Form Studio** for editors (not admin-only), with a site selector and four views.

**Forms (overview).** A table of the site's forms: name, pages and fields, where it is used (pages with the
plugin), mails received, languages, a badge for conditions and one for Jev, last change. Actions: new, rename in
place, duplicate, hide, delete, preview, export and import as JSON. Deleting a form that a page uses names those
pages and asks; the default answer is no. New forms start empty or from a template (contact, newsletter,
callback, appointment, support, project — the six Desiderio definitions).

**Editor.** Three columns.

- Left, the outline: pages (steps) with their fields, reordered by drag or by keyboard, a marker on every field
  that has a rule.
- Centre, the form as visitors see it, with the site's own CSS, in an iframe. Click a field to select it. A
  "Try it" switch makes the preview live: fill it in and the conditions act, so a rule can be tested without
  leaving the editor.
- Right, the inspector for the selection: label, type, required, validation, placeholder, help text, options as a
  small table (label and value) instead of the `label|value` lines, width, autocomplete. The marker is generated
  from the label and only shown under "Advanced".

Saving is explicit, with undo for the session. Translations: a language switch; structure is edited in the
default language, translations change texts only, shown next to the original.

**Logic.** Every rule of the form as a sentence, editable in place:

> **Show** *Phone number* **when** *Call me back* **is** *Yes*
> **Hide** page *Company details* **when** *I am* **is not** *A company* **or** *Country* **is** *Austria*

- A rule is started from the field ("Visibility: always / only when …") or from this view.
- The field picker lists the form's fields by label; the value picker offers the source field's options when it
  has any, a text or number input otherwise.
- Ten operators in plain words; operators that compare with another field appear under "Compare with a field".
- "All of" and "any of" instead of AND and OR.
- Problems are named before saving: a rule that reads a field on a later page, two rules that fight over one
  field (the loop limit would cut in), a rule whose source field was deleted.
- **Jev** appears as a second source in the same sentence when webcon_jev is installed:
  > **Show** *Urgent callback* **when** Jev's decision *Support triage* answers *Urgency* **with** *high*
  > **Hide** *Send* **when** Jev's decision *Quality gate* scores *Completeness* **below** *0.6*

  Decision, question and option or threshold are pickers fed from the decision records.

**Delivery.** Receiver, sender and confirmation for this form, with the site defaults shown as placeholders.
With Jev: "Let Jev choose the receiver" — pick the decision and the deciding question, map each option to an
address; below the confidence threshold the form's own receiver is used, and the view says so.

**Jev decisions.** The decisions this site's forms use, with create and edit in a side panel and the playground
prefilled from the form's fields. The panel reuses webcon_jev's editor modules and API. The run log and the
connection page stay in Admin → Jev decisions and are linked.

**Settings** (per site, also in Site Management → Settings): storage folder for forms, storage folder for mails,
default sender name and address, default receiver, default subject, confirmation page, spam protection on new
forms, privacy checkbox on new forms. They feed `plugin.tx_powermail.settings.setup` through the extension's
site set, so the values in the plugin FlexForm become optional.

### 7.2 How it is built

- Extension `webcon_forms`, TYPO3 `^14.3`, PHP `^8.4`; site set `webconsulting/webcon-forms` with
  `settings.definitions.yaml`.
- Controllers as in skillflow and webcon_jev: `#[AsController]`, PSR-7, `ModuleTemplateFactory`, routes in
  `Configuration/Backend/Modules.php`, JSON endpoints in `AjaxRoutes.php`.
- Write path as in webcon_jev's `Editing/`: draft DTOs → validator → writer. The writer builds one DataHandler
  data map for form, pages, fields, condition container, conditions and rules, so permissions, history, reference
  index and translations behave as in the list module.
- Read path: one JSON document per form (structure, rules, usage, translations), cached per form.
- Frontend: Lit elements as ES modules through `JavaScriptModules.php`, no build step; TYPO3's modal,
  notification, icon and AJAX modules. Drag and drop with a keyboard path; whether it uses TYPO3's SortableJS or
  the UI SDK reorder behaviour is decided by the WP5 pilot.
- Access: module access `user`; every action checks table and page permissions of the storage folder. Live
  workspace only in the first version, stated in the module.
- Tests: unit tests for validator and rule mapping (sentence ↔ records, both directions), functional tests for
  the writer against real Powermail TCA, Playwright for create → add fields → add rule → submit in the frontend,
  axe on every view.

### 7.3 Order

| Step | Content | Who |
|---|---|---|
| 4a | Extension skeleton, settings, read model, overview with rename, duplicate, delete | Opus |
| 4b | Interface design: module shell, overview, editor, logic sentence builder, as working Lit components against fixture JSON | Fable |
| 4c | Writer, validator, AJAX API, permissions, tests | Opus |
| 4d | Wire design to API; live preview and "Try it" | Fable, with Opus for the preview endpoint |
| 4e | Jev: operators in the sentence builder, delivery routing, decisions panel; webcon_jev exposes its editor for embedding | Opus (API), Fable (interface) |
| 4f | Translations view, import and export, documentation, a film and a feature page | Opus |

## 8. WP5 — Desiderio × UI SDK (Fable)

**Closed 2026-12-04: Kurt decided to keep the current version. No UI SDK in Desiderio.** Pilot done, gate not passed for the SDK's components; its single helpers pass. Five
behaviours as SDK components cost 90.5 KB gzip against 13.4 KB for all of today's `desiderio.js`, and need
wrapper tags in every template. Numbers, verdict and the decision that is now Kurt's are in
`docs/reports/2026-12-overhaul/wp5-ui-sdk-pilot.md`. The roll-out table below is the plan as first written; it
does not happen unless option B of that report is chosen.

**Pilot (gate, D10).** Install `@ui-sdk/core` and `@ui-sdk/web` pinned to the exact beta, read the docs shipped in
the packages, and move five behaviours: accordion, tabs, dialog, the header navigation menu, scroll controls
(carousel). For each: the template still works with JavaScript off; keyboard and screen-reader behaviour is at
least what it was (axe plus Playwright keyboard specs); bundle size before and after; visual QA unchanged.
The pilot ends with a table and a recommendation. If the SDK cannot bind to Desiderio's existing markup without
rewriting templates into its element structure, that is reported and the roll-out is re-scoped.

**Roll-out, if the pilot passes.**

| Today in `desiderio.js` | UI SDK | Elements affected |
|---|---|---|
| Accordion, FAQ | accordion, collapsible | accordion and Q&A elements |
| Tabs | tabs | tabs, tabbed navbars, tabbed pricing |
| Gallery | carousel, dialog | galleries, lightbox |
| Menus, flyouts, click-outside | navigation-menu, menu, popover, layer | site header, navbar elements, mega menu, language and colour-scheme menus |
| Header search, Solr suggest | combobox, autocomplete | search |
| Pricing slider, toggles | slider, switch, segmented-control | pricing elements |
| Scroll controls | carousel, scroll-area | sliders in social proof, team, logos |
| Dialog, consent | dialog, toast | dialog, consent |
| Powermail validation | field, input, select, checkbox, radio, date-picker, file-input | all forms — last, after Form Studio |

Kept as they are: Priority+ navigation, reading progress, copy link, autoplay video, charts.

New behaviour the SDK makes cheap, proposed element by element rather than assumed: typeahead in long selects,
focus recovery in filterable lists, swipe on carousels, a command palette for search.

Rules: a thin adapter of our own between templates and SDK, so a beta API change is fixed in one file; templates
keep `data-d-*`; no inline scripts; tokens only; every audit category stays at zero; generated assets committed;
release as Desiderio 5.0 if a hook changes, 4.40 otherwise.

## 9. WP6 — Menu and Menu Accent in the style guide (Fable)

**Status 2026-12-04: built, uncommitted in `packages/desiderio`.** What was built differs from the first draft
of this section in two points, both marked below.

1. **Themes page:** two more facts per preset, "Menu" (Default or Inverted, Solid or Translucent — the wording
   create uses) and "Menu accent" (Subtle or Bold), in every card and as two columns of the comparison table,
   generated by `build-preset-overview.php` from `MenuAppearance`. *Changed:* no menu specimen per card; the
   inverted colours are keyed to the page's preset, so fifteen specimens would have needed a second generated
   token set. One specimen in the page's own preset shows it instead (point 2).
2. **The two controls of create**, as a new section "Menu and menu accent": two selects styled as create's
   tiles that set `data-menu-color` and `data-menu-accent` on the page, next to a menu specimen (items with
   icons, shortcut hints, an open submenu, separators) over a backdrop that makes translucency visible. The
   real navigation follows too. No storage; without JavaScript the controls stay hidden.
3. **More menus follow the options:** the submenu of `navbar-dropdown`, Solr's sorting menu and Solr's search
   suggestions. *Changed:* `mega-menu` and the other `navbar-*` elements stay as they are. They sit in the
   page instead of opening over it, and the options are about pop-over menus, as on create and in the header
   (whose inline burger panels are exempt for the same reason).
4. Checks run: 1,215 unit tests (three new), contrast audit, template lint (771 templates), PHPStan, code
   style, axe WCAG 2.2 A/AA on the new section in 16 states (4 menu colours × 2 accents × light and dark),
   screenshots of all wired menus in four states. Labels in en, de, zh and hu.

Not included unless asked: a menu override per page.

## 10. WP7 — Films (Opus; motion and scene design: Fable)

**Status 2026-12-04:** audit of the 16 newest films done (`docs/reports/2026-12-overhaul/wp7-film-audit.md`);
the real films are back in `fileadmin` and `agentic-skills` is re-rendered without its blank windows and
with the new shot transitions (`wp7-film-repair.md`). Pipeline fixes in place for every future render: colour
range, no flash to white, the wide label. **Evening:** the batch (`wp7-film-batch.md`) re-rendered and seeded
nine more films, picture only (audio streams byte-identical): `redaktion`, `ai`, `lab-overview` and six `skills-*`
films. The veil reached montage scenes afterwards (`veilOver` in `film.html`, and a slower dissolve between a
montage's pictures), and `ai` and `lab-overview` were rendered once more: largest brightness step within 0.1 s
63 → 23 and 80 → 29. The capture scripts can now rebuild the footage of every film rendered today. Open: six
`skills-*` films whose footage came from runs outside the lab (their skill runs have to be repeated, or other
footage accepted), everything that needs new narration or new copy, films out of Git and the image.

1. **Restore** (WP0), then an inventory: film, page, length, purpose sentence (written new, one per film).
2. **Blind test (6547).** A fresh model gets the frames and the sound track's transcript of one film, nothing
   else, and must say in one sentence what the product does and for whom. Compared with the purpose sentence:
   pass, vague, or fail.
3. **Review loop (6721).** Per film, time-coded findings in fixed categories: weak first five seconds, dead beat
   (no change on screen for more than about 2.5 s while nothing is said), hard brightness jump between scenes,
   overlapping elements, caption out of sync, pause longer than 0.8 s in the narration, flat or clipping sound
   (measured with ffmpeg), length over the cap.
4. **Fix by class.**
   - Picture only (`--refresh-picture`, sound and captions kept): dead beats, jumps, collisions, a clearer
     opening frame. No cost beyond render time.
   - Copy and narration: only for films that fail the blind test. Needs fal.ai takes — a cost and a key, so the
     list goes to Kurt first with an estimate.
   - Newest films first: redaktion, the skills films of 8 Nov, the AI hub and lab overview of 21 Nov.
5. **Technical, all films, no re-render of the picture needed for most:** tag the colour range correctly
   (limited range), `Cache-Control: immutable` for hashed film and poster URLs, audio at 80 kbit/s after a
   listening check, long films (over 90 s) start on click instead of autoplay.
6. **Versioning (6724).** Each re-cut is recorded with its prompt and findings in `Build/Film/reviews/<id>.md`.
   Moving the MP4s out of Git and out of the Docker image (245 MB) is a separate decision, see Q4.

Checks after each film: decodes, frame count and audio hash as expected, captions in sync, the seeder's second
dry run reports no change, the page plays with and without captions.

## 11. Who does what, and in which order

| Order | Package | Model | Depends on |
|---|---|---|---|
| 1 | WP0 workable checkout | Opus | token for later updates only |
| 2 | WP1 database cleanup | Opus | WP0 |
| 2 | WP6 menu options | Fable | WP0 |
| 3 | WP2 versions and patches, WP3 in2code | Opus | WP1 done (smaller dumps), token |
| 3 | WP5 pilot | Fable | WP6 (same files) |
| 4 | WP4a, 4c Form Studio domain | Opus | WP2 (final Powermail version) |
| 4 | WP4b, 4d Form Studio interface | Fable | WP4a |
| 5 | WP4e–f, WP5 roll-out, WP7 | both | pilot result, film list approved |

Packages in the same row run in parallel; they do not share files. Each package ends with its checks and a short
report in `docs/reports/2026-12-overhaul/`. Nothing is merged, pushed or deployed until Kurt says so.

## 12. Open questions

| # | Question | Default if unanswered |
|---|---|---|
| Q1 | Who replaced the MP4s with placeholders on 2 Dec, and was it on purpose? | restore from Git (D3) |
| Q2 | Name of the form extension | `webcon_forms`, "Form Studio" |
| Q3 | May editors (not only admins) create Jev decisions from Form Studio? | no: they pick existing ones, admins create |
| Q4 | Films out of Git and out of the image (object storage or LFS)? | no change now |
| Q5 | Budget and key for new narration takes | none: picture-only fixes until approved |
| Q6 | Run the database cleanup on production? | no: local only, command ready |

## 13. Risks

- UI SDK is beta; an update can break behaviour in 244 elements. Hence the pilot, the exact pin and the adapter.
- A newer Early Access Powermail may break one of the five patches. Then the patch is rebased, not dropped.
- Dropping `tt_content` columns is the one cleanup step that can lose content; it runs last, from a list, after
  a snapshot.
- Form Studio and the list module edit the same records. Record locking and the DataHandler write path keep them
  from overwriting each other; the module shows a lock like any other record editor.

## 14. The owner's decisions of 2026-12-05

Kurt went through the open points one by one. These decisions replace the open questions above and the
"needs the owner's decision" lists in the reports.

| # | Point | Decision |
|---|---|---|
| 1 | The six skill films whose footage is lost | No colour-only repair. All videos are made again at the very end, completely and with more care, voices included (see 6). |
| 2a | `sys_history` (146 MB after a reseed) | The seeders write no history. The 28,114 rows of the seeder's user are removed once. History of real editors stays. Done 2026-12-05: `lab-update` sets `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1` on its seeders, a reseed writes 0 rows; 28,043 of the 28,114 rows were the reseed and are gone, the other 71 are later edits and stay. |
| 2b | `tt_content.l18n_diffsource` (about 100 MB) | Emptied in the local lab, as a step of the cleanup command that can be switched off. Production stays untouched until point 8. Done 2026-12-05: step `g diffsource`, in the default set, left out with `--skip=diffsource`; it changes the database only in a Development context. `tt_content` 184 → 30 MB. |
| 3 | `webcon_forms` | Its own private repository, `github.com/dirnbauer/typo3-webcon-forms`. Kurt creates it; everything is prepared locally (first commit, tag 0.1.0, the lab's Composer entry) and pushed on his word. |
| 4 | Who saves Form Studio's settings | Admins only, as built. |
| 5 | The temporary admin `webcon-forms-e2e` (be_users 78) | Deleted. A command creates such a user with a random password for a test run and removes it again. |
| 6 | New narration through fal.ai (paid) | Approved for the 16 audited films. The revised narration texts are shown to Kurt first; generation starts after his OK. The key comes through the secure input. |
| 7 | `netresearch/nr-llm` 0.55 | skillflow, skillspector and image-workbench are checked against 0.55 and get a prepared commit with the wider constraint and a version bump; tags and releases are Kurt's. In the lab nr-llm goes to 0.55 and **`netresearch/nr-landingpage` is removed** (its 0.8.4 allows nr-llm only up to 0.53, and 0.10 is not wanted). Later the same day: the extensions shall not pin nr-llm at all ("always use the newest version"). Their constraint is `^0.34 || ^0.35 || ^0.41.3 || >=0.51.1 <2.0`; the bound at 2.0 exists only because `composer validate --strict` in their CI rejects a constraint without one. The lab and site_package use `>=0.51.1 <2.0`. On Kurt's word the three were pushed and tagged that day: skillflow `v1.10.2`, skillspector `v1.2.5`, image-workbench `v0.3.5`. Later still he chose no limit at all: the constraint is `>=0.51.1` (beside the older ranges), validated with `composer validate --strict --no-check-all`; released as skillflow `v1.10.3`, skillspector `v1.2.6`, image-workbench `v0.3.6`, and the lab and site_package follow. Done the same day in the lab: nr-llm 0.55.2, nr-landingpage removed with its content, its empty tables and columns dropped locally. Production still has that content and schema; it goes with the cleanup of point 8. |
| 8 | Database cleanup on production | After the deploy only a dry run. Kurt gets the report; anything is removed only after a fresh dump and his explicit go for that report. |
| 9 | Commits | Now, locally, per repository, in commits by topic. No push, no deploy. The videos follow as their own commits. |

Also on 2026-12-05:

- **The start page.** Kurt asked where the two-column start page had gone. "Stage and Wall" (commit `ef2ed11b`,
  2026-11-22) was in the code all along, but `sitepackage:home:stage-wall` had never run on the local database, and
  a reseed creates the start page's elements anew as full-width tiles. It is applied now (12 changes;
  `stage-wall.spec.js` and `home-proposal-switch.spec.js`: 44 of 44 pass), and `ddev lab-update` runs the command
  after every reseed.
- **`AddressIconTest`** failed because the TCA override it checks also registers the Typewright Connector diagram
  since the Typewright work. The test now states both and has a second case without tt_address. Lab unit suite:
  432 tests, no failure.

