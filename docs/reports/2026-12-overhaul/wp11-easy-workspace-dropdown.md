# WP11 — Easy Workspace: the toolbar dropdown, easier and calmer

2026-12-05 · Easy Workspace 1.11.2 → **1.12.0 (prepared, not released; date left open)** · TYPO3 14.3.12, PHP 8.5.13 · clone `packages/webcon_easy_workspace`, branch `dropdown-2026-12` (12 commits, not pushed) · round 2 after the design review: see [the module, wording, publish in progress](#round-2-the-module-wording-publish-in-progress)

## The answer to the owner's question

**Does TYPO3 change translations automatically?** Partly. Whenever you save a content element in the main language inside a workspace, TYPO3 makes a workspace version of every translation — but after an ordinary edit (a text, a header) or hiding the element, nothing in those versions differs from live. Only a field the translations share with the main language (start/end time, type, column), a move or a delete really changes the translations.

**What the dropdown shows now:** the untouched copies are gone from the dropdown — no "Translations unchanged: DE ZH HU" line, no chips, no count. They still go live, are sent to review and are discarded together with their element, exactly as before. Only a translation that really changes is named, in one short line ("Changes in the translations too (Publish Date): ZH HU", "Translations move along: DE ZH HU", "Translations are deleted too: DE ZH HU"); a translator's own edit stays a row of its own.

### The experiment (lab, TYPO3 14.3.12, workspace "EW dropdown scratch", page 10663 — both removed afterwards)

Elements: a copy of the Desiderio hero (`desiderio_hero`, with its image reference) and a core `text` element, each translated into German, Chinese and Hungarian (connected mode). Each operation was made with DataHandler in the workspace on the default-language element only, then every workspace version was compared field by field with its live record (ignoring `uid`, `t3ver_*`, `tstamp`, `crdate`, `l10n_diffsource`, `t3_origuid`), then discarded before the next operation. Shared fields per TCA: `CType, colPos, starttime, endtime, tx_desiderio_anchor`.

| Edit of the default element | Versions TYPO3 made for the translations | Differs from live in the translations | Dropdown 1.12 |
|---|---|---|---|
| Text field (hero header / text body) | 6 content (DE ZH HU × 2) + 3 image references | **nothing** | not named |
| Shared field (start time) | 6 content + 3 image references (references unchanged) | `starttime` | "Changes in the translations too (Publish Date): …" with editable chips |
| Move (hero after the text) | 3 content (move state) + 3 image references | position (`sorting`); the parent pointer is rewritten to the version | "Translations move along: …" |
| Hide | 6 content + 3 image references | **nothing** (`hidden` is not shared) | not named; the row says "Hidden" |
| Delete | 6 content (delete state) + 3 image references | deleted along; pointer rewritten | "Translations are deleted too: …" |

Nothing is lost by hiding the unchanged copies: the only thing they offered was a shortcut chip to open an unchanged translation for editing (see deviations). The server-side handling (publish, review, discard take them along) is untouched and now pinned by `DropdownTranslationCopiesTest` (8 tests).

## What changed in the dropdown

![Clear layout, light, a dozen changes](img-easy-workspace/after/clarity-light-dozen.png)

- **Header, two lines:** workspace + stage + **View** menu + refresh; one sentence with the numbers ("13 changes on this page, 2 of them in other languages · 3 more in this workspace"). Copies are no longer counted there. In the empty state the sentence is out of sight (it stays the dialog's description) because the body says it.
- **View menu** (gear, Core's `actions-cog`): layout Clear / Efficient / TYPO3 Core (each with a one-line hint) and "Show related records". Applies at once and stores the editor's existing User Settings through Core's persistent storage. WAI-ARIA menu button.
- **Rows read in one glance:** record icon, title, one muted line that starts with *what changed* in the editor's words — the changed fields' labels ("Header, Text"), or New / Moved / Deleted, then Hidden / Visible again — behind a dot in the change colour, then time · author · column · type. The server now sends `changedFields` and `visibilityChanged`.
- **Row actions** with Core's icons (edit `actions-open`, changes & history `actions-document-history-open`, locate `actions-eye`, discard `actions-delete`), tooltip + accessible name each, visible on hover and keyboard focus, always on touch — in all three layouts. Checkbox 18 px; the whole row toggles it.
- **Footer** (always in view): select-all, then quiet "Open module" (moved from the header) and "Preview", then the one strong element: "Publish 13 changes". Nothing destructive in the footer.
- **Discard always confirms:** row discard did already; the cleanup of copies left behind now asks in all layouts (before: only "TYPO3 Core").
- **States:** empty "Nothing to publish on this page" + "Everything on this page is live." or "3 changes wait on other pages of this workspace." with "Show in the module"; error "The list could not be loaded." + what to do + "Try again" / "Open module"; loading keeps three rows' height.
- **Announcements:** selection count once a run of clicks settles; a changed number of changes after a refresh; layout switch.
- **Calm look:** only Core tokens; the extension's own shadows (scroll edges, raised cards, publish shadow, empty-state rings) are gone; width 464 px; the list scrolls inside the dropdown.

| | before | after |
|---|---|---|
| Clear, light, one change | ![](img-easy-workspace/before/clarity-light-one.png) | ![](img-easy-workspace/after/clarity-light-one.png) |
| Efficient, dark, dozen | ![](img-easy-workspace/before/efficiency-dark-dozen.png) | ![](img-easy-workspace/after/efficiency-dark-dozen.png) |
| TYPO3 Core, light, dozen | ![](img-easy-workspace/before/core-light-dozen.png) | ![](img-easy-workspace/after/core-light-dozen.png) |
| Clear, light, empty | ![](img-easy-workspace/before/clarity-light-empty.png) | ![](img-easy-workspace/after/clarity-light-empty.png) |
| Core, dark, error | ![](img-easy-workspace/before/core-dark-error.png) | ![](img-easy-workspace/after/core-dark-error.png) |

All 30 "before" shots (3 layouts × light/dark × one, dozen, empty, loading, error) are in `img-easy-workspace/before/`; the same 30 plus a hovered row (`*-hover.png`) and the open View menu (`*-view.png`) per layout and scheme (42) in `img-easy-workspace/after/`. They come from the new opt-in `Tests/E2E/gallery.spec.js`.

## Feature list, before → after (46 features, all kept; 1 removed by the owner's rule, see deviations)

| # | Feature (before) | Where it is now |
|---|---|---|
| 1 | Workspace icon + name (`enableWorkspaceChip`) | header line 1, unchanged |
| 2 | Stage badge, hidden "Stage:" prefix, "Mixed stages" | header line 1, unchanged |
| 3 | Open module (header icon) | **footer**, quiet button beside Preview; also in empty and error states |
| 4 | Refresh (spins, "List updated") | header line 1; status now also says the new sentence |
| 5 | Summary sentence (page/news, other languages, copies, elsewhere) | header line 2; copies count dropped (owner's rule) — the cleanup section still counts them |
| 6 | Clear: summary lead in full ink | unchanged |
| 7 | Group head: icon, title, rootline path, count with two groups | unchanged |
| 8 | File metadata group | unchanged |
| 9 | "English · in this view" heading | unchanged |
| 10 | Other languages section: toggle, count, short hint, per-language headings | unchanged |
| 11 | Section tri-state checkbox | unchanged |
| 12 | Section opens by default (Efficient ≤ 5 rows); remembered per context | unchanged |
| 13 | Efficient: folded section says "x of y selected" | unchanged |
| 14 | Row checkbox; whole row toggles | unchanged, checkbox 18 px |
| 15 | Record icon / thumbnail, hidden overlay | unchanged |
| 16 | Title lang-tagged, full title tooltip, primary bold, deleted struck | unchanged |
| 17 | Change type badge (new/changed/deleted/moved) | words + coloured dot on line 2 (Clear, Efficient); Core badge kept in TYPO3 Core |
| 18 | Hidden badge (`enableHiddenBadge`) | "Hidden" / "Visible again" in the change words; Core badge kept in TYPO3 Core |
| 19 | Language code where not obvious | unchanged |
| 20 | Meta: type · column · part-of · time · author ("by you"), whole parts, full text tooltip | same parts, reordered: time · author · part-of · column · type (type last, the icon says it) |
| 21 | Efficient: exact time on hover | unchanged |
| 22 | Related child changes line ("Show related records") | unchanged; setting now also in the View menu |
| 23 | Translations line "Translations unchanged: DE ZH HU" | **removed** (owner's rule) |
| 24 | Translations line synced fields with editable chips | kept, label "Changes in the translations too (…)" |
| 25 | Translations moved / deleted along (plain codes) | kept |
| 26 | Hidden long explanation of the translations line | kept, new wording |
| 27 | Edit action (contextual edit modal) | Core icon `actions-open`, hover/focus |
| 28 | Changes & history action (diff modal) | Core icon `actions-document-history-open` |
| 29 | Locate in preview (hover highlight, click scroll; `enableHoverHighlight`) | Core icon `actions-eye`; Efficient keeps it on the type icon |
| 30 | Discard (`enableRevert`, confirm with dependents, VE discard preview on hover) | Core icon `actions-delete`, last and set apart, always confirms |
| 31 | Not-in-view row tooltip | unchanged |
| 32 | Clear: change-colour bar, selected cards raised | bar kept; no shadow — unselected cards flat with muted title |
| 33 | Clear: explainer callout "Got it" (uc `copiesNoteSeen`) | **removed** with #23 (it explained only that line) |
| 34 | Efficient: muted unselected rows, actions on hover | unchanged (hover/focus actions now in all layouts) |
| 35 | Core: badge column, two-line title, hover rail | unchanged; line 2 adds the changed fields |
| 36 | Cleanup section: toggle, count, discard all, hint, copy lines with chips | kept; discard now confirms in all layouts |
| 37 | Core: "Drafts without changes", per-element discard | unchanged |
| 38 | Select-all "All (5)" / "2 of 5", tri-state | unchanged |
| 39 | Preview split: open in new tab / copy link (`enablePreviewLink`) | unchanged, Core eye icon |
| 40 | Publish N, disabled "Publish to live" with reason, busy | unchanged, the one strong element |
| 41 | Status region; SR keyboard help | kept; announces selection and count changes too |
| 42 | Efficient: shortcuts Del / Ctrl·Cmd+Enter / A, `<kbd>` hints | unchanged |
| 43 | States: loading skeleton, empty (+ elsewhere button), no context, error + retry | kept, new words, module button in error |
| 44 | Keyboard: roving stops, arrows, Home/End, Space, Enter, Right/Left, Escape → toggle | unchanged; Escape closes the View menu first |
| 45 | Focus restoration after discard/publish/cleanup, modal reopen, chip save | unchanged |
| 46 | Layout choice in User Settings | also in the **View** menu (same setting) |

Not in the dropdown, untouched: the toolbar badge, Visual Editor decline buttons, the backend module.

## Tests (round 1; the current numbers are in round 2 below)

- `composer test` in the clone (container, PHP 8.5.13): lint OK, CGL 0 of 111 files, PHPStan level 8 no errors, **unit 99 tests / 237 assertions OK**, **functional 151 tests / 928 assertions OK** (SQLite). New: `DropdownTranslationCopiesTest` (8: text edit lists one row with no named translation; unlisted copies published, sent to review, discarded with their parent; a shared start time named; move and delete named; hide says hidden and names nothing; a translator's edit is its own row), `PendingItemTest::theToolbarPayloadSaysWhatChanged`.
- Vitest/jsdom: **213 tests OK** (was 198). New `dropdown-features.test.js` (19): every feature reachable by accessible name in each layout; no unchanged copy named, every changing translation named; View menu (layout switch kept, related records, arrows, Escape order); cleanup confirms in each layout; announcements; states. Updated suites for the new behaviour (explainer tests removed with the explainer).
- Playwright against the lab, user `easy-workspace-e2e`: `badge.spec.js` **10/10** (the opt-in publish case included, publishing only on the scratch page; it once exceeded its 20 s poll under the lab's load — the publish had gone through, the rerun passed), `dropdown.spec.js` **11/11** (1.11 translation cases updated to 1.12, new View-menu case), `gallery.spec.js` 9 runs for the screenshots. A pre-existing check assumed a German backend user (`/^\s*1\b/` on "Publish 1 change"); made language-neutral.

## Deviations from the direction, with reasons

- **Unchanged-translation chips are gone, and with them the quick way to open an unchanged translation from the dropdown.** The owner's rule ("no line, no chip") wins over "no feature lost". A translation that changes keeps its editable chip; an unchanged one is opened from the page module as usual.
- **The "Clear" explainer callout is gone**: it only explained the removed line.
- **Copies left behind (no edit pending) are still listed** in the cleanup section at the end of the group, with their count there (not in the header). Hiding them would leave them unreachable from the dropdown, and they are not published with anything. Their discard now confirms.
- **TYPO3 Core layout keeps its Core badges** (change type, hidden) on top of the words — that badge column is the layout's identity; line 2 adds only the field labels.
- **Discard stays a row action next to edit** (set apart by a divider and margin), not moved away from the row; it is never next to publish.
- **The change line uses the fields' TCA labels**, so they are English or German as the backend user's language and the TCA provide; Content Block labels come from their own definitions.

## Prepared release (not made)

In the clone, branch `dropdown-2026-12`: version **1.12.0** in `composer.json` (`extra.typo3/cms.version`) and `Documentation/guides.xml` (the places the 1.11.0 release commit changed), `CHANGELOG.md` "[1.12.0] — unreleased", `Documentation/Upgrading.rst` "Upgrading to 1.12.0", `Toolbar.rst` (anatomy, measured table, View menu, styling) with five new screenshots in `Documentation/Images/`, `Configuration.rst`, `Testing.rst`, `README.md`, `Index.rst` (`^1.12`). No push, no tag. To release: set the date in the changelog, merge, tag `v1.12.0`.

## Lab state

- The clone is **linked** into the lab (`Build/Scripts/lab-link.sh webconsulting/webcon-easy-workspace`, recorded in `.lab-links`): the lab now runs the branch, not 1.11.2. `lab-link.sh --restore webconsulting/webcon-easy-workspace` puts the release back.
- Removed: user `easy-workspace-e2e` (with sessions, locks, dashboards, log rows; password file in the container deleted), scratch page 10663 and its translations 10664–10666, 22 content rows, 4 file references, 16 `feature_stats_items` (the copied stats element's collection), workspace 21, and their history, log and refindex rows. `ddev lab-db-cleanup` (dry run) lists nothing of mine any more; its remaining items (472 deleted rows, powermail orphans, 4 transient, 1886 diff sources, refindex rebuild) predate or belong to other work — **not executed, for the planning thread**.
- The publish case put "Publish E2E …" live on the scratch hero before it was deleted — no other live content touched.
- Round 2 recreated the scratch set (workspace 22, page 10708 with translations 10709–10711, same elements) and the one-run user, and removed them the same way afterwards: user with sessions, locks, dashboards and log rows; 26 content rows, 4 pages, 8 file references, the stats element's collection items, workspace 22, their history, log and refindex rows. A scan of every table with a `pid` finds nothing on 10708–10711. `ddev lab-db-cleanup` (dry run) again lists nothing of mine (its 476 deleted rows are seed pages 740–879 and file references of other work, soft-deleted at 11:45–12:04 by other workers) — **not executed**.
- The lab stays linked to the branch, as the planning thread asked.
- Git-ignored helper scripts of the run are in the clone's `typo3temp/lab/` (boot, setup, experiment, seed, e2e-user, run-e2e, cleanup.sql) for repeating it.

## Round 2: the module, wording, publish in progress

The design review accepted the dropdown as built. This round applied the rule to the backend module, unified the wording, and made a publish in progress unmistakable.

### What the module shows now

| before | after |
|---|---|
| ![](img-easy-workspace/module-before-light-dozen.png) | ![](img-easy-workspace/module-after-light-dozen.png) |
| ![](img-easy-workspace/module-before-light-dozen-details.png) | ![](img-easy-workspace/module-after-light-dozen-details.png) |

- A change's row no longer says "Übersetzungen unverändert / Translations unchanged". Identical copies are not on the row, not counted, not selectable.
- Where the change has an expanded view — its related records (`<details>`, shown with `showSubelementsInModule`, opened by "Show related changes") — the view ends with one quiet line: "Workspace copies that go live with it: DE, ZH, HU" / "Arbeitskopien, die mit dieser Änderung live gehen: DE, ZH, HU". A change without related records shows nothing more (as asked: "if it has none, add nothing").
- Translations that really change are named on the row with the dropdown's words, one line per kind. (Before, a row with several kinds showed one line labelled by the first kind; and after round 1 a row with only identical copies would have shown the removed label's key — fixed by this round.)
- Publishing ("Approve and publish selected", "Publish to live"), "Mark for review" and discarding from the module take the copies along on the server, unchanged.
- The module's publish form now posts once (a second submit is stopped) and marks itself busy ("Wird veröffentlicht …").
- Module shots before/after, light and dark, one change, a dozen, empty, plus the expanded view: `img-easy-workspace/module-before-*.png`, `module-after-*.png` (16).

### Terms unified (English / German)

| Thing | Before (where) | Now, everywhere |
|---|---|---|
| An edited record | "Modified" (module badge, history badge) vs "Changed" (dropdown) | **Changed / Geändert** |
| A record deleted in the workspace | "Will be deleted / Wird gelöscht" (module) vs "Deleted / Gelöscht" | **Deleted / Gelöscht** |
| Changes and history button | "History / Historie" (module), "Änderungen und Verlauf" (dropdown), "Bearbeitungshistorie" (titles) | **Show changes and history / Änderungen und Verlauf anzeigen**; German "Verlauf" in every history text |
| Discard button | title "Discard this change", screen-reader name "Discard this workspace change"; icon `actions-undo` (module) vs `actions-delete` (dropdown) | **Discard this change / Diese Änderung verwerfen**, Core's `actions-delete` in both |
| Selection count | "# records selected (for approval)" / "Datensätze ausgewählt" (module) vs "changes" (dropdown) | **# changes selected (for approval) / Änderungen ausgewählt**; "Select the changes you want to publish." / "Wählen Sie die Änderungen aus, die Sie veröffentlichen möchten." |
| Nothing to publish | "No open workspace changes on this page." (module) vs "Nothing to publish on this page" (dropdown) | **Nothing to publish on this page / Auf dieser Seite gibt es nichts zu veröffentlichen**, hint "Everything on this page is live. …" |
| Leftover copies | "Unchanged copies" (Clear, Efficient, module badge) vs "Drafts without changes / Entwürfe ohne Änderung" (TYPO3 Core layout, and the cleanup confirmation in every layout) | **Unchanged copies / Unveränderte Kopien** everywhere, confirmation included |
| Copies of an edit | — | **Workspace copies that go live with it / Arbeitskopien, die mit dieser Änderung live gehen** (module's expanded view only) |
| In progress | "Publishing..." / "Loading pending changes..." / "Discarding…" | **Publishing… / Wird veröffentlicht …**, **Loading changes… / Änderungen werden geladen …**, **Discarding… / Wird verworfen …** |

Kept apart on purpose: the module's history badge **"Created / Erstellt"** — it reports the record's creation in its history (here: today), not a new record in the workspace ("New / Neu"); the same word would say something false. Already the same before and kept: New/Neu, Moved/Verschoben, Hidden/Verborgen, Edit/Bearbeiten, Preview/Vorschau, Open module/Modul öffnen, the translation lines (the module now uses the dropdown's labels). German addresses the reader with "Sie" throughout.

### Publish in progress

![Publishing, slow answer](img-easy-workspace/after/clarity-light-publishing.png) ![A lost answer ends in a clear state](img-easy-workspace/after/efficiency-light-publish-failed.png)

- From the click until the answer: the publish button is busy and disabled ("Wird veröffentlicht …", `aria-busy`), the row and section checkboxes and select-all are disabled, row clicks and the shortcuts (A, Ctrl/Cmd+Enter) change nothing, the list is `aria-busy`, and the status region says "3 Änderungen werden veröffentlicht …".
- A second click, a shortcut or a second call starts nothing (guard in the handler and in `publish()`).
- After 8 s without an answer the footer and the status region say "Wird noch veröffentlicht. Bei viel Betrieb kann das einen Moment dauern."
- Every way out is a clear state: published (rows leave, success notification and status), the server's refusal ("1 Änderung wurde nicht veröffentlicht und ist weiterhin im Workspace. (reason)"), or a failed request — then the list is fetched again and the notification says what is true: what went live, and what is still in the workspace, with the reason in brackets.
- Found on the way: the lab's earlier failure was partly a **race in the extension**: a list computed while a publish or discard removed a version failed with Core's "Element … does not exist" (an HTML error page instead of JSON, logged 12:13 today). The scan now reads the rows again, past the cache, up to three times (`CoreWorkspaceChangesConcurrentWriteTest`; it fails with one attempt).

### Feature list of the module (17, none gone)

| # | Feature | Now |
|---|---|---|
| M1 | Sections Review queue / All records / Checks and diagnostics | unchanged |
| M2 | Statistics cards (ready to publish, content elements, last change, affected tables) | unchanged |
| M3 | Row checkbox for changes only, label toggles it | unchanged |
| M4 | Record icon / thumbnail, "Page properties" kicker | unchanged |
| M5 | Translations line under the title | only translations that change, one line per kind, dropdown's words; identical copies → expanded view |
| M6 | Type line (table · type) | unchanged |
| M7 | Related changes `<details>` with "Show / Hide related changes" | unchanged, ends with the copies line |
| M8 | Change badges (state and history) | Changed / Deleted unified; Created kept |
| M9 | "Unchanged copy" badge on leftover copies, no checkbox | unchanged |
| M10 | Live and Hidden badges | unchanged |
| M11 | Changes and history button | "Show changes and history" |
| M12 | Discard (confirmation with dependents; disabled with `enableRevert = 0`) | one name, Core's delete icon |
| M13 | Edit (contextual sheet) | unchanged |
| M14 | Publish bar: count, summary, Deselect, Mark for review, Approve and publish / Publish to live | "changes" wording; one submit, busy |
| M15 | Doc header: View webpage, Preview, Edit page properties, refresh | unchanged |
| M16 | Empty state | the dropdown's words |
| M17 | Diagnostics | unchanged |

The dropdown's 46 features stay as listed above; three gained behaviour (F40 publish is busy and single, F41 more announcements, F36 the cleanup is called "Unchanged copies" in TYPO3 Core too).

### Tests (round 2, all run again)

- `composer test` (container, PHP 8.5.13): lint OK, CGL 0 of 112 files, PHPStan level 8 no errors, **unit 99 tests / 237 assertions**, **functional 154 tests / 946 assertions**. New: `EasyWorkspaceModuleControllerCompanionTest` (unchanged copies not on the row and named in the expanded view; synced translations on the row; "Mark for review" from the module takes the copies along; "Approve and publish" already covered), `CoreWorkspaceChangesConcurrentWriteTest`; the module texts' tests and the page snapshot follow the unified words.
- Vitest/jsdom: **220 tests** (213 → 220): `module-rows.test.js` (3: no copy line on the row, the expanded view's line, counts and posts changes only, one submit), 4 publish-in-progress cases with a delayed answer, a lost answer (partly published, fully published) and a refusal.
- Playwright in the lab (user `easy-workspace-e2e`, publishing only the scratch page): `badge.spec.js` **10/10**, `dropdown.spec.js` **11/11** including the new "a slow publish stays busy, runs once and ends published" (publish answer delayed 10 s by the browser: busy, checkboxes disabled, second click ignored, slow note, one POST, published). Galleries: dropdown 3 layouts × 2 schemes × states (now also `*-publishing.png`, `*-publish-failed.png`), module 2 schemes × 3 states + expanded view. Earlier attempts in this round failed while the lab's PHP-FPM pool was saturated and while another worker's Composer run broke Content Blocks (12:11, logged); the reruns passed. The re-shoot of `core-dark-error.png` timed out twice under that load; the round-1 shot stays (its texts did not change).

## Open points for the owner

1. ~~The backend module~~ — done in round 2.
2. **Release 1.12.0?** Everything is prepared on the branch; it needs a push, a tag and the date (left open in the CHANGELOG).
3. ~~Designer review~~ — accepted by the planning thread.
4. ~~Lab link~~ — stays linked to the branch (planning thread).
5. The lab's own `lab-db-cleanup --execute` is pending for the items above (not mine).
6. The module's history badge "Created" next to "Changed" on an element created today reads oddly; it is history, not state. Show it only when the record is new in the workspace?
