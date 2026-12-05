# WP7 film batch: the pipeline fixes brought to the audited films

Written 2026-12-04 by the WP7 implementation agent (Opus 5.5), on branch `overhaul/2026-12`. Nothing is committed.
Picture only: no narration, timing, caption or copy change; no Composer run, no paid API, no seeder other than
`sitepackage:films:seed --pictures-only`. Old MP4, poster and `film.json` of every film, frames, logs and scripts:
`~/lab-backups/2026-12-04/film-batch-scratch/<id>/`, outside the repository. Each film's version history, with its
command lines and before/after table: `packages/site_package/Build/Film/reviews/<id>.md` (entry of 2026-12-04, "picture
refresh for the pipeline fixes").

**Result: 9 of 15 films re-rendered and seeded, 6 skipped** (their footage cannot be rebuilt faithfully from the
running lab; evidence below).

## Corrections to the brief

- **The veil does not reach `montage` scenes.** It lives in `builders.shot` only. `ai` (three montages, no shot) and
  `lab-overview` (four montages, one shot) therefore keep most of their hard cuts: `ai` 63 → 54 largest step, 11 → 9
  changes of 20 or more; `lab-overview` 80 → 69, 19 → 18. Only `lab-overview`'s one strategy shot is fixed (+46/−60 →
  +25/−29). Bringing the veil into `builders.montage` is a `film.html` change, which this batch was not to make; after it,
  both films need one more `--refresh-picture` (no capture needed, their screenshots are in the repository).
