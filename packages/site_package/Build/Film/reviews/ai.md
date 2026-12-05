# Film review: ai

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `ai-d058bfa8.mp4`, 64.2 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that the lab’s 11 AI tools let a TYPO3 team use AI for editing, coding and outside agents, with a person approving every change.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case11`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 22 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case11/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame22_t063s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] An AI tool that writes straight to live pages leaves nobody to approve the change.
[0:09] This lab runs 11 AI tools for TYPO3 v14, and people approve what they change.
[0:18] The AI chat asks before it writes, nr-llm keeps one model setup, and Jev sorts form messages.
[0:28] Agentic skills teach coding agents TYPO3, Skillflow runs review skills on drafts, and Skillspector checks each skill first.
[0:39] The MCP Server and the Abilities Registry let agents work within your rules. Agent Nexus shows five protocols, Agentation points at elements, and llms.txt maps the site.
[0:55] Try the AI tools on your own copy, with people in charge.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> It is a demo lab of 11 AI tools for TYPO3 v14 at typo3-lab.webconsulting.at/ai/. It is for TYPO3 site teams (editors, admins and developers) who want AI chat, AI coding agents and their skills, and outside agents working on their site, with people approving every change.

What it could not read or understand (condensed):

- 3–6 s: hook screenshots too faint to read
- 9 s, 18 s: blurred; the AI chat never gets a clear frame or card
- 21–24 s: nr-llm table cut and tiny
- 27 s: Jev card covers the form; no sorting shown
- 30 s: terminal shows "Warning: Could not detect project root"
- 36–45 s: dense tiny findings partly under the card; MCP Server card never seen
- 48 s: Agent Nexus card over a form builder, no protocols visible
- Agentation never seen in sampled frames
- 51–54 s: llms.txt raw and cut; "Desiderio" unexplained
- two counters (chapter and card) confuse
- "Get started free" does not say what you get

**Grade: vague.** The answer is "a demo lab of 11 AI tools", a catalogue rather than one product. The audience is guessed ("site teams") and two tools (AI chat, MCP Server) were never seen clearly. The "people approve" idea did come through.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“AI tools in 64 seconds”). 1.5–8.6 s: a hook card with the problem (“AI changes nobody approved.”) and the line “An AI tool that writes straight to live pages leaves nobody to approve the change.”. The benefit is not said until the title card at 8.6 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 59.5–64.2 s | dead beat | End card: 4.7 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 17.9 s | brightness jump | Mean luma 35 → 112 (Δ +76 on 0–255) in a ~0.3 s cross-fade, from title: AI tools to montage: AI your editors can control; steepest 100 ms step 28. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 28.1 s | brightness jump | Mean luma 117 → 25 (Δ -91 on 0–255) in a ~0.3 s cross-fade, from montage: AI your editors can control to montage: Skills, checked before they run; steepest 100 ms step 42. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 55.1 s | brightness jump | Mean luma 116 → 44 (Δ -71 on 0–255) in a ~0.3 s cross-fade, from montage: Open TYPO3 to agents, within limits to end: Try the AI tools on your own copy.; steepest 100 ms step 48. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| 17.9–28.1 s | overlap | The montage cards cover the screenshot content they label (Jev at 27 s, Skillspector 36–39 s, Abilities 42–45 s, llms.txt 51–54 s). | P |
| 18 s, 42 s | unreadable | The AI chat (card 01/03) and the MCP Server (01/05) are never seen sharp: their items run under 1 s before the next cue. | P |
| 30 s | unreadable | The install terminal shows "Warning: Could not detect project root" (the same capture as agentic-skills). | P |
| whole film | purpose | Graded vague: 11 tools in 37 s of narration with no single benefit. Naming one outcome and one audience needs new copy and takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 13.9 chars/s (limit 20), shortest cue 4.32 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/ai/narration.json`); loudness -16.1 LUFS integrated, LRA 5.6 LU, true peak -1.4 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/ai/old/`.

Footage: none from the film cache. Every screenshot comes from Desiderio's Styleguide in the repository (`vendor/webconsulting/desiderio/…`), so nothing had to be captured. Faithfulness: `render-films.mjs --stills` every 1.5 s (44 times, plus the scene points) against the old film's frame at the same time (`compare/pair-*.jpg`, PSNR 29–46 dB). Every pair shows the same screenshot, label and heading; the lowest ones (27.8, 35.3, 39.8, 53.3, 54.8 s) differ only in where a cross-fade stands at that instant.

**The veil does not reach this film.** Its three evidence scenes are `montage` scenes, and the veil is built into `builders.shot` only. The cuts at 18.0, 27.8, 32.1, 39.3 and 54.8 s are only slightly softer: largest step 63 → 54, changes of 20 or more 11 → 9 (table). Fixing them needs the same veil in `builders.montage` (a `film.html` change, for the planning thread), then another `--refresh-picture`. The label change is for wide `shot` scenes only and does not apply either. What this refresh brings: limited-range BT.709 frames, 6 % smaller.

Left as it is: the montage cards over the screenshots they label; the AI chat and MCP Server items under 1 s; the install terminal's "Warning: Could not detect project root" (a Styleguide screenshot, needs a new screenshot); the start card's text; the purpose (vague, needs new copy and takes).

```sh
node packages/site_package/Build/Film/render-films.mjs --film=ai --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=ai --refresh-picture   # -> ai-a5cf2d71.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=ai --pictures-only --dry-run   # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=ai --pictures-only             # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=ai --pictures-only --dry-run   # 0 changes
```

| | `ai-d058bfa8.mp4` (before) | `ai-a5cf2d71.mp4` (after) |
|---|---|---|
| Frames, duration | 1926, 64.200 s | 1926, 64.200 s |
| Audio stream (md5 of the copied AAC) | 2ac0ba79d0d472428d8703e6bc8ee5ba | 2ac0ba79d0d472428d8703e6bc8ee5ba (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 5,161,906 B | 4,853,615 B |
| Largest change of mean brightness within 0.1 s (0–255) | 62.9 at 32.1s | 53.9 at 32.1s |
| Changes of 20 or more within 0.1 s | 11 | 9 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/ai/ HTTP 200 {"src":"films/ai/ai-a5cf2d71.mp4","duration":64.2,"size":"1920x1080","played":"1.8","tracks":"en:6 de:6 zh:6 hu:6"}`.

