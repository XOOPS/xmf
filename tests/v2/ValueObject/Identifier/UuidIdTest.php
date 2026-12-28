<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject\Identifier;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Identifier\UuidId;

#[CoversClass(UuidId::class)]
final class UuidIdTest extends TestCase
{
    #[Test]
    public function constructAcceptsValidUuidV4(): void
    {
        $uuid = new UuidId('550e8400-e29b-41d4-a716-446655440000');
        self::assertSame('550e8400-e29b-41d4-a716-446655440000', $uuid->toString());
    }

    #[Test]
    public function constructNormalizesToLowercase(): void
    {
        $uuid = new UuidId('550E8400-E29B-41D4-A716-446655440000');
        self::assertSame('550e8400-e29b-41d4-a716-446655440000', (string) $uuid);
    }

    #[Test]
    public function constructRejectsInvalidFormat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UuidId('not-a-uuid');
    }

    #[Test]
    public function constructRejectsNonV4Uuid(): void
    {
        // UUID v1 (version nibble is 1, not 4)
        $this->expectException(\InvalidArgumentException::class);
        new UuidId('550e8400-e29b-11d4-a716-446655440000');
    }

    #[Test]
    public function generateCreatesValidUuid(): void
    {
        $uuid = UuidId::generate();
        $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
        self::assertMatchesRegularExpression($pattern, $uuid->toString());
    }

    #[Test]
    public function generateCreatesUniqueValues(): void
    {
        $a = UuidId::generate();
        $b = UuidId::generate();
        self::assertFalse($a->equals($b));
    }

    #[Test]
    public function fromStringFactory(): void
    {
        $uuid = UuidId::fromString('550e8400-e29b-41d4-a716-446655440000');
        self::assertSame('550e8400-e29b-41d4-a716-446655440000', $uuid->toString());
    }

    #[Test]
    public function equals(): void
    {
        $a = new UuidId('550e8400-e29b-41d4-a716-446655440000');
        $b = new UuidId('550e8400-e29b-41d4-a716-446655440000');
        $c = UuidId::generate();

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function jsonSerializeReturnsString(): void
    {
        $uuid = new UuidId('550e8400-e29b-41d4-a716-446655440000');
        self::assertSame('"550e8400-e29b-41d4-a716-446655440000"', json_encode($uuid));
    }
}
