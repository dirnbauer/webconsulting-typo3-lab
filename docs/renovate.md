# Nightly dependency checks for the TYPO3 Lab

GitLab starts Renovate every night at 03:15 Europe/Vienna, one hour after
T3 Ops. The job checks the root Composer and npm manifests, both production
Dockerfiles and the GitLab CI images. It also checks the Renovate image.
It leaves local path packages, fixture manifests, the npm toolchain and
the private Compose deployment references to their maintainers.

## Set up the GitLab project

1. Protect the default branch and require a Maintainer to merge. Give the
   project bot the Developer role and the API scope. Set an expiry and plan
   its rotation. The bot needs no access to Coolify.
2. Save its token as a protected, masked and hidden variable named
   `RENOVATE_TOKEN` scoped to `dependency-updates`. Keep variable expansion
   disabled. The existing protected `IN2CODE_PACKAGIST_TOKEN` grants access
   to Powermail. Never commit credentials.
   For [GitHub release notes](https://docs.renovatebot.com/getting-started/running/#githubcom-token-for-changelogs-and-tools),
   add `RENOVATE_GITHUB_COM_TOKEN` with the same protection, environment
   scope and expansion settings. Use a dedicated token with read-only
   access to public repositories. Renovate reads it directly.
3. Create a pipeline schedule on protected `main` with `15 3 * * *` in
   `Europe/Vienna` and `RENOVATE_RUN=true`. Set `RENOVATE_DRY_RUN=lookup` for
   the first run. Play the schedule, inspect the dependency counts and
   lookup warnings, then remove the dry-run variable and enable the schedule.
   A scheduled run has no image build or production deployment.
4. Review the Dependency Dashboard and merge requests in GitLab. Check the
   lockfile diff, run the relevant tests and verify patched packages before
   merging. A merge to main starts the normal release pipeline.

The job pulls its image through the dependency proxy of the `extensions`
group, because the runner's direct downloads from Docker Hub time out. Keep
the proxy enabled. GitLab retries the job twice if the runner still fails.

## Change the policy

The pipeline schedule starts the job. The separate window in
[`renovate.json`](../renovate.json) allows new update branches every night
from 02:00 until 06:00. Adjust both when changing the cadence.
Renovate can propose a release on the next nightly run regardless of its age.
Keep automatic merging off.
Review major versions and patched dependencies on the dashboard before
creating their branches. Keep TYPO3 core packages together. Check the
[host configuration](../Build/Scripts/renovate.cjs) if Composer changes
how it lists VCS repositories. It maps the locked packages to Git tags
and excludes Composer packages with a `path` distribution in `composer.lock`
from registry lookups. Keep the lockfile in sync when adding a local package.
The PHP constraint is managed by hand, while Renovate checks the PHP
Docker base image for 8.5.x Apache Trixie patches and digests. No GitHub token is needed for these Git tag lookups.

For a critical advisory, assess
exposure immediately and prepare a targeted update through the normal
review process. A manual schedule run still respects the branch window.

See [Renovate on GitLab](https://docs.renovatebot.com/modules/platform/gitlab/)
and [Renovate scheduling](https://docs.renovatebot.com/key-concepts/scheduling/).
