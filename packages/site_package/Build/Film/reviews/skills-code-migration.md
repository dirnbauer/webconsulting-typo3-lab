# Film review: skills-code-migration

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-code-migration-a0969777.mp4`, 89.7 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let TYPO3 developers have a coding agent migrate extension code to v14 (PHP with Rector, TypoScript/FlexForm/Fluid with Fractor), for one extension or many, in reviewable steps.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case14`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 30 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case14/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame30_t087s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] Forty extensions, one deprecated API, and nobody wants to fix it by hand.
[0:09] Automated code migration: four skills for TYPO3 v14.
[0:17] Makes one extension work with a newer TYPO3 LTS, with Extension Scanner, Rector, Fractor and PHPStan.
[0:28] It treats a failing commit hook as a check to fix, not an obstacle to skip.
[0:35] Fixes deprecated PHP calls with Rector: dry run, review the diff, apply, dry run again.
[0:45] Apply, dry-run again: one generated file left. Once more: Rector is done.
[0:53] Rewrites TypoScript, FlexForms, Fluid, YAML and XLIFF towards v14 with Fractor.
[1:03] FlexForm, TypoScript and Fluid patterns are easy to miss in a review.
[1:10] Applies one repeated change to many extensions at once, in reviewable batches.
[1:17] A 500-file commit cannot be reviewed.
[1:22] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> These are four open-source agent skills for Claude Code, from github.com/dirnbauer/typo3-skills, that help TYPO3 developers and agencies move extensions to TYPO3 v14 automatically. typo3-extension-upgrade handles one whole extension, typo3-rector fixes deprecated PHP, typo3-fractor fixes TypoScript, FlexForms, Fluid and YAML, and typo3-batch applies one change across many extensions in batches you can review.

What it could not read or understand (condensed):

- 45 s: Rector output blurred while fading in
- 48–51 s: caption box covers the "[OK] Rector is done!" line the narration names
- 48–51 s: "one generated file left" (voice) vs "1 file with changes" (screen); title bar tiny
- 51 s: terminal scroll reads as jitter
- 63 s: empty frame
- chapter labels tiny
- 66–81 s: UP_TO_TYPO3_14 jargon; batch prompt never gets a result
- Extension Scanner, PHPStan, XLIFF narrated, never on screen

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Automated code migration in 90 seconds”). 1.5–9.3 s: a hook card with the problem (“Forty extensions. One deprecated API.”) and the line “Forty extensions, one deprecated API, and nobody wants to fix it by hand.”. The benefit is not said until the title card at 9.3 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 86.2–89.2 s | dead beat | End card: 3.0 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 44.8 s | brightness jump | Mean luma 19 → 133 (Δ +114 on 0–255) in a ~0.3 s cross-fade, from terminal: Automatically fix the deprecated PHP calls in Clas to shot: typo3-rector: deprecated PHP, fixed by rules; steepest 100 ms step 46. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 53.1 s | brightness jump | Mean luma 115 → 16 (Δ -99 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-rector: deprecated PHP, fixed by rules to terminal: I ran Rector and it left every .yaml and .typoscri; steepest 100 ms step 68. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-extension-upgrade, typo3-rector, typo3-fractor. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-batch. That needs new timing, which means new takes while the narration cache is gone. | N |
| 48–51 s | overlap | The caption box covers "[OK] Rector is done!", the line the narration ends on. | P |
| 63 s | dead beat | Empty stage between the Fractor prompt and its cards (blind tester). | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 13.9 chars/s (limit 20), shortest cue 3.67 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-code-migration/narration.json`); loudness -16.1 LUFS integrated, LRA 5.8 LU, true peak -1.2 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-05, the finished film (F5, second group: voice, captions, review loop, blind tests)

Rendered with `render-films.mjs --remake --film=skills-code-migration` from the takes in `~/.cache/lab-films/audio/remake/skills-code-migration/`. File `skills-code-migration-a9b6e144.mp4` (4,156,509 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-code-migration/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let extension developers and agencies have a coding agent migrate an extension written for TYPO3 13 to 14.3 in steps they can review: the Extension Scanner, Rector, Fractor, and by hand what no tool does.

### Render and sound

| | value | limit |
|---|---|---|
| length | 57.41 s, 1722 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.7 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 56.89 s (word timings), film 57.41 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-code-migration/checks.json`) | |
| decode | 0 errors | |

