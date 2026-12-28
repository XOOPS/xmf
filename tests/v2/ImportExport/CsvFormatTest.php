<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\CsvFormat;

final class CsvFormatTest extends TestCase
{
    public function testReadBasic(): void
    {
        $csv = "id,name,email\n1,Alice,alice@test.com\n2,Bob,bob@test.com\n";
        $format = new CsvFormat();

        $rows = iterator_to_array($format->read($csv));

        self::assertCount(2, $rows);
        self::assertSame('1', $rows[0]['id']);
        self::assertSame('Alice', $rows[0]['name']);
        self::assertSame('alice@test.com', $rows[0]['email']);
        self::assertSame('2', $rows[1]['id']);
        self::assertSame('Bob', $rows[1]['name']);
    }

    public function testReadEmptyInput(): void
    {
        $format = new CsvFormat();

        $rows = iterator_to_array($format->read(''));

        self::assertSame([], $rows);
    }

    public function testReadHeaderOnly(): void
    {
        $format = new CsvFormat();

        $rows = iterator_to_array($format->read("id,name\n"));

        self::assertSame([], $rows);
    }

    public function testReadWithWindowsLineEndings(): void
    {
        $csv = "id,name\r\n1,Alice\r\n2,Bob\r\n";
        $format = new CsvFormat();

        $rows = iterator_to_array($format->read($csv));

        self::assertCount(2, $rows);
        self::assertSame('Alice', $rows[0]['name']);
    }

    public function testReadCustomDelimiter(): void
    {
        $csv = "id;name\n1;Alice\n2;Bob\n";
        $format = new CsvFormat(delimiter: ';');

        $rows = iterator_to_array($format->read($csv));

        self::assertCount(2, $rows);
        self::assertSame('Alice', $rows[0]['name']);
    }

    public function testReadQuotedFields(): void
    {
        $csv = "id,name,note\n1,\"Alice, Jr.\",\"She said \"\"hi\"\"\"\n";
        $format = new CsvFormat();

        $rows = iterator_to_array($format->read($csv));

        self::assertCount(1, $rows);
        self::assertSame('Alice, Jr.', $rows[0]['name']);
    }

    public function testWriteBasic(): void
    {
        $format = new CsvFormat();
        $rows = [
            ['id' => '1', 'name' => 'Alice'],
            ['id' => '2', 'name' => 'Bob'],
        ];

        $output = $format->write($rows);

        self::assertStringContainsString('id', $output);
        self::assertStringContainsString('name', $output);
        self::assertStringContainsString('Alice', $output);
        self::assertStringContainsString('Bob', $output);
    }

    public function testWriteEmptyRows(): void
    {
        $format = new CsvFormat();

        $output = $format->write([]);

        self::assertSame('', $output);
    }

    public function testName(): void
    {
        self::assertSame('csv', (new CsvFormat())->name());
    }

    public function testRoundTrip(): void
    {
        $format = new CsvFormat();
        $original = [
            ['id' => '1', 'name' => 'Alice', 'score' => '95'],
            ['id' => '2', 'name' => 'Bob', 'score' => '87'],
        ];

        $csv = $format->write($original);
        $restored = iterator_to_array($format->read($csv));

        self::assertCount(2, $restored);
        self::assertSame('Alice', $restored[0]['name']);
        self::assertSame('87', $restored[1]['score']);
    }
}
