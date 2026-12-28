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

namespace Xmf\Scheduler;

/**
 * Evaluates standard five-field cron expressions against a timestamp.
 *
 * Supports: *, step (slash /n), range (a-b), list (a,b,c), and literal values.
 * Field order: minute (0-59), hour (0-23), day (1-31), month (1-12), weekday (0-6, 0=Sunday).
 *
 * Usage:
 *   $matcher = new CronMatcher();
 *   $matcher->isDue('0 * * * *', new \DateTimeImmutable());  // every hour at :00
 *   $matcher->isDue('*\/5 * * * *', $now);                    // every 5 minutes
 */
final class CronMatcher
{
    /**
     * Check if a cron expression is due at the given time.
     *
     * @throws \InvalidArgumentException if the expression is malformed
     */
    public function isDue(string $expression, \DateTimeImmutable $now): bool
    {
        $fields = preg_split('/\s+/', trim($expression));
        if ($fields === false || count($fields) !== 5) {
            throw new \InvalidArgumentException(
                "Cron expression must have exactly 5 fields, got: '{$expression}'",
            );
        }

        $minute  = (int) $now->format('i');
        $hour    = (int) $now->format('G');
        $day     = (int) $now->format('j');
        $month   = (int) $now->format('n');
        $weekday = (int) $now->format('w');

        $minuteMatches = $this->matchesField($fields[0], $minute, 0, 59, 'minute');
        $hourMatches = $this->matchesField($fields[1], $hour, 0, 23, 'hour');
        $dayMatches = $this->matchesField($fields[2], $day, 1, 31, 'day');
        $monthMatches = $this->matchesField($fields[3], $month, 1, 12, 'month');
        $weekdayMatches = $this->matchesField($fields[4], $weekday, 0, 6, 'weekday');

        $dayConstraintMatches = $fields[2] !== '*' && $fields[4] !== '*'
            ? $dayMatches || $weekdayMatches
            : $dayMatches && $weekdayMatches;

        return $minuteMatches && $hourMatches && $monthMatches && $dayConstraintMatches;
    }

    /**
     * Check if a value matches a single cron field expression.
     *
     * @throws \InvalidArgumentException on invalid field syntax
     */
    private function matchesField(string $field, int $value, int $min, int $max, string $fieldName): bool
    {
        // Handle comma-separated lists: "1,15,30"
        $segments = explode(',', $field);

        foreach ($segments as $segment) {
            if ($this->matchesSegment(trim($segment), $value, $min, $max, $fieldName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match a single segment (no commas).
     */
    private function matchesSegment(string $segment, int $value, int $min, int $max, string $fieldName): bool
    {
        // Wildcard: "*"
        if ($segment === '*') {
            return true;
        }

        // Step: "*/n" or "a-b/n"
        if (str_contains($segment, '/')) {
            return $this->matchesStep($segment, $value, $min, $max, $fieldName);
        }

        // Range: "a-b"
        if (str_contains($segment, '-')) {
            return $this->matchesRange($segment, $value, $min, $max, $fieldName);
        }

        // Literal value
        $literal = (int) $segment;
        if ((string) $literal !== $segment) {
            throw new \InvalidArgumentException(
                "Invalid cron {$fieldName} value: '{$segment}'",
            );
        }
        $this->assertInRange($literal, $min, $max, $fieldName);

        return $value === $literal;
    }

    /**
     * Match step expression: "slash n" or "a-b/n".
     */
    private function matchesStep(string $segment, int $value, int $min, int $max, string $fieldName): bool
    {
        $parts = explode('/', $segment, 2);
        $step = (int) $parts[1];

        if ($step <= 0) {
            throw new \InvalidArgumentException(
                "Invalid cron {$fieldName} step: '{$segment}'",
            );
        }

        if ($parts[0] === '*') {
            // */n — step from min
            return ($value - $min) % $step === 0;
        }

        // a-b/n — range with step
        if (str_contains($parts[0], '-')) {
            [$rangeStart, $rangeEnd] = array_map('intval', explode('-', $parts[0], 2));
            $this->assertInRange($rangeStart, $min, $max, $fieldName);
            $this->assertInRange($rangeEnd, $min, $max, $fieldName);

            if ($value < $rangeStart || $value > $rangeEnd) {
                return false;
            }
            return ($value - $rangeStart) % $step === 0;
        }

        throw new \InvalidArgumentException(
            "Invalid cron {$fieldName} step expression: '{$segment}'",
        );
    }

    /**
     * Match range expression: "a-b".
     */
    private function matchesRange(string $segment, int $value, int $min, int $max, string $fieldName): bool
    {
        $parts = explode('-', $segment, 2);
        $rangeStart = (int) $parts[0];
        $rangeEnd = (int) $parts[1];

        $this->assertInRange($rangeStart, $min, $max, $fieldName);
        $this->assertInRange($rangeEnd, $min, $max, $fieldName);

        return $value >= $rangeStart && $value <= $rangeEnd;
    }

    /**
     * Validate that a value falls within the allowed range.
     *
     * @throws \InvalidArgumentException
     */
    private function assertInRange(int $value, int $min, int $max, string $fieldName): void
    {
        if ($value < $min || $value > $max) {
            throw new \InvalidArgumentException(
                "Cron {$fieldName} value {$value} is outside the allowed range ({$min}-{$max})",
            );
        }
    }
}
