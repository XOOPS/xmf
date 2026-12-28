<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Report;

use Xmf\Enum\AggregateFunction;
use Xmf\ImportExport\FormatInterface;

/**
 * JrxmlFormat — generates JasperReports JRXML template files.
 *
 * Produces a valid JRXML (JasperReports XML) template with title band,
 * column headers, detail band, and optional summary band for aggregates.
 * The generated template can be opened in JasperSoft Studio, compiled,
 * and connected to a JDBC or JSON data source.
 *
 * When ReportColumn metadata is provided via constructor, the format uses
 * column labels and aggregate functions for a richer template. Otherwise,
 * it infers column names from the first data row's keys.
 *
 * @tier     infrastructure
 */
final class JrxmlFormat implements FormatInterface
{
    private const int PAGE_WIDTH_A4_PORTRAIT = 595;
    private const int PAGE_HEIGHT_A4_PORTRAIT = 842;
    private const int PAGE_WIDTH_A4_LANDSCAPE = 842;
    private const int PAGE_HEIGHT_A4_LANDSCAPE = 595;
    private const int PAGE_WIDTH_LETTER_PORTRAIT = 612;
    private const int PAGE_HEIGHT_LETTER_PORTRAIT = 792;
    private const int PAGE_WIDTH_LETTER_LANDSCAPE = 792;
    private const int PAGE_HEIGHT_LETTER_LANDSCAPE = 612;

    private const int MARGIN = 20;
    private const int TITLE_HEIGHT = 40;
    private const int HEADER_HEIGHT = 25;
    private const int DETAIL_HEIGHT = 20;
    private const int SUMMARY_HEIGHT = 30;
    private const int TITLE_FONT_SIZE = 16;
    private const int HEADER_FONT_SIZE = 11;
    private const int DETAIL_FONT_SIZE = 10;
    private const int SUMMARY_FONT_SIZE = 11;

    /**
     * @param string              $reportName Report title shown in the JRXML
     * @param list<ReportColumn>  $columns    Column definitions for labels and aggregates
     * @param string              $pageSize   Page size: 'A4' or 'Letter'
     * @param bool                $landscape  Landscape orientation when true
     */
    public function __construct(
        private readonly string $reportName = 'Report',
        private readonly array $columns = [],
        private readonly string $pageSize = 'A4',
        private readonly bool $landscape = false,
    ) {
    }

    /**
     * Not applicable for JRXML output. Always throws.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function read(string $input): iterable
    {
        throw new \BadMethodCallException('JrxmlFormat does not support reading.');
    }

    /**
     * Generate a JRXML template from row data.
     *
     * If ReportColumn metadata was provided in the constructor, it is used
     * for labels and aggregate variables. Otherwise, column names are
     * inferred from the first row's keys.
     *
     * @param iterable<int, array<string, mixed>> $rows
     */
    public function write(iterable $rows): string
    {
        /** @var list<array<string, mixed>> $allRows */
        $allRows = [];
        foreach ($rows as $row) {
            $allRows[] = $row;
        }

        $columnDefs = $this->resolveColumns($allRows);
        if ($columnDefs === []) {
            return $this->emptyReport();
        }

        [$pageWidth, $pageHeight] = $this->pageDimensions();
        $columnWidth = $pageWidth - (2 * self::MARGIN);
        $fieldWidth = (int) floor($columnWidth / count($columnDefs));
        $lastFieldWidth = $columnWidth - ($fieldWidth * (count($columnDefs) - 1));

        $typeMap = $this->inferTypes($allRows, $columnDefs);

        $xml = $this->xmlHeader($pageWidth, $pageHeight, $columnWidth);
        $xml .= $this->buildFields($columnDefs, $typeMap);
        $xml .= $this->buildVariables($columnDefs);
        $xml .= $this->buildTitleBand($columnWidth);
        $xml .= $this->buildColumnHeaderBand($columnDefs, $fieldWidth, $lastFieldWidth);
        $xml .= $this->buildDetailBand($columnDefs, $fieldWidth, $lastFieldWidth, $typeMap);
        $xml .= $this->buildSummaryBand($columnDefs, $fieldWidth, $lastFieldWidth);
        $xml .= '</jasperReport>' . "\n";

        return $xml;
    }

    public function name(): string
    {
        return 'jrxml';
    }

