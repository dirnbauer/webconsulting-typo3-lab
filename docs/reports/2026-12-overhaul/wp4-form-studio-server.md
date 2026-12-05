# WP4 — Form Studio, server side (`webcon_forms`)

Written 2026-12-04 by the implementation thread (Opus 5.5) against
`docs/plans/2026-12-04-form-studio-spec.md` (the contract) and section 7 of
`docs/plans/2026-12-04-installation-overhaul-concept.md`. Nothing is committed; `packages/webcon_forms`
is its own Git repository (`git init`, no commit).

## 1. What exists

| Part | Where | State |
|---|---|---|
| Composer package `webconsulting/webcon-forms`, extension key `webcon_forms` | `packages/webcon_forms/composer.json` | TYPO3 ^14.3, PHP ^8.4, requires `in2code/powermail`, suggests powermail_cond, webcon-jev, desiderio. Registered in the lab as a path repository (`^0.1`), symlinked into `vendor/`. |
| Module **Content → Forms** | `Configuration/Backend/Modules.php`, `Classes/Backend/Controller/ModuleController.php`, `Resources/Private/Templates/Module/Shell.fluid.html` | access `user`, live workspace, no page tree, routes `_default` (overview), `edit` (`form`), `settings`; icon `webcon-forms-module`. Renders only `<webcon-forms-app view site form urls links>` with `app.js` and `forms.css`. DocHeader: site menu (sites with the set or a forms folder, inside the user's mounts; last one remembered in the user's `uc`), "All forms" back button in the editor, "Edit in Site Management" for admins. |
| Import map | `Configuration/JavaScriptModules.php` | `@webconsulting/webcon-forms/` → `Resources/Public/JavaScript/`, dependencies `core`, `backend` (for `lit`). |
| Ten AJAX endpoints | `Configuration/Backend/AjaxRoutes.php`, `Classes/Backend/Controller/ApiController.php` | all `inheritAccessFromModule`; workspace, existence, table and page permissions and the record lock checked in every write. |
| Site set `webconsulting/webcon-forms` | `Configuration/Sets/WebconForms/` | 12 settings (`webconForms.*`, spec 5 plus `preview.typeNum`, `preview.template`), labels EN + DE (XLIFF 2.0). `setup.typoscript` maps sender, receiver, subject, mail folder and confirmation page into `plugin.tx_powermail.settings.setup`, each only when it has a value; the preview page type. |
| Read side | `Classes/Domain/{MetaProvider,FormReader,FormRepository,FieldMapper,RuleMapper,RuleTitle,TemplateProvider}.php` | live TCA → `meta`; records → `FormDocument` with usage (all `powermail_pi1` plugins, including those naming a translation), mail counts, languages with "complete", lock, `hash`. |
| Write side | `Classes/Domain/{FormWriter,FormValidator}.php` | see section 3. |
| Preview | `Classes/Http/PreviewGuard.php`, `Classes/Preview/{PreviewToken,PreviewUrl,PreviewRenderer}.php` | signed, 30 min, bound to form and backend user; 403 without; `noindex`, `no-store`, page cache off. |
| CLI | `webcon-forms:setup-storage --site=<id> [--title] [--write-setting]` | repeatable. |
| Lab | `config/sites/desiderio/config.yaml` (set added), `settings.yaml` (`webconForms.storagePid: 10608`, preview template = Desiderio's `ElementPreview.fluid.html`) | folder **10608 "Forms"** below root 505, created by the command through DataHandler. The 11 existing forms stay on 712 and are listed with their location. |
| Docs | `README.md`, `Documentation/Index.md` | permissions, locks, where rule records go, translations, preview. |

Run of the command in the lab:

```
$ vendor/bin/typo3 webcon-forms:setup-storage --site=desiderio
Created the folder 10608 "Forms" below the root page 505.
Add to config/sites/desiderio/settings.yaml:  webconForms.storagePid: 10608
 [WARNING] The site "desiderio" does not use the set webconsulting/webcon-forms yet; add it to its dependencies.
# after adding set and setting by hand (to keep the YAML comments):
The site "desiderio" already stores forms in page 10608 "Forms"; nothing created.
webconForms.storagePid is 10608 already.
```

## 2. Endpoints, with real answers from the lab

Logged in as a backend admin, `site=desiderio`. Excerpts, shortened with `…`.

**`webcon_forms_list`** `GET ?site=desiderio` → 200

```json
{"site":{"identifier":"desiderio","title":"Desiderio"},
 "settings":{"storagePid":10608,"mailStoragePid":0,"sender":{"name":"","email":""},"receiver":{"email":"","subject":""},"confirmationPage":0,
             "newForm":{"spamProtection":true,"privacyCheckbox":false,"privacyPage":0},"setActive":true,"titles":{"10608":"Forms"}},
 "forms":[{"uid":2065,"pid":712,"title":"Powermail 07: Smart contact routing","hidden":false,…,
   "usage":[{"page":10588,"pageTitle":"Powermail 07: Smart contact routing","content":206965,"language":0,"hidden":false},
            {"page":10588,"pageTitle":"Powermail 07: Intelligente Kontaktweiterleitung","content":206966,"language":1,"hidden":false},…],
   "mails":{"count":0,"last":0},
   "languages":[{"id":1,"title":"German","form":2066,"complete":true},{"id":2,"title":"Chinese (Simplified)","form":2081,"complete":true},{"id":3,"title":"Hungarian","form":2092,"complete":true}],
   "lockedBy":null,"pages":1,"fields":6,"rules":0,"jev":true,"location":{"pid":712,"title":"Powermail Lab"}}, …10 more],
 "templates":[{"key":"empty","title":"Empty form","description":"One page with a send button.","pages":1,"fields":1},{"key":"contact",…},…6 Desiderio templates],
 "permissions":{"create":true,"edit":true,"delete":true,"settings":true}}
```

**`webcon_forms_get`** `GET ?form=2067` → 200 (all 11 lab forms load; all 11 validate without a problem)

```json
{"version":1,"hash":"4f90336d8027c59583547ea86756dac227fcea5d",
 "form":{"uid":2067,"pid":712,"title":"Powermail 08: Support triage",…},
 "rules":[{"id":"rule-463","uid":463,"title":"Ask for reproduction steps only for a bug report","action":"show",
           "target":{"kind":"field","id":"field-19010"},"match":"all",
           "when":[{"id":"when-495","uid":495,"source":{"kind":"jev","decision":423,"question":"is_bug"},"operator":"jevLikelihoodAbove","value":"0.6","compareField":null}]},
          {"id":"rule-464",…,"when":[{…,"source":{"kind":"jev","decision":423,"question":"severity"},"operator":"jevScoreAtLeast","value":"2",…}]}],
 "delivery":{"routing":{"decision":423,"question":"queue"}},
 "meta":{"fieldTypes":[{"type":"input","label":"Textfield (Input)","icon":"form-text","group":"input",
            "properties":["label","senderEmail","senderName","required","requiredText","validation","validationValue","prefill","placeholder","autocomplete","css","description"],
            "canBeSource":true,"canBeTarget":true},…],
         "operators":[…16, e.g. {"key":"jevChoiceIs","ops":100,"needs":"option","group":"jev","label":"with"}],
         "jev":{"available":true,"decisions":[{"uid":421,"title":"Contact form: which department","threshold":0.6,
            "questions":[{"id":"department","label":"Department","type":"choice","options":[{"id":"sales","label":"Sales"},…]}]},…]},
         "conditions":{"available":true,"loopLimit":100},"defaults":{…},
         "preview":{"url":"https://webconsulting-typo3-lab.ddev.site/?type=1764901&webcon_forms_form=2067&webcon_forms_token=1796405564.33bf…&cHash=…"},
         "permissions":{"edit":true,"delete":true,"rules":true}}}
```

`GET ?form=999999` → 404 `{"error":{"code":"notFound","message":"This form does not exist (any more).","field":"form"}}`

**`webcon_forms_create`** `POST {"site":"desiderio","title":"Report probe","template":"callback"}` → 200, a full
`FormDocument`; uid 2105 on pid 10608 with the markers `name, phone, email, preferred_time, reason, friendlycaptcha, submit`.

**`webcon_forms_rename`** `POST {"form":2105,"title":"Report probe renamed"}` → 200 `FormSummary`
`{"uid":2105,"pid":10608,"title":"Report probe renamed",…,"pages":1,"fields":7,"rules":0,"jev":false,"location":{"pid":10608,"title":"Forms"}}`

**`webcon_forms_save`** with the `baseHash` of the document loaded before the rename → **409**
`{"error":{"code":"conflict","message":"Someone else changed this form in the meantime."},"document":{…"title":"Report probe renamed"…}}`;
with an empty title → **400** `{"error":{"code":"invalid",…},"problems":[{"code":"title.empty","severity":"error","message":"Give it a name.","at":{"kind":"form","id":"form"}}]}`;
with the current hash and one field removed → **200** `{"document":{…6 fields…},"messages":[]}`.

**`webcon_forms_validate`** → 200 `{"problems":[]}`.

**`webcon_forms_visibility`** `POST {"form":2105,"hidden":true}` → 200 `FormSummary` with `"hidden":true`.

**`webcon_forms_duplicate`** `POST {"form":2067,"title":"Copy of support triage"}` → 200, a `FormDocument` (uid 2106) with both Jev rules pointing at the copy's fields.

**`webcon_forms_delete`** `POST {"form":2067,"confirmUsage":false}` → **409**
`{"error":{"code":"inUse","message":"Pages still show this form."},"usage":[{"page":10590,"pageTitle":"Powermail 08: Support triage","content":206969,"language":0,"hidden":false},…4 plugins]}`;
`POST {"form":2105,"confirmUsage":true}` → 200 `{"deleted":true,"form":2105}`.

**423** (lock held by someone else): covered by `ApiControllerTest::aFormLockedByAnotherUserIsNotChanged`
→ `{"error":{"code":"locked","message":"Editor Anna is editing this form at the moment."},"lockedBy":{"user":"Editor Anna"}}`.

**`webcon_forms_settings_save`** `POST {"site":…,"settings":{…nested as list returns it…}}` → `{"settings":{…,"titles":{…}}}`;
admins only (see 5). Covered by `ApiControllerTest::settingsAreSavedIntoTheSiteSettings`; not called against the lab's
`desiderio` site, because TYPO3's site writer would drop the comments of its `settings.yaml`.

**Preview**: the URL above → 200, `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store, private`, the form with
Desiderio's CSS; a wrong token → 403; the right URL without a backend session → 403.

## 3. How a save works

One `FormDocument` → one DataHandler data map and command map: form, pages, fields (order through the inline
`pages`/`fields` lists, moves by listing a field under its new page), condition container (created with the first
rule, deleted with the last), conditions and rules; removed pages, fields, conditions and rules deleted. `extra`
columns are written back (only columns of the field table that the document does not map; `uid`, `pid`,
language and versioning columns are never taken from `extra`). Markers: kept as the document has them; an empty
marker is made from the label with the interface's own algorithm (`FormWriter::markerFromLabel()`, tested
against the same cases); Powermail's marker hook leaves them alone.

