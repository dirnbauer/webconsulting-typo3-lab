<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Events;

use Symfony\Component\Yaml\Yaml;
use Webconsulting\Desiderio\ViewHelpers\Event\PriceViewHelper;

/**
 * The sample conferences of Resources/Private/Data/Content/events as records
 * of EXT:sf_event_mgt: categories, organisers, speakers, locations and events
 * with their tickets, form fields and content elements, plus registrations.
 *
 * Reads files only. What is in the database is the business of EventSeeder.
 */
final class SampleEvents
{
    public const string DIRECTORY = '/Resources/Private/Data/Content/events';
    public const string EVENT = 'tx_sfeventmgt_domain_model_event';
    public const string REGISTRATION = 'tx_sfeventmgt_domain_model_registration';
    /** Marks the events of the seeder in their internal description. */
    public const string MARKER = 'sitepackage:seed-events';

    private const string PREFIX = 'tx_sfeventmgt_domain_model_';
    private const string REGISTRATION_OPENS = '2026-12-01T08:00:00';
    private const array SYMBOLS = ['EUR' => '€', 'USD' => '$', 'CNY' => '¥', 'CHF' => 'CHF', 'DKK' => 'kr.', 'HUF' => 'Ft'];

    /** @var array<string, mixed> */
    private array $vocabulary;

    /** @var list<array<string, mixed>> */
    private array $events = [];

    public function __construct(private readonly string $directory)
    {
        $this->vocabulary = $this->read('vocabulary.yaml');
        $files = glob($directory . '/events/*.yaml') ?: [];
        sort($files);
        foreach ($files as $file) {
            $this->events[] = $this->read('events/' . basename($file));
        }
    }

    public static function fromPackage(): self
    {
        return new self(dirname(__DIR__, 3) . self::DIRECTORY);
    }

    /**
     * What an event refers to. Comes first, so the references resolve.
     *
     * @return list<SampleRecord>
     */
    public function masterData(): array
    {
        $records = [];
        foreach ($this->read('categories.yaml') as $category) {
            $records[] = $this->category($category, []);
            foreach ($category['children'] ?? [] as $child) {
                $records[] = $this->category($child, ['sys_category:' . $category['slug']]);
            }
        }
        foreach ($this->read('organisers.yaml') as $organiser) {
            $records[] = new SampleRecord(self::PREFIX . 'organisator', $organiser['key'], [
                'name' => Text::from($organiser['name']),
                'slug' => $organiser['key'],
                'email' => $organiser['key'] . '@example.org',
                'phone' => $organiser['phone'] ?? '',
                'link' => 'https://www.example.org/',
            ]);
        }
        foreach ($this->read('speakers.yaml') as $speaker) {
            $records[] = new SampleRecord(self::PREFIX . 'speaker', $speaker['key'], [
                'name' => Text::from($speaker['name']),
                'slug' => $speaker['key'],
                'job_title' => Text::from($speaker['job']),
                'description' => self::paragraph(Text::from($speaker['about'])),
            ], files: isset($speaker['portrait']) ? ['image' => 'People/' . $speaker['portrait']] : []);
        }
        foreach ($this->events as $event) {
            $venue = $event['venue'];
            $records[] = new SampleRecord(self::PREFIX . 'location', $event['key'], [
                'title' => Text::from($venue['name']),
                'slug' => (string)$event['key'],
                'address' => $venue['address'],
                'zip' => $venue['zip'],
                'city' => Text::from($venue['city']),
                'country' => Text::from($this->vocabulary['country'][$venue['country']]['name']),
                'description' => self::paragraph(Text::from($venue['about'])),
                'latitude' => (float)$venue['latitude'],
                'longitude' => (float)$venue['longitude'],
            ]);
        }

        return $records;
    }

    /**
     * @return list<SampleRecord>
     */
    public function events(): array
    {
        return array_map($this->event(...), $this->events);
    }

    /**
     * One entry per registration form that was sent; `people` counts everyone
     * it registers.
     *
     * @return list<array{event: string, people: int, price: ?int, fields: array<string, string|int|float>, answer: ?string, member: bool}>
     */
    public function registrations(): array
    {
        $events = array_column($this->events, null, 'key');
        $registrations = [];
        foreach ($this->read('registrations.yaml') as $index => $entry) {
            $event = $events[$entry['event']];
            $price = null;
            $amount = (float)($event['price'] ?? 0);
            foreach ($event['prices'] ?? [] as $position => $option) {
                if ($option['type'] === ($entry['price'] ?? 'regular')) {
                    $price = $position;
                    $amount = (float)$option['price'];
                }
            }
            $state = $entry['state'] ?? '';
            $member = ($entry['member'] ?? false) === true;
            $registrations[] = [
                'event' => $entry['event'],
                'people' => (int)$entry['people'],
                'price' => $price,
                'answer' => $entry['answer'] ?? null,
                'member' => $member,
                'fields' => [
                    'firstname' => $entry['firstname'],
                    'lastname' => $entry['lastname'],
                    'email' => strtolower($entry['firstname'] . '.' . $entry['lastname']) . '@example.org',
                    'language' => $entry['language'],
                    'confirmed' => str_contains($state, 'unconfirmed') ? 0 : 1,
                    'waitlist' => str_starts_with($state, 'waitlist') ? 1 : 0,
                    // Fixed moments, so a sample stays recognisable and a second run changes nothing.
                    'registration_date' => (int)strtotime('2026-12-02T09:00:00') + (int)$index * 17940,
                    'confirmation_until' => str_contains($state, 'unconfirmed') ? (int)strtotime($event['start']) : 0,
                    'price' => $amount,
                    'tax_rate' => (float)$event['tax'],
                    'accepttc' => 0,
                    'ignore_notifications' => 1,
                ],
            ];
        }

        return $registrations;
    }

