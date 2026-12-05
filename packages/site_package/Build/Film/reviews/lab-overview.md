# Film review: lab-overview

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `lab-overview-09e454c6.mp4`, 59.3 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that one downloadable TYPO3 v14 installation lets agencies and clients see and try everything webconsulting builds: website tools, AI tools, four products and ten templates.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case12`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 20 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case12/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame20_t057s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] One TYPO3 installation shows everything we build.
[0:07] The webconsulting lab in one film.
[0:11] Seventeen website tools: design systems, blog and news, editing on the page, search, forms and sign-in.
[0:21] Eleven AI tools, with people in charge: an AI chat, skills, MCP and agent protocols.
[0:29] T3 Ops runs the fleet, Ledger closes the month, MedAtlas tracks medicine shortages, CapexOne Plus governs capital projects.
[0:41] Ten website templates, each a live demo site.
[0:46] And a strategy for agents on the web.
[0:51] Download the whole lab and run it on your laptop.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> This looks like webconsulting's "TYPO3 lab": one TYPO3 v14 installation you can download that shows everything the agency builds (website tools, AI tools where people approve every change, four business apps, ten live template sites and a strategy for AI agents). It seems aimed at TYPO3 agencies, developers and possible clients. The film never says who it is for, so that last part is my guess.

What it could not read or understand (condensed):

- 3–9 s: hook/title screenshots blurred and cut
- 12 s: "17 website tools" but cards count "01 / 07"; Desiderio label over theme presets
- 18 s: "Apache Solr" label over the Powermail form list (label and picture out of step)
- 21 s, 51 s: fully blurred transitions
- 27 s: "Agent Nexus" over a form builder; counter "04 / 04" vs "11 AI tools"
- 30 s: T3 Ops never labelled; box covers sidebar
- 33–39 s: Ledger, MedAtlas, CapexOne screens in German; NPV/IRR/ROCE unexplained
- 42–45 s: labels cover thumbnails and headlines
- 48 s: strategy page has no headline or label

**Grade: vague.** The tester got "one downloadable installation that shows everything" but said outright that the film never says who it is for. Several labels contradicted their screenshots.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“The webconsulting TYPO3 lab in 59 seconds”). 1.5–6.9 s: a hook card with the problem (“One installation, everything running.”) and the line “One TYPO3 installation shows everything we build.”. The benefit is not said until the title card at 6.9 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 54.6–58.6 s | dead beat | End card: 4.0 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 11.1 s | brightness jump | Mean luma 30 → 116 (Δ +86 on 0–255) in a ~0.3 s cross-fade, from title: The TYPO3 lab to montage: 17 website tools for TYPO3 v14; steepest 100 ms step 34. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 46.0 s | brightness jump | Mean luma 37 → 139 (Δ +102 on 0–255) in a ~0.3 s cross-fade, from montage: Ten website templates, each a live site to shot: ; steepest 100 ms step 46. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 51.2 s | brightness jump | Mean luma 137 → 28 (Δ -108 on 0–255) in a ~0.3 s cross-fade, from shot:  to end: Run the whole lab on your laptop.; steepest 100 ms step 60. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| 11.1–20.8 s | overlap/sync | Seven tools in 9 s; the last items flip every 0.5–0.7 s ("search" 17.6 s, "forms" 18.1 s, "sign-in" 18.8 s). For ~0.3 s at each change the label still names the previous tool: at 18 s "Apache Solr" sits over the Powermail list. Fix picture-only by showing fewer items or holding each ≥ 1.2 s on earlier cue words. | P |
| 46.0–51.2 s | brightness | The white strategy page jumps in from a dark stage (luma 37 → 139) and back to the dark end card (137 → 28) within 5 s. It also has no headline or label, unlike every other section. | P |
| 29.3–41.0 s | unreadable | Ledger, MedAtlas and CapexOne are shown with German UI and unexplained finance terms; T3 Ops gets no label. | P |
| 48.6–51.9 s | narration gap | There is 3.3 s without narration around the strategy shot. The picture moves (not a dead beat), but the beat has neither voice nor label. | P |
| whole film | purpose | Graded vague: the audience is never named. Adding "for agencies and their clients" or similar needs new copy and takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

Measured with no finding: captions max 14.8 chars/s (limit 20), shortest cue 2.83 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/lab-overview/narration.json`); loudness -16.2 LUFS integrated, LRA 5.5 LU, true peak -1.3 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/lab-overview/old/`.

Footage: none from the film cache. The screenshots come from Desiderio's Styleguide and the site package in the repository, so nothing had to be captured. Faithfulness: `render-films.mjs --stills` every 1.5 s (39 times, plus the scene points) against the old film's frame at the same time (`compare/pair-*.jpg`, PSNR 29–45 dB). Every pair shows the same screenshot, label and heading; the lowest ones (11.3, 15.8, 24.8, 45.8 s) differ only in where a cross-fade or the veil stands.

What changed: the strategy shot (46.0–51.2 s, the film's one `shot`) now rises out of the stage colour and sinks back (frames at 46.3, 48.0 and 50.9 s, old and new, in `compare/shot.jpg`): its steps fell from +46 and −60 to +25 and −29. The four `montage` scenes do not have the veil (it lives in `builders.shot` only), so their cuts at 11.2, 20.6, 29.1, 33.6, 36.3 and 40.8 s are only 10–15 % softer; largest step 80 → 69, changes of 20 or more 19 → 18. Fixing those needs the veil in `builders.montage` (a `film.html` change, for the planning thread). The wide shot has no label, so the label change does not show.

Left as it is: seven tools in 9 s with the label lagging the picture (11.1–20.8 s); German UI and unexplained terms in the products montage; the strategy shot without a heading; 3.3 s without narration around it; the start card's text; the audience never named (needs new copy and takes).

```sh
node packages/site_package/Build/Film/render-films.mjs --film=lab-overview --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=lab-overview --refresh-picture   # -> lab-overview-c5474d38.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=lab-overview --pictures-only --dry-run   # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=lab-overview --pictures-only             # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=lab-overview --pictures-only --dry-run   # 0 changes
```

| | `lab-overview-09e454c6.mp4` (before) | `lab-overview-c5474d38.mp4` (after) |
|---|---|---|
| Frames, duration | 1779, 59.301 s | 1779, 59.301 s |
| Audio stream (md5 of the copied AAC) | 4ad370ace08e3fb2253eb87312dab30c | 4ad370ace08e3fb2253eb87312dab30c (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 5,438,879 B | 5,060,278 B |
| Largest change of mean brightness within 0.1 s (0–255) | 79.8 at 33.6s | 68.7 at 33.6s |
| Changes of 20 or more within 0.1 s | 19 | 18 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/resources/ HTTP 200 {"src":"films/lab-overview/lab-overview-c5474d38.mp4","duration":59.300998,"size":"1920x1080","played":"1.7","tracks":"en:8 de:8 zh:8 hu:8"}`.

