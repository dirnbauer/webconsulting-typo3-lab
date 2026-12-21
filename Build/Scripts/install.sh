#!/usr/bin/env bash
# Install a local copy of the Webconsulting TYPO3 Lab with DDEV.
#
#   bash install.txt [target-directory]      default: ./webconsulting-typo3-lab
#
# What it does, in this order:
#   1. clones the public repository from GitHub, at the version the archives
#      were built from (newer code needs newer archives),
#   2. downloads the sanitised database (db-public.zip) and the matching
#      Fileadmin files (fileadmin-public.zip) and checks their SHA-256 sums,
#   3. starts DDEV, installs Composer and npm packages, imports both archives,
#      builds the frontend and prints the address and the demo login.
#
# Needs: Docker Desktop or OrbStack, DDEV 1.25.4 or newer, Git and curl,
# about 6 GB of free disk space and 20 to 40 minutes.
#
# Powermail 14 comes from in2code's Early Access Packagist and needs a token
# from in2code. With your own token the lab installs completely:
#
#   export IN2CODE_PACKAGIST_TOKEN=...      # optional
#
# Without one, the installer omits Powermail, Conditions, Studio, Femanager
# and their dependent site sets. Powermail forms show as unavailable.
#
# The token only ever reaches Composer through the environment of one
# `docker exec`: it is not written to auth.json, the shell history or any file.
#
# Optional settings:
#   LAB_PROJECT_NAME   DDEV project name (default webconsulting-typo3-lab);
#                      a different name also rewrites the site addresses
#   LAB_DOWNLOADS      where the archives are (default: the lab website)
#   LAB_REPO           repository to clone (default: GitHub)
#   LAB_REF            full commit ID, branch or tag to install instead
set -euo pipefail

DOWNLOADS="${LAB_DOWNLOADS:-https://typo3-lab.webconsulting.at/fileadmin/_downloads}"
REPO="${LAB_REPO:-https://github.com/dirnbauer/webconsulting-typo3-lab.git}"
# The commit db-public.zip and fileadmin-public.zip belong to. Change it
# whenever the archives are rebuilt, to a commit that is already on GitHub.
REF="${LAB_REF:-6f031f9ea04100d9c4ea06494b3defa361da1f17}"
DEFAULT_NAME="webconsulting-typo3-lab"
NAME="${LAB_PROJECT_NAME:-$DEFAULT_NAME}"
target="${1:-$NAME}"

step() { printf '\n==> %s\n' "$*"; }
fail() { printf '\nERROR: %s\n' "$*" >&2; exit 1; }

step "Checking the requirements"
for tool in git ddev curl docker; do
  command -v "$tool" >/dev/null || fail "$tool is required but not installed. See the guide: https://typo3-lab.webconsulting.at/downloads/"
done
docker info >/dev/null 2>&1 || fail "Docker is not running. Start Docker Desktop or OrbStack and run the installer again."
printf '%s' "$NAME" | grep -Eq '^[a-z0-9][a-z0-9-]*$' || fail "LAB_PROJECT_NAME may contain lower-case letters, digits and dashes only."
[ ! -e "$target" ] || fail "$target already exists. Pass another directory: bash install.txt my-lab"
if ddev describe "$NAME" >/dev/null 2>&1; then
  fail "A DDEV project called $NAME already exists. Remove it (ddev delete $NAME) or choose another name: LAB_PROJECT_NAME=my-lab bash install.txt"
fi
if [ -n "${IN2CODE_PACKAGIST_TOKEN:-}" ]; then
  echo "IN2CODE_PACKAGIST_TOKEN is set: installing with Powermail 14."
else
  echo "IN2CODE_PACKAGIST_TOKEN is not set: installing without Powermail, Conditions, Studio and Femanager."
fi

