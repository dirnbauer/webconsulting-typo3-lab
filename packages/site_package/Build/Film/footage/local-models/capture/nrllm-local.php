<?php

declare(strict_types=1);

/*
 * nr-llm with a local model, for the film local-models (film worker F7, 2026-12-05). Run inside DDEV:
 *
 *   ddev exec php packages/site_package/Build/Film/footage/local-models/capture/nrllm-local.php setup <be_users.uid>
 *   ddev exec php packages/site_package/Build/Film/footage/local-models/capture/nrllm-local.php restore <be_users.uid>
 *
 * setup: through the DataHandler as that backend user, a provider with nr-llm's adapter "ollama" at
 * http://host.docker.internal:11434 (the local models page), a model "qwen4" on it, and the backend AI chat's
 * configuration (backend-ai-chat) pointed at that model. Writes the uids and the chat's previous model to
 * var/f7-nrllm-state.json. restore: the chat's previous model back, the two records deleted for good (no soft
 * delete left behind), the state file removed.
 */

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

$classLoader = require '/var/www/html/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($classLoader);

[$action, $uid] = [$argv[1] ?? '', (int)($argv[2] ?? 0)];
if (!in_array($action, ['setup', 'restore'], true) || $uid <= 0) {
    fwrite(STDERR, "Usage: nrllm-local.php setup|restore <be_users.uid>\n");
    exit(1);
}
$stateFile = '/var/www/html/var/f7-nrllm-state.json';

$user = GeneralUtility::makeInstance(BackendUserAuthentication::class);
$user->setBeUserByUid($uid);
$user->fetchGroupData();
$GLOBALS['BE_USER'] = $user;
$GLOBALS['LANG'] = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Localization\LanguageServiceFactory::class)->createFromUserPreferences($user);

$pool = GeneralUtility::makeInstance(ConnectionPool::class);
$chat = $pool->getConnectionForTable('tx_nrllm_configuration')
    ->select(['uid', 'model_uid'], 'tx_nrllm_configuration', ['identifier' => 'backend-ai-chat'])->fetchAssociative();

$run = static function (array $data, array $cmd): DataHandler {
    $dh = GeneralUtility::makeInstance(DataHandler::class);
    $dh->start($data, $cmd);
    $dh->process_datamap();
    $dh->process_cmdmap();
    if ($dh->errorLog !== []) {
        fwrite(STDERR, implode("\n", $dh->errorLog) . "\n");
        exit(2);
    }
    return $dh;
};

if ($action === 'setup') {
    $dh = $run([
        'tx_nrllm_provider' => ['NEWp' => [
            'pid' => 0, 'identifier' => 'ollama-this-mac', 'name' => 'Ollama on this Mac', 'adapter_type' => 'ollama',
            'endpoint_url' => 'http://host.docker.internal:11434', 'api_timeout' => 300, 'max_retries' => 1,
            'trust_zone' => 'local', 'is_active' => 1,
            'description' => 'Film run F7, 5 Dec 2026: Ollama 0.40.21 on the host, reached from DDEV as host.docker.internal.',
        ]],
        'tx_nrllm_model' => ['NEWm' => [
            'pid' => 0, 'identifier' => 'qwen4-local', 'name' => 'Qwen 4 35B (local)', 'provider_uid' => 'NEWp',
            'model_id' => 'qwen4', 'context_length' => 16384, 'max_output_tokens' => 4096,
            'capabilities' => 'chat,streaming,tools', 'default_timeout' => 300, 'is_active' => 1,
        ]],
    ], []);
    $provider = (int)$dh->substNEWwithIDs['NEWp'];
    $model = (int)$dh->substNEWwithIDs['NEWm'];
    $run(['tx_nrllm_configuration' => [(int)$chat['uid'] => ['model_uid' => $model]]], []);
    file_put_contents($stateFile, json_encode(['provider' => $provider, 'model' => $model, 'chat' => (int)$chat['uid'], 'previousModel' => (int)$chat['model_uid']]));
    echo "provider $provider, model $model; backend-ai-chat (uid {$chat['uid']}) now uses model $model (was {$chat['model_uid']})\n";
    exit(0);
}

$state = json_decode((string)file_get_contents($stateFile), true, 512, JSON_THROW_ON_ERROR);
$run(['tx_nrllm_configuration' => [$state['chat'] => ['model_uid' => $state['previousModel']]]], []);
$run([], ['tx_nrllm_model' => [$state['model'] => ['delete' => 1]], 'tx_nrllm_provider' => [$state['provider'] => ['delete' => 1]]]);
// DataHandler deletes softly where the table has a delete field: remove the rows for good, the lab equals its seed.
$pool->getConnectionForTable('tx_nrllm_model')->delete('tx_nrllm_model', ['uid' => $state['model']]);
$pool->getConnectionForTable('tx_nrllm_provider')->delete('tx_nrllm_provider', ['uid' => $state['provider']]);
unlink($stateFile);
echo "backend-ai-chat back on model {$state['previousModel']}; provider {$state['provider']} and model {$state['model']} removed\n";
