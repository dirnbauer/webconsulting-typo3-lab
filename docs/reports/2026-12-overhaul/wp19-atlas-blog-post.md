# WP19: the Atlas post rewritten for statistics readers and Karpathy readers

2026-12-05. The owner asked for the post about <https://atlas.webconsulting.at/> to be written "für zielgruppe statistik interessierte menschen, und menschen die an arbeiten von karpathy interessiert sind". He also pointed out that the site works. This report replaces nothing in [WP13](wp13-atlas-blog-post.md). It describes the second version, which is live in the local lab and not committed.

**Post:** "European Civilization Atlas: official statistics on the map of Karpathy's usaciv"
**URL:** <https://webconsulting-typo3-lab.ddev.site/14/european-civilization-atlas-official-statistics-on-the-map-of-karpathys-usaciv> (still page 10696; the old address answers 307 to the new one through the redirect TYPO3 created, `sys_redirect` 1089)

## 1. Languages

The post is on the TYPO3 v14 blog (site `14lts`), which has English only, like its other twenty posts; the owner decided it stays there in English and the blog gets no new languages. The German (formal "Sie"), Chinese and Hungarian texts are ready for a site that carries those languages: `packages/site_package/Build/Data/v14-blog/translations/european-civilization-atlas.{de,zh,hu}.json`, in the translation memory format keyed by the English text (25 strings each; a script checked that every translation keeps the tags and links of its English source).

## 2. What changed against the first version

| | WP13 | WP19 |
|---|---|---|
| Readers | none named | people interested in statistics and people who follow Karpathy |
| Title | European Civilization Atlas: Europe's public data on a hex map | European Civilization Atlas: official statistics on the map of Karpathy's usaciv |
| Example | the EU map, then Austria and Graz | the Austrian atlas throughout (projection, lens, sources, four figures, limits) |
| Statistics | scope and sources in general | units, reference dates, classifications (ÖNACE, NUTS 3), counting rules, percentile colour scale, population-weighted means, reconciliation figures, named limits, vintages |
| Karpathy | one sentence, "idea, artwork and interface come from usaciv" | what usaciv is (README), licence, source download, what the Atlas says it took, what differs, how usaciv was reportedly written |
| Pictures | 7 (EU map, start page, Vienna, density lens, Austria economy, Graz city view, Almanac sources) | a featured map of Austria without interface, and 3 section pictures (unemployment lens, Graz panel, reconciliation table) |
| Sections | 8 | 7 |
| Length | 4,892 characters with markup | about 5,430 with markup, 4,450 of text, "4 min read" |

The post is about 1,500 characters longer than the longest product post (Astryx, 3,924). The brief asks for nine kinds of content for two readerships; I cut what I could and kept the post near the first version's length.

## 3. The post

| | |
|---|---|
| Title | European Civilization Atlas: official statistics on the map of Karpathy's usaciv |
| Subtitle | What each colour counts, where the figures come from, and what the Austrian edition takes from usaciv |
| Teaser | The European Civilization Atlas puts official statistics on a hex map built on Andrej Karpathy's usaciv. Here is what it counts, from which sources, and how to check a figure. |
| Meta description | How to read the European Civilization Atlas: units, reference dates and sources of its figures, how it reconciles them, and what it takes from Karpathy's usaciv. |
| Date, author | 2026-12-05 09:00 Vienna, Webconsulting TYPO3 Team (unchanged) |
| Category, tags | Open data; Open data, Maps (unchanged; the category fits statistics and open data, so no new one is proposed) |
| Featured image | `atlas-at-unemployment-map-019dbcc6.webp` |

Titles in the other languages: **DE** "European Civilization Atlas: amtliche Statistik auf der Karte von Karpathys usaciv"; **ZH** "European Civilization Atlas：Karpathy 的 usaciv 地图上的官方统计"; **HU** "European Civilization Atlas: hivatalos statisztika Karpathy usaciv-térképén".

### Order, and why

