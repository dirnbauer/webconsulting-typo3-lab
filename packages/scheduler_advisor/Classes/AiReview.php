<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

use Netresearch\NrLlm\Domain\Model\LlmConfiguration;
use Netresearch\NrLlm\Service\LlmConfigurationServiceInterface;
use Netresearch\NrLlm\Service\LlmServiceManagerInterface;
use Netresearch\NrLlm\Service\Option\ChatOptions;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

final readonly class AiReview
{
    public function __construct(
        private ExtensionConfiguration $settings,
        private ?LlmConfigurationServiceInterface $configurations = null,
        private ?LlmServiceManagerInterface $llm = null,
    ) {}

    public function configuration(): ?LlmConfiguration
    {
        if (!$this->configurations || !$this->llm) {
            return null;
        }
        $id = trim((string)$this->settings->get('scheduler_advisor', 'aiConfiguration'));
        if ($id === '') {
            return null;
        }
        $config = $this->configurations->getConfiguration($id);
        return $config->getLlmModel()?->isActive() && $config->getProvider()?->isActive() ? $config : null;
    }

    /** Only static catalog identifiers, priorities and frequencies leave this module.
     * @param array<string, array<string, mixed>> $jobs
     * @return array<string, array{string, string}>
     */
    public static function candidates(array $jobs): array
    {
        $candidates = [];
        foreach ($jobs as $job) {
            if (!$job['existing']) {
                $candidates[$job['catalogId']] = [$job['tier'], $job['cron']];
            }
        }
        return $candidates;
    }

    /**
     * @param array<string, array<string, mixed>> $jobs
     * @return array{model: string, picks: array<string, array{reason: string, check: string}>}
     */
    public function review(LlmConfiguration $config, array $jobs, string $language): array
    {
        $choices = self::candidates($jobs);
        if (!$choices || !$this->llm) {
            return ['model' => '', 'picks' => []];
        }
        $catalog = json_encode($choices, JSON_THROW_ON_ERROR);
        $prompt = <<<PROMPT
            Advise a TYPO3 administrator about missing Scheduler tasks. Each catalog ID maps to [local priority, proposed cron].
            "cache" removes expired cache entries, "mask-ips" anonymises logged IPs and "solr-index" processes the index queue.
            Rank up to five distinct IDs by the impact of leaving them unscheduled, highest first. Prefer essential tasks.
            Return only JSON: {"picks":[{"id":"exact catalog ID","reason":"...","check":"..."}]}.
            Write both fields in language "{$language}" as plain text, one short sentence each (max 180 characters).
            reason: Explain the specific consequence for users, editors or operations if this task is missing.
            check: Give one practical check before enabling it, naming what to inspect and what result to look for.
            Consider timing, dependencies, data loss or external effects where relevant. Avoid generic advice.
            You cannot see live settings, logs or queue contents. Do not invent findings, thresholds or commands.
            Missing tasks: {$catalog}
            PROMPT;
        $response = $this->llm->completeForConfiguration($prompt, $config, new ChatOptions(
            maxTokens: 1800,
            responseFormat: 'json',
            beUserUid: (int)$GLOBALS['BE_USER']->user['uid'],
        ));
        return [
            'model' => $response->model ?: $config->getModelId(),
            'picks' => self::parse($response->getText(), $choices),
        ];
    }

    /**
     * @param array<string, array{string, string}> $choices
     * @return array<string, array{reason: string, check: string}>
     */
    public static function parse(string $json, array $choices): array
    {
        $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        $result = [];
        foreach (is_array($data['picks'] ?? null) ? $data['picks'] : [] as $pick) {
            $id = $pick['id'] ?? null;
            $reason = $pick['reason'] ?? null;
            $check = $pick['check'] ?? null;
            if (!is_string($id) || !isset($choices[$id]) || isset($result[$id])
                || !is_string($reason) || trim($reason) === ''
                || !is_string($check) || trim($check) === '' || trim($check) === trim($reason)) {
                continue;
            }
            $result[$id] = [
                'reason' => mb_substr(trim($reason), 0, 240),
                'check' => mb_substr(trim($check), 0, 240),
            ];
            if (count($result) === 5) {
                break;
            }
        }
        if (!$result) {
            throw new \UnexpectedValueException('No matching suggestions');
        }
        return $result;
    }
}
