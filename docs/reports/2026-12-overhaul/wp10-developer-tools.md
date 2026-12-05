# WP10: Developer tools section on the Desiderio site

Worker report, 2026-12-05 (Opus 5.5, implementation sub-agent). Nothing committed; no Composer, no
`lab-update`, no full reseed or full translation was run. A DDEV snapshot was taken before the first seed:
`wp10-before-developer-tools-20261205`.

## 1. Where the section sits, and why

**Built as briefed: a new top-level section "Developer tools" at `/developer-tools`, right after "Software" in
the main menu.** Seven pages:

| Page | URL | uid (lab) |
|---|---|---|
| Developer tools (overview) | `/developer-tools/` | 10675 |
| OpenIDEA with t3-idea | `/developer-tools/openidea-t3-idea/` | 10676 |
| T3 Code | `/developer-tools/t3-code/` | 10677 |
| Local models (overview) | `/developer-tools/local-models/` | 10678 |
| Inkling Small | `/developer-tools/local-models/inkling-small/` | 10679 |
| Qwen 4 35B | `/developer-tools/local-models/qwen-4-35b/` | 10680 |
| Hardware | `/developer-tools/local-models/hardware/` | 10681 |

The same slugs serve `/de`, `/zh` and `/hu`. In the dropdown, OpenIDEA and T3 Code sit directly below the section
and "Local models" opens a flyout with the three model and hardware pages. With only two tool pages, an extra
"IDE and agents" level would add a click and no order, so I did not add it (addition 2, point 3).

**How the menu is built.** The Desiderio header is the page tree below the site root 505 (HMENU over pages that
are not `nav_hide`), rendered by `SiteHeader.fluid.html`. A script in `desiderio.js` (section 6c, "Priority+
overflow") keeps the bar on one row: items that do not fit move into a trailing "More" disclosure. So the header can
never break onto a second row; the question is which items stay visible. There are no separate mega-menu or
Astryx navigation records for this site.

**Measurement** (Playwright, Chromium, fonts loaded, home page, 2026-12-05; the nav is about 876 px wide at every
desktop width because the header container is capped at `max-w-7xl`):

| Language | At 1280 px, bar after the change | Moved into "More" | Before the change (same algorithm, item widths measured) | Rows / header height |
|---|---|---|---|---|
| en | Elements and themes · Website tools · AI and agents · Software · **Developer tools** | Packages, Pricing and plans, Lab and resources | 5 items: … Software · Packages | 1 / 60 px |
| de | Elemente und Themes · Website-Tools · KI und Agenten · Software · **Entwicklerwerkzeuge** | Pakete, Preise und Tarife, Labor und Ressourcen | 5 items: … Software · Pakete | 1 / 60 px |
| zh | all 8 items, **开发者工具** after 软件 | – | 7 items, all | 1 / 60 px |
| hu | Elemek és témák · Webhelyeszközök · AI és ágensek · Szoftverek · **Fejlesztői eszközök** | Csomagok, Árak és csomagok, Labor és források | 5 items: … Szoftverek · Csomagok | 1 / 60 px |

Item widths at 1280 px: "Developer tools" 143 px, "Entwicklerwerkzeuge" 182 px, "Fejlesztői eszközök" 168 px,
"开发者工具" 108 px; the "More" button 70 px (en, de), 104 px (hu). The result is the same at 1440 and 1920 px.
At 390 px and 412 px (the Pixel 7 project) everything is in the burger panel.

So the header still fits on one row in all four languages, and "Developer tools" is visible in the bar, not in
"More". **The trade-off:** in English, German and Hungarian, "Packages" now goes into "More" (before, it was the
fifth visible item). If the owner prefers Packages in the bar, the fallback of the brief (a group inside
"Software") is a change of the YAML `parent` and the slugs; I did not build it because the brief's condition for
it (does not fit) is not met.

## 2. The pages and their outline

All pages are Desiderio content elements created through DataHandler by `sitepackage:seed-developer-tools`, from
one YAML file per page in `packages/site_package/Resources/Private/Data/Content/developer-tools/`. Each YAML text
carries its English, German ("Sie"), Chinese and Hungarian (formal) version; the translation memory fragments are
generated from it. Every page starts with its hero and ends with "Sources".

1. **Developer tools** (overview): hero · "The tools" (three cards linking the sub-pages) · "What in this lab
   matters to a developer" (table: typo3/cms-core 14.3.12, webconsulting/desiderio 4.39.0, netresearch/nr-llm
   0.55.2, netresearch/nr-mcp-agent 0.40.0, hn/typo3-mcp-server 0.9.8, webconsulting/site-package 14.3.6, with
   what each does here and where the tools meet it) · note "How these pages are written" · Sources.
