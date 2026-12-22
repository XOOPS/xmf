<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\CsvFormulaPolicy;
use Xmf\ImportExport\FieldMap;
use Xmf\ImportExport\JsonFormat;

final class FormatTest extends TestCase
{
    public function testCsvRoundTripsQuotedMultilineFields(): void
    {
        $rows = [
            ['title' => 'One, two', 'body' => "line 1\nline \"2\""],
            ['title' => 'Three', 'body' => 'plain'],
        ];
        $format = new CsvFormat();

        self::assertSame($rows, iterator_to_array($format->read($format->write($rows)), false));
    }

    public function testCsvRejectsDuplicateHeadersInsteadOfSilentlyOverwriting(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        iterator_to_array((new CsvFormat())->read("name,name\nfirst,last\n"));
    }

    public function testCsvCanNeutraliseSpreadsheetFormulaCellsExplicitly(): void
    {
        $csv = (new CsvFormat(formulaPolicy: CsvFormulaPolicy::Escape))->write([
            ['value' => '=HYPERLINK("https://example.invalid")'],
        ]);

        self::assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function testJsonAndFieldMapRoundTripUnicodeData(): void
    {
        $map = (new FieldMap())
            ->addMapping('quote', 'body', static fn(mixed $value): string => trim((string) $value))
            ->addDefault('online', true);
        $rows = [$map->apply(['quote' => '  Żółw  ', 'author' => 'Ana'])];
        $format = new JsonFormat();

        self::assertSame(
            [['body' => 'Żółw', 'author' => 'Ana', 'online' => true]],
            iterator_to_array($format->read($format->write($rows)), false),
        );
    }
}
