<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Shop;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Shop\DemoBilling;

final class DemoBillingTest extends TestCase
{
    private const array ADDRESS = [
        'name' => 'Lena Müller', 'street' => 'Musterstraße 7', 'zip' => '1020',
        'city' => 'Wien', 'email' => 'demo@example.invalid',
    ];

    #[Test]
    public function acceptsOnlyBillingFieldsAndOneValidRecipient(): void
    {
        self::assertSame(self::ADDRESS, DemoBilling::validate(self::ADDRESS + ['bcc' => 'test@example.invalid']));
        foreach ([
            ['name' => '  '], ['street' => '<b>test</b>'], ['zip' => '0000'], ['zip' => '12345'],
            ['email' => ['a@example.invalid']], ['email' => "a@example.invalid\r\nBcc: b@example.invalid"],
            ['email' => 'a@example.invalid,b@example.invalid'], ['city' => str_repeat('ä', 66)],
        ] as $invalid) {
            self::assertNull(DemoBilling::validate($invalid + self::ADDRESS));
        }
    }

    #[Test]
    public function privateBillingCanOnlyBeReadWithTheOrderCookie(): void
    {
        $owner = bin2hex(random_bytes(32));
        $sealed = DemoBilling::seal(self::ADDRESS, $owner);
        self::assertNotSame($sealed, DemoBilling::seal(self::ADDRESS, $owner));
        self::assertSame(self::ADDRESS, DemoBilling::open($sealed, $owner));
        self::assertSame([], DemoBilling::open($sealed, hash('sha256', $owner)));
        self::assertSame([], DemoBilling::open(substr($sealed, 4), $owner));
    }
}