2. **OpenIDEA with t3-idea**: hero · **"Thank you, Patrick Gaumond"** (highlight, link to the repository) · What
   OpenIDEA is (text + our diagram) · What t3-idea adds (four cards: TypoScript/TSconfig, Fluid, XLIFF labels, TCA /
   Services.yaml / PHP) · Known limits (callout) · Install OpenIDEA (code: Homebrew; text: .dmg, Windows setup.exe /
   MSI / portable zip with the SmartScreen note, Linux requirements; code: apt, dnf, AppImage) · Set up t3-idea
   (how-to steps: open the project, install T3-Idea from Settings › Plugins, let it index, optional MCP) · code:
   `claude mcp add openidea …` · "What we checked in this lab" · Sources.
3. **T3 Code**: hero · **"Thank you, Theo"** · What T3 Code is (text + our diagram) · Install (code: brew cask,
   winget, apt .deb, install.sh; text: install.ps1, AUR, AppImage, Intel Macs, WSL) · Work on a TYPO3 project with
   it (steps: add project, one thread and worktree per task, permission modes, review the diff and commit) · What is
   special and why it helps (six cards, each with a TYPO3 example) · Connect your phone (steps with T3 Connect;
   code: `t3 up --lan` / `t3 pair`; callout with the documented limits) · what the page is based on · Sources.
4. **Local models for TYPO3 work**: hero · three cards (Inkling Small, Qwen 4 35B, Hardware) · Why and when ·
   What a model needs (memory arithmetic, MoE, quantisation; our diagram) · Ways to run a model (table: Ollama
   0.40.21, llama.cpp v1.1.1, MLX 0.32.5 / mlx-lm 0.32.2, vLLM 0.34.0 / SGLang 1.0.0, TensorFold 1.3.10, Unsloth
   0.1.929-beta, with dates) · Install a runtime (code per OS: Ollama, llama.cpp; version check) · The models
   compared (table, incl. Inkling 2 Mini for comparison) · Connect a local model to your tools (coding agent via
   `ollama launch claude`, IDE via MCP, nr-llm adapters `ollama` and `custom`, `host.docker.internal` in DDEV;
   code: curl test) · The people who make local models usable · **"Thank you, Mia"** · cards Unsloth, llama.cpp,
   TensorFold · Sources.
5. **Inkling Small**: hero · What it is (fact table: maker, published, licence, 276B/12B, architecture,
   modalities, context) · callout on Inkling 2 Small / Inkling 2 Mini · Sizes and quantisations (table with
   Hugging Face sizes) · total memory by precision (Unsloth) · Install and run (Mac Studio with mlx-vlm and the
   model card's command; two DGX Sparks with Mia's recipe summarised in our words, with credit to keys/drowzeys as
   the recipe names it; Windows and other Linux: Unsloth, llama.cpp PR 25731 still open; code: Unsloth install) ·
   On TYPO3 tasks (not measured; vendor figure named as such) · Limits · Sources.
6. **Qwen 4 35B**: hero · What it is (fact table) · Sizes and memory (download vs. weights in memory, engram on
   SSD) · total memory by precision (Unsloth) · Install and run (Ollama steps and `ollama run qwen4`; llama.cpp
   v1.1.1+ with the Unsloth command) · recommended settings · Published speeds (Unsloth, MacBook Pro M5 Max 128 GB)
   · On TYPO3 tasks (not measured; first test set named) · Limits · Sources.
7. **Hardware for local models**: hero · how to read the page · Memory arithmetic you can redo (three worked
   examples) · The four machines compared (table) · Mac Studio with 256 GB · Two DGX Sparks with their connecting
   cable · MacBook Pro M5 Max 128 GB (incl. "what it is best used for") · Mac Pro 5,1 with an RTX 3090 (machine vs.
   card, OS and drivers) · Which machine for which job (table) · "Our own numbers follow" · Sources.

**Film place.** No empty player and no placeholder element: `sitepackage:films:seed` puts a film right after the
first element of its `slug` page by default, which here is the hero. A `film.json` with
`"placements": [{"slug": "/developer-tools/…"}]` is all a film needs.

## 3. Sources per page (all read on 2026-12-05; all 55 URLs answered 200 on that day)

Each page lists its sources at the bottom, every entry dated. Summary:

- **Overview**: github.com/l0ng-ai/openidea; github.com/gaumondp/t3-idea; github.com/pingdotgg/t3code;
  github.com/netresearch/t3x-nr-llm (Documentation/Configuration/Adapters.rst of the installed 0.55.2); the lab's
  composer.lock.
