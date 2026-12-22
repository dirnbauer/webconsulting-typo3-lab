<?php

declare(strict_types=1);

namespace Webconsulting\Lab;

use GuzzleHttp\ClientInterface;

final class KumaHealth
{
    /**
     * apicodo/kuma-health v1 returns exit 0 even for individual check errors.
     * Only fixed category labels may reach the local job log.
     *
     * @return list<string>
     */
    public static function problems(string $json, string $context): array
    {
        $report = json_decode($json);
        if (($report->version ?? null) !== 1 || isset($report->error)
            || !is_string($report->context ?? null) || $report->context === ''
            || ($context !== '' && $report->context !== $context)) {
            return ['invalid-report'];
        }

        $problems = [];
        if (($report->installTool->enabled ?? null) !== false) {
            $problems[] = 'install-tool';
        }
        if (($report->settings->displayErrors ?? null) !== 0
            || ($report->settings->beDebug ?? null) !== false
            || ($report->settings->feDebug ?? null) !== false) {
            $problems[] = 'debug';
        }
        $scheduler = $report->scheduler ?? null;
        if (isset($scheduler->error) || ($scheduler->installed ?? null) !== true
            || !is_array($scheduler->failed ?? null) || !is_array($scheduler->overdue ?? null)) {
            $problems[] = 'scheduler';
        } else {
            if ($scheduler->failed !== []) {
                $problems[] = 'failed-tasks';
            }
            if ($scheduler->overdue !== []) {
                $problems[] = 'overdue-tasks';
            }
        }
        if (isset($report->sysLog->error) || ($report->sysLog->errorsLastHour ?? null) !== 0) {
            $problems[] = 'sys-log';
        }
        // The Lab uses MariaDB. An unavailable size is unexpected here.
        $size = $report->db->sizeMb ?? null;
        if (isset($report->db->error) || (!is_int($size) && !is_float($size)) || $size < 0) {
            $problems[] = 'database';
        }
        return $problems;
    }

    public static function push(ClientInterface $client, #[\SensitiveParameter] string $token, bool $healthy): bool
    {
        try {
            // Same origin as the T3 Ops host probes. No credentials in argv,
            // no configurable destination and no report text in the request.
            $response = $client->request('GET', 'https://status.webconsulting.at/api/push/' . $token, [
                'query' => [
                    'status' => $healthy ? 'up' : 'down',
                    'msg' => $healthy ? 'TYPO3 OK' : 'TYPO3 check failed',
                ],
                'allow_redirects' => false,
                'verify' => true,
                'http_errors' => false,
                'connect_timeout' => 3,
                'timeout' => 8,
                'headers' => ['Cache-Control' => 'no-store'],
            ]);
            return $response->getStatusCode() === 200
                && (json_decode((string)$response->getBody())->ok ?? null) === true;
        } catch (\Throwable) {
            // Network exceptions can include the complete token-bearing URL.
            return false;
        }
    }
}
