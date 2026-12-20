<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Newsletter;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Newsletter\SampleIssue;
use Webconsulting\WebconNewsletter\Domain\Dto\Candidate;
use Webconsulting\WebconNewsletter\Domain\Enum\TextSource;

final class SampleIssueTest extends TestCase
{
    public function testTheIssueIsADraftOfEightItems(): void
    {
        $sources = SampleIssue::sources([1, 2, 3, 4, 5, 6], [7, 8]);
        $issue = SampleIssue::issue(12161, $sources, 3);

        self::assertCount(8, [...SampleIssue::PAGES, ...SampleIssue::NEWS]);
        self::assertSame('Lab letter, January 2027', $issue['title']);
        self::assertSame('draft', $issue['state']);
        self::assertSame(12161, $issue['pid']);
        self::assertLessThanOrEqual(60, mb_strlen((string)$issue['subject']));
        self::assertSame([[1, 2, 3, 4, 5, 6], [7, 8]], array_column($issue['sources'], 'uids'));
        self::assertStringEndsWith('@example.org', (string)$issue['reply_to']);
    }

    public function testAnItemKeepsWhatWasCollected(): void
    {
        $candidate = new Candidate('pages', 'pages', 12, 'Events', 'Publish conferences.', TextSource::Abstract, 'https://example.org/events', new \DateTimeImmutable('@1797712801'), 0, null, 'fixed');
        $item = SampleIssue::item(12161, 5, 2, $candidate);

        self::assertSame([5, 20, 'pages', 12, 'fixed'], [$item['issue'], $item['sorting'], $item['record_table'], $item['record_uid'], $item['origin']]);
        self::assertSame(1797712801, $item['record_date']);
        self::assertSame(0, $item['show_image']);
        self::assertSame('', SampleIssue::item(1, 1, 1, new Candidate('news', 'tx_news_domain_model_news', 3, 'Title'))['text_source']);
    }
}
