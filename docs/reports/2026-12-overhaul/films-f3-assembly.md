# Films F3: six skill films assembled as silent picture cuts

Written 2026-12-05 by the assembly worker F3 (Claude Code, Opus 5.5), branch `overhaul/2026-12`. Nothing committed,
seeded, voiced or captured from the lab; no Composer, no paid call, nothing written to `Fixtures/Films`. The lab's
reseed marker `~/lab-backups/2026-12-05/reseed-done.txt` did not exist at 15:36 (last check), so no lab capture was
made.

Films: `skills-accessibility`, `skills-content-modelling`, `skills-design-system`, `skills-editor-experience`,
`skills-search-seo-agents`, `skills-security-operations`. Lines and asks: the final tables of
`films-f1-skill-runs.md` (round 2), unchanged except where listed under "Decisions for the planning thread".

## Result

| Film | Length (of 75 s) | Beats built | Pictures pending | Failing checks | Weakest beat |
|---|---|---|---|---|---|
| skills-accessibility | 51.8 s | 4 of 4 | 0 | 0 | 4, the checklist (German screen, English voice) |
| skills-content-modelling | 55.6 s | 4 of 4 | 1 (the wizard, beat 2) | 0 | 2, the wizard the voice names is not on screen |
| skills-design-system | 53.3 s | 4 of 4 | 0 (preset clip: optional recapture after the reseed) | 0 | 2, the scan's `&#` needs the voice to be understood |
| skills-editor-experience | 52.6 s | 4 of 4 | 1 (the toolbar button, beat 5) | 0 | 5, the button is not on screen yet |
| skills-search-seo-agents | 58.1 s | 4 of 4 | 1 (the filled form, beat 5) | 0 | 5, and the film as a whole: terminals only |
| skills-security-operations | 53.7 s | 4 of 4 | 0 | 0 | 2, three dense terminals in one sentence |

Lengths are on the pipeline's estimate of line lengths (no take exists); `checks.json` lists no estimate warning
for any of the six. Every film was rendered with `--remake --review --skip-unanswered` and `--silent
--skip-unanswered`; a pending picture is left out of the cut and listed in `checks.json` and on the contact sheet.
`--skip-unanswered` is needed only for the three pending pictures; no beat is left out.

Where to look: `packages/site_package/Build/Film/reviews/<id>/` holds `<id>-silent.mp4`, `<id>-silent.en.vtt`,
`contact-sheet.png`, `stills/` (opening, first beat, per beat the label still, each picture, the midpoint, the close)
and `checks.json`.

Tests: `node --test Tests/JavaScript/` 32 pass, 0 fail (nothing in `lib/`, `film.html` or `render-films.mjs` changed).

## How the answers were made

The answer pages of the runs (`footage/<film>/png/*.png`, built by `build.py`) are 1920 × 1080 with text of 20–22 px.
A 1920 px picture can only be shown between 0.9 and 1.0 of its size in the 1728 × 843 band, so none of them can
reach 24 px. Two ways out, both within the rules:

1. **Terminals from the transcripts.** Most answers are set as `terminal` parts with the lines copied from `raw/`
   by line number (no retyping), each naming its file in `terminal.source`. A gap is a whole muted "…" line. Colour
   classes (FIX red, `+` green) change no character. New tool **`footage/_tools/verify-film-lines.mjs`** checks every
   shown line against its source: present character for character, in the file's order, every gap marked, the
   prompt a `$ ` line of the source or a command of the film's `manifest.json`. Result: **323 lines, 0 problems.**
2. **Answer pages re-rendered larger.** New tool **`footage/_tools/capture-hd.mjs`** renders every `pages/*.html` at
   2.5 device px (3840 × 2160) into `png-hd/` (originals and manifests untouched). A crop of these can be shown at
   up to 1:1 with text of 25–114 px.

Screenshots of the scratch sites (removed after the runs) cannot be taken again. They are used only where the text
the voice points at is large enough (the Visual Editor headline, 27 px) or where the voice points at no text
(`evidence: 'visual'`: focus rings, record layouts, page tree, icons, the pricing clip); everything else is
listed as "needs a new capture".

Three small evidence files were added, each a real command on stored or cloned material, with time and purpose in
its header:

- `skills-design-system/raw/scan-entities.transcript.txt` (15:22): the skill's colour pattern on the Desiderio
  clone at `e0537cd9` (`~/projects/film-runs/skills-design-system/desiderio`, clean), counted with and without
  `&#`: 244 element folders, 12 entity matches, **0** others. The runs' transcript had the 12 matches but no count
  of the non-entities, and its numbers alone looked like colours.
