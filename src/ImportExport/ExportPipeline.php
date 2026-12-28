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

namespace Xmf\ImportExport;

use Xmf\Event\EventBus;
use Xmf\ImportExport\Event\ExportCompleted;
use Xmf\ImportExport\Event\ExportStarted;

/**
 * Orchestrates data export: extract → map → write.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final class ExportPipeline
{
    /**
     * @param \Closure(object): array<string, mixed>|null $extract
     */
    public function __construct(
        private readonly FormatInterface $format,
        private readonly ?FieldMap $fieldMap = null,
        private readonly ?\Closure $extract = null,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * @param iterable<int, object|array<string, mixed>> $entities
     */
    public function run(iterable $entities): ExportResult
    {
        $start = hrtime(true);

        /** @var list<array<string, mixed>> $rows */
        $rows = [];
        foreach ($entities as $entity) {
            // Extract entity to array
            if ($this->extract !== null && is_object($entity)) {
                /** @var array<string, mixed> $row */
                $row = ($this->extract)($entity);
            } elseif (is_array($entity)) {
                /** @var array<string, mixed> $row */
                $row = $entity;
            } else {
                /** @var array<string, mixed> $row */
                $row = (array) $entity;
            }

            // Apply field mapping
            if ($this->fieldMap !== null) {
                $row = $this->fieldMap->apply($row);
            }

            $rows[] = $row;
        }

        $totalRows = count($rows);

        $this->eventBus?->dispatch(new ExportStarted(
            format: $this->format->name(),
            totalRows: $totalRows,
        ));

        $output = $this->format->write($rows);
        $duration = (hrtime(true) - $start) / 1e9;

        $this->eventBus?->dispatch(new ExportCompleted(
            format: $this->format->name(),
            totalRows: $totalRows,
            duration: $duration,
        ));

        return new ExportResult(
            totalRows: $totalRows,
            duration: $duration,
            format: $this->format->name(),
            output: $output,
        );
    }
}
