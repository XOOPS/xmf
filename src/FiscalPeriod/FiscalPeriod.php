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

namespace Xmf\FiscalPeriod;

use Xmf\Enum\PeriodStatus;

/**
 * FiscalPeriod — immutable value object representing a fiscal time period.
 *
 * @tier     extended
 * @source   simantz kernel (Organization fiscal periods)
 * @requires PHP 8.4+
 */
final readonly class FiscalPeriod implements \Stringable, \JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public int $startDate,
        public int $endDate,
        public PeriodStatus $status,
        public int $organizationId = 0,
    ) {
        if ($endDate < $startDate) {
            throw new \InvalidArgumentException(
                sprintf('End date (%d) must be >= start date (%d)', $endDate, $startDate)
            );
        }
    }

    /**
     * Whether the given timestamp falls within this period (inclusive).
     */
    public function contains(int $timestamp): bool
    {
        return $timestamp >= $this->startDate && $timestamp <= $this->endDate;
    }

    /**
     * Whether this period is currently active: status is Open and now falls within the range.
     */
    public function isActive(): bool
    {
        return $this->status === PeriodStatus::Open && $this->contains(time());
    }

    /**
     * Whether this period overlaps with another period.
     */
    public function overlaps(self $other): bool
    {
        return $this->startDate <= $other->endDate && $this->endDate >= $other->startDate;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'status' => $this->status->value,
            'organizationId' => $this->organizationId,
        ];
    }
}
