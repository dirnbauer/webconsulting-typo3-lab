# WP7 film repair: real films back in fileadmin, agentic-skills picture fixed

Written 2026-12-04 by the WP7 implementation agent (Opus 5.5), on branch `overhaul/2026-12`. Nothing is committed.
No Composer run, no paid API, no new narration, no change to narration or caption text. Scratch data (inventories,
scripts, old film, frames): `~/lab-backups/2026-12-04/film-repair-scratch/`, outside the repository.

## Corrections to the brief

- **The usability-slogans film is no longer on the home page.** It moved to `/usability-slogans/` on 2026-11-05;
  `Tests/E2E/usability-slogans.spec.js` asserts exactly that (the home page must *not* play it). The home page plays
  the Desiderio product film (`desiderio-styleguide/desiderio-film-5834b0aa.mp4`). I checked both pages.
- **The home page's Desiderio film is 1600 × 900, not 1920 × 1080.** That is the Styleguide file as committed in
  `packages/desiderio` (byte-identical to `sys_file`), not a defect of the repair.
- **Not 196 identical placeholders but two kinds:** 193 files of 1,810 bytes (sha1 `e146bfd7…`) and 3 of 1,809 bytes
  (sha1 `4b3e8444…`).
- **More than three still images of agentic-skills were affected, in one more place:** the hook card (≈ 2–8 s) floats
  the first three shots' images behind its headline; the third, `skills-hub-groups`, was missing there too.
- **The film pipeline's Playwright (Desiderio's `playwright` 1.64.1) had no browser installed.** I installed its
  Chromium build into the user cache (`~/Library/Caches/ms-playwright/chromium*-1248`), nothing in the repository.

A clue for concept Q1 (who wrote the placeholders): the T3 checkpoint refs of 2026-12-04 13:37 and 13:40
(`refs/t3/orchestration-v2/checkpoints/…`, commits `424fdc92`, `b7de53ff`) contain the 1,810-byte placeholder as
`agent-nexus-4e1e0c3b.mp4`, and the nested repositories' checkpoint objects contain it as
`desiderio-film-5834b0aa.mp4` and `templates-film-920eb965.mp4`. They record the state, not the cause.

# Part 1: real films back into fileadmin

## Inventory before

`public/fileadmin` (= `/var/www/html/public/fileadmin`) holds 198 MP4 files; `sys_file` knows 198 MP4 records
(all storage 1, none flagged missing). Every file on disk has a record and every record a file.

| | count |
|---|---|
| MP4 on disk / in `sys_file` | 198 / 198 |
| real (sha1 and size = `sys_file`) | 2 (`films/ai/ai-d058bfa8.mp4`, `films/lab-overview/lab-overview-09e454c6.mp4`) |
| placeholder (1,809–1,810 bytes) | 196 |
| records without a file / files without a record | 0 / 0 |
| live `sys_file_reference` rows to MP4s | 256 (all `tt_content`, none deleted), pointing at 64 files |

## Where the real bytes came from

For each placeholder I looked for a file whose sha1 *and* size equal the `sys_file` record, in this order: the current
fixtures under `packages/site_package/Resources/Private/Fixtures/Films/`, `packages/desiderio/Resources/Public/Styleguide/Video/`,
`packages/webcon_templates/Resources/Private/Fixtures/`, then every MP4 blob in the history of all three repositories
(`git rev-list --all --objects`, 184 blobs; blobs under 5 kB, i.e. checkpointed placeholders, excluded). The bytes
were written over the placeholder in place (same name, path, owner and mode `rw-rw-r--`); each write was checked
against the recorded sha1 first. `packages/desiderio` and `packages/webcon_templates` were only read.

| source | files |
|---|---|
| current fixture, `packages/site_package` | 61 |
| current file, `packages/desiderio` Styleguide | 1 |
| current fixture, `packages/webcon_templates` | 1 |
| Git history of the lab repository (older hashed names) | 86 |
| Git history of `packages/desiderio` | 5 |
| Git history of `packages/webcon_templates` | 1 |
| **restored** | **155** |

Every one of the 64 files that a live reference uses was restorable, all 62 placeholders among them from a *current*
fixture. No current fixture is newer than what the database records, so the seeder was not needed for Part 1 (step 4
did not apply). The full list, file by file with its source, is at the end of this report.

## After

| | before | after |
|---|---|---|
| MP4 matching `sys_file` sha1 and size | 2 | **157** |
| placeholders | 196 | 41 |
| live references to a placeholder | 256 | **0** |

The 41 that could not be restored are older renders whose bytes exist nowhere: not in any Git history, not in the
other worktrees of the repository (`git worktree list`: four, none has films in fileadmin), not anywhere in the home
directory (searched by name), and Time Machine could not be mounted. **None of them is referenced**
(`sys_file_reference`: 0 rows, deleted or not). They are listed at the end and were left as they are, not deleted;
their owner can drop the records and files (or leave them, they harm nothing).

## Playback check (Playwright, host Chromium 1255, muted autoplay for 2 s)

| page | file | duration | natural size | plays |
|---|---|---|---|---|
| `/` | `desiderio-styleguide/desiderio-film-5834b0aa.mp4` | 91.2 s | 1600 × 900 | yes (t = 1.7 s) |
| `/themes/` | `films/themes/themes-24d5042d.mp4` | 53.1 s | 1920 × 1080 | yes (t = 2.4 s), track en |
| `/usability-slogans/` | `films/usability-slogans/usability-slogans-long-fc4752ab.mp4` | 305.3 s | 720 × 1280 | yes (t = 1.9 s), track en |
| `/features/solr/` | `films/solr/solr-f7dd1e7f.mp4` | 43.9 s | 1920 × 1080 | yes (t = 1.9 s), track en |
| `/ai/agentic-skills/` | `films/agentic-skills/agentic-skills-538603c3.mp4` (after Part 2) | 73.5 s | 1920 × 1080 | yes, tracks en de zh hu |

All pages answered 200 before each run.

`PLAYWRIGHT_BROWSERS_PATH=var/playwright/browsers npx playwright test Tests/E2E/usability-slogans.spec.js`:
**4 passed** (2 tests × chromium-desktop and chromium-mobile; 2.6 s).
`node --test Tests/JavaScript/FilmEncoding.test.mjs Tests/JavaScript/FilmPictureRefresh.test.mjs`: **5 passed**.

# Part 2: agentic-skills, picture only

Details and command lines are also in `packages/site_package/Build/Film/reviews/agentic-skills.md` (iteration 2).

