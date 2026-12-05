#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
SUITE="ci"
PHP_VERSION=""

while getopts "s:p:" option; do
    case "${option}" in
        s) SUITE="${OPTARG}" ;;
        p) PHP_VERSION="${OPTARG}" ;;
        *) exit 2 ;;
    esac
done

cd "${ROOT_DIR}"

# COMPOSER_AUTH carries the in2code token (docs/coolify-deployment.md). Only the
# Composer suites need it. Every other tool must never see it: PHPStan stores
# the process environment in its compiled container under var/phpstan, and the
# token must never land in a file. So it is kept for composerValidate and
# composerAudit and removed from the environment of everything else, including
# the nested runs of the quality suite.
case "${SUITE}" in
    composerValidate|composerAudit|quality|ci) ;;
    *) unset COMPOSER_AUTH ;;
esac

if [[ -n "${PHP_VERSION}" ]]; then
    CURRENT_PHP_VERSION="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
    if [[ "${CURRENT_PHP_VERSION}" != "${PHP_VERSION}" ]]; then
        echo "Requested PHP ${PHP_VERSION}, running PHP ${CURRENT_PHP_VERSION}." >&2
        exit 2
    fi
fi

case "${SUITE}" in
    composerValidate)
        # --no-check-all: nr-llm is required without an upper bound on purpose.
        composer validate --strict --no-check-publish --no-check-all
        ;;
    composerAudit)
        composer audit
        ;;
    phpstan)
        vendor/bin/phpstan analyse --configuration=Build/phpstan/phpstan.neon --memory-limit=512M --no-progress
        ;;
    phpLint|lint)
        find packages/site_package -name '*.php' -not -path '*/vendor/*' -print0 \
            | xargs -0 -n 1 php -l
        ;;
    unit)
        vendor/bin/phpunit --configuration=Build/UnitTests.xml
        ;;
    yaml)
        YAML_FILE_COUNT=0
        while IFS= read -r -d '' YAML_FILE; do
            vendor/bin/typo3 lint:yaml --parse-tags "${YAML_FILE}" >/dev/null
            YAML_FILE_COUNT=$((YAML_FILE_COUNT + 1))
        # Match the repository-owned scope used by PHP lint. Local packages/*
        # can contain ignored development checkouts with other YAML dialects.
        done < <(find config packages/site_package -type f \( -name '*.yaml' -o -name '*.yml' \) \
            -not -path '*/vendor/*' -not -path '*/node_modules/*' -print0)
        echo "Validated ${YAML_FILE_COUNT} YAML files."
        ;;
    frontend)
        npm run build
        npm audit --audit-level=high
        ;;
    deployPins)
        php Build/Scripts/check-deploy-pins.php
        ;;
    databaseSchema)
        php Build/Scripts/check-database-schema.php
        ;;
    siteLanguages)
        Build/Scripts/check-site-languages.sh
        ;;
    e2e)
        # Vite emits content-hashed filenames. Cached frontend pages may still
        # reference the previous manifest after a rebuild, so exercise the
        # freshly built assets rather than stale page-cache markup.
        vendor/bin/typo3 cache:flush
        Build/Scripts/check-site-languages.sh
        npm run test:e2e
        ;;
    quality)
        "${BASH_SOURCE[0]}" -s composerValidate
        "${BASH_SOURCE[0]}" -s composerAudit
        "${BASH_SOURCE[0]}" -s phpLint
        "${BASH_SOURCE[0]}" -s yaml
        "${BASH_SOURCE[0]}" -s phpstan
        "${BASH_SOURCE[0]}" -s unit
        "${BASH_SOURCE[0]}" -s frontend
        "${BASH_SOURCE[0]}" -s deployPins
        ;;
    ci)
        "${BASH_SOURCE[0]}" -s quality
        "${BASH_SOURCE[0]}" -s e2e
        ;;
    *)
        echo "Unknown suite: ${SUITE}" >&2
        exit 2
        ;;
esac
