<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\UserId;

#[CoversClass(UserId::class)]
final class UserIdTest extends TestCase
{
    #[Test]
    public function constructAcceptsZero(): void
    {
        $uid = new UserId(0);
        self::assertSame(0, $uid->value);
    }

    #[Test]
    public function constructAcceptsPositive(): void
    {
        $uid = new UserId(42);
        self::assertSame(42, $uid->value);
    }

    #[Test]
    public function constructRejectsNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UserId(-1);
    }

    #[Test]
    public function fromIntFactory(): void
    {
        $uid = UserId::fromInt(10);
        self::assertSame(10, $uid->toInt());
    }

    #[Test]
    public function anonymousReturnsZero(): void
    {
        $uid = UserId::anonymous();
        self::assertSame(0, $uid->toInt());
        self::assertTrue($uid->isAnonymous());
        self::assertFalse($uid->isRegistered());
    }

    #[Test]
    public function isRegisteredForPositive(): void
    {
        $uid = new UserId(1);
        self::assertTrue($uid->isRegistered());
        self::assertFalse($uid->isAnonymous());
    }

    #[Test]
    public function equals(): void
    {
        $a = new UserId(5);
        $b = new UserId(5);
        $c = new UserId(10);

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function toStringReturnsNumericString(): void
    {
        $uid = new UserId(42);
        self::assertSame('42', (string) $uid);
    }

    #[Test]
    public function jsonSerializeReturnsInt(): void
    {
        $uid = new UserId(7);
        self::assertSame('7', json_encode($uid));
    }
}
