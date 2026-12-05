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
| Pictures | 7 (EU map, start page, Vienna, density lens, Austria economy, Graz city view, Almanac sources) | featured: the head of the data dossier (no map); sections: the unemployment lens (the only map, layers reduced, full attribution), the Graz panel alone (no map), the reconciliation table (no map) |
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
| Featured image | `atlas-at-dossier-45133928.webp` (the head of the English data dossier) |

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

## 5. Pictures and their rights (round 3)

Rule applied: nothing is published whose terms do not clearly allow it. A picture may show map geometry only if every geometry in it comes from openly licensed sources that allow commercial use, with the attribution in its caption.

### What the Atlas draws its maps from

Read on 2026-12-05 from the Austrian atlas's `data/sources.json`, its dossier (`/at/DATA.md`, sources 1–46), its `site.config.json`, the EU atlas's `site.config.json` and dossier, the start page, and at each source:

| Layer | Source named by the Atlas | Licence the Atlas states | Checked at the source |
|---|---|---|---|
| Austrian outline, Bundesländer, municipalities (the hexes' ownership) | Statistik Austria, "Gemeindegrenzen, 1. Jänner 2026" (`OGDEXT_GEM_1`) | CC BY 4.0 | data.statistik.gv.at metadata: "Lizenz: Creative Commons Namensnennung 4.0 International"; attribution "Datenquelle: Statistik Austria - data.statistik.gv.at" |
| Outline of neighbouring land, lakes, rivers abroad | Natural Earth 1:10m v5.1.2 | public domain | naturalearthdata.com terms: public domain, "personal, educational, and commercial purposes", "No permission is needed" |
| Rivers in Austria | BMLUK, Gesamtgewässernetz v17 | CC BY 4.0 | as stated (data.gv.at) |
| Relief | Copernicus DEM GLO-90 | "Copernicus-DEM-Lizenz (freie Nutzung mit Quellenangabe)" | licence text (CCM licences PDF, "Licence for the use of the Copernicus WorldDEM™-90"): free, worldwide; reproduction, distribution, communication to the public, adaptation; **no non-commercial restriction**; obligations: the notice "produced using Copernicus WorldDEM™-90 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved", the sentence "The organisations in charge of the Copernicus programme by law or by delegation do not incur any liability for any use of the Copernicus WorldDEM™-90", no impression of official endorsement |
| Land cover (terrain art) | CORINE Land Cover 2018 (Umweltbundesamt) | CC BY 4.0 | as stated |
| Roads, railways | GIP.at (ÖVDAT) | CC BY 4.0 | as stated |
| Power plants, mines, military areas | OpenStreetMap | ODbL 1.0 | as stated |
| Airports, wonders | Austro Control ("©", coordinates cited as facts), UNESCO (CC BY-SA 4.0), Wikidata (CC0), Bundesdenkmalamt (CC BY 4.0), national parks (CC BY 4.0) | as listed | not checked further: switched off in the picture that shows the map |
| **EU map** and the start page's figures | **Eurostat GISCO, NUTS 2024 and Urban Audit 2024 boundaries** | "© EuroGeographics for the administrative boundaries"; the EU atlas's own notice: "EuroGeographics allows their free use for non-commercial purposes with this acknowledgement" | Eurostat GISCO "Administrative units" page: the right is granted "on condition that: the data will not be used for commercial purposes; the source will be acknowledged"; "If you intend to use the data commercially, please contact EuroGeographics" |

**The Austrian atlas names no GISCO or EuroGeographics data**: not in its 46 sources, not in `data/sources.json`, and its `site.config.json` has no `attribution` entry (the EU atlas's has one, which the map shows as a legend line). The data files the Austrian map loads (`world.json`, `states.json`, `lenses.json` and the others) contain neither name.

### Per picture

| Picture | Shows | Geometry in it | Decision |
|---|---|---|---|
| Round 2 featured `atlas-at-unemployment-map-019dbcc6` | the Austrian map, interface hidden | Statistik Austria boundaries, Natural Earth, BMLUK rivers, Copernicus relief, OSM resources, GIP.at roads and rail, wonders, airports | **replaced**: a featured picture has no caption in the list and teasers, so the attributions could not travel with it |
| New featured `atlas-at-dossier-45133928` (1440×900) | the head of the English data dossier: title, the note on sources, the credit line, the table "Country and build" | none | stays; its text is the Atlas's own; padded at the bottom to 16:10 with the page's own background colour |
| Round 2 `atlas-at-unemployment-lens-c930636d` | the lens with every map layer on | as above, with OSM, GIP.at, airports and wonders | **replaced** by the reduced view |
| New `atlas-at-unemployment-lens-8f6e3c7d` (1440×900, section 2) | the lens as a visitor sees it, with **all six map layers (roads, railways, ports and airports, military, wonders, trade routes) and the resources switched off** | Statistik Austria boundaries (CC BY 4.0), Natural Earth (public domain), BMLUK rivers (CC BY 4.0), Copernicus relief (free licence, notice) | stays: every source allows commercial use; the caption carries every attribution, the Copernicus notice and the liability sentence |
| Round 2 `atlas-at-graz-panel-9d0be77d` | Styria and the Graz panel | terrain, rivers, roads, rail, borders, OSM icons | **replaced** |
| New `atlas-at-graz-panel-f103c2da` (1560×1040, section 3) | the Graz panel alone, cut at its own edges, centred on the page background | none | stays |
| `atlas-at-reconciliation-5a577eba` (section 4, unchanged) | the dossier's reconciliation table | none | stays; caption names Statistik Austria and Eurostat |

Every label is whole or out (rule of round 2). The script is `img-wp19/atlas-screenshots.mjs`; its last lines give the padding and conversion commands. The post still shows one view of the map, so the sentence "the map is best seen on the Atlas" was not needed.

### The two new sentences in the post

- "Where the numbers come from": *"The Austrian map is drawn from Statistik Austria's municipal boundaries of 1 January 2026 (CC BY 4.0) and Natural Earth (public domain); the EU map uses Eurostat's GISCO boundaries, © EuroGeographics, free of charge for non-commercial use only."*
- "Limits the dossier names", new item: *"The EU map's boundaries come from EuroGeographics through Eurostat (GISCO) and are licensed for non-commercial use only; the Austrian atlas lists none of them among its sources."*

Both are translated into German (with the official German notice "© EuroGeographics bezüglich der Verwaltungsgrenzen"), Chinese and Hungarian in the translation files, as are the four new captions and alternative texts.

### For the owner: the Atlas itself

Facts, without a recommendation:
- The EU atlas (`/eu/`) draws Eurostat GISCO boundaries (NUTS 2024, Urban Audit 2024). The country atlases other than Austria were not examined in this round. The start page shows "Names and membership: Eurostat GISCO (© EuroGeographics for the administrative boundaries)".
- Eurostat grants the right to use GISCO administrative-unit data "on condition that the data will not be used for commercial purposes" and the source is acknowledged in the map's legend and on the publication's introductory page with "© EuroGeographics for the administrative boundaries" (in the publication's language). For commercial use it refers to EuroGeographics' licence agreements.
- The EU atlas shows the acknowledgement on its map and says in its notice that the use is free "for non-commercial purposes". The Impressum names webconsulting business services gmbh as media owner. Whether the Atlas as a company's public site counts as non-commercial is not something its pages settle.
- Options that exist: (1) keep GISCO boundaries with the acknowledgement and rely on a non-commercial character; (2) replace them with openly licensed boundaries, e.g. Natural Earth (public domain) for countries, or national open boundaries such as Statistik Austria's (CC BY 4.0) where a country publishes them; (3) ask EuroGeographics for a licence for commercial use. Each changes something different: (2) changes the geometry and possibly the NUTS 3 alignment the EU map relies on; (3) depends on EuroGeographics' terms, which this round did not read.
- The Austrian atlas does not use GISCO boundaries; its boundary sources allow commercial use with attribution. Its map shows no attribution line for them (its `site.config.json` has no `attribution`); the share image's credit names "Statistik Austria, Copernicus, BMLUK, Natural Earth".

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

**Round 3** (rights, after the owner's commit `a13e4cb8`):
1. New pictures (§5), new captions and alternative texts, the two new sentences; translations updated in the three files (25 strings each; tags and links checked against the English).
2. Payload regenerated from the source; the 171 records of the other posts are identical to `a13e4cb8` (`git diff --stat`: 1 file, 11 insertions, 11 deletions, all in the Atlas records and the `generated` line).
3. Load before the apply, in two-minute steps for twenty minutes: 16.1, 34.5, 37.6, 20.9, 17.9, 25.0, 17.7, 13.3, 18.5, 19.1; it never fell to 12. I applied after the twenty minutes at 13.2, since the brief limited the wait and the run is five record updates: **5 updated (featured image, the three section pictures, two bodies), 7 unchanged**.
4. The three replaced round-2 pictures deleted through FAL (sys_file 3378, 3380, 3381) and from `ContentImages/blog/v14/`. No live file reference points to a missing file; no file in the repository names them except this report.
5. `cache:flush --group=pages`.

## 8. Proof (round 3)

- **Dry run of the full `extension-posts.payload.json`: 0 changes, 179 unchanged.**
- **Playwright** `Tests/E2E/blog-atlas-post.spec.js`: **8 passed**. New test "the Atlas post's pictures carry their sources and licences": the four pictures are the new ones, none of the earlier versions is left, three captions each name Statistik Austria and the screenshot date, the lens caption carries "CC BY 4.0", "Natural Earth (public domain)", the Copernicus notice, the liability sentence and the usaciv credit, and the two new sentences are on the page. The other tests as before (one h1, Atlas links, pictures load with alternative texts, axe without serious or critical violations, no console error, no overflow at 390 px, listings and feed).
- **Own check**, post and `/14/` at 390 and 1280 px, light and dark: no overflow, one h1, headings in order, no console error, 3 captions; the list teaser shows the dossier picture with every label whole (`img-wp19/lab-list-1280-light.webp`).
- **Unit suite: OK, 527 tests, 57,629 assertions** (the three failures of round 2 in another worker's files are gone).

### Earlier rounds

- Round 1 and 2 checks as reported there: the 7 external links answered 200; the translation-gap check on the Desiderio site found no missing translation.

## 8a. Round 4: CC BY 4.0 credits

After `e71af7b2`, the licence review (`wp18-licences.md`, round 3, item 5) asked for the CC BY 4.0 elements: the source's own attribution, a link to the licence, a note that the data was changed.
- **Captions**, two sentences each: what the picture shows and that it is a cropped screenshot of a dated page; then "Datenquelle: Statistik Austria – data.statistik.gv.at" with the licence, for the lens also "river network: BMLUK – data.gv.at, CC BY 4.0, redrawn by the Atlas", Natural Earth and Copernicus by name, and "full credits and licences under Links".
- **Links section**, new paragraph "Picture credits" and list: Statistik Austria (licence link to creativecommons.org/licenses/by/4.0/, "Changed: the Atlas aggregates the municipalities to hexagons"), BMLUK (dataset link, licence link, "Changed: the Atlas draws rivers with catchments of 500 km² or more on its hex map", from the Almanac's `riversNote`), Eurostat, Natural Earth, the full Copernicus notice and liability sentence, usaciv (MIT). Alternative texts carry no credits.
- German, Chinese and Hungarian in the three translation files; Statistik Austria's attribution stays in its own German wording in every language.
- Playwright: the credits test checks the attribution line, licence, "cropped", date and the pointer in each caption, the two licence links and the dataset link, and every credit line under Links.
- Load before the apply (two-minute steps): 19.7, 17.2, 10.5, applied at 9.9: 4 updated (the Links body and the three captions), 8 unchanged. Dry run of the full payload: 179 unchanged; the other posts' records identical to `e71af7b2`. Page checks as in §8; 8 Playwright tests passed; unit suite OK, 527 tests. The two new links answer 200.

## 9. Files

- `packages/site_package/Build/Data/v14-blog/extension-posts.json` (Atlas entry; the two edits carried from the payload)
- `packages/site_package/Resources/Private/Data/Content/v14-blog/extension-posts.payload.json` (regenerated)
- `packages/site_package/Build/Data/v14-blog/translations/european-civilization-atlas.{de,zh,hu}.json` (new)
- `packages/site_package/Resources/Private/ContentImages/blog/v14/`: `atlas-at-dossier-45133928.webp`, `atlas-at-unemployment-lens-8f6e3c7d.webp`, `atlas-at-graz-panel-f103c2da.webp` new; `atlas-at-reconciliation-5a577eba.webp` kept; `atlas-at-unemployment-map-019dbcc6`, `atlas-at-unemployment-lens-c930636d`, `atlas-at-graz-panel-9d0be77d` deleted
- `Tests/E2E/blog-atlas-post.spec.js` (path, title, picture count; round 3: the licence test)
- this report and `img-wp19/`

Not committed, not pushed, nothing to production. Proposed CHANGELOG line: "Blog (TYPO3 v14): the Atlas post rewritten for readers of statistics and of Karpathy's usaciv; the blog payload generated from its definitions again; the first version's pictures removed."
