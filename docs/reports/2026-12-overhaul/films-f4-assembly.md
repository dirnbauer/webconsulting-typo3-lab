# Films F4: six skill films assembled as silent picture cuts

Written 2026-12-05 by the assembly worker F4 (Claude Code, Opus 5.5), from the runs of F2
(`films-f2-skill-runs.md`, round 2 and its final tables in 9.7) and in the design of 2026-12-05 (plan section 6,
including "What a person would look at", `126bad84`). Nothing was committed, pushed, seeded, voiced or paid for;
nothing was captured from the lab; `film.html`, `lib/design.mjs`, `lib/sound.mjs` and `render-films.mjs` were not
changed.

| Film | Length (est.) | Beats built | Pending | Checks | Page or application beats | Weakest beat |
|---|---|---|---|---|---|---|
| `skills-code-migration` | 54.4 s | 4 + opening + close | none (but see "needs a new capture") | all pass | **none**: the run has no page | 5, two plain lists |
| `skills-v14-development` | 52.0 s | 4 + opening + close | none | all pass | opening, 4, 5 | 3, a markdown table in a terminal |
| `skills-testing-quality` | 50.8 s | 4 + opening + close | none | all pass | opening, 2, 3 | 2, its green report (one row) |
| `skills-release-open-source` | 47.6 s | 4 + opening + close | none | all pass | opening, 3, 5 | 5, the checklist at 24.5 px |
| `skills-upgrade-planning` | 54.8 s | 4 + opening + close | none | all pass | opening, 2 (page), 3, 4 | 3, the home page looks like the opening |
| `skills-proven-site-upgrade` | 50.4 s | 4 + opening + close | none | all pass | opening, 3, 5 | 5, the footer pair |

Lengths are estimates (2.3 words a second): no take exists. `checks.json` of every film has no failing check and
no estimate warning; `--list`/`checks.json` say "0/6 lines with takes".

Where things are, per film `<id>`:

- specification: `packages/site_package/Build/Film/films/remake/<id>.mjs` (registered in `films/remake/index.mjs`)
- silent cut: `packages/site_package/Build/Film/reviews/<id>/<id>-silent.mp4`
- stills and contact sheet: `packages/site_package/Build/Film/reviews/<id>/stills/`, `…/contact-sheet.png`, `…/checks.json`
- English captions (from the voice lines, estimated times): `packages/site_package/Build/Film/reviews/<id>/<id>-silent.en.vtt`
  (`footage/_tools/preview-captions.mjs`); German, Chinese and Hungarian come later
- footage: `packages/site_package/Build/Film/footage/<id>/`, new material listed in `manifest.json` under `"f4"`

## How the films were built

