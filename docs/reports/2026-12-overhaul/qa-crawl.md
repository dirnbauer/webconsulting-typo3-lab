# QA crawl of the lab frontend after the overhaul

Crawled 2026-12-05, 10:51–11:14 CET (full run), with a second pass over every failure at 11:15, the link check at 11:17,
search at 11:20 and screenshots at 11:27. Read-only: GET requests only, no form submitted, no backend login,
nothing outside `webconsulting-typo3-lab.ddev.site` requested (external requests were blocked in the browser and logged).

## Summary

- 1,060 pages (19 sites, 28 site/language pairs) at 390 and 1440 px: 2,120 visits. 126 pages have no finding; 530 if
  the report-only CSP notes (cause 12) are ignored.
- No page fails for a lasting reason: every 500 and 404 stylesheet was 200 on the second pass (other workers, plus a
  core image race, cause 9). One `h1` everywhere, no overflow at 390 px, every video has a source and a poster, all 44
  Powermail pages render, Solr answers on desiderio (4 languages), MTUG, Astryx and the skill finder.
- What a visitor notices most: the header search does nothing on 5 sites and the starter search shows no results (1);
  English on zh/hu and on German pages (2); untranslated content from today's reseed (3); a dead download (5), a
  broken image (4) and "View profile" links that open a window named "Lea" (6).
- Since the overhaul: only the records rewritten by today's reseed (3, 6), probably the missing zip (5); the rest is
  older or of unknown age.

Raw results (one JSON per page and viewport), the crawler, and the link and search data are in
`~/lab-backups/2026-12-05/qa-crawl/` (`out/`, `out-retry/`, `issues.json`, `lang-issues.json`, `link-issues.json`,
`search-results.json`, `page-causes.json`).

## Totals

| Site | Lang | Pages visited | Without any finding | Without finding, ignoring CSP notes |
|---|---|---:|---:|---:|
| desiderio | en (0) | 134 | 54 | 109 |
| desiderio | de (1) | 134 | 50 | 89 |
| desiderio | zh (2) | 134 | 0 | 1 |
| desiderio | hu (3) | 134 | 0 | 1 |
| astryx-typo3 | en / de | 43 / 43 | 5 / 5 | 38 / 38 |
| blog | de (0) / en (1) / zh (2) | 31 / 31 / 31 | 0 / 0 / 0 | 0 / 0 / 0 |
| mtug-camp-munich-2026 | de / en / zh / hu | 8 each | 0 | 0 |
| 14lts | 0 | 28 | 0 | 0 |
| typo3-blog | 0 | 13 | 0 | 0 |
| agent-nexus | 0 | 11 | 0 | 0 |
| camino | 0 | 6 | 0 | 0 |
| desiderio-corporate-starter | 0 | 18 | 12 | 17 |
| template-* (10 sites) | 0 | 237 | 0 | 237 |
| **Total** | | **1,060** | **126** | **530** |

Every zh/hu desiderio page carries cause 2a (the footer). On every page of the blog sites, 14lts, agent-nexus and
MTUG, cause 1a (the header search) is present. The template sites have only CSP notes.

URL list: page tree (doktypes 1, 137, 138, not hidden, no access group), each language with a translation. It is a
superset of all sitemaps (803 URLs). The tree adds 20 pages the sitemaps leave out: 404 pages, search pages,
legal pages of the corporate starter, `news/detail`, `find/skill`. Template sites have no sitemap; they are `noindex`
on purpose, so that is not a finding.

## Findings, ranked by what a visitor notices

### 1. Search that does nothing (older)

**1a. The header search posts to the site's home page on blog, typo3-blog, 14lts, agent-nexus and MTUG**
(177 pages, all pages of these sites). Examples: `https://webconsulting-typo3-lab.ddev.site/blog/?q=Ostern`,
`/typo3-blog/`, `/mtug-camp-munich-2026/`.

