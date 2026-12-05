# Film review: agentic-skills

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `agentic-skills-dd486003.mp4`, 73.5 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that typo3-skills (61 open-source skills in 12 groups) lets developers who work with a coding agent (Claude Code, Codex, Cursor, Gemini) have it do whole TYPO3 v14 jobs the way experienced TYPO3 developers do them.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case13`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 25 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case13/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame25_t072s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] Your agent knows TYPO3, but not how good TYPO3 work is done.
[0:08] typo3-skills: 61 skills for coding agents, in 12 groups.
[0:16] One clone, one install script: Claude Code, Codex, Cursor and Gemini.
[0:24] The TYPO3 Dev Companion gives your agent version-aware TYPO3 knowledge. Our skills add whole jobs on top.
[0:34] Twelve groups: upgrades, content, editing, design, accessibility, search and security.
[0:43] They build on what the community teaches, at MTUG and TYPO3camp München.
[0:50] The upgrade run follows a sealed graph of 72 nodes and 206 edges.
[0:57] Find a skill in seconds: search, filter by group, copy the install line.
[1:05] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> typo3-skills is an open-source set of 61 add-on skills, in 12 groups, that you install with one script. It is for developers who use AI coding agents (Claude Code, Codex, Cursor, Gemini and others) on TYPO3 v14 projects, and it teaches the agent how to do whole TYPO3 jobs properly, such as upgrades, content, accessibility and security.

What it could not read or understand (condensed):

- 3–9 s: background diagram/code unreadable
- 18–21 s: installer terminal shows "Warning: Could not detect project root"; "16 pinned / 55 upstream-derived" unexplained
- 24 s, 57 s: blurred transitions
- 27–33 s: relation Dev Companion ↔ typo3-skills unclear; diagram lists other clients than the narration
- 36–48 s and 60–63 s: browser window blank white with a broken-image icon – groups, community talks and skill search never visible
- 51–54 s: upgrade graph text too small; "72 nodes / 206 edges" never on screen

**Grade: pass.** The sentence is right, but only because the narration carried it: three of the six shots (about 24 s) are blank browser windows with a broken-image icon. Pass on the sentence, fail on the picture.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Agentic skills in a minute”). 1.5–8.4 s: a hook card with the problem (“Knows TYPO3 in general.”) and the line “Your agent knows TYPO3, but not how good TYPO3 work is done.”. The benefit is not said until the title card at 8.4 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 68.8–73.3 s | dead beat | End card: 4.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 23.8 s | brightness jump | Mean luma 24 → 98 (Δ +74 on 0–255) in a ~0.3 s cross-fade, from shot: One script, every client to shot: TYPO3 knowledge, plus our skills; steepest 100 ms step 26. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 64.4 s | brightness jump | Mean luma 103 → 32 (Δ -71 on 0–255) in a ~0.3 s cross-fade, from shot: Search, filter, install to end: Open source. Help us improve them.; steepest 100 ms step 54. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| 33.8–49.8 s, 56.9–64.4 s | unreadable | **Critical:** the shots "Twelve groups", "Community" and "Find a skill" render a blank white browser window with a broken-image icon. Their stills (`stills/skills-hub-*.png`, `stills/skills-find.png` in ~/.cache/lab-films) were missing when the film was rendered, so 24 s of a 73 s film shows nothing. Re-capture the three stills, then run `--refresh-picture`; the refresh now refuses missing images. | P |
| 15.8–23.8 s | unreadable | The installer terminal shows a yellow "Warning: Could not detect project root" (the same capture appears in the ai film at 30 s). Re-capture `frontend-feature-skills-install` without the warning. | P |
| 0–1.5 s | copy | The start card says "Agentic skills in a minute", but the film runs 73 s. Change the header to "in 73 seconds" (`video.header` in films/skills.mjs and `header` in film.json; picture and metadata only). | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 13.2 chars/s (limit 20), shortest cue 4.24 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/agentic-skills/narration.json`); loudness -16.1 LUFS integrated, LRA 5.3 LU, true peak -1.3 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## Iteration 2, 2026-12-04: picture repair (WP7 film repair)

