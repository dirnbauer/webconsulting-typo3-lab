# TYPO3 health checks for Webconsulting Uptime Kuma

The Lab can send one private heartbeat per TYPO3 installation and environment.
**Delivery is off by default.** Installing the package starts no job, creates no
Kuma monitor and exposes no web route. Upstream describes a separate
`kuma-typo3` agent. The Lab adapter reads the CLI report directly and uses
Uptime Kuma's built-in Push monitor. It needs no additional agent.

## Check locally

After the usual Composer install and TYPO3 setup, run from the project root.

```sh
ddev exec php Build/Scripts/kuma-health.php --dry-run
ddev exec vendor/bin/phpunit --configuration=Build/UnitTests.xml Tests/Unit/Deployment/KumaHealthTest.php
```

Omitting the flag also runs offline. The [adapter](../Build/Scripts/kuma-health.php)
runs `vendor/bin/typo3 kuma:health --json` with a 60-second timeout. The
[upstream command](https://github.com/Make66/typo3-ext-kuma/blob/5af490ea02ad94ee0c84c62f759a5dc0b5e19be5/Classes/Command/HealthCommand.php)
in `apicodo/kuma-health` 1.0.0 (`kuma_health`) can return **exit 0 with failing
checks**. Its [version 1 report](https://github.com/Make66/typo3-ext-kuma/blob/5af490ea02ad94ee0c84c62f759a5dc0b5e19be5/Classes/Health/Report.php)
can contain paths, host settings, a database name, task titles, exceptions and
log excerpts. Keep both raw streams on a private operator terminal. Never
publish them, attach them to a ticket or pass them to Kuma.

The [Lab policy](../Build/Scripts/lib/KumaHealth.php) prints only fixed categories.
Exit **0** means healthy, **1** means unhealthy or collection failed, and
**2** means invalid invocation, blocked delivery or no valid acknowledgement.
With `--push`, exit 1 means Kuma accepted a **down** heartbeat.

| Category | What to check |
|---|---|
| `collection`, `invalid-report` | Check TYPO3 bootstrap, timeout, JSON version and agreement with `TYPO3_CONTEXT` when set. A command failure or malformed report cannot produce an up heartbeat. |
| `install-tool`, `debug` | Check for a fresh or persistent Install Tool enable file, nonzero `displayErrors`, or BE/FE debug enabled. DDEV normally enables error display, so a down result there is expected. |
| `scheduler`, `failed-tasks`, `overdue-tasks` | Check that Scheduler is installed and readable, then review enabled tasks and their last failures. The default overdue grace is 3,600 seconds. With no due tasks this cannot prove the runner is alive. |
| `sys-log` | Investigate any `sys_log.error = 2` in the previous hour or failure to read the log. This strict policy can stay down for an hour after a fix. Upstream counts at most 50 groups of messages. |
| `database` | Check the default MariaDB connection and table metadata visibility. The Lab expects a nonnegative numeric database size. |

For private maintenance, upstream also accepts `--overdue-grace=<seconds>`
(minimum 60) and `--schema`. The latter compares schema and indexes and lists
pending upgrade wizards. It costs more and omits removals. Keep it outside the
heartbeat and retain the [deployment schema check](../Build/Scripts/check-database-schema.php).

## Enable a private monitor

These are operator steps for a planned rollout. Start with a separate staging
monitor and confirm the dry run in that environment. Investigate existing
findings before turning on notifications. The Lab image has no cron daemon,
and upstream [disables TYPO3 Scheduler registration](https://github.com/Make66/typo3-ext-kuma/blob/5af490ea02ad94ee0c84c62f759a5dc0b5e19be5/Configuration/Services.php)
for this command. Do not start all imported tasks to clear an alert.

1. Plan a private **Push** monitor on Webconsulting Uptime Kuma. Use one
   unique name and token per environment. A starting point is a job every
   **5 minutes**, a **420-second** heartbeat interval and zero retries.
   Keep it off public status pages. Check notification recipients and planned
   maintenance coverage explicitly.
2. Choose one owner. For central management use the private `kuma-extras.json`
   consumed by T3 Ops `deploy/monitoring/kuma-reconcile.py`. In `kuma-profile.cjs`,
   extras match by name and a description beginning with `[webcon-profile:`.
   Set `type` to `push`, supply the environment's `pushToken`, group, interval,
   retries and notification bindings explicitly. Review `kuma-profile.cjs plan`
   with the private input first. The reconciler applies differences automatically.
   For a manual pilot create a distinctly named monitor outside that manifest.
   Never commit the private manifest or create both copies.
3. Give only the scheduled job the runtime variable `KUMA_HEALTH_PUSH_TOKEN`.
   Use just the generated token segment of the Push URL, 32–64 letters, digits,
   underscores or hyphens. Keep it in the job's secret store. Exclude it from
   Git, builds, CLI arguments, tracing, DDEV, TYPO3 settings and the web and
   worker environments. Redact the entire push path in access logs. Do not reuse
   the T3Monitor secret or a Kuma administrator credential.
4. Run as `www-data` in the active web container with `--push`. The adapter
   refuses DDEV and requires an explicit `TYPO3_CONTEXT` of `Production` or
   `Production/Staging`. It removes the token from the TYPO3 child process.
   For [rolling Lab releases](coolify-deployment.md#rolling-web-releases),
   resolve the active slot on each run. Allow one job at a time and skip an
   unfinished transition. An example host job with the secret already exported
   uses [Docker's process-scoped environment](https://docs.docker.com/reference/cli/docker/container/exec/#env).

   ```sh
   set -eu
   rollout=/var/lib/typo3-lab-rollout
   test ! -e "$rollout/transition.json" || exit 2
   web="$(python3 -B "$rollout/bin/rollout.py" active)"
   exec docker exec --user www-data --workdir /var/www/html \
     --env KUMA_HEALTH_PUSH_TOKEN "$web" php Build/Scripts/kuma-health.php --push
   ```

   The destination is fixed to `https://status.webconsulting.at`, as in the
   T3 Ops host probes. The adapter verifies TLS, refuses redirects and sets
   3-second connect and 8-second total HTTP timeouts. Its [Kuma request](https://github.com/louislam/uptime-kuma/blob/master/server/routers/api-router.js)
   contains only the token path, `status=up` or `status=down` and the fixed
   message `TYPO3 OK` or `TYPO3 check failed`. It requires HTTP 200 and JSON
   `ok: true`. Kuma can acknowledge repeated statuses within the same interval
   without storing a new row. If PHP, the container or delivery fails entirely,
   Kuma must detect a missing heartbeat.
5. In staging confirm the last heartbeat, status and expected notification
   route. Test a missed interval by pausing the **job**, then resume and
   confirm recovery. Check again after a slot switch. For rotation update the
   monitor, its managed definition if applicable and the job secret together.
   To roll back, pause the monitor through its owner, stop the job and revoke
   the token. The existing checks continue independently.

## What can T3 Ops retire?

**Keep both Lab monitoring extensions.**
T3 Ops is a separate dashboard and executor. The Composer packages below run
on the managed TYPO3 installations. The assessment uses the Lab lock and the
local T3 Ops sources, without inspecting live systems.

| Package | Recommendation and dependencies |
|---|---|
| [`t3monitor/t3monitoring_client`](https://github.com/georgringer/t3monitoring_client/blob/11.0.3/Classes/Client.php) | Keep. The authenticated `t3monitoring` eID supplies core, server, extensions, Composer and status reports. T3 Ops `dashboard/src/lib/client-fetcher.ts` and `client-import.ts` consume this structure, including for fresh staging checks before release. The heartbeat carries none of it. Keep secret and IP checks, disabled debug output and [report privacy](../packages/site_package/Classes/Middleware/MonitoringReportPrivacy.php). |
| [`webconsulting/t3ops`](../packages/t3ops/composer.json) 1.0.0 | The successor of the two packages below and above, installed beside them until T3 Ops has compared both answers. After that `t3monitoring_client`, `t3ops-monitoring` and `apicodo/kuma-health` can go in one release, together with the adapter on this page. |
| [`webconsulting/t3ops-monitoring`](../packages/t3ops-monitoring/composer.json) 1.6.0 | Keep. Requires the client. Adds installed Composer version provenance and references, hardening facts, a guard against release lookups, an admin security report, release information and optional protection for `/metrics`. Full updates can reintroduce the provider through `scripts/t3ops/lib/monitoring-provider.mjs`. Migrate consumers, release checks, access controls and enrollment before retiring either package. |
| `typo3/cms-reports`, `typo3/cms-scheduler` | Keep. The monitoring client requires Reports. The health report reads Scheduler state and cannot execute or replace tasks. |
| [`webprofil/wp-t3monitoring-client`](https://packagist.org/packages/webprofil/wp-t3monitoring-client#14.0.4) | Review only where installed. It is absent from the Lab. Version 14.0.4 accepts a stable client (`^11.0.3`), unlike 14.0.3. Updating can resolve the older development pin without losing checks. See below. |
| `mfd/typo3-prometheus` and `webconsulting/t3ops-linkchecker` | Absent from the Lab. EXT:t3ops brings metrics and link checks of its own and installs `typo3/cms-linkvalidator` for its link types. On other sites keep them wherever metrics history, scrape-based reports, link scans or reviewed repairs depend on them. A binary heartbeat cannot supply those functions. |

**First review duplicate checks and the WEBprofil add-on.** Its
[provider registration](https://bitbucket.org/webprofil/wp_t3monitoring_client/src/4e751b6b1cc97d162b7e8318bdfff3a21398f4bf/ext_localconf.php)
changes the eID handler and replaces the normal status provider. Compare the
actual installed version's Solr reachability and indexing checks, shared storage
usage, exposed SQL dumps, logging, mail, user, deployment and backend features.
Verify any site-specific backup alarms separately. An exposed-dump check says
nothing about backup freshness or restorability. Host free space and Solr
document counts also differ from shared-directory usage and indexing progress.

A separate candidate on sites that have fully left Deployer is
`spooner/deployer-information`. Its last deployment date can go stale because
T3 Ops does not update Deployer's numbered log. Keep it until all deployment
paths and consumers use verified receipts and the [T3 Ops release display](../packages/t3ops-monitoring/Classes/EventListener/ReleaseInformation.php)
works after release and rollback. Kuma supplies no deployment history.

For each candidate, run `composer why <package>` on that site's checkout,
identify alert and report consumers, compare the authenticated staging import
before and after a rehearsed change, and test failure, recovery and release
gates. Keep a rollback lockfile and deployment. Retire only checks with proven
coverage or an explicit decision to discontinue them. Preserve external page
and cache-bypass checks, native SQL probes, Solr checks, host monitoring and
backup verification. A working TYPO3 CLI cannot establish visitor availability.
