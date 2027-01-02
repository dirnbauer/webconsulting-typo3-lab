<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Webconsulting\SitePackage\Search\SearchStatisticsPolicy;

/** Whether "Frequent searches" shows sample entries. */
final class SampleSearchesViewHelper extends AbstractViewHelper
{
    public function render(): bool
    {
        return !SearchStatisticsPolicy::records();
    }
}
