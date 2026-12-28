<?php

declare(strict_types=1);

namespace Xmf\Test\Rating;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\RatingStyle;

final class RatingStyleTest extends TestCase
{
    public function testAllStylesExist(): void
    {
        self::assertSame('thumbs', RatingStyle::ThumbsUpDown->value);
        self::assertSame('reactions', RatingStyle::Reactions->value);
        self::assertSame('stars', RatingStyle::Stars5->value);
        self::assertSame('numeric5', RatingStyle::Numeric5->value);
        self::assertSame('numeric10', RatingStyle::Numeric10->value);
    }

    public function testLabels(): void
    {
        self::assertSame('Thumbs Up/Down', RatingStyle::ThumbsUpDown->label());
        self::assertSame('Stars (1-5)', RatingStyle::Stars5->label());
        self::assertSame('Reactions', RatingStyle::Reactions->label());
        self::assertSame('1-5 Numeric', RatingStyle::Numeric5->label());
        self::assertSame('1-10 Numeric', RatingStyle::Numeric10->label());
    }

    public function testIsSingleVote(): void
    {
        self::assertTrue(RatingStyle::ThumbsUpDown->isSingleVote());
        self::assertTrue(RatingStyle::Stars5->isSingleVote());
        self::assertTrue(RatingStyle::Numeric5->isSingleVote());
        self::assertTrue(RatingStyle::Numeric10->isSingleVote());
        self::assertFalse(RatingStyle::Reactions->isSingleVote());
    }

    public function testMaxValue(): void
    {
        self::assertSame(1, RatingStyle::ThumbsUpDown->maxValue());
        self::assertSame(1, RatingStyle::Reactions->maxValue());
        self::assertSame(5, RatingStyle::Stars5->maxValue());
        self::assertSame(5, RatingStyle::Numeric5->maxValue());
        self::assertSame(10, RatingStyle::Numeric10->maxValue());
    }

    public function testFromString(): void
    {
        self::assertSame(RatingStyle::Stars5, RatingStyle::from('stars'));
        self::assertSame(RatingStyle::ThumbsUpDown, RatingStyle::from('thumbs'));
        self::assertNull(RatingStyle::tryFrom('invalid'));
    }
}
