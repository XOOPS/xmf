<?php

declare(strict_types=1);

namespace Xmf\Test\MultiTenancy;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\MultiTenancy\TenantId;

#[CoversClass(TenantId::class)]
final class TenantIdTest extends TestCase
{
    #[Test]
    public function constructsWithPositiveInteger(): void
    {
        $id = new TenantId(42);

        self::assertSame(42, $id->value);
    }

    #[Test]
    public function rejectsZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tenant ID must be positive');

        new TenantId(0);
    }

    #[Test]
    public function rejectsNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tenant ID must be positive');

        new TenantId(-1);
    }

    #[Test]
    public function fromIntFactory(): void
    {
        $id = TenantId::fromInt(7);

        self::assertSame(7, $id->value);
    }

    #[Test]
    public function defaultReturnsOne(): void
    {
        $id = TenantId::default();

        self::assertSame(1, $id->value);
    }

    #[Test]
    public function equalsSameValue(): void
    {
        $a = TenantId::fromInt(5);
        $b = TenantId::fromInt(5);

        self::assertTrue($a->equals($b));
    }

    #[Test]
    public function notEqualsDifferentValue(): void
    {
        $a = TenantId::fromInt(5);
        $b = TenantId::fromInt(6);

        self::assertFalse($a->equals($b));
    }

    #[Test]
    public function stringable(): void
    {
        $id = TenantId::fromInt(99);

        self::assertSame('99', (string) $id);
    }

    #[Test]
    public function jsonSerializable(): void
    {
        $id = TenantId::fromInt(42);

        self::assertSame('42', json_encode($id));
    }

    #[Test]
    public function isReadonly(): void
    {
        $id = TenantId::fromInt(10);
        $ref = new \ReflectionClass($id);

        self::assertTrue($ref->isReadonly());
    }
}