1. **For two kinds of readers** (no picture): what the Atlas is, then one sentence for each readership, so both recognise themselves before the detail.
2. **How to read a lens** (lens picture): a statistics reader needs the unit, the date and the aggregation before any figure means anything.
3. **Where the numbers come from** (Graz picture): sources and the two counting rules, which explain why Graz shows a regional GDP.
4. **Four figures you can check** (reconciliation picture): concrete numbers with where to find them, after the reader knows how they are made.
5. **What comes from usaciv, and what is new**: the Karpathy part, placed after the data so the differences ("register-based full counts", "no GDP for cities") are already explained.
6. **Limits the dossier names**: corrections and caveats, including the rule that removed estimated GDP.
7. **Links**.

## 4. Every factual sentence and its source

Sources, all read on 2026-12-05 without sending any personal or project detail:
- **[S]** the Atlas start page <https://atlas.webconsulting.at/> as rendered (`?lang=en`) and its `portal-manifest.json`;
- **[A]** the Austrian atlas <https://atlas.webconsulting.at/at/?lang=en>: the Graz panel (`#city=60101`), the unemployment lens and its legend (`#lens=unemployment`), the top bar, the map credit, the help dialog (`js/app/help.js`) and the Almanac texts in `site.config.json`;
- **[D]** the Austrian data dossier <https://atlas.webconsulting.at/at/data.html> (= `/at/DATA.md`, "Written on 2026-12-03");
- **[R]** Karpathy's README in <https://karpathy.ai/usaciv/usaciv-source.zip> (downloaded into the scratchpad, read, not run) and the help dialog of <https://karpathy.ai/usaciv/>;
- **[N]** the headline of The New Stack, <https://thenewstack.io/karpathy-claude-code-map/>: "Andrej Karpathy let Claude Code run for 7 hours. It wrote 45,000 lines of code and skipped a few states."

