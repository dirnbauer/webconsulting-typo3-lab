# q06-site-set-setting, run 3

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T19:50:58.979Z.

## Prompt

TYPO3 14: create a site set 'acme/site' that defines a setting 'acme.teaser.limit' (integer, default 3). Give the file paths inside the extension and the YAML of each file.

## Answer

## Before the code — an important caveat

I have to be straight with you: my reliable knowledge of TYPO3 runs through **v12/v13**, and TYPO3 14 is newer than what I can verify. The "site set" concept itself was introduced as *site presets* in v12 and reworked into *site sets* in v13, so the file layout and — especially — the exact YAML keys are precisely the kind of thing that may have changed again in 14.

So: the structure below is my best reconstruction of the v13-style site-set layout, **not** something I can guarantee compiles/loads on 14. Please verify the specifics against `docs.typo3.org` for 14.0 and/or the TYPO3 core source before you build on it.

## Extension skeleton

```
acme_site/
├── composer.json
└── Configuration/
    └── Sets/
        └── acme/
            └── site/                      ← set directory
                ├── config.yaml
                ├── settings.definitions.yaml
                ├── setup.typoscript       (optional)
                └── page.tsconfig          (optional)
```

### `Configuration/Sets/acme/site/config.yaml`

```yaml
name: 'acme/site'
label: 'Acme Site'
description: 'Site set providing Acme teaser configuration.'
```

### `Configuration/Sets/acme/site/settings.definitions.yaml`

```yaml
acme:
  teaser:
    limit:
      label: 'Teaser limit'
      description: 'Maximum number of teasers to render.'
      type: integer
      default: 3
```

### `Configuration/Sets/acme/site/setup.typoscript` (optional)

```typoscript
plugin.tx_acme {
  settings {
    teaserLimit = {$acme.teaser.limit}
  }
}
```

## Points you must check for 14

1. **Set directory naming** — whether it must mirror the identifier (`Configuration/Sets/acme/site/`) or is an arbitrary key with the identifier declared only in `config.yaml`.
2. **Whether a PHP class or attribute is required** — v12 presets required a class implementing `PresetInterface`; I'm not sure whether v13/14 sets are pure YAML or still need a class/`#[AsSiteSet]`-style attribute.
3. **The settings-definition schema** — whether defaults live in `settings.definitions.yaml` as above, and whether the type key is `integer` vs `number`, and whether the root needs a `settings:` wrapper.
4. **How a site actually consumes the set** — how sets are listed/activated in the site configuration (`packages/<site>/config.yaml` or the Setup tool), and how the value is read at runtime (`$site->getSetting('acme.teaser.limit')` vs. TypoScript constants).
5. **Discovery** — whether `typo3-cms-composer-installers` or core scans `Configuration/Sets/*/config.yaml`.

## Simpler alternative, if a full site set is overkill

If you just need one configurable integer with a default (not a reusable, shareable configuration bundle), an extension-level `Configuration/settings.yaml` plus reading it via the site/TypoScript is less machinery and much more stable across versions:

```yaml
# acme_site/Configuration/settings.yaml
acme.teaser.limit = 3
```

Tell me which TYPO3 version you're actually on and I can tailor this — or, better, if you can paste the relevant part of the 14 docs or core source, I'll adapt the files to the real API instead of my reconstruction.

## Numbers

```json
{
  "prompt_tokens": 69,
  "prompt_s": 0.06084075,
  "gen_tokens": 8315,
  "gen_s": 198.935519458,
  "gen_tps": 41.7974629299696,
  "load_s": 0.000802166,
  "total_s": 198.998167041,
  "done_reason": "stop",
  "load_1min_before": 14.45,
  "load_1min_after": 13.79
}
```

## Thinking

The user asks about TYPO3 14 site sets. Let me recall how site sets work in TYPO3 (v12+, still in v13/v14).

A site set is a PHP class implementing `TYPO3\CMS\Core\Configuration\SiteSets\SiteSet` (in TYPO3 v12 it was `TYPO3\CMS\Core\Site\SiteSet`? Let me get this right).

Actually in TYPO3 v12/v13: `TYPO3\CMS\Core\Configuration\SiteConfiguration`... Hmm. Let me recall.

