# Composer patches

This directory contains temporary fixes applied by
`cweagans/composer-patches`. The authoritative declarations live in
`composer.json` under `extra.patches`; resolved checksums and patch depths live
in `patches.lock.json`.

Do not edit installed files under `vendor/`. Change the patch here, relock it,
and reinstall the affected dependency instead.

## Active patches

The six earlier fixes were checked on 2026-12-04 and again for the Powermail 14.3.0 update.
The lab supplies the Powermail Conditions event patch at the root. Composer ignores the duplicate
declaration from webcon-jev because its relative path only exists inside that extension.

| Package | Purpose |
| --- | --- |
| `webconsulting/docx-editor` (2.5.4) | Check TYPO3 file permissions and mount boundaries for non-admin editors. Fail closed if FAL permission checks are inactive. Listen for folder selections on the Save As modal, which lives outside the module frame. Verified on 2026-12-13 with a restricted workspace editor. |
| `in2code/powermail` (14.3.0) | A translated plugin accepts the translated form it names (`translated-plugin-form`, from our former fork). 14.3.0 still compares the submitted form uid with the plugin's form uids one to one (`FormController::formParamsDoNotMatch()`); without the patch every DE/ZH/HU submission of the contact form answers 200 and saves nothing (checked on a clean 14.3.0). Rebased onto 14.3.0: only the context of the `use` block moved. |
| `in2code/powermail_cond` (14.0.1) | Three behaviours from our former fork: the `EvaluateRuleEvent` rule-operator seam that webcon_jev's six operators (100–105) use, the `in2code/powermail-cond` site set with the `prerender` flag Desiderio's form template reads, and the frontend that waits for a pending condition request and dispatches `powermailcond:processed`. |
| `netresearch/nr-vault` (1.13.0) | Report a secret that is absent after a later successful delete as a warning, not as lost data (`inventory-lifecycle`). Upstream has not touched `InventoryConsistencyCheck.php` since 1.10.0; without the patch `vault:doctor` counts all six absent secrets of this lab as one critical finding, with it five are warnings and one stays critical. |
| `t3g/blog` (14.0.1) | Replace the 28 legacy extension, module, plugin, record, and action icons with theme-aware TYPO3 v14 SVGs (upstream: 0 of 28 icons use `currentColor`). |

The in2code patches were decided again on 2026-12-04 with the token, on
Powermail 14.3.0 and Conditions 14.0.1 (still in2code's newest Conditions
release). Decide them again with each new Early Access release.

## Removed patches

| Package | Removed | Why |
| --- | --- | --- |
| `in2code/powermail` adwords-constant | 2026-12-04 (Powermail 14.3.0) | 14.3.0 defines `plugin.tx_powermail.settings.marketing.enable` (default `false`) and the conversion settings in the Main set's `settings.definitions.yaml`, so the constant resolves with only the Main set loaded. Without the patch, the Create view of all five Jev forms (the lab's only plugins without a thank-you redirect) and the contact page in en/de/zh/hu carry 0 raw `{$plugin` and no Google Ads snippet. |
| `apache-solr-for-typo3/solr` backend styles (CSS only) | 2026-12-04 | EXT:solr 14.0.2 loads only one of the four patched stylesheets (`Css/Backend/indexingconfigurationselectorfield.css`, in the Re-Index task form), and the selectors it styles are no longer rendered by TYPO3 14's FormEngine. The Solr module (info, index queue) and the Re-Index task form render pixel-identical with and without the patch, in light and dark. |
| `netresearch/nr-vault` bounded-audit-range | 2026-11-20 | nr-vault 1.10.0 seeds a bounded verification from the nearest earlier row itself. |
| `typo3/cms-core` workspace move pointer | 14.3.8 | `PageRepository::versionOL()` has the guard and logs a warning when the live record is missing. |
| `supseven/inline-page-module` constructor | 4.0.3 | Passes the new `RecordIdentityRenderer` argument itself. |
| `patches/tests/netresearch-nr-vault-diagnostics-tests.patch` (reference, never applied) | 2026-12-04 | Documented the nr-vault 1.1.0 state and no longer applied to 1.13.0. |

## Forked dependencies

Two third-party extensions are installed from our own forks
(`github.com/dirnbauer/*`, mirrored to gitlab.webconsulting.at), because upstream
has no release that works on our TYPO3 14 line. We pull upstream changes in; we
never push, open pull requests or comment upstream.

| Package | Fork, constraint | Why (checked 2026-12-04) |
| --- | --- | --- |
| `studiomitte/friendlycaptcha` | `dirnbauer/friendlycaptcha-typo3`, `~2.3.0.4` | Upstream's last change is 2.3.0 (2026-06-22). It declares TYPO3 14.3, but its Powermail validator never resolves the Extbase lazy proxies Powermail 14 returns and reads the plugin FlexForm without a null guard. The fork is upstream 2.3.0 plus that fix. |
| `studiomitte/solr-numbered-pagination` | `dirnbauer/solr_numbered_pagination`, `^1.0.5` | Upstream tagged 1.0.5 for TYPO3 14 and EXT:solr 14 on 2026-08-28, but it still calls `getMaxPageNumbers()` on whatever pagination EXT:solr 14 hands to the event, and it has no `Resources/Private` at all: the lab's Search set reads its partials from `EXT:solr_numbered_pagination/Resources/Private/Partials/`, which only the fork has. The fork's tag is also named 1.0.5; Composer takes it from the fork because that repository is listed before Packagist. |

**Tags.** Fork releases are four-part tags, `<upstream line>.<our revision>`
(`2.3.0.4`), consumed with `~` so Composer can only pick our revisions
(`~2.3.0.4` = `>=2.3.0.4 <2.3.1`). A `+build` suffix does not work: Composer
drops it and then prefers an upstream tag without our fixes. Every clone's
`upstream` remote is fetched with `--no-tags`.

## Powermail

Powermail and Powermail Conditions come from in2code's Early Access Packagist
(`https://in2code.repo.packagist.com/webconsulting/`, repository `in2code` in
`composer.json`, restricted to those two packages) since 2026-11-20 (TYPO3
14.3.12); the lab carries the behaviours it needs as the patches above. The
token lives only in GitLab CI and on the developer's machine
(`~/.config/in2code/eap-packagist-token`), reaching Composer as
`COMPOSER_AUTH`; GitHub has no copy, so CI drops these two packages and their
patches. CI still checks their declarations
(`Build/Scripts/check-patch-declarations.php`, before the drop); whether they
apply is checked by `ddev check-powermail` before each merge and by the image
build (`docs/coolify-deployment.md`). The GitLab mirrors of our former
Powermail forks stay untouched, so a lab commit from before 2026-11-20 can
still be built; `Build/Scripts/mirror-to-gitlab.sh` no longer updates them.

## Workflow

```bash
composer patches-doctor
composer patches-relock
composer patches-repatch
composer validate --strict
composer install --dry-run
```

Then check it:

```bash
php Build/Scripts/check-patch-declarations.php   # declared, locked, well-formed (also in CI)
ddev check-powermail                             # for the in2code patches: they apply, tests pass
```

To see a package without its patch, use GNU `patch -p1 -R` inside the
container, not `git apply -R`: `vendor/` lies inside the lab's Git work tree,
where `git apply` silently skips every path and reports success.

Commit the patch, `composer.json`, and `patches.lock.json` together whenever a
patch declaration or payload changes. Remove a patch as soon as the pinned
upstream release contains the fix, then relock and reinstall to prove the
package works without the local delta.
