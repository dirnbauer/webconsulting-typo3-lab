# WP12: Text balloons on the Visual Editor's icon buttons

2026-12-05. Extension `webconsulting/visual-editor-enhancements`, clone `packages/visual_editor_enhancements`,
branch `icon-balloons-2026-12` (15 commits on top of the 1.7.0 release `1a176b0`, not pushed, no tag).
Lab: TYPO3 14.3.12, `friendsoftypo3/visual-editor` 1.12.0, PHP 8.5. The clone is linked into the lab
(`Build/Scripts/lab-link.sh webconsulting/visual-editor-enhancements`, recorded in `.lab-links`).

## The owner's question

> beim visual editor additions: gib die texte einfach zum icon direkt dazu (in ballon drüber oder drunter? - prüfe ob das immer funktioniert)

Done: every icon-only button of the extension names itself in a small balloon **above** it, **below** it when there is
no room above, shifted sideways to stay inside the visible page. It was checked on the cases where a tooltip usually
fails (top, bottom, left and right edge, small elements, a scrolled page, a bar pinned to the top of the frame,
nested elements, an `overflow: hidden` + `transform` container, a sticky site header, the library panel, the field
settings panel) in Chromium, on three real lab pages at 1440 and 1024 px module width, in light and dark. In every
measured case it was fully inside the frame, on top of everything at its centre, never over its button, with the
right text, and gone after Escape and after the pointer left. Where it does *not* hold, see "Where it does not work"
below; the main finding there is not the balloon but the Visual Editor's action bar, which a sticky site header can
cover completely when the bar is pinned to the top of the frame.

## Mechanism and why it cannot be clipped

**Chosen: the Popover API's top layer with measured placement**, one element per edit frame
(`Resources/Public/JavaScript/Frontend/icon-balloon.js`, placement in `Shared/balloon-placement.js`).

- The balloon is a `<ve-icon-balloon popover="manual">` appended to `<body>`. An open popover lives in the browser's
  **top layer**: painted above every `z-index` and stacking context of the page, never inside an ancestor's
  `overflow`, `transform`, `filter` or `backdrop-filter` (the Visual Editor's action bar has `backdrop-filter`, which
  would capture a `position: fixed` child), positioned against the frame's viewport. Nothing the site does can clip
  it or put something above it; re-showing moves it to the top of the top layer, so it is also above a panel or menu
  opened after it.
- Its place is **measured**: the control's border box (its visible part when it is partly off screen) and the
  balloon's size go into a pure function (`placeBalloon`), node-tested on every edge: above with a 6 px gap; below
  when it does not fit above; centred and clamped to 4 px inside the viewport; a 5 px pointer that follows the
  control's centre. While shown it follows a moving control frame by frame and goes away when the control vanishes.
- Its styles cannot be reached by the page: they live in its own shadow root; the host's box properties are inline
  `!important` (they override author rules). It brings its own surface: `#1f1f1f` with `#fff` text on a light
  backend, `#f4f4f5` with `#18181b` on a dark one (contrast 16.5:1 and 16.1:1; the second line 11.1:1 and 9.5:1), a
  contrasting 1 px ring and a shadow,
  so it stays visible on any page background; the backend's font; `forced-colors` aware.