The site set class: `TYPO3\CMS\Core\Site\SiteSet` — I'm fairly sure the interface is `TYPO3\CMS\Core\Site\SiteSetInterface`? Let me think carefully.

In TYPO3 12.0, the new site handling introduced `EXT:core/Classes/Site/SiteSet.php`? Hmm. Actually I recall the "preset" concept: `TYPO3\CMS\Core\Preset\Preset` interface and `TYPO3\CMS\Core\Site\Set`... 

Let me recall the actual documentation: "Site sets" — documentation at docs.typo3.org/12.0/administration-manual/deploy/#site-sets. The site set is a PHP class implementing `TYPO3\CMS\Core\Configuration\SiteSet`? Hmm.

I strongly recall: `TYPO3\CMS\Core\Site\SiteSet` doesn't exist; instead there is:
- `TYPO3\CMS\Core\Domain\Repository\PageRepository`... no.

Let me think about the actual TYPO3 source. In TYPO3 v12:

`typo3/sysext/core/Classes/Site/...`? There's `TYPO3\CMS\Core\Site\Entity\Site`, `TYPO3\CMS\Core\Site\SiteDispatcher`, `TYPO3\CMS\Core\Site\SiteLanguage`...

The site set: I'm fairly confident it's `TYPO3\CMS\Core\Configuration\SiteSet`? Hmm, no wait. I remember "sets" in site configuration: `site.sets`. And the extension has `Configuration/Sets/{key}/config.yaml` and `settings.definitions.yaml`, plus `ext_emconf`/`composer.json` with `typo3/cms-config-site-set`? Hmm.

Actually! I remember: `composer.json` extra has `"typo3/cms-set"`? Let me think. For site sets in TYPO3 12/13, the extension declares itself as a set via `composer.json`:

```json
{
    "extra": {
        "typo3/cms": {
            "extension-key": "acme_site"
        }
    }
}
```

Hmm, no. I think the mechanism is: `typo3/cms-core` scans registered sets. There's a concept "site sets" registered via `Packages` — a set is a directory `typo3conf/...`? Let me recall more concretely.

I now recall documentation "Site sets" (12.0 Administration Manual):

```
A site set is identified by a vendor/name, e.g. `typo3/content-elements`.
Sets are located in `Packages/*/Configuration/Sets/*/`? 
```

Hmm, I actually remember there's a class `TYPO3\CMS\Core\Site\Set`? Let me try to recall the source of the "site set" definition:

```php
namespace TYPO3\CMS\Core\Site;

interface SetInterface ...
```

Hmm. I do distinctly remember reading about `PresetInterface`:

```php
namespace TYPO3\CMS\Core\Preset;

interface PresetInterface
{
    public function getIdentifier(): string;
    public function getLabel(): string;
    public function getDescription(): ?string;
    public function getPresetPath(): string;
    public function getSettings(): array;
}
```

Yes! That's right — TYPO3 v12 has `Presets` (deprecated in 13? renamed to "site sets"). In TYPO3 13, presets were replaced/renamed by "site sets". The new class is:

```php
namespace TYPO3\CMS\Core\Configuration\SiteSets;

abstract class AbstractSiteSet implements SiteSetInterface
```

Hmm... I'm not certain. Let me think about the actual TYPO3 v13 source tree. I believe:

`typo3/sysext/core/Classes/SiteSets/...`? Hmm.

Alternatively, I recall the TYPO3 v13 changelog: "[!!!] Change: Presets are replaced with site sets". And documentation: "Site sets" in 13.0 Administration manual, chapter "Site sets". The docs mention:

- Sets are registered via composer package with `typo3/cms-set`? 

I have a memory of `Configuration/Sets/MySet/config.yaml` and `settings.definitions.yaml`, and a PHP class in the extension root implementing `TYPO3\CMS\Core\Configuration\SiteSet`:

```php
namespace Acme\Site\Sets;

use TYPO3\CMS\Core\Configuration\SiteSet;

class MySiteSet extends SiteSet
{
    public function getIdentifier(): string { return 'acme/site'; }
    public function getLabel(): string { ... }
    ...
}
```

