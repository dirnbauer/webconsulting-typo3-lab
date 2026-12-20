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
        $view->setTitle('Forschungsportal');
        $post = array_filter((array)$request->getParsedBody(), 'is_string');
        $source = $post['source'] ?? 'openalex';
        $query = trim($post['query'] ?? '');
        $rows = [];
        $message = '';
        if ($pid && $request->getMethod() === 'POST') {
            if (isset($post['import'])) {
                $saved = $user->getSessionData(self::SESSION) ?? [];
                $record = $saved[$post['import']] ?? null;
                $message = $record ? $this->import($record, $pid, $post) : 'Bitte die Suche wiederholen.';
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
                    $message = $rows ? '' : 'Keine passenden Datensätze mit vollständigen Angaben gefunden.';
                } catch (\Throwable) {
                    $message = 'Die Quelle ist derzeit nicht erreichbar. Bitte später erneut versuchen.';
                }
                $user->setAndSaveSessionData(self::SESSION, $rows);
            }
        }
        $view->assignMultiple([
            'pid' => $pid, 'action' => (string)$this->uris->buildUriFromRoute('content_research'),
            'list' => (string)$this->uris->buildUriFromRoute('records', ['id' => $pid]),
            'providers' => Sources::PROVIDERS, 'source' => $source, 'query' => $query, 'rows' => $rows,
            'topics' => $this->catalog->records(Catalog::TOPIC), 'institutions' => $this->catalog->records(Catalog::INSTITUTION),
            'message' => $message,
        ]);
        return $view->renderResponse('ResearchImport');
    }

    /**
     * @param array<string, mixed> $record
     * @param array<string, string> $post
     */
    private function import(array $record, int $pid, array $post): string
    {
        $table = isset($record['kind']) ? Catalog::ENTRY : (isset($record['keywords']) ? Catalog::TOPIC : Catalog::INSTITUTION);
        if ($this->pool->getConnectionForTable($table)->count('*', $table, ['pid' => $pid, 'origin' => $record['origin'], 'deleted' => 0])) {
            return 'Bereits vorhanden. Es wurde keine Kopie angelegt.';
        }
        if ($table === Catalog::ENTRY) {
            $record['title'] = trim($post['title'] ?? '');
            $record['summary'] = trim($post['summary'] ?? '');
            if ($record['title'] === '' || $record['summary'] === '') {
                return 'Bitte Titel und Leadtext ergänzen.';
            }
            $topic = (int)($post['topic'] ?? 0);
            if (!isset($this->catalog->records(Catalog::TOPIC)[$topic])) {
                return 'Bitte ein Forschungsthema wählen.';
            }
            $record['topic'] = $topic;
            $record['title_language'] = preg_match('/^[a-z]{2,3}(-[A-Z]{2})?$/D', $post['language'] ?? '') ? $post['language'] : 'und';
            $institution = (int)($post['institution'] ?? 0);
            if (isset($this->catalog->records(Catalog::INSTITUTION)[$institution])) {
                $record['institution'] = $institution;
            }
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([$table => ['NEWresearch' => ['pid' => $pid] + $record]], []);
        $handler->process_datamap();
        return isset($handler->substNEWwithIDs['NEWresearch']) && !$handler->errorLog
            ? 'Übernommen · ' . $record['title'] : 'Bitte die Eingaben und das TYPO3-Protokoll prüfen.';
    }
}
