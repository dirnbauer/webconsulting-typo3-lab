# QA1: final crawl of every page, every language, every view

Final quality check, part 1 of 3. Written 2026-12-06 by the test worker (Claude Code, Opus 5.5) on branch
`overhaul/2026-12` of the lab (DDEV on OrbStack, TYPO3 14.3.12). Nothing committed, pushed or tagged; nothing sent to
production or to anyone; no Composer run, no `lab-update`, no full reseed. Two other workers (texts, backend
modules) worked in the same lab at the same time; where their work showed up in my crawl, it is marked.

Snapshot before my first database change: **`qa1-final-crawl-2026-12-05`** (2026-12-05 ~23:58).
Raw data, scripts and logs: `~/lab-backups/2026-12-05/qa1/` (`crawl.mjs`, `analyze.py`, `summary.py`,
`oldchecks.py`, `links_meta.py`, `extlinks.py`, `search.mjs`, `forms.mjs`, `out-pass1` … `out-pass5-smoke`,
`classes-*.json`, `summary-*.json`, `links-meta-*.json`, `ext-status.json`, `forms-out-*.json`,
`search-results*.json`, `lang-issues-*.json`, `gap-*.log`). Screenshots: `img-qa1/`.

## Result in short

- **Pages and views:** 1,093 pages (19 sites, 28 site/language pairs), each at 390 and 1280 px in light and dark:
  4,372 visits per pass. Four full passes (17,488 visits) plus a one-view smoke pass after the last change (1,093).
  Axe (WCAG 2.2 A/AA, tags `wcag2a wcag2aa wcag21a wcag21aa wcag22aa`) ran at 1280 px in light and in dark.
  Also checked: 100 search queries and 20 suggestion calls on 20 search pages, 89 form/language combinations
  (119 runs with re-runs; 58 valid submissions, mail to Mailpit only), 3,082 internal link targets, 517 external URLs, sitemaps,
  `robots.txt`, 17 `llms.txt` files, 66 films on 264 pages. After the last template edit, a targeted pass over the
  110 pages with a form, in all four views (440 visits).
- **Pages without any finding** (browser checks, reviewed false positives and notes excluded, see "Notes"):
  **872 → 925** of 1,093. With the earlier crawl's own check set: **682 → 613** without any finding and
  **1,040 → 1,087** ignoring CSP notes (earlier crawl: 611 and 1,078; why they move, see "Comparison").
- **Pass 4 found nothing new** compared with pass 3; the smoke pass after the last label change found nothing new
  either. Translation-gap check: **0 missing texts** (Desiderio de/zh/hu, Astryx de). Unit suites: Desiderio
  1,569 OK, Skillflow 145 OK, Astryx 59 OK, JEV definitions 25 OK, lab 569 tests with 2 failures in
  `DatabaseCleanup` files another worker changed at 02:11–02:14 (not mine; all my tests pass).
- **Corrected at the cause (18 causes):** Chinese skill search, duplicate form ids, Powermail step tabs,
  pagination and copy-button names, the team-with-bio layout, image `sizes` of four elements, a link split by
  the RTE parser, an example address turned into a link, placeholder links on the Astryx home page, Astryx card
  titles, missing or wrong meta descriptions (search page, skill finder, Agent Nexus, Astryx home, Jev
  examples), Powermail mails in English on translated pages, the film seeder's renamed caption files, EXT:form
  messages in English on zh/hu pages, the Yoga Fitness logo name, a test news item. Details below.
- **Left for the owner:** image sharpness and one stretched picture on the template sites (upstream CSS), the
  `example.com` links of the showcase pages (needs a full styleguide seed), heading levels on the RTE showcase,
  an Astryx badge contrast that contradicts the Astryx FAQ, German mails of Powermail forms 01–06 and the German
  Jev descriptions until the next `lab-update`/Jev release, and a few smaller points. Two TYPO3 core defects
  are listed, not worked around.

## Passes

