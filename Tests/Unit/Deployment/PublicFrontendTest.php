<?php

declare(strict_types=1);

namespace Webconsulting\Lab\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;

final class PublicFrontendTest extends TestCase
{
    public function testDeploymentNeedsNoSharedFrontendPassword(): void
    {
        $root = dirname(__DIR__, 3);
        foreach (['docker/coolify/apache-vhost.conf', 'docker/coolify/entrypoint.sh', 'Dockerfile.coolify', 'docker-compose.coolify.yml'] as $file) {
            self::assertDoesNotMatchRegularExpression(
                '/AuthType\s+Basic|htpasswd|BASIC_AUTH_|SERVICE_PASSWORD_BASIC|TYPO3_LAB_ALLOWED_IPS/i',
                (string)file_get_contents($root . '/' . $file),
                $file,
            );
        }
    }

    public function testPrivateFilesRemainOutsidePublicFrontend(): void
    {
        $config = file_get_contents(dirname(__DIR__, 3) . '/docker/coolify/apache-vhost.conf');
        self::assertSame(1, preg_match('~<LocationMatch "([^"]+)">\s+Require all denied\s+</LocationMatch>~', $config, $match));
        foreach (['/fileadmin/ai-chat/file.pdf', '/fileadmin//AI-chat/'] as $path) {
            self::assertMatchesRegularExpression('~' . $match[1] . '~', $path);
        }
        foreach (['/fileadmin/user_upload/photo.jpg', '/fileadmin/_downloads/db-public.zip'] as $path) {
            self::assertDoesNotMatchRegularExpression('~' . $match[1] . '~', $path);
        }
    }
}