- **Terminal lines** are loaded from the evidence, not typed: every line was taken by a line picker from the
  stored transcript, and `footage/_tools/verify-film-lines.mjs --film=<id>` checks each one against the file named
  in `terminal.source`, character for character and in order: **301 lines, 0 problems** across the six films
  (68 + 55 + 36 + 47 + 36 + 59), after the transcript audit of round 2 below. Where a terminal shows several commands of one run that F2
  stored as separate files, F4 made a plain `cat` of those files (listed in each spec's header and manifest); no
  line was edited, gaps are whole `…` lines. Commands are set quietly at 24 px by the other worker's change to
  `film.html` (present when I rendered); results at 30 px or more.
- **Pictures** state `crop` and `textPx` measured with `measure-text.mjs` on one line of the text the voice points
  at (the rectangle is in each spec's comment). Where the stored picture could not reach 24 px, the source was
  rendered again at a larger size (F2's answer pages at 2.5 device px with `footage/_tools/capture-hd.mjs`, two
  pages in a narrower or wider window with `footage/skills-upgrade-planning/capture/page-narrow.mjs`); no bitmap is
  shown above 1:1.
- **New captures**, allowed by the planning thread's addition, point 4:
  - the v14 scratch site was rebuilt once from `~/projects/film-runs/skills-v14-development/clean` with its fixed
    `.ddev` (`run.sh`: install 50 s, login and Camino 200, TYPO3 14.3.12; transcript `clean/rebuild-f4.txt`),
    captured at 3 and 4 device px, then removed with `ddev delete -Oy` (no volumes left); the clean folder is back
    at `8935f09` with nothing added;
  - on that site the four Playwright tests of the testing film ran again with the HTML reporter (4 passed, 7.5 s),
    and the bug test once with `page-filter.js` at master (1 failed: Expected "elements", Received "") and once with
    the fix (1 passed, 3.1 s): `footage/skills-testing-quality/raw/f4/`. These are real reruns of F2's tests, not
    F2's runs; F2's terminal transcripts (3.7 s, 8.8 s) are not shown, and no line says a duration;
  - the Powermail Studio manual as render-guides wrote it in the run's clone (`Documentation-GENERATED-temp`,
    copied unchanged) opened offline at 3 device px; the clone's `guides.xml` copied as evidence;
  - the before/after home pages of both upgrade runs copied from the runs' own harness captures
    (`~/projects/film-upgrade-demo/.typo3-update/…` and `~/projects/film-upgrade-proof/.typo3-update/decisions/evidence/`,
    read only).

## Readable text, picture by picture

Frame px = `textPx` × scale (scale from `lib/design.mjs` `coverGeometry`, the same the render uses). Limit 24 px.
Terminals: 30 px or more for results, as the render measured (no `text-size` failure).

| Film | Picture | Text the voice points at | source px | scale | frame px |
|---|---|---|---|---|---|
| code-migration | opening, `png-hd/b2-rector.png` | "[OK] Rector is done!" | 48 | 0.893 | 42.9 |
| v14-development | opening, `shots-hd/narrow-module-filtered.png` | heading "Recent pages" | 85 | 0.436 | 37.1 |
| v14-development | 4, `narrow-module.png`, `narrow-module-filtered.png` | a table row | 38 | 0.818 | 31.1 |
| v14-development | 5, `shots-hd/camino.png` | "Walk the Camino de Compostela" | 91 | 0.400 | 36.4 |
| testing-quality | opening, `shots-hd/module-kept.png` | heading "Recent pages" | 67 | 0.694 | 46.5 |
| testing-quality | 2, `report-red-test.png` | `Expected: "elements"`, `Received: ""` | 36 | 0.799 | 28.8 |
| testing-quality | 2, `report-green.png` | the passing test's row | 46 | 0.588 | 27.1 |
| testing-quality | 3, `report-journeys.png` | the four test titles | 46 | 0.588 | 27.1 |
| release-open-source | opening, `docs-configuration.png` | heading "Site settings" | 98 | 0.444 | 43.6 |
| release-open-source | 3, `docs-index.png` | "Version: 0.1.0" and the other fields | 40 | 0.667 | 26.7 |
| release-open-source | 5, `png-hd/b5-supply-chain.png` | a checklist row | 42 | 0.584 | **24.5** |
| upgrade-planning | opening, `shots/home-desktop-13.4.40.png` | hero headline | 38 | 1.000 | 38.0 |
| upgrade-planning | 2, `png-hd/b2-estimate-2300.png` (two crops) | a table row; "2.5–9 h" | 42 | 0.653 / 0.779 | 27.4 / 32.7 |
| upgrade-planning | 3, `shots/home-desktop-14.3.12.png` | hero headline | 41 | 0.986 | 40.4 |
| upgrade-planning | 4, `png-hd/b4-rollback-1000.png` | a row of the six attempts | 49 | 0.576 | 28.2 |
| proven-site-upgrade | opening, `shots/home-desktop-14.3.12.png` | "Deliver business value, upgraded with proof" | 28 | 1.000 | 28.0 |
| proven-site-upgrade | 3, `shots/home-desktop-13.4.40.png` | hero headline | 38 | 1.000 | 38.0 |
| proven-site-upgrade | 5, the footer before and after | none: the taller band and the reversed icons | visual | 0.991 | – |

## Per film

### `skills-code-migration` (54.4 s)

| Beat | Ask | Pictures | Evidence |
|---|---|---|---|
| opening | – | Rector's answer page (F2's build.py page, at 2.5 device px), left panel | `png-hd/b2-rector.png` |
| 2 | Fix the deprecated PHP calls in Classes. | the first dry run's diff of `ext_localconf.php`; the passes until `[OK] Rector is done!` (highlight) | `raw/02`, `raw/02-06-rector-passes.txt` |
| 3 | Rector left YAML and TypoScript alone. | femanager's TypoScript diff (`external = 1` → `URI:`); Fractor's passes until `[OK] Fractor is done!` (highlight) | `raw/13`, `raw/10-12c-fractor-passes.txt` |
| 4 | Make this extension work with TYPO3 14. | scanner 6 strong, 2 weak → 1 strong; PHPStan 14 errors → No errors (both re-run, round 2); Composer: powermail has no v14 release (highlight) | `raw/f4/31-35-33-34-rerun.txt`, `raw/38` |
| 5 | Apply this change to all our extensions. | the inventory of the extensions with plugins; the four commits, 2 files each (both re-run, round 2) | `raw/f4/20-batch-inventory-rerun.txt`, `raw/f4/23-batch-log-rerun.txt` |

**Pending: the design's page rule.** The run had no page and no application: Rector, Fractor, the scanner, PHPStan,
Composer and Git all ran on the command line in a scratch clone, and TYPO3 14 cannot be installed with
powermail_cond (powermail has no public v14 release). So the opening is the run's answer page (a picture of
terminal output and a diff, i.e. code), and all four beats are terminals: the film breaks "the opening picture is a
page or an application", "at least two beats show a page or an application" and "no more than two terminal beats
in a row". **Needs a new capture**, one of:
1. the Extension Scanner in a TYPO3 14.3 backend (Maintenance › Upgrade › Scan Extension Files) on the extension
   before and after, 24 px or more: needs an extension that installs on 14.3 (powermail_cond does not); or
