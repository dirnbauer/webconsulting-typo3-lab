# WP4c — Form Studio becomes Powermail Studio (2026-12-05)

Implementation of `docs/plans/2026-12-05-powermail-studio.md` by the implementation thread (Opus 5.5).
Nothing is committed; `packages/webcon_forms` (its own repository, branch `main`) and the lab
(`overhaul/2026-12`) carry the changes as working-tree changes for the planning thread to review.

## F. Form pages, places of use, module icon (2026-12-05, fourth round)

From the owner, using the module in German: what a page is should be clearer; "Verwendet auf" should
list the places as links; the module's menu icon is larger and whiter than its neighbours.

### F.1 What Powermail does with pages (read in Powermail 14.3's source)

- `Resources/Private/Templates/Form/Form.html` renders every page of a form through
  `Partials/Form/Page.html`: a `<fieldset class="powermail_fieldset">` with the page title as `<legend>`
  (unless the page's CSS class is `nolabel`), one below the other.
- The content element's FlexForm option `settings.flexform.main.moresteps` (sheet "Main Settings",
  label "Do you want to split each page (step by step)?"; in the German language pack "Einstellungen" /
  "Mehrschrittformular aktivieren (Schritt für Schritt)"; also the TypoScript constant
  `plugin.tx_powermail.settings.main.moresteps`) switches to steps: a button group with one button per
  page title above the form, and under each page "<" (not on the first) and ">" (not on the last), with
  the page validated before going on.

The text under the tabs, from that: two short sentences, with Powermail's option in the words its
FlexForm shows the user (English from `locallang_db.xlf`, German from the installed language pack), and
how this form is shown on its own line (English / German):

> A form consists of form pages. Visitors see them one below the other, or one at a time when "Do you
> want to split each page (step by step)?" is switched on in the content element.

> Ein Formular besteht aus Formularseiten. Besucherinnen und Besucher sehen sie untereinander oder einzeln
> nacheinander, wenn im Inhaltselement „Mehrschrittformular aktivieren (Schritt für Schritt)“ eingeschaltet
> ist.

