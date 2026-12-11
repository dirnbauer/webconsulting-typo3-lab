# Form Studio (`webcon_forms`): specification for the first version

> **Now called Powermail Studio** (2026-12-05, `docs/plans/2026-12-05-powermail-studio.md`): Composer
> package `webconsulting/powermail-studio`, extension key `powermail_studio`, namespace
> `Webconsulting\PowermailStudio`, module `/module/content/powermail-studio`, AJAX routes
> `powermail_studio_*`, site settings `powermailStudio.*`, elements `<powermail-studio-*>`. The names below
> are the ones of this specification's time; the contract itself stays in force.

Written 2026-12-04 by the planning thread (Fable 5.2). It makes section 7 of
`docs/plans/2026-12-04-installation-overhaul-concept.md` buildable: one data contract, two owners.

- **Fable** owns what editors see: `Resources/Public/JavaScript/**`, `Resources/Public/Css/**`,
  `Resources/Private/Templates/**`, the labels' wording.
- **Opus** owns everything behind the contract: `Classes/**`, `Configuration/**`, `Tests/**` (PHP),
  `composer.json`, `ext_emconf.php`, documentation.
- The contract in section 3 is the seam. Either side changes it only by editing this file first.

Nothing here is implemented.

## 1. Scope of version 1

In: overview (list, create from template, rename, duplicate, hide, delete with usage check), editor (pages and
fields, reorder, inspector, live preview), logic (sentence builder on powermail_cond, with Jev operators when
webcon_jev is loaded), delivery (receiver, sender, Jev routing), settings per site.

Not in version 1, and said so in the module: workspaces (live only), editing translations (a link opens the
record in the list module), import and export, creating Jev decisions (a link opens Admin → Jev decisions).

## 2. Ground rules

1. A form stays an ordinary Powermail form. Form Studio adds no table and no column for forms, pages, fields,
   conditions or rules. Everything it writes, the list module can open, and the other way round.
2. Every write is one DataHandler call (`process_datamap` and `process_cmdmap`), so permissions, history,
   record locks, the reference index and translation handling behave as in the list module.
3. The backend user needs module access and write permission on the storage folder and on the tables. What a
   user may not do is not offered; the API still checks every request.
4. Site settings are the only configuration: `settings.definitions.yaml` of the set `webconsulting/webcon-forms`.
5. Lit elements as ES modules, no build step, TYPO3's own modal, notification, icon and AJAX modules, the
   backend's CSS variables. Light and dark by the backend's scheme.

## 3. The contract

### 3.1 Endpoints (AJAX routes, JSON, backend session, CSRF by route token)

| Route | Method | In | Out |
|---|---|---|---|
| `webcon_forms_list` | GET | `site` | `{ site, settings, forms: FormSummary[], templates: Template[], permissions }` |
| `webcon_forms_get` | GET | `form` (uid) | `FormDocument` |
| `webcon_forms_save` | POST | `FormDocument` (body), `baseHash` | `{ document: FormDocument, messages }` or 409 with the current document |
| `webcon_forms_create` | POST | `{ site, title, template }` | `FormDocument` |
| `webcon_forms_duplicate` | POST | `{ form, title }` | `FormDocument` |
| `webcon_forms_rename` | POST | `{ form, title }` | `FormSummary` |
| `webcon_forms_visibility` | POST | `{ form, hidden }` | `FormSummary` |
| `webcon_forms_delete` | POST | `{ form, confirmUsage }` | `{ deleted }` or 409 with `usage` when used and not confirmed |
| `webcon_forms_validate` | POST | `FormDocument` | `{ problems: Problem[] }` (no write) |
| `webcon_forms_settings_save` | POST | `{ site, settings }` | `{ settings }` |

Errors are `{ error: { code, message, field? } }` with HTTP 400 (invalid), 403 (not allowed), 404, 409
(changed by someone else, or in use), 423 (record locked by another user, with `lockedBy`).

`baseHash` is the `hash` of the document the editor loaded. The server recomputes it from the records before
writing; a difference means someone changed the form in between, and nothing is written.

