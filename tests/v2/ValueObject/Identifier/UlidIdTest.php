<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject\Identifier;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Ulid;
use Xmf\ValueObject\Identifier\UlidId;

#[CoversClass(UlidId::class)]
final class UlidIdTest extends TestCase
{
    #[Test]
    public function constructAcceptsValidUlid(): void
    {
        $raw = Ulid::generate();
        $ulid = new UlidId($raw);
        self::assertSame(strtoupper($raw), $ulid->toString());
    }

    #[Test]
    public function constructNormalizesToUppercase(): void
    {
        $raw = strtolower(Ulid::generate());
        $ulid = new UlidId($raw);
        self::assertSame(strtoupper($raw), (string) $ulid);
    }

    #[Test]
    public function constructRejectsInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UlidId('not-a-ulid');
    }

    #[Test]
    public function constructRejectsWrongLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UlidId('01234567890123456789012'); // too short
    }

    #[Test]
    public function generateCreatesValidUlid(): void
    {
        $ulid = UlidId::generate();
        self::assertSame(26, strlen($ulid->toString()));
        self::assertTrue(Ulid::isValid($ulid->toString()));
    }

    #[Test]
    public function generateCreatesUniqueValues(): void
    {
        $a = UlidId::generate();
        $b = UlidId::generate();
        self::assertFalse($a->equals($b));
    }

    #[Test]
    public function fromStringFactory(): void
    {
        $raw = Ulid::generate();
        $ulid = UlidId::fromString($raw);
        self::assertSame(strtoupper($raw), $ulid->toString());
    }

    #[Test]
    public function getTimestampExtractsMilliseconds(): void
    {
        $beforeMs = (int) floor(microtime(true) * 1000);
        $ulid = UlidId::generate();
        $afterMs = (int) floor(microtime(true) * 1000);

        $ts = $ulid->getTimestamp();
        self::assertGreaterThanOrEqual($beforeMs, $ts);
        self::assertLessThanOrEqual($afterMs, $ts);
    }

    #[Test]
    public function equals(): void
    {
        $raw = Ulid::generate();
        $a = new UlidId($raw);
        $b = new UlidId($raw);
        $c = UlidId::generate();

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function jsonSerializeReturnsString(): void
    {
        $ulid = UlidId::generate();
        $json = json_encode($ulid);
        self::assertNotFalse($json);
        self::assertSame('"' . $ulid->toString() . '"', $json);
    }
}
