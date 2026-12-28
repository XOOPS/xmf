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

use Xmf\ImportExport\FormatInterface;

/**
 * HtmlTableFormat — renders rows as an HTML table.
 *
 * Implements FormatInterface for browser display of reports.
 * The read() method is not applicable and throws an exception.
 *
 * @tier     infrastructure
 */
final class HtmlTableFormat implements FormatInterface
{
    public function __construct(
        private readonly string $tableClass = 'xmf-report',
        private readonly bool $escapeHtml = true,
    ) {
    }

    /**
     * Not applicable for HTML table output. Always throws.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function read(string $input): iterable
    {
        throw new \BadMethodCallException('HtmlTableFormat does not support reading.');
    }

    /**
     * Render rows as an HTML table.
     *
     * First row's keys become <th> headers.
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

        if ($allRows === []) {
            return '<table class="' . $this->esc($this->tableClass) . '"></table>';
        }

        $headers = array_keys($allRows[0]);
        $html = '<table class="' . $this->esc($this->tableClass) . '">';
        $html .= '<thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>' . $this->esc((string) $header) . '</th>';
        }
        $html .= '</tr></thead>';

        $html .= '<tbody>';
        foreach ($allRows as $row) {
            $html .= '<tr>';
            foreach ($headers as $key) {
                $value = $row[$key] ?? '';
                $html .= '<td>' . $this->esc($this->formatValue($value)) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    public function name(): string
    {
        return 'html';
    }

    private function esc(string $value): string
    {
        if (!$this->escapeHtml) {
            return $value;
        }

        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function formatValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_int($value) || is_float($value) || is_string($value)) {
            return (string) $value;
        }

        /** @var scalar $value */
        return (string) $value;
    }
}
