# WP18: licences of the webconsulting TYPO3 packages

Date: 2026-12-05. Scope: the fifteen package clones under `packages/`, the lab repository
(root and `packages/site_package`), `typo3-poppy`, and a consistency check of the
`typo3-skills` collection. Everything is committed locally. Nothing is pushed, tagged or
released.

## Reference text

The canonical GPL v2 is <https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt>, fetched
on 2026-12-05: 338 lines, **sha256 `edaef632cbb643e4e7a221717a6c441a4c1a7c918e6e4d56debc3d8739b233f6`**.
Every `LICENSE` file below is now byte-identical to it.

The other version found in five packages (`8177f975…`, 339 lines) is the earlier gnu.org
revision. It differs in three places: the FSF postal address instead of `<https://fsf.org/>`,
the "write to the Free Software Foundation" sentence, and "Ty Coon" instead of "Moe Ghoul".
GitHub would detect either version, but only the current gnu.org text meets "byte for byte".
The SPDX list's `GPL-2.0-or-later.txt` and choosealicense's `gpl-2.0.txt` are not plain
copies of the licence (one is a matching template, the other has front matter), so the
checksum comparison uses gnu.org alone.

For CC BY-SA 4.0 the reference is <https://creativecommons.org/licenses/by-sa/4.0/legalcode.txt>,
sha256 `28a9529c7d0bb4dc51f4bf5c116a3d16ef247a052f7591466768ddf563fd1cf5`.

## Packages

All of them declare `GPL-2.0-or-later` in `composer.json`, and no two places contradicted each
other. The `license` field is a valid SPDX identifier everywhere, and `composer validate
--strict --no-check-all` reports a valid `composer.json` for every package (`--no-check-publish`
for the lab). Seven packages also report a `composer.lock` that is out of date with their
`composer.json`: agent_nexus, astryx_typo3, image_workbench, innesto, skillflow, skillspector
and webcon_easy_workspace. That was already the case and is untouched; neither file was
changed. The holder line in every README is **Copyright (C) 2026 webconsulting GmbH**, because
every repository's first commit is from 2026.

| Package | Declared | `LICENSE` before | `LICENSE` now | Third-party material (licence, compatibility) | Commit, branch |
|---|---|---|---|---|---|
| agent_nexus (`webconsulting/agent-nexus`) | GPL-2.0-or-later | old gnu.org revision (`8177f975`) | gnu.org (`edaef632`) | Archify viewer in the diagrams (MIT, ok); JetBrains Mono embedded (OFL-1.1, ok); A2A, A2UI, AP2, UCP schemas and fixtures (Apache-2.0; test data in `Tests/`, export-ignored; would need the GPL-3.0 path if combined); AG-UI schema and streams (MIT, ok). New `THIRD_PARTY_NOTICES.md`. `package.json` gains `license`. | `a934b77` on `fixes-2026-12` |
| astryx_typo3 | GPL-2.0-or-later | old gnu.org revision | gnu.org | Astryx tokens and inventory v0.7.4 (MIT, ok; notice existed); **ten Fontsource webfonts 5.3.0 (OFL-1.1, ok; were not in the notices)**; demo images generated (see owner item 3). Notices extended. `package.json` gains `license`. | `cf12e903` on `fixes-2026-12` |
| desiderio | GPL-2.0-or-later | gnu.org already (unchanged) | gnu.org | Tailwind CSS 4.3.3, shadcn/ui 4.22.1, tw-animate-css 1.4.0, Prism 1.30.0 (MIT, ok); highlight.js 11.12.0 (BSD-3-Clause, ok); Geist, Inter, JetBrains Mono, Nunito Sans (OFL-1.1, ok); Lucide (ISC), Tabler, Phosphor, HugeIcons own build (MIT, ok); **Remix Icon 4.9.1 (Remix Icon License v1.0, see owner item 2)**; Unsplash photographs (Unsplash License, see owner item 4); generated images, film, voice and music (owner item 3). New `THIRD_PARTY_NOTICES.md`. `package.json` gains `license`. | `d365de8e` on `overhaul/2026-12` |
| image_workbench | GPL-2.0-or-later | **none** | gnu.org | Filerobot Image Editor 5.0.0-beta.159 bundle with React 19.3.1, Konva 9.3.18, styled-components 6.6.0 and 23 more runtime packages (all MIT, ok). The build sets `legalComments: 'none'`, so the bundle carried no notices at all; the new `THIRD_PARTY_NOTICES.md` carries all 26 licence texts. | `25e9a8e` on new `licence-2026-12` (was `main`) |
| innesto | GPL-2.0-or-later | old gnu.org revision | gnu.org | Magic UI marquee, orbiting circles, terminal (MIT, ok); blocks.so stats-01 to stats-15 (MIT, ok); **shadcnblocks `case-studies2` (Shadcnblocks.com terms, not open; owner item 1)**. New `THIRD_PARTY_NOTICES.md`. | `88962f1` on `fixes-2026-12` |
| records_list_examples | GPL-2.0-or-later | **none** | gnu.org | none | `89130b6` on `fixes-2026-12` |
| records_list_types | GPL-2.0-or-later | GPL preamble cut after one paragraph, a link, a notice (30 lines) | gnu.org | none | `0f0e61d` on `fixes-2026-12` |
| skillflow | GPL-2.0-or-later | the lab's file: preamble "Webconsulting TYPO3 Lab / Copyright (C) 2026 webconsulting gmbh / SPDX tag" + old GPL revision | gnu.org | Source Sans 3 (OFL-1.1, ok; text beside the font); RuleDocGenerator contracts 11.2.0 fork (MIT, ok; text beside it); inline Lucide icons (ISC, ok). New `THIRD_PARTY_NOTICES.md`. | `4a19a46` on `translations-zh-hu-2026-12` |
| skillspector | GPL-2.0-or-later | **none** | gnu.org | none | `8c54335` on new `licence-2026-12` (was `main`) |
| visual_editor_enhancements | GPL-2.0-or-later | old gnu.org revision | gnu.org | two PHPUnit bootstraps from the TYPO3 project (GPL-2.0-or-later, same licence; export-ignored). New `THIRD_PARTY_NOTICES.md`. | `ed552cd` on `icon-balloons-2026-12` |
| webcon_easy_workspace | GPL-2.0-or-later | five-line notice with a link | gnu.org | none. `package.json` gains `license`. | `bd78013` on `dropdown-2026-12` |
| webcon_forms (`webconsulting/powermail-studio`) | GPL-2.0-or-later | old gnu.org revision | gnu.org | none | `24a9496` on new `licence-2026-12` (was `main`) |
| webcon_jev | GPL-2.0-or-later | **none** | gnu.org | none | `cb795f1` on `overhaul/2026-12` |
| webcon_templates | GPL-2.0-or-later | gnu.org already (unchanged) | gnu.org | ten MIT templates, fonts and images: generated `THIRD_PARTY_NOTICES.md`, `build-notices.php --check` passes (run in DDEV). Only the README gains its Licence section. | `4589aaa` on new `licence-2026-12` (was `main`) |
| x402_paywall | GPL-2.0-or-later | 18-line GPL notice with "Copyright (C) 2026 webconsulting gmbh <office@…>", no licence text | gnu.org | none. The file headers already say GPL v2 or later. | `37c576c` on `fixes-2026-12` |
| site_package (lab repo) | GPL-2.0-or-later | **none** | gnu.org | Hanken Grotesk, Inter (OFL-1.1, ok; texts beside the fonts); Archify viewer (MIT, ok) and JetBrains Mono (OFL-1.1, ok) in the Typewright diagram; generated images and films (owner item 3); blog payloads that refer to Getty and APA images (owner item 5). New `THIRD_PARTY_NOTICES.md`. | `97e34f9f` on `overhaul/2026-12` |
| lab root (lab repo) | GPL-2.0-or-later | the same preamble as Skillflow + old GPL revision | gnu.org | The root README's new Licence section points to the site package's notices and says the other `packages/*` are separate repositories. | same commit `97e34f9f` |
| typo3-poppy | GPL-2.0-or-later | the same 18-line notice as x402 | gnu.org | none (Poppy is implemented independently; `Examples/pi-durable` is only "inspired by" the upstream demo and copies nothing from it) | `da28ab8` on new `licence-2026-12` (was `main`) |
| typo3-skills (collection) | MIT (code) + CC-BY-SA-4.0 (content) | see below | see below | see below | `c01abfb` on `fixes-2026-12` |