### Review loop (6721)

- Brightness: largest step between consecutive frames -13.6 at 53.9 s; within 0.1 s -35.3 at 53.93 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (8.7–11.4 s, 18.7–21.6 s, 29.7–32.0 s, 39.4–41.9 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 108); last frame: the clone line and the address (mean luma 22). `reviews/skills-code-migration/f5/first-frame.png`, `last-frame.png`, `loop.json`.

### Captions

13 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

### Blind test with captions (6547)

**case-k1**, a fresh general-purpose subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-k1/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t020s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t037s.jpg, frame08_t043s.jpg, frame09_t048s.jpg, frame10_t054s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] An extension written for TYPO3 13 runs on 14.3:
[0:05] your coding agent migrates it in steps you can review.
[0:11] First the Extension Scanner of version 14:
[0:14] ten breaking changes, and one false alarm it marks as such.
[0:21] Rector fixes deprecated PHP:
[0:24] dry run, read the diff, apply,
[0:26] and run again until it reports nothing left.
[0:31] Fractor does the same for what Rector does not read:
[0:35] here the FlexForm, with required fields and a number field.
[0:41] What no tool does, the agent fixes by hand:
[0:45] the page-module preview.
[0:47] Nothing strong is left, and the plugin runs on 14.3.
[0:53] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It's a set of open-source "skills" for a coding agent. The frames show Claude Code using them to move a TYPO3 extension from version 13 to 14.3. The example extension is in2code's Instagram plugin. The skills run tools in a fixed order: the TYPO3 14 Extension Scanner, then Rector for deprecated PHP, then Fractor for the FlexForm. After that the agent fixes by hand what the tools miss, such as the page-module preview, and runs the scanner again.
>
> 2. **Who is it for?** TYPO3 developers and agencies who maintain their own or third-party extensions and need to move them to TYPO3 14 with an AI coding agent.
>
> 3. **What does one get from it?** An upgrade in steps you can check: a scanner report that marks known false alarms, diffs to read before anything is applied, repeated runs until nothing is left, and hand-written fixes as diffs too. The video ends with the scanner going from 10 strong / 4 weak findings to 0 strong / 1 weak, and the claim that the plugin runs on 14.3. The skills are free to clone and improve.
>
> 4. **Things I could not read or understand:**
>    - **2s and 8s:** The opening shows the Instagram plugin in the page module with a red error box ("No feed found in database to given username…"), dimmed. The caption says the extension "runs on 14.3", but the picture shows an error, so it reads more like a failure than proof.
>    - **14s:** The command line is cut off ("--root=../skills-code-migration/tools-v14…"). The caption says "ten breaking changes", but the report also lists 4 weak findings that are never explained. The false-positive line, with "#105538" and "fifth parameter optional", is hard to follow without TYPO3 knowledge.
>    - **20s and 31s:** Almost empty dark screens, only a prompt being typed ("Rector left the FlexForm alon…"). Nothing to see.
>    - **25s:** Two layers overlap: a large diff on top of faint terminal output ("[OK] 21 files have been changed by Rector", "exit=0", a dry-run command). The background text is mostly unreadable, and the layers make the frame confusing. The dry run, diff, apply, run-again cycle in the caption can't be followed from it.
>    - **37s:** In the FlexForm, App ID, App secret and App return URL are all outlined in red with warning icons, even though they hold values. It looks like a validation error rather than "required fields". The caption says Fractor did this, but nothing on screen shows a Fractor run or diff. A real-looking app secret is shown in full. The hint text at the bottom is cut off ("Please add a username, appId, appSecret and app return URL…").
>    - **43s:** The header changes style here: "typo3-extension-upgrade · By hand, then running" instead of "Claude Code · in2code/instagram · …". It isn't clear what "By hand, then running" means. The diff is in the TCA (registerPlugin, previewRenderer), but the caption talks about the page-module preview, and the preview itself is never shown.
>    - **48s:** The scanner result says 0 strong, 1 weak, 1 known false positive. The leftover weak finding isn't explained. The file count also drops from 32 to 31 with no explanation.
>    - **54s:** Just an empty "$" prompt. The caption says "Clone the skills", but no repository name or URL appears, so a viewer doesn't know where to get them.
>    - **Whole video:** No frame shows the plugin working on 14.3 after the fix, for example the frontend or a preview without errors. The closing claim rests on the scanner count alone.
>
> All ten frames were there; none were missing.

