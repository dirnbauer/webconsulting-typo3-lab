# WP14: the crawl findings, fixed at their source

Work package of 2026-12-05 on branch `overhaul/2026-12`, after `qa-crawl.md` (twelve causes) and
`qa-references.md` (proposals P1–P14, the planning thread's decisions 1–9). Nothing is committed in the lab or in
`packages/desiderio`; Skillflow has two local commits on its new branch `translations-zh-hu-2026-12`. Nothing was
pushed or tagged, nothing ran against production, no paid API was used. The only outside requests: TYPO3's
translation server for the German language packs (`language:update de`, anonymous).

Proof crawl: `~/lab-backups/2026-12-05/qa-crawl/recrawl-wp14/` (the crawler of the QA crawl, unchanged, over all
1,060 pages at 390 and 1440 px; `out/`, `issues.json`, `lang-issues.json`, `link-issues.json`).

## Result in short

- Fixed at the source and applied locally: causes 1, 2, 3, 4, 6, 7 (what lives here), 8, 10 (fonts), the small things
  except two, and the planning thread's points 1–8.
- Left: the zip download until the planning thread runs the export (5); Innesto, Agent Nexus and Astryx changes, written
  out below (7, 8); the 500s were not reproducible and are guarded in Desiderio (9); inline styles and scripts for an
  enforced CSP (10).
- Full re-crawl, all 1,060 pages at both widths: pages without any finding 133 → 568; ignoring the CSP notes 549 → 1,021.
  Table: "Before and after".

## Per cause: what it really was, what changed

### 1. Header search that leads nowhere

**Real cause, confirmed:** `desiderio.search.enabled` defaults to `true` and an empty `targetPageId` falls back to
the home page. There was a second cause the crawl could not see: `webconsulting/solr-defaults`
(`packages/desiderio/Configuration/Sets/SolrDefaults/setup.typoscript`) re-imports EXT:solr's default TypoScript after
`desiderio-solr`, which resets `plugin.tx_solr.index.queue.pages.allowedPageTypes` to `1,7`. Blog posts (doktype
137) and blog lists (138) were therefore never indexed on any site: typo3-blog's home page carries a Solr results
plugin ("Search the blog") that answered "Nothing found" for every query, with 0 items in its index queue.

| Site | Decision | Why |
|---|---|---|
| mtug-camp-munich-2026 | `desiderio.search.targetPageId: '939'` | `/suche` (uid 939) has the Solr results plugin and answers in all four languages (6 results for "TYPO3") |
| typo3-blog | `desiderio.search.targetPageId: '390'` | the home page has the results plugin; with the TypoScript fix the site's 13 pages are indexed ("Content Blocks": 13 results) |
| blog, 14lts | `desiderio.search.enabled: false` | no results page; EXT:blog has no search of its own. Their posts are indexed now (blog 51 items, 14lts likewise), so a search page is one page and one plugin away (question 1) |
| agent-nexus | `desiderio.search.enabled: false` | `solr_enabled_read: false`, no results page |
| desiderio-corporate-starter | results plugin on `/search` | see 1b |

- `config/sites/{blog,14lts,agent-nexus}/settings.yaml`: search off, with the reason in a comment.
- `config/sites/{typo3-blog,mtug-camp-munich-2026}/settings.yaml`: target page.
- `packages/desiderio/Configuration/Sets/SolrDefaults/setup.typoscript`: `allowedPageTypes = 1,7,137,138` and the
  matching `additionalWhereClause` repeated after the import. Solr reindexed for 390, 15 and 69
  (`sitepackage:solr:reindex --site=…`; one item failed on 15, see "Left").

**1b, corporate starter.** `StarterSiteDefinitions::supportPages()` now places `solr_pi_results` (header "Search") on
`/search` instead of a lone search header whose form went to `#search`; the unused `searchHeader()` helper is gone.
`SeedStarterSitesCommand::seedPageContent()` now also replaces the non-Desiderio CTypes a page definition places, so a
second run does not add the plugin twice (checked: two runs, one plugin). Applied with the documented
`desiderio:starter:seed --preset=corporate --root-map=corporate:740` (the starter is English only and is never reseeded by
`lab-update`). `/desiderio-corporate-starter/search/?q=TYPO3` finds 55 results.

**1c, demo forms to example.com.** The fixtures of `hero-search` and `search-header` carried
`https://example.com/desiderio/form_action_1`, and the demo value generator produced the same URL for any empty
`form_action`. Now: the fixtures leave it empty, `StyleguideDemoValueGenerator` returns "skip" for `form_action`, and
both templates send an empty action to the new `lib.desiderioSearchUrl` (site setting
`desiderio.search.targetPageId`, else the root page; `Configuration/Sets/Desiderio/setup.typoscript`). The 14
existing search records (showcase pages 669/670 in four languages and the three element-library folders) were set
to an empty action through `sitepackage:content:apply`. The other 33 form elements in the library folders still hold
the old URL in `form_action`, a column their templates never read; the next library seed clears it.

### 2. English interface text on translated pages

**2a, trademark notice:** confirmed. `zh/hu.locallang.xlf` (`footer.trademarkNotice`) and `zh/hu.labels.xlf`
(`appearance.anchor`, `appearance.anchor.description`) had `state="translated"`; now `final`. New test
`FrontendLabelTranslationTest::testEveryTranslatedSegmentIsApproved` fails for any XLIFF 2.0 segment in state
`initial` or `translated` in Desiderio's de/zh/hu files.

**2b, skill finder:** Skillflow branch `translations-zh-hu-2026-12` (from `main` at 1.10.3):
- `4bbe251` "release: 1.10.4 (prepared)": all 2 × 130 units of `zh|hu.search.xlf` and `zh|hu.catalog.xlf`
  translated (placeholders and `%1$s` order kept; local quotation marks; Hungarian formal like Desiderio's labels; the
  agent prompt keeps the informal address the German one uses). `composer.json` extra version and
  `Documentation/guides.xml` 1.10.4, an Upgrade entry. Unit tests: 124 tests OK.
- `4ec9574` "docs: drop the dead link to the Open Publication License" (P11).
- Not done (rules): CHANGELOG entry, tag, push. Proposed CHANGELOG text below.
- The result rows take the group title from the Solr index; `skillflow:solr:index --site=desiderio` rewrote it
  (the final reseed's Solr step does the same). The skill finder now shows "升级规划与迁移", "Frissítés tervezése és migráció", "léptetés", "Szűrők" etc. in the lab
  (the clone is linked into `vendor/`).

**2c, German language packs.** The production image is meant to get them from `docker/coolify/entrypoint.sh`, which runs
`language:update ${TYPO3_LANGUAGE_PACKS:-de}` at every start (`docs/coolify-deployment.md`); the crawl report's claim
that nothing runs it was wrong for production. Locally nothing did. Done: `ddev exec php -d memory_limit=1536M
vendor/bin/typo3 language:update de` (72 packs into `var/labels/de`, among them blog, news, powermail and core), and the
same call in `.ddev/commands/host/lab-update` right after `extension:setup` (non-fatal, as on Coolify). German
Powermail now says "Keine gültige E-Mail-Adresse!", the blog sidebar "Kategorien", "Schlagworte", "Letzte Kommentare",
"Archiv", "Weitere Beiträge dieses Autors".

**Other own extensions** (de/zh/hu label files, wrong `state` or `needs-translation`):
- Lab repository: only `packages/webcon_easy_workspace/Resources/Private/Language/de.locallang.xlf` (XLIFF 2.0,
  **477 units `state="translated"`**, which TYPO3 14 skips: the German backend of Easy Workspace is English) and
  `Modules/de.easy_workspace.xlf` (3 units). That package belongs to another worker, so it is not changed here: the fix
  is `state="final"` in both files.
- Skillspector (`packages/skillspector` and `vendor/`): German files are XLIFF 1.2 with `state="translated"`; TYPO3 reads
  only `approved` in 1.2, so they load. No change needed.
- Not cloned here (`vendor/webconsulting/*`: agent-nexus, agentation, astryx-typo3, docx-editor, innesto, powermail-studio,
  records-list-*, typo3-abilities, typo3-llms-txt, typo3-poppy, typo3-x402-paywall, webcon-templates, workos-auth):
  none has a de/zh/hu file with a skipped state or `needs-translation`.

### 3. English content in de/zh/hu records

**Real cause:** two different things.
- Hero pricing (page 669) and the Innesto stat titles: no entry, or an identity entry ("Stats with Area Chart" →
  "Stats with Area Chart") in the memories.
- Features teaser (page 1068): the memories had the text without `<p>`, the field holds `<p>…</p>`.

Changes:
- `TranslationMemory::translate()` finds the single-paragraph variant (`<p>X</p>` for `X`, and the other way round), so
  this kind of gap cannot recur; three new tests in `TranslationMemoryTest`.
- New entries in `Translations/desiderio/{de,zh,hu}.json` (German with "Sie"): the 12 pricing texts, real
  translations for the four Innesto stat titles, plus the entries the other fixes below needed (nav TOC labels,
  downloads page, Powermail and Jev FAQ answers, nr-llm statements, Astryx credit with the new link).
- Applied to the affected pages only: `env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3
  sitepackage:content:translate --site=desiderio --pages=669,1068,1032` (later also 1423, 1076, 2083, 1081, 2082,
  2085, 2079, 2086). No full translation run.
- **The check:** the last line of `lab-update` now runs `sitepackage:content:translate --site=desiderio --dry-run
  --fail-on-missing --missing=var/log/translation-missing.json` after everything else and fails the update, with the
  list, when a seeded English text has no entry. It runs last because the command reports misses only after writing,
  so a failing translate step in the middle would leave the site half updated.

State of the memories now (dry run over the whole site): 42 texts per language are missing, all from the
references worker's committed source corrections that the database does not have yet (`netresearch` → `lufox-digital`
links, "nr-mcp-agent 0.40 on nr-llm 0.55", "News 14.1.3", …): their memory entries already use the new wording, the
database still holds the old English until the full reseed. After the reseed the check must report 0.

Not changed (owner question 3): blog-classico's author bios exist once, in German ("Das TYPO3-Team von webconsulting
…"), and show on the English and Chinese blog. `translations-records-*.payload.json` says why authors are not
translated (EXT:blog copies post relations to every author translation). The blog footer sentence is now
language-neutral: `desiderio.brand.tagline: 'shadcn/ui · Fluid · TYPO3 v14'` in `config/sites/blog/settings.yaml`.

### 4. TUGA 102 image

**Real cause:** a file never committed. `sys_file` 358 (`user_upload/tuga102/tuga102-thanks-crowd-unsplash.jpg`,
302,685 bytes) dates from May 2026; the payload names it but no binary ships, no build step makes it, and neither the
`.htaccess` change nor the cleanup of 2026-12-04 touched it (the folder does not exist; DDEV snapshots hold no files).
The caption names only "Unsplash" with no photo id, so its real source cannot be found again. **Removed** instead of
replaced: the three references (3758–3760, the translations followed) and the caption paragraph "Symbolbild: jubelndes
Publikum … Foto: Unsplash" in German, English and Chinese. In the payloads (`blog-classico/page-106`,
`translations-en`, `translations-zh`) the reference records are now `"action": "delete"` records, so a re-apply keeps
them gone. `sys_file` 358 is left to the next file indexer run (it has no references).

