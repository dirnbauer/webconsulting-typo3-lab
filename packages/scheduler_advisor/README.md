# Scheduler Advisor for TYPO3 14.3

Open **Scheduler → Recommended tasks** as an administrator in the live workspace. The same view is available beside Scheduler in the administration menu. Select tasks individually or by group. New tasks are recurring, disabled and disallow parallel runs. Review timing, retention and any external effects in Scheduler before enabling them. Configure the server to run `vendor/bin/typo3 scheduler:run` every minute.

## Local rules

[Configuration/Jobs.json](Configuration/Jobs.json) contains the catalog derived from T3Lab’s Scheduler guide. Each key is a stable identifier. Each entry defines a tier, registered TYPO3 task type or command name, five-field cron expression, conditions and translated explanation. Command defaults use named `arguments` and `options` without leading dashes. Native task defaults use `parameters`.

All conditions in `when` must match. The supported checks are

- `extension` checks the active TYPO3 extension key.
- `setting` compares a setting of that extension with an expected value, for example `["boostMode", 1]`.
- `multilingual` requires a site with at least two enabled languages. The language update command uses TYPO3’s active backend language packs.
- `mailSpool` checks for a file spool with a configured path.
- `perSolrSite` creates a candidate per Solr-enabled site root.
- `cacheBackends` fills in the installed cache backend classes.

The module checks registration and command arguments, then compares existing records by task type, including disabled tasks. It distinguishes table cleanup targets and Solr site roots. It leaves existing schedules alone. A registered command may still need local setup such as a delivery account. The catalog deliberately omits jobs requiring an arbitrary upload directory, a recipient address or a destructive recovery decision.

## Optional AI review

Set `scheduler_advisor.aiConfiguration` in TYPO3 extension settings to an active, accessible text configuration in `nr_llm`. T3Lab uses `code-assistant`. To switch models, configure the provider and model in `nr_llm` and change the configuration identifier. An empty identifier disables the review. Keep credentials with the provider.

Only an explicit review submits missing catalog IDs, tiers and cron expressions with a prompt in the backend language. IDs can indicate installed software. The module omits site names, record IDs, task parameters and credentials from the prompt. The provider may charge for the request. The response is limited to five matching catalog IDs and plain text advice. Selection and task creation remain separate from the model.

## Local checks

Run from the lab root.

```sh
ddev exec vendor/bin/phpunit -c Build/UnitTests.xml packages/scheduler_advisor/Tests/Unit
ddev exec vendor/bin/phpstan analyse -c phpstan.neon packages/scheduler_advisor/Classes
```