2. a code-review page of the four batch commits as a reviewer sees it (a Gitea/GitLab-style "files changed" view
   in a local scratch forge), which is still code but an application; or
3. the planning thread accepts this film as the one terminal film and changes the opening rule for it.

Ask 3 was shortened from "Rector left every YAML and TypoScript file alone." (49 characters, the builder refuses
more than 43). **Weakest beat: 5**: two plain lists (file names with counts, commit subjects with stats); true,
but it says nothing without the voice. A Git log as a graph or a review page would carry it.

### `skills-v14-development` (52.0 s)

| Beat | Ask | Pictures | Evidence |
|---|---|---|---|
| opening | – | the TYPO3 14.3.12 backend with Content › Recent pages, filtered to "elements" | `shots-hd/narrow-module-filtered.png` |
| 2 | Write a backend controller. | the controller (constructor and query); the greps of the installed 14.3.12 source (highlight on `createNamedParameter`) | `raw/code/RecentPagesController.php`, `raw/f4/51-api-lookup-rerun.txt` |
| 3 | Which TypoScript key sets the page title? | the local lookup: TYPO3 14, docs 14.3, `toplevelobjects/config.md`, `### pageTitle`, stdWrap (highlight) | `raw/f4/57-lookup-page-title-rerun.txt` |
| 4 | Make this module's list a Web Component. | the module with ten rows, then six after typing "elements" | `shots-hd/narrow-module*.png` |
| 5 | Start a TYPO3 14 for this. | Camino on the new instance; `ddev start -y`, `ddev install-v14`, login and Camino 200, 14.3.12 (highlight; F4's re-run with the exact commands) | `shots-hd/camino.png`, `raw/f4/60-ddev-rerun.txt` |

The module pictures are from F4's rebuild (the extension's master, which is the code of this film's run; the
unfiltered picture was taken with the filter cleared). Ask 4 was shortened from "Build this module's list as a
Web Component." (44 characters). **Weakest beat: 3**: the answer is a markdown table (`| Type | stdWrap |`) in a
terminal; correct and readable, but it looks like source, not like an answer. The lookup has no other output.

### `skills-testing-quality` (50.8 s)

| Beat | Ask | Pictures | Evidence |
|---|---|---|---|
| opening | – | the fixed module: the editor came back and the filter still says "elements" | `shots-hd/module-kept.png` |
| 2 | The filter forgets its value on return. | Playwright's report of the failing test (highlight on Expected/Received); the fix (diff); the report green | `shots-hd/report-red-test.png`, `raw/61-fix.diff`, `shots-hd/report-green.png` |
| 3 | Test the editor's journey. | Playwright's report: the four journeys passed | `shots-hd/report-journeys.png` |
| 4 | Is this extension ready for TER? | the seven scores and 74/100 (highlight; re-run) | `raw/f4/76-conformance-rerun.txt` |
| 5 | Simplify this class. | the diff (three nested `Cast::map` chains replaced); 131 tests, 459 assertions before and after (highlight; re-run) | `raw/73`, `raw/f4/72-74-unit-rerun.txt` |

The reports and the module picture come from F4's reruns (see above); the conformance score, the diff and the
unit runs are F2's. Ask 2 was shortened from "The filter forgets its value when I come back." (46 characters).
**Weakest beat: 2, its third picture**: the green report is one row on a mostly empty page; it holds only about
1.2 s. A crop on the row alone would be larger but would fall under the band's fill (the page around it is empty).

### `skills-release-open-source` (47.6 s)

All material is the run's scratch clone (`~/projects/film-runs/skills-release-open-source/webcon_forms` at
`fb41540`) and the Core clone; nothing from the lab and nothing from the real package.

| Beat | Ask | Pictures | Evidence |
|---|---|---|---|
| opening | – | the rendered manual, "Site settings" | `shots-hd/docs-configuration.png` |
| 2 | Prepare the first public release. | version 0.1.0 in `composer.json` and CHANGELOG, `de.messages.xlf: 12 English unit ids without German` (re-run); `composer install` from Packagist fails on `in2code/powermail ^14.3` (highlight) | `raw/f4/03-release-triage-rerun.txt`, `raw/02` |
| 3 | Write the documentation. | the manual's start page (key, package, version 0.1.0, licence); `guides.xml`; validation 4 RST files, 0 warnings, "Documentation rendered successfully!" (highlight; re-run) | `shots-hd/docs-index.png`, `raw/f4/guides.xml`, `raw/f4/12-render-rerun.txt` |
| 4 | I found a bug in the Core. | the test without the fix (FAILURES, 2) and with it (OK, 11 tests); the patch: subject, Releases, Change-Id (highlight), the removed matcher entry | `raw/40-41-…`, `raw/0001-*.patch` |
| 5 | Is our build safe? | the checklist page, Control/Before/After (highlight on "Actions pinned to a full SHA"); the seven pinned actions, 13 of 13 (re-run) | `png-hd/b5-supply-chain.png`, `raw/f4/24-pinned-rerun.txt` |

