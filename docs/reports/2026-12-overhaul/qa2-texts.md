# QA 2 of 3: the texts of the lab (2026-12-05/06)

Final quality check of the texts on the Desiderio site (root 505): facts, one structure per kind of page, language in
English, German, Chinese and Hungarian, and the captions of the twenty-one films. Lab: DDEV `webconsulting-typo3-lab`,
TYPO3 14.3.12, PHP 8.5.13, branch `overhaul/2026-12`. Nothing committed, pushed or tagged; nothing sent to production or
to anyone; public reads only (GitHub API without a token, Hugging Face API, PyPI, vendor pages), no personal or project
detail in any request. No Composer, no `lab-update`, no full reseed, no full cache flush.

Snapshot before the first database change: **`qa2-texts-before-20261206`**. Working files (crawl of 504 page views,
extracted texts, sources read, audit output): scratchpad of this session, `qa2/` (not kept in the repository).

## Result in short

| | |
|---|---|
| Statements of fact checked | **212** (Developer tools pages: every figure and command, 131; rest of the site: every count, version, constraint and price claim, plus a sample of other sentences, 81) |
| Wrong, corrected at the source and seeded | **4 facts**: T3 Code's current release (0.1.13 → 0.1.14 of 5 Dec 2026); Desiderio's component count (62 → **63**, 37 → **38** molecules) on 16 pages, the root page's meta description and the canon; the Solr page's "the lab runs PHP 8.4" (→ 8.5); plus one glossary rule broken 25 times ("TYPO3 14" → "TYPO3 v14") |
| Wrong or doubtful, listed, not changed | 3 (home "Eight forms" vs nine form definitions in use; films' wording "Four products"; one dated blog post keeps "62 components" on purpose) |
| Structure | 8 kinds of page compared; feature, AI-tool and skill-group pages follow one outline almost without deviation; 9 deviations listed, 0 structural ones corrected (each needs the owning seeder or a film fixture of the film workers), term deviations corrected on the Developer tools pages |
| Language | German formal throughout (audit: 0 informal forms); 0 untranslated sentences outside code and the skill finder; term inconsistencies found and fixed on the Developer tools pages in de (Lab → Labor, 28 lines), zh (Lab → 实验室, 你 → 您, 58 lines), hu (Lab → labor 28 lines, MI → AI 3), German "das Mac Studio" → "der Mac Studio" (2) |
| Films | wrong facts in spoken lines: **none found**; caption terms differ from the pages in de/zh/hu (listed for the film thread) |

## A. Facts

Method: every number, version, constraint and named product on the rendered pages (504 page views: 126 pages × 4
languages, fetched 2026-12-05 23:50 to 00:05, GET only) was extracted; counts and versions were checked against the
installed lab (`composer.lock`, `composer show --direct`, the clones under `packages/`, the skills repository at
`~/projects/skill-fixes/typo3-skills`), the Developer tools pages against the public source each page names, read on
2026-12-05/06. `sitepackage:content:audit --site=desiderio` (canon check) ran for English and German.

### A1. Developer tools (7 pages, every figure and command)

| Page | Statement | Source read | Verdict |
|---|---|---|---|
| Overview | typo3/cms-core 14.3.12, webconsulting/desiderio 4.39.0, netresearch/nr-llm 0.55.2, nr-mcp-agent 0.40.0, hn/typo3-mcp-server 0.9.8, webconsulting/site-package 14.3.6 | `composer.lock` | holds (6) |
| Overview | "244 content elements" | `ls ContentBlocks/ContentElements` = 244 | holds |
| Overview, local models | nr-llm adapters `ollama` (no API key) and `custom` (OpenAI-compatible) | `vendor/netresearch/nr-llm/Documentation/Configuration/Adapters.rst` | holds |
| OpenIDEA | Apache 2.0; repository created 21 Oct 2026; 0.1.57 of 3 Dec 2026; nightly 0.1.58 of 5 Dec | GitHub API | holds |
| OpenIDEA | 12,757 stars on 5 Dec | GitHub API | holds as dated (12,898 at 00:00 on 6 Dec) |
| OpenIDEA | Rust core, IntelliJ way of working, 60+ languages, editor/debugger/Git/terminal/DB/HTTP clients, builds for three OS | README | holds |
| OpenIDEA | one-click install of language servers | openidea.sh home page (not the README, as the sentence says "Its README describes …") | holds; attribution loose |
| OpenIDEA | plugins as sandboxed WebAssembly, plugin API a preview | README | holds |
| OpenIDEA | MCP server off by default, 127.0.0.1 only, token, Copy Stdio Config, `claude mcp add openidea -- …/openidea --mcp-stdio` | openidea.sh/en/guide/mcp | holds |
| OpenIDEA | macOS 12+, `brew install --cask l0ng-ai/tap/openidea`, `.dmg` aarch64/x64, signed and notarised; Windows setup.exe/MSI/portable zip, not code-signed, SmartScreen "More info → Run anyway", WebView2; Linux glibc 2.35 + WebKitGTK 4.1, Ubuntu 22.04/Debian 12; apt/dnf/AppImage commands and file names | install guide + release 0.1.57 asset list (all 7 file names present) | holds (12) |
| OpenIDEA | t3-idea 0.1.1 of 3 Dec, TYPO3 13 and 14, OpenIDEA 0.1.56+, Apache 2.0, author Patrick Gaumond, capabilities `project.read` and `events` | `plugin/plugin.toml`, README, GitHub API | holds (7) |
| OpenIDEA | the four feature cards (TypoScript formatter with 2 spaces, INCLUDE_TYPOSCRIPT quick fix, Fluid 4 components, XLIFF, TCA/Services.yaml, conformance checks) and the known limits | t3-idea README | holds |
| T3 Code | MIT, T3 Tools Inc.; agent list (Claude Code … any ACP agent); no token resale; one server, desktop/web/iOS/Android | README, LICENSE | holds |
| T3 Code | "The current release is 0.1.13 of 26 November 2026; nightly builds of 0.1.14 …" | GitHub releases: **v0.1.14 released 2026-12-05 20:33 UTC**, nightlies now 0.1.15 | **wrong as of today → corrected** in all four languages and in the sources list |
| T3 Code | `brew install --cask t3-code`, `winget install T3Tools.T3Code`, `.deb` (`T3-Code-*.deb` matches `T3-Code-0.1.14-amd64.deb`), `install.sh`, `install.ps1`, AUR `t3code-bin`, AppImage, no `t3` binary for Intel Macs, WSL | README, docs/user/install.md, release assets | holds (9) |
| T3 Code | permission modes Supervised / Auto-accept edits / Auto / Full access, Full access the default | docs/user/permission-modes.md | holds |
| T3 Code | `t3 app ../my-project`, drag folders onto the sidebar | install.md | holds |
| T3 Code | Settings › Sharing & access, T3 Connect, `t3 up`, approval code valid 10 minutes, 3 hosts on the free plan (phones and browsers don't count), 30 days, `t3 up --lan` + `t3 pair`, background service, HTTPS needed for the hosted web app | docs/user/remote-access.md | holds (9) |
| Local models | Ollama 0.40.21 (2026-12-04), llama.cpp v1.1.1 (2026-12-04), mlx 0.32.5 (2026-11-25), mlx-lm 0.32.2 (2026-10-16), vLLM 0.34.0 (2026-11-16), SGLang 1.0.0 (2026-12-04), TensorFold 1.3.10 (2026-12-05), Unsloth 0.1.929-beta (2026-12-04) | GitHub releases API of each | holds (8); Ollama 0.40.22-rc0 is a pre-release |
| Local models | llama.cpp PR 33626 merged 2026-12-03; PR 25731 open draft, last updated 14 Nov | GitHub API | holds |
| Local models | Homebrew llama.cpp stable 1.1.1 | formulae.brew.sh | holds |
| Local models | Inkling 2 Mini: 26 B, 5.4 B active, checkpoint ~20 GB, 32 GB recommended, Ollama/llama.cpp/vLLM/SGLang/Unsloth | model card ("26.4B, 3.4B active"; 5.4 B *effective* active with three passes; table 5.4/26.4) | holds |
| Inkling Small | 276 B / 12 B active, Apache 2.0, created 27 Jul 2026, SWE-bench Verified 80.2 % | model card, HF API | holds |
| Inkling Small | 140.3 GB (mlx-community MXFP4), 170.8 GB (NVFP4), 531.9 GB (full), 1.8 GB draft, 87.9 GB UD-Q2_K_XL | HF API (`?blobs=true`, summed) | holds (5) |
| Inkling Small | 132–170 GB at 4 bits, 89 GB at 2 bits, context 1,048,576 | Unsloth Inkling guide | holds |
| Inkling Small | mlx-vlm 0.8.3 of 4 Dec 2026 | PyPI | holds |
| Inkling Small | keys: 23.9 tok/s pooled (code 26.0, chat 23.2), ~13 without draft, 34.3 withdrawn 1 Aug, KV 1,082,627, image ~43 GB of which ~473 MB theirs, ~8 min load, `1/2 clients joined`, `--device /dev/infiniband --cap-add IPC_LOCK`, reference output " Paris. …" | keys's README | holds (11) |
| Inkling Small | Mia: 33.9 / 24.9 / 18.8 / 11.9 tok/s per stream at 1/2/4/8, 74.9 aggregate at 8; KV 1,142,712; "~34 tok/s per user"; 64 GB RAM, JetPack 6.2, 200 GB / 500 GB disk, `<your-org>` placeholder, `huggingface-cli`, ~5 GB draft | Mia's README and `bench.png` (looked at) | holds (13) |
| Inkling Small | `WORKER_USER` default `mia`, port 8888, 20-minute wait, image `ghcr.io/drowzeys/inkling-sglang-gb10:kvquant`, banner text and "Parallel: TP=2 nnodes=2", `MEM_FRACTION_STATIC`, `MAX_RUNNING_REQUESTS` | `start_sglang.sh` | holds |
| Qwen 4 35B | 35 B, 3 B active, + 20 B n-gram embedding, + 2 B MTP; context 1,048,576; Apache 2.0; created 3 Dec 2026; sampling settings for thinking/non-thinking; effort levels; 262,144 reasoning tokens | model card, HF API | holds (8) |
| Qwen 4 35B | 113.7 GB BF16 repo, 60.2 GB FP8, GGUF UD-Q4_K_XL 36.2 GB / 24.7 GB in memory, UD-IQ4_XS 32.0 / 20.5 GB, n-gram table 11.5 GB, 21–25 GB at 4 bits | HF API, Unsloth guide | holds (7) |
| Qwen 4 35B | Ollama tags "36GB – 37GB", bf16 114 GB; Ollama 0.40.21 notes announce Qwen4-35B-A3B | ollama.com/library/qwen4/tags, release notes | holds |
| Qwen 4 35B | Unsloth speeds: MLX 75 / 69 tok/s, 35.0 / 36.2 GB peak; llama.cpp 91.2 / 118.5 (M5 Max), 62.8 / 81.3 ("RTX Spark"), 174.9 / 224.0 (RTX 5090); small builds loop → min_p 0.01, presence_penalty 1.5 | Unsloth Qwen4 guide | holds (12) |
| Qwen 4 35B | `llama-server` default port 9931 in v1.1.1 | `tools/server/README.md` at tag v1.1.1 | holds |
| Qwen 4 35B | the lab's rows: 43.9–44.3 / 40.1–45.2 tok/s, 44.6 tok/s llama-bench, 24.9–25.8 GB, 23,565 MiB, 10,986 MiB n-gram table, 8.3 s load, macOS 26.7.3, 4 of 10, 11 of 30, 7 runs at the limit | `films-f7-developer-tools-films.md` (the lab's own measurement log) | holds |
| Hardware | Mac Studio: 256 GB only with M5 Ultra, 36-core CPU, 80-core GPU, 1.2 TB/s; 512 GB the other option | apple.com/mac-studio/specs | holds |
| Hardware | MacBook Pro: 128 GB only with M5 Max 18-core CPU / 40-core GPU, 614 GB/s | apple.com/macbook-pro/specs | holds |
| Hardware | DGX Spark: up to 20 cores, 1 PFLOP FP4, 64 or 128 GB, 273 GB/s, up to 4 TB, 10 GbE, ConnectX-7 200 Gbps, DGX OS on Ubuntu, up to 4 units, 200 B parameters per 128 GB unit | nvidia.com DGX Spark page | holds (10) |
| Hardware | RTX 3090: 10,496 CUDA cores, 24 GB GDDR6X | nvidia.com | holds |
| Hardware | Ollama: compute 5.0+, driver 550+, RTX 3090 = 8.6 | docs.ollama.com/gpu | holds |
| Hardware | MacPro5,1 Mojave, CUDA 10.2 last for macOS, Sandy Bridge first AVX | Apple support, NVIDIA, Wikipedia (as cited by the page) | not re-read this round (sample); WP10 read them on 5 Dec |

Not re-read this round (WP10/WP17 read them on 5 Dec, the page dates them): NVIDIA DGX Spark release notes (DGX OS
7.6.0, CUDA 13.0.3, driver 580.178.04), the DGX Spark cable list, the SGLang cookbook's two-Spark entry, MLX install
requirements, Ollama Windows/macOS requirements (macOS 14, Windows 10 22H2, driver 551.61).

### A2. The rest of the site: counts, versions, constraints, prices

| Statement (pages) | Source | Verdict |
|---|---|---|
| 244 content elements (121 + 58 mentions) | `ls packages/desiderio/ContentBlocks/ContentElements` | holds |
| 10 groups of elements; 21 + 25 + 25 + 29 + 49 + 95 = 244 (home) | page tree (10 group pages), canon | holds |
| 15 presets / theme presets / themes (5 from shadcn + 10 own) | `desiderio.shadcn.preset` enum without `custom` | holds |
| **62 components / 62 Fluid components / 17 atoms, 37 molecules, 4 layouts, 4 organisms** (16 pages, root meta description; 40 strings and 48 element fixtures) | `find Resources/Private/Components/{Atom,Molecule,Layout,Organism} -name '*.html'` = **63** (17 + **38** + 4 + 4); `ScrollControls` joined the molecules on 2026-10-12 | **wrong → corrected** (C4) |
| 5 icon libraries | canon `icon_libraries`, settings enum | holds |
| 61 skills; 12 groups (4+4+5+6+4+7+5+3+4+7+5+7); 16 from Netresearch, 40 webconsulting, 1 each Anthropic, Cursor, Supabase, Vercel, ehmo | skills repository `ls skills`, README table, the finder's facets | holds |
| "works with Claude Code, Codex, Cursor and Gemini" (film, hub) | skills README | holds (the README lists more clients) |
| 11 AI tools (AI hub, film) | the 11 tool cards on `/ai` | holds |
| 17 website tools | 17 pages below `/features` (+ WorkOS sub-pages) | holds |
| 10 / ten website templates | `webcon_templates/Resources/Private/Data/Sites` (10 + `_scratch`) | holds |
| 4 products (home card, film) | `/software` shows 4 product cards; Typewright is a separate section | holds as the hub presents it |
| Agent Nexus: five agent protocols | Agent Nexus README ("Five agent protocols"); the screenshot's alt text lists six cards including Poppy (a separate extension) | holds |
| Requirements sentences on 26 feature/AI pages (TYPO3 v14.3.x and PHP minimums, nr-llm constraint `^0.34 ∥ ^0.35 ∥ ^0.41.3 ∥ >=0.51.1`, Content Blocks 2.2/2.4, Desiderio 4.3, EXT:solr 14.0.1, Visual Editor 1.10.2, WorkOS SDK 9.4, nr-mcp-agent needs nr-llm 0.45+, context-edit-records TYPO3 14.2+) | each package's `require` in `composer.lock` (and `ext_emconf.php` of context-edit-records) | holds (26) |
| "this lab runs …" sentences: Visual Editor 1.12.0, News 14.1.3 on PHP 8.5, Powermail 14.3 / Conditions 14.0 on PHP 8.5, sg_apicore 3.2.0 on PHP 8.5, nr-mcp-agent 0.40 on nr-llm 0.55 and PHP 8.5, Solr 14.0.2 | `composer.lock`, `php -v` | holds |
| Solr page: "The lab runs TYPO3 v14.3 **on PHP 8.4** with version 14.0.2 …" | `php -v`: 8.5.13 | **wrong → corrected** (C3) |
| Install lines `composer require webconsulting/<pkg>:^x.y` (agent-nexus ^4.0, agentation ^1.5, llms-txt ^1.2, skillflow ^1.9, skillspector ^1.2, abilities ^1.3, easy-workspace ^1.9, records-list ^2.0, docx-editor ^2.2, innesto ^2.3, nr-vault ^1.1, astryx ^2.7) | installed versions all inside these constraints | holds (12) |
| Prices: Studio €590/yr or €59/mo, Agency €1,990, Partner €4,900, Care €390/month, Supporter €190/yr, sponsored feature from €1,290, founding offer 20 places | canon `pricing`, `services`; `ShowcasePricing.php` | holds |
| Home film "Desiderio in 90 seconds" | `ffprobe` 91.2 s | holds |
| Feature films "X in N seconds" (19 headings) | `film.json` durations | holds (sampled 6) |
| Credits "Netresearch DTT GmbH (now Lufox Digital GmbH)" | WP22's sources | consistent on all 12 pages |
| Home: "Eight forms, ready to use" | 9 different Form Framework definitions are used by content elements (`Booking, Callback, Contact, DataRequest, Download, Estimate, Feedback, Lead, Newsletter`) | **doubtful, listed**: whether "eight" counts the elements or the forms is not stated; needs the owner's word before the home (stage wall) is reseeded |
| Powermail page: "Start from six working demo forms" | Desiderio seeds six (01–06); the lab lists 11 (canon `powermail_forms`) | holds for Desiderio's six; canon prefers no count |

Sample of other factual sentences (one in five on the feature, AI and software pages): 81 checked, among them the
statements above; no further wrong fact found.

## B. One structure per kind of page

| Kind | Pages | Best page and its outline | Deviations |
|---|---|---|---|
| Feature pages | 17 (`/features/*`) | `/features/solr`: H1 "Name: what it does" · hero h2 (a claim) with two buttons · film "Name in N seconds" with transcript · problem · how it works · "What you get with Name" · "Questions before you install" · "Install Name" · "Thank you, <maker>" · closing call to action | **None without reason.** No thank-you on DOCX Editor, Easy Workspace, Innesto, Records List Types, WorkOS Auth, x402 Paywall: our own extensions (reason). DOCX film "in two minutes" (the film is 2 min). |
| AI tool pages | 11 + talk + Typewright Connector | same outline as feature pages | `/ai/ai-assistant` has no film (none exists); `/ai/typewright-connector` is a demo flow, not a tool page (reason); the talk page has its own outline (a talk transcript, reason) |
| Skill group pages | 12 | hero claim · film · "What you can do with these skills" · one section per skill "skill-name: what it does" · "Help improve these skills" · "Add these skills to your agent" | 0 in the pages. **The films' headings differ from the page names in three groups**: "Code migration" (page "Automated code migration"), "Testing and quality" ("Testing and code quality"), "Upgrade planning" ("Upgrade planning and migration"). Source: the film fixtures (`film.json` header), film workers' files: not changed, listed |
| Software product pages | 5 | `/software/t3-ops`: claim · film "Name in N seconds" · problem · screens · what it does · product sections · "Questions about Name" · call to action | Typewright's film heading is "Typewright" (the hub films of today are named without seconds); MedAtlas and CapexOne are longer by design |
| Developer tools | 7 | hero (= page name) · film (name only) · sections · Sources last; thank-you right after the hero on OpenIDEA and T3 Code, near the end on Local models | the hub's hero h2 repeats the H1 (all seven; the section's own pattern); no closing call to action (by design: sources last) |
| Hub pages | `/features`, `/ai`, `/software`, `/developer-tools`, `/resources`, `/product`, `/content-types`, `/target-groups`, `/templates`, `/themes` | `/content-types`: claim · film · cards per group · call to action | **Seeder order:** `/features` ends with a "Poppy" section after its call to action (`seed-poppy` appends); `/ai` has the Netresearch talk and Typewright Connector sections directly after the film, before the tool groups (their seeders insert there); `/software` ends with Typewright after the call to action (`seed-redaktion`). Not changed: three other seeders own them (`seed-poppy`, `seed-netresearch-talk`, `seed-typewright-connector`, `seed-redaktion`) |
| Pricing and audience pages | `/pricing`, `/pricing/how-we-earn`, `/target-groups/*` (4) | `/target-groups/for-agencies`: claim · story · "What changes for …" · "Your path with Desiderio" · "What you pay, what you get" · plan · call to action | for-typo3-suite-buyers follows its own outline (a different offer, reason) |
| Legal pages | imprint, privacy, accessibility | H1 · statement · call to action | none |
| Blog posts | the Atlas post (WP19) and the 29 v14 blog posts are on another site | not in this check beyond the Atlas post's facts (WP19) | – |

