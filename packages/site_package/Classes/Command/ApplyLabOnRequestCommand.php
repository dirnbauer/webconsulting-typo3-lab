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

    private const STARTER_ZIP_URL = '/starter/typo3-lab-starter.zip';

    private const DOWNLOADS_BODY = "<h2>Base installation with all public packages</h2>\n"
        . "<p>Download the <a href=\"/starter/typo3-lab-starter.zip\">TYPO3 v14 starter archive (typo3-lab-starter.zip)</a> to start a clean local DDEV installation with every public lab package preconfigured. It contains <strong>no demo database, no Fileadmin files and no secrets</strong>.</p>\n"
        . "<p>The archive includes <code>composer.json</code>, its matching <code>composer.lock</code> and the public Composer patches. DDEV uses <code>.ddev/config.yaml</code> to run TYPO3 v14.3 with PHP 8.5 and MariaDB 10.11. The Vite 8 build uses <code>package.json</code> and <code>vite.config.js</code>.</p>\n"
        . "<p>The starter includes Desiderio, Astryx, Innesto, Poppy and Webcon Templates. You can also try Visual Editor with Visual Editor Enhancements. You also get the Lufox AI tools, Solr 14, News 14, Blog 14 and the other public webconsulting extensions.</p>\n"
        . "<pre><code>unzip typo3-lab-starter.zip &amp;&amp; cd typo3-lab-starter\n"
        . "ddev start\n"
        . "ddev composer install\n"
        . "ddev npm install &amp;&amp; ddev npm run build\n"
        . "ddev typo3 setup</code></pre>\n"
        . "<p><code>ddev typo3 setup</code> creates a fresh, empty TYPO3 v14 database with your own administrator account. Afterwards, open <em>Site Management → Sites</em> in the backend, add a Site Set such as <strong>Desiderio</strong> or <strong>Astryx</strong>, and flush caches.</p>\n"
        . "<h2>Install individual packages in an existing TYPO3 v14 project</h2>\n"
        . "<p>Most webconsulting extensions are published directly on GitHub rather than Packagist. Composer does not inherit <code>repositories</code> from dependencies, so register the required GitHub repositories in your project first and then run <code>composer require</code>.</p>\n"
        . "<pre><code>composer config repositories.desiderio vcs https://github.com/dirnbauer/desiderio.git\n"
        . "composer config repositories.visual-editor-enhancements vcs https://github.com/dirnbauer/typo3-visual-editor-enhancements.git\n"
        . "composer require webconsulting/desiderio:^4.40</code></pre>\n"
        . "<p>Public GitHub repositories included in the starter:</p>\n"
        . "<ul> <li><strong>Design systems &amp; templates:</strong> <a href=\"https://github.com/dirnbauer/desiderio\">desiderio</a>, <a href=\"https://github.com/dirnbauer/astryx-typo3\">astryx-typo3</a>, <a href=\"https://github.com/dirnbauer/innesto\">innesto</a>, <a href=\"https://github.com/dirnbauer/typo3-webcon-templates\">typo3-webcon-templates</a></li> "
        . "<li><strong>Editor &amp; backend tools:</strong> <a href=\"https://github.com/dirnbauer/typo3-visual-editor-enhancements\">typo3-visual-editor-enhancements</a>, <a href=\"https://github.com/dirnbauer/typo3-image-workbench\">typo3-image-workbench</a>, <a href=\"https://github.com/dirnbauer/typo3-webcon-easy-workspace\">typo3-webcon-easy-workspace</a>, <a href=\"https://github.com/dirnbauer/typo3-docx\">typo3-docx</a>, <a href=\"https://github.com/dirnbauer/typo3-records-list-types\">typo3-records-list-types</a>, <a href=\"https://github.com/dirnbauer/typo3-records-list-examples\">typo3-records-list-examples</a></li> "
        . "<li><strong>AI, agents &amp; protocols:</strong> <a href=\"https://github.com/dirnbauer/typo3-agent-nexus\">typo3-agent-nexus</a>, <a href=\"https://github.com/dirnbauer/typo3-poppy\">typo3-poppy</a>, <a href=\"https://github.com/dirnbauer/skillflow\">skillflow</a>, <a href=\"https://github.com/dirnbauer/typo3-skillspector\">typo3-skillspector</a>, <a href=\"https://github.com/dirnbauer/typo3-abilities\">typo3-abilities</a>, <a href=\"https://github.com/dirnbauer/typo3-llms-txt\">typo3-llms-txt</a>, <a href=\"https://github.com/dirnbauer/typo3-agentation\">typo3-agentation</a>, <a href=\"https://github.com/dirnbauer/typo3-mcp-server\">typo3-mcp-server</a></li> "
        . "<li><strong>Auth, payments &amp; integrations:</strong> <a href=\"https://github.com/dirnbauer/workos\">workos</a>, <a href=\"https://github.com/dirnbauer/typo3-x402-paywall\">typo3-x402-paywall</a>, <a href=\"https://github.com/dirnbauer/typo3-webcon-jev\">typo3-webcon-jev</a>, <a href=\"https://github.com/studiomitte/friendlycaptcha-typo3\">friendlycaptcha-typo3</a>, <a href=\"https://github.com/dirnbauer/solr_numbered_pagination\">solr_numbered_pagination</a></li> </ul>\n"
        . "<h2>Optional: Powermail 14 and Powermail Studio</h2>\n"
        . "<p><code>in2code/powermail</code> 14 and <code>in2code/powermail_cond</code> 14 require an in2code Early Access Packagist token, so they are omitted from the public starter. <a href=\"https://github.com/dirnbauer/typo3-powermail-studio\">Powermail Studio</a> is public on GitHub and installs as soon as Powermail 14 is available:</p>\n"
        . "<pre><code>ddev composer config repositories.in2code composer https://in2code.repo.packagist.com/webconsulting/\n"
        . "ddev composer config repositories.powermail-studio vcs https://github.com/dirnbauer/typo3-powermail-studio.git\n"
        . "ddev composer require in2code/powermail:^14.3 in2code/powermail_cond:^14.0 webconsulting/powermail-studio:^0.1</code></pre>\n"
        . "<h2>Prepared demo package (database and Fileadmin) on request</h2>\n"
        . "<p>The complete lab runs online here so you can click through every page, element and tool without an account. Would you like the prepared demo package with database and Fileadmin, or a guided demonstration? <a href=\"https://www.webconsulting.at/kontakt\">Get in touch with us</a> and we will gladly prepare it for you.</p>";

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
                'title' => 'Starter and packages',
                'nav_title' => 'Starter & packages',
                'nav_hide' => 1,
                'abstract' => 'Download a clean TYPO3 v14 starter with all public lab packages, or install packages via Composer. No demo database or Fileadmin.',
                'description' => 'Clean TYPO3 v14 starter installation with all public lab packages (DDEV, Composer, Vite) and package install guide. Demo copy available on request.',
            ], $touchedPages, $downloadsUid);

            $heroUid = $this->findContent($downloadsUid, 'desiderio_hero');
            if ($heroUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $heroUid, [
                    'badge_text' => 'TYPO3 v14 starter',
                    'header' => 'Base installation and package guide',
                    'subheadline' => 'Start a clean TYPO3 v14 project with all public lab packages, or add individual packages via Composer. No demo database or Fileadmin included.',
                    'primary_button_text' => 'Download starter ZIP',
                    'primary_button_link' => self::STARTER_ZIP_URL,
                    'secondary_button_text' => 'Request demo copy',
                    'secondary_button_link' => self::CONTACT_URL,
                ], $touchedPages, $downloadsUid);
            }

            $textUid = $this->findContent($downloadsUid, 'text');
            if ($textUid > 0) {
                $this->planUpdate($dataMap, 'tt_content', $textUid, [
                    'header' => 'Install the starter or individual packages',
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

        // 7. /target-groups/for-freelancers (and legacy /solutions/agencies) "Live demos for prospects" card
        foreach (['/target-groups/for-freelancers', '/solutions/agencies'] as $cardSlug) {
            $cardPageUid = $this->findPageBySlug($treePids, $cardSlug);
            if ($cardPageUid > 0) {
                $cardUid = $this->findIconCard($cardPageUid, 'Live demos for prospects');
                if ($cardUid > 0) {
                    $this->planUpdate($dataMap, 'desiderio_icon_card_link', $cardUid, [
                        'description' => 'Send the prospect a link to this live demo site, or book a guided demonstration with us. A working demo shows more than a PDF offer.',
                        'link' => self::CONTACT_URL,
                    ], $touchedPages, $cardPageUid);
                }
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
