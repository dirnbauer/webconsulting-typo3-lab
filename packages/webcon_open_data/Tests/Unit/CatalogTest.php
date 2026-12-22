<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Webconsulting\WebconOpenData\Api\SolrReader;
use Webconsulting\WebconOpenData\Catalog;

final class CatalogTest extends TestCase
{
    private const array DEFINITION = ['type' => 'tt_address', 'fields' => ['id' => 'uid', 'city' => 'city_stringM']];

    #[Test]
    public function theExtendedCatalogueKeepsTheDefaultExportsOptIn(): void
    {
        $base = dirname(__DIR__, 2) . '/Configuration/';
        $definitions = Yaml::parseFile($base . 'Datasets.yaml');
        $settings = Yaml::parseFile($base . 'Sets/OpenData/settings.definitions.yaml')['settings'];
        self::assertFalse($settings['openData.enabled']['default']);
        $defaults = $settings['openData.endpoints']['default'];
        self::assertSame(['addresses', 'events', 'jobs', 'glossary'], $defaults);
        self::assertSame([], array_diff($defaults, array_keys($definitions)));
        self::assertSame($settings['openData.formats']['default'], array_keys(Catalog::FORMATS));
        foreach ($definitions as $key => $definition) {
            foreach (['en', 'de', 'zh', 'hu'] as $locale) {
                $dataset = Catalog::dataset($key, $definition, $locale);
                self::assertSame($definition['labels'][$locale], $dataset['label']);
                self::assertSame('uid', $dataset['fields']['id']);
            }
        }
        self::assertSame([], array_intersect(['title', 'keywords', 'email', 'phone', 'content'], $definitions['addresses']['fields']));
    }

    #[Test]
    public function publicProjectionNeverReturnsAnUnlistedField(): void
    {
        $dataset = Catalog::dataset('offices', self::DEFINITION, 'en');
        $document = ['siteHash' => 'lab', 'type' => 'tt_address', 'access' => ['r:0'], 'uid' => 6, 'extra' => 'private'];
        self::assertSame(['id' => 6, 'city' => null], SolrReader::project($dataset, 'lab', $document));
        $document['city_stringM'] = ['Vienna', 'St. Pölten'];
        self::assertSame(['id' => 6, 'city' => ['Vienna', 'St. Pölten']], SolrReader::project($dataset, 'lab', $document));
    }

    #[Test]
    public function wrongSiteTypeAndNonPublicAccessAreNeverProjected(): void
    {
        $dataset = Catalog::dataset('offices', self::DEFINITION, 'en');
        $document = ['siteHash' => 'lab', 'type' => 'tt_address', 'access' => ['r:0']];
        foreach ([['siteHash' => 'other'], ['type' => 'other'], ['access' => []], ['access' => ['r:3']],
            ['access' => ['r:0', 'r:2']], ['access' => ['c:0']], ['access' => null]] as $override) {
            self::assertNull(SolrReader::project($dataset, 'lab', $override + $document));
        }
    }

    public static function invalidMappings(): iterable
    {
        yield 'untrusted path' => ['../address', self::DEFINITION];
        yield 'query' => ['data', ['type' => 'tt_address OR *:*'] + self::DEFINITION];
        yield 'accounts' => ['users', ['type' => 'fe_users'] + self::DEFINITION];
        yield 'missing columns' => ['data', ['type' => 'tt_address']];
        foreach (['*', '[child]', 'alias:other', 'siteHash', 'access', 'id', 'variantId', '_version_'] as $source) {
            yield $source => ['data', ['fields' => ['name' => $source]] + self::DEFINITION];
        }
        yield 'invalid XML name' => ['data', ['fields' => ['bad<name' => 'title']] + self::DEFINITION];
    }

    #[Test]
    #[DataProvider('invalidMappings')]
    public function invalidMappingIsRejected(string $name, array $definition): void
    {
        $this->expectException(\UnexpectedValueException::class);
        Catalog::dataset($name, $definition, 'en');
    }
}
