<?php

declare(strict_types=1);

namespace Xmf\Test\ValueObject;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\ValueObject\Title;

#[CoversClass(Title::class)]
final class TitleTest extends TestCase
{
    #[Test]
    public function constructTrimsWhitespace(): void
    {
        $title = new Title('  Hello World  ');
        self::assertSame('Hello World', $title->value);
    }

    #[Test]
    public function constructRejectsEmptyString(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Title('');
    }

    #[Test]
    public function constructRejectsWhitespaceOnly(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Title('   ');
    }

    #[Test]
    public function constructRejectsOverMaxLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Title(str_repeat('a', 256));
    }

    #[Test]
    public function constructAcceptsExactlyMaxLength(): void
    {
        $title = new Title(str_repeat('a', 255));
        self::assertSame(255, $title->length());
    }

    #[Test]
    public function fromStringFactory(): void
    {
        $title = Title::fromString('Test Title');
        self::assertSame('Test Title', $title->value);
    }

    #[Test]
    public function lengthReturnsMultibyteLength(): void
    {
        $title = new Title('Cafe');
        self::assertSame(4, $title->length());
    }

    #[Test]
    public function truncateReturnsFullWhenShort(): void
    {
        $title = new Title('Short');
        self::assertSame('Short', $title->truncate(10));
    }

    #[Test]
    public function truncateWithSuffix(): void
    {
        $title = new Title('A Very Long Title For Testing');
        $result = $title->truncate(10, '...');
        self::assertSame('A Very Lon...', $result);
    }

    #[Test]
    public function truncateWithCustomSuffix(): void
    {
        $title = new Title('Hello World');
        self::assertSame('Hello~', $title->truncate(5, '~'));
    }

    #[Test]
    public function equalsComparesValues(): void
    {
        $a = new Title('Hello');
        $b = new Title('Hello');
        $c = new Title('World');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function toStringReturnsValue(): void
    {
        $title = new Title('My Title');
        self::assertSame('My Title', (string) $title);
    }

    #[Test]
    public function jsonSerializeReturnsString(): void
    {
        $title = new Title('JSON Title');
        self::assertSame('"JSON Title"', json_encode($title));
    }
}