The patch's `Resolves: #<forge issue, not filed>` is shown as the file has it (the issue was drafted, not
filed). **Weakest beat: 5**: the checklist page is F2's evidence page, not an application, and at 24.5 px it is at
the limit; its status column ("done"/"open") is outside the crop to keep that size. The voice's "quality gates"
has no picture of its own (the CI workflow file `raw/files/ci.yml` could follow as a third picture).

### `skills-upgrade-planning` (54.8 s)

| Beat | Ask | Pictures | Evidence |
|---|---|---|---|
| opening | – | the site to upgrade, its home page on 13.4.40 (Baseline A of the run) | `shots/home-desktop-13.4.40.png` |
| 2 | How long will the upgrade to 14 take? | the estimate in two crops: extensions and versions, then category, risk, hours and "2.5–9 h" (highlight) | `png-hd/b2-estimate-2300.png` (F2's page over `raw/04`) |
| 3 | Move the project to the new LTS. | the home page on 14.3.12; the site set commit (`git show 5da04ee`); the runner's log of attempt 6: Composer, the schema (17, 2, 329; highlight), "No wizards available", "checks passed after 29 s" | `shots/home-desktop-14.3.12.png`, `raw/f4/16-site-set-git.txt`, `raw/17` |
| 4 | Run the next migration step. | the six attempts (five rolled back in 31 to 42 s, the sixth passed in 29 s; row 4 says "frontend 500"); attempt 4's rollback: `git reset --hard`, the snapshot restored in 7 s, "rolled back after 41 s" (highlight) | `png-hd/b4-rollback-1000.png`, `raw/14` |
| 5 | Where did this run stop? | `t3u graph-status` (1 passed, 64 pending, 7 ready; highlight) and `git log` of the project, both re-run read-only | `raw/f4/20-graph-status-rerun.txt` |

The estimate script prints 150-character lines; as a terminal they wrap into an unreadable table, so the beat
shows F2's page of the same lines, rendered wide, in two crops. That page carries a glitch F2 noted (the
`terminal()` helper pulls `exit=0` onto the Total row; it shows as "ex" at the far right): outside both crops.
**Weakest beat: 3**: its first picture, the home page on 14.3.12, looks the same as the opening on 13.4.40, which
is the point (the site did not change) but says nothing without the voice; a backend picture of 14.3 would say
more, and the demo site is gone (its folder and DDEV snapshots remain).

### `skills-proven-site-upgrade` (50.4 s)

| Beat | Ask | Pictures | Evidence |
|---|---|---|---|
| opening | – | the upgraded site on 14.3.12: "Deliver business value, upgraded with proof" | `shots/home-desktop-14.3.12.png` |
| 2 | Start the discovery for our site update. | the node's preflight evidence: runtime 13.4.40, 87 files, `/da/` and the sitemap 404 (its composed database line left out); node intake closed as pass (highlight), seven nodes ready | `raw/proof/09a`, `raw/proof/09` |
| 3 | Capture the site before we touch it. | the home page on 13.4.40 in Baseline A; pass A and pass B 360 screenshots, determinism proven, Baseline A-original sealed, 961 files (highlight) | `shots/home-desktop-13.4.40.png`, `raw/proof/06-07-…` |
| 4 | Update this project to 14.3 in DDEV. | iteration 1 rolled back (snapshot restored in 8 s, 25 s in all); iteration 2: `extension:setup` fails, `Unknown column 'user_settings'`; the frontend 500; iteration 3, the site set: every check 200 (highlight) | `raw/proof/20-loop140.txt` |
| 5 | Is it done? | the footer before and after; the harness's verdict: 0/360 identical, 360 declared, loop gate green (highlight) | `shots/home-desktop-*.png`, `raw/proof/30` |

The obstacles are shown where the lines mention them (beat 4: the rollback, the `extension:setup` crash on a 13.4
database, the 500) and nowhere else. **Weakest beat: 5**: the footer pair is dark and small; the 40 px taller band
and the reversed icons are visible only when the two pictures dissolve into each other, and the voice does not
name them. Better: the harness's own pixel-diff pictures (`~/projects/film-upgrade-proof/.typo3-update/captures/diff/`,
not yet looked at) or the footer captured again closer from the proof site (its DDEV snapshots remain).

## Checks and warnings

- Every check of the design passes for all six films: no `answer-height`, `answer-fit`, `text-size`, `label`,
  `title-lines`, `title-caption`, `close-width`, `close-length`, `max-seconds` or `tail` problem, and no estimate
  warning. On the way the render caught, and I fixed: two highlights in one beat (code migration), four window
  titles that ran into the ask chip (shortened).
