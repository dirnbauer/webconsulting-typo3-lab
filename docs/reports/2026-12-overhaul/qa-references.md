# QA references: downloads, extensions, packages and external links (2026-12-05)

Test sub-agent report for the request "check ALL referenced downloads and extensions. are they correct, do they work,
correctly linked etc." Done on the local DDEV project `webconsulting-typo3-lab`, branch `overhaul/2026-12`. Nothing
committed, pushed or seeded. Raw results, scripts and the originals of every edited file:
`~/lab-backups/2026-12-05/qa-references/`. Full table: [qa-references-table.md](qa-references-table.md).

## Summary

1. 1,030 rendered pages (19 sites, every language) and the sources yield 852 distinct external URLs, 185 local downloads and media files, 52 Composer package names and 47 install blocks; all were checked.
2. Links agree across en, de, zh and hu; nothing differs between languages apart from the defects below.
3. **The "Run the whole lab on your laptop" download does not work for a visitor**: the Fileadmin archive is missing (404 locally), the published `install.txt` is the 23 September version, and `composer install` needs in2code's Early Access token and SSH access to `gitlab.webconsulting.at`. The page says none of this.
4. **The Powermail install block fails**: it points to `github.com/dirnbauer/powermail`, which does not exist publicly (404). The lab itself runs in2code's own 14.3.0 from Early Access.
5. Netresearch moved all its repositories and pages to `lufox-digital`: 36 GitHub links answered with a 301 and the 6 `netresearch.github.io` links with a 404. **Corrected** in all four languages.
6. Install lines: 27 of 32 resolve with `composer require --dry-run` on PHP 8.4. Two more (News, Solr) silently installed Desiderio **3.4.0** instead of 4.39; **corrected**. The remaining three failures are Powermail and two bare `webconsulting/*` lines (Desiderio's code-block example: **corrected**; Astryx's hero example: proposal).
7. Six "this lab runs X" or minimum-version statements contradicted `composer.lock` or the package's own `composer.json` (nr-llm, nr-mcp-agent, News, sg_apicore, Records List Types). **Corrected**.
8. Still open (proposals): Astryx links to `facebook/astryx` (now `meta/astryx`), "nr-llm 0.34 or 0.35" on three products, ten own repositories without a licence file, Poppy links to a private GitLab without saying so, and docs links.
9. All 64 films, 114 subtitle files, the audio clip, the 61 skills and their 47 `SKILL.md` links work; no linked repository is archived.
10. **A rule broken by mistake**: one batch of checks sent a single anonymous GET to 35 production URLs and 7 private-service URLs. Details under "Could not check".

## Totals

| Kind | Found | Checked | Sound | Broken | Wrong / outdated | Corrected | Not checked |
|---|---:|---:|---:|---:|---:|---:|---:|
| Owner's repositories (github.com/dirnbauer) | 137 | 137 | 134 | 3 | — | — | — |
| Other repositories (GitHub, GitLab) | 125 | 123 | 96 | 1 | 1 (moved) | 25 | 2 (private GitLab) |
| Other web pages | 368 | 335 (33 of them blocked by a bot wall or 503/504) | 294 | 2 | — | 6 | 33 (production or private) |
| External download files (PDF, zip, tar.gz, txt) | 7 | 5 | 4 | — | — | 1 | 2 production |
| Local downloads and media (`/fileadmin/…`) | 185 | 185 | 184 | 1 | 2 (size, stale) | — | — |
| Composer package names | 52 | 52 | 27 on Packagist; the 24 `webconsulting/*` names only through their GitHub or GitLab repository | — (`autodudesde/ai-suite` is not on Packagist, but the page only links the repository) | — | — | — |
| Composer install blocks (distinct) | 32 | 32 | 27 | 3 | 2 (old Desiderio) | 3 | — |
| `git clone` and skill install loops | 12 + 47 links | all | all | — | — | — | — |
| Other commands (`npx agentation-mcp`, `uv tool install`, `claude mcp add`) | 3 | package existence | 3 | — | — | — | — |
| "This lab runs / needs" version statements (English pages) | 37 | 37 | 25 | — | 12 | 6 | — |
| Share intents (generated) | 71 | 1 per host | — | — | — | — | by design |
| Placeholders (`example.com`, fictional profiles, XML namespaces) | 139 | — | — | — | — | — | by design |

