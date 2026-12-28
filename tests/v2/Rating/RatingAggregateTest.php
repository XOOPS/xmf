<?php

declare(strict_types=1);

namespace Xmf\Test\Rating;

use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\RatingAggregate;

final class RatingAggregateTest extends TestCase
{
    public function testThumbsAggregate(): void
    {
        $agg = new RatingAggregate(total: 150, average: 0.0, counts: ['+1' => 142, '-1' => 8]);

        self::assertSame(150, $agg->total);
        self::assertSame(142, $agg->countFor('+1'));
        self::assertSame(8, $agg->countFor('-1'));
        self::assertSame(0, $agg->countFor('unknown'));
    }

    public function testStarsAggregate(): void
    {
        $agg = new RatingAggregate(total: 89, average: 4.2, counts: ['5' => 40, '4' => 30, '3' => 10, '2' => 5, '1' => 4]);

        self::assertSame(89, $agg->total);
        self::assertSame(4.2, $agg->average);
        self::assertSame(40, $agg->countFor('5'));
        self::assertSame(4, $agg->countFor('1'));
    }

    public function testJsonSerialize(): void
    {
        $agg = new RatingAggregate(total: 10, average: 3.5, counts: ['5' => 5, '1' => 5]);
        /** @var array<string, mixed> $data */
        $data = json_decode(json_encode($agg, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(10, $data['total']);
        self::assertSame(3.5, $data['average']);
        self::assertSame(5, $data['counts']['5']);
        self::assertSame(5, $data['counts']['1']);
    }

    public function testEmptyAggregate(): void
    {
        $agg = RatingAggregate::empty();
        self::assertSame(0, $agg->total);
        self::assertSame(0.0, $agg->average);
        self::assertSame([], $agg->counts());
    }

    public function testCounts(): void
    {
        $agg = new RatingAggregate(total: 3, average: 4.0, counts: ['5' => 1, '4' => 1, '3' => 1]);
        self::assertSame(['5' => 1, '4' => 1, '3' => 1], $agg->counts());
    }
}