    /**
     * Resolve column definitions from constructor metadata or row keys.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array{name: string, label: string, aggregate: ?AggregateFunction}>
     */
    private function resolveColumns(array $rows): array
    {
        if ($this->columns !== []) {
            return array_map(
                static fn(ReportColumn $col): array => [
                    'name' => $col->name,
                    'label' => $col->label,
                    'aggregate' => $col->aggregate,
                ],
                $this->columns,
            );
        }

        if ($rows === []) {
            return [];
        }

        return array_map(
            static fn(string $key): array => [
                'name' => $key,
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'aggregate' => null,
            ],
            array_keys($rows[0]),
        );
    }

    /**
     * Infer Java type classes from PHP values.
     *
     * @param list<array<string, mixed>> $rows
     * @param list<array{name: string, label: string, aggregate: ?AggregateFunction}> $columns
     * @return array<string, string>
     */
    private function inferTypes(array $rows, array $columns): array
    {
        $types = [];
        foreach ($columns as $col) {
            $types[$col['name']] = 'java.lang.String';
        }

        if ($rows === []) {
            return $types;
        }

        $firstRow = $rows[0];
        foreach ($columns as $col) {
            $value = $firstRow[$col['name']] ?? null;
            if ($col['aggregate'] !== null) {
                $types[$col['name']] = 'java.lang.Double';
            } elseif (is_int($value)) {
                $types[$col['name']] = 'java.lang.Long';
            } elseif (is_float($value)) {
                $types[$col['name']] = 'java.lang.Double';
            } elseif (is_bool($value)) {
                $types[$col['name']] = 'java.lang.Boolean';
            }
        }

        return $types;
    }

    /**
     * @return array{int, int}
     */
    private function pageDimensions(): array
    {
        $isLetter = strtolower($this->pageSize) === 'letter';

        if ($this->landscape) {
            return $isLetter
                ? [self::PAGE_WIDTH_LETTER_LANDSCAPE, self::PAGE_HEIGHT_LETTER_LANDSCAPE]
                : [self::PAGE_WIDTH_A4_LANDSCAPE, self::PAGE_HEIGHT_A4_LANDSCAPE];
        }

        return $isLetter
            ? [self::PAGE_WIDTH_LETTER_PORTRAIT, self::PAGE_HEIGHT_LETTER_PORTRAIT]
            : [self::PAGE_WIDTH_A4_PORTRAIT, self::PAGE_HEIGHT_A4_PORTRAIT];
    }

    private function emptyReport(): string
    {
        [$pageWidth, $pageHeight] = $this->pageDimensions();
        $columnWidth = $pageWidth - (2 * self::MARGIN);

        return $this->xmlHeader($pageWidth, $pageHeight, $columnWidth)
            . $this->buildTitleBand($columnWidth)
            . '</jasperReport>' . "\n";
    }

    private function xmlHeader(int $pageWidth, int $pageHeight, int $columnWidth): string
    {
        $name = $this->escAttr($this->reportName);
        $orientation = $this->landscape ? ' orientation="Landscape"' : '';
        $margin = self::MARGIN;

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<jasperReport xmlns="http://jasperreports.sourceforge.net/jasperreports"' . "\n"
            . '              xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"' . "\n"
            . '              xsi:schemaLocation="http://jasperreports.sourceforge.net/jasperreports http://jasperreports.sourceforge.net/xsd/jasperreport.xsd"' . "\n"
            . '              name="' . $name . '"' . "\n"
            . '              pageWidth="' . $pageWidth . '"' . "\n"
            . '              pageHeight="' . $pageHeight . '"' . "\n"
            . '              columnWidth="' . $columnWidth . '"' . "\n"
            . '              leftMargin="' . $margin . '"' . "\n"
            . '              rightMargin="' . $margin . '"' . "\n"
            . '              topMargin="' . $margin . '"' . "\n"
            . '              bottomMargin="' . $margin . '"' . $orientation . '>' . "\n";
    }

    /**
     * @param list<array{name: string, label: string, aggregate: ?AggregateFunction}> $columns
     * @param array<string, string> $typeMap
     */
    private function buildFields(array $columns, array $typeMap): string
    {
        $xml = '';
        foreach ($columns as $col) {
            $javaClass = $typeMap[$col['name']];
            $name = $this->escAttr($col['name']);
            $xml .= '<field name="' . $name . '" class="' . $javaClass . '"/>' . "\n";
        }

        return $xml;
    }

