# WP3 — Powermail 14.3.0 with the in2code token

The in2code part of the installation overhaul (`docs/plans/2026-12-04-installation-overhaul-concept.md`, sections 5
and 6), done once the Early Access token was back. Done 2026-12-04 on the local DDEV installation, branch
`overhaul/2026-12`. Nothing committed, pushed or tagged; nothing run against production. It continues section 6 of
`wp2-updates-and-patches.md` ("The day the token is back").

Requests: "update alle versionen … beachte, dass wir einige patches verwenden. wenn patches nicht mehr benötigt,
weg damit" and "powermail und condition von in2code bzgl. private packagist nehmen."

## Result in one table

| | Before | After |
|---|---|---|
| `in2code/powermail` | 14.2.0, `^14.2` | **14.3.0** (dist `2026-12-01`), `^14.3` |
| `in2code/powermail_cond` | 14.0.1 | 14.0.1, still the newest release in2code offers (`composer show -a`: 14.0.1, 14.0.0, 13.x …, `dev-main`) |
| in2code patches | 5 | **4**: translated-plugin-form rebased, adwords-constant dropped, three Conditions patches unchanged |
| All lab patches | 7 | 6 |
| Other packages | — | none moved (`composer update in2code/powermail in2code/powermail_cond -W`: "1 update") |
| Database | — | 2 columns added, 15 relaxed by `extension:setup`; `upgrade:list`: "No wizards available." |

How the token was used: read from `~/.config/in2code/eap-packagist-token` by a shell wrapper in the session's
scratch directory, turned into `COMPOSER_AUTH` in that wrapper's environment only and passed with
`docker exec -e COMPOSER_AUTH` (as `lab-update` does), with `COMPOSER_DISCARD_CHANGES=true`. It was never on a
command line and never in a file in a repository. `ddev check-powermail`'s token scan at the end found it in no file
of the project, `var/`, Composer's state or the container's temp and Composer directories.

Before the first Composer change: `ddev snapshot --name pre-powermail-143`; `composer.json`, `composer.lock`,
`patches.lock.json`, `patches/`, the three redaktion-dev files and the installed (patched) `vendor/in2code` copied to
`~/lab-backups/2026-12-04/wp3-powermail-start/`, together with the clean 14.2.0 and 14.0.1 archives from Composer's
cache (`clean-142/`, `clean-cond-1401/`), the clean 14.3.0 (`clean-143/`), the rebase work tree (`rebase/`) and the
removed adwords patch. The snapshot was not needed.

`ddev lab-update` was not used (its tail reseeds content and films while another agent was repairing the films); no
seeder ran. `Build/Scripts/lab-link.sh --status` inside the container after every Composer run: desiderio, skillflow
and webcon-templates linked to `packages/…` each time. (On the host, `--status` reports desiderio and
webcon-templates as "NOT linked": `vendor/` lives only in the container, the host copy is stale.)

## 1. What 14.3.0 changed that matters here

From `Documentation/Changelog/UpgradeInstructions.md` ("Version 14.3.0") and `diff -r` of the clean archives
(69 files differ):

