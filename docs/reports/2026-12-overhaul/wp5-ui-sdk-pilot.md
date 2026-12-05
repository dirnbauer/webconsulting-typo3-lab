# WP5 pilot: Desiderio and Vercel's UI SDK

Written 2026-12-04 by the planning thread (Fable 5.2). Pilot gate of the overhaul concept
(`docs/plans/2026-12-04-installation-overhaul-concept.md`, D10 and section 8).

**Result: the gate is not passed for the SDK's components. Its single behaviours pass.** Nothing in Desiderio
was changed for this pilot; the measurements were made in a scratch directory.

## What was tested

- `@ui-sdk/core` 0.1.0-beta.24 and `@ui-sdk/web` 0.1.0-beta.24 (Apache-2.0, beta), with the documentation
  shipped inside the packages.
- Bundles built with esbuild 0.28 (ES2022, minified), compared with the vendor's own no-build files in
  `@ui-sdk/web/browser`.
- Today's baseline: `Resources/Public/Js/desiderio.js`, minified the same way.

## How the SDK works on server-rendered pages

- `@ui-sdk/web` is custom elements in the light DOM. A component is a set of wrapper tags around your own
  markup (`<ui-accordion-trigger><button>…</button></ui-accordion-trigger>`); `createParts` registers the same
  primitives under tag names of your own and can bind a part to an inner element.
- There is no way to bind a component to existing elements without wrapper tags. Templates stay static HTML,
  but every template that uses a component changes shape.
- The server has to write the starting state itself (`hidden`, `aria-expanded`); the SDK takes over once its
  module has run. Before that nothing opens — the same as Desiderio's own script today.
- The SDK adds a small stylesheet to the page at run time. A Content Security Policy without `'unsafe-inline'`
  for styles needs a `csp-nonce` meta tag.
- Parts own their `data-slot`. The accordion writes `accordion-panel` where shadcn, and Desiderio's classes,
  say `accordion-content`.
- Besides components, `@ui-sdk/core` exports about 118 helpers. Many work on an element without any
  component (`bindPanel`, `bindLayer`, `position`, `keepFocus`, `animateIn`, `announce`, `registerShortcut`).

## Size

| What | Minified | gzip |
|---|---|---|
| **Today: all of `desiderio.js`** (accordion, tabs, gallery, theme, three-level menus, Priority+, search suggestions, consent, pricing, Powermail validation, scroll controls, dialog, video) | 44.5 KB | **13.4 KB** |
| SDK accordion alone | 62.7 KB | 23.6 KB |
| SDK accordion, tabs, dialog, navigation menu, carousel in one file | 251.8 KB | **90.5 KB** |
| The same five from the vendor's no-build files (47 files) | 250.1 KB | 99.1 KB |
| Shared runtime once a popup component is used (largest chunk) | 226.3 KB | 81.1 KB |

Per component from the vendor's files, with everything it loads: accordion 30 KB, collapsible 28 KB, tabs
38 KB, carousel 45 KB, navigation menu 61 KB, dialog 63 KB, menu 81 KB (all gzip).

Single helpers, imported from `@ui-sdk/core` and tree-shaken:

| Helper | gzip | Does |
|---|---|---|
| `keepFocus` | 0.3 KB | keeps focus through a DOM move |
| `createFocusRecovery` | 0.6 KB | focus when the focused item is removed |
| `animateIn` / `animateOut` | 1.0 KB | enter and exit transitions that are waited for |
| `createTypeahead` | 1.1 KB | find an item by typing |
| `bindDrag` | 1.1 KB | pointer drag with capture and threshold |
| `bindPanel` | 1.8 KB | height transition, focus, find in page for a panel |
| `bindLayer` | 2.1 KB | dismissal: outside press, Escape, innermost first |
| `position` | 5.8 KB | popup placement with collision handling |
| `createReorder` | 7.3 KB | reorder by pointer and keyboard |

## What Desiderio already does

- The **Accordion element is native HTML**: `<details name="…">`, exclusive groups by the `name` attribute, no
  script, find in page opens a closed item in the browser itself. The SDK accordion would replace that with
  24–30 KB of script that does less before it has loaded.
- The header's menus were measured at 1040, 1280 and 1920 px: no panel leaves the viewport. The collision
  handling of `position` has nothing to fix there today.
- All 1,215 unit tests, the contrast audit and axe pass on the current behaviour (run today for WP6).

## Verdict by criterion

| Criterion of the concept | Components | Single helpers |
|---|---|---|
| Template still works with JavaScript off | same as today | same as today |
| Keyboard and screen reader at least as good | likely, not shown: no gap found in today's behaviour | to be shown per helper |
| Bundle size | **fails**: five behaviours cost 6.8 times all of today's script | passes: 0.3–7 KB each |
| Templates unchanged, `data-d-*` hooks kept | **fails**: wrapper tags in every template, `data-slot` names differ | passes |
| Beta risk contained | every element depends on the beta | one generated file depends on it |

## Recommendation

1. **Do not move the existing behaviours of the public site to SDK components.** The site would load about
   77 KB more script (gzip) on every page, because the header menu is on every page, for behaviour that passes
   its tests today.
2. **Use single helpers where Desiderio has a real gap**, bundled by Desiderio's own build into one generated
   file (as `prism-lite.js` and `hljs-lite.js` are), bound to the existing `data-d-*` markup. Candidates, each
   to be justified by a failing case first: `bindLayer` for one dismissal order across menu, suggestions and
   dialog; `announce` for copy link and filter results; `registerShortcut` for a search shortcut;
   `animateIn`/`animateOut` for alerts and toasts.
3. **Use whole components only for elements Desiderio does not have**, loaded on the pages that use them:
   a carousel with drag and autoplay, a combobox for search, date and file inputs in forms. Each is a new
   element and a size decision of its own.
4. **Use the SDK freely in the backend.** Form Studio (WP4) needs reorder by pointer and keyboard for pages
   and fields, a tree for the outline and popups; that is what the SDK is best at, and script size does not
   matter in the backend. This is where the first real adoption should happen.

## Decision needed

| Option | Effect |
|---|---|
| **A. Lean adoption (recommended)** | points 2–4 above; the public site stays at about 13 KB of behaviour script |
| B. Components everywhere | every interactive template rewritten around wrapper tags, about +77 KB gzip per page, beta API in 244 elements |
| C. Wait for the SDK's general release | nothing changes now; measure again then |

**Decided by Kurt on 2026-12-04: keep the current version.** Desiderio's behaviours stay as they are and the
SDK is not added to the public site. WP5 is closed without a change to Desiderio. Form Studio's outline
reorders with code of its own (pointer and keyboard, tested), so nothing there depends on the SDK either.
A later look is worth it once the SDK has a general release; the measurement below repeats in a minute.

## How to repeat the measurement

```bash
mkdir /tmp/uisdk && cd /tmp/uisdk && npm init -y
npm install --save-exact @ui-sdk/core@0.1.0-beta.24 @ui-sdk/web@0.1.0-beta.24
printf 'import "@ui-sdk/web/%s";\n' accordion tabs dialog navigation-menu carousel > five.js
npx esbuild five.js --bundle --format=esm --minify --target=es2022 | gzip -9c | wc -c
```
