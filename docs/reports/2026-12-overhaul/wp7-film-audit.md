# WP7 film audit, part 1: the 16 newest films, plus technical and delivery fixes

Written 2026-12-04 by the WP7 implementation agent (Opus 5.5), on branch `overhaul/2026-12`. Nothing is committed.
The committed films were only read: none was re-encoded, re-rendered or re-seeded, and no paid API was called.
Per-film records, each with the exact blind-test prompt: `packages/site_package/Build/Film/reviews/<id>.md`.
Scratch data (frames, measurements, test encodes, scripts) is in `~/lab-backups/2026-12-04/film-audit-scratch/`,
outside the repository.

## Corrections to the brief and the concept

- **There are twelve `skills-*` films, not eleven.** The brief says "the eleven `skills-*`", but there are 12 skill
  groups. This report covers all of them: 16 films.
- **Concept 1.8 "audio is 20–30 % of each file"** holds for the median (20 %), but the range is 14–29 % (all 61 films
  with a `film.json`: 51.1 of 242.8 MB). In `redaktion` audio is only 14.7 %.
- **Concept 1.8 "about 245 MB of MP4 are baked into every Docker image"**: measured 256.8 MB (62 MP4 under
  `packages/site_package`), plus up to 19.8 MB more through `vendor/` (see B.5).
- **Concept 10.5 "`Cache-Control: immutable` for hashed film and poster URLs"** is right to name films and posters
  only. Caption files must not get it: translated tracks (`translate-film-captions.mjs:76-78`) are rewritten under the
  MP4's hash, so a `.vtt` name is not a content hash (B.2).
- **"Every 1080p film is flagged full-range"** is correct, and the matrix is also tagged BT.601 (`bt470bg`), not BT.709
  (B.1).
- **The skill group films have no `cap`.** Only the single-skill films set `cap: 50`
  (`films/skill-film.mjs:83`), so `--list` never warns for any of the 16 films. The 2026-11-08 plan says group films
  run "about a minute"; they run 74–100 s.

## Method

| Step | How |
|---|---|
| Purpose sentence | Written from the film spec (`Build/Film/films/*.mjs`), `film.json` and the page the film sits on |
| Blind test | Frames every 3 s (`ffmpeg -ss t -frames:v 1 -vf scale=960:-2`) copied to anonymised folders `case01`–`case16` (random order, no film name in any path), plus the English transcript from `film.json`. One fresh general-purpose subagent per film got only that and the question; the prompt template is below and the exact prompt is in each review file. Graded pass / vague / fail against the purpose sentence |
| Scene clock | `lib/timeline.mjs` with `audio/<id>/narration.json`, plus LEAD 1.5 s; it reproduces every film's length to the millisecond |
| Dead beats | `freezedetect` at −40 dB ("still") and −30 dB ("slow drift only"), minimum 1 s, minus the spans where a word is spoken (word timings; gaps under 0.8 s count as speech); reported when > 2.5 s |
| Brightness | `signalstats` YAVG at 10 fps; the mean over 0.8 s before and after each scene boundary, and the steepest 100 ms step; reported when \|Δ\| ≥ 60 of 255. Profiles at 30 fps confirmed ~0.3 s cross-fades |
| Text | The blind testers' "could not read" lists, checked against the frames where they claimed a defect |
| Captions | Characters per second per English cue (flag > 20), cue duration, cue start vs timeline |
| Narration pauses | Gaps between words inside a line and between lines of one scene (flag > 0.8 s) |
| Sound | `ebur128=peak=true` (integrated, LRA, true peak) |

