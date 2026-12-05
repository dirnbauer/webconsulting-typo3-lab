# Film review: skills-accessibility

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-accessibility-c67f50af.mp4`, 74.2 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that three open-source agent skills let TYPO3 developers find WCAG 2.2 AA barriers, trace each one to its Fluid template and fix the markup at the source.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case05`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 25 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case05/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame25_t072s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] An accessibility report helps when every finding points to the template that causes it.
[0:09] Accessibility: three skills for TYPO3 v14.
[0:15] Scans with Playwright and axe-core and names the Fluid template behind each finding.
[0:23] The report lists each violation by page and drafts the accessibility statement.
[0:30] Accessible patterns for Fluid, PHP and JavaScript, with a checklist to verify by hand.
[0:39] When a screen reader does not announce an accordion as expandable, this skill gives you the markup that fixes it.
[0:48] Accessible patterns for navigation, filters, tables, sticky headers and language switchers.
[0:56] It works to WCAG 2.2 AA for sitepackage frontends, with a checklist for every content element.
[1:07] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> It is a set of three open-source AI agent skills for Claude Code, aimed at TYPO3 v14 developers who build sitepackage frontends. The first scans a site against WCAG 2.2 AA and traces each finding to its Fluid template. The second fixes the markup at the source. The third gives accessible patterns and checklists for common components.

What it could not read or understand (condensed):

- 9 s, 51 s: empty stage between scenes
- 18–27 s: chapter label tiny
- 24–27 s: report path tiny; caption box covers the axe findings, so the main claim (finding → template) is never visible
- 24 s: report says "Odera", prompt scanned acme.ddev.site
- 30 s: report fully blurred in transition
- 36–48 s: prompts 2 and 3 get no answer
- 0:30 and 0:48: narration and screen show different things (0:48 card is about the backend modal)
- skill names typo3-accessibility vs typo3-a11y indistinguishable

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Accessibility in 74 seconds”). 1.5–9.0 s: a hook card with the problem (“Every barrier, traced to its template.”) and the line “An accessibility report helps when every finding points to the template that causes it.”. The benefit is not said until the title card at 9.0 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 70.7–74.2 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 64.5–67.1 s | dead beat (near-still) | 2.7 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-a11y: patterns for common componen” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 23.1 s | brightness jump | Mean luma 20 → 135 (Δ +114 on 0–255) in a ~0.3 s cross-fade, from terminal: Scan our DDEV site at https://acme.ddev.site and t to shot: typo3-wcag22-aa-agentic: scans that name the templ; steepest 100 ms step 45. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 30.1 s | brightness jump | Mean luma 121 → 18 (Δ -103 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-wcag22-aa-agentic: scans that name the templ to terminal: Our accordion content element is just nested divs ; steepest 100 ms step 71. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): none. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-wcag22-aa-agentic, typo3-accessibility, typo3-a11y. That needs new timing, which means new takes while the narration cache is gone. | N |
| 24–27 s | overlap | The lower-third caption box covers the axe findings, the one place where "finding → template" would be visible. Move or shorten the box, or crop the shot (`focus`). | P |
| 39–66 s | overlap/sync | The cards do not match the narration: the voice talks about Fluid/PHP/JS patterns and navigation and filters, while one card is about the backend modal. | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 15.1 chars/s (limit 20), shortest cue 4.24 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-accessibility/narration.json`); loudness -16.1 LUFS integrated, LRA 6.3 LU, true peak -1.4 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-05, the finished film (F5: voice, captions, review loop, blind test)

Rendered with `render-films.mjs --remake --film=skills-accessibility` from the takes in `~/.cache/lab-films/audio/remake/skills-accessibility/` and `audio/remake/skills-accessibility/narration.json`. File `skills-accessibility-674b3bf6.mp4` (3,919,104 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-accessibility/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that three agent skills let developers who build sitepackage frontends for TYPO3 v14 find WCAG 2.2 AA barriers, trace each one to its Fluid template and fix the markup at the source.

### Render and sound

| | value | limit |
|---|---|---|
| length | 48.73 s, 1462 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 5.5 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 48.25 s (word timings), film ends at 48.73 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-accessibility/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -11.8 at 35.2 s; largest within 0.1 s -33.5 at 35.27 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): none. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (8.5–10.8 s, 17.4–19.5 s, 25.7–28.0 s, 34.5–37.2 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 113). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-accessibility/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-accessibility/f5/loop.json`.

