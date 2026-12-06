# Reaching production's web container over SSH, read-only.
# Sourced by pull-secrets-from-production.sh and check-published-secrets.sh.
#
# The SSH target of the production host is not kept in the repository:
# TYPO3_LAB_REMOTE_HOST (user@host, or a Host alias from ~/.ssh/config).

PRODUCTION_STACK_LABEL="at.webconsulting.stack=typo3-lab"
PRODUCTION_SSH_OPTIONS=(-o BatchMode=yes -o ConnectTimeout=15)
PRODUCTION_WEB=""

production_host_or_exit() {
    if [ -z "${TYPO3_LAB_REMOTE_HOST:-}" ]; then
        echo "Set TYPO3_LAB_REMOTE_HOST to the SSH target of the production host (user@host or a ~/.ssh/config alias)." >&2
        exit 2
    fi
}

# Sets PRODUCTION_WEB to the name of the running web container, or exits.
production_find_web() {
    PRODUCTION_WEB="$(ssh "${PRODUCTION_SSH_OPTIONS[@]}" "${TYPO3_LAB_REMOTE_HOST}" \
        "docker ps --filter label=${PRODUCTION_STACK_LABEL} --filter label=com.docker.compose.service=web --format '{{.Names}}'" \
        | head -1)"
    if [ -z "${PRODUCTION_WEB}" ]; then
        echo "Could not find production's web container (label ${PRODUCTION_STACK_LABEL})." >&2
        exit 1
    fi
}

# Runs the shell script on stdin inside production's web container, in
# /var/www/html. Nothing but the container name goes on a command line.
production_web_sh() {
    ssh "${PRODUCTION_SSH_OPTIONS[@]}" "${TYPO3_LAB_REMOTE_HOST}" \
        "docker exec -i -w /var/www/html '${PRODUCTION_WEB}' sh -s"
}

# Runs the PHP script on stdin inside production's web container.
production_web_php() {
    ssh "${PRODUCTION_SSH_OPTIONS[@]}" "${TYPO3_LAB_REMOTE_HOST}" \
        "docker exec -i -w /var/www/html '${PRODUCTION_WEB}' php"
}
