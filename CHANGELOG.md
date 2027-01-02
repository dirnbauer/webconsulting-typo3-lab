# Changelog

All notable changes to Webconsulting TYPO3 Lab are documented in this file.

## Unreleased

### Search statistics stay small — 2027-01-02

- `tx_solr_statistics` had grown to 539 MB on production, mostly through
  automated requests. Visitor searches are no longer recorded for now. The
  list of frequent searches stays visible and shows 100 sample entries from
  `Resources/Private/Data/Search/frequent-searches.json`, spread over all
  sites and languages with a search. A small note below the list on the
  Desiderio site says how to switch recording on.
- With `SearchStatisticsPolicy::RECORD_SEARCHES = true`, real searches replace
  the samples. The same term then counts once in 24 hours per address range,
  and side searches, internal probes and requests with DNT are skipped.
- Run `sitepackage:search-statistics:setup` once after the update. It previews
  the cleanup; `--execute` (on production with `--allow-production`) creates
  the daily Scheduler task `sitepackage:search-statistics:prune`, cleans up
  and rebuilds the table. Then run `sitepackage:seed-developer-tools`
  and translate `/developers/scheduler-and-settings`.
- The Friendly Captcha test mode setting is gone from the Desiderio site. It
  only produced a warning in the production log.

### German LLM providers for TYPO3 — 2027-01-02

- The local models overview links to a comparison of five German APIs in English,
  German, Chinese and Hungarian. It includes prices, quantisation, separate
  Hetzner and mittwald measurements and setup instructions for nr-llm.
- Run `sitepackage:seed-developer-tools --local-models` and translate the local
  models overview and the new provider page with `sitepackage:content:translate`.

### Search engines skip the invented conferences — 2027-01-01

- Google Search Console listed a sample conference as a real event and reported
  missing fields. The event and registration pages now carry `noindex`, like
  the sample jobs and the sample shop. Run `sitepackage:seed-events` once after
  the update.
- `robots.txt` closes the filter combinations, the months of the calendar and
  the calendar files of the events. Google had followed them by the thousand.
- Desiderio 4.47.6 adds the image and the organiser's address to the structured
  data of an event.

### Ask TYPO3 which Scheduler tasks are missing — 2026-12-30

- `vendor/bin/typo3 scheduler:suggest` lists the recommended Scheduler tasks
  that do not exist yet, with schedule, reason and a note if a task deletes
  data. `--all` adds the existing ones, `--format=json` is for scripts. The
  command only reads. The Scheduler Advisor page explains it in all four
  languages, and the Scheduler guide links to it.

### The Technology film no longer names an old number — 2026-12-28

- The film on the Technology page said and showed 67 Fluid components. The
  sentence is recorded again without the number, and the pictures show the
  current 76. Captions and transcript follow in all four languages, and so do
  the pictures beside the film.

### Films and pictures show the current numbers — 2026-12-28

- Fifteen films showed older pages with numbers such as 63, 66 or 67 Fluid
  components: the homepage film, the llms.txt film, the overview of the lab,
  the content element films and the theme editor film. Their pictures are new.
  Fourteen keep their narration and captions.
- The theme editor film is recorded again, because the header menu it explains
  is now called "Design system". Two sentences, the captions in four languages
  and the steps on the page use the new name.
- 42 pictures in the galleries beside the films and three tiles in the feature
  list are new as well.
- `theme-editor/record.mjs` records the theme editor film without manual steps.

### Scheduler Advisor warns before it creates tasks — 2026-12-28

- Before creating tasks, the Scheduler Advisor now says that they will change
  the installation and names the selected ones that delete or anonymise data.
  Those tasks also carry a badge in the list. Without a confirmed warning, for
  example with an outdated script in the browser cache, nothing is created.
- Suggested tasks for old Powermail submissions and answers now keep the data
  for 90 days instead of 30.

### MFA optional for backend logins — 2026-12-28

- Production no longer requires administrators to set up MFA when they sign in
  with a password (`BE.requireMfa` is `0` instead of `3`). Accounts that already
  use an authenticator are still asked for it.

### Scheduler tasks run in production — 2026-12-28

- The server now runs the due TYPO3 Scheduler tasks every minute in the active
  release. It pauses during a deploy or a search index rebuild.
- The daily re-index of the Astryx demo site is off, because it emptied that
  site's search for up to two hours. Changed pages are still indexed every two
  hours.

### A light for dark mode — 2026-12-25

- In dark mode a thin lit thread runs below the menu, in the colours of the
  chosen theme. Page, cards and panels take on the theme's hue. Light mode is
  unchanged.

### New menu, homepage and shop name — 2026-12-25

- The menu shows all 30 extensions at once, in groups with headings and short
  hints. Pages moved to shorter addresses such as `/extensions/news`, and the
  old ones redirect permanently in all four languages.
- The homepage has less text. One list counts and shows 48 features with
  screenshots. The same list is on the Extensions page.
- A new page lists the Scheduler jobs we recommend, with the reason, schedule
  and settings for each: `/developers/scheduler-and-settings`.
- The menu entry of the demo shop is T3 Commerce, the name of Sven Wappler’s
  extension. The shop itself is still called Nook.

### Powermail Studio film — 2026-12-23

- The Powermail Studio page has a 44-second film with narration, captions
  and transcripts in four languages. It follows a contact form from the
  template to the preview.

### Extension updates — 2026-12-23

- Update 16 extensions to bring the revised German and English labels into
  the lab. Records List Examples and Records List Types move together to
  2.1.4. Webcon Newsletter remains a pre-release at 0.1.0-alpha7.

### Navigation — 2026-12-23

- Autotranslate and Kuma Health moved from Styled extensions to TYPO3 tools.
  The old addresses redirect in all four languages.

### Styled extensions — 2026-12-22

- Each of the 17 extensions has an overview with links to its examples.
  The index and navigation also open examples directly. Blog, News and
  Solr now have dedicated pages for browsing articles and searching the site.

### Skillflow 1.10.11 — 2026-12-20

- On skill pages, checkboxes replace bullets and align with the first line
  of each task. Wrapped text stays aligned on narrow screens.

### Conference calendar — 2026-12-20

- Desiderio 4.45.6 keeps the month grid visible on phones and lists each
  conference with its dates and location. The Today button returns to the
  current month in all four languages.

### Address search — 2026-12-20

- Desiderio 4.45.5 shows the industry and services as badges on address
  results. Long labels wrap on phones. The address link stays on the name.

### Maps and address search — 2026-12-20

- The Lab serves OpenStreetMap tiles through its own cache and displays them
  with locally bundled Leaflet. Maps load without an activation prompt.
- Desiderio 4.45.3 adapts map cards to the available space and theme. Address
  autocomplete includes cities and companies after reindexing.

### Newsletter preview — 2026-12-20

- Step 5 shows the selected theme immediately. It keeps the chosen width and
  light or dark appearance. Editors can restore hidden images and review AI
  suggestions for missing pictures and descriptions.
- Public newsletter images load on the first preview. Protected downloads
  continue to use their separate storage. Each demo footer shows the notice
  in the language of the issue.

### Desiderio 4.45.2 — 2026-12-20

- “Show more” now expands Solr filters beyond the first ten options. The
  sidebar shows the scrollbar and leaves space for keyboard focus outlines.

### Skillflow 1.10.10 — 2026-12-20

- The skill search now shows 20 December for `typo3-security` and
  `typo3-upgrade-run`. The catalog follows typo3-skills `6df3224`.

### Desiderio 4.45.1 and the live demos — 2026-12-20

- The homepage tour now shows the address directory, calendar, jobs, glossary,
  member login, protected files and newsletter. Its introduction links directly
  to the demos. Both new cuts have captions and transcripts in four languages.
- Desiderio shares record cards, filters and pagination across the extensions
  and Solr. Editors can change text in lists and detail views.
- The newsletter demo uses the first 0.1.0 alpha with delivery locked to a dry
  run. See [the setup and cleanup commands](docs/newsletter-demo.md).
- The lab includes backend modules for job applications and secure downloads.
  Their local Composer repositories are excluded from the standalone starter.

### Image Workbench 0.3.7 and Skillspector 1.2.7 — 2026-12-19

- `webconsulting/image-workbench` 0.3.7 (was 0.3.6): **Save as copy** previews
  and fills transparent backgrounds of PNG and WebP copies. Both packages now
  ship their GPL-2.0 `LICENSE`, which they declared but never contained;
  Image Workbench also lists the MIT notices of its bundled editor.
- `webconsulting/skillspector` 1.2.7 (was 1.2.6): the licence file only.
- `.ddev/mutagen/mutagen.yml` no longer carries ignore rules for the removed
  `apps/` folder (run `ddev mutagen reset` once).

### Innesto demo and Technical features — 2026-12-19

- `/innesto-demo/` opens with a hero, a 56-second overview film and the
  four-step guide "Add a new element in four steps" (tested with Magic UI's
  Bento Grid); the six grafted elements follow under "Examples".
- `/technical-features/` opens with the hero "How Desiderio is built" and a
  53-second film, and explains Content Blocks and typed Fluid components.
- Both pages and films in German, Chinese and Hungarian.
- Innesto 2.3.7 (was 2.3.6): `innesto:add` names `cache:flush` before
  `extension:setup`, and registering a graft keeps the comments of the site
  set's `config.yaml`.

### European Civilization Atlas on the Software hub — 2026-12-19

- Desiderio 4.43.1 (was 4.42.3): `/software/civilization-atlas` presents the
  European Civilization Atlas (Beta) with ten screenshots of the start page and
  the Austrian atlas, the credits of every data source and a thank-you to
  Andrej Karpathy for usaciv. The release also brings the Technical features
  hero of the earlier commit. The Software hub lists five products; the
  "Everything in this lab" card on the home page and on Lab and resources says
  "5 products" and names the Atlas.
- A 63-second overview film of the Atlas, narrated with Kokoro in the homepage
  voice, with captions in English, German, Chinese and Hungarian
  (`Build/Film/films/remake/civilization-atlas.mjs`). `narrate-kokoro.py` says
  Graz as "Grahts".
- `sitepackage:seed-redaktion` maps the new hub wording of Desiderio to the
  lab's own and names the Atlas in the hub's description and stack card.
- German, Chinese and Hungarian for the page, the hub, the overview card and
  the film in `Translations/desiderio/<lang>.d/civilization-atlas.json`.

