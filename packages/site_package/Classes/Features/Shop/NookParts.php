<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

/**
 * The public catalogue owns the shared copy. Only the nine pieces sold
 * through a parent need their own specifications, names or prices here.
 */
final class NookParts
{
    public const array PARTS = [
        'NK-201' => ['parent' => 'NK-117', 'price' => 198, 'weightKg' => 3.1, 'width' => 130, 'drop' => 240],
        'NK-202' => ['parent' => 'NK-117', 'price' => 218, 'weightKg' => 3.35, 'width' => 130, 'drop' => 260],
        'NK-203' => ['parent' => 'NK-117', 'price' => 238, 'weightKg' => 3.75, 'width' => 160, 'drop' => 240],
        'NK-204' => ['parent' => 'NK-117', 'price' => 258, 'weightKg' => 4.05, 'width' => 160, 'drop' => 260],
        'NK-205' => ['parent' => 'NK-046', 'price' => 135, 'weightKg' => 4.2, 'name' => 'Duet small table', 'dimensions' => 'Ø 44 × 36 cm', 'color' => 'Chalk'],
        'NK-206' => ['parent' => 'NK-046', 'price' => 190, 'weightKg' => 7.6, 'name' => 'Duet large table', 'dimensions' => 'Ø 62 × 42 cm', 'color' => 'Tomato red'],
        'NK-207' => ['parent' => 'NK-187', 'price' => 48, 'weightKg' => 0.85, 'name' => 'Snug plain cushion', 'dimensions' => '48 × 32 × 14 cm', 'color' => 'Tomato red'],
        'NK-208' => ['parent' => 'NK-187', 'price' => 54, 'weightKg' => 0.88, 'name' => 'Snug striped cushion', 'dimensions' => '48 × 32 × 14 cm', 'color' => 'Chalk with tomato red stripes'],
        'NK-209' => ['parent' => 'NK-140', 'price' => 155, 'weightKg' => 5.3, 'name' => 'Relay base with drawer'],
    ];

    public const string DOWNLOAD = 'Fjord · 1:20 PDF';

    /** English source => German, Hungarian and Chinese. Only catalogue labels, never customer input. */
    private const array LABELS = [
        'Duet small table' => ['Duet Beistelltisch, klein', 'Duet kis asztal', 'Duet 小圆几'],
        'Duet large table' => ['Duet Beistelltisch, groß', 'Duet nagy asztal', 'Duet 大圆几'],
        'Snug plain cushion' => ['Snug Polster, einfärbig', 'Snug egyszínű párna', 'Snug 纯色靠垫'],
        'Snug striped cushion' => ['Snug Polster, gestreift', 'Snug csíkos párna', 'Snug 条纹靠垫'],
        'Relay base with drawer' => ['Relay Unterbau mit Lade', 'Relay fiókos alap', 'Relay 抽屉底座'],
        'Chalk' => ['Kreideweiß', 'Krétafehér', '粉笔白'],
        'Tomato red' => ['Tomatenrot', 'Paradicsompiros', '番茄红'],
        'Chalk with tomato red stripes' => ['Kreideweiß mit tomatenroten Streifen', 'Krétafehér, paradicsompiros csíkokkal', '粉笔白配番茄红条纹'],
        'Panel width' => ['Breite je Vorhang', 'Egy függönyszárny szélessége', '单幅宽度'],
        'Panel drop' => ['Vorhanglänge', 'Függönyhossz', '窗帘长度'],
        'Engraving' => ['Gravur', 'Gravírozás', '刻字'],
        'Gift message' => ['Geschenktext', 'Ajándékkísérő üzenet', '赠言'],
        'Felt lining' => ['Filzeinlage', 'Filcbélés', '毛毡内衬'],
        'Ultramarine' => ['Ultramarinblau', 'Ultramarinkék', '群青蓝'],
        'Wrapping' => ['Verpackung', 'Csomagolás', '包装'],
        'Kraft paper' => ['Packpapier', 'Nátronpapír', '牛皮纸'],
        'Linen wrap' => ['Leinentuch', 'Vászonkendő', '亚麻包布'],
        'Extras' => ['Zubehör', 'Kiegészítők', '附加配件'],
        'Ring roll' => ['Ringrolle', 'Gyűrűtartó henger', '戒指枕'],
        'Travel pouch' => ['Reisebeutel', 'Utazótasak', '旅行收纳袋'],
        'Preferred date' => ['Wunschtermin', 'Kívánt dátum', '期望日期'],
        'Topics' => ['Themen', 'Témák', '咨询主题'],
        'Sight lines' => ['Sichtachsen', 'Belátás', '视线遮挡'],
        'Daylight' => ['Tageslicht', 'Természetes fény', '自然采光'],
        'Coat storage' => ['Garderobe', 'Kabáttárolás', '外套收纳'],
        'First cushion' => ['Erster Polster', 'Első párna', '第一个靠垫'],
        'Second cushion' => ['Zweiter Polster', 'Második párna', '第二个靠垫'],
        'Coffee station' => ['Kaffeestation', 'Kávésarok', '咖啡台'],
        'Countertop accessories' => ['Zubehör für die Arbeitsplatte', 'Konyhapulti kiegészítők', '台面配件'],
        self::DOWNLOAD => ['Fjord · Stellplan 1:20 (PDF)', 'Fjord · Elrendezési terv 1:20 (PDF)', 'Fjord · 1:20 摆放图（PDF）'],
    ];

    public static function parentSku(string $sku): string
    {
        return self::PARTS[$sku]['parent'] ?? $sku;
    }

    /** Option labels can arrive in the language in which the basket was filled. */
    public static function translate(string $text, string $locale): string
    {
        $index = array_search($locale, NookTranslations::LANGUAGES, true);
        foreach (self::LABELS as $source => $translations) {
            if ($text === $source || in_array($text, $translations, true)) {
                return $index === false ? $source : $translations[$index];
            }
        }

        return $text;
    }

    public static function title(string $sku, string $locale): string
    {
        $part = self::PARTS[$sku] ?? [];
        if (isset($part['name'])) {
            return self::translate($part['name'], $locale);
        }
        $title = self::copy($sku, $locale)['name'] ?? '';
        if (isset($part['width'])) {
            $title .= sprintf(' · %d × %d cm', $part['width'], $part['drop']);
        }

        return $title;
    }

    /** @return array{dimensions: string, material: string, color: string} */
    public static function specs(string $sku, string $locale): array
    {
        $copy = self::copy($sku, $locale);
        $part = self::PARTS[$sku] ?? [];
        $dimensions = $part['dimensions'] ?? $copy['dimensions'] ?? '';
        if (isset($part['width'])) {
            $dimensions = sprintf('2 × %d × %d cm', $part['width'], $part['drop']);
        }

        return [
            'dimensions' => $dimensions,
            'material' => $copy['material'] ?? '',
            'color' => isset($part['color']) ? self::translate($part['color'], $locale) : ($copy['color'] ?? ''),
        ];
    }

    /** @return array{name: string, dimensions: string, material: string, color: string}|null */
    private static function copy(string $sku, string $locale): ?array
    {
        static $catalogues = [];
        $locale = in_array($locale, NookTranslations::LANGUAGES, true) ? $locale : 'en';
        $catalogues[$locale] ??= $locale === 'en' ? NookCatalogue::read() : NookTranslations::read($locale);

        return $catalogues[$locale][self::parentSku($sku)] ?? null;
    }
}
