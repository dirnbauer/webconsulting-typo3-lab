#!/usr/bin/env bash
# Give the local DDEV lab the secrets production gets from Coolify.
#
#   Build/Scripts/pull-secrets-from-production.sh             pull, then: ddev restart
#   Build/Scripts/pull-secrets-from-production.sh --check     same or different, per name
#   Build/Scripts/pull-secrets-from-production.sh --from-local-settings
#
# Coolify is the one place the lab's secrets are kept. Production's web
# container gets them as environment variables; this script reads the
# allow-listed ones from that container over SSH (read-only) and writes them to
# .ddev/config.secrets.local.yaml, mode 600, git-ignored. DDEV merges every
# .ddev/config.*.yaml into its configuration, so after `ddev restart` the local
# web container has the same variables, and config/system/secrets-from-environment.php
# hands them to TYPO3 exactly as on production. The script owns that file and
# rewrites it whole; .ddev/config.local.yaml is not touched.
#
#   --check   compares production's values with the ones the local lab uses,
#             by SHA-256, and prints "same" or "different" per name.
#   --from-local-settings
#             writes the file from the values the local settings.php holds
#             instead of from production: the one-off move of the literals
#             out of settings.php, or a machine without access to production.
#
# Never prints a value, only names, lengths and the verdict. Values travel over
# pipes and through shell builtins, never on a command line, and the only file
# they are written to is the target (through a temporary file next to it that
# is renamed or removed before the script ends).
#
# Environment:
#   TYPO3_LAB_REMOTE_HOST   SSH target of the production host (required, except
#                           for --from-local-settings)
#
# Which secrets are on the allow-list, and why the others are not:
# docs/coolify-deployment.md, "Secrets: where they live".
set -euo pipefail
cd "$(dirname "$0")/../.."

# Only these names are ever read or written. The encryption key, the database
# password, the install tool hash and the basic-auth pair stay on production.
ALLOW_LIST="TYPO3_WORKOS_API_KEY TYPO3_WORKOS_CLIENT_ID TYPO3_WORKOS_COOKIE_PASSWORD"
TARGET=".ddev/config.secrets.local.yaml"
FINGERPRINTS="Build/Scripts/lib/secret-fingerprints.php"

. "$(dirname "$0")/lib/production-web.sh"

MODE="pull"
case "${1:-}" in
    "") ;;
    --check) MODE="check" ;;
    --from-local-settings) MODE="seed" ;;
    -h|--help) sed -n '2,36p' "$0"; exit 0 ;;
    *) sed -n '2,36p' "$0" >&2; exit 2 ;;
esac

TMP=""
cleanup() { if [ -n "${TMP}" ]; then rm -f -- "${TMP}"; fi; }
trap cleanup EXIT

# NAME base64(value) per allow-listed name, from production's web container.
production_values() {
    production_web_sh <<EOF
for n in ${ALLOW_LIST}; do
    v="\$(printenv "\$n" || true)"
    printf '%s ' "\$n"
    printf '%s' "\$v" | base64 | tr -d '\n'
    printf '\n'
done
EOF
}

# The same from the local settings.php, inside the DDEV web container.
local_settings_values() {
    # The code goes in on stdin: `ddev exec` would re-quote a php -r argument.
    ddev exec php /dev/stdin <<'PHP' | tr -d '\r'
<?php
$c = require 'config/system/settings.php';
$w = $c['EXTENSIONS']['workos_auth'] ?? [];
foreach (['TYPO3_WORKOS_API_KEY' => 'apiKey', 'TYPO3_WORKOS_CLIENT_ID' => 'clientId', 'TYPO3_WORKOS_COOKIE_PASSWORD' => 'cookiePassword'] as $n => $k) {
    echo $n, ' ', base64_encode((string)($w[$k] ?? '')), "\n";
}
PHP
}

sha256_of_stdin() { shasum -a 256 | cut -d' ' -f1; }