### Repository cleanup — 2026-12-19

- Removed what nothing uses any more: the `.tarballs/` README about the
  v1.2.0 Fileadmin archive (the folder stays ignored for local exports), 14
  unreferenced demo images in `public/fileadmin/user_upload` (Fileadmin moves
  with `sync-coolify.sh`, so all of it is ignored now), the July demo skills in
  `skills/` (Skillflow reads its skills from typo3-skills since 1.7), the
  parked `.ai/mcp/mcp.json.disabled`, the completed Visual Editor 1.5/1.6 and
  Typewright plans, and four one-off reports from October.
- Removed `apps/news-native-studio`, the PULSE prototype of July 2026. Its
  successor is Typewright (formerly webconsulting Redaktion), developed in its
  own repository.

### Lufox, formerly Netresearch — 2026-12-19

- Netresearch DTT GmbH is now Lufox Digital GmbH (`github.com/lufox-digital`).
  Docs, comments, command descriptions and the AI Chat's system prompt name
  Lufox. Composer packages keep their `netresearch/*` names, PHP namespaces
  and the `/ai/netresearch-talk/` slug stay. Seed data and Desiderio's
  showcase keep the old English source on purpose:
  `sitepackage:apply-lab-highlights` rewrites it to the Lufox credits with
  their existing translations.
- Skillflow 1.10.7 (was 1.10.6): the skill search names Lufox as publisher of
  the 16 vendored skills, after typo3-skills re-synced them from Lufox.
- Skillflow 1.10.9: the skill dates follow typo3-skills e01ccc0, which credits
  every skill's author and the work it adapts. The TYPO3 Skills source is
  synced and both skill indexes are rebuilt.
- Skillflow 1.10.8: the seven writing skills are listed under the TYPO3
  Association, whose Content and Marketing Guide holds the original prompts.

### Records List Types & Examples 2.1.1 — 2026-12-08

- `webconsulting/records-list-types` ^2.1.1 and
  `webconsulting/records-list-examples` ^2.1.1 (were ^2.0.3): adds the Canvas
  view (with simplified single-row toolbar, floating selection bar, saved
  arrangements in `tx_recordslisttypes_canvas_layout`, and live/workspace
  relation links) and the filter provider switch (`georgringer/recordlist-filter`
  ^0.1, inactive under the default `native` provider).
- Enabled the opt-in Canvas view globally in
  `packages/site_package/Configuration/page.tsconfig`
  (`mod.web_list.viewMode.allowed := addToList(canvas)`).

### Before publication: what the public repository no longer carries — 2026-12-06

- `Build/Scripts/check-publishable.sh` fails on files and text that do not
  belong in a public repository (traces, dumps, archives, home folders,
  public IPv4 addresses, backend tokens, internal report paths); exceptions
  with their reasons are in `Build/publishable-allowlist.tsv`. It runs first in
  `Build/Scripts/runTests.sh -s quality`.
- The content canon merges a git-ignored `canon.local.yaml` beside
  `canon.yaml`; the patterns that name real streets and numbers live there.
- Snapshots refuse to build while `sitepackage:addresses:anonymise --dry-run`
  reports real address records. The vhost serves nothing from
  `fileadmin/_downloads` (allow-listed addresses had skipped the lab login there).
- Blog comments wait for approval on all four blog sites.
- `sync-coolify.sh deploy` and the GitLab deploy job read `COOLIFY_URL`,
  `COOLIFY_APP_UUID` (and `COOLIFY_SERVER_UUID`) from the environment.

### Secrets live in Coolify; the local lab reads them from there — 2026-12-06

- `config/system/secrets-from-environment.php`, required by production's
  `additional.coolify.php` and by the local `additional.php` (now copied from
  the tracked `additional.php.example`), sets the WorkOS keys from the
  environment and leaves `settings.php` in charge when a variable is unset.
- `Build/Scripts/pull-secrets-from-production.sh` copies the allow-listed
  WorkOS variables from production's web container into
  `.ddev/config.secrets.local.yaml` (0600, git-ignored); `--check` compares
  both sides by SHA-256. It never prints a value.
- `Build/Scripts/check-published-secrets.sh` tells whether production or the
  local lab still uses a value that must not be used again, against SHA-256
  fingerprints in `Build/Scripts/lib/published-secret-fingerprints.tsv`.
- `Build/Scripts/rotate-install-tool-password.sh` sets a new local install
  tool password without showing it.
- Inventory and rotation steps: `docs/coolify-deployment.md`, "Secrets: where
  they live".

### Rich text looks the same in the editors as on the page — 2026-12-05

- Visual Editor and backend form show rich text as the published page does
  (Desiderio: generated editor copies of every rich-text rule, content
  stylesheets for the `desiderio` and the classic presets). On the regression
  page 1253 the Visual Editor went from 809 differing values to 12, all of
  them CKEditor's own HTML rewrites.
- The lab's `default` RTE preset keeps inline `code` and the other elements
  that classic, news and blog content uses; italics are stored as `<em>` and
  list items without editing ids in both presets, so a save without an edit
  changes nothing beyond four documented rewrites. Twelve classic records
  that already carried the ids were cleaned through DataHandler.
- Published pages change only where intended: the Style class "Muted" is
  readable, headings and tables inside content-block rich text have a shared
  look, CTA Banner and CTA Gradient meet 4.5:1 in every preset
  (`Tests/E2E/rte-editing-parity.spec.js`).

### Whole-site check: crawl, references, fixes — 2026-12-05

- Every page of all 19 sites in every language was crawled at 390 and 1440 px
  (1,060 pages), and every external link, download, package name and install
  block was checked (852 URLs, 185 files, 52 packages, 32 install blocks).
  After the fixes, pages without any finding went from 133 to 568, and from
  549 to 1,021 when the report-only CSP notes are left out.
- Search: MTUG and the TYPO3 blog search a real results page; sites without
  one no longer show a search field; the corporate starter's search page has
  its results plugin; blog posts are indexed again.
- Languages: the German language packs are installed by `lab-update`; missing
  entries of the translation memories are added, a text finds its translation
  with or without a wrapping paragraph, and `lab-update` ends with a check
  that fails when a seeded English text has no translation.
