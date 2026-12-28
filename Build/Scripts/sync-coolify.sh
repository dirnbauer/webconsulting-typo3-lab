#!/usr/bin/env bash

set -euo pipefail

# The SSH target of the production host is not kept in the repository: set
# TYPO3_LAB_REMOTE_HOST (user@host, or a Host alias from ~/.ssh/config).
REMOTE_HOST="${TYPO3_LAB_REMOTE_HOST:-}"
STACK_LABEL="at.webconsulting.stack=typo3-lab"
BACKUP_ROOT="${TYPO3_LAB_BACKUP_ROOT:-${PWD}/.tarballs/coolify-sync}"
SSH_OPTIONS=(-o BatchMode=yes -o ConnectTimeout=15)
SYNC_WORK_DIR=""
INDEXER=/var/lib/typo3-lab-rollout/bin/reindex.py

# What counts as sensitive, and what the published files are called, is shared
# with make-public-snapshot.sh so the local and remote snapshots cannot drift.
. "$(dirname "$0")/lib/public-snapshot.sh"

cleanup() {
    if [[ -n "${SYNC_WORK_DIR}" && -d "${SYNC_WORK_DIR}" ]]; then
        rm -rf -- "${SYNC_WORK_DIR}"
    fi
}

trap cleanup EXIT

usage() {
    cat <<'USAGE'
Usage: Build/Scripts/sync-coolify.sh <status|deploy|upload-snapshot|publish-snapshot|publish-downloads-page|publish-poppy|publish-agent-nexus|push|pull> [--confirm]

  status            Show the local DDEV and remote Coolify container state.
  deploy            Disabled. Retry a rolling deploy-production job in GitLab.
  upload-snapshot --confirm
                    Copy the sanitised snapshot built here by
                    Build/Scripts/make-public-snapshot.sh into the site's
                    fileadmin/_downloads and check its SHA-256 sums there.
                    Changes no database content.
  publish-snapshot --confirm
                    Build the sanitised download snapshot from the LIVE
                    database and fileadmin and place it in the site's
                    fileadmin/_downloads. Reads production and writes only
                    inside that directory; it changes no existing content.
                    Refuses while sitepackage:addresses:anonymise --dry-run
                    reports real address records there, or is missing.
  publish-downloads-page --confirm
                    Create or update the /downloads/ page on the live site from
                    Build/Scripts/lib/downloads-page.json. The page is a
                    database record, so neither deploy nor publish-snapshot
                    carries it over. Matched by slug, so re-running updates
                    rather than duplicating.
  publish-poppy --confirm
                    Back up live data, then apply the Poppy feature, Pi Durable
                    example, help and their native images, followed by the
                    modern Agent Nexus stages through the deployed TYPO3
                    DataHandler seeders.
  publish-agent-nexus --confirm
                    Back up live data, run site_package extension:setup for the
                    nexus-stage schema, then apply Poppy and the modern Agent
                    Nexus stages with 3D protocol loops.
  push --confirm    Back up Coolify, then replace its database and fileadmin
                    with exports from this DDEV project; last, rebuild and
                    verify the search index (SKIP_SOLR_REINDEX=1 skips it).
                    Exits 1 when the index is incomplete.
  pull --confirm    Back up DDEV, then replace its database and fileadmin
                    with exports from Coolify.

Pushes to main on GitLab build the images and deploy them (.gitlab-ci.yml).
"status" shows the running image tag.

Environment:
  TYPO3_LAB_REMOTE_HOST     SSH target of the production host (required; user@host
                            or a Host alias from ~/.ssh/config)
  TYPO3_LAB_BACKUP_ROOT     Local backup directory
  SKIP_SOLR_REINDEX         1: push without rebuilding the search index (run it by hand later)
USAGE
}

require_confirmation() {
    if [[ "${2:-}" != "--confirm" ]]; then
        echo "Refusing to replace data without --confirm." >&2
        usage >&2
        exit 2
    fi
}

