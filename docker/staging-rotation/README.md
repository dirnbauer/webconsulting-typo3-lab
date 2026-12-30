# TYPO3 Lab staging credential rotation

The systemd timer on the Coolify host runs at 04:45 UTC daily and catches up
after downtime. It replaces the pair after 90 days or when the Coolify token
has 30 days left. The replacements expire after 360 days. Only the Lab
project's protected, masked, hidden variables `LAB_SYNC_TOKEN` (staging-sync)
and `LAB_STAGING_TOKEN_B64` (staging) change. The UUID is a target check.
No administrator token is stored in CI.

The installed PHP code uses Coolify's existing GitLab server connection with
strict host key checking. The new Coolify credential travels over SSH stdin.
GitLab checks the project bot's repository scope and branch permissions.
Coolify tests the staging-only credential against the application API.
The CI variable switch uses a single transaction. Previous credentials
remain valid during verification. The timer never deploys production.

On the next check, the service compares the bot, CI trace, deployment ID,
commit, timestamps, API use and application health. Only a verified deployment
retires the old pair. After a day without a release it can retry just the
last successful staging job once, provided both branch heads and the deployed
revision still match. This can briefly interrupt staging. A skipped job
cannot retire credentials.

## Installation

Review changes before installing. The host executes a root-owned copy and
never pulls scripts automatically from a branch. Keep these files outside
the application images. Requires the Coolify and GitLab containers and their
native application services. Check compatibility after upgrading either.

1. Copy `run`, `coolify.inc` and `gitlab.rb` to
   `/var/lib/typo3-lab-rollout/rotation` (root only, directory 0700, run 0700).
2. In `/etc/typo3-lab-staging-rotation.conf` (root, 0600) set `LAB_UUID`
   to the staging application UUID, `LAB_GITLAB_HOST` to the Coolify-managed
   GitLab server IP, `LAB_GITLAB_CONTAINER` to its GitLab container name and
   `LAB_MAINTAINER` to the authorised GitLab maintainer's numeric ID.
   The file contains identifiers only.
3. Install both units in `/etc/systemd/system`. Run `systemctl daemon-reload`,
   start the service once and enable the timer with
   `systemctl enable --now typo3-lab-staging-rotation.timer`.

## Operation

Run `ruby docker/staging-rotation/test_rotation.rb` for the receipt tests.
For preflight, export the four identifiers from the host configuration
and run the installed `./run check`. Use `./run rotate` for early rotation.
An existing overlap always takes precedence over a new rotation.

Inspect `journalctl -u typo3-lab-staging-rotation.service` for expiration
dates, transitions and failures. Missing proof after three days, an imminent
GitLab expiry out of step with Coolify, failed deployment or permission drift
fails the service. Check the latest develop pipeline and Coolify deployment,
repair the cause and start the service again. If interrupted before the
switch, an unused candidate is discarded on reconciliation. A failed
verification retains the previous tokens but does not restore old variable
values automatically. Never print secrets or raw runner input while debugging.
Stop the timer to suspend rotation without affecting either deployment.
