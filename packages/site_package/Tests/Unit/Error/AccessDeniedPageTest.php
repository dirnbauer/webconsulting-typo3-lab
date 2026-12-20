<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Error;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Webconsulting\SitePackage\Error\AccessDeniedErrorHandler;

/** The site configuration names the page by its uid, which the page's own file pins. */
final class AccessDeniedPageTest extends TestCase
{
    #[Test]
    public function theSiteShowsTheSeededPageAndKeepsItOutOfEverySearch(): void
    {
        $root = dirname(__DIR__, 5);
        $site = Yaml::parseFile($root . '/config/sites/desiderio/config.yaml');
        $page = Yaml::parseFile($root . '/packages/site_package/Resources/Private/Data/Content/features/members/60-no-access.yaml');
        self::assertIsArray($site);
        self::assertIsArray($page);
        self::assertIsArray($site['errorHandling'] ?? null);
        $handler = array_column($site['errorHandling'], null, 'errorCode')[403] ?? null;

        self::assertIsArray($handler);
        self::assertSame(AccessDeniedErrorHandler::class, $handler['errorPhpClassFQCN'] ?? null);
        self::assertSame('t3://page?uid=' . $page['uid'], $handler['errorContentSource'] ?? null);
        self::assertSame([true, true, true], [$page['nav_hide'] ?? null, $page['no_index'] ?? null, $page['no_search'] ?? null]);
    }
}
