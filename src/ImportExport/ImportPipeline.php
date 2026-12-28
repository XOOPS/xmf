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
use Xmf\ImportExport\Event\ImportCompleted;
use Xmf\ImportExport\Event\ImportRowFailed;
use Xmf\ImportExport\Event\ImportStarted;
use Xmf\Validation\Validator;

/**
 * Orchestrates data import: read → map → validate → persist.
 *
 * Does NOT auto-wrap in a transaction — the caller decides whether
 * to use per-row commits or batch transactions via Repository::transaction().
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final class ImportPipeline
{
    /**
     * @param \Closure(array<string, mixed>): bool|null $persist
     */
    public function __construct(
        private readonly FormatInterface $format,
        private readonly ?FieldMap $fieldMap = null,
        private readonly ?Validator $validator = null,
        private readonly ?\Closure $persist = null,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    public function run(string $input): ImportResult
    {
        $start = hrtime(true);
        $rows = $this->format->read($input);

        // Materialise rows to get total count for the event
        $allRows = [];
        foreach ($rows as $row) {
            $allRows[] = $row;
        }

        $totalRows = count($allRows);

        $this->eventBus?->dispatch(new ImportStarted(
            format: $this->format->name(),
            totalRows: $totalRows,
        ));

        $successCount = 0;
        $failureCount = 0;
        /** @var list<RowError> $errors */
        $errors = [];

        foreach ($allRows as $index => $row) {
            // Apply field mapping
            if ($this->fieldMap !== null) {
                $row = $this->fieldMap->apply($row);
            }

            // Validate
            if ($this->validator !== null) {
                $result = $this->validator->validate($row);
                if ($result->failed()) {
                    $failureCount++;
                    $errors[] = new RowError($index, $result, $row);

                    $violations = $result->getViolations();
                    $firstMessage = $violations !== [] ? $violations[0]->message : 'Unknown error';

                    $this->eventBus?->dispatch(new ImportRowFailed(
                        rowIndex: $index,
                        format: $this->format->name(),
                        firstError: $firstMessage,
                    ));
                    continue;
                }
            }

            // Persist
            if ($this->persist !== null) {
                $saved = ($this->persist)($row);
                if ($saved) {
                    $successCount++;
                } else {
                    $failureCount++;
                }
            } else {
                $successCount++;
            }
        }

        $duration = (hrtime(true) - $start) / 1e9;

        $this->eventBus?->dispatch(new ImportCompleted(
            format: $this->format->name(),
            totalRows: $totalRows,
            successCount: $successCount,
            failureCount: $failureCount,
            duration: $duration,
        ));

        return new ImportResult(
            totalRows: $totalRows,
            successCount: $successCount,
            failureCount: $failureCount,
            errors: $errors,
            duration: $duration,
            format: $this->format->name(),
        );
    }
}
