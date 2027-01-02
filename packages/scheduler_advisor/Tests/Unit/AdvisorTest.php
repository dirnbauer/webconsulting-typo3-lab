<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Scheduler\CronCommand\NormalizeCommand;
use Webconsulting\SchedulerAdvisor\AiReview;
use Webconsulting\SchedulerAdvisor\Rules;
use Webconsulting\SchedulerAdvisor\SuggestCommand;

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
                self::assertNotEmpty($job['name'][$language], $id);
            }
        }
    }

    public function testJobsThatCleanUpTablesFilesOrCommandsAreMarkedForTheWarning(): void
    {
        foreach ($this->catalog() as $id => $job) {
            if (str_ends_with($job['type'], 'TableGarbageCollectionTask')
                || str_ends_with($job['type'], 'RecyclerGarbageCollectionTask')
                || str_ends_with($job['type'], 'IpAnonymizationTask')
                || preg_match('/cleanup|prune|purge|expire|anonymize/i', $job['type'])
            ) {
                self::assertTrue($job['removesData'] ?? false, $id);
            }
        }
    }

    public function testPowermailDataIsKeptForNinetyDays(): void
    {
        foreach (['mail', 'answer'] as $table) {
            $job = $this->catalog()['prune-tx_powermail_domain_model_' . $table];
            self::assertSame(90, $job['parameters']['number_of_days']);
        }
    }

    public function testSearchStatisticsUseTheCleanupThatKeepsSampleEntries(): void
    {
        self::assertSame('sitepackage:search-statistics:prune', $this->catalog()['prune-tx_solr_statistics']['type']);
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
        self::assertSame(['solr-index' => ['reason' => 'Stale results', 'check' => 'Check site']], AiReview::parse(
            '{"picks":[{"id":"unsafe","reason":"run it","check":"now"},{"id":"solr-index","reason":"Stale results","check":"Check site","cron":"* * * * *"}]}',
            $choices,
        ));
        $this->expectException(\UnexpectedValueException::class);
        AiReview::parse('{"picks":[{"id":"cache","reason":"already present","check":"now"}]}', $choices);
    }

    public function testAiReviewKeepsFirstFiveCompleteDistinctPicksInModelOrder(): void
    {
        $choices = array_fill_keys(['a', 'b', 'c', 'd', 'e', 'f'], ['recommended', '0 1 * * *']);
        $picks = [
            ['id' => 'a', 'reason' => 'No check'],
            ['id' => 'a', 'reason' => 'Empty', 'check' => '  '],
            ['id' => 'a', 'reason' => 'Repeated', 'check' => 'Repeated'],
            ['id' => 'a', 'reason' => ['invalid'], 'check' => 'Check'],
            ['id' => 'c', 'reason' => ' First ', 'check' => ' Verify '],
        ];
        foreach (['b', 'c', 'd', 'f', 'e', 'a'] as $id) {
            $picks[] = ['id' => $id, 'reason' => 'Another reason', 'check' => str_repeat('ä', 300)];
        }
        $result = AiReview::parse(json_encode(['picks' => $picks], JSON_THROW_ON_ERROR), $choices);
        self::assertSame(['c', 'b', 'd', 'f', 'e'], array_keys($result));
        self::assertSame(['reason' => 'First', 'check' => 'Verify'], $result['c']);
        self::assertSame(str_repeat('ä', 240), $result['b']['check']);
    }

    public function testSuggestCommandListsMissingTasksAndReportsTheStateOfExistingOnes(): void
    {
        $job = ['name' => 'Name', 'tier' => 'essential', 'site' => '', 'type' => 'demo:run', 'cron' => '0 1 * * *',
            'currentCron' => '', 'settings' => [], 'reason' => 'Why', 'existing' => null, 'disabled' => false];
        $jobs = [
            'new' => ['id' => 'new', 'removesData' => true] + $job,
            'later' => ['id' => 'later', 'tier' => 'optional'] + $job,
            'on' => ['id' => 'on', 'existing' => '7', 'disabled' => 0] + $job,
            'off' => ['id' => 'off', 'existing' => 8, 'disabled' => 1] + $job,
        ];
        $missing = SuggestCommand::select($jobs, false, null);
        self::assertSame(['new', 'later'], array_column($missing, 'id'));
        self::assertSame([true, false], array_column($missing, 'removesData'));
        self::assertSame(['new'], array_column(SuggestCommand::select($jobs, false, 'essential'), 'id'));
        $all = SuggestCommand::select($jobs, true, 'essential');
        self::assertSame(['missing', 'enabled', 'disabled'], array_column($all, 'status'));
        self::assertSame([null, 7, 8], array_column($all, 'task'));
        self::assertStringContainsString('"settings":{}', json_encode($all[0], JSON_THROW_ON_ERROR));
    }
}