- The form's action is the home page with `?q=`, and the visitor gets the normal home page back.
- The JSON-LD `SearchAction` advertises the same useless URL.
- Cause: `desiderio.search.enabled` defaults to `true`, and `desiderio.search.targetPageId` is empty, which falls
  back to the home page (`packages/desiderio/Configuration/Sets/Desiderio/settings.definitions.yaml:196-214`).

Fix:

```yaml
# config/sites/mtug-camp-munich-2026/settings.yaml (the Solr page exists: uid 939, /suche, answers 6 results)
desiderio.search.targetPageId: '939'

# config/sites/blog/settings.yaml, typo3-blog/settings.yaml, 14lts/settings.yaml, agent-nexus/settings.yaml
# (no search page; agent-nexus also has solr_enabled_read: false)
desiderio.search.enabled: false
```

The alternative is to give each of these sites a search page with `solr_pi_results`. 14lts and typo3-blog already
have Solr cores configured.

**1b. The corporate starter's search page has no results plugin.** URL:
`/desiderio-corporate-starter/search/?q=TYPO3`. The page shows the search box again and nothing else (screenshot
`img-qa-crawl/03-corporate-starter-search-no-results.png`).

- Page 748 holds only `desiderio_searchheader` (uid 161190).
- The definition is `packages/desiderio/Classes/Data/StarterSiteDefinitions.php:535-537`:
  `self::page('Search', 'search', …, [self::searchHeader('', '', '', '#search', …)], 'DesiderioSearch', true)`.

Fix: add a Solr results block after the search header in that definition, as the desiderio site's page 738 has. The
starter set already depends on `webconsulting/skillflow-solr`. Then reseed the starter.

**1c. Demo search forms send the query to example.com** (8 pages):
`/content-types/hero-landing-intros`, `/content-types/navigation-wayfinding`, and their de/zh/hu versions. The
`hero-search` and `search-header` elements have `action="https://example.com/desiderio/form_action_1"`, a placeholder
from the demo value generator (`packages/desiderio/Classes/Seeding/StyleguideDemoValueGenerator.php`, URL fields).
Fix: generate `t3://page?uid=<site search page>` for fields named `form_action`, or leave the action empty, which
means the current page.

### 2. English interface text on translated pages (older)

**2a. The footer's TYPO3 trademark notice is English on every zh and hu page.** That is 282 pages: desiderio zh/hu
(133 each) and MTUG zh/hu (8 each). Example: `/zh/`, `/hu/kereses`, `/mtug-camp-munich-2026/zh/`. Screenshot:
`img-qa-crawl/02-zh-footer-trademark-english.png`.

- Cause: in `packages/desiderio/Resources/Private/Language/zh.locallang.xlf:347` and `hu.locallang.xlf:347`, the
  unit `footer.trademarkNotice` is `<segment state="translated">`. It is the only non-final unit in either file.
- TYPO3 14 skips XLIFF 2.0 segments in state `initial` or `translated` while `requireApprovedLocalizations` is on,
  which is the default (`vendor/typo3/cms-core/Classes/Localization/Loader/XliffLoader.php:241-248`).
- German is `state="final"` and works. Commit 9b20b370 (2026-11-08) added the translations.

Fix:

```diff
--- a/Resources/Private/Language/zh.locallang.xlf
+++ b/Resources/Private/Language/zh.locallang.xlf
     <unit id="footer.trademarkNotice">
-      <segment state="translated">
+      <segment state="final">
```

Make the same change in `hu.locallang.xlf`. Also change the units `appearance.anchor` and
`appearance.anchor.description` in `zh.labels.xlf` and `hu.labels.xlf`: these are backend labels with the same
problem.

