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

## Checking production email

Hetzner manages the DNS records for `curt.at` separately from deployments.
The job form uses DKIM selector `default2309`. DMARC is in monitoring mode for
the domain (`p=none`) and its subdomains (`sp=none`). Both DKIM and SPF use
relaxed alignment (`adkim=r`, `aspf=r`).

Receiving mail servers can send aggregate DMARC reports to `dmarc@curt.at`
(`rua=mailto:dmarc@curt.at`). Review the reports to identify legitimate
senders and resolve any alignment failures before switching to `quarantine`
or `reject`.

Run `bash Build/Scripts/check-job-mail-dns.sh` with `dig` installed. It checks
that the authoritative servers agree on SPF, DKIM and DMARC. After a key
rotation, pass the new selector as the first argument.

For an end-to-end check, submit one clearly marked test application with an
inbox you control. Confirm the application was saved, both messages were
accepted and the new receipt's receiving server reports `spf=pass`, `dkim=pass`
and `dmarc=pass` for the expected sender domain. Verify replies go to
`jobs@webconsulting.at`, then remove only the test application.

## Job search with Solr

Under **Jobs and applications → Job search with Solr**, open `/desiderio/extensions/jobs/search/`.
The existing list at `/desiderio/extensions/jobs/list/` stays available. These examples use
the 40 fictional postings in the lab. Each quick search starts a fresh search.
Submitting a keyword keeps the selected filters.

| Visitor goal | Try it | Expected outcome |
| --- | --- | --- |
| Work part-time in Vienna | Choose **Part-time in Vienna**, then search for `PHP`. | Two positions match the schedule and city. Adding PHP leaves the TYPO3 developer position. |
| Start a career remotely | Choose **Entry-level remote jobs**. | Four postings match both filters. Remove the career level to see all six remote jobs. |
| Get practical experience | Choose **Internships** and follow the job title. | The front-end internship opens in the existing job detail view. |
| Explore an industry | Select **Information technology** under Category, then **Remote possible**. | Eight IT roles narrow to four. Each filter can be removed separately. |
| Find a skill or employer | Type `PHP` and choose a suggested job, or search for `Brückstein`. | Suggestions lead straight to job details. The employer search returns four jobs. |
| Recover from an empty search | Search for `xyzzzz123`, then choose **Show all jobs**. | The empty state gives guidance and the link restores the full list. |

The JobSearch site set scopes EXT:solr results and suggestions to postings on
this slug. It reuses Desiderio's job index, facet mappings, responsive filters,
suggest controller and result bar. The Fluid organism `JobSearch` composes the
search controls and quick links. The `JobResult` molecule combines the Desiderio
record card, badges, highlighted snippets and job facts. The quick links use the
indexed city and career level in the page language. Keep the `vienna` and `entry`
translations in sync with the sample records.

## Updating the job pages

Run the following in the web container as the web user. Verify the page IDs
and set `JOBS_SEARCH_UID` to the default-language page UID for
`/desiderio/extensions/jobs/search` after seeding. The UID varies by installation.

```sh
vendor/bin/typo3 sitepackage:seed-developer-tools --feature=jobs --allow-production
vendor/bin/typo3 sitepackage:films:seed --film=jobs --allow-production
vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages="10934,10937,10938,${JOBS_SEARCH_UID:?Set the job search page UID}" --fail-on-missing --allow-production
vendor/bin/typo3 cache:flush --group=system
vendor/bin/typo3 cache:flush --group=pages
```