### Captions

English from the takes' word timings (`lib/captions.mjs`): 12 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

### Blind test (6547)

Ten frames evenly spread ((i + 0.5) × length / 10, 960 px wide) in an anonymised folder, and the English captions with their times. A fresh general-purpose subagent (Claude Code `Agent` tool, no other context) per round; the prompt below is the whole of what it got (rounds case-q4 and case-m7 named the frames as a range or list with the same files; the rest is word for word).

**case-q4** (first render, opening = png/after-textmedia-focused.png (full frame)). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-q4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t021s.jpg, frame06_t026s.jpg, frame07_t031s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] An accessibility report is useful
[0:02] when every finding names the template that causes it.
[0:06] Three skills get your coding agent there.
[0:10] The scan runs Playwright and axe-core on real pages
[0:14] and checks every template by file and line.
[0:19] The fix happens at the source:
[0:21] a clipped focus ring on image buttons now shows at five to one.
[0:27] And it lists what only a person can verify:
[0:31] alt texts, the keyboard, a screen reader.
[0:37] WCAG 2.2 AA, traced to the source,
[0:42] with a statement drafted in German for this site.
[0:45] Open source: clone the skills.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> I opened all ten frames in order. The only file I opened that wasn't a frame was a wrong guess at frame 5's name (t022 instead of t021), and it didn't exist. I listed and searched nothing.
>
> **1. What is the product?**
> A set of open-source "skills" for AI coding agents (Claude Code, Codex, Cursor, Gemini) that check a TYPO3 website for accessibility. The one name on screen is `typo3-wcag22-aa-agentic`, and a second, `typo3-accessibility`, appears in a code comment. The skills test real pages in a browser, trace each finding to the template file and line, fix problems in the source code, and draft an accessibility statement. The target standard is WCAG 2.2 AA.
>
> **2. Who is it for?**
> Developers who build site packages (the frontend layer) for TYPO3 v14 and use an AI coding agent. The German output suggests sites in German-speaking countries, where an accessibility statement is required.
>
> **3. What does one get from it?**
> - An automated scan of real pages, with a pass or fail result for each page.
> - A report where each finding names the template file and line that causes it (for example `Input.fluid.html:21`, an input field that relies on its placeholder instead of a proper label).
> - Fixes made in the source files, such as a keyboard focus ring on lightbox image buttons that was cut off and is now drawn inside the button.
> - A list of things only a person can check: alt texts, keyboard use, a screen-reader test, embedded content, and legal sign-off.
> - A draft accessibility statement in German, marked as not to be published without review.
> - Everything comes from a repository you clone.
>
> **4. What I could not read, understand, or make sense of**
> - **2s:** The background is a blurred website and I can't read it. That is fine for a title card.
> - **7s:** A product homepage for "Desiderio" about a Visual Editor and inline editing. It has nothing to do with accessibility, while the caption says "Three skills get your coding agent there." I can't tell what Desiderio is: the product, the site being tested, or something else. The three skills are never named; I only see one, perhaps two.
> - **12s:** The homepage `/` fails after 1.0 minute, but nothing says why. The failure is never explained.
> - **17s:** The report says "Axe issue types: 0" and "Axe occurrences: 0", but there are "127 template/static findings", and the scan in the previous frame failed. That seems contradictory. The small grey line at the top is cut off and unreadable. The title "Film scratch page" makes it look like a staged demo, not a real site.
> - **21s:** The caption says the focus ring "now shows at five to one". The diff changes only the outline's width and offset, not its colour, so I can't see where 5:1 comes from. The caption says "image buttons" while the code says "lightbox trigger"; I worked out that these are the same. The comment cites a different skill name (`typo3-accessibility`) than the scan frame.
> - **26s:** Empty prompt with only a cursor. Nothing to read.
> - **31s:** The list is in German while the captions are English. Viewers who don't read German must rely on the caption. Only three of the five items are highlighted, and the other two (classifying PDFs, videos, maps and third-party embeds, and approving the legal wording) aren't explained.
> - **36s:** The prompt is still being typed ("Draft the accessibility"). Nothing else is on screen.
> - **41s:** The caption says "for this site", but the statement is "drafted for a scratch page" with the placeholder URL `https://example.org/scratch`. So it isn't a real site.
> - **46s:** `git clone` with no URL. Nowhere in the video is a repository address or link shown, so I wouldn't know what to clone.