- **OpenIDEA**: OpenIDEA README and releases (0.1.57 of 2026-12-03, 0.1.58-nightly.20261204 of 2026-12-05;
  12,757 stars, created 2026-10-21, both via the GitHub API); openidea.sh/en/guide/install;
  openidea.sh/en/guide/mcp; t3-idea README and `plugin/plugin.toml` (0.1.1, author Patrick Gaumond, Apache-2.0,
  `engines.openidea = "^1.19"`); github.com/l0ng-ai/openidea-plugins (the index lists t3idea.t3-idea 0.1.1).
- **T3 Code**: README; releases (0.1.13 of 2026-11-26; 0.1.14 nightly of 2026-12-05; android-beta-846);
  docs/user/install.md, remote-access.md, permission-modes.md, source-control.md; t3.gg (lists "t3 code" among
  what Theo builds); t3.codes.
- **Local models**: ollama.com/library/qwen4 and /tags; docs.ollama.com faq, gpu, openai-compatibility; Ollama
  release notes 0.40.17 to 0.40.21; llama.cpp docs/install.md, README, PR 33626 (merged 2026-12-03; GitHub compare
  shows it in v1.1.1, not in v1.1.0); ml-explore/mlx and mlx-lm, vllm, sglang, unsloth releases;
  TensorFold README and release 1.3.10; unsloth.ai/docs/models/qwen4 and /inkling; Inkling 2 Mini model card;
  mia-ai.net; github.com/MiaAI-Lab.
- **Inkling Small**: huggingface.co/thinkingmachines/Inkling-Small (card; repo size 531.9 GB),
  Inkling-Small-NVFP4 (170.8 GB), mlx-community/Inkling-Small-mxfp4 (140.3 GB, card), unsloth/Inkling-Small-GGUF
  (file sizes per quant), Unsloth Inkling guide, llama.cpp PR 25731 (open), Inkling 2 Small and Mini cards,
  MiaAI-Lab/Inkling-Small-NVFP4-Dual-DGX-Sparks, ollama.com/search?q=inkling.
- **Qwen 4 35B**: huggingface.co/Qwen/Qwen4-35B-A3B (card), -FP8 (60.2 GB), huggingface.co/blog/qwen4, Ollama
  qwen4 tags, Ollama 0.40.21 notes, Unsloth Qwen4 guide and GGUF sizes, llama.cpp v1.1.1, TensorFold 1.3.10.
- **Hardware**: apple.com/mac-studio/specs; apple.com/macbook-pro/specs; support.apple.com 102887 (MacPro5,1 =
  Mid 2010 and Mid 2012, newest macOS Mojave with a Metal card), 112578 (Mid 2010), SP652 (Mid 2012);
  nvidia.com DGX Spark page; nvidia.com RTX 3090 page; CUDA 10.2 release notes (last CUDA for macOS);
  docs.ollama.com gpu (RTX 3090, compute 8.6, driver 550+) and troubleshooting (CPU library without AVX);
  Wikipedia "Advanced Vector Extensions" (Sandy Bridge, Q1 2011, first Intel AVX); Unsloth Qwen4 guide; Inkling 2
  Mini card; Mia's Inkling Small recipe.

Claims from the pasted post: "~60 languages" is confirmed by OpenIDEA's own README ("60+ languages") and kept,
attributed to the README. "12k stars" is replaced by the API figure with its date. "Rust clone of PhpStorm" is not
used; the page says "a desktop IDE … with a Rust core that follows the IntelliJ IDEA way of working", as the README
does, and shows no JetBrains logo or screenshot. "Merging a few existing tools": the t3-idea README says it takes
**no code** from the projects it names as inspiration; the thank-you says Patrick "studied what several existing
TYPO3 tools … offer and brought that scope into one plugin".

## 4. What I verified by running it, and what follows documentation

