# Powermail Studio: rename and rework of Form Studio

Date: 2026-12-05. Design by the planning thread; implementation by a worker. It replaces the overview and the
naming of `docs/plans/2026-12-04-form-studio-spec.md`; everything that document says about the editor, the
`FormDocument` contract, rules, Jev and DataHandler-only writes stays in force.

## 1. What Kurt asked for

Looking at `/typo3/module/content/forms?site=desiderio` on 2026-12-05:

1. Rename: "powermail-studio".
2. Icons: only icons TYPO3 14 ships, used the way TYPO3 uses them. The row actions of the overview (Edit,
   Rename, Hide, Duplicate, Delete) are text buttons today; they become TYPO3's standard icon buttons.
3. "The overview is not good. Restructure it." and "Layout is wrong too."
4. Editing the default data, sender and receiver, becomes easier for admins.

## 2. Name and identifiers

The package is unreleased (0.1.0, no remote, installed in the lab from a path repository), so everything is
renamed now and nothing keeps an alias.

| What | Was | Becomes |
|---|---|---|
| Product name, module label | Form Studio | **Powermail Studio** |
| Composer package | `webconsulting/webcon-forms` | `webconsulting/powermail-studio` |
| Extension key | `webcon_forms` | `powermail_studio` |
| PHP namespace | `Webconsulting\WebconForms` | `Webconsulting\PowermailStudio` |
| Module route | `/module/content/forms` | `/module/content/powermail-studio` |
| Module identifier, AJAX routes, label domain, site-setting keys, registry and table names (if any) | `webcon_forms…` / `webconForms…` | `powermail_studio…` / `powermailStudio…` |
| Custom elements | `webcon-forms-*` | `powermail-studio-*` |
| CSS class prefix | `wf-` | `ps-` |
| Console command | `webcon-forms:e2e-user` | `powermail-studio:e2e-user` |
| Planned repository | `github.com/dirnbauer/typo3-webcon-forms` | `github.com/dirnbauer/typo3-powermail-studio` (private, created by Kurt) |

The clone's directory stays `packages/webcon_forms` for now: the T3 project lists that folder. It is renamed
together with the first push to the new repository.

The local database and configuration follow by hand (no upgrade wizard for an unreleased package): site
settings in `config/sites/*/settings.yaml`, module rights in `be_groups`, registry rows, the lab's
`composer.json` (requirement and path repository), `README.md`, `CHANGELOG.md`, the reports and plans that
name the module (the history in older reports keeps "Form Studio"; a sentence at the top of the Form Studio
specification says what it is called now).

## 3. Icons

Rule: every icon is an identifier of TYPO3 14.3's icon registry (the `@typo3/icons` set in
`typo3/cms-core`), rendered with `<typo3-backend-icon identifier="…" size="small">`. The package ships no
icon of its own; `Resources/Public/Icons/Extension.svg` is a copy of the chosen core icon (MIT-licensed set),
`Module.svg` and the icon registration go away. An identifier is used only after it was found in the installed
core; the names below are the intended ones, and the nearest existing one is taken where a name does not exist.