### 3.2 `FormDocument`

```jsonc
{
  "version": 1,
  "hash": "sha1 of the records this document was built from",
  "form": {
    "uid": 1484,                    // 0 for a form not saved yet
    "pid": 712,
    "title": "Support triage",
    "hidden": false,
    "note": "",
    "css": "",
    "changed": 1764839000,          // unix time
    "usage": [ { "page": 715, "pageTitle": "Support triage", "content": 9001, "language": 0, "hidden": false } ],
    "mails": { "count": 12, "last": 1764830000 },
    "languages": [ { "id": 1, "title": "Deutsch", "form": 1501, "complete": true } ],
    "lockedBy": null
  },
  "pages": [
    {
      "id": "page-3001",            // stable client id; "new-…" for records not saved yet
      "uid": 3001,
      "title": "Your request",
      "css": "",
      "fields": [
        {
          "id": "field-9001",
          "uid": 9001,
          "type": "select",         // a key of meta.fieldTypes
          "label": "Topic",
          "marker": "topic",        // generated from the label unless markerLocked
          "markerLocked": false,
          "required": false,
          "requiredText": "",
          "validation": "",         // a key of meta.validations, "" for none
          "validationValue": "",
          "placeholder": "",
          "prefill": "",
          "description": "",
          "options": [ { "label": "Sales", "value": "sales", "selected": false } ],
          "multiple": false,
          "css": "",
          "text": "",               // for the types text, html, content
          "senderEmail": false,
          "senderName": false,
          "autocomplete": "",
          "extra": {}               // columns the interface does not know, kept and written back unchanged
        }
      ]
    }
  ],
  "rules": [
    {
      "id": "rule-77",
      "uid": 77,                    // uid of the condition record
      "title": "",                  // generated from the sentence when empty
      "action": "show",             // "show" | "hide"
      "target": { "kind": "field", "id": "field-9004" },   // kind: "field" | "page"
      "match": "all",               // "all" | "any"
      "when": [
        {
          "id": "when-201",
          "uid": 201,               // uid of the rule record
          "source": { "kind": "field", "id": "field-9001" },
          "operator": "is",         // a key of meta.operators
          "value": "sales",
          "compareField": null      // client id of a field, for the two "…FromField" operators
        },
        {
          "id": "when-202",
          "uid": 202,
          "source": { "kind": "jev", "decision": 291, "question": "urgency" },
          "operator": "jevChoiceIs",
          "value": "high"           // option id, or the threshold as a number for score and likelihood
        }
      ]
    }
  ],
  "delivery": {
    "routing": { "decision": 0, "question": "" }   // webcon_jev's two form columns; decision 0 = off
  },
  "meta": {
    "fieldTypes": [ { "type": "input", "label": "Text", "icon": "…", "group": "input", "properties": ["label", "required", "validation", "placeholder", "prefill", "description", "css", "autocomplete", "senderEmail", "senderName"], "canBeSource": true, "canBeTarget": true } ],
    "validations": [ { "key": "1", "label": "Email" } ],
    "operators": [ { "key": "is", "ops": 4, "needs": "value", "group": "value", "label": "is" } ],
    "jev": { "available": true, "decisions": [ { "uid": 291, "title": "Support triage", "threshold": 0.7, "questions": [ { "id": "urgency", "label": "Urgency", "type": "choice", "options": [ { "id": "high", "label": "High" } ] } ] } ] },
    "conditions": { "available": true, "loopLimit": 100 },
    "defaults": { "senderName": "Webconsulting", "senderEmail": "office@webconsulting.at", "receiverEmail": "office@webconsulting.at" },
    "preview": { "url": "https://…/?type=…&form=1484&token=…" },
    "permissions": { "edit": true, "delete": true, "rules": true }
  }
}
```

`meta` is read-only and comes from the live TCA and the installed extensions, so a newer Powermail with another
field type or operator needs no change in the interface. `meta.fieldTypes[].properties` is built from the
`showitem` of that type in `tx_powermail_domain_model_field`.

