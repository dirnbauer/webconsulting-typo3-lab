<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Social;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Http\RequestFactory;

final readonly class XPostHook
{
    public function __construct(private RequestFactory $http) {}

    /** @param array<string,mixed> $fields */
    public function processDatamap_postProcessFieldArray(string $status, string $table, int|string $id, array &$fields): void
    {
        if ($table !== 'tt_content' || (!isset($fields['tx_sitepackage_x_url']) && !isset($fields['tx_sitepackage_xthread']))) {
            return;
        }
        $old = $status === 'update' ? BackendUtility::getRecord($table, (int)$id) : null;
        $row = $fields + ($old ?? []);
        if (($row['CType'] ?? '') !== 'sitepackage_xpost') {
            return;
        }
        $url = trim($row['tx_sitepackage_x_url'] ?? '');
        $deadline = microtime(true) + 8;
        $posts = XThread::collect($url, (bool)($row['tx_sitepackage_xthread'] ?? false), function (string $handle, string $postId) use ($deadline): array {
            // Keep the published example reproducible, including on offline installations.
            if ($handle === 'LDT0545') {
                $fixture = dirname(__DIR__, 2) . '/Resources/Private/Data/Content/debugging/posts.json';
                foreach (json_decode((string)file_get_contents($fixture), true, 16, JSON_THROW_ON_ERROR) as $post) {
                    if ($post['id'] === $postId) {
                        return $post;
                    }
                }
            }
            $remaining = $deadline - microtime(true);
            if ($remaining < 0.1) {
                return [];
            }
            try {
                $response = $this->http->request("https://api.fxtwitter.com/$handle/status/$postId", 'GET', [
                    'timeout' => min(3, $remaining), 'connect_timeout' => 2, 'allow_redirects' => false,
                ]);
                $data = json_decode((string)$response->getBody(), true, 64, JSON_THROW_ON_ERROR);
                return $data['tweet'] ?? [];
            } catch (\Exception) {
                return [];
            }
        });
        if ($posts === [] && $url === ($old['tx_sitepackage_x_url'] ?? '')) {
            return;
        }
        $fields['tx_sitepackage_xsnapshot'] = json_encode($posts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
