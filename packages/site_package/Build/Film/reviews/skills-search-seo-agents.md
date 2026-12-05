# Film review: skills-search-seo-agents

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `skills-search-seo-agents-6f1f2778.mp4`, 96.0 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that four agent skills let developers have a coding agent make a TYPO3 site findable by search engines (SEO, JSON-LD), by its own Solr search and by browser agents (WebMCP).

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case08`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 32 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case08/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame32_t093s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] A site now has to be found three ways: by search engines, by its own search and by AI agents.
[0:10] Search, SEO and agents: four skills for TYPO3 v14.
[0:18] Sitemaps, canonical URLs, hreflang, meta tags, Open Graph and robots rules with EXT:seo.
[0:30] It starts where the symptoms show: language versions mixed up in Google, or a sitemap with only the home page in it.
[0:40] Builds schema.org JSON-LD from the records that render the page, and keeps it through an upgrade.
[0:49] The validator finds no errors. The graph says what the page shows.
[0:56] Runs and debugs Apache Solr search: indexing, facets, suggest, PDFs and stuck queues.
[1:05] A Solr server that accepts documents can still drop unknown fields.
[1:12] Makes search, navigation and forms usable as typed WebMCP tools for browser agents.
[1:21] An agent fills the form. The consent box stays empty; a person sends it.
[1:29] Open source. Clone the skills, and help us improve them.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> These are four open-source agent skills for Claude Code (typo3-seo, typo3-structured-data, typo3-solr and typo3-webmcp), from github.com/dirnbauer/typo3-skills. They help TYPO3 v14 developers make a site findable by Google, by its own Solr site search and by AI browser agents.

What it could not read or understand (condensed):

- 12 s, 90 s: faint/blurred text while fading in
- 30 s, 72 s: blurred transitions
- chapter label and window labels tiny
- 48–51 s: caption box covers the JSON-LD graph – the part the narration talks about
- 84–87 s: no agent visible filling the form; consent text and dropdown cut off; German footer on /en/ page
- structured data and WebMCP have no takeaway cards

**Grade: pass.** The blind sentence names the right product, audience and jobs. It is a list of four jobs rather than one purpose, and it says "for Claude Code" because the terminal title is the only client shown, while the skills also serve Codex, Cursor and Gemini.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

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

Measured with no finding: captions max 14.2 chars/s (limit 20), shortest cue 3.96 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/skills-search-seo-agents/narration.json`); loudness -16.1 LUFS integrated, LRA 5.7 LU, true peak -1.0 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-05, round 2 of finishing (F5)

Rendered with every take (6 of 6) and the `focus` bed (`focus-1`): `skills-search-seo-agents-39b19945.mp4`, 56.30 s, -16.1 LUFS, -1.9 dBTP, LRA 5.5 LU, 0 decode errors, 0 failing checks; with `focus-2` mixed into a scratch file the sound checks pass too. Captions en, de, zh, hu, 13 cues, each at most two lines of 42 columns. Not seeded.

Review loop: largest brightness step within 0.1 s -25.5 at 27.83 s (no flash); no still stretch without voice; no silence at the end; first and last frame in `reviews/skills-search-seo-agents/f5/`.

**Blind test with captions (case-g4).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-g4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t030s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] A site has to be found three ways now:
[0:02] by search engines, by its own search and by AI agents.
[0:07] Four skills cover all three.
[0:11] For search engines:
[0:13] sitemaps, canonical URLs, hreflang and meta tags,
[0:18] starting where the symptom shows.
[0:23] Structured data is built from the records that render the page.
[0:27] The schema check found one error; now none.
[0:33] For your own search:
[0:34] Apache Solr, from indexing and facets to finding why a queue is stuck.
[0:42] For agents: forms become typed WebMCP tools.
[0:47] Chrome runs the tool and fills the form; a person sends it.
[0:52] Open source. Clone the skills, and help us improve them.

