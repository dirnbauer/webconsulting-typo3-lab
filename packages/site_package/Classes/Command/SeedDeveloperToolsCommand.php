<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\DeveloperTools\ExtensionExamples;
use Webconsulting\SitePackage\NetresearchTalk\TalkOrdering;

/**
 * The Developer tools section of the Desiderio site: /dev-tools in the
 * main menu, right after /software, with OpenIDEA and t3-idea, T3 Code and the
 * local models pages below it.
 *
 * The pages come from the YAML files in
 * Resources/Private/Data/Content/developer-tools/ (see DeveloperToolsPayload).
 * Everything is written through sitepackage:content:apply (DataHandler, live
 * workspace): first the pages, elements, collection items and images, then
 * the collections are linked to their items by uid, then the elements and
 * pages are put in order. A second run reports no changes.
 *
 *     ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --dry-run
 *     ddev exec env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-developer-tools
 *
 * Run it after desiderio:styleguide:seed and before the translation step; to
 * translate only these pages, pass the uids it prints to
 * `sitepackage:content:translate --site=desiderio --pages=<uids>`.
 */
#[AsCommand(name: 'sitepackage:seed-developer-tools', description: 'Publish the Developer tools section of the Desiderio site (/dev-tools and its pages).')]
final class SeedDeveloperToolsCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly ExtensionExamples $examples,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('hosting', null, InputOption::VALUE_NONE, 'Publish only the hosting guide below /resources.')
            ->addOption('architecture', null, InputOption::VALUE_NONE, 'Publish the shadcn/ui architecture comparison below /desiderio.')
            ->addOption('feature', null, InputOption::VALUE_REQUIRED, 'Publish one extension topic (a folder name in Content/features), or "all".')
            ->addOption('practice', null, InputOption::VALUE_NONE, 'Add the practice guides and their links to /resources.')
            ->addOption('openings', null, InputOption::VALUE_NONE, 'Update the first block on the existing pricing, audience and resource pages.')
            ->addOption('diagram-cards', null, InputOption::VALUE_NONE, 'Add explanations to the existing AI diagrams.')
            ->addOption('styleguide', null, InputOption::VALUE_NONE, 'Publish only the Desiderio style guide below /desiderio.')
            ->addOption('predictions', null, InputOption::VALUE_NONE, 'Publish only the AI predictions below /resources.')
            ->addOption('debugging', null, InputOption::VALUE_NONE, 'Publish only the debugging prompt below /resources.')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what content:apply would change; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Publish in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $feature = $input->getOption('feature');
        $feature = is_string($feature) ? $feature : '';
        if ($feature === 'all') {
            foreach (DeveloperToolsPayload::featureTopics() as $topic) {
                $arguments = ['--feature' => $topic, '--dry-run' => $dryRun, '--allow-production' => (bool)$input->getOption('allow-production')];
                $status = $this->run(new ArrayInput($arguments), $output);
                if ($status !== Command::SUCCESS) {
                    return $status;
                }
            }

            return Command::SUCCESS;
        }
        $openings = (bool)$input->getOption('openings');
        $diagrams = (bool)$input->getOption('diagram-cards');
        $practice = (bool)$input->getOption('practice');
        $hosting = (bool)$input->getOption('hosting');
        $architecture = (bool)$input->getOption('architecture');
        $debugging = (bool)$input->getOption('debugging');
        $styleguide = (bool)$input->getOption('styleguide');
        $predictions = (bool)$input->getOption('predictions');
        if (count(array_filter([$openings, $diagrams, $practice, $hosting, $architecture, $debugging, $predictions, $styleguide, $feature !== ''])) > 1) {
            $io->error('Select one resource at a time.');
            return Command::INVALID;
        }
        if ($openings) {
            return $this->openings($dryRun, $output);
        }
        if ($diagrams) {
            return $this->diagramCards($dryRun, $output);
        }
        $resource = $practice || $hosting || $debugging || $predictions || $styleguide;
        [$section, $slug] = match (true) {
            $feature !== '' => [DeveloperToolsPayload::feature($feature), DeveloperToolsPayload::featureSlug($feature)],
            $architecture => [DeveloperToolsPayload::architecture(), DeveloperToolsPayload::ARCHITECTURE_SLUG],
            $styleguide => [DeveloperToolsPayload::styleguide(), DeveloperToolsPayload::STYLEGUIDE_SLUG],
            $predictions => [DeveloperToolsPayload::predictions(), DeveloperToolsPayload::PREDICTIONS_SLUG],
            $debugging => [DeveloperToolsPayload::debugging(), DeveloperToolsPayload::DEBUGGING_SLUG],
            $practice => [DeveloperToolsPayload::practice(), '/resources'],
            $hosting => [DeveloperToolsPayload::hosting(), DeveloperToolsPayload::HOSTING_SLUG],
            default => [DeveloperToolsPayload::fromDirectory(), DeveloperToolsPayload::SECTION_SLUG],
        };
        $problems = $section->problems(
            GeneralUtility::getFileAbsFileName(DeveloperToolsPayload::IMAGE_DIRECTORY),
            $slug,
        );
        if ($problems !== []) {
            $io->error(array_merge(['The Developer tools source is inconsistent:'], $problems));
            return Command::FAILURE;
        }
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $anchor = match (true) {
            $feature !== '' => dirname($slug),
            $architecture || $styleguide => '/desiderio',
            $resource => '/resources',
            default => DeveloperToolsPayload::AFTER_SLUG,
        };
        $resolve = function (string $slug) use ($root): int {
            $parent = $root;
            $path = '';
            foreach (explode('/', trim($slug, '/')) as $part) {
                $path .= '/' . $part;
                $parent = $this->pageUid($path, $parent) ?? throw new \RuntimeException('Missing page ' . $path);
            }
            return $parent;
        };
        $after = $resolve($anchor);

        if ($debugging && ($folder = $this->pageUid('/element-library', $root)) !== null) {
            $example = json_decode((string)file_get_contents(dirname(__DIR__, 2) . '/ContentBlocks/ContentElements/x-post/library.json'), true, 16, JSON_THROW_ON_ERROR);
            $this->apply(['version' => 1, 'site' => 'desiderio', 'language' => 0, 'records' => [[
                'table' => 'tt_content', 'action' => 'create', 'key' => 'library_xpost', 'pid' => $folder,
                'match' => ['pid' => $folder, 'CType' => 'sitepackage_xpost', 'sys_language_uid' => 0],
                'set' => ['CType' => 'sitepackage_xpost', 'sys_language_uid' => 0] + $example,
            ]]], $dryRun, $output, false);
        }
        $payload = $section->payload($resource || $architecture || $feature !== '' ? $after : $root, $resolve);
        $publish = fn(): array => $this->apply($payload, $dryRun, $output, true);
        $first = $section->pages()[0] ?? [];
        $keys = isset($first['example'])
            ? $this->examples->publishOverview($after, $first, $dryRun, $output, $publish)
            : $publish();
        if ($dryRun) {
            $stale = $this->staleElements($section, $this->existingPages($section));
            $this->listStale($io, $stale, 'would be deleted');
            $io->note('Dry run: collections and order are checked after a real run only.');
            return Command::SUCCESS;
        }
        if ($practice) {
            $keys[DeveloperToolsPayload::pageKey('resources')] = $after;
        }
        $this->apply($section->linkPayload($keys), false, $output, false);
        if (in_array($feature, ['blog', 'news', 'solr'], true)) {
            $this->examples->linkFromHero($after, (int)$keys[DeveloperToolsPayload::pageKey($first['key'])], $feature);
        }
        if ($feature === 'jobs') {
            $this->syncApplicationForms((int)$keys[DeveloperToolsPayload::elementKey('jobsapply', 'form')]);
        }
        $pages = [];
        foreach ($section->pages() as $page) {
            $pages[(string)$page['key']] = (int)$keys[DeveloperToolsPayload::pageKey((string)$page['key'])];
        }
        $stale = $this->staleElements($section, $pages);
        $this->listStale($io, $stale, 'deleted');
        $this->deleteElements($stale);
        $moves = $this->orderContent($section, $pages);
        if ($architecture) {
            $technical = $this->pageUid('/technical-features', $after);
            $siblings = $this->childPages($after);
            $position = array_search($technical, $siblings, true);
            if ($position !== false && ($siblings[$position + 1] ?? null) !== $pages['architecture']) {
                $this->move('pages', $pages['architecture'], -$siblings[$position]);
                $moves++;
            }
        } elseif (!$resource || $practice) {
            $moves += $this->orderPages($section, $pages, $after, $root);
        }
        $io->writeln(sprintf('Order: %d move(s).', $moves));
        $io->success(sprintf('Developer tools pages: %s', implode(',', $pages)));

        return Command::SUCCESS;
    }

    // Existing translated plugins keep independent FlexForms. Updating just
    // the default language would silently discard applications on those pages.
    private function syncApplicationForms(int $source): void
    {
        $table = $this->pool->getConnectionForTable('tt_content');
        $xml = $table->select(['pi_flexform'], 'tt_content', ['uid' => $source])->fetchOne();
        if (!is_string($xml) || $xml === '') {
            throw new \RuntimeException('Missing application form settings.');
        }
        $messages = [
            1 => ['Ihre Bewerbung bei webconsulting ist eingegangen', 'Vielen Dank. Wir haben Ihre Bewerbung im TYPO3 Lab von webconsulting erhalten. Die Stellen sind erfunden. Bei Fragen schreiben Sie an jobs@webconsulting.at.'],
            2 => ['webconsulting 已收到您的申请', '感谢您在 webconsulting TYPO3 Lab 提交申请。职位仅为示例。如有疑问，请联系 jobs@webconsulting.at。'],
            3 => ['A webconsulting megkapta a jelentkezését', 'Köszönjük a jelentkezését a webconsulting TYPO3 Lab oldalán. Az állások kitaláltak. Kérdéseivel forduljon a jobs@webconsulting.at címhez.'],
        ];
        $rows = $table->select(['uid', 'sys_language_uid', 'pi_flexform'], 'tt_content', [
            'l18n_parent' => $source, 'CType' => 'jobapplications_applicationform', 'deleted' => 0, 't3ver_wsid' => 0,
        ])->fetchAllAssociative();
        $data = [];
        foreach ($rows as $row) {
            $message = $messages[(int)$row['sys_language_uid']] ?? null;
            $form = GeneralUtility::xml2array($xml);
            if (!is_array($form)) {
                throw new \RuntimeException('Invalid application form settings.');
            }
            if ($message !== null) {
                $form['data']['singleView']['lDEF']['settings.sendEmailToApplicantSubject']['vDEF'] = $message[0];
                $form['data']['singleView']['lDEF']['settings.sendEmailToApplicantText']['vDEF'] = '<p>' . $message[1] . '</p>';
            }
            if (GeneralUtility::xml2array((string)$row['pi_flexform']) != $form) {
                $data[(int)$row['uid']] = ['pi_flexform' => $form];
            }
        }
        if ($data !== []) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start(['tt_content' => $data], []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                throw new \RuntimeException(implode('; ', $handler->errorLog));
            }
        }
    }

    /** Reuse the existing intro in place, preserving translations and inbound anchors. */
    private function openings(bool $dryRun, OutputInterface $output): int
    {
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $db = $this->pool->getConnectionForTable('tt_content');
        $definitions = DeveloperToolsPayload::openings()->pages();
        $where = ['sys_language_uid' => 0, 'colPos' => 0, 'hidden' => 0, 'deleted' => 0, 't3ver_wsid' => 0];
        $records = [];
        foreach ($definitions as $page) {
            $parent = $this->pageUid($page['section'], $root);
            $pid = $parent ? $this->pageUid($page['slug'], $parent) : null;
            if (!$pid) {
                throw new \RuntimeException('Expected one page at ' . $page['slug']);
            }
            $first = $db->select(['uid', 'CType', 'header', 'rowDescription'], 'tt_content', ['pid' => $pid] + $where, [], ['sorting' => 'ASC'], 1)->fetchAssociative();
            $record = (new DeveloperToolsPayload([$page]))->additionalContent([$page['key'] => $pid])['records'][0];
            $same = $first && $first['rowDescription'] === $record['set']['rowDescription'];
            if (!$first || (!$same && ($first['CType'] !== $page['first'] || $first['header'] !== $page['original']))) {
                throw new \RuntimeException('Unexpected opening at ' . $page['slug']);
            }
            if ($same || empty($page['insert'])) {
                $record['action'] = 'update';
                $record['uid'] = (int)$first['uid'];
                $record['expect'] = ['CType' => $first['CType'], 'header' => $first['header']];
            }
            foreach (['primary_button_link', 'secondary_button_link'] as $field) {
                $link = $record['set'][$field] ?? '';
                if (str_starts_with($link, '/')) {
                    $parts = explode('|', $link);
                    $target = $root;
                    foreach ($parts as $slug) {
                        $target = $this->pageUid($slug, $target) ?? throw new \RuntimeException('Missing page ' . $slug);
                    }
                    $record['set'][$field] = 't3://page?uid=' . $target;
                }
            }
            $records[] = $record;
            // The German Powermail samples are excluded from content:translate.
            // Update only their overview hero, leaving the form seeders in charge below it.
            if ($page['key'] === 'forms') {
                $de = $db->select(['uid'], 'tt_content', ['pid' => $pid, 'l18n_parent' => $first['uid'], 'sys_language_uid' => 1] + $where)->fetchOne();
                if (!$de) {
                    throw new \RuntimeException('Expected a German Powermail introduction.');
                }
                $translated = $record;
                unset($translated['expect'], $translated['key']);
                $translated['uid'] = (int)$de;
                $translated['set']['sys_language_uid'] = 1;
                $block = $page['blocks'][0];
                foreach (['header' => 'header', 'badge_text' => 'eyebrow', 'subheadline' => 'text', 'primary_button_text' => 'link_text', 'secondary_button_text' => 'link2_text'] as $name => $source) {
                    $translated['set'][$name] = $block[$source]['de'];
                }
                $records[] = $translated;
            }
            $records[] = ['table' => 'pages', 'uid' => $pid, 'set' => ['tx_desiderio_h1_sronly' => 1]];
        }
        $this->apply(['version' => 1, 'site' => 'desiderio', 'language' => 0, 'records' => $records], $dryRun, $output, false);

        return Command::SUCCESS;
    }

    private function diagramCards(bool $dryRun, OutputInterface $output): int
    {
        $source = dirname(__DIR__, 2) . '/Resources/Private/Data/Content/diagram-cards.json';
        $definitions = json_decode((string)file_get_contents($source), true, 32, JSON_THROW_ON_ERROR);
        $section = new DeveloperToolsPayload($definitions);
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $parent = $this->pageUid('/ai', $root) ?? throw new \RuntimeException('Missing AI overview.');
        $db = $this->pool->getConnectionForTable('tt_content');
        $pages = $anchors = $updates = [];
        $where = ['sys_language_uid' => 0, 'colPos' => 0, 'deleted' => 0, 't3ver_wsid' => 0];
        foreach ($definitions as $page) {
            $pid = $this->pageUid($page['slug'], $parent) ?? throw new \RuntimeException('Missing ' . $page['slug']);
            $rows = $db->select(['uid'], 'tt_content', ['pid' => $pid] + $where + $page['match'])->fetchFirstColumn();
            if (count($rows) !== 1) {
                throw new \RuntimeException('Expected one diagram on ' . $page['slug']);
            }
            $pages[$page['key']] = $pid;
            $anchors[$page['key']] = (int)$rows[0];
            if (isset($page['intro'])) {
                $updates[] = ['table' => 'tt_content', 'action' => 'update', 'uid' => (int)$rows[0], 'set' => ['content' => $page['intro']]];
            }
        }
        $payload = $section->additionalContent($pages);
        $payload['records'] = array_merge($payload['records'], $updates);
        $keys = $this->apply($payload, $dryRun, $output, true);
        if (!$dryRun) {
            $this->apply($section->linkPayload($keys), false, $output, false);
            foreach ($pages as $key => $pid) {
                $card = (int)$keys[DeveloperToolsPayload::elementKey($key, 'summary-cards')];
                $order = $db->select(['uid'], 'tt_content', ['pid' => $pid] + $where, [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchFirstColumn();
                $at = array_search($anchors[$key], array_map('intval', $order), true);
                if ($at !== false && (int)($order[$at + 1] ?? 0) !== $card) {
                    $this->move('tt_content', $card, -$anchors[$key]);
                }
            }
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, int|string> created or matched key => uid
     */
    private function apply(array $payload, bool $dryRun, OutputInterface $output, bool $withKeys): array
    {
        $apply = $this->getApplication()?->find('sitepackage:content:apply');
        if ($apply === null) {
            throw new \RuntimeException('sitepackage:content:apply is unavailable.');
        }
        $file = tempnam(Environment::getVarPath(), 'devtools-content-');
        if ($file === false) {
            throw new \RuntimeException('Cannot prepare the Developer tools payload.');
        }
        $keysFile = $file . '.keys';
        try {
            file_put_contents($file, json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $arguments = ['payload' => $file, '--dry-run' => $dryRun, '--allow-production' => Environment::getContext()->isProduction()];
            if ($withKeys && !$dryRun) {
                $arguments['--keys-file'] = $keysFile;
            }
            if ($apply->run(new ArrayInput($arguments), $output) !== Command::SUCCESS) {
                throw new \RuntimeException('sitepackage:content:apply failed for the Developer tools payload.');
            }
            if (!$withKeys || $dryRun) {
                return [];
            }
            $keys = json_decode((string)file_get_contents($keysFile), true, 512, JSON_THROW_ON_ERROR);
            return is_array($keys) ? $keys : [];
        } finally {
            @unlink($file);
            if (is_file($keysFile)) {
                @unlink($keysFile);
            }
        }
    }

    /** @param array<string, int> $pages */
    private function orderContent(DeveloperToolsPayload $section, array $pages): int
    {
        $moves = 0;
        foreach ($section->contentOrder() as $pageKey => $markers) {
            $page = $pages[$pageKey];
            $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid', 'rowDescription', 'CType'], 'tt_content', [
                'pid' => $page, 'colPos' => 0, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
            ], [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchAllAssociative();
            $byMarker = [];
            foreach ($rows as $row) {
                $byMarker[(string)$row['rowDescription']] ??= (int)$row['uid'];
            }
            $wanted = [];
            foreach ($markers as $marker) {
                if (!isset($byMarker[$marker])) {
                    throw new \RuntimeException(sprintf('Element %s is missing after content:apply.', $marker));
                }
                $wanted[] = $byMarker[$marker];
            }
            // Films and their transcripts are managed separately, directly after the hero.
            $films = [];
            foreach ($rows as $row) {
                if (str_starts_with((string)$row['rowDescription'], 'Seeded by sitepackage:films:seed (')) {
                    $films[] = (int)$row['uid'];
                }
            }
            if ($pageKey === 'resources') {
                // Leave the existing hero and overview film ahead of our links.
                foreach ($rows as $row) {
                    if (str_starts_with((string)$row['CType'], 'desiderio_hero')) {
                        array_unshift($wanted, (int)$row['uid']);
                        break;
                    }
                }
            }
            array_splice($wanted, 1, 0, $films);
            $current = array_map(static fn (array $row): int => (int)$row['uid'], $rows);
            foreach (TalkOrdering::moves($current, $wanted) as $move) {
                $this->move('tt_content', $move['uid'], $move['after'] === null ? $page : -$move['after']);
                $moves++;
            }
        }

        return $moves;
    }

    /** @param array<string, int> $pages */
    private function orderPages(DeveloperToolsPayload $section, array $pages, int $after, int $root): int
    {
        $moves = 0;
        if (isset($pages['overview'])) {
            $siblings = $this->childPages($root);
            $overview = $pages['overview'];
            $position = array_search($after, $siblings, true);
            if ($position === false || ($siblings[$position + 1] ?? null) !== $overview) {
                $this->move('pages', $overview, -$after);
                $moves++;
            }
        }
        foreach ($section->pageOrder() as $parentKey => $children) {
            if ($parentKey === 'root') {
                continue;
            }
            $parent = $pages[$parentKey];
            $wanted = array_map(static fn (string $key): int => $pages[$key], $children);
            foreach (TalkOrdering::moves($this->childPages($parent), $wanted) as $move) {
                $this->move('pages', $move['uid'], $move['after'] === null ? $parent : -$move['after']);
                $moves++;
            }
        }

        return $moves;
    }

    /**
     * Elements this seeder created whose block left the YAML, per page.
     *
     * @param array<string, int> $pages page key => uid
     * @return array<int, string> uid => marker
     */
    private function staleElements(DeveloperToolsPayload $section, array $pages): array
    {
        $stale = [];
        foreach ($pages as $key => $uid) {
            $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid', 'rowDescription'], 'tt_content', [
                'pid' => $uid, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
            ])->fetchAllAssociative();
            $markers = array_column($rows, 'rowDescription', 'uid');
            foreach ($section->staleElements($key, $rows) as $staleUid) {
                $stale[$staleUid] = (string)$markers[$staleUid];
            }
        }

        return $stale;
    }

    /** @param array<int, string> $stale */
    private function listStale(SymfonyStyle $io, array $stale, string $what): void
    {
        if ($stale === []) {
            return;
        }
        $io->writeln(sprintf('Blocks that left the YAML, %s:', $what));
        foreach ($stale as $uid => $marker) {
            $io->writeln(sprintf('  tt_content:%d %s', $uid, $marker));
        }
    }

    /**
     * Deletes through DataHandler: history, reference index and the element's
     * translations and collection items go with it.
     *
     * @param array<int, string> $stale
     */
    private function deleteElements(array $stale): void
    {
        if ($stale === []) {
            return;
        }
        $commands = [];
        foreach (array_keys($stale) as $uid) {
            $commands['tt_content'][$uid]['delete'] = 1;
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([], $commands);
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('DataHandler could not delete stale elements: ' . implode('; ', $handler->errorLog));
        }
    }

    /**
     * The section's pages that exist already, found by their slugs (for the
     * dry run, before content:apply reported their uids).
     *
     * @return array<string, int> page key => uid
     */
    private function existingPages(DeveloperToolsPayload $section): array
    {
        $pages = [];
        foreach ($section->pages() as $page) {
            $uids = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
                'slug' => (string)$page['slug'], 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
            ])->fetchFirstColumn();
            if (count($uids) === 1) {
                $pages[(string)$page['key']] = (int)$uids[0];
            }
        }

        return $pages;
    }

    /** @return list<int> */
    private function childPages(int $parent): array
    {
        $uids = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'pid' => $parent, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
        ], [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchFirstColumn();

        return array_map('intval', $uids);
    }

    private function pageUid(string $slug, int $root): ?int
    {
        $uids = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'pid' => $root, 'slug' => $slug, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
        ])->fetchFirstColumn();

        return count($uids) === 1 ? (int)$uids[0] : null;
    }

    private function move(string $table, int $uid, int $target): void
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([], [$table => [$uid => ['move' => $target]]]);
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(sprintf('DataHandler could not move %s:%d: %s', $table, $uid, implode('; ', $handler->errorLog)));
        }
    }
}
