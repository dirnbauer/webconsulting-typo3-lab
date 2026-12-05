# Films F5: five skill films finished, one waiting for the reseed

Written 2026-12-05 by the finishing worker F5 (Claude Code, Opus 5.5), branch `overhaul/2026-12`. Nothing committed,
seeded or pushed; no paid call, no outside request; the lab not touched. The reseed marker
`~/lab-backups/2026-12-05/reseed-done.txt` did not exist at 16:48 (last check), so `skills-search-seo-agents` was
not captured or finished.

**Shared pipeline files changed** (the other worker has to render again): `render-films.mjs`,
`translate-film-captions.mjs`, `film.html` (one line), new `lib/captions.mjs`, new test
`Tests/JavaScript/FilmCaptions.test.mjs`. `node --test Tests/JavaScript/`: 39 tests, 39 pass, 0 fail.

## Result

| Film | Length | Loudness | True peak | Design checks | Review loop | Blind test | Captions | Takes to record |
|---|---|---|---|---|---|---|---|---|
| skills-accessibility | 48.7 s | −16.1 LUFS | −1.8 dBTP | 0 failing | pass | pass (2nd round, after a new opening picture) | en de zh hu, 12 cues | none |
| skills-content-modelling | 56.6 s | −16.1 LUFS | −1.9 dBTP | 0 failing | pass | pass | en de zh hu, 13 cues | none |
| skills-design-system | 55.2 s | −16.0 LUFS | −1.8 dBTP | 0 failing (after the music fix) | pass, one brightness step to judge (the recorded dark-mode switch) | pass | en de zh hu, 11 cues | none |
| skills-editor-experience | 50.0 s | −16.1 LUFS | −1.7 dBTP | 0 failing | pass | pass | en de zh hu, 12 cues | none |
| skills-security-operations | 55.0 s | −16.1 LUFS | −1.8 dBTP | 0 failing | pass | pass | en de zh hu, 13 cues | none |
| skills-search-seo-agents | – | – | – | builds only with `--skip-unanswered` | – | – | – | see below |

Loudness and peak are measured on the encoded files (`ebur128=peak=true`); every film reached the target in one
pass. Each film also mixes within limits with the other music bed (checked by mixing three of them with the other
bed into scratch files: −16.1 LUFS, −2.0 to −1.7 dBTP, no end silence). Files in
`packages/site_package/Resources/Private/Fixtures/Films/<id>/`: content-hashed MP4, poster, `film.json`, four
VTT tracks. The render itself removed the old films' files in those folders (its `finish()` clears `<id>-*`), as
it does for every render; nothing else was deleted.

## Changes to the pipeline

1. **Render parts per output** (`render-films.mjs` `frames()`). The parallel frame workers wrote
   `~/.cache/lab-films/out/part-<k>.mp4` and `parts.txt`, the same names for every render. With two renders at
   once (this worker and the other worker) they overwrote each other's parts: the first `skills-design-system`
   render died on "Invalid NAL unit size" in the concat. Parts and list are now named after the output file
   (`<id>-master.mp4.part-<k>.mp4`). Output unchanged.