For this form a second line says what the module can tell: the reader reads `moresteps` from every
plugin's FlexForm (`FormRepository::stepsFromFlexForm()`): "This form is shown as steps
everywhere it is used." / "… on 2 of the 4 content elements that show it, elsewhere one form page below the
other." / "Wherever this form is used, its form pages are shown one below the other." The TypoScript
constant is not looked at (a site-wide default the plugin's FlexForm normally sets).

### F.2 Form pages

- **Two words everywhere**: "form page" / "Formularseite" for the part of a form; "page of the site" /
  "Seite der Website" for the place (or the place simply stands under "Used on"). Changed: 26 interface
  words, 6 server messages (English and German), the manual. A test reads every English and German label
  (interface and server) and fails on a bare "page"/"Seite" outside a short, named list of words that can
  only mean the website ("Open … in the page module", "Privacy page", "Page id", the quoted Powermail
  option).
- **The box says what it is**: the header reads "Form page 1" with TYPO3's `form-page` icon as a small
  label, the title below, the number of fields on the right; the number in a circle is gone; fields indent
  under it. A form page moves by dragging its header, or with its handle and Space/arrows/Space (Escape
  puts it back; one undo step), announced as "Form page 1 of 2".
- **The sketch** shows each form page as a block "Form page 1 of 2" with a larger gap, and, where at least
  one content element shows the form as steps, Powermail's "<" / ">" (named Back / Next for screen readers)
  under each form page but the first/last, with one line saying so. The preview still shows Powermail's
  own rendering.
- **Adding and removing**: "Add form page" with "A new section of the form with its own heading."; an empty
  form page says "This form page has no fields yet." with "Add field" in the sketch; the remove button
  reads "Remove form page and its 3 fields". The inspector heading is "Form page".

### F.3 Where the form is used, as links

- The reader adds to every place: the path of the page's ancestors up to the site root (`path`), the
  language's title, the page's frontend address in that language (`Site::getRouter()->generateUri()`), and
  `access` (`Access::canShowPage()`: admin, or in a web mount with "show page" permission).
- **Form panel** ("Used on"): one row per page of the site: the title as a link to the page module
  (`web_layout`, only with `access` and module rights; otherwise plain text), the path ("Desiderio ›
  Content types"), "Languages: English, Deutsch", and TYPO3's `actions-view` icon opening the frontend in a
  new tab. No "(4 pages)" grouping there.
- **Overview**: still compact; a title several pages share is a `<details>` disclosure, "Element Library
  (4 pages)", that opens those pages with the same links and paths.
- **"12 mails received"** links to Powermail's mail list filtered to this form, when there are mails and the
  user may open that module and the folder: `powermail_list?id=<folder>&filter[form]=<form>`. Read in the
  code, not tried: in TYPO3 14.3 an Extbase backend module takes its arguments without a namespace
  (`Extbase\Mvc\Web\RequestBuilder`, `$useArgumentsWithoutNamespace` for an `ExtbaseModule`), Powermail's
  `ModuleController` reads them with `$this->request->getArguments()`, and
  `MailRepository::getConstraintsForFindAllInPid()` turns `filter[form]` into `equals('form', …)`; `id` is
  the folder that holds most of the form's mails. The journey checks the URL's shape (path
  `/module/powermail/list`, `id`, `filter[form]`).
- **Folders have no frontend link.** The lab's four "Element Library" pages are folders (`doktype` 254);
  the first journey run after the reseed followed the view link of one and got 404. The reader now gives a
  frontend address only for pages the frontend shows (not folders, spacers, the recycler), as TYPO3's own
  "View" button does; functional test `aFolderHasNoFrontendAddress`.

### F.4 The module's icon

`module-*` icons of TYPO3 14.3.12 (`T3Icons/svgs/module/`, 57): about, aboutmodules, adminpanel, assist,
belog, config, contentelements, dashboard, dbal, dbint, debug, documentation, extensionmanager, file,
**form**, func, generic, help, indexed_search, info, install(-*), integrations, lang, linkvalidator, list,
page, permission, qrcode, reactions, recycler, redirects, reports, rte-ckeditor, scheduler, security, seo,
setup, site(-settings), sites, styleguide, system, **taskcenter**, template, tools, tsconfig, upgrade, urls,
user, viewpage, web, webhooks, workspaces.

Weighed: `module-form` (a form; taken by EXT:form's "Forms" in the same menu group), `module-list` and
`module-page` (Records and Layout, neighbours), `module-contentelements` (a picture over lines: content,
not forms), `module-template` (TypoScript), `module-generic`, `module-integrations`, `module-webhooks`.
Chosen: **`module-taskcenter`**: three stacked field bars, one in the accent colour — it reads as a form
with fields, and nothing in this lab uses it (the Task Center left the core in v13). It is drawn with
`currentColor` and the accent variable, so the menu gives it the size and tone of its neighbours in light
and dark. `Extension.svg` is the same SVG. The overview's rows keep `content-form` (they are form
records), the document header's title shows the module icon.

### F.5 The two intermittent failures, found and fixed

Ten journey runs in a row before the fixes all passed, so repetition alone did not catch them. Two stress
tests did, each run through `Build/e2e.sh` (the same one-run admins; new switch `E2E_ONLY=<file>`) while a
second process crawled the frontend as the other workers did.

**1. Saved mail defaults read back as the old ones** (the reseed worker's failure:
`tests/powermail-studio-e2e.log`, line 167, "Saved" in the band, then `list` returned the empty defaults).
Stress test: 60 rounds of save → list → refuse `forms@`. Before the fix, rounds 18, 21 and 30 saved with 200
and the very next `list` returned the previous round's address. Cause: TYPO3 keeps the resolved site
configuration in the `core` cache entry `sites-configuration` and never compares it with the file. A write
flushes it, but a request that read the old `settings.yaml` just before the write stores the old
configuration again just after the flush; every request after that reads stale settings. The core's own
settings writer has the same window. Fix:
- `SiteSettingsReader`: the module reads its settings from the file (`getUncachedSettings()`), never from the
  cached site; if the cached configuration disagrees, it has it rebuilt (heals the frontend too).
- `SiteConfigurationCache::refresh()`: after a write, only `sites-configuration` is removed and rebuilt from
  the files at once (instead of flushing all of `core`), which makes the window as short as it gets.
- Functional test `aStaleSiteConfigurationCacheIsNotBelievedAndHeals` builds the stale state on purpose.
- After the fix: 60 rounds under crawl, **0** stale reads, **0** wrong answers to `forms@` (all 400).

**2. The preview without its robots header.** Stress test: 120 preview requests, the mail defaults written
every second round. Before the fix, round 3 (the first request after a write) answered **500** with TYPO3's
exception page — an exception page is made outside the middleware chain, so it carries none of the guard's
headers. The log (`sys_log`, 18:38) names it: `FormPersistenceManager::__construct(): Argument #3
($eventDispatcher) must be of type EventDispatcherInterface, TYPO3\CMS\Adminpanel\Service\EventDispatcher
given`, thrown in `Bootstrap::init()` → `TcaSchemaFactory::rebuild()` → `FlexFormTools` → EXT:form's
`DataStructureIdentifierListener`. Cause: the module flushed the whole `core` cache on every settings write
(as `SiteSettingsService::writeSettings()` does), so the next request rebuilt the TCA schema from cold, and
that cold bootstrap fails in this lab for a request of a logged-in administrator (the admin panel's event
dispatcher; it does extend the core's, so the TypeError itself is a TYPO3/lab bootstrap problem worth a
look on its own). Fix: the targeted refresh above leaves the TCA schema cache alone. After the fix: 120
requests, 60 writes, **0** anomalies, no new `FormPersistenceManager` error in `sys_log`.

**What I could not show**: the case recorded in round 2 as "the server accepted `forms@`" (200 instead of
400). That assertion did not yet print the response, and in 60 refusals of the stress run after the fix and 20
journey runs every answer was 400 with the field named. A 200 is not possible from `settingsSaveAction()`
for that input; the likeliest explanation is a non-JSON 200 page from the same cache window (the stress
test's first run saw 503s and 500s from the web server under load). The assertion now prints status,
content type and body, so a recurrence names itself.

### F.6 Tests, journey and screenshots (final state of this round)

| Gate | Result |
|---|---|
| Package unit | **142 OK** (860 assertions) |
| Functional (SQLite) | **38 OK** (291 assertions; 5 deprecations from Powermail, as before): + places with path, language, frontend address, step setting and access; mails with folder and access, and without access for an editor; a folder has no frontend address; the stale site configuration is not believed and heals |
| PHPStan (lab and standalone) | **0 errors** |
| JS unit (`node --test`) | **56 pass**: + the two words never mixed (interface and server labels, English and German), page sitePagesOf |
| Browser harness (axe WCAG 2.2 A/AA) | **13 pass**: + form pages (header, count, icon, keyboard move with undo, model lines, sketch blocks and step buttons, add/empty/remove), "Used on" (rows, links, path, languages, view link, no link without access, mails link to the folder filtered by form), the overview disclosure |
| Backend journey `Build/e2e.sh` | **10 of 10 valid runs pass** after the fixes (an 11th, run 1 of the series, was spoiled by my own edit of `e2e.sh` while it ran: Bash read the changed file mid-run); before the fixes 10 of 10 had passed too, the failures needed load. Covers this round: form pages in English and German, the places list and the overview disclosure on the lab form used on most pages (looked up, no stored uids), a viewable page's frontend link answering below 400, the mail link's URL shape, the module menu icon. No one-run user, no test form and no change to `settings.yaml` left after any run. |
| Stress, mail defaults (60 rounds, crawl) | before the fix 3 stale reads; after **0** |
| Stress, preview (120 requests, 60 writes, crawl) | before the fix one 500 (cold bootstrap); after **0** |
| Manual (render-guides) | 8 pages, **0 warnings** |
| `composer validate --strict` (package) | valid |
| Lab unit suite | 478 tests, **6 failures, none in Powermail Studio**: all in `site_package`'s developer-tools translation memory (`DeveloperToolsPayloadTest`, `TranslationMemoryFilesTest`), files another worker has uncommitted changes in right now |

Screenshots (`img-powermail-studio/`), all from this round's journey: `editor-build.png`, `editor-form-pages-german.png`,
`editor-used-on.png`, `german-overview.png`, `german-editor.png`, `german-settings.png`, `module-menu-light.png`,
`module-menu-dark.png` (Powermail Studio between Preview and Skills, same size and tone as its neighbours), and the
overview, new-form, logic, delivery and settings images of the earlier rounds taken anew. The manual's
`Documentation/Images/` took the ones it uses, `EditorUsedOn.png` new.

## R. Release preparation (2026-12-05, third round)

Round 2 was committed as package `7ca31e0`. This round takes over the film worker's release preparation
(`~/projects/film-runs/skills-release-open-source/patches/`, three patches against `7ca31e0`, described in
`films-f2-skill-runs.md` section 4) into `packages/webcon_forms`, critically, and finishes what it left
open. Uncommitted again; no Composer run in the lab.

### R.1 The patches: taken, adapted, left out

All three were read in full and applied together with `git apply` (0002 only applies after 0001's
`.gitignore` change), then adapted.

| Patch / part | Decision | Why |
|---|---|---|
| 0001 `de.messages.xlf`, 12 German labels | **adapted** | The labels were right (two wordings smoothed), but every segment carried `state="translated"`. TYPO3 14.3.12's `XliffLoader::parseXliff2()` takes a German target only from a segment whose state is not `initial`/`translated` while `requireApprovedLocalizations` is on (the default), so all 12 would have stayed English. Now `state="final"`, and the file is back in the English file's order (the patch appended them). |
| 0001 manual (`guides.xml`, four flat RST pages, `.editorconfig`) | **adapted** | Content partly reused (the site settings as `confval`, the integrators' text), but rebuilt in the form of `webcon_jev`/`desiderio`: `Includes.rst.txt`, one folder per topic with `Index.rst`, a card grid on the start page, `guides.xml` with the project links. The patch described the module as it was in the morning (no lock release, no narrow layout, no German) and had no screenshots. `.editorconfig` in `Documentation/` left out (none of the owner's manuals has one). |
| 0001 `.gitignore` (`/Documentation-GENERATED-temp/`) | **taken** | |
| 0002 `LICENSE` | **taken** | Byte-identical to `packages/agent_nexus/LICENSE` and to TYPO3 core's `LICENSE.txt` (md5 `b234ee4d…`). |
| 0002 `SECURITY.md` | **rewritten** | It promised answers within 7 days and fixes within 7/30 days (nobody decided that) and pointed to GitHub's private vulnerability reporting, which a **private** repository does not offer. None of the owner's repositories has a `SECURITY.md` (webcon_jev, skillflow, desiderio, agent_nexus checked); the new one says: no public issue, report to the owner privately while the repository is private, GitHub's reporting once it is public. No contact address invented. |
| 0002 `ci.yml` | **replaced** | It ran `composer install` on the real `composer.json`, which fails without in2code's token (the patch's own run found that blocker). Rebuilt like `webcon_jev`'s workflow, see R.3. |
| 0002 `dependency-review.yml`, `scorecard.yml`, `release.yml`, `dependabot.yml`, Harden-Runner | **left out** | Dependency review and Scorecard's SARIF upload need GitHub Advanced Security on a private repository, Scorecard publishing a public one, and build-provenance attestations for private repositories GitHub Enterprise Cloud: they would fail in `dirnbauer/typo3-powermail-studio` as it is. Dependabot's Composer updates cannot resolve in2code's repository. None of the owner's extensions uses any of them. Worth adding when the repository goes public. |
| 0002 `Build/phpstan.standalone.neon` | **adapted** | Now `Build/phpstan/standalone.neon` (vendor in `.Build/`, PHP 8.4 level as the minimum, the In2code-class ignore of webcon_jev). `Build/phpstan.neon` stays the lab's. |
| 0002 `.gitignore` reorder | **taken** | |
| 0003 `composer.json` normalized, description `Powermail Studio - …` | **taken** | Checked in the core: `Package::__construct()` splits the description at `" - "` into title and description when there is no `ext_emconf.php`; before, the whole sentence was the title. |
| SPDX headers (open point of the film run) | **not added** | The owner's released extensions (webcon_jev, skillflow, desiderio, agent_nexus) carry no file headers at all. |

### R.2 German

**Coverage: everything the module shows.** Before, German existed only for the server's messages (minus
12), the module title and the site set; the interface (about 250 words in the Lit elements) was English
only.

| File | Units | German, loaded by the core |
|---|---|---|
| `Resources/Private/Language/interface.xlf` (new; the interface) | 257 | 257 (`de.interface.xlf`, new) |
| `Resources/Private/Language/messages.xlf` (server: DocHeader, errors, problems, templates) | 54 | 54 |
| `Resources/Private/Language/Modules/studio.xlf` (module menu) | 3 | 3 |
| `Configuration/Sets/PowermailStudio/labels.xlf` (Site Management) | 31 | 31 |

How the interface gets them: TYPO3 14.3's own mechanism, `import labels from '~labels/powermail_studio.interface'`
(the virtual import-map entry of `cms-backend`, answered by `JavaScriptLanguageDomainController` in the
backend user's language). `app.js` imports it before the first render; a new `i18n.js` gives each element
its words through `localize(LABELS, 'overview')` etc. The English words stay in the code as defaults, so the
design harness and `node --test` work without TYPO3. Words with values in them are ICU messages
(`{count, plural, one {1 Regel} other {# Regeln}}`), formatted by TYPO3's `LabelProvider` (intl-messageformat)
in the backend, and by a small formatter in `i18n.js` for the defaults. Four labels that hid a choice in
code (`shown`, `noMatch`, the settings heading, `jevUse`) were split into plain messages.
`Build/Scripts/interface-labels.mjs` writes `interface.xlf` from the code. German is in the "Sie" form,
uses TYPO3's own terms (Speichern, Rückgängig, Seitenmodul, Site) and writes "Powermail Studio" without a
hyphen (the rename had produced "Powermail-Studio" from "Formular-Studio"). The rule words are chosen so the
fixed sentence order reads ("Zeige *Telefon*, wenn *Rückruf* gleich *Ja*", "… ausgefüllt ist").

Also German now: Desiderio's six templates in the new-form panel (title, description, page and field texts,
options) for a German backend user — Desiderio's definitions always had German, the module read only English.

Not translated: the field type names come from Powermail's TCA (its own German), Jev question names are
derived from their identifiers, and a rule's stored title (the sentence written into powermail_cond's record
for the list module) stays English.

