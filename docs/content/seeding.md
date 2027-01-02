# Seeding the sites

Most of what the lab's sites say comes from seed sources in the extension
repositories. The database is the result. To change a seeded text, edit the
source, reseed, and commit the source; an edit made only in the backend is
gone after the next reseed. The style guide for the text itself is
[style-guide.md](style-guide.md).

## Where each site's content comes from

| Site | Source | Command |
|---|---|---|
| Desiderio (505) | `packages/desiderio`: `Classes/Data/StyleguideShowcasePages.php`, `Classes/Data/Showcase/*.php`, `StyleguideContentGroups.php`, `Resources/Private/Data/styleguide-*.json`, `NewsDemoSeeder.php`, `PowermailDemoFormDefinitions.php`; per element `ContentBlocks/ContentElements/*/fixture.json` | `desiderio:styleguide:seed` |
| Lufox talk “KI in TYPO3” (one page at `/ai/netresearch-talk`, plus a card on `/ai` and on `/resources`) | `packages/site_package/Resources/Private/Data/Content/netresearch-talk/*.payload.json` and the language fragments in `Translations/desiderio/<lang>.d/netresearch-talk.json`. See [Lufox talk](../netresearch-talk.md). | `sitepackage:seed-netresearch-talk` |
| Agent Nexus overview, Poppy/Pi Durable/help, navigation and legacy redirects | `packages/site_package/Resources/Private/Data/Content/poppy/poppy.payload.json`, diagrams in `Resources/Public/Images/Poppy` | `sitepackage:seed-poppy` |
| Agent Nexus modern showcase (hero, 3D Blender loops, protocol stage intros, comparison table) | `packages/site_package/Classes/Command/SeedAgentNexusModernCommand.php`, media in `Resources/Public/Media/AgentNexus/` (sources in `Build/Blender/agent-nexus/`) | `sitepackage:seed-agent-nexus-modern` (after `agentnexus:seed-site` and `sitepackage:seed-poppy`; needs `extension:setup --extension=site_package` for the `nexus-stage` schema) |
| Desiderio translations (de/zh/hu): every page, element, collection item, image text, news article, tag, category and Powermail form the seeders create in English | translation memories in `packages/site_package/Resources/Private/Data/Translations/desiderio/` (`de.json`, `zh.json`, `hu.json`: English text → translation; topic fragments in `de.d/`, `zh.d/`, `hu.d/` (`*.json`, same format), merged into the memory, a different translation of a text that is already there stops the run; `scope.json`: what other commands own) | `sitepackage:content:translate --site=desiderio` |
| Innesto demo (`/desiderio/innesto/demo/`, page 1032): the hero, the four-step guide “Add a new element in four steps” with its three screenshots, the “Examples” heading, the 6 of 19 Innesto elements it keeps, its title, the sources section (upstream links and licences) and the thank-you note. Its film comes from `sitepackage:films:seed --film=innesto-demo` | `packages/site_package/Resources/Private/Data/Content/desiderio/innesto-demo.payload.json`, images in `packages/site_package/Resources/Public/Images/Innesto/`; the element records themselves were seeded once by `innesto:seed 1032` | `sitepackage:content:apply` (step 11), then `sitepackage:content:translate --site=desiderio --pages=1032` |
| Element library folders 1065, 1026, 1064, 1306 | per element `library.json` (and `library.de.json` for 1064) in desiderio, innesto and astryx_typo3 | `desiderio:library:seed` |
| The ten template sites (roots 7000–7090, `/templates/<slug>/`) | `packages/webcon_templates/Resources/Private/Data/Sites/<slug>.json`, written by `webcon-templates:import <slug> --filter=text` from `Build/Templates/<slug>/mapping.yaml` (never edit the JSON by hand) | `webcon-templates:site:seed --template=<slug>` (or `--all`), twice: the second run reports 0 changes |
| Template form definitions (`form_definition` records in the Form data folders 7920–7929) | `packages/webcon_templates/Resources/Private/Forms/<Theme>/*.form.yaml` (the seed source; editors change the records in the Forms module, and a reseed skips what they saved) | the same `webcon-templates:site:seed` (its form pass, `form:<name>` in the report) |
| Scheduler task "Delete old form submissions" (one record: the ten Form data folders, 3 months, daily 03:30, group "Privacy & retention") | `packages/webcon_templates/Classes/Command/ScheduleCleanupTaskCommand.php` | `webcon-templates:forms:schedule-cleanup` (once; it leaves an existing task alone) |
| Template element libraries (folders 7900–7909, one per template site; 98 records in all) | the `library` list of the same site JSON (from `mapping.yaml` `library:`), picker labels in `packages/webcon_templates/Resources/Private/Language/Library/<snake>.xlf` + de | the same `webcon-templates:site:seed`; then `desiderio:library:warm --site=template-<slug>`. After editing a labels file: `webcon-templates:library:refresh` (flushes the `l10n` and `desiderio_library` caches that keep the old texts), then warm again. Not `desiderio:library:seed`, which would fill the folder with Desiderio's generated demo content |
| Templates overview on Desiderio (`/templates/`, below Features): copy, structure and links; screenshots of the ten template sites; the templates film once `film/film.json` exists | `packages/webcon_templates/Resources/Private/Data/Overview/overview.json`, files in `packages/webcon_templates/Resources/Private/Fixtures/Overview/` | `webcon-templates:overview:seed` |
| Overview films on Desiderio: a Video Feature Section after the first element of /extensions, /ai, /desiderio/content-elements, /desiderio/themes and their feature and group pages, with a short introduction and an expandable transcript below | `packages/site_package/Resources/Private/Fixtures/Films/<id>/` (MP4, WebP poster, WebVTT, `film.json`), rendered from the specs in `packages/site_package/Build/Film/films/` by `generate-film-audio.mjs --voice` and `render-films.mjs` (usage in their headers) | `sitepackage:films:seed` |
| Powermail Lab forms 07–11 on Desiderio (below 712) and their section of the lab's overview | `packages/webcon_jev/Classes/Data/JevExampleDefinitions.php` | `webcon-jev:examples:seed` |
| Newsletter demo (`/extensions/newsletter`, the pages below `/newsletter`, one sample issue) | `Data/Content/features/newsletter/`, `Data/Newsletter/introductions.yaml` and the seed commands of `webcon_newsletter`. See [Newsletter demo](../newsletter-demo.md). | `sitepackage:seed-newsletter`, after `sitepackage:seed-developer-tools --feature=newsletter` |
| Corporate starter (740) | `packages/desiderio/Classes/Data/StarterSiteDefinitions.php` | `desiderio:starter:seed` |
| Astryx (1290) | `packages/astryx_typo3`: `Classes/Data/AstryxSiteDefinitions.php`, per element `fixture.json` | `astryx-typo3:site:seed --content` |
| Agent Nexus (1400) | `packages/agent_nexus`: `SeedSiteCommand.php`, FlexForm defaults, catalogs, XLIFF | `agentnexus:seed-site` |
| Demo posts on the TYPO3 v14 blog (69) and The TYPO3 blog (390) | `packages/desiderio/Classes/Data/BlogDemoPostDefinitions.php` | `desiderio:blog:seed-pages --root=<uid>` |
| The 20 extension posts on the TYPO3 v14 blog (69): categories, tags, texts, screenshots | `packages/site_package/Build/Data/v14-blog/extension-posts.json`, turned into `v14-blog/extension-posts.payload.json` by `packages/site_package/Build/Scripts/build-blog-posts-payload.php` | `sitepackage:content:apply` |
| Blog page templates: Blog classico (15) on "Blog – Classic", the TYPO3 v14 blog (69) on "Blog – Modern" | `blog-classico/page-template.payload.json`, `v14-blog/page-template.payload.json` | `sitepackage:content:apply` |
| Camp (933, German), Blog classico (15), the rest of 69 and 390, Camino (99) | payloads in `packages/site_package/Resources/Private/Data/Content/<site>/` | `sitepackage:content:apply` |
| Camp translations (en/zh/hu) | `packages/site_package/Resources/Private/Data/mtug-camp-translations.json` | `sitepackage:apply-camp-translations` |
| Blog classico translations (en/zh) | `blog-classico/translations-*.payload.json` in the payload folder (posts, news, and in `translations-records-*` the tags, categories and author) | `sitepackage:content:apply` |
| Blog classico translations (hu) | German source text and Hungarian translations for the posts, news, search, metadata and image descriptions in `packages/site_package/Resources/Private/Data/Translations/blog-classico/hu.json`. The shared author profiles use `blog-classico/authors/hu.json` at render time. | `sitepackage:content:translate --site=blog-classico --languages=hu --fail-on-missing` after applying the blog payloads |
| Search pages of Blog classico (15, de/en/zh/hu) and the TYPO3 v14 blog (69, en): a page with the Solr results plugin, out of the navigation and the index; the header search of both sites points there (`desiderio.search.targetPageId` in their `settings.yaml`) | `blog-classico/search-page.payload.json`, `v14-blog/search-page.payload.json` | `sitepackage:content:apply`, then `sitepackage:solr:reindex --site=15,69 --index` |

