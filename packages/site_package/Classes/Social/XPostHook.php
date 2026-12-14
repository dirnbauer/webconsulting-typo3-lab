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
        $thread = (bool)($row['tx_sitepackage_xthread'] ?? false);
        $fixture = [];
        if (strcasecmp(XThread::parse($url)[0] ?? '', 'LDT0545') === 0) {
            $file = dirname(__DIR__, 2) . '/Resources/Private/Data/Content/debugging/posts.json';
            $fixture = array_column(json_decode((string)file_get_contents($file), true, 16, JSON_THROW_ON_ERROR), null, 'id');
        }
        $fetch = function (string $handle, string $postId) use ($deadline, $fixture): array {
            if (isset($fixture[$postId])) {
                return $fixture[$postId];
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
        };
        $discover = function (string $handle, string $root) use ($deadline, $fixture): array {
            if (isset($fixture[$root])) {
                return array_column($fixture, 'id');
            }
            $remaining = $deadline - microtime(true);
            if ($remaining < 0.1) {
                return [];
            }
            try {
                $response = $this->http->request("https://x.com/$handle/status/$root", 'GET', [
                    'timeout' => min(3, $remaining), 'connect_timeout' => 2, 'allow_redirects' => false,
                ]);
                return XThread::replyIds($response->getBody()->read(2_000_000));
            } catch (\Exception) {
                return [];
            }
        };
        $posts = XThread::collect($url, $thread, $fetch, $discover);
        if ($url === ($old['tx_sitepackage_x_url'] ?? '')) {
            $previous = json_decode((string)($old['tx_sitepackage_xsnapshot'] ?? ''), true);
            // An incomplete upstream response must not truncate an existing thread.
            if ($posts === [] || ($thread && is_array($previous) && count($posts) < count($previous))) {
                return;
            }
        }
        $fields['tx_sitepackage_xsnapshot'] = json_encode($posts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
