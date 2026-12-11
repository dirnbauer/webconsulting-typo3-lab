# Webconsulting TYPO3 Lab Site Package

Local TYPO3 14.3 provider extension for shared lab Site Sets, editor defaults,
Desiderio integration, Solr defaults and Admin Panel defaults. Package version:
`14.3.6`; PHP requirement: `^8.4`.

## Site Sets

| Site Set | Dependencies | Purpose |
|---|---|---|
| `webconsulting/site-package` | — | Base defaults, Admin Panel and Blog plugin wrappers |
| `webconsulting/site-package-search` | base, `webconsulting/solr-defaults` | Solr defaults and numbered pagination |
| `webconsulting/site-package-blog` | search, `webconsulting/desiderio-blog-standalone` | Desiderio standalone Blog rendering |
| `webconsulting/site-package-camino` | search, `typo3/theme-camino` | Camino demo rendering |
| `webconsulting/site-package-workos` | base, `webconsulting/desiderio` | Lab-only WorkOS Fluid overrides, plugin bridge, and shadcn token CSS |

The WorkOS Site Set is hidden because it is specific to the Desiderio lab and
requires the optional `webconsulting/workos-auth` package. It is attached only
to `config/sites/desiderio/config.yaml`.

## Feature map

| Path | Purpose |
|---|---|
| `Configuration/Sets/SitePackage/` | Base Site Set and Admin Panel TypoScript |
| `Configuration/Sets/Search/` | Solr Site Set and numbered pagination defaults |
| `Configuration/Sets/Blog/` | Standalone Desiderio Blog wrapper for `blog`, `typo3-blog`, and `14lts` |
| `Configuration/Sets/AgentStack/` | Agent Nexus plugin rendering |
| `Configuration/Sets/Camino/` | Camino wrapper |
| `Configuration/Sets/Workos/` | WorkOS template paths, CType bridge, and CSS include |
| `Classes/Command/SeedWorkosFrontendDemoCommand.php` | Idempotent DataHandler page/content seeder |
| `Classes/AiStack/`, `Classes/Command/SeedAiStackCommand.php` | Netresearch AI Chat, Cowriter tasks and tool policy (`sitepackage:seed-ai-stack`) |
| `Configuration/RTE/` | Desiderio and default RTE presets with Cowriter |
| `Resources/Private/Extensions/WorkosAuth/` | Lab-owned WorkOS Fluid templates and partials |
| `Resources/Public/Css/workos-shadcn.css` | Semantic WorkOS component styling |
| `Configuration/TCA/Overrides/tt_content.php` | Address content-element icon, applied after the required `tt_address` package |

`ext_localconf.php` also configures the official Vite Asset Collector. Compiled
manifest assets are the default; setting `TYPO3_VITE_DEV_SERVER` explicitly
enables HMR. The package contains no manifest reader, dev-server detector or
asset ViewHelper.

WorkOS controllers, authentication, request tokens, routing, API calls, and
provisioning remain in `webconsulting/workos-auth`. The lab package changes
presentation only and never edits vendor files.

The current MCP server discovers addresses from TYPO3 TCA without project
registration.

The base Site Set enables the Admin Panel for authenticated backend users.
`ext_localconf.php` selects compiled Vite assets by default. Rich-text fields
use TYPO3's default RTE preset, and Desiderio's elements their own `desiderio`
preset; `ext_localconf.php` registers both names to `Configuration/RTE/`, which
imports the original presets unchanged and appends Netresearch's Cowriter
(module and buttons). The Visual Editor resolves the same names. It also sets
the Netresearch AI Chat to `processingStrategy=worker` (`docs/ai-chat.md`).

## WorkOS demo data

```bash
ddev typo3 sitepackage:seed-workos-frontend
```

The command maintains the overview plus Login, Account, and Team pages, the
frontend-user storage sysfolder, group, descriptions, and plugin content
elements through TYPO3 DataHandler. Full details are in
[docs/workos-frontend-plugins.md](../../docs/workos-frontend-plugins.md).

## Development

```bash
ddev composer validate --strict --no-check-publish
ddev exec Build/Scripts/runTests.sh -s ci -p 8.5
ddev vite build
ddev npm run test:e2e
ddev typo3 lint:yaml config/sites packages/site_package/Configuration/Sets
ddev typo3 sitepackage:seed-workos-frontend
ddev typo3 cache:flush
```

PHPStan runs at level 8 for PHP 8.5 with the TYPO3 extension. The root
quality runner owns linting, static analysis and PHPUnit tests for this local
package; `-s unit` runs just the unit tests. This README replaces the duplicated
RST manual.

## Demo maintenance commands

These commands remain available for intentional demo-data maintenance:

- `sitepackage:seed-workos-frontend`: WorkOS pages and plugin records.
- `sitepackage:seed-utility-translations`: translations after a library reseed.
- `sitepackage:content:translate --site=desiderio`: German, Chinese and Hungarian for every page, element, collection item, image text and record the Desiderio seeders create, from the translation memories in `Resources/Private/Data/Translations/<site>/` (English text → translation, so a reseed does not lose them). `--dry-run --missing=-` lists English texts without a translation.
- `sitepackage:configure-ai-examples`: configured models and example records.
- `sitepackage:seed-ai-stack`: the Netresearch AI Chat's configuration and task, the six Cowriter tasks, the chat's tool switches, the Netresearch modules for the group `main` and the chat's task uid in `settings.php`; records by identifier through DataHandler, `--dry-run`, a second run reports 0 changes, `--settings-only` for the container start (`docs/ai-chat.md`).
- `sitepackage:upgrade:mark-done <wizard class>`: marks an upgrade wizard as done without running it (the container start does this for nr-llm's `nrllmAdr214SkillVersionDigest`).
- `sitepackage:llm:generate-image`: optional provider-backed image generation.

Run commands through `ddev typo3` and inspect `--help` for their options. Take a
snapshot before changing demo data; these are not part of the quality suite.

## Poppy feature and help

`sitepackage:seed-poppy` creates or refreshes the lab-owned Poppy feature, Pi
Durable example and help pages in Agent Nexus, plus the six-protocol overview,
shared playground, docs and links from Features, Resources and Technical features.
It moves existing pages with DataHandler, retains their content/FAL IDs and
creates permanent redirects from former content URLs. Content definitions live in
`Resources/Private/Data/Content/poppy/poppy.payload.json`. Poppy uses a source
SVG in `Resources/Public/Images/Poppy`; Pi Durable uses the existing Numbered
Feature Steps Content Block with four editable repeatable items. Writes and ordering use DataHandler;
images use FAL. Reapply after Desiderio reseeding. The API implementation is the
separate `webconsulting/typo3-poppy` extension. See `docs/poppy.md` at lab root.

## Licence

[GNU General Public License, version 2 or later](LICENSE) (SPDX: `GPL-2.0-or-later`).

Copyright (C) 2026 webconsulting GmbH

Third-party material in this package keeps its own licence; each item, its source and its licence text are listed in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