| § | Sentence (short form) | Source |
|---|---|---|
| 1 | The Atlas draws the 27 EU member states and Switzerland as hex maps from public data | [S] "Explore 27 EU countries and Switzerland using interactive maps drawn from public data" |
| 1 | Each figure names its source and year | [D] "Every figure names its source, its year and its vintage" |
| 1 | usaciv is Karpathy's map of the United States drawn like a strategy game | [R] title "usaciv: the United States as a strategy game, built from real data" |
| 1 | The Atlas is built on it | [A] help: "ATCIV is built on usaciv by Andrej Karpathy (MIT licence)" |
| 2 | MGI / Austria Lambert, 2,635 hexes, 7 km corner to corner | [A] Almanac `mapBuildNote`; [D] "EPSG:31287 … 2.635 Hexagone mit 3,5 km Radius" |
| 2 | A hex belongs to the municipality that covers most of it | [A] `mapBuildNote` |
| 2 | 2,114 municipalities and Vienna districts; 133 cities | [D] "Land und Build" |
| 2 | Austria has 19 lenses | [D] "Lenses / Datenebenen 19" |
| 2 | Unemployment lens: unemployed ÷ labour force, 31 October 2024, register-based AEST | [A] legend text; [D] "Datenebenen" |
| 2 | Population-weighted mean for hexes covering several municipalities | [A] legend text |
| 2 | Colours span the 2nd–98th percentile | [A] legend text |
| 2 | Legend is a histogram; dragging keeps only that range | [A] legend ("Hover or drag the scale to show only that range"), screenshot |
| 3 | 46 sources with 156 files | [D] "Sources / Quellen 46 (156 files)" |
| 3 | The five Statistik Austria sources named | [D] sources 7, 8, 9, 11, 13; [A] `cityView.footer.sources` |
| 3 | For 149 of the files: address, retrieval time, size and SHA-256 | [D] file tables "Datei · Abruf · Bytes · SHA-256"; check "Source files: 149 of 156 files are recorded with URL, retrieval time, size and SHA-256" |
| 3 | Employed by ÖNACE section counted where they live | [A] `cityView.workforce.note`, `yieldsNote` |
| 3 | GDP counted where the work is done; published for 35 NUTS 3 regions, not municipalities | [A] `economy.countingNote`, `cityGdp.note` |
| 3 | Only Vienna (AT130) has its own GDP; Graz shows NUTS 3 region Graz (AT221) | [A] `economy.cityGdpNote`; [D] reconciliation "Cities · GDP of their NUTS 3 region" |
| 3 (picture) | Graz 306,971 people; unemployment 8.2 % vs 6.6 %; pay €42,620; region GDP €27.7 bn (2023), €59,800 per person | [A] Graz panel |
| 4 | Population of Austria 9,215,956 on 1 January 2026 | [D] "Headline figures / Kennzahlen des Landes" |
| 4 | Unemployment rate 6.6 %, AEST 2024; top bar and city panels; Graz 8.2 % | [D] headline figures; [A] top bar and Graz panel |
| 4 | Vienna GDP 2023: €119,962,999,999 (sum of seven groups), €119,963,000,000 (Statistik Austria), €119,962,600,000 (Eurostat AT130); rounding | [D] reconciliation "Vienna against Eurostat's AT130" |
| 4 | Graz region GDP 2023 €27,719,270,000, €59,800 per inhabitant, nama_10r_3gdp | [D] reconciliation "Cities · GDP of their NUTS 3 region"; source 45 |
| 4 | Start page: Austria GDP 2024 €494.1 bn from Eurostat; atlas: 2023 €477.8 bn | [S] country table and footer "Figures: Eurostat"; [D] headline figures €477,836,000,000 (2023); [A] top bar "€478B" |
| 4 (caption) | 34 checks: 24 pass, 3 warn, 0 fail, 7 notes | [D] "Reconciliation and source quality" |
| 5 | README quote "a visualizer (not a game) that draws the real United States like a turn-based strategy map" | [R] README, first paragraph |
| 5 | Static site, JavaScript and Canvas, Python pipeline, 31 sources, 25 km grid, checks | [R] README ("plain ES modules and Canvas 2D", "31 sources in all", "shared 25 km hex grid", "`check` is the gate") |
| 5 | Source code download under MIT | [R] help "Source code: usaciv-source.zip (MIT …)"; README "Credits and terms"; LICENSE |
| 5 | Atlas quote "The map, the artwork and the way it all works come from usaciv; the data, the wording and the German translation are new." | [A] Almanac `about.en` (German: `about.de`, quoted verbatim in the German text) |
| 5 | Ships Karpathy's licence; credits him on each map | [A] `LICENSE-usaciv.txt` (MIT, © 2026 Andrej Karpathy) linked from every atlas page and the start page; map credit "Original concept and usaciv © 2026 Andrej Karpathy · MIT" |
| 5 | Register-based full counts replace the American Community Survey | [A] `citizens.sourceNote` "register-based full counts"; [R] data sources table (ACS 1-year and 5-year) |
| 5 | National projection and 7 km grid replace the American ones | [A] `mapBuildNote`; [R] "Albers equal-area projection", 25 km |
| 5 | Cities get no GDP because none is published | [A] `economy.cityGdpNote`; [D] |
| 5 | Reports say Claude Code wrote usaciv in about 7 hours and 45,000 lines and skipped a few states | [N] headline (attributed as a report, not quoted as Karpathy) |
| 5 | The map covers the lower 48; README lists Alaska and Hawaii as ideas | [R] hero image alt "The lower 48 …"; "Ideas: Alaska and Hawaii insets" |
| 5 | The Atlas does not say which tools built its own code | absence: no mention in [S], [A], [D] (searched for Claude, LLM, model, KI, Codex, GPT) |
| 6 | No error margins | absence: no margin, confidence or standard error in [D] or [A] |
| 6 | Rule of 27 November 2026 removed every estimated GDP; before, city GDP split by municipal jobs | [D] "Data rule" row; checks "No GDP figure is estimated", "Cities with a GDP of their own" |
| 6 | Peuerbach and Vorderweißenbach tables repeat neighbours; employed residents in no sum | [D] source 7 limitations; check "Two municipalities without a published employment table" |
| 6 | Religion from 2001 census, the last that asked | [D] lens "Katholik:innen"; [A] `faithSource` |
| 6 | Vienna districts: jobs by industry from 2011 | [D] "Known limitations of the data" |
| 6 | Unemployment measured on 31 October, between the seasons, ski resorts top | [A] `prosperity.unemploymentChartNote` |
| 6 | "No value was adjusted to pass a check" | [D] reconciliation introduction |
| 6 | Dossier written on 3 December 2026 | [D] first line |

