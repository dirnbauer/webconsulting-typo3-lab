# Films F1: real skill runs for six skill films

Written 2026-12-05 by the film worker F1 (Claude Code, Opus 5.5). Step 2 of the film remake ("runs and footage",
`docs/plans/2026-12-05-film-remake.md`, section 3) for `skills-accessibility`, `skills-content-modelling`,
`skills-design-system`, `skills-editor-experience`, `skills-search-seo-agents` and `skills-security-operations`.
Nothing is committed, rendered or voiced. No film spec was written.

Skills: `github.com/dirnbauer/typo3-skills` at `c158583`, cloned over HTTPS to `~/projects/film-runs/_skills-f1`.
Asks below use the plan's current wording (commit `f3382fda` shortened them to at most 44 characters).

## Result in one table

| Film | Beats with an ask | Real evidence | Lines changed | Beats without an honest answer |
|---|---|---|---|---|
| skills-security-operations | 4 | 4 | 2 (beats 4, 5) + 1 optional (beat 2) | 0 |
| skills-content-modelling | 4 | 4 | 3 (beats 3, 4, 5) | 0 |
| skills-editor-experience | 4 | 4 (beats 4, 5 partly) | 3 (beats 3, 4, 5) | 0, but beat 5 needs a decision |
| skills-design-system | 4 | 2 (beats 2, 5) | 1 (beat 2) | 2 (beats 3, 4) |
| skills-accessibility | 3 + statement | 3 (beats 2, 4 partly, 5) | 2 (beats 2, 4) | 1 (beat 3) |
| skills-search-seo-agents | 4 | 2 (beats 2, 4; diagnosis only) | 1 (beat 4 ask) | 2 (beats 3, 5) |

## Where the evidence is and how it is rebuilt

`packages/site_package/Build/Film/footage/<film>/` (new; the existing `skill-footage.mjs` layout holds single stills
and clips of the cache and does not fit run material):

- `raw/`: what the runs printed and wrote: transcripts (`$ command` then the output, ANSI stripped), diffs, JSON,
  the scripts I wrote for a run, input data with its source (`SOURCES.txt`). Large JSON is gzipped.
- `pages/*.html`: one answer page per picture, built by `build.py` from `raw/` only. It chooses lines; every gap is a
  visible "lines omitted" bar. Light scheme, 1536 × 864 CSS px.
- `png/*.png`: 1920 × 1080. Pages are captured by `footage/_tools/capture.mjs` (offline, from the HTML); backend
  screenshots of the scratch sites were taken with Playwright at the same size and cannot be re-taken (the sites are
  removed).
- `manifest.json`: per beat the ask, skill, where, commands, date, the numbers the voice uses, the pictures with their
  `focus` rectangle ([x, y, w, h] in 0..1; measured from `#focus` for pages, set by hand for screenshots), the files,
  and a `status` where a beat is incomplete.

Rebuild: `python3 -I footage/<film>/build.py && node footage/_tools/capture.mjs --film=<film>`. Shared helpers:
`footage/_tools/evidence.py`.

Checked before keeping: no passwords, tokens or hashes (one Install Tool hash context line is redacted in
`hardening.diff`); the lab's host names are replaced by `<lab>` / "the lab", scratch hosts by `<scratch>`; local home
paths by `~`. The public repository name `github.com/dirnbauer/typo3-skills` stays (the films show it).

## skills-security-operations

| # | Ask | Where, how | Real result |
|---|---|---|---|
| 2 | Harden this installation before go-live. | Scratch DDEV `film-skills-security-operations` (TYPO3 14.3.12 base distribution). The skill's checklist as a read-only check (`raw/assess.php`), values written with TYPO3's ConfigurationManager (`raw/harden.php`), DDEV's dev overrides removed from `additional.php`. The query part in a shared clone of the lab repository at `197f0cf1` (not the lab). | Before: **6 of 13** checks fail (trustedHostsPattern `.*.*`, displayErrors 1, devIPmask `*`, lockSSL off, requireMfa 0, frontend CSP off); forged Host header on `/typo3/` answers 200 with a link to it; no CSP header. After: **0 of 13**; forged host refused (HTTP 500, "trusted hosts pattern"); CSP header sent. Install Tool was already locked (check ok, nothing changed). **5 queries** in `SeedFilmsCommand` and `ConvertClassicTextCommand` bound with `createNamedParameter(…, PARAM_INT)` (all were `int`-typed concatenations: hardening, not an exploitable hole); `php -l` clean. |
| 3 | Audit our editor groups. | The lab, read-only, 13:53: `audit-backend-rights.php --pretty` in the web container. | **3 groups** ("main", "Flue Agents (sandboxed)", "Vault provisioning"), each **0 of 4 leaves**, **56 findings** (48 errors, 8 warnings: 55 per group + 1 installation-wide). Note: none of the three is an editor group with editors; the lab's users are admins plus one service user. |
| 4 | Which Scheduler jobs are we missing? | The lab, read-only, 13:53: `audit-scheduler.php --pretty`. | 8 tasks: **8 late** (last runs 13/20 Sept, 25 Oct; the lab has no cron), **7 without a group**, **3 baseline tasks missing** (cache GC, IP anonymisation, table GC), **13 Sites without a Solr worker**. No task row with an empty type exists: **nothing to repair**. |
| 5 | Score this project. | The lab repository, read-only, 13:54: `checker/check.py`. | **40 %** (222/550 points, **41 rules failing**). Per section (summed from the PASS/FAIL lines with `rules.json` weights): DOC 0 %, DEPLOY 18 %, SEC 32 %, CI 42 %, STRUCT 46 %, CONTAINER 53 %, DEP 100 %. The skill's gate asks for a root Compose file; the lab has none (DDEV, `Dockerfile.coolify`). |

