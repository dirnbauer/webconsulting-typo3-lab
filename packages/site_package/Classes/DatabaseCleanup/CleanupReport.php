<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Writes every section both to the console and to a Markdown document, so the
 * report file says exactly what the run printed.
 */
final class CleanupReport
{
    /** @var list<string> */
    private array $markdown = [];

    public function __construct(private readonly SymfonyStyle $io) {}

    public function title(string $title): void
    {
        $this->io->title($title);
        $this->markdown[] = '# ' . $title;
        $this->markdown[] = '';
    }

    public function section(string $title): void
    {
        $this->io->section($title);
        $this->markdown[] = '## ' . $title;
        $this->markdown[] = '';
    }

    public function subsection(string $title): void
    {
        $this->io->writeln('<comment>' . $title . '</comment>');
        $this->markdown[] = '### ' . $title;
        $this->markdown[] = '';
    }

    public function text(string $text): void
    {
        $this->io->writeln($text);
        $this->markdown[] = $text;
        $this->markdown[] = '';
    }

    public function warning(string $text): void
    {
        $this->io->warning($text);
        $this->markdown[] = '> **Warning:** ' . $text;
        $this->markdown[] = '';
    }

    public function error(string $text): void
    {
        $this->io->error($text);
        $this->markdown[] = '> **Error:** ' . $text;
        $this->markdown[] = '';
    }

    /**
     * @param list<string> $items
     */
    public function listing(array $items, int $consoleLimit = 60): void
    {
        if ($items === []) {
            return;
        }
        $shown = array_slice($items, 0, $consoleLimit);
        $this->io->listing($shown);
        if (count($items) > $consoleLimit) {
            $this->io->writeln(sprintf('  … and %d more (all of them in the report file)', count($items) - $consoleLimit));
        }
        foreach ($items as $item) {
            $this->markdown[] = '- ' . $item;
        }
        $this->markdown[] = '';
    }

    /**
     * @param list<string> $headers
     * @param list<list<string|int>> $rows
     * @param list<string|int>|null $footer
     */
    public function table(array $headers, array $rows, ?array $footer = null): void
    {
        if ($rows === []) {
            return;
        }
        $consoleRows = $rows;
        if ($footer !== null) {
            $consoleRows[] = new TableSeparator();
            $consoleRows[] = $footer;
        }
        $this->io->table($headers, $consoleRows);
        $this->markdown[] = '| ' . implode(' | ', $headers) . ' |';
        $this->markdown[] = '|' . implode('|', array_map(static fn(int $i): string => $i === 0 ? '---' : '---:', array_keys($headers))) . '|';
        foreach ($footer === null ? $rows : [...$rows, array_map(static fn(string|int $cell): string => '**' . $cell . '**', $footer)] as $row) {
            $this->markdown[] = '| ' . implode(' | ', array_map(static fn(string|int $cell): string => str_replace('|', '\\|', (string)$cell), $row)) . ' |';
        }
        $this->markdown[] = '';
    }

    public function markdown(): string
    {
        return implode("\n", $this->markdown) . "\n";
    }

    public function write(string $path): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Cannot create %s', $directory), 1764849600);
        }
        if (file_put_contents($path, $this->markdown()) === false) {
            throw new \RuntimeException(sprintf('Cannot write %s', $path), 1764849601);
        }
    }
}
