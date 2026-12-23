# Autotranslate in Desiderio

[The ferry that moved on paper](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/autotranslate/story/) and
[Wie die Fähre auf dem Papier umzog](https://webconsulting-typo3-lab.ddev.site/de/desiderio/extensions/autotranslate/story/)
are two languages of one TYPO3 page. The English original has UID 12320.
The [Autotranslate overview](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/autotranslate/)
links to the story under Styled extensions.

## Reproduce the offline example

```sh
ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --feature=autotranslate
ddev exec vendor/bin/typo3 sitepackage:seed-autotranslate --translate-de-local --dry-run
ddev exec vendor/bin/typo3 sitepackage:seed-autotranslate --translate-de-local
```

Omit the translation option to seed only the English source. The command
writes the live workspace. Production additionally requires `--allow-production`.
After adding the PHP classes, rebuild the dependency injection cache with
`ddev exec vendor/bin/typo3 cache:flush --group=di` if the command is missing.

The seed owns the English page and six elements marked `lab:autotranslate`
in their backend notes. Running it again refreshes changed English fields.
It stops on a conflicting UID, an occupied slug or an ambiguous record.
The four pictures must already exist and be indexed in FAL storage 1 under
`/desiderio-element-library/`. The filenames and English text are in
[autotranslate.yaml](../packages/site_package/Resources/Private/Data/Content/autotranslate.yaml).
Each image description lives on the element’s own `sys_file_reference.alternative`.
The original files and shared file metadata stay unchanged.

## How German is produced

The offline run used manually prepared [German passages and alt texts](../packages/site_package/Resources/Private/Data/Content/autotranslate.de.yaml).
[RiverStoryProvider](../packages/site_package/Classes/Translation/RiverStoryProvider.php)
implements the extension’s `TranslationProviderInterface`. It matches complete
English fields, accepts only EN to DE, and rejects unknown text. It selects
itself and disables translation caching for the duration of this CLI operation.
The previous settings are restored even on failure. No external translation
service or API key is needed.

[The command](../packages/site_package/Classes/Command/SeedAutotranslateCommand.php)
calls EXT:autotranslate 3.8’s `Translator::translateWithResult()` with the
source page UID and then each of the six owned element UIDs. It always passes
language 1 and create-only mode. The extension localizes the records and
their media references and stamps `autotranslate_last`. Both versions use
the same slug and have their own menu labels. The command never visits subpages or runs
the batch queue. It preserves existing German records, including editorial
corrections. Later source changes therefore need German editorial review.

### Using a configured provider

A separate `--translate-de` run uses the site’s configured provider, or
DeepL with a Desiderio or global Autotranslate key. Use this option only
when sending the story to that service is authorized. It can incur charges.
Check configuration with `--translate-de --dry-run` without contacting the
service. Choose this mode on a fresh copy if you want to compare providers.
Existing translations are kept in both modes. The two options are mutually
exclusive. The local lab run used the offline memory because no provider or
DeepL key was configured.

## Integration and checks

Autotranslate 3.8.0 [requires the old Composer name](https://packagist.org/packages/thieleundklose/autotranslate#v3.8.0).
The Lab requires [deepl/deepl-php 1.21.0](https://packagist.org/packages/deepl/deepl-php#v1.21.0)
and declares the former name `deeplcom/deepl-php` replaced at that exact version.
Both names resolve to the [same DeepL source revision](https://github.com/DeepL/deepl-php/tree/119bcdf81a20ba1d2dc0f91fe3b373cb21fe68d6),
archive, dependencies and autoload rules. Composer audits the installed SDK.
Remove the two root declarations together once Autotranslate uses the new name
directly. The bridge makes no claim about compatibility with DeepL 2.x.

- Install `thieleundklose/autotranslate` 3.8 and apply its TYPO3 schema.
  Keep `additionalReferenceTables` at `sys_file_reference`.
- In the Desiderio site configuration, append
  `- resource: 'EXT:site_package/Configuration/Autotranslate/Demo.yaml'`
  to the existing `imports` list. Set `deeplSourceLang: EN` on language 0
  and `deeplTargetLang: DE` on language 1. The imported field lists leave
  automatic target languages empty. The lab disables the extension’s
  automatic DataHandler hooks. The command also suspends them during writes.
- Keep `{"page": 12320, "owner": "sitepackage:seed-autotranslate (German through EXT:autotranslate only)"}` in
  the `skip` list of [Desiderio’s translation scope](../packages/site_package/Resources/Private/Data/Translations/desiderio/scope.json).
  This excludes this page from the lab’s separate translation-memory command.
- Follow the language switcher and check the four pictures, the alt text,
  the sample identifier **F17** and the closing question about “landing”.
  A second offline run should keep all seven German records and their
  four file references. The provider tests run with
  `ddev exec vendor/bin/phpunit packages/site_package/Tests/Unit/Translation/RiverStoryProviderTest.php`.
