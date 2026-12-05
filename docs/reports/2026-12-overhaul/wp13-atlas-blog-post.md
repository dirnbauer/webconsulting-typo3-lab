# WP13: a blog post about the European Civilization Atlas

2026-12-05. The owner asked for a post about <https://atlas.webconsulting.at/> "like the other posts". It is live in the local lab and not committed.

**Post:** "European Civilization Atlas: Europe's public data on a hex map"
**URL (only language):** <https://webconsulting-typo3-lab.ddev.site/14/european-civilization-atlas-europes-public-data-on-a-hex-map> (page 10696, below the data folder 70 of the TYPO3 v14 blog, root 69)

## 1. Where the posts live and how they are made

- **Site.** The product posts (Easy Workspace, Visual Editor Enhancements, Desiderio …) belong to the **TYPO3 v14 blog**: `config/sites/14lts`, root 69, base `/14/`. It has **one language, English** (`languageId 0`, no other languages). So there is nothing to translate. The German "Sie" rule does not apply here, and the post has no translations.
- **Mechanism.** Posts are not written in the backend. As `docs/content/seeding.md` explains (table row "The 20 extension posts", step 11):
  1. `packages/site_package/Build/Data/v14-blog/extension-posts.json` holds what an editor would write: `key`, `slug`, `title`, `subtitle`, `abstract` (teaser), `description` (meta), `date`, `categories`, `tags`, `featuredImage {source|file, alternative}` and `content[] {header, body (HTML), image {source, alternative, caption}}`, plus `categoryDescriptions`.
  2. `packages/site_package/Build/Scripts/build-blog-posts-payload.php` turns it into `Resources/Private/Data/Content/v14-blog/extension-posts.payload.json`. That payload has `create` records with `match` (author, `sys_category` record_type 100, `tx_blog_domain_model_tag`, doktype 137 pages with backend layout `pagets__DesiderioBlogModern`, `tt_content` text/textmedia with the image below, full width and zoomable) and FAL files imported into `1:/blog/v14-blog/`.
  3. `sitepackage:content:apply <payload>` writes it through DataHandler and is idempotent.
  `lab-update` does **not** run this payload. It belongs to the manual full reseed (seeding.md step 11). That is how my post survives a reseed: in the same way as the others.
- **Pictures.** These are 1440×900 WebP files named `<name>-<8 hex>.webp`. They come from `EXT:desiderio/…/Styleguide/{Backend,Frontend}` (a bare `file`) or from `EXT:site_package/Resources/Private/ContentImages/blog/v14/` (`source`, used by the newest post "Two blog templates").
- **No test** of the blog data existed. I added one (see 6).

### The pattern of the product posts

I read six posts completely in the definitions and checked them on the rendered page: Visual Editor Enhancements, Easy Workspace, Image Workbench, Skillspector, Agent Nexus and llms.txt. I also read Two blog templates.

- **Headline:** `Product: what it does, short` (lower case after the colon, no full stop).
- **Subtitle:** one line that explains the headline. **Teaser (abstract):** two short sentences, about 150–190 characters. **Meta description:** about 150–160 characters.
- **Body:** six sections of about 2,500–3,900 characters in all, in this order:
  1. a problem section without a picture;
  2. three or four feature sections, two or three of them with a screenshot and a one-line caption;
  3. "What it needs and what it costs";
  4. "Install …" with a code block, then links to GitHub, the manual and the feature page.
- **Tone:** short, plain sentences, British spelling ("colour", "licence"), no superlatives. UI names are in `<strong>`.
- **Links:** plain `<a>`. Other posts get `/14/<slug>` and Desiderio pages `/features/…`. The post ends with links rather than a sign-off.
- **Metadata:** author "Webconsulting TYPO3 Team" (office@webconsulting.at), one category, two to four tags, 09:00 Vienna time.

The Atlas is not an extension, so the post replaces "needs/costs/install" with a final section, "Open the Atlas", that ends with the link. Everything else follows the pattern. With eight sections it is longer than the usual six: the brief asks for one picture per part of the walk.

