<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\NetresearchTalk;

/**
 * Where the talk's records belong, decided without the database: the
 * command reads the current state, these functions say what to change, and
 * nothing changes when everything is already in place (a second run).
 */
final class TalkOrdering
{
    /**
     * DataHandler moves that bring the wanted records into the wanted order.
     * Other records on the page keep their places relative to each other.
     * `after` null means the first position of the page.
     *
     * @param list<int> $current uids on the page in their stored order
     * @param list<int> $wanted the payload's records in payload order
     * @return list<array{uid: int, after: int|null}>
     */
    public static function moves(array $current, array $wanted): array
    {
        $present = array_values(array_filter($current, static fn (int $uid): bool => in_array($uid, $wanted, true)));
        if ($present === $wanted) {
            return [];
        }
        $moves = [];
        $previous = null;
        foreach ($wanted as $uid) {
            $moves[] = ['uid' => $uid, 'after' => $previous];
            $previous = $uid;
        }

        return $moves;
    }

    /**
     * Whether a collection already holds exactly the wanted items in the
     * wanted order and its parent counts them. Then linking again would
     * change nothing, and a second run leaves it alone. The sorting values
     * themselves do not matter: DataHandler renumbers them when it localizes
     * the items (1, 9730, 15875 … after a translate run), and requiring 1…n
     * made the next seed relink every collection.
     *
     * @param list<array{uid: int, sorting: int}> $rows the parent's items now
     * @param list<int> $wanted the payload's items in payload order
     * @param int $stored the parent's collection field (DataHandler stores the item count)
     */
    public static function collectionLinked(array $rows, array $wanted, int $stored): bool
    {
        usort($rows, static fn (array $a, array $b): int => [$a['sorting'], $a['uid']] <=> [$b['sorting'], $b['uid']]);

        return $wanted !== []
            && array_column($rows, 'uid') === $wanted
            && $stored === count($wanted);
    }

    /**
     * Items the parent still has but the payload no longer names.
     *
     * @param list<array{uid: int, sorting: int}> $rows
     * @param list<int> $wanted
     * @return list<int>
     */
    public static function leftovers(array $rows, array $wanted): array
    {
        return array_values(array_diff(array_column($rows, 'uid'), $wanted));
    }

    /** rowDescription prefixes of the cards seeders add to hub pages. */
    public const HUB_CARD_MARKERS = ['nrtalk:hub-', 'typewright:connector:ai-link', 'redaktion:hub', 'poppy:hub'];

    /**
     * The element a hub card follows. A hub page reads: hero, film, the
     * page's own groups, then its closing call to action. A card a seeder
     * adds joins the groups: it follows the last element before the closing
     * call to action (the last desiderio_cta* element), skipping other added
     * cards, so two cards keep their own order and a second run moves
     * nothing. Without a call to action it follows the last element that is
     * not an added card; without a film or groups, the page's first element.
     * 0 when the card is the only element.
     *
     * @param list<array{uid: int, rowDescription: string, CType?: string}> $rows the page's elements in their stored order
     */
    public static function cardAnchor(array $rows, int $card): int
    {
        $others = array_values(array_filter($rows, static fn (array $row): bool => $row['uid'] !== $card));
        if ($others === []) {
            return 0;
        }
        $end = count($others);
        for ($index = count($others) - 1; $index >= 0; $index--) {
            if (str_starts_with((string)($others[$index]['CType'] ?? ''), 'desiderio_cta')) {
                $end = $index;
                break;
            }
        }
        for ($index = $end - 1; $index >= 0; $index--) {
            if (!self::isHubCard($others[$index])) {
                return $others[$index]['uid'];
            }
        }

        return $others[0]['uid'];
    }

    /** @param array{uid: int, rowDescription: string, CType?: string} $row */
    public static function isHubCard(array $row): bool
    {
        foreach (self::HUB_CARD_MARKERS as $marker) {
            if (str_starts_with($row['rowDescription'], $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the card already sits right after its anchor.
     *
     * @param list<array{uid: int, rowDescription: string}> $rows
     */
    public static function cardInPlace(array $rows, int $card, int $anchor): bool
    {
        $uids = array_column($rows, 'uid');
        $position = array_search($anchor, $uids, true);

        return $position !== false && ($uids[$position + 1] ?? null) === $card;
    }
}
