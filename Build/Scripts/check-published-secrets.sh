#!/usr/bin/env bash
# Does production, and does the local lab, still use a published secret?
#
#   Build/Scripts/check-published-secrets.sh            local lab, and production if reachable
#   Build/Scripts/check-published-secrets.sh --local    local lab only
#   Build/Scripts/check-published-secrets.sh --stdin    judge NAME<TAB>SOURCE<TAB>LENGTH<TAB>SHA256
#                                                       lines from stdin (tests, other hosts)
#
# Compares the SHA-256 of each value the lab uses now with the fingerprints in
# Build/Scripts/lib/published-secret-fingerprints.tsv (NAME, LENGTH, SHA256):
# values that must never be used again. Run it after
# replacing a key at its provider and in Coolify (and pulling it locally with
# pull-secrets-from-production.sh): every line should then say "not published".
#
# Prints names, where each value comes from and the verdict, never a value or
# a fingerprint. Exit 0 when no secret in use is published, 1 when one is.
#
# Production is read over SSH, read-only, when TYPO3_LAB_REMOTE_HOST is set
# (user@host or a ~/.ssh/config alias); without it production is skipped and
# the script says so.
set -euo pipefail
cd "$(dirname "$0")/../.."

PUBLISHED="Build/Scripts/lib/published-secret-fingerprints.tsv"
FINGERPRINTS="Build/Scripts/lib/secret-fingerprints.php"
# Identifiers, not secrets: reported, never a failure.
INFORMATIONAL="TYPO3_WORKOS_CLIENT_ID"

. "$(dirname "$0")/lib/production-web.sh"

ONLY_LOCAL=0
FROM_STDIN=0
case "${1:-}" in
    "") ;;
    --local) ONLY_LOCAL=1 ;;
    --stdin) FROM_STDIN=1 ;;
    -h|--help) sed -n '2,20p' "$0"; exit 0 ;;
    *) sed -n '2,20p' "$0" >&2; exit 2 ;;
esac

found=0

# $1: label, stdin: the output of secret-fingerprints.php
report() {
    local label="$1" name source length fp verdict
    echo "${label}:"
    while IFS=$'\t' read -r name source length fp; do
        [ -n "${name}" ] || continue
        if [ "${source}" = "unset" ]; then
            verdict="not set"
        elif [ -n "${fp}" ] && awk -F'\t' -v h="${fp}" '!/^#/ && NF >= 3 && $3 == h { hit = 1 } END { exit !hit }' "${PUBLISHED}"; then
            case " ${INFORMATIONAL} " in
                *" ${name} "*) verdict="published (an identifier, not a secret)" ;;
                *) verdict="PUBLISHED - replace it"; found=1 ;;
            esac
        else
            verdict="not published"
        fi
        if [ "${source}" = "unset" ]; then printf '  %-34s %s\n' "${name}" "${verdict}"; else printf '  %-34s %-42s from %s\n' "${name}" "${verdict}" "${source}"; fi
    done
}

if [ "${FROM_STDIN}" -eq 1 ]; then
    report "Input" < /dev/stdin
    exit "${found}"
fi

if command -v ddev >/dev/null && ddev exec true >/dev/null 2>&1; then
    local_fp="$(ddev exec php "${FINGERPRINTS}" | tr -d '\r')"
    report "Local DDEV lab" <<< "${local_fp}"
else
    echo "Local DDEV lab: not running, skipped."
fi

if [ "${ONLY_LOCAL}" -eq 0 ]; then
    if [ -z "${TYPO3_LAB_REMOTE_HOST:-}" ]; then
        echo "Production: skipped, TYPO3_LAB_REMOTE_HOST is not set."
    else
        production_find_web
        remote_fp="$(production_web_php < "${FINGERPRINTS}")"
        report "Production" <<< "${remote_fp}"
    fi
fi

if [ "${found}" -eq 1 ]; then
    echo "At least one secret in use is published. Replace it at its provider and in Coolify; see docs/coolify-deployment.md, \"Secrets: where they live\"."
fi
exit "${found}"
