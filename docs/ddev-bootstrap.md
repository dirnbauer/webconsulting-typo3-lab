# DDEV bootstrap and backups

A fresh checkout needs a matching database dump and Fileadmin archive from the
lab maintainer. Neither artifact is committed: `dump.sql.gz` and `.tarballs/`
are ignored. Keep the two exports together so TYPO3 file references match the
physical files.

| Artifact | Local path |
|---|---|
| Database export | `dump.sql.gz` |
| Matching Fileadmin export | `.tarballs/fileadmin.tar.gz` |

The [historical v1.2.0 Fileadmin archive](https://curt.at/downloads/typo3-lab/fileadmin-v1.2.0.tar.gz)
belongs to that old demo snapshot. It is not a replacement for the matching
archive of the current database.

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

`additional.php` is copied before the first `ddev start`: DDEV would otherwise
write its own, and that one lacks the last line, which reads the WorkOS keys
from the environment the way production does. With access to production
(`TYPO3_LAB_REMOTE_HOST`), give the lab the same WorkOS keys:

```bash
Build/Scripts/pull-secrets-from-production.sh   # writes .ddev/config.secrets.local.yaml (0600, git-ignored)
ddev restart
```

Without it the lab boots all the same; only the WorkOS sign-in stays inactive.
Where every secret lives: [Coolify deployment](coolify-deployment.md#secrets-where-they-live).

Open `https://webconsulting-typo3-lab.ddev.site/typo3/`. The supplied local demo
account is `admin` / `Demo123*`. PHP 8.5, Node.js 26.12.1 and the DDEV services are
configured in `.ddev/config.yaml`. DDEV 1.25.4 or newer is required.
The build uses npm 12.2.1 on the host, CI and DDEV.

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

## Published snapshot

`dump.sql.gz` and `.tarballs/fileadmin.tar.gz` stay private, and
`Build/Scripts/make-bootstrap-pair.sh` exports that pair in one run.

> **The public download is withdrawn (2026-12-05).** `install.txt` and
> `db-public.zip` were removed from `fileadmin/_downloads` on the live site and
> locally; the lab is clicked through online, and a copy or a demonstration is
> available on request. `/downloads/` now says exactly that
> (`Build/Scripts/lib/downloads-page.json`) and links to the callback form, as
> the product pages' "Book a call" buttons do. The scripts below stay so the
> offer can come back in a protected form; do **not** run
> `make-public-snapshot.sh` followed by `sync-coolify.sh push`, or
> `sync-coolify.sh publish-snapshot`, unless that offer is back.

What could be handed out is a different artifact, built by
`Build/Scripts/make-public-snapshot.sh`:

```bash
Build/Scripts/make-public-snapshot.sh
```

It writes `db-public.zip`, `fileadmin-public.zip`, `snapshot-readme.txt`
and a copy of `Build/Scripts/install.sh` (published as `install.txt`) into
`public/fileadmin/_downloads/`, which the *Downloads* page (`/downloads/`)
linked to until 2026-12-05. `public/fileadmin` is a bind mount rather than part of the Mutagen
sync, so serving 350 MB from there costs the file watcher nothing.

Those extensions are deliberate, and they dodge two separate Apache rules.

TYPO3's shipped `public/.htaccess` denies `.sh` and `.sql*` from the document
root, and that file travels with the repository while the basic auth that would
justify an exemption does not — so the artifacts are named to clear the stock
rule instead of weakening it. The installer runs with `bash install.txt`.

Zip rather than `.tar.gz` because Apache's stock `AddEncoding x-gzip .gz .tgz`
makes it serve any `.gz` with `Content-Encoding: gzip`. HTTP clients then
transparently decode it, so a browser saves a file called `db-public.tar.gz`
that is really a plain tar and `ddev import-db` rejects it — the first
published snapshot had exactly that defect. A `.zip` carries no
`Content-Encoding`, arrives byte-for-byte, and both `import-db` and
`import-files` read it. The archives are built with PHP's `ZipArchive`
(`Build/Scripts/lib/make-zip.php`) rather than the `zip` command, because the
production image is `php:8.4-apache` and ships `unzip` and the PHP zip
extension but no `zip` binary.

Every table whose name matches `vault|secret|token|credential|oauth|identity|
payment_log|_provider$`, both user tables and the log and history tables, keeps
its structure and ships with no rows; a single `admin` / `Demo123*` account is
inserted in their place. Matching on the name means a credential table added by
a future extension is stripped by default instead of silently shipping. Verify
before publishing:

```bash
tar -xzOf public/fileadmin/_downloads/db-public.tar.gz db-public.sql \
  | grep -c "INSERT INTO \`be_users\`"
```

One INSERT is expected: the demo administrator.

The deployed lab is behind HTTP basic auth (`<Location />` in
`docker/coolify/apache-vhost.conf`), but that block lets the addresses in
`TYPO3_LAB_ALLOWED_IPS` and the Poppy protocol paths through without a login.
Until 2026-12-06 that exception covered `/fileadmin/_downloads/` too, so an
allow-listed address fetched old snapshot files without credentials while the
page said the downloads asked for them. The vhost now denies
`/fileadmin/_downloads/` to everyone (`Require all denied`, a `<LocationMatch>`
after the `<Location />` block); if the offer comes back, that line becomes
`Require valid-user`, without the allow-list. `public/.htaccess` is
untouched: an earlier version of this carried an exemption for the download
path, which worked but only stayed safe as long as that `<Location />` block
existed, and it is the `.htaccess` that ships with a clone, not the vhost.

Worth knowing if that ever gets revisited: a grant in the vhost cannot lift a
deny written in `.htaccess`. Authorization from `.htaccess` is merged last, and
a `<Location>` grant does not override it — verified by testing, where a
`<Location>` *deny* took effect immediately while a `<Location>` *grant* on the
same path stayed 403. The exemption can only live in `.htaccess`, or not exist.

`public/fileadmin` is git-ignored and a deployment ships code only, so neither
the artifacts nor the *Downloads* page record travel with a push. For the live
site there is a matching command that builds the snapshot from the **live**
database and fileadmin, on the server:

```bash
Build/Scripts/sync-coolify.sh publish-snapshot --confirm
```

It reads production and writes only inside `public/fileadmin/_downloads`, so it
adds the downloads without touching existing content — unlike `push`, which
replaces the production database wholesale. The sanitiser matches table names
using the same pattern as the local script, because both source
`Build/Scripts/lib/public-snapshot.sh`; the rule that decides what is safe to
publish is defined once, in that file.

Both scripts refuse to build while
`vendor/bin/typo3 sitepackage:addresses:anonymise --dry-run` reports selected
address records, or while that command is missing: until 2026-12-06 the row
filter kept the address records of every page but one, real people's among
them, so a snapshot is built only from a database whose addresses are
fictional. Run the command without `--dry-run` first.

Sanitisation is checked against the *local* database, whose demo content is
known to be synthetic. Before announcing the links, confirm the published dump
from the live site carries exactly one `INSERT` — the demo administrator — and
satisfy yourself that the remaining live content is meant to be public:

```bash
# only once the vhost serves the folder again (Require valid-user)
curl -u lab:PASSWORD -fsSLO \
  https://typo3-lab.webconsulting.at/fileadmin/_downloads/db-public.zip
unzip -p db-public.zip db-public.sql | grep -c "INSERT INTO .be_users."
```

The *Downloads* page itself is a database record and exists only in DDEV; the
live site needs it created there, or brought over by a deliberate data move.
