# Films F0: the design of 2026-12-05 in the film pipeline

Written 2026-12-05 by the implementation agent (Opus 5.5), on branch `overhaul/2026-12`. Nothing is committed,
nothing seeded, no Composer, no paid API, no narration or music generated, nothing captured from the lab's pages.
The specification implemented is `docs/plans/2026-12-05-film-remake.md`, section 6.

## What was built

| File | What |
|---|---|
| `Build/Film/lib/design.mjs` (new) | The design as numbers (safe area, ask, dissolve, opening, answer, label, close, sound), the timing of format-2 films (`designTimeline`), and every check as a pure function: `answersOf` (throws without a real answer), `askMs`, `validateDesignSpec`, `withoutUnanswered`, `placeLabel`, `labelProblems`, `answerHeightProblem`, `tailProblem`, `soundProblems`, `verdict`. |
| `Build/Film/lib/sound.mjs` (new) | R7: voice to −16 LUFS, bed to −22 LUFS ducked 12 dB (250/400 ms), 200 ms end fade, AAC encode, measure (ebur128 integrated + true peak) on the encoded file, correct gain and limiter ceiling and encode again (up to three passes), trailing-silence measurement. |
| `Build/Film/film.html` | Builders `opening`, `askAnswer`, `close` for `format: 2`; the checks measured in the DOM; the review still list; `?remake=1`, `?skip-unanswered=1`. Old builders untouched. |
| `Build/Film/lib/timeline.mjs` | Dispatches `format: 2` to `designTimeline`; `leadOf`/`tailOf` (0 for the new design, 1500/800 for the old). |
| `Build/Film/render-films.mjs` | `--remake`, `--review`, `--silent`, `--skip-unanswered`; review stills, contact sheet, `checks.json`; the render fails on failing checks; `designScore()` for the new sound; `--list` shows the checks of remakes. |
| `Build/Film/generate-film-audio.mjs` | `--remake`; narration of a remake under `audio/remake/<id>/` (and takes in `<cache>/audio/remake/<id>/`), so the old films' narration stays. No call was made. |
| `Build/Film/films/remake/` (new) | `design-film.mjs` (factories `skillFilm`, `hubFilm`), `index.mjs` (registry `remakes`), the two proof films `skills-design-system.mjs`, `lab-overview.mjs`. |
| `Build/Film/README.md` (new) | The pipeline's documentation; there was none (only header comments and `docs/content/film-captions.md`). Spec format, one complete skill-film and one hub-film example, checks, commands. |
| `Tests/JavaScript/FilmDesign.test.mjs`, `FilmSound.test.mjs` (new) | 16 tests. |

### The design as built (plan section 6, point by point)

