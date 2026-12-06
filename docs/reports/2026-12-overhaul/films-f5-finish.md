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

# Round 2 of finishing (2026-12-05, evening)

Same rules: no paid call, nothing committed, nothing seeded, one render at a time. Eight films were rendered, one
after the other: the six films of the first group from their new state (F3 round 3), and two films of the second
group with the planning thread's decided changes. Editor-experience was then rendered once more for part C.

**Shared pipeline file changed:** `lib/captions.mjs`. An optional split (one made for length, not because the cue
would not fit) may no longer leave a part shorter than 20 characters (`CUES.minChars`). There is a new test in
`Tests/JavaScript/FilmCaptions.test.mjs`. This changes the cues of exactly two of the twelve films:
search-seo-agents ("Apache Solr," was a 1-second cue of its own) and proven-site-upgrade ("step by step." was one).
Both were rendered and translated after the change; the other ten keep identical cues. `node --test
Tests/JavaScript/`: 40 tests, 39 pass. The one failure is not this worker's: `FilmDesign.test.mjs` "the remade films
are valid format-2 specifications" fails on **`developer-tools`**, a remake registered by another worker with no
old film in `films/index.mjs` ("the old film stays registered until the remake replaces it").
`verify-film-lines.mjs`: 548 lines, 0 problems.

## Result

| Film | Length | Loudness / true peak | Review loop | Blind test with captions | Pictures only | Takes |
|---|---|---|---|---|---|---|
| skills-accessibility | 48.7 s | −16.1 LUFS / −1.8 dBTP | pass | pass | 4 of 4 | none |
| skills-content-modelling | 56.6 s | −16.1 / −1.9 | pass | pass | 3 of 4 (beat 4) | none |
| skills-design-system | 55.2 s | −16.0 / −1.8 | pass (dark switch now 27, was 135) | pass | 4 of 4 | none |
| skills-editor-experience | 49.4 s | −16.1 / −1.7 | pass | pass | 4 of 4 | none |
| skills-security-operations | 57.3 s | −16.1 / −1.9 | pass | pass | 3 of 4 (beat 5) | none |
| skills-search-seo-agents | 56.3 s | −16.1 / −1.9 | pass | pass | 4 of 4 | none |
| skills-code-migration (B) | 57.4 s | −16.1 / −1.8, unchanged | pass on the changed beats | (round 1) | 3 of 4; the new opening reads as "errors" | none |
| skills-proven-site-upgrade (B) | 52.2 s | −16.1 / −1.7, unchanged | pass on the changed beat | (round 1) | (round 1) | none |

Each film was mixed with both takes of its bed (`focus-1` rendered, `focus-2` mixed into scratch files). All
mixes pass the sound checks. The closest is editor-experience with `focus-2`: −16.2 LUFS, **−1.5 dBTP**, exactly
at the limit, still a pass. If the owner picks `focus-2`, that film should be watched on the next render. Every
check runs on the encoded file. Every film has 0 failing design checks, 6 of 6 lines with takes, 0 decode errors,
no flash (largest brightness step within 0.1 s: 36 of 255), no still stretch without voice, and no silence at the
end.

**Captions:** four tracks per film. Search-seo-agents (all six lines) and the two new lines (security line 5, editor
line 4) got their translations: 17 cue texts, 4 film texts and the joined cue of proven-site-upgrade. The caption of
security line 5 reads "a Docker Compose site reaches 85 percent.", like the take and the specification.