remote_container() {
    local service="$1"
    local containers

    if [[ "$service" == web ]] && ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        test -f /var/lib/typo3-lab-rollout/active.json; then
        containers="$(ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
            python3 /var/lib/typo3-lab-rollout/bin/rollout.py active)"
    else
        containers="$(ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        docker ps \
        --filter "label=${STACK_LABEL}" \
        --filter "label=com.docker.compose.service=${service}" \
        --format '{{.Names}}')"
    fi

    if [[ "$(printf '%s\n' "${containers}" | sed '/^$/d' | wc -l | tr -d ' ')" != "1" ]]; then
        echo "Expected exactly one running ${service} container; found: ${containers:-none}" >&2
        exit 1
    fi

    if [[ ! "${containers}" =~ ^[a-zA-Z0-9_.-]+$ ]]; then
        echo "Refusing unexpected container name: ${containers}" >&2
        exit 1
    fi

    printf '%s' "${containers}"
}

remote_backup() {
    local timestamp="$1"
    local database_container="$2"
    local web_container="$3"
    local remote_backup_dir="/var/backups/typo3-lab/${timestamp}"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "install -d -m 0700 '${remote_backup_dir}'"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${database_container}' sh -c 'MYSQL_PWD=\"\$MARIADB_PASSWORD\" exec mariadb-dump --single-transaction --quick --skip-lock-tables -u\"\$MARIADB_USER\" \"\$MARIADB_DATABASE\"' | gzip -1 > '${remote_backup_dir}/database.sql.gz'"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${web_container}' tar -czf - -C /var/www/html/public fileadmin > '${remote_backup_dir}/fileadmin.tar.gz'"

    echo "Remote backup: ${REMOTE_HOST}:${remote_backup_dir}"
}

status() {
    echo "Local DDEV:"
    ddev describe
    echo
    echo "Remote Coolify containers:"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker ps --filter 'label=${STACK_LABEL}' --format 'table {{.Names}}\t{{.Status}}\t{{.Image}}'"
}

push_to_coolify() {
    local timestamp
    local remote_stage
    local database_container
    local web_container

    timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
    SYNC_WORK_DIR="$(mktemp -d)"
    remote_stage="/var/tmp/typo3-lab-sync-${timestamp}"

    ddev start
    database_container="$(remote_container database)"
    web_container="$(remote_container web)"

    if [[ "${SKIP_SOLR_REINDEX:-0}" != "1" ]]; then
        ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "test -r '$INDEXER'" || {
            echo "Install the isolated Solr indexer before replacing live data." >&2
            exit 1
        }
    fi

    echo "Exporting DDEV database..."
    ddev export-db --file="${SYNC_WORK_DIR}/database.sql.gz"
    echo "Archiving DDEV fileadmin..."
    COPYFILE_DISABLE=1 tar --no-xattrs -czf "${SYNC_WORK_DIR}/fileadmin.tar.gz" -C public fileadmin
    ddev exec php -r 'echo (require "/var/www/html/config/system/settings.php")["SYS"]["encryptionKey"];' \
        > "${SYNC_WORK_DIR}/encryption-key"
    chmod 0600 "${SYNC_WORK_DIR}/encryption-key"

    remote_backup "${timestamp}" "${database_container}" "${web_container}"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "install -d -m 0700 '${remote_stage}'"
    scp "${SSH_OPTIONS[@]}" \
        "${SYNC_WORK_DIR}/database.sql.gz" \
        "${SYNC_WORK_DIR}/fileadmin.tar.gz" \
        "${REMOTE_HOST}:${remote_stage}/"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -i '${web_container}' sh -c 'umask 077; cat > /run/typo3-secrets/encryption-key'" \
        < "${SYNC_WORK_DIR}/encryption-key"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${database_container}' sh -c 'MYSQL_PWD=\"\$MARIADB_ROOT_PASSWORD\" mariadb -uroot -e \"DROP DATABASE IF EXISTS \\\`\$MARIADB_DATABASE\\\`; CREATE DATABASE \\\`\$MARIADB_DATABASE\\\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON \\\`\$MARIADB_DATABASE\\\`.* TO \\\"\$MARIADB_USER\\\"@\\\"%\\\";\"'"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "gzip -dc '${remote_stage}/database.sql.gz' | docker exec -i '${database_container}' sh -c 'MYSQL_PWD=\"\$MARIADB_PASSWORD\" exec mariadb -u\"\$MARIADB_USER\" \"\$MARIADB_DATABASE\"'"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${web_container}' sh -c 'test -d /var/www/html/public/fileadmin && find /var/www/html/public/fileadmin -mindepth 1 -maxdepth 1 -exec rm -rf -- {} +'"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "gzip -dc '${remote_stage}/fileadmin.tar.gz' | docker exec -i '${web_container}' tar -xf - -C /var/www/html/public"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${web_container}' chown -R www-data:www-data /var/www/html/public/fileadmin /var/www/html/var"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -u www-data '${web_container}' vendor/bin/typo3 extension:setup"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -u www-data '${web_container}' vendor/bin/typo3 cache:flush --group pages"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "rm -rf '${remote_stage}'"
    echo "Push completed. Coolify now contains the DDEV database and fileadmin."

    push_search_index
}

