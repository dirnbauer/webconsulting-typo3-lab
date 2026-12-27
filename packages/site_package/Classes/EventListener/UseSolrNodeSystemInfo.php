<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use Solarium\Core\Client\Request;
use Solarium\Core\Event\PreExecuteRequest;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * EXT:solr 14.0.4 asks each core for admin/system. Solr 10.1 returns 404
 * there and the status report crashes while parsing the empty version.
 * The node endpoint supplies lucene.solr-spec-version on both 10.0 and 10.1.
 */
#[AsEventListener('site-package/solr-node-system-info')]
final class UseSolrNodeSystemInfo
{
    public function __invoke(PreExecuteRequest $event): void
    {
        $request = $event->getRequest();
        if ($request->getHandler() !== 'admin/system'
            || $request->getMethod() !== Request::METHOD_GET
            || $request->getApi() !== Request::API_V1
            || $request->getIsServerRequest()
        ) {
            return;
        }

        $request->setIsServerRequest(true)->setHandler('admin/info/system');
    }
}
