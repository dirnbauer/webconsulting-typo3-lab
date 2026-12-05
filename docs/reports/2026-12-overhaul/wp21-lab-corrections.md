# WP21: lab corrections after the film captures and the reseed (2026-12-05)

Lab: DDEV `webconsulting-typo3-lab`, TYPO3 14.3.12, PHP 8.5, branch `overhaul/2026-12`. Snapshot before the first
change: **`wp21-before-2026-12-05`** (19:38). Logs and before/after files: `~/lab-backups/2026-12-05/wp21/`.
Pictures: `img-wp21/`. Nothing committed, pushed or tagged; nothing sent to production or to any outside service;
no Composer run, no `lab-update`, no full reseed, no full `cache:flush` (see item 6). Content changed only through
its sources and the seeder that owns them. Backend checks ran as a one-run admin `wp21-check` (created with
`backend:user:create`, random password never printed, removed after each run with its sessions and locks).

The hand-off file for the film worker, `~/lab-backups/2026-12-05/wp21-pictures-ready.txt`, was written at 20:10
after items 1 to 3.

## Summary

| # | What was wrong | What changed | Proof |
|---|---|---|---|
| 1 | The lab offered a download on the home hero, four CTA buttons, a benefit card and `/downloads/`, in four languages | Desiderio's showcase sources and `downloads-page.json`: "Request a demo" / "Request a copy" to the callback form, `/downloads/` says the lab runs online and a copy is on request; new translation fragments; seven pages reseeded and translated | 0 offers in the rendered pages and in live rows; screenshots 4 languages × light/dark × 390/1280; Desiderio test |
| 2 | "Connection check: Warning" | Nothing: the warning is right for a local DDEV lab (two checks, explained below) | module screenshot and the check's code |
| 3 | Suggestions offered `accessibility.md`, `accessible_alternative_available`, `lab.ddev.site`, `typo3_conf_vars` … | Listener `SuggestOnlyWords`: Solr `facet.matches` keeps word-like terms only; Desiderio's suggest script maps `tx_nrllm_skill` to "Skills" (not built yet) | five prefixes × four languages before/after; unit test |
| 4 | Stale locks (4) with the owner's name; one live lock | Stale locks removed; the cleanup's `transient` step clears recent locks of users without a live session; `lab-update` runs that step | before/after rows; unit test |
| 5 | Live search slow; groups added up to 60 of 61 | Measured: no code defect, the slowness is a cold page cache; `legal-impressum` given the group `security-operations`; the catalogue build and test fail loudly on a skill without a group | timings; Solr facet 61 = 61; Skillflow tests |
| 6 | Cold bootstrap 500 (`TypeError`) | Not reproduced (load never fell below 8); analysis points at OPcache, not at lab, own or Core code; workaround: system caches warmed from the CLI after every lab flush | logs, trace, OPcache counters; description below |
| 7 | Leftovers of the reseed | Payloads corrected, conflicting German description removed, page translations now follow "exclude" fields (sr-only title and theme preset), paywalled page kept out of Solr, no link target "terms" | dry runs 0 changes; 4 languages; Solr 0 failed; seed without warning |
| 8 | "Form Studio" comment; typed Visual Editor versions; soft-deleted rows | Comment already fixed (`fe3055a0`); token `{{installed:…}}` rendered from Composer; cleanup run at the end (see "Final cleanup") | pages show 1.12.0 in four languages |

## 1. The lab no longer offers a download

### Where the offer came from

| Source | What it wrote | Rendered on |
|---|---|---|
| `packages/desiderio/Classes/Data/StyleguideShowcasePages.php` | home hero primary button "Download the demo" → `{{page:downloads}}`; home CTA banner; the adopted hero of `/downloads` ("Free download", "Get install script" → `fileadmin/_downloads/install.txt`) | `/`, `/downloads/` |
| `…/Showcase/ShowcaseHubPages.php` | `/resources` hero button; `/product` CTA banner "Try every element on your own machine"; `/resources` abstract and description ("the demo to download") | `/resources`, `/product` |
| `…/Showcase/ShowcasePricingPages.php` | `/pricing/how-we-earn` hero secondary button | `/pricing/how-we-earn` |
| `…/Showcase/ShowcaseFeatureDefinitions.php` | `/ai` CTA "Try the AI tools on your own copy … Download the demo site"; alt text of the home-hero screenshot ("download and pricing buttons") | `/ai`, feature pages |
| `…/Showcase/ShowcaseAudiencePages.php` | benefit card "Live demos for prospects" → `{{page:downloads}}` | `/target-groups/for-freelancers` |
| `Build/Scripts/lib/downloads-page.json` (lab) | page 1423 title "Downloads", nav title "Download the demo", the text with the four file links (`install.txt`, `db-public.zip`, `fileadmin-public.zip`, `snapshot-readme.txt`) | `/downloads/` in four languages |
| translation memories (`Translations/desiderio/*.json`) | the translations of all of the above | de, zh, hu |

The four dead links to `fileadmin-public.zip` were the ones in the `/downloads/` text (en, de, zh, hu).

### What the pages say now

The target is the one the product pages' "Book a call" buttons use: `{{page:desiderio-powermail/callback}}`
(page 796, `/desiderio-powermail/callback/`, German `/de/desiderio-powermail/callback-de/`).

