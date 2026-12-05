# Films F6: the four hub films as silent picture cuts

Written 2026-12-05 by the implementation worker F6 (Claude Code, Opus 5.5) for the planning thread, from plan
`docs/plans/2026-12-05-film-remake.md`, sections 2, 3, 4.1 to 4.4 and 6. Nothing was committed, pushed, seeded,
voiced or paid for. `film.html`, `lib/*` and `render-films.mjs` were not changed.

| Film | Silent cut | Length (est.) | Checks | Pending | Pictures-only test |
|---|---|---|---|---|---|
| `lab-overview` | `packages/site_package/Build/Film/reviews/lab-overview/lab-overview-silent.mp4` | 56.7 s of 60 | all pass | none | passed: "a ready-made TYPO3 v14 demo installation … agencies and their clients can click through online or download" |
| `ai` | `packages/site_package/Build/Film/reviews/ai/ai-silent.mp4` | 56.9 s of 60 | all pass | none | passed: "AI tools for … TYPO3 … saves nothing until a person approves … TYPO3 teams: editors, developers, and the AI agents" |
| `agentic-skills` | `packages/site_package/Build/Film/reviews/agentic-skills/agentic-skills-silent.mp4` | 51.9 s of 65 | all pass | none | passed: "61 skills … coding agents … TYPO3 v14 work … for TYPO3 developers who work with a coding agent" |
| `redaktion` | `packages/site_package/Build/Film/reviews/redaktion/redaktion-silent.mp4` | 21.3 s (3 of 10 lines) | all pass on what is built | 7 of 8 beats (every app picture) | product and audience named, from the product page; **not done**: no app picture |

Lengths are estimates (`lib/timeline.mjs`, no takes). Specifications: `films/remake/{lab-overview,ai,agentic-skills,
redaktion}.mjs`, registered in `films/remake/index.mjs`. Stills, contact sheet and `checks.json` beside each cut.
The pictures-only answers are word for word in `Build/Film/reviews/<id>.md` (entries of 2026-12-05, films F6).

## How the pictures were made

All captures are scripted. Backend captures run as a one-run English admin (`footage/_tools/with-film-admin.sh`:
`backend:user:create -l en` with a random password generated in the container and never leaving it; the capture
logs in with a session from `backend-session.php`; user, sessions, locks, dashboards, shortcuts and its chat
conversations are deleted at the end, also on failure). Every request other than GET and HEAD is held by the
capture context (`footage/_tools/hub-capture.mjs`) unless a capture names it (the chat's own requests, the workspace
module's list requests). Backend at 3 device px (backend text is 13 to 14 CSS px: at 2 it stays under 24 px in
the film), visitor pages at 2 (3 where the text is small).

| Pictures | Command (from the lab root) |
|---|---|
| lab-overview: home, Solr suggestions, Ledger and MedAtlas pages | `node packages/site_package/Build/Film/footage/lab-overview/capture.mjs --only=home,solr,ledger,medatlas` |
| lab-overview: Visual Editor, Powermail Studio (capture last) | `packages/site_package/Build/Film/footage/_tools/with-film-admin.sh node packages/site_package/Build/Film/footage/lab-overview/capture.mjs --only=visual-editor,powermail` |
| ai: chat (makes model calls), Skillflow, Skillspector, MCP server, Abilities | `packages/site_package/Build/Film/footage/_tools/with-film-admin.sh node packages/site_package/Build/Film/footage/ai/capture.mjs --only=chat,skillflow,skillspector,mcp,abilities` |
| ai: llms.txt, the /ai/ hub | `node packages/site_package/Build/Film/footage/ai/capture.mjs --only=llms,hub` |
| agentic-skills: hub page, Dev Companion diagram, groups, community; the finder sequence | `node packages/site_package/Build/Film/footage/agentic-skills/capture.mjs [--only=hub,finder]` |
| agentic-skills: the install run | in `~/projects/film-runs/agentic-skills/my-site`: `../typo3-skills/install.sh --project-only > …/raw/02-install-project-only.txt` (typo3-skills cloned from `~/projects/skill-fixes/typo3-skills`, branch `fixes-2026-12`, a78913a); transcripts copied to `footage/agentic-skills/raw/` |
| redaktion: product page | `node packages/site_package/Build/Film/footage/redaktion/capture.mjs --only=page` |
| redaktion: workspace review | `packages/site_package/Build/Film/footage/_tools/with-film-admin.sh node packages/site_package/Build/Film/footage/redaktion/capture.mjs --only=workspace` (two header changes of the Typewright page made in workspace 20 by `workspace-change.php create`, captured, then `discard`, also on failure) |

