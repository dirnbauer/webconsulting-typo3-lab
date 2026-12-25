<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Shop;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Shop\NookCatalogue;
use Webconsulting\SitePackage\Features\Shop\NookTranslations;
use Webconsulting\SitePackage\Features\Shop\ShopReviews;

final class NookTranslationsTest extends TestCase
{
    #[Test]
    public function everyLocalisedPieceIncludesItsSpecificationsImagesAndCompleteReviewThread(): void
    {
        $catalogue = NookCatalogue::read();
        $reviews = ShopReviews::read(array_keys($catalogue));
        foreach (['de', 'hu', 'zh'] as $language) {
            $copies = NookTranslations::catalogue($language, $catalogue, $reviews);
            self::assertCount(200, array_unique(array_column($copies, 'name')));
            $photos = [];
            foreach ($copies as $sku => $copy) {
                $source = $catalogue[$sku];
                foreach (['name', 'problem', 'description'] as $field) {
                    self::assertNotSame($source[$field], $copy[$field], $language . ' ' . $sku . ' ' . $field);
                }
                preg_match_all('/[0-9]+|[×Ø–]|cm/u', $source['dimensions'], $original);
                preg_match_all('/[0-9]+|[×Ø–]|cm/u', $copy['dimensions'], $local);
                self::assertSame($original, $local, $language . ' ' . $sku);
                foreach ($copy['imageAlt'] as $alt) {
                    self::assertNotContains($alt, $source['imageAlt']);
                    $photos[] = $alt;
                }
                foreach ($copy['reviews'] as $index => $review) {
                    self::assertSame(isset($reviews[$sku][$index]['answer']) ? ['title', 'body', 'answer'] : ['title', 'body'], array_keys($review));
                    foreach ($review as $field => $text) {
                        self::assertNotSame($reviews[$sku][$index][$field], $text, $language . ' ' . $sku . ' ' . $field);
                    }
                }
            }
            self::assertCount(600, array_unique($photos));
        }
    }

    #[Test]
    public function aTranslationPreservesTheApprovedSelectionOrderBylineAndModeration(): void
    {
        $sku = 'NK-001';
        $original = ShopReviews::read(array_keys(NookCatalogue::read()))[$sku];
        $display = static function (int $index, string $byline) use ($original): array {
            $row = $original[$index];
            return [
                'uid' => $index + 10, 'title' => $row['title'], 'text' => $row['body'], 'author' => $byline,
                'answer' => $row['answer'] ?? '', 'rating' => $row['rating'], 'language' => 0, 'verified' => 0,
            ];
        };
        $approved = [$display(3, 'Nook Demo 129'), $display(0, 'Nook Demo 018')];
        $copy = NookTranslations::read('de')[$sku]['reviews'];
        $translated = ShopReviews::translate($approved, $sku, 'de');
        self::assertSame([13, 10], array_column($translated, 'uid'));
        self::assertSame(array_column($approved, 'rating'), array_column($translated, 'rating'));
        self::assertSame(array_column($approved, 'author'), array_column($translated, 'author'));
        self::assertSame([$copy[3]['title'], $copy[0]['title']], array_column($translated, 'title'));
        self::assertSame($copy[3]['answer'], $translated[0]['answer']);
        self::assertSame($copy[0]['body'], $translated[1]['text']);
        foreach (['en', 'fr'] as $fallback) {
            self::assertSame($approved, ShopReviews::translate($approved, $sku, $fallback));
        }
        foreach (['', 'New reply'] as $answer) {
            $approved[0]['answer'] = $answer;
            $approved[1]['text'] = 'Moderated text';
            $translated = ShopReviews::translate($approved, $sku, 'de');
            self::assertSame($answer, $translated[0]['answer']);
            self::assertSame($approved[1], $translated[1]);
        }
        foreach ([['author' => 'Member'], ['verified' => 1], ['language' => 2]] as $change) {
            $input = [$change + $approved[0]];
            self::assertSame($input, ShopReviews::translate($input, $sku, 'hu'));
        }
    }
}