`FormSummary` is `form` of the document plus `pages`, `fields` and `rules` as counts and `jev` as a boolean.
`Template` is `{ key, title, description, pages, fields }`; the six definitions come from Desiderio's
`PowermailDemoFormDefinitions` when Desiderio is installed, and one empty template always exists.

### 3.3 Sentences and records

One rule of the document is one condition record with its rule records. The form has one condition container;
the writer creates it with the first rule and removes it with the last.

| Document | `tx_powermailcond_domain_model_condition` |
|---|---|
| `action: "show"` | `actions = 1` (un_hide: shown when the rules match, hidden otherwise) |
| `action: "hide"` | `actions = 0` |
| `target.kind: "field"` | `target_field = "<field uid>"` |
| `target.kind: "page"` | `target_field = "fieldset:<page uid>"` |
| `match: "all"` / `"any"` | `conjunction = "AND"` / `"OR"` |

| `operator` | `ops` | Needs | Sentence |
|---|---|---|---|
| `isSet` | 0 | – | is filled in |
| `isNotSet` | 1 | – | is empty |
| `contains` | 2 | value | contains |
| `containsNot` | 3 | value | does not contain |
| `is` | 4 | value | is |
| `isNot` | 5 | value | is not |
| `greaterThan` | 6 | number | is greater than |
| `lessThan` | 7 | number | is less than |
| `containsField` | 8 | field | contains the value of |
| `containsFieldNot` | 9 | field | does not contain the value of |
| `jevChoiceIs` | 100 | decision, question, option | Jev answers … with |
| `jevChoiceIsNot` | 101 | decision, question, option | Jev does not answer … with |
| `jevScoreAtLeast` | 102 | decision, question, number | Jev scores … at least |
| `jevScoreBelow` | 103 | decision, question, number | Jev scores … below |
| `jevLikelihoodAbove` | 104 | decision, question, number | Jev's likelihood for … is at least |
| `jevLikelihoodBelow` | 105 | decision, question, number | Jev's likelihood for … is below |

Rule columns: `start_field` = source field uid, `ops`, `cond_string` = value, `equal_field` = compare field
uid; for Jev operators `tx_webconjev_decision`, `tx_webconjev_question`, `tx_webconjev_expect` (option) or
`tx_webconjev_threshold` (number), and `start_field` as webcon_jev expects it. The mapping lives in one class
with a round-trip test: document → records → document gives the same document.

### 3.4 Problems

`webcon_forms_validate` and `save` return problems; `save` refuses on any with `severity: "error"`.

| Code | Severity | When |
|---|---|---|
| `title.empty` | error | form, page or field without a name |
| `marker.duplicate` | error | two fields with the same marker |
| `options.empty` | error | select, radio or check without options |
| `rule.target.missing` | error | the target was deleted |
| `rule.source.missing` | error | a source field was deleted |
| `rule.value.missing` | error | an operator needs a value and has none |
| `rule.self` | error | a rule reads the field it shows or hides |
| `rule.later` | warning | a rule on page 1 reads a field of a later page |
| `rule.conflict` | warning | two rules act on the same target with opposite actions |
| `rule.cycle` | error | rules that show or hide each other's sources in a circle (the loop limit would cut in) |
| `submit.missing` | warning | the last page has no submit field |
| `sender.missing` | warning | no field is marked as the sender's email address |
| `jev.unavailable` | error | a rule uses Jev and webcon_jev is not installed |

Each problem is `{ code, severity, message, at: { kind: "form" | "page" | "field" | "rule" | "when", id } }`.

## 4. Module

- `Configuration/Backend/Modules.php`: `webcon_forms` under `content`, access `user`, live workspace,
  icon `webcon-forms-module`; routes `_default` (overview), `edit` (`form`), `settings`.
- The controller renders a shell: DocHeader (site selector, back, save state) and one custom element per view,
  `<webcon-forms-overview>`, `<webcon-forms-editor>`, `<webcon-forms-settings>`, each given the AJAX route URLs
  and labels as attributes. No data in the HTML; the elements load it.
