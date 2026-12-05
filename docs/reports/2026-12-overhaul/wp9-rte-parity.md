# WP9: Rich text in the editors looks like the page

2026-12-05, two rounds. Desiderio branch `overhaul/2026-12` and lab branch `overhaul/2026-12`, both uncommitted.
Round 2 follows the planning thread's design review: the `desiderio` preset shows the content blocks' look, inline
code survives in the `default` preset, "Muted" is fixed on the page, and tables are tested.

## The answer to the owner's question

> The RTE in the backend should be formatted similar to the frontend; is the problem the Visual Editor or the RTE configuration with CSS?

Both, and both are CSS, in two different places:

1. **The Visual Editor** loads the page's CSS but puts the text into a CKEditor
   (`div.d-richtext > ve-editable-rich-text > div.ck-editor > div.ck-editor__main > div.ck-content > p …`).
   Desiderio's rules written as "children of the wrapper" (`.d-richtext > * + *`) no longer reached the paragraphs, and
   CKEditor's own content defaults won where Desiderio had nothing of equal weight. The lighter text colour had a third
   cause: a Desiderio token rule that did not match inside the editor's wrapper elements.
2. **The backend form** had no Desiderio stylesheet: the presets set no `contentsCss`, so the editor showed TYPO3's
   default `contents.css` on top of the backend's Bootstrap styles.

Both are fixed in Desiderio. The form now shows, per preset, the look its fields have on the page: content-block fields
(preset `desiderio`) the look most content blocks share, core content, news and blog (preset `default`) the classic
content typography. The published page changed only where intended: "Muted", and the markup of CKEditor tables.

## Causes, with evidence

Measured with `Tests/E2E/support/rte-parity-measure.mjs`: computed styles of 22 properties for every element of the
rich text (elements paired by tag and class) and for 39 selectors, page against editor. Page 1253
(`/content-types/rte-combinations`, tt_content 216114, Split Text & Media) unless said otherwise.

| Cause | Evidence |
|---|---|
| Child combinators stop at `ve-editable-rich-text` | `.textmedia__richtext.d-richtext > * + *` and `> * + :is(h2…h6)`: h3 `margin-top` 24px on the page, 0 in the editor (14 h3, 12 h4, 11 h6, 9 h5, 12 blockquotes). |
| CKEditor's content defaults (`editor.css` of rte_ckeditor) | `.ck-content { color; font-family: Helvetica…; line-height: 1.5 }`, `.ck-content blockquote` (5px bar, 1.5em padding, italic), `code` (grey background), `pre`, `hr`, `figure.table`. |
| CKEditor's inline editable (0-3-0) | `.ck.ck-editor__editable_inline > :first-child { margin-top: 12px }`, `[dir=ltr] { text-align: left }`. |
| List marker on its own line | `span.ck-list-bogus-paragraph { display: block }` against Desiderio's `list-style-position: inside`. |
| **The lighter text colour** | `22-modern-base.css` darkens the muted ink of the page's opening section (`--muted-foreground: color-mix(in oklch, var(--d-muted-ink) 80%, var(--foreground))`, so text over the header glow keeps AA) through `.desiderio-corporate-template__content > .desiderio-section:first-of-type`. In the Visual Editor every content element sits in a `<ve-content-element>`, so the rule did not match: `oklch(0.542 0 0)` instead of `oklch(0.4626 0 0)`. |
| Form: no content stylesheet | `contentsCss` came only from `EXT:rte_ckeditor/Configuration/RTE/Editor/Base.yaml`. |
| Form: the backend's own CSS | Bootstrap's reboot (`p { margin-bottom: 1rem }`, `.lead { font-weight: 300 }`, pink `code`), TYPO3's `!important` rules (`.text-code, code`, `.text-muted`, the key-cap `kbd`), and its `.table` component, which hits CKEditor's `figure.table`. |

How TYPO3 14.3 loads `contentsCss`: `CKEditor5Migrator::migrateContentsCssToArray()` normalises the list;
`ckeditor5.js` (`prefixAndLoadContentsCss()`) fetches each file, `css-prefixer.js` prefixes every selector with
`#<editor id> .ck-content` (a leading `body`, `html` or `:root` becomes that prefix), and the sheet is adopted into the
backend document. A preset that imports `Editor/Base.yaml` appends to its list
(`ArrayUtility::replaceAndAppendScalarValuesRecursive`), so TYPO3's `contents.css` always loads first.

## What changed

### Visual Editor (Desiderio; round 1, unchanged in round 2)

- `Build/Scripts/lib/richtext-css.mjs` copies every rule scoped to a rich-text wrapper (`.d-richtext`,
  `.ce-fsc__richtext`, `.ce-bodytext` and the 121 BEM classes that stand next to `d-richtext` in the templates), with
  `.ck-content.ck-editor__editable` inserted after the wrapper. Each copy is two classes heavier than its original, so
  Desiderio's rules keep their order and win over CKEditor (0-1-1 content defaults, 0-3-0 inline editable).
  - Copies of the partials go to the end of `desiderio.css` (80 rules).
  - Copies of a content block's rules go into a generated section at the end of its own `frontend.css` (126 files),
    because Content Blocks loads that file only with the element.
  - Wrappers that lay out their blocks (`display: grid; gap`) pass that layout to the editable; section-wide text
    rules are copied too.
- `25-richtext-editing.css`: the editable root inherits the wrapper's type; CKEditor's first/last-child margin and its
  quote, code, pre, hr and table defaults go back to the page's layered styles (`revert-layer`); the list marker stays
  on the line. Editing affordances stay.
- `22-modern-base.css`: the opening-section rule also matches inside `ve-content-element` (separate selectors, so the
  page keeps its specificity).

### Backend form: two content stylesheets (Desiderio, round 2)

Generated by `build-desiderio-css.mjs`. Every rule is rooted at `body:not(#desiderio-rte)`, which rte_ckeditor turns
into `#<id> .ck-content:not(#desiderio-rte)`: one id above `contents.css`, Bootstrap and CKEditor. Each file carries
the theme tokens its rules use (colours as `light-dark()`, so the editing area follows the backend's light, dark and
auto scheme) and the default preset's fonts:

| File | Preset | Fields | Built from |
|---|---|---|---|
| `Resources/Public/Css/rte-contents-desiderio.css` (10.9 KB) | `desiderio` | every content-block rich-text field | `rte-contents/base.css`, `24-richtext-lists.css`, **the vote over the content blocks' own `frontend.css`** (below), the text rules of `22-modern-base.css`, `27-richtext-style-classes.css`, `rte-contents/editor.css`, `rte-contents/content-blocks.css` |
| `Resources/Public/Css/rte-contents-classic.css` (19.5 KB) | `default` (lab) | core content, news, blog | `rte-contents/base.css`, the `.ce-frame` and `.ce-bodytext` rules of the Tailwind components layer, `10-classic-content.css`, the text rules of `22-modern-base.css`, `24-richtext-lists.css`, `rte-contents/editor.css`, `rte-contents/classic.css` |

`rte-contents/base.css` is the page's base for rich text inside the backend: Tailwind's preflight values, `revert`
for what the preflight leaves alone, and counters to the backend's heading font and size, Bootstrap's `.lead` and
`.small`, the key-cap `kbd`, and TYPO3's `.table` component on CKEditor's `figure.table`. On the page the same class
meets Tailwind's `.table` utility, so the figure shows `display: table` here too.

#### The look the content blocks share (the vote)

`richTextProfile()` reads each content block's own rich-text rules as target → property → value. It keeps only rules
at the top level, scoped to the block's wrappers, without variants (`--`) or hover/focus, and leaves out the
wrapper's placement (margins, width, position).

`sharedRichTextLook()` then decides per target and property: when more content blocks set it than leave it to the
page's base, the value most of them use wins; otherwise the page's base stays.

Headings are voted among the 13 blocks that style headings at all: accessibility-statement, accordion, callout,
content-columns, content-grid, content-highlight, content-sidebar, faq, how-to-steps, legal-disclaimer, tabs, textmedia
and timeline. The other 107 have no heading rule, so a heading in their rich text renders as body text (open point 2).
120 content blocks render `d-richtext` in all.

The result:

- text in the muted ink at `text-sm`, the page's base line height;
- paragraphs `margin-block: 0 var(--d-spacing-sm)`, list items `margin-block-end: var(--d-spacing-2xs)`, first and
  last block without outer margin;
- links in `--d-link`, underlined, offset 2px;
- headings h2–h6 in the foreground ink, semibold, snug, all at `text-base`, 24px (`--d-spacing-lg`) after a block;
- everything else (quotes, code, kbd, mark, small, cite, tables) as the page's base gives it, since no content block
  styles it, plus the Style class "Muted" of `27-richtext-style-classes.css`.

Agreement per property. "No rule" means the element leaves the property to the page's base; properties that nearly
every element leaves alone are not listed.