2. **Captions from the takes' words** (new `lib/captions.mjs`; `render-films.mjs` `captions()` and `finish()` for
   `format: 2` only). The pipeline wrote one cue per narration line, up to 132 characters (three or four lines).
   Now a line is split at its punctuation (sentence, then colon or semicolon, then comma; before "and", "when",
   "because" … only when a cue would not fit otherwise) into cues of at most two lines of 42 characters, at least
   1 s, each from 60 ms before its first word to its last word (the last cue of a line keeps the old 240 ms
   after the take). The spoken words ("typo three", "W C A G") are aligned with the shown words ("TYPO3",
   "WCAG") by longest common subsequence. Two-line cues break where the lines are most even. The render fails
   when a cue breaks a rule (`cueProblems`). `film.json` gets `captions.cueLines` (each cue's line).
3. **Word timings in `window.TIMELINE`** (`film.html`, one line, design films only). The render's timeline had no
   words, so the first caption run produced 0 ms cues; the new check caught it. Old films get no `words` field.
4. **Caption translation per cue** (`translate-film-captions.mjs`). With `cueLines` each cue is translated on its
   own from the memories, a line's transcript is its cues in order, every translated cue must fit two lines of 42
   columns (a CJK character counts two) or the script stops, and the tracks are wrapped by `lib/captions.mjs`.
   Without `cueLines` (every older film) it behaves exactly as before.
5. **Tests**: `Tests/JavaScript/FilmCaptions.test.mjs` (4 tests: wrapping, alignment of spoken and shown words,
   splitting with timing, no overlap). All 39 tests pass.

**Old films are unchanged**: stills of `docx-editor`, `skills-accessibility` (old format) and `redaktion`, and of
two remakes, at 0 s, 1.5 s, a quarter, half, three quarters and the last frame, hashed through `film.html` and
through a copy without change 3: identical for all five (`e8c4585dfbb8`, `698d430f4da3`, `9656630e7808`,
`92c6518d752f`, `f689a631ebf5`). Changes 1, 2 and 4 do not touch the picture; old films' captions still take the
old one-cue-per-line path.

## Changes to film specifications

- `skills-accessibility`: the opening picture. The first blind tester read the full-frame focus screenshot as "a
  product homepage … nothing to do with accessibility". Now the rendered report's first template finding
  (`png-hd/f3-report.png`, crop `[0.08, 0.63, 0.84, 0.31]`, `textPx: 65`), what the opening line talks about.
  A second fresh tester passed it.
- `skills-design-system`: `music: 'bright'` → `'focus'`; no bed `bright` exists, the render ran voice-only and
  failed its end-silence check.

## Translation memories

`Resources/Private/Data/Translations/desiderio/{de,zh,hu}.json`: 66 entries each, added at the end. 56 cue texts of
the five films (German with "Sie", product names and code unchanged, numbers as the memories already write them:
"1.251" in German, "1251" in Hungarian, "1,251" in Chinese) and the films' new description and alt texts (10). Two
cue texts were already there with the same meaning ("Open source. Clone the skills, and help us improve them.",
"A design system only helps when it reaches the content elements."). `translate-film-captions.mjs` then added the
five transcripts.

## Method

- Review loop: `ebur128=peak=true` on the MP4; `silencedetect` −50 dB at the end; `signalstats` YAVG on every
  frame (step between consecutive frames, and over 0.1 s; the audit's threshold 60 of 255); `freezedetect` at −40
  and −30 dB, minimum 1 s, minus the speech spans from the takes' word timings; then frame by frame the share of
  pixels changing by more than 6 levels at 480 × 270, cut to the spans without voice (a stretch without voice and
  without change longer than 1 s would be listed; none was found in any film); first and last frame as stills.
  Scripts in the session scratchpad; numbers in `reviews/<id>/f5/loop.json`.
- Blind test: ten frames at (i + 0.5) × length / 10, 960 px wide, in `~/lab-backups/2026-12-05/f5-blind/case-*`
  (random names), plus the English caption text with times; one fresh general-purpose subagent per round
  (Claude Code `Agent` tool), nothing else in its context. A pass names product, audience and benefit correctly
  and concretely.
- Captions: checked after translation for every track: cue count and times equal across languages, at most two
  lines, widest line, shortest cue (2.1 s).


## skills-accessibility

Rendered with `render-films.mjs --remake --film=skills-accessibility` from the takes in `~/.cache/lab-films/audio/remake/skills-accessibility/` and `audio/remake/skills-accessibility/narration.json`. File `skills-accessibility-674b3bf6.mp4` (3,919,104 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-accessibility/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that three agent skills let developers who build sitepackage frontends for TYPO3 v14 find WCAG 2.2 AA barriers, trace each one to its Fluid template and fix the markup at the source.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 48.73 s, 1462 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 5.5 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 48.25 s (word timings), film ends at 48.73 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-accessibility/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

#### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -11.8 at 35.2 s; largest within 0.1 s -33.5 at 35.27 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): none. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (8.5–10.8 s, 17.4–19.5 s, 25.7–28.0 s, 34.5–37.2 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 113). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-accessibility/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-accessibility/f5/loop.json`.

#### Captions

English from the takes' word timings (`lib/captions.mjs`): 12 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

#### Blind test (6547)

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

#### What was changed

Opening picture: `png/after-textmedia-focused.png` at full frame (`evidence: visual`) replaced by `png-hd/f3-report.png` crop `[0.08, 0.63, 0.84, 0.31]`, `textPx: 65` (the finding's path line, `measure-text.mjs … 0.11,0.78,0.8,0.035`): the report's first template finding with `Input.fluid.html:21`, what the opening line promises. The 1920 px focus screenshot cannot be cropped closer without enlarging it, so it could not stay as a crop. Timing, lines and every other picture unchanged; length unchanged (48.7 s).

#### Still weak

Beat 4's checklist and beat 5's statement are German under an English voice (the skill's only output; R5, open since F3). "Five to one" is in the voice and in beat 3's second picture (the before/after table, 5.21:1), not in the diff the tester happened to see at 21 s.

#### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## skills-content-modelling

Rendered with `render-films.mjs --remake --film=skills-content-modelling` from the takes in `~/.cache/lab-films/audio/remake/skills-content-modelling/` and `audio/remake/skills-content-modelling/narration.json`. File `skills-content-modelling-206e2747.mp4` (3,386,581 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-content-modelling/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let developers and integrators have a coding agent define content types, write records through the DataHandler, fix labels and translations and tag news without breaking a relation.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 56.60 s, 1698 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 4.6 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 56.06 s (word timings), film ends at 56.60 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-content-modelling/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

#### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -11.2 at 21.53 s; largest within 0.1 s 31.8 at 19.73 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 31.99–34.3 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (10.9–13.5 s, 20.9–23.7 s, 32.0–34.3 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 90). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-content-modelling/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-content-modelling/f5/loop.json`.

#### Captions

English from the takes' word timings (`lib/captions.mjs`): 13 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

#### Blind test (6547)

Ten frames evenly spread ((i + 0.5) × length / 10, 960 px wide) in an anonymised folder, and the English captions with their times. A fresh general-purpose subagent (Claude Code `Agent` tool, no other context) per round; the prompt below is the whole of what it got (rounds case-q4 and case-m7 named the frames as a range or list with the same files; the rest is word for word).

**case-m7** (final render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-m7/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t048s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] New content types, imported records and translations,
[0:04] and not one broken relation:
[0:06] four skills for the data side of TYPO3 version 14.
[0:13] Ask for a teaser element.
[0:15] The agent defines it in one config file,
[0:18] and it is in the editor's wizard at once.
[0:23] 576 pages from a spreadsheet go through the DataHandler,
[0:28] so the reference index and the page tree stay right.
[0:34] It fixes labels and XLIFF files:
[0:37] real labels instead of field names, and no duplicate ids.
[0:43] And it tags a news archive too large to tag by hand:
[0:47] 1,251 of 1,255 articles.
[0:52] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** A set of four open-source "skills" for an AI coding agent. The terminal frames are labelled Claude Code. The skills handle the data side of TYPO3 version 14 (the frames show 14.3.12). The frames name two of them: `typo3-content-blocks` (new content types from one config file) and `typo3-datahandler` (bulk imports that go through TYPO3's DataHandler). The other two are only described in the captions: one fixes labels and XLIFF translation files, the other tags a news archive in bulk.
>
> 2. **Who is it for?** TYPO3 developers and integrators, mainly agencies, who maintain sites with an AI agent. Indirectly it is also for their editors, who get usable content types and real field labels.
>
> 3. **What does one get from it?** You ask in plain language and the agent does work that is usually slow by hand:
>    - It defines a new content element in one YAML file, and the element shows up in the editor's wizard straight away.
>    - It imports a large page tree from a spreadsheet (576 pages) through the DataHandler, so the reference index and the page tree stay consistent.
>    - It replaces raw field names with real labels and cleans up XLIFF files, with no duplicate ids.
>    - It tags a big news archive automatically (1,251 of 1,255 articles).
>
>    The promise is that none of this breaks a relation, and the skills are free to clone and improve.
>
> 4. **Things I could not read, could not understand, or that did not make sense:**
>    - **8s:** The finished Teaser element is already on the page in the backend. That is before the video asks for it (13s) and before it gets defined (14–19s), so the order is confusing.
>    - **19s:** The new Teaser in the wizard has the placeholder description "Description for Content Element film/teaser". That looks unfinished. The whole screenshot is also greyed out and dim.
>    - **14s / 25s:** Only these two frames carry a skill name. The 36s and 48s sections show none ("scratch TYPO3 …" instead), so I could not learn what the label/XLIFF skill and the tagging skill are called. "Four skills" cannot be checked from the screen.
>    - **31s:**
>      - The output says "read 490 rows from cities.csv" but "created 576 pages". The caption speaks of "576 pages from a spreadsheet", so the 490/576 gap is unexplained.
>      - The reference index check prints "577/577" and then "[WARNING] 586 records from 25 tables were checked/updated. Updates: 3". A WARNING with 3 updates seems to contradict "not one broken relation" and "the reference index stays right".
>      - The `uid` numbers and the `ddev exec …` commands mean nothing to a non-developer.
>      - The top line of text is cut off and hard to read.
>    - **36s:**
>      - The caption says it fixes labels, but the frame only shows the problem state: raw field names "image", "link", "link_text", with the prompt "Editors see raw field names". No frame shows the fixed result.
>      - "labels.xlf of the kickstart": I don't know what "the kickstart" is.
>      - The image field allows pdf and ai files, which is odd for an image.
>    - **42s:** An almost empty black screen with only "Tag" being typed. It is a dead frame.
>    - **48s:**
>      - The output says "[OK] Tagged 1255 news" but also "unmatched (0 tags) 4". The caption's "1,251 of 1,255" is only clear once you do that subtraction yourself.
>      - Jargon I could not make sense of: p25/p75, "MM rows", "Storage PID: 578", "Per-news: 5..10", "Mode: WRITE", and the flags `--reset --force`.
>      - The command `filmsite:news:assign-tags` looks like a project-specific command rather than a general skill.
>    - **53s:** An empty terminal with only a `$` prompt. The closing line says "Clone the skills", but the screen gives no repository name, URL or other place to go.

**Grade: pass.** Product (four open-source skills for the data side of TYPO3 v14), audience (developers and integrators) and benefit (content type from one config file in the wizard at once; 576 pages through the DataHandler; real labels and clean XLIFF; 1,251 of 1,255 news tagged) named correctly and concretely.

#### What was changed

Nothing.

#### Still weak

The tester read the opening (the saved Teaser in the page module) as "before it was asked for": the opening shows the result first by design (R1). Beat 3's `referenceindex:update --check` prints "[WARNING] … Updates: 3" next to the line "stay right" (what the run printed; the three updates are the new pages' own references). Beat 4 at its midpoint frame shows the "before" form; the labelled form follows as its second picture.

#### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## skills-design-system

Rendered with `render-films.mjs --remake --film=skills-design-system` from the takes in `~/.cache/lab-films/audio/remake/skills-design-system/` and `audio/remake/skills-design-system/narration.json`. File `skills-design-system-850c886e.mp4` (3,231,016 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-design-system/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let frontend developers have a coding agent bring a shadcn/ui design system into TYPO3 v14 content elements, a style-guide page, a Vite build and v14-style icons.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 55.20 s, 1656 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16 LUFS integrated, LRA 5.2 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 54.69 s (word timings), film ends at 55.20 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-design-system/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

#### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -134.7 at 16.67 s; largest within 0.1 s -135.3 at 16.7 s (audit threshold 60 of 255). One step over the threshold: the recorded page switching to dark mode in the preset clip (beat 2), a single step down that the voice names ("go dark"), not a flash; the same step was accepted in the WP7 batch (−115 at 30.8 s in the old film). The specification cannot soften it without cutting the evidence; left for the planning thread to judge.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 19.45–21.79 s, 30.56–32.91 s, 40.34–42.9 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (6.5–9.0 s, 19.4–21.8 s, 30.6–32.9 s, 40.3–42.9 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 114). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-design-system/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-design-system/f5/loop.json`.

#### Captions

English from the takes' word timings (`lib/captions.mjs`): 11 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

#### Blind test (6547)

Ten frames evenly spread ((i + 0.5) × length / 10, 960 px wide) in an anonymised folder, and the English captions with their times. A fresh general-purpose subagent (Claude Code `Agent` tool, no other context) per round; the prompt below is the whole of what it got (rounds case-q4 and case-m7 named the frames as a range or list with the same files; the rest is word for word).

**case-d5** (final render (music bed corrected, see below)). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-d5/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t019s.jpg, frame05_t024s.jpg, frame06_t030s.jpg, frame07_t035s.jpg, frame08_t041s.jpg, frame09_t046s.jpg, frame10_t052s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 55 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] A design system only helps when it reaches the content elements.
[0:04] These four skills take it there.
[0:08] All 244 elements run on semantic tokens, not one raw colour.
[0:15] Switch the preset or go dark: every element follows.
[0:21] The agent builds a living style-guide page in your site,
[0:25] with design.md, tokens.json and a one-page PDF.
[0:32] It sets up Vite for the sitepackage,
[0:35] because TYPO3 version 14 no longer bundles frontend assets itself.
[0:42] And it redraws extension icons in the version 14 line style,
[0:47] visible in light and in dark mode.
[0:50] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It is a set of four open-source "skills" for AI coding agents. The frames name Claude Code, and the opening title lists Claude Code, Codex, Cursor and Gemini. The skills work on a TYPO3 website that uses a theme or element package called Desiderio. They help an agent take a design system all the way into the site's content elements. The four jobs are:
>    - checking that all 244 elements use design tokens instead of hard-coded colours
>    - building a living style-guide page, with design.md, tokens.json and a one-page PDF
>    - setting up a Vite frontend build for the sitepackage, because TYPO3 v14 no longer bundles frontend assets itself
>    - redrawing extension icons in the v14 line style so they work in light and dark mode
>
> 2. **Who is it for?** Frontend developers and agencies who build TYPO3 v14 sites and want to bring a design system into them with an AI coding agent. The opening subtitle says "For frontend developers who bring a design system into …".
>
> 3. **What does one get from it?** Things an agent can check or produce for you:
>    - Proof that no content element has a raw colour value, so a preset switch or dark mode reaches every element.
>    - A style-guide page inside the site that lists colour tokens and steps, with design.md, tokens.json and a one-page A4 PDF to download. The video shows all three return status 200.
>    - A working Vite build that writes CSS and JS into public/_assets and is served by the site.
>    - Extension icons redrawn so they are visible in both light and dark mode.
>    - The skills are free to clone and improve.
>
> 4. **Unclear, unreadable or odd things:**
>    - **t002s:** The title "Design system and frontend" and its subtitle sit on top of a busy, faded pricing page. The end of the subtitle is hidden, and the tools line (Claude Code · Codex · Cursor · Gemini) is very faint. The page shows paid plans (€590, €1,990, €4,900 a year), but the video ends with "Open source". It is unclear whether I am being sold something.
>    - **t013s:** The ripgrep regex commands are unreadable to anyone who is not a developer. The screen shows "12" and then "0". Nothing explains that the 12 are probably HTML entities (`&amp;#`) and not colours. Taken at face value, 12 seems to contradict "not one raw colour".
>    - **t019s:** The caption says "switch the preset or go dark: every element follows", but only one dark pricing page is shown. There is no before and after and no switch, so the claim is not visible. The card buttons are cut off at the bottom. The site address (webconsulting-typo3-lab.ddev.site) is a local development address.
>    - **t024s:** "scratch TYPO3 14.3.12" is unclear: what does "scratch" mean? The page says "one theme", which seems to clash with switching presets. "audited_existing" is internal jargon. The style guide looks like raw monospace text, not a designed page.
>    - **t030s:** A long shell loop is cut off at the right edge. It mentions an internal temporary file (/tmp/f1-sg.html). The PDF shows as "Page size: 841.92 x 594.96 pts (A4)", which is landscape A4, but only someone who knows point sizes will see that.
>    - **t035s:** The curl command is cut off. The domain is now film-skills-design-system.ddev.site, not the address seen earlier, so it is unclear whether this is the same site. "hljs-lite" is unexplained. "vite 8.4.1" and "10 modules transformed" mean nothing to non-developers.
>    - **t041s:** The frame is an almost empty black screen with only a prompt cursor, while the caption is about redrawing icons. It looks like a dead moment.
>    - **t046s:** Only the "after · light" and "after · dark" icons are shown. There is no "before", so the claim that the icon "ignores dark mode" cannot be seen. A large empty white area sits under the icons. Why the chimney is orange is not explained.
>    - **t052s:** Only "git clo…" is typed. No repository address is visible in this frame, so I do not know where to clone the skills from.
>    - **Across the video:** The caption says "these four skills", but the skills are never named on screen. I had to work out the four from the prompts (hard-coded colours, style guide, frontend build, extension icon).

**Grade: pass.** Product (four open-source skills that take a design system into the site's content elements), audience (frontend developers building TYPO3 v14 sites) and benefit (no raw colours in 244 elements, style guide with design.md, tokens.json and PDF, a Vite build, icons for light and dark) named correctly and concretely.

#### What was changed

`music: 'bright'` → `'focus'`. There is no bed `bright` (the beds are `calm` and `focus`); the first render ran voice-only and failed the end-silence check (545 ms of silence after the last word, limit 300 ms). With a bed the music carries through the 0.3 s after the last word and the check passes.

#### Still weak

Confirmed by the blind test: beat 2's scan shows "12" and then "0"; without the voice "12" reads as twelve raw colours (they are `&#` entities). The largest brightness step of all five films is here (see the review loop): the recorded page switching to dark mode, which the voice names.

#### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## skills-editor-experience

Rendered with `render-films.mjs --remake --film=skills-editor-experience` from the takes in `~/.cache/lab-films/audio/remake/skills-editor-experience/` and `audio/remake/skills-editor-experience/narration.json`. File `skills-editor-experience-2a98cc30.mp4` (3,013,056 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-editor-experience/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let integrators have a coding agent set up on-page editing, workspaces, record views and CKEditor 5, so editors work on the page instead of in forms.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 49.98 s, 1499 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 4.3 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.7 dBTP | ≤ −1.5 |
| music | `calm` bed (renders the same with `focus`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 49.46 s (word timings), film ends at 49.98 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-editor-experience/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

#### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -9.4 at 34.4 s; largest within 0.1 s -26.4 at 34.7 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 18.77–21.13 s, 25.77–28.43 s, 36.1–38.52 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (8.4–11.4 s, 18.8–21.2 s, 25.8–28.4 s, 36.1–38.5 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 98). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-editor-experience/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-editor-experience/f5/loop.json`.

#### Captions

English from the takes' word timings (`lib/captions.mjs`): 12 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

#### Blind test (6547)

Ten frames evenly spread ((i + 0.5) × length / 10, 960 px wide) in an anonymised folder, and the English captions with their times. A fresh general-purpose subagent (Claude Code `Agent` tool, no other context) per round; the prompt below is the whole of what it got (rounds case-q4 and case-m7 named the frames as a range or list with the same files; the rest is word for word).

**case-x2** (final render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-x2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t032s.jpg, frame08_t037s.jpg, frame09_t042s.jpg, frame10_t047s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 50 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Editors want to click into the page and type.
[0:03] Four skills let your coding agent set that up in TYPO3 version 14.
[0:11] Templates are prepared for the Visual Editor:
[0:14] click the headline, type, save.
[0:17] The record is updated.
[0:21] Content is prepared in a workspace,
[0:23] reviewed, and published on its launch date.
[0:28] Records appear as cards, compact rows or teasers,
[0:32] set in TSconfig, with nothing in the core patched.
[0:38] And the rich-text editor gets its own preset and plugins:
[0:42] here a button that inserts the time.
[0:45] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** A set of four open-source "skills" for AI coding agents (Claude Code, Codex, Cursor, Gemini). They set up content editing in TYPO3 version 14. The four areas covered are:
>    - templates that work with the Visual Editor, so editors can edit on the page itself;
>    - workspaces, where content waits for review before it is published;
>    - how records look in the Records module (cards, compact rows or teasers), set in TSconfig;
>    - presets and plugins for the rich-text editor (CKEditor).
>
> 2. **Who is it for?** TYPO3 integrators, meaning the people who build and configure TYPO3 sites for editors. The title card says so directly ("For integrators who set up editing in TYPO3 v14"). The people who benefit in the end are the editors.
>
> 3. **What does one get from it?** You ask your coding agent in plain words, and it makes the setup changes in TYPO3 for you. Editors can then:
>    - click a headline on the page, type and save, and the database record really changes;
>    - prepare content in a workspace, have it reviewed and publish it later;
>    - see records as cards or teasers instead of a plain table, without changes to the TYPO3 core;
>    - use a custom rich-text editor setup with their own buttons, such as one that inserts a timestamp.
>
>    The skills are free to clone and improve.
>
> 4. **Things I could not read, could not understand, or that did not make sense:**
>    - **t002s:** The background is blurred on purpose. That is fine, but the first real look at the product only comes at t007s.
>    - **t007s:**
>      - The site is called "Film run". Later frames say "scratch TYPO3 14.3.12", so it is unclear whether these are the same installation.
>      - The headline already says "Editors type right on the page". No typing or saving can be seen in this still. "Save 1 change" shows that an edit is pending.
>      - The bar text "to enable autosave, switch to a workspace" is cut off at the start.
>    - **t012s:**
>      - A non-expert would not understand this TypoScript and Fluid diff (PAGEVIEW, dataProcessing, f:render.contentArea).
>      - Lines are left out ("…"), and the line "\ No newline at end of file" is just noise.
>      - The caption speaks of preparing templates for the Visual Editor, but nothing on screen explains how this code does that.
>    - **t017s:**
>      - The SQL command is cut off at the end ("…; SELEC").
>      - The table rows wrap onto two lines, so the columns no longer line up.
>      - The second result table has no name, so I cannot tell what it lists. It looks like a change history.
>      - "t3ver_wsid 0" means nothing to a viewer.
>      - The top label changes from a skill name ("typo3-visual-editor") to "Claude Code · scratch TYPO3 14.3.12".
>    - **t022s:**
>      - The workspace module is cropped on the left: the first dropdown, "…workspace:" and "…ne/" are cut off.
>      - No launch date or scheduled publish time is visible. I only see "Ready to publish" and a "Last changed" time. The caption says the content is published on its launch date, but this frame does not show that.
>      - The flag icon next to "All languages" is unclear.
>    - **t027s:** Almost an empty black screen with a half-typed request ("The Records mod"). There is nothing to see.
>    - **t032s:**
>      - The request "The Records module is a plain table." is a statement, not a request, so it is unclear what the agent was asked to do.
>      - Only the teaser view is shown, not the cards or compact rows the caption mentions.
>      - Nothing on screen shows TSconfig, or that the core was not patched.
>      - "By column" appears twice in the filter control.
>      - The list says "News (23)", but the item shown is "#24".
>    - **t037s:** Again an almost empty screen with a half-typed request ("Add a timest").
>    - **t042s:**
>      - Only the YAML configuration is shown. The button itself never appears in an editor, so I do not see the result the caption describes.
>      - The module path is split across two lines ("@film/film-" / "site/…").
>      - Part of the toolbar list is left out ("…").
>    - **t047s:**
>      - The clone address is cut off at "git clone ht", so I do not know where to get the skills.
>      - No repository name, link or skill list is shown anywhere in the video.
>      - The video says "four skills", but only two skill names appear on screen ("typo3-visual-editor" and "typo3-workspaces"). The Records and rich-text parts are not labelled with a skill name.
>
> All ten frames were present. I opened no other files.

**Grade: pass.** Product (four open-source skills that set up content editing in TYPO3 v14), audience (integrators, for their editors) and benefit (type on the page and the record changes; workspace with review and later publishing; records as cards or teasers without core patches; a rich-text preset with its own button) named correctly and concretely.

#### What was changed

Nothing.

#### Still weak

The evenly spread frame of beat 5 (42 s) caught the preset YAML, not the toolbar picture that opens the beat; the frame of beat 4 caught the teaser view only. The tester missed the launch date in the Publish module (the module shows "Ready to publish"; the date is in the transcript that follows).

#### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## skills-security-operations

Rendered with `render-films.mjs --remake --film=skills-security-operations` from the takes in `~/.cache/lab-films/audio/remake/skills-security-operations/` and `audio/remake/skills-security-operations/narration.json`. File `skills-security-operations-92a63ccb.mp4` (4,217,009 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-security-operations/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let administrators have a coding agent harden an installation, audit editor rights, plan Scheduler jobs and score the project against a standard.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 55.00 s, 1650 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 5 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 54.48 s (word timings), film ends at 55.00 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-security-operations/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

#### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -11.5 at 32.93 s; largest within 0.1 s -30.3 at 32.97 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 21.77–23.87 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (8.7–11.3 s, 21.8–23.9 s, 32.3–35.0 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 113). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-security-operations/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-security-operations/f5/loop.json`.

#### Captions

English from the takes' word timings (`lib/captions.mjs`): 13 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

#### Blind test (6547)

Ten frames evenly spread ((i + 0.5) × length / 10, 960 px wide) in an anonymised folder, and the English captions with their times. A fresh general-purpose subagent (Claude Code `Agent` tool, no other context) per round; the prompt below is the whole of what it got (rounds case-q4 and case-m7 named the frames as a range or list with the same files; the rest is word for word).

**case-s9** (final render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-s9/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t019s.jpg, frame05_t024s.jpg, frame06_t030s.jpg, frame07_t035s.jpg, frame08_t041s.jpg, frame09_t046s.jpg, frame10_t052s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 55 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Editors with exactly the rights they need,
[0:02] on an installation that is hardened and runs the right jobs:
[0:06] four skills for operators.
[0:11] The agent hardens TYPO3 version 14:
[0:14] trusted hosts, two-factor sign-in,
[0:17] a content security policy, queries with bound values.
[0:23] It audits editor groups and rights.
[0:26] Our own lab fails: three groups, no leaves, 56 findings.
[0:34] It finds Scheduler jobs that are missing, late or ungrouped:
[0:38] in our lab, eight late and seven without a group.
[0:43] And it scores the project against a gold standard:
[0:46] our DDEV lab reaches forty percent.
[0:50] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> ## What the video shows (case s9)
>
> I opened all ten frames in order; none were missing.
>
> **1. What is the product?**
> Four open-source "skills" for an AI coding agent (Claude Code; a faded title card at 2s also seems to list Codex, Cursor and Gemini). They cover operating TYPO3 v14 sites. Three skill names appear on screen: typo3-backend-rights, typo3-scheduler-jobs and typo3-site-conformance. The fourth skill hardens the installation, and its name is never shown.
>
> **2. Who is it for?**
> Administrators and operators of TYPO3 v14 installations. It is not for editors or frontend developers.
>
> **3. What does one get from it?**
> You ask the agent in plain language, and it runs real checks and reports back:
> - **Hardening:** it checks trusted hosts, forced SSL in the backend, required two-factor sign-in and an enforced content security policy. It then proves the results live, for example a fake Host header gets a 500 error.
> - **Editor rights:** it audits editor groups. The lab has 3 groups and 56 findings (48 errors, 8 warnings), each traced to a specific rule.
> - **Scheduler:** it audits scheduled jobs. The lab has 8 late, 7 without a group, 13 sites without a Solr worker and 3 missing baseline tasks.
> - **Score:** it rates the project section by section against a reference standard. The overall figure, per the caption, is 40%.
>
> The audits run read-only, so you get a factual list of problems in your own setup.
>
> **4. What I could not read or understand:**
> - **2s:** Two images are laid over each other. A faded title card ("Security and operations / For administrators and operators of TYPO3 v14 installations / Claude Code · Codex · Cursor · Gemini") sits under the audit table, so both are hard to read.
> - **8s:** The caption says "four skills for operators", but the screen shows only the editor-group audit, not the four skills. The right-hand list of finding codes is internal jargon to me ("empty-explicit-ctype-allow-list", "used-editorial-ctypes-not-allowed 578", and others), and several rows have no number.
> - **8s and 24s:** "LEAVES 0 of 4" and the caption's "no leaves" are not explained. I also don't know what the groups "Flue Agents (sandboxed)" and "Vault provisioning" are.
> - **13s and 19s:**
>   - The caption says the agent hardens the site, but the screen says "0 of 13 checks need a fix". It looks already hardened, so I see no hardening being done.
>   - The header says "scratch TYPO3 14.3.12", while the other scenes say "the lab". It is unclear whether this is the same installation.
>   - The caption mentions "queries with bound values", but nothing on screen shows it.
>   - The highlight box partly covers a command line, and the small grey command text is hard to read.
>   - The CSP line is cut off ("style-src-attr '").
>   - Whether "HTTP 500" is a good result is not obvious.
> - **24s:** The big "3 groups · 56 findings" banner is cut off at the bottom. That 56 = 48 errors + 8 warnings has to be worked out.
> - **35s:** The bottom line is cut off ("3 baseline tasks missing" is half hidden). The "13 Sites without a Solr worker" finding is not in the caption. Faint strips on the left edge are unclear.
> - **41s:** The highlight box covers part of the second jq command. Entry "11" breaks onto its own line, away from its task name.
> - **46s:**
>   - The 40% overall score and the "gold standard" from the caption are not visible. The table is cut off after CONTAINER.
>   - The section abbreviations (DOC, DEPLOY, SEC, CI, STRUCT, CONTAINER) are not explained.
>   - The caption says "DDEV lab", the screen says "the lab".
> - **52s:** The closing caption says "Clone the skills", but the screen is an empty terminal with only a "$" prompt. No repository name or address is shown, so I would not know where to get the skills.

**Grade: pass.** Product (four open-source skills for operating TYPO3 v14), audience (administrators and operators, explicitly not editors) and benefit (hardening with live proof, the rights audit with 3 groups and 56 findings, late and ungrouped Scheduler jobs, a score per section) named correctly and concretely.

#### What was changed

Nothing.

#### Still weak

Beat 2 shows the state after hardening ("0 of 13 checks need a fix"), so the tester saw no hardening being done; the "before" (6 of 13) is not among the two pictures (F3 cut it to two). Beat 5's 40 % is in its second picture, after the frame the tester saw.

#### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## skills-search-seo-agents: where it stands

The reseed marker never appeared while this worker ran (checked last at 16:48), so nothing was captured from the
lab and the film was not finished. It stays as F3 left it: three pending pictures (beat 2: the lab blog in two
languages with its language switch, and the canonical and hreflang lines by a plain read-only `curl`; beat 4: the
lab's search page with a query that misses a new page). `--review --skip-unanswered` builds with 0 failing
checks (47.1 s without beat 2); `verify-film-lines.mjs`: 519 lines, 0 problems.

Takes: the cache has six takes for this film (`voice-01` … `voice-06`, Whisper-checked by the planning thread),
one for each line of the current specification, so I found no line without a take. Whether each take matches its
line can only be read from a full build (`timeline()` matches takes by position, and `--skip-unanswered` drops
beat 2, so the review cut reports 1 of 5 lines "measured"; the takes shift by one). If the brief's "three voice
lines still missing" means lines to be rewritten for the new lab pictures, those are the lines of beats 2 and 4 and
possibly the opening (if the lab blog article opens the film); their text is the planning thread's call.

To finish it after the reseed: capture the two pictures (`capture-frontend.mjs` named captures, English UI, text
≥ 24 px), run the `curl` for canonical and hreflang against the lab read-only and store its transcript, replace the
`pending` parts, keep `verify-film-lines.mjs` at 0, render with `--remake --film=skills-search-seo-agents` (all
takes are there), then the steps of this report.

## Takes to record again

None. No line of the five finished films has a wrong word, a cut-off end or a text that had to change.

## Left for the planning thread

1. `skills-design-system`: the dark-mode switch in the preset clip is a brightness step of −135 within one frame
   (the audit's threshold is 60). It is the event the voice names and was accepted before; decide whether it
   stays.
2. `skills-design-system` beat 2: confirmed by the blind test, the "12" of the entity count reads as twelve raw
   colours without the voice (F3's weakest beat). A picture-only fix would need a different scan output on screen.
3. Weak spots the blind testers named that the specifications cannot fix without new material: German checklist
   and statement under an English voice (accessibility), "0 of 13" after hardening with no "before"
   (security-operations, F3 cut the before terminal), "[WARNING] … Updates: 3" in the reference-index check
   (content-modelling). Every tester also noted that the evenly spread frames catch the ask while it types, and
   the close before the address appears; the last frame has the address.
4. Seeding: all five are ready for `sitepackage:films:seed` after the reseed; `film.json` has `captionTracks` for
   en, de, zh, hu.
5. `skills-search-seo-agents`: as above.
6. The other worker renders with the same scripts: the caption change (several cues per line, `cueLines`) applies
   to its films too, and their cue texts need entries in the memories before `translate-film-captions.mjs` runs.

# Part 2: the second group of six skill films

Written 2026-12-05, evening, by the same worker (F5). Same rules: nothing committed, seeded or pushed; no paid
call, no outside request; the lab not touched. The first group's films were not touched in this part (their
assembly worker is changing them).

**No shared pipeline file was changed in this part.** `node --test Tests/JavaScript/`: 39 tests, 39 pass.

## Result

| Film | Length | Loudness | True peak | Checks | Review loop | Blind test with captions | Pictures only (beats read of 4) | Takes |
|---|---|---|---|---|---|---|---|---|
| skills-code-migration | 57.4 s | −16.1 LUFS | −1.8 dBTP | 0 failing | pass | pass | pass, 3 (beat 4 not) | none |
| skills-proven-site-upgrade | 52.2 s | −16.1 | −1.7 | 0 failing | pass | pass | pass, 4; footer read as before/after after the fix | none |
| skills-upgrade-planning | 50.8 s | −16.1 | −2.0 | 0 failing | pass | pass | pass, 4 after the fix (3 before) | none |
| skills-release-open-source | 49.1 s | −16.1 | −1.9 | 0 failing | pass | pass | pass, 4 | none |
| skills-testing-quality | 46.5 s | −16.1 | −1.9 | 0 failing | pass | pass | pass, 4 | none |
| skills-v14-development | 49.2 s | −16.1 | −1.9 | 0 failing | pass | pass | pass, 4 after the fix (3 before) | none |

All six were rendered with every take (6 of 6 lines measured), the specification's music bed (`focus`, the factory
default; none of the six names a bed) and the current pipeline; one pass each to the loudness target. Largest
brightness step within 0.1 s in any of them: 48 of 255 (testing, a report arriving); no dead beat; no silence at
the end. `verify-film-lines.mjs`: 0 problems for all six (50, 62, 36, 47, 36, 59 lines). Captions: 11 to 13 cues a
film, four tracks each, at most two lines of 42 columns, shortest cue 1.9 s, identical times in all languages.
Translation memories: 65 new cue texts and 18 film texts (titles, headers, descriptions, alt texts) in each of
`de.json`, `zh.json`, `hu.json`; three cue texts were already there.

## Music takes (point 3)

`~/.cache/lab-films/music/focus.mp3` is byte-identical to `takes/focus-1.mp3` (and `calm.mp3` to `calm-1.mp3`), so
the films are rendered with `focus-1`. Each film's takes and picture were mixed again through `lib/sound.mjs` with
`takes/focus-2.mp3` into scratch files (and with `focus-1` for the other five as a cross-check):

| Film | focus-1 | focus-2 |
|---|---|---|
| code-migration | −16.1 LUFS, −1.8 dBTP | −16.2, −1.9 |
| proven-site-upgrade | −16.1, −1.7 | −16.2, −1.8 |
| upgrade-planning | −16.1, −2.0 (render) | −16.1, −1.9 |
| release-open-source | −16.1, −1.9 | −16.1, −1.9 |
| testing-quality | −16.1, −1.9 | −16.1, −1.9 |
| v14-development | −16.1, −1.9 | −16.1, −1.9 |

Every mix: one pass, no silence at the end, no sound problem. A swap of the take needs a render of the film,
nothing else.

## The stricter test: pictures only (point 1)

A second fresh subagent got the same ten frames without captions and said, per frame, what it shows and what has
happened. A beat counts when its frame(s) are read correctly. All six reach half; three failed one beat on the first
render, and the specification fixed two of them:

| Film | Beat that failed | Why | Fixed by | After |
|---|---|---|---|---|
| upgrade-planning | 3, the project on the new LTS | the upgraded page showed its own demo note "Version 13.4.40" | the crop ends above the note | read |
| v14-development | 4, a Web Component | two module pictures, no sign of a component | the run's Lit element as a terminal between them | read |
| code-migration | 4, Fractor | the required fields' red markers read as errors | a highlight on the first required field | not read: the sampled frame falls in the picture's fade-in; the beat still fails without the voice |

## proven-site-upgrade, the verdict and the footer (point 2)

- **The verdict**: at "three hundred and sixty screenshots, nothing unexplained" the picture is `t3u compare-all`
  of loop 140 with "Visual: 0/360 identical, 0 different, 360 declared, 0 error(s)", "Loop gate: green" and the
  summary line highlighted, its result lines at 30 px or more; it is fully in from about 40.7 s and the voice says
  "three" at 41.0 s (checked on frames of the encoded film at 40.0, 40.6, 41.0 and 41.5 s).
- **The footer**: both first testers (with and without captions) said they could not tell which side was before
  and which after. The pair now carries a band naming each half ("Before · TYPO3 13.4.40 (Baseline A)", "After ·
  TYPO3 14.3.12"), drawn above the harness's captures by `footage/skills-proven-site-upgrade/capture/footer-pair-labelled.py`
  (the captures themselves are pasted unchanged). A new pictures-only tester read the pair as before and after.
  This is the only drawn element in either group's footage; the planning thread may prefer the window title alone.
- Two testers read "0/360 identical … 360 declared" next to "proof identical" as a contradiction; "declared"
  (an explained, accepted difference) is the harness's word and is not explained on screen.

## Changes to film specifications (all in this group's own files)

- `skills-code-migration.mjs`: beat 4, `highlight` on the plugin form's first required field.
- `skills-proven-site-upgrade.mjs`: beat 5, the labelled footer pair (`shots/footer-before-after-labelled.png`,
  `textPx: 36`) instead of `shots/footer-before-after.png`; new `capture/footer-pair-labelled.py`.
- `skills-upgrade-planning.mjs`: beat 3, crop `[0, 0.3, 1, 0.28]` instead of `[0, 0.39, 1, 0.38]`.
- `skills-v14-development.mjs`: beat 4, the Lit element from `raw/code/page-filter.js` as the second picture.

No voice line or ask changed; no length changed.

## Takes to record again

None.

## Left for the planning thread

1. The labelled footer pair (drawn band) in proven-site-upgrade: keep, or go back to the window title.
2. code-migration: the opening's red "No feed found" notice reads as a failure to a captioned tester, and beat 4
   does not read without the voice. A page module with a feed needs an Instagram account; a closer capture of the
   form with a required field left empty and the save refused would show "required" by itself.
3. "declared" in the proof verdict is the harness's term; the voice explains it ("nothing unexplained"), the screen
   does not.
4. Seeding: all six are ready for `sitepackage:films:seed`; the first group's films come back to this worker after
   their assembly worker is done.
5. Every tester noticed that the evenly spread frames catch the next ask while it types and the close before the
   address is complete; the last frame of every film has the address.

## skills-code-migration

Rendered with `render-films.mjs --remake --film=skills-code-migration` from the takes in `~/.cache/lab-films/audio/remake/skills-code-migration/`. File `skills-code-migration-a9b6e144.mp4` (4,156,509 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-code-migration/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let extension developers and agencies have a coding agent migrate an extension written for TYPO3 13 to 14.3 in steps they can review: the Extension Scanner, Rector, Fractor, and by hand what no tool does.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 57.41 s, 1722 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.7 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 56.89 s (word timings), film 57.41 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-code-migration/checks.json`) | |
| decode | 0 errors | |

#### Review loop (6721)

- Brightness: largest step between consecutive frames -13.6 at 53.9 s; within 0.1 s -35.3 at 53.93 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (8.7–11.4 s, 18.7–21.6 s, 29.7–32.0 s, 39.4–41.9 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 108); last frame: the clone line and the address (mean luma 22). `reviews/skills-code-migration/f5/first-frame.png`, `last-frame.png`, `loop.json`.

#### Captions

13 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

#### Blind test with captions (6547)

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

#### Pictures only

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

#### What was changed

Beat 4: a highlight on the first required field of the plugin form (`highlight: [0.25, 0.408, 0.452, 0.058]` on `shots-hd/r3-edit-plugin-tall.png`), so the red markers read as "required" once the picture is in. It did not change the pictures-only result: the tester's frame falls in the fade-in. Nothing else.

#### Still weak

The opening is the migrated plugin in the page module, with the extension's own red notice "No feed found in database …" (the scratch site has no Instagram account): the captioned tester read it "more like a failure than proof". There is no other picture of the plugin running; a page module with an imported feed would need an Instagram account. Beat 4's form: its fields are empty with the extension's placeholder values, flagged as required; a pictures-only viewer cannot tell that from an error.

#### Takes

None to record again.

## skills-proven-site-upgrade

Rendered with `render-films.mjs --remake --film=skills-proven-site-upgrade` from the takes in `~/.cache/lab-films/audio/remake/skills-proven-site-upgrade/`. File `skills-proven-site-upgrade-1f9668dc.mp4` (4,012,258 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-proven-site-upgrade/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let agencies have a coding agent upgrade a v12 or v13 site to 14.3 in DDEV and prove, against a sealed baseline, that visitors see no difference that nobody accepted.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 52.17 s, 1565 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 5.5 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.7 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 51.66 s (word timings), film 52.17 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-proven-site-upgrade/checks.json`) | |
| decode | 0 errors | |

#### Review loop (6721)

- Brightness: largest step between consecutive frames -3.4 at 8.43 s; within 0.1 s -9 at 8.43 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (7.5–10.3 s, 17.8–20.4 s, 25.9–28.3 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 60); last frame: the clone line and the address (mean luma 22). `reviews/skills-proven-site-upgrade/f5/first-frame.png`, `last-frame.png`, `loop.json`.

#### Captions

12 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

#### Blind test with captions (6547)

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

#### Pictures only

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

#### What was changed

Beat 5, the footer pair: the same picture (F4's `shots/footer-before-after.png`, the harness's captures, pixels unchanged) with a 76 px band above it that names each half, "Before · TYPO3 13.4.40 (Baseline A)" and "After · TYPO3 14.3.12" (`capture/footer-pair-labelled.py`, new: draws only the band; `shots/footer-before-after-labelled.png`, 1776 × 936; `textPx: 36`). Both captioned and pictures-only testers had failed to tell the sides apart. The verdict (point 2 of the brief): `t3u compare-all` with "Visual: 0/360 identical, 0 different, 360 declared, 0 error(s)", "Loop gate: green" and the summary line highlighted, set at 30 px or more, on screen and fully in from about 40.7 s; the voice says "three hundred and sixty" at 41.0 s (the word timing). Unchanged.

#### Still weak

Two testers read "0/360 identical … 360 declared" next to "proof identical" as a contradiction: "declared" (an accepted, explained difference) is the harness's term and is not explained on screen; the voice says "nothing unexplained". Beat 4's two terminals look alike (28 s and 33 s). The labels on the footer pair are drawn by F5 (a caption band, not part of the captures): the planning thread may prefer the window title alone.

#### Takes

None to record again.

## skills-upgrade-planning

Rendered with `render-films.mjs --remake --film=skills-upgrade-planning` from the takes in `~/.cache/lab-films/audio/remake/skills-upgrade-planning/`. File `skills-upgrade-planning-408a0891.mp4` (3,913,607 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-upgrade-planning/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let agencies have a coding agent estimate an LTS upgrade per extension, move the project to the new LTS, run every migration step behind a rollback point and review a run that stopped halfway.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 50.84 s, 1525 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.3 LU | −16 ± 0.5 |
| true peak (encoded file) | -2 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 50.26 s (word timings), film 50.84 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-upgrade-planning/checks.json`) | |
| decode | 0 errors | |

#### Review loop (6721)

- Brightness: largest step between consecutive frames -8.9 at 35.23 s; within 0.1 s -25.4 at 35.23 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (9.0–11.4 s, 19.5–21.9 s, 30.1–32.4 s, 37.5–39.5 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 56); last frame: the clone line and the address (mean luma 22). `reviews/skills-upgrade-planning/f5/first-frame.png`, `last-frame.png`, `loop.json`.

#### Captions

12 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

#### Blind test with captions (6547)

**case-u6**, a fresh general-purpose subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-u6/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t033s.jpg, frame08_t038s.jpg, frame09_t043s.jpg, frame10_t048s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 51 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] How long will the upgrade take, and what if a step goes wrong?
[0:04] Four skills give your coding agent a plan before it touches the code.
[0:11] It estimates the upgrade per extension,
[0:14] from the lock file and each package's constraints:
[0:17] here two and a half to nine hours.
[0:21] It moves the project itself to the new LTS:
[0:25] site configuration, TypoScript, stored content and database.
[0:32] Every step runs behind a rollback point,
[0:35] so a failed attempt costs minutes.
[0:39] And it reviews a run that stopped halfway:
[0:42] what was done, what is open, what went wrong.
[0:46] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> All ten frames were there and I opened each one.
>
> 1. **What is the product?**
> A set of four open-source "skills" that a coding agent can use to upgrade TYPO3 (a content management system) to a new long-term-support version, here 13.4 to 14.3. Three skills are named on screen:
>    - `typo3-upgrade-effort-model` estimates the hours.
>    - `typo3-project-upgrade` moves the project itself to the new version.
>    - `typo3-upgrade-migration` runs each step with a way to roll back.
>
>    A fourth part looks at an upgrade run that stopped halfway, but its name never appears.
>
> 2. **Who is it for?**
> Agencies that plan and run upgrades of their clients' TYPO3 sites to a new long-term-support version. They work with an AI coding agent: Claude Code, Codex, Cursor or Gemini.
>
> 3. **What does one get from it?**
>    - Before starting, an estimate per extension of category, risk and hours, with a total (here 2.5 to 9 hours).
>    - The site's own configuration moved to the new version: site settings, TypoScript, stored content and database.
>    - Every step runs with a git reset and a database snapshot behind it. A failed attempt is rolled back in seconds. The table shows five rolled-back attempts, each with a stated fix, and the sixth passes on 14.3.12.
>    - For a run that stopped, a read-only status showing what passed, what is pending and what is ready, plus the commit history.
>    - It is open source, so you can clone it and help improve it.
>
> 4. **What I could not read or understand, or what did not make sense:**
>    - **2s:** The opening title sits over a blurred, darkened website with a blurred cookie box. I could not tell what that site was until 7s.
>    - **7s:** A full TYPO3 demo homepage with a cookie banner. Nothing on it tells me what it has to do with upgrades. It looks like the "before" site, but nothing says so.
>    - **12s:** The estimate table is cut off on the right. The Category column shows only "Ca", "TY", "Pu" and "Pr", and the Risk and Hours columns are missing. "calibration 1.0; Phase 4 found no trigger, so no multiplier applies" means nothing to me. "none stable; 5.0.x-dev" is also unclear: does it mean that extension has no stable release for 14 yet?
>    - **17s:** Now the left side is cut off ("ion: category…", "ltiplier applies)"), so I can't match the hours to the extension names.
>    - **22s:** The top label says "The project on the new LTS", but the page shows "A note before the upgrade: Version 13.4.40, Introduction Package 4.7.0, Bootstrap Package 15". That is the old version, which contradicts the label. The cookie banner covers part of the page, and the small text is hard to read.
>    - **27s:** The caption lists site configuration, TypoScript, stored content and database. The screen shows only a small site-config change, and its header says "on 13.4", so it is a preparation step and not the move to the new version itself.
>    - **33s:** The table has no column headers, so I had to guess what each column means (step, problem, result, time, fix). Several terms are jargon: "composer require -W", "Mutagen", "typo3-console", "extension:setup", "type=0".
>    - **38s:** The text is very dim. The grey command lines (something like "git reset --hard 3568390" and "ddev snapshot restore …") are barely legible. I don't know what "rung14" means.
>    - **43s:**
>      - The label at the top names no skill, so the fourth skill stays unnamed.
>      - I don't know what "t3u graph-status" or the "_skills-f2" path are.
>      - The ready items ("backend-group-model-decision", "webmcp-inventory", "structured-data-inventory") are unexplained.
>      - "passed: 1, pending: 64" conflicts with 33s, where the upgrade had already passed. Does this run still have 64 open steps?
>    - **48s:** It shows only "$ git clone" with no address, so the video never says where to get the skills.

**Grade: pass.** Product (four skills to plan and run a TYPO3 LTS upgrade, three named on screen), audience (agencies upgrading client sites) and benefit (an estimate per extension, 2.5 to 9 h; the project moved; every step behind git reset and a database snapshot; the status of a stopped run) named correctly and concretely. It noticed the page in beat 3 says "Version 13.4.40" under the label "The project on the new LTS".

#### Pictures only

The same ten frames without captions, to another fresh subagent each round; a beat counts when the answer says what happened in it from its frame(s). Pass: at least half of the four beats.

**case-u6** (first render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-u6/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t033s.jpg, frame08_t038s.jpg, frame09_t043s.jpg, frame10_t048s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 51 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I read them in order. I opened no other files.
>
> **1. Frame by frame**
>
> - **2 s:** A title card over a dimmed website. It says "Upgrade planning", "For agencies who plan and run LTS upgrades of client sites", and lists "Claude Code · Codex · Cursor · Gemini". This is the opening; nothing has been done yet.
> - **7 s:** The website in full: the "TYPO3 CMS Introduction Package" home page, with a hero image, three boxes (Possibilities, Examples, Playground) and a cookie banner. This is the starting site before any upgrade. Nothing has been changed yet.
> - **12 s:** A question at the top reads "How long will the upgrade to 14 take?" with the label "typo3-upgrade-effort-model · A number per extension". A terminal runs `python3 scripts/estimate.py` on "film-upgrade-demo" (TYPO3 13.4.40 → 14.3). It lists the installed and target versions for 27 system extensions, bootstrap-package (15.0.4 → 16.0.1), cms-introduction (4.7.0, no stable target) and the project config. So far the inventory of what needs upgrading is done.
> - **17 s:** The same table scrolled right, showing category, risk and hours. Core is low risk at 0–0 h. Bootstrap package is low at 0–4 h. The introduction package is "stale" and medium risk at 2–4 h. Project ops is low at 0.5–1 h. Total: **2.5–9 h**. The question from 12 s now has an answer.
> - **22 s:** A new request reads "Move the project to the new LTS." with the label "typo3-project-upgrade · The project on the new LTS". It shows the site page scrolled down to a section titled "A note before the upgrade" with "Version 13.4.40, Introduction Package 4.7.0, Bootstrap Package 15." This records the starting state. From the picture I cannot tell whether the upgrade has happened yet.
> - **27 s:** `git show` of commit 5da04ee: "Site set bootstrap-package/full instead of the root template's static include (on 13.4)". The diff adds `dependencies: - bootstrap-package/full` to the site config. A preparatory change has been made and committed while the site is still on 13.4.
> - **33 s:** The request reads "Run the next migration step." with the label "typo3-upgrade-migration · Behind a rollback point". A table lists six attempts:
>   - Attempts 1–5 were all rolled back, after about 31–42 s each.
>   - The failures were a Composer refusal, a crash halfway through an update, a schema migration problem, a frontend 500 error, and "no page configured for type=0".
>   - Each row names a fix, for example "site set instead of the static include, on 13.4 first".
>   - Attempt 6 passed: "TYPO3 14.3.12, every check 200", in 29 s.
>
>   The upgrade to 14.3.12 has succeeded after five safe rollbacks.
> - **38 s:** The log of attempt 4 (rung14.sh). A check failed, so git was reset to 3568390 and the database snapshot was restored in 7 s. The highlighted line reads "attempt attempt4: rolled back after 41 s". This shows in detail how a failed attempt was undone cleanly.
> - **43 s:** The question "Where did this run stop?" (labelled read-only). `t3u graph-status` shows "passed: 1, pending: 64, ready: 7". `git log` shows the commit sequence:
>   - a16615e: the starting site on 13.4.40
>   - 3568390: the contact form definition moved
>   - 5da04ee: the site set
>   - 072e6ea: "rung-14: TYPO3 14.3, Bootstrap Package 16, without the Introduction Package"
>
>   The upgrade step is committed. Only one item in the wider upgrade graph has passed and many remain pending, so the overall programme is not finished.
> - **48 s:** A black screen with `$ git clone ` and a blinking cursor. This looks like the closing call to action (clone the repository and try it). No repository address is visible yet, so I cannot tell what is being cloned.
>
> **2. The video as a whole**
>
> The video presents an AI-assisted workflow for agencies that upgrade TYPO3 client sites between LTS versions. It takes a demo site from TYPO3 13.4 to 14.3: first it estimates the effort per extension (2.5–9 hours in total), then it makes preparatory changes on 13.4. It then runs the migration behind rollback points, where five failed attempts were each rolled back automatically and the sixth passed with every check returning 200. It ends by showing where the run stopped in the overall upgrade plan, with a `git clone` prompt as the invitation to try it.

| beat | read from the pictures |
|---|---|
| 2 Estimate | yes: "Total: 2.5–9 h. The question from 12 s now has an answer" |
| 3 The project moves | no: the page shows "A note before the upgrade: Version 13.4.40" ("I cannot tell whether the upgrade has happened yet"); the site-set commit reads as preparation |
| 4 Rollback | yes: "The upgrade to 14.3.12 has succeeded after five safe rollbacks" |
| 5 Where it stopped | yes |

**Result: 3 of 4.**

**case-u9** (after the crop above the page's version note). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-u9/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t033s.jpg, frame08_t038s.jpg, frame09_t043s.jpg, frame10_t048s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 51 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there, and I read them in order.
>
> **1. Frame by frame**
>
> - **2 s:** A title card over a dimmed website. It reads "Upgrade planning: for agencies who plan and run LTS upgrades of client sites", followed by "Claude Code · Codex · Cursor · Gemini". Nothing has been done yet; this is the opening.
> - **7 s:** The same website, now shown clearly. It is the TYPO3 CMS Introduction Package start page, with a hero line, Possibilities / Examples / Playground tiles and a cookie banner. This is the starting state of the client site. From this frame alone I cannot tell its version; frame 3 shows 13.4.40.
> - **12 s:** A question in the top band asks "How long will the upgrade to 14 take?" and is labelled "typo3-upgrade-effort-model · A number per extension". Running `python3 scripts/estimate.py` gives one row per extension, covering TYPO3 13.4.40 → 14.3. The rows are 27 system extensions, bk2k/bootstrap-package 15.0.4 → 16.0.1, typo3/cms-introduction 4.7.0 (no stable version for the target) and the project config. Phases 1 to 6 have run, and the estimate exists.
> - **17 s:** The same table, scrolled right to show category, risk and hours. Core is low risk at 0 h. Bootstrap Package is low risk at 0–4 h. The Introduction Package is medium risk at 2–4 h because it is stale. Project ops are low risk at 0.5–1 h. The total is 2.5–9 h with no multiplier. The answer here is an effort range of 2.5 to 9 hours.
> - **22 s:** A new request, "Move the project to the new LTS", labelled "typo3-project-upgrade · The project on the new LTS". It shows the same site, now with a section titled "Deliver business value, upgraded with proof". The site apparently renders after the upgrade. The frame itself does not show a version number.
> - **27 s:** A `git show` of commit 5da04ee, "Site set bootstrap-package/full instead of the root template's static include (on 13.4)". It adds `dependencies: - bootstrap-package/full` to the site config.yaml. A preparatory fix was committed while the site was still on 13.4.
> - **33 s:** "Run the next migration step", labelled "typo3-upgrade-migration · Behind a rollback point". A table lists six attempts:
>   - Attempts 1 to 5 were each rolled back after 31 to 42 s. The failures were composer require refusing, a composer crash, extension:setup ordering, a frontend 500, and "No page configured for type=0".
>   - Each failed attempt shows a remedy.
>   - Attempt 6, "TYPO3 14.3.12, every check 200", passed in 29 s.
>
>   The upgrade to 14.3.12 succeeded on the sixth try, and every failure was undone safely.
> - **38 s:** The log of attempt 4 (rung14.sh). A check failed, so git was reset to 3568390, the database snapshot "rung14-attempt4-pre" was restored in 7 s, and the result was "rolled back after 41 s". This is evidence that a rollback actually worked.
> - **43 s:** "Where did this run stop?" The `t3v graph-status` output shows the upgrade graph as active, with 1 passed, 64 pending and 7 ready, listing the ready tasks. The `git log --oneline` shows this history:
>   1. a16615e: 13.4.40 with Intro Package 4.7.0
>   2. 3568390: contact form moved
>   3. 5da04ee: site set
>   4. 072e6ea: rung-14, TYPO3 14.3 with Bootstrap Package 16 and without the Introduction Package
>
>   The state is recorded read-only. One step has passed and many remain.
> - **48 s:** A black screen with `$ git clone ▌`. This is a closing call to action. Nothing is achieved; I cannot tell what is being cloned because the address is not shown.
>
> **2. Overall**
>
> The video demonstrates agent skills for planning and running a TYPO3 LTS upgrade on a demo Introduction Package site. First an effort model estimates 2.5–9 hours per extension. Then the project is moved from 13.4 to 14.3, with each failed migration attempt rolled back automatically (git reset plus database snapshot) until the sixth attempt passes. It ends by showing where the run stands (1 of many graph steps passed, with the commit history) and a "git clone" prompt inviting viewers to try it.

| beat | read from the pictures |
|---|---|
| 2 Estimate | yes |
| 3 The project moves | yes: "The site apparently renders after the upgrade" (no version shown, the window title says 14.3.12) |
| 4 Rollback | yes |
| 5 Where it stopped | yes |

**Result: 4 of 4.**

#### What was changed

Beat 3, first picture: the crop of `shots/home-desktop-14.3.12.png` moved from `[0, 0.39, 1, 0.38]` to `[0, 0.3, 1, 0.28]` (text size unchanged, `textPx: 28` on "Deliver business value, upgraded with proof"): it now ends above the demo content's own note "A note before the upgrade: Version 13.4.40 …", which the upgrade does not change and which made the upgraded page read as 13.4.

#### Still weak

The estimate table is shown in two crops; the captioned tester could not match hours to extensions across them. Beat 5's "passed: 1, pending: 64" reads as unfinished next to beat 4's success (it is the wider graph).

#### Takes

None to record again.

## skills-release-open-source

Rendered with `render-films.mjs --remake --film=skills-release-open-source` from the takes in `~/.cache/lab-films/audio/remake/skills-release-open-source/`. File `skills-release-open-source-c028e3e6.mp4` (3,954,195 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-release-open-source/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let extension authors have a coding agent prepare a first release, documentation that renders on docs.typo3.org, a Core patch and a supply-chain check.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 49.14 s, 1474 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.6 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 48.59 s (word timings), film 49.14 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-release-open-source/checks.json`) | |
| decode | 0 errors | |

#### Review loop (6721)

- Brightness: largest step between consecutive frames -9.1 at 26 s; within 0.1 s -26.7 at 26 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (9.3–11.7 s, 19.1–21.3 s, 29.2–31.7 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 111); last frame: the clone line and the address (mean luma 22). `reviews/skills-release-open-source/f5/first-frame.png`, `last-frame.png`, `loop.json`.

#### Captions

13 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

#### Blind test with captions (6547)

**case-e4**, a fresh general-purpose subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-e4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t031s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Shipping an extension takes more than code.
[0:03] Four skills let your coding agent prepare the release,
[0:06] the documentation and the supply chain.
[0:11] It prepares the first release:
[0:13] version strings, labels, the checks before the tag,
[0:17] and what still blocks it.
[0:21] It writes documentation that renders on docs.typo3.org,
[0:25] and generates guides.xml instead of typing it.
[0:31] It knows the way into the TYPO3 Core:
[0:34] failing test, patch, Change-Id.
[0:39] And it checks the supply chain:
[0:41] pinned actions, build provenance, quality gates.
[0:44] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> All ten frames were there, and I opened each one in order.
>
> **1. What is the product?**
> It's a set of four open-source "skills" for AI coding agents. The opening frame names Claude Code, Codex, Cursor and Gemini as the agents. The skills cover the work around a TYPO3 extension beyond writing the code:
> - **typo3-initial-release** prepares the first public release.
> - **typo3-docs** writes documentation that builds on docs.typo3.org.
> - **typo3-core-contributions** prepares a bugfix patch for the TYPO3 Core.
> - **enterprise-readiness** checks whether the build and supply chain are safe.
>
> The video demonstrates them on one example extension, "Powermail Studio" 0.1.0.
>
> **2. Who is it for?**
> TYPO3 extension authors who publish on TER, Packagist and docs.typo3.org, and who use an AI coding agent.
>
> **3. What does one get from it?**
> - **Release:** the agent checks that the version strings are consistent across composer.json and the CHANGELOG. It also finds labels that have no German translation (12 in de.messages.xlf) before you tag.
> - **Documentation:** proper TYPO3 documentation (extension key, package, version, licence, site settings). It also writes the guides.xml file for you instead of you typing it by hand.
> - **Core contribution:** a test that fails before the fix and passes after it (2 failures, then "OK (11 tests, 22 assertions)"). It also produces a prepared patch with subject, "Releases" line and Change-Id, which is not sent.
> - **Supply chain:** a before-and-after table of controls, with fixes applied: from 0 to 11 of 14 controls. Examples are a LICENSE file, SECURITY.md, a CI workflow, least-privilege permissions, actions pinned to a full SHA, Harden-Runner and Dependabot.
> - **Ending:** a call to clone the skills and help improve them.
>
> **4. Unclear or unreadable items**
> - **2s:** the background page is deliberately blurred and can't be read. That seems fine for an opening frame.
> - **12s / 17s:**
>   - The shell commands (grep, the for-loop over the .xlf files) are small grey text and hard to read.
>   - The highlighted "12 English unit ids without German" is never clearly labelled as a blocker. The caption says "what still blocks it", but the screen doesn't confirm it.
>   - The top-right label changes between the two frames, from "typo3-initial-release · The checks before the tag" to "Claude Code · Powermail Studio 0.1.0 · the checks before the tag". This is slightly inconsistent.
> - **22s:**
>   - The description's last line is cut off at the bottom.
>   - "Jev routing (webcon_jev)" means nothing to me.
> - **27s:** the guides.xml lines wrap awkwardly, for example "Typo3DocsThem / eExtension" and "powermail- / studio", which makes them harder to read.
> - **31s:**
>   - The test paths are cut off ("...MethodArgumentReq").
>   - Lines with only "~" and "…" stand for omitted output and aren't explained.
>   - The fix itself isn't shown between "FAILURES!" and "OK", so you have to take the "patch" step on trust.
> - **36s:**
>   - "Resolves: #<forge issue, not filed>" is a placeholder, which looks unfinished.
>   - "not sent" in the header is ambiguous: I can't tell whether that's a limitation or deliberate.
>   - It's not obvious why an extension author would be fixing the Core.
> - **41s:**
>   - The table's last row is cut off.
>   - "ci.yml (not run: no repository)" is marked "done" although it never ran, which is contradictory.
>   - Several "Before" cells show "-" rather than a status, yet the header says "0 before".
>   - The skill name "enterprise-readiness" doesn't match the TYPO3 naming of the other three.
> - **46s:** the frame ends at "git clone htt", so no repository address or project name is visible. A viewer doesn't learn where to get the skills.
> - **General:** the captions say "four skills", but the four names are never shown together on screen. You only see them one at a time in the top-right label, and the supply-chain skill's name appears only in the 41s frame.

**Grade: pass.** Product (four skills around shipping a TYPO3 extension, all four named), audience (extension authors who publish on TER, Packagist and docs.typo3.org) and benefit (release checks with 12 missing German labels, rendered docs with a generated guides.xml, a failing-then-passing Core test and a prepared patch, supply-chain controls 0 → 11 of 14) named correctly and concretely.

#### Pictures only

The same ten frames without captions, to another fresh subagent each round; a beat counts when the answer says what happened in it from its frame(s). Pass: at least half of the four beats.

**case-e4** (final render). Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-e4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t031s.jpg, frame08_t036s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one in order.
>
> **1. Frame by frame**
>
> - **2 s:** A title card over a blurred documentation page. It reads "Release and open source", then "For extension authors who publish on TER, Packagist and docs.typo3.org", then "Claude Code · Codex · Cursor · Gemini". This is the opening, so nothing has been done yet. It names the topic and who it is for.
> - **7 s:** The background is now sharp. It is a TYPO3 documentation page ("Documentation", "All documentation", "Search") for **Powermail Studio**, on its "Site settings" page. The page lists settings such as `powermailStudio.storagePid` and `powermailStudio.mailStoragePid`, and "Site Management > Settings" is boxed. This shows the published documentation the film is working towards.
> - **12 s:** A first request, "Prepare the first public release.", sits in a box at the top left. The label at the top right reads "typo3-initial-release · The checks before the tag". A terminal shows two checks. A grep finds version 0.1.0 in composer.json and "## 0.1.0 — unreleased" in CHANGELOG.md. A loop counts English text ids that have no German translation in each German language file: two files have 0, and `de.messages.xlf` has **12**, shown in yellow. So the checks before the release tag have run and found a translation gap.
> - **17 s:** The same terminal output. The top bar now reads "Claude Code · Powermail Studio 0.1.0 · the checks before the tag". This frame does not show whether the 12 missing translations were then fixed.
> - **22 s:** A second request, "Write the documentation.", labelled "typo3-docs · Renders on docs.typo3.org". A rendered documentation start page for Powermail Studio shows the extension key `powermail_studio`, the package `webconsulting/powermail-studio`, version 0.1.0, language en and licence GPL-2.0-or-later. It then describes a backend module for editors under "Content > Powermail Studio". So the documentation has been written and renders in the docs.typo3.org style.
> - **27 s:** Same request. The top bar reads "Documentation/guides.xml @ adc235d". It shows the `guides.xml` docs configuration, with the TYPO3 docs theme, `typo3-core-preferred="14.3"`, the interlink shortcode and project version 0.1 / release 0.1.0. This is the configuration file behind that rendering, apparently at a particular commit.
> - **31 s:** A third request, "I found a bug in the Core.", labelled "typo3-core-contributions · Test, patch, Change-Id". The terminal runs a TYPO3 Core unit test (ExtensionScanner, MethodArgument…). A changed test expectation says `configurePlugin()` needs at least 5 arguments. The first run shows "FAILURES! Tests: 11, Assertions: 22, Failures: 2.", and a second run shows "OK (11 tests, 22 assertions)". So the bug was shown by failing tests and then fixed, since the tests pass.
> - **36 s:** Same request. The top bar reads "TYPO3 Core · the prepared patch (git format-patch), not sent". The patch subject is "[BUGFIX] Allow configurePlugin() without pluginType", with "Resolves: #<forge issue, not filed>", "Releases: main, 14.3" and a highlighted Change-Id line. The diff removes the rule that `configurePlugin` takes exactly 5 arguments. So a Core patch is ready in the right format, but it has not been submitted and no issue was filed.
> - **41 s:** A fourth request, "Is our build safe?", labelled "enterprise-readiness · score, gaps, fixes, score again". A table for Powermail Studio reads "11 of 14 controls after the fixes, 0 before". Rows marked "done" include a LICENSE file (GPL-2.0 text added), SECURITY.md, a CI workflow ("ci.yml (not run: no repository)"), least-privilege permissions, actions pinned to full SHAs (13 of 13), Harden-Runner (4 of 4 jobs) and Dependabot. So a build-security review was done and most gaps were closed. The CI was not actually run, and 3 controls are still open.
> - **46 s:** A black screen with a terminal prompt typing `$ git clone htt`. This seems to be the closing shot, inviting viewers to clone a repository. I cannot tell what is being cloned because the address is cut off.
>
> **2. The whole video**
>
> The film shows an AI coding assistant (Claude Code is named, among others) helping a TYPO3 extension author through four tasks for an extension called Powermail Studio. It checks the extension before its first 0.1.0 release and finds 12 missing German translations, writes documentation that renders like docs.typo3.org, and reproduces and fixes a TYPO3 Core bug as a ready but unsent patch. It also audits the build's security, going from 0 to 11 of 14 controls. The film ends with a `git clone` prompt, apparently pointing viewers to the repository.

| beat | read from the pictures |
|---|---|
| 2 First release | yes: "the checks before the release tag have run and found a translation gap" |
| 3 Documentation | yes: "the documentation has been written and renders in the docs.typo3.org style" |
| 4 Core | yes: "the bug was shown by failing tests and then fixed … a Core patch is ready … not submitted" |
| 5 Supply chain | yes: "going from 0 to 11 of 14 controls" |

**Result: 4 of 4.**

#### What was changed

Nothing.

#### Still weak

The checklist lists "ci.yml (not run: no repository)" as done; the patch shows "Resolves: #<forge issue, not filed>" (both as the run left them).

#### Takes

None to record again.

## skills-testing-quality

Rendered with `render-films.mjs --remake --film=skills-testing-quality` from the takes in `~/.cache/lab-films/audio/remake/skills-testing-quality/`. File `skills-testing-quality-5757ab05.mp4` (2,843,468 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-testing-quality/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let extension developers have a coding agent turn each bug into a failing test first, build Playwright journeys, score an extension against TYPO3's standards and simplify code with the same tests passing.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 46.54 s, 1396 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.6 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 46.06 s (word timings), film 46.54 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-testing-quality/checks.json`) | |
| decode | 0 errors | |

#### Review loop (6721)

- Brightness: largest step between consecutive frames 16.1 at 15.7 s; within 0.1 s 48 at 15.7 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (7.1–9.6 s, 16.3–18.5 s, 25.2–27.6 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 112); last frame: the clone line and the address (mean luma 22). `reviews/skills-testing-quality/f5/first-frame.png`, `last-frame.png`, `loop.json`.

#### Captions

11 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

#### Blind test with captions (6547)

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

#### Pictures only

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

#### What was changed

Nothing.

#### Still weak

Beat 5 shows the two test runs, not the simplified code. The journeys report (15:50:33) is older than the "after the fix" report (15:51:04) it follows, which a careful viewer notices (F4's reruns, in that order).

#### Takes

None to record again.

## skills-v14-development

Rendered with `render-films.mjs --remake --film=skills-v14-development` from the takes in `~/.cache/lab-films/audio/remake/skills-v14-development/`. File `skills-v14-development-76cb12d5.mp4` (3,662,456 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-v14-development/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let TYPO3 developers have a coding agent write current v14 code: APIs checked against the installed source, TypoScript looked up locally, backend modules as Lit Web Components, TYPO3 started in DDEV.

#### Render and sound

| | value | limit |
|---|---|---|
| length | 49.24 s, 1477 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 5.3 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 48.66 s (word timings), film 49.24 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-v14-development/checks.json`) | |
| decode | 0 errors | |

#### Review loop (6721)

- Brightness: largest step between consecutive frames -12.8 at 35.77 s; within 0.1 s -36 at 35.8 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (7.8–9.9 s, 18.1–20.6 s, 26.3–29.2 s, 35.3–37.5 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 88); last frame: the clone line and the address (mean luma 22). `reviews/skills-v14-development/f5/first-frame.png`, `last-frame.png`, `loop.json`.

#### Captions

11 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

#### Blind test with captions (6547)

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

#### Pictures only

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

#### What was changed

Beat 4: a terminal with the run's Lit element (`raw/code/page-filter.js`, verbatim, gaps marked: the `lit` import, `class FilmPageFilter extends LitElement` highlighted, `render()`, `customElements.define`) between the module as it opens and the filtered module; cues "Components" (the code) and "instead" (the filtered list). `verify-film-lines.mjs`: 59 lines, 0 problems. Length unchanged (49.2 s).

#### Still weak

The captioned tester read `config.pageTitle` as a processing option rather than "the key that sets the page title" (it is the answer the lookup gives); "16 repair(s) applied" reads as a setup that needed fixing.

#### Takes

None to record again.
