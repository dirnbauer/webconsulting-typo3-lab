# WP15: fixes in Innesto, Agent Nexus, Astryx for TYPO3 and the x402 paywall

Work package of 2026-12-05 on branch `overhaul/2026-12`, after `wp14-crawl-fixes.md` ("Left, and why"),
`qa-crawl.md` (finding 8) and `qa-references.md` (P3, P8, F6). The four extensions were not cloned in the lab; they
are now. **Nothing was pushed, tagged or released.** The commits are local, on branch `fixes-2026-12` in each clone.
Nothing ran against production, no paid API was used. Outside requests: anonymous `git clone` of the four public
repositories, anonymous GETs of the links listed below, and `composer require --dry-run` in throw-away projects
under the container's `/tmp` (GitHub, anonymous).

Proof crawl: `~/lab-backups/2026-12-05/qa-crawl/recrawl-wp15/` (the QA crawler, extended by one line so that it
runs in a light or a dark colour scheme; axe at both widths). 123 pages: every Astryx page (en, de), every Agent
Nexus page, `/innesto-demo` and the other pages that show Innesto elements (4 languages), the typewright page, the
three paywalled blog posts. Screenshots: `img-wp15/`.

## Result in short

| Extension | Clone, branch | Defects fixed | Prepared release |
|---|---|---|---|
| Innesto | `packages/innesto`, `fixes-2026-12` (6 commits on `1e8239d` = v2.3.4) | stats area chart `dl` (axe definition-list, dlitem), the same defect in two more elements, English status labels on de/zh/hu, manual install line, TYPO3 minimum, functional suite broken by Visual Editor 1.12 | 2.3.5 |
| Agent Nexus | `packages/agent_nexus`, `fixes-2026-12` (5 commits on `86861b8` = v4.1.3) | diagrams `svg role="img"` with focusable children (axe nested-interactive, 5 pages), scroll areas without a tab stop at 390 px, install line, security page out of date, redirecting docs inventory | 4.1.4 |
| Astryx for TYPO3 | `packages/astryx_typo3`, `fixes-2026-12` (9 commits on `5e169dac` = v2.7.0) | target size of pagination dots and letter segments, list markers shown as dots, current dot covering its neighbour, code block label contrast (chocolate, matcha and three more themes), `facebook/astryx` links, hero install example, install lines, `#one`…`#seven` demo anchors | 2.7.1 |
| x402 paywall | `packages/x402_paywall`, `fixes-2026-12` (4 commits on `fd46ee6` = v1.4.2) | contrast of the price badge, network id and error text, install line, PHPStan failure | 1.4.3 |

Licence files added: **Innesto** and **Astryx for TYPO3** (`LICENSE`, unmodified GPL-2.0 text). Agent Nexus has the
full text; the x402 paywall has a GPL notice (see "Licences"). The owner confirms before anything is published.

## Setup

- Cloned over HTTPS from the source URLs `ddev composer show` names (`github.com/dirnbauer/innesto`,
  `typo3-agent-nexus`, `astryx-typo3`, `typo3-x402-paywall`); all four are public, no credentials were asked for. Each
  clone's HEAD was the commit the lab had installed.
- Linked with `Build/Scripts/lab-link.sh <name>` inside the container. All four pairs were already in its `CLONES`
  list (`innesto`, `agent_nexus`, `astryx_typo3`, `x402_paywall`); the script recorded them in `.lab-links`. Restore
  with `Build/Scripts/lab-link.sh --restore <name>` before a `composer update`, as the script says.
- Each clone has its own dev install (`composer install` inside the clone, in the container, with
  `COMPOSER_HOME` set to a config without the GitHub API). `vendor/`/`.Build/` are git-ignored and stay in the
  container.

## Innesto

### Stats with Area Chart on `/innesto-demo` (axe `definition-list`, `dlitem`)

**Confirmed** on all four language versions before the change: `dl.innesto-stats-area-chart > div.__card >
dt + div.__row > dd`. A `dd` inside a nested `div` is not a definition, and axe reports both rules.
**Cause:** the graft of the blocks.so stats-10 component kept React's wrapper `div`s inside the `dl`.

