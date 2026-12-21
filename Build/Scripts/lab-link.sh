#!/usr/bin/env bash
# Link a development clone under packages/ into vendor/ for fast iteration.
#
#   Build/Scripts/lab-link.sh <composer-name>            symlink vendor/<vendor>/<pkg> -> packages/<clone>
#   Build/Scripts/lab-link.sh --restore <composer-name>  put the dist install back (composer reinstall)
#   Build/Scripts/lab-link.sh --status                   list linked packages (exit 1 if any)
#   Build/Scripts/lab-link.sh --relink                   re-link every recorded package a Composer run replaced
#
# Composer keeps installing every own extension from its GitHub repository, so
# CI and Coolify builds never see a link. Restore before `composer update` or
# before committing composer.lock.
#
# Several sessions share this checkout, and any `composer install/update` that
# touches a linked package puts its dist zip back in vendor/: the lab then runs
# the release, not the clone someone is editing, and nothing says so. So a link
# is recorded in .lab-links (git-ignored, synced into DDEV, absent from CI and the Docker
# build), and composer.json's post-install/post-update hook runs --relink. Only
# --restore takes a package off that list.
set -euo pipefail
cd "$(dirname "$0")/../.."
STATE=.lab-links

# Composer name and the packages/ directory holding its clone, one pair per
# line. An associative array would read better, but macOS still ships bash 3.2,
# where `declare -A` is a syntax error - and `set -u` then turned that into
# "webconsulting: unbound variable", so --status never ran on the host.
CLONES='
webconsulting/typo3-poppy poppy
webconsulting/typo3-abilities abilities
webconsulting/agent-nexus agent_nexus
webconsulting/typo3-llms-txt llms_txt
webconsulting/skillflow skillflow
webconsulting/visual-editor-enhancements visual_editor_enhancements
webconsulting/desiderio desiderio
webconsulting/innesto innesto
webconsulting/astryx-typo3 astryx_typo3
webconsulting/powermail-studio webcon_forms
webconsulting/records-list-types records_list_types
webconsulting/records-list-examples records_list_examples
webconsulting/webcon-easy-workspace webcon_easy_workspace
webconsulting/webcon-templates webcon_templates
webconsulting/skillspector skillspector
webconsulting/webcon-jev webcon_jev
webconsulting/webcon-newsletter webcon_newsletter
webconsulting/agentation agentation
webconsulting/docx-editor docx_editor
webconsulting/image-workbench image_workbench
webconsulting/workos-auth workos_auth
webconsulting/typo3-x402-paywall x402_paywall
hn/typo3-mcp-server mcp_server
georgringer/news news
in2code/femanager femanager
in2code/powermail powermail
studiomitte/friendlycaptcha friendlycaptcha
studiomitte/solr-numbered-pagination solr_numbered_pagination
'

clone_names() {
  printf '%s\n' "$CLONES" | awk 'NF { print $1 }'
}

clone_for() {
  printf '%s\n' "$CLONES" | awk -v want="$1" '$1 == want { print $2; exit }'
}

install_path() {
  php -r '
    $installed = json_decode(file_get_contents("vendor/composer/installed.json"), true);
    foreach ($installed["packages"] ?? [] as $package) {
      if ($package["name"] === $argv[1]) { echo "vendor/" . ltrim(str_replace("../", "", $package["install-path"]), "/"); exit(0); }
    }
    exit(1);
  ' "$1"
}

record() {
  mkdir -p "$(dirname "$STATE")"
  touch "$STATE"
  grep -qxF "$1" "$STATE" || printf '%s\n' "$1" >> "$STATE"
}

unrecord() {
  [ -f "$STATE" ] || return 0
  grep -vxF "$1" "$STATE" > "$STATE.tmp" || true
  mv "$STATE.tmp" "$STATE"
}

