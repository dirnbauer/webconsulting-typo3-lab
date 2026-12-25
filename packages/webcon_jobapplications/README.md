# Applications for TYPO3 14.3

This extension replaces the backend module of itx/jobapplications 5.1.2 via
BeforeModuleCreationEvent. It keeps the jobapplications_backend identifier,
the existing module URL, menu entry, dashboard launcher and live workspace
requirement. The frontend and database schema stay unchanged.

## Usage

Open **Content → Applications**. All applications excludes the archive.
The other tabs use the configured new and end flags. An application without a
status appears under In progress. The numbers reflect the current filters.
Click a column heading to sort, a name to open the details, or the dropdown
beside a status to change it. Only configured successors are available.
Archive and restore are available in the detail view.

The search matches words across first name, last name, email and job title.
Only an opaque reference travels in links. The ten latest search terms live
in the current backend session. Reset clears the active filters. A link from
an expired session cannot restore its search term.

The interface supports English and German. Job titles, contact names and
workflow labels are taken from the linked records. **Manage statuses** lists
active statuses and opens TYPO3 FormEngine for editing. Create additional
status records in the Records module. The upstream SQL reset and one-click
permanent deletion are intentionally omitted.

## Access and installation

Grant module access only to users who may review applications. Non-admins
also need a page mount and read permission on the application folder plus
language access. Changing the workflow or archive flag requires content
editing on that page. Only admins see the FormEngine and workflow settings
links. Downloads require access to the application, a matching file reference
and FAL read permission. Protect the underlying storage separately.

The lab installs the extension via a Composer path repository. Run
`ddev composer install` followed by `ddev exec vendor/bin/typo3 cache:flush -g system`
after pulling changes. Removing the package and flushing system caches
restores the original module. No data migration is required.

## Verification

Run the following from the lab root.

~~~sh
ddev exec vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php packages/webcon_jobapplications/Tests/Unit
ddev exec vendor/bin/phpstan analyse -l 8 --no-progress --memory-limit=1G packages/webcon_jobapplications/Classes
~~~
