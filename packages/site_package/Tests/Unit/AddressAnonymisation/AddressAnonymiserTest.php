<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\AddressAnonymisation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\AddressAnonymisation\AddressAnonymiser;

/**
 * Every input here is invented for the test. The "real" records use the
 * lab owner's own domain and numbers from no real list.
 */
final class AddressAnonymiserTest extends TestCase
{
    /** A record shaped like the imported shop list on page 15. */
    private static function shop(int $uid = 4242): array
    {
        return self::row([
            'uid' => $uid,
            'name' => 'Invented Test Shop',
            'slug' => 'invented-test-shop',
            'www' => 'https://www.shop-under-test.webconsulting.at/',
            'description' => 'An invented description for a unit test.',
            'company' => 'Invented Company GmbH',
            'email' => 'office@webconsulting.at',
            'phone' => '+43 1 0000 6781',
        ]);
    }

    /** A record shaped like the lab's demo addresses on page 569. */
    private static function demo(): array
    {
        return self::row([
            'uid' => 9,
            'first_name' => 'Ada',
            'last_name' => 'Demo',
            'name' => 'Ada Demo',
            'email' => 'ada.demo@example.com',
            'www' => 'https://example.com/ada',
            'phone' => '+1 555-0142',
            'mobile' => '(555) 0199',
            'city' => 'Springfield',
        ]);
    }

    private static function row(array $values): array
    {
        $row = array_fill_keys(array_merge(AddressAnonymiser::KEPT_COLUMNS, AddressAnonymiser::REPLACED_COLUMNS, AddressAnonymiser::UNHANDLED_COLUMNS), '');
        foreach (['uid', 'pid', 'tstamp', 'crdate', 'deleted', 'hidden', 'birthday', 'categories', 'image'] as $int) {
            $row[$int] = 0;
        }
        $row['latitude'] = null;
        $row['longitude'] = null;
        return array_replace($row, $values);
    }

    // ---- selection rule ----

    #[Test]
    public function demoRecordsOnReservedDomainsWithFictionalNumbersAreKept(): void
    {
        self::assertTrue(AddressAnonymiser::isFictional(self::demo()));
    }

    #[Test]
    public function aRecordWithARealWebSiteIsSelectedEvenWithAnExampleAddress(): void
    {
        $row = self::shop();
        $row['email'] = 'someone@example.com';
        self::assertFalse(AddressAnonymiser::isFictional($row));
    }

    #[Test]
    public function aDemoRecordWithARealPhoneNumberIsSelected(): void
    {
        $row = self::demo();
        $row['phone'] = '+43 1 0000 6781';
        self::assertFalse(AddressAnonymiser::isFictional($row));
    }

    #[Test]
    public function aRecordWithoutEmailAndWebSiteIsSelected(): void
    {
        self::assertFalse(AddressAnonymiser::isFictional(self::row(['uid' => 1, 'first_name' => 'Somebody', 'address' => 'Somewhere 1'])));
    }

    #[Test]
    public function aRecordWithARealEmailIsSelected(): void
    {
        self::assertFalse(AddressAnonymiser::isFictional(self::row(['uid' => 1, 'email' => 'office@webconsulting.at'])));
    }

    #[Test]
    public function aDemoRecordWithTheNameOfARealPersonIsSelectedToo(): void
    {
        $real = self::row(['uid' => 1, 'first_name' => 'Ada', 'last_name' => 'Demo', 'name' => 'Ada  Demo', 'email' => 'office@webconsulting.at']);
        $copy = self::demo();
        $other = array_replace(self::demo(), ['uid' => 10, 'first_name' => 'Grace', 'name' => 'Grace Demo']);
        $selected = array_column(AddressAnonymiser::select([$real, $copy, $other]), 'uid');
        self::assertSame([1, 9], $selected);
    }

    #[Test]
    public function onceAnonymisedNothingIsSelectedByName(): void
    {
        $real = self::row(['uid' => 1, 'first_name' => 'Ada', 'last_name' => 'Demo', 'name' => 'Ada Demo', 'email' => 'office@webconsulting.at']);
        $rows = [];
        foreach ([$real, self::demo()] as $row) {
            $rows[] = array_replace($row, AddressAnonymiser::fictionalValues($row));
        }
        self::assertSame([], AddressAnonymiser::select($rows));
    }

    public static function hosts(): array
    {
        return [
            ['example.com', true], ['shop.example.org', true], ['a.b.example.net', true], ['shop-1.example', true],
            ['lab.test', true], ['x.invalid', true], ['localhost', true],
            ['example.com.evil.at', false], ['notexample.com', false], ['webconsulting.at', false], ['', false],
        ];
    }

