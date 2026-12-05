# Film review: skills-v14-development

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-v14-development-dbc8c6ac.mp4`, 87.7 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let developers have a coding agent write current v14 code (APIs, TypoScript, backend Web Components) and run it in DDEV instead of guessing from older versions.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case16`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 30 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case16/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame30_t087s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] Agents still write TYPO3 code from old memory. These skills teach them version fourteen.
[0:10] TYPO3 v14 development: four skills for TYPO3 v14.
[0:18] Shows how v14 code is written: controllers, ViewFactory, PSR-14 events, TCA, QueryBuilder and CLI.
[0:30] Agents often mix up versions.
[0:35] A version-aware reference for TypoScript, TSconfig and Fluid, with a local lookup.
[0:44] TypoScript keys are easy to misremember.
[0:49] Builds v14 backend Web Components with Lit, import maps and FormEngine integration.
[0:58] It turns jQuery-era backend code into standard Web Components.
[1:05] Starts and reaches a local TYPO3 instance with DDEV, for one version or several side by side.
[1:14] Most other skills need a running instance to check their work.
[1:20] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> This is a set of four open-source agent skills for AI coding agents such as Claude Code (github.com/dirnbauer/typo3-skills). They help TYPO3 developers get correct v14 code: they check APIs against the installed v14 source, look up TypoScript locally, build backend Web Components with Lit, and run TYPO3 in DDEV.

What it could not read or understand (condensed):

- kicker, step labels and window titles tiny throughout
- all four demos: only the question, never the answer
- 75 s: card mid-transition
- 0:18: narrated API list never on screen; TSconfig, Fluid, import maps, FormEngine, side-by-side versions not shown
- 33/48/63/78 s: right-hand card only repeats the narration

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“TYPO3 v14 development in 88 seconds”). 1.5–9.7 s: a hook card with the problem (“TYPO3 v14, written the v14 way.”) and the line “Agents still write TYPO3 code from old memory. These skills teach them version fourteen.”. The benefit is not said until the title card at 9.7 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 84.2–87.7 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 33.0–35.9 s | dead beat (near-still) | 2.9 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-v14-reference: the API as v14 has ” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 78.2–80.7 s | dead beat (near-still) | 2.5 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-ddev: a running TYPO3, locally” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-v14-reference, typo3-typoscript-ref, typo3-webcomponents, typo3-ddev. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| whole film | sound | True peak -0.9 dBTP is above −1 dBTP (EBU R128 / streaming limit). The limiter caps sample peaks at 0.84 (−1.5 dBFS), and AAC encoding overshoots it. Re-encode only the audio through a true-peak limiter (no new narration), and make the pipeline limiter true-peak aware. | D |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 14.6 chars/s (limit 20), shortest cue 2.99 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-v14-development/narration.json`); loudness -16.1 LUFS integrated, LRA 5.6 LU, true peak -0.9 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/skills-v14-development/old/`.

Footage: none from the film cache (terminal, points, title, hook and end cards only), so nothing had to be captured. Faithfulness: `render-films.mjs --stills=scenes` (62 % into each of the 11 scenes) against the old film's frame at the same time (`compare/pair-*.jpg`, PSNR 42–46 dB): the same picture in every scene. No screenshot shot in this film, so the veil and the label change do not show; it gains the colour tagging and a smaller file.

Left as it is: the "You say" terminals show the prompt without an answer (needs a real skill run); the start card's text; the near-still beats at 33.0–35.9 s and 78.2–80.7 s; the true peak of −0.9 dBTP (the AAC stream is copied, so a refresh cannot change it).

```sh
node packages/site_package/Build/Film/render-films.mjs --film=skills-v14-development --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=skills-v14-development --refresh-picture   # -> skills-v14-development-4d137b2e.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-v14-development --pictures-only --dry-run   # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-v14-development --pictures-only             # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-v14-development --pictures-only --dry-run   # 0 changes
```