**Why the stills were missing.** `films/skills.mjs` uses three images under `stills/`, which `film.html` loads from
the film cache (`/cache/footage/stills/…` = `~/.cache/lab-films/footage/stills/`). No script in `Build/Film` writes
them: `capture-frontend.mjs` writes JPEGs under `stills/<group>/`, `capture-backend.mjs` under `stills/backend/`; these
three PNGs were made by hand on 2026-11-08. The cache did not exist when the film was rendered (it does not exist on
this machine at all; the old render also went through before `--refresh-picture` refused missing images).

**Capture.** A scratch script (`capture-skills-stills.mjs` in the scratch folder) does what `capture-frontend.mjs`
does for a page: visitor context, 1536 × 864 CSS px at device scale 1.25 (= 1920 × 1080), en-GB, light theme,
admin panel and Agentation toolbar hidden, one scroll through the page for lazy images, refuses a non-200 answer or a
broken image in view. All three views still exist, so no substitute was needed:

| still | page and position | shows (what the line says) |
|---|---|---|
| `skills-hub-groups.png` | `/ai/agentic-skills/`, section "12 groups, 3 or 4 skills each", eyebrow under the header | 9 of 12 group cards: upgrade, migration, content, editing, design, v14, accessibility, search ("Twelve groups: upgrades, content, editing, design, accessibility, search and security") |
| `skills-hub-mtug.png` | `/ai/agentic-skills/`, section "Built on talks from the TYPO3 community" | heading, the intro naming MTUG and TYPO3camp München, the first two talks ("They build on what the community teaches, at MTUG and TYPO3camp München") |
| `skills-find.png` | `/ai/agentic-skills/find/`, top | search field, the 12 group filters with counts, filter menus, "61 skills", first result ("search, filter by group, copy the install line") |

`--check-picture` accepted ("picture refresh safe; images loaded; no baked captions"); `--refresh-picture` rendered
2204 frames in 2 min 54 s and wrote `agentic-skills-538603c3.mp4`, the poster and `film.json`. The one 404 the render
logs is `/cache/footage/footage.json` (film.html falls back to `{}`; this film uses no footage clips).

## Evidence

| | old `dd486003` | new `538603c3` |
|---|---|---|
| duration (format / video) | 73.467 s / 73.467 s | 73.467 s / 73.467 s |
| frames (counted) | 2204 | 2204 |
| AAC bitstream MD5 (`-c copy -f md5`) | `e667aa86d241bf0763def239c94c04ee` | `e667aa86d241bf0763def239c94c04ee` |
| pix_fmt, range | `yuvj420p`, `pc` | `yuv420p`, **`tv`** |
| matrix / transfer / primaries | `bt470bg` / – / – | **`bt709` / `bt709` / `bt709`** |
| top-level atoms | ftyp moov free mdat | ftyp **moov** free mdat (faststart) |
| full decode | – | no errors |
| size | 4,269,225 B | 5,079,674 B (**under the 6 MB cap**) |
| poster | `poster-dd486003.webp` | byte-identical frame (the seeder kept the existing file by checksum) |
| captions | en de zh hu `dd486003.*.vtt` | the same four files, untouched |

Frames (old and new, `frames/old-*.png`, `frames/new-*.png`):

- **36 s, 42 s.** Old: white browser window, broken-image icon top left, nothing else. New: the group grid; heading
  "12 groups, 3 or 4 skills each" and nine cards with name, "4 skills" badge and two-line description, readable.
- **48 s.** Old: blank window. New: "Built on talks from the TYPO3 community", the MTUG / TYPO3camp München intro,
  talk cards "Content types with Content Blocks" (9 Oct 2023) and "Upgrade strategy and tools" (13 Oct 2025).
- **58 s, 63 s.** Old: blank window. New: "Find a skill" with breadcrumb, search field, twelve group chips with counts,
  Publisher/Audience/Maintenance/Kind/Licence menus, "61 skills", first result `typo3-upgrade-run`.
- **5 s.** Hook card: the third floating screenshot (the group grid) is now there.

Outside the repaired spans the picture is the same: PSNR old vs new 39–50 dB per second (re-encode and range
conversion only); inside them 25–31 dB.

## Seeding

```
sitepackage:films:seed --film=agentic-skills --pictures-only --dry-run  ->  1 change: video_file of tt_content 206989, 4 references
sitepackage:films:seed --film=agentic-skills --pictures-only            ->  1 file imported (sys_file 3314), 4 references switched
sitepackage:films:seed --film=agentic-skills --pictures-only --dry-run  ->  0 changes
```

The four language versions (tt_content 206989, 207670, 208886, 210129) keep their reference UIDs, the poster
(sys_file 2821) and all four `captions_file` references (2888–2891). The fileadmin copy has the fixture's sha1
`607f398a…`. On `/ai/agentic-skills/` the player plays the new file; with captions off and with each of en, de, zh,
hu switched on, each track loads 9 cues and shows the right one at 43 s (screenshot `frames/page-42s-captions-en.png`).

# Part 3: two pipeline-wide fixes (not changed; for the planning thread)

Both live in `packages/site_package/Build/Film/film.html`, in `builders.shot`, so one change there reaches every film
at its next render or `--refresh-picture`.

**1. Hard cuts from the dark stage to white screenshots (27 in 11 films).** Every screenshot or clip sits in the
browser frame made by `viewer()` and enters with
`life(v.box, start, end, { from: …, exit: …, blur: 12, inDur: 900, outDur: 480 })`. `life()` animates opacity with
the default ease `OUT` = `cubic-bezier(0.23, 1, 0.32, 1)`, which reaches ~80 % in the first ~250 ms; the exit takes
480 ms. So a white page goes from 0 to full in about 0.3 s, which is the jump the audit measured (luma Δ ≈ 70 in
~0.3 s). The one change: give the screenshot inside the viewer its own dimmer — a `.shot-dim` layer in `viewer()`
(near-black, the stage colour) faded from 1 to 0 over ~900 ms with `INOUT` after the frame has arrived, and back to 1
over the last ~600 ms before `end` — or, simpler, pass `ease: INOUT, inDur: 1000, outDur: 800` to that one `life()`
call. The dimmer is the better choice: the frame still arrives quickly, but the brightness ramps over ≥ 0.8 s, and
dark backend or terminal shots are unaffected because a dark layer over dark content changes nothing.

**2. The caption box covers what the narration points at (8 films).** In the `wide` layout (skill group films, `ai`,
`lab-overview`, `docx-editor`), `builders.shot` places the `.label` box (eyebrow, headline, small text; up to 760 px
wide, glass background) *on* the screenshot: `place(label, left - 40, top + height - 150)`, i.e. over the bottom-left
150 px of the picture, for the whole scene. The camera's `focus` rectangle is known at that point. The one change:
place the label from the focus rectangle instead of a fixed corner — put it in the corner of the viewer that overlaps
the focus box least (the end-frame rectangle from `frame(rect, …)`), and fade it out (`life(label, start + 500,
Math.min(end, firstLineEnd + 1500))`) once the scene's first line has been said, so the evidence is clear for the rest
of the shot. On the website the native player draws its captions in the same lower band, so a box at the bottom is
covered twice when captions are on; a top placement avoids both.

