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
