# Film remake: plan and narration texts

Written 2026-12-05 by the planning thread (Fable 5.2). **Nothing is generated yet.** Kurt approved new narration
through fal.ai for the 16 audited films on the condition that he sees the texts first
(`2026-12-04-installation-overhaul-concept.md`, section 14, points 1 and 6). This document is that step: what
changes in every film, how the films are produced, what it costs in paid calls, and the text of every film.

Basis: the audit of 2026-12-04 (`docs/reports/2026-12-overhaul/wp7-film-audit.md`), its blind test after
knowledge-base article 6547 and its review loop after 6721.

## 1. What the audit found, in six lines

1. The benefit comes late. Every film opens with 1.5 s of silent start card and a hook card that states a problem;
   the product's benefit is first said at 7 to 10 s.
2. The skill films show the question and never the answer. Every tester's first complaint: "the prompt is typed,
   the answer never appears." Five of twelve never leave a dark stage.
3. The two hub films (`ai`, `lab-overview`) list instead of promising. Both were graded vague: no single outcome,
   no audience.
4. Films are long. `redaktion` runs 139 s, seven skill films run 92 to 100 s. The plan of 2026-11-08 said "about a
   minute".
5. Small text is unreadable, and the label box covers the evidence the voice points at in eight films.
6. Every film ends on 3 to 4.7 s of still, silent end card. Three films peak above −1 dBTP.

The hard cuts from a dark stage to a white page (27 of them) are already gone: the veil of 2026-12-04.

## 2. What changes in every film

| # | Rule | In practice |
|---|---|---|
| R1 | **The promise first.** | The voice starts at 0.3 s. The first sentence says what the viewer gets and who it is for. No silent start card. The title stands over the film's strongest real picture, not on an empty stage. |
| R2 | **Every beat shows a result.** | A beat is: what you ask (typed, short), then what you get, large enough to read. The result is real output of a real run. A beat without a result is cut. |
| R3 | **One job per film.** | A skill film tells one job its group does from start to finish; the skills are its steps. It is no longer four separate descriptions. |
| R4 | **Shorter.** | Skill films at most 75 s, the hub films at most 60 s, `redaktion` at most 90 s. The cap is written into each film's spec, and the render fails above it. |
| R5 | **Readable.** | Chapter label and window titles 1.5 times their size, at 4.5:1 or better. Labels keep away from the evidence. Screens are in English, like the voice. Captions stay selectable tracks (en, de, zh, hu), not burned in. |
| R6 | **A close that moves.** | At most 4 s. The voice says where to get it while the install line types. No silent hold. |
| R7 | **Sound.** | The same voice as before (ElevenLabs "George" through fal.ai). −16 LUFS, true peak at most −1.5 dBTP, measured after AAC encoding. |
| R8 | **The agent, not one client.** | The voice says "your coding agent". The title card names Claude Code, Codex, Cursor and Gemini. A terminal shows the client the run really used. |

**Real-demo rule, unchanged and now enforced for every beat:** nothing on screen is invented. A terminal shows what
a real run printed; a number in the narration is the number of that run. In the texts below a number in square
brackets, like [56], is today's value from the existing footage and is replaced by the value of the new run before
the voice is generated. If a run does not produce what a line says, the line changes, and Kurt sees the change
before any take is made.

## 3. How the films are produced

1. **Texts** (this document). Kurt approves or edits.
2. **Runs and footage** (Opus workers, one film at a time, the planning thread reviews each). Every beat's real run
   is recorded; stills and clips are captured with the pipeline's capture scripts so a lost cache can never blank a
   film again. Where a run's result differs from a line, the line is corrected (step 1 again for that line only).
3. **Design in `film.html`** (planning thread): the new opening (R1), the ask-and-answer beat (R2), the larger
   labels (R5), the close (R6). One change for all films, checked on stills before anything is voiced.