# LAST STEP OF A PUSH: the search index (WP23, 2026-12-06).
# Neither the push nor the image's start rebuilds the Solr index, and the live
# image runs no scheduler (production's Solr tasks last ran in September 2026),
# so after a push the live search showed the old index: documents of pages and
# news the pushed database no longer has, none of the new ones.
# For every Solr site: delete its documents, queue every enabled indexing
# configuration again, index in batches of 50, then compare per site the queue
# (indexed, failed, pending) with the documents in each of its cores. Fails
# loudly (the push exits 1 and says so) when an item failed, items are pending
# or a site's cores are empty. Same memory limit as the entrypoint's CLI steps.
# The search is incomplete while it runs (measured on the lab: a site's
# cores are empty or partial until its queue is through).
# Skip with SKIP_SOLR_REINDEX=1; then run it by hand later (same command).
push_search_index() {
    if [[ "${SKIP_SOLR_REINDEX:-0}" == "1" ]]; then
        echo "Search index: SKIPPED (SKIP_SOLR_REINDEX=1). The live search shows the OLD index until this runs on the host:" >&2
        echo "  python3 ${INDEXER} --index" >&2
        return 0
    fi
    echo "Rebuilding the search index (last step; SKIP_SOLR_REINDEX=1 skips it)..."
    # Keepalives: a large site indexes for minutes without printing a line.
    if ! ssh "${SSH_OPTIONS[@]}" -o ServerAliveInterval=30 -o ServerAliveCountMax=10 "${REMOTE_HOST}" \
        "python3 '${INDEXER}' --index"; then
        echo >&2
        echo "PUSH DONE, SEARCH INDEX NOT: the database and fileadmin are replaced, but the search index is incomplete (table above)." >&2
        echo "Look at it:   ssh ${REMOTE_HOST} python3 ${INDEXER} --check" >&2
        echo "Run it again: ssh ${REMOTE_HOST} python3 ${INDEXER} --index" >&2
        exit 1
    fi
    echo "Search index rebuilt and verified."
}

pull_from_coolify() {
    local timestamp
    local local_backup_dir
    local database_container
    local web_container

    timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
    SYNC_WORK_DIR="$(mktemp -d)"
    local_backup_dir="${BACKUP_ROOT}/${timestamp}"

    ddev start
    database_container="$(remote_container database)"
    web_container="$(remote_container web)"

    mkdir -p "${local_backup_dir}"
    ddev snapshot --name="pre-coolify-pull-${timestamp}"
    COPYFILE_DISABLE=1 tar --no-xattrs -czf "${local_backup_dir}/fileadmin.tar.gz" -C public fileadmin

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${database_container}' sh -c 'MYSQL_PWD=\"\$MARIADB_PASSWORD\" exec mariadb-dump --single-transaction --quick --skip-lock-tables -u\"\$MARIADB_USER\" \"\$MARIADB_DATABASE\"' | gzip -1" \
        > "${SYNC_WORK_DIR}/database.sql.gz"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec '${web_container}' tar -czf - -C /var/www/html/public fileadmin" \
        > "${SYNC_WORK_DIR}/fileadmin.tar.gz"

    ddev import-db --file="${SYNC_WORK_DIR}/database.sql.gz"
    find public/fileadmin -mindepth 1 -maxdepth 1 -exec rm -rf -- {} +
    tar -xzf "${SYNC_WORK_DIR}/fileadmin.tar.gz" -C public
    ddev exec vendor/bin/typo3 cache:flush

    echo "Pull completed. Local file backup: ${local_backup_dir}/fileadmin.tar.gz"
    echo "Local database backup: DDEV snapshot pre-coolify-pull-${timestamp}"
}

