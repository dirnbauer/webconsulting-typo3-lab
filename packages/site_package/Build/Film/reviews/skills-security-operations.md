# Film review: skills-security-operations

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-security-operations-1574b799.mp4`, 96.9 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let administrators have a coding agent harden an installation, set editor rights, plan Scheduler jobs and score the project against a standard.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case10`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 33 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case10/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame33_t096s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] Editors with exactly the rights they need, and an installation that is hardened and runs the right jobs.
[0:10] Security and operations: four skills for TYPO3 v14.
[0:17] Hardens a v14 installation: trusted hosts, the Install Tool, two-factor sign-in, CSP and safe queries.
[0:29] It fixes the classic findings the TYPO3 way: user input concatenated into SQL becomes a QueryBuilder query with bound values.
[0:42] Builds and audits editor groups, page and language rights, MFA and login branding.
[0:50] The lab fails: three groups, no leaves, 56 findings.
[0:56] Plans and checks the Scheduler tasks an installation needs, with groups and safe intervals.
[1:04] It finds jobs that are missing, late or ungrouped, and repairs task rows left without a type after a v14 update.
[1:14] Scores a deployable project with Docker or Compose against a gold standard.
[1:21] It is the project counterpart to typo3-conformance, which checks single extensions.
[1:29] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> These are four open-source "agentic skills" for TYPO3 v14 that you run from Claude Code with plain prompts, for TYPO3 developers and site operators. They harden an installation before go-live, set up and audit backend editor groups and rights, plan and repair Scheduler jobs, and score a Docker or Compose project repository against a "site conformance gold standard".

What it could not read or understand (condensed):

- 51–54 s: backend-rights screenshot tiny, row actions cropped; unclear whether before, result or failure
- ~50 s: "56 findings" narrated, never shown
- 42–54 s: no card slide; MFA/login branding not on screen
- 15–39 s: hardening output never shown
- 57–87 s: no task list, no score
- top bar tiny
- 90 s: blurred

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Security and operations in 97 seconds”). 1.5–9.9 s: a hook card with the problem (“Exact rights. A hardened site.”) and the line “Editors with exactly the rights they need, and an installation that is hardened and runs the right jobs.”. The benefit is not said until the title card at 9.9 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 93.4–96.9 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-security. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-backend-rights, typo3-scheduler-jobs, typo3-site-conformance. That needs new timing, which means new takes while the narration cache is gone. | N |
| ~50 s | overlap/sync | "56 findings" is narrated, but the screenshot shows the three groups without any audit result. | P |
| 97 s | length | 96.9 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 14.4 chars/s (limit 20), shortest cue 4.06 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-security-operations/narration.json`); loudness -16.2 LUFS integrated, LRA 5.8 LU, true peak -1.3 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/skills-security-operations/old/`.

Footage: one still from the film cache, `stills/wp6d/backend-rights-groups.png` (the typo3-backend-rights shot, ≈ 49–57 s), was lost with the cache. Captured again from the running lab, as the original was (the lab's Users module, "Backend user groups", dark backend, admin `claude`, LIVE workspace, 1920 × 1080), now by the pipeline's own script:

```sh
ddev exec php packages/site_package/Build/Film/backend-session.php 9 > var/film/backend-session.txt
node packages/site_package/Build/Film/capture-backend.mjs --only=screens      # new SCREENS entry
ddev mysql -e "DELETE FROM be_sessions WHERE ses_userid=9 AND ses_iplock='[DISABLED]'"   # session ended afterwards
```

`claude`'s `uc` (the module remembers its last view) was saved before and written back afterwards (md5 `893b6cdd…` before and after).

Faithfulness: the old film's frames at 50.5, 52.5 and 55.0 s against the new still, and all 11 scene points old vs new (`compare/pair-*.jpg`; 43–45 dB everywhere except the shot itself, 28 dB, and 78.7 s, one typed character apart). The same view: "Backend user groups", the three groups Flue Agents (sandboxed), main, Vault provisioning, "3 Groups". Accepted differences: the header says TYPO3 14.3.12 (was 14.3.10), the module menu has three more entries (Landing Pages, Content Workspace, Form Studio), the notification badge reads 3 (was 99). The narration ("The lab fails: three groups, no leaves, 56 findings.") is as true of the new picture as of the old: three groups on screen, no audit result (the audit's finding stays). The label now leaves after it has been read (it covered "3 Groups" at 53.8 s before). The poster (taken in this shot) changed with it: `skills-security-operations-poster-aab04cd7.webp`, the seeder switched both file fields.

Left as it is: "56 findings" is said but not shown (needs a still of the real audit output); the "You say" terminals show the prompt without an answer; the start card's text; the length (97 s).

```sh
node packages/site_package/Build/Film/render-films.mjs --film=skills-security-operations --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=skills-security-operations --refresh-picture   # -> skills-security-operations-aab04cd7.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-security-operations --pictures-only --dry-run   # 2 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-security-operations --pictures-only             # 2 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=skills-security-operations --pictures-only --dry-run   # 0 changes
```

