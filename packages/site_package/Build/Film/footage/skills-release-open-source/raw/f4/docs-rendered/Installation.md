---
title: "Installation"
manual: "Powermail Studio"
version: "0.1"
permalink: "https://docs.typo3.org/permalink/webconsulting/powermail-studio:installation@0.1"
source: "Installation.rst"
rendered: "2026-12-05T13:36:33+00:00"
---

# Installation {#installation}

**Install and set up the extension**

```bash
composer require webconsulting/powermail-studio
vendor/bin/typo3 extension:setup -e powermail_studio
```

Add the site set **Powermail Studio** (`webconsulting/powermail-studio`) to the
site and give it a folder for new forms:

**Create the folder for new forms**

```bash
vendor/bin/typo3 powermail-studio:setup-storage --site=<identifier>
vendor/bin/typo3 powermail-studio:setup-storage --site=<identifier> --write-setting
```

The second call also writes the setting; it rewrites `settings.yaml`
without comments.

Requirements: TYPO3 14.3, PHP 8.4, Powermail 14.3. powermail_cond (rules) and
webcon_jev (Jev routing) are optional.
