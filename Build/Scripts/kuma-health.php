<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use Symfony\Component\Process\Process;
use Webconsulting\Lab\KumaHealth;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require __DIR__ . '/lib/KumaHealth.php';

$args = array_slice($argv ?? [], 1);
if (!in_array($args, [[], ['--dry-run'], ['--push']], true)) {
    fwrite(STDERR, "Usage: php Build/Scripts/kuma-health.php [--dry-run|--push]\n");
    exit(2);
}

$push = $args === ['--push'];
$context = (string)getenv('TYPO3_CONTEXT');
if ($push && (filter_var(getenv('IS_DDEV_PROJECT'), FILTER_VALIDATE_BOOLEAN)
    || !in_array($context, ['Production', 'Production/Staging'], true))) {
    fwrite(STDERR, "Kuma push disabled in this environment.\n");
    exit(2);
}

$token = $push ? (string)getenv('KUMA_HEALTH_PUSH_TOKEN') : '';
if ($push && !preg_match('/\A[A-Za-z0-9_-]{32,64}\z/', $token)) {
    fwrite(STDERR, "Missing or invalid KUMA_HEALTH_PUSH_TOKEN.\n");
    exit(2);
}

// Keep both streams private. TYPO3 errors and the report itself can contain
// log messages, task arguments, names, configuration and database details.
$problems = ['collection'];
try {
    $command = new Process(
        [PHP_BINARY, '-d', 'memory_limit=1536M', 'vendor/bin/typo3', 'kuma:health', '--json', '--no-ansi', '--no-interaction'],
        $root,
        ['KUMA_HEALTH_PUSH_TOKEN' => false],
        timeout: 60,
    );
    if ($command->run() === 0) {
        $problems = KumaHealth::problems($command->getOutput(), $context);
    }
} catch (Throwable) {
    // A failed launch or timeout must report down, without printing a trace.
}

$healthy = $problems === [];
echo $push ? 'Check' : 'Dry run', $healthy ? " up\n" : ' down (' . implode(', ', $problems) . ")\n";
if ($push && !KumaHealth::push(new Client(), $token, $healthy)) {
    fwrite(STDERR, "Kuma did not acknowledge the heartbeat.\n");
    exit(2);
}
exit($healthy ? 0 : 1);
