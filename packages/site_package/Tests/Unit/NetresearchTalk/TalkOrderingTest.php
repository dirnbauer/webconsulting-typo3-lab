<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\NetresearchTalk;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\NetresearchTalk\TalkOrdering;

final class TalkOrderingTest extends TestCase
{
    public function testNothingMovesWhenTheWantedOrderIsInPlace(): void
    {
        // An editor's element (99) between ours does not count as disorder.
        self::assertSame([], TalkOrdering::moves([10, 99, 11, 12], [10, 11, 12]));
    }

    public function testCreatedElementsAreMovedIntoPayloadOrder(): void
    {
        // DataHandler puts each new element at the top, so a first run stores them reversed.
        self::assertSame(
            [['uid' => 10, 'after' => null], ['uid' => 11, 'after' => 10], ['uid' => 12, 'after' => 11]],
            TalkOrdering::moves([12, 11, 10], [10, 11, 12])
        );
    }

    public function testACollectionIsLinkedWhenItHoldsTheItemsInOrderAndTheParentCountsThem(): void
    {
        self::assertTrue(TalkOrdering::collectionLinked([['uid' => 5, 'sorting' => 1], ['uid' => 6, 'sorting' => 2]], [5, 6], 2));
        // DataHandler renumbers the items when it localizes them; still linked.
        self::assertTrue(TalkOrdering::collectionLinked([['uid' => 6, 'sorting' => 9730], ['uid' => 5, 'sorting' => 1]], [5, 6], 2));
        // Items created in this run: right order, but the parent does not count them yet.
        self::assertFalse(TalkOrdering::collectionLinked([['uid' => 5, 'sorting' => 128], ['uid' => 6, 'sorting' => 256]], [5, 6], 0));
        self::assertFalse(TalkOrdering::collectionLinked([['uid' => 6, 'sorting' => 128], ['uid' => 5, 'sorting' => 256]], [5, 6], 2));
        self::assertFalse(TalkOrdering::collectionLinked([['uid' => 5, 'sorting' => 1]], [5, 6], 1));
        self::assertFalse(TalkOrdering::collectionLinked([], [], 0));
    }

    public function testLeftoversAreItemsThePayloadNoLongerNames(): void
    {
        self::assertSame([7], TalkOrdering::leftovers([['uid' => 5, 'sorting' => 1], ['uid' => 7, 'sorting' => 2]], [5]));
    }

    public function testACardJoinsTheGroupsBeforeTheClosingCallToAction(): void
    {
        // The /ai hub: hero, film, transcript, groups, call to action; the talk card was put after the film.
        $hub = [
            ['uid' => 1, 'rowDescription' => '', 'CType' => 'desiderio_hero'],
            ['uid' => 2, 'rowDescription' => 'Seeded by sitepackage:films:seed (ai). A reseed replaces it.', 'CType' => 'desiderio_featurevideo'],
            ['uid' => 3, 'rowDescription' => 'Seeded by sitepackage:films:seed (ai-transcript). A reseed replaces it.', 'CType' => 'desiderio_accordion'],
            ['uid' => 50, 'rowDescription' => 'nrtalk:hub-ai', 'CType' => 'desiderio_contenthighlight'],
            ['uid' => 51, 'rowDescription' => 'typewright:connector:ai-link', 'CType' => 'desiderio_contenthighlight'],
            ['uid' => 4, 'rowDescription' => '', 'CType' => 'desiderio_blogteasers'],
            ['uid' => 5, 'rowDescription' => '', 'CType' => 'desiderio_benefitcards'],
            ['uid' => 6, 'rowDescription' => '', 'CType' => 'desiderio_ctabanner'],
        ];
        self::assertSame(5, TalkOrdering::cardAnchor($hub, 50));
        self::assertFalse(TalkOrdering::cardInPlace($hub, 50, 5));

        // In place: the groups, the talk card, the second card, then the call to action. A second run moves nothing,
        // and the talk card does not jump behind the second card.
        $inPlace = [$hub[0], $hub[1], $hub[2], $hub[5], $hub[6], $hub[3], $hub[4], $hub[7]];
        self::assertSame(5, TalkOrdering::cardAnchor($inPlace, 50));
        self::assertTrue(TalkOrdering::cardInPlace($inPlace, 50, 5));

        // A card that a seeder appended after the call to action (/extensions, /software) moves before it.
        $appended = [
            ['uid' => 1, 'rowDescription' => '', 'CType' => 'desiderio_hero'],
            ['uid' => 4, 'rowDescription' => '', 'CType' => 'desiderio_blogteasers'],
            ['uid' => 6, 'rowDescription' => '', 'CType' => 'desiderio_ctabanner'],
            ['uid' => 60, 'rowDescription' => 'redaktion:hub', 'CType' => 'desiderio_contenthighlight'],
        ];
        self::assertSame(4, TalkOrdering::cardAnchor($appended, 60));
        self::assertTrue(TalkOrdering::isHubCard($appended[3]));
        self::assertFalse(TalkOrdering::isHubCard($appended[1]));
    }

    public function testWithoutACallToActionACardFollowsTheLastElementOrIsAlone(): void
    {
        $page = [['uid' => 50, 'rowDescription' => 'nrtalk:hub-ai'], ['uid' => 1, 'rowDescription' => ''], ['uid' => 4, 'rowDescription' => '']];
        self::assertSame(4, TalkOrdering::cardAnchor($page, 50));
        self::assertSame(0, TalkOrdering::cardAnchor([['uid' => 50, 'rowDescription' => 'nrtalk:hub-ai']], 50));

        $inPlace = [['uid' => 1, 'rowDescription' => ''], ['uid' => 50, 'rowDescription' => 'nrtalk:hub-ai'], ['uid' => 4, 'rowDescription' => '']];
        self::assertTrue(TalkOrdering::cardInPlace($inPlace, 50, 1));
    }
}