**The three contact sheets left to this worker** (accessibility, content-modelling, design-system) pass:
- The text the voice points at is readable.
- Each picture proves its line.
- No film has more than one terminal-only beat in a row (design-system's Vite beat is the only one).

## Part C: consistency across the twelve

| Film | Length | Opening | Close | Close line | Eyebrows | Terminal type | Captions | LUFS / dBTP / LRA | Bed |
|---|---|---|---|---|---|---|---|---|---|
| accessibility | 48.7 s | 96 px title, 1 line; audience; four clients | 2.89 s; ends 300 ms after the last word | own line | skill names | 24–52 px | 12 cues, widest 41, shortest 2.14 s | -16.1 / -1.8 / 5.5 | focus |
| content-modelling | 56.6 s | 96 px title, 1 line; audience; four clients | 2.94 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 13 cues, widest 41, shortest 2.07 s | -16.1 / -1.9 / 4.6 | focus |
| design-system | 55.2 s | 96 px title, 1 line; audience; four clients | 3.12 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 11 cues, widest 36, shortest 2.38 s | -16 / -1.8 / 5.2 | focus |
| editor-experience | 49.4 s | 96 px title, 1 line; audience; four clients | 2.99 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 12 cues, widest 36, shortest 2.30 s | -16.1 / -1.7 / 5.2 | focus |
| security-operations | 57.3 s | 96 px title, 1 line; audience; four clients | 2.89 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 14 cues, widest 42, shortest 2.30 s | -16.1 / -1.9 / 4.8 | focus |
| search-seo-agents | 56.3 s | 96 px title, 1 line; audience; four clients | 2.81 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 13 cues, widest 38, shortest 1.35 s | -16.1 / -1.9 / 5.5 | focus |
| code-migration | 57.4 s | 96 px title, 1 line; audience; four clients | 3.01 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 13 cues, widest 42, shortest 2.31 s | -16.1 / -1.8 / 4.7 | focus |
| proven-site-upgrade | 52.2 s | 96 px title, 1 line; audience; four clients | 2.90 s; ends 300 ms after the last word | own line | skill names | 24–52 px | 11 cues, widest 40, shortest 2.51 s | -16.1 / -1.7 / 5.5 | focus |
| upgrade-planning | 50.8 s | 96 px title, 1 line; audience; four clients | 2.99 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 12 cues, widest 42, shortest 2.74 s | -16.1 / -2 / 4.3 | focus |
| release-open-source | 49.1 s | 96 px title, 1 line; audience; four clients | 2.98 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 13 cues, widest 39, shortest 1.92 s | -16.1 / -1.9 / 4.6 | focus |
| testing-quality | 46.5 s | 96 px title, 1 line; audience; four clients | 2.98 s; ends 300 ms after the last word | default line | skill names | 24–52 px | 11 cues, widest 39, shortest 2.55 s | -16.1 / -1.9 / 4.6 | focus |
| v14-development | 49.2 s | 96 px title, 1 line; audience; four clients | 3.04 s; ends 300 ms after the last word | default line | skill names | 24–51 px | 11 cues, widest 42, shortest 2.48 s | -16.1 / -1.9 / 5.3 | focus |

Every film uses the same factory (`skillFilm`) and `film.html`, so these match without exception:
- **Opening:** title at 96 px, audience line, the four clients, voice at 0.3 s.
- **Close:** the clone line `git clone https://github.com/dirnbauer/typo3-skills.git` with its address, the film
  ending 300 ms after the last word, all closes 2.8–3.1 s.
- **Labels:** "eyebrow · head" in the label band at 36 px. Every eyebrow is the skill's name; the one exception is
  the decided "declared" label.
- **Terminals:** commands at 24 px, results fitted between 52 and 30 px. No specification overrides a size.
- **Captions:** at most two lines of 42 columns, cues between 1.35 and 9.1 s.
- **Loudness:** −16.0 to −16.1 LUFS, within 0.1 LU of each other.
- **Music:** bed level, 0.3 s fade-in, 12 dB duck and 200 ms end fade come from the same `lib/sound.mjs`.

**Outliers and what was done:**
1. **Bed.** Editor-experience was the only skill film on `calm`, with no reason in its specification, the plan or
   the reports. It is now on `focus` and rendered again: voice, timing and captions unchanged, −16.1 LUFS,
   −1.7 dBTP.
2. **Caption fragments.** "Apache Solr," and "step by step." were cues of their own. The rule above fixes both.
3. **Close lines.** (Round 3: accessibility now has the shared close; proven-site-upgrade is the one deliberate exception, see round 3.) Accessibility ("Open source: clone the skills.") and proven-site-upgrade ("It never refreshes the
   baseline … Open source: clone the skills.") end on their own lines; the other ten use the default "Open source.
   Clone the skills, and help us improve them." Both are recorded, approved lines (the plan's tables 4.5 and 4.10),
   so they were not changed. If all twelve should end alike, two takes are needed: accessibility line 6 and
   proven-site-upgrade line 6, with the default text.
4. **Shortest cue.** Search-seo-agents' "For your own search:" lasts 1.35 s, the only cue under 1.9 s, above the
   1 s rule. Left as it is.

## The two decided changes (part B)

- **Code migration.** The opening and the closing picture are now the migrated plugin's form on 14.3.12. Length,
  loudness, peak, LRA, last word, voice gaps and caption cues are identical to the round-1 render. A fresh
  pictures-only tester read the new opening as "the plugin record shows errors even though the fields have values":
  the required fields are empty, showing only the extension's placeholders, so they carry red markers. The page
  module said "No feed found"; the form now says "required". A capture with the fields filled and saved would read as
  working, but the run has none.
- **Proven site upgrade.** At the verdict the label band reads **"declared · differences accepted before the
  compare"**. It uses the builder's per-picture labels: the footer pair keeps "typo3-upgrade-closure · Nothing
  unexplained", and each picture's window title follows after 2.2 s. The label sits in the top band, not over the
  evidence. The Before/After band on the footer is unchanged. Sound and timing are identical to before; the captions
  changed in one cue (part C, point 2).

## Takes to record again

None. No line runs over its beat, and no picture contradicts its line.

## Left for the planning thread

1. **`developer-tools` breaks `FilmDesign.test.mjs`** (another worker's remake, no old film registered).
2. **Code-migration opening.** The form's red required-field markers read as errors without the voice (above).
3. **Close lines.** Two films end on their own approved lines; making all twelve end alike needs two takes (part C,
   point 3).
4. **`focus-2` bed.** Editor-experience peaks at exactly −1.5 dBTP with it.
5. **Seeding.** All twelve are ready for seeding (`sitepackage:films:seed`), each with en, de, zh and hu.

## Per film

## Round 3 (2026-12-05, about 19:00): the shared close, the code-migration opening, the shortest cue

The machine was overloaded (1-minute load 23 to 36). Before each render the load was checked every two minutes until
it was 12 or less (`waitload.sh` in the scratchpad): code-migration rendered at load 8, accessibility at load 10.

**1. `skills-accessibility`, the shared close.** Rendered with the new take `voice-06` ("Open source. Clone the skills,
and help us improve them.", 3.9 s): ``skills-accessibility-ddf4b72e.mp4``, **50.06 s**, −16.1 LUFS, −1.7 dBTP (LRA 5.4; `focus-2`: −16.1 / −1.9).
The close is **3.03 s** (the rule: at most 4 s) and the film ends **300 ms after the last word** (timeline;
`tail` check passed on the sound; no silence at the end). 0 failing checks, 6 of 6 lines with takes; the last cue,
"Open source. Clone the skills, / and help us improve them.", 45.78–50.00 s; captions en, de, zh, hu (12 cues, the
close's translations were already in the memories); the new alt text ("Film, 50 seconds …") added to the three
memories. Review loop: largest step within 0.1 s −33.2, no still stretch, no end silence.

**2. `skills-proven-site-upgrade`, the deliberate exception.** Its close stays: "It never refreshes the baseline to
make a difference disappear. Open source: clone the skills." Reason (planning thread): the first sentence is the
skill's promise (the sealed baseline is never refreshed to hide a difference) and has no other place in the film. In
the consistency table of round 2 it is now the **one deliberate exception**; accessibility, the other outlier there,
has the shared close since this round, so eleven films end alike.

**3. `skills-code-migration`, the opening and closing picture.** The scratch project of the run (DDEV
`film-code-migration`, `~/projects/film-runs/skills-code-migration-2/site14`) was deleted with `ddev delete -Oy` after
the run (the folder is left, its database is gone: `ddev list` has no such project), so the form could not be captured
again with its required fields filled without rebuilding the site; it was not rebuilt. The best existing real
picture: **the same record's General tab** from the same capture job (`shots-hd/r3-edit-general.png`, TYPO3 14.3.12,
English backend), cropped below the tab bar so neither the Plugin tab's red marker nor the toolbar's is in view: Type
"Instagram", Column "Normal", Header "Our Instagram". Opening crop `[0.22, 0.5, 0.5, 0.5]`, closing crop
`[0.22, 0.47, 0.56, 0.485]`, `textPx: 46` (the field labels). Rendered: ``skills-code-migration-5dbf773f.mp4``, 57.41 s, −16.1 LUFS, −1.8 dBTP, LRA
4.7: **length, loudness, peak, LRA and voice gaps identical** to round 2; the 13 cues unchanged. If the planning thread
wants the Plugin tab itself, the site has to be rebuilt from `site14/` (TYPO3 14.3.12 from its lock file), the element
created again with real values, captured, and removed.

Pictures-only test on the new opening (case-k9), a fresh subagent; prompt as in round 2 (folder `case-k9`).
Answer, verbatim:

> All ten frames were there. None were missing.
>
> **1. Frame by frame**
>
> - **2 s:** A TYPO3 backend form for a content element of type "Instagram", column "Normal", with the header "Our Instagram". The picture is heavily darkened, so it looks like a fade-in. It sets the scene. Nothing has been done yet.
> - **8 s:** The same form, a little brighter. It is still the starting point, the extension's plugin as it looks in the backend. I cannot tell its state or the TYPO3 version from this picture, because no version or address is visible.
> - **14 s:** A terminal (Claude Code, labelled "in2code/instagram · scanner of 14.3.12") with the prompt "What breaks if we move this to TYPO3 14?". The extension scanner has run against TYPO3 14.3.12. It found 32 files with **10 strong and 4 weak findings, plus 1 known false positive**. Examples shown:
>   - use of `PageLayoutView`
>   - `GeneralUtility::_GET()`
>   - a `configurePlugin()` warning, explained as a false positive
>
>   At this point the upgrade problems have been listed.
> - **20 s:** An empty input prompt with a cursor. This is a gap between steps. Nothing visible has happened.
> - **25 s:** The prompt "Fix the deprecated PHP calls in Classes." It shows a Rector git diff for `BackendUtility.php`: the `GeneralUtility::_GET()` calls are replaced with `$GLOBALS['TYPO3_REQUEST']->getQueryParams()`. Faded log lines behind it say "21 files have been changed by Rector" and later "1 file has been changed by Rector", with exit=0. The deprecated PHP calls in the classes have been rewritten automatically.
> - **31 s:** Someone is typing "Rector left the FlexForm alon…". This points out that the automatic pass did not touch the plugin's FlexForm configuration.
> - **37 s:** A browser view of the Instagram plugin's edit form on TYPO3 14.3.12, dimmed, with the prompt "Rector left the FlexForm alone." The App ID, App secret and App return URL fields are filled in, but each is outlined in red with a warning icon. A notice at the bottom asks to add a username, appId, appSecret and app return URL and save. Something is still wrong with the plugin's settings after the Rector pass. From the picture alone I cannot tell whether the red marks mean failed validation or just required fields.
> - **43 s:** The prompt "Make this extension work with TYPO3 14.", labelled "typo3-extension-upgrade · By hand, then running". It shows a diff of `Configuration/TCA/Overrides/tt_content.php`:
>   - `registerPlugin(...)` now returns a plugin signature and is given the FlexForm file directly.
>   - A `previewRenderer` (`Pi1PreviewRenderer`) is registered.
>   - The old `addPiFlexFormValue(` call is removed.
>
>   The plugin and FlexForm registration has been changed by hand to the TYPO3 14 way.
> - **48 s:** The terminal labelled "scanner after the fix". The scanner runs again on TYPO3 14.3.12 and finds 31 files with **0 strong and 1 weak finding, plus 1 known false positive**. The fixes worked: all strong findings are gone, down from 10.
> - **54 s:** A nearly empty screen with only a `$` shell prompt and a cursor. This looks like the closing shot. I cannot tell of anything more being done.
>
> **2. The video as a whole**
>
> The video shows the legacy in2code Instagram extension being brought up to TYPO3 14 in a Claude Code session. First the extension scanner lists the problems (10 strong findings). Then Rector rewrites the deprecated PHP calls automatically, and the FlexForm and plugin registration, which Rector left alone, is fixed by hand. A final scanner run shows no strong findings left, only one weak finding and one known false positive.

**Result.** The opening now reads as what it is: "the extension's plugin as it looks in the backend" (2 s, 8 s), no error. Beats read from the pictures: 3 of 4 as before (2 scanner, 3 Rector, 5 hand fix and 0 strong); beat 4's form (the Plugin tab, empty required fields) still reads as "something is still wrong". The closing picture (the General tab, 52 s) was not among the sampled frames; it shows the same tab as the opening.

**4. The shortest cue.** "For your own search:" (1.35 s) joined with the next cue would be "For your own search:
Apache Solr, from indexing and facets to finding why a queue is stuck." (91 characters): more than two lines of 42
in English already. Left as it is.

**Ready to seed:** yes, all twelve skill films: every one rendered with every take and its bed (`focus-1`), 0 failing checks, captions in en, de, zh and hu, the memories complete for their cues, titles, descriptions and alt texts (`node --test Tests/JavaScript/`: 40 of 40 pass now; `developer-tools` was fixed by its worker). Nothing was seeded.

## Per film (round 2)

### skills-security-operations

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-security-operations-7f3980a5.mp4`, 57.31 s, -16.1 LUFS, -1.9 dBTP, LRA 4.8 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 14 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s -30.3 at 32.97 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-security-operations/f5/`.

**Blind test with captions (case-s3).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-s3/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t020s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t037s.jpg, frame08_t042s.jpg, frame09_t048s.jpg, frame10_t054s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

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
[0:43] And it scores a project against a gold standard:
[0:46] our DDEV lab is out of scope,
[0:49] a Docker Compose site reaches 85 percent.
[0:53] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?**
> A set of four open-source "skills" for an AI coding agent. The window headers say Claude Code. The skills look after TYPO3 sites:
>    - One hardens a TYPO3 14 installation: trusted hosts, two-factor sign-in, a content security policy, and database queries rewritten to use bound values.
>    - One audits editor groups and their rights.
>    - One checks Scheduler jobs for missing, late or ungrouped tasks.
>    - One scores a project against a reference standard ("site conformance").
>
> 2. **Who is it for?**
> People who run TYPO3 installations ("operators"): admins, agencies and developers who are responsible for security, editor rights and background jobs. It is not aimed at editors themselves.
>
> 3. **What does one get from it?**
> You ask the agent in plain language ("Harden this installation before go-live.", "Audit our editor groups.", "Which Scheduler jobs are we missing?", "Score this project."). It runs scripts and gives back concrete reports:
>    - a fix list (6 of 13 checks failed)
>    - code patches (an unsafe query turned into a parameterised one)
>    - a rights audit with counted findings (3 groups, 56 findings)
>    - a list of late, ungrouped and missing Scheduler tasks
>    - a conformance score, or an honest "not applicable"
>
>    It is free and you can contribute to it.
>
> 4. **What I could not read, could not follow, or that did not make sense:**
>    - **All 10 frames existed.**
>    - **t002, t008:** The opening shows only the dimmed editor-rights table, while the captions announce "four skills for operators". There is no overview of the four skills and no product or project name.
>    - **t002, t008:** In the right-hand panel ("first 12 of its findings · values"), three rows have no value, and one has 578. Group "main" has only 19 findings, so it is unclear what these values count.
>    - **t014:** The hardening check runs on a "scratch TYPO3 14.3.12 · before" installation. No "after" state is ever shown, so I never see that the fixes worked.
>    - **t020:** The diff is from a different project (the lab's site_package). It is marked "1 of 5 queries", and the line wraps break mid-expression ("-" and "&gt;from"), which makes it hard to read. It is also unclear why a query fix belongs under hardening an installation.
>    - **t025, t031:**
>      - "LEAVES 0 of 4" and the caption's "no leaves" are not explained.
>      - "Flue Agents (sandboxed)" looks like a typo or an internal name.
>      - In t025 the "3 groups · 56 findings" box overlaps the table and is cut off at the bottom.
>    - **t037:**
>      - A narrow column on the left edge with orange dots is cut off and unreadable.
>      - The top line ("missing: baseline tasks with no record") is clipped.
>      - The frame lists only the 3 missing tasks; the 8 late and 7 ungrouped jobs from the caption only appear as counts in the summary line.
>      - "13 Sites without a Solr worker" is never explained.
>    - **t042:** An empty prompt, while the caption already talks about scoring against a gold standard.
>    - **t048:** The scorer says "NOT APPLICABLE ... DDEV-only project is not in scope". The caption's "Docker Compose site reaches 85 percent" is not in any frame I saw, so the one positive score is never seen. The command line shows internal paths (".venv-f1", "_skills-f3", "film-runs"). The timestamp, 16:52, differs from the 13:53 in the other frames.
>    - **t054:** The end frame is a bare "$" prompt. "Clone the skills" comes with no repository address, product name or link on screen.
>    - **In general:** Only two skill names are visible: typo3-backend-rights and typo3-site-conformance. The hardening and Scheduler skills are never named on screen.

**Grade: pass.** In one sentence: Four skills for operators of TYPO3 v14: hardening, editor rights, Scheduler jobs, a conformance score "or an honest not applicable".

**Pictures only (case-s3).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-s3/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t020s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t037s.jpg, frame08_t042s.jpg, frame09_t048s.jpg, frame10_t054s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there, and I opened them in order.
>
> **1. Frame by frame**
>
> - **2 s:** A dimmed page titled "Audit our editor groups" (the lab, TYPO3 14.3.12, 2026-12-05 13:53). On the left is a read-only audit table of three backend groups: main, Flue Agents (sandboxed) and Vault provisioning, plus one installation-wide finding. In total there are 48 errors and 8 warnings, with the headline "3 groups · 56 findings". On the right are the first 12 findings for the group "main", for example "used-editorial-ctypes-not-allowed 578" and "site-root-mounts-missing 28". The audit has already run and its results are on screen. The dimming suggests a fade-in, but I cannot tell that from a single still.
> - **8 s:** The same page at full brightness. Nothing new has been achieved; the same audit result is still shown.
> - **14 s:** A dark terminal labelled "Claude Code · scratch TYPO3 14.3.12 · before", with the prompt "Harden this installation before go-live." An assess script has listed 13 security settings. Six are marked FIX: trustedHostsPattern `.*.*`, displayErrors 1, devIPmask `*`, BE.lockSSL false, requireMfa 0 and frontend CSP not enforced. The verdict is "6 of 13 checks need a fix". The weaknesses have been found, but none has been fixed yet.
> - **20 s:** Same prompt. The header reads "query.diff · 1 of 5 queries". It is a code diff in ConvertClassicTextCommand.php: a query that joined `$uid` into its SQL string is rewritten to use a bound integer parameter. The first of five queries has been made safe. No frame shows whether the six settings from 14 s were fixed, so I cannot tell.
> - **25 s:** New prompt "Audit our editor groups." with the label "typo3-backend-rights · Editor rights". This is a zoomed-in view of the same audit table, with "3 groups · 56 findings" highlighted in a box. The audit result is presented again, this time in close-up.
> - **31 s:** The same table, slightly further zoomed. The header now shows the command (audit-backend-rights.php --pretty, 13:53). Nothing new is achieved.
> - **37 s:** New prompt "Which Scheduler jobs are we missing?" The output from audit-scheduler.php lists three baseline tasks that have no scheduler record: CachingFrameworkGarbageCollectionTask, IpAnonymizationTask and TableGarbageCollectionTask. The summary reads "8 late · 7 without a group · 13 Sites without a Solr worker · 3 baseline tasks missing". The gaps are identified; nothing shows them being fixed.
> - **42 s:** An empty prompt box with a cursor on a black screen. I cannot tell what is happening, because nothing is on screen. It looks like a transition to the next request.
> - **48 s:** Prompt "Score this project." (Claude Code, webconsulting-typo3-lab (DDEV), 16:52). A conformance check script answers "gate: NOT APPLICABLE", because there is no root compose.yaml and a DDEV-only project is out of scope. It says "No score", and that you can report N/A or run with --score-anyway. No score is given; the tool declines.
> - **54 s:** A black screen with only a `$` shell prompt and cursor. I cannot tell whether anything follows; it looks like the end or an idle closing shot.
>
> **2. The video as a whole**
>
> The video is a montage of short Claude Code tasks on TYPO3 installations: an editor-group rights audit (56 findings), a go-live hardening check (6 of 13 settings need a fix, then a diff that binds a query parameter), a check for missing scheduler jobs (3 baseline tasks missing), and a project scoring request that is declined as out of scope. Each clip mainly shows a problem being found. Apart from one query fix, no frame shows the problems being solved, and there is no "after" state for the hardening settings.

| beat | read from the pictures |
|---|---|
| 2 Hardening | yes: "6 of 13 checks need a fix" and "the first of five queries has been made safe" (the frame after hardening, "0 of 13", was not among the sampled frames) |
| 3 Editor rights | yes: "3 groups · 56 findings" |
| 4 Scheduler jobs | yes: "the gaps are identified" |
| 5 Conformance | no: only the lab's "NOT APPLICABLE" was sampled; the Compose site's 85 % follows it |

**Result: 3 of 4, pass.**

**Changed:** Nothing in this round (F3 round 3 re-ran beats 2 and 5; line 5 recorded with "a Docker Compose site": the take, the specification and the caption agree, `Docker Compose` in all four tracks).

**Still weak:** Neither tester saw "0 of 13" or the 85 %: both are second pictures of their beats, and the ten evenly spread frames fall on the first. A viewer of the film sees both.

**Takes:** none to record again.

### skills-editor-experience

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-editor-experience-bb11f22e.mp4`, 49.40 s, -16.1 LUFS, -1.7 dBTP, LRA 5.2 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 12 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s -26.7 at 34.4 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-editor-experience/f5/`.

**Blind test with captions (case-x5).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-x5/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t032s.jpg, frame08_t037s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Editors want to click into the page and type.
[0:03] Four skills let your coding agent set that up in TYPO3 version 14.
[0:11] Templates are prepared for the Visual Editor:
[0:14] click the headline, type, save.
[0:17] The record is updated.
[0:21] Content is prepared in a workspace,
[0:23] reviewed, and published on its launch date.
[0:28] Records appear as cards, a timeline or teasers,
[0:31] set in TSconfig, with nothing in the core patched.
[0:37] And the rich-text editor gets its own preset and plugins:
[0:42] here a button that inserts the time.
[0:45] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> All ten frames were there and I read them in order.
>
> **1. What is the product?**
> It is a set of four open-source "skills" for AI coding agents: instructions the agent follows to set up editing features in TYPO3 v14. The opening card calls it "Editor experience" and names Claude Code, Codex, Cursor and Gemini as the agents. The four areas shown are:
> - **Visual Editor:** the templates are prepared so editors can edit straight on the page.
> - **Workspaces:** content is staged, reviewed and published on a launch date.
> - **Records module:** records are shown as cards, a timeline or teasers, set in TSconfig.
> - **Rich-text editor:** a custom preset and plugins, with a timestamp button as the example.
>
> **2. Who is it for?**
> Integrators and developers who set up TYPO3 v14 sites using an AI coding agent. The title card says this directly ("For integrators who set up editing in TYPO3 v14"). The editors who then work in the backend benefit indirectly.
>
> **3. What does one get from it?**
> You tell your agent what you want in plain language, for example "Add a timestamp button to the editor", and it makes the matching configuration changes. The video shows a TypoScript/Fluid change for the Visual Editor, a YAML preset for the rich-text editor, and TSconfig for the records view, with no core patches. The result:
> - Editors can click a headline on the page, type and save, and the database record really changes.
> - Content can be staged for a launch date.
> - Record lists are easier to read.
> - The rich-text editor can have custom buttons.
>
> It is open source; you clone the skills and are invited to help improve them.
>
> **4. Things I could not read, understand, or that did not make sense**
> - **t002:** The page behind the title card is blurred and unreadable. That is fine for a title card.
> - **t007:** The toolbar text "to enable autosave, switch to a workspace" seems to be cut off at the start. The site name "Film run 14.3.12" is unexplained. It is not clear what the green highlight on the headline means: being edited, or changed and not yet saved.
> - **t012:** A raw TypoScript diff: CONTENT replaced by PAGEVIEW, a `film_site` path, an `f:render.contentArea` line. Without TYPO3 knowledge it does not say what changed for the editor. The "\ No newline at end of file" line is diff noise.
> - **t017:** Two layers sit on top of each other, terminal output over a faded page screenshot, and both are hard to read. Timestamps wrap onto new lines and the columns break apart. The second table (tablename / recuid / username / at) and the value `t3ver_wsid 0` are not explained. The small grey text at the top right ("scratch TYP… 3.12 · Vis…") is unreadable. Only the toast "1 change saved" is clear.
> - **t022:** The workspace module is cropped on the left: "el", "workspace:", "me/" are cut off. The language filter shows a German flag while the record is English. No launch date or scheduled publish time is visible, only "Ready to publish", so the caption's "published on its launch date" is not shown. The "Integrity" column is empty.
> - **t027:** Almost a black screen, only "› The" being typed. Nothing to see.
> - **t032:** The prompt says "The Records module is a plain table.", but the frame already shows cards. It reads like a contradiction unless you realise the prompt is the problem and the screen is the result. The caption says "cards, a timeline or teasers", but only the teaser view is shown, and the TSconfig is not shown. The sample entry is a deprecation notice ("Lowlevel DatabaseIntegrityCheck class") under "Release notes", which is an odd example.
> - **t037:** A black screen while "Add a timestamp b…" is typed.
> - **t041:** The YAML module path wraps mid-word ("film-" / "site/ckeditor/timestamp.js"). The "…" stands for left-out toolbar items. The caption says "here a button that inserts the time", but no frame shows the button in the editor or the inserted time.
> - **t046:** "git clone ht…" is still being typed, so the repository address never appears. I could not tell where to clone the skills from.
> - **Overall:** The caption promises four skills, but only two skill names appear on screen (`typo3-visual-editor`, `typo3-workspaces`). The records and rich-text parts show only context labels at the top right ("Records · Teaser view", "RTE preset Film.yaml"), not a skill name.

**Grade: pass.** In one sentence: Four skills that set up editing in TYPO3 v14 for integrators: on-page editing, workspaces, record views as cards, a timeline or teasers, a rich-text preset with its own button.

**Pictures only (case-x5).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-x5/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t007s.jpg, frame03_t012s.jpg, frame04_t017s.jpg, frame05_t022s.jpg, frame06_t027s.jpg, frame07_t032s.jpg, frame08_t037s.jpg, frame09_t041s.jpg, frame10_t046s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 49 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there.
>
> **1. Frame by frame**
>
> - **2 s:** A title card over a blurred TYPO3 backend: "Editor experience – For integrators who set up editing in TYPO3 v14", with "Claude Code · Codex · Cursor · Gemini" below. This is the opening, so nothing has happened yet.
> - **7 s:** The TYPO3 backend (labelled "Film run 14.3.12", logged in as "editor") is open in the Content > Edit view of the Home page. The heading "Editors type right on the page" is highlighted and being edited directly on the page, and the toolbar shows "Save 1 change". An editor has typed a change straight into the page that hasn't been saved yet.
> - **12 s:** A code diff labelled "typo3-visual-editor · Typing on the page", under the prompt "Editors want to type on the page." The old `page.10.20 = CONTENT` TypoScript is removed and replaced with `page.20 = PAGEVIEW` (Fluid templates plus page-content data processing), and an `f:render.contentArea` tag is added. The setup change behind on-page editing is shown.
> - **17 s:** A terminal `ddev mysql` query overlaid on a faded copy of the page, under the same prompt. The tt_content record uid 1 now has the header "Editors type right on the page", saved at 14:21:19 in workspace 0 (live). Three history entries by "editor" are listed, and a "1 change saved" toast appears. This proves the edit really reached the database.
> - **22 s:** Under the prompt "Prepare content for a launch date", labelled "typo3-workspaces · A launch date", the Workspaces module shows the page "Launch day: the new website is live" as "modified" by admin (2026-12-05 15:59), at the stage "Ready to publish". The change is staged in a workspace and waiting to be published.
> - **27 s:** An almost empty black screen with the prompt being typed ("The…"). This is a transition, and I can't tell what follows from this frame alone.
> - **32 s:** Under the prompt "The Records module is a plain table" (labelled "scratch TYPO3 14.3.12 · Records · Teaser view"), the Records view shows "Release notes", "News (23)" and a card-style entry, "Lowlevel DatabaseIntegrityCheck class", dated 05.12.2026 with a description. Records now appear as readable teaser cards instead of a plain table.
> - **37 s:** A black screen with the prompt being typed: "Add a timestamp b…". The next task is being introduced, and nothing has been achieved yet.
> - **41 s:** Under the prompt "Add a timestamp button to the editor." (labelled "RTE preset Film.yaml"), YAML for the rich-text editor imports a module `@film/film-site/ckeditor/timestamp.js` and adds `timestamp` to the toolbar items. The configuration for a custom CKEditor button is shown. I can't tell whether the button working in the editor is ever shown.
> - **46 s:** A black screen with `$ git clone ht…` being typed. This is probably the closing call to action, cloning the skills repository, but the URL isn't visible, so I can't tell the target.
>
> **2. Overall**
>
> The video promotes a set of "editor experience" skills for TYPO3 v14 that work with several AI coding agents. It moves quickly through short task scenes, each started by a typed prompt: typing directly on the page (shown in the backend, the TypoScript change and a database check), staging a launch-day page in a workspace, a teaser view for the Records module, and a custom timestamp button for the rich-text editor. It ends on a `git clone` command, presumably telling viewers how to get the skills.

| beat | read from the pictures |
|---|---|
| 2 Typing on the page | yes: "proves the edit really reached the database" |
| 3 A launch date | yes: "staged in a workspace and waiting to be published" |
| 4 Record views | yes: "readable teaser cards instead of a plain table" |
| 5 An editor plugin | yes: "the configuration for a custom CKEditor button is shown" (the button in the editor not sampled) |

**Result: 4 of 4, pass.**

**Changed:** `music: 'calm'` → `'focus'` (round 2, part C): it was the only skill film on `calm`, with no reason given; rendered again, timing and voice unchanged, loudness the same (−16.1 LUFS, −1.7 dBTP). Line 4 is the recorded new line ("cards, a timeline or teasers").

**Still weak:** The captioned tester missed the launch date (the Publish module shows "Ready to publish"; the date is in the transcript after it).

**Takes:** none to record again.

Note: the tests ran on the frames of the render with the `calm` bed (`skills-editor-experience-93735470.mp4`); the render with `focus` that followed changed only the music, so the picture and the captions they saw are the same.

### skills-search-seo-agents

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-search-seo-agents-39b19945.mp4`, 56.30 s, -16.1 LUFS, -1.9 dBTP, LRA 5.5 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 13 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s -25.5 at 27.83 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-search-seo-agents/f5/`.

**Blind test with captions (case-g4).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-g4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t030s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] A site has to be found three ways now:
[0:02] by search engines, by its own search and by AI agents.
[0:07] Four skills cover all three.
[0:11] For search engines:
[0:13] sitemaps, canonical URLs, hreflang and meta tags,
[0:18] starting where the symptom shows.
[0:23] Structured data is built from the records that render the page.
[0:27] The schema check found one error; now none.
[0:33] For your own search:
[0:34] Apache Solr, from indexing and facets to finding why a queue is stuck.
[0:42] For agents: forms become typed WebMCP tools.
[0:47] Chrome runs the tool and fills the form; a person sends it.
[0:52] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It is a set of four open-source skills for an AI coding agent. The frames show Claude Code, and labels like "typo3-seo" and "typo3-structured-data". The skills work on TYPO3 websites and cover how a site gets found. One handles search-engine basics: sitemaps, canonical and hreflang links, and meta tags. One builds structured data (schema.org JSON-LD) and checks it. One looks after the site's own Apache Solr search. One turns web forms into typed WebMCP tools that AI agents in Chrome can use.
>
> 2. **Who is it for?** TYPO3 developers, integrators and agencies who run TYPO3 sites. They should be comfortable with a terminal and with an AI coding assistant. They want their sites to be found by Google, by their own search, and by AI agents.
>
> 3. **What does one get from it?** You ask in plain words, for example "Check our language versions for Google", "Add structured data to the news pages", "Why is our search queue not empty?" or "Let agents use our contact form". The agent then does concrete, checkable work:
>    - It checks canonical and hreflang links and the sitemap.
>    - It builds JSON-LD and validates it against schema.org. The video shows the result going from 1 error to 0.
>    - It finds Solr index-queue problems with database queries and a config check.
>    - It exposes a contact form as an agent tool. The tool fills in the form but leaves the consent box unticked and does not send, so a person still reviews and sends it.
>
>    The skills are free to clone and improve.
>
> 4. **What I could not read or understand:**
>    - **2s:** The frame is a dimmed, greyed-out blog post about a spring picnic. It's only an intro shot, and it isn't clear what it has to do with SEO.
>    - **14s:** English and German versions of the blog are faded over each other, so the text is doubled and mostly unreadable. I can guess it means "language versions", but I can't read what is being compared.
>    - **25s:** The label says "typo3-structured-data · Structured data", but the screen shows a TYPO3 changelog page about deprecating the "Lowlevel DatabaseIntegrityCheck class". That has nothing to do with structured data or news pages. It looks like the wrong page was captured.
>    - **30s:** The header names a different project ("film-skills-search-seo-agents") from the other frames ("webconsulting-typo3-lab"). The error it fixes is dateModified being one second before datePublished, which looks like a minor timing glitch rather than a convincing example. The command paths are partly cut off ("/tmp/f1-art.html", "article-after.html").
>    - **36s:** The table columns don't line up with their headers. The highlighted row "pages 294 13 1" is hard to map to items, never_indexed and with_errors. The frame doesn't say why the queue is stuck: it ends with "solr_enabled_read: false" for a site called "agent-nexus" and never explains the link.
>    - **42s:** This frame is very dark and dimmed. The contact form is unstyled plain HTML in a serif font, which looks unfinished, and the message text is cut off mid-sentence ("price list for").
>    - **47s:** "Desiderio support" in the form message is a name I don't know. The tool list is cut short with "…", so I can't see the typed fields.
>    - **53s:** The screen is an empty terminal with only a "$" prompt. The caption says "Clone the skills", but no repository name, URL or clone command is shown, so a viewer doesn't know where to get them.
>    - **Throughout:** Only two of the four skill names are ever shown (typo3-seo and typo3-structured-data). The Solr and WebMCP skills are never named on screen.
>
> All ten frames existed and were viewed.

**Grade: pass.** In one sentence: Four skills that make a TYPO3 site findable by search engines (canonical, hreflang, sitemap), by its own Solr search and by browser agents through WebMCP, with consent and sending left to a person.

**Pictures only (case-g4).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-g4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t030s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each in order. None was missing.
>
> **1. Frame by frame**
>
> - **2 s**: A blog page called "Blog classico", showing an article titled "A spring picnic: a packing list" (May 11, 2026). It has a picnic-basket photo, a "Recent posts" sidebar, categories and tags. The picture is dimmed, so the video is fading in. Nothing has been done yet; this is the opening shot of the site.
> - **8 s**: The same article, now at full brightness. Still just the starting point: the website the video is about.
> - **14 s**: A new section starts. A prompt reads "Check our language versions for Google." and a label in the corner says "typo3-seo · Language versions". The blog's start page cross-fades between English ("Sowing herbs on the balcony") and German ("Kräuter auf dem Balkon aussäen"), with the language switch set to EN. So far it only shows that the site exists in more than one language.
> - **19 s**: Same task, now as terminal output labelled "Claude Code … read-only". A curl of the English blog page returns a canonical tag and hreflang alternates for de-DE, en-US, zh-CN and x-default. A second curl shows the blog sitemap.xml answering 200 with XML. Result: the language versions are correctly announced to search engines, and the sitemap is reachable.
> - **25 s**: A new task: "Add structured data to the news pages.", labelled "typo3-structured-data · Structured data". The screen shows a TYPO3-branded page, "Lowlevel DatabaseIntegrityCheck class", a changelog-style entry dated 12/05/2026 about a class deprecated in TYPO3 14.3. It is probably one of the news pages the task is about. **Cannot tell** whether any structured data has been added yet, because this frame only shows the page.
> - **30 s**: The same task in a terminal, checked against schema.org 30.1. The first check of the page's JSON-LD finds 1 error (dateModified is earlier than datePublished, by one second) and 1 note (no image, which Google recommends for articles). A second check, of a fixed version, gives "0 error(s), 1 note(s)", and that line is highlighted. Result: the structured data now passes, and only the image recommendation is left.
> - **36 s**: A new question: "Why is our search queue not empty?", run read-only. Database queries on the Solr index queue show 294 page items, 13 never indexed and 1 with an error; that row is highlighted. News and skill items are fully indexed. Split by site root, root 1400 holds 12 never-indexed pages and root 15 holds 1 page that has an error. A grep shows `solr_enabled_read: false` in the agent-nexus site configuration. Result: the cause is found. Most of the backlog belongs to a site whose Solr indexing is switched off, plus one page that fails.
> - **42 s**: A new prompt is being typed: "Let agents use our contact form." Behind it, dimmed, is a plain contact form already filled in: name "Alex Example", email alex@example.org, and a message beginning "Please send me the price list for…". The consent box is not ticked. This is the setup, and I **cannot tell** from this frame alone who filled in the form.
> - **47 s**: The same task, labelled "Chrome 158 · WebMCP testing". In the browser, `getTools()` lists a tool called `prepare_contact_message`. It fills in name, email and message but deliberately does not tick consent or send, so the visitor reviews and sends. The form state afterwards shows the three fields filled ("…price list for Desiderio support.") and `consentChecked: false`. Result: an agent can fill in the form through WebMCP, and sending stays with the human.
> - **53 s**: An empty black terminal with only a `$` prompt and a cursor. This is the closing frame. **Cannot tell** whether anything else follows, because nothing is shown.
>
> **2. The video as a whole**
>
> The video starts on a TYPO3 blog site. It then runs through four short tasks, each opened by a one-line request: checking the language versions for Google (hreflang and sitemap), fixing the news pages' structured data until it shows zero errors, finding out why the search index queue is not empty (mostly a site with Solr turned off), and letting browser agents fill in the contact form via WebMCP without sending it. Each task ends on terminal or browser output that shows the result. The video closes on an empty terminal.

| beat | read from the pictures |
|---|---|
| 2 Language versions | yes: "the language versions are correctly announced to search engines" |
| 3 Structured data | yes: "the structured data now passes" |
| 4 Site search | yes: "the cause is found. Most of the backlog belongs to a site whose Solr indexing is switched off" |
| 5 Forms for agents | yes: "an agent can fill in the form through WebMCP, and sending stays with the human" |

**Result: 4 of 4, pass.**

**Changed:** First render with all six takes, the lab blog opening and the ask "Why is our search queue not empty?" (planning thread). Caption rule (part C): line 4 no longer leaves "Apache Solr," as a 1-second cue of its own: "For your own search:" / "Apache Solr, from indexing and facets to finding why a queue is stuck."

**Still weak:** The captioned tester read beat 3's first picture (a news article from the TYPO3 changelog, the record the JSON-LD is built from) as "the wrong page", and the cross-fade of the English and German blog (14 s) as unreadable.

**Takes:** none to record again.

### skills-accessibility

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

### skills-content-modelling

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-content-modelling-917e9bcb.mp4`, 56.60 s, -16.1 LUFS, -1.9 dBTP, LRA 4.6 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 13 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s 31.8 at 19.73 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-content-modelling/f5/`.

**Blind test with captions (case-m2).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-m2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t048s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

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

> All ten frames were there and I opened each one in order.
>
> **1. What is the product?**
> A set of four open-source "skills" for an AI coding agent working on TYPO3 version 14. The frames show the agent is Claude Code. They cover the data side of a TYPO3 site: defining content types, importing records, fixing labels and translation files, and tagging content in bulk. Only two skills are named on screen: `typo3-content-blocks` and `typo3-datahandler`.
>
> **2. Who is it for?**
> TYPO3 developers and integrators who use an AI agent. It suits people who build content elements, migrate data into TYPO3 or clean up an existing site, and who want that done the proper TYPO3 way.
>
> **3. What does one get from it?**
> - You ask for a content element, for example a teaser with a headline, an image and a link. The agent writes one config file, and the element appears straight away in the editor's "new content" wizard.
> - Large imports, such as hundreds of pages from a spreadsheet, go through TYPO3's own DataHandler. The page tree and the reference index stay consistent, and the run reports 0 errors.
> - Editors see proper field labels instead of raw field names, and the XLIFF files have no duplicate ids.
> - Bulk work too big to do by hand gets done, such as tagging a news archive of about 1,250 articles.
> - It is open source, so you can clone the skills and help improve them.
>
> **4. Things I could not read or understand, or that did not make sense**
> - **2s:** The whole backend screenshot is dimmed, as if a grey layer covers it. The site is called "Film run", which I did not understand.
> - **14s:** The config file has "…" in several places, so it is not shown whole. "useExistingField: true" is not explained.
> - **19s:** The new Teaser's description in the wizard reads "Description for Content Element film/teaser". That looks like unfinished placeholder text. The screenshot is also greyed. "scratch TYPO3" in the corner is unclear.
> - **25s:** The tree shows countries and Austrian states, but no cities, so it does not clearly show the spreadsheet import. The last row at the bottom is cut off.
> - **31s:**
>   - The log says "read 490 rows" but "created 576 pages", and the gap is not explained. The per-country counts do add up to 576.
>   - The reference index check ends with a "[WARNING] … Updates: 3". That seems to contradict "the reference index stays right".
>   - The progress bar shows as an empty "[]".
>   - The command lines are faint grey and hard to read.
>   - "GeoNames cities, CC BY 4.0" appears without context.
> - **36s:** This frame shows only the problem: the raw field names "image", "link" and "link_text". None of my frames shows the fixed state with real labels, and no XLIFF file or duplicate id is visible. "labels.xlf of the kickstart" is unclear, because "kickstart" is never explained.
> - **42s:** The frame is almost empty, with only "Tag" being typed in a black screen.
> - **48s:**
>   - The green line says "[OK] Tagged 1255 news", but the table shows "unmatched (0 tags) 4". The caption says 1,251 of 1,255. So the OK line overstates the result.
>   - The terms "Storage PID", "p25/p75", "MM rows" and "filmsite:" are jargon or unexplained.
>   - The flags "--reset --force" sound risky, and nothing explains them.
> - **53s:** There is only an empty "$" prompt. The caption says "Clone the skills", but no repository name or link is visible, so a viewer would not know where to get them.
> - **Overall:** The caption promises four skills, but only two skill names appear in the frames (14s, 25s). The label and tagging scenes name no skill.

**Grade: pass.** In one sentence: Four skills for the data side of TYPO3 v14: content types from one config file, imports through the DataHandler (576 pages, 0 errors), real labels and clean XLIFF, a tagged news archive.

**Pictures only (case-m2).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-m2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t048s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 57 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and opened.
>
> **1. Frame by frame**
>
> - **2 s:** The backend of a TYPO3 14.3.12 site called "Film run", shown dimmed as if fading in. The Layout module is open on the page "Home". Its "Normal" column holds one content element, "Teaser" ("Film teaser: a headline, an image and a link"), with a test-card image and the link text "Read the story". Nothing has been done yet. This is the starting point, or a preview of the result.
> - **8 s:** The same backend screen, now at full brightness and slightly zoomed. It still shows the finished teaser element on Home. I cannot tell whether anything new has happened since 2 s, because the screen is the same.
> - **14 s:** A prompt reads "A teaser: headline, image and link.", labelled "typo3-content-blocks · One config file". Below it is a YAML definition named `film/teaser` with the fields header (an existing field), image (File), link (Link) and link_text (Text). The teaser content type has been defined in one config file.
> - **19 s:** The same prompt, labelled "scratch TYPO3 14.3.12 · New Page Content". It shows TYPO3's new-content picker, where "Teaser" ("Description for Content Element film/teaser") is listed under "Typical page content". The new content type is registered and editors can choose it. Its description is still the generic default text.
> - **25 s:** A new prompt reads "Build a page tree from this spreadsheet.", labelled "typo3-datahandler · A page tree". A page tree shows countries (Czechia, Switzerland, Austria), with Austria expanded into its regions (Vorarlberg, Salzburg, Carinthia, Upper Austria, Styria, Lower Austria). A nested page tree now exists in the backend.
> - **31 s:** The same prompt, labelled "Claude Code · scratch TYPO3 · GeoNames cities, CC BY 4.0". A terminal shows an import script reading 490 rows from cities.csv and creating pages for six countries. The highlighted line reads "created 576 pages, DataHandler errors: 0". A reference index update follows (577/577, 100%). The import has finished with no errors.
> - **36 s:** A prompt reads "Editors see raw field names.", labelled "Teaser · labels.xlf of the kickstart". It shows the teaser's editing form, whose fields are labelled with the raw identifiers "image", "link" and "link_text". The fields hold f3-teaser-photo.jpg, https://typo3.org/ and "Read the story". This frame points out a problem: the editor sees technical field names instead of readable labels. I cannot tell whether a fix is shown later, because no later frame returns to this form.
> - **42 s:** An almost empty dark screen with "Tag" being typed into the prompt field. This is a transition into the next task, so nothing has been achieved yet.
> - **48 s:** The prompt reads "Tag our news archive.", labelled "Claude Code · scratch TYPO3 · 1,255 news". A terminal runs `filmsite:news:assign-tags --reset --force`, which creates 55 tags through DataHandler and loads 1255 news items. A highlighted statistics box shows a median of 5 tags per item, a maximum of 10, an average of 5.12 and 4 items left without tags. It ends with "[OK] Tagged 1255 news with 6422 MM rows." The news archive has been tagged.
> - **53 s:** A black screen with only an empty shell prompt (`$`) and a cursor. This looks like the closing or a transition to something further. I cannot tell what follows, because nothing has been typed.
>
> **2. The whole video**
>
> The video is a short showcase of an AI assistant (Claude Code, with TYPO3 skills) doing several tasks on a test TYPO3 14 site, one after another. Each task starts from a one-line request in plain language. A teaser content element is built from a single config file and appears in the backend. A spreadsheet of cities becomes a page tree of 576 pages with no errors. Raw field names in the editing form are pointed out as a problem. A news archive of 1,255 items is tagged automatically. The video shows each result as proof that the request was carried out, then ends on an empty prompt.

| beat | read from the pictures |
|---|---|
| 2 One config file | yes |
| 3 A page tree | yes: "the import has finished with no errors" |
| 4 Labels, not field names | no: the sampled frame is the "before" form; "I cannot tell whether a fix is shown later" |
| 5 A tagged archive | yes |

**Result: 3 of 4, pass.**

**Changed:** Nothing (new pictures from F3 round 3: the wizard and the page module).

**Still weak:** Beat 4: the labelled form follows the raw one by about a second; the sampled frame catches the raw one (as in round 1). Showing the labelled form first would put the result before its problem; left as it is.

**Takes:** none to record again.

### skills-design-system

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-design-system-79c66abe.mp4`, 55.20 s, -16 LUFS, -1.8 dBTP, LRA 5.2 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 11 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s -27.2 at 25.17 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-design-system/f5/`.

**Blind test with captions (case-d9).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-d9/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t019s.jpg, frame05_t024s.jpg, frame06_t030s.jpg, frame07_t035s.jpg, frame08_t041s.jpg, frame09_t046s.jpg, frame10_t052s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 55 seconds long.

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

> All ten frames were there and I opened each one.
>
> **1. What is the product?**
> A set of four open-source "skills" for AI coding agents, used on TYPO3 sites. They are built around Desiderio, which looks like a TYPO3 package of content elements styled with shadcn. The skills do four jobs:
> - Check that the content elements use design tokens and no hard-coded colours.
> - Build a style-guide page for the site, with a design.md file, a tokens.json file and a one-page PDF.
> - Set up a Vite frontend build for the site package.
> - Redraw extension icons so they work in light and dark mode.
>
> **2. Who is it for?**
> Frontend developers and agencies who build TYPO3 version 14 sites and want their design system carried through to the content elements. The opening overlay names the agents it works with: Claude Code, Codex, Cursor and Gemini.
>
> **3. What does one get from it?**
> - Proof that all 244 elements use semantic tokens. The audit shows 0 colour literals.
> - Themes and dark mode that apply to every element.
> - A style-guide page in the site, plus the design.md, tokens.json and a one-page A4 PDF.
> - A working Vite build whose files the site serves.
> - Extension icons that show up in light and dark mode.
> - All of it is open source to clone and improve.
>
> **4. What I could not read or understand, or that did not make sense**
> - **2s:** The title overlay ("Design system and frontend", "For frontend developers who bri… design system into…") sits on top of a washed-out pricing page and is partly hidden. I could not read the full subtitle. A pricing page with €590 to €4,900 plans is also an odd first picture for a film about free, open-source skills.
> - **13s:** The audit shows `templatesWithCollectionIssues: 27` and `templatesWithUndeclaredTopFields: 227`. Nothing explains these non-zero numbers, and they look like problems next to the "all clean" message. The paths (`_skills-f3`, `film-runs`) and the hash `e0537cd9` look like internal working names.
> - **19s:** The caption says "switch the preset or go dark", but the frame shows only a dark pricing page. No switch is shown, and no second preset. The buttons at the bottom are cut off.
> - **24s:** The style guide says "one theme", which seems to contradict switching presets. "Steps present in the implementation (audited_existing)" is jargon that I did not understand.
> - **30s:** The second command is cut off on the right. The PDF itself is never shown, only its file size.
> - **35s:** The command is cut off. The site address changes from `webconsulting-typo3-lab.ddev.site` to `film-skills-design-system.ddev.site` with no explanation. I cannot check the caption's claim that TYPO3 14 no longer bundles frontend assets.
> - **41s:** The screen is almost empty, just a prompt and a cursor, while the caption introduces the icon skill. Nothing is shown.
> - **46s:** Only the "after" icons appear, with no "before" for comparison. I could not tell what "version 14 line style" means from this picture. The bottom half of the panel is empty white.
> - **52s:** Only "git clo" has been typed, so no repository address is visible. A viewer would not know where to get the skills.
> - **Overall:** The film says "four skills" but never names them all. Only `typo3-shadcn-content-elements` appears on screen.

**Grade: pass.** In one sentence: Four skills that carry a design system into TYPO3 v14 content elements: 0 colour literals in 244 elements, a style-guide page with design.md, tokens.json and a PDF, a Vite build, icons for light and dark.

**Pictures only (case-d9).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-d9/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t019s.jpg, frame05_t024s.jpg, frame06_t030s.jpg, frame07_t035s.jpg, frame08_t041s.jpg, frame09_t046s.jpg, frame10_t052s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 55 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one. The frames had no sound and no captions, so everything below comes only from what is on screen.
>
> **1. Frame by frame**
>
> - **2 s:** This is a title card. It sits over a dimmed, light-themed pricing page for "Desiderio" headed "Four plans" (Community €0, Studio €590/year, Agency €1,990/year, Partner €4,900/year). The large overlaid title reads "Design system and frontend", with a subtitle "For frontend developers who bring [a] design system into …" and a tool list: "Claude Code · Codex · Cursor · Gemini". Nothing has been done yet; the film is being introduced.
> - **8 s:** A dark screen with a prompt box. Someone is partway through typing "Do our elements use hard-c…". A question is being asked, with no answer yet.
> - **13 s:** The full question now reads "Do our elements use hard-coded colours?". The header says Claude Code, Desiderio, and a "typo3-shadcn-content-elements audit". An audit script printed a JSON summary, and the highlighted lines say `colourLiterals: 0`, `elements: 244`, `elementsWithColourLiterals: 0`. So all 244 elements were checked and none of them use hard-coded colours. Other counts are also shown, such as 27 templates with collection issues and 227 with undeclared top fields, but they are not highlighted.
> - **19 s:** The same question stays at the top. The Desiderio pricing page from the start now appears in a dark theme at `webconsulting-typo3-lab.ddev.site/content-types/plans-pricing/`. The live page apparently switches to dark mode cleanly, which supports the "no hard-coded colours" result.
> - **24 s:** A new prompt: "Build a style guide for this site." The header shows a scratch TYPO3 14.3.12 install, Desiderio, at `/style-guide`. A "Style guide" page has been built (Design system, Version 2026.1, "one theme, semantic tokens, checked contrast"). It lists colour tokens with hex values (brand, action, link, focus, ink, muted_ink, canvas, surface, border, destructive) and a row of grey steps. The style guide page exists and is live.
> - **30 s:** Same prompt, now in a terminal. `pdfinfo` shows that `overview.pdf` is one A4 landscape page. A loop over the page's download links returns HTTP 200 for `overview.pdf` (48,274 bytes), `design.md` (2,605 bytes) and `tokens.json` (3,468 bytes). So the style guide also offers working downloads: a PDF overview, a design document and a token file.
> - **35 s:** A new prompt: "Set up the frontend build." The header shows vite 8.4.1. `ddev exec npx vite build` reports "10 modules transformed" and "built in 212ms" and writes CSS and JS bundles. A curl check against the site returns 200 for the built `Components.entry-….js` and `Main-….css`. The frontend build works, and the site serves its output.
> - **41 s:** An almost black screen with an empty prompt and cursor. Cannot tell what happened here: it looks like a pause or transition between tasks, but no content is shown.
> - **46 s:** A new prompt: "Our extension icon ignores dark mode." The header names `site_package · Resources/Public/Icons/Extension.svg`. Two panels show a house icon with an orange chimney: dark lines on light, labelled "after · light", and light lines on dark, labelled "after · dark". The icon has been fixed so it adapts to both themes. Only the "after" state is shown, so the "before" cannot be judged.
> - **52 s:** A black screen with `$ git clo` being typed in the middle. This is probably the start of a `git clone`, as a closing call to action or the lead-in to the next part. Cannot tell what is being cloned, because the command is unfinished.
>
> **2. The video as a whole**
>
> This is a short demo film about using an AI coding assistant (Claude Code is named, along with Codex, Cursor and Gemini) on a TYPO3 site called "Desiderio" with a design-system focus. It works through four short tasks, each a typed request followed by proof on screen. An audit finds no hard-coded colours in 244 elements, and the pricing page renders in dark mode. A style guide page is generated with downloadable PDF, Markdown and JSON files. A Vite frontend build is set up and served. An extension icon is fixed for light and dark mode. It ends on a `git clone` command being typed, apparently inviting the viewer to try it.

| beat | read from the pictures |
|---|---|
| 2 Tokens, not colours | yes: "all 244 elements were checked and none of them use hard-coded colours" |
| 3 A living style guide | yes |
| 4 The frontend build | yes: "the frontend build works, and the site serves its output" |
| 5 Icons in v14 style | yes: "the icon has been fixed so it adapts to both themes" |

**Result: 4 of 4, pass.**

**Changed:** Nothing in this round. F3 round 3's audit summary replaced the grep with "12" (round 1's weak spot: no tester now reads raw colours), and the dark switch is now two pictures with the design's dissolve: the largest brightness step within 0.1 s is 27 of 255 (was 135).

**Still weak:** The opening is a pricing page; one tester found it odd for open-source skills.

**Takes:** none to record again.

### skills-code-migration (part B)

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

### skills-proven-site-upgrade (part B)

Decided by the planning thread: at the verdict, a label in the label band saying what "declared" means. Beat 5's two pictures now carry their own labels (the builder's per-picture labels: the label band, then each picture's window title): the footer pair "typo3-upgrade-closure · Nothing unexplained" (as before), the verdict "**declared · differences accepted before the compare**" (APR-005: the footer change accepted as Bootstrap Package 16 before the compare). Not over the evidence: the label sits in the top band, right of the ask chip, and leaves after 2.2 s for the window title. The Before/After band on the footer pair is unchanged.
Rendered again: `skills-proven-site-upgrade-7ade33ff.mp4`, 52.17 s, -16.1 LUFS, -1.7 dBTP, LRA 5.5: **the same length, loudness, peak, LRA, last word and voice gaps as before**. The captions changed in one place, on purpose (part C of the round): line 4, "The agent upgrades the site from version 12 or 13 to 14.3 in DDEV, step by step.", is one two-line cue instead of a cue and a "step by step." of its own; 11 cues, times of all others unchanged; German and Hungarian of that cue shortened to fit two lines ("Der Agent hebt die Website in DDEV schrittweise von 12 oder 13 auf 14.3.", "Az ágens DDEV-ben lépésenként frissíti a webhelyet 12-ről vagy 13-ról 14.3-ra."), the film's old translated transcript entry replaced in the three memories.
Review loop on the changed beat: the label is in from 40.7 s with the verdict, readable at 36 px; largest step within 0.1 s -9; no still stretch; no end silence. Stills: `reviews/skills-proven-site-upgrade/stills/05b-differences-accepted-before-the-compare-045002ms.png`.

# Round 4 (2026-12-05, evening): the four hub films

Rules as before. Each render was started only when the 1-minute load was 12 or less; the load-wait gave up after 20
minutes once (the second `agentic-skills` render ran at about 18 load). One render loop hit the tool's 30-minute
background limit while it was waiting for the load and was restarted. No pipeline file changed in this round.
`node --test Tests/JavaScript/`: 40 of 40 pass; `verify-film-lines.mjs`: 593 lines, 0 problems.

## Result

| Film | Length | Loudness / true peak | Bed | Blind test with captions | Pictures only | Takes |
|---|---|---|---|---|---|---|
| lab-overview | 55.9 s of 60 | −16.1 LUFS / −1.8 dBTP | calm | pass | pass | none |
| ai | 54.1 s of 60 | −16.1 / −1.9 | focus | pass | pass | none |
| agentic-skills | 54.3 s of 65 | −16.1 / −1.9 | focus | pass | pass | none |
| redaktion | 56.4 s of 90 | −16.1 / −1.8 | calm | pass | pass | none |

Every film:
- 0 failing checks and every line with its take (7, 7, 6 and 9 lines).
- With the bed's other take (`calm-2` or `focus-2`) the sound checks pass as well.
- No flash (largest brightness step within 0.1 s: 37 of 255), no still stretch without voice, no silence at the
  end.
- Captions in en, de, zh and hu: 70 caption texts and 9 film texts were added to the three memories.

**The new pronunciation entries** (`MTUG` → "em tug", `TYPO3camp` → "typo three camp"): after them, every skill film
and every other hub film still reports all its lines as recorded (`render-films.mjs --remake --list`). No line
changed because of them.

**The bed of `lab-overview`.** I chose **`calm`**. I cannot listen, so I measured the two chosen takes:

| Take | Loudness range | Spectral centroid |
|---|---|---|
| `calm-1` | 4.9 LU, steady | 1.56 kHz, the brighter |
| `focus-1` | 15.2 LU, swelling | 0.99 kHz |

- `calm` is the closest of the two to the `bright` the specification asked for.
- It sits evenly under a seven-line tour.
- It is the hub factory's own default.
- It makes the two overview films for clients and editors (`lab-overview`, `redaktion`) share a bed, while the two
  developer-facing hub films (`ai`, `agentic-skills`) share `focus` with the skill films.

The film rendered with `calm-1` at −16.1 LUFS, −1.8 dBTP; with `calm-2`, −16.0 / −1.8.

**Label band.** The hub films have no ask chip. Every picture carries its own label ("eyebrow · head", 36 px in the
band), followed by its window title. The testers used the labels to name the beats ("For editors · Nothing saved
before approval", "Website tools · Powermail forms", "Typewright · TYPO3's element wizard"), so the band does the
chip's work.

**Fixed.**
1. `lab-overview`: `music: 'bright'` → `'calm'` (above).
2. `agentic-skills`: the upgrade verdict's label is now "typo3-upgrade-closure · declared: accepted before the
   compare" (was "An upgrade, proven"). Both testers read "0/360 identical … 360 declared … proof identical" as a
   contradiction, the question the planning thread already answered in skills-proven-site-upgrade's label. The film
   was rendered again; length, loudness, peak, LRA and voice gaps are unchanged, and the captions are unchanged.

**Pictures to capture again** (as announced; the testers saw each one):
- the hero's "Download the demo" button (`lab-overview`, both testers);
- the MCP server's "Warning" at "Connection check" (`ai`, both testers);
- the Solr suggestions' file name and the Visual Editor 1.8.0 toolbar (`lab-overview`, not among the sampled
  frames);
- the accessibility result (`agentic-skills`, already the re-run's report, 18:06).

Also seen:
- `lab-overview`: the T3 Ops and CapexOne crops cut the page's left edge ("MORNING, ADMINISTRATOR", "alue").
- `redaktion`: the app window's left edge is cut in two beats.
- `agentic-skills`: the install terminal shows the home path `~/…`, as the run printed it (the plan's
  rule: addresses as they are); the owner may prefer a run from a neutral folder.

**Phone check of `redaktion`** (frames at 390 px wide): every beat is understood from the label, the caption and the
large text, though the labels are only about 7 px tall at that width.
- **Beat 3, the element wizard, is the weakest:** all of the dialog's own words are small German, so only the label
  ("TYPO3's element wizard") and the caption carry it.
- The other six app beats each have one large element that carries them: the tree and cards, the field "Every pair
  of block types in 100 blocks", the German heading of the translation, the thumbnail grid, the article's headline,
  and "33 Änderungen warten".
- Details are in `reviews/redaktion.md`.

## Consistency: the hub block

| Film | Length | Opening | Close | Labels | Terminal type | Captions | LUFS / dBTP / LRA | Bed |
|---|---|---|---|---|---|---|---|---|
| lab-overview | 55.9 s of 60 | 96 px, 2 lines; audience; no clients line | 3.67 s; ends 300 ms after the last word | per picture, 36 px | none | 15 cues, widest 41, shortest 1.38 s | -16.1 / -1.8 / 2.9 | calm |
| ai | 54.1 s of 60 | 96 px, 2 lines; audience; no clients line | 3.49 s; ends 300 ms after the last word | per picture, 36 px | 24–32 | 12 cues, widest 41, shortest 1.78 s | -16.1 / -1.9 / 2.5 | focus |
| agentic-skills | 54.3 s of 65 | 96 px, 2 lines; audience; no clients line | 2.97 s; ends 300 ms after the last word | per picture, 36 px | 24–52 | 14 cues, widest 42, shortest 2.01 s | -16.1 / -1.9 / 3.3 | focus |
| redaktion | 56.4 s of 90 | 96 px, 2 lines; audience; no clients line | 2.08 s; ends 300 ms after the last word | per picture, 36 px | none | 15 cues, widest 42, shortest 1.82 s | -16.1 / -1.8 / 2.6 | calm |

These match the skill films:
- loudness: −16.1 LUFS in every film of both blocks, within 0.1 LU;
- the title size (96 px) and the audience line;
- the label style ("eyebrow · head", 36 px, in the band);
- caption style (at most two lines of 42 columns, four tracks);
- terminal type (commands at 24 px, results at 52 to 30 px);
- the end, 300 ms after the last word;
- the bed's entry and duck (the same `lib/sound.mjs`).

Differences to the skill films:
1. **No clients line under the audience.** By design: the hub factory sets `clients: false`. The skill films' line
   says which agents a skill works with, and the hub films are not about one client. `agentic-skills` is the one hub
   film about coding agents; its opening picture, the hub page, names the four clients itself. **No change.**
2. **Titles on two lines** (skill films: one). The hub titles are longer ("The webconsulting TYPO3 lab", "Typewright,
   a Mac app for TYPO3 editors"). Within the two-line rule; no reason to shorten.
3. **Close length.** The skill films' closes run 2.8–3.1 s. `lab-overview` (3.67 s) and `ai` (3.49 s) type the lab's
   address, which is longer than the clone line; `redaktion` (2.08 s) has a short line. All are under the 4 s rule,
   and the differences follow the line. **No change.**
4. **Shortest cue.** `lab-overview`'s "Website tools:" lasts 1.38 s, like "For your own search:" in
   search-seo-agents: a needed split (the line does not fit two lines of 42 otherwise), above the 1 s rule.
   **No change.**
5. **Bed: `ai` is on `focus`** although the hub factory's default is `calm`. No reason is recorded in its
   specification. It is developer-facing like `agentic-skills`, so `focus` fits the grouping above. **Left as it
   is; the planning thread may want it stated or changed.**
6. **Loudness range** 2.5–3.3 LU (skill films 4.3–5.5): the hub films' voice runs more continuously, with fewer
   pauses between asks. The level is the same; **no change.**

No difference was found without a reason, except point 5, which is for the planning thread to confirm.

## Per film (round 4)

### lab-overview

Rendered with every take and the `calm` bed (`calm-1`): `lab-overview-4e6eefa6.mp4`, 55.93 s, -16.1 LUFS, -1.8 dBTP, LRA 2.9 LU; with `calm-2` the sound checks pass too. 0 failing checks, every line with its take, 0 decode errors. Captions en, de, zh, hu (15 cues, at most two lines of 42 columns). Not seeded.

Review loop: largest brightness step within 0.1 s -22.5 at 52 s (no flash), no still stretch without voice, no silence at the end. Label band: hub films have no ask chip; every picture carries its own label ("eyebrow · head", 36 px), which both testers quoted to name the beats.

**Blind test with captions (case-h3).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-h3/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t030s.jpg, frame07_t036s.jpg, frame08_t041s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Everything webconsulting builds for TYPO3 version 14 runs in one installation.
[0:06] Agencies and their clients can click through all of it.
[0:11] Website tools:
[0:12] 244 content elements in 15 themes,
[0:16] editing on the page, search and forms.
[0:19] AI tools, with a person approving every change:
[0:23] a chat for editors, skills for coding agents,
[0:26] and safe access for agents from outside.
[0:30] Four products we build and run:
[0:32] T3 Ops for the fleet, Ledger for the books,
[0:36] MedAtlas for medicine shortages,
[0:38] CapexOne Plus for capital projects.
[0:42] Ten website templates, each one a live site you can open.
[0:48] And our strategy for a web where agents are visitors too.
[0:52] Click through the lab, or ask us for a demonstration.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> All ten frames were there, so none had to be skipped.
>
> **1. What is the product?**
> It's a TYPO3 "lab" from webconsulting: one website where you can try everything they build for TYPO3 version 14. It has:
> - **Website building blocks:** 244 content elements, 15 visual themes, editing directly on the page, search and forms.
> - **AI tools:** an editor chat, skills that coding agents can use to upgrade and build TYPO3 sites, and controlled access for outside agents. A person approves every change.
> - **Four of their own software products:**
>   - T3 Ops, a dashboard for monitoring many TYPO3 sites
>   - Ledger, for bookkeeping
>   - MedAtlas, which tracks medicine supply and shortages in Austria
>   - CapexOne Plus, for tracking the value of capital projects
> - **Ten website templates**, each a live site you can open.
> - **A strategy** for a web where AI agents are visitors too.
>
> **2. Who is it for?**
> Mainly agencies that build TYPO3 sites (the first screen says "For TYPO3 agencies"), and also their clients. Some parts are for specific buyers: MedAtlas for healthcare and pharmacy, CapexOne for finance and project controllers (the screen mentions the CFO), and T3 Ops for whoever runs many sites.
>
> **3. What does one get from it?**
> A single place to click through and judge everything before buying. The promise is to ship client sites "in days, not weeks" with ready-made elements and themes that come "free with every release". You also get AI help where a human stays in control, ready-made products for operations, finance and medicine data, and templates to start from. You can download a demo, see the pricing, or ask for a demonstration.
>
> **4. What I couldn't read, didn't understand, or that didn't add up**
> - **t002:** The whole frame is greyed out, probably a fade-in. "PRODUCT FILM" sits cut off at the bottom right.
> - **t008:**
>   - The screen and the caption pitch different things. The screen says "Ship TYPO3 client sites in days, not weeks"; the caption says everything runs in one installation that people can click through.
>   - "Free with every release" next to a "See pricing" button is confusing: what exactly do you pay for?
> - **t013:**
>   - Some theme IDs are cryptic codes ("b4hb38Fyj", "b3IWPgRmI"), while others are readable names ("aurora", "marine").
>   - The address bar shows "…ddev.site", which looks like a local development address rather than a public one.
> - **t019:**
>   - I don't know what the small "Jev" badge means.
>   - Some form names carry a "Powermail 07:" prefix and others don't.
>   - The "–" column has no label.
>   - "Powermail" is jargon I can't explain from the frame.
>   - The last row is cut off ("Powermail 08: Support triage").
> - **t025:** Small faint text above "12 groups, 3 or 4 skills each" is unreadable. The caption mentions an editor chat and a person approving every change, but the frame shows only the skills.
> - **t030:**
>   - The screenshot is cropped on both sides: "MORNING, ADMINISTRATOR" (probably "Good morning"), "Inbox", "TYPO3 versions in us…", "Where your sites are c…".
>   - The numbers don't add up for me: "15 sites at risk" but "3 of 22 healthy". What are the other 4?
> - **t036:** A dark strip at the bottom has partly visible text I can't read.
> - **t041:**
>   - The page is cropped on the left: "alue", "ery approved", "mbers", and a cut-off "ACME" logo.
>   - The product name "CapexOne Plus" from the caption doesn't appear on screen; only the address "capex-one" does.
>   - Number formats are mixed: German "€824.145", "26,3 Mio." and "24,9%" alongside English text.
>   - "38 checked" (2+8+28) plus "19 no baseline" leaves the total number of projects unclear.
> - **t047:** The Parley template advertises "The AI agent…" with "Hire Parley". Without the "Templates" label, a viewer could think webconsulting sells an AI agent called Parley.
> - **t053:**
>   - The address is caught mid-typing ("typo3-lab.webconsulting.a…"), so I can't see how it ends (probably .at).
>   - The caption offers a demonstration, but the frame shows no contact detail or button.

**Grade: pass.** In one sentence: webconsulting's TYPO3 lab: one installation with everything they build for TYPO3 v14 (elements and themes, AI tools with a person approving, four products, ten templates), for agencies and their clients to click through.

**Pictures only (case-h3).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-h3/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t030s.jpg, frame07_t036s.jpg, frame08_t041s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there, and I opened them in order. None were missing.
>
> **1. Frame by frame**
>
> - **2 s:** The landing page of a TYPO3 product, still darkened as if fading in from black. A small tag says "For TYPO3 agencies". The headline reads "Ship TYPO3 client sites in days, not weeks", with a line about 244 content elements and 15 theme presets, and two buttons, "Download the demo" and "See pricing". A label at the bottom right says "PRODUCT FILM". This is the opening title shot; nothing has happened yet.
> - **8 s:** The same page, now at full brightness. The fade-in is done and the pitch can be read clearly. Nothing has been clicked; no pointer or interaction is visible.
> - **13 s:** A themes catalogue, framed as a browser window on a dark background, with the address "webconsulting-typo3-lab.ddev.site/themes/" shown above it. Preset cards ("Olive product system", "Mist dashboard", "Aurora", and below them Marine, Forest, Ember) each show colour swatches, sample buttons, fonts, corner radius, icon set and a "Best for" line. The film has moved from the claim to evidence for the theme presets. Nothing is being changed.
> - **19 s:** A backend list labelled "Website tools · Powermail forms". It shows forms (Callback request, Contact form, Newsletter sign-up, Powermail 07 and 08), each with field counts, the page it is used on "(4 languages)" and the date Dec 5, 2026. It shows that ready-made forms exist and are placed on pages. One badge reads "Jev", which looks odd or truncated; I cannot tell what it means.
> - **25 s:** "AI tools · Agentic skills": a page headed "12 groups, 3 or 4 skills each", with cards such as Proven site upgrade, Upgrade planning and migration, Automated code migration, Content modelling and data, Editor experience, and Design system and frontend. This is a tour stop showing the AI skill catalogue, not a skill being run.
> - **30 s:** "Software · T3 Ops": a monitoring dashboard showing "15 sites at risk", 22 sites, 12 projects, 3 runs in progress, and a ring chart with "3 of 22 healthy". An inbox with 20 items shows a security warning for one site and an "Update staging..." button. It shows the ops product; I cannot tell whether the button gets pressed. The left edge is cropped (the greeting is cut to "MORNING, ADMINISTRATOR").
> - **36 s:** "Software · MedAtlas": a landing page, "Every medicine in Austria and its supply status", with "Book a demo" and "See the strategy". Another product presented; no action.
> - **41 s:** A finance dashboard at ".../software/capex-one/" titled "Value". It shows current NPV, value at risk, capex forecast, portfolio IRR, portfolio ROCE and "38 checked" projects with an on-track/at-risk bar. Another product page. The left edge is cut off here too (the title reads "alue").
> - **47 s:** "Templates · Parley": a landing page for an AI agent ("The AI agent that works with you, not just for you") over a painted desert hero image. It shows the range of templates.
> - **53 s:** A black screen with an address being typed, "typo3-lab.webconsulting.a", and a block cursor. This is the closing call to action, the site's address. It is cut off mid-word in this frame, probably heading for ".at", but I cannot confirm the ending from this frame.
>
> **2. The video as a whole**
>
> This is a short promotional "product film" for a TYPO3 lab or offering aimed at agencies. It opens on the pitch "Ship TYPO3 client sites in days, not weeks" and then runs through quick showcase screens: theme presets, Powermail forms, AI agent skills, three software products (T3 Ops, MedAtlas, Capex One) and a landing-page template (Parley). It ends with the site's web address typed onto a black screen. As far as ten stills show, it is a tour with no visible interaction; screens are presented, not used.

**Result: pass.** In one sentence: A tour of the lab: the pitch, themes, forms, the AI skills, T3 Ops, MedAtlas, CapexOne, a template, then the lab's address. Beats read: Website tools (themes, forms), AI tools (skills), products (T3 Ops, MedAtlas, CapexOne), templates (Parley): each named from its picture and label. The strategy beat was not among the sampled frames.

**Noted:** The hero still shows "Download the demo" (both testers; re-capture planned). "CapexOne Plus" is only in the caption, the page says "capex-one". The T3 Ops and CapexOne crops cut the page's left edge ("MORNING, ADMINISTRATOR", "alue").

**Changed:** `music: 'bright'` → `'calm'` (no `bright` take was chosen; see the report).

**Takes:** none to record again.

### ai

Rendered with every take and the `focus` bed (`focus-1`): `ai-d0dc1a9b.mp4`, 54.15 s, -16.1 LUFS, -1.9 dBTP, LRA 2.5 LU; with `focus-2` the sound checks pass too. 0 failing checks, every line with its take, 0 decode errors. Captions en, de, zh, hu (12 cues, at most two lines of 42 columns). Not seeded.

Review loop: largest brightness step within 0.1 s -26.1 at 28.2 s (no flash), no still stretch without voice, no silence at the end. Label band: hub films have no ask chip; every picture carries its own label ("eyebrow · head", 36 px), which both testers quoted to name the beats.

**Blind test with captions (case-i8).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-i8/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t024s.jpg, frame06_t029s.jpg, frame07_t035s.jpg, frame08_t040s.jpg, frame09_t046s.jpg, frame10_t051s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 54 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] AI can write for your TYPO3 site, review it and act on it.
[0:05] In this lab a person approves every change.
[0:09] For editors: the AI chat proposes a page and waits.
[0:13] Nothing is saved until someone approves it.
[0:16] Skillflow runs review skills on a draft before it is published,
[0:20] and Skillspector checks each skill before it may run.
[0:25] For developers: 61 agentic skills teach coding agents how TYPO3 work is done.
[0:32] For agents from outside:
[0:34] the MCP server and the Abilities registry open TYPO3 within rules you set,
[0:40] and llms.txt tells them what the site holds.
[0:46] Eleven tools, one rule: people stay in charge.
[0:50] Try them in the lab, or ask us for a demonstration.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It's a set of AI add-ons for TYPO3, the content management system, shown in a TYPO3 test lab. The video calls them "eleven tools". The ones I could name are:
>    - an AI chat that proposes changes;
>    - Skillflow, which runs review skills on a draft;
>    - Skillspector, a checker for skills (the screen calls it "Skills Inspector");
>    - 61 agent skills that teach coding agents how to do TYPO3 work;
>    - an MCP server;
>    - an Abilities registry;
>    - an llms.txt file.
>
>    The idea throughout is that AI may suggest and do work, but a person approves every change.
>
> 2. **Who is it for?** TYPO3 teams. That means editors, who use the chat; developers, who use the skills and code tools; and outside AI agents that the team chooses to let in.
>
> 3. **What does one get from it?**
>    - The AI can draft pages, but nothing is saved until a person clicks approve. The example is a "Summer party 2027" page, created as a hidden draft.
>    - Drafts are checked before publishing, for example an SEO review on a staging workspace.
>    - Each skill is checked for risky instructions before it may run.
>    - Developers get skills that do real jobs, such as an upgrade scan that finds outdated code.
>    - Outside agents get controlled access. Each tool and ability is labelled read-only, changes data, low risk and so on, and is limited by permissions.
>    - The site gets a machine-readable summary (llms.txt).
>    - The video ends by inviting you to try it in the lab or ask for a demonstration.
>
> 4. **What I could not read, or what did not make sense:**
>    - **2s:** The title ("AI for TYPO3, with people in charge" and a subtitle about TYPO3 teams) is laid over the chat screenshot and is hard to read.
>    - **8s and 13s:** "Desiderio" is the parent page, but the video never says what Desiderio is. At 13s the "Approval required" heading is cut off at the top.
>    - **18s:** The engine is listed as "nr-llm", which isn't explained. The draft that was reviewed is a page about the MCP server itself, which is a bit circular. The date 2026-09-27 is fine.
>    - **24s:**
>      - The caption says "Skillspector" but the screen says "Skills Inspector", so I wasn't sure they are the same thing.
>      - The right-hand column is cut off ("review (M…", "Verify wheth…", "compatible w…", "skill's conten…").
>      - The skill is marked "enabled" while it shows a "Warning" with 5 findings. That doesn't fit "checks each skill before it may run".
>    - **29s:**
>      - The terminal output is dense and technical.
>      - The command line at the top is faint and cut off ("--root=…/skills-code-migration/tools-v14 --path=instagram").
>      - The label "One skill, one result" sits oddly next to the caption about 61 skills.
>      - The "FALSE+" line is hard to follow without TYPO3 knowledge.
>    - **35s:**
>      - The tab says "Tools 69", but the video speaks of eleven tools.
>      - "Connection check" shows a yellow "Warning", which looks like something is wrong.
>      - The description line and the Effect column are cut off on the right ("…acting backend user and…", "Developm…", "Admin…").
>      - "Access tokens 0" is unexplained.
>    - **40s:** The screen says "13 of 13 shown" abilities. That is another number, next to 61 skills, 69 tools and "eleven tools", and they don't add up to a clear picture. "Surface" and "Risk tier" aren't explained.
>    - **46s:**
>      - The closing title ("AI in TYPO3, with people in charge", an "11 AI tools" label and a subtitle) is laid over the llms.txt text, and both are hard to read.
>      - The opening title at 2s seemed to say "AI for TYPO3", so the two titles don't match.
>      - The llms.txt content describes Desiderio as "shadcn/ui for TYPO3 v14, 244 content elements…". That has nothing to do with the AI tools and adds to the confusion about what Desiderio is.
>      - The URL label at the top right is faded and unreadable.
>    - **51s:** The web address is caught mid-typing ("typo3-lab.webconsultin…"), so the full address is never readable. It also differs from the address shown on the earlier screens (webconsulting-typo3-lab.ddev.site, which looks like a local development address).
>
> All ten frames were present.

**Grade: pass.** In one sentence: AI tools for TYPO3 in the lab (an editor chat, Skillflow, Skillspector, 61 agent skills, the MCP server, the Abilities registry, llms.txt) for editors, developers and outside agents, with a person approving every change.

**Pictures only (case-i8).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-i8/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t024s.jpg, frame06_t029s.jpg, frame07_t035s.jpg, frame08_t040s.jpg, frame09_t046s.jpg, frame10_t051s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 54 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there; none were missing.
>
> **1. Frame by frame**
>
> - **2 s:** An AI chat with a faded overlay on top. Behind it, the chat asks "Shall I proceed?" and shows an "Approval required" box: a draft page called "Summer party 2027" is to be created under "Desiderio". The page would be hidden at first, have no content, and need a person to make it visible. The buttons are "Create new page as draft" and "Cancel". The faded overlay title reads "AI for TYPO3, with people in charge", with the subtitle "For TYPO3 teams: editors, developers and the agents they let in." **Achieved:** the AI has proposed a change and is waiting for approval. Nothing has been created yet.
> - **8 s:** The same approval box, now sharp because the title has faded out. **Achieved:** still waiting. I cannot tell whether anyone clicks a button.
> - **13 s:** The same box shown smaller, with the label "For editors · Nothing saved before approval". **Achieved:** the point being made is that nothing is saved until a person approves. I cannot tell whether the page is ever created, because no frame shows a click or a result.
> - **18 s:** A record headed "Skill run #12: typo3-seo", marked "Success". It ran on 2026-09-27 at 01:14 in the Staging workspace with the nr-llm engine, against the page "MCP Server: connect your AI assistant to TYPO3" (pages:1070). The label reads "Review and checks · Skillflow: a review of a draft". **Achieved:** an SEO skill finished reviewing a draft page in staging.
> - **24 s:** A "Skills Inspector" page for the skill "php-modernization", which is enabled and flagged "Warning" with 5 findings. Two are visible: a "Destructive command" warning about an `rm -rf` of PHPStan cache paths, and an "Autonomy prompt" info note saying an instruction pushes the agent to act without confirmation. **Achieved:** the inspector has scanned the skill's text and flagged risky instructions for a person to review.
> - **29 s:** Terminal output from an extension scanner, labelled "For developers · One skill, one result". The highlighted summary reads: TYPO3 14.3.12, 32 files in 1 package, 10 strong, 4 weak, 1 known false positive, 0 parse errors. Below it are hits in an "instagram" extension, for example the use of PageLayoutView and `GeneralUtility::_GET()`, plus one finding marked as a Core scanner false positive. **Achieved:** an upgrade scan ran and produced a sorted list of findings.
> - **35 s:** The MCP Server backend module on the "Tools" tab, showing 69 tools, 0 access tokens and a "Warning" on the connection check. Each tool is listed with its effect, for example ApplicationInfo marked "Read only" and ApplyShadcnPreset marked "Changes data" and "Admin". **Achieved:** what connected AI clients are allowed to do is listed and labelled. I cannot tell from this frame what the warning is about.
> - **40 s:** An "Abilities registry" page showing 13 of 13 abilities, with filters for category, surface and risk tier. abilities/catalog and abilities/describe are shown as low risk, read-only and idempotent, with the scope abilities:read and no side effects. **Achieved:** each ability is listed with its risk level and scopes.
> - **46 s:** A cross-fade. Underneath is a plain-text Desiderio page: shadcn/ui for TYPO3 v14, 244 content elements, 62 Fluid components, 15 theme presets, GPL-2.0, with a pointer to agents.md. On top, the title "AI in TYPO3, with people in charge" comes back with the line: "An AI chat, one model setup, AI form logic, agent skills and open agent protocols. The chat asks before every write." **Achieved:** the closing summary.
> - **51 s:** A black screen where a web address is being typed: "typo3-lab.webconsultin…" with a cursor. **Achieved:** the end card showing the site address. It is cut off mid-word, so I cannot see the full address.
>
> **2. The whole video**
>
> This is a short promotional film about AI features in a TYPO3 lab site, built around the idea that people stay in charge. It starts with an AI chat that asks for approval before creating a draft page. It then shows review and safety tools: a skill run on a draft, a skill inspector flagging risky instructions, an upgrade scanner's results, and lists of MCP tools and abilities labelled by risk. It ends with the summary line "the chat asks before every write" and the site address.

**Result: pass.** In one sentence: An AI chat that asks before it creates a draft, then review and safety tools (a skill run on a draft, a skill inspector, an upgrade scan, MCP tools and abilities labelled by risk), ending on "the chat asks before every write". Beats read: All: the chat's approval card, Skillflow and Skillspector, the developer's scan, the MCP tools and the Abilities registry, the "11 AI tools" summary.

**Noted:** The MCP server's "Warning" at "Connection check" (both testers; re-capture planned). "Skillspector" on the voice, "Skills Inspector" on the screen. The numbers 11 tools, 61 skills, 69 MCP tools and 13 abilities read as a muddle to the captioned tester.

**Changed:** Nothing.

**Takes:** none to record again.

### agentic-skills

Rendered with every take and the `focus` bed (`focus-1`): `agentic-skills-89633f88.mp4`, 54.28 s, -16.1 LUFS, -1.9 dBTP, LRA 3.3 LU; with `focus-2` the sound checks pass too. 0 failing checks, every line with its take, 0 decode errors. Captions en, de, zh, hu (14 cues, at most two lines of 42 columns). Not seeded.

Review loop: largest brightness step within 0.1 s -37.1 at 10.23 s (no flash), no still stretch without voice, no silence at the end. Label band: hub films have no ask chip; every picture carries its own label ("eyebrow · head", 36 px), which both testers quoted to name the beats.

**Blind test with captions (case-n5).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-n5/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t024s.jpg, frame06_t029s.jpg, frame07_t035s.jpg, frame08_t040s.jpg, frame09_t046s.jpg, frame10_t051s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 54 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Your coding agent knows TYPO3 in general.
[0:03] typo3-skills teaches it how experienced TYPO3 developers do the work.
[0:10] 61 open-source skills in twelve groups,
[0:13] for Claude Code, Codex, Cursor and Gemini.
[0:17] One clone, one install script.
[0:21] Each skill is a whole job:
[0:23] an upgrade checked screen by screen against the old site,
[0:27] an accessibility scan that names the template,
[0:30] a release checked before the tag.
[0:33] They build on the TYPO3 Dev Companion's version-aware knowledge,
[0:37] and on what the community teaches at MTUG and TYPO3camp München.
[0:43] Find a skill in seconds:
[0:45] search, filter by group, copy the install line.
[0:50] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?**
>    typo3-skills is a free, open-source set of 61 "skills" for AI coding agents. A skill is a folder of instructions, references and scripts. The agent loads one when a task matches it. Together they teach the agent how to work with TYPO3 v14. You clone the repository and run one install script, and the skills go into the folders that Claude Code, Cursor, Gemini CLI, Codex and others read. The skills build on the TYPO3 Dev Companion, a local, read-only helper that knows which TYPO3 version you run, and on talks from the TYPO3 community (MTUG, TYPO3camp München). A web page lets you search the skills and filter them.
>
> 2. **Who is it for?**
>    TYPO3 developers and agencies who already use an AI coding agent (Claude Code, Codex, Cursor, Gemini) and want it to work the way experienced TYPO3 people do, not just from general knowledge.
>
> 3. **What does one get from it?**
>    - Ready-made, complete workflows instead of generic answers. The video shows three:
>      - a site upgrade that is checked against the old site, comparing HTTP, page structure and screenshots
>      - an accessibility scan that points to the exact template file and line
>      - a check of a release before it is tagged
>    - A quick install for several agents at once.
>    - A searchable catalogue with filters, plus a ready install line to copy.
>    - Knowledge that follows the installed TYPO3 version and draws on community talks.
>    - The chance to contribute, since it is open source.
>
> 4. **Things I could not read, could not understand, or that did not make sense:**
>    - **2 s:** Two images are blended over each other. A title, "typo3-skills: TYPO3 work, done right", and the line "For TYPO3 developers who work with a coding agent" sit on top of the web page's headline and buttons. At the bottom, a terminal line is cut off and cannot be read.
>    - **13 s / 18 s:** These two frames are almost the same terminal screen. "16 pinned Netresearch skills" is not explained, and I don't know what Netresearch is here. The output also lists "Generic agents" and "Windsurf", but the captions name only four tools, and the box highlights only four. The "twelve groups" from the caption never appear on screen. The clone mentioned in "One clone" is not shown, only the install command. A personal home path (~/...) is visible.
>    - **24 s:** The numbers look like they contradict the claim. The screen says "Visual: 0/360 identical", "DOM: 0/80 identical" and "HTTP/metadata: 1/80 identical". Yet the last line says "HTTP, DOM and visual proof identical". I cannot tell what "declared" means, or what the "loop 140" and "Loop gate" are. To a newcomer it looks like the upgrade failed.
>    - **29 s:** "Axe issue types: 0", but "Template/static findings: 127". It is not clear whether that is good or bad. The labels "15 lines left out" and "108 lines left out" make it feel cut short. "packages/desiderio" is not explained.
>    - **35 s:** The diagram names "Claude Code, Cursor, GitHub Copilot or Codex". The captions say Gemini, not Copilot. The bottom of the diagram is cut off: there are boxes whose text cannot be read. The credit text at the top right is very small. Beyond this one diagram, it is not explained what the Dev Companion is.
>    - **40 s:** The example talk is from 2023, is about TYPO3 v12 and has a German description. The product is pitched for v14, so it looks dated.
>    - **46 s:** Another blend of two images, with doubled and ghosted text. It shows "4 skills for 'upgrade'" and "28 skills for 'upgrade'" at the same time. The right edge is cut off ("Content mode…", "Testing…", "Comma…"), and so is the description of the first result.
>    - **51 s:** Only "$ git" is typed. No repository address or clone command can be seen, so the closing call to "clone the skills" has nothing on screen to act on, at least in this frame. The only repository address appears earlier, in small type in the diagram at 35 s: github.com/dirnbauer/typo3-skills.
>
> All ten frames existed. None were skipped.

**Grade: pass.** In one sentence: typo3-skills: 61 open-source skills that teach coding agents (Claude Code, Codex, Cursor, Gemini) how experienced developers do TYPO3 v14 work, installed by one script, findable in a catalogue.

**Pictures only (case-n5).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-n5/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t013s.jpg, frame04_t018s.jpg, frame05_t024s.jpg, frame06_t029s.jpg, frame07_t035s.jpg, frame08_t040s.jpg, frame09_t046s.jpg, frame10_t051s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 54 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one in order.
>
> **1. Frame by frame**
>
> - **2 s:** Two pictures overlap, so one scene is fading into the next. Underneath is a web page under the breadcrumb "Agentic skills" with the heading "Skills that teach your coding agent TYPO3 v14". It says 61 open-source skills work with Claude Code, Codex, Cursor and Gemini, and has two buttons, "Find a skill" and "Install the skills". On top, fading out, is a title card: "typo3-skills: TYPO3 work, done right" and "For TYPO3 developers who work with a coding agent." A terminal bar labelled "typo3-skills — install.sh" sits at the bottom. So far only the topic has been introduced.
> - **8 s:** The same page, now clear and with no overlay. The bar "typo3-skills — install.sh" is still at the bottom, so the install step seems to be coming next. Nothing has been done yet.
> - **13 s:** A terminal runs `../typo3-skills/install.sh --project-only` in a project called "my-site". It refreshes the lists (61 skills, 16 pinned Netresearch skills) and installs the skills at project level. Each tool gets a tick with "61 skills available": generic agents, Claude Code, Cursor, Gemini CLI, Codex and Windsurf. A box highlights Claude Code, Cursor, Gemini CLI and Codex. It ends in green with "Installation Complete!" At this point the skills are installed for all these agents.
> - **18 s:** The same terminal result, shifted a few pixels, most likely a slow zoom or pan. Nothing new happens; it stays on the finished installation.
> - **24 s:** A Claude Code screen titled "film-upgrade-proof · final compare-all, loop 140". The command `t3u compare-all` compares a baseline (before) with captures taken after. The results:
>   - HTTP/metadata: 1/80 identical, 0 different, 79 declared, 0 missing
>   - DOM: 0/80 identical, 80 declared
>   - Visual: 0/360 identical, 0 different, 360 declared, 0 errors
>   - Loop gate: green
>   - Final line, in green: "HTTP, DOM and visual proof identical; loop gate green", followed by `exit=0`
>
>   So the tool reports that the site upgrade passed its before-and-after proof. One caution: almost all the differences are "declared" (accepted in advance) rather than truly identical, even though the last line says "identical". I cannot tell from the picture what those declared differences are.
> - **29 s:** A file called report.md, shown rendered, dated 2026-12-05 18:06, which looks like an accessibility check. Its summary: 5 URLs and 5 page states scanned, 0 axe issue types, 0 axe occurrences, but 127 template/static findings. One warning is visible: an Input component in `packages/desiderio/.../Input.fluid.html:21` seems to rely on a placeholder instead of a proper label. The finding is that the live pages are clean in the automated (axe) check, but the static check of the templates still flags 127 points. A lot of the report is cut ("15 lines left out", "108 lines left out"), so I cannot tell how bad the rest is.
> - **35 s:** A diagram titled "One line leaves the machine", with the tag "Built on · TYPO3 Dev Companion". It credits Benjamin Kott as the original author and says it was redrawn by webconsulting with a typo3-skills card added. On "your machine", a coding agent (Claude Code, Cursor, GitHub Copilot or Codex) talks to the TYPO3 Dev Companion, which reads docs.typo3.org and TYPO3 services read-only. On the outside, a "NEW" typo3-skills card (61 skills, a github.com link) feeds skills into the agent. The point is to show where the skills fit in the architecture, not to show a result.
> - **40 s:** A web page section on webconsulting-typo3-lab.ddev.site/ai/agentic-skills/ titled "Built on talks from the TYPO3 community". It mentions MTUG (the Munich TYPO3 User Group) and TYPO3camp München. Timeline entry no. 1 is dated 9 October 2023: "Content types with Content Blocks" by Nikita Hovratov, with the related skill typo3-content-blocks. This shows where the skills come from; it is not a result.
> - **46 s:** The skills search panel, mid-transition: two layouts overlap, one says "4 skills for 'upgrade'" and the other "28 skills for 'upgrade'". "upgrade" has been typed in the search box. You can see category chips (Proven site upgrade 4, Upgrade planning and migration 4, Automated code migration 4, and others) and filters. The top result is typo3-upgrade-run by webconsulting, which updates a DDEV TYPO3 site from 12/13 to 14.3 LTS and proves visitors see no difference. A search for upgrade skills is shown. I cannot tell which count, 4 or 28, is the final one.
> - **51 s:** A black terminal with `$ git` typed and the cursor still blinking. Probably the start of the closing call to action, such as a `git clone` of the repo, but the command is not finished, so I cannot tell what follows.
>
> **2. The video as a whole**
>
> The video promotes "typo3-skills", a set of 61 open-source skills that teach coding agents (Claude Code, Cursor, Codex, Gemini and others) how to work with TYPO3 v14. It shows the one-command install, then evidence of what the skills achieve: an upgrade proof the tool reports as passing (with almost all differences declared in advance) and an accessibility report that is clean in the automated check but lists 127 template findings. It closes by placing the skills in the TYPO3 Dev Companion architecture, crediting community talks, demonstrating the skills search, and ending on a terminal where `git` is being typed.

**Result: pass.** In one sentence: The one-command install for several agents, an upgrade proof and an accessibility report as evidence, the Dev Companion diagram and the community talks, the skill search. Beats read: All: install, upgrade proof, accessibility report, where the skills come from, the finder.

**Noted:** Both testers read "0/360 identical … 360 declared … proof identical" as a contradiction (fixed below). The install terminal shows a home path (`~/…`, the run as it ran; R-rule "addresses as they are"); the Dev Companion diagram names "GitHub Copilot" where the voice names Gemini (it is Benjamin Kott's diagram); the finder dissolve shows "4 skills" and "28 skills" at once.

**Changed:** The upgrade verdict's label is now "typo3-upgrade-closure · declared: accepted before the compare" (was "An upgrade, proven"): the same meaning the planning thread gave the verdict in skills-proven-site-upgrade; rendered again, sound and timing unchanged (see the numbers).

**Takes:** none to record again.

### redaktion

Rendered with every take and the `calm` bed (`calm-1`): `redaktion-8c07bed2.mp4`, 56.44 s, -16.1 LUFS, -1.8 dBTP, LRA 2.6 LU; with `calm-2` the sound checks pass too. 0 failing checks, every line with its take, 0 decode errors. Captions en, de, zh, hu (15 cues, at most two lines of 42 columns). Not seeded.

Review loop: largest brightness step within 0.1 s -22.9 at 54.1 s (no flash), no still stretch without voice, no silence at the end. Label band: hub films have no ask chip; every picture carries its own label ("eyebrow · head", 36 px), which both testers quoted to name the beats.

**Blind test with captions (case-w2).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-w2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Typewright is a Mac app for TYPO3 editors.
[0:03] Write, translate and prepare whole pages,
[0:06] and TYPO3 still decides what goes live.
[0:11] It shows your pages the way TYPO3 builds them:
[0:14] the page tree, and each element as a card.
[0:18] New elements come from TYPO3's own wizard,
[0:21] in the groups your site defines.
[0:24] Every field TYPO3 defines is there,
[0:27] and you type straight into it.
[0:30] Translations are written in the same form, field by field.
[0:34] The media library shows the folders and files TYPO3 already has.
[0:40] News articles get their text, images and videos in one window.
[0:45] Before anything goes live,
[0:46] every change waits for review, and TYPO3 publishes it.
[0:51] Typewright, by webconsulting. Ask us for a demonstration.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> All ten frames were there and I opened each one in order.
>
> **1. What is the product?**
> Typewright, made by webconsulting. It's a desktop app for macOS, still marked "macOS beta", that works on the content of a TYPO3 website. In the app you can browse the page tree and edit content elements as cards. You can add new elements through TYPO3's own element picker, fill in every field and translate field by field. It also lets you manage the media library and edit news articles with their images and video. Changes are collected and sent to TYPO3 for review and publishing.
>
> **2. Who is it for?**
> Editors who keep TYPO3 websites up to date, especially on sites with several languages. The interface shown is in German, so German-speaking teams seem to be included. The demo page is aimed at agencies ("Für TYPO3-Agenturen").
>
> **3. What does one get from it?**
> A quieter, native Mac place to write and prepare whole pages, translations, media and news. It still sticks to TYPO3's own structure: the page tree, the element types, the fields and the files already in the system. Drafts stay on your Mac. Nothing goes live until it has been reviewed and TYPO3 publishes it, so you stay in control of what appears on the site.
>
> **4. Things I couldn't read, couldn't follow, or that seemed odd**
> - **2s:** The whole frame is dimmed grey, probably mid-fade. The text is readable but faint.
> - **14s:**
>   - The left edge of the app window is cut off: there is a stray "e" at the top and "po3-" at the bottom.
>   - It isn't clear what the "+3" next to every page in the tree means.
>   - "17/17" on the language tabs isn't explained (probably 17 of 17 elements translated).
> - **19s:**
>   - The category at the bottom of the list ("Footer & Servicebereiche 23"?) is cut off.
>   - The app logo behind the dialog is hidden.
>   - The element descriptions are in small German text that ends in "…", so they are only partly readable.
> - **25s:**
>   - The demo heading "Every pair of block types in 100 blocks" means nothing to an outsider. Its subheader runs off the edge.
>   - Page names in the tree are cut short ("Inline records in th…", "Navigation & Wayfi…").
>   - One sentence says it uses italic emphasis, but it is shown in tiny type and doesn't look italic.
>   - I don't know what the "Schreibfokus" button does.
> - **31s:** Again the left edge is cut off ("tte", "typo3-"). The German translation screen is readable, but the English originals are shown small.
> - **36s:**
>   - The file names are long hash strings.
>   - The text inside the thumbnail images is too small to read.
>   - "631 Dateien … 60 geladen" ("631 files, 60 loaded") is unclear.
>   - The file details at the bottom are cut off.
> - **42s:**
>   - The overlay "Its images and its video" doesn't say whose. I could only assume it means the news article.
>   - The list of allowed file types is too small to read comfortably.
>   - "Me_at_the_zoo.youtube" looks odd as a file name.
>   - The checkbox line at the bottom is cut off.
> - **47s:**
>   - The status badge says "modified" in English inside an otherwise German interface.
>   - The "Bereich" column shows technical table names ("accordion_items", "content_grid_items") that an editor wouldn't understand.
> - **53s:**
>   - The frame is dimmed and shows the TYPO3 backend rather than the app. The labels say this is TYPO3's Publish module, workspace "Typewright Tests".
>   - The "Integrity" column is empty.
>   - The user is called "Film admin".
>   - The closing caption ("Typewright, by webconsulting. Ask us for a demonstration.") starts at 0:51. Even so, this frame shows no end card, logo or contact details, so I couldn't see how to reach them.
> - **Across the video:** The page says "macOS beta" (2s), but the overlay says version 2.4.0 (14s, 47s). A beta at version 2.4 seems a little contradictory.

**Grade: pass.** In one sentence: Typewright by webconsulting, a Mac app (beta) for TYPO3 editors: pages, elements, translations, media and news in TYPO3's own structure; nothing goes live until it is reviewed and TYPO3 publishes it.

**Pictures only (case-w2).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-w2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one.
>
> **1. Frame by frame**
>
> - **2 s:** A web page that is dimmed, probably fading in. The breadcrumb reads Home / Software / Typewright. The title is "Typewright: a calm Mac workspace for TYPO3 content". Above the tagline "Write now. Publish when you are ready." is the label "Software by webconsulting · macOS beta", and below it a short description: write news, build pages, translate, manage images, keep drafts on the Mac and send them to TYPO3 when you decide. At this point the product has only been introduced.
> - **8 s:** The same page at full brightness. Nothing new has happened; the fade-in has simply finished.
> - **14 s:** A cut to the app. The caption reads "Typewright 2.4.0 · macOS · German interface · TYPO3 lab demo content". It shows a page tree for "Desiderio" with sections such as Product, Features, AI and Pricing. The page "Desiderio" is open, with language tabs for English (the original), Deutsch, 中文 and Magyar, each marked 17/17. Below is a list of its 17 content elements, such as a hero section and a video feature, tagged "Übersetzt" (translated). So far the video has shown that the app opens a TYPO3 site and that this page is fully translated.
> - **19 s:** The caption reads "Typewright · TYPO3's element wizard". A "Neues Element" (new element) dialog is open, with a search field, categories on the left and choices such as Text, Text & Bilder, Bilder and Text & Medien. The user is about to add a content element. I cannot tell which one they pick, because no frame shows the choice.
> - **25 s:** The caption reads "Every field of an element". A text element is open for editing, with the heading "Every pair of block types in 100 blocks", a link field, a subheader and a rich-text editor holding formatted sample text. This shows that every field of one element can be edited in the app. I cannot tell from a still whether anything was actually changed.
> - **31 s:** The caption reads "Translating into German, field by field". A section header is open in its German translation, with the heading "Layouts für Artikel und Textseiten". Each field has the English original folded underneath it. The German text is already filled in. I cannot tell whether it was typed during the video or was there before.
> - **36 s:** The caption reads "The media library: folders and files". The "Medien" view shows a folder tree under fileadmin, a grid of thumbnails in "desiderio-styleguide" (631 files) and a detail panel for one selected image. The user is browsing the files and has selected one.
> - **42 s:** The caption reads "Its images and its video". A news list is on the left. On the right is the media section of one record, with three files: two photos and a YouTube video. The first photo is selected and has German alt text: "Zwei Menschen mit Schirm auf einem Weg im Frühlingsregen" (two people with umbrellas on a path in spring rain). This shows that images and video are attached to a record and that the image has alt text.
> - **47 s:** The opening caption is back. The "Freigabe" (approval) screen asks "Bereit für die Freigabe?" (ready for approval?) and says "33 Änderungen warten" (33 changes waiting). It has a "Veröffentlichen" (publish) button and a list of the modified items. So by now there are 33 pending changes. I cannot tell whether the publish button has been pressed yet.
> - **53 s:** The caption reads "webconsulting-typo3-lab.ddev.site/typo3 · Publish · workspace 'Typewright Tests'". This is TYPO3's own backend, in its workspace view, dimmed, probably fading out. It lists items marked "modified" by "Film admin" at 2026-12-05 19:11, under the Typewright page. So the changes made in the app have reached TYPO3 as pending changes in a workspace. I cannot tell whether they have been published live, because the items still show "modified" and no step that publishes them is visible.
>
> **2. The video as a whole**
>
> The video is a short product film for Typewright, a Mac app for editing TYPO3 content. It opens on the product's web page, then tours the app with a German interface: page tree and languages, adding an element, editing every field, translating field by field, the media library, and the images and video on a record. It ends with the approval screen showing 33 pending changes, followed by the same changes waiting in a TYPO3 workspace. The stills do not show whether they were finally published.

**Result: pass.** In one sentence: The product page, then the app (German interface): the page tree and languages, the element wizard, every field, a translation field by field, the media library, a record's images and video, 33 changes waiting, and the same changes in TYPO3's workspace. Beats read: All seven app beats and the TYPO3 workspace were read from the pictures, label and large text; the tester translated the German headings itself.

**Noted:** The window's left edge is cut in two beats ("e", "po3-", "tte"); "macOS beta" on the page and "2.4.0" in the label read as a contradiction; the element wizard's German descriptions are small.

**Changed:** Nothing.

**Phone-sized view (frames scaled to 390 px wide).** The label (≈ 7 px tall at that width) and the caption carry each beat; the app's own text is unreadable at that size, so each beat rests on the label, the caption and the large text:

| beat | understood at 390 px from |
|---|---|
| 2 Pages and elements | the tree and the cards as shapes; label "Page tree, elements as cards" |
| 3 Add an element | **weakest:** a dialog with a list, every word of it small German; only the label "TYPO3's element wizard" and the caption say what it is |
| 4 Every field | the large field "Every pair of block types in 100 blocks" |
| 5 Translate | the large German heading "Layouts für Artikel und Textseiten" with the label "Translating into German" |
| 6 Media | the thumbnail grid; label "The media library" |
| 7 News | the large English headline of the article, then the photos and the video thumbnail |
| 8 Review | the large German "Bereit für die Freigabe? 33 Änderungen warten", label "Review: 33 changes waiting", then TYPO3's list with its "modified" badges |

**Takes:** none to record again.

# Round 5 (2026-12-05, 21:34 to 21:55): the twelve skill films on their pages

## Seeding

The fixture folders were already complete and in the seeder's form (`Resources/Private/Fixtures/Films/<id>/`):
- `film.json` with the same keys as the films seeded before, plus `captions.cueLines`;
- one MP4, one poster, four caption tracks;
- every file named in `film.json`, and nothing else. The render had removed the old files of each id.

**The twelve were already seeded when this round began**, at 20:49–20:50, by another process, not by this worker:
- `fileadmin/films/<id>/` held the current files.
- `sitepackage:films:seed --film=<the twelve> --dry-run` reported **0 changes**.

So this worker did no real seeder run, and there was nothing for a second dry run to confirm. What was done:

1. **A DDEV snapshot** before any write: `f5-films-before-translate-20261205-2135`.
2. **Translations of the twelve pages only:** `sitepackage:content:translate --site=desiderio --pages=<the twelve
   pages>`. It updated 10 rows and 18 fields per language (de, zh, hu): the film elements' alt texts, descriptions
   and transcripts, which the earlier seed had left at their former translations. A second dry run reported 0. Load
   was 7.6 at the time (the limit for this round is 14).
3. **Caches of the twelve pages only:** `cache:flushtags pageId_<uid>` for each. There are no static file cache
   entries for these pages; no full flush.
4. **Solr:** only the twelve pages' queue items were marked changed, and the desiderio index-queue worker (task 2)
   ran until none of them was pending (one round). The English documents already held the new transcripts.

## On the pages

Checked with a Playwright script in Chromium. Each film was opened in four languages (`/`, `/de/`, `/zh/`, `/hu/`),
light and dark, at 390 and 1280 px: 16 page views per film. Once per language at 1280 px, the film was played at
16× speed to its `ended` event. axe ran in English and German (WCAG 2.0, 2.1 and 2.2 A/AA rules).

| Film | Page | Length shown | Caption tracks | Views passing | axe en / de |
|---|---|---|---|---|---|
| skills-accessibility | /ai/agentic-skills/accessibility/ (uid 8532) | 50.06 s; played to 50.07 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-code-migration | /ai/agentic-skills/code-migration/ (uid 8527) | 57.41 s; played to 57.41 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-content-modelling | /ai/agentic-skills/content-modelling/ (uid 8528) | 56.59 s; played to 56.60 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-design-system | /ai/agentic-skills/design-system/ (uid 8530) | 55.19 s; played to 55.20 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-editor-experience | /ai/agentic-skills/editor-experience/ (uid 8529) | 49.40 s; played to 49.40 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-proven-site-upgrade | /ai/agentic-skills/proven-site-upgrade/ (uid 8525) | 52.17 s; played to 52.17 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-release-open-source | /ai/agentic-skills/release-open-source/ (uid 8536) | 49.13 s; played to 49.14 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-search-seo-agents | /ai/agentic-skills/search-seo-agents/ (uid 8533) | 56.30 s; played to 56.30 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-security-operations | /ai/agentic-skills/security-operations/ (uid 8534) | 57.31 s; played to 57.31 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-testing-quality | /ai/agentic-skills/testing-quality/ (uid 8535) | 46.54 s; played to 46.54 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-upgrade-planning | /ai/agentic-skills/upgrade-planning/ (uid 8526) | 50.84 s; played to 50.84 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |
| skills-v14-development | /ai/agentic-skills/v14-development/ (uid 8531) | 49.23 s; played to 49.24 s in en, de, zh, hu | en, de, zh, hu; the page language default and showing in all four | 16 of 16 | 0 / 0 |

Checked in every view:
- **The film's files:** HTTP 200; exactly one video of the film; its MP4 and poster are the current files.
- **Tracks:** four (en, de, zh, hu); the page language's track is `default` and is the one showing.
- **Length:** the media duration equals `film.json` to the millisecond.
- **Texts in the page's language:** the aria label and the section's lead text, and the alt text of the video and
  of the poster file reference, checked in the database for all four languages.
- **Layout:** no horizontal overflow, no console error.
- **Position:** the video section comes straight after the first content element, as the database's sorting puts
  it, and no element appears twice.

The posters and tracks of four films carry an older hash in their names: content-modelling's tracks, and
design-system's tracks and poster; editor-experience's and security-operations' posters. These are byte-identical
to the new renders (checked with `cmp`), and the seeder reuses a file with the same content. The film shown is
the new one.

## Old files

Before cleaning, `fileadmin/films/` held 6 to 13 unused files per film: 99 in total, from the films of 8 November,
the picture refresh of 4 December and the intermediate renders of today. For each one, checked that nothing refers
to it:
- no `sys_file_reference`;
- no `sys_refindex` entry other than the file's own `sys_file_metadata` record;
- no text in the whole database names it (full dump searched; only the `sys_file` rows themselves);
- no Solr core holds a film path;
- the sitemaps and `llms.txt` name none.

**Removed: 99 files,** deleted through TYPO3's file API (`File::delete()`: the file, its `sys_file` record and its
processed files) by a temporary CLI script, `var/f5/delete-old-films.php`. It is in `var/` on the host and in the
container, both ignored by Git, and kept for the hub films. Each film's folder now holds exactly its six files
(72 `sys_file` rows for the twelve).

## Texts that mention a film's length or chapters

Searched:
- the site package's content sources (`Resources/Private/Data/Content`, `Classes`, the language files);
- the translation memories;
- the whole database: the sixteen films' old lengths in four languages, and "chapters" or "in fifteen features".

For the twelve skill films there is nothing left to correct. Their pages say the length only in the alt text,
which now matches.

Found for the hub films: `lab-overview`'s seeded header still reads "Das webconsulting TYPO3-Labor in 59 Sekunden"
(and the other languages). It is its old seeded film; seeding the new film replaces it. The other "… in N seconds"
headers in the lab belong to films outside the sixteen (Agentation, Astryx, the element-group films …) and are
correct for those films. The "ten chapters" texts are about the content-element catalogue, not films.

## The hub films

Not seeded. At 21:53 the capture worker was still rendering:
- `ai` again, started at 21:53;
- `lab-overview` with only its English track (21:51).

Round 3 of `films-f6-hub-films.md` has no results table yet. They will be seeded when that worker is done, the
same way:
- dry run, seed, second dry run;
- translations of their pages, then each page's cache;
- page checks in four languages;
- old files, then the "in 59 Sekunden" header.

# Round 6 (2026-12-05, 22:00 to 22:10): the four hub films on their pages

## The refreshed renders, checked against round 4

The capture worker kept my round-4 files in its scratchpad (`…/0d7ad0ff…/scratchpad/before/<id>/`). Each one's
SHA-256 begins with the hash in its name (the render names files that way), so they are my files, untouched.

| Film | Round 4 → now | Audio stream (md5 of the copied AAC) | Frames | Duration | Captions en, de, zh, hu | Loudness / true peak now (round 4) |
|---|---|---|---|---|---|---|
| lab-overview | `4e6eefa6` → `f09d8e1b` | identical | 1678 = 1678 | 55.933 s = 55.933 s | byte-identical | −16.1 / −1.8 (−16.1 / −1.8) |
| ai | `d0dc1a9b` → `0261c772` | identical | 1624 = 1624 | 54.148 s = 54.148 s | byte-identical | −16.1 / −1.9 (−16.1 / −1.9) |
| agentic-skills | `89633f88` → `ff12a9a8` | identical | 1628 = 1628 | 54.276 s = 54.276 s | byte-identical | −16.1 / −1.9 (−16.1 / −1.9) |
| redaktion | `8c07bed2` → `85140250` | identical | 1693 = 1693 | 56.443 s = 56.443 s | byte-identical | −16.1 / −1.8 (−16.1 / −1.8) |

The worker's claim holds. Comparing frames one per second, the picture changed in the beats it names; on the four
new contact sheets:
- the hero now says "Request a demo";
- the MCP list no longer shows the "Warning" badge;
- the search suggestions, theme presets, finder, llms.txt and edge crops are the corrected pictures;
- the "declared" label of agentic-skills' verdict is unchanged;
- no text is cut at an edge.

Nothing in sound or timing moved.

## Seeding

1. **DDEV snapshot:** `f5-hubs-before-seed-20261205-2201`.
2. **Seeder:** `sitepackage:films:seed --film=lab-overview,ai,agentic-skills,redaktion`. The dry run showed 7 file
   fields, the run changed 7 file fields (7 files imported), and a second dry run reported 0. The films' texts were
   already current: they had been seeded earlier with the round-4 texts, which did not change.
3. **Translations:** `sitepackage:content:translate --pages=2232,2229,8243,8447` updated 14 rows and 25 fields per
   language. Among them are the film elements' headers, alt texts, descriptions and transcripts, including
   lab-overview's former "Das webconsulting TYPO3-Labor in 59 Sekunden". A second dry run reported 0.
4. **Caches:** `cache:flushtags pageId_2232,pageId_2229,pageId_8243,pageId_8447` only.
5. **Solr:** the four pages' queue items re-indexed (desiderio worker); none pending, no errors.

The load was between 4.8 and 8.4 at every step.

## On the pages

Same checks as round 5: four languages, light and dark, 390 and 1280 px, played to the end once per language, axe
in English and German. Two adaptations:
- `/resources` exists in three sites, so the desiderio page (2232) is named explicitly.
- The film position is checked as "rendered order equals database order", because `agentic-skills` and
  `redaktion` sit after a named element, not after the first one.

All 64 views pass. axe finds 0 violations on all four pages in both languages.

`redaktion`'s poster has the older name `redaktion-poster-8c07bed2.webp`: it is byte-identical to the refreshed
poster, and the seeder reused it. The same holds for the four hub films' caption tracks (round-4 names, identical
content).

## Old files

68 unused files of the four ids were deleted, after checking that nothing refers to them:
- no file reference, no reference-index entry other than the files' own metadata;
- no text in the database (full dump), no sitemap, no `llms.txt`;
- nothing in the site package's sources.

They were deleted with the same script through TYPO3's file API. Each folder now holds its six files (28 in all,
since the four hub films' folders hold the current MP4 and poster plus the four reused tracks). The temporary script
`var/f5/delete-old-films.php` has been removed again (host and container).

## Texts around the players

All sixteen pages were searched, rendered, in English and German, plus the whole database: no stated length, no
chapter count and no "in fifteen features" that belongs to a film remains.
- lab-overview's "in 59 Sekunden" header is gone (step 3 above).
- The Typewright page's "Features 1 to 5 of 15" (and German "Funktionen 1 bis 5 von 15") headings describe the
  app's fifteen features in three tabs. They are about the product, not the old film, so they stay.
- Nothing else on the page refers to a length or a number of chapters.

No source had to be corrected.

## Downloads next to the player

No page with one of the sixteen films offers the lab as a download.
- The player's own "Download the video" is the `<video>` element's fallback link, which browsers do not show.
- The only visible "download" wording on the sixteen pages is the Hungarian "Skillek letöltése" on
  `/hu/ai/agentic-skills/`. That is the memory's translation of the hub's "Get the skills" button: it leads to the
  skills on GitHub, which matches the films' "clone the skills". Left as it is.

## All sixteen films on their pages

| Film | Page (uid) | File | Length shown | Tracks | Page checks | axe en / de |
|---|---|---|---|---|---|---|
| lab-overview | /resources/ (2232) | `lab-overview-f09d8e1b.mp4` | 55.92 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| ai | /ai/ (2229) | `ai-0261c772.mp4` | 54.15 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| agentic-skills | /ai/agentic-skills/ (8243) | `agentic-skills-ff12a9a8.mp4` | 54.28 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| redaktion | /software/typewright/ (8447) | `redaktion-85140250.mp4` | 56.44 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-accessibility | /ai/agentic-skills/accessibility/ (8532) | `skills-accessibility-ddf4b72e.mp4` | 50.06 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-code-migration | /ai/agentic-skills/code-migration/ (8527) | `skills-code-migration-5dbf773f.mp4` | 57.41 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-content-modelling | /ai/agentic-skills/content-modelling/ (8528) | `skills-content-modelling-917e9bcb.mp4` | 56.59 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-design-system | /ai/agentic-skills/design-system/ (8530) | `skills-design-system-79c66abe.mp4` | 55.19 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-editor-experience | /ai/agentic-skills/editor-experience/ (8529) | `skills-editor-experience-bb11f22e.mp4` | 49.40 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-proven-site-upgrade | /ai/agentic-skills/proven-site-upgrade/ (8525) | `skills-proven-site-upgrade-7ade33ff.mp4` | 52.17 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-release-open-source | /ai/agentic-skills/release-open-source/ (8536) | `skills-release-open-source-c028e3e6.mp4` | 49.13 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-search-seo-agents | /ai/agentic-skills/search-seo-agents/ (8533) | `skills-search-seo-agents-39b19945.mp4` | 56.30 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-security-operations | /ai/agentic-skills/security-operations/ (8534) | `skills-security-operations-7f3980a5.mp4` | 57.31 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-testing-quality | /ai/agentic-skills/testing-quality/ (8535) | `skills-testing-quality-5757ab05.mp4` | 46.54 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-upgrade-planning | /ai/agentic-skills/upgrade-planning/ (8526) | `skills-upgrade-planning-408a0891.mp4` | 50.84 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-v14-development | /ai/agentic-skills/v14-development/ (8531) | `skills-v14-development-76cb12d5.mp4` | 49.23 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |

# Round 7 (2026-12-05, 22:40 to 23:30): the developer-tools films

Five films: `developer-tools`, `local-models`, `qwen-4-35b`, `inkling-small`, and `hardware` (added during the round).
Not seeded. The load was between 3.9 and 11.2 before every render.

**Shared pipeline file changed:** `lib/captions.mjs`. A caption split without punctuation never falls between two
capitalised words ("Mia's AI | Lab"); its test is in `Tests/JavaScript/FilmCaptions.test.mjs`. Over all twenty voiced
films only `local-models` line 5 changes (it was rendered after the change). All 41 tests pass, and
`verify-film-lines.mjs` checks 632 terminal lines with 0 problems.

## Pronunciations

The three new entries (`Gaumond`, `Ollama`, `llama.cpp`) changed no recorded line of the sixteen finished films:
`--list` shows every line of each recorded.

## Bed

All five use `focus`. They are developer films, so they share the bed with the skill films, `ai` and
`agentic-skills`; `calm` stays with the client and editor films (`lab-overview`, `redaktion`). `hardware` was on
`calm` and was changed. Each film was also mixed with the other take of the bed: within 0.1 LU, no other change.

## The films

| Film | Length | Loudness / true peak | Blind test with captions | Pictures only | Fixed | Needs |
|---|---|---|---|---|---|---|
| developer-tools | 50.7 s of 60 | −16.1 / −1.8 | "Three developer tools for TYPO3 (OpenIDEA with t3-idea, T3 Code, local models) for developers who use AI coding agents." | 10 of 10 frames, every beat | Packages table: crop 0.874, push-in centred, no text cut | Diagram replacement (planned) |
| local-models | 44.8 s of 60 | −16.0 / −1.8 | "A guide to running a model on your own machine (Ollama, Qwen 4 35B) and connecting it to TYPO3, for developers who keep client code local." | every beat | Form crop no longer cuts "Identifier"; "Mia's AI Lab" in one cue | A narrower form capture, if the cut hint "…for this prov" matters |
| qwen-4-35b | 74.95 s of 75 (not finished) | −16.1 / −1.8, but the end check fails: 576 ms of silence | "Qwen 4 35B run locally for TYPO3 work, for TYPO3 developers; it runs, but its TYPO3 14 knowledge must be checked." | every beat | — | Two shorter voice lines (below) |
| inkling-small | 61.9 s of 75 | −16.0 / −1.9 | "A page about running Inkling Small at home, for developers with a 256 GB Mac Studio or two DGX Sparks." | every beat | Both "Two routes" crops: no half-cut heading, source line whole | — |
| hardware | 54.1 s of 75 | −16.1 / −1.8 | "Which of four machines holds which local model and which TYPO3 job each suits, for TYPO3 developers and agencies." | all four highlights and the job table | Bed to `focus`; one German cue shortened | Clearer figures in the diagram for phones (below) |

All four finished films:
- captions in en, de, zh and hu, each cue at most 2 × 42 columns and at least 1.67 s;
- in the review loop, no decode errors, no dead beat and no silent tail;
- no text cut at an edge at the end of any push-in, except `local-models`' form hint "…for this prov", which the crop
  itself cuts.

The terminal numbers match the voice: 35 GB listed and 24 GB in memory (`local-models` and `qwen-4-35b`),
41.20 tokens/s (`developer-tools`, `qwen-4-35b`), and "4 of 10" (`qwen-4-35b`).

Translation memories:
- `hardware`'s 12 cues and the four finished films' title, description and alt text were added in de, zh and hu, with
  no conflict with the `.d` fragments;
- `qwen-4-35b`'s alt text waits for its final length.

## qwen-4-35b: 2.3 s too long for its bed

The recorded film is 74.95 s, not the generator's 72.5 s. The `focus` bed is audible only to 73.55 s (`focus-2` to
71.7 s, `calm` to 73.0 s). So the last 1.4 s have no music, and the close take's own 286 ms of quiet adds to the
300 ms hold. Every beat ends 400 ms after its voice, so no picture time can be taken out.

Proposed voice changes; together about 2.3 s, to about 72.7 s:
- line 3: "With Ollama it is one command. It lists 35 gigabytes; on this 64-gigabyte MacBook Pro it took 24 in memory."
- line 7: "As your coding agent's model, asked about TYPO3 14, it said FLUIDTEMPLATE; the answer is PAGEVIEW."

`focus-2` would still end short at that length; `focus-1` (= `focus.mp3`) fits.

The tests ran on the scored file of 22:51. The opening and the speeds table have been replaced since by another worker
(spec and shots changed at 23:06–23:07). What the testers found:
- `ollama show` says "56.8B" against 35B in the name;
- the card's "37.0 GB" against 35 GB listed (GB vs GiB, not said on screen);
- the old speeds table's date column was cut;
- the R/w grid has no legend.

## hardware at phone size (390 px wide)

How well the label, caption and large text identify each beat:

| Beat | Machine | Bar | Figure |
|---|---|---|---|
| Memory first | none outlined; label and caption explain the bars | yes | the legend "Green: the build's download size" is too small |
| MacBook Pro | yes | yes | "37 GB" just readable; that it is Qwen 4 comes from the caption |
| Mac Studio | yes | yes | yes ("Inkling Small, NVFP4: 170.8 GB" is in the bar) |
| Two DGX Sparks | yes | yes ("≈ 85 GB" on each) | the model split (Inkling Small) is only in the grey line |
| Mac Pro | yes | no: an empty outlined box | "card 24 GB" readable; what fits only in the grey line |
| Job table | yes | — | readable |

At 390 px, the grey line under each row can't be read. After 2.2 s the label leaves, and only the outline and the
small bold name carry the machine.

Suggestion for the diagram's owner:
- write what fits into the bar for every row, as the Mac Studio row does;
- give the Mac Pro's card a fill and its figure.

## Consistency: the developer block

| Film | Length | Opening | Close | Labels | Terminal type | Captions | LUFS / dBTP / LRA | Bed |
|---|---|---|---|---|---|---|---|---|
| developer-tools | 50.7 s of 60 | 96 px, 1 line; audience; no clients line | 2.06 s; ends 300 ms after the last word | per picture, 36 px | 24–52 | 15 cues, widest 40, shortest 1.86 s | -16.1 / -1.8 / 2.4 | focus |
| local-models | 44.8 s of 60 | 96 px, 1 line; audience; no clients line | 1.92 s; ends 300 ms after the last word | per picture, 36 px | 24–52 | 13 cues, widest 40, shortest 1.72 s | -16 / -1.8 / 2.7 | focus |
| inkling-small | 61.9 s of 75 | 96 px, 1 line; audience; no clients line | 2.47 s; ends 300 ms after the last word | per picture, 36 px | close only | 15 cues, widest 39, shortest 2.13 s | -16 / -1.9 / 2.9 | focus |
| hardware | 54.1 s of 75 | 96 px, 1 line; audience; no clients line | 2.57 s; ends 300 ms after the last word | per picture, 36 px | close only | 12 cues, widest 42, shortest 1.67 s | -16.1 / -1.8 / 2.7 | focus |
| qwen-4-35b | 74.95 s of 75 | — | fails the 300 ms end | — | — | 18 cues (computed), no problems | -16.1 / -1.8 / — | focus |

These match the skill and hub blocks in:
- loudness: −16.0 to −16.1 LUFS;
- title size and audience line;
- label style;
- caption form;
- terminal type;
- the close: 300 ms after the last word.

Like the hub films, they have no clients line; the hub factory gives them none.

# Round 8 (2026-12-05, 23:20 to 23:45): the five developer-tools films finished and on their pages

No shared pipeline file was changed this round. The load was between 4.7 and 10.4 at every render and at seeding.

## qwen-4-35b

The three shorter lines (3, 5, 7) are recorded.

- **Render:** `qwen-4-35b-afba4c95.mp4`, 71.74 s (limit 75; the bed is audible to 73.55 s). −16.0 LUFS, −1.9 dBTP,
  LRA 2.5. The film ends 89 ms after the last sound (limit 300).
- **Captions:** 18 cues in en, de, zh and hu. Widest 42/40/42/42 columns, shortest 1.97 s. Four new cue texts and the
  title, description and alt text were added to the memories.
- **Review loop:** clean.
- **Terminal numbers:** 35 GB listed and 24 GB in memory; 41.20 tokens/s; "4 of 10". The speeds table shows the
  lab's 40.1–45.2 tok/s, as the new line 5 says.
- **Speeds table:** at the end of its push-in, the outermost text is 9 px inside the panel's left edge and 14 px inside
  its right edge, with the 96 px frame margin outside that. This is enough. More room would take the rows under 24 px.
- **Blind test with captions:** "Qwen 4 35B, an open model you can run on your own computer, for TYPO3 developers; it
  runs at 40–45 tokens/s but gets only 4 of 10 TYPO3 questions right, so check what it says."
- **Pictures only:** every beat read, including the lab's rows in the speeds table and "4 of 10".

## Picture refreshes: local-models and hardware

Each refresh was compared with its round-7 render:

| Film | Before → after | AAC stream (md5 of the copied stream) | Frames | Duration | Captions en, de, zh, hu |
|---|---|---|---|---|---|
| local-models | `36da7535` → `c0fee851` | identical | 1344 = 1344 | 44.814 s = 44.814 s | byte-identical |
| hardware | `702cf96b` → `9b7899bc` | identical | 1623 = 1623 | 54.105 s = 54.105 s | byte-identical |

I looked at the last frame of every changed beat.
- **local-models:** the new opening, "Memory first" (close to the panel's top and bottom, but whole), the whole
  provider form and the corrected Mia card. Nothing is cut.
- **hardware:**
  - **Rendered twice.** The page worker changed three texts of `hardware-four-machines.svg` (key line, MacBook line,
    Mac Pro line) at 23:23, after the capture worker's render at 23:16.
  - **New render.** I re-rendered that SVG alone, the way `capture/svg-png.mjs` does, and rebuilt the band and 16:9
    canvases. The rebuild reproduces the old canvases pixel for pixel from the old render.
  - **What changed.** Only three text bands, each inside its own row, so the outlines and text sizes hold.
  - **Film and page agree.** The film's diagram and the page's file show the same texts, including:
    - "Green: the build, with the size the page gives."
    - "… Inkling Small does not fit at 4 bits"
    - "llama.cpp; 20.5 GB in memory, the n-gram table stays outside the card"

**hardware at 390 px.** Every bar now carries what fits:

| Beat | Understood from label, caption and large text? |
|---|---|
| Memory first | Partly: the key line is still too small |
| MacBook Pro | Yes |
| Mac Studio | Yes |
| Two DGX Sparks | Yes |
| Mac Pro | Yes (the build name is small) |
| Job table | Yes |

## Seeding

1. **DDEV snapshot:** `f5-devtools-before-seed-20261205-2327`.
2. **Seeder:** the dry run planned 10 creations (video and transcript on each of the five pages). The run created 10
   elements and filled 15 file fields with 30 imported files. The second dry run reported 0 changes.
3. **hardware, after the diagram correction:** the seeder replaced the MP4 and the poster. The caption tracks are
   byte-identical, so it kept them under their `4db6a3c0` names. The first seed's unused MP4 and poster (no
   reference, no index entry) were deleted through TYPO3's file API; the temporary script is removed again.
4. **Translations:** `sitepackage:content:translate --pages=10675,10678,10679,10680,10681`:
   - 10 new records and 25 updated rows per language (the five video elements, their transcripts and the file
     references), 0 missing texts;
   - then 2 synchronised references per language after the `hardware` re-seed;
   - a final dry run reported 0.
5. **Caches:** `cache:flushtags` for the five pages only.
6. **Solr:** the five pages were indexed with no errors. The desiderio worker also indexed the site's two other
   pending items.

Not mine: text element 230859 on the `hardware` page changed at 23:25, before my seed. Another worker changed it.

## On the pages

The checks are those of round 5: four languages, light and dark, 390 and 1280 px, played to the end once per
language, and axe in English and German.

| Film | Page (uid) | File | Length shown | Views | Played to the end | axe en / de |
|---|---|---|---|---|---|---|
| developer-tools | /developer-tools/ (10675) | `developer-tools-8c45279f.mp4` | 50.70 s | 16/16 | en, de, zh, hu | 0 / 0 |
| local-models | /developer-tools/local-models/ (10678) | `local-models-c0fee851.mp4` | 44.81 s | 16/16 | en, de, zh, hu | 0 / 0 |
| qwen-4-35b | …/local-models/qwen-4-35b/ (10680) | `qwen-4-35b-afba4c95.mp4` | 71.74 s | 16/16 | en, de, zh, hu | 0 / 0 |
| inkling-small | …/local-models/inkling-small/ (10679) | `inkling-small-797684b8.mp4` | 61.90 s | 16/16 | en, de, zh, hu | 0 / 0 |
| hardware | …/local-models/hardware/ (10681) | `hardware-9b7899bc.mp4` | 54.11 s | 16/16 | en, de, zh, hu | 0 / 0 |

Notes on the table:
- `developer-tools` and `inkling-small` show 50.70 s and 61.90 s: the browser reports the video stream's length,
  which is 4 and 11 ms longer than `film.json`'s 50.696 s and 61.889 s (audio).
- `hardware`'s tracks carry the older hash; their contents are identical.
- On all five pages the existing order is kept in all four languages, and exactly one video and one transcript were
  added per page and language. No element moved or appears twice.

## The film's place on these pages

- **Wrong on three pages.** On `developer-tools`, `local-models` and `hardware`, the default place puts the film at
  the top of the page, above the page header. The seeder counts only `desiderio_hero…` and
  `desiderio_headersection` as a page's intro; these pages begin with a `desiderio_headerpage`.
  - It should follow the page header: 220906 "Developer tools", 220949 "Local models for TYPO3 work",
    221006 "Four machines for local models".
  - This can be set per film with `"after": {"header": "<page header>"}` in its placement. Alternatively, the
    seeder's intro rule could also accept `desiderio_headerpage`.
  - Not moved.
- **Right on two pages.** On `qwen-4-35b` and `inkling-small`, the film follows the hero with its diagram, at 390
  and 1280 px.
- **Alignment at 1280 px.** On the four reading pages the film's intro (heading and lead) is start-aligned in a left
  column, with the heading's box off-centre above a left-aligned lead. On the hub pages (`developer-tools`, `ai`) the
  same element is centred. This comes from the pages' styling, not the film. At 390 px it looks right.

## All twenty-one films on their pages

The first sixteen rows are as checked in round 6. Their files are still the ones on the pages.

| Film | Page (uid) | File | Length shown | Tracks | Page checks | axe en / de |
|---|---|---|---|---|---|---|
| lab-overview | /resources/ (2232) | `lab-overview-f09d8e1b.mp4` | 55.92 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| ai | /ai/ (2229) | `ai-0261c772.mp4` | 54.15 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| agentic-skills | /ai/agentic-skills/ (8243) | `agentic-skills-ff12a9a8.mp4` | 54.28 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| redaktion | /software/typewright/ (8447) | `redaktion-85140250.mp4` | 56.44 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-accessibility | /ai/agentic-skills/accessibility/ (8532) | `skills-accessibility-ddf4b72e.mp4` | 50.06 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-code-migration | /ai/agentic-skills/code-migration/ (8527) | `skills-code-migration-5dbf773f.mp4` | 57.41 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-content-modelling | /ai/agentic-skills/content-modelling/ (8528) | `skills-content-modelling-917e9bcb.mp4` | 56.59 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-design-system | /ai/agentic-skills/design-system/ (8530) | `skills-design-system-79c66abe.mp4` | 55.19 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-editor-experience | /ai/agentic-skills/editor-experience/ (8529) | `skills-editor-experience-bb11f22e.mp4` | 49.40 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-proven-site-upgrade | /ai/agentic-skills/proven-site-upgrade/ (8525) | `skills-proven-site-upgrade-7ade33ff.mp4` | 52.17 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-release-open-source | /ai/agentic-skills/release-open-source/ (8536) | `skills-release-open-source-c028e3e6.mp4` | 49.13 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-search-seo-agents | /ai/agentic-skills/search-seo-agents/ (8533) | `skills-search-seo-agents-39b19945.mp4` | 56.30 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-security-operations | /ai/agentic-skills/security-operations/ (8534) | `skills-security-operations-7f3980a5.mp4` | 57.31 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-testing-quality | /ai/agentic-skills/testing-quality/ (8535) | `skills-testing-quality-5757ab05.mp4` | 46.54 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-upgrade-planning | /ai/agentic-skills/upgrade-planning/ (8526) | `skills-upgrade-planning-408a0891.mp4` | 50.84 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| skills-v14-development | /ai/agentic-skills/v14-development/ (8531) | `skills-v14-development-76cb12d5.mp4` | 49.23 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| developer-tools | /developer-tools/ (10675) | `developer-tools-8c45279f.mp4` | 50.70 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| local-models | /developer-tools/local-models/ (10678) | `local-models-c0fee851.mp4` | 44.81 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| qwen-4-35b | /developer-tools/local-models/qwen-4-35b/ (10680) | `qwen-4-35b-afba4c95.mp4`; since 6 Dec `qwen-4-35b-7cd62790.mp4` (fact check, `qa5-qwen-fact-check.md`) | 71.74 s; now 73.88 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages; the new file played to the end in 4 languages on 6 Dec | 0 / 0 |
| inkling-small | /developer-tools/local-models/inkling-small/ (10679) | `inkling-small-797684b8.mp4` | 61.90 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages | 0 / 0 |
| hardware | /developer-tools/local-models/hardware/ (10681) | `hardware-9b7899bc.mp4`; since 6 Dec `hardware-c476f364.mp4` (fact check, `qa5-qwen-fact-check.md`) | 54.11 s; now 54.05 s | en, de, zh, hu | 16/16 views, played to the end in 4 languages; the new file played to the end in 4 languages on 6 Dec | 0 / 0 |

# Round 9 (2026-12-05, 23:40 to 23:50): the seeder's intro rule, and the three films moved

## The rule

**Rule:** a film without a place of its own follows the page's intro:
- a page header (`desiderio_headerpage`) at the top of the page, or the hero (`desiderio_hero*`) that directly
  follows such a header, so the film never stands between a header and its hero;
- otherwise, a hero or header section at the top;
- on a page that starts with anything else, the film goes to the top.

The rule goes by element type only. A film that states its own place (`after.header`, `after.film`) is resolved
before it and wins.

**Code** (`Classes/Command/SeedFilmsCommand.php`):
- The decision moved out of the database code into two pure static functions, `anchorOf()` (own place or intro) and
  `introOf()` (the intro rule).
- `elementsOf()` reads the page's elements, in order, with their type and header, in one query.
- The old `intro()` and the header lookup are gone, and the class comment states the rule.
- PHPStan reports no errors on the class and its test.

**Tests** (`Tests/Unit/Command/SeedFilmsPlacementsTest.php`, no database):
- only a hero → after the hero;
- only a page header → after the header;
- page header then hero → after the hero;
- neither (also an empty page) → at the top;
- a header section at the top stays the intro;
- a film's own `after.header` wins over the intro, and an unknown header is reported.

All 51 seeder tests and the lab's unit suite (533 tests) pass.

## Dry run over every film

`sitepackage:films:seed --dry-run`, both for the twenty-one films and for every film the seeder knows, planned
exactly three moves and nothing else:
- `developer-tools` below 220906;
- `local-models` below 220949;
- `hardware` below 221006.

Each moves below its page header; none of the three pages has a hero after its header.

## Seeding the three

- DDEV snapshot `f5-film-place-before-20261205-2344`.
- The seed made 3 moves; the second dry run over all films reported 0.
- Translations: dry run 0. Caches flushed for the three pages only.
- Solr: nothing pending (the moves change no indexed text). The pages stay indexed from round 8, without errors.

## On the pages

| Film | Page | Order | Views | Played to the end | axe en / de |
|---|---|---|---|---|---|
| developer-tools | /developer-tools/ (10675) | page header 220906, film, transcript, then the page as before | 16/16 | en, de, zh, hu (50.70 s) | 0 / 0 |
| local-models | /developer-tools/local-models/ (10678) | page header 220949, film, transcript, then the page as before | 16/16 | en, de, zh, hu (44.81 s) | 0 / 0 |
| hardware | …/local-models/hardware/ (10681) | page header 221006, film, transcript, then the page as before | 16/16 | en, de, zh, hu (54.11 s) | 0 / 0 |

In every view the rendered order equals the database order, with the film second. No other element moved, and
none appears twice; this was compared row by row in all four languages.

# Round 12 (2026-12-06, 05:10 to 06:00): the page-module screenshot, and every film on the site checked

## Which films showed the page-module screenshot

I searched the specs and data of both pipelines for `feature-desiderio-page-module`:
- **The 21 new-design films:** none uses it.
- **The older films:** only the Desiderio feature film (`/features/desiderio/`, page 1073). It did not show the
  German screenshot. It showed an English still of its own (`stills/backend/desiderio-page-module.jpg`, no longer in the
  cache), with "62 Fluid components" and "17 atoms, 37 molecules", and its right column cut at the frame.

Fixed with a picture refresh:
- **Spec:** `films/features.mjs` now names the new showcase screenshot `feature-desiderio-page-module-903906e4.webp`.
- **Focus point:** its entry in `data/focus.json` was the old file's crop, which would have cut the right column again.
  It is now the whole card, `[0.065, 0.016, 0.869, 0.968]`, which the voice describes ("every element shows a preview
  card"). Both columns read in full: "63 Fluid components", "17 atoms, 38 molecules, 4 layouts and 4 organisms".
- **Host copy:** the host's `vendor/webconsulting/desiderio` is a copy from 4 December, not a link, and the film server
  reads Desiderio's images from it. I copied the one new screenshot in.
- **Proof** (`ea8d1590` → `237ac828`): 58.7 s, 1761 frames, the audio stream bit-identical, the English caption track
  identical, `--check-picture` clean. Frames differ only in the shots: the page-module shot, and at shot changes the
  current pipeline's dark veil where the old render blurred bright (as in the wp7 batch).
- **Seeded** with `--pictures-only` (a second dry run reported 0) and checked on the page: 16 of 16 views, played to the
  end in four languages, axe 0 / 0.
- **Old files:** seven unused files of this film were removed through TYPO3's file API.

## Every film on the site checked

**Method:**
- every older film on a page (47, including the templates film), the 21 new films and the Desiderio product film;
- frames every 1.5 s, read with macOS Vision OCR (1829 frames for the older films);
- the spoken text from each film's English caption track;
- both checked against the canon's own forbidden-fact patterns (the ones `content:audit` uses), the brief's names
  (Form Studio, Netresearch / Lufox Digital, no download), the fact checker's table and the canon's values (counts,
  prices, MedAtlas, CapexOne, T3 Ops, Astryx), and versions.

**Spoken errors:** none.
- Every number the voices say holds today: 244, the ten group counts, 15 presets, 17 website tools, 250 elements and
  25 themes, prices, MedAtlas 622 / 287 / 133 / 272, CapexOne 40 h / 3 % / 173, T3 Ops 22 / four times a day / 64,
  fifteen Innesto stats elements, fifteen Skillspector rules, the templates' ten and 237, 299 addresses.
- "by Netresearch" (nr-llm, nr-vault) stays, as the owner wants. `netresearch/nr-llm` and `netresearch/nr-vault` on
  screen are still the packages' Composer names.
- No film speaks of a download of the lab. DOCX Editor's "download the page" is the feature.

**On-screen errors corrected** (all in pictures the pipelines capture themselves):
- **Seven content-types group films** (`-content-editorial`, `-data-dashboards`, `-features-benefits`,
  `-footers-utility-areas`, `-hero-landing-intros`, `-navigation-wayfinding`, `-trust-social-proof`): their element
  stills, captured earlier from the group pages, said "62 (Fluid) components" or "37 molecules".
  - The stills were captured again (`capture-frontend.mjs --only=elements`); the pages are correct now.
  - Each page now has its own film near the top, so the still numbers moved by two. `films/content-types.mjs` names
    the same element types under their new numbers: 70 references, each matched to exactly one still.
- **`themes`:** its home-page stills showed a "Download the demo" button. Captured again (`--only=themes`).
- **`ai`** (new design): its llms.txt picture said "62 Fluid components". Captured again
  (`footage/ai/capture.mjs --only=llms`) and rendered whole with the same takes.

| Film | Old → new | Length | Frames | Audio stream | Captions | OCR of the new film |
|---|---|---|---|---|---|---|
| content-types-content-editorial | 7af1edd2 → 6e493b4a | 33.50 s = | 1005 = | identical | identical | no 62 / 37 / download |
| content-types-data-dashboards | feeec800 → 010279a7 | 35.80 s = | 1074 = | identical | identical | 63 ×3, 38 ×1 |
| content-types-features-benefits | 4d56b461 → aa0d0645 | 31.98 s = | 959 = | identical | identical | 63 ×1 |
| content-types-footers-utility-areas | a78dea21 → baf3aea5 | 33.60 s = | 1008 = | identical | identical | 63 ×2, 38 ×1 |
| content-types-hero-landing-intros | d06212e3 → d25d8d69 | 30.91 s = | 927 = | identical | identical | 63, 38 |
| content-types-navigation-wayfinding | 4323de5a → 4f3b5683 | 33.60 s = | 1008 = | identical | identical | 63 |
| content-types-trust-social-proof | 820b9c0a → e917bcc8 | 32.84 s = | 985 = | identical | identical | 63, 38 |
| themes | 24d5042d → 83f77372 | 53.13 s = | 1594 = | identical | identical | no download button |
| ai | 0261c772 → 820f3275 | 54.15 s = | 1624 = | identical | en, de, zh, hu identical | 63; only 41.1–49.6 s differ |

**Seeding, and a workspace incident.**
- **What happened:** at 05:41:05 the `_cli_` backend user was switched to workspace 4 ("AI Review Test"). It was not me;
  the database cleanup was running then. My `--pictures-only` seed at 05:48 therefore wrote its 64 new references into
  workspace 4 as drafts, and the live pages kept the old films.
- **What I did:** I removed exactly those 64 drafts (workspace 4 again holds only its 6 earlier references) and did not
  touch the user's workspace.
- **After 06:00,** with `_cli_` back in the live workspace, I seeded:
  - the eight films with `--pictures-only`: 16 file fields, second dry run 0, every reference in workspace 0;
  - `ai` with a normal seed (3 file fields), then `content:translate --pages=2229`, which synchronised the references in
    de, zh and hu (0 missing, second dry run 0);
  - caches flushed for the nine pages only.
- **Page checks:** all nine pass 16 of 16 views, play to the end in four languages, axe 0 / 0. The older films keep their
  one English track; `ai` has four.
- **Old files:** 61 unused files of the nine films removed through TYPO3's file API.

**On-screen errors that need new showcase screenshots** (committed in the Desiderio package; their owner re-captures them):

| Screenshot | Film | Shows |
|---|---|---|
| `frontend-feature-llms-txt-agents-md-5e603f90.webp` | llms-txt | "62 Fluid components" |
| `frontend-feature-llms-txt-per-language-052280a8.webp` | llms-txt | "62 Fluid-Komponenten" |
| `feature-llms-txt-source-fields-d15e6c67.webp` | llms-txt | "62 Fluid components" |
| `frontend-feature-solr-dark-mode-bfe145bf.webp` | solr | "17 atoms 37 molecules" |
| `frontend-feature-news-article-cbd5d351.webp` | news | "Download the demo" |
| `feature-visual-editor-search-cf0a8d71.webp` | visual-editor | "Download the demo" |
| `feature-visual-editor-element-library-17a5d6ac.webp`, `-field-chooser-a068f1c8.webp` | Desiderio product film (editing scene) | "Download the demo" (cut) |

**On a page, not in a film:** `/content-types/data-dashboards/` still has the pie chart "The components behind every
element" with "Molecules 37 … Total 62 components" (`desiderio_chartpie`). It needs the Desiderio fixture or the
page's content corrected.

## Every film on the site

| Film | Page | Length | Design | Last rendered | Still untrue on screen or spoken |
|---|---|---|---|---|---|
| agentic-skills | /ai/agentic-skills (8243) | 54.3 s | new (5 Dec) | 2026-12-05 | none found |
| ai | /ai (2229) | 54.1 s | new (5 Dec) | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| developer-tools | /developer-tools (10675) | 50.7 s | new (5 Dec) | 2026-12-05 | none found |
| hardware | /developer-tools/local-models/hardware (10681) | 54.1 s | new (5 Dec) | 2026-12-06 | none found (line 3 voiced again after the fact check, `qa5-qwen-fact-check.md`) |
| inkling-small | /developer-tools/local-models/inkling-small (10679) | 61.9 s | new (5 Dec) | 2026-12-05 | none found |
| lab-overview | /resources (2232) | 55.9 s | new (5 Dec) | 2026-12-05 | none found |
| local-models | /developer-tools/local-models (10678) | 44.8 s | new (5 Dec) | 2026-12-05 | none found |
| qwen-4-35b | /developer-tools/local-models/qwen-4-35b (10680) | 73.9 s | new (5 Dec) | 2026-12-06 | none found (corrected after the fact check; speed-table picture re-captured after the split rows, `qa5-qwen-fact-check.md`) |
| redaktion | /software/typewright (8447) | 56.4 s | new (5 Dec) | 2026-12-05 | none found |
| skills-accessibility | /ai/agentic-skills/accessibility (8532) | 50.1 s | new (5 Dec) | 2026-12-05 | none found |
| skills-code-migration | /ai/agentic-skills/code-migration (8527) | 57.4 s | new (5 Dec) | 2026-12-05 | none found |
| skills-content-modelling | /ai/agentic-skills/content-modelling (8528) | 56.6 s | new (5 Dec) | 2026-12-05 | none found |
| skills-design-system | /ai/agentic-skills/design-system (8530) | 55.2 s | new (5 Dec) | 2026-12-05 | none found |
| skills-editor-experience | /ai/agentic-skills/editor-experience (8529) | 49.4 s | new (5 Dec) | 2026-12-05 | none found |
| skills-proven-site-upgrade | /ai/agentic-skills/proven-site-upgrade (8525) | 52.2 s | new (5 Dec) | 2026-12-05 | none found |
| skills-release-open-source | /ai/agentic-skills/release-open-source (8536) | 49.1 s | new (5 Dec) | 2026-12-05 | none found |
| skills-search-seo-agents | /ai/agentic-skills/search-seo-agents (8533) | 56.3 s | new (5 Dec) | 2026-12-05 | none found |
| skills-security-operations | /ai/agentic-skills/security-operations (8534) | 57.3 s | new (5 Dec) | 2026-12-05 | none found |
| skills-testing-quality | /ai/agentic-skills/testing-quality (8535) | 46.5 s | new (5 Dec) | 2026-12-05 | none found |
| skills-upgrade-planning | /ai/agentic-skills/upgrade-planning (8526) | 50.8 s | new (5 Dec) | 2026-12-05 | none found |
| skills-v14-development | /ai/agentic-skills/v14-development (8531) | 49.2 s | new (5 Dec) | 2026-12-05 | none found |
| agent-nexus | /ai/agent-nexus (2086) | 60.1 s | old | 2026-12-04 | none found |
| agentation | /ai/agentation (1079) | 49.8 s | old | 2026-12-04 | none found |
| astryx | /features/astryx (2079) | 58.2 s | old | 2026-12-04 | none found |
| blog | /features/blog (1072) | 54.8 s | old | 2026-12-04 | none found |
| capex-one | /software/capex-one (8232) | 71.7 s | old | 2026-12-04 | none found |
| content-types | /content-types (1093) | 53.3 s | old | 2026-12-04 | none found |
| content-types-content-editorial | /content-types/content-editorial (664) | 33.5 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| content-types-data-dashboards | /content-types/data-dashboards (666) | 35.8 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| content-types-features-benefits | /content-types/features-benefits (667) | 32.0 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| content-types-footers-utility-areas | /content-types/footers-utility-areas (668) | 33.6 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| content-types-hero-landing-intros | /content-types/hero-landing-intros (669) | 30.9 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| content-types-leads-conversion | /content-types/leads-conversion (665) | 36.5 s | old | 2026-12-04 | none found |
| content-types-navigation-wayfinding | /content-types/navigation-wayfinding (670) | 33.6 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| content-types-people-team | /content-types/people-team (673) | 30.8 s | old | 2026-12-04 | none found |
| content-types-plans-pricing | /content-types/plans-pricing (671) | 33.2 s | old | 2026-12-04 | none found |
| content-types-trust-social-proof | /content-types/trust-social-proof (672) | 32.8 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| context-edit-records | /features/context-edit-records (8182) | 44.3 s | old | 2026-12-04 | none found |
| desiderio | /features/desiderio (1073) | 58.7 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| desiderio-product | / (505) | 91.2 s | own (Desiderio package) | 2026-12-06 | none found (editing-scene screenshots re-made, film rendered 6 Dec, round 13) |
| docx-editor | /features/docx-editor (2081) | 125.3 s | old | 2026-12-04 | backend header in the recorded clips shows TYPO3 14.3.10 (the lab runs 14.3.12). **Not corrected:** the ten recorded clips are no longer on this machine (neither in the cache nor in the repository); re-making them needs Microsoft Word driven on the owner's desktop (`capture-docx.mjs`) and the ten clips' segments re-timed. The label is about 8 px tall in the film |
| easy-workspace | /features/easy-workspace (1071) | 49.6 s | old | 2026-12-04 | none found |
| features | /features (1068) | 75.5 s | old | 2026-12-04 | none found |
| how-we-earn | /pricing/how-we-earn (8341) | 58.4 s | old | 2026-12-04 | none found |
| image-workbench | /features/image-workbench (2082) | 44.1 s | old | 2026-12-04 | none found |
| innesto | /features/innesto (8180) | 61.4 s | old | 2026-12-04 | none found |
| jev | /ai/jev (2083) | 52.2 s | old | 2026-12-04 | none found |
| ledger | /software/ledger (8230) | 57.0 s | old | 2026-12-04 | none found |
| llms-txt | /ai/llms-txt (2087) | 55.3 s | old | 2026-12-06 | none found (screenshots re-made 6 Dec, round 13) |
| mcp-server | /ai/mcp-server (1070) | 49.0 s | old | 2026-12-04 | none found |
| medatlas | /software/medatlas (8231) | 63.6 s | old | 2026-12-04 | none found |
| news | /features/news (8181) | 56.6 s | old | 2026-12-06 | none found (screenshot re-made 6 Dec, round 13) |
| nr-llm-manual | /ai/nr-llm-manual (1309) | 58.3 s | old | 2026-12-04 | none found |
| nr-vault | /features/nr-vault (8183) | 50.8 s | old | 2026-12-04 | none found |
| powermail | /features/powermail (1076) | 51.4 s | old | 2026-12-04 | none found |
| records-list | /features/records-list (1069) | 53.3 s | old | 2026-12-04 | none found |
| sg-apicore | /features/sg-apicore (1080) | 56.2 s | old | 2026-12-04 | none found |
| skillflow | /ai/skillflow (1081) | 46.8 s | old | 2026-12-04 | none found |
| skillspector | /ai/skillspector (2085) | 47.9 s | old | 2026-12-04 | none found |
| solr | /features/solr (1074) | 43.9 s | old | 2026-12-06 | none found (screenshot re-made 6 Dec, round 13) |
| t3-ops | /software/t3-ops (8229) | 63.5 s | old | 2026-12-04 | none found |
| templates | /templates (7930) | 91.2 s | own (webcon_templates) | 2026-12-04 | none found |
| themes | /themes (1311) | 53.1 s | old | 2026-12-06 | none found (corrected 6 Dec, round 12) |
| typo3-abilities | /ai/typo3-abilities (1240) | 47.4 s | old | 2026-12-04 | none found |
| typo3-v14-strategy | /typo3-v14-strategy (1121) | 65.0 s | old | 2026-12-04 | none found |
| usability-slogans | /usability-slogans (8342) | 305.3 s | old | 2026-12-04 | none found |
| visual-editor | /features/visual-editor (2080) | 73.5 s | old | 2026-12-06 | none found (screenshot re-made 6 Dec, round 13) |
| workos | /features/workos (1075) | 49.4 s | old | 2026-12-04 | none found |
| x402 | /features/x402-paywall (1077) | 54.7 s | old | 2026-12-04 | none found |

# Round 13 (2026-12-06, 06:40 to 07:50): the untrue screenshots re-made, the films that show them refreshed

## Pages corrected at their source first

- **`/content-types/data-dashboards/` pie chart** ("The components behind every element"): the fixture
  `desiderio/ContentBlocks/ContentElements/chart-pie/fixture.json` said Molecules 37, so the chart showed "Total 62". It
  now says 38 in both forms (the segments text and `chart_data`); the chart shows 38 and a total of 63, in all four
  languages (memories: the segments string in de, zh and hu). The page was seeded with
  `desiderio:styleguide:seed --pages=/content-types/data-dashboards`; its film stayed.
- **The counts test** (`site_package/Tests/Unit/ContentAudit/DesiderioCountsTest.php`) now reads series:
  - "Label | value" lines in a string, and JSON lists of `{"label", "value"}` with numeric values;
  - each part is compared with the canon, and a series of the four component layers is summed and compared with the
    components count, which is the total the chart states;
  - a new test case covers the old chart (found: 37 molecules and 62 twice each) and the corrected one (clean).
  The suite passes (591), PHPStan clean.
- **The v14 blog post about Desiderio** (`/14/desiderio-finished-typo3-pages-from-244-elements/`, page 2248) said
  "62 Fluid components: 17 atoms, 37 molecules" in its body and description. Corrected in its source
  (`Build/Data/v14-blog/extension-posts.json`) and in the payload, which I edited by hand rather than regenerated: the
  generator would drop the `author_email` lines someone added since. Applied with `content:apply`; second dry run 0.

## The screenshots

Re-made with the showcase's own scripts, from today's lab, at their old sizes:
- `capture-feature-screenshots.mjs --rewrite`, with a one-run English administrator's session, password generated and
  never printed;
- `capture-showcase-screenshots.mjs --rewrite` for the gallery and hero pictures.

The administrator and its session were deleted afterwards, with every row the user left.

| Screenshot | Old → new | Said | Says now |
|---|---|---|---|
| `frontend-feature-llms-txt-agents-md` | 5e603f90 → 2696d5f5 | 62 Fluid components | 63 |
| `frontend-feature-llms-txt-per-language` | 052280a8 → 7af67176 | 62 Fluid-Komponenten | 63 |
| `feature-llms-txt-source-fields` | d15e6c67 → 69a4cef4 | 62 | 63 |
| `frontend-feature-llms-txt-llms` | c6dcc0ac → 81d3438c | 62 | 63 |
| `frontend-feature-solr-dark-mode` | bfe145bf → 31146e1f | 37 molecules | (no count in today's results) |
| `frontend-feature-news-article` | cbd5d351 → 8d8836f7 | Download the demo | today's header |
| `feature-visual-editor-search` | cf0a8d71 → 23103be8 | Download the demo | today's page |
| `feature-visual-editor-element-library` | 17a5d6ac → e630cce5 | Download the demo | today's page |
| `feature-visual-editor-field-chooser` | a068f1c8 → a8716d4f | Download the demo | Request a demo |
| `frontend-feature-agentation-frontend-note` | 2687acec → 70e2f466 | Download the demo | Request a demo |
| `frontend-feature-blog-list` | 5ee060ab → d69aaec1 | Download the demo | today's page |
| `frontend-feature-desiderio-home-hero` | b85b6c67 → 76303610 | Download the demo | Request a demo |
| `feature-ai-assistant-toolbar` | 7addd12f → 733f6769 | Download the demo | 14.3.12, Request a demo |
| `frontend-feature-pricing-dark` | dcf6dbfd → e982b218 | 62 components | 63 |
| `frontend-gallery-toggle-pricing` | 8cab963a → f8b6922b | 62 components | 63 |
| `frontend-hero-lagoon` | e69362e6 → 3c95b392 | 62 Fluid components | Request a demo |

**Beyond the brief's list.** Six screenshots there were also untrue and in use on pages: llms-txt-llms,
agentation-note, blog-list, home-hero, ai-assistant-toolbar and pricing-dark. Two more are named in the showcase code
(gallery-toggle-pricing, hero-lagoon). I re-made them too.

**Details:**
- `frontend-feature-pricing-dark` had no capture definition, so I added one to
  `Build/Data/feature-screenshots.frontend-sites.json` (dark, 1440 × 900, the plans section). Today's page has no
  sticky header, so the new picture starts lower than the old one.
- The Agentation shot needs the user's `agentation_frontend_enabled`, which TYPO3 14 keeps in `be_users.user_settings`
  (not `uc`); it was set for the one-run user only.

**References** brought to the new names:
- the showcase data, fixtures, TypoScript and the product film's `film.html` (`--rewrite`);
- by hand: the lab's film data (`features.json`, `focus.json`, each focus point carried over to the new file, stale
  entries dropped), the film specs, the v14 blog's source and payload, Desiderio's `RetiredScreenshotTest` and the old
  `lab-overview.mjs`.

The dated manifest `feature-screenshots.refresh-20261012.manifest.json` keeps its record. Desiderio's unit suite
passes (1598).

## Pages seeded

- The styleguide seed for the 17 Desiderio pages that showed a replaced picture, translations (0 missing), the three
  Element Library folders (`desiderio:library:seed`), the blog payload, the pages' caches and Solr (21 pages indexed,
  0 errors).
- The seed removed three elements other seeders own, because their markers are not the "Seeded by" form the cleaner
  keeps: Poppy on `/features`, the Netresearch talk and Typewright Connector cards on `/ai`.
  `seed-netresearch-talk`, `seed-typewright-connector` and `seed-poppy` put them back. The 17 pages then had exactly
  the elements, order and languages they had before.
- `seed-poppy` also put its field guide between the hero and the film on `/ai/agent-nexus`. `films:seed` moved the film
  back below the hero; both seeders' dry runs then report 0.
- 45 old screenshot files and the replaced product-film pair were removed from `fileadmin` through TYPO3's file API
  (no live reference; the reference index held only deleted references).

## An incident, and its cause: the container's Desiderio was a stale copy for 24 minutes

- **What happened:** at 06:47:44 the container's `vendor/webconsulting/desiderio` changed from a link to the clone (as
  every other clone is linked) into a real directory holding the released 4.39.0 files. Most likely my copying of
  screenshots into the host's `vendor/webconsulting/desiderio` caused it. On the host that path is a stale copy from
  4 December (not a link), which the film server reads, and Mutagen synced it over the container's link.
- **What ran on the old code:** one command, my styleguide seed of four feature pages at 06:50. Its old cleaner deleted
  their films, and it wrote 14.1.2 and the old screenshots.
- **The fix:** the stale host copy moved aside (scratchpad `vendor-desiderio-stale-host-copy`) and replaced by
  `vendor/webconsulting/desiderio -> ../../packages/desiderio`, like the others. The container follows; the pages were
  seeded again with the right code and the films re-created. All four pages now match their state before 06:50
  exactly.
- **Avoiding it:** never write into the host's `vendor/`; with the link, the film server reads the clone directly.

## The films refreshed

| Film | Old → new | Length | Frames | Audio stream | Captions | New frames |
|---|---|---|---|---|---|---|
| llms-txt | 0917654e → 49f5246f | 55.30 s = | 1659 = | identical | identical | 63 (13 frames), no 62 |
| solr | f7dd1e7f → cfa513be | 43.93 s = | 1318 = | identical | identical | no 37 molecules |
| news | b3d48e1c → 06e8bbab | 56.58 s = | 1697 = | identical | identical | no download button |
| visual-editor | da5d0874 → e5d7bb79 | 73.47 s = | 2204 = | identical | 4 tracks identical | no download button |
| Desiderio product film | 3305dff3 → fa4a3732 | 91.2 s = | 2736 = | identical, −16.1 LUFS, −1.3 dBFS | burned in, as before | changes 41.7–49.8 s (editing scene, "Request a demo"); encoder settling ≤ mse 7 to 58 s; elsewhere ≤ 2 |

- The four older films used `--check-picture` and `--refresh-picture`. Their focus points fit the new pictures
  (checked on frames).
- The product film was rendered with its own script from its assets in the repository; the root page was seeded again
  and the old pair removed.
- All five on their pages: 16 of 16 views, played to the end in four languages, axe 0 / 0, each film directly after
  the hero.
- **Not needed:** the data-dashboards group film does not show the pie chart (its items are other charts). No film
  shows the second batch of screenshots.

**Not done: `docx-editor`.** Its backend header shows TYPO3 14.3.10 inside the ten recorded clips. Those clips are on
neither this machine nor in the repository. Re-making them means running `capture-docx.mjs` again, which drives
Microsoft Word on the owner's desktop for the round trip, and re-timing the ten clips' segments to the voice.

**Seen during the round:** on the `14lts` site the Element Library previews of `herosearch` and `searchheader` answered 500
(2 of 284). They are search elements that use none of these pictures.

**Cause and repair, found in the review afterwards.** It was a leftover of the first incident above. While the
container ran the released Desiderio copy, the `14lts` site built and cached its TypoScript from that copy, which has no
`lib.desiderioSearchUrl`; the two templates from the clone ask for it. Reseeding flushed page caches only, so the old
TypoScript stayed. A full `cache:flush` followed by `cache:warmup --group system` repaired it: both previews answer 200
and send their form to `/14/search`. After a link under `vendor/` has flipped, flush all caches, not only the pages
that were reseeded.

The flip itself had a second cause besides the write to the host copy: the file sync reported conflicts for
`vendor/webconsulting/astryx-typo3` and `vendor/webconsulting/webcon-templates` too, a stale copy on the host against a
link in the container. Both host copies are now links, the sync reports no conflict, and
`Build/Scripts/lab-link.sh --status` names such conflicts on the host from now on.

## The table's last column

68 of the 69 films: none found. `docx-editor`: the 14.3.10 header, for the reason above.
