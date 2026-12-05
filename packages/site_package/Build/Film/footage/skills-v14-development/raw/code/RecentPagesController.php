<?php

declare(strict_types=1);

namespace Film\FilmV14Demo\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Page\PageRenderer;

/**
 * Content > Recent pages: the ten pages changed last, with a filter.
 */
#[AsController]
final readonly class RecentPagesController
{
    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private ConnectionPool $connectionPool,
        private PageRenderer $pageRenderer,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $pages = $queryBuilder
            ->select('uid', 'title', 'tstamp')
            ->from('pages')
            ->where($queryBuilder->expr()->eq(
                'sys_language_uid',
                $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
            ))
            ->orderBy('tstamp', 'DESC')
            ->setMaxResults(10)
            ->executeQuery()
            ->fetchAllAssociative();

        $this->pageRenderer->loadJavaScriptModule('@film/film-v14-demo/page-filter.js');

        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('Recent pages');
        $view->assignMultiple(['pages' => $pages]);
        return $view->renderResponse('RecentPages/Index');
    }
}
