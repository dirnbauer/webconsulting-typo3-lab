# Film review: skills-upgrade-planning

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-upgrade-planning-5ea43bcf.mp4`, 95.2 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let agencies have a coding agent estimate an LTS upgrade per extension, migrate the project in reversible steps and review past upgrade runs.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case03`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 32 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case03/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame32_t093s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] How long will the upgrade take, and what happens when a step goes wrong?
[0:08] Upgrade planning and migration: four skills for TYPO3 v14.
[0:16] Estimates an LTS upgrade per extension, with risk multipliers for the v14 breaking changes.
[0:25] A number per extension is easier to plan with than a gut feeling, and it shows how much Rector saves: 15 to 20 per cent.
[0:35] Moves a deployed project to a new LTS: site configuration, TypoScript, templates, Docker and database.
[0:46] It covers the project; typo3-extension-upgrade covers extension code.
[0:53] Carries out one migration step behind a rollback point: Composer, Rector, Fractor, database or data.
[1:03] Small, reversible steps make a failed attempt cheap, and the graph decides how often a step may be retried.
[1:13] Reviews past or unfinished upgrade runs: what was done, what is open and what went wrong.
[1:21] Git may say a branch is done while the run says otherwise.
[1:28] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> These are four open-source agent skills for Claude Code that help TYPO3 developers and agencies plan and run a move to TYPO3 v14 LTS. The skills estimate the effort per extension, upgrade the project around the code, carry out migration steps one at a time with a rollback point, and review past upgrade runs.

What it could not read or understand (condensed):

- top bar tiny/low contrast throughout
- 30 s: risk multipliers – multiplied against what?
- 33 s: "Rector saves 15 to 20 per cent" – of what?
- all four prompts: no answer ever shown
- 42–48 s: v13 site-set error in a v14 film, never resolved
- 60–66 s: prompt jargon (authorised node, list_type, CType)
- 69–72 s: "the graph" never introduced; "rollback anchor" vs "rollback point"
- 90 s: install line blurred while fading in

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Upgrade planning and migration in 95 seconds”). 1.5–7.8 s: a hook card with the problem (“How long will it take? And what if a step fails?”) and the line “How long will the upgrade take, and what happens when a step goes wrong?”. The benefit is not said until the title card at 7.8 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 91.7–95.2 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 33.4–36.0 s | dead beat (near-still) | 2.5 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-upgrade-effort-model: estimate fir” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-upgrade-effort-model, typo3-project-upgrade, typo3-upgrade-migration. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-upgrade-retrospective. That needs new timing, which means new takes while the narration cache is gone. | N |
| 95 s | length | 95.2 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 14.2 chars/s (limit 20), shortest cue 4.32 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-upgrade-planning/narration.json`); loudness -16.1 LUFS integrated, LRA 5.6 LU, true peak -1.2 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/skills-upgrade-planning/old/`.

Footage: none from the film cache (terminal, points, title, hook and end cards only), so nothing had to be captured. Faithfulness: `render-films.mjs --stills=scenes` (62 % into each of the 11 scenes) against the old film's frame at the same time (`compare/pair-*.jpg`, PSNR 36–45 dB): the same picture in every scene; the one at 36 dB (78.3 s) differs by one typed character, a seek-rounding step. No screenshot shot in this film, so the veil and the label change do not show; it gains the colour tagging and a smaller file.

Left as it is (needs copy, timing or a real skill run): the "You say" terminals show the prompt without an answer; the start card's text; the near-still beat at 33.4–36.0 s; the length (95 s).

```sh
node packages/site_package/Build/Film/render-films.mjs --film=skills-upgrade-planning --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=skills-upgrade-planning --refresh-picture   # -> skills-upgrade-planning-78dde142.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-upgrade-planning --pictures-only --dry-run   # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-upgrade-planning --pictures-only             # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-upgrade-planning --pictures-only --dry-run   # 0 changes
```