# What is left for the owner

- Commit (not done): `Fixtures/Films/agentic-skills/` (new `538603c3` MP4 and poster, `film.json`; the `dd486003` MP4
  and poster are deleted there, the VTT files stay), `Build/Film/reviews/agentic-skills.md`, this report.
  The three stills live only in `~/.cache/lab-films/footage/stills/` and the scratch folder.
- 41 unreferenced placeholder files with their `sys_file` records (list below): delete or leave.
- Production fileadmin was not looked at. If the placeholders reached a deploy, the same restore (from the current
  fixtures; production should need only the referenced 64) applies there.
- agentic-skills, still open from the audit: the install shot's "Could not detect project root" warning
  (15.8–23.8 s, shared with the `ai` film), the start card's "in a minute" (copy, needs a full render), the
  brightness jumps at 23.8 s and 64.4 s (Part 3).
- A capture step for the three hub stills in `capture-frontend.mjs` would stop this from recurring; the scratch script
  is a ready template.

# Appendix A: the 41 files that could not be restored (all unreferenced)

| fileadmin path | sys_file uid | recorded bytes | recorded sha1 |
|---|---|---|---|
| `desiderio-styleguide/desiderio-film-5ee4eff2.mp4` | 1518 | 2373359 | `3edb8e0d752f…` |
| `films/agent-nexus/agent-nexus-a59b8e1c.mp4` | 2319 | 4330080 | `ac609edb3d20…` |
| `films/agentation/agentation-fd469117.mp4` | 2322 | 3395084 | `dff8aa1125bc…` |
| `films/ai-assistant/ai-assistant-98b8c030.mp4` | 2262 | 4581620 | `9aeffbbbcd78…` |
| `films/ai/ai-3e5b2675.mp4` | 2325 | 4770225 | `a7f47bc14662…` |
| `films/astryx/astryx-d73c81ec.mp4` | 2265 | 4455651 | `dcd7896507b0…` |
| `films/blog/blog-4ec11359.mp4` | 2268 | 3783804 | `10909aed39bb…` |
| `films/content-types-content-editorial/content-types-content-editorial-93e82b87.mp4` | 2328 | 2234261 | `425e80e0ad47…` |
| `films/content-types-data-dashboards/content-types-data-dashboards-d23aaba8.mp4` | 2331 | 2166356 | `6848cf3f6133…` |
| `films/content-types-features-benefits/content-types-features-benefits-13038960.mp4` | 2334 | 2053853 | `e17c798255bb…` |
| `films/content-types-footers-utility-areas/content-types-footers-utility-areas-4f089e34.mp4` | 2395 | 2283428 | `f7115c19ae53…` |
| `films/content-types-footers-utility-areas/content-types-footers-utility-areas-f4395f5e.mp4` | 2337 | 2209591 | `94d85e146ee0…` |
| `films/content-types-hero-landing-intros/content-types-hero-landing-intros-95870a6f.mp4` | 2340 | 2052614 | `ba51bb05379f…` |
| `films/content-types-leads-conversion/content-types-leads-conversion-eefbd13b.mp4` | 2343 | 2409237 | `5b96b1451cc0…` |
| `films/content-types-navigation-wayfinding/content-types-navigation-wayfinding-6677b018.mp4` | 2346 | 2250783 | `25be18faddad…` |
| `films/content-types-people-team/content-types-people-team-6e504b56.mp4` | 2349 | 2071151 | `d65c7970c4fd…` |
| `films/content-types-plans-pricing/content-types-plans-pricing-6469dd6a.mp4` | 2352 | 2148538 | `5b2e1a7ae1ca…` |
| `films/content-types-trust-social-proof/content-types-trust-social-proof-08573bc8.mp4` | 2355 | 2221685 | `b872c2881d26…` |
| `films/content-types/content-types-9ce355b8.mp4` | 2358 | 3575022 | `c9ea144d9077…` |
| `films/desiderio/desiderio-1f164117.mp4` | 2271 | 4980732 | `5a0ee71b562a…` |
| `films/docx-editor/docx-editor-703f5f78.mp4` | 2259 | 8037311 | `47881d84edb7…` |
| `films/easy-workspace/easy-workspace-457880c9.mp4` | 2274 | 3927459 | `c5da1f8185e6…` |
| `films/features/features-7398585d.mp4` | 2472 | 5962550 | `e3d3428dd9a1…` |
| `films/features/features-f45cb14e.mp4` | 2361 | 5209483 | `f01f54b396da…` |
| `films/image-workbench/image-workbench-1aad9919.mp4` | 2277 | 3477058 | `7f762a953452…` |
| `films/jev/jev-82b97832.mp4` | 2280 | 4006099 | `8ceeda6021f7…` |
| `films/llms-txt/llms-txt-948c4ef6.mp4` | 2364 | 4951101 | `1edee5aab206…` |
| `films/mcp-server/mcp-server-44076e47.mp4` | 2283 | 3014795 | `c74140193e92…` |
| `films/nr-llm-manual/nr-llm-manual-a645f1c3.mp4` | 2286 | 3656933 | `1f9cb2815281…` |
| `films/powermail/powermail-33ff9868.mp4` | 2289 | 3320905 | `8de9dc427b65…` |
| `films/records-list/records-list-ef1a97d7.mp4` | 2292 | 4636284 | `6bd00ac34109…` |
| `films/sg-apicore/sg-apicore-580420b1.mp4` | 2295 | 3484369 | `315c15baaf04…` |
| `films/skillflow/skillflow-31d46b8e.mp4` | 2298 | 2919403 | `c8b8ba8a3ccf…` |
| `films/skillspector/skillspector-5bf822ce.mp4` | 2301 | 2875155 | `e51fd2b27cb4…` |
| `films/solr/solr-2db0e7ac.mp4` | 2304 | 2674005 | `58e0ddb3e7b2…` |
| `films/themes/themes-f599a382.mp4` | 2367 | 4181271 | `cb8085858d0a…` |
| `films/typo3-abilities/typo3-abilities-a6de36b2.mp4` | 2307 | 3011390 | `b18cedafa48d…` |
| `films/visual-editor/visual-editor-048b484e.mp4` | 2310 | 4294947 | `d71dafa4f6bf…` |
| `films/workos/workos-ad1ff67c.mp4` | 2313 | 2839467 | `fb81da053410…` |
| `films/x402/x402-e255e026.mp4` | 2316 | 3945413 | `0810df4cd410…` |
| `webcon-templates/overview/templates-film-fa5676a5.mp4` | 2218 | 26297302 | `2aae1c852703…` |