- **Canvas, colour, captions:** 1920 × 1080, 30 fps, BT.709 limited range (`lib/encode.mjs`, unchanged), caption tracks unchanged (no burned-in captions). Safe area 96/54 px; caption area from 929 px.
- **Opening (R1):** no start card, no end hold (`leadOf = tailOf = 0`). Frame 0 is the picture, full frame, under the stage colour at 55 %; a gradient scrim bottom left; title 96 px / 1.05 / weight 650, audience 36 px, on skill films "Claude Code · Codex · Cursor · Gemini" 28 px at 70 % (R8). Voice at 0.3 s; title in over 0–300 ms, out 2.5–2.8 s; then the veil lifts and the picture stays as the first beat while the opening's voice ends.
- **Ask and answer (R2):** the ask types into a one-line bar at the top left (mono 34 px, 28 characters a second; an ask over 1.6 s / 44 characters throws), holds 0.5 s, shrinks in place to a 24 px chip that stays for the beat. The answer is 843 px high (78.06 %) in a frame with a 30 px window bar (title 22 px, 1.5 × the old 15 px) from the top of the safe area to the caption line exactly; it dissolves in (360 ms lead, 160 ms tail) under the veil of 2026-12-04, pushes in 1.00 → 1.03 over its time around the evidence, and holds ≥ 2.5 s and ≥ its voice + 0.4 s. Answer parts: image (with `crop`), clip (segments, recorded pointer), terminal (the lines a run printed). One highlight per beat (rectangle or terminal lines): 3 px accent outline, the rest at 85 %. No answer: `answersOf` throws, in the builder and in the timeline.
- **Labels (R5):** own surface (stage at 88 %, 1 px line), eyebrow 36 px mono, head 60 px (1.5 × 40). Corner chosen by `focus` (opposite side) or, for a rectangle/highlight, the corner farthest from it that touches neither the highlight nor the chip; leaves after 2.2 s or with the picture. `focus` is required on every beat (or on every picture).
- **Close (R6):** the line types in the centre (mono 40 px), the address (36 px) appears under it; the film ends 0.3 s after the last word; the sound fades over 200 ms.
- **Length (R4):** `maxSeconds` in every spec (factories: 75 skill, 60 hub).
- **Sound (R7):** `lib/sound.mjs`, see above.
- **Motion:** cuts only between lines (beats start after the last line + 0.4 s; the close cuts at a sentence boundary). The ask shrinks in place, labels fade (no travel); nothing moves faster than a frame width a second. No background lights, grain, vignette, sheen or HUD in the new design.
- **Review material:** see below.

## The specification format

Complete in `Build/Film/README.md`, with one complete example of each kind (the two proof films, abridged in the
README, complete in `films/remake/`). In short:

```js
skillFilm({ slug, name, audience, opening: { picture, say }, beats: [{ chapter, ask, answer, focus, highlight?, label?, say, pending? }], close?, maxSeconds? })
hubFilm({ id, name, title, audience, page, slug, url, opening, beats: [{ chapter, answer: [{ image, label, focus, cue }], say }], close, maxSeconds? })
// answer part: { image | clip | terminal: { title, prompt, lines }, crop?, aspect?, segments?, highlight?, focus?, label?, cue?, url? }
```

## How the old films keep rendering

The old builders (`hook`, `title`, `shot`, `montage`, `terminal`, `points`, `grid`, `split`, `stats`, `end`),
`start()`, HUD, aura, grain, sheen and the old `score()` are unchanged; every new branch is behind
`SPEC.format === 2`. Remakes live in their own registry (`films/remake/`, `--remake`) with the same ids, so the
old specs stay registered and refreshable until a remake replaces them.

**Frame comparison.** Before the first change I took 107 stills of eight old films with the old `film.html`
(`--stills=scenes` for `ai`, `lab-overview`, `skills-design-system`, `skills-security-operations`,
`agentic-skills`, `redaktion`, `features`, `docx-editor`; and 0, 0.7, 1.4, 3, 20 and 40 s for `ai`,
`lab-overview`, `skills-design-system`, `redaktion`, which covers the start card). After all changes the same 107
stills: **107 byte-identical PNGs, 0 different** (scratch `…/scratchpad/before`, `after2`). `--check-picture`
also passes for `ai`, `lab-overview`, `redaktion`, `skills-design-system`, `skills-security-operations`,
`agentic-skills` (timings, transcript and caption cues equal their committed `film.json`).

## The checks and their tests

| Check | Fails the render | Test (`Tests/JavaScript/FilmDesign.test.mjs` unless noted) |
|---|---|---|
| beat without an answer | builder and timeline throw (`FilmSpecError`) | "a beat without a real answer cannot be built" |
| ask over 1.6 s | throws | "asks type at 28 characters a second…" |
| answer under 78 % of the frame height | measured in `film.html` | "answers are at least 78 % of the frame high"; the real render caught a 2 px border (841 px) before the fix |
| label on the highlight / chip, in the caption area, outside the safe area, text under 36 px | measured in `film.html` | "labels keep to the corner away from the evidence…" |
| film over `maxSeconds` | yes (warning while lines are estimates) | "the cap and the end hold fail when measured…" |
| silent hold over 0.3 s at the end | yes (timeline), and on the encoded sound | same; "the timeline: no start card…" |
| loudness / true peak after AAC | yes | "loudness and true peak are checked…"; `FilmSound.test.mjs` |
| close over 4 s, title over two lines, close line wider than the safe area, terminal output that does not fit, focus missing | yes | "a close line longer than the close…", "a specification names its cap…" |

