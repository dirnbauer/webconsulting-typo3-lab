# WP12: Text balloons on the Visual Editor's icon buttons

2026-12-05. Extension `webconsulting/visual-editor-enhancements`, clone `packages/visual_editor_enhancements`,
branch `icon-balloons-2026-12` (29 commits on top of the 1.7.0 release `1a176b0`, not pushed, no tag; one of them,
`ed552cd` "Licence: canonical text …", was made on this branch by another worker on 2026-12-05 19:41).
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
below.

Round 2 (after the design review) added three things: **action bars that a site's sticky header can no longer
cover** (the Visual Editor pins a bar at the frame's top, where Desiderio's header lies), **a field settings panel
that opens at once** (the owner: "the dropdown takes very long"), and fixes for **the three component tests that
were red** with Visual Editor 1.12. The lab was measured after the reseed of 2026-12-05 (content element uids are
looked up on every run, never stored).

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

Final runs, each in the backend's light and dark scheme (the backend user's `colorScheme`, so the theme bridge
really delivers dark tokens), after the reseed and with the bar placement of round 2. The pointer is moved with raw
mouse moves to the measured, settled button centre (Playwright's `hover()` scrolls until its target is hittable,
which had hidden the covered bars in round 1); a button that something outside its element covers fails the test.

| Test (per page and width) | Light | Dark |
|---|---|---|
| Every action-bar button of the placement cases (top, bottom, left, right, small, scrolled, top-edge) on 505, 1253, 666 at 1440 and 1024 px: balloon shown, inside, top-most, not over its button, right text, gone after Escape and leave, keyboard focus | **6/6 tests, 264/264 buttons** (505: 44 and 46, 1253: 42 and 42, 666: 44 and 46), none covered | **6/6, 264/264**, none covered |
| Library button, preview zoom, field settings Close | 6/6 (18 controls) | 6/6 |
| Reachability: every shown bar button top-most at its centre, hovered by the real pointer, no scrolling, bar holding still; at 0/25/50/75/100 % and in the middle of every element taller than the frame | **8/8**: 505: 148 and 112 buttons (14 and 12 bars moved below the header), 1253: 36 and 36 (5 and 5 moved), 666: 80 and 94 (8 and 10 moved), Camino 99: 78 and 84 (**0 moved**, as in 1.7.0); 0 failures | **8/8**, the same counts |
| Context chip (Camino 99, "Edit related field settings") and link button (505, "Edit link: Page Content: Primary Button Link") | 1/1 | 1/1 |
| Field settings panel on 666 (timings below) | 6/6 | 5/6: the warm click showed its fields after **101 ms** against the "< 100 ms" check (load average about 15 at the time) |

Every balloon of a reachable bar went above its button, also on bars moved below the header (above them is the header,
and the balloon is in the top layer); the library button's went below (it sits at the frame's top). In round 1 the
same pages had 172 of 264 buttons covered per scheme; now 0.

Round 1, for the record: with Playwright's scrolling `hover()` 216 (light) and 264 (dark) button checks passed; with
raw moves only 92 of 264 buttons per scheme were reachable, 172 lay under Desiderio's sticky header (every bar of
page 1253). Those `covered-by-site` cases are gone: see the next section.

### Login-free component cases (Chromium, `Tests/E2E/icon-balloons-component.spec.js`, project `components`)

The real Visual Editor content element, Core's contextual edit trigger and this extension's injection pass, on a page
built for the hard cases: an element at the very top (bar pinned inside, balloon below), left and right edge, a
nested element, one inside `overflow: hidden` + `transform: translateZ(0)` + `isolation: isolate` + `z-index`, one
under a `position: sticky; z-index: 1000` site header, the last one at the bottom; at 1440 and 1024 px. **17/17
passed** (14 balloon cases, 3 bar-placement cases), plus 1 in `collection-rows-component.spec.js` (row toolbar
balloons, refusal line):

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

