<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Addresses;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Addresses\AddressSample;

final class AddressSampleTest extends TestCase
{
    #[Test]
    public function everyAddressIsCompleteAndUnique(): void
    {
        $sample = AddressSample::fromDirectory();
        $categories = $sample->categories();
        $addresses = $sample->addresses();

        self::assertCount(299, $addresses);
        self::assertCount(299, array_unique(array_column($addresses, 'email')));
        self::assertCount(299, array_unique(array_map(static fn(array $address): string => (string)$address['fields']['slug'], $addresses)));
        foreach ($addresses as $address) {
            foreach (['name', 'company', 'address', 'zip', 'country', 'phone', 'www', 'latitude', 'longitude', 'tx_desiderio_languages', 'tx_desiderio_company_size'] as $field) {
                self::assertNotSame('', $address['fields'][$field], $address['email'] . ': ' . $field);
            }
            self::assertArrayHasKey($address['industry'], $categories);
            self::assertNotEmpty($address['services']);
            foreach ($address['services'] as $service) {
                self::assertArrayHasKey($service, $categories);
            }
            self::assertCount(4, $address['texts']);
            foreach ($address['texts'] as $texts) {
                self::assertNotContains('', $texts, $address['email']);
            }
        }
    }

    #[Test]
    public function everyContactBelongsToAReservedRange(): void
    {
        foreach (AddressSample::fromDirectory()->addresses() as $address) {
            self::assertMatchesRegularExpression('/@(?:[a-z0-9-]+\.example|example\.(?:com|org))$/', $address['email']);
            self::assertMatchesRegularExpression('#^https://(?:[a-z0-9-]+\.example$|(?:[a-z]+\.)?example\.com(?:/|$))#', (string)$address['fields']['www']);
            self::assertMatchesRegularExpression('/^(?:\+1 \d{3} 555 01\d\d|\+44 20 7946 0\d{3}|\+44 7700 900\d{3})$/', (string)$address['fields']['phone']);
            self::assertSame('', $address['fields']['linkedin']);
        }
    }

    #[Test]
    public function everyPortraitIsOneOfDesiderio(): void
    {
        $images = array_filter(array_column(AddressSample::fromDirectory()->addresses(), 'image'));
        self::assertCount(40, $images);
        self::assertCount(40, array_unique($images));
        foreach ($images as $image) {
            self::assertFileExists(dirname(__DIR__, 6) . '/vendor/webconsulting/desiderio/' . substr(AddressSample::PORTRAITS, strlen('EXT:desiderio/')) . $image);
        }
    }
}