Answer in this form, in your own words:
1. What is the product?
2. Who is it for?
3. What does one get from it?
4. List anything on screen you could not read or understand, or that did not make sense to you, each with the frame's second.
```

Answer, verbatim:

> 1. **What is the product?** It is a set of four open-source skills for an AI coding agent. The frames show Claude Code, and labels like "typo3-seo" and "typo3-structured-data". The skills work on TYPO3 websites and cover how a site gets found. One handles search-engine basics: sitemaps, canonical and hreflang links, and meta tags. One builds structured data (schema.org JSON-LD) and checks it. One looks after the site's own Apache Solr search. One turns web forms into typed WebMCP tools that AI agents in Chrome can use.
>
> 2. **Who is it for?** TYPO3 developers, integrators and agencies who run TYPO3 sites. They should be comfortable with a terminal and with an AI coding assistant. They want their sites to be found by Google, by their own search, and by AI agents.
>
> 3. **What does one get from it?** You ask in plain words, for example "Check our language versions for Google", "Add structured data to the news pages", "Why is our search queue not empty?" or "Let agents use our contact form". The agent then does concrete, checkable work:
>    - It checks canonical and hreflang links and the sitemap.
>    - It builds JSON-LD and validates it against schema.org. The video shows the result going from 1 error to 0.
>    - It finds Solr index-queue problems with database queries and a config check.
>    - It exposes a contact form as an agent tool. The tool fills in the form but leaves the consent box unticked and does not send, so a person still reviews and sends it.
>
>    The skills are free to clone and improve.
>
> 4. **What I could not read or understand:**
>    - **2s:** The frame is a dimmed, greyed-out blog post about a spring picnic. It's only an intro shot, and it isn't clear what it has to do with SEO.
>    - **14s:** English and German versions of the blog are faded over each other, so the text is doubled and mostly unreadable. I can guess it means "language versions", but I can't read what is being compared.
>    - **25s:** The label says "typo3-structured-data · Structured data", but the screen shows a TYPO3 changelog page about deprecating the "Lowlevel DatabaseIntegrityCheck class". That has nothing to do with structured data or news pages. It looks like the wrong page was captured.
>    - **30s:** The header names a different project ("film-skills-search-seo-agents") from the other frames ("webconsulting-typo3-lab"). The error it fixes is dateModified being one second before datePublished, which looks like a minor timing glitch rather than a convincing example. The command paths are partly cut off ("/tmp/f1-art.html", "article-after.html").
>    - **36s:** The table columns don't line up with their headers. The highlighted row "pages 294 13 1" is hard to map to items, never_indexed and with_errors. The frame doesn't say why the queue is stuck: it ends with "solr_enabled_read: false" for a site called "agent-nexus" and never explains the link.
>    - **42s:** This frame is very dark and dimmed. The contact form is unstyled plain HTML in a serif font, which looks unfinished, and the message text is cut off mid-sentence ("price list for").
>    - **47s:** "Desiderio support" in the form message is a name I don't know. The tool list is cut short with "…", so I can't see the typed fields.
>    - **53s:** The screen is an empty terminal with only a "$" prompt. The caption says "Clone the skills", but no repository name, URL or clone command is shown, so a viewer doesn't know where to get them.
>    - **Throughout:** Only two of the four skill names are ever shown (typo3-seo and typo3-structured-data). The Solr and WebMCP skills are never named on screen.
>
> All ten frames existed and were viewed.

**Grade: pass.** In one sentence: Four skills that make a TYPO3 site findable by search engines (canonical, hreflang, sitemap), by its own Solr search and by browser agents through WebMCP, with consent and sending left to a person.

**Pictures only (case-g4).** The same frames, no captions, another fresh subagent. Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-g4/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t030s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each in order. None was missing.
>
> **1. Frame by frame**
>
> - **2 s**: A blog page called "Blog classico", showing an article titled "A spring picnic: a packing list" (May 11, 2026). It has a picnic-basket photo, a "Recent posts" sidebar, categories and tags. The picture is dimmed, so the video is fading in. Nothing has been done yet; this is the opening shot of the site.
> - **8 s**: The same article, now at full brightness. Still just the starting point: the website the video is about.
> - **14 s**: A new section starts. A prompt reads "Check our language versions for Google." and a label in the corner says "typo3-seo · Language versions". The blog's start page cross-fades between English ("Sowing herbs on the balcony") and German ("Kräuter auf dem Balkon aussäen"), with the language switch set to EN. So far it only shows that the site exists in more than one language.
> - **19 s**: Same task, now as terminal output labelled "Claude Code … read-only". A curl of the English blog page returns a canonical tag and hreflang alternates for de-DE, en-US, zh-CN and x-default. A second curl shows the blog sitemap.xml answering 200 with XML. Result: the language versions are correctly announced to search engines, and the sitemap is reachable.
> - **25 s**: A new task: "Add structured data to the news pages.", labelled "typo3-structured-data · Structured data". The screen shows a TYPO3-branded page, "Lowlevel DatabaseIntegrityCheck class", a changelog-style entry dated 12/05/2026 about a class deprecated in TYPO3 14.3. It is probably one of the news pages the task is about. **Cannot tell** whether any structured data has been added yet, because this frame only shows the page.
> - **30 s**: The same task in a terminal, checked against schema.org 30.1. The first check of the page's JSON-LD finds 1 error (dateModified is earlier than datePublished, by one second) and 1 note (no image, which Google recommends for articles). A second check, of a fixed version, gives "0 error(s), 1 note(s)", and that line is highlighted. Result: the structured data now passes, and only the image recommendation is left.
> - **36 s**: A new question: "Why is our search queue not empty?", run read-only. Database queries on the Solr index queue show 294 page items, 13 never indexed and 1 with an error; that row is highlighted. News and skill items are fully indexed. Split by site root, root 1400 holds 12 never-indexed pages and root 15 holds 1 page that has an error. A grep shows `solr_enabled_read: false` in the agent-nexus site configuration. Result: the cause is found. Most of the backlog belongs to a site whose Solr indexing is switched off, plus one page that fails.
> - **42 s**: A new prompt is being typed: "Let agents use our contact form." Behind it, dimmed, is a plain contact form already filled in: name "Alex Example", email alex@example.org, and a message beginning "Please send me the price list for…". The consent box is not ticked. This is the setup, and I **cannot tell** from this frame alone who filled in the form.
> - **47 s**: The same task, labelled "Chrome 158 · WebMCP testing". In the browser, `getTools()` lists a tool called `prepare_contact_message`. It fills in name, email and message but deliberately does not tick consent or send, so the visitor reviews and sends. The form state afterwards shows the three fields filled ("…price list for Desiderio support.") and `consentChecked: false`. Result: an agent can fill in the form through WebMCP, and sending stays with the human.
> - **53 s**: An empty black terminal with only a `$` prompt and a cursor. This is the closing frame. **Cannot tell** whether anything else follows, because nothing is shown.
>
> **2. The video as a whole**
>
> The video starts on a TYPO3 blog site. It then runs through four short tasks, each opened by a one-line request: checking the language versions for Google (hreflang and sitemap), fixing the news pages' structured data until it shows zero errors, finding out why the search index queue is not empty (mostly a site with Solr turned off), and letting browser agents fill in the contact form via WebMCP without sending it. Each task ends on terminal or browser output that shows the result. The video closes on an empty terminal.

| beat | read from the pictures |
|---|---|
| 2 Language versions | yes: "the language versions are correctly announced to search engines" |
| 3 Structured data | yes: "the structured data now passes" |
| 4 Site search | yes: "the cause is found. Most of the backlog belongs to a site whose Solr indexing is switched off" |
| 5 Forms for agents | yes: "an agent can fill in the form through WebMCP, and sending stays with the human" |

**Result: 4 of 4, pass.**

**Changed:** First render with all six takes, the lab blog opening and the ask "Why is our search queue not empty?" (planning thread). Caption rule (part C): line 4 no longer leaves "Apache Solr," as a 1-second cue of its own: "For your own search:" / "Apache Solr, from indexing and facets to finding why a queue is stuck."

**Still weak:** The captioned tester read beat 3's first picture (a news article from the TYPO3 changelog, the record the JSON-LD is built from) as "the wrong page", and the cross-fade of the English and German blog (14 s) as unreadable.

**Takes:** none to record again.

## 2026-12-05, round 5 (F5): on its page

Seeded at 20:49–20:50 (a dry run by this worker reported 0 changes); translations of the page brought up to date with `sitepackage:content:translate --pages=…`, the page's cache flushed by tag, the Solr queue item re-indexed. Page /ai/agentic-skills/search-seo-agents/ (uid 8533): length 56.30 s; played to 56.30 s in en, de, zh, hu; tracks en, de, zh, hu; the page language default and showing in all four; 16 of 16 views pass (four languages, light and dark, 390 and 1280 px: poster, MP4, tracks, the page language's track default and showing, duration, texts in the page's language, no overflow, no console error, the film after the first element and nothing moved or doubled); axe en/de: 0 / 0 violations. Old unreferenced files of this id in `fileadmin/films/` deleted through TYPO3's file API (99 for the twelve films). Report: `films-f5-finish.md`, round 5.