| | `skills-v14-development-dbc8c6ac.mp4` (before) | `skills-v14-development-4d137b2e.mp4` (after) |
|---|---|---|
| Frames, duration | 2632, 87.740 s | 2632, 87.740 s |
| Audio stream (md5 of the copied AAC) | 55a92d468b5cc56cbe3fa8d4c0f6a21e | 55a92d468b5cc56cbe3fa8d4c0f6a21e (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 3,971,367 B | 3,700,038 B |
| Largest change of mean brightness within 0.1 s (0–255) | 5.2 at 18.2s | 4.7 at 18.2s |
| Changes of 20 or more within 0.1 s | 0 | 0 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/ai/agentic-skills/v14-development/ HTTP 200 {"src":"films/skills-v14-development/skills-v14-development-4d137b2e.mp4","duration":87.74,"size":"1920x1080","played":"1.8","tracks":"en:11 de:11 zh:11 hu:11"}`.

## 2026-12-05, the finished film (F5, second group: voice, captions, review loop, blind tests)

Rendered with `render-films.mjs --remake --film=skills-v14-development` from the takes in `~/.cache/lab-films/audio/remake/skills-v14-development/`. File `skills-v14-development-76cb12d5.mp4` (3,662,456 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-v14-development/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let TYPO3 developers have a coding agent write current v14 code: APIs checked against the installed source, TypoScript looked up locally, backend modules as Lit Web Components, TYPO3 started in DDEV.

### Render and sound

| | value | limit |
|---|---|---|
| length | 49.24 s, 1477 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 5.3 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 48.66 s (word timings), film 49.24 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-v14-development/checks.json`) | |
| decode | 0 errors | |

### Review loop (6721)

- Brightness: largest step between consecutive frames -12.8 at 35.77 s; within 0.1 s -36 at 35.8 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (7.8–9.9 s, 18.1–20.6 s, 26.3–29.2 s, 35.3–37.5 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 88); last frame: the clone line and the address (mean luma 22). `reviews/skills-v14-development/f5/first-frame.png`, `last-frame.png`, `loop.json`.

### Captions

11 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

### Blind test with captions (6547)

**case-v8**, a fresh general-purpose subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-v8/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t032s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Coding agents still write TYPO3 code from old memory.
[0:04] These four skills make them write version 14.
[0:09] They check every API against the installed version 14 source before they use it:
[0:15] a controller, its template, a query.
[0:20] TypoScript, TSconfig and Fluid are looked up locally,
[0:24] for the version you run.
[0:29] Backend modules are built as Web Components with Lit,
[0:32] instead of jQuery-era scripts.
[0:37] And the agent starts TYPO3 in DDEV,
[0:40] so every other skill can check its work on a running site.
[0:44] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It is a set of four open-source skills for AI coding agents, all about TYPO3 version 14 development. With the skills, the agent checks each API against the TYPO3 14 source code installed in the project before using it. It looks up TypoScript, TSconfig and Fluid in a local copy of the documentation for the version you run. It builds backend modules as Web Components with Lit, and it starts a working TYPO3 14 site in DDEV. Two skills are named on screen: `typo3-typoscript-ref` and `typo3-ddev` (version 1.1.0).
>
> 2. **Who is it for?** TYPO3 developers who use coding agents (Claude Code, Codex, Cursor or Gemini) and want correct v14 code, not answers based on older versions.
>
> 3. **What does one get from it?** Code that fits the TYPO3 version actually installed, because the agent checks it against the real source. The video shows a backend controller and a database query being checked line by line with grep, each returning exit=0. One also gets reference answers from local documentation (TYPO3 14, docs 14.3), modern backend module code, and a running DDEV site with backend and frontend addresses where the agent and other skills can test their work. The skills can be cloned and improved by anyone.
>
> 4. **What I could not read or understand, or what did not make sense:**
>    - **t002:** The background (a TYPO3 backend) is blurred and unreadable. That is fine for an opening title.
>    - **t007:** It shows a "Recent pages" list in the TYPO3 backend, filtered by "elements", but nothing says what it is. The caption at this point talks about "these four skills", so I could not tell how this screen relates to them. Only later did it become clear that this is the module being built.
>    - **t012:** The caption says "a controller, its template, a query", but no template appears in any frame. The code also skips a part ("…").
>    - **t017:** The header reads "re-run by F4". I do not know what F4 means. The grep text is small and dense. The last highlighted result is cut off at `createNamedParameter(`, so its full signature cannot be seen.
>    - **t022:**
>      - The path contains `_skills-f2`, which is unclear (an internal run name?).
>      - The answer is shown as a raw Markdown table (`| Property | Value |`, `|----|`).
>      - The question was which key *sets* the page title. The answer shows `pageTitle` (type stdWrap) under `config`, which is a processing option for the title, not obviously the key that sets it. Someone without TYPO3 knowledge would not get a clear answer.
>      - The caption mentions TSconfig and Fluid too, but only TypoScript is shown.
>    - **t027:** The same screen as t022, faded or dimmed. It looks like a transition and adds nothing new.
>    - **t032:**
>      - The request is "Make this module's list a Web Component", but the screen only shows the same list in the browser.
>      - No Lit code and no Web Component are visible, and there is no before/after against jQuery. The claim in the caption is not shown on screen.
>    - **t036:** The request is being typed ("Start a TYPO3 14 f"). The empty black screen is fine, just a moment between steps.
>    - **t041:**
>      - "16 repair(s) applied" by `webconsulting-fix-ddev-v14.sh` is unexplained. It sounds as though the setup needed 16 fixes, which weakens the impression of a clean result.
>      - "Application Context: Production" seems odd for a development environment.
>      - The path contains `_skills-f4` (again unclear).
>      - The site's address is long but readable.
>    - **t046:**
>      - `git clone https` is still being typed, so in this frame the repository address cannot be seen and I don't know where to clone from.
>      - "Four skills" is said, but only two are ever named on screen.