| Change | Where | Matters here because |
|---|---|---|
| Marketing settings move into the **Main** set: `plugin.tx_powermail.settings.marketing.enable` (`default: false`, `bool`), `google_conversion_id/label/language` in `Configuration/Sets/Main/settings.definitions.yaml`; `Sets/Marketing/settings.definitions.yaml` and `labels.xlf` removed | Sets | The Ads constant now resolves with only the Main set loaded (the lab loads Main through `webconsulting/desiderio-powermail`, never Marketing) → the adwords patch is no longer needed |
| `formParamsDoNotMatch()` unchanged: `if (!($formUid === null \|\| in_array($formUid, $formsToContent, false)))` (`FormController.php:584`), same in `formParamsDoNotMatchForOptinConfirm()` (`:640`) | `Classes/Controller/FormController.php` | Translated plugins still lose their submissions → the translated-plugin-form patch stays |
| Request tokens (CSRF), opt-in via extension configuration `enableRequestToken` (default 0). `Form.html` and `Confirmation.html` pass `requestToken="{requestToken}"` to `<f:form>` | `RequestTokenService`, templates, `ext_conf_template.txt` | Off in the lab; Desiderio's own `Form.html`/`Confirmation.html` lack the attribute (section 4) |
| TEXT columns nullable again; `sender_ip` `tinytext` → `varchar(255)`; new `optin_needed`, `optin_completed` on mails | `ext_tables.sql` | Schema change; `extension:setup` applied it; the optional NULL→'' wizard is not offered (no NULLs) |
| Checkbox/radio keep only the submitted values when a form is shown again; new listener `powermail/ignore-preselection-for-submitted-form` on `PrefillMultiFieldViewHelperEvent` | `EventListener/IgnorePreselectionForSubmittedFormEventListener.php` | No lab listener on that event (grep) |
| `aria-describedby` only when the field has a description, via the new `vh:misc.ariaDescribedByAttribute`; all field partials build an `additionalAttributes` variable | 11 partials in `Partials/Form/Field/` | Desiderio overrides all of them (section 4) |
| Multistep navigation: translatable `aria-label` (`multistep_navigation`), `aria-current="step"`; `Form.min.js` moves `aria-current` with `active` | `Form.html`, `Form.min.js` | Desiderio's step tabs already render `aria-current`; the 14.3 JS moves it correctly on them (checked, section 4) |
| Only the plugin that shows the submitted form collects uploads and validates (`prepareSubmittedForm()`); valid uploads are kept after a failed validation (`initializeFormAction()`); `File.html` hidden field gets `respectSubmittedDataValue="false"` | `FormController`, `UploadService`, `File.html` | Desiderio's `File.html` lacks the new attribute (section 4) |
| Upload folder may be a FAL combined identifier (`UploadFolderService`); legacy relative paths still work | `UploadService`, cleanup commands | Production keeps `uploads/tx_powermail/` (symlink by `provision-powermail-uploads.sh`) — unaffected |
| Opt-in confirmation sets `optinCompleted` | `optinConfirmAction()` | none of the lab forms uses opt-in |
| `phpoffice/phpspreadsheet` `^5.0` → `^5.11` | `composer.json` | locked 5.12.0 already satisfies it |
| `Resources/Public/Demo` removed; backend module list shows opt-in state | | no lab reference |

## 2. Patches, decided by test (D6)

Method: Composer stopped the first `update` with "No available patcher was able to apply patch
patches/in2code-powermail-translated-plugin-form.patch". Because cweagans aborts at the first failing patch, the
installed `vendor/in2code/powermail` was then a **clean, unpatched 14.3.0** (verified: `grep
getDefaultLanguageFormUids` → 0, `GoogleAdwordsConversion.html` identical to the archive), with powermail_cond still
patched. `dump-autoload` (autoload-include present in both files), `extension:setup`, `cache:flush`, then the checks
below; then the patch decisions, `patches-relock`, `update --lock`, `patches-repatch`, and the checks again.

