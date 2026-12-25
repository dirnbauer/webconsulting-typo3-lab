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
     * @return array<string, string>
     */
    public function review(LlmConfiguration $config, array $jobs, string $language): array
    {
        $choices = self::candidates($jobs);
        if (!$choices || !$this->llm) {
            return [];
        }
        $prompt = 'Review the missing TYPO3 Scheduler jobs below. Pick up to five to check first. '
            . 'For each, give one concrete prerequisite or operational risk to verify before enabling. '
            . 'Write in ' . $language . '. Return only JSON in the form {"picks":[{"id":"exact catalog key","reason":"one short sentence"}]}. '
            . 'The values are priority and cron expression. '
            . json_encode($choices, JSON_THROW_ON_ERROR);
        $response = $this->llm->completeForConfiguration($prompt, $config, new ChatOptions(
            maxTokens: 1800,
            responseFormat: 'json',
            beUserUid: (int)$GLOBALS['BE_USER']->user['uid'],
        ));
        return self::parse($response->getText(), $choices);
    }

    /**
     * @param array<string, array{string, string}> $choices
     * @return array<string, string>
     */
    public static function parse(string $json, array $choices): array
    {
        $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        $result = [];
        foreach (is_array($data['picks'] ?? null) ? $data['picks'] : [] as $pick) {
            $id = $pick['id'] ?? null;
            $reason = $pick['reason'] ?? null;
            if (is_string($id) && isset($choices[$id]) && is_string($reason) && trim($reason) !== '') {
                $result[$id] = mb_substr(trim($reason), 0, 320);
            }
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