    /**
     * Build JasperReports variables for aggregate columns.
     *
     * @param list<array{name: string, label: string, aggregate: ?AggregateFunction}> $columns
     */
    private function buildVariables(array $columns): string
    {
        $xml = '';
        foreach ($columns as $col) {
            if ($col['aggregate'] === null) {
                continue;
            }

            $varName = $this->escAttr($col['name'] . '_' . $col['aggregate']->value);
            $fieldName = $col['name'];
            $calcType = $this->jasperCalculation($col['aggregate']);

            $xml .= '<variable name="' . $varName . '" class="java.lang.Double" calculation="' . $calcType . '">' . "\n"
                . '    <variableExpression><![CDATA[$F{' . $fieldName . '}]]></variableExpression>' . "\n"
                . '</variable>' . "\n";
        }

        return $xml;
    }

    private function buildTitleBand(int $columnWidth): string
    {
        $titleH = self::TITLE_HEIGHT;
        $titleFs = self::TITLE_FONT_SIZE;

        return '<title>' . "\n"
            . '    <band height="' . $titleH . '">' . "\n"
            . '        <staticText>' . "\n"
            . '            <reportElement x="0" y="0" width="' . $columnWidth . '" height="' . $titleH . '"/>' . "\n"
            . '            <textElement textAlignment="Center" verticalAlignment="Middle">' . "\n"
            . '                <font size="' . $titleFs . '" isBold="true"/>' . "\n"
            . '            </textElement>' . "\n"
            . '            <text><![CDATA[' . $this->reportName . ']]></text>' . "\n"
            . '        </staticText>' . "\n"
            . '    </band>' . "\n"
            . '</title>' . "\n";
    }

    /**
     * @param list<array{name: string, label: string, aggregate: ?AggregateFunction}> $columns
     */
    private function buildColumnHeaderBand(array $columns, int $fieldWidth, int $lastFieldWidth): string
    {
        $hdrH = self::HEADER_HEIGHT;
        $hdrFs = self::HEADER_FONT_SIZE;

        $xml = '<columnHeader>' . "\n"
            . '    <band height="' . $hdrH . '">' . "\n";

        $x = 0;
        foreach ($columns as $i => $col) {
            $w = ($i === count($columns) - 1) ? $lastFieldWidth : $fieldWidth;
            $label = $col['label'];
            $align = $this->isNumericType($col) ? 'Right' : 'Left';

            $xml .= '        <staticText>' . "\n"
                . '            <reportElement x="' . $x . '" y="0" width="' . $w . '" height="' . $hdrH . '" mode="Opaque" backcolor="#E0E0E0"/>' . "\n"
                . '            <box leftPadding="4" rightPadding="4">' . "\n"
                . '                <pen lineWidth="0.5"/>' . "\n"
                . '            </box>' . "\n"
                . '            <textElement textAlignment="' . $align . '" verticalAlignment="Middle">' . "\n"
                . '                <font size="' . $hdrFs . '" isBold="true"/>' . "\n"
                . '            </textElement>' . "\n"
                . '            <text><![CDATA[' . $label . ']]></text>' . "\n"
                . '        </staticText>' . "\n";
            $x += $w;
        }

        $xml .= '    </band>' . "\n"
            . '</columnHeader>' . "\n";

        return $xml;
    }

    /**
     * @param list<array{name: string, label: string, aggregate: ?AggregateFunction}> $columns
     * @param array<string, string> $typeMap
     */
    private function buildDetailBand(array $columns, int $fieldWidth, int $lastFieldWidth, array $typeMap): string
    {
        $detH = self::DETAIL_HEIGHT;
        $detFs = self::DETAIL_FONT_SIZE;

        $xml = '<detail>' . "\n"
            . '    <band height="' . $detH . '">' . "\n";

        $x = 0;
        foreach ($columns as $i => $col) {
            $w = ($i === count($columns) - 1) ? $lastFieldWidth : $fieldWidth;
            $fieldName = $col['name'];
            $align = $this->isNumericType($col) ? 'Right' : 'Left';
            $pattern = $this->formatPattern($col, $typeMap);
            $patternAttr = $pattern !== '' ? ' pattern="' . $pattern . '"' : '';

            $xml .= '        <textField isBlankWhenNull="true">' . "\n"
                . '            <reportElement x="' . $x . '" y="0" width="' . $w . '" height="' . $detH . '"/>' . "\n"
                . '            <box leftPadding="4" rightPadding="4">' . "\n"
                . '                <pen lineWidth="0.25"/>' . "\n"
                . '            </box>' . "\n"
                . '            <textElement textAlignment="' . $align . '" verticalAlignment="Middle"' . $patternAttr . '>' . "\n"
                . '                <font size="' . $detFs . '"/>' . "\n"
                . '            </textElement>' . "\n"
                . '            <textFieldExpression><![CDATA[$F{' . $fieldName . '}]]></textFieldExpression>' . "\n"
                . '        </textField>' . "\n";
            $x += $w;
        }

        $xml .= '    </band>' . "\n"
            . '</detail>' . "\n";

        return $xml;
    }

