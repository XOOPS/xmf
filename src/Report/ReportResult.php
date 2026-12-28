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

/**
 * ReportResult — immutable result of a report execution.
 *
 * @tier     infrastructure
 */
final readonly class ReportResult implements \JsonSerializable
{
    /**
     * @param list<ReportColumn>           $columns
     * @param list<array<string, mixed>>   $rows
     * @param array<string, mixed>         $summary
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public array $summary,
        public float $duration,
        public string $format,
    ) {
    }

    public function getRowCount(): int
    {
        return count($this->rows);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'title' => $this->title,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'summary' => $this->summary,
            'rowCount' => $this->getRowCount(),
            'duration' => $this->duration,
            'format' => $this->format,
        ];
    }
}