**Grade: pass.** Product (open-source skills for coding agents that check a TYPO3 site against WCAG 2.2 AA), audience (sitepackage frontend developers on TYPO3 v14) and benefit (findings traced to template file and line, fixes at the source, a human checklist, a drafted statement) are named correctly and concretely. Its one structural complaint: the picture after the title (7 s) reads as a product homepage and has nothing visibly to do with accessibility.

**case-r8** (after the change below, opening = the rendered report's first template finding). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-r8/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t021s.jpg, frame06_t026s.jpg, frame07_t031s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] An accessibility report is useful
[0:02] when every finding names the template that causes it.
[0:06] Three skills get your coding agent there.
[0:10] The scan runs Playwright and axe-core on real pages
[0:14] and checks every template by file and line.
[0:19] The fix happens at the source:
[0:21] a clipped focus ring on image buttons now shows at five to one.
[0:27] And it lists what only a person can verify:
[0:31] alt texts, the keyboard, a screen reader.
[0:37] WCAG 2.2 AA, traced to the source,
[0:42] with a statement drafted in German for this site.
[0:45] Open source: clone the skills.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It is an open-source set of three "skills" for AI coding agents that check a TYPO3 website for WCAG 2.2 AA accessibility. The one skill named on screen is `typo3-wcag22-aa-agentic`. It runs Playwright and axe-core against pages and statically checks every template. Each finding points to the template file and line that causes it, for example `Input.fluid.html:21`. The agent then fixes the problem in the source file; the film shows a CSS fix for a cut-off focus outline. It also lists what a person must still check by hand and drafts a German accessibility statement ("Erklärung zur Barrierefreiheit").
>
> 2. **Who is it for?** Developers who build sitepackage frontends for TYPO3 v14 and work with an AI coding agent. The agents named are Claude Code, Codex, Cursor and Gemini. Because the output is in German, it suits sites that need a German statement, such as in the DACH region.
>
> 3. **What does one get from it?** A report in which every finding is tied to a template file and line, so it can be fixed at the source. You also get the fixes themselves as diffs, and a list of what only a person can check: alt texts, keyboard use, a screen-reader test, how to classify PDFs, videos and third-party embeds, and legal sign-off. Finally you get a draft accessibility statement, marked as needing review before it is published.
>
> 4. **What I could not read, could not understand, or that did not make sense**
>    - **t2s:** The title card sits over a blurred copy of the report, which is fine. The opening caption is about where findings come from, but this card does not show that.
>    - **t7s:** A report appears with no heading or label above it, so I could not tell what tool or site produced it. The grey "14 lines left out (in the file)" and "108 lines left out (in the file)" pills are clear enough once you notice them.
>    - **t12s:** The test run shows "1 failed" for the home page "/", which took 1.0 minute. The report at 7s and 17s says "Axe issue types: 0, Axe occurrences: 0". Nothing explains what failed or why it shows zero axe issues.
>    - **t12s and t46s:** The caption says "Three skills", but only one skill name is shown. "typo3-accessibility" appears inside a code comment at 21s, which may be a second one. The third is never named.
>    - **t17s:** The report is titled "Film scratch page", and at 41s the statement says "drafted for a scratch page" with the URL `https://example.org/scratch`. This conflicts with the captions "real pages" (0:10) and "for this site" (0:42). The video was apparently made on a demo site.
>    - **t17s:** "Generated: 2026-12-05T13:43" sits next to a header reading "14:43". This is probably UTC against local time, but it looks inconsistent.
>    - **t21s:** The caption says the focus ring "now shows at five to one". The diff shows only the outline changing from 2px to 3px, with an offset of -3px. No contrast ratio appears anywhere on screen, so I could not check "five to one". The caption says "image buttons"; the code says "lightbox trigger".
>    - **t21s:** The header "scratch TYPO3 14.3.12 · Desiderio @ e0537cd9" mentions "Desiderio", which is never explained. It is presumably a theme or package.
>    - **t26s:** The screen is black with an empty prompt, while the caption describes the list of human checks. Nothing is shown at that moment.
>    - **t31s:** The human-review list is entirely in German ("Alternativtexte fachlich prüfen" and so on). The label says German is the skill's default, but a viewer who does not read German cannot follow it apart from the English caption.
>    - **t36s:** Black screen again; the prompt "Draft the accessibility" is still being typed.
>    - **t41s:** The statement is in German and uses a placeholder URL, so it does not look like a statement "for this site".
>    - **t46s:** "$ git clone" is shown with no repository URL. I could not tell where to get the skills.

**Grade: pass.** Product, audience and benefit again named correctly and concretely; the tester now ties the opening to "where findings come from". The homepage complaint is gone.

### What was changed

Opening picture: `png/after-textmedia-focused.png` at full frame (`evidence: visual`) replaced by `png-hd/f3-report.png` crop `[0.08, 0.63, 0.84, 0.31]`, `textPx: 65` (the finding's path line, `measure-text.mjs … 0.11,0.78,0.8,0.035`): the report's first template finding with `Input.fluid.html:21`, what the opening line promises. The 1920 px focus screenshot cannot be cropped closer without enlarging it, so it could not stay as a crop. Timing, lines and every other picture unchanged; length unchanged (48.7 s).

### Still weak

Beat 4's checklist and beat 5's statement are German under an English voice (the skill's only output; R5, open since F3). "Five to one" is in the voice and in beat 3's second picture (the before/after table, 5.21:1), not in the diff the tester happened to see at 21 s.

### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## 2026-12-05, round 2 of finishing (F5)

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-accessibility-0f537470.mp4`, 48.73 s, -16.1 LUFS, -1.8 dBTP, LRA 5.5 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 12 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s -33.5 at 35.27 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-accessibility/f5/`.

**Blind test with captions (case-a6).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-a6/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t021s.jpg, frame06_t026s.jpg, frame07_t031s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] An accessibility report is useful
[0:02] when every finding names the template that causes it.
[0:06] Three skills get your coding agent there.
[0:10] The scan runs Playwright and axe-core on real pages
[0:14] and checks every template by file and line.
[0:19] The fix happens at the source:
[0:21] a clipped focus ring on image buttons now shows at five to one.
[0:27] And it lists what only a person can verify:
[0:31] alt texts, the keyboard, a screen reader.
[0:37] WCAG 2.2 AA, traced to the source,
[0:42] with a statement drafted in German for this site.
[0:45] Open source: clone the skills.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?**
> A set of three open-source skills for AI coding agents, meant to make a TYPO3 site accessible. One skill is named on screen: `typo3-wcag22-aa-agentic`. A second name, `typo3-accessibility`, shows up only inside a code comment. The skills do four things:
>    - They run an automated check of real pages with Playwright and axe-core.
>    - They also check the template files directly and give the file and line number behind each finding, e.g. `Input.fluid.html:21`.
>    - They fix problems in the source code. The example is a CSS change so the keyboard focus outline on image buttons is no longer cut off.
>    - They list the checks only a person can do, and draft an accessibility statement in German.
>
>    The target is WCAG 2.2 AA.
>
> 2. **Who is it for?**
> Developers who build site-package frontends for TYPO3 v14 and use an AI coding agent. The agents named are Claude Code, Codex, Cursor and Gemini. It is probably also useful for teams that need to publish an accessibility statement in Germany or Austria.
>
> 3. **What does one get from it?**
>    - An accessibility report where each finding points to the template file and line that causes it.
>    - Fixes made in the source code rather than patched on top.
>    - A checklist of what still needs a person: alt texts, keyboard use, a screen reader test, how to treat PDFs, videos, maps and embedded content from other providers, and legal sign-off.
>    - A draft accessibility statement ("Erklärung zur Barrierefreiheit") that states how far the site meets the standard.
>    - All of it as files you can clone.
>
> 4. **Things I could not read, understand, or that did not make sense**
>    - **2s:** The title says only "Accessibility". The product name does not appear until 12s, and the opening never says these are skills.
>    - **7s and 17s:** The report shows "Axe issue types: 0" and "Axe occurrences: 0" next to "Template/static findings: 127". So the check on real pages found nothing and every finding came from reading the templates. That is not explained, and "127" sounds alarming with no context.
>    - **12s:** All five tests are marked "passed", yet the report has 127 findings. Not clear how the two fit together.
>    - **17s and 41s:** The page is called "Film scratch page" and the address is example.org. It looks like an internal test page, not a real site. The small header line at the top of the report is cut off and I could not read it.
>    - **21s:**
>      - The caption says the focus ring "now shows at five to one", but the code only changes the outline from 2px to 3px and the offset from 2px to -3px. No contrast ratio is shown, so "five to one" is not backed up on screen.
>      - The finding shown earlier was a form input label problem in a template, but the fix shown is a lightbox CSS file. The fix is not for the finding we saw.
>      - "typo3-accessibility: 3px" in the code comment looks like another skill name, but it is not explained.
>      - "Desiderio @ e0537cd9" in the header is not explained.
>    - **26s:** An empty prompt while the caption says "it lists what only a person can verify". Nothing is shown at that point.
>    - **31s:**
>      - The review list is in German. The caption covers the first three items. The last two (classify PDFs, videos, maps and embedded content from other providers; approve the legal wording and publication status) are not translated, so a non-German viewer misses them.
>      - The top of the panel is partly cut off.
>    - **36s:** Only a half-typed prompt ("Draft the accessibility").
>    - **41s:**
>      - The statement is all in German. Non-German viewers cannot tell that "teilweise vereinbar" means "partially compliant".
>      - The top line is cut off.
>    - **46s:** "git clone" with no address. I cannot tell where to get the skills.
>    - **Overall:** The video says "three skills", but I could only identify one name clearly, possibly two. The third is never shown.
>
> All ten frames were there; none were missing.

**Grade: pass.** In one sentence: Three open-source skills for TYPO3 v14 sitepackage developers that scan pages against WCAG 2.2 AA, trace each finding to its template file and line, fix at the source and draft a German statement.

**Pictures only (case-a6).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-a6/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t021s.jpg, frame06_t026s.jpg, frame07_t031s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one in order.
>
> **1. Frame by frame**
>
> - **2 s:** A title card reading "Accessibility", with the subtitle "For developers who build sitepackage frontends for TYPO3 v14." and "Claude Code · Codex · Cursor · Gemini". A blurred, greyed-out accessibility report sits behind it. Nothing has happened yet. This frame only introduces the topic and who it is for.
> - **7 s:** The report from behind the title, now readable and full-screen. It was generated on 2026-12-05 at 17:06 UTC. The summary says 5 URLs and 5 page states were scanned, with 0 axe issue types, 0 axe occurrences and 127 template/static findings. The first finding is a warning: the Desiderio `Input.fluid.html` template, line 21, seems to rely on a placeholder instead of a proper label. So a scan has already run, and the report says the rendered pages are clean but the templates have findings. This looks like a preview or transition shot. It has no header bar and no prompt.
> - **12 s:** The prompt "Which template causes each finding?" with the label "typo3-wcag22-aa-agentic · Scan and trace". The terminal shows `bash scripts/run-a11y.sh` running 5 Playwright tests in Chromium. Each is a WCAG 2.2 AA automated scan of one page: `/`, `/resources/`, `/ai/agentic-skills/`, `/content-types/content-editorial/` and `/content-types/navigation-wayfinding/`. All 5 passed in 1.2 minutes. The automated page scans are done and none failed.
> - **17 s:** The same prompt, now over the rendered `report.md`, titled "Accessibility report: Film scratch page". The same figures appear, and the Input template warning is highlighted. The scan has been tied to a specific template file and line, which answers "which template causes it".
> - **21 s:** The prompt "Fix the missing focus styles." over a code diff to `16-lightbox.css` in Desiderio, labelled "scratch TYPO3 14.3.12". The `.d-lightbox:focus-visible` outline changes from 2px with a +2px offset to 3px with a −3px offset. A new comment explains why: the containers clip their overflow, so the outer outline was cut off and keyboard focus could not be seen. Drawing it inside the button fixes that. A focus-visibility fix has been made in the CSS. The picture does not show whether it was tested afterwards.
> - **26 s:** An empty dark screen with an empty prompt box and a cursor. Cannot tell what is happening. Nothing has been typed yet, so this is most likely the pause before the next request.
> - **31 s:** The prompt "What can only a person check?" over the "Required human review" section of `report.md`, noted as German, the skill's default. The items are: check alt texts for meaning, check keyboard use of the main and mobile navigation, search and forms, run a screen-reader smoke test with VoiceOver or NVDA, classify PDFs, videos, maps and third-party embeds, and approve the legal wording, scope and publication status. The first three are highlighted. The report has separated out the checks that automation cannot do and a person must.
> - **36 s:** A dark screen with "Draft the accessibility" being typed into the prompt. The next request is being entered. Nothing has been produced yet.
> - **41 s:** The prompt "Draft the accessibility statement." over `accessibility-statement-draft.de.md`. It is a German "Erklärung zur Barrierefreiheit — Entwurf" (accessibility statement, draft) for the "Film scratch page" at example.org/scratch, aiming at WCAG 2.2 AA. The status section says the site is "teilweise vereinbar" (partially compliant), pending a final review. It names its basis as automated testing with Playwright and axe-core plus static checks of the Fluid templates, SCSS and JavaScript. A draft statement has been produced, and it is openly marked as partial and provisional.
> - **46 s:** A dark screen with `$ git clone ` typed and a cursor. No address follows yet. Cannot tell what is being cloned. It looks like the closing call to action to get the skill.
>
> **2. The video as a whole**
>
> The video shows an AI accessibility skill for TYPO3 v14 sitepackage frontends, apparently called "typo3-wcag22-aa-agentic". It runs automated WCAG 2.2 AA scans on five pages and traces the findings back to template files. Then it fixes a focus outline that was being clipped, lists the checks only a person can do, and drafts a German accessibility statement that honestly says "partially compliant". It ends on a `git clone` prompt, which suggests an invitation to install the skill.

| beat | read from the pictures |
|---|---|
| 2 Scan and trace | yes: "tied to a specific template file and line" |
| 3 Fixed at the source | yes: "a focus-visibility fix has been made in the CSS" |
| 4 What a person checks | yes |
| 5 A drafted statement | yes: "openly marked as partial and provisional" |

**Result: 4 of 4, pass.**

**Changed:** Nothing (F3 round 3 re-ran the scan: 5 of 5 pages, 5 states; the opening uses the new report).

**Still weak:** "five to one" is in beat 3's second picture, not in the diff the tester saw; checklist and statement are German (the skill's only output).

**Takes:** none to record again.

## 2026-12-05, round 3 (F5): the shared close

The close is now the one all skill films share ("Open source. Clone the skills, and help us improve them.", take `voice-06`, 3.9 s). Rendered: `skills-accessibility-ddf4b72e.mp4`, 50.06 s, −16.1 LUFS, −1.7 dBTP; close 3.03 s (at most 4 s), the film ends 300 ms after the last word; 0 failing checks; captions en, de, zh, hu (12 cues). Report: `films-f5-finish.md`, round 3.

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/accessibility/ (uid 8532): length 50.06 s; played to 50.07 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