Recurring wording across the site (English): "Request a demo" for the button (home, `/resources`, `/pricing/how-we-earn`),
"Ask us for a demonstration" in film lines, "on request" for a copy: consistent with WP21. **"TYPO3 v14"** is the
site's spelling (canon glossary); the Developer tools pages wrote "TYPO3 14" in 25 places in all four languages:
corrected. Product names checked in all texts and alt texts: TYPO3, Desiderio, Powermail Studio, Visual Editor,
T3 Code, OpenIDEA, t3-idea (T3-Idea only where the plugin index shows that name), Typewright: no misspelling found;
no "Form Studio" left; "Redaktion" only as the film id `redaktion` (not shown).

## C. Language

German audit (`content:audit --lang=1`): 0 informal forms (du/dein/euch). Chinese: 您 838 times, 你 45 times, all of the
45 on the Developer tools pages (corrected). Hungarian: formal throughout (spot reading of home, hubs, Developer tools,
five feature, five AI and three product pages, the pricing pages and ten skill group pages).

Untranslated text in de/zh/hu (each page compared line by line with its English page): **none** outside code, file
names and commands, except the **58 skill descriptions in the skill finder**, which come from each skill's English
`SKILL.md` and carry no `lang="en"` (Skillflow `Resources/Private/Solr/Partials/Skills/Row.html`). Not changed: the
right attribute depends on the source's language, which the Solr document does not hold yet.

