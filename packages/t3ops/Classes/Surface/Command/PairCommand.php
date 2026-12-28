<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Attribute\AsNonSchedulableCommand;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use Webconsulting\T3ops\Links\Provision;
use Webconsulting\T3ops\Pairing;

#[AsCommand('t3ops:pair', 'Configure the public verification key and allowed operations.')]
#[AsNonSchedulableCommand]
final class PairCommand extends Command
{
    public function __construct(private readonly Pairing $pairing, private readonly ExtensionConfiguration $settings, private readonly Provision $accounts)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('site-id', null, InputOption::VALUE_REQUIRED, 'Site identifier')
            ->addOption('key', null, InputOption::VALUE_REQUIRED, 'Ed25519 public key in base64url or hex')
            ->addOption('scopes', null, InputOption::VALUE_REQUIRED, 'Allowed scopes', 'read,metrics,run')
            ->addOption('allow-repair', null, InputOption::VALUE_NONE, 'Grant repair and create a restricted account')
            ->addOption('show', null, InputOption::VALUE_NONE, 'Show effective pairing without key material')
            ->addOption('remove', null, InputOption::VALUE_NONE, 'Remove local pairing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            if ($input->getOption('remove')) {
                $this->settings->set('t3ops', null);
                $this->accounts->disable();
            } elseif (!$input->getOption('show')) {
                $config = $this->pairing->settings((string)$input->getOption('site-id'), (string)$input->getOption('key'), $input->getOption('scopes'));
                if ($input->getOption('allow-repair')) {
                    $config['scopes'] = array_values(array_unique([...$config['scopes'], 'repair']));
                    $config['backendUser'] = $this->accounts->create();
                } elseif (in_array('repair', $config['scopes'], true)) {
                    $output->writeln('Repair requires --allow-repair.');
                    return 3;
                } else {
                    $this->accounts->disable();
                }
                $this->settings->set('t3ops', $config);
            }
            $current = $this->pairing->current();
            $output->writeln(json_encode(['paired' => (bool)$current, 'site' => $current['id'] ?? null,
                'scopes' => $current['scopes'] ?? [], 'instance' => $this->pairing->instance()], JSON_THROW_ON_ERROR));
            return 0;
        } catch (\Throwable $error) {
            $output->writeln('Pairing failed (' . $error::class . ').');
            return 2;
        }
    }
}