**Grade: pass.** Product (open-source skills for a coding agent that move a TYPO3 extension from 13 to 14.3 with the scanner, Rector, Fractor and a hand fix), audience (developers and agencies who maintain extensions) and benefit (an upgrade in reviewable steps, from 10 strong findings to 0) named correctly and concretely.

### Pictures only

The same ten frames without captions, to another fresh subagent each round; a beat counts when the answer says what happened in it from its frame(s). Pass: at least half of the four beats.

**case-k1** (first render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-k1/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t020s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t037s.jpg, frame08_t043s.jpg, frame09_t048s.jpg, frame10_t054s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened them in order. None were missing.
>
> **1. Frame by frame**
>
> - **2 s:** A TYPO3 backend page view, dimmed as if fading in. It shows a text element ("Welcome to your default website… made with TYPO3") and an "Instagram" element ("Instagram Feed (User in2code)"). The Instagram element has a red error box: "No feed found in database to given username. Please use scheduler to import feeds first." This sets the scene: an Instagram extension placed on a page in a TYPO3 site. Nothing has been done yet.
> - **8 s:** The same backend view, a little closer and still dimmed. Nothing new has happened. It is still the opening.
> - **14 s:** A terminal with the ask "What breaks if we move this to TYPO3 14?" and the label "Claude Code · in2code/instagram · scanner of 14.3.12". The extension scanner has run and the summary is boxed: 32 files, 10 strong, 4 weak, 1 known false positive. Examples below it:
>   - use of the `PageLayoutView` class
>   - `GeneralUtility::_GET()`
>   - a `configurePlugin()` warning, explained as a Core false positive
>
>   At this point the problems with TYPO3 14 are known and counted.
> - **20 s:** An empty prompt with a cursor on a black screen. This is a gap between scenes, and nothing is achieved here.
> - **25 s:** The ask "Fix the deprecated PHP calls in Classes." with the label "Rector (git diff)". A diff of `BackendUtility.php` replaces `GeneralUtility::_GET(...)` with `$GLOBALS['TYPO3_REQUEST']->getQueryParams()`. Faded Rector output sits behind it ("21 files have been changed", then "1 file has been changed", then a dry run), so this looks like a crossfade. Rector has automatically rewritten the deprecated request calls.
> - **31 s:** The next ask is being typed: "Rector left the FlexForm alon…". So the automatic tool did not handle everything, and the FlexForm part is still open.
> - **37 s:** The full ask "Rector left the FlexForm alone." over a dimmed backend edit form at film-code-migration.ddev.site, labelled "Instagram plugin · TYPO3 14.3.12". It shows the plugin's FlexForm fields:
>   - App ID, App secret and App return URL, all filled in but marked red with warning icons
>   - a Limit slider set to 12
>   - a notice starting "Please add a username, appId, appSecret and app return URL and save…"
>
>   The plugin settings form does open on TYPO3 14.3.12. Whether that shows the problem or the result I cannot tell: the fields are flagged as errors even though they have values, and the picture is dimmed like a transition.
> - **43 s:** The ask "Make this extension work with TYPO3 14." with the label "typo3-extension-upgrade · By hand, then running". A diff of `Configuration/TCA/Overrides/tt_content.php`:
>   - `registerPlugin(...)` now also receives the FlexForm file and returns a plugin signature
>   - a `previewRenderer` (`Pi1PreviewRenderer`) is registered for that signature
>   - the old `addPiFlexFormValue(...)` call is removed
>
>   The FlexForm and the backend preview have been moved to the TYPO3 14 way by hand.
> - **48 s:** The same ask, with the label "scanner after the fix". The scanner runs again: 31 files, **0 strong**, 1 weak, 1 known false positive. Compared with 10 strong and 4 weak at 14 s, the serious findings are gone.
> - **54 s:** A black screen with only a `$` prompt and a cursor. This is the close, and I cannot tell what, if anything, it adds.
>
> **2. The whole video**
>
> The video demonstrates upgrading the in2code Instagram extension to TYPO3 14 with Claude Code. A scan first finds the breaking changes (10 strong findings). Rector then fixes the deprecated PHP calls automatically, and the FlexForm and plugin registration it missed are updated by hand. A second scan ends with 0 strong findings, so the extension is presented as ready for TYPO3 14.
>
> The 37 s frame works least well. It is dimmed and shows the filled fields marked as errors, so a viewer cannot tell whether it shows the problem or the fix. It also shows an App ID and App secret in clear text; they look like demo values, but that is worth checking.

| beat | read from the pictures |
|---|---|
| 2 What breaks | yes: "the problems with TYPO3 14 are known and counted" |
| 3 Rector | yes: "Rector has automatically rewritten the deprecated request calls" |
| 4 Fractor | no: the required fields read as errors ("cannot tell whether that shows the problem or the result") |
| 5 By hand, then running | yes: the hand fix and "the serious findings are gone" |

**Result: 3 of 4.**

**case-k4** (after the highlight on the required field). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-k4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t020s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t037s.jpg, frame08_t043s.jpg, frame09_t048s.jpg, frame10_t054s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each in order.
>
> **1. Frame by frame**
>
> - **2 s:** A dimmed TYPO3 backend page view with two content elements. One is a "Regular Text Element" that says "Welcome to your default website / This website is made with TYPO3." The other is an "Instagram" element ("Our Instagram", "Instagram Feed (User in2code)") with a red error box: "No feed found in database to given username. Please use scheduler to import feeds first." This sets the scene: a site running the in2code Instagram extension. Nothing has been done yet.
> - **8 s:** The same backend view, slightly zoomed and still dimmed. This is still the opening. I cannot tell if anything changed since 2 s, because the picture shows no difference beyond the zoom.
> - **14 s:** A terminal-style panel. The question at the top reads "What breaks if we move this to TYPO3 14?" and the label says "Claude Code · in2code/instagram · scanner of 14.3.12". The extension scanner has run and its summary line is highlighted: 32 files, **10 strong, 4 weak**, 1 known false positive, 0 parse errors. Two strong hits are shown: use of the `PageLayoutView` class and `GeneralUtility::_GET()`. One `configurePlugin()` warning is explained as a false positive. At this point the TYPO3 14 problems are known.
> - **20 s:** An empty prompt line with a cursor on a black screen. This is a pause before the next request. Nothing is achieved here.
> - **25 s:** The request "Fix the deprecated PHP calls in Classes." Large git diff text for `Classes/Utility/BackendUtility.php` is laid over faint Rector logs. The logs include "[OK] 21 files have been changed by Rector", then "1 file has been changed by Rector", with exit=0. In the diff, `GeneralUtility::_GET('route')` and `GeneralUtility::_GET()` are replaced with `$GLOBALS['TYPO3_REQUEST']->getQueryParams()`. The deprecated calls in the PHP classes have been rewritten by Rector.
> - **31 s:** The words "Rector left the FlexForm alon…" are being typed on a black screen. This introduces a remaining gap: Rector did not handle the FlexForm.
> - **37 s:** The full line "Rector left the FlexForm alone." over a dimmed TYPO3 14.3.12 record edit form for the Instagram plugin (address film-code-migration.ddev.site/typo3/record/edit). The App ID, App secret and App return URL fields are marked red with warning icons, and a Limit slider is set to 12. A notice at the bottom asks the user to add a username, appId, appSecret and return URL. This shows the plugin's FlexForm settings in the backend. I cannot tell whether the red marks mean the form is broken or only that required values are flagged. The picture is dimmed and the notice is cut off.
> - **43 s:** The request "Make this extension work with TYPO3 14." with the label "typo3-extension-upgrade · By hand, then running". A diff of `Configuration/TCA/Overrides/tt_content.php` shows the following changes:
>   - `registerPlugin` now returns `$pluginSignature` and takes the FlexForm file `FlexFormPi1.xml` directly.
>   - A new `previewRenderer` (`Pi1PreviewRenderer`) is registered in the TCA.
>   - `ExtensionManagementUtility::addPiFlexFormValue(` is removed.
>
>   The FlexForm and the preview have now been migrated by hand.
> - **48 s:** The same request, labelled "scanner after the fix". The scanner runs again: 31 files, **0 strong, 1 weak**, 1 known false positive, 0 parse errors. The strong findings went from 10 to 0, so the extension now scans clean for TYPO3 14 apart from one weak hit.
> - **54 s:** A black screen with only a `$` prompt and a cursor. This is a closing or blank frame. I cannot tell what follows in the last 3 seconds.
>
> **2. The video as a whole**
>
> The video shows Claude Code moving the in2code Instagram TYPO3 extension to TYPO3 14. It first scans the extension (10 strong problems) and lets Rector rewrite the deprecated PHP calls. Then it fixes by hand what Rector missed: the FlexForm registration and the preview renderer in the TCA. A second scan at the end shows 0 strong and 1 weak finding. The frames never show the plugin working in the backend after the fix.

| beat | read from the pictures |
|---|---|
| 2 What breaks | yes |
| 3 Rector | yes |
| 4 Fractor | no: the sampled frame (37 s) falls in the form's arrival under the veil, before the highlight is drawn; "cannot tell whether the red marks mean the form is broken or only that required values are flagged" |
| 5 By hand, then running | yes |

**Result: 3 of 4.**

### What was changed

Beat 4: a highlight on the first required field of the plugin form (`highlight: [0.25, 0.408, 0.452, 0.058]` on `shots-hd/r3-edit-plugin-tall.png`), so the red markers read as "required" once the picture is in. It did not change the pictures-only result: the tester's frame falls in the fade-in. Nothing else.

### Still weak

The opening is the migrated plugin in the page module, with the extension's own red notice "No feed found in database …" (the scratch site has no Instagram account): the captioned tester read it "more like a failure than proof". There is no other picture of the plugin running; a page module with an imported feed would need an Instagram account. Beat 4's form: its fields are empty with the extension's placeholder values, flagged as required; a pictures-only viewer cannot tell that from an error.

### Takes

None to record again.

## 2026-12-05, round 2 of finishing (F5): the form opens and closes the film

Decided by the planning thread: the opening and the closing picture are the migrated plugin's form in the backend of 14.3.12 (`shots-hd/r3-edit-configuration.png`, the record's Plugin tab; opening crop `[0.22, 0.18, 0.76, 0.82]`, closing crop `[0.215, 0.27, 0.765, 0.48]`, `textPx: 86` on "Our Instagram"), not the page module with "No feed found".
Rendered again: `skills-code-migration-3535aeac.mp4`, 57.411 s, -16.1 LUFS, -1.8 dBTP, LRA 4.7: **the same length, loudness, peak, LRA, last word (56.894 s) and voice gaps as the round-1 render**; the caption cues are unchanged (13, same texts and times). Review loop on the changed beats: largest step within 0.1 s -36.3 (the close), no still stretch, no end silence.

