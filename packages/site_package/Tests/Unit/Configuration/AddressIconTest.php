<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Configuration;

use PHPUnit\Framework\TestCase;

/**
 * Configuration/TCA/Overrides/tt_content.php gives the
 * tt_address plugin the site's icon, adds the X snapshot and registers the Typewright Connector
 * diagram as a content type. Everything else in tt_content stays as it was.
 */
final class AddressIconTest extends TestCase
{
    private const array DIAGRAM_ITEM = [
        'label' => 'Typewright Connector diagram',
        'value' => 'sitepackage_typewrightdiagram',
        'icon' => 'content-special-html',
        'group' => 'special',
    ];

    private const array DIAGRAM_TYPE = [
        'showitem' => '--palette--;;general,header,bodytext,subheader,--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,--palette--;;hidden',
    ];

    public function testOverridePreservesPluginMetadataAndUnrelatedContentTypes(): void
    {
        $tca = ['tt_content' => [
            'columns' => ['CType' => ['config' => ['items' => [
                ['label' => 'Text', 'value' => 'text', 'icon' => 'content-text'],
                ['label' => 'Addresses', 'value' => 'ttaddress_listview', 'icon' => 'old', 'group' => 'plugins'],
            ]]]],
            'ctrl' => ['typeicon_classes' => ['text' => 'content-text', 'ttaddress_listview' => 'old']],
        ]];

        $result = $this->afterOverride($tca);

        $tca['tt_content']['columns']['CType']['config']['items'][1]['icon'] = 'site-ce-address';
        $tca['tt_content']['ctrl']['typeicon_classes']['ttaddress_listview'] = 'site-ce-address';
        $tca['tt_content']['columns']['CType']['config']['items'][2] = self::DIAGRAM_ITEM;
        $tca['tt_content']['types']['sitepackage_typewrightdiagram'] = self::DIAGRAM_TYPE;
        $tca['tt_content']['columns']['tx_sitepackage_xsnapshot'] = [
            'config' => ['type' => 'passthrough'],
            'l10n_mode' => 'exclude',
        ];
        self::assertSame($tca, $result);
    }

    public function testWithoutTheAddressPluginTheDiagramAndSnapshotAreAdded(): void
    {
        $tca = ['tt_content' => [
            'columns' => ['CType' => ['config' => ['items' => [
                ['label' => 'Text', 'value' => 'text', 'icon' => 'content-text'],
            ]]]],
            'ctrl' => ['typeicon_classes' => ['text' => 'content-text']],
        ]];

        $result = $this->afterOverride($tca);

        $tca['tt_content']['columns']['CType']['config']['items'][1] = self::DIAGRAM_ITEM;
        $tca['tt_content']['types']['sitepackage_typewrightdiagram'] = self::DIAGRAM_TYPE;
        $tca['tt_content']['columns']['tx_sitepackage_xsnapshot'] = [
            'config' => ['type' => 'passthrough'],
            'l10n_mode' => 'exclude',
        ];
        self::assertSame($tca, $result);
    }

    /**
     * @param array<string, mixed> $tca
     * @return array<string, mixed>
     */
    private function afterOverride(array $tca): array
    {
        if (!defined('TYPO3')) {
            define('TYPO3', true);
        }
        $original = $GLOBALS['TCA'] ?? null;
        try {
            $GLOBALS['TCA'] = $tca;
            require __DIR__ . '/../../../Configuration/TCA/Overrides/tt_content.php';

            /** @var array<string, mixed> $result */
            $result = $GLOBALS['TCA'];

            return $result;
        } finally {
            if ($original === null) {
                unset($GLOBALS['TCA']);
            } else {
                $GLOBALS['TCA'] = $original;
            }
        }
    }
}