A second pass runs only when needed: (a) rules referring to fields/pages created in the same save — powermail_cond
keeps those references in plain `select` columns without `foreign_table`, which DataHandler does not resolve from
`NEW…` ids; (b) forms with translations (below).

**Translations: done, not refused.** After the save, per language, the list module's inline
`inlineLocalizeSynchronize` / `synchronize` runs on the form (`pages`) and on every page (`fields`): new pages and
fields are localized (with the core's "[Translate to …:]" prefix, as in the list module), translations of removed
records are deleted, translations follow the new order. A field moved to another page keeps its translation: it is
moved to the translated target page first, so the synchronization keeps it. Covered by
`FormWriterTest::translationsFollowAddedMovedAndRemovedFields` (adds, moves across pages, removes a field and adds a
page on a form with a German translation, then checks every translated record).

## 4. Tests and gates (real numbers, 2026-12-04)

| Gate | Result |
|---|---|
| Unit, `vendor/bin/phpunit -c packages/webcon_forms/Build/phpunit/UnitTests.xml` | **98 tests, 297 assertions, OK**: RuleMapper round trip for all 16 operators × both target kinds (32) plus column checks (32), FormValidator one test per code (13 codes) + clean document, MetaProvider (7), FieldMapper and markers (9) |
| Functional, `…/FunctionalTests.xml` (testing-framework 9.7, SQLite, real Powermail 14.3.0 + powermail_cond 14.0.1 TCA) | **22 tests, 183 assertions, OK**; 5 deprecations, all Powermail's own (`ext_emconf.php`, `addPiFlexFormValue`, `ext_tables.php`, `searchFields`) |
| PHPStan level 8 (the lab's), `-c packages/webcon_forms/Build/phpstan.neon`, Classes + Configuration + Tests | **0 errors** |
| Backend end to end, `node --test packages/webcon_forms/Tests/Acceptance/backend.e2e.mjs` | **1/1 pass** (8.2 s): log in → overview → create "Contact form" template → add "Company name" (Textfield) and move it above the send button → "Show only when …" → Topic is Sales → save → `get` confirms field and rule → preview: hidden, shown after choosing Sales, hidden again after Support → rename → delete; the lab ends with its 11 forms |
| Interface unit tests, `node --test packages/webcon_forms/Tests/JavaScript/` | **37/37 pass** (untouched) |
| Interface browser test, `node --test packages/webcon_forms/Tests/Browser/interface.browser.mjs` | **6/6 pass** (untouched) |
| Lab unit suite, `vendor/bin/phpunit -c Build/UnitTests.xml` | **431 tests, 1 failure** — the known `AddressIconTest` |
| Powermail Playwright specs, `playwright test Tests/E2E/powermail.spec.js` | **4/4 pass** (desktop and mobile) |
| `composer validate --strict` | lab: valid; package: valid |
| `Build/Scripts/lab-link.sh --status` (in the container) | desiderio, skillflow, webcon-templates linked to `packages/…` |

Functional tests: `FormReaderTest` (every form of the fixture loads; a form reads as the contract says, incl.
translation usage and languages; the hash changes only with the records; summary), `FormWriterTest` (create from the
empty and from Desiderio's contact template; add/reorder/remove fields; move fields between pages and add/remove
pages; add/change/remove rules with the container; delete a field a rule reads → rule stays, validator reports
`rule.source.missing`; translations; duplicate with rules; rules of a form on a standard page; moving an existing
container), `ApiControllerTest` (list; concurrent change → 409 with the current document, then a save with the new
hash; 400 with problems; delete in use → 409 with usage, then confirmed, everything incl. translation and rules
gone; 423; rename/visibility/duplicate/create/404; settings save), `SiteSetTest` (settings with a value reach
`plugin.tx_powermail.settings.setup`, an empty one does not; the preview type comes with the set).

Screenshots (`img-form-studio/`): `overview.png`, `editor.png` (after save, the new field selected, its rule in the
inspector), `logic.png` (the rule as a sentence, before save), `frontend-shown.png`, `frontend-hidden.png`.

Database: snapshot **`pre-form-studio`** taken before the first write. Tests in the lab created and deleted their own
forms (uids 2097–2106 are soft-deleted records now); the 11 existing forms were only read.

## 5. Deviations from the spec, with reasons

1. **Two DataHandler passes, not one, when needed** (section 3): references to records created in the same save and
   the translation synchronization cannot be expressed in one data map.
2. **`ext_emconf.php` dropped**: TYPO3 14.3 deprecates it (deprecation #108345); `composer.json` declares `version` and
   `extra.typo3/cms.Package.providesPackages` instead, which makes the package "composer only capable".
3. **Duplicate writes the form's document as a new form** (default language, pages, fields incl. `extra`, rules),
   instead of DataHandler's `copy`: `copy` also copies translations and fails whenever the folder has no translation
   for their language (the new "Forms" folder has none — tested). Translations of the original are not copied;
   the list module can localize the copy. A Jev *choice* rule's own likelihood threshold (not part of the document)
   starts at the column default 0.6 in the copy.
4. **Rule records of forms on standard pages go to the forms folder.** powermail_cond's tables lack
   `ignorePageTypeRestriction`, so DataHandler (and the list module) refuses new condition records on a standard page —
   the lab's folder 712 is doktype 1. The writer stores them in `webconForms.storagePid` and moves an existing container
   (with its conditions and rules) there; without such a folder it refuses with a message before writing. This came
   up in the lab: the first duplicate of a Jev form was half-written (form without rules) before this check existed;
   the two half-copies were deleted.
5. **Jev rule `start_field`**: powermail_cond evaluates a rule only for a start field of the form, so a Jev rule keeps
   the field it had; a new one gets the first textarea (else the first input, else the first field).
6. **Rule titles**: an empty `title` is stored as the sentence ("Show Phone when Call me back is yes"), so the list
   module shows something readable; reading back, a title equal to the sentence is reported as `""`.
7. **Unknown operators** (an `ops` value outside 0–9/100–105) are read as `"ops:<n>"` and written back unchanged.
8. **`FormSummary.location`** (`{pid,title}`) and **`list.permissions.settings`**, **`settings.setActive`** are additions.
   `settings.titles` is sent as `settings.js` expects.
9. **Settings save is admin-only**: it writes `config/sites/<site>/settings.yaml` (the core's site settings editor is
   admin territory too). The core's writer drops comments in that file.
10. **Preview parameters** are `webcon_forms_form` / `webcon_forms_token` (with a cHash), not `form` / `token`.
    The preview copies `page.include*`, `shortcutIcon`, `bodyTagCObject` and powermail_cond's `page.3132` (its rule
    endpoint) and renders the Fluid template `webconForms.preview.template`. It is view-only: Powermail's form action
    points at the normal page type.
11. **Module label** stays "Forms"; the lab already has a "Forms" entry (core Form module group) further down the menu.
12. **Locks**: `get` locks the form for the current user (one refreshed row, FormEngine adds a row per opening); delete
    releases it. There is no "close" moment, so the lock lives until it is two hours old, as in the core.
13. **`canBeSource`** follows powermail_cond's own list (`input,textarea,select,radio,check`), so date and hidden fields
    are not offered as sources (the fixture had them `true`).

## 6. What the interface may want to change (proposals, not patched)

- The sketch in the editor draws `friendlycaptcha` (a type added by page TSconfig, `properties: ["label"]`) as a text
  input (see `editor.png`). Proposal: draw types it does not know as a neutral block with their label.
- `usage` has one entry per plugin, so a form shown in four languages on one page lists that page four times in the
  overview (see `overview.png`). Proposal: group by `page`, show languages as a count or flags.
- The settings view has no read-only state; a non-admin gets a 403 on save. Proposal: read `list.permissions.settings`.
- `meta.preview.url` exists now; the editor's centre column can embed it next to the sketch (spec 4).
- When `save` answers 400 with `writeFailed` (DataHandler refused), the message names DataHandler's log lines; the
  interface shows `error.message`, which is fine, but they are technical.

## 7. Not done

- "Try it" with unsaved rules (excluded by the task).
- Linking the privacy checkbox to `newForm.privacyPage`: the setting is stored and the checkbox is added, but the
  option label is plain text; a link needs a template decision (Powermail escapes option labels).
- Rolling back a half-written save: DataHandler has no transaction; known causes are checked before writing (unknown
  records, rules without a place to go, validator errors), anything else DataHandler refuses is reported as `writeFailed`.
- Workspaces (live only, as specified), editing translation texts, import/export, creating Jev decisions.

## 8. Needs the owner's decision

1. **CI and distribution.** `packages/*/` is git-ignored, so the lab's path repository for `packages/webcon_forms` does
   not exist in a CI checkout or the image build, and `webconsulting/webcon-forms` requires `in2code/powermail`, which
   `Build/Scripts/ci-drop-private-packages.php` refuses ("Other locked packages require the private packages").
   **Do not commit the lab's `composer.json`/`composer.lock` changes** until it is decided whether the package is
   un-ignored like `site_package` (and added to the CI drop list) or published as its own repository.
2. `typo3/testing-framework ^9.2` was added to the lab's `require-dev` for the functional tests (locked 9.7.0).
3. Settings save admin-only, or for every module user?
4. A temporary admin **`webcon-forms-e2e`** (be_users 78) was created for the Playwright proof (the lab had no
   documented E2E backend user); it is now disabled. Re-enable it, or delete it.
5. Should powermail_cond's tables get `ignorePageTypeRestriction` (one more patch), so rules can stay next to forms on
   standard pages, instead of deviation 4?

## 9. Addendum by the planning thread (2026-12-04, after the server was done)

What the interface took from section 6, and what was checked afterwards in the lab's real backend
(`https://webconsulting-typo3-lab.ddev.site/typo3`, user `webcon-forms-e2e`, enabled for the check and disabled again).

| Proposal | Now |
|---|---|
| Unknown field types in the sketch | drawn as a neutral block with their label ("Spam protection appears here" for `friendlycaptcha`) |
| One usage entry per plugin | `pagesOf` groups by page and counts languages; `placesOf` names pages that share a title once. The lab's "Appointment request" reads "Element Library (4 pages), Powermail 04: Appointment request (4 languages)" |
| Settings without a read-only state | `<webcon-forms-settings readonly>` when `list.permissions.settings` is `false` |
| Embed `meta.preview.url` | Sketch \| Preview switch above the middle column, "Open in a new tab". The preview address does not change with a save, so the editor loads the frame again when a save is answered (found while reading the code again; the browser test fails without it) |
| Technical `writeFailed` messages | unchanged |

Also changed: a form that is not kept in the forms folder says where it is ("in Powermail Lab"), and the module is
called **Form Studio** / "Formular-Studio" because TYPO3's own "Forms" module sits in the same group.

Checked in the real backend, with a form created from the contact template and deleted afterwards:

| Check | Result |
|---|---|
| Overview lists the lab's forms | 11, all "in Powermail Lab" |
| A help text set in the inspector, saved | rendered in the preview under the field as `#powermail_field_description_phone`: "Include the country code, for example +43." |
| The control refers to it | `aria-describedby="powermail_field_description_phone"`; a field without help text has no `aria-describedby`; the label has no `title` any more |
| Settings view | forms folder 10608, shown with its title "Forms" |
| JavaScript errors in the module | none |
| `Tests/Acceptance/backend.e2e.mjs` after the interface changes | 1/1 passing (three runs, the last on the final state) |
| `Tests/JavaScript/` | 39/39 at that point, 40/40 at the end |
| `Tests/Browser/interface.browser.mjs` | 6/6, axe WCAG 2.2 A/AA without findings |

### The way to Jev's decisions

The concept promised a way from the rules to the decisions they ask, and the spec cut the embedded panel down to
a link; neither existed. Added:

- Server (6 lines in `ModuleController::render`, by the planning thread because the interface needed them):
  `links.jevDecisions` and `links.jevDecision` when `ModuleProvider::accessGranted('webcon_jev_decisions', $user)`.
  PHPStan level 8: 0 errors; unit suite 98/98.
- Interface: `rules.jevUse()`, the block "What this form asks Jev" under the rules, "Open this decision" in the
  routing box, `.wf-anchor` for links that lead out of the form.

Checked in the real backend on "Powermail 10: Project enquiry that branches":

| Check | Result |
|---|---|
| Rules read as sentences | "Show Tender or reference number when Jev Project enquiry: size, fit and formality: Size is answered with Large" (and two more) |
| Block under the rules | "Project enquiry: size, fit and formality: 3 rules, chooses the receiver", New decision, All decisions |
| Its link | `/typo3/module/webcon-jev/decisions/edit?decision=427`: Jev's editor opens in the module frame with that decision |
| Delivery with an empty site sender | "Not set" twice instead of "<>", a note, "Open the settings" reaches `/typo3/module/content/forms/settings?site=desiderio` |
| Light and dark scheme | looked at, `logic-jev-light.png`, `logic-jev-dark.png`, `delivery-jev-light.png` |

Final numbers after these changes: `Tests/JavaScript/` 40/40, `Tests/Browser/interface.browser.mjs` 6/6 (axe
without findings, incl. the Jev block, routing and the preview), `backend.e2e.mjs` 1/1.

Screenshots: `~/lab-backups/2026-12-04/screens/backend/` (`overview-real.png`, `editor-preview-real.png`,
`preview-help-text.png`, `settings-real.png`, `logic-jev-*.png`, `delivery-jev-light.png`,
`jev-decision-from-form-studio.png`).

Left over in the database: the forms the checks created are soft-deleted rows in folder 10608 (11 at the time of
writing). `ddev lab-db-cleanup --execute --step=deleted` removes them.