Evidence: `footage/skills-security-operations/raw/` (`hardening.transcript.txt`, `hardening.diff`, `query.diff`,
`rights-audit.json.gz`, `scheduler-audit.json`, `conformance.txt`, `run-times.txt`), pictures `png/b2-check.png`,
`b2-diff.png`, `b3-rights.png` (also the title picture), `b4-scheduler.png`, `b5-conformance.png`.

Lines:

| # | Old | New | Why |
|---|---|---|---|
| 2 | The agent hardens TYPO3 version 14: trusted hosts, the Install Tool, two-factor sign-in, a content security policy, queries with bound values. | The agent hardens TYPO3 version 14: trusted hosts, two-factor sign-in, a content security policy, queries with bound values. | Optional. The Install Tool was checked and already locked; nothing about it is on screen. |
| 3 | … Our own lab fails: [three] groups, no leaves, [56] findings. | … Our own lab fails: three groups, no leaves, 56 findings. | Numbers confirmed by today's run. |
| 4 | It finds Scheduler jobs that are missing, late or ungrouped, and repairs task rows a version 14 update left without a type. | It finds Scheduler jobs that are missing, late or ungrouped: in our lab, eight late and seven without a group. | No empty-type row exists, nothing was repaired. |
| 5 | And it scores the whole project, Docker and Compose included, against a gold standard. | And it scores the project against a gold standard: our DDEV lab reaches forty percent. | The lab has no Compose file; the score is the run's. |

## skills-content-modelling

Scratch DDEV `film-skills-content-modelling` (TYPO3 14.3.12, content-blocks 2.4, news 14.1, a site package
`film_site`).