**Pictures only (case-k7)**, a fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-k7/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t020s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t037s.jpg, frame08_t043s.jpg, frame09_t048s.jpg, frame10_t054s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one in order.
>
> **1. Frame by frame**
>
> - **2 s:** A TYPO3 backend edit form for a content element called "Our Instagram" (Instagram [2]), open on the "Plugin" tab. The tab has a red warning icon. Under "Plugin Options" the Instagram Username is "in2code". The App ID and App secret fields are filled in but outlined in red with warning icons, and there is a red alert button in the toolbar. The whole picture is dimmed, like a backdrop. What it shows is the starting problem: the plugin record shows errors even though the fields have values. I cannot tell the TYPO3 version from this frame.
> - **8 s:** The same form, slightly larger, as if the camera is slowly zooming in. Nothing new has happened. It is still the "problem" shot.
> - **14 s:** A dark terminal-style panel. The prompt reads "What breaks if we move this to TYPO3 14?" and the header says "Claude Code · in2code/instagram · scanner of 14.3.12". An extension scanner run is shown, with the summary line highlighted: 32 files in 1 package, 10 strong, 4 weak, 1 known false positive, 0 parse errors. Two strong hits are listed (use of `PageLayoutView` and of `GeneralUtility::_GET()`). There is also a `configurePlugin()` finding, explained as a Core scanner false positive. **Achieved:** the extension has been checked against TYPO3 14 and the breaking spots are counted.
> - **20 s:** An empty prompt box with a blinking cursor on black. This is a transition. Cannot tell what has happened, because there is no content.
> - **25 s:** The prompt reads "Fix the deprecated PHP calls in Classes." with the header "Rector (git diff)". Two layers are faded over each other. On top is a diff of `Classes/Utility/BackendUtility.php` in which `GeneralUtility::_GET(...)` calls are replaced by `$GLOBALS['TYPO3_REQUEST']->getQueryParams()`. Underneath, a faded Rector log shows "21 files have been changed", then "1 file has been changed", plus a dry run. **Achieved:** Rector has automatically rewritten the deprecated PHP calls.
> - **31 s:** A new prompt is being typed: "Rector left the FlexForm alon…". This is a transition. It signals that Rector did not cover everything.
> - **37 s:** The completed line "Rector left the FlexForm alone." over a dimmed backend screenshot. The header reads "film-code-migration.ddev.site/typo3/record/edit · Instagram plugin · TYPO3 14.3.12". App ID, App secret and App return URL are still outlined in red, Limit is 12, and a notice at the bottom says "Please add a username, appId, appSecret and app return URL and save this content element". **Achieved:** nothing new is fixed. It shows that on TYPO3 14 the plugin's FlexForm settings are still not recognised after the Rector pass.
> - **43 s:** The prompt reads "Make this extension work with TYPO3 14." with the label "typo3-extension-upgrade · By hand, then running". A diff of `Configuration/TCA/Overrides/tt_content.php` shows three changes:
>   - `registerPlugin` now passes the FlexForm file directly.
>   - A `previewRenderer` (`Pi1PreviewRenderer`) is registered for the plugin.
>   - The old `addPiFlexFormValue(...)` call is removed.
>
>   **Achieved:** the part Rector skipped has been migrated by hand, through a skill.
> - **48 s:** The prompt is the same, with the header "scanner after the fix". The scanner summary is highlighted: 31 files, 0 strong, 1 weak, 1 known false positive, 0 parse errors. **Achieved:** the strong findings went from 10 to 0, and the weak ones from 4 to 1.
> - **54 s:** An empty shell prompt (`$` and a cursor) on black. This is the closing or end card. Cannot tell what is achieved here, because there is no content.
>
> **2. The video as a whole**
>
> The video starts from a TYPO3 Instagram plugin whose settings form shows errors. It then scans the extension for TYPO3 14 problems (10 strong findings). Rector fixes the deprecated PHP calls, but it leaves the FlexForm alone, so the backend form still shows its warnings. The rest is migrated by hand, and a final scan shows 0 strong findings.
>
> None of the frames shows the backend form after the fix. So the pictures don't prove that the red warnings are actually gone; only the scanner numbers show the improvement.

