<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\PublicSites;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\PublicSites\Directory;
use Webconsulting\SitePackage\PublicSites\Snapshot;

final class SnapshotTest extends TestCase
{
    public function testTheMergedAddressesAreUniqueAndRetainTheOfficialEvidence(): void
    {
        $totals = Snapshot::totals();
        $ids = $slugs = [];
        $count = $extra = $attributed = 0;
        $university = null;
        foreach (Snapshot::profiles() as $id => $site) {
            self::assertArrayNotHasKey($id, $ids);
            self::assertArrayNotHasKey($site['slug'], $slugs);
            $ids[$id] = $slugs[$site['slug']] = true;
            self::assertNotEmpty($site['title']);
            self::assertMatchesRegularExpression('~^https?://~', $site['url']);
            self::assertNotEmpty($site['evidence']);
            foreach ($site['evidence'] as $entry) {
                ++$count;
                if (in_array($entry['source'], ['Bundeskanzleramt Österreich', 'BMFWF · Universitäten'], true)) {
                    ++$extra;
                }
            }
            if ($site['operator'] !== '') {
                ++$attributed;
                self::assertMatchesRegularExpression('~^https?://~', $site['imprint']);
                self::assertNotEmpty($site['checked']);
            }
            if ($site['url'] === 'https://www.univie.ac.at/') {
                $university = $site;
            }
        }
        self::assertGreaterThanOrEqual($totals['websites'], count($ids));
        self::assertSame($totals['relationships'] + $extra, $count);
        self::assertGreaterThan(0, $extra);
        self::assertGreaterThan(0, $attributed);
        self::assertNotNull($university);
        self::assertSame('Universität Wien', $university['operator']);
        foreach (array_keys(Directory::LANGUAGES) as $language) {
            $profile = Snapshot::localize($university, $language);
            self::assertStringContainsString('univie.ac.at', $profile['summary']);
            self::assertNotEmpty($profile['purpose']);
            self::assertNotEmpty($profile['feature']);
            self::assertStringStartsWith(Directory::base($language) . 'profile/', $profile['detailUrl']);
        }
    }

    public function testSearchTermsAreNormalisedAndHaveNoSolrOperators(): void
    {
        self::assertSame(['oeffentliche', 'strasse', 'graz'], Directory::terms('Öffentliche Straße ** Graz:* Graz'));
        self::assertSame([], Directory::terms('*:* ([])'));
        self::assertSame(['教育'], Directory::terms('教育'));
    }

    public function testContactDetailsAreNotAttributedAsInstitutions(): void
    {
        self::assertSame('', Snapshot::institution('user@example.test', 'Example'));
        self::assertSame('', Snapshot::institution('Dr. Beispiel', 'Example'));
        self::assertSame('Stadt Graz', Snapshot::institution('Stadt Graz, vertreten durch Muster', 'Graz'));
        self::assertSame('', Snapshot::institution('Schule (Handelsakademie', 'Example'));
    }
}
