<?php

declare(strict_types=1);

namespace Webconsulting\WebconJobapplications\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Backend\Module\BeforeModuleCreationEvent;
use Webconsulting\WebconJobapplications\ApplicationRepository;
use Webconsulting\WebconJobapplications\Filters;
use Webconsulting\WebconJobapplications\ReplaceModule;

final class InboxTest extends TestCase
{
    public function testOnlyTheExistingModuleIsReplaced(): void
    {
        $config = [
            'path' => '/module/jobapplications',
            'access' => 'user',
            'workspaces' => 'live',
            'extensionName' => 'Jobapplications',
            'controllerActions' => ['old' => ['listApplications']],
        ];
        $replace = new ReplaceModule();
        $other = new BeforeModuleCreationEvent('content_records', $config);
        $replace($other);
        self::assertSame($config, $other->getConfiguration());

        $event = new BeforeModuleCreationEvent('jobapplications_backend', $config);
        $replace($event);
        $result = $event->getConfiguration();
        foreach (['path', 'access', 'workspaces'] as $key) {
            self::assertSame($config[$key], $result[$key]);
        }
        self::assertArrayNotHasKey('controllerActions', $result);
        self::assertSame(['POST'], $result['routes']['update']['methods']);
        self::assertSame(['GET'], $result['routes']['download']['methods']);
    }

    public function testUntrustedParametersAreNotReplayed(): void
    {
        $filters = new Filters([
            'page' => -5, 'q' => ['bad'], 'view' => 'unknown', 'sort' => 'a.password',
            'direction' => 'invalid', 'contact' => -1, 'token' => 'ignored', 'application' => 42,
        ]);
        self::assertSame((new Filters([]))->parameters(), $filters->parameters());
    }

    public function testNavigationPreservesSearchAndUnsolicitedSelection(): void
    {
        $filters = new Filters(['q' => '  Example User ', 'search' => 'abc123', 'posting' => -1, 'page' => 3, 'sort' => 'status']);
        $next = $filters->parameters(['page' => 1, 'view' => 'archive']);
        self::assertSame('Example User', $filters->q);
        self::assertArrayNotHasKey('q', $next);
        self::assertSame('abc123', $next['search']);
        self::assertSame(-1, $next['posting']);
        self::assertSame('status', $next['sort']);
        self::assertSame(1, $next['page']);
        self::assertSame('archive', $next['view']);
        self::assertSame(3, $filters->page);
    }

    public function testPhaseUsesWorkflowFlagsAndArchiveTakesPrecedence(): void
    {
        foreach ([
            [0, 1, 0, 'new'],
            [0, 0, 0, 'ongoing'],
            [0, null, null, 'ongoing'],
            [0, 0, 1, 'closed'],
            [1, 1, 0, 'archive'],
            [1, 0, 1, 'archive'],
        ] as [$archived, $new, $end, $expected]) {
            self::assertSame($expected, ApplicationRepository::stage([
                'archived' => $archived, 'is_new_status' => $new, 'is_end_status' => $end,
            ]));
        }
    }

    public function testAllLanguagesHaveTheSameLabels(): void
    {
        $keys = static function (string $prefix): array {
            $xml = simplexml_load_file(dirname(__DIR__, 2) . '/Resources/Private/Language/' . $prefix . 'locallang.xlf');
            self::assertInstanceOf(\SimpleXMLElement::class, $xml);
            $keys = [];
            foreach ($xml->file->body->{'trans-unit'} as $label) {
                $value = trim((string)($prefix === '' ? $label->source : $label->target));
                self::assertNotSame('', $value);
                $keys[(string)$label['id']] = (string)$label->source;
                if ((string)$label['id'] === 'range') {
                    $range = \MessageFormatter::formatMessage(rtrim($prefix, '.') ?: 'en', $value, ['first' => 11, 'last' => 20, 'total' => 37]);
                    self::assertIsString($range);
                    self::assertMatchesRegularExpression('/11.*20.*37/', $range);
                }
            }
            return $keys;
        };
        $english = $keys('');
        self::assertArrayHasKey('range', $english);
        foreach (['de.', 'hu.', 'zh.'] as $prefix) {
            self::assertSame($english, $keys($prefix));
        }
    }
}