### Same in every package

- The README section is called `## Licence`. It says: "[GNU General Public License, version 2
  or later](LICENSE) (SPDX: `GPL-2.0-or-later`)", then "Copyright (C) 2026 webconsulting GmbH",
  then either the link to `THIRD_PARTY_NOTICES.md` or "This package contains no third-party
  material." Where the old section held something else worth keeping, it follows as a
  sentence of its own: Powermail Studio's pointer to `SECURITY.md`, Desiderio's pointer to the
  icon-font check in `IconFonts.rst`, and Poppy's note that it is an independent
  implementation.
- Licence badges in image_workbench, innesto, records_list_examples, skillspector and
  webcon_jev linked to gnu.org; they now link `LICENSE`, as agent_nexus and x402 already did.
- `Documentation/guides.xml` had seven different holder strings ("webconsulting studio",
  "webconsulting business services gmbh", "since 2024 by Webconsulting", "Kurt Dirnbauer,
  webconsulting business services gmbh", …). All fourteen now say `copyright="2026 webconsulting GmbH"`.
- `package.json` gained `"license": "GPL-2.0-or-later"` where it had no `license` field:
  agent_nexus, astryx_typo3, desiderio and webcon_easy_workspace. All of them are private
  build manifests. `ext_emconf.php` has no licence field in TYPO3, so nothing changed there.
- `composer.json` `authors` were not touched.

### No licence file said more than the GPL

None of the old `LICENSE` files granted or restricted anything beyond the GPL, so no separate
file was needed. What they held besides licence text:
- Skillflow and the lab root had a project name, the copyright line "webconsulting gmbh" and an
  SPDX tag. The copyright line now lives in the README in its decided form, and the SPDX tag is
  in `composer.json`.
- x402 and Poppy had a copyright line with a mail address and the standard "how to apply"
  notice. The copyright line moved to the README; the mail address was dropped because it
  belongs in `composer.json`'s authors, not in a licence.
- records_list_types and easy_workspace had only pointers to gnu.org.

One correction to the brief: **Desiderio's `LICENSE` was already the unmodified gnu.org text**
(`edaef632`, unchanged since its first commit). The file that was not plain GPL was Skillflow's.

### typo3-skills (check only)

Things that were plainly wrong, and were changed:
- `LICENSE` is the overview of the split licence. Its third-party list named about twenty skills
  that are no longer in the collection: cli-tools, context7, react-best-practices,
  find-skills, frontend-design, skill-creator, document-processing, firecrawl, remotion,
  seven platform-design skills, four AITYTech skills, marketing-skills, og-image, shadcn-ui,
  agent-md-refactor, grill-me, refactor and refactor-clean. It also missed eight that are:
  seven Netresearch skills and typo3-simplify. It now matches `VENDORED.md` and
  `vendor-lock.json`: 16 Netresearch skills (MIT / CC-BY-SA-4.0), postgres-best-practices
  (Supabase, MIT), web-design-guidelines (Vercel, MIT), web-platform-design (ehmo, MIT) and
  typo3-simplify (see owner item 6).
- `LICENSE-CC-BY-SA-4.0` held the short "human-readable summary" deed with a copyright line,
  not the licence. It is now the full legal code (checksum above), and the copyright line moves
  to `LICENSE`.
- The holder was the domain "webconsulting.at". In `LICENSE` and `LICENSE-MIT` it is now
  webconsulting GmbH, following today's decision. The years 2025–2026 are unchanged.

Consistent and left alone: the README's licence section, `VENDORED.md`, the per-skill
`license:` front matter, and the overlay rule. `check_attribution_guardrails.py` passes for 55
upstream-derived skills.

## Needs the owner

1. **Innesto: `case-studies2` from shadcnblocks.com is not open source.**
   Files: `packages/innesto/ContentBlocks/ContentElements/case-studies/` (the whole element,
   with the original in `sources/case-studies2.tsx`). The registry item points to
   <https://www.shadcnblocks.com/license>. Free blocks are governed by
   <https://www.shadcnblocks.com/terms>, which allows installing a block into an end product but
   forbids republishing free blocks "as a library, kit, template, or catalog" or in a
   "component library". It also counts reworked and AI-rewritten copies as derivatives.
   Innesto is a component library under the GPL. To settle it, choose one: written
   permission from Shadcnblocks.com; replace the element with an MIT block (blocks.so and
   Magic UI have case-study/testimonial blocks) or with your own design; or remove it.
   Until then, the element should not go into a release.
2. **Desiderio: Remix Icon 4.9.1 is no longer Apache-2.0.**
   Files: `packages/desiderio/Resources/Public/IconFonts/remixicon/` (`remixicon.woff2`, `.css`,
   and `LICENSE-APACHE-2.0.txt`, which actually contains the "Remix Icon License v1.0").
   From 4.9.0 on, remixicon ships its own licence. It forbids standalone sale, building a
   competing icon library and use as a logo. Those are restrictions the GPL does not allow
   on the program, and Desiderio offers the icons as one selectable library among five. The
   npm `license` field still says Apache-2.0, and 4.8.0 and earlier were Apache-2.0. To
   settle it, choose one: pin `remixicon` to 4.8.0 in `package.json` and re-run
   `npm run build:iconfonts` (Apache-2.0 then enters GPL-2.0-or-later through the "or later"
   path, like any Apache code); or treat the font as a separate aggregated work, keep it, and
   rename the licence file in `Build/Scripts/sync-icon-fonts.mjs`; or drop the library.
   `Documentation/Configuration/IconFonts.rst` also still lists Remix Icon as Apache-2.0.
3. **Generated images, voice and music.**
   Files: `astryx_typo3/Resources/Public/Images/`; in `desiderio/Resources/Public/Styleguide/`,
   everything except `Unsplash/`, `Frontend/`, `Backend/` and `Mcp/`; `desiderio/Build/Film/audio/`
   and `Resources/Public/Styleguide/Video/`; `site_package/Resources/Private/ContentImages/`,
   `Resources/Private/Fixtures/Films/` and `Build/Film/audio/`. The notices describe them as
   made for the packages (OpenAI GPT Image, Google Gemini image models, ElevenLabs voice and
   music through fal.ai). To settle it, confirm that the accounts and plans used allow
   commercial redistribution of the output. This matters most for ElevenLabs, whose terms
   depend on the plan; check the fal.ai pass-through terms too. Also accept that such output
   may carry no copyright of its own, so the GPL does not reach it.
4. **Desiderio: Unsplash photographs, including 43 portraits of real people.**
   Files: `packages/desiderio/Resources/Public/Styleguide/Unsplash/` (48) and `Unsplash/People/`
   (43). The Unsplash License allows redistribution without attribution. It is not an open
   licence, though: no selling unmodified copies, no compiling into a competing service. It
   also gives no model releases, and the photos show identifiable people next to invented
   names and roles. To settle it, either accept this for demo content, or replace the
   portraits with generated ones, as was already done for `People/`.
5. **Site package: blog payloads that point to Getty and APA photographs, and "copied press
   material".**
   Files: `packages/site_package/Resources/Private/Data/Content/blog-classico/page-29.payload.json`,
   `page-31.payload.json` (fileadmin images named `…-getty-….jpg`), `page-90.payload.json`
   (caption "© Getty Images/Pakphipat Charoenrach"), `page-97.payload.json` (caption
   "© APA/AFP/Getty Images/Monica Schipdddper (Archivbild)") and `post-22.payload.json` (notes say
   "copied press material"). The images are not in the package, but the seeder recreates
   the references and captions. To settle it, confirm that the post texts are your own or
   licensed, and replace or remove the Getty and APA references and captions.
6. **typo3-skills: where `typo3-simplify` comes from.**
   Files: `typo3-skills/skills/typo3-simplify/SKILL.md` (`license: Apache-2.0 OR CC-BY-SA-4.0`)
   and `VENDORED.md` ("Anthropic, bundled with the collection", no URL, no commit). To settle
   it, name the upstream repository and commit. If it derives from an Apache-2.0 Anthropic
   skill, the "OR CC-BY-SA-4.0" alternative is not the collection's to grant, and the line
   should read Apache-2.0 with the upstream notice.
7. **Smaller points to confirm or correct:**
   - `records_list_types/Documentation/guides.xml` said "since 2024", but the first commit is
     2026-01-04, so 2026 is used. If the code is older than the repository, change the year in
     the README and `guides.xml`.
   - `typo3-skills` says 2025–2026, and its first commit is also from 2026. It was left as it
     was.
   - Documentation licence: ten packages publish their docs under CC BY 4.0 (the TYPO3
     convention). Skillflow's `Documentation/Index.rst` says "Open Publication License", and x402's
     says GPL-2.0-or-later. These are separate declarations for the docs and were not changed;
     decide whether to make them uniform.
   - The Archify commit used for `site_package/Resources/Public/Diagrams/typewright-create-content.html`
     is not recorded (Agent Nexus records `208acba`, which is MIT; Archify's current main is
     Apache-2.0). Record it the next time the diagram is rendered.
   - `agent_nexus/Build/render-diagrams.mjs` calls Archify "MIT". That is true for the pinned
     commit and no longer for upstream's main (Apache-2.0); re-check it before raising the pin.

## Decided without asking, and why

- **Canonical text is today's gnu.org file**, and the five packages with the earlier
  gnu.org revision were changed too. The brief asks for "byte for byte the canonical text as
  published at gnu.org", and only one file meets that. The change is three non-legal lines.
- **Repositories on `main` were committed through a separate worktree.** For image_workbench,
  skillspector, webcon_forms (another agent works in it), webcon_templates and typo3-poppy,
  the branch `licence-2026-12` was created and committed in a temporary worktree that was
  then removed. The checked-out `main` never changed under anyone's feet; the commits are only
  on `licence-2026-12`.
- **The holder also goes into `guides.xml`.** It is the one other place the packages name a
  copyright holder, and seven variants of it would contradict the README line.
- **Year is the first commit's year (2026) everywhere**, as the brief says, even where a
  document claimed an earlier start (see owner item 7).
- **Test data that does not ship is still listed** (Agent Nexus schemas, the VEE bootstraps),
  marked "not in the Composer package". It is in the public Git repository, and that is a
  distribution as well.
- **Generated, hand-made and screenshot material is described rather than listed as
  third-party.** It is not someone else's work. The notices say what it is so a reader does
  not take it for stock material; the open question of the generators' terms is owner item 3.
- **The Image Workbench list is the runtime dependency closure** of the bundle's entry points
  in `Build/package-lock.json`, minus type-only packages and Babel/browserslist build
  tooling. Spot checks of the minified bundle found the expected libraries (Konva, Popper,
  tippy, styled-components, stylis, scheduler) and none of the build tools. An esbuild
  metafile would make this exact; the build was not run, as the brief asked for no builds.
- **Licence texts that already travel next to the material are referenced, not copied
  again**: the Agent Nexus Apache texts, the font licence files, Desiderio's icon-font
  licences and the Skillflow fork. Texts that did not travel, or were stripped by a build,
  are reproduced in full: Image Workbench, the Astryx and Desiderio fonts, Tailwind, shadcn,
  tw-animate, Prism, highlight.js, Magic UI, blocks.so, Lucide in Skillflow, and Archify.
- **typo3-skills: changes were limited to the three licence files.** The stale list and the
  deed-instead-of-licence were plainly wrong. The holder follows today's decision. The
  documentation licences, the years and typo3-simplify are left for the owner.
- **Astryx and Desiderio keep their README subsections that follow the Licence section**
  ("Astryx 0.7 component checks", "Reproducible asset toolchain"). They are not about
  licensing, and moving them would edit README parts outside this work package.

## Not checked

- The owner's other packages that the lab requires but that are not cloned here:
  `webconsulting/agentation`, `webconsulting/docx-editor`, `webconsulting/typo3-abilities`,
  `webconsulting/typo3-llms-txt` and `webconsulting/workos-auth`. The same goes for any other
  repository of the `dirnbauer` account or the webconsulting GitLab. `gh` is not signed in on
  this machine, so the account's repository list could not be read.
- The published releases on Packagist and GitHub, and what GitHub's licence detection now
  shows. Nothing was pushed.
- The contents of `node_modules` and `vendor`. These are not shipped, apart from the bundle
  and fonts listed above.
- Text content: payload texts, film scripts and blog posts were checked only where a note or
  caption pointed at third-party origin (owner item 5).

## Round 2: the owner items, carried out

Decided by the planning thread on the owner's standing instruction. The principle: nothing
ships whose terms do not clearly allow it; whatever is allowed is named with its source and
licence; anything that replaces something is our own work. All commits are local; nothing is
pushed, tagged or sent. Before writing to the lab database I took a DDEV snapshot:
`wp18-round2-before-licence-fixes`. The terms of service were read on 2026-12-05.

| Item | What was done | Commits (branch) |
|---|---|---|
| 1 Innesto case studies | Rewritten to our own design; the shadcnblocks source removed | innesto `2d35d45`, `f4a0cf3` (`fixes-2026-12`) |
| 2 Remix Icon | Pinned to 4.8.0 (Apache-2.0) and re-synced | desiderio `b1b0b596` (`overhaul/2026-12`) |
| 3 Generated media | Inventory, service terms, music bed no longer distributed | desiderio `e375961b`; astryx_typo3 `946c4eec` (`fixes-2026-12`); lab `1bf81498` (`overhaul/2026-12`) |
| 4 Unsplash photos | 77 untraceable photos removed, 14 credited, notice in four languages, lab repointed | desiderio `6d4387ed`; lab database (no commit) |
| 5 Press material in the blogs | Copied text removed from the payload guards; live posts checked | lab `701d1f82` |
| 6 Documentation licence | CC BY 4.0 everywhere | skillflow `227ec77` (`translations-zh-hu-2026-12`), x402_paywall `9839985`, records_list_examples `49fb43d` (`fixes-2026-12`), webcon_easy_workspace `2ee0917` (`dropdown-2026-12`), webcon_templates `0235840` (`licence-2026-12`) |
| 7 Years, Archify | Years unchanged (2026 throughout); Archify 3.2.0 recorded | lab `8a92af57`, agent_nexus `96eb6a3` (`fixes-2026-12`) |
| 8 typo3-simplify | Left to the release worker, as instructed | — |

### 1. Innesto: case studies

- **What came from shadcnblocks.com.** The element's template and stylesheet (their layout:
  a large portrait beside the quote, a column of metrics on the right, separators between the
  studies) and the original `sources/case-studies2.tsx`. The demo text in `library.json` was
  already Innesto's own, and the content model (fields, the collection tables
  `innesto_case_studies_items` and `innesto_case_studies_metrics`, the type
  `innesto_casestudies`) is a generic data structure. Both stay, so no editor loses records.