| Use | Identifier (to verify) |
|---|---|
| Module, form rows | `content-form` (not `module-form`: that is EXT:form's "Forms" entry right next to it) |
| New form, add field, add page | `actions-plus` |
| Edit | `actions-open` |
| Rename | `actions-edit-rename` |
| Duplicate | `actions-duplicate` |
| Hide / Show | `actions-edit-hide` / `actions-edit-unhide` |
| Delete | `actions-delete` |
| Settings | `actions-cog` |
| Save, close, undo, redo, preview | `actions-save`, `actions-close`, `actions-edit-undo`, `actions-edit-redo`, `actions-view` |
| Search | `actions-search` |
| Being edited by someone | `status-user-backend` with the name as text; no coloured bar |
| Hidden form | the row icon with TYPO3's hidden overlay (`overlay-hidden`), as in the list module |
| Field types in the editor's field list and in "Add field" | TYPO3's `form-*` icons: `form-text`, `form-textarea`, `form-email`, `form-checkbox`, `form-multi-checkbox`, `form-radio-button`, `form-single-select`, `form-multi-select`, `form-date-picker`, `form-file-upload`, `form-hidden`, `form-password`, `form-telephone`, `form-number`, `form-url`, `form-static-text`, `form-content-element`, `form-fieldset`, `form-page` |
| Drag handle | the handle TYPO3 uses in IRRE and the page module |

Icon-only buttons carry `title` and `aria-label` with the action and the form's name ("Delete “Contact
form”"). Jev has no TYPO3 icon; it stays the word "Jev".

## 4. Module frame

The module uses TYPO3's own frame, nothing built beside it:

- **Docheader**, through the `ModuleTemplate` button bar. Overview, left: **New form** (`actions-plus`, with
  label). Right: **Settings** (admins only, `actions-cog`, with label), reload, shortcut. Editor, left:
  **Close** (back to the overview), **Save**; undo and redo as icon buttons beside them. Settings, left:
  **Close**, **Save**; right: "Edit in Site Management" (it is a detail of the settings, so it lives there
  and not on the overview).
- **Docheader context**: with more than one site that has forms, the site is chosen in the docheader's menu
  (TYPO3's `MenuRegistry`), as the page and list modules choose a language. The heading names the site.
- **Body**: one `<h1>` ("Forms of Desiderio"), TYPO3's spacing and type scale, full width of the module
  body. No heading row with a second set of buttons, no card with its own radius around the table.
- TYPO3's own classes carry the look: `table table-striped table-hover` inside `table-fit`, `btn btn-default
  btn-sm`, `btn-group`, `form-control`, `callout`, `badge`. The package's stylesheet only holds what TYPO3
  has no class for. Light and dark scheme both come from TYPO3's variables; no colour is hard-coded.

## 5. The overview

Top to bottom:

### 5.1 Mail defaults (new)

A single quiet band above the table that says where mail goes for every form that does not set its own:

```
Mail defaults    From  Desiderio Lab <forms@example.org>    To  office@example.org    Subject  New message    [Edit]
```

- Admins get **Edit** (`actions-open`, with label). It turns the band into an inline form in place: sender
  name, sender address, receiver address, subject, in one row on wide screens and two on narrow ones, with
  **Save** and **Cancel**. Addresses are checked while typing (same check as the server); saving does not
  leave the overview; the band shows the new values and a "Saved" note that is announced (`aria-live`).
- Editors see the values and no button.
- Where sender address or receiver address is missing, the band is a TYPO3 warning callout instead: "No
  sender address is set. Forms cannot send mail to visitors until an administrator sets one." Admins get the
  button **Set mail defaults** in it, which opens the same inline form; editors read "Ask an administrator."
- The same band, with the same inline form for admins, replaces "Not set — Open the settings" on the
  editor's Delivery tab, so the default can be set from the place where its absence is noticed.
- The settings view keeps all settings, these four included (one source: the site settings).

### 5.2 Tools

One row: a search field (always there, `actions-search` inside the field, placeholder "Find a form"), a
filter as a TYPO3 button group with counts (**All 11 · In use 10 · Not used 1 · Hidden 0**; a filter with
count 0 is left out), and at the end the number of forms shown. Search and filter work together; the state is
kept in the URL (`?filter=unused&q=…`) so a reload and the shortcut button keep it.

### 5.3 The table

| Column | Content |
|---|---|
| (icon) | `content-form`, with the hidden overlay for a hidden form |
| **Name** | The name as TYPO3's normal link (opens the editor). No bold, no forced underline. Below it, small and muted, only what is unusual: "Kurt Dirnbauer is editing" (with `status-user-backend`) while someone holds the lock. The folder is shown here only for a form that is **not** in the folder of the majority of the site's forms (today every row says "in Powermail Lab", which says nothing). |
| **Pages and fields** | "1 page · 6 fields" |
| **Logic** | "2 rules" and/or "Jev" as TYPO3 badges; empty when the form has neither |
| **Used on** | The page titles, each a link to that page in the page module; one muted number of languages behind a title ("4 languages") when it is more than one; "Not used" muted |
| **Mails** | The number (right-aligned, tabular figures) and the date of the last one, muted; an en dash when none |
| **Changed** | Date, with the full date and time in `title` |
| **Actions** | Two icon-only button groups, right-aligned: Edit, Rename, Duplicate — Hide/Show, Delete |

- Name, Mails and Changed sort (click on the header, `aria-sort`, TYPO3's sort icons); default: Name.
- Rename edits the name in the row, as today; Enter saves, Escape cancels, the focus returns to the button.
- Delete keeps today's dialog that names the pages that would lose the form.
- A row is not clickable as a whole; the name and the Edit button are the two ways in.
- Empty site: a TYPO3 info callout "This site has no forms yet." with the button **New form**. No match:
  "No form matches “…”." with a button that clears search and filter.
- Narrow module (below about 1,100 px of body width): "Pages and fields" and "Logic" fold under the name as
  one muted line; the table never scrolls sideways for five icon buttons.

### 5.4 New form

"New form" in the docheader opens the existing panel (name, starting template) directly under the docheader,
above the mail band, with the name focused; Escape and Cancel close it and return the focus to the button.

## 6. Out of scope

Workspaces (still live only), new field types, changes to how forms are stored, the Jev interface, German
labels for the module, the push to GitHub.

## 7. Done when

- The module is "Powermail Studio" everywhere a person or a machine reads a name; `git grep -i` for
  `webcon.forms`, `WebconForms`, `Form Studio` finds only history (changelog, older reports) and the
  directory name.
- No file under `Resources/Public/Icons` except `Extension.svg`; every icon in the module is a core icon.
- An admin sets sender and receiver on the overview without leaving it; an editor cannot; a form sent in the
  frontend afterwards uses them.
- Unit, functional and interface tests, PHPStan and the backend journey pass under the new names; the journey
  also covers the mail defaults and the icon buttons by their accessible names.
- Screenshots of overview (with and without mail defaults, wide and narrow, light and dark), editor and
  settings are in the report for the design review.