4. **Voice and music** (paid, with Kurt's key through the secure input). One take per line, checked by Whisper
   against its text. See the volume below.
5. **Captions.** English from the narration; German, Chinese and Hungarian from the translation memories in
   `site_package`, which get the new lines.
6. **Render, check, seed.** Per film: the blind test of 6547 again (a fresh model sees frames and transcript only
   and must name product, audience and benefit), the review loop of 6721 (brightness, dead beats, peaks, length),
   then `sitepackage:films:seed`. A film that is graded vague or fails is not seeded.
7. **Record.** Each film's `Build/Film/reviews/<id>.md` gets the entry; the films are committed as their own
   commits.

Order: the four films with the most viewers first (`lab-overview`, `ai`, `agentic-skills`, `redaktion`), then the
twelve skill films, the cheapest runs first.

### Paid calls (fal.ai)

| What | Volume | Note |
|---|---|---|
| Narration takes | 100 lines, about 1,700 words (about 9,800 characters) | Today's 16 films have 171 lines and about 14,000 characters. Plus retakes; from experience one line in ten. |
| Transcription check | one Whisper call per take | as in the existing pipeline |
| Music beds | 2 beds ("focus", "calm"), 2 takes each | **Not part of the approval so far.** The music cache was lost with the narration cache; without new beds the films have no music. |

No price is stated here: fal.ai's prices were not looked up. Kurt gives the key through the secure input when
step 4 starts; it is used for these calls only and is not stored in a repository.

### What the runs need, beyond the lab

| Need | For | Open |
|---|---|---|
| Typewright 3 on this Mac, set to English, connected to the lab | `redaktion` (the screens are German under an English voice) | Is the app installed here, and may it be used for captures? Otherwise: the existing German screens, new framing. |
| A small TYPO3 v13 site in its own DDEV project (the Introduction Package), outside the lab | `skills-proven-site-upgrade`, `skills-upgrade-planning` | The earlier footage came from "fakeshop", which is not on this machine. A new scratch project `~/projects/film-upgrade-demo` would be created and deleted afterwards. |
| An extension with deprecated code | `skills-code-migration` | powermail_cond at an old public commit, as in the earlier footage. |
| A real release to prepare | `skills-release-open-source` | Form Studio 0.1.0 (`webcon_forms`): its release preparation, its documentation and its supply-chain check become the film's material. Nothing is published by the run. |
| Chrome with WebMCP | `skills-search-seo-agents`, last beat | If the browser on this machine cannot do it, the beat shows the generated tool definitions and the form instead of a live agent, and the line changes. |

Nothing is pushed, published or sent to TYPO3's Gerrit by any run. The Core-contribution beat shows the prepared
patch and the checks, not a submission.

## 4. The texts

Each table is one film: the picture of a beat and what the voice says. Spelling is as on the caption; the
pronunciation spellings the voice needs ("typo three", "M C P") are added in the spec, as today.

### 4.1 `lab-overview` (page /resources), at most 60 s

Purpose: one TYPO3 v14 installation lets agencies and their clients see and try everything webconsulting builds.
For: agencies and their clients.

**Final after the films F6 of 2026-12-05** (`films/remake/lab-overview.mjs`, report `films-f6-hub-films.md`; voice
recorded by the planning thread). Audience line: "One installation for agencies and their clients to click through."

| # | Picture | Voice |
|---|---|---|
| 1 | The live start page, the title over it | Everything webconsulting builds for TYPO3 version 14 runs in one installation. Agencies and their clients can click through all of it. |
| 2 | Desiderio's themes; the Visual Editor with the start page's headline selected; Solr's suggestions; Powermail Studio's form list ("Powermail forms") | Website tools: 244 content elements in 15 themes, editing on the page, search and forms. |
| 3 | The AI chat's "Approval required" card, the skills hub's twelve groups, the MCP server's tools | AI tools, with a person approving every change: a chat for editors, skills for coding agents, and safe access for agents from outside. |
| 4 | T3 Ops; the English product pages of Ledger and MedAtlas; CapexOne Plus | Four products we build and run: T3 Ops for the fleet, Ledger for the books, MedAtlas for medicine shortages, CapexOne Plus for capital projects. |
| 5 | The template gallery, three templates opened | Ten website templates, each one a live site you can open. |
| 6 | The strategy page, with its headline | And our strategy for a web where agents are visitors too. |
| 7 | The close: the lab's address typing, no prompt sign | Click through the lab, or ask us for a demonstration. |

Changed against the plan: no download is offered any more (installer and database download removed from
production on 2026-12-05), so lines 1 and 7 and the audience line drop it; Ledger and MedAtlas have no English
interface, so their English product pages stand in.

### 4.2 `ai` (page /ai), at most 60 s

Purpose: with the lab's AI tools a TYPO3 team lets AI write, review and act on the site, and a person approves
every change. For: TYPO3 teams (editors, developers, operators).

**Final after the films F6 of 2026-12-05** (`films/remake/ai.mjs`, report `films-f6-hub-films.md`).

| # | Picture | Voice |
|---|---|---|
| 1 | The AI chat's "Approval required" card (a real request), the title over it | AI can write for your TYPO3 site, review it and act on it. In this lab a person approves every change. |
| 2 | The chat's restatement of the page it proposes; the "Create new page as draft" button | For editors: the AI chat proposes a page and waits. Nothing is saved until someone approves it. |
| 3 | Skillflow's report of a review on a workspace draft; Skillspector's findings on one skill | Skillflow runs review skills on a draft before it is published, and Skillspector checks each skill before it may run. |
| 4 | The skills hub's twelve groups; one skill's result in a terminal (the Extension Scanner) | For developers: 61 agentic skills teach coding agents how TYPO3 work is done. |
| 5 | The MCP server's tools (69), the Abilities registry, llms.txt | For agents from outside: the MCP server and the Abilities registry open TYPO3 within rules you set, and llms.txt tells them what the site holds. |
| 6 | The /ai/ hub with its badge "11 AI tools" | Eleven tools, one rule: people stay in charge. |
| 7 | The close: the lab's /ai/ address typing, no prompt sign | Try them in the lab, or ask us for a demonstration. |

Changed against the plan: line 6 split into its own beat over the real "11 AI tools" page (a row of labels would
be a made picture) and a close without download, since the download left production on 2026-12-05.

### 4.3 `agentic-skills` (page /ai/agentic-skills), at most 65 s

Purpose: typo3-skills lets developers who work with a coding agent have it do whole TYPO3 v14 jobs the way
experienced TYPO3 developers do them. For: TYPO3 developers who use a coding agent.

**Final after the films F6 of 2026-12-05** (`films/remake/agentic-skills.mjs`, report `films-f6-hub-films.md`).

| # | Picture | Voice |
|---|---|---|
| 1 | The hub page's first screen ("Skills that teach your coding agent TYPO3 v14"), the title over it | Your coding agent knows TYPO3 in general. typo3-skills teaches it how experienced TYPO3 developers do the work. |
| 2 | The install script's real run into a scratch project, no "project root" warning; the four clients | 61 open-source skills in twelve groups, for Claude Code, Codex, Cursor and Gemini. One clone, one install script. |
| 3 | Three results: the upgrade's final comparison, an accessibility finding with its template, a release's checks before the tag | Each skill is a whole job: an upgrade checked screen by screen against the old site, an accessibility scan that names the template, a release checked before the tag. |
| 4 | The Dev Companion diagram on the hub; the community section | They build on the TYPO3 Dev Companion's version-aware knowledge, and on what the community teaches at MTUG and TYPO3camp München. |
| 5 | The finder: "upgrade" typed, a group chosen, the install line copied | Find a skill in seconds: search, filter by group, copy the install line. |
| 6 | The close: the clone line typing | Open source. Clone the skills, and help us improve them. |

Changed against the plan: line 3, because the real runs show 360 accepted differences (not "no difference") and a
release with what still blocks it (not "ready for TER"); the close is the skill films' shared sentence.

### 4.4 `redaktion` (Typewright, page /redaktion), at most 90 s

Purpose: Typewright lets TYPO3 editors write, translate and prepare pages, news and media in a Mac app while TYPO3
keeps publishing under review. For: editors and content teams on TYPO3 sites. The header changes from "in fifteen
features" to "in 90 seconds".

**Final after the films F6 of 2026-12-05, round 2** (`films/remake/redaktion.mjs`, report `films-f6-hub-films.md`).
The app's pictures are the existing captures of version 2.4.0 with its German interface (`typewright-fNN`); our
labels carry the English meaning, and the film says the interface is German.

| # | Picture | Voice |
|---|---|---|
| 1 | The lab's English product page, the title over it | Typewright is a Mac app for TYPO3 editors. Write, translate and prepare whole pages, and TYPO3 still decides what goes live. |
| 2 | f01: the page tree and a page with its elements as cards ("Typewright 2.4.0, German interface") | It shows your pages the way TYPO3 builds them: the page tree, and each element as a card. |
| 3 | f03: TYPO3's element wizard with the site's groups | New elements come from TYPO3's own wizard, in the groups your site defines. |
| 4 | f07: an element's form, a heading being typed, the rich-text field | Every field TYPO3 defines is there, and you type straight into it. |
| 5 | f14: a heading translated into German in the same form | Translations are written in the same form, field by field. |
| 6 | f11: the media library, folders and files | The media library shows the folders and files TYPO3 already has. |
| 7 | f10: a news article; f09: its images and its video | News articles get their text, images and videos in one window. |
| 8 | f15: the app's review page, 33 changes waiting; TYPO3's workspace module with changes waiting | Before anything goes live, every change waits for review, and TYPO3 publishes it. |
| 9 | The close: the product page's address typing, no prompt sign | Typewright, by webconsulting. Ask us for a demonstration. |

Changed against the plan: no English interface exists, and the 1920 px captures' interface text (tab counts, save
bar, link dialog, alternative-text fields: 12 to 22 px) does not reach 24 px at any crop, so the lines about those
were changed to what the pictures show, and the line about drafts and the save bar was dropped.

