# Film review: skills-content-modelling

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-content-modelling-290cec5e.mp4`, 95.5 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let TYPO3 developers have a coding agent define content types, write records through DataHandler, fix translations and tag news without breaking a relation.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case04`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 32 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case04/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame32_t093s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] New content types, imported records and translations, without breaking a single relation.
[0:10] Content modelling and data: four skills for TYPO3 v14.
[0:17] Defines content elements, records and page types in one config.yaml each.
[0:25] The teaser shows up in the wizard. An editor fills it in and saves.
[0:33] Creates, changes, translates and deletes records from PHP through DataHandler.
[0:41] Raw INSERTs look fine until the reference index is stale or imported records belong to nobody.
[0:50] Fixes labels and XLIFF files, including plural forms with ICU MessageFormat.
[0:58] A raw label key on screen or duplicate ids after a merge are small bugs that editors see first.
[1:08] Generates thematic tags for EXT:news and assigns them to existing articles by keyword.
[1:17] It is made for archives too large to tag by hand, on TYPO3 v14.3 with georgringer/news 14.
[1:28] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> This is a set of four open-source "agentic skills" for TYPO3 v14, used through Claude Code (typo3-content-blocks, typo3-datahandler, typo3-translations, typo3-news-tags). They let TYPO3 developers and integrators describe in plain language what they want: new content types defined in one YAML file each, bulk record imports through DataHandler that keep references intact, fixed labels and translation files, and tags generated for large news archives.

What it could not read or understand (condensed):

- 6–9 s: hook card shows only content types; narration also names imports and translations
- header labels tiny
- 27 s: backend screenshot small, cut at edges; caption box covers the category list
- 30 s: caption box covers file-extension chips; "Record saved" cut off
- 33 s, 42 s: blurred transitions
- 39–87 s: skills 2–4 only prompt + text cards, no result
- 60–69 s: narration says ICU MessageFormat, screen talks about XLIFF 2.0
- 81–87 s: b13/tag unexplained

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Content modelling and data in 95 seconds”). 1.5–9.7 s: a hook card with the problem (“New content types. Not one broken relation.”) and the line “New content types, imported records and translations, without breaking a single relation.”. The benefit is not said until the title card at 9.7 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 92.0–95.5 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 29.9–32.8 s | dead beat (near-still) | 2.9 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from shot “typo3-content-blocks: one file per conte” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 25.5 s | brightness jump | Mean luma 21 → 127 (Δ +107 on 0–255) in a ~0.3 s cross-fade, from terminal: I need a teaser element with a headline, an image  to shot: typo3-content-blocks: one file per content type; steepest 100 ms step 42. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 33.1 s | brightness jump | Mean luma 138 → 19 (Δ -119 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-content-blocks: one file per content type to terminal: I need to create 500 pages programmatically from a; steepest 100 ms step 67. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-translations. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-content-blocks, typo3-datahandler, typo3-news-tags. That needs new timing, which means new takes while the narration cache is gone. | N |
| 27–30 s | overlap | The caption box covers the content-element wizard and the file-extension chips; "Record saved" is cut at the bottom. | P |
| 95 s | length | 95.5 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 15.0 chars/s (limit 20), shortest cue 4.24 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-content-modelling/narration.json`); loudness -16.1 LUFS integrated, LRA 5.7 LU, true peak -1.0 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-05, the finished film (F5: voice, captions, review loop, blind test)

Rendered with `render-films.mjs --remake --film=skills-content-modelling` from the takes in `~/.cache/lab-films/audio/remake/skills-content-modelling/` and `audio/remake/skills-content-modelling/narration.json`. File `skills-content-modelling-206e2747.mp4` (3,386,581 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-content-modelling/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let developers and integrators have a coding agent define content types, write records through the DataHandler, fix labels and translations and tag news without breaking a relation.

### Render and sound

| | value | limit |
|---|---|---|
| length | 56.60 s, 1698 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 4.6 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.9 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 56.06 s (word timings), film ends at 56.60 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-content-modelling/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -11.2 at 21.53 s; largest within 0.1 s 31.8 at 19.73 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 31.99–34.3 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (10.9–13.5 s, 20.9–23.7 s, 32.0–34.3 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 90). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-content-modelling/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-content-modelling/f5/loop.json`.

### Captions

English from the takes' word timings (`lib/captions.mjs`): 13 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

### Blind test (6547)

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

### What was changed

Nothing.

### Still weak

The tester read the opening (the saved Teaser in the page module) as "before it was asked for": the opening shows the result first by design (R1). Beat 3's `referenceindex:update --check` prints "[WARNING] … Updates: 3" next to the line "stay right" (what the run printed; the three updates are the new pages' own references). Beat 4 at its midpoint frame shows the "before" form; the labelled form follows as its second picture.

### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## 2026-12-05, round 2 of finishing (F5)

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

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/content-modelling/ (uid 8528): length 56.59 s; played to 56.60 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
