<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/** Keep the contract appendix readable after edits to the storefront translations. */
final readonly class DemoTerms
{
    private const KEYS = [
        'operator', 'steps', 'storage', 'conditions', 'digital', 'support', 'privacy', 'processing',
        'dataRights', 'right', 'returnPolicy', 'model', 'warranty', 'rights', 'mediation',
    ];

    public function __construct(private LanguageServiceFactory $languages) {}

    public function text(SiteLanguage $language): string
    {
        $labels = $this->languages->createFromSiteLanguage($language);
        $paragraphs = [];
        foreach (self::KEYS as $key) {
            $paragraphs[] = $labels->sL('LLL:EXT:site_package/Resources/Private/Language/nook.xlf:service.' . $key);
        }
        return implode("\n\n", $paragraphs);
    }
}