- Warnings that exist only because no take exists: none were written; lengths are estimates (2.3 words a second).
- The proof film passes its own close line: "It never refreshes the baseline to make a difference disappear. Open
  source: clone the skills."; the close starts at its sentence boundary.

## What I saw in the stills and changed

- v14: the opening crop caught half the backend header, and the module table's date column was cut at the band's
  edge: recaptured in a narrower window (1100 CSS px at 4 device px), the opening shows the whole backend.
- v14, beat 4: the crop's surroundings showed a cut "…emo" of the page tree: crop made band-shaped. Camino's
  navigation was cut at the right: crop widened.
- testing: the opening's full backend was small: cropped to the module (then widened, the input was clipped); the failing test's title was cut at the
  right edge: crop starts below it; the highlight sat on the Locator line: moved to Expected/Received.
- release: a `guides.xml` grep (one line, "1") said nothing: replaced by the run's `guides.xml` itself; the
  checklist page's heading was cut at the left: crop moved.
- planning: the estimate wrapped as a terminal: page in two crops; the first render of that page was so short
  that the band forced a larger scale and cut both crops (re-rendered 900 CSS px tall); the push-in (3 %) clipped
  the first and last rows of the six-attempt table: margins added.
- v14, beat 4 (second look): the crop cut the heading "Recent pages" at its top: the crop starts below it.
- Not changed: dissolve stills (`05-…` of code migration) show two pictures over each other; that is the midpoint
  of a dissolve, not a picture fault.

## Round 2: transcripts checked against what ran, and the current pipeline

Asked by the planning thread after F3 found rewritten transcripts. Every command my films show was compared with
how it was recorded. F2 used three recorders that print exactly what they run (`rec.sh`, `recp.sh` for the
upgrade projects, `step.sh` for loop 140; `step.sh` also drops blank lines and download noise), one runner that
prints its own notes (`scripts/rung14.sh` of the planning run: its `$ curl …` lines ran `curl -sk -o /tmp/…`, its
quotes are dropped, its output is filtered), and for the rest transcripts written by hand. F4's re-runs use
`footage/skills-code-migration/capture/rec-f4.sh`, which prints the exact string it runs; all re-runs are
read-only on stored material (git archives of the recorded commits under `~/projects/film-runs/…`, the stored
TYPO3 14.3.12 source, the demo and proof folders), except the v14 scratch project, started once more and deleted.

| Film | Found | Done |
|---|---|---|
| code-migration | the scanner's output paths shortened (`powermail_cond-197bead/…` for `~/projects/film-runs/…/powermail_cond-197bead/…`) and its command not runnable from the folder it names; the inventory's command ended in `(non-zero only)`; PHPStan's "12 errors" not reproducible | scanner and PHPStan re-run (6 strong, 2 weak → 1 strong, as before; PHPStan 14 errors on the state after Rector and Fractor, `f20e356` → No errors); inventory re-run on `fe94513` with `| grep -v ':0$'`; the batch commits from `git log`. Rector, Fractor and Composer transcripts (plain commands, outputs consistent with the repositories) kept; the shown diffs equal `git diff` of the recorded commits |
| v14-development | `scripts/lookup.sh "page title"` cannot have run as shown (from the skill folder it detects "main"); `run.sh` printed `$ ddev start` but ran `ddev start -y | grep … | tail` and curl with `-k` | lookup re-run by its real path from the extension (output identical); the five greps re-run on the stored 14.3.12 source (identical); DDEV start, install, curls and version re-run with the exact commands on the clean project (deleted afterwards) |
| testing-quality | conformance shown as `scripts/check-conformance.sh .` with its colours stripped; the unit runs' commands carry `# …` notes | conformance re-run by its real path (74/100); unit suite re-run before (copy of `7ca31e0`) and after (`73226b8`): 131/459 both. Both diffs equal `git diff`. The Playwright reports were F4's own runs already |
| release-open-source | the version grep's output had a line dropped without a gap; the label loop as shown (`diff …`) cannot print "N differing unit ids"; `grep -rhn` shown with output that has no line numbers; docs scripts shown by a relative path | all four re-run on archives of the recorded commits (12 labels missing reproduced; 13 of 13 pinned). `composer install` (needs Packagist, not re-run: no outside requests) and the Core test runs (`# …` notes, Docker) kept as recorded |
| upgrade-planning | `rung14.sh`'s pseudo-commands (above); the retrospective ended on the worker's notes ("# stopped at … wrong"), shown as output | the beats show only the runner's result lines, no pseudo-commands; the site set as `git show 5da04ee`; beat 5 is `t3u graph-status` and `git log` re-run read-only (the voice's "what went wrong" now rests on beat 4's rollbacks and the table); the estimate re-run: identical |
| proven-site-upgrade | the preflight is the node's evidence written by hand: `ddev mysql -e "select … from pages / tt_content / sys_file"` cannot have run | that line and its output left out, the picture titled as the evidence file; the site is gone, nothing re-run. Loop 140, the self-test, the seal and the verdict were recorded by `step.sh`/`recp.sh`: kept |

