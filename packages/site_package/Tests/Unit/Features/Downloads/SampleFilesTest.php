<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Downloads;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Downloads\SampleFiles;

final class SampleFilesTest extends TestCase
{
    #[Test]
    public function everyAudienceHasFilesWithTextsInFourLanguages(): void
    {
        $files = SampleFiles::all();

        $counts = array_count_values(array_column($files, 'folder'));
        self::assertEqualsCanonicalizing(['public', 'checklists', 'templates'], array_keys(SampleFiles::PUBLIC_FOLDERS));
        self::assertEqualsCanonicalizing(['members', 'workshops', 'meetings', 'team'], SampleFiles::PROTECTED_FOLDERS);
        $folders = [...array_keys(SampleFiles::PUBLIC_FOLDERS), ...SampleFiles::PROTECTED_FOLDERS];
        self::assertEqualsCanonicalizing($folders, array_keys($counts));
        foreach ($folders as $folder) {
            self::assertGreaterThanOrEqual(2, $counts[$folder], $folder);
        }
        self::assertCount(count($files), array_unique(array_column($files, 'file')));
        foreach ($files as $file) {
            self::assertSame(['en', 'de', 'zh', 'hu'], array_keys($file['title']));
            self::assertCount(4, array_unique($file['description']));
            if (str_ends_with($file['file'], '.pdf')) {
                self::assertStringStartsWith('%PDF-', (string)file_get_contents($file['path'], length: 5));
            }
        }
    }
}