Method, in short: sitemaps of all 28 site and language roots (the ten template sites have no sitemap, so their pages
were found by following their own links); every page fetched once; every `href`, `src`, `poster`, `srcset` and URL in the
text collected. External URLs got one ranged GET each with a generic client name (`link-qa/1.0`), redirects followed, at
most two requests per host at a time, 429 handled (none occurred). GitHub was checked through plain pages and
`git ls-remote`/shallow clones, not the API. Packagist through `repo.packagist.org/p2/*.json`. Every distinct install
block ran as `composer require --dry-run` in `/tmp/qa-refs` inside the DDEV web container with an empty
`COMPOSER_HOME`, `COMPOSER_AUTH={}`, no global Git config and platform PHP 8.4.15. The GitHub repositories were added
with `no-api: true` (the same resolution, without the 60-request API limit). Videos: `ffprobe` on the first second.

## Findings, by what a visitor hits first

### F1. The lab download cannot be installed as described (en, de, zh, hu)

Where: `/downloads/` and `/de|zh|hu/downloads/` (nav title "Download the demo"); English source
`Build/Scripts/lib/downloads-page.json`, translations in `Translations/desiderio/{de,zh,hu}.json`; the script is
`Build/Scripts/install.sh`, published as `fileadmin/_downloads/install.txt` by `Build/Scripts/lib/public-snapshot.sh`.

| Check | Evidence |
|---|---|
| `fileadmin-public.zip` ("326 MB") | local `/fileadmin/_downloads/fileadmin-public.zip` → **404**; the file is missing from `public/fileadmin/_downloads/` (the `t3://file?uid=1112` link still resolves). Production was not checked. |
| `db-public.zip` ("4 MB") | 200, `application/zip`, **2,677,588 bytes (2.6 MB)**, one entry `db-public.sql` (29.4 MB), dated 2026-09-23 |
| `snapshot-readme.txt` | 200; says "Exported 2026-09-23 … git revision f6443f0": the snapshot is ten weeks and many seeds old |
| `install.txt` | 200, bash script, 2,633 bytes, but **older than `Build/Scripts/install.sh`**: it lacks `referenceindex:update` and `install:password:set` and still says DDEV ≥ 1.25.3. The page says "`install.txt` rebuilds [the reference index]", which the published copy does not do. |
| DDEV version | page: 1.25.4; `.ddev/config.yaml`: `>= v1.25.4`; published `install.txt` and README: 1.25.3 |
| `ddev composer install` in the script | the lab's `composer.json` takes `in2code/powermail` 14.3 from `in2code.repo.packagist.com` (token required) and `webconsulting/typo3-poppy` and `webconsulting/webcon-templates` over SSH from `git@gitlab.webconsulting.at` — a visitor's install stops there. The page does not say that access is needed. |

Correction: needs a decision (see P1).

### F2. Powermail install block and "Get the code" button lead nowhere (en, de, zh, hu)

Where: `/features/powermail/` in all four languages (button "Get the code" and the install block); source
`packages/desiderio/Classes/Data/Showcase/ShowcaseFeatureDefinitions.php` lines 863 and 917. Related:
`/14/jev-forms-that-read-before-they-route` ("needs the TYPO3 v14 forks of powermail and powermail_cond") and
`webconsulting/webcon-jev`'s `composer.json` `suggest`, which name `github.com/dirnbauer/powermail` and
`…/powermail_cond`.

Evidence: `https://github.com/dirnbauer/powermail` and `…/powermail_cond` → 404 anonymously. Dry run S29:
`fatal: could not read Username for 'https://github.com'`. The FAQ "Because in2code has no TYPO3 v14 release yet, the
fork ports the upstream 13 line…" is outdated: the lab runs `in2code/powermail` **14.3.0** from in2code's Early
Access Packagist (`composer.lock`; `docs/reports/2026-12-overhaul/wp3-powermail-14-3.md`). On public Packagist the
newest is 13.4.0. Correction: needs a decision (P2). Powermail Studio's rename is another worker's job and is not
treated as a defect here.