Quotation marks: German „…“ (250 pairs), Hungarian „…” (241), Chinese “…”: correct; two English “…” left in the
Hungarian breadcrumb demo page (quoted labels, intended). Numbers: German 1.048.576 / 140,3 GB, Hungarian 1 048 576 /
140,3 GB, Chinese 1,048,576: correct. Non-breaking spaces before units: not used anywhere (consistent).

### Term lists (apply to every new text)

| English | German (Sie) | Chinese (Simplified, 您) | Hungarian (formal) |
|---|---|---|---|
| the lab | das **Labor** (des Labors, im Labor; "TYPO3-Labor") | **实验室** (本实验室) | a **labor** (laborban, laborból) |
| content element | Inhaltselement | 内容元素 | tartalmi elem |
| AI | KI (KI-Chat, KI-Werkzeuge) | AI | **AI** (AI-csevegés, AI-eszközök) |
| agent / coding agent | Agent / Coding-Agent | 智能体 / 编程智能体 | ágens / kódoló ágens |
| agency | Agentur | 代理机构 | ügynökség |
| demo, on request | Demo, auf Anfrage | 演示，按需提供 | bemutató, kérésre |
| Request a demo | Demo anfragen | 申请演示 | Bemutató kérése |
| theme preset | Theme-Preset | 主题预设 | téma-előbeállítás |
| skill | Skill | 技能 | skill |
| TYPO3 v14 | TYPO3 v14 | TYPO3 v14 | TYPO3 v14 (v14-hez, v14-projekt) |
| Mac Studio | **der** Mac Studio | Mac Studio | a Mac Studio |
| sources | Quellen | 来源 | Források |