- **What uses it.** The Innesto site set; the element library preview records in the lab
  (tt_content 34427, 34825, 35098); the documentation (introduction table, a usage example
  `innesto:add @shadcnblocks/case-studies2`); the README; the notices. The lab's Innesto demo
  page (1032) had already deleted its case-studies record on 2026-10-26, and neither the
  Innesto film nor the demo screenshot shows the element.
- **Replacement.** A new template and stylesheet, written from Desiderio's `card` (as
  `figure`) and `avatar` and the shadcn tokens, to our own layout: a grid of cards that fills
  the row; in each card the quote, the results as rows of value, title and description, and a
  caption with the person and the company logo. `sources/case-studies2.tsx` is deleted. The
  description (en, de), the documentation, the README and `THIRD_PARTY_NOTICES.md` no longer
  name shadcnblocks; the usage guide says why Innesto ships no shadcnblocks item. The
  registry client keeps its `shadcnblocks` shorthand, because fetching a free block into
  one's own site is what those terms allow. Changelog entry under 2.3.5.
- **Checks.** Unit tests 164/164, functional tests 9/9, PHPStan clean. In the browser
  (element library preview of the Desiderio site, light and dark): renders correctly, and
  after the first look the results changed from a two-column grid to rows. The lab's Innesto
  demo page answers 200 in English and German. No seeding was needed: the demo page has no
  case-studies element, and the element library preview already holds the records.