### 4.5 `skills-accessibility`, at most 75 s

Purpose: three skills let TYPO3 developers find WCAG 2.2 AA barriers, trace each one to its Fluid template and fix
the markup at the source. For: developers who build sitepackage frontends.

**Final after the runs of 2026-12-05** (`films-f1-skill-runs.md`, round 2; built in `films/remake/skills-accessibility.mjs`, report `films-f3-assembly.md`).

Beat 5's ask is the assembly's (the runs' table had none; R2 needs one; the manifest's wording), and the statement line moved out of the close because it does not fit 4 s: the planning thread confirms both.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The focus ring after the fix, the title over it | An accessibility report is useful when every finding names the template that causes it. Three skills get your coding agent there. |
| 2 | Which template causes each finding? | The report: 4 pages, 38 states, 0 axe violations, 127 template findings with file and line | The scan runs Playwright and axe-core on real pages and checks every template by file and line. |
| 3 | Fix the missing focus styles. | Focus before and after on the image button; the CSS diff; 0 → 5.2:1 | The fix happens at the source: a clipped focus ring on image buttons now shows at five to one. |
| 4 | What can only a person check? | The report's human-review checklist | And it lists what only a person can verify: alt texts, the keyboard, a screen reader. |
| 5 | Draft the accessibility statement. | The drafted statement (German) | WCAG 2.2 AA, traced to the source, with a statement drafted in German for this site. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.6 `skills-code-migration`, at most 75 s

