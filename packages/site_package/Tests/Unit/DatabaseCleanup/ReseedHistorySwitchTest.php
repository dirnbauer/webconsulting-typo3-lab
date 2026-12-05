<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DatabaseCleanup;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DatabaseCleanup\NullRecordHistoryStore;
use Webconsulting\SitePackage\DatabaseCleanup\ReseedHistorySwitch;

/**
 * Decision 2a: a reseed writes no sys_history, everything else does as before.
 */
final class ReseedHistorySwitchTest extends TestCase
{
    /** @var array<mixed>|null */
    private ?array $configurationBackup = null;

    protected function setUp(): void
    {
        $configuration = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $this->configurationBackup = is_array($configuration) ? $configuration : null;
        $GLOBALS['EXEC_TIME'] ??= time();
        GeneralUtility::flushInternalRuntimeCaches();
    }

    protected function tearDown(): void
    {
        if ($this->configurationBackup === null) {
            unset($GLOBALS['TYPO3_CONF_VARS']);
        } else {
            $GLOBALS['TYPO3_CONF_VARS'] = $this->configurationBackup;
        }
        GeneralUtility::flushInternalRuntimeCaches();
    }

    /**
     * @return array<string, array{string|false, bool}>
     */
    public static function historyStaysOnCases(): array
    {
        return [
            'command without the variable' => [false, true],
            'variable empty' => ['', true],
            'variable 0' => ['0', true],
            'variable "true" (only 1 counts)' => ['true', true],
            'web request with the variable' => ['1', false],
            'web request without it' => [false, false],
        ];
    }

    #[DataProvider('historyStaysOnCases')]
    public function testHistoryIsWrittenAsBeforeUnlessTheReseedAsksOnTheCommandLine(string|false $value, bool $isCli): void
    {
        $configuration = ['SYS' => ['Objects' => []]];

        self::assertFalse(ReseedHistorySwitch::apply($configuration, $value, $isCli));
        self::assertSame(['SYS' => ['Objects' => []]], $configuration);

        $GLOBALS['TYPO3_CONF_VARS'] = $configuration;
        $store = GeneralUtility::makeInstance(RecordHistoryStore::class, RecordHistoryStore::USER_BACKEND, 2, 0, 1, 0);
        self::assertSame(RecordHistoryStore::class, $store::class);
    }

    public function testAReseedOnTheCommandLineGetsAStoreThatWritesNothing(): void
    {
        $configuration = [];

        self::assertTrue(ReseedHistorySwitch::apply($configuration, '1', true));
        self::assertSame(
            ['className' => NullRecordHistoryStore::class],
            $configuration['SYS']['Objects'][RecordHistoryStore::class] ?? null,
        );

        // DataHandler::getRecordHistoryStore() asks exactly like this.
        $GLOBALS['TYPO3_CONF_VARS'] = $configuration;
        $store = GeneralUtility::makeInstance(RecordHistoryStore::class, RecordHistoryStore::USER_BACKEND, 2, 0, 1, 0);
        self::assertInstanceOf(NullRecordHistoryStore::class, $store);
        // No database is configured in a unit test: a store that wrote would fail here.
        self::assertSame('', $store->addRecord('tt_content', 1, ['header' => 'x']));
        self::assertSame('', $store->modifyRecord('tt_content', 1, ['oldRecord' => [], 'newRecord' => []]));
        self::assertSame('', $store->deleteRecord('tt_content', 1));
        self::assertSame('', $store->moveRecord('tt_content', 1, []));
    }

    public function testOtherObjectRegistrationsStay(): void
    {
        $configuration = ['SYS' => ['Objects' => ['Some\\Class' => ['className' => 'Other\\Class']]]];

        ReseedHistorySwitch::apply($configuration, '1', true);

        self::assertSame(['className' => 'Other\\Class'], $configuration['SYS']['Objects']['Some\\Class'] ?? null);
    }
}