## 2026-12-04, second picture refresh: the veil and a dissolve in montage scenes

The first refresh of today could not help this film: the veil lived in `builders.shot` only. `film.html` now has it in `builders.montage` too (one helper, `veilOver`, for both; a shot renders exactly as before), and the pictures of a montage dissolve into each other in 0.52 s at an even rate instead of 0.26 s on a fast curve. A dark page followed by a white one was the largest jump left in this film. The change is two thirds done when the narration reaches the item, which is when the label changes, as before. Picture only: narration, timing, copy and every caption track unchanged. Done by the planning thread (scene design). `film.html` before the change and this film's files from the first refresh: `~/lab-backups/2026-12-04/film-batch-scratch/` (`film.html.before-montage-veil`, `lab-overview/before-montage-veil/`).

Where the jumps were and what is left: Ledger (white) dissolving into MedAtlas Austria (dark) at 33.6 s was −69 within 0.1 s and is no longer among the changes of 20 or more; the same for the change back at 36.3 s (+42, +35) and the one at 43.7 s. Five of the eight that remain are montage frames arriving or leaving under the veil (20–24, at 11.6, 20.3, 28.8, 29.8 and 40.5 s). The other three are the strategy shot (+25 and +21 at 46.5 s, −29 at 50.7 s): a large white page in the wide layout, with the veil it already had; unchanged by this refresh. Against the film before today: 79.8 → 28.5, and 19 → 8.

