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

namespace Xmf\ValueObject;

/**
 * Computed aggregate statistics for ratings on a single entity.
 *
 * @tier core
 */
final readonly class RatingAggregate implements \JsonSerializable
{
    /** @param array<string, int> $counts Per-value vote counts */
    public function __construct(
        public int $total,
        public float $average,
        private array $counts,
    ) {
    }

    public static function empty(): self
    {
        return new self(total: 0, average: 0.0, counts: []);
    }

    public function countFor(string $value): int
    {
        return $this->counts[$value] ?? 0;
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return $this->counts;
    }

    /** @return array{total: int, average: float, counts: array<string, int>} */
    public function jsonSerialize(): array
    {
        return [
            'total'   => $this->total,
            'average' => $this->average,
            'counts'  => $this->counts,
        ];
    }
}