Reviewed and replaced `agentic-skills-dd486003.mp4` with `agentic-skills-538603c3.mp4` (picture-only refresh; narration, timing, copy and all four caption tracks unchanged). Report: `docs/reports/2026-12-overhaul/wp7-film-repair.md`.

**What was wrong.** Three shots of `films/skills.mjs` use stills from the film cache, not from Desiderio's Styleguide: `stills/skills-hub-groups.png`, `stills/skills-hub-mtug.png`, `stills/skills-find.png` (served by `render-films.mjs` from `~/.cache/lab-films/footage/stills/`). No capture script in `Build/Film` writes them (they were made by hand on 2026-11-08), and the cache was gone when the film was last rendered, so film.html drew empty browser windows with a broken-image icon: "Twelve groups" (33.8–42 s), "Community" (42–49.8 s), "Find a skill" (56.9–64.4 s). The hook card (≈ 2–8 s) shows the first three shots' images floating behind the headline, so its third image (`skills-hub-groups`) was missing there too.

**What was captured anew.** From the running lab, as a visitor (no backend cookie), the way `capture-frontend.mjs` captures pages: viewport 1536 × 864 CSS px at device scale 1.25 (1920 × 1080 PNG), locale en-GB, light theme, admin panel and Agentation toolbar hidden, one scroll through the page so lazy images load, then:

- `skills-hub-groups.png`: `/ai/agentic-skills/`, section "12 groups, 3 or 4 skills each", scrolled so the eyebrow sits under the site header: nine of the twelve group cards readable (upgrade, content, editing, design, v14, accessibility, search).
- `skills-hub-mtug.png`: `/ai/agentic-skills/`, section "Built on talks from the TYPO3 community": heading, the intro naming MTUG and TYPO3camp München, the first two talks of the timeline.
- `skills-find.png`: `/ai/agentic-skills/find/`, top of the page: search field, the twelve group filters with counts, the filter menus, "61 skills", the first result.

All three views still exist; no substitute was needed. Script (outside the repository): `~/lab-backups/2026-12-04/film-repair-scratch/capture-skills-stills.mjs`.

```sh
node ~/lab-backups/2026-12-04/film-repair-scratch/capture-skills-stills.mjs     # writes ~/.cache/lab-films/footage/stills/*.png
node packages/site_package/Build/Film/render-films.mjs --film=agentic-skills --check-picture    # "picture refresh safe; images loaded"
node packages/site_package/Build/Film/render-films.mjs --film=agentic-skills --refresh-picture  # 2204 frames, 2 min 54 s
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=agentic-skills --pictures-only --dry-run   # 1 file field
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=agentic-skills --pictures-only             # 4 references -> 538603c3
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=agentic-skills --pictures-only --dry-run   # 0 changes
```

**Before / after frames** (36, 42, 48, 58, 63 s; files in `~/lab-backups/2026-12-04/film-repair-scratch/frames/`). Before: at every one of the five times a white browser window with only the address bar and a broken-image icon at its top left. After: 36 s and 42 s the skill-group grid (heading "12 groups, 3 or 4 skills each", nine cards with name, skill count and description, readable at 1080p); 48 s the community section (heading, the MTUG / TYPO3camp München intro, the talks of 9 Oct 2023 and 13 Oct 2025); 58 s and 63 s the "Find a skill" page (search field, group filter chips with counts, "61 skills", first result `typo3-upgrade-run`). At 5 s the hook card now shows its third floating screenshot. PSNR old vs new is 39–50 dB outside the repaired spans (the same picture, re-encoded), 25–31 dB inside them.

**Numbers.** Duration 73.467 s and 2204 frames, old and new. AAC stream copied: bitstream MD5 `e667aa86d241bf0763def239c94c04ee` in both files. New file: `yuv420p`, `color_range=tv`, BT.709 matrix, transfer and primaries (old: `yuvj420p`, `pc`, `bt470bg`); atoms `ftyp moov free mdat` (moov first); full decode without errors; 5,079,674 bytes (old 4,269,225), under the 6 MB cap. The poster frame is unchanged (byte-identical WebP, reused by the seeder by checksum). On `/ai/agentic-skills/` the page plays `agentic-skills-538603c3.mp4` (1920 × 1080, 73.467 s) with captions off and with each of en, de, zh, hu (9 cues each, the right cue active at 43 s).

