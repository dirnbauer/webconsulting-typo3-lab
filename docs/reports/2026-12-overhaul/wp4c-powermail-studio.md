# WP4c — Form Studio becomes Powermail Studio (2026-12-05)

Implementation of `docs/plans/2026-12-05-powermail-studio.md` by the implementation thread (Opus 5.5).
Nothing is committed; `packages/webcon_forms` (its own repository, branch `main`) and the lab
(`overhaul/2026-12`) carry the changes as working-tree changes for the planning thread to review.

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
```

## 9. Open points for the owner

1. **`ReseedHistorySwitch.php:26`** in `site_package` still says "Form Studio" in a comment — another
   worker's area; change it with their next commit, or leave it as history.
2. **German labels** for the new strings (band, tools, DocHeader buttons, server messages) are missing.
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