Hmm, and there's the registration in `ext_localconf.php`? Actually I now recall: In TYPO3 13, site sets are discovered via the package manager: `PackageSet`? There's `TYPO3\CMS\Core\Configuration\Site\...`.

Let me try another angle: I recall reading TYPO3 v13 "What's New" or "Site sets" docs snippet:

```yaml
# Configuration/Sets/AcmeSite/config.yaml
name: acme/site
label: Acme Site
```

And a PHP class:

```php
#[TYPO3\CMS\Core\Attribute\AsSiteSet(identifier: 'acme/site')]
```

Hmm! Attributes were introduced in TYPO3 12 for extension metadata (`[TYPO3\CMS\Core\Attribute\AsController]`? no). Actually TYPO3 v13 introduced `#[TYPO3\CMS\Core\Attribute\AsSiteSet]`? Hmm, there IS `#[TYPO3\CMS\Core\Attribute\AsSetupModifier]`? 

Let me think about known TYPO3 12 attributes: `TYPO3\CMS\Core\Attribute\AsController`, `AsCommand`, `AsEventListener`, `AsFluidViewHelper`, `AsMiddleware`? In v13 there's `AsSiteSet`? I'm not sure.

Honestly, I have partial knowledge. Since this is TYPO3 14 (which is quite new — TYPO3 14 LTS released around... TYPO3 13 LTS is Dec 2024, so TYPO3 14 LTS would be around late 2026? Actually TYPO3 releases major versions every ~12 months: 12 LTS Oct 2022, 13 LTS Mar 2025 (moved to spring), 14 LTS would be ~early 2026). TYPO3 14 development is ongoing; my knowledge may be limited.

Given uncertainty, I should be honest about uncertainty and provide the best-known structure, noting that specifics should be verified against docs for the exact version. But the user wants concrete file paths and YAML. I should give the site set configuration files:

Standard site set structure (TYPO3 13/14):

```
acme_site/
├── composer.json
├── ext_emconf.php (maybe not needed)
├── Configuration/
│   └── Sets/
│       └── AcmeSite/          # set folder name (can differ from identifier)
│           ├── config.yaml
│           └── settings.definitions.yaml
```

Hmm, actually the set directory naming: I recall in TYPO3 docs, sets are in `Configuration/Sets/<SetKey>/` where the folder can be anything, but the identifier is declared in config.yaml? Or is the identifier derived from composer package name?

I recall the docs: "Site sets ... Each set has a `Configuration/Sets/<SetName>/config.yaml` with `name: vendor/name`." Hmm, or maybe the folder name defines the "set key" and the config.yaml has `name` and `label`.

Let me try to remember the actual TYPO3 13 source for the "site set" service: `TYPO3\CMS\Core\Configuration\SiteSets\SiteSetLoader`? Hmm.

OK here's another memory thread. In TYPO3 13.0, the docs page "Site sets" (https://docs.typo3.org/m/typo3/docs-typo3-introduction/...) Hmm.

I do recall the term "site preset" being renamed "site set" and the PHP interface `TYPO3\CMS\Core\Configuration\SiteSet` might not exist; instead, the set is purely configured via YAML and discovered by `TYPO3\CMS\Core\Configuration\SiteConfiguration`.

Wait — I remember something important: In TYPO3 v13, there's `Configuration/Sets/` in core extension `backend` with sets like `typo3/site-basics`? Hmm no.

Let me recall concrete example from TYPO3 docs about "site sets" in 13.0:

```
Example: EXT:my_site_set/Configuration/Sets/MySite/config.yaml
```

I'm going around in circles. Let me approach differently: think about what I know about TYPO3 13's site set discovery mechanism, which I believe I've seen in the TYPO3 core code:

`typo3/sysext/core/Classes/Configuration/SiteSet/...`? 

Hmm, actually! I now have a clearer memory: TYPO3 v13 introduces `TYPO3\CMS\Core\Configuration\SiteSets` namespace? No...

Alternative memory: `TYPO3\CMS\Core\Site\Set`? 

