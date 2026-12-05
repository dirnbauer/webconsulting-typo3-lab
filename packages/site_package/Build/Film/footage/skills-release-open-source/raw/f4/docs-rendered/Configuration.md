---
title: "Site settings"
manual: "Powermail Studio"
version: "0.1"
permalink: "https://docs.typo3.org/permalink/webconsulting/powermail-studio:configuration@0.1"
source: "Configuration.rst"
rendered: "2026-12-05T13:36:33+00:00"
---

# Site settings {#configuration}

The settings belong to the site set **Powermail Studio** (`webconsulting/powermail-studio`)
and are edited in **Site Management > Settings**.

Sender, receiver, mail folder and confirmation page are mapped into
`plugin.tx_powermail.settings.setup`, below what a plugin's FlexForm sets, and
only when they have a value: existing forms keep their own values.

-   **powermailStudio.storagePid**

    -   *Type:* int
    -   *Default:* 0

    Folder for new forms. Forms elsewhere in the site are still listed.

-   **powermailStudio.mailStoragePid**

    -   *Type:* int
    -   *Default:* 0

    Where Powermail stores submissions unless the plugin names a folder.

-   **powermailStudio.sender.name**

    -   *Type:* string
    -   *Default:* ''

    Default sender name. Administrators edit it in the "Mail defaults" band of the overview and the Delivery tab.

-   **powermailStudio.sender.email**

    -   *Type:* string
    -   *Default:* ''

    Default sender address (same band).

-   **powermailStudio.receiver.email**

    -   *Type:* string
    -   *Default:* ''

    Default receiver address (same band).

-   **powermailStudio.receiver.subject**

    -   *Type:* string
    -   *Default:* ''

    Default subject (same band).

-   **powermailStudio.confirmationPage**

    -   *Type:* int
    -   *Default:* 0

    Page shown after sending.

-   **powermailStudio.newForm.spamProtection**

    -   *Type:* bool
    -   *Default:* true

    Whether new forms start with spam protection.

-   **powermailStudio.newForm.privacyCheckbox**

    -   *Type:* bool
    -   *Default:* false

    Whether new forms start with a privacy checkbox.

-   **powermailStudio.newForm.privacyPage**

    -   *Type:* int
    -   *Default:* 0

    The privacy page the checkbox links to.

-   **powermailStudio.preview.typeNum**

    -   *Type:* int
    -   *Default:* 1764901

    Page type of the preview.

-   **powermailStudio.preview.template**

    -   *Type:* string
    -   *Default:* EXT:powermail_studio/Resources/Private/Templates/Preview/Form.fluid.html

    Fluid template of the preview.
