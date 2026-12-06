# F7: films of the section "Developer tools", and the local-model runs

Worker report, 2026-12-05 (film worker F7, Opus 5.5, implementation sub-agent). Nothing committed, pushed or
tagged; no Composer, no `ddev lab-update`, no reseed, no `cache:flush`; no paid call. The owner's screen was not
used: no OpenIDEA or T3 Code window was opened or captured by this worker.

## In short

- **Seven silent cuts**, all without a `pending` picture:

  | Film | Silent cut | Length | Cap | Pictures |
  |---|---|---|---|---|
  | `developer-tools` | `packages/site_package/Build/Film/reviews/developer-tools/developer-tools-silent.mp4` | 49.3 s | 60 s | page, our two diagrams (OpenIDEA, T3 Code), the real Ollama run, the package table |
  | `local-models` | `…/reviews/local-models/local-models-silent.mp4` | 47.3 s | 60 s | page, Ollama on this Mac, nr-llm in the lab's backend answering through it |
  | `qwen-4-35b` | `…/reviews/qwen-4-35b/qwen-4-35b-silent.mp4` | 66.7 s | 75 s | page, real Ollama/llama.cpp transcripts, the TYPO3 test set, `ollama launch claude` |
  | `openidea-t3-idea` | `…/reviews/openidea-t3-idea/openidea-t3-idea-silent.mp4` | 59.1 s | 90 s | interim form: page, Patrick Gaumond's README, the installed `plugin.toml`, `brew info` |
  | `t3-code` | `…/reviews/t3-code/t3-code-silent.mp4` | 68.4 s | 90 s | interim form: page, our diagram, `brew info` |
  | `inkling-small` | `…/reviews/inkling-small/inkling-small-silent.mp4` | 61.5 s | 75 s | the rewritten page, our routes diagram, the recipe's GitHub page |
  | `hardware` | `…/reviews/hardware/hardware-silent.mp4` | 53.7 s | 75 s | the page only |

  Lengths rest on estimated line lengths (no voice yet). Stills and contact sheets beside each cut.
- **Qwen 4 35B on this MacBook Pro M1 Max 64 GB**: details below. 4 of 10 TYPO3 questions right in most runs.
- **What did not work as documented**: nr-llm cannot reach `host.docker.internal` until it is allow-listed in
  `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts']`, and the lab's AI chat does not fit a 16k context (its
  transcript is about 46,000 tokens). `ollama launch claude` works but writes into `~/.ollama/config.json` and
  `~/.claude.json`. Details under "The documented steps, tried".
- **OpenIDEA and T3 Code screenshots** have not arrived (`footage/openidea-t3-idea/shots/shots.md` and
  `footage/t3-code/shots/shots.md` do not exist at 22:40). Both films are in the interim form the planning thread
  asked for; their pages are unchanged.

## Qwen 4 35B measured on this machine

**Status: final.** Machine: MacBook Pro, Apple M1 Max, 64 GB unified memory, macOS 26.7.3 (25G342); not one of
the owner's four machines. Date: 5 December 2026. The 1-minute load of this shared machine stayed between 2 and
44 all evening (other workers' renders and builds, and the model's own threads while it runs). **Each number
carries the load at its start; the ones taken from a start below 8 are marked "quiet start".** A number taken under
load is a lower bound.

> **Correction of 6 December 2026** (fact check QA5, `qa5-qwen-fact-check.md`; the text below is left as written,
> superseded figures are marked **[superseded 6 Dec]**).
>
> - **Which build this Mac ran.** `ollama run qwen4` on Apple silicon fetched Ollama's **MLX build (`nvfp4`, runner
>   `mlx`, digest `8669a5d169d3`)**: the local manifest `~/.ollama/models/manifests/registry.ollama.ai/library/qwen4/latest`
>   sums to **35,892,108,534 bytes = 35.9 GB** (33.4 GiB), which is what is on disk. The **36,981,025,185 bytes = 37.0 GB**
>   below are the registry manifest of the GGUF build `q4_K_M` (`raw/02-ollama-qwen4-manifest.json`), which this Mac
>   never ran. Ollama prints decimal gigabytes with the decimals cut off (`format/bytes.go`): `ollama list` shows
>   "35 GB" for 35.9 GB, `ollama ps` "24 GB"/"25 GB" for 24.8 to 25.8 GB.
> - **Footprint unit.** The sampler's "27699 MB" are mebibytes (macOS `footprint` counts in 1,024s; `mem-sample.sh`
>   multiplies GB by 1,024) and include a 36 MiB Node driver: **about 29 GB (27,699 MiB)**, not 27.7 GB. The 25.6 GB
>   of the run under load are likewise 25,652 MiB, about 26.9 GB.
> - **Download time.** The server log (`raw/03-ollama-serve-pull.log`, copied from
>   `~/projects/film-runs/dev-tools-local-models/logs/ollama-serve-1.log`) shows `13m10s` for `POST /api/pull`
>   (18:14:37 to 18:27:47): 35.9 GB in 790 s is **45 MB/s on average**. The progress display (summary in
>   `raw/03-ollama-pull-summary.txt`; the 7,981-line log stays outside the repository) shows median 48 MB/s, 5th to
>   95th percentile 38 to 51, maximum 54, minimum 18. Ollama was installed with Homebrew (`raw/01-install.txt`).
> - **Speed, repeated on 6 December** (`raw/60-repeat-20261206/`, same script, MLX build, context 16,384, thinking off,
>   temperature 0, at most 128 tokens; load 3.5 to 6.0): 507-token prompt 40.76, 43.45, 41.10 tokens/s; 3,943-token
>   prompt 41.15, 45.18 and **23.53** (118 tokens; the load rose from 4.49 to 5.99 during that run). Prompt processing
>   243.0, 562.0, 572.0 and 277.4, 473.9, 465.8; load time 12.11 s; `ollama ps` 24 or 25 GB, "100% GPU"; final API
>   reading 24,795,378,156 bytes. Over both days eleven of twelve runs wrote 40.1 to 45.2 tokens/s. The 5 December
>   figures in full: 41.51, 43.86, 44.31 (generated 120, 101, 111 tokens) and 41.16, 45.22, 40.13 tokens/s; the
>   "43.9, 44.3" below are repetitions 2 and 3 only. **"A number taken under load is a lower bound" does not hold**:
>   the repeat ran at a lower load and was not faster.
> - **Multi-token prediction.** Ollama's MLX runner drafts tokens with the model's MTP head ("drafting=shared-verification",
>   "speculative decode stats" in `raw/60-repeat-20261206/repeat-serve.log`); Unsloth reports its MTP figures separately.
> - **Default context.** Ollama 0.40.21 chooses it by VRAM (4k below 24 GiB, 32k from 24 to 48 GiB, 256k from 48 GiB;
>   docs.ollama.com/context-length); this server log shows `total_vram="51.8 GiB" default_num_ctx=262144`. The
>   "4,096" below is the FAQ's older figure.
> - **llama.cpp.** `pp512` 633.89 and `pp4096` 634.58 round to 634 and 635; the n-gram table is 10,986.57 MiB = 11.5 GB,
>   not "11 GB"; the llama-server run used the page's command plus `-c 16384 --port 8091`.

### Downloads (measured)

