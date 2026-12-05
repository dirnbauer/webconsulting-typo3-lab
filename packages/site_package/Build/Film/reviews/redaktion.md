# Film review: redaktion

Iteration 1, 2026-12-04 (WP7 audit). Reviewed file `redaktion-302a9b79.mp4`, 138.6 s. No change was made to the film. Full report: `docs/reports/2026-12-overhaul/wp7-film-audit.md`.

## Purpose sentence

After this film the viewer knows that Typewright lets TYPO3 editors write, translate and prepare pages, news and media in a Mac app while TYPO3 keeps publishing under review.

## Blind one-sentence test (Wissensbasis 6547)

A fresh general-purpose subagent (Claude Opus 5.5, Claude Code `Agent` tool) got this prompt and nothing else. The frames are one every 3 s, scaled to 960 px wide, copied into an anonymised folder (`case15`).

```text
You are shown a short video as still frames, one every 3 seconds, plus the transcript of its narration. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 47 files in the folder ~/lab-backups/2026-12-04/film-audit-scratch/blind/case15/ named frameNN_tSSSs.jpg, from frame01_t000s.jpg to frame47_t138s.jpg (NN = order, SSS = second in the video, one frame every 3 seconds). Open every one with the Read tool, in order.

Transcript of the narration ([m:ss] = when the line starts):
[0:02] One page, four languages, a dozen images, and a deadline.
[0:07] Typewright is a calm Mac workspace for TYPO3. Your drafts stay on your Mac. TYPO3 stays in charge of publishing.
[0:18] Pages look the way TYPO3 shows them, and language tabs count what is translated.
[0:26] The page assistant places a new page in five steps and keeps it hidden until it is ready.
[0:33] Add an element from TYPO3’s own wizard, Content Blocks included, and fill it in right away.
[0:42] Move elements between columns, duplicate or hide them, and switch languages with one tab.
[0:49] Page properties, from the URL path to the search description, in every language.
[0:57] Edit every field TYPO3 defines, including tabs, questions and other collections.
[1:05] Rich text keeps TYPO3’s markup: abbreviations, language spans, classes and images.
[1:14] Press ⌘K to link a page, a content anchor, a file or a record.
[1:21] News articles get their images and videos, related links, categories and tags.
[1:29] Drafts stay on your Mac. ⌘S sends them to TYPO3, and the save bar confirms it.
[1:37] The media library browses TYPO3’s folders and edits metadata in every language.
[1:44] Uploads show their progress and land in TYPO3’s file storage.
[1:51] Each use of an image gets its own alternative text.
[1:56] Translate with TYPO3’s own command, with the original right under each field.
[2:03] Review every change in a workspace, and publish only after you confirm.
[2:10] Typewright, by webconsulting. Ask us for a demonstration.

Answer in this form:
1. In one sentence: what does this product do, and for whom?
2. Then list anything on screen you could not read or understand, each with the frame's second.
```

Answer, sentence verbatim:

> Typewright is a Mac app from webconsulting. Editors and content teams who run TYPO3 sites use it to write and manage pages, news, media and translations in several languages. Drafts stay on the Mac, and TYPO3 still reviews and publishes the changes.

What it could not read or understand (condensed):

- 3–6 s: hook screenshots too blurred to read
- all app screens: German UI under English narration
- 21–24 s: "✓ 17/17", "Desiderio" unexplained; window edge cut
- 27–39 s: helper text and wizard descriptions unreadable; Content Blocks not marked
- 42 s, 57 s, 81 s, 111 s, 123 s: blurred transitions
- 45–54 s: page-tree labels cut; "per language" not visible
- 60–63 s: narration names tabs/collections, screen shows a simple header element
- 66–78 s: rich text and link dialog tiny, buttons cut
- 84–102 s: EXT:news jargon; save bar cut; thumbnails tiny
- 114 s: "alt text" shown on an MP4
- 126–129 s: "AI Review Test" workspace, no confirmation step

**Grade: pass.** Product, audience, the local-draft/TYPO3-publishes split and the benefit all came through.

## Findings (Wissensbasis 6721 categories)

Class: **P** picture-only (`--refresh-picture`, sound and captions kept), **N** needs new narration (blocked: paid takes, owner go), **D** delivery.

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