| # | Ask | How | Real result |
|---|---|---|---|
| 2 | A teaser: headline, image and link. | `make:content-block`, then one `config.yaml` (header, image, link, link text); `extension:setup`; backend: wizard, fill in, upload, Save (Playwright). | 1 config file, **3 new columns**; the Teaser is in the wizard; record uid 2 saved with image, link and link text. Two real stumbles on the way, both in the transcript: the page module threw `CanNotResolvePublicResourceException` until `asset:publish` ran (a new extension's public folder), and my own hand-written backend preview rendered the record three times, so it was regenerated with `content-blocks:generate:backend-preview`. |
| 3 | Create [500] pages from this spreadsheet. | `cities.csv`: **490 rows** of GeoNames cities15000 (CC BY 4.0, via github.com/datasets/world-cities), six countries. CLI script after the skill: DataHandler, CLI backend user, NEW ids, errorLog checked. | **576 pages** (country > region > city), **0 DataHandler errors**, 0 pages without parent, 576 history rows; `referenceindex:update --check`: 0 stale entries for pages (3 for setup records: `be_users:2`, `sys_file:1`, `sys_file_metadata:1`). Countries appear in reverse order (each batch inserted at the top of the parent). |
| 4 | Editors see raw label keys. | `content-blocks:language:generate --print`, labels written as XLIFF 2.0 plus `de.labels.xlf`, duplicate-id check, parse check (no xmllint in the container: DOMDocument, the skill's fallback). | Before: the form showed **`image`, `link`, `link_text`**, the wizard the kickstart text "Description for Content Element film/teaser". After: "Image", "Link", "Link text", a real description; **0 duplicate ids**, both files parse. Screenshots before/after. |
| 5 | Tag our news archive. | Corpus: the TYPO3 Core changelog 12.0–14.3 (github.com/TYPO3/typo3 at `1e000b2`, GPL) imported as **1,255 news** via DataHandler. Frequency analysis, a catalogue of 55 single-concept tags, the skill's example command adapted, two dry runs, real run, `referenceindex:update`. | Dry run 1: median 4, p25 2, 5 unmatched of 300. Dry run 2: median 6, p25 4, 1 unmatched. Real run: **1,251 of 1,255 tagged**, **6,422 tag links**, median 5, p25 3, 4 unmatched (0.3 %); top tag 55.6 % (PHP); counter mismatches 0, tags without slug 0. Misses one target: 3 tags under 1 % (Testing, Webhooks, CSP). |

Evidence: `footage/skills-content-modelling/` (`raw/*.transcript.txt`, `teaser-content-block/`, `labels.diff`,
`import-pages.php`, `cities.csv`, `import-news.php`, `NewsThematicTags.php`, `AssignNewsTagsCommand.from-example.diff`,
`SOURCES.txt`; pictures: wizard, form, page module, page tree, labels before/after, news tags, three answer pages).

Lines:

| # | Old | New | Why |
|---|---|---|---|
| 3 ask | Create [500] pages from this spreadsheet. | Build a page tree from this spreadsheet. | The sheet has 490 rows; the tree has 576 pages. |
| 3 | [500] pages from a spreadsheet go through the DataHandler, so the reference index and the page tree stay right. | 576 pages from a spreadsheet go through the DataHandler, so the reference index and the page tree stay right. | The run's number. |
| 4 ask | Editors see raw label keys. | Editors see raw field names. | The editor saw field identifiers, not `LLL:` keys. |
| 4 | It fixes labels and XLIFF files: no raw label key on screen, no duplicate ids after a merge. | It fixes labels and XLIFF files: real labels instead of field names, and no duplicate ids. | No merge happened in the run. |
| 5 | And it tags a news archive too large to tag by hand, article by article. | And it tags a news archive too large to tag by hand: 1,251 of 1,255 articles. | The run's numbers. The archive is the TYPO3 changelog as news (owner decision 4). |

## skills-editor-experience

Scratch DDEV `film-skills-editor-experience` (TYPO3 14.3.12, visual-editor 1.12.0, workspaces, records-list-types
2.0.3 from its VCS repository as the skill prescribes, news 14.1.3). A non-admin `editor` in the core "Editor" group.

| # | Ask | How | Real result |
|---|---|---|---|
| 2 | Editors want to type on the page. | Inventory found `page.10.20 = CONTENT` on colPos 0; migrated to `PAGEVIEW` + `page-content` + `<f:render.contentArea contentArea="{content.main}"/>` in a site package. The editor got `web_edit` and Live-workspace access (DataHandler). Editor clicks the headline in the Visual Editor, types, Save. | "1 change saved"; `tt_content` 1 header now "Editors type right on the page", saved by `editor` (sys_history). Two earlier tries of mine saved a wrong selection (prepended text); kept in the transcript. Found on the way: the core "Editor" group has neither the Visual Editor module nor Live access once Workspaces is installed, so the editor first saw no module at all. |
| 3 | Prepare content for a launch date. | Workspace "Launch" via DataHandler (owner admin, member Editor group, publish access owners-only, publish date 14:25:50); the editor edited in the workspace (Visual Editor autosave); stage set to "Ready to publish"; after the date `workspace:autopublish`. | Version row in workspace 1, live unchanged and the frontend still old; Publish module shows the change "Ready to publish" by editor; `[OK] Published 1 workspaces.`; live record and frontend show "Launch day: the new website is live". No Scheduler task or cron was set up; the command was run by hand after the date. The traps the voice names were not hit. |
| 4 | The Records module is a plain table. | 23 news (changelog 14.3/14.2) in a folder; TSconfig after the skill: `viewMode` (default grid, a custom `timeline` type from SKILL-CUSTOM-VIEWS.md), `gridView` per table. | List, **Grid, Compact, Teaser** views work (screenshots). The custom **Timeline did not appear** in the view menu, although the TSconfig resolves on the CLI; cause not found in the time box. Grid cards ignored `descriptionField`. Screenshots as admin (the editor had no rights on the new folder). |
| 5 | Migrate our CKEditor 4 plugin. | No CKEditor 4 plugin was available to migrate. Built a CKEditor 5 preset (`Film.yaml`), an importmap entry and a class-based plugin with a "Timestamp" button. | The button is in the toolbar, inserts the time, Save stores it (`bodytext` shows both inserts); 0 console errors; `verify-ckeditor5.sh`: 0 errors, 2 warnings. My first version inserted UTC (13:36 at 14:36 local); fixed, second insert correct, both visible. Again `CanNotResolvePublicResourceException` until `composer dump-autoload` + `asset:publish`. |

Evidence: `footage/skills-editor-experience/` (`raw/ve|ws|records|rte.transcript.txt`, `visual-editor.diff`,
`records-rte.diff`, `film_site/`, `setup.typoscript`, `page.tsconfig`; screenshots `ve-open`, `ve-saved`, `ws-edit`,
`ws-publish-module`, `records-*`, `rte-timestamp`; page `b3-workspace`).

Lines:

| # | Old | New | Why |
|---|---|---|---|
| 3 | Content is prepared in a workspace, reviewed and published, with the traps named: previews, and images that lose their references. | Content is prepared in a workspace, reviewed, and published on its launch date. | The run shows the launch date; the traps were not part of it. |
| 4 | Records appear as a grid, a timeline or a catalogue, set in TSconfig, with nothing in the core patched. | Records appear as cards, compact rows or teasers, set in TSconfig, with nothing in the core patched. | Timeline and catalogue were not shown by the module. |
| 5 ask | Migrate our CKEditor 4 plugin. | Add a timestamp button to the editor. | No CKEditor 4 plugin to migrate (owner decision 5). |
| 5 | And the rich-text editor gets its presets and plugins, including a plan for plugins written for CKEditor 4. | And the rich-text editor gets its own preset and plugins: here a button that inserts the time. | What the run shows. |

## skills-design-system

| # | Ask | How | Real result |
|---|---|---|---|
| 2 | These elements have hard-coded colours. | The skill's literal-colour scan (`styling-token-contract.md`) on a shared clone of Desiderio at `e0537cd9`; the skill's `audit-content-elements.php` read-only in the lab container. | **244 elements, 0 raw colours.** All 12 scan matches are HTML entities (`&#8211;`, `&#8212;`, `&#8594;`). The audit script checks structure, not colours (227 templates with undeclared top fields, 27 with collection issues). The owner's other element sets: Astryx 0 in CSS/HTML (252 hits only in SVG artwork), webcon_templates 0, innesto 0. |
| 3 | Build a style guide for this site. | Not run. | — |
| 4 | Set up the frontend build. | Not run. | — |
| 5 | Our module icon vanishes in dark mode. | `verify-icon.sh` on all 18 Extension/module icons in the lab's packages, read-only; the Form Studio icon redrawn by hand in a shared clone of `webcon_forms` at `7ca31e0` (64 × 64, `currentColor`, accent token; no image model: paid tools are not allowed). | **5 of 18 fail**; Form Studio's `Extension.svg`: 3 ✗ (16 × 16 viewBox, hard-coded white/grey, no `currentColor`) → redraw **PASS**. The old icon does not vanish, it stays a white tile in dark mode. Picture: before/after on light and dark. |

The preset and dark-mode clip (`wp6e-shadcn-presets`) exists and is rebuilt by `capture-frontend.mjs --only=clips`; it
is a lab frontend capture, so it waits for the reseed.

Lines:

| # | Old | New | Why |
|---|---|---|---|
| 2 ask | These elements have hard-coded colours. | Do our elements use hard-coded colours? | They do not. |
| 2 | shadcn/ui presets become Fluid content elements on semantic tokens. Switch the preset or go dark: every element follows. | All 244 elements run on semantic tokens, not one raw colour. Switch the preset or go dark: every element follows. | The scan's result. |
| 5 ask | Our module icon vanishes in dark mode. | Our extension icon ignores dark mode. | It stays white instead of vanishing. Voice line unchanged. |

## skills-accessibility

| # | Ask | How | Real result |
|---|---|---|---|
| 2 | Which template causes each finding? | The skill's tooling scaffolded into `~/projects/film-runs/skills-accessibility/scan` (not into the lab), `npm run a11y:all` against 5 lab pages, read-only, 14:41; templates: Desiderio (symlinked, read-only). | **4 of 5 pages** scanned (the home page timed out at 60 s), **38 page states, 0 axe violations**. Template/static check: **127 findings** with file and line: 123 `outline: none` (heuristic, each needs a look for a replacement focus style), 4 placeholder-only inputs (`Atom/Input/Input.fluid.html`). `maxDynamicActionsPerPage: 0` still opened menus and summaries (harmless GETs). |
| 3 | Our accordion is nested divs. Fix it. | Searched the owner's packages. | **No such accordion exists**: Desiderio's accordion, faq, feature-accordion, pricing-faq and Astryx's accordion-faq are native `<details>`. Nothing to fix honestly. |
| 4 | Make navigation and filters accessible. | Same run. | The report's "Required human review" checklist (alt texts, keyboard, screen reader, embeds, legal wording; German, the skill's default) and the per-page browser checks (small targets, possible missing focus styles). The `typo3-a11y` patterns were **not** applied. |
| 5 | (statement) | `npm run a11y:statement`, configured for "Film scratch page", `https://example.org/scratch`, profile voluntary-wcag22aa. | German draft `accessibility-statement-draft.de.md`. Two defects of the skill's generator: the status sentence repeats "vereinbar", and it lists a "manual spot check" from the config's default text that the run did not do. |

Lines:

| # | Old | New | Why |
|---|---|---|---|
| 2 | The scan runs Playwright and axe-core on real pages and names the Fluid template behind every violation. | The scan runs Playwright and axe-core on real pages and checks every template by file and line. | Axe found no violation to trace; the template findings carry file and line. |
| 4 ask | Make navigation and filters accessible. | What can only a person check? | Patterns not applied; the checklist is real. |
| 4 | Navigation, filters, tables and language switchers come as accessible patterns, with a checklist for what only a person can verify. | And it lists what only a person can verify: alt texts, the keyboard, a screen reader. | What the run produced. |

## skills-search-seo-agents

| # | Ask | How | Real result |
|---|---|---|---|
| 2 | Google mixes up our language versions. | The lab's blog site, read-only (curl), 15:01. | Both language versions name themselves canonical and list de-DE, en-US, zh-CN and x-default; sitemap 200. **Nothing to fix**: no before/after exists. |
| 3 | Add structured data to the product pages. | Read-only look at the lab. | One `WebSite` JSON-LD block per page, parses. Record-based JSON-LD was not built; the external validator may not be called from this run. |
| 4 | The search finds nothing since yesterday. | The lab's Solr queue, read-only (SQL), 15:04. | 444 queue items; **115 pages never indexed**, 1 with an error ("Indexing returned false…"); the cause is in the Scheduler audit: the 6 index workers last ran in September, the lab has no cron. The fix (running the workers) writes to the lab's index and was not run. |
| 5 | Let agents use our contact form. | Checked. | No WebMCP code in the owner's packages; Chrome 158 is installed. Tools on a scratch site and an agent filling the form were not built. |

Lines:

| # | Old | New | Why |
|---|---|---|---|
| 2 ask | Google mixes up our language versions. | Check our language versions for Google. | The lab's versions are correct; the answer is the check, not a fix. Voice line can stay. |
| 4 ask | The search finds nothing since yesterday. | Why does the search miss new pages? | The real state: 115 pages never indexed. Voice line ("a queue that is stuck") holds. |

## Beats without an honest answer, and what to do

| Film, beat | What is missing | Proposal |
|---|---|---|
| design-system 3 (style guide) | The skill writes into a page the owner creates and names by UID; it must not create it itself. design.md, tokens.json and the PDF were not generated. | Run it on a scratch site after the owner (or the planning thread on his behalf) names the page, or cut the beat. |
| design-system 4 (Vite) | Not run (time). | Run in a sitepackage clone with its own `node_modules`, or cut: the film then has beats 2 and 5 (about 45 s with title and close). |
| accessibility 3 (accordion fix) | No nested-div accordion in the owner's code. | Cut, or replace with a fix of a scan finding after manual review (e.g. one `outline: none` without replacement), run in a Desiderio clone. |
| search-seo-agents 3 (JSON-LD) | Not built; no external validator allowed. | Scratch site with news or products, JSON-LD from the record, validated with a local schema check; or cut. |
| search-seo-agents 5 (WebMCP) | Not built. | Scratch site with a form, typed tools, Chrome 158 with the WebMCP flag; if that does not work, show the tool definitions and the filled form and say "a person sends it". |
| search-seo-agents 4 (fix) | Diagnosis only. | After the reseed, a scratch site with Solr, or show the diagnosis and change the voice to "finds why the queue is stuck". |

Length: no film gets longer than before. Cutting the incomplete beats leaves design-system and search-seo-agents at
two or three asks each; both stay under 75 s.

## Scratch projects and files

| DDEV project | Created | Removed |
|---|---|---|
| `film-skills-security-operations` | 13:56 | 14:03 (`ddev delete -Oy`; `vendor`, `public/typo3`, `var` removed from its folder) |
| `film-skills-content-modelling` | 14:00 | 14:17 (same) |
| `film-skills-editor-experience` | 14:14 | 14:42 (same; restarted once with `ddev restart`, its own project) |

At most two of mine ran at a time; none is left (`ddev list`). Left on disk under `~/projects/film-runs/`:
`_skills-f1` (skills clone, 28 MB), `.venv-f1` (PyYAML for the conformance checker), and per film the scratch folders
without vendor: `skills-security-operations` (site, shared lab clone with the query fix), `skills-content-modelling`
(site, inputs: world-cities and a sparse TYPO3 changelog clone), `skills-editor-experience` (site, scripts, shots),
`skills-design-system` (shared clones of Desiderio and webcon_forms with the icon fix), `skills-accessibility` (the
scan project with node_modules, raw states and videos, 278 MB), `skills-search-seo-agents` (transcript). All can be
deleted; the evidence that matters is in the footage folders.

## Changes in the lab

- New, uncommitted: `packages/site_package/Build/Film/footage/_tools/` and the six film folders. Nothing else in the
  lab's tree, configuration, content or database was changed by these runs.
- Read-only runs against the lab (all before the reseed): rights audit 13:53, Scheduler audit 13:53, conformance
  13:54, Desiderio audit ~14:45, icon check ~14:48, accessibility scan 14:41–14:43 (GET requests, menus opened),
  hreflang/JSON-LD/Solr checks 15:01–15:04.
- **A slip, verified harmless**: a host-name cleanup (`sed -i`) over `footage/` also visited two folders of the other
  film worker (`skills-v14-development`, `skills-release-open-source`; 16 files). None of the substitutions matched
  there (their hosts contain digits or other names; no replacement token appears in those files), so their content is
  unchanged; only file modification times were touched.

## Findings about the skills (for their next release)

1. `typo3-content-blocks`: after `make:content-block` in a new extension, the backend breaks with
   `CanNotResolvePublicResourceException` until `asset:publish` (and, for later public files, `composer dump-autoload`)
   runs. The skill does not say so. The kickstart's `labels.xlf` placeholder overrides the `description` in
   `config.yaml` (the translations skill mentions the rule).
2. `typo3-shadcn-content-elements`: `audit-content-elements.php` does not check colours; the colour scan lives only in a
   reference file and matches HTML entities (`&#8211;`).
3. `typo3-records-list-types`: the quick-start custom view did not show up in 2.0.3 on 14.3.12; `gridView`
   `descriptionField` had no visible effect.
4. Core "Editor" group from `setup:begroups:default`: no Visual Editor module, no Live workspace once Workspaces is
   installed; `typo3-visual-editor` should point to `typo3-backend-rights` for this.
5. `typo3-wcag22-aa-agentic`: statement status sentence repeats "vereinbar"; the default assessment-method list claims a
   manual check; `maxDynamicActionsPerPage: 0` still clicks; a 60 s test timeout fails a whole page.
6. `typo3-site-conformance`: on a DDEV project without Compose the gate says "not applicable", yet the checker scores
   it; the film should say which.
7. `typo3-design-system-page`: cannot complete unattended (owner-created page required). Right for production, but the
   film's ask implies it can.
8. `typo3-scheduler-jobs`: the "repair" path only applies to sites upgraded from v13 with legacy task payloads.

## What the owner has to decide

1. The corrected lines above (security 4, 5 and optional 2; content-modelling 3–5; editor-experience 3–5;
   design-system 2; accessibility 2, 4; the changed asks).
2. Cut or re-run the six incomplete beats (table "Beats without an honest answer").
3. Whether the site package's five query fixes (`raw/query.diff`) and the Form Studio icon redraw
   (`raw/webcon_forms-icon.diff`) go into the real repositories. They exist only in clones.
4. Whether the TYPO3 Core changelog may stand in for "a news archive" (content-modelling 5) and GeoNames cities for
   "this spreadsheet" (beat 3, CC BY 4.0, attribution needed in the film's credits or description).
5. Editor-experience 5: give a real CKEditor 4 plugin to migrate, or accept the timestamp plugin and the new line.
6. The accessibility statement is German (the skill's only output); the film is English.

## Closing check (after the accidental stop)

- Every picture, page and file listed in the six `manifest.json` files exists and is not empty (108 references).
- `ddev list`: none of the F1 scratch projects is running or registered.
- Captured text, gzipped JSON and the HTML behind every page picture were searched for passwords (the scratch
  passwords), password hashes, JWT-like tokens, API-key shapes, the owner's e-mail, home paths and host names: no
  match. The only host left is the placeholder `<scratch>.ddev.site`. The backend screenshots show the scratch sites
  ("Film run" backend) and public example URLs only.

# Round 2 (2026-12-05, after the planning thread's decisions)

Same rules as round 1. Two scratch projects, created and removed: `film-skills-design-system` (TYPO3 14.3.12,
Desiderio from a clone at `e0537cd9`, visual-editor-enhancements from a clone at `38d7cdb`; used for design-system 3,
4 and the accessibility focus check, so `film-skills-accessibility` was not created separately) and
`film-skills-search-seo-agents` (TYPO3 14.3.12, news 14.1.3, brotkrueml/schema 4.5.0, EXT:form). At most two of my
projects ran at a time; `ddev list` shows none now. Clean-ups ran only on my six footage folders and `_tools`.

## New runs

**design-system 3, style guide.** Page "Style guide" (uid 2) created below the root on the owner's behalf, as decided.
The skill run: tokens audited from the rendered scratch site in Chromium (preset `b6G5977cw`, JetBrains Mono, light
and dark values); `tokens.json` (`color_ramp_status: audited_existing`, 8 of 11 ramp steps present, the rest not
invented) and `design.md` (open brand points marked "unresolved"); `audit_design_tokens.py`: **valid**, 6 contrast
pairs, **1 not allowed** (border on canvas 1.23:1, documented as never the only boundary); content element
`film/design-system` with a partial generated from both sources; one-page PDF (`pdfinfo`: **Pages: 1**, A4; the visual
is vector art from the tokens, no image model); page answers 200 with Colours, Contrast evidence, Typography, "The
system at a glance" (8 facts), Files; the **3 downloads** answer 200. The skill's Webconsulting credit with logo was
left out (scratch site).

**design-system 4, frontend build.** The Desiderio page first threw `ViteException 1683200522` (no manifest). After
the skill: `package.json` + `vite.config.js` (vite 8.4.1, vite-plugin-typo3) at the Composer root with their own
`node_modules`, vite_asset_collector in manifest mode, `vite build`: **10 modules, 2 entry points** (Desiderio's
`Main.entry.css` 339.86 kB, `Components.entry.js` 141.67 kB, plus 22 font files), **212 ms**; `cache:flush`; the home
page references both built files, both answer **200**. Desiderio has two entries, not one per element: the answer
column changes.

**design-system 5, icon.** The five icons that fail `verify-icon.sh`: `site_package` Extension.svg (no
`currentColor`), `webcon_forms` Extension.svg (Powermail Studio, excluded), `webcon_templates` Extension.svg (16 × 16
viewBox only; already scheme-aware), and two of friendsoftypo3/visual-editor in `visual_editor_enhancements/vendor`
(third party). Chosen: **the site package's own icon** (a house on a fixed light tile, identical in both schemes).
Redrawn in a sparse clone of the lab repository at `66d174f0`: before 1 ✗ (FAIL), after **PASS**. Before/after on
light and dark in `png/b5-icon.png`. The Powermail Studio redraw material is deleted from the footage.

**accessibility 3, focus styles.** `desiderio:styleguide:seed` built 99 element pages (872 elements) on the scratch
site. A keyboard check (`raw/focus/focus-measure.mjs`: Tab through 7 pages, compare each focused target with its
blurred state, pixels changed and the strongest contrast of the change) covered **223 focus targets**. By hand: every
`outline: none` in the element CSS has a replacement that renders (rings on the card via `:has()`, box shadows), so
none is "without replacement". Two targets showed **nothing** on focus: the lightbox button ("Show image in full
size") of text & media and of the product gallery: its `outline … outline-offset: 2px` is clipped by the wrapper's
`overflow: hidden`. Fixed at the source (`16-lightbox.css`: 3 px ring, `outline-offset: -3px`, the skill's width),
`build-desiderio-css.mjs`, `vite build`: both now **5.21:1 and 5.24:1** with 5,742 and 4,434 pixels changed; the other
lightbox uses still pass. Also without visible focus and **not fixed**: the feature-tabs panel (`tabindex`, only a
shadow that does not change).

**search-seo-agents 3, structured data.** News detail template override: one `NewsArticle` node via
`<schema:type.newsArticle>` from the record (headline, description, datePublished, author, inLanguage, url, `@id`);
EXT:news' parallel Microdata removed from the two overridden templates. Offline check (`raw/structured-data/
check_jsonld.py` against the schema.org vocabulary file, release 30.1, `github.com/schemaorg/schemaorg` at
`f81fbe9`): **1 error** before (`dateModified` from the record's tstamp one second before `datePublished`), template
fixed (`dateModified` only when the record changed later), **0 errors** after, 1 note (no image). Ask changed to news
pages: there is no product extension in the run.

**search-seo-agents 4.** Picture now shows the queue numbers and the index workers' last runs (2026-09-13 02:29–02:32
and 2026-09-20 21:29) from the Scheduler audit.

**search-seo-agents 5, WebMCP: the Chrome path worked.** EXT:form contact form (name, email, message, required
consent); `webmcp-contact.js` registers `prepare_contact_message` with `document.modelContext.registerTool` (typed
schema, never ticks consent, never submits). Installed **Chrome 158.0.8127.108** with `--enable-features=WebMCPTesting`
via Playwright: `document.modelContext` present, `getTools()` returned the tool with its schema, `executeTool()` ran it,
the three fields are filled, consent is empty, and **0 POST requests** were made (a guard would have aborted any).
Plainly: the call came from a test script through Chrome's own WebMCP API, not from an AI model.

## Patch files for the planning thread

| Patch | Apply where | Then |
|---|---|---|
| `footage/skills-security-operations/raw/query.diff` | lab repository root (`git apply`), after the reseed as decided | `php -l` on both commands |
| `footage/skills-design-system/raw/site_package-icon.patch` | lab repository root | `verify-icon.sh` on the icon; flush caches |
| `footage/skills-accessibility/raw/desiderio-lightbox-focus.patch` | `packages/desiderio` (its own repository) | `node Build/Scripts/build-desiderio-css.mjs`, the lab's `vite build`, `cache:flush` |

## Attribution for the films' pages

- Spreadsheet (content-modelling 3): "City data © GeoNames (geonames.org), licensed under CC BY 4.0
  (creativecommons.org/licenses/by/4.0/). Taken from the datasets/world-cities project; six countries selected and
  turned into a page tree for this film."
- News archive (content-modelling 5, editor-experience 4, search-seo-agents 3): "News texts: the TYPO3 Core
  changelog 12.0–14.3, © TYPO3 contributors, GPL-2.0-or-later (github.com/TYPO3/typo3); shortened and imported as news
  for this film."
- Not shown on screen, used for the check: the schema.org vocabulary (CC BY-SA 3.0).

## Opening picture per film (R1)

| Film | Strongest real picture | Lab frontend picture after the reseed |
|---|---|---|
| security-operations | `png/b3-rights.png` (3 groups, 56 findings) | optional: backend Users module, groups view (`capture-backend.mjs` SCREENS), region the group list |
| content-modelling | `png/page-module.png` (the saved Teaser) | not needed |
| editor-experience | `png/ve-saved.png` (headline typed, "1 change saved") | not needed |
| design-system | `png/styleguide-colours.png` | alternative: `/content-types/plans-pricing/`, the pricing cards switching preset and going dark (clip `wp6e-shadcn-presets`), region the three cards |
| accessibility | `png/after-textmedia-focused.png` (the visible ring) | not needed |
| search-seo-agents | `png/b3-jsonld.png` or `png/webmcp-filled.png` | optional: `/blog/en/` article page, region the article header (title, date) |

## Final lines per film (ready to paste)

The accessibility statement line with "in German for this site" adds about 1.2 s; the film stays well under 75 s, but
it no longer fits a 4 s close, so the close should only carry the clone line.

### skills-accessibility

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The focus ring after the fix, the title over it | An accessibility report is useful when every finding names the template that causes it. Three skills get your coding agent there. |
| 2 | Which template causes each finding? | The report: 4 pages, 38 states, 0 axe violations, 127 template findings with file and line | The scan runs Playwright and axe-core on real pages and checks every template by file and line. |
| 3 | Fix the missing focus styles. | Focus before and after on the image button; the CSS diff; 0 → 5.2:1 | The fix happens at the source: a clipped focus ring on image buttons now shows at five to one. |
| 4 | What can only a person check? | The report's human-review checklist | And it lists what only a person can verify: alt texts, the keyboard, a screen reader. |
| 5 | | The drafted statement (German); the clone line typing | WCAG 2.2 AA, traced to the source, with a statement drafted in German for this site. Open source: clone the skills. |

### skills-content-modelling

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The saved teaser in the page module, the title over it | New content types, imported records and translations, and not one broken relation: four skills for the data side of TYPO3 version 14. |
| 2 | A teaser: headline, image and link. | The config file; the element in the wizard; filled in and saved | Ask for a teaser element. The agent defines it in one config file, and it is in the editor's wizard at once. |
| 3 | Build a page tree from this spreadsheet. | 490 rows → 576 pages, 0 errors; the page tree; 0 stale page references | 576 pages from a spreadsheet go through the DataHandler, so the reference index and the page tree stay right. |
| 4 | Editors see raw field names. | The form before and after; the XLIFF 2.0 diff; 0 duplicate ids | It fixes labels and XLIFF files: real labels instead of field names, and no duplicate ids. |
| 5 | Tag our news archive. | 55 tags; 1,251 of 1,255 news tagged; the tags on a record | And it tags a news archive too large to tag by hand: 1,251 of 1,255 articles. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### skills-design-system

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The generated style guide, the title over it | A design system only helps when it reaches the content elements. These four skills take it there. |
| 2 | Do our elements use hard-coded colours? | The colour scan: 244 elements, 0 raw colours; the preset clip after the reseed | All 244 elements run on semantic tokens, not one raw colour. Switch the preset or go dark: every element follows. |
| 3 | Build a style guide for this site. | The page; design.md, tokens.json, the one-page PDF; the token audit | The agent builds a living style-guide page in your site, with design.md, tokens.json and a one-page PDF. |
| 4 | Set up the frontend build. | The Vite build's output; the page loading the built files | It sets up Vite for the sitepackage, because TYPO3 version 14 no longer bundles frontend assets itself. |
| 5 | Our extension icon ignores dark mode. | The site package icon before and after, light and dark; the check FAIL → PASS | And it redraws extension icons in the version 14 line style, visible in light and in dark mode. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### skills-editor-experience

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The headline typed on the page in the Visual Editor, the title over it | Editors want to click into the page and type. Four skills let your coding agent set that up in TYPO3 version 14. |
| 2 | Editors want to type on the page. | The template's change; click, type, save; the record updated | Templates are prepared for the Visual Editor: click the headline, type, save. The record is updated. |
| 3 | Prepare content for a launch date. | A workspace: changed, ready to publish, published at the launch date | Content is prepared in a workspace, reviewed, and published on its launch date. |
| 4 | The Records module is a plain table. | Grid, compact and teaser views | Records appear as cards, compact rows or teasers, set in TSconfig, with nothing in the core patched. |
| 5 | Add a timestamp button to the editor. | The preset; the button in the editor; saved | And the rich-text editor gets its own preset and plugins: here a button that inserts the time. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### skills-search-seo-agents

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The JSON-LD next to its record, the title over it | A site has to be found three ways now: by search engines, by its own search and by AI agents. Four skills cover all three. |
| 2 | Check our language versions for Google. | canonical and hreflang of both versions; the sitemap | For search engines: sitemaps, canonical URLs, hreflang and meta tags, starting where the symptom shows. |
| 3 | Add structured data to the news pages. | The record, its JSON-LD, the schema check: 1 error, fixed, 0 | Structured data is built from the records that render the page. The schema check found one error; now none. |
| 4 | Why does the search miss new pages? | The queue: 115 pages never indexed; the workers' last runs | For your own search: Apache Solr, from indexing and facets to finding why a queue is stuck. |
| 5 | Let agents use our contact form. | The tool definition in Chrome; the form filled, consent empty, nothing sent | For agents: forms become typed WebMCP tools. Chrome runs the tool and fills the form; a person sends it. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

### skills-security-operations

| # | Ask (typed) | Answer (real result) | Voice |
|---|---|---|---|
| 1 | | The rights audit's findings, the title over it | Editors with exactly the rights they need, on an installation that is hardened and runs the right jobs: four skills for operators. |
| 2 | Harden this installation before go-live. | The checks 6 of 13 → 0; trusted hosts, two-factor, CSP; 5 queries with bound values | The agent hardens TYPO3 version 14: trusted hosts, two-factor sign-in, a content security policy, queries with bound values. |
| 3 | Audit our editor groups. | The audit of the lab: 3 groups, 0 leaves, 56 findings | It audits editor groups and rights. Our own lab fails: three groups, no leaves, 56 findings. |
| 4 | Which Scheduler jobs are we missing? | The task list: 8 late, 7 ungrouped, 3 baseline tasks missing | It finds Scheduler jobs that are missing, late or ungrouped: in our lab, eight late and seven without a group. |
| 5 | Score this project. | 40 %, 41 rules failing, per section | And it scores the project against a gold standard: our DDEV lab reaches forty percent. |
| 6 | | The clone line typing | Open source. Clone the skills, and help us improve them. |

## Still open after round 2

- accessibility 4: the `typo3-a11y` patterns are still not applied; the beat shows the checklist only (line changed
  accordingly).
- editor-experience 4: the custom Timeline view still does not appear; the line names only what works.
- The feature-tabs panel's invisible focus (found in round 2) is not fixed.
- Closing check of round 2: all 147 files referenced by the six manifests exist; no secret, token, hash, home path or
  owner host name in my footage text, gzip or PDF; no F1 scratch project left.