## Order

Link the development clones first, so the seeders read what you edited:

```bash
Build/Scripts/lab-link.sh webconsulting/desiderio
Build/Scripts/lab-link.sh webconsulting/webcon-jev
Build/Scripts/lab-link.sh webconsulting/webcon-templates
```

Then, after a `ddev snapshot`:

0. `ddev exec vendor/bin/typo3 webcon-templates:site:seed --all`, twice: the second run must report
   0 changes on all ten template sites. One run writes pages, content (each home ends with the
   thank-you note to the template's author), files, the element library records (folders
   7900–7909) and the form definitions (Form data folders 7920–7929, `form:<name>` in the report);
   it never touches the Desiderio sites, so it can run before or after steps 1–14. Then
   `ddev exec vendor/bin/typo3 desiderio:library:warm --site=template-<slug>` for each of the ten.
   On production run `php -d memory_limit=3G Build/Scripts/warm-element-previews.php --site=<site>`
   as www-data in the web container.
   Never two seed runs at the same time; production: `--allow-production` in the web container.
   On a database with the old `/product`, `/developer-tools` or `/extensions/scorm` pages, first run
   `ddev exec vendor/bin/typo3 sitepackage:desiderio-navigation` to preview the moves.
   Repeat with `--apply` **before** reseeding. The command keeps the original page IDs,
   moves translations with their pages, and redirects old paths including detail routes.
   The demo login seeder takes the UID of `/extensions` as its parent.