- Links and versions: the Netresearch repositories that moved to
  `lufox-digital`, version statements that contradicted the lock file, the
  Powermail install block (in2code's Early Access release, a token is needed),
  the downloads page (what an outsider needs; DDEV 1.25.4), old `/features/*`
  links, the Poppy pages (private repository, access on request).
- No request to an outside host for an avatar; Vite ships fonts as files
  instead of inlining them, which ends the `font-src data:` reports.
- Fixes that live in other extensions are prepared in their clones under
  `packages/` (Innesto 2.3.5, Agent Nexus 4.1.4, Astryx 2.7.1, x402 paywall
  1.4.3); the
  Astryx translation memory has the German texts of its corrected seed, and
  the Typewright connector diagram is a named group, so its controls are
  reachable by keyboard and screen reader.

### Database cleanup: proven against real databases, safer on production — 2026-12-05

- `sitepackage:db:cleanup` has a functional test suite on MariaDB
  (`Build/Scripts/runTests.sh -s functional`, 29 tests) and a rehearsal on a
  synthetic database of 1.28 million rows (`-s functionalRehearsal`).
- Following the review of 2026-12-05: a deleted
  record that a remaining record refers to stays, with its parents (Powermail
  forms, pages and fields of kept mails and answers, and the same for every
  TCA relation); versions of deleted or missing workspaces are really
  discarded; the schema step runs only when named (`--step=schema`) and never
  drops unknown indexes; outside Development `--execute` needs `--step` and
  `--backup-confirmed`; the dry run lists per table what `--execute` removes,
  including what goes along; live pages below a deleted page and live records
  on pages that do not reach a root stay and are listed; the report is written
  after every step and when a step fails.
- `lab-update` exits non-zero when the cleanup failed; a reseed with the
  history switch says so on stderr; a unit test keeps every Composer
  requirement except nr-llm bounded. On production the command runs only
  with named steps and `--backup-confirmed`.

### Developer tools section — 2026-12-05

- A new first-level section "Developer tools" on the Desiderio site, after
  "Software", in en, de, zh and hu: an overview, OpenIDEA with t3-idea (with
  thanks to Patrick Gaumond), T3 Code (with thanks to Theo), local models
  (runtimes, install steps per operating system, how to connect a model to the
  coding agent, the IDE and nr-llm), Inkling Small, Qwen 4 35B, and the
  hardware page with four machines as worked examples. Every page lists its
  sources with the date they were read; speeds are published measurements of
  others, with their conditions.
- The pages come from one YAML file per page, seeded by
  `sitepackage:seed-developer-tools`, which `ddev lab-update` runs before the
  translation step. With the new entry, "Packages" moves into "More" in
  English, German and Hungarian.

### Blog post about the European Civilization Atlas — 2026-12-05

- TYPO3 v14 blog: "European Civilization Atlas: Europe's public data on a hex
  map", a walk through atlas.webconsulting.at with seven screenshots taken
  from the live application, a new category "Open data" and the tags "Open
  data" and "Maps". It says only what the Atlas itself shows or states. A unit
  test keeps the blog post definitions and their payload in step.

### Powermail Studio — 2026-12-05

- Form Studio is now **Powermail Studio**: package `webconsulting/powermail-studio`, extension
  `powermail_studio`, module Content → Powermail Studio (`/typo3/module/content/powermail-studio`),
  site settings `powermailStudio.*`, set `webconsulting/powermail-studio`. Nothing keeps the old names;
  the lab's site settings, Composer files and the remembered site in `be_users.uc` were moved by hand.
- The overview uses TYPO3's own frame: New form, Settings, reload and shortcut in the DocHeader; one
  heading; search, a filter with counts and sorting kept in the address; a compact table whose row actions
  are TYPO3 icon buttons with names (Edit, Rename, Duplicate, Hide/Show, Delete). Only core icons.
- Mail defaults (sender and receiver of every form that sets none) are shown on the overview and the
  editor's Delivery tab and can be set there by administrators; the server now checks addresses, header
  lines and pages, and writes `settings.yaml` without losing its comments.
- The editor's Close, Save, Undo and Redo moved to the DocHeader
  (`docs/plans/2026-12-05-powermail-studio.md`).

### nr-llm 0.55, nr-landingpage removed — 2026-12-05

- `netresearch/nr-llm` 0.55.2 (was 0.51.1), with `open-telemetry/api` 1.13.0
  and `open-telemetry/context` 1.7.0, which it now requires (nothing is emitted
  without an OpenTelemetry SDK). The lab and site_package require
  `>=0.51.1`, with no upper limit ("always the newest"), so later nr-llm
  releases come with a plain update. Skillflow 1.10.3, Skillspector 1.2.6 and
  Image Workbench 0.3.6, released without a limit on nr-llm, are installed.
  `composer validate` runs with `--strict --no-check-all`: the check for
  loose constraints is off because the open constraint is intended, every
  other warning still fails. No schema change, no new upgrade wizard; every
  nr-llm class the lab uses is unchanged.
- `netresearch/nr-landingpage` is removed with its content: the backend
  modules "Landing Pages" and "Content Workspace", the four shipped templates,
  the group `main`'s access to both modules, its site set and settings, the
  German label override, and the talk section "From briefing to page draft"
  with its screenshot on /ai/netresearch-talk (en, de, zh, hu). Its six empty
  tables and six columns on `pages` were dropped locally with
  `ddev lab-db-cleanup --execute --step=schema`; production still has the
  content and the schema.

### A reseed writes no history, translation diff sources emptied locally — 2026-12-05

- `ddev lab-update` runs its seeders with
  `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1`. On the command line, site_package
  then gives DataHandler a history store that writes nothing
  (`ReseedHistorySwitch`), so a reseed adds no rows to `sys_history`; it used
  to add about 28,000 rows and 127 MB, nearly all from the translation step.
  Backend editing, Form Studio, the Visual Editor and every command run
  without the variable write history as before.
- `sitepackage:db:cleanup` has a new step `g diffsource`. It empties the
  translation diff source (`l10n_diffsource`, `l18n_diffsource`) by SQL, so
  no history and no `tstamp` change, leaves workspace versions and protected
  tables alone, and changes the database only in a Development context;
  elsewhere it only reports. It is part of the default set and of the cleanup
  after `lab-update`; `--skip=diffsource` leaves it out. An editor loses the
  box "Changed in original translation" for existing translations; the field
  fills again with the next translation or save.
- The history rows of the reseeds of 2026-12-04 and 2026-12-05 were removed
  once (56,260 rows). Local database: 478 MB → 200 MB.

### Start page after a reseed — 2026-12-05

- `ddev lab-update` runs `sitepackage:home:stage-wall` after the seeders. A
  reseed creates the start page's elements anew as full-width tiles, so the
  "Stage and Wall" start page (2026-11-22) lost its tile widths with every
  update, and a database that never ran the command showed Desiderio's plain
  start page.

### Film pipeline: colour range, calmer cuts, footage that can be rebuilt — 2026-12-04

- Frames are encoded as limited-range BT.709 and tagged so (`lib/encode.mjs`;
  the films were full-range `yuvj420p` without colour tags). Films and
  posters, which are named after the MP4's content hash, are served with
  `Cache-Control: immutable` for a year (`public/.htaccess`).
- `film.html`: a veil in the stage colour covers a screenshot while its frame
  arrives and leaves (`veilOver`, in shots and montages), so a white page no
  longer flashes on the dark stage; the pictures of a montage dissolve in half
  a second; in the wide layout the label keeps away from what the shot looks
  at and leaves once it has been read.
- `capture-frontend.mjs --only=skills|clips` and `capture-backend.mjs
  --only=stills|screens` rebuild the footage that existed only in the film
  cache.

### Database cleanup — 2026-12-04

- `sitepackage:db:cleanup` (`ddev lab-db-cleanup`, a dry run unless
  `--execute`): records flagged deleted, orphans, versions of deleted
  workspaces, tables and columns no installed extension declares, stale
  transient rows, then the reference index and `OPTIMIZE TABLE`. Deletes go
  through the DataHandler without history and log rows; protected tables
  (nr-vault, received mails, `sys_history`, TypoScript of the sites) are
  reported and left. A workspace version is discarded in its own workspace,
  which is the only place the core removes it. `ddev lab-update` runs the
  steps that follow a reseed. First run on the lab: 532 → 471 tables,
  397 → 318 MB.

### Form Studio — 2026-12-04

- New extension `webconsulting/webcon-forms` (`packages/webcon_forms`, a path
  package until its own repository exists): the backend module Content → Form
  Studio builds Powermail forms with pages, fields, show-and-hide rules as
  sentences (powermail_cond, with Jev's questions when webcon_jev is
  installed), a preview with the site's templates and settings per site. The
  Desiderio site uses its set; forms are created in the folder "Forms"
  (`webconForms.storagePid`). Specification:
  `docs/plans/2026-12-04-form-studio-spec.md`.

### Powermail 14.3.0 — 2026-12-04

- `in2code/powermail` 14.3.0 from in2code's Early Access Packagist (was
  14.2.0; constraint `^14.3`). `in2code/powermail_cond` stays at 14.0.1, still
  in2code's newest release. 14.3.0 brings opt-in request tokens (off by
  default), nullable TEXT columns plus `optin_needed`/`optin_completed` on
  mails (applied by `extension:setup`, no upgrade wizard pending), keeps
  submitted checkbox and radio values when a form is shown again, and
  `aria-describedby` only for fields with a description.
- Patches decided by test on 14.3.0: the
  translated-plugin-form patch is still needed (unpatched, the German,
  Chinese and Hungarian contact form answer 200 and save nothing) and is
  rebased; the adwords-constant patch is gone, because 14.3.0 defines the
  marketing settings in its Main set; the three Conditions patches apply
  unchanged. Four in2code patches remain; `check-powermail`, the README and
  the comments that counted five say four.

- TYPO3 stays at 14.3.12, still the newest 14.3 release (security release of
  2026-11-17). `composer update -W` moved 48 packages and added
  `sebastian/version-requirement`; among the direct dependencies
  `netresearch/nr-vault` 1.13.0 (was 1.10.0), `netresearch/nr-mcp-agent`
  ^0.40 (was ^0.39.3, constraint raised), `friendsoftypo3/visual-editor`
  1.12.0, `georgringer/news` 14.1.3, `lochmueller/staticfilecache` 16.3.0,
  `netresearch/t3-cowriter` 3.28.11, `sgalinski/sg-apicore` 3.2.0, PHPStan
  2.4.0 and PHPUnit 13.5.1; the lower bounds in `composer.json` follow
  (`composer bump`). Held back: `netresearch/nr-llm` 0.55 and
  `netresearch/nr-landingpage` 0.10 until skillflow, skillspector,
  image-workbench and site_package allow nr-llm above 0.51; Symfony 8.2 and
  Doctrine DBAL 4.6, which TYPO3 14.3 and Content Blocks do not allow yet.
- Composer platform PHP 8.5.13, the release `Dockerfile.coolify` runs (was
  8.5.12).
- npm: Vite 8.4.1, Playwright 1.65.2, axe-core/playwright 4.14.1.
- Patches decided by test (`patches/README.md`):
  the EXT:solr backend-styles patch is gone (14.0.2 renders the same without
  it); the nr-vault inventory-lifecycle patch applies to 1.13.0 unchanged and
  stays; the t3g/blog icons stay; the five in2code patches stay until a newer
  Early Access release can be installed. The never-applied
  `patches/tests/netresearch-nr-vault-diagnostics-tests.patch` is removed.
  The two forks stay: friendlycaptcha upstream has not moved since 2.3.0, and
  upstream solr_numbered_pagination 1.0.5 lacks the partials the Search set
  reads.
- Fork era: `Build/Scripts/mirror-to-gitlab.sh` no longer mirrors the
  Powermail forks (their GitLab mirrors stay for old builds); the Powermail
  film's install commands in `Build/Film/data/features.json` name in2code's
  Early Access repository (the film is not re-rendered yet).

### Start page "Stage and Wall" — 2026-11-22

- The Desiderio start page (root page, every language) is proposal A "Stage
  and Wall", rendered on the server: backend layout `pagets__StageWall`
  (site page TSconfig) with template `Pages/StageWall`. The template renders
  the content area as Desiderio's start page does (same elements, order,
  anchors, one sr-only h1) and puts each element's place on its own tags as
  data attributes (`StartPage/StageWallPlan`, view helpers
  `sp:stageWall.plan` / `sp:stageWall.cell`); `StageWall/stage-wall.css`
  places by them and comes from the template's head, so no script inserts it
  and nothing flashes. A hero first and a film after it form the stage; every
  other element is a tile of a 12-column wall whose width the editor picks in
  the element's "Layout" field on that page (204–208: 4–8 of 12 columns, 290:
  docked under the tile above, 0: full width; default language decides). Rows
  never leave a hole, so reordering or adding elements keeps a whole page.
  The Visual Editor shows the wall with its widths and the stage as two
  blocks. `sitepackage:home:stage-wall [--dry-run] [--revert]
  [--allow-production]` sets the layout and the design's widths on the root
  page found by site, and takes them back.
- The switch now offers the earlier versions on top of it: `#home=classic`
  (the plain Desiderio start page), `#home=b`, `#home=c`; `#home=a` or
  `#home=off` return. The choice lasts for the browser tab (sessionStorage);
  an entry of the earlier switch in localStorage is removed. Proposal A's
  overlay files are gone (`Resources/Public/Home/a`).

### Desiderio 4.39.0 — 2026-11-22

- `webconsulting/desiderio` ^4.39.0 (was ^4.38.0): the page theme preset is
  the same in every language (`l10n_mode` exclude). `/de/`, `/zh/` and `/hu/`
  rendered the site setting (lagoon) instead of the root page's b0, and the
  element chapters lost their presets in translations. Data step once per
  installation: `desiderio:theme:sync-translations` (`--dry-run` lists).

### Element preview warm-up behind Basic Auth — 2026-11-22

- `Build/Scripts/warm-element-previews.php` runs `desiderio:library:warm` on
  the production host, where Apache asks every request for the lab's Basic
  Auth and the plain command got 401 for all 284 previews. With
  `BASIC_AUTH_USER` and `BASIC_AUTH_PASSWORD` set (the web container has
  both), requests to the lab's own host carry them; other hosts get nothing,
  and nothing is written to a file. Without them (DDEV) it runs the command
  unchanged. Production: `php -d memory_limit=3G
  Build/Scripts/warm-element-previews.php --site=desiderio` as www-data in the
  web container (284 warmed, 0 failed on 2026-11-22).