**Verified on this machine (MacBook Pro, Apple M1 Max, 64 GB; not one of the owner's four machines):**

- OpenIDEA 0.1.57 is installed and running with this lab open; T3-Idea 0.1.1 is installed and listed as active
  (plugin folder and `state.json`). I did not open the IDE's UI or change any setting.
- llama.cpp from Homebrew is installed (`llama-server --version`: 1.1.0, build 12774). It contains the `inkling2`
  architecture but predates Qwen 4 support (v1.1.1). No Ollama, no LM Studio, no model weights (no `.gguf` or
  Hugging Face cache) on the machine. **I did not install anything and downloaded no weights**, so no local
  model answered anything, and the pages say so.
- `host.docker.internal` resolves in this lab's DDEV web container (0.250.250.254; DDEV 1.25.4 with OrbStack).
- Every source URL answered 200 (55 URLs).

**Follows documentation (stated on the pages):** all install steps for OpenIDEA, T3 Code, Ollama, llama.cpp,
Unsloth and mlx-vlm; the t3-idea feature list; T3 Code's phone pairing; every model size, memory figure and
speed (speeds only from Unsloth and Mia, with their conditions); every hardware specification.

**Corrections made against first assumptions while researching:** Inkling Small does not run in any llama.cpp
release or in Ollama (PR 25731 open); the MacBook Pro with 128 GB is necessarily an M5 Max with 40-core GPU
(Apple's spec); in Apple's current line 256 GB in a Mac Studio means M5 Ultra; Unsloth's Qwen "memory" column is
weights with the n-gram table on disk, labelled as such.

## 5. Pictures

**Made (ours, in the site's diagram style, SVG, English labels, credit line "Diagram: webconsulting, from the
projects' documentation (5 Dec 2026)"):** `packages/site_package/Resources/Public/Images/DeveloperTools/`
`openidea-t3-idea.svg`, `t3-code-remote.svg`, `local-model-stack.svg`, imported to
`fileadmin/user_upload/developer-tools/`.

**Not made, and why:** I captured the OpenIDEA window once with `screencapture -l` (no setting changed). It showed
the owner's uncommitted commit view of this checkout, not t3-idea at work, so I deleted it and used nothing. T3 Code
windows were not captured (owner's threads). No product screenshot was faked; no third-party image was copied.

**Screenshots the owner should supply** (put the file into `Resources/Public/Images/DeveloperTools/`, add
`image: {file, alt, caption}` to the named block in the YAML, rebuild the memory, rerun the seeder):

| File (suggested) | Page, block | What it shows |
|---|---|---|
| `openidea-typoscript.png` | openidea, new text block after `t3idea-intro` | A `.typoscript` file of this lab with t3-idea completion or a problem marker open, light theme |
| `openidea-fluid.png` | openidea, same | A Fluid template with ViewHelper completion or go-to-definition |
| `openidea-mcp-settings.png` | openidea, `setup-steps` step 4 | Settings › Agents › MCP › IDE Server with the server on (token not visible) |
| `t3code-demo-threads.png` | t3code, `what` | Two threads on a clean demo TYPO3 project, each in its own worktree |
| `t3code-diff.png` | t3code, `use-steps` step 4 | The diff view of one turn |
| `t3code-phone.png` | t3code, `phone-intro` | The phone app with the same thread (no pairing code visible) |
| `qwen-first-answer.png` | qwen, `ollama-steps` step 3 | Terminal: `ollama run qwen4` answering the TCA question |
| `inkling-mlx-first-run.png` | inkling, `mac-code` | Terminal on the Mac Studio: the mlx-vlm first run |
| `spark-pair.jpg` | hardware, `spark` | The two Sparks with the ConnectX-7 cable (photo) |

## 6. Films (form of `docs/plans/2026-12-05-film-remake.md`, rules R1 to R8)

Numbers in square brackets come from the owner's runs and replace the placeholder before any voice is made
(real-demo rule). Pictures are real runs or our diagrams, English screens.

### `developer-tools` (page /developer-tools), at most 60 s

Purpose: the tools a TYPO3 developer can run around this lab, and where each is explained. For: TYPO3 developers.

| # | Picture | Voice |
|---|---|---|
| 1 | The section page with its three cards, the title over it | Three tools for TYPO3 developers: an IDE that understands TypoScript, one desk for your coding agents, and models that run on your own machine. |
| 2 | OpenIDEA with a TypoScript file of the lab, a t3-idea completion open | OpenIDEA with Patrick Gaumond's t3-idea: completion, navigation and checks for TypoScript, Fluid, labels and TCA. |
| 3 | T3 Code: two threads, each in its own worktree, one diff | T3 Code runs your coding agents side by side, a worktree per task, and shows the diff before anything is committed. |
| 4 | A terminal: `ollama run qwen4` answering a TCA question | And a local model answers TYPO3 questions without sending code anywhere. |
| 5 | The package table of the overview | Each page names the packages of this lab the tools work with. |
| 6 | Close: `brew install --cask t3-code` typing | Every install step is on the pages, for macOS, Windows and Linux. |

### `openidea-t3-idea` (page /developer-tools/openidea-t3-idea), at most 75 s

Purpose: set up OpenIDEA with t3-idea for a TYPO3 14 project. For: TYPO3 developers.

| # | Picture | Voice |
|---|---|---|
| 1 | OpenIDEA with this lab open, a TypoScript problem underlined, the title over it | Your IDE can know TypoScript. OpenIDEA with t3-idea finds an unclosed block before TYPO3 does. |
| 2 | Typed: `page.10 = ` → completion list of object types | Complete object types and properties, and constants from the site settings. |
| 3 | A Fluid template: ctrl-click on a partial opens its file | Jump from a partial, a layout or a ViewHelper straight to its file. |
| 4 | An `LLL:EXT:` key with the hover showing four translations | See every translation of a label, and find the ones a language is missing. |
| 5 | Settings › Plugins with T3-Idea 0.1.1 and its two permissions | It asks for two permissions only: read the project, react to file changes. No network. |
| 6 | Terminal: `claude mcp add openidea …`, then the agent calling `get_file_problems` | Turn on the IDE's MCP server, and your coding agent reads the same problems. |
| 7 | The thank-you card | Built by Patrick Gaumond, shared under Apache 2.0. Thank you, Patrick. |
| 8 | Close: `brew install --cask l0ng-ai/tap/openidea` typing | Install OpenIDEA, then T3-Idea from the plugin list. |

### `t3-code` (page /developer-tools/t3-code), at most 75 s

Purpose: run several coding agents on a TYPO3 project from one desk and a phone. For: TYPO3 developers and agencies.

| # | Picture | Voice |
|---|---|---|
| 1 | T3 Code with two threads on a demo TYPO3 project, the title over it | One desk for all your coding agents, on your own subscriptions. |
| 2 | New thread: typed "Add a TCA column for the teaser image"; a worktree is created | Each task gets its own thread and its own worktree, so agents never overwrite each other. |
| 3 | The second thread fixes a Fluid template at the same time | Two agents, two changes, side by side. |
| 4 | The diff of the TCA change, then "Create pull request" | Review the diff, then commit and open a pull request with one button. |
| 5 | The permission menu set to Supervised; an approval card for `ddev exec …` | For commands that touch the database, the agent asks first. |
| 6 | The phone app shows the same approval card; a tap approves it | And you can approve the next step from your phone. |
| 7 | The thank-you card | Built in the open by Theo and the T3 Tools team, MIT licensed. Thank you, Theo. |
| 8 | Close: `brew install --cask t3-code` typing | Install it on macOS, Windows or Linux. |

### `local-models` (page /developer-tools/local-models), at most 60 s

Purpose: decide when a local model is worth it for TYPO3 work and connect it. For: TYPO3 developers.

| # | Picture | Voice |
|---|---|---|
| 1 | Our stack diagram, the title over it | A model on your own machine keeps client code where it is, and has no meter running. |
| 2 | The memory sum typed: 35 billion × 4 bits ÷ 8 = 17.5 GB | First check the memory: parameters times bits, plus room for the context. |
| 3 | Terminal: `ollama run qwen4`, answer to a TypoScript question | Install a runtime and pull a model: Qwen 4 35B fits a laptop with 32 GB. |
| 4 | nr-llm configuration in the backend with the Ollama adapter and `host.docker.internal` | Point nr-llm in TYPO3 at it, and the AI chat uses the local model. |
| 5 | The thank-you card for Mia | Recipes and measurements by people like Mia's AI Lab make the bigger models runnable. Thank you, Mia. |
| 6 | Close: `curl -fsSL https://ollama.com/install.sh \| sh` typing | Install steps for macOS, Windows and Linux are on the page. |

### `inkling-small` (page /developer-tools/local-models/inkling-small), at most 75 s

Purpose: what it takes to run Inkling Small locally. For: TYPO3 teams with a large-memory Mac or two DGX Sparks.

| # | Picture | Voice |
|---|---|---|
| 1 | Mac Studio terminal: the mlx-vlm first run answering, the title over it | Inkling Small, Thinking Machines' open model, on hardware that fits on a desk. |
| 2 | The size table | 276 billion parameters, 12 billion active. At four bits it needs 132 to 170 gigabytes. |
| 3 | Mac Studio: `mlx_vlm.generate … Inkling-Small-mxfp4`, memory in Activity Monitor at [x] GB | On a Mac Studio with 256 gigabytes, the MXFP4 build runs with MLX. |
| 4 | Two DGX Sparks, the cable; the server log of Mia's recipe starting with TP 2 | On two DGX Sparks, Mia's recipe splits it across both, joined by their ConnectX cable. |
| 5 | A TYPO3 question and its answer, timed: [x] tokens per second | Our first TYPO3 test: [result]. |
| 6 | The limits callout | It does not run in llama.cpp or Ollama yet. |
| 7 | Close: the recipe's GitHub page | The recipe and every source are linked on the page. |

### `qwen-4-35b` (page /developer-tools/local-models/qwen-4-35b), at most 75 s

Purpose: run Qwen 4 35B locally for coding and TYPO3 questions. For: TYPO3 developers with a 32 GB machine or more.

| # | Picture | Voice |
|---|---|---|
| 1 | Terminal: Qwen 4 answering a TCA question, the title over it | Qwen 4 35B: a one-million-token model that runs on your laptop. |
| 2 | The facts table | 35 billion parameters, three billion active per token, Apache 2.0. |
| 3 | `ollama run qwen4` downloading [37] GB, then the prompt | With Ollama it is one command. |
| 4 | Typed: "Write a TCA select column with selectSingle for TYPO3 14"; the answer | Ask it a TYPO3 question, and check the answer against the docs. |
| 5 | `llama-server -hf unsloth/…UD-Q4_K_XL` starting; tokens per second [x] on the owner's MacBook Pro | With llama.cpp you choose the build: on our MacBook Pro it writes [x] tokens a second. |
| 6 | Claude Code started with `ollama launch claude --model qwen4` | Use it as your coding agent's local model. |
| 7 | Close: `ollama run qwen4` typing | Steps for macOS, Windows and Linux are on the page. |

### `hardware` (page /developer-tools/local-models/hardware), at most 75 s

Purpose: which of four machines runs which model, and which job each one suits. For: teams buying or reusing hardware for local models.

| # | Picture | Voice |
|---|---|---|
| 1 | The four machines in one shot, the title over it | Four machines, four jobs for local models. |
| 2 | The memory sum on screen | It starts with memory: the model file plus room for context must fit. |
| 3 | MacBook Pro: Qwen 4 completing code in the IDE, [x] tokens per second | The MacBook Pro with 128 gigabytes carries Qwen 4 as your coding agent's model. |
| 4 | Mac Studio: Inkling Small answering, memory at [x] GB | The Mac Studio with 256 gigabytes runs the largest model alone, quietly. |
| 5 | Two Sparks and cable; the nr-llm endpoint answering several requests | Two DGX Sparks joined by cable serve the whole team, all day. |
| 6 | Mac Pro 5,1 with the RTX 3090 under Linux, `nvidia-smi` | And an old Mac Pro with an RTX 3090 becomes a CUDA test bench under Linux. |
| 7 | The "which machine for which job" table | Our own numbers for each machine are on the page. |

## 7. Measurements the owner would take (so the pages can show the owner’s own numbers)

Per machine, note: date, OS version, runtime and version, model build, context size, `--parallel`, and the output.

| Machine | Command | Note |
|---|---|---|
| all | `ollama --version`, `llama-server --version` | versions (llama.cpp must be v1.1.1+ for Qwen 4) |
| MacBook Pro M5 Max 128 GB | `ollama run qwen4 --verbose` with a 512-token and a 4,096-token prompt | eval rate (tokens/s), prompt eval rate, load time; Activity Monitor memory |
| MacBook Pro | `llama-bench -hf unsloth/Qwen4-35B-A3B-GGUF:UD-Q4_K_XL -p 512 -n 128` (llama.cpp v1.1.1+) | pp512 and tg128; compare with Unsloth's 91.2 tok/s |
| Mac Studio 256 GB | `system_profiler SPHardwareDataType` (chip only) | which chip: M5 Ultra or older |
| Mac Studio | `mlx_vlm.generate --prompt "…" --model mlx-community/Inkling-Small-mxfp4 --max-tokens 256` | tokens/s, peak memory; whether the installed mlx-vlm already includes Inkling |
| Mac Studio | `ollama run qwen4:35b-a3b-bf16 --verbose` | BF16 speed for comparison |
| 2× DGX Spark | `nvidia-smi`, `free -g` on each | 128 GB or 64 GB version |
| 2× DGX Spark | Mia's `start_sglang.sh`, then the recipe’s benchmark or `python -m sglang.bench_serving` at concurrency 1, 4, 16 | tokens/s per user and total, KV cache size from the log |
| 1× DGX Spark | `ollama run qwen4 --verbose` | single-Spark Qwen speed |
| Mac Pro 5,1 + 3090 | which OS installs and boots (Ubuntu version / Windows version), `nvidia-smi` driver version | whether the driver loads on this tower |
| Mac Pro | `ollama run qwen4:35b-a3b-q4_K_M --verbose` vs. llama.cpp CUDA build with `UD-IQ4_XS` | does the GPU path work without AVX (`ollama ps` shows GPU vs. CPU) |
| all | the TYPO3 test set: 10 questions with known answers (TCA select, TypoScript PAGEVIEW, Fluid f:link.page, XLIFF, Services.yaml attribute), scored right/wrong | the "On TYPO3 tasks" callouts |

## 8. Tests

- **Unit suite** (`ddev exec vendor/bin/phpunit -c Build/UnitTests.xml`): 475 tests, 54,378 assertions, 2 failures, both in
  `NetresearchTalk\TalkPayloadTest` (`testTheAttributionNamesSpeakerEventAndAllFourSources`,
  `testTheSourcesLinkDirectlyToTheTechnicalBackup`): the Netresearch payload in the working tree now points at
  `lufox-digital.github.io` instead of `netresearch.github.io`. That file was changed by another worker; I did not
  touch it. New: `Tests/Unit/DeveloperTools/DeveloperToolsPayloadTest.php`, 14 tests, 4,913 assertions, green
  (source consistency, page tree and slugs, pages before content and every `@` reference resolvable, fields per
  element type, hero first and sources last, dated sources with valid URLs, the three thank-yous and their links,
  no owner name in the payload, card grids without orphans and known icons, every collection linked in order, the
  full site memory translating every text as the YAML says for de/zh/hu, formal German). The existing
  `TranslationMemoryFilesTest` covers the three new fragments (markup, code and links kept).
- **PHPStan** (`phpstan.neon`) on the new classes, script and test: no errors.
- **Memory in sync**: `ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --check`
  passes (425 entries per language; texts the site memory already had are reused, not duplicated).
- **Seeder idempotency**: first run 404 records created, 3 files, 125 moves; second run and every run since:
  0 updated, 0 created, 0 moves.
- **Translation**: `sitepackage:content:translate --site=desiderio --pages=10675 --recursive --fail-on-missing`:
  7 pages and 118 records per language, **0 missing texts** in de, zh and hu (3 min 49 s for the first run).
- **Playwright** `Tests/E2E/developer-tools.spec.js`: **120 passed** (1.0 min, and again 46 s in the final run; one run started right after a page-cache flush had 5 failures that I did not capture and that did not recur), both projects (chromium-desktop,
  chromium-mobile): 7 pages × 4 languages: status 200, one h1, the menu entry present, "Sources" present, axe
  (wcag2a/2aa/21aa/22aa) without serious or critical findings, no console error, no failed request to the lab;
  no horizontal overflow at 390 px; per language at 1280 px: Developer tools in the bar (not in More), one row.

## 9. Files changed

New:
- `packages/site_package/Classes/Command/SeedDeveloperToolsCommand.php` (`sitepackage:seed-developer-tools`)
- `packages/site_package/Classes/DeveloperTools/DeveloperToolsPayload.php`
- `packages/site_package/Resources/Private/Data/Content/developer-tools/{10-overview,20-openidea,30-t3code,40-local-models,50-inkling-small,60-qwen-4-35b,70-hardware}.yaml`
- `packages/site_package/Resources/Private/Data/Translations/desiderio/{de,zh,hu}.d/developer-tools.json` (generated)
- `packages/site_package/Build/Scripts/build-developer-tools-memory.php`
- `packages/site_package/Resources/Public/Images/DeveloperTools/{openidea-t3-idea,t3-code-remote,local-model-stack}.svg`
- `packages/site_package/Tests/Unit/DeveloperTools/DeveloperToolsPayloadTest.php`
- `Tests/E2E/developer-tools.spec.js`
- this report

Changed:
- `.ddev/commands/host/lab-update`: one step "Developer tools section" after `sitepackage:classic-text:convert`
  and before the translation step (the file had uncommitted changes by another worker; I only added these lines).

Database / files (lab only): pages 10675–10681 and their translations, 118 elements and items per language,
`fileadmin/user_upload/developer-tools/` (three SVGs; untracked in git like other `user_upload` content: the planning
thread decides whether it belongs in the commit).

Not touched: `.openidea/`, `CHANGELOG.md`, `README.md`, `docs/plans/*`.

**Proposed addition to `docs/content/seeding.md`** (table row and order step, for the planning thread):

> | Developer tools section (`/developer-tools`, after `/software` in the main menu: OpenIDEA and t3-idea, T3 Code,
> local models, Inkling Small, Qwen 4 35B, hardware) | `packages/site_package/Resources/Private/Data/Content/developer-tools/*.yaml` (all four languages in one file per page; the memory fragments `<lang>.d/developer-tools.json` are generated with `Build/Scripts/build-developer-tools-memory.php`), diagrams in `Resources/Public/Images/DeveloperTools` | `sitepackage:seed-developer-tools` |
>
> 4b. `ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools` (after 1, before 5; a second run reports 0 changes;
> `--dry-run`; `--allow-production` on production). After editing a YAML file: run the memory script, then the seeder,
> then `sitepackage:content:translate --site=desiderio --pages=<overview uid> --recursive`.

## 10. Proposed changelog text

> **Developer tools section on the Desiderio site.** A new main-menu section `/developer-tools` after Software,
> in English, German, Chinese and Hungarian: OpenIDEA with Patrick Gaumond's t3-idea plugin (with a thank-you),
> T3 Code (with a thank-you to Theo, including how to connect a phone), and local models for TYPO3 work: an
> overview with runtimes and install steps for macOS, Windows and Linux, pages for Inkling Small and Qwen 4 35B, and
> a hardware page with four worked examples (Mac Studio 256 GB, two DGX Sparks, MacBook Pro M5 Max 128 GB,
> Mac Pro 5,1 with RTX 3090) and a thank-you to Mia's AI Lab. Every fact is sourced and dated (5 December 2026);
> numbers not measured in the lab are marked as published by others. Seeded by `sitepackage:seed-developer-tools`
> from one YAML file per page; `ddev lab-update` runs it before the translation step.

## 11. Open questions

1. **"Mia and the others from this gang" / "Mia's recipe"**: identified with good confidence as **Mia's AI Lab**
   (mia-ai.net; GitHub MiaAI-Lab; Hugging Face Mia-AiLab; X @MiaAI_lab), who published
   `Inkling-Small-NVFP4-Dual-DGX-Sparks` (2026-07-30), an SGLang recipe for exactly the owner's pair of Sparks,
   plus Inkling 2 Small and Inkling 2 Mini recipes. Credited and thanked on the local-models page; the recipe is
   summarised in our words and linked (its repository has no licence file; the README calls the scripts MIT). Mia's
   profile also hosts "DERISKED", "Ablit" and "uncensored" model variants; the pages link none of them.
   **Owner: please confirm this is the Mia you meant.** The pages use no pronoun for Mia; Mia's own pages state none.
2. **"Arthur Ash (?)"**: not identified with confidence; no credit on the pages. Candidates, by likelihood:
   - **Ash Hart** (GitHub `ashhart`, name shown "Ash", TensorFold Labs LTD, tensorfold.dev; Ko-fi `ashxhart`):
     author of TensorFold, the engine "powering" several of Mia's recipes; release 1.3.10 of today serves Qwen4-35B-A3B.
     TensorFold appears on the local-models page as a project card only.
   - **keys** (GitHub `drowzeys`): origin of the runtime Mia's Inkling Small recipe wraps (credited there and on the
     Inkling page, as the recipe credits it).
   - **Jürgen Schmied**: named in Mia's Inkling 2 Mini recipe as author of TensorFold's Inkling 2 Mini CUDA engine.
   If the owner confirms Ash Hart, the thank-you can be added next to Mia's in one YAML block.
3. **Which "Inkling small"?** The page covers *Inkling-Small* (July 2026, 276B) as named. Since then Thinking
   Machines published *Inkling 2 Small* (594B, data-centre hardware) and *Inkling 2 Mini* (26B, runs on a laptop and
   one Spark, in Ollama since 0.40.17). Both are mentioned. If the owner meant Inkling 2 Mini as the laptop model, it
   deserves its own page.
4. **The owner's machines**: which chip the Mac Studio has (256 GB exists as M5 Ultra in the current line; older
   models differ in bandwidth), whether the Sparks are the 128 GB version (64 GB exists), and whether the MacBook Pro
   is the M5 Max 40-core GPU (the only 128 GB option). The page states its assumptions.
5. **Mac Pro 5,1 + RTX 3090**: which OS and driver run on it, how the card is powered in that tower, and whether
   the runtimes use the GPU on its pre-AVX Xeons are not documented by the vendors; the page says these follow.
6. **T3 Code's phone connection** is documented (T3 Connect, LAN/Tailscale pairing). The free T3 Connect plan's
   host limit (3) and account sign-in are the owner's decision; I signed in to nothing.
7. **Header trade-off**: "Packages" moves into "More" in en/de/hu at desktop widths. Keep, or move the section into
   "Software" as a group?
8. **Unit suite**: the two `TalkPayloadTest` failures come from the Netresearch payload change in the working tree
   (another worker), not from this package.
