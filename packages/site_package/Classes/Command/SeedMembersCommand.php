<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Crypto\Random;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Features\Members\SampleMembers;

/**
 * The member area of the Desiderio site, after
 * `sitepackage:seed-developer-tools --feature=members` created its pages:
 *
 * - forty sample members in the folder /desiderio/extensions/members/records,
 * - the registration and the profile form, connected to the folder and the
 *   group of the login area (desiderio:login:seed-pages).
 *
 * Pages, folder and group are found by slug and title: their uids differ
 * between installations. Only sample members are ever deleted, and only in
 * that folder. A second run changes nothing.
 */
#[AsCommand(name: 'sitepackage:seed-members', description: 'Create the sample members and connect the member forms of /desiderio/extensions/members.')]
final class SeedMembersCommand extends Command
{
    private const string FOLDER_SLUG = '/desiderio/extensions/members/records';
    private const string USER_FOLDER_SLUG = '/website-users';
    private const string GROUP = 'Members';
    /** Marks the records of this command in fe_users.description. */
    private const string MARKER = 'sitepackage:seed-members';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly Random $random,
        private readonly FlexFormTools $flexForms,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $folder = $this->uid('pages', ['slug' => self::FOLDER_SLUG, 'sys_language_uid' => 0]);
        $terms = $this->uid('pages', ['slug' => '/desiderio/extensions/members/terms', 'sys_language_uid' => 0]);
        $users = $this->uid('pages', ['slug' => self::USER_FOLDER_SLUG, 'sys_language_uid' => 0]);
        $group = $users === null ? null : $this->uid('fe_groups', ['pid' => $users, 'title' => self::GROUP]);
        if ($folder === null || $terms === null) {
            $io->error('Run sitepackage:seed-developer-tools --feature=members first: it creates the pages.');
            return Command::FAILURE;
        }
        if ($users === null || $group === null) {
            $io->error('Run desiderio:login:seed-pages first: it creates the folder "Website users" and the group "Members".');
            return Command::FAILURE;
        }

        $data = $this->members($folder, $group) + $this->forms($users, $group, $terms);
        $commands = $this->obsoleteMembers($folder);
        $count = array_sum(array_map(count(...), $data));
        $deleted = count($commands['fe_users'] ?? []);
        if ($input->getOption('dry-run') === true) {
            $io->success(sprintf('%d records would be written, %d sample members deleted.', $count, $deleted));
            return Command::SUCCESS;
        }
        if ($count + $deleted > 0) {
            Bootstrap::initializeBackendAuthentication();
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start($data, $commands);
            $handler->process_datamap();
            $handler->process_cmdmap();
            if ($handler->errorLog !== []) {
                $io->error($handler->errorLog);
                return Command::FAILURE;
            }
        }
        $io->success(sprintf('%d records written, %d sample members deleted.', $count, $deleted));