| What | Command | Size | Source of the number |
|---|---|---|---|
| Ollama `qwen4` (= `qwen4:latest` = `qwen4:35b-a3b` = `qwen4:35b-a3b-q4_K_M`, the same blob `sha256:daea797ee6a0…`) | `ollama pull qwen4` | **36,981,025,185 bytes = 37.0 GB (34.4 GiB)** **[superseded 6 Dec: the GGUF build; this Mac ran the MLX build, 35.9 GB]**: model 36,078,191,648, vision projector 902,822,112, licence and parameters 11,425 | registry manifest (`footage/qwen-4-35b/raw/02-ollama-qwen4-manifest.json`, `02-ollama-tags.txt`); `ollama list` prints "35 GB" |
| Unsloth `UD-Q4_K_XL` GGUF | `llama-server -hf unsloth/Qwen4-35B-A3B-GGUF:UD-Q4_K_XL` | **36,239,364,384 bytes = 36.2 GB** in two parts (24,719,106,144 + 11,520,258,240), **plus the vision projector `mmproj-BF16.gguf`, 902,822,144 bytes, which `-hf` downloads by default** | Hugging Face API and the files in `~/.cache/huggingface/hub` |

Download speed on this connection: 40–54 MB/s (Ollama, about 12 minutes; the GGUF about 15 minutes). **[superseded 6 Dec: Ollama 13 min 10 s, 45 MB/s on average]**

