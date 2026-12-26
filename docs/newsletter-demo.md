# Newsletter demo

`/extensions/newsletter` shows the extension `webcon_newsletter` on the site `desiderio`. Visitors can sign up with
three forms, editors can take an issue through all seven steps. Campaigns and sign-ups always run in simulation. Only the designated administrator can send a real preview.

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

In the production live workspace open step 6 of a Desiderio draft, confirm the displayed address and
choose **Send via Brevo**. **Content → Newsletter → Admin test mail** uses the same service.
The standard campaign test remains a simulation. The real preview requires a valid form token, the
demo lock and the active administrator whose UID and email match the encrypted profile and verified sender.

The lab rejects drafts targeting Brevo list 8 (Newsletter 2027), including mixed selections, and any
segment. It never submits any audience to Brevo. A single transactional request to `/smtp/email`
names only the profile address, with no campaign creation, update, scheduling or list operations.
The preview publishes missing JPEG and PNG crops under their content hashes and verifies the public
bytes before sending. Only preview material suitable for public access. Both buttons share a one-minute
cooldown. Check the inbox before retrying an ambiguous response. The issue stays a draft.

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

### German walkthrough narration

The German translation of the newsletter image walkthrough uses Piper
[`de_DE-thorsten-high`](https://huggingface.co/rhasspy/piper-voices/blob/main/de/de_DE/thorsten/high/MODEL_CARD)
and the Lab’s Focus score. Its MP4 and German WebVTT use the same picture and timeline as the English recording.
The two `file:` entries in `de.d/newsletter-images-film.json` map the original file identifiers to the German
files in the same fixture folder. Update those keys if the source filenames change. Run the translation command
after seeding so TYPO3 updates the connected German references. The other languages keep the original files.

## Clean up

Confirmed sign-ups stay for good in a real installation, as proof of the consent. In the demo they prove nothing:

```sh
typo3 sitepackage:purge-demo-signups --hours=24
```

In production this belongs in the scheduler ("Execute console commands"), once an hour, with `--allow-production`. It
deletes nothing without the lock. Member accounts go with `sitepackage:purge-demo-members`.