### The four figures and where a reader finds them

| Figure | Where on the site |
|---|---|
| Population of Austria 9,215,956, 1 January 2026 | `/at/data.html`, "Headline figures" |
| Unemployment rate 6.6 %, AEST 2024 (Graz 8.2 %) | `/at/` top bar; Graz city panel ("Unemployment 8.2 % ▲ AT 6.6 %") |
| Vienna GDP 2023 in three versions | `/at/data.html`, "Reconciliation and source quality", row "Vienna against Eurostat's AT130" |
| Graz NUTS 3 region GDP 2023, €27,719,270,000 / €59,800 | Graz city panel ("GDP of the NUTS 3 region Graz (2023) €27.7B"); same dossier table |

### The relationship to Karpathy's project

The post says the Atlas is **built on** usaciv, which is the Atlas's own wording in its help dialog ("built on usaciv by Andrej Karpathy (MIT licence)"). The Almanac and dossier say what that means: "Idee, Gestaltung, Kartengrafik und Oberflächencode stammen aus usaciv"; "The map, the artwork and the way it all works come from usaciv; the data, the wording and the German translation are new." The licence is MIT, © 2026 Andrej Karpathy, shipped as `LICENSE-usaciv.txt`. Karpathy is quoted once, from his own README. Nothing is attributed to his X post: I could not retrieve it (X needs a browser session; the mirrors refused). The Claude Code figures come from The New Stack's headline and are given as a report.

## 5. Screenshots

Made by `img-wp19/atlas-screenshots.mjs` (Playwright, device scale 2; the "Notes on the source data" panel collapsed), converted with `cwebp -q 84 -resize 1440`, stored in `packages/site_package/Resources/Private/ContentImages/blog/v14/` and imported into `fileadmin/blog/v14-blog/`. **Rule: every interface label and city banner is either whole or not in the picture.**

| File | View and crop | Size |
|---|---|---|
| `atlas-at-unemployment-map-019dbcc6.webp` (featured) | `/at/?lang=en#lens=unemployment`, whole 1440×900 window with the top bar, panels, minimap and credit line hidden, zoomed out one step and moved 70 px right | 1440×900, 126 KB |
| `atlas-at-unemployment-lens-c930636d.webp` (section 2) | the same view as a visitor sees it, whole window: top bar, credit line, notes button, legend and lens buttons all whole | 1440×900, 163 KB |
| `atlas-at-graz-panel-9d0be77d.webp` (section 3) | `/at/?lang=en#city=60101`, from the left edge (credit line "Original concept and usaciv © 2026 Andrej Karpathy · MIT" and the notes button whole), 520 px high, ending above the panel's "Districts" heading and the Wolfsberg and Leibnitz banners | 1440×520, 189 KB |
| `atlas-at-reconciliation-5a577eba.webp` (section 4) | `/at/data.html`, English, the reconciliation table ending 12 px below the fifth row, so no row is cut | 1440×763, 119 KB |