1. `ddev exec vendor/bin/typo3 desiderio:styleguide:seed`
2. `ddev exec vendor/bin/typo3 sitepackage:seed-utility-translations` (always after 1: the styleguide seed replaces content in every language)
3. `ddev exec vendor/bin/typo3 webcon-jev:examples:seed` (always after 1: the styleguide seed replaces the content of the Powermail Lab page, including the overview section that lists forms 07–11)
4. `ddev exec vendor/bin/typo3 webcon-templates:overview:seed` (after 1, which creates its parent page /desiderio: the Templates overview with screenshots of the ten template sites, Desiderio content elements only; DataHandler only, a second run reports 0 changes, `--allow-production` on production; the film is added once the film pipeline has written `Fixtures/Overview/film/film.json`)
   Before the film import, run `ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools` without a resource flag. It creates the Developer tools pages, including OpenIDEA, T3 Code, Software factories, Devin and the local model guides. Run the same command with `--practice` for the six new resource pages and the cards on the existing Resources page. Check these pages with `ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --practice --check`. The [Gütezeichen film build](../../packages/site_package/Build/Film/practice/guetezeichen/README.md) uses the homepage voice. Verify their translation fragments with `ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --check`. The film importer needs these pages in the tree. A poster refresh skips missing pages.
   Once /desiderio/themes is under /desiderio, add the [Theme editor](theme-editor.md) page before importing films.
   Run `ddev typo3 sitepackage:content:apply EXT:site_package/Resources/Private/Data/Content/desiderio/theme-editor.payload.json --keys-file=/tmp/theme-editor.json`.
   After the import in 4a (or `--film=theme-editor` alone), read the editor uid with
   `ddev exec cat /tmp/theme-editor.json` and run
   `ddev typo3 sitepackage:content:translate --site=desiderio --pages=<editor-uid> --fail-on-missing`.

4a. Run `ddev exec vendor/bin/typo3 sitepackage:films:seed` after step 1. It places each film and expandable transcript from `Fixtures/Films/` according to the fixture, by default after the first element. Files go to `fileadmin/films/<id>/`. A second run reports 0 changes. Use `--film=<id>` for one film and `--allow-production` on production.
5. `ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio` (always after 1–4a: it translates what they created into German, Chinese and Hungarian and leaves the translations of steps 2 and 3 alone)
5a. Run `ddev exec vendor/bin/typo3 sitepackage:desiderio-navigation --apply` to order the combined
   menu and apply the labels, hints and headings after the individual imports.
   [Navigation](../navigation.md) explains the file behind it.
   The menu has two levels; deeper pages are linked from their overview page.
   A repeat preview should
   show zero changes. After URL changes, refresh the affected local search documents with
   `ddev exec env SERVER_NAME=webconsulting-typo3-lab.ddev.site HTTPS=on vendor/bin/typo3 sitepackage:solr:reindex --site=505 --only=pages,addresses,events,glossary,jobs --index --verify`.
