#!/bin/sh
# Request a web-only rollout via a protected Coolify environment variable.
# Only the host controller can activate the next release. Never restart Compose.
# COOLIFY_DEPLOY_TOKEN_B64 is base64 of the Coolify API token (protected and
# masked GitLab variable). Never add `set -x`: the token is in a header.
# COOLIFY_URL and COOLIFY_APP_UUID are GitLab CI variables too: Coolify's
# address and ids are not kept in the repository.
set -eu

base_url="${COOLIFY_URL:?Set the GitLab CI variable COOLIFY_URL to the base URL of the Coolify instance; it is not kept in the repository.}"
base_url="${base_url%/}"
app_uuid="${COOLIFY_APP_UUID:?Set the GitLab CI variable COOLIFY_APP_UUID to the UUID of the lab application in Coolify; it is not kept in the repository.}"
site_url="${SITE_URL:-https://typo3-lab.webconsulting.at/}"
tag="${CI_COMMIT_SHA:?CI_COMMIT_SHA is not set}"

token="$(printf '%s' "${COOLIFY_DEPLOY_TOKEN_B64:?COOLIFY_DEPLOY_TOKEN_B64 is not set}" | base64 -d)"
auth="Authorization: Bearer ${token}"

# Deployment logs can hold raw control characters that make the JSON invalid.
json() { tr -d '\000-\037' | jq -r "$1"; }

api() {
    method="$1"; path="$2"; shift 2
    curl -sS --fail-with-body --max-time 60 -X "${method}" -H "${auth}" \
        -H 'Accept: application/json' "$@" "${base_url}/api/v1${path}"
}

app="$(api GET "/applications/${app_uuid}")"
build_pack="$(printf '%s' "${app}" | json '.build_pack')"
repository="$(printf '%s' "${app}" | json '.git_repository')"
if [ "${build_pack}" != "dockercompose" ] || ! printf '%s' "${repository}" | grep -q 'extensions/webconsulting-typo3-lab'; then
    echo "Refusing to deploy: Coolify app ${app_uuid} is ${build_pack} from ${repository}, expected dockercompose from GitLab extensions/webconsulting-typo3-lab." >&2
    exit 1
fi

release="${CI_JOB_ID:?Missing GitLab job ID}-${tag}"
printf '%s\n' "$release" | grep -Eq '^[1-9][0-9]{0,18}-[a-f0-9]{40}$' || exit 1
body="$(jq -cn --arg value "$release" '{key:"LAB_ROLLING_RELEASE",value:$value,is_preview:false,is_buildtime:false}')"
api PATCH "/applications/${app_uuid}/envs" -H 'Content-Type: application/json' -d "$body" >/dev/null 2>&1 \
    || api POST "/applications/${app_uuid}/envs" -H 'Content-Type: application/json' -d "$body" >/dev/null

echo "Waiting for web release $release"
# Solr indexing and backups share the rollout lock. A queued request may
# wait over an hour before image preparation and the five HTTP checks.
start=$(date +%s)
wait_minutes=80
deadline=$((start + wait_minutes * 60))
report=$start
consecutive=0
while [ "$(date +%s)" -lt "$deadline" ]; do
    headers="$(curl -fsS --max-time 10 -H 'DNT: 1' -D - -o /dev/null "$site_url")" || headers=''
    # Log only a well-formed release ID, never arbitrary response headers.
    served="$(printf '%s\n' "$headers" | tr -d '\r' | awk 'tolower($1) == "x-lab-release:" {n++; if (NF == 2) id=$2} END {if (n == 1) print id}')"
    printf '%s\n' "$served" | grep -Eq '^[1-9][0-9]{0,18}-[a-f0-9]{40}$' || served=''
    if [ "$served" = "$release" ] && printf '%s\n' "$headers" | grep -q '^HTTP/[^ ]* 200'; then
        consecutive=$((consecutive + 1))
        if [ "$consecutive" -ge 5 ]; then
            echo "Verified $release via $site_url"
            exit 0
        fi
    else
        consecutive=0
    fi
    now=$(date +%s)
    if [ "$now" -ge "$report" ]; then
        echo "After $((now - start))s serving ${served:-unknown} ($consecutive/5 confirmations)."
        report=$((now + 120))
    fi
    sleep 10
done
echo "Release $release unconfirmed after $wait_minutes min. Check the rollout lock and typo3-lab-rollout.service journal before retrying. The request may still be pending." >&2
exit 1
