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
use Xmf\Event\EventBus;
use Xmf\ImportExport\ExportResult;
use Xmf\ImportExport\FormatInterface;
use Xmf\Report\Event\ReportGenerated;

/**
 * ReportBuilder — orchestrates report execution and export.
 *
 * @tier     infrastructure
 */
final class ReportBuilder
{
    public function __construct(
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Execute a report definition and return the result.
     */
    public function execute(ReportDefinition $def, ?\XoopsDatabase $db = null): ReportResult
    {
        $start = microtime(true);

        $query = $def->toQueryBuilder();
        $rows = $query->execute($db);
        $summary = $this->computeSummary($def->getColumns(), $rows);
        $duration = microtime(true) - $start;

        $result = new ReportResult(
            title: $def->getTitle(),
            columns: $def->getColumns(),
            rows: $rows,
            summary: $summary,
            duration: $duration,
            format: 'table',
        );

        $this->eventBus?->dispatch(new ReportGenerated(
            title: $def->getTitle(),
            rowCount: $result->getRowCount(),
            duration: $duration,
            format: 'table',
        ));

        return $result;
    }

    /**
     * Execute a report and export using a format adapter.
     */
    public function export(ReportDefinition $def, FormatInterface $format, ?\XoopsDatabase $db = null): ExportResult
    {
        $start = microtime(true);

        $query = $def->toQueryBuilder();
        $rows = $query->execute($db);
        $output = $format->write($rows);
        $duration = microtime(true) - $start;

        $this->eventBus?->dispatch(new ReportGenerated(
            title: $def->getTitle(),
            rowCount: count($rows),
            duration: $duration,
            format: $format->name(),
        ));

        return new ExportResult(
            totalRows: count($rows),
            duration: $duration,
            format: $format->name(),
            output: $output,
        );
    }

    /**
     * Compute summary values for columns that have aggregate functions.
     *
     * @param list<ReportColumn>         $columns
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function computeSummary(array $columns, array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $summary = [];

        foreach ($columns as $column) {
            if ($column->aggregate === null) {
                continue;
            }

            $values = array_map(
                static function (array $row) use ($column): float {
                    $val = $row[$column->name] ?? $row[$column->toSqlExpression()] ?? 0;
                    return is_numeric($val) ? (float) $val : 0.0;
                },
                $rows,
            );

            $summary[$column->name] = match ($column->aggregate) {
                AggregateFunction::Count => count($values),
                AggregateFunction::Sum => array_sum($values),
                AggregateFunction::Avg => count($values) > 0 ? array_sum($values) / count($values) : 0,
                AggregateFunction::Min => min($values),
                AggregateFunction::Max => max($values),
            };
        }

        return $summary;
    }
}
