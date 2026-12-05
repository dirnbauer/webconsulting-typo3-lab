# WP17: The Inkling Small and Qwen 4 35B pages, rewritten

Worker report, 2026-12-05 (Opus 5.5, implementation sub-agent). Nothing committed, pushed or tagged. No Composer, no
`lab-update`, no full reseed, no full `cache:flush` (only the cache tags `pageId_10679` and `pageId_10680`). DDEV
snapshot before the first seed: `wp17-before-inkling-qwen-20261205`. The original YAML files are saved in
`~/lab-backups/2026-12-05/wp17/`, with the three delete payloads used for stale elements.

Scope: the brief named the Inkling page; the follow-up message added the Qwen page ("improve this like inkling"). Both
are rewritten in one structure. Nothing on these pages was run on the owner's machines; this machine (MacBook Pro M1
Max, 64 GB) ran no model for this work package.

## 1. Outline as built

Both pages have the same parts in the same order, the same section titles and the same table columns.

| # | Part | Inkling Small (`/developer-tools/local-models/inkling-small/`, uid 10679) | Qwen 4 35B (`/developer-tools/local-models/qwen-4-35b/`, uid 10680) |
|---|---|---|---|
| 1 | Hero | name, one sentence: what it is, who can run it | same |
| – | "On this page" | jump links: machines, Mac, two Sparks, speeds, TYPO3, limits | jump links: machines, macOS, Windows, Linux, one DGX Spark, use it, speeds, TYPO3, limits |
| 2 | The numbers at a glance | `desiderio_stats`, 6 figures, each with source | same |
| 3 | Can my machine run it? (`#machines`) | table Machine / Runs it? / Build and runtime / Memory arithmetic; note "How to read the last column" + button to the hardware page | same columns and note |
| – | "Read this first" | steps follow the documentation of 5 Dec 2026; not run on our machines | same, plus the one measurement F7 took (Ollama download) |
| 4 | Install (`#install-mac`) | Mac Studio: 7 steps (check, install mlx-vlm, download and first run, serve, connect, memory, remove) + "If it does not work on the Mac" | `#install-macos`, `#install-windows`, `#install-linux`: 5 steps each (check, Ollama, download and run, llama.cpp with a chosen build, remove); `#install-spark` (one DGX Spark); `#use`: 4 steps for every system (first TYPO3 question, endpoint and context length, coding agent and nr-llm, memory), model-card settings, "If it does not work" |
| 5 | Two DGX Sparks (`#install-sparks`) | credit to Mia’s AI Lab and keys (drowzeys), SGLang’s own verified two-Spark route linked; "What you need"; 9 steps (cable, network, SSH/SSHFS, weights, recipe and its settings, start, check, connect, stop); "If it does not work on the Sparks" | – (Qwen fits one Spark) |
| 6 | Speeds others have published (`#speeds`) | table Who / Hardware / Build and settings / Result / Date + the settings behind them; why 24 and not 34 tokens/s | same columns; Unsloth’s numbers |
| 7 | On TYPO3 tasks (`#typo3`) | not measured; the test named | same |
| 8 | Limits, licence and sources (`#limits`) | limits, licence paragraph (incl. why no logo), the newer family models in two lines, sources | limits, licence paragraph, sources |

**Layout decisions.**
- **No tabs.** Desiderio’s tab element (`desiderio_tabs`) holds rich text only, and its panel ids are built from the record uid
  (`tab-{uid}-{index}`), so a tab cannot be linked by a stable address. Each route is a section with its own anchor,
  and the jump links sit right under the hero (they are rewritten by the RTE to `t3://page?uid=current#…`, which keeps
  them language-aware; the YAML stores that form).
- **Steps as text + code elements, not the how-to-steps element.** A first build put the commands as `<pre>` inside
  `desiderio_howtosteps`. Desiderio styles no `<pre>` inside that element: commands were cut off at 390 px. The
  frontend also auto-linked URLs in inline `<code>` and printed `http://localhost:8080/v1` as “localhost/v1” (port
  lost). Now each step is a text element with the heading “Step N: …”, and its commands are a `desiderio_codeblock`
  (copy button, scrolls sideways). The code blocks carry frame `muted`, so the corporate template draws no section
  seam between a step’s text and its commands. URLs appear only in code blocks.
- **Short table cells.** `desiderio_datatable` does not wrap cells; sentences ran off at 1280 px. Tables now hold
  one-line entries; the explanations are in the note under each table. The "What you need" list for the Sparks is a
  text element.
- **Stats.** The site’s counter animates the first number of each value and re-formats it in the page language
  (`140,3 GB` in German); values under ten (Apache 2.0) stay as they are.

## 2. Code changes (additive)

- `Classes/DeveloperTools/DeveloperToolsPayload.php`: new block type `stats` → `desiderio_stats` with items in
  `stats_stats` (value, label, description; translated like cards and steps); optional `frame` on `code` blocks →
  `tt_content.frame_class`. Nothing else changed; other pages’ YAML is unaffected.
- `Tests/Unit/DeveloperTools/DeveloperToolsPayloadTest.php`: the field list knows `desiderio_stats` and
  `frame_class` on code blocks.
- `Resources/Private/Data/Content/developer-tools/50-inkling-small.yaml`, `60-qwen-4-35b.yaml`: rewritten.
- `Resources/Private/Data/Translations/desiderio/{de,zh,hu}.d/developer-tools.json`: regenerated with the memory script.
- Database: stale elements of the old pages (12 + 2 + 1 Inkling, 10 Qwen) deleted through `sitepackage:content:apply`
  with action `delete`, because the seeder creates and orders but never removes. **Proposal:** the seeder should
  delete `devtools:<page>:*` elements whose block id left the YAML; today every block removal needs a manual payload.
- Screenshots: `docs/reports/2026-12-overhaul/img-wp17/` (24 files: both pages × en/de/zh/hu × light/dark × 1280 px, and
  en/de × light/dark × 390 px). The check script is `var/wp17-check.mjs` (git-ignored); its JSON results are
  `var/wp17-inkling.json`, `var/wp17-qwen.json`.

## 3. Every figure with its source (all read 2026-12-05)

### Inkling Small

