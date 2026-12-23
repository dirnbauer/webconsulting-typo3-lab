<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Search;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\System\Configuration\TypoScriptConfiguration;
use ApacheSolrForTypo3\Solr\System\Solr\SolrConnection;

/** Pin all languages and both endpoints to one generation for this request. */
final class LabConnectionManager extends ConnectionManager
{
    private ?string $host = null;

    public function labHost(): string
    {
        if ($this->host === null) {
            $slot = self::activeSlot();
            if (PHP_SAPI === 'cli' && getenv('LAB_ROLE') === 'indexer' && getenv('LAB_SOLR_TARGET') !== false) {
                $slot = getenv('LAB_SOLR_TARGET');
            }
            $this->host = match ($slot) {
                'blue' => 'typo3-solr',
                'green' => 'typo3-lab-solr-green',
                default => throw new \RuntimeException('Unknown Solr generation'),
            };
        }
        return $this->host;
    }

    public static function activeSlot(): string
    {
        // The controller replaces this file atomically on the persistent volume.
        // Applications only have read access. Older installations start on blue.
        $path = '/run/typo3-secrets/solr-slot';
        return is_file($path) ? trim((string)file_get_contents($path)) : 'blue';
    }

    public function getSolrConnectionForEndpoints(
        array $readEndpointConfiguration,
        array $writeEndpointConfiguration,
        TypoScriptConfiguration $typoScriptConfiguration,
    ): SolrConnection {
        if ($readEndpointConfiguration['host'] === 'typo3-solr' && $writeEndpointConfiguration['host'] === 'typo3-solr') {
            $readEndpointConfiguration['host'] = $writeEndpointConfiguration['host'] = $this->labHost();
        }
        return parent::getSolrConnectionForEndpoints(
            $readEndpointConfiguration,
            $writeEndpointConfiguration,
            $typoScriptConfiguration,
        );
    }
}
