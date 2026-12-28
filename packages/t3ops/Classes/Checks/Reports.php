<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Symfony\Contracts\Service\ServiceProviderInterface;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Install\Report\{InstallStatusReport, SecurityStatusReport};
use Webconsulting\T3ops\Check\{Area, AsCheck, NextStep, Result, State};

final readonly class Reports
{
    public function __construct(private ServiceProviderInterface $providers, private LanguageServiceFactory $languages) {}

    public function definitions(): iterable
    {
        foreach ($this->providers->getProvidedServices() as $service => $class) {
            // The first asks get.typo3.org for new releases. The second writes public files and needs a browser. Both have a check of their own here.
            if (in_array($class, [InstallStatusReport::class, SecurityStatusReport::class], true)) {
                continue;
            }
            $key = strtolower(str_replace('\\', '.', $class === '?' ? $service : $class));
            if (strlen($key) > 176) {
                $key = substr($key, 0, 159) . '.' . substr(hash('sha256', $key), 0, 16);
            }
            $id = 'site.reports.' . $key;
            yield $id => [new AsCheck($id, Area::Operation, 3600), fn() => $this->evaluate($service)];
        }
    }

    private function evaluate(string $service): Result
    {
        $GLOBALS['LANG'] ??= $this->languages->create('en');
        $statuses = $this->providers->get($service)->getStatus();
        $warnings = $errors = 0;
        array_walk_recursive($statuses, static function ($status) use (&$warnings, &$errors): void {
            $severity = $status->getSeverity()->value;
            $warnings += (int)($severity === 1);
            $errors += (int)($severity >= 2);
        });
        $state = $errors ? State::Fail : ($warnings ? State::Warn : State::Ok);
        return new Result($state, 'report', [$warnings, $errors], compact('warnings', 'errors'),
            $state === State::Ok ? null : new NextStep('reports', 'system_reports_status'));
    }
}
