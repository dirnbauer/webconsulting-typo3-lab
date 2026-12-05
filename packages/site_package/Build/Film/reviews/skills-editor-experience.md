# Film review: skills-editor-experience

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-editor-experience-ded3856a.mp4`, 91.8 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let integrators have a coding agent set up on-page editing, workspaces, record views and CKEditor 5, so editors work on the page instead of in forms.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case09`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 31 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case09/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame31_t090s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] Editors want to click into the page and type, not fill in forms.
[0:08] Editor experience: four skills for TYPO3 v14.
[0:14] Prepares templates so editors click into the page and type, with every output traceable to its record.
[0:23] In the Visual Editor: click the headline, type, save. The record is updated.
[0:31] Prepares content in a workspace, then reviews and publishes it, with the file traps named.
[0:39] A preview that shows the live page, or images that lose their references on publishing, are the usual surprises.
[0:49] Shows records as grid, teaser, timeline or board views in the Records module, set in TSconfig.
[0:58] Grid, timeline, catalogue: editors switch views, and nothing in core is patched.
[1:06] Configures RTE presets and builds CKEditor 5 plugins for TYPO3.
[1:14] CKEditor 5 is a complete rewrite with no compatibility layer for version 4, so old plugins need a plan.
[1:24] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> These are four open-source "agentic skills" for TYPO3 v14 that run in Claude Code (the terminal reads "Claude Code · ~/projects/acme"). The four are typo3-visual-editor, typo3-workspaces, typo3-records-list-types and typo3-ckeditor5, and they are for developers and integrators who set up TYPO3 so editors can type straight on the page, prepare content and publish it when ready, see records as cards or timelines, and get a well-configured rich-text editor.

What it could not read or understand (condensed):

- 24 s: lower third mid-fade; sidebar text tiny; user name cut
- 27–30 s: sidebar cropped; caption covers footer; "Workspace: LIVE"
- 36–48 s: workspaces section only prompt + cards, no review/publish
- 60–63 s: German demo content; caption hides the second timeline entry; teaser/board views and TSconfig not shown
- 66 s, 84 s: transition frames
- 69–81 s: CKEditor section only prompt + cards
- chapter label tiny

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Editor experience in 92 seconds”). 1.5–7.6 s: a hook card with the problem (“Editors want to click and type.”) and the line “Editors want to click into the page and type, not fill in forms.”. The benefit is not said until the title card at 7.6 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 88.3–91.5 s | dead beat | End card: 3.2 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 82.2–84.8 s | dead beat (near-still) | 2.7 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-ckeditor5: the rich-text editor, s” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 23.4 s | brightness jump | Mean luma 20 → 120 (Δ +100 on 0–255) in a ~0.3 s cross-fade, from terminal: Editors want to click into the page and type, inst to shot: typo3-visual-editor: editing on the page; steepest 100 ms step 33. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 31.4 s | brightness jump | Mean luma 109 → 19 (Δ -90 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-visual-editor: editing on the page to terminal: Editors need to prepare content for a launch date ; steepest 100 ms step 63. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 58.2 s | brightness jump | Mean luma 18 → 143 (Δ +125 on 0–255) in a ~0.3 s cross-fade, from terminal: The Records module shows a plain table. Can I get  to shot: typo3-records-list-types: cards instead of rows; steepest 100 ms step 46. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 66.0 s | brightness jump | Mean luma 118 → 17 (Δ -101 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-records-list-types: cards instead of rows to terminal: Migrate our CKEditor 4 plugin to CKEditor 5 and ad; steepest 100 ms step 51. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-visual-editor, typo3-records-list-types. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-workspaces, typo3-ckeditor5. That needs new timing, which means new takes while the narration cache is gone. | N |
| 27–30 s, 60–63 s | overlap | The caption box covers the footer and the second timeline entry; the sidebar is cropped; demo content is German. | P |
| whole film | sound | True peak -0.8 dBTP is above −1 dBTP (EBU R128 / streaming limit). The limiter caps sample peaks at 0.84 (−1.5 dBFS), and AAC encoding overshoots it. Re-encode only the audio through a true-peak limiter (no new narration), and make the pipeline limiter true-peak aware. | D |
| 92 s | length | 91.8 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 13.9 chars/s (limit 20), shortest cue 4.14 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-editor-experience/narration.json`); loudness -16.1 LUFS integrated, LRA 5.6 LU, true peak -0.8 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-05, the finished film (F5: voice, captions, review loop, blind test)

Rendered with `render-films.mjs --remake --film=skills-editor-experience` from the takes in `~/.cache/lab-films/audio/remake/skills-editor-experience/` and `audio/remake/skills-editor-experience/narration.json`. File `skills-editor-experience-2a98cc30.mp4` (3,013,056 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-editor-experience/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let integrators have a coding agent set up on-page editing, workspaces, record views and CKEditor 5, so editors work on the page instead of in forms.

### Render and sound

| | value | limit |
|---|---|---|
| length | 49.98 s, 1499 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 4.3 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.7 dBTP | ≤ −1.5 |
| music | `calm` bed (renders the same with `focus`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 49.46 s (word timings), film ends at 49.98 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-editor-experience/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -9.4 at 34.4 s; largest within 0.1 s -26.4 at 34.7 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 18.77–21.13 s, 25.77–28.43 s, 36.1–38.52 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (8.4–11.4 s, 18.8–21.2 s, 25.8–28.4 s, 36.1–38.5 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 98). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-editor-experience/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-editor-experience/f5/loop.json`.

### Captions

English from the takes' word timings (`lib/captions.mjs`): 12 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

### Blind test (6547)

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

### What was changed

Nothing.

### Still weak

The evenly spread frame of beat 5 (42 s) caught the preset YAML, not the toolbar picture that opens the beat; the frame of beat 4 caught the teaser view only. The tester missed the launch date in the Publish module (the module shows "Ready to publish"; the date is in the transcript that follows).

### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## 2026-12-05, round 2 of finishing (F5)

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

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/editor-experience/ (uid 8529): length 49.40 s; played to 49.40 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