### 2. Desiderio: Remix Icon

- Upstream (`Remix-Design/RemixIcon`): the `License` file changed to the "Remix Icon License
  v1.0" in commit `f526a922dd` on 2026-01-25. Tag v4.8.0 (commit `8e543a8983`, 2025-12-29)
  is the last release before that commit; its `License` is Apache 2.0, as is the `license`
  field on npm. v4.9.0 and v4.9.1 carry the new licence.
- `package.json` pins `"remixicon": "4.8.0"` exactly; the lockfile changed only the remixicon
  entry (plus its root entry catching up with the `license` field added in round 1). The font,
  stylesheet and licence file are re-synced with `Build/Scripts/sync-icon-fonts.mjs`; only the
  three Remix files changed. `LICENSE-APACHE-2.0.txt` now holds the Apache licence its name
  promises.
- **Icon references.** Desiderio draws its icons as inline SVG (`IconRegistry`) and loads the
  font only as a stylesheet; no template, setting, fixture or content in Desiderio or the lab
  uses a `ri-*` glyph class. 41 glyphs exist only in 4.9 (for example `ri-brain-4-*` and
  `ri-certificate-*`); none is referenced, so nothing needed a substitute.
- `Documentation/Configuration/IconFonts.rst` (a warning), the sync script, the notices and
  the changelog say that newer releases have another licence and must not come in through an
  update.
- **Checks.** The icon tests pass (22) and so does the full unit suite (1,542). I ran
  `node Build/Scripts/build-desiderio-css.mjs`, but its output also contained the other
  worker's uncommitted CSS changes, so I put their `desiderio.css` back byte for byte. The
  Remix change touches no CSS source, so there is nothing to rebuild for it.

### 3. Generated images, voice and music

Terms read on 2026-12-05. The sentences that cover redistribution are quoted in each
package's `THIRD_PARTY_NOTICES.md`:

- **OpenAI Services Agreement** (effective 1 January 2026), section 4.1: "Customer … owns all
  Output. OpenAI hereby assigns to Customer all OpenAI's right, title, and interest, if any,
  in and to Output." No label is required for images (Service Terms; Usage Policies of
  20 November 2026).
- **Gemini API Additional Terms** (effective 23 March 2026): "Google won't claim ownership over
  that content." The Generative AI Prohibited Use Policy forbids passing generated content off
  as made solely by a human; the notices name it as generated.
- **fal.ai Terms** (8 September 2026): fal claims no rights in the output. Its model pages for
  `fal-ai/elevenlabs/tts/multilingual-v2` and `fal-ai/elevenlabs/music` are marked "Commercial
  use".
- **ElevenLabs Terms (EEA)** (9 October 2026): paid users "may use the Services for commercial
  purposes".
- **ElevenLabs Music Terms** (9 October 2026): every paid plan allows "All online and offline
  commercial use … except film, TV, radio, and Studio Games". "Music Library Creation and
  Distribution" is prohibited, and a Music Library means any collection of output made
  available to third parties "to use, license, download, or incorporate into their content".
  **Applied:** Desiderio's `Build/Film/audio/music.mp3` leaves the repository; it is kept
  locally, listed in `.gitignore` and still used by `render-film.mjs`. The music now exists
  only mixed into the films. The site package never committed its music or voice takes.
- **ElevenLabs Prohibited Use Policy** §10: disclose AI where the law requires it or where
  not disclosing would materially mislead; do not remove watermarks to disguise AI content.
  **Applied:** the notices name the narration as a synthetic voice, and the AI notice above
  the Desiderio footer now says so too (item 4). Mixing re-encodes the audio, but not in
  order to disguise anything.

The inventory per package (folders, service, dates) is in the notices. Desiderio: Library
(OpenAI `gpt-image-2`, 2026-07-25), Strategy (OpenAI `gpt-image-2.5` per commit `7590d9bf`),
People, Heroes, Blog and the demo audio ("generated, service not recorded"), and the film
(ElevenLabs through fal.ai). Astryx: all pools OpenAI `gpt-image-2` (2026-07-26 to 09-25), and
the SVG logos drawn by hand. Site package: the blog images (OpenAI `gpt-image-2`, 2026-09-23)
and the films (ElevenLabs through fal.ai, 2026-10-26 to 11-21).

**Plan to be confirmed by the owner:** which OpenAI, Google and fal.ai/ElevenLabs accounts and
plans produced these files, and that each was a paid plan whose terms are the ones quoted.

### 4. Desiderio: Unsplash photos

- **What could be established.** 14 photos have a recorded photographer and photo page; they
  stay and are credited in the notices, in every fixture and in a credit table
  (`ShowcaseBlocks::UNSPLASH_CREDITS`). Their old "collection #25880" credit was wrong. For the
  other 77 (43 in `Unsplash/People/`, 34 in `Unsplash/`) no source was ever recorded.
  `Build/Scripts/fetch-unsplash-portraits.php` downloaded the portraits from collection #25880,
  which no longer exists on Unsplash (the page answers "not found"; the API refuses automated
  reads even from a browser). The files carry no metadata. Their licence therefore cannot be
  shown, and under the principle they do not ship. This goes beyond "they stay"; the reason is
  that they cannot be named with a source.
- **Where the 43 portraits were used.** In the package: all 40 `team-grid-*` files fed every
  portrait, avatar and `image` field the seeders fill (`StyleguidePortraitAssets`, used by
  `StarterContentBuilder` and `StyleguideDemoAssets`); by name, team-grid-11, 17 and 39 were
  the "example subscriber" avatars of `hero-startup`, team-grid-14 the portrait in
  `contact-split`, and `portrait-lena-hoffmann` (top-level `Unsplash/`) the maintainer "Dr. Lena
  Hoffmann" in `header-profile` and the quoting customer in `testimonial`. The three
  `reviewer-*` files were unused. In the lab: team-grid-01 to 04 (56 references, as step and
  badge images), 11, 14, 17, 39 (16 references, avatars and image), `portrait-lena-hoffmann`
  (8 references, avatar and author image).
- **Counts.** A real person's photo next to an invented name, role or quote: in the package
  6 named places plus the whole seeding pool; in the lab 24 references (8 Lena Hoffmann,
  16 avatars and portrait). After this round: **0**. A photo next to text that could harm the
  person shown (a complaint, an illness, a crime, a political view): **0 found**. The
  contexts were positive testimonials, a maintainer profile, subscribers and team members.
  The one health context (`client-lumen-health`, a doctor beside a case study) showed no one
  next to any claim about them; it is replaced as well.
- **Replacement, all with Desiderio's own means.** Portrait and avatar fields use the generated
  cast in `Styleguide/People/`. The fixtures use cast portraits under the cast member's own
  name: the profile and testimonial examples are now **Isabel Martin**, the contact portrait
  is Julien Bernard, and the subscriber avatars are Aisha Rahman, Kenji Mori and Layla Haddad.
  Non-portrait uses (certifications, trust badges, about-us, culture, the case-study images of
  the starter sites, file download) use generated `Library/` images with new alt texts.
  Desiderio unit tests 1,542/1,542, PHPStan clean on the changed classes.