**Final after the runs of 2026-12-05, round 3** (new subject; `films/remake/skills-code-migration.mjs`,
`docs/reports/2026-12-overhaul/films-f4-assembly.md`, round 3). The run: `in2code/instagram` 13.0.1 (newest release
TYPO3 ^12.4 || ^13.4) migrated with the skills as they will be released and installed on TYPO3 14.3.12.

Purpose: four skills let TYPO3 developers have a coding agent migrate an extension to v14 in steps they can
review, until it runs. For: extension developers and agencies.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The migrated plugin in the page module of TYPO3 14.3.12, the title over it | An extension written for TYPO3 13 runs on 14.3: your coding agent migrates it in steps you can review. |
| 2 | What breaks if we move this to TYPO3 14? | The Extension Scanner of 14.3.12: 10 strong, 4 weak, 1 marked false positive | First the Extension Scanner of version 14: ten breaking changes, and one false alarm it marks as such. |
| 3 | Fix the deprecated PHP calls in Classes. | Rector's diff (`GeneralUtility::_GET()` → the request); 21 files, then 1, then "Rector is done!" | Rector fixes deprecated PHP: dry run, read the diff, apply, and run again until it reports nothing left. |
| 4 | Rector left the FlexForm alone. | Fractor's FlexForm diff (`required`, `type number`); the plugin's form in 14.3 with required fields and a number slider | Fractor does the same for what Rector does not read: here the FlexForm, with required fields and a number field. |
| 5 | Make this extension work with TYPO3 14. | The hand fix (preview renderer, FlexForm via `registerPlugin()`); the scanner: 0 strong; the plugin's preview in the page module | What no tool does, the agent fixes by hand: the page-module preview. Nothing strong is left, and the plugin runs on 14.3. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.7 `skills-content-modelling`, at most 75 s

Purpose: four skills let TYPO3 developers have a coding agent define content types, write records through the
DataHandler, fix translations and tag news without breaking a relation. For: developers and integrators.

**Final after the runs of 2026-12-05** (`films-f1-skill-runs.md`, round 2; built in `films/remake/skills-content-modelling.mjs`, report `films-f3-assembly.md`).

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The saved teaser in the page module, the title over it | New content types, imported records and translations, and not one broken relation: four skills for the data side of TYPO3 version 14. |
| 2 | A teaser: headline, image and link. | The config file; the element in the wizard; filled in and saved | Ask for a teaser element. The agent defines it in one config file, and it is in the editor's wizard at once. |
| 3 | Build a page tree from this spreadsheet. | 490 rows → 576 pages, 0 errors; the page tree; 0 stale page references | 576 pages from a spreadsheet go through the DataHandler, so the reference index and the page tree stay right. |
| 4 | Editors see raw field names. | The form before and after; the XLIFF 2.0 diff; 0 duplicate ids | It fixes labels and XLIFF files: real labels instead of field names, and no duplicate ids. |
| 5 | Tag our news archive. | 55 tags; 1,251 of 1,255 news tagged; the tags on a record | And it tags a news archive too large to tag by hand: 1,251 of 1,255 articles. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.8 `skills-design-system`, at most 75 s

Purpose: four skills let frontend developers have a coding agent turn a shadcn/ui design system into TYPO3 content
elements, a style-guide page, a Vite build and v14-style icons. For: frontend developers.