    #[Test]
    #[DataProvider('hosts')]
    public function reservedHostsFollowRfc2606AndRfc6761(string $host, bool $reserved): void
    {
        self::assertSame($reserved, AddressAnonymiser::isReservedHost($host));
    }

    // ---- generator ----

    #[Test]
    public function everySetFieldGetsAFictionalValueDerivedFromTheUid(): void
    {
        $values = AddressAnonymiser::fictionalValues(self::shop(4242));
        self::assertSame([
            'name' => 'Sample Shop 4242',
            'slug' => 'sample-shop-4242',
            'email' => 'shop-4242@example.com',
            'phone' => '+44 20 7946 0242',
            'www' => 'https://shop-4242.example',
            'company' => 'Sample Company 4242',
            'description' => 'Fictional record 4242. The original text was removed.',
        ], $values);
    }

    #[Test]
    public function emptyFieldsStayEmpty(): void
    {
        $row = self::shop();
        $row['email'] = '';
        $row['phone'] = '';
        $values = AddressAnonymiser::fictionalValues($row);
        self::assertArrayNotHasKey('email', $values);
        self::assertArrayNotHasKey('phone', $values);
        self::assertArrayNotHasKey('city', $values);
        self::assertArrayNotHasKey('latitude', $values);
        self::assertArrayNotHasKey('birthday', $values);
    }

    #[Test]
    public function aPersonGetsPersonValuesAndEveryOtherColumnIsCovered(): void
    {
        $row = self::row(['uid' => 7]);
        foreach (AddressAnonymiser::REPLACED_COLUMNS as $column) {
            $row[$column] = 'x';
        }
        $row['birthday'] = 123456;
        $row['latitude'] = '48.20000000';
        $row['longitude'] = '16.37000000';
        $values = AddressAnonymiser::fictionalValues($row);
        self::assertSame(AddressAnonymiser::REPLACED_COLUMNS, array_keys($values));
        self::assertSame('Sample Person 7', $values['name']);
        self::assertSame('person-7@example.com', $values['email']);
        self::assertSame('https://person-7.example', $values['www']);
        self::assertSame('+44 7700 900007', $values['mobile']);
        self::assertSame('+44 117 496 0007', $values['fax']);
        self::assertSame(AddressAnonymiser::FICTIONAL_BIRTHDAY, $values['birthday']);
        self::assertSame('0.00700000', $values['latitude']);
        self::assertSame('', $values['l10n_diffsource']);
        self::assertSame('https://social.example/whatsapp/sample-7', $values['whatsapp']);
    }

    #[Test]
    public function generatedValuesAreFictionalByTheRuleItself(): void
    {
        foreach ([1, 307, 4862, 123456] as $uid) {
            $row = array_replace(self::shop($uid), ['mobile' => '+43 660 1234567', 'fax' => '+43 1 2345 6789']);
            $anonymised = array_replace($row, AddressAnonymiser::fictionalValues($row));
            self::assertTrue(AddressAnonymiser::isFictional($anonymised), 'uid ' . $uid);
            foreach (['phone', 'mobile', 'fax'] as $column) {
                self::assertTrue(AddressAnonymiser::isFictionalPhone($anonymised[$column]), $column);
            }
        }
    }

    #[Test]
    public function aSecondPassChangesNothing(): void
    {
        $row = self::shop();
        self::assertNotSame([], AddressAnonymiser::changes($row));
        $anonymised = array_replace($row, AddressAnonymiser::changes($row));
        self::assertSame([], AddressAnonymiser::changes($anonymised));
        // Decimal columns come back from the database as strings with all places.
        $row = self::row(['uid' => 5, 'latitude' => '1.5']);
        $anonymised = array_replace($row, AddressAnonymiser::changes($row));
        self::assertSame([], AddressAnonymiser::changes($anonymised));
    }

    #[Test]
    public function theSameUidAlwaysGivesTheSameValues(): void
    {
        self::assertSame(AddressAnonymiser::fictionalValues(self::shop(99)), AddressAnonymiser::fictionalValues(self::shop(99)));
        self::assertNotSame(AddressAnonymiser::fictionalValues(self::shop(99))['www'], AddressAnonymiser::fictionalValues(self::shop(100))['www']);
    }

    // ---- search ----

