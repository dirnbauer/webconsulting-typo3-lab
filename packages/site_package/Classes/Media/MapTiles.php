<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Media;

use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;

/** Limit the tile service to the neighbourhoods of maps published by TYPO3. */
final readonly class MapTiles
{
    public const string PREFIX = '/lab-map/';

    public function __construct(private HashService $hash) {}

    public function path(float $lat, float $lng, int $zoom): string
    {
        $size = 2 ** $zoom;
        $x = (int)floor(($lng + 180) / 360 * $size);
        $y = (int)floor((1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * $size);
        $area = "$zoom/$x/$y";
        return self::PREFIX . $area . '/' . $this->hash->hmac($area, self::class, HashAlgo::SHA256);
    }

    public function tile(string $path): ?string
    {
        if (!preg_match('~^/lab-map/(([0-9]{1,2})/([0-9]{1,6})/([0-9]{1,6}))/([a-f0-9]{64})/([0-9]{1,2})/([0-9]{1,6})/([0-9]{1,6})$~D', $path, $parts)) {
            return null;
        }
        [, $area, $zoom, $cx, $cy, $signature, $z, $x, $y] = $parts;
        if (!$this->hash->validateHmac($area, self::class, $signature, HashAlgo::SHA256)) {
            return null;
        }
        $scale = 2 ** ((int)$z - (int)$zoom);
        // Two tiles on either side at the initial zoom, plus room for the viewport when zoomed out.
        if ($z < 2 || $z > 19 || $scale < 1 / 8 || $scale > 8 || $x >= 2 ** $z || $y >= 2 ** $z
            || abs($x - $cx * $scale) > 3 * $scale + 4 || abs($y - $cy * $scale) > 3 * $scale + 4) {
            return null;
        }
        return sprintf('%d/%d/%d.png', $z, $x, $y);
    }
}