Blind-test prompt (the template; `{…}` filled per film):

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: {n} files in the folder {dir}/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to {last} (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
{transcript}

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

## Summary

Classes: **P** picture-only (`--refresh-picture`: the timing, sound and captions stay), **N** needs new narration
(blocked: paid takes and the owner's go), **D** delivery. The P/N/D counts include the shared findings below.

| Film | Length | Purpose sentence ("After this film the viewer knows that …") | Blind-test answer | Grade | P / N / D |
|---|---|---|---|---|---|
| [redaktion](../../../packages/site_package/Build/Film/reviews/redaktion.md) | 139 s | Typewright lets TYPO3 editors write, translate and prepare pages, news and media in a Mac app while TYPO3 keeps publishing under review. | Typewright is a Mac app from webconsulting. Editors and content teams who run TYPO3 sites use it to write and manage pages, news, media and translations in several languages. Drafts stay on the Mac, and TYPO3 still reviews and publishes the changes. | **pass** | 9 / 1 / 1 |
| [agentic-skills](../../../packages/site_package/Build/Film/reviews/agentic-skills.md) | 73 s | typo3-skills (61 open-source skills in 12 groups) lets developers who work with a coding agent (Claude Code, Codex, Cursor, Gemini) have it do whole TYPO3 v14 jobs the way experienced TYPO3 developers do them. | typo3-skills is an open-source set of 61 add-on skills, in 12 groups, that you install with one script. It is for developers who use AI coding agents (Claude Code, Codex, Cursor, Gemini and others) on TYPO3 v14 projects, and it teaches the agent how to do whole TYPO3 jobs properly, such as upgrades, content, accessibility and security. | **pass** | 8 / 0 / 1 |
| [ai](../../../packages/site_package/Build/Film/reviews/ai.md) | 64 s | the lab’s 11 AI tools let a TYPO3 team use AI for editing, coding and outside agents, with a person approving every change. | It is a demo lab of 11 AI tools for TYPO3 v14 at typo3-lab.webconsulting.at/ai/. It is for TYPO3 site teams (editors, admins and developers) who want AI chat, AI coding agents and their skills, and outside agents working on their site, with people approving every change. | **vague** | 9 / 1 / 1 |
| [lab-overview](../../../packages/site_package/Build/Film/reviews/lab-overview.md) | 59 s | one downloadable TYPO3 v14 installation lets agencies and clients see and try everything webconsulting builds: website tools, AI tools, four products and ten templates. | This looks like webconsulting's "TYPO3 lab": one TYPO3 v14 installation you can download that shows everything the agency builds (website tools, AI tools where people approve every change, four business apps, ten live template sites and a strategy for AI agents). It seems aimed at TYPO3 agencies, developers and possible clients. The film never says who it is for, so that last part is my guess. | **vague** | 10 / 1 / 1 |
| [skills-accessibility](../../../packages/site_package/Build/Film/reviews/skills-accessibility.md) | 74 s | three open-source agent skills let TYPO3 developers find WCAG 2.2 AA barriers, trace each one to its Fluid template and fix the markup at the source. | It is a set of three open-source AI agent skills for Claude Code, aimed at TYPO3 v14 developers who build sitepackage frontends. The first scans a site against WCAG 2.2 AA and traces each finding to its Fluid template. The second fixes the markup at the source. The third gives accessible patterns and checklists for common components. | **pass** | 9 / 1 / 1 |
| [skills-code-migration](../../../packages/site_package/Build/Film/reviews/skills-code-migration.md) | 90 s | four agent skills let TYPO3 developers have a coding agent migrate extension code to v14 (PHP with Rector, TypoScript/FlexForm/Fluid with Fractor), for one extension or many, in reviewable steps. | These are four open-source agent skills for Claude Code, from github.com/dirnbauer/typo3-skills, that help TYPO3 developers and agencies move extensions to TYPO3 v14 automatically. typo3-extension-upgrade handles one whole extension, typo3-rector fixes deprecated PHP, typo3-fractor fixes TypoScript, FlexForms, Fluid and YAML, and typo3-batch applies one change across many extensions in batches you can review. | **pass** | 8 / 1 / 1 |
| [skills-content-modelling](../../../packages/site_package/Build/Film/reviews/skills-content-modelling.md) | 95 s | four agent skills let TYPO3 developers have a coding agent define content types, write records through DataHandler, fix translations and tag news without breaking a relation. | This is a set of four open-source "agentic skills" for TYPO3 v14, used through Claude Code (typo3-content-blocks, typo3-datahandler, typo3-translations, typo3-news-tags). They let TYPO3 developers and integrators describe in plain language what they want: new content types defined in one YAML file each, bulk record imports through DataHandler that keep references intact, fixed labels and translation files, and tags generated for large news archives. | **pass** | 8 / 2 / 1 |
| [skills-design-system](../../../packages/site_package/Build/Film/reviews/skills-design-system.md) | 100 s | four agent skills let frontend developers have a coding agent turn a shadcn/ui design system into TYPO3 content elements, a style-guide page, a Vite build and v14-style icons. | This is a set of four open-source "agentic skills" for TYPO3 v14, used with Claude Code. They turn a design system into Fluid content elements, build a living style-guide page, set up a Vite frontend build, and redraw extension icons in the v14 style. It is for TYPO3 developers and agencies who build sitepackages and extensions. | **pass** | 9 / 2 / 1 |
| [skills-editor-experience](../../../packages/site_package/Build/Film/reviews/skills-editor-experience.md) | 92 s | four agent skills let integrators have a coding agent set up on-page editing, workspaces, record views and CKEditor 5, so editors work on the page instead of in forms. | These are four open-source "agentic skills" for TYPO3 v14 that run in Claude Code (the terminal reads "Claude Code · ~/projects/acme"). The four are typo3-visual-editor, typo3-workspaces, typo3-records-list-types and typo3-ckeditor5, and they are for developers and integrators who set up TYPO3 so editors can type straight on the page, prepare content and publish it when ready, see records as cards or timelines, and get a well-configured rich-text editor. | **pass** | 10 / 2 / 2 |
| [skills-proven-site-upgrade](../../../packages/site_package/Build/Film/reviews/skills-proven-site-upgrade.md) | 85 s | four agent skills let agencies have a coding agent upgrade a v12/v13 site to 14.3 in DDEV and prove, against a sealed baseline, that visitors see no difference. | This is a set of four open-source AI agent skills for Claude Code that upgrade a TYPO3 website from v12 or v13 to 14.3 LTS in a local DDEV copy and prove, with before/after HTTP, markup and screenshot comparisons, that visitors see no difference. It is meant for TYPO3 developers and agencies who run site upgrades. | **pass** | 7 / 1 / 1 |
| [skills-release-open-source](../../../packages/site_package/Build/Film/reviews/skills-release-open-source.md) | 94 s | four agent skills let extension authors have a coding agent prepare a 1.0 release, docs.typo3.org documentation, Core patches and a supply-chain check. | These are four open-source agent skills for TYPO3 v14, used through a coding assistant (the terminal reads "Claude Code"). They help TYPO3 extension developers and Core contributors ship a 1.0.0 release, write documentation that renders on docs.typo3.org, send patches to TYPO3 Core through Forge and Gerrit, and check a project's supply chain and CI before release. | **pass** | 5 / 2 / 2 |
| [skills-search-seo-agents](../../../packages/site_package/Build/Film/reviews/skills-search-seo-agents.md) | 96 s | four agent skills let developers have a coding agent make a TYPO3 site findable by search engines (SEO, JSON-LD), by its own Solr search and by browser agents (WebMCP). | These are four open-source agent skills for Claude Code (typo3-seo, typo3-structured-data, typo3-solr and typo3-webmcp), from github.com/dirnbauer/typo3-skills. They help TYPO3 v14 developers make a site findable by Google, by its own Solr site search and by AI browser agents. | **pass** | 10 / 1 / 1 |
| [skills-security-operations](../../../packages/site_package/Build/Film/reviews/skills-security-operations.md) | 97 s | four agent skills let administrators have a coding agent harden an installation, set editor rights, plan Scheduler jobs and score the project against a standard. | These are four open-source "agentic skills" for TYPO3 v14 that you run from Claude Code with plain prompts, for TYPO3 developers and site operators. They harden an installation before go-live, set up and audit backend editor groups and rights, plan and repair Scheduler jobs, and score a Docker or Compose project repository against a "site conformance gold standard". | **pass** | 5 / 2 / 1 |
| [skills-testing-quality](../../../packages/site_package/Build/Film/reviews/skills-testing-quality.md) | 86 s | four agent skills let extension developers have a coding agent turn each bug into a failing test, build Playwright journeys, check conformance and simplify code without changing behaviour. | It's an open-source set of four agent skills for Claude Code (typo3-testing, typo3-playwright, typo3-conformance, typo3-simplify), for TYPO3 v14 extension developers. They turn a bug report into a failing test before the fix, run browser tests of visitor and editor journeys with Playwright, score an extension against TYPO3 standards, and simplify code without changing what it does. | **pass** | 5 / 1 / 1 |
| [skills-upgrade-planning](../../../packages/site_package/Build/Film/reviews/skills-upgrade-planning.md) | 95 s | four agent skills let agencies have a coding agent estimate an LTS upgrade per extension, migrate the project in reversible steps and review past upgrade runs. | These are four open-source agent skills for Claude Code that help TYPO3 developers and agencies plan and run a move to TYPO3 v14 LTS. The skills estimate the effort per extension, upgrade the project around the code, carry out migration steps one at a time with a rollback point, and review past upgrade runs. | **pass** | 5 / 2 / 1 |
| [skills-v14-development](../../../packages/site_package/Build/Film/reviews/skills-v14-development.md) | 88 s | four agent skills let developers have a coding agent write current v14 code (APIs, TypoScript, backend Web Components) and run it in DDEV instead of guessing from older versions. | This is a set of four open-source agent skills for AI coding agents such as Claude Code (github.com/dirnbauer/typo3-skills). They help TYPO3 developers get correct v14 code: they check APIs against the installed v14 source, look up TypoScript locally, build backend Web Components with Lit, and run TYPO3 in DDEV. | **pass** | 6 / 0 / 2 |
**Grades: 14 pass, 2 vague, 0 fail.** No film fails the 6547 test, but the grade flatters the skill films. The
narration carried the clarity, not the picture: in 5 of the 12 group films the brightest frame stays
under luma 40: four are terminal prompts and text cards only, and security-operations adds one dark backend screenshot
that shows no result, and every tester's first complaint was "the
prompt is typed, the answer never appears". The ai and lab-overview hubs are vague because they list instead of
promise. `agentic-skills` passes only on its soundtrack, because a third of its picture is blank.

### What every film shares

| Category | Finding | Class |
|---|---|---|
| Weak first five seconds | 0–1.5 s is a silent start card with the header only ("X in N seconds"). 1.5–~8 s is a hook card that states a problem. The product's benefit comes with the title card at 6.7–10.4 s. On the 12 group films the hook card is text alone on an empty dark stage. On 5 films the hook card's text differs from what the voice says (proven-site-upgrade, testing-quality, release-open-source, editor-experience, design-system) | P |
| Dead beat | Every film ends on 3.0–4.7 s of still, silent end card (end-card hold 3.6 s + TAIL 0.8 s, minus the fade). No other span is still at −40 dB while silent. Near-still silent spans of 2.6–3.4 s (slow drift only) sit at scene changes in 8 group films (10 spans) | P |
| Brightness | Shot scenes are white UI on a near-black stage (luma 16–20 vs 120–147) and cross-fade in ~0.3 s; this is 6721's "hard dark-to-white cut". 27 such cuts (|Δ| ≥ 60) in 11 films, including the white shot into the dark end card; `redaktion` additionally dips to an empty stage at each of its 15 shot changes | P |
| Text | The chapter label top left and window titles are tiny and low-contrast; every tester named them. The lower-third caption box covers the very evidence the narration points at in 8 films (accessibility, code-migration, content-modelling, editor-experience, proven-site-upgrade, search-seo-agents, ai, lab-overview) | P |
| Captions | None over 20 chars/s (max 15.2), shortest cue 2.8 s, cue starts equal the timeline to the ms; no finding | – |
| Narration pauses | None over 0.8 s inside a scene, in any film; no finding | – |
| Sound | Integrated −16.1 to −16.2 LUFS (target −16), LRA 5.1–6.4 LU: neither flat nor pumping. True peak above −1 dBTP in 3 films: release-open-source −0.3, editor-experience −0.8, v14-development −0.9 | D |
| Colour | `yuvj420p`, full range, BT.601 matrix (B.1) | D |
| Length | `redaktion` 139 s; 7 group films 91.8–99.5 s; the rest 59–89.7 s. No cap is set on any of the 16 | N |

## Per film

### redaktion

Grade **pass**: Product, audience, the local-draft/TYPO3-publishes split and the benefit all came through.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Typewright in fifteen features”). 1.5–7.4 s: a hook card with the problem (“One page. Four languages. A deadline.”) and the line “One page, four languages, a dozen images, and a deadline.”. The benefit is not said until the title card at 7.4 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 133.9–138.7 s | dead beat | End card: 4.7 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 18.5 s | brightness jump | Mean luma 29 → 108 (Δ +79 on 0–255) in a ~0.3 s cross-fade, from title: Typewright to shot: Every page. Every language.; steepest 100 ms step 30. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 129.6 s | brightness jump | Mean luma 101 → 33 (Δ -67 on 0–255) in a ~0.3 s cross-fade, from shot: Review every change. Then publish. to end: Write now. Publish when you are ready.; steepest 100 ms step 50. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| 18.5–129.5 s | brightness | Every one of the 15 shot changes dips to an empty dark stage for ~0.5 s (luma 108 → 20 → 108, steepest 100 ms step 39–56). The result is a 7-second pulse through the whole film, and blind frames at 42, 57, 81, 111 and 123 s caught only blur. | P |
| all shots | unreadable | The app UI is German under English narration, and window edges and dialog buttons are cropped (21–24, 30, 45–54, 78, 90–96 s). The rich-text and link dialogs at 66–78 s are too small at 1080p. | P |
| 114 s | unreadable | The "alt text where the image is used" shot shows an MP4 reference ("Automatisch abspielen"), not an image. | P |
| 60–63 s | overlap/sync | The narration names tabs, questions and collections, but the shot shows a simple header element. | P |
| 139 s | length | At 139 s it is the longest film audited, 49 s over the 90 s click-to-play threshold. A shorter cut needs new timing, and the narration cache is gone, so it needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### agentic-skills

Grade **pass**: The sentence is right, but only because the narration carried it: three of the six shots (about 24 s) are blank browser windows with a broken-image icon. Pass on the sentence, fail on the picture.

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

### ai

Grade **vague**: The answer is "a demo lab of 11 AI tools", a catalogue rather than one product. The audience is guessed ("site teams") and two tools (AI chat, MCP Server) were never seen clearly. The "people approve" idea did come through.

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

### lab-overview

Grade **vague**: The tester got "one downloadable installation that shows everything" but said outright that the film never says who it is for. Several labels contradicted their screenshots.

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

### skills-accessibility

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Accessibility in 74 seconds”). 1.5–9.0 s: a hook card with the problem (“Every barrier, traced to its template.”) and the line “An accessibility report helps when every finding points to the template that causes it.”. The benefit is not said until the title card at 9.0 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 70.7–74.2 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 64.5–67.1 s | dead beat (near-still) | 2.7 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-a11y: patterns for common componen” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 23.1 s | brightness jump | Mean luma 20 → 135 (Δ +114 on 0–255) in a ~0.3 s cross-fade, from terminal: Scan our DDEV site at https://acme.ddev.site and t to shot: typo3-wcag22-aa-agentic: scans that name the templ; steepest 100 ms step 45. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 30.1 s | brightness jump | Mean luma 121 → 18 (Δ -103 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-wcag22-aa-agentic: scans that name the templ to terminal: Our accordion content element is just nested divs ; steepest 100 ms step 71. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): none. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-wcag22-aa-agentic, typo3-accessibility, typo3-a11y. That needs new timing, which means new takes while the narration cache is gone. | N |
| 24–27 s | overlap | The lower-third caption box covers the axe findings, the one place where "finding → template" would be visible. Move or shorten the box, or crop the shot (`focus`). | P |
| 39–66 s | overlap/sync | The cards do not match the narration: the voice talks about Fluid/PHP/JS patterns and navigation and filters, while one card is about the backend modal. | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### skills-code-migration

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Automated code migration in 90 seconds”). 1.5–9.3 s: a hook card with the problem (“Forty extensions. One deprecated API.”) and the line “Forty extensions, one deprecated API, and nobody wants to fix it by hand.”. The benefit is not said until the title card at 9.3 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 86.2–89.2 s | dead beat | End card: 3.0 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 44.8 s | brightness jump | Mean luma 19 → 133 (Δ +114 on 0–255) in a ~0.3 s cross-fade, from terminal: Automatically fix the deprecated PHP calls in Clas to shot: typo3-rector: deprecated PHP, fixed by rules; steepest 100 ms step 46. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 53.1 s | brightness jump | Mean luma 115 → 16 (Δ -99 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-rector: deprecated PHP, fixed by rules to terminal: I ran Rector and it left every .yaml and .typoscri; steepest 100 ms step 68. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-extension-upgrade, typo3-rector, typo3-fractor. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-batch. That needs new timing, which means new takes while the narration cache is gone. | N |
| 48–51 s | overlap | The caption box covers "[OK] Rector is done!", the line the narration ends on. | P |
| 63 s | dead beat | Empty stage between the Fractor prompt and its cards (blind tester). | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### skills-content-modelling

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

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

### skills-design-system

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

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

### skills-editor-experience

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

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

### skills-proven-site-upgrade

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Proven site upgrade in 85 seconds”). 1.5–7.6 s: a hook card with the problem (“An upgrade is done when nothing changed. Can you prove it?”) and the line “An upgrade is done when visitors see no difference. Can you prove it?”. The benefit is not said until the title card at 7.6 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 81.6–85.2 s | dead beat | End card: 3.6 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 24.3 s | brightness jump | Mean luma 21 → 135 (Δ +114 on 0–255) in a ~0.3 s cross-fade, from terminal: Update this TYPO3 12 project to 14.3 in DDEV and m to shot: typo3-upgrade-run: the whole upgrade, proven; steepest 100 ms step 47. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 32.6 s | brightness jump | Mean luma 128 → 18 (Δ -110 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-upgrade-run: the whole upgrade, proven to terminal: Start the discovery for our v12-to-v14 site update; steepest 100 ms step 58. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-upgrade-run. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-upgrade-intake, typo3-upgrade-baseline, typo3-upgrade-closure. That needs new timing, which means new takes while the narration cache is gone. | N |
| 27–30 s | overlap | The caption box covers the bottom of the SUMMARY.md table, and its jargon ("Blocks Contract A", "different 60 / pass") goes unexplained. | P |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### skills-release-open-source

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Release and open source in 94 seconds”). 1.5–9.5 s: a hook card with the problem (“From the first release to Core patches.”) and the line “Shipping an extension takes more than code: a release, documentation and a safe supply chain.”. The benefit is not said until the title card at 9.5 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 90.6–94.0 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-initial-release, typo3-core-contributions, enterprise-readiness. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-docs. That needs new timing, which means new takes while the narration cache is gone. | N |
| 27 s | unreadable | An un-narrated card is on screen for less than 3 s. | P |
| whole film | sound | True peak -0.3 dBTP is above −1 dBTP (EBU R128 / streaming limit). The limiter caps sample peaks at 0.84 (−1.5 dBFS), and AAC encoding overshoots it. Re-encode only the audio through a true-peak limiter (no new narration), and make the pipeline limiter true-peak aware. | D |
| 94 s | length | 94.0 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### skills-search-seo-agents

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Search, SEO and agents in 96 seconds”). 1.5–10.4 s: a hook card with the problem (“Found three ways: search, site search, agents.”) and the line “A site now has to be found three ways: by search engines, by its own search and by AI agents.”. The benefit is not said until the title card at 10.4 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 92.5–96.0 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 37.7–40.3 s | dead beat (near-still) | 2.6 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-seo: the right page in the right l” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 49.0 s | brightness jump | Mean luma 19 → 135 (Δ +117 on 0–255) in a ~0.3 s cross-fade, from terminal: Add LocalBusiness and opening-hours structured dat to shot: typo3-structured-data: JSON-LD from visible conten; steepest 100 ms step 44. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 55.6 s | brightness jump | Mean luma 126 → 16 (Δ -109 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-structured-data: JSON-LD from visible conten to terminal: The indexing queue has been stuck at 12,000 items ; steepest 100 ms step 56. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 81.4 s | brightness jump | Mean luma 20 → 137 (Δ +117 on 0–255) in a ~0.3 s cross-fade, from terminal: Make the search and the contact form on this TYPO3 to shot: typo3-webmcp: typed browser tools for agents; steepest 100 ms step 48. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| 88.5 s | brightness jump | Mean luma 138 → 33 (Δ -105 on 0–255) in a ~0.3 s cross-fade, from shot: typo3-webmcp: typed browser tools for agents to end: Open source. Help us improve them.; steepest 100 ms step 56. A dark stage to a white UI (or back). Fix: fade the shot up over ≥ 0.8 s or dim it under a dark frame first. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-seo, typo3-structured-data, typo3-solr, typo3-webmcp. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| 48–51 s | overlap | The caption box covers the JSON-LD graph that the narration ("the graph says what the page shows") is about. | P |
| 96 s | length | 96.0 s. No `cap` is set for group films (only the single-skill films have `cap: 50`), and the 2026-11-08 plan says “about a minute”. Over 90 s it falls under the proposed click-to-play rule. Shortening changes the timing and needs new takes. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### skills-security-operations

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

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

### skills-testing-quality

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“Testing and code quality in 86 seconds”). 1.5–6.7 s: a hook card with the problem (“Every bug becomes a test.”) and the line “A bug that comes back should have been a test the first time.”. The benefit is not said until the title card at 6.7 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 82.1–85.4 s | dead beat | End card: 3.4 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 75.8–78.5 s | dead beat (near-still) | 2.7 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-simplify: clearer code, same behav” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-testing, typo3-conformance, typo3-simplify. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| terminal scenes | unclear result | No room for output without lengthening the scene: typo3-playwright. That needs new timing, which means new takes while the narration cache is gone. | N |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

