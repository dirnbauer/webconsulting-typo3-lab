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
        composer audit --no-interaction
        ;;
    phpstan)
        vendor/bin/phpstan analyse --configuration=Build/phpstan/phpstan.neon --memory-limit=512M --no-progress
        ;;
    phpLint|lint)
        find packages/site_package packages/scheduler_advisor packages/webcon_open_data packages/webcon_jobapplications packages/webcon_secure_downloads packages/t3ops packages/t3ops-monitoring -name '*.php' -not -path '*/vendor/*' -print0 \
            | xargs -0 -n 1 php -l
        ;;
    unit)
        vendor/bin/phpunit --configuration=Build/UnitTests.xml
        ;;
    functional|functionalRehearsal)
        # site_package functional tests (the database cleanup) on MariaDB. The
        # testing framework creates one database per test class,
        # <typo3DatabaseName>_ft<hash>, never the lab's `db`. The defaults are
        # the DDEV database server's root account, given to this run only;
        # set typo3Database* to use another server. The rehearsal (a large
        # synthetic database) is a group of its own and takes minutes.
        export typo3DatabaseDriver="${typo3DatabaseDriver:-mysqli}"
        export typo3DatabaseHost="${typo3DatabaseHost:-db}"
        export typo3DatabaseUsername="${typo3DatabaseUsername:-root}"
        export typo3DatabasePassword="${typo3DatabasePassword:-root}"
        if [[ -z "${typo3DatabaseName:-}" ]]; then
            RUN_SUFFIX="$(php -r 'echo bin2hex(random_bytes(4));')"
            export typo3DatabaseName="sitepackage_ft_${RUN_SUFFIX}"
        else
            export typo3DatabaseName
        fi
        if [[ "${typo3DatabaseName}" == "db" ]] || [[ ! "${typo3DatabaseName}" =~ ^[a-zA-Z0-9_]+$ ]]; then
            echo "typo3DatabaseName must be an alphanumeric/underscore name and not 'db'." >&2
            exit 2
        fi
        status=0
        if [[ "${SUITE}" == "functionalRehearsal" ]]; then
            vendor/bin/phpunit --configuration=Build/FunctionalTests.xml --group=rehearsal || status=$?
        else
            # FUNCTIONAL_FILTER=<pattern> runs only the matching tests (phpunit --filter).
            vendor/bin/phpunit --configuration=Build/FunctionalTests.xml ${FUNCTIONAL_FILTER:+--filter="${FUNCTIONAL_FILTER}"} || status=$?
        fi
        # The framework keeps one database per test class (<prefix>_ft<7 hex chars>); drop only this run's.
        if command -v mysql >/dev/null 2>&1; then
            for database in $(MYSQL_PWD="${typo3DatabasePassword}" mysql -h "${typo3DatabaseHost}" -u "${typo3DatabaseUsername}" -N \
                -e "SHOW DATABASES LIKE '${typo3DatabaseName//_/\\_}\\_ft_______'"); do
                if [[ "${database}" =~ ^${typo3DatabaseName}_ft[0-9a-f]{7}$ ]]; then
                    MYSQL_PWD="${typo3DatabasePassword}" mysql -h "${typo3DatabaseHost}" -u "${typo3DatabaseUsername}" -e "DROP DATABASE \`${database}\`"
                fi
            done
        fi
        exit "${status}"
        ;;
    yaml)
        YAML_FILE_COUNT=0
        while IFS= read -r -d '' YAML_FILE; do
            vendor/bin/typo3 lint:yaml --parse-tags "${YAML_FILE}" >/dev/null
            YAML_FILE_COUNT=$((YAML_FILE_COUNT + 1))
        # Match the repository-owned scope used by PHP lint. Local packages/*
        # can contain ignored development checkouts with other YAML dialects.
        done < <(find config packages/site_package packages/scheduler_advisor packages/webcon_open_data packages/webcon_jobapplications packages/webcon_secure_downloads packages/t3ops packages/t3ops-monitoring -type f \( -name '*.yaml' -o -name '*.yml' \) \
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
    publishable)
        # Files and text that must not be published (traces, dumps, home
        # folders, public IPv4 addresses, ...): Build/Scripts/check-publishable.sh.
        Build/Scripts/check-publishable.sh
        ;;
    secrets)
        # Secret values, with gitleaks (not installed in CI; run it locally).
        Build/Scripts/check-secrets.sh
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
        "${BASH_SOURCE[0]}" -s publishable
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