### 5. View-profile links

**Real cause:** confirmed, and `StarterContentBuilder` is the only place: a fixture value given as an object for a
Link field was joined with line breaks. `FixtureFieldNormalizer::normalizeStarterArrayForField()` now encodes a Link
field's `{url, title, target, class}` with core's `TypoLinkCodecService` (`#lea-fischer - - "View Lea Fischer's
profile"`); both call sites in `StarterContentBuilder` use it. A scan of every fixture: team-with-bio is the only one
with an object in a Link field; no other code joins typolink parts. The `team-with-bio` card now starts with an
element whose `id` is the in-page anchor of the link, so `#lea-fischer` has a target. The 16 records (1205–1220, four
languages) were corrected through `sitepackage:content:apply`. Rendered: `href="#lea-fischer"`, `target=""`.

### 6. Gravatar

- New `di:blog.authorAvatar` (`Classes/ViewHelpers/Blog/AuthorAvatarViewHelper.php`): the author's own image through
  EXT:blog's `ImageProvider`, or an empty string; never Gravatar. All seven avatar places in Desiderio's blog templates
  use it and show the author's initial (`d:atom.avatar` fallback) when there is no image; the `meta itemprop="image"`
  appears only with a picture.
- Comments: `blogvh:gravatar` (which hashed the commenter's e-mail to gravatar.com) replaced by the commenter's initial.
- Data: `avatar_provider = T3G\AgencyPack\Blog\AvatarProvider\ImageProvider` for authors 2–7 (three author payloads
  and `BlogPageTreeSeeder::ensureAuthor()`), so EXT:blog's own code paths cannot fall back to Gravatar either.
- `/content-types/data-dashboards`: the leaderboard fixture carried Unsplash URLs in `avatar_url` that win over its
  local portraits. Removed (one item keeps `"avatar_url": ""` for the fixture audit), the demo value generator now skips
  any `*avatar_url`/`*image_url`/`*photo_url` field, and the 20 records were cleared.

### 7. Accessibility

| Finding | Change |
|---|---|
| scrollable `pre` (16 pages) | `Resources/Public/Js/desiderio.js`: a `pre` that overflows gets `tabindex="0"` (marked `data-d-scroll-focus`, removed again when it no longer overflows, re-checked on resize); Prism did this only for highlighted blocks |
| stats-bar `dl` (8 pages) | `stats-bar/templates/frontend.html`: `ul[role=list] > li` with `p` label and value; `frontend.css`: `padding: 0; list-style: none` |
| Innesto `stats-area-chart` `dl` | package not cloned: see "Left" |
| Camino logo link (6 pages) | `site_package`: copy of Camino's `Partials/Logo/Logo.fluid.html` with `role="img" aria-label="{startpage.title}"` on the SVG and `alt` on an uploaded logo, through `lib.fluidPage.paths.20` in `Configuration/Sets/Camino/setup.typoscript` |
| AlertTitle `h5` (136 posts) | `AlertTitle.fluid.html` renders a `div`, as shadcn/ui |
| h1 → h3 on 33 blog posts | `blog-classico/header-levels.payload.json` (new): the 60 section headings of pages 22–31 (de/en/zh) from layout 3 to 2, applied |
| diagram SVGs, Astryx | not cloned: see "Left" |

### 8. Links

- **TOC anchors:** the nav-toc fixture now links to anchors that exist on the showcase page: the breadcrumb,
  mega-menu, pagination, search-header, steps and tabs fixtures set `tx_desiderio_anchor` (the shared Appearance
  anchor). `StyleguideFixtureResolver` keeps that field (it dropped every field a block does not declare), the fixture
  audit accepts it. Existing records on page 670 updated (anchors on six elements, the six TOC items in four
  languages with translated labels).
- **`/features/*` in 14lts posts:** the eight redirected links point to `/ai/<slug>` in
  `Build/Data/v14-blog/extension-posts.json` and its payload (applied). Plain paths, not `t3://page`, because the
  desiderio pages get new uids on every reseed.
- **zh category counts:** `{category.posts}` of a translated category is always empty (the relations belong to the
  default-language record). New `di:blog.categoryPostCount` counts posts of the default category in the page's language;
  the widget leaves out a category without posts in that language (the unused "News"). zh now shows "博客 23 篇文章".

### 9. HTTP 500 from image processing

Not reproducible, and most likely not a race between two renders:
- 6 × 24 parallel requests to two language versions of one post, 8 × 8 parallel requests to eight list and post pages
  sharing one image, each after deleting that image's processed files and the page cache: 0 errors.
- 5 × 10 parallel CLI processes asking for the same new variant (`File::process()`, script in the scratchpad): 0 errors;
  all ten got the same processed file.
- The log of 10:52 shows three different temporary files in `typo3temp/assets/images/` vanishing within 41 seconds
  ("stat failed", "File … does not exist"), which points to something deleting that folder while pages rendered, not
  to two processes sharing one file name.

So no core defect report. The lab now survives it: `ImageSrcsetViewHelper` catches a failure per candidate width
(the candidate is skipped, the page renders). If it shows again, compare its time with other workers' commands that
clear `typo3temp/`.

### 10. CSP report-only

- `font-src data:`: `vite.config.js` `build.assetsInlineLimit` returns `false` for `.woff2/.woff/.ttf/.otf`; the
  rebuilt CSS has no `data:font` (checked). Built with `node_modules/.bin/vite build`; the bundle holds the current
  sources of all workers (another worker rebuilds Desiderio CSS as well).
- Inline `<style>`/`<script>`: before enforcing the policy, `f:asset.css` blocks of the Content Blocks need
  `useNonce="1"` (or move to files), and the inline scripts need nonces from TYPO3's `ConsumableNonce` (`f:asset.script
  useNonce="1"`). Not done: it touches about 250 templates and is a separate step.

### Small things

- zh category counts: done (8).
- data-dashboards "Legend" clipped at 390 px and the empty Agent Nexus event list: not changed (low; intended).
- News list items on `/blog/news` (de/en/zh) render `h3` right after the `h1`: Desiderio's `News/Partials/List/Item.html`
  has a fixed `h3`. Not changed: the right level depends on whether the page has a section heading (question 4).

### Planning-thread additions

1. **Downloads page:** `Build/Scripts/lib/downloads-page.json` has no sizes any more ("the largest of the three by
   far"); it says plainly that `composer install` needs in2code's Early Access token for Powermail 14 and Powermail
   Conditions 14 and SSH access to two packages on webconsulting's private GitLab, that access is on request, and that
   `install.txt` checks both before it downloads anything. `Build/Scripts/install.sh` now does exactly that
   (`IN2CODE_PACKAGIST_TOKEN`, `ssh -T git@gitlab.webconsulting.at`), then `ddev auth ssh` and `composer install`
   through `docker exec -e COMPOSER_AUTH` (as `lab-update`). Applied locally with `sitepackage:apply-downloads-page`
   and translated (page 1423). The basic-auth sentence stays: `docker/coolify/apache-vhost.conf` protects
   `<Location />` (all of `public/`, `/fileadmin/_downloads/` included) with Basic Auth; exceptions are the Poppy
   protocol paths and addresses in `TYPO3_LAB_ALLOWED_IPS`. That an anonymous request got `install.txt` from
   production would fit a checking machine whose address is on that list; not verified (no request to production).
   **Export after the final reseed** (one source for all files): `Build/Scripts/make-public-snapshot.sh` writes
   `db-public.zip`, `fileadmin-public.zip`, `install.txt` (a copy of `Build/Scripts/install.sh`) and
   `snapshot-readme.txt` into `public/fileadmin/_downloads/`; then `ddev exec vendor/bin/typo3
   sitepackage:apply-downloads-page Build/Scripts/lib/downloads-page.json 505` and
   `sitepackage:content:translate --site=desiderio --pages=1423`. For production: `Build/Scripts/sync-coolify.sh
   publish-snapshot` and `publish-downloads-page`. The page's `fileadmin-public.zip` link is a plain path until the file
   exists; the memories hold the translation for both forms.
   **Cause 5 (the zip):** a build artifact, not a committed file. Restore it by running the export, which the planning
   thread does; I did not.
2. **Powermail:** "Get the code" → `github.com/in2code-de/powermail`; the FAQ says what the lab runs (Powermail 14.3
   and Powermail Conditions 14.0 from in2code's Early Access Packagist, token needed) and names the four patches with
   a link to `patches/` in the lab repository; "in2code has no TYPO3 v14 release" is gone; the install block uses
   the in2code repository and `^14.3`/`^14.0`; Jev's FAQ no longer names forks. `webcon-jev`'s `suggest` was already
   right. Applied (records on 1076, 2083) and translated. `ShowcasePricingTest`'s "paid early access" rule now ignores
   "in2code's Early Access".
3. **nr-llm versions:** Image Workbench, Skillflow and Skillspector FAQs and their three `/14/` posts: "0.34, 0.35,
   0.41.3 or a later 0.41 release, or 0.51.1 and every later release (tested up to 0.55.2)". Applied and translated.
4. **AI Assistant post:** the dated note was already there (`17fc5fec`); added that release 2.0 needs nr-llm 0.35 or
   0.41 and cannot be installed next to nr-llm 0.55.
5. **Poppy:** the four GitLab links on `/agent-nexus/poppy`, `/poppy/help` and `/poppy/pi-durable` say "private GitLab;
   access is on request" (`poppy.payload.json`, applied with `sitepackage:seed-poppy`).
6. **README:** DDEV `>=1.25.4` in the runtime table and in the requirements. The other versions agree with
   `composer.lock`, `package-lock.json` and `.ddev` (TYPO3 14.3.12, nr-llm 0.55.2, nr-vault 1.13.0, nr-mcp-agent 0.40.0,
   Cowriter 3.28.11, Powermail 14.3.0/14.0.1, Vite 8.4.1, Solr image 10.0.0, Node 26.12.1, MariaDB 10.11).
7. **Manual links:** Desiderio `guides.xml` and `Build.rst` → `github.com/dirnbauer/desiderio`; `Innesto.rst` and
   `AddingContentElements.rst` → Innesto's `Documentation/Usage/Index.rst` (the linked `.md` does not exist; "with
   screenshots" dropped). Skillflow: the dead opencontent.org link removed, the licence still named.
8. **Astryx:** the Desiderio credit links `github.com/meta/astryx` (definition, record on 2079, memories). The rest is
   in the Astryx package: see "Left".
9. Left to the owner, unchanged: see questions 5–7.

## Left, and why

**Extensions not cloned here** (exact changes for their repositories):

- **Innesto** (`ContentBlocks/ContentElements/stats-area-chart/templates/frontend.html`): replace the `dl` with
  `<ul class="innesto-stats-area-chart" role="list">`, each card `<li class="innesto-stats-area-chart__card">`, `dt`
  → `<p class="innesto-stats-area-chart__name">`, both `dd` → `<p>`/`<span>` with the same classes; add
  `padding:0;list-style:none` to `.innesto-stats-area-chart` in `assets/frontend.css`.
- **Agent Nexus** (`Resources/Public/Diagrams/{a2a,a2ui,agui}.html` and the generator that writes them): drop
  `role="img"` (and `aria-labelledby`) from an `svg` that contains focusable elements; give the `svg` `role="group"` with
  the same `aria-labelledby` instead.
- **Astryx for TYPO3:**
  - target size: `.astryx-pagination-dot` and `.astryx-segmented-control-item[data-size="sm"]` need a 24 × 24 px hit
    area, for example `position:relative` plus `::after{content:"";position:absolute;inset:50% auto auto 50%;
    width:24px;height:24px;transform:translate(-50%,-50%)}`.
  - contrast: `.astryx-codeblock-header > span` in the chocolate and matcha themes needs a text colour with 4.5:1
    against the header background (use `--color-text-primary` there, or darken `--color-text-secondary` in those themes).
  - `github.com/facebook/astryx` → `github.com/meta/astryx` in `Classes/Data/AstryxSiteDefinitions.php`, the
    fixtures of feature-bento, feature-grid, footer-social-row and hero-code, `Build/astryx/*.json` and the three Build
    scripts; in the same change the keys in `site_package/.../Translations/desiderio/{de,zh,hu}.json` (and
    `Translations/astryx/de.json` if one appears) must follow, or the Astryx translations miss.
  - hero-code fixture: `# One install line is all this band needs\ncomposer require webconsulting/astryx-typo3`
    fails (not on Packagist). Use the three `composer config repositories.*` lines `/14/astryx-for-typo3-…` shows, then
    the require, and drop "One install line".
  - `/astryx-typo3/components/navigation`: the demo links `#one` … `#seven` need matching `id`s in the same fixture.
- **Easy Workspace** (lab repository, another worker's area): `state="final"` in `de.locallang.xlf` and
  `Modules/de.easy_workspace.xlf`.

**Other open points**
- `ShowcaseAiChatPageTest` (2 failures in Desiderio's suite): the test expects `github.com/netresearch/t3x-nr-mcp-agent`,
  the references worker's commit `4de95fa7` changed the definition to `lufox-digital`. Not mine; the test needs the new URL
  (or the owner's credit decision, question 5).
- Solr: one item of the blog site (root 15) failed to index; not investigated.
- Translate dry runs report "new records" they never create (1068: one per language, before these changes too; the
  whole site now: three per language, one of them from `seed-poppy`'s new elements). Not investigated.
- `tt_content` 7630/7631 keep `assets = 1` after their reference was deleted (the counter; rendering is right). The
  cleanup worker's tool or the next payload re-apply fixes it.
- CSP enforcement: inline styles and scripts (10).
- Header search on blog and 14lts: off until they get a results page (question 1).

## What the final full reseed still has to carry to the database

The styleguide seed and the translation step rebuild everything from the sources, so they carry: team-with-bio links,
empty search `form_action`s, nav-toc anchors and labels, leaderboard without Unsplash, Powermail/Jev/nr-llm texts,
the Astryx credit link. Steps that are not in `lab-update` and must run in the final sequence:

1. `desiderio:library:seed` for 505, 740, 1290, 933 (clears `form_action` in the library folders; uses the new fixtures).
2. `sitepackage:seed-poppy`, **then** `sitepackage:content:translate --site=desiderio --pages=2086` (seed-poppy
   creates elements on 2086 after the translation step).
3. `sitepackage:content:apply` for `blog-classico/header-levels`, `blog-classico/page-106`, `translations-en`,
   `translations-zh`, the three `authors.payload.json` and `v14-blog/extension-posts.payload.json` (`--force` where the
   expect values are old).
4. `sitepackage:apply-downloads-page Build/Scripts/lib/downloads-page.json 505`, the snapshot export, then translate 1423.
5. `sitepackage:solr:reindex --index` (already in `lab-update`; now indexes blog posts).
6. The new last line of `lab-update` must report no translation gaps.

## Before and after

Same crawler, same 1,060 URLs, both widths; "before" is the QA crawl of 10:51 (`out/`), "after" the run of 12:28–12:52
(`recrawl-wp14/out/`). A page counts once per check, whichever width showed it. Script:
`recrawl-wp14/compare.py`, result `recrawl-wp14/compare.json`.

| Cause / check | Pages before | Pages after | Note |
|---|---:|---:|---|
| 1a header search posts to the home page | 161 | 0 | 177 in the QA report counted typo3-blog, whose target is now its results page |
| 1b starter search page without results | 1 | 0 | |
| 1c demo search form to example.com | 8 | 0 | |
| 2a trademark notice English on zh/hu | 284 | 0 | |
| 2b skill finder English on zh/hu | 2 | 0 | the crawl still saw 2: the result rows take their group title from the Solr index; after `skillflow:solr:index --site=desiderio` (12:58) both pages show none |
| 2c blog widgets English on German blog | 22 | 0 | German Powermail messages checked separately: German on `/de/desiderio-powermail/contact-de` |
| 3 untranslated content of the reseed (de/zh/hu) | 9 | 0 | |
| 4 TUGA 102 broken image | 3 | 0 | |
| 5 link to `fileadmin-public.zip` (404) | 4 | 4 | the file comes with the snapshot export (planning thread) |
| 6 broken "View profile" links | 4 | 0 | |
| 7 Gravatar requests | 107 | 0 | |
| 7 Unsplash portrait requests | 4 | 0 | |
| 8 axe scrollable-region-focusable | 17 | 0 | |
| 8 axe definition-list / dlitem | 8 / 8 | 4 / 4 | left: Innesto's stats-area-chart on `/innesto-demo` |
| 8 axe link-name | 6 | 0 | |
| 8 axe target-size | 10 | 4 | left: Astryx |
| 8 axe color-contrast | 10 | 9 | left: Astryx (6) and the x402 paywall badge on one blog post (3; not in the QA report's table) |
| 8 axe nested-interactive | 9 | 9 | left: Agent Nexus diagrams |
| 8 axe html-has-lang | 1 | 0 | |
| 8 heading h2 → h5 | 136 | 4 | left: `/content-types/rte-combinations` (4 languages), the RTE worker's page |
| 8 heading h1 → h3 | 36 | 3 | left: blog `/news` (question 4) |
| 9 HTTP 500 | 4 | 0 | |
| 10 CSP `font-src data:` | 422 | 0 | |
| 10 CSP `img-src` (Gravatar, Unsplash) | 106 | 0 | |
| 10 CSP inline style | 451 | 471 | not changed here; the rise is other workers' new pages and elements |
| 10 CSP inline script | 79 | 89 | same |
| **Pages without any finding** | **133** | **568** | |
| **… ignoring the CSP notes** | **549** | **1,021** | |

Links (`recrawl-wp14/link-issues.json`): no internal 404 besides the zip and, as in the QA crawl, `news/detail` and `find/skill` without a record (only their own language menus link them); the nav-toc fragments on
`navigation-wayfinding` resolve; the remaining missing fragments are the Astryx `#one`…`#seven` demo and the template
sites' query-like fragments the QA report already excluded. Language (`recrawl-wp14/lang-issues.json`): on de/zh/hu
only the skill descriptions (data) and image credits remain.

## Tests

- Lab: `vendor/bin/phpunit -c Build/UnitTests.xml`: 478 tests OK. `vendor/bin/phpstan analyse --no-progress`: no errors.
- Desiderio: `php vendor/bin/phpunit -c Build/phpunit/UnitTests.xml`: 1,534 tests, 2 failures, both
  `ShowcaseAiChatPageTest` (references worker's link change, see above). PHPStan (`phpstan.neon`): no errors.
- Skillflow: 124 unit tests OK.
- No Playwright spec was touched; none of the existing specs covers the changed markup.

## Proposed changelog texts

**Lab**

- Fixed: the header search of the MTUG camp and of The TYPO3 blog goes to their search pages; blog, TYPO3 v14 blog
  and Agent Nexus show none, as they have no results page.
- Fixed: German labels from TYPO3's language packs (Powermail messages, blog widgets): `lab-update` runs
  `language:update de`, as the production image does.
- Fixed: translations of the pricing example, the features teaser and the Innesto stat titles; a single paragraph
  finds its translation with or without `<p>`; `lab-update` fails when a seeded English text has no translation.
- Fixed: no Gravatar requests; Camino's logo link has a name; blog post headings start at h2; TUGA 102's missing photo
  removed; 14lts posts link the AI pages directly.
- Changed: the downloads page and `install.txt` say which private access `composer install` needs and check it first;
  README names DDEV 1.25.4.
- Changed: fonts are no longer inlined into the CSS (`font-src` without `data:`).

**Desiderio**

- Fixed: blog posts and blog lists are indexed by Solr again (the SolrDefaults set reset the page types).
- Fixed: link fields given as objects in fixtures are encoded as typolinks (team with bio: "View profile").
- Fixed: AlertTitle renders a `div`; stats bar is a list; scrollable code blocks take keyboard focus.
- Fixed: blog avatars come only from the author record (initial otherwise), comments show initials; category counts
  per language.
- Fixed: search header and hero search send the query to the site's search page when no action is set.
- Fixed: zh/hu labels in state `final` (trademark notice, anchor field); a test keeps them so.
- Changed: corporate starter `/search` holds the Solr results; nav-toc fixture links to anchors on its page; Powermail
  page describes in2code's v14 releases; nr-llm requirements as in the packages.

**Skillflow 1.10.4**

- Fixed: Chinese and Hungarian labels of the skills search, the detail page and the topic catalog (all 130 units
  were English).
- Documentation: dead licence link removed.

## Questions for the owner

1. Blog classico and the TYPO3 v14 blog: give each a search page (one page with the Solr results plugin; the posts are
   indexed now), or keep the header search off?
2. Skillflow 1.10.4: release from branch `translations-zh-hu-2026-12` (CHANGELOG entry above, tag, push)?
3. Blog classico author bios are German on English and Chinese pages. Translate the author records (EXT:blog then
   lists the author twice on German posts unless that is solved), show the bio only on pages in the record's
   language, or keep it?
4. News list items as `h2` when the plugin stands right after the page title (blog `/news`), or keep `h3`?
5. Credits: "Netresearch" or "Lufox" (kept "Netresearch DTT GmbH")?
6. Licence files for the ten repositories without one (astryx-typo3, innesto, typo3-agentation, typo3-ai-assistant,
   typo3-docx, typo3-image-workbench, typo3-records-list-examples, typo3-skillspector, typo3-webcon-jev, workos)?
7. Which Visual Editor version the pages name (VEE 1.7.0 with Visual Editor 1.12.0 in the lab)?