Still not proven line by line (recorded without a recorder, state since moved on): code-migration's Rector,
Fractor and Composer runs; release's `composer install` and Core test runs; the proof preflight's remaining lines.
Their commands are plain and their outputs agree with the repositories; the planning thread may want them marked.

`verify-film-lines.mjs` (with its round-2 handling of repeated commands): **0 problems, 301 lines** for the six
films. All six silent cuts, stills, contact sheets, `checks.json` and English caption tracks were rendered again
after these changes with the current pipeline (quiet commands at 24 px, a window title per picture), between
16:38 and 16:52; two renders first failed on the shared ffmpeg work folder while the other worker rendered, and
were repeated. On the way the checks caught three faults of mine, fixed: a highlight index past a shortened
terminal, a planning terminal 49 px and a DDEV terminal 7 px too tall at 30 px, a window title on the ask chip.

## For the planning thread, first

1. **`skills-code-migration` cannot meet the page rule from its run** (no application, TYPO3 14 not installable
   with powermail_cond). Decide: a new run on an extension that installs on 14.3 (then the backend's Extension
   Scanner is the page), a local review page, or an exception for this film.
2. **Three asks were shortened** to fit 43 characters (code migration 3, v14 development 4, testing 2); they
   are in the plan's tables, marked, and need approval.
3. **The testing film's pictures are from F4's reruns** of F2's tests on a rebuilt site (same code, same
   assertion, new timings). If only F2's own runs may be shown, beat 2 and 3 go back to terminals and the film loses
   its page beats.
4. **The two upgrade films share their pages** (the same site, and the 13.4 captures are byte-identical between the
   two runs). Seen one after the other, beat 3 of the proof film and the planning film's opening are the same
   picture with another crop.
5. Weakest beats above; the proof film's beat 5 is the one I would fix first (diff pictures exist on disk).
6. Round 2 left a few transcripts that could not be re-run (listed above); and the re-run folders
   (`powermail_cond-f20e356`, `batch-fe94513`, `powermail_studio-7ca31e0` with a 189 MB vendor copy,
   `webcon_forms-7ca31e0`, `webcon_forms-adc235d`) under `~/projects/film-runs/` can be deleted with the rest.

## Left on disk

- New in the six footage folders: `png-hd/` (all six), `shots-hd/` (v14, testing, release), `shots/` (both upgrade
  films), `capture/` scripts and job files (v14, testing, release, planning), `raw/f4/` (testing: transcripts and
  three HTML reports, 6 MB; release: the rendered manual 1.7 MB and `guides.xml`), the concatenated sources listed
  above, the `"f4"` key in each `manifest.json`.
- `docs/plans/2026-12-05-film-remake.md`: the tables 4.6, 4.10, 4.11, 4.14, 4.15, 4.16 replaced with the final
  ones and marked; nothing else in the file.
- `~/projects/film-runs/skills-v14-development/clean/`: DDEV project deleted; folder at `8935f09` as F2 left it,
  plus `rebuild-f4.txt`, `e2e-*-f4.txt` and `report-*` next to it (copies are in the footage).
- No Docker volume of `film-skills-v14-development` is left; the DDEV web image of that project stays (as before).

## Round 3 (2026-12-05, evening): a new code-migration run, the released skills, three pictures

Decided by the planning thread before this round: the three shortened asks are approved; pictures from F4's
re-runs of F2's tests are fine (the manifests name the run of every picture); PHPStan's number is the re-run's.

Skills used: `github.com/dirnbauer/typo3-skills`, branch `fixes-2026-12` at `6095a84` (release 1.1.0 prepared in
`785f276`), cloned read-only from `~/projects/skill-fixes/typo3-skills` to `~/projects/film-runs/_skills-f4`.
Every command of this round was recorded with `footage/skills-code-migration/capture/rec-f4.sh` (it prints the
exact string it runs). Scratch DDEV projects: `film-skills-v14-development` (released `typo3-ddev`) and
`film-code-migration` (TYPO3 14.3.12), never both at once, both removed with `ddev delete -Oy`, no volumes left.

| Film | Length (est.) | Checks | Lines checked | Changed in this round |
|---|---|---|---|---|
| `skills-code-migration` | 57.2 s | all pass | 50, 0 problems | new subject and run, all pictures, asks 2 and 4, voice 1, 2, 4, 5 |
| `skills-v14-development` | 49.2 s | all pass | 53, 0 problems | beat 5 and the module pictures from the released `typo3-ddev` |
| `skills-testing-quality` | 46.5 s | all pass | 36, 0 problems | beat 4 from the released `typo3-conformance` |
| `skills-release-open-source` | 49.1 s | all pass | 47, 0 problems | beat 5's checklist re-rendered larger |
| `skills-upgrade-planning` | 50.8 s | all pass | 36, 0 problems | beat 3's picture |
| `skills-proven-site-upgrade` | 52.2 s | all pass | 62, 0 problems | beat 4 (released order), beat 5's footer picture |

