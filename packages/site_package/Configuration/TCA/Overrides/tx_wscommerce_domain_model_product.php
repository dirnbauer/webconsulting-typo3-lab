<?php

declare(strict_types=1);

// Commerce always reads these relations from the original product. TYPO3
// would synchronise an excluded inline field by copying its children on
// every translated save, including approved reviews. Edit them once instead.
foreach (['reviews', 'links_related'] as $field) {
    if (isset($GLOBALS['TCA']['tx_wscommerce_domain_model_product']['columns'][$field])) {
        unset($GLOBALS['TCA']['tx_wscommerce_domain_model_product']['columns'][$field]['l10n_mode']);
        $GLOBALS['TCA']['tx_wscommerce_domain_model_product']['columns'][$field]['displayCond'] = 'FIELD:sys_language_uid:<=:0';
    }
}
