<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

/**
 * Step g "diffsource": emptied only in a Development context, by SQL;
 * versions and protected tables keep theirs; nothing else in the row
 * changes (tstamp included); a second run finds nothing.
 */
final class DiffSourceTest extends CleanupTestCase
{
    private const SOURCE = '{"header":"Original header at translation time","bodytext":"…"}';

    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('sys_workspace', ['uid' => 1, 'pid' => 0, 'title' => 'Staging']);
        $content = fn(int $uid, array $more) => $this->insert('tt_content', ['uid' => $uid, 'pid' => 1, 'CType' => 'text', 'header' => 'Element ' . $uid, 'tstamp' => 1_700_000_000] + $more);
        $content(1, []);
        $content(2, ['sys_language_uid' => 1, 'l18n_parent' => 1, 'l18n_diffsource' => self::SOURCE]);
        $content(3, ['sys_language_uid' => 1, 'l18n_parent' => 1, 'l18n_diffsource' => self::SOURCE, 't3ver_wsid' => 1, 't3ver_oid' => 2]);
        $this->insert('tx_cleanupfixture_item', ['uid' => 1, 'pid' => 1, 'title' => 'Item', 'foreign_table_parent_uid' => 1]);
        $this->insert('tx_cleanupfixture_item', ['uid' => 2, 'pid' => 1, 'title' => 'Item (de)', 'foreign_table_parent_uid' => 2, 'sys_language_uid' => 1, 'l10n_parent' => 1, 'l10n_diffsource' => self::SOURCE, 'tstamp' => 1_700_000_000]);
        $this->insert('tx_powermail_domain_model_answer', ['uid' => 1, 'pid' => 1, 'mail' => 0, 'value' => 'v', 'l10n_diffsource' => self::SOURCE]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $table, int $uid): array
    {
        $row = $this->connection($table)->executeQuery('SELECT * FROM ' . $table . ' WHERE uid = ' . $uid)->fetchAssociative();
        self::assertIsArray($row);

        return $row;
    }

    public function testOutsideDevelopmentNothingIsEmptied(): void
    {
        foreach (['Production', 'Production/Staging', 'Testing'] as $context) {
            $before = $this->databaseFingerprint();
            $result = $this->cleanup(['--execute' => true, '--step' => ['diffsource'], '--backup-confirmed' => true], $context);
            self::assertSame(0, $result['status'], $result['output']);
            self::assertStringContainsString('Nothing was emptied', $result['output']);
            self::assertSame($before, $this->databaseFingerprint(), $context . ': no table changed');
        }
    }

    public function testInDevelopmentOnlyTheFieldOfLiveRowsIsEmptied(): void
    {
        $element = $this->row('tt_content', 2);
        $item = $this->row('tx_cleanupfixture_item', 2);

        $result = $this->cleanup(['--execute' => true, '--step' => ['diffsource']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertSame(array_replace($element, ['l18n_diffsource' => null]), $this->row('tt_content', 2), 'only the diff source changed (NULL), tstamp included');
        self::assertSame(array_replace($item, ['l10n_diffsource' => null]), $this->row('tx_cleanupfixture_item', 2));
        self::assertSame(self::SOURCE, $this->row('tt_content', 3)['l18n_diffsource'], 'the workspace version keeps its diff source');
        self::assertSame(self::SOURCE, $this->row('tx_powermail_domain_model_answer', 1)['l10n_diffsource'], 'protected tables keep theirs');
        self::assertSame(0, $this->historyAndLogRows());

        $again = $this->cleanup(['--step' => ['diffsource']]);
        self::assertMatchesRegularExpression('/g\) Translation diff sources.*?Nothing to do\./s', $again['output']);
    }
}
