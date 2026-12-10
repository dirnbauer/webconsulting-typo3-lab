<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Replaces the lab's public DB + Fileadmin download section and "Download the demo"
 * buttons on the Desiderio site with friendly "Download package on request" copy
 * linking to https://www.webconsulting.at/kontakt.
 *
 * Matches pages by slug (never by hardcoded UIDs) so the same command works
 * identically across DDEV, staging, and live, and is 100% idempotent.
 */
#[AsCommand(
    name: 'sitepackage:apply-lab-on-request',
    description: 'Replace the lab prepared-package download section and demo download buttons with friendly on-request copy (DataHandler, live workspace).',
)]
final class ApplyLabOnRequestCommand extends Command
{
    private const CONTACT_URL = 'https://www.webconsulting.at/kontakt';

    private const DOWNLOADS_BODY = "<p>The whole lab runs online. Click through every page, element and tool right here without an account.</p>\n"
        . '<p>Would you like the prepared download package with database and Fileadmin for your own DDEV, or a guided demo? '
        . '<a href="https://www.webconsulting.at/kontakt">Get in touch with us</a> and we will gladly prepare it for you. '
        . 'A local copy needs non-public packages like Powermail 14, so we share it personally and help you start.</p>';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report planned changes without writing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Apply changes in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production execution requires --allow-production.');
            return Command::FAILURE;
        }

        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $treePids = $this->collectSitePageUids($root);

        $dataMap = [];
        $touchedPages = [];

        // 1. /downloads page, its hero, and its main text element
        $downloadsUid = $this->findPageBySlug($treePids, '/downloads');
        if ($downloadsUid > 0) {
            $this->planUpdate($dataMap, 'pages', $downloadsUid, [
                'title' => 'A copy of the lab',
                'nav_title' => 'Copy on request',
                'nav_hide' => 1,
                'abstract' => 'The lab runs online, free to click through. A prepared download package with database and Fileadmin is available on request.',
                'description' => 'The webconsulting TYPO3 Lab runs online, free to click through. A prepared package with database and Fileadmin is available on request.',
            ], $touchedPages, $downloadsUid);

            $heroUid = $this->findContent($downloadsUid, 'desiderio_hero');
            if ($heroUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $heroUid, [
                    'badge_text' => 'On request',
                    'header' => 'Download package on request',
                    'subheadline' => 'The whole lab runs online: click through every page here. A prepared package with database and Fileadmin is available on request.',
                    'primary_button_text' => 'Request the package',
                    'primary_button_link' => self::CONTACT_URL,
                ], $touchedPages, $downloadsUid);
            }

            $textUid = $this->findContent($downloadsUid, 'text');
            if ($textUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $textUid, [
                    'header' => 'Download package on request',
                    'bodytext' => self::DOWNLOADS_BODY,
                ], $touchedPages, $downloadsUid);
            }
        }

        // 2. Home (/) hero + closing CTA banner
        $homeHeroUid = $this->findContent($root, 'desiderio_hero', 'Ship TYPO3 client sites in days, not weeks');
        if ($homeHeroUid > 0) {
            $this->planUpdate($dataMap, 'tt_content', $homeHeroUid, [
                'primary_button_text' => 'Request a demo',
                'primary_button_link' => self::CONTACT_URL,
            ], $touchedPages, $root);
        }
        $homeCtaUid = $this->findContent($root, 'desiderio_ctabanner', 'Build your next TYPO3 site with Desiderio');
        if ($homeCtaUid > 0) {
            $this->planUpdate($dataMap, 'tt_content', $homeCtaUid, [
                'description' => 'One command built this demo site, with 10 themed chapters and 244 elements. Click through it here; a copy or a guided demo is available on request.',
                'cta_text' => 'Request a demo',
                'cta_link' => self::CONTACT_URL,
            ], $touchedPages, $root);
        }

        // 3. /ai closing CTA banner
        $aiUid = $this->findPageBySlug($treePids, '/ai');
        if ($aiUid > 0) {
            $aiCtaUid = $this->findContent($aiUid, 'desiderio_ctabanner');
            if ($aiCtaUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $aiCtaUid, [
                    'header' => 'See every AI tool at work',
                    'description' => 'Each AI tool runs in this lab; click through them online. A copy for your own provider key, or a guided demo, is available on request. There is no AI fee from us.',
                    'cta_text' => 'Request a demo',
                    'cta_link' => self::CONTACT_URL,
                ], $touchedPages, $aiUid);
            }
        }

        // 4. /product closing CTA banner
        $productUid = $this->findPageBySlug($treePids, '/product');
        if ($productUid > 0) {
            $prodCtaUid = $this->findContent($productUid, 'desiderio_ctabanner');
            if ($prodCtaUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $prodCtaUid, [
                    'header' => 'Click through every element',
                    'description' => 'All 244 elements and every extension run in this lab online. A copy for your own DDEV, or a guided demo, is available on request.',
                    'cta_text' => 'Request a demo',
                    'cta_link' => self::CONTACT_URL,
                ], $touchedPages, $productUid);
            }
        }

        // 5. /resources page metadata + hero button
        $resourcesUid = $this->findPageBySlug($treePids, '/resources');
        if ($resourcesUid > 0) {
            $this->planUpdate($dataMap, 'pages', $resourcesUid, [
                'abstract' => 'What this TYPO3 v14 lab runs: Desiderio, Astryx, our software and ten template sites, plus news, demo forms and a usability talk.',
                'description' => 'One TYPO3 v14 installation, live and free to click through: Desiderio, Astryx, our software, template sites, news and the Powermail Lab. A copy on request.',
            ], $touchedPages, $resourcesUid);

            $resHeroUid = $this->findContent($resourcesUid, 'desiderio_hero');
            if ($resHeroUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $resHeroUid, [
                    'primary_button_text' => 'Request a demo',
                    'primary_button_link' => self::CONTACT_URL,
                ], $touchedPages, $resourcesUid);
            }
        }

        // 6. /pricing/how-we-earn hero secondary button
        $earnUid = $this->findPageBySlug($treePids, '/pricing/how-we-earn');
        if ($earnUid > 0) {
            $earnHeroUid = $this->findContent($earnUid, 'desiderio_hero');
            if ($earnHeroUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $earnHeroUid, [
                    'secondary_button_text' => 'Request a demo',
                    'secondary_button_link' => self::CONTACT_URL,
                ], $touchedPages, $earnUid);
            }
        }

        // 7. /solutions/agencies "Live demos for prospects" card (if present)
        $agenciesUid = $this->findPageBySlug($treePids, '/solutions/agencies');
        if ($agenciesUid > 0) {
            $cardUid = $this->findIconCard($agenciesUid, 'Live demos for prospects');
            if ($cardUid > 0) {
                $this->planUpdate($dataMap, 'desiderio_icon_card_link', $cardUid, [
                    'description' => 'Send the prospect a link to this live demo site, or book a guided demonstration with us. A working demo shows more than a PDF offer.',
                    'link' => self::CONTACT_URL,
                ], $touchedPages, $agenciesUid);
            }
        }

        $recordCount = 0;
        foreach ($dataMap as $table => $rows) {
            foreach ($rows as $uid => $fields) {
                $recordCount++;
                $io->writeln(sprintf('  update %s:%d (%s)', $table, $uid, implode(', ', array_keys($fields))));
            }
        }

        if ($recordCount === 0) {
            $io->success('All lab on-request records are already up to date (0 changes).');
            return Command::SUCCESS;
        }
        if ($dryRun) {
            $io->success(sprintf('Dry run: %d record(s) would be updated across page(s): %s.', $recordCount, implode(',', array_keys($touchedPages))));
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof CommandLineUserAuthentication) {
            $io->error('No CLI backend user available.');
            return Command::FAILURE;
        }
        $backendUser->setTemporaryWorkspace(0);

        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($dataMap, []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            foreach ($handler->errorLog as $err) {
                $io->error($err);
            }
            return Command::FAILURE;
        }

        $pageList = implode(',', array_keys($touchedPages));
        $io->success(sprintf('Updated %d record(s) on page(s): %s. Translate those pages next.', $recordCount, $pageList));

        return Command::SUCCESS;
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $dataMap
     * @param array<string, mixed> $desired
     * @param array<int, true> $touchedPages
     */
    private function planUpdate(array &$dataMap, string $table, int $uid, array $desired, array &$touchedPages, int $pageUid): void
    {
        $current = $this->pool->getConnectionForTable($table)->select(array_keys($desired), $table, ['uid' => $uid])->fetchAssociative();
        if (!is_array($current)) {
            return;
        }
        $diff = [];
        foreach ($desired as $field => $value) {
            $cur = $current[$field] ?? null;
            if (is_int($value)) {
                if ((int)(is_numeric($cur) ? $cur : 0) !== $value) {
                    $diff[$field] = $value;
                }
            } elseif (trim(str_replace("\r\n", "\n", is_scalar($cur) ? (string)$cur : '')) !== trim(str_replace("\r\n", "\n", is_scalar($value) ? (string)$value : ''))) {
                $diff[$field] = $value;
            }
        }
        if ($diff !== []) {
            $dataMap[$table][$uid] = $diff;
            $touchedPages[$pageUid] = true;
        }
    }

    /** @return list<int> */
    private function collectSitePageUids(int $root): array
    {
        $conn = $this->pool->getConnectionForTable('pages');
        $seen = [$root => true];
        $frontier = [$root];
        while ($frontier !== []) {
            $next = [];
            foreach ($frontier as $pid) {
                $children = $conn->select(['uid'], 'pages', [
                    'pid' => $pid,
                    'sys_language_uid' => 0,
                    'deleted' => 0,
                    't3ver_wsid' => 0,
                ])->fetchFirstColumn();
                foreach ($children as $child) {
                    $uid = (int)$child;
                    if (!isset($seen[$uid])) {
                        $seen[$uid] = true;
                        $next[] = $uid;
                    }
                }
            }
            $frontier = $next;
        }

        return array_keys($seen);
    }

    /** @param list<int> $treePids */
    private function findPageBySlug(array $treePids, string $slug): int
    {
        $rows = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'slug' => $slug,
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        foreach ($rows as $row) {
            $uid = (int)$row;
            if (in_array($uid, $treePids, true)) {
                return $uid;
            }
        }

        return 0;
    }

    private function findContent(int $pid, string $ctype, ?string $header = null): int
    {
        $criteria = [
            'pid' => $pid,
            'CType' => $ctype,
            'sys_language_uid' => 0,
            'deleted' => 0,
            'hidden' => 0,
            't3ver_wsid' => 0,
        ];
        if ($header !== null) {
            $criteria['header'] = $header;
        }
        $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid'], 'tt_content', $criteria, [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchFirstColumn();

        return $rows !== [] ? (int)$rows[0] : 0;
    }

    private function findIconCard(int $pid, string $title): int
    {
        $rows = $this->pool->getConnectionForTable('desiderio_icon_card_link')->select(['uid'], 'desiderio_icon_card_link', [
            'pid' => $pid,
            'title' => $title,
            'sys_language_uid' => 0,
            'deleted' => 0,
            'hidden' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();

        return $rows !== [] ? (int)$rows[0] : 0;
    }
}