**Same class elsewhere in the package** (found by a new test, see below): Stats with Badges (`dt` inside
`div.__row`) and Stats with Circular Progress (the progress ring `div` and a body `div` inside the `dl` group).
These two are not on any lab page, so the crawl could not see them.

**Fix** (`640ff38`), in the extension's own markup style: the three elements render `ul.innesto-… role="list"`,
each card an `li`, label and value `p` with the same classes; the list gets `padding:0; list-style:none`. The look
is unchanged (`img-wp15/innesto-stats-area-chart-after-*`). The other seven `dl` elements of the package are valid
and stay definition lists.

**Test:** `ContentElementConformanceTest::i7DefinitionListsHoldOnlyTermsAndDescriptions` walks the HTML tags of
every frontend template (Fluid and component tags are transparent) and reports a `dt`/`dd` outside a `dl` group and
anything but `dt`/`dd` inside one. On the old templates it reported exactly the 10 violations of the three elements,
and nothing else; now none. Functional `SeedDemoRecordsTest` renders every shipped element through the frontend.

### Labels in English on the translated demo pages

**Found** while checking the translation class: Innesto ships only English for its frontend labels, so `/de`, `/zh`
and `/hu/innesto-demo` showed "Critical", "Observe", "Within target". **Fix** (`8a9de43`):
`Resources/Private/Language/{de,zh,hu}.labels.xlf` (15 units each, XLIFF 2.0, `state="final"`; short UI labels in the style of
`de.preview.xlf`, none addresses the reader), and `de.labels.xlf` for the 19 elements' titles and descriptions
(backend). Checked live after a full cache flush: "Kritisch / Beobachten / Im Zielbereich", "严重 / 观察 /
在目标范围内", "Kritikus / Figyelendő / Célon belül".

### Statements and install line

- The manual's install block was a bare `composer require webconsulting/innesto` with the claim "the repository
  declaration is part of the package"; Composer does not inherit repositories, and the line does not resolve. Now
  the three `composer config repositories.*` lines and `composer require webconsulting/innesto:^2.3`, as in the
  README (resolves to v2.3.4, see "Install lines").
- README and manual said "TYPO3 14.3 LTS"; `composer.json` requires `^14.3.7`. Both now say 14.3.7 or newer
  (`01b0d25`).

### Functional suite broken (not a site defect)

`composer ci:tests:functional` failed with 9 errors before any change: "Package "visual_editor" depends on package
"rte_ckeditor" which does not exist". Visual Editor 1.12.0 (released 2026-12-03) requires `typo3/cms-rte-ckeditor`.
Both functional test classes now load `rte_ckeditor` (`42d92dd`). The same would fail in the repository's CI.

## Agent Nexus

### Protocol diagrams (axe `nested-interactive` on `/agent-nexus/a2a`, `/a2ui`, `/ag-ui`, `/ap2`, `/ucp`)

**Confirmed:** the diagram in the iframe has `<svg … role="img" aria-labelledby="archify-diagram-title
archify-diagram-description">` with focusable message rows and legend entries inside (`tabindex`), plus the buttons
the viewer script adds. An image's children are presentational, so a screen reader cannot reach them. The QA report
named three pages; the crawl showed all five protocol pages.

**Cause:** Archify 3.2 (the pinned third-party renderer, MIT) writes `role="img"` on the root of an interactive
diagram. The HTML is generated, so the fix belongs in the generator.

**Fix** (`8ccd177`): `Build/render-diagrams.mjs` exports `accessibleDiagram(html)`, which turns exactly the root
`svg` (the one with `data-reader-fit`) into `role="group"` and keeps its `aria-labelledby`; it throws when Archify's
output no longer has exactly one such root, so a changed upstream stops the build. `main()` writes the delivered
file through it. The five committed diagrams were transformed with that function and `Build/diagrams.lock.json`
updated (generator and HTML hashes); `npm run diagrams:check` passes. **Not re-rendered with Archify:** that needs a
clone of the Archify repository, which this brief does not cover; the transform runs on the exact delivered bytes
(the script checked each file against its old lock hash first), so the result is what `npm run diagrams` produces.
The owner may run `npm run diagrams` once to confirm.