### F3. Netresearch → Lufox: 36 links redirected, 6 broken — corrected

`github.com/netresearch/<repo>` answers `301` to `github.com/lufox-digital/<repo>` for all 22 repositories linked
(nr-llm, nr-vault, nr-mcp-agent, Cowriter, Repurpose, nr-landingpage, modularer-ki-stack-page, typo3-demo and the 14
vendored skills). `netresearch.github.io/modularer-ki-stack-page/…` answers **404** with a script redirect
("Moved to lufox-digital.github.io"), so the PDF of the talk and the other pages were broken for anything that does not
run JavaScript. The Netresearch blog article answers `301` to `www.lufox.de/news/…`. Pages: the feature and AI pages
that credit nr-llm (36 pages), `/ai/netresearch-talk/`, `/ai/agentic-skills/*`, `/14/ai-assistant-…`, in all languages.
All targets were checked afterwards: 200, the same repository or page, the `#reifegrad` anchor exists, the PDF is a
1.67 MB `application/pdf`. See C1.

### F4. Install blocks that resolve the wrong Desiderio or nothing

| Block (pages) | Result before | Status |
|---|---|---|
| News with the templates (`/features/news/`, 4 languages) | only the Desiderio repository is added; Desiderio 4.x needs Visual Editor Enhancements (not on Packagist), so Composer silently locks **webconsulting/desiderio v3.4.0** | corrected (C3), re-run: v4.39.0 |
| Apache Solr (`/features/solr/`, 4 languages) | same: **v3.4.0** | corrected (C3), re-run: v4.39.0 |
| Desiderio code-block example (`/content-types/content-editorial/` and every page that shows the code-block demo, 4 languages) | bare `composer require webconsulting/desiderio`: "Could not find a matching version" | corrected (C4) |
| Astryx hero "One install line is all this band needs" (`/astryx-typo3/components/hero/`, en and de) | bare `composer require webconsulting/astryx-typo3`: "Could not find a matching version" | proposal P3 (source is in the astryx-typo3 package) |
| Powermail | see F2 | proposal P2 |

The other 27 blocks resolve to the version the lab runs: abilities 1.3.2, agent-nexus 4.1.3, agentation 1.5.2,
astryx-typo3 2.7.0 (with its three repositories), desiderio 4.39.0, docx-editor 2.5.4, easy-workspace 1.11.2 (both `^1.9`
and `^1.10`), image-workbench 0.3.6, innesto 2.3.4, webcon-jev 0.3.2, llms-txt 1.2.2, records-list-* 2.0.3,
skillflow 1.10.3, skillspector 1.2.6, visual-editor-enhancements 1.7.0, workos-auth 2.4.0, x402-paywall 1.4.2,
`hn/typo3-mcp-server` 0.9.8 (the fork; Packagist's own `hn/typo3-mcp-server` ends at 0.8.0, so the page's fork
repository line is required and present), nr-llm 0.55.2, nr-mcp-agent 0.40.0, nr-vault 1.13.0, t3g/blog 14.0.1,
context-edit-records 1.0.0, sg-apicore 3.2.0. All `webconsulting/*` blocks that resolve add their GitHub repository
first, as needed: none of the 24 `webconsulting/*` names is on Packagist.

`webconsulting/typo3-ai-assistant:^2.0` (`/14/ai-assistant-…`) resolves on its own but needs `netresearch/nr-llm
^0.35 || ^0.41.3`, so it locks nr-llm 0.41.18 and **cannot be installed next to the lab's nr-llm 0.55** (see P5).

### F5. Version statements that contradicted the lock file or the package — corrected

