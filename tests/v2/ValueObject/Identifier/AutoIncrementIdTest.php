<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject\Identifier;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Identifier\AutoIncrementId;

#[CoversClass(AutoIncrementId::class)]
final class AutoIncrementIdTest extends TestCase
{
    #[Test]
    public function constructAcceptsZero(): void
    {
        $id = new AutoIncrementId(0);
        self::assertSame(0, $id->value);
        self::assertTrue($id->isNew());
        self::assertFalse($id->isPersisted());
    }

    #[Test]
    public function constructAcceptsPositive(): void
    {
        $id = new AutoIncrementId(42);
        self::assertSame(42, $id->value);
        self::assertFalse($id->isNew());
        self::assertTrue($id->isPersisted());
    }

    #[Test]
    public function constructRejectsNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new AutoIncrementId(-1);
    }

    #[Test]
    public function newFactoryReturnsZero(): void
    {
        $id = AutoIncrementId::new();
        self::assertSame(0, $id->toInt());
        self::assertTrue($id->isNew());
    }

    #[Test]
    public function fromIntFactory(): void
    {
        $id = AutoIncrementId::fromInt(99);
        self::assertSame(99, $id->toInt());
    }

    #[Test]
    public function withAssignedIdReturnsNewInstance(): void
    {
        $id = AutoIncrementId::new();
        $assigned = $id->withAssignedId(42);

        self::assertTrue($id->isNew());        // original unchanged
        self::assertSame(42, $assigned->toInt());
        self::assertTrue($assigned->isPersisted());
    }

    #[Test]
    public function equals(): void
    {
        $a = new AutoIncrementId(5);
        $b = new AutoIncrementId(5);
        $c = new AutoIncrementId(10);

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function toStringReturnsNumericString(): void
    {
        $id = new AutoIncrementId(42);
        self::assertSame('42', (string) $id);
    }

    #[Test]
    public function jsonSerializeReturnsInt(): void
    {
        $id = new AutoIncrementId(7);
        self::assertSame('7', json_encode($id));
    }
}