deploy() {
    echo "Full-stack deploy disabled. Retry a rolling deploy-production job in GitLab." >&2
    exit 2
}

remote_image_tag() {
    local web
    web="$(remote_container web)" || return 1
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "docker inspect --format '{{with index .Config.Labels \"at.webconsulting.image\"}}{{.}}{{else}}{{.Config.Image}}{{end}}' '$web'"
}

publish_snapshot() {
    local timestamp stage database_container web_container revision

    timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
    stage="/var/tmp/typo3-lab-snapshot-${timestamp}"
    database_container="$(remote_container database)"
    web_container="$(remote_container web)"

    # No snapshot from a database whose address records are still real.
    snapshot_require_anonymised_addresses \
        ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" docker exec -u www-data "${web_container}" || exit 1

    # remote_image_tag returns "<compose-project>_web:<sha>". Slicing the front
    # of that yields the project id, not the commit (the first published
    # snapshot was stamped with the start of the Coolify project id).
    revision="$(remote_image_tag || true)"
    revision="${revision##*:}"
    revision="${revision:0:7}"
    [ -n "${revision}" ] || revision="unknown"

    SYNC_WORK_DIR="$(mktemp -d)"
    snapshot_readme "the live site" "${revision}" \
        "$(date -u '+%Y-%m-%d %H:%M:%S UTC')" > "${SYNC_WORK_DIR}/${SNAPSHOT_README}"
    cp "$(dirname "$0")/install.sh" "${SYNC_WORK_DIR}/${SNAPSHOT_INSTALLER}"
    cp "$(dirname "$0")/lib/remote-publish.sh" "${SYNC_WORK_DIR}/remote-publish.sh"
    cp "$(dirname "$0")/lib/make-zip.php" "${SYNC_WORK_DIR}/make-zip.php"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "install -d -m 0700 '${stage}'"
    scp "${SSH_OPTIONS[@]}" \
        "${SYNC_WORK_DIR}/remote-publish.sh" \
        "${SYNC_WORK_DIR}/make-zip.php" \
        "${SYNC_WORK_DIR}/${SNAPSHOT_INSTALLER}" \
        "${SYNC_WORK_DIR}/${SNAPSHOT_README}" \
        "${REMOTE_HOST}:${stage}/"

    # Arguments rather than an inlined command: the remote script does the work
    # with ordinary local quoting instead of four levels of shell escaping.
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "sh '${stage}/remote-publish.sh' \
            '${database_container}' '${web_container}' '${stage}' \
            '${revision}' '${timestamp}' \
            '${SNAPSHOT_SENSITIVE_PATTERN}' \
            '${SNAPSHOT_DEMO_USER}' '${SNAPSHOT_DEMO_PASSWORD}' \
            '${SNAPSHOT_DB_ARCHIVE}' '${SNAPSHOT_DB_MEMBER}' \
            '${SNAPSHOT_FILES_ARCHIVE}' '${SNAPSHOT_INSTALLER}' \
            '${SNAPSHOT_README}' '${SNAPSHOT_DIR_NAME}' \
            '${SNAPSHOT_PRIVATE_PATHS}' \
            '${SNAPSHOT_ROW_FILTERS}' \
            '${SNAPSHOT_SOFT_CONDITION}' \
            '${SNAPSHOT_VISIBLE_CONDITION}'"

    # Check what was just published, inside the web container: no rows in a
    # table the pattern empties, no credential-shaped strings, one account, no
    # key files. A leak takes both archives down again.
    local published="/var/www/html/public/fileadmin/${SNAPSHOT_DIR_NAME}"
    printf '%s' "${SNAPSHOT_SENSITIVE_PATTERN}" > "${SYNC_WORK_DIR}/snapshot-pattern.txt"
    scp "${SSH_OPTIONS[@]}" "$(dirname "$0")/lib/scan-snapshot.php" "${SYNC_WORK_DIR}/snapshot-pattern.txt" "${REMOTE_HOST}:${stage}/"
    if ! ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker cp '${stage}/scan-snapshot.php' '${web_container}:/tmp/scan-snapshot.php' \
         && docker cp '${stage}/snapshot-pattern.txt' '${web_container}:/tmp/snapshot-pattern.txt' \
         && docker exec '${web_container}' php -d memory_limit=3G /tmp/scan-snapshot.php /tmp/snapshot-pattern.txt '${published}'; \
         rc=\$?; docker exec '${web_container}' rm -f /tmp/scan-snapshot.php /tmp/snapshot-pattern.txt; exit \$rc"; then
        ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
            "docker exec '${web_container}' rm -f '${published}/${SNAPSHOT_DB_ARCHIVE}' '${published}/${SNAPSHOT_FILES_ARCHIVE}'; rm -rf '${stage}'"
        echo "The scan found a leak: ${SNAPSHOT_DB_ARCHIVE} and ${SNAPSHOT_FILES_ARCHIVE} were taken down." >&2
        echo "Extend Build/Scripts/lib/public-snapshot.sh, then publish again." >&2
        exit 1
    fi

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "rm -rf '${stage}'"
    echo
    echo "The scan above passed. Review its e-mail domains and IPv4-like values"
    echo "before announcing the links."
}

