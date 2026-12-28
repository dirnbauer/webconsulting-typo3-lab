# Composer integrations

The public lock and starter use the upstream releases. The GitLab web image
installs private Lab builds of News 14.1.4, Femanager 14.1.1 and Powermail 14.3.0
for TYPO3 14.3. They match the DDEV development links and cover FlexForms,
extension configuration, validation and request handling. Public CI checks
the upstream lock before removing the licensed dependencies.

The web job reads the three ZIPs from the private GitLab generic package
`lab-typo3-integrations` version `2026.12.28` with its short-lived job token.
`Build/Scripts/production-integrations.php` checks each upstream revision,
archive checksum and package name before generating a temporary Composer
profile for the image build. It never changes the public lock. A change to
any base revision stops the build until the corresponding pin is reviewed.
Remove the distribution override when the upstream release contains the fix.

The 28 December builds use the normalized request URL for News menu links
and share page filters and user group updates in Femanager. The Powermail
archive is unchanged from 21 December.

Keep the archives and their sources out of public branches. Local Docker
builds outside GitLab use the upstream releases.

## Deployment and existing development installs

Powermail 14, Powermail Conditions 14 and Femanager use in2code's **private
Early Access Packagist**. Keep the token outside the project. Follow the
[build secret instructions](coolify-deployment.md#powermail-14-from-in2codes-early-access-packagist).
The public GitHub job cannot exercise the licensed integrations. The production
image installs the full lock. Build from a clean vendor directory.

Without the token, the local installer uses the same public subset as CI.
It also removes site sets for Powermail, Conditions, Studio, the member
area and the integrated newsletter demo from the new checkout. Powermail
forms show an availability notice. Use a licensed checkout for these tests.

For an existing checkout, install the new lock first. Composer may keep local
changes in dependencies whose version did not change. With the private repository
credentials available to Composer, refresh the five affected third-party packages
once. Run these commands inside the PHP environment.

```sh
composer install --prefer-dist
composer reinstall --prefer-dist in2code/powermail in2code/powermail_cond studiomitte/friendlycaptcha netresearch/nr-vault t3g/blog
composer dump-autoload
vendor/bin/typo3 cache:flush
vendor/bin/typo3 cache:warmup --group system
```

Check any development symlinks with `Build/Scripts/lab-link.sh --status`.
Jev and DOCX Editor must contain the versions below. The image needs no
development clones. Keep the site configuration, site package and Composer
lock together on deployment and rollback. No data migration is needed.

## Where the eight changes went

| Former change | Implementation and upgrade check |
| --- | --- |
| Translated Powermail form | `NormalizePowermailForm` listens for `FormControllerInitializeObjectEvent`. It maps only configured translation UIDs to their parent IDs before the normal Powermail submission and opt-in checks. Extbase supplies the language overlay. |
| Conditions site set | `webconsulting/desiderio-conditions` in `packages/site_package/Configuration/Sets/DesiderioConditions` imports the licensed setup, enables initial JSON rendering and keeps page type 3132. Load it after the Desiderio Powermail set and before the Studio preview. The installer omits this dependency when stripping Powermail. |
| Conditions frontend | The lab's Fluid layout registers `Resources/Public/JavaScript/PowermailCondition.js` once per form page. It uses the wrapper URL and initial JSON, serializes requests, coalesces changes and dispatches `powermailcond:processed` for the debug panel. Steps and non-AJAX submissions wait for pending work. Each request times out after ten seconds. Keep the upstream page-wide script disabled to avoid duplicate listeners. |
| Jev rule operators | [Jev 0.3.5](https://github.com/dirnbauer/typo3-webcon-jev/tree/v0.3.5) uses Extbase's `AfterObjectThawedEvent` to adapt only operators 100–105 in memory. The original condition engine controls order and conjunctions. |
| FriendlyCaptcha | The site set replaces only validator entry 981818. `FriendlyCaptchaValidator` handles absent relations and defaults missing confirmation and opt-in flags to off. The provider still verifies the challenge and reports errors. |
| DOCX Editor | [DOCX Editor 2.5.6](https://github.com/dirnbauer/typo3-docx/tree/v2.5.6) checks the FAL permission result, requires permission evaluation for editors and handles folder selection on the Save As modal. |
| Blog | The site package uses `BeforeModuleCreationEvent` for the Blog menu group, Posts, Comments and Setup. Under Settings → Extension Configuration → site_package → Backend, disable **Use TYPO3 14 icons for Blog** to restore the original menu icons. Clear system caches and reload the backend. Record and plugin icons always come from Blog. |
| NR Vault | Original inventory diagnostics. A missing row can have a recorded deletion. Review the audit history separately. The change affects reporting only. |

## Verification

Run the following from the lab root with DDEV running and the private token
configured. The functional suite uses dedicated test databases.

```sh
php Build/Scripts/check-patch-declarations.php
ddev check-powermail
ddev exec Build/Scripts/runTests.sh -s phpstan
ddev exec Build/Scripts/runTests.sh -s unit
ddev exec Build/Scripts/runTests.sh -s functional
```

`PowermailIntegrationTest` exercises both UID checks and the captcha defaults.
The Playwright suite covers the real Conditions endpoint and a controlled
delayed response, double submission, field requirements and step navigation.
Run `composer ci` in each extension's own development checkout for the DOCX
permission cases and the Jev mapping test. Jev's full suite requires the
private repository. Never run the public-CI dependency removal script in a
working checkout.
