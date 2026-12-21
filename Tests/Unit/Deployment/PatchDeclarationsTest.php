<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;
use Webconsulting\Lab\Build\PatchDeclarations;

final class PatchDeclarationsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 3) . '/Build/Scripts/check-patch-declarations.php';
    }

    public function testTheLabUsesOriginalComposerPackages(): void
    {
        self::assertSame([], PatchDeclarations::check(dirname(__DIR__, 3)));
    }

    public function testRejectsPatchSourcesPluginsAndLeftoverPayloads(): void
    {
        $root = sys_get_temp_dir() . '/lab-dependencies-' . bin2hex(random_bytes(6));
        mkdir($root . '/patches', 0700, true);
        try {
            file_put_contents($root . '/composer.json', '{"extra":{"patches-file":"example.json"}}');
            file_put_contents($root . '/composer.lock', '{"packages-dev":[{"name":"cweagans/composer-patches"}]}');
            touch($root . '/patches/a.patch');
            self::assertCount(3, PatchDeclarations::check($root));
        } finally {
            unlink($root . '/patches/a.patch');
            rmdir($root . '/patches');
            unlink($root . '/composer.lock');
            unlink($root . '/composer.json');
            rmdir($root);
        }
    }
}