## 2. What I learned about the Atlas, and from where

The only sources are the Atlas's own pages, visited anonymously at a slow pace in headless Chromium (1440×900): the start page, `/eu/` (map, help, Almanac with all nine tabs, lens picker, a city panel), `/eu/data.html` and `/eu/DATA.md`, `/at/` (Advisors, Economy dashboard, the Graz city panel and city view), `/be/` (language buttons) and `impressum.html`. I submitted no forms and fetched no other site. I found no source code under `~/projects`.

Facts the post uses, and where the Atlas states them:
- **Scope.** "Explore 27 EU countries and Switzerland using interactive maps drawn from public data" (start page). The start page has a country table with group, languages, population, GDP and GDP per capita, sorting, search, the filters All, Live, EU-27 and Outside the EU, and for each row the links "Open atlas" and "Dossier".
- **EU map.** Almanac, "About this map": LAEA Europe equal-area projection, 100×116 hexes "each 48 km corner to corner"; the ownership rule for member states and NUTS 3 regions; Copernicus DEM GLO-90 and ESA WorldCover for terrain; 183 Urban Audit cities. Almanac, "Terrain": land outside the Union "drawn under a light fog".
- **Lenses.** Lens picker: groups People, Prosperity, Knowledge, Daily life and Land, among them tourism, life expectancy and tree cover. Legend: "Hover or drag the scale to show only that range". The address holds the view (`#lens=density`, "The link in the address bar always reopens this exact view"). Share: "Copy link", "Download image 1600×900 PNG".
- **Austria.** "Austria is projected (MGI / Austria Lambert) and cut into 124×91 hexes, each 7.0 km corner to corner … the municipality that covers most of it"; 133 cities; data from Statistik Austria. Advisors: "Each advisor opens a dashboard on one part of the real economy. Hover anything to see it on the map; hover the map to find it in the charts". Economy: "GDP split over seven industry groups", "Show GDP circles".
- **City view (Graz).** Tabs Citizens, Districts, Economy, Workforce, Resources and Compare. Figures sit next to the figures for Austria. "▲▼ = at least 1.5× or at most 0.67× the share in Austria". District plaques ("Campus ×1.5"); "The positions are schematic: they show what the city specialises in, not where the jobs are".
- **Sources.** Almanac, "Sources": each source has its publisher, licence, "Used for", and each file its URL, date, size and SHA-256. "Notes on the source data" lists what the checks found. "The atlas estimates nothing: no figure is scaled to a city, and none is carried forward to a later year." The data dossier: "Every figure names its source, its year and its vintage; a dash (—) means 'not published'".
- **Credits.** "EUCIV is the European edition of usaciv … The map, the artwork and the way it all works come from usaciv; the data, the wording and the German translation are new." The code and artwork of usaciv are © 2026 Andrej Karpathy under the MIT licence; boundaries © EuroGeographics.
- **Publisher.** The Impressum names webconsulting business services gmbh as media owner ("Medieninhaber"), with the editorial line "Information über die Länder Europas anhand öffentlicher Statistik".
- **Languages.** EN and DE on the EU map; NL, FR, DE and EN on Belgium's atlas.

## 3. The post

| | |
|---|---|
| Title | European Civilization Atlas: Europe's public data on a hex map |
| Subtitle | The EU and Switzerland, drawn like a strategy game, with a source behind every figure |
| Teaser | The European Civilization Atlas draws the EU and its member states as hex maps from public data. Click a city or a region and read its people, jobs and economy, each figure with its source. |
| Date | 2026-12-05 09:00 (Europe/Vienna) |
| Author | Webconsulting TYPO3 Team (the existing author record) |
| Category | **Open data (new)**: none of Design, Editing, AI, Agents, Sign-in and payments or TYPO3 fits a public web application about statistics. Description: "Public statistics made readable: maps and tables that name the source and the year of every figure." |
| Tags | **Open data (new)**, **Maps (new)**: none of the 21 existing tags fits. I left out "Open source" because the Atlas does not say that its own code is open. |
| Featured image | The EU map (`atlas-eu-map-38adb63e.webp`) |