| Pass | Time (CET) | What it saw | Pages without finding | Earlier crawl's checks: without finding / ignoring CSP |
|---|---|---|---:|---:|
| 1 | 05.12. 23:51 – 06.12. 00:13 | the lab as handed over | 872 | 682 / 1,040 |
| 2 | 00:13 – 00:46 | first corrections; other workers reseeding; the Astryx reseed and a Vite build of mine ran during it | 868 | 610 / 1,052 |
| 3 | 01:17 – 01:41 | most corrections | 907 | 619 / 1,087 |
| 4 | 01:43 – 02:06 | all corrections but the EXT:form labels | **925** | **613 / 1,087** |
| 5 (smoke) | ~02:35, 1280 px light only | after the EXT:form labels and a full cache flush | no new class | – |
| 6 (targeted) | ~02:55, 110 pages with a form, 4 views | after removing two HTML comments of mine from the output (see #2, #5) | no new class | – |

Every pass: Playwright Chromium, five pages at a time, `load`, scroll to the end for lazy media, `networkidle`
(5 s at most). Nothing outside the lab host was requested by the browser (blocked and logged); only GET and HEAD.
The CSP-only counts move between passes because report-only violations depend on timing (476 vs 379 pages).

## Totals per site and language (browser checks, pass 1 → pass 4)

"Without finding" ignores the notes and reviewed false positives listed below; "without finding or note" counts
a page only when nothing at all was recorded (CSP report-only notes are on most pages, so this column is low).

| Site | Language | Pages | Without finding, before | after | Without finding or note, before | after |
|---|---|---:|---:|---:|---:|---:|
| 14lts | en | 30 | 29 | 29 | 4 | 0 |
| agent-nexus | en | 11 | 2 | 11 | 0 | 0 |
| astryx-typo3 | de | 43 | 39 | 42 | 0 | 0 |
| astryx-typo3 | en | 43 | 41 | 42 | 0 | 0 |
| blog | de | 32 | 31 | 32 | 0 | 0 |
| blog | en | 32 | 31 | 32 | 0 | 0 |
| blog | zh | 32 | 31 | 32 | 0 | 0 |
| camino | en | 6 | 6 | 6 | 0 | 0 |
| desiderio-corporate-starter | en | 18 | 18 | 18 | 6 | 6 |
| desiderio | de | 141 | 127 | 138 | 53 | 79 |
| desiderio | en | 141 | 130 | 138 | 54 | 79 |
| desiderio | hu | 141 | 128 | 138 | 55 | 80 |
| desiderio | zh | 141 | 130 | 138 | 58 | 80 |
| mtug-camp-munich-2026 | de | 8 | 8 | 8 | 6 | 6 |
| mtug-camp-munich-2026 | en | 8 | 8 | 8 | 6 | 6 |
| mtug-camp-munich-2026 | hu | 8 | 8 | 8 | 7 | 7 |
| mtug-camp-munich-2026 | zh | 8 | 8 | 8 | 7 | 7 |
| template-* (10 sites) | en | 237 | 84 | 84 | 0 | 0 |
| typo3-blog | en | 13 | 13 | 13 | 0 | 0 |
| **Total** | | **1,093** | **872** | **925** | **256** | **350** |

What keeps the 168 remaining pages from "without finding": image sharpness on the template sites (153 pages,
owner), the RTE showcase headings (4), the stacked-bar legend at 390 px (4), the people-team culture picture at
390 px (4, 1.23×), Astryx badge contrast (2), two label-in-name cases on Fernlow and Quell (2), the Atlas card on
`/14/` (1.16×). The other checks below (language, metadata, links, forms, search, films) are reported per check.

## Findings by class, before and after

Counts are pages (or cases) affected in pass 1 and in pass 4 (or in the final re-check of that channel).

| # | Class | Before | After | Cause | Corrected where |
|---|---|---:|---:|---|---|
| 1 | Chinese skill search finds nothing for two-character words ("迁移", "安全"), though the topic names contain them | 2 of 3 zh queries | 0 (9 and 7 skills) | The topic title was indexed only in `skillPrefix_textEdgeNgramM` (prefixes from 3 letters); CJK is tokenised per character, so a 2-character word never matched | Skillflow `SkillDocumentFields::searchFields()` also writes the title to `keywords` (a text field of the core's language; zh uses bigrams). Test. Reindexed: `skillflow:solr:index --site=desiderio` |
| 2 | EXT:form demo forms render ids ending in "-" (`desiderio-contact-` three times on one page): duplicate ids, labels, and one submit triggering all forms of that kind | 20 pages | 0 | `d:molecule.formRenderer` ran `lib.desiderioFormRenderer.*` through `f:cObject` without a record, and EXT:form appends the content uid to the form id | Desiderio `FormRenderer` takes a `record` and passes it as `data`; the 16 form elements pass `record="{data}"`. Test. (My first version left an HTML comment in the output; now `f:comment`, re-checked in pass 6) |
| 3 | Team with bio: the bio squeezed into 200 px, the portrait (320 px file) stretched to 672 px | 4 | 0 | The in-page anchor `<span id="lea-fischer">` added earlier was the first cell of the two-column grid | Desiderio `team-with-bio` template: the anchor sits before the article. Test. `img-qa1/01…`, `02…` |
| 4 | Pictures drawn larger than their file (1.33–1.75×): gallery thumbnails in two columns, square product card, 4:3 culture card, overlay card on phones | 31 pages (non-template) | 3 pages, 1.16–1.23× (notes) | `sizes` described the box, not the drawn width under `object-fit: cover` or the column count | Desiderio `gallery` (sizes per column count; four columns of six thumbnails are three), `product-card`, `company-culture`, `card-overlay`. Test. My first gallery change was too small for four-column galleries (pass 3, `/software/*`); corrected before pass 4 |
| 5 | Powermail step tabs: name "Step 1 of 4: Contact" does not contain the visible "1 Contact" (axe `label-content-name-mismatch`, serious) | 12 | 0 | `aria-label` on the tab button | Desiderio Powermail `Form.html`: no `aria-label`; a screen-reader prefix and an `aria-hidden` number. `aria-current="step"` says which step is current. Test |
| 6 | German pagination: visible "Weiter"/"Zurück", name "Zur nächsten/vorherigen Seite" | 2 (news, success stories) | 0 | German label | Desiderio `de.locallang.xlf`, `de.labels.xlf`: "Weiter zur nächsten Seite", "Zurück zur vorherigen Seite". Test for de/zh/hu |
| 7 | Hungarian copy buttons in the skill finder: visible "Másolás", name "… másolása" | 1 (+ the skill detail page) | 0 | Hungarian label | Skillflow `hu.search.xlf` (`pack.copy`, `detail.install.copy`, `detail.prompt.copy`). Test for all languages |
| 8 | Yoga Fitness logo link: visible "yogafitness", name "Yoga Fitness home" | 33 | 0 | `aria-label` | webcon_templates `SiteHeader`/`SiteFooter` (Yoga Fitness): the name comes from the content plus a visually hidden " – Yoga Fitness home". Test |
| 9 | `/agent-nexus/poppy`: empty link (axe `link-name`) and the text split into two paragraphs | 1 | 0 | Desiderio's new `lib.parseFunc.tags.code` (commit 774c8595, 2026-12-05): TYPO3 re-parses a link's content when it holds a tag with a handler, and `encapsLines` wrapped `<code>` in a `<p>` inside the link | Desiderio `setup.typoscript`: `code, kbd, samp` in `lib.parseFunc_RTE.nonTypoTagStdWrap.encapsLines.encapsTagList`. Reproduced in isolation before and after. Test. A link *inside* code still splits (core, see "Other products") |
| 10 | Example address `https://acme.ddev.site` in a skill's "Say:" request became a live link (404) | 4 | 0 | `makelinks` of the RTE | Desiderio `ShowcaseSkillPages::spoken()` shows an address in the request as `<code>`. Memory keys in de/zh/hu changed the same way. Test |
| 11 | Astryx home: nine cards link to `https://example.com/desiderio/link_1…6` | 2 pages, 9 links each | 0 | The cards had no link; the fixture resolver fills empty links with Desiderio's demo value | Astryx `AstryxSiteDefinitions`: each card links to the themes, the components hub or Meta's repository. Test |
| 12 | Astryx card titles run out of the card on phones ("Seitenverhältnis", script-font themes) | 2 | 0 | No hyphenation or break on `.astryx-card-title` | Astryx `03-card.css`: `hyphens: auto; overflow-wrap: break-word`; bundle rebuilt, lab Vite build. Test. `img-qa1/03…`, `04…` |
| 13 | Meta description missing or wrong | Agent Nexus 9, Astryx home 2, search page 4 ("Search TYPO3Camp Vienna 2026."), skill finder 4, Jev examples 20 | 5 (Jev, German) | No description in the seeders; a leftover on the search page (no seed); the search page's translations copied the English row | Agent Nexus `SeedSiteCommand` (per page); Astryx root (`ROOT_DESCRIPTION`); webcon_jev `JevExampleDefinitions` + `ExampleSeeder` (en/de); `SeedUtilityTranslationsCommand` (search page per language); payload `desiderio/page-meta-qa1.payload.json` (search page, skill finder, which exist only in the database); memory fragments `qa1-page-meta.json`, `astryx/de.d/qa1-home.json`. Tests |
| 14 | Powermail mails to the sender: English subject and text on German (forms 01–06), Chinese and Hungarian pages (all 11 forms); data-deletion footer English in zh/hu | 44 of 48 confirmation mails English | zh/hu: 0; de 01–06: until the next styleguide seed | The site translator copied `pi_flexform` untouched; the styleguide's Powermail seeder wrote English for German; no zh/hu labels for Powermail's `disclaimer_*` | Site package `SiteTranslator` + `TranslationScope`: new `flexFormFields` in `scope.json` (sender subject, sender body, thank-you text); memory `qa1-powermail-mails.json` (de/zh/hu); Desiderio `PowermailDemoSeeder` writes German for the German plugin; `Overrides/zh|hu.powermail.xlf` (4 labels). Tests |
| 15 | Films: four tracks, all labelled `en` and all `default`, or a mix (`de,en,en,zh`) | 0 in pass 1, **32 in pass 2** | 0 | Another worker's film seed at 00:33 imported changed caption files as `….de_01.vtt` (`DuplicationBehavior::RENAME`), and `files()` kept references on the renamed copies because it compared content only; the player reads the language from the name | Site package `SeedFilmsCommand`: the file of the fixture's own name is replaced in place, and a reference to a differently named file counts as changed. Test. Reseeded the 8 films, translated their 8 pages |
| 16 | Forms on EXT:form (blog comments, Desiderio form elements): validation messages English on zh/hu pages | 3 of 5 comment forms | 0 | No zh/hu language pack for EXT:form in the lab | Site package `Overrides/zh|hu.form.xlf` (28 visitor-facing messages) registered in `ext_localconf.php` as the other zh/hu overrides. Test. Verified on the blog (zh) and success stories (hu) |
| 17 | News item "das ist der Test" (made by hand on 2026-11-23, no seed) in the Blog classico news list | 3 | 0 | – | Deleted with DataHandler (`tx_news_domain_model_news` 4434, recoverable) |
| 18 | Untranslated `/pricing`, `/product`, `/content-types/visual-editor-inline` in de/zh/hu | 9 pages | 0 | The text worker was reseeding these pages during pass 1 (tstamp 00:03–00:05); their translation run finished before pass 3 | – (not mine) |

Pages where language was checked (text, alt texts, `aria-label`s against the default language and stop words):
English or German on translated pages fell from 1,360 blocks on 143 pages (pass 1) to 626 blocks on 135 pages
(pass 3; the same in pass 4). What remains is reviewed: skill names and descriptions (data, as decided earlier),
source titles in the Developer tools lists ("Apple, Mac Studio technical specifications"), product names, code,
licences, addresses, and the German author biographies on `/blog/en|zh/` (marked `lang="de-DE"` by decision).
One real item left: see "Other products" (EXT:form `aria-label`).

## What I corrected, by package

All uncommitted. Every file below is mine; other files in the same repositories were changed by other workers.

- **desiderio** (`packages/desiderio`): `Resources/Private/Components/Molecule/FormRenderer/FormRenderer.fluid.html`;
  16 templates `ContentBlocks/ContentElements/{booking-form, callback-request, contact, contact-split, data-request-form,
  demo-request, download-form, feedback-form, footer-mega, footer-newsletter, hero-form, hero-startup,
  newsletter-inline, newsletter-signup, pricing-slider, waitlist-signup}/templates/frontend.html` (`record="{data}"`);
  `team-with-bio`, `gallery`, `product-card`, `company-culture`, `card-overlay` templates;
  `Configuration/Sets/Desiderio/setup.typoscript` (`encapsTagList`); `Resources/Private/Extensions/Powermail/Templates/Form/Form.html`;
  `Classes/Command/PowermailDemoSeeder.php`; `Classes/Data/Showcase/ShowcaseSkillPages.php`;
  `Resources/Private/Language/de.locallang.xlf`, `de.labels.xlf` (two units each).
  Tests: `FormRendererRecordTest`, `TeamWithBioTemplateTest`, `CroppedImageSizesTest`, `RteInlineCodeTypoScriptTest`,
  `ShowcaseSkillSpokenTest`, `PaginationLabelInNameTest` (new); `PowermailIntegrationTest`, `PowermailPluginFlexFormTest` (extended).
- **skillflow**: `Classes/Solr/SkillDocumentFields.php`, `Resources/Private/Language/hu.search.xlf` (3 units);
  tests `SkillDocumentFieldsTest` (extended), `Templates/CopyLabelInNameTest` (new).
- **agent_nexus**: `Classes/Agentstack/Command/SeedSiteCommand.php`; `Tests/Functional/Command/SeedSiteCommandTest.php`
  (extended; functional, not run here).
- **astryx_typo3**: `Classes/Data/AstryxSiteDefinitions.php`, `Classes/Command/SeedAstryxSiteCommand.php`,
  `Resources/Private/Css/components/03-card.css` + built `Resources/Public/Css/astryx-components.css`;
  tests `CardTitleWrapTest`, `HomeLinksTest`.
- **webcon_jev**: `Classes/Data/JevExampleDefinitions.php`, `Classes/Seeding/ExampleSeeder.php`, test extended.
  **The lab runs the installed webcon-jev, not this clone** (`vendor/webconsulting/webcon-jev` is no link), so the
  change reaches the lab with the next release.
- **webcon_templates**: Yoga Fitness `SiteHeader`/`SiteFooter`; test `Themes/YogaFitnessLogoNameTest`.
- **site_package** (lab repository): `Classes/Translation/SiteTranslator.php`, `TranslationScope.php`,
  `Classes/Command/SeedFilmsCommand.php`, `SeedUtilityTranslationsCommand.php`, `ext_localconf.php` (one line);
  `Resources/Private/Language/Overrides/{zh,hu}.form.xlf` (new), `{zh,hu}.powermail.xlf` (4 units);
  `Resources/Private/Data/Translations/desiderio/scope.json` (`flexFormFields`), `{de,zh,hu}.json` (one key each),
  `{de,zh,hu}.d/qa1-powermail-mails.json`, `{de,zh,hu}.d/qa1-page-meta.json`, `astryx/de.d/qa1-home.json` (new);
  `Resources/Private/Data/Content/desiderio/page-meta-qa1.payload.json` (new);
  tests `Translation/SiteTranslatorFlexFormTest`, `Command/SeedFilmsImportTest`, `Configuration/FormLabelOverridesTest`.

### What I seeded or wrote, page by page

- Desiderio: `sitepackage:content:apply …/page-meta-qa1.payload.json` (pages 738, 1030 and, before I moved them to
  the Jev seeder, 10760–10768: description); `sitepackage:content:translate --site=desiderio
  --pages=716,720,796,800,804,1022,10760,10762,10764,10766,10768,1030`; `sitepackage:seed-utility-translations`
  (translations of 736 de, 737, 738); `desiderio:styleguide:seed --pages=/ai/agentic-skills/accessibility` (8532)
  and translate 8532; `sitepackage:films:seed --film=ai,developer-tools,local-models,skills-code-migration,
  skills-search-seo-agents,skills-security-operations,skills-testing-quality,skills-upgrade-planning` and translate
  pages 2229, 8526, 8527, 8533, 8534, 8535, 10675, 10678.
- Agent Nexus: `agentnexus:seed-site` (pages 1400–1408). It rewrote `config/sites/agent-nexus/*.yaml`, which had no
  local changes; I restored both files to the committed state (checksums verified on host and in the container).
- Astryx: `astryx-typo3:site:seed --content` (all 43 pages; the only mode that writes the home page) and
  `sitepackage:content:translate --site=astryx --languages=de`; later `astryx-typo3:site:seed` (page tree only) and a
  pages-only translation; `sitepackage:solr:reindex --site=1290 --index`.
- Solr: `skillflow:solr:index --site=desiderio`.
- DataHandler deletes (recoverable): news 4434; my 48 test Powermail mails and test comment 54.
- Builds and caches: the lab's Vite build once (Astryx CSS; a transient 500 on one Astryx page in pass 2 happened at
  that moment), full `cache:flush` twice, each followed by `cache:warmup --group system` before any web request.

## Left, and for whom

**For the owner (a decision or a larger seed):**

1. **Template sites, image sharpness (153 pages)** and **Parley's call-to-action picture stretched 1.39× in width**
   (`.cta__bg { object-fit: fill }`, also Ombra's reservation background). The templates copy the upstream CSS and
   `sizes`; changing them makes them differ from upstream. Worst cases: hero/CTA backgrounds on phones at 2–3.5×
   (Yoga Fitness, Ombra, Quiet Pages, Parley), Odera/Ocra/Quell cards at 1.2–1.5×.
2. **`example.com` links on the showcase pages** (90 links, e.g. 45 on `/content-types/navigation-wayfinding`, the
   people-team socials `linkedin.com/in/example`, `mastodon.social/@example` = 410). Cause: fixtures and
   `StyleguideDemoValueGenerator` (links default to `https://example.com/desiderio/…`). Correcting it needs a full
   styleguide seed and translation, which I must not run.
3. **Heading levels on `/content-types/rte-combinations`** (h2→h4/h5/h6, 4 pages): the RTE showcase demonstrates
   every heading level. A real WCAG 1.3.1 issue on a public page; keep as a demo or restructure.
4. **Astryx contrast:** the success badge in "chocolate" and "matcha" is 4.27:1 in dark mode (`#4a3520` on `#64af4c`,
   12 px). The Astryx home FAQ and the canon say "every theme meets WCAG 2.2 AA … 0 failures": the contrast audit
   (`audit-contrast.mjs`) does not cover this pair. Colours come from Meta's upstream tokens.
5. **German Powermail mails of forms 01–06** stay English until the next styleguide seed (`lab-update` step 3; the
   seeder has no Powermail-only mode, `--pages` skips Powermail). **German Jev example descriptions** (5 pages) until
   webcon-jev is released (the lab uses the installed copy).
6. **Thank-you pages** (24, `/desiderio-powermail/*/thank-you`): no own description, `no_index` 0; they show the
   site's English fallback. Suggest `no_index`. **MTUG** (24 pages): one German description on all four languages.
   **`desiderio.seo.defaultDescription`** is one English string for all languages.
7. **`robots.txt`** names only the Desiderio sitemap; the other sites' sitemaps answer (blog, 14lts, MTUG, Astryx …)
   but are not listed. Template sites have no sitemap (noindex, by design).
8. Fernlow `.badge` and Quell `.wide-link` (2 pages): `aria-label` differs from the visible text (upstream markup).
9. Stacked-bar legend clipped at 390 px on `/content-types/data-dashboards` (4 pages, known since the first crawl).
10. 20 orphaned `….xx_01.vtt` files under `fileadmin/films/` (now unreferenced) and the old `usability-slogans`
    film with a single `en_01` track and no fixture.
11. Blog comments on `/14/` are published without moderation (my test comment appeared at once; removed).

**Other products (listed, not worked around):**

- **TYPO3 14.3.12, EXT:form** `Resources/Private/Frontend/Partials/RadioButton.fluid.html` and `MultiCheckbox.fluid.html`:
  `aria-label="{element.label}"` is not translated; the German rating question of Desiderio's feedback form is
  announced in English (`/de|zh|hu/content-types/leads-conversion`). The visible `<legend>` is translated.
- **TYPO3 parseFunc**: a link inside `<code>` still splits (`<code>x <a>y</a></code>`), because the content of a tag
  with a handler is parsed again with the whole configuration. No lab content has that pattern today.
- External sites that refuse automated requests (see below); `brotkrueml.dev` answers **402** for the T3CM 2026
  presentation linked on `/ai/agentic-skills` (de/en …): the page may have gone behind a paywall.

**Other workers:** pass 2 caught their reseeds in flight (pricing/product/visual-editor-inline untranslated;
the films seed that created `_01` files; the home film replaced; a contradicting memory entry in `qa2-texts.json`
that blocked `content:translate` for a while). All but the `DatabaseCleanup` unit failures were settled by pass 4.

## External links

517 distinct URLs (607 found; 90 `example.*` placeholders not requested), one GET each, at most two a second, a normal
browser user agent, no cookies, no added query strings. **487 answer 200.** The rest:

| Status | URL (pages) | Reading |
|---|---|---|
| 402 | `https://brotkrueml.dev/presentations/t3cm26/schema.html` (`/ai/agentic-skills`, de …) | payment required: check the link |
| 404 | `https://acme.ddev.site/` (`/ai/agentic-skills/accessibility`, 4 languages) | example host; corrected (#10) |
| 410 | `https://mastodon.social/@example` (people-team) | placeholder (owner 2) |
| 999 | `https://www.linkedin.com/in/example` (people-team) | placeholder; LinkedIn also refuses bots |
| 403 | 8 × `https://www.w3.org/…` (WCAG 2.2, APG patterns; Astryx components) | bot protection; the pages exist |
| 401 | 8 × `https://unsplash.com/photos/…` (Quiet Pages credits) | bot protection |
| 400 | 8 × Facebook sharer, `facebook.com/typo3` (Camino), `whatsapp.com` (Yoga Fitness) | share intents / bot protection |

Redirects worth a look: `typo3.org/community/meet/chat-slack` now goes to a docs "getting started" page (Astryx
conversion demo); Threads share intents go to a login; `webconsulting.at` → `www.webconsulting.at`;
`maps.google.com` → `www.google.com/maps`; `www.x402.org` → `x402.org`.

## Search

20 search pages (Desiderio ×4, corporate starter, MTUG ×4, Astryx ×2, Blog classico ×3, 14lts, typo3-blog, skill
finder ×4), three queries in the page's language, a query without hits, the empty query, one suggestion call each.
All queries find sensible results (e.g. de "Barrierefreiheit" 42, zh "表单" 51, hu "űrlap" 47, blog zh "复活节" 20);
the no-hit states read correctly in every language ("未找到与“xqzvjk”相关的结果。", "Nincs skill erre …"); the
skill finder lists 61 skills on the empty query. Suggestions are words; on Hungarian and German pages they include
English words that occur in the indexed text ("same", "save", "for", "footer") because code samples and product names
are indexed. Only defect: the Chinese skill search (#1), corrected. Astryx de "Thema" finds 1 page (the German theme
pages use "Theme"): wording, not search.

## Forms

| Forms | Cases | Result |
|---|---:|---|
| Powermail 01–11 (incl. multi-step and Jev) | 44 (11 × 4 languages) | all render; empty and wrong input give messages in the page's language; 40 valid submissions reach the thank-you page and send 2 mails each to Mailpit. The Jev quality gate (09) holds back the test text by design |
| EXT:form demo forms (booking, callback, contact, lead, feedback, download, newsletter, estimate, data request) | 36 (9 × 4) | all render with unique ids (after #2); native browser validation; 13 valid submissions send 1 mail each (the estimate form opens in a dialog from "Request this estimate") |
| Blog comments (14lts, Blog classico de/zh, success stories de/hu) | 5 | validate empty and wrong e-mail; zh/hu English before #16, localised after; one valid comment (14lts), removed |
| WorkOS sign-in | 4 | render and validate; not submitted (external identity provider) |

Mail goes only to the lab's Mailpit (`localhost:1025`); 114 messages in total. The 48 Powermail mail records and the
comment my submissions created were deleted afterwards (DataHandler); the estimate re-test sends mail only.

## Films

66 films on 264 pages (21 with four caption tracks). Pass 1 and pass 4: every video has a source and a poster that
decodes, the tracks on each page match the fixture's languages, and the page's language is the default track (English
for English-only films). Pass 2 caught the `_01` regression (#15) on 32 pages.

## Metadata

Title on every page; canonical and `hreflang` consistent (every alternate answers 200 and links back, self-reference
present); every indexable page is in its sitemap; sitemaps answer for all sites with a base language; `robots.txt` and
17 `llms.txt` files answer and name real addresses. Duplicate titles exist only between translations of one page
(proper names: "Astryx: Graphite"). Duplicate descriptions: see #13 and owner point 6; the breadcrumb demo pages
share one description on purpose (4 per language).

## Comparison with the earlier crawl (611 / 1,078)

Applying the earlier crawl's own checks (`compare-final.py`, its axe filter of serious/critical, light views) to my
passes: 682 / 1,040 before, **613 / 1,087 after**.

- **New class:** axe `label-content-name-mismatch` (48 pages in pass 1). The earlier crawl ran axe with
  `wcag2a, wcag2aa, wcag21aa, wcag22aa`; this rule is tagged `wcag21a`, which it left out. That alone explains
  1,040 < 1,078. After #5–#8, 2 pages remain (owner 8).
- **New pages:** 1,093 instead of 1,089 (blog search pages de/en/zh, 14lts search; the old Atlas URL replaced).
- **Gone:** the Atlas CSP note; "view profile" link and other old causes stayed gone.
- **"Without any finding" moves with CSP timing:** 476 vs 379 pages with an inline-style report in two passes of
  the same lab; the earlier 611 sits inside that range.
- **Classes the earlier crawl did not have** (dark mode, 1280 px, image sharpness, lang of alt/aria, metadata,
  external links, forms, films): reported above, not part of these two numbers.

## Notes and reviewed false positives (not counted as findings)

Checked by screenshot or markup, then excluded: CSP report-only notes and the crawler's blocked report POSTs;
images below 2× on a 2× screen (a note: sharp at 1×); "overlap" of display type (tight line height; glyphs do not
touch, `img-qa1` not needed) and of wrapped inline links; the comment form's honeypot field; Astryx dark mode (it
follows `prefers-color-scheme` and works, the flag only knew Desiderio's class); "todo" inside "Mastodon";
"asdf" on the quality-gate page (an instruction); the 404 pages; `LLL:EXT` on the OpenIDEA page (prose about it);
Fluid code samples on `/templates`; `news/detail` and `find/skill` without a record (404 by design); the x402
paywall demo (402); the closed lightbox dialog; Agent Nexus' empty event log; Parley's bare waitlist layout;
screen-reader tables wider than the screen.

## Screenshots

- `img-qa1/01-team-with-bio-before.png`, `02-team-with-bio-after.png` (#3)
- `img-qa1/03-astryx-card-title-before.png`, `04-astryx-card-title-after.png` (#12, 390 px, dark, matcha)
- `img-qa1/05-skill-finder-zh-migration-after.png` (#1)

## What could not be checked

- The German Powermail mails of forms 01–06 and the German Jev descriptions after the correction (they need the
  next styleguide seed and a Jev release).
- Agent Nexus' functional test (`SeedSiteCommandTest`) and PHPStan of the changed packages were not run.
- Real screen readers; axe at 390 px; how external embeds (OpenStreetMap) look for a visitor.
