<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\OpenData;

use ApacheSolrForTypo3\Solr\Event\Indexing\BeforePageDocumentIsProcessedForIndexingEvent;
use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Frontend\Page\PageInformation;
use Webconsulting\SitePackage\Features\Shop\Nook;
use Webconsulting\WebconOpenData\Catalog;

/**
 * Keep the public content elements on their page document. Removing the
 * page, changing its access or replacing its translation also removes the
 * previous elements from the API, without adding duplicate search results.
 */
#[AsEventListener('site-package/open-data-page')]
final readonly class PublishedPage
{
    private const array COPY = [
        'bodytext', 'description', 'content', 'intro', 'intro_text', 'lead',
        'body', 'text', 'quote', 'quote_text', 'description_text',
    ];

    public function __construct(private ConnectionPool $pool, private ShopCatalogue $shop) {}

    public function __invoke(BeforePageDocumentIsProcessedForIndexingEvent $event): void
    {
        $site = $event->getSite();
        $document = $event->getDocument();
        $page = $event->getRequest()->getAttribute('frontend.page.information');
        if ($site->getIdentifier() !== 'desiderio' || !Catalog::enabled($site)
            || !$page instanceof PageInformation || (array)$document['access'] !== ['c:0']
            || !self::publicPage($page->getPageRecord(), $page->getRootLine())) {
            return;
        }
        $document->setField('openDataPageType_intS', (int)$page->getPageRecord()['doktype']);
        $text = self::plain((string)$document['content']);
        $language = $event->getSiteLanguage()->getLanguageId();
        if ((int)$document['uid'] === Nook::SHOP) {
            $this->shop->append($document, $event->getSiteLanguage());
        }
        $query = $this->pool->getQueryBuilderForTable('tt_content');
        $rows = $query->select('uid', 'l18n_parent', 'CType', 'header', 'header_layout', 'endtime', ...self::COPY)
            ->from('tt_content')
            ->where(
                $query->expr()->eq('pid', (int)$document['uid']),
                $query->expr()->eq('t3ver_wsid', 0),
                $query->expr()->eq('colPos', 0),
                $query->expr()->in('sys_language_uid', [-1, $language]),
                $query->expr()->in('fe_group', $query->createNamedParameter(['', '0'], ArrayParameterType::STRING)),
            )
            ->orderBy('sorting')->addOrderBy('uid')
            ->executeQuery()->iterateAssociative();
        $elements = [];
        foreach ($rows as $row) {
            $header = (int)$row['header_layout'] === 100 ? '' : self::visibleText($row['header'], $text);
            $parts = [];
            foreach (self::COPY as $key) {
                $part = self::visibleText($row[$key], $text);
                if ($part !== '' && $part !== $header) {
                    $parts[] = $part;
                }
            }
            $uid = (int)$row['l18n_parent'] ?: (int)$row['uid'];
            $elements[] = json_encode([
                'uid' => $uid, 'pid' => (int)$document['uid'], 'CType' => $row['CType'],
                'header' => $header, 'bodytext' => implode("\n", array_unique($parts)),
                'url' => $document['url'] . '#c' . $uid, 'endtime' => (int)$row['endtime'],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if ($elements !== []) {
            $document->setField('openDataElements_stringM', $elements);
        }
    }

    /**
     * @param array<string, mixed> $record
     * @param array<int, array<string, mixed>> $rootline
     */
    public static function publicPage(array $record, array $rootline): bool
    {
        if (!empty($record['no_search']) || !empty($record['tx_pagepassword_enable'])
            || !empty($record['hidden']) || !empty($record['fe_group']) || !empty($record['t3ver_wsid'])) {
            return false;
        }
        foreach ($rootline as $parent) {
            if (!empty($parent['tx_pagepassword_enable']) && !empty($parent['tx_pagepassword_extend_to_subpages'])) {
                return false;
            }
        }
        return true;
    }

    /** Only publish complete phrases that the anonymous page actually rendered. */
    public static function visibleText(?string $field, string $page): string
    {
        $value = self::plain((string)$field);
        return $value !== '' && str_contains($page, $value) ? $value : '';
    }

    private static function plain(string $html): string
    {
        $value = strip_tags((string)preg_replace('~</?(?:p|br|div|li|h[1-6])\b[^>]*>~i', ' ', $html));
        return trim((string)preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