- Preview: a frontend page type that renders one form with the site's own templates and CSS, reachable only
  with a short-lived signed token, never indexed and never cached. "Try it" in the editor posts the unsaved
  rules to a preview-only endpoint; nothing is written.

## 5. Site settings (`webconForms.*`)

**Shape on the wire** (`settings` in the answer of `list`, the body and answer of `settings_save`; added
2026-12-04 with the settings view):

```jsonc
{
  "storagePid": 712, "mailStoragePid": 0, "confirmationPage": 0,
  "sender": { "name": "Webconsulting", "email": "office@webconsulting.at" },
  "receiver": { "email": "office@webconsulting.at", "subject": "Form submission" },
  "newForm": { "spamProtection": true, "privacyCheckbox": false, "privacyPage": 0 },
  "titles": { "712": "Forms" }   // read-only, optional: titles of the pages named above; never sent back
}
```

The interface fills in keys the server leaves out and shows a page's title next to its id when `titles` has
it. The server validates again: both addresses, `storagePid` an existing page the user may write to.

`storagePid` (forms), `mailStoragePid`, `sender.name`, `sender.email`, `receiver.email`, `receiver.subject`,
`confirmationPage`, `newForm.spamProtection` (bool), `newForm.privacyCheckbox` (bool),
`newForm.privacyPage`. The set's `setup.typoscript` maps sender, receiver and storage into
`plugin.tx_powermail.settings.setup`, below what a plugin's FlexForm sets, so existing forms keep their values.

## 6. Interface (Fable)

Files under `Resources/Public/JavaScript/`:

| File | What | State 2026-12-04 |
|---|---|---|
| `document.js` | pure functions on a `FormDocument`: add, move, remove, rename; marker generation; the pages that show a form, grouped (`pagesOf`, `placesOf`); no DOM | built, 11 tests |
| `rules.js` | pure: sentence model, which operators fit which source, value choices, problems that can be found without the server, the decisions a form asks (`jevUse`) | built, 19 tests |
| `api.js` | the ten endpoints, error mapping (`ApiError`: conflict, in use, locked, invalid), `baseHash` | built, 7 tests against a recorded fetch |
| `logic.js` | `<webcon-forms-logic>`: the rules as sentences, every part a native control | built |
| `editor.js` | `<webcon-forms-editor>`: tabs Build / Logic / Delivery, outline with pointer and keyboard reorder, the form in the middle as a sketch or as the preview, inspector, undo and redo. `document` is the saved form and only set from outside; the element works on its own draft and asks for a save with a `save` event | built |
| `overview.js` | `<webcon-forms-overview>`: table of forms, create from a template, rename in place, hide, duplicate, delete with the pages named. One line per page whatever the number of languages; pages that share a title are named once with a count; a form outside the forms folder says where it is kept | built |
| `app.js` | `<webcon-forms-app view site form urls links>`: what the controller renders. Loads, calls the API, shows errors, handles the save conflict (keep mine / load theirs), warns before unsaved work is left | built |
| `settings.js` | `<webcon-forms-settings>`: sender, receiver, the folders, what new forms start with; checks addresses and the forms folder before it asks for a save; read-only when `list.permissions.settings` is `false` | built, 3 tests |

**What the controller has to render** (section 4), nothing else:

```html
<webcon-forms-app view="overview" site="desiderio"
  urls='{"webcon_forms_list":"/typo3/ajax/…","webcon_forms_get":"…", …all ten…}'
  links='{"overview":"/typo3/module/content/forms?site=desiderio","edit":"/typo3/module/content/forms/edit?form=__FORM__"}'></webcon-forms-app>
```

`links` also carries `settings` and, when webcon_jev's module "Jev decisions" exists and the user may open it
(`ModuleProvider::accessGranted`, admins today), `jevDecisions` (the list) and `jevDecision` (one decision, with
`__DECISION__`; 0 is a new one). Without them the interface names decisions and leads nowhere.