publish_poppy() {
    local web_container database_container timestamp
    web_container="$(remote_container web)"
    database_container="$(remote_container database)"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -u www-data '${web_container}' vendor/bin/typo3 help sitepackage:seed-poppy >/dev/null \
         && docker exec -u www-data '${web_container}' vendor/bin/typo3 help sitepackage:seed-agent-nexus-modern >/dev/null"
    timestamp="poppy-$(date -u +%Y%m%dT%H%M%SZ)"
    remote_backup "${timestamp}" "${database_container}" "${web_container}"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -u www-data '${web_container}' vendor/bin/typo3 extension:setup --extension=site_package --no-interaction \
         && docker exec -u www-data '${web_container}' env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-poppy --allow-production \
         && docker exec -u www-data '${web_container}' env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-agent-nexus-modern --allow-production \
         && docker exec -u www-data '${web_container}' vendor/bin/typo3 cache:flush --group pages"
    echo 'Poppy and modern Agent Nexus stages published. Test /agent-nexus/ and /agent-nexus/poppy/.'
}

publish_agent_nexus() {
    local web_container database_container timestamp
    web_container="$(remote_container web)"
    database_container="$(remote_container database)"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -u www-data '${web_container}' vendor/bin/typo3 help sitepackage:seed-poppy >/dev/null \
         && docker exec -u www-data '${web_container}' vendor/bin/typo3 help sitepackage:seed-agent-nexus-modern >/dev/null"
    timestamp="agent-nexus-$(date -u +%Y%m%dT%H%M%SZ)"
    remote_backup "${timestamp}" "${database_container}" "${web_container}"
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker exec -u www-data '${web_container}' vendor/bin/typo3 extension:setup --extension=site_package --no-interaction \
         && docker exec -u www-data '${web_container}' env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-poppy --allow-production \
         && docker exec -u www-data '${web_container}' env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-agent-nexus-modern --allow-production \
         && docker exec -u www-data '${web_container}' vendor/bin/typo3 cache:flush --group pages"
    echo 'Agent Nexus modern showcase published. Test /agent-nexus/ and all six protocol pages.'
}

publish_downloads_page() {
    local stage web_container root_page
    local definition="$(dirname "$0")/lib/downloads-page.json"
    local applier="$(dirname "$0")/lib/apply-downloads-page.sh"

    root_page="${DOWNLOADS_ROOT_PAGE:-505}"
    [ -f "${definition}" ] || { echo "missing ${definition}" >&2; exit 1; }

    stage="/var/tmp/typo3-lab-page-$(date -u +%Y%m%dT%H%M%SZ)"
    web_container="$(remote_container web)"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "install -d -m 0700 '${stage}'"
    scp "${SSH_OPTIONS[@]}" "${definition}" "${applier}" "${REMOTE_HOST}:${stage}/"

    # Into the container rather than run over ssh: the applier expects the
    # TYPO3 root as its working directory, and runs the site package's
    # sitepackage:apply-downloads-page command - which only exists in images
    # built from a commit that contains it, so deploy before running this.
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" \
        "docker cp '${stage}/downloads-page.json' '${web_container}:/var/www/html/var/transient-downloads-page.json' \
         && docker cp '${stage}/apply-downloads-page.sh' '${web_container}:/var/www/html/var/apply-downloads-page.sh' \
         && docker exec -u www-data -w /var/www/html '${web_container}' sh var/apply-downloads-page.sh var/transient-downloads-page.json ${root_page} \
         ; rc=\$?; docker exec '${web_container}' rm -f /var/www/html/var/transient-downloads-page.json /var/www/html/var/apply-downloads-page.sh; exit \$rc"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "rm -rf '${stage}'"
    echo
    echo "The page links to the files in fileadmin/${SNAPSHOT_DIR_NAME}; publish them with upload-snapshot or publish-snapshot."
}