## 2026-12-04, second picture refresh: the veil and a dissolve in montage scenes

The first refresh of today could not help this film: the veil lived in `builders.shot` only. `film.html` now has it in `builders.montage` too (one helper, `veilOver`, for both; a shot renders exactly as before), and the pictures of a montage dissolve into each other in 0.52 s at an even rate instead of 0.26 s on a fast curve. A dark page followed by a white one was the largest jump left in this film. The change is two thirds done when the narration reaches the item, which is when the label changes, as before. Picture only: narration, timing, copy and every caption track unchanged. Done by the planning thread (scene design). `film.html` before the change and this film's files from the first refresh: `~/lab-backups/2026-12-04/film-batch-scratch/` (`film.html.before-montage-veil`, `ai/before-montage-veil/`).

Where the jumps were and what is left: the install terminal dissolving into the white Skillflow page (32.1 s) went from +54 to +16 per 0.1 s over five samples; the frames of the three montages now arrive and leave under the veil. The three changes of 20 or more that remain (−23 at 27.6 s, −22 at 39.1 s, −21 at 54.6 s) are the veil coming down while a frame leaves: a fade over 0.7 s, not a cut. Against the film before today: 62.9 → 22.9, and 11 → 3.

```sh
node packages/site_package/Build/Film/render-films.mjs --film=ai --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=ai --refresh-picture   # -> ai-f04c36d7.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=ai --pictures-only --dry-run   # 2 changes (MP4 and poster)
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=ai --pictures-only             # 2 changes
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=ai --pictures-only --dry-run   # 0 changes
```