**Final after the runs of 2026-12-05** (`films-f1-skill-runs.md`, round 2; built in `films/remake/skills-design-system.mjs`, report `films-f3-assembly.md`).

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The generated style guide, the title over it | A design system only helps when it reaches the content elements. These four skills take it there. |
| 2 | Do our elements use hard-coded colours? | The fixed audit: 244 elements, 0 colour literals; the page going dark | All 244 elements run on semantic tokens, not one raw colour. Switch the preset or go dark: every element follows. |
| 3 | Build a style guide for this site. | The page; design.md, tokens.json, the one-page PDF; the token audit | The agent builds a living style-guide page in your site, with design.md, tokens.json and a one-page PDF. |
| 4 | Set up the frontend build. | The Vite build's output; the page loading the built files | It sets up Vite for the sitepackage, because TYPO3 version 14 no longer bundles frontend assets itself. |
| 5 | Our extension icon ignores dark mode. | The site package icon before and after, light and dark; the check FAIL → PASS | And it redraws extension icons in the version 14 line style, visible in light and in dark mode. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.9 `skills-editor-experience`, at most 75 s

Purpose: four skills let integrators have a coding agent set up on-page editing, workspaces, record views and
CKEditor 5, so editors work on the page instead of in forms. For: integrators.

**Final after the runs of 2026-12-05** (`films-f1-skill-runs.md`, round 2; built in `films/remake/skills-editor-experience.mjs`, report `films-f3-assembly.md`).

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The headline typed on the page in the Visual Editor, the title over it | Editors want to click into the page and type. Four skills let your coding agent set that up in TYPO3 version 14. |
| 2 | Editors want to type on the page. | The template's change; click, type, save; the record updated | Templates are prepared for the Visual Editor: click the headline, type, save. The record is updated. |
| 3 | Prepare content for a launch date. | A workspace: changed, ready to publish, published at the launch date | Content is prepared in a workspace, reviewed, and published on its launch date. |
| 4 | The Records module is a plain table. | Grid (with teaser text), Timeline and Teaser views; the TSconfig (Records List Types 2.0.4, fixed skill) | Records appear as cards, a timeline or teasers, set in TSconfig, with nothing in the core patched. |
| 5 | Add a timestamp button to the editor. | The preset; the button in the editor; saved | And the rich-text editor gets its own preset and plugins: here a button that inserts the time. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.10 `skills-proven-site-upgrade`, at most 75 s

**Final after the runs of 2026-12-05** (`docs/reports/2026-12-overhaul/films-f2-skill-runs.md`, 9.7; assembled in `films/remake/skills-proven-site-upgrade.mjs`, `docs/reports/2026-12-overhaul/films-f4-assembly.md`).

Purpose: four skills let agencies have a coding agent upgrade a v12 or v13 site to 14.3 in DDEV and prove, against
a sealed baseline, that visitors see no difference that nobody accepted. For: agencies that run upgrades.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The upgraded home page on 14.3.12, the title over it | An upgrade is done when nothing changed that nobody accepted. Four skills let your coding agent prove it. |
| 2 | Start the discovery for our site update. | The preflight (runtime, database, files, URLs); node intake closed, the graph offering seven nodes | First a read-only preflight: repository, runtime, database, files, extensions and risks. |
| 3 | Capture the site before we touch it. | The home page on 13.4.40 in Baseline A; determinism proven over 360 captures; sealed, 961 files | Then the untouched site is shot twice until both match, then sealed as the baseline. |
| 4 | Update this project to 14.3 in DDEV. | Loop 140: iteration 1 rolled back, extension:setup failing on a 13.4 database, the frontend 500, iteration 3 every check 200 | The agent upgrades the site from version 12 or 13 to 14.3 in DDEV, step by step. |
| 5 | Is it done? | The footer before and after (accepted as Bootstrap Package 16); compare-all: 360 declared, loop gate green | At the end it compares every page with the baseline: three hundred and sixty screenshots, nothing unexplained. |
| 6 | | The clone line typing | It never refreshes the baseline to make a difference disappear. Open source: clone the skills. |

### 4.11 `skills-release-open-source`, at most 75 s

**Final after the runs of 2026-12-05** (`docs/reports/2026-12-overhaul/films-f2-skill-runs.md`, 9.7; assembled in `films/remake/skills-release-open-source.mjs`, `docs/reports/2026-12-overhaul/films-f4-assembly.md`).