| beat | read from the pictures |
|---|---|
| opening | read as "the starting problem: the plugin record shows errors even though the fields have values" (the red markers of the required fields, empty but for the extension's placeholders) |
| 2 What breaks | yes |
| 3 Rector | yes |
| 4 Fractor | no: "the plugin's FlexForm settings are still not recognised" |
| 5 By hand, then running | yes: 10 strong → 0 |

**Result: 3 of 4, pass.** The decided opening trades "No feed found" for the form's red required-field markers, which a pictures-only viewer reads as errors as well. A capture of the form with the required fields filled (and saved) would read as working; the run has none.

## 2026-12-05, round 3 (F5): the General tab opens and closes the film

The scratch project of the run was deleted after it (`ddev delete -Oy`), so the Plugin tab could not be captured again with its fields filled; the opening and closing picture are now the same record's General tab (`shots-hd/r3-edit-general.png`, same capture job), cropped below the tab bar: Type "Instagram", Header "Our Instagram", no red marker. Rendered: `skills-code-migration-5dbf773f.mp4`, 57.41 s, −16.1 LUFS, −1.8 dBTP, sound, timing and captions identical to round 2. Pictures-only test (case-k9): the opening reads as "the extension's plugin as it looks in the backend", no error; the answer verbatim is in `films-f5-finish.md`, round 3.

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/code-migration/ (uid 8527): length 57.41 s; played to 57.41 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