6. `ddev exec vendor/bin/typo3 desiderio:starter:seed --preset=corporate --root-map=corporate:740` (without `--hide-unmanaged-children`, which would hide the element library folder)
7. `ddev exec vendor/bin/typo3 desiderio:library:seed --parent=505 --hosts=desiderio,innesto,core`, then `--parent=740`, `--parent=1290 --hosts=astryx_typo3,core`, and `--parent=933 --locale=de`
8. `ddev exec vendor/bin/typo3 desiderio:blog:seed-pages --root=69` and `--root=390`. Never without `--root`: it would seed English demo posts into every blog. A blog keeps its page template ("Blog – Classic" or "Blog – Modern"); one that has neither gets Blog – Classic, and `--layout=classic` or `--layout=modern` picks one. Only the seeder's own demo posts get an example comment.
9. `ddev exec vendor/bin/typo3 astryx-typo3:site:seed --content`
10. `ddev exec vendor/bin/typo3 agentnexus:seed-site --base=https://webconsulting-typo3-lab.ddev.site/agent-nexus/`, then `git checkout config/sites/agent-nexus/` (it rewrites the site configuration and drops its comments)
11. `ddev exec vendor/bin/typo3 sitepackage:content:apply EXT:site_package/Resources/Private/Data/Content/<site>/<file>.payload.json` for each payload (after 8, because the blog seeder writes SEO fields). After editing `Build/Data/v14-blog/extension-posts.json`, write its payload again first:

    ```bash
    php packages/site_package/Build/Scripts/build-blog-posts-payload.php --definitions=packages/site_package/Build/Data/v14-blog/extension-posts.json --out=packages/site_package/Resources/Private/Data/Content/v14-blog/extension-posts.payload.json --site=v14-blog --root=69 --folder=70 --language=en --layout=pagets__DesiderioBlogModern --author="Webconsulting TYPO3 Team" --author-email=office@webconsulting.at
    ```
    After `desiderio/innesto-demo.payload.json`, run `ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=1032`, so the sources section it creates gets its German, Chinese and Hungarian text (step 5 ran before that section existed).
