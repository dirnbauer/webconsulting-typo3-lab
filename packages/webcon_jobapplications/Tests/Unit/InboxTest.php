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

    public function testBothLanguagesHaveTheSameLabels(): void
    {
        $keys = static function (string $prefix): array {
            $xml = simplexml_load_file(dirname(__DIR__, 2) . '/Resources/Private/Language/' . $prefix . 'locallang.xlf');
            $keys = [];
            foreach ($xml->file->body->{'trans-unit'} as $label) {
                self::assertNotSame('', (string)($prefix === '' ? $label->source : $label->target));
                $keys[] = (string)$label['id'];
            }
            return $keys;
        };
        self::assertSame($keys(''), $keys('de.'));
    }
}
