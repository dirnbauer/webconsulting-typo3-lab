# QA4: what the final checks left open

Written 2026-12-06 by the implementation worker (Claude Code, Opus 5.5) on branch `overhaul/2026-12` of the lab
(DDEV on OrbStack, TYPO3 14.3.12). Nothing committed, pushed or tagged in any repository; nothing sent to production
or to anyone; no Composer run, no `lab-update`, no paid call, no new image generated. The other worker active at the
same time (database cleanup command, its tests and runbook, `sync-coolify.sh`) was not touched.

Snapshots: **`qa4-leftovers-before-20261206`** (02:48, before my first database change) and
**`qa4-seed-pass-before-20261206`** (03:46, before the seed pass). Logs: `~/lab-backups/2026-12-06/qa4/`
(`seed/*.log`, `crawl/`). Scratch scripts (image probe, contrast cross-check): see "Method". Screenshots: `img-qa4/`.

## Result in short

- **Crawl, all 1,093 pages × 4 views** (QA1's script, unchanged): pages without a finding **925 → 1,061**, **1,080** with the template re-pass
  (QA1 pass 4 → this pass); pages with a finding 168 → 32. Gone: blurry template images 152 pages → 19 → **0** after
  the follow-up pass over the 237 template pages, distorted images 16 → 0, heading gaps on the RTE showcase 24 → 0
  (6 classes × 4 languages), Astryx contrast 2 → 0, placeholder links 98 URLs → 0. Nothing new.
- **Seed pass** complete: full styleguide seed and every step `lab-update` runs after it, the seeds of the sites I
  changed, the translate step (Desiderio de/zh/hu, Astryx de), **gap check 0 / 0 / 0 and 0**, Solr 305 items,
  0 failed; the film seeder reports **0 changes** (it restored the film elements the styleguide seed removed, on 61
  pages, 670 among them).
- **Tests:** lab 587 OK, Desiderio 1,591 OK, Astryx 61 OK (+ contrast audit 9,256 pairs, 0 failures), templates
  265 OK + 106 JS tests, notices/banned/consistency/CSS checks pass; PHPStan clean on every changed class (one older
  finding in QA1's `FormRendererRecordTest.php`).

## 1. Template sites: blurry images, and Parley's stretched call to action

**What was wrong.** The ten templates take over upstream CSS that draws most photos with `object-fit: cover`
into boxes of another shape than the photo (a 3:2 photo in a 4:5 arch, a landscape hero filling a phone screen, a
card whose height is set by `min-height`). Every Picture atom wrote `sizes` as the box *width*, so the browser chose
a file as wide as the box; cover then enlarged it to the box *height*. Measured per slot (probe below, 390 px at 2×,
1280 px and 1920 px; box, object-fit, `sizes`, the chosen file's real pixels):

| Template | Slots with a 1× upscale or distortion (390/1280) | Worst case before |
|---|---:|---|
| Fernlow | 5 | full-screen hero on a phone: box 390×844 needs 1,264 px, got an 800 px file (1.58×, 3.2× at 2×); the 4:5 arches 1.6× |
| Parley | 5 | CTA painting **stretched** 1.31× (`object-fit: fill`), hero stretched; quote avatars a 36 px file in a 52 px box |
| Quell | 5 | full-screen hero 1.68×; work cards with `sizes` of a 4-column grid in a 2-column grid |
| Odera | 5 | banner 1.37× on phones (its image is 120 % of a 72vh band) |
| Ocra | 5 | split figures `min-height`-tall (1.3–1.4×); the first, double-size thumbnail with single-column `sizes` |
| Ombra | 3 | reservation photo **stretched** (the img's `height="1200"` attribute became its height); hero 1.58× |
| Yoga Fitness | 5 | page heroes on phones 1.8×; blog cards with 3-column `sizes` in 2 columns |
| Atelier Kō | 4 | 4:5 credit tiles 1.3×; page heads 50vh/72vh tall |
| Quiet Pages | 3 | hero 1.58× on phones; credit thumbnails with `sizes` 17rem in a 24rem box |
| Halftone | 1 | the plates (photo behind the type) taller than wide on phones, 1.6–1.85× |

**Upstream check (Parley).** The licence notices name `agnilem/parley-astro` at `50a9056`. Its snapshot
(`Build/Templates/parley/snapshot/pages/index.html`) shows the same markup, `<img class="cta__bg"
src="/assets/cta-sunset.webp">`, and its CSS the same `.cta__bg { object-fit: fill; width: 139.44%; height: 100% }`
(1,729 × 500 px). The upstream asset is the same file we ship (2,048 × 778, sha256 `4907ad68…`, kept "as published" in
`assets.yaml`): upstream stretches it too, and has no larger or differently shaped version. So nothing was taken over;
the correction is ours and the notices are unchanged (`build-notices.php --check`: up to date).

**What changed** (`packages/webcon_templates`, uncommitted):

- `Classes/Imaging/CoverGeometry.php` (pure arithmetic) and the ViewHelper `tpl:image.cover`
  (`Classes/ViewHelpers/Image/CoverViewHelper.php`). Three answers, chosen per slot:
  - **`aspect`** for a box of one fixed shape: every candidate is cropped to that shape by TYPO3's processing
    (`width="800c"`, `height="1000c"`, with the CSS `object-position` as crop offset, e.g. `c+44` for
    `object-[72%_50%]`); `sizes` (the box width) is then exact. Never wider than the widest crop the source (or the
    editor's crop area) holds.
  - **`viewport`** for a box sized by the viewport (`"100vw 46vh; (min-width: 768px) 100vw 68vh"`, or a shape per
    breakpoint, `"92vw 4/5; (min-width: 1024px) 100vw 100vh"`): no crop; `sizes` asks for the width cover draws,
    `(max-aspect-ratio: 1500/1000) 150vh, 100vw`.
  - **`box`** for a box whose shape changes at a breakpoint: no crop (a crop would change the composition at the other
    breakpoint); `sizes` scaled by the factor of the tallest shape.
- All ten Picture atoms accept `aspect`, `viewport`, `box`, `offsetX`, `offsetY` (and pass `width`/`height` of the
  crop to `f:image`); the Photo/Frame atoms of Fernlow, Odera, Quell and Ombra hand them on.
- 61 slot calls across the ten templates set their shape (listed in `Tests/Unit/Themes/CoverSlotsTest.php`); four
  `sizes` that described the wrong column count corrected (Quell cards per count, Yoga blog cards, Ocra's double
  thumbnail, Quiet Pages credits); Parley's quote avatars fetched at 104 px for a 52 px box.
- **Stretched pictures keep their proportions:** Parley `.cta__bg, .hero__img { object-fit: cover }`
  (`Parley/Css/overrides.css`), the CTA with `sizes="1729px"` (the panel draws it 1,729 px wide at every width) and
  the hero with the width cover takes on a phone; Ombra `.reservation-bg { height: auto }`.
- **Sources too small: shown no larger than they are:** `object-fit: scale-down` for credit thumbnails whose source
  is narrower than 600 px (Parley's 208 px avatars, Yoga's 240 px avatars) and for Quell's page photo when it is a
  portrait or narrower than 1,200 px.
- Theme CSS rebuilt (`build-css.mjs --all`; `--check` reports all ten current).
- Tests: `Tests/Unit/Imaging/CoverGeometryTest.php` (6), `Tests/Unit/Themes/CoverSlotsTest.php` (3, every slot the
  crawl found and both stretched pictures).

**Proof** (probe of all 237 template pages, `probe2.mjs`, comparing the drawn size with the real pixels of the file
the browser chose):

| | Before | After |
|---|---:|---|
| Pages with a 1× upscale (> 1.15) at 390 px@2× or 1,280 px (my probe; the crawl's measure: 152 → 0) | 61 | **0** |
| Pages with a distorted image | 16 | **0** |
| Pages with an image below 2× on a phone (note, "soft") | 71 | 18 (the source is smaller than 2× the box) |
| Slots with a 1× upscale or distortion, 390/1,280/1,920 px | 41 | 16 (all at 1,920 px only, see "Open") |

The crawl's own image classes are in "Crawl". Screenshots: `img-qa4/03-parley-cta-before-fill.png` (as upstream
draws it), `04-parley-cta-after-cover.png`, `05-fernlow-arch-after-390.png`.

## 2. Astryx: the 4.27:1 badge, and a contrast audit that missed the rules

**What was wrong — two things, neither a token of chocolate or matcha.**

1. The theme overview nests every theme inside the site's theme (body `neutral`, a card per theme). The theme
   stylesheet scoped each theme's component rules as plain descendant selectors
   (`[data-astryx-theme="neutral"] .astryx-badge[data-variant="success"]`), so the site theme's rule also matched
   inside the cards. Chocolate and matcha are the two themes without a success-badge rule of their own, so their cards
   showed **neutral's fill (#64af4c) under their own label colour (#4a3520): 4.27:1**, a pair neither theme puts on a
   page of its own.
2. The contrast audit read only token pairs from a hand-written list. It never saw the pairs the per-theme component
   rules declare (badges, the destructive button, the error toast), and the generator that corrects tokens had moved
   `--color-on-error` for the error toast alone, which **took the error badge of 19 dark themes down to 2.60:1**.
   In the browser, every theme as page theme and as nested card, light and dark, 2,000 pairs measured from computed
   styles: **102 below 4.5:1** (49 on single-theme pages: error badge ×19, info badge ×12, `kbd` and avatar initials
   ×7 each, destructive button ×4; 53 in nested cards).

**What changed** (`packages/astryx_typo3`, uncommitted):

- `Build/Scripts/build-astryx-theme.mjs`: a theme's descendant rule stops at a nested theme
  (`…:where(:not([data-astryx-theme="X"] [data-astryx-theme]:not([data-astryx-theme="X"]) *))`, zero specificity, so
  nothing else in the cascade moves). Cost: `astryx-theme.css` 666 → 896 kB (gzip 36 → 80 kB); the lab bundle
  `Main-*.css` 897 → 1,123 kB (gzip 98 kB).
- `Build/Scripts/lib/theme-tokens.mjs`: `cssRules()`, `rulePairs()` (every rule of the three shipped stylesheets that
  paints a colour on a background of its own; theme rules for their theme, shared rules where the theme has none),
  a nested `var()`/`light-dark()` resolver.
- `Build/Scripts/build-contrast-overrides.mjs`: a token is corrected against **every** background it is read on
  (hand-listed and rule pairs at once); where no single value serves all of them, the rule is corrected for that
  theme only. Regenerated `07-contrast-overrides.css`.
- `Build/Scripts/audit-contrast.mjs`: measures the rule pairs too, and fails when a theme rule lacks the nested-theme
  boundary. 2,500 → **9,256 pairs, 0 failures.**
- Site texts that state the count follow it: `AstryxSiteDefinitions` (home, FAQ "Does every theme meet WCAG 2.2 AA?",
  accessibility text) and the docs say 9,256 instead of 1,600/1,500; German memory
  `Translations/astryx/de.d/qa4-contrast.json`; canon `facts.astryx.contrast_pairs` 9256.
- Test `Tests/Unit/ContrastAuditTest.php`: runs the audit (fails on any pair below 4.5:1 for text, 3:1 for icons,
  and on a missing boundary) and checks that the site texts state the number the audit counts.
- CSS rebuilt; the lab's Vite build run once.

**Pairs corrected** (values light → dark as written to `07-contrast-overrides.css`; ratio before → after):

| Theme(s) | Pair | Before | Correction |
|---|---|---:|---|
| neutral, harbour, ember, linen, orchid, cobalt, moss, clay, plum, sand, ink, lagoon, rose, graphite, frost, latte, solar, retro, midnight (dark) | error badge (on-error on the error fill) | 2.60 | `--color-on-error` back to upstream's dark #111111; the error toast, which needs light text, gets its own rule colour (#fafafa, 4.50) |
| ember, orchid, cobalt, moss, clay, sand, lagoon, rose, latte, solar, retro, midnight (dark) | info badge (on-accent on the accent fill) | 2.75–4.45 | `--color-on-accent` darkened, checked against all 10 backgrounds it is read on |
| chocolate, matcha, stone (light/dark) | destructive button | 1.00–4.06 | rule colour (chocolate #141414 / #3b2a1a, matcha #141414 / #2a3013, stone uses its own text-red rule) |
| butter, chocolate, gothic, y2k, stone (light and/or dark) | error toast | 1.25–3.97 | rule colour per theme, 4.50–4.59 |
| chocolate, matcha, stone | step indicator "complete" (on-success on success) | 1.00–4.25 | `--color-on-success` |
| matcha, y2k, clay, sand, lagoon, rose, midnight (light) | `kbd`, avatar initials (secondary text on the neutral wash) | 4.04–4.38 | `--color-text-secondary` |
| chocolate, stone, y2k, sand, matcha (light) | mega-menu and collapse icons (3:1) | 2.82–2.94 | `--color-icon-secondary` |
| frost, solar, retro (dark) | code block label on card | 3.76–4.33 | `--color-syntax-comment` |
| plus | the corrections the generator already made (status inks, text-accent, badges of chocolate/matcha light …) | | unchanged in kind, regenerated |

**Proof.** Browser cross-check (`browser-pairs.mjs`, the shipped CSS, every theme as page theme and nested, light
and dark): **102 → 0** of 2,000 pairs below 4.5:1. Axe on `/astryx-typo3/themes` (en, de) and the home page, light
and dark: 0 violations (the crawl: 2 pages before).

## 3. Wrong Desiderio counts in demo content

**What was wrong.** `metric-dashboard` showed "Fluid 5 components 62" (+4) and `stats-counter` counted to 62; nine
places said "8"/"Eight ready forms" (there are nine: Estimate joined; the canon still said 8); the news
"8 ready forms with Brevo double opt-in"; the Astryx feature page on the Desiderio site said "189 Fluid components"
(205) and "1,600 colour pairs"; the lab's root payload stated 62 in its `expect`; the conversion group was described
as "24 forms" (it is 24 elements). "Four numbers from the current release" already showed 244 and 15 on the page
(the film frames were older); its German, Chinese and Hungarian versions too.

**What changed.**
- Desiderio fixtures and data: `metric-dashboard` 63 ("+1: ScrollControls"), `stats-counter` 63, `stats` 9 forms,
  `feature-accordion`, `feature-bento`, `feature-carousel`, `feature-checklist`, `footer-mega`, `use-case-grid`,
  `ShowcaseHubPages`, `NewsDemoSeeder` (9), `ShowcaseFeatureDefinitions` (205 components, 9,256 pairs),
  `StyleguideShowcasePages` ("24 elements: forms, calls to action …"). Memories `desiderio/{de,zh,hu}.d/qa4-counts.json`
  (12 entries each).
- **Canon** (`site_package/Resources/Private/Data/Content/canon.yaml`): `forms` 9 with the list, new
  `languages: 4`, new `astryx.components: 205`, `astryx.contrast_pairs` 9256; forbidden patterns for "1,600 pairs"
  and "8 ready forms".
- **Test** `site_package/Tests/Unit/ContentAudit/DesiderioCountsTest.php`: reads the canon and every fixture
  (`ContentBlocks/*/fixture.json`), the showcase data (`Classes/Data/**`), the demo seeders and the lab's Desiderio
  payloads; fails on any stated count of components, atoms, molecules, layouts, organisms, content elements, presets,
  ready forms or languages that differs, in prose and in number/label pairs. Version numbers ("Fluid 5", "CKEditor
  5"), group sizes and the listed exceptions (with reasons) are not counts. Its first run found the root payload and
  the "24 forms"; it passes now.
- **The page-module screenshot**: re-made in English from today's backend with Desiderio's own script
  (`capture-feature-screenshots.mjs --shots Build/Data/backend-preview-screenshots.json --only
  feature-desiderio-page-module --rewrite`, the shot's URL now language 0) and a one-run administrator's session
  (created with `backend:user:create`, password generated in the container and never printed; session via
  `Build/Film/backend-session.php`; user and session deleted afterwards). New file
  `feature-desiderio-page-module-903906e4.webp` (63 components, 38 molecules, 15 presets); `--rewrite` pointed
  `ShowcaseFeatureDefinitions` at it and deleted the old file and two older unused ones. The other places that used
  the old file now use the new one: the v14 blog payload and its build data (`v14-blog/extension-posts`), the film
  data (`Build/Film/data/features.json`, `focus.json`; the rendered films are unchanged, their focus point for this
  picture should be checked at the next render). `img-qa4/01-…-before.webp`, `02-…-after.webp`.

## 4. Placeholder links and the RTE showcase's heading levels

- `Classes/Seeding/DemoLinkMap.php` (Desiderio): every placeholder link (example.com/.org, made-up social profiles)
  goes to the demo page that fits it as a `{{page:…}}` placeholder (docs → technical features, install → downloads,
  privacy/cookies → privacy, imprint, accessibility, pricing, themes, the chapter pages, blog → news, booking/quote →
  leads chapter …), or becomes plain text (terms: no page; job applications; profiles of made-up people). The
  styleguide seeder applies it to fixtures and to the values the fixture resolver generates, in all three content
  paths. Tests `Tests/Unit/Seeding/DemoLinkMapTest.php`.
- Yoga Fitness linked "Website" to `https://example.com/` on all 31 pages (site setting); now empty, the icon is left
  out. Test `Tests/Unit/Themes/NoPlaceholderLinksTest.php`.
- RTE showcase (`RteCombinationFixtures`): the old Eulerian circuit put h5 and h6 straight after h2. The new walk
  covers every ordered pair of the nine block types a page can hold (75; the six heading pairs that always skip a
  level are left out) and never lets a heading go more than one level below the one before; still 100 blocks plus the
  table. Its long passage links the Visual Editor page instead of example.com. Memories for the new text in de/zh/hu
  (`qa4-rte-combinations.json`, built block by block from the existing translations). Tests extended.

Proof: placeholder links on Desiderio's 141 default-language pages (all 539 default-language pages of the lab
checked): **90 → 0**; Yoga Fitness 35 → 0. Heading skips on `/content-types/rte-combinations`: see "Crawl".

## 5. The three Camino images of unknown origin

Replaced through a payload of the Camino site, `Content/camino/images-qa4.payload.json` (`sitepackage:content:apply`;
the three alt-text records of `page-105.payload.json` that named the old references removed from it):

| Element | Was | Now (library) | Alternative text (the site is English only) |
|---|---|---|---|
| 1363 Camino Portugués | route map, third-party graphic | Desiderio library `lib-hero-coastline` | A calm Atlantic coastline at first light: a long flat horizon, muted teal water and pale sand. |
| 1364 Camino Francés | screenshot of a Leaflet/OSM route map | lab blog library `classico-31-fruehlingsregen` | Two walkers seen from behind, hand in hand under one umbrella, on a wet path in spring. |
| 1366 "The landscape is part of the walk" | landscape photo, no source | lab blog library `classico-91-radtour` | A bicycle leaning against a wooden fence on a quiet country lane in early spring. |

All three are generated images of the lab's and Desiderio's libraries (prompts in `library-image-prompts.json`,
`blog-image-prompts.json`). The old files were deleted through TYPO3's file handling once nothing referred to them
(reference index: only their own metadata): two with `ExtendedFileUtility` (the backend's file command), the third
with `ResourceStorage::deleteFile()` (the utility then stops at storing a flash message in a session the command line
does not have). `sys_file`, metadata and processed files of all three are gone.

## 6. Small things

- **Thank-you pages** `no_index`: Desiderio `PowermailDemoSeeder` sets it on the six thank-you pages (en, de; zh/hu
  follow, `l10n_mode` exclude); the MTUG thank-you page through the new camp payload (`ContentApplyCommand` may now
  set `no_index`).
- **MTUG descriptions**: the six pages without one (imprint, privacy, accessibility, search, thank-you, 404) showed
  the site's German fallback in every language. German in `Content/camp/qa4-page-meta.payload.json`; en, zh, hu in
  `mtug-camp-translations.json` (applied with `sitepackage:apply-camp-translations --only=-1`: page rows only).
- **robots.txt**: all nineteen sites share one host and crawlers read only `/robots.txt` (RFC 9309), so a robots.txt
  below `/blog/` is never read. The root one now lists the sitemap of every site on the host whose sets include
  `typo3/seo-sitemap` (nine; the template sites are not meant for search engines): `site_package/Classes/Seo/
  HostSitemaps.php` as a USER object in `desiderioRobotsTxt` (site package TypoScript), test
  `Tests/Unit/Seo/HostSitemapsTest.php`. All nine sitemaps answer 200.
- **News "37 molecules", "62", "8 forms"**: reseeded by the styleguide seed (the source already said 63/38): no live
  record says them any more; one orphaned item (`feature_stats_items` 26419, parent gone) still holds "62" and goes
  with the next cleanup run.

## 7. Seed pass

Snapshot `qa4-seed-pass-before-20261206` at 03:46 (load 4.2). Every step with
`SITEPACKAGE_RESEED_WITHOUT_HISTORY=1`, as `lab-update` runs them. Logs `~/lab-backups/2026-12-06/qa4/seed/`.

| Step | Command | Result |
|---|---|---|
| 00 | `films:seed --dry-run` (before) | 15 pending changes already (page 8532's film missing, one move) |
| 01 | `desiderio:styleguide:seed` (full) | 101 pages, 877 elements, 6 Powermail forms, 22 news; run twice (the second after the showcase-block path also maps generated links) |
| 02–06 | `seed-utility-translations`, `webcon-jev:examples:seed`, `films:seed`, `classic-text:convert`, `seed-developer-tools` | films: 122 elements re-created on 61 pages (the styleguide seed removes them every time; 670 among them), 27 caption files imported |
| 07 | `seed-netresearch-talk`, `seed-typewright-connector`, `seed-redaktion`, `seed-poppy` | each dry run showed what the styleguide seed undid; applied |
| 08 | `apply-downloads-page … 505` | element 73285 updated |
| 09 | `desiderio:library:seed` 505 / 740 / 933 | 284 / 1,136 / 284 previews warmed, 0 failed |
| 10 | `content:apply` v14 blog posts, `camino/images-qa4`, `camp/qa4-page-meta` | 1 / 3 / 6 updated |
| 11 | `apply-camp-translations --only=-1` | 24 page rows (descriptions, `no_index` followed) |
| 12 | `astryx-typo3:site:seed --content` | 43 pages |
| 13 | `content:translate --site=desiderio` | 33.5 min; de 1,026 / zh 1,064 / hu 1,064 new records, **0 missing** |
| 14 | `content:translate --site=astryx --languages=de` | 6.7 min; 786 new records, **0 missing** |
| 15 | `home:stage-wall` | 11 changes |
| 16–18 | `films:seed` dry run, run, dry run | 1 move (the agent-nexus film, already pending before) → **0 changes**; `seed-poppy` dry run 0 afterwards |
| 19 | `cache:flush`, `cache:warmup --group system` | before any browser request |
| 20–21 | gap checks (`--dry-run --fail-on-missing`) | Desiderio de/zh/hu **0 / 0 / 0**, Astryx de **0** |
| 22 | `solr:reindex --site=505,1290,933,99,69 --index` | 221 + 42 + 7 + 6 + 29 indexed, **0 failed** (26.5 min) |

Not run: the database cleanup step of `lab-update` (the other worker is changing that command right now), Composer,
`language:update`.

## 8. Crawl

QA1's `crawl.mjs`, `analyze.py`, `summary.py` unchanged; URL list rebuilt after the seed (`build_urls.py`): the
same 1,093 URLs as QA1. Pass 04:39–05:02 (4,372 visits), then a pass over the 237 template pages after the last
image fixes (948 visits). Comparison: `compare.py` against QA1's `classes-pass4.json`.

| Class (finding, not note) | QA1 pass 4 | This pass | After the template re-pass |
|---|---:|---:|---:|
| `img-upscaled` on template pages | 152 | 19 | **0** |
| `img-distorted` on template pages (Parley CTA and hero, Ombra reservation) | 16 | 0 | 0 |
| `heading-order` 2>4, 2>5, 2>6, 3>5, 3>6, 4>6 (RTE showcase, 4 languages) | 24 | **0** | |
| `axe color-contrast` (Astryx theme overview, dark) | 2 | **0** | |
| placeholder links (external URLs on `example.*`, made-up profiles; link check) | 98 URLs | **0** | |
| `img-upscaled` other sites (people-team culture picture 1.23×, Atlas card 1.16×) | 5 | 5 | |
| `clipped-m` stacked-bar legend at 390 px | 4 | 4 (same element, new uid) | |
| `label-content-name-mismatch` (Fernlow `.badge`, Quell `.wide-link`) | 2 | 2 | 2 |
| `clipped-m:span.ln` (one template word) | 1 | 1 | 1 |
| `error-text:notice:` ("notice:" in an Ocra text) | 1 | 1 | |
| **Pages without a finding** | **925** | **1,061** | templates 214 → **233** of 237, so **1,080** of 1,093 |

New finding classes: none (the stacked-bar class has a new name only because the element got a new uid). Notes
(CSP report-only, images below 2× on a 2× screen) are listed by `summary.py` as before. Link check (`links_meta.py`):
bad internal targets 16 → 15 (none new), duplicate descriptions 6 → 5 (the MTUG ones gone; the German Jev
descriptions remain until the Jev release). Spot checks: `noindex,follow` on the thank-you pages (en, de, zh; MTUG de,
hu); MTUG descriptions in all four languages; 63 components and 9 forms on `/content-types/data-dashboards/` and the
news item in en, de, zh, hu.

## Tests

| Suite | Result |
|---|---|
| Lab `vendor/bin/phpunit -c Build/UnitTests.xml` | **587 OK** (incl. new `DesiderioCountsTest`, `HostSitemapsTest`; the cleanup tests pass at this moment) |
| Desiderio `Build/phpunit/UnitTests.xml` | **1,591 OK** (new `DemoLinkMapTest`, `RteCombinationFixturesTest` extended); PHPStan: no error in my files, 1 older in `Tests/Unit/FormRendererRecordTest.php` (QA1's, short ternary) |
| Astryx `Build/phpunit/UnitTests.xml` | **61 OK** (new `ContrastAuditTest`); `audit-contrast.mjs` 9,256 pairs, 0 failures; PHPStan clean |
| Templates `Build/phpunit/UnitTests.xml` | **265 OK** (new `CoverGeometryTest`, `CoverSlotsTest`, `NoPlaceholderLinksTest`); `node --test` **106/106**; `build-notices.php --check` up to date; `check-banned`, `check-consistency` 0/0; `build-css.mjs --all --check` all current; PHPStan clean |
| Translation gap check | Desiderio de/zh/hu **0/0/0**, Astryx de **0** |
| `lint-copy.php` on the changed fixtures and payloads | 0 errors (4 older length warnings) |

## Open, and for whom

- **Template photos at 1,920 px and wider** (owner): full-width heroes and bands need 1,800–2,050 px, the sources are
  1,536–1,600 px wide (generated images, and Quell's 1,200 px page photo), so they are drawn 1.2–1.3× (Quell 1.56×)
  on large desktops; 75 template pages at 1,920 px, outside the crawl's views. Larger sources need new images (not
  generated here) or a width cap, which is a design decision. On phones 18 pages stay below 2× ("soft", a note) for
  the same reason.
- **Bundle size** (owner, Astryx): the nested-theme boundary makes `astryx-theme.css` 34 % larger (gzip 36 → 80 kB).
  `@scope` would cost nothing but is new in Firefox (146); worth revisiting once Firefox ESR has it.
- **Film data**: the films that show the page-module screenshot still show the old German frame; `focus.json` for the
  new file should be checked at the next render (film workers).
- **Desiderio's element library** (Visual Editor picker previews) still generates `example.com` links for empty link
  fields (`ElementLibraryValueGenerator`); they are not public pages. Same map could apply (Desiderio).
- **Still from QA1, unchanged:** stacked-bar legend clipped at 390 px (4), people-team culture picture 1.23× and the
  Atlas card 1.16× (5), Fernlow `.badge` and Quell `.wide-link` names (upstream markup), German Powermail mails of
  forms 01–06 (now seeded: the styleguide seed ran; not re-tested by mail), German Jev descriptions until the Jev
  release, `desiderio.seo.defaultDescription` one English string for all languages.
- **Cleanup**: the reseed left soft-deleted rows and one orphaned item (`feature_stats_items` 26419 "62"); the
  `lab-update` cleanup step was not run because the other worker is changing that command.
- **PHPStan** finding in QA1's `FormRendererRecordTest.php:20` (short ternary), not mine.
- Nothing committed; the owner decides what goes into which branch of the four repositories (lab, Desiderio
  `overhaul/2026-12`, Astryx `fixes-2026-12`, templates `licence-2026-12`).

## Round 2 (2026-12-06)

Uncommitted, in the same four repositories. Logs are in `~/lab-backups/2026-12-06/qa4/round2/`.

1. **The styleguide seed keeps film elements.** `DesiderioContentCleaner` leaves alone elements whose description
   says "Seeded by <another seeder>:" (`isOwnedByAnotherSeeder`). It also leaves their collection rows. It records
   where those elements stood among the seeded ones and, after the reseed, puts them back in that place
   (`restoreForeignElementPositions`). Tests: `DesiderioContentCleanerTest` (3).
   Proof: a one-page seed of `/content-types/navigation-wayfinding` (page 670). The film (242135) and its transcript
   (242136) stay between the header (128) and the announcement bar (256), at 170 and 212. The film seeder's dry
   run afterwards: 0 changes.
2. **Nothing is drawn noticeably larger than its file.** The `tpl:image.drawLimit` ViewHelper builds on
   `CoverGeometry::drawLimitStyle`. Every Picture atom (all 10 themes) gets `max-inline-size`/`max-block-size` at the
   file size and is centred. A full-bleed slot (`bleed`, or a viewport box) may be drawn up to 1.3× and is offered the
   original as its largest candidate. This exception and its reason (upstream ships no larger sources) are in
   `Documentation/Developer/AddingATemplate.md`. Quell's page photo is now limited to its 1,200 px file; its hero
   keeps the 1.06 zoom inside the limit.
   Probe at 390@2x / 1,280 / 1,920 / 2,560 px:
   - pages over the limit (more than 1.3×, or more than 1.15× outside a bleed): 21 → 0 at 1,920 px, 87 → 0 at 2,560 px;
   - distorted images: 0;
   - bleed slots between 1.15× and 1.3× (the allowed exception): 55 pages at 1,920 px, 69 at 2,560 px.
3. **Element library previews link to the site.** `LibraryElementUpserter` runs `DemoLinkMap::resolve`: a
   placeholder link becomes `t3://page?uid=` of the matching page in that site, or plain text if the site has no
   such page. Library seeds for sites 505, 740, 933 and 1290: 0 failed. Result: 2,077 previews, 0 placeholder links.
4. **Small ones.**
   - Stacked-bar legend: the heading is no longer clipped at 390 px.
   - Company-culture picture: cropped 520×390 with a density srcset, now 0.92× on a 2× screen.
   - Blog card: `sizes` now ×1.2, the Atlas card draws at 0.62×.
   - `desiderioSeoDefaultDescription` per language entry (en/de/zh/hu, Desiderio and MTUG sites), read first by
     `SeoMeta`.
   - The PHPStan finding in `FormRendererRecordTest` is fixed.
   - Fernlow's badge and Quell's banner link take their names from visible or screen-reader text instead of an
     `aria-label` (`LinkNamesMatchVisibleTextTest`). axe: 0 label mismatches.
5. **The lab's database cleanup** (`ddev lab-db-cleanup`, default steps; snapshots `qa4-cleanup-before-20261206`
   plus the wrapper's own):
   - Start: 537,896 rows, 657.25 MB.
   - Run 1:
     - diffsource emptied 21,367 rows (142.66 MB);
     - rebuild and reclaim ran: 396.03 MB;
     - step a removed nothing (see below).
   - Run 2: step a removed 12,505 rows:

     | Table | Rows removed |
     | --- | ---: |
     | tt_content | 11,224 |
     | sys_file_reference | 312 |
     | news | 111 |
     | Powermail answer | 352 |
     | Powermail field | 354 |
     | Powermail form | 36 |
     | Powermail mail | 48 |
     | Powermail page | 66 |
     | blog comment | 1 |
     | be_sessions | 1 |

     Database at 367.64 MB.
   - Run 3: rebuild and reclaim only, 61 stale index rows.
   - Run 4: 2 expired frontend sessions.
   - End: 462,419 rows, 354.14 MB. The last dry run reports "Nothing left to do".
   - The orphaned "62": feature_stats_items 26416–26419 were versions in workspace 4 whose originals and parent no
     longer exist. They were discarded through DataHandler; 0 rows remain.
   - Fifty pages across all sites, compared before and after: 10 differ. All of them are in random tag clouds and the
     countdown, and a control run of two passes without a cleanup differs on 9 pages in the same places. Nothing
     visible changed.
   - Three incidents:
     - **Run 1 left the deleted rows in place.** My discard script called `BE_USER->setWorkspace(4)`, which is stored
       on `_cli_`. The cleanup's DataHandler then worked in workspace 4 and left all 12,517 rows in place (9
       problems, exit 1). No workspace rows were left behind. I reset `_cli_` to workspace 0 and ran it again.
     - **Files removed by another process.** During run 2, 56 `sys_file` rows (and their metadata) under
       `fileadmin/films/` were removed by another process (the cleanup never removes `sys_file`). That is why run 3
       was needed.
     - **The Desiderio vendor link had been replaced.** Before the round, `vendor/webconsulting/desiderio` had been
       replaced at 05:17 by a v4.39.0 release copy (not by me), so the lab ran old Desiderio code. The copy is now in
       `var/qa4/desiderio-vendor-copy-0517`, and the symlink to `packages/desiderio` is restored.
6. **Suites and checks.**

   | Suite | Result |
   | --- | --- |
   | lab | 590 OK |
   | Desiderio | 1,598 OK |
   | Astryx | 61 OK |
   | templates | 268 OK |
   | JS | 106/106 |
   | contrast audit | 0 failures |
   | PHPStan (Desiderio and templates) | clean |
   | gap check (Desiderio de/zh/hu, Astryx de) | 0 missing |
   | `films:seed --dry-run` | 0 changes |

## Method

- Image probe `probe2.mjs` (scratch, Playwright from the lab's `node_modules`, lab host only): every visible image at
  390 px (2×), 1,280 px and 1,920 px; box, `object-fit`, `sizes`, candidates, and the real pixel size of the file the
  browser chose (decoded again without `srcset`). "1× upscale" = drawn width (under cover) / file width > 1.15.
- Contrast cross-check `browser-pairs.mjs`: the shipped three stylesheets on a page per theme, as page theme and as a
  nested card, light and dark; colours from `getComputedStyle`, translucent backgrounds composited up the tree.
- Crawl: QA1's `crawl.mjs`, `analyze.py`, `summary.py` unchanged, over a URL list built again from the page tree
  after the seed (`build_urls.py`); comparison class by class with QA1's pass 4 (`compare.py`, image classes
  compared by kind and site since processed file names change).
