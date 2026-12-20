<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/** The newsletter demo cannot send: the dry run is locked in both environments, and the site asks for nothing else. */
final class NewsletterLockTest extends TestCase
{
    private const string LOCK = 'WEBCON_NEWSLETTER_FORCE_DRYRUN';

    public function testProductionIsLockedWithALiteral(): void
    {
        $dockerfile = (string)file_get_contents($this->root() . '/Dockerfile.coolify');
        self::assertStringContainsString("\nENV " . self::LOCK . "=1\n", $dockerfile);
    }

    public function testDdevIsLocked(): void
    {
        $ddev = Yaml::parseFile($this->root() . '/.ddev/config.yaml');
        self::assertContains(self::LOCK . '=1', $ddev['web_environment'] ?? []);
    }

    public function testTheSiteStaysInDryRunWithoutAKey(): void
    {
        $settings = Yaml::parseFile($this->root() . '/config/sites/desiderio/settings.yaml');
        self::assertSame('dryrun', $settings['newsletter.transport']);
        self::assertArrayNotHasKey('newsletter.brevo.apiKeyIdentifier', $settings);
    }

    private function root(): string
    {
        return dirname(__DIR__, 5);
    }
}
