# Innesto demo and Technical features: header, film, cleanup

Date: 2026-12-19. Scope: two pages of the Desiderio site, `/innesto-demo/` (page 1032) and
`/technical-features/`.

## Why

Both pages open with a plain page title, unlike the feature pages, which open with a hero, a
narrated film and its transcript. On `/innesto-demo/` the six demo elements come first, so a
visitor sees sample dashboards before learning what Innesto is or how an element gets there.
`/technical-features/` is long: two credit sections, a term list and an eight-part accordion say
little that the page's purpose (how Desiderio is built) needs.

## What changes

### `/innesto-demo/`

Order after the change:

1. Hero (`desiderio_herosaas`): what Innesto is, buttons to GitHub and to the feature page.
   The page title becomes screen-reader only, as on every page that opens with a hero.
2. Film `innesto-demo` and its transcript (placed by `sitepackage:films:seed`).
3. "Add an element in three steps": the command, the review, the editor's step, as a code block
   with the real commands (`innesto:add … --ai`, `extension:setup`, `cache:flush`, and
   `innesto:seed <page> --element <key>` as the shortcut for demo content).
4. A short heading that introduces the demo elements, then the six demo elements unchanged.
5. Sources and the thank-you note (unchanged).

Source: `packages/site_package/Resources/Private/Data/Content/desiderio/innesto-demo.payload.json`.

### The "one command" claim

Checked on 2026-12-19 with `innesto:add magicui/bento-grid --key feature-bento` in DDEV: one
command fetches the registry item, converts its CSS to Desiderio tokens, writes the Content
Block and registers it in the site set. That element installs and appears in the wizard, but
renders only a heading until the finishing pass translates the React markup to Fluid. `--ai`
runs that pass through the Claude CLI in the same command; inside DDEV the CLI lives on the
host, so there it is a second command the first one prints. The page and film say exactly
this: one command to scaffold, one pass to finish, then `extension:setup` and the element is in
the wizard.

### `/technical-features/`

Source: Desiderio, `Classes/Data/StyleguideShowcasePages.php` (`technicalFeaturesPage()`).

- The first block becomes a hero with a screenshot and buttons (GitHub, Content types).
- New section after the film: "One element, three files": what a Content Block is
  (`config.yaml`, `frontend.html`, a backend preview) and how the template composes typed
  Fluid components (`d:layout.section`, `d:molecule.sectionIntro`, `d:atom.button`), with a
  short real excerpt.
- Removed, sparingly: the term list "Five Desiderio terms" (repeats the cards), the second
  credits header and its nine third-party cards move to one compact card set (credits stay:
  Fluid, Content Blocks, shadcn/ui, Tailwind, Lufox and the rest are still named).
- Kept: the component counts, the speed figures, the accordion with all technical features,
  install and the closing call to action.

### Films

Two new films in the design of 2026-12-05 (`films/remake/`, `hubFilm`), homepage narrator
(Kokoro, local), music bed from `lib/music.mjs`, captions in en/de/zh/hu, poster from
`posters.mjs`:

- `innesto-demo` (about 45 s): what Innesto is, the command and the finishing pass, the
  element in the wizard and on the page, why it holds: theme tokens, dark mode, no React.
- `technical-features` (about 50 s): a Content Block is one schema file; Fluid components are
  typed and composed; 244 elements share 67 components, so one theme and one audit cover all.

## Order of work

1. Real run of `innesto:add` (DDEV snapshot first; the test element is not committed).
2. Footage: terminal output of the run, the wizard, the editor form, the frontend.
3. Page sources, translations (`Translations/desiderio/{de,zh,hu}.json`).
4. Film specs, narration, render, captions, posters, fixtures.
5. Local seed, check both pages in four languages.
6. Local commits per repository. Push, release and deploy only after the owner says so.