### Desiderio 4.38.0 — 2026-11-21

- `webconsulting/desiderio` ^4.38.0 (was ^4.37.0): pictures get a `srcset`
  (1x/1.5x/2x of the same processed file) and `sizes` from their box, so
  screenshots on the talk pages and 40 other templates stay sharp on
  high-density screens. 1x clients load the same files as before. No content
  or seed change; the new image sizes are processed on first render.

### Start page proposals A, B and C (opt-in) — 2026-11-21

- The Desiderio start page (root page, every language) carries one small
  inline script (`HomeProposalSwitch` middleware, CSP hash via
  `HomeProposalSwitchPolicy`). `#home=a|b|c` loads that proposal's
  `Resources/Public/Home/<x>/lab-home.css|js` and remembers it in
  localStorage; `#home=off` forgets it. Without a choice the page is
  unchanged and loads nothing extra.
- The script sits right after `<meta charset>`, never applies inside a frame
  (Visual Editor, backend previews) nor to `?editMode` requests, and uses the
  routed page type, so `sitemap.xml` gets neither script nor hash.

### Powermail check before each merge — 2026-11-21

- `ddev check-powermail` (`Build/Scripts/check-powermail.sh`) proves locally
  what GitHub CI cannot without the in2code token: the installed Powermail and
  Powermail Conditions match composer.lock, a reinstall from in2code applies
  all five patches, the running code contains them, the Powermail unit tests
  (lab and webcon_jev at the locked commit) and E2E journeys pass, `composer
  audit` covers both packages, and no file holds the token afterwards. One
  PASS/FAIL table; it refuses to run in CI.
- CI runs `Build/Scripts/check-patch-declarations.php` before dropping the
  in2code packages: every declared patch exists, is locked with its sha256,
  no patch file is undeclared, and every patch is a well-formed diff.
- A failed Coolify deployment now tells the reader that a patch or token
  problem in the image build needs `ddev check-powermail`.
- Opt-in pre-push hook (`Build/Scripts/install-hooks.sh`) that stops a push
  changing composer.lock, the patches or the Powermail templates without a
  passing check for that content; pull request template with the same note.

### Fixes before the merge of the 2026-11-20 round — 2026-11-21

- Production image: the PHP CLI gets an OPcache file cache
  (`docker/coolify/php-cli.ini`, `/tmp/opcache`, emptied at every start).
  Without it every `typo3` process compiled the ~250 MB TCA schema file and
  held about 900 MB after boot, so the AI chat workers ended after every poll
  (`--memory-limit=256`) and two loops rebooted TYPO3 non-stop. Apache does
  not read the file.
- Container start: `sitepackage:ai-chat:release-interrupted` marks the chat
  turns that the last stop or an OOM kill interrupted as failed (Retry
  button); a stop never reaches the workers as SIGTERM. `TYPO3_CHAT_RELEASE`
  (default 1); `TYPO3_CHAT_CLEANUP` can be set in Coolify again (default 0).
- Container start: the data wizards `nrLlm_stampProviderTrustZone`,
  `nrLlm_providerApiTimeout120`, `nrLlm_embeddingModelDimensions` and
  `nrMcpAgent_clearStoredApprovalNotice` run by name too;
  `nrMcpAgent_lastMessageTime` only runs after the message move succeeded.
- `runTests.sh` hands `COMPOSER_AUTH` only to its Composer steps: PHPStan
  stores the process environment in `var/phpstan`, which once put the in2code
  token into a file. The documented recipes use `docker exec -e`.
- CI deploys only when the commit its checks passed is still the tip of main.
- The talk seeder finds hidden pages (QueryBuilder without restrictions);
  the hub and lab overview films no longer name the retired AI Assistant film
  (the Node quality job was red); an E2E smoke test covers the talk pages and
  `/ai/ai-assistant`.

### vite-asset-collector 2.0.1, Desiderio 4.37.0 and Astryx 2.7.0 — 2026-11-21

- `praetorius/vite-asset-collector` 2.0.1 (from 1.18.4), with Desiderio 4.37.0
  and Astryx 2.7.0, which require `^2.0.1`. The lab renders no `<vite:*>` tag itself; site_package
  only sets `useDevServer`/`devServerUri`, which 2.x reads unchanged.
- `vite.config.js` states `resolve.preserveSymlinks: true`: 2.x no longer
  falls back to an entry's symlink target, and the manifest must be keyed by
  `vendor/webconsulting/<package>/…` for symlinked and copied packages alike.
- 2.x would load CSS entries with priority (before `page.includeCSS`) and
  preload every woff2 file; Desiderio and Astryx opt out in their page
  shells, so stylesheet order and font loading stay as with 1.x. The frontend
  E2E test checks the order, `modulepreload` for imports and at most four font
  preloads per page.
- Desiderio 4.37.0 presents Netresearch's AI chat on `/ai/ai-assistant` (slug
  kept; de/zh/hu in the `ai-chat.json` memory fragments) and contains the
  Powermail server-error change, so the lab patch
  `webconsulting-desiderio-powermail-server-errors.patch` is gone. The
  AI Assistant film is retired and the AI Assistant blog post says it is
  history. The Netresearch talk has all ten screenshots.

### TYPO3 14.3.12, Powermail 14 from in2code and the Netresearch AI stack — 2026-11-20

- TYPO3 14.3.12 (security release). Powermail 14.2.0 and Powermail
  Conditions 14.0.1 come from in2code's Early Access Packagist instead of our
  forks; the five behaviours the lab needs are composer patches. The token
  lives only in Coolify (build-only variable `IN2CODE_PACKAGIST_TOKEN`, mounted
  by `Dockerfile.coolify` as a BuildKit secret for the one Composer step) and
  in `~/.config/in2code/eap-packagist-token` on the developer's machine;
  `ddev lab-update` passes it without a command line, `auth.json` is git- and
  docker-ignored, and the public-snapshot scanner fails on a 60-hex token or a
  Composer auth block.
- GitHub has no copy of the token (owner decision of 2026-11-21). The Quality
  job runs `Build/Scripts/ci-drop-private-packages.php` before
  `composer install`: in the runner's throw-away checkout it removes Powermail
  and Powermail Conditions, their repository and patches, and recomputes the
  `composer.lock` content-hash and the `patches.lock.json` hash as Composer
  and composer-patches do. It refuses to run outside GitHub Actions without
  `--force`, is docker-ignored, and fails when another locked package needs
  the two or an unknown private Composer repository appears. CI checks
  everything else; the Coolify image build and a local run before each merge
  (README, "Verification") check the full install with the five patches.
- Netresearch's AI stack: nr-llm 0.51, nr-vault 1.10, the AI Chat
  (nr-mcp-agent 0.39), Cowriter 3.28, nr-landingpage 0.8 and nr-browser-ai
  0.9. The AI Chat replaces our `webconsulting/typo3-ai-assistant`, which grew
  out of it (docs/ai-chat.md).
- `sitepackage:seed-ai-stack` (idempotent, records by identifier, DataHandler,
  `--dry-run`): the chat's nr-llm configuration and task `backend-ai-chat`, the
  six Cowriter tasks, the chat's tool switches (readers on, writers only with
  nr-llm's approval step, default deny), the Netresearch modules for the group
  `main`, and the chat's task uid in `settings.php` (`--settings-only` at every
  container start, because the image rebuilds `settings.php`).
- The chat runs its turns in `ai-chat:worker` processes in both environments:
  mod_php's empty `PHP_BINARY` stops the extension's per-request processes in
  production. The entrypoint keeps `TYPO3_CHAT_WORKERS` (2) supervised worker
  loops, DDEV one loop from a post-start hook; the image gains `pcntl`.
- Container start: `ai-chat:cleanup --delete-after-days=90` replaces
  `ai-assistant:chat:cleanup` (same retention), the wizards
  `nrMcpAgent_migrateMessagesToTable` and `nrMcpAgent_lastMessageTime` run by
  name, and nr-llm's `nrllmAdr214SkillVersionDigest` is marked done without
  running (`sitepackage:upgrade:mark-done`). Compose no longer pins
  `TYPO3_RUN_WIZARDS` to 0; `TYPO3_CHAT_CLEANUP` stays pinned off (its first
  run deletes about a hundred conversations older than 90 days).
- Cowriter buttons in the Desiderio preset and TYPO3's default preset
  (site_package presets that import the originals and append); the Desiderio
  site gets the `netresearch/nr-landingpage` and `netresearch/browser-ai` sets.
- Not installed after a rehearsal: nr-passkeys-be/-fe (passkey button on both
  production login pages by default), nr-http-guard (blocks all outgoing
  requests by default), nr-repurpose (needs ffmpeg and Chromium); nr-ai-search
  is private.
- Records List Types and Examples 2.0.3 (the page language service of the
  core Records controller since TYPO3 14.3.11, with the orphaned-language
  warning) and Astryx 2.6.3 (German theme overview, localized page layouts).
  Both lab patches are gone.

### Visual Editor Enhancements 1.7.0, Desiderio 4.36.0 and the re-voiced film — 2026-11-08

- Visual Editor Enhancements 1.7.0: entry rows on the page (user setting
  `tx_visualeditor_collectionRows = panel | appender | rows`, default
  `panel`), Duplicate, Undo removal of workspace delete placeholders, removal
  of entries with nested entries or image references after a bounded,
  counted preflight (`cascade.maxDepth = 3`, `cascade.maxRecords = 50`), and
  the first workspace draft allowed by default (`firstVersion = 1`, owner
  decision D1; `firstVersion = 0` restores the refusal).
- Desiderio 4.36.0 marks every collection row in its Content Block templates
  with `f:mark.item` (185 loops, 4 listed exceptions); anonymous output is
  byte-identical.
- The runtime suite gains eight 1.7 scenarios (rail, appender, duplicate,
  undo removal, nested cascade, first draft by default, axe on rail and
  appender): 30 scenarios. The 40-entry payload budget rises from 1500 to
  1750 ms (1.7 adds the cascade and duplicate checks per entry, about 12 %).
