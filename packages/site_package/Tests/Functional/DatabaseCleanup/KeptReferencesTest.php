<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

/**
 * What a row that stays refers to stays (review finding 1).
 *
 * Powermail (the case that matters): mails and answers are kept, so the forms, pages and fields they
 * name must not be purged, with their inline ancestors (a kept field keeps its page and its form).
 *   form 1000 (deleted) > page 1001 (deleted) > fields 1002 (deleted), 1003 (deleted)
 *   mail 1010 (live, form 1000) > answer 1011 (live, field 1002)
 *   form 1030 (deleted) on the deleted folder page 3; mail 1031 (live, form 1030): page 3 stays too
 *   form 1040 (deleted), mail 1041 (deleted, form 1040), answer 1042 (deleted): all go
 *   form 1052 (deleted) > page 1051 (deleted) > field 1050 (live); answer 1053 (live, mail 1054) names
 *     field 1050: the live field would go with its deleted parent; it stays, and so do 1051 and 1052
 *   field 1060 (live) of page 9999, which does not exist; answer 1061 names it: step b keeps it
 * Content (any extension's relations, from TCA):
 *   element 20 (live) relates to 21 (deleted, group field): 21 stays
 *   element 23 (deleted) relates to 22 (deleted): both go
 *   element 24 (live) has category 301 (deleted, MM): 301 goes; tt_content.categories is the mirror
 *     (MM_opposite_field) of sys_category.items, and mirrors are not followed
 *   element 25 (deleted) has category 300 (live): 25 goes (a category's item list, allowed '*', keeps nothing,
 *     and sys_category.tx_cleanupfixture_elements, a mirror shaped like the blog's sys_category.posts that
 *     does not declare MM_opposite_field, keeps nothing either: rehearsal finding 1)
 */
