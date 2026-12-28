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
 * DateRange -- immutable value object representing a span between two Timestamps.
 *
 * Enforces start <= end. Provides containment, overlap, and duration methods.
 *
 * @tier extended  @requires PHP 8.4+
 */
final readonly class DateRange implements \Stringable, \JsonSerializable
{
    private Timestamp $start;
    private Timestamp $end;

    /**
     * @throws \InvalidArgumentException if start is after end
     */
    public function __construct(Timestamp $start, Timestamp $end)
    {
        if ($start->isAfter($end)) {
            throw new \InvalidArgumentException('DateRange start must not be after end.');
        }
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(Timestamp $start, Timestamp $end): self
    {
        return new self($start, $end);
    }

    public static function fromUnix(int $start, int $end): self
    {
        return new self(Timestamp::fromUnix($start), Timestamp::fromUnix($end));
    }

    /**
     * Create a range covering today (midnight to end of day).
     */
    public static function today(): self
    {
        $startOfDay = (int) strtotime('today midnight');
        $endOfDay = (int) strtotime('tomorrow midnight') - 1;
        return new self(
            Timestamp::fromUnix($startOfDay),
            Timestamp::fromUnix($endOfDay),
        );
    }

    /**
     * Create a range covering the current month.
     */
    public static function thisMonth(): self
    {
        $startOfMonth = (int) strtotime('first day of this month midnight');
        $endOfMonth = (int) strtotime('first day of next month midnight') - 1;
        return new self(
            Timestamp::fromUnix($startOfMonth),
            Timestamp::fromUnix($endOfMonth),
        );
    }

    /**
     * Create a range covering the current year.
     */
    public static function thisYear(): self
    {
        $year = (int) date('Y');
        $startOfYear = (int) mktime(0, 0, 0, 1, 1, $year);
        $endOfYear = (int) mktime(23, 59, 59, 12, 31, $year);
        return new self(
            Timestamp::fromUnix($startOfYear),
            Timestamp::fromUnix($endOfYear),
        );
    }

    /**
     * Whether a given timestamp falls within this range (inclusive).
     */
    public function contains(Timestamp $point): bool
    {
        return !$point->isBefore($this->start) && !$point->isAfter($this->end);
    }

    /**
     * Whether this range overlaps with another range.
     */
    public function overlaps(self $other): bool
    {
        return !$this->start->isAfter($other->end) && !$this->end->isBefore($other->start);
    }

    public function getDurationInSeconds(): int
    {
        return $this->start->diffInSeconds($this->end);
    }

    public function getDurationInDays(): int
    {
        return $this->start->diffInDays($this->end);
    }

    /**
     * Whether the entire range is in the past.
     */
    public function isPast(): bool
    {
        return $this->end->isPast();
    }

    /**
     * Whether the entire range is in the future.
     */
    public function isFuture(): bool
    {
        return $this->start->isFuture();
    }

    /**
     * Whether the current moment falls within this range.
     */
    public function isActive(): bool
    {
        return $this->contains(Timestamp::now());
    }

    public function getStart(): Timestamp
    {
        return $this->start;
    }

    public function getEnd(): Timestamp
    {
        return $this->end;
    }

    public function equals(self $other): bool
    {
        return $this->start->equals($other->start) && $this->end->equals($other->end);
    }

    public function __toString(): string
    {
        return $this->start->format('Y-m-d') . ' to ' . $this->end->format('Y-m-d');
    }

    /**
     * @return array{start: int, end: int}
     */
    public function jsonSerialize(): array
    {
        return ['start' => $this->start->toUnix(), 'end' => $this->end->toUnix()];
    }
}
