<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Frontend;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use Webconsulting\WebconOpenData\Api\ExportEndpoint;
use Webconsulting\WebconOpenData\Catalog;
use Webconsulting\WebconOpenData\Token\MemberAccess;
use Webconsulting\WebconOpenData\Token\TokenStore;

final readonly class Elements
{
    public function __construct(private ViewFactoryInterface $views, private Catalog $catalog, private MemberAccess $access) {}

    /** @param array<string, mixed> $configuration */
    #[AsAllowedCallable]
    public function render(string $content, array $configuration, ServerRequestInterface $request): string
    {
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');
        if (!$site instanceof Site || !$language instanceof SiteLanguage || !Catalog::enabled($site)) {
            return '';
        }
        $profile = ($configuration['view'] ?? '') === 'Tokens';
        $owner = MemberAccess::owner($request);
        if ($profile && !$owner) {
            return '';
        }
        $settings = $site->getSettings();
        $demo = $owner !== null && MemberAccess::isDemo($site, $owner);
        $api = rtrim((string)$language->getBase(), '/') . Catalog::PATH;
        $partials = ['EXT:webcon_open_data/Resources/Private/Partials/'];
        $desiderio = ExtensionManagementUtility::isLoaded('desiderio');
        if ($desiderio) {
            $partials[] = $partials[0] . 'Desiderio/';
        }
        $view = $this->views->create(new ViewFactoryData(
            templateRootPaths: ['EXT:webcon_open_data/Resources/Private/Templates/'],
            partialRootPaths: $partials,
            layoutRootPaths: ['EXT:webcon_open_data/Resources/Private/Layouts/'],
            request: $request,
        ));
        $view->assignMultiple([
            'layout' => $desiderio ? 'Desiderio' : 'Default',
            'api' => $api,
            'limit' => Catalog::limit($site),
            'member' => $owner !== null,
            'eligible' => $owner !== null && $this->access->eligible($site, $owner),
            'demo' => $demo,
            'catalogPid' => (int)$settings->get('openData.catalogPid'),
            'profilePid' => (int)$settings->get('openData.profilePid'),
            'registerPid' => (int)$settings->get('openData.registerPid'),
            'loginPid' => (int)$settings->get('openData.loginPid'),
        ]);
        if ($profile) {
            $view->assignMultiple(['days' => TokenStore::DAYS, 'maxActive' => $demo ? 1 : TokenStore::MAX_ACTIVE]);
            return $view->render('Tokens');
        }

        $formats = Catalog::formats($site);
        $datasets = $this->catalog->datasets($site, $language);
        if (!$datasets || !$formats) {
            return '';
        }
        $view->assignMultiple([
            'datasets' => $datasets,
            'formats' => $formats,
            'example' => $api . array_key_first($datasets) . '.' . $formats[0],
            'pageSize' => ExportEndpoint::PAGE_SIZE,
        ]);
        return $view->render('Catalog');
    }
}