| Target | Property | Chosen value | Agree | Others |
|---|---|---|---|---|
| `(root)` | color | `var(--muted-foreground)` | 82/120 | `var(--d-muted-foreground)`: 5 (header-profile, hero-carousel, hero-dual-cta, imprint, mega-menu); `var(--foreground)`: 1 (alert); no rule: 32 |
| `(root)` | font-size | `var(--d-text-sm)` | 71/120 | `var(--d-text-base)`: 4 (cta-banner, cta-gradient, job-card, team-member); `1.0625rem`: 1 (content-highlight); `clamp(1rem, 0.95rem + 0.18vw, 1.125rem)`: 1 (feature-tabs); no rule: 43 |
| `(root)` | line-height | (page base) | 80/120 | `var(--d-leading-relaxed)`: 33; `var(--d-leading-normal)`: 7 |
| `(root)` | overflow-wrap | (page base) | 109/120 | `break-word`: 10; `anywhere`: 1 (accordion) |
| `(root)` | text-wrap | (page base) | 112/120 | `pretty`: 8 |
| `> :first-child` | margin-block-start | `0` | 115/120 | no rule: 5 |
| `> :last-child` | margin-block-end | `0` | 115/120 | no rule: 5 |
| `> *` | margin-block-end | (page base) | 109/120 | `0`: 11 |
| `> *` | margin-block-start | (page base) | 109/120 | `0`: 11 |
| `> * + *` | margin-block-start | (page base) | 108/120 | `var(--d-spacing-sm)`: 10; `var(--d-spacing-md)`: 2 (brand-story, content-sidebar) |
| `> * + h2` | margin-block-start | `var(--d-spacing-lg)` | 5/13 | `var(--d-spacing-md)`: 3 (accordion, faq, how-to-steps); no rule: 5 |
| `> * + h3` | margin-block-start | `var(--d-spacing-lg)` | 5/13 | `var(--d-spacing-md)`: 3 (accordion, faq, how-to-steps); no rule: 5 |
| `> * + h4` | margin-block-start | `var(--d-spacing-lg)` | 5/13 | `var(--d-spacing-md)`: 3 (accordion, faq, how-to-steps); no rule: 5 |
| `> * + h5` | margin-block-start | `var(--d-spacing-lg)` | 5/13 | `var(--d-spacing-md)`: 3 (accordion, faq, how-to-steps); no rule: 5 |
| `> * + h6` | margin-block-start | `var(--d-spacing-lg)` | 5/13 | `var(--d-spacing-md)`: 3 (accordion, faq, how-to-steps); no rule: 5 |
| `a` | border-radius | (page base) | 109/120 | `var(--d-radius-sm)`: 11 |
| `a` | color | `var(--d-link)` | 113/120 | `var(--d-link-on-muted)`: 5 (content-carousel, cta-banner, feature-highlight, mega-menu, team-cta); `var(--d-link-on-muted, var(--d-link, var(--primary)))`: 2 (callout, timeline) |
| `a` | overflow-wrap | (page base) | 109/120 | `anywhere`: 11 |
| `a` | text-decoration-color | (page base) | 109/120 | `color-mix(in oklch, currentColor 45%, transparent)`: 11 |
| `a` | text-decoration-line | `underline` | 120/120 |  |
| `a` | text-decoration-thickness | (page base) | 109/120 | `1px`: 11 |
| `a` | text-underline-offset | `2px` | 110/120 | `0.22em`: 10 |
| `h2` | color | `var(--foreground)` | 10/13 | no rule: 3 |
| `h2` | font-size | `var(--d-text-base)` | 5/13 | `var(--d-text-xl)`: 3 (content-highlight, tabs, textmedia); `var(--d-text-sm)`: 2 (callout, timeline); `var(--d-text-lg)`: 1 (content-columns); no rule: 2 |
| `h2` | font-weight | `var(--d-weight-semibold)` | 11/13 | no rule: 2 |
| `h2` | line-height | `var(--d-leading-snug)` | 11/13 | no rule: 2 |
| `h3` | color | `var(--foreground)` | 12/13 | no rule: 1 |
| `h3` | font-size | `var(--d-text-base)` | 8/13 | `var(--d-text-lg)`: 3 (content-highlight, tabs, textmedia); `var(--d-text-sm)`: 2 (callout, timeline) |
| `h3` | font-weight | `var(--d-weight-semibold)` | 13/13 |  |
| `h3` | line-height | `var(--d-leading-snug)` | 11/13 | no rule: 2 |
| `h4` | color | `var(--foreground)` | 10/13 | no rule: 3 |
| `h4` | font-size | `var(--d-text-base)` | 9/13 | `var(--d-text-sm)`: 2 (callout, timeline); no rule: 2 |
| `h4` | font-weight | `var(--d-weight-semibold)` | 11/13 | no rule: 2 |
| `h4` | line-height | `var(--d-leading-snug)` | 11/13 | no rule: 2 |
| `h5` | color | `var(--foreground)` | 10/13 | no rule: 3 |
| `h5` | font-size | `var(--d-text-base)` | 9/13 | `var(--d-text-sm)`: 2 (callout, timeline); no rule: 2 |
| `h5` | font-weight | `var(--d-weight-semibold)` | 11/13 | no rule: 2 |
| `h5` | line-height | `var(--d-leading-snug)` | 11/13 | no rule: 2 |
| `h6` | color | `var(--foreground)` | 10/13 | no rule: 3 |
| `h6` | font-size | `var(--d-text-base)` | 9/13 | `var(--d-text-sm)`: 2 (callout, timeline); no rule: 2 |
| `h6` | font-weight | `var(--d-weight-semibold)` | 11/13 | no rule: 2 |
| `h6` | line-height | `var(--d-leading-snug)` | 11/13 | no rule: 2 |
| `li` | margin-block-end | `var(--d-spacing-2xs)` | 110/120 | `0`: 1 (content-columns); no rule: 9 |
| `li + li` | margin-block-start | (page base) | 109/120 | `var(--d-spacing-2xs)`: 10; `var(--d-spacing-1)`: 1 (content-columns) |
| `p` | margin-block-end | `var(--d-spacing-sm)` | 110/120 | no rule: 10 |
| `p` | margin-block-start | `0` | 110/120 | no rule: 10 |

`Build/Scripts/build-desiderio-css.mjs` runs the vote on every build, so the stylesheet follows the elements' CSS; the
JavaScript test fails when the generated file is stale.

#### `contentsCss` in the presets

- `Configuration/RTE/Desiderio.yaml`: `rte-contents-desiderio.css`.
- Lab, `packages/site_package/Configuration/RTE/Default.yaml`: `rte-contents-classic.css`.

### Inline code and what else the `default` preset dropped (lab, round 2)

Found by query, not guessed (`rte-roundtrip.mjs`, `classicSample()`). The stored HTML of the 905 core text, text &
media and text & pic records and news uses 36 tag/attribute features. Eight records cover all of them: tt_content 90654,
161842, 161701, 1674, 125, 1394, 221264 and 161776. Their text, joined, went into a scratch record.

TYPO3's `default` preset dropped these on load, so the next save removed them:
- 39 `code`;
- 1 `kbd`;
- the highlighting classes `span.tok-c/-f/-k/-p/-s/-v` inside `pre`;
- the heading class `h2.article__minor` (6) and `h2[id]` (1).

`Default.yaml` now imports CKEditor's Code plugin and adds `code` to the toolbar, as Desiderio's preset does.
`htmlSupport.allow` keeps `kbd`, `code`, `span` with `tok-*` classes and the heading class and id. After the change
none of these is lost.

### Round trip (scratch records, both presets)