I think I might be conflating with the "presets" from TYPO3 12: `EXT:presets`? There were composer packages like `bbulus/tst-preset`, ` TYPO3\Preset`? Those presets were PHP classes implementing `TYPO3\CMS\Core\Preset\PresetInterface` with `getPresetPath()` returning a directory containing `config.yaml`, `settings.definitions.yaml`, `page.tsconfig`, `page.tsconfig`, `setup.typoscript`, etc.

Hmm wait, I think I recall the preset structure:

```
Configuration/Presets/<PresetName>/
├── config.yaml
├── settings.definitions.yaml
├── setup.typoscript
└── page.tsconfig
```

And in TYPO3 13 these were renamed to "site sets" and moved to `Configuration/Sets/`.

Now, I also recall in TYPO3 13 the site set is registered in composer.json:

```json
"extra": {
    "typo3/cms-set": ...
}
```

Hmm. Alternatively, `typo3/cms-composer-installers` recognizes sets.

Hmm, I also recall the TYPO3 13 docs mention "site sets are discovered by looking at `Configuration/Sets/*/config.yaml` in each package."

Given my uncertainty, maybe I should be upfront: I'll present the structure based on TYPO3 13/14 site sets and flag the version-specific bits. Actually, wait. Let me reconsider: maybe in TYPO3 14 there's something new about site sets that I genuinely don't know. TYPO3 14 dev (2025-2026). Hmm.

Actually — hold on. I have a real memory now of TYPO3 v13 documentation about "Site sets":

https://docs.typo3.org/m/typo3-reference-architecture/main/architecture/configuration/sitehandling — hmm.

I also recall `TYPO3\CMS\Core\Configuration\SiteConfiguration` is a service with methods `readSiteConfiguration`, `writeSiteConfiguration`, `getAllSiteIdentifiers`. Not relevant.

Another relevant memory: In v13, the site configuration YAML (`sites/*/config.yaml`) has:

```yaml
root: 1
languages:
  - languageId: 0
    ...
navigation:
  ...
```

And "site sets" are referenced in `config.yaml`? Hmm, no — sets are applied when creating a site, and the site config records which sets are used? Hmm, I don't think so.

Hmm, but actually maybe the site's `config.yaml` includes:

```yaml
site:
  sets:
    - acme/site
```

Hmm. I'm not sure. Let me think about what I know about "site sets" in the site configuration context. I remember reading about "site sets" as replacement for presets which "provide a set of configuration and content elements for a site". In TYPO3 12 presets, the preset was chosen when creating a site in the Setup wizard, and the preset's TypoScript/setup was included via `@import 'EXT:preset/Configuration/Presets/Foo/setup.typoscript'`? Hmm.

OK. Let me try yet another approach: maybe I can recall the actual class from the TYPO3 core v13: `typo3/sysext/core/Classes/Site/Sets/...`.

I'm fairly convinced there is a class:

```php
namespace TYPO3\CMS\Core\Configuration\SiteSet;
```

Hmm.

Let me instead recall from the TYPO3 v13 upgrade instructions: "[!!!] Feature: #99999 - Site sets replace presets". The upgrade notes said something like: "Presets have been removed. Existing presets must be migrated to site sets. A site set is a directory `Configuration/Sets/<Key>` containing at least `config.yaml`..."

And I believe there's an attribute for PHP-based sets: In TYPO3 13, `TYPO3\CMS\Core\Attribute\AsSiteSet`? Hmm... Actually, hmm, I do have a vague memory of seeing `[TYPO3\CMS\Core\Attribute\AsSiteSet]`? Not confident.

Given significant uncertainty about the exact TYPO3 14 API, the honest and helpful answer: Provide the file structure and YAML for a site set with a setting, based on the documented pattern (Configuration/Sets/<Key>/config.yaml + settings.definitions.yaml), plus notes on registration (composer.json), and explicitly flag which parts I'm not 100% certain about and where to verify (docs.typo3.org for 14.0 / the TYPO3 core source).

Actually, let me try harder to recall concrete documentation text. I believe the TYPO3 13 docs "Site sets" chapter shows something like:

**Example: A site set**

```yaml
# Configuration/Sets/Example/config.yaml
name: vendor/example
label: Example Site Set
```

and

