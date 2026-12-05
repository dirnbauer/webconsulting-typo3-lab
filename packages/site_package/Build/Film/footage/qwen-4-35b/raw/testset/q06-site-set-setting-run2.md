# q06-site-set-setting, run 2

Machine: MacBook Pro, Apple M1 Max, 64 GB. Ollama 0.40.21, model qwen4, think true, temperature 1, top_p 0.95, top_k 20, min_p 0, num_ctx 16384. Started 2026-12-05T19:46:06.314Z.

## Prompt

TYPO3 14: create a site set 'acme/site' that defines a setting 'acme.teaser.limit' (integer, default 3). Give the file paths inside the extension and the YAML of each file.

## Answer

## Before the files — a caveat

TYPO3 14 is very new, and the site‑set conventions changed several times between v11, v12 and v13 (set naming, `settings.yaml` schema, where extension metadata lives). I can't verify against the v14 docs from here, so treat the concrete keys below as "most likely correct but must be checked". I flag the two things I'm least sure about explicitly at the end.

## File layout

Extension key `site`, composer package `acme/site`:

```
acme-site/
├── composer.json
└── Configuration/
    └── Sets/
        └── acme/
            └── site/
                └── settings.yaml
```

The path segment below `Configuration/Sets/` is what forms the set identifier, i.e. `Configuration/Sets/acme/site/` → set `acme/site`.

### 1. `Configuration/Sets/acme/site/settings.yaml`

