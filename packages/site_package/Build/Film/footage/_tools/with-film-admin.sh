#!/usr/bin/env bash
#
# Runs one command with an English-speaking backend admin that exists only for
# this run, for the film captures of the hub films (films F6, 2026-12-05):
#
#   packages/site_package/Build/Film/footage/_tools/with-film-admin.sh node packages/site_package/Build/Film/footage/ai/capture.mjs
#
# From the lab root, on the host, with DDEV running. The user is created with
# TYPO3's own command (backend:user:create, language en). Its random password is
# generated inside the container into a 0600 file, used once by that command and
# deleted; it never reaches the host, a log or an argument. The captures log in
# with a backend session made by backend-session.php for the new user's uid
# (FILM_SESSION, a 0600 file in a private temporary folder, read by
# lib/capture.mjs backendContext). The user, its sessions, record locks,
# dashboards, shortcuts and chat conversations are deleted afterwards, also
# when the run fails or is interrupted.
set -uo pipefail

user="${FILM_ADMIN_USER_NAME:-film-f6-admin}"
lab_root="$(cd "$(dirname "$0")/../../../../../.." && pwd)"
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
        DELETE m FROM tx_nrmcpagent_message m JOIN tx_nrmcpagent_conversation c ON m.conversation = c.uid WHERE FIND_IN_SET(c.be_user, @uids);
        DELETE FROM tx_nrmcpagent_open_point WHERE FIND_IN_SET(be_user, @uids);
        DELETE FROM tx_nrmcpagent_run_state WHERE FIND_IN_SET(be_user, @uids);
        DELETE FROM tx_nrmcpagent_conversation WHERE FIND_IN_SET(be_user, @uids);
        DELETE FROM be_users WHERE username = '${user}';
        SELECT COUNT(*) FROM be_users WHERE username = '${user}';" 2>/dev/null | tail -n 1
}

cleanup() {
    local status=$?
    trap - EXIT INT TERM
    if [ -n "$container_dir" ]; then
        ddev exec rm -rf "$container_dir" >/dev/null 2>&1
    fi
    if [ "${FILM_ADMIN_KEEP:-}" = 1 ]; then
        echo "FILM_ADMIN_KEEP=1: the user \"$user\" stays; remove it with FILM_ADMIN_REMOVE_ONLY=1 $0" >&2
    elif [ "$(remove_user)" != "0" ]; then
        echo "the backend user \"$user\" could not be removed" >&2
        [ "$status" -eq 0 ] && status=1
    fi
    if [ -n "$host_dir" ]; then
        rm -rf "$host_dir"
    fi
    exit "$status"
}

case "$user" in
    *[!a-z0-9-]*) echo 'the user name may only hold a-z, 0-9 and -' >&2; exit 1 ;;
esac

if [ "${FILM_ADMIN_REMOVE_ONLY:-}" = 1 ]; then
    [ "$(remove_user)" = "0" ] && echo "removed \"$user\"" && exit 0
    exit 1
fi

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

# A left-over user of an earlier, killed run goes first.
[ "$(remove_user)" = "0" ] || { echo "the old user \"$user\" could not be removed" >&2; exit 1; }

host_dir="$(mktemp -d "${TMPDIR:-/tmp}/film-admin.XXXXXX")" || exit 1
chmod 700 "$host_dir"
container_dir="$(ddev exec mktemp -d /tmp/film-admin.XXXXXX | tr -d '\r\n')"
[ -n "$container_dir" ] || { echo 'no temporary folder in the container' >&2; exit 1; }

# Random letters and digits plus a fixed tail, so TYPO3's default password
# policy (upper, lower, digit, special character) is always met.
ddev exec bash -c "umask 077 && { tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 40; printf -- '-Aa1'; } > '$container_dir/password'" || exit 1
ddev exec bash -c "TYPO3_BE_USER_NAME='$user' TYPO3_BE_USER_ADMIN=1 TYPO3_BE_USER_LANGUAGE=en TYPO3_BE_USER_PASSWORD=\"\$(cat '$container_dir/password')\" vendor/bin/typo3 backend:user:create -l en --no-interaction >/dev/null" \
    || { echo "the backend user \"$user\" could not be created" >&2; exit 1; }
ddev exec rm -rf "$container_dir" >/dev/null 2>&1 && container_dir=''

uid="$(ddev mysql -N -e "SELECT uid FROM be_users WHERE username = '${user}' AND deleted = 0" 2>/dev/null | tail -n 1 | tr -d '\r\n')"
case "$uid" in ''|*[!0-9]*) echo "no uid for \"$user\"" >&2; exit 1 ;; esac
# English backend, light scheme, no first-login tour.
ddev mysql -N -e "UPDATE be_users SET lang = 'en', realName = 'Film admin' WHERE uid = ${uid}" 2>/dev/null

(umask 077 && ddev exec php packages/site_package/Build/Film/backend-session.php "$uid" > "$host_dir/session") || exit 1
[ -s "$host_dir/session" ] || { echo 'the session file is empty' >&2; exit 1; }

echo "film admin \"$user\" (uid $uid) for this run"
FILM_ADMIN_UID="$uid" FILM_SESSION="$host_dir/session" "$@"