All six silent cuts were rendered after the last change of each (17:04–17:18) with the current pipeline; stills,
contact sheets and `checks.json` in `Build/Film/reviews/<id>/`; the English preview captions were regenerated.

### `skills-code-migration`: a new subject

**Considered.** The subject had to be small, public, GPL, its newest release for TYPO3 12 or 13 but not 14, with
something to look at, and with work for Rector, for Fractor and by hand. From Packagist's TYPO3 extensions (newest
release without 14, no third-party dependency):

| Candidate | Result |
|---|---|
| `jweiland/glossary2` 7.1.0 (`^13.4`, A–Z glossary plugin) | probed in full: scanner 12 strong, Rector 16 files, **Fractor formatting only** (`raw/r3/probe-glossary2/`). Rejected |
| `in2code/in2faq` 13.0.0, `o-ba/custom_dashboard_widgets` 1.3.0, `t3/scroll` 2.1.0, `kitzberger/rte-ckeditor-dl` 2.1.0 | Fractor probe: formatting only |
| **`in2code/instagram` 13.0.1** (`^12.4 \|\| ^13.4`, GPL-2.0-or-later) | **chosen**: Fractor has two real FlexForm rules, Rector 21 files, the scanner 10 strong; its page-module preview uses the `PageLayoutView` hook that v14 removed and no tool migrates |

Fractor's v14 set carries mostly v12/v13 rules (FlexForm `TCEforms`, `required`, `eval int`, TypoScript
conditions), so an extension already updated for 13 has little left for it; that is why the subject is one
that still supports 12. Not an extension of the lab's owner, nothing from the lab.

**The run** (`~/projects/film-runs/skills-code-migration-2/`; clone of `github.com/in2code-de/instagram` at
`10d5fe3`, origin removed, branch `film/v14`):

1. Extension Scanner of 14.3.12 (released `typo3-upgrade-run`): **10 strong, 4 weak, 1 known false positive**
   (the `configurePlugin()` Core false positive, now marked `FALSE+` by the released adapter).
2. Rector (released `typo3-rector` config, `UP_TO_TYPO3_14`): 21 files, then 1, then "Rector is done!" (`2f3da3d`).
   First attempt on the probe: `withPhpSets()` without arguments read the tool project's composer.json, not the
   extension's, and applied a PHP 8.4 rule (`array_any`) to a `^8.2` package; set `php82: true` (finding for the
   skill: the release's note says it follows the extension's `require.php`, which holds only when Rector runs from
   the extension).
3. Fractor (released `typo3-fractor` config): the FlexForm (`<required>1</required>` for four fields, Limit as
   `type number`); two files changed by formatting only were skipped, as the skill says (`d5a205e`). Scanner: 6 strong.
4. By hand (`f29a91f`): a preview renderer registered in TCA instead of the removed `tt_content_drawItem` hook,
   the FlexForm through `registerPlugin()` instead of the deprecated `addPiFlexFormValue()`, the view factory
   instead of `StandaloneView`, constraints `^14.3`. The first look in the backend crashed ("Cannot use object of
   type Record as array": in 14.3 `GridColumnItem::getRecord()` returns a `Record`), fixed with `getRow()`
   (`216e7c4`; the error screenshot is kept, not in the film). Scanner: **0 strong, 1 weak, 1 false positive**.
5. TYPO3 14.3.12 in DDEV (`film-code-migration`), the extension required from `packages/`, `extension:setup`,
   one plugin element: frontend 200, the page module shows the plugin's preview, the form shows the required
   fields and the number slider. No feed: the scratch site has no Instagram account, and the preview says so.

Asks and lines (plan 4.6, replaced and marked "round 3"): 1 the opening, 2 "What breaks if we move this to TYPO3
14?", 3 Rector (unchanged), 4 "Rector left the FlexForm alone.", 5 "Make this extension work with TYPO3 14."
(unchanged). F2's batch beat (seven extensions, four commits) is gone: it was not part of this run.
Weakest beat: 2, the scanner's long lines wrap into a dense block; its summary line (highlighted) carries it.

### The released skills, beat by beat

| Film, beat | Skill fixed | On screen before | Now |
|---|---|---|---|
| v14, 5 | `typo3-ddev` (`0a703bb`) | F2's patched templates, `ddev start -y`, `ddev install-v14` | **re-run**: the released templates in a new scratch folder, `webconsulting-fix-ddev-v14.sh --check` (11 repairs needed), the repair, `ddev start`, `ddev install-v14` (the release's install ends on its own 200 checks), TYPO3 14.3.12; the module and Camino pictures captured from that instance |
| v14, 3 | `typo3-typoscript-ref` (`a166a10`) | `lookup.sh "page title"` | nothing differs: `lookup.sh` is byte-identical; only the cache update gained a wrapper, which the beat does not show |
| v14, 2 and 4 | `typo3-v14-reference` (`9830ead`) | the controller, the module | nothing differs: the fix is module-label text; the module already uses the domain form |
| testing, 4 | `typo3-conformance` (`5d3ddb0`) | `check-conformance.sh .` from the earlier clone | **re-run** with `webconsulting-check-conformance.sh .`: 74/100 as before. Finding: given the folder name from its parent it fails to write its report (`… No such file or directory`, exit 1) |
| release, 3 | `typo3-docs` (`8c70dfb`) | guides.xml, validate, render | nothing differs: guides.xml already has the Composer name; both scripts byte-identical |
| planning, 3 and 4 | `typo3-upgrade-migration`, `typo3-project-upgrade` (`daf10fe`, `ec88b71`) | the runner's results, a rollback | nothing differs on screen: text-only fixes; schema first (beat 3) is already the released order |
| proof, 4 | `typo3-upgrade-run`/`-migration` (`daf10fe`), `typo3-project-upgrade` (`ec88b71`) | iteration 1's rollback, `extension:setup` failing, the 500, then 200 | **changed**: the released skills run `database:updateschema` first and replace the static include by the site set, so neither failure would occur. The beat shows those steps as loop 140 performed them: schema first, `extension:setup` and wizards to "No wizards available", the site set and every check 200 |
| proof, 3 | `typo3-upgrade-run` audio (`60d08c1`) | determinism proven over 360 captures | nothing differs: the proof run used the same repair before sealing |
| code migration | scanner `3da433d`, `typo3-rector` `47658a0`, `typo3-fractor` `71be102` | — | the whole new run |