`ollama show qwen4` (0.40.21) prints architecture `qwen4_moe`, parameters **56.8B** (35B plus the 20B n-gram
embedding and the 2B multi-token-prediction head), context length 1,048,576, quantization `nvfp4` (although the tag
is the registry's `35b-a3b-q4_K_M`; reported as printed), thinking levels false/low/medium/high/xhigh/max with
**default high**, and the defaults temperature 1, top_k 20, top_p 0.95, min_p 0: the model card's thinking-mode
values the Qwen page recommends. (`raw/10-ollama-show.txt`)

### Speed, load time, memory

**Ollama 0.40.21** (`ollama serve` with `OLLAMA_CONTEXT_LENGTH=16384`, 127.0.0.1; API `/api/generate`, thinking
off, temperature 0, 128 tokens to generate; `footage/qwen-4-35b/speed-ollama.mjs`):

| Run | Prompt | Prompt processing | Generation | Load (1 min) at start → end |
|---|---|---|---|---|
| **quiet start**, 22:27 (`raw/21-speed-ollama-quiet.log`) | 507 tokens, reps 2 and 3 (rep 1 includes warm-up) | **568, 572 tok/s** (rep 1: 250) | **43.9, 44.3 tok/s** **[6 Dec: rep 1 was 41.5; the full range is 41.5–44.3]** (rep 1: 41.5) | 5.9 → 8.3 |
| quiet start, 22:27 | 3,943 tokens, reps 1–3 | 289, **485, 481 tok/s** | **41.2, 45.2, 40.1 tok/s** | 8.3 → 11.1 |
| under load, 19:11 (`raw/20-speed-ollama-try1-under-load.log`) | 476 tokens | 178, 496, 551 tok/s | 26.0, 35.9, 28.6 tok/s | 10.3 → 12.5 |
| under load, 19:11 | 3,323 tokens | 201, 473, 457 tok/s | 31.1, 33.5, 21.7 tok/s | 12.5 → 17.7 |
| `ollama run qwen4 --verbose` (CLI, thinking on, 21:45, `raw/50-ollama-run-tca.txt`) | 42 tokens | 11.8 tok/s (cold) | **41.2 tok/s** over 7,925 tokens | 12.7 → 12.2 |

- **Load time** (`load_duration`, cold): **8.3 s** (quiet start), 10.8 s and 9.1 s under load.
- **Memory**: `ollama ps` **24.9 GB** (19:13) and **25.8 GB** (22:28), both "100% GPU", context 16,384, runner
  **mlx**; the largest summed footprint of the Ollama processes (Activity Monitor's "Memory", sampled every 2 s by
  `mem-sample.sh`) **25.6 GB** and **27.7 GB** **[superseded 6 Dec: MiB, about 26.9 GB and 29 GB]**. The server log shows that Ollama runs this model on this Mac with its
  MLX runner and uses the multi-token-prediction head (`speculative decode stats … acceptance=0.79`).

**llama.cpp 1.1.1** (build 12977, Homebrew):

- `llama-bench -hf unsloth/Qwen4-35B-A3B-GGUF:UD-Q4_K_XL -p 512,4096 -n 128 -r 3` (the WP10 section 7 command
  plus 4,096), **quiet start (load 6.6, 21.3 at the end; the bench's 8 threads count)**: **pp512 633.9 ± 21.4 tok/s,
  pp4096 634.6 ± 25.8 tok/s, tg128 44.6 ± 0.3 tok/s**; model reported as "qwen4exp 35B.A3B Q4_K - Medium, 33.74 GiB,
  56.38 B", backend BLAS, MTL (`raw/40-llama-bench.txt`). Unsloth publishes 91.2 tok/s for this build on an M5 Max.
- The page's `llama-server` command (`--load-mode mmap --lazy-mode on -ot per_layer_token_embd=CPU --temp 1.0
  --top-p 0.95 --top-k 20 --min-p 0.0`) with `-c 16384` **works as written**: listening after **4.1 s** (weights
  already in the page cache from the bench), one request answered at 86.7 tok/s prompt and **46.1 tok/s**
  generation (`raw/41-llama-server.log`, `raw/41-llama-server-q01.json`). It starts 4 slots by default.
- **Memory, from llama.cpp's own log** (`raw/42-llama-server-verbose.log`, `-lv 4`): "projected to use **23,565 MiB
  of device memory**"; Metal model buffers 22,326 + 398 MiB, KV cache 320 + 80 MiB, recurrent state 252 MiB, compute
  189 MiB, vision projector 861 + 248 MiB; the n-gram table `per_layer_token_embd` (**10,986 MiB**) stays
  memory-mapped on the CPU side with lazy reads. The process footprint (1.9 GB) does not count memory-mapped weights,
  so it is not a memory figure here.

**For the Qwen page's 32 GB sentence:** observed on this machine at a 16,384-token context, Ollama's 37 GB **[superseded 6 Dec: 35.9 GB MLX]** build
occupied 24.9–25.8 GB (`ollama ps`), and llama.cpp's UD-Q4_K_XL build with the page's command projected 23.0 GiB
(23,565 MiB) of device memory with the 11 GB **[superseded 6 Dec: 11.5 GB]** n-gram table left on disk. Both are below 32 GB; whether a 32 GB
laptop also holds the IDE, the browser and a larger context was not tested.

### The TYPO3 test set (final)

Ten questions written before any run, each with the answer it must contain and what makes it wrong, checked
against TYPO3 14.3.12's source and changelog in the lab's container (`footage/qwen-4-35b/testset.json`, sources
per question). Model `qwen4` in Ollama 0.40.21, **thinking on (the model's default, "high")**, the model card's
thinking-mode values that the page recommends and that are also Ollama's defaults for this tag (temperature 1.0,
top_p 0.95, top_k 20, min_p 0), context 16,384, at most 12,000 generated tokens per answer. Three runs per question
(answers vary at temperature 1.0). Runner `footage/qwen-4-35b/run-testset.mjs`; every answer with its full
thinking in `footage/qwen-4-35b/raw/testset/<id>-run<n>.{md,json}`; scores with reasons in `scores.json`.
The correctness runs ran without a load gate (agreed with the planning thread); the load at each start is in
`raw/testset/runs.jsonl` (7.6 to 44).

**Score: 4 of 10 questions right in at least two of three runs; 11 of 30 runs right; first run alone 4 of 10.**
Seven of the 30 runs reached the 12,000-token limit, five of them without writing any answer (the thinking runs
in circles: "I faintly imagine…", "Hmm, maybe").

| Question | Runs (R right, w wrong) | What went wrong |
|---|---|---|
| Q01 TCA `select` with `selectSingle` | w R R | run 1: items as `['Default', 0]`; its reasoning claims the `label`/`value` form was deprecated in v13, the opposite of `TcaMigration::migrateItemsToAssociativeArray()` |
| Q02 TypoScript `PAGEVIEW` | w w w | doubts that `PAGEVIEW` exists (run 1), or uses `FLUIDTEMPLATE`'s `templateRootPaths` instead of `paths.`; folder `Page/` instead of `Pages/` in all three |
| Q03 Fluid `f:link.page` | R R R | – |
| Q04 XLIFF 2.0 label file | R R w | run 3 mixes XLIFF 1.2 (`<body>`, `source-language`) into the 2.0 file and leaves out `trgLang`, so TYPO3's loader reads it as the default language: "Submit", not "Absenden" |
| Q05 `Services.yaml` vs PHP attribute (public service) | w w R | runs 1 and 2 deny that an attribute exists; Symfony's `#[Autoconfigure(public: true)]` does; run 2 also claims `makeInstance()` bypasses DI |
| Q06 site set setting | w w w | two runs without a complete answer; run 3 uses `type: integer` (TYPO3 14: `int`) and no `settings:` root |
| Q07 PSR-14 listener attribute | R w w | run 2 uses the constant `TYPO3_version`, removed in TYPO3 12.0 (the listener would throw on every cached page); run 3 no answer |
| Q08 DataHandler call | w w w | runs 1 and 2 no answer; run 3's recommended service passes `true` as `start()`'s third argument (a `?BackendUserAuthentication`): TypeError |
| Q09 Content Blocks definition | w w w | no run knows the 2.x layout `ContentBlocks/ContentElements/<name>/config.yaml`; run 2 says the package does not seem to exist (2.4.10 is installed in the lab) |
| Q10 console command registration | R w R | run 2 no answer |

**What it is good for, from these runs:** short, well-known APIs (Fluid ViewHelper arguments, XLIFF 2.0, TCA
items, `#[AsCommand]`) come out right most of the time; TYPO3 13/14 features that are newer (`PAGEVIEW`, site
sets, Content Blocks 2.x) do not, and the model says so less often than it guesses. It needs the documentation or
the installed source next to it (for example through the lab's skills or the IDE), and a person who checks.

**Speed while answering (not a speed claim):** generation 19 to 44 tok/s, median 38.6 tok/s, at loads 7.6 to 44;
answers took 18 s to 6 min, median about 5,900 generated tokens including the thinking.


## The documented steps, tried

| Step as the pages document it | Result on this Mac | What the page should say |
|---|---|---|
| Ollama: `brew install ollama` (formula, not as a service), `ollama run qwen4` | **Works.** 0.40.21; the model runs with Ollama's MLX runner. Ollama's own default context is 4,096 tokens **[superseded 6 Dec: by VRAM, 262,144 on this Mac]** (docs, as WP17's page says); for the test set and the agent it was started with `OLLAMA_CONTEXT_LENGTH=16384`. | nothing new |
| llama.cpp: `brew upgrade llama.cpp` to 1.1.1, then the page's `llama-server -hf … UD-Q4_K_XL --load-mode mmap --lazy-mode on -ot per_layer_token_embd=CPU …` | **Works as written.** `-hf` also downloads the 0.9 GB vision projector. | "`-hf` also downloads the 0.9 GB vision projector (`mmproj`)." |
| `ollama launch claude --model qwen4` | **Works**: Claude Code started on the local model and answered a question in print mode (`-- -p "…"`, `raw/51-ollama-launch-claude.txt`). Claude Code warned: *"Claude Code doesn't recognize the model "qwen4", so it assumes a context window of 1m tokens."* With Ollama at 16,384 tokens the two disagree. The launch **writes configuration into the user's home**: `~/.ollama/config.json` (`integrations.claude.models: ["qwen4"]`) and Claude Code's `~/.claude.json` and `~/.claude/` (run here with a scratch `HOME`, so this Mac's own configuration was not touched). Its answer was wrong ("FLUIDTEMPLATE" for TYPO3 14's page object; right: PAGEVIEW). | "It writes its settings to `~/.ollama/config.json`. Start Ollama with a context the agent can work with (`OLLAMA_CONTEXT_LENGTH`), and set Claude Code's context window for the model, because it does not know `qwen4`." |
| nr-llm in TYPO3 with the adapter `ollama` at `http://host.docker.internal:11434` | **Reachable** from the DDEV web container **with Ollama on 127.0.0.1** (OrbStack forwards; `OLLAMA_HOST` was not needed; `raw/01-host-docker-internal.txt` under `footage/local-models/`). **But nr-llm refuses the host**: "Provider endpoint host "host.docker.internal" is not allowed by the SSRF host filter" (nr-vault's filter for private addresses). After adding `host.docker.internal` to `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts']` (a file setting by design), the connection test found the model and **the lab's "Backend AI Chat" configuration answered through `qwen4`** (configuration test, 462 tokens). | see the patch below |
| The lab's AI chat on the local model | **Does not run at a 16k context**: nr-llm's tool loop stops with "The transcript exceeds the model context window even after pruning to its floor (estimated 46291 tokens > budget 11796)". The chat's system prompt with its tool definitions alone is about 46,000 tokens. A 64k context would be needed; the agreed limit for runs here was 16k, so this was not tried. The conversation showed no answer. | see the patch below |

### Proposed text for the local models page (`40-local-models.yaml`, block `connect`, English; not seeded)

Replace the paragraph "nr-llm in TYPO3." with:

> **nr-llm in TYPO3.** nr-llm 0.55.2, installed in this lab, has an adapter called ollama that needs no API key and
> an adapter called custom for any OpenAI-compatible endpoint, such as llama-server. In this lab's DDEV web
> container the host machine answers as host.docker.internal, also while Ollama listens on 127.0.0.1 only (checked
> on 5 December 2026 with DDEV 1.25.4 and OrbStack), so the endpoint is `http://host.docker.internal:11434`.
> nr-llm only calls that address once it is allowed: add `host.docker.internal` to
> `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts']` in `config/system/additional.php`; until then the connection
> test reports that the SSRF host filter refuses the host. **For the AI chat the model needs a large context**: the
> chat's instructions and tools take about 46,000 tokens, so start Ollama with `OLLAMA_CONTEXT_LENGTH=65536` or more
> and enter that context length on the model record; with 16,384 tokens the chat stops without an answer, while
> nr-llm's shorter tasks (a configuration test, summaries) work.

And add a code block after `connect-test`:

```php
// config/system/additional.php: let nr-llm call Ollama on the DDEV host
$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts'][] = 'host.docker.internal';
```

Note: 64k on this 64 GB Mac was not measured; the sentence says what nr-llm reports, not that 64k fits.

### For the Qwen page (WP17 owns it; numbers only, no patch)

The section "Qwen 4 35B measured on this machine" above is final. Suggested facts for its TYPO3 callout: the ten
questions, 4 of 10 right in at least two of three runs, 11 of 30 runs right, five runs without an answer within
12,000 tokens, the wrong answers named in the table below; link to `testset.json` if the page publishes the prompts.


## Installed on this Mac, and how to remove it (the owner decided: everything stays)

| What | Version | Where, size | Remove with (only if wanted) |
|---|---|---|---|
| llama.cpp (upgraded from 1.1.0) | 1.1.1, build 12977 | Homebrew formula (dependency of whisper.cpp) | Homebrew offers no way back to 1.1.0; `brew uninstall llama.cpp` only if whisper.cpp goes too |
| ollama (new, formula, **not** registered as a service) | 0.40.21 | Homebrew, 71.6 MB | `brew uninstall ollama` |
| mlx, mlx-c (new, dependencies of ollama) | 0.32.5, 0.8.0_1 | Homebrew, 178.2 MB + 1 MB | `brew uninstall mlx-c mlx` after ollama |
| xz (upgraded as a dependency) | 5.8.4 → 5.8.5 | Homebrew | keep |
| Ollama model `qwen4` | – | `~/.ollama/models`, 33 GiB on disk | `ollama rm qwen4` (with `ollama serve` running), then `rm -rf ~/.ollama` |
| GGUF `unsloth/Qwen4-35B-A3B-GGUF` UD-Q4_K_XL and `mmproj-BF16.gguf` | snapshot `85a51187…` | `~/.cache/huggingface/hub/models--unsloth--Qwen4-35B-A3B-GGUF`, 35 GiB | `rm -rf ~/.cache/huggingface/hub/models--unsloth--Qwen4-35B-A3B-GGUF` |
| Run folders | – | `~/projects/film-runs/dev-tools-local-models/` (logs, the scratch HOME of `ollama launch claude` under `claude-scratch/`), `~/projects/film-runs/dev-tools-demo/` (the demo project), `~/lab-backups/2026-12-05/f7/` (backup of `additional.php`), `~/lab-backups/2026-12-05/f7-blind/` (pictures-only test folders) | `rm -rf` each when no longer needed |

Nothing is running: `ollama serve` and `llama-server` were stopped after every capture (checked with `pgrep`).
Install transcript: `~/projects/film-runs/dev-tools-local-models/logs/01-install.txt`.

## What was changed in the lab, and restored

- DDEV snapshot before any change: **`f7-before-nrllm-20261205`**.
- Created for the nr-llm capture and removed again: backend admin `f7-film-run` (uid 343, English, random password
  never printed; session from `Build/Film/backend-session.php`), nr-llm provider uid 2 "Ollama on this Mac" and model
  uid 8 `qwen4` (created and deleted through the DataHandler, then removed from the tables:
  `footage/local-models/capture/nrllm-local.php setup|restore`), the AI chat's configuration `backend-ai-chat`
  (uid 12) pointed at model 8 during the capture and **back on model 3**. Removed afterwards, all rows of user 343:
  `be_users`, `be_sessions`, `be_dashboards`, `sys_history` (6), `sys_log` (9), `sys_lockedrecords` (1),
  `tx_nrllm_agentrun` uid 25 and its event, `tx_nrmcpagent_conversation` uid 122 and its message uid 1075.
  Other workers' rows (telemetry of user 2 at 21:09) were left alone.
- `config/system/additional.php` (not tracked by git): for about 15 minutes it carried
  `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts'] = […, 'host.docker.internal']`; restored from the backup,
  SHA-1 `1d7495e48ad1ebf10eb42cea424784c11add4a83` before and after.
- Not touched: `.openidea/`, the page YAML, the seeders, any cache.
- Observed, not changed: the lab's AI-chat worker loop (`docker/coolify/ai-chat-worker.sh`) was running, and it
  took the capture's turn.

## Changes to shared files (minimal, additive)

| File | Change | Why |
|---|---|---|
| `packages/site_package/Build/Film/films/remake/index.mjs` | seven imports and spreads (`developerTools`, `localModels`, `hardware`, `inklingSmall`, `openideaT3Idea`, `t3Code`, `qwen4`) | registering the films |
| `packages/site_package/Build/Film/films/remake/design-film.mjs` | `hubFilm({ …, newFilm = false })` sets `newFilm: true` on the spec | the planning thread's request: new films that replace no old film |
| `Tests/JavaScript/FilmDesign.test.mjs` | the remake test checks `newFilm` films for **no** old film of the same id, all others as before | the failing test the finishing worker reported; now 40 of 40 pass |
| `packages/site_package/Build/Film/README.md` | two sentences on `newFilm` | documentation |

`film.html`, `lib/*` and `render-films.mjs` were not changed. `node --test 'Tests/JavaScript/*.test.mjs'`: 40 pass,
0 fail. `footage/_tools/verify-film-lines.mjs`: 632 terminal lines, 0 problems.

New, all F7: the seven specs in `films/remake/`; `footage/{developer-tools,local-models,qwen-4-35b,hardware,inkling-small,openidea-t3-idea-f7,t3-code-f7}/`
(capture scripts in `footage/developer-tools/capture/` and `footage/local-models/capture/`, the line finder
`footage/developer-tools/tools/lines.py`, the test set and its runner and scores in `footage/qwen-4-35b/`);
`reviews/{developer-tools,local-models,qwen-4-35b,openidea-t3-idea,t3-code}.md`; this report and
`films-f7-shot-list.md`. The folders `footage/openidea-t3-idea-f7/` and `footage/t3-code-f7/` are named so that
they do not collide with the other agent's `footage/openidea-t3-idea/` and `footage/t3-code/`.

## The neutral demo project

`~/projects/film-runs/dev-tools-demo/`: site package `example/demo-site` (`demo_site`) of the fictional "Alder &
Pine Woodworks": site set with two settings, TypoScript with PAGEVIEW, a TypoScript draft with one unclosed block,
page TSconfig, Fluid page template with layout, partial and an own ViewHelper, labels in en/de/fr/it with one missing
Italian translation, a teaser TCA without image, `Services.yaml` with a tag-registered listener; git, branch `main`,
two commits, no remote, author "Demo Author <demo@example.com>"; `TASKS.md` with the two tasks, `READY.md`.
TYPO3 14.3.12's own tools (`~/projects/film-runs/dev-tools-demo-lint.txt`): the TypoScript syntax scanner finds 0
errors in `setup.typoscript` and `page.tsconfig` and exactly `brace.missing` at line 14 of the draft; `php -l`,
`typo3 lint:yaml` and `xmllint` clean; `typo3 fluid:analyse --stdin` parses layout and partial, and reports for the
page template only that `demo:readingTime` cannot be resolved because the extension is not installed anywhere.

## Pictures-only tests

Each with a fresh subagent that got only the stills (no film name, no transcript); answers verbatim in
`packages/site_package/Build/Film/reviews/<id>.md`.

| Film | Its one-sentence reading | Fixed after it |
|---|---|---|
| `developer-tools` | "three developer tools for TYPO3 … for TYPO3 developers and integrators" | opening cards cut at the edges; a clipped word in the table |
| `local-models` | "running an open-weight model on your own computer and connecting it to TYPO3" | the diagram beside the memory paragraph now whole |
| `qwen-4-35b` | "its point is that you should check what the model says: 4 of 10" | – (what it missed is what the voice says) |
| `openidea-t3-idea` | iteration 1 and 2: "t3-idea, a TYPO3 plugin by Patrick Gaumond, running inside OpenIDEA" | README crops recaptured: headings in, no cut lines (iteration 2 confirmed) |
| `t3-code` | iteration 1 and 2: "T3 Code … for TYPO3 developers and agencies" | cut headings and steps, clipped diagram (iteration 2 confirmed) |

Common to all: jargon (TCA, MCP, DDEV) and the meaning of numbers are left to the voice; the lab's address is
shown as it is.

## Found on the pages, for their owners

1. **Tables run past the page width at 960 and 1100 px** (overview "What in this lab matters", hardware "The four
   machines compared" and "Which machine for which job", Qwen "Speeds others have published"): the last column is cut
   and scrolls sideways. The films crop to the first columns.
2. **Inkling Small page (WP17)**: "Our own numbers from the Mac Studio and the two Sparks will follow in this table"
   and the callout "Not measured yet … The test will be the same as for Qwen 4 35B" contradict the owner's decision
   of today (no measurements on his machines). The film leaves both sentences out.
3. **Hardware page**: "Which Linux and Windows versions install on this tower … is one of the measurements that
   follow" and the callout "Our own numbers follow" contradict the same decision. The film leaves both out.
4. **Our diagram `t3-code-remote.svg`** numbers the host "01" with no "02"; in `openidea-t3-idea.svg` the arrow labels
   "project.read" and "MCP (stdio)" touch the box edges (both pictures-only tests noticed).
5. **The Qwen page's speed table** says "The lab's own run on a MacBook Pro with M1 Max and 64 GB is added to this
   table when it is complete": the numbers are now in this report.

## Film tables: old line, new line, reason

The tables of WP10 report section 6 are not edited; the changes are listed here. "Old" is the WP10 table.

### `developer-tools` (hub film, at most 60 s, `films/remake/developer-tools.mjs`)

| # | Old picture / line | New picture / line | Reason |
|---|---|---|---|
| 1 | The section page with its three cards · "Three tools for TYPO3 developers: an IDE that understands TypoScript, one desk for your coding agents, and models that run on your own machine." | The three cards of `/developer-tools/` (crop, titles 52 px at 3x) · "Three tools for TYPO3 developers: an editor that understands TypoScript, one desk for your coding agents, and models that run on your own machine." | "IDE" spoken is unclear; same claim |
| 2 | OpenIDEA with a t3-idea completion | Our diagram `openidea-t3-idea.svg` until the real OpenIDEA screenshots exist, then the first of them · line unchanged except "Patrick Gaumond's t3-idea plugin" | the application picture comes from the other agent's shots |
| 3 | T3 Code: two threads, one diff | Our diagram `t3-code-remote.svg` until the T3 Code screenshots exist · line unchanged | same |
| 4 | Terminal: `ollama run qwen4` answering a TCA question · "And a local model answers TYPO3 questions without sending code anywhere." | The real `ollama run qwen4` run on this M1 Max · "And a local model answers TYPO3 questions without sending code anywhere. Check what it says." | real run, named machine; its answer used the old item format |
| 5 | The package table | The first two columns of the table (the third runs past the page width at 960 and 1100 px: the table scrolls sideways on the page, see "Found on the pages") · line unchanged | readability |
| 6 | Close: `brew install --cask t3-code` · "Every install step is on the pages, for macOS, Windows and Linux." | Close: `ollama run qwen4` · "Each tool installs on macOS, Windows and Linux. The steps are on the pages." | the old line ran 5.8 s (close at most 4 s): the first sentence is said over the last beat; the close shows the command this film actually ran |

### `local-models` (hub film, at most 60 s, `films/remake/local-models.mjs`)

| # | Old | New | Reason |
|---|---|---|---|
| 1 | Our stack diagram · "A model on your own machine keeps client code where it is, and has no meter running." | The page's hero and its three cards (the opening is a page) · "… and no meter is running." | opening rule; the diagram is a picture of the page's own beat 2 now |
| 2 | "The memory sum typed: 35 billion × 4 bits ÷ 8 = 17.5 GB" | The page's own "Memory first" paragraph with that sum (crop) · "First check the memory: parameters times bits per weight, divided by eight, plus room for the context." | a typed sum is no real picture; the page holds the same sum |
| 3 | Terminal: `ollama run qwen4` answering a TypoScript question · "Install a runtime and pull a model: Qwen 4 35B fits a laptop with 32 GB." | `ollama list`, then `ollama ps` on this M1 Max 64 GB · "Install a runtime and pull a model. Ollama lists Qwen 4 35B at 35 gigabytes; here it took 24 in memory." | measured here; "fits a laptop with 32 GB" was not tested on a 32 GB machine |
| 4 | nr-llm configuration with the Ollama adapter and `host.docker.internal` · "Point nr-llm in TYPO3 at it, and the AI chat uses the local model." | The provider form (adapter "Ollama (Local)", description naming host.docker.internal), then the configuration test of the AI chat's configuration answering through `qwen4` · "Point nr-llm in TYPO3 at it, and the AI chat's configuration answers through the local model." | the full chat needs about 46,000 tokens of context and did not run at the agreed 16k; the configuration test did |
| 5 | Thank-you card for Mia | The page's card "Thank you, Mia" (crop) · line unchanged | – |
| 6 | Close `curl -fsSL https://ollama.com/install.sh \| sh` · "Install steps for macOS, Windows and Linux are on the page." | same command · "The steps are on the page." | old line about 4.0 s, over the limit with the type-in |

### `qwen-4-35b` (at most 75 s, `films/remake/qwen-4-35b.mjs`)

| # | Old picture / line | New picture / line | Reason |
|---|---|---|---|
| 1 | Terminal: Qwen 4 answering, the title over it · "Qwen 4 35B: a one-million-token model that runs on your laptop." | The page's stats band (opening must be a page) · "Qwen 4 35B: three billion active parameters per token, a million tokens of context, Apache 2.0." | opening rule; old beat 2's facts joined here |
| 2 | The facts table · "35 billion parameters, three billion active per token, Apache 2.0." | The page's "Can my machine run it?" table · "Download plus context must fit into memory; the page does the sum for five machines." | the rewritten page's central table |
| 3 | `ollama run qwen4` downloading [37] GB · "With Ollama it is one command." | `ollama list` / `ollama show`, then `ollama ps` from this Mac · "With Ollama it is one command. Ollama lists the model at 35 gigabytes; on this 64-gigabyte MacBook Pro it took 24 in memory." | measured; the picture shows "35 GB" (Ollama's binary units) for the 37.0 GB download, so the line says what is shown |
| 4 | Typed TCA question; the answer · "Ask it a TYPO3 question, and check the answer against the docs." | The real answer (`ollama run qwen4 --verbose`), its old item format highlighted, then the TYPO3 14.3.12 source that migrates it · "Ask a TYPO3 question, then check: here it wrote the old item format, which TYPO3 14 only migrates." | the run showed exactly why to check |
| 5 | `llama-server …` starting; [x] tokens per second on the owner's MacBook Pro | The page's table of Unsloth's published speeds · "Unsloth published 91 tokens a second on an M5 Max; here, on an M1 Max under load, Ollama wrote 41." | no owner machine; the measured number with its machine and condition (41.2 tok/s CLI; llama-bench tg128 44.6 tok/s, see above, could replace it in the voice) |
| new | – | `node score-table.mjs`: the ten questions, R/w per run · "Ten TYPO3 questions, three runs each: four right in most runs. PAGEVIEW, site sets and Content Blocks were not." | the test set the brief asked for |
| 6 | Claude Code started with `ollama launch claude --model qwen4` · "Use it as your coding agent's model." | The real `ollama launch claude … -p "…"` answer · "It can also be your coding agent's model. Asked about TYPO3 14, it said FLUIDTEMPLATE; the answer is PAGEVIEW." | measured; the documented step works, its answer was wrong |
| 7 | Close `ollama run qwen4` · "Steps for macOS, Windows and Linux are on the page." | same command · "The steps are on the page." | close at most 4 s |

### `hardware` (hub film, at most 75 s, `films/remake/hardware.mjs`): owner's decision, no measurement on his machines

| # | Old | New | Reason |
|---|---|---|---|
| 1 | The four machines in one shot · "Four machines, four jobs for local models." | The page's table "The four machines compared" (first two columns) · line unchanged | no photo of the machines exists; the table is the page |
| 2 | The memory sum on screen | The page's "Memory arithmetic you can redo" examples (crop) · line unchanged | real page |
| 3 | MacBook Pro: Qwen 4 in the IDE, [x] tokens per second · "The MacBook Pro with 128 gigabytes carries Qwen 4 as your coding agent's model." | The page's MacBook Pro section ("What fits" with Unsloth's published 75 tok/s, "What it is best used for") · "… carries Qwen 4 as your coding agent's model. Unsloth published 75 tokens a second on it." | no run on his machine; the number is Unsloth's, named |
| 4 | Mac Studio: Inkling Small answering, memory at [x] GB · "… runs the largest model alone, quietly." | The page's Mac Studio section · "The Mac Studio with 256 gigabytes holds the largest model alone, with room for long contexts." | as the page says ("quiet single-user machine … long contexts") |
| 5 | Two Sparks and cable; endpoint answering · "Two DGX Sparks joined by cable serve the whole team, all day." | The page's Sparks section ("Joined by cable", "In TYPO3 work") · "Two DGX Sparks joined by their cable are the always-on model server for a team." | the page's words; no photo, no run |
| 6 | Mac Pro with `nvidia-smi` · line | The page's Mac Pro section, "What fits" and "In TYPO3 work" only · line unchanged | the paragraph above speaks of "measurements that follow"; left out of the crop |
| 7 | The job table · "Our own numbers for each machine are on the page." | The job table (first two columns) · "The page sets each job beside the machine that suits it." | there will be no own numbers |
| close | – | `ollama run qwen4 --verbose` · "Measure your own machine the same way." | the measurement command of the pages |

### `inkling-small` (hub film, at most 75 s, `films/remake/inkling-small.mjs`): owner's decision, no measurement

| # | Old | New | Reason |
|---|---|---|---|
| 1 | Mac Studio terminal, the mlx-vlm first run · "Inkling Small, Thinking Machines' open model, on hardware that fits on a desk." | The page's stats band "The numbers at a glance" · "Inkling Small, the open model of Thinking Machines: 276 billion parameters, 12 billion of them active." | no run; the opening is a page, never a terminal |
| 2 | The size table · "276 billion parameters, 12 billion active. At four bits it needs 132 to 170 gigabytes." | Our diagram `inkling-small-routes.svg` (two pictures: Mac Studio, two Sparks) · "At four bits it needs 132 to 170 gigabytes: a Mac Studio with 256 gigabytes, or two DGX Sparks that share it over their cable." | the numbers moved to the opening; the routes diagram is new |
| 3 | Mac Studio `mlx_vlm.generate`, memory at [x] GB · "On a Mac Studio with 256 gigabytes, the MXFP4 build runs with MLX." | Two beats: the page's table "Can my machine run it?" · "The page does the sum for each machine. One Spark or a laptop with 128 gigabytes is not enough." and the page's Step 3 with the model card's command · "On the Mac Studio it is one mlx-vlm command, the one on the model card." | no run; the page's own steps |
| 4 | Two Sparks, the server log · "On two DGX Sparks, Mia's recipe splits it across both, joined by their ConnectX cable." | The page's "Whose work this is" and the recipe's public GitHub page · "On two Sparks, the recipe of Mia's AI Lab splits every layer across both, built on the runtime of keys." | credit as the recipe states it |
| 5 | A TYPO3 question, [x] tokens per second · "Our first TYPO3 test: [result]." | The page's table "Speeds others have published" (only the table) · "keys measured about 24 tokens a second for open-ended work; Mia's AI Lab 34 for a single request." | their measurements, named; no test of ours |
| 6 | The limits callout · "It does not run in llama.cpp or Ollama yet." | unchanged | – |
| 7 | Close: the recipe's GitHub page · "The recipe and every source are linked on the page." | Close `pip install -U mlx-vlm` (Step 2 of the page) · "Every source is linked on the page." | the clone line is wider than the safe area; old line over 4 s |

### `openidea-t3-idea` (at most 90 s, `films/remake/openidea-t3-idea.mjs`): interim form, no screen of the owner

Built after the planning thread's instruction of 2026-12-05 from what needs nobody's screen. Each beat names in
`screenshot:` the shot (shot list A) that can replace or join its picture later; the voice lines stay true then.

| # | Old picture / line | New picture / line | Reason |
|---|---|---|---|
| 1 | OpenIDEA with the lab open, a TypoScript problem underlined · "Your IDE can know TypoScript. OpenIDEA with t3-idea finds an unclosed block before TYPO3 does." | The page's section "What OpenIDEA is" with our diagram · "OpenIDEA is an open-source editor; Patrick Gaumond's T3-Idea plugin teaches it TYPO3." | no screen yet; "before TYPO3 does" was not shown by anything |
| 2 | `page.10 = ` → completion list · "Complete object types and properties, and constants from the site settings." | The README section "TypoScript and TSconfig" (github.com/gaumondp/t3-idea) · "For TypoScript and TSconfig its README lists completion of object types, go to definition, and problems such as an unclosed block." | attributed to the README, which states exactly this |
| 3 | A Fluid template, ctrl-click on a partial · "Jump from a partial, a layout or a ViewHelper straight to its file." | README section "Fluid" · "In Fluid templates it completes ViewHelpers and jumps to partials, layouts and sections." | README wording |
| 4 | An `LLL:EXT:` key with four translations · "See every translation of a label, and find the ones a language is missing." | README section "Labels (XLIFF)" · "For labels it shows every translation, and finds the ones a language is missing." | README: "Hover with every translation", "labels missing from a translation" |
| new | – | README section "TCA, Services.yaml and PHP" · "In TCA and Services.yaml it completes keys, and moves a service tag to a PHP attribute." | the owner asked that every supported file type appears; README and the 0.1.1 change notes |
| 5 | Settings › Plugins with two permissions · "It asks for two permissions only: read the project, react to file changes. No network." | The `[capabilities]` block of the installed `plugin.toml` (read on this Mac, transcript `footage/openidea-t3-idea-f7/raw/01-plugin-toml.txt`) · "Its manifest asks for two permissions only: read the project, and react to file changes. No network." | manifest; "no network" is the README's "no network and no program execution" |
| 6 | Terminal `claude mcp add openidea …`, the agent calling `get_file_problems` · "Turn on the IDE's MCP server, and your coding agent reads the same problems." | dropped | no real picture or transcript of the MCP use exists |
| 7 | The thank-you card · "Built by Patrick Gaumond, shared under Apache 2.0. Thank you, Patrick." | The page's card · "Built by Patrick Gaumond and shared under Apache 2.0. Thank you, Patrick." | – |
| new | – | `brew info --cask l0ng-ai/tap/openidea` on this Mac (0.1.57) · "Install OpenIDEA, then T3-Idea from its plugin list." | real install record |
| 8 | Close `brew install --cask l0ng-ai/tap/openidea` · "Install OpenIDEA, then T3-Idea from the plugin list." | same command · "Windows and Linux: see the page." | the install sentence moved into the beat before (close at most 4 s) |

### `t3-code` (at most 90 s, `films/remake/t3-code.mjs`): interim form, no screen of the owner

| # | Old | New | Reason |
|---|---|---|---|
| 1 | T3 Code with two threads · "One desk for all your coding agents, on your own subscriptions." | The page's "What T3 Code is" with our diagram · "T3 Code is one desk for the coding agents on your computer, and it uses the subscriptions you already have." | no screen yet; README: "does not resell tokens" |
| new | – | `brew info --cask t3-code` on this Mac (0.1.13, macOS 13 or later) · "On a Mac it is one Homebrew cask; Windows and Linux have their own installers." | real install record |
| 2 | New thread, worktree created · "Each task gets its own thread and its own worktree, so agents never overwrite each other." | The page's steps 2 to 4 · "Each task gets its own thread and its own Git worktree, so two agents never overwrite each other. You review the diff, then commit." | the documented steps; old beats 2 to 4 merged |
| 3 | The second thread fixes a Fluid template · "Two agents, two changes, side by side." | merged into the line above | needs a screen |
| 4 | The diff, "Create pull request" · "Review the diff, then commit and open a pull request with one button." | merged ("You review the diff, then commit.") | needs a screen |
| 5 | Supervised, an approval card · "For commands that touch the database, the agent asks first." | Step 3 of the page, highlighted · "In the mode called Supervised, the agent asks before commands and file changes. Use it where a command touches the database." | the documentation's permission modes |
| new | – | The page's six cards (first four) · "No second bill for tokens, several agents on one task, and the same threads on desktop, web and phone." | the page's "What is special" |
| 6 | The phone app approves · "And you can approve the next step from your phone." | Our diagram, then the page's T3 Connect steps · "Its documentation shows how to connect the phone app: turn on T3 Connect on the host and sign in on the phone." | no phone capture; documented steps only |
| 7 | The thank-you card · "Built in the open by Theo and the T3 Tools team, MIT licensed. Thank you, Theo." | The page's card · "Built in the open by Theo and the T3 Tools team, under the MIT licence. Thank you, Theo." | – |
| 8 | Close `brew install --cask t3-code` · "Install it on macOS, Windows or Linux." | same command · "Windows and Linux: see the page." | – |

## Round 2: `hardware` rebuilt around one diagram (2026-12-05, late)

**The diagram.** `packages/site_package/Resources/Public/Images/DeveloperTools/hardware-four-machines.svg` (1440 × 700,
the section's dark style, English, credit line "Diagram: webconsulting, from Apple's and NVIDIA's specifications and
the model builds named on this page (5 Dec 2026)"). Four rows, each with its memory as a bar and what fits, only
with figures from the hardware page: Mac Studio 256 GB with Inkling Small NVFP4 170.8 GB (or MXFP4 140.3 GB; Qwen 4
in any build, BF16 114 GB); two DGX Sparks of 128 GB with about 85 GB each, joined by the ConnectX-7 cable;
MacBook Pro M5 Max 128 GB with Qwen 4 35B (Ollama) 37 GB and about 90 GB left; Mac Pro 5,1 with the RTX 3090's
24 GB card beside up to 64 GB of DDR3, Qwen 4 at 3 or 4 bits on the card. The Mac Pro's card has no green fill: the
page names no size for the build there. Like the section's other diagrams it is dark in both colour schemes.

**The film** (`films/remake/hardware.mjs`, silent cut `packages/site_package/Build/Film/reviews/hardware/hardware-silent.mp4`, 56.3 s
of 75): opening on the diagram (the page's comparison table runs past the page width in its last column), the
memory rule on the whole diagram, one beat per machine with its row outlined (the rest at 85 %), the page's job
table (its first two columns; the third runs past the page width), the close. No page paragraph is shown any
more. Lines unchanged, the planning thread's Unsloth line included. Machine names 27 px in the frame.

**YAML block for `70-hardware.yaml`** (owned by the page worker; not edited here). Insert after the block
`compare-intro`, before `compare`:

```yaml
- id: compare-diagram
  type: text
  layout: media-top
  image:
    file: hardware-four-machines.svg
    alt:
      en: Diagram of the four machines with their memory as bars. Mac Studio, 256 GB, holds Inkling Small as NVFP4 with 170.8 GB. Two DGX Sparks, 128 GB each and joined by a cable, hold about 85 GB of Inkling Small each. The MacBook Pro with M5 Max and 128 GB holds Qwen 4 35B with 37 GB and has about 90 GB left. The Mac Pro 5,1 has an RTX 3090 with 24 GB beside up to 64 GB of system memory.
      de: Diagramm der vier Rechner mit ihrem Speicher als Balken. Das Mac Studio mit 256 GB fasst Inkling Small als NVFP4 mit 170,8 GB. Zwei DGX Sparks mit je 128 GB, per Kabel verbunden, fassen je etwa 85 GB von Inkling Small. Das MacBook Pro mit M5 Max und 128 GB fasst Qwen 4 35B mit 37 GB und hat etwa 90 GB frei. Der Mac Pro 5,1 hat eine RTX 3090 mit 24 GB neben bis zu 64 GB Arbeitsspeicher.
      zh: 四台机器及其内存的条形示意图。Mac Studio（256 GB）可容纳 170.8 GB 的 Inkling Small NVFP4 版本。两台通过线缆相连、各有 128 GB 的 DGX Spark 各承载约 85 GB 的 Inkling Small。搭载 M5 Max 和 128 GB 的 MacBook Pro 可容纳 37 GB 的 Qwen 4 35B，约剩 90 GB。Mac Pro 5,1 配有 24 GB 的 RTX 3090，另有最多 64 GB 系统内存。
      hu: A négy gép ábrája, a memóriájuk sávként. A 256 GB-os Mac Studio az Inkling Small 170,8 GB-os NVFP4 buildjét fogadja be. Két, kábellel összekötött, egyenként 128 GB-os DGX Spark gépenként körülbelül 85 GB-ot tart az Inkling Smallból. Az M5 Max chipes, 128 GB-os MacBook Pro a 37 GB-os Qwen 4 35B mellett körülbelül 90 GB-ot hagy szabadon. A Mac Pro 5,1-ben egy 24 GB-os RTX 3090 van, mellette legfeljebb 64 GB rendszermemória.
    caption:
      en: Our diagram of the four machines and what fits into their memory, with the figures of this page.
      de: Unser Diagramm der vier Rechner und dessen, was in ihren Speicher passt, mit den Zahlen dieser Seite.
      zh: 我们绘制的四台机器及其内存可容纳内容的示意图，数据取自本页。
      hu: Saját ábránk a négy gépről és arról, mi fér a memóriájukba, ennek az oldalnak az adataival.
  html:
    en: '<p>The model’s build plus room for the context must fit into the memory it runs from. The table below gives the details.</p>'
    de: '<p>Der Build des Modells und Platz für den Kontext müssen in den Speicher passen, aus dem es läuft. Die Tabelle darunter nennt die Einzelheiten.</p>'
    zh: '<p>模型的构建版本加上上下文所需空间，必须能放进其运行所用的内存。详细数据见下表。</p>'
    hu: '<p>A modell buildjének és a kontextus helyének bele kell férnie abba a memóriába, amelyből fut. A részleteket az alábbi táblázat adja.</p>'
```

The `text` block type with `image` and `layout` exists in the payload (`DeveloperToolsPayload`, `desiderio_textmedia`
with `shadcn_layout`); whether `media-top` is a value the element accepts must be checked by the page worker (the
section's other diagram uses the default `media-right`).

## Round 3: page pictures after WP17 round 4, and the finishing worker's three points (2026-12-05, night)

Read `~/lab-backups/2026-12-05/wp17-pages-final.txt`. Changed parts that the films show, re-made; every beat's last
frame (end of the push-in) checked with `footage/developer-tools/tools/last-frames.py <id>` (`reviews/<id>/last-frames.png`).

| Film | Picture | Old | New |
|---|---|---|---|
| `local-models` | opening, hero and cards | `local-models-960.png`, crop at 10400 px page height | `shots/local-models-top-1280.png` (1280 CSS px; the 960 capture cannot hold hero and cards in a 16:9 frame) |
| `local-models` | beat 1, "Memory first" | `local-models-960.png` | `shots/local-models-needs-1280.png`: paragraph, diagram and "Then speed" whole; window ends in the gap after that paragraph; text 24.0 px |
| `local-models` | beat 3a, nr-llm provider form | `nrllm-provider-ollama.png` (right hint cut) | `shots/nrllm-provider-ollama-narrow.png`, a 1000 × 900 window at 3 device px: both columns and hints whole, text 27 px. Made with a second one-run admin `f7-film-run2` (uid 348) and provider uid 3 / model uid 9, all removed afterwards with every row of that user; snapshot `f7-before-nrllm-form-20261205`; the chat's configuration back on model 3 |
| `local-models` | beat 4, "Thank you, Mia" | old card | the card with the corrected sentence (`local-models-960.png`, recaptured) |
| `qwen-4-35b` | opening, stats band | `qwen-stats.png` | `shots/qwen-stats-16x9.png` (1280 CSS px on a white 16:9 canvas); the card text is new; the push-in now goes to the "35 billion" and "1,048,576" cards, not to the download card (its 37.0 GB against the terminal's 35 GB confused testers; the page does not explain the two units) |
| `qwen-4-35b` | beat 1, "Can my machine run it?" | `qwen-machines.png` | the new table (laptop row, memory cells) on a band-aspect canvas, `shots/qwen-machines-band.png`, last row clear of the edge |
| `qwen-4-35b` | beat 2, "One command" | `ollama list` + `ollama show` | `ollama list` only, then `ollama ps` (planning thread: no "56.8B" against "35B") |
| `qwen-4-35b` | beat 4, speeds | `qwen-speeds.png` (Unsloth only, Result cut) | `shots/qwen-speeds-table.png`: the 1280 CSS capture's columns Hardware, Build and Result with all eight rows, the three "This lab" rows included; Who-measured and Date left out because the whole table cannot reach 24 px; rows 24.3 px; the outermost text ends 2–4 px inside the frame at the end of the push-in (the tightest picture of the round) |
| `hardware` | opening and the five diagram beats | diagram of round 2 | the corrected and improved diagram (below), on canvases of its own colour (`hardware-four-machines-16x9@3x.png`, `…-band@3x.png`), rendered with a transparent background so no white corners show |
| `hardware` | beat 6, job table | crop of the old page | `shots/hardware-jobs-two-columns.png` from the recaptured page |
| `developer-tools`, `inkling-small` | – | unchanged (the file lists no change on their pages) | – |

**Voice lines.** `qwen-4-35b` beat 4 says "…here, on an M1 Max, Ollama wrote 41"; the page's lab rows show
43.9–44.3 and 40.1–45.2 tok/s (the 41.2 is the CLI run of beat 3's terminal, not on the page). Proposed:
"…here, on an M1 Max, Ollama wrote 40 to 45." All other lines still fit their pictures.

**The diagram** (`Resources/Public/Images/DeveloperTools/hardware-four-machines.svg`, size and aspect unchanged,
1440 × 700). Started from the page worker's corrected file (backup of it: `~/lab-backups/2026-12-05/f7/`):
- what fits is written into or right beside every bar at 24 px: "Inkling Small, NVFP4: 170.8 GB"; "Inkling Small ≈ 85 GB" in
  each Spark's bar; "Qwen 4" in the MacBook bar, "≥ 90 GB left", and beside it "37 GB download, ≈ 25 GB in memory";
- the Mac Pro's card now has a fill: **"card 24 GB: Qwen 4 UD-IQ4_XS, 20.5 GB"**, the Qwen page's machine table
  ("PC with one 24 GB card · UD-IQ4_XS, llama.cpp · 20.5 GB on a 24 GB card"); the system memory box reads "system,
  up to 64 GB";
- the grey lines keep only what does not fit into a bar, at 24 px in a lighter grey: Mac Studio "or Inkling Small
  MXFP4: 140.3 GB · Qwen 4 in any build, BF16 114 GB"; Sparks "NVFP4, split in two over the ConnectX-7 cable";
  MacBook "Ollama; the 25 GB measured on an M1 Max · Inkling Small does not fit"; Mac Pro "llama.cpp; the n-gram
  table stays outside the card";
- **checked against the page with the download-versus-memory eye:** the legend says green is the build's download
  size; Mac Studio 170.8 GB and MXFP4 140.3 GB are download sizes (Hugging Face), as the page gives them; the Sparks'
  ≈ 85 GB is the page's "about 85 GB per Spark", half of the 170.8 GB download; BF16 114 GB is the Ollama tag's
  download. One correction to the page worker's version: "≈ 25 GB in memory (measured)" was measured **on an
  M1 Max with 64 GB**, not on the MacBook Pro M5 Max of this row; the row now says so.
- credit line: "…the model builds named on this page and the Qwen 4 page (5 Dec 2026)". The `<desc>` follows the
  new content. The page worker re-imports the file; the alt texts of the YAML block in round 2 still match, except
  the Mac Pro sentence, which could add "where Qwen 4 fits as UD-IQ4_XS with 20.5 GB".

Tests: 41 of 41 pass; `verify-film-lines.mjs` 627 lines, 0 problems. Silent cuts: `local-models` 44.8 s,
`qwen-4-35b` 73.3 s, `hardware` 54.1 s (with the takes now recorded).
