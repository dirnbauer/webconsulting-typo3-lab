<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Webconsulting\Lab\KumaHealth;

require_once dirname(__DIR__, 3) . '/Build/Scripts/lib/KumaHealth.php';

final class KumaHealthTest extends TestCase
{
    private const array HEALTHY = [
        'version' => 1,
        'context' => 'Production',
        'installTool' => ['enabled' => false],
        'settings' => ['displayErrors' => 0, 'beDebug' => false, 'feDebug' => false],
        'scheduler' => ['installed' => true, 'failed' => [], 'overdue' => []],
        'sysLog' => ['errorsLastHour' => 0],
        'db' => ['name' => 'private', 'sizeMb' => 10.1],
    ];

    public function testHealthUsesReportContentsAndOnlyEmitsFixedCategories(): void
    {
        $report = self::HEALTHY;
        self::assertSame([], KumaHealth::problems(json_encode($report, JSON_THROW_ON_ERROR), 'Production'));

        $report['installTool']['enabled'] = true;
        $report['settings']['feDebug'] = true;
        $report['scheduler']['failed'][] = ['error' => 'private exception'];
        $report['scheduler']['overdue'][] = ['title' => 'private task'];
        $report['sysLog'] = ['errorsLastHour' => 1, 'top' => ['private log']];
        self::assertSame(
            ['install-tool', 'debug', 'failed-tasks', 'overdue-tasks', 'sys-log'],
            KumaHealth::problems(json_encode($report, JSON_THROW_ON_ERROR), 'Production'),
        );
    }

    public function testIncompleteInvalidOrUnfamiliarReportsFailClosed(): void
    {
        foreach (['', 'not json', '{}', '{"version":1,"context":"Production"}'] as $json) {
            self::assertNotEmpty(KumaHealth::problems($json, 'Production'));
        }
        foreach ([
            ['version' => 2],
            ['context' => 'Production/Staging'],
            ['scheduler' => ['installed' => false]],
            ['scheduler' => ['error' => 'private']],
            ['sysLog' => ['error' => 'private']],
            ['db' => ['error' => 'private']],
            ['db' => ['sizeMb' => null]],
        ] as $override) {
            $json = json_encode($override + self::HEALTHY, JSON_THROW_ON_ERROR);
            self::assertNotEmpty(KumaHealth::problems($json, 'Production'));
        }
    }

    public function testOnlyAStatusAndFixedMessageReachTheConfiguredKumaOrigin(): void
    {
        $token = str_repeat('x', 32);
        foreach ([true, false] as $healthy) {
            $handler = new MockHandler([new Response(200, [], '{"ok":true}')]);
            self::assertTrue(KumaHealth::push(new Client(['handler' => $handler]), $token, $healthy));
            $request = $handler->getLastRequest();
            self::assertNotNull($request);
            $uri = $request->getUri();
            self::assertSame('https://status.webconsulting.at/api/push/' . $token, (string)$uri->withQuery(''));
            parse_str($uri->getQuery(), $params);
            self::assertSame(
                $healthy ? ['status' => 'up', 'msg' => 'TYPO3 OK'] : ['status' => 'down', 'msg' => 'TYPO3 check failed'],
                $params,
            );
            self::assertSame('', (string)$request->getBody());
            self::assertFalse($handler->getLastOptions()['allow_redirects']);
            self::assertTrue($handler->getLastOptions()['verify']);
        }
    }

    public function testFailedDeliveryNeverLeaksTheResponseOrException(): void
    {
        $this->expectOutputString('');
        $handler = new MockHandler([
            new Response(302, ['Location' => 'https://example.invalid/']),
            new Response(500, [], '{"ok":true}'),
            new Response(200, [], '{"ok":false}'),
            new Response(200, [], 'private response'),
            new \RuntimeException('private URL'),
        ]);
        $client = new Client(['handler' => $handler]);
        for ($i = 0; $i < 5; $i++) {
            self::assertFalse(KumaHealth::push($client, str_repeat('x', 32), true));
        }
        self::assertCount(0, $handler);
    }

    public function testPushRequiresAnApprovedContextOutsideDdevAndAValidToken(): void
    {
        foreach ([
            ['true', 'Production', 'disabled'],
            ['false', 'Development', 'disabled'],
            ['false', 'Production', 'invalid'],
        ] as [$ddev, $context, $reason]) {
            $process = new Process([PHP_BINARY, 'Build/Scripts/kuma-health.php', '--push'], dirname(__DIR__, 3), [
                'IS_DDEV_PROJECT' => $ddev,
                'TYPO3_CONTEXT' => $context,
                'KUMA_HEALTH_PUSH_TOKEN' => 'invalid/test',
            ]);
            self::assertSame(2, $process->run());
            self::assertStringContainsString($reason, $process->getErrorOutput());
            self::assertStringNotContainsString('invalid/test', $process->getErrorOutput());
            self::assertSame('', $process->getOutput());
        }
    }
}
