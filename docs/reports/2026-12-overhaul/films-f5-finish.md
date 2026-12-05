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