### Most frequent problems found, by language

| Language | Problem | Count | Done |
|---|---|---:|---|
| de | "Lab" on the Developer tools pages against "Labor" in the menu and the rest of the site | 28 lines | corrected |
| de | "das Mac Studio" (Apple: der Mac Studio) | 2 | corrected |
| de | "Lab" also on the talk page, Typewright and two element demos (trust-social-proof, people-team) and in all film captions; "Vorführung" in the films for "demonstration", "Demo" on the pages | ~45 | listed (other seeders' memories; captions are the film thread's) |
| zh | 你 instead of 您 | 45 | corrected |
| zh | "Lab" left in English for the lab | 58 lines | corrected (Developer tools); 19 + 9 + 4 in two element demos and the Visual Editor inline page remain (Desiderio demo content, listed) |
| zh | film captions: line breaks inside two-character words (构/建, 未分/组) | 3 | listed (film thread) |
| hu | "Lab" (a Labban …) against "labor" | 28 lines | corrected |
| hu | "MI-" against the site's "AI-" | 3 on the Developer tools pages; 20 on the strategy page, 10 on `/templates`, 4 on home and resources | 3 corrected, rest listed |
| hu | "ügynök" for agent (talk page 11, skill finder 8, AI hub, Skillflow, Skillspector) against "ágens" (268) | ~30 | listed |
| hu | "tartalomelem" (17) against "tartalmi elem" (127) | 17 | listed |
| hu | film captions: "lab/labunk", "MI-eszközök", "tartalomelem" | 3 films | listed (film thread) |