### skills-upgrade-planning

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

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

### skills-v14-development

Grade **pass**: The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

| Time | Category | Finding | Class |
|---|---|---|---|
| 0–5 s | weak opening | 0–1.5 s: the silent start card shows the header only (“TYPO3 v14 development in 88 seconds”). 1.5–9.7 s: a hook card with the problem (“TYPO3 v14, written the v14 way.”) and the line “Agents still write TYPO3 code from old memory. These skills teach them version fourteen.”. The benefit is not said until the title card at 9.7 s. Fix picture-only: the silent start card and the hook card can state the benefit in words. | P |
| 84.2–87.7 s | dead beat | End card: 3.5 s still (freezedetect −40 dB) and silent. The CTA needs some of that time to be read, so add slow motion (push-in, the install line typing) rather than cutting it, which would change the duration. | P |
| 33.0–35.9 s | dead beat (near-still) | 2.9 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-v14-reference: the API as v14 has ” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| 78.2–80.7 s | dead beat (near-still) | 2.5 s with no narration and only slow drift (still at −30 dB, not at −40 dB), at the change from points “typo3-ddev: a running TYPO3, locally” to the next scene. Start the typing or the cards earlier inside the same scene length. | P |
| throughout | unreadable | The chapter label top left (“NN / NN NAME”, progress dashes) and window titles are tiny and low-contrast at 1080p and unreadable on a phone (named by the blind tester). | P |
| terminal scenes | unclear result | Each “You say” terminal shows only the prompt, never what the skill returned (the blind tester's main complaint). Scenes with room for real output inside their current length (≥ 3 lines after typing, with the 3.6 s result hold): typo3-v14-reference, typo3-typoscript-ref, typo3-webcomponents, typo3-ddev. Real-demo rule: the output must come from an actual skill run, not invented text. | P |
| whole film | sound | True peak -0.9 dBTP is above −1 dBTP (EBU R128 / streaming limit). The limiter caps sample peaks at 0.84 (−1.5 dBFS), and AAC encoding overshoots it. Re-encode only the audio through a true-peak limiter (no new narration), and make the pipeline limiter true-peak aware. | D |
| whole film | delivery | Flagged full range (`yuvj420p`, `color_range=pc`, `bt470bg`); see Part B.1. Fixed in the pipeline; this film picks it up when it is next re-rendered. | D |

## Re-cut first (ranked)

| # | Film | Why first | Work |
|---|---|---|---|
| 1 | agentic-skills | 24 s of 73 s are blank broken-image windows on the hub page of the skills section. It is a defect, not a matter of taste | P: re-capture three stills, refresh |
| 2 | lab-overview | Vague grade, labels name the wrong tool for ~0.3 s at each change, seven tools in 9 s, three German product screens. Placed on /resources | P now; N for a stated audience |
| 3 | ai | Vague grade, two of the named tools never seen sharp, a "Warning" line in a promo | P now; N for one promise |
| 4 | redaktion | The only paid product film. A 15× pulse to an empty stage, German UI under English voice, 139 s | P now; N for a short cut |
| 5 | skills-search-seo-agents, skills-editor-experience | 4 dark↔white cuts each; the caption box hides the evidence (JSON-LD graph; timeline entry) | P |
| 6 | skills-accessibility, -code-migration, -content-modelling, -proven-site-upgrade, -design-system | 1–2 dark↔white cuts; covered evidence (axe findings, "Rector is done", wizard, summary table); narration/screen mismatches | P |
| 7 | skills-release-open-source, -testing-quality, -upgrade-planning, -v14-development, -security-operations | Clear narration but no real result in any frame; picture is prompts and text cards only | P where the scene has room (list below), N otherwise |

## Cost-free plan (picture only)

Every item below keeps each scene's start and end, so `--check-picture` passes and the soundtrack and all four
caption tracks stay byte-identical (`docs/content/film-captions.md`). Render time only; the lab must run for
re-captures (needs `vendor/`, WP0).

**Applies to all 16 films, shared code in `film.html` / `lib/backgrounds.mjs`:**

1. *Opening.* The silent start card (0–1.5 s) gets the benefit as a subline under the header, for example
   "Agent skills that trace every barrier to its template" (from `video.description`). Align the 5 hook-card texts
   with what the voice says.
2. *Brightness.* White UI shots fade up over ≥ 0.8 s and enter at reduced exposure, or sit in a dark window frame
   with a dimmed screenshot that brightens after 0.5 s. That takes the 27 measured cuts from ~+110 luma in 0.3 s to
   a ramp. `redaktion`: overlap the outgoing and incoming windows instead of fading through an empty stage.
3. *End card.* The 3.0–4.7 s still end card gets motion inside the same length: a slow push-in, or the clone line
   typing out.
4. *Small text.* Chapter label and window titles at least 1.5× and above 4.5:1 contrast. Caption boxes move off the
   evidence or the shot's `focus` is cropped so the evidence sits above the box (accessibility 24–27 s, code-migration
   48–51 s, content-modelling 27–30 s, editor-experience 27–30 s and 60–63 s, proven-site-upgrade 27–30 s,
   search-seo-agents 48–51 s).