`FilmSound.test.mjs`: ebur128 parsing; the duck envelope evaluated as ffmpeg would (−12 dB under a line, ramps);
the correction step; and an ffmpeg run that mixes stand-in signals (tones, pink noise; no voice service) with and
without a bed and checks −16 ± 0.5 LUFS and ≤ −1.5 dBTP after AAC and the 0.3 s end.

**Tests:** `node --test 'Tests/JavaScript/*.test.mjs'` from the lab root: **27 pass, 0 fail** (11 before + 16 new).
The brief named `packages/site_package/Tests/JavaScript/`; the existing film tests are in the lab root's
`Tests/JavaScript/`, so the new ones are there.

Sound numbers (scratch run): bed + two lines → −16.0 LUFS, −8.7 dBTP, one pass; voice only → −16.0 LUFS,
−10.9 dBTP, 313 ms trailing silence. A pathological signal (clicks over a quiet tone, crest factor ≈ 30 dB)
ends after three passes at −17.6 LUFS / −1.7 dBTP: `designScore` refuses that film, as it should.
`designScore` has not run on a real film: no take exists (the narration cache is gone; only `narration.json`
timings remain) and generating one was out of scope.

## The two proof films

Both rendered as silent picture cuts, with the texts of section 4 (captions: the existing mechanism, from
`say`; not burned in). All their checks pass; the line lengths are estimates (no takes for the new texts).

### `skills-design-system` (skill film)

Why this one: it is the only skill film whose footage on this machine answers a beat *and* gives the opening
its picture. The footage cache holds one clip (`wp6e-shadcn-presets`) and four stills
(`skills-hub-*`, `skills-find`, `wp6d/backend-rights-groups.png`); `skills-security-operations` also has one
answer (the rights audit's JSON and the Users-module still), but the plan wants that still re-captured
(nr-landingpage left the lab) and it does not show its opening ("the rights audit's findings in the backend").

- Opening: the pricing page switching presets (clip, recorded in this lab).
- Beat 2 "These elements have hard-coded colours.": the real audit of 244 elements and the colour scan returning
  `0` (terminal output of the run of 2026-11-04, git `995cd69`, `films/skill-films-b.mjs`), highlight on the
  scan; then the page going dark (same clip).
- Close: clone line and address; "Open source." is said over the last picture, the close is 3.9 s.

Silent cut: `packages/site_package/Build/Film/reviews/skills-design-system/skills-design-system-silent.mp4`
(24.7 s, 740 frames, 1.05 MB, `yuv420p`, `tv`, BT.709, no audio stream).
Stills: `packages/site_package/Build/Film/reviews/skills-design-system/stills/` (7), contact sheet
`reviews/skills-design-system/contact-sheet.png`, `checks.json`.

### `lab-overview` (hub film)

Opening on the lab's start page; five beats (website tools ×4, AI tools ×3, software ×4, templates ×4,
strategy), each picture labelled and held ≥ 1.2 s on its cue word; close `ddev start` and the download address.

Silent cut: `packages/site_package/Build/Film/reviews/lab-overview/lab-overview-silent.mp4` (58.9 s of at most
60, 1767 frames, 3.98 MB, BT.709, no audio). Stills: `reviews/lab-overview/stills/` (28), contact sheet
`reviews/lab-overview/contact-sheet.png`, `checks.json`.

