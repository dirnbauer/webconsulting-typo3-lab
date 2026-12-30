# Scheduler Advisor for TYPO3 14.3

Open **Scheduler → Recommended tasks** as an administrator in the live workspace. The same view is available beside Scheduler in the administration menu. The module uses the components of the TYPO3 styleguide and ships no stylesheet of its own. Filter by name, extension or command, then select tasks individually or by group. The selection applies across groups. A warning appears if the Scheduler has not run automatically within the last hour. Before it creates anything, the module warns that the tasks will change the installation and lists the selected ones that delete or anonymise data. New tasks are recurring, disabled and disallow parallel runs. Review timing, retention and any external effects in Scheduler before enabling them. Configure the server to run `vendor/bin/typo3 scheduler:run` every minute.

## Command line

`scheduler:suggest` prints the same recommendations in the terminal. It only reads. It creates no task, changes nothing and contacts no AI provider.

```sh
vendor/bin/typo3 scheduler:suggest                  # recommended tasks that do not exist yet
vendor/bin/typo3 scheduler:suggest --all            # also the existing ones, with their state
vendor/bin/typo3 scheduler:suggest --tier=essential # essential, recommended or optional
vendor/bin/typo3 scheduler:suggest --language=de    # names and reasons in en, de, zh or hu
vendor/bin/typo3 scheduler:suggest --format=json    # for scripts
```

The exit code is `0` even when tasks are missing, and `2` for an unknown option value. In JSON, `status` is `missing`, `enabled` or `disabled`, and `task` is the uid of the existing task.

## Local rules

[Configuration/Jobs.json](Configuration/Jobs.json) contains the catalog derived from T3Lab’s Scheduler guide. Each key is a stable identifier. Each entry defines a readable translated name, a tier, registered TYPO3 task type or command name, five-field cron expression, conditions and translated explanation. Command defaults use named `arguments` and `options` without leading dashes. Native task defaults use `parameters`. Set `removesData` to `true` for a job that deletes or anonymises data. It gets a badge and is named in the warning before creation.

All conditions in `when` must match. The supported checks are

- `extension` checks the active TYPO3 extension key.
- `setting` compares a setting of that extension with an expected value, for example `["boostMode", 1]`.
- `multilingual` requires a site with at least two enabled languages. The language update command uses TYPO3’s active backend language packs.
- `mailSpool` checks for a file spool with a configured path.
- `perSolrSite` creates a candidate per Solr-enabled site root.
- `cacheBackends` fills in the installed cache backend classes.

The module checks registration and command arguments, then compares existing records by task type, including disabled tasks. It distinguishes table cleanup targets and Solr site roots. It leaves existing schedules alone. A registered command may still need local setup such as a delivery account. The catalog deliberately omits jobs requiring an arbitrary upload directory, a recipient address or a destructive recovery decision.

## Optional AI review

Set `scheduler_advisor.aiConfiguration` in TYPO3 extension settings to an active, accessible text configuration in `nr_llm`. T3Lab uses a dedicated `scheduler-advisor` configuration on GPT-6.2 Sol. To switch models, configure the provider and model in `nr_llm` and change the configuration identifier. An empty identifier disables the review. Keep credentials with the provider.

Only an explicit review sends the missing catalog IDs, tiers and proposed cron expressions to the provider. IDs can indicate installed software. The module omits site names, record IDs, task parameters and credentials from the prompt. The provider may charge for the request.

The review ranks up to five tasks in the backend language. Each suggestion explains the impact of leaving the task unscheduled and gives one check before enabling it. The module adds the schedule and links to all matching sites locally. The check also appears beside each affected task. The model cannot select, create or change tasks.

## Local checks

Run from the lab root.

```sh
ddev exec vendor/bin/phpunit -c Build/UnitTests.xml packages/scheduler_advisor/Tests/Unit
ddev exec vendor/bin/phpstan analyse -c phpstan.neon packages/scheduler_advisor/Classes
```