Measured with no finding: captions max 14.4 chars/s (limit 20), shortest cue 4.24 s, VTT cue starts equal the timeline (line start − 60 ms) to the millisecond; no narration pause > 0.8 s inside a scene (word timings of `audio/redaktion/narration.json`); loudness -16.1 LUFS integrated, LRA 5.1 LU, true peak -1.2 dBTP.

## Method

Frames: `ffmpeg -ss <t> -frames:v 1 -vf scale=960:-2`. Still picture: `freezedetect` at −40 dB (still) and −30 dB (slow drift only), minimum 1 s, intersected with the narration-free spans from the word timings. Brightness: `signalstats` YAVG at 10 fps around the scene boundaries from `lib/timeline.mjs` (the timeline reproduces the film length to the millisecond). Loudness: `ebur128=peak=true`. Scripts and raw data: `~/lab-backups/2026-12-04/film-audit-scratch/` (outside the repository).

## 2026-12-04, picture refresh for the pipeline fixes (WP7 film batch)

Picture only: the veil over screenshots as their frame arrives, the wide-shot label away from the focus box, and limited-range BT.709 frames (all in `film.html` / `lib/encode.mjs`). Narration, timing, copy and every caption track unchanged. Report: `docs/reports/2026-12-overhaul/wp7-film-batch.md`. Old MP4, poster and `film.json`: `~/lab-backups/2026-12-04/film-batch-scratch/redaktion/old/`.

Footage: none from the film cache. The Typewright screenshots are files in the repository, so nothing had to be captured. Faithfulness: `render-films.mjs --stills=scenes` (62 % into each of the 17 scenes) against the old film's frame at the same time (`compare/pair-*.jpg`, PSNR 27–45 dB). Every pair shows the same screenshot and the same label; the lower ones (46.4, 61.6, 93.7, 108.4 s) differ only in the camera's position at that instant (`compare/low.jpg`).

What changed, at the times the audit names (`compare/audit.jpg`, old left, new right): at 18.7 s the first shot no longer flashes up white but rises out of the stage colour; at the shot changes the audit's blind frames caught (42 s, 57 s) the old film shows a bright blur, the new one the screenshot under the dark veil, so the 7-second white pulse through the film is now a soft dim; 129.7 s (into the end card) is the same. Largest step 56 → 22, changes of 20 or more 49 → 5. `redaktion` has no wide shot, so the label change does not apply.

Left as it is: German app UI under English narration, cropped window edges, the small rich-text and link dialogs (66–78 s); the "alt text" shot at 114 s shows an MP4 reference ("Automatisch abspielen"), not an image; the narration at 60–63 s names tabs, questions and collections over a simple header element; the start card's text; the length (139 s, needs new takes). All of these need new screenshots or new copy, not a picture refresh of the same footage.

```sh
node packages/site_package/Build/Film/render-films.mjs --film=redaktion --check-picture     # picture refresh safe; images loaded
node packages/site_package/Build/Film/render-films.mjs --film=redaktion --refresh-picture   # -> redaktion-e9b557f3.mp4
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=redaktion --pictures-only --dry-run   # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=redaktion --pictures-only             # 1 change
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=redaktion --pictures-only --dry-run   # 0 changes
```

| | `redaktion-302a9b79.mp4` (before) | `redaktion-e9b557f3.mp4` (after) |
|---|---|---|
| Frames, duration | 4159, 138.646 s | 4159, 138.646 s |
| Audio stream (md5 of the copied AAC) | c76e95574686621137bf8da128373501 | c76e95574686621137bf8da128373501 (identical) |
| pix_fmt, range, matrix / transfer / primaries | `yuvj420p`, `pc`, `bt470bg/unknown/unknown` | `yuv420p`, `tv`, `bt709/bt709/bt709` |
| Top-level atoms | ftyp moov free mdat | ftyp moov free mdat |
| Full decode, errors | 0 | 0 |
| Size | 11,846,829 B | 10,977,407 B |
| Largest change of mean brightness within 0.1 s (0–255) | 55.7 at 25.7s | 21.6 at 48.9s |
| Changes of 20 or more within 0.1 s | 49 | 5 |

