<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\BlockPosition;
use Xmf\I18n\Direction;

/**
 * R-09: toLogical()/toCssClass() gained an additive $direction parameter so
 * they compose correctly with getStartValue()/getEndValue() in BOTH
 * directions, instead of mapping side values direction-blind.
 */
#[CoversClass(BlockPosition::class)]
final class BlockPositionTest extends TestCase
{
    // ── Pre-existing (default-argument) contract must be unaffected ────────

    #[Test]
    public function toLogicalDefaultsPreserveThePreExistingLtrBehaviour(): void
    {
        self::assertSame('start', BlockPosition::toLogical(BlockPosition::DEFAULT_LEFT));
        self::assertSame('end', BlockPosition::toLogical(BlockPosition::DEFAULT_RIGHT));
        self::assertSame('center', BlockPosition::toLogical(99));
    }

    #[Test]
    public function toCssClassDefaultsPreserveThePreExistingLtrBehaviour(): void
    {
        self::assertSame('block-start', BlockPosition::toCssClass(BlockPosition::DEFAULT_LEFT));
        self::assertSame('block-end', BlockPosition::toCssClass(BlockPosition::DEFAULT_RIGHT));
    }

    // ── Composition proof: toLogical(getStartValue($d), ..., $d) === 'start'
    //    and toLogical(getEndValue($d), ..., $d) === 'end', for BOTH directions

    #[Test]
    public function composesCorrectlyInLtr(): void
    {
        $direction = Direction::LTR;
        $left      = BlockPosition::DEFAULT_LEFT;
        $right     = BlockPosition::DEFAULT_RIGHT;

        $start = BlockPosition::getStartValue($direction, $left, $right);
        $end   = BlockPosition::getEndValue($direction, $left, $right);

        self::assertSame('start', BlockPosition::toLogical($start, $left, $right, $direction));
        self::assertSame('end', BlockPosition::toLogical($end, $left, $right, $direction));
    }

    #[Test]
    public function composesCorrectlyInRtl(): void
    {
        $direction = Direction::RTL;
        $left      = BlockPosition::DEFAULT_LEFT;
        $right     = BlockPosition::DEFAULT_RIGHT;

        $start = BlockPosition::getStartValue($direction, $left, $right);
        $end   = BlockPosition::getEndValue($direction, $left, $right);

        // In RTL, "start" is the physical right side (value 1) — the donor
        // defect was that toLogical() ignored direction entirely and would
        // have labelled this 'end' instead.
        self::assertSame($right, $start);
        self::assertSame($left, $end);

        self::assertSame('start', BlockPosition::toLogical($start, $left, $right, $direction));
        self::assertSame('end', BlockPosition::toLogical($end, $left, $right, $direction));
    }

    #[Test]
    public function toCssClassComposesCorrectlyInBothDirections(): void
    {
        $left  = BlockPosition::DEFAULT_LEFT;
        $right = BlockPosition::DEFAULT_RIGHT;

        self::assertSame('block-start', BlockPosition::toCssClass($left, $left, $right, Direction::LTR));
        self::assertSame('block-end', BlockPosition::toCssClass($right, $left, $right, Direction::LTR));

        self::assertSame('block-start', BlockPosition::toCssClass($right, $left, $right, Direction::RTL));
        self::assertSame('block-end', BlockPosition::toCssClass($left, $left, $right, Direction::RTL));
    }

    #[Test]
    public function rtlAndLtrProduceOppositeLogicalLabelsForTheSamePhysicalSide(): void
    {
        $left  = BlockPosition::DEFAULT_LEFT;
        $right = BlockPosition::DEFAULT_RIGHT;

        self::assertSame('start', BlockPosition::toLogical($left, $left, $right, Direction::LTR));
        self::assertSame('end', BlockPosition::toLogical($left, $left, $right, Direction::RTL));

        self::assertSame('end', BlockPosition::toLogical($right, $left, $right, Direction::LTR));
        self::assertSame('start', BlockPosition::toLogical($right, $left, $right, Direction::RTL));
    }

    #[Test]
    public function customLeftRightValuesStillComposeUnderRtl(): void
    {
        // A CMS with an inverted convention (left=1, right=0) must still
        // compose correctly once $direction is threaded through.
        $left  = 1;
        $right = 0;

        $start = BlockPosition::getStartValue(Direction::RTL, $left, $right);
        $end   = BlockPosition::getEndValue(Direction::RTL, $left, $right);

        self::assertSame('start', BlockPosition::toLogical($start, $left, $right, Direction::RTL));
        self::assertSame('end', BlockPosition::toLogical($end, $left, $right, Direction::RTL));
    }
}