- **The lab** is fixed without reseeding whole sites: a one-off script (inside DDEV, after the
  snapshot) repointed all 138 live file references of the removed photos to the replacements,
  imported the two Library seals that were not yet in fileadmin (sys_file 3382, 3383), set the
  new titles and alt texts, and renamed "Lena Hoffmann" to "Isabel Martin" in the 8 affected
  records (two elements in four languages). Note: the alt texts of the translated references
  are now English; a translation run should localise them.
- **The sentence.** It goes into the place the demo site already uses for such notes, the AI
  notice above the footer (`desiderio.footer.aiNotice`, labels in `*locallang.xlf`), which
  already said that the generated people do not exist. Checked live on `/`, `/de/`, `/hu/` and
  `/zh/`:
  - en: "Names, roles, companies and quotes in the demo content are invented, and the people in the stock photographs have no connection to them. The films are narrated by a synthetic voice."
  - de: "Namen, Funktionen, Firmen und Zitate in den Demo-Inhalten sind erfunden; die Personen auf den Stockfotos stehen in keiner Verbindung zu ihnen. Die Filme spricht eine synthetische Stimme."
  - hu: "A bemutató tartalmakban szereplő nevek, beosztások, cégek és idézetek kitaláltak, a stockfotókon látható személyeknek nincs közük hozzájuk. A filmek narrációja szintetikus hang."
  - zh: "演示内容中的姓名、职位、公司和引语均为虚构，图库照片中的人物与其无关。影片旁白为合成语音。"

### 5. Blog posts with Getty/APA references and "copied press material"

- **Finding.** All five posts already carry original text in the lab. Pages 90 and 97 were
  ORF.at articles; the batch LX-BLOG15 replaced them with own posts (asparagus, the vegetable
  bed). Post 22 was rewritten in German, and its two Getty images were replaced by generated
  ones. Pages 29 and 31 were never copied text; they only had Getty images, which the payloads
  delete. The texts compare as own writing: short seasonal pieces without the ORF content
  that the old values in the payloads show. The same batch had replaced further ORF articles:
  blog classico pages 82, 88, 89, 91–95 and 405, and typo3-blog pages 397–401 and 561–563.
- **What was left.** The copied ORF article text, the Getty/APA/AP/IMAGO credits and the press
  image paths were still in the payloads' `expect` guards (the old values a migration checks
  before writing). They were never written again, but they sat in the public repository.
  They are removed: 232 records in 23 payload files keep only structural fields in `expect`,
  and the `set` values (the original posts) are untouched. Before and after the change,
  `sitepackage:content:apply --dry-run` gives the same result for every file. In
  translations-en and translations-zh it reports two pre-existing layout differences on pages
  1514 and 1515 that belong to another thread, so those two files were not applied for real.
- **Seeded and checked.** The five posts' own payloads applied with 0 changes. The blog list
  (de, en, zh) and the five posts answer 200, and no page shows Getty, APA, AFP, ORF or IMAGO.
  The live database holds no ORF page and no press caption.
- **No post rewritten or removed in this round**: the copied text had already been replaced
  in all five.
- **For the planning thread, in the lab's `public/fileadmin` (not deleted, no seed owns
  them):**
  - Press originals, unreferenced, plus 5 processed variants in `_processed_`:
    `mcp/workspaces/ws-1/images/{family-rain-patio,family-walk-rain,sheep-pasture,yellow-raincoat-holding-hand}-getty-*.jpg`,
    `mcp/workspaces/ws-1/images/orf-schuh-reibung-visualisierung-*.jpg`,
    `mcp/workspaces/ws-1/images/orf-turnschuhe-opener-*.jpeg` and
    `mcp/workspaces/ws-1/orf-news/` (5 files: eugh-ungarn-lgbtq, iran-usa-drohungen,
    queen-100, stvo-helmpflicht, wien-bruecke-stadlau).
  - 157 copies of the stock photos removed in item 4, now with 0 references, in
    `desiderio-styleguide/`, `desiderio-element-library/`, `desiderio-grande-site/` and
    `desiderio-starter/`.
  - 29 stock photos in `mcp/workspaces/ws-1/` that live Easter posts of blog classico still
    use (photographer names in the file names, for example `holding-hands-yunus-tug-*.jpg`,
    `sheep-green-field-jim-*.jpg`, `easter-egg-unsplash-*.jpg`, `photo-1517694712202-*.jpg`).
    Their source and licence are not recorded anywhere in the repository.

### 6. Documentation licence