    /**
     * @param list<array{name: string, label: string, aggregate: ?AggregateFunction}> $columns
     */
    private function buildSummaryBand(array $columns, int $fieldWidth, int $lastFieldWidth): string
    {
        $hasAggregates = false;
        foreach ($columns as $col) {
            if ($col['aggregate'] !== null) {
                $hasAggregates = true;
                break;
            }
        }

        if (!$hasAggregates) {
            return '';
        }

        $sumH = self::SUMMARY_HEIGHT;
        $sumFs = self::SUMMARY_FONT_SIZE;

        $xml = '<summary>' . "\n"
            . '    <band height="' . $sumH . '">' . "\n";

        $x = 0;
        foreach ($columns as $i => $col) {
            $w = ($i === count($columns) - 1) ? $lastFieldWidth : $fieldWidth;

            if ($col['aggregate'] !== null) {
                $varName = $col['name'] . '_' . $col['aggregate']->value;
                $label = $col['aggregate']->value;
                $xml .= '        <textField>' . "\n"
                    . '            <reportElement x="' . $x . '" y="0" width="' . $w . '" height="' . $sumH . '" mode="Opaque" backcolor="#F0F0F0"/>' . "\n"
                    . '            <box leftPadding="4" rightPadding="4">' . "\n"
                    . '                <pen lineWidth="0.5"/>' . "\n"
                    . '            </box>' . "\n"
                    . '            <textElement textAlignment="Right" verticalAlignment="Middle">' . "\n"
                    . '                <font size="' . $sumFs . '" isBold="true"/>' . "\n"
                    . '            </textElement>' . "\n"
                    . '            <textFieldExpression><![CDATA["' . $label . ': " + $V{' . $varName . '}]]></textFieldExpression>' . "\n"
                    . '        </textField>' . "\n";
            } elseif ($i === 0) {
                $xml .= '        <staticText>' . "\n"
                    . '            <reportElement x="' . $x . '" y="0" width="' . $w . '" height="' . $sumH . '" mode="Opaque" backcolor="#F0F0F0"/>' . "\n"
                    . '            <box leftPadding="4" rightPadding="4">' . "\n"
                    . '                <pen lineWidth="0.5"/>' . "\n"
                    . '            </box>' . "\n"
                    . '            <textElement verticalAlignment="Middle">' . "\n"
                    . '                <font size="' . $sumFs . '" isBold="true"/>' . "\n"
                    . '            </textElement>' . "\n"
                    . '            <text><![CDATA[Totals]]></text>' . "\n"
                    . '        </staticText>' . "\n";
            } else {
                $xml .= '        <staticText>' . "\n"
                    . '            <reportElement x="' . $x . '" y="0" width="' . $w . '" height="' . $sumH . '" mode="Opaque" backcolor="#F0F0F0"/>' . "\n"
                    . '            <box>' . "\n"
                    . '                <pen lineWidth="0.5"/>' . "\n"
                    . '            </box>' . "\n"
                    . '            <text><![CDATA[]]></text>' . "\n"
                    . '        </staticText>' . "\n";
            }
            $x += $w;
        }

        $xml .= '    </band>' . "\n"
            . '</summary>' . "\n";

        return $xml;
    }

    private function jasperCalculation(AggregateFunction $fn): string
    {
        return match ($fn) {
            AggregateFunction::Count => 'Count',
            AggregateFunction::Sum => 'Sum',
            AggregateFunction::Avg => 'Average',
            AggregateFunction::Min => 'Lowest',
            AggregateFunction::Max => 'Highest',
        };
    }

    /**
     * @param array{name: string, label: string, aggregate: ?AggregateFunction} $col
     */
    private function isNumericType(array $col): bool
    {
        return $col['aggregate'] !== null;
    }

    /**
     * @param array{name: string, label: string, aggregate: ?AggregateFunction} $col
     * @param array<string, string> $typeMap
     */
    private function formatPattern(array $col, array $typeMap): string
    {
        $type = $typeMap[$col['name']] ?? 'java.lang.String';

        if ($col['aggregate'] !== null || $type === 'java.lang.Double') {
            return '#,##0.00';
        }

        if ($type === 'java.lang.Long') {
            return '#,##0';
        }

        return '';
    }

    private function escAttr(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
