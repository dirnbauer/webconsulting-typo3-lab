#!/bin/bash
# typo3-upgrade-migration, node rung-14, on film-upgrade-demo: one attempt behind a rollback point.
# rung14.sh <attempt-label>      Writes the transcript to stdout. Exit 0 = checks passed; 1 = rolled back.
set -u
cd ~/projects/film-upgrade-demo
label="$1"
t0=$(date +%s)
say() { echo "\$ $*"; }
run() { say "$@"; "$@" 2>&1 | grep -vE '^\s*$|Downloading|Extracting archive|Installing .*\(v|Removing .*\(v|Upgrading .*\(v|Locking |looking for funding|composer fund' | tail -${TAILN:-6}; local s=${PIPESTATUS[0]}; echo "exit=$s"; return $s; }

echo "## rollback point"
anchor=$(git rev-parse --short HEAD); say git rev-parse --short HEAD; echo "$anchor"
run ddev snapshot --name "rung14-$label-pre"

echo "## step 1: Composer to TYPO3 ^14.3 (latest stable), Bootstrap Package 16, without the Introduction Package"
say "jq '.require: typo3/cms-* to ^14.3, bk2k/bootstrap-package ^16.0, helhum/typo3-console ^9, without typo3/cms-introduction' composer.json"
jq '.require |= (with_entries(if (.key|startswith("typo3/cms-")) then .value="^14.3" else . end) | del(."typo3/cms-introduction") | . + {"bk2k/bootstrap-package":"^16.0", "helhum/typo3-console":"^9"})' composer.json > composer.json.new && mv composer.json.new composer.json
git diff --stat composer.json | tail -1
run ddev mutagen sync
TAILN=10 run ddev composer update -W --no-install --no-interaction
ok=$?
if [ $ok -eq 0 ]; then TAILN=1 run ddev exec rm -rf vendor; TAILN=6 run ddev composer install --no-interaction; ok=$?; run ddev mutagen sync; fi

if [ $ok -eq 0 ]; then
  echo "## step 2: schema (typo3-console: extension:setup logs in the CLI user before it migrates), extension setup, upgrade wizards to a fixed point"
  TAILN=10 run ddev exec vendor/bin/typo3 database:updateschema '*.add,*.change'
  TAILN=4 run ddev exec vendor/bin/typo3 extension:setup
  TAILN=12 run ddev exec vendor/bin/typo3 upgrade:list
  TAILN=12 run ddev exec vendor/bin/typo3 upgrade:run --no-interaction
  TAILN=6 run ddev exec vendor/bin/typo3 upgrade:list
  TAILN=2 run ddev exec vendor/bin/typo3 cache:flush
fi
echo "## checks"
fail=0
say "ddev exec vendor/bin/typo3 --version | grep 'TYPO3 CMS'"; v=$(ddev exec vendor/bin/typo3 --version 2>&1 | grep 'TYPO3 CMS'); echo "$v"; echo "$v" | grep -q 'TYPO3 CMS 14\.3\.' || fail=1
for u in / /de/ /content-examples/form-elements/forms /typo3/; do
  c=$(curl -sk -o /tmp/rung14.html -w '%{http_code}' "https://film-upgrade-demo.ddev.site$u")
  echo "\$ curl -s -o /dev/null -w '%{http_code}' https://film-upgrade-demo.ddev.site$u"; echo "$c"
  if [ "$c" != "200" ]; then fail=1; say "grep the error text of $u"; sed -e 's/<[^>]*>/ /g' /tmp/rung14.html | tr -s ' \n' | grep -oiE '(exception|error|oops)[^.]{0,220}' | head -3; fi
  if [ "$u" = "/content-examples/form-elements/forms" ]; then
    say "curl -s …/content-examples/form-elements/forms | grep -c '<form'"; n=$(grep -c '<form' /tmp/rung14.html); echo "$n"; [ "$n" -ge 1 ] || fail=1
  fi
done
if [ $fail -ne 0 ]; then
  echo "## a check failed: the error from TYPO3's log, then roll back to $anchor and rung14-$label-pre"
  say "ddev exec 'grep -h CRITICAL var/log/typo3_*.log | tail -2'"; ddev exec 'grep -h CRITICAL var/log/typo3_*.log 2>/dev/null | tail -2' | cut -c1-400
  TAILN=2 run git reset --hard "$anchor"
  run ddev mutagen sync
  TAILN=1 run ddev exec rm -rf vendor
  TAILN=3 run ddev composer install --no-interaction
  run ddev mutagen sync
  TAILN=2 run ddev snapshot restore "rung14-$label-pre"
  TAILN=2 run ddev exec vendor/bin/typo3 cache:flush
  say ddev exec vendor/bin/typo3 --version; ddev exec vendor/bin/typo3 --version 2>&1 | tail -1
  echo "\$ curl -s -o /dev/null -w '%{http_code}' https://film-upgrade-demo.ddev.site/"; curl -sk -o /dev/null -w '%{http_code}\n' https://film-upgrade-demo.ddev.site/
  echo "[attempt $label: rolled back after $(( $(date +%s) - t0 )) s]"
  exit 1
fi
say git add -A composer.json composer.lock config public/fileadmin \&\& git commit; git add -A composer.json composer.lock config public/fileadmin && git -c user.name="Film run" -c user.email=film@example.invalid commit -qm "rung-14: TYPO3 14.3, Bootstrap Package 16, without the Introduction Package" && git log --oneline -1
echo "[attempt $label: checks passed after $(( $(date +%s) - t0 )) s]"