# Takes "NAME base64" lines in $2, writes the target file. Runs in this
# shell, not in a pipeline, so the EXIT trap removes the temporary file.
write_target() {
    local source="$1" data="$2" line name b64 value written=0 skipped=""
    case "${data}" in *TYPO3_WORKOS_*) ;; *) echo "No answer from ${source}; ${TARGET} left as it was." >&2; exit 1 ;; esac
    umask 077
    TMP="$(mktemp "${TARGET%/*}/.config.secrets.XXXXXX")"
    {
        printf '# Written by Build/Scripts/pull-secrets-from-production.sh (%s, %s).\n' "${source}" "$(date -u +%Y-%m-%dT%H:%M:%SZ)"
        printf '# Do not edit: run the script again. Never commit this file (git-ignored).\n'
        printf '# Coolify keeps these values; see docs/coolify-deployment.md, "Secrets: where they live".\n'
        printf 'web_environment:\n'
    } > "${TMP}"
    local IFS=$'\n'
    set -f
    for line in ${data}; do
        name="${line%% *}"
        b64="${line#* }"
        [ "${b64}" != "${line}" ] || b64=""
        case " ${ALLOW_LIST} " in *" ${name} "*) ;; *) continue ;; esac
        value="$(printf '%s' "${b64:-}" | base64 -d)"
        if [ -z "${value}" ]; then
            skipped="${skipped} ${name}"
            echo "  ${name}: not set in ${source}, left out"
            continue
        fi
        # DDEV writes each entry as "NAME=value" into a Compose file, where a
        # quote or backslash breaks the YAML and a $ is read as a variable.
        # Refuse such a value rather than guess at two layers of quoting.
        if [[ "${value}" =~ [^[:print:]] || "${value}" == *[\"\\\$\`]* ]]; then
            echo "  ${name}: contains a character DDEV cannot pass through (quote, backslash, \$, backtick or a control character); not written" >&2
            skipped="${skipped} ${name}"
            continue
        fi
        printf '  - "%s=%s"\n' "${name}" "${value}" >> "${TMP}"
        echo "  ${name}: written, ${#value} characters"
        written=$((written + 1))
    done
    set +f
    value=""
    chmod 600 "${TMP}"
    mv -f -- "${TMP}" "${TARGET}"
    TMP=""
    chmod 600 "${TARGET}"
    echo "${TARGET}: ${written} variable(s), mode 600."
    if [ -n "${skipped}" ]; then
        echo "Left out:${skipped}. The local lab falls back to settings.php for these."
    fi
    echo "Run 'ddev restart' once so the web container gets them, then: $0 --check"
}

case "${MODE}" in
    pull)
        production_host_or_exit
        production_find_web
        echo "Reading ${ALLOW_LIST// /, } from production's web container."
        data="$(production_values)"
        write_target "production" "${data}"
        ;;
    seed)
        command -v ddev >/dev/null || { echo "ddev is not on PATH" >&2; exit 1; }
        echo "Reading ${ALLOW_LIST// /, } from the local config/system/settings.php."
        data="$(local_settings_values)"
        write_target "local settings.php" "${data}"
        ;;
    check)
        production_host_or_exit
        command -v ddev >/dev/null || { echo "ddev is not on PATH" >&2; exit 1; }
        production_find_web
        remote="$(production_web_php < "${FINGERPRINTS}")"
        locale="$(ddev exec php "${FINGERPRINTS}" | tr -d '\r')"
        # What the file holds, to tell a stale container from a stale file.
        file_fp=""
        if [ -r "${TARGET}" ]; then
            file_fp="$(sed -n 's/^  - "\([A-Z0-9_]*\)=\(.*\)"$/\1 \2/p' "${TARGET}" | while read -r n v; do
                printf '%s %s\n' "$n" "$(printf '%s' "$v" | sha256_of_stdin)"; done)"
        fi
        status=0
        for name in ${ALLOW_LIST}; do
            r="$(printf '%s\n' "${remote}" | awk -F'\t' -v n="${name}" '$1 == n { print $4 }')"
            l="$(printf '%s\n' "${locale}" | awk -F'\t' -v n="${name}" '$1 == n { print $4 }')"
            src="$(printf '%s\n' "${locale}" | awk -F'\t' -v n="${name}" '$1 == n { print $2 }')"
            f="$(printf '%s\n' "${file_fp}" | awk -v n="${name}" '$1 == n { print $2 }')"
            if [ -z "${r}" ]; then
                verdict="not set on production"
            elif [ "${r}" = "${l}" ]; then
                verdict="same"
            else
                verdict="different"; status=1
            fi
            note=""
            if [ -n "${f}" ] && [ "${f}" != "${l}" ]; then
                note=" (${TARGET} holds another value than the running container: ddev restart)"
            fi
            printf '%-30s %s (local value from %s)%s\n' "${name}" "${verdict}" "${src:-?}" "${note}"
        done
        exit "${status}"
        ;;
esac