`Tests/E2E/support/rte-roundtrip.mjs` creates a scratch page (a copy of page 1253's row next to it, hidden in menus)
with two records. For each record it:
1. opens it in the form and reads what CKEditor holds;
2. saves without a change (A);
3. opens it again, lets CKEditor write its own serialisation (`setData(getData())`, which any edit does) and saves (B);
4. compares the stored HTML with the original.

Afterwards the rows are removed for good: no soft-deleted row, and the history, log, reference index, lock, Solr and
StaticFileCache queue rows go too (checked: 0 rows left).

A and B gave the same result: **a save changes the text even without an edit**, in both presets, because TYPO3 stores
what CKEditor serialises.

| Preset | Text | Before round 2 | After round 2 (still changed by a save) |
|---|---|---|---|
| `default` | 8 real records joined + the seed table | loses 39 `code`, `kbd`, 14 `span.tok-*`, 6 `h2.article__minor`, `h2[id]`; plus all changes on the right | `em` → `i` (4); 56 more `li[data-list-item-id]`; `<li><p>` → `<li>` (14 `p`); a stored bare `<table>` gains the `figure.table` wrapper |
| `desiderio` | page 1253's text + the seed table | no losses | `em` → `i` (30); 60 `li[data-list-item-id]` added; `span[lang]` gains `dir="ltr"` (10); `cite`/`a` nesting reordered (cite 12 → 16); adjacent lists merged (ol 11 → 9, ul 9 → 8) |

The planning thread had accepted the merged lists and the reordered nesting. Not accepted yet, so said plainly:
**every save turns `<em>` into `<i>` and adds a `data-list-item-id` to every list item**, in both presets.

I tried TYPO3's own fix (`processing.HTMLparser_db.tags.i.remap: em` and `tags.li.allowedAttribs`). It converted only
6 of 30 italics, because nested blocks take another path through the parser, and it left the ids. I reverted it
(open point 1).

The seed table (`figure.table` + `figcaption`) survives a save unchanged. A table written as `<table><caption>` is
rewritten to that form on the first save.

### "Muted" on the page (Desiderio, round 2: the intended change of the published page)

`Resources/Private/Css/desiderio/27-richtext-style-classes.css` is a new partial, also copied for the Visual Editor
and included in the `desiderio` form stylesheet:

- `.d-richtext .text-muted { color: var(--muted-foreground) }`. Before, the Style class met Tailwind's utility
  `.text-muted { color: var(--muted) }`, a surface colour.
- CTA Banner, CTA Gradient and Callout paint their own surface and text colour but no muted ink for it. There "Muted"
  keeps the element's text colour (`color: inherit`).

Measured with `Tests/E2E/support/rte-muted-contrast.mjs`: a `span.text-muted` goes into every content-block rich text
of 11 pages (page 1253 and the 10 element-library pages) and is measured against the surface behind it (for
gradients, the worst colour stop), light and dark:

| | Light before | Light after | Dark before | Dark after |
|---|---|---|---|---|
| Rich texts measured | 314 | 314 | 314 | 314 |
| Below 4.5:1 | 303 | 10 | 281 | 10 |
| Lowest contrast | 1.0:1 | 3.85:1 | 1.0:1 | 3.68:1 |
| Lowest contrast where the element's own text meets 4.5:1 | – | **4.61:1** | – | **5.12:1** |
| Quieter than the surrounding text | – | 6 | – | 6 |
| Same as the surrounding text | – | 298 | – | 298 |

- **Page 1253:** the 9 Muted phrases went from `oklch(0.97 0 0)` (about 1.1:1) to `oklch(0.4626 0 0)` (7.0:1 light,
  9.3:1 dark). Nothing else on the page changed (all 394 elements compared with round 1's measurement).
- **The 10 still below 4.5:1** are CTA Banner (9) and CTA Gradient (1). There Muted now equals the element's own text,
  which is itself below AA: 4.21–4.32:1 light, 3.68–3.81:1 dark (open point 4).
- **"Quieter than body text"** holds in the 6 elements whose text is in the foreground ink (alert, feature highlight,
  content highlight, content sidebar ×2, tabs). In the other 298 the text already *is* the muted ink at 4.6–5:1. A
  lighter grey would fall below 4.5:1, so Muted matches it there. That is the limit AA sets, not a missing rule.

### Tables (round 2)

- **Seed:** `Classes/Data/RteCombinationFixtures.php` appends `TABLE_FIXTURE` after the 100 blocks: a caption, a header
  row of three `th` and two body rows. It is written the way CKEditor stores it (`figure.table`, `thead`, `figcaption`),
  so the final reseed brings it to page 1253 and a save leaves it alone. `RteCombinationFixturesTest` checks the 101
  blocks, the header row, the caption and the two rows.
- **Frontend:** the existing fixture test failed on the new table. It showed two real gaps for every CKEditor table on
  the page, both in Desiderio's `lib.parseFunc_RTE` (`Configuration/Sets/Desiderio/setup.typoscript`):
  - `figcaption` was not allowed, and `figure`/`figcaption` were not treated as blocks, so the page got empty
    `<p></p>` before the figure and before the caption;
  - cell text was wrapped in `<p>`.

  It now matches TYPO3 14's own `lib.parseFunc_RTE` (`EXT:frontend`): `figcaption` allowed, `figure` and
  `figcaption` as external blocks, no `<p>` in cells. This changes the published page only for rich text with a table
  or figure (2 classic records in the lab).
- **Measured** with `Tests/E2E/support/rte-table-cases.mjs`: a scratch page with a paragraph and the seed table in both
  presets, light and dark, removed afterwards.

| Preset | Visual Editor vs page | Backend form vs page |
|---|---|---|
| `default` (classic) | 4 values: the caption's 1px nested-editable frame (CKEditor's editing affordance) | **0** |
| `desiderio` (Split Text & Media) | 4 values: the same caption frame | 53 values, all from Split Text & Media's own size, ink and rhythm (see page 1253); 0 table-specific |

Screenshots: `img-rte-parity/table-{default,desiderio}-{frontend,visual-editor,backend-form}-{light,dark}.png`. They
also show open point 3: content blocks give tables no style at all, so cells run into each other on the page and,
faithfully, in both editors.

## Before and after

### Page 1253, Split Text & Media (preset `desiderio`)

Values that differ from the published element, given as selector / element values. "Selector" is the first match of 39
selectors × 22 properties; "element" is all 384 paired elements × 22 properties.

| Comparison | Before (round 1 start) | Round 1 | Round 2 |
|---|---|---|---|
| Visual Editor (on load / after a click / dark theme) | 65 / 809 | 1 / 12 | 1 / 12 |
| Backend form vs the published element | 248 / 3114 | 133 / 1578 | **82 / 1157** |
| Backend form vs the same HTML in the content blocks' shared look (`.rte-reference` box with the preset's stylesheet, on the page) | – | – | **1 / 9** |

The Visual Editor's 12 values are CKEditor's own markup, not CSS:
- it writes `<strong><em>` as `<i><strong>` (7× em weight) and `<cite><a>` as `<a><cite>` (2× link italics);
- it merges two adjacent lists (3× `li` margin);
- the selector `em` finds no `<em>`.

The form's 1 / 9 against the shared look are the same nesting. So the form shows exactly the shared look, and nothing
of the backend leaks into it.

Each of the 82 selector values left against the published Split Text & Media has a named cause:

| Values | Selectors | Cause |
|---|---|---|
| 23 font-size, 23 line-height | p, p.lead, h2, h3, ul, ul > li, ol, ol > li, blockquote, blockquote p, code, strong, mark, kbd, samp, small, cite, del, ins, abbr, .text-center, .text-justify, .text-muted | Split Text & Media sets no font size (16px) and uses `--d-leading-relaxed`. The shared look is `text-sm` (71 of 120 blocks) at the base line height (80 of 120 set none). Its h2/h3 are `xl`/`lg` (3 of 13 heading blocks); the shared look has all headings at `text-base` (9 of 13 for h4–h6, 5 of 13 for h2). |
| 18 color | p, p.lead, ul, ul > li, ol, ol > li, blockquote, blockquote p, a, code, kbd, samp, small, cite, abbr, .text-center, .text-justify, .text-muted | On page 1253 this element is the page's *opening section*, whose ink is darkened for the header glow (0.4626 instead of 0.542). The form cannot know a field's position on a page. |
| 7 margin-bottom, 2 margin-top | p, p.lead, ul > li, ol > li, blockquote p, .text-center, .text-justify; blockquote, .text-justify | Split Text & Media spaces blocks with `> * + *` (12 of 120 blocks); the shared look uses paragraph and list-item margins (115 of 120). The gap between two paragraphs is the same 12px. |
| 5 letter-spacing | h2, h3, strong, del, ins | Section tracking is in `em`, so it follows the heading size above. |
| 2 padding-left | ul > li, ol > li | The list indent is `1.5em`, so it follows the text size. |
| 1 text-decoration-line | span[lang] | Intended: the form marks text-part language with a dotted underline. |
| 1 missing | em | CKEditor's `<i>`. |

Screenshots: `img-rte-parity/after-backend-form-desiderio-preset-light.png` and `-dark.png`: the same text with modest
headings, no upper-case h6 and the browser's yellow highlight, as on the page.

### Classic text, `/downloads` (preset `default`, tt_content 73285)

| Comparison | Round 1 | Round 2 |
|---|---|---|
| Visual Editor vs page | 0 element values over 70 elements (the editor had dropped all 38 inline `code`) | **0** over 119 elements (`code` kept) |
| Backend form vs page | 0 over 70 | **0** over 119 |

### Sweep: every element type, Visual Editor

`Tests/E2E/support/rte-parity-sweep.mjs` runs over the 10 element-library pages under `/content-types/`. They hold
content of 124 of the 125 element types whose templates render `d-richtext`; Hero Video has none in the lab. That is
319 editable rich texts.

- **Before** (simulated in the measuring browser only, by deleting the new rules through the CSSOM): 1669 values in
  all 319.
- **After** (round 2): **4 values in 4 texts**: CKEditor's selected-link highlight (Feature Cards, Footer) and two
  hidden tab panels (Tabs).

| Page | Rich texts | Before (simulated) | After |
|---|---|---|---|
| data-dashboards | 26 | 136 | 0 |
| plans-pricing | 42 | 229 | 0 |
| features-benefits | 68 | 323 | 1 |
| footers-utility-areas | 28 | 159 | 1 |
| content-editorial | 57 | 289 | 2 |
| people-team | 38 | 200 | 0 |
| leads-conversion | 18 | 104 | 0 |
| trust-social-proof | 22 | 120 | 0 |
| hero-landing-intros | 11 | 55 | 0 |
| navigation-wayfinding | 9 | 54 | 0 |

### Sweep: every element type, backend form against its published look

`Tests/E2E/support/rte-form-distance.mjs` puts a twin next to every published content-block rich text: the same HTML,
styled by `rte-contents-desiderio.css`, with the page's theme tokens kept. It then compares the two element by element.

- The twin stands in for the form: on page 1253 the two differ only by CKEditor's nesting (1 / 9).
- It keeps the page's tokens because a page may run another theme preset than Desiderio's default (the
  element-library pages use Nunito Sans). The form shows the default preset; it cannot know the site.

Result over 314 rich texts of 116 element types (section classes):
- **18 types identical** to the form, 47 within 5 values, median 8.
- By property over all: line height 1039, font size 522, margin-bottom 136, margin-top 100, colour 91, text
  alignment 76 (centred cards; the form starts text at the start edge), list indent 65, letter spacing 55.

