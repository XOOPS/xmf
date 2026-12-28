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

/**
 * Value object summarising an import operation.
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
final readonly class ImportResult implements \JsonSerializable
{
    /**
     * @param list<RowError> $errors
     */
    public function __construct(
        public int $totalRows,
        public int $successCount,
        public int $failureCount,
        public array $errors,
        public float $duration,
        public string $format,
    ) {
    }

    public function hasErrors(): bool
    {
        return $this->failureCount > 0;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'totalRows' => $this->totalRows,
            'successCount' => $this->successCount,
            'failureCount' => $this->failureCount,
            'errors' => array_map(
                static fn(RowError $e): array => $e->jsonSerialize(),
                $this->errors,
            ),
            'duration' => $this->duration,
            'format' => $this->format,
        ];
    }
}