step "Cloning the repository into $target"
git init --quiet --initial-branch=main "$target"
cd "$target"
git remote add origin "$REPO"
git fetch --depth 1 origin "$REF" || fail "Version $REF is not available in $REPO."
git reset --quiet --hard FETCH_HEAD

cp config/system/settings.php.example config/system/settings.php
# Before the first `ddev start`, or DDEV writes its own additional.php without
# the line that reads the WorkOS keys from the environment.
cp config/system/additional.php.example config/system/additional.php

# Every installation gets its own encryption key, in a git-ignored file.
key="$(od -An -N48 -tx1 /dev/urandom | tr -d ' \n')"
cat > .ddev/config.local.yaml <<EOF
web_environment:
  - TYPO3_ENCRYPTION_KEY=${key}
EOF
chmod 600 .ddev/config.local.yaml

if [ "$NAME" != "$DEFAULT_NAME" ]; then
  ddev config --project-name="$NAME" >/dev/null
  # The site configuration names the default address; follow the new one.
  find config/sites -name config.yaml -exec sed -i.bak "s#${DEFAULT_NAME}\.ddev\.site#${NAME}.ddev.site#g" {} \;
  find config/sites -name 'config.yaml.bak' -delete
fi

step "Downloading the database and the files"
mkdir -p .tarballs
fetch() {
  curl -fL --retry 3 --retry-delay 5 -C - --progress-bar -o "$1" "$2" \
    || fail "Download failed: $2"
}
fetch .tarballs/SHA256SUMS.txt "$DOWNLOADS/SHA256SUMS.txt"
fetch .tarballs/db-public.zip "$DOWNLOADS/db-public.zip"
fetch .tarballs/fileadmin-public.zip "$DOWNLOADS/fileadmin-public.zip"
(
  cd .tarballs
  if command -v sha256sum >/dev/null; then sha256sum -c SHA256SUMS.txt; else shasum -a 256 -c SHA256SUMS.txt; fi
) || fail "A download is damaged (checksum mismatch). Delete .tarballs/ and run the installer again."

step "Starting DDEV (the first start builds the images and takes a while)"
ddev start

step "Installing Composer packages"
if [ -n "${IN2CODE_PACKAGIST_TOKEN:-}" ]; then
  COMPOSER_AUTH="{\"http-basic\":{\"in2code.repo.packagist.com\":{\"username\":\"token\",\"password\":\"${IN2CODE_PACKAGIST_TOKEN}\"}}}" \
    docker exec -i -e COMPOSER_AUTH -u "$(id -u):$(id -g)" -w /var/www/html "ddev-${NAME}-web" \
    composer install --no-interaction
else
  ddev exec php Build/Scripts/lib/drop-powermail.php
  ddev composer install --no-interaction
fi

step "Creating the search cores"
# `ddev start` tries this too, but in a fresh clone EXT:solr is not there yet.
ddev solrctl apply

step "Installing npm packages"
ddev npm ci

step "Importing the database and the files"
ddev import-db --file=.tarballs/db-public.zip
ddev import-files --source=.tarballs/fileadmin-public.zip

step "Setting up TYPO3"
ddev typo3 extension:setup
# The snapshot ships without a reference index; TYPO3 rebuilds it from the records.
ddev typo3 referenceindex:update
ddev vite build
ddev typo3 cache:flush
step "Generating this installation's Install Tool password (shown once)"
ddev typo3 install:password:set --no-interaction

cat <<EOF

Done.

  Frontend  https://${NAME}.ddev.site
  Backend   https://${NAME}.ddev.site/typo3/
  Sign in   admin / Demo123*      <- change this password first

The search index starts empty. Fill it with:
  ddev typo3 sitepackage:solr:reindex --index

The database is sanitised: no accounts except the demo administrator, no API
keys, tokens or Vault secrets, no form entries, comments or visitor data.
Integrations that need credentials stay off until you add your own in the
Vault backend module. Stop the lab with "ddev stop", start it with "ddev start".
EOF
