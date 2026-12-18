<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;

final class GuideLanguageViewHelper extends AbstractRequestAwareViewHelper
{
    public function render(): string
    {
        $language = $this->request()?->getAttribute('language');
        $code = $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en';
        return in_array($code, DeveloperToolsPayload::LANGUAGES, true) ? $code : 'en';
    }
}