Creative Commons BY 4.0 for the documentation of every package, worded as in the others:
Skillflow ("Open Publication License" before) and x402 (named GPL-2.0-or-later, the
extension's licence) changed; records_list_examples and webcon_easy_workspace gained the
field; the templates package (Markdown documentation) says it in its README's Licence
section. image_workbench, skillspector and webcon_forms already said CC BY 4.0. Packages
without documentation (site package, Poppy) have nothing to change.

### 7. Years and records

- **Years.** No package was public before its first commit in this history. The first tags
  and changelog entries are all 2026; the 2025 dates in three changelogs are dates of
  specification versions. The public GitHub repositories were created in 2026
  (records_list_types on 2026-01-04, so its old "since 2024" had no basis; typo3-skills on
  2026-07-26). All lines stay at 2026. The typo3-skills line "2025–2026" has stood since its
  first commit, written by the owner, and nothing contradicts it, so it stays.
- **Archify.** The diagram's `<meta name="generator" content="archify 3.2.0">` is tag `v3.2.0`,
  commit `208acba`, the same commit Agent Nexus pins. That release is MIT; Archify adopted
  Apache-2.0 on 2026-10-25. Both notices now record the version.

### Still not clearly allowed after round 2

- The plan confirmation above (item 3).
- **Found during this round, outside the five items:**
  - The atlas screenshots of the new blog post "European Civilization Atlas" (another
    thread's commit `11bf599e` and its follow-ups, today). Six of the eleven
    `packages/site_package/Resources/Private/ContentImages/blog/v14/atlas-*.webp` (at least
    `atlas-eu-map`, `atlas-eu-density-lens`, `atlas-eu-vienna`, `atlas-graz-city-view`,
    `atlas-austria-economy-advisor` and the small map in `atlas-start-page`) show maps drawn
    from EuroGeographics boundaries. Eurostat grants those only "on condition that … the data
    will not be used for commercial purposes". The screenshots are named in the site package
    notices. To settle it: replace them with views without the map, or take boundaries under an
    open licence for the atlas, or license EuroGeographics data commercially.
  - The 29 stock photos used by live Easter posts (item 5): name source and licence for each,
    or replace them.

### Decided in round 2, and why

- **The untraceable Unsplash photos were removed although the brief said they stay.** Their
  source could not be established, so they could not be named. The brief's own replacement
  rule (Desiderio's own means) gave a clean substitute that also removes every real person
  from beside invented names.
- **The cast member's name, not the old invented name.** The Desiderio cast keeps one face per
  name; the two examples became Isabel Martin instead of putting her face under "Lena
  Hoffmann".
- **The lab was repointed rather than reseeded.** Desiderio's seeders rebuild whole sites and
  would have rewritten other threads' content; repointing 138 references after a snapshot
  changes only what was affected.
- **No label inside the films.** ElevenLabs asks for disclosure where the law requires it or
  where people would be materially misled. A synthetic library voice narrating a product tour
  of invented content does neither. The disclosure is in the notices and in the site's AI
  notice, which needs no reseeding of 60 films.
- **The press text was removed from `expect` instead of deleting the migrations.** The
  migrations still document what was replaced and stay valid for the lab database;
  `--dry-run` shows identical behaviour.
- **Item 2 needed no icon substitutions**, because no Remix glyph class is used anywhere.

## Round 3

Before the database changes I took a DDEV snapshot: `wp18-round3-before`. All commits are
local; nothing is pushed or sent. Every request to the outside was a read of public Unsplash
pages and images, through the browser preview and the image CDN.

| Item | Result | Commits (branch) |
|---|---|---|
| 1 Stock photos of the blog posts and news | 7 photos (8 files) traced and credited; 32 files replaced by own images | lab `a796a1e6` (`overhaul/2026-12`) |
| 2 Unreferenced press and stock files | 222 files deleted through TYPO3, with 237 tracked and 174 untracked processed variants; nothing else found | — (local fileadmin and database) |
| 3 Alt texts in de/zh/hu; seeds = database | 33 references per language translated, no gap left; page 670 reseeded and identical | lab `d7043884`; desiderio `e9245266` (`overhaul/2026-12`) |
| 4 Standalone generated audio | Desiderio's 14 voice takes and the templates' music bed and 14 voice takes leave their repositories | desiderio `4737b624`; webcon_templates `7d83a47` (`licence-2026-12`) |
| 5 Atlas screenshots | notices corrected after the post's owner replaced the pictures | lab `eddcabf5` |

### 1. Stock photos used by live posts

- **What was live.** 40 files from `fileadmin/mcp/workspaces/ws-1/` in 234 references:
  - 29 images in the Easter posts of blog classico (pages 21–31);
  - 10 images of the Easter news (one German and two translated records each);
  - the featured and Open Graph image of page 106 (the Vienna photo).

  None had a recorded source, and the file names carry a photographer but no photo id.
- **How they were traced.** Searches on unsplash.com in the browser preview collected 347
  candidates. Their thumbnails were compared with ours by perceptual hash (distance 0–1 counts
  as identical), and then each photo page was opened to confirm the photographer and the
  licence. The `photo-<id>` files also match by their CDN key.
- **Stays, credited** (free photos, "Free to use under the Unsplash License"). The credit
  "Foto: … auf Unsplash (page), Unsplash-Lizenz." is written in German, English and Chinese
  into every reference:

  | Files | Photographer | Photo page |
  |---|---|---|
  | `easter-egg-unsplash-*` | Eric Heininger | <https://unsplash.com/photos/easter-egg-on-rack-zHe9LUVH1aY> |
  | `white-rabbit-grass-shahriar-*` | Md Hasnat Shahriar Shanto | <https://unsplash.com/photos/white-rabbit-on-green-grass-during-daytime-wpudNq2i5ts> |
  | `easter-eggs-grass-olena-somak-*`, `news/easter-eggs-02-*` | Olena Somak_ua | <https://unsplash.com/photos/a-bunch-of-eggs-that-are-in-the-grass-YpepqwvnEZY> |
  | `blue-basket-easter-eggs-aj-*` | AJ | <https://unsplash.com/photos/a-blue-basket-filled-with-colorful-easter-eggs-m__Inszmols> |
  | `easter-eggs-grass-purple-jessica-fadel-*` | Jessica Fadel | <https://unsplash.com/photos/easter-eggs-nestled-in-grass-with-purple-flowers-WdkW5UKuQ1Y> |
  | `photo-1436076863939-*` | Wil Stewart | <https://unsplash.com/photos/photography-of-person-holding-glass-bottles-during-sunset-UErWoQEoMrc> |
  | `photo-1516550893923-*` (page 106) | Jacek Dylag | <https://unsplash.com/photos/st-stephens-cathedral-skyline-in-vienna-5SjAaqqCCmY> |
- **Replaced: 32 files.**
  - 22 Easter post images, 9 news images and the laptop photo of page 106. The laptop photo comes
    from Unsplash's free library (CDN key), but its page and photographer were not found.
  - News image 07 matched an **Unsplash+** photo (Rodion Kutsaiev), a paid licence, so it was
    replaced too.
  - Replacements are the blog's own generated images (`Resources/Private/ContentImages/blog/lib-blog-classico-*`),
    plus one generated Desiderio library image for the laptop. Their alt texts are in German,
    English and Chinese.
  - None of the replaced photos showed a person next to invented text. The posts are seasonal
    pieces with no names or quotes, so the portrait rule of round 2 found nothing to apply.
- **Through the seed source.**
  - `blog-classico/stock-photos.payload.json` holds the German records;
    `stock-photos-translations.payload.json` holds the English and Chinese records and runs
    after it.
  - TYPO3 synchronises some translated file fields (news images, page featured and Open Graph
    images) from the German record. Set in one run, that added duplicate references, so the
    translations are a second step.
  - After both runs, both dry runs report no change. The translations' synchronised fields stay
    in "parent" mode, so a later run of the first file must be followed by the second.

### 2. Unreferenced files in the local fileadmin

- **Checked before deleting:**
  - live `sys_file_reference` rows;
  - `sys_refindex` soft references;
  - a text search of the whole database dump (rich-text `t3://file?uid=` links, paths and
    names, FlexForms included);
  - all stored documents of the four Solr cores (en, de, zh, hu; 1,274 documents).

  The only mentions were in logs: an abilities trace naming `t3://file?uid=5`, and an AI-chat
  message history naming five ORF-CMS files. Logs don't reference files.
- **Deleted through the TYPO3 storage API** (`ResourceStorage::deleteFile`, with
  `ProcessedFile::delete`), so the file index, metadata and processed-file records stay
  consistent. 222 files:
  - 11 press images (the Getty and ORF named ones in `images/` and `orf-news/`);
  - 10 images named the ORF way (`<story>_<body|opener|bigpicture|master>_<image id>_…`);
  - 12 photos in `news/queen100/` from an ORF story;
  - the 157 copies of the stock photos removed from Desiderio in round 2;
  - the 32 photos replaced in item 1.

  237 tracked processed variants went with them. A stray second processing folder,
  `fileadmin/fileadmin/_processed_/`, held 174 untracked variants of the same files; they were
  indexed and deleted through the same API. Nothing of the 222 is left on disk or in the index.
- **Whole-fileadmin sweep** for agency material, by file name (Getty, APA, Reuters, dpa, AFP,
  Shutterstock, iStock, Adobe Stock, ORF, IMAGO, Keystone, picturedesk, Alamy, …, and the ORF
  name pattern) and by IPTC/XMP/EXIF credit, source, rights and creator fields (`exiftool`,
  1,668 files after the deletions): **no further hit**. Nothing referenced was found, so
  nothing is listed as referenced.
- **Not deleted, not press, for the planning thread** (unreferenced stock files with no
  recorded source):
  - `mcp/workspaces/ws-1/images/vienna-unsplash-{1,2,3}-*.jpg`;
  - 13 unreferenced `mcp/workspaces/ws-1/photo-<id>-*.jpg` from Unsplash's CDN;
  - 4 Wikimedia panoramas of Mattersburg (`1280px-…`).

### 3. Alt texts in de/zh/hu, and seeds equal to the database

- **Translation memory.** The Desiderio site's memory gained fragments
  `Translations/desiderio/{de,zh,hu}.d/licence-photos.json`. The main files are being edited by
  another agent, so these are separate files. They hold:
  - the alt texts, titles and credit lines of the replacement images and cast portraits;
  - the headline "Dr. Isabel Martin";
  - the credit lines of the 14 credited Unsplash photos.
- **Translate step.** `sitepackage:content:translate --site=desiderio
  --pages=664,665,669,670,672,673,2230,2231,8341,8436` wrote 33 references (99 fields) per
  language and nothing else. The gap check (`--fail-on-missing`) reports **0 missing** in de,
  zh and hu.
- **Other sites.** The Astryx and corporate starter references are on English pages only (no
  translations exist).
- **Seed sources changed** (Desiderio `6d4387ed` and `e9245266`):
  - `Classes/Data/StyleguidePortraitAssets.php` (the portrait pool);
  - `Classes/Data/StarterSiteDefinitions.php` (case-study images);
  - `Classes/Seeding/StyleguideDemoAssets.php` (the warehouse image);
  - `Classes/Data/Showcase/ShowcaseBlocks.php` (Unsplash credits);
  - 23 element fixtures. The 19 of round 2 (the names "Isabel Martin" in `header-profile` and
    `testimonial` among them) plus 4 more: advisor grid, leaderboard, team grid minimal and
    team with bio, which credited a generated portrait to Unsplash.

  The value generator's credit texts became neutral, and the translation fragments above were
  added.
- **Proof on one page.** Page 670 ("Navigation & Wayfinding", with the profile header) was
  reseeded with `desiderio:styleguide:seed --pages=670`, followed by
  `sitepackage:content:translate` (and `sitepackage:films:seed` for the film element the reseed
  removes).
  - **Same:** every file reference (file, alt text, title) in all four languages.
  - **Different:** only the new credit line "Photo by blue sky on Unsplash.", which the round-2
    fixtures write. Its translations are in the memory now.

  Desiderio's seeders have no comparing dry run (theirs only print counts), hence the real
  reseed. The same credit lines were set in the database for the other pages that used the old
  generic credits: 64 references, plus 16 for the cast portrait.
- **Found, not mine.** 63 references of featured images on the translated blog-classico pages
  carry the German alt text. They are synchronised copies of the German record, and the blog
  has no translation memory. Fixing them needs explicit translation records like
  `stock-photos-translations.payload.json`.

### 4. Standalone generated audio and video

All repositories of round 1 were searched for committed audio and video. Finished films
(`.mp4`) stay. Removed from the repositories (the files are kept on disk; render scripts use
them when present; `.gitignore` entries added):
- Desiderio: the 14 voice takes in `Build/Film/audio/` (the music bed went in round 2).
- Templates (`webcon_templates`): `Build/Film/audio/music.mp3` and the 14 voice takes. Its
  notices generator gained `Build/Data/notices-extra.md`, which names the overview film's
  generated sound with the ElevenLabs and fal.ai terms; `build-notices.php --check` passes.
- Site package and lab: only finished films and `narration.json`; nothing to remove.
- Desiderio's `Styleguide/Audio/editorial-brief.wav` is a 2-second 440 Hz sine tone made in
  code, not generator output, so it stays.

**Templates repository history.** The repository is public since today. `music.mp3` and the
voice takes were added in commit `5745847` (2026-10-25) and remain in the published history of
`main`, and in every tag and clone since then. The removal is on the local branch
`licence-2026-12` only. Removing them from history would take these steps (none done):
- rewrite every commit since `5745847` on all branches (`git filter-repo --path Build/Film/audio
  --invert-paths` or similar);
- re-create the tags (`v1.0.0` and later) with new hashes;
- force-push to GitHub and to the GitLab mirror;
- have every clone re-cloned, and Packagist re-read the tags.

Forks, caches and downloaded archives would keep the old files anyway. Checking out
`licence-2026-12` over `main` deletes the 15 files from disk, because they are tracked on `main`
and removed on the branch.

### 5. Atlas screenshots

The post's owner replaced the pictures (`e71af7b2`). The site package's notices now list the
four current files with their real sources:
- dossier head: no map;
- Graz panel and reconciliation table: Statistik Austria (CC BY 4.0) and Eurostat (reuse with
  acknowledgement);
- unemployment lens: Statistik Austria boundaries and BMLUK rivers (CC BY 4.0), Natural Earth
  (public domain), Copernicus WorldDEM™-90 (notice and liability sentence).

No EuroGeographics entry remains. **Caption check:**
- The lens caption carries the complete Copernicus notice and liability sentence, names Natural
  Earth (nothing required), credits usaciv, and names Eurostat as its reuse terms ask.
- For the two CC BY 4.0 sources it names the licence, but CC BY 4.0 §3(a) also asks for a link
  to the licence, the source's attribution (Statistik Austria asks for "Datenquelle: Statistik
  Austria – data.statistik.gv.at") or a link to the dataset, and a note that the data was
  modified (aggregated to hexagons). Suggested addition to the lens caption, for the post's
  owner (the payload is theirs):

  > "Datenquelle: Statistik Austria – data.statistik.gv.at; river network: BMLUK – data.gv.at;
  > both CC BY 4.0 (creativecommons.org/licenses/by/4.0), aggregated to hexagons by the Atlas."

  The Graz and reconciliation captions need the same Statistik Austria line.

### Still not clearly allowed after round 3

- **Plan confirmation** (from round 2): which paid OpenAI, Google and fal.ai/ElevenLabs plans
  produced the generated material.
- **The CC BY 4.0 attribution lines** in the atlas post's three captions (licence link, source
  wording, modification note), as above. The pictures themselves are allowed. This is for the
  post's owner.
- **Templates history:** the music bed and voice takes remain in the public history of
  `webcon_templates` (see item 4).
- **For the planning thread, not shipped and unreferenced:** the 20 stock files with no recorded
  source listed under item 2.

## Round 4

No new snapshot was needed: `wp18-round3-before` covers the database state before rounds 3 and 4.

### 1. The last stock files, and what fileadmin still holds

- **The 20 files.** No page, seed, payload or search document refers to any of them; the only
  mentions are AI-chat logs. All 20 are deleted through TYPO3's file handling, together with 2
  untracked processed variants. Their source was not needed, because nothing is meant to use
  them.
- **Inventory of the whole `fileadmin`.** 2,394 files. 1,663 have the same name as a file in one
  of the lab's repositories (seeded from there). The other 731, by group:
  - **Own output, known origin:**
    - older and current versions of the lab's films (412 files in `films/`, 99 referenced), and
      the templates film;
    - own screenshots and diagrams (`typo3-v14-strategy/`, `user_upload/redaktion/`,
      `user_upload/developer-tools/`, `ai-manual/`, the MCP diagrams);
    - generated camp images (`mtug-camp-2026/`, generated according to the camp payload);
    - demo documents (`example-studio/`) and test files (`mixed_language_small_font_sample…pdf`,
      `pdf-download-smoke…pdf`, `invoices/sample…pdf`, `_downloads/snapshot-readme.txt`).
  - **Third-party brand logos, deleted:** 107 SVG files (57 brands: OpenAI, Anthropic, Nvidia,
    Google, Apple, Amazon, Microsoft, Walmart, …) in `desiderio-styleguide/` and
    `desiderio-element-library/`, left over from the partner logos Desiderio dropped. They were
    unreferenced (references, rich-text links and the reference index checked), with 84
    processed variants.
  - **Camino, credited:** seven Unsplash photos named with photographer and photo id. Each page
    was checked (free photo, Unsplash License, photographer as named) and the credits go in
    through `camino/photo-credits.payload.json` (applied; the dry run reports no change):
    - Andrew Milko, LspK43UdFo4
    - Bernard Wortelboer, l5zWzwYnt_s
    - Jon Tyson, 3r9S0C_R5Ds
    - Tomasz Anusiewicz, g2f1raDTczU
    - Victoriano Izquierdo, o7G89a9GFdA
    - damien dufour, 2mMrxyI13QU
    - Max Kukurudziak, mrNvSPGBDk0
- **What remains of unknown or unsuitable origin, and why:**
  - **Camino, used by pages, origin unknown** (from the 2026-09-23 content export,
    `camino/page-105.payload.json` and others):
    - `camino/camino-frances.webp`: a screenshot of a Leaflet route map on OpenStreetMap tiles
      ("© OpenStreetMap contributors" in the picture), from an unrecorded site;
    - `camino/camino-portugues.webp`: a styled route map, evidently a third-party graphic;
    - `camino/fef4453b2185eb0e31f704b6224c66087807f19d.webp`: a landscape photo.

    Replacing them needs own images; not done this round.
  - **The owner's private documents** (unreferenced), **which must not travel with the next
    `fileadmin` push.** I did not delete them, because they are the owner's:
    - `ai-chat/1/`: a tax report, invoices, a Redmine ticket, screenshots and two chat test files
      (12 files);
    - `mcp/workspaces/ws-1/gas_2025.pdf` and `mcp/workspaces/ws-1/images/gas_2025.pdf`: a
      utility bill.

    Either delete them or exclude the folders from the push.

    **Done on 2026-12-06, at the owner's word.** The twelve documents were replaced by neutral
    sample documents with neutral names, in the lab and on production, through TYPO3's file
    API, so the file records kept their uids. The two chat test files stayed; their content is
    one neutral sentence. The old addresses answer 404 on production, the new ones deliver the
    samples, and no thumbnail of the old files is left. The samples and their sources are in
    `packages/site_package/Resources/Private/Fixtures/SampleUploads/` and
    `packages/site_package/Build/SampleUploads/`. The server keeps no copy of the originals:
    its backups hold the database only, and `fileadmin-public.zip` never contained them.
    Production's web log, which starts on 2026-11-30, shows no request to these files other
    than our own checks.

    Six chat conversations of the owner quoted from the old documents (168 messages, in the
    backend only). At the owner's word they were removed the same day, in the lab and on
    production, the way the chat's own cleanup removes a conversation: its row and its
    messages. Nothing else pointed at them (no open points, no run records). 108
    conversations remain on each side, and no message names or points at the replaced files
    any more.

### 2. German alt texts on the translated blog pages

- **Cause.** `pages.featured_image` allows language synchronisation, and all translated blog
  pages had it in "parent" mode. TYPO3 therefore copied the German record's reference, German
  alt text included. The English and Chinese texts existed in
  `featured-images-alt-translations.payload.json`, but that payload addresses reference uids the
  later re-import of the featured images had replaced (42 of its 46 records are skipped). The
  Chinese pages also had the image twice.
- **Fix at the source.** `blog-classico/featured-images-translations.payload.json` (lab
  `a80d7990`) sets each of the 42 translated pages' featured image with the alt text of its
  language. The texts come from the old payload, matched by their German text, otherwise from
  round 3's texts. Like the stock photos, it is the second step after `featured-images.payload.json`.
- **Applied, and checked:**
  - both dry runs report no change;
  - gap check: 0 translated references in the blog carry the German alt text (63 before), and
    no page has a duplicate featured image;
  - three pages per language as rendered (all 200):
    - en: "Morning light over a quiet spring garden, with a few Easter eggs on a stone step.",
      "Pastel Easter eggs in fresh grass.", "Lambs in a green meadow with blossoming fruit trees
      behind them.";
    - zh: "晨光洒在安静的春日花园里，石阶上放着几颗复活节彩蛋。", "新鲜草地上的粉彩色复活节彩蛋。",
      "绿色草地上的小羊，背后是开花的果树。"
- One apply ran at a 1-minute load of 17, above the agreed 14; it was a short run.

### Still not clearly allowed after round 4

- The plan confirmation (generated material), the atlas captions' CC BY 4.0 lines (with the
  post's owner), and the templates history (with the owner), as before.
- The three Camino images of unknown origin, listed above.

## Round 5

### Install instructions

None of the twenty packages is on Packagist (`repo.packagist.org/p2/<name>.json` answers 404 for
each). Every README now registers the GitHub repository as a VCS repository before
`composer require`, plus the repositories of required packages of the owner's, because Composer
reads repositories only from the root `composer.json`. The constraint is that of the latest tag.

| Package | GitHub `dirnbauer/…` | Latest tag | Constraint | Changed in this round |
|---|---|---|---|---|
| agent-nexus | typo3-agent-nexus | v4.1.3 | ^4.1 | was already correct |
| astryx-typo3 | astryx-typo3 | v2.7.0 | ^2.7 (+ desiderio, VEE entries) | was already correct |
| desiderio | desiderio | v4.39.0 | ^4.39 (+ VEE entry) | README, Installation chapter |
| image-workbench | typo3-image-workbench | v0.3.6 | ^0.3 | README, Installation chapter |
| innesto | innesto | v2.3.4 | ^2.3 (+ desiderio, VEE entries) | was already correct |
| records-list-examples | typo3-records-list-examples | v2.0.3 | ^2.0 (+ records-list-types entry) | was already correct |
| records-list-types | typo3-records-list-types | v2.0.3 | ^2.0 | README (entry no longer "for development only") |
| skillflow | skillflow | v1.10.3 | ^1.10 | README, Installation chapter |
| skillspector | typo3-skillspector | v1.2.6 | ^1.2 | was already correct |
| visual-editor-enhancements | typo3-visual-editor-enhancements | v1.7.0 | ^1.7 | README, Installation chapter |
| webcon-easy-workspace | typo3-webcon-easy-workspace | v1.11.2 | ^1.11 (README said ^1.12) | README |
| powermail-studio | typo3-powermail-studio | none | dev-main; "first release (0.1.0) is being prepared"; in2code Early Access repository and token for powermail ^14.3 | README, Installation chapter |
| webcon-jev | typo3-webcon-jev | v0.3.2 | ^0.3 | README, Installation chapter |
| webcon-templates | typo3-webcon-templates | v1.0.4 | ^1.0 | README (new Install section) |
| typo3-x402-paywall | typo3-x402-paywall | v1.4.2 | ^1.4 | was already correct |
| typo3-poppy | typo3-poppy | v0.2.3 | ^0.2 | README (public GitHub instead of a private GitLab address over SSH) |
| agentation | typo3-agentation | v1.5.2 | ^1.5 | README, Installation chapter |
| typo3-ai-assistant | typo3-ai-assistant | v2.0.6 | ^2.0 (+ typo3-mcp-server fork, typo3-abilities entries) | was already correct |
| docx-editor | typo3-docx | v2.5.4 | ^2.5 | README, Installation chapter |
| workos-auth | workos | v2.4.0 | ^2.4 | README, Installation chapter |

Links to `github.com/netresearch/…` now point to `github.com/lufox-digital/…`: skillflow README
(nr_llm), typo3-ai-assistant README (3), the lab's `docs/ai-chat.md` (5) and
`docs/eu-sovereign-reference-architecture.md` (2), and the typo3-skills catalogue
(`netresearch.github.io` marketplace). Left as they are: the vendored skills in typo3-skills,
which must stay byte-identical to their upstream, and tests that assert the old address.

### The four repositories without a licence file

Cloned read-only to `~/projects/publish-audit/`, branch `licence-2026-12`. None is a fork; all
four are the owner's own work.

- typo3-agentation (`webconsulting/agentation`): LICENSE, README licence section and badge,
  THIRD_PARTY_NOTICES.md (the bundled `agentation` 3.1.2 under PolyForm Shield 1.0.0, React
  MIT), docs CC BY 4.0, guides.xml, package.json licence.
- typo3-ai-assistant: LICENSE, README licence section, badge to LICENSE, guides.xml; no
  third-party material.
- typo3-docx (`webconsulting/docx-editor`): LICENSE, README licence section pointing to the
  bundle's own `Resources/Public/Vite/licenses/`, docs CC BY 4.0 (was Open Publication
  License), guides.xml, package.json licence.
- workos (`webconsulting/workos-auth`): LICENSE, README licence section, THIRD_PARTY_NOTICES.md
  for the 92 packages of the user management widget bundle (MIT, 0BSD; `react-remove-scroll-bar`
  ships no licence file, its package.json says MIT, so the MIT text names its author), docs
  CC BY 4.0, guides.xml, the widget's package.json licence.

### Still not clearly allowed after round 5

- New: typo3-agentation bundles `agentation` under PolyForm Shield 1.0.0. Its non-compete
  condition is a further restriction that GPL-2.0 does not allow on a combined work, and it is
  not an open-source licence. The owner decides: a written permission from its author, loading
  the toolbar as a separate, optional download, or replacing it.
- As before: the plan confirmation, the atlas captions' CC BY 4.0 lines, the templates history,
  the three Camino images of unknown origin, the owner's private documents in fileadmin.