**Tests:** `Tests/JavaScript/DiagramAccessibility.test.mjs` (7 tests: the transform, its failure cases, and every
delivered diagram's root is a named group). Before the change the per-diagram tests failed, after: 15/15 JS tests.

### Statements and install line

- README and `Documentation/Installation.rst`: bare `composer require webconsulting/agent-nexus` does not resolve
  (not on Packagist). Now with `composer config repositories.agent-nexus vcs …typo3-agent-nexus.git` and
  `:^4.1` (resolves to v4.1.3).
- `Documentation/Security.rst` said the rate limiter "fails open" when its cache is unavailable. Since 4.1.3 the model
  buckets fail closed (the release's own changelog); the page now says both.
- `guides.xml` declared a `t3tsconfig` inventory that no page uses and whose address redirects (303 to the
  TypoScript reference); removed (`29c7cc1`).

### Scroll areas at 390 px (axe `scrollable-region-focusable`, found by this crawl)

The diagram's scroll container and the endpoint table on all five protocol pages are wider than a phone and had no
tab stop. Both are named regions with `tabindex="0"` and a focus ring now (`0ca029e`). Functional suite: 185 tests OK.

### Checked, unchanged

- German labels: all 10 files are XLIFF 2.0 with `state="final"`, every unit has a target. 84 targets equal their
  source ("Agent Card", "Status", "Token", "Stream", "Session"…): protocol terms and loanwords the existing German
  texts keep on purpose. The Agent Nexus site has no other language.
- The same Archify `role="img"` sits in the lab's own diagram `packages/site_package/Resources/Public/Diagrams/
  typewright-create-content.html` (`/ai/typewright-connector`, 4 languages). It is not one of the four packages;
  the same one-attribute change applies there (or rendering it with Agent Nexus' `accessibleDiagram()`).

## Astryx for TYPO3

### Target size (axe `target-size` on `/astryx-typo3/components/hero` and `/navigation`, en and de)

**Confirmed and measured:** the hero slideshow's dots were 16 × 16 px, the letter segments "I" and "L" of the
directory index 24.2 × 28 and 23.9 × 28 px.

**Cause, found by measuring** (the QA report's suggestion of more padding would not have helped):
`.astryx-pagination-dot` declared `box-sizing: content-box`, an 8 px mark and 8 px padding, i.e. 24 px. But the rule
sits in `@layer astryx-components`, and the site's unlayered `*, ::before, ::after { box-sizing: border-box }` reset
wins over any layered rule, so the box shrank to its 16 px of padding. In the slideshow the dot is also an `<a>`
inside an `<li>`, left inline, which ignores its size. A third defect showed up in the screenshots: PaginationDots
is a `<ul>` with its default disc markers, and **the six small dots visitors saw were those markers**, not the
dots (`img-wp15/astryx-hero-dots-before-*`).

**Fix** (`b7832b5a`, `Resources/Private/Css/components/07-navigation.css`, bundle rebuilt with `npm run build:css`):
the dot is a `display: block` box, 1.5 rem in border-box terms with the mark drawn by padding (works with or without
the reset); the small dot uses the same 24 px target; the dots' `ul` drops its markers and padding; a small segment is
at least 1.5 rem wide. The first after-crawl still flagged one dot per page: the current dot grew by
`transform: scale(1.5)`, which scaled its whole box over a third of the next dot's target; it now draws a 12 px mark
by padding inside its own 24 px box (`6026aa34`). Measured after: every dot 24 × 24, letters ≥ 24 × 28; axe finds
nothing on either page.

### Contrast of the code block label (axe `color-contrast` on `/components/content`, `/themes/chocolate`, `/themes/matcha`, en and de)

**Confirmed:** "shell" in `.astryx-codeblock-header` is `--color-syntax-comment`: #B88859 in chocolate, #707E46 in
matcha. **Cause:** the extension's contrast audit (`Build/Scripts/audit-contrast.mjs`) did not list this pair, so the
corrector never looked at it. **Fix** (`b39e453e`), in the extension's own mechanism: three audited pairs (syntax
comment on the syntax background, on card, on surface, the latter two for the `section` variant), and the token added
to `build-contrast-overrides.mjs`. With the new pairs the audit reported 12 failures in chocolate light, matcha
light and dark, frost dark, solar dark and retro dark (2.48–4.41:1); the corrector moved only that token in those
themes (e.g. chocolate light #B88859 → #815f3e). `npm run audit:contrast`: 2,500 pairs, no failures.

### Links and install lines (qa-references P3, F6)

- `github.com/facebook/astryx` (301 → `github.com/meta/astryx`) replaced in 16 files: the closing call to action in
  `AstryxSiteDefinitions.php`, the fixtures of hero-code, feature-grid, feature-bento and footer-social-row, the theme
  overview template and its generator, both build scripts that query the upstream, `Build/astryx/*.json`, the theme
  CSS header, README, manual, `THIRD_PARTY_NOTICES.md` (`9dcb0083`). `meta/astryx`, its tag `v0.7.4` and its
  `LICENSE` answer 200.
- Hero-code fixture: "# One install line is all this band needs\ncomposer require webconsulting/astryx-typo3" does
  not resolve. Now the comment "Astryx for TYPO3 and the packages it builds on are not on Packagist", the three
  `composer config repositories.*` lines and `composer require webconsulting/astryx-typo3:^2.7` (resolves to v2.7.0).
  The same correction in README and `Documentation/Installation/Index.rst`, which also named the schema script by the
  lab's clone path (`packages/astryx_typo3/…`); it is now `vendor/webconsulting/astryx-typo3/Build/Scripts/
  apply-schema.php`, the path in a Composer project (`9897081d`). The block scrolls sideways at 390 px, as the code
  block is built to (a focusable scroll area); the page itself does not overflow.
- German: the new snippet and the new demo titles have entries in
  `packages/site_package/Resources/Private/Data/Translations/astryx/de.json` (17 added, sorted, nothing else
  changed). `sitepackage:content:translate --site=astryx --languages=de --pages=1296,1304 --dry-run --missing=-`
  reports no missing text. The Desiderio memories already carry the `meta/astryx` credit (WP14).

### The `#one` … `#seven` demo anchors on `/astryx-typo3/components/navigation`

**Confirmed:** the anchor bar, outline rail and jump list fixtures link `#one`…`#seven`; no element carries such an
id. **Fix** (`90da4c84`): the three fixtures now name sibling elements of the Navigation chapter ("Card menu", "Row
menu", … "related links") as `{{element:<CType>}}`; `SeedAstryxSiteCommand::resolveElementAnchors()` replaces that
with `#c<uid>` once the page holds its elements (every element renders `<a id="c<uid>">`), or `#main-content` if the
page lacks the type. German records copy the link and render the default uid, so the anchors work in both
languages. **Test:** `SeedAstryxSiteCommandTest::inPageNavigationLinksPointAtSectionsOfTheirPage` seeds the site and
checks every `#…` link of `astryx_typo3_nav_item` names an element on the same page.

### Applied in the lab (no reseed)

So the crawl could show the result without a reseed of the Astryx site, a script wrote what the seeder and the German
translation step would write, on the existing records only: 126 field values in `tt_content` (hero-code text en/de,
four `secondary_link`), `astryx_typo3_icon_lead.link` (56 `facebook` links), `astryx_typo3_nav_item` (title and link
of the 16 demo items in en and de, 2 `facebook` links). Dry run first; the old rows are saved in
`~/lab-backups/2026-12-05/qa-crawl/recrawl-wp15/db-backup-astryx-before.json`. The lab's Vite bundle was rebuilt
(`vite build` in the container) and the page cache flushed after each build.

### Checked, unchanged

- Language files: 512 XLIFF 2.0 files, all `state="final"`; 7 targets equal their source ("Sitemap", "News",
  "Theme", "Code"…), correct in German. `de.library_keywords.xlf` repeats German text in `<source>`; the loader
  ignores the target file's source, so it works, but the next upstream sync may want to align it.
- `package.json` still said 2.6.1; it follows the release now (2.7.1, with `package-lock.json`).
- README "Engine: Desiderio 4.29+" agrees with `composer.json` (`^4.29`). The 2.7.0 changelog notes that the
  collector 2.x needs a Desiderio release after 4.36.0; Composer resolves that through Desiderio's own constraint.
  Raising the floor is the owner's call.

## x402 paywall

### Contrast on the paywalled blog post (axe `color-contrast`, `/blog/wintersachen-richtig-verstauen`, en, zh)

**Confirmed:** `.x402-paywall__price-badge` #059669 on #ecfdf5 = 3.58:1; `.x402-paywall__caip2` thinned with
`opacity: 0.7` = 2.67:1 on the light card. **Same class in the file:** the error box #dc2626 on #fef2f2 = 4.41:1.
**Fix** (`fdba2c5`, `Resources/Public/Css/paywall.css`): `--x402-accent: #047857` (5.21:1), `--x402-error: #b91c1c`
(5.91:1), no opacity on the network id (muted colour, 4.63:1). Dark palette unchanged (all ≥ 5.06:1).
**Test:** `tests/Unit/Resources/PaywallStylesheetContrastTest` (8 tests) reads both palettes of `paywall.css` and
checks the six text pairs, the pay button, and that no text is thinned with opacity.

### Also

- README and manual: bare `composer require webconsulting/typo3-x402-paywall` → repository line +
  `:^1.4` (resolves to v1.4.2) (`4cea9de`).
- `Build/Scripts/runTests.sh -s phpstan` failed before any change: PHPStan 2.x reads `ReportingPeriod::values()`'s
  PHPDoc and calls an assertion of `ReportingPeriodTest` always true. The runtime check stays, with a targeted
  `@phpstan-ignore` and the reason (`3180470`).
- `x402.org/facilitator` (the documented default) answers 404 on GET, which is normal for the API base;
  `/facilitator/supported` answers 200.

## The defect classes across the four packages

**XLIFF state.** TYPO3 14.3.12's `XliffLoader` (`vendor/typo3/cms-core/Classes/Localization/Loader/XliffLoader.php`)
reads `approved` in XLIFF 1.2 and, for 2.0, skips a segment with `state="initial"` or `"translated"` when
`requireApprovedLocalizations` is on (`reviewed` and `final` load). All files in the four packages are XLIFF 2.0; none
has a skipped state or `needs-translation`; every translation unit has a target. Missing translations: only Innesto
(above). Agent Nexus, Astryx and the paywall ship German, which is all their sites use.

**Links.** 139 URLs that a page, the README, the manual, a fixture or a label shows (from 396 in the four repositories;
schema `$id`s, API endpoints and placeholders excluded), each one anonymous GET (`Range: 0-0`). Results:
`facebook/astryx` (fixed), the `t3tsconfig` inventory (removed); the rest answer 200/206 or redirect to the same
content (`.git` clone URLs, `apps.apple.com`, `forge.typo3.org`, Google Maps, `x402.org` → `www.x402.org`,
`get.typo3.org/14` → the download). `iso.org` (2 demo links in Astryx) answers 403 to scripts, as in the QA run.
`ucp.dev/schemas/common/payment_ap2_mandate.json` (404) is the upstream schema's `$id`, quoted as such in
`KnownSpecConflicts.rst`; left. `ingest.eu.signalbureau.io` is the fictional Innesto terminal demo.

**Version, requirement, licence statements.** Checked README, manual, changelog page and seeded fixtures against each
`composer.json`: fixed the Innesto TYPO3 minimum and the Agent Nexus security statement (above); Agent Nexus,
Astryx and the paywall state their minimum versions correctly. All four say GPL-2.0-or-later, as `composer.json`
does; Astryx's statement that upstream Astryx is MIT matches `meta/astryx`'s licence.

**Install lines.** `composer require --dry-run` in four throw-away projects under the container's `/tmp`, with the
new lines: innesto → v2.3.4, agent-nexus → v4.1.3, astryx-typo3 → v2.7.0, typo3-x402-paywall → v1.4.2 (the current
tags; the new patch versions resolve the same once tagged). The old bare Astryx line fails ("Could not find a matching
version").

## Licences

Innesto and Astryx for TYPO3 had no licence file. Both got `LICENSE`, byte-identical to Agent Nexus' `LICENSE` and to
TYPO3 core's `vendor/typo3/cms-core/LICENSE.txt` (md5 `b234ee4d…`), i.e. the unmodified GPL version 2 text.
I did **not** take `packages/desiderio/LICENSE` or `packages/skillflow/LICENSE`, which the brief suggested: Desiderio's
differs from the core text (FSF address and the closing example replaced) and Skillflow's has a project header in
front of the licence, so neither is the unmodified text. The owner may want to align those two.

The x402 paywall's `LICENSE` is the 18-line GPL notice ("either version 2 … or any later version"), not the licence
text. That is a licence file, so I left it; adding the full text is a one-file change if wanted.

## Tests

| Suite | Result |
|---|---|
| Innesto `composer ci` (cgl, PHPStan level 8, unit, functional) and `runTests.sh -s lint` | 0 of 14 files to fix; no errors; **164 unit** (2,856 assertions); **9 functional**; lint and XLIFF OK |
| Agent Nexus `ci:php:lint`, `ci:cgl`, `ci:phpstan`, unit, functional; `npm run diagrams:check`; `node --test Tests/JavaScript` | 0 of 384; no errors; **1,049 unit**; **185 functional**; 5 diagrams match; **15 JS** |
| Astryx `composer lint`, `cgl:check`, `phpstan`, `test:unit`, `test:functional`; `npm run audit:contrast` | OK; 0 of 23; no errors; **57 unit** (15,313 assertions); **228 functional**; 2,500 pairs, no failures |
| x402 `runTests.sh -s lint/cgl/phpstan/unit/functional` | OK; 0 of 67; no errors (after the fix); **131 unit** (8 new); **12 functional** |
| Lab `vendor/bin/phpunit -c Build/UnitTests.xml` | **478 tests OK** |

`composer validate --strict`: valid in all four (three warn about their git-ignored local lock files after the
version bump).

## Prepared releases (not tagged)

Each bump touches the places the repository's last release commit touched.

- **Innesto 2.3.5** (`7448d51`): `composer.json` `extra…version`, `Documentation/guides.xml` `release`, `CHANGELOG.md`.
- **Agent Nexus 4.1.4** (`a894e22`, changelog follow-up `aefe095`; `guides.xml` is in `29c7cc1`): `composer.json`, `guides.xml`, `CHANGELOG.md`.
- **Astryx for TYPO3 2.7.1** (`8cf89daf`, changelog follow-up `487cb127`): `composer.json`, `ext_emconf.php`, `guides.xml`, `CHANGELOG.md`, the
  integrator page `Documentation/Changelog/Index.rst` (reseed note), `package.json`/`package-lock.json`.
- **x402 paywall 1.4.3** (`efc66ec`): `guides.xml`, `CHANGELOG.md`, `Documentation/Changelog/Index.rst` (also gains the
  missing 1.4.2 line).

The changelog texts are in each `CHANGELOG.md`; in short:

- Innesto 2.3.5 — Fixed: three stat elements render lists instead of broken definition lists (rule I7); status and
  usage labels in German, Chinese, Hungarian, element titles in German; install lines that resolve, TYPO3 14.3.7
  minimum; functional tests load `rte_ckeditor`. Added: `LICENSE`.
- Agent Nexus 4.1.4 — Fixed: diagram root is a named group (nested-interactive); scroll areas take focus; install line; security page on the
  rate limiter; unused inventory removed.
- Astryx 2.7.1 — 24 px targets for dots and small segments, dot markers gone, current dot inside its own target; code block label 4.5:1 in every theme;
  `meta/astryx` links; install lines and hero-code demo that resolve; in-page navigation demos link to real sections;
  `LICENSE`.
- x402 paywall 1.4.3 — WCAG AA contrast on the 402 page; install line; PHPStan.

No repository keeps separate upgrade notes besides Astryx's integrator changelog page, which has the reseed note.

## What the final reseed has to run

- **Astryx:** `astryx-typo3:site:seed --content` (step 9 of `docs/content/seeding.md`), then
  `sitepackage:content:translate --site=astryx --languages=de` (the German memory has the new entries). This replaces
  my direct record updates with the seeder's own output; without it nothing is lost, as the records already hold
  the same values. Needs the linked clone (or the 2.7.1 release).
- Innesto, Agent Nexus, x402: nothing to seed. The changes are templates, CSS, labels and static files.
- After the clones are released and the lab updates to them: the lab's Vite build (the production image runs it) and a
  full `cache:flush` (XLIFF).
- The planning thread commits `packages/site_package/Resources/Private/Data/Translations/astryx/de.json` (17 new
  entries) in the lab.

## Before and after (crawl)

Same 123 pages before (`before-light/`, `before-dark/`, crawled before any change) and after (`after-light/`,
`after-dark/`; hero and Agent Nexus pages crawled again after the last two fixes), 390 and 1440 px, light and dark
colour scheme, axe at both widths. A page counts once per check. Script `recrawl-wp15/compare.py`, result
`compare.json`.

| Check | Pages before | Pages after | Note |
|---|---:|---:|---|
| axe definition-list / dlitem | 4 / 4 | 0 / 0 | Innesto, `/innesto-demo` en, de, zh, hu |
| axe nested-interactive | 9 | 4 | the 5 Agent Nexus pages fixed; left: the lab's own diagram on `/ai/typewright-connector` (4 languages) |
| axe target-size | 4 | 0 | Astryx hero and navigation, en and de |
| axe color-contrast | 11 | 2 | fixed: Astryx code block (6 pages), x402 badge (3 posts); left: Astryx `/themes` (en, de) in dark only, see "Left" |
| axe scrollable-region-focusable | 5 | 0 | Agent Nexus protocol pages at 390 px (not in the QA report, which ran axe on desktop only) |
| missing same-page fragment | 2 | 0 | Astryx `#one`…`#seven`, en and de |
| axe document-title / html-has-lang | 2 / 2 | 0 / 0 | `/de` and `/zh/ai/agent-nexus` in the before run only; not reproduced, not a change of this package |
| horizontal overflow at 390 px | 0 | 0 | also with the longer hero-code snippet |
| HTTP errors (other than the paywall's 402) | 0 | 0 | |

Screenshots (`img-wp15/`, `<case>-<before|after>-<light|dark>-<390|1440>.png`): before images exist where only CSS
values changed and were made by injecting the old rules into the current page (dots, letter bar, code block in
chocolate and matcha, paywall); the others show the result (anchor bar, outline rail, hero code, Innesto area chart
and status cards in German, the A2A diagram).

## Could not fix, or left

- **Lab diagram on `/ai/typewright-connector`** (nested-interactive, 4 languages): the same Archify `role="img"` in
  `packages/site_package/Resources/Public/Diagrams/typewright-create-content.html`, lab code outside these four
  packages. Change `role="img"` to `role="group"` on its root `svg`.
- **Astryx theme overview, dark** (`/astryx-typo3/themes`, en and de, colour scheme dark only; also in the before
  run, which was the first one in dark): the success badge in the chocolate and matcha sample cards. The page itself
  runs the "neutral" theme, and the generated rule `[data-astryx-theme="neutral"] .astryx-badge[data-variant=
  "success"]` (`astryx-theme.css`, the last cascade layer) reaches into the nested sample cards: neutral's opaque
  success fill (#64AF4C) with the sample theme's `--color-on-success` (brown or olive) on top. The cause is the
  theme generator (`Build/Scripts/build-astryx-theme.mjs`) scoping theme rules as descendants, which affects every
  nested theme; changing that is beyond a patch and needs the upstream sync's look. Not changed.
- **Archify re-render** of the Agent Nexus diagrams: not run (needs a clone of the third-party repository); the
  transform was applied to the delivered files, the lock verifies them.
- **German backend labels of Innesto's elements** were checked as files (well-formed, `final`), not in a German
  backend session; no backend user was created in this package.
- x402's licence notice, Desiderio's and Skillflow's licence texts: see "Licences" (owner's call).

## Proposed lab changelog text

- Fixed: the Innesto stat cards, the Agent Nexus protocol diagrams, the Astryx pagination dots, letter bar and code
  block labels and the x402 paywall now pass the axe checks of the QA crawl (definition lists, nested interactive
  content, target size, contrast), in light and dark and at 390 px.
- Fixed: Astryx links to `github.com/meta/astryx`; its in-page navigation demos link to sections of their page; the
  install examples of Innesto, Agent Nexus, Astryx and the x402 paywall resolve.
- Fixed: Innesto's status labels in German, Chinese and Hungarian.
- Changed: Innesto, Agent Nexus, Astryx for TYPO3 and the x402 paywall are development clones in `packages/`
  (`lab-link.sh`); Innesto and Astryx carry a `LICENSE` file.
