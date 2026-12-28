<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\PositiveInteger;

#[CoversClass(PositiveInteger::class)]
final class PositiveIntegerTest extends TestCase
{
    #[Test]
    public function constructAcceptsPositive(): void
    {
        $pi = new PositiveInteger(42);
        self::assertSame(42, $pi->value);
    }

    #[Test]
    public function constructRejectsZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PositiveInteger(0);
    }

    #[Test]
    public function constructRejectsNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PositiveInteger(-1);
    }

    #[Test]
    public function fromIntFactory(): void
    {
        $pi = PositiveInteger::fromInt(10);
        self::assertSame(10, $pi->toInt());
    }

    #[Test]
    public function addTwoValues(): void
    {
        $a = new PositiveInteger(3);
        $b = new PositiveInteger(7);
        $result = $a->add($b);
        self::assertSame(10, $result->toInt());
    }

    #[Test]
    public function subtractValidResult(): void
    {
        $a = new PositiveInteger(10);
        $b = new PositiveInteger(3);
        $result = $a->subtract($b);
        self::assertSame(7, $result->toInt());
    }

    #[Test]
    public function subtractToZeroThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $a = new PositiveInteger(5);
        $b = new PositiveInteger(5);
        $a->subtract($b);
    }

    #[Test]
    public function subtractBelowZeroThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $a = new PositiveInteger(3);
        $b = new PositiveInteger(10);
        $a->subtract($b);
    }

    #[Test]
    public function multiplyByPositiveFactor(): void
    {
        $pi = new PositiveInteger(5);
        $result = $pi->multiply(3);
        self::assertSame(15, $result->toInt());
    }

    #[Test]
    public function multiplyByZeroThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PositiveInteger(5))->multiply(0);
    }

    #[Test]
    public function multiplyByNegativeThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PositiveInteger(5))->multiply(-2);
    }

    #[Test]
    public function increment(): void
    {
        $pi = new PositiveInteger(5);
        self::assertSame(6, $pi->increment()->toInt());
    }

    #[Test]
    public function decrementValid(): void
    {
        $pi = new PositiveInteger(5);
        self::assertSame(4, $pi->decrement()->toInt());
    }

    #[Test]
    public function decrementFromOneThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PositiveInteger(1))->decrement();
    }

    #[Test]
    public function comparisonMethods(): void
    {
        $a = new PositiveInteger(3);
        $b = new PositiveInteger(7);

        self::assertTrue($b->isGreaterThan($a));
        self::assertFalse($a->isGreaterThan($b));
        self::assertTrue($a->isLessThan($b));
        self::assertFalse($b->isLessThan($a));
    }

    #[Test]
    public function equals(): void
    {
        $a = new PositiveInteger(5);
        $b = new PositiveInteger(5);
        $c = new PositiveInteger(10);

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function toStringReturnsNumericString(): void
    {
        $pi = new PositiveInteger(42);
        self::assertSame('42', (string) $pi);
    }

    #[Test]
    public function jsonSerializeReturnsInt(): void
    {
        $pi = new PositiveInteger(99);
        self::assertSame('99', json_encode($pi));
    }
}