with `view="editor" form="1486"` on the edit route and `view="settings"` on the settings route, the module `@webconsulting/webcon-forms/app.js` loaded and
`EXT:webcon_forms/Resources/Public/Css/forms.css` included. The element's `labels` (and those of the elements
inside it) are English originals in the modules; translations are a later step and go in through that property.

The interface is developed in `Build/Harness/` (the backend's real stylesheet and Lit, fixtures and an
in-memory server instead of the API). `Tests/Browser/interface.browser.mjs` runs there in Chromium: five
flows (rules as sentences; building a rule; the editor by keyboard and pointer with undo, save and the preview; the overview
with rename, create and delete; the app with a lock and a save conflict), each with axe WCAG 2.2 A/AA and no
findings, in the light and the dark scheme; a sixth flow covers the settings. `Tests/JavaScript/` holds 40 unit tests (`node --test`).

In the editor the middle column is a **sketch** drawn by the interface, so it works before anything is saved.
A switch above it (Sketch | Preview) shows the saved form with the site's own templates instead: `meta.preview.url`
in an iframe, with "Open in a new tab". The preview shows what is saved: with unsaved changes the editor says so
above it, and a save loads it again. Field types the interface has no drawing for (a captcha added by page TSconfig, say) are
drawn as a neutral block with their label.

**Jev.** Rules ask Jev in the same sentence as fields (section 3.3) and Delivery lets a decision choose the
receiver. Decisions themselves are made in webcon_jev's own module, not a second time here. Under the rules the
editor lists what this form asks Jev ("Project enquiry: size, fit and formality: 3 rules, chooses the receiver"),
each decision a link to its editor, with "New decision" and "All decisions"; the routing box has "Open this
decision". Leaving with unsaved changes asks first.

**Delivery** shows the site's sender and receiver. Where the site has none it says "Not set", explains that the
pages' own values are used, and links to the settings.

The module is called **Form Studio** ("Formular-Studio"), because TYPO3's own form framework already has a
module called "Forms" in the same group.

`document.js` and `rules.js` have no imports from TYPO3 and are tested with `node --test`.

Reorder in the outline works by pointer and by keyboard (Space to lift, arrows to move, Space to drop, Escape
to cancel) and announces each move. It is written by hand in `editor.js` (pointer events and a keyboard path),
without SortableJS and without the UI SDK: the outline is the only reorder in the module, and one more dependency
in the backend was not worth 120 lines.

## 7. Server (Opus)

| Class | What |
|---|---|
| `Backend\Controller\ModuleController` | the three views |
| `Backend\Controller\ApiController` | the endpoints, permission and lock checks |
| `Domain\FormReader` | records → `FormDocument`, including usage (reference index) and mail counts |
| `Domain\FormWriter` | `FormDocument` → one DataHandler data map and command map |
| `Domain\RuleMapper` | section 3.3, both directions |
| `Domain\FormValidator` | section 3.4 |
| `Domain\MetaProvider` | field types, validations and operators from TCA; Jev decisions when webcon_jev is loaded |
| `Domain\TemplateProvider` | new-form templates |
| `Preview\PreviewController` and token service | section 4 |
| `Configuration\Settings` | typed site settings |

Tests: unit tests for `RuleMapper` (round trip for all 16 operators, both target kinds), `FormValidator` (one
per problem code) and `MetaProvider`; functional tests for `FormWriter` against real Powermail and
powermail_cond TCA (create, reorder, delete a field that a rule reads, concurrent change → 409); a Playwright
spec that builds a form with a rule in the module and submits it in the frontend.

## 8. Order

1. Opus: skeleton, settings, `MetaProvider`, `FormReader`, `list` and `get` (the lab's 11 forms must load).
2. Fable: overview and editor against `get`; `document.js`, `rules.js` with their tests.
3. Opus: `FormWriter`, `RuleMapper`, `FormValidator`, `save` and the small endpoints, tests.
4. Fable: save, problems, logic tab; Opus: preview and "Try it".
5. Both: Jev sources and routing; the Playwright spec; documentation.
