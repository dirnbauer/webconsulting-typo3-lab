# Job applications

The positions are fictional. Submissions are real. Review them in **Content → Applications**.
The public database export omits the application table. Keep uploads disabled while
the file storage is publicly accessible.

The form sends a notification to `jobs@webconsulting.at` and a localized receipt
to the applicant. DDEV captures both in Mailpit. The public lab uses `mbox` for
other forms. To enable SMTP only for job applications, provision the app password
in the existing secrets volume as `/run/typo3-secrets/jobs-smtp-password`, readable
only by the web user. The server, port, username and implicit TLS setting come
from the existing `TYPO3_MAIL_SMTP_*` environment variables. STARTTLS is required
when implicit TLS is off. Leave the global transport unchanged.

Without the credential, TYPO3 retains the application and reports the delivery
failure on the receipt page. There is no automatic retry. Check the Applications
module for submissions made during an outage.

After deploying the PHP changes, run the following in the web container as the
web user. Verify the page IDs against the output of the first command.

```sh
vendor/bin/typo3 sitepackage:seed-developer-tools --feature=jobs --allow-production
vendor/bin/typo3 sitepackage:films:seed --film=jobs --allow-production
vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=10934,10937,10938 --fail-on-missing --allow-production
vendor/bin/typo3 cache:flush --group=pages
```