Per element type:

| Element (section class) | Rich texts | Elements | Differing values | Mostly |
|---|---|---|---|---|
| chart-bar-section | 1 | 2 | 0 | – |
| chart-donut-section | 1 | 2 | 0 | – |
| chart-heatmap-section | 1 | 2 | 0 | – |
| chart-line-section | 1 | 2 | 0 | – |
| chart-pie-section | 1 | 2 | 0 | – |
| chart-radar-section | 1 | 2 | 0 | – |
| chart-section | 1 | 2 | 0 | – |
| chart-sparkline-section | 1 | 1 | 0 | – |
| chart-stacked-bar-section | 1 | 1 | 0 | – |
| data-request-form-section | 1 | 1 | 0 | – |
| feature-accordion | 4 | 4 | 0 | – |
| feature-carousel | 5 | 6 | 0 | – |
| leaderboard-section | 1 | 2 | 0 | – |
| metric-dashboard | 1 | 1 | 0 | – |
| notification-section | 1 | 2 | 0 | – |
| pricing-toggle | 3 | 5 | 0 | – |
| product-card | 1 | 2 | 0 | – |
| resource-library | 4 | 8 | 0 | – |
| analytics-overview | 1 | 2 | 1 | color 1 |
| card-section | 1 | 4 | 1 | color 1 |
| category-cards | 7 | 12 | 1 | color 1 |
| chart-area-section | 1 | 2 | 1 | color 1 |
| header-profile | 1 | 3 | 1 | color 1 |
| pricing-usage | 4 | 8 | 1 | color 1 |
| alert-section | 1 | 1 | 2 | color 2 |
| audio-player | 1 | 1 | 2 | lineHeight 2 |
| company-culture | 3 | 8 | 2 | color 2 |
| company-history | 4 | 9 | 2 | color 2 |
| feedback-form | 1 | 1 | 2 | lineHeight 2 |
| callout-section | 1 | 2 | 3 | color 3 |
| demo-request | 1 | 2 | 3 | lineHeight 3 |
| imprint-section | 1 | 2 | 3 | lineHeight 3 |
| booking-form | 1 | 3 | 4 | lineHeight 4 |
| contact-split | 1 | 3 | 4 | lineHeight 4 |
| feature-centered | 3 | 4 | 4 | textAlign 4 |
| legal-disclaimer-section | 1 | 3 | 4 | lineHeight 4 |
| bundle-pricing | 1 | 2 | 5 | lineHeight 3, textAlign 2 |
| callback-request | 1 | 2 | 5 | lineHeight 3, textAlign 2 |
| card-interactive-section | 1 | 3 | 5 | lineHeight 4, color 1 |
| comparison-table-section | 1 | 1 | 5 | fontSize 2, lineHeight 2, textAlign 1 |
| download-form | 1 | 4 | 5 | lineHeight 5 |
| how-to-steps | 5 | 7 | 5 | lineHeight 4, color 1 |
| pricing-enterprise | 1 | 4 | 5 | lineHeight 5 |
| pricing-simple | 1 | 2 | 5 | lineHeight 3, textAlign 2 |
| pricing-two-tier | 2 | 3 | 5 | lineHeight 5 |
| stats | 4 | 5 | 5 | textAlign 5 |
| stats-counter | 4 | 5 | 5 | textAlign 5 |
| company-milestones | 4 | 6 | 6 | textAlign 6 |
| content-grid | 3 | 3 | 6 | lineHeight 6 |
| cta-with-image | 1 | 2 | 6 | fontSize 3, lineHeight 3 |
| directions | 3 | 3 | 6 | lineHeight 6 |
| feature-split | 1 | 2 | 6 | fontSize 3, lineHeight 3 |
| feature-tabs | 1 | 2 | 6 | fontSize 3, lineHeight 3 |
| product-specs | 1 | 2 | 6 | fontSize 3, lineHeight 3 |
| tabs-section | 1 | 1 | 6 | fontSize 2, lineHeight 2, color 2 |
| content-highlight | 1 | 1 | 7 | fontSize 2, lineHeight 2, color 2 |
| pricing-three-tier | 3 | 4 | 7 | lineHeight 7 |
| special-offer | 1 | 3 | 7 | lineHeight 4, textAlign 3 |
| board-members | 3 | 5 | 8 | lineHeight 8 |
| cta-card | 1 | 2 | 8 | fontSize 3, lineHeight 3, textAlign 2 |
| feature-image | 1 | 3 | 8 | fontSize 4, lineHeight 4 |
| pricing-calculator | 1 | 2 | 8 | fontSize 3, lineHeight 3, textAlign 2 |
| team | 3 | 5 | 8 | lineHeight 8 |
| timeline | 4 | 4 | 8 | lineHeight 8 |
| about-us | 1 | 3 | 9 | fontSize 4, lineHeight 4, color 1 |
| badge-grid-section | 1 | 3 | 9 | fontSize 4, lineHeight 4, color 1 |
| blog-teasers | 3 | 6 | 9 | lineHeight 9 |
| brand-story | 1 | 3 | 9 | fontSize 4, lineHeight 4, color 1 |
| feature-grid-3 | 3 | 6 | 9 | lineHeight 9 |
| feature-highlight | 1 | 2 | 9 | fontSize 3, lineHeight 3, color 3 |
| feature-numbered | 4 | 5 | 9 | lineHeight 9 |
| product-feature | 1 | 3 | 9 | fontSize 4, lineHeight 4, color 1 |
| product-hero | 1 | 3 | 9 | fontSize 4, lineHeight 4, color 1 |
| case-study-card | 1 | 4 | 10 | fontSize 5, lineHeight 5 |
| certifications | 4 | 9 | 10 | textAlign 9, color 1 |
| company-values | 3 | 6 | 10 | lineHeight 9, color 1 |
| compare | 2 | 3 | 10 | fontSize 5, lineHeight 5 |
| cta-split | 2 | 4 | 10 | lineHeight 6, textAlign 4 |
| team-with-bio | 4 | 6 | 10 | lineHeight 10 |
| article-grid | 3 | 7 | 11 | lineHeight 10, color 1 |
| feature-list | 3 | 6 | 11 | lineHeight 9, color 2 |
| job-card | 1 | 4 | 11 | fontSize 5, lineHeight 5, color 1 |
| pricing | 3 | 7 | 11 | lineHeight 10, color 1 |
| pricing-slider | 1 | 3 | 11 | fontSize 4, lineHeight 4, textAlign 3 |
| team-cta | 1 | 3 | 11 | fontSize 4, lineHeight 4, textAlign 3 |
| team-member | 1 | 4 | 11 | fontSize 5, lineHeight 5, color 1 |
| waitlist-signup | 1 | 3 | 11 | fontSize 4, lineHeight 4, textAlign 3 |
| faq | 6 | 6 | 12 | lineHeight 12 |
| feature-timeline | 4 | 7 | 12 | lineHeight 11, color 1 |
| pricing-four-tier | 4 | 8 | 12 | lineHeight 12 |
| ? | 8 | 21 | 13 | lineHeight 9, color 4 |
| case-study-featured | 1 | 5 | 13 | fontSize 6, lineHeight 6, color 1 |
| feature-bento | 5 | 8 | 13 | lineHeight 13 |
| changelog-section | 4 | 5 | 14 | lineHeight 9, fontSize 1, color 1 |
| company-perks | 6 | 8 | 14 | lineHeight 14 |
| cta-gradient | 1 | 3 | 15 | fontSize 4, lineHeight 4, color 4 |
| feature-cards | 6 | 8 | 15 | lineHeight 14, color 1 |
| hero-dual-cta | 2 | 6 | 15 | lineHeight 8, textAlign 6, color 1 |
| mega-menu | 5 | 8 | 15 | lineHeight 13, color 2 |
| terms-summary-section | 6 | 7 | 15 | lineHeight 13, fontSize 2 |
| feature-alternating | 3 | 5 | 16 | fontSize 8, lineHeight 8 |
| hero-carousel | 3 | 5 | 16 | fontSize 8, lineHeight 8 |
| use-case-grid | 6 | 9 | 16 | lineHeight 15, color 1 |
| content-columns | 3 | 8 | 17 | lineHeight 11, fontWeight 3, color 3 |
| features | 6 | 10 | 17 | lineHeight 16, color 1 |
| benefit-cards | 6 | 11 | 18 | lineHeight 17, color 1 |
| privacy-notice-section | 6 | 12 | 18 | lineHeight 18 |
| a11y-statement-section | 1 | 11 | 19 | lineHeight 12, marginBottom 6, paddingLeft 1 |
| case-study-grid | 3 | 7 | 20 | fontSize 10, lineHeight 10 |
| feature-video | 10 | 10 | 30 | lineHeight 20, textAlign 10 |
| content-sidebar | 2 | 10 | 32 | lineHeight 12, color 11, marginTop 4 |
| cta-banner | 10 | 12 | 55 | fontSize 22, lineHeight 22, color 11 |
| pricing-faq | 6 | 17 | 55 | fontSize 23, lineHeight 23, color 9 |
| content-carousel | 9 | 18 | 56 | fontSize 27, lineHeight 27, color 2 |
| accordion-section | 15 | 85 | 160 | lineHeight 100, marginBottom 30, marginTop 30 |
| textmedia | 2 | 399 | 934 | fontSize 325, lineHeight 317, marginBottom 98 |