- The Visual Editor film (`visual-editor-da5d0874`): line 4 re-voiced for the
  1.6 Entries flow ("Rename an entry right in the list. For text and media,
  Edit in form opens the TYPO3 form."), rendered with the 1.6.1 screenshots,
  captions en/de/zh/hu.

### Visual Editor Enhancements 1.6.1 — 2026-11-07

- Visual Editor Enhancements 1.6.1 fixes the 23 confirmed findings of the
  1.6.0 review: collection actions follow Core's translation and workspace
  semantics (new refusal `synchronized`, `l10n_source` dependents, Core
  applicability, the staged eye on entries with nested members, translated
  parent locks), unlimited collections show the count alone (no more
  "3 / 99999"), multi-line titles keep their line breaks, a deferred entry
  reaches the page after Save, the inspector keeps its trigger in every
  layout and Entries explains a failed load. The install-wide recipe is
  `setup.override.tx_visualeditor_*`; `firstVersion` stays `0`.
- The runtime suite gains six 1.6.1 scenarios (typed title then Add entry
  then Save renders the entry, Escape after Add after, the anchored layout
  following the scroll after Add entry, a multi-line label, Entries with a
  403, a timing budget for the 40-entry team grid 194005) and reads its
  outside-the-mount element at run time (22 scenarios).
- Desiderio 4.34.1: the Entries, connected-translation and tray screenshots
  recaptured with 1.6.1 (count alone instead of "3 / 99999"), swapped in
  place on `/features/visual-editor`, `/target-groups` and
  `/target-groups/for-typo3-suite-buyers` in all four languages (24
  references, no reseed, no translation change); the features film
  definition points at the new files.

### Visual Editor entries inspector and action-bar labels — 2026-11-07

- Visual Editor Enhancements 1.6.0: an **Add entry** button in every action
  bar, the **Entries inspector** (move, visibility, add after, remove,
  staged titles, translations sync, workspace drafts, three layouts) and very
  small labels on every action-bar button (user setting, default `caption`).
  First workspace drafts stay off (`firstVersion = 0`) until the owner
  decides.
- `Build/Scripts/ve-runtime.sh` runs the regular-runtime suite
  (`Tests/Integration/VisualEditor`): candidate install by git archive and
  restore, disposable fixture with admin, German editor, restricted
  `ve_editor` and a workspace (sessions, no stored passwords), 16 scenarios
  with axe, and a cleanup that proves no page row, draft, user, group or
  session remains.
- Desiderio 4.34.0: `/features/visual-editor` and the inline records showcase
  describe 1.6 (Add entry, Entries inspector, hover labels, per-language
  visibility, three layouts) with six live screenshots; the two Packages
  pages swap their Entries screenshot in place. 27 new de/zh/hu translation
  memory entries. The Visual Editor film gets the new pictures with its
  original narration and caption tracks (`visual-editor-23d98eff.mp4`):
  `render-films.mjs --refresh-picture` now redraws a film named on its own
  and compares captions by cue timing and text.

### Visual Editor settings and entries — 2026-11-06

- Visual Editor Enhancements 1.5.1 restores the element toolbar's field
  settings. Settings and entries share the same versioned JavaScript module.
- A labelled Entries action beside the settings icon opens a compact panel
  at the right. Entry titles open TYPO3's editing form; extra actions live
  in each entry's menu. Field settings show short collection shortcuts.
- Real-runtime checks cover the new entry form's save and close flow,
  keyboard entry access, nested navigation and German editor permissions.

### Targeted translation runs — 2026-11-05

- `sitepackage:content:translate` translates part of a site: `--languages=`
  (ISO codes or language ids, `--lang` stays as an alias), `--site=` (canon
  key, root page uid or site identifier), `--pages=` with `--recursive` for
  whole subtrees, and `--tables=` (`pages`, `tt_content` or a record table of
  the scope). The filters combine; dry runs, `--missing` and
  `--fail-on-missing` cover only the selected part. See
  `docs/content/seeding.md`, "Translating part of a site".
- The Astryx site (root 1290) is translated into German: translation memory
  `Translations/astryx/de.json` (2,581 entries, Care and the model block
  included), 786 elements localized. desiderio 4.30.0 adds
  `desiderio:styleguide:seed --pages=` so a runner reseeds and translates
  single pages.

### Desiderio 4.29.1: follow-ups of the open-source model round — 2026-11-05

- The old dark pricing screenshot with the retired plans (Pro €49, Agency
  €149) is gone: six element fixtures show the current dark pricing screenshot
  or the dark contact form, the capture script no longer makes it, and a
  desiderio unit test keeps its name out of every source (desiderio 4.29.1).
- The content audit of the Desiderio site (root 505) reports 0 errors (64
  before). Shorter sentences at the source: desiderio 4.29.1 (design system
  page title and call to action, two alt texts, the news demo), webcon-jev
  0.3.2 (four example pages), webcon-templates 1.0.4 (film alt text, harvest
  step) and the lab's film specs and `film.json` (ten category films, the DOCX
  Editor, ten skill films, CapexOne). Two false positives fixed in the audit:
  inline code (`TYPO3_WORKOS_API_KEY`) counts as one word, and a closing
  quotation mark after a full stop ends the sentence when a capital follows.
- The English address folder 569 has the slug `/address` like its German,
  Chinese and Hungarian records (`desiderio/address-slug.payload.json`). A
  folder has no frontend URL, so there is no redirect. Page 555 ("Adressen",
  `/adress`) on Blog classico is untouched.
- The Astryx site offers Care, support hours, sponsored features and the
  Supporter next to its plans, with the model sentence and webconsulting GmbH
  as the seller; every price comes from Desiderio's `ShowcasePricing`
  (astryx-typo3 2.6.2).
- Desiderio and Astryx for TYPO3 have a GitHub "Sponsor" button
  (`.github/FUNDING.yml`) that leads to the How we earn page; GitHub Sponsors
  stays prepared as a comment until the owner has enrolled.
- Translation memories: 44 German, 48 Chinese and 48 Hungarian entries for the
  changed copy.

### Desiderio 4.29.0: the open-source sales model, the lab and talk pages, a lighter home page — 2026-11-05

- The Desiderio site explains how free software pays for itself: a **How we
  earn** page (`/pricing/how-we-earn`, "Free software, paid care") with the four
  ways to work with us, what is always free and what costs our time, Care
  (€390 a month per live site), Supporter (€190 a year) and sponsored features
  (from €1,290). The pricing page, the target-group hub and the three audience
  pages carry the model block, and every price comes from Desiderio's
  `ShowcasePricing`. The order page names webconsulting GmbH as the seller.
- The home page is trimmed to 15 sections with one film (the product film) and
  a "See the lab" link; `/resources` becomes "Lab and resources" with the lab
  cards and the other sites, and the talk page `/usability-slogans` is back below it.
- Films: a new 58-second film "Free software, paid care" (`how-we-earn`, fal
  voice George, aurora background) on the model page; three placements moved:
  the strategy film plays on the strategy page only, the lab overview film on
  `/resources`, Kurt's usability-slogans talk on `/usability-slogans` (its own
  block heading "The talk", British spellings in the transcript and captions).
- Translation memories in German, Chinese and Hungarian cover the new pages,
  the film texts and the QA fixes; the localized slugs of the audience pages
  follow the English ones (the old URLs redirect).
- `Tests/E2E/frontend.spec.js` and `Tests/E2E/usability-slogans.spec.js` check
  the new pages and the film placements; the content canon (`canon.yaml`) holds
  the prices, the services, the model sentence and the seller; the style guide
  example says "Paid plans add our time"; `docs/content/seeding.md` documents the
  new film placements.

### Desiderio 4.28.0: the Software section, Agentic skills, the strategy on the home page, 19 new films — 2026-11-04

- The Desiderio site gets a first-level **Software** section with four product
  pages (T3 Ops, Ledger, MedAtlas Austria, CapexOne Plus), an **Agentic skills**
  entry with ten skill pages in the AI section, the strategy's five points and
  the "Everything in this lab" overview on the home page, the "Not only TYPO3"
  additions on the strategy page.
  The header's download buttons are gone (`desiderio.header.ctaSlug` empty) and
  the Downloads page leaves the menu (`nav_hide` in `downloads-page.json`); it
  stays reachable from the hero, the CTA banner and the lab overview film.
- Films: one overview film per product page (t3-ops, ledger, medatlas, capex-one),
  the strategy film on the strategy page and the home page, the lab overview film
  on the home page, the agentic-skills film and ten skill films that show each
  skill on a real run, the AI hub film re-rendered for eleven tools, and Kurt's
  usability-slogans talk, the full five minutes as a portrait click-to-play block
  on the home page (presented by his AI avatar through HeyGen, composited in
  `Build/Film/talk/`, which also keeps the recipe for a short cut that is not
  shipped). The film pipeline gained a background module (aurora, mesh,
  grid, orbits, pulse, bands), a frame sheen, `stats` and `terminal` scene builders,
  a skill-film helper, `--spec` previews and a 50 s cap warning.
- `sitepackage:films:seed`: `placements` (several pages, after a header or after
  another film's transcript), cut folders (`short/`, `long/`), the video options
  `variant`, `autoplay`, `eyebrow`, `caption`, and `{{page:slug}}` links in film
  texts. Translation memories cover every new page and film in German, Chinese
  and Hungarian.
- `Build/Scripts/lab-mirror.sh` copies lab edits between the worktree and the
  DDEV checkout without overwriting another session's files; `docs/content/seeding.md`
  documents the new seeder options; `Tests/E2E/usability-slogans.spec.js` checks
  the talk block.

### Dependency update — 2026-11-04

- TYPO3 core stays on 14.3.10, EXT:solr on 14.0.2 (the Solr image pins are
  unchanged) and Desiderio on 4.27.4.
- Extensions: nr-llm 0.41.18 (was 0.41.7), sg-apicore 3.1.10 (was 3.1.7).
  nr-vault stays on 1.1.0: the lab's two audit patches (bounded range
  verification, inventory lifecycle) do not apply to 1.2.0, which still lacks
  the predecessor context; rebasing them is a separate follow-up. nr-llm 0.43 stays out: the lab, the site
  package, typo3-ai-assistant, skillflow, skillspector and image-workbench
  all allow only up to 0.41.
- Libraries: Symfony 7.4.23 and 8.1.10–8.1.11 patch releases, the Symfony
  contracts 3.8.1, league/commonmark 2.10.7, composer/semver 3.6.0,
  composer/class-map-generator 1.9.0, phpstan/phpdoc-parser 2.4.1. Doctrine
  DBAL 4.5 and Symfony 8 for the 7.4 components wait for TYPO3 core.
