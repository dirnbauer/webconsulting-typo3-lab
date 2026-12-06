# QA part 3: the backend, and everything the pages refer to (2026-12-05/06)

Test sub-agent report, final quality check part 3 of 3. Local DDEV lab, branch `overhaul/2026-12`, TYPO3 14.3.12, PHP 8.5.
Nothing committed, pushed, tagged, posted or sent to production. Database snapshot before the first change:
`qa3-before-backend-2026-12-05`. Scripts, raw results and originals of every edited file:
`~/lab-backups/2026-12-05/qa3/`. Images: [`img-qa3/`](img-qa3/).

## Summary

1. **Backend: every module-menu entry opens**, for a one-run administrator (English light, German dark) and a one-run
   editor (German light and dark): 66 menu entries plus 22 third-level modules, no PHP exception, no empty frame, no
   "access denied" from inside an offered module. The own modules' journeys pass: Powermail Studio (1 of 1, 78 s: mail
   defaults, new form from a template, field, rule, preview, rename, hide, duplicate, delete, "Used on"), Easy Workspace
   (21 of 21: badge, dropdown light and dark, translations hidden when unchanged, publish), Visual Editor enhancements
   (43 of 43, 38.7 min), and the editor's own Visual Editor save into a test workspace.
2. **Findings in the backend** (none blocks an editor): the Agentation toolbar's sync proxy answers **502 on every
   backend page for every user** (no local `agentation-mcp` server, `defaultOptIn = 1`); `supseven/inline-page-module`
   4.0.5 emits an inline script **without a nonce** on TYPO3 14 (CSP blocks it on every page-module view); the Page
   Preview logs four CSP "invalid path" errors caused by `wapplersystems/multisite-belogin`; the Visual Editor's German
   title "Edit Page · …" is hard-coded English upstream; all eight scheduler tasks are "late" because DDEV runs no
   cron; one redirect (`sys_redirect` 70, `/typo3-v14-strategy/`) points to its own target and logs an error on every
   visit.
