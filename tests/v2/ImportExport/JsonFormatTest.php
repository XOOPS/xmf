<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\JsonFormat;

final class JsonFormatTest extends TestCase
{
    public function testReadBasic(): void
    {
        $json = '[{"id":1,"name":"Alice"},{"id":2,"name":"Bob"}]';
        $format = new JsonFormat();

        $rows = iterator_to_array($format->read($json));

        self::assertCount(2, $rows);
        self::assertSame(1, $rows[0]['id']);
        self::assertSame('Alice', $rows[0]['name']);
    }

    public function testReadEmptyInput(): void
    {
        $format = new JsonFormat();

        $rows = iterator_to_array($format->read(''));

        self::assertSame([], $rows);
    }

    public function testReadEmptyArray(): void
    {
        $format = new JsonFormat();

        $rows = iterator_to_array($format->read('[]'));

        self::assertSame([], $rows);
    }

    public function testReadRejectsObject(): void
    {
        $format = new JsonFormat();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an array of objects');

        iterator_to_array($format->read('{"key": "value"}'));
    }

    public function testReadRejectsNonArrayElements(): void
    {
        $format = new JsonFormat();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Every JSON row must be an object');

        iterator_to_array($format->read('[1, 2, 3]'));
    }

    public function testReadRejectsInvalidJson(): void
    {
        $format = new JsonFormat();

        $this->expectException(\JsonException::class);

        iterator_to_array($format->read('{bad json'));
    }

    public function testWriteBasic(): void
    {
        $format = new JsonFormat();
        $rows = [
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ];

        $output = $format->write($rows);
        $decoded = json_decode($output, true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(2, $decoded);
        self::assertSame(1, $decoded[0]['id']);
    }

    public function testWriteEmpty(): void
    {
        $format = new JsonFormat();

        $output = $format->write([]);

        self::assertSame('[]', $output);
    }

    public function testName(): void
    {
        self::assertSame('json', (new JsonFormat())->name());
    }

    public function testRoundTrip(): void
    {
        $format = new JsonFormat();
        $original = [
            ['id' => 1, 'name' => 'Alice', 'active' => true],
            ['id' => 2, 'name' => 'Bob', 'active' => false],
        ];

        $json = $format->write($original);
        $restored = iterator_to_array($format->read($json));

        self::assertCount(2, $restored);
        self::assertSame('Alice', $restored[0]['name']);
        self::assertTrue($restored[0]['active']);
    }
}
