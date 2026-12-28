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

/**
 * ReportColumn — defines a single column in a report.
 *
 * @tier     infrastructure
 */
final readonly class ReportColumn implements \JsonSerializable
{
    public function __construct(
        public string $name,
        public string $label,
        public ?AggregateFunction $aggregate = null,
        public ?string $format = null,
    ) {
    }

    /**
     * Generate the SQL expression for this column.
     *
     * Returns "SUM(amount)" if aggregate is set, or just "name" otherwise.
     */
    public function toSqlExpression(): string
    {
        if ($this->aggregate !== null) {
            return $this->aggregate->wrap($this->name);
        }

        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'aggregate' => $this->aggregate?->value,
            'format' => $this->format,
        ];
    }
}