Purpose: four skills let extension authors have a coding agent prepare a first release, docs.typo3.org
documentation, Core patches and a supply-chain check. For: extension authors. Material: Powermail Studio 0.1.0 as
the run prepared it in its scratch clone.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The rendered manual (Site settings), the title over it | Shipping an extension takes more than code. Four skills let your coding agent prepare the release, the documentation and the supply chain. |
| 2 | Prepare the first public release. | Version 0.1.0 in composer.json and CHANGELOG, 12 German labels missing; Composer: powermail ^14.3 not on Packagist | It prepares the first release: version strings, labels, the checks before the tag, and what still blocks it. |
| 3 | Write the documentation. | The manual's start page; guides.xml; validation 0 warnings, rendered | It writes documentation that renders on docs.typo3.org, and generates guides.xml instead of typing it. |
| 4 | I found a bug in the Core. | The test failing without the fix, passing with it; the patch with its Change-Id | It knows the way into the TYPO3 Core: failing test, patch, Change-Id. |
| 5 | Is our build safe? | The checklist, 0 before and 11 after; 13 of 13 actions pinned to a SHA | And it checks the supply chain: pinned actions, build provenance, quality gates. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.12 `skills-search-seo-agents`, at most 75 s

Purpose: four skills let developers have a coding agent make a TYPO3 site findable by search engines, by its own
Solr search and by browser agents. For: developers.

**Final after the runs of 2026-12-05** (`films-f1-skill-runs.md`, round 2; built in `films/remake/skills-search-seo-agents.mjs`, report `films-f3-assembly.md`).

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | A lab blog article, the title over it | A site has to be found three ways now: by search engines, by its own search and by AI agents. Four skills cover all three. |
| 2 | Check our language versions for Google. | The lab blog in English and German; canonical and hreflang with the real address; the sitemap | For search engines: sitemaps, canonical URLs, hreflang and meta tags, starting where the symptom shows. |
| 3 | Add structured data to the news pages. | The record, its JSON-LD, the schema check: 1 error, fixed, 0 | Structured data is built from the records that render the page. The schema check found one error; now none. |
| 4 | Why does the search miss new pages? | The queue after the reseed: 13 pages never indexed (12 of a site with Solr off); the workers' last runs | For your own search: Apache Solr, from indexing and facets to finding why a queue is stuck. |
| 5 | Let agents use our contact form. | The tool definition in Chrome; the form filled, consent empty, nothing sent | For agents: forms become typed WebMCP tools. Chrome runs the tool and fills the form; a person sends it. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.13 `skills-security-operations`, at most 75 s

Purpose: four skills let administrators have a coding agent harden an installation, set editor rights, plan
Scheduler jobs and score the project against a standard. For: administrators and operators.

**Final after the runs of 2026-12-05** (`films-f1-skill-runs.md`, round 2; built in `films/remake/skills-security-operations.mjs`, report `films-f3-assembly.md`).

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The rights audit's findings, the title over it | Editors with exactly the rights they need, on an installation that is hardened and runs the right jobs: four skills for operators. |
| 2 | Harden this installation before go-live. | The check before (6 of 13 fail), after (0 of 13); a query with bound values | The agent hardens TYPO3 version 14: trusted hosts, two-factor sign-in, a content security policy, queries with bound values. |
| 3 | Audit our editor groups. | The audit of the lab: 3 groups, 0 leaves, 56 findings | It audits editor groups and rights. Our own lab fails: three groups, no leaves, 56 findings. |
| 4 | Which Scheduler jobs are we missing? | The task list: 8 late, 7 ungrouped, 3 baseline tasks missing | It finds Scheduler jobs that are missing, late or ungrouped: in our lab, eight late and seven without a group. |
| 5 | Score this project. | The fixed skill: the DDEV lab not applicable; a Compose scratch site 85 % | And it scores a project against a gold standard: our DDEV lab is out of scope, a Docker Compose site reaches 85 percent. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

Capture note: the film's current still of the Users module (49–57 s) shows "Landing Pages" and "Content
Workspace" in the module menu. nr-landingpage left the lab on 2026-12-05, so this picture, like every backend
picture of the remake, is captured anew.

### 4.14 `skills-testing-quality`, at most 75 s

**Final after the runs of 2026-12-05** (`docs/reports/2026-12-overhaul/films-f2-skill-runs.md`, 9.7; assembled in `films/remake/skills-testing-quality.mjs`, `docs/reports/2026-12-overhaul/films-f4-assembly.md`). Ask 2 shortened by F4 to fit the 43-character limit; to be approved.

