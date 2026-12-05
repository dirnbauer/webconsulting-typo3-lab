# Film review: skills-design-system

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-design-system-2c46c824.mp4`, 99.5 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let frontend developers have a coding agent turn a shadcn/ui design system into TYPO3 content elements, a style-guide page, a Vite build and v14-style icons.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case01`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 34 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case01/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame34_t099s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] A design system only helps when it reaches the content elements.
[0:07] Design system and frontend: four skills for TYPO3 v14.
[0:15] Turns shadcn/ui presets into Fluid content elements with semantic tokens, previews and seed data.
[0:25] Switch the preset, switch to dark mode: every element follows.
[0:33] Builds an accessible design-system page in your site, with design.md, tokens.json and a one-page PDF.
[0:43] It asks which installation and which page to use before it writes, so nothing lands on a site you did not choose.
[0:52] Sets up Vite 7 for TYPO3 sitepackages, with an entry per content element.
[1:01] TYPO3 v14 removed the core’s own concatenation and compression of frontend assets, so a build tool now does that work.
[1:12] Redraws and migrates extension icons to the v14 line style, for light and dark mode.
[1:21] Heavy, filled icons look foreign next to the v14 core, and a module icon that vanishes in dark mode is a bug.
[1:32] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> This is a set of four open-source "agentic skills" for TYPO3 v14, used with Claude Code. They turn a design system into Fluid content elements, build a living style-guide page, set up a Vite frontend build, and redraw extension icons in the v14 style. It is for TYPO3 developers and agencies who build sitepackages and extensions.

What it could not read or understand (condensed):

- 15 s: transition frame, header smeared
- 18–90 s: step label and "NN · YOU SAY" tiny, low contrast
- 3–6 s: "Tokens are only useful in the elements" assumes the viewer knows design tokens
- 27–30 s: Desiderio pricing page; relation to the skills unclear; preset/dark-mode switch narrated but not visible
- throughout: terminals show only the prompt, never what the agent did
- 33–54 s: design.md, tokens.json, PDF and the style-guide page never shown
- 57–69 s: no Vite config or build output
- 72 s, 84 s: empty background between sections
- 75–93 s: icon section shows no icon, no before/after
- 96–99 s: clone line small

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Design system and frontend in 100 seconds”). 1.5–7.1 s: a hook card with the problem (“Tokens are only useful in the elements.”) and the line “A design system only helps when it reaches the content elements.”. The benefit is not said until the title card at 7.1 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 96.0–99.5 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 29.7–33.1 s | dead beat (near-still) | 3.4 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from shot “typo3-shadcn-content-elements: shadcn/ui” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 89.7–92.3 s | dead beat (near-still) | 2.6 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-icon14: icons that fit the v14 bac” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 24.9 s | brightness jump | Mean luma 21 → 147 (Δ +126 on 0–255) in a ~0.3 s cross-fade, from terminal: These elements have hardcoded hex colours everywhe to shot: typo3-shadcn-content-elements: shadcn/ui as Fluid; steepest 100 ms step 43. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-shadcn-content-elements, typo3-design-system-page, typo3-icon14. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-vite. That needs new timing, which means new takes while the narration cache is gone. | N |
| 27–30 s | overlap/sync | "Switch the preset, switch to dark mode" is narrated, but no switch or dark mode is visible in the shot. | P |
| 72 s, 84 s | dead beat | Empty stage between the sections (blind tester). | P |
| 100 s | length | 99.5 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 14.5 chars/s (limit 20), shortest cue 4.38 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-design-system/narration.json`); loudness -16.1 LUFS integrated, LRA 6.4 LU, true peak -1.4 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/skills-design-system/old/`.