| Patch | Applies to 14.3.0? | Upstream has the behaviour? | Check | Verdict |
|---|---|---|---|---|
| `in2code-powermail-translated-plugin-form` | **no** (`git apply --check`: "patch failed: Classes/Controller/FormController.php:52" — the `use` block gained `RequestToken`); GNU `patch` applies it with offsets | **No**: `FormController.php:584` still `if (!($formUid === null \|\| in_array($formUid, $formsToContent, false)))`; `:640` `if (in_array($mail->getForm()->getUid(), $formsToContent))` | Contact form (page 720, plugin 205820, forms 2053/2054/2075/2086 = en + de/zh/hu translations, `l10n_parent` 2053) submitted with Playwright. **Unpatched 14.3.0:** en → 303 to the thank-you page, mail 54 saved; **de, zh, hu → 200, form shown again, no mail**. **Patched:** de, zh, hu → 303 to their thank-you pages, mails 66 (`WP3 test de`), 67 (zh), 68 (hu), all form 2053 | **rebase** (done): regenerated against the clean 14.3.0; the +/- lines are identical to the old patch, only context moved; `git apply --check` and GNU `patch -F0 --dry-run` both clean |
| `in2code-powermail-adwords-constant` | yes | **Yes**: `Sets/Main/settings.definitions.yaml` defines `plugin.tx_powermail.settings.marketing.enable` with `default: false` (and the three conversion settings), so `_enable = {$plugin.tx_powermail.settings.marketing.enable}` (`TypoScript/Main/Configuration/24_Marketing.typoscript:9`) resolves with only the Main set. The partial itself is unchanged (`<f:if condition="{settings.marketing.googleAdwords._enable}">`) | **Unpatched 14.3.0:** the partial renders only in `Create.html`; all six standard forms redirect to a thank-you page, the five Jev forms do not, so all eleven were submitted: Create view of Jev 07–11 → `{$plugin` 0, `googleadservices` 0; contact page en/de/zh/hu and the Jev pages → `{$plugin` 0 | **drop** (done; the file is kept in the backup folder) |
| `in2code-powermail-cond-evaluate-rule-event` | yes (unchanged package) | No: no new Conditions release; 14.0.1 has no `Classes/Event/` | Against Powermail 14.3.0: Jev matrix 7/7 (below) plus 08's two cases in `powermail.spec.js`; webcon_jev unit tests at the locked commit 137/137 | **keep** |
| `in2code-powermail-cond-site-set-prerender` | yes | No (14.0.1 has no `Configuration/Sets/`) | `id="form-<uid>-actions"` on the contact page en/de/zh/hu (`form-2053-actions`), on Jev 08–11 (`form-2067/2069/2071/2073-actions`) and `/zh/…/support-triage` | **keep** |
| `in2code-powermail-cond-frontend-wait-and-processed-event` | yes | No | `powermail.spec.js` 4 passed (desktop + mobile); the matrix saw exactly one `powermailcond:processed` per case | **keep** |

`check-powermail.php patches` afterwards: "All 4 lab patches of in2code/powermail and in2code/powermail_cond are
applied to the installed code." `composer patches-doctor`: all patchers usable, no configuration issues.
`check-patch-declarations.php`: PASS.

### Jev matrix (Powermail 14.3.0 + patched Conditions 14.0.1)

`packages/site_package/Build/Scripts/check-jev-demo-options.php` exists but refuses to run locally ("Expected the lab
mbox mail transport"; local transport is `smtp`, Mailpit) and carries record ids from October; it was not used. The
pages' own "Try it" examples were replayed with Playwright against the live Jev API (`condition.json` answered 200
each time):

| Form | Input (from the page) | Expected | Result |
|---|---|---|---|
| 08 Support triage | outage / usage question | follow-up shown / hidden | PASS / PASS (`powermail.spec.js`) |
| 09 Quality gate | "asdf" | send hidden | PASS |
| 09 Quality gate | "Can you migrate our TYPO3 11 site …" | send shown | PASS |
| 10 Project enquiry | bakery one-pager | tender off | PASS |
| 10 Project enquiry | federal ministry tender | tender on | PASS |
| 11 Job application | team lead, remote | portfolio + leadership on, school off | PASS |
| 11 Job application | second semester | school + portfolio on | PASS |
| 11 Job application | project coordinator | leadership on, portfolio off | PASS |
| 07 Contact routing | submitted | routed by Jev | mail 75 → `sales@webconsulting.at`; 08 → engineering, 10 → sales, 11 → jobs |

## 3. After the update

| Step | Result |
|---|---|
| `check-database-schema.php` after the update, before setup | 2 `ADD` (`optin_needed`, `optin_completed`), 15 `CHANGE` (TEXT → nullable, `sender_ip` → `VARCHAR(255)`) |
| `vendor/bin/typo3 extension:setup` | ran (twice: after the update and after the repatch) |
| `check-database-schema.php` | `{"pending": []}` |
| `upgrade:list` | "No wizards available." |
| `cache:flush` | after the update, after the repatch, and the one inside `check-powermail` |
| autoload | `autoload-include.php` in `autoload_files.php` and `autoload_static.php` after every Composer run; `/tmp/opcache` cleared |
| redaktion-dev files | `php Build/Scripts/redaktion-dev-composer.php` regenerated `.composer-redaktion-dev.json` (its uncommitted change kept). Its lock needs GitLab for `composer update`, so, as in WP2, `.composer-redaktion-dev.lock` = the new `composer.lock` plus the unchanged locked `webconsulting/typo3-desktop-connector` v3.0.0 (packages-dev), content-hash computed with Composer's algorithm (verified: it reproduces `composer.lock`'s hash). `COMPOSER=.composer-redaktion-dev.json composer validate`: valid. `.composer-redaktion-dev-patches.lock.json` = `patches.lock.json`. All three git-ignored |
| Test data | the 26 mails this run created (uids 54–79, 187 answers) and their reference-index rows deleted; 44 mails remain, as before |