relink() {
  [ -s "$STATE" ] || return 0
  local changed=0 name clone path
  while IFS= read -r name; do
    [ -n "$name" ] || continue
    clone=$(clone_for "$name")
    path=$(install_path "$name" 2>/dev/null || true)
    if [ -z "$clone" ] || [ -z "$path" ] || [ ! -f "packages/$clone/composer.json" ]; then
      echo "lab-link: cannot relink $name (clone or install path missing); left as installed" >&2
      continue
    fi
    [ -L "$path" ] && continue
    rm -rf "$path"
    ln -s "../../packages/$clone" "$path"
    echo "lab-link: relinked $name -> packages/$clone (a Composer run had replaced it)"
    changed=1
  done < "$STATE"
  if [ "$changed" -eq 1 ]; then
    # The CLI OPcache file cache can hand Composer a stale autoload_files.php
    # when two dumps land in the same second (docs: cli-opcache trap).
    if [ -d /tmp/opcache ]; then rm -rf /tmp/opcache/*; fi
    composer dump-autoload --no-interaction
    vendor/bin/typo3 cache:flush >/dev/null 2>&1 || true
    vendor/bin/typo3 cache:warmup --group system >/dev/null 2>&1 || true # rebuild TCA schema/DI now, not in a web request (wp24)
  fi
}

# A link made in the container does not always reach the host. The sync leaves
# Finder's .DS_Store files alone, so a host directory that holds one is not
# removed, and the sync reports a conflict: a copy on the host, a link in the
# container. The next write to that copy puts it back over the link, and the lab
# runs the release again without saying so (desiderio, twice on 2026-12-06).
# Only the host can see this, so only the host reports it.
sync_conflicts() {
  command -v ddev >/dev/null 2>&1 || return 0
  local conflicts
  conflicts=$(ddev mutagen status -l 2>/dev/null | sed -n '/^Conflicts:/,/^Status:/p' | grep -E '\((alpha|beta)\)[[:space:]]+vendor/' || true)
  [ -n "$conflicts" ] || return 0
  echo "file sync conflicts under vendor/: a copy on the host can replace a link in the container"
  printf '%s\n' "$conflicts"
  echo "fix on the host: move the copy away, then ln -s ../../packages/<clone> vendor/<vendor>/<package>"
}

status() {
  local linked=0
  for name in $(clone_names); do
    path=$(install_path "$name" 2>/dev/null || true)
    if [ -n "$path" ] && [ -L "$path" ]; then
      printf 'linked   %-44s -> %s\n' "$name" "$(readlink "$path")"; linked=1
    fi
  done
  # Not `[ ... ] && echo`: under `set -e` that list fails as a whole when
  # something is linked, and the function exits before it can return.
  if [ "$linked" -eq 0 ]; then
    echo "no development clones linked"
  fi
  if [ -s "$STATE" ]; then
    while IFS= read -r name; do
      [ -n "$name" ] || continue
      path=$(install_path "$name" 2>/dev/null || true)
      if [ -z "$path" ] || [ ! -L "$path" ]; then
        printf 'recorded %-44s but NOT linked (run: %s --relink)\n' "$name" "$0"
      fi
    done < "$STATE"
  fi
  sync_conflicts
  return "$linked"
}

case "${1:-}" in
  --status) status ;;
  --relink) relink ;;
  --restore)
    name="${2:?composer name required}"
    # Composer removes the link itself. Deleting it first makes `composer
    # reinstall` report the package as not installed and abort, which is how a
    # restore used to fail from inside the web container.
    unrecord "$name"
    if ! composer reinstall "$name" --no-interaction; then
      echo "reinstall failed for $name — run 'composer install' to restore every missing vendor directory" >&2
      exit 1
    fi
    composer dump-autoload --no-interaction
    vendor/bin/typo3 cache:flush >/dev/null 2>&1 || true
    vendor/bin/typo3 cache:warmup --group system >/dev/null 2>&1 || true # rebuild TCA schema/DI now, not in a web request (wp24)
    echo "restored $name from dist"
    ;;
  "") sed -n '2,9p' "$0"; exit 2 ;;
  *)
    name="$1"; clone=$(clone_for "$name")
    [ -n "$clone" ] || { echo "unknown package $name (add it to CLONES)"; exit 2; }
    [ -f "packages/$clone/composer.json" ] || { echo "packages/$clone is not a checkout"; exit 2; }
    php -r 'exit(json_decode(file_get_contents($argv[1]), true)["name"] === $argv[2] ? 0 : 1);' "packages/$clone/composer.json" "$name" \
      || { echo "packages/$clone/composer.json is not $name"; exit 2; }
    path=$(install_path "$name")
    rm -rf "$path"
    ln -s "../../packages/$clone" "$path"
    record "$name"
    composer dump-autoload --no-interaction
    vendor/bin/typo3 cache:flush >/dev/null 2>&1 || true
    vendor/bin/typo3 cache:warmup --group system >/dev/null 2>&1 || true # rebuild TCA schema/DI now, not in a web request (wp24)
    echo "linked $name -> packages/$clone (restore with: $0 --restore $name)"
    ;;
esac
