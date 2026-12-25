<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class SkillFilmCountTest extends TestCase
{
    public function testFilmsAndCaptionsUseThePublishedSkillCount(): void
    {
        $root = dirname(__DIR__, 2);
        $private = $root . '/packages/site_package/Resources/Private';
        $catalogue = Yaml::parseFile($root . '/vendor/webconsulting/skillflow/Resources/Private/Catalog/typo3-skills.yaml');
        $count = count($catalogue['skills']);
        $canon = Yaml::parseFile($private . '/Data/Content/canon.yaml');
        self::assertSame($count, $canon['facts']['typo3_skills']['skills']['value']);

        // The AI film also mentions a tool count. Only match the number next to the skill wording.
        foreach (['ai' => 'agentic skills', 'agentic-skills' => 'open-source skills'] as $id => $words) {
            $folder = $private . '/Fixtures/Films/' . $id;
            $film = json_decode((string)file_get_contents($folder . '/film.json'), true, flags: JSON_THROW_ON_ERROR);
            self::assertStringContainsString($count . ' ' . $words, implode(' ', array_column($film['transcript'], 'text')), $id);
            foreach (['en', 'de', 'hu', 'zh'] as $language) {
                $track = $film['captionTracks'][$language];
                $text = (string)file_get_contents($folder . '/' . $track);
                self::assertMatchesRegularExpression(
                    '/(?<!\d)' . $count . '\s+(?:(?:open-source|agentic|freie|nyílt forráskódú)\s+)?(?:skills?\b|项(?:开源)?技能)/iu',
                    $text,
                    $track,
                );
            }
        }
    }
}