### Weakest beats, better pictures

- **Proof, beat 5**: one picture instead of two: both desktop captures of the home page's footer side by side at
  1:1, bottom-aligned (`capture/footer-pair.sh`, pixels unchanged, 16 px gap). The white block ends 40 px higher on
  the right and the icons are reversed, readable at a glance. Mobile and tablet captures (390, 820 px wide) and the
  harness's two diff pictures (820 px, the search page) cannot fill the band without enlarging.
- **Planning, beat 3**: the middle of the 14.3.12 home page ("Deliver business value, upgraded with proof", 28 px)
  instead of the hero that the opening shows.
- **Release, beat 5**: the checklist page rendered in a 1100 × 1000 CSS px window at 3 device px: rows 50 px in the
  source, **26.9 px** in the frame (was 24.5), status column now visible; the first seven controls.

### Voice lines whose text changed since the first assembly

Only `skills-code-migration`; the other five films' voice lines are unchanged since the first assembly (round 2
and 3 changed pictures, answers and the shortened asks only).

| Film | Line | Old text | New text |
|---|---|---|---|
| skills-code-migration | 1 | Seven extensions and one removed API: your coding agent moves them to TYPO3 version 14 in steps you can review. | An extension written for TYPO3 13 runs on 14.3: your coding agent migrates it in steps you can review. |
| skills-code-migration | 2 | (new line; the old line 2 is now line 3) | First the Extension Scanner of version 14: ten breaking changes, and one false alarm it marks as such. |
| skills-code-migration | 3 | Rector fixes deprecated PHP: dry run, read the diff, apply, and run again until it reports nothing left. (old line 2) | unchanged text |
| skills-code-migration | 4 | Fractor does the same for what Rector does not read: TypoScript, FlexForms, language files. (old line 3) | Fractor does the same for what Rector does not read: here the FlexForm, with required fields and a number field. |
| skills-code-migration | 5 | For one extension it runs the Extension Scanner, Rector, Fractor and PHPStan, and says plainly what still blocks version 14. (old line 4) | What no tool does, the agent fixes by hand: the page-module preview. Nothing strong is left, and the plugin runs on 14.3. |
| skills-code-migration | — | For many extensions it applies one change in small batches, so no commit is too large to review. (old line 5) | removed (no batch in this run) |
| skills-code-migration | 6 | Open source. Clone the skills, and help us improve them. | unchanged |

Asks changed in this round (on screen, not voiced): code migration 2 "What breaks if we move this to TYPO3 14?"
(new), 4 "Rector left the FlexForm alone." (was "Rector left YAML and TypoScript alone.").

### Pending and left on disk

- Pending: none in the six films. For the skills worker: the conformance wrapper's relative-path failure and
  Rector's `withPhpSets()` reading the tool project (above).
- Left: `~/projects/film-runs/_skills-f4/` (skills clone), `~/projects/film-runs/skills-code-migration-2/`
  (instagram clone with its four commits, the probes, tools/, site14/ without its DDEV project),
  `~/projects/film-runs/skills-v14-development/released/` (without its DDEV project).