5. *Near-still spans* (10 spans in 8 group films, listed per film): start the next scene's typing or cards earlier
   inside the unchanged scene boundaries.

**Per film:**

| Film | Scenes that change, and how |
|---|---|
| agentic-skills | Re-capture `stills/skills-hub-groups.png`, `stills/skills-hub-mtug.png` and `stills/skills-find.png` from `/ai/agentic-skills/` and `/find/`, and re-capture `frontend-feature-skills-install` without the "Could not detect project root" warning (scene "Install", 15.8–23.8 s). Header "in a minute" → "in 73 seconds" |
| lab-overview | Website-tools montage (11.1–20.8 s): 4 items instead of 7, cued on "design", "editing", "search", "forms" so each holds ≥ 1.2 s; label and picture switch on the same frame. Software montage: English screenshots and a T3 Ops label. Strategy shot: a headline |
| ai | Montages: cue the AI chat and the MCP Server earlier so each is sharp for ≥ 1 s; cards off the screenshots' content; install terminal re-captured (shared with agentic-skills) |
| redaktion | Shot changes as above; captures in English UI (the app's language set to English for the captures, the same demo content); `focus` boxes that keep dialog buttons in frame; f13 with an image reference instead of an MP4 |
| Skill group films | Real skill output under the prompt, recorded from an actual run (real-demo rule, `skill-group-film.mjs` header), in the scenes that have room without lengthening: code-migration (extension-upgrade, rector, fractor), content-modelling (translations), design-system (shadcn-content-elements, design-system-page, icon14), editor-experience (visual-editor, records-list-types), proven-site-upgrade (upgrade-run), release-open-source (initial-release, core-contributions, enterprise-readiness), search-seo-agents (all four), security-operations (security), testing-quality (testing, conformance, simplify), upgrade-planning (effort-model, project-upgrade, migration), v14-development (all four). Room per scene is in each review file |

Not cost-free, even though the voice would not change: anything that moves a scene boundary. The narration cache
`~/.cache/lab-films` is gone, and the mixed AAC track cannot be split back into voice and music, so `--remix` is
impossible and any re-timing means new takes.

## Needs new narration (blocked: costs money, needs the owner's go)

Because the cache is gone, approving **any** N item for a film means re-voicing the whole film. A take is one line.

| Film | Why | Takes (lines) | Characters spoken |
|---|---|---|---|
| ai | Vague: name one outcome and one audience | 6 | 637 |
| lab-overview | Vague: say who it is for | 8 | 538 |
| redaktion | Shorter cut under 90 s (for example 8 of the 15 features) | ~12 of today's 18 | ~950 of 1,433 |
| 7 group films over 90 s (content-modelling, design-system, editor-experience, release-open-source, search-seo-agents, security-operations, upgrade-planning) | Shorter, nearer the plan's "about a minute", and room for real output in the scenes that have none | 11 each, 77 | 6,567 |
| skills-accessibility, -code-migration, -proven-site-upgrade, -testing-quality | Only for the terminal scenes without room for output | 9–11 each, 42 | 3,279 |
| **All of the above** | | **~145** | **~12,000** |

No price is given: this audit did not call fal.ai or look up its prices. The owner decides per film; the P work does
not depend on it.

---

# Part B: technical and delivery fixes

## B.1 Colour range

**Before.** ffprobe on three films:

| Film | pix_fmt | color_range | color_space | primaries / transfer |
|---|---|---|---|---|
| redaktion-302a9b79.mp4 | yuvj420p | pc | bt470bg | unknown / unknown |
| skills-accessibility-c67f50af.mp4 | yuvj420p | pc | bt470bg | unknown / unknown |
| ai-d058bfa8.mp4 | yuvj420p | pc | bt470bg | unknown / unknown |

(agentic-skills reads the same, and all 16 audited films do.) The data matches the tag: Playwright's JPEG frames
are full-range BT.601, and `-pix_fmt yuv420p` passed them through unchanged. A stored frame of
skills-accessibility at 12 s has min Y 2, max Y 255, and **34.7 % of its pixels below 16**: the dark stage lives
under the limited-range floor.

**Is it visible?** Not in a player that honours the flag: decoding the old pipeline's output with the flag honoured
reproduces a test chart within 2 levels of 255. In a player or tool that ignores the flag and assumes limited
BT.709 (some hardware decode paths, older Android players, editors and re-encoders that drop the VUI), the same
frame decodes with mean luma 24 instead of 33. Everything below Y 16 (a third of the frame, the stage) clips to
black, the gradient bands, and the violet glow shifts towards blue (601 vs 709 matrix). Side-by-side:
`~/lab-backups/2026-12-04/film-audit-scratch/colour/compare.jpg`. So it is a robustness defect, not something a
current Chrome, Safari or Firefox user sees.

**Fix** (`Build/Film/lib/encode.mjs`, used by `render-films.mjs`). Both the intermediate and the web encode now
convert, then tag:

```text
-vf scale=in_range=pc:out_range=tv:in_color_matrix=bt601:out_color_matrix=bt709,format=yuv420p,
    setparams=range=tv:colorspace=bt709:color_primaries=bt709:color_trc=bt709
-color_range tv -colorspace bt709 -color_primaries bt709 -color_trc bt709
```

`setparams` is needed: with the output options alone, ffmpeg 9.1 left primaries and transfer "unknown".

**After** (a chart of #060608 / #7b51da / white / grey, through both encodes): `yuv420p, tv, bt709, bt709, bt709`.
Stored Y is 21 for the stage black (was 6) and 235 for white (was 255). Decoded with the tags honoured, the chart
comes back within 5 levels (chroma subsampling plus rounding). A real-ffmpeg test
(`Tests/JavaScript/FilmEncoding.test.mjs`) locks this in.

**The committed films are not re-encoded.** Each one gets the fix when it is next rendered. Note that
`--refresh-picture` renders a new picture, so it applies the fix too, while `--remix` copies the old video stream and
keeps the old tag.

## B.2 Caching of hashed film files

**Before** (`curl -I` against `https://webconsulting-typo3-lab.ddev.site`): `.mp4`, poster `.webp` and `.vtt` under
`/fileadmin/films/` all `cache-control: max-age=2592000` (one month, from `ExpiresByType video/mp4` /
`image/webp` / `ExpiresDefault` in `public/.htaccess`).

**Change** (`public/.htaccess`, after the browser-caching block). Inside an `<If>` on the request URI, for
`/fileadmin/films/<id>/`, `/fileadmin/webcon-templates/overview/` (webcon-templates' overview film) and
`/_assets/<hash>/Styleguide/Video/` (Desiderio's style-guide film), a file named `…-<8 hex>.mp4|webp` gets
`Cache-Control: public, max-age=31536000, immutable` and a one-year `Expires`. Desiderio and webcon-templates name
their films the same way (`render-film.mjs:178`: the first 8 hex of the MP4's SHA-256).

**After:**

| URL | Cache-Control | Expires |
|---|---|---|
| /fileadmin/films/redaktion/redaktion-302a9b79.mp4 | public, max-age=31536000, immutable | +1 year |
| /fileadmin/films/redaktion/redaktion-poster-302a9b79.webp | public, max-age=31536000, immutable | +1 year |
| /fileadmin/webcon-templates/overview/templates-film-920eb965.mp4 and its poster | public, max-age=31536000, immutable | +1 year |
| /_assets/92f41e06…/Styleguide/Video/desiderio-film-5834b0aa.mp4 | public, max-age=31536000, immutable | +1 year |
| /fileadmin/films/redaktion/redaktion-302a9b79.de.vtt | max-age=2592000 (unchanged, on purpose) | +1 month |
| /fileadmin/desiderio-starter/miriam-cohen-b66ddf81.jpg (hash-like name outside the film folders) | max-age=2592000 (unchanged) | +1 month |
| / | private, no-store (unchanged) | – |

Range requests still answer 206.

*Why not the `.vtt` files:* `translate-film-captions.mjs` writes `<id>-<mp4 hash>.<lang>.vtt`, and re-running it
after a correction overwrites the same name. Making them immutable would pin a wrong caption for a year. If captions
should be immutable too, name them after their own content hash first.

**Production.** `Dockerfile.coolify` enables `expires` and `headers` (`a2enmod … expires headers …`, line 59).
`public/.htaccess` enters the image with `COPY . .` (it is not in `.dockerignore`). `docker/coolify/apache-vhost.conf`
sets `AllowOverride All` on `/var/www/html/public`. `apache-security.conf` unsets only its own security headers,
not `Cache-Control`. `fileadmin` is a volume, but the rule lives in `public/.htaccess`, outside it. Traefik in front
does not cache. One consequence: the lab is behind basic auth, and `public` lets a shared cache keep a response to an
authenticated request. These are the published marketing films, so that is acceptable, but drop `public` if a private
film is ever served from these folders.

## B.3 Audio bitrate

The render script now takes `--audio-bitrate=<n>k` (validated 48–320k). The default is 112k, unchanged
(`DEFAULT_AUDIO_BITRATE` in `lib/encode.mjs`), so every future render sounds as today unless the owner chooses
otherwise. No committed film was changed.

What 80 kbit/s would save. The audio was re-muxed in scratch, encoded from the existing 112k AAC, which is a
pessimistic second generation; a real render encodes from the WAV.

| Film | MP4 now | MP4 at 80k | Saved | Integrated / LRA / sample peak | Energy above 12 / 15 / 17 kHz, 112k → 80k |
|---|---|---|---|---|---|
| redaktion (139 s) | 11.85 MB | 11.34 MB | 0.51 MB (4.3 %) | −16.1 / 5.1 / −1.2 → identical | −48.7 / −57.6 / −67.8 dB → −49.1 / −58.3 / −69.0 dB |
| skills-accessibility (74 s) | 3.79 MB | 3.48 MB | 0.31 MB (8.2 %) | −16.1 / 6.3 / −1.4 → −16.2 / 6.3 / −1.4 | −48.2 / −57.2 / −67.5 dB → −48.5 / −57.9 / −68.7 dB |

Across all 61 films: about **15 MB of 243 MB (6 %)**. The two encodes do not differ measurably in loudness. The
encoder keeps content above 17 kHz at 80k too, and the top octave loses 0.4–1.2 dB. **I did not listen.** This agent
cannot hear, so whether voice and music bed sound different is the owner's listening check; the measurements show no
cut-off. Recommendation: the saving is small (6 %, mostly on short films) and comes with a second-generation encode
for existing films. Use 80k for new renders only if the listening check passes; do not re-encode the archive for it.

## B.4 Long films and autoplay

Over 90 s, all autoplaying (no `film.json` sets `autoplay`; `SeedFilmsCommand::videoOptionsOf()` defaults to
`true`): docx-editor 125.3 s, redaktion 138.6 s, skills-content-modelling 95.5 s, skills-design-system 99.5 s,
skills-editor-experience 91.8 s, skills-release-open-source 94.0 s, skills-search-seo-agents 96.0 s,
skills-security-operations 96.9 s, skills-upgrade-planning 95.2 s. That is 9 films. Proposed, not implemented:

- **Rule:** a film over 90 s starts on a click, with sound; a film can still opt in or out explicitly.
- **Where:** `packages/site_package/Classes/Command/SeedFilmsCommand.php:212`, today
  `$autoplay = $film['autoplay'] ?? true;`, would become `$film['autoplay'] ?? ((float)($film['duration'] ?? 0) <= 90.0)`.
  It uses the existing `film.json` key `autoplay` (documented at line 62: "false starts the film on a click, with
  sound") and the existing `duration`. The seeder already writes the value to the file reference
  (`'autoplay' => $options['autoplay'] ? 1 : 0`, line 429), so a reseed with `--dry-run` would list exactly the
  9 references that change.
- Alternative without code: add `"autoplay": false` to the 9 `film.json` files. That is explicit, but must be
  repeated by hand for every new long film.
- Tests to extend: `Tests/Unit/Command/SeedFilmsPlacementsTest.php` / a new case for `videoOptionsOf()`.

## B.5 Docker image weight

- `.dockerignore` excludes `public/fileadmin` and `packages/*` **except** `!packages/site_package`, and
  `Dockerfile.coolify:70` runs `COPY . .`. So all 62 MP4 under `packages/site_package` (256.8 MB at HEAD, 61 films
  in `Resources/Private/Fixtures/Films` plus `usability-slogans/long`) are in a layer of every image. The seeder
  copies them from there into the `fileadmin` volume.
- Desiderio (6.9 MB style-guide film) and webcon-templates (12.8 MB overview film) are installed by Composer into
  `vendor/` in the image. Neither repository marks the films `export-ignore`, so up to 19.8 MB more come in that way.
  The local nested checkouts currently hold the 1.8 kB placeholders; the sizes are those in Git.
- Two ways out (describe only, concept Q4):
  1. **Fetched at deploy into the `fileadmin` volume.** Films go to object storage (or a release asset) under their
     hash names. `.dockerignore` adds `packages/site_package/Resources/Private/Fixtures/Films/**/*.mp4`, and the
     entrypoint or a deploy step downloads missing hashes before `sitepackage:films:seed`. What changes: the image
     shrinks by ~257 MB and every deploy stops re-uploading the films. The seeder needs a source other than the
     package folder, `film.json` stays in Git as the manifest, and a deploy depends on the storage being reachable.
     6724's "keep media out of Git" is met.
  2. **Git LFS** (git-lfs 3.8.1 is installed here). `*.mp4` and the posters are tracked by LFS. What changes: the
     repository clone shrinks and history stops growing by ~5 MB per re-render. **The image does not shrink**: GitLab
     CI and Coolify check out the LFS objects and `COPY . .` copies them, unless option 1's `.dockerignore` line is
     added too. CI needs LFS fetch enabled, GitLab LFS storage counts against quota, Mutagen syncs the real files as
     before, and the history has to be rewritten (`git lfs migrate`) to reclaim what is already there.
  The two combine: LFS for the repository, deploy-time fetch for the image.

---

# Files and checks

Created:
- `docs/reports/2026-12-overhaul/wp7-film-audit.md` (this report)
- `packages/site_package/Build/Film/reviews/<id>.md`, 16 files
- `packages/site_package/Build/Film/lib/encode.mjs`: colour conversion and tags, encode arguments, audio bitrate option
- `Tests/JavaScript/FilmEncoding.test.mjs`

Modified:
- `packages/site_package/Build/Film/render-films.mjs`: uses `lib/encode.mjs` for the intermediate, web and audio
  encodes; new `--audio-bitrate` option; usage line
- `public/.htaccess`: immutable caching for hashed films and posters

Checks:
- `node --test 'Tests/JavaScript/*.test.mjs'` (= `npm run test:tools`): 11 tests, 11 pass, including the new 3
  (one encodes a real frame with ffmpeg 9.1 and asserts `tv`/`bt709` tags and stored Y 16–24 for black, 230–236 for
  white).
- `node --check render-films.mjs`: OK. No render was run (the lab is not runnable without `vendor/`, and re-renders
  are out of scope).
- PHP unit tests: not run, because no PHP changed (`packages/site_package/Tests` covers the seeder, which this
  work only proposes to change).
- `curl -I` before and after against DDEV, as tabled in B.2.