## 4. Desiderio's Powermail templates against 14.3.0

`packages/desiderio/Resources/Private/Extensions/Powermail/` (set `webconsulting/desiderio-powermail`,
`templateRootPaths/partialRootPaths/layoutRootPaths.1000000`) overrides `Form.html`, `Confirmation.html`,
`Create.html`, `Layouts/Default.html` and 21 partials, among them every field partial 14.3.0 changed. Not edited
(order); what would have to change there:

| # | Upstream 14.3.0 | Desiderio now | Effect today | Change in Desiderio |
|---|---|---|---|---|
| 1 | `Form.html` and `Confirmation.html` pass `requestToken="{requestToken}"` to `<f:form>` | no `requestToken` anywhere (`Form.html:26`, `Confirmation.html:51`) | none while `enableRequestToken = 0` (default; the lab does not set it). If it is turned on, **every** submission is rejected with `error_requesttoken_invalid` | add `requestToken="{requestToken}"` to the `<f:form>` of `Form.html` and to the `action="create"` form of `Confirmation.html` |
| 2 | `File.html`: `<f:form.hidden property="{field.marker}." value="{file}" respectSubmittedDataValue="false" />` | `File.html:21` without `respectSubmittedDataValue` | after a failed validation on a form with an upload (Powermail 05 Support has one) 14.3.0 now keeps the uploaded file; Desiderio's hidden field then prefers the submitted value over the file name (upstream comment in `FormController::removeFileValuesFromOriginalRequest()`) | add `respectSubmittedDataValue="false"` |
| 3 | All field partials: `aria-describedby` only via `vh:misc.ariaDescribedByAttribute` when the field has a description | Desiderio's partials set no `aria-describedby` at all; Check/Radio put the description into the legend (`d:molecule.fieldLegend title="{field.description}"`) | no lab field has a description (`description<>''`: 0 rows), so nothing is lost today; a described text/select field would not be announced | optional: chain `-> vh:misc.ariaDescribedByAttribute(field:field)` into `additionalAttributes` of Input/Textarea/Select/Country/Date/Password/Location/File/Captcha |
| 4 | Multistep navigation: `aria-label="{f:translate(key: 'multistep_navigation')}"`, `aria-current` | own `<nav class="d-powermail-steps" aria-label="…powermail.multistep…">` with `aria-current` per tab | works: on Powermail 04, after "Next" the 14.3 JS moved `aria-current="step"` and `active` from tab 1 to tab 2 | none |
| 5 | `Create.html` renders `Misc/GoogleAdwordsConversion` | Desiderio `Create.html:48` renders the same partial (not overridden) | with the adwords patch gone the upstream partial is used; clean (section 2) | none |
| 6 | `Partials/Module/List.html` (backend module) | not overridden | — | none |

The Desiderio feature texts that still say "fork" (WP2 section 8, item 6) are unchanged.

## 5. `ddev check-powermail`

It runs no seeder and touches neither films nor `fileadmin`, so it ran as documented (41 s):

```
PASS  Patch declarations (static, same as CI)
PASS  composer validate
PASS  Installed in2code packages match composer.lock
PASS  Reinstall from in2code: all patches apply, dump-autoload
PASS  Installed code contains every lab patch
FAIL  Unit tests: lab and site_package tests that touch Powermail
FAIL  Unit tests: webcon_jev at the locked commit
PASS  E2E: Powermail, Conditions and Jev journeys
PASS  composer audit (with the in2code packages)
PASS  No file contains the token
RESULT: FAIL
```