        return Command::SUCCESS;
    }

    /**
     * @return array{fe_users?: array<int|string, array<string, int|string>>}
     */
    private function members(int $folder, int $group): array
    {
        $existing = $this->existingMembers($folder);
        $data = [];
        foreach (SampleMembers::rows() as $username => $fields) {
            $row = $existing[$username] ?? null;
            $fields += ['usergroup' => (string)$group, 'description' => self::MARKER, 'disable' => 0];
            if ($row !== null) {
                $changed = array_filter($fields, static fn(int|string $value, string $field): bool => (string)($row[$field] ?? '') !== (string)$value, ARRAY_FILTER_USE_BOTH);
                if ($changed !== []) {
                    $data[(int)$row['uid']] = $changed;
                }
                continue;
            }
            // Nobody logs in as a sample member: the password is random and is
            // neither shown nor stored in readable form.
            $data['NEW' . md5($username)] = $fields + [
                'pid' => $folder,
                'username' => $username,
                'password' => $this->random->generateRandomPassword(['length' => 64, 'upperCaseCharacters' => true, 'lowerCaseCharacters' => true, 'digitCharacters' => true, 'specialCharacters' => true]),
            ];
        }

        return $data === [] ? [] : ['fe_users' => $data];
    }

    /**
     * @return array{fe_users?: array<int, array{delete: 1}>}
     */
    private function obsoleteMembers(int $folder): array
    {
        $commands = [];
        $rows = SampleMembers::rows();
        foreach ($this->existingMembers($folder) as $username => $row) {
            if (!isset($rows[$username]) && $row['description'] === self::MARKER) {
                $commands[(int)$row['uid']] = ['delete' => 1];
            }
        }

        return $commands === [] ? [] : ['fe_users' => $commands];
    }

    /**
     * New members belong to the login area, so they can use its login form.
     *
     * @return array{tt_content?: array<int, array<string, mixed>>}
     */
    private function forms(int $users, int $group, int $terms): array
    {
        $forms = [
            DeveloperToolsPayload::MARKER_PREFIX . 'membersregister:form' => ['new' => [
                'settings.new.fields' => 'username,email,password,firstName,lastName,gender,terms',
                'settings.new.confirmByUser' => '1',
                'settings.new.overrideUserGroup' => (string)$group,
                'settings.misc.termsUrl' => (string)$terms,
            ]],
            DeveloperToolsPayload::MARKER_PREFIX . 'membersprofile:form' => ['edit' => [
                'settings.edit.fields' => 'title,firstName,lastName,gender,company,address,zip,city,country,telephone,www,email,username,password',
                'settings.edit.showDeleteLink' => '1',
            ]],
        ];
        $data = [];
        foreach ($forms as $marker => $sheets) {
            foreach ($this->elements($marker) as $row) {
                $current = $this->flexForms->convertFlexFormContentToArray((string)$row['pi_flexform']);
                $wanted = array_merge(...array_values($sheets));
                if ((string)$row['pages'] === (string)$users && array_intersect_key($this->flatten($current), $wanted) == $wanted) {
                    continue;
                }
                $flexForm = [];
                foreach ($sheets as $sheet => $values) {
                    foreach ($values as $field => $value) {
                        $flexForm['data'][$sheet]['lDEF'][$field]['vDEF'] = $value;
                    }
                }
                $data[(int)$row['uid']] = ['pages' => (string)$users, 'pi_flexform' => $flexForm];
            }
        }

        return $data === [] ? [] : ['tt_content' => $data];
    }

    /**
     * "settings.new.fields" => value, from the nested array TYPO3 returns.
     *
     * @param array<mixed> $values
     * @return array<string, string>
     */
    private function flatten(array $values, string $prefix = ''): array
    {
        $flat = [];
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $flat += $this->flatten($value, $prefix . $key . '.');
            } elseif (is_scalar($value)) {
                $flat[$prefix . $key] = (string)$value;
            }
        }

        return $flat;
    }

    /**
     * The element of a block and its translations.
     *
     * @return list<array<string, mixed>>
     */
    private function elements(string $marker): array
    {
        $query = $this->pool->getQueryBuilderForTable('tt_content');
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $query->select('uid', 'pages', 'pi_flexform')->from('tt_content')
            ->where(
                $query->expr()->eq('rowDescription', $query->createNamedParameter($marker)),
                $query->expr()->eq('t3ver_wsid', 0),
            )
            ->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function existingMembers(int $folder): array
    {
        $query = $this->pool->getQueryBuilderForTable('fe_users');
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $rows = $query->select('*')->from('fe_users')->where($query->expr()->eq('pid', $folder))->executeQuery()->fetchAllAssociative();

        return array_column($rows, null, 'username');
    }

    /**
     * @param non-empty-array<string, int|string> $identity
     */
    private function uid(string $table, array $identity): ?int
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $query->select('uid')->from($table)->orderBy('uid')->setMaxResults(1);
        foreach ($identity as $column => $value) {
            $query->andWhere($query->expr()->eq($column, $query->createNamedParameter($value)));
        }
        $uid = $query->executeQuery()->fetchOne();

        return is_numeric($uid) ? (int)$uid : null;
    }
}
