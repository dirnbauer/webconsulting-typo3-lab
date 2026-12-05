# Film review: skills-testing-quality

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-testing-quality-70a8b322.mp4`, 85.6 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let extension developers have a coding agent turn each bug into a failing test, build Playwright journeys, check conformance and simplify code without changing behaviour.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case02`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 29 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case02/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame29_t084s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] A bug that comes back should have been a test the first time.
[0:07] Testing and code quality: four skills for TYPO3 v14.
[0:14] Unit, functional and end-to-end tests, and a reported bug reproduced as a failing test first.
[0:23] A test written after the fix proves only that the code does what it does.
[0:30] Builds and repairs Playwright tests for visitor and editor journeys, with isolated fixtures.
[0:38] A unit test cannot click a filter or save a link dialog.
[0:44] Checks an extension against TYPO3 standards: versions, coding standards, deprecations and TER readiness.
[0:54] A version bump that leaves half the files behind is easy to miss.
[1:00] Cleans up extension code for clarity and v14 patterns without changing what it does.
[1:09] It replaces custom code with what TYPO3 already provides, and checks that the behaviour stays the same.
[1:18] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> It's an open-source set of four agent skills for Claude Code (typo3-testing, typo3-playwright, typo3-conformance, typo3-simplify), for TYPO3 v14 extension developers. They turn a bug report into a failing test before the fix, run browser tests of visitor and editor journeys with Playwright, score an extension against TYPO3 standards, and simplify code without changing what it does.

What it could not read or understand (condensed):

- 3–6 s: hook card "Every bug becomes a test." differs from narration
- from 15 s: chapter label and terminal title tiny
- 15–66 s: every "YOU SAY" panel shows only the prompt; no test file, run, score or diff
- 30 s, 54 s, 69 s, 78 s: blurred transition frames
- 57–60 s: five scoring areas never named; TER unexplained

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Testing and code quality in 86 seconds”). 1.5–6.7 s: a hook card with the problem (“Every bug becomes a test.”) and the line “A bug that comes back should have been a test the first time.”. The benefit is not said until the title card at 6.7 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 82.1–85.4 s | dead beat | End card: 3.4 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 75.8–78.5 s | dead beat (near-still) | 2.7 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-simplify: clearer code, same behav” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-testing, typo3-conformance, typo3-simplify. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-playwright. That needs new timing, which means new takes while the narration cache is gone. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 15.2 chars/s (limit 20), shortest cue 4.01 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-testing-quality/narration.json`); loudness -16.1 LUFS integrated, LRA 6.1 LU, true peak -1.0 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/skills-testing-quality/old/`.

Footage: none from the film cache (terminal, points, title, hook and end cards only), so nothing had to be captured. Faithfulness: `render-films.mjs --stills=scenes` (62 % into each of the 11 scenes) against the old film's frame at the same time, side by side (`compare/pair-*.jpg`): the same picture in every scene. This film has no screenshot shot, so the veil and the label change do not show; what it gains is the colour tagging (and a smaller file).

Left as it is (needs copy, timing or a real skill run, not a picture refresh): the "You say" terminals show the prompt without an answer; the start card's text; the near-still beat at 75.8–78.5 s.

```sh
node packages/site_package/Build/Film/render-films.mjs --film=skills-testing-quality --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=skills-testing-quality --refresh-picture   # -> skills-testing-quality-7b3f3255.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-testing-quality --pictures-only --dry-run   # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-testing-quality --pictures-only             # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-testing-quality --pictures-only --dry-run   # 0 changes
```

| | `skills-testing-quality-70a8b322.mp4` (before) | `skills-testing-quality-7b3f3255.mp4` (after) |
|---|---|---|
| Frames, duration | 2567, 85.567 s | 2567, 85.567 s |
| Audio stream (md5 of the copied AAC) | ea2a00052427b8dbbbc329ee64f01bda | ea2a00052427b8dbbbc329ee64f01bda (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 3,939,658 B | 3,658,533 B |
| Largest change of mean brightness within 0.1 s (0–255) | 5.4 at 13.5s | 4.7 at 13.5s |
| Changes of 20 or more within 0.1 s | 0 | 0 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/ai/agentic-skills/testing-quality/ HTTP 200 {"src":"films/skills-testing-quality/skills-testing-quality-7b3f3255.mp4","duration":85.566667,"size":"1920x1080","played":"1.8","tracks":"en:11 de:11 zh:11 hu:11"}`.

## 2026-12-05, the finished film (F5, second group: voice, captions, review loop, blind tests)

Rendered with `render-films.mjs --remake --film=skills-testing-quality` from the takes in `~/.cache/lab-films/audio/remake/skills-testing-quality/`. File `skills-testing-quality-5757ab05.mp4` (2,843,468 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-testing-quality/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let extension developers have a coding agent turn each bug into a failing test first, build Playwright journeys, score an extension against TYPO3's standards and simplify code with the same tests passing.

### Render and sound

| | value | limit |
|---|---|---|
| length | 46.54 s, 1396 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.6 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 46.06 s (word timings), film 46.54 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-testing-quality/checks.json`) | |
| decode | 0 errors | |