| Page (all four languages unless noted) | Said | Fact | Evidence |
|---|---|---|---|
| `/ai/ai-assistant/` FAQ | "This lab runs nr-mcp-agent 0.39 on nr-llm 0.51" | 0.40 on 0.55 | `composer.lock`: nr-mcp-agent v0.40.0, nr-llm v0.55.2 |
| `/ai/nr-llm-manual/` FAQ | "this lab runs version 0.51" | 0.55 | lock v0.55.2 |
| `/features/news/` FAQ | "News 14.1.2" | 14.1.3 | lock 14.1.3 |
| `/features/sg-apicore/` FAQ | "Version 3.1.2 … this lab runs it … with PHP 8.4" | 3.2.0, PHP 8.5 | lock 3.2.0 (same TYPO3 12.3–14.3 and PHP ≥ 8.2 range); container PHP 8.5.13, `composer.json` `php ^8.5` |
| `/features/records-list-types/` FAQ and `/14/records-list-types-…` (en) | "TYPO3 v14.3.7 or newer" | v14.3.11 | both packages v2.0.3 require `typo3/cms-core ^14.3.11` |

Still outdated, left as proposals because the right wording is a judgement: P4 (nr-llm "0.34 or 0.35") and P6
(Visual Editor versions checked).

### F6. Links that are moved, broken or dead, with no correction made

| URL | Shown | Source | Evidence | Status |
|---|---|---|---|---|
| `github.com/facebook/astryx` | 64 pages of `/astryx-typo3/` (en, de) | `vendor/webconsulting/astryx-typo3/Classes/Data/AstryxSiteDefinitions.php` and component fixtures; keys in `Translations/desiderio/{de,zh,hu}.json` | 301 → `github.com/meta/astryx` | P3 |
| `github.com/dirnbauer/innesto/blob/main/Documentation/AddingContentElements.md` | Desiderio manual only | `packages/desiderio/Documentation/Developer/AddingContentElements.rst`, `Innesto.rst` | 404; Innesto's `Documentation/` has no such file (shallow clone) | P10 |
| `github.com/webconsulting/desiderio/blob/main/.github/workflows/browser-qa.yml` | Desiderio manual only | `packages/desiderio/Documentation/Developer/Build.rst`, `guides.xml` (4×) | 404; the repository is `dirnbauer/desiderio` and the file exists there | P10 |
| `www.opencontent.org/openpub/` | Skillflow manual only | `packages/skillflow/Documentation/Index.rst` | host does not resolve | P11 |
| `science.orf.at/stories/3222766/` | not on any rendered page | `Content/blog-classico/page-82.payload.json` | 404 | P13 |
| `www.youtube.com/@heliosystems`, `mastodon.social/@example`, `linkedin.com/in/example` | styleguide demo profiles | Desiderio fixtures and libraries | 404 / 410 / 999 | placeholders; P14 |

### F7. Repositories, licences and the private GitLab

- No linked repository is archived (91 checked). The `github.com/netresearch` organisation itself still exists.
- **Ten of the owner's repositories have no licence file** in the default branch (`LICENSE`, `LICENSE.txt`,
  `LICENSE.md`, `COPYING` all 404): astryx-typo3, innesto, typo3-agentation, typo3-ai-assistant, typo3-docx,
  typo3-image-workbench, typo3-records-list-examples, typo3-skillspector, typo3-webcon-jev, workos. Their
  `composer.json` and the pages say GPL-2.0-or-later, which agrees; only the licence text is missing (P8). All other
  licence statements match `composer.json` (`t3-cowriter` GPL-3.0-or-later and EXT:solr GPL-3.0-or-later are not
  claimed otherwise on any page; the Netresearch skills are CC-BY-SA-4.0, matching the credits).
- `/agent-nexus/poppy`, `/poppy/help` and `/poppy/pi-durable` link to `gitlab.webconsulting.at/extensions/typo3-poppy`
  without saying that it needs a login (P7). The README does not say so either; for in2code the README does.

### F8. Consistent and sound (no action)

- Link targets are identical across en, de, zh and hu on all 211 page groups that exist in more than one language.
- nr-landingpage: the talk page `/ai/netresearch-talk/` names it as part of Netresearch's talk, not as installed;
  `lab-status.json` marks it "removed". Nothing advertises it as installed.
