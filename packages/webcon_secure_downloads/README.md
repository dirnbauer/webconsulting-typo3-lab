# Secure Downloads backend for TYPO3 14

This extension replaces the backend module provided by `leuchtfeuer/secure-downloads` while keeping the module identifier `web_sdl_traffic`, group permissions and URL. The Composer dependency loads the replacement after the original. Removing the package and flushing TYPO3 caches restores the original module. No database migration or changes to file delivery are required.

Use the TYPO3 document header to switch between Files and Download log. The module uses TYPO3 backend components and the core stylesheet. The lab's Styleguide module provides the reference examples.

## Files

The inventory shows browsable storage using the Secure Downloads driver (`sdl`). It is independent of the selected page. Editors see readable files in their TYPO3 file mounts. Folder shortcuts require access to Media. The figures count files, folders containing those files and their combined size. The list is limited to 500 files per storage. Larger collections should be browsed in Media.

Administrators can open the download history of a file by selecting its download count. Counts include recorded events from all pages for the same FAL file UID. A count of zero means there are no matching log entries.

## Download log

The log follows the page tree. Administrators can also review all pages. The log reads existing entries even when logging is disabled. Switching logging on or off remains a system maintainer task in the Secure Downloads settings.

Filters use server time and include the entire final minute. Editors see numeric website user IDs. Administrators also see available usernames. Clearing requires an administrator, a confirmation and a POST with a token bound to the page. Clearing applies to the whole selected page or all pages regardless of filters. It is unavailable in the file-specific view.

## Local checks

Run from the lab root.

```sh
ddev exec vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php packages/webcon_secure_downloads/Tests/Unit
ddev exec vendor/bin/phpstan analyse --level=7 packages/webcon_secure_downloads/Classes
```