Outline, in the order a visitor meets the Atlas:
1. **A map of Europe you can ask questions**: what it is and what one can do, with a link to the Atlas in the first sentence; the languages; the credit to usaciv; "Webconsulting publishes it". *(no picture, like the other posts' first section)*
2. **Start with the Union or with one country**: the start page and its table. *(atlas-start-page)*
3. **The Union, hex by hex**: the projection, hexes, terrain and fog; a city panel; a dash where nothing is published; tooltips in the top bar. *(atlas-eu-vienna)*
4. **Lenses colour the map by one measure**: lenses, the legend as a filter, the address that holds the view, Share. *(atlas-eu-density-lens)*
5. **Country atlases go further down**: Austria at municipality level; Advisors; the Economy dashboard. *(atlas-austria-economy-advisor)*
6. **A city view for every city**: Graz compared with Austria; the arrows; the plaques and the Atlas's own note that they are schematic. *(atlas-graz-city-view)*
7. **Every number says where it comes from**: the Almanac, sources with licence and checksum, the notes on the source data, "The atlas estimates nothing", the dossier. *(atlas-almanac-sources)*
8. **Open the Atlas**: no account needed, the keyboard shortcuts, the three presentation choices worth a look for people who build data sites, the credits, and the link again.

The finished post has about 5,000 characters and a 5-minute read in the list.

## 4. Screenshots

I took them myself from the live Atlas in headless Chromium at 1440×900, with no browser chrome, and saved them as WebP (quality 82). The Atlas is dark by design: a light-scheme request still renders dark. They are stored like those of "Two blog templates", in `packages/site_package/Resources/Private/ContentImages/blog/v14/`, and imported to `fileadmin/blog/v14-blog/` (sys_file 3334–3340).

| File | View | Alternative text (short form) |
|---|---|---|
| `atlas-eu-map-38adb63e.webp` | `/eu/`, notes panel closed (featured) | EU as a hex map in greens and yellows with labelled cities, minimap, lens buttons |
| `atlas-start-page-2a8fc021.webp` | start page | headline "The EU-27 atlas", four summed figures, the country table |
| `atlas-eu-vienna-1818a1a2.webp` | `/eu/#city=AT001C` | central Europe zoomed in, the Vienna panel, a dash for a branch without figures |
| `atlas-eu-density-lens-c346dc3d.webp` | `/eu/#lens=density` | the density lens and its histogram legend |
| `atlas-austria-economy-advisor-51d5f0ed.webp` | `/at/`, Advisors → Economy | GDP by industry next to the map of Austria |
| `atlas-graz-city-view-259bc6c6.webp` | `/at/#city=60101&view=city` | the Graz hexes with plaques and the citizens and workforce report |
| `atlas-almanac-sources-f7531160.webp` | Almanac → Sources, cropped to the dialog (980×680) | Copernicus DEM and ESA WorldCover with licence, use, file, date, size and SHA-256 |

## 5. How the post was made

1. I added the post and the `Open data` category description to `Build/Data/v14-blog/extension-posts.json`. A small script appended them, and the JSON round-trips byte for byte otherwise.
2. I regenerated the payload with the documented command (`ddev exec php …/build-blog-posts-payload.php … --author-email=office@webconsulting.at`). The diff has 348 lines added and 1 changed (`generated`). Nothing else changed: 21 posts, 7 categories, 23 tags, 180 records.
3. I applied **only my records**. A dry run of the full payload shows 3 updates that are already committed but not yet in the database (`17fc5fec` "Blog: the AI Assistant post is history now": tt_content 135469 and 135525, and the featured image of page 2263). I did not want to apply someone else's changes on the side. So I filtered the payload into a temporary file holding the author, the new category and tags, the post and its 8 elements, and ran it as `env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 sitepackage:content:apply` on that file. The result: 12 created, 1 unchanged, 7 files. A second dry run reports **0 changes, 13 unchanged**. I then deleted the temporary file.
4. `cache:flush --group=pages`.

The 3 pending updates in the full payload are still waiting. They will go in with the next full apply of `extension-posts.payload.json`.

**Records created:** pages 10696; tt_content 221260–221267; sys_category 117 "Open data" (pid 70); tx_blog_domain_model_tag 304 "Open data" and 305 "Maps" (pid 70); sys_file 3334–3340 with their references.

## 6. Proof

- **Playwright**: new `Tests/E2E/blog-atlas-post.spec.js`, three tests × two projects (chromium-desktop, chromium-mobile): **6 passed** (3.8 s). It checks:
  - the post answers 200 with exactly one h1 with the title, and at least two plain links to the Atlas;
  - the 7 Atlas pictures are present, every same-origin image loads, and each picture has an alternative text of more than 20 characters;
  - axe (wcag2a/aa, 21aa, 22aa) finds no serious or critical violation, with no console error and no failed asset;
  - there is no horizontal overflow at 390×844;
  - the post is linked on `/14/`, `/14/category/open-data`, `/14/tag/open-data` and `/14/tag/maps`, and is in the RSS feed `/14/?type=200`.
  The December entry also appears in the archive menu.
- **Unit**: new `packages/site_package/Tests/Unit/Blog/V14BlogPostDefinitionsTest.php`: **5 tests, 98 assertions, OK**. It checks that keys and slugs are unique; that every `EXT:site_package` picture exists and has an alternative text; that the payload holds exactly the slugs and section headers of the definitions, which fails if someone edits the JSON and forgets to regenerate; and that the Atlas post links the Atlas in its first and last section.
- **Full unit suite** (`ddev exec vendor/bin/phpunit -c Build/UnitTests.xml`): **461 tests, 3 failures**. All three are `TranslationMemoryFilesTest::testTranslationsKeepMarkupCodeAndLinks` on `Translations/desiderio/{de,hu,zh}.d/developer-tools.json`: the untracked work in progress of the "Developer tools" worker. They are not touched by this package. The other 458 pass.

## 7. Files changed

- `packages/site_package/Build/Data/v14-blog/extension-posts.json` (post and category description added)
- `packages/site_package/Resources/Private/Data/Content/v14-blog/extension-posts.payload.json` (regenerated)
- `packages/site_package/Resources/Private/ContentImages/blog/v14/atlas-*.webp` (7 new)
- `packages/site_package/Tests/Unit/Blog/V14BlogPostDefinitionsTest.php` (new)
- `Tests/E2E/blog-atlas-post.spec.js` (new)
- this report

I made no commit and changed nothing in `lab-update`, which does not reseed the blog.

Proposed CHANGELOG line: "Blog (TYPO3 v14): a post about the European Civilization Atlas, with a new category and tags Open data and Maps; a unit test keeps the blog post definitions and their payload in step."

## 8. Open questions for the owner

1. **Who is it for?** The Atlas does not say (citizens, journalists, schools, clients?). The post describes what it does and names no audience.
2. **How current is it?** The dossier says "Written on 2026-12-03" and the start page says "Built 3 December 2026". The Atlas states no update cycle, so the post makes no claim about one.
3. **The repository.** The Almanac points to "DATA.md in the repository", and its source files link to `gitlab.webconsulting.at/dirnbauer/karpathy-civ-eu`. I did not open it, and I do not know whether it is public. The post links neither the repository nor any statement about the Atlas's own licence. Should it?
4. **How it was built.** Nothing on the pages says which tools or which process made the Atlas, so the post says nothing about it. The post also does not mention TYPO3, because the Atlas does not use or mention it as far as its pages show. Is a post about a non-TYPO3 application right for a blog subtitled "A demo blog running on TYPO3 v14"? I followed the request.
5. **"Live" filter.** The start page has a "Live" filter, and every row I saw was marked LIVE. Are more atlases planned, or out of date? The post does not mention it.
6. **The new category and tags** "Open data" and "Maps". Keep them, or file the post under "TYPO3" (news about the lab)?
7. **The "Civilization" name.** The Atlas calls itself a strategy-game rendering and refers to "Civilization's yields". The post repeats only the Atlas's own title and "drawn like a strategy game". It does not name a game.