# Appendix B: the 155 restored files and their sources

| fileadmin path | source | bytes |
|---|---|---|
| `desiderio-styleguide/desiderio-film-5834b0aa.mp4` | `packages/desiderio/Resources/Public/Styleguide/Video/desiderio-film-5834b0aa.mp4` | 6919738 |
| `desiderio-styleguide/desiderio-film-6bb5b35c.mp4` | Git `packages/desiderio` blob `e1d1ccefc3` (`Resources/Public/Styleguide/Video/desiderio-film-6bb5b35c.mp4`) | 6682835 |
| `desiderio-styleguide/desiderio-film-a258c48a.mp4` | Git `packages/desiderio` blob `0430ee1fb8` (`Resources/Public/Styleguide/Video/desiderio-film-a258c48a.mp4`) | 3167195 |
| `desiderio-styleguide/desiderio-film-ad4cf1bf.mp4` | Git `packages/desiderio` blob `783b2658e7` (`Resources/Public/Styleguide/Video/desiderio-film-ad4cf1bf.mp4`) | 6780218 |
| `desiderio-styleguide/desiderio-film-db360725.mp4` | Git `packages/desiderio` blob `0d472cdc5a` (`Resources/Public/Styleguide/Video/desiderio-film-db360725.mp4`) | 2492575 |
| `desiderio-styleguide/desiderio-film-e9132eff.mp4` | Git `packages/desiderio` blob `01d547ea60` (`Resources/Public/Styleguide/Video/desiderio-film-e9132eff.mp4`) | 6782301 |
| `films/agent-nexus/agent-nexus-1eee0814.mp4` | Git `.` blob `e7e769e49a` (`packages/site_package/Resources/Private/Fixtures/Films/agent-nexus/agent-nexus-1eee0814.mp4`) | 4429437 |
| `films/agent-nexus/agent-nexus-4e1e0c3b.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/agent-nexus/agent-nexus-4e1e0c3b.mp4` | 4406530 |
| `films/agentation/agentation-da19c368.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/agentation/agentation-da19c368.mp4` | 3390527 |
| `films/agentation/agentation-daf3e151.mp4` | Git `.` blob `c99e176701` (`packages/site_package/Resources/Private/Fixtures/Films/agentation/agentation-daf3e151.mp4`) | 3500504 |
| `films/agentic-skills/agentic-skills-72e85ca2.mp4` | Git `.` blob `836487f874` (`packages/site_package/Resources/Private/Fixtures/Films/agentic-skills/agentic-skills-72e85ca2.mp4`) | 3381917 |
| `films/agentic-skills/agentic-skills-dd486003.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/agentic-skills/agentic-skills-dd486003.mp4` | 4269225 |
| `films/agentic-skills/agentic-skills-f6d2d087.mp4` | Git `.` blob `89e33f00a3` (`packages/site_package/Resources/Private/Fixtures/Films/agentic-skills/agentic-skills-f6d2d087.mp4`) | 3343194 |
| `films/ai-assistant/ai-assistant-0d927738.mp4` | Git `.` blob `7dfa06d3f3` (`packages/site_package/Resources/Private/Fixtures/Films/ai-assistant/ai-assistant-0d927738.mp4`) | 4672020 |
| `films/ai-assistant/ai-assistant-d6e3b08f.mp4` | Git `.` blob `7451f7b965` (`packages/site_package/Resources/Private/Fixtures/Films/ai-assistant/ai-assistant-d6e3b08f.mp4`) | 4605134 |
| `films/ai/ai-2b5befef.mp4` | Git `.` blob `2e8d6c4239` (`packages/site_package/Resources/Private/Fixtures/Films/ai/ai-2b5befef.mp4`) | 4971316 |
| `films/ai/ai-a4c964ec.mp4` | Git `.` blob `26c9b90bdf` (`packages/site_package/Resources/Private/Fixtures/Films/ai/ai-a4c964ec.mp4`) | 4871904 |
| `films/ai/ai-b63e068a.mp4` | Git `.` blob `22e520f5cf` (`packages/site_package/Resources/Private/Fixtures/Films/ai/ai-b63e068a.mp4`) | 4861935 |
| `films/astryx/astryx-4651ee68.mp4` | Git `.` blob `20167b8770` (`packages/site_package/Resources/Private/Fixtures/Films/astryx/astryx-4651ee68.mp4`) | 4548930 |
| `films/astryx/astryx-9bd9f023.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/astryx/astryx-9bd9f023.mp4` | 4412822 |
| `films/blog/blog-0e746159.mp4` | Git `.` blob `84b4962cb0` (`packages/site_package/Resources/Private/Fixtures/Films/blog/blog-0e746159.mp4`) | 3871154 |
| `films/blog/blog-632eeb54.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/blog/blog-632eeb54.mp4` | 3772899 |
| `films/capex-one/capex-one-538de2e7.mp4` | Git `.` blob `11f49a0c01` (`packages/site_package/Resources/Private/Fixtures/Films/capex-one/capex-one-538de2e7.mp4`) | 6532909 |
| `films/capex-one/capex-one-74cdc4eb.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/capex-one/capex-one-74cdc4eb.mp4` | 6589994 |
| `films/capex-one/capex-one-a2c681bf.mp4` | Git `.` blob `10855b0fe8` (`packages/site_package/Resources/Private/Fixtures/Films/capex-one/capex-one-a2c681bf.mp4`) | 6683209 |
| `films/content-types-content-editorial/content-types-content-editorial-775f1962.mp4` | Git `.` blob `0d60d3b8ae` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-content-editorial/content-types-content-editorial-775f1962.mp4`) | 2313630 |
| `films/content-types-content-editorial/content-types-content-editorial-7af1edd2.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-content-editorial/content-types-content-editorial-7af1edd2.mp4` | 2323719 |
| `films/content-types-data-dashboards/content-types-data-dashboards-ac19d117.mp4` | Git `.` blob `a494e108e4` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-data-dashboards/content-types-data-dashboards-ac19d117.mp4`) | 2271353 |
| `films/content-types-data-dashboards/content-types-data-dashboards-feeec800.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-data-dashboards/content-types-data-dashboards-feeec800.mp4` | 2247656 |
| `films/content-types-features-benefits/content-types-features-benefits-4d56b461.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-features-benefits/content-types-features-benefits-4d56b461.mp4` | 2095204 |
| `films/content-types-features-benefits/content-types-features-benefits-feece9d4.mp4` | Git `.` blob `79cc26576b` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-features-benefits/content-types-features-benefits-feece9d4.mp4`) | 2125319 |
| `films/content-types-footers-utility-areas/content-types-footers-utility-areas-a78dea21.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-footers-utility-areas/content-types-footers-utility-areas-a78dea21.mp4` | 2265513 |
| `films/content-types-footers-utility-areas/content-types-footers-utility-areas-f90c423b.mp4` | Git `.` blob `789fb73306` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-footers-utility-areas/content-types-footers-utility-areas-f90c423b.mp4`) | 2282820 |
| `films/content-types-hero-landing-intros/content-types-hero-landing-intros-d06212e3.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-hero-landing-intros/content-types-hero-landing-intros-d06212e3.mp4` | 2120740 |
| `films/content-types-hero-landing-intros/content-types-hero-landing-intros-e2eb59a5.mp4` | Git `.` blob `a36a66b385` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-hero-landing-intros/content-types-hero-landing-intros-e2eb59a5.mp4`) | 2143133 |
| `films/content-types-leads-conversion/content-types-leads-conversion-3f86e9e2.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-leads-conversion/content-types-leads-conversion-3f86e9e2.mp4` | 2477566 |
| `films/content-types-leads-conversion/content-types-leads-conversion-5be33100.mp4` | Git `.` blob `da266fc31f` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-leads-conversion/content-types-leads-conversion-5be33100.mp4`) | 2509615 |
| `films/content-types-navigation-wayfinding/content-types-navigation-wayfinding-4323de5a.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-navigation-wayfinding/content-types-navigation-wayfinding-4323de5a.mp4` | 2283740 |
| `films/content-types-navigation-wayfinding/content-types-navigation-wayfinding-9844252e.mp4` | Git `.` blob `56a8c7e30c` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-navigation-wayfinding/content-types-navigation-wayfinding-9844252e.mp4`) | 2371712 |
| `films/content-types-people-team/content-types-people-team-6631a87b.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-people-team/content-types-people-team-6631a87b.mp4` | 2121678 |
| `films/content-types-people-team/content-types-people-team-98abece6.mp4` | Git `.` blob `2510236782` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-people-team/content-types-people-team-98abece6.mp4`) | 2180981 |
| `films/content-types-plans-pricing/content-types-plans-pricing-1f918322.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-plans-pricing/content-types-plans-pricing-1f918322.mp4` | 2223058 |
| `films/content-types-plans-pricing/content-types-plans-pricing-a89f2cbe.mp4` | Git `.` blob `cf6e25ddd1` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-plans-pricing/content-types-plans-pricing-a89f2cbe.mp4`) | 2229904 |
| `films/content-types-trust-social-proof/content-types-trust-social-proof-820b9c0a.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types-trust-social-proof/content-types-trust-social-proof-820b9c0a.mp4` | 2279208 |
| `films/content-types-trust-social-proof/content-types-trust-social-proof-f4a199f2.mp4` | Git `.` blob `d661dc72c7` (`packages/site_package/Resources/Private/Fixtures/Films/content-types-trust-social-proof/content-types-trust-social-proof-f4a199f2.mp4`) | 2321355 |
| `films/content-types/content-types-56c61faa.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/content-types/content-types-56c61faa.mp4` | 3614376 |
| `films/content-types/content-types-572c28f6.mp4` | Git `.` blob `24eb3926c5` (`packages/site_package/Resources/Private/Fixtures/Films/content-types/content-types-572c28f6.mp4`) | 3685726 |
| `films/context-edit-records/context-edit-records-0448785a.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/context-edit-records/context-edit-records-0448785a.mp4` | 2616253 |
| `films/context-edit-records/context-edit-records-0d5a3076.mp4` | Git `.` blob `f89f27a0c4` (`packages/site_package/Resources/Private/Fixtures/Films/context-edit-records/context-edit-records-0d5a3076.mp4`) | 2673414 |
| `films/desiderio/desiderio-94bbad83.mp4` | Git `.` blob `630d7600a7` (`packages/site_package/Resources/Private/Fixtures/Films/desiderio/desiderio-94bbad83.mp4`) | 5110347 |
| `films/desiderio/desiderio-ad2c369e.mp4` | Git `.` blob `e0cf09cb35` (`packages/site_package/Resources/Private/Fixtures/Films/desiderio/desiderio-ad2c369e.mp4`) | 5082794 |
| `films/desiderio/desiderio-ea8d1590.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/desiderio/desiderio-ea8d1590.mp4` | 5047256 |
| `films/docx-editor/docx-editor-c668f6b1.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/docx-editor/docx-editor-c668f6b1.mp4` | 8401016 |
| `films/docx-editor/docx-editor-ff00a0f2.mp4` | Git `.` blob `222c13928a` (`packages/site_package/Resources/Private/Fixtures/Films/docx-editor/docx-editor-ff00a0f2.mp4`) | 8154748 |
| `films/easy-workspace/easy-workspace-2d0dde10.mp4` | Git `.` blob `a198b018fb` (`packages/site_package/Resources/Private/Fixtures/Films/easy-workspace/easy-workspace-2d0dde10.mp4`) | 4051823 |
| `films/easy-workspace/easy-workspace-58566c59.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/easy-workspace/easy-workspace-58566c59.mp4` | 3978056 |
| `films/features/features-3a79e645.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/features/features-3a79e645.mp4` | 5811767 |
| `films/features/features-7f3aa68b.mp4` | Git `.` blob `5dffdf2f02` (`packages/site_package/Resources/Private/Fixtures/Films/features/features-7f3aa68b.mp4`) | 5710935 |
| `films/features/features-aef3eb05.mp4` | Git `.` blob `dbcd9a6485` (`packages/site_package/Resources/Private/Fixtures/Films/features/features-aef3eb05.mp4`) | 5318993 |
| `films/how-we-earn/how-we-earn-3231bab9.mp4` | Git `.` blob `b03e094ed5` (`packages/site_package/Resources/Private/Fixtures/Films/how-we-earn/how-we-earn-3231bab9.mp4`) | 2987985 |
| `films/how-we-earn/how-we-earn-6c69bd03.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/how-we-earn/how-we-earn-6c69bd03.mp4` | 2876718 |
| `films/image-workbench/image-workbench-87e4964f.mp4` | Git `.` blob `ae82ce7926` (`packages/site_package/Resources/Private/Fixtures/Films/image-workbench/image-workbench-87e4964f.mp4`) | 3568790 |
| `films/image-workbench/image-workbench-ad4fe090.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/image-workbench/image-workbench-ad4fe090.mp4` | 3481490 |
| `films/innesto/innesto-1f8775de.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/innesto/innesto-1f8775de.mp4` | 4869507 |
| `films/innesto/innesto-4dee6880.mp4` | Git `.` blob `8abe470f64` (`packages/site_package/Resources/Private/Fixtures/Films/innesto/innesto-4dee6880.mp4`) | 4980507 |
| `films/jev/jev-4735106b.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/jev/jev-4735106b.mp4` | 4101300 |
| `films/jev/jev-cff37187.mp4` | Git `.` blob `56d8200c7d` (`packages/site_package/Resources/Private/Fixtures/Films/jev/jev-cff37187.mp4`) | 4153244 |
| `films/lab-overview/lab-overview-0b8a9894.mp4` | Git `.` blob `28174f065e` (`packages/site_package/Resources/Private/Fixtures/Films/lab-overview/lab-overview-0b8a9894.mp4`) | 5438791 |
| `films/lab-overview/lab-overview-a9e80bd2.mp4` | Git `.` blob `ba551e44a9` (`packages/site_package/Resources/Private/Fixtures/Films/lab-overview/lab-overview-a9e80bd2.mp4`) | 5544391 |
| `films/ledger/ledger-08d24274.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/ledger/ledger-08d24274.mp4` | 3313275 |
| `films/ledger/ledger-56f42f86.mp4` | Git `.` blob `e08c26995c` (`packages/site_package/Resources/Private/Fixtures/Films/ledger/ledger-56f42f86.mp4`) | 3457045 |
| `films/ledger/ledger-77fd3e4f.mp4` | Git `.` blob `1c5142f2af` (`packages/site_package/Resources/Private/Fixtures/Films/ledger/ledger-77fd3e4f.mp4`) | 3342815 |
| `films/llms-txt/llms-txt-0917654e.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/llms-txt/llms-txt-0917654e.mp4` | 4926822 |
| `films/llms-txt/llms-txt-6806a26e.mp4` | Git `.` blob `4bb6b16922` (`packages/site_package/Resources/Private/Fixtures/Films/llms-txt/llms-txt-6806a26e.mp4`) | 5053958 |
| `films/mcp-server/mcp-server-6f6d1e21.mp4` | Git `.` blob `2788aad8d3` (`packages/site_package/Resources/Private/Fixtures/Films/mcp-server/mcp-server-6f6d1e21.mp4`) | 3139777 |
| `films/mcp-server/mcp-server-c5682391.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/mcp-server/mcp-server-c5682391.mp4` | 3077443 |
| `films/medatlas/medatlas-3c1f6d91.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/medatlas/medatlas-3c1f6d91.mp4` | 5717037 |
| `films/medatlas/medatlas-578ad487.mp4` | Git `.` blob `43cb7347a1` (`packages/site_package/Resources/Private/Fixtures/Films/medatlas/medatlas-578ad487.mp4`) | 5784128 |
| `films/medatlas/medatlas-da23d7cf.mp4` | Git `.` blob `69db7c1f3f` (`packages/site_package/Resources/Private/Fixtures/Films/medatlas/medatlas-da23d7cf.mp4`) | 5704618 |
| `films/news/news-b3d48e1c.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/news/news-b3d48e1c.mp4` | 4236816 |
| `films/news/news-b87524e4.mp4` | Git `.` blob `8739f0ee83` (`packages/site_package/Resources/Private/Fixtures/Films/news/news-b87524e4.mp4`) | 4318357 |
| `films/nr-llm-manual/nr-llm-manual-9f3176c9.mp4` | Git `.` blob `b16f370556` (`packages/site_package/Resources/Private/Fixtures/Films/nr-llm-manual/nr-llm-manual-9f3176c9.mp4`) | 3767038 |
| `films/nr-llm-manual/nr-llm-manual-d0407a15.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/nr-llm-manual/nr-llm-manual-d0407a15.mp4` | 3667832 |
| `films/nr-vault/nr-vault-27cd4966.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/nr-vault/nr-vault-27cd4966.mp4` | 3914151 |
| `films/nr-vault/nr-vault-74d2768b.mp4` | Git `.` blob `f0626aae09` (`packages/site_package/Resources/Private/Fixtures/Films/nr-vault/nr-vault-74d2768b.mp4`) | 3998009 |
| `films/powermail/powermail-45fab222.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/powermail/powermail-45fab222.mp4` | 3371619 |
| `films/powermail/powermail-e33fe765.mp4` | Git `.` blob `88b72549e5` (`packages/site_package/Resources/Private/Fixtures/Films/powermail/powermail-e33fe765.mp4`) | 3432891 |
| `films/records-list/records-list-18780114.mp4` | Git `.` blob `7c4f1bb87d` (`packages/site_package/Resources/Private/Fixtures/Films/records-list/records-list-18780114.mp4`) | 4722757 |
| `films/records-list/records-list-5acea094.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/records-list/records-list-5acea094.mp4` | 4627243 |
| `films/redaktion/redaktion-302a9b79.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/redaktion/redaktion-302a9b79.mp4` | 11846829 |
| `films/redaktion/redaktion-b46ae316.mp4` | Git `.` blob `f2e367955f` (`packages/site_package/Resources/Private/Fixtures/Films/redaktion/redaktion-b46ae316.mp4`) | 3177725 |
| `films/redaktion/redaktion-e41dc9b3.mp4` | Git `.` blob `9331afd65c` (`packages/site_package/Resources/Private/Fixtures/Films/redaktion/redaktion-e41dc9b3.mp4`) | 7223338 |
| `films/sg-apicore/sg-apicore-4afd31a6.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/sg-apicore/sg-apicore-4afd31a6.mp4` | 3532429 |
| `films/sg-apicore/sg-apicore-c2b519eb.mp4` | Git `.` blob `63b88fd9c8` (`packages/site_package/Resources/Private/Fixtures/Films/sg-apicore/sg-apicore-c2b519eb.mp4`) | 3564681 |
| `films/skill-typo3-backend-rights/skill-typo3-backend-rights-4550b617.mp4` | Git `.` blob `bf9f698d2d` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-backend-rights/skill-typo3-backend-rights-4550b617.mp4`) | 2447059 |
| `films/skill-typo3-backend-rights/skill-typo3-backend-rights-8a399c15.mp4` | Git `.` blob `2759641bfa` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-backend-rights/skill-typo3-backend-rights-8a399c15.mp4`) | 2425850 |
| `films/skill-typo3-content-blocks/skill-typo3-content-blocks-cdbc0e74.mp4` | Git `.` blob `bde9e36102` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-content-blocks/skill-typo3-content-blocks-cdbc0e74.mp4`) | 2524812 |
| `films/skill-typo3-content-blocks/skill-typo3-content-blocks-ded859af.mp4` | Git `.` blob `852cb97069` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-content-blocks/skill-typo3-content-blocks-ded859af.mp4`) | 2586947 |
| `films/skill-typo3-records-list-types/skill-typo3-records-list-types-1f79de3c.mp4` | Git `.` blob `0251a1925c` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-records-list-types/skill-typo3-records-list-types-1f79de3c.mp4`) | 2473200 |
| `films/skill-typo3-records-list-types/skill-typo3-records-list-types-68943eba.mp4` | Git `.` blob `93bada9be5` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-records-list-types/skill-typo3-records-list-types-68943eba.mp4`) | 2576549 |
| `films/skill-typo3-rector/skill-typo3-rector-3640c531.mp4` | Git `.` blob `d3f4474ba7` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-rector/skill-typo3-rector-3640c531.mp4`) | 2730638 |
| `films/skill-typo3-rector/skill-typo3-rector-f1330c6d.mp4` | Git `.` blob `090b78c98e` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-rector/skill-typo3-rector-f1330c6d.mp4`) | 2892180 |
| `films/skill-typo3-shadcn-content-elements/skill-typo3-shadcn-content-elements-2830556b.mp4` | Git `.` blob `79fedb7825` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-shadcn-content-elements/skill-typo3-shadcn-content-elements-2830556b.mp4`) | 2482511 |
| `films/skill-typo3-shadcn-content-elements/skill-typo3-shadcn-content-elements-e8cecaa7.mp4` | Git `.` blob `a6de6d5f16` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-shadcn-content-elements/skill-typo3-shadcn-content-elements-e8cecaa7.mp4`) | 2446159 |
| `films/skill-typo3-structured-data/skill-typo3-structured-data-c05a847e.mp4` | Git `.` blob `e302e54048` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-structured-data/skill-typo3-structured-data-c05a847e.mp4`) | 2402350 |
| `films/skill-typo3-structured-data/skill-typo3-structured-data-c5075413.mp4` | Git `.` blob `f70f9861c1` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-structured-data/skill-typo3-structured-data-c5075413.mp4`) | 2462774 |
| `films/skill-typo3-upgrade-run/skill-typo3-upgrade-run-31987950.mp4` | Git `.` blob `727cbbceeb` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-upgrade-run/skill-typo3-upgrade-run-31987950.mp4`) | 2655926 |
| `films/skill-typo3-upgrade-run/skill-typo3-upgrade-run-3ac7bb52.mp4` | Git `.` blob `329a0b84b3` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-upgrade-run/skill-typo3-upgrade-run-3ac7bb52.mp4`) | 2672146 |
| `films/skill-typo3-upgrade-run/skill-typo3-upgrade-run-a33ba072.mp4` | Git `.` blob `5f0539e11e` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-upgrade-run/skill-typo3-upgrade-run-a33ba072.mp4`) | 2581839 |
| `films/skill-typo3-visual-editor/skill-typo3-visual-editor-18c41f19.mp4` | Git `.` blob `01b914f61c` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-visual-editor/skill-typo3-visual-editor-18c41f19.mp4`) | 2494117 |
| `films/skill-typo3-visual-editor/skill-typo3-visual-editor-ff219af1.mp4` | Git `.` blob `5780526036` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-visual-editor/skill-typo3-visual-editor-ff219af1.mp4`) | 2429240 |
| `films/skill-typo3-wcag22-aa-agentic/skill-typo3-wcag22-aa-agentic-5b199178.mp4` | Git `.` blob `915c19c4d9` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-wcag22-aa-agentic/skill-typo3-wcag22-aa-agentic-5b199178.mp4`) | 2764010 |
| `films/skill-typo3-wcag22-aa-agentic/skill-typo3-wcag22-aa-agentic-b5e7c7a1.mp4` | Git `.` blob `7979ffc3e2` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-wcag22-aa-agentic/skill-typo3-wcag22-aa-agentic-b5e7c7a1.mp4`) | 2772230 |
| `films/skill-typo3-wcag22-aa-agentic/skill-typo3-wcag22-aa-agentic-f115e99b.mp4` | Git `.` blob `1f23f2752c` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-wcag22-aa-agentic/skill-typo3-wcag22-aa-agentic-f115e99b.mp4`) | 2846163 |
| `films/skill-typo3-webmcp/skill-typo3-webmcp-9daddd02.mp4` | Git `.` blob `f0e7db5058` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-webmcp/skill-typo3-webmcp-9daddd02.mp4`) | 2352664 |
| `films/skill-typo3-webmcp/skill-typo3-webmcp-c81335de.mp4` | Git `.` blob `4d79453766` (`packages/site_package/Resources/Private/Fixtures/Films/skill-typo3-webmcp/skill-typo3-webmcp-c81335de.mp4`) | 2215798 |
| `films/skillflow/skillflow-13bb05f1.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skillflow/skillflow-13bb05f1.mp4` | 2930166 |
| `films/skillflow/skillflow-9b944b64.mp4` | Git `.` blob `04ff1978f3` (`packages/site_package/Resources/Private/Fixtures/Films/skillflow/skillflow-9b944b64.mp4`) | 3020523 |
| `films/skills-accessibility/skills-accessibility-c67f50af.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-accessibility/skills-accessibility-c67f50af.mp4` | 3786727 |
| `films/skills-code-migration/skills-code-migration-a0969777.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-code-migration/skills-code-migration-a0969777.mp4` | 4457964 |
| `films/skills-content-modelling/skills-content-modelling-290cec5e.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-content-modelling/skills-content-modelling-290cec5e.mp4` | 4632449 |
| `films/skills-design-system/skills-design-system-2c46c824.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-design-system/skills-design-system-2c46c824.mp4` | 4592920 |
| `films/skills-editor-experience/skills-editor-experience-ded3856a.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-editor-experience/skills-editor-experience-ded3856a.mp4` | 4374074 |
| `films/skills-proven-site-upgrade/skills-proven-site-upgrade-87e43567.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-proven-site-upgrade/skills-proven-site-upgrade-87e43567.mp4` | 4226260 |
| `films/skills-release-open-source/skills-release-open-source-af45b01d.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-release-open-source/skills-release-open-source-af45b01d.mp4` | 4264702 |
| `films/skills-search-seo-agents/skills-search-seo-agents-6f1f2778.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-search-seo-agents/skills-search-seo-agents-6f1f2778.mp4` | 4710219 |
| `films/skills-security-operations/skills-security-operations-1574b799.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-security-operations/skills-security-operations-1574b799.mp4` | 4518874 |
| `films/skills-testing-quality/skills-testing-quality-70a8b322.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-testing-quality/skills-testing-quality-70a8b322.mp4` | 3939658 |
| `films/skills-upgrade-planning/skills-upgrade-planning-5ea43bcf.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-upgrade-planning/skills-upgrade-planning-5ea43bcf.mp4` | 4254032 |
| `films/skills-v14-development/skills-v14-development-dbc8c6ac.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skills-v14-development/skills-v14-development-dbc8c6ac.mp4` | 3971367 |
| `films/skillspector/skillspector-155b5541.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/skillspector/skillspector-155b5541.mp4` | 2906690 |
| `films/skillspector/skillspector-6c0be631.mp4` | Git `.` blob `c19a661114` (`packages/site_package/Resources/Private/Fixtures/Films/skillspector/skillspector-6c0be631.mp4`) | 2976361 |
| `films/solr/solr-db1e393b.mp4` | Git `.` blob `4d4d42242c` (`packages/site_package/Resources/Private/Fixtures/Films/solr/solr-db1e393b.mp4`) | 2755071 |
| `films/solr/solr-f7dd1e7f.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/solr/solr-f7dd1e7f.mp4` | 2711077 |
| `films/t3-ops/t3-ops-bf65c37a.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/t3-ops/t3-ops-bf65c37a.mp4` | 3648651 |
| `films/t3-ops/t3-ops-e27ae329.mp4` | Git `.` blob `ff5d7c8b0b` (`packages/site_package/Resources/Private/Fixtures/Films/t3-ops/t3-ops-e27ae329.mp4`) | 3796442 |
| `films/themes/themes-24d5042d.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/themes/themes-24d5042d.mp4` | 4175983 |
| `films/themes/themes-d4b76b30.mp4` | Git `.` blob `0e7142df6b` (`packages/site_package/Resources/Private/Fixtures/Films/themes/themes-d4b76b30.mp4`) | 4273072 |
| `films/typo3-abilities/typo3-abilities-655f9a40.mp4` | Git `.` blob `0896127961` (`packages/site_package/Resources/Private/Fixtures/Films/typo3-abilities/typo3-abilities-655f9a40.mp4`) | 3121927 |
| `films/typo3-abilities/typo3-abilities-f5f5fdb4.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/typo3-abilities/typo3-abilities-f5f5fdb4.mp4` | 3064111 |
| `films/typo3-v14-strategy/typo3-v14-strategy-29bffd67.mp4` | Git `.` blob `37b4a509ad` (`packages/site_package/Resources/Private/Fixtures/Films/typo3-v14-strategy/typo3-v14-strategy-29bffd67.mp4`) | 3230166 |
| `films/typo3-v14-strategy/typo3-v14-strategy-2f12e85c.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/typo3-v14-strategy/typo3-v14-strategy-2f12e85c.mp4` | 3107900 |
| `films/usability-slogans-long/usability-slogans-long-fc4752ab.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/usability-slogans/long/usability-slogans-long-fc4752ab.mp4` | 14072343 |
| `films/usability-slogans/usability-slogans-8165b8da.mp4` | Git `.` blob `8ed2a6a30f` (`packages/site_package/Resources/Private/Fixtures/Films/usability-slogans/short/usability-slogans-8165b8da.mp4`) | 3109397 |
| `films/usability-slogans/usability-slogans-long-fc4752ab.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/usability-slogans/long/usability-slogans-long-fc4752ab.mp4` | 14072343 |
| `films/visual-editor/visual-editor-237cb15b.mp4` | Git `.` blob `ad118a91bf` (`packages/site_package/Resources/Private/Fixtures/Films/visual-editor/visual-editor-237cb15b.mp4`) | 4671648 |
| `films/visual-editor/visual-editor-23d98eff.mp4` | Git `.` blob `2752fc04a0` (`packages/site_package/Resources/Private/Fixtures/Films/visual-editor/visual-editor-23d98eff.mp4`) | 4677894 |
| `films/visual-editor/visual-editor-67b54c24.mp4` | Git `.` blob `a6a57b9ebc` (`packages/site_package/Resources/Private/Fixtures/Films/visual-editor/visual-editor-67b54c24.mp4`) | 4406335 |
| `films/visual-editor/visual-editor-da5d0874.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/visual-editor/visual-editor-da5d0874.mp4` | 4712059 |
| `films/workos/workos-ed420c4d.mp4` | Git `.` blob `9acc69eddc` (`packages/site_package/Resources/Private/Fixtures/Films/workos/workos-ed420c4d.mp4`) | 2965103 |
| `films/workos/workos-f8d3e99e.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/workos/workos-f8d3e99e.mp4` | 2873637 |
| `films/x402/x402-6f10786a.mp4` | Git `.` blob `ad8685e5b9` (`packages/site_package/Resources/Private/Fixtures/Films/x402/x402-6f10786a.mp4`) | 4053536 |
| `films/x402/x402-9008a87a.mp4` | `packages/site_package/Resources/Private/Fixtures/Films/x402/x402-9008a87a.mp4` | 3988880 |
| `webcon-templates/overview/templates-film-920eb965.mp4` | `packages/webcon_templates/Resources/Private/Fixtures/Overview/film/templates-film-920eb965.mp4` | 12837426 |
| `webcon-templates/overview/templates-film-ff0ab3ce.mp4` | Git `packages/webcon_templates` blob `11712aa6ea` (`Resources/Private/Fixtures/Overview/film/templates-film-ff0ab3ce.mp4`) | 12727289 |


