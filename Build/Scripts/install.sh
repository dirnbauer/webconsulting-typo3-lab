#!/usr/bin/env bash
# Set up the Webconsulting TYPO3 Lab from the published snapshot.
#
#   bash install.txt [target-directory]    # default: webconsulting-typo3-lab
#
# Clones the repository, fetches the sanitised database and Fileadmin pair,
# and runs the documented DDEV bootstrap. Needs Docker or OrbStack, DDEV
# >= 1.25.4 and Git, and for `composer install` two kinds of access that are
# not public:
#
#   - Powermail 14 and Powermail Conditions 14 (in2code/powermail,
#     in2code/powermail_cond) come from in2code's Early Access Packagist.
#     Export the token in2code gave you:  export IN2CODE_PACKAGIST_TOKEN=...
#   - webconsulting/typo3-poppy and webconsulting/webcon-templates come over
#     SSH from gitlab.webconsulting.at, a private GitLab (access on request).
#     Your SSH key must be able to read them.
#
# The script checks both before it downloads anything and stops if one is
# missing: without them `composer install` cannot finish.
#
# The public download is withdrawn: the live site serves nothing under
# fileadmin/_downloads (docker/coolify/apache-vhost.conf). If the offer comes
# back, the downloads need the lab login, never an allow-listed address alone.
# Either export it:
#
#   export LAB_USER=... LAB_PASSWORD=...
#
# or let the script prompt. Nothing is written to disk or the shell history.
set -euo pipefail

BASE="https://typo3-lab.webconsulting.at/fileadmin/_downloads"
REPO="https://github.com/dirnbauer/webconsulting-typo3-lab.git"
target="${1:-webconsulting-typo3-lab}"

for tool in git ddev curl; do
  command -v "$tool" >/dev/null || { echo "$tool is required but not installed" >&2; exit 1; }
done

if [ -z "${IN2CODE_PACKAGIST_TOKEN:-}" ]; then
  echo "IN2CODE_PACKAGIST_TOKEN is not set: Powermail 14 comes from in2code's Early Access Packagist, which needs a token from in2code." >&2
  exit 1
fi
if ! ssh -o BatchMode=yes -o StrictHostKeyChecking=accept-new -T git@gitlab.webconsulting.at 2>&1 | grep -qi 'welcome'; then
  echo "No SSH access to gitlab.webconsulting.at: two packages of the lab (Poppy, the template sites) are on that private GitLab; access is on request." >&2
  exit 1
fi

if [ -e "$target" ]; then
  echo "$target already exists - pass a different directory" >&2
  exit 1
fi

echo "==> cloning into $target"
git clone --depth 1 "$REPO" "$target"
cd "$target"

cp config/system/settings.php.example config/system/settings.php
# Before the first `ddev start`, or DDEV writes its own additional.php without
# the line that reads the WorkOS keys from the environment.
cp config/system/additional.php.example config/system/additional.php

echo "==> downloading the snapshot pair"
if [ -z "${LAB_USER:-}" ]; then
  printf 'lab username: '
  read -r LAB_USER
fi
if [ -z "${LAB_PASSWORD:-}" ]; then
  printf 'lab password: '
  stty -echo 2>/dev/null || true
  read -r LAB_PASSWORD
  stty echo 2>/dev/null || true
  printf '\n'
fi

# Credentials go through a file descriptor, never the command line, so they do
# not show up in `ps` for every other user on the machine.
fetch() {
  curl -fL --progress-bar --netrc-file <(printf 'machine %s login %s password %s\n' \
    "$(printf '%s' "$BASE" | awk -F/ '{print $3}')" "$LAB_USER" "$LAB_PASSWORD") \
    -o "$1" "$2"
}

fetch db-public.zip "$BASE/db-public.zip"
mkdir -p .tarballs
fetch .tarballs/fileadmin-public.zip "$BASE/fileadmin-public.zip"

echo "==> starting DDEV"
ddev start
# The container reaches the private GitLab with your SSH key through DDEV's
# agent; the in2code token goes in as COMPOSER_AUTH through the environment of
# `docker exec`, never on a command line and never into an auth.json.
ddev auth ssh
project="$(awk '/^name:/ { print $2; exit }' .ddev/config.yaml)"
COMPOSER_AUTH="{\"http-basic\":{\"in2code.repo.packagist.com\":{\"username\":\"token\",\"password\":\"${IN2CODE_PACKAGIST_TOKEN}\"}}}" \
  docker exec -i -e COMPOSER_AUTH -u "$(id -u):$(id -g)" -w /var/www/html "ddev-${project}-web" \
  composer install --no-interaction
ddev npm ci

echo "==> importing"
ddev import-db --file=db-public.zip
ddev import-files --source=.tarballs/fileadmin-public.zip

ddev typo3 extension:setup
echo "==> generating this installation's Install Tool password (shown once)"
ddev typo3 install:password:set --no-interaction
# The snapshot ships without a reference index (it repeated addresses from the
# emptied tables); TYPO3 rebuilds it from the records.
ddev typo3 referenceindex:update
ddev vite build
ddev typo3 cache:flush

cat <<'EOF'

Done.

  Frontend  https://webconsulting-typo3-lab.ddev.site
  Backend   https://webconsulting-typo3-lab.ddev.site/typo3/
  Sign in   admin / Demo123*   <- change this

The published database is sanitised: Vault secrets, API and MCP tokens, OAuth
rows, WorkOS identities and every other account were stripped before export,
and so were comments, form entries and visitor data. Integrations that need
credentials stay switched off until you supply your own through the Vault
backend module.
EOF
