<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Index\IndexService;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use ApacheSolrForTypo3\Solr\System\Validator\Path;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('content.search', Area::Content, related: ['operation.scheduler'])]
final class Search implements Check
{
    public function run(): Result
    {
        $seen = [];
        $unreachable = 0;
        $path = GeneralUtility::makeInstance(Path::class);
        foreach (GeneralUtility::makeInstance(ConnectionManager::class)->getAllConnections() as $connection) {
            $admin = $connection->getAdminService();
            if (isset($seen[(string)$admin])) {
                continue;
            }
            $seen[(string)$admin] = true;
            try {
                if (!$admin->ping() || !$path->isValidSolrPath($admin->getCorePath())) {
                    ++$unreachable;
                }
            } catch (\Exception) {
                ++$unreachable;
            }
        }
        $progress = [];
        foreach (GeneralUtility::makeInstance(SiteRepository::class)->getAvailableSites(true) as $site) {
            $progress[] = GeneralUtility::makeInstance(IndexService::class, $site)->getProgress();
        }
        $next = new NextStep('search');
        if (!$seen || !$progress) {
            return new Result(State::Unknown, 'noSearch', next: $next);
        }
        $indexed = (int)floor(min($progress));
        $issue = $indexed < 95 || $unreachable;
        // Sites rebuild their index at night. That alone must not wake anyone.
        $rebuilding = !$unreachable && ((int)date('G') < 5 || (int)date('G') >= 22);
        return new Result($issue ? ($rebuilding ? State::Warn : State::Fail) : State::Ok, 'search', [$indexed, $unreachable],
            compact('indexed', 'unreachable'), $issue ? $next : null);
    }
}