Brightness (mean luma, 0.1 s steps): `skills-design-system` largest step −116 at 16.8 s, the recorded switch to
dark mode (the evidence the voice names), otherwise one step of 20; `lab-overview` largest 30 (old film after
the veil of 2026-12-04: 28.5), 13 steps of 20–30, all dissolves.

## Deviations from the specification, with reasons

1. **The voice of a beat starts with its answer** (default `voiceAt: 'answer'`), not with the ask. Only so can
   "holds … at least as long as its voice line plus 0.4 s" hold literally without the answer outliving its voice
   by the length of the ask. The ask types in silence (≈ 2 s). `voiceAt: 'ask'` is there for a beat whose line
   introduces the ask.
2. **The close starts at a sentence boundary inside its line** when the line is longer than 4 s − 0.3 s: the
   standard skill close "Open source. Clone the skills, and help us improve them." is 3.8–4.1 s as recorded
   before, so with the 0.3 s tail it can never fit 4 s; "Open source." is said over the last picture.
3. **Checks resting on estimated line lengths** (`max-seconds`, `close-length`, `tail`) warn instead of failing
   while a line has no take, so the planning thread can review pictures before any voice exists; with takes they
   fail. Structural checks always fail.
4. **Window bar 30 px, not "1.5 × today's"** for the bar itself: 78 % of 1080 px between the safe area's top and
   the caption line leaves 31 px for bar and border. The title in it is 22 px (1.5 × 15 px).
5. **The label sits over the window bar's title** while it is shown (2.2 s) when it takes a top corner.
6. **Extra review stills** beyond the plan's list: `01-first-beat` (the opening picture after the title),
   `NN-…-label` (label and chip in place) and one per picture of a multi-picture beat. The contact sheet is laid
   out in the browser (labels are still names and times), since the host's ffmpeg has no `drawtext`.
7. **Ducking starts 250 ms before a line** (the times are known), so the first word is never under the bed; the
   attack is 250 ms as specified. The bed is set to −22 LUFS before the final gain correction, so it can move by
   that correction (a few tenths of a dB).
8. **Loudness tolerance ±0.5 LU** around −16 LUFS: the plan gives no tolerance.
9. **No background, grain, vignette or HUD** in the new design ("no decoration that is not evidence"); the
   chapter is in the label instead of the HUD.
10. `--skip-unanswered` (silent cuts, `--review` and `--list` only) leaves beats without answer out instead of
    showing a gap; the beats are listed in the output, in `checks.json` and on the contact sheet.

## What the films still need

**`skills-design-system`**, beats without an answer (left out of the cut):

| Beat | Ask | Missing answer |
|---|---|---|
| 3 | Build a style guide for this site. | a run of typo3-design-system-page: the style-guide page in the site, design.md, tokens.json, the one-page PDF |
| 4 | Set up the frontend build. | a run of the Vite skill: the build output, one entry per element |
| 5 | Our module icon vanishes in dark mode. | a run of the icon skill: icons before and after, light and dark |

**`lab-overview`**:

- The close's line "Download the lab, start it with DDEV, and try it on your laptop." (est. 5.9 s, recorded
  ≈ 4.5 s) has no sentence boundary and cannot fit 4 s: the text needs a short first sentence ("Download the
  lab. Start it with DDEV and try it on your laptop.") or a shorter line. Warned now; fails once voiced.
- Ledger (`Finanzplanung`) and MedAtlas (`Lieferengpässe in Österreich`) screenshots are German; R5 wants
  English screens.
- The opening picture (the start page) has its own headline under the title; a crop on the photo, or another
  picture, would be calmer. For the planning thread to decide.
- The theme screenshot shows six presets, not "elements and themes" together; the Visual Editor screenshot is
  the editor on a page (fits "editing on the page").

**For all 16 films, from the texts of section 4:** five asks are over 44 characters and are refused by the
builder until shortened: accessibility "Scan our site and tell me which template causes each finding." (61) and
"Make the navigation and the filters accessible." (47); code-migration "Rector left every YAML and TypoScript
file alone." (49); content-modelling "I need a teaser with a headline, an image and a link." (53);
testing-quality "Users report that the filter loses its value." (45).

## Left in the tree

- New and changed files as listed above; `Build/Film/reviews/<id>/` for the two proof films (stills, contact
  sheet, checks.json, silent cut; 15 MB and 4.5 MB). Not in `Fixtures`, not seeded.
- Untouched: `Resources/Private/Fixtures/Films/*` and the re-renders of 2026-12-04, `CHANGELOG.md`,
  `docs/plans/*`. `Build/Film/footage/` is the other workers' (skill runs), not mine.
- `~/.cache/lab-films/out/refresh-*` folders from `--check-picture` (empty work folders).

## Round 2 (2026-12-05, after the design review; plan section 6 as of `f3382fda`)

Same rules as before: nothing committed, seeded or generated; no paid API; `Build/Film/footage/` untouched.

### What changed

| Change in the plan | What was built |
|---|---|
| **Three bands** | `lib/design.mjs` `BAND` (0–86 px), `AREA` (96–1824 × 86–929 px = 1728 × 843, 78.06 %), caption area from 929 px. The ask types into the top band (56 px bar, vertically centred) and shrinks in place to the 24 px chip; the label is one line at 36 px, right-aligned in the band ("typo3-shadcn-content-elements · Tokens, not colours"; hub films "Website tools · Desiderio: elements and themes"). Nothing of the band lies over the answer: `labelProblems` fails a label outside the band, outside the safe width, on the chip or under 36 px. When the label leaves (2.2 s), the picture's window title (22 px mono) takes its place in the band. The window bar and the label box in the picture are gone. |
| **Opening blur** | The opening picture is blurred by 8 px under the 55 % veil while the title shows and sharpens over 400 ms as the title leaves (2.5–2.9 s); then the veil lifts. |
| **Pictures are read** | A screenshot or clip states `crop` (the rectangle holding its evidence) and `textPx` (the height of the text the voice points at, in source pixels) or `evidence: 'visual'`; `validateDesignSpec` refuses a picture without either. `coverGeometry` shows the rectangle whole, as large as the band allows, never above 1:1 of the capture where the push-in starts, and fills the rest of the band with the picture around it (no margins). `readabilityProblems` fails text under 24 px in the frame and a capture that would have to be enlarged. New `Build/Film/measure-text.mjs` measures `textPx` (ink height of one line, from the tallest letter to the lowest descender). Terminals are set at the largest size from 52 px down that fits the band, never under 30 px, and centred: in `skills-design-system` the audit is now 36 px and fills the band's width. |
| **Asks** | 36 characters a second, at most 1.2 s, at most 44 characters, 0.3 s hold (`ASK`). The two limits meet at 43 characters (44 take 1.22 s); all 47 asks of section 4 fit (the longest has 43). `lab-overview`'s close line is now "Download the lab and try it on your laptop." |
| **Pointer** | The footage frames are clean: the arrow was drawn by `film.html` from `footage.json`'s recorded path. The opening picture of `skills-design-system` sets `cursor: false`; the dark-mode beat keeps its pointer, because the click on the colour-scheme menu is part of what it shows. Nothing to recapture. |
| **Review material** | Contact sheets three tiles to a row (each tile ≈ 610 px wide). |

Also: a picture not yet usable is written as `{ pending: '…', was: '…' }` inside a beat; the render refuses it,
and `--skip-unanswered` leaves it out of a review cut and lists it in `checks.json` and on the contact sheet. The
veil now lifts only where a picture comes onto the dark stage (after an ask) or after a dark terminal; a picture
replacing another picture dissolves straight over it (otherwise every change inside a beat dipped to dark and
back: steps of 25 both ways).

### Readable text in `lab-overview`, picture by picture

`textPx` measured with `measure-text.mjs` on one line of the text the voice points at (the rectangles are in
the comments of `films/remake/lab-overview.mjs`); scale = frame px per source px; limit 24 px.

| Beat / picture | text the voice points at | source px | scale | in the frame | result |
|---|---|---|---|---|---|
| Opening: the start page | headline "Ship TYPO3 client sites" | 94 | 0.698 | 65.6 | pass |
| Website tools: Desiderio themes | preset names ("Olive product system") | 36 | 0.711 | 25.6 | pass (three presets) |
| Website tools: Visual Editor | toolbar and entries panel | 19–21 | ≤ 1 | ≤ 21 | **needs a closer capture** |
| Website tools: Solr search | query and suggestions | 20–22 | ≤ 1 | ≤ 22 | **needs a closer capture** |
| Website tools: Powermail | the form titles | 23 | ≤ 1 | ≤ 23 | **needs a closer capture** |
| AI tools: chat approval | "The following change is waiting for your approval" and the list | 28 | 1.000 | 28.0 | pass |
| AI tools: agentic skills hub | heading "12 groups, 3 or 4 skills each" (group names 22 px, not read) | 31 | 1.000 | 31.0 | pass |
| AI tools: MCP server | tool rows and descriptions | 24 | 1.000 | 24.0 | pass, at the limit; the "Effect" column (Read only / Changes data) is outside the crop at 1:1 |
| Software: T3 Ops | "15 sites at risk" | 43 | 1.000 | 43.0 | pass |
| Software: Ledger | (German screen) | | | | **needs an English capture** (R5) |
| Software: MedAtlas | (German screen) | | | | **needs an English capture** (R5) |
| Software: CapexOne Plus | KPI "Current NPV €26,3 Mio." | 43 | 0.759 | 32.7 | pass (all six KPI cards) |
| Templates: contact sheet | none (the designs) | visual | 0.600 | – | pass (`evidence: 'visual'`) |
| Templates: Odera | "Smiles. planned by hand" | 216 | 0.833 | 180.0 | pass |
| Templates: Halftone | "THE CRANES AT KIELDRECHT" | 27 | 0.976 | 26.3 | pass |
| Templates: Parley | "The AI agent that works with you" | 101 | 0.833 | 84.2 | pass |
| Strategy | headline "AI agents that work within TYPO3 permissions" | 45 | 1.000 | 45.0 | pass |

`skills-design-system`: both clip pictures are `evidence: 'visual'` (the voice points at colours switching; the
plan names in the clip measure 23 px at 1:1, so a text claim there would fail). The terminal is 36 px.

### Pictures that need a closer capture (for the production step)

| Film | Picture | Today | Needed |
|---|---|---|---|
| `lab-overview` | Visual Editor (`Backend/feature-visual-editor-entries-936063d6.webp`) | toolbar and panel text 19–21 px at 1:1 | the editor on a page captured closer (higher device scale or a smaller viewport), toolbar and entries panel ≥ 24 px |
| `lab-overview` | Solr search (`Frontend/frontend-feature-solr-suggest-85633349.webp`) | suggestions 20–22 px | the search field and its suggestions closer |
| `lab-overview` | Powermail (`Backend/feature-powermail-form-overview-7d67b20d.webp`) | form titles 23 px | the form list closer |
| `lab-overview` | Ledger (`Frontend/frontend-feature-ledger-overview-bac84103.webp`) | German UI | English UI |
| `lab-overview` | MedAtlas (`Frontend/frontend-feature-medatlas-statistics-dark-5dad0c48.webp`) | German UI | English UI |
| `lab-overview` | MCP server (suggestion) | passes at exactly 24 px; "Effect" column not in the crop | a narrower window, so tool, description and effect fit at ≥ 24 px |

The `skills-design-system` gaps are unchanged (beats 3–5 need their runs). No picture of either film needs a
recapture for the pointer.

### The proof films, round 2

- `packages/site_package/Build/Film/reviews/skills-design-system/skills-design-system-silent.mp4`: 24.1 s,
  724 frames, 1.01 MB, BT.709 limited range, no audio. Stills (7) in `reviews/skills-design-system/stills/`,
  `contact-sheet.png`, `checks.json` (no failing check, no estimate warning; beats 3–5 listed as missing).
- `packages/site_package/Build/Film/reviews/lab-overview/lab-overview-silent.mp4`: 56.7 s of at most 60,
  1700 frames, 3.56 MB, BT.709 limited range, no audio. Stills (22) in `reviews/lab-overview/stills/`,
  `contact-sheet.png`, `checks.json` (no failing check; one estimate: the close at 4.46 s on the word-count
  estimate of 2.3 words a second, while the old take of a similar ten-word line, "Download the whole lab and run
  it on your laptop.", measured 3.0 s; five pictures listed as pending).
- Brightness (mean luma per 0.1 s): `lab-overview` largest step 21 (round 1: 68), one step of 20 or more;
  `skills-design-system` 23 at the terminal → page dissolve (under the veil, as the repair of 2026-12-04) and
  135 at the recorded switch to dark mode, the evidence itself.

### Old films, tests

- The 107 stills of eight old films are still byte-identical to those taken before round 1 (107 identical, 0
  different).
- `node --test 'Tests/JavaScript/*.test.mjs'`: **32 pass, 0 fail** (11 from before, 21 new across
  `FilmDesign`, `FilmSound`, `FilmMeasureText`). New in this round: the three bands, the label in the band, cover
  geometry (whole evidence, no margins, 1:1 cap, enlargement refused), the readable-text check, `textPx` or
  `evidence: 'visual'` required, pending pictures, the ask limits (43/44 characters), the measuring tool on a
  synthetic picture.

### Deviations in this round

1. **1:1 where the push-in starts.** The 1.00 → 1.03 push-in is specified motion; capping the scale so that even
   its end stays at 1:1 would fail every 1920 px capture in the full-frame opening. The cap applies to the scale
   the picture starts at.
2. **The window title moves into the top band** after the label leaves (it no longer has a bar of its own:
   78 % of the height is the band, and the band holds nothing over it).
3. **The ask's limits meet at 43 characters**, not 44 (44 characters at 36 a second take 1.22 s). The check
   enforces both numbers as written.
4. **`textPx` is the ink height of one line** (tallest letter to lowest descender), a little under the font
   size for lines without descenders, so the check errs on the safe side. The voice's target text is chosen per
   picture and written in the spec's comments, so a reviewer can disagree with the choice (for example the
   skills-hub heading instead of the group names).
5. **`evidence: 'visual'`** exempts a picture whose evidence is not text (the colour switches, the template
   gallery). It is a claim the reviewer checks.
6. Round 1's window-bar deviation (4) and label-over-title note (5) no longer apply.

## Proposed changelog text

> **Films: the design of 2026-12-05 in the pipeline.** `film.html` builds films in the new design (`format: 2`):
> no start card, the title over the film's strongest real picture, every beat as what you ask and the real result
> at 78 % of the frame height, labels away from the evidence, a close of at most 4 s that ends 0.3 s after the last
> word. `render-films.mjs --remake` renders them, writes review stills and a contact sheet, and fails a film whose
> beat has no answer, whose answer or labels break the layout rules, that is longer than its `maxSeconds` or whose
> sound misses −16 LUFS / −1.5 dBTP after AAC encoding (`lib/sound.mjs`, with ducking and a second pass).
> The frame has three bands (ask and label on top, the answer in 78 % of the height, captions below); screenshots
> show the rectangle that holds their evidence and fail the render when the text the voice points at is under
> 24 px (`measure-text.mjs` measures it). `--silent` makes a picture cut for review before any voice exists. Old
> films render unchanged. Spec format and examples: `Build/Film/README.md`.