```sh
node packages/site_package/Build/Film/render-films.mjs --film=lab-overview --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=lab-overview --refresh-picture   # -> lab-overview-b11e69b0.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=lab-overview --pictures-only --dry-run   # 2 changes (MP4 and poster)
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=lab-overview --pictures-only             # 2 changes
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=lab-overview --pictures-only --dry-run   # 0 changes
```

| | `lab-overview-c5474d38.mp4` (first refresh) | `lab-overview-b11e69b0.mp4` (now) |
|---|---|---|
| Frames, duration | 1779, 59.301 s | 1779, 59.301 s |
| Audio stream (md5 of the copied AAC) | 4ad370ace08e3fb2253eb87312dab30c | 4ad370ace08e3fb2253eb87312dab30c (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuv420p`, `tv`, `bt709/bt709/bt709` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 5,060,278 B | 5,211,936 B |
| Largest change of mean brightness within 0.1 s (0–255) | 68.7 at 33.6 s | 28.5 at 50.7 s |
| Changes of 20 or more within 0.1 s | 18 | 8 |

`film.json` is identical apart from the two file names and the byte counts. The file is 3 % larger than after the first refresh and still smaller than before today (5,438,879 B). Looked at: frames through the entry, a dissolve and the exit of a montage (dim frame, lit frame; two pictures over each other for half a second; dim again). Page check after seeding: `/resources HTTP 200`, plays `lab-overview-b11e69b0.mp4` at 1920 × 1080 (3.4 s played in the check), tracks `en:8 de:8 zh:8 hu:8`.

## 2026-12-05, the proof film finished (films F6): pictures-only test

Specification `films/remake/lab-overview.mjs`: every `pending` picture replaced (Visual Editor, Solr suggestions,
Powermail Studio as "Powermail forms", Ledger and MedAtlas as the lab's English product pages: neither product has
an English interface), and the AI chat, MCP server, skills hub and opening pictures replaced by captures of today
(the Styleguide's were older than the lab). Silent cut `reviews/lab-overview/lab-overview-silent.mp4`, report
`docs/reports/2026-12-overhaul/films-f6-hub-films.md`.

A fresh general-purpose subagent (Claude Opus 5.5, `Agent` tool) got the 23 stills of the review render (labels' own
stills left out) as `picture01.png` … `picture23.png` in an anonymous folder and the prompt of `ai.md` (2026-12-05).
The opening picture was then changed from the Styleguide's home-page screenshot to the live page (its point 2,
pictures 2 vs 4/5). Answer, word for word:

> **1. What it is and who it is for**
>
> It looks like a ready-made TYPO3 v14 demo installation from webconsulting that agencies and their clients can click through online or download and run locally (`ddev start`). It bundles the company's work in one place: website building blocks (Desiderio content elements and themes, a visual editor, Solr search, Powermail forms), AI tools (an AI chat that asks for approval, agent skills, an MCP server), separate software products, and ten website templates. Picture 2 names the main audience as "For TYPO3 agencies". The part I am unsure about is how the products in pictures 13 to 16 (Ledger, MedAtlas, CapexOne Plus) fit in. They don't look like TYPO3 tools, so I'm guessing they are client projects built on this setup.
>
> **2. What I could not read or understand**
>
> - **Picture 1:** The page behind the title is blurred on purpose, so that is fine. The subtitle says "click through, or download", but nothing says what you download until picture 23.
> - **Picture 2:** The top bar is cut off. The "PRODUCT FILM" label at the bottom suggests a video inside the video, which is confusing.
> - **Pictures 2 vs 4/5:** The subtitle under the same headline differs. Picture 2 says "Free and open source; support plans add guaranteed answer times", while pictures 4 and 5 say "free with every release". It's not clear which is current.
> - **Picture 3:** The codes "b4hb38Fyj" and "b3IWPgRwnI" next to "Olive product system" and "Mist dashboard" mean nothing to me. The other presets show readable names ("aurora", "marine"). The descriptions of the Marine, Forest and Ember cards are cut off at the bottom.
> - **Pictures 4/5:** The toolbar icons have no labels. I'm guessing they mean edit, settings, show/hide, delete, add and more. A purple circle at the top right is cut off. It isn't clear whether the headline is being edited or only selected.
> - **Picture 6:** The last suggestion is cut off ("accessible_alternative_available"). A file name, "accessibility.md", as a search suggestion looks odd. I'm guessing the numbers are hit counts, but nothing says so.
> - **Picture 7:** I don't understand the "Jev" badge. The "–" column next to the dates has no heading. "Powermail" is never explained; I'm guessing it is a TYPO3 forms extension. The last row ("Powermail 08: Support triage") is cut off.
> - **Picture 8:** It shows a URL with "AI Chat" instead of the usual category label. The icon at the top left is cut off. The request that led to this approval card isn't shown, so it's unclear who asked for "Summer party 2027".
> - **Picture 9:** This is a crossfade. The approval card and the skills grid overlap and are hard to read. A faint heading ("SKILL GROUPS"?) at the top is cut off, which also applies in picture 10.
> - **Pictures 9/10:** The title says 12 groups, but only 6 are visible.
> - **Picture 11:** The description sentence is cut off ("...acting backend user and c..."). The badges "Developm..." and "Admini..." are cut off. A yellow "Warning" on "Connection check" looks like a problem shown in a promo, and nothing explains it. "Access tokens 0" is not explained either.
> - **Picture 12:** The text is cut off on both sides: "MORNING, ADMINISTRATOR" (probably "Good morning"), "nbox" (Inbox), "Everything", "TYPO3 versions in u...", "Where your sites are...", and the donut chart. There is no product name, only the URL "/software/t3-ops/". "15 sites at risk" next to "3 of 22 healthy" doesn't add up for me (22 − 3 = 19), unless the 4 left over are a separate warning group, which is my guess.
> - **Pictures 13/14:** The app preview at the bottom is in German ("Suchen oder springen ...") while the page is in English. The two pictures are nearly identical.
> - **Picture 15:** It's unclear how MedAtlas relates to TYPO3 or to the rest of the film. A dark band at the bottom is unexplained.
> - **Picture 16:** The left edge is cut ("alue", "very approved...", "umbers"). The small text under the "ACME" logo is unreadable. Numbers use German format ("€26,3 Mio.") in English text. Terms like "Σ EBIT / Σ capital employed", "pp" and "hurdle" are finance jargon. The project counts (2 + 8 + 28 = 38 checked, plus 19 "no baseline") took me a moment to work out.
> - **Picture 17:** The ten thumbnails are too small to read anything beyond the big headlines.
> - **Picture 19:** The last menu item is cut off ("L...").
> - **Picture 22:** The right-hand cards are cut off ("A2UI, AG-UI, A2A, UCP an...", "where your ins..."). The acronyms and "Agent Nexus" are not explained.
> - **Picture 23:** It shows `ddev start` and a download address, but no step between downloading and starting. The address (typo3-lab.webconsulting.at) differs from the ddev.site addresses shown earlier.

**Result: passed.** Product (one downloadable TYPO3 v14 installation with everything webconsulting builds) and
audience (agencies and their clients) named from the pictures alone; every tool the voice names was seen.

Changed after it: the opening picture (live page instead of the older Styleguide screenshot). Left, with the
reason: the T3 Ops and CapexOne crops of the proof film (unchanged from F0; their numbers are the evidence), the
German app preview under the Ledger page's English headline (the page as it is; Ledger has no English
interface), the preset ids on the themes page (the page shows them), the close's `ddev start` (the planner's line;
the report proposes `bash install.txt`, the lab's real first command).

## 2026-12-05, finished with voice (F5, round 4)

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

## 2026-12-05, round 6 (F5): on its page

The capture worker's refreshed render `lab-overview-f09d8e1b.mp4` checked against round 4: audio stream, frame count, duration and the four caption tracks identical, loudness and peak unchanged. Seeded (snapshot, dry run, run, second dry run 0), its page's translations brought up to date, the page's cache flushed by tag, its Solr item re-indexed. Page /resources/ (2232): length 55.92 s; tracks en, de, zh, hu; 16/16 views, played to the end in 4 languages; axe en/de: 0 / 0 violations. Old unreferenced files of this id deleted through TYPO3's file API. Report: `films-f5-finish.md`, round 6.
