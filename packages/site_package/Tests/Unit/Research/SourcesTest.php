<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Research;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Registry;
use Webconsulting\SitePackage\Research\Sources;

final class SourcesTest extends TestCase
{
    #[Test]
    public function onlyExplicitTranslationsWithKnownLanguagesAreImported(): void
    {
        $http = $this->createStub(RequestFactory::class);
        $http->method('request')->willReturn(new JsonResponse(['data' => [[
            'id' => '10.1234/atlas',
            'attributes' => [
                'dates' => [['dateType' => 'Issued', 'date' => '2025-01-02']],
                'titles' => [
                    ['title' => 'Urban heat', 'lang' => 'en'],
                    ['title' => 'Stadthitze', 'titleType' => 'TranslatedTitle', 'lang' => 'de'],
                    ['title' => 'Városi hőség', 'titleType' => 'TranslatedTitle', 'lang' => 'hu_HU'],
                    ['title' => 'No language', 'titleType' => 'TranslatedTitle'],
                    ['title' => 'A subtitle', 'titleType' => 'Subtitle', 'lang' => 'en'],
                ],
            ],
        ]]]));
        $sources = new Sources($http, $this->createStub(Registry::class));
        $record = $sources->search('datacite', 'heat')[0];
        self::assertSame('Urban heat', $record['title']);
        self::assertSame('en', $record['title_language']);
        self::assertSame(['de' => 'Stadthitze', 'hu-HU' => 'Városi hőség'], json_decode($record['source_titles'], true));
        self::assertSame('und', Sources::language(''));
    }
}
