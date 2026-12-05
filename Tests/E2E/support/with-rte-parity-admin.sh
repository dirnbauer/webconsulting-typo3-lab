#!/usr/bin/env bash
#
# Runs one command with a backend admin that exists only for this run, for the
# rich-text parity check (Tests/E2E/rte-editing-parity.spec.js) and the
# measuring script in docs/reports/2026-12-overhaul/wp9-rte-parity.md.
#
#   Tests/E2E/support/with-rte-parity-admin.sh npx playwright test Tests/E2E/rte-editing-parity.spec.js --project=chromium-desktop
#
# From the lab root, on the host, with DDEV running. The user is created with
# TYPO3's own command (backend:user:create). Its random password is generated
# inside the container into a 0600 file and handed to the command through the
# environment; it is never printed, logged or passed as an argument. The host
# copy lives in a private temporary folder for the browser run only. The user,
# its sessions, record locks and dashboards are deleted afterwards, also when
# the run fails or is interrupted.
set -uo pipefail

user="${RTE_PARITY_E2E_USER_NAME:-rte-parity-e2e}"
lab_root="$(cd "$(dirname "$0")/../../.." && pwd)"
cd "$lab_root" || exit 1

host_dir=''
container_dir=''

remove_user() {
    ddev mysql -N -e "
        SET @uids := (SELECT GROUP_CONCAT(uid) FROM be_users WHERE username = '${user}');
        DELETE FROM be_sessions WHERE FIND_IN_SET(ses_userid, @uids);
        DELETE FROM sys_lockedrecords WHERE FIND_IN_SET(userid, @uids);
        DELETE FROM be_dashboards WHERE FIND_IN_SET(cruser_id, @uids);
        DELETE FROM sys_be_shortcuts WHERE FIND_IN_SET(userid, @uids);
        DELETE FROM be_users WHERE username = '${user}';
        SELECT COUNT(*) FROM be_users WHERE username = '${user}';" 2>/dev/null | tail -n 1
}

cleanup() {
    local status=$?
    trap - EXIT INT TERM
    if [ -n "$container_dir" ]; then
        ddev exec rm -rf "$container_dir" >/dev/null 2>&1
    fi
    if [ "$(remove_user)" != "0" ]; then
        echo "the backend user \"$user\" could not be removed" >&2
        [ "$status" -eq 0 ] && status=1
    fi
    if [ -n "$host_dir" ]; then
        rm -rf "$host_dir"
    fi
    exit "$status"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

case "$user" in
    *[!a-z0-9-]*) echo 'the user name may only hold a-z, 0-9 and -' >&2; exit 1 ;;
esac

# A left-over user of an earlier, killed run goes first.
[ "$(remove_user)" = "0" ] || { echo "the old user \"$user\" could not be removed" >&2; exit 1; }

host_dir="$(mktemp -d "${TMPDIR:-/tmp}/rte-parity.XXXXXX")" || exit 1
chmod 700 "$host_dir"
container_dir="$(ddev exec mktemp -d /tmp/rte-parity.XXXXXX | tr -d '\r\n')"
[ -n "$container_dir" ] || { echo 'no temporary folder in the container' >&2; exit 1; }

# Random letters and digits plus a fixed tail, so TYPO3's default password
# policy (upper, lower, digit, special character) is always met.
ddev exec bash -c "umask 077 && { tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 40; printf -- '-Aa1'; } > '$container_dir/password'" || exit 1
ddev exec bash -c "TYPO3_BE_USER_NAME='$user' TYPO3_BE_USER_ADMIN=1 TYPO3_BE_USER_PASSWORD=\"\$(cat '$container_dir/password')\" vendor/bin/typo3 backend:user:create --no-interaction >/dev/null" \
    || { echo "the backend user \"$user\" could not be created" >&2; exit 1; }
(umask 077 && ddev exec cat "$container_dir/password" > "$host_dir/password") || exit 1
ddev exec rm -rf "$container_dir" >/dev/null 2>&1 && container_dir=''
[ -s "$host_dir/password" ] || { echo 'the password file is empty' >&2; exit 1; }

RTE_PARITY_E2E_USER="$user" RTE_PARITY_E2E_PASSWORD_FILE="$host_dir/password" "$@"