- **The label change applies to two of the nine films.** Wide `shot` scenes with a label exist only in
  `skills-security-operations` and `skills-design-system` (`lab-overview`'s wide shot has no label). In both, the label
  now leaves after it has been read.
- **Four of the films had no screenshot at all** (`skills-testing-quality`, `-upgrade-planning`, `-v14-development`,
  `-release-open-source`: terminal, points and cards only). For them the refresh brings the BT.709 tagging and a 6–7 %
  smaller file, nothing visible. They were done first because they carry no risk.
- **No film has a byte cap.** The code knows only `cap` (seconds, single-skill films only); the "6 MB" in the
  agentic-skills review was that film's own note. Every new file is smaller than the old one; all are under 6 MB except
  `redaktion` (10.98 MB, was 11.85 MB).
- **`capture-backend.mjs` was already broken for its one existing still:** `desiderio-page-module` waits for
  `tt_content` 167616 on page 667, which no longer exists (the page was reseeded). That still belongs to the `features`
  film, not to this batch; I left the entry as it is and added `--only=stills|screens`, so the new screens run without it.
- **The footage was not "captured the way it was made" for six films, because it was never captured from this lab.**
  The 4 November skill footage (`films/skill-footage.mjs`) came from runs outside the lab (fakeshop, Chrome 156 with
  WebMCP, the Schema.org validator, a scratch copy of powermail_cond, the Odera a11y scaffold) or from recordings that
  saved real content on scratch pages. See "Skipped".

## Per film

Brightness: mean luma (0–255), `ffmpeg -vf fps=10,signalstats` over the whole film; "step" = largest change within 0.1 s,
"≥ 20" = number of such changes of 20 or more. Frames and duration are the old film's; the new file has the same count
and duration in every case. Audio: md5 of the AAC stream (`ffmpeg -i f -map 0:a -c copy -f md5 -`). Seed: changes in
dry run / run / second dry run.

| Film | | old → new hash | frames / duration | size | step | ≥ 20 | audio identical | seeded |
|---|---|---|---|---|---|---|---|---|
| `skills-testing-quality` | rendered | `70a8b322` → `7b3f3255` | 2567 / 85.567 s | 3.94 → 3.66 MB | 5.4 → 4.7 | 0 → 0 | yes | yes (1/1/0) |
| `skills-upgrade-planning` | rendered | `5ea43bcf` → `78dde142` | 2857 / 95.233 s | 4.25 → 3.98 MB | 4.6 → 4.0 | 0 → 0 | yes | yes (1/1/0) |
| `skills-v14-development` | rendered | `dbc8c6ac` → `4d137b2e` | 2632 / 87.740 s | 3.97 → 3.70 MB | 5.2 → 4.7 | 0 → 0 | yes | yes (1/1/0) |
| `skills-release-open-source` | rendered | `af45b01d` → `e9720901` | 2821 / 94.049 s | 4.26 → 3.99 MB | 4.8 → 4.2 | 0 → 0 | yes | yes (1/1/0) |
| `ai` | rendered | `d058bfa8` → `a5cf2d71` | 1926 / 64.200 s | 5.16 → 4.85 MB | 62.9 → 53.9 | 11 → 9 | yes | yes (1/1/0) |
| `lab-overview` | rendered | `09e454c6` → `c5474d38` | 1779 / 59.301 s | 5.44 → 5.06 MB | 79.8 → 68.7 | 19 → 18 | yes | yes (1/1/0) |
| `redaktion` | rendered | `302a9b79` → `e9b557f3` | 4159 / 138.646 s | 11.85 → 10.98 MB | 55.7 → 21.6 | 49 → 5 | yes | yes (1/1/0) |
| `skills-security-operations` | rendered, 1 still re-captured | `1574b799` → `aab04cd7` | 2906 / 96.867 s | 4.52 → 4.26 MB | 5.7 → 4.9 | 0 → 0 | yes | yes (2/2/0) |
| `skills-design-system` | rendered, 1 clip re-recorded | `2c46c824` → `6aa581d7` | 2986 / 99.533 s | 4.59 → 4.22 MB | 125.5 → 114.8 | 4 → 3 | yes | yes (2/2/0) |
| `skills-proven-site-upgrade` | **skipped** | `87e43567` (unchanged) | | | | | | no |
| `skills-code-migration` | **skipped** | `a0969777` (unchanged) | | | | | | no |
| `skills-content-modelling` | **skipped** | `290cec5e` (unchanged) | | | | | | no |
| `skills-editor-experience` | **skipped** | `ded3856a` (unchanged) | | | | | | no |
| `skills-accessibility` | **skipped** | `c67f50af` (unchanged) | | | | | | no |
| `skills-search-seo-agents` | **skipped** | `6f1f2778` (unchanged) | | | | | | no |

For all nine rendered films, also:

- New file `yuv420p`, `color_range=tv`, BT.709 matrix, transfer and primaries (old: `yuvj420p`, `pc`, `bt470bg`).
- Top-level atoms `ftyp moov free mdat` (moov first).
- `ffmpeg -f null` decode: 0 errors.
- `film.json` identical to the old one apart from file names and byte counts.
- All four caption files (en, de, zh, hu) byte-identical and untouched.
- Picture check passed: `render-films.mjs --check-picture` said "picture refresh safe; images loaded; no baked captions".
- Page check after seeding (Playwright, muted, 2 s): the page answered 200 and played the new file at 1920 × 1080. Captions were tried off and with each of the four tracks, and every track loaded all its cues (6, 8, 11 or 18, as the film has lines).

`skills-design-system`'s largest remaining step (−115 at 30.8 s) is the recorded page switching to dark mode, the event
its narration names, not a cut; its shot entry (+43) is now +26. `skills-security-operations` and
`skills-design-system` changed their poster too (taken in the re-captured shot), so the seeder switched two file fields.

Commands per film (`run.sh` in the scratch folder runs them in this order):

```sh
node packages/site_package/Build/Film/render-films.mjs --film=<id> --check-picture
node packages/site_package/Build/Film/render-films.mjs --film=<id> --refresh-picture
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=<id> --pictures-only --dry-run
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=<id> --pictures-only
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=<id> --pictures-only --dry-run   # 0 changes
```

## Faithfulness check and the differences I accepted

Before rendering, `render-films.mjs --stills` drew the new picture at 62 % into every scene (and every 1.5 s through
the montage films, every 0.25 s through re-captured shots). I put each next to the old film's frame at the same time and
measured PSNR. Same picture: 42–46 dB. All lower values were looked at (`<id>/compare/pair-*.jpg`, sheets `low.jpg`,
`audit.jpg`, `final4.jpg`).

- **Terminal-only films:** the same picture in every scene. Two pairs (36 dB) are one typed character apart, a
  seek-rounding step.
- **`redaktion`, `ai`, `lab-overview`:** the same screenshots, labels and headings everywhere. Lower values (27–40 dB)
  come only from where a cross-fade, the camera or the veil stands at that instant. In `redaktion` the shot changes the
  blind test caught as blur (42, 57 s) now show the screenshot under the dark veil instead of a bright blur.
- **`skills-security-operations`, re-captured still** (the Users module's "Backend user groups", 49–57 s): the same
  view with the same three groups and "3 Groups". Accepted:
  - the header says 14.3.12 (was 14.3.10);
  - the module menu has three more entries (Landing Pages, Content Workspace, Form Studio);
  - the notification badge reads 3 (was 99).

  The narration ("The lab fails: three groups, no leaves, 56 findings.") fits the new picture exactly as well as the
  old one.
- **`skills-design-system`, re-recorded clip** (pricing page, preset midnight → marine → ember → bloom, then Dark from
  the header's colour-scheme menu, 24.95–32.55 s): the event times were read off the old film and mapped through the
  spec's unchanged `segments`. New against old in clip time:

  | event | old | new |
  |---|---|---|
  | marine / ember / bloom | 1.77 / 3.47 / 5.35 s | 1.76 / 3.46 / 5.36 s |
  | menu click | 8.4 s | 8.37 s |
  | Dark | ≈ 10.0 s | 9.88 s |

  Accepted:
  - a "Packages" item in the header;
  - the cards' lower buttons ("Install for free", "Choose Studio") are visible;
  - the menu and the dark transition appear one or two screencast frames later.

  The narration "Switch the preset, switch to dark mode: every element follows." is on screen, so the audit's finding
  that no switch was visible no longer holds.

## Skipped films, with evidence

No file of these six was touched; their pages still play the old films. Each needs footage that no script can rebuild
from the running lab. A substitute would show something other than what the narration says.

| Film | Scene (time) | Line | Lost footage, and why it cannot be rebuilt here |
|---|---|---|---|
| `skills-proven-site-upgrade` | typo3-upgrade-run shot, 24.3–32.6 s | "The final proof of a real run: 360 screenshots, no undeclared difference." | `stills/wp6d/upgrade-run-summary.png`: the `SUMMARY.md` of the archived fakeshop upgrade run 3, regenerated by `t3u report --loop 620` in a scratch folder against the fakeshop DDEV project. Neither the run nor fakeshop is part of this lab. |
| `skills-code-migration` | typo3-rector shot, 44.8–53.1 s | "Apply, dry-run again: one generated file left. Once more: Rector is done." | `stills/wp6e/rector-second-run.png`: terminal output of Rector/Fractor on a `git archive` copy of powermail_cond at 197bead, outside every repository. Needs that run repeated, not a lab capture. |
| `skills-content-modelling` | typo3-content-blocks clip, 25.5–33.1 s | "The teaser shows up in the wizard. An editor fills it in and saves." | `wp6e-cb-wizard`: `make:content-block` in the site package, then the content wizard on a scratch page with a **real save**; block, page and element were removed afterwards. Re-recording means creating a content type and records in the lab, which this batch may not do. Its four segments (6.4–71 s of clip) would also have to match. |
| `skills-editor-experience` | typo3-visual-editor clip, 23.4–31.4 s; typo3-records-list-types clip, 58.2–66.0 s | "In the Visual Editor: click the headline, type, save. The record is updated." / "Grid, timeline, catalogue: editors switch views, and nothing in core is patched." | `wp6e-ve-inline`: typing into a headline on a scratch page and a **real save** (page removed afterwards). `wp6e-records-views`: the Records module on the News folder switched table → Grid → Timeline → Catalog (a user setting, restored afterwards). The first writes content. Both have pointer paths and typing that would need re-timing against the old film; the skill does not work with the save faked. |
| `skills-accessibility` | typo3-wcag22-aa-agentic shot, 23.1–30.1 s | "The report lists each violation by page and drafts the accessibility statement." | `stills/wp6d/wcag-report.png`: the generated `.a11y/report.md` of `./Skills.sh scaffold` + `npm run a11y:all` on nine Odera pages. That is a skill run, not a page of the lab. |
| `skills-search-seo-agents` | typo3-structured-data shot, 49.0–55.6 s; typo3-webmcp clip, 81.4–88.5 s | "The validator finds no errors. The graph says what the page shows." / "An agent fills the form. The consent box stays empty; a person sends it." | `stills/wp6d/structured-data-validator.png`: validator.schema.org on fakeshop pages (an external site). `wp6d-webmcp-form`: fakeshop in Chrome 156 with `--enable-features=WebMCPTesting`. Neither is in the lab. |

Evidence that the footage is gone: `render-films.mjs --check-picture` refuses each of them ("invalid picture",
`missingImages` naming exactly these files: `check-<id>.txt` in the scratch folder). `mdfind` finds none of the ten file
or folder names anywhere on the machine. They lived only in the film cache: the 4 November specs say so
(`skill-films-a.mjs`/`-b.mjs` at 995cd69), and Git history names them only in specs. To re-render these six, their skill runs have to be
repeated (fakeshop, the scratch copies, the validator) or the owner has to accept other evidence. Either changes what
the films show, so it is the owner's or the planning thread's decision.

## What the capture scripts can rebuild now

| Footage | Script | Films |
|---|---|---|
| `stills/skills-hub-groups.png`, `skills-hub-mtug.png`, `skills-find.png` | `capture-frontend.mjs --only=skills` (new) | `agentic-skills` |
| `wp6e-shadcn-presets/` (clip, 396 frames, footage.json entry) | `capture-frontend.mjs --only=clips` (new) | `skills-design-system` |
| `stills/wp6d/backend-rights-groups.png` | `capture-backend.mjs --only=screens` (new `SCREENS` list; needs `backend-session.php 9`) | `skills-security-operations` |
| none (screenshots in the repository) | | `redaktion`, `ai`, `lab-overview`, the four terminal-only skill films |

**Proof.** I moved the whole footage cache away (`~/.cache/lab-films/footage` → scratch `footage-before-rebuild/`).
`--check-picture` then refused `agentic-skills`, `skills-design-system` and `skills-security-operations`. Then:

```sh
node packages/site_package/Build/Film/capture-frontend.mjs --only=skills
node packages/site_package/Build/Film/capture-frontend.mjs --only=clips
ddev exec php packages/site_package/Build/Film/backend-session.php 9 > var/film/backend-session.txt
node packages/site_package/Build/Film/capture-backend.mjs --only=screens
ddev mysql -e "DELETE FROM be_sessions WHERE ses_userid=9 AND ses_iplock='[DISABLED]'"
```

After that, `--check-picture` passed for all ten films (the nine rendered ones and `agentic-skills`). The rebuilt
footage is the same as the footage the films were rendered from: the three hub stills are byte-identical to the
repair's hand captures, and the backend still and the clip frames 100, 200, 270, 300 and 395 compare at PSNR ∞.

Still not in any script: the skill footage of the six skipped films (see above), and `desiderio-page-module` (broken,
see Corrections).

## Changes in the lab outside the film files

- `sys_file`: the seeder imported the new MP4s (and two posters). The old files and records stay in fileadmin, as the
  seeder always leaves them. References switched in place (4 per film, UIDs kept).
- `be_sessions`: two sessions for `claude` (be_users 9) were created for the backend capture and deleted afterwards.
  There were none before. `var/film/backend-session.txt` holds that session's token, which is now dead.
- `be_users` 9 `uc`: the Users module remembers its last view there. I saved it before the first capture and wrote it
  back after each run (md5 `893b6cdd…` before and after).
- `~/.cache/lab-films/footage/` is rebuilt; the copy from before the proof is in the scratch folder.

## Left for the owner or the planning thread

- **Decide:** the veil in `builders.montage` (`film.html`), then `--refresh-picture` for `ai` and `lab-overview`.
- **Decide:** the six skipped films. Their skill runs must be repeated, or other evidence accepted, before they can be
  re-rendered.
- **Fix:** `capture-backend.mjs`'s `desiderio-page-module` still points at a deleted element (`features` film).
- **Needs a change outside a picture refresh, so left as it is:**
  - every group film's "You say" terminals show a prompt without an answer (real skill runs needed);
  - start and hook cards' text;
  - near-still beats and lengths over 90 s;
  - `ai`: "Warning: Could not detect project root" in the install screenshot (a Desiderio Styleguide file, shared with
    `agentic-skills`), and its montage cards over the screenshots;
  - `lab-overview`: the label lag in the website-tools montage, and the strategy shot without a heading;
  - `redaktion`: German UI, the MP4 instead of an image at 114 s, and 60–63 s naming tabs and collections over a
    header element;
  - `skills-security-operations`: "56 findings" said but not shown;
  - true peaks above −1 dBTP in `release-open-source` and `v14-development` (the AAC stream is copied, so a picture
    refresh cannot change it).
- **Commit (not done):**
  - for the nine films: the new MP4 and poster plus the old ones deleted in `Fixtures/Films/<id>/`, and `film.json`;
  - `Build/Film/capture-frontend.mjs`, `Build/Film/capture-backend.mjs`;
  - the nine `reviews/<id>.md`;
  - this report.

## Addendum by the planning thread (2026-12-04): the veil in montage scenes, `ai` and `lab-overview` again

The first item of "Left for the owner or the planning thread" is done. Scene design is the planning thread's part, so
the change to `film.html` was made there:

- `veilOver(view, start, end)` holds what was in `builders.shot`; `builders.shot` and `builders.montage` both call it.
  A shot renders as before, so the ten films rendered today stay as they are.
- In a montage one picture dissolves into the next in 0.52 s at an even rate (was 0.26 s on a fast curve). The change
  is two thirds done when the narration reaches the item, which is when the label changes.

Both films were rendered again with `--check-picture` and `--refresh-picture`, seeded (2 changes, 2, then 0) and checked
on their pages. Frames, duration and the audio stream's md5 are unchanged, `film.json` differs only in file names and
byte counts, caption files untouched.

| Film | hash: before today → first refresh → now | size (MB) | largest step | steps of 20 or more | page |
|---|---|---|---|---|---|
| `ai` | `d058bfa8` → `a5cf2d71` → `f04c36d7` | 5.16 → 4.85 → 5.08 | 62.9 → 53.9 → **22.9** | 11 → 9 → **3** | `/ai` 200, plays the new file, en/de/zh/hu with 6 cues each |
| `lab-overview` | `09e454c6` → `c5474d38` → `b11e69b0` | 5.44 → 5.06 → 5.21 | 79.8 → 68.7 → **28.5** | 19 → 18 → **8** | `/resources` 200, plays the new file, en/de/zh/hu with 8 cues each |

What remains are fades, not cuts: frames arriving and leaving under the veil (20–24 per 0.1 s), and in `lab-overview`
the strategy shot's large white page (25 and 29), which this change did not touch. Details and command lines are in
`reviews/ai.md` and `reviews/lab-overview.md`. `film.html` before the change and the films of the first refresh:
`~/lab-backups/2026-12-04/film-batch-scratch/`.

Other films with montage scenes (`content-types`, `themes`, the `features` hub) get the change with their next render;
they were not among the audited films and were not rendered.

Commit list, changed: for `ai` and `lab-overview` the files are now `ai-f04c36d7.mp4`, `ai-poster-f04c36d7.webp`,
`lab-overview-b11e69b0.mp4`, `lab-overview-poster-b11e69b0.webp`; `Build/Film/film.html` joins the list.

