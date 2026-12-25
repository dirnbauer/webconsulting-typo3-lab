<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Members;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\ServerRequest;
use Webconsulting\SitePackage\Features\Members\DemoAddress;
use Webconsulting\SitePackage\Features\Members\DemoMailbox;
use Webconsulting\SitePackage\Features\Members\DemoMode;
use Webconsulting\SitePackage\Features\Members\SampleMembers;

final class MemberDemoTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function addresses(): iterable
    {
        yield 'a real address is replaced' => ['somebody@gmail.com', 'Zoe Test', 'zoe-test@example.org'];
        yield 'an example address stays' => ['zoe@example.org', 'other', 'zoe@example.org'];
        yield 'a reserved top level stays' => ['zoe@mail.example', 'other', 'zoe@mail.example'];
        yield 'example.org as a part is not reserved' => ['zoe@example.org.evil.com', 'zoe', 'zoe@example.org'];
        yield 'a domain that only ends alike is not reserved' => ['zoe@myexample.org', 'zoe', 'zoe@example.org'];
        yield 'a line break is not reserved' => ["a@gmail.com\nb@example.org", 'zoe', 'zoe@example.org'];
        yield 'a username without Latin letters' => ['a@gmail.com', '张伟', 'member@example.org'];
    }

    #[Test]
    #[DataProvider('addresses')]
    public function theDemoKeepsOnlyReservedAddresses(string $address, string $username, string $expected): void
    {
        self::assertSame($expected, DemoAddress::for($address, $username));
    }

    #[Test]
    public function onlyLinksOfTheRegistrationCanBeClicked(): void
    {
        $base = 'https://lab.example/';
        $link = $base . 'register/?tx_femanager_registration%5Baction%5D=confirm&hash=1';
        $lines = DemoMailbox::lines(implode("\n", ['Hello https://evil.example/x,', $link, $base . 'other/', $link . ' <b>x</b>', 'https://evil.example/?tx_femanager_registration=1']), $base);

        self::assertSame(['', $link, '', '', ''], array_column($lines, 'url'));
        self::assertSame($base . 'register/?…', $lines[1]['text']);
    }

    #[Test]
    public function theDemoIsOffWithoutTheSiteSet(): void
    {
        self::assertFalse(DemoMode::isOn(null));
        $request = self::createStub(ServerRequestInterface::class);
        self::assertFalse(DemoMode::isOn($request));
        self::assertNull((new DemoMailbox())->mail(new ServerRequest('https://lab.example/')));
    }

    #[Test]
    public function theSampleMembersAreCompleteAndFictional(): void
    {
        $members = SampleMembers::rows();

        self::assertCount(40, $members);
        self::assertCount(40, array_unique(array_column($members, 'name')));
        foreach ($members as $username => $member) {
            foreach (['first_name', 'last_name', 'company', 'address', 'zip', 'city', 'country'] as $field) {
                self::assertNotSame('', $member[$field] ?? '', $username . ': ' . $field);
            }
            self::assertTrue(DemoAddress::isReserved($member['email']));
            self::assertMatchesRegularExpression('/^[A-Z]{3}$/', $member['country'], $username);
            self::assertArrayNotHasKey('password', $member);
        }
    }
}