- **The context chip takes the hover from its element.** When the chip appears under a resting pointer (it sits at
  an editable text's top-left corner), the pointer is over the chip, not the element: the Visual Editor un-hovers the
  element and its action bar disappears until the pointer moves. Older than this work (the chip appeared at once
  before; now after the 250 ms dwell); the lab spec keeps its pointer off editable texts. Open point 8.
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
- The **link button** and the **context chip** on real pages: checked in round 2 (next sections). The chip appears on
  Camino's header (page 99): Desiderio's content blocks give their texts no related settings fields, so it does not
  appear on Desiderio pages.
- Firefox and Safari were not run (the suites are Chromium-only, as the extension's CI); the Popover API and
  `light-dark()` are supported in the versions TYPO3 14.3 supports, and `@supports` falls back to the dark balloon.

## Action bars clear of the site's header (round 2)

**The problem** (found in round 1): the Visual Editor puts an element's action bar on the element's top edge, and when
that edge is scrolled above the viewport it pins the bar at y = 0 (`#updateActionBar` in `ve-content-element.js`,
private). A site header that is `position: fixed` or `sticky` lies exactly there. On Desiderio pages the bar of every
element whose top was scrolled away was under the header; on page 1253 (tall elements) no bar could be reached at all.

**The fix, without patching the Visual Editor** (`Frontend/action-bar-placement.js`, rule in
`Shared/bar-occlusion.js`):

- *Measured, not named:* every element of the page whose computed `position` is `fixed` or `sticky` (outside the
  editor's own chrome), plus its absolutely or fixed positioned descendants (a mega menu hanging below a header). The
  list is rebuilt on DOM changes (throttled to 250 ms: a page that never stops changing must still be rescanned) and
  on resize; the boxes are read live on every placement, so a header that shrinks, grows, opens a menu or hides on
  scroll is followed (`ResizeObserver` on them, scroll in any scroller, resize, class or style changes of a bar). A box
  covering most of the viewport (a modal backdrop) is ignored; `pointer-events: none` still counts (Desiderio's
  outer sticky header lets the pointer through to its inner bar).
- *The rule:* below every box chained down from the top edge that overlaps the bar horizontally (a header, then a bar
  stuck below it; `scroll-padding-top` counts while such a box is there); above every box chained up from the bottom
  edge; sideways out of any other box by the shorter move; when top and bottom cannot both be met, the top wins: the
  bar stays reachable below the header. A bar stays a child of its element, so moving it never ends the hover.
- *Applied with the CSS `translate` property* on the bar; the vendor's `top`, `bottom` and `--_ve-action-bar-top` stay
  untouched and are simply measured again. A bar that needs no shift has no `translate`: on a site without fixed or
  sticky boxes nothing differs from the Visual Editor (Camino, page 99: 0 bars moved).
- The balloon follows the bar's real position (it measures its control every frame).
- *Two interactions found on the way:* (1) a bar moved onto one of this extension's own "Add entry" appenders
  (`ve-row-appender`, z-index 100000) was covered by it, and a pointer crossing it left the element and hid the bar
  (page 505 at 1024 px): such an appender now steps aside while the moved bar is shown, and the placement follows the
  appender's own moves; where the Visual Editor itself puts a bar, 1.7's arrangement stays. (2) the anchored entries
  panel lagged behind its trigger when the Visual Editor pinned the bar in its own scroll handler (see the tests
  below).

**Proof:** node `bar-occlusion.test.js` (11: header, chained bars, a hidden header, partial width,
`scroll-padding-top`, bottom bar, top wins, side boxes, a modal backdrop, a grid of header heights × bar positions
that never intersect); component: a bar pinned under a sticky header moves below it, holds still over 20 frames, every
button top-most, and returns when the header hides (1440 and 1024 px); no bar moves on a page without such boxes. Lab:
the reachability test in the table above (every shown bar button the top-most element at its centre and hovered by the
real pointer at its centre, without the page scrolling, at 0/25/50/75/100 % and in the middle of every element taller
than the frame; the bar holds still over 10 frames).

## Field settings open at once (round 2)

The owner opened the field settings ("Feld-Einstellungen", the sliders button) and saw "Wird geladen…" for a long
time. The planning thread measured afterwards: 307 ms from the first click to content on a quiet system (ten lazily
imported modules, then `?veFieldOptions=1&editMode=1&table=…&uid=…`, a full frontend request of about 160 ms), 57 ms
on the next element; the machine was overloaded and TYPO3's caches had just been flushed by the reseed.

**What changed** (`Frontend/field-chooser-warmup.js`, the panel's loading state):

1. The panel's module graph is imported once the edit frame is idle after `load` (`requestIdleCallback`, 3 s
   fallback) and at the latest when the pointer rests on an element. Measured on page 666: the panel module is
   requested about 2.9 s after domInteractive, after the frame's load event; no options request before an intent.
2. An element's field options are requested when the pointer rests on it or focus enters it for 250 ms; at most two
   requests in flight, a newer intent replaces a queued one; the shared promise cache hands the answer to the panel
   and the context chip (which uses the same dwell and limit now). The page-level collection index cannot replace the
   request: it names collection fields, the panel needs every field's values and items.
3. The panel paints at once with its header and a skeleton of rows; one live region says "Loading…" once (its text
   never changes); after 2 s a note (not live) says "The server is slow to answer. Still loading…" ("Der Server
   antwortet langsam. Es wird weiter geladen…"); after 10 s or on an error, *Try again* starts a new request
   (`fetchFieldOptions(..., {fresh: true})`). The Settings button is `aria-busy` while its module is still arriving.

**Numbers** (click to panel painted / to fields shown, in ms, measured in the page; delays added by route
interception):

| | Before (1.8 round 1) | After |
|---|---|---|
| Component, options +0 ms, click 500 ms after hovering | 30 / 30 | 29 / 29 |
| Component, options +1 s, click 500 ms after hovering | 30 / 1029 | 29 / 29 |
| Component, options +5 s, click 500 ms after hovering | 30 / 5030, no message | 30 / 30 |
| Component, options +5 s, cold click | 27 / 5042, "Loading…" only | 27 / 5027, "slow" note at 2027 |
| Lab 666, no delay, cold click (bar shown, clicked at once) | 307 (planning thread) | 122 / 438 (quiet, 18:xx); 173 / 286 (final dark run) |
| Lab 666, no delay, click 500 ms after hovering | 57 on the next element (planning thread) | 47 / 47 (quiet); 43 / 43 (final light); 45 / 101 (final dark, load average 15) |
| Lab 666, options +1 s / +5 s, cold click | - | 115-135 / 1252-1374; 117-134 / 5257-5400, "slow" note at 2069-2084 |
| Lab 666, modules +5 s, clicked right after load | - | 424-2145 / 424-2145 (the idle preload had already started; the button is `aria-busy` meanwhile) |
| Lab 666, overloaded host (load average 50-117, answers 5-20 s) | "Wird geladen…" for a long time (owner) | painted in 6-155 ms every time, "slow" note at about 2 s, fields when the answer arrived |
| Request storm: twenty elements crossed in about a second | (1.7: the chip fetched on every editable entered) | component 0 requests (resting on one: 1); lab 666: 0 requests for 21 elements |

The component "before" was measured on the unchanged code of `38d7cdb` with the same spec. The "under 100 ms
after hovering" holds on a quiet system; under the overloaded host the prefetch itself waited for the server, which
is why the spec's < 100 ms check failed once in the first final run and passed in the next.

## The three component tests that were red

All three failed the same way on unchanged 1.7.0 with Core 14.3.12 and Visual Editor 1.12.0. What each asserts, why
it failed, and what was wrong:

| Test | Asserts | Why it failed | Wrong was | Fix |
|---|---|---|---|---|
| `action-bar-labels-component` "the caption stays while the pointer moves onto it inside the bar" | caption mode: the name of the pointed button stays while the pointer moves down into the reserved caption row and along it | Visual Editor 1.12 added its own absolutely positioned `.action-bar::after` (a pointer bridge to the frame). Caption mode used the bar's `::after` as its reserved row: the row vanished (bar 30 px instead of 43 px), captions overlapped the icons, and on touch our rule even removed the vendor's bridge | **the code** | the row is reserved as bottom padding (`0181891`) |
| `action-bar-labels-component` "#7/#10 anchored layout … scrolls with the element" | the anchored entries panel follows the Entries button when the page scrolls | 1.12 pins the bar at the viewport's top once its element's top scrolls away, so the trigger no longer moves by the scroll distance; and the panel re-anchored before the Visual Editor had moved the trigger, so it lagged 14 px behind | **both**: the test's assumption was outdated; the code lagged | `ViewportTracker` re-runs two frames after a scroll (`8dae374`); the test checks the panel against its trigger (`d44979f`) |
| `field-chooser-component` "pending, invalid and active multi-frame saves block structure" | an invalid field blocks every structural action (Add disabled) | 1.12's `invalidCount` counts only invalid fields that also have a staged change ("unchanged fields are not saved"); the test marked a field invalid without changing it | **the test** (the extension follows the editor's own save rule) | the test stages a change on the invalid field and asserts that an invalid unchanged field no longer blocks (`d44979f`) |

A fourth test, "inspector, tray and anchored render the same actions", had the same outdated "moves with the scroll"
assertion and now checks the panel against its trigger as well.

## Screenshots

`docs/reports/2026-12-overhaul/img-visual-editor-balloons/`, one final set (round 1's `covered-by-site` shots are
gone):

- `component-<case>-<light|dark>.png`: top, bottom, left, right, nested, clipped, sticky-header (balloon of "Add
  content element"); `component-pinned-under-sticky-header-<1440|1024>.png`: a pinned bar moved below a sticky header;
- `lab-<page>-<width>-<case>-<light|dark>.png`: the full backend window, the last reachable button of each placement
  case hovered (top, bottom, left, right, small, scrolled, top-edge) on pages 505, 1253 and 666;
- `lab-<page>-<width>-reach-middle-of-uid-<uid>-<scheme>.png`: the middle of every element taller than the frame
  (1253's tall rich-text element included), its bar below Desiderio's header;
- `lab-<page>-<width>-library-button|library-loupe|field-settings-close-<scheme>.png`;
- `lab-99-1440-context-chip-<scheme>.png`, `lab-505-1440-link-button-<scheme>.png`;
- `lab-666-panel-slow-server-<scheme>.png`: the field settings panel 2.3 s into a 5 s answer (skeleton and the
  "slow" note).

![Clipped container: the balloon leaves the overflow:hidden box](img-visual-editor-balloons/component-clipped-light.png)
![Top edge, dark: below the pinned bar](img-visual-editor-balloons/component-top-dark.png)
![Page 1253 at 1440 px: the bar of the tall element moved below Desiderio's header](img-visual-editor-balloons/lab-1253-1440-top-light.png)
![Page 666, dark backend](img-visual-editor-balloons/lab-666-1024-left-dark.png)
![Field settings 2.3 s into a 5 s answer](img-visual-editor-balloons/lab-666-panel-slow-server-light.png)
![Context chip on Camino](img-visual-editor-balloons/lab-99-1440-context-chip-light.png)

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
| `composer test:unit` | 209 tests, 983 assertions, OK |
| `composer test:functional` (sqlite) | 198 tests, 2061 assertions, green (round 1 fixed `UserSettingsOverrideTest`, which did not load `rte_ckeditor`); 1 deprecation notice in `PageEditToolbarListenerTest` (untouched) |
| `composer test:js` (node) | 142 tests, OK (new: `balloon-placement` 9, `editable-overrides-css` 5, `bar-occlusion` 11) |
| Component specs (Chromium) | **120 of 120 pass**: 87 existing (6 updated: removed `title`s, the `icons` mode, three Visual Editor 1.12 assumptions), 17 balloon and bar placement, 8 panel loading, 7 rich text, 1 row toolbar |
| Lab specs (after the reseed) | balloons, reachability, chip and link button, panel: light **28/28**, dark **27/28** (the one: 101 ms against < 100 ms under load); rich text 3/3 (round 1) |

The component harness did not boot at all with Core 14.3.12 (the contextual edit trigger now imports
`@typo3/backend/utility/top-level-module-import.js`, `confirm-delete` pulls `@typo3/backend/severity.js`); two import
map entries fix it (`118255f`). The existing suite had therefore been red in this environment before this work.

How the lab runs were made (all after `~/lab-backups/2026-12-05/reseed-done.txt`, 18:04): a one-run admin `ve-balloons-e2e` created with `backend:user:create` from environment
variables inside the container, the password generated there into a 0600 file, copied to a 0700 temporary host folder
for the run only, passed to Playwright as an environment variable, never printed or passed as an argument. After every
run (also failed ones) the user, its sessions, locks and dashboard rows were deleted and the folder removed; each run
logged "rows left: 0". Nothing was saved through the editor; no scratch page was needed (the chip and the link button appear on real pages;
focusing a link label places the caret only, and the spec checks that nothing was staged). Playwright wrote to private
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

In the clone (first in `7b14316`, extended in round 2), the places the 1.7.0 release commit changed: `CHANGELOG.md` (`## [1.8.0] — not
released yet (prepared 2026-12-05)` with behaviour changes, Added, Fixed, Tests), `Documentation/guides.xml`
(release 1.8.0, version 1.8), `Documentation/Index.rst` (1.8.0), `Documentation/Compatibility.rst` (tested with
visual-editor 1.12.0 and TYPO3 14.3.12, a 1.8.x row, the balloon attributes in the action-bar audit). Documentation:
`Usage.rst` (label modes, "Text balloons on icon-only buttons", "Action bars stay clear of the site's header",
"Field settings open at once", "Rich text while editing"), `Configuration.rst`
(`tx_visualeditor_actionLabels` default `balloon`), `README.md`. Before releasing: set the date, tag `v1.8.0`, push
the branch, and require `^1.8` in the lab.

## Open points

1. **Stored `caption`**: users who saved their settings since 1.6 keep `caption`. If the owner wants balloons for
   everyone, set `setup.override.tx_visualeditor_actionLabels = balloon` for the editor groups, or decide on an
   upgrade wizard (not written).
2. **Edge margins `0` instead of `revert-layer`** (accepted in the design review).
3. **`lab-link.sh`** should clear `/tmp/opcache` when linking, not only on `--relink`.
4. **Strict WCAG 1.4.13 hoverable** (above), if wanted.
5. Upstream: the Visual Editor binds `title` and `aria-label` to the same text on its bar buttons; a `title`-free
   template upstream would make the emptying here unnecessary. And its pinned bar could take sticky headers into
   account itself (`#updateActionBar`); this extension's placement would then find nothing to do.
6. The bar placement moves bars out of fixed and sticky boxes only; content of the page that stacks above a bar by
   its own `z-index` in normal flow is not handled (not met on the lab's pages).
7. Firefox and Safari were not run.
8. The context chip under a resting pointer takes the hover from its element (above); a fix would place the chip
   beside the pointer or keep the element hovered while the pointer is on its chip.
