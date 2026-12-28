<?php

declare(strict_types=1);

namespace Xmf\Test\Rating;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\RatingStyle;
use Xmf\Rating\Event\RatingChanged;
use Xmf\Rating\Event\RatingRecorded;
use Xmf\Rating\Event\RatingRemoved;
use Xmf\Rating\RatingManager;
use XoopsSqliteDatabase;

final class RatingManagerTest extends TestCase
{
    private RatingManager $manager;
    private XoopsSqliteDatabase $db;
    /** @var list<object> */
    private array $dispatchedEvents = [];

    protected function setUp(): void
    {
        $this->db = XoopsSqliteDatabase::create();
        $this->db->exec(RatingManager::createTableSql('xoops'));
        $this->dispatchedEvents = [];
        $this->manager = new RatingManager($this->db, function (object $event): void {
            $this->dispatchedEvents[] = $event;
        });
    }

    public function testRecordNewVote(): void
    {
        $this->manager->record('xmfportal', 'page', 1, 5, '+1', RatingStyle::ThumbsUpDown);

        $agg = $this->manager->aggregate('xmfportal', 'page', 1);
        self::assertSame(1, $agg->total);
        self::assertSame(1, $agg->countFor('+1'));
        self::assertCount(1, $this->dispatchedEvents);
        self::assertInstanceOf(RatingRecorded::class, $this->dispatchedEvents[0]);
    }

    public function testSingleVoteStyleUpdatesExisting(): void
    {
        $this->manager->record('mod', 'post', 1, 5, '3', RatingStyle::Stars5);
        $this->manager->record('mod', 'post', 1, 5, '5', RatingStyle::Stars5);

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(1, $agg->total);
        self::assertSame(5.0, $agg->average);
        self::assertCount(2, $this->dispatchedEvents);
        self::assertInstanceOf(RatingRecorded::class, $this->dispatchedEvents[0]);
        self::assertInstanceOf(RatingChanged::class, $this->dispatchedEvents[1]);
        /** @var RatingChanged $changed */
        $changed = $this->dispatchedEvents[1];
        self::assertSame('3', $changed->oldValue);
        self::assertSame('5', $changed->newValue);
    }

    public function testSingleVoteSameValueNoOp(): void
    {
        $this->manager->record('mod', 'post', 1, 5, '3', RatingStyle::Stars5);
        $this->manager->record('mod', 'post', 1, 5, '3', RatingStyle::Stars5);

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(1, $agg->total);
        // Only the first record event dispatched — second is a no-op
        self::assertCount(1, $this->dispatchedEvents);
    }

    public function testReactionsAllowMultiple(): void
    {
        $this->manager->record('mod', 'post', 1, 5, 'like', RatingStyle::Reactions);
        $this->manager->record('mod', 'post', 1, 5, 'love', RatingStyle::Reactions);

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(2, $agg->total);
        self::assertSame(1, $agg->countFor('like'));
        self::assertSame(1, $agg->countFor('love'));
    }

    public function testReactionsDuplicatePrevented(): void
    {
        $this->manager->record('mod', 'post', 1, 5, 'like', RatingStyle::Reactions);
        $this->manager->record('mod', 'post', 1, 5, 'like', RatingStyle::Reactions);

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(1, $agg->total);
        // Only one event dispatched
        self::assertCount(1, $this->dispatchedEvents);
    }

    public function testRemoveVote(): void
    {
        $this->manager->record('mod', 'post', 1, 5, '+1', RatingStyle::ThumbsUpDown);
        $this->manager->remove('mod', 'post', 1, 5);

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(0, $agg->total);
        self::assertCount(2, $this->dispatchedEvents);
        self::assertInstanceOf(RatingRemoved::class, $this->dispatchedEvents[1]);
    }

    public function testRemoveSpecificReaction(): void
    {
        $this->manager->record('mod', 'post', 1, 5, 'like', RatingStyle::Reactions);
        $this->manager->record('mod', 'post', 1, 5, 'love', RatingStyle::Reactions);
        $this->manager->remove('mod', 'post', 1, 5, 'like');

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(1, $agg->total);
        self::assertSame(0, $agg->countFor('like'));
        self::assertSame(1, $agg->countFor('love'));
    }

    public function testHasVoted(): void
    {
        self::assertFalse($this->manager->hasVoted('mod', 'post', 1, 5));
        $this->manager->record('mod', 'post', 1, 5, '+1', RatingStyle::ThumbsUpDown);
        self::assertTrue($this->manager->hasVoted('mod', 'post', 1, 5));
    }

    public function testAggregateEmpty(): void
    {
        $agg = $this->manager->aggregate('mod', 'post', 999);
        self::assertSame(0, $agg->total);
        self::assertSame(0.0, $agg->average);
    }

    public function testAggregateAverage(): void
    {
        $this->manager->record('mod', 'post', 1, 1, '5', RatingStyle::Stars5);
        $this->manager->record('mod', 'post', 1, 2, '3', RatingStyle::Stars5);
        $this->manager->record('mod', 'post', 1, 3, '4', RatingStyle::Stars5);

        $agg = $this->manager->aggregate('mod', 'post', 1);
        self::assertSame(3, $agg->total);
        self::assertSame(4.0, $agg->average);
    }

    public function testMultipleEntitiesIsolated(): void
    {
        $this->manager->record('mod', 'post', 1, 1, '5', RatingStyle::Stars5);
        $this->manager->record('mod', 'post', 2, 1, '2', RatingStyle::Stars5);

        $agg1 = $this->manager->aggregate('mod', 'post', 1);
        $agg2 = $this->manager->aggregate('mod', 'post', 2);
        self::assertSame(1, $agg1->total);
        self::assertSame(5.0, $agg1->average);
        self::assertSame(1, $agg2->total);
        self::assertSame(2.0, $agg2->average);
    }

    public function testNoEventDispatcherGraceful(): void
    {
        $manager = new RatingManager($this->db);
        $manager->record('mod', 'post', 1, 1, '+1', RatingStyle::ThumbsUpDown);

        $agg = $manager->aggregate('mod', 'post', 1);
        self::assertSame(1, $agg->total);
    }
}