    /**
     * @param array<string, mixed> $category
     * @param list<string> $parent
     */
    private function category(array $category, array $parent): SampleRecord
    {
        return new SampleRecord('sys_category', $category['slug'], [
            'title' => Text::from($category['title']),
            'slug' => $category['slug'],
            'parent' => $parent,
        ]);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function event(array $event): SampleRecord
    {
        $start = new \DateTimeImmutable($event['start']);
        $open = $event['registration'] ?? true;
        $cancellable = $open && ($event['cancellation'] ?? true);
        $prices = $event['prices'] ?? [];

        return new SampleRecord(self::EVENT, $event['key'], [
            'rowDescription' => self::MARKER,
            'title' => Text::from($event['title']),
            'slug' => (string)$event['slug'],
            'teaser' => Text::from($event['teaser']),
            'description' => self::paragraph(...array_map(Text::from(...), $event['description'])),
            'program' => Text::each(fn(string $language): string => $this->programme($event['programme'], $start, $language)),
            'custom_text' => isset($event['note']) ? self::paragraph(Text::from($event['note'])) : '',
            'meta_description' => Text::from($event['teaser']),
            'startdate' => $start->getTimestamp(),
            'enddate' => (new \DateTimeImmutable($event['end']))->getTimestamp(),
            'room' => Text::from($event['room']),
            'location' => [self::PREFIX . 'location:' . $event['key']],
            'organisator' => [self::PREFIX . 'organisator:' . $event['organiser']],
            'speaker' => self::references(self::PREFIX . 'speaker', $event['speakers']),
            'category' => self::references('sys_category', $event['categories']),
            'related' => self::references(self::EVENT, $this->related($event)),
            'price' => (float)($event['price'] ?? array_column($prices, 'price', 'type')['regular']),
            'tax_rate' => (float)$event['tax'],
            'currency' => self::SYMBOLS[$event['currency']],
            'currency_iso' => (string)$event['currency'],
            'max_participants' => $open ? (int)$event['places'] : 0,
            'max_registrations_per_user' => (int)($event['perRegistration'] ?? 1),
            'enable_registration' => (int)$open,
            'registration_startdate' => $open ? (int)strtotime(self::REGISTRATION_OPENS) : 0,
            'registration_deadline' => $open ? $start->modify('-7 days 18:00')->getTimestamp() : 0,
            'enable_cancel' => (int)$cancellable,
            'cancel_deadline' => $cancellable ? $start->modify('-14 days 18:00')->getTimestamp() : 0,
            'enable_waitlist' => (int)($event['waitingList'] ?? false),
            'enable_waitlist_moveup' => (int)($event['waitingList'] ?? false),
            // The demo sends no e-mail, so nobody could click a confirmation link.
            'enable_autoconfirm' => 1,
            'unique_email_check' => (int)($event['uniqueEmail'] ?? false),
            'notify_admin' => 0,
            'notify_organisator' => 0,
        ], [
            'price_options' => array_values(array_map(fn(array $price): SampleRecord => $this->price($price, (float)$event['tax']), $prices)),
            'registration_fields' => array_values(array_map($this->formField(...), $event['fields'] ?? [])),
            'content_elements' => [$this->travel($event), $this->hotels($event), $this->practical($event)],
        ], ['image' => $event['image']]);
    }

    /**
     * The events with the same topic, at most three.
     *
     * @param array<string, mixed> $event
     * @return list<string>
     */
    private function related(array $event): array
    {
        $related = array_filter(
            $this->events,
            static fn(array $other): bool => $other['key'] !== $event['key']
                && $other['categories'][1] === $event['categories'][1]
                && !in_array('cancelled', $other['categories'], true),
        );

        return array_slice(array_column($related, 'key'), 0, 3);
    }

    /**
     * @param list<list<array{time: string, item?: string, text?: array<string, string>|string}>> $days
     */
    private function programme(array $days, \DateTimeImmutable $start, string $language): string
    {
        $pattern = (new \IntlDatePatternGenerator($language))->getBestPattern('EEEEdMMMM');
        $format = new \IntlDateFormatter($language, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, date_default_timezone_get(), null, $pattern ?: 'EEEE d MMMM');
        $html = '';
        foreach ($days as $index => $items) {
            $html .= '<h3>' . self::escape((string)$format->format($start->modify(sprintf('+%d days', $index)))) . '</h3><ul>';
            foreach ($items as $item) {
                $text = Text::from($item['text'] ?? $this->vocabulary['programme'][$item['item'] ?? ''])->in($language);
                $html .= sprintf('<li><strong>%s</strong> %s</li>', $item['time'], self::escape($text));
            }
            $html .= '</ul>';
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $price
     */
    private function price(array $price, float $tax): SampleRecord
    {
        $words = $this->vocabulary['price'][$price['type']];

        return new SampleRecord(self::PREFIX . 'priceoption', $price['type'], [
            'title' => Text::from($words['title']),
            'description' => self::paragraph(Text::from($words['description'])),
            'price' => (float)$price['price'],
            'tax_rate' => $tax,
            'valid_until' => isset($price['until']) ? (int)strtotime($price['until']) : 0,
        ]);
    }

    /**
     * @param array<string, mixed> $field
     */
    private function formField(array $field): SampleRecord
    {
        $options = $field['options'] ?? [];

        return new SampleRecord(self::PREFIX . 'registration_field', $field['type'], [
            'title' => Text::from($field['title']),
            'type' => $field['type'],
            'required' => (int)$field['required'],
        ] + ($options === [] ? [] : [
            // One option per line, "label|value": the value is the same in every language.
            'settings' => Text::each(static fn(string $language): string => implode("\n", array_map(
                static fn(int|string $value, mixed $label): string => Text::from($label)->in($language) . '|' . $value,
                array_keys($options),
                $options,
            ))),
        ]));
    }

    /**
     * @param array<string, mixed> $event
     */
    private function travel(array $event): SampleRecord
    {
        $routes = [];
        foreach ($event['travel'] as $mode => $text) {
            $routes[] = new SampleRecord('directions_routes', $mode, [
                'mode' => $this->word('travel.' . $mode),
                'description' => self::paragraph(Text::from($text)),
            ]);
        }

        return new SampleRecord('tt_content', 'travel', [
            'CType' => 'desiderio_directions',
            'header' => $this->word('travel.header'),
        ], ['desiderio_directions_routes' => $routes]);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function hotels(array $event): SampleRecord
    {
        $cards = [];
        foreach ($event['hotels'] as $index => $hotel) {
            $cards[] = new SampleRecord('desiderio_icon_card_link', (string)$index, [
                'icon' => 'building',
                'title' => Text::from($hotel['name']),
                'description' => self::paragraph(Text::each(fn(string $language): string => (string)\MessageFormatter::formatMessage($language, $this->word('hotels.text')->in($language), [
                    'walk' => $hotel['walk'],
                    'kind' => Text::from($this->vocabulary['hotel'][$hotel['kind']])->in($language),
                    'price' => PriceViewHelper::format((float)$hotel['price'], $event['currency'], $language),
                ]))),
                'tablenames' => 'tt_content',
                'fieldname' => 'desiderio_benefitcards_items',
            ]);
        }

        return new SampleRecord('tt_content', 'hotels', [
            'CType' => 'desiderio_benefitcards',
            'header' => $this->word('hotels.header'),
            'subheadline' => $this->word('hotels.intro'),
            'columns' => '3',
        ], ['desiderio_benefitcards_items' => $cards]);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function practical(array $event): SampleRecord
    {
        $texts = [
            'practical.food' => $event['food'],
            'practical.country' => $this->vocabulary['country'][$event['venue']['country']]['practical'],
            'practical.venue' => $event['venue']['about'],
        ];
        $items = [];
        foreach ($texts as $title => $text) {
            $items[] = new SampleRecord('accordion_items', $title, [
                'title' => $this->word($title),
                'content' => self::paragraph(Text::from($text)),
                'open_by_default' => $items === [] ? 1 : 0,
            ]);
        }

        return new SampleRecord('tt_content', 'practical', [
            'CType' => 'desiderio_accordion',
            'header' => $this->word('practical.header'),
            'allow_multiple' => 1,
        ], ['desiderio_accordion_items' => $items]);
    }

    private function word(string $key): Text
    {
        return Text::from($this->vocabulary['content'][$key]);
    }

    /**
     * @param array<mixed> $keys
     * @return list<string>
     */
    private static function references(string $table, array $keys): array
    {
        return array_values(array_map(static fn(mixed $key): string => $table . ':' . (is_scalar($key) ? (string)$key : ''), $keys));
    }

    private static function paragraph(Text ...$texts): Text
    {
        return Text::each(static fn(string $language): string => implode('', array_map(
            static fn(Text $text): string => '<p>' . self::escape($text->in($language)) . '</p>',
            $texts,
        )));
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_NOQUOTES | ENT_HTML5);
    }

    /**
     * @return array<mixed>
     */
    private function read(string $file): array
    {
        $content = Yaml::parseFile($this->directory . '/' . $file);
        if (!is_array($content)) {
            throw new \RuntimeException(sprintf('%s holds no sample data.', $file), 1797850002);
        }

        return $content;
    }
}