| | `skills-upgrade-planning-5ea43bcf.mp4` (before) | `skills-upgrade-planning-78dde142.mp4` (after) |
|---|---|---|
| Frames, duration | 2857, 95.233 s | 2857, 95.233 s |
| Audio stream (md5 of the copied AAC) | 689b07bc5ad59a5e363b3e14fac31222 | 689b07bc5ad59a5e363b3e14fac31222 (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 4,254,032 B | 3,975,585 B |
| Largest change of mean brightness within 0.1 s (0–255) | 4.6 at 15.4s | 4.0 at 15.4s |
| Changes of 20 or more within 0.1 s | 0 | 0 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/ai/agentic-skills/upgrade-planning/ HTTP 200 {"src":"films/skills-upgrade-planning/skills-upgrade-planning-78dde142.mp4","duration":95.233333,"size":"1920x1080","played":"1.8","tracks":"en:11 de:11 zh:11 hu:11"}`.

## 2026-12-05, the finished film (F5, second group: voice, captions, review loop, blind tests)

Rendered with `render-films.mjs --remake --film=skills-upgrade-planning` from the takes in `~/.cache/lab-films/audio/remake/skills-upgrade-planning/`. File `skills-upgrade-planning-408a0891.mp4` (3,913,607 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-upgrade-planning/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`, part 2.

Purpose sentence: after this film the viewer knows that four agent skills let agencies have a coding agent estimate an LTS upgrade per extension, move the project to the new LTS, run every migration step behind a rollback point and review a run that stopped halfway.

### Render and sound

| | value | limit |
|---|---|---|
| length | 50.84 s, 1525 frames | 75 s |
| loudness (encoded file) | -16.1 LUFS integrated, LRA 4.3 LU | −16 ± 0.5 |
| true peak (encoded file) | -2 dBTP | ≤ −1.5 |
| music | `focus` (the specification's bed, the factory default); passes with both takes in `~/.cache/lab-films/music/takes/` (`focus-1` is the rendered bed, `focus-2` mixed into a scratch file: see the report) | |
| end | last word 50.26 s (word timings), film 50.84 s; the render's `tail` check passed; no silence ≥ 0.1 s at −50 dB at the end | |
| design checks | 0 failing, 0 on estimates, 6 of 6 lines with takes (`reviews/skills-upgrade-planning/checks.json`) | |
| decode | 0 errors | |

### Review loop (6721)

- Brightness: largest step between consecutive frames -8.9 at 35.23 s; within 0.1 s -25.4 at 35.23 s (threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus speech: none. Frame by frame (pixels changing by more than 6 levels): no stretch of 1 s or more without voice and without change; the voiceless stretches over 2 s (9.0–11.4 s, 19.5–21.9 s, 30.1–32.4 s, 37.5–39.5 s) are the next ask typing in. The only still stretch is the title over the blurred opening (0.3–2.5 s), under the voice.
- First frame: the opening picture under the veil, before the title fades in (mean luma 56); last frame: the clone line and the address (mean luma 22). `reviews/skills-upgrade-planning/f5/first-frame.png`, `last-frame.png`, `loop.json`.

### Captions

12 cues from the takes' word timings, translated per cue into German, Chinese and Hungarian from the memories; every track: at most two lines of 42 columns, same times, each cue on screen with its words.

### Blind test with captions (6547)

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

### Pictures only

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

### What was changed

Beat 3, first picture: the crop of `shots/home-desktop-14.3.12.png` moved from `[0, 0.39, 1, 0.38]` to `[0, 0.3, 1, 0.28]` (text size unchanged, `textPx: 28` on "Deliver business value, upgraded with proof"): it now ends above the demo content's own note "A note before the upgrade: Version 13.4.40 …", which the upgrade does not change and which made the upgraded page read as 13.4.

### Still weak

The estimate table is shown in two crops; the captioned tester could not match hours to extensions across them. Beat 5's "passed: 1, pending: 64" reads as unfinished next to beat 4's success (it is the wider graph).

### Takes

None to record again.

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/upgrade-planning/ (uid 8526): length 50.84 s; played to 50.84 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
