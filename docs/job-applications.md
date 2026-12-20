# Job applications

The positions are fictional. Submissions are real. Review them in **Content → Applications**.
The public database export omits the application table. Keep uploads disabled while
the file storage is publicly accessible.

The form sends a notification to `jobs@webconsulting.at` and a localized receipt
to the applicant. DDEV captures both in Mailpit. The public lab uses `mbox` for
other forms. The job form submits both messages to `mail.your-server.de:587`
with mandatory STARTTLS. The authenticated mailbox is the From address and
envelope sender. Replies to receipts go to the jobs mailbox. Replies to
notifications go to the applicant. Sendmail remains installed but is not
a fallback. If delivery fails, the receipt page warns the applicant. Review
stored applications in TYPO3 during outages.

To provision or rotate the job account, pipe the password directly from the
password manager to `vendor/bin/typo3 sitepackage:jobs:smtp <mailbox>` as the web
user. The command uses the configured nr-vault provisioner and stores the
credentials encrypted under `jobs_smtp_account`. Server-side frontend access is
required for anonymous submissions. Leave the global mail transport unchanged.

After deploying the PHP changes, run the following in the web container as the
web user. Verify the page IDs against the output of the first command.

```sh
vendor/bin/typo3 sitepackage:seed-developer-tools --feature=jobs --allow-production
vendor/bin/typo3 sitepackage:films:seed --film=jobs --allow-production
vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=10934,10937,10938 --fail-on-missing --allow-production
vendor/bin/typo3 cache:flush --group=pages
```