- The 12 skill install loops name only skills that exist (61 skill folders in `dirnbauer/typo3-skills`;
  `install.sh` exists); all 47 `SKILL.md` links answer.
- `npx -y agentation-mcp server`: npm package exists (1.3.2, PolyForm-Shield-1.0.0, as the page says).
  `npm install @signalbureau/browser` on `/innesto-demo/` is a fictional terminal demo (package does not exist; fine).
- Minimum TYPO3/PHP versions on the remaining 29 statements match the packages' `composer.json`.

## Corrections made

Source data only. Originals in `~/lab-backups/2026-12-05/qa-references/orig/`, log in `raw/corrections-log.json`. No
seeder ran; the planning thread reseeds and retranslates (`sitepackage:content:translate`). Translation memory keys
were changed together with their English source, so they still match. Afterwards no old URL is left in the edited
files, both PHP files pass `php -l`, every JSON file parses, and a load/dump round trip keeps each file's formatting.

| # | File | Key / place | Before | After |
|---|---|---|---|---|
| C1 | `packages/desiderio/Classes/Data/Showcase/ShowcaseFeatureDefinitions.php` | `NR_MCP_AGENT_URL`, nr-llm/nr-vault credits, buttons, CTAs (22) | `https://github.com/netresearch/t3x-…` | `https://github.com/lufox-digital/t3x-…` |
| C1 | `packages/desiderio/Classes/Data/Showcase/ShowcaseSkillGroups.php` | `upstream` of the 14 vendored skills | `https://github.com/netresearch/<skill>` | `https://github.com/lufox-digital/<skill>` |
| C1 | `site_package/…/Data/Content/netresearch-talk/00-hub.payload.json` | link lists, buttons, image credits (17) | `github.com/netresearch/…`, `netresearch.github.io/modularer-ki-stack-page/…`, `www.netresearch.de/blog/ki-kennzeichnung-…/` | `github.com/lufox-digital/…`, `lufox-digital.github.io/modularer-ki-stack-page/…`, `www.lufox.de/news/ki-kennzeichnung-…/` |
| C1 | `…/Data/Content/v14-blog/extension-posts.payload.json` | "Update, November 2026" paragraph of the AI Assistant post | `github.com/netresearch/t3x-nr-mcp-agent` | `github.com/lufox-digital/t3x-nr-mcp-agent` |
| C1 | `…/Translations/desiderio/{de,zh,hu}.json` (78 each), `{de,zh,hu}.d/netresearch-talk.json` (22 each), `{de,zh,hu}.d/ai-chat.json` (4 each) | keys and values | as above | as above |
| C2 | `ShowcaseFeatureDefinitions.php` + `{de,zh,hu}.d/ai-chat.json` | AI chat FAQ "What does it need to run?" | "This lab runs nr-mcp-agent 0.39 on nr-llm 0.51" (de "…0.39 auf nr-llm 0.51", hu "…0.39-et futtatja nr-llm 0.51-en", zh "nr-llm 0.51、… nr-mcp-agent 0.39") | 0.40 / 0.55 (hu "0.40-et … 0.55-ön") |
| C2 | same files | nr-llm manual FAQ "Which TYPO3 and PHP versions?" | "this lab runs version 0.51" (de "Version 0.51", hu "a 0.51-es verziót", zh "运行 0.51 版本") | 0.55 (hu "a 0.55-ös verziót") |
| C2 | `ShowcaseFeatureDefinitions.php` + `{de,zh,hu}.json` | News FAQ "Which versions does the lab run?" | "News 14.1.2" | "News 14.1.3" |
| C2 | `ShowcaseFeatureDefinitions.php` + `{de,zh,hu}.json` | sg_apicore FAQ "Which TYPO3 and PHP versions?" | "Version 3.1.2 … with PHP 8.4" (de "mit PHP 8.4", hu "A 3.1.2-es verzió … PHP 8.4-gyel", zh "3.1.2 版 … PHP 8.4") | "Version 3.2.0 … with PHP 8.5" (hu "A 3.2.0-s verzió … PHP 8.5-tel") |
| C2 | `ShowcaseFeatureDefinitions.php` + `{de,zh,hu}.json` + `v14-blog/extension-posts.payload.json` | Records List Types FAQ and the `/14/records-list-types-…` post | "TYPO3 v14.3.7 or newer on the v14 line" | "TYPO3 v14.3.11 or newer on the v14 line" (de/hu/zh likewise) |
| C3 | `ShowcaseFeatureDefinitions.php` | `install.code` of News (l. 2067) and Apache Solr (l. 840) | only `composer config repositories.desiderio …` | plus `composer config repositories.visual-editor-enhancements vcs https://github.com/dirnbauer/typo3-visual-editor-enhancements.git` (code is not translated; dry run now gives Desiderio v4.39.0 for both) |
| C4 | `packages/desiderio/ContentBlocks/ContentElements/code-block/fixture.json` | `code` | `composer require webconsulting/desiderio` alone | preceded by the comment "Desiderio and the Visual Editor enhancements it requires are not on Packagist" and the two `composer config repositories.*` lines used on every other Desiderio block |