| | `skills-security-operations-1574b799.mp4` (before) | `skills-security-operations-aab04cd7.mp4` (after) |
|---|---|---|
| Frames, duration | 2906, 96.867 s | 2906, 96.867 s |
| Audio stream (md5 of the copied AAC) | 8fb4a331c38dc67048df232f71b6fdb1 | 8fb4a331c38dc67048df232f71b6fdb1 (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 4,518,874 B | 4,256,333 B |
| Largest change of mean brightness within 0.1 s (0–255) | 5.7 at 17.0s | 4.9 at 17.0s |
| Changes of 20 or more within 0.1 s | 0 | 0 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/ai/agentic-skills/security-operations/ HTTP 200 {"src":"films/skills-security-operations/skills-security-operations-aab04cd7.mp4","duration":96.866667,"size":"1920x1080","played":"1.8","tracks":"en:11 de:11 zh:11 hu:11"}`.

## 2026-12-05, the finished film (F5: voice, captions, review loop, blind test)

Rendered with `render-films.mjs --remake --film=skills-security-operations` from the takes in `~/.cache/lab-films/audio/remake/skills-security-operations/` and `audio/remake/skills-security-operations/narration.json`. File `skills-security-operations-92a63ccb.mp4` (4,217,009 B), poster, `film.json`, captions en, de, zh, hu, in `Resources/Private/Fixtures/Films/skills-security-operations/`. Not seeded. Report: `docs/reports/2026-12-overhaul/films-f5-finish.md`.

Purpose sentence: after this film the viewer knows that four agent skills let administrators have a coding agent harden an installation, audit editor rights, plan Scheduler jobs and score the project against a standard.

### Render and sound

| | value | limit |
|---|---|---|
| length | 55.00 s, 1650 frames | 75 s |
| loudness (encoded file, `ebur128`) | -16.1 LUFS integrated, LRA 5 LU | −16 ± 0.5 |
| true peak (encoded file) | -1.8 dBTP | ≤ −1.5 |
| music | `focus` bed (renders the same with `calm`: checked for three films with the other bed, −16.1 LUFS, ≤ −1.7 dBTP, no end silence) under the voice, ducked 12 dB (lib/sound.mjs) | |
| end | last word ends at 54.48 s (word timings), film ends at 55.00 s; render check `tail` passed on the sound; no silence ≥ 0.1 s at −50 dB at the end | ≤ 0.3 s after the last word, measured on the sound |
| design checks | 0 failing (`reviews/skills-security-operations/checks.json`): text sizes, label band, close, max-seconds | |
| decode | 0 errors (`ffmpeg -f null`), H.264 yuv420p tv bt709, AAC | |

### Review loop (6721)

- Brightness (`signalstats` YAVG, every frame): largest step between consecutive frames -11.5 at 32.93 s; largest within 0.1 s -30.3 at 32.97 s (audit threshold 60 of 255). No flash.
- Dead beats: `freezedetect` −40 dB minus the speech spans (word timings, gaps < 0.8 s count as speech): none. At −30 dB (slow drift only): 21.77–23.87 s. Frame by frame (share of pixels changing by more than 6 levels, 480 × 270): no stretch of 1 s or more without voice and without change; voiceless stretches over 2 s (8.7–11.3 s, 21.8–23.9 s, 32.3–35.0 s) are the next ask typing in. The only still stretch is the title over the blurred opening picture (0.3–2.5 s), under the voice.
- Peaks and length: above.
- First frame: the opening picture under the veil, blurred, the title not yet faded in (mean luma 113). Last frame: the clone line `$ git clone https://github.com/dirnbauer/typo3-skills.git` and `github.com/dirnbauer/typo3-skills` on the dark stage (mean luma 22). Stills: `reviews/skills-security-operations/f5/first-frame.png`, `last-frame.png`; numbers `reviews/skills-security-operations/f5/loop.json`.

### Captions

English from the takes' word timings (`lib/captions.mjs`): 13 cues, split at sentence, colon, comma or clause, each at most two lines of 42 characters and at least 1 s, each on screen from its first word to its last (the render refuses otherwise). German, Chinese and Hungarian through `translate-film-captions.mjs` from the translation memories (new entries per cue, plus the film's description and alt text); same cue times in all four tracks, every cue at most two lines of 42 columns (a Chinese character counts two).

### Blind test (6547)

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

### What was changed

Nothing.

### Still weak

Beat 2 shows the state after hardening ("0 of 13 checks need a fix"), so the tester saw no hardening being done; the "before" (6 of 13) is not among the two pictures (F3 cut it to two). Beat 5's 40 % is in its second picture, after the frame the tester saw.

### Takes

None to record again: every line has its take, the loudness and the end pass, and the cues match the takes word for word.

## 2026-12-05, round 2 of finishing (F5)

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

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/security-operations/ (uid 8534): length 57.31 s; played to 57.31 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