Pictures land in `footage/<film>/shots/`. Every picture states `crop` and `textPx` (measured with
`measure-text.mjs`, the rectangle in the specification's comment) and was checked against `coverGeometry`: the text
the voice points at is 24.3 px or more in every film. Terminal lines: `footage/_tools/verify-film-lines.mjs
--film=agentic-skills` 22 lines, 0 problems.

**Versions of the two changing interfaces** (captured last, 19:2x): Visual Editor `visual_editor` 1.12.0 with
`visual_editor_enhancements` at 29a309a (the 1.8.0 code is in the working tree, its changelog says "not released
yet", the version string is still 1.7.0); Powermail Studio `webcon_forms` at ca944f7 (`powermail_studio` 0.1.0,
powermail 14.3.0). When 1.8.0 is released, the second command above re-makes both pictures; the crops will hold
unless the layout changes.

**Model calls.** The AI chat's pictures are real requests through the lab's configured provider ("GPT-5 mini").
Five chat messages were sent in four runs (one more run pressed Enter, which does not send): the model asked once
which "Desiderio" (one per language) was meant and once "Proceed?" with Yes/No buttons; with the page's uid in the
ask it answered with its restatement and the "Approval required" card at once (the picture the films use, 19:03).
Approving was never sent; no page was created.

**Skill-film footage used** (referenced through the skill films' specifications, not copied):
`skills-proven-site-upgrade` final compare-all (`raw/proof/30-compare-all-final.txt`, 15:41), `skills-release-open-source`
the checks before the tag (`raw/f4/03-release-triage-rerun.txt`, 16:29), `skills-code-migration` the Extension Scanner
(in the ai film), and `skills-accessibility`'s opening picture `png-hd/f3-report.png` (state 18:06:58; that film is
being re-run: a re-render of agentic-skills picks up whatever its specification then names).

## Per film

### lab-overview

All five `pending` pictures replaced: Visual Editor (the start page's headline clicked, editable on the page, with
its toolbar), Solr search ("acces" typed, suggestions open), Powermail forms (Powermail Studio, from the second row:
the first row shows a record lock with the owner's name), Ledger and MedAtlas. **Ledger and MedAtlas have no English
interface** (Ledger: German strings throughout `~/projects/ledger-demo`; MedAtlas: Austrian data, German screens;
the lab's `.local` captures of Ledger are the owner's real books and were not used), so the film shows the lab's
English product pages with their real content. Also replaced with captures of today: the opening (the Styleguide's
home screenshot had an older line under the headline), the AI chat and MCP server (Styleguide shots of earlier
versions), the skills hub (from the film cache into the repository). The CapexOne window title pointed at a 404
(`/software/capexone/`): now `/software/capex-one/`.

### ai

Every named tool seen clearly at least once: the chat's approval card (opening, and beat 2: the restatement, then
the "Create new page as draft" button), Skillflow's report of a review on a workspace draft (run #12, typo3-seo on
page 1070 in "Staging", 2026-09-27: the newest such run in the lab), Skillspector's findings on one skill
(php-modernization, 5 findings), the twelve skill groups and one skill result (the code-migration film's scanner),
the MCP server's tools (69), the Abilities registry, the site's llms.txt, and the /ai/ hub's "11 AI tools". The
plan's "11 tools as a row of labels" is not a real picture: line 6's first sentence has its own beat over the /ai/
hub, the close types the lab's real download step `bash install.txt`.

### agentic-skills

Opening: the hub page's first screen ("Skills that teach your coding agent TYPO3 v14 … 61 open-source skills for
Claude Code, Codex, Cursor and Gemini"): the one real page that says line 1 by itself, and names the four clients.
Beat 2: the real install run. **No "Could not detect project root" in the run** (run from a project folder), **but the
README's own quick start still prints it**: `cd typo3-skills && ./install.sh` in the clone gives "⚠ Warning: Could not
detect project root. Using script directory." and links the project-level skills into the clone itself
(`footage/agentic-skills/raw/02b-install-readme-way.txt`). Both runs used `--project-only`, so nothing reached the
user's own client folders. Beat 5: the finder at `/ai/agentic-skills/find/` (the hub links to it; the hub itself has
no search): "upgrade" typed, the group "Proven site upgrade" chosen, its install line copied ("Copied"; the
clipboard held the line).