| Figure | Value | Source |
|---|---|---|
| Parameters | 276 billion, 12 billion active | model card thinkingmachines/Inkling-Small |
| Context | 1,048,576 tokens | `config.json` (`text_config.model_max_length`); Unsloth guide “Maximum context window: 1,048,576”. The model card itself names no context length. |
| Mac download | 140.3 GB | HF API, mlx-community/Inkling-Small-mxfp4 (sum of files) |
| Spark download | 170.8 GB | HF API, thinkingmachines/Inkling-Small-NVFP4 |
| Memory at 4 bits | 132–170 GB | Unsloth Inkling guide, hardware table |
| Licence, date | Apache 2.0; repository created 2026-07-27 | model card; HF API `createdAt` |
| 2-bit GGUF / 2-bit total | 87.9 GB / 89 GB | HF API unsloth/Inkling-Small-GGUF; Unsloth table |
| Draft model | 1.8 GB | HF API RadixArk/Inkling-Small-DSpark-Preview (Mia’s README says “~5 GB”) |
| Docker image | about 43 GB, about 473 MB of it keys’s | keys’s README |
| mlx-vlm | Inkling code in every wheel from 0.6.7 (2026-07-23); current 0.8.3 (2026-12-04) | PyPI JSON and the published wheels (inspected, not run) |
| MLX requirements | macOS ≥ 14, Python ≥ 3.10, Apple silicon | MLX install docs |
| Wired-memory limit | `sudo sysctl iogpu.wired_limit_mb=N`, macOS 15+ | mlx-lm README (not in mlx-vlm’s) |
| mlx-vlm server | port 8080, host 0.0.0.0 by default, `/health`, `/v1/chat/completions` | mlx-vlm README (PyPI description of 0.8.3) |
| DGX OS / CUDA / driver | 7.6.0 / 13.0.3 / 580.178.04 | NVIDIA DGX Spark release notes |
| Cables | Amphenol NJAAKK-N911, NJAAKK0006; Luxshare LMTQF022-SD-R; ≥ 200 Gb/s | NVIDIA DGX Spark User Guide, ConnectX-7 networking |
| Interface names | head `enp1s0f1np1` (right port), worker `enp1s0f0np0` (left port) | Mia’s defaults + NVIDIA’s correspondence table |
| Speeds | 23.9 tok/s pooled open-ended (code 26.0, chat 23.2), ~13 without draft; legacy 34.3 withdrawn | keys’s README, correction of 2026-08-01 |
| Speeds | 33.9 / 24.9 / 18.8 / 11.9 tok/s per stream at 1/2/4/8 streams, 74.9 aggregate at 8 | Mia’s `bench.png` (README of 2026-08-02) |
| KV cache | 1,142,712 tokens (Mia) vs 1,082,627 at 1M context (keys) | the two READMEs |
| SWE-bench Verified | 80.2 % (bash-only harness) | model card |

### Qwen 4 35B

| Figure | Value | Source |
|---|---|---|
| Parameters | 35 B, 3 B active, + 20 B n-gram embedding, + 2 B MTP | model card |
| Context | 1,048,576 | model card |
| Ollama download | 37.0 GB = 36,981,025,185 bytes | measured in this lab by F7 (registry manifest), 2026-12-05; Ollama tags page “36GB – 37GB” |
| llama.cpp download | 36.2 GB, 24.7 GB in memory | HF API; Unsloth quant table |
| UD-IQ4_XS | 32.0 GB download, 20.5 GB in memory | Unsloth quant table |
| Memory at 4 bits | 21–25 GB | Unsloth guide |
| BF16 | 113.7 GB (HF), 114 GB (Ollama tag) | HF API; Ollama tags |
| Licence, date | Apache 2.0; repository created 2026-12-03 | model card; HF API |
| Ollama | 0.40.21 (2026-12-04) first with Qwen 4; `ollama show` “requires 0.40.21” | Ollama release notes; F7 `10-ollama-show.txt` |
| Ollama requirements | macOS 14+; Windows 10 22H2+, NVIDIA driver 551.61+, ≥ 4 GB; default context 4,096 | docs.ollama.com macos / windows / faq |
| llama.cpp | v1.1.1 (2026-12-04) includes PR 33626; Homebrew stable 1.1.1; `llama-server` default port 9931 | GitHub release; formulae.brew.sh; server README at v1.1.1 |
| Speeds | MLX 75 / 69 tok/s (512 / 4,096 prompt; 35.0 / 36.2 GB peak); llama.cpp 91.2, MTP 118.5 (M5 Max); 62.8 / 81.3 (“RTX Spark”); 174.9 / 224.0 (RTX 5090) | Unsloth guide, updated 2026-12-04 |

## 4. What changed against the old pages, and since the first reading on 5 December

**Contradicts the old Inkling page:**
1. **“About 34 tokens per second per user at moderate load” is wrong.** keys (whose runtime Mia wraps) withdrew 34.3
   tok/s on 1 August 2026 as unrepresentative and advises planning with about 24 tok/s; Mia’s own chart shows 33.9
   only for one request at a time (24.9 at two, 18.8 at four).
2. **“The model card asks for the mlx-vlm pull request: check the release notes.”** Outdated: every mlx-vlm release
   since 0.6.7 (23 July 2026) contains the Inkling code; the card’s note predates it.
3. “Context: 1 million tokens, according to Unsloth” → now sourced to the model’s `config.json` (1,048,576).

**Contradicts the old Qwen page:** BF16 repository 113.7 GB (old page 112.8 GB). The old page’s claim “runs on a
laptop with 32 GB” holds only for llama.cpp with the n-gram table on SSD (24.7 GB in memory); Ollama’s 37 GB build is
not documented to do that, and the page now says so.

**New since the first reading (WP10):** SGLang’s cookbook lists a verified two-Spark setup with its own image
`lmsysorg/sglang:dev-inkling-small-dgx-spark`; Ollama 0.40.22-rc0 appeared today (pre-release, not used); Unsloth’s
Qwen guide (updated 4 Dec) adds MTP numbers, an “RTX Spark” row, engram swaps and a patch module for MLX;
huggingface_hub 2.6.0 (4 Dec). **Unchanged:** llama.cpp PR 25731 is still an open draft (last updated 14 Nov 2026),
so no llama.cpp release or Ollama runs Inkling Small; Mia’s repository has had no commit since 2 August; the HF file
sizes of all Inkling builds are as read in the morning.

## 5. The logo: decision and terms found

