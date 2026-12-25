<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Media;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Media\ExternalMedia;

final class ExternalMediaTest extends TestCase
{
    public function testOnlyKnownEmbedLocationsUseTheProviderLabel(): void
    {
        self::assertSame('YouTube', ExternalMedia::provider('https://www.youtube-nocookie.com/embed/abc'));
        self::assertSame('YouTube', ExternalMedia::provider('https://www.youtube.com/embed/abc'));
        self::assertSame('OpenStreetMap', ExternalMedia::provider('https://www.openstreetmap.org/export/embed.html?bbox=0,0,1,1'));
        self::assertNull(ExternalMedia::provider('https://www.youtube.com.example.org/embed/abc'));
        self::assertNull(ExternalMedia::provider('https://example.org/?url=https://www.youtube.com/embed/abc'));
        self::assertNull(ExternalMedia::provider('/local'));
    }
}
