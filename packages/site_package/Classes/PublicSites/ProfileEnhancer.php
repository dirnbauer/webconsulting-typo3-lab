<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\PublicSites;

use TYPO3\CMS\Core\Routing\Enhancer\SimpleEnhancer;
use TYPO3\CMS\Core\Routing\RouteCollection;

/** Limit this route to the directory even if its uid changes on a fresh install. */
final class ProfileEnhancer extends SimpleEnhancer
{
    public function enhanceForMatching(RouteCollection $collection): void
    {
        if ($this->isDirectory($collection)) {
            parent::enhanceForMatching($collection);
        }
    }

    /** @param array<string, mixed> $parameters */
    public function enhanceForGeneration(RouteCollection $collection, array $parameters): void
    {
        if ($this->isDirectory($collection)) {
            parent::enhanceForGeneration($collection, $parameters);
        }
    }

    private function isDirectory(RouteCollection $collection): bool
    {
        return ($collection->get('default')?->getOption('_page')['slug'] ?? '') === Directory::SLUG;
    }
}
