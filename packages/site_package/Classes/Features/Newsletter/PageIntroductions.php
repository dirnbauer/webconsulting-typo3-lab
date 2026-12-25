<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Puts an introduction at the top of the newsletter pages, as on every page of
 * the lab that shows an extension.
 *
 * webcon_newsletter starts its pages with a notice that says in one sentence
 * what happened. The introduction says it in full, so it takes the place of the
 * notice. The element is written in English; sitepackage:content:translate
 * translates it.
 */
final readonly class PageIntroductions
{
    public const string MARKER = 'newsletter:introduction';
    private const string FILE = 'EXT:site_package/Resources/Private/Data/Newsletter/introductions.yaml';

    public function __construct(private ConnectionPool $pool) {}

    /** @return array<string, string> slug => text */
    public static function texts(?string $file = null): array
    {
        $texts = [];
        foreach ((array)Yaml::parseFile($file ?? GeneralUtility::getFileAbsFileName(self::FILE)) as $slug => $text) {
            $texts[(string)$slug] = is_string($text) ? $text : '';
        }

        return $texts;
    }

    /** Writes what is missing or differs. @return int number of pages that changed */
    public function write(): int
    {
        $changed = 0;
        foreach (self::texts() as $slug => $text) {
            $uid = PinnedPageUids::PAGES[$slug] ?? 0;
            $title = $this->value('pages', 'title', ['uid' => $uid]);
            if ($title === null) {
                continue;
            }
            $changed += $this->writePage($uid, $title, $text) ? 1 : 0;
        }

        return $changed;
    }

    private function writePage(int $page, string $title, string $text): bool
    {
        $fields = ['CType' => 'desiderio_headerpage', 'header' => $title, 'subheadline' => $text, 'variant' => 'left'];
        $introduction = (int)$this->value('tt_content', 'uid', ['pid' => $page, 'rowDescription' => self::MARKER]);
        $notice = (int)$this->value('tt_content', 'uid', ['pid' => $page, 'CType' => 'desiderio_alert']);
        $data = [];
        if ($introduction === 0) {
            $data['NEWintroduction'] = ['pid' => $page, 'colPos' => 0, 'sys_language_uid' => 0, 'rowDescription' => self::MARKER, ...$fields];
        } elseif ($this->value('tt_content', 'subheadline', ['uid' => $introduction]) !== $text || $this->value('tt_content', 'header', ['uid' => $introduction]) !== $title) {
            $data[$introduction] = $fields;
        }
        if ($data === [] && $notice === 0) {
            return false;
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data === [] ? [] : ['tt_content' => $data], $notice === 0 ? [] : ['tt_content' => [$notice => ['delete' => 1]]]);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog), 1797750005);
        }

        return true;
    }

    /** @param array<string, int|string> $where a record of the default language */
    private function value(string $table, string $field, array $where): ?string
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->select($field)->from($table)->where($query->expr()->eq('sys_language_uid', 0))->orderBy('uid')->setMaxResults(1);
        foreach ($where as $column => $value) {
            $query->andWhere($query->expr()->eq($column, $query->createNamedParameter($value)));
        }
        $value = $query->executeQuery()->fetchOne();

        return is_scalar($value) && $value !== false ? (string)$value : null;
    }
}