3. **Logs after the run**: no PHP error or warning in the web container except `pm.max_children (8) reached` (19 times,
   under a load of 15–30 from three parallel workers); `sys_log` shows no error by either one-run user; two frontend
   exceptions (#1334756737, Fluid cache temp file not written) at 00:04:53 on two Astryx theme pages during my crawl,
   both pages answer 200 since.
4. **Cold start** (load below 10, all caches flushed, `cache:warmup --group system`): flush 9 s, `cache:warmup --group system` 12 s, then login form 0.4 s, login to backend 4.2 s, **page module 10.4 s**, Visual Editor 0.7 s to its shell and **2.2 s** to the page inside, **Powermail Studio 2.1 s**; no error (only Agentation's 502s).
5. **References: 678 distinct external URLs, 91 repositories, 35 distinct install blocks with 34 package/constraint pairs, 45
   other command lines, 0 local downloads** on 1,063 rendered pages (19 sites, every language). Wrong and **corrected**:
   C1 the new Developer tools section linked `github.com/netresearch/t3x-nr-llm` (8 pages, en/de/zh/hu); C2 the
   German, Chinese and Hungarian talk page still linked `netresearch.github.io` (404) and `github.com/netresearch/…`
   (21 translated records the site translator never updates); C3 the Poppy pages sent visitors to the private GitLab
   although `dirnbauer/typo3-poppy` is public on GitHub since today (4 records).
6. **Waiting for a release**: Powermail Studio has no tag (README says `^0.1`); the Downloads page's "two packages from a
   private GitLab" stays true until the lab's `composer.json` takes Poppy and Webcon Templates from GitHub; licence files
   on four repositories exist on unreleased working branches.
7. **External links not answering 200**: none that a visitor would hit as broken. 36 sit behind bot walls (Unsplash 21,
   W3C 9, ISO 2, Facebook 2, sgalinski GitLab 1, brotkrueml.dev 402), the rest are placeholders, example addresses in
   commands and two XML namespaces in a code sample. Cross-site redirects: 6, all harmless (Google Maps, Ollama's
   installer to GitHub release assets, typo3.org Slack page to docs.typo3.org, threads.net to threads.com login).
8. **Needs the owner**: see the last section (READMEs that omit the repository line, missing licence files, a Composer
   lock entry on the renamed organisation, the Agentation default, the seeder conflict on page 2086, the site
   translator's link gap).

Model requests: **2** (one AI chat question; the chat made two model calls, nr-llm telemetry). No Skillflow run, no
paid request.

## A. The backend

### A.0 Users and test data (all removed afterwards, see A.5)

| What | Created as | Removed |
|---|---|---|
| `qa3-admin` (admin, en, later de and back) | `backend:user:create`, random password in a 0600 file, never printed | yes, A.5 |
| `qa3-editor` (no admin, group below) | same | yes, A.5 |
| Group `qa3-editors (one run)` | 9 tables (pages, content, files, metadata, references, categories, Powermail form/page/field), all 804 exclude fields of them, all 607 content types, page types 1/3/4/199/254, page, list, records, Visual Editor, preview, Powermail Studio, status, info, recycler, workspaces, Easy Workspace (pending, records), file list, user settings; **no live access** | yes, A.5 |
| File mount `qa3 user_upload` (`1:/user_upload/`) | for the editor | yes, A.5 |
| Workspace `QA3 test (one run)` (uid 24) | editor member, admin owner | yes, A.5 |
| Page `QA3 editor test page` (uid 10786, hidden) | DataHandler copy of the Imprint (734) with its 8 content records in 4 languages; group-owned, the editor's only mount | yes, A.5 |

### A.1 Every module, as administrator and as editor

The tour opened every entry of the module menu by its own link, plus the third-level modules that the menu does not
list (by path), waited for the content frame, read its text, the console, failed requests and uncaught exceptions,
and took a screenshot (196 screenshots, about 250 in all). Pages: Features (1068) for the administrator, the test page for the editor.
"opens" means: HTTP 200, the module's own heading and content, no error text, no uncaught JavaScript exception, no
failed request. Console noise that appears on every page is listed once below the table, not per cell:
Agentation's 502 (A.2 F1).

| Module (path) | Admin, en, light | Admin, de, dark | Editor, de, dark | Editor, de, light |
|---|---|---|---|---|
| Dashboard `dashboard` | opens | opens | opens | opens |
| Edit `web/edit` | opens | opens | opens | opens |
| Layout `web/layout` | opens — 2 console errors | opens — 2 console errors | opens — 2 console errors | opens — 2 console errors |
| Records `content/records` | opens | opens | opens | opens |
| Preview `page-preview` | opens — 4 console errors | opens — 4 console errors | opens — 4 console errors | opens — 4 console errors |
| Powermail Studio `content/powermail-studio` | opens | opens | — | — |
| Skills `content/skillflow` | opens | opens | — | — |
| Status `content/status` | opens | opens | opens | opens |
| Recycler `web/recycler` | opens | opens | — | — |
| x402 Paywall `web/x402-paywall` | opens | opens | — | — |
| Forms `form` | opens | opens | — | — |
| Powermail `web/powermail` | opens | opens | — | — |
| StaticFileCache `system/staticfilecache` | opens | opens | — | — |
| Media `file/list` | opens | opens | opens | opens |
| Posts `blog/posts` | opens | opens | — | — |
| Comments `blog/comments` | opens | opens | — | — |
| Setup `blog/setup` | opens | opens | — | — |
| Agent Nexus Overview `agent-nexus/overview` | opens | opens | — | — |
| A2UI: agent to interface A2UI `agent-nexus/a2ui` | opens | opens | — | — |
| AG-UI: agent to user AG-UI `agent-nexus/agui` | opens | opens | — | — |
| A2A: agent to agent A2A `agent-nexus/a2a` | opens | opens | — | — |
| UCP: agent to merchant UCP `agent-nexus/ucp` | opens | opens | — | — |
| AP2: agent to payment AP2 `agent-nexus/ap2` | opens | opens | — | — |
| Agent Nexus: inspector Inspector `agent-nexus/inspector` | opens | opens | — | — |
| Agent Nexus: traffic Traffic `agent-nexus/traffic` | opens | opens | — | — |
| Setup `site/configuration` | opens | opens | — | — |
| Link Management `link-management` | opens | opens | — | — |
| Page TSconfig `pagetsconfig` | opens | opens | — | — |
| TypoScript `web/ts` | opens | opens | — | — |
| Users `users/management` | opens | opens | — | — |
| Jev decisions `webcon-jev` | opens | opens | — | — |
| Scheduler `scheduler` | opens | opens | — | — |
| Permissions `users/permissions` | opens | opens | — | — |
| Integrations `integrations` | opens | opens | — | — |
| Log `system/log` | opens | opens | — | — |
| Reports `system/reports` | opens | opens | — | — |
| Styleguide `styleguide` | opens | opens | — | — |
| Vault `admin/vault` | opens | opens | — | — |
| Maintenance `system/maintenance` | opens | opens | — | — |
| Settings `system/settings` | opens | opens | — | — |
| Upgrade `system/upgrade` | opens | opens | — | — |
| Environment `system/environment` | opens | opens | — | — |
| Extensions `extensions` | opens | opens | — | — |
| Database `system/database` | opens | opens | — | — |
| Configuration `system/config` | opens | opens | — | — |
| Abilities `system/abilities` | opens | opens | — | — |
| Content Security Policy `content/security/policy` | opens | opens | — | — |
| Agentation `system/agentation` | opens | opens | — | — |
| Skills Inspector `system/skillspector` | opens | opens | — | — |
| API Core `system/sgapicore` | opens | opens | — | — |
| User Management `workos/users` | opens | opens | — | — |
| Setup Assistant `workos/setup` | opens | opens | — | — |
| MCP Server `workos/mcp` | opens | opens | — | — |
| Info `searchbackend/info` | opens | opens | — | — |
| Core Optimization `searchbackend/core-optimization` | opens | opens | — | — |
| Index Queue `searchbackend/index-queue` | opens | opens | — | — |
| Index Administration `searchbackend/index-administration` | opens | opens | — | — |
| Overview `nrllm/overview` | opens | opens | — | — |
| AI Chat `nr/mcp/agent/chat` | opens | opens | — | — |
| Setup `nrllm/setup` | opens | opens | — | — |
| Authoring `nrllm/authoring` | opens | opens | — | — |
| Operation `nrllm/operation` | opens | opens | — | — |
| AI Tasks `web/nrllm-aitasks` | opens | opens | — | — |
| AI usage of my groups `nrllm/group-usage` | opens | opens | — | — |
| A2A tokens `nrllm/a2a-tokens` | opens | opens | — | — |
| Cowriter `cowriter/status` | opens | opens | — | — |
|  `web/info/overview` | opens | opens | — | — |
|  `web/info/translations` | opens | opens | — | — |
|  `web/x402-paywall/dashboard` | opens | opens | — | — |
|  `web/x402-paywall/simulator` | opens | opens | — | — |
|  `form/overview` | opens | opens | — | — |
|  `powermail/list` | opens | opens | — | — |
|  `powermail/overviewbe` | opens | opens | — | — |
|  `powermail/reporting-form` | opens | opens | — | — |
|  `powermail/reporting-marketing` | opens | opens | — | — |
|  `powermail/check-be` | opens | opens | — | — |
|  `content/easy-workspace/pending` | redirected to Dashboard | redirected to Dashboard | — | — |
|  `content/easy-workspace/records` | redirected to Dashboard | redirected to Dashboard | — | — |
|  `content/easy-workspace/diagnostics` | redirected to Dashboard | redirected to Dashboard | — | — |
|  `agent-nexus/a2ui/playground` | opens | opens | — | — |
|  `agent-nexus/a2ui/catalog` | opens | opens | — | — |
|  `agent-nexus/agui/console` | opens | opens | — | — |
|  `agent-nexus/agui/events` | opens | opens | — | — |
|  `agent-nexus/a2a/console` | opens | opens | — | — |
|  `agent-nexus/a2a/card` | opens | opens | — | — |
|  `agent-nexus/ucp/console` | opens | opens | — | — |
|  `agent-nexus/ucp/profile` | opens | opens | — | — |
|  `user/setup` | opens | opens | opens | opens |
| Veröffentlichen `manage/workspaces` | — | — | opens | opens |
| Easy Workspace `content/easy-workspace` | — | — | opens | opens |

Notes on the table:

- The three Easy Workspace sub-modules redirect to the Dashboard **in Live** by design ("No module access … due to
  workspace restrictions"); in the test workspace all three open for the administrator, pending and records for the
  editor (A.3). Diagnostics is not offered to the editor and not in the editor's group.
- The file list's right pane is empty when the tour adds a page id (`?id=1068`, not a folder); without it the file list
  opens on `fileadmin` (both users).
- `permissions_pages` matched the error pattern only because its legend reads "Access Denied" (a permission name).
- **Not in the editor's menu although granted:** Powermail Studio (`'workspaces' => 'live'`; the editor has no live
  access), Recycler, Info. Correct behaviour for a workspace-only editor; say so in the editor documentation if
  editors are expected to manage forms.

### A.2 Module actions

| Module | Action | Result |
|---|---|---|
| Powermail Studio | package journey `Tests/Acceptance/backend.e2e.mjs` as `qa3-admin`: mail defaults set and restored, new form from the contact template via DocHeader "New form", field added, rule "Show … when Topic is Sales", save, preview (field appears/disappears), rename, hide, show, duplicate, delete by accessible names, form pages, "Used on" list and links, module icon | **pass** (78 s); `config/sites/desiderio/settings.yaml` byte-identical afterwards; the two test forms (2324, 2325) and the first, aborted run's forms (2322, 2323) purged in cleanup. A first attempt failed at once because my user was German ("Formulare von Desiderio" against `/^Forms of /`): the journey expects an English user; not a defect. |
| Easy Workspace | package suite `badge.spec.js` + `dropdown.spec.js` against workspace 24, test page, content 230903 and its translation 230904, `WEW_E2E_ALLOW_PUBLISH=1` | **21 of 21 pass** (3.2 min): badge in markup before scripts, page count, FormEngine save in two tabs, dashboard/records/file list, navigation without reload, hidden in Live, idle, another actor, frame events, publish from the dropdown, translation copies (one edit = one change, unchanged translations not named, discard takes copies along, cleanup in one click, keyboard), View menu, slow publish runs once. Screenshots light/dark. |
| Easy Workspace module | overview, pending, records, diagnostics in workspace 24, admin and editor | open, no error; diagnostics 12.9k characters for the admin, not offered to the editor |
| Workspaces (core "Publish") | admin and editor in workspace 24 | open, "No records found" after the journeys' publish/discard |
| Visual Editor + enhancements | package suite `--project=enhancements` as `qa3-admin` (nothing is saved by these specs): inlined config, library FAB, search with did-you-mean, previews, field chooser and its loading states, rich-text toolbar inside the viewport and sticky while scrolling, plain-text editables, icon balloons on 505/1253/666 at 1440 and 1024 px, every action-bar button of every placement case **reachable at several scroll positions on pages with a sticky header**, library button, library preview, field settings panel, context chip, rich-text overrides | **43 of 43 pass** (38.7 min under a load of 20–43); nothing saved, nothing left; balloon screenshots in the scratch folder |
| Visual Editor, editor | as `qa3-editor` in workspace 24 on the test page: click into the imprint's rich text, type, save with the editor's Save button | saved: workspace version 232275 of content 230907 (and the three translation copies Easy Workspace then hides); text arrived (typed at the caret, mid-word, because `End` goes to the end of the visual line, my script's doing). Only console noise: CKEditor's `ui-overlay-container-not-configured` warning (4×). |
| Records List Types | Records module on the news storage (991, `tx_news_domain_model_news`), all ten view modes: list, grid, compact, teaser, timeline, catalog, address book, event list, gallery, dashboard | all ten render, no error; e.g. timeline with date column and cards (`img-qa3/rlt-timeline-news.png`) |
| Image Workbench | file list → list view → row menu "Edit image" → editor | opens with canvas, "Save as copy", "Overwrite original", "Generate image"; nothing saved. In **tile view** (the default) the action is only in the hidden row menu, as with every Core action. |
| Skillflow | page view on 1068, "Manage skills and sources" (nr-llm skill catalog), "All pages" reports (15 runs), report of run #15 | all open; no run started |
| Skillspector | module | opens (19k characters of inventory), no error |
| x402 | module, dashboard, simulator (opened, nothing submitted) | open |
| Agent Nexus | overview, A2UI (playground, catalog), AG-UI (console, events), A2A (console, card), UCP (console, profile), AP2, inspector, traffic | all open, no request sent |
| MCP server (`User > MCP Server`) | opened from its path | opens; it lives in the user menu, not the module menu, as the page says |
| Jev, Abilities, Solr (info, core optimisation, index queue, index administration), Scheduler, Reports, Log, Settings, Maintenance, Upgrade, Environment, Database, Configuration, Extensions, CSP, Styleguide, Vault, WorkOS (users, setup, MCP), nr-llm (overview, setup, authoring, operation, AI tasks, group usage, A2A tokens), Cowriter status, Blog (posts, comments, setup), Forms, Powermail (5 sub-modules), Static File Cache, Site configuration, TypoScript, Page TSconfig, Link management, Users, Permissions, Integrations | opened | all open. Reports → Status: no error, no warning. Scheduler: all 8 tasks "late" (no cron in DDEV; the Solr worker last ran 23:45 by hand). |
| AI chat | one question in the chat panel: "Answer in one short sentence: what is the title of page 1068?" | answered "The title of page 1068 is "Features"." after about 2 minutes under load; 2 model calls. The module's check table says "1 workers are waiting" (plural, upstream label). |

### A.3 Findings in the backend

| # | Where | What | Evidence | Status |
|---|---|---|---|---|
| F1 | every backend page, every user (also the editor) | Agentation's sync proxy `/typo3/ajax/agentation/api/proxy?path=/sessions` and `/health` answer **502**; the toolbar logs "Failed to initialize session, using local storage". 338 failed requests in one administrator tour. | `config/system/settings.php`: `agentation.defaultOptIn = '1'`, `syncEndpoint = ''` (auto: `http://localhost:4747`), no `agentation-mcp server` running in the lab | owner: either `defaultOptIn = 0` (the package default) or a running sync server |
| F2 | page module, every page | "Executing inline script violates … script-src" (2×). The script that removes `.module-body > .typo3-messages` never runs. | `vendor/supseven/inline-page-module/Classes/Listeners/PageLayoutContentModifierListener.php` adds the nonce only if the request attribute is a `ConsumableString`; on 14.3.12 the rendered `<script>` has no nonce | third-party (`supseven/inline-page-module` 4.0.5); report upstream or patch in `patches/` (owner) |
| F3 | Page Preview | 4 × "The source list for … frame-src contains a source with an invalid path: '/typo3/msbl/redirectToFrontend?token=…'" and 2 × "Binding event click failed" | the preview URL rewritten by `wapplersystems/multisite-belogin` 14.2.0 lands in `frame-src` with a query string; the preview itself works | third-party, cosmetic |
| F4 | Visual Editor, German | browser title "Edit Page · …" in a German backend | `friendsoftypo3/visual-editor` `PageEditController.php:218` hard-codes it | third-party |
| F5 | Scheduler | all 8 tasks "late" | DDEV has no cron for `scheduler:run` | expected locally; production has its own cron (not checked) |
| F6 | frontend, `/typo3-v14-strategy/` | "Redirect /typo3-v14-strategy/ points to itself! Aborting." in the TYPO3 log on each visit | `sys_redirect` 70 (automatic, 2026-07-05) → `t3://page?uid=1121`, whose slug is `/typo3-v14-strategy` | owner: delete redirect 70 (left as it is; it is data, not a seeded source) |
| F7 | web container | `server reached pm.max_children setting (8)` 19 × between 23:53 and 00:14 | under a load of 15–30 with three workers | only under this load |
| F8 | frontend | 2 × #1334756737 "temporary cache file … fluid_template/tmp/….temp could not be written" (Astryx `/themes/plum/`, `/themes/retro/`, 00:04:53) | TYPO3 log and `sys_log`; both pages 200 on reload | race while another worker flushed caches; not reproduced |
| F9 | Easy Workspace / Workspaces | publishing sends a stage-change notification mail ("Notification email for stage change was sent", 8 ×) | `sys_log` of `qa3-admin`; mail goes to the DDEV Mailpit (`localhost:1025`), nowhere else | fine in the lab; note for production |

No finding in an own package's backend module needed a code change: every own module opened and every journey passed.

### A.4 Cold start

At 01:05:00, 1-minute load 9.41 (waited for it from 00:51, when it was 43; the other workers were told nothing):

| Step | Time | Result |
|---|---|---|
| `ddev exec vendor/bin/typo3 cache:flush` (all caches, once) | 9 s | ok |
| `ddev exec vendor/bin/typo3 cache:warmup --group system` | 12 s | ok; load 10.6 afterwards |
| Login form shown | 0.4 s | ok |
| Login → backend with module menu | 4.2 s | ok |
| Page module, Features (1068), until the first content element | **10.4 s** | ok, no error text |
| Visual Editor, Features: shell / page inside the editor (`h1`) | 0.7 s / **2.2 s** | ok |
| Powermail Studio overview | **2.1 s** | ok |

Errors during the run: none except 8 × Agentation 502 (F1). The page module carries the first frontend-independent
render of the page's content previews after the flush; it is the slowest step. Screenshots `img-qa3/coldstart-*.png`.
Two errors in the TYPO3 log right before (01:00:15, `ViteException` #1684528724 "manifest … cannot be opened") and
two `LocalImageProcessor` "file does not exist" (00:52, 01:01) came from another worker's Vite build and image
processing at that time (the manifest was rewritten at 01:00); the site answers 200 since.

### A.5 After the run: logs and clean-up

Logs read after the run (from `sys_log` uid 172007 and the TYPO3 log offset at the start, 23:52):

- `sys_log`: no error by `qa3-admin` (212 entries) or `qa3-editor` (10 entries); the three errors in that time are
  the frontend exceptions F8 (2) and the Vite gap (1), none from a backend user.
- TYPO3 log: F6 redirect loop (10 ×), F8, the Vite gap, two image-processing misses, one MCP endpoint "No token found"
  (an unauthenticated probe, not mine).
- Web container (`ddev logs -s web`): 0 PHP fatal/warning/notice/deprecation lines; only `pm.max_children` (F7).
- Browser consoles: every message recorded per module in `tour-*.json`; the table above lists what is not noise.

Removed (all verified with a count of 0 afterwards):

| What | How |
|---|---|
| 4 workspace versions (the editor's VE save and its translation copies) | DataHandler `clearWSID` |
| Test page 10786, its 3 translations, 8 content records (incl. what the Easy Workspace journey published) | DataHandler delete, then the soft-deleted rows removed |
| Powermail Studio test forms 2322–2325 with 4 pages, 36 fields | removed (soft-deleted by the journey) |
| AI chat conversation 123 with its 2 messages | removed (nr-llm usage telemetry kept as a log) |
| Workspace 24, group 29, file mount 1, both users with sessions, locks (none), dashboards, shortcuts | removed |
| VE suite's stored session `Tests/E2E/support/.auth/backend.json` (git-ignored), password files | deleted |

Not removed, by design: `sys_log`/`sys_history` rows of the run, nr-llm telemetry (2 rows). Database snapshot
`qa3-before-backend-2026-12-05` stays for the owner.

## B. Everything the pages refer to

Method: sitemaps of all 28 site/language roots (the ten template sites have none: their pages were found by following
their own links), 1,063 pages fetched (1,060 × 200, 3 × 402: the x402-paywalled blog posts, by design), every `href`,
`src`, `srcset`, `poster`, `content` and URL in the text collected, every `<pre>`/`<code>` block of the 237 pages with a
command read in full. External requests: one GET per distinct URL (first 128 KB), browser user agent, at most two
requests per second in total, no cookie, no token, nothing personal; private and production hosts not requested
(`atlas.webconsulting.at`, `gitlab.webconsulting.at`, in2code's Private Packagist, `example.*`, `localhost`,
`10.0.0.1`). Repositories: anonymous `git ls-remote` and blob-less shallow clones (`credential.helper` empty, no global
Git config), so "public" means public. Packagist: `composer show --all` with an empty `COMPOSER_HOME` and
`COMPOSER_AUTH={}` in a scratch folder.

### B.1 Packages and repositories named with an install command or a repository link

| Page (first, + more) | Reference | Check | Verdict |
|---|---|---|---|
| `/14/astryx-for-typo3-metas-design-system-no-react` (+6) | `composer config repositories.… vcs https://github.com/dirnbauer/astryx-typo3.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.7.0 | ok |
| `/14/astryx-for-typo3-metas-design-system-no-react` (+36) | `composer config repositories.… vcs https://github.com/dirnbauer/desiderio.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v4.39.0 | ok |
| `/de/features/powermail/` (+3) | `composer config repositories.… vcs https://github.com/dirnbauer/friendlycaptcha-typo3.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag 2.3.0.4 | ok |
| `/14/innesto-new-content-elements-in-one-command` (+8) | `composer config repositories.… vcs https://github.com/dirnbauer/innesto.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.3.4 | ok |
| `/14/skillflow-the-same-ai-review-for-every-draft` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/skillflow.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.10.3 | ok |
| `/de/features/solr/` (+3) | `composer config repositories.… vcs https://github.com/dirnbauer/solr_numbered_pagination.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag 1.0.5 | ok |
| `/14/abilities-registry-one-rulebook-for-ai-agents` (+9) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-abilities.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.3.2 | ok |
| `/14/agent-nexus-try-five-agent-protocols-on-typo3` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-agent-nexus.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v4.1.3 | ok |
| `/14/agentation-page-feedback-for-coding-agents` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-agentation.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.5.2 | ok |
| `/14/ai-assistant-a-backend-chat-that-asks-first` (+0) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-ai-assistant.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.0.6 | ok |
| `/14/docx-editor-edit-word-files-in-the-backend` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-docx.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.5.4 | ok |
| `/14/image-workbench-edit-images-in-the-file-list` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-image-workbench.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v0.3.6 | ok |
| `/14/llms-txt-a-site-guide-for-ai-agents` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-llms-txt.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.2.2 | ok |
| `/14/ai-assistant-a-backend-chat-that-asks-first` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-mcp-server.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v0.9.8 | ok |
| `/14/records-list-types-the-right-view-per-table` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-records-list-examples.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.0.3 | ok |
| `/14/records-list-types-the-right-view-per-table` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-records-list-types.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.0.3 | ok |
| `/14/skillspector-security-checks-for-agent-skills` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-skillspector.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.2.6 | ok |
| `/14/astryx-for-typo3-metas-design-system-no-react` (+41) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-visual-editor-enhancements.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.7.0 | ok |
| `/14/easy-workspace-publish-a-page-in-one-click` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-webcon-easy-workspace.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.11.2 | ok |
| `/14/jev-forms-that-read-before-they-route` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-webcon-jev.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v0.3.2 | ok |
| `/14/x402-paywall-sell-pages-to-people-and-agents` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/typo3-x402-paywall.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v1.4.2 | ok |
| `/14/workos-auth-single-sign-on-for-site-and-backend` (+4) | `composer config repositories.… vcs https://github.com/dirnbauer/workos.git` | public (anonymous `git ls-remote`), default branch `main`, newest tag v2.4.0 | ok |
| `/de/features/powermail/` (+3) | `composer config repositories.… composer https://in2code.repo.packagist.com/<your-organisation>/` | private Composer repository of in2code (Early Access), placeholder for the organisation | ok |
| `/agent-nexus/poppy`, `/poppy/help`, `/poppy/pi-durable` | `gitlab.webconsulting.at/extensions/typo3-poppy` (private) | `dirnbauer/typo3-poppy` public since today, tag v0.2.3, `Examples/pi-durable` on `main` | **corrected** (C3) |
| `/developer-tools/`, `/developer-tools/local-models/` (en, de, zh, hu) | `github.com/netresearch/t3x-nr-llm` | renamed organisation | **corrected** (C1) |
| `/de|zh|hu/ai/netresearch-talk/` | `netresearch.github.io/…` (404), `github.com/netresearch/…` | stale translated records | **corrected** (C2) |
| all other GitHub/GitLab repositories linked (66: lufox-digital ×19, TYPO3, FriendsOfTYPO3, meta/astryx, NVIDIA, ggml-org, ollama, template upstreams …) | repository links | anonymous `git ls-remote`: all answer, none archived | ok |

| Package in a `composer require` | Constraint on the page | Name in `composer.json` | Resolves to | Lab runs | Verdict |
|---|---|---|---|---|---|
| `webconsulting/agent-nexus` | `^4.0` | same | v4.1.3 | v4.1.3 | ok |
| `webconsulting/agentation` | `^1.5` | same | v1.5.2 | v1.5.2 | ok |
| `webconsulting/astryx-typo3` | none / `^2.7` | same | v2.7.0 | v2.7.0 | ok |
| `webconsulting/desiderio` | none | same | v4.39.0 (with the VEE repository line, present on every block) | v4.39.0 | ok |
| `webconsulting/docx-editor` | `^2.2` | same (repo `typo3-docx`) | v2.5.4 | v2.5.4 | ok |
| `webconsulting/image-workbench` | none | same | v0.3.6 | v0.3.6 | ok |
| `webconsulting/innesto` | `^2.3` | same | v2.3.4 | v2.3.4 | ok |
| `webconsulting/records-list-types`, `…-examples` | `^2.0` | same | v2.0.3 | v2.0.3 | ok |
| `webconsulting/skillflow` | `^1.9` | same | v1.10.3 | v1.10.3 | ok |
| `webconsulting/skillspector` | `^1.2` | same | v1.2.6 | v1.2.6 | ok |
| `webconsulting/typo3-abilities` | `^1.3` | same | v1.3.2 | v1.3.2 | ok |
| `webconsulting/typo3-ai-assistant` | `^2.0` | same | v2.0.6 | not installed (the post says so) | ok |
| `webconsulting/typo3-llms-txt` | `^1.2` | same | v1.2.2 | v1.2.2 | ok |
| `webconsulting/typo3-x402-paywall` | none | same | v1.4.2 | v1.4.2 | ok |
| `webconsulting/visual-editor-enhancements` | none | same | v1.7.0 | v1.7.0 | ok |
| `webconsulting/webcon-easy-workspace` | `^1.9`, `^1.10` | same | v1.11.2 | v1.11.2 | ok |
| `webconsulting/webcon-jev` | none | same | v0.3.2 | v0.3.2 | ok |
| `webconsulting/workos-auth` | none | same (repo `workos`) | v2.4.0 | v2.4.0 | ok |
| `hn/typo3-mcp-server` | `^0.9` (fork repository line present) | same | v0.9.8 from the fork (Packagist's own ends at v0.8.0) | v0.9.8 | ok |
| `netresearch/nr-llm` | none | same | Packagist v0.55.2 (source `lufox-digital`) | v0.55.2 | ok |
| `netresearch/nr-mcp-agent` | none | same | Packagist v0.40.0 | v0.40.0 | ok |
| `netresearch/nr-vault` | `^1.1` | same | Packagist v1.13.0 | v1.13.0 | ok |
| `sgalinski/sg-apicore` | none | same | Packagist 3.2.0 | 3.2.0 | ok |
| `georgringer/context-edit-records` | none | same | Packagist 1.0.0 | 1.0.0 | ok |
| `georgringer/news` | `^14.1` | same | Packagist 14.1.3 | 14.1.3 | ok |
| `t3g/blog` | none | same | Packagist 14.0.1 | 14.0.1 | ok |
| `apache-solr-for-typo3/solr` | `^14.0` | same | Packagist 14.0.2 | 14.0.2 | ok |
| `studiomitte/solr-numbered-pagination` | `dev-main` (fork line present) | same | fork `main`; tag 1.0.5 exists | 1.0.5 | ok (`^1.0.5` would be steadier, morning's minor note) |
| `studiomitte/friendlycaptcha` | `~2.3.0.4` (fork line present) | same | fork tag 2.3.0.4 | 2.3.0.4 | ok |
| `in2code/powermail`, `in2code/powermail_cond` | `^14.3`, `^14.0` with `composer config repositories.in2code composer https://in2code.repo.packagist.com/<your-organisation>/` | same | in2code Early Access (public Packagist ends at 13.4.0 / 13.1.3), as the page says | 14.3.0 / 14.0.1 | ok (private by nature; "Get the code" → `github.com/in2code-de/powermail`) |

TYPO3 Extension Repository: no page links a TER entry of a package (only `extensions.typo3.org/` itself in an Astryx
demo footer, 206). Documentation links: seven `docs.typo3.org` URLs, all 200, all `main` of the referenced manual,
which is what the pages mean (core references, Content Blocks, Fluid, two third-party AI extensions on the talk page).

### B.2 Version numbers stated on pages

Every "this lab runs X", "needs X or newer" and "X or later" next to a package name was compared with
`composer.lock` and with the package's `composer.json` and newest tag. All agree after this morning's corrections:
nr-mcp-agent 0.40 on nr-llm 0.55, "nr-llm 0.45 or newer" (nr-mcp-agent requires `^0.45 … ^0.55`), News 14.1.3,
Apache Solr 14.0.2, Visual Editor "1.10.2 or newer" (VEE requires `^1.10.2`) and "runs with 1.12.0" (lock 1.12.0),
templates "Content Blocks 2.4 and Visual Editor 1.8" (`^2.4`, `^1.8`), Innesto "Desiderio 4.3 or newer" (`^4.3`),
WorkOS "SDK 9.4" (`^9.4`, lock 9.7.0), Blog "TYPO3 13.4 and 14.3, PHP 8.2" (`^13.4.15 || ^14.3`, `^8.2`), nr-llm
"TYPO3 13.4 and 14.3 on PHP 8.2", Powermail 14.3 / Conditions 14.0, the skill pages' "nr_llm 0.34, 0.35, 0.41.3 … or
0.51.1 and every later release (tested up to 0.55.2)" (morning's P4 is resolved), Developer tools "nr-llm 0.55.2,
nr-mcp-agent 0.40.0, MCP server fork 0.9.8". Numbers that are not package versions (Astryx 0.6.2 in a documentation
mock-up, "Desiderio 2.6" in demo news, protocol versions A2A 1.0, AP2 v0.2.0, Poppy draft 0.1, the talk's "nr-llm
0.43.19 · checked on 6 Nov 2026") were read in context and are correct as what they claim.

No page names an unreleased version. Unreleased working-branch versions searched for: agent-nexus 4.1.4, astryx-typo3
2.7.1, innesto 2.3.5, records-list-* 2.0.4, VEE 1.8.0, easy-workspace 1.12.0, webcon-jev 0.3.3, x402 1.4.3,
powermail-studio 0.1.0. None appears.

### B.3 Downloads

No rendered page links a local download any more (the 4,399 local references are images, films, subtitles, one audio
file and two JSON files). Nothing links `install.txt`, `db-public.zip`, `fileadmin-public.zip` or `/fileadmin/_downloads/`.
`/downloads/` ("A copy of the lab, on request") answers 200 in all four languages. `install.txt`, `db-public.zip`,
`fileadmin-public.zip` answer 404. Left over: `fileadmin/_downloads/snapshot-readme.txt` (23 September) is still served
(200), and `sys_file` still lists nine `/_downloads/` files (uids 1104–1112) as present although eight are gone (owner:
delete the folder and its index rows, or let the file list's indexer mark them missing).

External download files: the talk's PDF on `lufox-digital.github.io` (200, PDF), the Karpathy USAciv source zip (206),
two conference PDFs on `/ai/agentic-skills/` (206), Ollama's `install.sh`/`install.ps1` and T3 Code's `install.sh`
(200, scripts). All are what the link text says.

### B.4 Commands printed on pages

| Command (pages) | Check | Ran (read-only) | Verdict |
|---|---|---|---|
| 22 `composer config repositories.<name> vcs <url>` lines | syntax `composer config repositories.<name> <type> <url>` per Composer's docs; every URL public | `git ls-remote` on each | ok |
| `composer config repositories.in2code composer https://in2code.repo.packagist.com/<your-organisation>/` | placeholder clearly marked; needs an Early Access subscription, as the page says | — | ok |
| 34 `composer require …` package names | name = `composer.json` name; constraint resolvable (B.1) | `composer show --all` for the 13 Packagist names; `git ls-remote --tags` for the 22 VCS names | ok |
| `vendor/bin/typo3 extension:setup [--extension=…]`, `cache:flush`, `agentnexus:seed-site --base=…`, `abilities:list`, `astryx-typo3:site:seed --content`, `ddev exec php vendor/webconsulting/astryx-typo3/Build/Scripts/apply-schema.php [--apply]` | commands exist in the lab (`typo3 list`), script exists in the package | `typo3 list` | ok |
| `git clone https://github.com/dirnbauer/typo3-skills.git && cd typo3-skills && ./install.sh`; 12 skill loops `for s in …; do ln -s …` | repository public, default branch `main`, `install.sh` present; every named skill folder exists (morning check; repository unchanged since) | `git ls-remote` | ok |
| `git clone https://github.com/MiaAI-Lab/Inkling-Small-NVFP4-Dual-DGX-Sparks.git`, `git clone https://github.com/ggml-org/llama.cpp` | public | `git ls-remote` | ok |
| `brew install llama.cpp`, `brew uninstall llama.cpp` | formula exists, stable 1.1.1 (the page says "brew installs v1.1.1") | `brew info llama.cpp` | ok |
| `brew install --cask t3-code` | cask exists, 0.1.13 | `brew info --cask t3-code` | ok |
| `brew install --cask l0ng-ai/tap/openidea` | tap repository `l0ng-ai/homebrew-tap` public (not tapped: `brew info` would add the tap) | `git ls-remote` | ok |
| `curl -fsSL https://ollama.com/install.sh \| sh`, `curl -fsSL https://t3.codes/install.sh \| sh` | both answer with a shell script (Ollama via GitHub release assets) | one GET each, not executed | ok |
| `ollama run/show/ps/rm qwen4`, `ollama --version`, `ollama -v`, `ollama launch claude --model qwen4` | `ollama.com/library/qwen4` and `/tags` 200; Homebrew's ollama is 0.40.21 | `brew info ollama` | ok |
| `pip install -U mlx-vlm`, `pip show mlx-vlm`, `pip install -q huggingface_hub hf_transfer`, `hf cache ls`, `hf cache rm model/…` | PyPI projects exist; `hf` CLI documented at the linked Hugging Face page | one GET each | ok |
| `uv tool install git+https://github.com/NVIDIA/skillspector.git` | public | `git ls-remote` | ok |
| `claude mcp add agentation -- npx -y agentation-mcp server`, `claude mcp add openidea -- /Applications/OpenIDEA.app/…/openidea --mcp-stdio` | `claude mcp add <name> -- <command>` is the documented form; npm `agentation-mcp` 1.3.2, PolyForm-Shield-1.0.0 (as the page says) | `npm view agentation-mcp version license` | ok |
| `curl … http://localhost:8080/…`, `http://localhost:11434/…`, `http://10.0.0.1:8888/…`, `curl -H "Authorization: Bearer $MEDATLAS_KEY" …`, `npm install @signalbureau/browser` | examples for the reader's own machine, an example API key variable, a fictional terminal demo | — | ok (by design) |

### B.5 External links

678 distinct external URLs (plus 23 repository URLs that appear only inside install blocks): 507 requested, 171 not
(105 placeholders or private/production hosts, 66 repeated share intents: one per network was requested). Results:
453 answer 200/206, 36 are bot walls, 21 were the stale talk-page and Developer tools links (corrected, C1/C2), the rest
are placeholders and text artefacts. Full list in the appendix.

Do not answer 200 (excluding corrected ones):

| URL (pages) | Answer | Verdict |
|---|---|---|
| 21 `unsplash.com/photos/…` (blog classico, Camino, Quiet Pages) | 401 "within.website" challenge | bot wall; exist in a browser |
| 9 `www.w3.org/…` (Astryx demo components) | 403 | bot wall |
| `www.iso.org/iso-9001…`, `…/iso-14001…` (Astryx footer) | 403 | bot wall |
| `www.facebook.com/typo3` (Camino), `www.whatsapp.com/` (Yoga) | 400 | bot wall / login |
| `gitlab.sgalinski.de/typo3/sg_apicore` (`/features/sg-apicore/`) | 403 | bot wall; Packagist confirms the repository |
| `brotkrueml.dev/presentations/t3cm26/schema.html` (`/ai/agentic-skills/`) | 402 | answers "Payment Required" to scripts (the page is a slide deck); manual check advised |
| `mastodon.social/@example` 410, `www.linkedin.com/in/example` 999 (`/content-types/people-team/`) | — | placeholder demo profiles (morning P14) |
| `http://typo3.org/ns/…` ×2 (`/templates/`) | 404 | XML namespaces in a code sample |
| `host.docker.internal:…`, `ingest.eu.signalbureau.io` | no DNS / TLS | example address / fictional demo |

Redirects to a different site: Google Maps (`maps.google.com` → `www.google.com/maps`, 56 pages), Ollama installers →
`release-assets.githubusercontent.com`, `typo3.org/community/meet/chat-slack` → `docs.typo3.org` (Astryx demo),
threads.net intent → threads.com login. Same-site moves worth noting: `support.apple.com/kb/SP652` →
`/en-us/118464`, `apple.com/macbook-pro/specs/` → a sub-page, `personalagentprotocol.org/docs/spec` →
`/docs/1.0/spec`. `typo3-demo.netresearch.de` (the talk page's demo links) answers and sends to its login, as a
backend link should.

### B.6 The owner's repositories linked from pages

All 27 `dirnbauer/…` repositories linked or named answer anonymously, default branch `main` (what every clone command
expects), none archived. Licence stated on the pages (GPL-2.0-or-later; skills: code MIT, content CC-BY-SA-4.0) =
`composer.json` licence of every repository.

| Repository | README install instructions vs. page | Licence file | Verdict |
|---|---|---|---|
| astryx-typo3 | README: bare `composer require webconsulting/astryx-typo3` (fails: not on Packagist); page adds three repository lines | **none** on `main` (exists on working branch `fixes-2026-12`) | README: owner; licence: waits for release 2.7.1 |
| desiderio | README: bare `composer require webconsulting/desiderio`; pages add the two repository lines | LICENSE | README: owner |
| innesto | same as page | **none** on `main` (on `fixes-2026-12`) | waits for release 2.3.5 |
| skillflow | README bare `require`; page adds the repository line | LICENSE | README: owner |
| typo3-abilities | README bare `require` | LICENSE | README: owner |
| typo3-agent-nexus | README bare `require` (working branch adds the line) | LICENSE | README: waits for 4.1.4 |
| typo3-agentation | README bare `require`; README links `LICENSE` | **none** (README badge links a missing file) | owner |
| typo3-ai-assistant | same as page | **none** | owner |
| typo3-docx | README bare `require …:^2.2` | **none** | owner |
| typo3-image-workbench | README bare `require` | **none** (also none in the clone) | owner |
| typo3-llms-txt | README bare `require` | LICENSE | README: owner |
| typo3-mcp-server | README: repository line for Abilities only, `composer require hn/typo3-mcp-server` (resolves to Packagist's v0.8.0 of the original, not the fork) | LICENSE | README: owner |
| typo3-poppy (public since today) | README: `composer config repositories.poppy git git@gitlab.webconsulting.at:…` (private, SSH) | LICENSE | README: owner (the pages are corrected, C3) |
| typo3-powermail-studio (public since today) | README: `composer require webconsulting/powermail-studio:^0.1` | LICENSE | **waits for the release 0.1.0** (no tag yet; no page links it) |
| typo3-records-list-examples / -types | same as page | examples: **none** on `main` (on `fixes-2026-12`); types: LICENSE | waits for 2.0.4 |
| typo3-skills | same as page (`git clone` + `install.sh`) | LICENSE, LICENSE-MIT, LICENSE-CC-BY-SA-4.0 | ok |
| typo3-skillspector | same as page | **none** (also none in the clone) | owner |
| typo3-visual-editor-enhancements | README bare `require` | LICENSE | README: owner |
| typo3-webcon-easy-workspace | README `^1.11` with the repository line; pages `^1.9`/`^1.10` | LICENSE | ok (both resolve to 1.11.2) |
| typo3-webcon-jev | README bare `require` | **none** on `main` (on `overhaul/2026-12`) | licence waits for 0.3.3; README: owner |
| typo3-webcon-templates (public since today) | no install line; no page links the repository | LICENSE | ok |
| typo3-x402-paywall | README bare `require` (working branch adds the line) | LICENSE | waits for 1.4.3 |
| workos | README bare `require`; README badge links `LICENSE` | **none** | owner |
| webconsulting-typo3-lab | `git clone` in README; pages link only `tree/main/patches` | LICENSE | ok |
| friendlycaptcha-typo3, solr_numbered_pagination (forks) | upstream READMEs (Packagist names) | LICENSE.txt | ok |

## Corrections made

Source first, then the records through DataHandler (live workspace, `_cli_`). The section seeders were not run:
another worker had uncommitted edits in the Developer tools sources (`20-openidea.yaml`, `30-t3code.yaml`,
`60-qwen-4-35b.yaml`, the three `developer-tools.json`) and `seed-poppy --dry-run` showed two updates and two creations
on page 2086 that another run had changed at 20:48; running either seeder would have applied someone else's unfinished
or deliberate state. The records were set to exactly what the edited payload holds: `seed-poppy --dry-run` reports
them unchanged afterwards. Originals: `~/lab-backups/2026-12-05/qa3/orig/`.

| # | Source | Records | Before | After |
|---|---|---|---|---|
| C1 | `Content/developer-tools/10-overview.yaml` (l. 192), `40-local-models.yaml` (l. 462), `Translations/desiderio/{de,zh,hu}.d/developer-tools.json` (key and value, 4 × each) | tt_content 220912, 220971 and their de/zh/hu translations (8) on `/developer-tools/` and `/developer-tools/local-models/` | `https://github.com/netresearch/t3x-nr-llm` | `https://github.com/lufox-digital/t3x-nr-llm` |
| C2 | none needed: `netresearch-talk` payload and translation memories were corrected this morning | `desiderio_icon_card_link` 20475–20478, 20527–20530, 20579–20582 and `resource_library_items` 1495–1503 (de/zh/hu) on `/ai/netresearch-talk/` | `netresearch.github.io/modularer-ki-stack-page/…` (404), `github.com/netresearch/modularer-ki-stack-page`, `…/t3x-nr-llm/tree/main/Documentation/Adr` | the default-language record's link (`lufox-digital.github.io/…`, `github.com/lufox-digital/…`) |
| C3 | `Content/poppy/poppy.payload.json` (4 strings) | tt_content 161349 (`/agent-nexus/poppy`, "What comes next"), 161219 (`/poppy/help`, "Run the checks"), `resource_library_items` 1351 (link and description), `feature_numbered_items` 1697 (`/poppy/pi-durable`) | `gitlab.webconsulting.at/extensions/typo3-poppy[/-/tree/main/Examples/pi-durable]` "(private GitLab, access on request)" | `github.com/dirnbauer/typo3-poppy[/tree/main/Examples/pi-durable]` "public on GitHub"; `Examples/pi-durable` exists on `main` |

Verified on the rendered pages afterwards: `/de/` and `/zh/ai/netresearch-talk/` 0 old, 17 new links; Developer tools
(en/de/hu) 0 old, 1 new each; the three Poppy pages 0 GitLab links. The Agent Nexus site has one language, so C3 has
no translations.

Why C2 happened: the site translator (`site_package` `SiteTranslator`) translates only input/text fields and syncs
`l10n_mode = exclude` scalars; a `link` field of a child record without `l10n_mode` is copied once when the translation
is created and never again, so a changed English link stays old in every language (`sitepackage:content:translate
--pages=9195 --dry-run` reported nothing to do). Only these two tables were affected (query over all 188 link/url
columns of translatable tables). Proposal for the owner: give external `link` columns `l10n_mode = exclude`, or let
the translator copy a `link` value from the default language when the translation still holds the old default value.

## Resolved by the planned releases

| Reference | Waits for |
|---|---|
| Powermail Studio README `composer require webconsulting/powermail-studio:^0.1` (no tag) | release 0.1.0 of `dirnbauer/typo3-powermail-studio` |
| Downloads page: "a copy needs … two packages from a private GitLab" (en/de/zh/hu) | the lab's `composer.json` switching Poppy and Webcon Templates from `git@gitlab.webconsulting.at` to their public GitHub repositories; then the sentence names only in2code's Early Access |
| Licence files missing on `main` of astryx-typo3, innesto, typo3-records-list-examples, typo3-webcon-jev | releases 2.7.1, 2.3.5, 2.0.4, 0.3.3 (the files exist on the working branches) |
| READMEs of agent-nexus and x402-paywall without the repository line | 4.1.4, 1.4.3 (working branches add it) |

## Needs the owner

1. **Agentation default** (F1): `defaultOptIn = 0`, or run the `agentation-mcp` sync server in DDEV. Today every
   backend page of every user, editors included, shows the toolbar and logs two 502s.
2. **READMEs with a bare `composer require`** (desiderio, astryx-typo3, skillflow, typo3-abilities, typo3-agentation,
   typo3-docx, typo3-image-workbench, typo3-llms-txt, typo3-visual-editor-enhancements, typo3-webcon-jev, workos;
   typo3-mcp-server installs Packagist's original v0.8.0): none of these packages is on Packagist, so the README's
   command fails where the page's works. And the public Poppy README still installs from the private GitLab over SSH.
3. **Licence files** on `main` of typo3-agentation, typo3-ai-assistant, typo3-docx, typo3-image-workbench,
   typo3-skillspector and workos (no working branch has one; agentation's and workos's README badges link the missing
   file).
4. **`composer.lock`**: `netresearch/nr-browser-ai` v0.9.0 still has source and dist on `github.com/netresearch/…`
   (today a redirect to `lufox-digital`; the old organisation name now belongs to someone else). Updating that one
   package refreshes the URLs (`composer update netresearch/nr-browser-ai`; not run, Composer was out of scope).
5. **Seeder conflict on page 2086** (`/ai/agent-nexus/`): `seed-poppy` wants "Explore six agent protocols…", the Poppy
   card and `NEW_poppy_technical`; the page has "five agent protocols" since 20:48 today. Decide which seeder owns it.
6. **Site translator and links** (C2): see the proposal above.
7. **Redirect 70** points to itself (F6); **`/fileadmin/_downloads/`** leftovers and nine stale `sys_file` rows (B.3).
8. Third-party: `supseven/inline-page-module` nonce on TYPO3 14 (F2), `multisite-belogin` preview CSP (F3), Visual
   Editor's hard-coded "Edit Page" (F4).
9. Prose on four Desiderio content-type pages (`/content-types/content-editorial/`, `features-benefits`,
   `data-dashboards`, all languages) says "run `composer require webconsulting/desiderio`" in running text without the
   repository lines; correct for a Packagist release, misleading until then. Code blocks are right.

## Appendix: every external reference

| Page (first of n) | URL | HTTP | Verdict |
|---|---|---|---|
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://10.0.0.1:8888/v1 | — | not requested: placeholder/private/production |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://10.0.0.1:8888/v1/completions | — | not requested: placeholder/private/production |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://10.0.0.1:8888/v1/models | — | not requested: placeholder/private/production |
| `/de/developer-tools/local-models/ (+7)` | http://host.docker.internal:11434 | 0 | example address in a command / fictional demo |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://host.docker.internal:8080/v1 | 0 | example address in a command / fictional demo |
| `/de/developer-tools/local-models/ (+7)` | http://localhost:11434/v1/chat/completions | — | not requested: placeholder/private/production |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://localhost:8080/health | — | not requested: placeholder/private/production |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://localhost:8080/v1 | — | not requested: placeholder/private/production |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | http://localhost:8080/v1/chat/completions | — | not requested: placeholder/private/production |
| `/de/templates/ (+3)` | http://typo3.org/ns/TYPO3/CMS/Fluid/ViewHelpers | 404 | XML namespace in a code sample, not a link |
| `/de/templates/ (+3)` | http://typo3.org/ns/Webconsulting/WebconTemplates/Components/Odera/ComponentCollection | 404 | XML namespace in a code sample, not a link |
| `/ai/netresearch-talk/ (+3)` | https://a2a-protocol.org/latest/topics/a2a-and-mcp/ | 206 | ok |
| `/agent-nexus/ (+2)` | https://a2a-protocol.org/v1.0.1/specification/ | 206 | ok |
| `/agent-nexus/ (+2)` | https://a2ui.org | 206 | ok |
| `/ai/agentic-skills/accessibility/ (+3)` | https://acme.ddev.site | — | not requested: placeholder/private/production |
| `/de/technical-features/ (+3)` | https://alpinejs.dev | 200 | ok |
| `/agent-nexus/ (+2)` | https://ap2-protocol.org | 206 | ok |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder` | https://api.whatsapp.com/send?text=A%20conversation%20with%20a%20bookbinder%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fa-conversation-with-a-bookbinder | 200 | ok |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://api.whatsapp.com/send?text=Building%20tools%20that%20disappear%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fbuilding-tools-that-disappear | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://api.whatsapp.com/send?text=Field%20notes%20from%20a%20small%20harbour%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Ffield-notes-from-a-small-harbour | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column` | https://api.whatsapp.com/send?text=In%20praise%20of%20the%20narrow%20column%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fin-praise-of-the-narrow-column | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://api.whatsapp.com/send?text=The%20grammar%20of%20good%20buttons%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-grammar-of-good-buttons | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://api.whatsapp.com/send?text=The%20quiet%20craft%20of%20writing%20on%20the%20web%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-quiet-craft-of-writing-on-the-web | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://api.whatsapp.com/send?text=What%20I%20learned%20from%20a%20year%20of%20walking%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwhat-i-learned-from-a-year-of-walking | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://api.whatsapp.com/send?text=Writing%20against%20the%20algorithm%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwriting-against-the-algorithm | — | not requested: share intent (one per host checked) |
| `/astryx-typo3/components/conversion/ (+1)` | https://apps.apple.com/ | 206 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://atlas.webconsulting.at/ | — | not requested: placeholder/private/production |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://atlas.webconsulting.at/at/ | — | not requested: placeholder/private/production |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://atlas.webconsulting.at/at/data.html | — | not requested: placeholder/private/production |
| `/de/innesto-demo/ (+3)` | https://blocks.so | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/r/stats-06.json | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/r/stats-10.json | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/r/stats-13.json | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/r/stats-14.json | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/stats/stats-06 | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/stats/stats-10 | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/stats/stats-13 | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://blocks.so/stats/stats-14 | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://brotkrueml.dev/presentations/t3cm26/schema.html | 402 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/ (+22)` | https://bsky.app/ | 200 | ok |
| `/camino/camino-route-comparison` | https://caminofrances.info/ | 206 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:2024-09-11_HAPPINESS_BULKER_-_IMO_9919515_%E2%80%93_Port_Angeles_WA_USA.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Bois_Raquet,_in_the_High_Fens_%E2%80%93_Eifel_Nature_Park_(DSCF6655).jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Clapham_Common_Tube_Station_Platforms_-_Oct_2007.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Container_cranes_at_the_MPET-_MSC_PSA_European_Terminal_in_Port_of_Antwerp_(Kieldrecht,_Belgium)_during_the_sunset_civil_twilight_(DSCF3901).jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:De_Molen_(windmill)_and_the_nuclear_power_plant_cooling_tower_in_Doel,_Belgium_(DSCF3859).jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Dodekanisos_express_Panormitis.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Dust_storm_approaching_Stratford,_Texas.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Flinders_Street_Station,_Melbourne,_at_the_intersection_of_Swanston_Street_and_Flinders_Street,_1927_-_Glass_plate.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Guineabissau_oli_2018137_lrg.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:High-voltage_transformer_750_kV_%D0%A2%D1%80%D0%B0%D0%BD%D1%81%D1%84%D0%BE%D1%80%D0%BC%D0%B0%D1%82%D0%BE%D1%80_750_%D0%BA%D0%92.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Khongoryn_Els_14.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Lindau_Harbor_Lake_Constance_MS_Schwaben_01.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Oil_platform_P-51_(Brazil).jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Port_and_lighthouse_overnight_storm_with_lightning_in_Port-la-Nouvelle.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Railway_and_the_Doel_nuclear_power_station_cooling_tower_during_sunset_civil_twilight_in_Kieldrecht,_Belgium_(DSCF3913).jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Railway_station_Kreiensen_1963.JPG | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Reftinsky_reservoir_of_Sverdlovsk_region.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:RhB_ABe_4-4_III_Kreisviadukt_Brusio.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://commons.wikimedia.org/wiki/File:Turbinenhaus,_Laufwasserkraftwerk_Kachlet.jpg | 200 | ok |
| `/templates/halftone/colophon` | https://creativecommons.org/licenses/by/2.0/ | 206 | ok |
| `/templates/halftone/colophon` | https://creativecommons.org/licenses/by/3.0/ | 206 | ok |
| `/templates/halftone/colophon` | https://creativecommons.org/licenses/by/3.0/br/deed.en | 206 | ok |
| `/templates/halftone/colophon` | https://creativecommons.org/licenses/by/3.0/de/deed.en | 206 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv (+1)` | https://creativecommons.org/licenses/by/4.0/ | 206 | ok |
| `/templates/halftone/colophon` | https://creativecommons.org/publicdomain/mark/1.0/ | 206 | ok |
| `/templates/halftone/colophon (+1)` | https://creativecommons.org/publicdomain/zero/1.0/ | 206 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://data.statistik.gv.at/ | 200 | ok |
| `/astryx-typo3/components/features/ (+51)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Grid_layout | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Scroll_snap | 206 | ok |
| `/astryx-typo3/components/features/ (+51)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/align-items | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/grid-column | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/order | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/overflow-x | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/position | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Selectors/:nth-child | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Values/color_value/light-dark | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/details | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/figure | 206 | ok |
| `/astryx-typo3/components/features/ (+51)` | https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/ol | 206 | ok |
| `/astryx-typo3/components/features/ (+51)` | https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/ul | 206 | ok |
| `/agent-nexus/poppy/pi-durable` | https://developers.cloudflare.com/changelog/post/2026-10-02-pi-harness/ | 200 | ok |
| `/agent-nexus/ (+2)` | https://docs.ag-ui.com/spec/1.0 | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://docs.google.com/presentation/d/1QZPMNXPM5zyvI7NEMbJfU9NV26PZpzYLFmYSmg9Iz-Y/edit | 200 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://docs.nvidia.com/cuda/archive/10.2/cuda-toolkit-release-notes/index.html | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://docs.nvidia.com/dgx/dgx-spark/release-notes.html | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://docs.nvidia.com/dgx/dgx-spark/spark-clustering.html | 200 | ok |
| `/de/developer-tools/local-models/ (+7)` | https://docs.ollama.com/faq | 200 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://docs.ollama.com/gpu | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://docs.ollama.com/linux | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://docs.ollama.com/macos | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://docs.ollama.com/windows | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://docs.sglang.io/cookbook/autoregressive/ThinkingMachines/Inkling-Small | 200 | ok |
| `/astryx-typo3/components/conversion/ (+3)` | https://docs.typo3.org/ | 200 | ok |
| `/astryx-typo3/components/conversion/ (+51)` | https://docs.typo3.org/c/typo3/cms-form/main/en-us/ | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://docs.typo3.org/m/typo3/reference-tca/main/en-us/ColumnsConfig/Type/Select/Single/Index.html | 200 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://docs.typo3.org/other/typo3fluid/fluid/main/en-us/ | 200 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://docs.typo3.org/p/friendsoftypo3/content-blocks/main/en-us/ | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://docs.typo3.org/p/madj2k/t3-ai-assistant/main/en-us/Introduction/ArchitectureOverview.html | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://docs.typo3.org/p/nitsan/ns-t3af/main/en-us/Index.html | 200 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://ec.europa.eu/eurostat/databrowser/view/nama_10r_3gdp/default/table | 206 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://en.wikipedia.org/wiki/Advanced_Vector_Extensions | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://ephraimduncan.com | 200 | ok |
| `/14/agent-nexus-try-five-agent-protocols-on-typo3 (+34)` | https://example.com/ | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/blog/accessibility-by-default | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/blog/fluid-component-architecture | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/blog/per-page-theme-presets | — | not requested: placeholder/private/production |
| `/content-types/footers-utility-areas/ (+3)` | https://example.com/cookies | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/accessibility | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/apply_link_1 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/apply_link_2 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/apply_link_3 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/apply_link_4 | — | not requested: placeholder/private/production |
| `/content-types/leads-conversion/ (+3)` | https://example.com/desiderio/booking | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components/atoms | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components/layout | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components/molecules | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components?tab=atoms | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components?tab=layout | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components?tab=molecules | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/components?tab=overview | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/content-elements | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/content-elements/data | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/content-elements/hero | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/content-elements/pricing | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/accessibility | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/atoms | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/audit | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/content-blocks | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/icons | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/install | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/integrations | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/layout | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/molecules | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/seeding | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/site-settings | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/themes | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs/upgrading | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs?step=install | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs?step=publish | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs?step=seed | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/docs?step=theme | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/elements?page=1 | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/elements?page=3 | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/elements?page=4 | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/elements?page=5 | — | not requested: placeholder/private/production |
| `/content-types/footers-utility-areas/ (+3)` | https://example.com/desiderio/full_terms_link_1 | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/integrations | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/integrations/forms | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/integrations/news | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/integrations/solr | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/integrations/visual-editor | — | not requested: placeholder/private/production |
| `/astryx-typo3/ (+17)` | https://example.com/desiderio/link_1 | — | not requested: placeholder/private/production |
| `/content-types/trust-social-proof/ (+3)` | https://example.com/desiderio/link_10 | — | not requested: placeholder/private/production |
| `/content-types/trust-social-proof/ (+3)` | https://example.com/desiderio/link_11 | — | not requested: placeholder/private/production |
| `/content-types/trust-social-proof/ (+3)` | https://example.com/desiderio/link_12 | — | not requested: placeholder/private/production |
| `/astryx-typo3/ (+17)` | https://example.com/desiderio/link_2 | — | not requested: placeholder/private/production |
| `/astryx-typo3/ (+17)` | https://example.com/desiderio/link_3 | — | not requested: placeholder/private/production |
| `/astryx-typo3/ (+17)` | https://example.com/desiderio/link_4 | — | not requested: placeholder/private/production |
| `/astryx-typo3/ (+13)` | https://example.com/desiderio/link_5 | — | not requested: placeholder/private/production |
| `/astryx-typo3/ (+5)` | https://example.com/desiderio/link_6 | — | not requested: placeholder/private/production |
| `/content-types/trust-social-proof/ (+3)` | https://example.com/desiderio/link_7 | — | not requested: placeholder/private/production |
| `/content-types/trust-social-proof/ (+3)` | https://example.com/desiderio/link_8 | — | not requested: placeholder/private/production |
| `/content-types/trust-social-proof/ (+3)` | https://example.com/desiderio/link_9 | — | not requested: placeholder/private/production |
| `/content-types/leads-conversion/ (+3)` | https://example.com/desiderio/office-hours | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/pricing | — | not requested: placeholder/private/production |
| `/content-types/hero-landing-intros/ (+3)` | https://example.com/desiderio/primary_button_link_1 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+7)` | https://example.com/desiderio/profile_link_1 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+7)` | https://example.com/desiderio/profile_link_2 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+7)` | https://example.com/desiderio/profile_link_3 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/profile_link_4 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/profile_link_5 | — | not requested: placeholder/private/production |
| `/content-types/people-team/ (+3)` | https://example.com/desiderio/profile_link_6 | — | not requested: placeholder/private/production |
| `/content-types/leads-conversion/ (+3)` | https://example.com/desiderio/quote | — | not requested: placeholder/private/production |
| `/content-types/hero-landing-intros/ (+7)` | https://example.com/desiderio/secondary_button_link_1 | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/desiderio/slide_link_4 | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/desiderio/slide_link_5 | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/desiderio/slide_link_6 | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/desiderio/slide_link_7 | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/desiderio/slide_link_8 | — | not requested: placeholder/private/production |
| `/content-types/content-editorial/ (+3)` | https://example.com/desiderio/slide_link_9 | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/styleguide | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/themes | — | not requested: placeholder/private/production |
| `/content-types/navigation-wayfinding/ (+3)` | https://example.com/desiderio/themes/dark-mode | — | not requested: placeholder/private/production |
| `/content-types/footers-utility-areas/ (+3)` | https://example.com/imprint | — | not requested: placeholder/private/production |
| `/content-types/footers-utility-areas/ (+3)` | https://example.com/privacy | — | not requested: placeholder/private/production |
| `/content-types/footers-utility-areas/ (+3)` | https://example.com/privacy/cookies | — | not requested: placeholder/private/production |
| `/content-types/rte-combinations/ (+3)` | https://example.com/rte-link | — | not requested: placeholder/private/production |
| `/content-types/hero-landing-intros/ (+3)` | https://example.com/signup | — | not requested: placeholder/private/production |
| `/content-types/footers-utility-areas/ (+3)` | https://example.com/terms | — | not requested: placeholder/private/production |
| `/content-types/hero-landing-intros/ (+3)` | https://example.com/tour | — | not requested: placeholder/private/production |
| `/astryx-typo3/components/content/ (+51)` | https://example.test/ | — | not requested: placeholder/private/production |
| `/astryx-typo3/components/social-proof/ (+1)` | https://extensions.typo3.org/ | 206 | ok |
| `/astryx-typo3/components/conversion/ (+1)` | https://forge.typo3.org/ | 206 | ok |
| `/de/technical-features/ (+3)` | https://friendlycaptcha.com | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://garv.in/typo3/mtug-v14/ | 206 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://get.typo3.org/version/14 | 206 | ok |
| `/content-types/people-team/ (+11)` | https://github.com | 206 | ok |
| `/de/features/visual-editor/ (+3)` | https://github.com/FriendsOfTYPO3/visual_editor | 206 | ok |
| `/de/developer-tools/local-models/ (+3)` | https://github.com/MiaAI-Lab | 206 | ok |
| `/de/developer-tools/local-models/hardware/ (+7)` | https://github.com/MiaAI-Lab/Inkling-Small-NVFP4-Dual-DGX-Sparks | 206 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://github.com/MiaAI-Lab/Inkling-Small-NVFP4-Dual-DGX-Sparks.git | 206 | ok (clone URL) |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://github.com/NVIDIA/dgx-spark-playbooks/tree/main/nvidia/connect-two-sparks | 206 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://github.com/NVIDIA/dgx-spark-playbooks/tree/main/nvidia/ollama | 206 | ok |
| `/14/skillspector-security-checks-for-agent-skills (+4)` | https://github.com/NVIDIA/skillspector.git | 206 | ok (clone URL) |
| `/de/templates/ (+4)` | https://github.com/Scintillaweb/Yoga-Fitness | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/Scintillaweb/Yoga-Fitness/blob/e39096020ae7a04f1699dd9df114d5b964caf8ae/LICENSE | 206 | ok |
| `/de/features/solr/ (+3)` | https://github.com/TYPO3-Solr/ext-solr | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://github.com/TYPO3/dev-companion | 206 | ok |
| `/astryx-typo3/components/conversion/ (+1)` | https://github.com/TYPO3/typo3 | 206 | ok |
| `/de/features/blog/ (+3)` | https://github.com/TYPO3GmbH/blog | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/agnilem/parley-astro | 206 | ok |
| `/de/templates/ (+5)` | https://github.com/agnilem/parley-astro/blob/50a90560601c815081e31679e32a59a2b9ec33df/LICENSE | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/anthropics/claude-plugins-official/tree/main/plugins/code-simplifier | 206 | ok |
| `/de/developer-tools/local-models/ (+3)` | https://github.com/ashhart/TensorFold | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/autodudesde/ai-suite | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/b13/aim | 206 | ok |
| `/14/astryx-for-typo3-metas-design-system-no-react (+6)` | https://github.com/dirnbauer/astryx-typo3 | 206 | ok |
| `/14/astryx-for-typo3-metas-design-system-no-react (+6)` | https://github.com/dirnbauer/astryx-typo3.git | 206 | ok (clone URL) |
| `/astryx-typo3/components/pricing/ (+51)` | https://github.com/dirnbauer/astryx-typo3/blob/main/THIRD_PARTY_NOTICES.md | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/issues | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-addon-list | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-billing-note | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-bundle-panel | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-calculator | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-discount-note | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-enterprise-panel | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-guarantee-band | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-included-checklist | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-offer-price | 206 | ok |
| `/astryx-typo3/components/pricing/ (+51)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-plan-card | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-plan-spotlight | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-single-price | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-tco-compare | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-trial-terms | 206 | ok |
| `/astryx-typo3/components/pricing/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/ContentBlocks/ContentElements/pricing-usage-table | 206 | ok |
| `/astryx-typo3/components/data/ (+1)` | https://github.com/dirnbauer/astryx-typo3/tree/main/Tests | 206 | ok |
| `/14/desiderio-finished-typo3-pages-from-244-elements (+121)` | https://github.com/dirnbauer/desiderio | 206 | ok |
| `/14/astryx-for-typo3-metas-design-system-no-react (+36)` | https://github.com/dirnbauer/desiderio.git | 206 | ok (clone URL) |
| `/de/technical-features/ (+3)` | https://github.com/dirnbauer/desiderio/actions/workflows/ci.yml | 206 | ok |
| `/content-types/navigation-wayfinding/ (+3)` | https://github.com/dirnbauer/desiderio/releases | 206 | ok |
| `/de/technical-features/ (+3)` | https://github.com/dirnbauer/desiderio/tree/main/Resources/Private/Components | 206 | ok |
| `/de/features/powermail/ (+3)` | https://github.com/dirnbauer/friendlycaptcha-typo3.git | 206 | ok (clone URL) |
| `/14/innesto-new-content-elements-in-one-command (+4)` | https://github.com/dirnbauer/innesto | 206 | ok |
| `/14/innesto-new-content-elements-in-one-command (+8)` | https://github.com/dirnbauer/innesto.git | 206 | ok (clone URL) |
| `/14/innesto-new-content-elements-in-one-command` | https://github.com/dirnbauer/innesto/tree/main/Documentation | 206 | ok |
| `/14/skillflow-the-same-ai-review-for-every-draft (+4)` | https://github.com/dirnbauer/skillflow | 206 | ok |
| `/14/skillflow-the-same-ai-review-for-every-draft (+4)` | https://github.com/dirnbauer/skillflow.git | 206 | ok (clone URL) |
| `/14/skillflow-the-same-ai-review-for-every-draft` | https://github.com/dirnbauer/skillflow/tree/main/Documentation | 206 | ok |
| `/de/features/solr/ (+3)` | https://github.com/dirnbauer/solr_numbered_pagination.git | 206 | ok (clone URL) |
| `/14/abilities-registry-one-rulebook-for-ai-agents (+4)` | https://github.com/dirnbauer/typo3-abilities | 206 | ok |
| `/14/abilities-registry-one-rulebook-for-ai-agents (+9)` | https://github.com/dirnbauer/typo3-abilities.git | 206 | ok (clone URL) |
| `/14/agent-nexus-try-five-agent-protocols-on-typo3 (+4)` | https://github.com/dirnbauer/typo3-agent-nexus | 206 | ok |
| `/14/agent-nexus-try-five-agent-protocols-on-typo3 (+4)` | https://github.com/dirnbauer/typo3-agent-nexus.git | 206 | ok (clone URL) |
| `/14/agentation-page-feedback-for-coding-agents (+4)` | https://github.com/dirnbauer/typo3-agentation | 206 | ok |
| `/14/agentation-page-feedback-for-coding-agents (+4)` | https://github.com/dirnbauer/typo3-agentation.git | 206 | ok (clone URL) |
| `/14/agentation-page-feedback-for-coding-agents (+4)` | https://github.com/dirnbauer/typo3-agentation/tree/main/Documentation | 206 | ok |
| `/14/ai-assistant-a-backend-chat-that-asks-first` | https://github.com/dirnbauer/typo3-ai-assistant | 206 | ok |
| `/14/ai-assistant-a-backend-chat-that-asks-first` | https://github.com/dirnbauer/typo3-ai-assistant.git | 206 | ok (clone URL) |
| `/14/docx-editor-edit-word-files-in-the-backend (+4)` | https://github.com/dirnbauer/typo3-docx | 206 | ok |
| `/14/docx-editor-edit-word-files-in-the-backend (+4)` | https://github.com/dirnbauer/typo3-docx.git | 206 | ok (clone URL) |
| `/14/docx-editor-edit-word-files-in-the-backend (+4)` | https://github.com/dirnbauer/typo3-docx/tree/main/Documentation | 206 | ok |
| `/14/image-workbench-edit-images-in-the-file-list (+4)` | https://github.com/dirnbauer/typo3-image-workbench | 206 | ok |
| `/14/image-workbench-edit-images-in-the-file-list (+4)` | https://github.com/dirnbauer/typo3-image-workbench.git | 206 | ok (clone URL) |
| `/14/image-workbench-edit-images-in-the-file-list (+4)` | https://github.com/dirnbauer/typo3-image-workbench/tree/main/Documentation | 206 | ok |
| `/14/llms-txt-a-site-guide-for-ai-agents (+4)` | https://github.com/dirnbauer/typo3-llms-txt | 206 | ok |
| `/14/llms-txt-a-site-guide-for-ai-agents (+4)` | https://github.com/dirnbauer/typo3-llms-txt.git | 206 | ok (clone URL) |
| `/14/llms-txt-a-site-guide-for-ai-agents` | https://github.com/dirnbauer/typo3-llms-txt/tree/main/Documentation | 206 | ok |
| `/ai/mcp-server/ (+3)` | https://github.com/dirnbauer/typo3-mcp-server | 206 | ok |
| `/14/ai-assistant-a-backend-chat-that-asks-first (+4)` | https://github.com/dirnbauer/typo3-mcp-server.git | 206 | ok (clone URL) |
| `/14/records-list-types-the-right-view-per-table (+4)` | https://github.com/dirnbauer/typo3-records-list-examples | 206 | ok |
| `/14/records-list-types-the-right-view-per-table (+4)` | https://github.com/dirnbauer/typo3-records-list-examples.git | 206 | ok (clone URL) |
| `/14/records-list-types-the-right-view-per-table (+4)` | https://github.com/dirnbauer/typo3-records-list-types | 206 | ok |
| `/14/records-list-types-the-right-view-per-table (+4)` | https://github.com/dirnbauer/typo3-records-list-types.git | 206 | ok (clone URL) |
| `/ai/agentic-skills/ (+51)` | https://github.com/dirnbauer/typo3-skills | 206 | ok |
| `/ai/agentic-skills/ (+8)` | https://github.com/dirnbauer/typo3-skills.git | 206 | ok (clone URL) |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/enterprise-readiness/SKILL.md | 206 | ok |
| `/ai/agentic-skills/accessibility/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-a11y/SKILL.md | 206 | ok |
| `/ai/agentic-skills/accessibility/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-accessibility/SKILL.md | 206 | ok |
| `/ai/agentic-skills/security-operations/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-backend-rights/SKILL.md | 206 | ok |
| `/ai/agentic-skills/code-migration/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-batch/SKILL.md | 206 | ok |
| `/ai/agentic-skills/editor-experience/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-ckeditor5/SKILL.md | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-conformance/SKILL.md | 206 | ok |
| `/ai/agentic-skills/content-modelling/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-content-blocks/SKILL.md | 206 | ok |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-core-contributions/SKILL.md | 206 | ok |
| `/ai/agentic-skills/content-modelling/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-datahandler/SKILL.md | 206 | ok |
| `/ai/agentic-skills/v14-development/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-ddev/SKILL.md | 206 | ok |
| `/ai/agentic-skills/design-system/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-design-system-page/SKILL.md | 206 | ok |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-docs/SKILL.md | 206 | ok |
| `/ai/agentic-skills/code-migration/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-extension-upgrade/SKILL.md | 206 | ok |
| `/ai/agentic-skills/code-migration/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-fractor/SKILL.md | 206 | ok |
| `/ai/agentic-skills/design-system/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-icon14/SKILL.md | 206 | ok |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-initial-release/SKILL.md | 206 | ok |
| `/ai/agentic-skills/content-modelling/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-news-tags/SKILL.md | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-playwright/SKILL.md | 206 | ok |
| `/ai/agentic-skills/upgrade-planning/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-project-upgrade/SKILL.md | 206 | ok |
| `/ai/agentic-skills/editor-experience/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-records-list-types/SKILL.md | 206 | ok |
| `/ai/agentic-skills/code-migration/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-rector/SKILL.md | 206 | ok |
| `/ai/agentic-skills/security-operations/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-scheduler-jobs/SKILL.md | 206 | ok |
| `/ai/agentic-skills/security-operations/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-security/SKILL.md | 206 | ok |
| `/ai/agentic-skills/search-seo-agents/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-seo/SKILL.md | 206 | ok |
| `/ai/agentic-skills/design-system/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-shadcn-content-elements/SKILL.md | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-simplify/SKILL.md | 206 | ok |
| `/ai/agentic-skills/security-operations/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-site-conformance/SKILL.md | 206 | ok |
| `/ai/agentic-skills/search-seo-agents/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-solr/SKILL.md | 206 | ok |
| `/ai/agentic-skills/search-seo-agents/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-structured-data/SKILL.md | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-testing/SKILL.md | 206 | ok |
| `/ai/agentic-skills/content-modelling/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-translations/SKILL.md | 206 | ok |
| `/ai/agentic-skills/v14-development/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-typoscript-ref/SKILL.md | 206 | ok |
| `/ai/agentic-skills/proven-site-upgrade/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-baseline/SKILL.md | 206 | ok |
| `/ai/agentic-skills/proven-site-upgrade/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-closure/SKILL.md | 206 | ok |
| `/ai/agentic-skills/upgrade-planning/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-effort-model/SKILL.md | 206 | ok |
| `/ai/agentic-skills/proven-site-upgrade/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-intake/SKILL.md | 206 | ok |
| `/ai/agentic-skills/upgrade-planning/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-migration/SKILL.md | 206 | ok |
| `/ai/agentic-skills/upgrade-planning/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-retrospective/SKILL.md | 206 | ok |
| `/ai/agentic-skills/proven-site-upgrade/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-upgrade-run/SKILL.md | 206 | ok |
| `/ai/agentic-skills/v14-development/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-v14-reference/SKILL.md | 206 | ok |
| `/ai/agentic-skills/editor-experience/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-visual-editor/SKILL.md | 206 | ok |
| `/ai/agentic-skills/design-system/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-vite/SKILL.md | 206 | ok |
| `/ai/agentic-skills/accessibility/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-wcag22-aa-agentic/SKILL.md | 206 | ok |
| `/ai/agentic-skills/v14-development/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-webcomponents/SKILL.md | 206 | ok |
| `/ai/agentic-skills/search-seo-agents/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-webmcp/SKILL.md | 206 | ok |
| `/ai/agentic-skills/editor-experience/ (+3)` | https://github.com/dirnbauer/typo3-skills/blob/main/skills/typo3-workspaces/SKILL.md | 206 | ok |
| `/ai/agentic-skills/ (+51)` | https://github.com/dirnbauer/typo3-skills/issues | 206 | ok |
| `/14/skillspector-security-checks-for-agent-skills (+4)` | https://github.com/dirnbauer/typo3-skillspector | 206 | ok |
| `/14/skillspector-security-checks-for-agent-skills (+4)` | https://github.com/dirnbauer/typo3-skillspector.git | 206 | ok (clone URL) |
| `/14/skillspector-security-checks-for-agent-skills (+4)` | https://github.com/dirnbauer/typo3-skillspector/tree/main/Documentation | 206 | ok |
| `/14/visual-editor-enhancements-more-editing-in-place (+4)` | https://github.com/dirnbauer/typo3-visual-editor-enhancements | 206 | ok |
| `/14/astryx-for-typo3-metas-design-system-no-react (+41)` | https://github.com/dirnbauer/typo3-visual-editor-enhancements.git | 206 | ok (clone URL) |
| `/14/visual-editor-enhancements-more-editing-in-place (+4)` | https://github.com/dirnbauer/typo3-visual-editor-enhancements/tree/main/Documentation | 206 | ok |
| `/14/easy-workspace-publish-a-page-in-one-click (+4)` | https://github.com/dirnbauer/typo3-webcon-easy-workspace | 206 | ok |
| `/14/easy-workspace-publish-a-page-in-one-click (+4)` | https://github.com/dirnbauer/typo3-webcon-easy-workspace.git | 206 | ok (clone URL) |
| `/14/easy-workspace-publish-a-page-in-one-click (+4)` | https://github.com/dirnbauer/typo3-webcon-easy-workspace/tree/main/Documentation | 206 | ok |
| `/14/jev-forms-that-read-before-they-route (+4)` | https://github.com/dirnbauer/typo3-webcon-jev | 206 | ok |
| `/14/jev-forms-that-read-before-they-route (+4)` | https://github.com/dirnbauer/typo3-webcon-jev.git | 206 | ok (clone URL) |
| `/14/x402-paywall-sell-pages-to-people-and-agents (+4)` | https://github.com/dirnbauer/typo3-x402-paywall | 206 | ok |
| `/14/x402-paywall-sell-pages-to-people-and-agents (+4)` | https://github.com/dirnbauer/typo3-x402-paywall.git | 206 | ok (clone URL) |
| `/14/x402-paywall-sell-pages-to-people-and-agents` | https://github.com/dirnbauer/typo3-x402-paywall/tree/main/Documentation | 206 | ok |
| `/de/features/powermail/ (+3)` | https://github.com/dirnbauer/webconsulting-typo3-lab/tree/main/patches | 206 | ok |
| `/14/workos-auth-single-sign-on-for-site-and-backend (+4)` | https://github.com/dirnbauer/workos | 206 | ok |
| `/14/workos-auth-single-sign-on-for-site-and-backend (+4)` | https://github.com/dirnbauer/workos.git | 206 | ok (clone URL) |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://github.com/drowzeys/keys-1M-CTX-Inkling-Small-NVFP4-Dspark-NVFP4-KV-Cache-SGlang-SM121-optimized-on-Two-DGX-Sparks | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://github.com/ephraimduncan/blocks/blob/4cdae3646030c51679ddc243ec5d070c4a41eed3/LICENSE.md | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/formgong/fernlow-template | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/formgong/fernlow-template/blob/ffd4f9fa5129134e98fa5dad6042fd8555f616a0/LICENSE | 206 | ok |
| `/templates/fernlow/` | https://github.com/formgong/fernlow-template/blob/v1.0.0/LICENSE | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/formgong/ocra-template | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/formgong/ocra-template/blob/be13b0d90d4690a56e8c81e2bc166e11a4f7f0db/LICENSE | 206 | ok |
| `/templates/ocra/` | https://github.com/formgong/ocra-template/blob/v1.0.0/LICENSE | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/formgong/odera-template | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/formgong/odera-template/blob/4c14c0d995250348f0c07b6b7e73e676dc2e529c/LICENSE | 206 | ok |
| `/templates/odera/` | https://github.com/formgong/odera-template/blob/v1.1.0/LICENSE | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/formgong/quell-template | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/formgong/quell-template/blob/2395865aead15bd9daa5eeaa944e974afa5dc95d/LICENSE | 206 | ok |
| `/templates/quell/` | https://github.com/formgong/quell-template/blob/v1.0.0/LICENSE | 206 | ok |
| `/de/developer-tools/ (+7)` | https://github.com/gaumondp/t3-idea | 206 | ok |
| `/de/developer-tools/openidea-t3-idea/ (+3)` | https://github.com/gaumondp/t3-idea/blob/main/plugin/plugin.toml | 206 | ok |
| `/de/features/context-edit-records/ (+3)` | https://github.com/georgringer/context_edit_records | 206 | ok |
| `/de/features/news/ (+7)` | https://github.com/georgringer/news | 206 | ok |
| `/de/developer-tools/local-models/ (+7)` | https://github.com/ggml-org/llama.cpp | 206 | ok |
| `/de/developer-tools/local-models/ (+7)` | https://github.com/ggml-org/llama.cpp/blob/master/docs/install.md | 206 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://github.com/ggml-org/llama.cpp/blob/v1.1.1/tools/server/README.md | 206 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://github.com/ggml-org/llama.cpp/pull/25731 | 206 | ok |
| `/de/developer-tools/local-models/ (+3)` | https://github.com/ggml-org/llama.cpp/pull/33626 | 206 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://github.com/ggml-org/llama.cpp/releases/tag/v1.1.1 | 206 | ok |
| `/ai/mcp-server/ (+7)` | https://github.com/hauptsacheNet/typo3-mcp-server | 206 | ok |
| `/de/features/powermail/ (+3)` | https://github.com/in2code-de/powermail | 206 | ok |
| `/agent-nexus/poppy/pi-durable` | https://github.com/irvinebroque/poppy-demo | 206 | ok |
| `/de/developer-tools/ (+7)` | https://github.com/l0ng-ai/openidea | 206 | ok |
| `/de/developer-tools/openidea-t3-idea/ (+3)` | https://github.com/l0ng-ai/openidea-plugins | 206 | ok |
| `/de/developer-tools/openidea-t3-idea/ (+3)` | https://github.com/l0ng-ai/openidea/releases | 206 | ok |
| `/ai/agentic-skills/ (+7)` | https://github.com/lufox-digital | 206 | ok |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/lufox-digital/enterprise-readiness-skill | 206 | ok |
| `/ai/netresearch-talk/` | https://github.com/lufox-digital/modularer-ki-stack-page | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/lufox-digital/modularer-ki-stack-page/blob/main/talks/vorlage/QUELLEN.md | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/lufox-digital/nr-landingpage | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/lufox-digital/t3x-cowriter | 206 | ok |
| `/ai/agent-nexus/ (+35)` | https://github.com/lufox-digital/t3x-nr-llm | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/lufox-digital/t3x-nr-llm/tree/5b6fca6de8d9593638486c0baca9424934bdc231 | 206 | ok |
| `/ai/netresearch-talk/` | https://github.com/lufox-digital/t3x-nr-llm/tree/main/Documentation/Adr | 206 | ok |
| `/14/ai-assistant-a-backend-chat-that-asks-first (+8)` | https://github.com/lufox-digital/t3x-nr-mcp-agent | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/lufox-digital/t3x-nr-repurpose | 206 | ok |
| `/ai/jev/ (+7)` | https://github.com/lufox-digital/t3x-nr-vault | 206 | ok |
| `/ai/agentic-skills/accessibility/ (+3)` | https://github.com/lufox-digital/typo3-a11y-skill | 206 | ok |
| `/ai/agentic-skills/editor-experience/ (+3)` | https://github.com/lufox-digital/typo3-ckeditor5-skill | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/lufox-digital/typo3-conformance-skill | 206 | ok |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/lufox-digital/typo3-core-contributions-skill | 206 | ok |
| `/ai/agentic-skills/v14-development/ (+3)` | https://github.com/lufox-digital/typo3-ddev-skill | 206 | ok |
| `/ai/agentic-skills/release-open-source/ (+3)` | https://github.com/lufox-digital/typo3-docs-skill | 206 | ok |
| `/ai/agentic-skills/code-migration/ (+3)` | https://github.com/lufox-digital/typo3-extension-upgrade-skill | 206 | ok |
| `/ai/agentic-skills/upgrade-planning/ (+3)` | https://github.com/lufox-digital/typo3-project-upgrade-skill | 206 | ok |
| `/ai/agentic-skills/security-operations/ (+3)` | https://github.com/lufox-digital/typo3-site-conformance-skill | 206 | ok |
| `/ai/agentic-skills/testing-quality/ (+3)` | https://github.com/lufox-digital/typo3-testing-skill | 206 | ok |
| `/ai/agentic-skills/v14-development/ (+3)` | https://github.com/lufox-digital/typo3-typoscript-ref-skill | 206 | ok |
| `/ai/agentic-skills/upgrade-planning/ (+3)` | https://github.com/lufox-digital/typo3-upgrade-effort-model-skill | 206 | ok |
| `/ai/agentic-skills/design-system/ (+3)` | https://github.com/lufox-digital/typo3-vite-skill | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://github.com/magicuidesign/magicui/blob/bca54ab2730216c91e3a732f2af08e49c7ddebd4/LICENSE.md | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://github.com/marekskopal/typo3-mcp-server | 206 | ok |
| `/astryx-typo3/ (+63)` | https://github.com/meta/astryx | 206 | ok |
| `/de/developer-tools/local-models/ (+3)` | https://github.com/ml-explore/mlx/releases | 206 | ok |
| `/de/ai/netresearch-talk/ (+2)` | https://github.com/netresearch/modularer-ki-stack-page | 206 | **corrected** in de/zh/hu (C2) |
| `/de/developer-tools/ (+7)` | https://github.com/netresearch/t3x-nr-llm | 206 | **corrected** → lufox-digital (C1) |
| `/de/ai/netresearch-talk/ (+2)` | https://github.com/netresearch/t3x-nr-llm/tree/main/Documentation/Adr | 206 | stale de/zh/hu text, **corrected** (C2) |
| `/de/technical-features/ (+3)` | https://github.com/nhovratov | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://github.com/nhovratov/content-blocks-mtug | 206 | ok |
| `/de/developer-tools/local-models/ (+3)` | https://github.com/ollama/ollama/releases | 206 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://github.com/ollama/ollama/releases/tag/v0.40.21 | 206 | ok |
| `/de/templates/ (+28)` | https://github.com/ondelva/astro-theme-halftone | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/ondelva/astro-theme-halftone/blob/d389a3d049b1754c42b0ba103bc644a8b3b4683a/LICENSE | 206 | ok |
| `/templates/halftone/` | https://github.com/ondelva/astro-theme-halftone/blob/v1.1.2/LICENSE | 206 | ok |
| `/de/developer-tools/ (+7)` | https://github.com/pingdotgg/t3code | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://github.com/pingdotgg/t3code/blob/main/docs/user/install.md | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://github.com/pingdotgg/t3code/blob/main/docs/user/permission-modes.md | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://github.com/pingdotgg/t3code/blob/main/docs/user/remote-access.md | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://github.com/pingdotgg/t3code/blob/main/docs/user/source-control.md | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://github.com/pingdotgg/t3code/releases | 206 | ok |
| `/de/technical-features/ (+3)` | https://github.com/s2b | 206 | ok |
| `/de/developer-tools/local-models/ (+3)` | https://github.com/sgl-project/sglang/releases | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/xocothemes/atelier-ko | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/xocothemes/atelier-ko/blob/787c4aea68d3e28d117abfa8dfd3c174e903197d/LICENSE | 206 | ok |
| `/templates/atelier-ko/` | https://github.com/xocothemes/atelier-ko/blob/v2.0.0/LICENSE | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/xocothemes/ombra | 206 | ok |
| `/de/templates/ (+4)` | https://github.com/xocothemes/ombra/blob/3d005a7eef5b9fd624e6af2861e1a32fb8997599/LICENSE | 206 | ok |
| `/de/templates/ (+26)` | https://github.com/xocothemes/quietpages | 206 | ok |
| `/de/templates/ (+3)` | https://github.com/xocothemes/quietpages/blob/dfaf8e31cd1755fcb9b54fab6f96173d92c710c1/LICENSE | 206 | ok |
| `/templates/quiet-pages/ (+22)` | https://github.com/xocothemes/quietpages/blob/v3.0.1/LICENSE | 206 | ok |
| `/de/features/sg-apicore/ (+3)` | https://gitlab.sgalinski.de/typo3/sg_apicore | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/agent-nexus/poppy (+1)` | https://gitlab.webconsulting.at/extensions/typo3-poppy | — | not requested: placeholder/private/production |
| `/agent-nexus/poppy/pi-durable` | https://gitlab.webconsulting.at/extensions/typo3-poppy/-/tree/main/Examples/pi-durable | — | not requested: placeholder/private/production |
| `/astryx-typo3/components/content/ (+1)` | https://html.spec.whatwg.org/multipage/dom.html | 200 | ok |
| `/astryx-typo3/components/content/ (+1)` | https://html.spec.whatwg.org/multipage/grouping-content.html | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://huggingface.co/Qwen/Qwen4-35B-A3B | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://huggingface.co/Qwen/Qwen4-35B-A3B-FP8 | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://huggingface.co/RadixArk/Inkling-Small-DSpark-Preview | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://huggingface.co/docs/huggingface_hub/guides/cli | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://huggingface.co/mlx-community/Inkling-Small-mxfp4 | 200 | ok |
| `/de/developer-tools/local-models/ (+11)` | https://huggingface.co/thinkingmachines/Inkling-2-Mini | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://huggingface.co/thinkingmachines/Inkling-Small | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://huggingface.co/thinkingmachines/Inkling-Small-NVFP4 | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://huggingface.co/unsloth/Inkling-Small-GGUF | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://huggingface.co/unsloth/Qwen4-35B-A3B-GGUF | 200 | ok |
| `/de/features/powermail/ (+3)` | https://in2code.repo.packagist.com/ | — | not requested: placeholder/private/production |
| `/astryx-typo3/components/features/ (+51)` | https://inclusive-components.design/cards/ | 200 | ok |
| `/de/innesto-demo/ (+3)` | https://ingest.eu.signalbureau.io/v1/events | 0 | example address in a command / fictional demo |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://karpathy.ai/usaciv/ | 206 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://karpathy.ai/usaciv/usaciv-source.zip | 206 | ok |
| `/astryx-typo3/components/features/ (+51)` | https://lucide.dev/icons/ | 206 | ok |
| `/ai/netresearch-talk/` | https://lufox-digital.github.io/ | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://lufox-digital.github.io/modularer-ki-stack-page/ | 206 | ok |
| `/ai/netresearch-talk/` | https://lufox-digital.github.io/modularer-ki-stack-page/en/ | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://lufox-digital.github.io/modularer-ki-stack-page/vortraege/mtug-2026-11-09/ | 206 | ok |
| `/ai/netresearch-talk/` | https://lufox-digital.github.io/modularer-ki-stack-page/vortraege/mtug-2026-11-09/MTUG-KI-in-TYPO3.pdf | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://lufox-digital.github.io/modularer-ki-stack-page/vortraege/vorlage/ | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://lukasfritze.dev/assets/barrierefreiheit-testen.pdf | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://magicui.design | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://magicui.design/docs/components/marquee | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://magicui.design/docs/components/terminal | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://magicui.design/r/marquee.json | 206 | ok |
| `/de/innesto-demo/ (+3)` | https://magicui.design/r/terminal.json | 206 | ok |
| `/astryx-typo3/components/conversion/ (+53)` | https://maps.google.com/?q=Johann+Nepomuk+Berger-Stra%C3%9Fe+7,+7210+Mattersburg | 200 | ok, redirects to www.google.com |
| `/astryx-typo3/components/footer/ (+1)` | https://maps.google.com/?q=Ungargasse+64-66,+1030+Wien | 200 | ok, redirects to www.google.com |
| `/content-types/people-team/ (+3)` | https://mastodon.social/@example | 410 | placeholder profile of a demo element |
| `/de/developer-tools/local-models/ (+3)` | https://mia-ai.net/ | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://ml-explore.github.io/mlx/build/html/install.html | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://modelcontextprotocol.io/docs/2026-07-28/learn/architecture | 200 | ok |
| `/de/ai/netresearch-talk/ (+2)` | https://netresearch.github.io/ | 206 | stale de/zh/hu records, **corrected** (C2) |
| `/de/ai/netresearch-talk/ (+2)` | https://netresearch.github.io/modularer-ki-stack-page/ | 404 | stale de/zh/hu records, **corrected** (C2) |
| `/de/ai/netresearch-talk/ (+2)` | https://netresearch.github.io/modularer-ki-stack-page/en/ | 404 | stale de/zh/hu records, **corrected** (C2) |
| `/de/ai/netresearch-talk/ (+2)` | https://netresearch.github.io/modularer-ki-stack-page/vortraege/mtug-2026-11-09/ | 404 | stale de/zh/hu records, **corrected** (C2) |
| `/de/ai/netresearch-talk/ (+2)` | https://netresearch.github.io/modularer-ki-stack-page/vortraege/mtug-2026-11-09/MTUG-KI-in-TYPO3.pdf | 404 | stale de/zh/hu records, **corrected** (C2) |
| `/astryx-typo3/components/conversion/ (+1)` | https://news.typo3.com/ | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://news.typo3.com/article/meet-the-typo3-dev-companion-typo3-knowledge-for-your-coding-agent | 206 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://ollama.com/download | 200 | ok |
| `/de/developer-tools/local-models/ (+7)` | https://ollama.com/install.ps1 | 206 | ok, redirects to release-assets.githubusercontent.com |
| `/de/developer-tools/local-models/ (+7)` | https://ollama.com/install.sh | 206 | ok, redirects to release-assets.githubusercontent.com |
| `/de/developer-tools/local-models/ (+3)` | https://ollama.com/library/qwen4 | 200 | ok |
| `/de/developer-tools/local-models/qwen-4-35b/ (+3)` | https://ollama.com/library/qwen4/tags | 200 | ok |
| `/templates/ombra/ (+17)` | https://open.spotify.com/ | 200 | ok |
| `/de/developer-tools/openidea-t3-idea/ (+3)` | https://openidea.sh/en/guide/install | 200 | ok |
| `/de/developer-tools/openidea-t3-idea/ (+3)` | https://openidea.sh/en/guide/mcp | 200 | ok |
| `/content-types/content-editorial/ (+11)` | https://packagist.org | 200 | ok |
| `/agent-nexus/poppy` | https://personalagentprotocol.org/ | 206 | ok |
| `/agent-nexus/ (+2)` | https://personalagentprotocol.org/docs/spec | 206 | ok |
| `/astryx-typo3/components/conversion/ (+5)` | https://play.google.com/store/apps | 200 | ok |
| `/de/technical-features/ (+3)` | https://prismjs.com | 206 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://pypi.org/project/mlx-lm/ | 206 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+3)` | https://pypi.org/project/mlx-vlm/ | 206 | ok |
| `/agent-nexus/poppy` | https://sierra.ai/blog/introducing-personal-agent-protocol | 200 | ok |
| `/agent-nexus/poppy` | https://sierra.ai/blog/poppy | 200 | ok |
| `/agent-nexus/poppy` | https://sierra.ai/blog/summit-recap-2026 | 200 | ok |
| `/templates/ombra/ (+17)` | https://substack.com/ | 200 | ok |
| `/de/target-groups/ (+7)` | https://suite.typo3.com/de | 206 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://support.apple.com/en-us/102887 | 206 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://support.apple.com/en-us/112578 | 206 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://support.apple.com/kb/SP652 | 206 | ok |
| `/ai/netresearch-talk/ (+3)` | https://symfony.com/doc/current/ai/components/platform.html | 200 | ok |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fa-conversation-with-a-bookbinder&text=A%20conversation%20with%20a%20bookbinder | 200 | ok |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fbuilding-tools-that-disappear&text=Building%20tools%20that%20disappear | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Ffield-notes-from-a-small-harbour&text=Field%20notes%20from%20a%20small%20harbour | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fin-praise-of-the-narrow-column&text=In%20praise%20of%20the%20narrow%20column | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-grammar-of-good-buttons&text=The%20grammar%20of%20good%20buttons | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-quiet-craft-of-writing-on-the-web&text=The%20quiet%20craft%20of%20writing%20on%20the%20web | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwhat-i-learned-from-a-year-of-walking&text=What%20I%20learned%20from%20a%20year%20of%20walking | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://t.me/share/url?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwriting-against-the-algorithm&text=Writing%20against%20the%20algorithm | — | not requested: share intent (one per host checked) |
| `/de/developer-tools/t3-code/ (+3)` | https://t3.codes | 200 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://t3.codes/install.ps1 | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://t3.codes/install.sh | 206 | ok |
| `/de/developer-tools/t3-code/ (+3)` | https://t3.gg | 206 | ok |
| `/content-types/data-dashboards/ (+15)` | https://tailwindcss.com | 206 | ok |
| `/astryx-typo3/components/conversion/ (+1)` | https://talk.typo3.org/ | 206 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://thenewstack.io/karpathy-claude-code-map/ | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/ | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/extensions | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/typo3/main | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/typo3/module/nr/mcp/agent/chat/conversation | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/typo3/module/nrllm/analytics | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/typo3/module/nrllm/tools | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://typo3-demo.netresearch.de/typo3/record/edit?edit%5Btt_content%5D%5B30%5D=edit | 200 | ok |
| `/astryx-typo3/components/conversion/ (+1)` | https://typo3.com/partners | 206 | ok |
| `/content-types/content-editorial/ (+43)` | https://typo3.org | 206 | ok |
| `/astryx-typo3/components/footer/ (+3)` | https://typo3.org/ | 206 | ok |
| `/astryx-typo3/components/conversion/ (+1)` | https://typo3.org/community/meet/chat-slack | 200 | ok, redirects to docs.typo3.org |
| `/astryx-typo3/components/footer/ (+1)` | https://typo3.social/ | 200 | ok |
| `/agent-nexus/ (+2)` | https://ucp.dev/2026-08-25/specification/overview/ | 206 | ok |
| `/content-types/content-editorial/ (+35)` | https://ui.shadcn.com | 206 | ok |
| `/ (+27)` | https://ui.shadcn.com/create | 206 | ok |
| `/content-types/navigation-wayfinding/ (+3)` | https://ui.shadcn.com/docs | 206 | ok |
| `/content-types/navigation-wayfinding/ (+3)` | https://ui.shadcn.com/docs/components | 206 | ok |
| `/de/developer-tools/local-models/ (+7)` | https://unsloth.ai/docs/models/inkling | 206 | ok |
| `/de/developer-tools/local-models/ (+11)` | https://unsloth.ai/docs/models/qwen4 | 206 | ok |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder (+1)` | https://unsplash.com/photos/JNpmCYZID68 | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column (+1)` | https://unsplash.com/photos/LtDiekEGH0Y | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://unsplash.com/photos/Q7gIMX0Uf3Y | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://unsplash.com/photos/_r19nfvS3wY | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/en/easter-nests-baskets-and-eggs-outdoors (+1)` | https://unsplash.com/photos/a-blue-basket-filled-with-colorful-easter-eggs-m__Inszmols | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/zh/easter-nests-baskets-and-eggs-outdoors` | https://unsplash.com/photos/a-blue-basket-filled-with-colorful-easter-eggs-m__Inszmols），Unsplash | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/en/easter-nests-baskets-and-eggs-outdoors (+1)` | https://unsplash.com/photos/a-bunch-of-eggs-that-are-in-the-grass-YpepqwvnEZY | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/zh/easter-nests-baskets-and-eggs-outdoors` | https://unsplash.com/photos/a-bunch-of-eggs-that-are-in-the-grass-YpepqwvnEZY），Unsplash | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/camino/packing-list` | https://unsplash.com/photos/a-couple-of-people-walking-on-a-sidewalk-with-crutches-g2f1raDTczU | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/en/welcome-to-blog-classico (+1)` | https://unsplash.com/photos/easter-egg-on-rack-zHe9LUVH1aY | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/zh/welcome-to-blog-classico` | https://unsplash.com/photos/easter-egg-on-rack-zHe9LUVH1aY），Unsplash | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/eier-im-gras-klassische-osterdetails (+1)` | https://unsplash.com/photos/easter-eggs-nestled-in-grass-with-purple-flowers-WdkW5UKuQ1Y | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/zh/eggs-in-the-grass-classic-easter-details` | https://unsplash.com/photos/easter-eggs-nestled-in-grass-with-purple-flowers-WdkW5UKuQ1Y），Unsplash | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://unsplash.com/photos/j9sWBE4jeWQ | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://unsplash.com/photos/kGckUUhBJC8 | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/camino/packing-list` | https://unsplash.com/photos/people-walking-near-brown-concrete-building-during-daytime-o7G89a9GFdA | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/en/tuga-102-v14-release-party (+2)` | https://unsplash.com/photos/photography-of-person-holding-glass-bottles-during-sunset-UErWoQEoMrc | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://unsplash.com/photos/sd8uJsf4XM4 | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/en/soft-spring-moments-with-white-rabbits (+1)` | https://unsplash.com/photos/white-rabbit-on-green-grass-during-daytime-wpudNq2i5ts | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/blog/zh/soft-spring-moments-with-white-rabbits` | https://unsplash.com/photos/white-rabbit-on-green-grass-during-daytime-wpudNq2i5ts），Unsplash | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://unsplash.com/photos/y02jEX_B0O0 | 401 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/de/imprint/ (+2)` | https://webconsulting.at | 200 | ok |
| `/14/19-typo3-v14-extensions-from-our-lab (+97)` | https://webconsulting.at/ | 200 | ok |
| `/de/software/typewright/ (+3)` | https://webconsulting.at/kontakt/ | 200 | ok |
| `/de/developer-tools/local-models/inkling-small/ (+7)` | https://www.apache.org/licenses/LICENSE-2.0 | 206 | ok |
| `/astryx-typo3/components/footer/ (+3)` | https://www.apple.com/app-store/ | 200 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://www.apple.com/mac-studio/specs/ | 200 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://www.apple.com/macbook-pro/specs/ | 206 | ok |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://www.data.gv.at/katalog/dataset/c2287ccb-f44c-48cd-bf7c-ac107b771246 | 200 | ok |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fa-conversation-with-a-bookbinder | 400 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fbuilding-tools-that-disappear | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Ffield-notes-from-a-small-harbour | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fin-praise-of-the-narrow-column | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-grammar-of-good-buttons | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-quiet-craft-of-writing-on-the-web | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwhat-i-learned-from-a-year-of-walking | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwriting-against-the-algorithm | — | not requested: share intent (one per host checked) |
| `/camino/ (+5)` | https://www.facebook.com/typo3 | 400 | bot wall / blocks scripted clients (exists in a browser) |
| `/content-types/data-dashboards/ (+27)` | https://www.gnu.org/licenses/old-licenses/gpl-2.0.html | 206 | ok |
| `/templates/atelier-ko/ (+68)` | https://www.instagram.com/ | 200 | ok |
| `/content-types/leads-conversion/ (+3)` | https://www.instagram.com/example | 200 | ok |
| `/camino/ (+5)` | https://www.instagram.com/typo3_official/ | 200 | ok |
| `/astryx-typo3/components/footer/ (+1)` | https://www.iso.org/iso-14001-environmental-management.html | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/footer/ (+1)` | https://www.iso.org/iso-9001-quality-management.html | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/templates/parley/ (+23)` | https://www.linkedin.com | 200 | ok |
| `/content-types/leads-conversion/ (+3)` | https://www.linkedin.com/company/example | 200 | ok |
| `/content-types/people-team/ (+3)` | https://www.linkedin.com/in/example | 999 | placeholder profile of a demo element |
| `/14/19-typo3-v14-extensions-from-our-lab` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2F19-typo3-v14-extensions-from-our-lab | 200 | ok |
| `/14/a-calm-layout-for-long-posts` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fa-calm-layout-for-long-posts | — | not requested: share intent (one per host checked) |
| `/14/abilities-registry-one-rulebook-for-ai-agents` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fabilities-registry-one-rulebook-for-ai-agents | — | not requested: share intent (one per host checked) |
| `/14/agent-nexus-try-five-agent-protocols-on-typo3` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fagent-nexus-try-five-agent-protocols-on-typo3 | — | not requested: share intent (one per host checked) |
| `/14/agentation-page-feedback-for-coding-agents` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fagentation-page-feedback-for-coding-agents | — | not requested: share intent (one per host checked) |
| `/14/ai-assistant-a-backend-chat-that-asks-first` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fai-assistant-a-backend-chat-that-asks-first | — | not requested: share intent (one per host checked) |
| `/14/astryx-for-typo3-metas-design-system-no-react` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fastryx-for-typo3-metas-design-system-no-react | — | not requested: share intent (one per host checked) |
| `/14/desiderio-finished-typo3-pages-from-244-elements` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fdesiderio-finished-typo3-pages-from-244-elements | — | not requested: share intent (one per host checked) |
| `/14/docx-editor-edit-word-files-in-the-backend` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fdocx-editor-edit-word-files-in-the-backend | — | not requested: share intent (one per host checked) |
| `/14/easy-workspace-publish-a-page-in-one-click` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Feasy-workspace-publish-a-page-in-one-click | — | not requested: share intent (one per host checked) |
| `/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Feuropean-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv | — | not requested: share intent (one per host checked) |
| `/14/first-blog-post` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Ffirst-blog-post | — | not requested: share intent (one per host checked) |
| `/14/image-workbench-edit-images-in-the-file-list` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fimage-workbench-edit-images-in-the-file-list | — | not requested: share intent (one per host checked) |
| `/14/innesto-new-content-elements-in-one-command` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Finnesto-new-content-elements-in-one-command | — | not requested: share intent (one per host checked) |
| `/14/jev-forms-that-read-before-they-route` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fjev-forms-that-read-before-they-route | — | not requested: share intent (one per host checked) |
| `/14/llms-txt-a-site-guide-for-ai-agents` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fllms-txt-a-site-guide-for-ai-agents | — | not requested: share intent (one per host checked) |
| `/14/records-list-types-the-right-view-per-table` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Frecords-list-types-the-right-view-per-table | — | not requested: share intent (one per host checked) |
| `/14/skillflow-the-same-ai-review-for-every-draft` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fskillflow-the-same-ai-review-for-every-draft | — | not requested: share intent (one per host checked) |
| `/14/skillspector-security-checks-for-agent-skills` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fskillspector-security-checks-for-agent-skills | — | not requested: share intent (one per host checked) |
| `/14/two-blog-templates-classic-and-modern` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Ftwo-blog-templates-classic-and-modern | — | not requested: share intent (one per host checked) |
| `/14/visual-editor-enhancements-more-editing-in-place` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fvisual-editor-enhancements-more-editing-in-place | — | not requested: share intent (one per host checked) |
| `/14/workos-auth-single-sign-on-for-site-and-backend` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fworkos-auth-single-sign-on-for-site-and-backend | — | not requested: share intent (one per host checked) |
| `/14/writing-teasers-for-the-blog-list` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fwriting-teasers-for-the-blog-list | — | not requested: share intent (one per host checked) |
| `/14/x402-paywall-sell-pages-to-people-and-agents` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2F14%2Fx402-paywall-sell-pages-to-people-and-agents | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fa-conversation-with-a-bookbinder | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fbuilding-tools-that-disappear | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Ffield-notes-from-a-small-harbour | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fin-praise-of-the-narrow-column | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-grammar-of-good-buttons | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-quiet-craft-of-writing-on-the-web | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwhat-i-learned-from-a-year-of-walking | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://www.linkedin.com/sharing/share-offsite/?url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwriting-against-the-algorithm | — | not requested: share intent (one per host checked) |
| `/ai/netresearch-talk/ (+3)` | https://www.louis.info/leistungen/technologien/typo3-extensions/ | 200 | ok |
| `/ai/netresearch-talk/ (+3)` | https://www.lufox.de/news/ki-kennzeichnung-auf-websites-was-jetzt-wirklich-gekennzeichnet-werden-muss/ | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.meetup.com/munich-typo3-user-group | 206 | ok |
| `/blog/en/tuga-102-v14-release-party (+2)` | https://www.meetup.com/tuga-typo3-user-group-austria/events/314039682/ | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.mtug.de/ | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.mtug.de/fileadmin/files/2025/MTUG_2025_10_TYPO3_Upgrades_Marcus_Schwemer.pdf | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.mtug.de/treffen/veranstaltungen-2023/oktober.html | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.mtug.de/treffen/veranstaltungen-2025/oktober.html | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.mtug.de/treffen/veranstaltungen-2026/april.html | 200 | ok |
| `/de/usability-slogans/ (+3)` | https://www.nngroup.com/books/usability-engineering/ | 200 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://www.nvidia.com/en-us/geforce/graphics-cards/30-series/rtx-3090-3090ti/ | 206 | ok |
| `/de/developer-tools/local-models/hardware/ (+3)` | https://www.nvidia.com/en-us/products/workstations/dgx-spark/ | 206 | ok |
| `/content-types/navigation-wayfinding/ (+3)` | https://www.openstreetmap.org/?mlat=52.53000&mlon=13.39000 | 200 | ok |
| `/content-types/navigation-wayfinding/ (+3)` | https://www.openstreetmap.org/export/embed.html?bbox=13.3750%2C52.5225%2C13.4050%2C52.5375&layer=mapnik&marker=52.53000%2C13.39000 | 206 | ok |
| `/templates/yoga-fitness/contact` | https://www.openstreetmap.org/search?query=123%20Maplewood%20Lane%2C%20Suite%204B%2C%20Springfield%2C%20IL%2062704%2C%20USA | 200 | ok |
| `/content-types/leads-conversion/ (+7)` | https://www.openstreetmap.org/search?query=Berlin | 200 | ok |
| `/content-types/people-team/ (+3)` | https://www.openstreetmap.org/search?query=Hamburg | 200 | ok |
| `/content-types/people-team/ (+3)` | https://www.openstreetmap.org/search?query=M%C3%BCnchen | 200 | ok |
| `/astryx-typo3/components/features/ (+1)` | https://www.php.net/ | 200 | ok |
| `/camino/camino-route-comparison` | https://www.pilgrim.es/ | 206 | ok |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder` | https://www.threads.net/intent/post?text=A%20conversation%20with%20a%20bookbinder%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fa-conversation-with-a-bookbinder | 200 | ok, redirects to www.threads.com |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://www.threads.net/intent/post?text=Building%20tools%20that%20disappear%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fbuilding-tools-that-disappear | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://www.threads.net/intent/post?text=Field%20notes%20from%20a%20small%20harbour%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Ffield-notes-from-a-small-harbour | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column` | https://www.threads.net/intent/post?text=In%20praise%20of%20the%20narrow%20column%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fin-praise-of-the-narrow-column | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://www.threads.net/intent/post?text=The%20grammar%20of%20good%20buttons%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-grammar-of-good-buttons | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://www.threads.net/intent/post?text=The%20quiet%20craft%20of%20writing%20on%20the%20web%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-quiet-craft-of-writing-on-the-web | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://www.threads.net/intent/post?text=What%20I%20learned%20from%20a%20year%20of%20walking%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwhat-i-learned-from-a-year-of-walking | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://www.threads.net/intent/post?text=Writing%20against%20the%20algorithm%20https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwriting-against-the-algorithm | — | not requested: share intent (one per host checked) |
| `/ai/agentic-skills/ (+3)` | https://www.typo3camp-muenchen.de/ | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.typo3camp-muenchen.de/session/barrierefreiheit-testen-93 | 206 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.typo3camp-muenchen.de/session/geo-und-seo-mit-schemaorg-106 | 206 | ok |
| `/astryx-typo3/components/footer/ (+9)` | https://www.w3.org/TR/WCAG22/ | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/navigation/ (+1)` | https://www.w3.org/WAI/ARIA/apg/patterns/breadcrumb/ | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/features/ (+3)` | https://www.w3.org/WAI/ARIA/apg/patterns/carousel/ | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/features/ (+3)` | https://www.w3.org/WAI/ARIA/apg/patterns/tabs/ | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/navigation/ (+1)` | https://www.w3.org/WAI/ARIA/apg/practices/landmark-regions/ | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/features/ (+1)` | https://www.w3.org/WAI/WCAG22/Understanding/keyboard.html | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/navigation/ (+1)` | https://www.w3.org/WAI/WCAG22/Understanding/multiple-ways.html | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/components/navigation/ (+1)` | https://www.w3.org/WAI/tutorials/menus/ | 403 | bot wall / blocks scripted clients (exists in a browser) |
| `/astryx-typo3/ (+13)` | https://www.webconsulting.at/agb | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.webconsulting.at/blog/agent-skills-faq | 200 | ok |
| `/ai/agentic-skills/ (+3)` | https://www.webconsulting.at/blog/saferinternet-typo3-14-update-evolution | 200 | ok |
| `/de/usability-slogans/ (+3)` | https://www.webconsulting.at/blog/usability-slogans-nielsen | 200 | ok |
| `/astryx-typo3/ (+13)` | https://www.webconsulting.at/impressum | 200 | ok |
| `/de/pricing/order/ (+3)` | https://www.webconsulting.at/kontakt | 200 | ok |
| `/templates/yoga-fitness/ (+29)` | https://www.whatsapp.com/ | 400 | bot wall / blocks scripted clients (exists in a browser) |
| `/14/x402-paywall-sell-pages-to-people-and-agents (+4)` | https://www.x402.org | 200 | ok |
| `/templates/yoga-fitness/ (+29)` | https://www.youtube.com/ | 200 | ok |
| `/content-types/leads-conversion/ (+3)` | https://www.youtube.com/@example | 200 | ok |
| `/camino/ (+5)` | https://www.youtube.com/@typo3 | 200 | ok |
| `/templates/parley/ (+23)` | https://x.com | 200 | ok |
| `/templates/quiet-pages/ (+22)` | https://x.com/ | 200 | ok |
| `/agent-nexus/poppy` | https://x.com/SierraPlatform/status/2108245197440307584 | 200 | ok |
| `/content-types/leads-conversion/ (+3)` | https://x.com/example | 200 | ok |
| `/templates/quiet-pages/writing/a-conversation-with-a-bookbinder` | https://x.com/intent/post?text=A%20conversation%20with%20a%20bookbinder&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fa-conversation-with-a-bookbinder | 200 | ok |
| `/templates/quiet-pages/writing/building-tools-that-disappear` | https://x.com/intent/post?text=Building%20tools%20that%20disappear&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fbuilding-tools-that-disappear | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/field-notes-from-a-small-harbour` | https://x.com/intent/post?text=Field%20notes%20from%20a%20small%20harbour&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Ffield-notes-from-a-small-harbour | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/in-praise-of-the-narrow-column` | https://x.com/intent/post?text=In%20praise%20of%20the%20narrow%20column&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fin-praise-of-the-narrow-column | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-grammar-of-good-buttons` | https://x.com/intent/post?text=The%20grammar%20of%20good%20buttons&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-grammar-of-good-buttons | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/the-quiet-craft-of-writing-on-the-web` | https://x.com/intent/post?text=The%20quiet%20craft%20of%20writing%20on%20the%20web&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fthe-quiet-craft-of-writing-on-the-web | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/what-i-learned-from-a-year-of-walking` | https://x.com/intent/post?text=What%20I%20learned%20from%20a%20year%20of%20walking&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwhat-i-learned-from-a-year-of-walking | — | not requested: share intent (one per host checked) |
| `/templates/quiet-pages/writing/writing-against-the-algorithm` | https://x.com/intent/post?text=Writing%20against%20the%20algorithm&url=https%3A%2F%2Fwebconsulting-typo3-lab.ddev.site%2Ftemplates%2Fquiet-pages%2Fwriting%2Fwriting-against-the-algorithm | — | not requested: share intent (one per host checked) |
| `/agent-nexus/poppy/pi-durable` | https://x.com/irvinebroque/status/2108673648999723482 | 200 | ok |
| `/de/software/capex-one/ (+3)` | https://x.com/rauchg/status/2022050269262151783 | 200 | ok |
| `/mtug-camp-munich-2026/datenschutz` | https://“ | 0 | text artefact ("https://" quoted in a privacy text), not a link |
| `/mtug-camp-munich-2026/en/privacy (+1)` | https://” | 0 | text artefact ("https://" quoted in a privacy text), not a link |
| `/mtug-camp-munich-2026/zh/privacy` | https://”识别加密连接。在加密生效时，第三方无法读取您向我们传输的数据。 | 0 | text artefact ("https://" quoted in a privacy text), not a link |

## Round 2 (2026-12-06, 01:07–01:40)

Snapshot before: `qa3-round2-before-2026-12-06`. One one-run administrator (`qa3-admin`, recreated once; removed at the end
with sessions and dashboards). Nothing committed, nothing posted, nothing on production. Originals of edited files and
removed records: `~/lab-backups/2026-12-05/qa3/orig-r2/`.

### R1. Agentation: off unless a user opts in

| | |
|---|---|
| Source | the lab's `config/system/settings.php` is git-ignored and made from the tracked `config/system/settings.php.example`; both said `'defaultOptIn' => '1'`. Now `'0'` in both (`settings.php` through `typo3 configuration:set EXTENSIONS/agentation/defaultOptIn 0`). |
| Why a cache step was needed | the extension writes `defaultOptIn` into the TCA default of its User Settings toggle (`Configuration/TCA/Overrides/be_users.php`), and TYPO3 stores that default in a new user's settings at the first login. With the old cached TCA a fresh user still got `agentation_backend_enabled = 1`. `cache:flush --group system` followed by `cache:warmup --group system` (no full flush). |
| Proof, not opted in | fresh administrator, five backend modules (Dashboard, Layout, Records, file list, Powermail Studio): **0 requests** to the toolbar bundle or `/typo3/ajax/agentation/api/proxy`; stored switch `agentation_backend_enabled = 0`. |
| Proof, opted in, no server | the toolbar loads; the proxy answers `502` for `/sessions` and `/health`; the user sees **no message**: the toolbar opens normally, its settings panel shows no connection state, only the browser console says "Failed to initialize session, using local storage". The extension's own module (Agentation) does say "The annotations could not be loaded: The sync server is not reachable. Start your coding agent with the MCP server registered, or set an API key to use the cloud." **Reported, not patched:** the toolbar (upstream Agentation bundle 3.1.2 inside `webconsulting/agentation` 1.5.2) gives no visible sign that annotations stay in the browser only. |
| Existing users | `admin` has the toggle off; `_cli_`, `codex-debug`, `claude`, `typewright-e2e` have it on (stored when the default was 1). Left as they are: they are user settings. |
| Note for DDEV | the proxy runs in the web container, so "localhost:4747" means the container, not the developer's Mac. A user who opts in needs either `syncEndpoint = http://host.docker.internal:4747` with `npx agentation-mcp server` on the Mac, or an API key (cloud). |
| Live image | `contextGate = Development` keeps the toolbar off in Production whatever a user chooses. For the feature live the owner would need `contextGate` "All contexts" (or "Development and Testing" with a Testing context) in `config/system/additional.coolify.php` or the environment, plus an API key for the Agentation cloud (no MCP server can run next to the container), and then users opt in themselves. |

### R2. The site translator: translated links follow the original

Change in `packages/site_package/Classes/Translation/` (another worker's uncommitted FlexForm change in the same files
was left untouched; edits are separate blocks):

- `SiteTranslator::linkChanges()`: for every TCA column of type `link` that DataHandler does not synchronise itself
  (`l10n_mode` not `exclude`), a translation gets its original's value, unless the translation memory has an entry for
  exactly that original value; then the entry is the deliberate target for that language. An emptied original empties
  the translation; a new one reaches it. Applied to pages, records (all depths) and image references
  (`sys_file_reference.link`, added to the query).
- `TranslationMemory::entry()`: the memory's own entry for a source, without the paragraph-variant and
  "language-neutral, so unchanged" answers that `translate()` gives. That makes the stored source value the key that
  tells a deliberate target from an untouched copy. (`l10n_diffsource` cannot: the database clean-up of 2026-12-04
  erased it.)
- Tests: `Tests/Unit/Translation/SiteTranslatorLinksTest.php`, 6 tests / 15 assertions: original changed, deliberate
  target stays (and is applied, and loses to a changed original whose old value it was for), link added, link removed
  (also whitespace-only), equal/`exclude`/text/missing translation change nothing, `entry()` only answers for explicit
  entries. Whole lab unit suite **565 of 565**, PHPStan on `Classes/Translation` **0 errors**.

Translate step over the whole Desiderio site:

| Run | de | zh | hu |
|---|---|---|---|
| dry run with the corrected step | 2 rows / 4 fields | 2 / 4 | 2 / 4 |
| applied | 2 / 4 | 2 / 4 | 2 / 4 |
| second dry run | **0 / 0** | 0 / 0 | 0 / 0 |

What it updated: the hero buttons of `/developer-tools/local-models/inkling-small/` (page 10679) and
`/developer-tools/local-models/qwen-4-35b/` (10680) had **empty** `primary_button_link`/`secondary_button_link` in all
three translations, while the English buttons point to `#install-mac`, `#install-sparks`, `#install-macos` and
`#machines` (links added to the original after the translations were made): the translated buttons led nowhere. Now
`/de/developer-tools/local-models/inkling-small/` renders `href="#install-mac"` and `href="#install-sparks"`.

Gap check (every `link` column of every translatable table, translation ≠ original): **12 before, 0 after**.

The talk page's 21 hand-made corrections come out the same from the corrected step: with the old
`netresearch.github.io` URL written back into one card link per language and into one resource link, the dry run for
page 9195 found exactly those (de 2, zh 1, hu 1), the run restored the `lufox-digital` values byte for byte, and the gap
check is 0 again.

### R3. Redirects

- **Redirect 70** (`/typo3-v14-strategy/` → page 1121, whose slug is `/typo3-v14-strategy`): `creation_type` 1, made
  automatically on 2026-07-05 when the page's slug lost its trailing slash. No seed, payload or script creates it (the
  only mention of the slug, in `SeedFilmsCommand`, places films on the page and never sets a slug). Deleted through
  DataHandler; `/typo3-v14-strategy/` and `/typo3-v14-strategy` both answer 200, the "points to itself" log line stops.
- **All redirects**: 1,033 active (1,009 plain, 24 regular expressions; 998 on the lab host, 34 on `*`, 1 on another
  DDEV project's host, not tested). 1,056 requests (each plain source once, each regex with a sample with and without a
  language prefix), local only, redirects followed up to six hops:

| Result | Count | Redirects |
|---|---|---|
| Loops | **0** | |
| Chains longer than one hop | **0** | |
| Final answer 402 | 3 | 115, 131, 143 → the x402-paywalled blog post, by design |
| Target page deleted, answered 404 | 4 | 27 (`/desiderio/success-stories/anthropic-1/` → page 1067, gone), 831/876/926 (`/de|zh|hu/usability-slogans-the-full-talk/` → page 8254, gone) |
| Target answers 404 | 1 | 1007 (`/desiderio-corporate-starter/skill/` → page 1066, the skill *detail* page, 404 without a skill) |

  Corrected through DataHandler (none of them comes from a seed): 831/876/926 → the successor "Ten usability slogans"
  (8342) in the same language (200, one hop); 1007 → "Find a skill" (1030, 200); 27 deleted (no successor; the old
  address now answers 404 as any unknown address).

### R4. The removed download's leftovers

Through TYPO3's FAL API (`ResourceStorage`, `FileIndexRepository`, `MetaDataRepository`, `ReferenceIndex`):

| What | Before | After |
|---|---|---|
| `fileadmin/_downloads/snapshot-readme.txt` | served (200) | deleted with `ResourceStorage::deleteFile()` (file, `sys_file` 1110, metadata); URL 404 |
| eight index rows of files already gone (`install.sh`, `install.txt`, `README.txt`, `db-public.{sql.gz,tar.gz,zip}`, `fileadmin-public.{tar.gz,zip}`; `sys_file` 1104–1109, 1111, 1112) | `missing = 0` | marked missing (`FileIndexRepository::markFileAsMissing`), then their metadata and index rows removed (`MetaDataRepository::removeByFileUid`, `FileIndexRepository::remove`) |
| folder `_downloads/` | empty | deleted with `ResourceStorage::deleteFolder()` |
| reference index | 9 rows from the metadata | 0 (`ReferenceIndex::updateRefIndexTable` for the nine metadata records) |
| Solr (`core_en/de/zh/hu`) | — | no document for `/_downloads/`, none with `install.txt`, `db-public`, `fileadmin-public`, "Download the demo" or "Run the whole lab"; each core holds `/downloads/` once with the current wording ("A copy of the lab", indexed 2026-12-05 20:36) |
| sitemaps (en, de, zh, hu, every sub-sitemap) | — | only the four `/downloads/` pages; nothing under `/_downloads/` |
| `llms.txt` (en, de) | — | no mention |

The page `/downloads/` stays. Copies of the removed file and the nine index rows are in the backup folder.

### R5. The two scripts the content security policy blocks

| Script | What it would do | Effect of the block for an editor | Decision |
|---|---|---|---|
| `supseven/inline-page-module` 4.0.5, page module: inline `<script>` without nonce, removes `.module-body > .typo3-messages` on `DOMContentLoaded` | meant for the extension's "inline view" (a page-module view of a record's inline content elements, e.g. news); in the lab **no table registers that view** (`PageModuleSwitcher::register` is not called anywhere), so it would act only on ordinary page-module views | **none**: on 1068, 991, 2232 and 505 there is no `.module-body > .typo3-messages` element to remove | console noise, left as it is. Defect for the owner: on TYPO3 14 the request attribute `nonce` is a `ConsumableNonce`, no longer a `ConsumableString`; the listener's `instanceof ConsumableString` check fails and the script is emitted without a nonce. |
| `wapplersystems/multisite-belogin` 14.2.0, page preview | not a blocked script: the preview URL it rewrites (`/typo3/msbl/redirectToFrontend?token=…&url=…`) is added to `frame-src` with a query string, which the browser rejects as a source ("invalid path") and ignores; the two "Binding event click failed" warnings come from the same toolbar | **none**: the preview frame loads and shows the page on 1068 (two languages), 8342 and the Camino site (99); `frame-src 'self'` already allows the same-host preview | console noise, left as it is. Defect for the owner: a CSP source may not carry a query string; on an installation whose sites have other host names than the backend the ignored source could matter (then `frame-src` would need the site hosts). |

No policy change was made, so there is no "before and after".

### R6. Scheduler

The live image runs no scheduler either: `docker/coolify/entrypoint.sh` and `docs/coolify-deployment.md` say there is
no cron daemon in the container, and the jobs that matter (chat clean-up and release, Agent Nexus retention, upgrade
wizards) run once at container start instead; the Solr index-queue workers therefore do not run on live either. Locally
the repository has no DDEV cron command or daemon (`.ddev/commands/` has none, no `web_extra_daemons`), so the local
"late" tasks are the same picture as live; running the scheduler locally would make the lab differ from live rather than
match it. Nothing changed.

### R7. Page 2086 and the seeders of C1–C3

- Page 2086 after the other worker's `seed-poppy` (00:51/00:53): title "Agent Nexus: agent protocols on your TYPO3" and
  header "Explore six agent protocols on your TYPO3" in English, with translations in de, zh, hu (pages 2112, 2121,
  2135; header records 230244, 230476, 230708); the rendered `/ai/agent-nexus/` shows the six-protocol wording in all
  four languages; the whole-site translate dry run has nothing to do.
- Dry runs of the seeders that own the corrected pages: `sitepackage:seed-poppy` 0 updated / 0 created (82 unchanged),
  `sitepackage:seed-developer-tools` 0 / 0 (524 unchanged), `sitepackage:seed-netresearch-talk` 0 / 0 (60 unchanged).
  C1–C3 survive; the sources already hold the new values.

### Logs of round 2

`sys_log` since 01:07: one error, my own: a first version of the FAL clean-up script called the protected
`Indexer::detectMissingFiles()` (CLI, stopped before it changed anything; the second version used
`markFileAsMissing`). Web container: no PHP error or warning.

### Still for the owner after round 2

1. Agentation's toolbar shows nothing when its sync server is unreachable (upstream behaviour, R1); and the switch
   left on for `_cli_`, `codex-debug`, `claude`, `typewright-e2e`.
2. The two third-party defects in R5 (nonce type on TYPO3 14; query string in a CSP source).
3. Whether the Solr index queue on live needs a trigger, since no scheduler runs there (R6; production not checked).
