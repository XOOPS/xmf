<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Format\Interpolator;

#[CoversClass(Interpolator::class)]
final class InterpolatorTest extends TestCase
{
    private Interpolator $interpolator;

    protected function setUp(): void
    {
        $this->interpolator = new Interpolator();
    }

    #[Test]
    public function unknownPlaceholderIsLeftUntouched(): void
    {
        self::assertSame(
            'Hello Bob, you have {count} messages',
            $this->interpolator->interpolate('Hello {name}, you have {count} messages', ['name' => 'Bob'])
        );
    }

    #[Test]
    public function nullValueRendersAsEmptyString(): void
    {
        self::assertSame('Value: []', $this->interpolator->interpolate('Value: [{val}]', ['val' => null]));
    }

    #[Test]
    public function isCaseSensitive(): void
    {
        self::assertSame(
            '{Name} hi name',
            $this->interpolator->interpolate('{Name} hi {name}', ['name' => 'name'])
        );
    }

    #[Test]
    public function neverEscapesMarkup(): void
    {
        self::assertSame(
            'Say <b>Hi</b>',
            $this->interpolator->interpolate('Say {html}', ['html' => '<b>Hi</b>'])
        );
    }

    #[Test]
    public function repeatedTokenIsReplacedEveryOccurrence(): void
    {
        self::assertSame(
            'a-a-a',
            $this->interpolator->interpolate('{x}-{x}-{x}', ['x' => 'a'])
        );
    }

    #[Test]
    public function arrayValueIsImplodedFromScalars(): void
    {
        self::assertSame(
            'a, b, 3',
            $this->interpolator->interpolate('{list}', ['list' => ['a', 'b', 3, [1, 2]]])
        );
    }

    #[Test]
    public function stringableValueIsCastToString(): void
    {
        $stringable = new class implements \Stringable {
            public function __toString(): string
            {
                return 'stringable-value';
            }
        };

        self::assertSame(
            'stringable-value',
            $this->interpolator->interpolate('{v}', ['v' => $stringable])
        );
    }

    #[Test]
    public function nonScalarNonStringableValueLeavesTokenUntouched(): void
    {
        $object = new \stdClass();

        self::assertSame(
            '{v}',
            $this->interpolator->interpolate('{v}', ['v' => $object])
        );
    }

    #[Test]
    public function placeholdersListsAllTokensInOrder(): void
    {
        self::assertSame(['name', 'count', 'name'], Interpolator::placeholders('{name} has {count}, {name} again'));
    }

    #[Test]
    public function placeholdersReturnsEmptyArrayWhenNone(): void
    {
        self::assertSame([], Interpolator::placeholders('no tokens here'));
    }

    // ── R-15: a throwing Stringable::__toString() must never propagate ─────

    #[Test]
    public function throwingStringableLeavesTokenUntouchedInsteadOfPropagating(): void
    {
        $throwing = new class implements \Stringable {
            public function __toString(): string
            {
                throw new \RuntimeException('boom from __toString');
            }
        };

        self::assertSame(
            'Say {v}',
            $this->interpolator->interpolate('Say {v}', ['v' => $throwing])
        );
    }

    #[Test]
    public function throwingStringableDoesNotAffectOtherTokensInTheSameTemplate(): void
    {
        $throwing = new class implements \Stringable {
            public function __toString(): string
            {
                throw new \RuntimeException('boom from __toString');
            }
        };

        self::assertSame(
            'a {bad} c',
            $this->interpolator->interpolate('{a} {bad} {c}', ['a' => 'a', 'bad' => $throwing, 'c' => 'c'])
        );
    }
}