Note: the two edits to `v14-blog/extension-posts.payload.json` were taken into commit `11bf599e` ("Blog post:
European Civilization Atlas", 11:27) by the worker who committed that file. I did not commit. Everything else is
uncommitted in the lab (`packages/site_package/…`) and in the Desiderio clone (`packages/desiderio`, its own
repository, which `vendor/webconsulting/desiderio` links to, so the lab sees the change at once).

## Proposals (need the owner's decision)

- **P1 Downloads page.** Re-export the snapshot (`Build/Scripts/lib/public-snapshot.sh`) so that `install.txt`
  matches `Build/Scripts/install.sh` and the database and Fileadmin pair is current; put `fileadmin-public.zip` back;
  print the real sizes (now 2.6 MB for the database). Then either make the lab installable without private sources
  (Powermail from Packagist 13.x is not an option for v14; so probably: say plainly that `composer install` needs
  in2code Early Access and that Poppy and the template package come from a private GitLab), or offer the download
  only to people who have that access. Make the DDEV version 1.25.4 everywhere.
- **P2 Powermail.** Either publish `dirnbauer/powermail` (and `powermail_cond`) or, matching what the lab runs, change
  the page to in2code's v14 release: the install block becomes `composer config repositories.in2code composer
  https://in2code.repo.packagist.com/<your-org>/` plus "needs an in2code Early Access subscription", "Get the code"
  points to `github.com/in2code-de/powermail`, the FAQ drops "in2code has no TYPO3 v14 release yet", and
  `webcon-jev`'s `suggest` and the Jev post stop naming the forks. Coordinate with the Powermail Studio rename.
- **P3 Astryx (package `webconsulting/astryx-typo3`).** Replace `github.com/facebook/astryx` with
  `github.com/meta/astryx` in the package and in the three translation memories in the same change (the keys must
  keep matching), and give the hero-code fixture the three `composer config repositories.*` lines that
  `/14/astryx-for-typo3-…` already shows.
- **P4 nr-llm requirement on Skillflow, Skillspector, Image Workbench** (`/features/…`, `/ai/skillflow/`, the three
  `/14/` posts, all languages): "nr-llm 0.34 or 0.35" is outdated; the packages accept `^0.34 || ^0.35 || ^0.41.3 ||
  >=0.51.1` and the lab runs 0.55.2. Suggested: "nr-llm 0.51.1 or newer".
- **P5 `/14/ai-assistant-a-backend-chat-that-asks-first`** (en). The post already says the lab no longer runs it. Add
  that `webconsulting/typo3-ai-assistant` 2.0 needs nr-llm 0.35 or 0.41 and cannot sit next to nr-llm 0.55, or retire
  the install block.
- **P6 Visual Editor Enhancements** (`/features/visual-editor/`, `/14/visual-editor-enhancements-…`): "checked
  against … currently 1.10.3" and "Version 1.6 was checked on TYPO3 14.3.10 with Visual Editor 1.10.4"; the lab runs
  VEE 1.7.0 with Visual Editor 1.12.0. Update after a check of 1.7.0.
- **P7 Poppy pages:** add "(private GitLab, login required)" next to the three `gitlab.webconsulting.at` links, or
  publish the repository. The same goes for the README's Poppy section.
- **P8 Licence files:** add `LICENSE` (GPL-2.0-or-later text) to the ten repositories listed in F7.
- **P9 Rebrand.** Credits still say "Netresearch DTT GmbH" and link to the organisation `github.com/netresearch`
  (the Skills credit, `ShowcaseFeatureDefinitions.php` l. 1371); the demo answers as "Lufox TYPO3 Demo". Whether to
  rename the credits is the owner's call. Docs still using the old URLs: `docs/ai-chat.md`,
  `docs/netresearch-talk.md`, `docs/eu-sovereign-reference-architecture.md`, `packages/skillflow/README.md`, and
  `packages/site_package/Build/Film/data/features.json` (film data, other worker).
- **P10 Desiderio manual:** `Build.rst`/`guides.xml` → `github.com/dirnbauer/desiderio/…`;
  `AddingContentElements.rst`/`Innesto.rst` → point to Innesto's README or its `Documentation/Index.rst`, as the file
  linked does not exist.
- **P11 Skillflow manual:** replace `www.opencontent.org/openpub/` (dead host) with an archived copy or drop it.
- **P12 README (not edited):** line 18 and line 33 "DDEV `>=1.25.3`" → "`>=1.25.4`" (as `.ddev/config.yaml`), and
  mention that Poppy and webcon-templates come from a private GitLab over SSH.
- **P13** `blog-classico/page-82.payload.json`: `science.orf.at/stories/3222766/` is 404 (not on a rendered page now).
- **P14** Styleguide demo profiles point at real hosts with fictional handles (`youtube.com/@heliosystems` 404,
  `mastodon.social/@example` 410); consider `example.com` addresses.
- Minor: WorkOS "SDK 9.4" → "9.4 or newer" (lab 9.7.0); the Solr block's `studiomitte/solr-numbered-pagination:dev-main`
  could be `^1.0.5` as the lab uses.

## Could not check, and why

- **Production** (`typo3-lab.webconsulting.at`, 37 URLs incl. the `curl -fLO …/install.txt` line on the downloads page)
  and **private services** (`gitlab.webconsulting.at`, in2code Private Packagist, Coolify, Matomo, Ledger, T3 Ops,
  Atlas): excluded by the brief. **Mistake:** when I checked the corrected URLs, my list also held these rows, so
  35 production URLs and 7 private-service URLs each got one anonymous ranged GET (generic client name, no cookie, no
  token, nothing written; the GitLab and Private Packagist answers were sign-in pages). I have not used those
  answers as evidence and assessed nothing from them. One thing they showed the owner may want to know: production
  served `install.txt` and the first bytes of `db-public.zip` without asking for credentials, while the page says
  "the downloads ask for the same credentials you used to reach this page".
- **Bot walls:** unsplash.com (33 photo and licence pages, 401 challenge), iso.org (2, 403), console.typesafe.ai
  (403), forge.typo3.org (bot check).
- **Temporarily down:** digital-strategy.ec.europa.eu (503), capex-one.com (504, plans only).
- **Generated share links** (71): one sample per network answered (login or share page); not checked one by one.
- **Not in scope:** `docs/plans/*`, the new Developer tools section (another worker), internal links (crawler worker).
- **GitHub API:** not used; no limit was reached.

## Files

- [qa-references-table.md](qa-references-table.md): all 852 external URLs with status, final URL, pages, languages,
  source and verdict.
- `~/lab-backups/2026-12-05/qa-references/raw/`: `crawl.json` (pages and references), `check-cache.json` (one result per
  URL), `packagist.json`, `lock.json`, `dryrun-php84.txt`, `media.json` (ffprobe), `repos.json`, `blocks.json` (install
  blocks as shown), `corrections-log.json`.
- `~/lab-backups/2026-12-05/qa-references/orig/`: the 14 edited files as they were before.
