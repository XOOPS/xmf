<?php

declare(strict_types=1);

namespace Xmf\Test\Report;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\AggregateFunction;
use Xmf\Report\JrxmlFormat;
use Xmf\Report\ReportColumn;

final class JrxmlFormatTest extends TestCase
{
    public function testNameReturnsJrxml(): void
    {
        $format = new JrxmlFormat();
        self::assertSame('jrxml', $format->name());
    }

    public function testReadThrowsBadMethodCall(): void
    {
        $this->expectException(\BadMethodCallException::class);
        (new JrxmlFormat())->read('');
    }

    public function testWriteEmptyRowsProducesMinimalReport(): void
    {
        $format = new JrxmlFormat('Empty Report');
        $output = $format->write([]);

        self::assertStringContainsString('<?xml version="1.0"', $output);
        self::assertStringContainsString('name="Empty Report"', $output);
        self::assertStringContainsString('<title>', $output);
        self::assertStringContainsString('</jasperReport>', $output);
        self::assertStringNotContainsString('<field', $output);
    }

    public function testWriteInfersColumnsFromRowKeys(): void
    {
        $format = new JrxmlFormat('Test Report');
        $rows = [
            ['name' => 'Alice', 'score' => 95],
            ['name' => 'Bob', 'score' => 87],
        ];

        $output = $format->write($rows);

        self::assertStringContainsString('<field name="name" class="java.lang.String"/>', $output);
        self::assertStringContainsString('<field name="score" class="java.lang.Long"/>', $output);
        self::assertStringContainsString('<![CDATA[Name]]>', $output);
        self::assertStringContainsString('<![CDATA[Score]]>', $output);
        self::assertStringContainsString('$F{name}', $output);
        self::assertStringContainsString('$F{score}', $output);
    }

    public function testWriteUsesReportColumnMetadata(): void
    {
        $columns = [
            new ReportColumn('category', 'Product Category'),
            new ReportColumn('revenue', 'Total Revenue', AggregateFunction::Sum),
        ];
        $format = new JrxmlFormat('Sales Report', $columns);

        $rows = [
            ['category' => 'Electronics', 'revenue' => 1500.0],
            ['category' => 'Books', 'revenue' => 300.0],
        ];

        $output = $format->write($rows);

        self::assertStringContainsString('name="Sales Report"', $output);
        self::assertStringContainsString('<field name="category" class="java.lang.String"/>', $output);
        self::assertStringContainsString('<field name="revenue" class="java.lang.Double"/>', $output);
        self::assertStringContainsString('<![CDATA[Product Category]]>', $output);
        self::assertStringContainsString('<![CDATA[Total Revenue]]>', $output);
    }

    public function testAggregateColumnsGenerateVariablesAndSummary(): void
    {
        $columns = [
            new ReportColumn('product', 'Product'),
            new ReportColumn('amount', 'Total', AggregateFunction::Sum),
            new ReportColumn('qty', 'Average Qty', AggregateFunction::Avg),
        ];
        $format = new JrxmlFormat('Aggregate Report', $columns);

        $rows = [
            ['product' => 'Widget', 'amount' => 100.0, 'qty' => 5.0],
        ];

        $output = $format->write($rows);

        // Variables
        self::assertStringContainsString('name="amount_SUM"', $output);
        self::assertStringContainsString('calculation="Sum"', $output);
        self::assertStringContainsString('name="qty_AVG"', $output);
        self::assertStringContainsString('calculation="Average"', $output);

        // Summary band
        self::assertStringContainsString('<summary>', $output);
        self::assertStringContainsString('$V{amount_SUM}', $output);
        self::assertStringContainsString('$V{qty_AVG}', $output);
        self::assertStringContainsString('<![CDATA[Totals]]>', $output);
    }

    public function testNoSummaryBandWithoutAggregates(): void
    {
        $format = new JrxmlFormat('Simple');
        $rows = [['name' => 'Test']];

        $output = $format->write($rows);

        self::assertStringNotContainsString('<summary>', $output);
    }

    public function testA4PortraitDimensions(): void
    {
        $format = new JrxmlFormat('A4 Portrait', [], 'A4', false);
        $rows = [['col' => 'val']];
        $output = $format->write($rows);

        self::assertStringContainsString('pageWidth="595"', $output);
        self::assertStringContainsString('pageHeight="842"', $output);
        self::assertStringNotContainsString('orientation=', $output);
    }

    public function testA4LandscapeDimensions(): void
    {
        $format = new JrxmlFormat('A4 Landscape', [], 'A4', true);
        $rows = [['col' => 'val']];
        $output = $format->write($rows);

        self::assertStringContainsString('pageWidth="842"', $output);
        self::assertStringContainsString('pageHeight="595"', $output);
        self::assertStringContainsString('orientation="Landscape"', $output);
    }