| Place | Before | After (en) | de / zh / hu |
|---|---|---|---|
| Home hero, primary | Download the demo | **Request a demo** | Demo anfragen / 申请演示 / Bemutató kérése |
| Home CTA banner | "… Download it and run it on your own machine." / Download the demo | "… Click through it here; a copy or a guided demo is available on request." / Request a demo | formal German |
| `/resources` hero | Download the demo | Request a demo | |
| `/resources` abstract, description | "… and the download", "… the demo to download" | "… demo forms and a usability talk.", "… free to click through … A copy on request." | |
| `/product` CTA | Try every element on your own machine / Download this complete demo site … | **Click through every element** / "All 244 elements and every extension run in this lab online. A copy for your own DDEV, or a guided demo, is available on request." | |
| `/ai` CTA | Try the AI tools on your own copy / Download the demo site, add your own provider key … | **See every AI tool at work** / "Each AI tool runs in this lab; click through them online. A copy for your own provider key, or a guided demo, is available on request. There is no AI fee from us." | |
| `/pricing/how-we-earn` hero, secondary | Download the demo | Request a demo | |
| `/target-groups/for-freelancers` card | "Seed the demo site on a test DDEV project …" → downloads | "Send the prospect a link to this live demo site, or book a guided demonstration with us. …" → callback | |
| `/downloads/` (page 1423; slug kept so old links still answer) | Downloads / Download the demo / Free download / Run the whole lab on your laptop / install script | title **A copy of the lab**, nav **Copy on request** (still hidden from the menu), hero "On request / A copy of the lab, on request / The whole lab runs online … available on request." with **Request a copy**; text "No download, but a copy on request": the lab is not offered as a download any more, everything runs online, a copy or a guided demonstration on request (link to the callback form, `t3://page?uid=796`), and why a copy needs a call (Powermail 14 from in2code's Early Access Packagist, two packages from the private GitLab) | Eine Kopie des Labors / 实验室副本 / A labor másolata |

New translation memory fragments `Translations/desiderio/{de,zh,hu}.d/lab-on-request.json` (20 entries each; German
with "Sie"). The memory test requires identical links in every language, so the page text links with
`t3://page?uid=796`; TYPO3 resolves it per language (checked: `/de/…/callback-de/`, `/zh/…`, `/hu/…`).

### How it was applied

`sitepackage:apply-downloads-page Build/Scripts/lib/downloads-page.json 505`, then
`desiderio:styleguide:seed --pages=/,/product,/ai,/resources,/pricing/how-we-earn,/target-groups/for-freelancers,/downloads`
(7 pages, 54 elements), then what a page reseed removes, each first as a dry run with 0 changes:
`films:seed --film=ai,lab-overview,how-we-earn` (only these three films, whose fixtures were unchanged; the other
films' fixtures hold the film workers' work in progress and were not touched), `seed-netresearch-talk`,
`seed-typewright-connector`, `seed-poppy`, `home:stage-wall`, `classic-text:convert`; then
`content:translate --site=desiderio --pages=505,985,1423,2228,2229,2232,8341 --fail-on-missing` (0 missing), the
`pages` cache group, and the seven pages re-indexed in Solr (queue worker of site 505, 0 errors). Element lists of
the pages before and after are the same apart from the changed texts.

### Proof

- Rendered pages: 0 mentions of "Download the demo", "Demo herunterladen", "下载演示", "Demó letöltése",
  `install.txt` or `_downloads` on `/`, `/downloads/`, `/ai/`, `/resources/`, `/product/`, `/pricing/how-we-earn/`,
  `/target-groups/for-freelancers/` in en, de, zh, hu; every page links the callback form in its language.
- Database: the only rows that still carry the old texts or `uid=1423` links are soft-deleted rows of the previous
  generation (removed by the final cleanup).
- Pictures: `img-wp21/before-1-home-1280-light.png`, `before-1-downloads-1280-light.png`; after:
  `img-wp21/item1/after-{home,downloads,de,de-downloads,zh,zh-downloads,hu,hu-downloads}-{390,1280}-{light,dark}.png`
  (32). Dark mode is set the way the site does it (`localStorage d-theme`).
- Test: Desiderio `StyleguideHomeContentTest::testNoShowcaseDefinitionOffersTheLabAsADownload` (no showcase source
  contains `{{page:downloads}}`, `fileadmin/_downloads`, "Download the demo" or `install.txt`; the home hero and the
  adopted `/downloads` hero link the callback form); the resources test updated to the new button.
- `Build/Film/data/features.json` regenerated with its own exporter (`export-features.php`); it no longer contains
  "Download the demo".
- `docs/ddev-bootstrap.md`: a note that the public download is withdrawn and which commands would bring it back.

### Not changed, on purpose or because it belongs to others

- `make-public-snapshot.sh`, `lib/public-snapshot.sh`, `lib/make-zip.php`, `lib/scan-snapshot.php`, `install.sh`
  and the `publish-snapshot` action stay as they are (owner's decision).
- Film narration: `Fixtures/Films/lab-overview` (close line "Download the whole lab and run it on your laptop.") and
  `Fixtures/Films/ai` ("Try the AI tools on your own copy …") still say it in sound and captions. The film workers'
  remakes (`films/remake/lab-overview.mjs`, `ai.mjs`) already close with "Click through the lab, or ask us for a
  demonstration"; the fixtures change when they render and `films:seed` those films. The old scripts
  `films/lab-overview.mjs`, `films/hubs.mjs` and `Build/Film/README.md` (examples) still have the download line;
  they are the film workers' files and are not run by any seeder.
- `docs/plans/*`: dated plans, kept as the record of what was planned.
- `public/fileadmin/_downloads/snapshot-readme.txt` is still there locally (only `install.txt` and `db-public.zip`
  were removed). Nothing links to it any more; whether it goes is the owner's call (see the publish steps below).
- Developer tools content (`Data/Content/developer-tools/`, `sitepackage:seed-developer-tools`): no download offer
  found there (its "on your own machine" lines are about local models).

### Would a normal publish step put the files back or publish the old page again?

Read in `Build/Scripts/sync-coolify.sh`, `.gitlab-ci.yml`, `Dockerfile.coolify`, `docker-compose.coolify.yml`,
`docker/coolify/entrypoint.sh`:

| Step | Files in `fileadmin/_downloads` | `/downloads/` page |
|---|---|---|
| GitLab CI (`web-image`, `solr-image`, `deploy-production`) and `sync-coolify.sh deploy` | no: images carry code only; `fileadmin` is the volume `typo3_fileadmin`; the entrypoint runs no content seeder that touches either | no |
| `sync-coolify.sh publish-snapshot --confirm` | **yes, by design**: builds and publishes all of them from the live data | no |
| `sync-coolify.sh publish-downloads-page --confirm` | no | **yes**: applies `downloads-page.json`; since today that is the "copy on request" text, so it no longer publishes the old page. Its closing line used to say "run publish-snapshot too if you have not"; it now says the page links to no files and not to run `publish-snapshot` unless the offer is back |
| `sync-coolify.sh push --confirm` | **yes, whatever is in the local `public/fileadmin/_downloads`** (today only `snapshot-readme.txt`), because it replaces the live fileadmin wholesale; after a local `make-public-snapshot.sh` it would publish the whole snapshot | **yes, the local state** (now the "copy on request" page) |
| `pull` | (copies live to local) | |

To make it impossible rather than documented: `publish_snapshot()` could refuse unless an explicit switch is set
(for example `TYPO3_LAB_PUBLISH_DOWNLOADS=1`), `make-public-snapshot.sh` could default to an output folder outside
`public/` (it already has `--out`), and `push` could exclude `fileadmin/_downloads` from its tar. None of this was
changed (production scripts; the owner may bring the offer back in a protected form).

## 2. MCP server: "Connection check: Warning"

The module (`hn/typo3-mcp-server` 0.9.8, `McpConnectionDiagnosticService::runChecks()`) runs ten server-side
checks and shows the worst status. In this lab (`img-wp21/item2-mcp-connection-check.png`):

| Check | Status | Why |
|---|---|---|
| Public site URL | **Warning** | `$GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyBaseUrl']` is not set (a setting of this extension, not of the Core), so the module uses the request host, `https://webconsulting-typo3-lab.ddev.site`. That is the right URL here; the warning means "a client behind a different host might get a wrong URL". Production does not set it either. |
| MCP HTTP endpoint | OK | `/mcp` answers 401 (authentication required) |
| OAuth authorization / protected-resource metadata | OK | both `.well-known` documents answer and name `/mcp` |
| Authorization header | Info | the header test is off (`enableMcpAuthHeaderDiagnostic = 0`) |
| Workspace | OK | three workspaces |
| Tools | OK | 69 registered |
| Local CLI | OK | DDEV project, `ddev exec` |
| **Internet reachability (Claude)** | **Warning** | the host resolves to a private address (192.168.97.7 inside the container, 127.0.0.1 on the Mac), so a cloud-hosted client such as Claude.ai cannot reach this lab. True for every local DDEV lab. |
| Your access tokens | Info | the checking user has no token (Claude via OAuth, Cursor and Codex need none) |

**The warning is right and means exactly this: the lab is only reachable from this machine, so only local MCP
clients (Cursor, Codex, Claude Code through `ddev exec … mcp:server`) can connect; a client in the cloud cannot.**
It does not mean that no client is connected; the check does not look at connections. The lab is not wrong, so
nothing was changed. Setting `reverseProxyBaseUrl` to the DDEV URL would turn the first check green but leave the
overall status at "Warning" (the reachability check stays), and it would change the issuer the module's OAuth
metadata announces while other agents use the local MCP server; not done.

## 3. Search suggestions

**Why.** EXT:solr suggests the terms of the field `spell` that start with the typed prefix (`facet.prefix`,
`plugin.tx_solr.suggest.suggestField = spell`). `spell` is a copy of `title`, `subTitle` and `content`
(`textSpell`, StandardTokenizer: it keeps `accessibility.md` and `typo3_conf_vars` as one token). Skillflow's index
queue puts the whole SKILL.md into `content` (`SkillflowSolr/setup.typoscript`, `content = body + description`), so
the typo3-a11y skill brings `accessibility.md`, the WCAG skill `accessible_alternative_available`; code blocks on
pages bring `typo3_conf_vars`, `lab.ddev.site`, `labels.xlf`, `skills.git`.

**What changed.** The content stays searchable (a visitor searching for "ddev" still finds the pages); only the
suggestions are narrowed. New listener `site_package/Classes/EventListener/SuggestOnlyWords.php` on EXT:solr's
`AfterSuggestQueryHasBeenPreparedEvent` adds `facet.matches = \p{L}[\p{L}\p{N}]*(?:-[\p{L}\p{N}]+)*`: a term must
be a word (letter first, letters and digits, hyphenated parts). File, field and host names, `skill's` and pure
numbers are left out. Test `SuggestOnlyWordsTest` (16 cases, German, Hungarian and Chinese words included). No
schema change, no re-index needed. The DI cache group was flushed and warmed from the CLI for the new listener.

Second finding: "Top Results" labelled a skill with its table name. Desiderio's suggest script
(`Resources/Public/Js/desiderio.js`, `createContentTypeLabels()`) mapped `tx_skillflow_skill`, but skills are
indexed as `tx_nrllm_skill`. One line added. **Not built:** the script is bundled by Vite
(`Components.entry-*.js`), and a build now would also ship other workers' uncommitted Desiderio CSS changes into
the lab; the label changes with the next `vite build`.

**Before and after** (Desiderio site, 10 suggestions; before = the same facet query on the cores without the
filter, after = `/…/suggest.json` as the browser calls it):

| Language, prefix | Before | After |
|---|---|---|
| en `acces` | accessibility, access, accessible, **accessibility.md, accessible_alternative_available** | accessibility, access, accessible |
| en `skil` | skill, skills, **skill.md**, skillflow, **skill's**, skillspector, **skillflow.git, skills.git, skills.md, skills.sh** | skill, skills, skillflow, skillspector |
| en `typo` | typo3, typoscript, typography, **typo3_conf_vars**, typoscriptfrontendcontroller, typo3conf, typographic, typo, **typo3_12, typo3_13** | typo3, typoscript, typography, typoscriptfrontendcontroller, typo3conf, typographic, typo, typo3bestpractices, typo3camp, typo3lib |
| en `form` | form, forms, format, formats, formatting, **form's**, formal, formengine, **form’s, form_definition** | form, forms, format, formats, formatting, formal, formengine, formation, formatted, formatter |
| en `lab` | lab, labels, label, **lab's, lab’s**, labelled, labs, **labels.xlf, lab.ddev.site, lab.webconsulting.at** | lab, labels, label, labelled, labs, labelledby, labelservice |
| de `acces` / `lab` | … **accessibility.md, accessible_alternative_available** / … **labels.xlf, lab.ddev.site, lab.webconsulting.at** | access, accessibility, accessible / labor, labels, lab, label, labs, labors, labelled, labelledby, labelservice |
| zh `form` / `lab` | … **form_definition, format.md, formats.md** / … **labels.xlf, lab.ddev.site, lab.webconsulting.at, label.xlf** | form, forms, format, formats, formatting, formengine, formation, formatted, formed, formerly / lab, labels, label, labs, labelled, labelledby, labelservice |
| hu `skil` / `typo` | … **skill.md** … / … **typo3_conf_vars**, **typo3_12** | skill, skills, skillek, skilleket, … / typo3, typoscript, typoscriptet, typography, … |

All 20 lists (four languages × five prefixes) before and after: `~/lab-backups/2026-12-05/wp21/03-suggest-before.txt`,
`03-suggest-after.txt`. Left: class names written as one word (`typoscriptfrontendcontroller`, `labelservice`) are
words to the tokenizer; they come from pages and skills that name them.

## 4. Stale record locks

**Before** (`sys_lockedrecords`, 20:15): five rows. 295 (user 77, deleted, scheduler task 9, 4 Dec), 348 (user 82,
deleted, `tt_content` 1723), 352 and 354 (user 1 "admin", real name the owner's, Powermail forms 2171 and 2177,
which no longer exist), 729 (user 1, form 2232 "Appointment request", 20:15:14).

**What left them.** Powermail Studio's editor locks a form while it is open (`Access::lock()`) and, before today's
fix (`7ca31e0` "Close releases the lock", then `pagehide` in `app.js`), never released it. TYPO3 shows a lock for
two hours. The name is the owner's because film and journey captures run as `admin` (uid 1): its only session is a
fixated, IP-unbound session from `Build/Film/backend-session.php` (`ses_iplock = [DISABLED]`), refreshed again at
20:15 while a capture had the editor open. That last lock (729) belongs to a live session and was correctly kept.

**What changed.** `CleanupPlanner::transient()` has a second lock rule: a lock younger than two hours whose backend
user has no live session (no `be_sessions` row newer than `BE.sessionTimeout`) is removed; frontend locks
(`userid = 0`) and locks of live sessions stay. `lab-update` now runs the `transient` step with its cleanup (it also
removes expired sessions and preview links, old abilities traces, processed-file rows without file).
Test: `CleanupPlannerTest::testWorkspacesAndTransientRows` (locks of a live session, a user without session, an
expired session, a frontend lock).

**After** `sitepackage:db:cleanup --execute --step=transient` (report `var/db-cleanup/wp21-transient.md`): 4 locks
removed (plus 22 expired frontend sessions and 2 processed-file rows); left: 729, live. Tables in
`~/lab-backups/2026-12-05/wp21/04-locks-{before,after}.tsv`.

**For the owner:** while captures log in as uid 1, every lock they leave says "Kurt Dirnbauer is editing" for up to
two hours. The film tools already have one-run admins (`footage/_tools/with-film-admin.sh`); using them, or a
neutral real name on the account the captures use, removes the name from such pictures.

## 5. Skill finder

### Time

Measured today (load 13 to 25 the whole time; no quiet moment came):

| Case | Time |
|---|---|
| Server, `GET /ai/agentic-skills/find/?tx_solr[q]=…`, page cache warm, new and repeated queries | 0.18–0.44 s |
| Server, the same page right after its own page cache was cleared | 1.4 s, then 0.8, 0.5 |
| Server, first request after the whole `pages` cache group was flushed (as the seeders and the reseed do) | 5.2–9.0 s |
| Browser, anonymous, Chromium: last key to results swapped (debounce, request, `DOMParser`, swap) | 0.27–0.29 s (request 0.18–0.23 s) |
| Browser, logged-in admin | 0.60–0.67 s |
| Browser, logged-in admin with the admin panel open | 0.69–1.04 s |

The script fetches the whole result page (about 290 KB) and swaps the results region; parsing and swapping cost
under 50 ms. **There is no defect in the finder.** The 4 to 6 s of the F6 capture are what any page costs while the
page caches are cold, and today they were cold again and again (every seeder that flushes, the reseed, and until
WP4c's fix the `core` flushes of Powermail Studio's settings writes); under load it multiplies. Nothing was changed.
A lighter response (a page type that renders only the results region) would cut the cold case but is a change to
Skillflow's design, not a correction; left to its owner.

### Count

The other worker's finding is confirmed: `typo3-skills.yaml` has 61 skills; `legal-impressum` had `group: ''`
(its catalogue test even asserted "not featured, no topic"), so the twelve groups added up to 60. No skill is in two
groups. The skills README puts its "Beyond TYPO3" skills under the topic they serve (design guidelines under design
system, ADRs and the idea blog under release); an Impressum is a duty of running a site, next to hardening, rights
and scheduled jobs, so it now belongs to **`security-operations`** (7 skills).

Changed in Skillflow (branch `translations-zh-hu-2026-12`): `Resources/Private/Catalog/typo3-skills.yaml` (the
group), `Build/Scripts/refresh-skill-catalog.php` (writes the file, then exits 1 and names every skill without a
known group), `Tests/Unit/Catalog/SkillCatalogTest.php` (every skill has a known group; the group counts add up to
the total; `legal-impressum` is in `security-operations`). Proof with the old file: "61 skills, groups add up to 60,
without group: legal-impressum"; new file: 61 and 61. Skillflow unit suite 124 OK, PHPStan 0 errors.
`skillflow:solr:index` re-indexed the 61 skills on both sites (0 failed); Solr facet `skillGroup_stringS`: 61 =
4+4+5+6+4+7+5+3+4+7+5+7, none missing; the finder shows the same twelve counts.

### After the skills collection's release 1.1.0

Nothing was regenerated now. What depends on the collection:

1. `typo3-skills.yaml`: the facts (`evals`, `updated`, owner, licence) via
   `php Build/Scripts/refresh-skill-catalog.php Resources/Private/Catalog/typo3-skills.yaml <checkout at 1.1.0>`
   (it now fails if 1.1.0 adds a skill without a group). The install lines at its top (`install.all`, `skill`,
   `pack`) are written by hand: `install.all` runs `./install.sh` inside the clone, which with 1.1.0 installs for the
   user only; decide whether it should name `--project <folder>`.
2. The skill records: `skillflow:skills:sync` (new bodies, e.g. the corrected `typo3-content-blocks`; new skills
   come disabled), then `skillflow:solr:index`.
3. Desiderio `ShowcaseSkillPages.php` (lines 373–403: the install block with `./install.sh --client …`,
   `--user-only`, `--project-only`) and the screenshot alt text in `ShowcaseFeatureDefinitions.php` (line 1346),
   then a styleguide reseed and translation of `/ai/agentic-skills` and its subpages.
4. The agentic-skills film, if it shows the installer (film workers).

## 6. Cold-bootstrap error

**What the logs hold.** `sys_log` and `var/log/typo3_949ea306c3.log`, 18:38:00–18:38:17 (WP4c's stress test),
four times, backend AJAX requests (`/typo3/ajax/powermail-studio/release`, `/typo3/ajax/agentation/api/proxy`):

```
TypeError: FormPersistenceManager::__construct(): Argument #3 ($eventDispatcher) must be of type
Psr\EventDispatcher\EventDispatcherInterface, TYPO3\CMS\Adminpanel\Service\EventDispatcher given
#0 GeneralUtility.php(2960): FormPersistenceManager->__construct()          (makeInstanceForDi)
#1 DependencyInjectionContainer_e9f3ce611470c7e1.php(49529): makeInstanceForDi()
#2 …getFormPersistenceManagerService() ← getDataStructureIdentifierListenerService()
#5 ListenerProvider->getCallable() … #8 Adminpanel\Service\EventDispatcher->dispatch()
#9 FlexFormTools.php(186) … #12 TcaSchemaBuilder … #14 TcaSchemaFactory->rebuild() … #15 Bootstrap::init() (line 160)
```

and once at 16:58:26 (frontend, end of the reseed's flush): `PageLinkBuilder::generateUrlForPageWithSiteConfiguration():
Return value must be of type Psr\Http\Message\UriInterface, TYPO3\CMS\Core\Http\Uri returned`.

**What it is not.**
- Not the admin panel being open: the container always aliases `Psr\EventDispatcher\EventDispatcherInterface` to
  `TYPO3\CMS\Adminpanel\Service\EventDispatcher` (EXT:adminpanel `Services.yaml`), through Core's
  `ServiceProvider::provideFallbackEventDispatcher()`; the failing requests were backend requests.
- Not a wrong injection: `Adminpanel\Service\EventDispatcher extends Core\EventDispatcher\EventDispatcher`, which
  `implements Psr\EventDispatcher\EventDispatcherInterface`; the compiled container passes exactly that object; in
  every process I could run it is `instanceof` the interface. Likewise `Core\Http\Uri` implements `UriInterface`.
  Both errors claim that a TYPO3 class does not implement a PSR interface it does implement.
- Not lab or own code: no class alias, stub or second copy of these classes is on the lab's autoload path (one copy
  of `psr/event-dispatcher` exists in `packages/skillflow/Build/Tooling/…/vendor`, not autoloaded by the lab).

**Reproduction attempts.** A full `cache:flush` was never allowed: the 1-minute load stayed between 11 and 52 from
19:38 to the end, and film renders and Playwright runs were active throughout. Instead, TYPO3 was bootstrapped cold
in a separate process with its own empty `var/` (`TYPO3_PATH_APP` pointing to a temporary folder linking the lab's
`config`, `vendor`, `public`, `packages`): CLI and backend request type, OPcache on with its own file cache, memory
1024 and 128 MB: **every cold bootstrap succeeded** and the dispatcher was `instanceof` the interface (with 64 MB
OPcache refused to start). So the error needs the web server: concurrent PHP-FPM workers.

**What points at OPcache.** Web OPcache (`.ddev/php/performance.ini`): 1 GB shared memory, `opcache.file_cache =
/tmp/opcache`, `max_wasted_percentage` 5 %. `opcache_get_status()` at 20:20: **85 out-of-memory restarts** since
PHP-FPM started at 06:01, the last at 20:19; 494 MB used, 104 MB wasted. A cold rebuild writes a new
`TcaSchema_*.php` of about 300 MB (measured: 298,579,884 bytes) and other cache files, the old compiled copies
become waste, and OPcache restarts. Both TypeErrors happened right after cache flushes (16:58 end of the reseed's
flush, 18:38 the stress test's `core` flushes), i.e. during cold rebuilds with OPcache restarts and many parallel
requests. A class whose interface link points at a different class entry than the one the type check resolves is
the known failure mode of OPcache's inheritance cache across restarts and the file cache. That is a hypothesis
from the evidence, **not reproduced**; it would make this a PHP (OPcache) defect, not a TYPO3 Core one.

**Workaround in the lab (done).** After its cache flush, `lab-update` and `lab-db-cleanup` now run
`cache:warmup --group system` on the command line: the TCA schema, the DI container and `ext_localconf` are built
by one CLI process before the first web request (the Solr re-index's page requests come next in `lab-update`).
Checked in the isolated `var/`: the warmup writes `TcaSchema_*.php` (299 MB) and the other system caches. WP4c had
already stopped Powermail Studio from flushing `core` on every settings write.

**How to reproduce, for the owner (not done here).** On a quiet lab (no captures, load below 8):
1. `ddev exec vendor/bin/typo3 cache:flush` (no warmup);
2. at once, 20 parallel requests with a backend session, half to `/typo3/ajax/…` routes, half to frontend pages
   (for example `xargs -P 20 curl -s -o /dev/null -b "be_typo_user=…" < urls.txt`);
3. `grep -c 'EventDispatcher given\|Uri returned' var/log/typo3_*.log`; repeat 5 times.
Then the same with `opcache.file_cache` removed from `.ddev/php/performance.ini` (and `ddev restart`), and once
with `opcache.memory_consumption = 2048`. If the error disappears with either, it is OPcache; a smaller safe lab
setting would then be to drop the file cache in DDEV (it only speeds up cold starts of new PHP-FPM processes).
Nothing was reported outside.

## 7. Leftovers of the reseed

1. **`pagets__DesiderioBlog`.** `blog-classico/translations-en.payload.json` and `translations-zh.payload.json`
   set it in four places each; now `pagets__DesiderioBlogClassic`. Dry runs: 0 updates (the database already had
   the right value). The other two payloads that contain the old name (`blog-classico/` and `v14-blog/
   page-template.payload.json`) have it only as `expect`, the value they migrate from; correct, kept.
2. **Astryx theme overview, German description.** The October repair payload
   `astryx-themes/translations-de.payload.json` no longer sets `description` (its `_note` says the memory is the
   source). Dry run: 0 updates, 26 unchanged.
3. **Visible page title on translated feature pages.** Cause: `SiteTranslator::planPage()` copied texts, `hidden`
   and `nav_hide`, but not the fields TCA declares the same in every language (`l10n_mode = exclude`); records got
   them (`planRecord()`), pages did not. A translation kept the value it had when it was made. Fix: one helper,
   `SiteTranslator::excludedScalarChanges()`, used for pages and records. Test `ExcludedScalarFieldsTest::
   testAPageTranslationGetsTheOriginalsExcludedValues`. The site-wide dry run found 14/13/14 page translations:
   `tx_desiderio_h1_sronly` 0→1 on `/features/blog`, `/features/records-list`, `/features/astryx` (3 languages),
   and a **second defect of the same cause**: `tx_desiderio_shadcn_preset` empty on the translations of the ten
   `/content-types/…` chapter pages and `/ai/agentic-skills/find/skill` (de, hu), so the translated chapters showed
   the site's default theme instead of the chapter's (Desiderio's TCA comment says translations must follow).
   `content:translate --site=desiderio --tables=pages --pages=<those 14>`; afterwards the site-wide dry run for
   pages reports 0. Rendered: `/de|zh|hu/features/blog`, `/hu/features/records-list`, `/de/features/astryx` have one
   h1, sr-only; `/de/content-types/people-team` uses `citrus`, `/zh/…/content-editorial` `aurora`, `/hu/…/
   hero-landing-intros` `lagoon` (before: `b0`, visible h1). Pictures `img-wp21/item7/` (features/blog and
   people-team, four languages, light/dark, 390/1280).
4. **Blog item that failed to index.** Page 82 of Blog classico ("Wintersachen richtig verstauen", and its en/zh
   translations) is the only page behind the x402 paywall demo. The paywall answers 402 to the indexer's request,
   EXT:solr then reads `$GLOBALS['TYPO3_REQUEST']` that was never set (`Typo3PageContentExtractor.php:154`, logged
   11:38 and 16:07) and reports "Indexing returned false". Paid text should not be in a public full-text index
   either. New `site_package/Configuration/Sets/Blog/setup.typoscript` appends `AND tx_x402_paywall_enabled = 0` to
   the pages queue's `additionalWhereClause`. `sitepackage:solr:reindex --site=15 --index`: 51 indexed, **0 failed**,
   page 82 not queued.
5. **Link target "terms".** Desiderio's Visual Editor inline demo (`ShowcaseVisualEditorInlinePage.php`, element
   "legal links") linked Privacy, Terms, Imprint; the site has Imprint, Privacy and Accessibility pages and no terms.
   Now Privacy, Imprint, Accessibility (as Desiderio's own legal footer). Page `/content-types/visual-editor-inline`
   reseeded (23 elements, all its own) without the warning, translated (0 missing); links resolve in four languages
   (German: `/de/barrierefreiheit/`).

## 8. Small things

- **"Form Studio" comment:** already corrected in commit `fe3055a0` (`ReseedHistorySwitch`: "Powermail Studio");
  `git grep -i "form studio" -- packages/site_package` finds nothing. `CHANGELOG.md` and `docs/plans` keep the old
  name as history.
- **Visual Editor version.** Installed: `friendsoftypo3/visual-editor` 1.12.0. Typed numbers: the v14 blog post on
  Visual Editor Enhancements ("checked against a named Visual Editor version, currently 1.10.3") and Desiderio's
  feature FAQ on `/features/visual-editor` ("Version 1.6 was checked on TYPO3 14.3.10 with Visual Editor 1.10.4"),
  in four languages. New listener `site_package/Classes/EventListener/InstalledVersionTokens.php`
  (`AfterCacheableContentIsGeneratedEvent`): `{{installed:vendor/package}}` in a page becomes Composer's installed
  version (`InstalledVersions`); a token for a package that is not installed stays visible for the crawl. The text
  is the same in every language, so the memories need no new entry on an update. Test `InstalledVersionTokensTest`.
  Texts now: "… Each release is checked against a named Visual Editor version; this lab runs it with Visual Editor
  {{installed:friendsoftypo3/visual-editor}}." and "… In this lab it runs with Visual Editor
  {{installed:friendsoftypo3/visual-editor}}." (memory fragments `{de,zh,hu}.d/installed-versions.json`). The
  minimum "1.10.2 or newer" stays typed: it is the extension's requirement (`^1.10.2` in its `composer.json`), not
  the installed version. Rendered: "Visual Editor 1.12.0" on the blog post and on `/features/visual-editor` in en,
  de, zh, hu; 0 raw tokens. The blog post: `Build/Data/v14-blog/extension-posts.json` (one sentence) and the
  generated payload (same sentence, edited in place, because another worker regenerates it with options I do not
  know: my own regeneration dropped their `author_email`, so I restored theirs). Applied with a temporary payload
  without the Atlas post's records, because that payload also holds another worker's unapplied Atlas changes.
- **Soft-deleted rows:** see "Final cleanup".

## Tests

| Suite | Result |
|---|---|
| Lab unit suite `vendor/bin/phpunit -c Build/UnitTests.xml` | **521 tests OK** (57,516 assertions) |
| PHPStan on the touched site_package files (classes and tests) | **0 errors** |
| Desiderio unit suite | 1,545 tests, **1 failure not mine**: `ShowcaseSkillPagesTest::testTheCopyKeepsTheCanonLimits` on `/ai/agentic-skills` ("Netresearch DTT GmbH (now Lufox Digital GmbH)" wording; another worker's uncommitted `ShowcaseSkillGroups.php`). `StyleguideHomeContentTest` 10/10 |
| PHPStan on the touched Desiderio files | **0 errors** |
| Skillflow unit suite / PHPStan on the touched files | **124 OK** / **0 errors** |
| `node --check` Desiderio `desiderio.js` | OK |
| Translation-gap check on the pages I changed (505, 985, 1423, 2228, 2229, 2232, 8341, 8430, 2080, 1069, 1072, 2079) | 0 missing after each step; at the end 3 per language, all image texts of trust badges on 8341 that changed after my run (see below) |
| Whole-site gap check at the end | 19 missing per language, 8 rows pending, **none from this work**: image alternative texts and titles on 664, 672, 673, 2230, 8341, 8436 and a header on 670 that another worker's seeding brought in after 17:22 |

## Final cleanup

Snapshot **`wp21-before-deleted-cleanup-2026-12-05`** (21:00), then the step `ddev lab-db-cleanup --execute
--step=deleted` runs, but as `ddev exec vendor/bin/typo3 sitepackage:db:cleanup --execute --step=deleted` in the
container: the host wrapper ends with a full `cache:flush`, which the rules of this round do not allow while others
capture (removing soft-deleted rows needs no cache flush). Development context. Report
`var/db-cleanup/wp21-deleted.md`: **1,882 rows removed**: `tt_content` 1,182 (mostly the generations my page
reseeds replaced), Powermail forms 50, pages 50, fields 450, conditions 50, containers 50, rules 50 (test
journeys). A dry run afterwards: "a deleted 0, Nothing left to do". Pages checked afterwards answer 200.

History: none of my content steps wrote `sys_history` (every seeder ran with `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1`,
the cleanup through its quiet DataHandler). The six one-run admins `wp21-check` wrote one `be_users` row each
(`backend:user:create`, 20:19–20:51); the users and their sessions are gone. The other `_cli_` rows since 19:38
(navigation items at 20:59, file references at 21:00, `tt_content` from 19:40) are other workers' seeding.

Left in the lab on purpose: the snapshots `wp21-before-2026-12-05` and `wp21-before-deleted-cleanup-2026-12-05`.
The temporary scripts in the web container's `/tmp` are removed; the OPcache probe in `public/` existed for one
request and was deleted at once.

## Files changed outside `packages/site_package`

| File | Change |
|---|---|
| `packages/desiderio/Classes/Data/StyleguideShowcasePages.php` | home hero and CTA, adopted `/downloads` hero |
| `packages/desiderio/Classes/Data/Showcase/ShowcaseHubPages.php` | `/product` CTA, `/resources` hero, abstract, description |
| `packages/desiderio/Classes/Data/Showcase/ShowcasePricingPages.php` | how-we-earn hero button |
| `packages/desiderio/Classes/Data/Showcase/ShowcaseFeatureDefinitions.php` | `/ai` CTA, screenshot alt text, Visual Editor FAQ answer (token) |
| `packages/desiderio/Classes/Data/Showcase/ShowcaseAudiencePages.php` | freelancers benefit card |
| `packages/desiderio/Classes/Data/Showcase/ShowcaseVisualEditorInlinePage.php` | legal links without "terms" |
| `packages/desiderio/Resources/Public/Js/desiderio.js` | suggest label for `tx_nrllm_skill` (needs a Vite build) |
| `packages/desiderio/Tests/Unit/StyleguideHomeContentTest.php` | new test, resources hero expectation |
| `packages/skillflow/Resources/Private/Catalog/typo3-skills.yaml` | `legal-impressum` → `security-operations` |
| `packages/skillflow/Build/Scripts/refresh-skill-catalog.php` | exit 1 on a skill without a group |
| `packages/skillflow/Tests/Unit/Catalog/SkillCatalogTest.php` | every skill in a group, counts add up |
| `Build/Scripts/lib/downloads-page.json` | `/downloads/` as "copy on request" |
| `Build/Scripts/sync-coolify.sh` | closing message of `publish-downloads-page` only |
| `docs/ddev-bootstrap.md` | download withdrawn |
| `.ddev/commands/host/lab-update` | cleanup runs `transient`; `cache:warmup --group system` after the flush |
| `.ddev/commands/host/lab-db-cleanup` | `cache:warmup --group system` after the flush |

In `packages/site_package`: `Classes/EventListener/{SuggestOnlyWords,InstalledVersionTokens}.php` (new),
`Classes/DatabaseCleanup/CleanupPlanner.php`, `Classes/Translation/SiteTranslator.php`,
`Configuration/Sets/Blog/setup.typoscript` (new), `Resources/Private/Data/Translations/desiderio/{de,zh,hu}.d/
{lab-on-request,installed-versions}.json` (new), `Resources/Private/Data/Content/blog-classico/translations-{en,zh}.payload.json`,
`…/astryx-themes/translations-de.payload.json`, `…/v14-blog/extension-posts.payload.json` (one sentence; shared with
another worker), `Build/Data/v14-blog/extension-posts.json` (one sentence; shared), `Build/Film/data/features.json`
(regenerated), tests `Tests/Unit/EventListener/{SuggestOnlyWords,InstalledVersionTokens}Test.php` (new),
`Tests/Unit/DatabaseCleanup/CleanupPlannerTest.php`, `Tests/Unit/Translation/ExcludedScalarFieldsTest.php`
(another worker's new, untracked file; one test added).

## Noticed, not mine

- Powermail Studio: the lab's forms have no sender and no receiver address (owner decides what a public demo may
  mail to).
- Skillflow: the workspace stage "Chief editor approval" has no skills assigned (another worker).
- Image texts of trust badges and certifications changed after 17:22 and are not in the memories yet (19 per
  language, see Tests).
- `Fixtures/Films/lab-overview` and `ai` still narrate the download until the film workers' remakes are seeded.
