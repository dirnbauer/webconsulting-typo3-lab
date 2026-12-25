<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Translation;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Translation\SiteTranslator;

/**
 * The translate step gives a translation its original's value for fields that
 * are the same in every language (l10n_mode "exclude"), such as an element's
 * frame and spacing: translations made before the field became "exclude" kept
 * their own value, and the frontend renders the stored value.
 */
final class ExcludedScalarFieldsTest extends TestCase
{
    public function testOnlyPlainExcludedFieldsAreSynchronised(): void
    {
        $columns = [
            'space_before_class' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'renderType' => 'selectSingle']],
            'frame_class' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'select']],
            'tx_desiderio_anchor' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'input']],
            'allow_multiple' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'check']],
            'header' => ['config' => ['type' => 'input']],
            'bodytext' => ['l10n_mode' => 'prefixLangTitle', 'config' => ['type' => 'text']],
            'categories' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'foreign_table' => 'sys_category', 'MM' => 'sys_category_record_mm']],
            'image' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'file']],
            'items' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'inline']],
            'starttime' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'datetime']],
        ];

        self::assertSame(['space_before_class', 'frame_class', 'tx_desiderio_anchor', 'allow_multiple'], SiteTranslator::excludedScalarFields($columns));
        self::assertSame([], SiteTranslator::excludedScalarFields([]));
    }

    public function testAPageTranslationGetsTheOriginalsExcludedValues(): void
    {
        $columns = [
            'title' => ['config' => ['type' => 'input']],
            'tx_desiderio_h1_sronly' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'check']],
            'backend_layout' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'select', 'renderType' => 'selectSingle']],
            'no_index' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'check']],
        ];
        $source = ['title' => 'Blog', 'tx_desiderio_h1_sronly' => 1, 'backend_layout' => 'pagets__DesiderioFeature', 'no_index' => 0];

        // /de/desiderio/extensions/blog as the reseed left it: the flag of the day it was translated.
        $translation = ['title' => 'Blog', 'tx_desiderio_h1_sronly' => 0, 'backend_layout' => 'pagets__DesiderioFeature', 'no_index' => '0'];
        self::assertSame(['tx_desiderio_h1_sronly' => 1], SiteTranslator::excludedScalarChanges($columns, $source, $translation));

        // Equal values, also as a string from the database, change nothing.
        self::assertSame([], SiteTranslator::excludedScalarChanges($columns, $source, ['tx_desiderio_h1_sronly' => '1', 'backend_layout' => 'pagets__DesiderioFeature', 'no_index' => 0]));
        // A translation that does not exist yet: localize copies the fields itself.
        self::assertSame([], SiteTranslator::excludedScalarChanges($columns, $source, null));
        // A layout changed on the original follows too.
        self::assertSame(['backend_layout' => 'pagets__DesiderioBlogClassic'], SiteTranslator::excludedScalarChanges($columns, ['backend_layout' => 'pagets__DesiderioBlogClassic'], ['backend_layout' => 'pagets__DesiderioBlog']));
    }
}
