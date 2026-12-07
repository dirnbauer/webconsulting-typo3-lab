#!/bin/sh
# Runs `vendor/bin/typo3 t3ops:links:work` (EXT:t3ops_linkchecker) every 60 s.
# Opt-in via TYPO3_LINKS_WORKER=1 in docker/coolify/entrypoint.sh (default 0).
# Mirrors docker/coolify/ai-chat-worker.sh: the production image has no cron
# daemon, and WorkCommand acquires its own exclusive non-blocking lock.
set -u

cd "${TYPO3_PROJECT_ROOT:-/var/www/html}" || exit 1

interval="${TYPO3_LINKS_WORKER_INTERVAL:-60}"
case "$interval" in
    ''|*[!0-9]*|0) interval=60 ;;
esac

while :; do
    php -d memory_limit=512M vendor/bin/typo3 t3ops:links:work --no-interaction
    status=$?
    if [ "$status" -ne 0 ]; then
        echo "t3ops-links-worker: exited with status ${status}; retrying in ${interval} s" >&2
    fi
    sleep "$interval"
done