Both FAILs are the script, not Powermail: PHPUnit says `Could not read XML from file
"var/check-powermail/lab-phpunit.xml"`. The script writes its PHPUnit configuration on the host into `var/`, but
`.ddev/mutagen/mutagen.yml` ignores `/var`, so the container never sees the file (the same for `jev-phpunit.xml` and
the webcon_jev checkout). Both steps were run by hand inside the container with the same file lists:

- Lab and site_package unit tests that mention Powermail (7 files): **OK (62 tests, 644 assertions)**.
- webcon_jev unit tests at the locked commit `0d220f0ac6` (read through a temporary index, as the script does):
  **OK (137 tests, 438 assertions)**.

So every step passed, but no stamp was recorded for the pre-push hook. Fix (not made, outside this order): let the
script write its PHPUnit files and the Jev checkout to a path the container sees (e.g. create them with `in_web`
under `/tmp`, or move `work_dir` out of `var/`).

## 6. Gates

| Gate | Result |
|---|---|
| `composer validate --strict` (token) | `./composer.json is valid` |
| `composer audit` (token, includes the in2code packages) | "No security vulnerability advisories found." |
| `runTests.sh -s phpstan` | `[OK] No errors` |
| `runTests.sh -s unit` | **431 tests, 47,601 assertions, 1 failure** — `AddressIconTest` (the known Typewright failure), same as the baseline |
| `runTests.sh -s phpLint` / `yaml` / `deployPins` | no syntax errors / "Validated 42 YAML files." / "Deployment pins agree with composer.lock (EXT:solr 14.0.2, Records List pair 2.0.3)." |
| `check-patch-declarations.php` | PASS |
| Playwright from the host (`check-powermail`'s E2E step: `powermail.spec.js` + `frontend.spec.js --grep Powermail`, desktop + mobile) | **6 passed** (16.6 s) — same as the morning |
| Six standard forms (contact, newsletter, callback, appointment, support, project), final state | all six: POST → 303 → their thank-you page, mails 69–74 |
| Five Jev forms (07–11), final state | all five: POST → 200, Create view, mails 75–79, routed sales / engineering / office / sales / jobs |
| Contact form de / zh / hu, final state | 303, mails 66 / 67 / 68 |
| Jev matrix | 7/7 + 08 in the E2E spec |
| `/desiderio-powermail-lab`, `/typo3/`, `/`, `/de/` | 200, 200, 200, 200 |
| Token scan | clean |

Not run: the full Playwright suite (the other agent is screenshotting and re-rendering films; its baseline failures
are unrelated) and `npm`/Vite (nothing in the frontend changed).

## 7. webcon_jev

Its `Build/patches/in2code-powermail-cond-evaluate-rule-event.patch` is byte-identical to the lab's (`cmp`), and the
Conditions patches did not change, so nothing was changed there. Its `require-dev` (`in2code/powermail ^14.2`)
already admits 14.3.0; its own lock stays at 14.2.0 for its CI.

## 8. What the production build needs

- **Coolify / GitLab CI:** the same `IN2CODE_PACKAGIST_TOKEN` build secret as before; nothing else. The image build's
  `composer install` fetches the 14.3.0 dist and applies the four patches — what `check-powermail`'s reinstall step
  proved from a clean archive.
- **Dockerfile.coolify:** no change. `Build/Scripts/check-deploy-pins.php` pins EXT:solr and the Records List pair
  only; it passes.
- **Schema on deploy:** `docker/coolify/entrypoint.sh` runs `extension:setup`, which adds `optin_needed` and
  `optin_completed` and relaxes the TEXT columns, as here. If production rows hold NULL in those columns, the optional
  wizard "Powermail: Update all database TEXT fields that have a null value …" is offered afterwards; it is an
  owner's decision (the entrypoint never runs `upgrade:run`).
- **Uploads:** `uploads/tx_powermail/` stays a legacy relative path, which 14.3.0 still supports.

## 9. Files changed

This repository (uncommitted, on top of the earlier work of the day):

- `composer.json` (`in2code/powermail` `^14.3`; adwords patch declaration removed), `composer.lock` (14.3.0,
  content-hash), `patches.lock.json`
- `patches/in2code-powermail-translated-plugin-form.patch` (rebased), `patches/in2code-powermail-adwords-constant.patch`
  (deleted), `patches/README.md`
- `CHANGELOG.md` (entry "Powermail 14.3.0 — 2026-12-04")
- `README.md` (Forms row 14.3; "all four patches" in the check table), `docs/coolify-deployment.md` ("the four
  Powermail patches")
- comments that counted five patches: `Build/Scripts/check-powermail.sh`, `.ddev/commands/host/check-powermail`
  (description), `Build/Scripts/ci-drop-private-packages.php`, `.github/workflows/quality.yml`,
  `Tests/Unit/Deployment/PatchDeclarationsTest.php`
- this report; git-ignored: the three `.composer-redaktion-dev*` files

Not touched: `packages/desiderio` (18 uncommitted files, as before), `packages/webcon_forms`, `packages/webcon_jev`,
the film pipeline and fixtures, `public/fileadmin`.

## 10. For the owner

1. **Desiderio release** for 14.3.0: items 1 and 2 of section 4 (request token attribute, `respectSubmittedDataValue`
   in `File.html`); item 3 optional. Needed before anyone turns on `enableRequestToken`.
2. **`check-powermail.sh`** cannot pass its unit steps under the current Mutagen configuration (section 5). Small
   fix in the script; until then the pre-push hook gets no stamp.
3. **Report the translated-plugin bug to in2code?** 14.3.0 still drops every submission of a translated plugin
   whose FlexForm names the translated form record. By the lab's rule we never contact upstream, so the patch stays
   until in2code fixes it on its own.
4. **Production NULL values**: decide whether to run the optional Powermail TEXT-null wizard after the deploy if it
   is offered there.

## Addendum, planning thread (Fable 5.2), 2026-12-04

Two of the open points above are closed, both uncommitted.

**Desiderio's templates (section 4, items 1–3), in `packages/desiderio`:**

- `Form.html` and the submit form of `Confirmation.html` pass `requestToken="{requestToken}"`; `File.html`'s kept
  upload carries `respectSubmittedDataValue="false"`.
- Item 3 went further than "optional": a field's description was only a tooltip on its label. It is now a
  visible line below the control (`Partials/Form/FieldDescription.html`, same id as upstream), and every control
  of the field points at it with `aria-describedby`. Desiderio brings its own ViewHelper for that
  (`di:powermail.describedBy`) instead of upstream's `vh:misc.ariaDescribedByAttribute`, so the templates also
  render on Powermail 14.0–14.2. Form Studio has a "Help text" property per field; this is where it shows.
- Checks: Desiderio unit tests 1,218 passed (three new), PHPStan clean, code style clean, template lint 772
  templates without findings, `Tests/E2E/powermail.spec.js` 4 passed, Desiderio's validation tests 8 passed.
  Not checked in a browser: a field that actually has a description (no field in the lab has one yet).

**`check-powermail.sh` (decision 2):** the script now hands the files it writes into `var/check-powermail/` to
the container before PHPUnit runs there (`to_web`, a tar pipe), and removes the copies afterwards. The copy was
tried with a probe file, `bash -n` passes, `PowermailCheckTest` passes (10 tests). The complete
`ddev check-powermail` has **not** been run with the fix: it reinstalls Composer packages, and another worker
is using Composer. It has to run once before the next merge.

**Later on 2026-12-04, with Composer free again:** the first complete runs failed in "Reinstall from in2code"
with `The "…/sysext/*/" directory does not exist`. Cause: after `composer reinstall` the autoloader lacks
TYPO3's include for a moment; `composer dump-autoload` restores it and boots TYPO3 from those files to publish
assets, and the CLI's OPcache file cache (`/tmp/opcache`) served the copy compiled a moment earlier, because
both versions can carry the same modification second. The script now empties that cache before the dump as
well as after it and checks `autoload_static.php` too. Result: `ddev check-powermail --no-e2e` twice PASS, then
the complete check: one run with 5 of 6 browser journeys (the mobile run of the team-size validation test
failed once; the same spec passed in four runs before and after), then a complete run with **all ten steps
PASS, 6 of 6 journeys**. The pre-push stamp is recorded by that run.
