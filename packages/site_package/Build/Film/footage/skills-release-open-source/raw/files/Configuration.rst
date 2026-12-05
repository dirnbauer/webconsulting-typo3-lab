.. _configuration:

Site settings
=============

The settings belong to the site set **Powermail Studio** (``webconsulting/powermail-studio``)
and are edited in :guilabel:`Site Management > Settings`.

Sender, receiver, mail folder and confirmation page are mapped into
``plugin.tx_powermail.settings.setup``, below what a plugin's FlexForm sets, and
only when they have a value: existing forms keep their own values.

.. confval:: powermailStudio.storagePid
    :name: powermailstudio-storagepid
    :type: int
    :default: 0

    Folder for new forms. Forms elsewhere in the site are still listed.

.. confval:: powermailStudio.mailStoragePid
    :name: powermailstudio-mailstoragepid
    :type: int
    :default: 0

    Where Powermail stores submissions unless the plugin names a folder.

.. confval:: powermailStudio.sender.name
    :name: powermailstudio-sender-name
    :type: string
    :default: ''

    Default sender name. Administrators edit it in the "Mail defaults" band of the overview and the Delivery tab.

.. confval:: powermailStudio.sender.email
    :name: powermailstudio-sender-email
    :type: string
    :default: ''

    Default sender address (same band).

.. confval:: powermailStudio.receiver.email
    :name: powermailstudio-receiver-email
    :type: string
    :default: ''

    Default receiver address (same band).

.. confval:: powermailStudio.receiver.subject
    :name: powermailstudio-receiver-subject
    :type: string
    :default: ''

    Default subject (same band).

.. confval:: powermailStudio.confirmationPage
    :name: powermailstudio-confirmationpage
    :type: int
    :default: 0

    Page shown after sending.

.. confval:: powermailStudio.newForm.spamProtection
    :name: powermailstudio-newform-spamprotection
    :type: bool
    :default: true

    Whether new forms start with spam protection.

.. confval:: powermailStudio.newForm.privacyCheckbox
    :name: powermailstudio-newform-privacycheckbox
    :type: bool
    :default: false

    Whether new forms start with a privacy checkbox.

.. confval:: powermailStudio.newForm.privacyPage
    :name: powermailstudio-newform-privacypage
    :type: int
    :default: 0

    The privacy page the checkbox links to.

.. confval:: powermailStudio.preview.typeNum
    :name: powermailstudio-preview-typenum
    :type: int
    :default: 1764901

    Page type of the preview.

.. confval:: powermailStudio.preview.template
    :name: powermailstudio-preview-template
    :type: string
    :default: EXT:powermail_studio/Resources/Private/Templates/Preview/Form.fluid.html

    Fluid template of the preview.