### redaktion (Typewright)

The fifteen captures were taken by hand from the packaged app 2.4.0 (commit 91814ea9; no script anywhere writes
them). **Typewright has no English interface**: 2.5.1 in `~/projects/desktop-news-typo3` is `<html lang="de">`, every
interface string German, no language setting. So no script can make English captures, owner's screen or not. The
app's own Playwright drivers (`scripts/native-lab.mjs`, `native-smoke.mjs`) could take them headless once an English
interface exists. The plan's "Typewright 3" does not exist on this Mac (2.5.1 is the newest build). Built from what
is real: the opening (the lab's English product page, standing in for "the app with a page open"), beat 9 (TYPO3's
workspace module with two changes waiting), the close. Seven beats are `pending` with an exact shot list in the
specification (window 1440 × 900 pt on Retina, light, English interface, the lab's demo content, which German
capture each replaces).

## Numbers checked today

| Number in the voice | Today | Where checked |
|---|---|---|
| 244 content elements | 244 | `packages/desiderio/ContentBlocks/ContentElements` (also in the container's vendor), the start page's own line |
| 15 themes | 15 (plus "Custom") | `desiderio.shadcn.preset` enum in `packages/desiderio/Configuration/Sets/Desiderio/settings.definitions.yaml` |
| 61 skills | 61 | `skills/` of typo3-skills a78913a, the install run ("61 skills available"), Skillspector (All 61) |
| twelve groups | 12 | the hub ("12 groups, 3 or 4 skills each"), the finder's 12 chips |
| eleven AI tools | 11 | the /ai/ page's 11 tool cards and its badge "11 AI tools" (the AI menu has 13 entries: the Netresearch talk and the Typewright Connector are not tools) |
| ten templates | 10 | site roots 7000 to 7090 |
| four clients | 4 named (the installer also serves Windsurf and generic `.agents`) | the install run |

No number differs from the plan. Seen on the way: MCP server 69 tools; Abilities registry 13 abilities, catalogue
387; Skillspector 42 warnings, 17 clean, 1 info, 1 not checked, 0 danger. The finder's group counts add up to 60,
not 61 (one skill without a group, or one counted twice; not checked further).

## Proposed text changes (the plan's tables are unchanged)

| Film, line | Old | New | Reason |
|---|---|---|---|
| lab-overview 7 (close) | Download the lab and try it on your laptop. | Download the lab. Try it on your laptop. | 4.5 s on the estimate and no sentence boundary: the close may run 4 s (R6). Built so. |
| lab-overview 7 (close line) | `ddev start` | `bash install.txt` | The downloads page's real first step (`curl -fLO …/install.txt`, then `bash install.txt`); the tester: "no step between downloading and starting". **Not built**: the brief named `ddev start`. |
| ai 6 | Eleven tools, one rule: people stay in charge. Try them on your own copy. | the same words, the first sentence as its own beat over the /ai/ hub, the second in the close | "The 11 tools as a row of labels" would be a made picture; the hub's "11 AI tools" is real. Close types `bash install.txt`. Built so. |
| agentic-skills 3 | … an upgrade that proves visitors see no difference, an accessibility scan that names the template, a release that is ready for TER. | … an upgrade checked screen by screen against the old site, an accessibility scan that names the template, a release checked before the tag. | The real results contradict the old words: the compare-all shows 360 differences *declared* (accepted against the sealed baseline), the release run found what still blocks it (12 German labels, powermail ^14.3 not on Packagist). The tester stumbled on both. **Not built** (voice text); the release picture's label now says "A release, checked before the tag". |
| agentic-skills 6 (close) | Open source. Clone the skills, and tell us what to improve. | Open source. Clone the skills, tell us what to improve. | 5.3 s on the estimate (R6: 4 s). Built so. |
| redaktion 1 | (picture) The app with a page open | the lab's product page, until an English app exists | No English app picture can be made. |

## Pending, and who can supply it

- **redaktion, beats 2 to 8 (seven of eight):** English captures of the app. The owner, once Typewright has an
  English interface (or a script through `scripts/native-lab.mjs` after that). Shot list in `films/remake/redaktion.mjs`.
- **lab-overview, Visual Editor:** captured on the 1.8.0 code before its release (29a309a); re-make with one command
  when 1.8.0 is released if its toolbar changes.
- **agentic-skills, accessibility result:** re-render after the accessibility re-run (no edit needed).

## Shared files changed

- `films/remake/index.mjs`: three imports and three entries (`ai`, `agentic-skills`, `redaktion`), small edits after
  re-reading (other workers had added `developer-tools`, `local-models`, `hardware` meanwhile).
- `films/remake/lab-overview.mjs`: finished (pictures, CapexOne address, close line; the `CHAT` import removed).
- New: `films/remake/{ai,agentic-skills,redaktion}.mjs`, `footage/_tools/{hub-capture.mjs,with-film-admin.sh}`,
  `footage/{lab-overview,ai,agentic-skills,redaktion}/` (capture scripts, shots, raw transcripts,
  `redaktion/workspace-change.php`), review entries in `reviews/{ai,agentic-skills,redaktion,lab-overview}.md`.
- Not changed: `film.html`, `lib/*`, `render-films.mjs`, `capture-*.mjs`. Film tests `Tests/JavaScript/Film*.test.mjs`: 34 pass.

## What the runs left in the lab, and how it was removed

- DDEV snapshot `film-f6-hub-films-before` taken before the first database change; still there (remove only this one with
  `ddev snapshot --cleanup --name=film-f6-hub-films-before` when the planning thread no longer needs it).
- One-run admins `film-f6-admin` (about twenty runs): each removed by the wrapper with its sessions, locks,
  dashboards, shortcuts and chat conversations, messages, open points and run states; checked: 0 users, 0 orphan
  sessions, no conversation above uid 114, no page "Summer party 2027". Their 236 `sys_log` rows (two exceptions of
  first attempts, the workspace changes) deleted by user id.
- Workspace versions: created and discarded three times in "Typewright Tests" (20); checked: 0 tt_content versions
  in workspace 20 (the DataHandler versions the translations too; the discard covers them).
- No reseed, no Composer, no cache flush. Scratch outside the lab: `~/projects/film-runs/agentic-skills/`
  (the clone at a78913a, `my-site` with its installed links, `raw/`); the README-way clone was deleted after its
  transcript was saved.

## Found in the lab while capturing

1. typo3-skills: the README's quick start (`cd typo3-skills && ./install.sh`) still prints "Could not detect project
   root" and installs project links into the clone. The installer's banner box is misaligned (first line short).
2. Skill finder: the live search answers after 4 to 6 s on a quiet machine and 22 s under load (it fetches the whole
   result page); the list stays dimmed meanwhile.
3. Solr suggestions on `/search/` offer a field name ("accessible_alternative_available") and a file name
   ("accessibility.md"); Top Results label a skill with its table name ("tx_nrllm_skill").
4. Powermail Studio: "Mail defaults: no sender address, no receiver address" for the lab's forms (they cannot send
   mail), and a stale record lock shows "Kurt Dirnbauer is editing" on "Appointment request" to every backend user.
