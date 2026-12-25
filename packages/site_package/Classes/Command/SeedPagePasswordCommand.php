<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Features\PagePassword\Demo;

#[AsCommand(name: 'sitepackage:seed-page-password', description: 'Provision the Desiderio Page Password invitation, form and protected studio notes.')]
final class SeedPagePasswordCommand extends Command
{
    private const array LIVE = ['deleted' => 0, 'sys_language_uid' => 0, 't3ver_wsid' => 0];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly PasswordHashFactory $hashes,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Check ownership and report changes without writing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Publish the demo in Production.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }

        $changes = $this->pendingChanges();
        $count = array_sum(array_map(count(...), $changes));
        if ($dryRun || $count === 0) {
            $io->success(sprintf('%d records need changes. Nothing written.', $count));
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        foreach ($changes as $table => $records) {
            foreach ($records as $id => $fields) {
                $this->write($table, $id, $fields);
            }
        }
        $io->success(sprintf('Wrote %d records. Open %s/', $count, Demo::SLUG));
        return Command::SUCCESS;
    }

    /** @return array<string, array<int|string, array<string, int|string>>> */
    private function pendingChanges(): array
    {
        if (!ExtensionManagementUtility::isLoaded('page_password')) {
            throw new \RuntimeException('Install Page Password before creating the protected page.');
        }
        $site = $this->sites->getSiteByIdentifier('desiderio');
        if (($site->getConfiguration()['pagepassword_default_login_page'] ?? '') !== 't3://page?uid=' . Demo::UNLOCK) {
            throw new \RuntimeException('Configure the Desiderio Page Password login page before seeding.');
        }
        $section = $this->record('pages', ['slug' => '/desiderio', 'pid' => $site->getRootPageId()] + self::LIVE)
            ?? throw new \RuntimeException('The Desiderio section is missing.');
        $extensions = $this->record('pages', ['slug' => Demo::PARENT, 'pid' => $section['uid']] + self::LIVE)
            ?? throw new \RuntimeException('The Desiderio Styled extensions page is missing.');
        $parent = $this->record('pages', ['slug' => Demo::OVERVIEW, 'pid' => $extensions['uid']] + self::LIVE)
            ?? throw new \RuntimeException('The Page Password overview is missing.');

        // Check every pinned UID and path before the first write, including hidden and deleted records.
        $changes = [];
        foreach (Demo::pages((int)$parent['uid']) as $uid => $fields) {
            $fields += ['doktype' => 1, 'hidden' => 0, 'tx_desiderio_h1_sronly' => 1, 'rowDescription' => Demo::MARKER];
            $existing = $this->record('pages', ['uid' => $uid], [...array_keys($fields), 'tx_pagepassword_password']);
            $path = $this->record('pages', ['slug' => $fields['slug']] + self::LIVE);
            if ($existing !== null && ($existing['rowDescription'] !== Demo::MARKER || (int)$existing['pid'] !== $fields['pid'])) {
                throw new \RuntimeException(sprintf('Page UID %d does not belong to this demo.', $uid));
            }
            if (($existing['uid'] ?? null) !== ($path['uid'] ?? null)) {
                throw new \RuntimeException(sprintf('Page UID %d or path %s is already in use.', $uid, $fields['slug']));
            }

            if ($uid === Demo::SECRET) {
                // DataHandler hashes the password and dates the change. Re-submitting it would revoke all sessions.
                $hash = (string)($existing['tx_pagepassword_password'] ?? '');
                if ($hash === '' || !$this->hashes->get($hash, 'BE')->checkPassword(Demo::PASSWORD, $hash)) {
                    $fields['tx_pagepassword_password'] = Demo::PASSWORD;
                }
            }
            if (!$existing) {
                $changes['pages']['NEWpage' . $uid] = ['uid' => $uid] + $fields;
            } elseif ($diff = array_diff_assoc($fields, $existing)) {
                $changes['pages'][$uid] = $diff;
            }
        }

        // A positive PID inserts at the start of the column, so insert the guide before the hero.
        foreach (array_reverse(Demo::content(), true) as $key => $fields) {
            $marker = Demo::MARKER . ':' . $key;
            $fields += ['colPos' => 0, 'hidden' => 0, 'rowDescription' => $marker];
            $existing = $this->record('tt_content', ['pid' => $fields['pid'], 'rowDescription' => $marker] + self::LIVE, array_keys($fields));
            if (!$existing) {
                $changes['tt_content']['NEW' . $key] = $fields;
            } elseif ($diff = array_diff_assoc($fields, $existing)) {
                $changes['tt_content'][(int)$existing['uid']] = $diff;
            }
        }

        return $changes;
    }

    /** @param array<string, int|string> $fields */
    private function write(string $table, int|string $id, array $fields): void
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        if (isset($fields['uid'])) {
            $handler->suggestedInsertUids['pages:' . $fields['uid']] = true;
        }
        $handler->start([$table => [$id => $fields]], []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog));
        }
        if (is_string($id)) {
            $created = (int)($handler->substNEWwithIDs[$id] ?? 0);
            if ($created === 0 || (isset($fields['uid']) && $created !== $fields['uid'])) {
                throw new \RuntimeException('Unexpected UID for ' . $id);
            }
        }
    }

    /**
     * @param array<string, int|string> $where
     * @param list<string> $fields
     * @return array<string, mixed>|null
     */
    private function record(string $table, array $where, array $fields = []): ?array
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll();
        $query->select('uid', ...$fields)->from($table);
        foreach ($where as $field => $value) {
            $query->andWhere($query->expr()->eq($field, $query->createNamedParameter($value)));
        }
        $rows = $query->setMaxResults(2)->executeQuery()->fetchAllAssociative();
        if (count($rows) > 1) {
            throw new \RuntimeException(sprintf('Ambiguous match in %s for %s.', $table, implode(', ', $where)));
        }
        return $rows[0] ?? null;
    }
}
