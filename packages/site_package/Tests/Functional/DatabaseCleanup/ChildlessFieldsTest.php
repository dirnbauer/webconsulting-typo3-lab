<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DatabaseCleanup\QuietDataHandler;

/**
 * Step a's speed-up (rehearsal on production's data, finding 4): inline and
 * file fields without a child row are left out of the row DataHandler walks.
 * The result must be the core's.
 *
 * Two identical sets on page 2, each: a deleted element with two inline items
 * (one with a file reference of its own), a file reference, a translation with
 * an item, and a deleted element without any child. Set A (uids 10–19, 100–109,
 * 200–209) is deleted the core's way, set B (+1000) with the speed-up.
 */
final class ChildlessFieldsTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Page 2']);
        $this->insert('sys_file_storage', ['uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 1]);
        $this->insert('sys_file', ['uid' => 1, 'pid' => 0, 'storage' => 1, 'identifier' => '/a.jpg', 'name' => 'a.jpg']);
        foreach ([0, 1000] as $o) {
            $this->insert('tt_content', ['uid' => 10 + $o, 'pid' => 2, 'CType' => 'text', 'deleted' => 1, 'tx_cleanupfixture_items' => 2, 'image' => 1]);
            $this->insert('tt_content', ['uid' => 11 + $o, 'pid' => 2, 'CType' => 'text', 'deleted' => 1, 'sys_language_uid' => 1, 'l18n_parent' => 10 + $o, 'tx_cleanupfixture_items' => 1]);
            $this->insert('tt_content', ['uid' => 12 + $o, 'pid' => 2, 'CType' => 'text', 'deleted' => 1]);
            $this->insert('tx_cleanupfixture_item', ['uid' => 100 + $o, 'pid' => 2, 'title' => 'Item', 'foreign_table_parent_uid' => 10 + $o, 'image' => 1]);
            $this->insert('tx_cleanupfixture_item', ['uid' => 101 + $o, 'pid' => 2, 'title' => 'Item', 'foreign_table_parent_uid' => 10 + $o]);
            $this->insert('tx_cleanupfixture_item', ['uid' => 102 + $o, 'pid' => 2, 'title' => 'Item', 'foreign_table_parent_uid' => 11 + $o]);
            $this->insert('sys_file_reference', ['uid' => 200 + $o, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 10 + $o, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
            $this->insert('sys_file_reference', ['uid' => 201 + $o, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 100 + $o, 'tablenames' => 'tx_cleanupfixture_item', 'fieldname' => 'image']);
        }
        $this->insert('tt_content', ['uid' => 5, 'pid' => 2, 'CType' => 'text']);
        Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        Bootstrap::initializeBackendAuthentication();
    }

    private function dataHandler(bool $skip): QuietDataHandler
    {
        $dataHandler = GeneralUtility::makeInstance(QuietDataHandler::class);
        $dataHandler->enableLogging = false;
        $dataHandler->skipChildlessRelationFields = $skip;
        $dataHandler->start([], []);

        return $dataHandler;
    }

    public function testOnlyFieldsWithChildrenAreLeftForTheCore(): void
    {
        $row = $this->connection()->executeQuery('SELECT * FROM tt_content WHERE uid = 10')->fetchAssociative();
        $empty = $this->connection()->executeQuery('SELECT * FROM tt_content WHERE uid = 12')->fetchAssociative();
        self::assertIsArray($row);
        self::assertIsArray($empty);
        $dataHandler = $this->dataHandler(true);

        $kept = $dataHandler->withoutChildlessRelationFields('tt_content', $row);
        self::assertArrayHasKey('tx_cleanupfixture_items', $kept);
        self::assertArrayHasKey('image', $kept);
        self::assertArrayHasKey('categories', $kept, 'reference fields are the core\'s, untouched');
        self::assertArrayHasKey('header', $kept, 'plain fields stay');

        $none = $dataHandler->withoutChildlessRelationFields('tt_content', $empty);
        self::assertArrayNotHasKey('tx_cleanupfixture_items', $none);
        self::assertArrayNotHasKey('image', $none);
        self::assertArrayNotHasKey('assets', $none);
    }

    public function testTheSpeedUpRemovesExactlyWhatTheCoreRemoves(): void
    {
        $core = $this->dataHandler(false);
        foreach ([10, 11, 12] as $uid) {
            $core->deleteAction('tt_content', $uid, true, true);
        }
        $core->updateReferenceIndex();
        $fast = $this->dataHandler(true);
        foreach ([1010, 1011, 1012] as $uid) {
            $fast->deleteAction('tt_content', $uid, true, true);
        }
        $fast->updateReferenceIndex();

        $shape = function (array $uids): array {
            $offset = static fn(int $uid): int => $uid >= 1000 ? $uid - 1000 : $uid;
            return array_map($offset, $uids);
        };
        self::assertSame($shape($this->uids('tt_content', 'uid < 1000 AND uid <> 5')), $shape($this->uids('tt_content', 'uid > 1000')));
        self::assertSame([], $this->uids('tt_content', 'uid <> 5 AND deleted = 0'));
        self::assertSame($shape($this->uids('tx_cleanupfixture_item', 'uid < 1000')), $shape($this->uids('tx_cleanupfixture_item', 'uid > 1000')));
        self::assertSame($shape($this->uids('sys_file_reference', 'uid < 1000')), $shape($this->uids('sys_file_reference', 'uid > 1000')));
        self::assertSame([], $this->uids('sys_file_reference'), 'file references of the elements and of their items went');
        self::assertSame([5], $this->uids('tt_content', 'deleted = 0'));
    }
}