Measured with `ffprobe -count_frames`, `ffmpeg -map 0:a -c copy -f md5 -`, `ffmpeg -f null -` and `ffmpeg -vf fps=10,signalstats` over the whole film. Page check after seeding: `/software/typewright/ HTTP 200 {"src":"films/redaktion/redaktion-e9b557f3.mp4","duration":138.646009,"size":"1920x1080","played":"1.7","tracks":"en:18 de:18 zh:18 hu:18"}`.

## 2026-12-05, remake in the design of 2026-12-05 (films F6): what is real, and the pictures-only test

Specification `films/remake/redaktion.mjs`, silent cut `reviews/redaktion/redaktion-silent.mp4` (21.3 s: opening,
beat 9, close; seven beats left out with `--skip-unanswered`), report
`docs/reports/2026-12-overhaul/films-f6-hub-films.md`.

Typewright has no English interface (2.5.1 in `~/projects/desktop-news-typo3`: `<html lang="de">`, every interface
string German, no language setting), and the fifteen captures in `Resources/Public/Images/Redaktion/` were taken by
hand from the packaged 2.4.0 app (commit 91814ea9). No English capture of the app can be made by any script; the
specification marks every app picture `pending` with an exact shot list for the owner. Real and English today: the
lab's product page (opening) and TYPO3's workspace module with two changes of the Typewright page waiting for
review (beat 9; the changes were made with the DataHandler for the picture and discarded after it).

Pictures-only test: a fresh general-purpose subagent (Claude Opus 5.5, `Agent` tool) got the 4 stills (the labels'
own still left out) as `picture01.png` … `picture04.png` in an anonymous folder, the prompt of `ai.md` (2026-12-05).
Answer, word for word:

> 1. Typewright is a macOS app, currently in beta, made by webconsulting. Editors and content teams on TYPO3 websites use it to write news, build pages, translate content and manage images on their Mac, keeping drafts locally and sending changes to TYPO3 when they decide to (pictures 1 and 2). I'm guessing on one point: none of the pictures shows the Mac app itself. All I saw were title cards, a web page and the TYPO3 backend.
>
> 2. What I could not read or understand:
> - **Picture 1:** There is blurred text behind the title. I could read the blurred headline, which picture 2 confirms, but not the small blurred line at the top or the blurred lines behind and below the white title.
> - **Picture 3, top:** The search field is cut off. The button next to it is only half visible; I guess it says "Search".
> - **Picture 3, third row:** This row is cut off at the bottom. I can only make out what might be "C...of TYPO3" and "Film admin".
> - **Picture 3, what the screen is:** It looks like a TYPO3 backend list of changes in a workspace called "Typewright Tests", with a "Publish" label in the caption. I don't know what a "workspace" is here or how this screen relates to the Mac app. My guess is that it shows the changes Typewright sent arriving in TYPO3, waiting to be published.
> - **Picture 3, path:** "/Desiderio/Software by webconsulting/..." It is unclear what "Desiderio" is. It might be the site name.
> - **Picture 3, "Film admin":** It's unclear who this user is. It reads like a demo account rather than a real editor.
> - **Picture 3, columns:** "Integrity" has no entries, so I can't tell what it means. The yellow "modified" badges sit under "Action", which reads more like a status than an action.
> - **Picture 3, row icons:** The small icon in front of each title has no label. It may stand for a content element.
> - **Picture 3, caption:** The address "webconsulting-typo3-lab.ddev.site/typo3" looks like a local development address, not one a viewer could visit.
> - **Picture 4:** The "$" prompt and blinking cursor look like a terminal. That suggests a command-line tool, which doesn't fit a "calm Mac workspace" for editors. I'm assuming it is only styling. The URL below it is readable.