**No logo is used on either page.**
- **Thinking Machines Lab:** the site shows the name as a text wordmark set in a web font; there is no logo file, no
  press kit or brand page (`/brand`, `/press`, `/media`, `/press-kit` answer 404). The only images are a plain square
  favicon and a 200 × 200 raster avatar of the wordmark on Hugging Face (not sharp at display sizes, white background).
  Their terms of service (`thinkingmachines.ai/legal/terms/`, “Publicity”) say neither party may use the other’s
  trademarks, logos and brand features “in any promotion, marketing, publication or press release without the prior
  written consent”. That binds customers of their services; I could not rule out that the owner is one, and a page in
  the lab is a publication. Trademark filings exist for THINKING MACHINES (Justia).
- **Qwen:** no logo file or brand guidelines from the Qwen team or Alibaba were found (qwen.ai, model card, HF org).
  Only profile pictures exist (HF avatar 200 × 200 WebP on a tinted background); copies on lobehub, toolradar etc. are
  third-party and not usable.
- **Apache 2.0, § 6** (both models) grants no trademark rights beyond describing the origin of the work.
- The licence paragraph on each page says this in one sentence. **To add logos:** ask Thinking Machines (written
  consent and a vector file) and the Qwen team (a file and usage terms). A logo then goes into
  `Resources/Public/Images/DeveloperTools/` and a text block with `image: {file, alt, caption}` after the hero.

## 6. What the sources leave undocumented or contradict (stated on the pages)

- Mia’s README: 64 GB per Spark (the build is 170.8 GB, so 2 × 64 GB cannot hold it; keys says 128 GB); JetPack 6.2 /
  L4T (Jetson software; keys and NVIDIA say DGX OS); “100 GbE” (NVIDIA: 200 Gb/s); “~5 GB” draft (1.8 GB on HF);
  “50+ GB of weights” (170.8 GB); quick start clones a placeholder `<your-org>` address; lists IPs and interfaces as
  environment variables, but `start_sglang.sh` hard-codes them (only WORKER_USER, SGLANG_PORT, DIST_PORT, HF_CACHE,
  SGLANG_IMAGE, UPSTREAM_IMAGE, NODES and the tunables are overridable); the script header says port 30000, the
  script and README use 8888; uses `huggingface-cli` (HF docs now describe `hf`).
- NVIDIA’s playbook advises the same QSFP port on both Sparks; Mia’s defaults use different ports.
- The KV-cache size differs between Mia (1,142,712) and keys (1,082,627 at 1M context).
- Unsloth’s Inkling llama.cpp build: `gh pr checkout 25731` is run outside the cloned folder, the binaries are copied to
  `llama.cpp/` but run as `./build/bin/llama-cli`. Not on the page (the GGUF route is only named as not working).
- Neither Inkling card shows an example answer or a load time; mlx-vlm documents no expected output for the first run.
- Ollama does not document whether it keeps Qwen 4’s n-gram table on disk.
- Unsloth calls a test machine “RTX Spark (128 GB)” without saying whether it is a DGX Spark.
- The Windows `llama-server` command is Unsloth’s Unix command on one line (same flags); this is said on the page.
- `ollama show qwen4` prints quantization `nvfp4` for the tag `35b-a3b-q4_K_M` (F7); not on the page.

## 7. Checks

| Check | Result |
|---|---|
| Unit suite `ddev exec vendor/bin/phpunit -c Build/UnitTests.xml` | **OK, 478 tests, 56,463 assertions** (one failure on the way: the German formality check matched “dir” in `--local-dir`; the German sentence was rephrased) |
| PHPStan on `Classes/DeveloperTools` and its test | no errors |
| Translation: `sitepackage:content:translate --site=desiderio --pages=10679,10680 --fail-on-missing` | **0 missing texts** in de, zh, hu |
| Memory script `--check` | in sync (483 entries per language) |
| Seeder idempotency | second run: 0 updated, 0 created, 488 unchanged, 0 moves |
| Own Playwright check, both pages × 4 languages × light/dark (via the site’s `d-theme`) × 1280/390 px = 32 views | status 200, one h1, no heading jumps, **no horizontal overflow**, every code block `overflow-x: auto`, dark class applied in dark runs, no console error |
| axe (wcag2a/2aa/21aa/22aa), en and de at 1280 px | **0 violations** on both pages |
| Keyboard: focus the first install jump link, Enter | hash `#install-mac` / `#install-macos`, section top at 93 px below the sticky header, all 4 languages |
| Links in the main column | **Inkling 60, Qwen 69 unique, all 200** |
| WP10’s spec `Tests/E2E/developer-tools.spec.js` | **120 passed** (both projects, all 7 pages × 4 languages) |

**Read as a developer.** As a Mac Studio owner: from an empty Mac to a served endpoint without leaving the page. Added
after the read: what to do when `python3` is older than 3.10. Open: the expected first answer is not documented, so
the page says only “a text answer”. As a two-Spark owner: cable, addresses, SSH, weights, recipe settings, start,
byte-exact check and stop are all on the page with their commands. Added: keys’s virtual-environment line for `hf`
(a plain `pip install` may be refused on DGX OS), and the warning that the README’s variables are hard-coded in the
script. The one thing a reader still has to look up is how to enable RoCE if the playbook’s defaults do not do it:
neither NVIDIA’s two-Spark playbook nor Mia documents a command for it.

## 8. Qwen measurements (F7)

At the time of the last seed, `films-f7-developer-tools-films.md` had only the download measurements (used: 37.0 GB,
36,981,025,185 bytes, about 12 min at 40–54 MB/s) and `ollama show`. Speed, load time, peak memory and the TYPO3 test
set were still “to follow”. The seeded Qwen page therefore has published speeds only. Its speed table, the line
“Our own numbers … will follow in this table” and the “On TYPO3 tasks” callout are the places for them. **To add when
F7 delivers:** a row “This lab | MacBook Pro M1 Max, 64 GB | Ollama 0.40.21 qwen4 / llama.cpp 1.1.1 UD-Q4_K_XL, context
… | … tokens/s (512 / 4,096 prompt), peak … GB | 5 December 2026”; the score and the questions it got wrong in
`typo3`; corrections to steps that did not work as written. Then rebuild the memory, seed, translate page 10680.

## 9. Facts in the WP10 film table (section 6) that this rewrite changes