- Dev tools: PHPStan 2.3.5, PHPUnit 13.4.6 with php-code-coverage 14.5.1,
  which no longer needs theseer/tokenizer.

### Powermail from the GitLab mirrors — 2026-11-04

- Powermail and Powermail Conditional install from our GitLab mirrors
  `extensions/powermail` and `extensions/powermail_cond` over SSH, because
  the GitHub forks are private since 2026-10-27. The release commits are
  the same as before (14.0.3.9 and 14.0.0); CI and the image build read them
  with the read-only `GITLAB_EXTENSIONS_READ_KEY` (see
  [Coolify deployment](docs/coolify-deployment.md)).

### Two blog templates and 20 new posts on the TYPO3 v14 blog — 2026-09-27

- Desiderio's blog comes in two page templates now. "Blog – Classic" is a
  journal: a centred masthead, one post after another with a date leaf, the
  widgets in a sidebar, a drop cap and three small dots instead of rules.
  "Blog – Modern" is a magazine: the newest post as a large card, a card grid
  whose last row always fills and topic tabs; its posts get a table of
  contents, share buttons and a reading progress bar. Blog classico uses
  Classic, the TYPO3 v14 blog uses Modern
  (`blog-classico/page-template.payload.json`,
  `v14-blog/page-template.payload.json`), and both sites have a
  `websiteTitle` instead of showing "blog" and "14lts".
- The TYPO3 v14 blog has 20 new posts: one for each extension of this lab
  (Records List Types and its examples share one), an overview and one about
  the two templates, illustrated with the live screenshots from /features.
  They are written in `Build/Data/v14-blog/extension-posts.json`;
  `Build/Scripts/build-blog-posts-payload.php` turns them into
  `v14-blog/extension-posts.payload.json`. The two Easter posts show the
  pictures of their Blog classico originals.
- `sitepackage:content:apply` resolves `@<key>` references between the
  records of one payload, attaches files to records it creates in a second
  pass (before, such a file reference was stored without an owner), keeps a
  file's `description` as its caption and compares MM relations (categories,
  tags, authors) by uid, so a second run changes nothing.
- `sitepackage:content:apply` writes relations to records it creates in the
  same run in a second pass. DataHandler handles pages before every other
  table, so a new post lost its new categories and tags (no MM row, a count
  of 0) and only a second run added them. On production the 20 extension
  posts went without categories and tags until the payload ran again;
  `desiderio:blog:seed-pages` had meanwhile given them its default ones.
- Desiderio 4.13.2: Tailwind spacing utilities work on grids again. Card
  headers keep title and description 4px apart (was 24px), alerts,
  Powermail option lists and team grids get the gaps their templates ask
  for, pricing prices sit 0.75rem under the plan name, and a form's radio
  group no longer centres its last option.
- Desiderio 4.14.0: its CSS has no `.container` or `.table` class any more,
  which shared their names with Tailwind utilities. As in shadcn/ui,
  `container` is Tailwind's utility (extended with `@utility`) and tables
  are shadcn's Table markup; the preset matrix on /themes is such a table in
  a card and scrolls in a keyboard-reachable region on phones. The seed
  commands use the new templates: `desiderio:blog:seed-pages` keeps a blog's
  Classic or Modern template and gives any other blog Blog – Classic (The
  TYPO3 blog, 390, now uses it), `--layout=classic|modern` chooses, and the
  success stories get Blog – Classic with the next Desiderio reseed, as does
  the new /features/blog copy (German, Chinese and Hungarian are in the
  translation memories). [Seeding](docs/content/seeding.md) lists the
  blog payloads and when to regenerate the extension posts.
- The Desiderio site was reseeded and translated in the lab: /features/blog
  shows the two templates in all four languages, and the success stories
  use Blog – Classic in all of them. Desiderio 4.14.2 makes the styleguide
  seed give a page's translations the template it writes; before, the
  German, Chinese and Hungarian success stories kept the previous blog
  template. The translation memories gained the plain-text caption of the
  Blog – Classic screenshot, which the reseed reported as missing.

### Production can send mail — 2026-09-27

- Powermail forms on typo3-lab.webconsulting.at saved every submission and
  showed their thank-you text, but no email arrived: production wrote all mail
  to `var/log/mail.mbox`, and its configuration had no way to name an SMTP
  server. `config/system/additional.coolify.php` now reads
  `TYPO3_MAIL_SMTP_SERVER`, `_ENCRYPT`, `_USERNAME`, `_PASSWORD` and an
  optional `TYPO3_MAIL_FROM_ADDRESS` / `_NAME` from Coolify when
  `TYPO3_MAIL_TRANSPORT=smtp`. `docker-compose.coolify.yml` passes them
  through. Without a server it stays on `mbox`. See
  [Coolify deployment](docs/coolify-deployment.md).

### A sales menu, new prices and hero photos for Desiderio — 2026-09-27

- Desiderio 4.12.0: the site's first level reads Product, Features, AI,
  Solutions, Pricing, Resources and Download (was twelve entries). Features
  and AI are two hubs; the AI tools moved to /ai/<tool> with redirects from
  the old URLs in every language. Themes, the tech facts and the content
  types sit below Product; GEO and the TYPO3 v14 strategy below AI; the news
  and the Powermail Lab below Resources.
- New prices from the sales plan: Desiderio stays free with every release,
  and agencies buy yearly support plans (Studio €590, Agency €1,990, Partner
  €4,900), fixed-price services and a Launch Pack; a founding offer replaces
  the discount code. A /pricing page and
  an order page; Astryx 2.3.4 shows the same plans.
- Every first-level page and the homepage open with the same sales hero and
  an AI-generated photo (16:10, 1440 × 900). The Download page is a button in
  the header, and an AI transparency notice (EU AI Act, Art. 50) sits above
  the footer in all four languages.
- German, Chinese and Hungarian for all new copy (translation memories).
- Desiderio 4.13.1: a hero photo shows its own description as alt text,
  in the page's language, instead of repeating the headline.

### No more basic-auth prompts after a backend logout — 2026-09-27

- When a TYPO3 backend session ended, the open backend tab kept asking the
  browser for the basic-auth password on every click. TYPO3 answers the
  backend's AJAX calls with 401 once the session is gone, and Chrome takes a
  401 on a request that carried basic-auth credentials as a rejection of
  those credentials and forgets them. Behind basic auth, those answers now
  go out as 403 (site_package middleware `BasicAuthSafeBackendDenial`);
  the backend's own login refresh still asks for the TYPO3 login. Without
  basic auth in front (DDEV) nothing changes.

### Four fixes from the /features shoot — 2026-09-27

- Easy Workspace 1.10.1: in a workspace with its own mount points (Staging),
  the toolbar lists the drafts on every page below the mounts, not only on
  the mount pages. A mount point whose page is gone is logged and skipped.
- AI Assistant 2.0.3: a write approved in the chat appears under "Changes in
  this conversation" straight away and after reopening the conversation.
- DOCX Editor 2.4.3: the review dialog of "Edit in Word" is styled inside the
  backend, and its scripts load with the release's cache-busting suffix.
- Powermail 14.0.3.7 (our fork), Desiderio 4.11.1 and webcon_jev 0.2.14: the
  form list's "Used on Page" column finds every page that shows the form; the
  demo seeders store their plugins as the backend does.

### x402 paywall live on Blog classico — 2026-09-27

- The Blog classico site has an `x402_paywall` block (Base Sepolia testnet,
  0.01 USDC, x402.org facilitator), and the post "Wintersachen richtig
  verstauen" is sold in all its languages. The wallet is a placeholder nobody
  holds a key for; put your own Base Sepolia address into `wallet_address` to
  receive test payments.
- Page 1111 (the former "Aktuelle Temperaturen" site) is gone for good: the
  Staging workspace no longer mounts it, and its unused editor group is
  deleted, in the lab and on production.
- A CV that sat in `fileadmin/desiderio-styleguide/` is out of both web roots
  (moved, not deleted); a Word export of the Target groups page is the
  document for DOCX Editor demos instead.

### /features rebuilt with live screenshots — 2026-09-27

- Desiderio 4.11.0: /features lists every feature of the lab. A hub by
  category and 23 sales pages, ten of them new, each with live screenshots
  from this lab in a 16:10 gallery. The German, Chinese and Hungarian copy is
  in the translation memories (about 1,000 new strings per language).
- `sitepackage:seed-ai-manuals` is gone, with its three screenshots: the
  nr-llm page is one of the Desiderio /features pages now, and the Cowriter
  manual it also removed is gone from every environment.
- Fixes found while taking the screenshots, each in its own release:
  x402 Paywall 1.4.1 (the simulator can run a scenario again), webcon-jev
  0.2.13 (the Jev routing tab and the condition rule's decision field load
  on MariaDB), AI Assistant 2.0.2 (a reopened conversation no longer shows
  its reads as writes), Image Workbench 0.3.1 ("Edit image" in the file list
  context menu works) and Astryx 2.3.2 (the theme field no longer says
  there are seven themes).
- The Staging workspace listed a deleted page (1111) as a mount point, which
  made TYPO3's own workspace listing fail in Staging; the mount is removed in
  the lab database.

### Cowriter removed — 2026-09-26

- The lab no longer ships `netresearch/t3-cowriter`: it is out of
  `composer.json` (package and VCS repository), the lock and the site
  package. Its lab integration is gone with it: the `cowriter` default RTE
  preset, the Desiderio preset override (`DesiderioCowriter.yaml`), the Visual
  Editor preload middleware and its test. Rich-text fields use TYPO3's default
  preset again, and Desiderio's elements their own `desiderio` preset.
- `sitepackage:seed-ai-manuals` keeps the nr-llm manual and deletes the
  Cowriter manual (`/features/cowriter-manual`, with its content, translations
  and two screenshots) where an earlier run created it.
  `sitepackage:configure-ai-examples` deletes the ten `cowriter_*` nr-llm tasks
  instead of creating them. The translation memories lost the manual's 19
  texts per language.
- In a database that had Cowriter installed, drop `cache_cowriter_ratelimit`
  and `cache_cowriter_ratelimit_tags` and the `t3_cowriter` entry in
  `sys_registry` after deploying.

### Friendly Captcha keys from Coolify — 2026-09-26