final class KeptReferencesTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Storage']);
        $this->insert('pages', ['uid' => 3, 'pid' => 1, 'title' => 'Old forms', 'deleted' => 1]);
        $form = fn(int $uid, int $pid, int $deleted) => $this->insert('tx_powermail_domain_model_form', ['uid' => $uid, 'pid' => $pid, 'title' => 'Form ' . $uid, 'deleted' => $deleted]);
        $page = fn(int $uid, int $formUid, int $deleted) => $this->insert('tx_powermail_domain_model_page', ['uid' => $uid, 'pid' => 2, 'title' => 'Step ' . $uid, 'form' => $formUid, 'deleted' => $deleted]);
        $field = fn(int $uid, int $pageUid, int $deleted) => $this->insert('tx_powermail_domain_model_field', ['uid' => $uid, 'pid' => 2, 'title' => 'Field ' . $uid, 'marker' => 'f' . $uid, 'page' => $pageUid, 'deleted' => $deleted]);
        $mail = fn(int $uid, int $formUid, int $deleted) => $this->insert('tx_powermail_domain_model_mail', ['uid' => $uid, 'pid' => 2, 'form' => $formUid, 'deleted' => $deleted]);
        $answer = fn(int $uid, int $mailUid, int $fieldUid, int $deleted) => $this->insert('tx_powermail_domain_model_answer', ['uid' => $uid, 'pid' => 2, 'mail' => $mailUid, 'field' => $fieldUid, 'value' => 'v', 'deleted' => $deleted]);
        $form(1000, 2, 1);
        $page(1001, 1000, 1);
        $field(1002, 1001, 1);
        $field(1003, 1001, 1);
        $mail(1010, 1000, 0);
        $answer(1011, 1010, 1002, 0);
        $form(1030, 3, 1);
        $mail(1031, 1030, 0);
        $form(1040, 2, 1);
        $mail(1041, 1040, 1);
        $answer(1042, 1041, 0, 1);
        $form(1052, 2, 1);
        $page(1051, 1052, 1);
        $field(1050, 1051, 0);
        $mail(1054, 0, 0);
        $answer(1053, 1054, 1050, 0);
        $field(1060, 9999, 0);
        $answer(1061, 1010, 1060, 0);

        $content = fn(int $uid, int $deleted, array $more = []) => $this->insert('tt_content', ['uid' => $uid, 'pid' => 2, 'CType' => 'text', 'header' => 'Element ' . $uid, 'deleted' => $deleted] + $more);
        $content(20, 0, ['tx_cleanupfixture_related' => '21']);
        $content(21, 1);
        $content(22, 1);
        $content(23, 1, ['tx_cleanupfixture_related' => '22']);
        $content(24, 0, ['categories' => 1]);
        $content(25, 1, ['categories' => 1]);
        $this->insert('sys_category', ['uid' => 300, 'pid' => 0, 'title' => 'Live category', 'items' => 1, 'tx_cleanupfixture_elements' => 1]);
        $this->insert('sys_category', ['uid' => 301, 'pid' => 0, 'title' => 'Deleted category', 'deleted' => 1, 'items' => 1]);
        $this->insert('sys_category_record_mm', ['uid_local' => 301, 'uid_foreign' => 24, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 25, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
    }

    public function testThePlanKeepsWhatStayingRowsReferTo(): void
    {
        $plan = $this->planner()->deletedRecords();

        self::assertSame([1000, 1030, 1052], $plan['keptByReference']['tx_powermail_domain_model_form']['uids'] ?? null);
        self::assertSame([1001, 1051], $plan['keptByReference']['tx_powermail_domain_model_page']['uids'] ?? null);
        self::assertSame([1002, 1050], $plan['keptByReference']['tx_powermail_domain_model_field']['uids'] ?? null);
        self::assertSame(2, $plan['keptByReference']['tx_powermail_domain_model_field']['reasons']['tx_powermail_domain_model_answer.field'] ?? null);
        self::assertSame([21], $plan['keptByReference']['tt_content']['uids'] ?? null);
        self::assertArrayNotHasKey('sys_category', $plan['keptByReference'], 'a mirror field keeps nothing');
        self::assertArrayNotHasKey(25, array_flip($plan['keptByReference']['tt_content']['uids'] ?? []), 'an undeclared mirror (sys_category.tx_cleanupfixture_elements) keeps nothing');
        self::assertArrayHasKey(3, $plan['keptPages'], 'the deleted folder with a kept form stays');
        self::assertSame([1003, 1040], $plan['records']['tx_powermail_domain_model_field'] + $plan['records']['tx_powermail_domain_model_form'] === [] ? [] : [
            ...$plan['records']['tx_powermail_domain_model_field'], ...$plan['records']['tx_powermail_domain_model_form'],
        ]);
        self::assertSame([22, 23, 25], $plan['records']['tt_content'] ?? null);
    }

    public function testExecuteKeepsTheReferredRowsAndStepBLeavesThemAlone(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted', 'orphans']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertSame([1000, 1030, 1052], $this->uids('tx_powermail_domain_model_form'), 'forms named by kept mails stay; 1040 (only a deleted mail named it) goes');
        self::assertSame([1001, 1051], $this->uids('tx_powermail_domain_model_page'));
        self::assertSame([1002, 1050, 1060], $this->uids('tx_powermail_domain_model_field'), 'fields named by answers stay; 1003 goes');
        self::assertSame([1010, 1031, 1054], $this->uids('tx_powermail_domain_model_mail'));
        self::assertSame([1011, 1053, 1061], $this->uids('tx_powermail_domain_model_answer'));
        self::assertSame([1, 2, 3], $this->uids('pages'), 'the deleted folder 3 with a kept form stays');
        self::assertSame([20, 21, 24], $this->uids('tt_content'));
        self::assertSame([300], $this->uids('sys_category'), 'the deleted category 301 goes with its MM row');
        self::assertSame(0, $this->countRows('sys_category_record_mm'), 'the MM rows of the removed element 25 and the removed category 301 go');

        self::assertStringContainsString('Kept because a row that stays refers to them', $result['output']);

        // A second run finds nothing to remove and keeps the same rows.
        $again = $this->cleanup(['--step' => ['deleted', 'orphans']]);
        self::assertStringContainsString('Nothing left to do.', $again['output']);
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
    }

    public function testAnUndeclaredMirrorIsNotAReference(): void
    {
        $references = \Webconsulting\SitePackage\DatabaseCleanup\RelationMap::references($GLOBALS['TCA']);
        $fields = array_map(static fn(array $reference): string => $reference['table'] . '.' . $reference['field'], $references);

        self::assertNotContains('sys_category.tx_cleanupfixture_elements', $fields, 'reads what tt_content.categories writes');
        self::assertNotContains('tt_content.categories', $fields, 'declared mirror (MM_opposite_field)');
        self::assertContains('tt_content.tx_cleanupfixture_related', $fields, 'an owning relation is still followed');
        self::assertContains('tt_content.tx_cleanupfixture_links', $fields, 'an owning MM relation is still followed');
    }
}