upload_snapshot() {
    local source="public/fileadmin/${SNAPSHOT_DIR_NAME}"
    local files=("${SNAPSHOT_DB_ARCHIVE}" "${SNAPSHOT_FILES_ARCHIVE}" "${SNAPSHOT_INSTALLER}" "${SNAPSHOT_README}" SHA256SUMS.txt)
    local stage web_container dest f

    for f in "${files[@]}"; do
        [ -s "${source}/${f}" ] || { echo "missing ${source}/${f}: run Build/Scripts/make-public-snapshot.sh first" >&2; exit 1; }
    done
    (cd "${source}" && shasum -a 256 -c SHA256SUMS.txt) || { echo "local checksums do not match; rebuild the snapshot" >&2; exit 1; }

    stage="/var/tmp/typo3-lab-upload-$(date -u +%Y%m%dT%H%M%SZ)"
    web_container="$(remote_container web)"
    dest="/var/www/html/public/fileadmin/${SNAPSHOT_DIR_NAME}"

    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "install -d -m 0700 '${stage}'"
    for f in "${files[@]}"; do
        scp "${SSH_OPTIONS[@]}" "${source}/${f}" "${REMOTE_HOST}:${stage}/${f}"
    done
    # Each file lands under a temporary name and is renamed into place, so a
    # visitor never downloads a half-copied archive.
    ssh "${SSH_OPTIONS[@]}" "${REMOTE_HOST}" "set -e
        (cd '${stage}' && sha256sum -c SHA256SUMS.txt)
        docker exec '${web_container}' mkdir -p '${dest}'
        for f in ${files[*]}; do
            docker cp \"${stage}/\$f\" '${web_container}:${dest}/.'\"\$f\".part
            docker exec '${web_container}' mv -f '${dest}/.'\"\$f\".part '${dest}/'\"\$f\"
        done
        docker exec '${web_container}' sh -c \"chown -R www-data:www-data '${dest}' && chmod 0644 '${dest}'/*\"
        docker exec -w '${dest}' '${web_container}' sha256sum -c SHA256SUMS.txt
        rm -rf '${stage}'"
    echo "uploaded to ${dest}"
}

command="${1:-}"

case "${command}" in
    status|deploy|upload-snapshot|publish-snapshot|publish-downloads-page|publish-poppy|publish-agent-nexus|push|pull)
        if [ -z "${REMOTE_HOST}" ]; then
            echo "Set TYPO3_LAB_REMOTE_HOST to the SSH target of the production host (user@host or a ~/.ssh/config alias)." >&2
            exit 2
        fi
        ;;
esac

case "${command}" in
    status)
        status
        ;;
    deploy)
        deploy "${2:-}"
        ;;
    upload-snapshot)
        require_confirmation "$@"
        upload_snapshot
        ;;
    publish-snapshot)
        require_confirmation "$@"
        publish_snapshot
        ;;
    publish-downloads-page)
        require_confirmation "$@"
        publish_downloads_page
        ;;
    publish-poppy)
        require_confirmation "$@"
        publish_poppy
        ;;
    publish-agent-nexus)
        require_confirmation "$@"
        publish_agent_nexus
        ;;
    push)
        require_confirmation "$@"
        push_to_coolify
        ;;
    pull)
        require_confirmation "$@"
        pull_from_coolify
        ;;
    *)
        usage >&2
        exit 2
        ;;
esac