The same question at rule level (`sharedRichTextLook` against each block's own profile): 30 blocks match the shared
look exactly, and most others differ in one or two wrapper properties (font size, line height, colour). Split Text &
Media differs in 18: its own heading scale, rhythm and link style.

## Screenshots

`docs/reports/2026-12-overhaul/img-rte-parity/`:

| | Before | After |
|---|---|---|
| Published page 1253 | `before-frontend.png` (Muted invisible) | `after-frontend.png` (Muted readable), `after-frontend-dark.png` (round 1, unaffected) |
| Visual Editor | `before-visual-editor.png`, `before-visual-editor-focused.png` | `after-visual-editor.png`, `after-visual-editor-focused.png`, `after-visual-editor-dark.png` |
| Backend form, page 1253 (preset `desiderio`) | `before-backend-form-light.png`, `before-backend-form-dark.png` | `after-backend-form-desiderio-preset-light.png`, `after-backend-form-desiderio-preset-dark.png` |
| Classic text `/downloads` (preset `default`) | – | `classic-after-frontend.png`, `classic-after-visual-editor.png`, `classic-after-backend-form-light.png`, `classic-after-backend-form-dark.png` |
| Tables, both presets | – | `table-{default,desiderio}-{frontend,visual-editor,backend-form}-{light,dark}.png` (12) |

## Tests

| Check | Home | Result |
|---|---|---|
| `Tests/JavaScript/RichTextEditing.test.mjs` (`npm run test:richtext`, `runTests.sh` suite `richtext`, CI). Checks: the generator cases; every content block's generated section is current; no selector after a rich-text wrapper goes without its copy; `desiderio.css` holds the copies; both content stylesheets are rooted in the editor, define their tokens, follow the scheme and take back the backend's `.table`; the presets load them; **the vote** (majority values as measured, headings voted among heading blocks, the generated stylesheet equals the vote); "Muted" is the muted ink on the page and in the Visual Editor | Desiderio, static | 10 pass |
| `Tests/E2E/rte-editing-parity.spec.js`. Checks: Visual Editor vs page (page 1253 and `/downloads`); form vs page for `/downloads`, **including every inline `code` of the page in the `default` preset's editor**; form for 216114 **vs the content blocks' shared look** (no value outside CKEditor's nesting and the language mark), and ≥ 4.5:1 in the dark backend scheme | Lab, needs the one-run login | 4 pass (20 s) |
| `RteCombinationFixturesTest` (table in the seed, frontend `allowTags`), `PowermailIntegrationTest` | Desiderio unit | pass |
| Desiderio unit suite (`php vendor/bin/phpunit -c Build/phpunit/UnitTests.xml`) | | 1534 tests, 2 failures, both in `ShowcaseAiChatPageTest` (talk slug and link): files this work does not touch, failing since round 1 |
| PHPStan, whole Desiderio project | | no errors |
| Lab unit suite (`vendor/bin/phpunit -c Build/UnitTests.xml`) | | OK, 478 tests |
| `npm run test:powermail` | | 8 pass |

Live checks run through the one-run admin `rte-parity-e2e`:
- created with TYPO3's `backend:user:create`;
- its password is generated in the container into a 0600 file and handed over in the environment, never printed;
- the user, its sessions, locks, dashboards and shortcuts are deleted after every run, also on failure (checked after
  every run: 0 left).

```sh
Tests/E2E/support/with-rte-parity-admin.sh npx playwright test Tests/E2E/rte-editing-parity.spec.js --project=chromium-desktop
Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-parity-measure.mjs <dir> 1253 216114 /content-types/rte-combinations
Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-parity-sweep.mjs <out.json> 666:/content-types/data-dashboards …
Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-roundtrip.mjs <out.json>
Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-table-cases.mjs <out.json> <screenshot dir>
node Tests/E2E/support/rte-muted-contrast.mjs <out.json> <path> …        # no login
node Tests/E2E/support/rte-form-distance.mjs <out.json> <path> …         # no login
```

Pass `--output=<private dir>` to Playwright while other workers run it: the shared `var/playwright/results` was emptied
under a run once.

Build: `php Build/Scripts/build-preset-overview.php`, `node Build/Scripts/build-desiderio-css.mjs`, the lab's Vite
build, `typo3 cache:flush`. `npm run build:css` was not needed (no new utility classes in templates).

## What belongs in visual-editor-enhancements

Unchanged from round 1: three theme-independent rules for `webconsulting/visual-editor-enhancements`, file
`Resources/Public/Css/editable-overrides.css`, scoped to `ve-editable-rich-text` as the file already is. Once they
ship, Desiderio's equivalents in `25-richtext-editing.css` become redundant but harmless:

```css
/* The inline editable takes the page's type, not CKEditor's content defaults
   (Helvetica, #000, line-height 1.5) or the inline editable's text-align: left. */
ve-editable-rich-text .ck.ck-content.ck-editor__editable.ck-editor__editable_inline {
    color: inherit;
    font: inherit;
    letter-spacing: inherit;
    text-align: inherit;
    overflow-wrap: inherit;
    word-break: inherit;
}

/* CKEditor gives the first and last block of an inline editable a 12px margin. */
ve-editable-rich-text .ck.ck-editor__editable_inline > :first-child { margin-top: revert-layer; }
ve-editable-rich-text .ck.ck-editor__editable_inline > :last-child { margin-bottom: revert-layer; }

/* The editing view wraps a one-paragraph list item in a block span; with
   list-style-position: inside the marker stands on a line of its own. */
ve-editable-rich-text .ck-editor__editable li > .ck-list-bogus-paragraph { display: inline; }
```

Upstream note for `friendsoftypo3/visual-editor` (`Resources/Public/Css/editable.css`):
- its commented `ve-editable-rich-text .ck-content { /*color: var(--ck-content-font-color);*/ }` TODO is answered by
  the first rule above;
- the `ve-content-area`/`ve-content-element` wrappers break a site's child-combinator selectors on sections, as
  Desiderio's colour rule showed.

## Proposed changelog text

**Desiderio** (`CHANGELOG.md`, next release):

```markdown
### Fixed
- Rich text looks the same while it is edited in the Visual Editor as on the page: rhythm, lists, quotes, code,
  links, colours, Style classes and alignment of every element with a rich-text field reach CKEditor's editing DOM.
  Build/Scripts/build-desiderio-css.mjs copies each rule scoped to a rich-text wrapper for the editor (into
  desiderio.css, and into a generated section at the end of each content block's frontend.css);
  25-richtext-editing.css takes back CKEditor's content defaults.
- The text of the opening section was lighter in the Visual Editor: its darker ink now also applies inside the
  editor's ve-content-element wrapper.
- The Style class "Muted" in content-block rich text met Tailwind's utility .text-muted (the surface colour) and all
  but disappeared (1:1); it is the muted ink now (27-richtext-style-classes.css), at least 4.61:1 light and 5.12:1
  dark wherever the element's own text meets AA. In CTA Banner, CTA Gradient and Callout it keeps the element's
  text colour.
- Tables from the RTE render cleanly: lib.parseFunc_RTE allows figcaption and treats figure and figcaption as
  blocks, as TYPO3's own setup does (no empty paragraphs around the figure and its caption, no paragraph in cells).
- Powermail: the id of a field's help text holds the form's uid (powermail_field_description_<form>_<marker>), so
  two forms on one page with the same marker no longer point aria-describedby at the other form's text.

### Added
- Content stylesheets for the backend form's editor, generated from the same rules and theme tokens as the page,
  in the backend's light and dark scheme: rte-contents-desiderio.css (the desiderio preset; the rich-text look most
  content blocks share, voted at build time from their own frontend.css) and rte-contents-classic.css (classic
  content). Language parts get a dotted underline in the editor.
- The styleguide's RTE combinations text ends with a table with caption and header row.
- Tests/JavaScript/RichTextEditing.test.mjs (npm run test:richtext, runTests.sh suite richtext, CI).
```

**Lab** (`CHANGELOG.md`):

```markdown
### Fixed
- The default RTE preset (core content, news, blog) kept neither inline <code> nor <kbd>, highlighted-code token
  classes or the class and id of article headings: the next save removed them. It loads CKEditor's Code plugin and
  allows the rest now.

### Changed
- The default RTE preset loads Desiderio's classic content stylesheet, so the backend form shows the classic content
  typography of the page.

### Added
- Tests/E2E/rte-editing-parity.spec.js: rich text in the Visual Editor and the backend form against the published
  page, run through Tests/E2E/support/with-rte-parity-admin.sh (a backend admin for one run). The support scripts
  measure (rte-parity-measure, -sweep, rte-form-distance, rte-muted-contrast) and do round trips and table cases on a
  scratch page that is removed for good (rte-scratch, rte-roundtrip, rte-table-cases).
- Report docs/reports/2026-12-overhaul/wp9-rte-parity.md.
```

## Open points

1. **A save changes the stored HTML in both presets.** `<em>` becomes `<i>`, every list item gets a
   `data-list-item-id`, `<li><p>` loses the paragraph, language parts gain `dir`, nesting is reordered and adjacent
   lists merge. TYPO3's `HTMLparser_db` remap fixed only 6 of 30 italics and not the ids, so it is not in. Options: a
   small CKEditor plugin in Desiderio's RTE folder that writes italics as `<em>` and drops the list-item id, or accept
   and document it. Needs a decision.
2. **107 content blocks have no heading rule.** An h2 in their rich text renders as body text on the page; the form
   shows the heading look of the 13 blocks that do style headings. A shared heading rule for `.d-richtext` would make
   the page consistent (a frontend change).
3. **Content blocks give tables no style.** Cells run into each other on the page and in both editors (see the
   screenshots). A shared `.d-richtext` table rule (cell padding, header weight, row borders, caption) is a frontend
   change to decide.
4. **CTA Banner and CTA Gradient text is below AA** in this lab's preset: 4.21–4.32:1 light, 3.68–3.81:1 dark on the
   primary surface. Muted now equals that text there.
5. **Theme preset:** the form uses Desiderio's default theme preset (Inter, neutral). A site on another preset (the
   element-library pages use Nunito Sans) shows its own font and colours on the page.
6. **Entrance animation:** the opening section's animation has no Visual Editor variant, so the editor does not animate
   the first section.
7. **Size:** `desiderio.css` grew from 192.4 to 207.2 KB raw (28.5 → 30.5 KB gzip). The 126 content-block files carry
   their generated sections, each loaded only with its element.
8. **Hero Video** has no content in the lab; its rich text was not swept.
9. **Environment:** twice during the work, requests failed for a short while (`cache:flush` with an undefined
   `ActionLabelMode::Balloon` from the new `visual_editor_enhancements` clone; the backend login form briefly without
   its username/password fields). Measurements taken then were repeated. Once, a shell expansion of mine left five
   empty files in the lab root (`p`, `div.ck-content`, `div.ck-editor`, `div.ck-editor__main`,
   `ve-editable-rich-text`); they were removed at once, and no other file was touched.
10. **Other workers' changes:** files in the Desiderio clone and the lab changed at the same time (seeding, Solr, blog,
    templates, `stats-bar`, translations, `Classes/Data/StarterSiteDefinitions.php`,
    `Tests/Unit/ComposerUpperBoundsTest.php`, `Configuration/Sets/Camino/`). They are not part of this work and not in
    the list below.