**Grade: pass.** Product (four skills for TYPO3 v14 development), audience (TYPO3 developers who want v14 code, not old answers) and benefit (APIs checked against the installed 14.3.12 source, local reference answers, Web Components, a running DDEV site) named correctly and concretely. It noted that no Lit code was visible in beat 4, which the change below adds.

### Pictures only

The same ten frames without captions, to another fresh subagent each round; a beat counts when the answer says what happened in it from its frame(s). Pass: at least half of the four beats.

**case-v8** (first render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-v8/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t032s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> I opened all ten frames; none was missing.
>
> **1. Frame by frame**
>
> - **2 s:** A title card over a blurred TYPO3 backend: "TYPO3 v14 development. For TYPO3 developers who want current v14 code, not answers from older versions." Below it are the names Claude Code, Codex, Cursor and Gemini. Nothing has been done yet. This is the opening that says what the video is about and which tools it is for.
> - **7 s:** The TYPO3 14.3.12 backend for "EXT:film_v14_demo Dev Environment", logged in as admin. It shows a "Recent pages" module under Content. The filter field contains "elements", and the table lists matching pages (elements basic, folder, group, imagemanipulation, rte, select) with ID and last change 2026-12-05 16:59. A working custom backend module is visible, so this looks like the finished result shown first.
> - **12 s:** The request "Write a backend controller." and the code Claude Code wrote in `Classes/Controller/RecentPagesController.php`. The class has `#[AsController]`, is `final readonly`, and receives ModuleTemplateFactory, ConnectionPool and PageRenderer through its constructor. It uses a QueryBuilder query on `pages` that filters on `sys_language_uid` with `createNamedParameter`. At this point the controller is written in a modern v14 style.
> - **17 s:** Same request. The header says "vendor/typo3 of TYPO3 14.3.12 (re-run by F4)". A series of `grep` commands against the TYPO3 core source all exit with 0 and show that every API the controller uses exists in 14.3.12: AsController, ModuleTemplateFactory::create, assignMultiple/renderResponse/setTitle, loadJavaScriptModule and createNamedParameter. The last one is highlighted. This proves the code relies on real v14 APIs.
> - **22 s:** A new question: "Which TyposScript key sets the page title?" A label says "typo3-typoscript-ref · Looked up locally". A lookup script reports TYPO3 version 14 and docs version 14.3, and finds `config.pageTitle` (type stdWrap) in toplevelobjects/config.md. The highlighted box is the answer: the key is `pageTitle`, taken from local v14 documentation.
> - **27 s:** The same screen, now dimmed, with a smaller header that reads "Claude Code · typo3-typoscript-ref · TYPO3 14, docs 14.3, local cache". It is a transition or hold on the same answer. Nothing new has happened.
> - **32 s:** The request "Make this module's list a Web Component." The picture is a close-up of the Recent pages filter and table at the backend address `v14.film-skills-v14-development.ddev.site/typo3/module/content/recent-pages`. The list works with the filter. Whether it is now a Web Component cannot be told from the picture, because it looks just like the earlier list and no code is shown.
> - **36 s:** An almost empty dark screen with a prompt being typed: "Start a TYPO3 14 f…". A new request is starting, and nothing has been achieved yet.
> - **41 s:** The full request "Start a TYPO3 14 for this." with the header "typo3-ddev as released (1.1.0)". A repair script applies 16 repairs, then `ddev start` succeeds and `ddev install-v14` ends with "Congratulations - TYPO3 Setup is done." The highlighted result is TYPO3 CMS 14.3.12 on PHP 8.2.32, with the backend and the Camino frontend both answering 200. A fresh TYPO3 14 environment is installed and running.
> - **46 s:** A dark screen with `$ git clone https` being typed in the middle. This is probably the closing call to action, showing how to get the tool or skills. It cannot tell what is being cloned, because the address is cut off.
>
> **2. The video as a whole**
>
> The video promotes a set of TYPO3 v14 skills for AI coding assistants. It shows Claude Code writing a v14 backend controller and checking its APIs against the real core source. It then answers a TypoScript question from local v14 docs, turns a module list into a Web Component, and sets up a running TYPO3 14.3.12 DDEV environment with one request. It ends with a `git clone` prompt, apparently inviting viewers to install it.
>
> Two things a viewer might trip over:
> - The order seems reversed: the environment setup at 41 s comes after the module and code it would logically come before.
> - The Web Component step at 32 s shows no visible proof that anything changed.

| beat | read from the pictures |
|---|---|
| 2 Controller | yes: "This proves the code relies on real v14 APIs" |
| 3 TypoScript | yes: "the key is pageTitle, taken from local v14 documentation" |
| 4 Web Component | no: "Whether it is now a Web Component cannot be told from the picture" |
| 5 DDEV | yes: "A fresh TYPO3 14 environment is installed and running" |

**Result: 3 of 4.**

**case-v2** (after the Lit element was added to beat 4). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-v2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t032s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and opened in order.
>
> **1. Frame by frame**
>
> - **2 s:** A title card over a blurred, darkened TYPO3 backend. The title is "TYPO3 v14 development", with the line "For TYPO3 developers who want current v14 code, not answers from older versions." and below it "Claude Code · Codex · Cursor · Gemini". Nothing has been done yet. The card says what the video is about and who it is for.
>
> - **7 s:** The same backend, now sharp. It is TYPO3 14.3.12 with a site called "EXT:film_v14_demo Dev Environment", logged in as admin. A "Recent pages" module is open under Content, with "Filter by title" set to "elements". The table lists pages such as "elements basic" (ID 29), "elements folder", "elements group", "elements imagemanipulation" and "elements rte", each with the last change 2026-12-05 16:59. The result is a working custom backend module that lists and filters pages. The picture does not show who built it.
>
> - **12 s:** A code view. The prompt at the top says "Write a backend controller." and the header reads "Claude Code · film_v14_demo · Classes/Controller/RecentPagesController.php". It shows a `#[AsController] final readonly class RecentPagesController` that injects ModuleTemplateFactory, ConnectionPool and PageRenderer. It uses a QueryBuilder to select uid, title and tstamp from `pages`, with `sys_language_uid = 0` bound through `createNamedParameter(..., Connection::PARAM_INT)`. The controller behind the module seen at 7 s has been written in current v14 style.
>
> - **17 s:** The same prompt, with grep commands run against "vendor/typo3 of TYPO3 14.3.12 (re-run by F4)". Each one finds the API the controller uses, and each exits with 0: the AsController class, `ModuleTemplateFactory::create`, `assignMultiple`, `renderResponse`, `setTitle`, `PageRenderer::loadJavaScriptModule` and `QueryBuilder::createNamedParameter`. The last match is framed. The APIs in the generated code have been checked against the real TYPO3 14.3.12 source, so they exist and are not invented.
>
> - **22 s:** A new question: "Which TypoScript key sets the page title?" A badge reads "typo3-typoscript-ref · Looked up locally". A lookup script reports TYPO3 version 14 and docs version 14.3. It finds `config.pageTitle` in toplevelobjects/config.md, of type stdWrap, which runs after the other `config` options. The framed result is the answer. The question has been answered from a local copy of the v14.3 reference, not from memory.
>
> - **27 s:** The same lookup, now dimmed, as if fading out. The header changes to "Claude Code · typo3-typoscript-ref · TYPO3 14, docs 14.3, local cache". The answer is the same as at 22 s, and this frame is the move to the next part.
>
> - **32 s:** The prompt "Make this module's list a Web Component." The file is Resources/Public/JavaScript/page-filter.js. It shows `import { LitElement, html } from 'lit'` and `export class FilmPageFilter extends LitElement` (both framed), a `render()` that outputs a form label, and `customElements.define('film-page-filter', FilmPageFilter)`. The module's filter has been turned into a Lit web component. The picture does not show whether it was then run in the backend.
>
> - **36 s:** An empty dark screen with the prompt "Start a TYPO3 14 f" being typed. A new request is just starting and nothing has happened yet.
>
> - **41 s:** The prompt reads "Start a TYPO3 14 for this." and the header says "Claude Code · film_v14_demo · typo3-ddev as released (1.1.0)". A fix script reports "16 repair(s) applied". Then `ddev start` reports "Successfully started film-skills-v14-development" and `ddev install-v14` reports "Congratulations – TYPO3 Setup is done." The framed result says TYPO3 CMS 14.3.12 (Production) with PHP 8.2.32 is installed. The backend and the Camino frontend both answer with HTTP 200 on ddev.site addresses. A working TYPO3 14 instance has been set up with DDEV.
>
> - **46 s:** A plain terminal with `$ git clone https` being typed. This is the closing call to action: clone the repository to get the tools. The address is not finished, so I cannot tell which repository it is.
>
> **2. The whole video**
>
> The video promotes a set of TYPO3 v14 tools ("skills") for AI coding assistants such as Claude Code, and runs through several short ask-and-answer examples. In them, the assistant writes a v14 backend controller whose APIs are then checked against the real TYPO3 source, answers a TypoScript question from a local v14.3 reference, and turns a module's list into a Lit web component. It also sets up a working TYPO3 14.3.12 site with DDEV, and the video ends by asking the viewer to `git clone` the repository.

| beat | read from the pictures |
|---|---|
| 2 Controller | yes |
| 3 TypoScript | yes |
| 4 Web Component | yes: "The module's filter has been turned into a Lit web component" |
| 5 DDEV | yes |

**Result: 4 of 4.**

### What was changed

Beat 4: a terminal with the run's Lit element (`raw/code/page-filter.js`, verbatim, gaps marked: the `lit` import, `class FilmPageFilter extends LitElement` highlighted, `render()`, `customElements.define`) between the module as it opens and the filtered module; cues "Components" (the code) and "instead" (the filtered list). `verify-film-lines.mjs`: 59 lines, 0 problems. Length unchanged (49.2 s).

### Still weak

The captioned tester read `config.pageTitle` as a processing option rather than "the key that sets the page title" (it is the answer the lookup gives); "16 repair(s) applied" reads as a setup that needed fixing.

### Takes

None to record again.

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/v14-development/ (uid 8531): length 49.23 s; played to 49.24 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
