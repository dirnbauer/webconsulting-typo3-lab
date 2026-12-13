<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

require_once dirname(__DIR__, 2) . '/docker/coolify/statistics.php';

final class LabStatisticsTest extends TestCase
{
    public function testTheServerSendsOnlyApprovedPageNamesAndNoVisitorData(): void
    {
        $paths = ['/' => true, '/de/ai/' => true];
        foreach (['/' => '/', '/index.php' => '/', '/de/ai/index.html' => '/de/ai/', '/de/ai/' => '/de/ai/'] as $input => $path) {
            parse_str((string)\pageView($input, $paths), $fields);
            self::assertSame([
                'idsite' => '11', 'rec' => '1', 'url' => 'https://typo3-lab.webconsulting.at' . $path,
                'action_name' => $path, 'send_image' => '0',
            ], $fields);
        }
        foreach (['/de/ai/?q=private', '/#fragment', '/secret/', '/typo3/', '/me@example.org/', '/de/ai/../', '/de/ai/%0a'] as $unknown) {
            self::assertNull(\pageView($unknown, $paths));
        }
        self::assertNull(\pageView('/', []));
    }

    public function testApacheExcludesPrivacySignalsAndNonPageRequests(): void
    {
        $vhost = (string)file_get_contents(dirname(__DIR__, 2) . '/docker/coolify/apache-vhost.conf');
        foreach (["req_novary('DNT') != '1'", "req_novary('Sec-GPC') != '1'", "req_novary('Sec-Fetch-Dest') == 'document'", 'be_typo_user', 'fe_typo_user', '^GET /[a-z0-9_/-]* HTTP/', "%{REQUEST_STATUS} == '200'", '"%<U"'] as $guard) {
            self::assertStringContainsString($guard, $vhost);
        }
    }

    public function testEveryDemoOptsInWithoutAddingClientSideTracking(): void
    {
        $root = dirname(__DIR__, 2);
        $files = glob($root . '/config/sites/*/config.yaml');
        self::assertNotEmpty($files);
        foreach ($files as $file) {
            $config = Yaml::parseFile($file);
            self::assertCount(1, array_keys($config['dependencies'], 'webconsulting/lab-statistics', true), $file);
        }
        self::assertFileDoesNotExist($root . '/packages/site_package/Configuration/Sets/CookielessStatistics/setup.typoscript');
        self::assertFileDoesNotExist($root . '/packages/site_package/Resources/Public/JavaScript/lab-statistics.js');
    }
}