| | `ai-a5cf2d71.mp4` (first refresh) | `ai-f04c36d7.mp4` (now) |
|---|---|---|
| Frames, duration | 1926, 64.200 s | 1926, 64.200 s |
| Audio stream (md5 of the copied AAC) | 2ac0ba79d0d472428d8703e6bc8ee5ba | 2ac0ba79d0d472428d8703e6bc8ee5ba (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuv420p`, `tv`, `bt709/bt709/bt709` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 4,853,615 B | 5,082,769 B |
| Largest change of mean brightness within 0.1 s (0–255) | 53.9 at 32.1 s | 22.9 at 27.6 s |
| Changes of 20 or more within 0.1 s | 9 | 3 |

`film.json` is identical apart from the two file names and the byte counts. The file is 5 % larger than after the first refresh (dissolves cost bits) and still smaller than before today (5,161,906 B). Looked at: frames through the entry, a dissolve and the exit of a montage (dim frame, lit frame; two pictures over each other for half a second; dim again). Page check after seeding: `/ai HTTP 200`, plays `ai-f04c36d7.mp4` at 1920 × 1080 (3.2 s played in the check), tracks `en:6 de:6 zh:6 hu:6`.

## 2026-12-05, remake in the design of 2026-12-05 (films F6): pictures-only test

Specification `films/remake/ai.mjs`, silent cut `reviews/ai/ai-silent.mp4` (56.9 s on estimated line lengths),
pictures from `footage/ai/capture.mjs` and `footage/agentic-skills/capture.mjs` (report
`docs/reports/2026-12-overhaul/films-f6-hub-films.md`). A fresh general-purpose subagent (Claude Opus 5.5, `Agent`
tool) got the 17 stills of the review render (labels' own stills left out), copied in time order as
`picture01.png` … `picture17.png` into an anonymous folder, no film name, no transcript, and this prompt:

```text
You are shown a short silent video as still pictures, in order. That is all you get: do not open, list or search any other file or folder, and do not use the web or run commands.

The pictures are 17 files in …/scratchpad/pics/set1/ named picture01.png to picture17.png. Open every one with the Read tool, in order.

Then answer in this form:
1. In one or two sentences: what does this product do, and for whom?
2. List anything on screen you could not read or could not understand, each with the picture number.

Answer only from the pictures. Say plainly where you are guessing.
```

Answer, word for word:

> I opened all 17 pictures, in order.
>
> **1. What the product does, and for whom**
>
> It is a set of AI tools for the TYPO3 content management system. An AI chat in the TYPO3 admin area proposes changes, such as creating a page, and saves nothing until a person approves (pictures 2–5). Around that sit agent "skills", a checker for those skills, a server that lets outside AI assistants work with the site, and a list of what agents are allowed to do. It is aimed at TYPO3 teams: editors, developers, and the AI agents those teams let in (picture 1 says this directly).
>
> I am guessing on one point. Picture 15 introduces "Desiderio", a design system that brings shadcn/ui to TYPO3. I can't tell whether Desiderio is part of this product or the demo site it runs on.
>
> **2. What I could not read or understand**
>
> - **Picture 1:** The background text is blurred and can't be read. It seems to be the approval card from picture 2, so this is probably deliberate.
> - **Picture 2:** The chat avatar on the left is cut off.
> - **Pictures 3–4:**
>   - The window title is cut off ("…nder the page…").
>   - The user's message runs off the right edge, after "(uid 505)".
>   - A label under the timestamp is cut to "Ec" or "E", probably "Edit".
>   - I don't know what the yellow circled "!" icon in the header means.
>   - "uid 505" is database jargon an editor may not know.
> - **Picture 4:** It is a crossfade, with two layers of the same text over each other, so it is hard to read. The small grey line at the top ("… · nr-mcp-agent by Netresearch") is faint.
> - **Picture 5:**
>   - A grey overlay dims the card.
>   - The "Approval required" heading is cut off at the top.
>   - I don't know what happens after the "Create new page as draft" button is clicked. No later picture shows the result.
> - **Pictures 6–7:**
>   - It isn't clear what skill run #12 (typo3-seo) actually did. The table shows only status and metadata, with no result.
>   - I don't understand "Engine: nr-llm" or "pages:1070".
>   - The run is from 2026-09-27, so I can't tell how it connects to the page approval just shown.
> - **Picture 8:**
>   - "Skillspector" is not explained.
>   - The right column is cut off: "review (MI…", "Verify whethe… compatible wi… skill's content".
>   - The heading says "5 findings", but only 2 are visible.
>   - The empty purple and white strips on the left mean nothing to me.
>   - I don't know what the "2:" before the file path means.
> - **Picture 9:**
>   - A faint label at the top, probably "SKILL GROUPS", is cut off.
>   - Only 6 of the 12 groups are visible.
> - **Pictures 10–11:**
>   - The second line of the command is struck through or hidden behind the highlight box ("root=../skills-code-migration/tools-v14 --path=instagram").
>   - These terms are not explained: "STRONG", "weak", "FALSE+", "#105538", "23 Core matchers".
>   - I can't tell which skill "One skill, one result" refers to. The path suggests typo3-upgrade-run.
>   - The grey line at the top of picture 11 ("Claude Code · in2code/instagram · scanner of 14.3.12") is very faint.
> - **Picture 12:**
>   - The description sentence is cut off ("…acting backend user and c…").
>   - The "Effect" badges are cut off ("Developm…", "Admini…").
>   - "Connection check: Warning" is not explained.
> - **Pictures 13–14:**
>   - The search placeholder is cut off ("Name, title or descrip").
>   - The third row ("abilities/list") is cut off at the bottom.
>   - "Surface", "Risk tier", "idempotent" and the scope "abilities:read" are jargon.
>   - These two pictures look almost the same.
> - **Picture 15:**
>   - The subject moves to Desiderio and shadcn/ui, which confused me about what the product is.
>   - "Innesto demo" is not explained.
>   - The plain-text file is dense to read in a video.
> - **Picture 16:** The subtitle is cut off on the right and at the bottom. I can read "An AI chat, one model setup, AI form logic, agent skills ar…". The next line is partly hidden. I guess it says "…open agent protocols. The chat asks before every write…".
> - **Picture 17:**
>   - Running a ".txt" file with bash looks odd, and nothing says what it installs.
>   - The address shown (typo3-lab.webconsulting.at) differs from the ddev.site address in earlier pictures. I am guessing the earlier one is a local test copy.
>
> One general point: the small grey address lines at the top of many pictures (4, 6, 7, 11–15) are low in contrast and hard to read. Pictures 6–7 and 11–15 have only that grey line, without the coloured caption labels the other pictures have.

**Result: passed.** Product (AI tools for TYPO3, a chat that saves nothing until a person approves) and audience
(TYPO3 teams: editors, developers, the agents they let in) named from the pictures alone. The chat and the MCP
server were both seen and named (the old film's tester saw neither clearly).

What was changed after it: the /ai/ hub picture (16) cropped wider so the line under the heading is whole. Left as
it is, with the reason: cut right edges of the Skillspector row and the MCP tool badges (a wider crop puts their
text under 24 px); the crossfade and dimmed stills (stills taken during the dissolve and under the highlight, the
design of section 6); the faint window-title line (the design's own 22 px title); jargon in real screens
("idempotent", "uid 505") which the voice does not read; the highlight box over the scanner's command line (the
code-migration film's own highlight, referenced, not copied). "Skill run #12 is from 2026-09-27": the newest
Skillflow run on a workspace draft in the lab; a new run would be a model call through Skillflow and was not made.

## 2026-12-05, finished with voice (F5, round 4)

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

## 2026-12-05, round 6 (F5): on its page

The capture worker's refreshed render `ai-0261c772.mp4` checked against round 4: audio stream, frame count, duration and the four caption tracks identical, loudness and peak unchanged. Seeded (snapshot, dry run, run, second dry run 0), its page's translations brought up to date, the page's cache flushed by tag, its Solr item re-indexed. Page /ai/ (2229): length 54.15 s; tracks en, de, zh, hu; 16/16 views, played to the end in 4 languages; axe en/de: 0 / 0 violations. Old unreferenced files of this id deleted through TYPO3's file API. Report: `films-f5-finish.md`, round 6.
