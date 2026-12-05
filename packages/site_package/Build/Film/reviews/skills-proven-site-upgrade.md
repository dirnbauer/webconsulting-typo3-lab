# Film review: skills-proven-site-upgrade

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-proven-site-upgrade-87e43567.mp4`, 85.2 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let agencies have a coding agent upgrade a v12/v13 site to 14.3 in DDEV and prove, against a sealed baseline, that visitors see no difference.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case06`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 29 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case06/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame29_t084s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] An upgrade is done when visitors see no difference. Can you prove it?
[0:08] Proven site upgrade: four skills for TYPO3 v14.
[0:14] Upgrades a site from v12 or v13 to 14.3 LTS and proves that visitors see no difference.
[0:24] The final proof of a real run: 360 screenshots, no undeclared difference.
[0:33] A read-only preflight of repository, runtime, database, files, extensions and risks.
[0:41] An upgrade that starts from the wrong database proves nothing.
[0:47] Captures responses, HTML and screenshots of the untouched site and seals them as Baseline A.
[0:56] A comparison is only as good as its reference.
[1:01] Compares the upgraded site with the baseline and closes only when nothing unexplained changed.
[1:10] It never accepts an unexplained difference and never refreshes the baseline to make one disappear.
[1:18] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> This is a set of four open-source AI agent skills for Claude Code that upgrade a TYPO3 website from v12 or v13 to 14.3 LTS in a local DDEV copy and prove, with before/after HTTP, markup and screenshot comparisons, that visitors see no difference. It is meant for TYPO3 developers and agencies who run site upgrades.

What it could not read or understand (condensed):

- 3–6 s: hook card "nothing changed" vs narration "visitors see no difference"
- 27–30 s: SUMMARY.md – "different 60 / pass", "Blocks Contract A", loop jargon; caption box covers the table bottom
- chapter label tiny
- 33 s, 81 s: blurred transitions
- 51–78 s: "before-state proof", "frozen source", "pixels at strict zero" unexplained

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Proven site upgrade in 85 seconds”). 1.5–7.6 s: a hook card with the problem (“An upgrade is done when nothing changed. Can you prove it?”) and the line “An upgrade is done when visitors see no difference. Can you prove it?”. The benefit is not said until the title card at 7.6 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 81.6–85.2 s | dead beat | End card: 3.6 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 24.3 s | brightness jump | Mean luma 21 → 135 (Δ +114 on 0–255) in a ~0.3 s cross-fade, from terminal: Update this TYPO3 12 project to 14.3 in DDEV and m to shot: typo3-upgrade-run: the whole upgrade, proven; steepest 100 ms step 47. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 32.6 s | brightness jump | Mean luma 128 → 18 (Δ -110 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-upgrade-run: the whole upgrade, proven to terminal: Start the discovery for our v12-to-v14 site update; steepest 100 ms step 58. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-upgrade-run. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-upgrade-intake, typo3-upgrade-baseline, typo3-upgrade-closure. That needs new timing, which means new takes while the narration cache is gone. | N |
| 27–30 s | overlap | The caption box covers the bottom of the SUMMARY.md table, and its jargon ("Blocks Contract A", "different 60 / pass") goes unexplained. | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 15.0 chars/s (limit 20), shortest cue 3.46 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-proven-site-upgrade/narration.json`); loudness -16.1 LUFS integrated, LRA 5.9 LU, true peak -1.3 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-05, the finished film (F5, second group: voice, captions, review loop, blind tests)

Rendered with `render-films.mjs --remake --film=skills-proven-site-upgrade` from the takes in `~/.cache/lab-films/audio/remake/skills-proven-site-upgrade/`. File `skills-proven-site-upgrade-1f9668dc.mp4` (4,012,258 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-proven-site-upgrade/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let agencies have a coding agent upgrade a v12 or v13 site to 14.3 in DDEV and prove, against a sealed baseline, that visitors see no difference that nobody accepted.

### Render and sound

| | value | limit |
|---|---|---|
| length | 52.17 s, 1565 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 5.5 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.7 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 51.66 s (word timings), film 52.17 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-proven-site-upgrade/checks.json`) | |
| decode | 0 errors | |

### Review loop (6721)

- Brightness: largest step between consecutive frames -3.4 at 8.43 s; within 0.1 s -9 at 8.43 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (7.5–10.3 s, 17.8–20.4 s, 25.9–28.3 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 60); last frame: the clone line and the address (mean luma 22). `reviews/skills-proven-site-upgrade/f5/first-frame.png`, `last-frame.png`, `loop.json`.

