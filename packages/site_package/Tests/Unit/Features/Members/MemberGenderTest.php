<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Members;

use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\ViewHelpers\MemberGenderViewHelper;

#[BackupGlobals(true)]
final class MemberGenderTest extends TestCase
{
    public function testRegistrationUsesTheDefaultAndProfilesKeepEveryStoredChoice(): void
    {
        if (!defined('TYPO3')) {
            define('TYPO3', true);
        }
        $GLOBALS['TCA']['fe_users']['columns']['gender']['config'] = [
            'type' => 'radio',
            'items' => [['value' => '0'], ['value' => '1'], ['value' => '2']],
        ];
        require __DIR__ . '/../../../../Configuration/TCA/Overrides/fe_users.php';

        $field = $GLOBALS['TCA']['fe_users']['columns']['gender'];
        $helper = new MemberGenderViewHelper();
        $helper->setArguments(['value' => null]);
        $registration = $helper->render();
        self::assertSame($field['label'], $registration['label']);
        self::assertSame($field['config']['items'], $registration['items']);
        self::assertSame(['0', '1', '2', '3', '4', '5'], array_column($registration['items'], 'value'));
        self::assertSame(5, $registration['selected']);
        foreach ($registration['items'] as $item) {
            $helper->setArguments(['value' => (int)$item['value']]);
            self::assertSame((int)$item['value'], $helper->render()['selected']);
            self::assertSame($field['label'] . '.item' . $item['value'], $item['label']);
        }
    }
}
