<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Components;

use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\Component\AbstractComponentCollection;
use TYPO3Fluid\Fluid\View\TemplatePaths;

/** Shop controls shared by the product list, product detail, bag and checkout. */
final class ShopCollection extends AbstractComponentCollection
{
    public function getTemplatePaths(): TemplatePaths
    {
        $paths = new TemplatePaths();
        $paths->setTemplateRootPaths([
            GeneralUtility::getFileAbsFileName('EXT:site_package/Resources/Private/Extensions/Commerce/Components/'),
        ]);
        return $paths;
    }
}
