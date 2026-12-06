#!/usr/bin/env bash
# Scan the files Git would commit for secrets.
#
#   Build/Scripts/check-secrets.sh
#
# Scans every tracked file and every untracked file that .gitignore does not
# exclude, as they are in the working tree, with gitleaks and the allowlist in
# Build/gitleaks.toml. Ignored files (config/system/settings.php,
# .ddev/config.local.yaml, vendor/, ...) are left out on purpose: they may hold
# secrets as long as they stay ignored.
#
# Prints rule, file and line of each finding, never a value (gitleaks --redact,
# and only those three fields are shown). Exits 0 when clean, 1 on a finding,
# 2 when gitleaks is missing.
#
# Not a history scan. For that: gitleaks git --log-opts=--all --redact
set -euo pipefail

cd "$(dirname "$0")/../.."
ROOT="$PWD"
CONFIG="${ROOT}/Build/gitleaks.toml"

if ! command -v gitleaks >/dev/null 2>&1; then
    echo "gitleaks is not installed (brew install gitleaks)." >&2
    exit 2
fi

WORK="$(mktemp -d "${TMPDIR:-/tmp}/check-secrets.XXXXXX")"
trap 'rm -rf "${WORK}"' EXIT

# A tree of symbolic links to exactly the files Git would commit, so gitleaks
# sees neither ignored files nor copies of any content.
TREE="${WORK}/tree"
mkdir -p "${TREE}"
git ls-files -z --cached --others --exclude-standard | while IFS= read -r -d '' file; do
    [ -f "${file}" ] || continue
    mkdir -p "${TREE}/$(dirname "${file}")"
    ln -s "${ROOT}/${file}" "${TREE}/${file}"
done

REPORT="${WORK}/report.json"
status=0
(cd "${TREE}" && gitleaks dir . \
    --config "${CONFIG}" \
    --follow-symlinks \
    --redact \
    --no-banner \
    --log-level error \
    --max-target-megabytes 5 \
    --report-format json \
    --report-path "${REPORT}") || status=$?

if [ "${status}" -eq 0 ]; then
    echo "check-secrets: no findings."
    exit 0
fi

if [ -s "${REPORT}" ] && command -v python3 >/dev/null 2>&1; then
    python3 -I - "${REPORT}" "${ROOT}/" <<'PY'
import json, sys
findings = json.load(open(sys.argv[1]))
for f in findings:
    path = f['File'].removeprefix(sys.argv[2]).removeprefix('./')
    print(f"{f['RuleID']}\t{path}:{f['StartLine']}")
print(f"check-secrets: {len(findings)} finding(s). Remove the value, or add a narrow, justified entry to Build/gitleaks.toml.", file=sys.stderr)
PY
else
    echo "check-secrets: gitleaks reported findings (exit ${status})." >&2
fi
exit 1
