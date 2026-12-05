<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DatabaseCleanup;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\DatabaseCleanup\PageTree;
use Webconsulting\SitePackage\DatabaseCleanup\RelationMap;

final class RelationMapAndPageTreeTest extends TestCase
{
    public function testInlineChildrenAreGroupedByChildPointerAndTableField(): void
    {
        $tca = [
            'tt_content' => ['columns' => [
                'image' => ['config' => ['type' => 'file']],
                'items' => ['config' => ['type' => 'inline', 'foreign_table' => 'accordion_items', 'foreign_field' => 'foreign_table_parent_uid']],
                'logos' => ['config' => ['type' => 'inline', 'foreign_table' => 'logo_item', 'foreign_field' => 'foreign_table_parent_uid', 'foreign_table_field' => 'tablenames']],
                'mm' => ['config' => ['type' => 'inline', 'foreign_table' => 'x', 'MM' => 'x_mm']],
            ]],
            'other_element' => ['columns' => [
                'items' => ['config' => ['type' => 'inline', 'foreign_table' => 'accordion_items', 'foreign_field' => 'foreign_table_parent_uid']],
            ]],
            'pages' => ['columns' => [
                'media' => ['config' => ['type' => 'file', 'foreign_table' => 'sys_file_reference', 'foreign_field' => 'uid_foreign', 'foreign_table_field' => 'tablenames']],
            ]],
        ];

        self::assertSame([
            ['child' => 'accordion_items', 'foreignField' => 'foreign_table_parent_uid', 'tableField' => '', 'parents' => ['other_element', 'tt_content']],
            ['child' => 'logo_item', 'foreignField' => 'foreign_table_parent_uid', 'tableField' => 'tablenames', 'parents' => ['tt_content']],
            ['child' => 'sys_file_reference', 'foreignField' => 'uid_foreign', 'tableField' => 'tablenames', 'parents' => ['pages', 'tt_content']],
        ], RelationMap::inlineRelations($tca));
    }

    public function testMmSidesFollowTheOwningColumn(): void
    {
        $tca = [
            'tt_content' => ['columns' => [
                'categories' => ['config' => ['type' => 'category', 'foreign_table' => 'sys_category', 'MM' => 'sys_category_record_mm', 'MM_opposite_field' => 'items']],
            ]],
            'sys_category' => ['columns' => [
                'items' => ['config' => ['type' => 'group', 'allowed' => '*', 'MM' => 'sys_category_record_mm']],
            ]],
            'pages' => ['columns' => [
                'authors' => ['config' => ['type' => 'select', 'foreign_table' => 'tx_blog_domain_model_author', 'MM' => 'tx_blog_post_author_mm']],
            ]],
            'tx_blog_domain_model_author' => ['columns' => [
                'posts' => ['config' => ['type' => 'select', 'foreign_table' => 'pages', 'MM' => 'tx_blog_post_author_mm', 'MM_opposite_field' => 'authors']],
            ]],
        ];

        $sides = RelationMap::mmTables($tca);
        self::assertSame(['local' => ['sys_category'], 'foreign' => ['*', 'tt_content']], $sides['sys_category_record_mm']);
        self::assertSame(['local' => ['pages'], 'foreign' => ['tx_blog_domain_model_author']], $sides['tx_blog_post_author_mm']);
        self::assertSame('sys_category', RelationMap::singleTable($sides['sys_category_record_mm']['local']));
        self::assertNull(RelationMap::singleTable($sides['sys_category_record_mm']['foreign']));
        self::assertNull(RelationMap::singleTable(['*']));
    }

    public function testConnectedPagesAndLoops(): void
    {
        // 1 root, 2 below 1, 3 below a page that does not exist, 4 and 5 form a loop
        $tree = new PageTree([1 => 0, 2 => 1, 3 => 99, 4 => 5, 5 => 4]);

        self::assertSame([1 => true, 2 => true], $tree->connected());
        self::assertSame([1, 2], $tree->subtree(1));
        self::assertSame(1, $tree->depth(2));
        self::assertTrue($tree->exists(3));
        self::assertFalse($tree->exists(99));
    }

    public function testADeletedPageStaysWhenAProtectedRowLivesInItsSubtree(): void
    {
        // 10 deleted with deleted child 11 (sys_template on 11); 20 deleted alone; 30 deleted below 1
        $tree = new PageTree([1 => 0, 10 => 1, 11 => 10, 20 => 0, 30 => 1, 31 => 30]);
        $split = $tree->splitDeletable([10, 11, 20, 30, 31], [11 => '1 row(s) of sys_template']);

        self::assertSame([31, 30, 20], $split['deletable'], 'deepest first');
        self::assertSame([
            10 => 'page 11 below it: 1 row(s) of sys_template',
            11 => '1 row(s) of sys_template',
        ], $split['kept']);
    }
}