**Tests for it.** `Tests/Unit/Localization/LabelFilesTest.php` (10 tests) loads every label file with the core's
`XliffLoader` and `requireApprovedLocalizations = true`: every English unit has a German one the loader keeps,
nothing extra, no empty target, the German `<source>` equals today's English, no `state` on `<target>`, and the
rule itself shown on the loader (a `translated` segment is dropped). `Tests/JavaScript/labels.test.mjs` (6 tests):
`interface.xlf` equals the code's words, every German message keeps the English one's values, the built-in
formatter renders all 257 English messages exactly as TYPO3's `intl-messageformat` (taken from
`typo3/cms-core`) for counts 0, 1, 2, 5, 12, every German message is valid ICU, and `localize()` uses the
provider with named values.

### R.3 CI

`.github/workflows/ci.yml`, built like `webcon_jev`'s (same pinned action SHAs: checkout v7.0.1, setup-php 2.40.0):
four jobs — *Lint* (`composer validate --strict`, `composer audit --abandoned=fail`, PHP, ES modules,
XLIFF), *Static analysis*, *Unit tests* (PHP 8.4 and 8.5), *Interface unit tests*. Each job first runs
`Build/Scripts/ci-drop-private-packages.sh` (refuses to run outside GitHub Actions without `--force`): it removes
`in2code/powermail` and the in2code repository from the throw-away checkout, then `composer install` resolves
from Packagist only. No secret is used; the job token only lifts the GitHub API rate limit. There is no
functional job: every functional test boots Powermail's and powermail_cond's TCA. The README's table says which
checks need Powermail and run locally (functional tests, the interface's browser test, `Build/e2e.sh`).

To make a standalone clone testable at all: `composer.json` installs into `.Build/` (vendor, bin, web dir),
gains `ci`, `ci:lint`, `ci:phpstan`, `ci:tests:unit`, `ci:tests:functional`, `ci:tests:javascript`; the
PHPUnit bootstraps take the lab's autoloader or `.Build/vendor`; caches go to the package's `var/`.

**Simulated** in a throw-away copy in the container (`/tmp/ps-ci`, outside the lab's Composer project, no
token, `CI=true GITHUB_ACTIONS=true`), step by step as the workflow runs them: validate valid, drop script ok,
install from Packagist ok, audit "No security vulnerability advisories found", PHP/JS/XLIFF lint ok, PHPStan
0 errors, unit 141/141 (then 142), JS 54/54 (TYPO3's formatter found in `.Build/vendor`). It found one real
problem: `TemplateProvider` called Desiderio's definitions as a string callable that PHPStan only accepts with
Desiderio installed; it now uses reflection (both configurations: 0 errors). Not run: GitHub itself (nothing
pushed) and `actionlint`.

### R.4 composer.json, README, CHANGELOG, manual

- `composer.json`: version 0.1.0 (in `extra.typo3/cms`, as before; no root `version`), `homepage` and `support`
  for `github.com/dirnbauer/typo3-powermail-studio`, the in2code repository (as webcon_jev), `.Build/`
  directories, `ci:*` scripts. `composer validate --strict` valid (no `--no-check-all` needed). No
  `ext_emconf.php`: dropped on purpose in WP4 (deprecated in 14.3, deprecation #108345).
- README: install through a VCS repository entry plus in2code's repository (both tokens outside the project),
  German, the tests/CI table, licence and security links.
- CHANGELOG 0.1.0: the lock release, the narrow layout (both missing since round 2), German, settings checks,
  manual, licence, CI.
- Manual (`Documentation/`): Introduction (incl. limits), Installation, Configuration (12 site settings,
  permissions), Editors (overview, icon buttons with their identifiers, narrow layout, new form, mail defaults,
  editor tabs, who is editing, settings), Administrators (mail defaults, record locks with release, rule records,
  translations, preview, workspaces), Developers (structure, words of the interface, tests and what runs where,
  the one-run admin), Changelog; 9 screenshots in `Documentation/Images/`. Rendered with the local
  `render-guides` image: 8 pages, **0 warnings**, every `:ref:` resolves.
- Copyright holder in `guides.xml` and the manual's author: "webconsulting GmbH", as `webcon_jev` (Desiderio says
  "webconsulting studio"; the owner may want one of the two everywhere).
- One-run admin: `powermail-studio:e2e-user create --language=de` (two lowercase letters, default `en`);
  `Build/e2e.sh` makes its second admin German.

## 0. Follow-up after the design review (2026-12-05, second round)

The rename and overview were accepted and committed (lab `9d3b55ab`, package `a39e41f`). Four points
were finished afterwards; uncommitted again.

| Point | What changed |
|---|---|
| 1. Row actions cut off in a narrow module | `table-fit` no longer overflows. Container queries on the module body fold columns under the name in this order: "Pages and fields" + "Logic" (≤ 1240 px), "Used on" (≤ 1020 px, as one muted line "Used on: …"; before that it wraps, its minimum width went from 14 to 10 rem), "Changed" (≤ 820 px, "Changed Dec 5, 2026"), and at ≤ 700 px the two button groups stack. The name cell wraps now: the core keeps every `th` on one line (`.table > :not(caption) > * > :is(th)`), so the folded lines overran the Mails column; the rule `.ps-table > tbody > tr > th.ps-cell-name` lets it wrap. |
| 2. Logic badges stacked | `.ps-badges` keeps "2 rules" and "Jev" on one line with a 0.25 rem gap (`col-nowrap` column). The remaining height difference came from the Mails cell (count, date below): the date now stands before the right-aligned count on the same line. A row with badges and mails is as high as one without (±1 px rounding). |
| 3. Close releases the lock | New AJAX routes `powermail_studio_renew` and `powermail_studio_release` (`ApiController::renewAction/releaseAction`). `release` deletes only the current user's own lock rows (`Access::unlock()` returns the count) and always answers 200 `{ released }`. `renew` refreshes the user's lock, or takes it again; 423 with `lockedBy` when someone else holds it. The editor (`app.js keepLock()`) renews every 5 minutes while it is open, releases on `pagehide` (Close, back, another module, tab closed) with `navigator.sendBeacon` (fallback `fetch(…, { keepalive: true })`), and renews on `pageshow` from the back/forward cache. A form someone else holds is neither renewed nor released. A missed release still expires after two hours. |
| 4. Callout wording | Administrators read "No sender address is set. Forms cannot send mail to visitors." (and the receiver sentence) followed by "Set it here." / "Set them here." next to the button; editors keep "…until an administrator sets one." and "Ask an administrator.". `hyphens: manual` in the band (the backend hyphenates callouts). |

**Journey for point 3:** `Build/e2e.sh` now creates a second one-run admin, `powermail-studio-e2e-2` (same
command, same marker, own 0600 password file, removed in the same `EXIT` trap). While the first user has
the new form open in the editor, the second user's overview shows "powermail-studio-e2e is editing" on that
row; after the first user's DocHeader Close it shows no note (polled up to ten reloads; in practice the first).

**Widths checked** (module body, i.e. the overview's own width): 1360, 1100, 860 and 640 px — in the harness
(an overview element of exactly that width, with a long name and eight places added to one row) and in the
journey against the lab's 12 forms (window sized until the body has that width). At each width: every row
has its five buttons, each button's box lies inside `.table-fit`, `.table-fit` has no horizontal overflow,
no name cell overflows; in the harness also which columns are shown at which width, the folded texts, a
working Delete dialog and axe without findings.

**Lock notes in the lab:** the overview still shows "Kurt Dirnbauer is editing" on forms 07 and 10 — locks
taken before the release existed (`sys_lockedrecords` uids for forms 2171 and 2177, user 1). They expire on
their own; nothing of another user's was touched.

**Run observations.** Of eight journey runs in this round, five passed. One failed at the preview's
`X-Robots-Tag` header (code unchanged; passed in the next run), one at a request timeout after the journey's
own work, one at the overflow check this round added (fixed: name cell), and one run answered 200 instead of
400 to the server-side refusal of `forms@` — not reproducible in three further runs; the functional test
`wrongMailDefaultsAreNamedAndNothingIsWritten` covers that refusal and passes. Other workers were crawling the
frontend and changing site settings at the time. The failed run at 10:29 left form 2213 live; it was deleted
through the module's delete endpoint (`deleted=1` now) and joins the rows for the planning thread's cleanup.

## 1. What was renamed

Done first, as one step, and brought back to green before any behaviour changed (unit 110, functional 29,
PHPStan 0, JS 40, harness 6/6, journey 1/1 under the new names).

| What | Was | Now |
|---|---|---|
| Product, module label | Form Studio / Formular-Studio | **Powermail Studio** / Powermail-Studio |
| Composer package | `webconsulting/webcon-forms` | `webconsulting/powermail-studio` |
| Extension key | `webcon_forms` | `powermail_studio` |
| Namespace | `Webconsulting\WebconForms` | `Webconsulting\PowermailStudio` |
| Module identifier, route | `webcon_forms`, `/module/content/forms` | `powermail_studio`, `/module/content/powermail-studio` |
| AJAX routes | `webcon_forms_*`, `/webcon-forms/*` | `powermail_studio_*`, `/powermail-studio/*` |
| Label domains | `webcon_forms.messages`, `webcon_forms.modules.forms` | `powermail_studio.messages`, `powermail_studio.modules.studio` (file `Modules/studio.xlf`) |
| Site set, settings | `webconsulting/webcon-forms` (`Sets/WebconForms`), `webconForms.*` | `webconsulting/powermail-studio` (`Sets/PowermailStudio`), `powermailStudio.*` |
| TypoScript object, preview parameters | `webconFormsPreview`, `webcon_forms_form/_token` | `powermailStudioPreview`, `powermail_studio_form/_token` |
| Middleware, import map, asset | `webconsulting/webcon-forms/preview-guard`, `@webconsulting/webcon-forms/` | `…/powermail-studio/…` |
| Custom elements, CSS prefix | `webcon-forms-*`, `wf-` | `powermail-studio-*`, `ps-` |
| Console commands | `webcon-forms:e2e-user`, `webcon-forms:setup-storage` | `powermail-studio:e2e-user`, `powermail-studio:setup-storage` |
| E2E user and variables | `webcon-forms-e2e`, `WEBCON_FORMS_E2E_*` | `powermail-studio-e2e`, `POWERMAIL_STUDIO_E2E_*` |
| Test base class | `FormStudioTestCase` | `PowermailStudioTestCase` |

The directory stays `packages/webcon_forms`. Registry or table names: none exist besides the ones below.

**Lab.** `composer.json` (requirement `webconsulting/powermail-studio: ^0.1`, path repository version entry),
`composer.lock` (one package removed, one locked: 71 lines each way), `config/sites/desiderio/config.yaml`
(set dependency and its comment), `config/sites/desiderio/settings.yaml` (the two `powermailStudio.*` keys and
their comment; only those four lines), `docs/plans/2026-12-04-form-studio-spec.md` (a note at the top saying
what it is called now; the body keeps the names of its time). `README.md` names neither name, so it is
unchanged. `public/_assets`: the stale `webcon-forms` asset link removed, the harness link renamed to
`powermail-studio-dev` (both git-ignored).

**Database.** Snapshot `pre-powermail-studio` taken before the rename. `be_groups`: no group names the
module (nothing to change). `sys_registry`: the row `extensionDataImport / webcon_forms:ext_tables_static+adt.sql`
deleted (`extension:setup` wrote the `powermail_studio` one). `be_users.uc` of user 1: the remembered site
moved from key `webcon_forms` to `powermail_studio` (unserialize/serialize, no other key touched).

**Composer.** One run, as `.ddev/commands/host/lab-update` runs it: the in2code token read from
`~/.config/in2code/eap-packagist-token` into `COMPOSER_AUTH`, passed by name with `docker exec -e COMPOSER_AUTH`
(never printed, never on a command line, never in a file), `composer update webconsulting/powermail-studio
webconsulting/webcon-forms --no-interaction` → "1 install, 0 updates, 1 removal". Afterwards OPcache cleared,
`composer dump-autoload`, OPcache cleared again (the first `rm` raced with a running request and was
repeated), `extension:setup`, `cache:flush`. `lab-link.sh --status`: the clones are linked as before;
`vendor/webconsulting/powermail-studio → ../../packages/webcon_forms/`. `composer validate --strict
--no-check-publish --no-check-all`: lab valid, package valid.

**What is left** (`git grep -n -i -E 'webcon.?forms|WebconForms|Form Studio'`):

- Package: only `CHANGELOG.md` line 6–7 ("Developed as "Form Studio" … renamed before the first release")
  and the paths `packages/webcon_forms` (directory).
- Lab, outside `docs/reports`: `CHANGELOG.md` (history, not edited as instructed),
  `docs/plans/2026-12-04-installation-overhaul-concept.md` (not to be edited),
  `docs/plans/2026-12-04-form-studio-spec.md` (history, with the new note on top),
  `docs/plans/2026-12-05-powermail-studio.md` (the rename table itself), and one comment in
  `packages/site_package/Classes/DatabaseCleanup/ReseedHistorySwitch.php:26` ("Visual Editor, Form Studio,
  MCP") — another worker's area, left for the owner of `site_package`.

## 2. Icons as built

Every identifier was checked against `vendor/typo3/cms-core/Resources/Public/Icons/T3Icons/icons.json` of
14.3.12. Several names of the design exist in 14.3 only as **aliases** (the `aliases` block of that file);
the canonical icon they point to is used, which is what the alias renders anyway.

| Use | Design name | Built with | Note |
|---|---|---|---|
| Module, form rows | `content-form` | `content-form` | `Extension.svg` is a copy of it |
| New form, add field, add page, Create form | `actions-plus` | `actions-plus` | |
| Edit (row), Edit mail defaults | `actions-open` | `actions-open` | |
| Rename | `actions-edit-rename` | `actions-rename` | alias → `actions-rename` |
| Duplicate | `actions-duplicate` | `actions-duplicate` | |
| Hide / Show | `actions-edit-hide` / `-unhide` | `actions-toggle-on` / `actions-toggle-off` | aliases; the list module uses the same pair (`DatabaseRecordList`) |
| Delete | `actions-delete` | `actions-delete` | |
| Settings | `actions-cog` | `actions-cog` | |
| Edit in Site Management | – | `module-site-settings` | the core's icon of that module, instead of a second cog |
| Save | `actions-save` | `actions-save` | |
| Close | `actions-close` | `actions-close` | via `ComponentFactory::createCloseButton()` |
| Undo / Redo | `actions-edit-undo` / `-redo` | `actions-undo` / `actions-redo` | aliases |
| Preview (view) | `actions-view` | not used | the editor's Sketch/Preview switch is text, as before; alias → `actions-eye` |
| Search | `actions-search` | TYPO3's own | `.form-control[type=search]` draws the core's search icon inside the field; a second icon was removed |
| Being edited | `status-user-backend` | `status-user-backend` | with "Kurt Dirnbauer is editing" as text |
| Hidden form | `overlay-hidden` | `content-form` + `overlay="overlay-hidden"` | |
| Sort | "TYPO3's sort icons" | `actions-sort-amount-up/down`, `empty-empty` when inactive | as `DatabaseRecordList::addSortLink()` |
| Callouts | – | `actions-exclamation` (warning), `actions-info` (info) | `ContextualFeedbackSeverity::getIconIdentifier()` |
| Field types | `form-*` | MetaProvider's map, all existing | `check` now `form-multi-checkbox` (was `form-checkbox`); submit/reset `form-finisher` (no `form-submit` exists) |
| Drag handle | "IRRE's handle" | `actions-drag` | IRRE uses `actions-move-move`, an alias of `actions-drag` |
| Rule flag, error flag in the outline | – (glyphs ⑂, !) | `actions-code-fork`, `actions-exclamation-circle` | glyphs replaced by core icons; the logic view's "!"/"?" problem letters stay letters (they are text, not icons) |

Removed: `Configuration/Icons.php` (the registration of `webcon-forms-module`) and
`Resources/Public/Icons/Module.svg`. `Resources/Public/Icons/` holds only `Extension.svg`.

## 3. Frame and overview, from TYPO3's own parts

**DocHeader** (`ModuleController`, ModuleTemplate's button bar, `ComponentFactory`):

| View | Left | Right |
|---|---|---|
| Overview | **New form** (`GenericButton`, `actions-plus`, label; only when the user may create) | **Settings** (admins, `LinkButton`, `actions-cog`, label), reload (automatic in v14), shortcut |
| Editor | **Close** (`createCloseButton()`), **Save**; **Undo**, **Redo** as icon buttons in their own group | reload, shortcut |
| Settings | **Close**, **Save** (admins) | **Edit in Site Management** (admins), reload, shortcut |

The interface's buttons carry `data-powermail-studio-action="new|save|undo|redo"`; `app.js` binds them and
enables/disables them from the view's state (`editor-state`, `settings-state` events), so they behave like
FormEngine's. Without them (the harness) the editor and settings show their own buttons. The site menu is the
existing `MenuRegistry` menu (shown with two or more sites). The shortcut of the overview keeps `site`; the
interface keeps `q`, `filter`, `sort`, `dir` in the address with `history.replaceState`, so the shortcut and a
reload see them.

**Body.** One `<h1>` per view ("Forms of Desiderio", the form's name, "Settings of Desiderio"), full module
width. No second heading row, no card around the table. The overview, top to bottom:

1. New-form panel (when opened from the DocHeader; name focused; Escape/Cancel give the focus back to the
   DocHeader button).
2. **Mail defaults** band (`<powermail-studio-mail-defaults>`): "Mail defaults · From … · To … · Subject … ·
   [Edit]" between two hairlines; a `callout callout-warning` with the core's callout markup
   (`callout-icon` / `icon-emphasized` / `callout-content`, as `InfoboxViewHelper` renders) when sender or
   receiver address is missing.
3. Tools: search (`form-control`, `type=search`), filter as `btn-group` of `btn btn-default` with `badge`
   counts and `aria-pressed` (a filter with 0 is left out), the count "12 forms" / "1 of 12 forms" in a
   polite status.
4. Table: `table-fit` › `table table-striped table-hover`, columns `col-icon`, Name (`col-title-flexible`),
   Pages and fields, Logic (`badge`s), Used on (page titles linked to `web_layout` for users who may open
   it; muted "4 languages"/"4 pages"), Mails (right-aligned, tabular figures, date muted below), Changed (full
   date and time in `title`), `col-control` with two `btn-group`s of `btn btn-default btn-sm` icon buttons.
   Name, Mails, Changed sort (header button, `aria-sort`, the core's sort icons); default Name.
   Below the name only what is unusual: who is editing, and the folder only for a form outside the folder
   most of the site's forms are in (`usualFolder()`).
5. Empty site / no match: `callout callout-info` with "New form" / "Show all forms".
6. Delete: the existing dialog; its backdrop now uses `--typo3-modal-backdrop-bg/-opacity`.

Narrow: a container query on the overview folds "Pages and fields" and "Logic" under the name below 1,100 px
of body width; the browser test checks that `table-fit` does not scroll sideways at 1000 px window width.

**Colours.** `forms.css` has no hard-coded colour any more (the two were the dialog backdrop's `#000` and the
preview frame's `#fff` fallback). Light and dark were checked on screenshots and with axe in both schemes.

**Pure state** lives in `overview-state.js` (no DOM): `readState`, `writeState`, `counts`,
`offeredFilters`, `sortBy`, `visibleForms` (search ignores case and accents, ties A–Z), `usualFolder`,
`mailDefaults`, `missingDefaults`.

## 4. Mail defaults

| | |
|---|---|
| Where stored | the site settings, `powermailStudio.sender.name`, `.sender.email`, `.receiver.email`, `.receiver.subject` in `config/sites/<site>/settings.yaml` — the same values Site Management → Settings and the module's settings view show. No second store. |
| Who writes | administrators (`settings_save` answers 403 to everybody else, as before). `list.permissions.settings` and the document's `meta.permissions.settings` (new) tell the interface. |
| Who reads | everybody with module access: overview band, Delivery tab. Editors see "Ask an administrator." where values are missing and no button. |
| Endpoint | the existing `powermail_studio_settings_save`, sent only the four keys (it always merged partial input). No new route. |
| Server validation | new `SettingsValidator`, used for the band and the settings view alike: addresses with the interface's own check (`EMAIL_PATTERN` = `settings.js` `EMAIL`, tested with the same cases on both sides); an empty address means "not set" and passes; name and subject one line (no CR/LF — they go into mail headers) and ≤ 255 characters; pages checked when they change (exist; the forms folder must be writable); privacy checkbox needs a page. 400 `{ error: { code: "invalid", field }, fields: { "sender.email": "“forms@” is not an email address." } }`. Before this, the server did not check the settings at all, contrary to spec 5. |
| Writing | new `SettingsFile`: changes only the lines of the keys sent, appends new keys after the module's last key, removes a line whose value equals the set's default, reads the result back and compares; comments, order and every other key stay. A file that holds the module's keys as a YAML tree (or that would not read back as intended) goes to TYPO3's own writer, as before. This keeps the lab's commented `settings.yaml` intact (spec deviation 9 of WP4 said the core writer drops the comments). |
| Interface | the band checks addresses while typing (after a field was left, or after a Save attempt), shows the server's per-field message, Escape/Cancel return the focus to Edit, "Saved" is announced (`role=status`). Four fields in one row, two rows of two below 56 rem of band width (container query). |
| Frontend | unchanged path: the set's `setup.typoscript` maps the values into `plugin.tx_powermail.settings.setup` below the plugin's FlexForm (`SiteSetTest`). |

## 5. Tests (2026-12-05, final state)

| Gate | Before | Now |
|---|---|---|
| Unit, `packages/webcon_forms/Build/phpunit/UnitTests.xml` | 110 | **131 OK** (unchanged in the second round) (459 assertions): + `SettingsValidatorTest` (15: the address cases shared with the JS test, empty passes, header injection, length, pages only when changed, writable folder, privacy page), + `SettingsFileTest` (6: comments and order kept, line replaced, default removes the line and restores the file byte for byte, quoting reads back, tree → core writer, broken YAML untouched) |
| Functional (SQLite, real Powermail TCA) | 29 | **34 OK** (269 assertions, 5 deprecations — Powermail's, as before): + `onlyTheOwnerReleasesTheLockAndAnOpenEditorRenewsIt` (another user's release changes nothing and is no error; their renew gets 423 with the holder; the overview names the holder; renew refreshes an old lock; the owner's release removes it and the overview names nobody; releasing again or an unknown form: 200, nothing released); admin sets the four values, file keeps its comments and other keys, list and document `meta.defaults` show them, clearing restores the file; an editor (new fixture user 3, non-admin) reads them, gets 403, file unchanged; wrong address and CR/LF subject → 400 with both fields named, nothing written; a forms folder that does not exist → 400. Fixture: `pages.perms_everybody` 1 so the editor sees the site. |
| PHPStan (level of `Build/phpstan.neon`) | 0 | **0 errors** |
| `node --test Tests/JavaScript/` | 40 | **48 pass**: + `overview-state.test.mjs` (7: URL read/write round trip with `site`/`token` kept, counts and offered filters, search × filter, sorting and its directions, usual folder, mail defaults from both shapes), + address check in `settings.test.mjs` |
| `Tests/Browser/interface.browser.mjs` (harness, axe WCAG 2.2 A/AA) | 6 | **10 pass** (second round: + "at every module width the five row actions are whole and nothing scrolls sideways" (1360/1100/860/640), + "rules and Jev stand on one line, and rows … are equally high", the app test checks release on `pagehide` and renew on `pageshow`, the mail-defaults tests check the administrator and editor wording and `hyphens: manual`). First round: overview rewritten (every row action by its accessible name and title, icon identifiers, hidden overlay, Show/Duplicate events, rename focus back to the button, New form from a stand-in DocHeader button with focus return, delete dialog); new "filter, search and sorting … live in the address" (counts, `aria-pressed`, `aria-sort`, reload keeps the state, no-match callout, narrow fold without sideways scroll); new "mail defaults, set and missing, for administrators and editors" (check while typing, server field error, Escape, save, callout, editor view, dark scheme); editor test: Undo by name, `actions-drag`, Delivery band (missing → set in place → Saved; editor without button); app test: Save/Undo/Redo through DocHeader buttons, no second Save in the body |
| Backend journey `Build/e2e.sh` | 1 | **1 pass** (31.6–49.7 s without screenshots, 103.5 s with; second round adds the two-session lock check around Close and the four body widths with lab data): mail defaults set as admin on the overview (invalid address marked while typing, saved, "Saved" announced, still on the overview, server refuses `forms@` with the field named) → New form from the DocHeader → field and rule → DocHeader Save → Delivery shows the new defaults → preview: rule works → Close → Rename, Hide (overlay), Show, Duplicate, Delete ×2 via `getByRole(…, { name: 'Delete “…”' })` → mail defaults restored, `config/sites/desiderio/settings.yaml` byte-identical to before (asserted) |
| Lab unit suite `Build/UnitTests.xml` | 444 | **475 OK** (other workers added 31 tests meanwhile) |
| `composer validate --strict …` | valid | lab valid, package valid |

The one-run admin `powermail-studio-e2e` was created and removed by `e2e.sh` in every run (uids 88, 89, 101,
103, 107); `SELECT COUNT(*) FROM be_users WHERE username LIKE '%studio-e2e%'` → 0. No password was printed,
logged or passed as an argument.

## 6. Screenshots (`img-powermail-studio/`)

Taken by the journey (`SCREENSHOTS=…`), window 1600 or 1100 wide, the module body ~300 px narrower.

| File | What |
|---|---|
| `overview-set-1600-light.png`, `-dark`, `overview-set-1100-light.png`, `-dark` | mail defaults set (window widths; 1100 window ≈ 812 px body: Pages and fields, Used on and Changed folded) |
| `overview-set-860-light.png`, `overview-set-640-light.png` | **module body** 860 and 640 px wide (the backend's sidebar collapses at the 640 case's window); at 640 the button groups stack |
| `overview-missing-1600-light.png`, `-dark`, `overview-missing-1100-light.png`, `-dark` | warning callout, administrator wording ("… Set them here.") with "Set mail defaults" |
| `overview-start.png` | the overview as the lab has it (defaults missing) |
| `new-form.png` | the new-form panel under the heading, above the band |
| `editor-build.png`, `logic.png`, `editor-delivery.png` | editor with DocHeader Close/Save/Undo/Redo; Delivery with the band |
| `settings.png` | settings view, Save in the DocHeader, "Edit in Site Management" on the right |
| `frontend-shown.png` | the rule working in the preview |

## 7. Deviations from the design, with reasons

1. **Alias icon names** replaced by the canonical icons they point to (table in 2). Same pictures.
2. **The search field has no extra icon element**: TYPO3 14.3 draws `actions-search` inside every
   `.form-control[type=search]`; a second one was redundant.
3. **The new-form panel sits under the `<h1>`**, not above it: the heading stays the first thing in the body
   for screen readers; visually it is still directly under the DocHeader and above the band.
4. **The mail band requires both addresses** (as the settings view does), while the **server accepts an empty
   address** as "not set". Without that, the journey (and an admin) could not put a site back to "no
   defaults" — and missing defaults is a state the design shows explicitly.
5. **No new endpoint**: the band uses `settings_save` with four keys; validation was added to that endpoint for
   every caller.
6. **`SettingsFile`** (line-preserving writer) is new and not in the design. Without it, every save from the
   band would rewrite the lab's commented `settings.yaml` (the core writer drops comments and turns dotted keys
   into a tree).
7. **Rule/error flags in the outline** became core icons; the logic view's problem letters stayed text.
8. **"Hide/Show" sits in the second group** with Delete, as designed; the Edit button of a row is a link
   (`<a class="btn">`), so screen readers announce it as a link ("Edit “…”, link").
9. **Labels for the module stay English** (German was out of scope); the new strings have no German target.
10. **Mails column**: the date of the last mail stands before the count on the same line (design: "the
    number … and the date of the last one, muted"), so rows keep one height.
11. **Lock renewal** uses two small endpoints (`renew`, `release`) rather than the record-locking API of
    FormEngine, because the editor holds one refreshed row (deviation 12 of WP4).
12. **Fold thresholds** are measured on the module body (container queries), not on the window: 1240, 1020,
    820 and 700 px.

## 8. Proposed changelog text (lab `CHANGELOG.md`, not edited)

```markdown
### Powermail Studio — 2026-12-05

- Form Studio is now **Powermail Studio**: package `webconsulting/powermail-studio`, extension
  `powermail_studio`, module Content → Powermail Studio (`/typo3/module/content/powermail-studio`),
  site settings `powermailStudio.*`, set `webconsulting/powermail-studio`. Nothing keeps the old names;
  the lab's site settings, Composer files and the remembered site in `be_users.uc` were moved by hand.
- The overview uses TYPO3's own frame: New form, Settings, reload and shortcut in the DocHeader; one
  heading; search, a filter with counts and sorting kept in the address; a compact table whose row actions
  are TYPO3 icon buttons with names (Edit, Rename, Duplicate, Hide/Show, Delete). Only core icons.
- Mail defaults (sender and receiver of every form that sets none) are shown on the overview and the
  editor's Delivery tab and can be set there by administrators; the server now checks addresses, header
  lines and pages, and writes `settings.yaml` without losing its comments.
- The editor's Close, Save, Undo and Redo moved to the DocHeader.
- Leaving the editor (Close, back, another module, closing the tab) releases the form's lock, and an
  open editor keeps it fresh, so the overview's "… is editing" means someone has the form open now.
- In a narrow module the overview folds columns under the form's name instead of hiding its row
  actions.
- A form's parts are called "form pages" ("Formularseiten") and never just "pages"; the editor shows each
  as a block with its number, heading and fields, explains in two sentences how Powermail shows them, and
  lists the pages of the site that show a form as links (page module, frontend), with their path.
- Saved site settings are no longer read back stale while other requests rebuild the site configuration,
  and a settings save no longer flushes TYPO3's whole core cache.
- The module menu uses TYPO3's `module-taskcenter` icon.
```

## 9. Open points for the owner

1. **`ReseedHistorySwitch.php:26`** in `site_package` still says "Form Studio" in a comment — another
   worker's area; change it with their next commit, or leave it as history.
2. **German labels**: done in the third round (257 interface words, then 274; every label file loaded by the core in a test).
3. **Locks shown in the overview**: done in the second round (section 0). The two old locks on forms 07 and
   10 expire on their own.
4. **`SettingsFile` vs. Site Management**: once someone saves the site in Site Management → Settings, TYPO3
   rewrites the file as a tree without comments; the module then falls back to the core writer too. Worth a
   line in the lab docs.
5. Rows flagged `deleted=1` by this work (journeys and the leftover form 2203 of the first, failed rename run,
   deleted through the module's endpoint) are for `ddev lab-db-cleanup --execute --step=deleted`.
6. The repository `github.com/dirnbauer/typo3-powermail-studio` and the directory rename
   `packages/webcon_forms` → `packages/powermail_studio` wait for the first push, as planned; the CI question
   of WP4 §8.1 (path repository in CI) is unchanged.
7. **Cold bootstrap with the admin panel (fourth round).** After a full flush of the `core` cache, the first
   request of a logged-in administrator can fail in `TcaSchemaFactory::rebuild()` with EXT:form's
   `FormPersistenceManager` receiving the admin panel's event dispatcher (`sys_log` 18:38). Powermail Studio no
   longer causes such flushes; any other full flush (cache:flush, the core's settings writer, other workers)
   can still hit it. Worth a look outside this module (admin panel + EXT:form on TYPO3 14.3.12).
8. **German language titles**: "Used on" shows a language's title as the site configuration names it
   ("German", "Chinese (Simplified)"), also for a German user.
9. **Mail link**: Powermail's list filters by the form's default-language uid; mails of a translated form
   (own uid) are counted in "12 mails received" but not shown by that filter.
