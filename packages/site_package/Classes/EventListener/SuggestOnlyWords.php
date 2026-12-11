<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use ApacheSolrForTypo3\Solr\Domain\Search\Query\Query;
use ApacheSolrForTypo3\Solr\Event\Search\AfterSuggestQueryHasBeenPreparedEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * The search box suggests words, never code.
 *
 * EXT:solr suggests the terms of the `spell` field that start with what the
 * visitor typed (a facet with `facet.prefix`). `spell` is a copy of `title`,
 * `subTitle` and `content`, and the StandardTokenizer keeps a token whole
 * across a dot or an underscore. The skill records put their whole SKILL.md
 * into `content` (Skillflow's index queue), and pages carry code blocks, so
 * "acces" offered `accessibility.md` (a file the typo3-a11y skill names) and
 * `accessible_alternative_available` (a field of the WCAG skill), "lab"
 * offered `lab.ddev.site`, "typo" offered `typo3_conf_vars`.
 *
 * The content stays searchable; only the suggestions are narrowed: Solr's
 * `facet.matches` keeps the terms that are words, a letter first, then
 * letters and digits, hyphenated parts allowed (`typo3`, `e-mail`,
 * `hozzáférhetőség`, Chinese terms). Terms with a dot, an underscore, a
 * slash or an apostrophe (`skill's`, a duplicate of `skill`) are left out.
 * Solr matches the whole term against the pattern.
 */
#[AsEventListener('site-package/suggest-only-words')]
final readonly class SuggestOnlyWords
{
    public const string WORD_PATTERN = '\p{L}[\p{L}\p{N}]*(?:-[\p{L}\p{N}]+)*';

    public function __invoke(AfterSuggestQueryHasBeenPreparedEvent $event): void
    {
        self::restrict($event->getQuery());
    }

    public static function restrict(Query $query): void
    {
        $query->addParam('facet.matches', self::WORD_PATTERN);
    }
}