- **inkling-small, scene 3:** “the MXFP4 build runs with MLX” → with mlx-vlm 0.8.3 (any release since 0.6.7); no PR needed.
- **inkling-small, scene 4:** the pair should be described with the corrected speed: about 24 tokens/s for
  open-ended work (keys), not 34. If the film shows the recipe log, the success line is “SGLang + DSpark is up and
  running!” with “Parallel: TP=2 nnodes=2”; the port is 8888.
- **inkling-small, scene 1/7:** the page now has the step sections; “the recipe and every source are linked” still holds.
- **qwen-4-35b, scene 3:** the download is 37.0 GB (measured), not “[37]”.
- **qwen-4-35b, scene 5:** llama.cpp v1.1.1 is the minimum (Homebrew ships it); the command is Unsloth’s, unchanged.
- **qwen-4-35b, scene 6:** `ollama launch claude --model qwen4` is unchanged; Ollama’s default context of 4,096
  tokens is too small for a coding agent (FAQ), which the page now says.
- **hardware, scene 5 / local-models:** unchanged.

## 10. What should carry over (both pages now share it)

Same eight parts and anchors (`machines`, `install-…`, `speeds`, `typo3`, `limits`); same stats band of six; the
same table columns; one “Read this first” callout; steps as “Step N: …” text plus muted code block; one “If it does not
work” callout per route, built only from failures the sources name; the licence paragraph explaining the missing
logo. The hardware page’s Inkling row and the overview’s Inkling card are still correct; the hardware page could
link `#machines` of both model pages.

## 11. Open points for the owner

1. **Logos:** ask Thinking Machines and the Qwen team for permission and files (section 5).
2. **Measure on the owner's machines:** Mac Studio with mlx-vlm (`mlx_vlm.generate … Inkling-Small-mxfp4`: load time,
   tokens/s, peak memory, whether the wired-limit warning appears); the Spark pair with Mia’s recipe (tokens/s for 1,
   4 and 8 requests, the KV-cache line of the log, which ports and addresses were changed, whether RoCE needed a
   step); the TYPO3 test set on both models.
3. **F7’s Qwen numbers** go into the Qwen page when they exist (section 8).
4. **Seeder:** decide whether it should delete elements whose block left the YAML (section 2).
5. The Mia recipe’s README errors (section 6) could be reported to Mia’s AI Lab; I did not contact anyone.

---

# Round 2: design (2026-12-05, evening)

Same rules as round 1: nothing committed, lock taken for every seed, no full cache flush (only the cache groups
`pages` and `system`, after TCA and TypoScript changes), no Composer, no `lab-update`. Machine load was 7 to 92 during
the work; browser runs were kept short. The owner's decisions of this round are applied: own diagrams instead of
logos, makers not asked; no promise of own measurements except the Qwen run on the M1 Max; `40-local-models.yaml`
and `70-hardware.yaml` now also mine for those points.

## 1. Page heights (document height, Chromium, reduced motion)

| Page | 1280 px before | 1280 px after | 390 px before | 390 px after |
|---|---|---|---|---|
| Inkling Small | 26,437 | **12,760** (−52 %) | 24,807 | **17,464** (−30 %) |
| Qwen 4 35B | 23,426 | **12,488** (−47 %) | 21,185 | **16,067** (−24 %) |
| Hardware (reading page now) | 8,344 | 5,289 | 8,484 | 7,673 |
| Local models overview (reading page now) | 9,767 | 7,330 | 9,852 | 9,220 |
| OpenIDEA (joined default only) | 7,639 | 7,135 | 8,649 | 8,481 |
| T3 Code (joined default only) | 8,297 | 7,697 | 9,371 | 9,163 |
| Developer tools hub (joined default only) | 3,009 | 2,673 | 3,092 | 2,980 |

The phone cut is smaller because text wraps four times as often there; the six figures of the stats band stack one
per row below 480 px (a Desiderio breakpoint, not changed).

## 2. What changed in Desiderio (`packages/desiderio`, branch `overhaul/2026-12`, not committed)

Two defects fixed, and four small features that any editor can use:

| Change | Files |
|---|---|
| **Inline code is never auto-linked.** `lib.parseFunc` turned `http://localhost:8080/v1` inside `<code>` into a link and printed it as "localhost/v1" (`makelinks`, `http.keep = path`). `code`, `kbd` and `samp` now render their content through the same parser without `makelinks`; the tag keeps its attributes. `<pre>` was already exempt. | `Configuration/Sets/Desiderio/setup.typoscript` |
| **No empty paragraph above code.** The RTE stores a line break between `</p>` and `<pre>`; without `stripNL` the `pre` external block left a `<p>&nbsp;</p>` above every code block in rich text. | same file |
| **Code in a step scrolls inside its own box at every width** (border, card surface, mono type, `overflow-x: auto`); before it had no box and was cut off at 390 px. A step list that contains code is one column at 46rem instead of two steps per row on desktop. | `ContentBlocks/ContentElements/how-to-steps/assets/frontend.css` |
| **Copy button for code in rich text.** The how-to-steps list carries translated labels; `astro.js` wraps each `<pre>` in a box with a "Copy" button after the code (keyboard reaches it after the code), and the existing copy runtime copies it. Labels `code.copy` / `code.copied` in all seven languages. (The code-block element itself had no copy button before; it is unchanged.) | `how-to-steps/templates/frontend.html`, `Resources/Public/Js/astro.js`, `Resources/Private/Css/desiderio/04-astro.css`, `Resources/Private/Language/*labels.xlf` |
| **Linkable steps and accordion items.** A named element (`tx_desiderio_anchor`, every element has the field) names its steps and accordion items `#name-1`, `#name-2` …, the same in every language. A link to an item inside a closed `<details>` opens it (on arrival and on later jumps). | `how-to-steps` and `accordion` templates, `astro.js` |
| **"Space before: joined to the element above"** (`space_before_class = joined`): no seam between the two elements, 24 px reading gap, no padding below the element above. The seam is switched off through its own custom properties (the same switch as the site setting "none"). | `Configuration/TCA/Overrides/tt_content.php`, `Resources/Private/Css/desiderio/22-modern-base.css` |
| **Frame and spacing are the same in every language** (`l10n_mode = exclude` for `frame_class`, `space_before_class`, `space_after_class`, like the element anchor). Before, a translation kept the spacing it was created with. DataHandler's DataMapProcessor now copies these fields to translations on every save; the existing translations of the section's seven pages were brought in line once (129 elements, through `content:apply`). | `tt_content.php` |
| **Reading page**: the core page field "Frontend layout" value 1 is now "Reading page" (body `data-page-layout="1"`): text, notes, steps, code and accordions share one 46rem measure on one left edge; tables, the stats band and the hero keep the container; elements that centre themselves (accordion) start at the text edge; the section rhythm is halved (48 px, 32 px on phones), so major sections are 96 px apart. | `setup.typoscript` (body tag), `Configuration/TCA/Overrides/pages.php`, `Resources/Private/Css/desiderio/03-article-layout.css` |

