# DDEV bootstrap and backups

> **Install your own copy:** the sanitised database, the files and an
> installer are public downloads. Follow
> [Public lab copy](#public-lab-copy-installer-database-and-files) below:
> `curl -fLO https://typo3-lab.webconsulting.at/fileadmin/_downloads/install.txt && bash install.txt`.

The rest of this page covers the private pair. A maintainer's checkout uses a
matching database dump and Fileadmin archive with the full data. Neither
artifact is committed: `dump.sql.gz` and `.tarballs/` are ignored. Keep the two
exports together so TYPO3 file references match the physical files;
`Build/Scripts/make-bootstrap-pair.sh` exports both in one run. The pair
carries accounts, credentials and application data: never publish it.

| Artifact | Local path |
|---|---|
| Database export | `dump.sql.gz` |
| Matching Fileadmin export | `.tarballs/fileadmin.tar.gz` |

## First-time setup

After cloning the repository and obtaining both artifacts:

```bash
cp config/system/settings.php.example config/system/settings.php
cp config/system/additional.php.example config/system/additional.php
ddev start
ddev composer install
ddev npm ci
ddev import-db --file=dump.sql.gz
ddev import-files --source=.tarballs/fileadmin.tar.gz
ddev typo3 extension:setup
Build/Scripts/rotate-install-tool-password.sh   # this install's Install Tool password, into a 0600 file under .tarballs/
ddev vite build
ddev typo3 cache:flush
ddev exec Build/Scripts/runTests.sh -s ci -p 8.5
```

Copy `additional.php` before the first `ddev start` so TYPO3 loads the lab's
download settings and reads the WorkOS keys from the environment. On existing
checkouts, keep local changes and make sure `config/system/additional.php`
includes `require __DIR__ . '/secure-downloads.php';` as shown in the example.
Secure Downloads reads its settings early in startup. This keeps public images
and PDFs on permanent URLs while member files use the protected storage.

With access to production (`TYPO3_LAB_REMOTE_HOST`), give the lab the same WorkOS keys:

```bash
Build/Scripts/pull-secrets-from-production.sh   # writes .ddev/config.secrets.local.yaml (0600, git-ignored)
ddev restart
```

Without it the lab boots all the same; only the WorkOS sign-in stays inactive.
Where every secret lives: [Coolify deployment](coolify-deployment.md#secrets-where-they-live).

Open `https://webconsulting-typo3-lab.ddev.site/typo3/`. The supplied local demo
account is `admin` / `Demo123*`. PHP 8.5, Node.js 26.15.1 and the DDEV services are
configured in `.ddev/config.yaml`. DDEV 1.25.4 or newer is required.
The build uses npm 12.2.3 on the host, CI and DDEV.

Run npm inside DDEV. Host-installed native dependencies can make the Linux
build fail with missing Rolldown bindings. `ddev npm ci` reinstalls exactly the
locked dependencies for the container platform.

## Temporary PHP security runtime

The web image upgrades installed PHP 8.5 packages and requires CLI and FPM
8.5.12 or newer. PHP 8.5.12 fixes the October security issues; the separate
`session.upload_progress.enabled=0` setting follows PHP's October 23
recommendation and needs review after the next regular bugfix release.
See the [PHP release notes](https://www.php.net/releases/8_5_12.php) and
[PHP's follow-up notice](https://www.php.net/).

On October 23, Sury's ARM64 repository still offered only PHP 8.5.11, while
AMD64 had 8.5.12. `.ddev/docker-compose.php-security.yaml` therefore runs only
this project's web service on `linux/amd64`, with separate Node and Playwright
binary caches. The database, Solr and other projects keep their platform.
Emulation can make builds and tests substantially slower on Apple Silicon;
this project does not change OrbStack or Rosetta settings. DDEV describes the
[package lag and project image upgrade](https://ddev.com/blog/php2shell-what-ddev-users-need-to-know/).

The October 24 bootstrap image for DDEV 1.25.4 was built on native AMD64 with
[inline cache](https://docs.docker.com/build/cache/backends/inline/) and used
to prime DDEV's local default builder. A normal Compose image build then
reused all 16 `RUN` layers without an explicit cache import and completed in
1.0 seconds. The local image tag
`webcon-typo3-lab-php85-node26-cache:20261024` retains the exported cache for
recovery; importing an image alone does not automatically prime BuildKit.

Unchanged image builds can reuse the primed cache. Base image, Dockerfile or
build argument changes, cache removal, and rebuilds without cache can still
rerun expensive steps under emulation. A fresh machine needs either cache
priming or a first local build; the PHP-only upgrade proof took about 18
minutes. A normal restart stops this project before rebuilding, so plan any
uncached build before restarting the running site.

Remove the temporary Compose override once the native ARM64 Sury packages or
DDEV base image provide PHP 8.5.12 or newer. Keep the Dockerfile's minimum
version check and review the PHP setting against the current advisory. After
either architecture change, run `ddev npm ci` and install Playwright's Chromium
for the container platform before running the browser suite.

Run local browser acceptance with one worker while the web runtime is emulated:

```bash
npm run test:e2e -- --workers=1
```

Parallel requests can exhaust the Poppy interaction's normal assertion budget
under emulation. Keep the assertions unchanged and use native production
acceptance to check the parallel path.

Check both runtimes after rebuilding:

```bash
ddev exec php --version
ddev exec php-fpm8.5 --version
ddev exec php --ri session
```

## Credentials and encrypted data

`config/system/settings.php`, `config/system/additional.php`,
`.ddev/config.local.yaml` and `.ddev/config.secrets.local.yaml` remain local. A
clone used with new credentials must receive its own TYPO3 encryption key:

```bash
openssl rand -hex 48
```

Set that new value as `TYPO3_ENCRYPTION_KEY` in the ignored local DDEV
configuration and restart DDEV. Imported Vault entries cannot be decrypted
with the new key; enter replacement provider credentials through the Vault
backend. WorkOS configuration is described in
[workos-frontend-plugins.md](workos-frontend-plugins.md).

For an intentional migration that must preserve existing credentials, transfer
the original encryption key separately through an approved secret channel.
Never distribute it with the database dump. The dump also contains account and
application data, so it is not a public release asset.

## Export a matching pair

```bash
mkdir -p .tarballs
ddev export-db --file=dump.sql.gz
tar -czf .tarballs/fileadmin.tar.gz -C public/fileadmin .
```

The archive root contains Fileadmin's contents, without another `fileadmin/`
directory. Store the pair privately with its Git revision. Publish or deploy
only through a separately authorized release procedure; see
[coolify-deployment.md](coolify-deployment.md) for the current deployment setup.

## Restore existing local data

Create a database snapshot and preserve current files before replacing them:

```bash
ddev snapshot --name before-import
mkdir -p .tarballs
tar -czf .tarballs/fileadmin-before-import.tar.gz -C public/fileadmin .
ddev import-db --file=dump.sql.gz
ddev import-files --source=.tarballs/fileadmin.tar.gz
ddev typo3 extension:setup
ddev typo3 cache:flush
```

`import-files` replaces the upload directory. For a database-only refresh,
omit that step. To undo a database import:

```bash
ddev snapshot restore before-import
```

After a restore, check `ddev typo3 site:list`, `ddev solrctl list`, and the
quality suite. Demo seed commands are opt-in maintenance tools documented in
the [site-package README](../packages/site_package/README.md); an ordinary
restore does not require reseeding or purging records.

## Public lab copy: installer, database and files

Anyone can install a complete copy of the lab with DDEV. The three downloads
are separate, and the installer fetches the two archives itself:

| Download | What it is | Size |
|---|---|---|
| [`install.txt`](https://typo3-lab.webconsulting.at/fileadmin/_downloads/install.txt) | The installer, a Bash script (source: `Build/Scripts/install.sh`) | about 6 KB |
| [`db-public.zip`](https://typo3-lab.webconsulting.at/fileadmin/_downloads/db-public.zip) | The sanitised database | about 7 MB |
| [`fileadmin-public.zip`](https://typo3-lab.webconsulting.at/fileadmin/_downloads/fileadmin-public.zip) | Images, films and documents | about 1.4 GB |
| [`SHA256SUMS.txt`](https://typo3-lab.webconsulting.at/fileadmin/_downloads/SHA256SUMS.txt) | Checksums of both archives | |

The [Downloads page](https://typo3-lab.webconsulting.at/downloads/) explains
the same in German, English, Hungarian and Chinese.

### Install with the installer

1. Install [DDEV 1.25.4 or newer](https://ddev.com/get-started/) with Docker
   Desktop or OrbStack, and Git. Plan for about 6 GB of free disk space.
2. Optional, for the Powermail forms: export your own in2code Early Access
   token. Without one, the installer removes Powermail before
   `composer install` (`Build/Scripts/lib/drop-powermail.php`); everything
   else works and the forms show a short notice instead.

   ```bash
   export IN2CODE_PACKAGIST_TOKEN=...
   ```

3. Open a terminal in the folder that should hold the lab and run:

   ```bash
   curl -fLO https://typo3-lab.webconsulting.at/fileadmin/_downloads/install.txt
   bash install.txt
   ```

4. Wait 20 to 40 minutes. The installer clones this repository from GitHub,
   gives the copy its own TYPO3 encryption key (`.ddev/config.local.yaml`),
   downloads and checks both archives, starts DDEV, installs the Composer and
   npm packages, creates the search cores, imports the database and the files, runs
   `extension:setup`, rebuilds the reference index, builds the frontend and
   sets a new Install Tool password.
5. Open `https://webconsulting-typo3-lab.ddev.site/typo3/`, sign in with
   `admin` / `Demo123*` and change that password first. The search index
   starts empty: `ddev typo3 sitepackage:solr:reindex --index` fills it.

The token reaches Composer only through the environment of one `docker exec`;
it is not written to `auth.json`, the shell history or any file.

Installer options, all optional:

| Variable | Effect |
|---|---|
| `IN2CODE_PACKAGIST_TOKEN` | Install with Powermail 14 and Powermail Conditions 14 |
| `LAB_PROJECT_NAME` | Another DDEV project name, for a second copy next to an existing one; the site configuration follows the new address (`https://<name>.ddev.site`) |
| `LAB_DOWNLOADS` | Fetch the archives from another URL or a local `python3 -m http.server` |
| `LAB_REPO` | Clone another repository or an absolute local path |
| `LAB_REF` | Install another commit (full ID), branch or tag. The default is the commit the archives were built from; newer code may need newer archives |

Pass a target folder as the first argument: `bash install.txt my-lab`.

### Install by hand

```bash
git clone https://github.com/dirnbauer/webconsulting-typo3-lab.git
cd webconsulting-typo3-lab
git reset --hard 6f031f9ea04100d9c4ea06494b3defa361da1f17   # the version the archives belong to
cp config/system/settings.php.example config/system/settings.php
cp config/system/additional.php.example config/system/additional.php
printf 'web_environment:\n  - TYPO3_ENCRYPTION_KEY=%s\n' "$(openssl rand -hex 48)" > .ddev/config.local.yaml
mkdir -p .tarballs && cd .tarballs
curl -fLO https://typo3-lab.webconsulting.at/fileadmin/_downloads/SHA256SUMS.txt
curl -fLO https://typo3-lab.webconsulting.at/fileadmin/_downloads/db-public.zip
curl -fLO https://typo3-lab.webconsulting.at/fileadmin/_downloads/fileadmin-public.zip
shasum -a 256 -c SHA256SUMS.txt && cd ..
ddev start
ddev exec php Build/Scripts/lib/drop-powermail.php   # only without an in2code token
ddev composer install
ddev solrctl apply                                   # `ddev start` ran before EXT:solr was installed
ddev npm ci
ddev import-db --file=.tarballs/db-public.zip
ddev import-files --source=.tarballs/fileadmin-public.zip
ddev typo3 extension:setup
ddev typo3 referenceindex:update
ddev vite build
ddev typo3 cache:flush
ddev typo3 install:password:set
```

With a token, run `composer install` as in the [quick start](../README.md#quick-start)
instead of the two lines marked for the tokenless install.

### What the copy leaves out

The database is built by `Build/Scripts/make-public-snapshot.sh`, and the rules
live in `Build/Scripts/lib/public-snapshot.sh`:

- **No credentials.** Every table whose name matches the sanitiser pattern
  keeps its structure and ships without rows: Vault secrets, API, MCP and OAuth
  tokens, WorkOS identities, LLM provider credentials, all backend and frontend
  accounts and their sessions. One demo administrator, `admin` / `Demo123*`,
  is added in their place. A skill source with a GitHub token stays out.
- **No personal data.** Form submissions, comments, chat and agent
  conversations, logs and history, search statistics, browser reports and
  rate-limit counters ship empty. Address records must all be fictional, or
  the script refuses to build.
- **Nothing that is not public.** Deleted records, hidden pages with their
  translations, subpages and records, and hidden records on visible pages stay
  out, as do private campaign files, AI chat uploads, personal documents,
  retired brand logos and `_processed_` (TYPO3 rebuilds thumbnails on demand).
- **No reference index.** It repeated addresses from the emptied tables; the
  installer rebuilds it.

### Troubleshooting

| Problem | Fix |
|---|---|
| `A DDEV project called webconsulting-typo3-lab already exists` | Remove the old one with `ddev delete webconsulting-typo3-lab`, or install a second copy with `LAB_PROJECT_NAME=my-lab bash install.txt` |
| `checksum mismatch` | A download was cut off. Delete `.tarballs/` in the new folder and run the installer again; `curl` resumes partial files |
| Composer stops at the GitHub API rate limit | Create a [GitHub token](https://github.com/settings/tokens) without scopes and run `ddev composer config --global github-oauth.github.com <token>`, then `ddev composer install` |
| `composer install` asks for `in2code.repo.packagist.com` | The token is missing or expired; unset `IN2CODE_PACKAGIST_TOKEN` to install without Powermail |
| Docker is not running | Start Docker Desktop or OrbStack, then run the installer again |
| Apple Silicon is slow on the first start | The web image runs as `linux/amd64` for the PHP security release (see above); the first build takes longest |

### Build and publish the copy (maintainers)

```bash
ddev typo3 sitepackage:addresses:anonymise --dry-run   # must report 0 selected
# Set REF in Build/Scripts/install.sh to the commit the archives are built from;
# it must be on GitHub before the installer is uploaded.
Build/Scripts/make-public-snapshot.sh                  # writes public/fileadmin/_downloads/
ddev exec php -d memory_limit=3G Build/Scripts/lib/scan-snapshot.php /tmp/snapshot-pattern.txt /var/www/html/public/fileadmin/_downloads
Build/Scripts/sync-coolify.sh upload-snapshot --confirm
Build/Scripts/sync-coolify.sh publish-downloads-page --confirm
```

`scan-snapshot.php` reads the sanitiser pattern from a file
(`. Build/Scripts/lib/public-snapshot.sh; printf %s "$SNAPSHOT_SENSITIVE_PATTERN"`)
and reports secret-shaped strings, e-mail domains outside its allow list and
rows in tables the pattern empties. `upload-snapshot` copies the five files
into the live `fileadmin/_downloads` and checks the SHA-256 sums there; the
alternative `publish-snapshot` builds the copy from the live database instead
(same rules). After `publish-downloads-page`, translate the page with
`vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=<uid> --allow-production`
in the web container; its memory is `Translations/desiderio/*.d/downloads-lab-copy.json`.

`docker/coolify/apache-vhost.conf` serves `fileadmin/_downloads` and keeps
denying `fileadmin/ai-chat`. TYPO3's stock `.htaccess` denies `.sh` and
`.sql*`, so the installer ships as `.txt` and the dump inside a `.zip`; a
`.gz` would be served with `Content-Encoding: gzip` and saved decompressed.
The archives are built with PHP's `ZipArchive` (`Build/Scripts/lib/make-zip.php`).