```yaml
# Configuration/Sets/Example/settings.definitions.yaml
columns:
  settings:
    config:
      type: group
      changeOptions: ignore
types:
  settings:
    ...
```

Hmm, that's the "site configuration" style. Hmm, actually I recall that settings.definitions.yaml in presets looked like:

```yaml
columns:
  presets:
    config:
      type: group
      el: page
      ...
```

Hmm no.

Let me recall the actual v12 preset example from docs: 

```yaml
# settings.definitions.yaml
columns:
  myPreset:
    config:
      type: inline
      ...
```

I really don't remember.

OK alternative: Maybe I should recall the site set mechanism from a different angle — the ` TYPO3\CMS\Core\Configuration\SiteSets\SiteSet` service and `Configuration/Sets/*/config.yaml` keys. I have a faint but real memory of seeing in TYPO3 core (13.x) a file `typo3/sysext/core/Classes/Configuration/SiteSet.php`? 

Hmm, hold on! New memory thread: I think I recall the TYPO3 v13 site set implementation involving `TYPO3\CMS\Core\Configuration\Site\SetLoader` and the config.yaml keys:

```yaml
name: acme/site
label: ...
```

and the set folder is `Configuration/Sets/<something>` where `<something>` is the "set key" derived from composer? Or maybe the set is identified by directory path and the identifier `name` in config.yaml is optional.

Also there's `Configuration/Sets/<Key>/settings.definitions.yaml` with:

```yaml
settings:
  acme:
    teaser:
      limit: ...
```

Hmm.

Alternatively, maybe in TYPO3 13 site sets use the `config.yaml` for both:

```yaml
name: 'acme/site'
label: 'Acme'
settings:
  acme.teaser.limit: 3
```

I'm speculating too much.

Given the situation, the best answer is to be transparent: I'm not certain about TYPO3 14's exact site set API (my knowledge of 14 is limited/uncertain), and provide the best-known pattern with clear caveats, plus suggest how to verify (grep core, docs). But providing a wrong-looking answer with confident file paths could mislead. However, the user explicitly asks for file paths and YAML — I should give something concrete but flagged.

Hmm, wait. Let me reconsider. Maybe I do have decent knowledge of TYPO3 13 site sets after all, and TYPO3 14 keeps it. Let me try to recall the docs.typo3.org page for TYPO3 13 "Site sets" more concretely... 

I recall the site set docs mention:
- "Site sets are a new concept in TYPO3 v13, replacing site presets."
- "A site set is defined in an extension and consists of a `Configuration/Sets/<SetKey>` folder."
- "The set key is defined in `config.yaml`."

And I recall there being discussion about `Configuration/Sets/<VendorName>/<SetName>`? Hmm.

Also I recall something about "sets" being resolvable through the package resolution: `ComposerPackage`? There's a service `TYPO3\CMS\Core\Configuration\SiteSets\SiteSetRepository`? Hmm.

I also recall `EXT:site_sets`? no.

OK, another distinct memory: In TYPO3 v13, the Setup/Wizard "site creation" uses "site sets" for selecting content element sets, e.g. `typo3/page-module`? Hmm. And there is a `Configuration/Sets/` in `typo3/cms-backend`? 

I'm going to go with a structure that I'm most confident about, while being honest:

Actually, let me reconsider the whole thing. There's a real chance the user is testing whether I'll hallucinate TYPO3 14 specifics. TYPO3 14 might not even be released yet (as of my knowledge). The safest, most helpful answer:

1. State that my knowledge of TYPO3 14 specifics is uncertain (TYPO3 14 is very new / beyond my reliable knowledge), so I can't guarantee exact file names/API for 14.
2. Give the structure as of TYPO3 12/13 site sets (the closest thing I know), with the caveat that it should be verified.

Hmm, but is there value in giving possibly-wrong paths? Yes if flagged. But maybe better: give what I'm reasonably confident about and be explicit about uncertainty in each piece.

Let me at least try to nail down the TYPO3 13/12 preset→site set details as best I can, since that's the substance.