Purpose: four skills let extension developers have a coding agent turn each bug into a failing test, build
Playwright journeys, check conformance and simplify code without changing behaviour. For: extension developers.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The fixed module: the filter kept after coming back, the title over it | A bug that comes back should have been a test the first time. Four skills make your coding agent work that way. |
| 2 | The filter forgets its value on return. | Playwright's report: Expected "elements", Received ""; the fix; the report green | A reported bug becomes a failing test first. Then comes the fix, and the test turns green. |
| 3 | Test the editor's journey. | Playwright's report: four journeys passed | Playwright journeys cover what a unit test cannot: the menu, the filter by mouse and by keyboard. |
| 4 | Is this extension ready for TER? | 74/100 with the seven scores | The extension is scored against TYPO3's standards: seventy-four of a hundred, every finding listed. |
| 5 | Simplify this class. | The diff; 131 tests and 459 assertions before and after | And the code is simplified, with proof: the same hundred and thirty-one tests pass. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.15 `skills-upgrade-planning`, at most 75 s

**Final after the runs of 2026-12-05** (`docs/reports/2026-12-overhaul/films-f2-skill-runs.md`, 9.7; assembled in `films/remake/skills-upgrade-planning.mjs`, `docs/reports/2026-12-overhaul/films-f4-assembly.md`).

Purpose: four skills let agencies have a coding agent estimate an LTS upgrade per extension, migrate the project
in reversible steps and review past upgrade runs. For: agencies.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The site to upgrade, its home page on 13.4.40, the title over it | How long will the upgrade take, and what if a step goes wrong? Four skills give your coding agent a plan before it touches the code. |
| 2 | How long will the upgrade to 14 take? | One row per extension: versions, then category, risk, hours; total 2.5 to 9 h | It estimates the upgrade per extension, from the lock file and each package's constraints: here two and a half to nine hours. |
| 3 | Move the project to the new LTS. | The home page on 14.3.12; the site set commit; Composer, the schema, "No wizards available" | It moves the project itself to the new LTS: site configuration, TypoScript, stored content and database. |
| 4 | Run the next migration step. | The six attempts (five rolled back in 31 to 42 s, the sixth passing); attempt 4's rollback | Every step runs behind a rollback point, so a failed attempt costs minutes. |
| 5 | Where did this run stop? | The harness's state (1 passed, 64 pending, 7 ready) and the project's history | And it reviews a run that stopped halfway: what was done, what is open, what went wrong. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### 4.16 `skills-v14-development`, at most 75 s

**Final after the runs of 2026-12-05** (`docs/reports/2026-12-overhaul/films-f2-skill-runs.md`, 9.7; assembled in `films/remake/skills-v14-development.mjs`, `docs/reports/2026-12-overhaul/films-f4-assembly.md`). Ask 4 shortened by F4 to fit the 43-character limit; to be approved.

Purpose: four skills let developers have a coding agent write current v14 code and run it in DDEV instead of
guessing from older versions. For: TYPO3 developers.

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The new module in the TYPO3 14.3.12 backend, the title over it | Coding agents still write TYPO3 code from old memory. These four skills make them write version 14. |
| 2 | Write a backend controller. | The controller; the grep of the installed 14.3.12 source | They check every API against the installed version 14 source before they use it: a controller, its template, a query. |
| 3 | Which TypoScript key sets the page title? | The local lookup: config.pageTitle from the 14.3 reference | TypoScript, TSconfig and Fluid are looked up locally, for the version you run. |
| 4 | Make this module's list a Web Component. | The Lit filter in the running backend: ten rows, then six | Backend modules are built as Web Components with Lit, instead of jQuery-era scripts. |
| 5 | Start a TYPO3 14 for this. | Camino answering; ddev start 14 s, install-v14 37 s, login and Camino 200 | And the agent starts TYPO3 in DDEV, so every other skill can check its work on a running site. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

## 5. What Kurt decides here

1. **The texts.** Approve, or mark the lines to change.
2. **Music.** Two new beds through fal.ai, or films without music.
3. **Typewright.** Is version 3 on this Mac, and may it be used for the captures in English?
4. **The upgrade demo site.** A scratch DDEV project outside the lab for the two upgrade films, deleted afterwards.
5. **The key.** Through the secure input, when step 4 starts.

Until then nothing is generated and no paid call is made.

**Decided 2026-12-05.** Kurt: "arbeite alle Punkte ab. inkl videos und publish und blogbeitrag." The planning
thread told him how it reads that, and he did not object: the texts below are approved (a line that a real run
contradicts is corrected and listed for him); a scratch DDEV project outside the lab is made for the two upgrade
films and deleted afterwards; Typewright is captured in English if version 3 is installed on this Mac, otherwise
the German screens get a new framing; two music beds are generated with the voices. The paid calls start only
when he has entered the fal.ai key in the secure input, which names the volume.

## 6. Design in `film.html`: the specification