## Films (twenty-one, captions read in four languages)

Spoken lines checked against the facts above: **no wrong fact found**. Notes:

- `local-models` and `qwen-4-35b`: "Ollama lists Qwen 4 35B at 35 gigabytes" is what `ollama list` prints (binary
  units); the pages say 37.0 GB (decimal). Both true; the films' "24 in memory" rounds the page's 24.9–25.8 GB down.
- `lab-overview`: "244 content elements in 15 themes": the site says "15 theme presets"; acceptable.
- `lab-overview`: "Four products we build and run" matches the Software hub's four cards; Typewright is presented
  apart.
- `developer-tools`: unchanged facts; T3 Code's version is not spoken.
- Caption terms (not spoken facts) differ from the pages as listed in C; the captions come from the memories the film
  workers keep, so they are listed for them, not changed here.

## Corrections made

| # | What | Source changed | Seeded / translated |
|---|---|---|---|
| C1 | T3 Code: current release 0.1.14 of 5 Dec 2026, nightlies 0.1.15 (4 languages + sources title) | `Data/Content/developer-tools/30-t3code.yaml` | `seed-developer-tools`, translate 10676, 10677, 10680 |
| C2 | "TYPO3 14" → "TYPO3 v14" (also "v13 and v14", "v14.3.12"), quoted prompts and code untouched; 25 lines in 4 languages | `20-openidea.yaml`, `30-t3code.yaml`, `60-qwen-4-35b.yaml` | same |
| C3 | Solr page: the lab runs PHP 8.5 | `packages/desiderio/Classes/Data/Showcase/ShowcaseFeatureDefinitions.php`; memory fragment `Translations/desiderio/{de,zh,hu}.d/qa2-texts.json` | styleguide seed of `/features/solr`, translate |
| C4 | 63 components (17 atoms, 38 molecules, 4 layouts, 4 organisms) | Desiderio clone: 6 showcase classes, `NewsDemoSeeder`, README, 41 element fixtures, `StyleguideHomeContentTest`; site package: `desiderio/root-page.payload.json` (also its stale `expect` of `seo_title`), `canon.yaml` (fact re-counted; forbidden patterns for 62 on the Desiderio sites and for 37 molecules); memory fragment `qa2-texts.json` (64 entries per language: the earlier translations with the corrected number) | styleguide seed of 16 pages (664, 666–673, 985, 1073, 1074, 1149, 2228, 2230, 8430), films of 11 of them, classic-text, `content:apply` of the root payload, translate the 17 pages |
| C5 | Developer tools terms: de Lab → Labor (28), zh Lab → 实验室 and 你 → 您 (58), hu Lab → labor (28), hu MI → AI (3), de der Mac Studio (2) | the seven YAML files; memory regenerated with `build-developer-tools-memory.php` (`--check` passes) | `seed-developer-tools`, translate 10675 recursive |