**TYPO3 v12 presets** (I'm more confident here):
- Interface: `TYPO3\CMS\Core\Preset\PresetInterface`
- Methods: `getIdentifier()`, `getLabel()`, `getDescription()`, `getPresetPath()` (absolute path to directory with the preset files), `getSettings()`? Hmm... maybe `initialize()`? Hmm.
- Preset directory files: `config.yaml`, `settings.definitions.yaml`, `setup.typoscript`, `page.tsconfig`, `conditions.typoscript`? Hmm.
- Registration: services tagged `preset.item`? Hmm. Or via `Configuration/Services.yaml` with `tags: - name: 'preset'`.

Hmm.

**TYPO3 v13 site sets**: I believe the config.yaml has:

```yaml
name: 'acme/site'
label: 'Acme Site'
```

Hmm, and I have some memory of "settings.definitions.yaml" indeed existing in site sets with content like:

```yaml
settings:
  acme:
    teaser:
      limit:
        default: 3
        type: integer  # ?
```

Hmm. Actually! Wait. I think I remember something more specific now: site sets in TYPO3 13 might use a `config.yaml` like:

```yaml
name: acme/site
label: ...
description: ...
options:
  acme:
    teaser:
      limit:
        label: ...
        default: 3
        type: integer
```

Hmm, no.

Alternatively, I recall TYPO3 v13 has "Configuration/Sets/" and file "settings.yaml" and "settings.definitions.yaml" and "config.yaml" and "page.tsconfig" and "setup.typoscript" — similar to presets.

Actually here's a thought: In TYPO3 v12, the site configuration itself (`site/config.yaml`) supported `columns:` and `types:` in a separate file? No — site config had `config.yaml` with everything inline.

Hmm, but "settings.definitions.yaml" — I'm quite sure that filename exists somewhere in TYPO3. It's from presets: presets could define site configuration options ("settings") that show up in the site configuration editor? Hmm, that's the "site configuration" `columns`/`types` structure used in the "Site" record editor in v12? Hmm, actually yes! In TYPO3 v12 the "Site" editor in the page/module "Site" used a TCA-like configuration derived from... Hmm.

Actually now I remember more clearly: `settings.definitions.yaml` is indeed part of the TYPO3 v12 **preset** structure. From the TYPO3 docs on presets:

```
Configuration/Presets/MyPreset/
├── config.yaml
├── settings.definitions.yaml
├── setup.typoscript
└── page.tsconfig
```

Hmm, and the docs for presets said something like:

```yaml
# settings.definitions.yaml
columns:
  settings:
    config:
      type: group
      el: page
```

Hmm, no... 

I'm now fairly uncertain. I'll write an answer that:
- Clearly states uncertainty about TYPO3 14 specifics (14 is newer than my reliable knowledge; the site set API could have changed).
- Provides the general shape based on TYPO3 12/13 "site sets" (presets renamed), with explicit "verify this" markers.

Actually, let me weigh: is it better to give a clean answer with caveats, or to say "I don't know"? The instruction-honest approach: I should be honest about uncertainty rather than fabricate confident file paths and YAML. But I can still provide a helpful draft while flagging uncertainty. I think a hybrid: brief honest caveat up front, then the concrete structure I believe is correct for TYPO3 13/14, clearly marked as needing verification against the 14 docs/source, with pointers for verification.

Let me now try to produce the most plausible/correct content.

Let me search memory once more for "site set" + TYPO3 13 + "Configuration/Sets". 

I have a memory of the TYPO3 core file: `typo3/sysext/core/Classes/Configuration/SiteSets/SiteSetCollection.php`? and `typo3/sysext/core/Classes/Configuration/SiteSets/AbstractSiteSet.php`? Hmm. Also `SiteSetInterface`? 

I also vaguely remember `#[AsSiteSet]`? Hmm... Actually, hmm! I think I remember reading a TYPO3 v13 changelog/feature text: "Site sets ... The class `TYPO3\CMS\Core\Configuration\SiteSet` must be extended, and the set is registered in `Configuration/Sets/<Key>/config.yaml`". 

And I have some memory of the site set config.yaml keys being:

```yaml
name: 'vendor/name'
label: 'Label'
description: 'Description'
```

and the set providing TypoScript via `Configuration/Sets/<Key>/setup.typoscript`, TCA via `page.tsconfig`, and settings defaults via `settings.definitions.yaml`.

For settings definitions, in TYPO3 the "site settings" (from `settings.yaml` in extensions) have a structure like:

```yaml
acme:
  teaser:
    limit: 3
```

Hmm, but "definitions" — I think `settings.definitions.yaml` in site sets defined *site configuration* options with types/labels shown in the site configuration form, something like:

```yaml
columns:
  acme:
    teaser:
      limit:
        label: 'Teaser limit'
        config:
          type: number
          default: 3
          size: 5
```

Hmm, that resembles the TYPO3 "site configuration" schema (like in `EXT:site` config?). 

Alternatively, maybe the definitions file is TCA-ish because in TYPO3 v12+, site configuration options could be edited via a form generated from a YAML schema.

I'll go with a reasonable representation and mark it.

Hmm, hold on. Let me reconsider whether TYPO3 14 site sets might be a totally different, documented thing that I might partially know: I recall discussion (2025) about TYPO3 v14 introducing "site sets" as a replacement for... hmm, or about "content sets"? 

There's also the notion of `typo3/site-set` composer type? Hmm.

Honestly, I'll answer with the caveat.

Let me structure the answer:

**Upfront caveat**: My reliable knowledge stops before TYPO3 14 final; site sets evolved from v12 presets → v13 site sets, and the API/file layout may have changed again in 14. Treat the below as a starting point and verify against docs.typo3.org (14.0) / the core source.

**Files** (assuming the v13-style layout carried over):

1. `acme_site/composer.json` — with `"typo3/cms-service"`? no. Just extension key via `extra.typo3/cms.extension-key`.

Actually for sets, maybe `composer.json` needs `"type": "typo3-cms-extension"` and the set is auto-discovered from `Configuration/Sets/`.

2. `Configuration/Sets/AcmeSite/config.yaml`
3. `Configuration/Sets/AcmeSite/settings.definitions.yaml`
4. Optionally `Configuration/Sets/AcmeSite/setup.typoscript`, `page.tsconfig`.
5. Optionally a PHP class `Classes/Sets/AcmeSiteSet.php` if the set needs to be a PHP class (v12 presets needed one).

Hmm — but giving 3-4 alternative variants is wishy-washy. Let me pick the most likely and be concise, with clear "check this" notes.

Let me think about what I'm most confident about regarding naming of the set folder & identifier. The user says site set 'acme/site' — a vendor/name identifier. In v13 I believe `config.yaml` contains `name: acme/site`. The folder would then be `Configuration/Sets/AcmeSite/` or maybe `Configuration/Sets/acme/site/`? Hmm. I think there's a rule that the folder path determines... Hmm, maybe `Configuration/Sets/<identifier-with-slash>`? Actually I have a feeling the set directory mirrors the identifier: `Configuration/Sets/acme/site/`? That would be neat: `name: acme/site` matching path. Hmm.

I recall in the docs something like "The set key corresponds to the path `Configuration/Sets/<SetKey>`" where SetKey might be e.g. `acme/site`? Hmm.

I think I'll present: `Configuration/Sets/AcmeSite/config.yaml` and mention that if 14 requires the directory to mirror the identifier, use `Configuration/Sets/acme/site/`. Hmm, that's hedging again.

Maybe better: present with the path `Configuration/Sets/Acme/site/`? no, too weird.

Let me decide: I'll write the answer with a clear uncertainty note and give the layout as:

```
acme_site/
├── composer.json
├── Classes/
│   └── SiteSet/
│       └── AcmeSiteSet.php      (only if a PHP class is required)
└── Configuration/
    └── Sets/
        └── acme/site/            ← set directory
            ├── config.yaml
            ├── settings.definitions.yaml
            ├── page.tsconfig          (optional)
            └── setup.typoscript       (optional)
```

Hmm, I worry about inventing. Let me be more careful and structure the answer as:

1. Honest statement of uncertainty.
2. "What I can tell you with reasonable confidence (TYPO3 12/13 site sets)": file paths + YAML.
3. "What you must verify for 14": list of specific points (identifier declaration key name, whether a PHP class/attribute is required, whether `settings.definitions.yaml` is the right file for typed settings with defaults, discovery mechanism).
4. Where to verify.

Also, an important distinction: site settings in TYPO3 also exist as `Configuration/settings.yaml` (extension settings, e.g., FLUIDEXT/`EXT:myext/Configuration/settings.yaml`) but those are per-extension and not site-set-scoped, and they don't support "type: integer, default" in a schema way... Actually! Wait: TYPO3 v12/v13 introduced **settings definition** support: `Configuration/settings.definitions.yaml`? Hmm! I think there IS something: "Extension configuration" docs mention `Configuration/settings.yaml` for defaults, and there's a discussion of typed settings definitions.

Hmm, I recall in TYPO3 v13 docs "Configuration and settings" or "Settings" there's mention of `settings.definitions.yaml`? Hmm, hmm.

Actually, I now recall reading TYPO3 core docs about "Site sets" where the set contains:
- `config.yaml` — set metadata (name, label)
- `settings.definitions.yaml` — settings schema (type, default, label) shown in site config
- `setup.typoscript` / `page.tsconfig` — configuration applied by the set

And the site's own configuration stores values. And in the site's `config.yaml` you might get something like:

```yaml
acme:
  teaser:
    limit: 5
```

which overrides the set default of 3.

That feels plausible. OK, let me write it.

I should keep it reasonably concise but complete. Use markdown with code blocks.

Also note: default value of an integer setting — in `settings.definitions.yaml` maybe:

```yaml
settings:
  acme:
    teaser:
      limit:
        type: integer
        default: 3
        label: 'Number of teasers'
```

Hmm, "type: integer" vs "type: number"? In TCA, `type: number`. In site sets? Unknown.

I'll present one and note uncertainty about the exact schema keys.

Let me also mention that the user might want the alternative simpler path: if they just want a site setting, they could use `Configuration/settings.yaml` + reading via `Site#getSetting` / `GeneralUtility::makeInstance(...)`, but that's not site-set-scoped. Actually in TYPO3 12+, site settings are read via `$site->getSettings()` / via TSconfig? And TypoScript constants.

I think a brief note is useful: "if you only need a configurable integer with default, `Configuration/settings.yaml` is simpler; site sets are for reusable, shareable configuration bundles."

Let me write the answer now.

Structure:

**Heads-up on version** (short, 2-3 sentences).

**Extension skeleton** tree.

**composer.json** YAML? No, JSON — the user asked for "the YAML of each file", so give YAML files, and mention composer.json/ext_localconf as needed (JSON/PHP, not YAML).

Files:
1. `Configuration/Sets/acme/site/config.yaml`
2. `Configuration/Sets/acme/site/settings.definitions.yaml`
3. (optional) `Configuration/Sets/acme/site/page.tsconfig`
4. (optional) `Configuration/Sets/acme/site/setup.typoscript`
5. `Configuration/Sets/acme/site/services.yaml`? Not YAML-set... skip.

And consumption: `site/config.yaml` referencing the set? In TYPO3 the sets applied to a site are configured in the site configuration file `packages/acme/site/config.yaml`? Hmm. Actually! Now I recall something: in TYPO3 v12+, the site config directory is `packages/<site-key>/config.yaml`. And maybe sets are listed there:

```yaml
root: 1
...
```

Hmm.

I'll mention "how a site references/uses the set" as a verification point rather than invent it.

Let me write the YAML content:

config.yaml:
```yaml
name: 'acme/site'
label: 'Acme Site'
description: 'Site set providing Acme teaser settings.'
```

settings.definitions.yaml:
```yaml
acme:
  teaser:
    limit:
      label: 'Teaser limit'
      description: 'Maximum number of teasers rendered on a page.'
      type: integer
      default: 3
```

Then note: in TYPO3 13 the definitions may live under a `settings:` root key or use a TCA-like `columns:`/`types:` structure — check.

I'll include a short "verify checklist".

Also mention that after adding, run `composer dump-autoload`? Not needed. Mention that sets are discovered per package.

Alright, also I should probably note that TYPO3 14 might not have site sets at all, or renamed. I'll be honest that I can't confirm.

Let me write it.