## Files of this work (exact)

### Desiderio clone (`packages/desiderio`)

New:
- `Build/Scripts/lib/richtext-css.mjs`
- `Classes/ViewHelpers/Powermail/DescriptionIdViewHelper.php`
- `Resources/Private/Css/desiderio/25-richtext-editing.css`
- `Resources/Private/Css/desiderio/27-richtext-style-classes.css`
- `Resources/Private/Css/rte-contents/base.css`
- `Resources/Private/Css/rte-contents/classic.css`
- `Resources/Private/Css/rte-contents/content-blocks.css`
- `Resources/Private/Css/rte-contents/editor.css`
- `Resources/Public/Css/rte-contents-classic.css` (generated)
- `Resources/Public/Css/rte-contents-desiderio.css` (generated)
- `Tests/JavaScript/RichTextEditing.test.mjs`

Changed:
- `.github/workflows/ci.yml` (`npm run test:richtext`)
- `Build/Scripts/build-desiderio-css.mjs`
- `Build/Scripts/runTests.sh` (suite `richtext`)
- `Classes/Data/RteCombinationFixtures.php` (`TABLE_FIXTURE`)
- `Classes/ViewHelpers/Powermail/DescribedByViewHelper.php`
- `Configuration/RTE/Desiderio.yaml` (`contentsCss`)
- `Configuration/Sets/Desiderio/setup.typoscript`: **only** the `lib.parseFunc_RTE` hunks (`allowTags` + `figcaption`;
  `externalBlocks` + `figure, figcaption`; the `figure`/`figcaption` blocks; `HTMLtableCells` without `<p>`). The
  `lib.desiderioSearchUrl` hunk at the end of the file is another worker's.
- `Resources/Private/Css/desiderio/22-modern-base.css`
- `Resources/Private/Css/desiderio/manifest.txt`
- `Resources/Private/Extensions/Powermail/Partials/Form/FieldDescription.html`
- `Resources/Public/Css/desiderio.css` (generated)
- `Tests/Unit/PowermailIntegrationTest.php`
- `Tests/Unit/RteCombinationFixturesTest.php`
- `package.json` (`test:richtext`)
- 126 files `ContentBlocks/ContentElements/<element>/assets/frontend.css`, each with the generated section
  `<richtext-editing>` at its end and nothing else changed. `stats-bar/assets/frontend.css` is not one of them; its
  change is another worker's. The 126 elements: accessibility-statement, accordion, about-us, article-grid, analytics-overview, audio-player, board-members, bundle-pricing, alert, blog-teasers, benefit-cards, brand-story, card-overlay, badge-grid, callout, booking-form, card-interactive, callback-request, case-study-card, case-study-featured, card, certifications, case-study-grid, changelog, category-cards, chart-area, chart-bar, chart-donut, chart-pie, chart-line, chart-heatmap, chart, chart-radar, chart-stacked-bar, chart-sparkline, company-history, company-culture, company-milestones, comparison-table, compare, company-perks, company-values, contact-split, content-columns, content-carousel, cookie-banner, content-highlight, content-sidebar, cta-banner, content-grid, cta-card, cta-split, cta-gradient, data-request-form, cta-with-image, download-form, directions, demo-request, feature-accordion, feature-bento, faq, feature-carousel, feature-alternating, feature-grid-3, feature-cards, feature-centered, feature-highlight, feature-list, feature-split, feature-image, feature-tabs, feature-numbered, feature-video, feedback-form, feature-timeline, footer-app-links, footer-columns, footer-dark, features, footer-newsletter, footer, footer-mega, header-profile, footer-split, gdpr-banner, hero-dual-cta, hero-carousel, how-to-steps, hero-video, job-card, imprint, leaderboard, legal-disclaimer, mega-menu, metric-dashboard, notification, pricing-calculator, pricing-four-tier, pricing-faq, pricing-toggle, pricing-enterprise, privacy-notice, pricing-simple, pricing-three-tier, pricing-two-tier, pricing, product-hero, pricing-slider, product-card, product-feature, special-offer, pricing-usage, tabs, stats-counter, terms-summary, stats, product-specs, resource-library, team, team-member, timeline, team-with-bio, team-cta, textmedia, use-case-grid, waitlist-signup.

Removed again in round 2 (never committed): `Resources/Public/Css/rte-contents.css`.

### Lab

- `packages/site_package/Configuration/RTE/Default.yaml` (changed)
- `Tests/E2E/rte-editing-parity.spec.js` (new)
- `Tests/E2E/support/` (new): `with-rte-parity-admin.sh`, `rte-parity-measure.mjs`, `rte-parity-sweep.mjs`,
  `rte-form-distance.mjs`, `rte-muted-contrast.mjs`, `rte-scratch.mjs`, `rte-roundtrip.mjs`, `rte-table-cases.mjs`
- `docs/reports/2026-12-overhaul/wp9-rte-parity.md` (new)
- `docs/reports/2026-12-overhaul/img-rte-parity/` (28 PNG, new)
- `docs/reports/2026-12-overhaul/rte-parity-data/` (new): `after/report.json.gz`, `before/report.json.gz`,
  `classic-after/report.json.gz`, `form-distance.json.gz`, `muted-after.json.gz`, `muted-before.json.gz`,
  `roundtrip-after/` (`report.json.gz` and the original and saved HTML of both scratch records as four `roundtrip-*.html`), `roundtrip-before/report.json.gz`,
  `sweep-after.json.gz`, `sweep-before-simulated.json.gz`, `tables.json.gz`

## Round 3 (last round): what a save stores, headings, tables, CTA contrast

Rounds 1 and 2 are committed (Desiderio `728c4859`, lab `e7e5dcfb`). This round has four parts:
1. a save no longer changes what the editor did not edit;
2. content-block rich text gets shared default headings;
3. it gets shared default tables;
4. CTA Banner and CTA Gradient pass AA in every preset.

Parts 2–4 are intended changes to published pages, and the proof below shows that nothing else changed.

### 1. A save stores what the editor edited

**Why `data-list-item-id` reached the stored HTML.** It comes from CKEditor, not from TYPO3. The list plugin
(`@ckeditor/ckeditor5-list`, `_setupListItemIdConversionStrategy`) writes `data-list-item-id` on every downcast
unless the caller passes `skipListItemIds`, and TYPO3 asks for the data with a plain `getData()`. TYPO3's
processing on the way to the database is not the right place to stop it: tried in round 2 with `HTMLparser_db`, it
does not reach list items inside list blocks.

**The fix** is a small plugin in Desiderio, `Resources/Public/JavaScript/Rte/stored-markup-plugin.js`, next to the
abbreviation plugin. It is loaded by the `desiderio` preset and, through `Default.yaml`, by the lab's `default`
preset:
- `ItalicAsEm` is a downcast converter at high priority that writes `<em>` for italics. Reading stays with CKEditor's
  Italic plugin, which takes `<em>`, `<i>` and `font-style: italic`.
- `NoListItemIds` adds `skipListItemIds: true` to every `getData()` of the editor, through a high-priority listener
  on CKEditor's decorated `DataController#get`.

