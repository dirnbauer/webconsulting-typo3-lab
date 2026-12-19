<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Events;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Events\SampleEvents;
use Webconsulting\SitePackage\Features\Events\SampleRecord;
use Webconsulting\SitePackage\Features\Events\Text;

final class SampleEventsTest extends TestCase
{
    #[Test]
    public function thereAreTwentyFourEventsAndOneStartsInEveryMonth(): void
    {
        $months = [];
        foreach (SampleEvents::fromPackage()->events() as $event) {
            $start = $event->fields['startdate'];
            self::assertIsInt($start);
            $end = $event->fields['enddate'];
            self::assertIsInt($end);
            self::assertGreaterThan($start, $end, $event->key);
            $months[] = date('Y-m', $start);
        }

        self::assertCount(24, $months);
        $months = array_values(array_unique($months));
        sort($months);
        self::assertSame(array_map(static fn(int $month): string => sprintf('2027-%02d', $month), range(1, 12)), $months);
    }

    #[Test]
    public function everyReferenceNamesARecord(): void
    {
        $samples = SampleEvents::fromPackage();
        $records = [...$samples->masterData(), ...$samples->events()];
        $known = array_map(static fn(SampleRecord $record): string => $record->reference(), $records);
        self::assertSame($known, array_values(array_unique($known)));

        $missing = [];
        foreach ($records as $record) {
            foreach ($record->fields as $field => $value) {
                foreach (is_array($value) ? array_diff($value, $known) : [] as $reference) {
                    $missing[] = $record->reference() . ' ' . $field . ' -> ' . $reference;
                }
            }
        }

        self::assertSame([], $missing);
    }

    /**
     * Text::from() refuses a text without one of the languages, so this also
     * reads every file.
     */
    #[Test]
    public function everyEventHasTravelHotelsAndPracticalDetailsInFourLanguages(): void
    {
        foreach (SampleEvents::fromPackage()->events() as $event) {
            self::assertSame(['travel', 'hotels', 'practical'], array_column($event->children['content_elements'], 'key'), $event->key);
            foreach (Text::LANGUAGES as $language) {
                self::assertNotContains('', $event->translatedFields($language), $event->key . ' ' . $language);
            }
        }
    }

    #[Test]
    public function registrationsUseReservedAddressesAndFitTheEvent(): void
    {
        $samples = SampleEvents::fromPackage();
        $events = array_map(static fn(SampleRecord $event): string => $event->key, $samples->events());
        $registrations = $samples->registrations();

        self::assertGreaterThan(60, count($registrations));
        foreach ($registrations as $registration) {
            self::assertContains($registration['event'], $events);
            self::assertStringEndsWith('@example.org', (string)$registration['fields']['email']);
            self::assertContains($registration['fields']['language'], Text::LANGUAGES);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function translations(): iterable
    {
        foreach (array_diff(Text::LANGUAGES, ['en']) as $language) {
            yield $language => [$language];
        }
    }

    /**
     * sitepackage:content:translate manages category titles on the whole site.
     * Both commands must agree, or each run undoes the other.
     */
    #[Test]
    #[DataProvider('translations')]
    public function categoryTitlesMatchTheTranslationMemory(string $language): void
    {
        $file = dirname(__DIR__, 4) . '/Resources/Private/Data/Translations/desiderio/' . $language . '.d/events-categories.json';
        $memory = json_decode((string)file_get_contents($file), true, 8, JSON_THROW_ON_ERROR);
        self::assertIsArray($memory);
        self::assertIsArray($memory['strings']);
        $count = 0;
        foreach (SampleEvents::fromPackage()->masterData() as $record) {
            $title = $record->fields['title'] ?? null;
            if ($record->table === 'sys_category' && $title instanceof Text) {
                self::assertSame($title->in($language), $memory['strings'][$title->in('en')] ?? null);
                $count++;
            }
        }

        self::assertSame(24, $count);
    }
}
