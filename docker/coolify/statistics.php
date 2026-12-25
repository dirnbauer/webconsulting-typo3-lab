<?php

declare(strict_types=1);

// Apache only delivers eligible paths. Discard unknown paths, never forward
// request headers, and drain the pipe even when the statistics host is down.
function pageView(string $path, array $published): ?string
{
    // mod_dir can resolve a directory to its index before %<U is logged.
    $path = preg_replace('~/index\.(?:html|php)$~D', '/', $path) ?? '';
    if (($published[$path] ?? false) !== true || !preg_match('~^/(?:[a-z0-9_-]+/)*$~D', $path)) {
        return null;
    }
    return http_build_query([
        'idsite' => 11,
        'rec' => 1,
        'url' => 'https://typo3-lab.webconsulting.at' . $path,
        'action_name' => $path,
        'send_image' => 0,
    ]);
}

function countPages(array $published): void
{
    $multi = curl_multi_init();
    $pending = 0;
    $lastWarning = 0;
    stream_set_blocking(STDIN, false);
    $buffer = '';
    while (!feof(STDIN) || $pending > 0) {
        $read = [STDIN];
        $write = $except = null;
        if (!feof(STDIN) && stream_select($read, $write, $except, $pending ? 0 : 5, $pending ? 50000 : 0)) {
            $buffer .= fread(STDIN, 16384);
            $lines = explode("\n", $buffer);
            $buffer = array_pop($lines);
            foreach ($lines as $path) {
                $body = pageView($path, $published);
                if ($body === null || $pending >= 16) {
                    continue;
                }
                $request = curl_init('https://statistics.webconsulting.at/matomo.php');
                curl_setopt_array($request, [
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT_MS => 1000,
                    CURLOPT_TIMEOUT_MS => 2500,
                    CURLOPT_USERAGENT => 'Webconsulting-Lab/1.0',
                ]);
                curl_multi_add_handle($multi, $request);
                ++$pending;
            }
        }
        if ($pending === 0) {
            continue;
        }
        if (feof(STDIN)) {
            curl_multi_select($multi, 0.05);
        }
        curl_multi_exec($multi, $running);
        while ($result = curl_multi_info_read($multi)) {
            $request = $result['handle'];
            $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
            if (($status < 200 || $status >= 300 || $result['result'] !== CURLE_OK) && time() - $lastWarning > 60) {
                error_log('Page statistics unavailable (HTTP ' . $status . ').');
                $lastWarning = time();
            }
            curl_multi_remove_handle($multi, $request);
            --$pending;
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $paths = json_decode((string)@file_get_contents('/run/lab-statistics.json'), true);
    countPages(is_array($paths) ? $paths : []);
}
