<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Webconsulting\WebconOpenData\Api\SolrReader;
use Webconsulting\WebconOpenData\Catalog;

final class PublishedCollectionsTest extends TestCase
{
    #[Test]
    public function pagesAndBlogRequireExplicitPublicationWithPublicPageAccess(): void
    {
        $definitions = Yaml::parseFile(dirname(__DIR__, 2) . '/Configuration/Datasets.yaml');
        $pages = Catalog::dataset('pages', $definitions['pages'], 'de');
        $blog = Catalog::dataset('blog', $definitions['blog'], 'de');
        $page = ['siteHash' => 'lab', 'type' => 'pages', 'uid' => 3, 'title' => 'Story', 'access' => ['c:0']];
        self::assertNull(SolrReader::project($pages, 'lab', $page));
        $page['openDataPageType_intS'] = 1;
        self::assertSame('Story', SolrReader::project($pages, 'lab', $page)['title']);
        self::assertNull(SolrReader::project($blog, 'lab', $page));
        $page['openDataPageType_intS'] = 137;
        self::assertSame(3, SolrReader::project($blog, 'lab', $page)['id']);
        self::assertNull(SolrReader::project($blog, 'other', $page));
        foreach ([['c:0', 'c:1'], ['r:0'], ['c:3'], []] as $access) {
            self::assertNull(SolrReader::project($blog, 'lab', ['access' => $access] + $page));
        }
    }

    #[Test]
    public function embeddedRowsRespectTheParentAccessExpiryAndOnlyReturnListedFields(): void
    {
        $definitions = Yaml::parseFile(dirname(__DIR__, 2) . '/Configuration/Datasets.yaml');
        foreach (['tt_content', 'products', 'reviews'] as $name) {
            $dataset = Catalog::dataset($name, $definitions[$name], 'en');
            $page = [
                'siteHash' => 'lab', 'type' => 'pages', 'access' => ['c:0'], 'openDataPageType_intS' => 1,
                $dataset['items'] => [
                    '{"uid":17,"internal":"secret","endtime":0}', '{"uid":18,"endtime":123}', '{"uid":19,"endtime":124}',
                ],
            ];
            self::assertNull(SolrReader::project($dataset, 'lab', $page));
            $rows = SolrReader::elements($dataset, 'lab', $page, 123);
            self::assertSame([17, 19], array_column($rows, 'id'));
            self::assertArrayNotHasKey('internal', $rows[0]);
            self::assertArrayNotHasKey('endtime', $rows[0]);
            self::assertSame([], SolrReader::elements($dataset, 'other', $page, 123));
            self::assertSame([], SolrReader::elements($dataset, 'lab', ['access' => ['c:2']] + $page, 123));
            unset($page['openDataPageType_intS']);
            self::assertSame([], SolrReader::elements($dataset, 'lab', $page, 123));
        }
    }

    #[Test]
    public function unscopedCollectionsAndRawQueriesCannotBePublished(): void
    {
        foreach ([
            ['type' => 'tx_webconopendata_token'],
            ['pageType' => '137 OR *:*'],
            ['items' => '*'],
            ['items' => 'private_stringM'],
            ['fields' => ['all' => 'openDataProducts_stringM']],
        ] as $invalid) {
            try {
                Catalog::dataset('sample', $invalid + ['type' => 'pages', 'fields' => ['id' => 'uid']], 'en');
                self::fail('Accepted unsafe collection mapping.');
            } catch (\UnexpectedValueException $error) {
                self::assertNotEmpty($error->getMessage());
            }
        }
    }
}