    #[Test]
    public function needlesHoldOnlyRealValues(): void
    {
        $needles = AddressAnonymiser::needles([self::shop(), self::demo()]);
        self::assertSame(['shop-under-test.webconsulting.at'], array_keys($needles['hosts']));
        self::assertSame(['office@webconsulting.at'], array_keys($needles['emails']));
        self::assertSame(['100006781'], array_map('strval', array_keys($needles['phones'])));
        self::assertArrayHasKey('invented test shop', $needles['texts']);
        self::assertArrayHasKey('ada demo', $needles['texts'], 'texts are not filtered by domain');
    }

    #[Test]
    public function placeholderNumbersAreNotSearchedFor(): void
    {
        $needles = AddressAnonymiser::needles([array_replace(self::shop(), ['phone' => '+49 123456789'])]);
        self::assertSame([], $needles['phones']);
        // The example number of many templates: seven digits in a row inside a longer number.
        $needles = AddressAnonymiser::needles([array_replace(self::shop(), ['phone' => '+1-555-123-4567'])]);
        self::assertSame([], $needles['phones']);
        self::assertTrue(AddressAnonymiser::isPlaceholderDigits('000000000'));
        self::assertTrue(AddressAnonymiser::isPlaceholderDigits('551234567'));
        self::assertTrue(AddressAnonymiser::isPlaceholderDigits('987654311'));
        self::assertTrue(AddressAnonymiser::isPlaceholderDigits('678901234'), 'a run goes on from 9 to 0');
        self::assertFalse(AddressAnonymiser::isPlaceholderDigits('100006781'));
        self::assertFalse(AddressAnonymiser::isPlaceholderDigits('123456012'), 'six in a row are not enough');
    }

    #[Test]
    public function findSeesCopiesInPlainTextJsonAndCompressedCaches(): void
    {
        $needles = AddressAnonymiser::needles([self::shop()]);
        self::assertSame(['hosts' => 1], AddressAnonymiser::find('see http://Shop-Under-Test.webconsulting.at/imprint', $needles));
        self::assertSame(['hosts' => 1], AddressAnonymiser::find('mail.shop-under-test.webconsulting.at', $needles));
        self::assertSame([], AddressAnonymiser::find('othershop-under-test.webconsulting.at.example', $needles));
        self::assertSame(['emails' => 1], AddressAnonymiser::find('write to OFFICE@webconsulting.at', $needles));
        self::assertSame(['phones' => 1], AddressAnonymiser::find('Tel. 01/0000-6781', $needles));
        $json = json_encode(['url' => 'https://shop-under-test.webconsulting.at/', 'name' => 'Invented Test Shop']);
        self::assertSame(['hosts' => 1, 'texts' => 1], AddressAnonymiser::find((string)$json, $needles));
        self::assertSame(['texts' => 1], AddressAnonymiser::find((string)gzcompress('<p>invented test shop</p>'), $needles));
        self::assertSame([], AddressAnonymiser::find('nothing to see', $needles));
    }

    #[Test]
    public function everyTableHasACleanupPolicy(): void
    {
        self::assertSame('anonymise', AddressAnonymiser::policy('tt_address'));
        self::assertSame('delete rows', AddressAnonymiser::policy('sys_refindex'));
        self::assertSame('delete rows', AddressAnonymiser::policy('sys_history'));
        self::assertSame('delete conversation', AddressAnonymiser::policy('tx_nrmcpagent_message'));
        self::assertSame('delete conversation', AddressAnonymiser::policy('tx_nrmcpagent_conversation'));
        self::assertSame('empty cache', AddressAnonymiser::policy('cache_pages'));
        self::assertSame('none', AddressAnonymiser::policy('tt_content'));
    }

    #[Test]
    public function theReportNeverCarriesAValue(): void
    {
        $lines = AddressAnonymiser::format([
            'dry_run' => true,
            'plan' => ['records' => 2, 'fictional' => 1, 'selected' => 1, 'changed' => 1, 'fields' => ['www' => 1], 'refused' => []],
            'needles' => ['hosts' => 1, 'emails' => 1, 'phones' => 1, 'texts' => 2],
            'before' => ['tt_address' => ['www' => ['cells' => 1, 'kinds' => ['hosts' => 1]]]],
            'actions' => ['sys_refindex' => ['policy' => 'delete rows', 'rows' => 1]],
            'status' => 'dry run: nothing changed',
        ]);
        $text = implode("\n", $lines);
        self::assertStringContainsString('tt_address', $text);
        self::assertStringNotContainsString('webconsulting.at', $text);
        self::assertStringNotContainsString('@', $text);
    }
}
