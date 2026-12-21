<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsController]
final readonly class ImportController
{
    private const SESSION = 'site_package.research.results';

    public function __construct(
        private ModuleTemplateFactory $templates,
        private UriBuilder $uris,
        private Catalog $catalog,
        private ConnectionPool $pool,
        private Sources $sources,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'];
        $pid = $this->catalog->pid();
        $view = $this->templates->create($request);
        $labels = new Labels($GLOBALS['LANG']);
        $view->setTitle($labels->get('title'));
        $post = array_filter((array)$request->getParsedBody(), 'is_string');
        $source = $post['source'] ?? 'openalex';
        $query = trim($post['query'] ?? '');
        $rows = [];
        $message = '';
        if ($pid && $request->getMethod() === 'POST') {
            if (isset($post['import'])) {
                $saved = $user->getSessionData(self::SESSION) ?? [];
                $record = $saved[$post['import']] ?? null;
                $message = $record ? $this->import($record, $pid, $post, $labels) : $labels->get('retry');
                $rows = $saved;
            } else {
                try {
                    $lookup = $source;
                    $term = $query;
                    if (isset($post['topics'])) {
                        $saved = $user->getSessionData(self::SESSION) ?? [];
                        $lookup = 'institution-topics';
                        $term = $saved[$post['topics']]['origin'] ?? '';
                        $query = $saved[$post['topics']]['title'] ?? '';
                        $source = 'openalex';
                    }
                    foreach ($this->sources->search($lookup, $term) as $record) {
                        $rows[bin2hex(random_bytes(12))] = $record;
                    }
                    $message = $rows ? '' : $labels->get('incomplete');
                } catch (\Throwable) {
                    $message = $labels->get('failure');
                }
                $user->setAndSaveSessionData(self::SESSION, $rows);
            }
        }
        $providers = [];
        foreach (Sources::PROVIDERS as $key => [$name, $type]) {
            $providers[$key] = $name . ' · ' . $labels->get($type);
        }
        $view->assignMultiple([
            'pid' => $pid, 'action' => (string)$this->uris->buildUriFromRoute('content_research'),
            'list' => (string)$this->uris->buildUriFromRoute('records', ['id' => $pid]),
            'providers' => $providers, 'source' => $source, 'query' => $query, 'rows' => $rows,
            'topics' => array_map($labels->topic(...), $this->catalog->records(Catalog::TOPIC)), 'institutions' => $this->catalog->records(Catalog::INSTITUTION),
            'message' => $message,
        ]);
        return $view->renderResponse('ResearchImport');
    }

    /**
     * @param array<string, mixed> $record
     * @param array<string, string> $post
     */
    private function import(array $record, int $pid, array $post, Labels $labels): string
    {
        $table = isset($record['kind']) ? Catalog::ENTRY : (isset($record['keywords']) ? Catalog::TOPIC : Catalog::INSTITUTION);
        if ($this->pool->getConnectionForTable($table)->count('*', $table, ['pid' => $pid, 'origin' => $record['origin'], 'deleted' => 0])) {
            return $labels->get('duplicate');
        }
        if ($table === Catalog::ENTRY) {
            if (trim($post['title'] ?? '') !== $record['title'] || ($post['language'] ?? '') !== ($record['title_language'] ?? '')) {
                unset($record['source_titles']);
            }
            $record['title'] = trim($post['title'] ?? '');
            $record['summary'] = trim($post['summary'] ?? '');
            if ($record['title'] === '' || $record['summary'] === '') {
                return $labels->get('missing');
            }
            $topic = (int)($post['topic'] ?? 0);
            if (!isset($this->catalog->records(Catalog::TOPIC)[$topic])) {
                return $labels->get('chooseTopic');
            }
            $record['topic'] = $topic;
            $record['title_language'] = Sources::language($post['language'] ?? '');
            $record['text_language'] = Sources::language($post['text_language'] ?? 'de');
            $institution = (int)($post['institution'] ?? 0);
            if (isset($this->catalog->records(Catalog::INSTITUTION)[$institution])) {
                $record['institution'] = $institution;
            }
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([$table => ['NEWresearch' => ['pid' => $pid] + $record]], []);
        $handler->process_datamap();
        return isset($handler->substNEWwithIDs['NEWresearch']) && !$handler->errorLog
            ? $labels->get('saved', ['title' => $record['title']]) : $labels->get('error');
    }
}