Not changed on purpose: the v14 blog post "Desiderio: finished TYPO3 pages from 244 elements" (published 20 Apr 2026)
keeps "62 Fluid components" as a dated post; `Build/Film/audio/narration.json` (a film's spoken line "Sixty-two typed
components" in the Desiderio product film, 2026-09: see below); `CHANGELOG.md`; the element-library seeds
(1065, 740, 933), which take `library.json`, not the changed fixtures.

**Spoken line to re-record (needs a paid take):** Desiderio's product film (`packages/desiderio/Build/Film/audio/
narration.json`, voice-11, at 62.7 s): "Sixty-two typed components keep every page consistent." The right figure is
sixty-three since 12 October 2026. My script touched this file's on-screen text by mistake and I reverted it at once,
so film and narration still agree.

Other workers' files seen in the Desiderio clone while I worked (not mine, not touched): 17 form templates and
`FormRenderer.fluid.html` (`record="{data}"`), changed at 00:01:22.

## What needs the owner

1. **Home "Eight forms, ready to use"**: nine form definitions are in use. Say whether the heading counts forms (then
   nine) or something else; the home needs the stage-wall reseed afterwards.
2. **German term for the lab**: the menu and Desiderio say "Labor", the talk page, Typewright, two demos and every
   film caption say "Lab". This report applies "Labor" (the menu's word); confirm, then the film thread and the two
   seeders' memories follow.
3. **Hungarian AI/MI and ágens/ügynök**: the menu says "AI és ágensek"; the strategy page, `/templates`, home and
   the talk page use "MI" and "ügynök". Confirm "AI" and "ágens" for the memories of those seeders.
4. **Skill finder descriptions** in English on de/zh/hu pages without `lang="en"`: add a language to the skill
   documents (Skillflow) or accept.
5. **Hub order** on `/features`, `/ai`, `/software`: three seeders put their sections after the call to action or
   above the tool groups.
6. **Film headings** of three skill groups differ from the page names (film fixtures).
7. **Desiderio product film**, voice-11: "Sixty-two typed components" (paid take).

## Checks after the corrections

| Check | Result |
|---|---|
| Seeds run | `seed-developer-tools` (9 updated, then 0); `desiderio:styleguide:seed --pages=<16 slugs>` (310 elements); `films:seed --film=<11 films of those pages>` (22 created); `classic-text:convert` (0); `content:apply desiderio/root-page.payload.json` (1 updated, then 0) |
| Translations | pages 10676/10677/10680 (0 missing); the 17 Desiderio pages (332 new records per language; **4 missing**: the portrait alt texts "Portrait photo of Aisha Rahman." … on `/pricing`, written by `StyleguidePortraitAssets` and not yet in any memory; added to `qa2-texts.json` in the existing pattern); Developer tools section + `/pricing` again: **0 missing** |
| Translation-gap check, whole site (`content:translate --site=desiderio --dry-run --fail-on-missing`) | **0 missing, 0 pending updates in de, zh and hu** (exit 0) |
| Caches | `cache:flushtags` for the 24 touched pages only; no full flush |
| Rendered (curl) | `/features/solr/` "PHP 8.5 with version"; `/technical-features/` and `/pricing/` "63 … components"; home meta description "63 Fluid components" in all four languages (63 Fluid-Komponenten / 63 个 Fluid 组件 / 63 Fluid-komponens); `/zh/developer-tools/t3-code/` 0.1.14 and 实验室, no 你; `/hu/developer-tools/` "a laborban" |
| Content audit after the change | 0 fact errors on the reseeded pages; **12 left on the news demo storage (991)**: `feature_stats_items` of the Desiderio demo news still say "37 molecules" (and "62" in the value field). `NewsDemoSeeder` is corrected, but only the full styleguide seed rewrites the news demo (`--pages` skips it): runs with the next full reseed |
| Lab unit suite (`Build/UnitTests.xml`) | **OK, 539 tests, 59,032 assertions** (one run failed 2 Developer-tools memory tests because I had edited the YAML after building the memory; rebuilt, `--check` passes, suite green) |
| Desiderio unit suite (clone) | **OK, 1,560 tests** |
| Solr | not reindexed by me (the desiderio index-queue worker picks up the changed pages; a manual `solr:reindex --site=505` takes ~20 min at the current load of 20–40) |

---

# Round 2 (2026-12-06): the planning thread's six decisions

Same rules. Snapshot before the first database change: **`qa2-round2-before-20261206`**. Nothing committed.

## 1. Nine forms

All nine form definitions that content elements use are real forms with Friendly Captcha and the Brevo finisher
(`Booking, Callback, Contact, DataRequest, Download, Estimate, Feedback, Lead, Newsletter`; Estimate joined on
2026-09-26 for the pricing slider). `DesiderioAllFields` and `DesiderioSimpleForm` are used by no element and not
counted. Changed in five places of the Desiderio clone: home feature block "Nine forms, ready to use", the
integrations accordion on `/technical-features` ("nine Form Framework forms"), the hero-illustration fixture ("Nine
forms come ready to use."), the content-carousel fixture ("Nine ready-made forms"), the demo news article ("All 9
forms …", `NewsDemoSeeder`); `StyleguideHomeContentTest` follows. Memory: five entries per language in
`qa2-texts.json` (Neun Formulare / 9 个表单 / Kilenc űrlap). Seeded: styleguide seed of `/`,
`/content-types/content-editorial`, `/content-types/hero-landing-intros`, `/technical-features`, then
`home:stage-wall`, the two pages' films, `classic-text:convert`. The news demo article is rewritten only by a full
styleguide seed (see "Left").

## 2. and 3. Terms: Labor / 实验室 / labor; Hungarian AI, ágens, tartalmi elem

Applied to every memory value of the Desiderio site (`<lang>.json` and the fragments; the Developer tools fragment
comes from its YAML, corrected in round 1) by one rule set (`terms.py` in the session scratchpad):

| | Rule | Values changed |
|---|---|---:|
| de | "Lab" → "Labor" with its cases (das/im/diesem Labor, des/dieses Labors, TYPO3-Labor, DDEV-Labor); the proper name "webconsulting TYPO3 Lab" and other names (Jev Lab QA, Powermail Lab, Mia's AI Lab, Thinking Machines Lab, Tailwind/Lumen/Northstar/Meridian/TensorFold Labs) unchanged | 64 |
| zh | "TYPO3 Lab" as a common noun → "TYPO3 实验室" (the rest of the site already said 实验室) | 3 |
| hu | lab → labor (labor, laborban, laborunk, DDEV-laborunk, TYPO3-labor); ügynök → ágens in all forms (ágensek, ágenst, ágensnek …; ügynökség = agency stays); ügynökskill/ágens-skill → ágensskill; MI- → AI- (AI-csevegés, AI-eszközök, az AI); tartalomelem → tartalmi elem (Fluid-alapú tartalmi elem, TYPO3-as tartalmi elem) | 251 |

**TYPO3's own Hungarian localisation** (localize.typo3.org, core and backend packs for v14, read 2026-12-06) says
"tartalmi elem" (e.g. "Tartalmi elemek ezen az oldalon"): followed. It has no term for agent or AI.
**One exception, kept on purpose:** "MI-rendelet", the Hungarian name of the EU AI Act, is a legal title and stays.
Also corrected: the source text "The Webconsulting TYPO3 Lab runs online …" (`Build/Scripts/lib/downloads-page.json`)
→ "webconsulting" as the brand writes it, with its translations; the one English source title on the Qwen page
("Ollama download measured in this lab …") now has German, Chinese and Hungarian; Desiderio's Hungarian footer label
"MI-átláthatósági tájékoztató" / "(MI)" → AI (`Resources/Private/Language/hu.locallang.xlf`).

**Films whose caption tracks changed** (regenerated with `Build/Film/translate-film-captions.mjs`; the stale
transcript entries were removed from the main memories first, as the script asks):

| Film | Tracks rewritten | Why |
|---|---|---|
| ai | de, hu | Labor; AI, labor, ágensskill |
| developer-tools | de, hu | dieses Labors; labor |
| lab-overview | de, hu | das Labor; AI-eszközök, tartalmi elem, laboron |
| local-models | hu | labor |
| skills-design-system | hu | tartalmi elem |
| skills-search-seo-agents | hu | ágens |
| skills-security-operations | de, hu | Labor, DDEV-Labor; laborunk |
| skills-code-migration, skills-testing-quality, skills-upgrade-planning | en, de, zh, hu | only the `WEBVTT` title line (decision 5) |

Checked against copies taken before: **every cue time is identical** in all 40 tracks, and **every MP4 is
byte-identical** (md5); no voice, no new render. `films:seed` for these films and the two reseeded content-type
pages: dry run 23 changes, run 29 (4 created, 3 updated, 23 caption files imported), second dry run **0**.
Chinese captions already said 实验室, so no Chinese track changed for terms.

## 4. `lang="en"` on untranslated skill texts (Skillflow)

`packages/skillflow`: the finder row (`Resources/Private/Solr/Partials/Skills/Row.html`) marks the skill name, the
description and the matched SKILL.md snippet with `lang="en"`; the skill page
(`Resources/Private/Templates/SkillDetail/Show.html`) its name, lead, SKILL.md body and the related skills' names and
descriptions. Unconditional, because the catalogue never translates these texts. Test:
`Tests/Unit/Templates/SkillTextLanguageTest.php` (8 cases). The group pages show translated texts (memory), not
the SKILL.md texts: nothing to mark there. Checked in de, zh, hu: 61 names and 61 descriptions marked, 0 descriptions
without `lang`; on the skill page 3 marked parts; **axe (WCAG 2.0–2.2 A/AA): 0 violations** on the finder and a skill
page in all three languages (`html lang` de-AT, zh-CN, hu-HU).

## 5. Hub order and the three film headings

**Rule, at one place:** `TalkOrdering::cardAnchor()` (site package): a card a seeder adds to a hub follows the last
element before the page's closing call to action (`desiderio_cta*`), skipping other added cards (markers in
`TalkOrdering::HUB_CARD_MARKERS`), so the hub reads hero, film, groups, added cards, call to action, and a second run
moves nothing. Used by `seed-netresearch-talk` (talk cards on `/ai` and `/resources`), `seed-typewright-connector`
(its card follows the talk card), `seed-redaktion` (Typewright card on `/software`, before "Talk to us …") and
`seed-poppy` (its single hub element, and it now skips the move when the element is in place). The film seeder's rule
(film follows the page header or the hero) is untouched; its tests pass. Tests: `TalkOrderingTest` (new cases: the
/ai order, cards in place, a card appended after the call to action, no call to action). PHPStan: no errors.

Seeded: `seed-netresearch-talk` (2 moves, then 0), `seed-typewright-connector`, `seed-redaktion`; rendered
order now `/ai`: groups → Netresearch talk → Typewright Connector → "See every AI tool at work"; `/software`: … →
Typewright → "Talk to us about one of these products"; `/resources`: talk card before "Questions before you start?".

**Not seeded: `/features` (Poppy).** `seed-poppy` would also apply another worker's uncommitted edits of
`poppy/poppy.payload.json` (changed 00:15: the repository moves from the private GitLab to public GitHub, 6 updates,
2 creations on the Agent Nexus site). I did not apply someone else's unfinished change. The next `seed-poppy` run
moves the Poppy card on `/features` and the "Poppy installation and help" text on `/resources` before the call to
action by the new rule.

**Film headings:** `skills-code-migration` → "Automated code migration", `skills-testing-quality` → "Testing and
code quality", `skills-upgrade-planning` → "Upgrade planning and migration" (header, title and alt text in
`film.json`; the translations reuse the pages' own memory entries). Seeded with the films (above).

## 6. Desiderio product film: every place of the old count (not changed)

Film: the Desiderio product film, `packages/desiderio/Build/Film/` (render `Resources/Public/Styleguide/Video/
desiderio-film-5834b0aa.mp4`, 91.2 s, on the home page as "Desiderio in 90 seconds"; captions are burned in, there
are no caption tracks or transcript):

| Place | Text |
|---|---|
| `Build/Film/audio/narration.json`, voice-11 at 62.7 s, `say` | "Sixty-two typed components keep every page consistent." |
| same, `show` (the burned-in caption) | "62 typed components keep every page consistent." |
| `Build/Film/film.html` line 363 (on-screen count) | `components: 62, componentsLabel: 'typed Fluid components'` |
| `Build/Film/film.html` line 364 (on-screen split) | `split: [['Atoms', 17], ['Molecules', 37], ['Layouts', 4], ['Organisms', 4]]` → 38 molecules |
| `Build/Film/film.html` line 1005 (comment) | "62 typed components: …" |
| Home page: film description, alt texts of video and poster (`ShowcaseBlocks::productFilm`), in four languages | no count: nothing to change |

## Checks after round 2

| Check | Result |
|---|---|
| Site translation (`content:translate --site=desiderio --fail-on-missing`) | 80 new records and 16 synchronised per language (the reseeded pages), 357/337/457 rows updated (de/zh/hu, the term changes); 1 missing in zh and hu: `<p>{jev_routing}</p>`, a Powermail placeholder in the FlexForm of the five Jev forms, newly in scope through another worker's uncommitted `SiteTranslator`/`TranslationScope` change. A placeholder is the same in every language: identity entries added to `qa2-texts.json`; translated: 0 missing |
| Gap check, whole site (dry run, `--fail-on-missing`) | **0 missing, 0 pending updates in de, zh and hu** (exit 0) |
| Lab unit suite | **OK, 550 tests** |
| Desiderio unit suite | **OK, 1,560 tests** |
| Skillflow unit suite | **OK, 133 tests** (8 new) |
| Caches | `cache:flush --group=pages`; after the XLIFF label change `--group=system` with `cache:warmup --group system` |
| Solr | 55 queue items of the Desiderio site whose pages changed since 2026-12-05 23:55 marked changed and indexed with its worker (scheduler task 2, two runs): **0 pending, 0 errors**. The index has "63 Fluid components" on 7 pages, "PHP 8.5" on `/features/solr/`, "Neun Formulare" on 3 German pages, "laborban" on 66 Hungarian documents; "62 Fluid components" only in the dated v14 blog post; "Acht Formulare" only on `/de/templates/`, where it describes a template's own forms |
| Rendered | `/hu/` footer "AI-átláthatósági tájékoztató"; `/de/` "Neun Formulare"; `/zh/` "9 个表单"; `/de/ai/netresearch-talk/` "Labor"; `/hu/ai/` AI-, ágens, laborban; `/ai/` and `/software/` in the new order |

## Left

- **Poppy card on `/features`** (and the Poppy text on `/resources`): moves with the next `seed-poppy`, after the
  other worker's payload change is settled.
- **Demo news records** (storage 991, 12 rows) still say "37 molecules"/"62", and the demo article "All 8 forms":
  `NewsDemoSeeder` is corrected, but it runs only inside the full styleguide seed. For the next full seed:
  `ddev exec vendor/bin/typo3 desiderio:styleguide:seed`, then the `lab-update` steps that follow it (utility
  translations, Jev examples, films, classic-text, Developer tools, translate, stage wall, the three hub seeders and
  `seed-poppy`).
- **German "Agent-Skills" (page titles) against "Agent Skills" (film titles)** in the memory: one term to choose.
- The Desiderio product film's new take (planning thread).

---

# Round 3 (2026-12-06): "Agent-Skills" and `/features`

Snapshot: **`qa2-round3-before-20261206`**.

- **German "Agent-Skills"**: the three film titles "… : Agent Skills für TYPO3" and the common noun in running text
  and captions ("61 Agent-Skills zeigen Coding-Agenten …", "Agent-Skills bringen Coding-Agenten TYPO3 bei", "die
  Agent-Skills und jede TYPO3-Website") now use the hyphenated compound, 8 memory values in `de.json`. "Agentic
  Skills" stays only where it is the section's English name (page title, navigation, the hub film's heading and
  alt text); these are plain fields that cannot carry `lang`, and in the one running-text place the English source
  itself uses the common noun ("the agentic skills"), so German follows it with "die Agent-Skills" (a `<span
  lang="en">` there would break the memory's markup check, `TranslationMemoryFilesTest`). Caption track changed:
  `ai` (de only; cue times identical, en/zh/hu byte-identical); `films:seed --film=ai`: 1 file, second dry run 0.
- **`/features`**: the other worker's Poppy correction is finished (`qa3-backend-references.md`, C3, written 00:36).
  `seed-poppy` ran (6 updated, 2 created: its payload's Agent Nexus texts, as in the reseed order; second run 0). By
  the shared rule the Poppy card now sits after the four groups and before "Start with the free design system" in
  en, de, zh and hu; on `/resources` the Poppy help text moved before the call to action as well.
- Site translation: 0 missing; gap check **0 missing, 0 pending** in de, zh, hu; Solr: 6 changed page items
  indexed, 0 pending, 0 errors; lab unit suite **OK, 556 tests**.