**2b. The skill finder is English on zh and hu** (`/zh/ai/agentic-skills/find`, `/hu/ai/agentic-skills/find`, and
`/zh|hu/ai/agentic-skills`). The keyboard hints ("search ↑ ↓ move Enter open Esc clear"), the group names ("Upgrade
planning and migration") and the filters are English.

- Cause: `packages/skillflow/Resources/Private/Language/zh.search.xlf` and `hu.search.xlf` have
  `state="needs-translation"` on all 103 units, with the English text as target.
- The same holds for `zh.catalog.xlf` and `hu.catalog.xlf` (27 of 27 units). German is complete.

Fix: translate the 2 × 130 units (as the lab did for Desiderio's labels) and release Skillflow. The skill descriptions
themselves are English only, which counts as data, not as a finding.

**2c. German pages show English labels that should come from TYPO3's official language packs** (unknown age).

- **Powermail on all 11 German form pages:** the client-side validation messages are English,
  `data-powermail-error-message="This is not a valid email address!"` and `"Please increase number!"`. Examples:
  `/de/desiderio-powermail/contact-de`, `/de/desiderio-powermail-jev/support-triage-de`. Hungarian and Chinese have
  lab overrides and are translated.
- **German blog (blog site, language 0; 29 pages):** the sidebar widget titles "Categories", "Tags", "Recent
  comments" and "Archive" and the link "More posts by this author" are English. Screenshot:
  `img-qa-crawl/05-de-blog-sidebar-english-widgets.png`.
- Cause: `packages/site_package/ext_localconf.php:71-75` says "German keeps the official language pack for every
  standard key", but there is no `var/labels/` folder in the container, and no script runs
  `vendor/bin/typo3 language:update` (`.ddev/commands`, `Dockerfile.coolify`).
- `/var/labels/*` is git-ignored, so its age cannot be told from the repository.

Fix (a write, so not done): `ddev exec vendor/bin/typo3 language:update de` and add the same call to
`.ddev/commands/host/lab-update` and the production Dockerfile. Alternatively, add `'de' => ['blog', 'news',
'powermail']` override files as the lab has for zh/hu. `author.more.posts` is a Desiderio key that is not in
`t3g/blog`, so it needs a German override either way.

### 3. Content in the wrong language after this morning's reseed (since the overhaul for the records; the gap in the translation memory is older)

The de/zh/hu records below were rewritten today between 07:24 and 07:26 (`tstamp` 1796451872–1796451995). Where the
translation memory has no entry for the exact source string, they now contain the English text.

| Where | English text | Source / reason |
|---|---|---|
| `/de/features`, `/zh/features`, `/hu/features` (teaser "Visuelles Bearbeiten mit VE Enhancements", element c216140, `blog_teasers_posts` 3591/3626/3661) | "Choose elements from live previews and adjust their settings. Add entries from the toolbar, then rename, reorder, show or hide them in the Entries inspector." | `packages/site_package/Resources/Private/Data/Translations/desiderio/{zh,hu}.json:8969` key the text **without** `<p>…</p>`; the field holds `<p>…</p>`. `de.json` has only the older wording ("…manage their entries in a compact side panel…"). Screenshot `img-qa-crawl/04-de-features-teaser-english.png` |
| `/de|zh|hu/content-types/hero-landing-intros` (pricing element) | "Pick the endpoint that matches the document", "Every endpoint bills per page…", "Invoices, delivery notes, contracts and forms come back as typed JSON… EUR 0.012 per page.", "Sorts a mixed inbox…", "Masks names, IBANs and card numbers…" | No entry in the translation memory. Screenshot `img-qa-crawl/08-de-hero-landing-pricing-english.png` |
| `/de|zh|hu/innesto-demo` | "Stats with Area Chart", "Stats with Segmented Progress", "Stats with Usage Breakdown" | No entry in the translation memory |
| blog `/blog/en/…` and `/blog/zh/…` (23 posts each) | Author bio in German: "Das TYPO3-Team von webconsulting pflegt die Blog-Vorlagen von Desiderio." | The `tx_blog_domain_model_author` records (uids 2–7) exist once, in German. Older |
| blog, all languages | Footer: "© 2026 Blog classico (Built with shadcn/ui Fluid components for TYPO3 14)" in English on de and zh | Site/footer setting. Older |

Fix:

- Add these source strings, both with and without the `<p>` wrapper, to `Translations/desiderio/{de,zh,hu}.json`,
  then rerun the translation seeder for pages 1068 (features), hero-landing-intros and innesto-demo.
- Better still, make the seeder look up the stripped text when the exact key is missing, and report every miss.
  Today it writes the English text silently.
- For the blog authors: either make the author description translatable or keep the bio language-neutral.

### 4. Broken image on the TUGA 102 blog post (older)

3 pages: `/blog/tuga-102-release-party-fuer-typo3-v14-lts-in-wien`, `/blog/en/tuga-102-v14-release-party`,
`/blog/zh/tuga-102-v14-release-party`. Screenshot: `img-qa-crawl/01-blog-tuga102-broken-image.png`.

- `fileadmin/user_upload/tuga102/tuga102-thanks-crowd-unsplash.jpg` returns 404.
- The `sys_file` row 358 exists (`missing=0`, tstamp May 2026), with references 3758–3760 to tt_content 7629–7631.
  The folder `public/fileadmin/user_upload/tuga102/` does not exist.
- `packages/site_package/Resources/Private/Data/Content/blog-classico/page-106.payload.json` names the file but
  ships no binary.

Fix: restore the image (Unsplash, 302,685 bytes, sha1 `070b9603…`) into that folder, or replace it in the payload with
an image the repository ships. Then run the file indexer so `missing` is correct.

### 5. Download link to `fileadmin-public.zip` is 404 (probably since the overhaul)

`/downloads`, `/de/downloads`, `/zh/downloads`, `/hu/downloads` link to `/fileadmin/_downloads/fileadmin-public.zip`.

- `public/fileadmin/_downloads/` holds `db-public.zip`, `install.txt` and `snapshot-readme.txt` (all from 2026-09-23).
  The directory itself was modified **2026-12-04 06:20**, during the overhaul, so the zip was probably removed then.
- `docs/ddev-bootstrap.md:171` says `Build/Scripts/make-public-snapshot.sh` writes all four files.

Fix: run `Build/Scripts/make-public-snapshot.sh` again. Otherwise, remove the link from the downloads page and from
`Translations/desiderio/{de,zh,hu}.json`.

### 6. "View profile" buttons in the team-with-bio element open a window named "Lea" (code older; records rewritten today)

4 pages: `/content-types/people-team` (en, de, zh, hu).

- The rendered link is `href="#lea-fischer%0AView" target="Lea"`, and the same for Mara Weiss, Noah Ritter and Jonas
  Klein.
- The database rows `team_with_bio_members` 1205–1208 (page 673, tstamp 2026-12-05 07:24) hold
  `"#lea-fischer\nView Lea Fischer's profile"`.
- The fixture `packages/desiderio/ContentBlocks/ContentElements/team-with-bio/fixture.json` has
  `"profile_link": {"url": "#lea-fischer", "title": "View Lea Fischer's profile"}`.
- `packages/desiderio/Classes/Seeding/StarterContentBuilder.php:213-215` passes any array to
  `FixtureFieldNormalizer::normalizeStarterArrayForScalarField()`, which joins the values with `"\n"`
  (`FixtureFieldNormalizer.php:126-139`). Typolink then splits the string at spaces: parameter `#lea-fischer\nView`,
  target `Lea`.

Fix:

```php
// StarterContentBuilder.php, before the generic array branch (and the same at :143)
if (is_array($value) && ($fieldConfig['type'] ?? '') === 'link' && isset($value['url'])) {
    $normalizedItem[$field] = GeneralUtility::makeInstance(TypoLinkCodecService::class)->encode([
        'url' => (string)$value['url'],
        'target' => (string)($value['target'] ?? ''),
        'class' => '',
        'title' => (string)($value['title'] ?? ''),
        'additionalParams' => '',
    ]);
    continue;
}
```

Then reseed the element. Also, `#lea-fischer` points to no ID on the page: give each `<article>` its `id`, or drop
the anchor.

### 7. The blog loads Gravatar from an outside host (older)

107 pages: every post and list on blog (en/de/zh), typo3-blog and 14lts. Examples: `/blog/`,
`/14/desiderio-finished-typo3-pages-from-244-elements`, `/typo3-blog/`.

- The author avatars request `https://www.gravatar.com/avatar/<md5 of the e-mail>`. That sends the hashed author
  e-mail to a third party and violates the site's own CSP (`img-src`).
- In this crawl they were blocked, so they showed as broken images. Screenshot:
  `img-qa-crawl/06-blog-author-gravatar.png`.
- Cause: `tx_blog_domain_model_author.avatar_provider` is empty for uids 2–7, and EXT:blog then falls back to its
  `GravatarProvider`.

Fix: set `avatar_provider = T3G\AgencyPack\Blog\AvatarProvider\ImageProvider` with a local image in the seeder.
Alternatively, turn the avatars off (`plugin.tx_blog.settings.meta.*.elements.authors.avatar.enable = 0`).

`/content-types/data-dashboards` (4 languages) also loads five portraits from `images.unsplash.com`. Fix: ship them
under `Resources/Public/Styleguide/People/` as the other team elements do.

### 8. Accessibility (axe-core, WCAG 2.2 AA, serious and critical only; older)

| Rule | Pages | Examples | Responsible | Fix |
|---|---:|---|---|---|
| `scrollable-region-focusable` (serious) | 16 | `/14/desiderio-finished-typo3-pages-from-244-elements`, `/14/innesto-new-content-elements-in-one-command`, `/14/visual-editor-enhancements-more-editing-in-place` | `<pre>` code blocks in blog post bodytext that scroll sideways | In Desiderio's blog JS or RTE output, add `tabindex="0"` to a `pre` whose `scrollWidth > clientWidth`, or give `pre` `white-space: pre-wrap` in the blog styles |
| `target-size` (serious) | 10 | `/astryx-typo3/components/hero`, `/astryx-typo3/components/navigation` (+de) | Astryx `.astryx-pagination-dot`, `.astryx-segmented-control-item[data-size=sm]` | Minimum 24 × 24 px hit area (padding or `::after` overlay) |
| `nested-interactive` (serious) | 9 | `/agent-nexus/a2ui`, `/agent-nexus/ag-ui`, `/agent-nexus/a2a` | Generated diagram HTML in the iframe (`_assets/…/Diagrams/*.html`, `svg[role=img]` holding focusable children) | Drop `role="img"` from interactive SVGs in the diagram generator |
| `definition-list` + `dlitem` (serious) | 8 | `/content-types/trust-social-proof`, `/innesto-demo` (+de/zh/hu) | `packages/desiderio/ContentBlocks/ContentElements/stats-bar/templates/frontend.html:25-31` (`dl > div > div.stats-bar__meta > dt/dd`, plus the progressbar `div` inside the `dl`); the Innesto `stats-area-chart` grafted element (`dl.innesto-stats-area-chart > … > .innesto-stats-area-chart__row > dd`) | Use `ul > li` with `p` for label and value, or keep `dt`/`dd` as direct children of the `div` and move the track into a `dd` |
| `color-contrast` (serious) | 6 | `/astryx-typo3/components/content`, `/astryx-typo3/themes/chocolate`, `/astryx-typo3/themes/matcha` | `.astryx-codeblock-header > span` (language label "shell") | Use `--foreground-muted` with at least 4.5:1 in those themes |
| `link-name` (serious) | 6 | `/camino/`, `/camino/faqs`, `/camino/imprint` | `vendor/typo3/theme-camino/Resources/Private/Templates/Partials/Pages/Header.fluid.html`: `a.header__logo` holds only an SVG without a title | Override the partial in `site-package-camino` with `aria-label="{site.configuration.websiteTitle}"` on the link, or `<title>` in the SVG |

Heading order (not axe, but checked):

- **h2 → h5 on 136 blog post pages** (blog, 14lts, typo3-blog, success stories). "No comments yet" uses
  `d:molecule.alertTitle`, which renders `<h5>`
  (`packages/desiderio/Resources/Private/Components/Molecule/AlertTitle/AlertTitle.fluid.html:3`). shadcn's
  AlertTitle is a `div`. Fix: `<div data-slot="alert-title" …>`.
- **h1 → h3 on 33 German blog posts:** the post bodies' first content elements use header layout 3. That is content;
  set `header_layout` 2 in the blog-classico payloads.

### 9. Intermittent HTTP 500 on image-heavy pages (unknown age; core race)

Observed on `/blog/en/welcome-to-blog-classico` and `/blog/en/easter-weather-a-calm-start-to-the-day` at 10:52:04 and
10:52:12. Both were fine on the second pass.

- Log: `TypeError: ImageProcessingResult::getRealPath(): Return value must be of type string, false returned`,
  preceded by "Processing task … stat failed for typo3temp/assets/images/….webp".
- Stack: `packages/desiderio/Classes/ViewHelpers/ImageSrcsetViewHelper.php:111` → `ImageService::applyProcessingInstructions()`.
- Two requests processed the same variant at the same moment; the crawler loads mobile and desktop in parallel.

Fix in Desiderio: wrap the processing at `ImageSrcsetViewHelper.php:111` in `try { … } catch (\Throwable)` and fall
back to the unprocessed file for that `srcset` entry, so a race costs a candidate width, not the page.

Not findings (verified as transient): the 500s on `/ai` and `/de/ai` at 11:05:41 coincided with
`Undefined constant … visual_editor_enhancements/Configuration/TCA/Overrides/be_users.php:37` in the log at 11:05:44.
The `Main-Br0DTjj8.css` 404 on 6 pages at 11:05:39–53 was a CSS rebuild. A `ResourcePublishingContext` TypeError at
11:25:49 happened during another worker's Composer run. All of them were 200 on the second pass.

### 10. Links (older)

- **TOC anchors that point nowhere:** `/content-types/navigation-wayfinding` (4 languages). The `nav-toc` element
  links to `#theming-desiderio`, `#pick-one-of-15-presets`, `#per-page-theme-presets`, `#oklch-color-tokens`,
  `#dark-mode` and `#bring-your-own-preset`, and none of these IDs is on the page. Fixture:
  `packages/desiderio/ContentBlocks/ContentElements/nav-toc/fixture.json:4-11`. Fix: use the anchors of the headings on
  the same showcase page, or `c<uid>` anchors.
- **Astryx demo:** `/astryx-typo3/components/navigation` (+de) links `#one` … `#seven` without targets.
- **Old `/features/*` links in 14lts posts:** 8 posts link to `/features/agent-nexus`, `/features/jev`,
  `/features/typo3-abilities`, `/features/skillflow`, `/features/ai-assistant`, `/features/llms-txt`,
  `/features/skillspector` and `/features/agentation`. Each is answered with a 301 to `/ai/…`. Fix: link `t3://page`
  in the 14lts post content.
- The links themselves have no 404 besides causes 4 and 5. `news/detail` and `ai/agentic-skills/find/skill` answer
  404 without a record, as they should; only their own language menus link to them.

Query-like fragments on the template sites (`#topic=…`, `#class=…`, `#tag=…`, 86 distinct targets) are read by the theme JS to
preset a form or a filter. They were not counted as missing anchors. Yoga Fitness's `#top` is valid HTML (it scrolls to
the top).

### 11. Small things

- **zh blog sidebar:** "博客 0 篇文章 / 新闻 0 篇文章" (Blog 0 posts / News 0 posts), while German and English show
  "Blog 23". EXT:blog counts posts per translated category uid (49, 50), which have no relations. The category
  "News" (uid 25) has no posts in any language and is still listed. Older.
- **`/content-types/data-dashboards` at 390 px:** the stacked-bar legend heading "Legend"
  (`p.chart-stacked-bar__legend-heading`) is clipped inside an `overflow: hidden` box. That is invisible in the
  screenshot, so low.
- **Agent Nexus `/ucp` and `/playground`:** the `ol.ucp-cc__events-list` is empty until the demo runs. That is
  intended.

### 12. CSP report-only notes (nothing is blocked; older)

- **`font-src data:` (422 pages).** Vite inlines a small JetBrains Mono woff2 subset into `Main-*.css` as
  `url(data:font/woff2;base64,…)`, which the policy (`default-src 'self'`) does not allow. Fix in
  `vite.config.js`: `build: { assetsInlineLimit: (file) => file.endsWith('.woff2') ? false : undefined }`, or allow
  `data:` in `font-src`.
- **`style-src-elem` inline (451 pages) and `script-src-elem` inline (79 pages).** Inline `<style>` and `<script>`
  without a nonce: the `f:asset.css` blocks of Content Blocks, and a few inline scripts.
- **`img-src` for Gravatar and Unsplash** (cause 7).

These notes don't change what a visitor sees today. They decide whether the policy can ever be enforced.

## What was checked and how

- Crawler: `~/lab-backups/2026-12-05/qa-crawl/crawl.mjs`, Playwright Chromium from `var/playwright/browsers`.
- Three pages at a time. Viewports 390 × 844 (mobile, touch) and 1440 × 900.
- Each visit: `load`, then a scroll to the end for lazy media, then `networkidle` (4 s at most).
- Recorded per visit:
  - status, redirect chain and final URL;
  - console errors and page errors; failed requests and responses ≥ 400; CSP violations;
  - images with `naturalWidth` 0; videos without source or poster;
  - empty content wrappers, empty lists, slider slide counts, "0 results" texts, error texts;
  - `h1` count and heading order; horizontal overflow and clipped text;
  - forms (Powermail: visible fields and submit button); all links, IDs and `hreflang` alternates;
  - text blocks of `main` for the language check;
  - axe-core with `wcag2a, wcag2aa, wcag21aa, wcag22aa` (as `Tests/E2E/frontend.spec.js`), desktop only.
- Links: 2,925 internal targets. The crawl's own status was used where possible, and the other 1,239 were fetched once
  without following redirects. Fragments were checked against the IDs of the target page.
- Language: each translated page was compared with its default-language page (identical text blocks). A stop-word
  test caught English sentences on de/hu pages and Latin-only sentences on zh pages. Product names, code, licences,
  addresses and proper nouns were then removed by hand.
- Search: one query per search page (`search.mjs`).
- Empty-element and slider heuristics produced only false positives: `section.feature-carousel` matched as a
  "slider" with 0 slides, but its `ul` holds 5 `li`. The "0 results" texts were ordinary Chinese prose with 没有,
  plus "No comments yet".

## What could not be checked

- Submitting forms, so server-side Powermail validation, captcha and mails were not tested. Powermail's own German
  messages beyond the client-side attributes were not checked either.
- What external resources look like for a real visitor. They were blocked, so Gravatar/Unsplash images,
  OpenStreetMap iframes and the WorkOS sign-in redirects were judged from markup only.
- Record detail pages that the tree does not list: single news items, skills (`find/skill?…`) and blog record views
  were reached only through the links found on list pages, and only with a status check (no browser visit).
- axe at 390 px. Mobile was checked for overflow, clipping, media and errors only.
- Text cut off or overlapping beyond `overflow: hidden` clipping was not checked visually page by page; only the
  screenshots above were looked at.
- Whether the German language packs (2c) and `fileadmin-public.zip` (5) existed before 2026-12-04: there is no
  earlier crawl to compare with.