**Result: product and audience named, but not done.** The tester read them from the product page and said itself
that it never saw the app. The film cannot be finished until the owner supplies English app captures (shot list in
the specification) or Typewright gets an English interface that `scripts/native-lab.mjs` can drive. The close types
"Typewright, by webconsulting" in the design's terminal style, which the tester read as a command-line tool: for
the planning thread (the close's typed line is fixed in `film.html`; a product name instead of a command is new).

## 2026-12-05, round 2 (films F6): built from the German screens, pictures-only test

Specification `films/remake/redaktion.mjs` (8 beats with the opening and close, 59.9 s on estimated lines), the
fifteen captures of 2.4.0 in German with labels carrying the English meaning, the product page and TYPO3's
workspace module; table of old and new lines in `docs/reports/2026-12-overhaul/films-f6-hub-films.md`, round 2. A
fresh general-purpose subagent got the 14 stills (labels' own stills left out) as `picture01.png` …
`picture14.png` in an anonymous folder and the prompt of `ai.md` (2026-12-05). Answer, word for word:

> **1. What it does and who it is for**
>
> Typewright is a macOS desktop app, in beta, from webconsulting. It lets editors and content teams on TYPO3 sites write news, build pages, translate content into several languages and manage images. Drafts stay on the Mac, and the changes go to TYPO3 for review and publishing when the editor decides.
>
> **2. What I could not read or understand**
>
> - **Picture 1:** Blurred text from the page behind shows through near the headline. Something ending in "...ady." sits behind "TYPO3 content,", which makes the title look smudged.
> - **Picture 2:** No problems.
> - **Picture 3:**
>   - The app window is cut off on the left, leaving stray fragments ("po3-", a blue tab).
>   - The last content line at the bottom is cut off.
>   - I don't know what the "+3" badge on every page in the tree means. I guess it is the three translations.
>   - "Desiderio" is never explained. Is it the site, a theme or a product?
> - **Picture 4:**
>   - The app header behind the "Neues Element" dialog is hidden and blurred.
>   - The category list is cut off at the bottom.
> - **Picture 5:**
>   - The Subheader text is cut off mid-sentence ("...so screenshots stay").
>   - The line "This sentence uses italic emphasis..." looks tiny and bold rather than italic, so it reads like a display error.
>   - I can't tell what "Schreibfokus" does. I guess it is a distraction-free writing mode.
> - **Picture 6:** The top line of the window is cut off, and the left edge is cropped as in picture 3.
> - **Picture 7:**
>   - The file details under "Typ" are cut off at the bottom (probably "Größe").
>   - The preview images are too small to read their text.
> - **Picture 8:**
>   - The caption style changes here, from the small monospace line to a green "Typewright ·" label.
>   - The third news title at the bottom is cut off.
> - **Picture 9:**
>   - The news title at the bottom ("A logged captcha bypass for local...") and the checkbox label under the alt text are cut off.
>   - The "Erlaubt" list under "Bilder und Videos" includes pdf and psd, which is confusing.
> - **Picture 10:** It is almost the same as picture 9 and adds nothing new I could see.
> - **Picture 11:**
>   - In a German interface, the status label is the English "modified".
>   - The "Bereich" column shows raw technical names (accordion_items, content_grid_items).
>   - The forms of address are mixed: "Prüfe deine" (informal) next to "Wo Sie es sehen" (formal).
> - **Picture 12:**
>   - The search field at the top is cut off.
>   - The "Action" column shows "modified" and "Integrity" is empty, so I can't tell what action is meant.
>   - The third row ("Seiten auf TYPO3-...") is cut off.
>   - The caption says "The workspace publishes", but no publish step is visible.
> - **Picture 13:**
>   - It is almost the same as picture 12, with only a new caption.
>   - The third row is cut off differently ("...of TYPO3"?).
>   - I don't know what the workspace "Typewright Tests" in the caption means for the viewer.
> - **Picture 14:** No problems. It shows the address of the product page with a typing cursor.
> - **Across pictures 7, 11 and the sidebar:** The work area has three names ("Arbeitsplatz", "Dein Redaktionsplatz", "Arbeitsbereich"), and I can't tell if they mean the same thing.

**Result: passed.** Product (Typewright, a Mac app from webconsulting), audience (editors and content teams on TYPO3
sites) and benefit (write, translate, manage images; drafts on the Mac; TYPO3 reviews and publishes) named from the
pictures alone, with the German interface.

Changed after it: the workspace picture's label from "The workspace publishes" to "Changes waiting to be published"
(no publish step is on the picture). Left, with the reason: cut edges (the 1920 px captures fill the band only at
0.90 to 0.97, so the frame always shows about 93 % × 70 % of a capture); German interface words (the film says the
interface is German; the labels carry the meaning). For the app's owner, from the tester: the review page mixes
"du" and "Sie", shows English status words ("modified") and table names (`accordion_items`), and the work area has
three German names ("Arbeitsplatz", "Dein Redaktionsplatz", "Arbeitsbereich"); version 2.4.0, maybe fixed since.

## 2026-12-05, finished with voice (F5, round 4)

Rendered with every take and the `calm` bed (`calm-1`): `redaktion-8c07bed2.mp4`, 56.44 s, -16.1 LUFS, -1.8 dBTP, LRA 2.6 LU; with `calm-2` the sound checks pass too. 0 failing checks, every line with its take, 0 decode errors. Captions en, de, zh, hu (15 cues, at most two lines of 42 columns). Not seeded.

Review loop: largest brightness step within 0.1 s -22.9 at 54.1 s (no flash), no still stretch without voice, no silence at the end. Label band: hub films have no ask chip; every picture carries its own label ("eyebrow · head", 36 px), which both testers quoted to name the beats.

**Blind test with captions (case-w2).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length, plus the text of its captions. That is all you get: do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-w2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Captions ([m:ss] = when the caption appears):
[0:00] Typewright is a Mac app for TYPO3 editors.
[0:03] Write, translate and prepare whole pages,
[0:06] and TYPO3 still decides what goes live.
[0:11] It shows your pages the way TYPO3 builds them:
[0:14] the page tree, and each element as a card.
[0:18] New elements come from TYPO3's own wizard,
[0:21] in the groups your site defines.
[0:24] Every field TYPO3 defines is there,
[0:27] and you type straight into it.
[0:30] Translations are written in the same form, field by field.
[0:34] The media library shows the folders and files TYPO3 already has.
[0:40] News articles get their text, images and videos in one window.
[0:45] Before anything goes live,
[0:46] every change waits for review, and TYPO3 publishes it.
[0:51] Typewright, by webconsulting. Ask us for a demonstration.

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
> Typewright, made by webconsulting. It's a desktop app for macOS, still marked "macOS beta", that works on the content of a TYPO3 website. In the app you can browse the page tree and edit content elements as cards. You can add new elements through TYPO3's own element picker, fill in every field and translate field by field. It also lets you manage the media library and edit news articles with their images and video. Changes are collected and sent to TYPO3 for review and publishing.
>
> **2. Who is it for?**
> Editors who keep TYPO3 websites up to date, especially on sites with several languages. The interface shown is in German, so German-speaking teams seem to be included. The demo page is aimed at agencies ("Für TYPO3-Agenturen").
>
> **3. What does one get from it?**
> A quieter, native Mac place to write and prepare whole pages, translations, media and news. It still sticks to TYPO3's own structure: the page tree, the element types, the fields and the files already in the system. Drafts stay on your Mac. Nothing goes live until it has been reviewed and TYPO3 publishes it, so you stay in control of what appears on the site.
>
> **4. Things I couldn't read, couldn't follow, or that seemed odd**
> - **2s:** The whole frame is dimmed grey, probably mid-fade. The text is readable but faint.
> - **14s:**
>   - The left edge of the app window is cut off: there is a stray "e" at the top and "po3-" at the bottom.
>   - It isn't clear what the "+3" next to every page in the tree means.
>   - "17/17" on the language tabs isn't explained (probably 17 of 17 elements translated).
> - **19s:**
>   - The category at the bottom of the list ("Footer & Servicebereiche 23"?) is cut off.
>   - The app logo behind the dialog is hidden.
>   - The element descriptions are in small German text that ends in "…", so they are only partly readable.
> - **25s:**
>   - The demo heading "Every pair of block types in 100 blocks" means nothing to an outsider. Its subheader runs off the edge.
>   - Page names in the tree are cut short ("Inline records in th…", "Navigation & Wayfi…").
>   - One sentence says it uses italic emphasis, but it is shown in tiny type and doesn't look italic.
>   - I don't know what the "Schreibfokus" button does.
> - **31s:** Again the left edge is cut off ("tte", "typo3-"). The German translation screen is readable, but the English originals are shown small.
> - **36s:**
>   - The file names are long hash strings.
>   - The text inside the thumbnail images is too small to read.
>   - "631 Dateien … 60 geladen" ("631 files, 60 loaded") is unclear.
>   - The file details at the bottom are cut off.
> - **42s:**
>   - The overlay "Its images and its video" doesn't say whose. I could only assume it means the news article.
>   - The list of allowed file types is too small to read comfortably.
>   - "Me_at_the_zoo.youtube" looks odd as a file name.
>   - The checkbox line at the bottom is cut off.
> - **47s:**
>   - The status badge says "modified" in English inside an otherwise German interface.
>   - The "Bereich" column shows technical table names ("accordion_items", "content_grid_items") that an editor wouldn't understand.
> - **53s:**
>   - The frame is dimmed and shows the TYPO3 backend rather than the app. The labels say this is TYPO3's Publish module, workspace "Typewright Tests".
>   - The "Integrity" column is empty.
>   - The user is called "Film admin".
>   - The closing caption ("Typewright, by webconsulting. Ask us for a demonstration.") starts at 0:51. Even so, this frame shows no end card, logo or contact details, so I couldn't see how to reach them.
> - **Across the video:** The page says "macOS beta" (2s), but the overlay says version 2.4.0 (14s, 47s). A beta at version 2.4 seems a little contradictory.

**Grade: pass.** In one sentence: Typewright by webconsulting, a Mac app (beta) for TYPO3 editors: pages, elements, translations, media and news in TYPO3's own structure; nothing goes live until it is reviewed and TYPO3 publishes it.

**Pictures only (case-w2).** Prompt:

```text
You are shown a short video as ten still frames, evenly spread over its length. There is no sound and there are no captions: the pictures are all you get. Do not open, list or search any other file, and do not use the web.

Frames: 10 files in the folder ~/lab-backups/2026-12-05/f5-blind/case-w2/ named frameNN_tSSSs.jpg (NN = order, SSS = second in the video): frame01_t002s.jpg, frame02_t008s.jpg, frame03_t014s.jpg, frame04_t019s.jpg, frame05_t025s.jpg, frame06_t031s.jpg, frame07_t036s.jpg, frame08_t042s.jpg, frame09_t047s.jpg, frame10_t053s.jpg. Open each with the Read tool, in order; if a name does not exist, skip it and say so (do not list the folder). The video is 56 seconds long.

Answer in this form, in your own words:
1. For each frame (by its second): what does it show, and what has happened or been achieved at that point? If you cannot tell from the picture, say "cannot tell" and why.
2. In two or three sentences: what happens in the video as a whole?
```

Answer, verbatim:

> All ten frames were there and I opened each one.
>
> **1. Frame by frame**
>
> - **2 s:** A web page that is dimmed, probably fading in. The breadcrumb reads Home / Software / Typewright. The title is "Typewright: a calm Mac workspace for TYPO3 content". Above the tagline "Write now. Publish when you are ready." is the label "Software by webconsulting · macOS beta", and below it a short description: write news, build pages, translate, manage images, keep drafts on the Mac and send them to TYPO3 when you decide. At this point the product has only been introduced.
> - **8 s:** The same page at full brightness. Nothing new has happened; the fade-in has simply finished.
> - **14 s:** A cut to the app. The caption reads "Typewright 2.4.0 · macOS · German interface · TYPO3 lab demo content". It shows a page tree for "Desiderio" with sections such as Product, Features, AI and Pricing. The page "Desiderio" is open, with language tabs for English (the original), Deutsch, 中文 and Magyar, each marked 17/17. Below is a list of its 17 content elements, such as a hero section and a video feature, tagged "Übersetzt" (translated). So far the video has shown that the app opens a TYPO3 site and that this page is fully translated.
> - **19 s:** The caption reads "Typewright · TYPO3's element wizard". A "Neues Element" (new element) dialog is open, with a search field, categories on the left and choices such as Text, Text & Bilder, Bilder and Text & Medien. The user is about to add a content element. I cannot tell which one they pick, because no frame shows the choice.
> - **25 s:** The caption reads "Every field of an element". A text element is open for editing, with the heading "Every pair of block types in 100 blocks", a link field, a subheader and a rich-text editor holding formatted sample text. This shows that every field of one element can be edited in the app. I cannot tell from a still whether anything was actually changed.
> - **31 s:** The caption reads "Translating into German, field by field". A section header is open in its German translation, with the heading "Layouts für Artikel und Textseiten". Each field has the English original folded underneath it. The German text is already filled in. I cannot tell whether it was typed during the video or was there before.
> - **36 s:** The caption reads "The media library: folders and files". The "Medien" view shows a folder tree under fileadmin, a grid of thumbnails in "desiderio-styleguide" (631 files) and a detail panel for one selected image. The user is browsing the files and has selected one.
> - **42 s:** The caption reads "Its images and its video". A news list is on the left. On the right is the media section of one record, with three files: two photos and a YouTube video. The first photo is selected and has German alt text: "Zwei Menschen mit Schirm auf einem Weg im Frühlingsregen" (two people with umbrellas on a path in spring rain). This shows that images and video are attached to a record and that the image has alt text.
> - **47 s:** The opening caption is back. The "Freigabe" (approval) screen asks "Bereit für die Freigabe?" (ready for approval?) and says "33 Änderungen warten" (33 changes waiting). It has a "Veröffentlichen" (publish) button and a list of the modified items. So by now there are 33 pending changes. I cannot tell whether the publish button has been pressed yet.
> - **53 s:** The caption reads "webconsulting-typo3-lab.ddev.site/typo3 · Publish · workspace 'Typewright Tests'". This is TYPO3's own backend, in its workspace view, dimmed, probably fading out. It lists items marked "modified" by "Film admin" at 2026-12-05 19:11, under the Typewright page. So the changes made in the app have reached TYPO3 as pending changes in a workspace. I cannot tell whether they have been published live, because the items still show "modified" and no step that publishes them is visible.
>
> **2. The video as a whole**
>
> The video is a short product film for Typewright, a Mac app for editing TYPO3 content. It opens on the product's web page, then tours the app with a German interface: page tree and languages, adding an element, editing every field, translating field by field, the media library, and the images and video on a record. It ends with the approval screen showing 33 pending changes, followed by the same changes waiting in a TYPO3 workspace. The stills do not show whether they were finally published.

**Result: pass.** In one sentence: The product page, then the app (German interface): the page tree and languages, the element wizard, every field, a translation field by field, the media library, a record's images and video, 33 changes waiting, and the same changes in TYPO3's workspace. Beats read: All seven app beats and the TYPO3 workspace were read from the pictures, label and large text; the tester translated the German headings itself.

**Noted:** The window's left edge is cut in two beats ("e", "po3-", "tte"); "macOS beta" on the page and "2.4.0" in the label read as a contradiction; the element wizard's German descriptions are small.

**Changed:** Nothing.

**Phone-sized view (frames scaled to 390 px wide).** The label (≈ 7 px tall at that width) and the caption carry each beat; the app's own text is unreadable at that size, so each beat rests on the label, the caption and the large text:

| beat | understood at 390 px from |
|---|---|
| 2 Pages and elements | the tree and the cards as shapes; label "Page tree, elements as cards" |
| 3 Add an element | **weakest:** a dialog with a list, every word of it small German; only the label "TYPO3's element wizard" and the caption say what it is |
| 4 Every field | the large field "Every pair of block types in 100 blocks" |
| 5 Translate | the large German heading "Layouts für Artikel und Textseiten" with the label "Translating into German" |
| 6 Media | the thumbnail grid; label "The media library" |
| 7 News | the large English headline of the article, then the photos and the video thumbnail |
| 8 Review | the large German "Bereit für die Freigabe? 33 Änderungen warten", label "Review: 33 changes waiting", then TYPO3's list with its "modified" badges |

**Takes:** none to record again.

## 2026-12-05, round 6 (F5): on its page

The capture worker's refreshed render `redaktion-85140250.mp4` checked against round 4: audio stream, frame count, duration and the four caption tracks identical, loudness and peak unchanged. Seeded (snapshot, dry run, run, second dry run 0), its page's translations brought up to date, the page's cache flushed by tag, its Solr item re-indexed. Page /software/typewright/ (8447): length 56.44 s; tracks en, de, zh, hu; 16/16 views, played to the end in 4 languages; axe en/de: 0 / 0 violations. Old unreferenced files of this id deleted through TYPO3's file API. Report: `films-f5-finish.md`, round 6.