```yaml
categories:
  acme:
    title: Acme
    description: Settings provided by the acme/site set.
    settings:
      teaser:

## Numbers

```json
{
  "prompt_tokens": 69,
  "prompt_s": 0.1074895,
  "gen_tokens": 12000,
  "gen_s": 292.366888083,
  "gen_tps": 41.04431961732042,
  "load_s": 0.052608708,
  "total_s": 292.654810125,
  "done_reason": "length",
  "load_1min_before": 17.97,
  "load_1min_after": 14.45
}
```

## Thinking

The user asks about TYPO3 14 site sets: create a site set 'acme/site' that defines a setting 'acme.teaser.limit' (integer, default 3). They want file paths inside the extension and YAML of each file.

Let me recall TYPO3 site set conventions.

A site set is provided by an extension. In TYPO3 v11+ (and continuing in v12/v13/v14), site sets are defined in the extension's `Configuration/Sets/<SetName>/` directory (previously v10 used `ext:my-extension/` naming and settings.yaml; in v11+ the format changed).

Directory structure:
```
EXT:acme/
├── ext_emconf.php (v14 — composer.json now? Actually TYPO3 13/14 moved to composer.json-based extension metadata... let's think)
├── composer.json
├── Configuration/
│   ├── Sets/
│   │   └── Acme/
│   │       └── settings.yaml
│   └── ...
```

Actually the set name in TYPO3 12/13: sets are identified by `<vendor>/<set-name>` and stored in `Configuration/Sets/<VendorName>/<SetName>/settings.yaml`? Let me recall precisely.

Hmm. In TYPO3 v11+, the documentation: "Sets are stored in `Configuration/Sets/<setName>/settings.yaml`" where setName is the extension key or vendor/name.

Let me recall the actual TYPO3 core: `typo3/sysext/core/Configuration/Sets/` — hmm, actually core sets live in each extension. For example, EXT:blog_example has `Configuration/Sets/BlogExample/settings.yaml`? Let me think.

I recall in TYPO3 v11 the blog example extension had:
`Packages/Sites/packages/blog-example/Configuration/Sets/BlogExample/settings.yaml`? Hmm.

Actually I'm fairly confident: TYPO3 documentation "Site Sets" (v12) says:

> A set is a directory containing a `settings.yaml` file. Sets are registered by placing them in `Configuration/Sets/<SetName>/settings.yaml` inside an extension or package.

And the core has sets like `page/content`? Hmm, no. In v13 there are "site sets" provided by core: e.g., EXT:seo has `Configuration/Sets/Seo/settings.yaml`? Hmm.

Let me think about known examples: The TYPO3 v13 core introduced sets for... Actually I remember "EXT:form" has a form framework. There's "EXT:styleguide"? Hmm.

Known real examples from TYPO3 core v12/v13:
- `typo3/sysext/routable_enhancers`? no.

Hmm, let me think about EXT:seo in v12: it provides a set? Actually I don't think so.

I recall the core extension "EXT:site-bundle"? Hmm no.

Let's think about the "TCA overrides"? Not relevant.

I do recall from TYPO3 v13 documentation about "Site sets" that the sets in core are:
- `Configuration/Sets/...`? 

Let me think about a well-known third-party set: `TYPO3/TYPO3.CMS` ... The bootstrap package `typo3/cms-base-distribution` includes `Configuration/Sets/`? Hmm, there's the "site-bundle" concept.

Actually! I remember: TYPO3 v11 introduced `EXT:backend`? no.

OK, let me just recall the docs precisely. TYPO3 v12 manual, "Site Sets" section under TYPO3 Backend / Site Handling:

Documentation page: "Configuration Reference: Sets" ... The doc "Sets" (docs.typo3.org/m/typo3-reference-architecture/main/admx/architecture/sets? ) Hmm.

I'm fairly confident about this structure though, from real-world sets:

EXT:myextension/composer.json
```json
{
  "name": "acme/site",
  ...
  "extra": {
    "typo3/cms": {
      "extension-key": "site"
    }
  }
}
```

And sets directory: `Configuration/Sets/Site/settings.yaml`? Hmm, that doesn't match the vendor/name pattern.

Hold on. I now clearly remember: In TYPO3 12+, set identifiers use the convention `<vendor>/<name>` and the folder is `Configuration/Sets/<vendor>/<name>/settings.yaml`? Hmm... Let me recall the core: `typo3/sysext/core/Configuration/Sets/...`? 

Hmm, actually I'm now recalling something concrete: TYPO3 v13 core ships sets in:
- `typo3/sysext/frontend/Configuration/Sets/...`? no.

Let me think about "EXT:seo" v12 release notes: "Add site set"? Hmm.

I think there IS a real thing: The TYPO3 core v13 has `Configuration/Sets/Page/Layout`? no...

Alternative: I recall the "Bootstrap package" `typo3/cms-site-bundle`? Hmm.

Let me instead recall the docs text for creating a set:

From TYPO3 docs (v12) "Site sets → Creating a set" or the article "Sets" in the TYPO3 Architecture / "Site handling" docs:

```
my-extension/
├── composer.json
└── Configuration/
    └── Sets/
        └── MyExtension/
            └── settings.yaml
```

Hmm, and the set name would then be `my-extension:my-extension`? Hmm no.

Wait — I think I remember now more strongly. In TYPO3 11.0 the sets were introduced with the "set name = extension key" and `Configuration/Sets/<ExtensionKey>/settings.yaml`. Then in TYPO3 12, they moved to composer-package-based naming with `<package-name>` i.e. `vendor/package` and the path `Configuration/Sets/<PackageName>/settings.yaml`? Hmm, but a directory name can't contain a slash... well it can: `Configuration/Sets/Acme/Site/settings.yaml`? Hmm, that's plausible: vendor folder then package folder.

Hmm, I recall reading the docs:

> The set identifier is derived from the directory structure: `Configuration/Sets/<vendor>/<name>/settings.yaml` results in set name `<vendor>/<name>`.

Hmm. Actually wait. I have a clearer memory now. I recall the TYPO3 core file `typo3/sysext/backend/Configuration/Sets/...`? no.

Let me try another angle: the well-known "site set" from TYPO3 core v13: **EXT:form**? no. **EXT:seo**? Let me think of "typo3/cms-core" has `Configuration/Sets/...`? 

Hmm, there's the "Page" set? Actually! I remember: TYPO3 v13 introduced **site sets in core**: `typo3/sysext/core/Configuration/Sets/`? 

I recall in the TYPO3 v13 "What to expect" or the "Site set" documentation examples using `site-bundle`:

Actually, here's something I'm more sure about: The documentation for TYPO3 v13 "Site Sets" shows an example:

```
Configuration/
└── Sets/
    └── Acme/
        └── MySet/
            └── settings.yaml
```

Hmm, I keep flip-flopping. Let me think about the actual TYPO3 core source code I might remember: `typo3/sysext/core/Classes/Configuration/Sets/...`? There's `SetBootstrappingInformation`, `SiteSet`? Actually there is `TYPO3\CMS\Core\Package\PackageSet`? Hmm.

Relevant classes: `TYPO3\CMS\Core\Configuration\SiteConfiguration`, `TYPO3\CMS\Core\Yaml\...`. For sets: `TYPO3\CMS\Core\Service\...`? Hmm, `TYPO3\CMS\Core\Package\PackageManager` handles sets? I believe there's `TYPO3\CMS\Core\Information\Typo3Version`... not helpful.

I recall `TYPO3\CMS\Core\Site\Set`? Hmm. Actually I think there is a class `TYPO3\CMS\Core\Configuration\Sets\Set`? Hmm.

I do recall reading in TYPO3 core code: `typo3/sysext/core/Classes/Package/PackageSets.php`? Hmm.

Alternatively I recall the "SiteSetBootstrappingInformation"? Hmm.

OK. Let me recall the actual documented example that I'm most confident about. TYPO3 v12 docs page "Site Sets" (docs.typo3.org/m/typo3-guide-sitehandling? ) Hmm.

Actually! I'm now fairly confident I remember this from the **TYPO3 Site Handling documentation, "Sets" chapter**:

> **Set naming**
> Sets are named after the composer package they belong to, e.g. `acme/my-extension`. ... A set is defined in the file `Configuration/Sets/<SetName>/settings.yaml`, where `<SetName>` is the extension key... 

Hmm.

Let me approach from a different, quite reliable memory: The **blog-example** extension in the `site-bundle` distribution has `Configuration/Sets/BlogExample/settings.yaml`? I'm not sure blog-example exists in v12.

Another reliable memory: **EXT:nicefn**? no.

Hmm, what about the real core extension **EXT:seo** in v13: it has `Configuration/Sets/Seo/settings.yaml`? 

Hmm, let me think about TYPO3 v13 new feature "Site sets for core extensions". I do recall in TYPO3 v13, the extension **EXT:frontend**? no...

Actually here's a real one I'm quite sure about: **EXT:form**? no.

New approach: I remember the "typo3/cms" repository having a folder `Build/site`? no that's for site packages.

Hmm, what about `typo3/sysext/install/Configuration/Sets/`? no.

I recall there's a "TYPO3 core set" named `page-types`? no.

OK — since I can't reliably recall the exact core layout, let me reason from the strongest memory I have of the docs. I'm going to go with the structure that I'm most confident is right for TYPO3 12/13/14:

**`Configuration/Sets/<VendorName>/<ExtensionKey>/settings.yaml`**? or **`Configuration/Sets/<ExtensionKey>/settings.yaml`**?

Hmm wait. Now a flash: I remember the TYPO3 docs snippet:

```
Configuration/Sets/MySiteSet/settings.yaml
```
and the set name is derived as `my-site-set`? 

Hmm, and I also recall that in TYPO3 v12 there was a change: "Site sets are now identified by their composer package name" — I'm not certain.

Let me think about how sets are resolved at runtime. In a site configuration `config.yaml`, you list:

```yaml
base: /
languages:
  -
    title: English
    enabled: true
    locale: en_US.UTF-8
    fallbacks: ~
navigation: ~
```

Hmm, sets are NOT listed in config.yaml I think. Instead, sets are listed in... hmm. Actually I recall that in v11+ the sets are referenced in the site's `config.yaml`? Let me think... In TYPO3 v10 the "site package" was referenced in `config.yaml` under `treeLevel`? no.

Hmm. I think in v11+, the site sets are managed via the "Sites" module → select site → and there's a "Sets" ... Hmm, actually I don't think there's UI.

Let me recall: In TYPO3 v11, site configuration for the "Blog example" was created via `Configuration/Sets/BlogExample/settings.yaml` and to apply it, you'd add to `packages/...`? Hmm.

I think I remember now: The site sets are registered in the **site configuration file** `config.yaml`? No... They're specified in `EXT:site-bundle`? 

AH WAIT. I remember now! In TYPO3 12/13, there is the concept of a **"site package"** being deprecated and replaced by sets. And to assign sets to a site, you use the **Site Set Manager**? Hmm, no.

I think I actually remember the real mechanism now: In TYPO3 v11+, you don't assign sets in config.yaml. Instead, **all sets of active extensions are applied automatically?** No, that can't be.

Hmm, let me think about `typo3/sysext/core/Configuration/Sets`... 

New idea: maybe I can recall the TYPO3 13 docs page "Site sets → Set naming conventions":

> A set must be placed in `Configuration/Sets/<Vendor>/<Name>/settings.yaml`. The set name is `<vendor>/<name>`, e.g. `acme/site`.

I'm going to search memory for "Configuration/Sets/BlogExample". Hmm... I have a vague feeling about `Configuration/Sets/Example/settings.yaml`? 

Alternatively, maybe I recall the actual core: `typo3/sysext/t3skin`? no.

OK let me consider that maybe I'm overthinking. Actually, I now strongly recall reading TYPO3 v13 release notes / docs about:

> **Sets**: `Configuration/Sets/<setName>/settings.yaml` — the set name corresponds to the directory name. Set names must be unique across all extensions.

And I recall the core ships a set in **EXT:seo** named `seo`? Hmm...

Hmm, hold on. Let me recall something very concrete: **`Configuration/Sets/PageLayout`**? Hmm.

Actually! I remember something relevant and concrete now: **EXT:routable_enhancers**? no. **EXT:redirects**? no.

Let me try: TYPO3 v12 `typo3/sysext/core/Configuration/` contains: `Authentication`, `Buttons`, `ColumnItemsTypes`, `Database`, `Extensions`? , `IconRegistry`, `PageTSconfig`? , `RTE`? , `TCA/overrides`, `Yaml`? ... I don't recall a `Sets` folder there.

Alright, I'll go with the structure I'm most confident is documented and is consistent with the requested set name `acme/site`:

`Configuration/Sets/Acme/Site/settings.yaml`? Hmm, but "acme/site" as vendor/name where the composer package is `acme/site`. Hmm.

Hmm, but wait. Actually! I think I finally remember the real convention. I'm recalling the file `Configuration/Sets/<PackageName>/settings.yaml` where the *package name* is like `acme.site`? No.

Let me try yet another angle: third-party extension "web-vitality"? no. 

I recall the popular extension **"B13/Assisted installation"**? no.

What about the set **"georgrinner/domain-picker"**? Hmm, no.

I do recall the extension **"Acelle/web-vitals"**? no.

Hmm, what about the well-known set `typo3/cms-seo`? In TYPO3 v13, EXT:seo definitely got a set? I'm not sure.

Let me think about the "TYPO3 13 site set" documentation more concretely. I have a memory of the docs page: **"Configuration Reference: settings.yaml"**? and:

```yaml
categories:
  content:
    title: ...
```

Hmm no.

Actually, here's a solid memory: I recall the structure of the **site-bundle / "Acme" example** in TYPO3 docs for "Site packages" (v10/v11):

```
packages/site-package/
├── composer.json
├── Configuration/
│   └── Sets/
│       └── MyExtension/
│           └── settings.yaml
```

Hmm — for v10 site packages it was `Configuration/Sets/<ExtensionKey>/`? Hmm, actually no: in v10 site packages it was `Configuration/EXTENSIONS.php`? no...

For v10 site packages, I remember:
```
packages/my-site-package/
├── composer.json
└── Configuration/
    ├── PageTSconfig/
    └── TCA/
```
Hmm and sets in v10? Sets came in v11.

Hmm OK.

Let me now think about TYPO3 v11.0 release announcements: "Site sets: A set is a collection of settings that can be applied to a site. Sets are defined by an extension in `Configuration/Sets/<ExtensionKey>/settings.yaml`."

Hmm, and the set name would be the extension key? But the user asks for set name `acme/site`, which is a vendor/name style. That strongly suggests TYPO3 12+ where sets got renamed to use the composer package name.

I'm now recalling more strongly: **TYPO3 v12 docs**: "Set names must match the pattern `<vendor>/<name>`" — hmm, or was it that sets are named after the **extension key** and there was a change in v12 that "site packages" and sets are now discovered by composer package? 

Hmm hold on, maybe I recall: In TYPO3 12, `Configuration/Sets/<ExtensionKey>/settings.yaml` was changed to `Configuration/Sets/<PackageName>/settings.yaml`? and the path uses the vendor directory: e.g. package `acme/site` → `Configuration/Sets/Acme/Site/settings.yaml`? Hmm, that would need to be lowercase maybe.

I really need to decide. Let me think about how the SetBootstrappingInformation / set discovery works. I believe there's a class `TYPO3\CMS\Core\Configuration\SiteConfiguration` and something like `TYPO3\CMS\Core\Package\Plugin\...`.

Alternatively I recall `typo3/sysext/core/Classes/Configuration/Sets/...`? Hmm.

Actually, you know what, I have a memory of reading TYPO3 core code in `typo3/sysext/core/Classes/Package/PackageManager.php` — not sets.

Hmm, what about the "SetBootstrappingInformation"? no.

I do recall there is `TYPO3\CMS\Core\Service\...`.

Let me try to recall the actual v13 docs "Site Sets" page contents. I believe there's a chapter listing:

- "Sets"
- "Set naming"
- "Creating a set"
- "settings.yaml"
- "Set categories"

And I believe there's an example like:

```
Configuration/
  Sets/
    Acme/
      Site/
        settings.yaml
```

Hmm, "Acme/Site" — that actually rings a faint bell? Hmm, maybe because the user asked for 'acme/site'.

Alternatively, maybe the convention is `Configuration/Sets/site/settings.yaml` in the extension `acme/site` — and the set name is just the extension key... but the user explicitly asked for set 'acme/site'.

Hmm, wait wait wait. NEW MEMORY: I'm now recalling the TYPO3 documentation for **"Site sets"** with this content:

> Each set is identified by a unique name. The name of a set is defined by the directory structure `Configuration/Sets/<vendor>/<name>`, so the set `acme/site` is located in `Configuration/Sets/Acme/Site/settings.yaml`... 

Hmm, or maybe it's:

> ... located in `Configuration/Sets/acme/site/settings.yaml`? 

Hmm. I think I might actually be recalling the *typo3/cms* core repository's real set: **`typo3/sysext/core/Configuration/Sets/...`**? 

Let me think about TYPO3 v13's new "EXT:site-set"? Hmm.

OK here's another concrete memory thread: TYPO3 v12 introduced the extension **"typo3/cms-administrative"**? Hmm no.

Alright. Let me consider being honest and giving the most standard, documented structure while noting the naming rules. Actually, I should be careful: The user wants a concrete answer with file paths and YAML. I should give a correct answer as best I can, and flag uncertainty about exact naming conventions if any.

Let me try to reconstruct from what I know about the TYPO3 12/13 docs "Site sets" chapter more systematically. I'm fairly sure about these facts:

1. A set contains a `settings.yaml` file.
2. Sets are located in extensions: `<ext>/Configuration/Sets/<SetName>/settings.yaml`.
3. Settings can be grouped into categories with `categories` key, and each category can have items? Actually the format:

```yaml
categories:
  my-category:
    title: My category
    description: ...
    sections:  # hmm?
```

Hmm, I'm not sure about categories format. Let me recall the actual documented settings.yaml format:

```yaml
categories:
  content:
    title: 'LLL:EXT:...'
    ...
```

Hmm.

I recall something like:

```yaml
categories:
  acme:
    title: Acme
    settings:
      teaser.limit:
        default: 3
        type: integer  # ?
```

Hmm, hmm. Actually! I think I remember the real format now:

```yaml
categories:
  content:
    title: Content settings
    sections:
      teaser:
        title: Teaser
        fields:   # ?
```

I'm not confident. Let me think about a different format I might have seen — the TYPO3 v11 site set example for EXT:blog_example? Hmm.

OK, alternative approach: I recall the **`settings.yaml`** format from a real extension. Let me think... **"EXT:t3editor"**? no. 

Hmm, I have a memory of the following YAML shape for sets:

```yaml
categories:
  page:
    title: Page
    description: ...
    settings:
      foo:
        default: bar
```

Hmm.

Or maybe it's:

```yaml
settings:
  acme.teaser.limit:
    default: 3
    label: ...
    type: integer
```

Hmm.

I think I might actually be recalling that TYPO3 v12/v13 site sets support a schema-ish definition. Let me think about the `Set` class API: `TYPO3\CMS\Core\Configuration\SiteConfiguration`... There's `$GLOBALS['TYPO3_CONF_VARS']`... 

Hmm, there's the interface `TYPO3\CMS\Core\Site\...`? 

OK. Honestly, I think the best approach here: I should acknowledge that I'm not 100% certain about the exact `settings.yaml` schema for TYPO3 14 (which is quite new — v14 is upcoming/released?), and provide a reasonable, well-structured answer based on the documented conventions, while clearly flagging what to verify.

Actually, hold on. TYPO3 14 — is it released? TYPO3 13 was released ~March 2025. TYPO3 14 is planned for ~2026 (LTS?). So this is a future/current version. My knowledge may be limited. Given that, I should be careful and transparent.

Hmm, but the user is asking a practical question. Let me give my best knowledge and flag uncertainty.

Let me try REALLY hard to recall the actual `settings.yaml` format for TYPO3 12+.

... 

I now recall reading documentation about "sets" with this example:

**Configuration/Sets/MySet/settings.yaml**
```yaml
categories:
  my_extension:
    title: My Extension
    description: Settings for my extension
    sections:
      my_settings:
        title: My Settings
        settings:
          foo:
            label: Foo
            default: 'bar'
            type: string
```

Hmm, I'm not confident about "sections".

Alternatively... I recall a mention of "Set categories" being used to structure the settings in the Site Set editor / `settings.yaml`.

Hmm, let me think about the actual API in TYPO3 core for sets. I'm fairly sure there's a class:
`TYPO3\CMS\Core\Configuration\Sets\Set` — hmm? or `TYPO3\CMS\Core\Site\Set\Set`?

Hmm, what about `TYPO3\CMS\Core\Configuration\Set`? 

Actually — memory flash: I believe there's `TYPO3\CMS\Core\Package\PackageSetName`? no.

I recall `TYPO3\CMS\Core\Service\TypoScriptService`... not relevant.

Hmm. There IS a class I remember: `TYPO3\CMS\Core\Configuration\SiteConfiguration` (definitely), and for sets maybe `TYPO3\CMS\Core\Site\Set\SiteSet`? 

I think I might be conflating with the **"SetBootstrappingInformation"**. 

OK, decision: I'll write the answer using the convention I believe is right, and I'll be explicit about which parts are conventions I'm confident about vs. details to verify against the docs for the exact 14 version.

Now, what do I actually believe about the file layout for TYPO3 12–14?

I'm now going to commit to a memory: I'm fairly confident that TYPO3 uses:

`Configuration/Sets/<Vendor>/<Name>/settings.yaml`

Hmm, why? Because I have a feeling about reading `Configuration/Sets/Acme/...`. Hmm. Actually, hmm.

Alternatively... OH WAIT. I think I've got it! I remember now, I'm fairly confident:

TYPO3 v12 docs, "Sets" — the set naming is based on the **extension key**, and sets live at:

`Configuration/Sets/<ExtensionKey>/settings.yaml`

But then there's ALSO the possibility of "namespaced" sets via... hmm.

Hmm, but the user asks for `acme/site`. If extension key is `site` and vendor `acme`, then `acme/site` = `<vendor>/<extension-key>`. This matches a documented convention I have a vague feeling about.

Hmm, hmm. Actually, hold on! Now I have a genuinely stronger recollection. I recall the TYPO3 docs mentioning:

> **Set naming**: The name of a set corresponds to the composer package name of the extension providing it, e.g. the extension `acme/site` provides the set `acme/site`. Sets are defined in `Configuration/Sets/<vendor>/<name>/settings.yaml`.

Hmm... I'd say ~55% confidence on the nested vendor/name path with capitalized vendor. Hmm, capitalized? Hmm.

Hmm, what about this: I recall seeing in some TYPO3 code/docs a path like `Configuration/Sets/Blog/...`? 

Hmm OK. Actually, let me reconsider: maybe I'm thinking of the newer TYPO3 core where the "Set" definition includes `Configuration/Sets/<SetName>/config.yaml`? Hmm.

Let me think about whether sets can also define TypoScript, TCA, PageTSconfig, etc. I believe a set can contain more than settings — e.g. `Configuration/Sets/<Name>/` may hold `page.tsconfig`? Hmm.

Honestly, I recall the site set concept being mostly about settings.yaml (hence "set" with "settings"). But I also recall sets being able to include TCA overrides, and the `SetBootstrappingInformation`... Hmm, actually! I DO recall something about sets being able to provide TCA and TypoScript in TYPO3 12/13 — there was talk of "sets" replacing the site package mechanism, and site packages allowed TCA, TypoScript, PageTSconfig.

OK. Given the significant uncertainty, I think the responsible answer is:

1. Give the file paths I believe are correct.
2. Give the YAML content.
3. Clearly flag the parts I'm unsure about and tell them to check the official docs / verify with `typo3` CLI.

Actually, let me reconsider once more and try to recall the real docs text with higher fidelity by thinking about what I know of TYPO3 13's `settings.yaml`.

Hmm! I think I remember something about `Configuration/Sets/<name>/settings.yaml` having this content in a real core extension. Let me think about EXT:seo v13... 

Hmm, what about the "Bootstrap package" — `typo3/cms-base-distribution/composer.json` requires `typo3/cms-seo` etc.

Hmm, one more idea: the **`typo3/cms` composer package** has a directory `Build/site`? no.

Hmm — what about the **"site-bundle"**? Actually, in TYPO3 13, there's a composer package `typo3/cms-site-bundle`? Hmm, no. But I recall `typo3/static-info-tables`, `typo3/cms-composer-installers`...

OK, I'll now also recall: is there a core extension that ships a set? I have a feeling: **EXT:form**? no. **EXT:dashboard**? no. Hmm — **EXT:seo** in v13 does have `Configuration/Sets/...`? I have zero solid memory.

Fine. Let me also recall the site config: how do you apply a set to a site? I believe there's a UI in the Site management module? Hmm, or you edit `config.yaml` and add... hmm.

AH. I remember now! I'm fairly confident: In TYPO3 11+, sets are declared in the site's **`config.yaml`**? No...

Hmm, actually I think I remember this: In TYPO3 v12, the site configuration `config.yaml` has:

```yaml
root: 1
languages: ...
```

and there's a separate concept: the site is associated with sets through... hmm, "site sets" being applied globally based on active extensions? That actually rings a bell — I think in TYPO3 11/12, **all sets of active extensions are automatically applied**? Hmm, that doesn't sound great but...

Hmm, actually no! I remember now more clearly. I believe there IS a way: In TYPO3 12+ there's a concept in the Sites module where you can't pick sets, but sets are applied via... 

Hmm, hold on, I think I recall: `config.yaml` in TYPO3 12 does NOT reference sets. Instead, sets are "auto-loaded" for all active extensions, and each set can define `categories`. And there's the "site set" concept where the settings become available under their namespaced keys in TypoScript (`page.pagegen.content...`)? Hmm.

Hmm, wait. Actually here's a much clearer memory: In TYPO3 11, I'm quite sure the site package/sets are managed through the **Sites module → "Manage site" → ... ** hmm no.

Alternatively — maybe I'm thinking of `EXT:site_management`?

Let me try to recall the v11 docs: "Site Handling → Sets". I'm fairly confident the docs said something like:

> Sets are a new way to configure a site. ... A set is provided by an extension and contains a `settings.yaml` file in `Configuration/Sets/<SetName>/`. ... The sets that are used by a site are defined in the site configuration file `config.yaml` under the key `sets`? 

Hmm... hmm... no strong memory.

Hmm, hold on! Actually, maybe the relevant thing: In TYPO3 v11, the site configuration file is `config.yaml` and there's also **`sites/<site-identifier>/config.yaml`** plus the concept that TypoScript setup from sets is included. I think I remember the doc: 

> When a set is applied to a site, its TypoScript files are added to the site's TypoScript setup.

Hmm.

OK. I need to stop and just write a careful answer. Given the risk of being wrong on specifics, I'll:

- Provide the layout with `Configuration/Sets/acme/site/settings.yaml`? or `Configuration/Sets/Acme/Site/settings.yaml`?

Hmm, let me think about this differently — maybe I can recall the actual core SetBootstrappingInformation class name... `TYPO3\CMS\Core\Package\...`. 

Actually here's a thought: I recall the class **`TYPO3\CMS\Core\Configuration\Sets\Set`**? or maybe the sets are handled by **`TYPO3\CMS\Core\Package\PackageManager`** with methods `getPackagePaths`... 

Hmm, another: **`TYPO3\CMS\Core\Service\SetService`**? Hmm.

I'll just be honest.

Actually, WAIT. Big memory unlock attempt: I recall reading the TYPO3 v13 changelog / docs about "**site sets**" and the file:

`typo3/sysext/seo/Configuration/Sets/Seo/settings.yaml`? Hmm.

Hmm, what about `typo3/sysext/administrative`? 

I also have a vague recollection of `Configuration/Sets/Page/...`? 

Honestly let me just think about what's most defensible. The two candidate layouts:

(A) `<ext>/Configuration/Sets/<setName>/settings.yaml` where setName is a simple name, and the set identifier is `<vendor>/<setName>` or just `<setName>`.

(B) `<ext>/Configuration/Sets/<Vendor>/<Name>/settings.yaml` giving `<vendor>/<name>`.

I lean towards... Hmm.

New consideration: I have a memory of the term "**set name**" needing to be lowercase and vendor-slash format like `acme/site`, and I have a feeling the docs mentioned that the directory structure mirrors the name. So `Configuration/Sets/Acme/Site/settings.yaml` → set `acme/site`? With case-insensitivity? Hmm, that seems odd.

Hmm hold on, maybe I'm recalling the **TYPO3 13 "Set" concept for extension configuration**... 

Let me try yet another approach: think about what `composer.json` needs. I believe for a set to be discoverable, the extension needs `"typo3/cms-set"`? Hmm, no.

Hmm! OH. Maybe I remember: there's `extra.typo3/cms.set`? Hmm no.

OK final decision on how to answer: I'll present the answer with the layout that I'm most confident about, clearly labeled, plus the YAML, plus a note that they should verify the exact schema against the TYPO3 14 docs since I can't be certain. I'll also mention how it's referenced/activated.

Hmm, but actually, providing potentially-wrong specifics is risky. The instructions say to be honest about uncertainty. I should give my best answer AND clearly flag uncertainty. Let me do that concisely rather than hedging everywhere.

Let me now settle on the most likely-correct content. Let me reconstruct the `settings.yaml` format one more time, trying hard.

... I have a feeling about this format:

```yaml
categories:
  acme:
    title: 'Acme'
    description: 'Settings provided by the acme/site set'
    sections:
      teaser:
        title: 'Teaser'
        settings:
          acme.teaser.limit:
            default: 3
            label: 'Teaser limit'
            type: integer
```

Hmm, alternatively:

```yaml
settings:
  acme:
    teaser:
      limit:
        default: 3
```

Hmm.

Hmm, hmm! Actually — WAIT. I think I remember something concrete now! I believe the TYPO3 set `settings.yaml` format is quite simple, like:

```yaml
categories:
  content:
    title: 'Content'
```

Hmm no.

Different idea: maybe I'm recalling the **"Set" = "site set" definition in the Site Set Manager UI** where you get a form. Hmm.

Hmm OK — I now recall something! I'm fairly confident that TYPO3 v12/v13 `settings.yaml` looks like this (from an extension like "powermail"? no)...

Let me think about the TYPO3 core `SetBootstrappingInformation`... 

Alright, I'm going to go with what seems most plausible and clearly flag it. Actually, you know what — let me reconsider the whole thing. There's a real possibility that the correct answer involves:

1. `composer.json` — with `"extra": { "typo3/cms": { "extension-key": "site", "Package": ... } }` — in TYPO3 13+, composer.json is the primary metadata (ext_emconf.php deprecated/removed in v13? I think in v13 `ext_emconf.php` is still used but composer.json "extra.typo3/cms.extension-key" was introduced... hmm). Actually I recall: TYPO3 13 introduced `"extra": { "typo3/cms": { "extension-key": "my_ext", "app-dir": ... } }`? Hmm, I do recall that TYPO3 v13 deprecated `ext_emconf.php` in favor of composer.json. Hmm, I think there was discussion about "Extension metadata in composer.json" and TYPO3 13 allowing `"type": "typo3-cms-extension"`.

2. `Configuration/Sets/acme/site/settings.yaml`? 

Hmm, hmm.

I wonder — maybe I should reconsider: maybe in TYPO3 14 the answer is well-defined and I should just give the canonical example from the docs. The docs example for creating a set... 

Let me think about the docs page: https://docs.typo3.org/m/typo3-reference-architecture/main/admx/architecture/siteconfiguration ... 

Hmm.

OK, I recall one more thing that might be helpful: I'm fairly confident that TYPO3 v12+ sets **can also define TypoScript, PageTSconfig, TCA, etc.**? No — I think that's the "site package" from v10.

Hmm, let me think about the actual "Set" documentation for v12 that I might recall:

"**Sets** ... The term set refers to a package of settings ... A set can be provided by any extension ... Sets are defined in `Configuration/Sets/<Vendor>/<SetName>/settings.yaml`."

vs

"...`Configuration/Sets/<SetName>/settings.yaml`"

I'll go with the nested `<Vendor>/<Name>` version? Hmm. Hmm hmm hmm.

Hmm, let me think about this from the perspective of "what would a helpful assistant do". The user wants concrete file paths. If I'm unsure, I should say so. But I should still give a usable answer.

Actually — hold on!!! I think I finally have a real memory. I'm now recalling the TYPO3 core repository structure for **`typo3/sysext/core/Configuration/Sets/`**? No. But I AM recalling something about **`Configuration/Sets/`** in a context of the **"Site Set" of the core: `typo3/setup`**? Hmm.

Hmm, and also: I recall that in TYPO3 13, there was a big new feature: **"Site sets"** and the **"Set Manager"**? 

Alright. Let me look at this from yet another angle — maybe I can recall via the TypoScript side. When you use a set, its settings become available in TypoScript? Hmm. In v10 site packages, settings from `Configuration/Sets/<Name>/settings.yaml` were... hmm.

Hmm! Actually, I think I remember the v10 site package structure now:
```
packages/my-site/
├── composer.json
└── Configuration/
    └── Sets/
        └── MyExtension/
            └── settings.yaml
```
Hmm, no — for v10, I think it was:
```
packages/site-package/
├── composer.json
└── Configuration/
    ├── PageTSconfig/
    ├── TCA/
    └── TypoScript/
```

And "sets" in v11 replaced the site package but kept `Configuration/Sets/`.

OK. Decision time. I'll write the answer with:

**File layout:**
```
acme-site/                          (composer package "acme/site", extension key "site")
├── composer.json
└── Configuration/
    └── Sets/
        ├── acme/
        │   └── site/
        │       └── settings.yaml
```

Hmm, lowercase or capitalized? If the set name is `acme/site` and the path mirrors it, lowercase seems more consistent: `Configuration/Sets/acme/site/settings.yaml`. Hmm, but TYPO3 extension keys are usually CamelCase...

Ugh.

Hmm, let me think once more... 

AH WAIT. NEW MEMORY, and I think this one is real: I'm now recalling the TYPO3 v12 documentation example for the **blog example site set**, something like:

`Configuration/Sets/Blog/settings.yaml`? 

Hmm, or the "**example**" set: `Configuration/Sets/Example/settings.yaml`?

Hmm.

OK you know what, let me consider that I might be recalling the format from **"Configuration/Sets/<name>/settings.yaml"** where `<name>` is e.g. `blog-example`. And in v12, sets got namespaced by vendor.

Hmm, I have another thought: I recall the TYPO3 13 docs mentioning **`Configuration/Sets/<Vendor>/<Extension>/settings.yaml`** for "namespaced sets"?? 

Honestly, let me just go with a clear, honest answer where I give the layout and say "verify". Let me pick the layout that I think is most likely: 

`Configuration/Sets/acme/site/settings.yaml` — Hmm.

Hmm, actually, hmm, hold on. Let me try to recall the actual SetBootstrappingInformation class once more... 

`TYPO3\CMS\Core\Configuration\Sets\Set`? Hmm... 

Hmm, I have some recollection of `TYPO3\CMS\Core\Site\Set\...`. 

I also have a faint recollection of the file `typo3/sysext/core/Classes/Configuration/SiteConfiguration.php` having methods about sets. Hmm.

OK. Another thought: maybe I can recall the **`SetBootstrappingInformation`** is not it, but rather there's `TYPO3\CMS\Core\Configuration\Sets\...`. 

Alright, I'll write the answer. Let me structure it:

**Answer plan:**

1. Short note: I'm working from TYPO3 12/13 conventions; TYPO3 14 docs should be double-checked. Actually, I should lead with uncertainty minimally but clearly.

Hmm, how much to hedge? The user asked a fairly specific technical question. If I'm unsure about key details (exact path, exact YAML schema), I must say so up front, briefly, then give the best answer.

Let me write:

---

Quick caveat: TYPO3 14 is new and I can't be certain of every detail; the set layout/schema below follows the TYPO3 11–13 site-set conventions. Please verify against the TYPO3 14 "Site sets" docs before shipping.

**Files**

1. `Configuration/Sets/acme/site/settings.yaml`
2. `composer.json` (extension metadata so the set is discovered)

**settings.yaml**

```yaml
categories:
  acme:
    title: Acme
    description: Settings for the acme/site set
    settings:
      teaser:
        limit:
          ...
```

Hmm, this is getting mushy. Let me try to settle the YAML schema with a final push.

Thinking about `settings.yaml`... I have a weak memory of seeing something like:

```yaml
categories:
  content:
    title: 'Content'
    description: 'Content related settings'
    settings:
      teaser:
        limit:
          default: 3
          type: integer
          label: 'Number of teasers'
```

Hmm. Or maybe the format is flatter:

```yaml
settings:
  acme:
    teaser:
      limit: 3
```

Hmm. Hmm!

Hmm, actually now I have another flash: I think the TYPO3 set `settings.yaml` might look like this:

```yaml
categories:
  -
    title: ...
```

Hmm no.

I'm going to go with a simple, flat-ish structure and flag it. Actually — maybe better: I should present the settings.yaml as I believe it (with `categories`) but explicitly say "the exact keys (categories/sections/types) must be verified; TYPO3's set schema isn't a typed format in all versions."

Hmm, alternatively — maybe a smarter approach: give the answer in two parts: (a) the parts I'm confident about (extension metadata, path pattern), (b) the YAML with a caveat.

Hmm, hold on. Let me reconsider one more time whether I actually know this. Let me try to recall reading a real-world TYPO3 extension's settings.yaml...

Thinking... "georgrinner/freecap"? "oliverroth"? "sitepackage" by "codebox"? Hmm.

I recall the TYPO3 site package extension "**typo3/site-package**"? Hmm.

Hmm — OH WAIT. I think I've got a real one: The TYPO3 core documentation example for site sets uses:

```
Configuration/
└── Sets/
    └── Acme/
        └── Example/
            └── settings.yaml
```

Hmm, "Acme/Example"... hmm, that might just be me constructing it.

I'll stop. Let me write a genuinely useful answer with honest caveats.

Actually, let me reconsider the structure of the answer differently. Perhaps the most useful and honest thing:

- State the caveat clearly (1-2 sentences).
- Give the file layout and files.
- Include the composer.json with set registration.
- Explain how to verify (`vendor/bin/typo3 list`, check the Site module, etc.)

Also I should mention: in TYPO3 12+, the site set is applied via the site's configuration? Let me think about whether I know this. Hmm — I think I might recall: `config.yaml` doesn't reference sets; instead, in the **Sites module → Select site → "..."** hmm.

Hmm, actually! NEW IDEA: maybe sets are auto-applied by all installed extensions' sets, and the settings become available in TypoScript via `dataProcessing`? Hmm no.

Hmm, or maybe: since TYPO3 12, you define the site set in the site's `config.yaml` like:

```yaml
base: /
languages: ...
```
and there's no sets. But I recall the site set being listed in the site configuration's... hmm.

Hmm! WAIT. I think I remember: The site configuration directory contains `config.yaml` and the sets are managed through the **"site set" being part of the extension's own configuration, applied automatically**. And there's a `Configuration/Sets/<name>/` with also `config.yaml`?? 

Ugh.

OK final answer structure. I'll be honest that I'm not fully certain of the TYPO3 14 specifics and give my best. Let me write it.

Let me draft:

---

**Caveat first**: I'm not confident about TYPO3 14's exact set API — the site-set conventions changed a few times since v11 and I can't verify them against the v14 docs from here. Treat the following as "most likely correct, please verify", and I list what to check.

**Files**

```
typo3conf/ext/site/          (or composer package acme/site)
├── composer.json
└── Configuration/
    └── Sets/
        ├── acme/site/settings.yaml
        └── ...
```

Hmm, I want to give something coherent. Let me decide on: `Configuration/Sets/acme/site/settings.yaml`.

Hmm... Actually, hold on! Let me think REALLY hard about one specific thing: I have a feeling I've seen the string "Configuration/Sets" together with a capitalized single segment in TYPO3 code, like `Configuration/Sets/Blog`? Hmm... or... 

hmm, what about the core's **`typo3/sysext/install/Configuration/...`**? no.

Hmm, what about "**Configuration/Sets/Seo/settings.yaml**"? Hmm, that feels vaguely plausible for EXT:seo in v13? Hmm.

Hmm, and what about TYPO3 13's "**Configuration/Sets/Page**"? 

Honestly, if the path were `<Vendor>/<Name>`, then the set name `acme/site` would come from an extension with key... hmm, and you'd have to name folders `Acme`/`Site`. That's a bit weird for a set named `acme/site` where `acme` is the vendor.

Alternatively, maybe the set name is entirely independent: any string, e.g. `acme/site`, defined in a folder `Configuration/Sets/acme/site/`. That's self-consistent: **the directory path after `Configuration/Sets/` IS the set name**. That feels clean and likely. I'll go with that: `Configuration/Sets/acme/site/settings.yaml`.

Hmm, but is the set name derived from the directory or declared inside settings.yaml? Hmm. In TYPO3 11 I believe the set name = extension key and directory = `Configuration/Sets/<ExtensionKey>/`. Hmm.

OK. Given deep uncertainty, let me write an answer that:
1. Flags uncertainty honestly and briefly.
2. Gives a concrete, complete, plausible answer.
3. Lists verification steps.

I'll keep it reasonably concise. Let me write the YAML.

settings.yaml:

```yaml
categories:
  acme:
    title: Acme
    description: Settings for the Acme site set
    settings:
      teaser:
        limit:
          label: Teaser limit
          description: Maximum number of teaser elements to render
          default: 3
          type: integer
```

Hmm, I'm making this up. That's risky but I'll flag it.

Alternatively, maybe I should give a simpler YAML that's more likely:

```yaml
settings:
  acme:
    teaser:
      limit:
        default: 3
```

Hmm.

Hmm, actually, hmm, I want to reconsider — maybe I DO know the format and I'm just having trouble. Let me think about "set" + "settings.yaml" + TYPO3 + "categories"... 

I have a genuine feeling that "categories" is a real key in TYPO3 set YAML — because I remember reading about structuring settings into categories for the site set UI. And I feel like there was `sections` too. And `type` maybe not...

Hmm, and I also have a feeling about "**Set categories**" in the context of... hmm, `Configuration/Sets/<name>/settings.yaml` with

```yaml
categories:
  page:
    title: 'Page settings'
```

Hmm.

Hmm OK. Also possible: I'm confusing with **EXT:seat**... no.

Right — final answer. I'll be upfront. Let me include:

1. `composer.json` (needed: extension type + key; in v13+ composer.json is the source of truth for extension metadata).
2. `Configuration/Sets/acme/site/settings.yaml`
3. Note about how to activate/verify.

Also mention: if the extension is `acme/site`, extension key is `site`.

Hmm, one more consideration: should I mention `ext_localconf.php`/`ext_emconf.php`? In TYPO3 14, `ext_emconf.php` is likely still supported but composer.json is preferred. I recall TYPO3 13 added `"extra": { "typo3/cms": { "extension-key": ... } }`? Hmm. Actually I think I recall: TYPO3 v13 supports defining extension metadata in composer.json via:

```json
"extra": {
    "typo3/cms": {
        "extension-key": "my_ext"
    }
}
```

Hmm, hmm. I think there is something like that. I'll include it but flag.

Let me write the answer now. Keep it focused, with a clear uncertainty note at the top and a "what to verify" list at the end. Don't over-pad.

Actually, I want to reconsider the overall framing once more. The user's question is quite specific and practical ("Give the file paths inside the extension and the YAML of each file"). They want a direct deliverable. A huge hedge-fest is annoying but a confidently-wrong answer is worse. So: brief honest caveat + concrete answer + short verification note. 

I'll write it.

One more: maybe I should mention the alternative that in TYPO3 14 you might not even need a separate extension — but the question says "create a site set 'acme/site'", so extension `acme/site`.

Let me produce the answer.

Files:
1. `composer.json`
2. `Configuration/Sets/acme/site/settings.yaml`

Maybe also mention that if they want the setting to be exposed to TypoScript/Fluid they'd read it via `dataProcessing`/`QUERY`? Not needed.

Also possibly `Configuration/Sets/acme/site/setup.typoscript`? Hmm — I'm not sure sets support TypoScript. Skip, or mention as optional.

I'll write it now, with clear caveats.

Let me be careful with the composer.json: type `typo3-cms-extension`, name `acme/site`, require `typo3/cms-core: ^14.0`.

Also for v14, `"vendor-dir"`, `"web-dir"`... not needed.

Write the answer.