Built with `node Build/Scripts/build-desiderio-css.mjs` and `php Build/Scripts/build-preset-overview.php` (no
change), then the lab's Vite bundle (`ddev exec npm run build`; the host's `node_modules` holds Linux binaries).
Tests: new `Tests/Unit/ReadingLayoutAndCodeTest.php` (7 tests). The content-element audit and the template
conformance test now count `tx_desiderio_anchor` with the other Appearance fields
(`scripts/audit-content-elements.php`, `Tests/Unit/ContentBlockTemplateConformanceTest.php`). **Desiderio unit
suite: OK, 1,542 tests, 59,776 assertions.** PHPStan on the changed PHP: no errors. The full
`check-generated-assets.sh` (which runs Desiderio's whole `npm run build`, fonts included) was not run.
Other modified files in the Desiderio working tree (`Classes/Data/Showcase/*`, `StyleguideShowcasePages.php`,
`StyleguideHomeContentTest.php`) belong to another worker and were not touched.

**Styleguide page of the steps element** (`/content-types/content-editorial/`, element c222054), captured before the
changes (stashed) and after: **0 differing pixels** at 1280 and at 390 px
(`img-wp17/round2/styleguide-how-to-steps-{1280,390}-{before,after}.png`). Steps without code keep their two-column
desktop layout.

## 3. What changed in the payload class and the seeder

`Classes/DeveloperTools/DeveloperToolsPayload.php`:
- **A block directly after a section heading is joined to it** (`space_before_class = joined`) unless it says
  `space: default`; any block can say `space: joined`. This is the new default for every page of the section.
- `anchor` on any block (named element; steps and accordion items become `#anchor-N`).
- `layout: reading` on a page sets `pages.layout = 1`.
- `hero` with an `image` becomes `desiderio_heroillustration` (text left, picture right from 768 px, two buttons
  `link`/`link2`).
- New block type `accordion` (items `title`/`text`, several open at once); `sources` with `collapsed: true` becomes an
  accordion with one item per `group`, each a dated list.

`Classes/Command/SeedDeveloperToolsCommand.php`: **removes elements whose block left the YAML**, only elements it
created (recognised by its `rowDescription` marker `devtools:<page>:<block>`, never by position or title), **listed in
the dry run** ("Blocks that left the YAML, would be deleted: tt_content:… marker"), deleted through DataHandler (with
their translations and collection items). An element without the marker (added by an editor) is never touched. Pure
logic in `DeveloperToolsPayload::staleElements()`. Tests in `DeveloperToolsPayloadTest`: new element types and fields,
sources as accordion, joined after a heading, the reading page, stale elements (editor's element, other page, empty
block id, look-alike prefix). First real run deleted 87 stale elements of the two pages and the hardware page's
"own numbers" callout; a second run: 0 changes, nothing stale.

**Effect on the other five pages** (YAML untouched, two of them owned by another worker): the joined default makes
every heading sit on its content: OpenIDEA −504 px, T3 Code −600 px, the hub −336 px at 1280; before/after of
OpenIDEA in `img-wp17/round2/openidea-1280-{before,after}.png`. They keep the full container width and seams between
other blocks; `layout: reading` in their YAML (one line) would give them the same measure and rhythm, and
`space: joined` would tie their install texts to their code blocks. The overview and hardware pages (mine now) have
`layout: reading`.

## 4. The two pages now

Both pages: hero with our diagram and two buttons · "On this page" · stats band · "Can my machine run it?" (heading
on table, note joined) · "How these steps came about" (once: the steps follow the documentation; the lab has not run
them; on Qwen, the one Ollama run on the M1 Max is named) · each route: heading, then **one how-to-steps element**
with "The steps of this route" (anchor list) and numbered steps (title, text, code with copy button), then
"If it does not work" as an accordion · speeds (table and note joined) · On TYPO3 tasks · limits, licence, (family),
**Sources as an accordion, one item per group**.

**Which element carries the steps, and why:** Desiderio's own how-to-steps element, made for sequences: its round
numbered marker in the accent colour, `schema.org/HowTo` markup, steps in an ordered list. It can hold code once the
two defects are fixed; the copy button comes from the shared runtime, so no new element was needed.

**The diagrams** (`Resources/Public/Images/DeveloperTools/`, SVG, dark panel with lime accent like the section's
other diagrams, which read the same in light and dark; English labels; credit line; alt text and caption in four
languages):
- `inkling-small-routes.svg`: route 01 Mac Studio 256 GB with the 140.3 GB build bar and "≈ 116 GB free"; route 02
  two Sparks of 128 GB, each "≈ 85 GB", joined by the ConnectX-7 cable, "170.8 ÷ 2 ≈ 85 GB of weights on each Spark".
- `qwen-4-35b-memory.svg`: 32 GB memory with "24.7 GB of weights" and "≈ 7 GB free" (the page's table now says
  "24.7 of 32 GB, ≈ 7 GB free"), the SSD with the 11.5 GB n-gram table and the 36.2 GB download, then macOS, Windows,
  Linux with "Ollama or llama.cpp".
- Screenshots: `img-wp17/round2/{inkling,qwen}-hero-{en,de}-{1280,390}-{light,dark}.png`.

**Owner's decisions applied:** licence paragraphs now say only that the picture is our own diagram and that the page
names the maker in text. Removed: "our measurements will follow" (Inkling install note, speeds intro, TYPO3 callout
now "Not measured: the lab has not run Inkling Small"); hardware page: the "Our own numbers follow" callout deleted,
"How to read this page" and the Mac Pro text no longer promise measurements; overview: the thank-you to Mia no longer
says the lab follows the recipe on its own Sparks (it says the Inkling Small page follows it). Qwen keeps one line in
the speeds section for the lab's own run on the M1 Max.

**TensorFold card (Ash Hart):** the project's own sources do not show the name. The README links only
`github.com/ashhart` and a Ko-fi page `ashxhart`; the NOTICE says "Copyright 2026 TensorFold contributors"; tensorfold.dev
names no person (it thanks "Mia and her team"). Only the GitHub profile of `ashhart` shows "Ash" and "TensorFold Labs
LTD", and that is not the project's README or site. **The card is left as it is.**

## 5. Qwen measurements

Not in. At the end of this round, the F7 report had only a first Ollama run marked "preliminary: taken under load"
and "will be repeated" (load 10 to 17; generation 21.7–35.9 tokens/s, `ollama ps` 24.9 GB at a 16k context, load
time 10.8 s), and no TYPO3 test set. When the repeat and the test set are there: a row "This lab | MacBook Pro M1 Max,
64 GB | Ollama 0.40.21, qwen4, context 16,384 | … | 5 December 2026" in the speeds table, the score and wrong
questions in "On TYPO3 tasks", and one correction the first run already suggests: Ollama held about 25 GB of
memory, not the full 37 GB download, so "plan the full 37 GB" in the machines note can be relaxed once confirmed.

## 6. Checks (round 2)

| Check | Result |
|---|---|
| 32 views per page (4 languages × light/dark via the site's `d-theme` × 1280/390) | Inkling and Qwen: status 200, one h1, no heading jumps, **no horizontal overflow**, every code box `overflow-x: auto`, dark class in dark runs, no console error |
| axe (wcag2a/2aa/21aa/22aa), en and de at 1280 | **0 violations** on both pages |
| Keyboard | the first link of a route's step list → `#mac-step-1` / `#macos-step-1`, target 93 px below the header; Enter on an accordion summary opens it; a link to an accordion item opens it; the copy button is focusable after its code and Enter copies the code (clipboard read back: `sw_vers -productVersion …`); 18 (Inkling) and 19 (Qwen) copy buttons, one per code box; all four languages |
| Links | Inkling 123, Qwen 145 unique URLs in the main column (incl. anchors), **all 200** |
| Hero pictures | screenshots in light and dark, en and de, 1280 and 390 |
| Translation (`--pages=10678,10679,10680,10681 --fail-on-missing`) | **0 missing** in de, zh, hu |
| Memory script `--check` | in sync |
| Seeder | dry run lists stale elements; after the run 0 changes, nothing stale |
| Lab unit suite | 487 tests: **3 failures, all in `lab-on-request.json`** (another worker's translation fragment, "The lab is not offered as a download any more…": a tag differs between source and translation); all 17 Developer-tools tests green |
| Desiderio unit suite | **OK, 1,542 tests** |
| Styleguide of the steps element | pixel-identical before/after |

Screenshots of this round: `docs/reports/2026-12-overhaul/img-wp17/round2/`. Scripts used (git-ignored):
`var/wp17-check.mjs`, `var/wp17-heights.mjs`, `var/wp17-segments.mjs`.

## 7. Open

- Owner/other worker: `layout: reading` for OpenIDEA, T3 Code and the hub, if wanted (one line each).
- F7's final Qwen numbers and test set (section 5).
- The failing `lab-on-request.json` translation belongs to another worker.

---

# Round 3 (2026-12-05, evening)

## 1. Copy button: its own place

The button no longer sits on top of the code. Every code box now has a slim **bar above the code** that holds the
button; the code below runs and scrolls freely to its last character, at every width.

- **Steps (rich text):** `astro.js` builds `div.d-copy-box > div.d-copy-box__bar > button.d-copy-button` + the `pre`;
  the box carries the frame (`04-astro.css`), the `pre` inside it has none (`how-to-steps/assets/frontend.css`). The
  reserved right padding of round 2 is gone. DOM order: bar, then code, so the keyboard meets the button first.
- **Standalone code block** (`code-block` element): the header row is always rendered and ends with the same text
  button (`code-block/templates/frontend.html`, `assets/frontend.css`). History: the June commit 9864ce05 removed an
  icon copy button because it rendered as "sparkles" (no copy icon registered); the new one is a translated text
  button ("Copy", "Kopieren", "复制", "Másolás" …), so that reason is gone. The test that asserted "no copy markup"
  now asserts the text button and that no icon is used (`ContentRenderingTemplateTest`).
- Measured on the Inkling page (18 code boxes, en 1280 and de 390): **0 boxes where the button overlaps the code**;
  longest line 178 characters (the chat completion curl) scrolls inside its box; shortest is the one-word
  `ibdev2netdev` (12). Standalone code block on `/content-types/content-editorial/`: no overlap at 1280 and 390, Enter
  on the focused button copies the code (clipboard read back).
- Screenshots: `img-wp17/round3-r3-steps-1280.png`, `img-wp17/round3-r3-steps-390.png` (de),
  `img-wp17/round3-code-block-{1280,390}.png`.

## 2. The steps panel

**The panel takes the reading width.** On the reading page the panel of a step sequence ends 3rem after its content
(the same 3rem as on its left), instead of running the full container with an empty right half
(`03-article-layout.css`, `body[data-page-layout="1"] .desiderio-section.how-to-steps::before`). On narrow screens
it falls back to the panel's usual inset. The **stats band stays wide**: it is evidence laid out in three columns
and is meant to span; next to it the narrower steps panel reads as "a text with steps", the band as "figures". The
accordions (troubleshooting, sources) and the notes (callouts) already sit at the 46rem measure and have no wide
surface, so nothing changed there.

## 3. Ash

Overview page (`40-local-models.yaml`), as shown by the repository and the profile of its owner; no surname:

| | TensorFold card | Thank-you, after Mia's |
|---|---|---|
| en | An open-source inference engine for Metal and CUDA by Ash (ashhart on GitHub) of TensorFold Labs. … | And thank you, Ash (ashhart on GitHub) of TensorFold Labs, for TensorFold, the engine several of Mia’s recipes run on. |
| de | Eine quelloffene Inferenz-Engine für Metal und CUDA von Ash (ashhart auf GitHub) bei TensorFold Labs. … | Und danke, Ash (ashhart auf GitHub) bei TensorFold Labs, für TensorFold, die Engine, auf der mehrere Rezepte von Mia laufen. |
| zh | TensorFold Labs 的 Ash（GitHub 上的 ashhart）开发的开源推理引擎，支持 Metal 和 CUDA。… | 也感谢 TensorFold Labs 的 Ash（GitHub 上的 ashhart）开发了 TensorFold，Mia 的多个方案正是运行在这个引擎之上。 |
| hu | Ash (GitHubon: ashhart) nyílt forráskódú következtetőmotorja a TensorFold Labstól, Metalhoz és CUDA-hoz. … | És köszönjük, Ash (GitHubon: ashhart), a TensorFold Labs részéről, a TensorFoldot, azt a motort, amelyen Mia több receptje fut. |

The card links the repository `github.com/ashhart/TensorFold` (unchanged). Seeded, translated (0 missing).

## 4. Reproducibility of the frame and spacing of translations

**The rule in code alone is not enough, and a step was added to one that already runs in the reseed.**

- What the rule covers: `l10n_mode = exclude` makes DataHandler copy frame and spacing when it localizes an element
  (a fresh database: seeder, then translate) and on every later save of the original (DataMapProcessor). Verified:
  after the round-2 reseed the German, Chinese and Hungarian translations of the changed element followed at once.
- What it does not cover: a translation made before the rule keeps its stored value as long as its original is not
  saved again, and **the frontend renders the stored value** (round 2: the German page showed 5 joined elements
  instead of 16 until the one-off sync). A reseed of an existing database (`lab-update`, steps 8 and 9) saves only
  originals whose fields changed, so it would not repair such translations.
- **Added:** the translate step (`sitepackage:content:translate`, step 9 of the reseed in `final-reseed.md`, site-wide)
  now also gives each translation its original's value for every plain field marked `l10n_mode = exclude` (select
  without relation, check, number, radio, input), through DataHandler. `SiteTranslator::excludedScalarFields()`,
  test `Tests/Unit/Translation/ExcludedScalarFieldsTest.php` (relations, files, inline children and dates excluded).
- **Proof on the lab:** the German translation of `devtools:inkling:speed-note` (uid 228859) set to an empty
  `space_before_class` by SQL → the German page rendered 16 joined elements, the English 17 → `content:translate
  --pages=10679 --languages=de` → stored value `joined` again, German page 17.
- Note for the next full step 9: it will align such fields site-wide wherever a translation differs from its
  original (the 129 elements of round 2 are already aligned); its dry run lists the changes.

## 5. Desiderio's complete build check

Run at 20:10, when the 1-minute load fell to 7.07 (waited in two-minute steps from 19:54), in the DDEV container:
`bash Build/Scripts/check-generated-assets.sh` → **exit 1, but not on an asset.** It stopped in the hugeicons font
build with `Error: Use Python 3.15.1 from .python-version for reproducible font builds`: the container's Python is
not the pinned one, a prerequisite of that build step. Every step before it ran (preset generators, Tailwind,
Fontsource sync, menu-surface tokens, `build-desiderio-css.mjs`, the lucide, tabler, phosphor and Remix Icon font
syncs) and **left no difference beyond my own source changes**; nothing was repaired. The run did not reach the
final "stale asset" comparison, so a complete check needs the pinned Python. `Resources/Public/Js/desiderio.js`
shows a change (a Solr label for `tx_nrllm_skill`) made at 20:04 by another worker, before the check.

## 6. Checks

- Desiderio unit suite: **OK, 1,542 tests, 59,780 assertions** (code-block test updated, `ReadingLayoutAndCodeTest`
  extended for the bar, the code-block button and the panel).
- Lab: Developer-tools and translation tests **OK (18 tests)**; the full lab suite has the same 3 failures as before,
  all in another worker's `lab-on-request.json`.
- PHPStan on `SiteTranslator.php` and the new test: no errors.
- Seeder: memory rebuilt, 2 updates (the overview's card and thank-you), then idempotent; translate 0 missing.
- Qwen measurements: F7's report still says "preliminary: taken under load … will be repeated"; the Qwen page is left
  as it is.

---

# Round 4: the Qwen measurements (2026-12-05, late evening)

Not committed (rounds 1–3 were committed by the planning thread). Source of every number: the F7 report, section
"Qwen 4 35B measured on this machine" (status final), and its raw transcripts.

**Qwen 4 35B page**
- Speeds table: three rows "This lab · MacBook Pro M1 Max, 64 GB · 5 December 2026": Ollama 0.40.21, qwen4, 16k
  context, 507-token prompt: 43.9–44.3 tokens/s; same with a 3,943-token prompt: 40.1–45.2 tokens/s; llama.cpp 1.1.1,
  UD-Q4_K_XL, llama-bench: 44.6 tokens/s. The note below names the conditions: shared machine, quiet starts (load
  5.9 → 11.1 and 6.6 → 21.3, so lower bounds), thinking off, temperature 0, 128 tokens, prompt processing 568–572 and
  481–485 tokens/s, load time 8.3 s, `ollama ps` 24.9–25.8 GB, peak 27.7 GB, llama.cpp 23,565 MiB projected with the
  10,986 MiB n-gram table on disk, and Unsloth's 91.2 tokens/s on an M5 Max for comparison.
- "On TYPO3 tasks": "4 of 10 right" with the conditions (Ollama 0.40.21, thinking on "high", model card settings,
  16k context, 12,000-token limit, three runs, checked against TYPO3 14.3.12), 11 of 30 runs right, 7 runs at the
  limit, 5 without an answer; a table of the ten questions with runs right and what went wrong; the meaning: it knows
  short, well-known APIs and older TYPO3 better than what is new in 14 and guesses more than it admits not knowing, so
  give it the documentation or source and check every answer.
- Memory: the stats card "Download with Ollama" adds "held 24.9 to 25.8 GB in memory"; the machines note replaces
  "plan the full 37 GB" with the measurement for both runtimes and says what was not tested (IDE, browser, longer
  context next to it on a 32 GB laptop); the laptop row now lists both runtimes; the other rows say "download" where
  they gave download sizes.
- Install: "How these steps came about" now says the macOS steps were run on the fifth machine and worked as
  written, Windows/Linux/Spark not run; macOS step 4 says `-hf` also downloads the 0.9 GB vision file; "Use it" step 3
  warns before `ollama launch claude` that it writes into `~/.ollama/config.json`, `~/.claude.json` and `~/.claude/`,
  that Claude Code assumes a 1-million-token window for qwen4 while Ollama serves 4,096 unless started larger, and that
  its TYPO3 14 answer in the lab was wrong (FLUIDTEMPLATE instead of PAGEVIEW).

**Local models overview**: the nr-llm paragraph now says that `host.docker.internal` must be added to
`$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts']` in `config/system/additional.php` (new PHP code block) or the
SSRF host filter refuses it, and that the AI chat needs about 46,000 tokens (start Ollama with
`OLLAMA_CONTEXT_LENGTH=65536` or more and enter it on the model record; at 16,384 it stops without an answer; about 25 GB
at 16k measured, 64k not measured). The coding-agent paragraph names where `ollama launch claude` writes. Mia's
thank-you: "the recipe our Inkling Small page describes for a pair of Sparks". The YAML file was re-written by the
YAML writer (formatting only).

**Hardware page**: callout "The one own measurement, on a fifth machine" after the comparison table; the arithmetic
example now says Ollama's qwen4 is a 37 GB download that held about 25 GB, so at least 90 of 128 GB stay free; the
film worker's diagram `hardware-four-machines.svg` is on the page (block `compare-diagram`, before the table).
- Layout: `media-top` is not a value of the text-media element (`media-right`, `media-left`, `media-above`,
  `media-below`); used `media-above`. New Desiderio rule for the reading page: a text with media above keeps the
  full container for its figure (1,216 px at 1280), and below 48rem the figure keeps 45rem (720 px) and scrolls inside
  its frame (`03-article-layout.css`, test in `ReadingLayoutAndCodeTest`). Screenshots
  `img-wp17/round4-hardware-diagram-{1280,390}-{light,dark}.png`; the diagram is a dark panel and reads the same in
  both themes.
- Figures checked against the page: all match except the MacBook row, which drew the 37 GB download as "the build in
  memory, ≈ 90 GB left"; corrected in the SVG to "37 GB · download · ≥ 90 GB left", subline "≈ 25 GB in memory
  (measured)", legend "the build's download size", and in the alt text.

**Search for promises** over the seven YAML files and the rendered pages in four languages (patterns for "will
follow", "own numbers", "measurements that follow", "稍后补充", "következnek", "on its own pair" and the like): no
sentence promises own numbers or claims a run on the owner's four machines. Two pages of another worker still
promise **screenshots** ("Screenshots from a clean demo project follow" on T3 Code; "screenshots of t3-idea at work
in this lab follow" on OpenIDEA, zh/hu wording); not changed.

**Checks**: memory in sync (561 entries), seeder idempotent, translate 0 missing for pages 10678, 10680, 10681 in
de/zh/hu; Qwen, overview and hardware: 16 views each, no overflow, axe 0 in en/de, links all 200 (145, 35, 25),
keyboard on the Qwen step list/accordion/copy buttons; lab tests for Developer tools, translation memory and the new
translate rule: OK (79 tests); Desiderio `ReadingLayoutAndCodeTest` OK. The list for the film worker:
`~/lab-backups/2026-12-05/wp17-pages-final.txt`.

## Round 5 (2026-12-05, evening; not committed)

**Hardware diagram.** The film worker's new `hardware-four-machines.svg` checked figure by figure against the pages
(170.8 / 140.3 GB, BF16 114 GB, ≈ 85 GB per Spark, 37 GB download and ≈ 25 GB in memory, ≥ 90 GB left, card 24 GB
with UD-IQ4_XS 20.5 GB, system up to 64 GB): all match. Three texts in the SVG corrected: the legend ("The model's
build plus room for the context must fit. Green: the build, with the size the page gives."), the MacBook subline
(the 25 GB were measured on an M1 Max; Inkling Small does not fit at 4 bits) and the Mac Pro subline (llama.cpp,
20.5 GB in memory, the n-gram table outside the card). Alternative text brought in line in four languages; the Mac
Pro sentence names the UD-IQ4_XS build and its 20.5 GB.

**Seeder fix.** The seeder reused an existing file of the same name and never replaced its contents, so an edited
diagram did not reach fileadmin (sha1 of the stored file differed from the source). `ContentApplyCommand` now
compares the stored file's SHA-1 with the source: planning lists the reference as changed (also in the dry run), and
the import replaces the contents in place (`File::setContents`), so the sys_file uid and every reference stay.
Result: stored file equal to the source (`cmp`), sys_file 3653 with the new SHA-1, the next dry run 0 updated.
PHPStan clean on the file.

**Screenshot promises** on OpenIDEA and T3 Code removed in four languages; both callouts now end with "The picture on
this page is our diagram, not a screenshot." (de "Das Bild auf dieser Seite ist unser Diagramm, kein Screenshot.",
zh "本页的图片是我们绘制的示意图，不是截图。", hu "Az oldalon látható kép saját ábránk, nem képernyőkép.").

**Rendered search**, seven pages × four languages (English "will follow", "soon", "coming", "planned", "upcoming",
"in future"; German "folgen", "bald", "demnächst", "geplant", "künftig"; Chinese 即将, 稍后, 将会, 计划, 后续, 未来;
Hungarian "hamarosan", "később", "tervez", "jövőben"): no sentence about the future of this lab or its pages. The
remaining hits describe software ("files opened later are checked as soon as the project is indexed"; "The Windows
packages are not code-signed yet"). Every "download" names a model, a package or a download page; none is used for
the lab itself. Noted, not changed: the Qwen source entry "Ollama download measured in this lab (films report F7,
2026-12-05)" keeps its English title on the de/zh/hu pages, as all source titles do.

**Checks**: diagram in 16 views (4 languages × light/dark × 1280/390): loads, 1,216 px at 1280, 720 px scrolling
inside its frame at 390, page overflow 0; screenshots `img-wp17/round5-hardware-diagram-{1280,390}-{light,dark}.png`.
Hardware page check: all views 200, no overflow, no console errors, axe 0 in en/de, 26 links 200. Memory in sync,
translate 0 missing for all seven pages, lab tests (Developer tools, translation memory, translate rule, content
apply) OK, 89 tests. Change list: `~/lab-backups/2026-12-05/wp17-pages-final.txt`. Script: `var/wp17-diagram.mjs`.