### Captions

12 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

### Blind test with captions (6547)

**case-p3**, a fresh general-purpose subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-p3/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t023s.jpg, frame06_t028s.jpg, frame07_t033s.jpg, frame08_t039s.jpg, frame09_t044s.jpg, frame10_t049s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 52 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] An upgrade is done when nothing changed that nobody accepted.
[0:04] Four skills let your coding agent prove it.
[0:10] First a read-only preflight:
[0:12] repository, runtime, database, files, extensions and risks.
[0:20] Then the untouched site is shot twice until both match,
[0:24] then sealed as the baseline.
[0:28] The agent upgrades the site from version 12 or 13 to 14.3 in DDEV,
[0:34] step by step.
[0:37] At the end it compares every page with the baseline:
[0:40] three hundred and sixty screenshots, nothing unexplained.
[0:45] It never refreshes the baseline to make a difference disappear.
[0:49] Open source: clone the skills.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** A set of four open-source skills for AI coding agents such as Claude Code, Codex, Cursor and Gemini. With them the agent upgrades a TYPO3 website from version 12 or 13 to 14.3 inside DDEV, and proves the upgrade did not break anything. The skills work through a command-line helper called `t3u`. In order, they:
>    - check the site without changing anything,
>    - take screenshots of the untouched site and seal them as the baseline,
>    - run the upgrade one step at a time, recovering from failures along the way,
>    - compare every page with the baseline at the end.
>
>    Two skill names appear on screen: `typo3-upgrade-run` and `typo3-upgrade-closure`.
>
> 2. **Who is it for?** Agencies that upgrade TYPO3 sites for clients and must show the client that nothing broke. The opening title card (2s) says so directly.
>
> 3. **What does one get from it?** An upgrade the agent does by itself, plus evidence for it:
>    - a written check of the site before anything changes,
>    - a baseline that is tested to repeat exactly (two runs, 360 screenshots each), then sealed with checksums,
>    - a log of each upgrade step,
>    - a final comparison of HTTP responses, page code and screenshots, where every difference has to be explained.
>
>    The rule is that the baseline is never refreshed to make a difference go away.
>
> 4. **What I could not read or understand, or what did not make sense:**
>    - **2s:** The title card sits on a darkened, blurred website, so the page behind it cannot be read. A cookie banner also covers the top right.
>    - **7s:** A cookie banner ("We use cookies") covers part of the page. The note at the bottom ("This site is the scratch copy of the upgrade films…") is very small. The headline "Deliver business value, upgraded with proof" reads like edited demo text, and I could not tell whether that is the product's own website or the test site.
>    - **13s:** Two checks return 404 in red (`/da/` and `sitemap.xml`). The film never says whether that is a problem the check found or something normal.
>    - **18s:** The node names are jargon without explanation: "machine-load", "ddev-stateful", "browser-proof", "backend-group-model-decision", "webmcp-inventory", "route(s) activated". It is also unclear what "t3u" means.
>    - **23s:** "Pass B was promoted to the unsealed Baseline A capture" is confusing. The baseline is called "A-original", and it holds 961 files although only 360 screenshots were mentioned.
>    - **28s and 33s:** These show the same terminal screen twice, so about 10 seconds pass with no visible progress. "iteration 2, d: recovery", "loop 140, rung-14" and "mutagen sync" are not explained. The caption says "version 12 or 13", but this site starts at 13.4.40, so the version 12 case is never shown.
>    - **39s:** The before and after views are cropped mid-word ("grade", "ackage 4.7.0"), so I cannot tell which side is which. The social icons in the footer come in a different order on each side. That is a visible difference, and the film does not point it out or explain it.
>    - **44s:** The numbers seem to contradict the message. The lines read "Visual: 0/360 identical", "DOM: 0/80 identical" and "HTTP: 1/80 identical, 79 declared", yet the summary says "HTTP, DOM and visual proof identical". It looks as if almost every page changed and the changes were declared, which conflicts with the opening line "nothing changed that nobody accepted". "Declared" is never defined. I also could not tell what "Loop gate: green" means.
>    - **49s:** The screen shows only "$ git" and a cursor. No repository address or project name appears, so a viewer cannot follow "clone the skills".
>    - **Overall:** The captions promise four skills, but only two are named on screen. Nothing on screen names the product.
>
> All ten frames existed.