## Addendum, planning thread (Fable 5.2), 2026-12-04: the two design fixes of Part 3 are built

Both are in `packages/site_package/Build/Film/film.html`, `builders.shot`, and reach every film at its next
render. No narration, timing or caption changes.

1. **No flash to white.** A veil in the stage colour covers the screenshot while its frame arrives, lifts
   within about a second, and returns in the last 0.7 s of the shot. Dark screenshots hardly change.
   Measured on `agentic-skills` (re-rendered as `139ac53f`, picture only, audio hash identical, 2204 frames):
   the largest change of mean brightness within 0.1 s fell from 49 to 20 (scale 0–255), and changes of 20 or
   more from 14 to 0.
2. **The label of wide shots steps aside and leaves.** It takes the lower corner away from the shot's focus
   box (a clip's camera moves, so a clip keeps the left) and leaves after it has been read (40 % of the shot,
   at least 2.4 s, at most 4.2 s; a shot under 3.6 s keeps it). Checked on a two-shot draft
   (`--spec`, stills at six times): right corner for a shot that looks left, left corner for one that looks
   right, gone in both before the second half.

`agentic-skills` is seeded with the new picture (dry run 1 change, run, dry run 0 changes) and plays with its
four caption tracks. The other films that the audit lists (11 with hard cuts, 8 with a covered label) get the
fixes when they are re-rendered. That needs their footage captured again, because the footage cache was lost
with everything else outside Git; it is not started.
