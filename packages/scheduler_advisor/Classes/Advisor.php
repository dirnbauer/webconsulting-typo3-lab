<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

use Symfony\Component\Console\Input\ArrayInput;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Scheduler\Execution;
use TYPO3\CMS\Scheduler\Service\TaskService;
use TYPO3\CMS\Scheduler\Task\ExecuteSchedulableCommandTask;
use TYPO3\CMS\Scheduler\Task\IpAnonymizationTask;
use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;

final readonly class Advisor
{
    public function __construct(
        private PackageManager $packages,
        private SiteFinder $sites,
        private TaskService $tasks,
        private CommandRegistry $commands,
        private ConnectionPool $pool,
        private LockFactory $locks,
    ) {}

    /** @return array<string, mixed> */
    private function facts(): array
    {
        $config = $GLOBALS['TYPO3_CONF_VARS'];
        $multilingual = false;
        $solrSites = [];
        foreach ($this->sites->getAllSites() as $site) {
            $multilingual = $multilingual || count($site->getLanguages()) > 1;
            if ($site->getConfiguration()['solr_enabled_read'] ?? false) {
                $solrSites[$site->getRootPageId()] = $site->getIdentifier();
            }
        }
        $backends = [];
        foreach ($config['SYS']['caching']['cacheConfigurations'] ?? [] as $cache) {
            $backends[] = $cache['backend'] ?? Typo3DatabaseBackend::class;
        }
        return [
            'extensions' => $this->packages->getActivePackages(),
            'settings' => $config['EXTENSIONS'] ?? [],
            'mailSpool' => ($config['MAIL']['transport_spool_type'] ?? '') === 'file'
                && !empty($config['MAIL']['transport_spool_filepath']),
            'multilingual' => $multilingual,
            'solrSites' => $solrSites,
            'backends' => array_unique($backends),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public function recommendations(string $language): array
    {
        $catalog = json_decode((string)file_get_contents(dirname(__DIR__) . '/Configuration/Jobs.json'), true, 32, JSON_THROW_ON_ERROR);
        $facts = $this->facts();
        $types = $this->tasks->getAllTaskTypes();
        // Keep disabled tasks in the comparison. Never change an existing task.
        $query = $this->pool->getQueryBuilderForTable('tx_scheduler_task');
        $query->getRestrictions()->removeByType(HiddenRestriction::class);
        $records = $query->select('uid', 'tasktype', 'disable', 'parameters', 'selected_tables', 'all_tables', 'execution_details')
            ->from('tx_scheduler_task')->executeQuery()->fetchAllAssociative();
        $jobs = [];
        foreach ($catalog as $id => $job) {
            $type = $types[$job['type']] ?? null;
            if (!$type || !Rules::matches($job['when'], $facts)) {
                continue;
            }
            if (isset($job['parameters']['selected_tables'])) {
                $task = $this->tasks->createNewTask($job['type']);
                if ((!$task instanceof TableGarbageCollectionTask && !$task instanceof IpAnonymizationTask)
                    || empty($task->getTableConfiguration()[$job['parameters']['selected_tables']])) {
                    continue;
                }
            }
            if (isset($job['when']['cacheBackends'])) {
                $job['parameters']['cache_backends'] = implode(',', $facts['backends']);
            }
            if ($type['className'] === ExecuteSchedulableCommandTask::class) {
                if (!$this->validCommand($job)) {
                    continue;
                }
                $job['parameters'] = [
                    'commandIdentifier' => $job['type'],
                    'arguments' => $job['arguments'] ?? [],
                    'options' => array_fill_keys(array_keys($job['options'] ?? []), true),
                    'optionValues' => $job['options'] ?? [],
                ];
            }
            $job['catalogId'] = $id;
            $job['reason'] = $job['why'][$language] ?? $job['why']['en'];
            $job['name'] = $job['name'][$language] ?? $job['name']['en'];
            $job['title'] = $type['title'] ?: $job['type'];
            $scopes = isset($job['when']['perSolrSite']) ? $facts['solrSites'] : [0 => ''];
            foreach ($scopes as $root => $site) {
                $key = $id;
                if ($root) {
                    $job['parameters']['rootPageId'] = $root;
                    $key .= '-' . $root;
                }
                $existing = Rules::existing($job, $records);
                $jobs[$key] = $job + [
                    'id' => $key,
                    'site' => $site,
                    'existing' => $existing['uid'] ?? null,
                    'disabled' => $existing['disable'] ?? false,
                    'currentCron' => json_decode($existing['execution_details'] ?? '', true)['cronCmd'] ?? '',
                    'settings' => $this->settings($job),
                ];
            }
        }
        return $jobs;
    }

    /** @param array<string, mixed> $job */
    private function validCommand(array $job): bool
    {
        $input = $job['arguments'] ?? [];
        foreach ($job['options'] ?? [] as $name => $value) {
            $input['--' . $name] = $value;
        }
        try {
            new ArrayInput($input, $this->commands->get($job['type'])->getDefinition());
            return true;
        } catch (\Symfony\Component\Console\Exception\ExceptionInterface) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $job
     * @return array<string, string>
     */
    private function settings(array $job): array
    {
        if (isset($job['when']['cacheBackends'])) {
            return ['cache_backends' => implode(', ', array_map(
                static fn(string $class): string => basename(str_replace('\\', '/', $class)),
                explode(',', $job['parameters']['cache_backends']),
            ))];
        }
        if (!isset($job['parameters']['commandIdentifier'])) {
            return array_map(strval(...), $job['parameters'] ?? []);
        }
        $settings = array_map(strval(...), $job['arguments'] ?? []);
        foreach ($job['options'] ?? [] as $name => $value) {
            $settings['--' . $name] = $value === true ? '' : (string)$value;
        }
        return $settings;
    }

    /** Re-evaluate the server-side allowlist inside the lock, including on repeated POSTs.
     * @param array<int, string> $ids
     */
    public function create(array $ids, string $language): int
    {
        $lock = $this->locks->createLocker('scheduler_advisor_create');
        if (!$lock->acquire()) {
            throw new \RuntimeException('Scheduler lock unavailable');
        }
        try {
            $selected = array_intersect_key($this->recommendations($language), array_flip($ids));
            $count = 0;
            foreach ($selected as $job) {
                if ($job['existing']) {
                    continue;
                }
                $task = $this->tasks->createNewTask($job['type']);
                $task->setTaskParameters($job['parameters'] ?? []);
                $task->setDescription($job['reason']);
                $task->setDisabled(true);
                $task->setExecution(Execution::createRecurringExecution(time(), 0, cronCmd: $job['cron']));
                $fields = $this->tasks->getFieldsForRecord($task);
                // Solr's additional field provider validates the form key "site",
                // while the actual task persists "rootPageId".
                if (isset($job['when']['perSolrSite'])) {
                    $fields['site'] = $job['parameters']['rootPageId'];
                }
                if ($job['catalogId'] === 'solr-events') {
                    $fields['solr_eventqueueworkertask_limit'] = $job['parameters']['limit'];
                }
                $handler = GeneralUtility::makeInstance(DataHandler::class);
                $handler->start(['tx_scheduler_task' => ['NEWjob' => ['pid' => 0] + $fields]], []);
                $handler->process_datamap();
                if (empty($handler->substNEWwithIDs['NEWjob'])) {
                    throw new \RuntimeException('Scheduler rejected the selected task');
                }
                ++$count;
            }
            return $count;
        } finally {
            $lock->release();
        }
    }
}