5. MCP server: "Connection check: Warning" in the module's tabs.
6. Skillflow: the workspace stage "Chief editor approval" has no skills assigned (the stage review is not set up in
   the lab); the newest run on a draft is from 2026-09-27.
7. `/typo3/module/web/edit?id=1` (a page that does not exist) ends in TYPO3's 500 page ("You don't have access to
   this page") instead of a message (core behaviour).
8. Typewright has no English interface (2.5.1).

## Round 2 (2026-12-05, evening): `redaktion` from the German screens, plan tables, recaptures

### The plan's tables 4.1 to 4.3

Written with the final texts of the three accepted films (as the planning thread set them in the specifications:
no download, closes typing the lab's address without a prompt sign), each with one line on what changed and why.

### `redaktion` (Typewright): built from the screens that exist

Specification `films/remake/redaktion.mjs`, silent cut
`packages/site_package/Build/Film/reviews/redaktion/redaktion-silent.mp4`, **59.9 s** of 90 on estimated line
lengths, all checks pass, nothing pending. The app's screens are the fifteen existing captures (2.4.0, German
interface, the lab's demo content; `Resources/Public/Images/Redaktion/`); the film says so in the first app
picture's label ("Typewright 2.4.0, German interface"), in every app picture's window title ("Typewright 2.4.0 ·
macOS · German interface · TYPO3 lab demo content"), in the description and in the alternative text. Our own
labels carry the English meaning of each screen.

**Why lines were changed or dropped.** The captures are 1920 × 1238: the film shows them at 0.90 to 0.97, never
enlarged, so text needs about 25 px in the capture to reach 24 px in the frame. Headings and the content typed into
fields reach it (27 to 52 px). The interface's labels do not: the language tabs' counts 15 to 18 px, element card
titles 22 px, the save bar 15 px, the link dialog's tabs and the alternative-text fields 12 to 17 px, the original
under a translated field 17 px. Every line whose evidence is such small text was changed to what the picture does
show, or dropped. Where the voice points at a layout or at pictures (the page tree with its cards, the wizard's
groups, the media library, a news article's thumbnails), the part says `evidence: 'visual'`.

| # | Old line (plan 4.4) | New line, as built | Picture (crop) | Reason |
|---|---|---|---|---|
| 1 | Typewright is a Mac app for TYPO3 editors. Write, translate and prepare whole pages, and TYPO3 still decides what goes live. | unchanged | the lab's English product page | the app picture that line asked for would show German; the page says the same in English |
| 2 | Your pages look the way TYPO3 shows them. Language tabs count what is translated and what is missing. | It shows your pages the way TYPO3 builds them: the page tree, and each element as a card. | f01: page tree, the page "Desiderio" with its element cards (visual) | the tabs' counts are 15–18 px: unreadable |
| 3 | Add an element from TYPO3's own wizard, Content Blocks included, and fill it in on the spot. | New elements come from TYPO3's own wizard, in the groups your site defines. | f03: the wizard with the site's groups and their counts (visual) | "Content Blocks" is not visible as such; "fill it in" is another screen |
| 4 | Every field TYPO3 defines is there. Rich text keeps its markup, and Command K links a page, a file or a record. | Every field TYPO3 defines is there, and you type straight into it. | f07: a heading being typed, "Every pair of block types in 100 blocks" (47 px), the rich-text field below | the markup and the link dialog's tabs are 12–17 px; the link dialog (f08) is dropped |
| 5 | Translate with TYPO3's own command. The original stays right under each field. | Translations are written in the same form, field by field. | f14: "Layouts für Artikel und Textseiten" (47 px), label "Translating into German, field by field" | the command is not on the picture; the original under the field is 17 px |
| 6 | The media library browses TYPO3's folders. Each use of an image gets its own alternative text. | The media library shows the folders and files TYPO3 already has. | f11: folders and files (visual) | the alternative-text shot (f13) shows a video reference, and its fields are 12–17 px; second sentence dropped |
| 7 | News get their images, videos, categories and tags in the same window. | News articles get their text, images and videos in one window. | f10: "Desiderio 2.6 adds theme presets per page" (48 px); f09: two images and a video (visual) | categories and tags are not on any capture |
| 8 | Drafts stay on your Mac until Command S sends them. The save bar confirms what TYPO3 stored. | dropped | – | the save bar ("In TYPO3 gespeichert · 10:43") is 15 px; no capture shows a local draft |
| 9 | Then review every change in a workspace, and publish when you are ready. | Before anything goes live, every change waits for review, and TYPO3 publishes it. | f15: "33 Änderungen warten" (32 px), label "Review: 33 changes waiting"; TYPO3's workspace module (English) | joins the app's review page and TYPO3's workspace |
| 10 | Typewright, by webconsulting. Ask us for a demonstration. | unchanged; the close types the product page's address without a prompt sign | – | as the accepted films |

Captures used: f01, f03, f07, f09, f10, f11, f14, f15 (eight of fifteen), the product page and the workspace
module. Not used: f02 (page assistant: not a line any more), f04 (element menu), f05 (page properties), f06 (a form
like f07), f08 (link dialog: tabs unreadable), f12 (upload panel: small text), f13 (the alternative-text shot shows a
video reference). The header text "in 90 seconds" (plan) fits: the cut is 60 s.

Pictures-only test: answer word for word in `Build/Film/reviews/redaktion.md` (2026-12-05, round 2).

### Recaptures

- **Accessibility picture** (agentic-skills, the accessibility result): that film's footage is final; its opening
  picture is still `png-hd/f3-report.png` of 18:06:58 with the same crop, so nothing changed. Render with
  `--review`: all checks pass (54.3 s with the recorded takes).
- **MCP server, Solr suggestions, home page; Visual Editor 1.8.0**: waiting for the planning thread's message that
  the lab is corrected and 1.8.0 is final.

## Round 3 (2026-12-05, 20:47 to 22:05): recaptures after WP21, edges, picture-only renders

Signal: `~/lab-backups/2026-12-05/wp21-pictures-ready.txt` (20:10). Load waited for above 14 before every browser run
and every render (one film at a time).

### Recaptured

| Picture | Film(s) | Command | What changed |
|---|---|---|---|
| Home hero | lab-overview (opening, first beat) | `node …/footage/lab-overview/capture.mjs --only=home` | button "Request a demo"; crop and text size unchanged (39 px × 0.964) |
| Search suggestions | lab-overview | `… --only=solr` | words only ("accessibility", "access", "accessible"); the type labels in view read "Pages" and "Skills" on the live page, no table name, so nothing had to be left out and no build waited for. New crop ends above the second Top Result (27 px × 0.971) |
| MCP server tool list | lab-overview, ai | `…/with-film-admin.sh node …/footage/ai/capture.mjs --only=mcp` (window 1120 px, `FILM_MCP_WIDTH`) | cropped below the row of tabs: the "Connection check: Warning" badge is out of the picture, the count "69" is in our label "MCP server: 69 tools"; every effect badge whole (35 px × 0.689 = 24.1 px) |
| Theme presets | lab-overview | `… --only=themes` (new) | one whole row of preset cards from the live /themes/ page at 1060 px (the Styleguide shot always showed a row and a half); the sticky site header hidden for this one picture |
| Skill finder (search, group) | agentic-skills | `node …/footage/agentic-skills/capture.mjs --only=finder` (900 px window) | shown at the page's full width, so no chip is cut |
| llms.txt | ai | `node …/footage/ai/capture.mjs --only=llms` (680 px, 28 px body margin) | the browser's 8 px margin put the text at the frame's edge; the file is shown unchanged |

### Edges, every picture of the four films

Checked once with the window each picture shows at its beat's start (the render's own `coverGeometry`) and again
on frames of the rendered films every 2 s (the slow push-in narrows the window by 3 %). Corrected crops, all text
sizes still at 24 px or more:

- lab-overview: T3 Ops and CapexOne Plus inside the content, right of the sidebar (32.7 / 31.5 px); Ledger,
  MedAtlas, Powermail Studio, Halftone, the skills groups and the AI chat card between whole lines; the Visual
  Editor's toolbar label off the left edge.
- ai: the chat's three pictures, Skillspector (now the skill row and its first finding, 32.5 px), Abilities, the
  MCP list, the skills groups, llms.txt and the /ai/ hub (subtitle whole).
- agentic-skills: opening below the breadcrumb and above the install band; the accessibility report from
  "Summary" (the referenced film's crop cut the heading; 54 px × 0.536 = 28.9 px); the Dev Companion diagram from
  its two boxes to its last line; the three finder pictures.
- redaktion: every app capture at its full width (any narrower window cut the app's sidebar), tops chosen between
  lines; TYPO3's workspace module from the search field to the second change.
- Left as it is: the template contact sheet (thumbnails of whole pages, cut by design); the dissolves between two
  pictures.

### ai's music bed

A comment in `films/remake/ai.mjs`: `focus`, not the hub default `calm`, on purpose (written for films about AI tools
people stay in control of; ai, agentic-skills and the skill films share it).

### Picture-only renders, with proof that sound and captions did not move

`render-films.mjs` refuses `--refresh-picture` for remakes ("a remake renders whole"), so, as the finishing worker
did in its round 4, each film was rendered whole with `render-films.mjs --remake --film=<id>` from the same takes,
then `translate-film-captions.mjs --film=<id> --languages=de,zh,hu`. The finishing worker's files were backed up
first (`<scratchpad>/before/<id>/`) and compared with `ffmpeg -map 0:a -c copy -f md5`, `ffprobe -count_frames`
and `cmp` of every caption track. Results: see "Picture-only renders: results" below.

Not seeded. The finishing worker's files are replaced in `Resources/Private/Fixtures/Films/<id>/` by the new
hash names (the render removes the old ones); its takes, beds, caption memories and reports are untouched. I
changed only footage (`footage/{lab-overview,ai,agentic-skills,redaktion}/`), the four specifications' crops and
comments, and the capture scripts.

### Visual Editor 1.8.0

Re-made after the planning thread's message (21:41): `…/with-film-admin.sh node …/footage/lab-overview/capture.mjs
--only=visual-editor`, clone `packages/visual_editor_enhancements` at `c77bfad`. The element's action bar now sits
below the site's sticky header. The lab's Composer (and so `extension:list` and the page) still reports the package
as **v1.7.0**: the version string was not raised in the installed package, so the specification's comment names
both ("1.8.0 final, clone at c77bfad, which Composer in the lab still reports as v1.7.0"). No other picture of mine
shows the Visual Editor. Text 56 px × 0.6 = 33.6 px.

### Push-in edges (found on the rendered frames)

The start-of-beat windows were clean, but at the end of a picture's push-in (1.00 to 1.03, about the picture's
origin) text with a margin under about 26 frame px reached the edge: the chat card (four pictures), the chat avatar,
Skillflow's heading, T3 Ops, Powermail Studio's dates, CapexOne's "Value policy", the Visual Editor's grip and
Typewright's logo (f01, top). Checked with each picture's end-of-push window (origin as `film.html` computes it) and
an ink count in its outer 12 px, then on the rendered frames; corrected by moving or widening the crops (CapexOne
now runs to the picture's right edge; f01's push-in grows around a point a fifth from the left). Every text size
still holds; all checks pass.

### Picture-only renders: results

| Film | Before (finishing worker) | Now | Audio stream (md5 of the copied AAC) | Duration, frames | Captions en, de, zh, hu |
|---|---|---|---|---|---|
| lab-overview | `lab-overview-4e6eefa6.mp4` | `lab-overview-f09d8e1b.mp4` | `668fbc95…40cb4`, identical | 55.933 s, 1678, identical | byte-identical |
| ai | `ai-d0dc1a9b.mp4` | `ai-0261c772.mp4` | `09a8f1fe…823ff`, identical | 54.148 s, 1624, identical | byte-identical |
| agentic-skills | `agentic-skills-89633f88.mp4` | `agentic-skills-ff12a9a8.mp4` | `4206ae71…1055`, identical | 54.276 s, 1628, identical | byte-identical |
| redaktion | `redaktion-8c07bed2.mp4` | `redaktion-85140250.mp4` | `517830ac…cb29`, identical | 56.443 s, 1693, identical | byte-identical |

`film.json` differs only in the file names, sizes and caption-track names (`mp4`, `poster`, `vtt`, `captionTracks`,
`bytes`); transcript and cue lines are unchanged. Loudness as before (-16.1 LUFS, -1.8 / -1.9 dBTP). Film tests:
34 of 34 pass. Not seeded.

## What an English Typewright would need (for the owner)

For the owner's decision; the app's code was not touched.

1. **An English interface.** Today every interface string is German in `packages/web-editor/src` (main.js, wizard.js,
   link-bubble.js, page-properties.js, preferences.js, review.js, …) and `index.html` says `lang="de"`. Needed: the
   strings in a translation table, English as a language (a setting, or the macOS locale), and the TYPO3 labels the
   app shows (wizard groups, element names, field labels) taken in the signed-in backend user's language, English.
2. **Captures large enough.** Window 1440 × 900 pt on a Retina display (2880 × 1800 px), so that 13 to 14 pt interface
   text reaches 24 px in the film; light appearance; the lab's demo content; signed in as an English backend user.
3. **A script**, like `scripts/native-lab.mjs` (Playwright driving the packaged app with a temporary profile), so a
   recapture is one command and no screen is steered by hand.
4. **The screens, in this state:**
   - the Desiderio start page in Structure view: page tree, element cards, the language tabs with their counts
     (EN original, DE/ZH/HU with "17/17" or a missing count);
   - the same page in Edit view (the Visual Editor inside the app) beside TYPO3's frontend of that page;
   - the element wizard with the Content Blocks groups, one element chosen, then its form filled in;
   - an element form with tabs (an accordion with its items), the rich-text editor with bold, a list and a link, and
     the link dialog after Command-K with its Page, File and Record tabs;
   - a missing translation marked, the translate command, then the translation form with the original under each field;
   - the media library on a fileadmin folder; one image used on two elements, each use with its own alternative text;
   - a news article with an image, a video, categories and tags in one window;
   - a restored local draft, then the save bar after Command-S with its check mark and time;
   - the review page ("Ready to publish? N changes waiting") and the per-page review.