- `skills-security-operations/raw/scheduler-jq.transcript.txt` and `skills-search-seo-agents/raw/scheduler-jq.transcript.txt`
  (15:25): `jq` over the stored Scheduler audit JSON of 13:53 (finding codes counted; the Solr workers' last runs).
  Nothing ran against the lab.

`textPx` is measured with `measure-text.mjs` on one line of the text the voice points at; the rectangle is in the
comment next to each picture in the spec. "Frame" is `textPx × s` as `coverGeometry` computes it (scratchpad helper
that calls `lib/design.mjs` and `measure-text.mjs`; the render's own `text-size` check passed on all).

## skills-accessibility (51.8 s)

| # | Ask | Answer on screen | Readable text |
|---|---|---|---|
| open | – | `png/after-textmedia-focused.png`, full frame: the ring on the focused image button | visual |
| 2 | Which template causes each finding? | terminal `raw/scan.log` (`bash scripts/run-a11y.sh`: 5 tests, ✘ home page 1.0 m, 4 ✓); terminal `raw/report.md` (summary 5 URLs, 38 states, 0 axe, 127 template findings; two findings with file:line), highlight the findings | terminals ≥ 30 px |
| 3 | Fix the missing focus styles. | terminal `raw/desiderio-lightbox-focus.patch` (the whole hunk); `png-hd/b3-focus.png` crop [0.02, 0.17, 0.54, 0.48]: before/after thumbnails and the table, highlight "5742 px · 5.21:1 / 4434 px · 5.24:1" | 50 px × 0.81 = **40 px** |
| 4 | What can only a person check? | terminal `raw/report.md` "Required human review" (German), highlight the first three items | terminal |
| 5 | Draft the accessibility statement. | terminal `npm run a11y:statement` (`raw/scan.log`); terminal `raw/accessibility-statement-draft.de.md` (head and scope), highlight "WCAG 2.2 AA" | terminals |
| close | – | clone line; voice "Open source: clone the skills." | – |

Fixed after looking at the stills: beat 3 first showed `png/before-textmedia-focused.png` at 1:1; the whole page is in
view, the missing ring cannot be seen and the page's text was cut at the left edge. Replaced by the answer page's
before/after crop. Weakest: beat 4, a short German list under an English voice (R5 wants English screens; the skill
writes German only).

## skills-content-modelling (55.6 s)

| # | Ask | Answer on screen | Readable text |
|---|---|---|---|
| open | – | `png/page-module.png`, full frame: the saved Teaser in the page module | visual |
| 2 | A teaser: headline, image and link. | file `raw/teaser-content-block/config.yaml` (name, typeName, the four fields; three "…"); terminal `extension:setup` [OK] and the 3 new columns (highlight) | terminals |
| | | **pending:** the wizard with the Teaser entry | `png/wizard-open.png`: 13–16 px at 1:1 |
| 3 | Build a page tree from this spreadsheet. | terminal `import-pages.php cities.csv 1` (490 rows, six countries, "created 576 pages, DataHandler errors: 0" highlighted; `referenceindex:update --check` with the pages table and the total line); `png/pagetree.png` | terminal; tree visual |
| 4 | Editors see raw field names. | terminal `content-blocks:language:generate --print` (labels `image`, `link`, `link_text`); `raw/labels.diff` added lines (highlight Image, Link, Link text); the duplicate-id check (0, 0) | terminals |
| 5 | Tag our news archive. | terminal `filmsite:news:assign-tags --reset --force`: the distribution table (total 1255 … unmatched 4, highlight) and "[OK] Tagged 1255 news with 6422 MM rows." | terminal |

Attribution (GeoNames CC BY 4.0, TYPO3 changelog GPL) is in the film's `description`, and "GeoNames cities, CC BY
4.0" is the window title of beat 3. Weakest: beat 2. The voice says "it is in the editor's wizard at once", the
screen shows the config and three database columns; the wizard picture needs a new capture.

## skills-design-system (53.3 s)

Replaces the proof film of `films-f0-design.md`.

| # | Ask | Answer on screen | Readable text |
|---|---|---|---|
| open | – | clip `wp6e-shadcn-presets` 0.9–6.9 s, the pricing page switching presets (the report's alternative; the style guide is beat 3's answer) | visual |
| 2 | Do our elements use hard-coded colours? | terminal `raw/scan-entities.transcript.txt`: 244, 12 with `&#`, **0** without (highlight); clip 8.2–12.6 s, the page going dark | terminal; clip visual |
| 3 | Build a style guide for this site. | `png/styleguide-colours.png` crop [0.1, 0.2, 0.3, 0.12] on the heading; terminal `raw/styleguide.transcript.txt`: "Design tokens valid.", `pdfinfo` Pages 1, the three downloads 200 (highlight) | heading 59 px × 1.0 = **59 px** |
| 4 | Set up the frontend build. | terminal `raw/vite.transcript.txt`: 10 modules, the two entries and hljs, "✓ built in 212ms", both assets 200 (highlight) | terminal |
| 5 | Our extension icon ignores dark mode. | `png-hd/b5-icon.png` before row, then after row (light and dark); terminal `raw/icon-redraw.transcript.txt` ✗ no currentColor → FAIL → ✓ uses currentColor → PASS (highlight) | icons visual; terminal |

Fixed after looking at the stills: beat 4's second picture (`png/home-built-assets.png`) was an unstyled "Welcome to
your default website" that showed nothing of the build: removed. Beat 5 showed the four icon tiles in one crop; the
band's shape brought the page's text panel into view, cut at the right edge: now two crops, one row each.
Weakest: beat 2. The proof is `grep -vc '&#'` → 0, which needs the voice ("not one raw colour") to be read as "no
colours"; a viewer without the voice sees two regex lines and three numbers. The preset clip was recorded in this lab
on 2026-12-04 and is in the cache; it renders. It can be recaptured after the reseed with `capture-frontend.mjs
--only=clips` if the planning thread wants it fresh; the film does not wait for it.

## skills-editor-experience (52.6 s)

| # | Ask | Answer on screen | Readable text |
|---|---|---|---|
| open | – | `png/ve-typed.png`, full frame: the editor typing the headline in the Visual Editor | headline 27 px × 1.0 |
| 2 | Editors want to type on the page. | `raw/visual-editor.diff` (CONTENT → PAGEVIEW + `f:render.contentArea`); `png/ve-saved.png` crop [0.31, 0.2, 0.68, 0.75] ("1 change saved"); SQL: header saved, sys_history by `editor` (highlight) | headline **27 px**; terminals |
| 3 | Prepare content for a launch date. | terminal `raw/ws.transcript.txt`: stage −10 in workspace 1, live page still old, `workspace:autopublish` [OK], live page new (highlight) | terminal |
| 4 | The Records module is a plain table. | `records-grid`, `records-compact`, `records-teaser` (crop [0.37, 0.27, 0.6, 0.7]); `raw/page.tsconfig` | layouts visual; terminal |
| 5 | Add a timestamp button to the editor. | `Film.yaml` (importModules, toolbar with `- timestamp`, highlight); SQL bodytext with both inserts; `verify-ckeditor5.sh` Errors 0, Warnings 2, PASSED | terminals |
| | | **pending:** the toolbar with "Timestamp" and the inserted time | `png/rte-timestamp.png`: 16–18 px |

The page.tsconfig on screen still declares the `timeline` type that the module did not offer (the file as written);
the voice names only the three views that work. The SQL bodytext shows the first insert in UTC (13:36) and the
second in local time (14:37), as the runs report says. Weakest: beat 5; the voice says "a button that inserts the
time", the screen shows YAML and a database row until the toolbar is captured. Beat 4's record views are readable
as layouts only (13 px text); the voice points at the layouts.

## skills-search-seo-agents (58.1 s)

| # | Ask | Answer on screen | Readable text |
|---|---|---|---|
| open | – | file `raw/structured-data/article-after.jsonld.json` (NewsArticle, datePublished, headline) | terminal |
| 2 | Check our language versions for Google. | terminal `raw/seo.transcript.txt`: canonical and four hreflang links of `/blog/en/` (highlight), `/blog/` lang and canonical, sitemap 200 | terminal |
| 3 | Add structured data to the news pages. | terminal `raw/structured-data.transcript.txt`: ERROR dateModified → template fix → "0 error(s), 1 note(s)" (highlight) | terminal |
| 4 | Why does the search miss new pages? | SQL of the Solr queue (pages 279, never indexed 115, highlight) and the one error; `jq` over the Scheduler audit: the workers' last runs in September | terminals |
| 5 | Let agents use our contact form. | `raw/webmcp/chrome158.log`: browser 158, `getTools()` with `prepare_contact_message`, `executeTool` (submitted false), form state with consentChecked false (highlight) | terminal |
| | | **pending:** the filled form in Chrome | `png/webmcp-filled.png`: about 16 px |

`<lab>` is the placeholder the runs wrote for the lab's host; it stays as written. The answer pages of this film
(`b2`–`b5`) were not used: their columns are cut inside the pages (`overflow: hidden` in `build.py`'s layout), and
`b4-solr` renders the SQL output wrongly (the news row runs into the pages row). Weakest: beat 5, and the film as a
whole: every picture is a dark terminal, the opening included. After the reseed a lab blog article (the report's
optional opening) and the new form capture would break that up.

## skills-security-operations (53.7 s)

| # | Ask | Answer on screen | Readable text |
|---|---|---|---|
| open | – | `png-hd/b3-rights.png`, whole page | "3 groups · 56 findings" 146 px × 0.5 = **73 px** |
| 2 | Harden this installation before go-live. | terminal before: 13 checks, 6 FIX, "6 of 13 checks need a fix"; terminal after: trusted hosts, lockSSL, requireMfa, CSP, "0 of 13" (highlight), forged host → HTTP 500, the CSP header; `raw/query.diff` one whole hunk of the five | terminals |
| 3 | Audit our editor groups. | `png-hd/b3-rights.png` crop [0.018, 0.09, 0.575, 0.5], highlight "3 groups · 56 findings" | "0 of 4" 41 px × 0.78 = **32 px** |
| 4 | Which Scheduler jobs are we missing? | `png-hd/b4-scheduler.png` crop [0.555, 0.09, 0.43, 0.43]: the three missing baseline tasks; `jq` over the audit: 13/8/7 by code (highlight 8 late, 7 ungrouped) and the eight late tasks | task names 47 px × 0.91 = **43 px** |
| 5 | Score this project. | terminal `raw/conformance.txt` (title, STRUCT, SEC and DOC lines), "repo-scope score: 40% (222/550 pts, 41 failing)" highlighted; the prompt is the manifest's command | terminal |

Fixed after looking at the stills: the opening first cropped the findings panel; the band cut the groups table and
"56 findings" at the left edge: now the whole page. Still visible: in beat 4 the left edge of the crop shows the
neighbouring table's "no group" pills cut off (the band is wider than the panel at that scale). Weakest: beat 2,
three terminals in one sentence (before, after, the query diff), with long wrapped `curl` lines.

## What is pending and why

| Film, beat | Needed | Why not now |
|---|---|---|
| content-modelling 2 | the New Page Content wizard with the Teaser entry, entry text ≥ 24 px (device scale 2 or a 1280 px viewport) | scratch site removed; the run has to be repeated |
| editor-experience 5 | the record form's CKEditor toolbar with "Timestamp" and the inserted time, ≥ 24 px | same |
| search-seo-agents 5 | the contact form filled by the tool in Chrome 158, consent empty, ≥ 24 px | same |
| design-system opening/2 (optional) | `capture-frontend.mjs --only=clips` for `wp6e-shadcn-presets` | the existing clip of 2026-12-04 renders; reseed not done |
| security opening (optional) | the backend Users module, groups view (`capture-backend.mjs`) | reseed not done; the rights audit page is used |
| search opening (optional) | a lab blog article header, English | reseed not done; the JSON-LD file is used |

No beat waits for the reseed.

## Decisions for the planning thread

1. **accessibility beat 5 and close.** The runs' table has beat 5 without an ask and the statement line folded into
   the close; R2 needs an ask on every beat and round 2 says the line no longer fits 4 s. Built: beat 5 with the
   manifest's ask "Draft the accessibility statement." and the line without its last sentence; the close says
   "Open source: clone the skills." Marked so in the plan's table 4.5.
2. **The checklist and the statement are German** (the skill's only output) under an English voice (R5).
3. **Visual evidence claims** to check: content-modelling opening and page tree, editor-experience record views,
   accessibility opening, design-system icons, the pricing clip.
4. **Window title of a beat (design, not changed).** `film.html` shows the first picture's window title for the
   whole beat when the beat has no per-picture labels (`bandLabel(…, parts[0], …)`), so a second picture's own title
   never appears. Titles were written to fit the whole beat; a "before" title stood over the "after" terminal in
   the first build. If each picture should carry its own title, that is a `film.html` change.
5. **Captions.** `render-films.mjs` writes the English VTT only with the finished, voiced film into `Fixtures`. For
   review, new tool `footage/_tools/preview-captions.mjs` writes `reviews/<id>/<id>-silent.en.vtt` from the film's
   timeline with the same cue rule (times estimated). German, Chinese, Hungarian later, as planned.
6. **F1's answer pages** (`build.py`) are not usable at film size without a crop and partly cut their own text;
   rendering them at 2.5 device px fixes size, not the cut columns. A layout for 1728 × 843 would make them first-
   class pictures again.

## Files

New: `films/remake/skills-accessibility.mjs`, `skills-content-modelling.mjs`, `skills-editor-experience.mjs`,
`skills-search-seo-agents.mjs`, `skills-security-operations.mjs`; `footage/_tools/capture-hd.mjs`,
`verify-film-lines.mjs`, `preview-captions.mjs`; `footage/<film>/png-hd/` (22 pictures); the three transcripts above;
`reviews/<id>/` for the six films. Changed: `films/remake/skills-design-system.mjs` (replaced), `films/remake/index.mjs`
(six films registered), `docs/plans/2026-12-05-film-remake.md` section 4 tables 4.5, 4.7, 4.8, 4.9, 4.12, 4.13
(final). Not touched: `film.html`, `lib/`, `render-films.mjs`, `Fixtures`, the other six footage folders.

An accidental `render-films.mjs --help` started the default film (`docx-editor`) and stopped on missing resources
within seconds; nothing was written (its Fixture files keep their dates of 22 Nov and 4 Dec).

# Round 2 (2026-12-05, after the design review; plan section 6, "What a person would look at", `126bad84`)

Same rules. Nothing committed, seeded or voiced; no paid call; the lab not touched (no capture of its pages: the
reseed marker `~/lab-backups/2026-12-05/reseed-done.txt` still did not exist at 16:14, the last check).

## Result

| Film | Length | Beats with a page or application first | Terminal-only beats (longest run) | Pending | Failing checks |
|---|---|---|---|---|---|
| skills-accessibility | 51.8 s | 3 of 4 (4 checklist, 5 statement as rendered documents; 3 the before/after page second) | 1 (beat 2's run log is followed by the rendered report) | 0 | 0 |
| skills-content-modelling | 55.6 s | 3 of 4 (3 page tree, 4 form before/after, 5 news tags); beat 2 config then the wizard | 0 | 0 | 0 |
| skills-design-system | 53.3 s | 3 of 4 (2 the preset clip second, 3 style guide, 5 icons) | 1 (beat 4, Vite) | 0 (preset clip: optional fresh capture) | 0 |
| skills-editor-experience | 52.6 s | 3 of 4 (3 Publish module, 4 Records views, 5 the toolbar); beat 2 the Visual Editor second | 0 | 0 | 0 |
| skills-search-seo-agents | 48.5 s | 2 of 3 built (3 the article, 5 the filled form) | 1 (beat 4, until the lab's search page exists) | beat 2 whole, beat 4's first picture: the lab, after the reseed | 0 |
| skills-security-operations | 53.7 s | 3 of 4 rendered reports (3 rights, 4 scheduler, 5 score per section) | 1 (beat 2, two pictures) | 0 (backend rights view: optional, after the reseed) | 0 |

Every opening is a page or an application: the focus ring on a page, the saved Teaser in the page module, the
pricing page switching presets, the Visual Editor, the news article, the rights audit as a rendered report.
Silent cuts, stills, contact sheets, `checks.json` and `<id>-silent.en.vtt` are in `Build/Film/reviews/<id>/`.
`verify-film-lines.mjs`: 0 problems for all six (26, 43, 27, 46, 29, 46 lines). Tests: 35 pass, 0 fail.

## Changes to the pipeline (allowed by the review)

1. **Terminal commands are quiet** (`film.html`, `lib/design.mjs`): the prompt and every `$ ` line are set at
   24 px in the muted colour; a command longer than two lines shows its first line and an ellipsis line
   (`COMMAND`, `isCommandLine`, `shownCommand`). Results keep 52 → 30 px.
2. **Each picture carries its own window title** (`film.html`, `lib/design.mjs` `windowTitles`): in a skill beat
   the label holds the band for 2.2 s, then each picture shows its own title while it is on screen (a picture
   without one keeps the title before it).
3. Test file `Tests/JavaScript/FilmTerminalAndTitles.test.mjs` (3 tests). Old films are unaffected: both changes
   are in the format-2 builders only.

## Real addresses and commands (review point 3): what was found

The stored footage transcripts had been rewritten after the runs, not only for host names:

| File | What the footage showed | What ran | Now |
|---|---|---|---|
| design-system `styleguide.transcript.txt` | `$ python3 -I <skills>/…/audit_design_tokens.py tokens.json` followed by the audit's output | that command with the literal `<skills>` (it failed: `bash: skills: No such file or directory`) and `; cat styleguide/audit.txt` | the raw capture restored; the audit and `pdfinfo` run again on the stored files with the real path (`styleguide-check.transcript.txt`) |
| design-system `icon-redraw.transcript.txt` | `verify-icon.sh Extension.svg (before)` with `<skills>` | a label, not a path (the run's raw capture shows the same) | run again on the stored icons (`icon-check.transcript.txt`): same FAIL → PASS |
| security `conformance.txt` | title "(the lab)", no command | the checker on the repository | run again read-only (`conformance-check.transcript.txt`): same 40 %, 222/550, 41 failing; title "(webconsulting-typo3-lab)" |
| search `seo.transcript.txt` | `<lab>` in commands and output | the run itself piped every curl through `sed` to write `<lab>` | not shown; run again after the reseed |
| search `structured-data.transcript.txt` | shortened paths (`schemaorg-current-https.jsonld article-before.html`) | `input-schemaorg/data/releases/30.1/… /tmp/f1-art.html` | the raw capture restored |
| vite, ws, ve, hardening transcripts | `<scratch>` | the scratch host | the raw captures restored (only the host and the header differed) |

`verify-film-lines.mjs` now searches every reading of a source (a command can occur twice, e.g. a failed and a
repeated check) and accepts only one where every gap is marked.

## Scratch sites built again (review point 4)

`film-skills-search-seo-agents`, `film-skills-content-modelling`, `film-skills-editor-experience`, each from its
folder under `~/projects/film-runs/` (TYPO3 14.3.12 from its `composer.lock`, a new empty database; at most two
running at a time), captured at 2–4 device px with Playwright, then removed (`ddev delete -Oy`; `vendor/` stays in
the folders). Never the lab. Every step is in the films' `raw/rebuild-f3.transcript.txt` or the capture scripts
`footage/<film>/capture/scratch-f3.mjs`; helper scripts in `raw/f3-scripts/`; `manifest.json` has an `f3_round2`
entry per film. What differs from the first runs, honestly:

- content-modelling: the import, the news and the tags gave the same numbers (576 pages, 0 errors; 1,251 of 1,255
  tagged, 6,422 links). The teaser image is named `f3-teaser-photo.jpg` (an upload of the same file under the
  first name hit "file exists").
- editor-experience: the workspace version was made by a script as the admin (the run had the editor do it in the
  Visual Editor), so the Publish module shows "admin" as the last editor. The first Timestamp press went into the
  workspace by mistake (the admin was still in it); it was tidied and pressed again in LIVE (16:00 and 16:06 in the
  saved text). The first news import also landed in the workspace (the CLI user had been switched); removed and
  imported again. All in the transcript.
- search: the news list needed `detailPid = 4` in the set's TypoScript to link `/news/article` as in the run; the
  article's JSON-LD and cHash are the run's. The WebMCP call was repeated in Chrome 158 (same tool, same form
  state, no POST).

## Per film

**skills-accessibility.** Beat 2: the Playwright run, then the report as a rendered document (`_tools/render-
markdown.py`, new: renders the run's Markdown; gaps marked) with the first finding's file and line highlighted.
Beat 3: the patch, then the before/after page. Beat 4: the checklist as a document. Beat 5: the statement as a
document, then `npm run a11y:statement`. Weakest: beat 4, still German under an English voice.

**skills-content-modelling.** Beat 2: config.yaml, then the wizard with the Teaser (35 px source × 0.98). Beat 3:
the page tree (Austria > regions > cities), then the import. Beat 4: the same form with field names, then with
labels, then the duplicate-id check. Beat 5: a news record's tags, then the tagging run. Weakest: beat 4's
duplicate-id terminal: long paths wrap into four lines.

**skills-design-system.** Unchanged pictures; the style-guide terminal is now `pdfinfo` and the three downloads
from the raw capture, the icon terminal the check run again. Weakest: beat 4 (Vite), the one terminal-only beat;
a page of the built site would help, but the scratch site's home page showed nothing of the build (round 1).

**skills-editor-experience.** Beat 3: the Publish module ("Ready to publish"), then the run's workspace
transcript. Beat 4: grid, compact and teaser views at readable size (42 px source), then TSconfig. Beat 5: the
toolbar with "Timestamp" and the inserted times, then the preset, then the saved text. Weakest: beat 2's diff:
a template change reads as code; the Visual Editor picture follows it.

**skills-search-seo-agents.** Opening and beat 3: the news article in the browser (the same picture twice until
the lab blog can open the film). Beat 4: terminals until the lab's search page exists. Beat 5: the filled form,
consent box empty, highlighted; then what Chrome returned. Weakest: beat 2 is missing (the lab blog and an honest
hreflang run need the reseed), so the cut has three beats.

**skills-security-operations.** Beat 2: two pictures (the check after hardening, the bound query) instead of three.
Beat 5: the score per section (rendered report), then the checker run again. Weakest: beat 2, two terminals; the
backend rights view after the reseed would give the opening a real application instead of a rendered report.

## Pending, all waiting for the reseed marker

| Film | Picture | How |
|---|---|---|
| search 2 | the lab blog in English and German with its language switch | a named capture in `capture-frontend.mjs`, English UI |
| search 2 | canonical and hreflang of `/blog/en/` and `/blog/` | plain `curl` against the lab, no `sed` |
| search 4 | the lab's search page with a query that misses a new page | a named capture |
| search opening (optional) | a lab blog article | then the article picture appears only in beat 3 |
| security opening (optional) | the backend Users module, groups view | `capture-backend.mjs` |
| design-system (optional) | the preset clip again | `capture-frontend.mjs --only=clips` |

## What the planning thread should look at first

1. search-seo-agents: three beats until the reseed; decide whether to wait for the lab pictures.
2. The table "Real addresses and commands": the footage folders of the other worker may have the same rewrites.
3. The new capture details (admin instead of editor in the Publish module; the extra Timestamp insert).

# Round 3 (2026-12-05, the released skills; the blind testers' weak spots)

Same rules. Fixed skills: `~/projects/skill-fixes/typo3-skills`, branch `fixes-2026-12`, cloned read-only to
`~/projects/film-runs/_skills-f3` at **`6095a84`**. Records List Types: `packages/records_list_types`, branch
`fixes-2026-12`, cloned to `~/projects/film-runs/_rlt-f3` at **`882f1c1`** (2.0.4), copied into the scratch project.
Scratch projects built again and removed: `film-skills-editor-experience`, `film-skills-content-modelling` (never
two at once with anything else of mine). The lab: read-only file reads (the conformance gate, the Desiderio
templates through the accessibility scan's symlink) and, after the reseed, read-only GETs.

## Per film

### skills-security-operations

- **Beat 2** (blind test: no "before"): the check before hardening (13 checks, 6 FIX, "6 of 13 checks need a fix")
  is the beat's first picture again, then the check after ("0 of 13", highlighted), then one bound query. Lines from
  `raw/hardening.transcript.txt` (the run's raw capture). Line unchanged.
- **Beat 5**, `typo3-site-conformance` at `b301780` (`scripts/webconsulting-check-site.sh`, PyYAML from the earlier
  venv), `raw/site-conformance-f3.transcript.txt`:
  - the lab repository: `typo3-site-conformance gate: NOT APPLICABLE … no root Compose file (compose.yaml); a
    DDEV-only project is not in scope … No score.` (exit 3);
  - a scratch site the gate applies to, `~/projects/film-runs/skills-security-operations/compose-project` (git repo,
    not run): the base distribution's `composer.json`/`composer.lock`/`config/` of the content-modelling scratch
    site, plus what the skill's rule families describe: `compose.yaml` with app, MariaDB 11.4.4, Valkey 8.0.2
    (requirepass, no persistence, maxmemory + allkeys-lru), ofelia v3.0.8 through `tecnativa/docker-socket-proxy`
    0.3.0, healthchecks, memory limits, restart policies; `compose.override.yaml` (Mailpit pinned); a `Dockerfile`
    (pinned bases, BuildKit secret for `COMPOSER_AUTH`, OCI labels, `g+s`); `settings.php` without secrets,
    `additional.php` reading `$_SERVER` (`TYPO3_ENCRYPTION_KEY` and the rest), logs to `php://stderr`; `.gitignore`,
    `.env.dist`, `AGENTS.md` + `CLAUDE.md` symlink, `README.md`, `Makefile` (`make install`), `ofelia/config.ini`
    with a failure webhook. **No CI pipeline**, so composer audit, Trivy, SBOM, cosign, restore-verify, secret
    detection and the test gate fail: **85 % (470/550 pts, 9 failing)**.
  - Both shown in the beat: the lab's N/A, then the Compose site's report with the score highlighted. The per-section
    page of the old run (40 %) is gone.
  - **Line changed** (see the list at the end).

### skills-design-system

- **Beat 2**, `typo3-shadcn-content-elements` at `58c7984`: `audit-content-elements.php` on the Desiderio clone at
  `e0537cd9` (run from the content-modelling scratch site's `vendor/` for symfony/yaml), `raw/audit-f3.transcript.txt`:
  `"colourLiterals": 0, "elements": 244, "elementsWithColourLiterals": 0` (the other counts as before: 27, 227). The
  picture is now the audit's own summary with those three lines highlighted; the grep with "12" is gone. Line
  unchanged ("All 244 elements run on semantic tokens, not one raw colour.").
- **Dark mode** (review loop: 135 of 255 in one frame): the clip jumps from light to dark between two recorded frames
  (clip time 10,033 ms, mean luma 246 → 27). No builder change: the specification shows the clip as two pictures,
  8.2–10.0 s and 10.033–12.6 s (cue "dark"), so the switch is the design's picture-to-picture dissolve (360 + 160 ms).
  Measured on the new silent cut: largest step between two frames **10** (YAVG, 192 × 108).

### skills-editor-experience

- **Beat 4**, `typo3-records-list-types` at `42ec71e` with Records List Types 2.0.4 (`882f1c1`):
  `raw/records-f3.transcript.txt`. The site package now requires `webconsulting/records-list-types` and appends the
  view with `allowed := addToList(timeline)`, as the fixed SKILL-CUSTOM-VIEWS.md says; resolved TSconfig of the
  folder: `allowed` = `list,grid,compact,teaser,timeline`. **The Timeline view appears in the View menu and
  renders** (`png/f3-records-timeline.png`), and **the grid cards show their teaser text** (`descriptionField`,
  `png/f3-records-grid.png`). Pictures: grid, timeline (cue "timeline"), teaser, the TSconfig with `addToList`
  highlighted.
- **Line changed**: "cards, compact rows or teasers" → "cards, a timeline or teasers". The original "a grid, a
  timeline or a catalogue" does not fit: there is no catalogue view.

### skills-content-modelling

- **Beat 2**, `typo3-content-blocks` at `8d8b471`: the first block of a new extension (`film_blocks`), then
  `cache:flush -g system`, `extension:setup`, and `composer dump-autoload` as the fixed skill says
  (`raw/teaser-f3.transcript.txt`). **The page module opened without the `CanNotResolvePublicResourceException`**;
  the first run's stumble is gone (it was never on screen). Two things on the way, both in the transcript: a first
  kickstart attempt met the rebuilt site's system cache (the moved-aside block of the first build) and was run again
  after a flush; and the generated backend preview still repeats the header and shows the link as "Link", so the
  run's edited preview template was used again (the first run had made the same edit without recording it).
- New pictures from this run: the wizard (`png/f3-wizard.png`, same text) and the saved Teaser in the page module
  (`png/f3-page-module.png`, the opening). On screen nothing else changed. **Line unchanged.**

### The skills' later commits (`a78913a`)

READY.md now names `a78913a` as the commit to re-run against. Between `6095a84` (the clone used above) and
`a78913a`, the only change in the five skills these films use is one sentence in `typo3-records-list-types`'
SKILL-CUSTOM-VIEWS.md (Records List Examples must match the Types release exactly). It changes no step of the
editor-experience run; nothing was re-run for it. Records List Examples 2.0.4 (paired, with a Catalog view) exists now
on its own fix branch; it was not installed: the skill's own custom view is the Timeline, and the line names only what
the skill set up.

### skills-accessibility (after the reseed, 18:05)

`typo3-wcag22-aa-agentic` at `734d8cd`, re-scaffolded into `~/projects/film-runs/skills-accessibility/scan-f3-target`
(the template's example config with the first run's values: the same five lab pages, `maxDynamicActionsPerPage: 0`,
`testTimeoutMs: 120000`; the example's manual-method line is gone in the template). `raw/scan-f3.log`,
`raw/report-f3.md`, `raw/accessibility-statement-draft-f3.de.md`.

| | First run (14:41, `c158583`) | Now (18:05, fixed) |
|---|---|---|
| pages scanned | 4 of 5 (home page lost at the 60 s timeout) | **5 of 5** (home page 57.0 s, result kept) |
| page states | 38 (menus and summaries opened despite `0`) | **5** (`0` opens nothing) |
| axe violations | 0 | 0 |
| template findings | 127 | 127 |
| statement status sentence | "**teilweise vereinbar** mit … vereinbar" | "mit den oben genannten Anforderungen **teilweise vereinbar**." |
| methods listed | automated, static, and a manual spot check nobody did | automated and static only |

On screen: the run log (5 ✓), the rendered report (5 states), the checklist (unchanged), the statement with the new
status sentence highlighted; its window title names `accessibility-statement-draft.de.md · German, the skill's
default`. The opening (F5's choice, the report's first finding) uses the new report. **Lines unchanged.**

### skills-search-seo-agents (after the reseed)

- **Beat 2**: the lab blog in English and in German through its language switch (`capture/lab-f3.mjs blog`,
  `png/lab-blog-en.png`, `png/lab-blog-de.png`, 3 device px), then the `typo3-seo` check run again against the lab
  **with the real address and no `sed`** (`raw/seo-f3.transcript.txt`, 18:08): canonical and four hreflang links of
  `/blog/en/`, sitemap 200. Same result as the first run. Line unchanged.
- **Opening**: a lab blog article (`png/lab-article.png`) instead of the scratch news article, which now appears only in
  beat 3.
- **Beat 4**: **no honest search-page picture exists after the reseed.** The queue changed: 294 pages, **13 never
  indexed** (was 115), 1 with an error; 12 of them belong to Agent Nexus (root 1400), whose site config says
  `solr_enabled_read: false`, and 1 to the blog (root 15), which has no search page. A query on a site with a search
  page (`/search/`) finds what it should (e.g. "Poppy": 5 results). So the beat shows the queue, where the unindexed
  pages are, and the index workers' last runs (still September). The line ("from indexing and facets to finding why a
  queue is stuck") still holds; the ask "Why does the search miss new pages?" holds only loosely: the missing pages
  are on sites without search. **Not changed; for the planning thread to decide** (a different ask, e.g. "Why is our
  search queue not empty?", would fit the run better; it changes no voice line).
- Silent cut: 56.3 s, 0 failing checks, all six lines have takes in the cache and **no line text changed**.

## Final line tables

Unchanged except the two lines below; the plan's section 4 tables (4.9, 4.12, 4.13) carry the new answers and lines.

## Voice lines whose text changed (to record)

| Film | Line | Old text | New text |
|---|---|---|---|
| skills-security-operations | 5 | And it scores the project against a gold standard: our DDEV lab reaches forty percent. | And it scores a project against a gold standard: our DDEV lab is out of scope, a Compose site reaches 85 percent. |
| skills-editor-experience | 4 | Records appear as cards, compact rows or teasers, set in TSconfig, with nothing in the core patched. | Records appear as cards, a timeline or teasers, set in TSconfig, with nothing in the core patched. |

No other line changed (accessibility, content-modelling, design-system, search-seo-agents: same text; the takes in
the cache stay valid).

## What a fixed skill still gets wrong

- `typo3-content-blocks`: the generated backend preview repeats the header (the page module prints it already) and
  shows the link as the word "Link"; the run's hand-edited preview is used (both runs).
- `typo3-wcag22-aa-agentic`: the statement and the checklist are German only (R5; window title says so).
- Not a skill defect, but the reason beat 4 of search-seo-agents cannot show a search page: the lab's queue holds 12
  pages of a site with Solr switched off.

## Checks

Silent cuts rendered for all six (`reviews/<id>/<id>-silent.mp4`, stills, contact sheets, `checks.json`, preview VTT):
accessibility 48.7 s, content-modelling 56.6 s, design-system 55.2 s, editor-experience 50.3 s, search-seo-agents
56.3 s, security-operations 58.7 s; 0 failing checks. `verify-film-lines.mjs`: 548 lines over all remakes, 0
problems. `node --test Tests/JavaScript/`: 39 pass. No scratch DDEV project left (`ddev list`).
