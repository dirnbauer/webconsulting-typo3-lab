<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Scheduler\CronCommand\NormalizeCommand;
use Webconsulting\SchedulerAdvisor\AiReview;
use Webconsulting\SchedulerAdvisor\Rules;

final class AdvisorTest extends TestCase
{
    private function catalog(): array
    {
        return json_decode((string)file_get_contents(dirname(__DIR__, 2) . '/Configuration/Jobs.json'), true, 32, JSON_THROW_ON_ERROR);
    }

    public function testCatalogHasValidSchedulesAndTranslations(): void
    {
        $catalog = $this->catalog();
        self::assertNotEmpty($catalog);
        foreach ($catalog as $id => $job) {
            self::assertContains($job['tier'], ['essential', 'recommended', 'optional']);
            self::assertNotEmpty($job['when']['extension']);
            self::assertNotEmpty(NormalizeCommand::normalize($job['cron']), $id);
            self::assertNotContains($job['type'], ['powermail:cleanupUploads', 'cleanup:orphanrecords', 'cleanup:missingrelations']);
            foreach (['en', 'de', 'zh', 'hu'] as $language) {
                self::assertNotEmpty($job['why'][$language], $id);
            }
        }
    }

    public function testInstalledExtensionAndSiteLanguageAreBothRequired(): void
    {
        $when = $this->catalog()['autotranslate:batch:run']['when'];
        $facts = ['extensions' => [], 'multilingual' => true];
        self::assertFalse(Rules::matches($when, $facts));
        $facts['extensions']['autotranslate'] = true;
        self::assertTrue(Rules::matches($when, $facts));
        $facts['multilingual'] = false;
        self::assertFalse(Rules::matches($when, $facts));
        self::assertFalse(Rules::matches(['unknown' => true], $facts));
    }

    public function testFeatureSwitchMustBeEnabled(): void
    {
        $when = $this->catalog()['vault-anchor']['when'];
        $facts = ['extensions' => ['nr_vault' => true]];
        self::assertFalse(Rules::matches($when, $facts));
        $facts['settings']['nr_vault']['auditSinkFileEnabled'] = '0';
        self::assertFalse(Rules::matches($when, $facts));
        $facts['settings']['nr_vault']['auditSinkFileEnabled'] = '1';
        self::assertTrue(Rules::matches($when, $facts));
    }

    public function testDisabledAndAllTableJobsCountButDifferentTablesDoNot(): void
    {
        $job = $this->catalog()['prune-sys_log'];
        $row = ['tasktype' => $job['type'], 'disable' => 1, 'selected_tables' => 'sys_history', 'all_tables' => 0];
        self::assertNull(Rules::existing($job, [$row]));
        $row['all_tables'] = 1;
        self::assertSame($row, Rules::existing($job, [$row]));
        $row['all_tables'] = 0;
        $row['selected_tables'] = 'sys_log';
        self::assertSame($row, Rules::existing($job, [$row]));
    }

    public function testSolrTasksAreComparedBySiteRegardlessOfBatchSize(): void
    {
        $job = $this->catalog()['solr-index'];
        $job['parameters']['rootPageId'] = 12;
        $row = ['tasktype' => $job['type'], 'parameters' => '{"rootPageId":13}'];
        self::assertNull(Rules::existing($job, [$row]));
        $row['parameters'] = '{"rootPageId":"12","documentsToIndexLimit":25}';
        self::assertSame($row, Rules::existing($job, [$row]));
    }

    public function testAiInputOmitsSiteDetailsAndExistingTasksAndOutputCannotAddJobs(): void
    {
        $job = ['catalogId' => 'solr-index', 'tier' => 'essential', 'cron' => '*/5 * * * *', 'existing' => null];
        $choices = AiReview::candidates([
            'solr-index-42' => $job + ['site' => 'private', 'parameters' => ['rootPageId' => 42]],
            'solr-index-43' => $job,
            'cache' => ['existing' => 3],
        ]);
        self::assertSame(['solr-index' => ['essential', '*/5 * * * *']], $choices);
        self::assertSame(['solr-index' => 'Check site'], AiReview::parse(
            '{"picks":[{"id":"unsafe","reason":"run it"},{"id":"solr-index","reason":"Check site","cron":"* * * * *"}]}',
            $choices,
        ));
        $this->expectException(\UnexpectedValueException::class);
        AiReview::parse('{"picks":[{"id":"cache","reason":"already present"}]}', $choices);
    }
}