**Why the featured picture has no interface.** The blog shows the featured picture with `object-fit: cover`: on the post at 16:10 (1024×640 at 1280 px, 358×224 at 390 px) and in the list and category teasers at 637×466 (aspect 1.37), which keeps only the middle 1,230 of 1,440 CSS pixels. The first version (16:9) lost 72 px on each side on the post, which cut the credit line and the notes button. The new picture is 16:10, so the post shows it whole; for the teasers every city banner lies between x = 140 and 1,250, inside the kept part (checked on a simulated 1.37 crop). The credit line cannot sit inside that part at the top left, so it is left out of this picture; it is whole in the section 2 and section 3 pictures, which the blog shows uncropped (`object-fit: fill`).

**The Atlas has no light theme**: its map and dossier render dark whatever the browser asks for, so all pictures are dark.

Lab checks: `img-wp19/lab-post-{390,1280}-{light,dark}.webp`, `img-wp19/lab-list-{390,1280}-{light,dark}.webp`.

## 6. Gaps for the owner

1. **Languages**: see §1.
2. **Update cycle**: the site states none. The manifest says `"updated": "2026-12-03"`, the dossier "Written on 2026-12-03", the start page "Built 3 December 2026". The post gives only the dossier date.
3. **Repository and the Atlas's own licence**: the dossier and `site.config.json` link `gitlab.webconsulting.at/dirnbauer/karpathy-civ-eu`, which redirects to a sign-in page, so it is not public. `site.config.json` also names `karpathy-civ-template` and `karpathy-civilization`. The site states no licence for its own code or data compilation, only usaciv's MIT. The post links neither.
4. **How the Atlas was built**: the site does not say whether a language model was used, or who applied the "data rule" of 27 November 2026 ("decision D2", `docs/DATA_RULES.md of the template`). The post says only that the Atlas does not name its tools. If the owner wants the post to say how it was built (with which agent, what a person checked), he must say it or publish it on the Atlas first.
5. **Two check counts in one dossier**: "Land und Build" says "16 checks: 13 pass, 2 warn, 0 fail, 1 notes"; the section "Reconciliation and source quality" says "34 checks: 24 pass, 3 warn, 0 fail, 7 notes". The post uses the second, which the screenshot shows.
6. **Files without a stored copy**: 7 of 156 files are cited by URL only, without retrieval time, size or checksum (dossier warning; e.g. the AEST spreadsheet, listed with "— UTC" and `None`). The post therefore says "For 149 of the files it gives the address, retrieval time, size and SHA-256 checksum" (changed after a first apply; the second apply updated tt_content 229411 only).
7. **"Rounded to the million"**: source 45 says Eurostat's NUTS 3 GDP is "auf die Million gerundet", but the Graz figure €27,719,270,000 has ten-thousand precision. The post does not repeat the rounding claim.
8. **Karpathy's announcement**: not retrieved; the post relies on The New Stack's headline. A link to his post on X would be the better source if the owner has it.
9. **Payload and source** (resolved in round 2, see §7): the two edits that existed only in the committed payload are now in the source.

## 7. How it was put on the site

**Round 1** (first apply): a DDEV snapshot `wp19-before-atlas-post`; the slug of page 10696 updated with `expect` on the old slug; the 8 Atlas records applied; the eight WP13 elements tt_content 221260–221267 soft-deleted; tt_content 229407–229413 created; TYPO3 created redirect 1089 from the old path. A text fix ("For 149 of the files …") updated tt_content 229411.

**Round 2** (pictures and payload):
1. The two edits that existed only in the committed payload are now in `extension-posts.json` (bodies taken verbatim from the committed payload):
   - Records List Types, section 5: "TYPO3 v14.3.**7** or newer" → "v14.3.**11** or newer";
   - AI Assistant, section 1: the nr-mcp-agent link `https://github.com/netresearch/t3x-nr-mcp-agent` → `https://github.com/lufox-digital/t3x-nr-mcp-agent`.
