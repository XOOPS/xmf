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

    public function testCsvIgnoresAByteOrderMarkBeforeQuotedAndPlainNames(): void
    {
        $format = new CsvFormat();
        foreach (["\"Full name\",age\nAnn,7\n", "Full name,age\nAnn,7\n"] as $csv) {
            self::assertSame(
                [['Full name' => 'Ann', 'age' => '7']],
                iterator_to_array($format->read("\u{FEFF}" . $csv), false),
            );
        }
        self::assertSame([], iterator_to_array($format->read("\u{FEFF}"), false), 'an empty file with a mark');
    }

    public function testCsvNeutralizesFormulasByDefaultAndKeepsNumbers(): void
    {
        $csv = (new CsvFormat())->write([
            ['value' => '=HYPERLINK("https://example.invalid")'],
            ['value' => "\t=1+1"],
            ['value' => '-cmd'],
            ['value' => '-5.25'],
            ['value' => -7],
        ]);

        self::assertSame("value\n\"'=HYPERLINK(\"\"https://example.invalid\"\")\"\n\"'\t=1+1\"\n'-cmd\n-5.25\n-7\n", $csv);
    }

    public function testCsvPreservePolicyRoundTripsFormulas(): void
    {
        $format = new CsvFormat(formulaPolicy: CsvFormulaPolicy::Preserve);
        $rows   = [['value' => '=A1']];

        self::assertSame($rows, iterator_to_array($format->read($format->write($rows)), false));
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
