# Coolify deployment and DDEV synchronization

The TYPO3 lab is deployed from `docker-compose.coolify.yml` to
`https://typo3-lab.webconsulting.at`. The Compose stack owns persistent
volumes for MariaDB, `public/fileadmin`, TYPO3 runtime data, the TYPO3
encryption key, and Solr data.

The SSH target of the production host is not kept in this repository. The
commands below, `Build/Scripts/sync-coolify.sh` and
`Build/Scripts/rotate-backend-password.sh --live` read it from
`TYPO3_LAB_REMOTE_HOST` (`user@host`, or a `Host` alias from `~/.ssh/config`).

Powermail attachments keep their `uploads/tx_powermail/` paths. At startup,
`typo3-provision-powermail-uploads` links that directory to
`var/powermail-uploads` on the persistent runtime volume and makes only that
storage directory writable by `www-data`. Attachments therefore survive an
image replacement and stay outside the public Fileadmin download snapshot.
An existing directory or a link to another destination is preserved and stops
provisioning with an explicit error instead of replacing uploaded files.

## Production PHP runtime

Production uses PHP 8.5.14 (PHP's security release of 17 December 2026). The Dockerfile's `PHP_BASE_IMAGE` build argument
and the matching Compose build argument allow an immutable base reference.
PHP 8.5 includes OPcache in its core build, so it is no longer listed in
`docker-php-ext-install`.

The application uses the official PHP 8.5.14 Apache Trixie image, pinned by
digest in `Dockerfile.coolify`. Keep any Coolify `PHP_BASE_IMAGE` override
aligned with that tested reference. Coolify itself uses its official vendor
image.

The project's PHP minimum is 8.5 and its Composer platform is 8.5.14, the
release production runs (keep it at or below
the `PHP_BASE_IMAGE` of `Dockerfile.coolify`). CI runs on PHP 8.5.14
(`.github/workflows/quality.yml`). The MariaDB pin matches the 11.8.9 image already running
on the server, preserving that update during future deployments.

### Powermail 14 from in2code's Early Access Packagist

Since 2026-11-20, Powermail 14 and Powermail Conditions 14 come from in2code's
Early Access Packagist for TYPO3 14 (`https://in2code.repo.packagist.com/webconsulting/`,
repository `in2code` in `composer.json`, restricted to Powermail, Conditions
and Femanager, HTTP basic auth with user `token`). The web image uses the checksum-pinned
[private Lab distributions](composer-integrations.md) for Powermail,
Femanager and News. Conditions still comes directly from in2code.

The token (the bare token, never a JSON block) is in exactly two
places (owner decision of 2026-11-21):

| Where | How |
|---|---|
| GitLab CI variable `IN2CODE_PACKAGIST_TOKEN` of `extensions/webconsulting-typo3-lab` (since 2026-11-27; before that a Coolify build variable) | Protected and masked, like `GITLAB_EXTENSIONS_READ_KEY` (a protected file variable). Only the web image job reads it. Never listed in `docker-compose.coolify.yml`: a service `environment:` entry copies the value into the running container |
| The developer's own machine | `~/.config/in2code/eap-packagist-token` (0600), outside every repository. `ddev lab-update` reads it; any other Composer command gets it as `COMPOSER_AUTH` for that one command (below). Not in an `auth.json`, not in `~/.ddev/homeadditions` |

Composer installs Powermail Studio from GitHub at the commit in `composer.lock`.

**GitHub has no copy of the token.** The Quality job first runs
`php Build/Scripts/check-patch-declarations.php` on the full manifest and lock.
It rejects patch plugins, patch definitions and leftover patch files.
`Build/Scripts/ci-drop-private-packages.php` then removes the three private
packages, Powermail Studio and their repositories in the disposable runner
checkout. It recomputes the lock content hash. It refuses to modify a developer
checkout unless explicitly forced. The Docker build excludes this script
and installs the full lock using its build secret.

Run `ddev check-powermail` before merging a change to the Composer files,
forms or integration code. It reinstalls the original in2code packages,
checks the resolved versions, runs tests and audits, and scans for the token.
The optional pre-push hook checks the fingerprint of the tested files.

Any other Composer command that must reach in2code (a first `composer install`,
`composer update` of other packages, the full local quality suite with its
`composer audit`) gets the token for that one command, from this shell's
environment, never on a command line:

```bash
export COMPOSER_AUTH="{\"http-basic\":{\"in2code.repo.packagist.com\":{\"username\":\"token\",\"password\":\"$(tr -d '\r\n' < ~/.config/in2code/eap-packagist-token)\"}}}"
web="ddev-$(ddev describe -j | jq -r .raw.name)-web"
docker exec -e COMPOSER_AUTH -u "$(id -u):$(id -g)" -w /var/www/html "$web" Build/Scripts/runTests.sh -s quality -p 8.5
unset COMPOSER_AUTH
```

`Dockerfile.coolify` mounts the in2code token as a BuildKit secret in the step that
runs `composer install`, turns it into `COMPOSER_AUTH` in that step's environment
and unsets it afterwards; no file, layer, build argument or log line holds it,
and `composer.lock` records only credential-free dist URLs. Coolify's "Use
Docker Build Secrets" delivers it as an environment variable; a local build
passes it as a file:

```bash
docker buildx build -f Dockerfile.coolify --ssh default \
  --secret id=IN2CODE_PACKAGIST_TOKEN,src="$HOME/.config/in2code/eap-packagist-token" \
  -t typo3-lab-web:local .
```

If the token is missing, the image build names the missing secret before running
Composer. The previous image keeps serving. A project `auth.json` is
git-ignored and docker-ignored, and `Build/Scripts/lib/scan-snapshot.php`
fails a public snapshot that contains a 60-hex token or a Composer auth block.
Set the GitLab variable before the change reaches `main`. If the token leaks,
revoke it at in2code, replace its local and GitLab copies and build again.

`GITLAB_EXTENSIONS_READ_KEY` stays for the private GitLab repositories
(`typo3-poppy`, `typo3-webcon-templates`).

The startup INI disables `session.upload_progress.enabled` following the
[PHP advisory of 2026-10-23](https://www.php.net/). This precaution covers the
remaining upload-progress issue until PHP's next bugfix release. It takes
effect when the application image starts fresh PHP workers; changing it with
`ini_set()` or `.user.ini` would be too late for multipart parsing. Normal
file uploads and their existing size limits remain available.

## Coolify settings

- Build strategy: Docker Compose
- Compose file: `/docker-compose.coolify.yml`
- Public service: `web`, port `80`
- Domain: `https://typo3-lab.webconsulting.at`
- Health check: the image requests the public TYPO3 homepage and expects HTTP 200.
- Access: public frontend. TYPO3 handles backend sign-in. Apache denies direct
  requests to `fileadmin/_downloads` and `fileadmin/ai-chat`.

Database credentials are generated by Coolify through `SERVICE_USER_DB`,
`SERVICE_PASSWORD_DB`, and `SERVICE_PASSWORD_ROOT`. They are never committed.

WorkOS uses the five `TYPO3_WORKOS_*` environment variables documented in
[WorkOS frontend plugins](workos-frontend-plugins.md). The backend chat takes its
model credentials from nr-llm's vault, not from environment variables.
These credentials belong in Coolify's production environment configuration;
deploying the repository does not copy ignored local TYPO3 settings.

The standalone Install Tool (`/typo3/install.php`) stays locked until it gets a
password hash of its own. The committed `settings.php.example` carries none,
because this repository is public. System maintainers reach the same Admin Tools
through the backend without it. To open the standalone tool, generate a hash
anywhere TYPO3 runs and store it in Coolify as `TYPO3_INSTALL_TOOL_PASSWORD_HASH`
(or write it to `/run/typo3-secrets/install-tool-password`, which wins), then
redeploy. Mark the variable as literal in Coolify: the hash is full of `$`, which
Compose would otherwise read as variable references.

```bash
ddev typo3 install:password:set --dry-run   # prints the password and its hash; nothing is saved
```

Friendly Captcha takes `FRIENDLYCAPTCHA_SITE_KEY` (the application's sitekey)
and `FRIENDLYCAPTCHA_API_KEY` from the Friendly Captcha dashboard, where the
application must allow the domain `typo3-lab.webconsulting.at`. The site
configurations of `desiderio` and `mtug-camp-munich-2026` read both through
`%env()%`, so the keys never enter the repository. While either is empty, every
captcha-protected Powermail and TYPO3 Form submission is rejected. A new value
takes effect with the next deploy. DDEV runs in the Development context, which
shows an inert placeholder instead of the widget and skips verification, so it
needs neither key.

Mail leaves the server only through SMTP. By default (`TYPO3_MAIL_TRANSPORT`
unset or `mbox`), TYPO3 writes every mail to `var/log/mail.mbox` in the web
container. Powermail then still saves each submission and shows its thank-you
text, but neither the receiver nor the visitor gets an email. To send mail, set
these variables in Coolify and redeploy:

| Variable | Value |
| --- | --- |
| `TYPO3_MAIL_TRANSPORT` | `smtp` |
| `TYPO3_MAIL_SMTP_SERVER` | `host:port`, e.g. `mail.example.org:587` |
| `TYPO3_MAIL_SMTP_ENCRYPT` | `true` for implicit TLS (port 465); `false` for 587, which still upgrades with STARTTLS |
| `TYPO3_MAIL_SMTP_USERNAME`, `TYPO3_MAIL_SMTP_PASSWORD` | the SMTP login |
| `TYPO3_MAIL_FROM_ADDRESS`, `TYPO3_MAIL_FROM_NAME` | optional sender for TYPO3's own mails (Powermail sets its own) |

`smtp` without a server falls back to `mbox`, so a half-finished setup never
breaks a request. The Powermail demos send as `office@webconsulting.at` and
route to the real `sales@`, `support@` and `jobs@` addresses, so the SMTP
account must be allowed to send for `webconsulting.at`. Check what was queued
instead of sent:

```bash
ssh "$TYPO3_LAB_REMOTE_HOST" 'docker exec $(docker ps -qf label=at.webconsulting.stack=typo3-lab -f label=com.docker.compose.service=web) grep -E "^(Date|To|Subject):" /var/www/html/var/log/mail.mbox | tail'
```

## Secrets: where they live

Coolify is the one place the lab's runtime secrets are kept (owner decision of
2026-12-06). Production's web container gets them as environment variables
(Coolify loads every variable of the application into every service); the local
DDEV lab gets the few it needs from production with
`Build/Scripts/pull-secrets-from-production.sh`. No secret is written into a
tracked file, and none belongs in `config/system/settings.php`: TYPO3 rewrites
that file and would bake whatever it holds into it.

### Inventory

Names only. "Pulled" means on the allow-list of `pull-secrets-from-production.sh`.

| Secret | Production | Local DDEV lab | Issued by | Pulled |
|---|---|---|---|---|
| WorkOS API key | `TYPO3_WORKOS_API_KEY` | `.ddev/config.secrets.local.yaml` | WorkOS dashboard, API keys | yes |
| WorkOS client ID (an identifier, not secret) | `TYPO3_WORKOS_CLIENT_ID` | `.ddev/config.secrets.local.yaml`; settings.php as fallback | WorkOS dashboard | yes |
| WorkOS cookie password (seals the session cookie) | `TYPO3_WORKOS_COOKIE_PASSWORD` | `.ddev/config.secrets.local.yaml` | generated by us | yes |
| TYPO3 encryption key | file `/run/typo3-secrets/encryption-key` (volume `typo3_secrets`), else `TYPO3_ENCRYPTION_KEY` | `settings.php`, a key of its own | generated by us | **no** |
| Install tool password hash | file `/run/typo3-secrets/install-tool-password`, else `TYPO3_INSTALL_TOOL_PASSWORD_HASH` | `settings.php`, a password of its own (`Build/Scripts/rotate-install-tool-password.sh`) | generated by us | **no** |
| Database login | `SERVICE_USER_DB`, `SERVICE_PASSWORD_DB`, `SERVICE_PASSWORD_ROOT` (as `TYPO3_DB_*`, `MARIADB_*`) | DDEV's fixed `db`/`db` | Coolify generates them | **no** |
| SMTP login | `TYPO3_MAIL_SMTP_USERNAME`, `TYPO3_MAIL_SMTP_PASSWORD` (with `TYPO3_MAIL_SMTP_SERVER`) | none: Mailpit catches all mail | the mail provider | no |
| T3 Ops pairing (site ID, public key and scopes; no secret) | file `/run/typo3-secrets/t3ops.json`, one per environment | none | T3 Ops, site → Settings → Connection | no |
| Friendly Captcha | `FRIENDLYCAPTCHA_SITE_KEY`, `FRIENDLYCAPTCHA_API_KEY` | none: the Development context shows a placeholder | Friendly Captcha dashboard | no |
| nr-vault master key | file `/run/typo3-vault-secrets/master-key` (volume `typo3_vault_keys`), named by `TYPO3_VAULT_MASTER_KEY_FILE` | nr-vault's own local key | generated by nr-vault | **no** |
| Jev (TypeSafe) token, LLM provider keys of the backend chat | inside nr-vault (`typesafe_api_key`, nr-llm's providers); a `TYPESAFE_API_KEY` in Coolify is unused ([Jev API token](#jev-api-token)) | the local vault | TypeSafe, the LLM providers | no |
| in2code Packagist token | GitLab CI variable `IN2CODE_PACKAGIST_TOKEN` (build only, never in Coolify) | `~/.config/in2code/eap-packagist-token`, outside the repository | in2code | no |
| GitLab read key for the private extensions | GitLab CI file variable `GITLAB_EXTENSIONS_READ_KEY` (build only) | your own SSH key | GitLab deploy key | no |
| Coolify API token | GitLab CI variable `COOLIFY_DEPLOY_TOKEN_B64` | `~/.config/coolify-token` (`COOLIFY_TOKEN_FILE`) | Coolify, Keys & Tokens | no |
| Chat bridge and Slack | not in Coolify | `.ddev/config.local.yaml`: `WEBCON_MCP_CHAT_BRIDGE_API_TOKEN`, `…_SLACK_WEBHOOK`, `…_SLACK_SIGNING_SECRET`, `…_SLACK_BOT_TOKEN` | the Slack app; the bridge token is generated by us | no |
| fal.ai key (film narration) | not in Coolify | a file outside the repository, given to the film scripts as `FAL_KEY` for one run | fal.ai | no |

Why only the WorkOS three are pulled: the local lab needs them to show the
WorkOS sign-in with the same WorkOS application. Everything else is either not
needed locally (SMTP would send real mail from a development machine; Friendly
Captcha is not checked in Development), or must stay different on each
installation: a copied **encryption key** would make the local database a key
to production's hashes, sessions and vault; the **database password** belongs to production alone; production's
**install tool hash** would open production's standalone install tool with the
local password. The chat bridge, Slack and fal.ai keys were never in Coolify
and are not looked for there. Never change an encryption key in place: stored
hashes and the vault depend on it.

### How the local lab reads them

`config/system/secrets-from-environment.php` (tracked) sets the WorkOS
`apiKey`, `clientId` and `cookiePassword` from the environment when the
variable is set and not empty, and leaves `settings.php` in charge when it is
not, so a checkout without access to production still boots. Production's
`additional.coolify.php` and the local `config/system/additional.php` (a copy of
the tracked `additional.php.example`; `docs/ddev-bootstrap.md`) both require it.

`pull-secrets-from-production.sh` reads the allow-listed variables from
production's web container over SSH (`TYPO3_LAB_REMOTE_HOST`; read-only) and
writes `.ddev/config.secrets.local.yaml`, mode 600, git-ignored. DDEV merges every
`.ddev/config.*.yaml` into its configuration; `config.*.local.yaml` is DDEV's
naming for files that stay out of Git, and the lab's `.gitignore` says so too.
The script owns that file and leaves `.ddev/config.local.yaml` alone. It prints
names and lengths, never a value. `--check` compares production and local by
SHA-256 and prints "same" or "different" per name; `--from-local-settings`
writes the file from the local `settings.php` instead (the one-off move of the
literals out of it, or a machine without access to production). It refuses a
value with a quote, backslash, `$` or backtick, which DDEV's Compose file
cannot carry unchanged.

### Values that must not be used again

`Build/Scripts/check-published-secrets.sh` compares the secrets in use with
SHA-256 fingerprints of values that must never be used again
(`Build/Scripts/lib/published-secret-fingerprints.tsv`; fingerprints only,
never a value).

```bash
Build/Scripts/check-published-secrets.sh          # local lab, and production with TYPO3_LAB_REMOTE_HOST
Build/Scripts/check-published-secrets.sh --local
```

It prints, per name, where the value in use comes from and "not published" or
"PUBLISHED - replace it", and exits 1 while any secret in use is published.

Before a push, `Build/Scripts/check-secrets.sh` scans the files Git would
commit for secret values with gitleaks (`Build/Scripts/runTests.sh -s secrets`).
`Build/Scripts/check-publishable.sh` fails on what is no secret but must not be
public either (Playwright traces, HAR files, dumps, archives, `.DS_Store`, home
folders, backup folder names, public IPv4 addresses, `root@` targets, backend
`token=` values, paths of the internal reports); it runs first in
`runTests.sh -s quality`, so the GitHub Quality job fails on it, and its
exceptions, each with a reason, are in `Build/publishable-allowlist.tsv`.

### Rotating

**WorkOS API key.**
1. WorkOS dashboard, the environment the lab uses, API Keys: create a new key; keep the old one for now.
2. Coolify, the lab application, Environment Variables: set `TYPO3_WORKOS_API_KEY` to the new key, save, then coordinate a configuration migration. Ordinary rolling releases inherit the live runtime environment.
3. Locally: `Build/Scripts/pull-secrets-from-production.sh`, `ddev restart`, then `pull-secrets-from-production.sh --check` and `check-published-secrets.sh`.
4. Sign in with WorkOS on production and locally; then revoke the old key in the WorkOS dashboard.

**WorkOS cookie password.**
1. Generate one: `openssl rand -base64 33 | tr -d '/+=\n' | cut -c1-40 | pbcopy` (at least 32 characters; it lands on the clipboard, not the screen).
2. Paste it into Coolify as `TYPO3_WORKOS_COOKIE_PASSWORD`, redeploy.
3. Pull, `ddev restart`, `--check`, as above. Every WorkOS session is signed out once; nothing else changes.

**Install tool password.**
1. Locally: `Build/Scripts/rotate-install-tool-password.sh` (new password in a 0600 file under `.tarballs/`).
2. Production: generate a hash where TYPO3 runs (`ddev typo3 install:password:set --dry-run` prints a password and its hash; nothing is saved), keep the password in your password manager.
3. Store the hash in Coolify as `TYPO3_INSTALL_TOOL_PASSWORD_HASH`, marked literal (it is full of `$`), or in `/run/typo3-secrets/install-tool-password`, which wins; redeploy.
4. `check-published-secrets.sh`.

**SMTP login, Friendly Captcha.**
1. Create the new password or key at the mail provider or in the Friendly Captcha dashboard.
2. Set it in Coolify, redeploy.
3. Send a test form (mail) or submit a captcha-protected form; then revoke the old one at the provider.

**Database passwords** come from Coolify's `SERVICE_PASSWORD_*` values.
Change the password inside MariaDB before redeploying with a new value.

**Encryption key, vault master key.** Not rotated in place: stored hashes,
sessions and the vault depend on them. A replacement is a planned migration
(decrypt, re-encrypt), not a variable change.

**Chat bridge, Slack, fal.ai, in2code, Coolify API token.** Create the new one
at its issuer (Slack app settings, fal.ai dashboard, in2code, Coolify Keys &
Tokens), put it where the table says (never in Coolify for the local-only ones),
`ddev restart` for the `.ddev/config.local.yaml` ones, then revoke the old one.

## Deploy

Since 2026-11-27 GitLab (`extensions/webconsulting-typo3-lab`) is the
repository that deploys. Coolify never builds; GitLab CI builds the images and
Coolify only pulls and starts them.

| Branch | A push does |
| --- | --- |
| feature branches | nothing automatic; the image jobs can be started by hand |
| `develop` | builds `web:<commit>` and `web:develop` |
| `main` | builds `web:<commit>` and `web:main`, then `deploy-production` switches the web slot and `sync-staging` merges that release into `develop` |

On both branches GitLab also builds and tags `solr` when a push changes
`Dockerfile.solr.coolify`, `docker/security/solr-library-patches.tsv` or
`docker/security/patch-solr-libraries.sh`. The deployment waits for that job
to succeed when present. Other pushes leave the Solr tags unchanged. The
Quality suite checks the EXT:solr reference in `composer.lock` against the
Dockerfile on every push to `main`.

For initial Compose setup, a shared `LAB_IMAGE_TAG` requires both images
to exist at that tag. To publish both for a specific revision, run the
manual image jobs from a branch pipeline started in GitLab. Routine web
rollouts only pull the web revision.

Work on `develop` (or a feature branch merged into it) and merge `develop`
into `main` to go live. The images live in
`gitlab.webconsulting.at:5050/extensions/webconsulting-typo3-lab/{web,solr}`.

### Automatic Lab staging

After production passes its release checks, `sync-staging` merges the verified
commit into `develop`. The Lab project bot pushes a normal two-parent merge.
That push builds the staging images and runs `deploy-staging` in the **develop
pipeline**. Other pushes to develop only build images. Keep Coolify auto-deploy
off. The deployment shares the image-build lock and verifies the registry
digest, branch head, live release, Coolify target and resulting revision. It
checks container health, the password challenge and the noindex header. T3 Ops
imports the updated inventory on its regular five-minute cycle.

Keep the staging Compose file, host rules and Basic Auth on develop. Staging
keeps its own database, uploads and search indexes. Startup applies extension
setup. Mail goes to mbox. Never copy production data as part of this job.

Use protected, masked, hidden GitLab variables with expansion disabled.
Scope `LAB_SYNC_TOKEN` to `staging-sync` (Lab project access token, Developer,
`write_repository` only). Scope `LAB_STAGING_UUID` and `LAB_STAGING_TOKEN_B64`
to `staging` (application UUID and base64 of a Coolify token restricted to
read and deploy on that single application). The [host timer](../docker/staging-rotation/README.md) rotates both tokens every 90 days.

If the live revision changes, the superseded job skips delivery. A conflict
or missing merge base stops the sync. Reconcile develop manually if needed,
preserving staging settings, and retry the sync while that release is live.
If the merge was already pushed, retry the failed job in the develop
pipeline. Check persistent Solr configuration before changing Solr versions.
A staging failure does not roll back production. Disable the two staging
jobs together to suspend syncing.

### Solr dependency reviews

Renovate requires dashboard approval for the Solr Dockerfile and the TYPO3
Solr extension. It opens draft infrastructure merge requests. Keep them out
of routine web dependency merges, including changes to image digests.
Before merging, check the extension and configset pins with
`php Build/Scripts/check-deploy-pins.php` and plan the infrastructure release.

Use a separately reviewed Solr image pinned to the build revision. Under the
rollout lock, identify the serving index, back up the standby and update it
first. Compare each core's index version and document counts by site and type,
verify search in all four languages and keep the previous image for rollback.
Switch traffic only to a verified index. Repeat for the other instance and
check that both now use the same image, with distinct original data volumes.
Verify the serving slot and rollback snapshot before accepting the exact
reviewed change for the web release. Routine deployments still reject any
difference in the protected inputs.

Solr 10.1 moved the text-to-vector parser and processor factory. The image
adapts the two class names in the EXT:solr 14.0.4 configset for fresh volumes.
For an existing 10.0 volume, stop and back up the inactive generation first.
Apply the same two substitutions in its own
`configsets/ext_solr_14_0_0/conf/solrconfig.xml` before starting 10.1. Preserve
each generation's highlighting settings. On downgrade restore the matching
10.0 data and config together. Verify all four cores, including replication
index versions, before switching. DDEV still consumes the original upstream
configset with Solr 10.0.

### Rolling web releases

`deploy-production` sets only `LAB_ROLLING_RELEASE=<job-id>-<full-sha>` in
Coolify. This requests a single-host blue/green swap. The controller reads the
request under a host lock, pulls the registry image and verifies the revision.
It never calls the Coolify Compose deploy endpoint. Keep automatic Coolify
deployments off. Cancel outstanding pre-rollout jobs before enabling the runner.
Do **not** retry a pipeline from before this change or click Redeploy in Coolify.
The Compose web remains stopped after the first cutover. Check the real active
slot with `sync-coolify.sh status` and the public `X-Lab-Release` header.

Install on the lab host as root from reviewed files. Keep the existing lab
network repair timer and Traefik file provider enabled. Use a host Docker
registry pull credential. An image cannot update its own controller.

```sh
cd docker/rolling
install -d -m 700 /var/lib/typo3-lab-rollout/bin
install -m 600 rollout.py reindex.py solr_slots.py schema.php retain_images.py retain_backups.py /var/lib/typo3-lab-rollout/bin/
install -m 700 scheduler-run /var/lib/typo3-lab-rollout/bin/
install -m 644 typo3-lab-{rollout,retention,backup-retention}.{service,timer} /etc/systemd/system/
install -m 644 typo3-lab-scheduler.cron /etc/cron.d/typo3-lab-scheduler
systemctl daemon-reload
systemctl enable --now typo3-lab-rollout.timer typo3-lab-retention.timer typo3-lab-backup-retention.timer
journalctl -u typo3-lab-rollout.service -n 40
```

Every 10 minutes `typo3-lab-retention.timer` removes local `web:<sha>` images
outside the rollback window. It keeps the active and the requested revision
plus the two most recently served ones (`served.json`, since journald rotates
within hours), filled up with the newest builds. It skips a run during a
rollout, a backup or an unhealthy release. An image is only removed when no
container uses it, it has exactly one tag and the registry still holds the
same digest, so a rollback can pull it again. Preview with
`python3 -B /var/lib/typo3-lab-rollout/bin/retain_images.py` (without `--apply`).

Each rollout runs the same cleanup before it pulls the new image, because
back-to-back rollouts hold the lock and starve the timer. With less than 15 GB
free it also drops the two local fallbacks. Treat those as a cache: Coolify's
own cleanup of coolify-01 (05:50 and 17:50 UTC) removes every unused image.
The registry copy is what a rollback relies on.

`typo3-lab-backup-retention.timer` removes pre-change backups below
`/var/backups/typo3-lab/` daily at 06:50 UTC once nothing in them has changed for
seven days. The five newest always stay. To keep one longer, create an empty file
named `KEEP` in its directory. Preview with
`python3 -B /var/lib/typo3-lab-rollout/bin/retain_backups.py`. The nightly lab
backups in S3 and Google Drive are separate and unaffected.

`/etc/cron.d/typo3-lab-scheduler` calls `scheduler-run` every minute. It runs the
due TYPO3 Scheduler tasks in the active web release and skips the minute while a
rollout or a Solr rebuild is in progress. Cron ignores file names with a dot, so
install the file without its `.cron` suffix. Read the task output with
`journalctl -t typo3-lab-scheduler` (no entries means no task printed anything)
and list the tasks with `/var/lib/typo3-lab-rollout/bin/scheduler-run scheduler:list`.
The same script with `scheduler:suggest` lists the recommended tasks that are
still missing; it only reads.
To pause all tasks, move the file out of `/etc/cron.d`. The daily "Force
Re-Indexing" task of the Astryx site is disabled on purpose: it empties that
site's page index until the next queue run, and the queue worker already picks up
changes every two hours.

`sitepackage:search-statistics:setup` previews the cleanup of
`tx_solr_statistics`. Run it once with `--execute --allow-production` as
`www-data` in the active web container. It creates the daily Scheduler task
`sitepackage:search-statistics:prune` (03:20), replaces the recorded searches
with 100 sample entries and rebuilds the table online. Recording is off while
`RECORD_SEARCHES` in
`packages/site_package/Classes/Search/SearchStatisticsPolicy.php` is `false`.
Once it is `true`, the same task removes the samples and deletes recorded
searches after 30 days.

The previous web keeps serving whilst the next web and workers warm private
caches. Sessions, uploads and Fileadmin stay shared. Database page caches are
keyed by revision. The controller checks six real pages internally and through
a header-restricted TLS preview. Both workers start before the switch.
Traefik watches an atomically replaced file. Failed checks restore the previous
route before cleanup. After a successful observation period the old workers
drain and Apache stops gracefully. GitLab independently verifies five public
HTTP 200 responses with the requested release marker. A CI timeout does not
cancel a pending request. Inspect the host before retrying.

A retry has a new job ID. Roll back by deploying a revert on main or retrying
an earlier **rolling** job with compatible schema. For the one-time bootstrap
only, `rollout.py bootstrap 1-<sha>` accepts a locally prepared image with
tag `typo3-lab-prepared:<sha>` and the matching OCI revision. This path is
never selected by the timer. If `transition.json` remains after a crash, stop
the timer, check both slots against the actual route, health, release header
and active.json, then complete or revert the switch and drain only the
inactive slot before archiving the transition file and restarting the timer.
Never remove a data volume.

MariaDB, Solr and proxy stay running. The controller blocks changed Compose
and Solr inputs and pending schema changes. Apply reviewed, backwards-compatible
additions before deployment, defer removals until the rollback window closes.
Runtime environment changes, migrations, extension setup, pack updates,
cleanup and log rotation require separate maintenance. The controller copies
the current web environment rather than reading new secrets from Coolify.
This procedure does not provide redundancy for host or database failures.

The web image is built with kaniko on the shared runner, without a Docker
daemon. Kaniko ignores the BuildKit `--mount` secrets in `Dockerfile.coolify`,
so the job writes `IN2CODE_PACKAGIST_TOKEN` and `GITLAB_EXTENSIONS_READ_KEY`
(protected GitLab CI variables, so only `develop` and `main` build the web
image) to `/kaniko/build-secrets`, which RUN steps can read and kaniko never
stores in a layer. A local `docker buildx build` with `--secret` still works.

Access the pipeline needs:

- `COOLIFY_DEPLOY_TOKEN_B64`: protected, masked GitLab variable, base64 of a
  Coolify API token with read and write for application settings.
- `COOLIFY_URL` and `COOLIFY_APP_UUID`: GitLab variables (protected, scoped to
  the production environment) with the Coolify base URL and the lab
  application's UUID; `Build/Scripts/gitlab-deploy.sh` stops when one is
  missing.
- Coolify reads `docker-compose.coolify.yml` from GitLab with the deploy key
  `typo3-lab-gitlab-deploy-key`, and coolify-01 pulls the images as the GitLab
  user `coolify-registry-pull` (Reporter).

GitLab mirrors `main` and `develop` to the public GitHub repository (push
mirror with a write deploy key, protected branches only, divergent refs kept).
There the Quality workflow runs the test suites, and `deploy-production` first
runs `Build/Scripts/wait-github-quality.sh`: it deploys only when both Quality
jobs passed for exactly this commit, and stops on a failure or after 40
minutes. Push to GitLab, not to GitHub; GitHub is a mirror.
Confirm the deployed commit with `Build/Scripts/sync-coolify.sh status`.

### Site health for T3 Ops

EXT:t3ops (`packages/t3ops`, copied from the T3 Ops repository, change it there)
answers T3 Ops through a signed API below `/_t3ops/v1/` and shows editors one
Site Health screen. Use only `webconsulting/t3ops` for TYPO3 monitoring.
The signed API and its worker replace the legacy eID and the optional Kuma
CLI adapter. Keep external uptime probes in place. Configure the following
for each environment separately.

1. The pairing. T3 Ops, site → Settings → Connection shows a site ID and a
   public key. Write them as `www-data` to the secrets volume, mode 600:
   `{"id": "…", "key": "…", "scopes": "read,metrics,run"}` in
   `/run/typo3-secrets/t3ops.json`. `config/system/additional.coolify.php` reads
   the file on every request and command, so no restart is needed. Delete it to
   end the connection. Live and staging each need their own.
2. The worker. The host runs it every minute for live and staging:

```sh
install -m 700 docker/rolling/t3ops-work /var/lib/typo3-lab-rollout/bin/
install -m 644 docker/rolling/typo3-lab-t3ops.cron /etc/cron.d/typo3-lab-t3ops
/var/lib/typo3-lab-rollout/bin/t3ops-work live t3ops:status
journalctl -t typo3-lab-t3ops -t typo3-lab-t3ops-staging
```

The first release with the extension adds the tables `tx_t3ops_result`,
`tx_t3ops_run`, `tx_t3ops_nonce` and `tx_linkvalidator_link`. The rolling release
refuses to start before they exist, so create them on live first.

### Initial Compose setup only

The following full-stack startup behaviour applies to initial provisioning.
Rolling web slots instead use the isolated cache, mandatory warmup and schema
checks above. The former direct deployment command is disabled.

On start the container also drops the `pages` cache group
(`TYPO3_FLUSH_PAGE_CACHE=0` to skip). Rendered pages are cached in the database,
which is a persistent volume, so without this a new image keeps serving the
previous one's HTML and a template fix deploys successfully while changing
nothing visible. Only that group is dropped: the system caches stay warm, so a
deployment does not send every worker off to rebuild TCA and the DI container
at once.

As the last command-line step before Apache serves, the container builds the
system caches (`cache:warmup --group system`: DI container, `ext_localconf`, TCA
and the ~300 MB TCA schema; 13 s, 828 MB peak). Without it the first visitors'
requests rebuild the schema themselves, several at once, each 8–9 s and up to the
2 GB `memory_limit`. If the warmup fails the container does not start
(`TYPO3_CACHE_WARMUP=0` skips the step in an emergency). Added 2026-12-05.

On start the container also rotates any log in `var/log` over 50 MB
(`TYPO3_LOG_MAX_BYTES`), keeping one previous generation as `.log.1`. TYPO3's
FileWriter appends forever and nothing else rotates it, so the main log had
reached 239 MB — large enough to be slow to search and unpleasant to read.

Rolling releases skip that step, because the previous web still writes to the
shared `var/log`. The host rotates there instead: once a day, every log over
50 MB, two compressed generations. Install or update the rule with

```bash
install -m 644 docker/rolling/typo3-lab-logs.logrotate /etc/logrotate.d/typo3-lab-logs
logrotate -d /etc/logrotate.d/typo3-lab-logs
```

Between 15 and 20 December 2026 nothing rotated, and the deprecation log grew to
18 GB: EXT:solr triggers one notice per facet option and crawlers follow every
facet link. That filled the disk on 18 December and stopped a release on
19 December. Production therefore no longer writes the deprecation log
(`config/system/additional.coolify.php`); DDEV still does.

On start the container clears `var/cache/code` and runs `extension:setup`. Both
exist because `var/` is a persistent volume: a new image otherwise inherits the
compiled dependency-injection container from the old one, and new code arrives
against an unmigrated database. Set `TYPO3_RUN_SETUP=0` to skip the migration
step. A failed migration is logged and the container still serves, so the
problem is visible in both the logs and the site rather than hidden behind a
boot loop.

On start the container also prepares the Lufox AI Chat
([ai-chat.md](ai-chat.md)): it writes the chat's task uid into `settings.php`
(`sitepackage:seed-ai-stack --settings-only`, `TYPO3_CHAT_SETTINGS=0` to skip),
would run `ai-chat:cleanup --delete-after-days=90` if `TYPO3_CHAT_CLEANUP`
were 1 (compose defaults it to 0: its first run deletes the archived
conversations older than 90 days; see [ai-chat.md](ai-chat.md)), marks the chat
turns that the last stop interrupted as failed
(`sitepackage:ai-chat:release-interrupted`, `TYPO3_CHAT_RELEASE=0` to skip),
and last starts `TYPO3_CHAT_WORKERS` (default 2, `0` for none) supervised loops of
`ai-chat:worker`: the chat cannot start a PHP process from a mod_php request.
There is no cron daemon in the container: the host runs the Scheduler, see
"Rolling web releases". At start nothing can be mid-turn. The start also runs
`agentnexus:cleanup`
(`TYPO3_AGENTNEXUS_CLEANUP=0`), the data-only upgrade wizards named in the
entrypoint (nr-llm's trust zone, API timeout and embedding sizes,
nr-mcp-agent's approval notice, `nrMcpAgent_migrateMessagesToTable` and, after
it, `nrMcpAgent_lastMessageTime`), plus the "done" mark for nr-llm's
`nrllmAdr214SkillVersionDigest`, which must never run here
(`TYPO3_RUN_WIZARDS=0` skips all of them), and `language:update` for the core language packs named in
`TYPO3_LANGUAGE_PACKS` (default `de`; `TYPO3_LANGUAGE_UPDATE=0` to skip), so
the backend is German in full rather than only where extensions ship their own
labels.

Every switch named in this section is declared in `docker-compose.coolify.yml`.
That matters: Coolify injects only what the compose file declares, so a variable
set in its interface without a matching line there never reaches the container.

Dropping columns is deliberately not automatic. Run it only after any upgrade
wizard that reads the old data has finished — in particular nr-mcp-agent's
`nrMcpAgent_migrateMessagesToTable`, whose input is the `messages` column it
would remove. The tables of the removed `webcon_ai_assistant`
(`tx_webconaiassistant_*`, `cache_webcon_ai_assistant_tools*`) and the old
`tx_nrmcpagent_mcp_server` wait for the same deliberate cleanup.

Two things to check after a deploy that changes the Solr image: the cores are
created from the configsets that image serves, so a version change usually means
recreating and reindexing them. `Build/Scripts/check-deploy-pins.php` guards the
matching version; it does not reindex.

## Dependency refresh on 2026-10-23

The lab requires PHP 8.5 and TYPO3 14.3.10. Production remains on the tested
PHP 8.5.12 and MariaDB 11.8.9 images; the Composer build stage now uses 2.10.3.
Additive extension setup and language updates are enabled again for dependency
refreshes. Data upgrade wizards, chat retention jobs and audit-chain migration
remain explicit operations.

Desiderio 4.24.3 updates HugeIcons from 4.2.0 to 4.3.5. Its append-only map
preserves all 6,156 published icon mappings, including the 32 names removed
upstream. New icons spill into a second BMP font instead of exceeding the
first font's capacity. Canonical contour ordering makes the two WOFF2 files
reproducible across macOS and Linux. For geometrically unchanged legacy icons,
the build retains the published contour order to preserve raster output too;
changed and new glyphs keep their updated outlines. Strict Linux pixel tests
cover the published reference samples.
Skillflow 1.9.4 replaces Fractor's abandoned contracts dependency with a tested
compatibility package maintained inside Skillflow's development tooling;
normal Composer auditing remains enabled.

Powermail 14.0.3.8 and the Conditional v14 branch (our forks, replaced by
in2code's Powermail 14.2.0 and Conditions 14.0.1 on 2026-11-20) contained every
current public 13.x fix. The nr-llm 0.41.3 / nr-vault 1.1.0 update preserves the existing vault
schema, secret format and key material. Do not initialize or rotate the vault
as part of deployment.

The lab uses the original NR Vault inventory check. Its missing count includes
identifiers that were deleted after creation. Review the audit history before
drawing conclusions about a missing row. Removing the earlier diagnostic
customization requires no change to credentials, audit rows or keys.

Run [the inventory comparison](../Build/Scripts/check-vault-inventory.sql)
in a dedicated read-only MariaDB session against the same database as
`vendor/bin/typo3 vault:doctor --format=json`. It returns counts and audit
UID ranges without printing secret names or values. Compare `missing` with
the native finding. A failed create alone does not establish that a row
ever existed. A successful delete explains an absence only if it follows
the last successful create. A later re-creation or a failed delete leaves
the case open. Soft-deleted rows still count as present.

For each unexplained absence, compare the last recorded use with a trusted
backup from that period in an isolated environment. Verify the owner and
whether the credential is still intended to work before recovery. Never
insert placeholder records or remove audit entries to clear a finding.

Full audit-history verification requires an existing authorized reviewer with
`audit.view`; the configured technical provisioner has no such grant. The
historical mixed-epoch and key-provider warnings need separate reconciliation.
Do not re-sign an unexplained audit chain or rotate keys as part of this source
deployment. Verify the complete chain and anchor first, preserve the original
evidence, then review any HMAC migration as a separate maintenance action.
Use `vendor/bin/typo3 vault:audit-verify --as-auditor --format=json` with
the configured reviewer. A continuous sequence of UIDs and matching links
alone cannot authenticate the records. Stop if verification fails or
`vendor/bin/typo3 vault:audit-migrate-hmac --dry-run` refuses migration.
Keep the original database, signing-key history and corresponding anchor
backups available for the investigation. Do not grant the CLI broad access.

The Records List and Blog demos had stale `tx_desiderio_h1_sronly` flags while
providing no authored H1. Restore only those two page settings, through
DataHandler, after reviewing the preview:

```bash
vendor/bin/typo3 sitepackage:restore-feature-headings
vendor/bin/typo3 sitepackage:restore-feature-headings --apply
php Build/Scripts/check-database-schema.php
```

The command verifies the site, selected records, DataHandler errors and stored
values. It leaves authored-hero pages alone. The existing browser regression
suite checks the visible headings on desktop and mobile.

## Synchronize data

Inspect both environments without changing data:

```bash
Build/Scripts/sync-coolify.sh status
```

Replace Coolify data with the local DDEV database and fileadmin:

```bash
Build/Scripts/sync-coolify.sh push --confirm
```

Replace local DDEV data with the Coolify database and fileadmin:

```bash
Build/Scripts/sync-coolify.sh pull --confirm
```

Both directions create a backup before replacing data. Coolify backups are
stored below `/var/backups/typo3-lab/` on the server. Pull operations create a
DDEV database snapshot and a fileadmin archive below
`.tarballs/coolify-sync/`.

The push operation also transfers the existing TYPO3 encryption key so
encrypted values in the imported database remain readable.

## Solr indexing

Before cutover, the candidate renders a Desiderio search in all four languages
serially. Check the per-language timings in the rollout service journal.

Run on the production host as root, outside the serving container. The lab
controller, backups and indexing share a non-blocking lock. Retry after the
current operation finishes. Use a persistent terminal session for long rebuilds.

```sh
cd /var/lib/typo3-lab-rollout/bin
python3 -B reindex.py --check                    # queue and core counts only
python3 -B reindex.py --pending                  # process queued changes and verify
python3 -B reindex.py --index --site=505         # rebuild one site and verify
python3 -B reindex.py --index                    # all sites on standby, validate, switch
python3 -B reindex.py --rollback                 # previous verified generation, once
```

The **unfiltered** `--index` builds in parallel with live searches. Each PHP
request pins all four languages and both endpoints to one generation. Blue
is the original Compose service. Green runs the same immutable Solr image on
the private network with a separate data volume, no published port, restart
unless stopped and a second 1536 MiB memory limit. Keep both services running.

Install `solr_slots.py` and `reindex.py` next to the matching `rollout.py` under
the rollout lock. Deploy the application with LabConnectionManager before
the first switch. Once per new host run `python3 -B reindex.py --provision`
and wait for `docker inspect -f '{{.State.Health.Status}}' typo3-lab-solr-green`
to report healthy. Never replace or clean up the serving volume. When changing
Solr images or schemas, coordinate both generations and verify compatibility
before a new build. Before reverting to a pre-switch application release,
ensure blue is serving and current.

The worker and each child must agree on the inactive generation. After indexing
the controller rechecks every queue. It then runs `sitepackage:research` on
the standby to rebuild the Research Atlas under its own German site hash.
This step runs without seeding, moving pages or refreshing external sources.
The controller compares live and candidate counts per
language, site and record type. Missing sites, losses over 10% in any type
or changes to the serving index stop publication. Review intentional removals
before adjusting thresholds. A single atomic rename of `solr-slot` on the
existing read-only application mount selects all cores. Failed search probes
restore the previous value. The rollback snapshot is valid only until the
next full build and only if the previous index remains unchanged. A rollback
can hide edits made since cutover. Reconcile those edits with a new full run.

A full rebuild needs a quiet deployment window. Allow at least 90 minutes
before the next host reboot check. The controller reads the systemd timer
and refuses to start too close to it or while the check is active. It leaves
the host update schedule unchanged. After a host restart check both Solr
services and run the entire build again. A partial standby is never published.

TYPO3's database queue is shared. Schedule a quiet window for edits, avoid
other index writers and repeat the entire `--index` after an interrupted build.
Use `--pending` for normal queued edits. It cannot discover direct SQL changes.
Scoped `--site` and `--only` rebuilds still replace matching documents **in
place** and may temporarily omit results. For uninterrupted search use
the unfiltered rebuild. Flush only the pages group after content changes
(`cache:flush --group pages`). A full cache flush forces concurrent Apache
workers to recompile the system caches.

EXT:solr renders uncached pages inside the PHP CLI. On 21 December 2026 the
web cgroup reached 5.5 GiB during a rebuild and Linux killed two Apache
processes. The indexer now uses the active image with a private cache, a
2304 MiB memory limit and 1.5 CPUs. It never serves traffic or runs migrations.
System caches warm in a separate process. The queue manager runs at most
50 items per PHP worker, sequentially, so rendering state cannot accumulate
over the entire site.
Docker removes the temporary container and its cache on exit.

## Memory: why Apache is capped at six workers

The host has 15.6 GB since 2026-09-20 (7.7 GB before, which is what the incident
below happened on) and is shared with Redmine, Coolify and other services. A
TYPO3 worker here is unusually large: `memory_limit` has to be 2G because
compiling the ~250 MB TCA schema exceeds 768 MB, and under mod_php a worker that
has rendered one request keeps 500–700 MB resident (1.2 GB while compiling).

On 2026-09-19 Apache was still on prefork's defaults — up to 150 workers, never
recycled. Seventeen workers held 3.1 GB, swap filled, load reached 188, and the
kernel OOM-killed Apache children and Solr's JVM in a loop (Solr restarted 13
times) until the host rebooted. Because nothing capped the container, the OOM
was global: it took every other service on the host down with the lab.

Three bounds now prevent a repeat:

- `docker/coolify/apache-mpm.conf` limits prefork to
  `APACHE_MAX_REQUEST_WORKERS` (default 6) and recycles each worker after
  `APACHE_MAX_CONNECTIONS_PER_CHILD` (default 500) connections. Both can be
  overridden in Coolify's environment, because `docker-compose.coolify.yml`
  declares them; until 2026-09-20 it did not, and the override never arrived.
- `mem_limit: 5632m` with an equal `memswap_limit` on the `web` service. A
  runaway now ends with the kernel killing one worker inside the container,
  which Apache respawns, instead of swap-thrashing the whole host.
- `mem_limit: 1536m` on `typo3-solr`. Solr took 32 of that day's OOM kills and
  caused none of them: with no ceiling it was merely the largest process on the
  host when Apache ran away. Its heap is fixed at 1g and the JVM sits at about
  1.25 GB resident, so the limit is headroom rather than a squeeze — but raise
  it together with `SOLR_HEAP`, never the heap alone.

The first version of these bounds was five workers and 4g. That contained the
lab without protecting the host: 4g plus Solr plus MariaDB is about 5.5 GB of a
7.7 GB machine whose other stacks hold limits summing to 11.6 GB, so the lab
could still squeeze Redmine before reaching its own ceiling. Three workers and
2560m left the rest of that host real room, at a price: a CLI run that compiles
the TCA (~1.2 GB) did not fit beside three resident workers.

With 15.6 GB the bounds are six workers and 5632m: 6 x ~700 MB is 4.2 GB, plus
1.2 GB so that one such CLI run fits while every worker is resident. Idle, the
whole lab needs about 1.2 GB and everything else on the host about 2 GB.

Workers x ~700 MB plus one CLI run must stay under `mem_limit`. The entrypoint's
`extension:setup` runs before Apache starts, so it never stacks on the workers.
Raise workers and limit together or not at all. Each deploy
also builds the image on this same host, so many deploys in a row cost memory
twice — batch changes rather than deploying every commit.

If the site turns slow and `status` shows the containers healthy, check the
host before deploying again:

```bash
ssh "$TYPO3_LAB_REMOTE_HOST" 'uptime; free -m; ps -C apache2 -o rss= | awk "{s+=\$1} END {print s/1024 \" MB in apache2\"}"'
```

`apache2ctl graceful` inside the web container reaps bloated workers without a
restart.

The `database` service carries `mem_limit: 1024m` for the same reason. Its buffer
pool is 384 MB, because the database is about 320 MB of data and index and at
the 128 MB default it could not stay in memory. The measured high-water mark of the `web` cgroup is
2370 MB — measured under the earlier 2560m limit, 93 % of it — and it was reached in the two minutes after a
deploy, while three cold workers each compiled the TCA. Steady state is around
500 MB. The margin is in normal operation, not in a rebuild: a worker killed
inside the container right after a deploy is the limit working, not a fault.

Every deploy also leaves about 3 GB of images on the host. Ten deploys on
2026-09-19 took the disk from 68 % to 91 %, and six on 2026-10-10 took it to
99 %. Check `df -h /` along with `free -m` before a run of deploys.

The host keeps the **last three deployed versions** (a version is the `web` and
the `typo3-solr` image of one commit) and nothing older:

- The application's "Docker images to keep" is **6**, not 3. Coolify 4.4.6 counts
  images, sorts both services' images together by date and, for a Compose
  application, counts the running one too, so 6 images are 3 versions.
- Coolify applies that retention only in its nightly Docker cleanup (02:00 UTC,
  when the disk is at least 75 % full). Web rollouts do not trigger global
  image cleanup on the shared host.

Freeing disk by hand: delete only lab versions older than the newest three, plus
`docker builder prune -f`. Never delete other projects' images or volumes.

## Response headers

`docker/coolify/apache-security.conf` sets HSTS, `X-Content-Type-Options`,
`X-Frame-Options: SAMEORIGIN`, `Referrer-Policy` and `Permissions-Policy` on
every response and reduces the banner to `Server: Apache`. They are set in
Apache's `always` table to cover redirects and error pages. TYPO3 manages the
Content Security Policy per site.

## Frontend editing

A shared workspace preview leaves an `ADMCMD_prev` cookie. Core can use that
cookie to replace an authenticated backend user with a preview-only user,
which the visual editor correctly refuses. Authenticated frontend editing
requests therefore use Core's `ADMCMD_prev=IGNORE` request option before
workspace preview runs. This keeps the editor's current user and workspace;
the cookie and normal shared-preview tabs are unchanged.

## Jev API token

The TypeSafe (Jev) token lives in nr-vault as `typesafe_api_key`, owned by the
non-login backend user `vault_provisioner` and readable by the frontend, which
is where Powermail's conditions and routing ask for it. `docker-compose.coolify.yml`
does not pass it to the container, and nothing reads it from the environment
while the vault has it. Coolify, however, writes every variable of the
application into a generated `.env` and loads that file into every service
(`env_file`), whatever the compose file lists — so a `TYPESAFE_API_KEY` kept in
Coolify's variable list shows up in the web, Solr and MariaDB containers all the
same, unused. Deleting it from Coolify is the only way to take it out of them;
it was kept on purpose on 2026-09-26. nr-vault keeps `allowCliAccess` off on the
server, so commands that touch the secret run `--as-provisioner`.

Check it:

```bash
ssh "$TYPO3_LAB_REMOTE_HOST" 'docker exec -u www-data $(docker ps -qf label=at.webconsulting.stack=typo3-lab -f label=com.docker.compose.service=web) vendor/bin/typo3 webcon-jev:ping --as-provisioner'
```

Replace it by handing the new key to the one import command, never to the
container's environment. `read -s` keeps it off the screen and out of the shell
history, and the remote side passes it to `docker exec` through the client's
environment, so it never appears in a process list either:

```bash
read -rs KEY && printf %s "$KEY" | ssh "$TYPO3_LAB_REMOTE_HOST" 'TYPESAFE_API_KEY=$(cat) docker exec -u www-data -e TYPESAFE_API_KEY $(docker ps -qf label=at.webconsulting.stack=typo3-lab -f label=com.docker.compose.service=web) vendor/bin/typo3 webcon-jev:token:import --as-provisioner --force'; unset KEY
```

`webcon-jev:vault:setup-provisioner` creates the provisioner if a database
without it is ever deployed. `provisioningBeUserUid` in
`config/system/settings.php.example` names it for nr-vault's own commands;
webcon_jev finds it by name when that uid goes stale.

## Security image persistence (22 October 2026)

The production Compose default matches the tested PHP 8.5.12 trixie base. MariaDB remains 11.8.9 with the same command, configuration and data volume, pinned to the OS-updated build in the primary host registry. The immutable database image has a successful exact-image scan with no HIGH/CRITICAL findings. A source deployment must retain this pin until a replacement has passed scan, restore, and live database checks; the stock 11.8.9 image reintroduces outdated OS packages. This registry is available on the production Coolify host; another host must mirror the exact image before deploying. Official Coolify images are unchanged.
