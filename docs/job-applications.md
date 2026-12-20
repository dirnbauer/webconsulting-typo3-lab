# Job applications

The positions are fictional. Submissions are real. Review them in **Content → Applications**.
The public database export omits the application table. Keep uploads disabled while
the file storage is publicly accessible.

The form sends a notification to `jobs@webconsulting.at` and a localized receipt
to the applicant. DDEV captures both in Mailpit. The public lab uses `mbox` for
other forms. The production web image installs Debian Sendmail and sets
`TYPO3_JOBS_SENDMAIL=1`. The form invokes the submission program as the web
user, using DNS MX records for outbound delivery. It starts no SMTP listener.
A deferred or rejected message triggers a warning on the receipt page. There
is no queue runner. Review stored applications in TYPO3 during mail outages.

To use authenticated SMTP instead, provision an app password as
`/run/typo3-secrets/jobs-smtp-password` in the existing secrets volume,
readable only by the web user. The server, port, username and implicit TLS
setting come from the existing `TYPO3_MAIL_SMTP_*` environment variables.
Leave the global mail transport unchanged.

After deploying the PHP changes, run the following in the web container as the
web user. Verify the page IDs against the output of the first command.

```sh
vendor/bin/typo3 sitepackage:seed-developer-tools --feature=jobs --allow-production
vendor/bin/typo3 sitepackage:films:seed --film=jobs --allow-production
vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=10934,10937,10938 --fail-on-missing --allow-production
vendor/bin/typo3 cache:flush --group=pages
```