Footage: one clip from the film cache, `wp6e-shadcn-presets` (the typo3-shadcn-content-elements shot, 24.95–32.55 s), was lost with the cache, and it had been recorded by hand (2026-11-04, no script kept). It is now recorded by the pipeline's own script, `capture-frontend.mjs --only=clips` (new, `lib/capture.mjs` `screencast()`), as a visitor on `/content-types/plans-pricing/`: preset midnight → marine → ember → bloom on `body[data-shadcn-preset]`, then the header's colour-scheme menu → Dark. The event times were read off the old film (the colour of the Agency button, the menu and the page's brightness, frame by frame) and mapped back through the spec's `segments` to clip time; the spec was not touched.

| event (clip time) | old film | new recording |
|---|---|---|
| marine / ember / bloom | ≈ 1.77 / 3.47 / 5.35 s | 1.76 / 3.46 / 5.36 s |
| pointer on the toggle, menu click | ≈ 8.2, 8.4 s | 8.13, 8.37 s |
| click on "Dark", page dark | ≈ 10.0 s (film 30.77 s) | 9.88 s (film 30.80 s dark in both) |

Three recordings were needed: the first scrolled to the page's second element, which is now a film element (the pricing table has moved down; the script now looks for the table's heading); the second started the pointer on an earlier "€1,990/year" outside the window; the third and fourth corrected the pointer's timing. Faithfulness: the shot every 0.25 s plus 29.6–30.85 s, and all 11 scene points, old vs new (`compare/pair-*.jpg`, `compare/final4.jpg`): the same view, the same presets at the same moments, the pointer resting on the Agency price, the menu opened and Dark chosen. Accepted differences: the header menu has a "Packages" item; the cards' lower buttons ("Install for free", "Choose Studio") are visible; the menu and the dark transition appear one or two screencast frames later (the recording runs at 7 shots/s because the page is still between the events). The narration "Switch the preset, switch to dark mode: every element follows." is on screen (the audit's finding that no switch was visible no longer holds). The label leaves after it has been read; the poster (taken in this shot) changed with it, and the seeder switched both file fields.

The largest brightness step that remains (−115 at 30.8 s) is the recorded page switching to dark mode, the event the narration names, not a cut. The shot's entry from the dark terminal (+43 at 25.0 s) is now +26 under the veil.

Left as it is: the "You say" terminals show the prompt without an answer; the start and hook cards' text; the near-still beats at 29.7–33.1 s and 89.7–92.3 s; the empty stage at 72 and 84 s; the length (100 s).

```sh
node packages/site_package/Build/Film/render-films.mjs --film=skills-design-system --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=skills-design-system --refresh-picture   # -> skills-design-system-6aa581d7.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-design-system --pictures-only --dry-run   # 2 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-design-system --pictures-only             # 2 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-design-system --pictures-only --dry-run   # 0 changes
```

| | `skills-design-system-2c46c824.mp4` (before) | `skills-design-system-6aa581d7.mp4` (after) |
|---|---|---|
| Frames, duration | 2986, 99.533 s | 2986, 99.533 s |
| Audio stream (md5 of the copied AAC) | 71a26f696d87f83aeff50629f5f1deef | 71a26f696d87f83aeff50629f5f1deef (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 4,592,920 B | 4,223,378 B |
| Largest change of mean brightness within 0.1 s (0–255) | 125.5 at 30.8s | 114.8 at 30.8s |
| Changes of 20 or more within 0.1 s | 4 | 3 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/ai/agentic-skills/design-system/ HTTP 200 {"src":"films/skills-design-system/skills-design-system-6aa581d7.mp4","duration":99.533333,"size":"1920x1080","played":"1.8","tracks":"en:11 de:11 zh:11 hu:11"}`.

## 2026-12-05, the finished film (F5: voice, captions, review loop, blind test)

Rendered with `render-films.mjs --remake --film=skills-design-system` from the takes in `~/.cache/lab-films/audio/remake/skills-design-system/` and `audio/remake/skills-design-system/narration.json`. File `skills-design-system-850c886e.mp4` (3,231,016 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-design-system/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let frontend developers have a coding agent bring a shadcn/ui design system into TYPO3 v14 content elements, a style-guide page, a Vite build and v14-style icons.

### Render and sound

| | value | limit |
|---|---|---|
| length | 55.20 s, 1656 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16 LUFS integrated, LRA 5.2 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 54.69 s (word timings), film ends at 55.20 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-design-system/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -134.7 at 16.67 s; largest within 0.1 s -135.3 at 16.7 s (audit threshold 60 of 255). One step over the threshold: the recorded page switching to dark mode in the preset clip (beat 2), a single step down that the voice names ("go dark"), not a flash; the same step was accepted in the WP7 batch (−115 at 30.8 s in the old film). The specification cannot soften it without cutting the evidence; left for the planning thread to judge.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 19.45–21.79 s, 30.56–32.91 s, 40.34–42.9 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (6.5–9.0 s, 19.4–21.8 s, 30.6–32.9 s, 40.3–42.9 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 114). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-design-system/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-design-system/f5/loop.json`.

### Captions

English from the takes' word timings (`lib/captions.mjs`): 11 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

### Blind test (6547)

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

### What was changed

`music: 'bright'` → `'focus'`. There is no bed `bright` (the beds are `calm` and `focus`); the first render ran voice-only and failed the end-silence check (545 ms of silence after the last word, limit 300 ms). With a bed the music carries through the 0.3 s after the last word and the check passes.

### Still weak

Confirmed by the blind test: beat 2's scan shows "12" and then "0"; without the voice "12" reads as twelve raw colours (they are `&#` entities). The largest brightness step of all five films is here (see the review loop): the recorded page switching to dark mode, which the voice names.

### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## 2026-12-05, round 2 of finishing (F5)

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

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/design-system/ (uid 8530): length 55.19 s; played to 55.20 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