**Grade: pass.** Product (four skills with which a coding agent upgrades a TYPO3 site to 14.3 in DDEV and proves nothing broke), audience (agencies who must show clients that nothing broke) and benefit (preflight, a deterministic sealed baseline, logged steps, a final comparison where every difference must be explained) named correctly and concretely. Like the first pictures-only tester it could not tell which footer was before and which after.

### Pictures only

The same ten frames without captions, to another fresh subagent each round; a beat counts when the answer says what happened in it from its frame(s). Pass: at least half of the four beats.

**case-p3** (first render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-p3/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t023s.jpg, frame06_t028s.jpg, frame07_t033s.jpg, frame08_t039s.jpg, frame09_t044s.jpg, frame10_t049s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 52 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> I opened all ten frames. None were missing.
>
> **1. Frame by frame**
>
> - **2 s:** A title card laid over a dimmed web page reads "Proven site upgrade: for agencies who upgrade client sites and have to show nothing broke", with the tools listed as Claude Code, Codex, Cursor and Gemini. Nothing has been done yet. This is the opening, which sets the promise.
> - **7 s:** The same page without the overlay. It is a TYPO3 demo site ("Deliver business value, upgraded with proof") with a cookie banner. A note gives the starting point: version 13.4.40, Introduction Package 4.7.0, Bootstrap Package 15. The footer says it is a scratch copy for the upgrade films. So far the "before" site has only been shown.
> - **13 s:** The ask "Start the discovery for our site update." Terminal output, labelled "the preflight evidence", is grouped under numbered headings:
>   - Repository and runtime: TYPO3 13.4.40 on PHP 8.3.32.
>   - Database and files: 87 files in fileadmin.
>   - Sites, languages and URLs: /da/ and sitemap.xml both return 404.
>
>   The current state has been checked and written down, including URLs that are already broken.
> - **18 s:** Same ask, labelled "the graph after the preflight". The highlighted line says the intake node closed as pass and one route was activated. Seven follow-up nodes are now ready, such as project-identity, extension-inventory, url-discovery and structured-data-inventory. Discovery has turned into a planned task graph.
> - **23 s:** The ask "Capture the site before we touch it." A determinism self-test ran twice (pass A, then pass B in a fresh browser), with 360 screenshots each time. The highlighted result says determinism is proven over 360 captures and comparisons are now allowed. Baseline "A-original" is then sealed: 961 files with a SHA256SUMS checksum. At this point a trusted, tamper-evident snapshot of the site exists.
> - **28 s:** The ask "Update this project to 14.3 in DDEV." The skill shown is "typo3-upgrade-run: step by step to 14.3". The heading reads "iteration 2, d: recovery", followed by "schema first with typo3-console". The schema update added 17 fields and 2 tables and changed 329 fields, ending with exit=0 after 13 s. So the upgrade is in progress, an earlier attempt needed a recovery step, and that step succeeded.
> - **33 s:** Nearly the same picture. Only the label differs: "loop 140, rung-14, schema first". It is the same moment, now naming the loop and rung, so there is no new progress. Most likely it is the same scene held longer, or a label transition.
> - **39 s:** The ask "Is it done?" The skill shown is "typo3-upgrade-closure: Nothing unexplained". Two cropped screenshots of the site's lower section and footer sit side by side, presumably before and after. They look almost the same. One visible difference: the social icons in the footer are in a different order. It is a visual comparison, but I cannot tell from the picture alone which side is the upgraded one or whether the icon order was judged acceptable.
> - **44 s:** Same ask. A final compare-all for loop 140 checks the sealed baseline against the after captures:
>   - HTTP/metadata: 1 of 80 identical, 79 "declared", 0 different, 0 missing.
>   - DOM: 0 of 80 identical, 80 declared.
>   - Visual: 0 of 360 identical, 0 different, 360 declared, 0 errors.
>   - Loop gate: green.
>
>   The last line says "HTTP, DOM and visual proof identical; loop gate green", with exit=0. The tool declares the result a pass. The wording is a little odd, though: almost nothing is literally "identical", and the differences are counted as "declared", which I read as explained or accepted.
> - **49 s:** A black screen with "$ git" and a cursor. The video is closing on what looks like the start of a git command, probably a commit. Nothing visible has happened yet.
>
> **2. The video as a whole**
>
> A TYPO3 13.4 demo site is upgraded to 14.3 with an AI coding assistant, with proof that nothing broke. The tool first inventories the site, then proves its screenshots are repeatable and seals a checksummed baseline. Next it runs the upgrade in iterations, including a recovery step for the database schema. Finally it compares HTTP, DOM and 360 screenshots against the baseline and reports every difference as explained, with the gate green. The video ends as a git command is about to be typed.

| beat | read from the pictures |
|---|---|
| 2 Preflight | yes |
| 3 Sealed baseline | yes: "a trusted, tamper-evident snapshot of the site exists" |
| 4 Step by step to 14.3 | yes: "the upgrade is in progress … that step succeeded" |
| 5 Nothing unexplained | verdict yes; the footer pair: "presumably before and after … I cannot tell from the picture alone which side is the upgraded one" |

**Result: 4 of 4, the footer pair not understood.**

**case-p5** (after the labelled footer pair). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-p5/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t023s.jpg, frame06_t028s.jpg, frame07_t033s.jpg, frame08_t039s.jpg, frame09_t044s.jpg, frame10_t049s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 52 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> **1. Frame by frame**
>
> - **2 s:** A dimmed TYPO3 demo website with a cookie banner, overlaid with a title card that says "Proven site upgrade – For agencies who upgrade client sites and have to show nothing broke" and "Claude Code · Codex · Cursor · Gemini". This is the opening. Nothing has been done yet; it only sets out the topic and who it is for.
> - **7 s:** The same website, now readable. It is the TYPO3 Introduction Package site ("Deliver business value, upgraded with proof"). A section called "A note before the upgrade" gives Version 13.4.40, Introduction Package 4.7.0 and Bootstrap Package 15, and the footer says the site is a scratch copy changed on 2026-12-05. This shows the starting site before anything is changed.
> - **13 s:** A terminal view with the request "Start the discovery for our site update." and the label "the preflight evidence". It shows the inventory: TYPO3 13.4.40 in Production context on PHP 8.3.32, 87 files in fileadmin, and HTTP 404 for both /da/ and sitemap.xml. At this point the current state has been recorded, including two URLs that already return 404 before the upgrade.
> - **18 s:** Still under the discovery request, with the label "the graph after the preflight". The highlighted line reads "Node intake closed as pass; 1 route(s) activated." Then `graph-next` lists 7 ready nodes, including project-identity, dataset-freshness, extension-inventory and url-discovery. The intake step has passed and the next tasks have been opened up.
> - **23 s:** The request is now "Capture the site before we touch it." with the label "self-test and seal". Two capture passes, the second in a fresh browser, each take 360 screenshots. The highlighted result says "Determinism proven over 360 captures. Comparisons are now permitted," and "Baseline A-original sealed: 961 files" with a SHA256SUMS hash. A reproducible "before" baseline has been captured and locked.
> - **28 s:** The request is now "Update this project to 14.3 in DDEV." with the label "typo3-upgrade-run · Step by step to 14.3". The screen shows "iteration 2, d: recovery". After `extension:setup` failed in the CLI, typo3-console is installed and the database schema is updated: 17 fields added, 2 tables added, 329 fields changed, exit=0 after 13 s. The upgrade is under way, and a recovery step has just fixed the database schema.
> - **33 s:** The same terminal content as at 28 s. Only the header label changes, to "loop 140, rung-14 · schema first". Nothing new has happened compared with the previous frame; the same step is just named more precisely.
> - **39 s:** The request is "Is it done?" with the label "typo3-upgrade-closure · Nothing unexplained". Two screenshots sit side by side: "Before · TYPO3 13.4.40 (Baseline A)" and "After · TYPO3 14.3.12". Both show the same footer and content. The layout differs a little: the section is shifted, the headings are cut off at the top, and the social icons are in a different order. The site now runs TYPO3 14.3.12 and looks essentially the same as before.
> - **44 s:** Still "Is it done?", with the label "final compare-all, loop 140". The output of `t3u compare-all` reads:
>   - HTTP/metadata: 1/80 identical, 0 different, 79 declared, 0 missing
>   - DOM: 0/80 identical, 80 declared
>   - Visual: 0/360 identical, 0 different, 360 declared, 0 errors
>   - "Loop gate: green" and "HTTP, DOM and visual proof identical; loop gate green", exit=0
>
>   The tool reports the upgrade as proven and the gate as passed. However, almost nothing is literally identical: nearly every difference is "declared", meaning explained, rather than unchanged.
> - **49 s:** A black screen with only "$ git" and a cursor. This is the closing frame, apparently the start of a commit. Cannot tell what follows, because the command is not finished.
>
> **2. The video as a whole**
>
> The video shows an AI-assisted upgrade of a TYPO3 site from 13.4.40 to 14.3.12 in DDEV, in four steps: take stock of the site, capture and seal a reproducible "before" baseline, run the upgrade with a recovery for the database schema, and compare before and after. It ends with the comparison tool declaring the upgrade proven ("loop gate green"), so the message is that the agency can show nothing broke. A careful viewer will notice that the "identical" verdict rests on every difference being declared rather than on pages actually being the same: only 1 of 80 HTTP checks and 0 of the DOM and screenshot comparisons match exactly. The before/after picture also shows visible layout differences.

| beat | read from the pictures |
|---|---|
| 2 Preflight | yes |
| 3 Sealed baseline | yes |
| 4 Step by step to 14.3 | yes |
| 5 Nothing unexplained | yes: "Before · TYPO3 13.4.40 (Baseline A)" and "After · TYPO3 14.3.12" … "the tool reports the upgrade as proven" |

**Result: 4 of 4, the footer pair read as before and after.**

### What was changed

Beat 5, the footer pair: the same picture (F4's `shots/footer-before-after.png`, the harness's captures, pixels unchanged) with a 76 px band above it that names each half, "Before · TYPO3 13.4.40 (Baseline A)" and "After · TYPO3 14.3.12" (`capture/footer-pair-labelled.py`, new: draws only the band; `shots/footer-before-after-labelled.png`, 1776 × 936; `textPx: 36`). Both captioned and pictures-only testers had failed to tell the sides apart. The verdict (point 2 of the brief): `t3u compare-all` with "Visual: 0/360 identical, 0 different, 360 declared, 0 error(s)", "Loop gate: green" and the summary line highlighted, set at 30 px or more, on screen and fully in from about 40.7 s; the voice says "three hundred and sixty" at 41.0 s (the word timing). Unchanged.

### Still weak

Two testers read "0/360 identical … 360 declared" next to "proof identical" as a contradiction: "declared" (an accepted, explained difference) is the harness's term and is not explained on screen; the voice says "nothing unexplained". Beat 4's two terminals look alike (28 s and 33 s). The labels on the footer pair are drawn by F5 (a caption band, not part of the captures): the planning thread may prefer the window title alone.

### Takes

None to record again.

## 2026-12-05, round 2 of finishing (F5): what "declared" means

Decided by the planning thread: at the verdict, a label in the label band saying what "declared" means. Beat 5's two pictures now carry their own labels (the builder's per-picture labels: the label band, then each picture's window title): the footer pair "typo3-upgrade-closure · Nothing unexplained" (as before), the verdict "**declared · differences accepted before the compare**" (APR-005: the footer change accepted as Bootstrap Package 16 before the compare). Not over the evidence: the label sits in the top band, right of the ask chip, and leaves after 2.2 s for the window title. The Before/After band on the footer pair is unchanged.
Rendered again: `skills-proven-site-upgrade-7ade33ff.mp4`, 52.17 s, -16.1 LUFS, -1.7 dBTP, LRA 5.5: **the same length, loudness, peak, LRA, last word and voice gaps as before**. The captions changed in one place, on purpose (part C of the round): line 4, "The agent upgrades the site from version 12 or 13 to 14.3 in DDEV, step by step.", is one two-line cue instead of a cue and a "step by step." of its own; 11 cues, times of all others unchanged; German and Hungarian of that cue shortened to fit two lines ("Der Agent hebt die Website in DDEV schrittweise von 12 oder 13 auf 14.3.", "Az ágens DDEV-ben lépésenként frissíti a webhelyet 12-ről vagy 13-ról 14.3-ra."), the film's old translated transcript entry replaced in the three memories.
Review loop on the changed beat: the label is in from 40.7 s with the verdict, readable at 36 px; largest step within 0.1 s -9; no still stretch; no end silence. Stills: `reviews/skills-proven-site-upgrade/stills/05b-differences-accepted-before-the-compare-045002ms.png`.

## 2026-12-05, round 3 (F5)

The close stays as it is: "It never refreshes the baseline to make a difference disappear. Open source: clone the skills." It is the one deliberate exception to the shared close of the skill films: the first sentence is the skill's promise and has no other place in the film (planning thread).

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/proven-site-upgrade/ (uid 8525): length 52.17 s; played to 52.17 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