- Browsers without the Popover API (none of TYPO3 14.3's supported browsers) get the same element as
  `position: fixed` on `<html>` with the highest `z-index`.

**Considered and not chosen:**

- *TYPO3's backend tooltip.* TYPO3 14.3 has no tooltip module any more (`vendor/typo3/cms-backend/Resources/Public/
  JavaScript/` holds `popover.js`, a wrapper around Bootstrap's Popover, and `drag-tooltip.js`); the backend uses
  native `title` tooltips. Bootstrap is not loaded in the frontend frame, and its popovers are ordinary absolutely
  positioned elements in the document: a site's `z-index` or a clipping ancestor can hide them.
- *CSS anchor positioning.* An `anchor-name` is tree-scoped: a body-level popover cannot anchor to a button inside the
  Visual Editor's shadow roots, and the browser's `position-try` fallbacks do not let us require "never over the
  button". Measuring gives the same result in every browser and can be unit-tested.
- *Native `title`.* Delayed by about a second, not shown on keyboard focus, styled by the OS, and not placed by us.

**Behaviour.** Shown at once (an 80 ms fade, none with reduced motion) on pointer hover and on keyboard focus
(`:focus-visible`; a click's focus does not count), on touch after a 500 ms long press (the browser's context menu is
suppressed for that press). One balloon at a time. Gone on pointer leave, blur, Escape, scroll (any scroller, also
inside panels), wheel, resize, window blur and use (pointer down or click; it stays away while the pointer rests on
the used button). Escape after a pointer balloon holds it off until the pointer leaves the button; Escape after a
keyboard balloon does not stop a later pointer visit. Escape also works while the keyboard focus is still in the backend around the frame: the frame
listens in its same-origin parent documents and removes those listeners on `pagehide`. `aria-hidden`, never
focusable, `pointer-events: none`: it never steals focus or a click and is not announced a second time (the button's
`aria-label` stays its accessible name). A control that fades in on hover (the library's zoom button) is waited for
up to 30 frames.

**Opt-in by markup.** A control carries `data-ve-balloon` (empty: its `aria-label` is the text) and optionally
`data-ve-balloon-detail` (a second line). One capturing listener per event on the frame document finds the control
through `composedPath()`, so buttons inside any open shadow root need no listener of their own. It listens to
`pointermove` as well as `pointerover`: Chrome does not always fire `pointerover` when the pointer enters a button in
the Visual Editor's bar the moment the bar becomes hit-testable (found in the first component run: no balloon at all).

## The controls

Everything this extension adds lives in the edit frame. Outside the frame, in the module's own toolbar, the
extension adds **no** control: `PageEditToolbarListener` only removes the view-mode switch and the autosave toggle
when page TSconfig says so. The toolbar buttons there (Save, Spotlight, Show empty, Show hidden, …) belong to the
Visual Editor and Core and were not changed.

| Control | Where | Balloon text EN / DE | Before |
|---|---|---|---|
| Edit content element | action bar (Visual Editor's) | Edit content element / Inhaltselement bearbeiten | native `title` |
| Show/Hide switch | action bar (Visual Editor's) | Show content element / Inhaltselement anzeigen | native `title` |
| Delete content element | action bar (Visual Editor's) | Delete content element / Inhaltselement löschen | native `title` |
| Add content element | action bar (Visual Editor's) | Add content element / Inhaltselement hinzufügen | native `title` |
| Library | action bar | Library / Bibliothek | caption only |
| Settings | action bar | Settings / Einstellungen | caption only |
| Entries | action bar (collection editing on) | Entries / Einträge | caption only |
| Add entry | action bar (collection editing on) | Add entry / Eintrag hinzufügen (+ refusal reason as 2nd line) | caption, reason as `title` |
| Library button (round, top right) | frame, fixed | Add content from library / Inhalt aus der Bibliothek hinzufügen; Close / Schließen when open | native `title` |
| Enlarge preview | library panel, on each preview | Enlarge preview / Vorschau vergrößern | native `title` |
| Close preview | library, enlarged preview | Close preview / Vorschau schließen | native `title` |
| Context chip (sliders) | on an editable text with related fields | Edit related field settings / Zugehörige Feld-Einstellungen bearbeiten | native `title` |
| Link button (chain) | beside a link being edited | Edit link: \<field\> / Link bearbeiten: \<field\> | native `title` |
| Back (←) | field settings / entries panel header | Back / Zurück | native `title` |
| Close (×) | field settings / entries panel header | Close / Schließen | native `title` |
| Edit link | field settings, link field | Edit link / Link bearbeiten | native `title` |
| Remove color | field settings, color field | Remove color / Farbe entfernen | native `title` |
| Move up, Move down, visibility switch, Add after, Remove | entries panel, each row | Move up / Nach oben verschieben, Move down / Nach unten verschieben, Visible on the live site / Auf der Live-Seite sichtbar (+ Hide/Show as 2nd line), Add after / Danach hinzufügen, Remove / Entfernen (+ refusal reason) | native `title` (reason or name) |
| More actions (⋮) | entries panel, each row | More actions: \<entry\> / Weitere Aktionen: \<entry\> | native `title` |
| Row toolbar: Move up, Move down, visibility, Add after, Remove, Duplicate, Item settings | on an entry of the page (Entries on the page = rows) | the same words (+ refusal reason) | caption row, reason as `title` |

That is **30 icon-only controls**: 8 in the action bar, 5 floating or in the library, 4 in the panel headers and
fields, 6 per entry row in the entries panel, 7 in the on-page row toolbar (each row button counted once; the
Show/Hide switch and the library button's two states once each). The texts are the accessible names the extension and the Visual Editor already use, in both
shipped languages; only one new label was needed (the User setting's `actionLabels.balloon`, English and German).

**Not given a balloon, on purpose:** buttons with visible text (Save now, Show all, Sync translations, Undo removal,
the "Add \<entry\>" appender, the library's category chips, Choose color); the category tree's expand chevron, whose
accessible name is the category name printed right beside it; status dots and the element counter (not controls).

### Action-bar label modes, made consistent

The 2026-11-07 "action-bar labels" setting (`tx_visualeditor_actionLabels`) stays and gets a new value:

| Mode | Action bar | Other icon buttons |
|---|---|---|
| `balloon` (new default) | icons; the balloon names the pointed/focused button | balloon |
| `caption` (default 1.6-1.7) | name in a reserved row below the icons, as before; no balloon | balloon |
| `inline`, `stacked` | names beside/under every icon, as before; no balloon | balloon |
| `icons` (1.6/1.7) | read as `balloon` (the balloon replaces the native tooltip) | balloon |

On touch screens (`hover: none`) `balloon`, like `caption`, shows the inline names in the bar, so the bar is never
icon-only there. In `balloon` mode the native `title` of every bar button is emptied (also the Visual Editor's own,
whose template binds it; Lit writes it again only when the label changes and every pass empties it again). Empty, not
removed: an empty `title` also stops a `title` of the site's markup around the element from showing as an inherited
tooltip. A refused button keeps its reason as the balloon's second line and as `aria-description`.

Behaviour change to note: a user who saved the User settings since 1.6 has `caption` stored and keeps it; the new
default reaches users who never saved, and anyone through User TSconfig
`setup.override.tx_visualeditor_actionLabels = balloon`.

## Cases tested, with results

### Real pages of the lab (Playwright, `Tests/E2E/icon-balloons.spec.js`, project `enhancements`)

Pages: **505** (start page, 68 elements), **1253** `/content-types/rte-combinations`, **666**
`/content-types/data-dashboards` (33 small elements, the extension's default test page). The brief's "element-library
page with many small elements" does not exist as a page: the lab's *Element Library* pages (1026, 1064, 1065, 1306,
7900) are storage folders (doktype 254) that hold the library's demo records; the editor cannot open them (tried:
1065 never produced an edit frame, its URL answers 404). The content-type catalogue pages are what shows those
elements on a page, so 666 (balloons) and 664 (rich text) stand in for it. Module content frame sized to **1440** and **1024 px**. The
placement cases are picked per page in the frame: first element (top), last (bottom, page scrolled to the end),
furthest left, furthest right, smallest, middle of the page after scrolling, and (from run A dark on) the tallest element
scrolled 5 px past the frame's top so the Visual Editor pins its bar inside at the very top. For every visible button
of each case's bar: hover → shown, inside the frame's viewport, top-most at its centre (`elementFromPoint`, with the
balloon lent the pointer for that one hit test), not over its button, text = accessible name, no native `title`;
Escape → gone; pointer back → shown; pointer leaves → gone; keyboard focus → shown and placed the same; Escape → gone.
Plus per page and width: the library button, the first preview's Enlarge button in the open library, the field
settings' Close button (Escape closes the panel and the balloon), the context chip when an editable offers it.

Two kinds of runs, each in the backend's light and dark scheme (the backend user's `colorScheme`, so the theme
bridge really delivers dark tokens):

| Run | How the pointer gets there | Result |
|---|---|---|
| A, light | Playwright's `hover()`, which scrolls until the button is hittable | **12/12 tests; 216/216 button checks passed** (Edit, Show, Delete, Add, Library, Settings × top, bottom, left, right, small, scrolled × 3 pages × 2 widths); collection editing was off for this user (the step writing its User settings had failed) |
| A, dark | same | **9/13 tests; 264/264 button checks passed** (also Entries and Add entry, and the top-edge case); the 4 failures were all in the "other controls" test and found a real bug: Escape on a keyboard balloon held off the next pointer hover of the same button (fixed in `970a29d`, regression test added) |
| B, light (final) | raw mouse moves to the measured, settled button centre, no scrolling | **12/12 tests passed. 264 buttons met: 92 reachable, 92 passed; 172 covered by the site's sticky header** (see below). Library button, Enlarge preview, field settings Close: passed on all 6 page/width pairs |
| B, dark (final) | same | **12/12 tests passed. 92 reachable, 92 passed; 172 covered** (164 by `div.desiderio-header__inner`, 8 by `header.desiderio-header`). Other controls as in light |

Reachable buttons per page and width in run B: 505: 12 and 12, 666: 38 and 30, 1253: none (its four elements are all
taller than the frame, so every bar is pinned at the top, under the header). Every reachable balloon went above its
button; the library button's went below (it sits at the frame's top). Covered buttons by case: top, left, right,
scrolled and top-edge on 505, every case on 1253, top-edge and part of scrolled on 666. The context chip did not
appear for the first 15 editables of these pages (only outputs with related settings fields show it), so on real
pages it is untested; its markup is the same as the other controls'.

### Login-free component cases (Chromium, `Tests/E2E/icon-balloons-component.spec.js`, project `components`)

The real Visual Editor content element, Core's contextual edit trigger and this extension's injection pass, on a page
built for the hard cases: an element at the very top (bar pinned inside, balloon below), left and right edge, a
nested element, one inside `overflow: hidden` + `transform: translateZ(0)` + `isolation: isolate` + `z-index`, one
under a `position: sticky; z-index: 1000` site header, the last one at the bottom; at 1440 and 1024 px. **14/14
passed**, plus 1 in `collection-rows-component.spec.js` (row toolbar balloons, refusal line):

- every case: shown, inside, top-most, not over its button, right text, gone after Escape and pointer leave, keyboard
  focus; top edge → below, bottom → above, left/right → shifted inside;
- every bar button, the Visual Editor's and ours, in English and German, native titles empty;
- one balloon at a time; wheel/scroll hides it; a click on Settings opens the field settings (the click is not
  blocked) and the balloon stays away while the pointer rests on the used button;
- the field settings' Close button: balloon above the open panel;
- a refused Add entry: reason as second line and `aria-description`;
- `caption`, `inline`, `stacked`: no balloon on the bar; `icons` → balloon;
- contrast measured in the browser: light `rgb(255,255,255)` on `rgb(31,31,31)` (16.5:1), dark `rgb(24,24,27)` on
  `rgb(244,244,245)` (16.1:1);
- reduced motion: no transition;
- touch (`hover: none`): the bar shows inline names; a long press on the field settings' Close shows its balloon;
- Escape on a keyboard balloon does not hold off a later hover; Escape on a pointer balloon does, until the pointer
  leaves.

### Where it does not work, or was not proven

- **The Visual Editor's pinned bar under a sticky site header (found here, not caused by the balloon).** When an
  element's top is above the frame's top (a tall element scrolled into the middle, or the first element of a page
  under a sticky header), the Visual Editor pins its action bar inside, at the frame's top edge. Desiderio's sticky
  header (`header.desiderio-header`) lies over that spot: at the buttons' centres `elementFromPoint` hits the header,
  and only a few pixels of the bar show under it. Nobody can point at those buttons there, so no tooltip of any kind
  can show; the balloon is fine wherever its button can be reached. The lab spec records such buttons with what
  covers them (`coveredBy`) and a `…-bar-covered-by-site*.png` screenshot instead of counting them as balloon
  failures. Playwright's own `hover()` had hidden this in the first runs: it scrolls until its target is hittable.
  The fix belongs to the bar's placement (an offset below a sticky header, in the Visual Editor or in this
  extension's `visual-editor-patches.js`); open point 8.

- **WCAG 1.4.13 "hoverable"**: the pointer cannot move onto the balloon (it never takes the pointer, as asked: it
  must never block a click). It only repeats the button's accessible name, which 1.4.13's intent covers poorly; if the
  owner wants strict conformance, the balloon would have to take the pointer and the 6 px gap would need a bridge.
- **"First tap where a tap would not already act"** on touch: every control here acts on the first tap, so only the
  long press shows a balloon. The action bar shows its names inline on touch instead.
- **No room above or below** (a viewport lower than the button plus the balloon, about 60 px): the balloon goes to the
  larger side, clamped into the viewport, and may then cover its button (`placeBalloon` reports `overlaps`; node test).
  Not reachable in the module at sensible sizes.
- **Nested elements and clipping containers on real pages**: the lab has no container extension and the three pages
  have no clipping ancestor of a content element; those cases are proven in the component spec only.
- The **link button** and the **context chip** on real pages: the link button appears only while a link field is
  edited (not driven by the lab spec, which does not edit content); covered by markup only. The chip did not appear
  on the three pages (see above).
- Firefox and Safari were not run (the suites are Chromium-only, as the extension's CI); the Popover API and
  `light-dark()` are supported in the versions TYPO3 14.3 supports, and `@supports` falls back to the dark balloon.

## Screenshots

`docs/reports/2026-12-overhaul/img-visual-editor-balloons/`:

- `component-<case>-<light|dark>.png`: top, bottom, left, right, nested, clipped, sticky-header (balloon of "Add
  content element");
- `lab-<page>-<width>-<case>-<light|dark>.png`: the full backend window with the last reachable button of each case's
  bar hovered; `…-bar-covered-by-site-<scheme>.png` where the whole bar was under the site's header (evidence for
  the finding below);
- `lab-<page>-<width>-library-loupe*.png`, `-field-settings-close*.png`, `-library-button*.png`, `-context-chip*.png`.

![Clipped container: the balloon leaves the overflow:hidden box](img-visual-editor-balloons/component-clipped-light.png)
![Top edge, dark: below the pinned bar](img-visual-editor-balloons/component-top-dark.png)
![Real page 666 at 1024 px, dark backend](img-visual-editor-balloons/lab-666-1024-left-dark.png)
![The Visual Editor's pinned bar under Desiderio's sticky header (page 505)](img-visual-editor-balloons/lab-505-1440-scrolled-bar-covered-by-site-light.png)

## Rich text in the editor (added on the planning thread's request)

The rich-text worker's four theme-independent rules (`wp9-rte-parity.md`, "What belongs in
visual-editor-enhancements") are in `Resources/Public/Css/editable-overrides.css`, scoped to
`ve-editable-rich-text`, as their own commits (`e7de57a`, `e43b375`):

1. the inline editable inherits `color`, `font`, `letter-spacing`, `text-align`, `overflow-wrap`, `word-break`;
2. the first block's `margin-top` and 3. the last block's `margin-bottom` are **0** (CKEditor: 12 px);
4. `li > .ck-list-bogus-paragraph { display: inline }` keeps an inside list marker on its text's line.

**One deviation from the proposal, on evidence:** the proposal had `revert-layer` for 2 and 3. In an unlayered theme
`revert-layer` also discards the theme's own `:first-child`/`:last-child` rules and leaves the user agent's 1em:
measured on **Camino** (`typo3/theme-camino`, lab page 99) the first and last paragraph got 18 px in the editor
against 0 on the page, worse than CKEditor's own 12 px. With `0` Camino matches; Desiderio is unaffected either way.
The trade-off: a theme that gives its last paragraph a bottom margin (Bootstrap's `p { margin-bottom: 1rem }`)
shows 0 there in the editor (CKEditor: 12 px); a theme that relies on the user agent's paragraph margins shows 0
instead of 1em at the two edges. Neither exists in the lab.

| Check | Result |
|---|---|
| Node, `editable-overrides-css.test.js` | 5 tests; removing any one of the four declarations makes exactly one fail (mutation run). |
| Component, `rich-text-overrides-component.spec.js` (rte_ckeditor's real `editor.css`) | 7/7: a layered (Desiderio-like), a Camino-like and a plain theme each identical to the page with the rules; without them CKEditor's Helvetica, `left`, 12 px edges show; each rule alone is needed. |
| Lab, `rich-text-overrides.spec.js`: editor vs published page, rules on and switched off in place | **1253** (Desiderio, `.textmedia__richtext.d-richtext`): 1 difference with and without (a pairing stop at block 30, where CKEditor's list structure differs; the 30 blocks before it identical). **664** `/content-types/content-editorial` (Desiderio): 0 and 0. **99** Camino (`.rich-text`): **7 differences without, 0 with** (before the margin change: 11 → 2). |

Desiderio's own rules were on throughout: its `25-richtext-editing.css` equivalents (root reset, first/last child,
bogus paragraph) are now redundant but harmless, as the rich-text report says. How the theme styles rich text was not
changed; the published page does not load `editable-overrides.css`.

## The "missing constant" during `cache:flush`

Yes, it came from this clone, at the moment of linking, not from a half-edited state: four errors in
`var/log/typo3_949ea306c3.log`, 11:05:44-11:05:45, `Undefined constant ActionLabelMode::Balloon` in the clone's
`Configuration/TCA/Overrides/be_users.php`. The clone's enum and TCA override were already consistent when
`lab-link.sh` swapped the 1.7.0 dist for the symlink; but the CLI and FPM OPcache still held the 1.7.0 enum
compiled for the same path (`opcache.file_cache=/tmp/opcache`, `revalidate_freq=2`), while the TCA file was read
fresh. It cleared itself within two seconds; every `cache:flush` since succeeded. `lab-link.sh` empties
`/tmp/opcache` only in `--relink`, not when linking; doing it in the link branch too would prevent this (lab file, not
changed here: follow-up).

## Tests and checks (numbers)

| Suite | Result |
|---|---|
| `composer cgl:check` | 0 of 95 files to fix |
| `composer phpstan` (level 8, no baseline) | no errors |
| `composer lint:php` | clean |
| `composer test:unit` | 209 tests, 977 assertions, OK |
| `composer test:functional` (sqlite) | 198 tests: 197 passed + 1 error fixed (`UserSettingsOverrideTest` did not load `rte_ckeditor`, which visual-editor 1.12 requires; the other tests already did), now green; 1 deprecation notice in `PageEditToolbarListenerTest` (untouched) |
| `composer test:js` (node) | 131 tests, OK (new: `balloon-placement.test.js` 9, `editable-overrides-css.test.js` 5) |
| Component specs (Chromium) | **106 of 109 pass**: 87 existing (4 updated for the removed `title`s and the `icons` mode), 14 balloon, 7 rich-text, 1 row toolbar. **3 fail on the unchanged 1.7.0 code as well** with the current vendor versions (verified in a worktree of `1a176b0`): "the caption stays while the pointer moves onto it", "#7/#10 anchored layout … scrolls with the element", "pending, invalid and active multi-frame saves block structure". Not caused by this work; open point. The axe spec needs `node_modules/axe-core` in the package root (here a symlink to `Tests/E2E/node_modules`). |
| Lab specs | balloons: final runs light 12/12 and dark 12/12 (92 reachable buttons each, all passed; 172 covered by the site header); rich text 3/3 |

The component harness did not boot at all with Core 14.3.12 (the contextual edit trigger now imports
`@typo3/backend/utility/top-level-module-import.js`, `confirm-delete` pulls `@typo3/backend/severity.js`); two import
map entries fix it (`118255f`). The existing suite had therefore been red in this environment before this work.

How the lab runs were made: a one-run admin `ve-balloons-e2e` created with `backend:user:create` from environment
variables inside the container, the password generated there into a 0600 file, copied to a 0700 temporary host folder
for the run only, passed to Playwright as an environment variable, never printed or passed as an argument. After every
run (also failed ones) the user, its sessions, locks and dashboard rows were deleted and the folder removed; each run
logged "rows left: 0". Nothing was saved through the editor; no scratch page was needed. Playwright wrote to private
output folders.

## State of the lab

The clone stays linked (`vendor/webconsulting/visual-editor-enhancements -> ../../packages/visual_editor_enhancements`,
recorded in `.lab-links`), so the lab's Visual Editor now runs this branch: balloons, the `balloon` default for users
without a stored choice, and the four rich-text rules. `Build/Scripts/lab-link.sh --restore
webconsulting/visual-editor-enhancements` (in the container) puts 1.7.0 back. The clone has its own dev install
(`vendor/`, `composer.lock`, `public/`, git-ignored) for its checks; on the host it holds only the JavaScript and CSS
the component harness reads.

To run the lab specs again: a backend admin in `VEE_BACKEND_USER`/`VEE_BACKEND_PASSWORD`, then from the clone
`Tests/E2E/node_modules/.bin/playwright test --config Tests/E2E --project=setup --project=enhancements
icon-balloons.spec.js rich-text-overrides.spec.js auth.setup.js --output <private dir>` (options in
`Tests/E2E/README.md`).

## The prepared release (1.8.0, not made)

In the clone, commit `7b14316`, the places the 1.7.0 release commit changed: `CHANGELOG.md` (`## [1.8.0] — not
released yet (prepared 2026-12-05)` with behaviour changes, Added, Fixed, Tests), `Documentation/guides.xml`
(release 1.8.0, version 1.8), `Documentation/Index.rst` (1.8.0), `Documentation/Compatibility.rst` (tested with
visual-editor 1.12.0 and TYPO3 14.3.12, a 1.8.x row, the balloon attributes in the action-bar audit). Documentation:
`Usage.rst` (label modes, "Text balloons on icon-only buttons", "Rich text while editing"), `Configuration.rst`
(`tx_visualeditor_actionLabels` default `balloon`), `README.md`. Before releasing: set the date, tag `v1.8.0`, push
the branch, and require `^1.8` in the lab.

## Open points

1. **Stored `caption`**: users who saved their settings since 1.6 keep `caption`. If the owner wants balloons for
   everyone, set `setup.override.tx_visualeditor_actionLabels = balloon` for the editor groups, or decide on an
   upgrade wizard (not written).
2. **Edge margins `0` instead of `revert-layer`** (above): please confirm with the rich-text worker; Desiderio does not
   depend on it.
3. **Three pre-existing component failures** with visual-editor 1.12.0 / Core 14.3.12 (above).
4. **`lab-link.sh`** should clear `/tmp/opcache` when linking, not only on `--relink`.
5. **Strict WCAG 1.4.13 hoverable** (above), if wanted.
6. Upstream: the Visual Editor binds `title` and `aria-label` to the same text on its bar buttons; a `title`-free
   template upstream would make the emptying here unnecessary.
7. The context chip and the link button were not met on real pages (above); the component specs cover the markup.
8. **The pinned action bar under a sticky site header** (above): offset the pinned bar by the height of a sticky
   header at the frame's top (Visual Editor upstream, or a patch here), then the top-edge case becomes testable on
   Desiderio pages too.
