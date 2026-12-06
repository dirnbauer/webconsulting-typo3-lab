# QA5: fact check of the Qwen 4 35B page, and its corrections

Worker report, 2026-12-06 (Opus 5.5, implementation sub-agent). Nothing committed, pushed or tagged; nothing on
production; no model run, no new measurement. DDEV snapshot before the first seed:
`qa5-before-qwen-fact-check-20261206`. The original YAML files, the SVG and the memories of before are in the
session scratchpad (not kept).

## What was checked, and by whom

- **Page:** `/developer-tools/local-models/qwen-4-35b/` (uid 10680), with the overview `/developer-tools/local-models/`
  (10678), the hardware page `/developer-tools/local-models/hardware/` (10681) and the films `qwen-4-35b` and `hardware`.
- **Reviewers:** three independent fact checks, by Opus, Gemini Neon and GPT Sol. Sol's full review is saved in
  `qa5-qwen-fact-check/review-sol.md` (153 claim checks: 95 confirmed, 16 wrong, 1 outdated, 34 imprecise,
  7 unverified) together with Sol's repeat of the speed measurement on 6 December
  (`packages/site_package/Build/Film/footage/qwen-4-35b/raw/60-repeat-20261206/`).
- **Orchestrator:** reconciled the three reports and recomputed the disputed figures from the raw records (manifest
  bytes, footprint units, download time, speed runs of both days, Ollama's byte formatting, default context).
- **This worker:** checked the raw records again, read the primary sources on the web (section 3), applied the
  corrections in four languages, re-made the film pictures that showed retired figures, voiced three lines,
  rendered, seeded and verified (section 5).

Below, "Sol (n)" is finding n of Sol's saved review; "review" means the brief names no single reviewer.

## 1. Findings that changed the pages

| # | Finding | Evidence | Found by |
|---|---|---|---|
| 1 | **This Mac did not download 37.0 GB.** On Apple silicon `ollama run qwen4` fetched Ollama's MLX build (`nvfp4`, runner `mlx`): 35,892,108,534 bytes = 35.9 GB. 36,981,025,185 bytes = 37.0 GB is the GGUF build `q4_K_M`, never run here. | local manifest `~/.ollama/models/manifests/registry.ollama.ai/library/qwen4/latest` (re-summed by me: 35,892,108,534); `raw/02-ollama-qwen4-manifest.json`; Ollama tags page: `latest` "36GB - 37GB", `35b-a3b-nvfp4` "MLX 36GB", `35b-a3b-q4_K_M` "37GB" | Sol (5), orchestrator |
| 2 | Ollama prints decimal GB and **cuts off** the decimals ("35 GB", "24 GB"); the film's source comment called it binary. | `format/bytes.go` at v0.40.21 (read: `GigaByte = MegaByte * 1000`, `%d` for values ≥ 10) | Sol (46), orchestrator |
| 3 | Memory **24.8 to 25.8 GB** (API 24,868,431,204 / 25,761,095,580 on 5 Dec, 24,795,378,156 on 6 Dec), not 24.9 to 25.8. | `raw/speed-ollama*.json`, `raw/60-repeat-20261206/speed-ollama.json`, `recomputed.txt` | Sol (repeat), orchestrator |
| 4 | Peak footprint "27.7 GB" was **27,699 MiB ≈ 29 GB**, Node driver included. | `mem-sample.sh` (×1,024), `raw/21-speed-ollama-quiet-memory.tsv` | Sol (38) |
| 5 | Speed range "43.9–44.3" left out repetition 1; full 5 Dec ranges 41.5–44.3 and 40.1–45.2; 6 Dec 40.8–43.5 and 41.2, 45.2, **23.5**. Eleven of twelve runs 40.1–45.2. | `raw/21-speed-ollama-quiet.log`, `raw/60-repeat-20261206/` | Sol (32, 33, 34, repeat) |
| 6 | "So they are lower bounds" is unsupported: the repeat ran at lower load and was not faster. | same | Sol (36) |
| 7 | "128 tokens generated": 101 to 128 were generated (cap 128). | speed JSON | Sol (37) |
| 8 | Ollama's MLX runner drafts with the MTP head; the lab rows must say so, Unsloth reports MTP separately. | `repeat-serve.log` ("drafting=shared-verification", "speculative decode stats") | orchestrator |
| 9 | llama-bench `pp512` 633.89, `pp4096` 634.58 → 634 and 635; default tensor placement; the llama-server run added `-c 16384 --port 8091`; n-gram table 10,986.57 MiB = **11.5 GB**, not "11 GB". | `raw/40-llama-bench.txt`, `raw/41-llama-server.log`, `raw/42-llama-server-verbose.log` | Sol (6, 39, 40) |
| 10 | Download: `13m10s` for `POST /api/pull`, 45 MB/s on average (progress display median 48, 38–51, max 54), not "about 12 minutes at 40–54 MB/s". | server log, now `raw/03-ollama-serve-pull.log`; `raw/03-ollama-pull-summary.txt` | Sol (17, 18), orchestrator |
| 11 | **Ollama's default context is no longer 4,096**: 4k / 32k / 256k by VRAM; 262,144 on this Mac. | `ollama serve --help`; `total_vram="51.8 GiB" default_num_ctx=262144` in `raw/03-ollama-serve-pull.log`; docs.ollama.com/context-length | Sol (23), orchestrator |
| 12 | Ollama was installed with **Homebrew** here, not with step 2's script; the removal steps were not run. | `raw/01-install.txt` (copied) | Sol (13, 16) |
| 13 | macOS removal: `rm -rf "~/Library/…"` removes nothing (tilde inside quotes); Ollama's docs have the same mistake. | shell behaviour; docs.ollama.com/macos | Sol (14, 15) |
| 14 | PAGEVIEW and site sets exist since **TYPO3 13.1**, not "new in 14"; FLUIDTEMPLATE is not deprecated in 14.3.12; the agent run's model said FLUIDTEMPLATE "remains the standard way". | changelog 13.1 #103504, #103437; `raw/51-ollama-launch-claude.txt` | Sol (27, 41, 42) |
| 15 | "Knows TYPO3 before 14 better" and "guesses more than it admits" were not measured; replaced by what the test shows. | `testset.json`, `scores.json` | Sol (43, 44) |
| 16 | 12,000-token limit includes thinking. | 30 records `num_predict=12000` | Sol (45) |
| 17 | Hero/abstract "runs on a laptop with 32 GB" is Unsloth's sizing, not a lab result; the lab ran one 64 GB Mac. | Unsloth guide; lab records | Sol (3) |
| 18 | The rule "download must fit" contradicts the 36.2 GB download on a 32 GB laptop. | Unsloth guide | Sol (4) |
| 19 | "Up to 8 bits" rows named only 4-bit builds; Spark "in any build" had no BF16 memory source. | Unsloth guide | Sol (9, 10) |
| 20 | Release date: repository created 3 Dec, Qwen announced 4 Dec. | HF API, QwenLM/Qwen4 | Sol (1) |
| 21 | Model-card output limits: 262,144 for reasoning **and 131,072 for the final answer**. | model card "Best Practices" | Sol (29) |
| 22 | Unsloth's dates are the guide's update date, not run dates; RTX 5090 is 174.9 code / 168.6 prose; MTP rows are `--spec-draft-n-max 1`. | Unsloth guide | Sol (30, 31) |
| 23 | Commands written for a Unix shell; PowerShell needs `$env:`. | – | Sol (21, 22) |
| 24 | Linux build also needs Git and the CUDA Toolkit. | llama.cpp build guide | Sol (19) |
| 25 | "a list of items" hides the `label`/`value` keys the test checks. | TCA reference | Sol (25) |
| 26 | Claude Code's 1M warning is from the lab's run; its docs show how to set the window. | `raw/51-ollama-launch-claude.txt`; Claude Code docs | Sol (26) |
| 27 | "more mistakes than the largest hosted models" is unsupported; replaced by the test's own figures. | – | Sol (50) |
| 28 | Licence summary omitted attribution notices and the NOTICE file. | Apache 2.0 §4 | Sol (51) |
| 29 | Overview: "all parameters must be in memory" is wrong for Qwen 4's n-gram table; the comparison row lacked the 2 B MTP head; "about 46,000 tokens" is only in the write-up. | Unsloth guide; F7 write-up | Sol (53, 56) |
| 30 | Hardware: "at least 90 of 128 GB" was an extrapolation; the film's "75 to 91" left out 69. | Unsloth guide | Sol (54, 55) |
| 31 | Film score line "questions right in 2 of 3 runs: 4 of 10" — one of the four was 3 of 3. | `raw/53-score-table.txt` | Sol (49) |
| 32 | Q06 and Q07 rows: two Q06 runs cut off at the limit, one complete but wrong; Q07 also had a run without answer. | `scores.json`, `raw/testset/*` (checked: q06 run 1 no answer, run 2 cut off, run 3 complete and wrong; q07 run 2 `TYPO3_version`, run 3 no answer) | review |

## 2. What changed, per page and film

**Qwen page** (`60-qwen-4-35b.yaml`, all four languages): abstract and hero (released 4 Dec, Unsloth's sizing, the lab's
one machine); numbers intro (checked again 6 Dec); Ollama card 35.9 GB with the MLX/GGUF sentence and 24.8–25.8 GB;
llama.cpp card +0.9 GB vision file; licence card; the rule; laptop row (llama.cpp only, "for context and system");
MacBook and Spark rows name 4 and 8 bits, arithmetic "8 bits: 40.5 GB in memory < 128 GB"; the note (8-bit sizes,
35.9 GB, ~29 GB peak, 11.5 GB table, "not tried" sentence, "runtime's buffers"); "How these steps came about"
(Homebrew, removal not run); macOS steps 1–5 ($HOME lines and the explanation, `brew uninstall ollama`); Windows and
Linux 36 to 37 GB, winget build-number check, Git/CUDA Toolkit; Spark intro with NVIDIA's DGX OS source; use steps
1–4 (label/value; context tiers; PowerShell; `OLLAMA_CONTEXT_LENGTH=16384`; Claude Code's run and docs link; PAGEVIEW
since 13.1; Ollama's display); settings 131,072; two help items; speeds intro, rows and notes; TYPO3 callout and
two rows; limits; licence; sources (FP8 removed; playbook moved to the DGX group; added NVIDIA product page, Ollama
context-length and GPU docs, QwenLM/Qwen4, TypoScript reference PAGEVIEW, changelog #103504 and #103437, Claude Code
model configuration; lab entry renamed).

**Overview** (`40-local-models.yaml`): Qwen card; "Memory first" (expert weights, the n-gram exception); comparison
row with the 2 B MTP head; AI-chat paragraph ("In the lab's test nr-llm estimated…", stopped/worked in past tense,
Ollama's 262,144 default from 48 GiB); source Ollama context-length docs.

**Hardware page** (`70-hardware.yaml`) and diagram (`hardware-four-machines.svg`): 35.9 GB download, ~25 GB in memory,
~29 GB peak, "about 100 GB by this arithmetic; not measured on that machine" (text, alt text in four languages, SVG
`<desc>`, bar width 133 → 129, labels "≈ 100 GB left" and "35.9 GB download, ≈ 25 GB in memory"); the lab paragraph
(5 and 6 Dec, eleven of twelve runs, 23.5, 24.8–25.8 GB); Spark "What fits" (4 and 8 bits with sizes; no BF16 memory
figure from Unsloth).

**Film `qwen-4-35b`** (`films/remake/qwen-4-35b.mjs`): line 2 "What stays in memory, plus the context, must fit; the
page does the sum for five machines."; line 7 "As your coding agent's model, asked about TYPO3 14, it called
FLUIDTEMPLATE the standard; the object made for pages is PAGEVIEW." (the fallback wording: TYPO3's documentation does
not call PAGEVIEW "recommended"); source comment corrected (decimal, cut off); score line "questions right in at least
2 of 3 runs: 4 of 10" (`score-table.mjs`, `scores.json` key renamed, `raw/53-score-table.txt` captured again). **Three
page pictures re-captured** because they showed retired figures (37.0 GB card, "37 GB download" rows, 43.9–44.3):
`shots/qwen-stats-16x9.png`, `qwen-stats-1280.png`, `qwen-machines-band.png`, `qwen-speeds-table.png`, with
`footage/developer-tools/capture/qwen-shots-20261206.mjs` (same settings as `page-shots.mjs`; table cells wrapped at
the old widths so the text stays at 40–41 px; crops narrowed to the table rows the voice names). New film
`qwen-4-35b-7f427e7c.mp4`, 73.88 s, −16.1 LUFS, −1.9 dBTP.

**Film `hardware`** (`films/remake/hardware.mjs`): "…Unsloth published 69 to 91 tokens a second on it, depending on the
build and the prompt."; the diagram PNGs (`hardware-four-machines@3x.png`, `-band@3x.png`, `-16x9@3x.png`) rebuilt with
the round-8 geometry (the procedure reproduces the old files from the old SVG: 0 differing pixels). New film
`hardware-c476f364.mp4`, 54.05 s, −16.1 LUFS, −1.8 dBTP.

**Mixer** (`lib/sound.mjs`, `render-films.mjs`, `design-film.mjs`): new opt-in film option `musicAt` (ms). The two
longer Qwen lines made the film 73.9 s; the "focus" bed (75.05 s) falls below the tail check's −50 dB from about
71.6 s, so the render failed with "576 ms of silence at the end". With `musicAt: 2300` the bed enters 2.3 s into the
film (while the title leaves) and ends where it ended under the old cut. With 0 (every other film) the filter string
is unchanged.

**Records:** F7 write-up correction (section "Qwen 4 35B measured on this machine", dated, superseded figures marked);
`scores.json` model note; copied evidence `raw/01-install.txt`, `raw/03-ollama-serve-pull.log` (the generated Ollama
public key line replaced by a note), `raw/03-ollama-pull-summary.txt`. Memories: `developer-tools.json` fragments
rebuilt (564 entries); film captions (6 cues) and the film alt text (74 seconds) added to `de/zh/hu.json`.

## 3. Checked on the public web (6 December 2026)

| What | Address | What it says |
|---|---|---|
| UD-Q8_K_XL size | https://huggingface.co/api/models/unsloth/Qwen4-35B-A3B-GGUF/tree/main?recursive=true | two parts 40,530,169,952 + 21,760,487,616 = **62,290,657,568 bytes (62.3 GB)**; UD-Q4_K_XL 36,239,364,384; mmproj-BF16 902,822,144; BF16 folder 112,810,988,000 |
| 8-bit in memory, estimate, BF16 | https://unsloth.ai/docs/models/qwen4 ("Last updated: December 4, 2026") | quant table: UD-Q8_K_XL "Q8_0 / 21.8 GB … 62.3 GB … **40.5 GB**" (weights with engram on disk); requirements table "8-bit **41 GB**" (RAM + VRAM or unified memory); **no memory figure for BF16** (only KLD comparisons) |
| Speeds | same | "RTX 5090 (32 GB) **174.9 / 168.6** · 224.0 (1.28x)" (no draft code / prose; n-max 1 code); llama.cpp machine named "**Mac M5 Max (128 GB)**"; the MLX table "MacBook Pro M5 Max (128 GB, mlx 0.32.5…)"; "Draft depth 2 is the recommended default ( --spec-draft-n-max 2 )" |
| Context tiers | https://docs.ollama.com/context-length | "< 24 GiB VRAM: 4k context · 24-48 GiB VRAM: 32k context · >= 48 GiB VRAM: 256k context"; also "agents, and coding tools should be set to at least 64000 tokens" (not used on the page) |
| GPU driver | https://docs.ollama.com/gpu | "Nvidia GPUs with compute capability 5.0+ and driver version 550 and newer"; RTX 3090 listed |
| Release date | https://huggingface.co/api/models/Qwen/Qwen4-35B-A3B; https://github.com/QwenLM/Qwen4; https://huggingface.co/blog/qwen4 | `createdAt` 2026-12-03T02:45:46Z; QwenLM: "**2026-12-04**: Qwen4-35B-A3B is now available on Hugging Face Hub and ModelScope"; HF blog "Published December 4, 2026". qwen.ai's blog page renders by script only (not readable) |
| PAGEVIEW | https://docs.typo3.org/m/typo3/reference-typoscript/14.3/en-us/ContentObjects/Pageview/Index.html | "This content object has very specific conventions and defaults, that requires (and allows) less configuration as compared to using FLUIDTEMPLATE." **It does not call PAGEVIEW recommended.** |
| Changelog 13.1 | https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/13.1/Feature-103504-NewContentObjectPageView.html; …/Feature-103437-IntroduceSiteSets.html | "This cObject is mainly intended for rendering a full page in the TYPO3 frontend with fewer configuration options over the generic FLUIDTEMPLATE cObject."; "Feature: #103437 - Introduce site sets" |
| DGX OS | https://www.nvidia.com/en-us/products/workstations/dgx-spark/ | "DGX Spark ships with DGX OS … DGX OS is a Linux distribution based on Ubuntu"; "Available in 64 GB* or 128 GB memory configuration options" |
| Claude Code | https://code.claude.com/docs/en/model-config#correct-the-window-for-a-gateway-or-custom-model-id | section "Correct the window for a gateway or custom model ID" (the address the lab's warning printed) |
| Model card | https://huggingface.co/Qwen/Qwen4-35B-A3B (README) | "Reasoning Content: Set the maximum output length to 262,144 tokens. Final Response: … 131,072 tokens." (for frameworks with separate limits) |
| Ollama bytes | https://raw.githubusercontent.com/ollama/ollama/v0.40.21/format/bytes.go | `GigaByte = MegaByte * 1000`; values ≥ 10 printed with `%d` |
| winget | GitHub contents of `microsoft/winget-pkgs/manifests/g/ggml/llamacpp` | versions are build numbers (`b9935` … `b9994` in the listing) |

## 4. Where I deviated from the brief, and why

- **macOS step 3:** "elsewhere Ollama **may** choose another build" instead of "picks another build": which build
  Windows, Linux and a Spark receive is not documented.
- **macOS step 1:** "about 36 GB … with Ollama, or 37 GB for llama.cpp's build with its vision file" (36.2 + 0.9).
- **Install note:** added "and step 4 says what the lab added" after "worked as written", because step 4 says the lab
  added `-c 16384` and a port.
- **Help item:** "4,096 tokens on machines with less than 24 GiB of graphics memory" (the documented threshold) instead
  of "little graphics memory".
- **Spark "What fits":** BF16 is not claimed: Unsloth gives no BF16 memory figure. 8 bits: 62.3 GB download, 40.5 GB
  in memory, estimate 41 GB.
- **Use step 3 and film line 7:** TYPO3's documentation does not call PAGEVIEW recommended, so the page says what the
  changelog and reference say ("intended for rendering a full page and needs less configuration"), and the film uses
  the brief's fallback line.
- **Film pictures re-captured** (not in the brief's list): the three page pictures in the Qwen film showed 37.0 GB,
  "37 GB download" and 43.9–44.3. The table cells are wrapped in the capture (same text) so the 24 px rule holds.
- **Mixer option `musicAt`** (not in the brief): needed because the corrected lines made the film outrun its bed;
  opt-in, other films unchanged. No second paid take was needed.
- **Voicing:** each line with `--line=N --force`, as the brief says; one take per line.
- **Mac Studio row and "in any build, even BF16" on the hardware page's Mac Studio** left as they are (BF16 is a
  114 GB download on 256 GB; not in the brief).
- **Wide tables:** the brief's speed and Q06 cells make the Qwen speeds table 1,652 px wide at a 1,280 px window (it
  scrolls inside its frame, as the overview's and hardware page's tables already do at 2,100+ px); the German TYPO3
  table is 1,332 px. Not shortened, since the brief gave the wording.

## 5. Verification

| Check | Result |
|---|---|
| Seeder dry run, seed, second dry run | 66 updated, 1 file (the SVG); then 0 updated, 524 unchanged |
| Translation of 10678, 10680, 10681 (`--fail-on-missing`) | 0 missing in de, zh, hu; after the film seed 0 missing (the 74-second alt text added) |
| Translation gap, whole site (`--dry-run --fail-on-missing`) | 0 missing, 0 pending in de, zh, hu |
| Memory script `--check` | in sync |
| Solr, site 505 | 221 indexed, 0 failed, 0 pending, 221 documents per core |
| Three pages × four languages | 12 of 12 answer 200 |
| Retired figures and phrases (script `verify.py`: 36,981,025,185 in all formats, 27.7 GB, 11 GB n-gram, 43.9–44.3, about 12 minutes, 40–54 MB/s, lower bound(s) in four languages, "4,096 tokens unless", `"~/Library`, Spark "in any build", "new in 14", "at least 90", 24.9, "published on 3 December", "runs on a laptop with 32"; 37.0 GB only next to `q4_K_M`) | **0 hits** in 12 pages, film transcripts included |
| Numbers of the English in the translations | all present; the only gap is Chinese "2760 亿 / 260 亿" for 276 / 26 billion (Inkling, unchanged, correct) |
| Commands (`<code>`) of the English in the translations | identical in all three |
| Links in the main column of the 12 pages | 72 unique, all 200 |
| Lab unit suite `ddev exec vendor/bin/phpunit -c Build/UnitTests.xml` | OK, 591 tests (no test pins a changed text) |
| Film tests `node --test Tests/JavaScript/` | 41 of 41 pass; `verify-film-lines.mjs` 627 lines, 0 problems |
| Films on their pages, 2 films × 4 languages | new files 200, tracks en/de/zh/hu, played to the end (16× speed), transcripts carry the new lines in each language; no cue overlaps the next in all eight tracks |
| Paid takes | 3 (qwen-4-35b lines 2 and 7, hardware line 3), each heard correctly by Whisper; no second take |

## 6. What remains unverified

- Which Ollama build Windows, Linux and a DGX Spark receive for `qwen4` (the page says 36 to 37 GB as Ollama lists).
- Every "Yes" in the machine table for a machine the lab does not have: a 32 GB laptop, the MacBook Pro M5 Max 128 GB,
  the Mac Studio 256 GB, a DGX Spark, a 24 GB card, the Mac Pro 5,1. They are arithmetic from Unsloth's figures.
- The 8-bit build (UD-Q8_K_XL) was never run here.
- nr-llm's "about 46,000 tokens" is recorded only in the F7 write-up; the raw logs do not keep the message.
- Hugging Face's blog gives "~3.8B active" and "~20.5B" PLE parameters; the page follows the model card (3 B, 20 B).
- The visual review of the new pictures was done on the contact sheets only; no tester round.

## 7. After the orchestrator's review (2026-12-06)

The orchestrator read the corrected English page against the brief and the evidence, compared the four languages, and
changed three things:

- **Reading dates of the sources.** Every source ended with the fixed "read on 5 December 2026", so the eight sources
  first read on 6 December carried that date in their title and the wrong one behind it. A source can now name its own
  day (`read: '2026-12-06'` on the item, `DeveloperToolsPayload::SOURCES_DATES`), and a record of our own that has no
  reading date says `read: none` (the lab's measurements). The test checks that every linked source ends with exactly
  one reading date. The overview's new source got the same treatment.
- **The lab's rows of the speed table are one row per prompt and day** (four rows instead of two with both days in one
  cell): 41.5–44.3 and 40.8–43.5 tokens/s at 507 tokens, 40.1–45.2 and "41.2 and 45.2; one run at 23.5" at 3,943. The
  figures are unchanged; the cells are shorter and each row has one date.
- Reseeded, translated (0 missing), page caches flushed; the Qwen page in four languages shows eight sources read on
  6 December, no title with a second date, and the same two mentions of the 23.5 run in each language.

**Done after this review (2026-12-06, 09:40 to 10:10, after the whole-lab Solr reindex had finished):**

- **The speed-table picture captured again** with the same script (`qwen-shots-20261206.mjs`: columns Hardware, Build
  and Result, cells wrapped at 958 CSS px, 3 device px). It now holds ten rows (2874 × 2061 instead of 1671 px). The
  Result column no longer carries the dates: they are in the Date column, which the picture leaves out, so the two
  507-token rows and the two 3,943-token rows read alike except for their figures. The other two pictures captured
  today (numbers band and machine table) came out byte-identical and stayed.
- **Crop changed** (`films/remake/qwen-4-35b.mjs`, beat "Speed"). From rule to rule, the M5 Max llama.cpp row through
  the lab's five rows is 1440 source px tall and would reach 23.4 px. The crop now runs from the ink of the M5 Max row to
  the ink of the llama-bench row, 20 px around it (`[0, 0.2916, 1, 0.6676]`), at the table's full width. Scale 0.601:
  the 40 px text becomes 24.05 px, as in the cut before. A crop narrowed to the text would reach 24.5 px, but the
  push-in (to 1.03) then cuts the RTX 5090 cell at the right edge. Focus stays `left`. Review checks: none failing.
- **Rendered with the sound unchanged:** no voice call, no paid call. `qwen-4-35b-7f427e7c.mp4` → `qwen-4-35b-7cd62790.mp4`:
  73.879 s and 2216 frames as before; the audio stream is byte-identical (same SHA-256 of the AAC packets, −16.1 LUFS,
  −1.9 dBTP); the four caption tracks are byte-identical, from `translate-film-captions.mjs` (memories). `film.json`
  differs only in the file names and sizes. The picture differs from 39.0 to 50.5 s (the speed beat), with encoder
  settling to 58.3 s (mse ≤ 5), and is identical from 59 s on.
- **Seeded:** `sitepackage:films:seed --film=qwen-4-35b` (3 file fields). The seeder replaces only the default
  language's file references. It deleted the de/zh/hu references and created none, so the translated pages showed the
  film's heading without a player. `sitepackage:content:translate --site=505 --pages=10680 --fail-on-missing` put them
  back (3 records synchronised per language, 0 missing), and page caches were flushed. Afterwards: films seeder dry
  run 0 changes, `seed-developer-tools --dry-run` 0 updated / 534 unchanged, translation dry run 0.
- **On the page:** en, de, zh and hu answer 200, play `qwen-4-35b-7cd62790.mp4` (200) to the end at 73.88 s, four
  tracks of 18 cues each, no cue over the next. The hardware film was checked the same way after the clean-up:
  `hardware-c476f364.mp4`, 4 × 4 tracks, 12 cues, played to the end.
- **Unreferenced film files removed: 256** from `fileadmin/films/` (488 MB → 252 MB), through TYPO3's file API
  (`File::delete()`) by a temporary script in the container's `var/`. For each file, checked: no live
  `sys_file_reference` (any workspace), no `sys_refindex` entry outside `sys_file_metadata`, no row in the database
  dump that names it other than its `sys_file` row, no mention in the repositories outside the reports and reviews,
  and none in `llms.txt` or the sitemap. Among them: Qwen's `afba4c95` and `7f427e7c` sets (12 files), hardware's
  `4db6a3c0` tracks and `9b7899bc` set (10). The other 234 are leftovers of earlier rounds in 59 other folders: replaced
  MP4s, posters and tracks, `_01` duplicates, and the unused copy `films/usability-slogans-long/`. The seeder reads
  `films/usability-slogans/`; its dry run reports 0 afterwards. Every one of the 267 remaining files has live
  references. Left in place: 12 folders that are now empty, and `films/.DS_Store`, which is not indexed.
- **Tests:** `node --test Tests/JavaScript/` 41 of 41, `verify-film-lines.mjs` 627 lines with 0 problems, and
  `phpunit -c Build/UnitTests.xml` OK (591).