- The `desiderio` and `mtug-camp-munich-2026` sites read their Friendly
  Captcha sitekey and API key from `FRIENDLYCAPTCHA_SITE_KEY` and
  `FRIENDLYCAPTCHA_API_KEY`, which `docker-compose.coolify.yml` now passes
  through. Both sites had carried the DDEV placeholders `ddev-site-key` and
  `ddev-secret-key` into production, so every captcha-protected form on
  typo3-lab.webconsulting.at rejected its submissions. That lasts until both
  keys are set in Coolify and the lab is redeployed. DDEV is unaffected: its
  Development context bypasses the captcha.

### Classic Records module views — 2026-09-24

- Use Records List Types and Records List Examples 2.0.0 together. These
  releases restore the earlier Grid, Compact, Teaser and example view markup,
  including Grid cards with field labels and values. All view choices remain
  in the Records module.
- Restore the filter panel's inset spacing; the 1.3.0 stylesheet referenced
  record-list padding variables outside the element that defined them.
- The deployment pin check now rejects different release numbers for the two
  Records List packages.

### Desiderio in German, Chinese and Hungarian — 2026-09-24

- Every page of the Desiderio site now has a German, Chinese and Hungarian
  version: page titles, navigation titles, SEO fields, every content element
  with its collection items, image texts, the 22 news articles, the success
  story tags and categories and the Powermail forms (Chinese and Hungarian;
  German comes from the Powermail seeders). Until now 61 pages (German) and 81
  pages (Chinese, Hungarian) fell back to English, and no main content element
  was translated.
- **`sitepackage:content:translate --site=desiderio`** (site_package) writes
  them. The translations live in translation memories keyed by the English
  text (`Resources/Private/Data/Translations/desiderio/{de,zh,hu}.json`), so a
  reseed with new uids gets them back; `scope.json` names the pages other
  commands translate. It localizes through DataHandler in connected mode,
  updates in place (a second run changes nothing), writes live rows only and
  refuses the Production context without `--allow-production`.
  `--dry-run --missing=-` lists English texts that have no translation yet.
  It runs as step 4 of the seeding order and in `ddev lab-update`.
- **desiderio 4.5.0**: complete German, Chinese and Hungarian frontend labels
  and a translatable theme-preset overview. site_package overrides the
  EXT:blog, EXT:news and EXT:powermail labels the Desiderio templates show but
  those extensions (or the German language pack) do not translate.
- **desiderio 4.5.1** and **webcon-jev 0.2.5**: the German Powermail thank-you
  pages and the German intros of the Jev examples show in German. Both seeders
  stored that content on the pages' translation records, where TYPO3 never
  looks. A desiderio reseed no longer hides the Chinese and Hungarian
  Powermail pages.
- Blog classico: the English and Chinese blogs name their tags (and in
  Chinese the categories and news tags) in their own language
  (`blog-classico/translations-records-*.payload.json`).
- The content audit splits Chinese sentences at full-width punctuation, and
  the canon checks the German Desiderio pages for "Sie".
- EXT:blog tags may live on standard pages: the success stories keep theirs
  on `/success-stories`, where DataHandler refused every write.

### Overhaul, round 3 — 2026-09-23

Backend without shadcn

- **typo3-ai-assistant 2.0** (`webcon_ai_assistant`) replaces
  `typo3-shadcn-ui`: the same backend chat — nr-llm agent runtime, the MCP
  tools in-process, every write stopping for approval — rebuilt from TYPO3's
  own backend parts instead of React, Tailwind and Shadow DOM. The upgrade
  wizard `webconAiAssistantMigrateFromShadcnUi` moved the conversations; the
  container runs it on start. `typo3-shadcn-ui` is archived. Its review found
  why the old chat failed in the lab: GetPage's tool schema used a top-level
  `oneOf` that function-calling providers reject.
- **webcon-jev 0.2** — the Jev module is native too (Admin → Jev decisions),
  with a playground that runs the unsaved form; translations of decisions keep
  their identifier.
- Desiderio (and innesto, its frontend family) keep shadcn/ui, in the frontend.

Protocols and Word

- **agent-nexus 4.0** — A2A 1.0 (0.3 still answered), AG-UI 1.0, A2UI v0.9.1,
  UCP 2026-08-25, AP2 v0.2.0; one API router, a protocol object store, a live
  traffic log and an inspector, official schemas vendored and every payload
  validated. Its `agent-nexus-desiderio` set is deprecated; the three sites now
  list `agent-nexus` and `desiderio` directly. The nine 3.x tables are renamed
  to `zzz_deleted_*`.
- **docx-editor 2.3** — the editor runs on docx-editor.dev (Vue, Apache-2.0
  packages only); pages round-trip through Word (**Word ▾** in the Page
  module), Jev picks the content element for a new part, a review shows every
  change before anything is written; printing; pictures embedded at 150 ppi.

Everything else, each with PHPStan level 8, tests and green CI

- mcp-server 0.9.3, abilities 1.3, skillflow 1.8 (abilities contract,
  claude-sonnet-5), skillspector 1.2 (now its own repository and a Composer
  package instead of a folder in this repository), llms-txt 1.2, agentation
  1.5, records-list-types 1.3 / examples 1.5, easy-workspace 1.7.2,
  visual-editor-enhancements 1.2, image-workbench 0.3, workos-auth 2.3.1,
  x402-paywall 1.4, innesto 2.3.
- Forks follow upstream: Powermail and friendlycaptcha ship four-part tags
  (`14.0.3.x`, `2.3.0.1`) consumed with `~`; friendlycaptcha is upstream 2.3.0
  plus our validator fix; powermail_cond has upstream's fixes. The
  inline-page-module patch is gone (4.0.3 ships the fix).
