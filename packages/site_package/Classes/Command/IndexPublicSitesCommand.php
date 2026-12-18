<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\PublicSites\Indexer;

#[AsCommand(name: 'sitepackage:public-sites:index', description: 'Refresh the Austrian website database and the Desiderio Solr type from the verified snapshots.')]
final class IndexPublicSitesCommand extends Command
{
    public function __construct(private readonly SiteFinder $sites, private readonly Indexer $indexer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $site = GeneralUtility::makeInstance(SiteRepository::class)->getSiteByRootPageId($root);
        if ($site === null) {
            throw new \RuntimeException('Missing Desiderio Solr configuration.');
        }
        $output->writeln(json_encode($this->indexer->refresh($site), JSON_THROW_ON_ERROR));
        return Command::SUCCESS;
    }
}