**Not done here** (still open from iteration 1): the install shot (15.8–23.8 s) still shows "Warning: Could not detect project root"; the start card still says "in a minute" (a copy change, which `--check-picture` would refuse); the brightness jumps at 23.8 s and 64.4 s and the small chapter label are pipeline-wide (see the report, Part 3).

## 2026-12-04, third picture: shot transitions

Prompt (planning thread, from the audit's finding "27 hard cuts from the near-black stage to white screenshots"):
"A screenshot must not flash on. Let it develop out of the stage colour and sink back before the shot leaves,
without changing narration, timing or captions."

Change in `film.html`, `builders.shot` (applies to every film at its next render):

- A veil in the stage colour lies over the screenshot while the frame arrives, lifts within about a second and
  comes back in the last 0.7 s of the shot.
- In the wide layout the label takes the corner away from the shot's focus box and leaves after it has been
  read (2.4–4.2 s); this film has no wide shot.

```sh
node packages/site_package/Build/Film/render-films.mjs --film=agentic-skills --check-picture
node packages/site_package/Build/Film/render-films.mjs --film=agentic-skills --refresh-picture
vendor/bin/typo3 sitepackage:films:seed --film=agentic-skills --pictures-only --dry-run   # 1 change
vendor/bin/typo3 sitepackage:films:seed --film=agentic-skills --pictures-only             # 1 change
vendor/bin/typo3 sitepackage:films:seed --film=agentic-skills --pictures-only --dry-run   # 0 changes
```

| | `538603c3` (before) | `139ac53f` (after) |
|---|---|---|
| Frames, duration | 2204, 73.467 s | 2204, 73.467 s |
| Audio stream (md5 of the copied AAC) | e667aa86… | e667aa86… (identical) |
| Largest change of mean brightness within 0.1 s (0–255) | 49 | 20 |
| Changes of 20 or more within 0.1 s | 14 | 0 |
| Size | 5.08 MB | 4.93 MB |

Measured with `ffmpeg -vf fps=10,signalstats` over the whole film. `/ai/agentic-skills` serves `139ac53f` with
the four caption tracks.

## 2026-12-05, remake in the design of 2026-12-05 (films F6): pictures-only test

Specification `films/remake/agentic-skills.mjs`, silent cut `reviews/agentic-skills/agentic-skills-silent.mp4`
(51.9 s on estimated line lengths), report `docs/reports/2026-12-overhaul/films-f6-hub-films.md`. A fresh
general-purpose subagent (Claude Opus 5.5, `Agent` tool) got the 15 stills of the review render (labels' own stills
left out), in time order as `picture01.png` … `picture15.png` in an anonymous folder, no film name, no transcript,
and the same prompt as the ai film (see `ai.md`, 2026-12-05).

Answer, word for word:

> **1. What the product does, and for whom**
>
> typo3-skills is a free, open-source set of 61 "skills" (folders of instructions, references and scripts) that coding agents like Claude Code, Cursor, Codex and Gemini load to do TYPO3 v14 work. That includes upgrading a site from 12/13 to 14.3 LTS and proving nothing changed, accessibility checks, and release preparation. It is for TYPO3 developers who work with a coding agent, as picture 1 says. You install it by cloning the GitHub repo and running an install script, or by copying an install line from a searchable catalogue.
>
> **2. What I could not read or understand**
>
> - **Picture 1:** The background page is blurred on purpose, so I could not read it. Picture 2 shows the same page sharp.
> - **Picture 2:** The breadcrumb at the top left is cut off ("s / Agentic skills"). The dark bar at the bottom ("typo3-skills — install.sh") is faint and its purpose isn't clear.
> - **Picture 3:**
>   - "16 pinned Netresearch skills" is never explained. I don't know who Netresearch is or what "pinned" means here.
>   - The "Generic agents" and "Windsurf" lines have the box border running through them, so they look half struck through. I could not tell why they are left outside the highlight.
>   - The path shows a personal home folder ("~/...").
> - **Picture 4:** This is the most confusing frame.
>   - "t3u", "loop 140", "Loop gate" and "declared" are not explained.
>   - The numbers seem to contradict the green verdict. It says "HTTP, DOM and visual proof identical", yet the lines above read DOM "0/80 identical" and Visual "0/360 identical". My guess is that "declared" means expected and accepted differences, but nothing on screen says so.
> - **Picture 5:** Two screens are faded over each other, so neither layer is readable as a whole.
> - **Picture 6:**
>   - The "Summary" heading is cut off at the top.
>   - It says "127" template findings but shows only one, and the "lines left out" notes hide the rest.
>   - "desiderio" in the file path means nothing to an outsider.
>   - It isn't clear whether 127 findings is a good or bad result next to "Axe issue types: 0".
> - **Picture 7:**
>   - The two shell commands are long and in small grey text, hard to read at video speed.
>   - The yellow line ("12 English unit ids without German") looks like a problem was found. That clashes with the caption "A release, prepared" and with "0.1.0 — unreleased". I can't tell whether this is a success or a missing step.
> - **Pictures 8 and 9:**
>   - The diagram is cut off at the bottom: two boxes under "TYPO3 Dev Companion" have unreadable labels.
>   - "One line leaves the machine" doesn't say which line.
>   - It is unclear whether "TYPO3 Dev Companion" is part of this product or a separate tool.
>   - The agent list differs from picture 2: it names GitHub Copilot here, but Gemini there.
>   - The two pictures are nearly identical, with only a slight zoom.
> - **Picture 10:**
>   - Only one talk is visible.
>   - That talk is about TYPO3 v12, while the product targets v14. The German subtitle may not be understood by every viewer.
> - **Picture 11:**
>   - Several things are cut off at the right edge: "Content mode…", "Testing", "Comman…", and the result description ending in "proves…".
>   - "28 skills for 'upgrade'" doesn't obviously match the group counts shown.
> - **Picture 12:** The description is cut off at the bottom ("no difference" is only half visible).
> - **Picture 13:** Another crossfade. Ghost text from the next screen (the git clone line, "Copied", "Sort: Best match") lies over the filter chips and makes them hard to read.
> - **Picture 14:**
>   - The whole card is greyed out, as if dimmed, which makes it look disabled.
>   - The next result at the bottom is cut off.
>   - The install line is long, so a viewer can't really read it in a short shot.
> - **Picture 15:** Clear, nothing to report.
>
> I am guessing in two places: what "declared" means in picture 4, and whether the yellow line in picture 7 marks a problem. Everything else is read straight from the pictures.

**Result: passed.** Product (typo3-skills, 61 open skills for coding agents doing TYPO3 v14 work) and audience
(TYPO3 developers who work with a coding agent) named from the pictures alone, with the install route.

What was changed after it: the release picture's label from "A release, prepared" to "A release, checked before
the tag", and a voice line proposed in the report that says what the run found (picture 7). Left as it is, with
the reason: picture 4 is the proven-site-upgrade film's final compare-all as it ran ("declared" = differences
accepted against the sealed baseline): the report proposes a voice line that does not claim "no difference"; the
home folder in the install transcript (a real path, section 6 forbids rewriting it); the diagram cut at the bottom
(a 1.6:1 picture in the 2.05:1 band: the top, with "version-aware" and the typo3-skills card, is the evidence);
crossfade and dimmed stills (the design's dissolve and highlight).

## 2026-12-05, finished with voice (F5, round 4)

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

## 2026-12-05, round 6 (F5): on its page

The capture worker's refreshed render `agentic-skills-ff12a9a8.mp4` checked against round 4: audio stream, frame count, duration and the four caption tracks identical, loudness and peak unchanged. Seeded (snapshot, dry run, run, second dry run 0), its page's translations brought up to date, the page's cache flushed by tag, its Solr item re-indexed. Page /ai/agentic-skills/ (8243): length 54.28 s; tracks en, de, zh, hu; 16/16 views, played to the end in 4 languages; axe en/de: 0 / 0 violations. Old unreferenced files of this id deleted through TYPO3's file API. Report: `films-f5-finish.md`, round 6.
