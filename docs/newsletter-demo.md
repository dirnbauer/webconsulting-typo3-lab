# Newsletter demo

`/features/newsletter` shows the extension `webcon_newsletter` on the site `desiderio`. Visitors can sign up with
three forms, editors can take an issue through all seven steps. The demo can send nothing.

## Why the public demo cannot send

| Layer | Where | What it does |
|---|---|---|
| Lock | `WEBCON_NEWSLETTER_FORCE_DRYRUN=1` in `.ddev/config.yaml` and `Dockerfile.coolify` | The newsletter transport factory always returns the dry run for the wizard and sign-ups. |
| Setting | `newsletter.transport: dryrun` in `config/sites/desiderio/settings.yaml` | The same without the lock. |
| No demo key | site settings | The wizard has no Brevo key identifier. The admin preview uses a separate Vault entry. |
| Sign-up | page `/newsletter/check-your-inbox` | A button stands in for the link in the confirmation mail. |
| Form Framework | `packages/site_package/Configuration/Sets/Newsletter/setup.typoscript` | Takes the finisher that writes to the site owner out of the sign-up form. |

After a change to `.ddev/config.yaml` run `ddev restart`: only then does the web container have the lock.
`packages/site_package/Tests/Unit/Deployment/NewsletterLockTest.php` fails when the lock is missing in one of the two files.

Company data in the footer, the sender, the lists and all counts are fictional. The date of the tracking check in the
settings is a demo value: nobody has checked a Brevo account.

## Admin test mail

In production, open **Content → Newsletter → Admin test mail** in the live workspace.
Choose a Desiderio draft and click **Send real test email** once. Check the inbox before retrying
if Brevo does not confirm the request. The ordinary wizard continues to simulate delivery, including for admins.

The admin module requires a backend administrator, a valid form token and the demo lock.
The account must be active and match both the UID and email in the encrypted profile.
The address must also be an active Brevo sender. The form accepts no recipient.
Each test creates a separate, unscheduled Brevo draft with an empty audience and calls
`sendTest` for that one address. The Brevo draft remains available for the mirror link.
The TYPO3 issue, its approval, lists and campaign reference stay unchanged.
The newsletter content and its links are demo data. Only test drafts suitable for sharing with Brevo.

### Provisioning and rotation

On the production host, use the configured NR Vault provisioning account. Pipe a single JSON object
directly from a trusted secret source into the following command. The object contains `key` (Brevo API key),
`adminUid` (integer backend UID) and `email` (exact account address). Keep the values out of command
arguments, source control, site settings, local files and demo snapshots.

```sh
vendor/bin/typo3 vault:store --no-interaction --as-provisioner --stdin \
  --metadata="description=Brevo admin preview only" site:desiderio:newsletter_admin_preview
```

Check the owner, disabled frontend access and empty group grants in NR Vault. Never assign this
identifier to the newsletter wizard. To disable real tests, revoke the Brevo key or remove the dedicated
profile. Keep the demo lock enabled. Run the tests in `packages/site_package/Tests/Unit/Features/Newsletter`
with the lab unit suite. They use mocked HTTP responses and need no live key.

## Parts

| Part | Source |
|---|---|
| Page and folder for the records (12160, 12161) | `Data/Content/features/newsletter/*.yaml` |
| Pages a sign-up ends on (11060 to 11067) and the Powermail form (11100) | seed commands of `webcon_newsletter`; `Features/Newsletter/PinnedPageUids.php` gives them the uids the site settings name |
| Introduction at the top of these pages | `Data/Newsletter/introductions.yaml` |
| Sample issue "Lab letter, January 2027" | `Features/Newsletter/SampleIssue.php` |
| Translations | `Data/Translations/desiderio/<lang>.d/feature-newsletter.json` and `newsletter-pages.json` |
| Presets for step 2 | `Configuration/Sets/Newsletter/setup.typoscript` |
| Film and gallery | `Build/Film/footage/newsletter/`, `Build/Film/films/remake/newsletter.mjs` |
| Screen recording after “What editors see” | `Resources/Private/Fixtures/Films/newsletter-images/` (MP4, poster and four caption tracks), `Data/Translations/desiderio/<lang>.d/newsletter-images-film.json` |

The paths are below `packages/site_package/`: `Data/` is in `Resources/Private/`, `Features/` in `Classes/`.

## Seed

In this order. `ddev lab-update` does the same.

```sh
typo3() { ddev exec env WEBCON_NEWSLETTER_FORCE_DRYRUN=1 vendor/bin/typo3 "$@"; }
typo3 sitepackage:seed-developer-tools --feature=newsletter
typo3 sitepackage:seed-newsletter
typo3 sitepackage:films:seed --film=newsletter,newsletter-images
typo3 sitepackage:content:translate --site=desiderio --pages=11061,11062,11063,11064,11065,11066,11067,11100,12160,12161
ddev exec php packages/site_package/Build/Scripts/localize-newsletter-gallery.php --apply
typo3 cache:flush
```

In production add `--allow-production` to the four seed and translation commands and the gallery script. Run them in the web container, which has the lock
from the image. `seed-newsletter` writes nothing when the lock is missing or when one of its uids belongs to
another page. A second run changes nothing; `--reset` writes the sample issue again after a demonstration.

## Theme gallery

Run `node packages/site_package/Build/Film/footage/newsletter/gallery.mjs` from the lab root with DDEV running,
Playwright, ffmpeg and cwebp installed. Use `--only=lagoon` to preview one theme in all four languages.
The capture uses the extension’s email renderer with a short sample issue in memory. The workshop and book
photos come from Desiderio. Their 108 px height applies only to these screenshots.

After a gallery-only change, run the gallery script above and `typo3 cache:flushtags pageId_12160 --groups=pages`.
Omit `--apply` to check the file and reference counts without writing anything.

## Clean up

Confirmed sign-ups stay for good in a real installation, as proof of the consent. In the demo they prove nothing:

```sh
typo3 sitepackage:purge-demo-signups --hours=24
```

In production this belongs in the scheduler ("Execute console commands"), once an hour, with `--allow-production`. It
deletes nothing without the lock. Member accounts go with `sitepackage:purge-demo-members`.
