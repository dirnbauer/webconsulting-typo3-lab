<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\DataHandling\PageDoktypeRegistry;
use TYPO3\CMS\Core\Http\{NormalizedParams, RequestFactory, ServerRequest};
use TYPO3\CMS\Core\LinkHandling\{LinkService, TypoLinkCodecService};
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScriptFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Page\PageInformationFactory;
use TYPO3\CMS\Frontend\Typolink\UnableToLinkException;

/** Build the original frontend context in process. There is no shared key or public resolver endpoint. */
final class RecordResolver
{
    private const REFUSED = [401, 403, 429];
    /** @var array<string, bool> Websites that refuse their own server, for example with a password or a firewall. */
    private array $closed = [];

    public function __construct(
        private readonly PageInformationFactory $pages,
        private readonly FrontendTypoScriptFactory $typoScript,
        private readonly Context $context,
        private readonly RequestFactory $http,
        private readonly PageDoktypeRegistry $pageTypes,
    ) {}

    /** Every scan asks the website again. */
    public function start(Site $site): void
    {
        unset($this->closed[$site->getIdentifier()]);
    }

    public function check(Site $site, string $table, array $row, string $handler, string $target): ?array
    {
        $review = ['handler' => $handler, 'state' => 'review', 'reason' => 'Verify this detail route in the original site language.'];
        $field = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';
        $language = (int)($row[$field] ?? 0);
        if ($language < 0) {
            return $review;
        }
        $pageId = $table === 'pages' ? (int)($row['l10n_parent'] ?: $row['uid']) : (int)$row['pid'];
        $original = $this->context->getAspect('language');
        try {
            // Nobody opens a folder. Its records appear on other pages of the site.
            $folder = !$this->pageTypes->isPageTypeViewable((int)(BackendUtility::getRecord('pages', $pageId, 'doktype')['doktype'] ?? 0));
            $request = $this->request($site, $folder ? $site->getRootPageId() : $pageId, $language);
            $renderer = GeneralUtility::makeInstance(ContentObjectRenderer::class);
            $renderer->setRequest($request);
            $renderer->start($row, $table);
            $link = $renderer->createLink('', ['parameter' => $target, 'forceAbsoluteUrl' => true]);
            $parameter = GeneralUtility::makeInstance(TypoLinkCodecService::class)->decode((string)($link->getLinkConfiguration()['parameter'] ?? ''));
            $details = GeneralUtility::makeInstance(LinkService::class)->resolve($parameter['url'] ?? '');
            if (($details['type'] ?? '') === 'page' && (int)($details['pageuid'] ?? 0) > 0) {
                $review['detailPageId'] = (int)$details['pageuid'];
            }
            $url = $link->getUrl();
            $parts = parse_url($url);
            $base = $site->getLanguageById($language)->getBase();
            if (!$parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
                || ($parts['host'] ?? '') !== $base->getHost() || ($parts['port'] ?? 443) !== ($base->getPort() ?? 443)
                || mb_strlen($url) > 4000 || preg_match('/(^|\.)typo3\.org$/iD', rtrim($base->getHost(), '.'))) {
                return $review;
            }
            $review['resolvedUrl'] = $url;
            // The record exists and TYPO3 builds its address. A closed website says nothing about the link.
            $unopened = [...$review, 'state' => 'unopened'];
            $key = $site->getIdentifier();
            if ($this->closed[$key] ?? false) {
                return $unopened;
            }
            $code = $this->status($url);
            if (in_array($code, self::REFUSED, true) && ($this->closed[$key] ??= in_array($this->status((string)$base), self::REFUSED, true))) {
                return $unopened;
            }
            if (in_array($code, [404, 410], true)) {
                return [...$review, 'state' => 'broken', 'reason' => 'The detail page returned HTTP ' . $code . '.'];
            }
            return $code >= 200 && $code < 300 ? null : $review;
        } catch (UnableToLinkException) {
            // The page that shows the record of a folder may have a configuration of its own.
            return $folder ? $review : [...$review, 'state' => 'broken', 'reason' => 'TYPO3 cannot build the configured record link.'];
        } catch (\Throwable) {
            return $review;
        } finally {
            $this->context->setAspect('language', $original);
        }
    }

    private function status(string $url): int
    {
        $response = $this->http->request($url, 'GET', ['timeout' => 15, 'allow_redirects' => false, 'http_errors' => false, 'stream' => true]);
        $response->getBody()->close();
        return $response->getStatusCode();
    }

    private function request(Site $site, int $pageId, int $language): ServerRequest
    {
        $locale = $site->getLanguageById($language);
        $url = $site->getRouter()->generateUri($pageId, ['_language' => $locale]);
        $request = (new ServerRequest($url, 'GET', serverParams: [
            'HTTP_HOST' => $url->getAuthority(), 'REQUEST_URI' => $url->getPath(), 'HTTPS' => $url->getScheme() === 'https' ? 'on' : 'off',
            'SCRIPT_NAME' => '/index.php', 'REMOTE_ADDR' => '127.0.0.1',
        ]))->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('routing', new PageArguments($pageId, '0', []))
            ->withAttribute('site', $site)->withAttribute('language', $locale);
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $info = $this->pages->create($request);
        $request = $request->withAttribute('frontend.page.information', $info);
        $root = $info->getRootLine();
        ksort($root);
        $variables = ['request' => $request, 'pageId' => $pageId, 'page' => $info->getPageRecord(), 'fullRootLine' => $root,
            'localRootLine' => $info->getLocalRootLine(), 'site' => $site, 'siteLanguage' => $locale];
        $templates = $info->getSysTemplateRows();
        $settings = $this->typoScript->createSettingsAndSetupConditions($site, $templates, $variables, null);
        $setup = $this->typoScript->createSetupConfigOrFullSetup(true, $settings, $site, $templates, $variables, '0', null, $request);
        return $request->withAttribute('frontend.typoscript', $setup);
    }
}