12. `ddev exec vendor/bin/typo3 webcon-templates:forms:schedule-cleanup` (once per installation, after the template sites are seeded: the scheduler task that deletes stored form submissions after 3 months; `--dry-run` shows what it would create, an existing task is left alone; production: the same command with no option in the web container). A schedule is not a runner: neither DDEV (no cron add-on) nor the Coolify container (no cron daemon) calls `scheduler:run`, so run `vendor/bin/typo3 scheduler:execute --task=<uid>` or `webcon-templates:forms:cleanup` until a runner is decided.
12a. `ddev exec vendor/bin/typo3 sitepackage:search-statistics:setup --execute` (once per installation: replaces recorded searches with the 100 starter entries behind "Frequent searches" from `Data/Search/frequent-searches.json` and creates the daily scheduler task that deletes recorded searches after 30 days; without `--execute` it only previews; production adds `--allow-production`)
13. `ddev exec vendor/bin/typo3 sitepackage:seed-poppy` (after Desiderio reseeding: applies the lab-owned feature/help payload, imports its native FAL images and orders content through DataHandler move commands).
13.1. `ddev exec vendor/bin/typo3 sitepackage:seed-agent-nexus-modern` (always after steps 10 and 13, because `agentnexus:seed-site` and `sitepackage:seed-poppy` can overwrite parts of the Agent Nexus pages; requires `extension:setup --extension=site_package` on new installations for the `nexus-stage` element; a second run reports 0 changes).
13a. `ddev exec vendor/bin/typo3 sitepackage:seed-ai-stack` (independent of the content steps; after `sitepackage:configure-ai-examples` on a database that has no models yet): the Lufox AI Chat's nr-llm configuration and task `backend-ai-chat`, the six Cowriter tasks, the chat's tool switches, the Lufox modules for the backend group `main`, the Skillflow stage review (skills `typo3-seo`, `typo3-accessibility`, `typo3-structured-data` on the workspace stage "Chief editor approval", auto-run on; skills found by name), and the chat's task uid in `settings.php` ([ai-chat.md](../ai-chat.md)). Records by identifier, DataHandler only, `--dry-run` lists the changes, a second run reports 0 changes. **Production:** part of the data run of the release that brings the chat (`vendor/bin/typo3 sitepackage:seed-ai-stack` in the web container, seconds, no `--allow-production` needed: it writes configuration records, no content), and again only when the command changes. The container start then keeps the task uid in `settings.php` by itself (`--settings-only`).
13b. `ddev exec vendor/bin/typo3 sitepackage:seed-netresearch-talk` (after 1 and 4a). Review `--dry-run` first. The seeder builds the long-form talk, restores its cards on `/ai` and `/resources` and redirects former talk subpages to their sections. Translate only the talk and its card pages. See [Lufox talk](../netresearch-talk.md) for commands and verification.
13c. Publish the hosting guide below Lab and resources with `ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --hosting`. This mode only owns the guide. After editing `Content/hosting/coolify.yaml`, regenerate its language fragments first with `ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --hosting`. To rebuild the four Kaniko diagrams, run `node packages/site_package/Build/Diagrams/Hosting/build.mjs` from the lab root. The workflow uses the same pinned Archify CLI and Webconsulting theme as the editorial review diagram below.
13d. Run `ddev exec vendor/bin/typo3 sitepackage:apply-lab-highlights` and then `sitepackage:seed-feature-catalogue` after the other seeders and before translation. The first command applies the lab-specific home page from `Content/desiderio/lab-home.json`, the Easy Workspace copy and the Lufox credits. Use `sitepackage:apply-lab-highlights --easy-workspace-only` to refresh just the introduction and automatic translation notice in all existing languages. The second command shows the feature list on the homepage and `/extensions`. Internal links resolve by slug. On existing installations translate the new hosting page using the uid printed by step 13c. Both commands support `--dry-run` and require `--allow-production` for production writes.
14. `ddev exec vendor/bin/typo3 cache:flush`, then `ddev exec vendor/bin/typo3 sitepackage:solr:reindex --index` (clears each Solr site's documents, queues every indexing configuration again and indexes it; on production use the [isolated indexer](../coolify-deployment.md#solr-indexing) after a database push; never flush the live system caches)

Films on more than one page, or further down a page: `film.json` may carry
`"placements": [{"slug": "/ai/typo3-v14-strategy"}, {"slug": "/", "after": {"header": "…"}}]`. Without it
the film goes after the intro of its `slug` page as before; a placement with `after.header` goes right
after the first default-language colPos-0 element whose header is exactly that text, and a page without
such an element stops the film with an error. Each placement keeps its own markers (`<id>` for the first,
`<id>#2`, `<id>#3` … after it), the files are imported once per film id and reused, and a second run
reports 0 changes.

A talk with several cuts keeps each cut in its own folder below the film's folder
(`Films/<talk>/<cut>/film.json`, each with its own id and placement);
`sitepackage:films:seed` reads those like any film and skips the folder's own `film.json` while both exist.
The usability talk ships only its long cut (`Films/usability-slogans/long/`, id `usability-slogans`, on its
own page `/usability-slogans` after the header section, `variant: portrait`, `autoplay: false`); the short
cut's recipe stays in `Build/Film/talk/` but its MP4 is not a fixture any more.

Since 2026-11-05 (plan `docs/plans/2026-11-05-open-source-sales-plan.md`, 6.1 and 6.2) the home page carries
only the product film, a seeded Desiderio block; the films seeder puts nothing on `/` any more. The
strategy film and its transcript follow the comparison table on `/ai/typo3-v14-strategy`. Its placement
uses `"after": {"header": "Where each part stands today"}` so the opening example and the ten points stay
together. Keep that heading in sync with the film spec and fixture if it changes. The other placements
are `lab-overview` → `[{"slug": "/resources"}]` (Lab and resources, after the hero) and
`usability-slogans` (long cut) → `[{"slug": "/usability-slogans"}]`. The model film `how-we-earn` ("Free
software, paid care", spec `Build/Film/films/how-we-earn.mjs`, about 58 s) goes on `/pricing/how-we-earn`
after its hero (`[{"slug": "/pricing/how-we-earn"}]`). The two new pages come from the styleguide seed
(step 1), so `sitepackage:films:seed` stops those two films with "No page …" until step 1 has created them.

A placement may also follow another film: `{"slug": "/", "after": {"film": "lab-overview"}}` goes right
after that film's transcript on the same page (the `<id>-transcript` marker of its first placement). When
that film is not on the page yet, the placement fails with a message naming the film and the page, the
command goes on with the next film and exits non-zero; film folders run in sorted order, so a film that
sorts first is already there in the same run. Optional `film.json` keys for the video element: `variant`
(`default`, or `portrait` for a 9:16 player beside the text), `autoplay` (default `true`; `false` sets the
file reference's autoplay to 0, so the film starts on a click, with sound and no sound button), `eyebrow`
(default "Film") and `caption` (the plain-text note below the player, default empty). Optional
`captionTracks` maps language codes to WebVTT filenames, for example
`{"en":"film.en.vtt","de":"film.de.vtt","zh":"film.zh.vtt","hu":"film.hu.vtt"}`.
Without it, the original single `vtt` file is used. Desiderio 4.32+ accepts up to ten tracks,
reads their language from the filename and selects the current page language by default.
A link to a page of the Desiderio site in
`description` or `caption` is written `{{page:<slug>}}` (`<a href="{{page:usability-slogans}}">`); the
seeder turns it into `t3://page?uid=<uid>` of the default-language page with that slug, and a slug the site
does not have stops the film with an error.

For a film with translated captions, set `burnedInCaptions: false` in its spec before
rendering, then run `node packages/site_package/Build/Film/translate-film-captions.mjs
--film=visual-editor --languages=de,zh,hu`. Every narration line must already have a
translation in the site's memories. The script preserves cue times, creates the VTT
tracks, updates `captionTracks` and adds the timestamped transcript to those memories.
Commit the generated files and memories together. Then seed the film and translate
its page. The Visual Editor film uses this flow; the voice and screenshot UI remain
English, while the page copy, captions and transcript are available in four languages.
After inserting or reordering scenes, regenerate narration before rendering; retained
audio is buffered before renumbering so earlier writes cannot replace later takes.

The film specs (`packages/site_package/Build/Film/films/`) have two more scene builders in `film.html`:
`stats` (two to four glass tiles whose numbers count up from 0, each with a label and a note, the
palette's first colour glowing behind the tile the narration is on) and `terminal` (an agent session: a
prompt typed character by character, then real output lines with success, warning, error and muted
colours, highlights in the accent colour, scrolling, and an optional result image or clip sliding in).
A spec's `background` picks a style from `lib/backgrounds.mjs` (`aurora` by default, the look of every
film so far, or `mesh`, `grid`, `orbits`, `pulse`, `bands`, which also add a sheen over the frames).
The ten skill films use `films/skill-film.mjs`: `skillFilm({ slug, name, sub, hook, prompt, work,
result, guardrail })` builds the seven-scene structure (hook, title, "You say", "It works", "The
result", "The guardrail", end) for `/ai/agentic-skills/<slug>`, and `render-films.mjs --list` warns
when one runs longer than its 50 s cap. `render-films.mjs --spec=<file>` previews a spec module that is
not registered in `films/index.mjs`.

`ddev lab-update <package>` runs steps 1–3, 4a, 5 and 14 and the legacy redirects after a
Composer update. It refuses to run while development clones are linked. The
styleguide seed leaves the Templates overview (step 4) alone, so run step 4
only after its source changed, then step 5.

## Updating the local model charts and films

The local model overview and each model guide read the same
[benchmark snapshot](../../packages/site_package/Resources/Private/Data/Content/model-benchmarks.yaml)
when TYPO3 renders a page. The five films read this snapshot at build time.
There is no scheduled import or request to X or Artificial Analysis during rendering.

1. Check the [Artificial Analysis leaderboard](https://artificialanalysis.ai/leaderboards/models)
   and the original comparison linked under `original`. Use the same model release,
   reasoning effort and index version for both figures. Check older releases such as
   [Inkling Small](https://artificialanalysis.ai/models/inkling-small) on their own model pages.
2. Update the quoted ISO date, version and sources. Give each model its rounded index
   `score` and weighted `usd` per index task at that effort. Use a decimal point,
   `0` for zero and `null` for no public API. The log plot and its Pareto line
   use the positive prices in this selection. The ranking includes every row.
3. Keep the `guide` slug for each Lab model. The overview highlights the slugs in
   `featured`. A guide highlights its own row. The three access categories are
   `proprietary`, `restricted` (open weights with commercial restrictions) and `open`.
4. If the narration or local hardware changes, edit the four languages and two
   on-screen labels in [model-film-copy.json](../../packages/site_package/Build/Film/model-film-copy.json).
5. Run `ddev lab-models` on a Mac with the [film build dependencies](../../packages/site_package/Build/Film/model-films.md).
   It renders and checks the MP4s, posters, transcripts and captions, seeds Developer
   tools, updates the model films and translates the section. Run `ddev lab-models --check`
   for a read-only check including the shared benchmark and narration hashes.
   Check `/de/developers/local-models/#intelligence` and one guide. Include the
   fixtures and translation fragments when committing the change.

For a new guide, copy the core blocks from Mistral 5 Flash, add the film copy and placement name, its card and
hardware row to the overview, rebuild the translation fragments and run the Developer
tools seed and translation steps above. On the first installation of the content block,
publish its assets with `ddev exec vendor/bin/typo3 content-blocks:assets:publish` and
flush the system caches.

## Event search pages

The two searches under `/extensions/events/` share the same 24 sample
conferences. The `search/` page uses sf_event_mgt for keywords and a date range.
The `solr-search/` page uses the EventSearch site set for both suggestions and
full-text results. It reuses Desiderio's event index. For a quick check, choose
**February 2027** and search for **Berlin**. Only the Berlin conference should remain.

After changing `Data/Content/features/events/`, update the translation memory
and seed the pages in the web container.

```sh
php packages/site_package/Build/Scripts/build-developer-tools-memory.php --feature=events
vendor/bin/typo3 sitepackage:seed-developer-tools --feature=events
```

Set `EVENTS_SOLR_UID` to the default-language page ID printed for
`/extensions/events/solr-search`. The ID varies by installation.
Translate the overview and all four menu entries together.

```sh
vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages="10921,10922,10923,10924,${EVENTS_SOLR_UID:?Set the Solr search page UID}" --fail-on-missing
vendor/bin/typo3 cache:flush --group=system
vendor/bin/typo3 cache:flush --group=pages
```

## TYPO3 project reports, software factories and the Austrian directory

Edit the four languages in `packages/site_package/Resources/Private/Data/Content/`.
The `developer-tools` folder contains Software factories and Devin. The `practice`
folder contains the upgrade hub, three reports, the directory and
a set of cards on the existing Resources page. Run the memory builder once for
each changed folder. The same flags with `--check` verify the result.

```sh
ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php
ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --practice
ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools
ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --practice
ddev exec vendor/bin/typo3 sitepackage:films:seed --film=updates,saferinternet,guetezeichen,combsol,publicsites,factories,devin
```

Translate the page IDs printed by the two seeders as described below, then flush
the caches. The [practice film instructions](../../packages/site_package/Build/Film/practice/README.md)
describe the original footage and how to rebuild it. To change the interactive
upgrade diagram, edit its four JSON sources and run
`python3 packages/site_package/Build/Diagrams/Upgrade/build.py`. On the first run,
the builder downloads Archify 3.3.5 from GitHub into the user cache and verifies
the pinned Git revision before execution. For an offline build, point
`ARCHIFY_CLI` to an existing 3.3.5 `archify/bin/archify.mjs`. Each output must
pass Archify's showcase checks and include the version and software notices.

All seven workflows and the translated Typewright sequences share the viewer
translations in `Build/Diagrams/Upgrade/<language>.json`. For Typewright labels,
notes and cards, edit `Build/Diagrams/Typewright/{de,zh,hu}.json` and run
`node packages/site_package/Build/Diagrams/Typewright/build.mjs` followed by
`npm run build`. The English sequence keeps its original standalone viewer.

After editing the Hungarian catalogue, rebuild the Hungarian readers from the lab root.

```sh
(
    set -e
    for source in workflow.mjs Architecture/build.mjs Hosting/build.mjs Predictions/build.mjs Scorm/build.mjs Typewright/build.mjs; do
        ARCHIFY_LANGUAGE=hu node "packages/site_package/Build/Diagrams/$source"
    done
    npm run build
)
```

The upgrade, review, Kaniko and SCORM workflows share the light and dark
Webconsulting palettes in `Build/Diagrams/workflow.mjs`. The embedded view
fits the lanes and return paths while the standalone viewer keeps its full canvas.
After rebuilding an Archify diagram, run `npm run build` in the lab root.
Vite publishes themed readers for the lab and Agent Nexus under
`/_assets/vite/archify/` and keeps the portable HTML originals intact.
Classic follows the Desiderio theme editor in embedded diagrams. The link to
the full viewer carries the settings selected when the viewer is opened.

The shadcn/ui architecture comparison uses the registry, rendering and
integration workflows. Run `node packages/site_package/Build/Diagrams/Architecture/build.mjs`
to generate the interactive diagrams in all four languages, then `npm run build`.
To replace the old images on an existing site, run
`ddev typo3 sitepackage:seed-developer-tools --architecture` and translate the
reported page with `ddev typo3 sitepackage:content:translate --site=desiderio --pages=<uid> --fail-on-missing`.

For the AI predictions article, edit `Content/predictions/jones.yaml` and run
the translation memory builder and `sitepackage:seed-developer-tools` with
`--predictions`. Translate the printed page ID. To rebuild its editorial workflow,
run `node packages/site_package/Build/Diagrams/Predictions/build.mjs` from the
lab root. It uses the same Archify CLI and the Webconsulting palette from the
local Agent Nexus checkout.

A fresh install needs the extension schema including `tx_sitepackage_publicsite`,
the published Content Block assets and Desiderio's four Solr cores. After the page
seed, `ddev exec vendor/bin/typo3 sitepackage:public-sites:index` imports the checked-in
snapshots into TYPO3 and replaces only the directory documents in each core. It
checks every new batch generation before retiring old URLs. Flush the page caches
afterwards. A full `sitepackage:solr:reindex --index` also restores the directory.
The directory facet and profile links are part of the standard Desiderio search.

### Refreshing the source data

The import runs offline. Fetching new source files is a separate manual step.
The first script verifies the URL, institution and relationship counts from the
[Austria Websites v2 API](https://www.webconsulting.at/api/austria-websites/v2?stats=true).
The second script checks the federal ministry and public university lists, then
follows public links to legal notices. It uses Python with `aiohttp`, `lxml` and
`protego`. Use a new local cache for each survey, reusing it only to resume that survey.

```sh
cache="$(mktemp -d)/public-profiles.jsonl"
python3 packages/site_package/Build/Scripts/public-sites.py
python3 packages/site_package/Build/Scripts/public-profiles.py "$cache"
python3 packages/site_package/Build/Scripts/public-profiles.py "$cache" --imprints
ddev exec vendor/bin/typo3 sitepackage:public-sites:index
ddev exec vendor/bin/typo3 cache:flush --group pages
```

The optional second pass revisits incomplete attributions. Keep the local cache
out of Git. Version the two compressed snapshots together. Check the dated
coverage paragraph in `practice/20-publicsites.yaml` and update it when needed.
The missing-URL count measures records in the baseline register, not missing domains.
A profile represents a distinct address and retains the related register entries.
Purpose is inferred from the source category. Subjects come from headings and
links. Attribution is automated and can be incomplete. Review corrections in
`public-sites-reviewed.json` against the cited notices and update the review date.
A later crawl supersedes older editorial checks.

## Translating part of a site

`sitepackage:content:translate` does not have to translate everything. The
filters combine, and whatever falls outside them is neither read for the report
nor written: no localize, no field update, no "missing" entry. `--dry-run`,
`--missing` and `--fail-on-missing` cover only the filtered part, and the
"Unused entries" column shows "–" for a filtered run (it would otherwise list
the rest of the memory). The first output line names the active filter.

| Option | What it selects | Example |
|---|---|---|
| `--site=` | the site: canon key, root page uid or site identifier (the memory folder is the canon key) | `--site=astryx`, `--site=1290`, `--site=astryx-typo3` |
| `--languages=` (or `--lang=`) | target languages as ISO codes or language ids, mixed allowed; default every language but the default one | `--languages=de`, `--languages=1,3`, `--languages=de,3` |
| `--pages=` | only these pages and what is stored on them | `--pages=1032` |
| `--recursive` | with `--pages`: every page below them too | `--pages=1291 --recursive` |
| `--tables=` | only these record kinds: `pages` (the page rows), `tt_content` (the content of the pages) or a `recordTables` entry of the scope; collection items and file references follow their parent | `--tables=tx_news_domain_model_news` |

```bash
# One page, one language (a runner after a payload or a single-page reseed):
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --languages=de --pages=1032
# A whole subtree of the Astryx site into German:
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=1290 --languages=de --pages=1291 --recursive
# Only the page titles and descriptions, as a check:
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=astryx-typo3 --tables=pages --dry-run --missing=-
# Only the news records of the Desiderio site, Chinese and Hungarian:
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --languages=zh,hu --tables=tx_news_domain_model_news
```

Translate a page that has no translation yet without `--tables`, or with
`--tables=pages,tt_content`: its content shows in a language only once the page
itself exists in that language.

### Reseeding one page and translating only it

`desiderio:styleguide:seed --pages=` (desiderio 4.30.0) reseeds only the named
pages (uids or slugs as the seeder writes them, `home` or `/` for the root).
Reseeding a page deletes its translated content, so pass the uids of its last
line (`Reseeded pages: …`) to the translate command:

```bash
ddev exec vendor/bin/typo3 desiderio:styleguide:seed --pages=/pricing/how-we-earn
# … Reseeded pages: 8341
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=8341 --fail-on-missing
```

Measured in the lab on 2026-11-05: 5 s for the reseed, 20 s for de, zh and hu.

### The Astryx site

The Astryx site (root 1290, `--site=astryx`) has English and German. Its memory
is `Resources/Private/Data/Translations/astryx/de.json` (2,581 entries; page
titles match `AstryxSiteDefinitions::germanPageTitles()`, so the seeder and the
translate run agree). After `astryx-typo3:site:seed --content`:

```bash
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=astryx --languages=de --fail-on-missing
```

A full Astryx run takes about 8 minutes in the lab (786 new elements); a rerun
with nothing to do takes 11 seconds.

## Checking the result

```bash
ddev exec vendor/bin/typo3 sitepackage:content:audit --site=all
ddev exec vendor/bin/typo3 sitepackage:content:audit --site=all --baseline=var/content-audit/baseline.json
```

The audit reads what the sites show. Before seeding, check the source files:

```bash
ddev exec php packages/site_package/Build/Scripts/lint-copy.php --site=desiderio packages/desiderio/ContentBlocks/ContentElements
ddev exec php packages/site_package/Build/Scripts/lint-copy.php --site=desiderio --php='Webconsulting\Desiderio\Data\StyleguideShowcasePages::homeContent'
```

## Traps

- **Never run `innesto:seed 1032` without `--element`.** It skips only the element types already on the page, so it brings back the 13 elements the Innesto demo dropped. The payload deletes them by uid, so after an `innesto:seed --force` the uids in `innesto-demo.payload.json` must be updated.
- **New image, new file name.** The FAL seeders import by file name and never
  re-import a name they already know.
- **Never blank a field in a fixture.** The resolver fills empty fields with
  generated filler, and pads collections to three items.
- **Change a page's title or its slug, not both.** Seeders find pages by
  parent plus title or slug; changing both creates a second page.
- **Payloads are uid-keyed.** `expect` guards against overwriting rows that
  changed after the export. After a reseed of seeded sites, their uids are
  new, which is why seeded content lives in seed sources and not in payloads.
- **A changed English text needs a new translation.** The Desiderio
  translation memories are keyed by the English text, so they survive a
  reseed, but a rewritten headline has no translation until someone adds one;
  until then the language pages show the English text. After changing seed
  copy, run `sitepackage:content:translate --site=desiderio --dry-run --missing=-`:
  it lists every English text without a translation, per language, with the
  page and field it belongs to. Add the translations to the memories and run
  the command again. `--fail-on-missing` makes that check fail a script.
- **Solr doesn't notice seeders.** They write through SQL, so run
  `sitepackage:solr:reindex --index` afterwards. The same goes for
  `sitepackage:content:translate`: it switches off Solr's record monitor while
  it runs, which otherwise builds the page's TypoScript for every translated
  record and kept a full run busy for hours.