### Review loop (6721)

- Brightness: largest step between consecutive frames 16.1 at 15.7 s; within 0.1 s 48 at 15.7 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (7.1–9.6 s, 16.3–18.5 s, 25.2–27.6 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 112); last frame: the clone line and the address (mean luma 22). `reviews/skills-testing-quality/f5/first-frame.png`, `last-frame.png`, `loop.json`.

### Captions

11 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

### Blind test with captions (6547)

**case-t2**, a fresh general-purpose subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-t2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t006s.jpg, frame03_t011s.jpg, frame04_t016s.jpg, frame05_t020s.jpg, frame06_t025s.jpg, frame07_t030s.jpg, frame08_t034s.jpg, frame09_t039s.jpg, frame10_t044s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 47 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] A bug that comes back should have been a test the first time.
[0:04] Four skills make your coding agent work that way.
[0:09] A reported bug becomes a failing test first.
[0:13] Then comes the fix, and the test turns green.
[0:18] Playwright journeys cover what a unit test cannot:
[0:21] the menu, the filter by mouse and by keyboard.
[0:27] The extension is scored against TYPO3's standards:
[0:31] seventy-four of a hundred, every finding listed.
[0:36] And the code is simplified, with proof:
[0:38] the same hundred and thirty-one tests pass.
[0:42] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It's a set of four open-source "skills" for AI coding agents (the opening card names Claude Code, Codex, Cursor and Gemini), grouped under "Testing and quality" for TYPO3 extensions. The skills make the agent:
>    - turn a reported bug into a failing test before fixing it;
>    - write Playwright tests that walk through the editor's real path in the TYPO3 backend;
>    - score an extension against TYPO3's standards;
>    - simplify code, showing the same tests still pass afterwards.
>
> 2. **Who is it for?** TYPO3 extension developers who use an AI coding agent and want "each bug to come back as a test, not as a bug."
>
> 3. **What does one get from it?**
>    - Bug fixes that come with a regression test. The video shows a red failure ("Expected: elements / Received: \"\"") and then a green test, "the filter keeps its value when the editor comes back to the module."
>    - Browser tests for the menu entry, the filter by typing, and the filter from the keyboard alone. All four pass.
>    - A conformance score with a category breakdown. The example is 74/100, "GOOD conformance level," with weak spots in PHP Architecture (10/18) and Testing Standards (8/16).
>    - Refactoring with evidence: "OK (131 tests, 459 assertions)" both before and after.
>    - Skills you can clone and help improve.
>
> 4. **What I could not read or understand:**
>    - **t002s:** The background (a blurred TYPO3 "Recent pages" screen) is too dim to read. That is probably on purpose.
>    - **t006s:** "EXT:film_v14_demo Dev Environment" reads as a demo or internal name. At this point it's not clear what is being shown or why.
>    - **t011s:**
>      - The locator and call-log lines are cut off at the right edge ("getByLabel('Filter by ti…").
>      - The label says "Red, the fix, green," but the fix itself is never shown, only the red and green results.
>    - **t016s:** "raw/f4/report-green" in the header is an internal path that means nothing to a viewer. The date "05/12/2026" also differs in format from the "2026-12-05" in t006s.
>    - **t020s:** "raw/f4/report-journeys" has the same problem.
>    - **t025s:** The report is shifted to the left and cut off: the check marks and the timings on the right ("2.3s", "7.5s") are clipped. This looks like a transition caught mid-move.
>    - **t030s:**
>      - "TER" is not explained.
>      - It's unclear what "Powermail Studio @ 7ca31e0" is: a third-party extension, a test project?
>      - "typo3-conformance as released (1.1.0)" and the long path "~/projects/film-runs/_skills-f4/typo3-skills/…" are small, technical and feel internal.
>      - The caption says "every finding listed," but only category scores appear. No individual findings are shown.
>    - **t034s:** The frame is almost faded out and only barely readable (a transition).
>    - **t039s:**
>      - The prompt says "Simplify this class," but no class and no code change are shown, only two identical test results. It's not clear what was simplified.
>      - Without context, "unit suite at 7ca31e0, then at 73226b8" in the header doesn't convey "before and after."
>    - **t044s:** The `git clone https://` line is incomplete, so no repository address is visible. The call to action is "clone the skills," but I can't tell where from.
>    - **Overall:**
>      - The captions promise four skills, but only two are named on screen ("typo3-testing" at t011s, "typo3-conformance" at t030s). I can't tell what the other two are called.
>      - The product has no visible name except a tiny "typo3-skills" in the path at t030s.

