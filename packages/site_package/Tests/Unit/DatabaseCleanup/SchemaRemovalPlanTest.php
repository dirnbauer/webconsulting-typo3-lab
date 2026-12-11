<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DatabaseCleanup;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\DatabaseCleanup\ProtectedTables;
use Webconsulting\SitePackage\DatabaseCleanup\SchemaRemovalPlan;

final class SchemaRemovalPlanTest extends TestCase
{
    /**
     * @param array<string, array<string, string>> $actions
     * @return array<string, mixed>
     */
    private static function suggestions(array $actions): array
    {
        return ['Default' => $actions + ['tables_count' => 0]];
    }

    public function testBothRoundsOfTheAnalyserBecomeDrops(): void
    {
        $plan = SchemaRemovalPlan::fromSuggestions(self::suggestions([
            'change_table' => ['a' => 'ALTER TABLE `index_words` RENAME TO `zzz_deleted_index_words`'],
            'drop_table' => ['b' => 'DROP TABLE `zzz_deleted_tx_shadcnui_message`'],
            'change' => [
                'c' => "ALTER TABLE `tt_content` CHANGE `show_rating` `zzz_deleted_show_rating` SMALLINT UNSIGNED DEFAULT 0 NOT NULL",
                'd' => "ALTER TABLE `pages` CHANGE `tx_skillflow_skills` `zzz_deleted_tx_skillflow_skills` VARCHAR(255) DEFAULT ''",
            ],
            'drop' => [
                'e' => 'ALTER TABLE `compliance_badges_items` DROP `zzz_deleted_image`',
                'f' => 'DROP INDEX `t3ver_oid` ON `tx_blog_domain_model_tag`',
            ],
        ]), []);

        self::assertSame(['index_words', 'zzz_deleted_tx_shadcnui_message'], array_keys($plan->tables));
        self::assertSame('change_table', $plan->tables['index_words']['origin']);
        self::assertSame('Default', $plan->tables['index_words']['connection']);
        self::assertSame(['zzz_deleted_image'], $plan->alterations['compliance_badges_items']['columns']);
        self::assertSame(['tx_skillflow_skills'], $plan->alterations['pages']['columns']);
        self::assertSame(['show_rating'], $plan->alterations['tt_content']['columns']);
        // Unknown indexes are listed, never dropped (review finding 7).
        self::assertArrayNotHasKey('tx_blog_domain_model_tag', $plan->alterations);
        self::assertSame(['tx_blog_domain_model_tag' => ['t3ver_oid']], $plan->unknownIndexes);
        self::assertSame(3, $plan->columnCount());
        self::assertSame(1, $plan->indexCount());
        self::assertSame([], $plan->protectedHits);
        self::assertSame([], $plan->unrecognised);
        self::assertFalse($plan->isEmpty());
    }

    public function testAColumnThatTcaDeclaresIsKept(): void
    {
        $plan = SchemaRemovalPlan::fromSuggestions(self::suggestions([
            'change' => [
                'a' => "ALTER TABLE `tt_content` CHANGE `animation` `zzz_deleted_animation` VARCHAR(255)",
                'b' => "ALTER TABLE `tt_content` CHANGE `gradient_to` `zzz_deleted_gradient_to` VARCHAR(255)",
            ],
        ]), ['tt_content' => ['header', 'animation']]);

        self::assertSame(['gradient_to'], $plan->alterations['tt_content']['columns']);
        self::assertSame(['tt_content' => ['animation']], $plan->keptColumns);
    }

    public function testProtectedTablesAreNeverPlanned(): void
    {
        $plan = SchemaRemovalPlan::fromSuggestions(self::suggestions([
            'change_table' => ['a' => 'ALTER TABLE `tx_nrvault_audit_log` RENAME TO `zzz_deleted_tx_nrvault_audit_log`'],
            'drop_table' => ['b' => 'DROP TABLE `zzz_deleted_sys_history`'],
            'change' => ['c' => 'ALTER TABLE `sys_template` CHANGE `foo` `zzz_deleted_foo` INT'],
            'drop' => ['d' => 'DROP INDEX `chain` ON `tx_nrvault_audit_log`'],
        ]), []);

        self::assertTrue($plan->isEmpty());
        self::assertCount(4, $plan->protectedHits);
    }

    public function testColumnsOfADroppedTableNeedNoAlter(): void
    {
        $plan = SchemaRemovalPlan::fromSuggestions(self::suggestions([
            'change_table' => ['a' => 'ALTER TABLE `tx_skillflow_skill` RENAME TO `zzz_deleted_tx_skillflow_skill`'],
            'change' => ['b' => 'ALTER TABLE `tx_skillflow_skill` CHANGE `metadata` `zzz_deleted_metadata` TEXT'],
        ]), []);

        self::assertSame(['tx_skillflow_skill'], array_keys($plan->tables));
        self::assertSame([], $plan->alterations);
    }

    public function testStatementsItDoesNotUnderstandAreOnlyListed(): void
    {
        $plan = SchemaRemovalPlan::fromSuggestions(self::suggestions([
            'change' => ['a' => 'ALTER TABLE `pages` CHANGE `title` `headline` VARCHAR(255)'],
            'drop_table' => ['b' => 'DROP TABLE `pages`'],
        ]), []);

        self::assertTrue($plan->isEmpty());
        self::assertCount(2, $plan->unrecognised);
    }

    public function testProtectionPolicies(): void
    {
        self::assertSame(ProtectedTables::NEVER, ProtectedTables::policy('tx_nrvault_secret_begroups_mm'));
        self::assertSame(ProtectedTables::NEVER, ProtectedTables::policy('sys_history'));
        self::assertSame(ProtectedTables::NEVER, ProtectedTables::policy('sys_template'));
        self::assertSame(ProtectedTables::DELETED_ONLY, ProtectedTables::policy('tx_powermail_domain_model_answer'));
        self::assertSame(ProtectedTables::DELETED_ONLY, ProtectedTables::policy('be_users'));
        self::assertNull(ProtectedTables::policy('tx_powermail_domain_model_field'));
        self::assertTrue(ProtectedTables::isProtectedPhysicalName('zzz_deleted_tx_nrvault_audit_log'));
        self::assertFalse(ProtectedTables::isProtectedPhysicalName('zzz_deleted_index_words'));
    }
}
