<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Navigation;

use Symfony\Component\Yaml\Yaml;

/**
 * The menu of the Desiderio site as written in
 * Resources/Private/Data/Navigation/desiderio.yaml: which page sits where,
 * under which heading, with which label, and where pages used to be.
 *
 * It holds no page IDs, because they differ between installations.
 *
 * @phpstan-type NavigationPage array{page: string, label?: string, hint?: string, image?: string, creator?: string, contribution?: string}
 * @phpstan-type NavigationGroup array{key: string, label: string, parent?: string, pages: list<NavigationPage>}
 * @phpstan-type NavigationSection array{page: string, label: string, groups?: list<NavigationGroup>, pages?: list<NavigationPage>}
 */
final readonly class NavigationPlan
{
    public const string FILE = __DIR__ . '/../../Resources/Private/Data/Navigation/desiderio.yaml';

    /** @var array<string, string> old path => new path, longest old path first */
    public array $moves;

    /**
     * @param array<string, string> $moves
     * @param array<string, string> $replaced
     * @param list<NavigationSection> $menu
     */
    public function __construct(array $moves, public array $replaced, public array $menu)
    {
        uksort($moves, static fn (string $a, string $b): int => strlen($b) <=> strlen($a) ?: strcmp($a, $b));
        $this->moves = $moves;
    }

    public static function fromFile(string $file = self::FILE): self
    {
        /** @var array{moves: array<string, string>, replaced: array<string, string>, menu: list<NavigationSection>} $data */
        $data = Yaml::parseFile($file);

        return new self($data['moves'], $data['replaced'], $data['menu']);
    }

    /**
     * The current path of a page that may still have its old one. Overview
     * pages that another page replaces keep their path; only a redirect
     * points away from it.
     */
    public function path(string $slug): string
    {
        if (isset($this->replaced[$slug])) {
            return $slug;
        }

        return $this->target($slug);
    }

    /** Where a link to an old path has to go, replaced pages included. */
    public function target(string $slug): string
    {
        foreach ($this->moves as $old => $new) {
            if ($slug === $old || str_starts_with($slug, $old . '/')) {
                return $new . substr($slug, strlen($old));
            }
        }

        return $slug;
    }

    /**
     * Old site paths inside a link, a redirect target or a rich text. The
     * language prefix, the rest of the path, query and anchor stay.
     */
    public function rewrite(string $text): string
    {
        $paths = implode('|', array_map(static fn (string $path): string => preg_quote(substr($path, 1), '~'), array_keys($this->moves)));

        return preg_replace_callback(
            '~(?<=^|["\'\s(])((?:https?://[^/"\'\s<>]+)?/(?:de/|zh/|hu/|\$1)?)(' . $paths . ')(?=[/"\'\s?#)$]|$)([^"\'\s?#)<>]*)~',
            fn (array $match): string => $match[1] . substr($this->target('/' . $match[2] . rtrim($match[3], '/')), 1) . (str_ends_with($match[3], '/') ? '/' : ''),
            $text,
        ) ?? $text;
    }

    /** The path that identifies the menu separator page of a group. */
    public static function separatorPath(string $section, string $group): string
    {
        return $section . '/menu-' . $group;
    }

    /**
     * Child order per parent. A separator page starts each group.
     *
     * @return array<string, list<array{path: string, separator: bool, label?: string, hint?: string}>>
     */
    public function order(): array
    {
        $order = ['/' => []];
        foreach ($this->menu as $section) {
            $order['/'][] = ['path' => $section['page'], 'separator' => false, 'label' => $section['label']];
            foreach ($section['groups'] ?? [] as $group) {
                // A group can come from an overview's children without moving them out of its breadcrumb.
                $parent = $group['parent'] ?? $section['page'];
                $order[$parent][] = ['path' => self::separatorPath($parent, $group['key']), 'separator' => true, 'label' => $group['label']];
                foreach ($group['pages'] as $page) {
                    $order[$parent][] = self::entry($page);
                }
            }
            foreach ($section['pages'] ?? [] as $page) {
                $order[$section['page']][] = self::entry($page);
            }
        }

        return $order;
    }

    /**
     * Every page with a screenshot, by section and group.
     *
     * @return list<array{section: string, key: string, label: string, features: list<array{page: string, image: string, creator: string, contribution: ?string}>}>
     */
    public function features(): array
    {
        $groups = [];
        foreach ($this->menu as $section) {
            foreach ($section['groups'] ?? [] as $group) {
                $features = [];
                foreach ($group['pages'] as $page) {
                    if (isset($page['image'])) {
                        $features[] = [
                            'page' => $page['page'],
                            'image' => $page['image'],
                            'creator' => $page['creator'] ?? '',
                            'contribution' => $page['contribution'] ?? null,
                        ];
                    }
                }
                if ($features !== []) {
                    $groups[] = ['section' => $section['page'], 'key' => $group['key'], 'label' => $group['label'], 'features' => $features];
                }
            }
        }

        return $groups;
    }

    /**
     * @param NavigationPage $page
     * @return array{path: string, separator: bool, label?: string, hint?: string}
     */
    private static function entry(array $page): array
    {
        return ['path' => $page['page'], 'separator' => false] + array_intersect_key($page, ['label' => 1, 'hint' => 1]);
    }
}