**Grade: pass.** Product (four skills for testing and quality of TYPO3 extensions), audience (extension developers who want each bug back as a test) and benefit (red then green regression test, four browser journeys, 74/100 with the weak categories, 131 tests passing before and after a simplification) named correctly and concretely.

### Pictures only

The same ten frames without captions, to another fresh subagent each round; a beat counts when the answer says what happened in it from its frame(s). Pass: at least half of the four beats.

**case-t2** (final render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-t2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t006s.jpg, frame03_t011s.jpg, frame04_t016s.jpg, frame05_t020s.jpg, frame06_t025s.jpg, frame07_t030s.jpg, frame08_t034s.jpg, frame09_t039s.jpg, frame10_t044s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 47 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there, and I opened each one in order.
>
> **1. Frame by frame**
>
> - **2 s:** A title card reading "Testing and quality" with the line "For extension developers who want each bug to come back as a test, not as a bug." Below it is a list of tools: Claude Code, Codex, Cursor, Gemini. Behind it, faded, is a TYPO3 backend page called "Recent pages". Nothing has happened yet; this opens the film.
> - **6 s:** The TYPO3 backend module "Recent pages" in a dev environment called "EXT:film_v14_demo". The filter box contains "elements" and the list shows only matching pages (IDs 29, 34, 39, 44, …). The whole picture is greyed out, so it is probably fading into the next scene. What it shows is that the filter works. Whether it keeps its value when you come back cannot be told from this still.
> - **11 s:** A top band shows the request "The filter forgets its value on return." and the label "typo3-testing · Red, the fix, green". A Playwright run has failed: the test expected "elements" in the filter field and got an empty string. The bug has been reproduced as a failing test (the "red" step).
> - **16 s:** Same request. A Playwright report labelled "after the fix" shows 1 test passed and 0 failed: "the filter keeps its value when the editor comes back to the module". The fix is in and the same test is now green.
> - **20 s:** A new request, "Test the editor's journey." A Playwright report shows 4 passed. Three new journey tests cover the module opening from the Content menu, typing to narrow the list and clearing it to show every page, and using the filter from the keyboard alone. The regression test from before passes too. The editor's journey is now covered by tests. One oddity: this report is stamped 15:50:33, about half a minute before the "after the fix" report (15:51:04), so the order on screen does not match the order the runs happened.
> - **25 s:** The same 4-passed report, slightly zoomed and dimmed with its right edge cut off. This looks like a transition out of the scene. Nothing new happens.
> - **30 s:** A new request, "Is this extension ready for TER?", run in Claude Code on a different extension, "Powermail Studio" at commit 7ca31e0, using the typo3-conformance skill version 1.1.0. A conformance script reports a total of 74/100, rated "GOOD conformance level (some improvements recommended)". The weak areas are PHP Architecture (10/18) and Testing Standards (8/16). The extension has been scored, but it is not shown as fully ready.
> - **34 s:** The same conformance result fading to black. Nothing new happens.
> - **39 s:** A new request, "Simplify this class." The header says the unit suite ran at 7ca31e0 and then at 73226b8. Both PHPUnit runs show "OK (131 tests, 459 assertions)", exit 0. The class was apparently changed (a new commit), and the same unit tests pass before and after, so behaviour is unchanged. The simplified code itself is not shown, so what exactly changed cannot be told.
> - **44 s:** A black terminal with "$ git clone https://" being typed and the cursor still running. This is the closing shot, presumably how to get the tools. The address is not typed yet, so what is being cloned cannot be told.
>
> **2. The video as a whole**
>
> This is a short promotional film about testing and quality tooling for TYPO3 extension developers, usable from several AI coding assistants. It runs through three short cases. First, a bug in a backend filter becomes a failing Playwright test, gets fixed, and turns green, then grows into a small journey test suite. Second, a conformance check scores an extension 74/100 for TER readiness. Third, a class is simplified while the same 131 unit tests keep passing. It closes with a `git clone` command being typed, presumably for the tools themselves.

| beat | read from the pictures |
|---|---|
| 2 Red, the fix, green | yes: "The bug has been reproduced as a failing test" … "the same test is now green" |
| 3 Journeys | yes: "The editor's journey is now covered by tests" |
| 4 Conformance | yes: "74/100 … The extension has been scored" |
| 5 Simplify | yes: "the same unit tests pass before and after, so behaviour is unchanged" (the code itself not shown) |

**Result: 4 of 4.**

### What was changed

Nothing.

### Still weak

Beat 5 shows the two test runs, not the simplified code. The journeys report (15:50:33) is older than the "after the fix" report (15:51:04) it follows, which a careful viewer notices (F4's reruns, in that order).

### Takes

None to record again.

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/testing-quality/ (uid 8535): length 46.54 s; played to 46.54 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