- Three extensions read the backend user from a `backend.user` request
  attribute TYPO3 never sets (WorkOS user management, docx-editor's page API,
  easy-workspace's Visual Editor button); their tests had injected it.

Lab

- The German core language pack is fetched on every container start
  (`TYPO3_LANGUAGE_UPDATE`, `TYPO3_LANGUAGE_PACKS`); the backend was half
  English without it.
- The container also runs `agentnexus:cleanup` and the data-only upgrade
  wizards at start; `shadcn-ui:chat:cleanup` became `ai-assistant:chat:cleanup`.
- `Build/Scripts/mirror-to-gitlab.sh` mirrors what GitHub has (branches and
  tags) instead of whatever a local clone holds, which had brought deleted
  tags back.

### Overhaul — 2026-09-19

Platform

- nr-llm 0.35, nr-vault 0.16, EXT:solr 14.0.2 against Apache Solr 10.0.0
  (the production Solr image follows the lock), Cowriter 3.6.8,
  sg-apicore 3.1.2, Powermail 14.0.3, Visual Editor 1.10.2, PHPUnit 13.3.4.
- `hn/typo3-agent` is gone together with the site_package tool-converter glue,
  its settings, its Coolify variables and its documentation. The backend chat
  is `webconsulting/typo3-shadcn-ui`, which is also the shadcn/ui base other
  backend modules build on: the chat rail sits left, the module's own React
  app right, and the model reaches this installation's MCP tools in-process
  through nr-llm's agent runtime, with every write stopping for approval.
  `typo3-ai-chat` is archived.
- The FriendlyCaptcha and Solr-pagination forks stay. Upstream pagination has
  no TYPO3 14 release at all, and upstream FriendlyCaptcha 2.3.0 declares 14.3
  but its Powermail validator never resolves the Extbase lazy proxies
  Powermail 14 hands it. Both were switched to upstream, measured and switched
  back the same day.
- The Page module worked again only after a patch: `inline-page-module` 4.0.2
  is the newest release and predates the core patch level that appended a
  sixteenth constructor argument to `PageLayoutController`.
- Every repository we maintain now has a GitLab mirror; the German core
  language pack is installed; skills come from `dirnbauer/typo3-skills` alone
  and are indexed into Solr on the six sites that carry the skillflow set.

Own extensions, all reviewed against the thermo-nuclear standard, PHPStan
level 8 with no baseline, tests and one CI workflow each

- **typo3-shadcn-ui 1.0.1** — new. The shadcn/ui runtime, the AI chat in three
  places and a components module that proves the contract by being built as an
  external app. Its review found admin-only third-party MCP tools being offered
  to every backend user.
- **typo3-abilities 1.2.0** — the registry became the catalogue of everything
  this installation can do: 342 entries across 202 console commands, 64 skills,
  57 MCP tools, 13 abilities and 6 REST endpoints, each with its input schema,
  its annotations and how to call it from every surface. Reaction and Fluid
  surfaces joined CLI, REST, MCP, the module and the JavaScript client. The
  vocabulary now follows the WordPress Abilities API: *ability* for a unit of
  functionality, *capability* only for the MCP manifest's permission gating.
- **desiderio 4.2.0** — outline buttons and badges had rendered a transparent
  border everywhere, because the shadcn base class beat the variant in every
  Fluid render; 112px of nothing above the fold on mobile is gone; the atomic
  design allowlist shrank from 16 entries to 8.
- **astryx-typo3 2.1.1** — upstream refresh to v0.6.2, 91 `a:` components grew
  to 189, and 30 content elements stopped rendering a second `h1` because the
  heading contract only ever implemented half of itself.
- **agent-nexus 3.1.0** — a real protocol hub, reading order fixed on every
  protocol page, and six backend modules that had been invisible to anyone
  working in a draft workspace.
- **records-list-types 1.2.0** — labels that rendered raw references because
  two referenced core label ids do not exist; TYPO3 v14 system columns
  localised; a real empty state with a way out.
- **webcon-easy-workspace 1.5.0** — the change counter follows a save made
  inside a module iframe within seconds instead of waiting out a 45-second
  poll.
- Also released: records-list-examples 1.4.0 (its partials had been shadowing
  the parent extension's own views), visual-editor-enhancements 1.1.0,
  innesto 2.2.0, llms-txt 1.1.1, skillspector 1.1.0, mcp-server 0.8.0,
  agentation 1.3.0, docx-editor 1.4.0, workos-auth 2.2.0, x402-paywall 1.3.0,
  skillflow 1.6.2, image-workbench 0.2.1, and outside the lab pw_teaser 8.1.0
  and typo3-camino-vercel.

### After the overhaul — 2026-09-19 to 2026-09-20

New in the lab

- **Jev decisions in forms.** `webconsulting/webcon-jev` (0.1.11) routes and
  gates Powermail submissions on typed answers from the Jev API, with
  `in2code/powermail_cond` from our TYPO3 14 fork driving the conditions. The
  first runs against the live service found three faults the fallback path
  could never show, among them a confidence threshold that withheld a note
  from exactly the applicants it was written for. The desiderio site carries
  the powermail-cond set and its `condition.json` route type.
- **Downloads page.** A sanitised database and Fileadmin snapshot is published
  behind the lab's basic auth, as zip archives with an installer.
- easy workspace 1.6.1: the toolbar badge counts the current page or article,
  and `/has-changes` answers truthfully; on v14 it had answered `false` for
  every context, because its guard asked TCA for columns v14 no longer lists.
- `apps/news-api-studio` is gone, together with its CI step and documentation.

Deployment

- Both new packages resolve from their repositories. They had entered as path
  repositories under `packages/`, which is untracked, so a fresh clone, CI and
  the Coolify build could none of them have resolved either one.
- An unscoped StaticFileCache rule in `public/.htaccess` stamped
  `Content-Encoding: gzip` on every `.gz` in the document root, so clients
  silently decompressed downloads into files their names no longer described.
  It is anchored to the two filenames StaticFileCache writes.
- Coolify injects only what the compose file declares. `TYPESAFE_API_KEY` and
  the entrypoint's own switches (`TYPO3_RUN_SETUP`, `TYPO3_FLUSH_PAGE_CACHE`,
  `TYPO3_LOG_MAX_BYTES`) were documented but never reached the container; all
  are declared now.
- nr-vault's provisioning user is set in `settings.php.example`, because the
  image regenerates `settings.php` from it on every deploy and `config/` is
  not a persistent volume. The Jev token installs through that user while CLI
  vault access stays off.
- The container releases stuck chat conversations and applies retention on
  every start; there is no cron daemon to run a scheduler task.
- The lab is sized for the host it shares with Coolify: bounded Apache, MariaDB
  and Solr memory, keep-alive off, security headers on every response.
- The CI deploy job no longer reports a deployment that never happened.
  Coolify's IP allowlist refuses GitHub's runners, so deployments stay manual
  through `Build/Scripts/sync-coolify.sh deploy`.
- `docs/shadcn-ui.md` documents the backend chat; two documents had linked to
  it before it existed.

### Maintenance — 2026-09-06

- Set TYPO3 14.3.6 as the minimum core version; the lab was already running
  that latest stable release.
- Simplified Cowriter import loading and moved the address icon override into
  TCA configuration. Removed obsolete MCP registration, an unused skill hash,
  the unselected Blog Bootstrap Site Set, legacy Skillspector metadata, retired
  patch experiments and their unused functional-test framework.
- Removed the unused root shadcn CLI and its 210 npm packages. Updated the
  vulnerable URI/query parsers in all three npm locks and aligned News API
  Studio's Tiptap packages on 3.31.3.
- Added both local packages to PHP linting and PHPStan on PHP 8.4, wired their
  PHPUnit tests into the quality runner, and added the Composer audit gate.
- Consolidated the site-package manual into its README and corrected the
  bootstrap, database distribution, active Site Sets and Fluid Styled Content
  documentation.
- Applied Cursor's thermo-nuclear code-quality review: removed Skills
  Inspector's unused import-refresh and attachment paths, file classifier and
  report helpers. Fixed scanner directory isolation and cleanup after failed
  preparation, with regressions exercised through a local process fixture.
- Aligned the skills-only Solr filter with the nr_llm record type used by the
  current index queue.

## v2.0.0 - 2026-08-06

### Added

- Added the external Astryx for TYPO3 showcase and its own site configuration,
  template tree and seed command.
- Added the official `vite-plugin-typo3` and Vite Asset Collector build,
  together with the official `s2b/ddev-vite-sidecar` add-on.
- Added a Playwright and axe-core regression harness for Desiderio, Powermail,
  Blog and Astryx on desktop and mobile viewports.
- Added shared stdio MCP configuration and setup documentation for Codex,
  Claude Code and Cursor.
- Added a Desiderio WorkOS frontend plugin lab with semantic shadcn token CSS
  and idempotent demo-data seeding.

### Changed

- Updated the lab to TYPO3 14.3.5, PHP 8.4, DDEV 1.25.3, Node.js 24 and Solr
  10.0.0; both installed DDEV add-ons are pinned to their current releases.
- Updated Desiderio to 4.x, Innesto to 2.x, Astryx to 1.x, Agentation to
  1.1.5, Flue to 0.2, WorkOS Auth to 2.0 and the remaining direct Composer and
  npm dependencies to their supported current constraints.
- Normalized owned Composer packages, PHP namespaces and GitHub sources to
  `webconsulting`, `Webconsulting` and `github.com/dirnbauer` respectively.
- Split Desiderio, Astryx and lab-specific Classic Content wrappers into
  independent template trees while retaining shadcn-inspired styling.
- Made compiled Vite assets the reliable default and HMR an explicit local
  opt-in, without custom manifest readers, asset ViewHelpers or server probes.
- Updated all seed workflows to exclude video content by default while keeping
  the explicit video-generation capability.
- Rewrote the root README and operational documentation around the current
  architecture, Site Sets, DDEV services, MCP clients and validation workflow.

### Removed

- Removed the embedded predecessor theme package and its obsolete site
  configuration after extracting Astryx into its own versioned repository.
- Removed the root Fluid Styled Content dependency and renamed the remaining
  lab-owned compatibility wrappers to Classic Content.
- Removed the local Agentation Composer patch after publishing the fix
  upstream.
- Removed all seeded video content elements, database file records and physical
  video files from the lab.

## v1.3.0 - 2026-06-06

Minor release documenting curt.at-hosted fileadmin bootstrap and tightening DDEV
install documentation.

### Added

- Documented curt.at as the public host for the fileadmin archive
  (`https://curt.at/downloads/typo3-lab/fileadmin-v1.2.0.tar.gz`, ~122 MB) with
  server path, `curl` download, and SCP upload instructions in
  [docs/ddev-bootstrap.md](docs/ddev-bootstrap.md).

### Changed

- Integrated curt.at download into first-time DDEV setup in README and
  `docs/ddev-bootstrap.md` (database from git, fileadmin from curt.at).
- Updated `docs/README.md` and `docs/site-configuration.md` to reference the
  hosted fileadmin URL.

## v1.2.0 - 2026-06-06

Minor release cleaning up site configurations and database state, and documenting
reproducible DDEV bootstrap with database and fileadmin exports.

### Added

- Added [docs/site-configuration.md](docs/site-configuration.md) as the
  canonical guide for `config/sites/` inventory, conventions, and
  troubleshooting (duplicate root pages, orphaned configs, autogenerated stubs,
  workspace staging, MCP `localUnsafeMode`, Site Set memory exhaustion).
- Added [docs/ddev-bootstrap.md](docs/ddev-bootstrap.md) for database and
  fileadmin export/import (`dump.sql.gz`, `.tarballs/fileadmin.tar.gz`).
- Refreshed `dump.sql.gz` database snapshot after TYPO3 record cleanup.
- Added `.tarballs/README.md` for local fileadmin archive conventions.

### Removed

- Removed the time-stamped Site Set memory exhaustion report.
- Removed orphaned site configurations (`desiderio-corporate`,
  `desiderio-websites`, `eurovision2026`, `mattersburg-sights`, `main`) whose
  root pages no longer exist.
- Purged soft-deleted pages, content elements, and orphan records from the lab
  database (`cleanup:deletedrecords`, `cleanup:orphanrecords`).

### Changed

- Renamed `autogenerated-390-*` to `typo3-blog` and gave `blog` and
  `typo3-blog` clean base URLs (`/blog/`, `/typo3-blog/`).
- Updated `mtug-camp-munich-2026` to root page `933` with four languages,
  error handling, and Desiderio dependencies; moved Desiderio tokens to
  `settings.yaml` only.
- Updated `typo3-vienna-camp-2026` Desiderio preset tokens (`lucide`, `lagoon`).
- Aligned root README, `docs/README.md`, and site package documentation with
  the seven active demo sites.
- Updated first-time DDEV setup to import fileadmin via `ddev import-files`.

## v1.1.0 - 2026-06-05

Minor release aligning documentation, release metadata, and site-package
maintainability with the current TYPO3 14.3+ lab state.

### Added

- Documented Desiderio corporate starter, corporate, and website-types demo
  sites in the root README and site package documentation.
- Documented `webconsulting/docx-editor`, `studiomitte/friendlycaptcha`, and
  current Desiderio Site Set dependencies in the public README.

### Changed

- Bumped `webconsulting/site-package` to `14.1.0` with aligned Composer
  metadata in the root project and path repository.
- Rewrote `packages/site_package/README.md` and
  `packages/site_package/Documentation/` against the implemented Site Sets,
  middleware, and configured lab sites.
- Updated the root README demo-site inventory, extension inventory, Site Set
  dependency table, local URLs, and smoke-check commands.
- Simplified MCP table registration in `packages/site_package/ext_localconf.php`
  by removing redundant nested array guards.

### Removed

- Removed stale documentation references to the non-existent
  `webconsulting/site-package-desiderio-corporate` wrapper Site Set.
- Removed outdated `blog/standalone` dependency references in favor of
  `webconsulting/desiderio-blog-standalone`.

## v1.0.0 - 2026-05-25

Initial public release of the Webconsulting TYPO3 Lab repository.

### Added

- DDEV-powered TYPO3 14.3+ lab setup for Visual Editor, workspace editing,
  API-driven content workflows, Desiderio rendering, Records List Types demos,
  Solr search, and News API Studio.
- TYPO3 14.3+ local site package with Composer release metadata, shared Site
  Sets, editor defaults, Solr defaults, Admin Panel defaults, and Visual Editor
  Cowriter integration.
- Project-level quality workflow for Composer validation, PHP linting, TYPO3
  YAML linting, and PHPStan.

### Changed

- Aligned public project metadata, README copy, package metadata, and GitHub
  repository identity with `webconsulting-typo3-lab`.
- Declared the repository license as GPL-2.0-or-later, the TYPO3-compatible
  license used by the project.

### Removed

- Removed the obsolete root screenshot asset and legacy promotional README
  footer.
- Removed legacy `ext_emconf.php` metadata from the local site package in favor
  of TYPO3 14.3+ Composer metadata.
