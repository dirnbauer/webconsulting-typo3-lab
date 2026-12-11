<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\AddressAnonymisation;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\AddressAnonymisation\AddressAnonymiser;

/**
 * Build/Scripts/anonymise-addresses.php runs on production before the image
 * ships the console command. It must carry the very same engine.
 */
final class AddressAnonymiserScriptParityTest extends TestCase
{
    private static function engine(string $file): string
    {
        $source = (string)file_get_contents($file);
        self::assertSame(1, preg_match('#^// BEGIN-ENGINE.*?^// END-ENGINE$#ms', $source, $match), $file);
        return $match[0];
    }

    #[Test]
    public function theScriptCarriesTheEngineVerbatim(): void
    {
        $class = (new \ReflectionClass(AddressAnonymiser::class))->getFileName();
        $script = dirname(__DIR__, 5) . '/Build/Scripts/anonymise-addresses.php';
        self::assertFileExists($script);
        self::assertSame(self::engine((string)$class), self::engine($script));
    }

    #[Test]
    public function theScriptGeneratesTheSameValues(): void
    {
        if (!defined('ANONYMISE_ADDRESSES_LIBRARY_ONLY')) {
            define('ANONYMISE_ADDRESSES_LIBRARY_ONLY', true);
        }
        require_once dirname(__DIR__, 5) . '/Build/Scripts/anonymise-addresses.php';
        $script = 'Webconsulting\\AddressAnonymisationScript\\AddressAnonymiser';
        $row = array_fill_keys(array_merge(AddressAnonymiser::KEPT_COLUMNS, AddressAnonymiser::REPLACED_COLUMNS), 'x');
        foreach ([1, 307, 4862] as $uid) {
            $row['uid'] = $uid;
            self::assertSame(AddressAnonymiser::fictionalValues($row), $script::fictionalValues($row));
            self::assertSame(AddressAnonymiser::isFictional($row), $script::isFictional($row));
        }
    }
}