    public function testLetterPortraitDimensions(): void
    {
        $format = new JrxmlFormat('Letter', [], 'Letter', false);
        $rows = [['col' => 'val']];
        $output = $format->write($rows);

        self::assertStringContainsString('pageWidth="612"', $output);
        self::assertStringContainsString('pageHeight="792"', $output);
    }

    public function testLetterLandscapeDimensions(): void
    {
        $format = new JrxmlFormat('Letter LS', [], 'Letter', true);
        $rows = [['col' => 'val']];
        $output = $format->write($rows);

        self::assertStringContainsString('pageWidth="792"', $output);
        self::assertStringContainsString('pageHeight="612"', $output);
    }

    public function testTypeInferenceForBooleans(): void
    {
        $format = new JrxmlFormat();
        $rows = [['active' => true, 'name' => 'Test']];
        $output = $format->write($rows);

        self::assertStringContainsString('<field name="active" class="java.lang.Boolean"/>', $output);
    }

    public function testTypeInferenceForFloats(): void
    {
        $format = new JrxmlFormat();
        $rows = [['price' => 19.99]];
        $output = $format->write($rows);

        self::assertStringContainsString('<field name="price" class="java.lang.Double"/>', $output);
        self::assertStringContainsString('pattern="#,##0.00"', $output);
    }

    public function testSpecialCharactersAreEscaped(): void
    {
        $columns = [new ReportColumn('col', 'Revenue & Costs <2025>')];
        $format = new JrxmlFormat('Report "Q1" & Summary', $columns);
        $rows = [['col' => 'test']];
        $output = $format->write($rows);

        // Attribute values are XML-escaped
        self::assertStringContainsString('name="Report &quot;Q1&quot; &amp; Summary"', $output);
        // CDATA content is raw (not escaped) — CDATA sections handle special chars
        self::assertStringContainsString('<![CDATA[Revenue & Costs <2025>]]>', $output);
        // Title in CDATA is also raw
        self::assertStringContainsString('<![CDATA[Report "Q1" & Summary]]>', $output);
    }

    public function testAllAggregateCalculationTypes(): void
    {
        $columns = [
            new ReportColumn('a', 'Count', AggregateFunction::Count),
            new ReportColumn('b', 'Sum', AggregateFunction::Sum),
            new ReportColumn('c', 'Avg', AggregateFunction::Avg),
            new ReportColumn('d', 'Min', AggregateFunction::Min),
            new ReportColumn('e', 'Max', AggregateFunction::Max),
        ];
        $format = new JrxmlFormat('All Aggs', $columns);
        $rows = [['a' => 1.0, 'b' => 2.0, 'c' => 3.0, 'd' => 4.0, 'e' => 5.0]];
        $output = $format->write($rows);

        self::assertStringContainsString('calculation="Count"', $output);
        self::assertStringContainsString('calculation="Sum"', $output);
        self::assertStringContainsString('calculation="Average"', $output);
        self::assertStringContainsString('calculation="Lowest"', $output);
        self::assertStringContainsString('calculation="Highest"', $output);
    }

    public function testOutputIsValidXml(): void
    {
        $columns = [
            new ReportColumn('category', 'Category'),
            new ReportColumn('amount', 'Total', AggregateFunction::Sum),
        ];
        $format = new JrxmlFormat('Valid XML Test', $columns);
        $rows = [
            ['category' => 'A', 'amount' => 100.0],
            ['category' => 'B', 'amount' => 200.0],
        ];
        $output = $format->write($rows);

        $dom = new \DOMDocument();
        $loaded = $dom->loadXML($output);
        self::assertTrue($loaded, 'Output should be valid XML');
    }

    public function testIntegrationWithReportBuilderExport(): void
    {
        $db = \XoopsSqliteDatabase::create();
        $db->exec('CREATE TABLE jrxml_test (product TEXT, price REAL, qty INTEGER)');
        $db->exec("INSERT INTO jrxml_test VALUES ('Widget', 9.99, 10)");
        $db->exec("INSERT INTO jrxml_test VALUES ('Gadget', 24.99, 5)");

        $def = new \Xmf\Report\ReportDefinition('Product Report', 'jrxml_test');
        $def->addColumn(new ReportColumn('product', 'Product Name'));
        $def->addColumn(new ReportColumn('price', 'Unit Price'));
        $def->addColumn(new ReportColumn('qty', 'Quantity'));

        $jrxmlFormat = new JrxmlFormat(
            reportName: 'Product Report',
            columns: $def->getColumns(),
        );

        $builder = new \Xmf\Report\ReportBuilder();
        $result = $builder->export($def, $jrxmlFormat, $db);

        self::assertSame('jrxml', $result->format);
        self::assertSame(2, $result->totalRows);
        self::assertStringContainsString('name="Product Report"', $result->output);
        self::assertStringContainsString('$F{product}', $result->output);

        // Verify valid XML
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($result->output));
    }
}
