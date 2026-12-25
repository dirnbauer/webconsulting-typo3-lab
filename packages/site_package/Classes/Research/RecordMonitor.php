<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

use TYPO3\CMS\Core\DataHandling\DataHandler;

final readonly class RecordMonitor
{
    public function __construct(private Search $search) {}

    public function processDatamap_afterAllOperations(DataHandler $handler): void
    {
        $this->refresh($handler->datamap);
    }

    public function processCmdmap_afterFinish(DataHandler $handler): void
    {
        $this->refresh($handler->cmdmap);
    }

    /**
     * @param array<string, mixed> $map
     */
    private function refresh(array $map): void
    {
        if (array_intersect([Catalog::ENTRY, Catalog::TOPIC, Catalog::INSTITUTION], array_keys($map))) {
            $this->search->index();
        }
    }
}
