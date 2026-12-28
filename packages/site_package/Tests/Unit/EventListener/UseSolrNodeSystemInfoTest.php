<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\EventListener;

use PHPUnit\Framework\TestCase;
use Solarium\Core\Client\Adapter\AdapterHelper;
use Solarium\Core\Client\Endpoint;
use Solarium\Core\Client\Request;
use Solarium\Core\Event\PreExecuteRequest;
use Webconsulting\SitePackage\EventListener\UseSolrNodeSystemInfo;

final class UseSolrNodeSystemInfoTest extends TestCase
{
    public function testSystemInfoUsesTheConfiguredNodeAndKeepsTheResponseFormat(): void
    {
        $endpoint = new Endpoint(['host' => 'typo3-lab-solr-green', 'path' => '/', 'core' => 'core_de']);
        $request = (new Request())->setHandler('admin/system')->setParams(['wt' => 'json']);

        (new UseSolrNodeSystemInfo())(new PreExecuteRequest($request, $endpoint));

        self::assertSame(
            'http://typo3-lab-solr-green:8983/solr/admin/info/system?wt=json',
            AdapterHelper::buildUri($request, $endpoint),
        );
    }

    public function testOtherRequestsKeepTheirOriginalScopeAndHandler(): void
    {
        $endpoint = new Endpoint(['path' => '/', 'core' => 'core_en']);
        $listener = new UseSolrNodeSystemInfo();
        foreach ([
            (new Request())->setHandler('admin/ping'),
            (new Request())->setHandler('select'),
            (new Request())->setHandler('admin/system')->setMethod(Request::METHOD_POST),
            (new Request())->setHandler('admin/system')->setIsServerRequest(true),
            (new Request())->setHandler('admin/system')->setApi(Request::API_V2),
        ] as $request) {
            $original = AdapterHelper::buildUri($request, $endpoint);
            $listener(new PreExecuteRequest($request, $endpoint));
            self::assertSame($original, AdapterHelper::buildUri($request, $endpoint));
        }
    }
}