One change for all films. Canvas and frame rate stay (1920×1080, 30 fps), colour stays BT.709 limited range, and
the caption tracks stay selectable. Safe area: 5 % on every side; the bottom 14 % is the caption area and carries
no label and no evidence.

**Opening (R1).** No start card. Frame 0 is the film's strongest real picture, full frame, under a veil in the
stage colour at 55 % and blurred by 8 px while the title shows, so the picture's own text never competes with
the title; it sharpens over 400 ms as the title leaves. Title bottom left on a gradient scrim: at most two lines, 96 px, line height 1.05, weight
650; below it one audience line, 36 px. Skill films add one quiet line with the clients (R8), 28 px at 70 %:
"Claude Code · Codex · Cursor · Gemini". The voice starts at 0.3 s. The title fades in 300 ms and is gone by 2.8 s,
when the first beat starts.

**Ask and answer (R2).** A beat is two parts. The ask: the prompt types into a one-line bar at the top (monospace
34 px, 36 characters a second, at most 1.2 s; an ask has at most 44 characters, longer ones are shortened in the
text, never sped up), holds 0.3 s, then shrinks to a chip in the top left corner (24 px) that stays for the beat.
The voice line starts when the answer appears. The answer: the real result takes
at least 78 % of the frame height, arrives with the montage's dissolve (360 ms lead, 160 ms tail) and is pushed
in slowly (scale 1.00 to 1.03 over the beat). It holds at least 2.5 s and at least as long as its voice line
plus 0.4 s. One highlight per beat at most: a 3 px outline in the accent colour around the evidence, the rest of
the picture at 85 %. A beat without a real answer cannot be built: the builder throws.

**Frame layout.** Three bands. The top 8 % (86 px) holds the ask chip on the left and the label on the right;
the answer has the 78 % below it; the bottom 14 % is the caption area. Nothing of the top band lies over the
answer.

**Labels (R5).** One line in the top band, right-aligned: the skill or chapter name and the beat's title, 36 px,
on its own surface (stage colour at 88 % with a 1 px line) so that contrast is at least 4.5:1. Window titles at
1.5 times today's size. It leaves after 2.2 s or with the beat, whichever is first. A film without asks (the hub
films) uses the same band for its label.

**Pictures are read, not glanced at.** A page or application screenshot is never shown whole when its text would
be small: the specification gives the rectangle that holds the evidence, the builder fills the answer area with
it, and the text the voice points at is at least 24 px tall in the frame (the specification states the text
size in the source picture; the render fails below the limit). A terminal or diff is set in the film's own type
at 30 px or more.

**Close (R6).** At most 4 s. The install or clone line types in the centre of the stage (monospace 40 px), the
address appears under it, the voice says where to get it. The film ends 0.3 s after the last word; the audio
fades over 200 ms. No silent hold.

**What a person would look at.** The audit's second finding was that five skill films never left a dark stage;
a film of terminals only repeats it. So:

- The opening picture is a page or an application, never a terminal or code.
- At least two beats of a film show a page or an application as their answer or as the first picture of their
  answer: the page a visitor sees, the form an editor fills, the report as a rendered document. The terminal that
  produced it may follow as the second picture.
- No more than two beats in a row whose pictures are all terminals.
- In a terminal the command is the quiet part (24 px, dimmed) and the result the loud part (30 px or more). A
  command longer than two lines shows its first line and an ellipsis line; the whole command is in the transcript.
- Addresses are shown as they are. The lab's local DDEV host name is not a secret; a command or an output is
  never rewritten with a placeholder, because then it is no longer what ran.

**Length (R4).** Every film specification carries `maxSeconds`; the render fails above it.

**Sound (R7).** Voice at −16 LUFS integrated, true peak at most −1.5 dBTP, both measured after AAC encoding.
A music bed alone sits at −22 LUFS and ducks by 12 dB under the voice (250 ms attack, 400 ms release).

**Motion.** Cuts fall on sentence boundaries of the voice. Nothing crosses the frame faster than one frame width
a second. No parallax, no decoration that is not evidence.

**Review material.** For every film the render writes one still per beat (at the beat's midpoint) and one for
the opening and the close into `Build/Film/reviews/<id>/stills/`, and a contact sheet; the planning thread
reviews these before any voice is generated.

## 7. Films added on 2026-12-05

The seven pages of the new section "Developer tools" get a film each; their tables are in
`docs/reports/2026-12-overhaul/wp10-developer-tools.md` and follow the rules above (at most 75 s). They are
produced with the others. Their pictures depend on screenshots the owner supplies for OpenIDEA and T3 Code;
until then those two films are built from the pages themselves and the diagrams. `skills-release-open-source`
uses Powermail Studio 0.1.0 (the former Form Studio) as its release material.
