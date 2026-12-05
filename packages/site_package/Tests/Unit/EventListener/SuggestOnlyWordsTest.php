<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\EventListener;

use ApacheSolrForTypo3\Solr\Domain\Search\Query\Query;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\EventListener\SuggestOnlyWords;

/**
 * Suggestions are words: file names, field names, host names and code
 * identifiers from skill bodies and code blocks are not offered.
 */
final class SuggestOnlyWordsTest extends TestCase
{
    /**
     * @return iterable<string, array{0: string, 1: bool}>
     */
    public static function terms(): iterable
    {
        yield 'a word' => ['accessibility', true];
        yield 'a word with a digit' => ['typo3', true];
        yield 'a hyphenated word' => ['e-mail', true];
        yield 'German' => ['barrierefreiheit', true];
        yield 'Hungarian' => ['hozzáférhetőség', true];
        yield 'Chinese' => ['可访问性', true];
        yield 'a file name' => ['accessibility.md', false];
        yield 'a field name' => ['accessible_alternative_available', false];
        yield 'a host name' => ['lab.ddev.site', false];
        yield 'a repository' => ['skills.git', false];
        yield 'a constant' => ['typo3_conf_vars', false];
        yield 'a possessive' => ["skill's", false];
        yield 'a typographic possessive' => ['lab’s', false];
        yield 'a number' => ['2026', false];
        yield 'a trailing hyphen' => ['form-', false];
    }

    #[Test]
    #[DataProvider('terms')]
    public function thePatternKeepsWordsOnly(string $term, bool $suggested): void
    {
        // Solr applies facet.matches to the whole term (Matcher::matches()).
        self::assertSame($suggested, preg_match('/^(?:' . SuggestOnlyWords::WORD_PATTERN . ')$/u', $term) === 1);
    }

    #[Test]
    public function theSuggestQueryCarriesThePattern(): void
    {
        $query = new Query();
        SuggestOnlyWords::restrict($query);

        self::assertSame(SuggestOnlyWords::WORD_PATTERN, $query->getParams()['facet.matches'] ?? null);
    }
}