The Visual Editor uses the same preset, and its editor's `getData()` also returns `<em>` and no ids (checked in the
spec).

**Existing content:** `desiderio:rte:strip-list-item-ids` (`Classes/Command/StripListItemIdsCommand.php`, dry run by
default, `--apply` writes).
- It searches every rich-text field of every table (TCA `enableRichtext`, also in a type's `columnsOverrides`).
- It runs each cleaned value through the RTE's own processing for the database first, the way DataHandler does on
  save, and writes through DataHandler only where removing the attribute is the only change.
- In the lab, 12 values carried the attribute, all in classic `tt_content.bodytext`: uid 1359, 1360, 1362, 1363,
  1371–1376, 1394, 1403. All 12 were cleaned and none left alone. After the write, each stored value equals the
  original minus the attribute, byte for byte (the originals are in `round3/list-item-ids-before.tsv.gz`). A
  second run finds 0.

**Accepted rewrites, documented with the presets** (comments in `Desiderio.yaml` and the lab's `Default.yaml`, and a
new documentation page `Documentation/Configuration/RichTextEditor.rst`):
1. adjacent lists of one type are merged;
2. nested inline elements may change order (`<strong><em>`, `<cite><a>`);
3. a text-part language span gets `dir="ltr"`;
4. `<li><p>text</p></li>` becomes `<li>text</li>`.

**Round trip** (`rte-roundtrip.mjs`, scratch page, both presets, a plain save and a save after CKEditor's own
serialisation):

| Preset | Text | Changed by a save | Not accepted |
|---|---|---|---|
| `desiderio` | page 1253's text + the seed table | `cite` 12 → 16 (nesting), `ol` 11 → 9 and `ul` 9 → 8 (merged lists), `span[dir]` +10 | **none** |
| `default` | the 8 classic records that use every feature + the seed table | `p` 68 → 54 (`<li><p>`); and, once, the legacy forms of earlier saves: 3 stored `<i>` → `<em>`, a stored bare `<table>` gains CKEditor's `figure.table` | **none** |

Before this round both presets also turned every `<em>` into `<i>` and added 60 `data-list-item-id`.

The legacy forms change only once and only where they are stored. In the lab that is `<i>` in tt_content 66, 1674
and 1742 (text & media on page 24), and a bare `<table>` in tt_content 161701 and 161758. They are not cleaned
here: the brief limits the one-off clean-up to the list-item ids (open point 1).

`Tests/E2E/rte-editing-parity.spec.js` asserts the round trip for both presets (no change outside the accepted list;
no `data-list-item-id`; no `<i>`; the seed table survives), and that the Visual Editor's editor writes `<em>` and no
ids.

### 2. Headings in content-block rich text

`Resources/Private/Css/desiderio/28-richtext-defaults.css` (new partial) sets, at zero specificity:
- `:where(.d-richtext) :where(h2, h3, h4, h5, h6)`: foreground ink, `text-base`, semibold, snug;
- `:where(.d-richtext) > * + :where(h2 … h6)`: 24px before.

These are the values the 13 heading-styling blocks agree on (the vote of round 2); the JavaScript test fails if the
file and the vote part ways. Every block's own rule still wins.

The Visual Editor's copies and the `desiderio` form stylesheet follow from the build. One generator change was needed:
editor copies are now four classes heavier than their original (`.ck.ck-content.ck-editor__editable.ck-editor__editable_inline`
instead of two). A copy of a zero-specificity rule then still beats CKEditor's table rules (up to 0-3-1) and the
resets in `25-richtext-editing.css`; the order among Desiderio's own rules is unchanged.

**Which published elements change** (the lab's content, queried: content-block records whose stored rich text
contains an h2–h6):

| Element | Records with a heading | Before | After |
|---|---|---|---|
| Content Sidebar | 200 | styles its headings | unchanged |
| Accessibility Statement | 13 | styled its h3 except the line height | h3 line height `snug` (4 element views on the sweep pages; the only change) |
| Split Text & Media | 8 | styles its headings | unchanged |
| Imprint | 4 | **no heading rule: h3 looked like body text** | foreground, `text-base`, semibold, snug, 24px before (on `/mtug-camp-munich-2026/impressum`: 5 h3, light and dark) |
| Content Highlight | 4 | styles its headings | unchanged |

No collection-entry table holds headings or tables. Screenshots:
`img-rte-parity/round3-imprint-heading-without-defaults-{light,dark}.png` (the state without the new partial,
simulated in the browser) and `round3-imprint-heading-after-{light,dark}.png`.

### 3. Tables in content-block rich text

The same partial, at zero specificity, gives the classic table one step smaller:
- frame, row lines, header row on `--muted` in the foreground ink, caption in `text-xs` muted;
- cells with `xs`/`sm` padding, in the element's own text size.

CKEditor's `figure.table` is the frame and scrolls (`overflow-x: auto`) while the table fills it. A bare `<table>`
from older content is its own frame, as in classic content.

Measured on the scratch page (`rte-table-cases.mjs`), light and dark:

| | `desiderio` (Split Text & Media) | `default` (classic) |
|---|---|---|
| Visual Editor vs page | 3 values: the caption's 1px nested-editable frame (CKEditor's affordance) | 4 values: the same frame |
| Backend form vs page | 49 values, all from Split Text & Media's own size, ink and rhythm (as on page 1253); 0 table-specific | **0** |
| 390px | the table (430px) scrolls inside its frame (356px box); page overflow **0px** | fits (358px), no overflow |

Screenshots: `img-rte-parity/table-desiderio-{frontend,visual-editor,backend-form}-{light,dark}.png`,
`table-desiderio-frontend-390.png`, and the same for `default`.

### 4. CTA Banner and CTA Gradient

**Cause:**
- Both painted raw `--primary` with `--primary-foreground` text. The presets solve that pair for about 4.5:1 at full
  strength, for buttons.
