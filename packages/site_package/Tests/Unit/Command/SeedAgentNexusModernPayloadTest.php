<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class SeedAgentNexusModernPayloadTest extends TestCase
{
    private const string PACKAGE = __DIR__ . '/../../../';

    /** @return list<array<string, mixed>> */
    private function elements(): array
    {
        $payload = Yaml::parseFile(self::PACKAGE . 'Resources/Private/Data/Content/agent-nexus/pages.yaml');
        self::assertIsArray($payload);
        self::assertIsArray($payload['pages']);
        $elements = [];
        foreach ($payload['pages'] as $page) {
            self::assertIsArray($page);
            foreach ($page as $element) {
                self::assertIsArray($element);
                /** @var array<string, mixed> $element */
                $elements[] = $element;
            }
        }

        return $elements;
    }

    public function testMarkersAreUniqueAndLinksToThemResolve(): void
    {
        $elements = $this->elements();
        $markers = array_column($elements, 'marker');
        self::assertCount(count($elements), array_unique($markers));
        preg_match_all('/\{element:(agent-nexus:[^}]+)\}/', json_encode($elements, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), $links);
        self::assertNotSame([], $links[1]);
        self::assertSame([], array_diff($links[1], $markers));
    }

    public function testEveryAnimationHasItsThreeFiles(): void
    {
        $names = array_filter(array_unique(array_column($this->elements(), 'nexus_animation')));
        self::assertEqualsCanonicalizing(['hub', 'a2ui', 'agui', 'a2a', 'ucp', 'ap2', 'poppy'], $names);
        foreach ($names as $name) {
            self::assertIsString($name);
            $file = $name === 'hub' ? 'agent-nexus-hub' : 'protocol-' . $name;
            foreach (['mp4', 'webm', 'webp'] as $type) {
                self::assertFileExists(self::PACKAGE . 'Resources/Public/Media/AgentNexus/' . $file . '.' . $type);
            }
        }
    }

    /** seed-poppy matches by type and heading: its own copies would duplicate the adopted elements. */
    public function testThePoppyPayloadLeavesTheIntroductionsAlone(): void
    {
        $payload = json_decode((string)file_get_contents(self::PACKAGE . 'Resources/Private/Data/Content/poppy/poppy.payload.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertIsArray($payload['records']);
        $keys = array_column($payload['records'], 'key');
        self::assertSame([], array_intersect($keys, ['NEW_nexus_intro', 'NEW_nexus_roles', 'NEW_nexus_playground_intro', 'NEW_nexus_playground_poppy', 'NEW_nexus_docs_intro']));
    }
}