2. The Atlas entry points at the four new pictures and has the new featured alternative text (its translations updated in the three files).
3. The payload is regenerated in full with the documented command; nothing is spliced any more. **Proof**: comparing it with the committed payload record by record, the 171 records of the other 20 posts, the author, the categories and the tags are identical (`oo == nn`: True). The whole diff is:

   ```
   git diff HEAD --stat -- …/extension-posts.payload.json
     1 file changed, 46 insertions(+), 105 deletions(-)
   ```
   made of `"generated": "2026-12-05T11:21:55+01:00"` → `"2026-12-05T19:53:37+01:00"` and the 8 records of the Atlas post (page and 7 elements; the first version had 9). Not one line of another post changes.
4. Waited for the 1-minute load: 12.5, 27.7, 18.4, 22.8, 14.5, 15.2, 13.5 at two-minute steps, then 9.45 (about 16 minutes); applied the Atlas records with their author, category and tags: **4 updated (the featured image and three section pictures), 8 unchanged**.
5. The seven WP13 pictures and the three round-1 pictures of this post had no live reference any more (`sys_file_reference`). They were deleted through FAL (`File::delete()`, which removes the file, its `sys_file` row, metadata and processed files): sys_file 3334–3340 and 3375–3377. The seven WP13 files are also removed from `ContentImages/blog/v14/` (they were committed in `11bf599e`; the three round-1 files were never committed). `fileadmin/blog/v14-blog/` is the folder the blog payload imports into, so the seeder owns it.
6. Search after deletion: no file in `packages`, `config`, `Tests`, `Build` or `docs` names them except the WP13 report and this one; in the database no `tt_content` text names them, no live file reference points to a missing file, and no processed file is left for them.
7. `cache:flush --group=pages`.

## 8. Proof

- **Dry runs**: the Atlas records alone: 0 changes, 12 unchanged. **The full `extension-posts.payload.json`: 0 changes, 179 unchanged** (so the three updates WP13 found pending are in the database now as well).
- **Playwright** `Tests/E2E/blog-atlas-post.spec.js`: **6 passed** (chromium-desktop and chromium-mobile): one h1 with the title, two or more plain links to the Atlas, every picture loads with an alternative text of 20+ characters, axe (wcag2a/aa, 21aa, 22aa) without a serious or critical violation in English, no console error, no overflow at 390 px, listed on `/14/`, the category, both tags and the feed.
- **Own check**, post and `/14/` at 390 and 1280 px, light and dark: no horizontal overflow, one h1, headings h1 → h2 without a skipped level, no console error, 3 captions, the four new pictures served (the 1200 w variant at 390 px, the 1440 w original at 1280 px).
- **Links**: the 7 external links of the post answer 200 (checked in round 1; unchanged).
- **Unit suite**: 504 tests, **3 failures, none from this work**: `TranslationMemoryFilesTest::testTranslationsKeepMarkupCodeAndLinks` on `Translations/desiderio/{de,hu,zh}.d/lab-on-request.json`, three untracked files another worker added during this round ("tags differ in: <p>The lab is not offered as a download any more …"). In round 1 the suite passed with 481 tests. `V14BlogPostDefinitionsTest` passes.
- **Translation-gap check** (round 1): no missing translation on the Desiderio site.

## 9. Files

- `packages/site_package/Build/Data/v14-blog/extension-posts.json` (Atlas entry; the two edits carried from the payload)
- `packages/site_package/Resources/Private/Data/Content/v14-blog/extension-posts.payload.json` (regenerated)
- `packages/site_package/Build/Data/v14-blog/translations/european-civilization-atlas.{de,zh,hu}.json` (new)
- `packages/site_package/Resources/Private/ContentImages/blog/v14/atlas-at-*.webp` (4 new); the 7 `atlas-eu-*`, `atlas-start-page-*`, `atlas-austria-*`, `atlas-graz-city-view-*`, `atlas-almanac-*` files deleted
- `Tests/E2E/blog-atlas-post.spec.js` (path, title, picture count)
- this report and `img-wp19/`

Not committed, not pushed, nothing to production. Proposed CHANGELOG line: "Blog (TYPO3 v14): the Atlas post rewritten for readers of statistics and of Karpathy's usaciv; the blog payload generated from its definitions again; the first version's pictures removed."