- For the banner, `07-content-frames.css` also repainted the copy with `--primary-foreground` at 88% ("Painted bands
  own their ink").

**Fix, in the two elements' own CSS, with theme tokens only, no layout change:**
- Both paint a band as the theme's `.desiderio-section.bg-primary` does: `--d-band` is `--primary` 12% toward the
  page's `--foreground`, and `--d-band-ink` is `--primary-foreground` 40% toward `--background`. Both flip with the
  scheme, so no dark-mode override is needed.
- The banner's copy takes the band ink at full strength. Its rule is one class heavier than the shared rule
  (`.desiderio-section.cta-banner.cta-banner--primary`), because the element-library preview loads the element's
  CSS before `desiderio.css`; with the same weight, the shared rule won there, and Visual QA found it.
- The gradient's sheen and shade move away from the ink, and headings in its description take the band ink.
- The first attempt used literal `oklch(0 0 none)`/`oklch(1 0 none)` and redeclared `--foreground` in the rich text.
  Desiderio's own audits (`ContentElementAuditTest`, `ThemeContrastMenuAuditTest`) rejected both, so the final
  version does neither.

Lowest text contrast per preset (`rte-cta-contrast.mjs`: headline, description, links and a Muted phrase, against
the surface; for the gradient, its worst colour stop):

| Preset | Scheme | CTA Banner before | after | CTA Gradient before | after |
|---|---|---|---|---|---|
| (page: marine) | light | 4.26 | **6.38** | 3.85 | **6.38** |
| (theme default) | light | 13.38 | **17.8** | 10.68 | **17.8** |
| b4hb38Fyj | light | 4.35 | **6.34** | 3.82 | **6.34** |
| b3IWPgRwnI | light | 4.62 | **6.77** | 4.06 | **6.77** |
| b6G5977cw | light | 12.71 | **16.89** | 10.01 | **16.89** |
| b27GcrRo | light | 13.38 | **17.8** | 10.68 | **17.8** |
| aurora | light | 4.24 | **6.26** | 3.74 | **6.26** |
| marine | light | 4.26 | **6.38** | 3.85 | **6.38** |
| forest | light | 4.33 | **6.96** | 3.87 | **6.96** |
| ember | light | 4.24 | **6.31** | 3.94 | **6.31** |
| bloom | light | 4.21 | **6.32** | 4.1 | **6.32** |
| lagoon | light | 4.32 | **6.47** | 3.83 | **6.47** |
| gold | light | 4.28 | **6.33** | 3.72 | **6.33** |
| midnight | light | 4.27 | **6.29** | 3.75 | **6.29** |
| blossom | light | 4.24 | **6.29** | 4.01 | **6.29** |
| citrus | light | 4.28 | **6.32** | 3.71 | **6.32** |
| (page: marine) | dark | 3.75 | **6.62** | 3.68 | **6.62** |
| (theme default) | dark | 10.47 | **15.26** | 10.3 | **15.26** |
| b4hb38Fyj | dark | 4.81 | **7.63** | 4.7 | **7.63** |
| b3IWPgRwnI | dark | 4.2 | **6.88** | 4.1 | **6.88** |
| b6G5977cw | dark | 10.07 | **15.05** | 10.05 | **15.05** |
| b27GcrRo | dark | 10.47 | **15.26** | 10.3 | **15.26** |
| aurora | dark | 3.75 | **6.67** | 3.66 | **6.67** |
| marine | dark | 3.75 | **6.62** | 3.68 | **6.62** |
| forest | dark | 3.8 | **6.57** | 3.65 | **6.57** |
| ember | dark | 3.81 | **6.62** | 3.7 | **6.62** |
| bloom | dark | 3.77 | **6.54** | 3.64 | **6.54** |
| lagoon | dark | 3.75 | **6.53** | 3.66 | **6.53** |
| gold | dark | 3.76 | **6.56** | 3.67 | **6.56** |
| midnight | dark | 3.76 | **6.7** | 3.68 | **6.7** |
| blossom | dark | 3.77 | **6.61** | 3.65 | **6.61** |
| citrus | dark | 3.72 | **6.66** | 3.64 | **6.66** |

Totals: before, 49 of 64 preset × scheme × element results were below 4.5:1 (lowest 3.64:1); after, **0** (lowest
6.26:1 light, 6.53:1 dark). Desiderio's Visual QA agrees: the `contrast` tier (15 presets × light/dark × 1440, axe)
and T1 (390/768/1440, light/dark) give 0 findings for both elements.

Screenshots: `img-rte-parity/round3-cta-banner-{light,dark}.png`, `round3-cta-gradient-{light,dark}.png` (page preset
`marine`).

### Proof that nothing else changed on published pages

`Tests/E2E/support/rte-page-snapshot.mjs` records 31 computed properties of every element in `<main>` of page 1253
and the 10 element-library pages, light and dark (22 page views). The baseline was taken before this round's first
change. As a noise check, two baselines taken back to back differed only in one Feature Video box.

Before against after, every changed element by category:

| Category | Element views | What changed |
|---|---|---|
| CTA Banner | 164 | section background, text and link colours, the section's top border colour (it is drawn in `--border`, which mixes over the band); heading and paragraph colour |
| CTA Gradient | 14 | card background and gradient, text, heading, link colours |
| rich text with a heading | 4 | Accessibility Statement h3 line height |
| rich text with a table | 0 | (no stored table on these pages) |
| **anything else** | **0** | |

On the pages outside the sweep where Imprint has headings, the comparison against the simulated state without the new
partial changes only those h3 (10 element views).

### Measurements of round 1/2, again

| | Round 2 | Round 3 |
|---|---|---|
| Page 1253, Visual Editor vs page | 1 / 12 | **0 / 12** (CKEditor now writes `<em>` in its editing view too; the 12 are the nesting and list merge) |
| Page 1253, form vs the shared look | 1 / 9 | **0 / 9** |
| Page 1253, form vs the published element | 82 / 1157 | 81 / 1157 (as named in round 2) |
| `/downloads`, Visual Editor and form | 0 | 0 |
| Visual Editor sweep, 319 rich texts | 4 values | 4 values (the same affordances) |

### Tests (round 3)

| Check | Result |
|---|---|
| `Tests/E2E/rte-editing-parity.spec.js` (now also: the round trip in both presets, the Visual Editor's `getData()`) | 6 pass |
| `Tests/JavaScript/RichTextEditing.test.mjs` (now also: the heading defaults equal the vote and are zero specificity; both presets load the plugin) | 12 pass |
| Desiderio unit suite | **OK, 1534 tests** (the two `ShowcaseAiChatPageTest` failures of round 2 are gone; `ContentElementAuditTest` and `ThemeContrastMenuAuditTest` caught the first CTA attempt and pass now) |
| PHPStan, whole Desiderio project | no errors |
| Lab unit suite | OK, 478 tests |
| `npm run test:powermail` | 8 pass |
| Visual QA (`Build/VisualQa/run.mjs`), `--only ctabanner`/`ctagradient`, tiers `contrast` and `t1` | 0 findings (30 + 6 renders each) |
| Visual QA T1, `--only accessibilitystatement`/`imprint`/`textmedia`/`contentsidebar` | 0 findings |

### Files of round 3 (exact; not in the commits of rounds 1 and 2)

Desiderio clone (`packages/desiderio`):
- New:
  - `Classes/Command/StripListItemIdsCommand.php`
  - `Documentation/Configuration/RichTextEditor.rst`
  - `Resources/Private/Css/desiderio/28-richtext-defaults.css`
  - `Resources/Public/JavaScript/Rte/stored-markup-plugin.js`
- Changed:
  - `Build/Scripts/build-desiderio-css.mjs` (the defaults in the `desiderio` stylesheet)
  - `Build/Scripts/lib/richtext-css.mjs` (`EDITABLE`, four classes)
  - `Configuration/RTE/Desiderio.yaml` (plugin, accepted rewrites)
  - `Documentation/Configuration/Index.rst` (toctree)
  - `Resources/Private/Css/desiderio/25-richtext-editing.css` (comments)
  - `Resources/Private/Css/desiderio/manifest.txt`
  - `Resources/Public/Css/desiderio.css` (generated)
  - `Resources/Public/Css/rte-contents-desiderio.css` (generated)
  - `Tests/JavaScript/RichTextEditing.test.mjs`
  - `ContentBlocks/ContentElements/cta-banner/assets/frontend.css` and `cta-gradient/assets/frontend.css` (their own
    rules and their generated sections)
  - the generated `<richtext-editing>` section of the other 124 content blocks' `assets/frontend.css` (the same
    elements as in round 2, only the inserted editor classes changed; `stats-bar/assets/frontend.css` is still
    another worker's)

Lab:
- `packages/site_package/Configuration/RTE/Default.yaml` (plugin, accepted rewrites)
- `Tests/E2E/rte-editing-parity.spec.js`, `Tests/E2E/support/rte-roundtrip.mjs`, `Tests/E2E/support/rte-table-cases.mjs` (changed)
- `Tests/E2E/support/rte-page-snapshot.mjs`, `Tests/E2E/support/rte-cta-contrast.mjs` (new)
- this report (round 3 section)
- `img-rte-parity/`:
  - changed: `table-{default,desiderio}-{frontend,visual-editor}-{light,dark}.png`,
    `table-desiderio-backend-form-{light,dark}.png`
  - new: `table-{default,desiderio}-frontend-390.png`, `round3-cta-{banner,gradient}-{light,dark}.png`,
    `round3-imprint-heading-{without-defaults,after}-{light,dark}.png`
- `rte-parity-data/round3/` (new): `after/report.json.gz`, `classic/report.json.gz`, `cta-before.json.gz`,
  `cta-after.json.gz`, `pages-before.json.gz`, `pages-after.json.gz`, `pages-compare.json.gz`,
  `imprint-without-defaults.json.gz`, `imprint-after.json.gz`, `imprint-compare.json.gz`, `list-item-ids-before.tsv.gz`,
  `roundtrip.json.gz`, four `roundtrip-*.html`, `sweep-after.json.gz`, `tables.json.gz`

Lab database: the 12 tt_content records above were changed through DataHandler (only the attribute removed;
history entries written by DataHandler).

Not mine, in the same folders: `img-visual-editor-balloons/`, `wp12-visual-editor-balloons.md`, and the other
workers' files listed in round 2.

### Proposed changelog text (round 3)

**Desiderio**:

```markdown
### Fixed
- A save from the RTE no longer changes text the editor did not touch: italics are stored as <em> (CKEditor wrote
  <i>) and list items carry no data-list-item-id (an editing attribute of CKEditor's list plugin). Both come from
  the new stored-markup plugin (Resources/Public/JavaScript/Rte/stored-markup-plugin.js), loaded by the desiderio
  preset. `vendor/bin/typo3 desiderio:rte:strip-list-item-ids --apply` removes the attribute from records saved
  before, through DataHandler, only where it is the only change.
- Headings in content-block rich text: 107 elements had no heading style, so an h2 looked like body text. Every
  .d-richtext now has default headings (foreground, text-base, semibold, 24px before), at zero specificity, so an
  element's own rule still wins.
- Tables in content-block rich text: a framed table with row lines, a header row and a caption, one step smaller
  than in classic content; a wide table scrolls inside the element instead of widening the page.
- CTA Banner and CTA Gradient: text on the primary surface was below 4.5:1 in most presets (3.64:1 at worst). Both
  paint the theme's band now (the brand colour 12% deeper, its ink 40% further out); at least 6.26:1 light and
  6.53:1 dark in every preset.

### Added
- Documentation/Configuration/RichTextEditor.rst: the RTE presets, their content stylesheets, what a save stores
  and the four rewrites CKEditor still makes.
```

**Lab**:

```markdown
### Changed
- The default RTE preset loads Desiderio's stored-markup plugin: italics are stored as <em>, list items without
  data-list-item-id. The 12 classic records that carried the attribute were cleaned with
  desiderio:rte:strip-list-item-ids.

### Added
- Tests/E2E/rte-editing-parity.spec.js asserts the round trip of both presets; rte-page-snapshot.mjs (computed
  styles of published pages, before and after) and rte-cta-contrast.mjs (CTA contrast in every preset).
```

### Open points after round 3

1. Five records still carry forms of earlier saves that their next save changes once: `<i>` in tt_content 66, 1674
   and 1742, a bare `<table>` in 161701 and 161758. The command could normalise them the same safe way, if wanted.
2. The shared heading default is in the foreground ink. Where an element paints its own surface without setting a
   heading colour (as CTA Banner and CTA Gradient did), a heading in its rich text would need its own rule. The lab's
   content has no such case (checked by the page comparison and Visual QA), but new content could.
3. CKEditor's caption frame (1px nested-editable border) remains the one difference between the page and the Visual
   Editor for tables: an editing affordance.
