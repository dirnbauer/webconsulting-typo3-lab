<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

/**
 * Page ids used by the Desiderio site settings. The seeder checks their
 * parent and slug before writing and refuses to replace an unrelated page.
 */
final class Nook
{
    public const string PATH = '/desiderio/extensions/shop';
    public const int SHOP = 12300;
    public const int PRODUCT = 12301;
    public const int CART = 12302;
    public const int CHECKOUT = 12303;
    public const int RECORDS = 12304;
    public const array CATEGORIES = [
        12310 => 'Shelving',
        12311 => 'Seating',
        12312 => 'Tables',
        12313 => 'Lighting',
        12314 => 'Entryway',
        12315 => 'Bedroom',
        12316 => 'Kitchen',
        12317 => 'Bath',
        12318 => 'Workspace',
        12319 => 'Accessories',
    ];

    public static function isDemoSku(mixed $sku): bool
    {
        return is_string($sku) && preg_match('/^NK-[0-9]{3}$/D', $sku) === 1;
    }

    /**
     * Nook lists width first, per piece, in cm. Use the diameter for round
     * pieces and the narrow end of a range for adjustable furniture.
     * An unrecognised measurement must never count as zero in the finder.
     */
    public static function widthInCentimetres(string $dimensions): ?float
    {
        if (!preg_match('/^(?:Ø\s*)?(\d+(?:[.,]\d+)?)(?:–[\d.,]+)?(?:\s*×\s*[\d.,–]+){0,2}\s*cm\b/u', trim($dimensions), $matches)) {
            return null;
        }
        $width = (float)str_replace(',', '.', $matches[1]);

        return $width > 0 ? $width : null;
    }
}
