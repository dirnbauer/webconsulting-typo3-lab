<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use Netresearch\NrVault\Configuration\ExtensionConfigurationInterface;
use Netresearch\NrVault\Security\TechnicalActorContextInterface;
use Netresearch\NrVault\Service\VaultServiceInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'sitepackage:jobs:smtp', description: 'Provision the job form SMTP account from a mailbox and a password on stdin')]
final class ConfigureSmtpCommand extends Command
{
    public function __construct(
        private readonly VaultServiceInterface $vault,
        private readonly ExtensionConfigurationInterface $configuration,
        private readonly TechnicalActorContextInterface $actor,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('mailbox', InputArgument::REQUIRED, 'SMTP username and sender email address');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $uid = $this->configuration->getProvisioningBeUserUid();
        $username = $input->getArgument('mailbox');
        if ($uid <= 0 || !is_string($username) || !filter_var($username, FILTER_VALIDATE_EMAIL) || stream_isatty(STDIN)) {
            $output->writeln('<error>Configure the vault provisioner, specify a mailbox and pipe the password on stdin.</error>');
            return Command::INVALID;
        }
        $password = rtrim((string)stream_get_contents(STDIN), "\r\n");
        if ($password === '' || strpbrk($password, "\r\n") !== false) {
            $output->writeln('<error>Expected a single non-empty password.</error>');
            return Command::INVALID;
        }

        try {
            $this->actor->runAs($uid, function () use ($username, $password): void {
                $account = json_encode(compact('username', 'password'), JSON_THROW_ON_ERROR);
                if ($this->vault->exists(ApplicationMail::SMTP_ACCOUNT)) {
                    $this->vault->rotate(ApplicationMail::SMTP_ACCOUNT, $account, 'Job application SMTP account update');
                    return;
                }
                $this->vault->store(ApplicationMail::SMTP_ACCOUNT, $account, [
                    'description' => 'Job application notifications and receipts',
                    'frontendAccessible' => true,
                ]);
            });
        } catch (\Exception) {
            $output->writeln('<error>Could not provision job application SMTP. Check the vault audit log.</error>');
            return Command::FAILURE;
        }
        $output->writeln('Job application SMTP account stored in the vault.');
        return Command::SUCCESS;
    }
}
