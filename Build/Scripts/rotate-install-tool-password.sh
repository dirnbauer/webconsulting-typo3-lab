#!/usr/bin/env bash
# Give the local DDEV lab a new install tool password.
#
#   Build/Scripts/rotate-install-tool-password.sh [--out FILE]
#
#   --out FILE   where to write the new password (default: a 0600 file under
#                .tarballs/, which is git-ignored)
#
# Local only. Production keeps its own hash in Coolify
# (TYPO3_INSTALL_TOOL_PASSWORD_HASH, or the file in its secrets volume); this
# script never touches it. See docs/coolify-deployment.md, "Secrets: where they
# live".
#
# The password is generated here, handed to TYPO3's own
# `install:password:set` on stdin (its hidden prompt), and written to a file
# readable only by you. It is never printed and never on a command line. The
# script then checks, inside the container, that the hash TYPO3 stored
# verifies against the file's password.
set -euo pipefail
cd "$(dirname "$0")/../.."

OUT=""
while [ $# -gt 0 ]; do
    case "$1" in
        --out) OUT="${2:?file path required}"; shift ;;
        *) sed -n '2,18p' "$0"; exit 2 ;;
    esac
    shift
done
[ -n "$OUT" ] || OUT=".tarballs/install-tool-password-local-$(date -u +%Y%m%dT%H%M%SZ).txt"
command -v ddev >/dev/null || { echo "ddev is not on PATH" >&2; exit 1; }

# TYPO3's install tool policy wants upper and lower case, a digit and a
# special character. 28 random characters from a set that has all four and
# that neither a shell nor Symfony's console formatter treats specially.
generate() {
    local pw
    while :; do
        pw="$(openssl rand -base64 96 | tr -dc 'A-Za-z0-9' | cut -c1-24)$(openssl rand -base64 12 | tr -dc 'A-Za-z0-9' | cut -c1-2)"
        # Two special characters at random positions.
        local specials='-_.,:;!?=+%' i s pos
        for i in 1 2; do
            s="${specials:$((RANDOM % ${#specials})):1}"
            pos=$((RANDOM % (${#pw} + 1)))
            pw="${pw:0:pos}${s}${pw:pos}"
        done
        if [ "${#pw}" -eq 28 ] && [[ "$pw" =~ [A-Z] && "$pw" =~ [a-z] && "$pw" =~ [0-9] ]]; then
            printf '%s' "$pw"
            return 0
        fi
    done
}
NEW="$(generate)"

# Symfony treats a piped stdin as non-interactive and would then generate a
# password of its own and print it; SHELL_INTERACTIVE keeps the prompt, which
# reads the piped line instead.
RESULT="$(printf '%s\n' "$NEW" | ddev exec SHELL_INTERACTIVE=1 vendor/bin/typo3 install:password:set 2>&1 || true)"
case "$RESULT" in
    *"Generated password"*)
        RESULT=""
        echo "TYPO3 generated a password of its own instead of taking this one; it was not shown. Run the script again." >&2
        exit 1 ;;
    *"Install Tool password updated"*) ;;
    *)
        RESULT=""
        echo "install:password:set did not confirm the change; nothing written." >&2
        exit 1 ;;
esac
RESULT=""

# Into the file at once: TYPO3 has the new hash now, and the password must not
# be lost if anything below fails.
mkdir -p "$(dirname "$OUT")"
umask 077
printf '%s\n' "$NEW" > "$OUT"
chmod 600 "$OUT"

# The password goes in on stdin again; the hash never leaves the container.
# No "$" in the PHP: `ddev exec` hands the code to a shell inside the container.
VERIFIED="$(printf '%s' "$NEW" | ddev exec php -r 'echo password_verify(stream_get_contents(STDIN), (string)((require "config/system/settings.php")["BE"]["installToolPassword"] ?? "")) ? "yes" : "no";' | tr -d '\r')"

NEW=""

if [ "$VERIFIED" != "yes" ]; then
    echo "The stored hash does not verify against the new password (check: '${VERIFIED}'). The password is in ${OUT}; rerun the script." >&2
    exit 1
fi

cat <<EOF

The local install tool password was replaced; the stored hash verifies.

The new password is in:
  ${OUT}

It was not printed. Open /typo3/install.php with it when you need the
standalone install tool, and delete the file once you have kept the password
somewhere safe.
EOF
